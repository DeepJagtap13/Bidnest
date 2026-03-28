<?php
require '../config.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$player_id = (int)($_POST['player_id'] ?? 0);
$bid_amount = (float)($_POST['bid_amount'] ?? 0);

if ($player_id <= 0 || $bid_amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid bid']);
    exit;
}

// Verify this player is the one currently in auction (check auction_settings as source of truth)
$setting = $pdo->query("SELECT current_player_id, auction_state FROM auction_settings WHERE id = 1")->fetch();
if (!$setting || (int)$setting['current_player_id'] !== $player_id || $setting['auction_state'] !== 'active') {
    echo json_encode(['success' => false, 'message' => 'This player is not currently in auction']);
    exit;
}

// Get player base price
$stmt = $pdo->prepare("SELECT base_price FROM players WHERE id = ?");
$stmt->execute([$player_id]);
$player = $stmt->fetch();
if (!$player) {
    echo json_encode(['success' => false, 'message' => 'Player not found']);
    exit;
}

// Get highest existing bid
$stmt = $pdo->prepare("SELECT MAX(bid_amount) as highest FROM player_auction_bids WHERE player_id = ?");
$stmt->execute([$player_id]);
$highest = (float)($stmt->fetch()['highest'] ?? 0);

if ($bid_amount <= max($player['base_price'], $highest)) {
    echo json_encode(['success' => false, 'message' => 'Bid must be higher than base price & current highest bid']);
    exit;
}

// Check last bidder (no consecutive bids)
$stmt = $pdo->prepare("SELECT user_id FROM player_auction_bids WHERE player_id = ? ORDER BY bid_time DESC LIMIT 1");
$stmt->execute([$player_id]);
$lastBidder = $stmt->fetchColumn();
if ($lastBidder == $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'You cannot bid consecutively']);
    exit;
}

// Get user team & purse — check they CAN afford it (don't deduct yet)
$stmt = $pdo->prepare("SELECT team_name, purse_amount FROM user_teams WHERE user_id = ? AND status = 'approved'");
$stmt->execute([$_SESSION['user_id']]);
$team = $stmt->fetch();
if (!$team) {
    echo json_encode(['success' => false, 'message' => 'No approved team found']);
    exit;
}
if ($team['purse_amount'] < $bid_amount) {
    echo json_encode(['success' => false, 'message' => 'Insufficient purse (₹' . number_format($team['purse_amount'], 0) . ' available)']);
    exit;
}

// Place bid (purse is NOT deducted here — only on finalize/sell)
$stmt = $pdo->prepare("INSERT INTO player_auction_bids (player_id, user_id, team_name, bid_amount) VALUES (?, ?, ?, ?)");
$stmt->execute([$player_id, $_SESSION['user_id'], $team['team_name'], $bid_amount]);

// Reset timer after every bid (15 seconds)
$newTimer = (int)(microtime(true) * 1000) + 15000;
$pdo->prepare("UPDATE auction_settings SET timer_end = ? WHERE id = 1")
    ->execute([$newTimer]);

echo json_encode(['success' => true, 'message' => 'Bid placed successfully']);
?>