<?php
// admin/dashboard.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
require '../config.php';
// Quick Stats
$totalAuctions = $pdo->query("SELECT COUNT(*) FROM auctions")->fetchColumn();
$activeAuctions = $pdo->query("SELECT COUNT(*) FROM auctions WHERE status = 'active'")->fetchColumn();
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(current_bid), 0) FROM auctions WHERE status = 'ended'")->fetchColumn();
// Dynamic Revenue by Month (Last 6 Months)
$revenueData = $pdo->query("
    SELECT
        DATE_FORMAT(end_time, '%b') as month,
        SUM(current_bid) as revenue
    FROM auctions
    WHERE status = 'ended'
      AND end_time >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(end_time, '%Y-%m')
    ORDER BY end_time ASC
")->fetchAll();
// Prepare data for Chart.js
$months = [];
$revenues = [];
foreach ($revenueData as $row) {
    $months[] = $row['month'];
    $revenues[] = round($row['revenue'] / 10000000, 2); // in Crores
}
// Fill missing months with 0 if needed
$last6Months = [];
$currentMonth = date('M');
for ($i = 5; $i >= 0; $i--) {
    $last6Months[] = date('M', strtotime("-$i months"));
}
$finalMonths = [];
$finalRevenues = [];
foreach ($last6Months as $m) {
    $finalMonths[] = $m;
    $index = array_search($m, $months);
    $finalRevenues[] = ($index !== false) ? $revenues[$index] : 0;
}

// IPL Auction Stats (Sold vs Unsold)
$soldPlayers = $pdo->query("SELECT COUNT(*) FROM players WHERE status = 'sold'")->fetchColumn();
$unsoldPlayers = $pdo->query("SELECT COUNT(*) FROM players WHERE status = 'unsold'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BidNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-card {
            background: var(--surface);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 32px 28px;
            text-align: center;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            height: 100%;
        }
        .dashboard-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 255, 209, 0.15);
            border-color: var(--neon);
        }
        .dashboard-card h2 {
            font-size: 28px;
            margin: 16px 0 8px;
            color: var(--gold);
        }
        .revenue-graph {
            background: var(--surface);
            border-radius: 20px;
            padding: 30px;
            margin-top: 40px;
        }
    </style>
</head>
<body>
    <!-- CURSOR -->
    <div class="cursor" id="cursor"></div>
    <div class="cursor-ring" id="cursorRing"></div>
    <div class="page">
        <nav style="padding:20px; display:flex; justify-content:space-between; background:#0a0a12;">
            <a href="../index.php" class="nav-logo">
                <div class="logo-mark">B</div>
                <span class="logo-text">BidNest</span>
            </a>
            <a href="../logout.php" class="btn-primary" style="background:#ff3d6a;">Logout</a>
        </nav>
        <h1 style="text-align:center; margin:50px 0 40px; color:var(--gold);">Admin Dashboard</h1>
        <!-- Dashboard Cards -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px,1fr)); gap:25px; padding:0 40px;">
          
            <a href="auctions.php" class="dashboard-card">
                <h2>📦 Manage Auctions</h2>
                <p style="color:var(--muted);">Add, edit or delete auctions</p>
            </a>
            <a href="live-bids.php" class="dashboard-card">
                <h2>💰 Live Bids</h2>
                <p style="color:var(--muted);">View all real-time bids</p>
            </a>
            <a href="analytics.php" class="dashboard-card">
                <h2>📊 Auction Analytics</h2>
                <p style="color:var(--muted);">Revenue trends & insights</p>
            </a>
            <!-- IPL PLAYER AUCTION CARD -->
            <a href="../player-auction.php" class="dashboard-card">
                <h2 style="font-size:32px; margin-bottom:10px;">⚾ IPL Player Auction</h2>
                <p style="color:var(--neon);">Manage teams • Control live auction • Bring next player</p>
            </a>

            <!-- NEW: IPL Business Analytics Pie Chart Card -->
            <div class="dashboard-card">
                <h2 style="font-size:28px; margin-bottom:15px;">📊 IPL Auction Stats</h2>
                <canvas id="iplPieChart" height="160"></canvas>
            </div>
        </div>
        <!-- Revenue Over Time Graph -->
        <div class="revenue-graph">
            <h3 style="margin-bottom:20px; color:var(--neon);">Revenue Over Time (Last 6 Months)</h3>
            <canvas id="revenueChart" height="100"></canvas>
        </div>
    </div>
    <script src="../script.js"></script>
    <script>
    const ctx = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($finalMonths) ?>,
            datasets: [{
                label: 'Revenue (₹ Crores)',
                data: <?= json_encode($finalRevenues) ?>,
                borderColor: '#00ffd1',
                backgroundColor: 'rgba(0, 255, 209, 0.1)',
                tension: 0.4,
                borderWidth: 3,
                pointBackgroundColor: '#ff8c42',
                pointRadius: 5
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function(context) {
                            return '₹' + context.raw + ' Cr';
                        }
                    }
                }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(255,255,255,0.08)' },
                    ticks: {
                        color: '#aaa',
                        callback: function(val) { return '₹' + val + ' Cr'; }
                    }
                },
                x: {
                    grid: { color: 'rgba(255,255,255,0.08)' },
                    ticks: { color: '#aaa' }
                }
            }
        }
    });

    // NEW: IPL Pie Chart (Sold vs Unsold)
    new Chart(document.getElementById('iplPieChart'), {
        type: 'pie',
        data: {
            labels: ['Sold Players', 'Unsold Players'],
            datasets: [{
                data: [<?= $soldPlayers ?>, <?= $unsoldPlayers ?>],
                backgroundColor: ['#00ff9d', '#ff3d6a'],
                borderColor: '#0a1428',
                borderWidth: 6
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom', labels: { color: '#fff', font: { size: 14 } } }
            }
        }
    });
    </script>
</body>
</html>