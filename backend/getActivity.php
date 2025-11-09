<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'Not logged in']));
$uid = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT * FROM activity_log WHERE user_id=? ORDER BY created_at DESC LIMIT 20');
$stmt->execute([$uid]);
$activities = $stmt->fetchAll();
echo json_encode(['success'=>true,'activities'=>$activities]);
