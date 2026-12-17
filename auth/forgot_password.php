<?php require_once __DIR__ . '/../php/auth/forgot_password_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - XPenz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center vh-100">

<div class="container" style="max-width: 420px;">
    <div class="card card-custom p-4 shadow-lg">
        <div class="text-center mb-3">
            <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 50px;" class="mb-2">
            <h4 class="fw-bold m-0">Reset Password</h4>
            <p class="text-subtle small">Recover your XPenz account access</p>
        </div>

        <div id="forgotAlert" class="alert py-2 small <?= !empty($error) ? 'alert-danger' : (!empty($success) ? 'alert-success' : 'd-none') ?>">
            <?= !empty($error) ? htmlspecialchars($error) : (!empty($success) ? htmlspecialchars($success) : '') ?>
        </div>

        <!-- Form 1: Request OTP -->
        <div id="forgotStep1" class="<?= isset($_SESSION['reset_otp']) ? 'd-none' : '' ?>">
            <form id="forgotSendOtpForm" method="POST" class="needs-validation" novalidate>
                <?= csrf_token_field() ?>
                <input type="hidden" name="action" value="send_otp">
                <div class="mb-3">
                    <label class="form-label text-subtle small">Registered Email or Mobile</label>
                    <input type="text" name="email_or_phone" class="form-control" required placeholder="Email or 10-digit Mobile">
                    <div class="invalid-feedback">Please enter a valid email or 10-digit mobile number.</div>
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-bold mb-3"><i class="fa-solid fa-paper-plane me-1"></i> Send Reset OTP</button>
            </form>
        </div>

        <!-- Form 2: Enter OTP & New Password -->
        <div id="forgotStep2" class="<?= isset($_SESSION['reset_otp']) ? '' : 'd-none' ?>">
            <form id="forgotResetForm" method="POST" class="needs-validation" novalidate>
                <?= csrf_token_field() ?>
                <input type="hidden" name="action" value="reset_password">
                <div class="mb-3">
                    <label class="form-label text-subtle small">Enter 6-Digit Reset OTP</label>
                    <input type="text" name="otp" id="resetOtpInput" class="form-control text-center fw-bold" placeholder="123456" maxlength="6" pattern="[0-9]{6}" required>
                    <div class="invalid-feedback">Please enter the 6-digit numeric OTP.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label text-subtle small">New Password</label>
                    <input type="password" name="new_password" class="form-control" placeholder="••••••••" minlength="8" data-strong-password="true" required>
                    <div class="invalid-feedback">Password must be at least 8 characters and include 1 uppercase letter, 1 lowercase letter, 1 digit, and 1 special character.</div>
                    <div class="form-text text-subtle" style="font-size: 0.72rem;">Min 8 chars: 1 uppercase, 1 lowercase, 1 digit &amp; 1 special character.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label text-subtle small">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" minlength="8" required>
                    <div class="invalid-feedback">Please confirm your new password.</div>
                </div>
                <button type="submit" class="btn btn-success w-100 fw-bold mb-3"><i class="fa-solid fa-key me-1"></i> Update Password</button>
            </form>
            <div class="text-center mb-2">
                <button type="button" id="forgotBackStep1Btn" class="btn btn-link text-subtle text-decoration-none small p-0">Use another Email/Mobile</button>
            </div>
        </div>

        <div class="text-center mt-2">
            <a href="login.php" class="text-primary text-decoration-none small"><i class="fa-solid fa-arrow-left me-1"></i> Back to Login</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/xpenz_ajax.js"></script>
<script src="../assets/js/validation.js?v=20261217p"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const alertEl = document.getElementById('forgotAlert');
    const step1 = document.getElementById('forgotStep1');
    const step2 = document.getElementById('forgotStep2');

    function showForgotAlert(msg, type) {
        alertEl.className = 'alert py-2 small alert-' + (type === 'success' ? 'success' : 'danger');
        alertEl.textContent = msg;
    }

    document.getElementById('forgotSendOtpForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = this.querySelector('button[type="submit"]');
        xpenzSetBtnLoading(btn, true, 'Sending OTP...');
        try {
            const data = await xpenzAjax('forgot_password.php', {
                method: 'POST',
                body: new FormData(this)
            });
            if (data.status === 'success') {
                showForgotAlert(data.message, 'success');
                xpenzToast(data.message, 'success');
                step1.classList.add('d-none');
                step2.classList.remove('d-none');
                document.getElementById('resetOtpInput')?.focus();
            } else {
                showForgotAlert(data.message || 'Failed to send OTP.', 'danger');
                xpenzToast(data.message || 'Failed to send OTP.', 'error');
            }
        } catch (err) {
            showForgotAlert('Network error. Please try again.', 'danger');
            xpenzToast('Network error. Please try again.', 'error');
        } finally {
            xpenzSetBtnLoading(btn, false);
        }
    });

    document.getElementById('forgotResetForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const newPwd = this.querySelector('input[name="new_password"]')?.value || '';
        const confPwd = this.querySelector('input[name="confirm_password"]')?.value || '';
        if (typeof window.xpenzValidatePasswordStrength === 'function') {
            const pwdErr = window.xpenzValidatePasswordStrength(newPwd);
            if (pwdErr) {
                showForgotAlert(pwdErr, 'danger');
                xpenzToast(pwdErr, 'error');
                return;
            }
        }
        if (newPwd !== confPwd) {
            showForgotAlert('Passwords do not match.', 'danger');
            xpenzToast('Passwords do not match.', 'error');
            return;
        }
        const btn = this.querySelector('button[type="submit"]');
        xpenzSetBtnLoading(btn, true, 'Updating...');
        try {
            const data = await xpenzAjax('forgot_password.php', {
                method: 'POST',
                body: new FormData(this)
            });
            if (data.status === 'success') {
                showForgotAlert(data.message, 'success');
                xpenzToast(data.message, 'success');
                setTimeout(() => { window.location.href = data.redirect || 'login.php'; }, 600);
            } else {
                showForgotAlert(data.message || 'Failed to reset password.', 'danger');
                xpenzToast(data.message || 'Failed to reset password.', 'error');
            }
        } catch (err) {
            showForgotAlert('Network error. Please try again.', 'danger');
            xpenzToast('Network error. Please try again.', 'error');
        } finally {
            xpenzSetBtnLoading(btn, false);
        }
    });

    document.getElementById('forgotBackStep1Btn')?.addEventListener('click', function () {
        step2.classList.add('d-none');
        step1.classList.remove('d-none');
    });
});
</script>
</body>
</html>
