<?php
require 'config.php';
header('Content-Type: application/json');
$tables = ['users','friends','groups','group_members','expenses','expense_payments','expense_shares','settlements','activity_log'];
$status = [];
foreach ($tables as $t) {
    try {
        $pdo->query("SELECT 1 FROM $t LIMIT 1");
        $status[$t] = 'OK';
    } catch (Exception $e) {
        $status[$t] = 'Missing';
    }
}
echo json_encode(['success'=>true,'db_status'=>$status]);
