<?php
require '../config.php';
session_start();
header('Content-Type: application/json');

$stmt = $pdo->query("SELECT current_player_id FROM auction_settings WHERE id = 1");
$currentId = (int)$stmt->fetchColumn();

if (!$currentId) {
    echo json_encode(['success' => true, 'message' => 'No player in auction']);
    exit;
}

// Get highest bid
$stmt = $pdo->prepare("
    SELECT b.user_id, b.bid_amount, ut.team_name
    FROM player_auction_bids b
    LEFT JOIN user_teams ut ON ut.user_id = b.user_id AND ut.status = 'approved'
    WHERE b.player_id = ? 
    ORDER BY b.bid_amount DESC LIMIT 1
");
$stmt->execute([$currentId]);
$winner = $stmt->fetch();

if ($winner) {
    // SOLD - Update player
    $pdo->prepare("UPDATE players SET status = 'sold', sold_price = ?, sold_to_team_id = ? WHERE id = ?")
         ->execute([$winner['bid_amount'], $winner['user_id'], $currentId]);

    // Deduct purse from WINNER only
    $pdo->prepare("UPDATE user_teams SET purse_amount = purse_amount - ? WHERE user_id = ? AND status = 'approved'")
         ->execute([$winner['bid_amount'], $winner['user_id']]);

    // LOG SALE into sales table
    $pdo->prepare("INSERT INTO sales (auction_id, winner_user_id, final_price, sold_at) 
                   VALUES (?, ?, ?, NOW())")
         ->execute([$currentId, $winner['user_id'], $winner['bid_amount']]);
} else {
    // UNSOLD
    $pdo->prepare("UPDATE players SET status = 'unsold' WHERE id = ?")->execute([$currentId]);
}

// Clear current player from auction
$pdo->query("UPDATE auction_settings SET current_player_id = 0, auction_state = 'idle', timer_end = 0 WHERE id = 1");

echo json_encode(['success' => true, 'sold' => !!$winner]);
?>