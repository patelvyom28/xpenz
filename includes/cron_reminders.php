<?php
/**
 * XPenz Cron Reminders Runner
 * Can be run via command line (CLI) or cron schedule:
 * Example CLI: php includes/cron_reminders.php
 * Or included by application entry points.
 */

$is_cli = (php_sapi_name() === 'cli');

if (!$is_cli) {
    require_once __DIR__ . '/../config/session.php';
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'Forbidden: CLI or Administrator access required.']);
        exit();
    }
}

require_once __DIR__ . '/../config/reminder_helper.php';

// Allow optional user_id param if triggered via admin or CLI
$target_user_id = null;
if (!$is_cli && isset($_GET['user_id'])) {
    $target_user_id = intval($_GET['user_id']);
}

$results = checkAndDispatchReminders($target_user_id, true);

if ($is_cli) {
    echo "[" . date('Y-m-d H:i:s') . "] XPenz Cron Reminders Executed.\n";
    echo "Dispatched " . count($results) . " payment reminders.\n";
    foreach ($results as $res) {
        echo " - [{$res['module_type']}] {$res['title']} (₹{$res['amount']}): Email: {$res['email_status']} | SMS: {$res['sms_status']}\n";
    }
} elseif (isset($_GET['json'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'dispatched_count' => count($results),
        'reminders' => $results
    ]);
    exit();
}
