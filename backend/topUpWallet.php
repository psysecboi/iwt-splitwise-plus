<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'Not logged in']));
$uid = $_SESSION['user_id'];
$amount = floatval($_POST['amount'] ?? 0);
if ($amount <= 0) exit(json_encode(['success'=>false,'message'=>'Invalid amount']));
$stmt = $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id=?');
$stmt->execute([$amount, $uid]);
$stmt2 = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta) VALUES (?, "Top Up Wallet", ?)');
$stmt2->execute([$uid, json_encode(['amount'=>$amount])]);
echo json_encode(['success'=>true,'message'=>'Wallet topped up']);
