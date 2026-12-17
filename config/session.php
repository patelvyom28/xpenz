<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_lifetime', 2592000);
    session_set_cookie_params(2592000);
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!function_exists('xpenz_is_ajax')) {
    function xpenz_is_ajax(): bool {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            return true;
        }
        if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
            return true;
        }
        if (isset($_POST['ajax']) || isset($_GET['ajax'])) {
            return true;
        }
        return false;
    }
}

if (!function_exists('xpenz_url')) {
    function xpenz_url(string $path = ''): string {
        $base = '';
        $doc_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $app_root = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
        $doc_root = rtrim($doc_root, '/');
        $app_root = rtrim($app_root, '/');

        if ($doc_root !== '' && $app_root !== '' && stripos($app_root, $doc_root) === 0) {
            $base = substr($app_root, strlen($doc_root));
        } else {
            $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
            foreach (['/auth/', '/admin/', '/modules/', '/includes/', '/config/'] as $marker) {
                $pos = strpos($script, $marker);
                if ($pos !== false) {
                    $base = substr($script, 0, $pos);
                    break;
                }
            }
            if ($base === '' && $script !== '') {
                $base = rtrim(dirname($script), '/');
            }
        }

        $base = rtrim($base, '/');
        $clean_path = ltrim($path, '/');
        return $clean_path !== '' ? ($base . '/' . $clean_path) : ($base !== '' ? $base : '/');
    }
}

if (!function_exists('xpenz_json_response')) {
    function xpenz_json_response(array $payload, int $status_code = 200): void {
        if (!headers_sent()) {
            http_response_code($status_code);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        }
        echo json_encode($payload);
        exit();
    }
}

function csrf_token_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token']) . '">';
}

function verify_csrf_token() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (empty($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
            if (xpenz_is_ajax()) {
                xpenz_json_response([
                    'status' => 'error',
                    'message' => 'CSRF token validation failed. Please refresh the page and try again.'
                ], 403);
            }
            die('CSRF token validation failed. Please refresh the page and try again.');
        }
    }
}

// Automatically verify CSRF on all POST requests
verify_csrf_token();

// Automatically redirect super-admin accounts away from regular user views
function check_admin_route_guard() {
    if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        $script_path = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        // Allow admin files, logout, and cli scripts
        if (php_sapi_name() !== 'cli' && strpos($script_path, '/admin/') === false && strpos($script_path, '/logout.php') === false) {
            $prefix = (strpos($script_path, '/modules/') !== false || strpos($script_path, '/auth/') !== false) 
                ? '../admin/dashboard.php' 
                : 'admin/dashboard.php';
            if (xpenz_is_ajax()) {
                xpenz_json_response([
                    'status' => 'error',
                    'message' => 'Administrator accounts must use the Admin Portal.',
                    'redirect' => xpenz_url('admin/dashboard.php')
                ], 403);
            }
            header("Location: " . $prefix);
            exit();
        }
    }
}
check_admin_route_guard();

// User Session Activity Tracking: Whenever a logged-in user visits or refreshes any page
if (isset($_SESSION['user_id']) && php_sapi_name() !== 'cli') {
    $script_path = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    // Exclude logout request so session termination is not marked active
    if (strpos($script_path, '/logout.php') === false) {
        try {
            require_once __DIR__ . '/db.php';
            if (isset($pdo)) {
                $activity_stmt = $pdo->prepare("UPDATE users SET last_active_at = NOW(), is_active = 1 WHERE id = ?");
                $activity_stmt->execute([$_SESSION['user_id']]);
            }
        } catch (\Throwable $e) {
            // Fail silently to prevent disrupting application execution
        }
    }
}

/**
 * Strict 4-Digit Year Date Validator (1900 to 9999)
 * Enforces YYYY-MM-DD format, ensures year is strictly 4 digits, and verifies calendar validity.
 */
function is_valid_date_4digit($date_str): bool {
    if (empty($date_str) || !is_string($date_str)) {
        return false;
    }
    $trimmed = trim($date_str);
    $date_part = substr($trimmed, 0, 10);
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $date_part)) {
        return false;
    }
    $parts = explode('-', $date_part);
    $year = (int)$parts[0];
    $month = (int)$parts[1];
    $day = (int)$parts[2];
    if ($year < 1900 || $year > 9999) {
        return false;
    }
    return checkdate($month, $day, $year);
}

/**
 * Sanitize user-supplied plain text by trimming whitespace and stripping HTML/PHP tags.
 */
function xpenz_sanitize_text(?string $value): string {
    if ($value === null) {
        return '';
    }
    return trim(strip_tags($value));
}

/**
 * Detect disallowed special characters (< > { } [ ] ; $ = \ /) in text inputs.
 */
function xpenz_has_dangerous_chars(?string $value): bool {
    if ($value === null || $value === '') {
        return false;
    }
    return (bool) preg_match('/[<>\{\}\[\];\$=\\\\\/]/', $value);
}

/**
 * Validate password complexity:
 * Minimum 8 characters, at least 1 uppercase letter, 1 lowercase letter,
 * 1 digit, and 1 special character.
 * Returns empty string when valid, or a descriptive error message when invalid.
 */
function xpenz_validate_password_strength(string $password): string {
    $missing = [];
    if (strlen($password) < 8) {
        $missing[] = 'at least 8 characters';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $missing[] = '1 uppercase letter';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $missing[] = '1 lowercase letter';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $missing[] = '1 digit';
    }
    if (!preg_match('/[^A-Za-z0-9\s]/', $password)) {
        $missing[] = '1 special character';
    }
    if (!empty($missing)) {
        return 'Password must include ' . implode(', ', $missing) . '.';
    }
    return '';
}
?>
