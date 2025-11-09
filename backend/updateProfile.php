<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if(!isset($_SESSION['user_id'])){ echo json_encode(['success'=>false,'message'=>'Not logged in']); exit; }

$userId = intval($_SESSION['user_id']);
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$bio = trim($_POST['bio'] ?? '');
$currency = strtoupper(trim($_POST['currency'] ?? 'INR'));
$password = $_POST['password'] ?? '';

if(!$name || !$email){
    echo json_encode(['success'=>false,'message'=>'Name and email are required']);
    exit;
}
if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    echo json_encode(['success'=>false,'message'=>'Invalid email format']);
    exit;
}

$allowedCurrencies = ['INR','USD','EUR','GBP'];
if(!in_array($currency, $allowedCurrencies, true)){
    $currency = 'INR';
}

try {
    // Ensure email unique
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
    $check->execute([$email, $userId]);
    if($check->fetch()){
        echo json_encode(['success'=>false,'message'=>'Email already in use']);
        exit;
    }

    if($password && strlen($password) < 6){
        echo json_encode(['success'=>false,'message'=>'Password must be at least 6 characters']);
        exit;
    }

    $pdo->beginTransaction();

    if($password){
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET name=?, email=?, bio=?, currency=?, password=? WHERE id=?');
        $stmt->execute([$name,$email,$bio ?: null,$currency,$hash,$userId]);
    } else {
        $stmt = $pdo->prepare('UPDATE users SET name=?, email=?, bio=?, currency=? WHERE id=?');
        $stmt->execute([$name,$email,$bio ?: null,$currency,$userId]);
    }

    $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta) VALUES (?,?,?)');
    $log->execute([$userId,'Updated Profile', json_encode(['currency'=>$currency])]);

    $pdo->commit();

    $_SESSION['name'] = $name;
    $_SESSION['email'] = $email;

    echo json_encode(['success'=>true,'message'=>'Profile updated']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>'Unable to update profile']);
}
