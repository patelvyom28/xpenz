<?php require_once __DIR__ . '/../php/auth/register_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XPenz — Create Account</title>
    
    <link rel="manifest" href="../manifest.json">
    <meta name="theme-color" content="#0b0f19">
    <link rel="icon" type="image/png" href="../assets/images/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <!-- Dynamic Theme Switcher Script -->
    <script src="../assets/js/theme.js"></script>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-4">

<div class="container" style="max-width: 440px;">
    <div class="card p-4 shadow-lg">
        <div class="text-center mb-3">
            <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 48px;" class="mb-2">
            <h4 class="fw-bold m-0 text-white">Create Account</h4>
            <p class="text-subtle small">Join XPenz Smart Financial Tracker</p>
        </div>

        <div id="registerAlert" class="alert py-2 small <?= !empty($error) ? 'alert-danger' : 'd-none' ?>" role="alert">
            <?php if (!empty($error)): ?><i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($error) ?><?php endif; ?>
        </div>

        <form id="registerForm" method="POST" action="register.php" class="needs-validation" novalidate>
            <?= csrf_token_field() ?>
            <div class="mb-3">
                <label class="form-label text-subtle small">Full Name *</label>
                <input type="text" name="name" id="name" class="form-control" placeholder="Your Name" value="<?= htmlspecialchars($prev_name) ?>" required>
                <div class="invalid-feedback">Please enter your full name without special characters.</div>
            </div>
            <div class="mb-3">
                <label class="form-label text-subtle small">Email Address *</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="name@example.com" value="<?= htmlspecialchars($prev_email) ?>" required>
                <div class="invalid-feedback">Please enter a valid email address.</div>
            </div>
            <div class="mb-3">
                <label class="form-label text-subtle small">Mobile Number *</label>
                <input type="tel" name="phone" id="phone" class="form-control" placeholder="10-digit number" maxlength="10" pattern="[0-9]{10}" title="Ten digit mobile number" value="<?= htmlspecialchars($prev_phone) ?>" required>
                <div class="invalid-feedback">Please enter a valid 10-digit mobile number.</div>
            </div>
            <div class="mb-3">
                <label class="form-label text-subtle small">Password *</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" minlength="8" data-strong-password="true" required>
                <div class="invalid-feedback">Password must be at least 8 characters and include 1 uppercase letter, 1 lowercase letter, 1 digit, and 1 special character.</div>
                <div class="form-text text-subtle" style="font-size: 0.72rem;">Min 8 chars: 1 uppercase, 1 lowercase, 1 digit &amp; 1 special character.</div>
            </div>
            <div class="mb-3">
                <label class="form-label text-subtle small">Confirm Password *</label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="••••••••" minlength="8" required>
                <div class="invalid-feedback">Please confirm your password.</div>
                <div id="passError" class="text-danger small mt-1 d-none"><i class="fa-solid fa-circle-exclamation me-1"></i> Passwords do not match!</div>
            </div>

            <button type="submit" class="btn btn-primary w-100 fw-bold mb-3">Register Account</button>
        </form>

        <div class="text-center">
            <small class="text-subtle">Already have an account? <a href="login.php" class="text-cyan text-decoration-none fw-semibold">Login</a></small>
        </div>
    </div>
</div>

<script src="../assets/js/xpenz_ajax.js"></script>
<script>
function validateRegisterForm() {
    const pass = document.getElementById('password').value;
    const confirmPass = document.getElementById('confirm_password').value;
    const phone = document.getElementById('phone').value;
    const errDiv = document.getElementById('passError');

    if (!/^[0-9]{10}$/.test(phone)) {
        xpenzToast("Please enter a valid 10-digit mobile number.", "error");
        return false;
    }

    if (typeof window.xpenzValidatePasswordStrength === 'function') {
        const pwdErr = window.xpenzValidatePasswordStrength(pass);
        if (pwdErr) {
            xpenzToast(pwdErr, "error");
            document.getElementById('password')?.focus();
            return false;
        }
    }

    if (pass !== confirmPass) {
        errDiv.classList.remove('d-none');
        return false;
    }
    
    errDiv.classList.add('d-none');
    return true;
}

document.getElementById('registerForm')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    if (!validateRegisterForm()) return;

    const form = this;
    const submitBtn = form.querySelector('button[type="submit"]');
    const alertEl = document.getElementById('registerAlert');
    xpenzSetBtnLoading(submitBtn, true, 'Creating Account...');

    try {
        const data = await xpenzAjax('register.php', {
            method: 'POST',
            body: new FormData(form)
        });
        if (data.status === 'success') {
            alertEl.className = 'alert alert-success py-2 small';
            alertEl.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> ' + xpenzEscapeHtml(data.message);
            xpenzToast(data.message, 'success');
            setTimeout(() => { window.location.href = data.redirect || 'login.php'; }, 500);
        } else {
            alertEl.className = 'alert alert-danger py-2 small';
            alertEl.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i> ' + xpenzEscapeHtml(data.message || 'Registration failed.');
            xpenzToast(data.message || 'Registration failed.', 'error');
        }
    } catch (err) {
        alertEl.className = 'alert alert-danger py-2 small';
        alertEl.textContent = 'Network error. Please try again.';
        xpenzToast('Network error. Please try again.', 'error');
    } finally {
        xpenzSetBtnLoading(submitBtn, false);
    }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/validation.js?v=20261217p"></script>
</body>
</html>