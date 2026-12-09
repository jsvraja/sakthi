<?php
require_once 'config.php';
header('Content-Type: application/json');
$db = getDB();
$action = $_REQUEST['action'] ?? '';

switch($action) {

// ===================== AUTH =====================
case 'login':
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $stmt  = $db->prepare("SELECT * FROM users WHERE email=? AND is_active=1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($pass, $user['password'])) {
        $_SESSION['user_id']      = $user['id'];
        $_SESSION['name']         = $user['name'];
        $_SESSION['role']         = $user['role'];
        $_SESSION['apartment_id'] = $user['apartment_id'];
        // Auto-generate maintenance on login (super admin)
        if ($user['role'] === 'super_admin') autoGenerateMaintenance($db);
        jsonResponse(['success'=>true]);
    }
    jsonResponse(['success'=>false,'message'=>'Invalid email or password'],401);
    break;

case 'logout':
    session_destroy();
    jsonResponse(['success'=>true]);
    break;

case 'get_session':
    requireLogin();
    $stmt = $db->prepare("SELECT u.*, a.flat_number FROM users u LEFT JOIN apartments a ON u.apartment_id=a.id WHERE u.id=?");
    $stmt->execute([$_SESSION['user_id']]);
    $u = $stmt->fetch(); unset($u['password']);
    jsonResponse($u);
    break;

// ===================== DASHBOARD =====================
case 'get_dashboard':
    requireLogin();
    $month = (int)date('n'); $year = (int)date('Y');
    $out = ['month'=>$month,'year'=>$year];

    if (isSuperAdmin()) {
        $out['total_users']   = $db->query("SELECT COUNT(*) FROM users WHERE role!='super_admin' AND is_active=1")->fetchColumn();
        $out['total_apts']    = $db->query("SELECT COUNT(*) FROM apartments")->fetchColumn();
        $out['total_pending'] = $db->query("SELECT COALESCE(SUM(balance),0) FROM maintenance WHERE status!='paid'")->fetchColumn();
        $out['month_expense'] = $db->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE month=$month AND year=$year")->fetchColumn();
        $out['open_issues']   = $db->query("SELECT COUNT(*) FROM issues WHERE status IN ('open','in_progress')")->fetchColumn();
        $out['pending_req']   = $db->query("SELECT COUNT(*) FROM expense_view_requests WHERE status='pending'")->fetchColumn();
        // This month collection
        $out['month_collected'] = $db->query("SELECT COALESCE(SUM(paid_amount),0) FROM maintenance WHERE month=$month AND year=$year")->fetchColumn();
        $out['month_due']       = $db->query("SELECT COALESCE(SUM(total_due),0) FROM maintenance WHERE month=$month AND year=$year")->fetchColumn();
        // Per apartment summary
        $apt_stmt = $db->query("
            SELECT a.flat_number, 
                   COUNT(DISTINCT m.user_id) as users,
                   COALESCE(SUM(m.balance),0) as pending
            FROM apartments a
            LEFT JOIN maintenance m ON a.id=m.apartment_id AND m.month=$month AND m.year=$year
            GROUP BY a.id ORDER BY a.flat_number
        ");
        $out['apt_summary'] = $apt_stmt->fetchAll();
    } else {
        $uid = $_SESSION['user_id'];
        $stmt = $db->prepare("SELECT COALESCE(SUM(balance),0) as total_pending, COALESCE(SUM(paid_amount),0) as total_paid FROM maintenance WHERE user_id=?");
        $stmt->execute([$uid]);
        $row = $stmt->fetch();
        $out['my_pending']    = $row['total_pending'];
        $out['my_paid']       = $row['total_paid'];
        $stmt2 = $db->prepare("SELECT COALESCE(SUM(balance),0) FROM maintenance WHERE user_id=? AND status!='paid' AND year=? AND month<=?");
        $stmt2->execute([$uid,$year,$month]);
        $out['current_balance'] = $stmt2->fetchColumn();
        $stmt3 = $db->prepare("SELECT COUNT(*) FROM issues WHERE raised_by=? AND status IN ('open','in_progress')");
        $stmt3->execute([$uid]);
        $out['open_issues'] = $stmt3->fetchColumn();
        // Permission flags
        $permStmt = $db->prepare("SELECT permission_type, is_active FROM expense_permissions WHERE user_id=?");
        $permStmt->execute([$uid]);
        $perms = $permStmt->fetchAll();
        $out['perms'] = array_column($perms, 'is_active', 'permission_type');
    }
    // Common - latest announcement
    $ann = $db->query("SELECT * FROM announcements WHERE is_active=1 ORDER BY created_at DESC LIMIT 1")->fetch();
    $out['latest_announcement'] = $ann ?: null;
    jsonResponse($out);
    break;

// ===================== USERS =====================
case 'get_users':
    requireLogin();
    if (isSuperAdmin()) {
        $stmt = $db->query("SELECT u.*, a.flat_number FROM users u LEFT JOIN apartments a ON u.apartment_id=a.id WHERE u.role!='super_admin' ORDER BY a.flat_number, u.name");
    } else {
        $aid = $_SESSION['apartment_id'];
        $stmt = $db->prepare("SELECT u.*, a.flat_number FROM users u LEFT JOIN apartments a ON u.apartment_id=a.id WHERE u.apartment_id=? AND u.is_active=1 ORDER BY u.name");
        $stmt->execute([$aid]);
    }
    $users = $stmt->fetchAll();
    foreach($users as &$u) unset($u['password']);
    jsonResponse($users);
    break;

case 'get_user':
    requireRole('super_admin');
    $id = intval($_GET['id']);
    $stmt = $db->prepare("SELECT u.*, a.flat_number FROM users u LEFT JOIN apartments a ON u.apartment_id=a.id WHERE u.id=?");
    $stmt->execute([$id]);
    $u = $stmt->fetch(); unset($u['password']);
    jsonResponse($u);
    break;

case 'add_user':
    requireRole('super_admin');
    $apt    = $_POST['apartment_id'] ?: null;
    $email  = trim(strtolower($_POST['email'] ?? ''));
    $role   = $_POST['role'] ?? 'tenant';
    $name   = trim($_POST['name'] ?? '');
    $phone  = trim($_POST['phone'] ?? '');
    $work   = trim($_POST['work'] ?? '');
    $native = trim($_POST['native_place'] ?? '');
    $joined = $_POST['joined_date'] ?: null;

    // Check apartment max users
    if ($apt) {
        $cnt = $db->prepare("SELECT COUNT(*) FROM users WHERE apartment_id=? AND is_active=1");
        $cnt->execute([$apt]);
        if ($cnt->fetchColumn() >= 5)
            jsonResponse(['success'=>false,'message'=>'Max 5 users per apartment reached']);
    }

    // For tenants: email must be globally unique (can't be in any flat)
    if ($role === 'tenant') {
        $dup = $db->prepare("SELECT id FROM users WHERE email=? AND is_active=1 AND role='tenant'");
        $dup->execute([$email]);
        if ($dup->fetch())
            jsonResponse(['success'=>false,'message'=>'A tenant with this email already exists']);
    }

    // For owner/owner_tenant: same person can own multiple flats.
    // Check if this email+apartment combo already exists (can't add same owner to same flat twice)
    if ($apt && in_array($role, ['owner','owner_tenant'])) {
        $dup = $db->prepare("SELECT id FROM users WHERE email=? AND apartment_id=? AND is_active=1");
        $dup->execute([$email, $apt]);
        if ($dup->fetch())
            jsonResponse(['success'=>false,'message'=>'This owner is already assigned to this apartment']);

        // Re-use password from existing owner record if any
        $existPw = $db->prepare("SELECT password FROM users WHERE email=? AND is_active=1 LIMIT 1");
        $existPw->execute([$email]);
        $pw = $existPw->fetchColumn();
        $pass = $pw ?: password_hash($_POST['password'] ?: 'password123', PASSWORD_DEFAULT);
    } else {
        $pass = password_hash($_POST['password'] ?: 'password123', PASSWORD_DEFAULT);
    }

    try {
        $db->prepare("INSERT INTO users (name,email,phone,password,role,apartment_id,work,native_place,joined_date)
                      VALUES (?,?,?,?,?,?,?,?,?)")
           ->execute([$name,$email,$phone,$pass,$role,$apt,$work,$native,$joined]);
        $newId = $db->lastInsertId();
        autoGenerateMaintenance($db);
        jsonResponse(['success'=>true,'id'=>$newId]);
    } catch(Exception $e) {
        // Catch composite unique violation (same email+apt)
        jsonResponse(['success'=>false,'message'=>'This user is already assigned to this apartment']);
    }
    break;

case 'update_user':
    requireRole('super_admin');
    $id  = intval($_POST['id']);
    $apt = $_POST['apartment_id'] ?: null;
    $fields = "name=?,phone=?,role=?,apartment_id=?,work=?,native_place=?,joined_date=?,is_active=?";
    $vals = [$_POST['name'],$_POST['phone'],$_POST['role'],$apt,$_POST['work'],$_POST['native_place'],$_POST['joined_date']?:null,$_POST['is_active']??1,$id];
    if (!empty($_POST['password'])) {
        $fields .= ",password=?";
        array_splice($vals, -1, 0, [password_hash($_POST['password'], PASSWORD_DEFAULT)]);
    }
    $db->prepare("UPDATE users SET $fields WHERE id=?")->execute($vals);
    // Recalculate in case joined_date or apartment changed
    autoGenerateMaintenance($db);
    jsonResponse(['success'=>true]);
    break;

case 'deactivate_user':
    requireRole('super_admin');
    $id = intval($_POST['user_id']);
    $stmt = $db->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$id]); $user = $stmt->fetch();
    if ($user) {
        // Outstanding balance
        $balStmt = $db->prepare("SELECT COALESCE(SUM(balance),0) FROM maintenance WHERE user_id=? AND status!='paid'");
        $balStmt->execute([$id]); $bal = $balStmt->fetchColumn();
        $db->prepare("INSERT INTO tenant_history (user_id,apartment_id,name,email,phone,work,native_place,role,move_out_date,reason_for_leaving,outstanding_balance) VALUES (?,?,?,?,?,?,?,?,NOW(),?,?)")
           ->execute([$user['id'],$user['apartment_id'],$user['name'],$user['email'],$user['phone'],$user['work'],$user['native_place'],$user['role'],$_POST['reason']??'',$bal]);
        $db->prepare("UPDATE users SET is_active=0, apartment_id=NULL WHERE id=?")->execute([$id]);
    }
    jsonResponse(['success'=>true]);
    break;

case 'get_tenant_history':
    requireRole('super_admin');
    jsonResponse($db->query("SELECT * FROM tenant_history ORDER BY move_out_date DESC")->fetchAll());
    break;

// ===================== MAINTENANCE =====================
case 'get_maintenance':
    requireLogin();
    $month = intval($_GET['month'] ?? date('n'));
    $year  = intval($_GET['year'] ?? date('Y'));

    if (isSuperAdmin()) {
        $stmt = $db->prepare("
            SELECT m.*, u.name, u.phone, u.email, a.flat_number
            FROM maintenance m
            JOIN users u ON m.user_id=u.id
            JOIN apartments a ON m.apartment_id=a.id
            WHERE m.month=? AND m.year=?
            ORDER BY a.flat_number, u.name
        ");
        $stmt->execute([$month,$year]);
    } else {
        $uid = $_SESSION['user_id'];
        // Check all-pending permission
        $permCheck = $db->prepare("SELECT is_active FROM expense_permissions WHERE user_id=? AND permission_type='view_all_pending'");
        $permCheck->execute([$uid]); $perm = $permCheck->fetch();
        if ($perm && $perm['is_active'] && isOwner()) {
            $stmt = $db->prepare("SELECT m.*, u.name, a.flat_number FROM maintenance m JOIN users u ON m.user_id=u.id JOIN apartments a ON m.apartment_id=a.id WHERE m.apartment_id=? AND m.month=? AND m.year=?");
            $stmt->execute([$_SESSION['apartment_id'],$month,$year]);
        } else {
            $stmt = $db->prepare("SELECT m.*, u.name, a.flat_number FROM maintenance m JOIN users u ON m.user_id=u.id JOIN apartments a ON m.apartment_id=a.id WHERE m.user_id=? ORDER BY m.year DESC, m.month DESC");
            $stmt->execute([$uid]);
        }
    }
    jsonResponse($stmt->fetchAll());
    break;

case 'get_maintenance_history':
    requireLogin();
    $uid = isSuperAdmin() ? intval($_GET['user_id']) : $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT m.*, a.flat_number FROM maintenance m JOIN apartments a ON m.apartment_id=a.id WHERE m.user_id=? ORDER BY m.year DESC, m.month DESC");
    $stmt->execute([$uid]);
    jsonResponse($stmt->fetchAll());
    break;

case 'record_payment':
    requireRole('super_admin');
    $id      = intval($_POST['id']);
    $amount  = floatval($_POST['amount']);
    $ref     = trim($_POST['payment_ref'] ?? '');
    $stmt    = $db->prepare("SELECT * FROM maintenance WHERE id=?");
    $stmt->execute([$id]); $m = $stmt->fetch();
    if ($m) {
        $newPaid    = $m['paid_amount'] + $amount;
        $newBalance = max(0, $m['total_due'] - $newPaid);
        $status     = $newBalance <= 0 ? 'paid' : ($newPaid > 0 ? 'partial' : 'pending');
        $db->prepare("UPDATE maintenance SET paid_amount=?,balance=?,status=?,paid_date=NOW(),payment_ref=? WHERE id=?")
           ->execute([$newPaid,$newBalance,$status,$ref,$id]);
        notify($db, $m['user_id'], 'Payment Received', "Your payment of ₹".number_format($amount,0)." has been recorded.", 'maintenance');
        // Recalculate subsequent months (carried forward may change)
        autoGenerateMaintenance($db);
    }
    jsonResponse(['success'=>true]);
    break;

// ===================== MAINTENANCE RATE =====================
case 'get_rates':
    requireRole('super_admin');
    $rates = $db->query("SELECT r.*, u.name as set_by_name FROM maintenance_rates r JOIN users u ON r.set_by=u.id ORDER BY r.effective_from_year DESC, r.effective_from_month DESC")->fetchAll();
    jsonResponse($rates);
    break;

case 'set_rate':
    requireRole('super_admin');
    $rate  = floatval($_POST['rate']);
    $month = intval($_POST['month']);
    $year  = intval($_POST['year']);
    $notes = trim($_POST['notes'] ?? '');
    $db->prepare("INSERT INTO maintenance_rates (rate, effective_from_month, effective_from_year, notes, set_by) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE rate=VALUES(rate), notes=VALUES(notes), set_by=VALUES(set_by)")
       ->execute([$rate,$month,$year,$notes,$_SESSION['user_id']]);
    // Recalculate all maintenance records with new rate
    autoGenerateMaintenance($db);
    jsonResponse(['success'=>true]);
    break;

case 'get_current_rate':
    requireLogin();
    $m = intval($_GET['month'] ?? date('n'));
    $y = intval($_GET['year'] ?? date('Y'));
    jsonResponse(['rate'=>getMaintenanceRate($db,$m,$y)]);
    break;

// ===================== EXPENSES =====================
case 'get_expenses':
    requireLogin();
    $month = intval($_GET['month'] ?? date('n'));
    $year  = intval($_GET['year'] ?? date('Y'));
    if (!isSuperAdmin()) {
        $permCheck = $db->prepare("SELECT is_active FROM expense_permissions WHERE user_id=? AND permission_type='view_expenses'");
        $permCheck->execute([$_SESSION['user_id']]); $perm = $permCheck->fetch();
        if (!$perm || !$perm['is_active']) jsonResponse(['error'=>'no_permission']);
    }
    $stmt = $db->prepare("SELECT e.*, u.name as by_name FROM expenses e JOIN users u ON e.added_by=u.id WHERE e.month=? AND e.year=? ORDER BY e.expense_date DESC");
    $stmt->execute([$month,$year]);
    $exps = $stmt->fetchAll();
    $totals = []; $grand = 0;
    foreach($exps as $e) { $totals[$e['category']] = ($totals[$e['category']] ?? 0) + $e['amount']; $grand += $e['amount']; }
    jsonResponse(['expenses'=>$exps,'totals'=>$totals,'grand_total'=>$grand]);
    break;

case 'add_expense':
    requireRole('super_admin');
    $docPath = null;
    if (!empty($_FILES['document']['name'])) {
        $ext   = pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION);
        $fname = uniqid().'.'.$ext;
        if (move_uploaded_file($_FILES['document']['tmp_name'], DOC_UPLOAD_PATH.$fname))
            $docPath = 'uploads/documents/'.$fname;
    }
    $db->prepare("INSERT INTO expenses (title,category,amount,expense_date,description,document_path,added_by,month,year) VALUES (?,?,?,?,?,?,?,?,?)")
       ->execute([$_POST['title'],$_POST['category'],$_POST['amount'],$_POST['expense_date'],$_POST['description'],$docPath,$_SESSION['user_id'],$_POST['month'],$_POST['year']]);
    jsonResponse(['success'=>true]);
    break;

case 'delete_expense':
    requireRole('super_admin');
    $db->prepare("DELETE FROM expenses WHERE id=?")->execute([intval($_POST['id'])]);
    jsonResponse(['success'=>true]);
    break;

// ===================== EXPENSE PERMISSION =====================
case 'request_expense_view':
    requireLogin();
    $uid = $_SESSION['user_id']; $m = (int)date('n'); $y = (int)date('Y');
    $stmt = $db->prepare("SELECT * FROM expense_view_requests WHERE requested_by=? AND month=? AND year=?");
    $stmt->execute([$uid,$m,$y]); $existing = $stmt->fetch();
    if (!$existing) {
        $db->prepare("INSERT INTO expense_view_requests (requested_by,request_count,status,auto_approved,month,year) VALUES (?,1,'approved',1,?,?)")->execute([$uid,$m,$y]);
        $db->prepare("INSERT INTO expense_permissions (user_id,granted_by,permission_type,is_active) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE is_active=1,granted_by=?")->execute([$uid,$uid,'view_expenses',$uid]);
        jsonResponse(['success'=>true,'auto'=>true]);
    } elseif ($existing['request_count'] < 2) {
        $db->prepare("UPDATE expense_view_requests SET request_count=2,status='approved',auto_approved=1 WHERE id=?")->execute([$existing['id']]);
        $db->prepare("INSERT INTO expense_permissions (user_id,granted_by,permission_type,is_active) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE is_active=1,granted_by=?")->execute([$uid,$uid,'view_expenses',$uid]);
        jsonResponse(['success'=>true,'auto'=>true]);
    } elseif ($existing['request_count'] == 2) {
        $db->prepare("UPDATE expense_view_requests SET request_count=3,status='pending' WHERE id=?")->execute([$existing['id']]);
        $adm = $db->query("SELECT id FROM users WHERE role='super_admin' LIMIT 1")->fetchColumn();
        notify($db,$adm,'Expense View Request',$_SESSION['name'].' is requesting expense access (3rd time)','permission');
        jsonResponse(['success'=>true,'auto'=>false,'message'=>'Request sent to admin']);
    } else {
        jsonResponse(['success'=>false,'message'=>'Max requests reached. Awaiting admin approval.']);
    }
    break;

case 'manage_permission':
    requireRole('super_admin');
    $uid    = intval($_POST['user_id']);
    $type   = $_POST['permission_type'];
    $active = intval($_POST['is_active']);
    $db->prepare("INSERT INTO expense_permissions (user_id,granted_by,permission_type,is_active) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE is_active=?,granted_by=?")->execute([$uid,$_SESSION['user_id'],$type,$active,$active,$_SESSION['user_id']]);
    jsonResponse(['success'=>true]);
    break;

case 'get_all_permissions':
    requireRole('super_admin');
    $stmt = $db->query("SELECT u.id, u.name, a.flat_number,
        MAX(CASE WHEN ep.permission_type='view_expenses' THEN ep.is_active ELSE 0 END) as view_expenses,
        MAX(CASE WHEN ep.permission_type='view_all_pending' THEN ep.is_active ELSE 0 END) as view_all_pending
        FROM users u LEFT JOIN apartments a ON u.apartment_id=a.id
        LEFT JOIN expense_permissions ep ON u.id=ep.user_id
        WHERE u.role!='super_admin' AND u.is_active=1
        GROUP BY u.id ORDER BY a.flat_number, u.name");
    jsonResponse($stmt->fetchAll());
    break;

case 'get_pending_requests':
    requireRole('super_admin');
    $stmt = $db->query("SELECT r.*, u.name, a.flat_number FROM expense_view_requests r JOIN users u ON r.requested_by=u.id LEFT JOIN apartments a ON u.apartment_id=a.id WHERE r.status='pending' ORDER BY r.created_at DESC");
    jsonResponse($stmt->fetchAll());
    break;

case 'approve_request':
    requireRole('super_admin');
    $rid  = intval($_POST['request_id']);
    $appr = $_POST['approve']=='1';
    $stmt = $db->prepare("SELECT * FROM expense_view_requests WHERE id=?");
    $stmt->execute([$rid]); $req = $stmt->fetch();
    if ($req) {
        $status = $appr ? 'approved' : 'rejected';
        $db->prepare("UPDATE expense_view_requests SET status=? WHERE id=?")->execute([$status,$rid]);
        if ($appr) $db->prepare("INSERT INTO expense_permissions (user_id,granted_by,permission_type,is_active) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE is_active=1")->execute([$req['requested_by'],$_SESSION['user_id'],'view_expenses']);
        notify($db,$req['requested_by'],'Expense Access '.ucfirst($status),'Your expense view request was '.$status,'permission');
    }
    jsonResponse(['success'=>true]);
    break;

// ===================== ISSUES =====================
case 'get_issues':
    requireLogin();
    $filter = $_GET['filter'] ?? 'all';
    if (isSuperAdmin()) {
        $where = $filter !== 'all' ? "WHERE i.status='$filter'" : '';
        $stmt = $db->query("SELECT i.*, u.name as by_name, a.flat_number FROM issues i JOIN users u ON i.raised_by=u.id JOIN apartments a ON i.apartment_id=a.id $where ORDER BY FIELD(i.priority,'high','medium','low'), i.created_at DESC");
    } else {
        $stmt = $db->prepare("SELECT i.*, u.name as by_name, a.flat_number FROM issues i JOIN users u ON i.raised_by=u.id JOIN apartments a ON i.apartment_id=a.id WHERE i.raised_by=? ORDER BY i.created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
    }
    jsonResponse($stmt->fetchAll());
    break;

case 'raise_issue':
    requireLogin();
    $db->prepare("INSERT INTO issues (raised_by,apartment_id,title,description,category,priority) VALUES (?,?,?,?,?,?)")
       ->execute([$_SESSION['user_id'],$_SESSION['apartment_id'],$_POST['title'],$_POST['description'],$_POST['category'],$_POST['priority']??'medium']);
    $adm = $db->query("SELECT id FROM users WHERE role='super_admin' LIMIT 1")->fetchColumn();
    notify($db,$adm,'New Issue',$_SESSION['name'].' raised: '.$_POST['title'],'issue');
    jsonResponse(['success'=>true]);
    break;

case 'update_issue':
    requireRole('super_admin');
    $id  = intval($_POST['id']);
    $st  = $_POST['status'];
    $nts = trim($_POST['notes']??'');
    $db->prepare("UPDATE issues SET status=?,fix_notes=?,updated_at=NOW() WHERE id=?")->execute([$st,$nts,$id]);
    $iss = $db->prepare("SELECT raised_by,title FROM issues WHERE id=?"); $iss->execute([$id]); $row=$iss->fetch();
    if ($row) notify($db,$row['raised_by'],'Issue Update',"'$row[title]' - Status: $st. $nts",'issue');
    jsonResponse(['success'=>true]);
    break;

// ===================== CONTACTS =====================
case 'get_contacts':
    requireLogin();
    jsonResponse($db->query("SELECT * FROM important_contacts WHERE is_active=1 ORDER BY sort_order,category")->fetchAll());
    break;

case 'save_contact':
    requireRole('super_admin');
    $id = intval($_POST['id'] ?? 0);
    if ($id) {
        $db->prepare("UPDATE important_contacts SET name=?,phone=?,category=?,description=?,link=? WHERE id=?")->execute([$_POST['name'],$_POST['phone'],$_POST['category'],$_POST['description'],$_POST['link']??null,$id]);
    } else {
        $db->prepare("INSERT INTO important_contacts (name,phone,category,description,link) VALUES (?,?,?,?,?)")->execute([$_POST['name'],$_POST['phone'],$_POST['category'],$_POST['description'],$_POST['link']??null]);
    }
    jsonResponse(['success'=>true]);
    break;

case 'delete_contact':
    requireRole('super_admin');
    $db->prepare("UPDATE important_contacts SET is_active=0 WHERE id=?")->execute([intval($_POST['id'])]);
    jsonResponse(['success'=>true]);
    break;

// ===================== NOTIFICATIONS =====================
case 'get_notifications':
    requireLogin();
    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 30");
    $stmt->execute([$_SESSION['user_id']]);
    $notifs = $stmt->fetchAll();
    jsonResponse(['items'=>$notifs,'unread'=>array_sum(array_map(fn($n)=>!$n['is_read']?1:0,$notifs))]);
    break;

case 'mark_read':
    requireLogin();
    $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$_SESSION['user_id']]);
    jsonResponse(['success'=>true]);
    break;

// ===================== ANNOUNCEMENTS =====================
case 'get_announcements':
    requireLogin();
    $stmt = $db->query("SELECT a.*, u.name as by_name FROM announcements a JOIN users u ON a.added_by=u.id WHERE a.is_active=1 ORDER BY a.created_at DESC LIMIT 5");
    jsonResponse($stmt->fetchAll());
    break;

case 'add_announcement':
    requireRole('super_admin');
    $db->prepare("INSERT INTO announcements (title,message,added_by) VALUES (?,?,?)")->execute([$_POST['title'],$_POST['message'],$_SESSION['user_id']]);
    notifyAll($db,$_POST['title'],$_POST['message']);
    jsonResponse(['success'=>true]);
    break;

// ===================== MISC =====================
case 'recalculate_maintenance':
    requireRole('super_admin');
    autoGenerateMaintenance($db);
    jsonResponse(['success'=>true]);
    break;

case 'get_apartments':
    requireLogin();
    jsonResponse($db->query("SELECT * FROM apartments ORDER BY flat_number")->fetchAll());
    break;

case 'get_summary_all':
    requireRole('super_admin');
    // Full outstanding summary across all users
    $stmt = $db->query("
        SELECT u.name, u.phone, a.flat_number, u.role,
               COALESCE(SUM(m.balance),0) as total_outstanding,
               COALESCE(SUM(m.paid_amount),0) as total_paid
        FROM users u
        LEFT JOIN apartments a ON u.apartment_id=a.id
        LEFT JOIN maintenance m ON u.id=m.user_id AND m.status!='paid'
        WHERE u.role!='super_admin' AND u.is_active=1
        GROUP BY u.id ORDER BY total_outstanding DESC
    ");
    jsonResponse($stmt->fetchAll());
    break;

default:
    jsonResponse(['error'=>'Unknown action'],404);
}
?>
