<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$username = htmlspecialchars($_SESSION['username']);

// Check if user has approved IPL team
$teamStmt = $pdo->prepare("SELECT team_name FROM user_teams WHERE user_id = ? AND status = 'approved' LIMIT 1");
$teamStmt->execute([$user_id]);
$hasApprovedTeam = $teamStmt->fetch();

// My Active Bids (only on active auctions)
$stmt = $pdo->prepare("
    SELECT a.id, a.title, a.category, a.image_url, a.current_bid,
           MAX(b.bid_amount) as my_highest_bid, a.end_time, a.starting_bid
    FROM bids b
    JOIN auctions a ON b.auction_id = a.id
    WHERE b.user_id = ? AND a.status = 'active'
    GROUP BY a.id
    ORDER BY b.id DESC
");
$stmt->execute([$user_id]);
$myBids = $stmt->fetchAll();

// My Wins (ended auctions where user is winner)
$stmt = $pdo->prepare("
    SELECT a.id, a.title, a.image_url, a.category, a.current_bid as winning_bid, a.end_time, a.payment_status
    FROM auctions a
    WHERE a.winner_id = ? AND a.status = 'ended'
    ORDER BY a.end_time DESC
");
$stmt->execute([$user_id]);
$myWins = $stmt->fetchAll();

// Count stats
$totalBids = $pdo->prepare("SELECT COUNT(*) FROM bids WHERE user_id = ?");
$totalBids->execute([$user_id]);
$bidCount = $totalBids->fetchColumn();

$winCount = count($myWins);
$activeBidCount = count($myBids);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Account — BidNest</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="styles.css">
<style>
/* ========== MY ACCOUNT PAGE STYLES ========== */
.account-hero {
    text-align: center;
    padding: 60px 20px 40px;
    position: relative;
}
.account-hero::after {
    content: '';
    position: absolute;
    bottom: 0; left: 10%; right: 10%;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--glass-border), transparent);
}
.account-avatar {
    width: 90px; height: 90px;
    border-radius: 50%;
    background: conic-gradient(var(--gold), var(--amber), var(--danger), var(--neon), var(--gold));
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 18px;
    font-size: 36px; font-family: 'Bebas Neue', sans-serif;
    color: var(--void);
    box-shadow: 0 0 40px rgba(240,192,64,0.25);
    animation: logo-spin 8s linear infinite;
}
.account-name {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 42px;
    letter-spacing: 2px;
    margin-bottom: 6px;
}
.account-role {
    color: var(--neon);
    font-family: 'Space Mono', monospace;
    font-size: 12px;
    letter-spacing: 3px;
    text-transform: uppercase;
}

/* Stats Row */
.account-stats {
    display: flex;
    justify-content: center;
    gap: 0;
    margin: 32px auto;
    max-width: 600px;
    border: 1px solid var(--glass-border);
    border-radius: 16px;
    overflow: hidden;
    background: var(--glass);
    backdrop-filter: blur(20px);
}
.account-stat {
    flex: 1;
    padding: 20px 16px;
    text-align: center;
    border-right: 1px solid var(--glass-border);
    transition: background 0.3s;
}
.account-stat:last-child { border-right: none; }
.account-stat:hover { background: rgba(255,255,255,0.04); }
.account-stat-val {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 32px;
    color: var(--gold);
    line-height: 1;
}
.account-stat-label {
    font-size: 11px;
    color: var(--muted);
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-top: 6px;
    font-weight: 500;
}

/* Tabs */
.account-tabs {
    display: flex;
    justify-content: center;
    gap: 4px;
    margin: 0 auto 40px;
    max-width: 700px;
    padding: 0 20px;
}
.account-tab {
    flex: 1;
    padding: 14px 24px;
    text-align: center;
    font-family: 'Space Mono', monospace;
    font-size: 12px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--muted);
    background: var(--glass);
    border: 1px solid var(--glass-border);
    cursor: pointer;
    transition: all 0.3s;
    border-radius: 0;
}
.account-tab:first-child { border-radius: 12px 0 0 12px; }
.account-tab:last-child { border-radius: 0 12px 12px 0; }
.account-tab.active {
    background: var(--gold-dim);
    color: var(--gold);
    border-color: rgba(240,192,64,0.3);
}
.account-tab:hover:not(.active) {
    background: rgba(255,255,255,0.06);
    color: var(--text);
}

/* Tab Panels */
.tab-panel { display: none; padding: 0 48px 80px; }
.tab-panel.active { display: block; }

/* Section headers */
.panel-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 32px;
}
.panel-header-icon {
    width: 44px; height: 44px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
    background: var(--gold-dim);
    border: 1px solid rgba(240,192,64,0.2);
}
.panel-header h2 {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 32px;
    letter-spacing: 1px;
    margin: 0;
}
.panel-header-count {
    background: var(--glass);
    border: 1px solid var(--glass-border);
    padding: 4px 12px;
    border-radius: 100px;
    font-family: 'Space Mono', monospace;
    font-size: 12px;
    color: var(--muted);
    margin-left: auto;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 80px 40px;
    background: var(--glass);
    border: 1px solid var(--glass-border);
    border-radius: 20px;
}
.empty-state-icon { font-size: 56px; margin-bottom: 16px; opacity: 0.4; }
.empty-state-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 28px;
    margin-bottom: 8px;
    color: var(--muted);
}
.empty-state-desc {
    font-size: 14px;
    color: var(--tiny);
    max-width: 320px;
    margin: 0 auto;
    line-height: 1.7;
}

/* Won Card Enhancements */
.won-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(0,255,209,0.1);
    border: 1px solid rgba(0,255,209,0.25);
    color: var(--neon);
    border-radius: 100px;
    font-size: 10px;
    letter-spacing: 2px;
    text-transform: uppercase;
    padding: 5px 14px;
    font-family: 'Space Mono', monospace;
    margin-bottom: 12px;
    width: fit-content;
}
.won-price {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 28px;
    color: var(--gold);
    margin: 8px 0;
}
.won-date {
    font-size: 12px;
    color: var(--muted);
    font-family: 'Space Mono', monospace;
}
.pay-btn {
    width: 100%; padding: 14px; border: none;
    background: linear-gradient(135deg, var(--neon), #00cc7a);
    color: #000; border-radius: 12px;
    font-family: 'Bebas Neue', sans-serif;
    font-size: 17px; letter-spacing: 2px;
    cursor: pointer; margin-top: 16px;
    transition: all 0.3s;
    font-weight: 700;
    position: relative; overflow: hidden;
}
.pay-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(0,255,209,0.3);
}
.pay-btn.paid {
    background: rgba(0,255,209,0.15);
    color: var(--neon);
    cursor: default;
    border: 1px solid rgba(0,255,209,0.2);
}
.pay-btn.paid:hover { transform: none; box-shadow: none; }

/* Bid status indicator */
.bid-status-winning {
    color: var(--neon);
    font-size: 12px;
    font-family: 'Space Mono', monospace;
    margin-top: 4px;
}
.bid-status-losing {
    color: var(--danger);
    font-size: 12px;
    font-family: 'Space Mono', monospace;
    margin-top: 4px;
}

/* IPL Section */
.ipl-banner {
    margin: 0 48px 40px;
    background: linear-gradient(135deg, rgba(0,255,209,0.06), rgba(240,192,64,0.06));
    border: 1px solid rgba(0,255,209,0.15);
    border-radius: 20px;
    padding: 36px 40px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    flex-wrap: wrap;
    transition: all 0.4s;
}
.ipl-banner:hover {
    border-color: rgba(0,255,209,0.3);
    box-shadow: 0 0 40px rgba(0,255,209,0.08);
}
.ipl-banner-left {
    display: flex;
    align-items: center;
    gap: 20px;
}
.ipl-banner-icon {
    width: 60px; height: 60px;
    background: linear-gradient(135deg, var(--neon), var(--gold));
    border-radius: 16px;
    display: flex; align-items: center; justify-content: center;
    font-size: 28px;
    flex-shrink: 0;
}
.ipl-banner-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 26px;
    letter-spacing: 1px;
}
.ipl-banner-sub {
    font-size: 13px;
    color: var(--muted);
    margin-top: 4px;
}
.ipl-banner-actions {
    display: flex;
    gap: 12px;
    align-items: center;
}
.ipl-btn {
    padding: 12px 28px;
    background: linear-gradient(135deg, var(--neon), var(--gold));
    color: #000;
    border: none;
    border-radius: 12px;
    font-family: 'Bebas Neue', sans-serif;
    font-size: 16px;
    letter-spacing: 2px;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
}
.ipl-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(0,255,209,0.3);
}
.ipl-btn-outline {
    background: transparent;
    border: 1px solid var(--glass-border);
    color: var(--text);
}
.ipl-btn-outline:hover {
    border-color: var(--neon);
    background: rgba(0,255,209,0.06);
    box-shadow: none;
}

/* Responsive */
@media (max-width: 768px) {
    .tab-panel { padding: 0 20px 60px; }
    .ipl-banner { margin: 0 20px 30px; padding: 24px; flex-direction: column; text-align: center; }
    .ipl-banner-left { flex-direction: column; }
    .ipl-banner-actions { justify-content: center; }
    .account-tabs { flex-direction: column; }
    .account-tab { border-radius: 8px !important; }
    .account-stats { flex-direction: column; }
    .account-stat { border-right: none; border-bottom: 1px solid var(--glass-border); }
    .account-stat:last-child { border-bottom: none; }
}
</style>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body>

<!-- CURSOR -->
<div class="cursor" id="cursor"></div>
<div class="cursor-ring" id="cursorRing"></div>

<!-- COSMIC BACKGROUND -->
<div class="cosmos">
    <div class="nebula n1"></div>
    <div class="nebula n2"></div>
    <div class="nebula n3"></div>
</div>
<div class="grid-overlay"></div>

<div class="page">
<!-- NAV -->
<nav>
    <a href="index.php" class="nav-logo">
        <div class="logo-mark">B</div>
        <span class="logo-text">BidNest</span>
    </a>
    <div class="nav-actions">
        <a href="index.php" class="btn-ghost">Home</a>
        <a href="logout.php" class="btn-primary" style="background:#ff3d6a;">Logout</a>
    </div>
</nav>

<!-- PROFILE HEADER -->
<div class="account-hero">
    <div class="account-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
    <div class="account-name"><?= $username ?></div>
    <div class="account-role">● Premium Bidder</div>
    
    <div class="account-stats">
        <div class="account-stat">
            <div class="account-stat-val"><?= $bidCount ?></div>
            <div class="account-stat-label">Total Bids</div>
        </div>
        <div class="account-stat">
            <div class="account-stat-val"><?= $activeBidCount ?></div>
            <div class="account-stat-label">Active</div>
        </div>
        <div class="account-stat">
            <div class="account-stat-val"><?= $winCount ?></div>
            <div class="account-stat-label">Won</div>
        </div>
    </div>
</div>

<!-- IPL BANNER -->
<div class="ipl-banner">
    <div class="ipl-banner-left">
        <div class="ipl-banner-icon">🏏</div>
        <div>
            <div class="ipl-banner-title">IPL Player Auction</div>
            <?php if ($hasApprovedTeam): ?>
                <div class="ipl-banner-sub">Your team "<?= htmlspecialchars($hasApprovedTeam['team_name']) ?>" is approved ✓</div>
            <?php else: ?>
                <div class="ipl-banner-sub">Register your team • Bid live like real IPL</div>
            <?php endif; ?>
        </div>
    </div>
    <div class="ipl-banner-actions">
        <?php if ($hasApprovedTeam): ?>
            <a href="player-auction.php" class="ipl-btn">⚡ Enter Auction</a>
            <a href="my-team.php" class="ipl-btn ipl-btn-outline">My Team</a>
        <?php else: ?>
            <a href="team-registration.php" class="ipl-btn">Register Team</a>
        <?php endif; ?>
    </div>
</div>

<!-- TABS -->
<div class="account-tabs">
    <div class="account-tab active" onclick="switchTab('bids')">⚡ Active Bids</div>
    <div class="account-tab" onclick="switchTab('wins')">🏆 Won Auctions</div>
</div>

<!-- ========== ACTIVE BIDS TAB ========== -->
<div class="tab-panel active" id="tab-bids">
    <div class="panel-header">
        <div class="panel-header-icon">⚡</div>
        <h2>My Active Bids</h2>
        <span class="panel-header-count"><?= $activeBidCount ?> active</span>
    </div>
    
    <?php if (empty($myBids)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">🔍</div>
            <div class="empty-state-title">No Active Bids</div>
            <div class="empty-state-desc">Browse auctions and place your first bid to see them here.</div>
        </div>
    <?php else: ?>
        <div class="featured-grid">
        <?php foreach ($myBids as $bid): 
            $isWinning = ($bid['my_highest_bid'] >= $bid['current_bid']);
        ?>
            <div class="featured-card">
                <div style="position:relative; overflow:hidden;">
                    <img src="<?= htmlspecialchars($bid['image_url']) ?>" alt="<?= htmlspecialchars($bid['title']) ?>" loading="lazy">
                    <?php if ($bid['category']): ?>
                        <div class="fc-category-badge"><?= htmlspecialchars($bid['category']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="fc-body">
                    <div class="fc-label">
                        <div class="ticker-dot"></div>
                        ACTIVE
                    </div>
                    <div class="fc-title"><?= htmlspecialchars($bid['title']) ?></div>
                    
                    <div style="margin-bottom:12px;">
                        <div class="bid-label">Your Highest Bid</div>
                        <div style="font-family:'Bebas Neue',sans-serif; font-size:24px; color:<?= $isWinning ? 'var(--neon)' : 'var(--danger)' ?>;">
                            ₹<?= number_format($bid['my_highest_bid'], 0) ?>
                        </div>
                        <div class="<?= $isWinning ? 'bid-status-winning' : 'bid-status-losing' ?>">
                            <?= $isWinning ? '✓ You\'re winning!' : '⚠ Outbid — bid higher!' ?>
                        </div>
                    </div>
                    
                    <div class="fc-bid-row">
                        <div>
                            <div class="bid-label">Current Bid</div>
                            <div class="bid-amount">₹<?= number_format($bid['current_bid'], 0) ?></div>
                        </div>
                        <div class="bid-timer">
                            <div class="bid-label">Ends In</div>
                            <div class="timer-val" data-endtime="<?= $bid['end_time'] ?>">--:--:--</div>
                        </div>
                    </div>
                    
                    <button class="bid-btn"
                        onclick="showBidModal(<?= $bid['id'] ?>, '<?= addslashes(htmlspecialchars($bid['title'])) ?>', <?= $bid['current_bid'] ?>, <?= $bid['starting_bid'] ?>)">
                        ⚡ <?= $isWinning ? 'INCREASE BID' : 'BID HIGHER' ?>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- ========== WON AUCTIONS TAB ========== -->
<div class="tab-panel" id="tab-wins">
    <div class="panel-header">
        <div class="panel-header-icon">🏆</div>
        <h2>Won Auctions</h2>
        <span class="panel-header-count"><?= $winCount ?> won</span>
    </div>
    
    <?php if (empty($myWins)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">🏆</div>
            <div class="empty-state-title">No Wins Yet</div>
            <div class="empty-state-desc">When you win an auction, it'll appear here with payment options.</div>
        </div>
    <?php else: ?>
        <div class="featured-grid">
        <?php foreach ($myWins as $win):
            $paid = ($win['payment_status'] === 'paid');
        ?>
            <div class="featured-card">
                <div style="position:relative; overflow:hidden;">
                    <img src="<?= htmlspecialchars($win['image_url']) ?>" alt="<?= htmlspecialchars($win['title']) ?>" loading="lazy">
                    <?php if ($win['category']): ?>
                        <div class="fc-category-badge"><?= htmlspecialchars($win['category']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="fc-body">
                    <div class="won-badge">🏆 WON</div>
                    <div class="fc-title"><?= htmlspecialchars($win['title']) ?></div>
                    
                    <div class="won-price">₹<?= number_format($win['winning_bid'], 0) ?></div>
                    <div class="won-date">Won on <?= date('d M Y', strtotime($win['end_time'])) ?></div>
                    
                    <?php if ($paid): ?>
                        <button class="pay-btn paid" disabled>
                            ✓ Payment Completed
                        </button>
                    <?php else: ?>
                        <button class="pay-btn" onclick="payWithRazorpay(<?= $win['id'] ?>, <?= $win['winning_bid'] ?>, '<?= addslashes(htmlspecialchars($win['title'])) ?>')">
                            💳 Pay Now — ₹<?= number_format($win['winning_bid'], 0) ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- BID MODAL -->
<div id="bidModal" class="bid-modal">
    <div class="modal-content">
        <button onclick="closeBidModal()" class="close-btn">×</button>
        <div class="modal-title" id="modalTitle">Place Your Bid</div>
        <div class="modal-item" id="modalItemName"></div>
        <div class="current-bid-label">CURRENT BID</div>
        <div class="current-bid-amount" id="modalCurrentBid">₹0</div>
        <input type="number" id="bidInput" placeholder="Enter your bid">
        <button onclick="confirmBid()" class="confirm-bid-btn">Confirm Bid ⚡</button>
        <div id="bidMessage"></div>
    </div>
</div>

</div><!-- .page -->

<script src="script.js"></script>
<script>
// Tab Switching
function switchTab(tab) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.account-tab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    event.target.classList.add('active');
}

// Timer
setInterval(() => {
    document.querySelectorAll('.timer-val[data-endtime]').forEach(el => {
        const endTime = new Date(el.getAttribute('data-endtime')).getTime();
        const now = Date.now();
        let sec = Math.floor((endTime - now) / 1000);
        if (sec <= 0) {
            el.innerHTML = "Ended";
            el.style.color = "var(--danger)";
            return;
        }
        const h = Math.floor(sec / 3600).toString().padStart(2, '0');
        const m = Math.floor((sec % 3600) / 60).toString().padStart(2, '0');
        const s = (sec % 60).toString().padStart(2, '0');
        el.innerHTML = `${h}:${m}:${s}`;
    });
}, 1000);

// Razorpay Payment
function payWithRazorpay(auctionId, amount, title) {
    const options = {
        "key": "rzp_test_grMytIcY5TuC0o",
        "amount": amount * 100,
        "currency": "INR",
        "name": "BidNest",
        "description": title,
        "handler": function (response) {
            fetch('php/process_payment.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `auction_id=${auctionId}&razorpay_payment_id=${response.razorpay_payment_id}&amount=${amount}`
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert("✅ Payment Successful! Thank you.");
                    location.reload();
                } else {
                    alert("Payment issue. Contact support.");
                }
            });
        },
        "prefill": { "name": "<?= $username ?>" },
        "theme": { "color": "#00ffd1" }
    };
    new Razorpay(options).open();
}
</script>
</body>
</html>