<?php
// DB configuration
// DB connection settings
// If you use XAMPP the default MySQL port is 3306. You can override by setting an
// environment variable DB_PORT (useful if you run multiple MySQL instances).
$DB_HOST = '127.0.0.1';
$DB_NAME = 'splitwise_db';
$DB_USER = 'root';
$DB_PASS = '';
$DB_PORT = getenv('DB_PORT') ?: 3306; // default to 3306 for XAMPP

try{
  $pdo = new PDO("mysql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
}catch(Exception $e){
  http_response_code(500);
  echo json_encode(['error'=>'DB connection failed: '.$e->getMessage()]);
  exit;
}
