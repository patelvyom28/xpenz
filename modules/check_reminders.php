<?php
/**
 * XPenz Module Endpoint: Check Reminders
 * Used for on-demand dashboard checks, AJAX polling, or direct execution.
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/reminder_helper.php';

$current_user_id = $_SESSION['user_id'] ?? null;
$results = checkAndDispatchReminders($current_user_id, true);

if (isset($_GET['ajax']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'count' => count($results),
        'reminders' => $results
    ]);
    exit();
}

// If accessed directly in browser, redirect back to dashboard with notification
if (!empty($results)) {
    $_SESSION['msg'] = "Checked reminders: " . count($results) . " upcoming payment alerts dispatched via Email & SMS.";
    $_SESSION['msg_type'] = "info";
}
header("Location: ../home.php");
exit();
