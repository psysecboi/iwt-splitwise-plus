<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if(!isset($_SESSION['user_id'])){ echo json_encode(['success'=>false,'message'=>'Not logged in']); exit; }
$uid = intval($_SESSION['user_id']);

// Wallet summary
$paidStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expense_payments WHERE payer_id=?');
$paidStmt->execute([$uid]);
$paidTotal = round(floatval($paidStmt->fetchColumn()),2);

$shareStmt = $pdo->prepare('SELECT COALESCE(SUM(share_amount),0) FROM expense_shares WHERE user_id=?');
$shareStmt->execute([$uid]);
$shareTotal = round(floatval($shareStmt->fetchColumn()),2);

$pendingOweStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE payer_id = ? AND status = "pending"');
$pendingOweStmt->execute([$uid]);
$youOwe = round(floatval($pendingOweStmt->fetchColumn()), 2);

$pendingReceiveStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE receiver_id = ? AND status = "pending"');
$pendingReceiveStmt->execute([$uid]);
$owedToYou = round(floatval($pendingReceiveStmt->fetchColumn()), 2);

$userStmt = $pdo->prepare('SELECT wallet_balance,currency,name,email,avatar,created_at,bio FROM users WHERE id=?');
$userStmt->execute([$uid]);
$userRow = $userStmt->fetch();

$wallet = round(floatval($userRow['wallet_balance'] ?? 0),2);
$net = round($owedToYou - $youOwe,2);

// Monthly spending (last 6 months)
$monthlyStmt = $pdo->prepare("SELECT DATE_FORMAT(e.occurred_on, '%Y-%m') AS month, SUM(es.share_amount) AS total
                               FROM expense_shares es
                               JOIN expenses e ON es.expense_id = e.id
                               WHERE es.user_id = ?
                                 AND e.occurred_on >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                               GROUP BY month
                               ORDER BY month ASC");
$monthlyStmt->execute([$uid]);
$monthly = $monthlyStmt->fetchAll();

// Category distribution
$categoryStmt = $pdo->prepare("SELECT e.category, SUM(es.share_amount) AS total
                                FROM expense_shares es
                                JOIN expenses e ON es.expense_id = e.id
                                WHERE es.user_id = ?
                                GROUP BY e.category
                                ORDER BY total DESC");
$categoryStmt->execute([$uid]);
$categories = $categoryStmt->fetchAll();

// Recent expenses (limit 6)
$recentExpensesStmt = $pdo->prepare("SELECT e.id,e.description,e.total_amount,e.category,e.occurred_on,g.name AS group_name
                                      FROM expenses e
                                      JOIN group_members gm ON gm.group_id = e.group_id AND gm.user_id = ?
                                      JOIN groups g ON g.id = e.group_id
                                      ORDER BY e.created_at DESC
                                      LIMIT 6");
$recentExpensesStmt->execute([$uid]);
$recentExpenses = $recentExpensesStmt->fetchAll();

// Recent activity
$activityStmt = $pdo->prepare('SELECT action, meta, created_at FROM activity_log WHERE user_id=? ORDER BY created_at DESC LIMIT 15');
$activityStmt->execute([$uid]);
$activities = [];
foreach($activityStmt->fetchAll() as $row){
    $meta = json_decode($row['meta'], true);
    $activities[] = [
        'action'=>$row['action'],
        'meta'=>$meta,
        'created_at'=>$row['created_at']
    ];
}

// Friend balances from pending transactions
$friendBalances = [];
$txnStmt = $pdo->prepare('SELECT payer_id, receiver_id, amount FROM transactions WHERE (payer_id = ? OR receiver_id = ?) AND status = "pending"');
$txnStmt->execute([$uid, $uid]);
foreach($txnStmt->fetchAll() as $txn){
    $payerId = intval($txn['payer_id']);
    $receiverId = intval($txn['receiver_id']);
    $amount = round(floatval($txn['amount']), 2);
    if($payerId === $uid){
        $friendBalances[$receiverId] = round(($friendBalances[$receiverId] ?? 0) - $amount, 2);
    } elseif($receiverId === $uid){
        $friendBalances[$payerId] = round(($friendBalances[$payerId] ?? 0) + $amount, 2);
    }
}

$friendDetails = [];
if($friendBalances){
    $friendIds = array_values(array_filter(array_keys($friendBalances), function($id) use ($uid){
        return $id !== $uid;
    }));
    if($friendIds){
        $placeholders = implode(',', array_fill(0, count($friendIds), '?'));
        $friendStmt = $pdo->prepare("SELECT id,name,email,avatar FROM users WHERE id IN ($placeholders)");
        $friendStmt->execute($friendIds);
        foreach($friendStmt->fetchAll() as $row){
            $friendDetails[$row['id']] = $row;
        }
    }
}

$balances = [];
foreach($friendBalances as $friendId => $balance){
    if($friendId == $uid) continue;
    $details = $friendDetails[$friendId] ?? ['id'=>$friendId,'name'=>'Friend #'.$friendId,'email'=>null,'avatar'=>null];
    $balances[] = [
        'id'=>$friendId,
        'name'=>$details['name'],
        'email'=>$details['email'],
        'avatar'=>$details['avatar'],
        'net'=>round($balance,2)
    ];
}

usort($balances, function($a,$b){ return abs($b['net']) <=> abs($a['net']); });
$balances = array_slice($balances,0,8);

// Pending friend requests count
$pendingStmt = $pdo->prepare("SELECT COUNT(*) FROM friends WHERE user_id=? AND status='pending' AND requested_by != ?");
$pendingStmt->execute([$uid,$uid]);
$pendingRequests = intval($pendingStmt->fetchColumn());

// Settlements summary (recent 5)
$settlementsStmt = $pdo->prepare('SELECT s.id,s.payer_id,s.receiver_id,s.amount,s.created_at,u1.name AS payer_name,u2.name AS receiver_name
                                  FROM settlements s
                                  JOIN users u1 ON u1.id = s.payer_id
                                  JOIN users u2 ON u2.id = s.receiver_id
                                  WHERE s.payer_id = ? OR s.receiver_id = ?
                                  ORDER BY s.created_at DESC LIMIT 5');
$settlementsStmt->execute([$uid,$uid]);
$settlements = $settlementsStmt->fetchAll();

// Groups overview (top 4)
$groupsStmt = $pdo->prepare('SELECT g.id,g.name,g.trip_date,
                                    COUNT(DISTINCT gm.user_id) AS member_count,
                                    COALESCE((SELECT SUM(total_amount) FROM expenses WHERE group_id = g.id),0) AS total_spent
                             FROM groups g
                             JOIN group_members gm ON gm.group_id = g.id
                             WHERE gm.user_id = ?
                             GROUP BY g.id
                             ORDER BY g.created_at DESC
                             LIMIT 4');
$groupsStmt->execute([$uid]);
$groups = $groupsStmt->fetchAll();


echo json_encode([
    'success'=>true,
    'wallet_summary'=>[
        'wallet'=>$wallet,
        'currency'=>$userRow['currency'] ?? 'INR',
        'paid_total'=>$paidTotal,
        'share_total'=>$shareTotal,
        'net'=>$net,
        'you_owe'=>$youOwe,
        'owed_to_you'=>$owedToYou
    ],
    'profile'=>[
        'name'=>$userRow['name'] ?? null,
        'email'=>$userRow['email'] ?? null,
        'avatar'=>$userRow['avatar'] ?? null,
        'bio'=>$userRow['bio'] ?? null,
        'created_at'=>$userRow['created_at'] ?? null
    ],
    'monthly_spending'=>$monthly,
    'category_distribution'=>$categories,
    'recent_expenses'=>$recentExpenses,
    'recent_activity'=>$activities,
    'friend_balances'=>$balances,
    'pending_requests'=>$pendingRequests,
    'settlements'=>$settlements,
    'groups'=>$groups
]);
?>
