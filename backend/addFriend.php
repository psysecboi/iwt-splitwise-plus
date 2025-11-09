<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'Not logged in']));
$me = intval($_SESSION['user_id']);
$identifier = trim($_POST['identifier'] ?? '');
$friendId = intval($_POST['friend_id'] ?? 0);
if(!$friendId && !$identifier){
    exit(json_encode(['success'=>false,'message'=>'Provide an email, name, or ID.']));
}

if(!$friendId){
    $lookup = $pdo->prepare('SELECT id,name,email FROM users WHERE (email = :identifier OR id = :id) OR name = :name LIMIT 1');
    $lookup->execute([
        ':identifier'=>$identifier,
        ':id'=>ctype_digit($identifier)?intval($identifier):0,
        ':name'=>$identifier
    ]);
    $target = $lookup->fetch();
    if(!$target){
        exit(json_encode(['success'=>false,'message'=>'No user found for that identifier.']));
    }
    $friendId = intval($target['id']);
} else {
    $lookup = $pdo->prepare('SELECT id,name,email FROM users WHERE id=?');
    $lookup->execute([$friendId]);
    $target = $lookup->fetch();
}

if(!$target){
    exit(json_encode(['success'=>false,'message'=>'User not found.']));
}
if($friendId === $me){
    exit(json_encode(['success'=>false,'message'=>'You cannot add yourself.']));
}

// Check existing friendship
$check = $pdo->prepare('SELECT status, requested_by FROM friends WHERE user_id = ? AND friend_id = ?');
$check->execute([$me, $friendId]);
$existing = $check->fetch();

if($existing){
    if($existing['status'] === 'accepted'){
        exit(json_encode(['success'=>true,'message'=>'Already friends.']));
    }
    if(intval($existing['requested_by']) !== $me){
        // Request was initiated by other user -> accept
        $pdo->beginTransaction();
        try{
            $upd = $pdo->prepare('UPDATE friends SET status="accepted" WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)');
            $upd->execute([$me,$friendId,$friendId,$me]);
            $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta) VALUES (?,?,?)');
            $log->execute([$me,'Accepted Friend', json_encode(['friend_id'=>$friendId])]);
            $log->execute([$friendId,'Friend Request Accepted', json_encode(['friend_id'=>$me])]);
            $pdo->commit();
            exit(json_encode(['success'=>true,'message'=>'Friend request accepted.']));
        }catch(Exception $e){
            $pdo->rollBack();
            exit(json_encode(['success'=>false,'message'=>'Could not accept friend request.']));
        }
    }
    exit(json_encode(['success'=>false,'message'=>'Friend request already sent.']));
}

// Check reverse row (friend added you)
$checkReverse = $pdo->prepare('SELECT status, requested_by FROM friends WHERE user_id = ? AND friend_id = ?');
$checkReverse->execute([$friendId, $me]);
$reverse = $checkReverse->fetch();
if($reverse){
    if($reverse['status'] === 'accepted'){
        exit(json_encode(['success'=>true,'message'=>'Already friends.']));
    }
    // Accept existing pending request
    $pdo->beginTransaction();
    try{
        $upd = $pdo->prepare('UPDATE friends SET status="accepted" WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)');
        $upd->execute([$me,$friendId,$friendId,$me]);
        $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta) VALUES (?,?,?)');
        $log->execute([$me,'Accepted Friend', json_encode(['friend_id'=>$friendId])]);
        $log->execute([$friendId,'Friend Request Accepted', json_encode(['friend_id'=>$me])]);
        $pdo->commit();
        exit(json_encode(['success'=>true,'message'=>'Friend request accepted.']));
    }catch(Exception $e){
        $pdo->rollBack();
        exit(json_encode(['success'=>false,'message'=>'Could not accept friend request.']));
    }
}

// Create new friend request entries (both directions)
$pdo->beginTransaction();
try{
    $ins = $pdo->prepare('INSERT INTO friends (user_id, friend_id, status, requested_by) VALUES (?,?,"pending",?)');
    $ins->execute([$me,$friendId,$me]);
    $ins->execute([$friendId,$me,$me]);
    $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta) VALUES (?,?,?)');
    $log->execute([$me,'Sent Friend Request', json_encode(['friend_id'=>$friendId])]);
    $pdo->commit();
    echo json_encode(['success'=>true,'message'=>'Friend request sent']);
}catch(Exception $e){
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>'Unable to send friend request']);
}
