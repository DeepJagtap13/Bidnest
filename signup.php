<?php
require 'config.php';
session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    if ($password !== $confirm) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters!";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        try {
            $stmt->execute([$username, $email, $hashed]);
            $success = "Account created successfully! You can now <a href='login.php'>login</a>.";
        } catch (PDOException $e) {
            $error = "Username or Email already exists!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up — BidNest</title>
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
        }
    </style>
</head>
<body data-theme="dark">
    <div class="auth-container">
        <div class="auth-card">
            <div style="text-align:center; margin-bottom:30px;">
                <div class="logo-mark" style="margin:0 auto 15px;">B</div>
                <h1 style="font-family:'Bebas Neue'; font-size:42px; background:linear-gradient(90deg,var(--gold),var(--amber)); -webkit-background-clip:text; -webkit-text-fill-color:transparent;">BidNest</h1>
            </div>

            <h2 style="text-align:center; margin-bottom:10px;">Create Account</h2>
            <p style="text-align:center; color:var(--muted); margin-bottom:30px;">Join the world's most exclusive auction platform</p>

            <?php if($error): ?><p style="color:var(--danger); text-align:center;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <?php if($success): ?><p style="color:var(--neon); text-align:center;"><?= $success ?></p><?php endif; ?>

            <form method="POST">
                <input type="text" name="username" placeholder="Username" required style="width:100%; padding:14px; margin-bottom:16px; background:rgba(255,255,255,0.05); border:1px solid var(--glass-border); border-radius:12px; color:var(--text);">
                <input type="email" name="email" placeholder="Email Address" required style="width:100%; padding:14px; margin-bottom:16px; background:rgba(255,255,255,0.05); border:1px solid var(--glass-border); border-radius:12px; color:var(--text);">
                <input type="password" name="password" placeholder="Password" required style="width:100%; padding:14px; margin-bottom:16px; background:rgba(255,255,255,0.05); border:1px solid var(--glass-border); border-radius:12px; color:var(--text);">
                <input type="password" name="confirm_password" placeholder="Confirm Password" required style="width:100%; padding:14px; margin-bottom:24px; background:rgba(255,255,255,0.05); border:1px solid var(--glass-border); border-radius:12px; color:var(--text);">

                <button type="submit" style="width:100%; padding:16px; background:linear-gradient(135deg,var(--gold),var(--amber)); color:var(--void); border:none; border-radius:12px; font-size:18px; font-family:'Bebas Neue'; letter-spacing:2px; cursor:pointer;">Create Account ⚡</button>
            </form>

            <p style="text-align:center; margin-top:20px; color:var(--muted);">Already have an account? <a href="login.php" style="color:var(--gold);">Log in</a></p>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>