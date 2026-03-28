<?php
require '../config.php';

$setting = $pdo->query("SELECT * FROM auction_settings WHERE id=1")->fetch();

if (!$setting || $setting['auction_state'] !== 'active') exit;

$now = (int)(microtime(true) * 1000);

if ($setting['timer_end'] > 0 && $now >= $setting['timer_end']) {

    $player_id = $setting['current_player_id'];

    // Check highest bid
    $stmt = $pdo->prepare("SELECT * FROM player_auction_bids WHERE player_id=? ORDER BY bid_amount DESC LIMIT 1");
    $stmt->execute([$player_id]);
    $top = $stmt->fetch();

    if ($top) {
        // SOLD
        $pdo->prepare("UPDATE players SET status='sold' WHERE id=?")
            ->execute([$player_id]);

        // Deduct purse
        $pdo->prepare("UPDATE user_teams SET purse_amount = purse_amount - ? WHERE user_id=?")
            ->execute([$top['bid_amount'], $top['user_id']]);

    } else {
        // UNSOLD
        $pdo->prepare("UPDATE players SET status='unsold' WHERE id=?")
            ->execute([$player_id]);
    }

    // Reset auction
    $pdo->prepare("UPDATE auction_settings SET current_player_id=NULL, auction_state='idle', timer_end=0 WHERE id=1")
        ->execute();
}