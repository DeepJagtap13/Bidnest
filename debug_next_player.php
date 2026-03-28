<?php
require 'config.php';
$stmt = $pdo->query("SELECT id FROM players WHERE status = 'available' ORDER BY id ASC LIMIT 1");
$nextId = $stmt->fetchColumn();

if ($nextId) {
    $timer = (int)(microtime(true) * 1000) + 150000; // 150 sec for testing
    $stmt = $pdo->prepare("
        UPDATE auction_settings 
        SET current_player_id = ?, auction_state = 'active', timer_end = ? 
        WHERE id = 1
    ");
    $stmt->execute([$nextId, $timer]);
    $pdo->query("UPDATE players SET status = 'in_auction' WHERE id = $nextId");
    echo "Player $nextId is now active until $timer.\n";
} else {
    echo "No more available players.\n";
}
