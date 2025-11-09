<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$groupId = intval($_GET['group_id'] ?? 0);
$userId = intval($_SESSION['user_id']);
if ($groupId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing group id']);
    exit;
}

// Ensure the current user belongs to the group
$membership = $pdo->prepare('SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?');
$membership->execute([$groupId, $userId]);
if (!$membership->fetchColumn()) {
    echo json_encode(['success' => false, 'message' => 'You are not allowed to view this group']);
    exit;
}

$stmt = $pdo->prepare('SELECT u.id, u.name, u.email FROM group_members gm JOIN users u ON u.id = gm.user_id WHERE gm.group_id = ? ORDER BY u.name ASC');
$stmt->execute([$groupId]);
$members = $stmt->fetchAll();

echo json_encode(['success' => true, 'members' => $members]);
