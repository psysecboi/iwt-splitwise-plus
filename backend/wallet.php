<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if(!isset($_SESSION['user_id'])){ echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit; }
$uid = intval($_SESSION['user_id']);

$stmt = $pdo->prepare('SELECT wallet_balance,currency FROM users WHERE id=?');
$stmt->execute([$uid]);
$row = $stmt->fetch();

$paidStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expense_payments WHERE payer_id=?');
$paidStmt->execute([$uid]);
$paid = floatval($paidStmt->fetchColumn());

$shareStmt = $pdo->prepare('SELECT COALESCE(SUM(share_amount),0) FROM expense_shares WHERE user_id=?');
$shareStmt->execute([$uid]);
$share = floatval($shareStmt->fetchColumn());

$youOweStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE payer_id = ? AND status = "pending"');
$youOweStmt->execute([$uid]);
$youOwe = round(floatval($youOweStmt->fetchColumn()), 2);

$owedStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE receiver_id = ? AND status = "pending"');
$owedStmt->execute([$uid]);
$owedToYou = round(floatval($owedStmt->fetchColumn()), 2);

echo json_encode([
	'success'=>true,
	'wallet'=>floatval($row['wallet_balance'] ?? 0),
	'currency'=>$row['currency'] ?? 'INR',
	'paid_total'=>$paid,
	'share_total'=>$share,
	'you_owe'=>$youOwe,
	'owed_to_you'=>$owedToYou,
	'net'=>$owedToYou - $youOwe
]);
