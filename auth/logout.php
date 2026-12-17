<?php
require_once __DIR__ . '/../config/session.php';

// Session all data clear
$_SESSION = array();

// Session access remove from server
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Session (Destroy)
session_destroy();

if (xpenz_is_ajax()) {
    xpenz_json_response([
        'status' => 'success',
        'message' => 'Logged out successfully.',
        'redirect' => xpenz_url('auth/login.php')
    ]);
}

// Return to Login
header("Location: login.php");
exit();
?>