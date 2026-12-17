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

function xpenz_fetch_transactions_data(PDO $pdo, int $user_id, array $source): array {
    $search = isset($source['search']) ? trim($source['search']) : '';
    $type_filter = isset($source['type']) ? trim($source['type']) : '';
    $category_filter = isset($source['category']) ? trim($source['category']) : '';
    $start_date = isset($source['start_date']) ? trim($source['start_date']) : '';
    $end_date = isset($source['end_date']) ? trim($source['end_date']) : '';

    if (!empty($start_date) && !is_valid_date_4digit($start_date)) {
        $start_date = '';
    }
    if (!empty($end_date) && !is_valid_date_4digit($end_date)) {
        $end_date = '';
    }

    $query = "SELECT * FROM transactions WHERE user_id = :user_id";
    $params = [':user_id' => $user_id];

    if (!empty($search)) {
        $query .= " AND description LIKE :search";
        $params[':search'] = "%$search%";
    }
    if (!empty($type_filter)) {
        $query .= " AND type = :type";
        $params[':type'] = $type_filter;
    }
    if (!empty($category_filter)) {
        $query .= " AND category = :category";
        $params[':category'] = $category_filter;
    }
    if (!empty($start_date) && !empty($end_date)) {
        $query .= " AND DATE(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) BETWEEN :start_date AND :end_date";
        $params[':start_date'] = $start_date;
        $params[':end_date'] = $end_date;
    } elseif (!empty($start_date)) {
        $query .= " AND DATE(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) >= :start_date";
        $params[':start_date'] = $start_date;
    } elseif (!empty($end_date)) {
        $query .= " AND DATE(COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at)) <= :end_date";
        $params[':end_date'] = $end_date;
    }

    $query .= " ORDER BY COALESCE(NULLIF(transaction_date, '0000-00-00'), created_at) DESC, id DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $cat_stmt = $pdo->prepare("SELECT DISTINCT category FROM transactions WHERE user_id = :user_id ORDER BY category ASC");
    $cat_stmt->execute([':user_id' => $user_id]);
    $categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

    return [
        'search' => $search,
        'type_filter' => $type_filter,
        'category_filter' => $category_filter,
        'start_date' => $start_date,
        'end_date' => $end_date,
        'transactions' => $transactions,
        'categories' => $categories,
    ];
}

// Handle Inline Transaction Update from Popup Modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_transaction_modal'])) {
    $trans_id = intval($_POST['trans_id'] ?? 0);
    $type = trim($_POST['type'] ?? 'expense');
    $description = xpenz_sanitize_text($_POST['description'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $category = xpenz_sanitize_text($_POST['category'] ?? '');
    $payment_method = xpenz_sanitize_text($_POST['payment_method'] ?? 'online');

    $raw_date = !empty($_POST['transaction_date']) ? trim($_POST['transaction_date']) : (!empty($_POST['created_at']) ? trim($_POST['created_at']) : date('Y-m-d'));

    if (!is_valid_date_4digit($raw_date)) {
        $err = "Invalid Date! Please select a valid date with a 4-digit year (e.g., 2026).";
        if (xpenz_is_ajax()) {
            xpenz_json_response(['status' => 'error', 'message' => $err], 400);
        }
        $_SESSION['msg'] = $err;
        $_SESSION['msg_type'] = "danger";
        header("Location: transactions.php");
        exit();
    }

    if (xpenz_has_dangerous_chars($description) || xpenz_has_dangerous_chars($category)) {
        $err = "Special characters (< > { } [ ] ; $ = \\ /) are not allowed.";
        if (xpenz_is_ajax()) {
            xpenz_json_response(['status' => 'error', 'message' => $err], 400);
        }
        $_SESSION['msg'] = $err;
        $_SESSION['msg_type'] = "danger";
        header("Location: transactions.php");
        exit();
    }

    $transaction_date = substr($raw_date, 0, 10);
    $created_at = $transaction_date . ' ' . date('H:i:s');

    if (empty($description) || $amount <= 0 || empty($category)) {
        $err = "Please fill in all required fields correctly.";
        if (xpenz_is_ajax()) {
            xpenz_json_response(['status' => 'error', 'message' => $err], 400);
        }
        $_SESSION['msg'] = $err;
        $_SESSION['msg_type'] = "danger";
    } else {
        $up_t = $pdo->prepare("UPDATE transactions SET type = :type, description = :desc, amount = :amt, category = :cat, payment_method = :pm, transaction_date = :trans_date, created_at = :cdt WHERE id = :id AND user_id = :uid");
        $up_t->execute([
            ':type' => $type,
            ':desc' => $description,
            ':amt' => $amount,
            ':cat' => $category,
            ':pm' => $payment_method,
            ':trans_date' => $transaction_date,
            ':cdt' => $created_at,
            ':id' => $trans_id,
            ':uid' => $user_id
        ]);

        if (xpenz_is_ajax()) {
            $filter_src = [
                'search' => $_POST['filter_search'] ?? ($_GET['search'] ?? ''),
                'type' => $_POST['filter_type'] ?? ($_GET['type'] ?? ''),
                'category' => $_POST['filter_category'] ?? ($_GET['category'] ?? ''),
                'start_date' => $_POST['filter_start_date'] ?? ($_GET['start_date'] ?? ''),
                'end_date' => $_POST['filter_end_date'] ?? ($_GET['end_date'] ?? ''),
            ];
            $list = xpenz_fetch_transactions_data($pdo, $user_id, $filter_src);
            xpenz_json_response([
                'status' => 'success',
                'message' => 'Transaction updated successfully!',
                'transactions' => $list['transactions'],
                'categories' => $list['categories']
            ]);
        }

        $_SESSION['msg'] = "Transaction updated successfully!";
        $_SESSION['msg_type'] = "success";
    }
    header("Location: transactions.php");
    exit();
}

// Delete Record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = intval($_POST['delete_id']);
    $del_stmt = $pdo->prepare("DELETE FROM transactions WHERE id = :id AND user_id = :user_id");
    $del_stmt->execute([':id' => $del_id, ':user_id' => $user_id]);

    if (xpenz_is_ajax()) {
        $filter_src = [
            'search' => $_POST['filter_search'] ?? ($_GET['search'] ?? ''),
            'type' => $_POST['filter_type'] ?? ($_GET['type'] ?? ''),
            'category' => $_POST['filter_category'] ?? ($_GET['category'] ?? ''),
            'start_date' => $_POST['filter_start_date'] ?? ($_GET['start_date'] ?? ''),
            'end_date' => $_POST['filter_end_date'] ?? ($_GET['end_date'] ?? ''),
        ];
        $list = xpenz_fetch_transactions_data($pdo, $user_id, $filter_src);
        xpenz_json_response([
            'status' => 'success',
            'message' => 'Transaction deleted successfully!',
            'transactions' => $list['transactions'],
            'categories' => $list['categories']
        ]);
    }

    $_SESSION['msg'] = "Transaction deleted successfully!";
    $_SESSION['msg_type'] = "success";
    header("Location: transactions.php");
    exit();
}

// AJAX Live List / Filter Endpoint
if (isset($_GET['ajax']) && $_GET['ajax'] === 'list') {
    $list = xpenz_fetch_transactions_data($pdo, $user_id, $_GET);
    xpenz_json_response([
        'status' => 'success',
        'transactions' => $list['transactions'],
        'categories' => $list['categories']
    ]);
}

// Fetch User Profile Initials & Details
$user_stmt = $pdo->prepare("SELECT name, email, monthly_budget FROM users WHERE id = :user_id");
$user_stmt->execute([':user_id' => $user_id]);
$user = $user_stmt->fetch();
$user_name = !empty($user['name']) ? $user['name'] : 'User';
$user_email = !empty($user['email']) ? $user['email'] : 'user@xpenz.com';

$words = explode(' ', trim($user_name));
$initials = count($words) >= 2
    ? strtoupper(substr($words[0], 0, 1) . substr($words[count($words) - 1], 0, 1))
    : strtoupper(substr($user_name, 0, 2));

$list_data = xpenz_fetch_transactions_data($pdo, $user_id, $_GET);
$search = $list_data['search'];
$type_filter = $list_data['type_filter'];
$category_filter = $list_data['category_filter'];
$start_date = $list_data['start_date'];
$end_date = $list_data['end_date'];
$transactions = $list_data['transactions'];
$categories = $list_data['categories'];

$flash_msg = $_SESSION['msg'] ?? null;
$flash_msg_type = $_SESSION['msg_type'] ?? 'success';
if ($flash_msg !== null) {
    unset($_SESSION['msg'], $_SESSION['msg_type']);
}
