<?php
// php/end_auction.php - Manual End Auction + Declare Winner
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require '../config.php';

$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

try {
    // Find highest bidder
    $stmt = $pdo->prepare("
        SELECT user_id, bid_amount 
        FROM bids 
        WHERE auction_id = ? 
        ORDER BY bid_amount DESC 
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $highest = $stmt->fetch();

    if ($highest) {
        // Set winner
        $pdo->prepare("UPDATE auctions SET winner_id = ?, status = 'ended', live_status = 'ended' WHERE id = ?")
             ->execute([$highest['user_id'], $id]);
    } else {
        // No bids - just end it
        $pdo->prepare("UPDATE auctions SET status = 'ended', live_status = 'ended' WHERE id = ?")
             ->execute([$id]);
    }

    echo json_encode(['success' => true, 'message' => 'Auction ended successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>