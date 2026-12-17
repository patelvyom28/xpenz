/**
 * XPenz 1-Second Professional Logo Splash Screen
 * Plays cleanly once per browser session (and on login) without blocking navigation.
 */
(function () {
    'use strict';

    const SPLASH_KEY = 'xpenz_splash_shown';
    const SPLASH_DURATION_MS = 1000;

    function mountAndRunSplash() {
        const splash = document.getElementById('splash-screen');
        if (!splash) return;

        // Relocate to document.body if rendered inside a backdrop-filtered container (e.g. .top-header)
        if (splash.parentElement && splash.parentElement !== document.body) {
            document.body.appendChild(splash);
        }

        // Only play once per sessionStorage session
        try {
            if (sessionStorage.getItem(SPLASH_KEY) === '1') {
                splash.remove();
                return;
            }
            sessionStorage.setItem(SPLASH_KEY, '1');
        } catch (err) {
            // Fallback if sessionStorage is restricted
        }

        // Ensure visible during the 1-second display window
        splash.classList.remove('splash-hidden');

        setTimeout(function () {
            splash.classList.add('splash-hidden');
            setTimeout(function () {
                if (splash && splash.parentNode) {
                    splash.parentNode.removeChild(splash);
                }
            }, 450);
        }, SPLASH_DURATION_MS);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mountAndRunSplash);
    } else {
        mountAndRunSplash();
    }
})();
