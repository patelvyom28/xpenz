<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../../config/session.php';
date_default_timezone_set('Asia/Kolkata');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/navigation.php';

if (!isset($_SESSION['user_id'])) {
    if (xpenz_is_ajax()) {
        xpenz_json_response([
            'status' => 'error',
            'message' => 'Your session has expired. Please log in again.',
            'redirect' => xpenz_url('auth/login.php')
        ], 401);
    }
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

function xpenz_fetch_pnl_payload(PDO $pdo, int $user_id, int $selected_year): array {
    $pnl_stmt = $pdo->prepare("
        SELECT type, category, SUM(amount) as total 
        FROM transactions 
        WHERE user_id = :user_id AND YEAR(created_at) = :year 
        GROUP BY type, category
    ");
    $pnl_stmt->execute([':user_id' => $user_id, ':year' => $selected_year]);
    $pnl_rows = $pnl_stmt->fetchAll(PDO::FETCH_ASSOC);

    $income_breakdown = [];
    $expense_breakdown = [];
    foreach ($pnl_rows as $r) {
        if ($r['type'] === 'income') {
            $income_breakdown[] = $r;
        } elseif ($r['type'] === 'expense') {
            $expense_breakdown[] = $r;
        }
    }

    $total_revenue = array_sum(array_column($income_breakdown, 'total'));
    $total_operating_expense = array_sum(array_column($expense_breakdown, 'total'));
    $net_profit = $total_revenue - $total_operating_expense;

    return [
        'selected_year' => $selected_year,
        'generated_at' => date('d M Y, h:i A'),
        'income_breakdown' => $income_breakdown,
        'expense_breakdown' => $expense_breakdown,
        'total_revenue' => (float)$total_revenue,
        'total_operating_expense' => (float)$total_operating_expense,
        'net_profit' => (float)$net_profit,
    ];
}

// Filter Year & Print Mode
$selected_year = isset($_GET['year']) ? max(1900, min(9999, intval($_GET['year']))) : (int)date('Y');
$is_print_mode = isset($_GET['mode']) && $_GET['mode'] === 'print';
$year_query_param = isset($_GET['year']) ? '&year=' . intval($_GET['year']) : '';

if (isset($_GET['ajax']) && $_GET['ajax'] === 'data') {
    xpenz_json_response([
        'status' => 'success',
        'data' => xpenz_fetch_pnl_payload($pdo, $user_id, $selected_year)
    ]);
}

// Fetch User Profile Initials & Details for Header & Modals
$user_stmt = $pdo->prepare("SELECT name, email, monthly_budget FROM users WHERE id = :user_id");
$user_stmt->execute([':user_id' => $user_id]);
$user = $user_stmt->fetch();
$user_name = !empty($user['name']) ? $user['name'] : 'User';
$user_email = !empty($user['email']) ? $user['email'] : 'user@xpenz.com';

$words = explode(' ', trim($user_name));
$initials = count($words) >= 2
    ? strtoupper(substr($words[0], 0, 1) . substr($words[count($words) - 1], 0, 1))
    : strtoupper(substr($user_name, 0, 2));

$pnl_payload = xpenz_fetch_pnl_payload($pdo, $user_id, $selected_year);
$income_breakdown = $pnl_payload['income_breakdown'];
$expense_breakdown = $pnl_payload['expense_breakdown'];
$total_revenue = $pnl_payload['total_revenue'];
$total_operating_expense = $pnl_payload['total_operating_expense'];
$net_profit = $pnl_payload['net_profit'];

$flash_msg = $_SESSION['msg'] ?? null;
$flash_msg_type = $_SESSION['msg_type'] ?? 'success';
if ($flash_msg !== null) {
    unset($_SESSION['msg'], $_SESSION['msg_type']);
}
