<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../auth/send_otp_helper.php';

$error = '';
$success = '';

// Step 1: Send OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_otp') {
    $email_or_phone = trim($_POST['email_or_phone'] ?? '');

    if (!empty($email_or_phone)) {
        $stmt = $pdo->prepare("SELECT id, name, email, phone FROM users WHERE email = :email OR phone = :phone");
        $stmt->execute([':email' => $email_or_phone, ':phone' => $email_or_phone]);
        $user = $stmt->fetch();

        if ($user) {
            $otp = rand(100000, 999999);
            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['reset_otp'] = $otp;
            $_SESSION['reset_otp_expiry'] = time() + 300; // 5 mins validity

            // Trigger Email & SMS Delivery
            sendEmailOTP($user['email'], $user['name'], $otp);
            sendMobileSMSOTP($user['phone'], $otp);

            $success = "OTP code has been sent to your registered Email and Mobile!";
        } else {
            $error = "No account found with this Email or Mobile Number.";
        }
    } else {
        $error = "Please enter your Email or Mobile number.";
    }

    if (xpenz_is_ajax()) {
        if ($error !== '') {
            xpenz_json_response(['status' => 'error', 'message' => $error], 400);
        }
        xpenz_json_response([
            'status' => 'success',
            'message' => $success,
            'step' => 'reset_password'
        ]);
    }
}

// Step 2: Reset Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $entered_otp = trim($_POST['otp'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!isset($_SESSION['reset_otp']) || time() > $_SESSION['reset_otp_expiry']) {
        $error = "OTP expired. Please try requesting a new OTP.";
    } elseif ((string)$entered_otp !== (string)$_SESSION['reset_otp']) {
        $error = "Invalid OTP code. Please check and try again.";
    } elseif (($pwd_err = xpenz_validate_password_strength($new_password)) !== '') {
        $error = $pwd_err;
    } elseif ($new_password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $user_id = $_SESSION['reset_user_id'];

        $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
        if ($stmt->execute([':password' => $hashed_password, ':id' => $user_id])) {
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_otp']);
            unset($_SESSION['reset_otp_expiry']);

            $_SESSION['msg'] = "Password updated successfully! Please login with your new password.";
            if (xpenz_is_ajax()) {
                xpenz_json_response([
                    'status' => 'success',
                    'message' => 'Password updated successfully! Redirecting to login...',
                    'redirect' => 'login.php'
                ]);
            }
            header("Location: login.php");
            exit();
        } else {
            $error = "Failed to update password. Try again.";
        }
    }

    if (xpenz_is_ajax()) {
        xpenz_json_response([
            'status' => 'error',
            'message' => $error,
            'step' => isset($_SESSION['reset_otp']) ? 'reset_password' : 'send_otp'
        ], 400);
    }
}
