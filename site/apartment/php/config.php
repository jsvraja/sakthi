<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'sakthivelraja_apartment');
define('DB_PASS', 'aNnuyx2Vzqmn5hp7Luh8');
define('DB_NAME', 'sakthivelraja_apartment');
define('APP_NAME', 'ApartHub');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('DOC_UPLOAD_PATH', __DIR__ . '/../uploads/documents/');
define('SYSTEM_START_MONTH', 1);
define('SYSTEM_START_YEAR', 2026);
if (session_status() === PHP_SESSION_NONE) session_start();

function getDB() {
    static $pdo = null;
    if (!$pdo) {
        try {
            $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        } catch (PDOException $e) {
            die(json_encode(['error'=>'DB failed: '.$e->getMessage()]));
        }
    }
    return $pdo;
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) { header('Location: ../index.php'); exit; }
}
function requireRole($roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], (array)$roles)) jsonResponse(['error'=>'Unauthorized'], 403);
}
function isSuperAdmin() { return isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin'; }
function isOwner() { return isset($_SESSION['role']) && in_array($_SESSION['role'], ['owner','owner_tenant']); }

function jsonResponse($data, $code=200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function notify($db, $userId, $title, $message, $type='system') {
    $db->prepare("INSERT INTO notifications (user_id,title,message,type) VALUES (?,?,?,?)")
       ->execute([$userId,$title,$message,$type]);
}

function notifyAll($db, $title, $message, $type='announcement') {
    $users = $db->query("SELECT id FROM users WHERE is_active=1 AND role!='super_admin'")->fetchAll();
    foreach($users as $u) notify($db, $u['id'], $title, $message, $type);
}

function getMaintenanceRate($db, $month, $year) {
    $stmt = $db->prepare("
        SELECT rate FROM maintenance_rates
        WHERE (effective_from_year < ? OR (effective_from_year = ? AND effective_from_month <= ?))
        ORDER BY effective_from_year DESC, effective_from_month DESC
        LIMIT 1
    ");
    $stmt->execute([$year, $year, $month]);
    $row = $stmt->fetch();
    return $row ? floatval($row['rate']) : 700.00;
}

/**
 * Auto-generate/recalculate maintenance for all active non-admin users.
 *
 * POOL-BASED PAYMENT MODEL:
 * - All payments a user makes go into a pool (payment_log table)
 * - Pool is distributed oldest-month-first
 * - Each month: due = rate for that month (no complex carry column)
 * - paid_amount per row = how much pool was applied to that month
 * - balance = due - applied (0 if fully covered)
 * - Remaining pool covers future months automatically
 *
 * This means if user pays ₹2300 in one shot:
 *   Jan ₹300 → PAID, Feb ₹300 → PAID, ..., May ₹700 → PAID, Jun onwards PENDING
 */
function autoGenerateMaintenance($db) {
    $sysStartM = SYSTEM_START_MONTH;
    $sysStartY = SYSTEM_START_YEAR;
    $curMonth  = (int)date('n');
    $curYear   = (int)date('Y');

    // Ensure payment_log table exists (created if missing)
    $db->exec("CREATE TABLE IF NOT EXISTS payment_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_ref VARCHAR(100) NULL,
        payment_date DATE NOT NULL,
        recorded_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_uid (user_id)
    )");

    $users = $db->query(
        "SELECT id, apartment_id, joined_date FROM users
         WHERE is_active=1 AND role!='super_admin' AND apartment_id IS NOT NULL"
    )->fetchAll();

    $stmtSelect  = $db->prepare("SELECT * FROM maintenance WHERE user_id=? AND month=? AND year=?");
    $stmtInsert  = $db->prepare(
        "INSERT INTO maintenance
         (apartment_id,user_id,month,year,base_amount,carried_forward,total_due,paid_amount,balance,status,auto_generated)
         VALUES (?,?,?,?,?,0,?,?,?,'pending',1)"
    );
    $stmtUpdate  = $db->prepare(
        "UPDATE maintenance
         SET apartment_id=?, base_amount=?, carried_forward=0, total_due=?,
             paid_amount=?, balance=?, status=?, paid_date=?
         WHERE id=?"
    );
    $stmtPool    = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM payment_log WHERE user_id=?");
    $stmtLastPay = $db->prepare("SELECT MAX(payment_date) FROM payment_log WHERE user_id=?");

    foreach ($users as $user) {
        $uid = $user['id'];
        $aid = $user['apartment_id'];

        // MIGRATION: If payment_log is empty for this user but maintenance rows have
        // paid_amount > 0 (from old direct-payment logic), seed payment_log once.
        $stmtPool->execute([$uid]);
        $poolCheck = floatval($stmtPool->fetchColumn());

        if ($poolCheck <= 0) {
            // Check if any maintenance row has paid_amount > 0
            $oldPaid = $db->prepare(
                "SELECT COALESCE(SUM(paid_amount),0) FROM maintenance WHERE user_id=? AND paid_amount > 0"
            );
            $oldPaid->execute([$uid]);
            $oldTotal = floatval($oldPaid->fetchColumn());

            if ($oldTotal > 0) {
                // Get the most recent paid_date from old records
                $oldDate = $db->prepare(
                    "SELECT COALESCE(MAX(paid_date), CURDATE()) FROM maintenance WHERE user_id=? AND paid_amount > 0"
                );
                $oldDate->execute([$uid]);
                $seedDate = $oldDate->fetchColumn();

                // Seed into payment_log
                $db->prepare(
                    "INSERT INTO payment_log (user_id, amount, payment_ref, payment_date, recorded_by)
                     VALUES (?, ?, 'migrated_from_old_data', ?, 1)"
                )->execute([$uid, $oldTotal, $seedDate]);
            }
        }

        // Now get total pool
        $stmtPool->execute([$uid]);
        $pool = floatval($stmtPool->fetchColumn());

        $stmtLastPay->execute([$uid]);
        $lastPayDate = $stmtLastPay->fetchColumn() ?: null;

        // Determine start month
        if (!empty($user['joined_date'])) {
            $jd = new DateTime($user['joined_date']);
            $userStartM = (int)$jd->format('n');
            $userStartY = (int)$jd->format('Y');
        } else {
            $userStartM = $sysStartM;
            $userStartY = $sysStartY;
        }
        if ($userStartY < $sysStartY || ($userStartY == $sysStartY && $userStartM < $sysStartM)) {
            $userStartM = $sysStartM; $userStartY = $sysStartY;
        }

        $m = $userStartM; $y = $userStartY;
        $remaining = $pool; // distribute from oldest month

        while ($y < $curYear || ($y == $curYear && $m <= $curMonth)) {
            $rate = getMaintenanceRate($db, $m, $y);

            // Apply remaining pool to this month
            $applied   = min($remaining, $rate);
            $balance   = $rate - $applied;
            $remaining -= $applied;
            $status    = $balance <= 0 ? 'paid' : ($applied > 0 ? 'partial' : 'pending');
            $paidDate  = ($applied > 0) ? $lastPayDate : null;

            $stmtSelect->execute([$uid, $m, $y]);
            $existing = $stmtSelect->fetch();

            if (!$existing) {
                // Insert new row
                $stmtInsert->execute([$aid, $uid, $m, $y, $rate, $rate, $applied, $balance]);
            } else {
                $changed =
                    abs(floatval($existing['base_amount']) - $rate)    > 0.001 ||
                    abs(floatval($existing['paid_amount']) - $applied) > 0.001 ||
                    abs(floatval($existing['balance'])     - $balance) > 0.001 ||
                    intval($existing['apartment_id'])      !== intval($aid);

                if ($changed) {
                    $stmtUpdate->execute([
                        $aid, $rate, $rate,
                        $applied, $balance, $status, $paidDate,
                        $existing['id']
                    ]);
                }
            }

            $m++; if ($m > 12) { $m = 1; $y++; }
        }
    }
}
?>

