<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

// Route Protection: Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Check DB in case user_id is set but session role was not initialized
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT role, status FROM users WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $u = $stmt->fetch();
        if ($u && $u['role'] === 'admin' && ($u['status'] ?? 'active') !== 'blocked') {
            $_SESSION['role'] = 'admin';
        } else {
            session_unset();
            session_destroy();
            if (function_exists('xpenz_is_ajax') && xpenz_is_ajax()) {
                xpenz_json_response([
                    'status' => 'error',
                    'message' => 'Access denied. Administrator privileges required.',
                    'redirect' => xpenz_url('auth/login.php?error=unauthorized')
                ], 401);
            }
            header("Location: ../auth/login.php?error=unauthorized");
            exit();
        }
    } else {
        session_unset();
        session_destroy();
        if (function_exists('xpenz_is_ajax') && xpenz_is_ajax()) {
            xpenz_json_response([
                'status' => 'error',
                'message' => 'Session expired. Please log in as Administrator.',
                'redirect' => xpenz_url('auth/login.php?error=unauthorized')
            ], 401);
        }
        header("Location: ../auth/login.php?error=unauthorized");
        exit();
    }
}

// Double-check if account was suspended
$admin_user_id = $_SESSION['user_id'];
$status_stmt = $pdo->prepare("SELECT status FROM users WHERE id = :id");
$status_stmt->execute([':id' => $admin_user_id]);
$status_row = $status_stmt->fetch();
if ($status_row && ($status_row['status'] ?? '') === 'blocked') {
    session_unset();
    session_destroy();
    if (function_exists('xpenz_is_ajax') && xpenz_is_ajax()) {
        xpenz_json_response([
            'status' => 'error',
            'message' => 'Administrator account has been suspended.',
            'redirect' => xpenz_url('auth/login.php?error=unauthorized')
        ], 403);
    }
    header("Location: ../auth/login.php?error=unauthorized");
    exit();
}
?>
