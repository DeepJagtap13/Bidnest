<?php
// admin/live-bids.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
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
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
    <!-- CURSOR -->
    <div class="cursor" id="cursor"></div>
    <div class="cursor-ring" id="cursorRing"></div>

    <div class="page">
        <nav style="padding:20px; display:flex; justify-content:space-between; background:#0a0a12;">
            <a href="../index.php" class="nav-logo">BidNest</a>
            <a href="dashboard.php" class="btn-ghost">← Dashboard</a>
            <a href="../logout.php" class="btn-primary" style="background:#ff3d6a;">Logout</a>
        </nav>

        <h2 style="text-align:center; margin:50px 0 30px;">Live Bids Dashboard</h2>

        <div id="liveAuctionsContainer" class="featured-grid" style="padding:0 40px; min-height:400px;"></div>
    </div>

    <script src="../script.js"></script>
    <script>
    function loadLiveAuctions() {
        fetch('../php/get_live_auctions.php')   // ← CORRECT PATH (one ../ only)
            .then(r => {
                if (!r.ok) throw new Error('Network response was not ok');
                return r.json();
            })
            .then(data => {
                let html = '';
                if (!data || data.length === 0) {
                    html = '<p style="grid-column:1/-1; text-align:center; color:var(--muted); padding:100px 20px;">No active auctions at the moment.</p>';
                } else {
                    data.forEach(item => {
                        const isLive = item.live_status === 'live';
                        html += `
                        <div class="featured-card">
                            <img src="${item.image_url || 'https://via.placeholder.com/300x200'}" 
                                 style="height:220px; object-fit:cover; border-radius:12px;">
                            <h3 style="margin:15px 0 8px;">${item.title}</h3>
                            <p style="color:var(--muted); margin-bottom:12px;">${item.category}</p>
                            <p style="font-size:1.4rem; color:var(--gold); margin-bottom:15px;">
                                ₹${parseFloat(item.current_bid || 0).toLocaleString('en-IN')}
                            </p>
                            ${isLive ? 
                                `<button onclick="openLiveWindow(${item.id}, '${item.title.replace(/'/g,"\\'")}')" 
                                         style="background:#00ffd1; color:#000; width:100%; padding:14px; border-radius:12px;">
                                    Open Live Window ⚡
                                </button>` : 
                                `<button onclick="startLive(${item.id}, ${item.title.includes('Rolex') ? 10 : 5})" 
                                         style="background:#ff8c42; color:white; width:100%; padding:14px; border-radius:12px;">
                                    Start ${item.title.includes('Rolex') ? '10-min' : '5-min'} Live
                                </button>`
                            }
                        </div>`;
                    });
                }
                document.getElementById('liveAuctionsContainer').innerHTML = html;
            })
            .catch(err => {
                console.error('Fetch error:', err);
                document.getElementById('liveAuctionsContainer').innerHTML = 
                    '<p style="grid-column:1/-1; text-align:center; color:var(--danger); padding:80px;">Failed to load live auctions.<br>Check console (F12) for details.</p>';
            });
    }

    function startLive(id, minutes) {
        if (confirm(`Start ${minutes}-minute live bidding?`)) {
            fetch('../php/start_live.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `id=${id}&minutes=${minutes}`
            }).then(() => loadLiveAuctions());
        }
    }

    function openLiveWindow(id, title) {
        window.open(`../live-window.php?auction_id=${id}&title=${encodeURIComponent(title)}`, '_blank');
    }

    window.onload = () => {
        loadLiveAuctions();
        setInterval(loadLiveAuctions, 8000);
    };
    </script>
</body>
</html>