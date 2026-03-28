<?php
require 'config.php';
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? htmlspecialchars($_SESSION['username']) : '';
// Real stats
$activeAuctions = $pdo->query("SELECT COUNT(*) FROM auctions WHERE status = 'active'")->fetchColumn();
$registeredBidders = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BidNest — Premium Auction Platform</title>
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
                <a href="#auctions">Live Auctions</a>
                <a href="#categories">Categories</a>
                <a href="#how">How It Works</a>
                <a href="sell.php">Sell</a>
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
        <!-- HERO -->
        <div class="hero">
            <div class="hero-eyebrow">Live Auctions Happening Now</div>
            <h1 class="hero-title">
                <span class="line1">Bid Smart</span>
                <span class="line2">Win Big</span>
            </h1>
            <p class="hero-sub">The world's most exclusive auction platform. Rare collectibles, luxury real estate, and dream cars — all under one roof.</p>
            <div class="hero-cta">
                <a href="#auctions" class="btn-hero">⚡ Explore Auctions</a>
                <a href="signup.php" class="btn-outline-hero">Create Account</a>
            </div>
            <!-- LIVE TICKER -->
            <div class="live-ticker">
                <div class="ticker-label">
                    <div class="ticker-dot"></div>
                    LIVE
                </div>
                <div class="ticker-track">
                    <div class="ticker-item"><span class="item-name">1972 Porsche 911</span><span class="ticker-sep">|</span><span class="item-price">₹1,48,50,000</span><span class="item-change">↑ ₹3,50,000</span></div>
                    <div class="ticker-item"><span class="item-name">Vintage Rolex GMT</span><span class="ticker-sep">|</span><span class="item-price">₹22,10,000</span><span class="item-change">↑ ₹70,000</span></div>
                    <div class="ticker-item"><span class="item-name">Malibu Beachfront Estate</span><span class="ticker-sep">|</span><span class="item-price">₹4,20,00,000</span><span class="item-change">↑ ₹50,00,000</span></div>
                    <div class="ticker-item"><span class="item-name">1969 Gibson Les Paul</span><span class="ticker-sep">|</span><span class="item-price">₹15,80,000</span><span class="item-change">↑ ₹1,60,000</span></div>
                    <div class="ticker-item"><span class="item-name">Basquiat Original Painting</span><span class="ticker-sep">|</span><span class="item-price">₹3,80,00,000</span><span class="item-change">↑ ₹12,00,000</span></div>
                    <div class="ticker-item"><span class="item-name">Ferrari 250 GT</span><span class="ticker-sep">|</span><span class="item-price">₹9,20,00,000</span><span class="item-change">↑ ₹20,00,000</span></div>
                   
                    <!-- Duplicate for seamless loop -->
                    <div class="ticker-item"><span class="item-name">1972 Porsche 911</span><span class="ticker-sep">|</span><span class="item-price">₹1,48,50,000</span><span class="item-change">↑ ₹3,50,000</span></div>
                    <div class="ticker-item"><span class="item-name">Vintage Rolex GMT</span><span class="ticker-sep">|</span><span class="item-price">₹22,10,000</span><span class="item-change">↑ ₹70,000</span></div>
                    <div class="ticker-item"><span class="item-name">Malibu Beachfront Estate</span><span class="ticker-sep">|</span><span class="item-price">₹4,20,00,000</span><span class="item-change">↑ ₹50,00,000</span></div>
                    <div class="ticker-item"><span class="item-name">1969 Gibson Les Paul</span><span class="ticker-sep">|</span><span class="item-price">₹15,80,000</span><span class="item-change">↑ ₹1,60,000</span></div>
                    <div class="ticker-item"><span class="item-name">Basquiat Original Painting</span><span class="ticker-sep">|</span><span class="item-price">₹3,80,00,000</span><span class="item-change">↑ ₹12,00,000</span></div>
                    <div class="ticker-item"><span class="item-name">Ferrari 250 GT</span><span class="ticker-sep">|</span><span class="item-price">₹9,20,00,000</span><span class="item-change">↑ ₹20,00,000</span></div>
                </div>
            </div>
        </div>
        <!-- STATS BAR -->
        <div class="stats-bar reveal">
            <div class="stat-item"><div class="stat-val"><?= number_format($activeAuctions) ?></div><div class="stat-label">Active Auctions</div></div>
            <div class="stat-item"><div class="stat-val"><?= number_format($registeredBidders) ?></div><div class="stat-label">Registered Bidders</div></div>
            <div class="stat-item"><div class="stat-val" data-prefix="₹" data-target="2.4" data-suffix="B">₹2.4B</div><div class="stat-label">Total Value Sold</div></div>
            <div class="stat-item"><div class="stat-val">98</div><div class="stat-label">% Satisfaction Rate</div></div>
        </div>
        <!-- FEATURED AUCTIONS -->
        <section id="auctions">
            <div class="reveal">
                <div class="section-tag">⚡ LIVE BIDDING</div>
                <h2 class="section-title">Featured Auctions</h2>
                <p class="section-sub">Real-time bidding • Timer ends → Highest bidder wins automatically</p>
            </div>
            <div class="featured-grid reveal" id="liveAuctionsContainer">
                <!-- Dynamically loaded by script.js -->
            </div>
        </section>
        <!-- CATEGORIES -->
        <section id="categories">
            <div class="reveal">
                <div class="section-tag">Browse by Category</div>
                <h2 class="section-title">What Are You Hunting?</h2>
                <p class="section-sub">Click on a category to see all related auctions</p>
            </div>
            <div class="cat-grid reveal">
                <a href="category.php?category=Car" class="cat-card" style="--dur:6s; --delay:0s">
                    <div class="cat-bg" style="background: radial-gradient(circle at 50% 0%, rgba(255,106,0,0.12), transparent 70%)"></div>
                    <div class="cat-icon-wrap">🚗</div>
                    <div class="cat-title">Car Auctions</div>
                    <div class="cat-desc">Supercars, classics, and rare exotics</div>
                    <div class="cat-count">2,340 active lots</div>
                    <div class="cat-arrow">→</div>
                </a>
                <a href="category.php?category=House" class="cat-card" style="--dur:7s; --delay:-1s">
                    <div class="cat-bg" style="background: radial-gradient(circle at 50% 0%, rgba(0,150,255,0.12), transparent 70%)"></div>
                    <div class="cat-icon-wrap">🏠</div>
                    <div class="cat-title">House Auctions</div>
                    <div class="cat-desc">Premium real estate and luxury residences</div>
                    <div class="cat-count">890 active lots</div>
                    <div class="cat-arrow">→</div>
                </a>
                <a href="category.php?category=Land" class="cat-card" style="--dur:5.5s; --delay:-2s">
                    <div class="cat-bg" style="background: radial-gradient(circle at 50% 0%, rgba(0,255,150,0.10), transparent 70%)"></div>
                    <div class="cat-icon-wrap">🌍</div>
                    <div class="cat-title">Land Auctions</div>
                    <div class="cat-desc">Investment plots and development land</div>
                    <div class="cat-count">1,120 active lots</div>
                    <div class="cat-arrow">→</div>
                </a>
                <a href="category.php?category=Watch" class="cat-card" style="--dur:6.5s; --delay:-0.5s">
                    <div class="cat-bg" style="background: radial-gradient(circle at 50% 0%, rgba(240,192,64,0.12), transparent 70%)"></div>
                    <div class="cat-icon-wrap">⌚</div>
                    <div class="cat-title">Watches & Jewelry</div>
                    <div class="cat-desc">Vintage timepieces and rare gems</div>
                    <div class="cat-count">4,560 active lots</div>
                    <div class="cat-arrow">→</div>
                </a>
                <a href="category.php?category=Art" class="cat-card" style="--dur:8s; --delay:-3s">
                    <div class="cat-bg" style="background: radial-gradient(circle at 50% 0%, rgba(200,100,255,0.12), transparent 70%)"></div>
                    <div class="cat-icon-wrap">🖼️</div>
                    <div class="cat-title">Fine Art</div>
                    <div class="cat-desc">Museum-quality paintings and sculptures</div>
                    <div class="cat-count">3,200 active lots</div>
                    <div class="cat-arrow">→</div>
                </a>
                <a href="category.php?category=Memorabilia" class="cat-card" style="--dur:7.5s; --delay:-1.5s">
                    <div class="cat-bg" style="background: radial-gradient(circle at 50% 0%, rgba(255,61,106,0.12), transparent 70%)"></div>
                    <div class="cat-icon-wrap">🎸</div>
                    <div class="cat-title">Memorabilia</div>
                    <div class="cat-desc">Signed instruments and rare artifacts</div>
                    <div class="cat-count">690 active lots</div>
                    <div class="cat-arrow">→</div>
                </a>
            </div>
        </section>
        <!-- HOW IT WORKS -->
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
                    <div class="step-desc">Sign up in seconds. Verify your identity and unlock full access to all auctions.</div>
                </div>
                <div class="step">
                    <div class="step-num">02</div>
                    <div class="step-title">Explore & Browse</div>
                    <div class="step-desc">Discover thousands of rare lots. Filter by category, price range, or time remaining.</div>
                </div>
                <div class="step">
                    <div class="step-num">03</div>
                    <div class="step-title">Place Your Bid</div>
                    <div class="step-desc">Set your maximum bid and let our smart bidding system work for you in real-time.</div>
                </div>
                <div class="step">
                    <div class="step-num">04</div>
                    <div class="step-title">Win & Receive</div>
                    <div class="step-desc">Win the auction, complete payment securely, and receive your item with full provenance.</div>
                </div>
            </div>
        </section>
        <!-- TESTIMONIALS -->
        <div class="testimonials">
            <div class="testi-track">
                <!-- Your original testimonials (unchanged) -->
            </div>
        </div>
        <!-- CTA SECTION -->
        <section class="cta-section reveal">
            <div class="cta-bg"></div>
            <h2 class="cta-title">Ready to<br><span style="color: var(--gold)">Win</span><br>Something?</h2>
            <p class="cta-sub">Join 340,000+ bidders who've discovered the thrill of winning rare, extraordinary lots.</p>
            <a href="signup.php" class="btn-hero" style="font-size: 22px; padding: 20px 56px;">Create Free Account ⚡</a>
        </section>
        <!-- FOOTER -->
                <!-- FOOTER -->
        <footer>
            <div class="footer-logo">BidNest</div>
            <div class="footer-links">
                <a href="privacy.php">Privacy Policy</a>
                <a href="terms.php">Terms of Service</a>
                <a href="support.php">Support</a>
                <a href="about.php">About Us</a>
            </div>
            <div class="footer-copy">© 2025 BidNest. All rights reserved. | Premium Auction Platform</div>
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
</body>
</html>