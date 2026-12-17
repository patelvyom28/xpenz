<?php require_once __DIR__ . '/../php/auth/login_logic.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XPenz — Login</title>
    
    <!-- PWA Manifest & App Icons -->
    <link rel="manifest" href="../manifest.json">
    <meta name="theme-color" content="#0d1117">
    <link rel="icon" type="image/png" href="../assets/images/logo.png">

    <!-- CSS Links -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=20261218">
    <script src="../assets/js/theme.js"></script>
    <style>
        .was-validated .form-control:valid,
        .form-control.is-valid {
            background-image: none !important;
            padding-right: 14px !important;
            border-color: var(--border-color) !important;
            box-shadow: none !important;
        }
        .was-validated .form-control:valid:focus,
        .form-control.is-valid:focus {
            border-color: #38bdf8 !important;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2) !important;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center vh-100">

<div class="container" style="max-width: 420px;">
    <div class="card card-custom p-4 shadow-lg">
        <div class="text-center mb-3">
            <img src="../assets/images/logo.png" alt="XPenz Logo" style="height: 50px;" class="mb-2">
            <h4 class="fw-bold m-0">Welcome Back</h4>
            <p class="text-subtle small">Login to your XPenz account</p>
        </div>

        <div id="loginAlert" class="alert py-2 small <?= (!empty($error) ? 'alert-danger' : (!empty($success) ? 'alert-success' : 'd-none')) ?>" role="alert">
            <?= !empty($error) ? htmlspecialchars($error) : (!empty($success) ? htmlspecialchars($success) : '') ?>
        </div>

        <!-- Login Tabs (Password vs OTP) -->
        <ul class="nav nav-pills nav-fill mb-3" id="loginTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= !$is_otp_active ? 'active' : '' ?> btn-sm" id="password-tab" data-bs-toggle="pill" data-bs-target="#password-login" type="button"><i class="fa-solid fa-lock me-1"></i> Password</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $is_otp_active ? 'active' : '' ?> btn-sm" id="otp-tab" data-bs-toggle="pill" data-bs-target="#otp-login" type="button"><i class="fa-solid fa-key me-1"></i> OTP Login</button>
            </li>
        </ul>

        <div class="tab-content" id="loginTabsContent">
            <!-- Password Login Tab -->
            <div class="tab-pane fade <?= !$is_otp_active ? 'show active' : '' ?>" id="password-login" role="tabpanel">
                <form id="passwordLoginForm" method="POST" action="login.php" class="needs-validation" novalidate>
                    <?= csrf_token_field() ?>
                    <input type="hidden" name="login_type" value="password">
                    <div class="mb-3">
                        <label class="form-label text-subtle small">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label text-subtle small">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                        <div class="invalid-feedback">Please enter your password.</div>
                    </div>
                    <div class="text-end mb-3">
                        <a href="forgot_password.php" class="text-primary text-decoration-none small"><i class="fa-solid fa-circle-question me-1"></i>Forgot Password?</a>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold mb-3">Login</button>
                </form>
            </div>

            <!-- OTP Login Tab -->
            <div class="tab-pane fade <?= $is_otp_active ? 'show active' : '' ?>" id="otp-login" role="tabpanel">
                <!-- STEP 1: Send OTP -->
                <div id="otpStep1" class="<?= isset($_SESSION['otp_code']) ? 'd-none' : '' ?>">
                    <form id="sendOtpForm" method="POST" action="login.php" class="needs-validation" novalidate>
                        <?= csrf_token_field() ?>
                        <input type="hidden" name="login_type" value="send_otp">
                        <div class="mb-3">
                            <label class="form-label text-subtle small">Email or Mobile Number</label>
                            <input type="text" name="email_or_phone" class="form-control" placeholder="Enter Email or 10-digit Phone" required>
                            <div class="invalid-feedback">Please enter a valid email or 10-digit mobile number.</div>
                        </div>
                        <button type="submit" class="btn btn-success w-100 fw-bold mb-3"><i class="fa-solid fa-paper-plane me-1"></i> Send OTP Code</button>
                    </form>
                </div>

                <!-- STEP 2: Verify OTP -->
                <div id="otpStep2" class="<?= isset($_SESSION['otp_code']) ? '' : 'd-none' ?>">
                    <form id="verifyOtpForm" method="POST" action="login.php" class="needs-validation" novalidate>
                        <?= csrf_token_field() ?>
                        <input type="hidden" name="login_type" value="verify_otp">
                        <div class="mb-3">
                            <label class="form-label text-subtle small">Enter 6-Digit OTP</label>
                            <input type="text" name="otp" id="otpCodeInput" class="form-control text-center letter-spacing-2 fw-bold" placeholder="123456" maxlength="6" pattern="[0-9]{6}" required>
                            <div class="invalid-feedback">Please enter the 6-digit numeric OTP.</div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold mb-3">Verify & Login</button>
                    </form>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <button type="button" id="changeOtpTargetBtn" class="btn btn-link text-subtle text-decoration-none small p-0">Change Email/Mobile</button>
                        <form id="resendOtpForm" method="POST" action="login.php" class="d-inline needs-validation" novalidate>
                            <?= csrf_token_field() ?>
                            <input type="hidden" name="login_type" value="resend_otp">
                            <button type="submit" class="btn btn-link text-primary text-decoration-none small p-0">Resend OTP</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-2">
            <small class="text-subtle">Don't have an account? <a href="register.php" class="text-primary text-decoration-none fw-semibold">Register</a></small>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/xpenz_ajax.js"></script>
<script src="../assets/js/validation.js?v=20261217"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const alertEl = document.getElementById('loginAlert');
    const otpStep1 = document.getElementById('otpStep1');
    const otpStep2 = document.getElementById('otpStep2');

    function showLoginAlert(message, type) {
        if (!alertEl) return;
        alertEl.className = 'alert py-2 small alert-' + (type === 'success' ? 'success' : 'danger');
        alertEl.textContent = message;
    }

    async function handleAuthForm(form, loadingText, onSuccess) {
        const submitBtn = form.querySelector('button[type="submit"]');
        xpenzSetBtnLoading(submitBtn, true, loadingText);
        try {
            const data = await xpenzAjax('login.php', {
                method: 'POST',
                body: new FormData(form)
            });
            if (data.status === 'success') {
                showLoginAlert(data.message || 'Success!', 'success');
                xpenzToast(data.message || 'Success!', 'success');
                if (typeof onSuccess === 'function') onSuccess(data);
            } else {
                form.classList.remove('was-validated');
                showLoginAlert(data.message || 'Action failed.', 'danger');
                xpenzToast(data.message || 'Action failed.', 'error');
                if (data.step === 'send_otp') {
                    otpStep2.classList.add('d-none');
                    otpStep1.classList.remove('d-none');
                }
            }
        } catch (err) {
            showLoginAlert('Network error. Please try again.', 'danger');
            xpenzToast('Network error. Please try again.', 'error');
        } finally {
            xpenzSetBtnLoading(submitBtn, false);
        }
    }

    document.getElementById('passwordLoginForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        handleAuthForm(this, 'Logging in...', function (data) {
            try { sessionStorage.removeItem('xpenz_splash_shown'); } catch (err) {}
            if (data.redirect) {
                setTimeout(() => { window.location.href = data.redirect; }, 300);
            }
        });
    });

    document.getElementById('sendOtpForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        handleAuthForm(this, 'Sending OTP...', function () {
            otpStep1.classList.add('d-none');
            otpStep2.classList.remove('d-none');
            document.getElementById('otpCodeInput')?.focus();
        });
    });

    document.getElementById('verifyOtpForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        handleAuthForm(this, 'Verifying...', function (data) {
            try { sessionStorage.removeItem('xpenz_splash_shown'); } catch (err) {}
            if (data.redirect) {
                setTimeout(() => { window.location.href = data.redirect; }, 300);
            }
        });
    });

    document.getElementById('resendOtpForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        handleAuthForm(this, 'Resending...');
    });

    document.getElementById('changeOtpTargetBtn')?.addEventListener('click', function () {
        otpStep2.classList.add('d-none');
        otpStep1.classList.remove('d-none');
    });
});
</script>
</body>
</html>
