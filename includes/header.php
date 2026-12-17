<?php
/**
 * XPenz Unified Header Component
 * Included directly or utilized via includes/navigation.php
 */
require_once __DIR__ . '/navigation.php';

$user_name = $user_name ?? ($_SESSION['name'] ?? 'User');
$user_email = $user_email ?? ($_SESSION['email'] ?? 'user@xpenz.com');
$initials = $initials ?? (isset($user_name) ? strtoupper(substr($user_name, 0, 2)) : 'XP');
$is_root = $is_root ?? (basename(dirname($_SERVER['PHP_SELF'])) !== 'modules');

echo render_profile_dropdown($user_name, $user_email, $initials, $is_root);
echo render_profile_modals($user_name, $user_email, $initials, $is_root);
