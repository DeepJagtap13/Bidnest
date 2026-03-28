<?php
// login.php - Single Unified Login (User + Admin)
require 'config.php';
session_start();

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role'];

        if ($user['role'] === 'admin') {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: index.php");
        }
        exit;
    } else {
        $error = "Invalid email or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — BidNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--void);
        }
        .auth-card {
            background: var(--glass);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 50px 40px;
            width: 420px;
            max-width: 90vw;
            text-align: center;
        }
        .auth-card input {
            width: 100%;
            padding: 14px 16px;
            margin-bottom: 16px;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            color: var(--text);
            font-size: 16px;
        }
    </style>
</head>
<body data-theme="dark">
    <div class="auth-container">
        <div class="auth-card">
            <div style="margin-bottom:30px;">
                <div class="logo-mark" style="margin:0 auto 15px;width:60px;height:60px;font-size:28px;">B</div>
                <h1 style="font-family:'Bebas Neue';font-size:42px;background:linear-gradient(90deg,var(--gold),var(--amber));-webkit-background-clip:text;-webkit-text-fill-color:transparent;">BidNest</h1>
            </div>
            <h2 style="margin-bottom:8px;">Welcome Back</h2>
            <p style="color:var(--muted);margin-bottom:30px;">Sign in to continue bidding</p>

            <?php if($error): ?>
                <p style="color:var(--danger);margin-bottom:20px;"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <form method="POST">
                <input type="email" name="email" placeholder="Email Address" required>
                <input type="password" name="password" placeholder="Password" required>
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; font-size:13px;">
                    <label style="display:flex; align-items:center; gap:6px; color:var(--muted); cursor:pointer;">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="#" style="color:var(--gold); text-decoration:none;">Forgot Password?</a>
                </div>
                <button type="submit" class="btn-hero" style="width:100%; justify-content:center; font-size:18px; padding:16px;">
                    Sign In ⚡
                </button>
            </form>

            <p style="margin-top:25px; color:var(--muted);">
                Don't have an account? 
                <a href="signup.php" style="color:var(--gold); text-decoration:none;">Create one free</a>
            </p>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>	