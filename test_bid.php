<?php
require 'config.php';
$_POST['player_id'] = 11;
$_POST['bid_amount'] = 50000;
$_SESSION['user_id'] = 2; // Assuming 2 is a normal user
$_SESSION['role'] = 'user';

// Mock session and call place-player-bid
ob_start();
require 'php/place-player-bid.php';
$output = ob_get_clean();
echo "Bid output: " . $output . "\n";
