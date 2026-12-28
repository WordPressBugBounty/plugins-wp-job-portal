/**
 * 2.9.3 Card custom values as chips (owner A, 2 Dec 2026).
 *
 * showCustomFields() gives every custom value printed on a card (job, company and resume
 * listings, My Jobs, My Companies, My Resumes, Applicants) the class "wjportal-cf-chip". Here each
 * run of chips on a card goes into one row (.wjportal-cf-chips); after the first 4 the rest are
 * hidden behind a "+N more" button that shows them on the card. Without this script all values
 * stay visible. Lists that load more cards later (filters, paging) are grouped again.
 * Job List in Grid view (narrow cards): 2 instead of 4 (owner A, 2 Dec); switching Grid / List
 * counts again (unless the card was already opened with "+N more").
 */
(function () {
    'use strict';
    var LIMIT = 4, LIMIT_GRID = 2;
    var T = window.wpjobportalCardFieldsText || {};
    var more = T.more || '+%s more';

    function limitFor(wrap) {
        if (wrap.closest('.wjportal-joblist-page, .wjportal-shortlisted-jobs-wrp') && window.matchMedia('(max-width: 782px)').matches) { return 2; } // phone job cards
        return wrap.closest('.wjportal-view-grid') ? LIMIT_GRID : LIMIT;
    }

    function apply(wrap) {
        var chips = Array.prototype.filter.call(wrap.children, function (c) { return c.classList.contains('wjportal-cf-chip'); });
        var old = wrap.querySelector('.wjportal-cf-more');
        if (old) { wrap.removeChild(old); }
        var open = wrap.getAttribute('data-open') === '1';
        var limit = open ? chips.length : limitFor(wrap);
        chips.forEach(function (c, i) { c.hidden = i >= limit; });
        if (chips.length > limit) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'wjportal-cf-more';
            b.textContent = more.replace('%s', chips.length - limit);
            b.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation(); // cards that open on click stay put
                wrap.setAttribute('data-open', '1');
                apply(wrap);
            });
            wrap.appendChild(b);
        }
    }

    function group(root) {
        var chips = (root || document).querySelectorAll('.wjportal-cf-chip');
        Array.prototype.forEach.call(chips, function (el) {
            if (!el.parentNode || el.parentNode.classList.contains('wjportal-cf-chips')) { return; }
            var run = [el], n = el.nextElementSibling;
            while (n && n.classList.contains('wjportal-cf-chip')) { run.push(n); n = n.nextElementSibling; }
            var wrap = document.createElement('div');
            wrap.className = 'wjportal-cf-chips';
            el.parentNode.insertBefore(wrap, el);
            run.forEach(function (c) { wrap.appendChild(c); });
            apply(wrap);
        });
    }

    function applyAll() {
        Array.prototype.forEach.call(document.querySelectorAll('.wjportal-cf-chips'), apply);
    }

    function start() {
        group();
        // Job List Grid / List switch: count again
        if (window.MutationObserver) {
            Array.prototype.forEach.call(document.querySelectorAll('.wjportal-jobs-list-wrapper'), function (w) {
                new MutationObserver(applyAll).observe(w, { attributes: true, attributeFilter: ['class'] });
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
    if (window.jQuery) {
        window.jQuery(document).ajaxComplete(function () { setTimeout(group, 0); });
    }
})();
