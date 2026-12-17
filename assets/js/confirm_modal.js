/**
 * XPenz Global Reusable Dark Confirmation Modal Controller
 * Supports Delete (AJAX, <a href>, <form>) and Logout (.btn-logout-confirm / [data-action="logout"]).
 */
(function (window, document) {
    'use strict';

    let pendingAction = null;

    function ensureModalInBody() {
        const modalEl = document.getElementById('globalDeleteModal');
        if (modalEl && modalEl.parentElement && modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
        return modalEl;
    }

    function applyModalModeUI(mode) {
        const isLogout = mode === 'logout';
        const iconBadge = document.getElementById('deleteModalIconBadge');
        const iconEl = document.getElementById('deleteModalIcon');
        const warningBox = document.getElementById('deleteModalWarningBox');
        const confirmBtn = document.getElementById('confirmDeleteBtn');

        if (iconBadge) {
            if (isLogout) {
                iconBadge.style.background = 'rgba(245, 158, 11, 0.16)';
                iconBadge.style.border = '1px solid rgba(245, 158, 11, 0.42)';
                iconBadge.style.color = '#fbbf24';
            } else {
                iconBadge.style.background = 'rgba(248, 81, 73, 0.16)';
                iconBadge.style.border = '1px solid rgba(248, 81, 73, 0.4)';
                iconBadge.style.color = '#f85149';
            }
        }

        if (iconEl) {
            iconEl.className = isLogout
                ? 'fa-solid fa-right-from-bracket'
                : 'fa-solid fa-trash-can';
        }

        if (warningBox) {
            warningBox.classList.toggle('d-none', isLogout);
            warningBox.classList.toggle('d-flex', !isLogout);
        }

        if (confirmBtn) {
            confirmBtn.innerHTML = isLogout
                ? '<i class="fa-solid fa-right-from-bracket me-1"></i> Yes, Logout'
                : '<i class="fa-solid fa-trash me-1"></i> Yes, Delete';
        }
    }

    function openDeleteModal(opts) {
        const modalEl = ensureModalInBody();
        const mode = (opts && opts.mode === 'logout') ? 'logout' : 'delete';
        const title = (opts && opts.title) || (mode === 'logout' ? 'Confirm Logout?' : 'Confirm Delete?');
        const question = (opts && opts.question) || (mode === 'logout'
            ? 'Are you sure you want to log out of XPenz?'
            : 'Are you sure you want to delete this item?');
        const desc = (opts && opts.desc) || (mode === 'logout'
            ? 'Your current session will be ended safely. You will need to sign in again to access your dashboard.'
            : 'This record will be permanently removed.');

        if (!modalEl || typeof window.bootstrap === 'undefined' || !window.bootstrap.Modal) {
            return;
        }

        applyModalModeUI(mode);

        const titleEl = document.getElementById('deleteModalTitle');
        const questionEl = document.getElementById('deleteModalQuestion');
        const descEl = document.getElementById('deleteModalDesc');

        if (titleEl) titleEl.textContent = title;
        if (questionEl) questionEl.textContent = question;
        if (descEl) descEl.textContent = desc;

        pendingAction = (opts && typeof opts.onConfirm === 'function') ? opts.onConfirm : null;

        const instance = window.bootstrap.Modal.getOrCreateInstance(modalEl);
        instance.show();
    }

    function confirmDeleteForElement(el, callback) {
        if (!el) return;
        openDeleteModal({
            mode: 'delete',
            title: el.getAttribute('data-title') || 'Confirm Delete?',
            question: el.getAttribute('data-question') || 'Are you sure you want to delete this item?',
            desc: el.getAttribute('data-desc') || 'This record will be permanently removed.',
            onConfirm: callback
        });
    }

    function openLogoutModal(triggerEl) {
        const href = triggerEl ? triggerEl.getAttribute('href') : '';
        openDeleteModal({
            mode: 'logout',
            title: (triggerEl && triggerEl.getAttribute('data-title')) || 'Confirm Logout?',
            question: (triggerEl && triggerEl.getAttribute('data-question')) || 'Are you sure you want to log out of XPenz?',
            desc: (triggerEl && triggerEl.getAttribute('data-desc')) || 'Your current session will be ended safely. You will need to sign in again to access your dashboard.',
            onConfirm: function () {
                try {
                    sessionStorage.removeItem('xpenz_splash_shown');
                } catch (err) {}

                if (typeof window.xpenzPerformLogout === 'function' && href) {
                    window.xpenzPerformLogout(href);
                } else if (href && href !== '#' && !href.startsWith('javascript:')) {
                    window.location.href = href;
                } else {
                    const form = triggerEl ? triggerEl.closest('form') : null;
                    if (form) {
                        HTMLFormElement.prototype.submit.call(form);
                    }
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        ensureModalInBody();

        const confirmBtn = document.getElementById('confirmDeleteBtn');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', function () {
                const modalEl = document.getElementById('globalDeleteModal');
                const actionToRun = pendingAction;
                pendingAction = null;

                if (modalEl && typeof window.bootstrap !== 'undefined' && window.bootstrap.Modal) {
                    const instance = window.bootstrap.Modal.getInstance(modalEl) || window.bootstrap.Modal.getOrCreateInstance(modalEl);
                    if (instance) instance.hide();
                }

                if (typeof actionToRun === 'function') {
                    actionToRun();
                }
            });
        }

        const modalEl = document.getElementById('globalDeleteModal');
        if (modalEl) {
            modalEl.addEventListener('hidden.bs.modal', function () {
                pendingAction = null;
                applyModalModeUI('delete');
            });
        }
    });

    // Global click handler for Logout (.btn-logout-confirm / [data-action="logout"] / logout links)
    // and non-AJAX Delete triggers (.btn-delete-confirm)
    document.addEventListener('click', function (e) {
        if (!e.target) return;

        const directLogout = e.target.closest('[data-direct-logout="true"]');
        if (directLogout) {
            try {
                sessionStorage.removeItem('xpenz_splash_shown');
            } catch (err) {}
            const href = directLogout.getAttribute('href');
            if (href && typeof window.xpenzPerformLogout === 'function') {
                e.preventDefault();
                window.xpenzPerformLogout(href);
            }
            return;
        }

        const logoutTrigger = e.target.closest('.btn-logout-confirm, [data-action="logout"], a[href*="logout.php"]');
        if (logoutTrigger) {
            e.preventDefault();
            openLogoutModal(logoutTrigger);
            return;
        }

        const trigger = e.target.closest('.btn-delete-confirm');
        if (!trigger) return;

        // AJAX delete buttons handle their own request via xpenzConfirmDeleteEl(...)
        if (trigger.getAttribute('data-ajax-delete') === 'true') {
            return;
        }

        if (trigger.tagName === 'A') {
            const href = trigger.getAttribute('href');
            if (href && href !== '#' && !href.startsWith('javascript:')) {
                e.preventDefault();
                confirmDeleteForElement(trigger, function () {
                    window.location.href = href;
                });
            }
            return;
        }

        const form = trigger.closest('form');
        if (form && (trigger.type === 'submit' || trigger.getAttribute('data-submit-form') === 'true')) {
            e.preventDefault();
            confirmDeleteForElement(trigger, function () {
                HTMLFormElement.prototype.submit.call(form);
            });
        }
    });

    window.xpenzOpenDeleteModal = openDeleteModal;
    window.xpenzConfirmDeleteEl = confirmDeleteForElement;
})(window, document);
