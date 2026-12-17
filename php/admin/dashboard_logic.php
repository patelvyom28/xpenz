<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../../admin/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
date_default_timezone_set('Asia/Kolkata');

$msg = '';
$msg_type = 'success';

// Fetch logged-in Admin account details for navbar & #adminProfileModal
$admin_acct_stmt = $pdo->prepare("SELECT id, name, email, last_login_at, created_at FROM users WHERE id = :id AND role = 'admin' LIMIT 1");
$admin_acct_stmt->execute([':id' => $admin_user_id]);
$admin_account = $admin_acct_stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$admin_name = !empty($admin_account['name']) ? $admin_account['name'] : ($_SESSION['user_name'] ?? 'Super Admin');
$admin_email = !empty($admin_account['email']) ? $admin_account['email'] : ($_SESSION['user_email'] ?? 'admin@xpenz.com');
$admin_initial = strtoupper(substr($admin_name ?: 'A', 0, 1));
$admin_session_started = !empty($admin_account['last_login_at'])
    ? date('d M Y, h:i A', strtotime($admin_account['last_login_at']))
    : date('d M Y, h:i A');

$_SESSION['user_name'] = $admin_name;
$_SESSION['name'] = $admin_name;
$_SESSION['user_email'] = $admin_email;
$_SESSION['email'] = $admin_email;

/**
 * Helper to format User Last Session Date Only
 * Example format: 16 Dec 2026 or Never
 */
function formatUserLastSession(?string $last_login_at, ?string $last_active_at): string {
    $last_date = !empty($last_active_at) ? $last_active_at : (!empty($last_login_at) ? $last_login_at : null);
    if (empty($last_date)) {
        return '<span class="text-muted small">Never</span>';
    }

    $ts = strtotime($last_date);
    if ($ts === false || $ts <= 0) {
        return '<span class="text-muted small">Never</span>';
    }

    return '<span class="text-light small">' . htmlspecialchars(date('d M Y', $ts)) . '</span>';
}

function xpenz_fetch_admin_dashboard_data(PDO $pdo, int $admin_user_id, string $search = ''): array {
    $inactive_stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE last_active_at < (NOW() - INTERVAL 30 DAY) OR (last_active_at IS NULL AND created_at < (NOW() - INTERVAL 30 DAY))");
    $inactive_stmt->execute();

    $user_metrics_stmt = $pdo->prepare("
        SELECT
            COUNT(id) AS total_users,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_users,
            SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) AS blocked_users
        FROM users
        WHERE role = 'user'
    ");
    $user_metrics_stmt->execute();
    $user_metrics = $user_metrics_stmt->fetch(PDO::FETCH_ASSOC);

    $trans_stmt = $pdo->prepare("SELECT COUNT(id) as count, COALESCE(SUM(amount), 0) as volume FROM transactions");
    $trans_stmt->execute();
    $trans_row = $trans_stmt->fetch(PDO::FETCH_ASSOC);

    $filter_sql = "SELECT id, name, email, status, role, created_at, last_login_at, last_active_at, is_active FROM users WHERE role = 'user' AND id != :admin_id";
    $params = [':admin_id' => $admin_user_id];
    if (!empty($search)) {
        $filter_sql .= " AND (name LIKE :s OR email LIKE :s)";
        $params[':s'] = "%$search%";
    }
    $filter_sql .= " ORDER BY id DESC";
    $users_stmt = $pdo->prepare($filter_sql);
    $users_stmt->execute($params);
    $user_list = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($user_list as &$u) {
        $u['session_html'] = formatUserLastSession($u['last_login_at'] ?? null, $u['last_active_at'] ?? null);
        $u['created_formatted'] = date('d M Y', strtotime($u['created_at']));
        $u['initial'] = strtoupper(substr($u['name'] ?: 'U', 0, 1));
    }
    unset($u);

    return [
        'metrics' => [
            'total_users' => (int)($user_metrics['total_users'] ?? 0),
            'active_users' => (int)($user_metrics['active_users'] ?? 0),
            'blocked_users' => (int)($user_metrics['blocked_users'] ?? 0),
            'total_transactions' => (int)($trans_row['count'] ?? 0),
            'total_volume' => (float)($trans_row['volume'] ?? 0.0),
        ],
        'users' => $user_list,
    ];
}

// Handle Action Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $active_search = trim($_POST['search'] ?? ($_GET['search'] ?? ''));

    // 1. Toggle User Block / Unblock Status
    if ($action === 'toggle_status') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $resp_status = 'success';
        if ($user_id === $admin_user_id) {
            $resp_msg = "You cannot suspend your own Administrator account.";
            $resp_type = "warning";
            $resp_status = 'error';
        } else {
            $stmt = $pdo->prepare("SELECT id, name, status, role FROM users WHERE id = :id");
            $stmt->execute([':id' => $user_id]);
            $target = $stmt->fetch();

            if ($target) {
                if ($target['role'] === 'admin') {
                    $resp_msg = "Administrator accounts cannot be suspended.";
                    $resp_type = "warning";
                    $resp_status = 'error';
                } else {
                    $new_status = ($target['status'] === 'blocked') ? 'active' : 'blocked';
                    $pdo->prepare("UPDATE users SET status = :st WHERE id = :id")->execute([':st' => $new_status, ':id' => $user_id]);
                    $resp_msg = "User '{$target['name']}' status changed to " . strtoupper($new_status) . ".";
                    $resp_type = ($new_status === 'active') ? 'success' : 'warning';
                }
            } else {
                $resp_msg = "User not found.";
                $resp_type = "danger";
                $resp_status = 'error';
            }
        }

        if (xpenz_is_ajax()) {
            $dash = xpenz_fetch_admin_dashboard_data($pdo, $admin_user_id, $active_search);
            xpenz_json_response([
                'status' => $resp_status,
                'message' => $resp_msg,
                'msg_type' => $resp_type,
                'metrics' => $dash['metrics'],
                'users' => $dash['users']
            ], $resp_status === 'error' ? 400 : 200);
        }

        $_SESSION['msg'] = $resp_msg;
        $_SESSION['msg_type'] = $resp_type;
        header("Location: dashboard.php");
        exit();
    }

    // 2. Delete User
    if ($action === 'delete_user') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $resp_status = 'success';
        if ($user_id === $admin_user_id) {
            $resp_msg = "You cannot delete the active Administrator account.";
            $resp_type = "danger";
            $resp_status = 'error';
        } else {
            $stmt = $pdo->prepare("SELECT id, name, role FROM users WHERE id = :id");
            $stmt->execute([':id' => $user_id]);
            $target = $stmt->fetch();

            if ($target && $target['role'] !== 'admin') {
                try {
                    // Check which child tables exist before starting transaction so missing optional tables never abort deletion
                    $existing_tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                    $existing_map = array_flip(array_map('strtolower', $existing_tables));

                    $child_tables = [
                        'transactions',
                        'budgets',
                        'category_budgets',
                        'subscriptions',
                        'goals',
                        'loans_insurance',
                        'notification_logs',
                        'user_feedback',
                    ];

                    $pdo->beginTransaction();
                    foreach ($child_tables as $tbl) {
                        if (isset($existing_map[$tbl])) {
                            $pdo->prepare("DELETE FROM `{$tbl}` WHERE user_id = :id")->execute([':id' => $user_id]);
                        }
                    }
                    $pdo->prepare("DELETE FROM `users` WHERE id = :id")->execute([':id' => $user_id]);
                    $pdo->commit();

                    $resp_msg = "User '{$target['name']}' and all associated records deleted successfully.";
                    $resp_type = "success";
                } catch (\Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $resp_msg = "Failed to delete user: " . $e->getMessage();
                    $resp_type = "danger";
                    $resp_status = 'error';
                }
            } elseif (!$target) {
                $resp_msg = "User account not found or already deleted.";
                $resp_type = "warning";
                $resp_status = 'error';
            } else {
                $resp_msg = "Administrator accounts cannot be deleted.";
                $resp_type = "danger";
                $resp_status = 'error';
            }
        }

        if (xpenz_is_ajax()) {
            $dash = xpenz_fetch_admin_dashboard_data($pdo, $admin_user_id, $active_search);
            xpenz_json_response([
                'status' => $resp_status,
                'message' => $resp_msg,
                'msg_type' => $resp_type,
                'metrics' => $dash['metrics'],
                'users' => $dash['users']
            ], $resp_status === 'error' ? 400 : 200);
        }

        $_SESSION['msg'] = $resp_msg;
        $_SESSION['msg_type'] = $resp_type;
        header("Location: dashboard.php");
        exit();
    }

    // 3. Update Admin Profile (Name & Email)
    if ($action === 'update_admin_profile') {
        $new_name = xpenz_sanitize_text($_POST['admin_name'] ?? '');
        $new_email = trim($_POST['admin_email'] ?? '');
        $resp_status = 'success';
        $resp_type = 'success';

        if (empty($new_name) || empty($new_email)) {
            $resp_status = 'error';
            $resp_type = 'danger';
            $resp_msg = "Admin Name and Email Address are required.";
        } elseif (xpenz_has_dangerous_chars($new_name)) {
            $resp_status = 'error';
            $resp_type = 'danger';
            $resp_msg = "Admin Name contains disallowed special characters (< > { } [ ] ; $ = \\ /).";
        } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $resp_status = 'error';
            $resp_type = 'danger';
            $resp_msg = "Please enter a valid admin email address.";
        } else {
            $dup_stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id");
            $dup_stmt->execute([':email' => $new_email, ':id' => $admin_user_id]);
            if ($dup_stmt->fetch()) {
                $resp_status = 'error';
                $resp_type = 'danger';
                $resp_msg = "That email address is already registered to another account.";
            } else {
                $upd_stmt = $pdo->prepare("UPDATE users SET name = :name, email = :email WHERE id = :id AND role = 'admin'");
                $upd_stmt->execute([
                    ':name' => $new_name,
                    ':email' => $new_email,
                    ':id' => $admin_user_id
                ]);

                $admin_name = $new_name;
                $admin_email = $new_email;
                $admin_initial = strtoupper(substr($admin_name ?: 'A', 0, 1));
                $_SESSION['user_name'] = $admin_name;
                $_SESSION['name'] = $admin_name;
                $_SESSION['user_email'] = $admin_email;
                $_SESSION['email'] = $admin_email;

                $resp_msg = "Admin profile details updated successfully.";
            }
        }

        if (xpenz_is_ajax()) {
            xpenz_json_response([
                'status' => $resp_status,
                'message' => $resp_msg,
                'msg_type' => $resp_type,
                'admin' => [
                    'name' => $admin_name,
                    'email' => $admin_email,
                    'initial' => $admin_initial
                ]
            ], $resp_status === 'error' ? 400 : 200);
        }

        $_SESSION['msg'] = $resp_msg;
        $_SESSION['msg_type'] = $resp_type;
        header("Location: dashboard.php");
        exit();
    }

    // 4. Change Admin Password
    if ($action === 'change_admin_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $resp_status = 'success';
        $resp_type = 'success';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $resp_status = 'error';
            $resp_type = 'danger';
            $resp_msg = "All password fields are required.";
        } elseif (($pwd_err = xpenz_validate_password_strength($new_password)) !== '') {
            $resp_status = 'error';
            $resp_type = 'danger';
            $resp_msg = $pwd_err;
        } elseif ($new_password !== $confirm_password) {
            $resp_status = 'error';
            $resp_type = 'danger';
            $resp_msg = "New password and confirmation password do not match.";
        } else {
            $pwd_stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id AND role = 'admin' LIMIT 1");
            $pwd_stmt->execute([':id' => $admin_user_id]);
            $pwd_row = $pwd_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$pwd_row || !password_verify($current_password, $pwd_row['password'])) {
                $resp_status = 'error';
                $resp_type = 'danger';
                $resp_msg = "Current password is incorrect.";
            } else {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $upd_pwd = $pdo->prepare("UPDATE users SET password = :pwd WHERE id = :id AND role = 'admin'");
                $upd_pwd->execute([':pwd' => $hashed, ':id' => $admin_user_id]);
                $resp_msg = "Admin password updated successfully.";
            }
        }

        if (xpenz_is_ajax()) {
            xpenz_json_response([
                'status' => $resp_status,
                'message' => $resp_msg,
                'msg_type' => $resp_type
            ], $resp_status === 'error' ? 400 : 200);
        }

        $_SESSION['msg'] = $resp_msg;
        $_SESSION['msg_type'] = $resp_type;
        header("Location: dashboard.php");
        exit();
    }
}

// Flash Messages
if (isset($_SESSION['msg'])) {
    $msg = $_SESSION['msg'];
    $msg_type = $_SESSION['msg_type'] ?? 'success';
    unset($_SESSION['msg'], $_SESSION['msg_type']);
}

$search = trim($_GET['search'] ?? '');
$dash_data = xpenz_fetch_admin_dashboard_data($pdo, $admin_user_id, $search);

if (isset($_GET['ajax']) && $_GET['ajax'] === 'users') {
    xpenz_json_response([
        'status' => 'success',
        'metrics' => $dash_data['metrics'],
        'users' => $dash_data['users']
    ]);
}

$total_users = $dash_data['metrics']['total_users'];
$active_users = $dash_data['metrics']['active_users'];
$blocked_users = $dash_data['metrics']['blocked_users'];
$total_transactions = $dash_data['metrics']['total_transactions'];
$total_volume = $dash_data['metrics']['total_volume'];
$user_list = $dash_data['users'];
