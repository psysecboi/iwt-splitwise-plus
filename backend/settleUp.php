
<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'Not logged in']));

$userId = intval($_SESSION['user_id']);
$friendId = intval($_POST['receiver_id'] ?? 0);
$amount = floatval($_POST['amount'] ?? 0);
$groupId = isset($_POST['group_id']) && $_POST['group_id'] !== '' ? intval($_POST['group_id']) : null;
$direction = $_POST['direction'] ?? 'outgoing'; // outgoing = you pay friend, incoming = friend pays you

if($friendId <= 0 || $amount <= 0){
	exit(json_encode(['success'=>false,'message'=>'Missing data']));
}

$payerId = $direction === 'incoming' ? $friendId : $userId;
$receiverId = $direction === 'incoming' ? $userId : $friendId;

$pdo->beginTransaction();
try {
	$stmt = $pdo->prepare('INSERT INTO settlements (payer_id,receiver_id,amount,group_id) VALUES (?,?,?,?)');
	$stmt->execute([$payerId,$receiverId,$amount,$groupId]);

	$walletUpdate = $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id=?');
	$walletUpdate->execute([-1 * $amount, $payerId]);
	$walletUpdate->execute([$amount, $receiverId]);

		// Adjust pending transactions between the two users
		$settlePayer = $direction === 'incoming' ? $friendId : $userId;
		$settleReceiver = $direction === 'incoming' ? $userId : $friendId;
		$txnStmt = $pdo->prepare('SELECT id, amount FROM transactions WHERE payer_id = ? AND receiver_id = ? AND status = "pending" ORDER BY created_at ASC FOR UPDATE');
		$txnStmt->execute([$settlePayer, $settleReceiver]);
		$remaining = round($amount, 2);
		foreach($txnStmt->fetchAll() as $txn){
			$txnId = intval($txn['id']);
			$txnAmount = round(floatval($txn['amount']), 2);
			if($txnAmount <= 0){
				continue;
			}
			if($remaining >= $txnAmount){
				$remaining = round($remaining - $txnAmount, 2);
				$pdo->prepare('UPDATE transactions SET status = "settled", updated_at = NOW() WHERE id = ?')->execute([$txnId]);
			} else {
				$pdo->prepare('UPDATE transactions SET amount = amount - ?, updated_at = NOW() WHERE id = ?')->execute([$remaining, $txnId]);
				$remaining = 0;
				break;
			}
		}

		if($remaining > 0){
			// Over-payment flips direction
			$pdo->prepare('INSERT INTO transactions (payer_id, receiver_id, group_id, amount, status) VALUES (?,?,?,?,"pending")')
				->execute([$settleReceiver, $settlePayer, $groupId, $remaining]);
		}

	$log = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta) VALUES (?,?,?)');
	$meta = json_encode(['friend_id'=>$friendId,'amount'=>$amount,'direction'=>$direction]);
	$log->execute([$userId,'Settlement', $meta]);
	$log->execute([$friendId,'Settlement', $meta]);

	$pdo->commit();
	echo json_encode(['success'=>true,'message'=>'Settlement recorded']);
} catch (Exception $e) {
	$pdo->rollBack();
	echo json_encode(['success'=>false,'message'=>'Failed to record settlement']);
}
