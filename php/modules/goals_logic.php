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

function xpenz_fetch_goals(PDO $pdo, int $user_id): array {
    $stmt = $pdo->prepare("SELECT * FROM goals WHERE user_id = :user_id ORDER BY created_at DESC");
    $stmt->execute([':user_id' => $user_id]);
    $goals = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($goals as &$g) {
        $target = floatval($g['target_amount'] ?? 0);
        $current = max(0.0, floatval($g['current_amount'] ?? 0));
        $g['current_amount'] = $current;
        $g['percent'] = ($target > 0) ? min(100, (int)round(($current / $target) * 100)) : 0;
        $g['remaining'] = max(0.0, $target - $current);
        $g['is_completed'] = ($g['status'] === 'achieved' || ($target > 0 && $current >= $target));
        $g['status_label'] = $g['is_completed'] ? 'Completed' : 'In Progress';
    }
    unset($g);
    return $goals;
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

// Delete Goal (POST for AJAX, GET fallback)
$delete_goal_id = $_POST['delete_id'] ?? ($_GET['delete_id'] ?? null);
if ($delete_goal_id !== null && ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['delete_id']))) {
    $del_id = intval($delete_goal_id);
    $del_stmt = $pdo->prepare("DELETE FROM goals WHERE id = :id AND user_id = :user_id");
    $del_stmt->execute([':id' => $del_id, ':user_id' => $user_id]);
    if (xpenz_is_ajax()) {
        xpenz_json_response([
            'status' => 'success',
            'message' => 'Savings goal deleted!',
            'goals' => xpenz_fetch_goals($pdo, $user_id)
        ]);
    }
    $_SESSION['msg'] = "Savings goal deleted!";
    $_SESSION['msg_type'] = "success";
    header("Location: goals.php");
    exit();
}

// Add New Savings Goal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_goal'])) {
    $goal_name = xpenz_sanitize_text($_POST['goal_name'] ?? '');
    $target_amount = floatval($_POST['target_amount'] ?? 0);
    $current_amount = floatval($_POST['current_amount'] ?? 0);
    $target_date = trim($_POST['target_date'] ?? '');

    if (empty($goal_name) || $target_amount <= 0 || empty($target_date)) {
        $error = "Please fill in all required fields.";
    } elseif ($current_amount < 0) {
        $error = "Initial savings amount cannot be negative.";
    } elseif (xpenz_has_dangerous_chars($goal_name)) {
        $error = "Goal Title contains disallowed special characters (< > { } [ ] ; $ = \\ /).";
    } elseif (!is_valid_date_4digit($target_date)) {
        $error = "Invalid Target Date! Please select a valid date with a 4-digit year (e.g., 2026).";
    } else {
        $status = ($current_amount >= $target_amount) ? 'achieved' : 'in_progress';
        $stmt = $pdo->prepare("INSERT INTO goals (user_id, goal_name, target_amount, current_amount, target_date, status) VALUES (:user_id, :goal_name, :target_amount, :current_amount, :target_date, :status)");
        $stmt->execute([
            ':user_id' => $user_id,
            ':goal_name' => $goal_name,
            ':target_amount' => $target_amount,
            ':current_amount' => $current_amount,
            ':target_date' => $target_date,
            ':status' => $status
        ]);

        if ($current_amount > 0) {
            $t_stmt = $pdo->prepare("INSERT INTO transactions (user_id, description, amount, category, type) VALUES (:user_id, :desc, :amount, 'Savings', 'expense')");
            $t_stmt->execute([
                ':user_id' => $user_id,
                ':desc' => 'Initial Savings Goal: ' . $goal_name,
                ':amount' => $current_amount
            ]);
        }

        $success = "Savings goal added and synced with main expenses!";
    }

    if (xpenz_is_ajax()) {
        if ($error !== '') {
            xpenz_json_response(['status' => 'error', 'message' => $error], 400);
        }
        xpenz_json_response([
            'status' => 'success',
            'message' => $success,
            'goals' => xpenz_fetch_goals($pdo, $user_id)
        ]);
    }
}

// Edit Existing Savings Goal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_goal'])) {
    $goal_id = intval($_POST['goal_id'] ?? 0);
    $goal_name = xpenz_sanitize_text($_POST['goal_name'] ?? '');
    $target_amount = floatval($_POST['target_amount'] ?? 0);
    $current_amount = floatval($_POST['current_amount'] ?? 0);
    $target_date = trim($_POST['target_date'] ?? '');

    if ($goal_id <= 0 || empty($goal_name) || $target_amount <= 0 || empty($target_date)) {
        $error = "Please fill in all required fields for editing the goal.";
    } elseif ($current_amount < 0) {
        $error = "Saved amount cannot be negative.";
    } elseif (xpenz_has_dangerous_chars($goal_name)) {
        $error = "Goal Title contains disallowed special characters (< > { } [ ] ; $ = \\ /).";
    } elseif (!is_valid_date_4digit($target_date)) {
        $error = "Invalid Target Date! Please select a valid date with a 4-digit year (e.g., 2026).";
    } else {
        $status = ($current_amount >= $target_amount) ? 'achieved' : 'in_progress';
        $u_stmt = $pdo->prepare("UPDATE goals SET goal_name = :goal_name, target_amount = :target_amount, current_amount = :current_amount, target_date = :target_date, status = :status WHERE id = :id AND user_id = :user_id");
        $u_stmt->execute([
            ':goal_name' => $goal_name,
            ':target_amount' => $target_amount,
            ':current_amount' => $current_amount,
            ':target_date' => $target_date,
            ':status' => $status,
            ':id' => $goal_id,
            ':user_id' => $user_id
        ]);
        $success = "Savings goal updated successfully!";
    }

    if (xpenz_is_ajax()) {
        if ($error !== '') {
            xpenz_json_response(['status' => 'error', 'message' => $error], 400);
        }
        xpenz_json_response([
            'status' => 'success',
            'message' => $success,
            'goals' => xpenz_fetch_goals($pdo, $user_id)
        ]);
    }
}

// Deposit / Add Funds into Goal Logic with Auto Expense Entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deposit_money'])) {
    $goal_id = intval($_POST['goal_id'] ?? 0);
    $deposit_amount = floatval($_POST['deposit_amount'] ?? 0);

    if ($goal_id > 0 && $deposit_amount > 0) {
        try {
            $pdo->beginTransaction();

            $g_stmt = $pdo->prepare("SELECT goal_name, target_amount, current_amount FROM goals WHERE id = :id AND user_id = :user_id FOR UPDATE");
            $g_stmt->execute([':id' => $goal_id, ':user_id' => $user_id]);
            $goal_data = $g_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$goal_data) {
                $pdo->rollBack();
                $error = "Goal not found or access denied.";
            } else {
                $new_saved = floatval($goal_data['current_amount']) + $deposit_amount;
                $target_amt = floatval($goal_data['target_amount']);
                $new_status = ($target_amt > 0 && $new_saved >= $target_amt) ? 'achieved' : 'in_progress';

                $u_stmt = $pdo->prepare("UPDATE goals SET current_amount = :new_amt, status = :status WHERE id = :id AND user_id = :user_id");
                $u_stmt->execute([
                    ':new_amt' => $new_saved,
                    ':status' => $new_status,
                    ':id' => $goal_id,
                    ':user_id' => $user_id
                ]);

                $t_stmt = $pdo->prepare("INSERT INTO transactions (user_id, description, amount, category, type) VALUES (:user_id, :desc, :amount, 'Savings', 'expense')");
                $t_stmt->execute([
                    ':user_id' => $user_id,
                    ':desc' => 'Deposit to Goal: ' . ($goal_data['goal_name'] ?? 'Savings Goal'),
                    ':amount' => $deposit_amount
                ]);

                $pdo->commit();
                $success = ($new_status === 'achieved')
                    ? "Congratulations! Goal completed and synced with transactions!"
                    : "Funds added to goal and recorded in expenses!";
            }
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Failed to add funds: " . $e->getMessage();
        }
    } else {
        $error = "Please enter a valid positive deposit amount.";
    }

    if (xpenz_is_ajax()) {
        if ($error !== '') {
            xpenz_json_response(['status' => 'error', 'message' => $error], 400);
        }
        xpenz_json_response([
            'status' => 'success',
            'message' => $success,
            'goals' => xpenz_fetch_goals($pdo, $user_id)
        ]);
    }
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'list') {
    xpenz_json_response([
        'status' => 'success',
        'goals' => xpenz_fetch_goals($pdo, $user_id)
    ]);
}

// Fetch User Goals & Precompute Progress Percent
$goals = xpenz_fetch_goals($pdo, $user_id);

$flash_msg = $_SESSION['msg'] ?? null;
$flash_msg_type = $_SESSION['msg_type'] ?? 'success';
if ($flash_msg !== null) {
    unset($_SESSION['msg'], $_SESSION['msg_type']);
}
