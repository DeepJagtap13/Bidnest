<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}
$userId = $_SESSION['user_id'];

// Get user's team
$stmt = $pdo->prepare("SELECT * FROM user_teams WHERE user_id = ? AND status = 'approved'");
$stmt->execute([$userId]);
$team = $stmt->fetch();

if (!$team) {
    header("Location: team-registration.php"); exit;
}

// Bought players with full stats
$stmt = $pdo->prepare("
    SELECT p.*, b.bid_amount as purchase_price 
    FROM players p 
    JOIN player_auction_bids b ON b.player_id = p.id 
    WHERE b.user_id = ? AND p.status = 'sold'
    ORDER BY b.bid_time DESC
");
$stmt->execute([$userId]);
$boughtPlayers = $stmt->fetchAll();

$totalSpent = array_sum(array_column($boughtPlayers, 'purchase_price'));
$remainingPurse = $team['purse_amount'] - $totalSpent;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My IPL Team - BidNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .team-header { background: linear-gradient(135deg, #1e2a44, #13223f); border-radius: 28px; padding: 40px; margin-bottom: 40px; }
        .player-card { transition: all 0.3s; cursor: pointer; }
        .player-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,255,209,0.3); }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 9999; align-items: center; justify-content: center; }
        .modal-content { background: #1e2a44; border-radius: 28px; max-width: 700px; width: 90%; padding: 30px; position: relative; }
    </style>
</head>
<body>
    <div class="cursor" id="cursor"></div>
    <div class="cursor-ring" id="cursorRing"></div>
    <div class="page">

        <nav style="background:#0a1428;padding:20px;display:flex;justify-content:space-between">
            <a href="index.php" class="nav-logo"><div class="logo-mark">B</div><span class="logo-text">BidNest</span></a>
            <h1 style="margin:0;font-size:32px;">⚾ MY IPL TEAM</h1>
            <a href="myaccount.php" class="btn-hero">← Back to Account</a>
        </nav>

        <!-- Team Header -->
        <div class="team-header">
            <h2 style="margin:0 0 10px; font-size:42px;"><?= htmlspecialchars($team['team_name']) ?></h2>
            <div style="display:flex; gap:60px; font-size:22px;">
                <div><strong>Remaining Purse:</strong> <span style="color:#00ff9d;">₹<?= number_format($remainingPurse, 0) ?></span></div>
                <div><strong>Total Spent:</strong> ₹<?= number_format($totalSpent, 0) ?></div>
                <div><strong>Players Bought:</strong> <?= count($boughtPlayers) ?></div>
            </div>
        </div>

        <!-- Purchased Players -->
        <h2 style="margin-bottom:25px;">Purchased Players</h2>
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:25px;">
            <?php foreach ($boughtPlayers as $p): ?>
            <div class="player-card" style="background:#1e2a44; border-radius:24px; overflow:hidden; padding:20px;" 
                 onclick="showPlayerModal(<?= htmlspecialchars(json_encode($p)) ?>)">
                <img src="<?= htmlspecialchars($p['image_url']) ?>" style="width:100%; height:220px; object-fit:cover; border-radius:16px;">
                <h3 style="margin:15px 0 5px;"><?= htmlspecialchars($p['name']) ?></h3>
                <p style="color:#00ffd1; margin:0 0 15px;"><?= htmlspecialchars($p['role']) ?></p>
                <div style="font-size:24px; color:#ffd700;">₹<?= number_format($p['purchase_price'], 0) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- PLAYER DETAIL MODAL -->
    <div id="playerModal" class="modal">
        <div class="modal-content">
            <span onclick="closeModal()" style="position:absolute; top:20px; right:30px; font-size:40px; cursor:pointer; color:#ff3d6a;">×</span>
            
            <div id="modalImage" style="width:100%; height:320px; background:#13223f; border-radius:20px; margin-bottom:20px; background-size:cover; background-position:center;"></div>
            
            <h2 id="modalName" style="margin:0 0 8px; font-size:36px;"></h2>
            <p id="modalRole" style="color:#00ffd1; font-size:22px; margin-bottom:20px;"></p>
            
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:30px;">
                <div><strong>Runs:</strong> <span id="modalRuns"></span></div>
                <div><strong>Average:</strong> <span id="modalAverage"></span></div>
                <div><strong>Wickets:</strong> <span id="modalWickets"></span></div>
                <div><strong>Strike Rate:</strong> <span id="modalStrikeRate"></span></div>
            </div>
            
            <div style="background:#13223f; padding:20px; border-radius:20px; font-size:24px;">
                <strong>Sold For:</strong> <span id="modalPrice" style="color:#ffd700;"></span><br>
                <strong>Sold To:</strong> <span id="modalTeam"></span>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        function showPlayerModal(player) {
            document.getElementById('modalImage').style.backgroundImage = `url('${player.image_url}')`;
            document.getElementById('modalName').textContent = player.name;
            document.getElementById('modalRole').textContent = player.role;
            document.getElementById('modalRuns').textContent = player.runs || 0;
            document.getElementById('modalAverage').textContent = player.average || 0;
            document.getElementById('modalWickets').textContent = player.wickets || 0;
            document.getElementById('modalStrikeRate').textContent = player.strike_rate || 0;
            document.getElementById('modalPrice').textContent = '₹' + Number(player.purchase_price).toLocaleString('en-IN');
            document.getElementById('modalTeam').textContent = "<?= htmlspecialchars($team['team_name']) ?>";
            document.getElementById('playerModal').style.display = 'flex';
        }
        function closeModal() {
            document.getElementById('playerModal').style.display = 'none';
        }
        // Close modal when clicking outside
        document.getElementById('playerModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    </script>
</body>
</html>