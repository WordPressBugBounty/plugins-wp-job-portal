/**
 * WP Job Portal 2.9.3 - Add / Edit Resume helpers (Elegant, mockup board 12).
 *
 * Works on the form the plugin already prints (cards come from resumeformlayout.php).
 * Nothing here changes what is posted: saved entries get a one-line summary with
 * Edit / Remove, and Remove / Undo call the form's own deleteThisSection() and
 * undoThisSection(); "Done" only closes the row (nothing is saved until Save Resume).
 */
(function ($) {
    'use strict';

    var T = window.wpjobportalResumeForm || {};

    function fmt(str) {
        var args = Array.prototype.slice.call(arguments, 1), i = 0;
        return String(str || '').replace(/%(\d+)\$s|%s/g, function (m, n) {
            return n ? args[parseInt(n, 10) - 1] : args[i++];
        });
    }
    function esc(str) {
        return String(str == null ? '' : str).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    var ICONS = {
        edit: '<path d="M4 20h4L19 9l-4-4L4 16z"></path><path d="M14 6l4 4"></path>',
        trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"></path>',
        check: '<path d="M5 12l5 5L20 7"></path>',
        undo: '<path d="M9 14L4 9l5-5"></path><path d="M4 9h11a5 5 0 0 1 0 10h-3"></path>',
        plus: '<path d="M12 5v14M5 12h14"></path>',
        x: '<path d="M6 6l12 12M18 6L6 18"></path>',
        eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle>',
        upload: '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"></path>',
        file: '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path><path d="M14 3v6h6"></path>',
        address: '<path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"></path><circle cx="12" cy="10" r="2.5"></circle>',
        institute: '<path d="M2 9l10-5 10 5-10 5z"></path><path d="M6 11v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"></path>',
        employer: '<path d="M4 21V4a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v17M15 9h4a1 1 0 0 1 1 1v11M3 21h18M8 7h3M8 11h3M8 15h3"></path>',
        language: '<circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"></path>',
        custom: '<path d="M4 6h16M4 12h16M4 18h10"></path>'
    };
    function icon(name, size) {
        return '<svg width="' + (size || 15) + '" height="' + (size || 15) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">' + (ICONS[name] || '') + '</svg>';
    }

    function labelOf($row) {
        var $t = $row.find('.wjportal-form-title, .resumefieldtitle').first().clone();
        $t.find('.wpjp-ds-required, .wpjp-ds-visually-hidden, .error-msg, font').remove();
        return $.trim($t.text()).replace(/\s*[:*]\s*$/, '');
    }
    function val($scope, field) {
        var $el = $scope.find('[name^="' + field + '"]').filter(function () { return this.type !== 'hidden'; }).first();
        if (!$el.length) { return ''; }
        if ($el.is('select')) { return $el.val() ? $.trim($el.find('option:selected').text()) : ''; }
        return $.trim($el.val() || '');
    }
    function cityOf($scope) {
        var $p = $scope.find('li.wpjobportal-input-token-wpjobportal p').first();
        if ($p.length) { return $.trim($p.text()); }
        var $li = $scope.find('li.wpjobportal-input-token-wpjobportal').first().clone();
        $li.find('span').remove();
        return $.trim($li.text());
    }
    function controlFilled(el) {
        var type = (el.type || '').toLowerCase();
        if (type === 'radio' || type === 'checkbox') {
            return $(el).closest('.wjportal-form-value, .resumefieldvalue, .wjportal-rf-cell').find('input[type="' + type + '"]:checked').length > 0;
        }
        if (/^(token-input-|wpjobportal-input-)/.test(el.id || '') ) { return true; }
        var v = $(el).val();
        if ($(el).hasClass('jstokeninputcity') || el.style.display === 'none') {
            return $.trim(v || '') !== '' || cityOf($(el).closest('.wjportal-form-value')) !== '';
        }
        return $.isArray(v) ? v.length > 0 : $.trim(v || '') !== '';
    }
    function live($el) { // not in a hidden entry and not removed
        return !$el.closest('.jssection_hide, .wjportal-rf-entry.is-removed').length;
    }

    // Security (2.9.6, 25 Dec 2026): a value read from the page (href, data-el) is never handed to $(): jQuery builds
    // a string that starts with "<" as HTML, and post content (any author) can carry these attributes.
    function findByHash(href) { // "#some-id" -> that element; anything else -> nothing
        href = String(href || '');
        var el = href.charAt(0) === '#' && href.length > 1 ? document.getElementById(href.slice(1)) : null;
        return el ? $(el) : $();
    }

    $(function () {
        var $page = $('.wjportal-main-up-wrapper.wjportal-resumeform-eleg, .wjportal-main-up-wrapper.wjportal-resumeform-std').first();
        var STD = $page.hasClass('wjportal-resumeform-std');
        if (!$page.length) { return; }
        var $form = $page.find('form#resumeform, form.wjportal-form').first();
        if (!$form.length) { return; }
        var $cards = $page.find('.wjportal-rf-card');
        var $pillBox = $page.find('.wjportal-jf-pills');

        // ---------- labels: "Photo:" -> "Photo" ----------
        $page.find('.wjportal-rf-card .wjportal-form-title').each(function () {
            var n = this.lastChild;
            if (n && n.nodeType === 3) { n.nodeValue = n.nodeValue.replace(/\s*:\s*$/, ''); }
        });

        // ---------- long fields (map, text areas, editors, tick / radio groups) take the full row ----------
        function markWide($rows) {
            $rows.each(function () {
                if ($(this).find('.wjportal-form-map, textarea, .wp-editor-wrap, input[type="checkbox"], input[type="radio"]').length) {
                    $(this).addClass('wjportal-rf-wide');
                }
                // a "from" date starts a new row, so From | To sit side by side (board 12)
                if ($(this).find('input[name*="[fromdate]"], input[name*="[employer_from_date]"]').length) {
                    $(this).addClass('wjportal-rf-rowstart');
                }
            });
        }
        markWide($page.find('.wjportal-rf-cell'));
        // Tags / City boxes: core gives them a fixed 55px height with !important from a lower layer; let them grow from 44px.
        function freeTokenBoxes() {
            $page.find('.wjportal-rf-card ul.wpjobportal-input-list-wpjobportal').each(function () { this.style.setProperty('height', 'auto', 'important'); });
        }
        freeTokenBoxes();
        setTimeout(freeTokenBoxes, 600);
        $page.find('.wjportal-rf-cell').each(function () {
            if ($(this).children('.wjportal-form-row').length > 1) { $(this).addClass('wjportal-rf-multi'); }
        });

        // ---------- section pills ----------
        $cards.each(function (i) {
            var $c = $(this);
            $('<a class="wjportal-jf-pill"></a>').attr({ href: '#' + this.id, 'data-wpjp-sec': i })
                .append('<span class="wjportal-jf-pill-mark" aria-hidden="true"></span>')
                .append(document.createTextNode($.trim($c.find('.wjportal-jf-card-title').first().text())))
                .appendTo($pillBox);
        });
        if ($cards.length < 2) { $page.find('.wjportal-jf-nav').hide(); }
        var $pills = $pillBox.children();
        $pills.on('click', function (e) {
            var $t = findByHash($(this).attr('href'));
            if (!$t.length) { return; }
            e.preventDefault();
            $t[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            setCurrent($pills.index(this));
        });
        function setCurrent(i) {
            $pills.removeClass('is-current').eq(i).addClass('is-current');
            $cards.removeClass('is-active').eq(i).addClass('is-active');
        }
        $cards.on('focusin', function () { setCurrent($cards.index(this)); });
        if ('IntersectionObserver' in window) {
            var scrolled = false;
            $(window).one('scroll', function () { scrolled = true; });
            var io = new IntersectionObserver(function (list) {
                if (!scrolled) { return; }
                list.forEach(function (en) { if (en.isIntersecting) { $pills.removeClass('is-current').eq($cards.index(en.target)).addClass('is-current'); } });
            }, { rootMargin: '-35% 0px -60% 0px' });
            $cards.each(function () { io.observe(this); });
        }
        setCurrent(0);

        // ---------- Searchable as an option card ----------
        var $search = $page.find('.wjportal-rf-cell[data-wpjp-field="searchable"]');
        if ($search.length) {
            var $box = $search.find('.wjportal-searchable-wrp');
            var $help = $search.find('.wjportal-form-help-txt');
            var $opt = $('<div class="wjportal-rf-option"></div>');
            $opt.append('<span class="wjportal-rf-option-ico">' + icon('eye', 18) + '</span>');
            var $txt = $('<span class="wjportal-rf-option-txt"></span>').appendTo($opt);
            $txt.append($('<strong></strong>').text(labelOf($search.find('.wjportal-form-row').first())));
            $txt.append($('<span class="wjportal-rf-option-help"></span>').text($help.length ? $.trim($help.first().text()) : (T.searchableHelp || '')));
            $help.hide();
            $box.addClass('wjportal-rf-option-box');
            $opt.append($box);
            $search.find('.wjportal-form-row').first().addClass('wjportal-rf-option-row').prepend($opt);
            var syncOpt = function () { $opt.toggleClass('is-on', $box.find('input[type="checkbox"]').is(':checked')); };
            $box.on('change', 'input', syncOpt);
            $opt.on('click', function (e) {
                if ($(e.target).closest('input, label').length) { return; }
                var $cb = $box.find('input[type="checkbox"]').first();
                $cb.prop('checked', !$cb.prop('checked')).trigger('change');
            });
            syncOpt();
        }

        // ---------- Photo + Files boxes ----------
        var $photo = $page.find('.wjportal-rf-cell[data-wpjp-field="photo"] .wjportal-form-upload').first();
        if ($photo.length) {
            $photo.addClass('wjportal-rf-photo');
            $photo.prepend('<span class="wjportal-rf-avatar" aria-hidden="true"></span>');
            $photo.find('.wjportal-form-upload-btn').first().prepend(icon('upload', 15));
            var $ph = $photo.children('.wjportal-form-help-txt');
            if ($ph.length) {
                var bits = [];
                $ph.each(function () { bits.push($.trim($(this).text()).replace(/^\(|\)$/g, '')); });
                $ph.remove();
                $('<div class="wjportal-rf-photo-meta"></div>')
                    .append($('<span class="wjportal-form-help-txt"></span>').text(bits.join(' · ')))
                    .append($('<span class="wjportal-form-help-txt wjportal-rf-photo-none"></span>').text(T.photoNone || ''))
                    .appendTo($photo.find('.wjportal-form-upload-btn-wrp').first());
            }
        }
        var $files = $page.find('.wjportal-rf-cell[data-wpjp-field="resumefiles"] .wjportal-form-upload').first();
        if ($files.length) {
            $files.addClass('wjportal-rf-files');
            var $fh = $files.children('.wjportal-form-help-txt');
            var fbits = [];
            $fh.each(function () { fbits.push($.trim($(this).text()).replace(/^\(|\)$/g, '')); });
            if (T.maxFiles) { fbits.push(T.maxFiles); }
            $fh.remove();
            var $live = $files.find('.livefiles');
            var $info = $('<div class="wjportal-rf-files-info"></div>');
            $info.append($('<span class="wjportal-rf-files-none"></span>').text(T.noFiles || ''));
            $info.append($('<span class="wjportal-form-help-txt"></span>').text(fbits.join(' · ')));
            $files.prepend($info);
            $files.find('.clickablefiles').first().prepend(icon('file', 15));
            var syncFiles = function () { $files.toggleClass('has-files', $live.children().length > 0 || $.trim($('#resume-files-selected').text()) !== '' && $('#resumefiles').val() !== ''); };
            new MutationObserver(syncFiles).observe($live[0] || $files[0], { childList: true, subtree: true });
            syncFiles();
        }

        // ---------- saved entries: summary row + Edit / Remove ----------
        var KIND = { address: 'address', institute: 'institute', employer: 'employer', language: 'language' };
        function sectionKey($entry) {
            var m = String($entry.attr('class') || '').match(/jssection_(address|institute|employer|language|skills)_\d+/);
            return m ? m[1] : 'custom';
        }
        function range(a, b) { return a && b ? a + ' – ' + b : (a || b || ''); }
        function summary($entry) {
            var k = sectionKey($entry), title = '', meta = [], current = false;
            if (k === 'address') {
                var city = cityOf($entry);
                title = val($entry, 'sec_2[address]') || city.split(',')[0];
                if (city) { meta.push(city); }
            } else if (k === 'institute') {
                title = val($entry, 'sec_3[institute]');
                meta.push(val($entry, 'sec_3[institute_certificate_name]'), val($entry, 'sec_3[institute_study_area]'), range(val($entry, 'sec_3[fromdate]'), val($entry, 'sec_3[todate]')));
            } else if (k === 'employer') {
                title = val($entry, 'sec_4[employer]');
                var pos = val($entry, 'sec_4[employer_position]');
                if (pos) { title = title ? title + ' · ' + pos : pos; }
                current = $entry.find('[name^="sec_4[employer_current_status]"]').is(':checked');
                meta.push(val($entry, 'sec_4[employer_address]') || cityOf($entry), range(val($entry, 'sec_4[employer_from_date]'), current ? (T.present || '') : val($entry, 'sec_4[employer_to_date]')));
            } else if (k === 'language') {
                title = val($entry, 'sec_8[language]');
                // custom fields of the language (shown under the name when the section has them)
                $entry.find('input[type="text"], select, textarea').not('[name^="sec_8[language]"]').each(function () {
                    var v = $(this).is('select') ? ($(this).val() ? $(this).find('option:selected').map(function () { return $(this).text(); }).get().join(', ') : '') : $(this).val();
                    v = $.trim(v || '');
                    if (v && meta.length < 3) { meta.push(v); }
                });
            } else {
                $entry.find('input[type="text"], select, textarea').each(function () {
                    var v = $(this).is('select') ? ($(this).val() ? $(this).find('option:selected').text() : '') : $(this).val();
                    v = $.trim(v || '');
                    if (v) { if (!title) { title = v; } else if (meta.length < 3) { meta.push(v); } }
                });
            }
            meta = $.grep(meta, function (m) { return !!m; });
            if (!title) { title = $.trim($entry.children('.wjportal-resume-section-head').text()); }
            return { title: title, meta: meta.join(' · '), current: current, kind: k };
        }
        function paint($entry) {
            var s = summary($entry), $sum = $entry.children('.wjportal-rf-sum');
            if (s.kind === 'language' && $sum.hasClass('wjportal-rf-chip')) {
                $sum.find('.wjportal-rf-chip-txt').text(s.title);
                return;
            }
            $sum.find('.wjportal-rf-sum-title').text(s.title);
            $sum.find('.wjportal-rf-current').toggle(!!s.current);
            $sum.find('.wjportal-rf-sum-meta').text(s.meta).toggle(s.meta !== '');
            $entry.find('.wjportal-rf-editing-title').text(s.title);
        }
        function initEntry($entry, open) {
            if ($entry.hasClass('wjportal-rf-entry')) { return; }
            var k = sectionKey($entry);
            if (k === 'skills') { $entry.addClass('wjportal-rf-skills'); return; }
            $entry.addClass('wjportal-rf-entry wjportal-rf-entry-' + k);
            // the fields go in one box; the form's own head, undo and delete image stay where its functions look for them
            var $fields = $('<div class="wjportal-rf-entry-fields"></div>');
            $entry.children().not('.wjportal-resume-section-head, .jsundo, img.jsdeleteimage, input[type="hidden"]').appendTo($fields);
            markWide($fields.children('.wjportal-form-row'));
            $fields.prepend('<div class="wjportal-rf-editing"><span class="wjportal-rf-editing-title"></span><span class="wjportal-rf-editing-lbl">' + esc(T.editing) + '</span></div>');
            $fields.append('<div class="wjportal-rf-entry-actions"><button type="button" class="wjportal-rf-btn wjportal-rf-btn-remove">' + icon('trash', 14) + esc(T.remove) + '</button><button type="button" class="wjportal-rf-btn wjportal-rf-btn-done">' + icon('check', 14) + esc(T.done) + '</button></div>');
            var $sum;
            // 2.9.4 (11 Dec 2026): languages are name chips, but rows (like Employer) when the section has custom fields,
            // so those fields and their values can be seen
            if (k === 'language' && !$entry.closest('.wjportal-resume-section-wrp').hasClass('wjportal-rf-lang-rows')) {
                $sum = $('<div class="wjportal-rf-sum wjportal-rf-chip"><button type="button" class="wjportal-rf-chip-txt wjportal-rf-btn-edit"></button><button type="button" class="wjportal-rf-chip-x wjportal-rf-btn-remove">' + icon('x', 12) + '<span class="wpjp-ds-visually-hidden">' + esc(T.remove) + '</span></button></div>');
            } else {
                $sum = $('<div class="wjportal-rf-sum"><span class="wjportal-rf-sum-ico">' + icon(KIND[k] || 'custom', 18) + '</span><span class="wjportal-rf-sum-txt"><span class="wjportal-rf-sum-line"><span class="wjportal-rf-sum-title"></span><span class="wjportal-rf-current">' + esc(T.current) + '</span></span><span class="wjportal-rf-sum-meta"></span></span>'
                    + '<span class="wjportal-rf-sum-acts"><button type="button" class="wjportal-rf-btn wjportal-rf-btn-edit">' + icon('edit', 14) + esc(T.edit) + '</button><button type="button" class="wjportal-rf-btn wjportal-rf-btn-remove">' + icon('trash', 14) + esc(T.remove) + '</button></span></div>');
            }
            $sum.append('<span class="wjportal-rf-removed"><span>' + esc(T.removed) + '</span><button type="button" class="wjportal-rf-btn wjportal-rf-btn-undo">' + icon('undo', 14) + esc(T.undo) + '</button></span>');
            $entry.prepend($sum).append($fields);
            paint($entry);
            $entry.toggleClass('is-open', !!open);
        }
        function initSection($card) {
            var $lw = $card.find('#jssection_language');
            if ($lw.length && $lw.find('.wjportal-resume-section').first().find('.wjportal-form-row').length > 1) { $lw.addClass('wjportal-rf-lang-rows'); }
            $card.find('.wjportal-resume-section').each(function () {
                if (!$(this).hasClass('jssection_hide')) { initEntry($(this), false); }
            });
            var $wrap = $card.find('.wjportal-resume-section-wrp').first();
            if ($wrap.attr('id') === 'jssection_language' && !$wrap.hasClass('wjportal-rf-lang-rows')) { $wrap.addClass('wjportal-rf-chips'); }
            var $add = $card.find('.wjportal-resume-add-new-section-btn');
            $add.find('i.fa').remove();
            $add.prepend(icon('plus', 15)).attr({ role: 'button', tabindex: '0' });
            var kind = $card.attr('data-rf-kind');
            if (T.empty && T.empty[kind]) {
                $('<p class="wjportal-rf-empty"></p>').text(T.empty[kind]).insertAfter($wrap);
            }
        }
        $cards.filter(function () { return $(this).find('.jssectionwrapper').length > 0; }).each(function () { initSection($(this)); });

        $page.on('keydown', '.wjportal-resume-add-new-section-btn', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); this.click(); } // native click, so the capture listener below runs
        });
        // 2.9.4 (9 Dec): capture phase. "Add Skills" (one entry only) runs showResumeSection(), which REMOVES
        // its own button; a bubbling delegated handler then never matched, refresh() never ran and the
        // Skills box stayed hidden by .wjportal-rf-none. Capture runs before the button's inline onclick.
        $page[0] && $page[0].addEventListener('click', function (e) {
            var btn = e.target && e.target.closest ? e.target.closest('.wjportal-resume-add-new-section-btn') : null;
            if (!btn || !$page[0].contains(btn)) { return; }
            var $card = $(btn).closest('.wjportal-rf-card');
            setTimeout(function () { // after the form's own showResumeSection()
                $card.find('.wjportal-resume-section').each(function () {
                    var $e = $(this);
                    if (!$e.hasClass('jssection_hide') && !$e.hasClass('wjportal-rf-entry') && !$e.hasClass('wjportal-rf-skills')) {
                        initEntry($e, true);
                        $e.addClass('is-new');
                        var $first = $e.find('.wjportal-rf-entry-fields').find('input[type="text"]:visible, select:visible, textarea:visible').first();
                        if ($first.length) { $first.trigger('focus'); }
                    }
                });
                freeTokenBoxes();
                refresh();
                $card.find('.wjportal-rf-skills').not('.jssection_hide').find('textarea:visible').first().trigger('focus');
            }, 0);
        }, true);
        $page.on('click', '.wjportal-rf-btn-edit', function () {
            var $e = $(this).closest('.wjportal-rf-entry');
            $e.addClass('is-open');
            $e.find('.wjportal-rf-entry-fields').find('input[type="text"]:visible, select:visible, textarea:visible').first().trigger('focus');
        });
        $page.on('click', '.wjportal-rf-btn-done', function () {
            var $e = $(this).closest('.wjportal-rf-entry');
            paint($e);
            $e.removeClass('is-open');
            $e.find('.wjportal-rf-btn-edit').first().trigger('focus');
        });
        $page.on('click', '.wjportal-rf-btn-remove', function () {
            var $e = $(this).closest('.wjportal-rf-entry');
            var img = $e.children('img.jsdeleteimage')[0];
            if (img && typeof window.deleteThisSection === 'function') { window.deleteThisSection(img); }
            paint($e);
            $e.removeClass('is-open').addClass('is-removed');
            $e.find('.wjportal-rf-btn-undo').first().trigger('focus');
            refresh();
        });
        $page.on('click', '.wjportal-rf-btn-undo', function () {
            var $e = $(this).closest('.wjportal-rf-entry');
            var img = $e.children('.jsundo').find('img')[0];
            if (img && typeof window.undoThisSection === 'function') { window.undoThisSection(img); }
            $e.removeClass('is-removed');
            refresh();
        });

        // ---------- card done state, progress, required count, profile status, preview ----------
        function cardDone($card) {
            if ($card.find('.jssectionwrapper').length) {
                var n = 0;
                $card.find('.wjportal-resume-section').each(function () {
                    var $e = $(this);
                    if ($e.hasClass('jssection_hide') || $e.hasClass('is-removed')) { return; }
                    // 2.9.4 (11 Dec 2026): an entry counts when it was saved before (has an id) or one of its fields has a value;
                    // for Skills that is the text or any of its custom fields (same rule as getResumePercentage on My Resumes).
                    // Before, an opened empty entry counted, because its summary title falls back to the section heading ("Address 1").
                    if ($e.find('input[name*="[id]"]').val()) { n++; return; }
                    var has = false;
                    $e.find('input, select, textarea').each(function () {
                        var t = (this.type || '').toLowerCase();
                        if (t === 'button' || t === 'submit' || t === 'file' || /\[(id|deletethis)\]/.test(this.name || '')) { return; }
                        if (t === 'hidden' && !$(this).hasClass('jstokeninputcity')) { return; }
                        if (/^(token-input-|wpjobportal-input-)/.test(this.id || '')) { return; }
                        if (controlFilled(this)) { has = true; return false; }
                    });
                    if (has) { n++; }
                });
                return n > 0;
            }
            var any = false, ok = true;
            $card.find('input, select, textarea').each(function () {
                var type = (this.type || '').toLowerCase();
                if (type === 'hidden' || type === 'button' || type === 'submit' || type === 'file' || /^(token-input-|wpjobportal-input-)/.test(this.id || '')) { return; }
                if (!$(this).is(':visible') && !$(this).hasClass('jstokeninputcity') && !$(this).hasClass('chosen-select') && this.tagName !== 'SELECT') { return; }
                var filled = controlFilled(this);
                if (filled) { any = true; }
                if ((/required/.test($(this).attr('data-validation') || '') || ($(this).hasClass('required') && type !== 'checkbox' && type !== 'radio')) && !filled) { ok = false; }
            });
            if ($card.find('img.wjportal-form-image:visible').length || $card.find('.livefiles').children().length) { any = true; }
            return any && ok;
        }
        function requiredControls() {
            var list = [];
            $form.find('[data-validation*="required"], input.required:not([type="checkbox"]):not([type="radio"]):not([type="file"]), select.required').each(function () {
                var type = (this.type || '').toLowerCase();
                if (type === 'hidden' && !$(this).hasClass('jstokeninputcity')) { return; }
                if (!live($(this))) { return; }
                if (type === 'radio' || type === 'checkbox') {
                    var nm = this.name;
                    if ($.grep(list, function (o) { return o.el.name === nm; }).length) { return; }
                }
                var $row = $(this).closest('.wjportal-form-row, .resume-row-wrapper');
                list.push({ el: this, label: labelOf($row), filled: controlFilled(this) });
            });
            return list;
        }
        // 2.9.4 (11 Dec 2026): put a rebuilt list in only when it changed. Leaving a field fires "change" -> refresh, and a list
        // rebuilt under the mouse lost the click on its link (the owner had to click twice).
        function swapList($live, $built) {
            if ($live.html() !== $built.html()) { $live.empty().append($built.contents()); }
        }
        var reqShowAll = false; // "+N more" was clicked: keep the whole Missing list open
        $page.on('click', '.wjportal-jf-req-more', function () { reqShowAll = true; refresh(); });
        function refresh() {
            var done = 0, counted = 0, countedDone = 0, missingSecs = [];
            $cards.each(function (i) {
                var $c = $(this), d = cardDone($c);
                $c.toggleClass('is-done', d);
                $pills.eq(i).toggleClass('is-done', d);
                if (d) { done++; }
                if ($c.attr('data-rf-counted')) {
                    counted++;
                    if (d) { countedDone++; } else { missingSecs.push($c); }
                }
                var none = !$c.find('.wjportal-resume-section').filter(function () { return !$(this).hasClass('jssection_hide') && !$(this).hasClass('is-removed'); }).length;
                $c.find('.wjportal-rf-empty').toggle(none);
                $c.find('.jssectionwrapper').toggleClass('wjportal-rf-none', !$c.find('.wjportal-resume-section').not('.jssection_hide').length);
            });
            $page.find('.wjportal-jf-progress-bar').css('width', ($cards.length ? Math.round(done * 100 / $cards.length) : 0) + '%');
            $page.find('.wjportal-jf-progress-track').attr({ 'aria-valuemax': $cards.length, 'aria-valuenow': done });
            $page.find('.wjportal-jf-progress-txt').text(fmt(T.sectionsDone, done, $cards.length)).toggleClass('is-ok', done === $cards.length);

            // profile status = the plugin's own rule (getResumePercentage): 40% + an equal share of 60% per section with an entry
            var pct = counted ? Math.round(40 + 60 * countedDone / counted) : 100;
            var $ring = $page.find('.wjportal-rf-ring');
            $ring[0] && $ring[0].style.setProperty('--wjportal-rf-pct', pct);
            $ring.toggleClass('is-ok', pct >= 100).find('.wjportal-rf-ring-txt').text(pct + '%');
            $page.find('.wjportal-rf-pct').text(pct + '%').toggleClass('is-ok', pct >= 100);
            $page.find('.wjportal-rf-sbar').attr('aria-valuenow', pct).toggleClass('is-ok', pct >= 100).find('.wjportal-rf-sbar-fill').css('width', pct + '%');
            $page.find('.wjportal-rf-status-sub').text(pct >= 100 ? T.completed : fmt(T.pctDone, pct + '%')).toggleClass('is-ok', pct >= 100);
            var $missLive = $page.find('.wjportal-rf-missing'), $miss = $('<div></div>');
            if (missingSecs.length) {
                $miss.append(document.createTextNode((T.missing || '') + ' '));
                $.each(missingSecs, function (i, $c) {
                    if (i) { $miss.append(document.createTextNode(' · ')); }
                    $('<a></a>').attr('href', '#' + $c.attr('id')).text($.trim($c.find('.wjportal-jf-card-title').first().text())).appendTo($miss);
                });
                $missLive.prop('hidden', false);
            } else {
                $missLive.prop('hidden', true);
            }
            swapList($missLive, $miss);

            // required fields
            var req = requiredControls(), filled = $.grep(req, function (o) { return o.filled; });
            var $reqLive = $page.find('.wjportal-jf-req'), $req = $('<div></div>');
            if (req.length) {
                var ok = filled.length === req.length;
                $reqLive.toggleClass('is-ok', ok);
                $('<span class="wjportal-jf-req-line"></span>').text(ok ? fmt(T.reqAll, req.length) : fmt(T.reqSome, filled.length, req.length)).appendTo($req);
                if (!ok && !STD) { // 2.9.3 Elegant (owner A, 2 Dec): one field per line, 4 shown + "+N more", as on the other forms
                    var miss = $.grep(req, function (o) { return !o.filled; });
                    var $ml = $('<div class="wjportal-jf-req-missing"></div>');
                    $('<span class="wjportal-jf-req-missing-tit"></span>').text(T.missing || '').appendTo($ml);
                    var $ul = $('<ul class="wjportal-jf-req-list"></ul>').appendTo($ml);
                    var limit = reqShowAll ? miss.length : 4;
                    $.each(miss, function (i, o) {
                        if (i >= limit) { return false; }
                        $('<li></li>').append($('<a href="#"></a>').attr('title', o.label).text(o.label).data('el', o.el)).appendTo($ul);
                    });
                    if (miss.length > limit) {
                        $('<button type="button" class="wjportal-jf-req-more"></button>').text(fmt(T.more || '+%s more', miss.length - limit)).appendTo($ml);
                    }
                    $req.append($ml);
                } else if (!ok) {
                    var $m = $('<span class="wjportal-jf-req-missing"></span>').text((T.missing || '') + ' ');
                    var shown = 0;
                    $.each(req, function (i, o) {
                        if (o.filled || shown > 4) { return; }
                        if (shown) { $m.append(document.createTextNode(', ')); }
                        $('<a href="#"></a>').text(o.label).data('el', o.el).appendTo($m);
                        shown++;
                    });
                    $req.append($m);
                }
            }
            swapList($reqLive, $req);
            // phone / tablet bottom bar: one line "Profile 100% · Required fields: all 6 filled"
            var reqTxt = $reqLive.find('.wjportal-jf-req-line').text();
            $page.find('.wjportal-rf-barline').text($.grep([fmt(T.profilePct, pct + '%'), reqTxt], function (x) { return !!x; }).join(' · '))
                .toggleClass('is-ok', pct >= 100 && (!req.length || filled.length === req.length));
            preview();
        }
        $page.on('click', '.wjportal-jf-req-missing a', function (e) {
            e.preventDefault();
            var el = $(this).data('el');
            if (!el || !el.nodeType) { return; } // only the field the list was built with (a DOM node), never a page string
            var $entry = $(el).closest('.wjportal-rf-entry');
            if ($entry.length) { $entry.addClass('is-open'); }
            var $vis = $(el).is(':visible') ? $(el) : $(el).closest('.wjportal-form-value').find('input:visible, select:visible, textarea:visible').first();
            ($vis.length ? $vis : $(el)).trigger('focus');
            if ($vis[0]) { $vis[0].scrollIntoView({ behavior: 'smooth', block: 'center' }); }
        });
        $page.on('click', '.wjportal-rf-missing a', function (e) {
            var $t = findByHash($(this).attr('href'));
            if ($t.length) { e.preventDefault(); $t[0].scrollIntoView({ behavior: 'smooth', block: 'start' }); }
        });

        function initials() {
            var f = $.trim($('#first_name').val() || ''), l = $.trim($('#last_name').val() || '');
            var s = (f.charAt(0) + l.charAt(0)) || $.trim($('#application_title').val() || '').charAt(0);
            return s.toUpperCase();
        }
        function photoSrc() {
            var $img = $('#rs_photo');
            return $img.length && $img.closest('.wjportal-form-image-wrp').is(':visible') ? $img.attr('src') : '';
        }
        function preview() {
            var ini = initials(), src = photoSrc();
            $page.find('.wjportal-rf-avatar').text(STD ? '' : ini).toggle(!src);
            $page.find('.wjportal-rf-photo-none').toggle(!src); // 2.9.4: "No photo" only while there is none
            var $av = $page.find('.wjportal-rf-pavatar').empty();
            if (src) { $('<img alt="">').attr('src', src).appendTo($av); } else { $av.text(ini); }
            var title = $.trim($('#application_title').val() || '');
            $page.find('.wjportal-jf-ptitle').text(title || T.appTitle || '').toggleClass('is-empty', !title);
            var name = $.trim(($.trim($('#first_name').val() || '') + ' ' + $.trim($('#last_name').val() || '')));
            var city = '';
            $page.find('.wjportal-rf-entry-address').each(function () {
                if (!city && !$(this).hasClass('is-removed')) { city = cityOf($(this)).split(',')[0]; }
            });
            $page.find('.wjportal-jf-pcompany').text($.grep([name, city], function (x) { return !!x; }).join(' · '));
            var $chips = $page.find('.wjportal-jf-pchips').empty();
            var jt = $('#jobtype'), cat = $('#job_category');
            if (jt.val()) { $('<span class="wjportal-jf-pchip is-type"></span>').text($.trim(jt.find('option:selected').text())).appendTo($chips); }
            if (cat.val()) { $('<span class="wjportal-jf-pchip"></span>').text($.trim(cat.find('option:selected').text())).appendTo($chips); }
            var sal = $.trim($('#salaryfixed').val() || '');
            $page.find('.wjportal-jf-psalary').text(sal);
            $page.find('.wjportal-jf-pfoot').toggle(sal !== '');
        }

        // ---------- phone / tablet: Save + Cancel in a bar fixed to the bottom; the status ring + missing links go to their own card ----------
        var $saveCard = STD ? $() : $page.find('.wjportal-jf-savecard').first();
        var $statusCard = $('<div class="wjportal-rf-statuscard"></div>').insertAfter($saveCard);
        if (!STD) { $('body').addClass('wjportal-rf-bar-page'); } // room under the page for the bar (CSS, phone / tablet only)
        $saveCard.prepend('<div class="wjportal-rf-barline" aria-hidden="true"></div>');
        var mq = !STD && window.matchMedia ? window.matchMedia('(max-width: 1024px)') : null;
        function placeStatus() {
            var $bits = $page.find('.wjportal-rf-status, .wjportal-rf-missing');
            if (mq && mq.matches) { $statusCard.append($bits); } else { $saveCard.prepend($bits); }
        }
        if (mq) {
            placeStatus();
            if (mq.addEventListener) { mq.addEventListener('change', placeStatus); } else if (mq.addListener) { mq.addListener(placeStatus); }
        }

        // ---------- unsaved note ----------
        var dirty = false;
        $form.on('input change', 'input, select, textarea', function () {
            if (!dirty) { dirty = true; $page.find('.wjportal-jf-unsaved').prop('hidden', false); }
            refresh();
        });
        $form.on('click', '.wjportal-form-upload-file-close, #wjportal-form-delete-image', function () { setTimeout(refresh, 50); });
        $form.on('change', 'input.photo', function () { setTimeout(refresh, 400); }); // 2.9.4: the new photo is drawn after the file is read
        $(document).on('click', '.wpjobportal-input-delete-token-wpjobportal, .wpjobportal-input-dropdown-wpjobportal li', function () { setTimeout(refresh, 50); });

        refresh();
        setTimeout(refresh, 600); // after the city pickers have drawn their saved tokens
    });
})(jQuery);
