<?php require_once __DIR__ . '/../php/modules/import_csv_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Import CSV - XPenz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fa-solid fa-file-csv me-2 text-primary"></i>Bulk Transaction Import</h2>
        <a href="transactions.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Back to Transactions</a>
    </div>

    <div id="importCsvAlert" class="alert alert-<?= $msg_type ?: 'info' ?> alert-dismissible fade show <?= $msg ? '' : 'd-none' ?>">
        <?= htmlspecialchars($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card card-custom p-4">
                <h5 class="text-white mb-3"><i class="fa-solid fa-upload text-success me-2"></i>Upload CSV File</h5>
                <form id="importCsvForm" method="POST" action="import_csv.php" enctype="multipart/form-data" class="needs-validation" novalidate>
    <?= csrf_token_field() ?>
                    <div class="mb-3">
                        <label class="form-label text-subtle">Select CSV File</label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                        <div class="invalid-feedback">Please select a valid CSV file to import.</div>
                    </div>
                    
                    <div class="alert alert-info py-2 fs-6">
                        <small><strong>Note:</strong> CSV File column structure must be:</small><br>
                        <code>Description, Category, Type (income/expense), Amount</code>
                    </div>

                    <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-cloud-arrow-up me-1"></i> Start Import</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/xpenz_ajax.js"></script>
<script src="../assets/js/validation.js?v=20261217"></script>
<script>
document.getElementById('importCsvForm')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const form = this;
    const btn = form.querySelector('button[type="submit"]');
    const alertEl = document.getElementById('importCsvAlert');
    xpenzSetBtnLoading(btn, true, 'Importing...');

    try {
        const data = await xpenzAjax('import_csv.php', {
            method: 'POST',
            body: new FormData(form)
        });
        if (data.status === 'success') {
            alertEl.className = 'alert alert-success fade show';
            alertEl.textContent = data.message;
            xpenzToast(data.message, 'success');
            form.reset();
        } else {
            alertEl.className = 'alert alert-danger fade show';
            alertEl.textContent = data.message || 'Import failed.';
            xpenzToast(data.message || 'Import failed.', 'error');
        }
    } catch (err) {
        alertEl.className = 'alert alert-danger fade show';
        alertEl.textContent = 'Network error during CSV import.';
        xpenzToast('Network error during CSV import.', 'error');
    } finally {
        xpenzSetBtnLoading(btn, false);
    }
});
</script>
</body>
</html>