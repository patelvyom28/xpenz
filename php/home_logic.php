<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../config/session.php';
date_default_timezone_set('Asia/Kolkata');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/navigation.php';

if (!isset($_SESSION['user_id'])) {
    if (xpenz_is_ajax()) {
        xpenz_json_response([
            'status' => 'error',
            'message' => 'Your session has expired. Please log in again.',
            'redirect' => xpenz_url('auth/login.php')
        ], 401);
    }
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check user status, role guard & fetch user profile in a single query
$auth_stmt = $pdo->prepare("SELECT name, email, monthly_budget, status, role FROM users WHERE id = :id");
$auth_stmt->execute([':id' => $user_id]);
$user = $auth_stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || (isset($user['status']) && $user['status'] === 'blocked')) {
    session_destroy();
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['msg'] = "Account has been suspended by Administrator";
    $_SESSION['msg_type'] = "danger";
    if (xpenz_is_ajax()) {
        xpenz_json_response([
            'status' => 'error',
            'message' => 'Account has been suspended by Administrator',
            'redirect' => xpenz_url('auth/login.php')
        ], 403);
    }
    header("Location: auth/login.php");
    exit();
}

if (($user['role'] ?? 'user') === 'admin') {
    $_SESSION['role'] = 'admin';
    if (xpenz_is_ajax()) {
        xpenz_json_response([
            'status' => 'error',
            'message' => 'Redirecting to Admin Portal.',
            'redirect' => xpenz_url('admin/dashboard.php')
        ], 403);
    }
    header("Location: admin/dashboard.php");
    exit();
}

function xpenz_build_home_payload(PDO $pdo, int $user_id, float $monthly_budget): array {
    $agg_stmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
            COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense,
            COALESCE(SUM(CASE WHEN type = 'income' AND payment_method = 'cash' THEN amount ELSE 0 END), 0) AS cash_income,
            COALESCE(SUM(CASE WHEN type = 'expense' AND payment_method = 'cash' THEN amount ELSE 0 END), 0) AS cash_expense,
            COALESCE(SUM(CASE WHEN type = 'expense' AND MONTH(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) = MONTH(CURRENT_DATE()) AND YEAR(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) = YEAR(CURRENT_DATE()) THEN amount ELSE 0 END), 0) AS current_month_expense
        FROM transactions
        WHERE user_id = :user_id
    ");
    $agg_stmt->execute([':user_id' => $user_id]);
    $agg = $agg_stmt->fetch(PDO::FETCH_ASSOC);

    $total_income = floatval($agg['total_income'] ?? 0);
    $total_expense = floatval($agg['total_expense'] ?? 0);
    $net_balance = $total_income - $total_expense;

    $cash_income = floatval($agg['cash_income'] ?? 0);
    $cash_expense = floatval($agg['cash_expense'] ?? 0);
    $cash_balance = $cash_income - $cash_expense;
    $online_balance = $net_balance - $cash_balance;

    $current_month_expense = floatval($agg['current_month_expense'] ?? 0);
    $budget_percent = $monthly_budget > 0 ? min(100, round(($current_month_expense / $monthly_budget) * 100)) : 0;
    $remaining_budget = $monthly_budget - $current_month_expense;

    $recent_stmt = $pdo->prepare("SELECT COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at) AS created_at, description, category, payment_method, type, amount FROM transactions WHERE user_id = :user_id AND DATE(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) = CURDATE() ORDER BY COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at) DESC, id DESC");
    $recent_stmt->execute([':user_id' => $user_id]);
    $recent_transactions = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

    $cat_stmt = $pdo->prepare("
        SELECT COALESCE(NULLIF(TRIM(category), ''), 'Other Expense') AS category,
               COALESCE(SUM(amount), 0) AS total
        FROM transactions
        WHERE user_id = :user_id AND type = 'expense'
        GROUP BY COALESCE(NULLIF(TRIM(category), ''), 'Other Expense')
        HAVING total > 0
        ORDER BY total DESC
    ");
    $cat_stmt->execute([':user_id' => $user_id]);
    $categories_data = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

    $chart_labels = [];
    $chart_values = [];
    foreach ($categories_data as $row) {
        $chart_labels[] = $row['category'];
        $chart_values[] = (float)$row['total'];
    }

    return [
        'total_income' => $total_income,
        'total_expense' => $total_expense,
        'net_balance' => $net_balance,
        'cash_balance' => $cash_balance,
        'online_balance' => $online_balance,
        'monthly_budget' => $monthly_budget,
        'current_month_expense' => $current_month_expense,
        'budget_percent' => $budget_percent,
        'remaining_budget' => $remaining_budget,
        'recent_transactions' => $recent_transactions,
        'chart_labels' => $chart_labels,
        'chart_values' => $chart_values,
    ];
}

// Handle Direct Budget Update Modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_budget'])) {
    $monthly_budget = max(0, floatval($_POST['budget_amount'] ?? 0));
    $u_stmt = $pdo->prepare("UPDATE users SET monthly_budget = :budget WHERE id = :id");
    $u_stmt->execute([':budget' => $monthly_budget, ':id' => $user_id]);

    if (xpenz_is_ajax()) {
        $payload = xpenz_build_home_payload($pdo, $user_id, $monthly_budget);
        xpenz_json_response([
            'status' => 'success',
            'message' => 'Monthly Budget updated successfully!',
            'dashboard' => $payload
        ]);
    }

    $_SESSION['msg'] = "Monthly Budget updated successfully!";
    $_SESSION['msg_type'] = "success";
    header("Location: home.php");
    exit();
}

$user_name = !empty($user['name']) ? $user['name'] : 'User';
$user_email = !empty($user['email']) ? $user['email'] : 'user@xpenz.com';
$monthly_budget = floatval($user['monthly_budget'] ?? 0);

// AJAX Dashboard Refresh Endpoint
if (isset($_GET['ajax']) && $_GET['ajax'] === 'dashboard') {
    $payload = xpenz_build_home_payload($pdo, $user_id, $monthly_budget);
    xpenz_json_response([
        'status' => 'success',
        'dashboard' => $payload
    ]);
}

$words = explode(' ', trim($user_name));
$initials = count($words) >= 2
    ? strtoupper(substr($words[0], 0, 1) . substr($words[count($words) - 1], 0, 1))
    : strtoupper(substr($user_name, 0, 2));

// Fetch Active Broadcast System Notice
$notice_stmt = $pdo->prepare("SELECT title, message FROM system_notices WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
$notice_stmt->execute();
$active_system_notice = $notice_stmt->fetch(PDO::FETCH_ASSOC);

$home_payload = xpenz_build_home_payload($pdo, $user_id, $monthly_budget);
$total_income = $home_payload['total_income'];
$total_expense = $home_payload['total_expense'];
$net_balance = $home_payload['net_balance'];
$cash_balance = $home_payload['cash_balance'];
$online_balance = $home_payload['online_balance'];
$current_month_expense = $home_payload['current_month_expense'];
$budget_percent = $home_payload['budget_percent'];
$remaining_budget = $home_payload['remaining_budget'];
$recent_transactions = $home_payload['recent_transactions'];
$chart_labels = $home_payload['chart_labels'];
$chart_values = $home_payload['chart_values'];

// Lightweight Upcoming Due-Date Check for Toast (actual Email/SMS dispatch runs asynchronously via JS)
$upcoming_alert = null;
try {
    $today_str = date('Y-m-d');
    $tomorrow_day = intval(date('j', strtotime('+1 day')));
    $day_after_day = intval(date('j', strtotime('+2 days')));

    $sub_alert_stmt = $pdo->prepare("SELECT title, amount, billing_cycle, COALESCE(NULLIF(next_due_date, '0000-00-00'), due_date) AS effective_due FROM subscriptions WHERE user_id = :uid AND status = 'active'");
    $sub_alert_stmt->execute([':uid' => $user_id]);
    foreach ($sub_alert_stmt->fetchAll(PDO::FETCH_ASSOC) as $sub) {
        $due_str = $sub['effective_due'];
        if (empty($due_str) || $due_str === '0000-00-00') continue;
        $diff = intval((strtotime($due_str) - strtotime($today_str)) / 86400);
        if ($diff < 1 && ($sub['billing_cycle'] ?? '') === 'monthly') {
            $d_num = intval(date('d', strtotime($due_str)));
            $this_m = date('Y-m-') . sprintf('%02d', $d_num);
            $diff = intval((strtotime($this_m) - strtotime($today_str)) / 86400);
            if ($diff < 1) {
                $next_m = date('Y-m-', strtotime('+1 month')) . sprintf('%02d', $d_num);
                $diff = intval((strtotime($next_m) - strtotime($today_str)) / 86400);
            }
        }
        if ($diff >= 1 && $diff <= 2) {
            $upcoming_alert = ['module_type' => 'subscriptions', 'title' => $sub['title'], 'amount' => floatval($sub['amount']), 'days_left' => $diff];
            break;
        }
    }

    if (!$upcoming_alert) {
        $loan_alert_stmt = $pdo->prepare("SELECT title, type, monthly_installment, due_day FROM loans_insurance WHERE user_id = :uid AND (paid_amount < total_amount OR total_amount <= 0) AND due_day IN (:d1, :d2) LIMIT 1");
        $loan_alert_stmt->execute([':uid' => $user_id, ':d1' => $tomorrow_day, ':d2' => $day_after_day]);
        if ($loan = $loan_alert_stmt->fetch(PDO::FETCH_ASSOC)) {
            $upcoming_alert = [
                'module_type' => $loan['type'],
                'title' => $loan['title'],
                'amount' => floatval($loan['monthly_installment']),
                'days_left' => (intval($loan['due_day']) === $tomorrow_day) ? 1 : 2
            ];
        }
    }

    if (!$upcoming_alert) {
        $goal_alert_stmt = $pdo->prepare("SELECT goal_name, target_amount, target_date FROM goals WHERE user_id = :uid AND status != 'achieved' AND current_amount < target_amount AND target_date BETWEEN DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND DATE_ADD(CURDATE(), INTERVAL 2 DAY) LIMIT 1");
        $goal_alert_stmt->execute([':uid' => $user_id]);
        if ($goal = $goal_alert_stmt->fetch(PDO::FETCH_ASSOC)) {
            $upcoming_alert = [
                'module_type' => 'goals',
                'title' => $goal['goal_name'],
                'amount' => floatval($goal['target_amount']),
                'days_left' => intval((strtotime($goal['target_date']) - strtotime($today_str)) / 86400)
            ];
        }
    }
} catch (\Throwable $e) {
    // Non-blocking fallback
}

// Time-Aware Smart Reminders & 2-Day Payment Alerts
if ($upcoming_alert) {
    $day_word = ($upcoming_alert['days_left'] == 1) ? 'tomorrow' : 'in 2 days';
    $reminder_text = "⚠️ Due Date Alert: Your {$upcoming_alert['module_type']} '{$upcoming_alert['title']}' payment of ₹" . number_format($upcoming_alert['amount'], 2) . " is due {$day_word}!";
    $reminder_icon = "fa-bell text-warning";
} else {
    $current_hour = (int)date('H');
    if ($current_hour >= 8 && $current_hour < 12) {
        $reminder_text = "Morning Reminder: Did you spend any cash or online money on tea, breakfast, or commuting?";
        $reminder_icon = "fa-sun";
    } elseif ($current_hour >= 12 && $current_hour < 17) {
        $reminder_text = "Afternoon Reminder: Don't forget to record lunch, petrol, or online UPI expenses!";
        $reminder_icon = "fa-utensils";
    } else {
        $reminder_text = "Evening Reconciliation Check: Verify your Cash Wallet and UPI balances before ending your day.";
        $reminder_icon = "fa-moon";
    }
}

// Flash message extraction for clean view rendering
$flash_msg = $_SESSION['msg'] ?? null;
$flash_msg_type = $_SESSION['msg_type'] ?? 'success';
if ($flash_msg !== null) {
    unset($_SESSION['msg'], $_SESSION['msg_type']);
}
