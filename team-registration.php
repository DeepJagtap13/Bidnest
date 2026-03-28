<?php
require 'config.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $team_name = trim($_POST['team_name']);
    if ($team_name) {
        $stmt = $pdo->prepare("INSERT INTO user_teams (user_id, team_name, purse_amount, status) VALUES (?, ?, 50000000.00, 'pending')");
        $stmt->execute([$_SESSION['user_id'], $team_name]);
        $success = "Team registered successfully! Waiting for admin approval.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register Your IPL Team - BidNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .anti-gravity-card { 
            background: rgba(255,255,255,0.06); 
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(0,255,209,0.2);
            box-shadow: 0 0 40px rgba(0,255,209,0.15);
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-25px); } }
    </style>
</head>
<body>
<div class="cursor" id="cursor"></div>
<div class="cursor-ring" id="cursorRing"></div>

<div class="page">
    <h1 style="text-align:center; margin:80px 0 30px; font-size:52px; background:linear-gradient(90deg,#00ffd1,#f0c040); -webkit-background-clip:text; color:transparent;">
        REGISTER YOUR IPL TEAM
    </h1>
    
    <div class="anti-gravity-card" style="max-width:600px; margin:0 auto; padding:60px 40px; border-radius:30px; text-align:center;">
        <?php if(isset($success)) echo "<p style='color:var(--neon);font-size:22px;'>$success</p>"; ?>
        <form method="POST">
            <input type="text" name="team_name" placeholder="Enter Your Team Name" required style="width:100%; padding:20px; font-size:22px; border-radius:15px; background:rgba(255,255,255,0.08); border:1px solid var(--neon); color:white; margin-bottom:30px;">
            <button type="submit" class="btn-hero" style="width:100%; padding:22px; font-size:24px;">REGISTER TEAM ⚡</button>
        </form>
    </div>
</div>
<script src="script.js"></script>
</body>
</html>