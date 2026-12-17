<?php require_once __DIR__ . '/php/home_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - XPenz</title>
    
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#0d1117">
    <link rel="icon" type="image/png" href="assets/images/logo.png">

    <!-- CSS Links -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=20261218">
    
    <script src="assets/js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .inner-home-box {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .inner-home-box:hover {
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
            <img src="assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
        </div>
        <?= render_sidebar_nav('dashboard', true) ?>
    </aside>

    <!-- Main Content Area -->
    <div class="main-content-wrapper">
        <!-- Top Sticky Header -->
        <header class="top-header d-flex justify-content-between align-items-center px-3 px-md-4">
            <div class="d-flex align-items-center gap-2 d-md-none">
                <img src="assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
            </div>

            <div class="ms-auto d-flex align-items-center gap-3">
                <?= render_profile_dropdown($user_name, $user_email, $initials, true) ?>
            </div>
        </header>

        <!-- Main Scrollable Body Content -->
        <main class="dashboard-body-content">
            <?php if (!empty($active_system_notice)): ?>
                <div class="alert alert-info border-info border-opacity-50 text-white d-flex align-items-center justify-content-between p-3 rounded-3 mb-4 shadow-sm" style="background: linear-gradient(135deg, rgba(14, 165, 233, 0.2), rgba(15, 23, 42, 0.8));" role="alert">
                    <div class="d-flex align-items-center gap-3">
                        <span class="badge bg-info text-dark px-3 py-2 rounded-pill fw-bold"><i class="fa-solid fa-bullhorn me-1"></i> Announcement</span>
                        <div>
                            <strong class="text-info d-block fs-6"><?= htmlspecialchars($active_system_notice['title']) ?></strong>
                            <span class="small text-light opacity-90"><?= nl2br(htmlspecialchars($active_system_notice['message'])) ?></span>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if ($flash_msg !== null): ?>
                <div class="alert alert-<?= htmlspecialchars($flash_msg_type); ?> alert-dismissible fade show mb-4">
                    <?= $flash_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div id="homeBudgetAlertArea">
            <?php if ($monthly_budget > 0): ?>
                <?php if ($current_month_expense > $monthly_budget): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-3 rounded-3 mb-4" role="alert">
                        <i class="fa-solid fa-triangle-exclamation fs-4"></i>
                        <div>
                            <strong>Monthly Budget Exceeded!</strong> Spent <strong>₹<?= number_format($current_month_expense, 2) ?></strong> / <strong>₹<?= number_format($monthly_budget, 2) ?></strong>.
                        </div>
                    </div>
                <?php elseif ($current_month_expense >= ($monthly_budget * 0.8)): ?>
                    <div class="alert alert-warning d-flex align-items-center gap-3 rounded-3 mb-4 text-dark" role="alert">
                        <i class="fa-solid fa-circle-exclamation fs-4"></i>
                        <div>
                            <strong>Budget Warning!</strong> Used <strong><?= $budget_percent ?>%</strong> of budget limit (₹<?= number_format($current_month_expense, 2) ?> / ₹<?= number_format($monthly_budget, 2) ?>).
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            </div>

            <!-- Outer Main Card Box -->
            <div class="card card-custom p-3 p-md-4 mb-4">
                <div class="welcome-header mb-4 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-end gap-3">
                    <div>
                        <h2 class="welcome-title fw-bold text-white mb-1">
                            Welcome back, <?= htmlspecialchars($user_name) ?>! 👋
                        </h2>
                        <p class="welcome-subtext text-subtle m-0">
                            Real-time wallet balance & transaction dashboard.
                        </p>
                    </div>
                    <div id="homeBudgetBox" class="text-start text-sm-end w-100 w-sm-auto <?= $monthly_budget > 0 ? '' : 'd-none' ?>">
                        <small class="text-subtle d-block">Monthly Budget Used</small>
                        <strong class="text-white fs-6" id="homeBudgetSummaryText">₹<?= number_format($current_month_expense, 2) ?> / ₹<?= number_format($monthly_budget, 2) ?></strong>
                        <div class="progress mt-1 ms-sm-auto" style="height: 6px; width: 100%; max-width: 160px;">
                            <div id="homeBudgetProgressBar" class="progress-bar <?= $current_month_expense > $monthly_budget ? 'bg-danger' : ($current_month_expense >= ($monthly_budget * 0.8) ? 'bg-warning' : 'bg-success') ?>" role="progressbar" style="width: <?= $budget_percent ?>%"></div>
                        </div>
                    </div>
                </div>

                <!-- Overview Summary Cards -->
                <div class="summary-grid mb-4">
                    <div class="card card-custom inner-home-box card-income-border p-3 border-secondary">
                        <small class="text-subtle text-uppercase fw-bold" style="font-size: 0.7rem;">Total Income</small>
                        <h4 id="homeTotalIncome" class="text-success mt-2 mb-0 fw-bold">₹<?= number_format($total_income, 2); ?></h4>
                    </div>
                    <div class="card card-custom inner-home-box card-expense-border p-3 border-secondary">
                        <small class="text-subtle text-uppercase fw-bold" style="font-size: 0.7rem;">Total Expense</small>
                        <h4 id="homeTotalExpense" class="text-danger mt-2 mb-0 fw-bold">₹<?= number_format($total_expense, 2); ?></h4>
                    </div>
                    <div class="card card-custom inner-home-box cash-wallet-card p-3">
                        <small class="text-subtle text-uppercase fw-bold" style="font-size: 0.7rem;">💵 Cash Wallet</small>
                        <h4 id="homeCashBalance" class="text-warning mt-2 mb-0 fw-bold">₹<?= number_format($cash_balance, 2); ?></h4>
                    </div>
                    <div class="card card-custom inner-home-box online-wallet-card p-3">
                        <small class="text-subtle text-uppercase fw-bold" style="font-size: 0.7rem;">📱 Bank / Online</small>
                        <h4 id="homeOnlineBalance" class="text-info mt-2 mb-0 fw-bold">₹<?= number_format($online_balance, 2); ?></h4>
                    </div>
                </div>

                <!-- Quick Action Buttons -->
                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <div class="card card-custom inner-home-box border border-success btn-action-income p-3 text-center" role="button" data-bs-toggle="modal" data-bs-target="#addIncomeModal">
                            <div class="d-flex align-items-center justify-content-center gap-2 py-1">
                                <i class="fa-solid fa-circle-plus text-success fs-4"></i>
                                <span class="fw-bold text-white fs-6">Add Income</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card card-custom inner-home-box border border-danger btn-action-expense p-3 text-center" role="button" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                            <div class="d-flex align-items-center justify-content-center gap-2 py-1">
                                <i class="fa-solid fa-circle-minus text-danger fs-4"></i>
                                <span class="fw-bold text-white fs-6">Add Expense</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="card card-custom inner-home-box p-3 h-100 border-secondary">
                            <h6 class="mb-3 text-white fw-bold"><i class="fa-solid fa-chart-pie me-2 text-primary"></i>Expense Breakdown</h6>
                            <div class="chart-container d-flex justify-content-center align-items-center">
                                <canvas id="expenseChart"></canvas>
                                <div id="homeExpenseEmptyState" class="chart-empty-state <?= count($chart_values) > 0 ? 'd-none' : '' ?>">
                                    <i class="fa-solid fa-chart-pie text-secondary fs-3 mb-2"></i>
                                    <p class="text-subtle m-0 small">No expense data recorded yet</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card card-custom inner-home-box p-3 h-100 border-secondary">
                            <h6 class="mb-3 text-white fw-bold"><i class="fa-solid fa-chart-column me-2 text-success"></i>Income vs Expense</h6>
                            <div class="chart-container">
                                <canvas id="compareChart"></canvas>
                                <div id="homeCompareEmptyState" class="chart-empty-state <?= ($total_income > 0 || $total_expense > 0) ? 'd-none' : '' ?>">
                                    <i class="fa-solid fa-chart-column text-secondary fs-3 mb-2"></i>
                                    <p class="text-subtle m-0 small">No income or expense data yet</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity Table Section -->
                <div class="card card-custom inner-home-box p-3 border-secondary">
                    <h6 class="mb-3 text-white fw-bold fs-6"><i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>Today's Activity</h6>
                    <div class="table-responsive xpenz-table-wrap">
                        <table class="table table-dark-custom table-hover align-middle m-0 xpenz-table-fit" id="homeRecentTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Method</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody id="homeRecentTbody">
                                <?php if (count($recent_transactions) > 0): ?>
                                    <?php foreach ($recent_transactions as $t): ?>
                                        <tr>
                                            <td class="col-date" data-label="Date"><?= date('d M Y', strtotime($t['created_at'])) ?></td>
                                            <td class="col-desc" data-label="Title"><?= htmlspecialchars($t['description']) ?></td>
                                            <td data-label="Category"><span class="badge bg-secondary"><?= htmlspecialchars($t['category']) ?></span></td>
                                            <td data-label="Method">
                                                <span class="badge <?= ($t['payment_method'] ?? 'online') === 'cash' ? 'bg-warning text-dark' : 'bg-info text-dark' ?>">
                                                    <?= strtoupper($t['payment_method'] ?? 'online') ?>
                                                </span>
                                            </td>
                                            <td data-label="Type">
                                                <span class="badge <?= $t['type'] === 'income' ? 'bg-success' : 'bg-danger' ?>">
                                                    <?= ucfirst($t['type']) ?>
                                                </span>
                                            </td>
                                            <td class="col-amount" data-label="Amount">
                                                <strong class="<?= $t['type'] === 'income' ? 'text-success' : 'text-danger' ?>">
                                                    <?= $t['type'] === 'income' ? '+' : '-' ?> ₹<?= number_format($t['amount'], 2) ?>
                                                </strong>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-3 text-muted history-empty-cell">No transactions recorded today.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- ================= MODAL POPUPS ================= -->

<!-- Quick Set/Update Budget Modal -->
<div class="modal fade" id="setBudgetModal" tabindex="-1" aria-labelledby="setBudgetModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom border-secondary bg-dark text-white shadow-lg">
            <div class="modal-header border-bottom border-secondary">
                <h5 class="modal-title fw-bold" id="setBudgetModalLabel"><i class="fa-solid fa-wallet me-2 text-primary"></i>Set Monthly Budget</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="setBudgetForm" method="POST" class="needs-validation" novalidate>
    <?= csrf_token_field() ?>
                <div class="modal-body">
                    <input type="hidden" name="update_budget" value="1">
                    <div class="mb-3">
                        <label class="form-label text-subtle">Monthly Expense Budget Limit (₹)</label>
                        <input type="number" step="0.01" min="0" name="budget_amount" class="form-control" value="<?= htmlspecialchars($monthly_budget); ?>" placeholder="e.g. 50000" required>
                        <div class="invalid-feedback">Please enter a valid monthly budget amount.</div>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk me-1"></i> Save Budget</button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- Bottom Right Dynamic Toast Notification Popup -->
<div id="smartExpenseToast" class="toast-popup shadow-lg">
    <div class="toast-popup-header d-flex justify-content-between align-items-center">
        <span><i class="fa-solid <?= $reminder_icon ?> me-1"></i> XPenz Smart Reminder</span>
        <button type="button" class="btn-close-custom" onclick="dismissToast()">&times;</button>
    </div>
    <div class="toast-popup-body">
        <?= htmlspecialchars($reminder_text) ?>
    </div>
</div>

<!-- Mobile Fixed Bottom Navigation Bar -->
<?= render_mobile_nav('dashboard', true) ?>

<!-- ================= ADD INCOME MODAL ================= -->
<div class="modal fade" id="addIncomeModal" tabindex="-1" aria-labelledby="addIncomeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom border-secondary bg-dark text-white shadow-lg">
            <div class="modal-header border-bottom border-secondary">
                <h5 class="modal-title fw-bold text-success" id="addIncomeModalLabel"><i class="fa-solid fa-circle-plus me-2"></i>Add Income</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addIncomeForm" action="modules/add_transaction.php?type=income" method="POST" class="needs-validation" novalidate>
    <?= csrf_token_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Title / Description *</label>
                        <input type="text" name="description" class="form-control" placeholder="e.g. Salary, Freelance" required>
                        <div class="invalid-feedback">Please enter a valid title without special characters.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Amount (₹) *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="0.00" required>
                        <div class="invalid-feedback">Please enter an amount greater than 0.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Category *</label>
                        <input type="text" name="category" class="form-control" list="incomeCategories" placeholder="Type or select category" required>
                        <div class="invalid-feedback">Please enter a valid category.</div>
                        <datalist id="incomeCategories">
                            <option value="Salary">
                            <option value="Freelance">
                            <option value="Pocket Money">
                            <option value="Investments">
                            <option value="Other Income">
                        </datalist>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Payment Method *</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="online">UPI / Online Payment</option>
                            <option value="cash">Cash Wallet</option>
                        </select>
                        <div class="invalid-feedback">Please select a payment method.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Transaction Date *</label>
                        <input type="date" name="created_at" class="form-control" value="<?= date('Y-m-d') ?>" min="1900-01-01" max="9999-12-31" required>
                        <div class="invalid-feedback">Please enter a valid 4-digit year date.</div>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm"><i class="fa-solid fa-check me-1"></i> Save Income</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= ADD EXPENSE MODAL ================= -->
<div class="modal fade" id="addExpenseModal" tabindex="-1" aria-labelledby="addExpenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom border-secondary bg-dark text-white shadow-lg">
            <div class="modal-header border-bottom border-secondary">
                <h5 class="modal-title fw-bold text-danger" id="addExpenseModalLabel"><i class="fa-solid fa-circle-minus me-2"></i>Add Expense</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addExpenseForm" action="modules/add_transaction.php?type=expense" method="POST" class="needs-validation" novalidate>
    <?= csrf_token_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Title / Description *</label>
                        <input type="text" name="description" class="form-control" placeholder="e.g. Tea & Snacks, Dinner" required>
                        <div class="invalid-feedback">Please enter a valid title without special characters.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Amount (₹) *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="0.00" required>
                        <div class="invalid-feedback">Please enter an amount greater than 0.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Category *</label>
                        <select name="category" class="form-select" required>
                            <option value="" disabled selected>Select Category</option>
                            <option value="Food & Snacks">Food & Snacks</option>
                            <option value="Bills & Utilities">Bills & Utilities</option>
                            <option value="Grocery">Grocery</option>
                            <option value="Shopping">Shopping</option>
                            <option value="Entertainment">Entertainment</option>
                            <option value="Transport">Transport</option>
                            <option value="Healthcare">Healthcare</option>
                            <option value="EMI & Loans">EMI & Loans</option>
                            <option value="Education">Education</option>
                            <option value="Rent">Rent</option>
                            <option value="Other Expense">Other Expense</option>
                        </select>
                        <div class="invalid-feedback">Please select a category.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Payment Method *</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="online">UPI / Online Payment</option>
                            <option value="cash">Cash Wallet</option>
                        </select>
                        <div class="invalid-feedback">Please select a payment method.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-subtle">Transaction Date *</label>
                        <input type="date" name="created_at" class="form-control" value="<?= date('Y-m-d') ?>" min="1900-01-01" max="9999-12-31" required>
                        <div class="invalid-feedback">Please enter a valid 4-digit year date.</div>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-check me-1"></i> Save Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    window.chartLabels = <?= json_encode($chart_labels) ?>;
    window.chartValues = <?= json_encode($chart_values) ?>;
    window.totalIncome = <?= (float)$total_income ?>;
    window.totalExpense = <?= (float)$total_expense ?>;
    window.reminderText = "<?= addslashes($reminder_text) ?>";
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/xpenz_ajax.js"></script>
<script src="assets/js/dashboard.js?v=20261218b"></script>
<script src="assets/js/date_validation.js?v=20261217"></script>

<!-- Clean XPenz Profile & Password Modals Container -->
<?= render_profile_modals($user_name, $user_email, $initials, true) ?>
</body>
</html>