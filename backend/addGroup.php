
<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'Not logged in']));
$creator = intval($_SESSION['user_id']);
$name = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$tripDate = isset($_POST['trip_date']) && $_POST['trip_date'] !== '' ? $_POST['trip_date'] : null;
$memberIdsRaw = $_POST['member_ids'] ?? [];

if(!$name){
    exit(json_encode(['success'=>false,'message'=>'Group name is required']));
}

$existing = $pdo->prepare('SELECT id FROM groups WHERE created_by = ? AND name = ? LIMIT 1');
$existing->execute([$creator, $name]);
if($existing->fetch()){
    exit(json_encode(['success'=>false,'message'=>'You already created a group with this name. Try a different name.']));
}

if(is_string($memberIdsRaw)){
    $decoded = json_decode($memberIdsRaw, true);
    if(json_last_error() === JSON_ERROR_NONE){
        $memberIdsRaw = $decoded;
    } else {
        $memberIdsRaw = array_filter(array_map('trim', explode(',', $memberIdsRaw)));
    }
}

$memberIds = [];
foreach((array)$memberIdsRaw as $id){
    if(is_numeric($id)) $memberIds[] = intval($id);
}

// ensure friends exist and are accepted
if($memberIds){
    $placeholders = str_repeat('?,', count($memberIds)-1) . '?';
    $check = $pdo->prepare("SELECT friend_id FROM friends WHERE user_id = ? AND status = 'accepted' AND friend_id IN ($placeholders)");
    $check->execute(array_merge([$creator], $memberIds));
    $valid = array_column($check->fetchAll(), 'friend_id');
    $memberIds = array_intersect($memberIds, $valid);
}

$members = array_unique(array_merge([$creator], $memberIds));

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('INSERT INTO groups (name,description,trip_date,created_by) VALUES (?,?,?,?)');
    $stmt->execute([$name,$description ?: null,$tripDate,$creator]);
    $group_id = intval($pdo->lastInsertId());
    $stmt2 = $pdo->prepare('INSERT INTO group_members (group_id,user_id) VALUES (?,?)');
    foreach ($members as $uid) {
        $stmt2->execute([$group_id, $uid]);
    }
    $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta) VALUES (?,?,?)');
    $log->execute([$creator,'Created Group', json_encode(['group_id'=>$group_id,'name'=>$name])]);
    $pdo->commit();
    echo json_encode(['success'=>true,'group_id'=>$group_id,'group'=>[
        'id'=>$group_id,
        'name'=>$name,
        'description'=>$description,
        'trip_date'=>$tripDate,
        'members'=>$members
    ],'redirect'=>'groups.php?group_id='.$group_id.'&created=1']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>'Error creating group']);
}
