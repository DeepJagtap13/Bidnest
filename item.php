<?php
require 'config.php';
session_start();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM auctions WHERE id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($item['title']) ?> - BidNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div style="max-width:1200px; margin:40px auto; padding:20px;">
        <a href="index.php" style="color:var(--gold); text-decoration:none;">← Back to Home</a>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:40px; margin-top:30px;">
            <img src="<?= htmlspecialchars($item['image_url']) ?>" style="width:100%; border-radius:20px;">
            
            <div>
                <h1 style="font-family:'Bebas Neue'; font-size:48px;"><?= htmlspecialchars($item['title']) ?></h1>
                <p style="font-size:18px; color:var(--muted);"><?= htmlspecialchars($item['description']) ?></p>
                
                <div style="margin:30px 0; padding:20px; background:var(--glass); border-radius:16px;">
                    <div>Current Bid: <strong style="color:var(--gold); font-size:28px;">$<?= number_format($item['current_bid'], 0) ?></strong></div>
                    <div>Ends: <?= date("d M Y, H:i", strtotime($item['end_time'])) ?></div>
                </div>

                <button onclick="showBidModal(<?= $item['id'] ?>, '<?= htmlspecialchars($item['title']) ?>', <?= $item['current_bid'] ?>)" 
                        class="btn-hero" style="width:100%; padding:18px; font-size:20px;">
                    ⚡ Place Bid Now
                </button>
            </div>
        </div>
    </div>

    <!-- Reuse the same bid modal from index.php or copy it here -->
    <script src="script.js"></script>
</body>
</html>