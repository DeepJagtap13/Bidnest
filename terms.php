<?php require 'config.php'; session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service - BidNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .policy-container {
            max-width: 1000px;
            margin: 100px auto;
            padding: 60px 50px;
            background: linear-gradient(135deg, #1a1a24, #0f0f18);
            border-radius: 28px;
            border: 1px solid rgba(0, 255, 209, 0.15);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.6);
        }
        .policy-title { font-size: 52px; font-weight: 700; color: var(--gold); text-align: center; margin-bottom: 10px; }
        .policy-subtitle { text-align: center; color: var(--muted); font-size: 18px; margin-bottom: 50px; }
        .section { margin-bottom: 50px; }
        .section h2 { color: #00ffd1; font-size: 28px; margin-bottom: 18px; border-bottom: 2px solid rgba(0,255,209,0.2); padding-bottom: 10px; }
        .section p, .section li { color: var(--text); line-height: 1.8; font-size: 17px; }
    </style>
</head>
<body>
    <!-- CURSOR -->
    <div class="cursor" id="cursor"></div>
    <div class="cursor-ring" id="cursorRing"></div>

    <div class="page">
        <nav style="padding:20px; background:#0a0a12;">
            <a href="index.php" class="nav-logo">
                <div class="logo-mark">B</div>
                <span class="logo-text">BidNest</span>
            </a>
        </nav>

        <div class="policy-container">
            <h1 class="policy-title">Terms of Service</h1>
            <p class="policy-subtitle">Last updated: March 2026</p>

            <div class="section">
                <h2>1. Acceptance of Terms</h2>
                <p>By accessing or using BidNest, you agree to be bound by these Terms of Service.</p>
            </div>

            <div class="section">
                <h2>2. User Eligibility</h2>
                <p>You must be at least 18 years old to create an account and participate in auctions.</p>
            </div>

            <div class="section">
                <h2>3. Bidding and Payments</h2>
                <p>All bids are binding. The highest bidder is obligated to complete payment within 48 hours of winning.</p>
            </div>

            <div class="section">
                <h2>4. Prohibited Activities</h2>
                <p>Fake bidding, shill bidding, harassment, and fraud are strictly prohibited and may result in account termination.</p>
            </div>

            <div style="text-align:center; margin-top:60px; color:var(--muted);">
                For full terms, please contact us at <strong style="color:var(--gold);">museame05@gmail.com</strong>
            </div>
        </div>

        <footer>
            <div class="footer-logo">BidNest</div>
            <div class="footer-links">
                <a href="privacy.php">Privacy Policy</a>
                <a href="terms.php">Terms of Service</a>
                <a href="support.php">Support</a>
                <a href="about.php">About Us</a>
            </div>
            <div class="footer-copy">© 2025 BidNest. All rights reserved.</div>
        </footer>
    </div>
    <script src="script.js"></script>
</body>
</html>