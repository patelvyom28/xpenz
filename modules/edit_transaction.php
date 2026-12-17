<?php require_once __DIR__ . '/../php/modules/edit_transaction_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Transaction - XPenz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=20261218">
</head>
<body>

<div class="container py-5" style="max-width: 600px;">
    <div class="card card-custom p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="m-0"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit Transaction</h3>
            <a href="transactions.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
        </div>

        <div id="editTransAlert" class="alert py-2 <?= !empty($error) ? 'alert-danger' : 'd-none' ?>"><?= htmlspecialchars($error) ?></div>

        <form id="editTransactionForm" method="POST" action="edit_transaction.php?id=<?= htmlspecialchars($id) ?>" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
            <div class="mb-3">
                <label class="form-label">Type</label>
                <select name="type" class="form-select" required>
                    <option value="income" <?= $transaction['type'] === 'income' ? 'selected' : '' ?>>Income</option>
                    <option value="expense" <?= $transaction['type'] === 'expense' ? 'selected' : '' ?>>Expense</option>
                </select>
                <div class="invalid-feedback">Please select a transaction type.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Title / Description</label>
                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($transaction['description']) ?>" required>
                <div class="invalid-feedback">Please enter a valid description without special characters.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Amount (₹)</label>
                <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="<?= htmlspecialchars($transaction['amount']) ?>" required>
                <div class="invalid-feedback">Please enter an amount greater than 0.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Category</label>
                <select name="category" class="form-select" required>
                    <?php if (!in_array($curr_cat, $standard_cats)): ?>
                        <option value="<?= htmlspecialchars($curr_cat) ?>" selected><?= htmlspecialchars($curr_cat) ?> (Current)</option>
                    <?php endif; ?>
                    <?php foreach ($standard_cats as $sc): ?>
                        <option value="<?= htmlspecialchars($sc) ?>" <?= strcasecmp(trim($curr_cat), trim($sc)) === 0 ? 'selected' : '' ?>><?= htmlspecialchars($sc) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Please select a category.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Payment Method</label>
                <select name="payment_method" class="form-select" required>
                    <option value="cash" <?= $transaction['payment_method'] === 'cash' ? 'selected' : '' ?>>Cash</option>
                    <option value="online" <?= $transaction['payment_method'] === 'online' ? 'selected' : '' ?>>Online / Bank</option>
                </select>
                <div class="invalid-feedback">Please select a payment method.</div>
            </div>

            <div class="mb-4">
                <label class="form-label">Transaction Date</label>
                <input type="date" name="transaction_date" id="created_at" class="form-control" value="<?= htmlspecialchars($formatted_trans_date) ?>" min="1900-01-01" max="9999-12-31" required>
                <div class="invalid-feedback">Please enter a valid 4-digit year date.</div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2">
                <i class="fa-solid fa-rotate me-1"></i> Update Transaction
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/date_validation.js?v=20261217"></script>
<script src="../assets/js/validation.js?v=20261217"></script>
<script src="../assets/js/xpenz_ajax.js"></script>
<script>
document.getElementById('editTransactionForm')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const form = this;
    const btn = form.querySelector('button[type="submit"]');
    const alertEl = document.getElementById('editTransAlert');
    xpenzSetBtnLoading(btn, true, 'Updating...');

    try {
        const data = await xpenzAjax(form.getAttribute('action'), {
            method: 'POST',
            body: new FormData(form)
        });
        if (data.status === 'success') {
            alertEl.className = 'alert alert-success py-2';
            alertEl.textContent = data.message || 'Transaction updated successfully!';
            xpenzToast(data.message || 'Transaction updated successfully!', 'success');
        } else {
            alertEl.className = 'alert alert-danger py-2';
            alertEl.textContent = data.message || 'Failed to update transaction.';
            xpenzToast(data.message || 'Failed to update transaction.', 'error');
        }
    } catch (err) {
        alertEl.className = 'alert alert-danger py-2';
        alertEl.textContent = 'Network error while updating transaction.';
        xpenzToast('Network error while updating transaction.', 'error');
    } finally {
        xpenzSetBtnLoading(btn, false);
    }
});
</script>
</body>
</html>