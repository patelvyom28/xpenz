<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/db.php';

if (isset($_SESSION['user_id'])) {
    if (xpenz_is_ajax()) {
        xpenz_json_response(['status' => 'success', 'redirect' => '../home.php']);
    }
    header("Location: ../home.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name             = xpenz_sanitize_text($_POST['name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $phone            = trim($_POST['phone'] ?? '');
    $password         = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Server-Side Validations
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
        $error = "All fields including Confirm Password are required.";
    } elseif (xpenz_has_dangerous_chars($name)) {
        $error = "Full Name contains disallowed characters (< > { } [ ] ; $ = \\ /).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address format.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Mobile number must be exactly 10 digits.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (($pwd_err = xpenz_validate_password_strength($password)) !== '') {
        $error = $pwd_err;
    } else {
        // Check if email or phone already exists in DB
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email OR phone = :phone");
        $stmt->execute([':email' => $email, ':phone' => $phone]);

        if ($stmt->fetch()) {
            $error = "Email or Mobile Number is already registered!";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, monthly_budget) 
                                         VALUES (:name, :email, :phone, :password, 0)");

            $executed = $insertStmt->execute([
                ':name'     => $name,
                ':email'    => $email,
                ':phone'    => $phone,
                ':password' => $hashedPassword
            ]);

            if ($executed) {
                $_SESSION['msg'] = "Registration successful! Please login.";
                $_SESSION['msg_type'] = "success";
                if (xpenz_is_ajax()) {
                    xpenz_json_response([
                        'status' => 'success',
                        'message' => 'Registration successful! Redirecting to login...',
                        'redirect' => 'login.php'
                    ]);
                }
                header("Location: login.php");
                exit();
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }

    if (xpenz_is_ajax()) {
        xpenz_json_response(['status' => 'error', 'message' => $error], 400);
    }
}

$prev_name  = $_POST['name'] ?? '';
$prev_email = $_POST['email'] ?? '';
$prev_phone = $_POST['phone'] ?? '';
