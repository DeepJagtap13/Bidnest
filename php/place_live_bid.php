<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Login required']);
    exit;
}
require '../config.php';

$auction_id = intval($_POST['auction_id'] ?? 0);
$bid_amount = floatval($_POST['bid_amount'] ?? 0);

if ($auction_id <= 0 || $bid_amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid bid']);
    exit;
}

// Check if auction is currently live
$stmt = $pdo->prepare("SELECT current_bid, live_status FROM auctions WHERE id = ?");
$stmt->execute([$auction_id]);
$auction = $stmt->fetch();

if (!$auction || $auction['live_status'] !== 'live') {
    echo json_encode(['success' => false, 'message' => 'Auction is not live']);
    exit;
}

if ($bid_amount <= $auction['current_bid']) {
    echo json_encode(['success' => false, 'message' => 'Bid must be higher']);
    exit;
}

// Place bid
$pdo->prepare("INSERT INTO bids (auction_id, user_id, bid_amount) VALUES (?, ?, ?)")
     ->execute([$auction_id, $_SESSION['user_id'], $bid_amount]);

// Update current bid
$pdo->prepare("UPDATE auctions SET current_bid = ? WHERE id = ?")
     ->execute([$bid_amount, $auction_id]);

echo json_encode(['success' => true]);
?>