<?php
require 'config.php';
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? htmlspecialchars($_SESSION['username']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sell on BidNest</title>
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
                <a href="sell.php" style="color:var(--gold);">Sell</a>
            </div>
            <div class="nav-actions">
                <?php if ($isLoggedIn): ?>
                    <span style="color:var(--gold)">Hi, <?= $username ?></span>
                    <a href="myaccount.php" class="btn-ghost">My Account</a>
                    <a href="logout.php" class="btn-primary" style="background:#ff3d6a;">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn-ghost">Log In</a>
                    <a href="signup.php" class="btn-primary">Get Started</a>
                <?php endif; ?>
            </div>
        </nav>

        <!-- SELL PAGE CONTENT -->
        <div style="max-width:900px; margin:80px auto; padding:40px; background:var(--surface); border-radius:24px;">
            <h1 style="text-align:center; font-size:48px; margin-bottom:20px;">Want to Sell with BidNest?</h1>
            <p style="text-align:center; font-size:20px; color:var(--muted); margin-bottom:50px;">
                List your rare item, luxury watch, classic car, artwork, or property with us.
            </p>

            <div style="background:#111; padding:40px; border-radius:16px; margin-bottom:40px;">
                <h2 style="color:var(--gold); margin-bottom:25px;">How it works:</h2>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px,1fr)); gap:30px;">
                    <div>
                        <div style="font-size:42px; color:#00ffd1;">01</div>
                        <h3>Submit Details</h3>
                        <p>Send us photos, description, base price and provenance of your item.</p>
                    </div>
                    <div>
                        <div style="font-size:42px; color:#00ffd1;">02</div>
                        <h3>Our Team Reviews</h3>
                        <p>We verify authenticity and quality before listing.</p>
                    </div>
                    <div>
                        <div style="font-size:42px; color:#00ffd1;">03</div>
                        <h3>Get Featured</h3>
                        <p>Your item goes live on BidNest for global bidders.</p>
                    </div>
                </div>
            </div>

            <div style="text-align:center; background:var(--deep); padding:50px; border-radius:20px;">
                <h2 style="margin-bottom:20px;">Ready to Sell?</h2>
                <p style="font-size:19px; max-width:600px; margin:0 auto 40px;">
                    Please send all details of your item to our curation team at:<br><br>
                    <strong style="color:var(--gold); font-size:24px;">museame05@gmail.com</strong>
                </p>

                <div style="background:#1a1a24; padding:25px; border-radius:12px; display:inline-block; text-align:left; max-width:520px;">
                    <strong>What to include in your email:</strong><br><br>
                    • Item Name & Description<br>
                    • High-quality photos (multiple angles)<br>
                    • Base / Expected Price<br>
                    • Condition & Provenance<br>
                    • Any certificates or documents<br>
                    • Your Contact Number
                </div>

                <br><br>
                <a href="mailto:museame05@gmail.com?subject=Interested%20in%20Selling%20on%20BidNest" 
                   class="btn-hero" style="font-size:20px; padding:18px 50px;">
                    📧 Email Us Now to Sell
                </a>
            </div>
        </div>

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

    <script src="script.js"></script>
</body>
</html>