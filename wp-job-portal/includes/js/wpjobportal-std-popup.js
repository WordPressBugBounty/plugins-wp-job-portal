/*
 * 2.9.3 Standard design: every frontend popup (Tell A Friend, Save Job, Job Alert, packages ...)
 * works from the keyboard the same way.
 *  - The close control can be reached with Tab and pressed with Enter or Space, even where the
 *    popup still prints it as an image.
 *  - Escape closes the open popup.
 *  - When a popup opens, the focus moves to its first field; when it closes, the focus goes
 *    back to the button that opened it.
 * Loaded only when the Standard design is on (wp-job-portal.php).
 */
(function () {
    'use strict';

    var POPUPS = '.wjportal-popup-wrp';
    var opener = null;
    var openNow = [];

    function isOpen(el) {
        return el && window.getComputedStyle(el).display !== 'none' && el.getBoundingClientRect().height > 0;
    }

    function closeControl(pop) {
        return pop.querySelector('#wjportal-popup-close-btn');
    }

    function prepareClose(pop) {
        var c = closeControl(pop);
        if (!c || c.getAttribute('data-wpjp-ready')) {
            return;
        }
        c.setAttribute('data-wpjp-ready', '1');
        if (c.tagName !== 'BUTTON') {
            c.setAttribute('role', 'button');
            c.setAttribute('tabindex', '0');
            if (!c.getAttribute('aria-label')) {
                c.setAttribute('aria-label', c.getAttribute('alt') || 'Close');
            }
            c.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    c.click();
                }
            });
        }
    }

    function focusFirst(pop) {
        var f = pop.querySelector('input:not([type=hidden]):not([disabled]), textarea, select, .wjportal-pkg-item, a.wjportal-visitor-msg-btn, button:not(#wjportal-popup-close-btn)');
        if (!f) {
            f = closeControl(pop);
        }
        if (f && f.focus) {
            try { f.focus(); } catch (x) {}
        }
    }

    function check() {
        var pops = document.querySelectorAll(POPUPS);
        for (var i = 0; i < pops.length; i++) {
            var pop = pops[i];
            var was = openNow.indexOf(pop) !== -1;
            var now = isOpen(pop);
            if (now && !was) {
                openNow.push(pop);
                prepareClose(pop);
                setTimeout(focusFirst.bind(null, pop), 50);
            } else if (!now && was) {
                openNow.splice(openNow.indexOf(pop), 1);
                if (opener && document.body.contains(opener) && opener.focus) {
                    try { opener.focus(); } catch (x) {}
                }
            }
        }
    }

    var timer = null;
    function soon() {
        if (timer) { return; }
        timer = setTimeout(function () { timer = null; check(); }, 120);
    }

    document.addEventListener('click', function (e) {
        var t = e.target;
        if (t && t.closest && !t.closest(POPUPS)) {
            var a = t.closest('a, button');
            if (a) { opener = a; }
        }
        soon();
        setTimeout(check, 700); // slideDown / slideUp finish
    }, true);

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') {
            return;
        }
        for (var i = openNow.length - 1; i >= 0; i--) {
            var c = closeControl(openNow[i]);
            if (c) {
                c.click();
                setTimeout(check, 700);
                return;
            }
        }
    });

    if (window.MutationObserver) {
        document.addEventListener('DOMContentLoaded', function () {
            new MutationObserver(soon).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['style'] });
        });
    }
})();
