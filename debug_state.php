<?php
require 'config.php';
header('Content-Type: text/plain');

echo "=== AUCTION SETTINGS ===\n";
$s = $pdo->query("SELECT * FROM auction_settings WHERE id = 1")->fetch();
if ($s) {
    foreach ($s as $k => $v) {
        if (!is_numeric($k)) echo "$k: $v\n";
    }
} else {
    echo "No auction_settings found!\n";
}

echo "\n=== PLAYERS (non-available) ===\n";
$players = $pdo->query("SELECT id, name, status, base_price FROM players WHERE status != 'available' LIMIT 10")->fetchAll();
foreach ($players as $p) {
    echo "#{$p['id']} {$p['name']} status={$p['status']} base={$p['base_price']}\n";
}

echo "\n=== CURRENT PLAYER IN AUCTION ===\n";
if ($s && $s['current_player_id']) {
    $stmt = $pdo->prepare("SELECT * FROM players WHERE id = ?");
    $stmt->execute([$s['current_player_id']]);
    $cp = $stmt->fetch();
    if ($cp) {
        echo "Name: {$cp['name']}, Status: {$cp['status']}, BasePrice: {$cp['base_price']}\n";
    } else {
        echo "Player ID {$s['current_player_id']} NOT FOUND in players table!\n";
    }
} else {
    echo "No current player set\n";
}
?>
