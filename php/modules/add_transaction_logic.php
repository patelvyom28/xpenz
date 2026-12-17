<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../../config/session.php';
date_default_timezone_set('Asia/Kolkata');
require_once __DIR__ . '/../../config/db.php';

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
$type = isset($_GET['type']) && $_GET['type'] === 'income' ? 'income' : 'expense';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_type = isset($_POST['type']) && $_POST['type'] === 'income' ? 'income' : $type;
    $description = xpenz_sanitize_text($_POST['description'] ?? '');
    $category = xpenz_sanitize_text($_POST['category'] ?? '');
    $payment_method = xpenz_sanitize_text($_POST['payment_method'] ?? 'online');
    $amount = floatval($_POST['amount'] ?? 0);
    $notes = xpenz_sanitize_text($_POST['notes'] ?? '');
    $raw_date = trim($_POST['custom_date'] ?? $_POST['created_at'] ?? date('Y-m-d'));

    if (!is_valid_date_4digit($raw_date)) {
        $error = "Invalid Date! Please select a valid date with a 4-digit year (e.g., 2026).";
        if (xpenz_is_ajax()) {
            xpenz_json_response(['status' => 'error', 'message' => $error], 400);
        }
        $_SESSION['msg'] = $error;
        $_SESSION['msg_type'] = "danger";
    } elseif (xpenz_has_dangerous_chars($description) || xpenz_has_dangerous_chars($category) || xpenz_has_dangerous_chars($notes)) {
        $error = "Special characters (< > { } [ ] ; $ = \\ /) are not allowed.";
        if (xpenz_is_ajax()) {
            xpenz_json_response(['status' => 'error', 'message' => $error], 400);
        }
        $_SESSION['msg'] = $error;
        $_SESSION['msg_type'] = "danger";
    } elseif (!empty($description) && !empty($category) && $amount > 0) {
        $custom_date = substr($raw_date, 0, 10) . ' ' . date('H:i:s');
        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, description, category, payment_method, type, amount, notes, created_at) VALUES (:user_id, :desc, :cat, :method, :type, :amt, :notes, :created_at)");
        $stmt->execute([
            ':user_id' => $user_id,
            ':desc' => $description,
            ':cat' => $category,
            ':method' => $payment_method,
            ':type' => $post_type,
            ':amt' => $amount,
            ':notes' => $notes,
            ':created_at' => $custom_date
        ]);

        $success_msg = ucfirst($post_type) . " recorded successfully!";
        if (xpenz_is_ajax()) {
            xpenz_json_response([
                'status' => 'success',
                'message' => $success_msg,
                'id' => (int)$pdo->lastInsertId()
            ]);
        }

        $_SESSION['msg'] = $success_msg;
        $_SESSION['msg_type'] = "success";
        header("Location: ../home.php");
        exit();
    } else {
        $error = "Please fill all required fields correctly.";
        if (xpenz_is_ajax()) {
            xpenz_json_response(['status' => 'error', 'message' => $error], 400);
        }
    }
}
