<?php require_once __DIR__ . '/../php/modules/transactions_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions History - XPenz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=20261218">

    <!-- External Theme Switcher Engine -->
    <script src="../assets/js/theme.js"></script>

    <style>
        .inner-trans-box {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .inner-trans-box:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
        }
    </style>
</head>
<body class="bg-dark text-white dashboard-locked">

<div class="dashboard-layout">
    <!-- Desktop Sidebar Navigation -->
    <aside class="sidebar-desktop d-none d-md-flex flex-column py-3 px-3">
        <div class="mb-4 px-2 d-flex align-items-center gap-2">
            <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
        </div>
        
        <?= render_sidebar_nav('transactions', false) ?>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="main-content-wrapper">
        <!-- Top Fixed Header -->
        <header class="top-header d-flex justify-content-between align-items-center px-3 px-md-4">
            <div class="d-flex align-items-center gap-2 d-md-none">
                <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 34px;">
            </div>

            <!-- Live Date & Time -->
            <div class="d-none d-sm-flex align-items-center gap-3 text-subtle small">
                <span><i class="fa-solid fa-calendar-days me-1 text-primary"></i> <?= date('d M Y') ?></span>
                <span><i class="fa-solid fa-clock me-1 text-success"></i> <span id="liveClock"><?= date('h:i A') ?></span></span>
            </div>

            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="badge bg-secondary text-light d-none d-md-inline-block px-3 py-2 rounded-pill fw-normal" style="font-size: 0.8rem;">
                    <i class="fa-solid fa-shield-halved text-warning me-1"></i> Secure Wallet
                </span>

                <!-- Google-Style Profile Dropdown Menu -->
                <?= render_profile_dropdown($user_name, $user_email, $initials, false) ?>
            </div>
        </header>

        <!-- Scrollable Inner Body -->
        <main class="dashboard-body-content">
            <?php if ($flash_msg !== null): ?>
                <div class="alert alert-<?= htmlspecialchars($flash_msg_type); ?> alert-dismissible fade show mb-4">
                    <?= $flash_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Outer Main Card Box -->
            <div class="card card-custom p-3 p-md-4 mb-4 border-secondary">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center mb-4 gap-3">
                    <h4 class="m-0 fw-bold text-white"><i class="fa-solid fa-list-check me-2 text-primary"></i>Transactions History</h4>
                    
                    <!-- Export Action Buttons -->
                    <div class="d-flex gap-2 flex-wrap">
                        <button onclick="exportToExcel()" class="btn btn-success btn-sm flex-grow-1 flex-sm-grow-0">
                            <i class="fa-solid fa-file-excel me-1"></i> Export Excel
                        </button>
                        <button onclick="exportToPDF()" class="btn btn-danger btn-sm flex-grow-1 flex-sm-grow-0">
                            <i class="fa-solid fa-file-pdf me-1"></i> Export PDF
                        </button>
                    </div>
                </div>

                <!-- Filter & Search Box (Inner Box) -->
                <div class="card card-custom inner-trans-box p-3 mb-4 border-secondary">
                    <form id="transFilterForm" method="GET" class="row g-2 align-items-end needs-validation" novalidate>
                        <div class="col-lg-3 col-md-4 col-sm-6">
                            <label class="form-label small text-subtle">Search Description</label>
                            <input type="text" id="filterSearch" name="search" class="form-control form-control-sm" placeholder="Search title..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="col-lg-2 col-md-3 col-sm-6">
                            <label class="form-label small text-subtle">Type</label>
                            <select id="filterType" name="type" class="form-select form-select-sm">
                                <option value="">All Types</option>
                                <option value="income" <?= $type_filter === 'income' ? 'selected' : '' ?>>Income</option>
                                <option value="expense" <?= $type_filter === 'expense' ? 'selected' : '' ?>>Expense</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-3 col-sm-6">
                            <label class="form-label small text-subtle">Category</label>
                            <select id="filterCategory" name="category" class="form-select form-select-sm">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>" <?= $category_filter === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-3 col-sm-6">
                            <label class="form-label small text-subtle">Start Date</label>
                            <input type="date" id="filterStartDate" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($start_date) ?>" min="1900-01-01" max="9999-12-31">
                        </div>
                        <div class="col-lg-3 col-md-4 col-sm-12">
                            <label class="form-label small text-subtle">End Date</label>
                            <div class="d-flex gap-1">
                                <input type="date" id="filterEndDate" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($end_date) ?>" min="1900-01-01" max="9999-12-31">
                                <button type="submit" class="btn btn-primary btn-sm px-2" title="Filter"><i class="fa-solid fa-filter"></i></button>
                                <button type="button" id="resetFilterBtn" class="btn btn-outline-secondary btn-sm px-2" title="Reset"><i class="fa-solid fa-rotate-right"></i></button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Transactions Table Box (Inner Box) -->
                <div class="card card-custom inner-trans-box p-3 border-secondary">
                    <div class="table-responsive xpenz-table-wrap">
                        <table class="table table-dark-custom table-hover align-middle m-0 xpenz-table-fit" id="transactionsTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Category</th>
                                    <th>Method</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Receipt</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="transactionsTbody">
                                <?php if (count($transactions) > 0): ?>
                                    <?php foreach ($transactions as $t): ?>
                                        <tr>
                                            <td class="col-date" data-label="Date"><?= date('d M Y', strtotime($t['created_at'])) ?></td>
                                            <td class="col-desc" data-label="Description"><?= htmlspecialchars($t['description']) ?></td>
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
                                            <td data-label="Receipt">
                                                <?php if (!empty($t['receipt_image'])): ?>
                                                    <a href="../uploads/<?= htmlspecialchars($t['receipt_image']) ?>" target="_blank" class="btn btn-sm btn-outline-info" title="View Receipt">
                                                        <i class="fa-solid fa-image"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center col-actions" data-label="Action">
                                                <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                                    <!-- Edit Button Triggers Popup Modal -->
                                                    <button type="button" class="btn btn-sm btn-warning edit-btn" 
                                                            data-id="<?= $t['id'] ?>"
                                                            data-type="<?= $t['type'] ?>"
                                                            data-description="<?= htmlspecialchars($t['description']) ?>"
                                                            data-amount="<?= $t['amount'] ?>"
                                                            data-category="<?= htmlspecialchars($t['category']) ?>"
                                                            data-payment="<?= $t['payment_method'] ?? 'online' ?>"
                                                            data-date="<?= date('Y-m-d', strtotime($t['created_at'])) ?>"
                                                            title="Edit Transaction" aria-label="Edit Transaction">
                                                        <i class="fa-solid fa-pen"></i>
                                                    </button>
                                                    <!-- Delete Button -->
                                                    <button type="button" class="btn btn-sm btn-outline-danger delete-trans-btn btn-delete-confirm"
                                                            data-ajax-delete="true"
                                                            data-id="<?= $t['id'] ?>"
                                                            data-title="Confirm Delete Transaction?"
                                                            data-question="Are you sure you want to delete this transaction (<?= htmlspecialchars($t['category']) ?> / ₹<?= number_format($t['amount'], 2) ?>)?"
                                                            data-desc="This will permanently remove the transaction record and recalculate your balance and analytics."
                                                            title="Delete" aria-label="Delete Transaction">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted history-empty-cell">No transactions found matching your filter criteria.</td>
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

<!-- 1. Edit Transaction Popup Modal -->
<div class="modal fade" id="editTransactionModal" tabindex="-1" aria-labelledby="editTransactionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content card-custom border-secondary bg-dark text-white shadow-lg">
            <div class="modal-header border-bottom border-secondary">
                <h5 class="modal-title fw-bold text-warning" id="editTransactionModalLabel"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Transaction</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editTransactionModalForm" method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                <div class="modal-body">
                    <input type="hidden" name="update_transaction_modal" value="1">
                    <input type="hidden" name="trans_id" id="modal_trans_id">

                    <div class="mb-3">
                        <label class="form-label small text-subtle">Type *</label>
                        <select name="type" id="modal_type" class="form-select" required>
                            <option value="income">Income</option>
                            <option value="expense">Expense</option>
                        </select>
                        <div class="invalid-feedback">Please select a transaction type.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-subtle">Title / Description *</label>
                        <input type="text" name="description" id="modal_description" class="form-control" required>
                        <div class="invalid-feedback">Please enter a valid description without special characters.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-subtle">Amount (₹) *</label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="modal_amount" class="form-control" required>
                        <div class="invalid-feedback">Please enter an amount greater than 0.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-subtle">Category *</label>
                        <select name="category" id="modal_category" class="form-select" required>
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
                            <option value="Salary">Salary</option>
                            <option value="Freelance">Freelance</option>
                            <option value="Investments">Investments</option>
                        </select>
                        <div class="invalid-feedback">Please select a category.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-subtle">Payment Method *</label>
                        <select name="payment_method" id="modal_payment_method" class="form-select" required>
                            <option value="online">UPI / Online Payment</option>
                            <option value="cash">Cash Wallet</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="credit_card">Credit Card</option>
                        </select>
                        <div class="invalid-feedback">Please select a payment method.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-subtle">Transaction Date *</label>
                        <input type="date" name="transaction_date" id="modal_transaction_date" class="form-control" min="1900-01-01" max="9999-12-31" required>
                        <div class="invalid-feedback">Please enter a valid 4-digit year date.</div>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning text-dark fw-bold btn-sm"><i class="fa-solid fa-floppy-disk me-1"></i> Update Transaction</button>
                </div>
            </form>
        </div>
    </div>
</div>


<?= render_mobile_nav('transactions', false) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/date_validation.js?v=20261218"></script>
<script src="../assets/js/xpenz_ajax.js"></script>
<script>
    // Live Clock Updater
    function updateClock() {
        const now = new Date();
        let hours = now.getHours();
        let minutes = now.getMinutes();
        const ampm = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        hours = hours ? hours : 12;
        minutes = minutes < 10 ? '0' + minutes : minutes;
        const strTime = hours + ':' + minutes + ' ' + ampm;
        const clockElem = document.getElementById('liveClock');
        if (clockElem) {
            clockElem.innerText = strTime;
        }
    }
    setInterval(updateClock, 1000);

    // Render Transactions Rows via AJAX
    function renderTransactionsRows(transactions) {
        const tbody = document.getElementById('transactionsTbody');
        if (!tbody) return;
        if (!Array.isArray(transactions) || transactions.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted history-empty-cell">No transactions found matching your filter criteria.</td></tr>';
            return;
        }
        tbody.innerHTML = transactions.map(t => {
            const pm = (t.payment_method || 'online').toLowerCase();
            const isCash = pm === 'cash';
            const isInc = t.type === 'income';
            const dateStr = (t.created_at || '').slice(0, 10);
            const receiptCell = t.receipt_image
                ? `<a href="../uploads/${xpenzEscapeHtml(t.receipt_image)}" target="_blank" class="btn btn-sm btn-outline-info" title="View Receipt"><i class="fa-solid fa-image"></i></a>`
                : '<span class="text-muted small">None</span>';

            return `
                <tr>
                    <td class="col-date" data-label="Date">${xpenzEscapeHtml(xpenzFormatDate(t.created_at))}</td>
                    <td class="col-desc" data-label="Description">${xpenzEscapeHtml(t.description)}</td>
                    <td data-label="Category"><span class="badge bg-secondary">${xpenzEscapeHtml(t.category)}</span></td>
                    <td data-label="Method"><span class="badge ${isCash ? 'bg-warning text-dark' : 'bg-info text-dark'}">${xpenzEscapeHtml(pm.toUpperCase())}</span></td>
                    <td data-label="Type"><span class="badge ${isInc ? 'bg-success' : 'bg-danger'}">${isInc ? 'Income' : 'Expense'}</span></td>
                    <td class="col-amount" data-label="Amount"><strong class="${isInc ? 'text-success' : 'text-danger'}">${isInc ? '+' : '-'} ₹${xpenzFormatMoney(t.amount)}</strong></td>
                    <td data-label="Receipt">${receiptCell}</td>
                    <td class="text-center col-actions" data-label="Action">
                        <div class="d-inline-flex align-items-center justify-content-center gap-1">
                            <button type="button" class="btn btn-sm btn-warning edit-btn"
                                    data-id="${xpenzEscapeHtml(t.id)}"
                                    data-type="${xpenzEscapeHtml(t.type)}"
                                    data-description="${xpenzEscapeHtml(t.description)}"
                                    data-amount="${xpenzEscapeHtml(t.amount)}"
                                    data-category="${xpenzEscapeHtml(t.category)}"
                                    data-payment="${xpenzEscapeHtml(pm)}"
                                    data-date="${xpenzEscapeHtml(dateStr)}"
                                    title="Edit Transaction" aria-label="Edit Transaction">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger delete-trans-btn btn-delete-confirm"
                                    data-ajax-delete="true"
                                    data-id="${xpenzEscapeHtml(t.id)}"
                                    data-title="Confirm Delete Transaction?"
                                    data-question="Are you sure you want to delete this transaction (${xpenzEscapeHtml(t.category)} / ₹${xpenzFormatMoney(t.amount)})?"
                                    data-desc="This will permanently remove the transaction record and recalculate your balance and analytics."
                                    title="Delete" aria-label="Delete Transaction">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>`;
        }).join('');
    }

    function updateFilterCategories(categories) {
        const select = document.getElementById('filterCategory');
        if (!select || !Array.isArray(categories)) return;
        const currentVal = select.value;
        select.innerHTML = '<option value="">All Categories</option>' + categories.map(cat =>
            `<option value="${xpenzEscapeHtml(cat)}" ${cat === currentVal ? 'selected' : ''}>${xpenzEscapeHtml(cat)}</option>`
        ).join('');
    }

    function getCurrentFilterParams() {
        return {
            search: document.getElementById('filterSearch')?.value.trim() || '',
            type: document.getElementById('filterType')?.value || '',
            category: document.getElementById('filterCategory')?.value || '',
            start_date: document.getElementById('filterStartDate')?.value || '',
            end_date: document.getElementById('filterEndDate')?.value || ''
        };
    }

    async function loadTransactionsAjax() {
        const filters = getCurrentFilterParams();
        const qs = new URLSearchParams();
        Object.entries(filters).forEach(([k, v]) => { if (v) qs.set(k, v); });
        const cleanUrl = qs.toString() ? ('transactions.php?' + qs.toString()) : 'transactions.php';
        window.history.replaceState({}, '', cleanUrl);

        qs.set('ajax', 'list');
        try {
            const data = await xpenzAjax('transactions.php?' + qs.toString(), { method: 'GET' });
            if (data.status === 'success') {
                renderTransactionsRows(data.transactions);
                updateFilterCategories(data.categories);
            }
        } catch (err) {
            xpenzToast('Failed to load transactions.', 'error');
        }
    }

    const filterForm = document.getElementById('transFilterForm');
    if (filterForm) {
        filterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            loadTransactionsAjax();
        });
        let searchTimer = null;
        document.getElementById('filterSearch')?.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(loadTransactionsAjax, 300);
        });
        ['filterType', 'filterCategory'].forEach(id => {
            document.getElementById(id)?.addEventListener('change', loadTransactionsAjax);
        });
        ['filterStartDate', 'filterEndDate'].forEach(id => {
            const dateEl = document.getElementById(id);
            if (!dateEl) return;
            const maybeLoadFilter = function () {
                const v = (dateEl.value || '').trim();
                if (v === '') {
                    loadTransactionsAjax();
                    return;
                }
                const yr = parseInt((v.split('-')[0] || ''), 10);
                if (/^\d{4}-\d{2}-\d{2}$/.test(v) && yr >= 1900 && yr <= 9999) {
                    loadTransactionsAjax();
                }
            };
            dateEl.addEventListener('change', maybeLoadFilter);
            dateEl.addEventListener('blur', maybeLoadFilter);
        });
        document.getElementById('resetFilterBtn')?.addEventListener('click', function () {
            filterForm.reset();
            ['filterSearch', 'filterStartDate', 'filterEndDate'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
            ['filterType', 'filterCategory'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.selectedIndex = 0;
            });
            loadTransactionsAjax();
        });
    }

    // Event Delegation for Edit & Delete Buttons in Transactions Table
    document.getElementById('transactionsTbody')?.addEventListener('click', async function (e) {
        const editBtn = e.target.closest('.edit-btn');
        if (editBtn) {
            document.getElementById('modal_trans_id').value = editBtn.getAttribute('data-id');
            document.getElementById('modal_type').value = editBtn.getAttribute('data-type');
            document.getElementById('modal_description').value = editBtn.getAttribute('data-description');
            document.getElementById('modal_amount').value = editBtn.getAttribute('data-amount');
            const catVal = (editBtn.getAttribute('data-category') || '').trim();
            const catSelect = document.getElementById('modal_category');
            let catFound = false;
            for (let i = 0; i < catSelect.options.length; i++) {
                if (catSelect.options[i].value.trim().toLowerCase() === catVal.toLowerCase()) {
                    catSelect.selectedIndex = i;
                    catFound = true;
                    break;
                }
            }
            if (!catFound && catVal) {
                catSelect.add(new Option(catVal, catVal, true, true));
            }
            document.getElementById('modal_payment_method').value = editBtn.getAttribute('data-payment');
            const dateInput = document.getElementById('modal_transaction_date') || document.getElementById('modal_created_at');
            if (dateInput) {
                dateInput.value = editBtn.getAttribute('data-date');
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editTransactionModal')).show();
            return;
        }

        const delBtn = e.target.closest('.delete-trans-btn');
        if (delBtn) {
            xpenzConfirmDeleteEl(delBtn, async function () {
                const transId = delBtn.getAttribute('data-id');
                const fd = new FormData();
                fd.append('csrf_token', window.XPENZ_CSRF_TOKEN || '');
                fd.append('delete_id', transId);
                const filters = getCurrentFilterParams();
                fd.append('filter_search', filters.search);
                fd.append('filter_type', filters.type);
                fd.append('filter_category', filters.category);
                fd.append('filter_start_date', filters.start_date);
                fd.append('filter_end_date', filters.end_date);

                xpenzSetBtnLoading(delBtn, true, '');
                try {
                    const data = await xpenzAjax('transactions.php', { method: 'POST', body: fd });
                    if (data.status === 'success') {
                        renderTransactionsRows(data.transactions);
                        updateFilterCategories(data.categories);
                        xpenzToast(data.message || 'Transaction deleted successfully!', 'success');
                    } else {
                        xpenzToast(data.message || 'Failed to delete transaction.', 'error');
                        xpenzSetBtnLoading(delBtn, false);
                    }
                } catch (err) {
                    xpenzToast('Network error while deleting transaction.', 'error');
                    xpenzSetBtnLoading(delBtn, false);
                }
            });
        }
    });

    // AJAX Submit for Edit Transaction Modal
    document.getElementById('editTransactionModalForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const form = this;
        const btn = form.querySelector('button[type="submit"]');
        const fd = new FormData(form);
        const filters = getCurrentFilterParams();
        fd.append('filter_search', filters.search);
        fd.append('filter_type', filters.type);
        fd.append('filter_category', filters.category);
        fd.append('filter_start_date', filters.start_date);
        fd.append('filter_end_date', filters.end_date);

        xpenzSetBtnLoading(btn, true, 'Updating...');
        try {
            const data = await xpenzAjax('transactions.php', { method: 'POST', body: fd });
            if (data.status === 'success') {
                renderTransactionsRows(data.transactions);
                updateFilterCategories(data.categories);
                if (typeof window.xpenzCloseModal === 'function') window.xpenzCloseModal('editTransactionModal');
                xpenzToast(data.message || 'Transaction updated successfully!', 'success');
            } else {
                xpenzToast(data.message || 'Failed to update transaction.', 'error');
            }
        } catch (err) {
            xpenzToast('Network error while updating transaction.', 'error');
        } finally {
            xpenzSetBtnLoading(btn, false);
        }
    });

    // Export Table to Excel (CSV format)
    function exportToExcel() {
        let tableHTML = document.getElementById("transactionsTable").outerHTML;
        let filename = "Xpenz_Transactions_Report.xls";
        let downloadLink = document.createElement("a");
        downloadLink.href = 'data:application/vnd.ms-excel,' + encodeURIComponent(tableHTML);
        downloadLink.download = filename;
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }

    // Export Table to PDF (Print preview dialog)
    function exportToPDF() {
        let printWindow = window.open('', '', 'height=700,width=900');
        printWindow.document.write('<html><head><title>Transactions Report - XPenz</title>');
        printWindow.document.write('<style>body { font-family: Arial, sans-serif; color: #333; padding: 20px; } h2 { text-align: center; color: #4f46e5; } table { width: 100%; border-collapse: collapse; margin-top: 20px; } th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: left; font-size: 14px; } th { background-color: #f3f4f6; }</style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write('<h2>XPenz - Transactions History Report</h2>');
        
        // Clone table to clean up action/receipt columns before printing
        let tableClone = document.getElementById("transactionsTable").cloneNode(true);
        for (let row of tableClone.rows) {
            if(row.cells.length > 7) { row.deleteCell(7); } // Remove Action column
        }
        printWindow.document.write(tableClone.outerHTML);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.focus();
        setTimeout(() => {
            printWindow.print();
            printWindow.close();
        }, 500);
    }
</script>
</body>
</html>