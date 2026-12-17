/**
 * XPenz Shared AJAX Utility Engine
 * Provides consistent fetch wrappers, toast notifications, loading states, and safe HTML formatting.
 */
(function (window, document) {
    'use strict';

    if (window.__xpenzAjaxLoaded) return;
    window.__xpenzAjaxLoaded = true;

    function xpenzEscapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function xpenzFormatMoney(amount, decimals = 2) {
        const num = Number(amount || 0);
        return num.toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function xpenzFormatDate(dateStr) {
        if (!dateStr) return '';
        const clean = String(dateStr).trim().slice(0, 10);
        const parts = clean.split('-');
        if (parts.length !== 3) return String(dateStr);
        const year = parseInt(parts[0], 10);
        const month = parseInt(parts[1], 10) - 1;
        const day = parseInt(parts[2], 10);
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        if (isNaN(year) || isNaN(month) || isNaN(day) || month < 0 || month > 11) {
            return String(dateStr);
        }
        const dd = day < 10 ? '0' + day : String(day);
        return `${dd} ${months[month]} ${year}`;
    }

    function ensureToastContainer() {
        let container = document.getElementById('xpenzToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'xpenzToastContainer';
            container.className = 'position-fixed top-0 end-0 p-3';
            container.style.zIndex = '1095';
            container.style.pointerEvents = 'none';
            document.body.appendChild(container);
        }
        return container;
    }

    function xpenzToast(message, type = 'success') {
        if (typeof window.xpenzShowToast === 'function') {
            const mapped = (type === 'danger' || type === 'error') ? 'error' : (type === 'info' ? 'success' : type);
            if (type === 'warning') {
                // Render warning styling directly
            } else {
                window.xpenzShowToast(message, mapped);
                return;
            }
        }

        const container = ensureToastContainer();
        const toastId = 'xpenzAjaxToast_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
        let bgGradient = 'linear-gradient(135deg, rgba(16, 185, 129, 0.96) 0%, rgba(5, 150, 105, 0.96) 100%)';
        let icon = 'fa-circle-check';
        let title = 'Success';

        if (type === 'error' || type === 'danger') {
            bgGradient = 'linear-gradient(135deg, rgba(239, 68, 68, 0.96) 0%, rgba(185, 28, 28, 0.96) 100%)';
            icon = 'fa-circle-exclamation';
            title = 'Error';
        } else if (type === 'warning') {
            bgGradient = 'linear-gradient(135deg, rgba(245, 158, 11, 0.96) 0%, rgba(180, 83, 9, 0.96) 100%)';
            icon = 'fa-triangle-exclamation';
            title = 'Notice';
        } else if (type === 'info') {
            bgGradient = 'linear-gradient(135deg, rgba(14, 165, 233, 0.96) 0%, rgba(2, 132, 199, 0.96) 100%)';
            icon = 'fa-circle-info';
            title = 'Info';
        }

        const toastHtml = `
            <div id="${toastId}" class="toast show align-items-center text-white border-0 shadow-lg mb-2" role="alert" aria-live="assertive" aria-atomic="true" style="pointer-events:auto; border-radius:14px; min-width:300px; max-width:420px; background:${bgGradient}; backdrop-filter:blur(12px); border:1px solid rgba(255,255,255,0.12);">
                <div class="d-flex align-items-center p-3">
                    <i class="fa-solid ${icon} fs-5 me-3"></i>
                    <div class="me-auto">
                        <strong class="d-block" style="font-size:0.9rem;">${title}</strong>
                        <div style="font-size:0.83rem; opacity:0.96;">${xpenzEscapeHtml(message)}</div>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-1 m-auto" onclick="document.getElementById('${toastId}')?.remove()" aria-label="Close"></button>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', toastHtml);

        setTimeout(function () {
            const el = document.getElementById(toastId);
            if (el) {
                el.style.opacity = '0';
                el.style.transform = 'translateY(-10px)';
                el.style.transition = 'all 0.3s ease';
                setTimeout(function () { el.remove(); }, 300);
            }
        }, 3500);
    }

    function xpenzSetBtnLoading(btn, isLoading, loadingText) {
        if (!btn) return;
        if (isLoading) {
            if (!btn.dataset.origHtml) {
                btn.dataset.origHtml = btn.innerHTML;
            }
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>${xpenzEscapeHtml(loadingText || 'Processing...')}`;
        } else {
            btn.disabled = false;
            if (btn.dataset.origHtml) {
                btn.innerHTML = btn.dataset.origHtml;
                delete btn.dataset.origHtml;
            }
        }
    }

    async function xpenzAjax(url, options = {}) {
        const headers = Object.assign({
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }, options.headers || {});

        if (window.XPENZ_CSRF_TOKEN && !headers['X-CSRF-Token']) {
            headers['X-CSRF-Token'] = window.XPENZ_CSRF_TOKEN;
        }

        const fetchOpts = Object.assign({}, options, { headers });
        const response = await fetch(url, fetchOpts);

        const contentType = response.headers.get('content-type') || '';
        let data;
        if (contentType.includes('application/json')) {
            data = await response.json();
        } else {
            const text = await response.text();
            try {
                data = JSON.parse(text);
            } catch (e) {
                throw new Error(text || ('Unexpected server response (' + response.status + ')'));
            }
        }

        if (data && data.status === 'error' && data.redirect && (response.status === 401 || response.status === 403)) {
            xpenzToast(data.message || 'Session expired. Redirecting...', 'error');
            setTimeout(function () {
                window.location.href = data.redirect;
            }, 900);
        }

        return data;
    }

    // Clean AJAX Logout Helper (called after Dark Confirmation Modal approval)
    async function xpenzPerformLogout(href) {
        if (!href) return;
        try {
            sessionStorage.removeItem('xpenz_splash_shown');
        } catch (err) {}
        const fallbackLogin = href.replace(/logout\.php.*$/, 'login.php');
        try {
            const res = await xpenzAjax(href + (href.includes('?') ? '&' : '?') + 'ajax=1', { method: 'GET' });
            if (res && res.redirect) {
                window.location.href = res.redirect;
                return;
            }
        } catch (err) {
            // Fallback to login page on error
        }
        window.location.href = fallbackLogin;
    }

    window.xpenzPerformLogout = xpenzPerformLogout;

    window.xpenzEscapeHtml = xpenzEscapeHtml;
    window.xpenzFormatMoney = xpenzFormatMoney;
    window.xpenzFormatDate = xpenzFormatDate;
    window.xpenzToast = xpenzToast;
    window.xpenzSetBtnLoading = xpenzSetBtnLoading;
    window.xpenzAjax = xpenzAjax;
})(window, document);
