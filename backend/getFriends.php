<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'Not logged in']));
$uid = $_SESSION['user_id'];
$query = trim($_GET['query'] ?? '');
$search = "%$query%";
$stmt = $pdo->prepare(
		'SELECT u.id,u.name,u.email,
				IFNULL((SELECT status FROM friends f WHERE f.user_id = :me AND f.friend_id = u.id), "none") as relationship
		 FROM users u
		 WHERE (u.name LIKE :search OR u.email LIKE :search OR u.id = :exact)
			 AND u.id != :me
		 ORDER BY u.name ASC
		 LIMIT 10'
);
$stmt->execute([
		':search'=>$search,
		':exact'=>ctype_digit($query) ? intval($query) : 0,
		':me'=>$uid
]);
$users = $stmt->fetchAll();
echo json_encode(['success'=>true,'users'=>$users]);
