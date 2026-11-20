<?php
// Database connection (PDO) + base URL
define('BASE_URL', 'http://localhost:8080/buy-sell-marketplace');

$host = 'localhost';
$db   = 'buy_sell_marketplace';
$user = 'root';
$pass = '';   // XAMPP default is empty

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die('Database connection failed. Check config/database.php');
}