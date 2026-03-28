<?php
// php/place_bid.php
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

// Check if auction is active
$stmt = $pdo->prepare("SELECT current_bid, title FROM auctions WHERE id = ? AND status = 'active'");
$stmt->execute([$auction_id]);
$auction = $stmt->fetch();

if (!$auction) {
    echo json_encode(['success' => false, 'message' => 'Auction not found or ended']);
    exit;
}

if ($bid_amount <= $auction['current_bid']) {
    echo json_encode(['success' => false, 'message' => 'Bid must be higher than current bid']);
    exit;
}

// Place the bid
$pdo->prepare("INSERT INTO bids (auction_id, user_id, bid_amount, created_at) VALUES (?, ?, ?, NOW())")
     ->execute([$auction_id, $_SESSION['user_id'], $bid_amount]);

// Update current bid
$pdo->prepare("UPDATE auctions SET current_bid = ? WHERE id = ?")
     ->execute([$bid_amount, $auction_id]);

echo json_encode([
    'success' => true, 
    'message' => 'Bid placed successfully',
    'new_bid' => $bid_amount,
    'auction_title' => $auction['title']
]);
?>