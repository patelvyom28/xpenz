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

// --- 1. AJAX / POST Handlers ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    // A. Update Profile Information (Full Name, Email Address)
    if (isset($_POST['update_profile']) || ($_POST['action'] ?? '') === 'update_profile') {
        $name = xpenz_sanitize_text($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($name) || empty($email)) {
            echo json_encode(['status' => 'error', 'message' => 'Full Name and Email Address cannot be empty.']);
            exit();
        }

        if (xpenz_has_dangerous_chars($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Full Name contains disallowed characters (< > { } [ ] ; $ = \\ /).']);
            exit();
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
            exit();
        }

        // Check if email is already taken by another user
        $chk_stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id");
        $chk_stmt->execute([':email' => $email, ':id' => $user_id]);
        if ($chk_stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'This email address is already in use by another account.']);
            exit();
        }

        // Update name and email (Monthly budget field completely removed)
        $u_stmt = $pdo->prepare("UPDATE users SET name = :name, email = :email WHERE id = :id");
        $u_stmt->execute([':name' => $name, ':email' => $email, ':id' => $user_id]);

        // Keep session synchronized
        $_SESSION['name'] = $name;
        $_SESSION['user_name'] = $name;
        $_SESSION['email'] = $email;
        $_SESSION['user_email'] = $email;

        // Calculate initials
        $words = explode(' ', trim($name));
        $initials = count($words) >= 2 
            ? strtoupper(substr($words[0], 0, 1) . substr($words[count($words) - 1], 0, 1))
            : strtoupper(substr($name, 0, 2));

        echo json_encode([
            'status' => 'success',
            'message' => 'Profile information updated successfully!',
            'user' => [
                'name' => $name,
                'email' => $email,
                'initials' => $initials
            ]
        ]);
        exit();
    }

    // B. Change Password (Only requires: New Password, Confirm New Password)
    if (isset($_POST['change_password']) || ($_POST['action'] ?? '') === 'change_password') {
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($new_password) || empty($confirm_password)) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter and confirm your new password.']);
            exit();
        }

        $pwd_err = xpenz_validate_password_strength($new_password);
        if ($pwd_err !== '') {
            echo json_encode(['status' => 'error', 'message' => $pwd_err]);
            exit();
        }

        if ($new_password !== $confirm_password) {
            echo json_encode(['status' => 'error', 'message' => 'New passwords do not match. Please verify and try again.']);
            exit();
        }

        // Hash using password_hash() and update users table (No current password required)
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $up_stmt = $pdo->prepare("UPDATE users SET password = :pass WHERE id = :id");
        $up_stmt->execute([':pass' => $hashed_password, ':id' => $user_id]);

        echo json_encode([
            'status' => 'success',
            'message' => 'Password updated successfully!'
        ]);
        exit();
    }

    echo json_encode(['status' => 'error', 'message' => 'Invalid action request.']);
    exit();
}

// --- 2. Direct GET Access Redirection ---
// Redirect directly to the dashboard with the Google-style profile modal open
header("Location: ../home.php?open_profile=1");
exit();