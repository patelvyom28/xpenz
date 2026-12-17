<?php require_once __DIR__ . '/../php/modules/goals_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Goal-based Savings - XPenz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=20261218">

    <!-- Theme Switcher External JS Engine -->
    <script src="../assets/js/theme.js"></script>

    <style>
        /* Inner boxes hover lift effect */
        .inner-form-box, .inner-goal-box {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .inner-form-box:hover, .inner-goal-box:hover {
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
        
        <?= render_sidebar_nav('goals', false) ?>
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
            <?php if ($flash_msg !== null): ?>
                <div class="alert alert-<?= htmlspecialchars($flash_msg_type); ?> alert-dismissible fade show">
                    <?= $flash_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success py-2"><?= htmlspecialchars($success) ?></div><?php endif; ?>

            <!-- Outer Main Card Box -->
            <div class="card card-custom p-3 p-md-4 mb-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center mb-4 gap-2">
                    <h4 class="m-0 fw-bold text-white"><i class="fa-solid fa-bullseye me-2 text-primary"></i>Goal-based Savings Tracker</h4>
                </div>

                <div class="row g-4">
                    <!-- Add New Goal Form (1st Inner Box with Hover) -->
                    <div class="col-12 col-lg-4">
                        <div class="card card-custom inner-form-box p-3 border-secondary h-100">
                            <h5 class="mb-3 fw-bold">Set New Savings Goal</h5>
                            <form id="addGoalForm" method="POST" class="needs-validation" novalidate>
    <?= csrf_token_field() ?>
                                <input type="hidden" name="add_goal" value="1">
                                
                                <div class="mb-3">
                                    <label class="form-label">Goal Title</label>
                                    <input type="text" name="goal_name" class="form-control" placeholder="e.g. New Laptop, Emergency Fund, Goa Trip" required>
                                    <div class="invalid-feedback">Please enter a valid goal title without special characters.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Target Amount (₹)</label>
                                    <input type="number" step="0.01" min="0.01" name="target_amount" class="form-control" placeholder="50000" required>
                                    <div class="invalid-feedback">Please enter a target amount greater than 0.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Initial Savings (₹)</label>
                                    <input type="number" step="0.01" min="0" name="current_amount" class="form-control" placeholder="0.00">
                                    <div class="invalid-feedback">Please enter a valid savings amount.</div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Target Date</label>
                                    <input type="date" name="target_date" class="form-control" min="1900-01-01" max="9999-12-31" required>
                                    <div class="invalid-feedback">Please enter a valid 4-digit year target date.</div>
                                </div>

                                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-plus me-1"></i> Create Goal</button>
                            </form>
                        </div>
                    </div>

                    <!-- Goals Progress List (2nd Inner Box container) -->
                    <div class="col-12 col-lg-8">
                        <div id="goalsListContainer" class="row g-3">
                            <?php if (count($goals) > 0): ?>
                                <?php foreach ($goals as $g): $percent = $g['percent']; $is_completed = !empty($g['is_completed']); ?>
                                    <div class="col-12">
                                        <div class="card card-custom inner-goal-box p-4 border-secondary">
                                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                                <div>
                                                    <h5 class="m-0 fw-bold"><?= htmlspecialchars($g['goal_name']) ?></h5>
                                                    <small class="text-subtle">Target Date: <?= date('d M Y', strtotime($g['target_date'])) ?></small>
                                                </div>
                                                <div class="d-flex align-items-center gap-1">
                                                    <?php if ($is_completed): ?>
                                                        <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> Completed</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark"><i class="fa-solid fa-spinner me-1"></i> In Progress</span>
                                                    <?php endif; ?>
                                                    <button type="button" class="btn btn-sm btn-outline-info ms-1 edit-goal-btn"
                                                            data-id="<?= $g['id'] ?>"
                                                            data-name="<?= htmlspecialchars($g['goal_name']) ?>"
                                                            data-target="<?= htmlspecialchars($g['target_amount']) ?>"
                                                            data-current="<?= htmlspecialchars($g['current_amount']) ?>"
                                                            data-date="<?= htmlspecialchars($g['target_date']) ?>"
                                                            title="Edit Goal">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-danger delete-goal-btn btn-delete-confirm"
                                                            data-ajax-delete="true"
                                                            data-id="<?= $g['id'] ?>"
                                                            data-title="Confirm Delete Savings Goal?"
                                                            data-question="Are you sure you want to delete the goal '<?= htmlspecialchars($g['goal_name']) ?>'?"
                                                            data-desc="All saved progress tracking for this goal will be permanently removed."
                                                            title="Delete Goal" aria-label="Delete Goal">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="d-flex justify-content-between text-subtle small mb-1 flex-wrap gap-1">
                                                <span>Saved: ₹<?= number_format($g['current_amount'], 2) ?></span>
                                                <span>Target: ₹<?= number_format($g['target_amount'], 2) ?> (<?= $percent ?>%)</span>
                                            </div>

                                            <div class="progress bg-secondary mb-2" style="height: 12px;">
                                                <div class="progress-bar <?= $is_completed ? 'bg-success' : 'bg-primary' ?>" role="progressbar" style="width: <?= min(100, $percent) ?>%;" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                            <div class="text-end small mb-0 <?= $is_completed ? 'text-success fw-semibold' : 'text-subtle' ?>">
                                                <?= $is_completed ? 'Goal target reached!' : ('Remaining: ₹' . number_format($g['remaining'], 2)) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12 text-center py-5 text-muted card card-custom border-secondary">
                                    <i class="fa-solid fa-bullseye fa-3x mb-3 text-primary"></i>
                                    <h5>No savings goals created yet.</h5>
                                    <p class="m-0">Start setting targets for your financial future!</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>



<!-- Edit Goal Modal -->
<div class="modal fade" id="editGoalModal" tabindex="-1" aria-labelledby="editGoalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom border-secondary bg-dark text-white shadow-lg">
            <div class="modal-header border-bottom border-secondary">
                <h5 class="modal-title fw-bold text-info" id="editGoalModalLabel"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Savings Goal</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editGoalModalForm" method="POST" class="needs-validation" novalidate>
                <?= csrf_token_field() ?>
                <input type="hidden" name="edit_goal" value="1">
                <input type="hidden" name="goal_id" id="edit_goal_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Goal Title *</label>
                        <input type="text" name="goal_name" id="edit_goal_name" class="form-control" required>
                        <div class="invalid-feedback">Please enter a valid goal title without special characters.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Target Amount (₹) *</label>
                        <input type="number" step="0.01" min="0.01" name="target_amount" id="edit_goal_target" class="form-control" required>
                        <div class="invalid-feedback">Please enter a target amount greater than 0.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Saved Amount (₹) *</label>
                        <input type="number" step="0.01" min="0" name="current_amount" id="edit_goal_current" class="form-control" required>
                        <div class="invalid-feedback">Saved amount cannot be negative.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small text-subtle">Target Date *</label>
                        <input type="date" name="target_date" id="edit_goal_date" class="form-control" min="1900-01-01" max="9999-12-31" required>
                        <div class="invalid-feedback">Please enter a valid 4-digit year date.</div>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-dark fw-bold btn-sm"><i class="fa-solid fa-floppy-disk me-1"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= render_mobile_nav('goals', false) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/date_validation.js?v=20261217"></script>
<script src="../assets/js/xpenz_ajax.js"></script>
<script>
function renderGoalsList(goals) {
    const container = document.getElementById('goalsListContainer');
    if (!container) return;
    if (!Array.isArray(goals) || goals.length === 0) {
        container.innerHTML = `
            <div class="col-12 text-center py-5 text-muted card card-custom border-secondary">
                <i class="fa-solid fa-bullseye fa-3x mb-3 text-primary"></i>
                <h5>No savings goals created yet.</h5>
                <p class="m-0">Start setting targets for your financial future!</p>
            </div>`;
        return;
    }

    container.innerHTML = goals.map(g => {
        const pct = Math.min(100, Math.max(0, Number(g.percent || 0)));
        const achieved = !!g.is_completed || g.status === 'achieved' || pct >= 100;
        const badgeHtml = achieved
            ? '<span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i> Completed</span>'
            : '<span class="badge bg-warning text-dark"><i class="fa-solid fa-spinner me-1"></i> In Progress</span>';
        const remainingHtml = achieved
            ? '<div class="text-end small mb-0 text-success fw-semibold">Goal target reached!</div>'
            : `<div class="text-end small mb-0 text-subtle">Remaining: ₹${xpenzFormatMoney(Math.max(0, Number(g.target_amount || 0) - Number(g.current_amount || 0)))}</div>`;

        return `
            <div class="col-12">
                <div class="card card-custom inner-goal-box p-4 border-secondary">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                        <div>
                            <h5 class="m-0 fw-bold">${xpenzEscapeHtml(g.goal_name)}</h5>
                            <small class="text-subtle">Target Date: ${xpenzEscapeHtml(xpenzFormatDate(g.target_date))}</small>
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            ${badgeHtml}
                            <button type="button" class="btn btn-sm btn-outline-info ms-1 edit-goal-btn"
                                    data-id="${xpenzEscapeHtml(g.id)}"
                                    data-name="${xpenzEscapeHtml(g.goal_name)}"
                                    data-target="${xpenzEscapeHtml(g.target_amount)}"
                                    data-current="${xpenzEscapeHtml(g.current_amount)}"
                                    data-date="${xpenzEscapeHtml(g.target_date)}"
                                    title="Edit Goal">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger delete-goal-btn btn-delete-confirm"
                                    data-ajax-delete="true"
                                    data-id="${xpenzEscapeHtml(g.id)}"
                                    data-title="Confirm Delete Savings Goal?"
                                    data-question="Are you sure you want to delete the goal '${xpenzEscapeHtml(g.goal_name)}'?"
                                    data-desc="All saved progress tracking for this goal will be permanently removed."
                                    title="Delete Goal" aria-label="Delete Goal">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between text-subtle small mb-1 flex-wrap gap-1">
                        <span>Saved: ₹${xpenzFormatMoney(g.current_amount)}</span>
                        <span>Target: ₹${xpenzFormatMoney(g.target_amount)} (${pct}%)</span>
                    </div>
                    <div class="progress bg-secondary mb-2" style="height: 12px;">
                        <div class="progress-bar ${achieved ? 'bg-success' : 'bg-primary'}" role="progressbar" style="width: ${pct}%;" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    ${remainingHtml}
                </div>
            </div>`;
    }).join('');
}

document.getElementById('addGoalForm')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const form = this;
    const btn = form.querySelector('button[type="submit"]');
    xpenzSetBtnLoading(btn, true, 'Creating...');
    try {
        const res = await xpenzAjax('goals.php', { method: 'POST', body: new FormData(form) });
        if (res.status === 'success') {
            form.reset();
            renderGoalsList(res.goals);
            xpenzToast(res.message || 'Goal created!', 'success');
        } else {
            xpenzToast(res.message || 'Failed to create goal.', 'error');
        }
    } catch (err) {
        xpenzToast('Network error while creating goal.', 'error');
    } finally {
        xpenzSetBtnLoading(btn, false);
    }
});

const goalsContainer = document.getElementById('goalsListContainer');

goalsContainer?.addEventListener('click', function (e) {
    const editBtn = e.target.closest('.edit-goal-btn');
    if (editBtn) {
        document.getElementById('edit_goal_id').value = editBtn.getAttribute('data-id') || '';
        document.getElementById('edit_goal_name').value = editBtn.getAttribute('data-name') || '';
        document.getElementById('edit_goal_target').value = editBtn.getAttribute('data-target') || '';
        document.getElementById('edit_goal_current').value = editBtn.getAttribute('data-current') || '0';
        document.getElementById('edit_goal_date').value = (editBtn.getAttribute('data-date') || '').slice(0, 10);
        const modalEl = document.getElementById('editGoalModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
        return;
    }

    const delBtn = e.target.closest('.delete-goal-btn');
    if (!delBtn) return;
    xpenzConfirmDeleteEl(delBtn, async function () {
        const fd = new FormData();
        fd.append('csrf_token', window.XPENZ_CSRF_TOKEN || '');
        fd.append('delete_id', delBtn.getAttribute('data-id'));
        xpenzSetBtnLoading(delBtn, true, '');
        try {
            const res = await xpenzAjax('goals.php', { method: 'POST', body: fd });
            if (res.status === 'success') {
                renderGoalsList(res.goals);
                xpenzToast(res.message || 'Goal deleted!', 'success');
            } else {
                xpenzToast(res.message || 'Failed to delete goal.', 'error');
                xpenzSetBtnLoading(delBtn, false);
            }
        } catch (err) {
            xpenzToast('Network error while deleting goal.', 'error');
            xpenzSetBtnLoading(delBtn, false);
        }
    });
});

document.getElementById('editGoalModalForm')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const form = this;
    const btn = form.querySelector('button[type="submit"]');
    xpenzSetBtnLoading(btn, true, 'Saving...');
    try {
        const res = await xpenzAjax('goals.php', { method: 'POST', body: new FormData(form) });
        if (res.status === 'success') {
            const modalEl = document.getElementById('editGoalModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
            renderGoalsList(res.goals);
            xpenzToast(res.message || 'Goal updated!', 'success');
        } else {
            xpenzToast(res.message || 'Failed to update goal.', 'error');
        }
    } catch (err) {
        xpenzToast('Network error while updating goal.', 'error');
    } finally {
        xpenzSetBtnLoading(btn, false);
    }
});
</script>
</body>
</html>