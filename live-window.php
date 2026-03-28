<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$auction_id = isset($_GET['auction_id']) ? (int)$_GET['auction_id'] : 0;
$title = isset($_GET['title']) ? htmlspecialchars($_GET['title']) : 'Live Auction';
if ($auction_id <= 0) {
    die("Invalid auction");
}
// Get current auction details
$stmt = $pdo->prepare("SELECT id, title, current_bid, live_status, live_end_time FROM auctions WHERE id = ?");
$stmt->execute([$auction_id]);
$auction = $stmt->fetch();
if (!$auction || $auction['live_status'] !== 'live') {
    die("This auction is not live right now.");
}
// Calculate remaining time from server
$remainingSeconds = strtotime($auction['live_end_time']) - time();
if ($remainingSeconds < 0) $remainingSeconds = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Bidding - <?= htmlspecialchars($title) ?> | BidNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        body { background: #03020a; color: white; font-family: 'DM Sans', sans-serif; overflow: hidden; }
        .live-container { height: 100vh; display: flex; flex-direction: column; }
        .live-header { background: rgba(0,0,0,0.8); padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .live-title { font-size: 28px; font-weight: 700; }
        .live-timer { font-size: 48px; font-weight: 700; color: #00ffd1; text-shadow: 0 0 20px #00ffd1; }
        .live-main { flex: 1; display: flex; padding: 30px; gap: 30px; }
        .live-left { flex: 2; background: rgba(255,255,255,0.03); border-radius: 20px; padding: 30px; text-align: center; }
        .live-right { flex: 1; background: rgba(255,255,255,0.03); border-radius: 20px; padding: 20px; overflow-y: auto; }
        .current-bid { font-size: 52px; color: var(--gold); margin: 20px 0; }
        .bid-input { width: 100%; padding: 18px; font-size: 20px; background: #111; border: 2px solid #00ffd1; border-radius: 12px; color: white; margin: 15px 0; }
        .place-btn { width: 100%; padding: 18px; background: linear-gradient(90deg, #ff8c42, #f0c040); color: #000; font-size: 22px; font-weight: 700; border: none; border-radius: 12px; cursor: pointer; }
        .bid-list { margin-top: 20px; }
        .bid-item { padding: 12px; background: rgba(255,255,255,0.05); margin-bottom: 8px; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="live-container">
        <div class="live-header">
            <div class="live-title"><?= htmlspecialchars($title) ?></div>
            <div class="live-timer" id="liveTimer"><?= gmdate("i:s", $remainingSeconds) ?></div>
            <button onclick="window.close()" style="background:#ff3d6a; color:white; padding:8px 20px; border:none; border-radius:8px;">Leave Live</button>
        </div>
        <div class="live-main">
            <!-- Left Side - Big Bid Area -->
            <div class="live-left">
                <h2 style="margin-bottom:10px;">Current Highest Bid</h2>
                <div class="current-bid" id="currentBid">₹<?= number_format($auction['current_bid'], 0) ?></div>
              
                <input type="number" id="bidAmount" class="bid-input" placeholder="Enter your bid amount" min="<?= $auction['current_bid'] + 1000 ?>">
              
                <button onclick="placeLiveBid()" class="place-btn" id="placeBtn">PLACE BID NOW ⚡</button>
            </div>
            <!-- Right Side - Recent Bids -->
            <div class="live-right">
                <h3 style="margin-bottom:15px; color:#00ffd1;">Recent Bids</h3>
                <div class="bid-list" id="bidList"></div>
            </div>
        </div>
    </div>
    <script src="script.js"></script>
    <script>
    let auctionId = <?= $auction_id ?>;
    let currentBid = <?= $auction['current_bid'] ?>;

    function placeLiveBid() {
        const amount = parseFloat(document.getElementById('bidAmount').value);
        if (!amount || amount <= currentBid) {
            alert("Bid must be higher than current bid!");
            return;
        }
        fetch('php/place_live_bid.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `auction_id=${auctionId}&bid_amount=${amount}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                currentBid = amount;
                document.getElementById('currentBid').textContent = '₹' + amount.toLocaleString('en-IN');
                document.getElementById('bidAmount').value = '';
                loadRecentBids();
            } else {
                alert(data.message || "Bid failed");
            }
        });
    }
    function loadRecentBids() {
        fetch(`php/get_live_bids.php?auction_id=${auctionId}`)
            .then(r => r.json())
            .then(bids => {
                let html = '';
                bids.forEach(b => {
                    html += `<div class="bid-item">
                        <strong>${b.username}</strong> bid ₹${parseFloat(b.bid_amount).toLocaleString('en-IN')}
                        <small style="float:right; color:var(--muted);">${b.time}</small>
                    </div>`;
                });
                document.getElementById('bidList').innerHTML = html || '<p style="color:var(--muted);">No bids yet. Be the first!</p>';
            });
    }
    // Synchronized Timer
    let timeLeft = <?= $remainingSeconds ?>;
    const timerEl = document.getElementById('liveTimer');
    const placeBtn = document.getElementById('placeBtn');

    const countdown = setInterval(() => {
        if (timeLeft > 0) {
            timeLeft--;
            let min = Math.floor(timeLeft / 60);
            let sec = timeLeft % 60;
            timerEl.textContent = `${min.toString().padStart(2,'0')}:${sec.toString().padStart(2,'0')}`;
        } else {
            timerEl.textContent = "00:00";
            timerEl.style.color = "#ff3d6a";
            placeBtn.disabled = true;
            placeBtn.style.background = "#555";
            placeBtn.textContent = "BIDDING CLOSED";
            clearInterval(countdown);

            // AUTO END AUCTION WHEN TIMER REACHES 00:00
            fetch('php/end_auction.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + auctionId
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert("🎉 Live auction has ended! Winner has been declared.");
                }
            });
        }
    }, 1000);

    // Load bids every 2 seconds
    setInterval(loadRecentBids, 2000);
    loadRecentBids();
    </script>
</body>
</html>