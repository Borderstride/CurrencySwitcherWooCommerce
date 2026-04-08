/**
 * Mutineer Currency Geo Switcher – Floating Widget JS
 *
 * Handles toggling the dropdown and switching currency by updating the
 * YayCurrency cookie (yay_currency_widget) and reloading the page.
 * No jQuery dependency – plain ES5 for maximum compatibility.
 */
(function () {
    'use strict';

    var COOKIE_NAME = (typeof mcgData !== 'undefined' && mcgData.cookieName)
        ? mcgData.cookieName
        : 'yay_currency_widget';

    var IS_SECURE = (typeof mcgData !== 'undefined' && mcgData.secure)
        ? mcgData.secure
        : (location.protocol === 'https:' ? 'Secure;' : '');

    // -----------------------------------------------------------------------
    // Cookie helper
    // -----------------------------------------------------------------------

    /**
     * Set a cookie that expires in `days` days.
     *
     * @param {string} name
     * @param {string} value
     * @param {number} days
     */
    function setCookie(name, value, days) {
        var expires = new Date();
        expires.setTime(expires.getTime() + days * 24 * 60 * 60 * 1000);
        document.cookie = name + '=' + encodeURIComponent(value)
            + '; expires=' + expires.toUTCString()
            + '; path=/'
            + '; SameSite=Lax'
            + (IS_SECURE ? '; Secure' : '');
    }

    // -----------------------------------------------------------------------
    // Widget bootstrap
    // -----------------------------------------------------------------------

    function init() {
        var switcher = document.getElementById('mcg-currency-switcher');
        if (!switcher) {
            return;
        }

        var trigger  = switcher.querySelector('.mcg-trigger');
        var dropdown = switcher.querySelector('.mcg-dropdown');
        var options  = switcher.querySelectorAll('.mcg-option');

        if (!trigger || !dropdown) {
            return;
        }

        // ---- Toggle open / closed ----------------------------------------

        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = switcher.classList.contains('mcg-open');
            if (isOpen) {
                close();
            } else {
                open();
            }
        });

        // ---- Close on outside click --------------------------------------

        document.addEventListener('click', function (e) {
            if (!switcher.contains(e.target)) {
                close();
            }
        });

        // ---- Close on Escape key ----------------------------------------

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' || e.keyCode === 27) {
                close();
                trigger.focus();
            }
        });

        // ---- Currency selection ------------------------------------------

        for (var i = 0; i < options.length; i++) {
            options[i].addEventListener('click', handleOptionClick);
        }

        // ---- Helpers -------------------------------------------------------

        function open() {
            switcher.classList.add('mcg-open');
            trigger.setAttribute('aria-expanded', 'true');
            // Focus first non-active option for keyboard navigation.
            var first = dropdown.querySelector('.mcg-option:not(.mcg-active)');
            if (first) {
                first.focus();
            }
        }

        function close() {
            switcher.classList.remove('mcg-open');
            trigger.setAttribute('aria-expanded', 'false');
        }

        function handleOptionClick() {
            var currencyId = this.getAttribute('data-currency-id');
            if (!currencyId) {
                return;
            }

            // Skip if the user clicked the already-active currency.
            if (this.classList.contains('mcg-active')) {
                close();
                return;
            }

            // Persist the choice in the YayCurrency cookie (30 days).
            setCookie(COOKIE_NAME, currencyId, 30);

            // Reload the page so WooCommerce re-renders prices in the new currency.
            window.location.reload();
        }
    }

    // -----------------------------------------------------------------------
    // Run after DOM is ready
    // -----------------------------------------------------------------------

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

}());
