<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

// Set session cookie lifetime to 30 days
ini_set('session.cookie_lifetime', 2592000);
ini_set('session.gc_maxlifetime', 2592000);
session_set_cookie_params(2592000);

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../auth/send_otp_helper.php'; // Include Helper for Real Email & SMS OTP

// If already logged in, redirect directly to dashboard
if (isset($_SESSION['user_id'])) {
    $dest = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? '../admin/dashboard.php' : '../home.php';
    if (xpenz_is_ajax()) {
        xpenz_json_response([
            'status' => 'success',
            'redirect' => (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? xpenz_url('admin/dashboard.php') : xpenz_url('home.php')
        ]);
    }
    header("Location: " . $dest);
    exit();
}

$error = '';
$success = '';

// Check Session Flash Messages
if (isset($_SESSION['msg'])) {
    $success = $_SESSION['msg'];
    unset($_SESSION['msg']);
    unset($_SESSION['msg_type']);
}

if (isset($_GET['error']) && $_GET['error'] === 'unauthorized') {
    $error = "Access denied. Administrator privileges required.";
}

// 1. Password Login Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_type']) && $_POST['login_type'] === 'password') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (isset($user['status']) && $user['status'] === 'blocked') {
                $error = "Account has been suspended by Administrator";
            } else {
                // Update User Session Start & Activity Tracking
                $login_stmt = $pdo->prepare("UPDATE users SET last_login_at = NOW(), last_active_at = NOW(), is_active = 1, last_login = NOW() WHERE id = ?");
                $login_stmt->execute([$user['id']]);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'] ?? 'user';

                $redirect = ($_SESSION['role'] === 'admin') ? '../admin/dashboard.php' : '../home.php';
                if (xpenz_is_ajax()) {
                    xpenz_json_response([
                        'status' => 'success',
                        'message' => 'Login successful! Redirecting...',
                        'redirect' => ($_SESSION['role'] === 'admin') ? xpenz_url('admin/dashboard.php') : xpenz_url('home.php')
                    ]);
                }
                header("Location: " . $redirect);
                exit();
            }
        } else {
            $error = "Invalid email address or password.";
        }
    } else {
        $error = "Please fill in all required fields.";
    }

    if (xpenz_is_ajax()) {
        xpenz_json_response(['status' => 'error', 'message' => $error], 400);
    }
}

// 2. OTP Request Handler (Send OTP via PHPMailer & Fast2SMS)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_type']) && $_POST['login_type'] === 'send_otp') {
    $email_or_phone = trim($_POST['email_or_phone'] ?? '');

    if (!empty($email_or_phone)) {
        $stmt = $pdo->prepare("SELECT id, name, email, phone, password, status FROM users WHERE email = :email OR phone = :phone");
        $stmt->execute([':email' => $email_or_phone, ':phone' => $email_or_phone]);
        $user = $stmt->fetch();

        if ($user) {
            if (isset($user['status']) && $user['status'] === 'blocked') {
                $error = "Account has been suspended by Administrator";
            } else {
                $otp = rand(100000, 999999);
                $_SESSION['otp_auth_user_id'] = $user['id'];
                $_SESSION['otp_code'] = $otp;
                $_SESSION['otp_expiry'] = time() + 300; // Valid for 5 minutes

                // Trigger Real Email and Mobile SMS
                sendEmailOTP($user['email'], $user['name'], $otp);
                sendMobileSMSOTP($user['phone'], $otp);

                $success = "OTP code has been sent directly to your registered Email and Mobile Number!";
            }
        } else {
            $error = "No registered account found with this Email/Mobile.";
        }
    } else {
        $error = "Please enter your registered Email or Mobile number.";
    }

    if (xpenz_is_ajax()) {
        if ($error !== '') {
            xpenz_json_response(['status' => 'error', 'message' => $error], 400);
        }
        xpenz_json_response([
            'status' => 'success',
            'message' => $success,
            'step' => 'verify_otp'
        ]);
    }
}

// 3. OTP Verification Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_type']) && $_POST['login_type'] === 'verify_otp') {
    $entered_otp = trim($_POST['otp'] ?? '');

    if (!empty($entered_otp) && isset($_SESSION['otp_code'])) {
        if (time() > $_SESSION['otp_expiry']) {
            $error = "OTP expired. Please request a new one.";
        } elseif ((string)$entered_otp === (string)$_SESSION['otp_code']) {
            $user_id = $_SESSION['otp_auth_user_id'];
            $stmt = $pdo->prepare("SELECT id, name, email, role, status FROM users WHERE id = :id");
            $stmt->execute([':id' => $user_id]);
            $user = $stmt->fetch();

            if ($user) {
                if (isset($user['status']) && $user['status'] === 'blocked') {
                    $error = "Account has been suspended by Administrator";
                } else {
                    // Update User Session Start & Activity Tracking
                    $otp_login_stmt = $pdo->prepare("UPDATE users SET last_login_at = NOW(), last_active_at = NOW(), is_active = 1, last_login = NOW() WHERE id = ?");
                    $otp_login_stmt->execute([$user['id']]);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'] ?? 'user';

                    unset($_SESSION['otp_auth_user_id']);
                    unset($_SESSION['otp_code']);
                    unset($_SESSION['otp_expiry']);

                    $redirect = ($_SESSION['role'] === 'admin') ? '../admin/dashboard.php' : '../home.php';
                    if (xpenz_is_ajax()) {
                        xpenz_json_response([
                            'status' => 'success',
                            'message' => 'OTP verified! Redirecting...',
                            'redirect' => ($_SESSION['role'] === 'admin') ? xpenz_url('admin/dashboard.php') : xpenz_url('home.php')
                        ]);
                    }
                    header("Location: " . $redirect);
                    exit();
                }
            } else {
                $error = "User record not found.";
            }
        } else {
            $error = "Invalid OTP code entered.";
        }
    } else {
        $error = "Please enter the OTP sent to your device.";
    }

    if (xpenz_is_ajax()) {
        xpenz_json_response(['status' => 'error', 'message' => $error], 400);
    }
}

// 4. Resend OTP Handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_type']) && $_POST['login_type'] === 'resend_otp') {
    if (isset($_SESSION['otp_auth_user_id'])) {
        $stmt = $pdo->prepare("SELECT id, name, email, phone FROM users WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['otp_auth_user_id']]);
        $user = $stmt->fetch();

        if ($user) {
            $otp = rand(100000, 999999);
            $_SESSION['otp_code'] = $otp;
            $_SESSION['otp_expiry'] = time() + 300; // Valid for 5 minutes

            // Trigger Real Email and Mobile SMS
            sendEmailOTP($user['email'], $user['name'], $otp);
            sendMobileSMSOTP($user['phone'], $otp);

            $success = "A new OTP code has been sent!";
        } else {
            $error = "Session expired. Please try again.";
            unset($_SESSION['otp_auth_user_id']);
            unset($_SESSION['otp_code']);
            unset($_SESSION['otp_expiry']);
        }
    } else {
        $error = "Session expired. Please try again.";
    }

    if (xpenz_is_ajax()) {
        if ($error !== '') {
            xpenz_json_response([
                'status' => 'error',
                'message' => $error,
                'step' => isset($_SESSION['otp_code']) ? 'verify_otp' : 'send_otp'
            ], 400);
        }
        xpenz_json_response([
            'status' => 'success',
            'message' => $success,
            'step' => 'verify_otp'
        ]);
    }
}

$is_otp_active = isset($_SESSION['otp_code']) || (isset($_POST['login_type']) && in_array($_POST['login_type'], ['send_otp', 'verify_otp', 'resend_otp']));
