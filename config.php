<?php
// config.php - Updated for your MySQL port 3307

$host = 'localhost';
$db   = 'bidnest_db';
$user = 'root';           // Change only if you have a different user
$pass = '';               // Leave empty if using default XAMPP password

// Important: Port changed to 3307 as per your setup
$port = 3307;

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Optional: echo "Database connected successfully!"; // Uncomment for testing
} catch(PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}
?>