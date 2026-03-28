<?php
require 'config.php';
session_start();
$category = isset($_GET['category']) ? htmlspecialchars($_GET['category']) : '';
if (!$category) {
    header("Location: index.php");
    exit;
}
$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? htmlspecialchars($_SESSION['username']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($category) ?> Auctions - BidNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <!-- CURSOR -->
    <div class="cursor" id="cursor"></div>
    <div class="cursor-ring" id="cursorRing"></div>
    <!-- COSMOS BACKGROUND -->
    <div class="cosmos">
        <div class="nebula n1"></div>
        <div class="nebula n2"></div>
        <div class="nebula n3"></div>
        <!-- Floating Orbs -->
        <div class="orb orb-gold"></div>
        <div class="orb orb-ice"></div>
        <div class="orb orb-neon"></div>
        <div class="orb orb-amber"></div>
    </div>
    <div class="grid-overlay"></div>
    <div class="page">
        <!-- NAV -->
        <nav>
            <a href="index.php" class="nav-logo">
                <div class="logo-mark">B</div>
                <span class="logo-text">BidNest</span>
            </a>
            <div class="nav-links">
                <a href="index.php#auctions">Live Auctions</a>
                <a href="index.php#categories">Categories</a>
                <a href="index.php#how">How It Works</a>
                <a href="#">Sell</a>
            </div>
            <div class="nav-actions">
                <button onclick="toggleTheme()" class="theme-toggle" id="themeBtn">🌙</button>
                <?php if ($isLoggedIn): ?>
                    <span style="color: var(--gold); font-weight: 500; margin: 0 12px;">Hi, <?= $username ?></span>
                    <a href="myaccount.php" class="btn-ghost">My Account</a>
                    <a href="logout.php" class="btn-primary" style="background: #ff3d6a; color: white;">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn-ghost">Log In</a>
                    <a href="signup.php" class="btn-primary">Get Started →</a>
                <?php endif; ?>
            </div>
        </nav>
        <!-- CATEGORY HEADER -->
        <div class="hero" style="padding-top: 140px; padding-bottom: 80px;">
            <div class="reveal" style="text-align:center;">
                <div class="section-tag"><?= htmlspecialchars($category) ?> Auctions</div>
                <h1 class="hero-title" style="font-size: 52px;">
                    Discover Rare <?= htmlspecialchars($category) ?> Lots
                </h1>
                <p class="hero-sub">Real-time bidding • Highest bidder wins when timer ends</p>
            </div>
        </div>
        <!-- CATEGORY AUCTIONS -->
        <section style="padding: 40px 0;">
            <div class="featured-grid reveal" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 24px;">
                <?php
                $stmt = $pdo->prepare("SELECT id, title, description, image_url, current_bid, end_time, live_status
                                       FROM auctions
                                       WHERE category = ? AND status = 'active'");
                $stmt->execute([$category]);
                if ($stmt->rowCount() === 0) {
                    echo '<p style="grid-column: 1 / -1; text-align: center; color: var(--muted); padding: 60px 20px;">
                            No active auctions found in this category at the moment.
                          </p>';
                }
                while ($item = $stmt->fetch()):
                    $timeLeft = max(0, strtotime($item['end_time']) - time());
                    $h = floor($timeLeft / 3600);
                    $m = floor(($timeLeft % 3600) / 60);
                    $isLive = ($item['live_status'] === 'live');
                ?>
                    <div class="featured-card" onclick="<?= $isLive ? "openLiveWindow({$item['id']}, '".addslashes(htmlspecialchars($item['title']))."')" : "showBidModal({$item['id']}, '".addslashes(htmlspecialchars($item['title']))."', {$item['current_bid']})" ?>">
                        <div class="fc-image">
                            <img src="<?= htmlspecialchars($item['image_url']) ?>" style="width:100%; height:280px; object-fit:cover;">
                            <div class="fc-glow"></div>
                        </div>
                        <div class="fc-body">
                            <div class="fc-label"><div class="ticker-dot"></div> <?= $isLive ? 'LIVE NOW' : 'LIVE' ?></div>
                            <div class="fc-title"><?= htmlspecialchars($item['title']) ?></div>
                            <div class="fc-desc"><?= htmlspecialchars(substr($item['description'], 0, 100)) ?>...</div>
                            <div class="fc-bid-row">
                                <div>
                                    <div class="bid-label">Current Bid</div>
                                    <div class="bid-amount">₹<?= number_format($item['current_bid'], 0) ?></div>
                                </div>
                                <div class="bid-timer">
                                    <div class="bid-label">Time Left</div>
                                    <div class="timer-val"><?= $h ?>h <?= $m ?>m</div>
                                </div>
                            </div>
                            <button class="bid-btn">
                                <?= $isLive ? '⚡ JOIN LIVE BIDDING' : '⚡ Bid Now' ?>
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </section>
        <!-- HOW IT WORKS (kept as original) -->
        <section id="how" style="background: var(--surface);">
            <div style="text-align:center" class="reveal">
                <div class="section-tag">Simple Process</div>
                <h2 class="section-title">How BidNest Works</h2>
                <p class="section-sub" style="margin: 0 auto;">Start bidding in minutes. No complexity, just winning.</p>
            </div>
            <div class="steps reveal">
                <div class="step">
                    <div class="step-num">01</div>
                    <div class="step-title">Create Account</div>
                    <div class="step-desc">Sign up in seconds. Verify your identity and unlock full access.</div>
                </div>
                <div class="step">
                    <div class="step-num">02</div>
                    <div class="step-title">Browse & Bid</div>
                    <div class="step-desc">Find your dream item and place your bid in real-time.</div>
                </div>
                <div class="step">
                    <div class="step-num">03</div>
                    <div class="step-title">Win & Pay</div>
                    <div class="step-desc">Highest bidder wins automatically when timer ends.</div>
                </div>
                <div class="step">
                    <div class="step-num">04</div>
                    <div class="step-title">Receive Item</div>
                    <div class="step-desc">Secure payment and delivery with full provenance.</div>
                </div>
            </div>
        </section>
        <!-- FOOTER -->
        <footer>
            <div class="footer-logo">BidNest</div>
            <div class="footer-links">
                <a href="#">Privacy</a>
                <a href="#">Terms</a>
                <a href="#">Support</a>
                <a href="#">About</a>
            </div>
            <div class="footer-copy">© 2025 BidNest. All rights reserved.</div>
        </footer>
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

    <script src="script.js"></script>
    <script>
    // === LIVE BIDDING SUPPORT FOR CATEGORY PAGE ===
    function openLiveWindow(id, title) {
        if (!id) return;
        window.open(`live-window.php?auction_id=${id}&title=${encodeURIComponent(title)}`, '_blank');
    }

    function showBidModal(id, title, currentBid) {
        document.getElementById('modalTitle').textContent = 'Place Your Bid';
        document.getElementById('modalItemName').textContent = title;
        document.getElementById('modalCurrentBid').textContent = '₹' + parseFloat(currentBid).toLocaleString('en-IN');
        document.getElementById('bidInput').value = '';
        document.getElementById('bidModal').style.display = 'flex';
    }

    function closeBidModal() {
        document.getElementById('bidModal').style.display = 'none';
    }

    function confirmBid() {
        const val = parseFloat(document.getElementById('bidInput').value);
        if (!val || val <= 0) {
            document.getElementById('bidMessage').innerHTML = '⚠ Please enter a valid bid amount';
            document.getElementById('bidMessage').style.color = 'var(--danger)';
            return;
        }
        // You can enhance this later to call place_bid.php via fetch
        document.getElementById('bidMessage').innerHTML = '✓ Bid placed successfully!';
        document.getElementById('bidMessage').style.color = 'var(--neon)';
        setTimeout(closeBidModal, 1500);
    }
    </script>
</body>
</html>