<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../config/session.php';

// Determine target page based on login state
$redirect_target = isset($_SESSION['user_id']) ? 'home.php' : 'auth/login.php';
