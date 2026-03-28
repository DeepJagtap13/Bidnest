<?php
require '../config.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false]);
    exit;
}

// Get next available player
$stmt = $pdo->query("SELECT id FROM players WHERE status = 'available' ORDER BY id ASC LIMIT 1");
$nextId = $stmt->fetchColumn();

if ($nextId) {
    $timer = (int)(microtime(true) * 1000) + 15000; // 15 sec

$stmt = $pdo->prepare("
    UPDATE auction_settings 
    SET current_player_id = ?, auction_state = 'active', timer_end = ? 
    WHERE id = 1
");
$stmt->execute([$nextId, $timer]);
    $pdo->query("UPDATE players SET status = 'in_auction' WHERE id = $nextId");
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'No more players']);
}
?>