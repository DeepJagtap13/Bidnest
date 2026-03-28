<?php
// admin/bids.php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../php/admin_login.php");
    exit;
}
require '../config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Bids - BidNest Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/admin.css">
    <style>
        .bids-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--surface);
            border-radius: 16px;
            overflow: hidden;
        }
        .bids-table th {
            background: #1a1a24;
            padding: 16px 20px;
            text-align: left;
            color: var(--gold);
        }
        .bids-table td {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        .bids-table tr:hover {
            background: rgba(255,255,255,0.03);
        }
    </style>
</head>
<body>
    <!-- CURSOR -->
    <div class="cursor" id="cursor"></div>
    <div class="cursor-ring" id="cursorRing"></div>

    <div class="page">
        <nav>
            <a href="../index.php" class="nav-logo">
                <div class="logo-mark">B</div>
                <span class="logo-text">BidNest</span>
            </a>
            <div style="margin-left:auto; display:flex; gap:15px; align-items:center;">
                <a href="dashboard.php" class="btn-ghost">← Dashboard</a>
                <a href="../php/admin_logout.php" class="btn-primary" style="background:#ff3d6a;">Logout</a>
            </div>
        </nav>

        <div style="padding:40px 20px;">
            <h1 class="section-title">Live Bids</h1>
            <p class="section-sub">Recent bidding activity across all auctions</p>

            <table class="bids-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Auction</th>
                        <th>Bid Amount</th>
                        <th>Auction Status</th>
                    </tr>
                </thead>
                <tbody id="bids-body">
                    <!-- Filled by JavaScript -->
                </tbody>
            </table>
        </div>
    </div>

    <script src="../script.js"></script>
    <script>
    function loadLiveBids() {
        fetch('../php/get_live_bids.php')
            .then(r => r.json())
            .then(data => {
                if (!data.success) return;
                
                const tbody = document.getElementById('bids-body');
                tbody.innerHTML = '';
                
                data.bids.forEach(bid => {
                    const row = `
                        <tr>
                            <td>${new Date(bid.created_at).toLocaleString()}</td>
                            <td>${bid.username}</td>
                            <td>${bid.auction_title}</td>
                            <td style="color:var(--gold); font-weight:600;">$${parseFloat(bid.bid_amount).toLocaleString()}</td>
                            <td>${bid.auction_status}</td>
                        </tr>`;
                    tbody.innerHTML += row;
                });
            });
    }

    // Load bids on page load and refresh every 5 seconds
    window.addEventListener('load', () => {
        loadLiveBids();
        setInterval(loadLiveBids, 5000);
    });
    </script>
</body>
</html>