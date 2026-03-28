<?php
header('Content-Type: application/json');
require '../config.php';

// AUTO-END: Find expired auctions and set winners
$expired = $pdo->query("
    SELECT id FROM auctions 
    WHERE status = 'active' AND end_time <= NOW()
")->fetchAll();

foreach ($expired as $exp) {
    $auctionId = $exp['id'];
    
    // Find highest bidder
    $stmt = $pdo->prepare("
        SELECT user_id, bid_amount 
        FROM bids 
        WHERE auction_id = ? 
        ORDER BY bid_amount DESC 
        LIMIT 1
    ");
    $stmt->execute([$auctionId]);
    $highest = $stmt->fetch();
    
    if ($highest) {
        // Set winner
        $pdo->prepare("UPDATE auctions SET winner_id = ?, status = 'ended', live_status = 'ended' WHERE id = ?")
             ->execute([$highest['user_id'], $auctionId]);
    } else {
        // No bids — just end it
        $pdo->prepare("UPDATE auctions SET status = 'ended', live_status = 'ended' WHERE id = ?")
             ->execute([$auctionId]);
    }
}

// Return active auctions
$stmt = $pdo->query("
    SELECT id, title, description, image_url, current_bid, 
           starting_bid, end_time, live_status, category
    FROM auctions 
    WHERE status = 'active'
    ORDER BY id DESC
");
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>