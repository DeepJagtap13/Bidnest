<?php
require 'config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to bid']);
    exit;
}

$auction_id = intval($_POST['auction_id'] ?? 0);
$bid_amount = floatval($_POST['bid_amount'] ?? 0);
$user_id    = $_SESSION['user_id'];

if ($auction_id <= 0 || $bid_amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid bid']);
    exit;
}

// Check if auction is still active
$stmt = $pdo->prepare("SELECT current_bid, end_time FROM auctions WHERE id = ? AND status = 'active'");
$stmt->execute([$auction_id]);
$auction = $stmt->fetch();

if (!$auction) {
    echo json_encode(['success' => false, 'message' => 'Auction not found or ended']);
    exit;
}

if (strtotime($auction['end_time']) < time()) {
    echo json_encode(['success' => false, 'message' => 'Auction has ended']);
    exit;
}

if ($bid_amount <= $auction['current_bid']) {
    echo json_encode(['success' => false, 'message' => 'Bid must be higher than current bid']);
    exit;
}

// Record the bid
$stmt = $pdo->prepare("INSERT INTO bids (auction_id, user_id, bid_amount) VALUES (?, ?, ?)");
$stmt->execute([$auction_id, $user_id, $bid_amount]);

// Update current bid
$stmt = $pdo->prepare("UPDATE auctions SET current_bid = ? WHERE id = ?");
$stmt->execute([$bid_amount, $auction_id]);

echo json_encode(['success' => true, 'message' => 'Bid placed successfully!']);