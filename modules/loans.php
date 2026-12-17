<?php require_once __DIR__ . '/../php/modules/loans_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loans & Insurance Portfolio - XPenz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

    <!-- External Theme Switcher Engine -->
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
        
        <?= render_sidebar_nav('loans', false) ?>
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
                    <h4 class="m-0 fw-bold text-white"><i class="fa-solid fa-building-columns me-2 text-primary"></i>Loans & Insurance Portfolio</h4>
                </div>

                <div class="row g-4">
                    <!-- Add Form Box (1st Inner Box with Hover) -->
                    <div class="col-12 col-lg-4">
                        <div class="card card-custom inner-form-box p-3 border-secondary h-100">
                            <h5 class="mb-3 fw-bold">Add Loan / Insurance / EMI</h5>
                            <form id="addLoanForm" method="POST" class="needs-validation" novalidate>
    <?= csrf_token_field() ?>
                                <input type="hidden" name="add_portfolio" value="1">
                                
                                <div class="mb-3">
                                    <label class="form-label">Type</label>
                                    <select name="type" class="form-select" required>
                                        <option value="loan">Car / Home Loan</option>
                                        <option value="insurance">Health / Term Insurance</option>
                                        <option value="emi">Product EMI (Gadgets/Appliances)</option>
                                    </select>
                                    <div class="invalid-feedback">Please select a portfolio type.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Title / Item Name</label>
                                    <input type="text" name="title" class="form-control" placeholder="e.g. Brezza Loan, Health Policy" required>
                                    <div class="invalid-feedback">Please enter a valid title without special characters.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Provider / Bank Name</label>
                                    <input type="text" name="lender_provider" class="form-control" placeholder="e.g. HDFC Bank, LIC">
                                    <div class="invalid-feedback">Special characters are not allowed in provider name.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Total Amount / Cover (₹)</label>
                                    <input type="number" step="0.01" min="0.01" name="total_amount" class="form-control" placeholder="500000" required>
                                    <div class="invalid-feedback">Please enter an amount greater than 0.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Monthly Installment / Premium (₹)</label>
                                    <input type="number" step="0.01" min="0.01" name="monthly_installment" class="form-control" placeholder="12000" required>
                                    <div class="invalid-feedback">Please enter an installment greater than 0.</div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Monthly Due Day (1-31)</label>
                                    <input type="number" min="1" max="31" name="due_day" class="form-control" placeholder="5" required>
                                    <div class="invalid-feedback">Please enter a valid day between 1 and 31.</div>
                                </div>

                                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-plus me-1"></i> Add Record</button>
                            </form>
                        </div>
                    </div>

                    <!-- Liabilities Table Box (2nd Inner Box with Hover) -->
                    <div class="col-12 col-lg-8">
                        <div class="card card-custom inner-table-box p-3 border-secondary h-100">
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center mb-3 gap-2">
                                <h5 class="m-0 fw-bold">Active Liabilities & Policies</h5>
                                <!-- Type Filter Form -->
                                <form id="loanFilterForm" method="GET" action="loans.php" class="d-flex align-items-center gap-2 needs-validation" novalidate>
                                    <select id="loanFilterSelect" name="filter_type" class="form-select form-select-sm flex-grow-1 flex-sm-grow-0">
                                        <option value="">All Types</option>
                                        <option value="loan" <?= $filter_type === 'loan' ? 'selected' : '' ?>>Loan</option>
                                        <option value="insurance" <?= $filter_type === 'insurance' ? 'selected' : '' ?>>Insurance</option>
                                        <option value="emi" <?= $filter_type === 'emi' ? 'selected' : '' ?>>EMI</option>
                                    </select>
                                    <button type="button" id="resetLoanFilterBtn" class="btn btn-outline-secondary btn-sm <?= empty($filter_type) ? 'd-none' : '' ?>" title="Reset Filter"><i class="fa-solid fa-rotate-right"></i></button>
                                </form>
                            </div>

                            <div class="table-responsive xpenz-table-wrap">
                                <table class="table table-dark-custom table-hover align-middle m-0 xpenz-table-fit" id="loansTable">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Type</th>
                                            <th>Remaining / Total</th>
                                            <th>Due Day</th>
                                            <th>Installment</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="loansTbody">
                                        <?php if (count($items) > 0): ?>
                                            <?php foreach ($items as $item): $remaining = $item['remaining']; ?>
                                                <tr>
                                                    <td class="col-desc" data-label="Title">
                                                        <div class="fw-bold"><?= htmlspecialchars($item['title']) ?></div>
                                                        <small class="text-subtle"><?= htmlspecialchars($item['lender_provider'] ?: 'N/A') ?></small>
                                                    </td>
                                                    <td data-label="Type"><span class="badge bg-warning text-dark"><?= strtoupper($item['type']) ?></span></td>
                                                    <td class="col-amount" data-label="Remaining / Total">
                                                        <div class="fw-bold">₹<?= number_format($remaining, 2) ?></div>
                                                        <small class="text-subtle">of ₹<?= number_format($item['total_amount'], 2) ?></small>
                                                    </td>
                                                    <td data-label="Due Day">Every <?= $item['due_day'] ?>th</td>
                                                    <td class="text-danger fw-bold col-amount" data-label="Installment">₹<?= number_format($item['monthly_installment'], 2) ?></td>
                                                    <td class="text-center col-actions" data-label="Action">
                                                        <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                                            <?php if ($remaining <= 0): ?>
                                                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Paid</span>
                                                            <?php endif; ?>
                                                            <button type="button" class="btn btn-sm btn-outline-danger delete-loan-btn btn-delete-confirm"
                                                                    data-ajax-delete="true"
                                                                    data-id="<?= $item['id']; ?>"
                                                                    data-title="Confirm Delete Loan Record?"
                                                                    data-question="Are you sure you want to delete the loan '<?= htmlspecialchars($item['title']) ?>'?"
                                                                    data-desc="This loan entry and its repayment tracking will be permanently deleted."
                                                                    title="Delete" aria-label="Delete Loan Record">
                                                                <i class="fa-solid fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-4 text-muted xpenz-table-full-cell">No loans or insurance records matching your filter.</td>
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



<?= render_mobile_nav('loans', false) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/date_validation.js?v=20261217"></script>
<script src="../assets/js/xpenz_ajax.js"></script>
<script>
function renderLoansRows(items) {
    const tbody = document.getElementById('loansTbody');
    if (!tbody) return;
    if (!Array.isArray(items) || items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted xpenz-table-full-cell">No loans or insurance records matching your filter.</td></tr>';
        return;
    }
    tbody.innerHTML = items.map(item => {
        const rem = Number(item.remaining || 0);
        const statusBadge = rem <= 0
            ? '<span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Paid</span>'
            : '';

        return `
            <tr>
                <td class="col-desc" data-label="Title">
                    <div class="fw-bold">${xpenzEscapeHtml(item.title)}</div>
                    <small class="text-subtle">${xpenzEscapeHtml(item.lender_provider || 'N/A')}</small>
                </td>
                <td data-label="Type"><span class="badge bg-warning text-dark">${xpenzEscapeHtml((item.type || '').toUpperCase())}</span></td>
                <td class="col-amount" data-label="Remaining / Total">
                    <div class="fw-bold">₹${xpenzFormatMoney(rem)}</div>
                    <small class="text-subtle">of ₹${xpenzFormatMoney(item.total_amount)}</small>
                </td>
                <td data-label="Due Day">Every ${xpenzEscapeHtml(item.due_day)}th</td>
                <td class="text-danger fw-bold col-amount" data-label="Installment">₹${xpenzFormatMoney(item.monthly_installment)}</td>
                <td class="text-center col-actions" data-label="Action">
                    <div class="d-inline-flex align-items-center justify-content-center gap-1">
                        ${statusBadge}
                        <button type="button" class="btn btn-sm btn-outline-danger delete-loan-btn btn-delete-confirm"
                                data-ajax-delete="true"
                                data-id="${xpenzEscapeHtml(item.id)}"
                                data-title="Confirm Delete Loan Record?"
                                data-question="Are you sure you want to delete the loan '${xpenzEscapeHtml(item.title)}'?"
                                data-desc="This loan entry and its repayment tracking will be permanently deleted."
                                title="Delete" aria-label="Delete Loan Record">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>`;
    }).join('');
}

async function loadLoansAjax() {
    const filterVal = document.getElementById('loanFilterSelect')?.value || '';
    const resetBtn = document.getElementById('resetLoanFilterBtn');
    if (resetBtn) resetBtn.classList.toggle('d-none', !filterVal);

    const qs = new URLSearchParams();
    if (filterVal) qs.set('filter_type', filterVal);
    window.history.replaceState({}, '', qs.toString() ? ('loans.php?' + qs.toString()) : 'loans.php');

    qs.set('ajax', 'list');
    try {
        const res = await xpenzAjax('loans.php?' + qs.toString(), { method: 'GET' });
        if (res.status === 'success') {
            renderLoansRows(res.items);
        }
    } catch (err) {
        xpenzToast('Failed to filter records.', 'error');
    }
}

document.getElementById('loanFilterSelect')?.addEventListener('change', loadLoansAjax);
document.getElementById('resetLoanFilterBtn')?.addEventListener('click', function () {
    const sel = document.getElementById('loanFilterSelect');
    if (sel) sel.value = '';
    loadLoansAjax();
});

document.getElementById('addLoanForm')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const form = this;
    const btn = form.querySelector('button[type="submit"]');
    const fd = new FormData(form);
    fd.append('filter_type', document.getElementById('loanFilterSelect')?.value || '');
    xpenzSetBtnLoading(btn, true, 'Adding...');
    try {
        const res = await xpenzAjax('loans.php', { method: 'POST', body: fd });
        if (res.status === 'success') {
            form.reset();
            renderLoansRows(res.items);
            xpenzToast(res.message || 'Record added!', 'success');
        } else {
            xpenzToast(res.message || 'Failed to add record.', 'error');
        }
    } catch (err) {
        xpenzToast('Network error while adding record.', 'error');
    } finally {
        xpenzSetBtnLoading(btn, false);
    }
});

document.getElementById('loansTbody')?.addEventListener('click', async function (e) {
    const delBtn = e.target.closest('.delete-loan-btn');
    if (delBtn) {
        xpenzConfirmDeleteEl(delBtn, async function () {
            const fd = new FormData();
            fd.append('csrf_token', window.XPENZ_CSRF_TOKEN || '');
            fd.append('delete_id', delBtn.getAttribute('data-id'));
            fd.append('filter_type', document.getElementById('loanFilterSelect')?.value || '');
            xpenzSetBtnLoading(delBtn, true, '');
            try {
                const res = await xpenzAjax('loans.php', { method: 'POST', body: fd });
                if (res.status === 'success') {
                    renderLoansRows(res.items);
                    xpenzToast(res.message || 'Record deleted!', 'success');
                } else {
                    xpenzToast(res.message || 'Failed to delete record.', 'error');
                    xpenzSetBtnLoading(delBtn, false);
                }
            } catch (err) {
                xpenzToast('Network error while deleting record.', 'error');
                xpenzSetBtnLoading(delBtn, false);
            }
        });
    }
});
</script>
</body>
</html>