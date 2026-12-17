<?php require_once __DIR__ . '/../php/admin/dashboard_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Portal - XPenz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background-color: #0b0f17 !important;
            color: #f3f4f6;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            min-height: 100vh;
        }
        .admin-header {
            background-color: #0d1117;
            border-bottom: 1px solid #1f2937;
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        .stat-card {
            background-color: #111827;
            border: 1px solid #1f2937;
            border-radius: 12px;
            padding: 1.5rem;
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .stat-card:hover {
            border-color: #374151;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
        }
        .icon-circle {
            width: 48px;
            height: 48px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        .icon-circle.primary {
            background-color: rgba(13, 110, 253, 0.15);
            color: #3b82f6;
            border: 1px solid rgba(13, 110, 253, 0.25);
        }
        .icon-circle.success {
            background-color: rgba(25, 135, 84, 0.15);
            color: #10b981;
            border: 1px solid rgba(25, 135, 84, 0.25);
        }
        .icon-circle.danger {
            background-color: rgba(220, 53, 69, 0.15);
            color: #ef4444;
            border: 1px solid rgba(220, 53, 69, 0.25);
        }
        .icon-circle.info {
            background-color: rgba(13, 202, 240, 0.15);
            color: #06b6d4;
            border: 1px solid rgba(13, 202, 240, 0.25);
        }
        .admin-table-card {
            background-color: #111827;
            border: 1px solid #1f2937;
            border-radius: 12px;
        }
        .table-custom {
            --bs-table-bg: transparent;
            --bs-table-color: #e5e7eb;
            --bs-table-border-color: #1f2937;
        }
        .table-custom th {
            color: #9ca3af;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 14px 16px;
            border-bottom: 1px solid #1f2937;
        }
        .table-custom td {
            padding: 14px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #1f2937;
        }
        .avatar-initial {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.85rem;
            border-radius: 50%;
        }
        .admin-profile-trigger {
            cursor: pointer;
            padding: 6px 12px;
            border-radius: 10px;
            transition: background-color 0.2s ease;
        }
        .admin-profile-trigger:hover,
        .admin-profile-trigger[aria-expanded="true"] {
            background-color: rgba(255, 255, 255, 0.06);
        }
    </style>
</head>
<body>

    <!-- ================= TOP HEADER ================= -->
    <header class="admin-header py-3 px-3 px-sm-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <!-- Brand Title & Badge -->
        <div class="d-flex align-items-center gap-2 gap-sm-3">
            <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 30px;">
            <span class="fs-5 fw-bold text-white tracking-wide d-none d-sm-inline">Super Admin Portal</span>
            <span class="badge bg-danger text-white px-2 px-sm-3 py-1 py-sm-2 rounded-pill fw-bold" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                <i class="fa-solid fa-shield-halved me-1"></i> SUPER ADMIN
            </span>
        </div>

        <!-- Right Side: Live Clock, Admin Profile & Logout -->
        <div class="d-flex align-items-center gap-2 gap-sm-3 ms-auto">
            <div class="d-none d-md-flex align-items-center gap-3 text-secondary small me-2">
                <span><i class="fa-solid fa-calendar-days me-1 text-primary"></i> <?= date('d M Y') ?></span>
                <span><i class="fa-solid fa-clock me-1 text-success"></i> <span id="adminLiveClock"><?= date('h:i A') ?></span></span>
            </div>

            <!-- Admin Profile Dropdown -->
            <div class="dropdown">
                <div class="d-flex align-items-center gap-2 admin-profile-trigger" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span id="adminNavInitial" class="avatar-initial bg-danger text-white">
                        <?= htmlspecialchars($admin_initial) ?>
                    </span>
                    <div class="d-none d-lg-block text-start" style="line-height: 1.2;">
                        <strong id="adminNavName" class="d-block text-white small"><?= htmlspecialchars($admin_name) ?></strong>
                        <small id="adminNavEmail" class="text-secondary" style="font-size: 0.75rem;"><?= htmlspecialchars($admin_email) ?></small>
                    </div>
                </div>

                <ul class="dropdown-menu dropdown-menu-end shadow-lg mt-2" style="background-color: #111827 !important; border: 1px solid rgba(255,255,255,0.1) !important; border-radius: 12px !important; min-width: 245px; padding: 8px;">
                    <li class="px-3 py-2 rounded-3 mb-1" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.06);">
                        <div class="d-flex align-items-center gap-2">
                            <span id="adminDropInitial" class="avatar-initial bg-danger text-white flex-shrink-0">
                                <?= htmlspecialchars($admin_initial) ?>
                            </span>
                            <div class="overflow-hidden">
                                <strong id="adminDropName" class="d-block text-white small text-truncate"><?= htmlspecialchars($admin_name) ?></strong>
                                <div id="adminDropEmail" class="text-muted text-truncate" style="font-size: 0.74rem;"><?= htmlspecialchars($admin_email) ?></div>
                                <span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-25 mt-1" style="font-size: 0.65rem; letter-spacing: 0.04em;">SUPER ADMIN</span>
                            </div>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider border-secondary opacity-25 my-1"></li>
                    <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-white rounded-2 py-2" onclick="openAdminProfileModal('profile')">
                            <i class="fas fa-user-shield text-info" style="width: 18px;"></i> Admin Profile &amp; Account
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-white rounded-2 py-2" onclick="openAdminProfileModal('security')">
                            <i class="fas fa-key text-warning" style="width: 18px;"></i> Change Admin Password
                        </button>
                    </li>
                    <li><hr class="dropdown-divider border-secondary opacity-25 my-1"></li>
                    <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-danger rounded-2 py-2 btn-admin-logout" data-bs-toggle="modal" data-bs-target="#adminLogoutModal">
                            <i class="fas fa-right-from-bracket" style="width: 18px;"></i> Logout
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- ================= MAIN DASHBOARD CONTAINER ================= -->
    <div class="container-fluid py-4 px-lg-5">

        <!-- Flash Notice / Messages -->
        <div id="adminAlertContainer">
        <?php if (!empty($msg)): ?>
            <div class="alert alert-<?= $msg_type; ?> alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert">
                <i class="fa-solid <?= $msg_type === 'success' ? 'fa-circle-check text-success' : 'fa-circle-exclamation text-danger' ?> me-2"></i>
                <?= htmlspecialchars($msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        </div>

        <!-- Section Title -->
        <div class="mb-4">
            <h3 class="fw-bold mb-1 text-white">
                <i class="fa-solid fa-chart-pie text-primary me-2"></i>App Owner Dashboard
            </h3>
            <p class="text-secondary small mb-0">Platform metrics, real-time activity tracking, and user governance.</p>
        </div>

        <!-- ================= TOP STAT CARDS ================= -->
        <div class="row g-3 mb-4">
            <!-- 1. Total Users -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-secondary small text-uppercase fw-semibold">Total Users</span>
                            <h2 id="adminTotalUsers" class="fw-bold text-white mt-1 mb-0"><?= number_format($total_users) ?></h2>
                            <small class="text-muted">Registered platform accounts</small>
                        </div>
                        <div class="icon-circle primary">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Active Users -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-secondary small text-uppercase fw-semibold">Active Users</span>
                            <h2 id="adminActiveUsers" class="fw-bold text-success mt-1 mb-0"><?= number_format($active_users) ?></h2>
                            <small class="text-muted">Active in last 30 days</small>
                        </div>
                        <div class="icon-circle success">
                            <i class="fa-solid fa-user-check"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Blocked Users -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-secondary small text-uppercase fw-semibold">Blocked Users</span>
                            <h2 id="adminBlockedUsers" class="fw-bold text-danger mt-1 mb-0"><?= number_format($blocked_users) ?></h2>
                            <small class="text-muted">Suspended user accounts</small>
                        </div>
                        <div class="icon-circle danger">
                            <i class="fa-solid fa-user-slash"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Total Platform Volume -->
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="stat-card h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-secondary small text-uppercase fw-semibold">Total Platform Volume</span>
                            <h2 id="adminTotalVolume" class="fw-bold text-info mt-1 mb-0">₹<?= number_format($total_volume, 2) ?></h2>
                            <small id="adminTotalTransactions" class="text-muted"><?= number_format($total_transactions) ?> total transactions</small>
                        </div>
                        <div class="icon-circle info">
                            <i class="fa-solid fa-indian-rupee-sign"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= USER MANAGEMENT TABLE ================= -->
        <div class="admin-table-card p-3 p-md-4 mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-3 mb-3">
                <div>
                    <h5 class="fw-bold text-white m-0">
                        <i class="fa-solid fa-users-gear text-primary me-2"></i>User Management
                    </h5>
                    <small class="text-secondary">View registered user accounts, track session activity, manage suspension, or remove accounts.</small>
                </div>

                <form id="adminSearchForm" method="GET" class="d-flex align-items-center gap-2 w-100 w-md-auto" style="max-width: 340px;">
                    <input type="text" id="adminSearchInput" name="search" class="form-control form-control-sm bg-dark border-secondary text-white flex-grow-1" 
                           placeholder="Search by name, email..." value="<?= htmlspecialchars($search) ?>">
                    <button type="button" id="adminSearchClearBtn" class="btn btn-outline-secondary btn-sm <?= empty($search) ? 'd-none' : '' ?>" title="Clear Search"><i class="fa-solid fa-xmark"></i></button>
                </form>
            </div>

            <div class="table-responsive xpenz-table-wrap">
                <table class="table table-custom align-middle xpenz-table-fit" id="adminUsersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Activity</th>
                            <th>Last Session</th>
                            <th>Registered</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody id="adminUsersTbody">
                        <?php if (count($user_list) > 0): ?>
                            <?php foreach ($user_list as $u): ?>
                                <tr>
                                    <td class="fw-bold text-secondary" data-label="ID">#<?= $u['id'] ?></td>
                                    <td class="col-desc" data-label="Name">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="avatar-initial <?= $u['role'] === 'admin' ? 'bg-danger text-white' : 'bg-primary text-white' ?>">
                                                <?= strtoupper(substr($u['name'] ?: 'U', 0, 1)) ?>
                                            </span>
                                            <div>
                                                <strong class="text-white"><?= htmlspecialchars($u['name']) ?></strong>
                                                <?php if ($u['role'] === 'admin'): ?>
                                                    <span class="badge bg-danger ms-1" style="font-size: 0.65rem;">Admin</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="col-desc" data-label="Email">
                                        <span class="text-light small"><?= htmlspecialchars($u['email']) ?></span>
                                    </td>
                                    <td data-label="Status">
                                        <?php if ($u['status'] === 'blocked'): ?>
                                            <span class="badge bg-danger"><i class="fa-solid fa-ban me-1"></i> Blocked</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Activity">
                                        <?php if ((int)($u['is_active'] ?? 0) === 1): ?>
                                            <span class="badge bg-success px-2 py-1"><i class="fa-solid fa-circle-check me-1"></i> Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger px-2 py-1"><i class="fa-solid fa-circle-xmark me-1"></i> Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="col-date" data-label="Last Session">
                                        <span class="text-light small">
                                            <?php
                                            $lastDate = $u['last_active_at'] ?? $u['last_login_at'] ?? null;
                                            echo $lastDate ? date('d M Y', strtotime($lastDate)) : 'Never';
                                            ?>
                                        </span>
                                    </td>
                                    <td class="col-date" data-label="Registered">
                                        <span class="text-light small"><?= date('d M Y', strtotime($u['created_at'])) ?></span>
                                    </td>
                                    <td class="text-end col-actions" data-label="Action">
                                        <?php if ($u['role'] !== 'admin'): ?>
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <?php if ($u['status'] === 'blocked'): ?>
                                                    <button type="button" class="btn btn-outline-success btn-sm admin-toggle-btn btn-admin-status-confirm" data-id="<?= $u['id'] ?>" data-action-type="unblock" data-user-name="<?= htmlspecialchars($u['name']) ?>" title="Unblock Account" aria-label="Unblock Account">
                                                        <i class="fa-solid fa-lock-open"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-outline-warning btn-sm admin-toggle-btn btn-admin-status-confirm" data-id="<?= $u['id'] ?>" data-action-type="block" data-user-name="<?= htmlspecialchars($u['name']) ?>" title="Block Account" aria-label="Block Account">
                                                        <i class="fa-solid fa-ban"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-outline-danger btn-sm admin-delete-btn btn-delete-confirm"
                                                        data-ajax-delete="true"
                                                        data-id="<?= $u['id'] ?>"
                                                        data-name="<?= htmlspecialchars($u['name']) ?>"
                                                        data-title="Confirm Delete User Account?"
                                                        data-question="Are you sure you want to permanently delete '<?= htmlspecialchars($u['name']) ?>'?"
                                                        data-desc="This will permanently remove the user account along with all their transactions, budgets, goals, loans, and subscriptions."
                                                        title="Delete User" aria-label="Delete User">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <span class="badge bg-dark text-muted border border-secondary px-2 py-1">Protected</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted xpenz-table-full-cell">No users found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Admin Dark Mode Logout Confirmation Modal (#adminLogoutModal) -->
    <div class="modal fade" id="adminLogoutModal" tabindex="-1" aria-labelledby="adminLogoutModalTitle" aria-hidden="true" style="z-index: 1065;">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
            <div class="modal-content text-white" style="background: linear-gradient(155deg, #111827 0%, #0f172a 100%); border-radius: 18px; border: 1px solid rgba(248, 81, 73, 0.35); box-shadow: 0 0 36px rgba(248, 81, 73, 0.16), 0 24px 60px rgba(0, 0, 0, 0.78); overflow: hidden;">
                <div class="modal-header border-bottom border-secondary border-opacity-25 px-4 py-3 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background: rgba(245, 158, 11, 0.16); border: 1px solid rgba(245, 158, 11, 0.42); color: #fbbf24;">
                            <i class="fa-solid fa-right-from-bracket"></i>
                        </span>
                        <h5 class="modal-title fw-bold text-white mb-0 fs-6" id="adminLogoutModalTitle">Confirm Admin Logout?</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="fw-bold text-white mb-2">Are you sure you want to log out of the Admin Dashboard?</p>
                    <p class="text-subtle small mb-0">Your admin session will be ended safely. You will need to sign in again to manage XPenz.</p>
                </div>
                <div class="modal-footer border-top border-secondary border-opacity-25 px-4 py-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <a id="adminConfirmLogoutLink" href="../auth/logout.php" class="btn btn-danger btn-sm px-3 fw-semibold" data-direct-logout="true">
                        <i class="fa-solid fa-right-from-bracket me-1"></i> Yes, Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Dark Mode Block / Unblock User Confirmation Modal (#adminStatusModal) -->
    <div class="modal fade" id="adminStatusModal" tabindex="-1" aria-labelledby="adminStatusTitle" aria-hidden="true" style="z-index: 1065;">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
            <div id="adminStatusModalContent" class="modal-content text-white" style="background: linear-gradient(155deg, #111827 0%, #0f172a 100%); border-radius: 18px; border: 1px solid rgba(245, 158, 11, 0.38); box-shadow: 0 0 36px rgba(245, 158, 11, 0.16), 0 24px 60px rgba(0, 0, 0, 0.78); overflow: hidden;">
                <div class="modal-header border-bottom border-secondary border-opacity-25 px-4 py-3 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <span id="adminStatusIconBadge" class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background: rgba(245, 158, 11, 0.16); border: 1px solid rgba(245, 158, 11, 0.45); color: #fbbf24;">
                            <i id="adminStatusIcon" class="fa-solid fa-ban"></i>
                        </span>
                        <h5 class="modal-title fw-bold text-white mb-0 fs-6" id="adminStatusTitle">Confirm Block User?</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p id="adminStatusQuestion" class="fw-bold text-white mb-2">Are you sure you want to block this user?</p>
                    <p id="adminStatusDesc" class="text-subtle small mb-0">This user will immediately lose access to their XPenz account and will not be able to log in until unblocked.</p>
                </div>
                <div class="modal-footer border-top border-secondary border-opacity-25 px-4 py-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="confirmAdminStatusBtn" class="btn btn-warning text-dark btn-sm px-3 fw-bold">
                        <i class="fa-solid fa-ban me-1"></i> Yes, Block User
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Profile & Security Popup Modal (#adminProfileModal) -->
    <div class="modal fade" id="adminProfileModal" tabindex="-1" aria-labelledby="adminProfileModalTitle" aria-hidden="true" style="z-index: 1065;">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 540px;">
            <div class="modal-content text-white" style="background: linear-gradient(155deg, #111827 0%, #0f172a 100%); border-radius: 18px; border: 1px solid rgba(255, 255, 255, 0.12); box-shadow: 0 24px 60px rgba(0, 0, 0, 0.8); overflow: hidden;">
                <div class="modal-header border-bottom border-secondary border-opacity-25 px-4 py-3 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-user-shield text-info"></i>
                        <h5 class="modal-title fw-bold text-white mb-0 fs-6" id="adminProfileModalTitle">Admin Profile &amp; Security</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body px-4 py-3">
                    <!-- Top Profile Banner -->
                    <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-3" style="background: rgba(56, 189, 248, 0.06); border: 1px solid rgba(56, 189, 248, 0.16);">
                        <span id="adminModalInitial" class="avatar-initial bg-danger text-white shadow flex-shrink-0" style="width: 54px; height: 54px; font-size: 1.3rem; border: 2px solid rgba(248, 81, 73, 0.45);">
                            <?= htmlspecialchars($admin_initial) ?>
                        </span>
                        <div class="overflow-hidden flex-grow-1">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <strong id="adminModalName" class="text-white text-truncate"><?= htmlspecialchars($admin_name) ?></strong>
                                <span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-25" style="font-size: 0.65rem;">SUPER ADMIN</span>
                            </div>
                            <div id="adminModalEmail" class="text-subtle small text-truncate"><?= htmlspecialchars($admin_email) ?></div>
                            <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                <i class="fa-regular fa-clock text-info me-1"></i> Session: <?= htmlspecialchars($admin_session_started) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Inline Modal Feedback Alert -->
                    <div id="adminProfileModalAlert" class="alert d-none py-2 px-3 small mb-3" role="alert"></div>

                    <!-- Section A: Admin Account Details -->
                    <div id="adminAccountSection" class="p-3 rounded-3 mb-3" style="background: rgba(255, 255, 255, 0.025); border: 1px solid rgba(255, 255, 255, 0.08);">
                        <h6 class="fw-bold text-white small text-uppercase mb-3" style="letter-spacing: 0.04em;">
                            <i class="fas fa-id-card text-info me-2"></i>Section A — Admin Account Details
                        </h6>
                        <form id="adminProfileForm" method="POST" action="dashboard.php" class="needs-validation" novalidate>
                            <?= csrf_token_field() ?>
                            <input type="hidden" name="action" value="update_admin_profile">

                            <div class="mb-3">
                                <label for="adminProfileNameInput" class="form-label small text-subtle fw-semibold mb-1">Admin Name *</label>
                                <input type="text" id="adminProfileNameInput" name="admin_name" class="form-control form-control-sm bg-dark text-white border-secondary" value="<?= htmlspecialchars($admin_name) ?>" required>
                                <div class="invalid-feedback">Please enter a valid admin name without special characters.</div>
                            </div>

                            <div class="mb-3">
                                <label for="adminProfileEmailInput" class="form-label small text-subtle fw-semibold mb-1">Admin Email *</label>
                                <input type="email" id="adminProfileEmailInput" name="admin_email" class="form-control form-control-sm bg-dark text-white border-secondary" value="<?= htmlspecialchars($admin_email) ?>" required>
                                <div class="invalid-feedback">Please enter a valid admin email address.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small text-subtle fw-semibold mb-1">Role &amp; Access Level</label>
                                <div>
                                    <span class="badge bg-dark border border-info border-opacity-50 text-info px-3 py-2">
                                        <i class="fas fa-shield-halved me-1"></i> Super Admin — Full User Governance
                                    </span>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" id="saveAdminProfileBtn" class="btn btn-primary btn-sm px-3 fw-semibold">
                                    <i class="fas fa-floppy-disk me-1"></i> Save Profile Changes
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Section B: Admin Security / Change Password -->
                    <div id="adminSecuritySection" class="p-3 rounded-3" style="background: rgba(255, 255, 255, 0.025); border: 1px solid rgba(255, 255, 255, 0.08);">
                        <h6 class="fw-bold text-white small text-uppercase mb-3" style="letter-spacing: 0.04em;">
                            <i class="fas fa-key text-warning me-2"></i>Section B — Admin Security / Change Password
                        </h6>
                        <form id="adminPasswordForm" method="POST" action="dashboard.php" class="needs-validation" novalidate>
                            <?= csrf_token_field() ?>
                            <input type="hidden" name="action" value="change_admin_password">

                            <div class="mb-3">
                                <label for="adminCurrentPassword" class="form-label small text-subtle fw-semibold mb-1">Current Password *</label>
                                <input type="password" id="adminCurrentPassword" name="current_password" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Enter current password" required>
                                <div class="invalid-feedback">Please enter your current password.</div>
                            </div>

                            <div class="mb-3">
                                <label for="adminNewPassword" class="form-label small text-subtle fw-semibold mb-1">New Password *</label>
                                <input type="password" id="adminNewPassword" name="new_password" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Min 8 chars (A-Z, a-z, 0-9, symbol)" minlength="8" data-strong-password="true" required>
                                <div class="invalid-feedback">Password must be at least 8 characters and include 1 uppercase letter, 1 lowercase letter, 1 digit, and 1 special character.</div>
                                <div class="form-text text-subtle" style="font-size: 0.72rem;">Min 8 chars: 1 uppercase, 1 lowercase, 1 digit &amp; 1 special character.</div>
                            </div>

                            <div class="mb-3">
                                <label for="adminConfirmPassword" class="form-label small text-subtle fw-semibold mb-1">Confirm New Password *</label>
                                <input type="password" id="adminConfirmPassword" name="confirm_password" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="Re-enter new password" minlength="8" required>
                                <div class="invalid-feedback">Please confirm your new password.</div>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" id="saveAdminPasswordBtn" class="btn btn-warning text-dark btn-sm px-3 fw-bold">
                                    <i class="fas fa-key me-1"></i> Update Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="modal-footer border-top border-secondary border-opacity-25 px-4 py-2 d-flex justify-content-end">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div id="splash-screen" class="xpenz-splash-overlay" aria-hidden="true">
        <img src="../assets/images/logo.png" alt="XPenz Logo" class="xpenz-splash-logo mb-3">
        <h4 class="fw-bold text-white mb-1" style="letter-spacing: 0.5px;">XPenz</h4>
        <p class="text-subtle small mb-0">Super Admin Portal</p>
    </div>
    <script>
    try {
        if (sessionStorage.getItem('xpenz_splash_shown') === '1') {
            var _xs = document.getElementById('splash-screen');
            if (_xs) _xs.remove();
        }
    } catch (e) {}
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/xpenz_ajax.js"></script>
    <script src="../assets/js/splash.js"></script>
    <script src="../assets/js/validation.js?v=20261217p"></script>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    <script>
        window.XPENZ_CSRF_TOKEN = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;

        function updateAdminClock() {
            const now = new Date();
            let hours = now.getHours();
            let minutes = now.getMinutes();
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12 || 12;
            minutes = minutes < 10 ? '0' + minutes : minutes;
            const clock = document.getElementById('adminLiveClock');
            if (clock) clock.innerText = hours + ':' + minutes + ' ' + ampm;
        }
        setInterval(updateAdminClock, 1000);

        function showAdminBanner(message, type) {
            const container = document.getElementById('adminAlertContainer');
            if (!container || !message) return;
            const alertType = (type === 'danger' || type === 'error') ? 'danger' : (type === 'warning' ? 'warning' : 'success');
            const iconClass = alertType === 'success' ? 'fa-circle-check text-success' : 'fa-circle-exclamation text-' + alertType;
            container.innerHTML = `
                <div class="alert alert-${alertType} alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert">
                    <i class="fa-solid ${iconClass} me-2"></i>
                    ${xpenzEscapeHtml(message)}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>`;
        }

        function updateAdminUI(metrics, users) {
            if (metrics) {
                document.getElementById('adminTotalUsers').textContent = xpenzFormatMoney(metrics.total_users, 0);
                document.getElementById('adminActiveUsers').textContent = xpenzFormatMoney(metrics.active_users, 0);
                document.getElementById('adminBlockedUsers').textContent = xpenzFormatMoney(metrics.blocked_users, 0);
                document.getElementById('adminTotalVolume').textContent = '₹' + xpenzFormatMoney(metrics.total_volume, 2);
                document.getElementById('adminTotalTransactions').textContent = xpenzFormatMoney(metrics.total_transactions, 0) + ' total transactions';
            }

            const tbody = document.getElementById('adminUsersTbody');
            if (!tbody || !Array.isArray(users)) return;
            if (users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted xpenz-table-full-cell">No users found.</td></tr>';
                return;
            }
            tbody.innerHTML = users.map(u => {
                const isAdmin = u.role === 'admin';
                const isBlocked = u.status === 'blocked';
                const isActive = Number(u.is_active || 0) === 1;

                const statusBadge = isBlocked
                    ? '<span class="badge bg-danger"><i class="fa-solid fa-ban me-1"></i> Blocked</span>'
                    : '<span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Active</span>';

                const activeBadge = isActive
                    ? '<span class="badge bg-success px-2 py-1"><i class="fa-solid fa-circle-check me-1"></i> Active</span>'
                    : '<span class="badge bg-danger px-2 py-1"><i class="fa-solid fa-circle-xmark me-1"></i> Inactive</span>';

                const actionsHtml = !isAdmin ? `
                    <div class="d-inline-flex align-items-center justify-content-end gap-1">
                        <button type="button" class="btn ${isBlocked ? 'btn-outline-success' : 'btn-outline-warning'} btn-sm admin-toggle-btn btn-admin-status-confirm" data-id="${xpenzEscapeHtml(u.id)}" data-action-type="${isBlocked ? 'unblock' : 'block'}" data-user-name="${xpenzEscapeHtml(u.name)}" title="${isBlocked ? 'Unblock' : 'Block'} Account" aria-label="${isBlocked ? 'Unblock' : 'Block'} Account">
                            <i class="fa-solid ${isBlocked ? 'fa-lock-open' : 'fa-ban'}"></i>
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-sm admin-delete-btn btn-delete-confirm"
                                data-ajax-delete="true"
                                data-id="${xpenzEscapeHtml(u.id)}"
                                data-name="${xpenzEscapeHtml(u.name)}"
                                data-title="Confirm Delete User Account?"
                                data-question="Are you sure you want to permanently delete '${xpenzEscapeHtml(u.name)}'?"
                                data-desc="This will permanently remove the user account along with all their transactions, budgets, goals, loans, and subscriptions."
                                title="Delete User" aria-label="Delete User">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>` : '<span class="badge bg-dark text-muted border border-secondary px-2 py-1">Protected</span>';

                return `
                    <tr>
                        <td class="fw-bold text-secondary" data-label="ID">#${xpenzEscapeHtml(u.id)}</td>
                        <td class="col-desc" data-label="Name">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-initial ${isAdmin ? 'bg-danger text-white' : 'bg-primary text-white'}">${xpenzEscapeHtml(u.initial || 'U')}</span>
                                <div>
                                    <strong class="text-white">${xpenzEscapeHtml(u.name)}</strong>
                                    ${isAdmin ? '<span class="badge bg-danger ms-1" style="font-size: 0.65rem;">Admin</span>' : ''}
                                </div>
                            </div>
                        </td>
                        <td class="col-desc" data-label="Email"><span class="text-light small">${xpenzEscapeHtml(u.email)}</span></td>
                        <td data-label="Status">${statusBadge}</td>
                        <td data-label="Activity">${activeBadge}</td>
                        <td class="col-desc" data-label="Last Session">${u.session_html || ''}</td>
                        <td class="col-date" data-label="Registered"><span class="text-light small">${xpenzEscapeHtml(u.created_formatted || '')}</span></td>
                        <td class="text-end col-actions" data-label="Action">${actionsHtml}</td>
                    </tr>`;
            }).join('');
        }

        async function loadAdminUsersAjax() {
            const input = document.getElementById('adminSearchInput');
            const clearBtn = document.getElementById('adminSearchClearBtn');
            const q = input ? input.value.trim() : '';
            if (clearBtn) clearBtn.classList.toggle('d-none', !q);

            window.history.replaceState({}, '', q ? ('dashboard.php?search=' + encodeURIComponent(q)) : 'dashboard.php');
            try {
                const res = await xpenzAjax('dashboard.php?ajax=users&search=' + encodeURIComponent(q), { method: 'GET' });
                if (res.status === 'success') {
                    updateAdminUI(res.metrics, res.users);
                }
            } catch (err) {
                xpenzToast('Failed to load users.', 'error');
            }
        }

        const adminSearchForm = document.getElementById('adminSearchForm');
        if (adminSearchForm) {
            adminSearchForm.addEventListener('submit', function (e) {
                e.preventDefault();
                loadAdminUsersAjax();
            });
            let searchTimer = null;
            document.getElementById('adminSearchInput')?.addEventListener('input', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(loadAdminUsersAjax, 300);
            });
            document.getElementById('adminSearchClearBtn')?.addEventListener('click', function () {
                const input = document.getElementById('adminSearchInput');
                if (input) input.value = '';
                loadAdminUsersAjax();
            });
        }

        let pendingStatusAction = null;

        function openAdminStatusModal(triggerEl, ajaxCallback) {
            const modalEl = document.getElementById('adminStatusModal');
            if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) return;

            const actionType = (triggerEl.getAttribute('data-action-type') || 'block').toLowerCase();
            const isUnblock = actionType === 'unblock';
            const userName = triggerEl.getAttribute('data-user-name') || 'this user';

            const contentEl = document.getElementById('adminStatusModalContent');
            const badgeEl = document.getElementById('adminStatusIconBadge');
            const iconEl = document.getElementById('adminStatusIcon');
            const titleEl = document.getElementById('adminStatusTitle');
            const questionEl = document.getElementById('adminStatusQuestion');
            const descEl = document.getElementById('adminStatusDesc');
            const confirmBtn = document.getElementById('confirmAdminStatusBtn');

            if (isUnblock) {
                if (contentEl) {
                    contentEl.style.borderColor = 'rgba(16, 185, 129, 0.38)';
                    contentEl.style.boxShadow = '0 0 36px rgba(16, 185, 129, 0.16), 0 24px 60px rgba(0, 0, 0, 0.78)';
                }
                if (badgeEl) {
                    badgeEl.style.background = 'rgba(16, 185, 129, 0.16)';
                    badgeEl.style.borderColor = 'rgba(16, 185, 129, 0.45)';
                    badgeEl.style.color = '#34d399';
                }
                if (iconEl) iconEl.className = 'fa-solid fa-user-check';
                if (titleEl) titleEl.textContent = 'Confirm Unblock User?';
                if (questionEl) questionEl.textContent = `Are you sure you want to unblock '${userName}'?`;
                if (descEl) descEl.textContent = "This user's access to XPenz will be restored and they will be able to log in again.";
                if (confirmBtn) {
                    confirmBtn.className = 'btn btn-success btn-sm px-3 fw-semibold';
                    confirmBtn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Yes, Unblock User';
                }
            } else {
                if (contentEl) {
                    contentEl.style.borderColor = 'rgba(245, 158, 11, 0.38)';
                    contentEl.style.boxShadow = '0 0 36px rgba(245, 158, 11, 0.16), 0 24px 60px rgba(0, 0, 0, 0.78)';
                }
                if (badgeEl) {
                    badgeEl.style.background = 'rgba(245, 158, 11, 0.16)';
                    badgeEl.style.borderColor = 'rgba(245, 158, 11, 0.45)';
                    badgeEl.style.color = '#fbbf24';
                }
                if (iconEl) iconEl.className = 'fa-solid fa-ban';
                if (titleEl) titleEl.textContent = 'Confirm Block User?';
                if (questionEl) questionEl.textContent = `Are you sure you want to block '${userName}'?`;
                if (descEl) descEl.textContent = 'This user will immediately lose access to their XPenz account and will not be able to log in until unblocked.';
                if (confirmBtn) {
                    confirmBtn.className = 'btn btn-warning text-dark btn-sm px-3 fw-bold';
                    confirmBtn.innerHTML = '<i class="fa-solid fa-ban me-1"></i> Yes, Block User';
                }
            }

            pendingStatusAction = function () {
                if (typeof ajaxCallback === 'function') {
                    ajaxCallback();
                    return;
                }
                const href = triggerEl.tagName === 'A' ? triggerEl.getAttribute('href') : '';
                if (href && href !== '#' && !href.startsWith('javascript:')) {
                    window.location.href = href;
                    return;
                }
                const form = triggerEl.closest('form');
                if (form) {
                    HTMLFormElement.prototype.submit.call(form);
                }
            };

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }

        document.getElementById('confirmAdminStatusBtn')?.addEventListener('click', function () {
            const modalEl = document.getElementById('adminStatusModal');
            const fn = pendingStatusAction;
            pendingStatusAction = null;
            if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const inst = bootstrap.Modal.getInstance(modalEl) || bootstrap.Modal.getOrCreateInstance(modalEl);
                if (inst) inst.hide();
            }
            if (typeof fn === 'function') fn();
        });

        document.getElementById('adminStatusModal')?.addEventListener('hidden.bs.modal', function () {
            pendingStatusAction = null;
        });

        document.getElementById('adminUsersTbody')?.addEventListener('click', function (e) {
            const toggleBtn = e.target.closest('.admin-toggle-btn');
            if (toggleBtn) {
                openAdminStatusModal(toggleBtn, async function () {
                    const fd = new FormData();
                    fd.append('csrf_token', window.XPENZ_CSRF_TOKEN || '');
                    fd.append('action', 'toggle_status');
                    fd.append('user_id', toggleBtn.getAttribute('data-id'));
                    fd.append('search', document.getElementById('adminSearchInput')?.value.trim() || '');
                    xpenzSetBtnLoading(toggleBtn, true, '...');
                    try {
                        const res = await xpenzAjax('dashboard.php', { method: 'POST', body: fd });
                        if (res.status === 'success') {
                            updateAdminUI(res.metrics, res.users);
                            const statusMsg = res.message || 'Status updated!';
                            showAdminBanner(statusMsg, res.msg_type === 'warning' ? 'warning' : 'success');
                            xpenzToast(statusMsg, res.msg_type === 'warning' ? 'warning' : 'success');
                        } else {
                            const errMsg = res.message || 'Failed to update status.';
                            showAdminBanner(errMsg, 'danger');
                            xpenzToast(errMsg, 'error');
                            xpenzSetBtnLoading(toggleBtn, false);
                        }
                    } catch (err) {
                        xpenzToast('Network error while updating user status.', 'error');
                        xpenzSetBtnLoading(toggleBtn, false);
                    }
                });
                return;
            }

            // Support non-AJAX link/form triggers with .btn-admin-status-confirm if added outside AJAX rows
            const genericStatusBtn = e.target.closest('.btn-admin-status-confirm:not(.admin-toggle-btn)');
            if (genericStatusBtn) {
                e.preventDefault();
                openAdminStatusModal(genericStatusBtn);
                return;
            }

            const delBtn = e.target.closest('.admin-delete-btn');
            if (delBtn) {
                xpenzConfirmDeleteEl(delBtn, async function () {
                    const fd = new FormData();
                    fd.append('csrf_token', window.XPENZ_CSRF_TOKEN || '');
                    fd.append('action', 'delete_user');
                    fd.append('user_id', delBtn.getAttribute('data-id'));
                    fd.append('search', document.getElementById('adminSearchInput')?.value.trim() || '');
                    xpenzSetBtnLoading(delBtn, true, '...');
                    try {
                        const res = await xpenzAjax('dashboard.php', { method: 'POST', body: fd });
                        if (res.status === 'success') {
                            updateAdminUI(res.metrics, res.users);
                            const msgText = res.message || 'User deleted successfully.';
                            showAdminBanner(msgText, 'success');
                            xpenzToast(msgText, 'success');
                        } else {
                            const errText = res.message || 'Failed to delete user.';
                            showAdminBanner(errText, 'danger');
                            xpenzToast(errText, 'error');
                            xpenzSetBtnLoading(delBtn, false);
                        }
                    } catch (err) {
                        xpenzToast('Network error while deleting user.', 'error');
                        xpenzSetBtnLoading(delBtn, false);
                    }
                });
            }
        });

        function showAdminModalAlert(message, type) {
            const alertEl = document.getElementById('adminProfileModalAlert');
            if (!alertEl) return;
            alertEl.className = 'alert py-2 px-3 small mb-3 alert-' + (type === 'success' ? 'success' : 'danger');
            alertEl.textContent = message;
        }

        function openAdminProfileModal(focusSection) {
            const modalEl = document.getElementById('adminProfileModal');
            if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) return;

            const alertEl = document.getElementById('adminProfileModalAlert');
            if (alertEl) alertEl.className = 'alert d-none py-2 px-3 small mb-3';

            const instance = bootstrap.Modal.getOrCreateInstance(modalEl);
            instance.show();

            setTimeout(function () {
                if (focusSection === 'security') {
                    const sec = document.getElementById('adminSecuritySection');
                    if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    document.getElementById('adminCurrentPassword')?.focus();
                } else {
                    const acct = document.getElementById('adminAccountSection');
                    if (acct) acct.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    document.getElementById('adminProfileNameInput')?.focus();
                }
            }, 250);
        }

        document.getElementById('adminProfileForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const form = this;
            const btn = document.getElementById('saveAdminProfileBtn');
            xpenzSetBtnLoading(btn, true, 'Saving...');
            try {
                const res = await xpenzAjax('dashboard.php', { method: 'POST', body: new FormData(form) });
                if (res.status === 'success') {
                    if (res.admin) {
                        ['adminNavInitial', 'adminDropInitial', 'adminModalInitial'].forEach(id => {
                            const el = document.getElementById(id);
                            if (el) el.textContent = res.admin.initial || 'A';
                        });
                        ['adminNavName', 'adminDropName', 'adminModalName'].forEach(id => {
                            const el = document.getElementById(id);
                            if (el) el.textContent = res.admin.name || '';
                        });
                        ['adminNavEmail', 'adminDropEmail', 'adminModalEmail'].forEach(id => {
                            const el = document.getElementById(id);
                            if (el) el.textContent = res.admin.email || '';
                        });
                    }
                    const okMsg = res.message || 'Admin profile details updated successfully.';
                    showAdminModalAlert(okMsg, 'success');
                    showAdminBanner(okMsg, 'success');
                    xpenzToast(okMsg, 'success');
                } else {
                    const errMsg = res.message || 'Failed to update admin profile.';
                    showAdminModalAlert(errMsg, 'danger');
                    xpenzToast(errMsg, 'error');
                }
            } catch (err) {
                showAdminModalAlert('Network error while updating profile.', 'danger');
                xpenzToast('Network error while updating profile.', 'error');
            } finally {
                xpenzSetBtnLoading(btn, false);
            }
        });

        document.getElementById('adminPasswordForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const form = this;
            const newPwd = document.getElementById('adminNewPassword')?.value || '';
            const confPwd = document.getElementById('adminConfirmPassword')?.value || '';
            if (typeof window.xpenzValidatePasswordStrength === 'function') {
                const pwdErr = window.xpenzValidatePasswordStrength(newPwd);
                if (pwdErr) {
                    showAdminModalAlert(pwdErr, 'danger');
                    document.getElementById('adminNewPassword')?.focus();
                    return;
                }
            }
            if (newPwd !== confPwd) {
                showAdminModalAlert('New password and confirmation password do not match.', 'danger');
                document.getElementById('adminConfirmPassword')?.focus();
                return;
            }
            const btn = document.getElementById('saveAdminPasswordBtn');
            xpenzSetBtnLoading(btn, true, 'Updating...');
            try {
                const res = await xpenzAjax('dashboard.php', { method: 'POST', body: new FormData(form) });
                if (res.status === 'success') {
                    form.reset();
                    const okMsg = res.message || 'Admin password updated successfully.';
                    showAdminModalAlert(okMsg, 'success');
                    showAdminBanner(okMsg, 'success');
                    xpenzToast(okMsg, 'success');
                } else {
                    const errMsg = res.message || 'Failed to update admin password.';
                    showAdminModalAlert(errMsg, 'danger');
                    xpenzToast(errMsg, 'error');
                }
            } catch (err) {
                showAdminModalAlert('Network error while updating password.', 'danger');
                xpenzToast('Network error while updating password.', 'error');
            } finally {
                xpenzSetBtnLoading(btn, false);
            }
        });
    </script>
</body>
</html>
