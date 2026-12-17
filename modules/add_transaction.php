<?php require_once __DIR__ . '/../php/modules/add_transaction_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add <?= ucfirst($type) ?> - XPenz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=20261218">
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card card-custom p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="text-white m-0">
                        <i class="fa-solid <?= $type === 'income' ? 'fa-circle-plus text-success' : 'fa-circle-minus text-danger' ?> me-2"></i>
                        Add <?= ucfirst($type) ?>
                    </h3>
                    <a href="../home.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
                </div>

                <div id="addTransAlert" class="alert py-2 <?= $error ? 'alert-danger' : 'd-none' ?>"><?= htmlspecialchars($error) ?></div>

                <form id="addTransactionForm" method="POST" action="add_transaction.php?type=<?= htmlspecialchars($type) ?>" class="needs-validation" novalidate>
    <?= csrf_token_field() ?>
                    <div class="mb-3">
                        <label class="form-label text-subtle">Title / Description *</label>
                        <input type="text" name="description" class="form-control" placeholder="e.g. Tea & Snacks, Dinner with Friends" required>
                        <div class="invalid-feedback">Please enter a valid description without special characters.</div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-subtle">Category *</label>
                            <select name="category" class="form-select" required>
                                <option value="">Select Category</option>
                                <?php if ($type === 'income'): ?>
                                    <option value="Salary">Salary</option>
                                    <option value="Freelance">Freelance</option>
                                    <option value="Pocket Money">Pocket Money</option>
                                    <option value="Investments">Investments</option>
                                    <option value="Other">Other Income</option>
                                <?php else: ?>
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
                                <?php endif; ?>
                            </select>
                            <div class="invalid-feedback">Please select a category.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-subtle">Payment Method *</label>
                            <select name="payment_method" class="form-select" required>
                                <option value="cash">💵 Cash Wallet</option>
                                <option value="online" selected>📱 UPI / Online Payment</option>
                                <option value="bank_transfer">🏦 Bank Transfer</option>
                                <option value="credit_card">💳 Credit Card</option>
                            </select>
                            <div class="invalid-feedback">Please select a payment method.</div>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-subtle">Amount (INR) *</label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="0.00" required>
                            <div class="invalid-feedback">Please enter an amount greater than 0.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-subtle">Transaction Date *</label>
                            <input type="date" name="custom_date" class="form-control" value="<?= date('Y-m-d') ?>" min="1900-01-01" max="9999-12-31" required>
                            <div class="invalid-feedback">Please enter a valid 4-digit year date.</div>
                            <small class="text-subtle opacity-75">Forgot yesterday? Change date above!</small>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-subtle">Notes / Remarks (Optional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Paid via PhonePe, Cash given to auto driver">
                        <div class="invalid-feedback">Special characters are not allowed in notes.</div>
                    </div>

                    <button type="submit" class="btn <?= $type === 'income' ? 'btn-success' : 'btn-danger' ?> w-100 py-2">
                        <i class="fa-solid fa-check me-1"></i> Save <?= ucfirst($type) ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/date_validation.js?v=20261217"></script>
<script src="../assets/js/validation.js?v=20261217"></script>
<script src="../assets/js/xpenz_ajax.js"></script>
<script>
document.getElementById('addTransactionForm')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const form = this;
    const btn = form.querySelector('button[type="submit"]');
    const alertEl = document.getElementById('addTransAlert');
    xpenzSetBtnLoading(btn, true, 'Saving...');

    try {
        const data = await xpenzAjax(form.getAttribute('action'), {
            method: 'POST',
            body: new FormData(form)
        });
        if (data.status === 'success') {
            alertEl.className = 'alert alert-success py-2';
            alertEl.textContent = data.message || 'Transaction recorded successfully!';
            xpenzToast(data.message || 'Transaction recorded successfully!', 'success');
            const dateInput = form.querySelector('input[type="date"]');
            const defDate = dateInput ? dateInput.defaultValue : '';
            form.reset();
            if (dateInput && defDate) dateInput.value = defDate;
        } else {
            alertEl.className = 'alert alert-danger py-2';
            alertEl.textContent = data.message || 'Error saving transaction.';
            xpenzToast(data.message || 'Error saving transaction.', 'error');
        }
    } catch (err) {
        alertEl.className = 'alert alert-danger py-2';
        alertEl.textContent = 'Network error while saving transaction.';
        xpenzToast('Network error while saving transaction.', 'error');
    } finally {
        xpenzSetBtnLoading(btn, false);
    }
});
</script>
</body>
</html>