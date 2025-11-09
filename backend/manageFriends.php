<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if(!isset($_SESSION['user_id'])){ echo json_encode(['error'=>'Unauthorized']); exit; }
$me = intval($_SESSION['user_id']);
$action = $_GET['action'] ?? ($_POST['action'] ?? 'list');

switch($action){
  case 'list':
    $stmt = $pdo->prepare('SELECT u.id,u.name,u.email,u.avatar,f.created_at
                           FROM friends f JOIN users u ON u.id = f.friend_id
                           WHERE f.user_id=? AND f.status="accepted" ORDER BY u.name');
    $stmt->execute([$me]);
    echo json_encode(['friends'=>$stmt->fetchAll()]);
    break;

  case 'requests':
    $stmt = $pdo->prepare('SELECT u.id,u.name,u.email,u.avatar,f.created_at
                           FROM friends f JOIN users u ON u.id = f.friend_id
                           WHERE f.user_id=? AND f.status="pending" AND f.requested_by != ?');
    $stmt->execute([$me,$me]);
    echo json_encode(['incoming'=>$stmt->fetchAll()]);
    break;

  case 'search':
    $q = trim($_GET['q'] ?? '');
    $stmt = $pdo->prepare('SELECT u.id,u.name,u.email,
              IFNULL((SELECT status FROM friends f WHERE f.user_id=? AND f.friend_id=u.id),"none") as relationship
            FROM users u
            WHERE (u.name LIKE ? OR u.email LIKE ? OR u.id = ?)
              AND u.id != ?
            ORDER BY u.name ASC LIMIT 20');
    $stmt->execute([$me, "%$q%", "%$q%", ctype_digit($q)?intval($q):0, $me]);
    echo json_encode(['results'=>$stmt->fetchAll()]);
    break;

  case 'add':
    $friend = intval($_POST['friend_id'] ?? 0);
    if(!$friend){ echo json_encode(['error'=>'Missing friend_id']); break; }
    $_POST['friend_id'] = $friend; // reuse addFriend logic
    require __DIR__ . '/addFriend.php';
    break;

  case 'respond':
    $friend = intval($_POST['friend_id'] ?? 0);
    $decision = $_POST['decision'] ?? 'pending';
    if(!$friend){ echo json_encode(['error'=>'Missing friend_id']); break; }
    if(!in_array($decision,['accepted','declined'])){ echo json_encode(['error'=>'Invalid decision']); break; }
    $pdo->beginTransaction();
    try{
      if($decision === 'declined'){
        $del = $pdo->prepare('DELETE FROM friends WHERE (user_id=? AND friend_id=?) OR (user_id=? AND friend_id=?)');
        $del->execute([$me,$friend,$friend,$me]);
      } else {
        $upd = $pdo->prepare('UPDATE friends SET status="accepted" WHERE (user_id=? AND friend_id=?) OR (user_id=? AND friend_id=?)');
        $upd->execute([$me,$friend,$friend,$me]);
        $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta) VALUES (?,?,?)');
        $log->execute([$me,'Accepted Friend', json_encode(['friend_id'=>$friend])]);
        $log->execute([$friend,'Friend Request Accepted', json_encode(['friend_id'=>$me])]);
      }
      $pdo->commit();
      echo json_encode(['message'=>$decision === 'declined' ? 'Request declined' : 'Friend added']);
    }catch(Exception $e){
      $pdo->rollBack();
      echo json_encode(['error'=>'Unable to update request']);
    }
    break;

  case 'remove':
    $friend = intval($_POST['friend_id'] ?? 0);
    if(!$friend){ echo json_encode(['error'=>'Missing friend_id']); break; }
    $del = $pdo->prepare('DELETE FROM friends WHERE (user_id=? AND friend_id=?) OR (user_id=? AND friend_id=?)');
    $del->execute([$me,$friend,$friend,$me]);
    echo json_encode(['message'=>'Removed']);
    break;

  default:
    echo json_encode(['error'=>'Invalid action']);
}
