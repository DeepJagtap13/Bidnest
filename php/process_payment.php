<?php
// php/process_payment.php
require '../config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$auction_id = (int)$_POST['auction_id'];
$payment_id = $_POST['razorpay_payment_id'];
$amount = (float)$_POST['amount'];

$stmt = $pdo->prepare("UPDATE auctions SET payment_status = 'paid', payment_id = ? WHERE id = ? AND winner_id = ?");
$stmt->execute([$payment_id, $auction_id, $_SESSION['user_id']]);

echo json_encode(['success' => true]);
?>