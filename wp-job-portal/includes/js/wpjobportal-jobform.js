/**
 * WP Job Portal 2.9.3 - job form helpers (Elegant, mockup board 10c).
 *
 * Works on the fields the form already has; nothing here changes what is posted
 * except the Workplace Type pills and the Stop Publishing quick picks, which set
 * the real select / date field and fire their change events (the form's own
 * checks - such as "add a city or pick Remote" - keep working).
 */
(function ($) {
    'use strict';

    var T = window.wpjobportalJobForm || {};

    function fmt(str) {
        var args = Array.prototype.slice.call(arguments, 1), i = 0;
        return String(str || '').replace(/%(\d+)\$s|%s/g, function (m, n) {
            return n ? args[parseInt(n, 10) - 1] : args[i++];
        });
    }

    var ICONS = {
        none: '<circle cx="12" cy="12" r="9"></circle><path d="M8 12h8"></path>',
        onsite: '<path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16M15 9h4a1 1 0 0 1 1 1v11M3 21h18M8 8h3M8 12h3M8 16h3"></path>',
        hybrid: '<path d="M3 11l5-4 5 4v9H3zM13 20h8v-8l-4-3"></path>',
        remote: '<circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"></path>',
        mailoff: '<path d="M8.7 3A6 6 0 0 1 18 8a21.3 21.3 0 0 0 .6 5M17 17H3s3-2 3-9a4.67 4.67 0 0 1 .3-1.7M10.3 21a1.94 1.94 0 0 0 3.4 0M2 2l20 20"></path>',
        mail: '<rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 7l9 6 9-6"></path>',
        clip: '<path d="M21 11l-8.5 8.5a5 5 0 0 1-7-7L14 4a3.5 3.5 0 0 1 5 5l-8.5 8.5a2 2 0 0 1-3-3L15 7"></path>',
        bolt: '<path d="M13 2L4 14h7l-1 8 9-12h-7z"></path>'
    };
    function icon(name, size) {
        return '<svg width="' + (size || 15) + '" height="' + (size || 15) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">' + (ICONS[name] || '') + '</svg>';
    }

    // ---- dates in the site's PHP date format (only d, j, m, n, Y, y are used by the date fields) ----
    function parseDate(str, format) {
        var parts = String(str || '').match(/\d+/g), tokens = String(format || 'Y-m-d').match(/[djmnYy]/g);
        if (!parts || !tokens || parts.length < tokens.length) { return null; }
        var d = 1, m = 1, y = 1970;
        for (var i = 0; i < tokens.length; i++) {
            var v = parseInt(parts[i], 10);
            if (tokens[i] === 'd' || tokens[i] === 'j') { d = v; }
            else if (tokens[i] === 'm' || tokens[i] === 'n') { m = v; }
            else if (tokens[i] === 'Y') { y = v; }
            else if (tokens[i] === 'y') { y = 2000 + v; }
        }
        var date = new Date(y, m - 1, d);
        return isNaN(date.getTime()) ? null : date;
    }
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function formatDate(date, format) {
        return String(format || 'Y-m-d').replace(/[djmnYy]/g, function (t) {
            switch (t) {
                case 'd': return pad(date.getDate());
                case 'j': return String(date.getDate());
                case 'm': return pad(date.getMonth() + 1);
                case 'n': return String(date.getMonth() + 1);
                case 'Y': return String(date.getFullYear());
                default: return String(date.getFullYear()).slice(-2);
            }
        });
    }
    function daysFromToday(date) {
        var today = new Date(); today.setHours(0, 0, 0, 0);
        var d = new Date(date.getTime()); d.setHours(0, 0, 0, 0);
        return Math.round((d - today) / 86400000);
    }

    function rowLabel($row) {
        var $t = $row.children('.wjportal-form-title').first().clone();
        $t.find('.wpjp-ds-required, .wpjp-ds-visually-hidden').remove();
        return $.trim($t.text());
    }

    function editorText(id) {
        if (window.tinymce && window.tinymce.get(id) && !window.tinymce.get(id).isHidden()) {
            return $.trim(window.tinymce.get(id).getContent({ format: 'text' }));
        }
        return $.trim($('#' + id).val() || '');
    }

    function rowFilled($row) {
        var key = $row.attr('data-wpjp-field');
        var $ed = $row.find('textarea.wp-editor-area');
        if ($ed.length) { return editorText($ed.attr('id')) !== ''; }
        var filled = false;
        $row.find('input, select, textarea').each(function () {
            var el = this, type = (el.type || '').toLowerCase();
            if (type === 'hidden' || type === 'button' || type === 'submit' || $(el).closest('.chosen-search').length || /^(token-input-|wpjobportal-input-)/.test(el.id || '')) { return; }
            if (type === 'radio' || type === 'checkbox') { if (el.checked) { filled = true; } return; }
            if ($.trim($(el).val() || '') !== '') { filled = true; }
        });
        // An image that is already saved (logo, cover, photo) counts as filled.
        $row.find('img.wjportal-form-image, .wjportal-form-cover-preview img').each(function () {
            if ($(this).attr('src') && $(this).closest('[style*="display: none"], [style*="display:none"]').length === 0) { filled = true; }
        });
        if (key === 'jobsalaryrange') { // a salary type on its own is not a salary
            var t = $('#salarytype').val();
            filled = t === '1' || (t === '2' && $.trim($('#salaryfixed').val()) !== '') || (t === '3' && ($.trim($('#salarymin').val()) !== '' || $.trim($('#salarymax').val()) !== ''));
        }
        return filled;
    }


    // Security (2.9.6, Patchstack 25 Dec 2026): values read from the page (data-wpjp-bind, href) are only
    // used to find elements, never handed to $(): jQuery builds a string that starts with "<" as HTML, and
    // post content (any author) can carry these attributes. Selectors: ids, classes, tags, spaces, commas only.
    var SAFE_SELECTOR = /^[A-Za-z0-9_\-#.\s,]+$/;
    function findBySelector(sel) {
        sel = $.trim(String(sel || ''));
        if (!sel || !SAFE_SELECTOR.test(sel)) { return $(); }
        try { return $(document).find(sel); } catch (err) { return $(); }
    }
    function findByHash(href) { // "#some-id" -> that element; anything else -> nothing
        href = String(href || '');
        var el = href.charAt(0) === '#' && href.length > 1 ? document.getElementById(href.slice(1)) : null;
        return el ? $(el) : $();
    }

    $(function () {
        // narrower root (hardening only: the real protection is that page values never reach $() above)
        var $page = $('.wjportal-main-up-wrapper.wjportal-jobform-eleg'), std = false;
        if (!$page.length) { // Standard (board 10c Standard): numbered cards + bar; none of the Elegant extras
            var $stdLayout = $('.wjportal-jfs-layout').first();
            if (!$stdLayout.length) { return; }
            $page = $stdLayout.closest('.wjportal-main-up-wrapper');
            if (!$page.length) { $page = $stdLayout.parent(); }
            std = true;
        }
        var $cards = $page.find('.wjportal-jf-card');
        // 2.9.4 (9 Dec): the form that holds the cards. Job Alert has a hidden unsubscribe form first,
        // so .first() bound the counter + unsaved note to the wrong form and they never updated.
        var $form = $cards.first().closest('form');
        if (!$form.length) { $form = $page.find('form.wjportal-form').first(); }
        var $pills = $page.find('.wjportal-jf-pill');
        var dateFormat = T.dateFormat || 'Y-m-d';

        // ---------- Workplace Type: pills that drive the real select ----------
        var $wp = $('#workplace_type');
        if ($wp.length && !std) {
            var $group = $('<div class="wjportal-jf-wpills" role="radiogroup"></div>');
            $group.attr('aria-label', rowLabel($wp.closest('.wjportal-form-row')));
            $wp.find('option').each(function () {
                var val = this.value, text = val === '' ? (T.notSet || $(this).text()) : $(this).text();
                var $b = $('<button type="button" class="wjportal-jf-wpill" role="radio"></button>').attr('data-value', val).text(text).appendTo($group);
                $b.prepend(icon({ '': 'none', '1': 'onsite', '2': 'hybrid', '3': 'remote' }[val] || 'none'));
            });
            $wp.addClass('wjportal-jf-hidden-control').attr({ tabindex: '-1', 'aria-hidden': 'true' }).after($group);
            var syncPills = function () {
                var v = $wp.val() || '';
                $group.children().each(function () {
                    var on = $(this).attr('data-value') === v;
                    $(this).toggleClass('is-on', on).attr({ 'aria-checked': on ? 'true' : 'false', tabindex: on ? '0' : '-1' });
                });
            };
            $group.on('click', '.wjportal-jf-wpill', function () {
                $wp.val($(this).attr('data-value')).trigger('change');
                syncPills();
            });
            $group.on('keydown', '.wjportal-jf-wpill', function (e) {
                if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') { return; }
                e.preventDefault();
                var $b = $group.children(), i = $b.index(this);
                i = (e.key === 'ArrowRight' || e.key === 'ArrowDown') ? (i + 1) % $b.length : (i - 1 + $b.length) % $b.length;
                $b.eq(i).trigger('click').trigger('focus');
            });
            $wp.on('change', syncPills);
            syncPills();
        }

        // ---------- Is Urgent / Email Setting: whole box clickable, selected look ----------
        var $emailWraps = $page.find('.wjportal-form-email-field-wrp');
        $emailWraps.each(function () {
            if (std) { return; }
            var v = $(this).find('input[type=radio]').val();
            $(this).prepend('<span class="wjportal-jf-opt-ico">' + icon({ '0': 'mailoff', '1': 'mail', '2': 'clip' }[v] || 'mail', 18) + '</span>');
        });
        var syncEmail = function () {
            $emailWraps.each(function () { $(this).toggleClass('is-on', $(this).find('input[type=radio]').is(':checked')); });
        };
        $emailWraps.on('click', function (e) {
            if ($(e.target).is('input, label, a')) { return; }
            $(this).find('input[type=radio]').prop('checked', true).trigger('change');
        });
        $page.on('change', 'input[name="sendemail"]', syncEmail);
        syncEmail();
        var $urgent = $page.find('.wjportal-form-row-is_urgent .wpjobportal-form-chkbox-field');
        if ($urgent.length && !std) { // board 10c: icon tile, the help line inside the box, the tick box on the right
            $urgent.prepend('<span class="wjportal-jf-opt-ico is-urgent">' + icon('bolt', 18) + '</span>');
            $urgent.append($urgent.closest('.wjportal-form-row').find('.wjportal-form-help-txt').first());
            $urgent.on('click', function (e) {
                if ($(e.target).is('input, label, a')) { return; }
                $(this).find('input').trigger('click');
            });
        }
        var syncUrgent = function () { $urgent.toggleClass('is-on', $urgent.find('input').is(':checked')); };
        $urgent.find('input').on('change', syncUrgent);
        syncUrgent();

        // ---------- Stop Publishing: quick picks + "N days from today" ----------
        var $stop = $('#stoppublishing');
        if ($stop.length) {
            var $picks = $('<div class="wjportal-jf-datepicks"></div>');
            $.each(std ? [] : [15, 30, 60], function (i, n) {
                $('<button type="button" class="wjportal-jf-datepick"></button>').text(fmt(T.plusDays, n)).attr('data-days', n).appendTo($picks);
            });
            var $help = $('<span class="wjportal-jf-dayshelp" aria-live="polite"></span>');
            var $holder = $stop.closest('.wjportal-form-value');
            $holder.addClass('wjportal-jf-datewrap');
            if (!std) { $stop.after($picks); }
            $holder.append($help);
            var syncDays = function () {
                var d = parseDate($stop.val(), dateFormat);
                if (!d) { $help.text(''); return; }
                var n = daysFromToday(d);
                $help.text(n >= 0 ? fmt(n === 1 ? T.oneDayFromToday : T.daysFromToday, n) : '');
            };
            $picks.on('click', '.wjportal-jf-datepick', function () {
                var d = new Date(); d.setDate(d.getDate() + parseInt($(this).attr('data-days'), 10));
                $stop.val(formatDate(d, dateFormat)).trigger('change');
                syncDays();
                refresh();
            });
            $stop.on('change input', syncDays);
            syncDays();
        }

        // ---------- Salary: hide the empty slot of the hidden input (Fixed vs Range) ----------
        var syncSalarySlots = function () {
            $page.find('.wjportal-form-symbol-row .wjportal-form-inner-fields').each(function () {
                var $c = $(this).find('input:not([type=hidden]), select');
                if ($c.length) { $(this).toggleClass('wjportal-jf-slot-off', $c.filter(function () { return $(this).css('display') !== 'none'; }).length === 0); }
            });
            var t = $('#salarytype').val();
            $page.find('.wjportal-form-symbol-row .wjportal-form-symbol-fields').toggleClass('wjportal-jf-slot-off', t === '1');
        };
        $(document).on('change', '#salarytype', function () { setTimeout(syncSalarySlots, 30); });
        syncSalarySlots();

        // ---------- Description: word count ----------
        // 2.9.4 (owner, 11 Dec): Add Folder's editor is named 'decription' (old column name) - count it too.
        var descId = $('#wp-description-wrap').length ? 'description' : 'decription';
        var $descWrap = $('#wp-' + descId + '-wrap');
        var $words = $('<div class="wjportal-jf-words" aria-live="polite"></div>');
        if ($descWrap.length && !std) { $descWrap.after($words); }
        var syncWords = function () {
            if (!$descWrap.length || std) { return; }
            var text = editorText(descId), n = text === '' ? 0 : text.split(/\s+/).length;
            $words.text(fmt(n === 1 ? T.oneWord : T.words, n));
        };

        // ---------- Live preview ----------
        var initials = function (name) {
            var skip = { the: 1, and: 1, of: 1, '&': 1 };
            var words = $.grep(String(name || '').split(/[\s\-]+/), function (w) { w = w.replace(/^[.,()]+|[.,()]+$/g, ''); return w !== '' && !skip[w.toLowerCase()]; });
            return words.slice(0, 2).map(function (w) { return w.replace(/^[.,()]+/, '').charAt(0).toUpperCase(); }).join('');
        };
        var selText = function (id) {
            var $o = $('#' + id + ' option:selected');
            return $o.length && $o.val() !== '' ? $.trim($o.text()) : '';
        };
        var money = function (v) {
            var n = parseFloat(String(v || '').replace(/[^\d.]/g, ''));
            if (isNaN(n) || n === 0) { return ''; }
            return n.toLocaleString(undefined, { maximumFractionDigits: n % 1 ? 2 : 0 });
        };
        var withCurrency = function (fig) {
            var cur = $.trim($page.find('.wjportal-form-symbol').first().text());
            if (!cur) { return fig; }
            return String(T.currencyAlign) === '2' ? fig + ' ' + cur : cur + ' ' + fig;
        };
        var NB = '[data-wpjp-bind]'; // generic preview parts (other forms) are filled by syncBound, not here
        var $p = {
            logo: $page.find('.wjportal-jf-plogo').not(NB), title: $page.find('.wjportal-jf-ptitle').not(NB), company: $page.find('.wjportal-jf-pcompany').not(NB),
            chips: $page.find('.wjportal-jf-pchips').not('.is-bound'), salary: $page.find('.wjportal-jf-psalary'), left: $page.find('.wjportal-jf-pleft')
        };
        var syncPreview = function () {
            if (!$p.title.length || !$('#title').length) { return; } // the job form only
            var title = $.trim($('#title').val() || '');
            $p.title.text(title || T.jobTitle).toggleClass('is-empty', title === '');
            if ($('#is_urgent1').is(':checked')) { $p.title.append($('<span class="wjportal-jf-purgent"></span>').text(T.urgent)); }
            // Visitor Add Job has no company list: the visitor types the company name in its own card.
            var company = $('select#companyid').length ? selText('companyid') : $.trim($page.find('.wjportal-jf-kind-vcompany #name').val() || '');
            var city = $.trim($page.find('.wjportal-jf-card').not('.wjportal-jf-kind-vcompany').find('.wjportal-form-row-city .wpjobportal-input-token-wpjobportal p').first().text()).split(',')[0];
            // The picked company's saved logo (map printed by addjob.php), else its initials.
            var logos = $p.logo.data('wpjpLogos') || {}, logo = logos[String($('#companyid').val() || '')];
            if (logo) {
                if ($p.logo.find('img').attr('src') !== logo) { $p.logo.empty().append($('<img alt="">').attr('src', logo)); }
                $p.logo.addClass('has-logo');
            } else {
                $p.logo.removeClass('has-logo').text(initials(company));
            }
            $p.company.text($.grep([company, city], function (x) { return x; }).join(' · '));
            $p.chips.empty();
            $.each([[selText('jobtype'), 'is-type'], [$wp.length && $wp.val() ? selText('workplace_type') : '', ''], [selText('jobcategory'), ''], [selText('careerlevel'), '']], function (i, c) {
                if (c[0]) { $('<span class="wjportal-jf-pchip"></span>').addClass(c[1]).text(c[0]).appendTo($p.chips); }
            });
            var type = $('#salarytype').val(), fig = '';
            if (type === '1') { fig = T.negotiable; }
            else if (type === '2' && money($('#salaryfixed').val())) { fig = withCurrency(money($('#salaryfixed').val())); }
            else if (type === '3') {
                var a = money($('#salarymin').val()), b = money($('#salarymax').val());
                if (a || b) { fig = withCurrency(a && b ? a + ' – ' + b : (a || b)); }
            }
            $p.salary.empty();
            if (fig) {
                $p.salary.text(fig);
                var per = type !== '1' ? selText('salaryduration') : '';
                if (per) { $p.salary.append(' ').append($('<span class="wjportal-jf-pper"></span>').text(per)); }
            }
            var d = $stop.length ? parseDate($stop.val(), dateFormat) : null, n = d ? daysFromToday(d) : -1;
            $p.left.text(n >= 0 ? fmt(n === 1 ? T.oneDayLeft : T.daysLeft, n) : '');
        };

        // ---------- Generic preview (other forms): [data-wpjp-bind="<field selector>"] shows that field ----------
        var syncBound = function () {
            $page.find(NB).each(function () {
                var $el = $(this), $all = findBySelector($el.attr('data-wpjp-bind')), $src = $all.first(), v = '';
                if ($all.length > 1 && $all.filter('input').length === $all.length) { // several text fields (e.g. First + Last name) read as one
                    v = $.trim($.map($all.get(), function (x) { return $.trim(x.value || ''); }).join(' ').replace(/\s+/g, ' '));
                } else if ($src.is('select')) {
                    var $o = $src.find('option:selected');
                    v = $o.length && $o.val() !== '' ? $.trim($o.text()) : '';
                } else if ($src.is('input, textarea')) {
                    v = $.trim($src.val() || '');
                } else {
                    v = $.trim($src.text());
                }
                if ($el.is('[data-wpjp-initials]')) { v = initials(v); }
                var empty = $el.attr('data-wpjp-empty') || '';
                $el.text(v || empty).toggleClass('is-empty', v === '').toggle(v !== '' || empty !== '');
            });
        };

        // ---------- Department form (board 11): preview + name counter ----------
        var $dName = $page.find('.wjportal-jf-pdname'), $dCompany = $page.find('.wjportal-jf-pdcompany');
        var syncDept = function () {
            if (!$dName.length) { return; }
            var n = $.trim($('#name').val() || '');
            $dName.text(n || T.deptName || '').toggleClass('is-empty', n === '');
            $dCompany.text(selText('companyid'));
        };
        $page.find('input.wjportal-jf-counted').each(function () {
            var $in = $(this), max = parseInt($in.attr('maxlength'), 10) || 0;
            var $c = $('<span class="wjportal-jf-count" aria-hidden="true"></span>');
            $in.wrap('<span class="wjportal-jf-countwrap"></span>').after($c);
            var up = function () { $c.text(String($in.val() || '').length + ' / ' + max); };
            $in.on('input change', up);
            up();
        });

        // ---------- Required count + sections done ----------
        var $req = $page.find('.wjportal-jf-req');
        var $bar = $page.find('.wjportal-jf-progress-bar');
        var $barTrack = $page.find('.wjportal-jf-progress-track');
        var $barTxt = $page.find('.wjportal-jf-progress-txt');
        var reqShowAll; // "+N more" was clicked: keep the whole Missing list open
        // 2.9.4 (11 Dec 2026): put a rebuilt list in only when it changed. Leaving a field fires "change" -> refresh, and a list
        // rebuilt under the mouse lost the click on its link (the owner had to click twice).
        function swapList($live, $built) {
            if ($live.html() !== $built.html()) { $live.empty().append($built.contents()); }
        }
        var refreshCounts = function () {
            var total = 0, done = 0, missing = [];
            if (reqShowAll === undefined) { reqShowAll = false; }
            var cardsDone = 0;
            $cards.each(function (ci) {
                var $card = $(this), cTotal = 0, cDone = 0, cAny = false;
                $card.find('.wjportal-form-row').each(function () {
                    var $row = $(this);
                    if ($row.css('display') === 'none') { return; }
                    var required = $row.children('.wjportal-form-title').find('.wpjp-ds-required').length > 0;
                    var filled = rowFilled($row);
                    if (filled) { cAny = true; }
                    if (required) {
                        total++; cTotal++;
                        if (filled) { done++; cDone++; } else { missing.push({ label: rowLabel($row), id: $card.attr('id'), row: $row }); }
                    }
                });
                var isDone = cTotal > 0 ? cDone === cTotal : cAny;
                $card.toggleClass('is-done', isDone);
                $pills.filter('[data-wpjp-sec="' + ci + '"]').toggleClass('is-done', isDone).toggleClass('is-todo', !isDone && cTotal > 0);
                if (isDone) { cardsDone++; }
            });
            $req.toggleClass('is-ok', missing.length === 0);
            var $reqB = $('<div></div>');
            if (total > 0) {
                $reqB.append($('<span class="wjportal-jf-req-line"></span>').text(missing.length === 0 ? fmt(T.reqAll, total) : fmt(T.reqSome, done, total)));
                if (missing.length && std) { // Standard: one line in the bottom bar (unchanged)
                    var $m = $('<span class="wjportal-jf-req-missing"></span>').text(T.missing + ' ');
                    $.each(missing, function (i, item) {
                        if (i) { $m.append(' · '); }
                        $('<a></a>').attr('href', '#' + item.id).text(item.label).data('row', item.row).appendTo($m);
                    });
                    $reqB.append($m);
                } else if (missing.length) { // 2.9.3 Elegant (owner A, 2 Dec): one field per line, 4 shown + "+N more"
                    var $ml = $('<div class="wjportal-jf-req-missing"></div>');
                    $('<span class="wjportal-jf-req-missing-tit"></span>').text(T.missing).appendTo($ml);
                    var $ul = $('<ul class="wjportal-jf-req-list"></ul>').appendTo($ml);
                    var limit = reqShowAll ? missing.length : 4;
                    $.each(missing, function (i, item) {
                        if (i >= limit) { return false; }
                        $('<li></li>').append($('<a></a>').attr({ href: '#' + item.id, title: item.label }).text(item.label).data('row', item.row)).appendTo($ul);
                    });
                    if (missing.length > limit) {
                        $('<button type="button" class="wjportal-jf-req-more"></button>').text(fmt(T.more || '+%s more', missing.length - limit)).appendTo($ml);
                    }
                    $reqB.append($ml);
                }
            }
            swapList($req, $reqB);
            var pct = $cards.length ? Math.round(cardsDone / $cards.length * 100) : 0;
            $bar.css('width', pct + '%');
            $barTrack.attr('aria-valuenow', cardsDone);
            $barTxt.text(fmt(T.sectionsDone, cardsDone, $cards.length)).toggleClass('is-ok', cardsDone === $cards.length);
        };

        var refreshTimer = null;
        function refresh() {
            clearTimeout(refreshTimer);
            refreshTimer = setTimeout(function () { refreshCounts(); syncPreview(); syncWords(); syncDept(); syncBound(); }, 60);
        }
        $form.on('input change', refresh);
        $(document).on('click', '.wpjobportal-input-delete-token-wpjobportal, [class*="wpjobportal-input-dropdown"] li', refresh);

        // ---------- Unsaved changes note ----------
        var $unsaved = $page.find('.wjportal-jf-unsaved');
        var watching = false;
        setTimeout(function () { watching = true; }, 800);
        var markDirty = function () { if (watching) { $unsaved.prop('hidden', false); } };
        $form.on('input change', markDirty);
        $(document).on('click', '.wpjobportal-input-delete-token-wpjobportal, [class*="wpjobportal-input-dropdown"] li', markDirty);
        $form.on('submit', function () { watching = false; });

        // TinyMCE editors arrive after this script: count and watch them too.
        var pageFont = $page.css('font-family');
        var hookEditor = function (ed) {
            if (!ed || ed.wpjpHooked) { return; }
            ed.wpjpHooked = true;
            var styleBody = function () {
                var body = ed.getBody && ed.getBody();
                if (body) { body.style.fontFamily = pageFont; body.style.fontSize = '15px'; body.style.lineHeight = '1.6'; body.style.color = '#12172b'; }
            };
            if (!std) { if (ed.initialized) { styleBody(); } else { ed.on('init', styleBody); } }
            ed.on('keyup change SetContent', function () { refresh(); });
            ed.on('keyup change', markDirty);
        };
        $(document).on('tinymce-editor-init', function (e, ed) { hookEditor(ed); refresh(); });
        if (window.tinymce && window.tinymce.editors) { $.each(window.tinymce.editors, function (i, ed) { hookEditor(ed); }); }

        // ---------- Active card + current pill ----------
        $page.on('focusin', '.wjportal-jf-card', function () {
            $cards.removeClass('is-active');
            $(this).addClass('is-active');
        });
        // space kept above a card when jumping to it = the card's scroll-margin-top (admin bar + section bar, from the CSS)
        var gapOf = function ($el) {
            var $card = $el.closest('.wjportal-jf-card');
            var g = parseInt(($card.length ? $card : $el).css('scroll-margin-top'), 10);
            return g > 0 ? g : 110;
        };
        var setCurrent = function () {
            var top = gapOf($cards.first()) + 10, cur = 0;
            $cards.each(function (i) { if (this.getBoundingClientRect().top - top <= 0) { cur = i; } });
            $pills.removeAttr('aria-current').removeClass('is-current').filter('[data-wpjp-sec="' + cur + '"]').addClass('is-current').attr('aria-current', 'true');
        };
        $(window).on('scroll resize', function () { window.requestAnimationFrame ? window.requestAnimationFrame(setCurrent) : setCurrent(); });
        $pills.on('click', function (e) {
            var $t = findByHash($(this).attr('href'));
            if (!$t.length) { return; }
            e.preventDefault();
            $('html, body').animate({ scrollTop: $t.offset().top - gapOf($t) }, 250);
            var $first = $t.find('input:not([type=hidden]):visible, select:visible, textarea:visible, .wjportal-jf-wpill').first();
            setTimeout(function () { $first.trigger('focus'); }, 280);
        });
        $req.on('click', 'a', function (e) {
            // 2.9.3: go to the missing FIELD (not only its card) and put the cursor in it
            var $row = $(this).data('row');
            if (!($row && $row.jquery)) { $row = null; } // only the row the list was built with, never a page string
            var $t = ($row && $row.length) ? $row : findByHash($(this).attr('href'));
            if (!$t.length) { return; }
            e.preventDefault();
            $('html, body').animate({ scrollTop: $t.offset().top - gapOf($t) }, 250);
            if ($row && $row.length) {
                var $f = $row.find('input:not([type=hidden]), select, textarea').filter(function () { return $(this).is(':visible') || /ufield_/.test(this.name || ''); }).first();
                if (!$f.length) { $f = $row.find('.chosen-container input, [tabindex]').first(); }
                setTimeout(function () { if ($f[0]) { try { $f[0].focus({ preventScroll: true }); } catch (err) { $f.trigger('focus'); } } }, 280);
            }
        });
        $req.on('click', '.wjportal-jf-req-more', function () { reqShowAll = true; refreshCounts(); });

        // ---------- A half-width field with nothing beside it takes the whole row (Elegant 3 Dec 2026; Standard too, owner A) ----------
        var markSolo = function () {
            $page.find('.wjportal-jf-fields').each(function () {
                var grid = this, $rows = $(grid).children('.wjportal-form-row');
                $rows.removeClass('wjportal-jf-solo');
                if ((window.getComputedStyle(grid).gridTemplateColumns || '').split(' ').length < 2) { return; }
                var full = grid.getBoundingClientRect().width, halves = [];
                $rows.each(function () {
                    if (!this.offsetParent) { return; } // hidden row
                    var r = this.getBoundingClientRect();
                    if (r.width < full * 0.75) { halves.push({ el: this, top: Math.round(r.top) }); }
                });
                $.each(halves, function (i, h) {
                    var paired = $.grep(halves, function (o) { return o.el !== h.el && Math.abs(o.top - h.top) < 2; }).length > 0;
                    if (!paired) { $(h.el).addClass('wjportal-jf-solo'); }
                });
            });
        };
        var soloTimer = null;
        $(window).on('resize', function () { clearTimeout(soloTimer); soloTimer = setTimeout(markSolo, 150); });
        $(document).on('change', '.wjportal-jf-fields select, .wjportal-jf-fields input', function () { clearTimeout(soloTimer); soloTimer = setTimeout(markSolo, 120); });
        markSolo();
        setTimeout(markSolo, 950);

        setCurrent();
        refreshCounts();
        syncPreview();
        syncWords();
        syncDept();
        syncBound();
        setTimeout(refresh, 900); // after the city token picker and the editors are ready
    });
})(jQuery);
