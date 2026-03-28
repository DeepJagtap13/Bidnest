<?php
// php/delete_auction.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

require '../config.php';

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid auction ID']);
    exit;
}

try {
    // Delete bids first
    $pdo->prepare("DELETE FROM bids WHERE auction_id = ?")->execute([$id]);

    // Delete auction
    $stmt = $pdo->prepare("DELETE FROM auctions WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Auction deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Auction not found']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>