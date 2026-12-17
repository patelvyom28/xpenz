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

function xpenz_fetch_subscriptions(PDO $pdo, int $user_id): array {
    $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE user_id = :user_id ORDER BY due_date ASC");
    $stmt->execute([':user_id' => $user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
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

// Delete Subscription Logic (POST for AJAX, GET fallback)
$delete_sub_id = $_POST['delete_id'] ?? ($_GET['delete_id'] ?? null);
if ($delete_sub_id !== null && ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['delete_id']))) {
    $delete_id = intval($delete_sub_id);
    $del_stmt = $pdo->prepare("DELETE FROM subscriptions WHERE id = :id AND user_id = :user_id");
    $del_stmt->execute([':id' => $delete_id, ':user_id' => $user_id]);

    if (xpenz_is_ajax()) {
        xpenz_json_response([
            'status' => 'success',
            'message' => 'Subscription removed successfully!',
            'subscriptions' => xpenz_fetch_subscriptions($pdo, $user_id)
        ]);
    }

    $_SESSION['msg'] = "Subscription removed successfully!";
    $_SESSION['msg_type'] = "success";
    header("Location: subscriptions.php");
    exit();
}

// Add New Subscription Logic with Auto Expense Sync
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_sub'])) {
    $title = xpenz_sanitize_text($_POST['title'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $billing_cycle = xpenz_sanitize_text($_POST['billing_cycle'] ?? 'monthly');
    $due_date = trim($_POST['due_date'] ?? '');
    $category = xpenz_sanitize_text($_POST['category'] ?? 'Entertainment');

    if (empty($title) || $amount <= 0 || empty($due_date)) {
        $error = "Please fill in all required fields.";
    } elseif (xpenz_has_dangerous_chars($title) || xpenz_has_dangerous_chars($category)) {
        $error = "Special characters (< > { } [ ] ; $ = \\ /) are not allowed.";
    } elseif (!is_valid_date_4digit($due_date)) {
        $error = "Invalid Due Date! Please select a valid date with a 4-digit year (e.g., 2026).";
    } else {
        $stmt = $pdo->prepare("INSERT INTO subscriptions (user_id, title, amount, billing_cycle, due_date, next_due_date, category) VALUES (:user_id, :title, :amount, :billing_cycle, :due_date, :next_due_date, :category)");
        $stmt->execute([
            ':user_id' => $user_id,
            ':title' => $title,
            ':amount' => $amount,
            ':billing_cycle' => $billing_cycle,
            ':due_date' => $due_date,
            ':next_due_date' => $due_date,
            ':category' => $category
        ]);

        $t_stmt = $pdo->prepare("INSERT INTO transactions (user_id, description, amount, category, type) VALUES (:user_id, :desc, :amount, :category, 'expense')");
        $t_stmt->execute([
            ':user_id' => $user_id,
            ':desc' => 'Subscription: ' . $title,
            ':amount' => $amount,
            ':category' => $category
        ]);

        $success = "Subscription added and synced with main expenses!";
    }

    if (xpenz_is_ajax()) {
        if ($error !== '') {
            xpenz_json_response(['status' => 'error', 'message' => $error], 400);
        }
        xpenz_json_response([
            'status' => 'success',
            'message' => $success,
            'subscriptions' => xpenz_fetch_subscriptions($pdo, $user_id)
        ]);
    }
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'list') {
    xpenz_json_response([
        'status' => 'success',
        'subscriptions' => xpenz_fetch_subscriptions($pdo, $user_id)
    ]);
}

// Fetch User Subscriptions
$subscriptions = xpenz_fetch_subscriptions($pdo, $user_id);

$flash_msg = $_SESSION['msg'] ?? null;
$flash_msg_type = $_SESSION['msg_type'] ?? 'success';
if ($flash_msg !== null) {
    unset($_SESSION['msg'], $_SESSION['msg_type']);
}
