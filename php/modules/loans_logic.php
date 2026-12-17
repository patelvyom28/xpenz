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
$error = '';
$success = '';

function xpenz_fetch_loans(PDO $pdo, int $user_id, string $filter_type = ''): array {
    $query = "SELECT * FROM loans_insurance WHERE user_id = :user_id";
    $params = [':user_id' => $user_id];

    if (!empty($filter_type)) {
        $query .= " AND type = :type";
        $params[':type'] = $filter_type;
    }
    $query .= " ORDER BY due_day ASC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as &$item) {
        $item['remaining'] = max(0, floatval($item['total_amount']) - floatval($item['paid_amount']));
    }
    unset($item);
    return $items;
}

// Fetch User Profile Data
$user_stmt = $pdo->prepare("SELECT name, email, monthly_budget FROM users WHERE id = :user_id");
$user_stmt->execute([':user_id' => $user_id]);
$user = $user_stmt->fetch();
$user_name = !empty($user['name']) ? $user['name'] : 'User';
$user_email = !empty($user['email']) ? $user['email'] : 'user@xpenz.com';

$words = explode(' ', trim($user_name));
$initials = count($words) >= 2
    ? strtoupper(substr($words[0], 0, 1) . substr($words[count($words) - 1], 0, 1))
    : strtoupper(substr($user_name, 0, 2));

$active_filter = trim($_POST['filter_type'] ?? ($_GET['filter_type'] ?? ''));

// Delete Record (POST for AJAX, GET fallback)
$delete_loan_id = $_POST['delete_id'] ?? ($_GET['delete_id'] ?? null);
if ($delete_loan_id !== null && ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['delete_id']))) {
    $del_id = intval($delete_loan_id);
    $del_stmt = $pdo->prepare("DELETE FROM loans_insurance WHERE id = :id AND user_id = :user_id");
    $del_stmt->execute([':id' => $del_id, ':user_id' => $user_id]);
    if (xpenz_is_ajax()) {
        xpenz_json_response([
            'status' => 'success',
            'message' => 'Record deleted successfully!',
            'items' => xpenz_fetch_loans($pdo, $user_id, $active_filter)
        ]);
    }
    $_SESSION['msg'] = "Record deleted successfully!";
    $_SESSION['msg_type'] = "success";
    header("Location: loans.php");
    exit();
}

// Add New Loan/Insurance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_portfolio'])) {
    $title = xpenz_sanitize_text($_POST['title'] ?? '');
    $type = trim($_POST['type'] ?? 'loan');
    $total_amount = floatval($_POST['total_amount'] ?? 0);
    $monthly_installment = floatval($_POST['monthly_installment'] ?? 0);
    $due_day = intval($_POST['due_day'] ?? 0);
    $lender_provider = xpenz_sanitize_text($_POST['lender_provider'] ?? '');

    if (empty($title) || $total_amount <= 0 || $monthly_installment <= 0 || $due_day < 1 || $due_day > 31) {
        $error = "Please fill in all required fields.";
    } elseif (xpenz_has_dangerous_chars($title) || xpenz_has_dangerous_chars($lender_provider)) {
        $error = "Special characters (< > { } [ ] ; $ = \\ /) are not allowed.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO loans_insurance (user_id, title, type, total_amount, paid_amount, monthly_installment, due_day, lender_provider) VALUES (:user_id, :title, :type, :total_amount, 0.00, :monthly_installment, :due_day, :lender_provider)");
        $stmt->execute([
            ':user_id' => $user_id,
            ':title' => $title,
            ':type' => $type,
            ':total_amount' => $total_amount,
            ':monthly_installment' => $monthly_installment,
            ':due_day' => $due_day,
            ':lender_provider' => $lender_provider
        ]);
        $success = "Portfolio item added successfully!";
    }

    if (xpenz_is_ajax()) {
        if ($error !== '') {
            xpenz_json_response(['status' => 'error', 'message' => $error], 400);
        }
        xpenz_json_response([
            'status' => 'success',
            'message' => $success,
            'items' => xpenz_fetch_loans($pdo, $user_id, $active_filter)
        ]);
    }
}

// Filter Variable
$filter_type = isset($_GET['filter_type']) ? trim($_GET['filter_type']) : '';
$items = xpenz_fetch_loans($pdo, $user_id, $filter_type);

if (isset($_GET['ajax']) && $_GET['ajax'] === 'list') {
    xpenz_json_response([
        'status' => 'success',
        'items' => $items
    ]);
}

$flash_msg = $_SESSION['msg'] ?? null;
$flash_msg_type = $_SESSION['msg_type'] ?? 'success';
if ($flash_msg !== null) {
    unset($_SESSION['msg'], $_SESSION['msg_type']);
}
