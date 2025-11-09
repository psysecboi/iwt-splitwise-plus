<?php
require 'config.php';
header('Content-Type: application/json');
if($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'Invalid request']); exit; }
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
if(!$name || !$email || !$password){ echo json_encode(['error'=>'Missing fields']); exit; }
if(!filter_var($email, FILTER_VALIDATE_EMAIL)){ echo json_encode(['error'=>'Invalid email']); exit; }
if(strlen($password) < 6){ echo json_encode(['error'=>'Password too short']); exit; }
$stmt = $pdo->prepare('SELECT id FROM users WHERE email=?');
$stmt->execute([$email]);
if($stmt->fetch()){ echo json_encode(['error'=>'Email already registered']); exit; }
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare('INSERT INTO users (name,email,password) VALUES (?,?,?)');
try{
  $stmt->execute([$name,$email,$hash]);
  $userId = $pdo->lastInsertId();
  $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta) VALUES (?, ?, ?)');
  $log->execute([$userId, 'Signed Up', json_encode(['email'=>$email])]);
  echo json_encode(['message'=>'Signed up']);
}catch(Exception $e){
  // Log the exception message locally for debugging (do not expose in production)
  @file_put_contents(__DIR__ . '/debug.log', date('c') . " Signup error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
  echo json_encode(['error'=>'Signup failed']);
}
