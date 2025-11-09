<?php
// Quick DB connectivity test for local dev (XAMPP)
$host = '127.0.0.1';
$port = getenv('DB_PORT') ?: 3306; // XAMPP default
$user = 'root';
$pass = '';
$db = 'splitwise_db';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    echo "Connected OK to $host:$port/$db\n";
} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
}
