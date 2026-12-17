<?php
/**
 * XPenz Unified Navigation Component Helpers
 * Ensures 100% consistent sidebar links, user dropdown menus, and feedback modals.
 */

if (!function_exists('render_sidebar_nav')) {
    /**
     * Render Desktop Sidebar Navigation Links
     * @param string $active_page Identifier of active page ('dashboard', 'budget', 'transactions', 'subscriptions', 'goals', 'loans', 'analytics', 'pnl_statement', 'settings', 'profile')
     * @param bool $is_root True if called from root (home.php), False if called from subfolder (modules/*.php)
     */
    function render_sidebar_nav($active_page = '', $is_root = false) {
        $prefix = $is_root ? '' : '../';
        $mod_prefix = $is_root ? 'modules/' : '';

        $links = [
            'dashboard'     => ['url' => $prefix . 'home.php',                  'icon' => 'fa-house',                 'label' => 'Dashboard'],
            'budget'        => ['url' => $mod_prefix . 'budget.php',            'icon' => 'fa-wallet',                'label' => 'Budget'],
            'transactions'  => ['url' => $mod_prefix . 'transactions.php',      'icon' => 'fa-list-check',            'label' => 'Transactions'],
            'subscriptions' => ['url' => $mod_prefix . 'subscriptions.php',     'icon' => 'fa-calendar-check',        'label' => 'Subscriptions'],
            'goals'         => ['url' => $mod_prefix . 'goals.php',             'icon' => 'fa-bullseye',              'label' => 'Goals'],
            'loans'         => ['url' => $mod_prefix . 'loans.php',             'icon' => 'fa-building-columns',      'label' => 'Loans'],
            'analytics'     => ['url' => $mod_prefix . 'analytics.php',         'icon' => 'fa-chart-line',            'label' => 'Analytics'],
            'pnl_statement' => ['url' => $mod_prefix . 'pnl_statement.php',     'icon' => 'fa-file-invoice-dollar',   'label' => 'P&L Statement'],
        ];

        $html = '<nav class="nav flex-column gap-1">' . "\n";
        foreach ($links as $key => $item) {
            $active_class = ($active_page === $key) ? ' active' : '';
            $html .= '    <a href="' . htmlspecialchars($item['url']) . '" class="nav-link' . $active_class . ' rounded-3">';
            $html .= '<i class="fa-solid ' . htmlspecialchars($item['icon']) . ' me-3"></i>' . htmlspecialchars($item['label']) . '</a>' . "\n";
        }


        $html .= '</nav>' . "\n";
        return $html;
    }
}

if (!function_exists('render_mobile_nav')) {
    /**
     * Render Mobile Bottom Navigation Bar
     * @param string $active_page Identifier of active page
     * @param bool $is_root True if called from root, False if called from subfolder
     */
    function render_mobile_nav($active_page = '', $is_root = false) {
        $prefix = $is_root ? '' : '../';
        $mod_prefix = $is_root ? 'modules/' : '';

        $links = [
            'dashboard'     => ['url' => $prefix . 'home.php',              'icon' => 'fa-house',                 'label' => 'Home'],
            'budget'        => ['url' => $mod_prefix . 'budget.php',        'icon' => 'fa-wallet',                'label' => 'Budget'],
            'transactions'  => ['url' => $mod_prefix . 'transactions.php',  'icon' => 'fa-receipt',               'label' => 'History'],
            'subscriptions' => ['url' => $mod_prefix . 'subscriptions.php', 'icon' => 'fa-calendar-check',        'label' => 'Subs'],
            'goals'         => ['url' => $mod_prefix . 'goals.php',         'icon' => 'fa-bullseye',              'label' => 'Goals'],
            'loans'         => ['url' => $mod_prefix . 'loans.php',         'icon' => 'fa-building-columns',      'label' => 'Loans'],
            'analytics'     => ['url' => $mod_prefix . 'analytics.php',     'icon' => 'fa-chart-pie',             'label' => 'Analytics'],
            'pnl_statement' => ['url' => $mod_prefix . 'pnl_statement.php', 'icon' => 'fa-file-invoice-dollar',   'label' => 'P&L'],
        ];

        $html = '<div class="mobile-bottom-nav d-md-none">' . "\n";
        foreach ($links as $key => $item) {
            $active_class = ($active_page === $key) ? ' class="active"' : '';
            $html .= '    <a href="' . htmlspecialchars($item['url']) . '"' . $active_class . '>';
            $html .= '<i class="fa-solid ' . htmlspecialchars($item['icon']) . '"></i><span>' . htmlspecialchars($item['label']) . '</span></a>' . "\n";
        }

        $html .= '</div>' . "\n";
        return $html;
    }
}

if (!function_exists('render_feedback_modal')) {
    /**
     * User Feedback Modal removed
     */
    function render_feedback_modal($is_root = false) {
        return '';
    }
}

if (!function_exists('render_profile_dropdown')) {
    /**
     * Render Top-Right User Profile Dropdown Menu
     * @param string $user_name User display name
     * @param string $user_email User email
     * @param string $initials User avatar initials
     * @param bool $is_root True if called from root, False if called from subfolder
     */
    function render_profile_dropdown($user_name, $user_email, $initials, $is_root = false) {
        $prefix = $is_root ? '' : '../';
        $mod_prefix = $is_root ? 'modules/' : '';

        $html = '<div class="dropdown d-inline-block">' . "\n";
        $html .= '    <span class="badge bg-primary rounded-circle avatar-badge dropdown-toggle shadow-sm" type="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="cursor: pointer; width: 42px; height: 42px; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.95rem; border: 2px solid rgba(255, 255, 255, 0.18); transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.2s ease;">' . "\n";
        $html .= '        ' . htmlspecialchars($initials) . "\n";
        $html .= '    </span>' . "\n";
        $html .= '    <ul class="dropdown-menu dropdown-menu-end card-custom p-3 shadow-lg border-secondary" aria-labelledby="profileDropdown" style="min-width: 260px; max-width: calc(100vw - 24px); background-color: var(--card-bg, #131b2e) !important; border-radius: 18px; border: 1px solid rgba(255, 255, 255, 0.1); backdrop-filter: blur(14px);">' . "\n";
        
        // XPenz Account Preview Card
        $html .= '        <li class="px-2 py-3 mb-2 text-center rounded-3" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.06);">' . "\n";
        $html .= '            <div class="mb-2 position-relative d-inline-block">' . "\n";
        $html .= '                <span class="badge bg-primary rounded-circle p-3 fs-3 avatar-badge shadow" role="button" data-bs-toggle="modal" data-bs-target="#editProfileModal" style="width: 64px; height: 64px; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; border: 2px solid rgba(56, 189, 248, 0.45); cursor: pointer;" title="Manage XPenz Account">' . htmlspecialchars($initials) . '</span>' . "\n";
        $html .= '            </div>' . "\n";
        $html .= '            <span class="fw-bold d-block text-white fs-6 user-display-name">' . htmlspecialchars($user_name) . '</span>' . "\n";
        $html .= '            <small class="text-subtle d-block mb-3 user-display-email" style="word-break: break-all;">' . htmlspecialchars($user_email) . '</small>' . "\n";
        $html .= '            <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3 py-1.5 w-100 fw-semibold d-flex align-items-center justify-content-center gap-2" data-bs-toggle="modal" data-bs-target="#editProfileModal" style="border-color: rgba(255, 255, 255, 0.2); font-size: 0.82rem; transition: all 0.2s;">' . "\n";
        $html .= '                <i class="fa-solid fa-user-gear text-primary"></i> Manage XPenz Account' . "\n";
        $html .= '            </button>' . "\n";
        $html .= '        </li>' . "\n";

        // Dropdown Action Links
        $html .= '        <li><a class="dropdown-item rounded-2 text-white py-2 mb-1 d-flex align-items-center" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#editProfileModal"><i class="fa-solid fa-user-pen me-2.5 text-primary" style="width: 18px;"></i> Edit Profile Information</a></li>' . "\n";
        $html .= '        <li><a class="dropdown-item rounded-2 text-white py-2 mb-1 d-flex align-items-center" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#changePasswordModal"><i class="fa-solid fa-key me-2.5 text-warning" style="width: 18px;"></i> Change Password</a></li>' . "\n";
        $html .= '        <li><a class="dropdown-item rounded-2 text-white py-2 mb-1 d-flex align-items-center" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#settingsModal"><i class="fa-solid fa-gear me-2.5 text-info" style="width: 18px;"></i> Settings</a></li>' . "\n";
        $html .= '        <li><hr class="dropdown-divider border-secondary my-1"></li>' . "\n";
        $html .= '        <li><a class="dropdown-item rounded-2 text-danger py-2 mt-1 d-flex align-items-center btn-logout-confirm" href="' . htmlspecialchars($prefix . 'auth/logout.php') . '" data-action="logout" data-title="Confirm Logout?" data-question="Are you sure you want to log out of XPenz?" data-desc="Your current session will be ended safely. You will need to sign in again to access your dashboard."><i class="fa-solid fa-right-from-bracket me-2.5" style="width: 18px;"></i> Logout</a></li>' . "\n";
        $html .= '    </ul>' . "\n";
        $html .= '</div>' . "\n";

        // Automatically inject modals if not on home.php (home.php injects cleanly before </body>)
        $current_script = basename($_SERVER['PHP_SELF'] ?? '');
        if ($current_script !== 'home.php' && empty($GLOBALS['xpenz_profile_modals_rendered'])) {
            $html .= render_profile_modals($user_name, $user_email, $initials, $is_root);
        }

        return $html;
    }
}

if (!function_exists('render_profile_modals')) {
    /**
     * Render Complete HTML Modals for Edit Profile & Change Password
     * @param string $user_name User display name
     * @param string $user_email User email
     * @param string $initials User avatar initials
     * @param bool $is_root True if called from root, False if called from subfolder
     */
    function render_profile_modals($user_name, $user_email, $initials, $is_root = false) {
        if (!empty($GLOBALS['xpenz_profile_modals_rendered'])) {
            return '';
        }
        $GLOBALS['xpenz_profile_modals_rendered'] = true;

        $mod_prefix = $is_root ? 'modules/' : '';
        $asset_prefix = $is_root ? '' : '../';
        $endpoint = $mod_prefix . 'profile.php';
        $settings_endpoint = $mod_prefix . 'settings.php';
        $csrf_token = $_SESSION['csrf_token'] ?? '';

        // Fetch User Preferences (Currency, Date Format, Time Format)
        $user_pref = [
            'currency' => $_SESSION['currency'] ?? 'INR',
            'date_format' => $_SESSION['date_format'] ?? 'dd-MM-yyyy',
            'time_format' => $_SESSION['time_format'] ?? '12-Hour'
        ];
        if (isset($_SESSION['user_id'])) {
            $db = $GLOBALS['pdo'] ?? null;
            if ($db) {
                try {
                    $pref_stmt = $db->prepare("SELECT currency, date_format, time_format FROM users WHERE id = :id");
                    $pref_stmt->execute([':id' => $_SESSION['user_id']]);
                    $pref_row = $pref_stmt->fetch(PDO::FETCH_ASSOC);
                    if ($pref_row) {
                        if (!empty($pref_row['currency'])) $user_pref['currency'] = $pref_row['currency'];
                        if (!empty($pref_row['date_format'])) $user_pref['date_format'] = $pref_row['date_format'];
                        if (!empty($pref_row['time_format'])) $user_pref['time_format'] = $pref_row['time_format'];
                        $_SESSION['currency'] = $user_pref['currency'];
                        $_SESSION['date_format'] = $user_pref['date_format'];
                        $_SESSION['time_format'] = $user_pref['time_format'];
                    }
                } catch (\Exception $e) {
                    // Fallback to defaults
                }
            }
        }

        $html = '
<!-- ========================================== -->
<!-- 1. EDIT PROFILE INFORMATION MODAL          -->
<!-- ========================================== -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true" data-endpoint="' . htmlspecialchars($endpoint) . '">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content border-0 text-white shadow-2xl" style="background: linear-gradient(155deg, #131b2e 0%, #0c1220 100%); border-radius: 20px; border: 1px solid rgba(255, 255, 255, 0.12) !important; box-shadow: 0 25px 60px rgba(0, 0, 0, 0.7); overflow: hidden;">
            
            <div class="modal-header border-bottom border-secondary border-opacity-25 pb-3 pt-3.5 px-4 d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold text-white d-flex align-items-center gap-2 mb-0" id="editProfileModalLabel" style="font-size: 1.05rem;">
                    <i class="fa-solid fa-user-pen text-primary"></i> Edit Profile Information
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="opacity: 0.85;"></button>
            </div>

            <form id="xpenzEditProfileForm" class="needs-validation" novalidate onsubmit="xpenzHandleProfileSubmit(event)">
                <div class="modal-body px-4 py-3">
                    <input type="hidden" name="csrf_token" value="' . htmlspecialchars($csrf_token) . '">
                    <input type="hidden" name="update_profile" value="1">

                    <!-- Inline Feedback Alert -->
                    <div id="editProfileAlert" class="alert d-none mb-3 py-2 px-3 rounded-3 small" role="alert"></div>

                    <!-- Current Avatar Preview & Details -->
                    <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-3" style="background: rgba(56, 189, 248, 0.06); border: 1px solid rgba(56, 189, 248, 0.16);">
                        <span class="badge bg-primary rounded-circle avatar-badge modal-avatar-preview shadow-sm" style="width: 46px; height: 46px; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.1rem; border: 2px solid rgba(56, 189, 248, 0.45); flex-shrink: 0;">
                            ' . htmlspecialchars($initials) . '
                        </span>
                        <div class="overflow-hidden">
                            <span class="text-white fw-bold d-block small user-display-name text-truncate">' . htmlspecialchars($user_name) . '</span>
                            <span class="text-subtle d-block text-truncate user-display-email" style="font-size: 0.76rem;">' . htmlspecialchars($user_email) . '</span>
                        </div>
                    </div>

                    <!-- Full Name Field -->
                    <div class="mb-3">
                        <label class="form-label small text-subtle fw-semibold mb-1" for="edit_profile_name">Full Name <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <span class="input-group-text bg-dark border-secondary text-subtle" style="border-color: rgba(255,255,255,0.12) !important;"><i class="fa-solid fa-user"></i></span>
                            <input type="text" id="edit_profile_name" name="name" class="form-control bg-dark text-white border-secondary" style="border-color: rgba(255,255,255,0.12) !important;" value="' . htmlspecialchars($user_name) . '" placeholder="Enter full name" required oninput="xpenzLiveAvatarPreview(this.value)">
                            <div class="invalid-feedback">Please enter a valid full name without special characters.</div>
                        </div>
                    </div>

                    <!-- Email Address Field -->
                    <div class="mb-2">
                        <label class="form-label small text-subtle fw-semibold mb-1" for="edit_profile_email">Email Address <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <span class="input-group-text bg-dark border-secondary text-subtle" style="border-color: rgba(255,255,255,0.12) !important;"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" id="edit_profile_email" name="email" class="form-control bg-dark text-white border-secondary" style="border-color: rgba(255,255,255,0.12) !important;" value="' . htmlspecialchars($user_email) . '" placeholder="Enter email address" required>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top border-secondary border-opacity-25 px-4 py-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary px-3 btn-sm rounded-2" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="editProfileSubmitBtn" class="btn btn-primary px-4 btn-sm rounded-2 fw-semibold d-flex align-items-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Save Changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 2. CHANGE PASSWORD MODAL                   -->
<!-- ========================================== -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true" data-endpoint="' . htmlspecialchars($endpoint) . '">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
        <div class="modal-content border-0 text-white shadow-2xl" style="background: linear-gradient(155deg, #131b2e 0%, #0c1220 100%); border-radius: 20px; border: 1px solid rgba(255, 255, 255, 0.12) !important; box-shadow: 0 25px 60px rgba(0, 0, 0, 0.7); overflow: hidden;">
            
            <div class="modal-header border-bottom border-secondary border-opacity-25 pb-3 pt-3.5 px-4 d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold text-white d-flex align-items-center gap-2 mb-0" id="changePasswordModalLabel" style="font-size: 1.05rem;">
                    <i class="fa-solid fa-key text-warning"></i> Change Password
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="opacity: 0.85;"></button>
            </div>

            <form id="xpenzChangePasswordForm" class="needs-validation" novalidate onsubmit="xpenzHandlePasswordSubmit(event)">
                <div class="modal-body px-4 py-3">
                    <input type="hidden" name="csrf_token" value="' . htmlspecialchars($csrf_token) . '">
                    <input type="hidden" name="change_password" value="1">

                    <!-- Inline Feedback Alert -->
                    <div id="changePasswordAlert" class="alert d-none mb-3 py-2 px-3 rounded-3 small" role="alert"></div>

                    <!-- Security Info Box -->
                    <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-3" style="background: rgba(245, 158, 11, 0.06); border: 1px solid rgba(245, 158, 11, 0.2);">
                        <div class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="background: rgba(245, 158, 11, 0.15); width: 38px; height: 38px; color: #fbbf24; flex-shrink: 0;">
                            <i class="fa-solid fa-shield-halved fs-5"></i>
                        </div>
                        <div>
                            <strong class="text-white d-block small">Direct Password Update</strong>
                            <span class="text-subtle" style="font-size: 0.76rem;">No current password needed. Enter your new password below.</span>
                        </div>
                    </div>

                    <!-- New Password Field -->
                    <div class="mb-3">
                        <label class="form-label small text-subtle fw-semibold mb-1" for="change_pass_new">New Password <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <span class="input-group-text bg-dark border-secondary text-subtle" style="border-color: rgba(255,255,255,0.12) !important;"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" id="change_pass_new" name="new_password" class="form-control bg-dark text-white border-secondary" style="border-color: rgba(255,255,255,0.12) !important;" placeholder="Min 8 chars (A-Z, a-z, 0-9, symbol)" minlength="8" data-strong-password="true" required oninput="xpenzCheckPasswordMatch()">
                            <button type="button" class="btn btn-outline-secondary border-secondary text-subtle" style="border-color: rgba(255,255,255,0.12) !important;" onclick="xpenzTogglePassVisibility(\'change_pass_new\', this)">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                            <div class="invalid-feedback">Password must be at least 8 characters and include 1 uppercase letter, 1 lowercase letter, 1 digit, and 1 special character.</div>
                        </div>
                        <div class="form-text text-subtle" style="font-size: 0.72rem;">Min 8 chars: 1 uppercase, 1 lowercase, 1 digit &amp; 1 special character.</div>
                    </div>

                    <!-- Confirm New Password Field -->
                    <div class="mb-2">
                        <label class="form-label small text-subtle fw-semibold mb-1" for="change_pass_confirm">Confirm New Password <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <span class="input-group-text bg-dark border-secondary text-subtle" style="border-color: rgba(255,255,255,0.12) !important;"><i class="fa-solid fa-lock-open"></i></span>
                            <input type="password" id="change_pass_confirm" name="confirm_password" class="form-control bg-dark text-white border-secondary" style="border-color: rgba(255,255,255,0.12) !important;" placeholder="Re-enter new password" minlength="8" required oninput="xpenzCheckPasswordMatch()">
                            <button type="button" class="btn btn-outline-secondary border-secondary text-subtle" style="border-color: rgba(255,255,255,0.12) !important;" onclick="xpenzTogglePassVisibility(\'change_pass_confirm\', this)">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                            <div class="invalid-feedback">Please confirm your new password.</div>
                        </div>
                    </div>

                    <!-- Live Password Match Helper -->
                    <div id="changePassMatchHint" class="small mb-2" style="font-size: 0.78rem; min-height: 20px;"></div>
                </div>

                <div class="modal-footer border-top border-secondary border-opacity-25 px-4 py-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary px-3 btn-sm rounded-2" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="changePasswordSubmitBtn" class="btn btn-warning text-dark px-4 btn-sm rounded-2 fw-bold d-flex align-items-center gap-2">
                        <i class="fa-solid fa-key"></i>
                        <span>Update Password</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 3. SETTINGS MODAL POPUP                    -->
<!-- ========================================== -->
<div class="modal fade" id="settingsModal" tabindex="-1" aria-labelledby="settingsModalLabel" aria-hidden="true" data-endpoint="' . htmlspecialchars($settings_endpoint) . '" data-csrf="' . htmlspecialchars($csrf_token) . '">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 530px;">
        <div class="modal-content border-0 text-white shadow-2xl" style="background: linear-gradient(155deg, #131b2e 0%, #0c1220 100%); border-radius: 20px; border: 1px solid rgba(255, 255, 255, 0.12) !important; box-shadow: 0 25px 60px rgba(0, 0, 0, 0.7); overflow: hidden;">
            
            <!-- Header -->
            <div class="modal-header border-bottom border-secondary border-opacity-25 pb-3 pt-3.5 px-4 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="background: rgba(14, 165, 233, 0.15); width: 36px; height: 36px; color: #38bdf8;">
                        <i class="fa-solid fa-gear fs-6"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="settingsModalLabel" style="font-size: 1.05rem;">
                            XPenz Settings
                        </h5>
                        <small class="text-subtle" style="font-size: 0.73rem;">Preferences & System Configuration</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" style="opacity: 0.85;"></button>
            </div>

            <!-- Body -->
            <div class="modal-body px-4 py-3">

                <!-- Section 1: Localization & Formats -->
                <div class="small fw-bold text-uppercase text-subtle mb-2 px-1" style="font-size: 0.72rem; letter-spacing: 0.8px;">Localization & Formats</div>
                <div class="rounded-3 p-3 mb-3" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.07);">
                    
                    <!-- Currency -->
                    <div class="d-flex align-items-center justify-content-between gap-3 pb-2.5 mb-2.5 border-bottom border-secondary border-opacity-25">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="background: rgba(234, 179, 8, 0.15); width: 32px; height: 32px; color: #facc15;">
                                <i class="fa-solid fa-coins" style="font-size: 0.85rem;"></i>
                            </span>
                            <div>
                                <span class="d-block fw-semibold text-white small">Currency</span>
                                <small class="text-subtle d-block" style="font-size: 0.73rem;">Monetary symbol</small>
                            </div>
                        </div>
                        <select id="xpenzSettingCurrency" class="form-select form-select-sm bg-dark text-white border-secondary rounded-2" style="width: 145px; font-size: 0.8rem; border-color: rgba(255,255,255,0.15) !important;" onchange="xpenzSaveSetting(\'currency\', this.value)">
                            <option value="INR" ' . ($user_pref['currency'] == 'INR' ? 'selected' : '') . '>₹ INR (Rupee)</option>
                            <option value="USD" ' . ($user_pref['currency'] == 'USD' ? 'selected' : '') . '>$ USD (Dollar)</option>
                            <option value="EUR" ' . ($user_pref['currency'] == 'EUR' ? 'selected' : '') . '>€ EUR (Euro)</option>
                            <option value="GBP" ' . ($user_pref['currency'] == 'GBP' ? 'selected' : '') . '>£ GBP (Pound)</option>
                            <option value="JPY" ' . ($user_pref['currency'] == 'JPY' ? 'selected' : '') . '>¥ JPY (Yen)</option>
                        </select>
                    </div>

                    <!-- Date Format -->
                    <div class="d-flex align-items-center justify-content-between gap-3 pb-2.5 mb-2.5 border-bottom border-secondary border-opacity-25">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="background: rgba(56, 189, 248, 0.15); width: 32px; height: 32px; color: #38bdf8;">
                                <i class="fa-solid fa-calendar-day" style="font-size: 0.85rem;"></i>
                            </span>
                            <div>
                                <span class="d-block fw-semibold text-white small">Date Format</span>
                                <small class="text-subtle d-block" style="font-size: 0.73rem;">Transaction dates</small>
                            </div>
                        </div>
                        <select id="xpenzSettingDateFormat" class="form-select form-select-sm bg-dark text-white border-secondary rounded-2" style="width: 145px; font-size: 0.8rem; border-color: rgba(255,255,255,0.15) !important;" onchange="xpenzSaveSetting(\'date_format\', this.value)">
                            <option value="dd-mm-yyyy" ' . (strtolower($user_pref['date_format']) == 'dd-mm-yyyy' ? 'selected' : '') . '>dd-mm-yyyy</option>
                            <option value="dd-MMM-yyyy" ' . (strtolower($user_pref['date_format']) == 'dd-mmm-yyyy' ? 'selected' : '') . '>dd-MMM-yyyy</option>
                            <option value="yyyy-MM-dd" ' . (strtolower($user_pref['date_format']) == 'yyyy-mm-dd' ? 'selected' : '') . '>yyyy-MM-dd</option>
                        </select>
                    </div>

                    <!-- Time Format -->
                    <div class="d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="background: rgba(168, 85, 247, 0.15); width: 32px; height: 32px; color: #c084fc;">
                                <i class="fa-solid fa-clock" style="font-size: 0.85rem;"></i>
                            </span>
                            <div>
                                <span class="d-block fw-semibold text-white small">Time Format</span>
                                <small class="text-subtle d-block" style="font-size: 0.73rem;">Clock format</small>
                            </div>
                        </div>
                        <select id="xpenzSettingTimeFormat" class="form-select form-select-sm bg-dark text-white border-secondary rounded-2" style="width: 145px; font-size: 0.8rem; border-color: rgba(255,255,255,0.15) !important;" onchange="xpenzSaveSetting(\'time_format\', this.value)">
                            <option value="12-Hour" ' . (strtolower($user_pref['time_format']) == '12-hour' ? 'selected' : '') . '>12-Hour (hh:mm a)</option>
                            <option value="24-Hour" ' . (strtolower($user_pref['time_format']) == '24-hour' ? 'selected' : '') . '>24-Hour (HH:mm)</option>
                        </select>
                    </div>
                </div>

                <!-- Section 2: Accounts & Categories -->
                <div class="small fw-bold text-uppercase text-subtle mb-2 px-1" style="font-size: 0.72rem; letter-spacing: 0.8px;">Accounts & Categories</div>
                <div class="rounded-3 p-3 mb-3" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.07);">
                    
                    <!-- Category Management -->
                    <div class="d-flex align-items-center justify-content-between gap-3 pb-2.5 mb-2.5 border-bottom border-secondary border-opacity-25">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="background: rgba(16, 185, 129, 0.15); width: 32px; height: 32px; color: #34d399;">
                                <i class="fa-solid fa-tags" style="font-size: 0.85rem;"></i>
                            </span>
                            <div>
                                <span class="d-block fw-semibold text-white small">Category Management</span>
                                <small class="text-subtle d-block" style="font-size: 0.73rem;">Manage active categories</small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 py-1" onclick="xpenzToggleCategoriesView()" style="font-size: 0.78rem;">
                            <i class="fa-solid fa-list me-1"></i> View Categories
                        </button>
                    </div>

                    <!-- Category Collapse View -->
                    <div id="xpenzCategoriesCollapse" class="d-none pb-2.5 mb-2.5 border-bottom border-secondary border-opacity-25">
                        <div class="p-2.5 rounded-2" style="background: rgba(15, 23, 42, 0.7); border: 1px solid rgba(255, 255, 255, 0.06);">
                            <div class="d-flex flex-wrap gap-1.5 mb-2">
                                <span class="badge bg-secondary bg-opacity-40 text-light py-1 px-2 fw-normal" style="font-size: 0.72rem;">Food & Snacks</span>
                                <span class="badge bg-secondary bg-opacity-40 text-light py-1 px-2 fw-normal" style="font-size: 0.72rem;">Bills & Utilities</span>
                                <span class="badge bg-secondary bg-opacity-40 text-light py-1 px-2 fw-normal" style="font-size: 0.72rem;">Grocery</span>
                                <span class="badge bg-secondary bg-opacity-40 text-light py-1 px-2 fw-normal" style="font-size: 0.72rem;">Shopping</span>
                                <span class="badge bg-secondary bg-opacity-40 text-light py-1 px-2 fw-normal" style="font-size: 0.72rem;">Entertainment</span>
                                <span class="badge bg-secondary bg-opacity-40 text-light py-1 px-2 fw-normal" style="font-size: 0.72rem;">Transport</span>
                                <span class="badge bg-secondary bg-opacity-40 text-light py-1 px-2 fw-normal" style="font-size: 0.72rem;">Healthcare</span>
                                <span class="badge bg-secondary bg-opacity-40 text-light py-1 px-2 fw-normal" style="font-size: 0.72rem;">EMI & Loans</span>
                                <span class="badge bg-secondary bg-opacity-40 text-light py-1 px-2 fw-normal" style="font-size: 0.72rem;">Salary</span>
                                <span class="badge bg-secondary bg-opacity-40 text-light py-1 px-2 fw-normal" style="font-size: 0.72rem;">Rent</span>
                                <span class="badge bg-secondary bg-opacity-40 text-light py-1 px-2 fw-normal" style="font-size: 0.72rem;">Other Expense</span>
                            </div>
                            <small class="text-subtle d-block" style="font-size: 0.72rem;">Categories are automatically categorized in Transactions and Budget Planner.</small>
                        </div>
                    </div>

                    <!-- Payment Mode -->
                    <div class="d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="background: rgba(249, 115, 22, 0.15); width: 32px; height: 32px; color: #fb923c;">
                                <i class="fa-solid fa-wallet" style="font-size: 0.85rem;"></i>
                            </span>
                            <div>
                                <span class="d-block fw-semibold text-white small">Payment Mode</span>
                                <small class="text-subtle d-block" style="font-size: 0.73rem;">Cash Wallet & UPI / Online</small>
                            </div>
                        </div>
                        <div class="d-flex gap-1.5">
                            <span class="badge bg-success bg-opacity-20 text-success border border-success border-opacity-25 px-2.5 py-1 rounded-pill" style="font-size: 0.74rem;">
                                <i class="fa-solid fa-money-bill-wave me-1"></i> Cash Wallet
                            </span>
                            <span class="badge bg-info bg-opacity-20 text-info border border-info border-opacity-25 px-2.5 py-1 rounded-pill" style="font-size: 0.74rem;">
                                <i class="fa-solid fa-mobile-screen me-1"></i> UPI / Online
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Data & Support -->
                <div class="small fw-bold text-uppercase text-subtle mb-2 px-1" style="font-size: 0.72rem; letter-spacing: 0.8px;">Data & Support</div>
                <div class="rounded-3 p-3 mb-1" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.07);">
                    
                    <!-- Database (Export / Backup) -->
                    <div class="d-flex align-items-center justify-content-between gap-3 pb-2.5 mb-2.5 border-bottom border-secondary border-opacity-25">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="background: rgba(14, 165, 233, 0.15); width: 32px; height: 32px; color: #38bdf8;">
                                <i class="fa-solid fa-database" style="font-size: 0.85rem;"></i>
                            </span>
                            <div>
                                <span class="d-block fw-semibold text-white small">Database Backup</span>
                                <small class="text-subtle d-block" style="font-size: 0.73rem;">Export data to CSV spreadsheet</small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1.5" onclick="xpenzExportDatabase()" style="font-size: 0.78rem;">
                            <i class="fa-solid fa-file-arrow-up"></i> Export Backup
                        </button>
                    </div>

                    <!-- Suggestion / Contact Us -->
                    <div class="d-flex align-items-center justify-content-between gap-3 pb-2.5 mb-2.5 border-bottom border-secondary border-opacity-25">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="background: rgba(244, 63, 94, 0.15); width: 32px; height: 32px; color: #fb7185;">
                                <i class="fa-solid fa-envelope" style="font-size: 0.85rem;"></i>
                            </span>
                            <div>
                                <span class="d-block fw-semibold text-white small">Suggestion & Support</span>
                                <a href="mailto:support@xpenz.com" class="text-info text-decoration-none d-block" style="font-size: 0.73rem;">support@xpenz.com</a>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3 py-1" onclick="xpenzToggleFeedbackBox()" style="font-size: 0.78rem;">
                            <i class="fa-solid fa-paper-plane me-1"></i> Send Feedback
                        </button>
                    </div>

                    <!-- Expandable Suggestion / Feedback Box -->
                    <div id="xpenzFeedbackCollapse" class="d-none pb-2.5 mb-2.5 border-bottom border-secondary border-opacity-25">
                        <form onsubmit="xpenzSubmitSuggestion(event)" class="p-2.5 rounded-2 needs-validation" novalidate style="background: rgba(15, 23, 42, 0.7); border: 1px solid rgba(255, 255, 255, 0.06);">
                            <label class="form-label small text-subtle fw-semibold mb-1" for="xpenz_feedback_text" style="font-size: 0.74rem;">Your Message / Suggestion:</label>
                            <textarea id="xpenz_feedback_text" class="form-control form-control-sm bg-dark text-white border-secondary mb-2" rows="2" placeholder="Write your suggestion or feedback here..." required style="font-size: 0.8rem; border-color: rgba(255,255,255,0.15) !important;"></textarea>
                            <div class="invalid-feedback mb-2">Please enter valid feedback without special characters.</div>
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0.5 px-2.5" onclick="xpenzToggleFeedbackBox()" style="font-size: 0.75rem;">Cancel</button>
                                <button type="submit" id="xpenzFeedbackSubmitBtn" class="btn btn-primary btn-sm py-0.5 px-3 fw-semibold" style="font-size: 0.75rem;">Submit</button>
                            </div>
                        </form>
                    </div>

                    <!-- App Version -->
                    <div class="d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-2.5">
                            <span class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="background: rgba(16, 185, 129, 0.15); width: 32px; height: 32px; color: #34d399;">
                                <i class="fa-solid fa-shield-halved" style="font-size: 0.85rem;"></i>
                            </span>
                            <div>
                                <span class="d-block fw-semibold text-white small">App Version</span>
                                <small class="text-subtle d-block" style="font-size: 0.73rem;">XPenz Expense Tracker</small>
                            </div>
                        </div>
                        <span class="badge rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1" style="background: rgba(16, 185, 129, 0.18); color: #34d399; border: 1px solid rgba(52, 211, 153, 0.35); font-size: 0.78rem;">
                            <i class="fa-solid fa-circle-check"></i> Version 1.0.0 Pro
                        </span>
                    </div>
                </div>

            </div>

            <!-- Footer -->
            <div class="modal-footer border-top border-secondary border-opacity-25 px-4 py-2.5 d-flex justify-content-end">
                <button type="button" class="btn btn-outline-secondary px-3.5 btn-sm rounded-2" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- XPenz Floating Modern Toast Container -->
<div id="xpenzToastContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1095; pointer-events: none;"></div>

<style>
.modal {
    z-index: 1055 !important;
}
.modal-backdrop {
    z-index: 1050 !important;
}
@keyframes xpenzToastSlideIn {
    from { opacity: 0; transform: translateY(-20px) scale(0.96); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
.xpenz-toast-card {
    pointer-events: auto;
    border-radius: 14px;
    min-width: 310px;
    max-width: 420px;
    box-shadow: 0 14px 35px rgba(0, 0, 0, 0.45);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.12);
    animation: xpenzToastSlideIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
</style>

<script>
window.XPENZ_CSRF_TOKEN = "' . htmlspecialchars($csrf_token) . '";

// 1. Relocate modals directly to <body> to prevent stacking context freeze
(function xpenzEnsureModalsInBody() {
    function moveToBody() {
        ["editProfileModal", "changePasswordModal", "settingsModal", "xpenzToastContainer"].forEach(function(id) {
            var el = document.getElementById(id);
            if (el && el.parentElement && el.parentElement !== document.body) {
                document.body.appendChild(el);
            }
        });
    }
    moveToBody();
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", moveToBody);
    }
    document.addEventListener("show.bs.modal", function(e) {
        if (e.target && (e.target.id === "editProfileModal" || e.target.id === "changePasswordModal" || e.target.id === "settingsModal")) {
            if (e.target.parentElement !== document.body) {
                document.body.appendChild(e.target);
            }
        }
    });
})();

// 2. Global Modal Backdrop & Frozen Screen Restorer
(function initBackdropCleanup() {
    function cleanBackdrops() {
        if (!document.querySelector(".modal.show")) {
            document.body.classList.remove("modal-open");
            document.body.style.overflow = "";
            document.body.style.paddingRight = "";
            document.querySelectorAll(".modal-backdrop").forEach(function(b) {
                b.remove();
            });
        }
    }

    document.addEventListener("hidden.bs.modal", cleanBackdrops);

    // Dismiss modal cleanly
    window.xpenzCloseModal = function(modalId) {
        var modalEl = document.getElementById(modalId);
        if (modalEl) {
            if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
                var inst = bootstrap.Modal.getInstance(modalEl) || bootstrap.Modal.getOrCreateInstance(modalEl);
                if (inst) inst.hide();
            } else {
                modalEl.classList.remove("show");
                modalEl.style.display = "none";
            }
        }
        setTimeout(cleanBackdrops, 150);
    };

    // Outside click dismiss guarantee
    document.addEventListener("click", function(e) {
        if (e.target && (e.target.id === "editProfileModal" || e.target.id === "changePasswordModal" || e.target.id === "settingsModal")) {
            window.xpenzCloseModal(e.target.id);
        }
    });
})();

// 3. Live Avatar Initials Preview
function xpenzLiveAvatarPreview(name) {
    function calcInit(str) {
        if (!str || !str.trim()) return "XP";
        var words = str.trim().split(/\s+/);
        if (words.length >= 2) {
            return (words[0].charAt(0) + words[words.length - 1].charAt(0)).toUpperCase();
        }
        return str.trim().substring(0, 2).toUpperCase();
    }
    var initials = calcInit(name);
    document.querySelectorAll(".modal-avatar-preview").forEach(function(el) {
        el.textContent = initials;
    });
}

// 4. Toggle Password Visibility
function xpenzTogglePassVisibility(inputId, btn) {
    var input = document.getElementById(inputId);
    if (!input) return;
    var icon = btn.querySelector("i");
    if (input.type === "password") {
        input.type = "text";
        if (icon) icon.className = "fa-solid fa-eye-slash";
    } else {
        input.type = "password";
        if (icon) icon.className = "fa-solid fa-eye";
    }
}

// 5. Live Password Match Checker
function xpenzCheckPasswordMatch() {
    var newPass = document.getElementById("change_pass_new")?.value || "";
    var confirmPass = document.getElementById("change_pass_confirm")?.value || "";
    var hint = document.getElementById("changePassMatchHint");
    if (!hint) return;

    if (!newPass && !confirmPass) {
        hint.innerHTML = "";
        return;
    }

    var pwdErr = (typeof window.xpenzValidatePasswordStrength === "function")
        ? window.xpenzValidatePasswordStrength(newPass)
        : (newPass.length < 8 ? "Password must be at least 8 characters." : "");
    if (pwdErr) {
        hint.innerHTML = \'<span class="text-warning"><i class="fa-solid fa-circle-exclamation me-1"></i>\' + pwdErr + \'</span>\';
        return;
    }

    if (confirmPass && newPass === confirmPass) {
        hint.innerHTML = \'<span class="text-success"><i class="fa-solid fa-circle-check me-1"></i>Passwords match!</span>\';
    } else if (confirmPass) {
        hint.innerHTML = \'<span class="text-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Passwords do not match</span>\';
    } else {
        hint.innerHTML = \'<span class="text-info"><i class="fa-solid fa-info-circle me-1"></i>Please re-enter to confirm password</span>\';
    }
}

// 6. Modern Floating Toast Notification
function xpenzShowToast(message, type = "success") {
    var container = document.getElementById("xpenzToastContainer");
    if (!container) return;

    var isSuccess = type === "success";
    var toastId = "xpenzToast_" + Date.now();
    var bgGradient = isSuccess 
        ? "linear-gradient(135deg, rgba(16, 185, 129, 0.95) 0%, rgba(5, 150, 105, 0.95) 100%)" 
        : "linear-gradient(135deg, rgba(239, 68, 68, 0.95) 0%, rgba(185, 28, 28, 0.95) 100%)";
    var icon = isSuccess ? "fa-circle-check" : "fa-circle-exclamation";
    var title = isSuccess ? "Success" : "Error";

    var toastHtml = `
        <div id="${toastId}" class="toast align-items-center text-white border-0 shadow-lg mb-2 xpenz-toast-card" role="alert" aria-live="assertive" aria-atomic="true" style="background: ${bgGradient};">
            <div class="d-flex align-items-center p-3">
                <i class="fa-solid ${icon} fs-4 me-3"></i>
                <div class="me-auto">
                    <strong class="d-block mb-0.5" style="font-size: 0.9rem;">${title}</strong>
                    <div style="font-size: 0.83rem; opacity: 0.96;">${message}</div>
                </div>
                <button type="button" class="btn-close btn-close-white me-1 m-auto" onclick="document.getElementById(\'${toastId}\')?.remove()" aria-label="Close"></button>
            </div>
        </div>
    `;

    container.insertAdjacentHTML("beforeend", toastHtml);
    setTimeout(function() {
        var el = document.getElementById(toastId);
        if (el) {
            el.style.opacity = "0";
            el.style.transform = "translateY(-10px)";
            el.style.transition = "all 0.3s ease";
            setTimeout(function() { el.remove(); }, 300);
        }
    }, 3500);
}

// 7. AJAX: Edit Profile Form Submission
async function xpenzHandleProfileSubmit(event) {
    event.preventDefault();
    var form = event.target;
    var modalEl = document.getElementById("editProfileModal");
    var endpoint = modalEl?.getAttribute("data-endpoint") || (window.location.pathname.indexOf("/modules/") !== -1 ? "profile.php" : "modules/profile.php");
    var submitBtn = document.getElementById("editProfileSubmitBtn");
    var alertBox = document.getElementById("editProfileAlert");
    
    var nameInput = document.getElementById("edit_profile_name");
    var emailInput = document.getElementById("edit_profile_email");
    var name = nameInput?.value.trim() || "";
    var email = emailInput?.value.trim() || "";

    if (!name || !email) {
        if (alertBox) {
            alertBox.className = "alert alert-danger mb-3 py-2 px-3 rounded-3 small";
            alertBox.innerHTML = \'<i class="fa-solid fa-circle-exclamation me-2"></i>Full Name and Email Address cannot be empty.\';
        }
        return;
    }

    var originalBtnHtml = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = \'<span class="spinner-border spinner-border-sm me-2" role="status"></span>Saving...\';

    try {
        var formData = new FormData(form);
        var response = await fetch(endpoint, {
            method: "POST",
            body: formData,
            headers: { "X-Requested-With": "XMLHttpRequest" }
        });

        var data = await response.json();

        if (data.status === "success") {
            if (data.user) {
                document.querySelectorAll(".avatar-badge").forEach(function(el) {
                    el.textContent = data.user.initials;
                });
                document.querySelectorAll(".user-display-name").forEach(function(el) {
                    el.textContent = data.user.name;
                });
                document.querySelectorAll(".user-display-email").forEach(function(el) {
                    el.textContent = data.user.email;
                });
                if (nameInput) nameInput.value = data.user.name;
                if (emailInput) emailInput.value = data.user.email;
            }

            if (alertBox) {
                alertBox.className = "alert d-none mb-3 py-2 px-3 rounded-3 small";
                alertBox.innerHTML = "";
            }

            xpenzCloseModal("editProfileModal");
            xpenzShowToast(data.message || "Profile updated successfully!", "success");
        } else {
            if (alertBox) {
                alertBox.className = "alert alert-danger mb-3 py-2 px-3 rounded-3 small";
                alertBox.innerHTML = \'<i class="fa-solid fa-circle-exclamation me-2"></i>\' + (data.message || "Error updating profile.");
            }
            xpenzShowToast(data.message || "Failed to update profile.", "error");
        }
    } catch (err) {
        console.error("Profile update error:", err);
        if (alertBox) {
            alertBox.className = "alert alert-danger mb-3 py-2 px-3 rounded-3 small";
            alertBox.innerHTML = \'<i class="fa-solid fa-circle-exclamation me-2"></i>An unexpected error occurred. Please try again.\';
        }
        xpenzShowToast("Network error while updating profile.", "error");
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnHtml;
    }
}

// 8. AJAX: Change Password Form Submission
async function xpenzHandlePasswordSubmit(event) {
    event.preventDefault();
    var form = event.target;
    var modalEl = document.getElementById("changePasswordModal");
    var endpoint = modalEl?.getAttribute("data-endpoint") || (window.location.pathname.indexOf("/modules/") !== -1 ? "profile.php" : "modules/profile.php");
    var submitBtn = document.getElementById("changePasswordSubmitBtn");
    var alertBox = document.getElementById("changePasswordAlert");
    
    var newPass = document.getElementById("change_pass_new")?.value || "";
    var confirmPass = document.getElementById("change_pass_confirm")?.value || "";

    if (!newPass || !confirmPass) {
        if (alertBox) {
            alertBox.className = "alert alert-danger mb-3 py-2 px-3 rounded-3 small";
            alertBox.innerHTML = \'<i class="fa-solid fa-circle-exclamation me-2"></i>Please enter and confirm your new password.\';
        }
        return;
    }

    var pwdErr = (typeof window.xpenzValidatePasswordStrength === "function")
        ? window.xpenzValidatePasswordStrength(newPass)
        : (newPass.length < 8 ? "Password must be at least 8 characters." : "");
    if (pwdErr) {
        if (alertBox) {
            alertBox.className = "alert alert-danger mb-3 py-2 px-3 rounded-3 small";
            alertBox.innerHTML = \'<i class="fa-solid fa-circle-exclamation me-2"></i>\' + pwdErr;
        }
        return;
    }

    if (newPass !== confirmPass) {
        if (alertBox) {
            alertBox.className = "alert alert-danger mb-3 py-2 px-3 rounded-3 small";
            alertBox.innerHTML = \'<i class="fa-solid fa-circle-exclamation me-2"></i>New passwords do not match.\';
        }
        return;
    }

    var originalBtnHtml = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = \'<span class="spinner-border spinner-border-sm me-2" role="status"></span>Updating...\';

    try {
        var formData = new FormData(form);
        var response = await fetch(endpoint, {
            method: "POST",
            body: formData,
            headers: { "X-Requested-With": "XMLHttpRequest" }
        });

        var data = await response.json();

        if (data.status === "success") {
            form.reset();
            var hint = document.getElementById("changePassMatchHint");
            if (hint) hint.innerHTML = "";
            if (alertBox) {
                alertBox.className = "alert d-none mb-3 py-2 px-3 rounded-3 small";
                alertBox.innerHTML = "";
            }

            xpenzCloseModal("changePasswordModal");
            xpenzShowToast(data.message || "Password updated successfully!", "success");
        } else {
            if (alertBox) {
                alertBox.className = "alert alert-danger mb-3 py-2 px-3 rounded-3 small";
                alertBox.innerHTML = \'<i class="fa-solid fa-circle-exclamation me-2"></i>\' + (data.message || "Error updating password.");
            }
            xpenzShowToast(data.message || "Failed to update password.", "error");
        }
    } catch (err) {
        console.error("Password update error:", err);
        if (alertBox) {
            alertBox.className = "alert alert-danger mb-3 py-2 px-3 rounded-3 small";
            alertBox.innerHTML = \'<i class="fa-solid fa-circle-exclamation me-2"></i>An unexpected error occurred. Please try again.\';
        }
        xpenzShowToast("Network error while updating password.", "error");
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnHtml;
    }
}

// 9. AJAX: Real-Time Settings Update (Currency, Date Format, Time Format)
async function xpenzSaveSetting(settingType, value) {
    var endpoint = (window.location.pathname.indexOf("/modules/") !== -1 ? "settings.php" : "modules/settings.php");
    var csrfToken = window.XPENZ_CSRF_TOKEN || document.getElementById("settingsModal")?.getAttribute("data-csrf") || "";
    var formData = new FormData();
    formData.append("ajax", "1");
    if (csrfToken) formData.append("csrf_token", csrfToken);

    if (settingType === "currency") {
        formData.append("update_currency", "1");
        formData.append("currencyOption", value);
    } else if (settingType === "date_format") {
        formData.append("update_date_format", "1");
        formData.append("dateFormat", value);
    } else if (settingType === "time_format") {
        formData.append("update_time_format", "1");
        formData.append("timeFormat", value);
    }

    try {
        var response = await fetch(endpoint, {
            method: "POST",
            body: formData,
            headers: { "X-Requested-With": "XMLHttpRequest" }
        });
        var data = await response.json();
        if (data.status === "success") {
            xpenzShowToast(data.message || "Setting saved successfully!", "success");
        } else {
            xpenzShowToast(data.message || "Failed to update setting.", "error");
        }
    } catch (err) {
        console.error("Setting update error:", err);
        xpenzShowToast("Network error while updating setting.", "error");
    }
}

// 10. Database Export / Backup Download Trigger
function xpenzExportDatabase() {
    var endpoint = (window.location.pathname.indexOf("/modules/") !== -1 ? "settings.php?export_data=1" : "modules/settings.php?export_data=1");
    xpenzShowToast("Preparing database backup CSV...", "success");
    var iframe = document.createElement("iframe");
    iframe.style.display = "none";
    iframe.src = endpoint;
    document.body.appendChild(iframe);
    setTimeout(function() { iframe.remove(); }, 6000);
}

// 11. Category Management & Feedback View Toggles
function xpenzToggleCategoriesView() {
    var el = document.getElementById("xpenzCategoriesCollapse");
    if (el) el.classList.toggle("d-none");
}

function xpenzToggleFeedbackBox() {
    var el = document.getElementById("xpenzFeedbackCollapse");
    if (el) el.classList.toggle("d-none");
}

// 12. AJAX: Suggestion & Support Form Submission
async function xpenzSubmitSuggestion(event) {
    event.preventDefault();
    var input = document.getElementById("xpenz_feedback_text");
    var text = input?.value.trim() || "";
    if (!text) return;

    var btn = document.getElementById("xpenzFeedbackSubmitBtn");
    var origHtml = btn ? btn.innerHTML : "";
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = \'<span class="spinner-border spinner-border-sm me-1" role="status"></span>\';
    }

    var endpoint = (window.location.pathname.indexOf("/modules/") !== -1 ? "settings.php" : "modules/settings.php");
    var csrfToken = window.XPENZ_CSRF_TOKEN || document.getElementById("settingsModal")?.getAttribute("data-csrf") || "";
    var formData = new FormData();
    formData.append("ajax", "1");
    if (csrfToken) formData.append("csrf_token", csrfToken);
    formData.append("submit_suggestion", "1");
    formData.append("message", text);

    try {
        var response = await fetch(endpoint, {
            method: "POST",
            body: formData,
            headers: { "X-Requested-With": "XMLHttpRequest" }
        });
        var data = await response.json();
        if (data.status === "success") {
            if (input) input.value = "";
            xpenzToggleFeedbackBox();
            xpenzShowToast(data.message || "Thank you! Your suggestion has been sent.", "success");
        } else {
            xpenzShowToast(data.message || "Failed to submit feedback.", "error");
        }
    } catch (err) {
        console.error("Suggestion submission error:", err);
        xpenzShowToast("Network error while submitting feedback.", "error");
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }
}

// 13. Relocate modals/toasts to document.body (avoids .top-header backdrop-filter stacking trap) and handle deep-links
document.addEventListener("DOMContentLoaded", function() {
    ["editProfileModal", "changePasswordModal", "settingsModal", "globalDeleteModal", "xpenzToastContainer"].forEach(function(id) {
        var el = document.getElementById(id);
        if (el && el.parentElement && el.parentElement !== document.body) {
            document.body.appendChild(el);
        }
    });

    var urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get("open_profile") === "1" || window.location.hash === "#editProfile") {
        var modalEl = document.getElementById("editProfileModal");
        if (modalEl && typeof bootstrap !== "undefined" && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    } else if (urlParams.get("open_password") === "1" || window.location.hash === "#changePassword") {
        var modalEl = document.getElementById("changePasswordModal");
        if (modalEl && typeof bootstrap !== "undefined" && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    } else if (urlParams.get("open_settings") === "1" || window.location.hash === "#settingsModal" || window.location.hash === "#settings") {
        var modalEl = document.getElementById("settingsModal");
        if (modalEl && typeof bootstrap !== "undefined" && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }
});
</script>
<script src="' . htmlspecialchars($asset_prefix . 'assets/js/splash.js') . '"></script>
<script src="' . htmlspecialchars($asset_prefix . 'assets/js/validation.js?v=20261217p') . '"></script>
';

        ob_start();
        include __DIR__ . '/footer.php';
        $html .= ob_get_clean();

        if (empty($GLOBALS['xpenz_splash_rendered'])) {
            $GLOBALS['xpenz_splash_rendered'] = true;
            $logo_src = htmlspecialchars($asset_prefix . 'assets/images/logo.png');
            $splash_html = '
<div id="splash-screen" class="xpenz-splash-overlay" aria-hidden="true">
    <img src="' . $logo_src . '" alt="XPenz Logo" class="xpenz-splash-logo mb-3">
    <h4 class="fw-bold text-white mb-1" style="letter-spacing: 0.5px;">XPenz</h4>
    <p class="text-subtle small mb-0">Smart Expense &amp; Budget Tracker</p>
</div>
<script>
try {
    if (sessionStorage.getItem("xpenz_splash_shown") === "1") {
        var _xs = document.getElementById("splash-screen");
        if (_xs) _xs.remove();
    }
} catch (e) {}
</script>
';
            $html = $splash_html . $html;
        }

        return $html;
    }
}
