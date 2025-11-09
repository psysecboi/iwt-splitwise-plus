<?php
require 'config.php'; header('Content-Type: application/json'); session_start();
if($_SERVER['REQUEST_METHOD']!=='POST'){ echo json_encode(['error'=>'Invalid']); exit; }
$user_id = $_POST['user_id'] ? intval($_POST['user_id']) : (isset($_SESSION['user_id'])?$_SESSION['user_id']:null);
$message = trim($_POST['message'] ?? ''); if(!$message){ echo json_encode(['error'=>'Missing message']); exit; }
$stmt = $pdo->prepare('INSERT INTO feedback (user_id,message) VALUES (?,?)');
if($stmt->execute([$user_id,$message])) echo json_encode(['message'=>'Thanks for feedback']); else echo json_encode(['error'=>'Failed']);
