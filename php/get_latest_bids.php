<?php
// php/get_latest_bids.php
header('Content-Type: application/json');
require '../config.php';

$stmt = $pdo->prepare("
    SELECT b.bid_amount, b.created_at, u.username, a.title 
    FROM bids b
    JOIN users u ON b.user_id = u.id
    JOIN auctions a ON b.auction_id = a.id
    ORDER BY b.created_at DESC 
    LIMIT 10
");
$stmt->execute();
echo json_encode($stmt->fetchAll());
?>