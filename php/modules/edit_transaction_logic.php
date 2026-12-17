<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../../config/session.php';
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
$id = $_GET['id'] ?? ($_POST['id'] ?? null);

if (!$id) {
    if (xpenz_is_ajax()) {
        xpenz_json_response(['status' => 'error', 'message' => 'Missing transaction ID.'], 400);
    }
    header("Location: transactions.php");
    exit();
}

// Fetch existing data
$stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = :id AND user_id = :user_id");
$stmt->execute([':id' => $id, ':user_id' => $user_id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    if (xpenz_is_ajax()) {
        xpenz_json_response(['status' => 'error', 'message' => 'Transaction not found.'], 404);
    }
    header("Location: transactions.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = xpenz_sanitize_text($_POST['description'] ?? $_POST['title'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $category = xpenz_sanitize_text($_POST['category'] ?? '');
    $type = trim($_POST['type'] ?? 'expense');

    $payment_method = xpenz_sanitize_text($_POST['payment_method'] ?? 'online');
    $raw_date = !empty($_POST['transaction_date']) ? trim($_POST['transaction_date']) : (!empty($_POST['created_at']) ? trim($_POST['created_at']) : date('Y-m-d'));

    if (!is_valid_date_4digit($raw_date)) {
        $error = "Invalid Date! Please select a valid date with a 4-digit year (e.g., 2026).";
    } elseif (xpenz_has_dangerous_chars($description) || xpenz_has_dangerous_chars($category)) {
        $error = "Special characters (< > { } [ ] ; $ = \\ /) are not allowed.";
    } elseif (empty($description) || $amount <= 0 || empty($category)) {
        $error = "Please fill in all required fields correctly.";
    } else {
        $trans_date = substr($raw_date, 0, 10);
        try {
            $time_part = !empty($transaction['created_at']) ? date('H:i:s', strtotime($transaction['created_at'])) : date('H:i:s');
            $full_datetime = $trans_date . ' ' . $time_part;

            $update_stmt = $pdo->prepare("UPDATE transactions SET description = :desc, amount = :amount, category = :category, type = :type, payment_method = :payment, transaction_date = :trans_date, created_at = :created_at WHERE id = :id AND user_id = :user_id");

            $update_stmt->execute([
                ':desc' => $description,
                ':amount' => $amount,
                ':category' => $category,
                ':type' => $type,
                ':payment' => $payment_method,
                ':trans_date' => $trans_date,
                ':created_at' => $full_datetime,
                ':id' => $id,
                ':user_id' => $user_id
            ]);

            if (xpenz_is_ajax()) {
                xpenz_json_response([
                    'status' => 'success',
                    'message' => 'Transaction updated successfully!',
                    'redirect' => 'transactions.php'
                ]);
            }

            $_SESSION['msg'] = "Transaction updated successfully!";
            $_SESSION['msg_type'] = "success";
            header("Location: transactions.php");
            exit();
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }

    if (xpenz_is_ajax() && $error !== '') {
        xpenz_json_response(['status' => 'error', 'message' => $error], 400);
    }
}

$standard_cats = ['Food & Snacks', 'Bills & Utilities', 'Grocery', 'Shopping', 'Entertainment', 'Transport', 'Healthcare', 'EMI & Loans', 'Education', 'Rent', 'Other Expense', 'Salary', 'Freelance', 'Investments', 'Savings'];
$curr_cat = $transaction['category'];
$raw_trans_date = (!empty($transaction['transaction_date']) && $transaction['transaction_date'] !== '0000-00-00')
    ? $transaction['transaction_date']
    : ($transaction['created_at'] ?? 'now');
$formatted_trans_date = date('Y-m-d', strtotime($raw_trans_date));
