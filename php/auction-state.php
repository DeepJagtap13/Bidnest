<?php
// php/auction-state.php
require '../config.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthenticated']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$nowMs = (int) (microtime(true) * 1000);

// Load settings
$setting = $pdo->query("SELECT * FROM auction_settings WHERE id = 1")->fetch();
if (!$setting) {
    echo json_encode(['success' => true, 'auction_state' => 'idle', 'player' => null]);
    exit;
}

$state = $setting['auction_state'];
$currentPId = $setting['current_player_id'];
$timerEnd = (int) $setting['timer_end'];
$timerDuration = (int) $setting['timer_duration'];
$bidIncrement = (float) $setting['bid_increment'];

// Auto-finalise ONLY if timer expired AND auction is active
if ($state === 'active' && $timerEnd > 0 && $nowMs >= $timerEnd && $currentPId) {

    // Get highest bid
    $stmt = $pdo->prepare("
        SELECT b.user_id, b.bid_amount, ut.team_name
        FROM player_auction_bids b
        LEFT JOIN user_teams ut ON ut.user_id = b.user_id AND ut.status = 'approved'
        WHERE b.player_id = ?
        ORDER BY b.bid_amount DESC LIMIT 1
    ");
    $stmt->execute([$currentPId]);
    $top = $stmt->fetch();

    if ($top) {
        // SOLD — update player status
        $pdo->prepare("UPDATE players SET status='sold', sold_price = ?, sold_to_team_id = ? WHERE id = ?")
            ->execute([$top['bid_amount'], $top['user_id'], $currentPId]);

        // Deduct purse from winner only
        $pdo->prepare("UPDATE user_teams SET purse_amount = purse_amount - ? WHERE user_id = ? AND status = 'approved'")
            ->execute([$top['bid_amount'], $top['user_id']]);

    } else {
        // UNSOLD
        $pdo->prepare("UPDATE players SET status='unsold' WHERE id = ?")
            ->execute([$currentPId]);
    }

    // Reset auction to idle
    $pdo->prepare("
        UPDATE auction_settings 
        SET current_player_id = NULL, auction_state = 'idle', timer_end = 0 
        WHERE id = 1
    ")->execute();

    // Re-read settings after reset
    $setting = $pdo->query("SELECT * FROM auction_settings WHERE id = 1")->fetch();
    $state = $setting['auction_state'];
    $currentPId = $setting['current_player_id'];
}

// Current player
$player = null;
if ($currentPId) {
    $stmt = $pdo->prepare("SELECT * FROM players WHERE id = ?");
    $stmt->execute([$currentPId]);
    $player = $stmt->fetch();
}

// Highest bid
$highestBid = 0;
$highestBidder = null;
if ($currentPId) {
    $stmt = $pdo->prepare("
        SELECT b.bid_amount, u.username, ut.team_name
        FROM player_auction_bids b
        JOIN users u ON u.id = b.user_id
        LEFT JOIN user_teams ut ON ut.user_id = b.user_id AND ut.status = 'approved'
        WHERE b.player_id = ?
        ORDER BY b.bid_amount DESC
        LIMIT 1
    ");
    $stmt->execute([$currentPId]);
    $top = $stmt->fetch();
    if ($top) {
        $highestBid = (float)$top['bid_amount'];
        $highestBidder = $top['team_name'] ?: $top['username'];
    }
}

// Bid log
$bidLog = [];
if ($currentPId) {
    $stmt = $pdo->prepare("
        SELECT b.bid_amount, u.username, ut.team_name, b.bid_time as placed_at
        FROM player_auction_bids b
        JOIN users u ON u.id = b.user_id
        LEFT JOIN user_teams ut ON ut.user_id = b.user_id AND ut.status = 'approved'
        WHERE b.player_id = ?
        ORDER BY b.bid_time DESC
        LIMIT 20
    ");
    $stmt->execute([$currentPId]);
    $bidLog = $stmt->fetchAll();
}

// Caller purse
$callerPurse = null;
$stmt = $pdo->prepare("SELECT purse_amount FROM user_teams WHERE user_id = ? AND status = 'approved'");
$stmt->execute([$userId]);
$team = $stmt->fetch();
if ($team) $callerPurse = (float)$team['purse_amount'];

echo json_encode([
    'success' => true,
    'auction_state' => $state,
    'player' => $player,
    'highest_bid' => $highestBid,
    'highest_bidder' => $highestBidder,
    'time_remaining_ms' => ($state === 'active' && $timerEnd > 0) ? max(0, $timerEnd - $nowMs) : 0,
    'bid_increment' => $bidIncrement,
    'caller_purse' => $callerPurse,
    'bid_log' => $bidLog,
    'server_time_ms' => $nowMs,
]);
?>