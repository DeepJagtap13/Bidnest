<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php"); 
    exit;
}

// Total Stats
$soldCount = $pdo->query("SELECT COUNT(*) FROM players WHERE status = 'sold'")->fetchColumn();
$unsoldCount = $pdo->query("SELECT COUNT(*) FROM players WHERE status = 'unsold'")->fetchColumn();
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(sold_price), 0) FROM players WHERE status = 'sold'")->fetchColumn();

// All Players
$allPlayers = $pdo->query("
    SELECT 
        p.id, p.name, p.role, p.image_url, p.runs, p.average, 
        p.wickets, p.strike_rate, p.base_price, p.status, 
        p.sold_price, COALESCE(ut.team_name, '—') as team_name 
    FROM players p 
    LEFT JOIN user_teams ut ON ut.user_id = p.sold_to_team_id 
    ORDER BY p.status, p.sold_price DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IPL Auction Analytics - BidNest Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .analytics-card { background:#1e2a44; border-radius:24px; padding:30px; text-align:center; }
        .stat-number { font-size:48px; font-weight:700; }
        .player-row { cursor:pointer; transition:0.3s; }
        .player-row:hover { background:#13223f; }
        .modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:9999; align-items:center; justify-content:center; }
        .modal-content { background:#1e2a44; border-radius:28px; max-width:700px; width:90%; padding:30px; position:relative; }
        #iplPieChart { max-width: 280px; margin: 0 auto; }
    </style>
</head>
<body style="background:#0a1428;color:white">

    <!-- CURSOR -->
    <div class="cursor" id="cursor"></div>
    <div class="cursor-ring" id="cursorRing"></div>

    <nav style="background:#1e2a44;padding:20px;display:flex;justify-content:space-between">
        <a href="admin/dashboard.php" class="nav-logo">
            <div class="logo-mark">B</div>
            <span class="logo-text">BidNest</span>
        </a>
        <h1>IPL AUCTION ANALYTICS</h1>
    </nav>

    <div style="max-width:1300px;margin:40px auto;padding:0 40px">

        <!-- KPI Cards -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:25px;margin-bottom:40px">
            <div class="analytics-card">
                <h3>Sold Players</h3>
                <h1 class="stat-number" style="color:#00ff9d"><?= $soldCount ?></h1>
            </div>
            <div class="analytics-card">
                <h3>Unsold Players</h3>
                <h1 class="stat-number" style="color:#ff3d6a"><?= $unsoldCount ?></h1>
            </div>
            <div class="analytics-card">
                <h3>Total Revenue</h3>
                <h1 class="stat-number" style="color:#ffd700">₹<?= number_format($totalRevenue, 0) ?></h1>
            </div>
        </div>

        <!-- Small Pie Chart (80px height) -->
        <div class="analytics-card" style="margin-bottom:50px;">
            <h3 style="margin-bottom:15px;">Sold vs Unsold Players</h3>
            <canvas id="iplPieChart" height="80"></canvas>
        </div>

        <!-- All Players Table -->
        <h2 style="margin-bottom:20px;">All Players Status</h2>
        <table style="width:100%;background:#1e2a44;border-radius:24px;overflow:hidden">
            <thead style="background:#13223f">
                <tr>
                    <th style="padding:18px;text-align:left">Player</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Team</th>
                    <th style="text-align:right">Price</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allPlayers as $p): ?>
                <tr class="player-row" onclick="showPlayerModal(<?= htmlspecialchars(json_encode($p)) ?>)">
                    <td style="padding:18px"><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= htmlspecialchars($p['role']) ?></td>
                    <td><strong style="color:<?= $p['status']=='sold'?'#00ff9d':'#ff3d6a' ?>"><?= strtoupper($p['status']) ?></strong></td>
                    <td><?= htmlspecialchars($p['team_name']) ?></td>
                    <td style="text-align:right;padding:18px">
                        <?= $p['sold_price'] ? '₹'.number_format($p['sold_price'],0) : '—' ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- PLAYER DETAIL MODAL -->
    <div id="playerModal" class="modal">
        <div class="modal-content">
            <span onclick="closeModal()" style="position:absolute;top:20px;right:30px;font-size:40px;cursor:pointer;color:#ff3d6a;">×</span>
            <div id="modalImage" style="width:100%;height:320px;background:#13223f;border-radius:20px;margin-bottom:20px;background-size:cover;background-position:center;"></div>
            <h2 id="modalName" style="margin:0 0 8px;font-size:36px;"></h2>
            <p id="modalRole" style="color:#00ffd1;font-size:22px;margin-bottom:20px;"></p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:30px;">
                <div><strong>Runs:</strong> <span id="modalRuns"></span></div>
                <div><strong>Average:</strong> <span id="modalAverage"></span></div>
                <div><strong>Wickets:</strong> <span id="modalWickets"></span></div>
                <div><strong>Strike Rate:</strong> <span id="modalStrikeRate"></span></div>
            </div>
            <div style="background:#13223f;padding:20px;border-radius:20px;font-size:24px;">
                <strong>Sold For:</strong> <span id="modalPrice" style="color:#ffd700;"></span><br>
                <strong>Sold To:</strong> <span id="modalTeam"></span>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        window.addEventListener('load', function() {
            if (typeof initCursor === 'function') initCursor();

            // Small Pie Chart (80px height)
            new Chart(document.getElementById('iplPieChart'), {
                type: 'pie',
                data: {
                    labels: ['Sold Players', 'Unsold Players'],
                    datasets: [{
                        data: [<?= $soldCount ?>, <?= $unsoldCount ?>],
                        backgroundColor: ['#00ff9d', '#ff3d6a'],
                        borderColor: '#0a1428',
                        borderWidth: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { 
                            position: 'bottom', 
                            labels: { color: '#fff', font: { size: 14 } } 
                        }
                    }
                }
            });
        });

        function showPlayerModal(player) {
            document.getElementById('modalImage').style.backgroundImage = `url('${player.image_url}')`;
            document.getElementById('modalName').textContent = player.name;
            document.getElementById('modalRole').textContent = player.role;
            document.getElementById('modalRuns').textContent = player.runs || 0;
            document.getElementById('modalAverage').textContent = player.average || 0;
            document.getElementById('modalWickets').textContent = player.wickets || 0;
            document.getElementById('modalStrikeRate').textContent = player.strike_rate || 0;
            document.getElementById('modalPrice').textContent = player.sold_price ? '₹' + Number(player.sold_price).toLocaleString('en-IN') : 'Not Sold';
            document.getElementById('modalTeam').textContent = player.team_name;
            document.getElementById('playerModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('playerModal').style.display = 'none';
        }

        document.getElementById('playerModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    </script>
</body>
</html>