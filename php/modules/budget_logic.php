<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../../config/session.php';
date_default_timezone_set('Asia/Kolkata');
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/navigation.php';

// Session verification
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

// Current active month parameters
$current_month = date('Y-m');
$display_month = date('F Y');

// Category Icons Dictionary
$category_icons = [
    'food' => 'fa-utensils', 'food & dining' => 'fa-utensils', 'food & snacks' => 'fa-utensils',
    'grocery' => 'fa-basket-shopping', 'groceries' => 'fa-basket-shopping',
    'shopping' => 'fa-bag-shopping',
    'transport' => 'fa-car', 'transportation' => 'fa-car', 'travel' => 'fa-plane', 'fuel' => 'fa-gas-pump', 'travel & fuel' => 'fa-gas-pump',
    'entertainment' => 'fa-film', 'movies' => 'fa-ticket',
    'bills' => 'fa-file-invoice-dollar', 'bills & utilities' => 'fa-file-invoice-dollar', 'utilities' => 'fa-bolt', 'electricity' => 'fa-lightbulb',
    'health' => 'fa-heart-pulse', 'healthcare' => 'fa-notes-medical', 'medical' => 'fa-notes-medical', 'pharmacy' => 'fa-capsules',
    'education' => 'fa-graduation-cap', 'books' => 'fa-book',
    'rent' => 'fa-house', 'housing' => 'fa-building',
    'subscription' => 'fa-calendar-check', 'subscriptions' => 'fa-calendar-check',
    'savings' => 'fa-piggy-bank', 'investment' => 'fa-chart-line',
    'personal' => 'fa-user', 'gifts' => 'fa-gift',
    'recharge' => 'fa-mobile-screen', 'emi' => 'fa-landmark', 'emi & loans' => 'fa-landmark', 'loan' => 'fa-hand-holding-dollar',
    'other' => 'fa-tag', 'other expense' => 'fa-tag'
];

function get_cat_icon($cat, $map) {
    $lower = strtolower(trim($cat));
    if (isset($map[$lower])) return $map[$lower];
    foreach ($map as $key => $icon) {
        if (strpos($lower, $key) !== false) return $icon;
    }
    return 'fa-tag';
}

function get_health_color($pct) {
    if ($pct >= 100) return '#ef4444'; // Red >= 100%
    if ($pct >= 75) return '#f59e0b';  // Yellow 75-99%
    return '#10b981';                  // Green < 75%
}

function xpenz_get_period_range(string $period): array {
    $year = (int)date('Y');
    $month = (int)date('n');

    switch ($period) {
        case 'quarterly':
            $q = (int)ceil($month / 3);
            $start_m = (($q - 1) * 3) + 1;
            $end_m = $q * 3;
            $start = sprintf('%04d-%02d-01', $year, $start_m);
            $end = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $end_m)));
            return ['start' => $start, 'end' => $end, 'label' => "Q{$q} {$year} (Quarterly)"];

        case 'half_yearly':
            $is_h1 = ($month <= 6);
            $start = $is_h1 ? sprintf('%04d-01-01', $year) : sprintf('%04d-07-01', $year);
            $end = $is_h1 ? sprintf('%04d-06-30', $year) : sprintf('%04d-12-31', $year);
            return ['start' => $start, 'end' => $end, 'label' => ($is_h1 ? 'H1' : 'H2') . " {$year} (Half-Yearly)"];

        case 'yearly':
            return [
                'start' => sprintf('%04d-01-01', $year),
                'end' => sprintf('%04d-12-31', $year),
                'label' => "{$year} (Yearly)"
            ];

        case 'monthly':
        default:
            return [
                'start' => date('Y-m-01'),
                'end' => date('Y-m-t'),
                'label' => date('F Y') . ' (Monthly)'
            ];
    }
}

function xpenz_build_budget_payload(PDO $pdo, int $user_id, string $current_month, float $user_monthly_cap, array $category_icons, string $filter_period = 'all'): array {
    $valid_periods = ['all', 'monthly', 'quarterly', 'half_yearly', 'yearly'];
    if (!in_array($filter_period, $valid_periods, true)) {
        $filter_period = 'all';
    }

    $overview_period = ($filter_period === 'all') ? 'monthly' : $filter_period;
    $overview_range = xpenz_get_period_range($overview_period);

    $inc_stmt = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0) as total_inc 
        FROM transactions 
        WHERE user_id = :uid 
          AND type = 'income' 
          AND DATE(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) BETWEEN :start_dt AND :end_dt
    ");
    $inc_stmt->execute([
        ':uid' => $user_id,
        ':start_dt' => $overview_range['start'],
        ':end_dt' => $overview_range['end']
    ]);
    $total_income = floatval($inc_stmt->fetch()['total_inc'] ?? 0);

    $exp_stmt = $pdo->prepare("
        SELECT category, COALESCE(SUM(amount), 0) as total_spent 
        FROM transactions 
        WHERE user_id = :uid 
          AND type = 'expense' 
          AND DATE(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) BETWEEN :start_dt AND :end_dt
        GROUP BY category 
        ORDER BY total_spent DESC
    ");
    $exp_stmt->execute([
        ':uid' => $user_id,
        ':start_dt' => $overview_range['start'],
        ':end_dt' => $overview_range['end']
    ]);
    $exp_rows = $exp_stmt->fetchAll(PDO::FETCH_ASSOC);

    $expenses = [];
    $top_expenses = [];
    $total_expense = 0;

    foreach ($exp_rows as $row) {
        $spent = floatval($row['total_spent']);
        $expenses[$row['category']] = $spent;
        $total_expense += $spent;
        $top_expenses[] = [
            'category' => $row['category'],
            'amount' => $spent,
            'icon' => get_cat_icon($row['category'], $category_icons)
        ];
    }
    $top_expenses_display = array_slice($top_expenses, 0, 8);

    // Fetch budgets optionally filtered by selected period
    $b_sql = "
        SELECT b.*
        FROM budgets b 
        WHERE b.user_id = :uid 
          AND (b.month_year = :bmonth OR b.month_year = '' OR b.month_year IS NULL)
    ";
    $b_params = [':uid' => $user_id, ':bmonth' => $current_month];
    if ($filter_period !== 'all') {
        $b_sql .= " AND COALESCE(NULLIF(b.period, ''), 'monthly') = :fperiod";
        $b_params[':fperiod'] = $filter_period;
    }
    $b_sql .= " ORDER BY b.target_amount DESC";

    $b_stmt = $pdo->prepare($b_sql);
    $b_stmt->execute($b_params);
    $budget_rows = $b_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Prepare exact per-period category spend lookup statement
    $cat_spend_stmt = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0) AS total_spent
        FROM transactions
        WHERE user_id = :uid
          AND type = 'expense'
          AND LOWER(TRIM(category)) = LOWER(TRIM(:cat))
          AND DATE(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) BETWEEN :start_dt AND :end_dt
    ");

    $period_badges = [
        'monthly' => '1M',
        'quarterly' => '3M',
        'half_yearly' => '6M',
        'yearly' => '12M'
    ];

    $total_budget_limit = 0;
    $budget_list = [];
    $budget_alerts = [];
    $budget_warnings = [];

    foreach ($budget_rows as $b) {
        $cat = $b['category'];
        $target_amount = floatval($b['target_amount']);
        $p_key = !empty($b['period']) ? $b['period'] : 'monthly';
        $range_key = ($filter_period === 'all') ? $p_key : $filter_period;
        $p_range = xpenz_get_period_range($range_key);

        $cat_spend_stmt->execute([
            ':uid' => $user_id,
            ':cat' => $cat,
            ':start_dt' => $p_range['start'],
            ':end_dt' => $p_range['end']
        ]);
        $spent = floatval($cat_spend_stmt->fetch()['total_spent'] ?? 0);
        $total_budget_limit += $target_amount;

        $raw_pct = ($target_amount > 0) ? (int)round(($spent / $target_amount) * 100) : 0;
        $pct = min(100, max(0, $raw_pct));
        $health_col = get_health_color($raw_pct);
        $remaining = $target_amount - $spent;

        $budget_list[] = [
            'id' => (int)$b['id'],
            'category' => $cat,
            'target_amount' => $target_amount,
            'period' => $p_key,
            'p_label' => $period_badges[$p_key] ?? '1M',
            'p_title' => ucfirst(str_replace('_', ' ', $p_key)),
            'period_window' => $p_range['label'],
            'spent' => $spent,
            'remaining' => $remaining,
            'over_amount' => ($remaining < 0) ? abs($remaining) : 0.0,
            'pct' => $pct,
            'raw_pct' => $raw_pct,
            'health_col' => $health_col,
            'icon' => get_cat_icon($cat, $category_icons)
        ];

        if ($target_amount > 0) {
            if ($raw_pct >= 100) {
                $budget_alerts[] = [
                    'category' => $cat,
                    'over_amount' => max(0, $spent - $target_amount),
                    'spent' => $spent,
                    'target_amount' => $target_amount,
                    'pct' => $raw_pct
                ];
            } elseif ($raw_pct >= 75) {
                $budget_warnings[] = [
                    'category' => $cat,
                    'spent' => $spent,
                    'target_amount' => $target_amount,
                    'raw_pct' => $raw_pct
                ];
            }
        }
    }

    $effective_budget = ($total_budget_limit > 0) ? $total_budget_limit : $user_monthly_cap;
    $remaining_budget = $effective_budget - $total_expense;
    $net_balance = $total_income - $total_expense;
    $overall_raw_pct = ($effective_budget > 0) ? (int)round(($total_expense / $effective_budget) * 100) : 0;
    $overall_pct = min(100, max(0, $overall_raw_pct));

    $radius = 65;
    $circumference = 2 * M_PI * $radius;
    $dashoffset = $circumference - ($circumference * ($overall_pct / 100));
    $ring_color = get_health_color($overall_raw_pct);

    $trend_stmt = $pdo->prepare("
        SELECT DATE_FORMAT(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at), '%Y-%m') as ym,
               COALESCE(SUM(amount), 0) as total_exp
        FROM transactions
        WHERE user_id = :uid AND type = 'expense'
        GROUP BY ym
    ");
    $trend_stmt->execute([':uid' => $user_id]);
    $trend_map = [];
    foreach ($trend_stmt->fetchAll(PDO::FETCH_ASSOC) as $tr) {
        $trend_map[$tr['ym']] = floatval($tr['total_exp']);
    }

    $trend_bars = [];
    $trend_values = [];
    for ($offset = -4; $offset <= 1; $offset++) {
        $time = strtotime("$offset month");
        $ym = date('Y-m', $time);
        $label = date('M', $time);
        $val = $trend_map[$ym] ?? 0;
        $trend_values[] = $val;
        $trend_bars[] = [
            'ym' => $ym,
            'label' => $label,
            'amount' => $val,
            'is_current' => ($ym === $current_month)
        ];
    }
    $trend_max = max(1, max($trend_values));
    foreach ($trend_bars as &$bar) {
        $bar['height_pct'] = ($trend_max > 0) ? max(8, round(($bar['amount'] / $trend_max) * 100)) : 8;
    }
    unset($bar);

    return [
        'filter_period' => $filter_period,
        'period_label' => ($filter_period === 'all') ? ($display_month ?? date('F Y')) : $overview_range['label'],
        'total_income' => $total_income,
        'total_expense' => $total_expense,
        'expenses' => $expenses,
        'top_expenses' => $top_expenses,
        'top_expenses_display' => $top_expenses_display,
        'budget_list' => $budget_list,
        'budget_alerts' => $budget_alerts,
        'budget_warnings' => $budget_warnings,
        'effective_budget' => $effective_budget,
        'remaining_budget' => $remaining_budget,
        'net_balance' => $net_balance,
        'overall_pct' => $overall_pct,
        'overall_raw_pct' => $overall_raw_pct,
        'radius' => $radius,
        'circumference' => $circumference,
        'dashoffset' => $dashoffset,
        'ring_color' => $ring_color,
        'trend_bars' => $trend_bars,
    ];
}

// --- 2. Fetch User Profile for Header Initials ---
$user_stmt = $pdo->prepare("SELECT name, email, monthly_budget FROM users WHERE id = :user_id");
$user_stmt->execute([':user_id' => $user_id]);
$user = $user_stmt->fetch();
$user_name = !empty($user['name']) ? $user['name'] : 'User';
$user_email = !empty($user['email']) ? $user['email'] : 'user@xpenz.com';
$user_monthly_cap = floatval($user['monthly_budget'] ?? 0);

$selected_period = trim($_POST['filter_period'] ?? ($_GET['filter_period'] ?? 'all'));
if (!in_array($selected_period, ['all', 'monthly', 'quarterly', 'half_yearly', 'yearly'], true)) {
    $selected_period = 'all';
}

// --- 1. POST Actions: Save Budget & Delete Budget ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_budget') {
        $budget_id = intval($_POST['budget_id'] ?? 0);
        $category = xpenz_sanitize_text($_POST['category'] ?? '');
        $target_amount = floatval($_POST['target_amount'] ?? 0);
        $period = trim($_POST['period'] ?? 'monthly');
        if (!in_array($period, ['monthly', 'quarterly', 'half_yearly', 'yearly'])) {
            $period = 'monthly';
        }
        $month_year = trim($_POST['month_year'] ?? $current_month);

        if (xpenz_has_dangerous_chars($category)) {
            $err_msg = "Category contains disallowed special characters (< > { } [ ] ; $ = \\ /).";
            if (xpenz_is_ajax()) {
                xpenz_json_response(['status' => 'error', 'message' => $err_msg], 400);
            }
            $_SESSION['msg'] = $err_msg;
            $_SESSION['msg_type'] = "danger";
            header("Location: budget.php");
            exit();
        }

        if (!empty($category) && $target_amount > 0) {
            $existing = null;
            if ($budget_id > 0) {
                $chk_id = $pdo->prepare("SELECT id FROM budgets WHERE id = :id AND user_id = :uid");
                $chk_id->execute([':id' => $budget_id, ':uid' => $user_id]);
                $existing = $chk_id->fetch();
            }
            if (!$existing) {
                $chk = $pdo->prepare("SELECT id FROM budgets WHERE user_id = :uid AND LOWER(TRIM(category)) = LOWER(TRIM(:cat)) AND COALESCE(NULLIF(period, ''), 'monthly') = :period AND (month_year = :my OR month_year = '' OR month_year IS NULL)");
                $chk->execute([':uid' => $user_id, ':cat' => $category, ':period' => $period, ':my' => $month_year]);
                $existing = $chk->fetch();
            }

            if ($existing) {
                $up = $pdo->prepare("UPDATE budgets SET category = :cat, target_amount = :amt, period = :period, month_year = :my WHERE id = :id AND user_id = :uid");
                $up->execute([':cat' => $category, ':amt' => $target_amount, ':period' => $period, ':my' => $month_year, ':id' => $existing['id'], ':uid' => $user_id]);
                $resp_msg = "Target budget for {$category} updated to ₹" . number_format($target_amount, 2);
            } else {
                $ins = $pdo->prepare("INSERT INTO budgets (user_id, category, target_amount, period, month_year) VALUES (:uid, :cat, :amt, :period, :my)");
                $ins->execute([':uid' => $user_id, ':cat' => $category, ':amt' => $target_amount, ':period' => $period, ':my' => $month_year]);
                $resp_msg = "Budget limit for {$category} set successfully!";
            }

            if (xpenz_is_ajax()) {
                $payload = xpenz_build_budget_payload($pdo, $user_id, $current_month, $user_monthly_cap, $category_icons, $selected_period);
                xpenz_json_response(['status' => 'success', 'message' => $resp_msg, 'data' => $payload]);
            }

            $_SESSION['msg'] = htmlspecialchars($resp_msg);
            $_SESSION['msg_type'] = "success";
        } else {
            $err_msg = "Please provide a valid category and budget amount greater than 0.";
            if (xpenz_is_ajax()) {
                xpenz_json_response(['status' => 'error', 'message' => $err_msg], 400);
            }
            $_SESSION['msg'] = $err_msg;
            $_SESSION['msg_type'] = "danger";
        }
        header("Location: budget.php?filter_period=" . urlencode($selected_period));
        exit();
    }

    if ($_POST['action'] === 'delete_budget') {
        $b_id = intval($_POST['budget_id'] ?? 0);
        if ($b_id > 0) {
            $del = $pdo->prepare("DELETE FROM budgets WHERE id = :id AND user_id = :uid");
            $del->execute([':id' => $b_id, ':uid' => $user_id]);
            $resp_msg = "Category budget target removed successfully.";
            if (xpenz_is_ajax()) {
                $payload = xpenz_build_budget_payload($pdo, $user_id, $current_month, $user_monthly_cap, $category_icons, $selected_period);
                xpenz_json_response(['status' => 'success', 'message' => $resp_msg, 'data' => $payload]);
            }
            $_SESSION['msg'] = $resp_msg;
            $_SESSION['msg_type'] = "info";
        } elseif (xpenz_is_ajax()) {
            xpenz_json_response(['status' => 'error', 'message' => 'Invalid budget ID.'], 400);
        }
        header("Location: budget.php?filter_period=" . urlencode($selected_period));
        exit();
    }
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'data') {
    $payload = xpenz_build_budget_payload($pdo, $user_id, $current_month, $user_monthly_cap, $category_icons, $selected_period);
    xpenz_json_response(['status' => 'success', 'data' => $payload]);
}

$words = explode(' ', trim($user_name));
$initials = count($words) >= 2
    ? strtoupper(substr($words[0], 0, 1) . substr($words[count($words) - 1], 0, 1))
    : strtoupper(substr($user_name, 0, 2));

$budget_payload = xpenz_build_budget_payload($pdo, $user_id, $current_month, $user_monthly_cap, $category_icons, $selected_period);
$period_label = $budget_payload['period_label'];
$total_income = $budget_payload['total_income'];
$total_expense = $budget_payload['total_expense'];
$expenses = $budget_payload['expenses'];
$top_expenses = $budget_payload['top_expenses'];
$top_expenses_display = $budget_payload['top_expenses_display'];
$budget_list = $budget_payload['budget_list'];
$budget_alerts = $budget_payload['budget_alerts'];
$budget_warnings = $budget_payload['budget_warnings'];
$effective_budget = $budget_payload['effective_budget'];
$remaining_budget = $budget_payload['remaining_budget'];
$net_balance = $budget_payload['net_balance'];
$overall_pct = $budget_payload['overall_pct'];
$overall_raw_pct = $budget_payload['overall_raw_pct'];
$radius = $budget_payload['radius'];
$circumference = $budget_payload['circumference'];
$dashoffset = $budget_payload['dashoffset'];
$ring_color = $budget_payload['ring_color'];
$trend_bars = $budget_payload['trend_bars'];

$active_page = 'budget';
$is_root = false;

$flash_msg = $_SESSION['msg'] ?? null;
$flash_msg_type = $_SESSION['msg_type'] ?? 'info';
if ($flash_msg !== null) {
    unset($_SESSION['msg'], $_SESSION['msg_type']);
}
