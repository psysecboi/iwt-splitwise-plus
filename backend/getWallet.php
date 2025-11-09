<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'Not logged in']));
$uid = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT COALESCE(SUM(ep.amount),0) FROM expense_payments ep WHERE ep.payer_id=?');
$stmt->execute([$uid]);
$paid_total = round(floatval($stmt->fetchColumn() ?: 0),2);

$stmt = $pdo->prepare('SELECT COALESCE(SUM(es.share_amount),0) FROM expense_shares es WHERE es.user_id=?');
$stmt->execute([$uid]);
$share_total = round(floatval($stmt->fetchColumn() ?: 0),2);

$pendingOweStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE payer_id = ? AND status = "pending"');
$pendingOweStmt->execute([$uid]);
$you_owe = round(floatval($pendingOweStmt->fetchColumn() ?: 0), 2);

$pendingReceiveStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE receiver_id = ? AND status = "pending"');
$pendingReceiveStmt->execute([$uid]);
$owed_to_you = round(floatval($pendingReceiveStmt->fetchColumn() ?: 0), 2);

$net = round($owed_to_you - $you_owe, 2);

$walletStmt = $pdo->prepare('SELECT wallet_balance, currency FROM users WHERE id=?');
$walletStmt->execute([$uid]);
$userRow = $walletStmt->fetch();
$wallet = round(floatval($userRow['wallet_balance'] ?? 0),2);
$currency = $userRow['currency'] ?? 'INR';

echo json_encode([
	'success'=>true,
	'wallet'=>$wallet,
	'currency'=>$currency,
	'you_owe'=>$you_owe,
	'owed_to_you'=>$owed_to_you,
	'paid_total'=>$paid_total,
	'share_total'=>$share_total,
	'net'=>$net
]);
