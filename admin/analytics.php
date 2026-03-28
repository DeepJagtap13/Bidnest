<?php
// admin/analytics.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
require '../config.php';
// Total Auctions & Revenue
$totalAuctions = $pdo->query("SELECT COUNT(*) FROM auctions")->fetchColumn();
$activeAuctions = $pdo->query("SELECT COUNT(*) FROM auctions WHERE status = 'active'")->fetchColumn();
$endedAuctions = $pdo->query("SELECT COUNT(*) FROM auctions WHERE status = 'ended'")->fetchColumn();
$totalRevenue = $pdo->query("SELECT SUM(current_bid) FROM auctions WHERE status = 'ended'")->fetchColumn() ?? 0;
// Top Categories
$catStmt = $pdo->query("
    SELECT category, COUNT(*) as count, SUM(current_bid) as revenue
    FROM auctions
    GROUP BY category
    ORDER BY revenue DESC
");
$categories = $catStmt->fetchAll();
// Top 5 Highest Bids
$topBids = $pdo->query("
    SELECT a.title, u.username, b.bid_amount
    FROM bids b
    JOIN auctions a ON b.auction_id = a.id
    JOIN users u ON b.user_id = u.id
    ORDER BY b.bid_amount DESC
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auction Analytics - BidNest Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styles.css">
    <style>
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0 25px rgba(0,255,209,0.3);
        }
        .stat-number {
            font-size: 2.8rem;
            font-weight: 700;
            color: var(--neon);
            margin: 10px 0;
        }
        .chart-container {
            background: var(--surface);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 30px;
        }
        .detail-section {
            display: none;
            margin-top: 30px;
            background: var(--surface);
            border-radius: 16px;
            padding: 30px;
        }
        .detail-section.active {
            display: block;
        }
    </style>
</head>
<body>
    <!-- CURSOR -->
    <div class="cursor" id="cursor"></div>
    <div class="cursor-ring" id="cursorRing"></div>
    <div class="page">
        <nav style="padding:20px; display:flex; justify-content:space-between; background:#0a0a12;">
            <a href="../index.php" class="nav-logo">BidNest</a>
            <a href="dashboard.php" class="btn-ghost">← Dashboard</a>
            <a href="../logout.php" style="background:#ff3d6a; color:white; padding:10px 24px; border-radius:50px;">Logout</a>
        </nav>
        <h2 style="text-align:center; margin:40px 0 30px; color:var(--gold);">Auction Analytics</h2>
        <!-- Overview Stats -->
        <div class="analytics-grid">
            <div class="stat-card" onclick="showSection('total')">
                <div class="stat-number"><?= number_format($totalAuctions) ?></div>
                <div>Total Auctions</div>
            </div>
            <div class="stat-card" onclick="showSection('active')">
                <div class="stat-number"><?= number_format($activeAuctions) ?></div>
                <div>Active Auctions</div>
            </div>
            <div class="stat-card" onclick="showSection('ended')">
                <div class="stat-number"><?= number_format($endedAuctions) ?></div>
                <div>Ended Auctions</div>
            </div>
            <div class="stat-card" onclick="showSection('revenue')">
                <div class="stat-number">₹<?= number_format($totalRevenue / 10000000, 2) ?> Cr</div>
                <div>Total Revenue</div>
            </div>
        </div>

        <!-- Detail Sections -->
        <div id="detail-total" class="detail-section active">
            <h3>All Auctions</h3>
            <?php include 'auctions_list.php'; ?>
        </div>

        <div id="detail-active" class="detail-section">
            <h3>Active Auctions</h3>
            <?php include 'active_auctions_list.php'; ?>
        </div>

        <div id="detail-ended" class="detail-section">
            <h3>Ended Auctions</h3>
            <?php include 'ended_auctions_list.php'; ?>
        </div>

        <div id="detail-revenue" class="detail-section">
            <h3>Total Revenue Breakdown</h3>
            <p style="font-size:28px; color:var(--gold);">Total Revenue Generated: ₹<?= number_format($totalRevenue) ?></p>
        </div>

        <!-- Top Categories -->
        <div class="chart-container">
            <h3 style="margin-bottom:20px;">Top Categories by Revenue</h3>
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#1f1f2e;">
                        <th style="padding:12px; text-align:left;">Category</th>
                        <th style="padding:12px;">Auctions</th>
                        <th style="padding:12px;">Revenue (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td style="padding:12px;"><?= htmlspecialchars($cat['category']) ?></td>
                        <td style="padding:12px; text-align:center;"><?= $cat['count'] ?></td>
                        <td style="padding:12px; text-align:right;">₹<?= number_format($cat['revenue'], 0) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <!-- Top 5 Highest Bids -->
        <div class="chart-container">
            <h3 style="margin-bottom:20px;">Highest Bids</h3>
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#1f1f2e;">
                        <th style="padding:12px; text-align:left;">Auction</th>
                        <th style="padding:12px;">Bidder</th>
                        <th style="padding:12px; text-align:right;">Bid Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topBids as $bid): ?>
                    <tr>
                        <td style="padding:12px;"><?= htmlspecialchars($bid['title']) ?></td>
                        <td style="padding:12px;"><?= htmlspecialchars($bid['username']) ?></td>
                        <td style="padding:12px; text-align:right; color:var(--gold);">₹<?= number_format($bid['bid_amount'], 0) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script src="../script.js"></script>
    <script>
    function showSection(section) {
        document.querySelectorAll('.detail-section').forEach(el => el.classList.remove('active'));
        document.getElementById('detail-' + section).classList.add('active');
    }
    </script>
</body>
</html>