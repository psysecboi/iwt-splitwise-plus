
<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'Not logged in']));
$group_id = intval($_GET['group_id'] ?? 0);
if (!$group_id) exit(json_encode(['success'=>false,'message'=>'Missing group_id']));
$stmt = $pdo->prepare('SELECT e.id,e.description,e.category,e.total_amount,e.split_type,e.occurred_on,e.created_at,
							  u.name AS created_by_name
					   FROM expenses e
					   JOIN users u ON u.id = e.created_by
					   WHERE e.group_id=?
					   ORDER BY e.created_at DESC');
$stmt->execute([$group_id]);
$expenses = $stmt->fetchAll();

if($expenses){
	$ids = array_column($expenses,'id');
	$in = str_repeat('?,', count($ids)-1) . '?';
	$paymentsStmt = $pdo->prepare("SELECT ep.expense_id,ep.payer_id,ep.amount,u.name
									FROM expense_payments ep JOIN users u ON u.id = ep.payer_id
									WHERE ep.expense_id IN ($in)");
	$paymentsStmt->execute($ids);
	$payments = [];
	foreach($paymentsStmt->fetchAll() as $p){
		$payments[$p['expense_id']][] = $p;
	}

	$sharesStmt = $pdo->prepare("SELECT es.expense_id,es.user_id,es.share_amount,u.name
								  FROM expense_shares es JOIN users u ON u.id = es.user_id
								  WHERE es.expense_id IN ($in)");
	$sharesStmt->execute($ids);
	$shares = [];
	foreach($sharesStmt->fetchAll() as $s){
		$shares[$s['expense_id']][] = $s;
	}

	foreach($expenses as &$e){
		$e['payments'] = $payments[$e['id']] ?? [];
		$e['shares'] = $shares[$e['id']] ?? [];
	}
}

echo json_encode(['success'=>true,'expenses'=>$expenses]);
