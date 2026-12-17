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

function xpenz_fetch_analytics_payload(PDO $pdo, int $user_id, int $selected_year): array {
    // 1. Monthly Income vs Expense Trend (using effective transaction date fallback to created_at)
    $trend_stmt = $pdo->prepare("
        SELECT 
            MONTH(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) AS month_num,
            SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS total_income,
            SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS total_expense
        FROM transactions 
        WHERE user_id = :user_id
          AND YEAR(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) = :year
        GROUP BY MONTH(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at))
        ORDER BY month_num ASC
    ");
    $trend_stmt->execute([':user_id' => $user_id, ':year' => $selected_year]);
    $raw_trends = $trend_stmt->fetchAll(PDO::FETCH_ASSOC);

    $months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
    $income_data = array_fill(0, 12, 0.0);
    $expense_data = array_fill(0, 12, 0.0);

    foreach ($raw_trends as $row) {
        $idx = (int)$row['month_num'] - 1;
        if ($idx >= 0 && $idx < 12) {
            $income_data[$idx] = (float)$row['total_income'];
            $expense_data[$idx] = (float)$row['total_expense'];
        }
    }

    // 2. Expense by Category Breakdown for Selected Year
    $cat_stmt = $pdo->prepare("
        SELECT COALESCE(NULLIF(TRIM(category), ''), 'Other Expense') AS category_name,
               COALESCE(SUM(amount), 0) AS total_spent
        FROM transactions
        WHERE user_id = :user_id
          AND type = 'expense'
          AND YEAR(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) = :year
        GROUP BY category_name
        HAVING total_spent > 0
        ORDER BY total_spent DESC
    ");
    $cat_stmt->execute([':user_id' => $user_id, ':year' => $selected_year]);
    $raw_cats = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

    $category_labels = [];
    $category_values = [];
    foreach ($raw_cats as $cat) {
        $category_labels[] = $cat['category_name'];
        $category_values[] = (float)$cat['total_spent'];
    }

    $inc_non_zero = array_filter($income_data, function ($v) { return $v > 0; });
    $exp_non_zero = array_filter($expense_data, function ($v) { return $v > 0; });
    $avg_income = count($inc_non_zero) > 0 ? array_sum($income_data) / count($inc_non_zero) : 0.0;
    $avg_expense = count($exp_non_zero) > 0 ? array_sum($expense_data) / count($exp_non_zero) : 0.0;

    $total_year_income = array_sum($income_data);
    $total_year_expense = array_sum($expense_data);

    $net_flow_data = [];
    for ($i = 0; $i < 12; $i++) {
        $net_flow_data[$i] = round($income_data[$i] - $expense_data[$i], 2);
    }

    $projection_labels = array_slice($months, (int)date('n') - 1, 3);
    if (count($projection_labels) < 3) {
        $projection_labels = array_merge($projection_labels, array_slice($months, 0, 3 - count($projection_labels)));
    }

    return [
        'selected_year' => $selected_year,
        'months' => $months,
        'income_data' => $income_data,
        'expense_data' => $expense_data,
        'net_flow_data' => $net_flow_data,
        'category_labels' => $category_labels,
        'category_values' => $category_values,
        'avg_income' => round($avg_income, 2),
        'avg_expense' => round($avg_expense, 2),
        'total_year_income' => round($total_year_income, 2),
        'total_year_expense' => round($total_year_expense, 2),
        'projection_labels' => $projection_labels,
        'has_trend_data' => ($total_year_income > 0 || $total_year_expense > 0),
        'has_category_data' => (count($category_values) > 0 && array_sum($category_values) > 0),
        'has_projection_data' => ($total_year_income > 0 || $total_year_expense > 0),
    ];
}

$selected_year = isset($_GET['year']) ? max(1900, min(9999, intval($_GET['year']))) : (int)date('Y');

$cur_y = (int)date('Y');
$available_years = range($cur_y, $cur_y - 5);
try {
    $yr_stmt = $pdo->prepare("SELECT DISTINCT YEAR(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) AS yr FROM transactions WHERE user_id = :user_id ORDER BY yr DESC");
    $yr_stmt->execute([':user_id' => $user_id]);
    foreach ($yr_stmt->fetchAll(PDO::FETCH_COLUMN) as $db_yr) {
        $db_yr_int = (int)$db_yr;
        if ($db_yr_int >= 1900 && $db_yr_int <= 9999 && !in_array($db_yr_int, $available_years, true)) {
            $available_years[] = $db_yr_int;
        }
    }
} catch (\Throwable $e) {
    // Fallback to default year range
}
if (!in_array($selected_year, $available_years, true)) {
    $available_years[] = $selected_year;
}
rsort($available_years, SORT_NUMERIC);

if (isset($_GET['ajax']) && $_GET['ajax'] === 'data') {
    xpenz_json_response([
        'status' => 'success',
        'data' => xpenz_fetch_analytics_payload($pdo, $user_id, $selected_year)
    ]);
}

// Fetch User Profile Initials for Header
$user_stmt = $pdo->prepare("SELECT name, email, monthly_budget FROM users WHERE id = :user_id");
$user_stmt->execute([':user_id' => $user_id]);
$user = $user_stmt->fetch();
$user_name = !empty($user['name']) ? $user['name'] : 'User';
$user_email = !empty($user['email']) ? $user['email'] : 'user@xpenz.com';

$words = explode(' ', trim($user_name));
$initials = count($words) >= 2
    ? strtoupper(substr($words[0], 0, 1) . substr($words[count($words) - 1], 0, 1))
    : strtoupper(substr($user_name, 0, 2));

$analytics_payload = xpenz_fetch_analytics_payload($pdo, $user_id, $selected_year);
$months = $analytics_payload['months'];
$income_data = $analytics_payload['income_data'];
$expense_data = $analytics_payload['expense_data'];
$net_flow_data = $analytics_payload['net_flow_data'];
$category_labels = $analytics_payload['category_labels'];
$category_values = $analytics_payload['category_values'];
$avg_income = $analytics_payload['avg_income'];
$avg_expense = $analytics_payload['avg_expense'];
$total_year_income = $analytics_payload['total_year_income'];
$total_year_expense = $analytics_payload['total_year_expense'];
$projection_labels = $analytics_payload['projection_labels'];
$has_trend_data = $analytics_payload['has_trend_data'];
$has_category_data = $analytics_payload['has_category_data'];
$has_projection_data = $analytics_payload['has_projection_data'];

$flash_msg = $_SESSION['msg'] ?? null;
$flash_msg_type = $_SESSION['msg_type'] ?? 'success';
if ($flash_msg !== null) {
    unset($_SESSION['msg'], $_SESSION['msg_type']);
}
