<?php
require '../config.php';
$player_id = (int)$_GET['player_id'];

$stmt = $pdo->prepare("SELECT b.*, u.username 
    FROM player_auction_bids b 
    JOIN users u ON b.user_id = u.id 
    WHERE b.player_id = ? 
    ORDER BY b.bid_time DESC LIMIT 10");
$stmt->execute([$player_id]);

echo json_encode($stmt->fetchAll());
?>