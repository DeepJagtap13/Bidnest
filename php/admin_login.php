<?php
// php/admin_login.php
session_start();

if (isset($_SESSION['admin_id'])) {
    header("Location: ../admin/dashboard.php");
    exit;
}

require '../config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Change these credentials as needed
    if ($username === 'admin' && $password === 'bidnest@admin123') {
        $_SESSION['admin_id'] = 1;
        $_SESSION['admin_name'] = 'Admin';
        header("Location: ../admin/dashboard.php");
        exit;
    } else {
        $error = 'Invalid username or password.';
        sleep(1); // Prevent brute force
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — BidNest</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
<div class="admin-blobs">
  <div class="blob blob-1"></div>
  <div class="blob blob-2"></div>
  <div class="blob blob-3"></div>
</div>

<div class="login-card">
  <div class="login-brand">
    <div class="login-logo">B</div>
    <div class="login-title">BidNest Admin</div>
    <div class="login-sub">Secure access only</div>
  </div>

  <?php if ($error): ?>
    <div class="login-error">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="input-row">
      <label class="input-lbl">Username</label>
      <input type="text" name="username" class="login-input" placeholder="admin" required>
    </div>
    <div class="input-row">
      <label class="input-lbl">Password</label>
      <input type="password" name="password" class="login-input" placeholder="••••••••" required>
    </div>
    <button type="submit" class="login-btn">Sign In →</button>
  </form>

  <div class="login-footer">
    <a href="../index.php">← Back to BidNest</a>
  </div>
</div>

<script src="../script.js"></script>
</body>
</html>