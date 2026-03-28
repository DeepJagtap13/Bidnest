<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
require '../config.php';

$id = intval($_POST['id'] ?? 0);
$minutes = intval($_POST['minutes'] ?? 5); // 5 or 10

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    exit;
}

$endTime = date('Y-m-d H:i:s', strtotime("+$minutes minutes"));

$stmt = $pdo->prepare("UPDATE auctions SET live_status = 'live', live_start_time = NOW(), end_time = ? WHERE id = ?");
$stmt->execute([$endTime, $id]);

echo json_encode(['success' => true]);
?>