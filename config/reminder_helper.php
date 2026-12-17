<?php
/**
 * XPenz Automated Payment & Due Date Reminder Engine
 * Handles 2-day due date notifications via Email (PHPMailer) and SMS (Fast2SMS/Twilio).
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/secrets.php';
require_once __DIR__ . '/sms_helper.php';

// Include PHPMailer classes safely
require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Send Reminder Email using Gmail SMTP and PHPMailer
 */
function sendReminderEmail($recipientEmail, $recipientName, $subject, $title, $typeLabel, $amount, $daysLeft, $dueDateStr) {
    global $secrets;
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $secrets['SMTP_USERNAME'] ?? 'vyompatel996@gmail.com';
        $mail->Password   = $secrets['SMTP_PASSWORD'] ?? '';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 10;

        // Disable SSL Certificate Verification for Localhost/XAMPP
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        $mail->setFrom('vyompatel996@gmail.com', 'XPenz Smart Tracker');
        $mail->addAddress($recipientEmail, $recipientName ?: 'XPenz User');

        $mail->isHTML(true);
        $mail->Subject = $subject;

        $formattedAmount = number_format(floatval($amount), 2);
        $dueBadge = ($daysLeft == 1) ? 'Due Tomorrow (1 Day)' : 'Due in 2 Days';

        $mail->Body = "
        <div style='background-color: #0d1117; color: #f0f6fc; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif; padding: 30px; border-radius: 12px; max-width: 600px; margin: 0 auto; border: 1px solid #30363d;'>
            <div style='border-bottom: 1px solid #21262d; padding-bottom: 16px; margin-bottom: 24px; display: flex; align-items: center;'>
                <h2 style='color: #38bdf8; margin: 0; font-size: 24px; font-weight: 800;'>XPenz <span style='font-size: 14px; color: #8b949e; font-weight: normal;'>Smart Due Date Alert</span></h2>
            </div>
            
            <p style='font-size: 16px; margin-bottom: 16px;'>Hello <strong>" . htmlspecialchars($recipientName) . "</strong>,</p>
            <p style='color: #c9d1d9; font-size: 14px; line-height: 1.6; margin-bottom: 20px;'>
                This is an automated reminder that you have an upcoming financial obligation due in <strong>" . intval($daysLeft) . " day(s)</strong>.
            </p>

            <div style='background-color: #161b22; border-left: 4px solid #38bdf8; border-radius: 8px; padding: 20px; margin-bottom: 24px; border-top: 1px solid #30363d; border-right: 1px solid #30363d; border-bottom: 1px solid #30363d;'>
                <div style='display: inline-block; background-color: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3); padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: bold; margin-bottom: 12px;'>
                    ⚠️ " . htmlspecialchars($dueBadge) . "
                </div>
                <h3 style='color: #ffffff; margin: 0 0 10px 0; font-size: 18px;'>" . htmlspecialchars($title) . "</h3>
                <table style='width: 100%; border-collapse: collapse; margin-top: 10px;'>
                    <tr>
                        <td style='color: #8b949e; padding: 6px 0; font-size: 13px;'>Category / Type:</td>
                        <td style='color: #f0f6fc; font-weight: 600; text-align: right; font-size: 13px;'>" . htmlspecialchars($typeLabel) . "</td>
                    </tr>
                    <tr>
                        <td style='color: #8b949e; padding: 6px 0; font-size: 13px;'>Amount Due:</td>
                        <td style='color: #f43f5e; font-weight: 800; font-size: 18px; text-align: right;'>₹" . $formattedAmount . "</td>
                    </tr>
                    <tr>
                        <td style='color: #8b949e; padding: 6px 0; font-size: 13px;'>Target / Due Date:</td>
                        <td style='color: #38bdf8; font-weight: 600; text-align: right; font-size: 13px;'>" . htmlspecialchars($dueDateStr) . "</td>
                    </tr>
                </table>
            </div>

            <p style='color: #8b949e; font-size: 12px; line-height: 1.5; margin: 20px 0 0 0;'>
                Keep your budget in balance by planning your payments ahead. Log in to your XPenz dashboard to record transaction updates.
            </p>
        </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Reminder Error: " . $mail->ErrorInfo . " | " . $e->getMessage());
        return false;
    }
}

/**
 * Centralized Reminder Check & Dispatch Helper
 * Checks for payments exactly 1-2 days away in subscriptions, loans_insurance, and goals.
 * Deduplicates using notification_logs table (user_id, module_type, record_id, sent_date).
 * Dispatches via Email and SMS.
 * 
 * @param int|null $target_user_id
 * @param bool $force_check
 * @return array Dispatched reminders
 */
function checkAndDispatchReminders($target_user_id = null, $force_check = false) {
    global $pdo;
    static $already_executed_in_request = false;

    // Prevent duplicate execution within the same page load
    if ($already_executed_in_request && !$force_check) {
        return [];
    }
    $already_executed_in_request = true;

    if (!$pdo) {
        return [];
    }

    // Ensure notification_logs table exists
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `notification_logs` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `user_id` INT NOT NULL,
          `type` ENUM('email', 'sms') NOT NULL,
          `module_type` VARCHAR(50) DEFAULT NULL,
          `record_id` INT DEFAULT NULL,
          `title` VARCHAR(255) NOT NULL,
          `message` TEXT NOT NULL,
          `status` ENUM('sent', 'failed') NOT NULL DEFAULT 'sent',
          `sent_date` DATE DEFAULT NULL,
          `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          INDEX `idx_notif_user` (`user_id`),
          INDEX `idx_notif_dup` (`user_id`, `module_type`, `record_id`, `sent_date`),
          INDEX `idx_notif_sent_at` (`sent_at`),
          FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Exception $e) {
        error_log("Error ensuring notification_logs table: " . $e->getMessage());
    }

    // Determine target users
    if ($target_user_id !== null) {
        $u_stmt = $pdo->prepare("SELECT id, name, email, phone, reminder_enabled FROM users WHERE id = :id");
        $u_stmt->execute([':id' => $target_user_id]);
        $users = $u_stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif (isset($_SESSION['user_id'])) {
        $u_stmt = $pdo->prepare("SELECT id, name, email, phone, reminder_enabled FROM users WHERE id = :id");
        $u_stmt->execute([':id' => $_SESSION['user_id']]);
        $users = $u_stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Cron / CLI mode: Check all active users
        $u_stmt = $pdo->query("SELECT id, name, email, phone, reminder_enabled FROM users WHERE status = 'active' OR status IS NULL");
        $users = $u_stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if (empty($users)) {
        return [];
    }

    $today = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $day_after = date('Y-m-d', strtotime('+2 days'));
    $tomorrow_day = intval(date('j', strtotime('+1 day')));
    $day_after_day = intval(date('j', strtotime('+2 days')));

    $dispatched = [];

    foreach ($users as $user) {
        $uid = intval($user['id']);
        if (isset($user['reminder_enabled']) && $user['reminder_enabled'] == 0) {
            continue; // User turned off reminders in settings
        }

        // Email address priority: Session email -> DB email
        $user_email = (!empty($_SESSION['user_email']) && isset($_SESSION['user_id']) && $_SESSION['user_id'] == $uid) 
            ? $_SESSION['user_email'] 
            : $user['email'];
        $user_phone = $user['phone'] ?? '';
        $user_name = $user['name'] ?? 'XPenz User';

        $pending_reminders = [];

        // =========================================================================
        // 1. MODULE: Subscriptions & Bills
        // Check next_due_date or due_date within next 2 days (1 to 2 days away)
        // =========================================================================
        try {
            $sub_stmt = $pdo->prepare("
                SELECT id, title, amount, billing_cycle, due_date, 
                       COALESCE(NULLIF(next_due_date, '0000-00-00'), due_date) as effective_due,
                       category
                FROM subscriptions
                WHERE user_id = :uid AND status = 'active'
            ");
            $sub_stmt->execute([':uid' => $uid]);
            $subs = $sub_stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($subs as $sub) {
                $due_str = $sub['effective_due'];
                if (empty($due_str) || $due_str === '0000-00-00') {
                    continue;
                }

                $diff_days = intval((strtotime($due_str) - strtotime($today)) / 86400);

                // For monthly subscriptions whose initial date was in the past, calculate this month's upcoming due date
                if ($diff_days < 1 && ($sub['billing_cycle'] ?? '') === 'monthly') {
                    $due_day_num = intval(date('d', strtotime($due_str)));
                    $this_month_due = date('Y-m-') . sprintf('%02d', $due_day_num);
                    $diff_days = intval((strtotime($this_month_due) - strtotime($today)) / 86400);

                    // If past this month, check next month's due day
                    if ($diff_days < 1) {
                        $next_month_due = date('Y-m-', strtotime('+1 month')) . sprintf('%02d', $due_day_num);
                        $diff_days = intval((strtotime($next_month_due) - strtotime($today)) / 86400);
                        $due_str = $next_month_due;
                    } else {
                        $due_str = $this_month_due;
                    }
                }

                if ($diff_days >= 1 && $diff_days <= 2) {
                    $pending_reminders[] = [
                        'module_type' => 'subscriptions',
                        'record_id' => $sub['id'],
                        'title' => $sub['title'],
                        'type_label' => 'Subscription: ' . ($sub['category'] ?? 'Bills'),
                        'amount' => floatval($sub['amount']),
                        'days_left' => $diff_days,
                        'due_date_str' => date('d M Y', strtotime($due_str))
                    ];
                }
            }
        } catch (Exception $e) {
            error_log("Error checking subscriptions reminders: " . $e->getMessage());
        }

        // =========================================================================
        // 2. MODULE: Loans, Insurance & EMI
        // Check monthly due_day within the next 2 days
        // =========================================================================
        try {
            $loan_stmt = $pdo->prepare("
                SELECT id, title, type, total_amount, paid_amount, monthly_installment, due_day, lender_provider
                FROM loans_insurance
                WHERE user_id = :uid AND (paid_amount < total_amount OR total_amount <= 0)
            ");
            $loan_stmt->execute([':uid' => $uid]);
            $loans = $loan_stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($loans as $loan) {
                $due_day = intval($loan['due_day']);
                $diff_days = null;
                $due_date_str = '';

                if ($due_day === $tomorrow_day) {
                    $diff_days = 1;
                    $due_date_str = date('d M Y', strtotime($tomorrow));
                } elseif ($due_day === $day_after_day) {
                    $diff_days = 2;
                    $due_date_str = date('d M Y', strtotime($day_after));
                }

                if ($diff_days !== null) {
                    $pending_reminders[] = [
                        'module_type' => 'loans_insurance',
                        'record_id' => $loan['id'],
                        'title' => $loan['title'],
                        'type_label' => ucfirst($loan['type']) . ($loan['lender_provider'] ? ' (' . $loan['lender_provider'] . ')' : ''),
                        'amount' => floatval($loan['monthly_installment']),
                        'days_left' => $diff_days,
                        'due_date_str' => $due_date_str
                    ];
                }
            }
        } catch (Exception $e) {
            error_log("Error checking loans reminders: " . $e->getMessage());
        }

        // =========================================================================
        // 3. MODULE: Goals
        // Check target_date within the next 2 days
        // =========================================================================
        try {
            $goal_stmt = $pdo->prepare("
                SELECT id, goal_name, target_amount, current_amount, target_date, status
                FROM goals
                WHERE user_id = :uid AND status != 'achieved' AND current_amount < target_amount
            ");
            $goal_stmt->execute([':uid' => $uid]);
            $goals = $goal_stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($goals as $goal) {
                $target_date = $goal['target_date'];
                if (empty($target_date) || $target_date === '0000-00-00') {
                    continue;
                }

                $diff_days = intval((strtotime($target_date) - strtotime($today)) / 86400);

                if ($diff_days >= 1 && $diff_days <= 2) {
                    $pending_reminders[] = [
                        'module_type' => 'goals',
                        'record_id' => $goal['id'],
                        'title' => $goal['goal_name'],
                        'type_label' => 'Savings Goal',
                        'amount' => floatval($goal['target_amount']),
                        'days_left' => $diff_days,
                        'due_date_str' => date('d M Y', strtotime($target_date))
                    ];
                }
            }
        } catch (Exception $e) {
            error_log("Error checking goals reminders: " . $e->getMessage());
        }

        // =========================================================================
        // 4. DISPATCH ENGINE (Prevent Duplicate Alerts & Log)
        // =========================================================================
        foreach ($pending_reminders as $item) {
            // Check if reminder was already sent today for this user, module, and record
            $chk_stmt = $pdo->prepare("
                SELECT id FROM notification_logs 
                WHERE user_id = :uid 
                  AND module_type = :mod 
                  AND record_id = :rec_id 
                  AND sent_date = :today
                LIMIT 1
            ");
            $chk_stmt->execute([
                ':uid' => $uid,
                ':mod' => $item['module_type'],
                ':rec_id' => $item['record_id'],
                ':today' => $today
            ]);

            if ($chk_stmt->fetch()) {
                // Already notified today, avoid duplicate notification
                continue;
            }

            $amount_formatted = number_format($item['amount'], 2);
            $day_word = ($item['days_left'] == 1) ? '1 day' : '2 days';

            // Message phrasing based on module type
            if ($item['module_type'] === 'subscriptions') {
                $subject = "Reminder: Your subscription payment of ₹{$amount_formatted} is due in {$day_word}";
                $sms_msg = "XPenz Reminder: Your subscription '{$item['title']}' payment of ₹{$amount_formatted} is due in {$day_word} ({$item['due_date_str']}).";
            } elseif ($item['module_type'] === 'loans_insurance') {
                $subject = "Reminder: Your loan/EMI installment of ₹{$amount_formatted} is due in {$day_word}";
                $sms_msg = "XPenz Reminder: Your {$item['type_label']} '{$item['title']}' payment of ₹{$amount_formatted} is due in {$day_word} ({$item['due_date_str']}).";
            } else {
                $subject = "Reminder: Your savings target for '{$item['title']}' is due in {$day_word}";
                $sms_msg = "XPenz Reminder: Your savings target '{$item['title']}' (₹{$amount_formatted}) completion date is in {$day_word} ({$item['due_date_str']}).";
            }

            // 1. Dispatch Email
            $email_sent = false;
            if (!empty($user_email)) {
                $email_sent = sendReminderEmail(
                    $user_email,
                    $user_name,
                    $subject,
                    $item['title'],
                    $item['type_label'],
                    $item['amount'],
                    $item['days_left'],
                    $item['due_date_str']
                );

                // Log email in notification_logs
                $ins_email = $pdo->prepare("
                    INSERT INTO notification_logs (user_id, type, module_type, record_id, title, message, status, sent_date, sent_at)
                    VALUES (:uid, 'email', :mod, :rec_id, :title, :msg, :status, :sdate, NOW())
                ");
                $ins_email->execute([
                    ':uid' => $uid,
                    ':mod' => $item['module_type'],
                    ':rec_id' => $item['record_id'],
                    ':title' => $subject,
                    ':msg' => $sms_msg,
                    ':status' => $email_sent ? 'sent' : 'failed',
                    ':sdate' => $today
                ]);
            }

            // 2. Dispatch SMS
            $sms_sent = false;
            if (!empty($user_phone)) {
                $sms_sent = sendSMSNotification($user_phone, $sms_msg);

                // Log SMS in notification_logs
                $ins_sms = $pdo->prepare("
                    INSERT INTO notification_logs (user_id, type, module_type, record_id, title, message, status, sent_date, sent_at)
                    VALUES (:uid, 'sms', :mod, :rec_id, :title, :msg, :status, :sdate, NOW())
                ");
                $ins_sms->execute([
                    ':uid' => $uid,
                    ':mod' => $item['module_type'],
                    ':rec_id' => $item['record_id'],
                    ':title' => "SMS Alert: " . $item['title'],
                    ':msg' => $sms_msg,
                    ':status' => $sms_sent ? 'sent' : 'failed',
                    ':sdate' => $today
                ]);
            }

            $dispatched[] = [
                'user_id' => $uid,
                'user_email' => $user_email,
                'user_phone' => $user_phone,
                'module_type' => $item['module_type'],
                'record_id' => $item['record_id'],
                'title' => $item['title'],
                'amount' => $item['amount'],
                'days_left' => $item['days_left'],
                'email_status' => $email_sent ? 'sent' : 'skipped/failed',
                'sms_status' => $sms_sent ? 'sent' : 'skipped/failed'
            ];
        }
    }

    return $dispatched;
}
