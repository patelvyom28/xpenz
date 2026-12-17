<?php
/**
 * XPenz Cron Reminders Runner
 * Can be run via command line (CLI) or cron schedule:
 * Example CLI: php includes/cron_reminders.php
 * Or included by application entry points.
 */

require_once __DIR__ . '/../config/reminder_helper.php';

// If called via web or CLI, execute check
$is_cli = (php_sapi_name() === 'cli');

// Allow optional user_id param if triggered via admin or web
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
