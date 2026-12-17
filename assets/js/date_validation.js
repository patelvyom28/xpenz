/**
 * XPenz Strict 4-Digit Year Date Validation
 * Enforces strict 4-digit year entry (1900-9999) across all date pickers.
 * Rejects 5-digit or 6-digit years (e.g. 20265) immediately on input, change, blur, and submit.
 */
(function () {
    'use strict';

    if (window.__xpenzDateValidationLoaded) return;
    window.__xpenzDateValidationLoaded = true;

    const DATE_ERROR_MSG = "Invalid Year! Please enter a valid date with a 4-digit year (e.g., 2026).";
    let isAlertActive = false;

    // Enforce HTML5 min and max attributes dynamically
    function enforceDateAttributes(el) {
        if (!el || el.type !== 'date') return;
        if (!el.getAttribute('min')) el.setAttribute('min', '1900-01-01');
        if (!el.getAttribute('max')) el.setAttribute('max', '9999-12-31');
    }

    // Display high-visibility dark toast and browser alert, then refocus
    function notifyDateError(input, message) {
        if (isAlertActive) return;
        isAlertActive = true;

        // Clear the invalid date value
        if (input) {
            input.value = '';
            input.classList.add('is-invalid');
            setTimeout(() => {
                input.classList.remove('is-invalid');
            }, 3000);
        }

        // 1. Show sleek visual toast
        let toast = document.getElementById('xpenzDateToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'xpenzDateToast';
            toast.style.cssText = [
                'position: fixed',
                'top: 24px',
                'left: 50%',
                'transform: translateX(-50%)',
                'background: #1e1518',
                'color: #ff6b6b',
                'border: 1px solid #ef4444',
                'padding: 12px 24px',
                'border-radius: 10px',
                'font-size: 0.95rem',
                'font-weight: 600',
                'z-index: 999999',
                'box-shadow: 0 10px 30px rgba(0,0,0,0.6)',
                'display: flex',
                'align-items: center',
                'gap: 12px',
                'transition: opacity 0.3s ease, transform 0.3s ease',
                'pointer-events: auto'
            ].join(';');
            document.body.appendChild(toast);
        }

        toast.innerHTML = '<i class="fa-solid fa-triangle-exclamation" style="font-size: 1.2rem; color: #ef4444;"></i><span>' + message + '</span>';
        toast.style.opacity = '1';
        toast.style.transform = 'translateX(-50%) translateY(0)';

        clearTimeout(toast._hideTimer);
        toast._hideTimer = setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(-50%) translateY(-10px)';
        }, 4000);

        // 2. Browser alert for immediate user notice
        try {
            alert(message);
        } catch (e) {
            console.warn('Alert notification:', e);
        }

        // 3. Force refocus back on the cleared input
        setTimeout(() => {
            if (input && typeof input.focus === 'function') {
                input.focus();
            }
            isAlertActive = false;
        }, 150);
    }

    // Check if date input is strictly YYYY-MM-DD with 4-digit year (1900-9999)
    function validateDateInput(input, isSubmitting = false) {
        if (!input || input.type !== 'date') return true;
        enforceDateAttributes(input);

        const val = (input.value || '').trim();

        // If field is empty
        if (!val) {
            if (isSubmitting && input.hasAttribute('required')) {
                notifyDateError(input, DATE_ERROR_MSG);
                return false;
            }
            return true;
        }

        const parts = val.split('-');
        const yearStr = parts[0] || '';
        const yearNum = parseInt(yearStr, 10);

        // Strict 4-digit year regex check
        const strict4DigitRegex = /^\d{4}-\d{2}-\d{2}$/;
        const isFormatValid = strict4DigitRegex.test(val);
        const isYearValid = yearStr.length === 4 && !isNaN(yearNum) && yearNum >= 1900 && yearNum <= 9999;

        if (!isFormatValid || !isYearValid) {
            notifyDateError(input, DATE_ERROR_MSG);
            return false;
        }

        // Check HTML5 validity range
        if (input.validity && (input.validity.rangeOverflow || input.validity.rangeUnderflow || input.validity.badInput)) {
            notifyDateError(input, DATE_ERROR_MSG);
            return false;
        }

        return true;
    }

    // Initialize all existing date fields on page
    function initDateInputs() {
        document.querySelectorAll('input[type="date"]').forEach(enforceDateAttributes);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDateInputs);
    } else {
        initDateInputs();
    }

    // Real-time Event Delegation on document
    document.addEventListener('input', function (e) {
        if (e.target && e.target.type === 'date') {
            const val = e.target.value || '';
            const yearPart = val.split('-')[0] || '';
            // Only reject immediately while typing if year exceeds 4 digits (e.g. 20265)
            if (yearPart.length > 4) {
                notifyDateError(e.target, DATE_ERROR_MSG);
            } else {
                e.target.classList.remove('is-invalid');
            }
        }
    }, true);

    // Do not interrupt/clear on intermediate 1-3 digit years during change/segment navigation;
    // highlight softly if incomplete on blur, and strictly enforce + clear on submit.
    document.addEventListener('change', function (e) {
        if (e.target && e.target.type === 'date' && e.target.value) {
            const yearPart = (e.target.value || '').split('-')[0] || '';
            if (yearPart.length > 4) {
                notifyDateError(e.target, DATE_ERROR_MSG);
            }
        }
    }, true);

    document.addEventListener('blur', function (e) {
        if (e.target && e.target.type === 'date' && e.target.value) {
            const parts = (e.target.value || '').trim().split('-');
            const yearStr = parts[0] || '';
            const yearNum = parseInt(yearStr, 10);
            if (yearStr.length > 4) {
                notifyDateError(e.target, DATE_ERROR_MSG);
            } else if (yearStr.length === 4 && (isNaN(yearNum) || yearNum < 1900 || yearNum > 9999)) {
                e.target.classList.add('is-invalid');
            } else {
                e.target.classList.remove('is-invalid');
            }
        }
    }, true);

    // Form Submission Interception
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || !form.querySelectorAll) return;

        const dateInputs = form.querySelectorAll('input[type="date"]');
        for (let i = 0; i < dateInputs.length; i++) {
            const input = dateInputs[i];
            if (!validateDateInput(input, true)) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                return false;
            }
        }
    }, true);

})();
