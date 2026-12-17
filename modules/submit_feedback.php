<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['submit_user_feedback']) || xpenz_is_ajax())) {
    $rating = intval($_POST['rating'] ?? 5);
    $rating = max(1, min(5, $rating));
    $message = xpenz_sanitize_text($_POST['feedback_message'] ?? ($_POST['message'] ?? ''));

    if (xpenz_has_dangerous_chars($message)) {
        $err_msg = 'Feedback message contains disallowed special characters (< > { } [ ] ; $ = \\ /).';
        if (xpenz_is_ajax()) {
            xpenz_json_response(['status' => 'error', 'message' => $err_msg], 400);
        }
        $_SESSION['msg'] = $err_msg;
        $_SESSION['msg_type'] = "danger";
    } elseif (!empty($message)) {
        $stmt = $pdo->prepare("INSERT INTO user_feedback (user_id, rating, message, created_at) VALUES (:uid, :rating, :msg, NOW())");
        $stmt->execute([
            ':uid' => $user_id,
            ':rating' => $rating,
            ':msg' => $message
        ]);

        if (xpenz_is_ajax()) {
            xpenz_json_response([
                'status' => 'success',
                'message' => 'Thank you! Your feedback & rating have been submitted successfully.'
            ]);
        }

        $_SESSION['msg'] = "Thank you! Your feedback & rating have been submitted successfully.";
        $_SESSION['msg_type'] = "success";
    } else {
        if (xpenz_is_ajax()) {
            xpenz_json_response([
                'status' => 'error',
                'message' => 'Please enter your feedback message.'
            ], 400);
        }

        $_SESSION['msg'] = "Please enter your feedback message.";
        $_SESSION['msg_type'] = "warning";
    }
}

$redirect = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '../home.php';
header("Location: " . $redirect);
exit();
