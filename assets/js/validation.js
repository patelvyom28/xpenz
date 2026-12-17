/**
 * XPenz Global Bootstrap 5 Validation, Special-Character Blocking,
 * Strict 4-Digit Year Date Guard, and Reusable Dark Confirm Modal
 */
(function () {
    'use strict';

    const DISALLOWED_CHARS_RE = /[<>\{\}\[\];\$=\\\/]/;
    const DATE_4DIGIT_RE = /^(19|20|21|22|23|24|25|26|27|28|29|30|31|32|33|34|35|36|37|38|39|40|41|42|43|44|45|46|47|48|49|50|51|52|53|54|55|56|57|58|59|60|61|62|63|64|65|66|67|68|69|70|71|72|73|74|75|76|77|78|79|80|81|82|83|84|85|86|87|88|89|90|91|92|93|94|95|96|97|98|99)\d{2}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/;
    const SIMPLE_4DIGIT_RE = /^\d{4}-\d{2}-\d{2}$/;

    const BAD_CHAR_MSG = 'Special characters < > { } [ ] ; $ = \\ / are not allowed.';
    const BAD_DATE_MSG = 'Invalid Year! Please enter a valid date with a 4-digit year (e.g., 2026).';

    function getPasswordStrengthError(val) {
        if (!val) return '';
        const missing = [];
        if (val.length < 8) missing.push('at least 8 characters');
        if (!/[A-Z]/.test(val)) missing.push('1 uppercase letter');
        if (!/[a-z]/.test(val)) missing.push('1 lowercase letter');
        if (!/[0-9]/.test(val)) missing.push('1 digit');
        if (!/[^A-Za-z0-9\s]/.test(val)) missing.push('1 special character');
        return missing.length ? ('Password must include ' + missing.join(', ') + '.') : '';
    }

    window.xpenzValidatePasswordStrength = getPasswordStrengthError;

    function showNotice(msg) {
        if (typeof window.xpenzShowToast === 'function') {
            window.xpenzShowToast(msg, 'error');
        } else if (typeof window.alert === 'function') {
            window.alert(msg);
        }
    }

    function ensureFeedbackEl(field) {
        if (!field || !field.parentElement) return null;
        const container = field.parentElement;
        let fb = container.querySelector('.invalid-feedback');
        if (!fb && container.classList.contains('input-group') && container.parentElement) {
            fb = container.parentElement.querySelector(':scope > .invalid-feedback');
        }
        if (!fb) {
            fb = document.createElement('div');
            fb.className = 'invalid-feedback';
            fb.textContent = field.getAttribute('data-invalid-msg') || 'Please enter a valid value.';
            if (container.classList.contains('input-group') && !container.classList.contains('has-validation')) {
                container.classList.add('has-validation');
            }
            field.insertAdjacentElement('afterend', fb);
        }
        return fb;
    }

    function validateTextField(field) {
        if (!field || field.disabled || field.readOnly) return true;
        if (field.getAttribute('data-allow-special') === 'true') return true;

        const tag = field.tagName.toLowerCase();
        const type = (field.getAttribute('type') || 'text').toLowerCase();
        if (tag !== 'textarea' && !(tag === 'input' && (type === 'text' || type === 'search'))) {
            return true;
        }

        const val = field.value || '';
        if (DISALLOWED_CHARS_RE.test(val)) {
            field.setCustomValidity(BAD_CHAR_MSG);
            const fb = ensureFeedbackEl(field);
            if (fb) {
                if (!fb.dataset.defaultMsg) fb.dataset.defaultMsg = fb.textContent;
                fb.textContent = BAD_CHAR_MSG;
            }
            return false;
        }

        if (field.validationMessage === BAD_CHAR_MSG) {
            field.setCustomValidity('');
            const fb = ensureFeedbackEl(field);
            if (fb && fb.dataset.defaultMsg) {
                fb.textContent = fb.dataset.defaultMsg;
            }
        }
        return true;
    }

    function validateDateFieldStrict(field, clearInvalid) {
        if (!field || field.disabled) return true;
        const val = (field.value || '').trim();
        if (!val) {
            if (field.validationMessage === BAD_DATE_MSG) {
                field.setCustomValidity('');
            }
            return true;
        }

        const yearStr = val.split('-')[0] || '';
        const yearNum = parseInt(yearStr, 10);
        const isValid = SIMPLE_4DIGIT_RE.test(val) && DATE_4DIGIT_RE.test(val) && yearStr.length === 4 && yearNum >= 1900 && yearNum <= 9999;

        if (!isValid) {
            field.setCustomValidity(BAD_DATE_MSG);
            const fb = ensureFeedbackEl(field);
            if (fb) {
                if (!fb.dataset.defaultMsg) fb.dataset.defaultMsg = fb.textContent;
                fb.textContent = BAD_DATE_MSG;
            }
            if (clearInvalid) {
                showNotice(BAD_DATE_MSG);
                field.value = '';
                field.focus();
            }
            return false;
        }

        if (field.validationMessage === BAD_DATE_MSG) {
            field.setCustomValidity('');
            const fb = ensureFeedbackEl(field);
            if (fb && fb.dataset.defaultMsg) {
                fb.textContent = fb.dataset.defaultMsg;
            }
        }
        return true;
    }

    function validateStrongPasswordField(field) {
        if (!field || field.disabled || field.readOnly) return true;
        if (!field.matches('input[type="password"][data-strong-password="true"]')) return true;

        const val = field.value || '';
        const fb = ensureFeedbackEl(field);
        if (fb && !fb.dataset.defaultMsg) fb.dataset.defaultMsg = fb.textContent;

        if (!val) {
            if (field.dataset.strongPwdError === '1') {
                field.setCustomValidity('');
                delete field.dataset.strongPwdError;
                if (fb && fb.dataset.defaultMsg) fb.textContent = fb.dataset.defaultMsg;
            }
            return true;
        }

        const err = getPasswordStrengthError(val);
        if (err) {
            field.setCustomValidity(err);
            field.dataset.strongPwdError = '1';
            if (fb) fb.textContent = err;
            return false;
        }

        if (field.dataset.strongPwdError === '1') {
            field.setCustomValidity('');
            delete field.dataset.strongPwdError;
            if (fb && fb.dataset.defaultMsg) fb.textContent = fb.dataset.defaultMsg;
        }
        return true;
    }

    // Real-time text, password & date validation
    document.addEventListener('input', function (e) {
        const target = e.target;
        if (!target) return;
        if (target.matches('input[type="text"], input[type="search"], textarea')) {
            validateTextField(target);
        } else if (target.matches('input[type="password"][data-strong-password="true"]')) {
            validateStrongPasswordField(target);
        } else if (target.matches('input[type="date"]')) {
            const yearPart = (target.value || '').split('-')[0] || '';
            if (yearPart.length > 4) {
                validateDateFieldStrict(target, true);
            } else if (target.validationMessage === BAD_DATE_MSG) {
                const yr = parseInt(yearPart, 10);
                if (yearPart.length === 4 && yr >= 1900 && yr <= 9999) {
                    target.setCustomValidity('');
                }
            }
        }
    });

    document.addEventListener('change', function (e) {
        const target = e.target;
        if (!target) return;
        if (target.matches('input[type="date"]')) {
            const yearPart = (target.value || '').split('-')[0] || '';
            // Never interrupt Day -> Month -> Year entry while typing 1-4 digit years
            if (yearPart.length > 4) {
                validateDateFieldStrict(target, true);
            } else if (yearPart.length === 4 && parseInt(yearPart, 10) >= 1900 && parseInt(yearPart, 10) <= 9999) {
                validateDateFieldStrict(target, false);
            }
        } else if (target.matches('input[type="text"], input[type="search"], textarea')) {
            validateTextField(target);
        } else if (target.matches('input[type="password"][data-strong-password="true"]')) {
            validateStrongPasswordField(target);
        }
    });

    document.addEventListener('blur', function (e) {
        const target = e.target;
        if (target && target.matches && target.matches('input[type="date"]') && target.value) {
            const yearPart = (target.value || '').split('-')[0] || '';
            // Update validity state cleanly on blur without clearing value or triggering blocking toast mid-edit
            validateDateFieldStrict(target, yearPart.length > 4);
        }
    }, true);

    // Capture-phase Bootstrap 5 form validation so custom AJAX submit handlers don't run on invalid forms
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || !form.matches('form.needs-validation')) return;

        // Validate all text/textarea and date fields inside this form
        const textFields = form.querySelectorAll('input[type="text"], input[type="search"], textarea');
        for (let i = 0; i < textFields.length; i++) {
            validateTextField(textFields[i]);
        }

        const strongPwdFields = form.querySelectorAll('input[type="password"][data-strong-password="true"]');
        for (let i = 0; i < strongPwdFields.length; i++) {
            validateStrongPasswordField(strongPwdFields[i]);
        }

        const dateFields = form.querySelectorAll('input[type="date"]');
        for (let i = 0; i < dateFields.length; i++) {
            if (!validateDateFieldStrict(dateFields[i], true)) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                form.classList.add('was-validated');
                return;
            }
        }

        if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            form.classList.add('was-validated');

            const firstInvalid = form.querySelector(':invalid');
            if (firstInvalid) {
                firstInvalid.focus();
                if (firstInvalid.validationMessage === BAD_CHAR_MSG) {
                    showNotice(BAD_CHAR_MSG);
                }
            }
            return;
        }

        form.classList.add('was-validated');
    }, true);

    // Clear was-validated whenever a form is reset programmatically
    document.addEventListener('reset', function (e) {
        const form = e.target;
        if (form && form.classList) {
            setTimeout(function () {
                form.classList.remove('was-validated');
            }, 0);
        }
    });

    // Reusable confirm helper (falls back cleanly to native confirm() so both sync and async flows work)
    window.xpenzConfirmAction = function (message) {
        return window.confirm(message || 'Are you sure you want to proceed?');
    };

    // Global guard for any destructive link/button marked with [data-confirm]
    document.addEventListener('click', function (e) {
        const el = e.target ? e.target.closest('[data-confirm]') : null;
        if (!el) return;
        const msg = el.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
        if (!window.confirm(msg)) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
        }
    }, true);
})();
