<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$isAdmin = ($_SESSION['role'] === 'admin');
$userId = $_SESSION['user_id'];

// Get current auction state
$setting = $pdo->query("SELECT * FROM auction_settings WHERE id = 1")->fetch();
$currentPlayerId = $setting ? (int)$setting['current_player_id'] : 0;
$auctionState = $setting ? $setting['auction_state'] : 'idle';
$player = null;
$highestBid = 0;
$highestTeam = '';
$bidLog = [];

if ($currentPlayerId) {
    $stmt = $pdo->prepare("SELECT * FROM players WHERE id = ?");
    $stmt->execute([$currentPlayerId]);
    $player = $stmt->fetch();

    // Highest bid from DB
    $stmt = $pdo->prepare("
        SELECT b.bid_amount, u.username, ut.team_name
        FROM player_auction_bids b
        JOIN users u ON u.id = b.user_id
        LEFT JOIN user_teams ut ON ut.user_id = b.user_id
        WHERE b.player_id = ?
        ORDER BY b.bid_amount DESC LIMIT 1
    ");
    $stmt->execute([$currentPlayerId]);
    $top = $stmt->fetch();
    if ($top) {
        $highestBid = (float)$top['bid_amount'];
        $highestTeam = $top['team_name'] ?: $top['username'];
    }

    // Bid log
    $stmt = $pdo->prepare("
        SELECT b.bid_amount, u.username, ut.team_name, b.bid_time
        FROM player_auction_bids b
        JOIN users u ON u.id = b.user_id
        LEFT JOIN user_teams ut ON ut.user_id = b.user_id
        WHERE b.player_id = ?
        ORDER BY b.bid_time DESC LIMIT 15
    ");
    $stmt->execute([$currentPlayerId]);
    $bidLog = $stmt->fetchAll();
}

// User's purse (if not admin)
$purse = 0;
$teamName = '';
if (!$isAdmin) {
    $stmt = $pdo->prepare("SELECT team_name, purse_amount FROM user_teams WHERE user_id = ? AND status = 'approved'");
    $stmt->execute([$userId]);
    $team = $stmt->fetch();
    $purse = $team ? (float)$team['purse_amount'] : 0;
    $teamName = $team ? $team['team_name'] : '';
}

// Recently sold players
$recentSold = $pdo->query("
    SELECT p.name, p.image_url, p.role, p.sold_price, 
           ut.team_name as buyer_team
    FROM players p
    LEFT JOIN user_teams ut ON ut.user_id = p.sold_to_team_id AND ut.status = 'approved'
    WHERE p.status = 'sold'
    ORDER BY p.id DESC
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IPL Player Auction — BidNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
    /* ========== IPL AUCTION STYLES ========== */
    body { background: #060d1a; }
    
    .auction-layout {
        max-width: 1440px;
        margin: 0 auto;
        padding: 24px 40px 80px;
        display: grid;
        grid-template-columns: 1fr 420px;
        gap: 28px;
    }
    
    /* Top Bar */
    .auction-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 40px;
        background: rgba(6,13,26,0.9);
        backdrop-filter: blur(20px);
        border-bottom: 1px solid rgba(255,255,255,0.06);
        position: sticky;
        top: 0;
        z-index: 100;
    }
    .auction-topbar-title {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 22px;
        letter-spacing: 3px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .auction-topbar-title .live-dot {
        width: 10px; height: 10px;
        border-radius: 50%;
        background: #ff3d6a;
        animation: blink 1s ease infinite;
        box-shadow: 0 0 10px #ff3d6a;
    }
    .purse-display {
        background: rgba(0,255,209,0.08);
        border: 1px solid rgba(0,255,209,0.2);
        border-radius: 12px;
        padding: 10px 20px;
        font-family: 'Space Mono', monospace;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .purse-amount {
        color: #00ffd1;
        font-weight: 700;
        font-size: 18px;
    }
    
    /* Player Card */
    .player-showcase {
        background: linear-gradient(145deg, rgba(16,24,48,0.9), rgba(10,16,36,0.95));
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 24px;
        overflow: hidden;
        position: relative;
    }
    .player-showcase::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
        background: linear-gradient(90deg, #00ffd1, #f0c040, #ff3d6a);
    }
    .player-image-wrap {
        position: relative;
        height: 360px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        background: radial-gradient(ellipse at center, rgba(0,255,209,0.05), transparent 70%);
    }
    .player-image-wrap img {
        width: 280px; height: 280px;
        object-fit: cover;
        border-radius: 50%;
        border: 4px solid rgba(0,255,209,0.2);
        box-shadow: 0 0 60px rgba(0,255,209,0.15);
        transition: transform 0.5s;
    }
    .player-image-wrap img:hover {
        transform: scale(1.05);
    }
    .player-details {
        padding: 28px 36px;
    }
    .player-name {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 40px;
        letter-spacing: 1px;
        margin-bottom: 4px;
    }
    .player-role {
        color: #00ffd1;
        font-family: 'Space Mono', monospace;
        font-size: 14px;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-bottom: 24px;
    }
    
    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 28px;
    }
    .stat-box {
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 14px;
        padding: 16px;
        text-align: center;
        transition: all 0.3s;
    }
    .stat-box:hover {
        background: rgba(255,255,255,0.06);
        border-color: rgba(0,255,209,0.15);
    }
    .stat-box-val {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 28px;
        color: #fff;
        line-height: 1;
    }
    .stat-box-label {
        font-size: 10px;
        color: rgba(255,255,255,0.35);
        letter-spacing: 1.5px;
        text-transform: uppercase;
        margin-top: 6px;
    }
    
    /* High Bid Display */
    .high-bid-card {
        background: linear-gradient(135deg, rgba(0,255,157,0.12), rgba(0,204,122,0.08));
        border: 1px solid rgba(0,255,157,0.25);
        border-radius: 18px;
        padding: 24px;
        text-align: center;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }
    .high-bid-card::before {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at 50% 0%, rgba(0,255,157,0.1), transparent 60%);
    }
    .high-bid-label {
        font-family: 'Space Mono', monospace;
        font-size: 11px;
        letter-spacing: 3px;
        text-transform: uppercase;
        color: rgba(255,255,255,0.5);
        margin-bottom: 8px;
        position: relative;
    }
    .high-bid-amount {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 48px;
        color: #00ff9d;
        line-height: 1;
        position: relative;
        text-shadow: 0 0 30px rgba(0,255,157,0.3);
    }
    .high-bid-team {
        font-size: 14px;
        color: rgba(255,255,255,0.6);
        margin-top: 8px;
        position: relative;
    }
    
    /* Timer */
    .timer-display {
        background: rgba(255,61,106,0.08);
        border: 1px solid rgba(255,61,106,0.2);
        border-radius: 16px;
        padding: 20px;
        text-align: center;
        margin-bottom: 24px;
    }
    .timer-label {
        font-size: 11px;
        color: rgba(255,255,255,0.35);
        letter-spacing: 3px;
        text-transform: uppercase;
        margin-bottom: 8px;
    }
    .timer-value {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 52px;
        color: #ff3d6a;
        line-height: 1;
        letter-spacing: 4px;
    }
    
    /* Bid Form */
    .bid-form {
        display: flex;
        gap: 12px;
    }
    .bid-input {
        flex: 1;
        padding: 16px 20px;
        font-size: 18px;
        border-radius: 14px;
        border: 1px solid rgba(255,255,255,0.1);
        background: rgba(255,255,255,0.04);
        color: white;
        font-family: 'Inter', sans-serif;
        outline: none;
        transition: border-color 0.3s;
    }
    .bid-input:focus {
        border-color: #00ffd1;
        box-shadow: 0 0 0 3px rgba(0,255,209,0.1);
    }
    .bid-submit {
        padding: 16px 32px;
        background: linear-gradient(135deg, #f0c040, #ff8c42);
        color: #000;
        border: none;
        border-radius: 14px;
        font-family: 'Bebas Neue', sans-serif;
        font-size: 18px;
        letter-spacing: 2px;
        cursor: pointer;
        transition: all 0.3s;
        white-space: nowrap;
    }
    .bid-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 30px rgba(240,192,64,0.35);
    }
    .bid-status-msg {
        text-align: center;
        margin-top: 10px;
        font-size: 13px;
        color: #00ffd1;
        font-family: 'Space Mono', monospace;
    }
    
    /* Right Sidebar */
    .sidebar-card {
        background: linear-gradient(145deg, rgba(16,24,48,0.9), rgba(10,16,36,0.95));
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 20px;
    }
    .sidebar-title {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 22px;
        letter-spacing: 1px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .sidebar-title::after {
        content: '';
        flex: 1;
        height: 1px;
        background: rgba(255,255,255,0.06);
    }
    
    /* Bid Log */
    .bid-log {
        max-height: 400px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: rgba(255,255,255,0.1) transparent;
    }
    .bid-log-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid rgba(255,255,255,0.04);
        transition: background 0.2s;
    }
    .bid-log-item:hover {
        background: rgba(255,255,255,0.02);
        margin: 0 -12px;
        padding: 12px;
        border-radius: 8px;
    }
    .bid-log-team {
        font-size: 14px;
        font-weight: 600;
    }
    .bid-log-amount {
        font-family: 'Space Mono', monospace;
        font-size: 14px;
        color: #f0c040;
    }
    .bid-log-time {
        font-size: 11px;
        color: rgba(255,255,255,0.25);
        font-family: 'Space Mono', monospace;
    }
    
    /* Admin Controls */
    .admin-btn-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-bottom: 12px;
    }
    .admin-btn {
        padding: 12px;
        border: none;
        border-radius: 12px;
        font-family: 'Bebas Neue', sans-serif;
        font-size: 15px;
        letter-spacing: 1.5px;
        cursor: pointer;
        transition: all 0.3s;
        color: #000;
    }
    .admin-btn:hover { transform: translateY(-2px); }
    .admin-btn-start { background: linear-gradient(135deg, #00ffd1, #00cc7a); }
    .admin-btn-pause { background: linear-gradient(135deg, #ff8c42, #e67e22); }
    .admin-btn-resume { background: linear-gradient(135deg, #00cc7a, #00ff9d); }
    .admin-btn-end { background: linear-gradient(135deg, #ff3d6a, #cc2244); color: #fff; }
    .admin-btn-full {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #f0c040, #ff8c42);
        border: none;
        border-radius: 12px;
        font-family: 'Bebas Neue', sans-serif;
        font-size: 16px;
        letter-spacing: 2px;
        cursor: pointer;
        color: #000;
        transition: all 0.3s;
    }
    .admin-btn-full:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(240,192,64,0.3); }
    
    /* Pending Team Item */
    .pending-team {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid rgba(255,255,255,0.04);
    }
    .pending-team-name { font-weight: 600; }
    .pending-team-user { font-size: 12px; color: rgba(255,255,255,0.35); }
    .pending-team-actions { display: flex; gap: 8px; }
    .pending-approve {
        padding: 6px 16px;
        background: #00ffd1;
        color: #000;
        border: none;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }
    .pending-reject {
        padding: 6px 16px;
        background: #ff3d6a;
        color: #fff;
        border: none;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }
    
    /* Recent Sales */
    .recent-sale {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 0;
        border-bottom: 1px solid rgba(255,255,255,0.04);
    }
    .recent-sale-img {
        width: 40px; height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid rgba(0,255,209,0.2);
    }
    .recent-sale-name { font-size: 14px; font-weight: 500; }
    .recent-sale-team { font-size: 11px; color: rgba(255,255,255,0.35); }
    .recent-sale-price {
        margin-left: auto;
        font-family: 'Space Mono', monospace;
        font-size: 13px;
        color: #f0c040;
    }
    
    /* Idle State */
    .idle-state {
        text-align: center;
        padding: 80px 40px;
    }
    .idle-icon {
        font-size: 64px;
        margin-bottom: 20px;
        animation: float 4s ease-in-out infinite;
    }
    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-20px); }
    }
    .idle-title {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 32px;
        margin-bottom: 8px;
        color: rgba(255,255,255,0.4);
    }
    .idle-sub {
        font-size: 14px;
        color: rgba(255,255,255,0.2);
    }

    /* Responsive */
    @media (max-width: 1024px) {
        .auction-layout {
            grid-template-columns: 1fr;
            padding: 20px;
        }
        .stats-grid { grid-template-columns: repeat(2, 1fr); }
        .player-image-wrap { height: 260px; }
        .player-image-wrap img { width: 200px; height: 200px; }
    }
    @media (max-width: 768px) {
        .auction-topbar { padding: 12px 16px; flex-wrap: wrap; gap: 12px; }
        .bid-form { flex-direction: column; }
        .admin-btn-grid { grid-template-columns: 1fr; }
    }
    </style>
</head>
<body>
    <!-- CURSOR -->
    <div class="cursor" id="cursor"></div>
    <div class="cursor-ring" id="cursorRing"></div>

    <div class="page">
    <!-- TOP BAR -->
    <div class="auction-topbar">
        <a href="index.php" class="nav-logo">
            <div class="logo-mark">B</div>
            <span class="logo-text">BidNest</span>
        </a>
        <div class="auction-topbar-title">
            <div class="live-dot"></div>
            IPL PLAYER AUCTION
        </div>
        <div style="display:flex; align-items:center; gap:16px;">
            <?php if (!$isAdmin && $purse > 0): ?>
            <div class="purse-display">
                <span style="color:rgba(255,255,255,0.5);">💰 Purse</span>
                <span class="purse-amount">₹<?= number_format($purse, 0) ?></span>
            </div>
            <?php endif; ?>
            <a href="<?= $isAdmin ? 'admin/dashboard.php' : 'myaccount.php' ?>" class="btn-ghost">← Back</a>
        </div>
    </div>

    <!-- MAIN LAYOUT -->
    <div class="auction-layout">
        <!-- LEFT: PLAYER CARD -->
        <div>
            <?php if ($player): ?>
            <div class="player-showcase">
                <div class="player-image-wrap">
                    <img src="<?= htmlspecialchars($player['image_url']) ?>" alt="<?= htmlspecialchars($player['name']) ?>">
                </div>
                <div class="player-details">
                    <div class="player-name"><?= htmlspecialchars($player['name']) ?></div>
                    <div class="player-role"><?= htmlspecialchars($player['role']) ?></div>
                    
                    <div class="stats-grid">
                        <div class="stat-box">
                            <div class="stat-box-val"><?= $player['runs'] ?? 0 ?></div>
                            <div class="stat-box-label">Runs</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-box-val"><?= $player['average'] ?? '0.0' ?></div>
                            <div class="stat-box-label">Average</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-box-val"><?= $player['wickets'] ?? 0 ?></div>
                            <div class="stat-box-label">Wickets</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-box-val"><?= $player['strike_rate'] ?? '0.0' ?></div>
                            <div class="stat-box-label">SR</div>
                        </div>
                    </div>
                    
                    <!-- HIGH BID -->
                    <div class="high-bid-card">
                        <div class="high-bid-label">Current Highest Bid</div>
                        <div class="high-bid-amount">₹<?= number_format($highestBid, 0) ?></div>
                        <div class="high-bid-team">by <?= htmlspecialchars($highestTeam ?: 'No bids yet') ?></div>
                    </div>
                    
                    <!-- TIMER -->
                    <div class="timer-display">
                        <div class="timer-label">Time Remaining</div>
                        <div class="timer-value" id="liveTimer">00:15</div>
                    </div>
                    
                    <?php if (!$isAdmin): ?>
                    <!-- BID FORM -->
                    <div class="bid-form">
                        <input type="number" id="bidAmount" class="bid-input" placeholder="Enter bid amount (₹)" 
                               min="<?= max($player['base_price'], $highestBid + 1) ?>">
                        <button onclick="placePlayerBid()" class="bid-submit">⚡ BID</button>
                    </div>
                    <div class="bid-status-msg" id="bidStatus">
                        Base price: ₹<?= number_format($player['base_price'], 0) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="player-showcase">
                <div class="idle-state">
                    <div class="idle-icon">🏏</div>
                    <div class="idle-title">Waiting for Next Player</div>
                    <div class="idle-sub">
                        <?= $isAdmin ? 'Use the controls to bring the next player to auction.' : 'The admin will bring the next player shortly. Stay tuned!' ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT SIDEBAR -->
        <div>
            <?php if ($isAdmin): ?>
            <!-- ADMIN CONTROLS -->
            <div class="sidebar-card">
                <div class="sidebar-title">🎛️ Admin Controls</div>
                <div class="admin-btn-grid">
                    <button onclick="startAuction()" class="admin-btn admin-btn-start">▶ Start</button>
                    <button onclick="pauseAuction()" class="admin-btn admin-btn-pause">⏸ Pause</button>
                    <button onclick="resumeAuction()" class="admin-btn admin-btn-resume">▶ Resume</button>
                    <button onclick="endAuction()" class="admin-btn admin-btn-end">⏹ End</button>
                </div>
                <button onclick="bringNextPlayer()" class="admin-btn-full">🏏 BRING NEXT PLAYER</button>
                <button onclick="window.location.href='analytics.php'" class="admin-btn-full" style="margin-top:10px; background:linear-gradient(135deg,#00ffd1,#00cc7a);">📊 View Analytics</button>
            </div>

            <!-- PENDING TEAMS -->
            <div class="sidebar-card">
                <div class="sidebar-title">📋 Pending Teams</div>
                <?php
                $teams = $pdo->query("SELECT ut.*, u.username FROM user_teams ut JOIN users u ON u.id = ut.user_id WHERE ut.status = 'pending'")->fetchAll();
                if (empty($teams)): ?>
                    <div style="color:rgba(255,255,255,0.2); font-size:13px; text-align:center; padding:16px;">No pending registrations</div>
                <?php else: ?>
                    <?php foreach ($teams as $t): ?>
                    <div class="pending-team">
                        <div>
                            <div class="pending-team-name"><?= htmlspecialchars($t['team_name']) ?></div>
                            <div class="pending-team-user"><?= htmlspecialchars($t['username']) ?></div>
                        </div>
                        <div class="pending-team-actions">
                            <button onclick="approveTeam(<?= $t['team_id'] ?>)" class="pending-approve">✓</button>
                            <button onclick="rejectTeam(<?= $t['team_id'] ?>)" class="pending-reject">✕</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- BID LOG -->
            <div class="sidebar-card">
                <div class="sidebar-title">📜 Bid History</div>
                <div id="bidLog" class="bid-log">
                    <?php if (empty($bidLog)): ?>
                        <div style="color:rgba(255,255,255,0.2); font-size:13px; text-align:center; padding:24px;">No bids yet for this player</div>
                    <?php else: ?>
                        <?php foreach ($bidLog as $b): ?>
                        <div class="bid-log-item">
                            <div>
                                <div class="bid-log-team"><?= htmlspecialchars($b['team_name'] ?: $b['username']) ?></div>
                                <div class="bid-log-time"><?= date('H:i:s', strtotime($b['bid_time'])) ?></div>
                            </div>
                            <div class="bid-log-amount">₹<?= number_format($b['bid_amount'], 0) ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RECENT SALES -->
            <?php if (!empty($recentSold)): ?>
            <div class="sidebar-card">
                <div class="sidebar-title">✅ Recently Sold</div>
                <?php foreach ($recentSold as $sold): ?>
                <div class="recent-sale">
                    <img src="<?= htmlspecialchars($sold['image_url']) ?>" class="recent-sale-img" alt="">
                    <div>
                        <div class="recent-sale-name"><?= htmlspecialchars($sold['name']) ?></div>
                        <div class="recent-sale-team"><?= htmlspecialchars($sold['buyer_team'] ?: 'Unknown') ?></div>
                    </div>
                    <div class="recent-sale-price">₹<?= number_format($sold['sold_price'], 0) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    </div>

    <script src="script.js"></script>
    <script>
    let timerInterval = null;
    let timeLeft = 15;

    function startTimer() {
        if (timerInterval) clearInterval(timerInterval);
        timeLeft = 15;
        const timerEl = document.getElementById('liveTimer');
        if (!timerEl) return;
        timerInterval = setInterval(() => {
            if (timeLeft > 0) {
                timeLeft--;
                timerEl.textContent = '00:' + timeLeft.toString().padStart(2, '0');
                // Color transition as time runs low
                if (timeLeft <= 5) {
                    timerEl.style.color = '#ff3d6a';
                    timerEl.style.textShadow = '0 0 20px rgba(255,61,106,0.5)';
                } else {
                    timerEl.style.color = '#ff3d6a';
                    timerEl.style.textShadow = 'none';
                }
            } else {
                clearInterval(timerInterval);
                timerEl.textContent = '00:00';
                finalizePlayer();
            }
        }, 1000);
    }

    function placePlayerBid() {
        const amount = parseFloat(document.getElementById('bidAmount').value);
        const basePrice = <?= $player ? (float)$player['base_price'] : 0 ?>;
        const currentHighest = <?= $highestBid ?>;
        const minBid = Math.max(basePrice, currentHighest + 1);

        if (!amount || amount < minBid) {
            document.getElementById('bidStatus').innerHTML = '⚠ Minimum bid: ₹' + minBid.toLocaleString('en-IN');
            document.getElementById('bidStatus').style.color = '#ff3d6a';
            return;
        }

        document.getElementById('bidStatus').innerHTML = 'Placing bid...';
        document.getElementById('bidStatus').style.color = '#f0c040';

        fetch('php/place-player-bid.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: `player_id=<?= $currentPlayerId ?>&bid_amount=${amount}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('bidAmount').value = '';
                document.getElementById('bidStatus').innerHTML = '✅ Bid placed successfully!';
                document.getElementById('bidStatus').style.color = '#00ffd1';
                startTimer();
                setTimeout(() => location.reload(), 1000);
            } else {
                document.getElementById('bidStatus').innerHTML = '⚠ ' + data.message;
                document.getElementById('bidStatus').style.color = '#ff3d6a';
            }
        })
        .catch(() => {
            document.getElementById('bidStatus').innerHTML = '⚠ Connection error';
            document.getElementById('bidStatus').style.color = '#ff3d6a';
        });
    }

    function bringNextPlayer() {
        if (!confirm('Bring next player to auction?')) return;
        fetch('php/next-player.php', { method: 'POST' })
            .then(r => r.json())
            .then(data => {
                if (data.success) location.reload();
                else alert(data.message || 'No more players available');
            });
    }

    function startAuction() {
        fetch('php/auction-state.php').then(() => {
            startTimer();
        });
    }
    function pauseAuction() {
        // Simple pause - just stop the local timer
        if (timerInterval) clearInterval(timerInterval);
        const timerEl = document.getElementById('liveTimer');
        if (timerEl) timerEl.textContent = 'PAUSED';
    }
    function resumeAuction() {
        startTimer();
    }
    function endAuction() {
        if (!confirm('End this player auction?')) return;
        finalizePlayer();
    }

    function approveTeam(teamId) {
        fetch('php/approve-team.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'team_id=' + teamId
        }).then(() => location.reload());
    }

    function rejectTeam(teamId) {
        fetch('php/reject-team.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'team_id=' + teamId
        }).then(() => location.reload());
    }

    function finalizePlayer() {
        fetch('php/finalize-player.php', { method: 'POST' })
            .then(() => location.reload());
    }

    // Auto-start timer when player is present
    window.addEventListener('load', () => {
        if (<?= $currentPlayerId ? 'true' : 'false' ?>) startTimer();
    });

    // Poll for updates every 3 seconds
    setInterval(() => {
        fetch('php/auction-state.php')
            .then(r => r.json())
            .then(data => {
                if (data.success && data.time_remaining_ms !== undefined) {
                    const remaining = Math.ceil(data.time_remaining_ms / 1000);
                    if (remaining > 0 && remaining !== timeLeft) {
                        timeLeft = remaining;
                    }
                    // Check if current player changed globally
                    const serverPlayerId = data.player ? Number(data.player.id) : 0;
                    const localPlayerId = <?= (int)$currentPlayerId ?>;
                    if (serverPlayerId !== localPlayerId) {
                        location.reload();
                        return;
                    }

                    // Update highest bid display  
                    if (data.highest_bid) {
                        const bidEl = document.querySelector('.high-bid-amount');
                        if (bidEl) bidEl.textContent = '₹' + Number(data.highest_bid).toLocaleString('en-IN');
                        const teamEl = document.querySelector('.high-bid-team');
                        if (teamEl) teamEl.textContent = 'by ' + (data.highest_bidder || 'No bids');
                    }
                    
                    // Update bid log display
                    if (data.bid_log) {
                        const logEl = document.getElementById('bidLog');
                        if (logEl) {
                            if (data.bid_log.length === 0) {
                                logEl.innerHTML = '<div style="color:rgba(255,255,255,0.2); font-size:13px; text-align:center; padding:24px;">No bids yet for this player</div>';
                            } else {
                                logEl.innerHTML = data.bid_log.map(b => `
                                    <div class="bid-log-item">
                                        <div>
                                            <div class="bid-log-team">${b.team_name || b.username}</div>
                                        </div>
                                        <div class="bid-log-amount">₹${Number(b.bid_amount).toLocaleString('en-IN')}</div>
                                    </div>
                                `).join('');
                            }
                        }
                    }
                    // Update purse
                    if (data.caller_purse !== null) {
                        const purseEl = document.querySelector('.purse-amount');
                        if (purseEl) purseEl.textContent = '₹' + Number(data.caller_purse).toLocaleString('en-IN');
                    }
                }
            })
            .catch(() => {});
    }, 3000);
    </script>
</body>
</html>