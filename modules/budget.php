<?php require_once __DIR__ . '/../php/modules/budget_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget Manager - XPenz</title>
    <meta name="description" content="Category budget tracking, period filtering, and spending limits in XPenz.">

    <!-- CSS Links -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

    <!-- Theme Lock Engine -->
    <script src="../assets/js/theme.js"></script>

    <style>
        .inner-budget-box {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .inner-budget-box:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
        }
    </style>
</head>
<body class="bg-dark text-white dashboard-locked">

<div class="dashboard-layout">
    <!-- Fixed Desktop Sidebar Navigation -->
    <aside class="sidebar-desktop d-none d-md-flex flex-column py-3 px-3">
        <div class="mb-4 px-2 d-flex align-items-center gap-2">
            <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
        </div>
        <?= render_sidebar_nav('budget', false) ?>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="main-content-wrapper">
        <!-- Fixed Top Header -->
        <header class="top-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2 d-md-none">
                <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
            </div>
            <div class="ms-auto d-flex align-items-center gap-2">
                <?= render_profile_dropdown($user_name, $user_email, $initials, false) ?>
            </div>
        </header>

        <!-- Scrollable Body Content -->
        <main class="dashboard-body-content">
            <?php if ($flash_msg !== null): ?>
                <div class="alert alert-<?= htmlspecialchars($flash_msg_type); ?> alert-dismissible fade show mb-4" role="alert">
                    <i class="fa-solid fa-circle-info me-2"></i><?= $flash_msg; ?>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Outer Main Card Box -->
            <div class="card card-custom p-3 p-md-4 mb-4 border-secondary">
                <!-- Standard Module Header Bar -->
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center mb-4 gap-3">
                    <div>
                        <h4 class="m-0 fw-bold text-white">
                            <i class="fa-solid fa-wallet me-2 text-primary"></i>Budget Manager
                        </h4>
                        <small id="budgetPeriodSubtitle" class="text-subtle">
                            <i class="fa-regular fa-calendar-days me-1 text-info"></i><?= htmlspecialchars($period_label); ?> Financial Cap &amp; Target Tracking
                        </small>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <select id="budgetPeriodFilterSelect" class="form-select form-select-sm bg-dark border-secondary text-white flex-grow-1 flex-sm-grow-0" style="min-width: 145px;" aria-label="Filter Budget Period">
                            <option value="all" <?= $selected_period === 'all' ? 'selected' : '' ?>>All Periods</option>
                            <option value="monthly" <?= $selected_period === 'monthly' ? 'selected' : '' ?>>Monthly (1M)</option>
                            <option value="quarterly" <?= $selected_period === 'quarterly' ? 'selected' : '' ?>>Quarterly (3M)</option>
                            <option value="half_yearly" <?= $selected_period === 'half_yearly' ? 'selected' : '' ?>>Half-Yearly (6M)</option>
                            <option value="yearly" <?= $selected_period === 'yearly' ? 'selected' : '' ?>>Yearly (12M)</option>
                        </select>
                        <button type="button" class="btn btn-primary btn-sm fw-semibold flex-grow-1 flex-sm-grow-0" onclick="openBudgetModal()">
                            <i class="fa-solid fa-plus me-1"></i> Set Budget
                        </button>
                    </div>
                </div>

                <!-- Dynamic Budget Alerts & 75%+ Warnings -->
                <div id="budgetAlertsContainer">
                    <?php if (!empty($budget_alerts)): ?>
                        <?php foreach ($budget_alerts as $alert): ?>
                            <div class="alert alert-danger d-flex align-items-center gap-3 alert-dismissible fade show mb-3" role="alert">
                                <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                                <div class="flex-grow-1">
                                    <strong>Budget Exceeded:</strong> <?= htmlspecialchars($alert['category']); ?> is over by <strong>₹<?= number_format($alert['over_amount'], 2); ?></strong>
                                    <div class="small opacity-75">Spent ₹<?= number_format($alert['spent'], 2); ?> / Limit ₹<?= number_format($alert['target_amount'], 2); ?> (<?= $alert['pct']; ?>% used)</div>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if (!empty($budget_warnings)): ?>
                        <?php foreach ($budget_warnings as $warn): ?>
                            <div class="alert alert-warning d-flex align-items-center gap-3 alert-dismissible fade show mb-3 text-dark" role="alert">
                                <i class="fa-solid fa-circle-exclamation fs-5"></i>
                                <div class="flex-grow-1">
                                    <strong>Budget Warning:</strong> Reached <strong><?= $warn['raw_pct']; ?>%</strong> of <?= htmlspecialchars($warn['category']); ?> limit
                                    <div class="small">Spent ₹<?= number_format($warn['spent'], 2); ?> / Limit ₹<?= number_format($warn['target_amount'], 2); ?></div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Budget Limit Summary Card -->
                <div class="row g-3 mb-4">
                    <div class="col-12">
                        <div class="card card-custom inner-budget-box p-3 border-secondary border-start border-4 border-primary h-100">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <small class="text-subtle text-uppercase fw-semibold" style="font-size: 0.72rem;">Budget Limit</small>
                                <i class="fa-solid fa-bullseye text-primary"></i>
                            </div>
                            <h5 id="budgetMonthlyCap" class="fw-bold text-white m-0">₹<?= number_format($effective_budget, 2); ?></h5>
                        </div>
                    </div>
                </div>

                <!-- Overall Progress Bar Card -->
                <div class="card card-custom inner-budget-box p-3 border-secondary mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                        <h6 class="m-0 fw-bold text-white"><i class="fa-solid fa-gauge-high me-2 text-info"></i>Overall Period Budget Utilization</h6>
                        <span id="budgetDonutPct" class="badge" style="background-color: <?= $ring_color; ?>22; color: <?= $ring_color; ?>; border: 1px solid <?= $ring_color; ?>55;">
                            <?= $overall_raw_pct; ?>% Used
                        </span>
                    </div>
                    <div class="progress bg-secondary" style="height: 12px;">
                        <div id="budgetOverallProgressBar" class="progress-bar" role="progressbar"
                             style="width: <?= min(100, $overall_pct); ?>%; background-color: <?= $ring_color; ?>;"
                             aria-valuenow="<?= min(100, $overall_pct); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>

                <!-- Category Budget Limits Table (.xpenz-table-fit) -->
                <div class="card card-custom inner-budget-box p-3 border-secondary mb-0">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h5 class="m-0 fw-bold fs-6"><i class="fa-solid fa-sliders me-2 text-info"></i>Category Budget Limits</h5>
                        <span id="budgetActiveCount" class="badge bg-secondary"><?= count($budget_list); ?> Active</span>
                    </div>

                    <div id="budgetListWrapper">
                        <div class="table-responsive xpenz-table-wrap">
                            <table class="table table-dark-custom table-hover align-middle m-0 xpenz-table-fit" id="budgetTable">
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        <th>Period</th>
                                        <th>Spent / Limit</th>
                                        <th>Balance</th>
                                        <th>Utilization</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="budgetTbody">
                                    <?php if (count($budget_list) > 0): ?>
                                        <?php foreach ($budget_list as $b): $is_over = ($b['remaining'] < 0); ?>
                                            <tr>
                                                <td class="col-desc fw-bold" data-label="Category">
                                                    <i class="fa-solid <?= htmlspecialchars($b['icon']); ?> me-2" style="color: <?= $b['health_col']; ?>;"></i>
                                                    <?= htmlspecialchars($b['category']); ?>
                                                </td>
                                                <td data-label="Period">
                                                    <span class="badge bg-dark border border-secondary text-info" title="<?= htmlspecialchars($b['p_title']); ?>">
                                                        <?= htmlspecialchars($b['p_label']); ?>
                                                    </span>
                                                </td>
                                                <td class="col-amount" data-label="Spent / Limit">
                                                    <span>₹<?= number_format($b['spent'], 0); ?></span>
                                                    <small class="text-subtle"> / ₹<?= number_format($b['target_amount'], 0); ?></small>
                                                </td>
                                                <td class="col-amount fw-semibold" data-label="Balance" style="color: <?= $is_over ? '#ef4444' : $b['health_col']; ?>;">
                                                    <?= $is_over ? ('Over by ₹' . number_format(abs($b['remaining']), 0)) : ('Left: ₹' . number_format($b['remaining'], 0)); ?>
                                                </td>
                                                <td data-label="Utilization">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="progress bg-secondary flex-grow-1" style="height: 8px; min-width: 64px;">
                                                            <div class="progress-bar" role="progressbar"
                                                                 style="width: <?= min(100, $b['pct']); ?>%; background-color: <?= $b['health_col']; ?>;"
                                                                 aria-valuenow="<?= min(100, $b['pct']); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                        </div>
                                                        <small class="fw-bold" style="color: <?= $b['health_col']; ?>;"><?= $b['raw_pct']; ?>%</small>
                                                    </div>
                                                </td>
                                                <td class="text-center col-actions" data-label="Action">
                                                    <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                                        <button type="button" class="btn btn-sm btn-warning edit-budget-btn"
                                                                data-id="<?= (int)$b['id']; ?>"
                                                                data-cat="<?= htmlspecialchars($b['category']); ?>"
                                                                data-amt="<?= htmlspecialchars($b['target_amount']); ?>"
                                                                data-period="<?= htmlspecialchars($b['period']); ?>"
                                                                title="Edit Budget" aria-label="Edit Budget">
                                                            <i class="fa-solid fa-pen"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-outline-danger delete-budget-btn btn-delete-confirm"
                                                                data-ajax-delete="true"
                                                                data-id="<?= (int)$b['id']; ?>"
                                                                data-cat="<?= htmlspecialchars($b['category']); ?>"
                                                                data-title="Confirm Delete Budget Limit?"
                                                                data-question="Are you sure you want to delete the budget limit for '<?= htmlspecialchars($b['category']); ?>'?"
                                                                data-desc="Active tracking and alerts for this category will be disabled. Your transaction records will remain completely safe."
                                                                title="Delete Budget" aria-label="Delete Budget">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted xpenz-table-full-cell">
                                                <i class="fa-solid fa-chart-pie fa-2x mb-2 d-block text-primary"></i>
                                                No category budgets set for this period. Click <strong>Set Budget</strong> to add one.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Standard Dark Bootstrap 5 Modal: Add / Edit Category Budget -->
<div class="modal fade" id="budgetModal" tabindex="-1" aria-labelledby="modalHeading" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom border-secondary bg-dark text-white shadow-lg">
            <div class="modal-header border-bottom border-secondary">
                <h5 class="modal-title fw-bold text-info" id="modalHeading"><i class="fa-solid fa-bullseye me-2"></i>Set Category Budget</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="budgetModalForm" method="POST" action="budget.php" class="needs-validation" novalidate>
                <?= csrf_token_field(); ?>
                <input type="hidden" name="action" value="save_budget">
                <input type="hidden" name="budget_id" id="budgetModalId" value="0">
                <input type="hidden" name="month_year" value="<?= htmlspecialchars($current_month); ?>">

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="budgetCategorySelect" class="form-label small text-subtle">Category Name *</label>
                        <select id="budgetCategorySelect" name="category" class="form-select" required>
                            <option value="" disabled selected>Select Category</option>
                            <option value="Food & Snacks">Food &amp; Snacks</option>
                            <option value="Bills & Utilities">Bills &amp; Utilities</option>
                            <option value="Grocery">Grocery</option>
                            <option value="Shopping">Shopping</option>
                            <option value="Entertainment">Entertainment</option>
                            <option value="Transport">Transport</option>
                            <option value="Healthcare">Healthcare</option>
                            <option value="EMI & Loans">EMI &amp; Loans</option>
                            <option value="Education">Education</option>
                            <option value="Rent">Rent</option>
                            <option value="Other Expense">Other Expense</option>
                        </select>
                        <div class="invalid-feedback">Please select a category.</div>
                    </div>

                    <div class="mb-3">
                        <label for="budgetPeriodInput" class="form-label small text-subtle">Budget Period *</label>
                        <select id="budgetPeriodInput" name="period" class="form-select" required>
                            <option value="monthly">Monthly (1 Month)</option>
                            <option value="quarterly">Quarterly (3 Months)</option>
                            <option value="half_yearly">Half-Yearly (6 Months)</option>
                            <option value="yearly">Yearly (12 Months)</option>
                        </select>
                        <div class="invalid-feedback">Please select a budget period.</div>
                    </div>

                    <div class="mb-2">
                        <label id="budgetAmountLabel" for="budgetAmountInput" class="form-label small text-subtle">Target Limit (₹) *</label>
                        <input type="number" id="budgetAmountInput" name="target_amount" step="0.01" min="1" class="form-control" placeholder="e.g. 5000" required>
                        <div class="invalid-feedback">Please enter a budget target limit of at least 1.</div>
                        <small id="budgetAmountHelp" class="text-subtle d-block mt-1">Target cap for Monthly (1 Month).</small>
                    </div>
                </div>

                <div class="modal-footer border-top border-secondary">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                        <i class="fa-solid fa-check me-1"></i> Save Limit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Mobile Bottom Navigation -->
<?= render_mobile_nav('budget', false) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/date_validation.js?v=20261217"></script>
<script src="../assets/js/xpenz_ajax.js"></script>
<script>
window.XPENZ_ACTIVE_BUDGET_PERIOD = <?= json_encode($selected_period); ?>;

function updatePeriodHelpText(period) {
    const labelMap = {
        'monthly': 'Monthly Target Limit (₹) *',
        'quarterly': 'Quarterly Target Limit (₹) *',
        'half_yearly': 'Half-Yearly Target Limit (₹) *',
        'yearly': 'Yearly Target Limit (₹) *'
    };
    const helpMap = {
        'monthly': 'Target cap for Monthly (1 Month).',
        'quarterly': 'Target cap for Quarterly (3 Months).',
        'half_yearly': 'Target cap for Half-Yearly (6 Months).',
        'yearly': 'Target cap for Yearly (12 Months).'
    };
    const labelEl = document.getElementById('budgetAmountLabel');
    const helpEl = document.getElementById('budgetAmountHelp');
    if (labelEl) labelEl.textContent = labelMap[period] || 'Target Limit (₹) *';
    if (helpEl) helpEl.textContent = helpMap[period] || 'Target cap for selected period.';
}

document.getElementById('budgetPeriodInput')?.addEventListener('change', function () {
    updatePeriodHelpText(this.value);
});

function openBudgetModal(cat = '', amt = '', period = 'monthly', budgetId = 0) {
    const modalEl = document.getElementById('budgetModal');
    const catSelect = document.getElementById('budgetCategorySelect');
    const amtInput = document.getElementById('budgetAmountInput');
    const idInput = document.getElementById('budgetModalId');
    const periodSelect = document.getElementById('budgetPeriodInput');
    const heading = document.getElementById('modalHeading');

    if (idInput) idInput.value = Number(budgetId) || 0;

    if (cat) {
        let catFound = false;
        for (let i = 0; i < catSelect.options.length; i++) {
            if (catSelect.options[i].value.trim().toLowerCase() === cat.trim().toLowerCase()) {
                catSelect.selectedIndex = i;
                catFound = true;
                break;
            }
        }
        if (!catFound && cat.trim() !== '') {
            catSelect.add(new Option(cat, cat, true, true));
        }
        amtInput.value = amt;
        if (heading) heading.innerHTML = '<i class="fa-solid fa-pen-to-square me-2"></i>Edit Category Budget';
    } else {
        catSelect.selectedIndex = 0;
        amtInput.value = '';
        if (heading) heading.innerHTML = '<i class="fa-solid fa-bullseye me-2"></i>Set Category Budget';
    }

    const activePeriod = period || (window.XPENZ_ACTIVE_BUDGET_PERIOD !== 'all' ? window.XPENZ_ACTIVE_BUDGET_PERIOD : 'monthly');
    if (periodSelect) periodSelect.value = activePeriod;
    updatePeriodHelpText(activePeriod);

    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function closeBudgetModal() {
    const modalEl = document.getElementById('budgetModal');
    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const inst = bootstrap.Modal.getInstance(modalEl) || bootstrap.Modal.getOrCreateInstance(modalEl);
        if (inst) inst.hide();
    }
}

function updateBudgetDashboardUI(d) {
    if (!d) return;
    if (d.filter_period) window.XPENZ_ACTIVE_BUDGET_PERIOD = d.filter_period;

    const periodSubtitle = document.getElementById('budgetPeriodSubtitle');
    if (periodSubtitle && d.period_label) {
        periodSubtitle.innerHTML = '<i class="fa-regular fa-calendar-days me-1 text-info"></i>' + xpenzEscapeHtml(d.period_label) + ' Financial Cap &amp; Target Tracking';
    }

    const monthlyCap = document.getElementById('budgetMonthlyCap');
    if (monthlyCap) monthlyCap.textContent = '₹' + xpenzFormatMoney(d.effective_budget);

    const overallBadge = document.getElementById('budgetDonutPct');
    const overallBar = document.getElementById('budgetOverallProgressBar');
    const barPct = Math.min(100, Math.max(0, Number(d.overall_pct || 0)));
    const rawOverallPct = Number(d.overall_raw_pct ?? barPct);
    const ringCol = d.ring_color || '#10b981';

    if (overallBadge) {
        overallBadge.textContent = rawOverallPct + '% Used';
        overallBadge.style.backgroundColor = ringCol + '22';
        overallBadge.style.color = ringCol;
        overallBadge.style.border = '1px solid ' + ringCol + '55';
    }
    if (overallBar) {
        overallBar.style.width = barPct + '%';
        overallBar.style.backgroundColor = ringCol;
        overallBar.setAttribute('aria-valuenow', barPct);
    }

    const alertsContainer = document.getElementById('budgetAlertsContainer');
    if (alertsContainer) {
        let html = '';
        (d.budget_alerts || []).forEach(a => {
            html += `
                <div class="alert alert-danger d-flex align-items-center gap-3 alert-dismissible fade show mb-3" role="alert">
                    <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                    <div class="flex-grow-1">
                        <strong>Budget Exceeded:</strong> ${xpenzEscapeHtml(a.category)} is over by <strong>₹${xpenzFormatMoney(a.over_amount)}</strong>
                        <div class="small opacity-75">Spent ₹${xpenzFormatMoney(a.spent)} / Limit ₹${xpenzFormatMoney(a.target_amount)} (${xpenzEscapeHtml(a.pct)}% used)</div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>`;
        });
        (d.budget_warnings || []).forEach(w => {
            html += `
                <div class="alert alert-warning d-flex align-items-center gap-3 alert-dismissible fade show mb-3 text-dark" role="alert">
                    <i class="fa-solid fa-circle-exclamation fs-5"></i>
                    <div class="flex-grow-1">
                        <strong>Budget Warning:</strong> Reached <strong>${xpenzEscapeHtml(w.raw_pct)}%</strong> of ${xpenzEscapeHtml(w.category)} limit
                        <div class="small">Spent ₹${xpenzFormatMoney(w.spent)} / Limit ₹${xpenzFormatMoney(w.target_amount)}</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>`;
        });
        alertsContainer.innerHTML = html;
    }

    const list = d.budget_list || [];
    const countBadge = document.getElementById('budgetActiveCount');
    if (countBadge) countBadge.textContent = list.length + ' Active';

    const tbody = document.getElementById('budgetTbody');
    if (tbody) {
        if (list.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted xpenz-table-full-cell">
                        <i class="fa-solid fa-chart-pie fa-2x mb-2 d-block text-primary"></i>
                        No category budgets set for this period. Click <strong>Set Budget</strong> to add one.
                    </td>
                </tr>`;
        } else {
            tbody.innerHTML = list.map(b => {
                const rem = Number(b.remaining || 0);
                const isOver = rem < 0;
                const bPct = Math.min(100, Math.max(0, Number(b.pct || 0)));
                const rawPct = Number(b.raw_pct ?? bPct);
                const col = xpenzEscapeHtml(b.health_col || '#10b981');
                const balText = isOver ? ('Over by ₹' + xpenzFormatMoney(Math.abs(rem), 0)) : ('Left: ₹' + xpenzFormatMoney(rem, 0));

                return `
                    <tr>
                        <td class="col-desc fw-bold" data-label="Category">
                            <i class="fa-solid ${xpenzEscapeHtml(b.icon)} me-2" style="color: ${col};"></i>
                            ${xpenzEscapeHtml(b.category)}
                        </td>
                        <td data-label="Period">
                            <span class="badge bg-dark border border-secondary text-info" title="${xpenzEscapeHtml(b.p_title)}">
                                ${xpenzEscapeHtml(b.p_label)}
                            </span>
                        </td>
                        <td class="col-amount" data-label="Spent / Limit">
                            <span>₹${xpenzFormatMoney(b.spent, 0)}</span>
                            <small class="text-subtle"> / ₹${xpenzFormatMoney(b.target_amount, 0)}</small>
                        </td>
                        <td class="col-amount fw-semibold" data-label="Balance" style="color: ${isOver ? '#ef4444' : col};">
                            ${balText}
                        </td>
                        <td data-label="Utilization">
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress bg-secondary flex-grow-1" style="height: 8px; min-width: 64px;">
                                    <div class="progress-bar" role="progressbar" style="width: ${bPct}%; background-color: ${col};" aria-valuenow="${bPct}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <small class="fw-bold" style="color: ${col};">${xpenzEscapeHtml(rawPct)}%</small>
                            </div>
                        </td>
                        <td class="text-center col-actions" data-label="Action">
                            <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                <button type="button" class="btn btn-sm btn-warning edit-budget-btn"
                                        data-id="${xpenzEscapeHtml(b.id)}"
                                        data-cat="${xpenzEscapeHtml(b.category)}"
                                        data-amt="${xpenzEscapeHtml(b.target_amount)}"
                                        data-period="${xpenzEscapeHtml(b.period)}"
                                        title="Edit Budget" aria-label="Edit Budget">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger delete-budget-btn btn-delete-confirm"
                                        data-ajax-delete="true"
                                        data-id="${xpenzEscapeHtml(b.id)}"
                                        data-cat="${xpenzEscapeHtml(b.category)}"
                                        data-title="Confirm Delete Budget Limit?"
                                        data-question="Are you sure you want to delete the budget limit for '${xpenzEscapeHtml(b.category)}'?"
                                        data-desc="Active tracking and alerts for this category will be disabled. Your transaction records will remain completely safe."
                                        title="Delete Budget" aria-label="Delete Budget">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>`;
            }).join('');
        }
    }
}

document.getElementById('budgetPeriodFilterSelect')?.addEventListener('change', async function () {
    const period = this.value || 'all';
    window.XPENZ_ACTIVE_BUDGET_PERIOD = period;
    window.history.replaceState({}, '', period === 'all' ? 'budget.php' : ('budget.php?filter_period=' + encodeURIComponent(period)));
    try {
        const res = await xpenzAjax('budget.php?ajax=data&filter_period=' + encodeURIComponent(period), { method: 'GET' });
        if (res.status === 'success' && res.data) {
            updateBudgetDashboardUI(res.data);
        }
    } catch (err) {
        xpenzToast('Failed to switch budget period.', 'error');
    }
});

document.getElementById('budgetModalForm')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const form = this;
    const btn = form.querySelector('button[type="submit"]');
    const fd = new FormData(form);
    fd.append('filter_period', window.XPENZ_ACTIVE_BUDGET_PERIOD || 'all');
    xpenzSetBtnLoading(btn, true, 'Saving...');
    try {
        const res = await xpenzAjax('budget.php', { method: 'POST', body: fd });
        if (res.status === 'success') {
            updateBudgetDashboardUI(res.data);
            closeBudgetModal();
            xpenzToast(res.message || 'Budget saved!', 'success');
        } else {
            xpenzToast(res.message || 'Failed to save budget.', 'error');
        }
    } catch (err) {
        xpenzToast('Network error while saving budget.', 'error');
    } finally {
        xpenzSetBtnLoading(btn, false);
    }
});

document.getElementById('budgetListWrapper')?.addEventListener('click', async function (e) {
    const editBtn = e.target.closest('.edit-budget-btn');
    if (editBtn) {
        openBudgetModal(
            editBtn.getAttribute('data-cat'),
            editBtn.getAttribute('data-amt'),
            editBtn.getAttribute('data-period'),
            editBtn.getAttribute('data-id') || 0
        );
        return;
    }

    const delBtn = e.target.closest('.delete-budget-btn');
    if (delBtn) {
        xpenzConfirmDeleteEl(delBtn, async function () {
            const fd = new FormData();
            fd.append('csrf_token', window.XPENZ_CSRF_TOKEN || '');
            fd.append('action', 'delete_budget');
            fd.append('budget_id', delBtn.getAttribute('data-id'));
            fd.append('filter_period', window.XPENZ_ACTIVE_BUDGET_PERIOD || 'all');
            xpenzSetBtnLoading(delBtn, true, '');
            try {
                const res = await xpenzAjax('budget.php', { method: 'POST', body: fd });
                if (res.status === 'success') {
                    updateBudgetDashboardUI(res.data);
                    xpenzToast(res.message || 'Budget removed!', 'info');
                } else {
                    xpenzToast(res.message || 'Failed to remove budget.', 'error');
                    xpenzSetBtnLoading(delBtn, false);
                }
            } catch (err) {
                xpenzToast('Network error while removing budget.', 'error');
                xpenzSetBtnLoading(delBtn, false);
            }
        });
    }
});
</script>
</body>
</html>
