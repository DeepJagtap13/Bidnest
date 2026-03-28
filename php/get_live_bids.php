<?php
header('Content-Type: application/json');
require 'config.php';

$auction_id = intval($_GET['auction_id'] ?? 0);
if ($auction_id <= 0) exit(json_encode([]));

$stmt = $pdo->prepare("
    SELECT b.bid_amount, b.created_at, u.username 
    FROM bids b 
    JOIN users u ON b.user_id = u.id 
    WHERE b.auction_id = ? 
    ORDER BY b.created_at DESC LIMIT 15
");
$stmt->execute([$auction_id]);
echo json_encode($stmt->fetchAll());
?>