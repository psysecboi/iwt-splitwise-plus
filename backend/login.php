<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if($_SERVER['REQUEST_METHOD'] !== 'POST'){ echo json_encode(['error'=>'Invalid']); exit; }
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
if(!$email || !$password){ echo json_encode(['error'=>'Missing']); exit; }
$stmt = $pdo->prepare('SELECT id,name,password FROM users WHERE email=?');
$stmt->execute([$email]);
$u = $stmt->fetch();
if(!$u || !password_verify($password, $u['password'])){ echo json_encode(['error'=>'Invalid credentials']); exit; }
$_SESSION['user_id'] = $u['id'];
$_SESSION['name'] = $u['name'];
$_SESSION['email'] = $email;
echo json_encode(['message'=>'OK']);
