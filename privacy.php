<?php require 'config.php'; session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - BidNest</title>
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
        .policy-title {
            font-size: 52px;
            font-weight: 700;
            color: var(--gold);
            text-align: center;
            margin-bottom: 10px;
        }
        .policy-subtitle {
            text-align: center;
            color: var(--muted);
            font-size: 18px;
            margin-bottom: 50px;
        }
        .section {
            margin-bottom: 50px;
        }
        .section h2 {
            color: #00ffd1;
            font-size: 28px;
            margin-bottom: 18px;
            border-bottom: 2px solid rgba(0,255,209,0.2);
            padding-bottom: 10px;
        }
        .section p, .section li {
            color: var(--text);
            line-height: 1.8;
            font-size: 17px;
        }
        .highlight {
            background: rgba(0,255,209,0.08);
            padding: 20px;
            border-left: 5px solid #00ffd1;
            border-radius: 8px;
            margin: 25px 0;
        }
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
            <h1 class="policy-title">Privacy Policy</h1>
            <p class="policy-subtitle">Last updated: March 2026</p>

            <div class="section">
                <h2>Introduction</h2>
                <p>We at BidNest respect your privacy. This policy explains how we collect, use, and protect your information when you use our premium auction platform.</p>
            </div>

            <div class="section">
                <h2>Information We Collect</h2>
                <ul>
                    <li>Account details (name, email, phone number)</li>
                    <li>Bidding history and payment information</li>
                    <li>Device information and usage data</li>
                    <li>Identity verification documents (when required)</li>
                </ul>
            </div>

            <div class="section">
                <h2>How We Use Your Information</h2>
                <p>To provide auction services, process payments, prevent fraud, improve user experience, and communicate important updates.</p>
                <div class="highlight">
                    <strong>We do not sell your personal data to any third parties.</strong>
                </div>
            </div>

            <div class="section">
                <h2>Data Security</h2>
                <p>We use industry-standard encryption and security measures to protect your data. All payments are processed securely through Razorpay.</p>
            </div>

            <div class="section">
                <h2>Your Rights</h2>
                <p>You have the right to access, update, or delete your personal information. Contact us at museame05@gmail.com for any requests.</p>
            </div>

            <div style="text-align:center; margin-top:60px; color:var(--muted); font-size:15px;">
                If you have any questions, please contact us at <strong style="color:var(--gold);">museame05@gmail.com</strong>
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