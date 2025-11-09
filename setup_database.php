
<?php
// Robust Splitwise Plus DB setup from schema.sql
$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_PORT = 3307;
$SCHEMA_FILE = __DIR__ . '/database/schema.sql';

header('Content-Type: text/plain');


try {
    $pdo = new PDO("mysql:host=$DB_HOST;port=$DB_PORT", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => true
    ]);
} catch(Exception $e) {
    exit("DB connection failed: " . $e->getMessage() . "\n");
}

if (!file_exists($SCHEMA_FILE)) {
    exit("Schema file not found: $SCHEMA_FILE\n");
}

$schema = file_get_contents($SCHEMA_FILE);
if (!$schema) {
    exit("Could not read schema file.\n");
}

// Run CREATE DATABASE and USE first
try {
    $pdo->exec('CREATE DATABASE IF NOT EXISTS splitwise_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
} catch(Exception $e) {
    exit("Error creating database: " . $e->getMessage() . "\n");
}

// Reconnect to splitwise_db
try {
    $pdo = new PDO("mysql:host=$DB_HOST;port=$DB_PORT;dbname=splitwise_db", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => true
    ]);
} catch(Exception $e) {
    exit("DB connection to splitwise_db failed: " . $e->getMessage() . "\n");
}

// Remove CREATE DATABASE and USE statements from schema
$schema = preg_replace('/CREATE DATABASE[^;]*;|USE splitwise_db;?/i', '', $schema);

// Split schema into statements and run one by one for better error reporting
$stmts = array_filter(array_map('trim', explode(';', $schema)));
foreach ($stmts as $sql) {
    if ($sql === '' || strpos($sql, '--') === 0) continue;
    try {
        $pdo->exec($sql);
    } catch(Exception $e) {
        echo "Error running SQL: $sql\n";
        echo "Error: " . $e->getMessage() . "\n";
        exit("Setup failed.\n");
    }
}

// ensure critical columns exist for incremental upgrades
function columnExists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->execute([$table, $column]);
    return $stmt->fetchColumn() > 0;
}

function indexExists(PDO $pdo, string $table, string $index): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
    $stmt->execute([$table, $index]);
    return $stmt->fetchColumn() > 0;
}

function constraintExists(PDO $pdo, string $table, string $constraint): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?');
    $stmt->execute([$table, $constraint]);
    return $stmt->fetchColumn() > 0;
}

function foreignKeyOnColumnExists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL');
    $stmt->execute([$table, $column]);
    return $stmt->fetchColumn() > 0;
}

function dropForeignKeysForColumn(PDO $pdo, string $table, string $column): void {
    $stmt = $pdo->prepare('SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL');
    $stmt->execute([$table, $column]);
    $constraints = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($constraints as $name) {
        $pdo->exec("ALTER TABLE `$table` DROP FOREIGN KEY `$name`");
    }
}

function tableRowCount(PDO $pdo, string $table): int {
    $stmt = $pdo->query("SELECT COUNT(*) FROM `$table`");
    return intval($stmt->fetchColumn());
}

function recordExists(PDO $pdo, string $table, string $column, $value): bool {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE `$column` = ?");
    $stmt->execute([$value]);
    return $stmt->fetchColumn() > 0;
}

try {
    if(!columnExists($pdo, 'users', 'avatar')){
        $pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) AFTER password");
    }
    if(!columnExists($pdo, 'users', 'bio')){
        $pdo->exec("ALTER TABLE users ADD COLUMN bio VARCHAR(255) AFTER avatar");
    }
    if(!columnExists($pdo, 'users', 'currency')){
        $pdo->exec("ALTER TABLE users ADD COLUMN currency CHAR(3) DEFAULT 'INR' AFTER bio");
    }
    if(columnExists($pdo, 'users', 'wallet') && !columnExists($pdo, 'users', 'wallet_balance')){
        $pdo->exec("ALTER TABLE users CHANGE wallet wallet_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00");
    }
    if(!columnExists($pdo, 'users', 'wallet_balance')){
        $pdo->exec("ALTER TABLE users ADD COLUMN wallet_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER currency");
    }
    if(!columnExists($pdo, 'friends', 'requested_by')){
        $pdo->exec("ALTER TABLE friends ADD COLUMN requested_by INT NOT NULL DEFAULT 0 AFTER status");
        $pdo->exec("UPDATE friends SET requested_by = user_id WHERE requested_by = 0");
    }
    $pdo->exec("ALTER TABLE friends ENGINE=InnoDB");
    // remove orphan rows before enforcing constraints
    $pdo->exec("DELETE FROM friends WHERE user_id NOT IN (SELECT id FROM users)");
    $pdo->exec("DELETE FROM friends WHERE friend_id NOT IN (SELECT id FROM users)");
    $pdo->exec("DELETE FROM friends WHERE requested_by NOT IN (SELECT id FROM users)");
    // collapse duplicate friendships
    $pdo->exec("DELETE f1 FROM friends f1 JOIN friends f2 ON f1.user_id = f2.user_id AND f1.friend_id = f2.friend_id AND f1.id > f2.id");
    dropForeignKeysForColumn($pdo, 'friends', 'user_id');
    dropForeignKeysForColumn($pdo, 'friends', 'friend_id');
    dropForeignKeysForColumn($pdo, 'friends', 'requested_by');
    $pdo->exec("ALTER TABLE friends ADD CONSTRAINT fk_friends_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE");
    $pdo->exec("ALTER TABLE friends ADD CONSTRAINT fk_friends_friend FOREIGN KEY (friend_id) REFERENCES users(id) ON DELETE CASCADE");
    $pdo->exec("ALTER TABLE friends ADD CONSTRAINT fk_friends_requested_by FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE CASCADE");
    // drop default to match schema definition
    if(columnExists($pdo, 'friends', 'requested_by')){
        $pdo->exec("ALTER TABLE friends MODIFY requested_by INT NOT NULL");
    }

    if(!indexExists($pdo, 'friends', 'unique_friendship')){
        $pdo->exec("CREATE UNIQUE INDEX unique_friendship ON friends (user_id, friend_id)");
    }
    if(!columnExists($pdo, 'groups', 'description')){
        $pdo->exec("ALTER TABLE groups ADD COLUMN description TEXT AFTER name");
    }
    if(!columnExists($pdo, 'groups', 'trip_date')){
        $pdo->exec("ALTER TABLE groups ADD COLUMN trip_date DATE AFTER description");
    }
    if(!columnExists($pdo, 'expenses', 'category')){
        $pdo->exec("ALTER TABLE expenses ADD COLUMN category VARCHAR(50) DEFAULT 'General' AFTER description");
    }
    if(!columnExists($pdo, 'expenses', 'split_type')){
        $pdo->exec("ALTER TABLE expenses ADD COLUMN split_type ENUM('equal','percentage','exact') DEFAULT 'equal' AFTER total_amount");
    }
    if(!columnExists($pdo, 'expenses', 'occurred_on')){
        $pdo->exec("ALTER TABLE expenses ADD COLUMN occurred_on DATE DEFAULT NULL AFTER split_type");
        $pdo->exec("UPDATE expenses SET occurred_on = DATE(created_at) WHERE occurred_on IS NULL");
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        payer_id INT NOT NULL,
        receiver_id INT NOT NULL,
        group_id INT DEFAULT NULL,
        expense_id INT DEFAULT NULL,
        amount DECIMAL(12,2) NOT NULL,
        status ENUM('pending','settled') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_transactions_payer FOREIGN KEY (payer_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_transactions_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_transactions_group FOREIGN KEY (group_id) REFERENCES groups(id) ON DELETE CASCADE,
        CONSTRAINT fk_transactions_expense FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    if(tableRowCount($pdo, 'users') === 0){
        $password = password_hash('password123', PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (name,email,password,currency,wallet_balance,avatar,bio) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute(['Alice Johnson','alice@example.com',$password,'INR',0.00,null,'Travel enthusiast']);
    $stmt->execute(['Bob Singh','bob@example.com',$password,'INR',0.00,null,'Foodie and photographer']);
    $stmt->execute(['Carol Dsouza','carol@example.com',$password,'USD',0.00,null,'Always ready for adventures']);
    }

    // ensure demo friendships are in place
    $pdo->exec("INSERT IGNORE INTO friends (user_id, friend_id, status, requested_by) 
                SELECT u1.id, u2.id, 'accepted', u1.id FROM users u1 CROSS JOIN users u2 WHERE u1.id != u2.id");

    if(tableRowCount($pdo, 'groups') === 0){
        $creatorId = intval($pdo->query("SELECT id FROM users ORDER BY id ASC LIMIT 1")->fetchColumn());
        $stmt = $pdo->prepare('INSERT INTO groups (name, description, trip_date, cover_image, created_by) VALUES (?,?,?,?,?)');
        $stmt->execute(['Goa Getaway','Beach trip with friends','2024-12-10',null,$creatorId]);
        $groupId = intval($pdo->lastInsertId());

        $members = $pdo->query('SELECT id FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $memberStmt = $pdo->prepare('INSERT IGNORE INTO group_members (group_id, user_id) VALUES (?,?)');
        foreach($members as $memberId){
            $memberStmt->execute([$groupId, intval($memberId)]);
        }

        $expenseStmt = $pdo->prepare('INSERT INTO expenses (group_id, description, category, total_amount, split_type, occurred_on, created_by) VALUES (?,?,?,?,?,?,?)');
        $expenseStmt->execute([$groupId,'Villa stay booking','Stay',15000.00,'equal','2024-12-05',$creatorId]);
        $expenseId = intval($pdo->lastInsertId());

        $payments = $pdo->prepare('INSERT INTO expense_payments (expense_id,payer_id,amount) VALUES (?,?,?)');
        $payments->execute([$expenseId,$creatorId,9000.00]);
        $secondPayer = intval($pdo->query('SELECT id FROM users ORDER BY id DESC LIMIT 1')->fetchColumn());
        if($secondPayer && $secondPayer !== $creatorId){
            $payments->execute([$expenseId,$secondPayer,6000.00]);
        }

        $shareStmt = $pdo->prepare('INSERT INTO expense_shares (expense_id,user_id,share_amount) VALUES (?,?,?)');
        $members = $pdo->query('SELECT id FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $shareAmount = round(15000.00 / max(count($members),1), 2);
        foreach($members as $memberId){
            $shareStmt->execute([$expenseId, intval($memberId), $shareAmount]);
        }

        // seed matching transactions for demo expense
        $payerTotals = [];
        $payRows = $pdo->prepare('SELECT payer_id, amount FROM expense_payments WHERE expense_id=?');
        $payRows->execute([$expenseId]);
        foreach($payRows->fetchAll() as $row){
            $payerTotals[intval($row['payer_id'])] = round(floatval($row['amount']), 2);
        }
        $totalPaid = array_sum($payerTotals);
        $shares = $pdo->prepare('SELECT user_id, share_amount FROM expense_shares WHERE expense_id=?');
        $shares->execute([$expenseId]);
        $shareRows = $shares->fetchAll();
        $txnInsert = $pdo->prepare('INSERT INTO transactions (payer_id, receiver_id, group_id, expense_id, amount) VALUES (?,?,?,?,?)');
        foreach($shareRows as $shareRow){
            $debtor = intval($shareRow['user_id']);
            $shareValue = round(floatval($shareRow['share_amount']),2);
            if($shareValue <= 0 || $totalPaid <= 0) continue;
            $remaining = $shareValue;
            $payers = array_keys($payerTotals);
            $count = count($payers);
            foreach($payers as $idx => $payerId){
                $contribution = $payerTotals[$payerId];
                if($contribution <= 0){ continue; }
                $portion = ($shareValue * ($contribution / $totalPaid));
                $portion = $idx === $count - 1 ? $remaining : round($portion, 2);
                $remaining = round($remaining - $portion, 2);
                if($debtor === $payerId || $portion <= 0) continue;
                $txnInsert->execute([$debtor,$payerId,$groupId,$expenseId,round($portion,2)]);
            }
        }

        $walletSeedStmt = $pdo->prepare('UPDATE users SET wallet_balance = ? WHERE id = ?');
        foreach($members as $memberId){
            $memberId = intval($memberId);
            $paidByUser = round($payerTotals[$memberId] ?? 0, 2);
            $shareForUser = 0.0;
            foreach($shareRows as $shareRow){
                if(intval($shareRow['user_id']) === $memberId){
                    $shareForUser = round(floatval($shareRow['share_amount']), 2);
                    break;
                }
            }
            $walletSeedStmt->execute([round($paidByUser - $shareForUser, 2), $memberId]);
        }
    }
} catch(Exception $e) {
    echo "Warning: schema migration step failed: " . $e->getMessage() . "\n";
}

echo "Database setup complete!\n";

