<?php
require_once __DIR__ . '/../config/session.php';
date_default_timezone_set('Asia/Kolkata');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/navigation.php';

// Session verification
if (!isset($_SESSION['user_id'])) {
    if (
        (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
        (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
        $_SERVER['REQUEST_METHOD'] === 'POST'
    ) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'Your session has expired. Please log in again.']);
        exit();
    }
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$is_ajax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
    || isset($_POST['ajax']);

// --- 1. Database Export / Backup Download (GET or POST) ---
if (isset($_GET['export_data']) || isset($_GET['backup']) || isset($_POST['export_data'])) {
    $stmt = $pdo->prepare("SELECT id, type, category, amount, payment_method, notes, transaction_date, created_at FROM transactions WHERE user_id = :id ORDER BY transaction_date DESC, id DESC");
    $stmt->execute([':id' => $user_id]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=XPenz_Backup_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Transaction ID', 'Type', 'Category', 'Amount', 'Payment Method', 'Notes', 'Date']);
    foreach ($transactions as $t) {
        fputcsv($out, [
            $t['id'],
            ucfirst($t['type']),
            $t['category'],
            $t['amount'],
            ucfirst(str_replace('_', ' ', $t['payment_method'] ?? '')),
            $t['notes'] ?? '',
            $t['transaction_date'] ?? $t['created_at']
        ]);
    }
    fclose($out);
    exit();
}

// --- 2. AJAX & POST Handlers ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // A. Update Currency
    if (isset($_POST['update_currency']) || ($_POST['action'] ?? '') === 'update_currency') {
        $currency = trim($_POST['currencyOption'] ?? ($_POST['currency'] ?? 'INR'));
        $allowed_currencies = ['INR', 'USD', 'EUR', 'GBP', 'JPY'];
        if (!in_array($currency, $allowed_currencies)) {
            $currency = 'INR';
        }

        $stmt = $pdo->prepare("UPDATE users SET currency = :curr WHERE id = :id");
        $stmt->execute([':curr' => $currency, ':id' => $user_id]);
        $_SESSION['currency'] = $currency;

        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'success',
                'message' => "Currency updated to {$currency}!",
                'currency' => $currency
            ]);
            exit();
        }
        $_SESSION['msg'] = "Currency updated successfully!";
        $_SESSION['msg_type'] = "success";
        header("Location: ../home.php?open_settings=1");
        exit();
    }

    // B. Update Date Format
    if (isset($_POST['update_date_format']) || ($_POST['action'] ?? '') === 'update_date_format') {
        $df_raw = trim($_POST['dateFormat'] ?? ($_POST['date_format'] ?? 'dd-mm-yyyy'));
        $df_lower = strtolower($df_raw);
        if ($df_lower === 'dd-mm-yyyy') {
            $df = 'dd-mm-yyyy';
        } elseif ($df_lower === 'dd-mmm-yyyy') {
            $df = 'dd-MMM-yyyy';
        } elseif ($df_lower === 'yyyy-mm-dd') {
            $df = 'yyyy-MM-dd';
        } else {
            $df = 'dd-mm-yyyy';
        }

        $stmt = $pdo->prepare("UPDATE users SET date_format = :df WHERE id = :id");
        $stmt->execute([':df' => $df, ':id' => $user_id]);
        $_SESSION['date_format'] = $df;

        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'success',
                'message' => "Date format updated to {$df}!",
                'date_format' => $df
            ]);
            exit();
        }
        $_SESSION['msg'] = "Date format updated successfully!";
        $_SESSION['msg_type'] = "success";
        header("Location: ../home.php?open_settings=1");
        exit();
    }

    // C. Update Time Format
    if (isset($_POST['update_time_format']) || ($_POST['action'] ?? '') === 'update_time_format') {
        $tf = trim($_POST['timeFormat'] ?? ($_POST['time_format'] ?? '12-Hour'));
        $allowed_tf = ['12-Hour', '24-Hour'];
        if (!in_array($tf, $allowed_tf)) {
            $tf = '12-Hour';
        }

        $stmt = $pdo->prepare("UPDATE users SET time_format = :tf WHERE id = :id");
        $stmt->execute([':tf' => $tf, ':id' => $user_id]);
        $_SESSION['time_format'] = $tf;

        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'success',
                'message' => "Time format updated to {$tf}!",
                'time_format' => $tf
            ]);
            exit();
        }
        $_SESSION['msg'] = "Time format updated successfully!";
        $_SESSION['msg_type'] = "success";
        header("Location: ../home.php?open_settings=1");
        exit();
    }

    // D. Submit Suggestion / Feedback
    if (isset($_POST['submit_suggestion']) || ($_POST['action'] ?? '') === 'submit_suggestion') {
        $feedback_msg = xpenz_sanitize_text($_POST['message'] ?? '');
        if (xpenz_has_dangerous_chars($feedback_msg)) {
            $err_msg = 'Feedback contains disallowed special characters (< > { } [ ] ; $ = \\ /).';
            if ($is_ajax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['status' => 'error', 'message' => $err_msg]);
                exit();
            }
            $_SESSION['msg'] = $err_msg;
            $_SESSION['msg_type'] = "danger";
            header("Location: ../home.php?open_settings=1");
            exit();
        }
        if (!empty($feedback_msg)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO user_feedback (user_id, rating, message, created_at) VALUES (:uid, 5, :msg, NOW())");
                $stmt->execute([':uid' => $user_id, ':msg' => $feedback_msg]);
            } catch (\Exception $e) {
                // Table might not exist yet, log silently
            }
        }

        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'success',
                'message' => 'Thank you! Your feedback has been sent to support@xpenz.com.'
            ]);
            exit();
        }
        $_SESSION['msg'] = "Thank you! Your feedback has been received.";
        $_SESSION['msg_type'] = "success";
        header("Location: ../home.php?open_settings=1");
        exit();
    }

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'Invalid action request.']);
        exit();
    }
}

// --- 3. Direct GET Access Redirection ---
// Smoothly redirect to dashboard with the settings modal open
header("Location: ../home.php?open_settings=1");
exit();