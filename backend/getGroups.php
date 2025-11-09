<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'Not logged in']));
$uid = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT g.id,g.name,g.description,g.trip_date,g.cover_image,g.created_at,
		COUNT(DISTINCT gm.user_id) AS member_count,
		COALESCE((SELECT SUM(total_amount) FROM expenses WHERE group_id = g.id),0) AS total_spent
	  FROM groups g
	  JOIN group_members gm ON gm.group_id = g.id
	  WHERE gm.user_id = ?
	  GROUP BY g.id
	  ORDER BY g.created_at DESC');
$stmt->execute([$uid]);
$groups = $stmt->fetchAll();

if($groups){
	$ids = array_column($groups,'id');
	$in = str_repeat('?,', count($ids)-1) . '?';
	$membersStmt = $pdo->prepare("SELECT gm.group_id,u.id,u.name,u.email
								   FROM group_members gm JOIN users u ON u.id = gm.user_id
								   WHERE gm.group_id IN ($in)");
	$membersStmt->execute($ids);
	$members = [];
	foreach($membersStmt->fetchAll() as $row){
		$members[$row['group_id']][] = ['id'=>$row['id'],'name'=>$row['name'],'email'=>$row['email']];
	}
	foreach($groups as &$g){
		$g['members'] = $members[$g['id']] ?? [];
	}
}

echo json_encode(['success'=>true,'groups'=>$groups]);
