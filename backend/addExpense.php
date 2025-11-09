
<?php
require 'config.php';
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id'])) exit(json_encode(['success'=>false,'message'=>'Not logged in']));

$payload = json_decode(file_get_contents('php://input'), true);
if(!is_array($payload)){ exit(json_encode(['success'=>false,'message'=>'Invalid payload'])); }

$groupId = intval($payload['group_id'] ?? 0);
$description = trim($payload['description'] ?? '');
$category = trim($payload['category'] ?? 'General');
$total = isset($payload['total_amount']) ? floatval($payload['total_amount']) : 0;
$payers = $payload['payers'] ?? [];
$splitType = $payload['split_type'] ?? 'equal';
$shares = $payload['shares'] ?? [];
$occurredOn = isset($payload['occurred_on']) && $payload['occurred_on'] !== '' ? $payload['occurred_on'] : date('Y-m-d');
$creator = intval($_SESSION['user_id']);

if(!$groupId || !$description || $total <= 0 || empty($payers) || empty($shares)){
    exit(json_encode(['success'=>false,'message'=>'Missing required fields']));
}

// Ensure user is part of group
$membership = $pdo->prepare('SELECT 1 FROM group_members WHERE group_id=? AND user_id=?');
$membership->execute([$groupId,$creator]);
if(!$membership->fetch()){
    exit(json_encode(['success'=>false,'message'=>'You are not a member of this group']));
}

// Fetch valid members to validate input
$membersStmt = $pdo->prepare('SELECT user_id FROM group_members WHERE group_id=?');
$membersStmt->execute([$groupId]);
$validMembers = array_column($membersStmt->fetchAll(), 'user_id');
if(!$validMembers){
    exit(json_encode(['success'=>false,'message'=>'Group has no members']));
}

$validSet = array_flip(array_map('intval',$validMembers));

$payerMap = [];
foreach($payers as $payer){
    $uid = intval($payer['user_id'] ?? 0);
    $amount = isset($payer['amount']) ? floatval($payer['amount']) : 0;
    if(!$uid || !isset($validSet[$uid]) || $amount <= 0){
        exit(json_encode(['success'=>false,'message'=>'Invalid payer information']));
    }
    $payerMap[$uid] = ($payerMap[$uid] ?? 0) + $amount;
}

if(round(array_sum($payerMap),2) !== round($total,2)){
    exit(json_encode(['success'=>false,'message'=>'Payer amounts must sum to total']));
}

$splitType = strtolower($splitType);
if($splitType === 'custom') $splitType = 'exact';
if(!in_array($splitType, ['equal','percentage','exact'])){
    exit(json_encode(['success'=>false,'message'=>'Unsupported split type']));
}

$shareUsers = [];
foreach($shares as $share){
    $uid = intval($share['user_id'] ?? 0);
    if(!$uid || !isset($validSet[$uid])){
        exit(json_encode(['success'=>false,'message'=>'Invalid share member']));
    }
    $shareUsers[] = $uid;
}
$shareUsers = array_values(array_unique($shareUsers));

if(!$shareUsers){
    exit(json_encode(['success'=>false,'message'=>'No members selected for split']));
}

$shareMap = [];
switch($splitType){
    case 'equal':
        $count = count($shareUsers);
        $base = floor(($total / $count) * 100) / 100;
        $assigned = 0;
        foreach($shareUsers as $index => $uid){
            if($index === $count - 1){
                $shareMap[$uid] = round($total - $assigned, 2);
            } else {
                $shareMap[$uid] = round($base, 2);
                $assigned += $shareMap[$uid];
            }
        }
        break;

    case 'percentage':
        $percentTotal = 0;
        foreach($shares as $share){
            $uid = intval($share['user_id']);
            $value = isset($share['value']) ? floatval($share['value']) : 0;
            $percentTotal += $value;
            $shareMap[$uid] = round($total * $value / 100, 2);
        }
        if(round($percentTotal,2) !== 100.00){
            exit(json_encode(['success'=>false,'message'=>'Percentages must add up to 100']));
        }
        // Fix rounding difference
        $diff = round($total - array_sum($shareMap), 2);
        if(abs($diff) >= 0.01){
            $lastUid = $shareUsers[count($shareUsers)-1];
            $shareMap[$lastUid] = round(($shareMap[$lastUid] ?? 0) + $diff, 2);
        }
        break;

    case 'exact':
        $sum = 0;
        foreach($shares as $share){
            $uid = intval($share['user_id']);
            $value = isset($share['value']) ? floatval($share['value']) : 0;
            $sum += $value;
            $shareMap[$uid] = round($value, 2);
        }
        if(round($sum,2) !== round($total,2)){
            exit(json_encode(['success'=>false,'message'=>'Exact amounts must sum to total']));
        }
        break;
}
$totalPaid = round(array_sum($payerMap), 2);

$pdo->beginTransaction();
try {
    $expenseStmt = $pdo->prepare('INSERT INTO expenses (group_id,description,category,total_amount,split_type,occurred_on,created_by) VALUES (?,?,?,?,?,?,?)');
    $expenseStmt->execute([$groupId,$description,$category ?: 'General',$total,$splitType,$occurredOn,$creator]);
    $expenseId = intval($pdo->lastInsertId());

    $payStmt = $pdo->prepare('INSERT INTO expense_payments (expense_id,payer_id,amount) VALUES (?,?,?)');
    foreach($payerMap as $uid => $amount){
        $payStmt->execute([$expenseId,$uid,round($amount,2)]);
    }

    $shareStmt = $pdo->prepare('INSERT INTO expense_shares (expense_id,user_id,share_amount) VALUES (?,?,?)');
    foreach($shareMap as $uid => $amount){
        $shareStmt->execute([$expenseId,$uid,round($amount,2)]);
    }

    // Prepare transactions for each debtor/creditor pair
    $transactionMap = [];
    if($totalPaid > 0){
        $payerIds = array_keys($payerMap);
        $payerCount = count($payerIds);
        foreach($shareMap as $debtorId => $shareAmount){
            $allocated = 0.0;
            foreach($payerIds as $index => $creditorId){
                $contribution = $payerMap[$creditorId];
                if($contribution <= 0){
                    continue;
                }
                $portion = ($shareAmount * $contribution) / $totalPaid;
                if($index === $payerCount - 1){
                    $portion = round($shareAmount - $allocated, 2);
                } else {
                    $portion = round($portion, 2);
                    $allocated = round($allocated + $portion, 2);
                }
                if($debtorId === $creditorId || $portion <= 0){
                    continue;
                }
                $key = $debtorId . '|' . $creditorId;
                $transactionMap[$key] = round(($transactionMap[$key] ?? 0) + $portion, 2);
            }
        }
    }

    if($transactionMap){
        $txnStmt = $pdo->prepare('INSERT INTO transactions (payer_id,receiver_id,group_id,expense_id,amount) VALUES (?,?,?,?,?)');
        foreach($transactionMap as $key => $amount){
            [$debtor,$creditor] = array_map('intval', explode('|', $key));
            if($amount <= 0) continue;
            $txnStmt->execute([$debtor,$creditor,$groupId,$expenseId,round($amount,2)]);
        }
    }

    // Adjust wallet balances
    $walletStmt = $pdo->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?');
    $activityStmt = $pdo->prepare('INSERT INTO activity_log (user_id, action, meta) VALUES (?,?,?)');

    $allUsers = array_unique(array_merge(array_keys($payerMap), array_keys($shareMap)));
    foreach($allUsers as $uid){
        $net = round(($payerMap[$uid] ?? 0) - ($shareMap[$uid] ?? 0), 2);
        if($net !== 0.0){
            $walletStmt->execute([$net, $uid]);
        }
        $activityStmt->execute([
            $uid,
            'Expense Recorded',
            json_encode([
                'expense_id'=>$expenseId,
                'group_id'=>$groupId,
                'net_change'=>$net,
                'description'=>$description
            ])
        ]);
    }

    $pdo->commit();
    echo json_encode(['success'=>true,'message'=>'Expense added','expense_id'=>$expenseId]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>'Error adding expense']);
}
