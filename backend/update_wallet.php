<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$userId = intval($_SESSION['user_id']);
$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Enter a valid amount']);
    exit;
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?');
    $stmt->execute([$amount, $userId]);

    $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta) VALUES (?,?,?)');
    $log->execute([$userId, 'Wallet Top Up', json_encode(['amount' => $amount])]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Wallet updated']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Unable to update wallet']);
}
