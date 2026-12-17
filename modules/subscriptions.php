<?php require_once __DIR__ . '/../php/modules/subscriptions_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscriptions & Bills - XPenz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=20261218">

    <!-- Theme Switcher External JS Engine -->
    <script src="../assets/js/theme.js"></script>

    <style>
        /* Inner boxes hover lift effect */
        .inner-form-box, .inner-table-box {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .inner-form-box:hover, .inner-table-box:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
        }
    </style>
</head>
<body class="bg-dark text-white dashboard-locked">

<div class="dashboard-layout">
    <!-- Fixed Desktop Sidebar -->
    <aside class="sidebar-desktop d-none d-md-flex flex-column py-3 px-3">
        <div class="mb-4 px-2 d-flex align-items-center gap-2">
            <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
        </div>
        
        <?= render_sidebar_nav('subscriptions', false) ?>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="main-content-wrapper">
        <!-- Fixed Top Header -->
        <header class="top-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2 d-md-none">
                <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
            </div>
            <div class="ms-auto d-flex align-items-center gap-2">
                <!-- Google-Style Profile Dropdown Menu -->
                <?= render_profile_dropdown($user_name, $user_email, $initials, false) ?>
            </div>
        </header>

        <!-- Scrollable Body Content -->
        <main class="dashboard-body-content">
            <!-- Session Flash Message -->
            <?php if ($flash_msg !== null): ?>
                <div class="alert alert-<?= htmlspecialchars($flash_msg_type); ?> alert-dismissible fade show" role="alert">
                    <?= $flash_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success py-2"><?= htmlspecialchars($success) ?></div><?php endif; ?>

            <!-- Outer Main Card Box -->
            <div class="card card-custom p-3 p-md-4 mb-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center mb-4 gap-2">
                    <h4 class="m-0 fw-bold text-white"><i class="fa-solid fa-calendar-check me-2 text-primary"></i>Subscriptions & Bills</h4>
                </div>

                <div class="row g-4">
                    <!-- Add Subscription Form (1st Inner Box with Hover) -->
                    <div class="col-12 col-lg-4">
                        <div class="card card-custom inner-form-box p-3 border-secondary h-100">
                            <h5 class="mb-3 fw-bold">Add Subscription / Bill</h5>
                            <form id="addSubscriptionForm" method="POST" class="needs-validation" novalidate>
    <?= csrf_token_field() ?>
                                <input type="hidden" name="add_sub" value="1">
                                
                                <div class="mb-3">
                                    <label class="form-label">Service Title</label>
                                    <input type="text" name="title" class="form-control" placeholder="e.g. Netflix, Wi-Fi, Gym, Car EMI" required>
                                    <div class="invalid-feedback">Please enter a valid service title without special characters.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Amount (₹)</label>
                                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="0.00" required>
                                    <div class="invalid-feedback">Please enter an amount greater than 0.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Billing Cycle</label>
                                    <select name="billing_cycle" class="form-select" required>
                                        <option value="monthly">Monthly</option>
                                        <option value="yearly">Yearly</option>
                                    </select>
                                    <div class="invalid-feedback">Please select a billing cycle.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Next Due Date</label>
                                    <input type="date" name="due_date" class="form-control" min="1900-01-01" max="9999-12-31" required>
                                    <div class="invalid-feedback">Please enter a valid 4-digit year due date.</div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Category</label>
                                    <select name="category" class="form-select" required>
                                        <option value="Entertainment">Entertainment (Netflix, Prime, Spotify)</option>
                                        <option value="Wi-Fi & Broadband">Wi-Fi & Broadband</option>
                                        <option value="Mobile Recharge">Mobile Recharge</option>
                                        <option value="Gym & Fitness">Gym & Fitness</option>
                                        <option value="EMI & Loans">EMI & Loans</option>
                                        <option value="Rent & Utilities">Rent & Utilities</option>
                                        <option value="Insurance Renewal">Insurance Renewal</option>
                                        <option value="Other Bills">Other Bills</option>
                                    </select>
                                    <div class="invalid-feedback">Please select a category.</div>
                                </div>

                                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-plus me-1"></i> Add Record</button>
                            </form>
                        </div>
                    </div>

                    <!-- Subscriptions List (2nd Inner Box with Hover) -->
                    <div class="col-12 col-lg-8">
                        <div class="card card-custom inner-table-box p-3 border-secondary h-100">
                            <h5 class="mb-3 fw-bold">Active Subscriptions & Recurring Bills</h5>
                            <div class="table-responsive xpenz-table-wrap">
                                <table class="table table-dark-custom table-hover align-middle m-0 xpenz-table-fit" id="subscriptionsTable">
                                    <thead>
                                        <tr>
                                            <th>Service</th>
                                            <th>Category</th>
                                            <th>Cycle</th>
                                            <th>Next Due Date</th>
                                            <th>Amount</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="subscriptionsTbody">
                                        <?php if (count($subscriptions) > 0): ?>
                                            <?php foreach ($subscriptions as $s): ?>
                                                <tr>
                                                    <td class="fw-bold col-desc" data-label="Service"><?= htmlspecialchars($s['title']) ?></td>
                                                    <td data-label="Category"><span class="badge bg-secondary"><?= htmlspecialchars($s['category']) ?></span></td>
                                                    <td data-label="Cycle"><span class="badge bg-info text-dark"><?= ucfirst($s['billing_cycle']) ?></span></td>
                                                    <td class="col-date" data-label="Next Due Date"><?= date('d M Y', strtotime($s['due_date'])) ?></td>
                                                    <td class="text-danger fw-bold col-amount" data-label="Amount">₹<?= number_format($s['amount'], 2) ?></td>
                                                    <td class="text-center col-actions" data-label="Action">
                                                        <button type="button" class="btn btn-sm btn-outline-danger delete-sub-btn btn-delete-confirm"
                                                                data-ajax-delete="true"
                                                                data-id="<?= $s['id']; ?>"
                                                                data-title="Confirm Delete Subscription?"
                                                                data-question="Are you sure you want to delete '<?= htmlspecialchars($s['title']) ?>'?"
                                                                data-desc="This recurring subscription and its renewal schedule will be permanently removed."
                                                                title="Delete" aria-label="Delete Subscription">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-4 text-muted xpenz-table-full-cell">
                                                    <i class="fa-solid fa-calendar-xmark fa-2x mb-2 d-block"></i> No subscriptions or recurring bills added yet.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>



<?= render_mobile_nav('subscriptions', false) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/date_validation.js?v=20261217"></script>
<script src="../assets/js/xpenz_ajax.js"></script>
<script>
function renderSubscriptionsRows(subs) {
    const tbody = document.getElementById('subscriptionsTbody');
    if (!tbody) return;
    if (!Array.isArray(subs) || subs.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted xpenz-table-full-cell"><i class="fa-solid fa-calendar-xmark fa-2x mb-2 d-block"></i> No subscriptions or recurring bills added yet.</td></tr>';
        return;
    }
    tbody.innerHTML = subs.map(s => {
        const cycle = (s.billing_cycle || 'monthly');
        const cycleLabel = cycle.charAt(0).toUpperCase() + cycle.slice(1);
        return `
            <tr>
                <td class="fw-bold col-desc" data-label="Service">${xpenzEscapeHtml(s.title)}</td>
                <td data-label="Category"><span class="badge bg-secondary">${xpenzEscapeHtml(s.category)}</span></td>
                <td data-label="Cycle"><span class="badge bg-info text-dark">${xpenzEscapeHtml(cycleLabel)}</span></td>
                <td class="col-date" data-label="Next Due Date">${xpenzEscapeHtml(xpenzFormatDate(s.due_date))}</td>
                <td class="text-danger fw-bold col-amount" data-label="Amount">₹${xpenzFormatMoney(s.amount)}</td>
                <td class="text-center col-actions" data-label="Action">
                    <button type="button" class="btn btn-sm btn-outline-danger delete-sub-btn btn-delete-confirm"
                            data-ajax-delete="true"
                            data-id="${xpenzEscapeHtml(s.id)}"
                            data-title="Confirm Delete Subscription?"
                            data-question="Are you sure you want to delete '${xpenzEscapeHtml(s.title)}'?"
                            data-desc="This recurring subscription and its renewal schedule will be permanently removed."
                            title="Delete" aria-label="Delete Subscription">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </td>
            </tr>`;
    }).join('');
}

document.getElementById('addSubscriptionForm')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const form = this;
    const btn = form.querySelector('button[type="submit"]');
    xpenzSetBtnLoading(btn, true, 'Adding...');
    try {
        const res = await xpenzAjax('subscriptions.php', { method: 'POST', body: new FormData(form) });
        if (res.status === 'success') {
            form.reset();
            renderSubscriptionsRows(res.subscriptions);
            xpenzToast(res.message || 'Subscription added!', 'success');
        } else {
            xpenzToast(res.message || 'Failed to add subscription.', 'error');
        }
    } catch (err) {
        xpenzToast('Network error while adding subscription.', 'error');
    } finally {
        xpenzSetBtnLoading(btn, false);
    }
});

document.getElementById('subscriptionsTbody')?.addEventListener('click', async function (e) {
    const delBtn = e.target.closest('.delete-sub-btn');
    if (!delBtn) return;
    xpenzConfirmDeleteEl(delBtn, async function () {
        const fd = new FormData();
        fd.append('csrf_token', window.XPENZ_CSRF_TOKEN || '');
        fd.append('delete_id', delBtn.getAttribute('data-id'));
        xpenzSetBtnLoading(delBtn, true, '');
        try {
            const res = await xpenzAjax('subscriptions.php', { method: 'POST', body: fd });
            if (res.status === 'success') {
                renderSubscriptionsRows(res.subscriptions);
                xpenzToast(res.message || 'Subscription removed!', 'success');
            } else {
                xpenzToast(res.message || 'Failed to remove subscription.', 'error');
                xpenzSetBtnLoading(delBtn, false);
            }
        } catch (err) {
            xpenzToast('Network error while removing subscription.', 'error');
            xpenzSetBtnLoading(delBtn, false);
        }
    });
});
</script>
</body>
</html>