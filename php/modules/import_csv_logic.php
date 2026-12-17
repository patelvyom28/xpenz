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
$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];

    if (!empty($file) && $_FILES['csv_file']['size'] > 0) {
        $handle = fopen($file, "r");
        $row_count = 0;

        // Skip Header Row
        fgetcsv($handle);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, description, category, type, amount, payment_method) VALUES (:user_id, :desc, :cat, :type, :amt, :pm)");
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (isset($data[0], $data[1], $data[2], $data[3])) {
                    $description = xpenz_sanitize_text($data[0]);
                    $category = xpenz_sanitize_text($data[1]);
                    $type = strtolower(trim($data[2])) === 'income' ? 'income' : 'expense';
                    $amount = floatval($data[3]);

                    if (!empty($description) && $amount > 0) {
                        $stmt->execute([
                            ':user_id' => $user_id,
                            ':desc' => $description,
                            ':cat' => $category,
                            ':type' => $type,
                            ':amt' => $amount,
                            ':pm' => 'online'
                        ]);
                        $row_count++;
                    }
                }
            }
            fclose($handle);
            $pdo->commit();

            $success_msg = "Successfully imported $row_count historical transactions!";
            if (xpenz_is_ajax()) {
                xpenz_json_response([
                    'status' => 'success',
                    'message' => $success_msg,
                    'count' => $row_count,
                    'redirect' => 'transactions.php'
                ]);
            }

            $_SESSION['msg'] = $success_msg;
            $_SESSION['msg_type'] = "success";
            header("Location: transactions.php");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = "Error importing file: " . $e->getMessage();
            $msg_type = "danger";
        }
    } else {
        $msg = "Please upload a valid CSV file.";
        $msg_type = "danger";
    }

    if (xpenz_is_ajax() && $msg !== '') {
        xpenz_json_response(['status' => 'error', 'message' => $msg], 400);
    }
}
