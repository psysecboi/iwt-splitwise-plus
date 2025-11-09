<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'Not logged in']));
$uid = $_SESSION['user_id'];
$accepted = $pdo->prepare('SELECT u.id,u.name,u.email,u.avatar,f.created_at
						   FROM friends f
						   JOIN users u ON u.id = f.friend_id
						   WHERE f.user_id = ? AND f.status = "accepted"
						   ORDER BY u.name ASC');
$accepted->execute([$uid]);

$incoming = $pdo->prepare('SELECT u.id,u.name,u.email,u.avatar,f.created_at
						   FROM friends f
						   JOIN users u ON u.id = f.friend_id
						   WHERE f.user_id = ? AND f.status = "pending" AND f.requested_by != ?
						   ORDER BY f.created_at DESC');
$incoming->execute([$uid, $uid]);

$outgoing = $pdo->prepare('SELECT u.id,u.name,u.email,u.avatar,f.created_at
						   FROM friends f
						   JOIN users u ON u.id = f.friend_id
						   WHERE f.user_id = ? AND f.status = "pending" AND f.requested_by = ?
						   ORDER BY f.created_at DESC');
$outgoing->execute([$uid, $uid]);

echo json_encode([
	'success'=>true,
	'friends'=>$accepted->fetchAll(),
	'incoming'=>$incoming->fetchAll(),
	'outgoing'=>$outgoing->fetchAll()
]);
