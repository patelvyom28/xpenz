<?php
/**
 * XPenz Unified Sidebar Component
 * Included directly or utilized via includes/navigation.php
 */
require_once __DIR__ . '/navigation.php';

$active_page = $active_page ?? 'dashboard';
$is_root = $is_root ?? (basename(dirname($_SERVER['PHP_SELF'])) !== 'modules');

echo render_sidebar_nav($active_page, $is_root);
