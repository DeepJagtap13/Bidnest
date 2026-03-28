<?php
require '../config.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') exit;

$team_id = (int)$_POST['team_id'];
$stmt = $pdo->prepare("UPDATE user_teams SET status = 'approved' WHERE team_id = ?");
$stmt->execute([$team_id]);
echo 'ok';
?>