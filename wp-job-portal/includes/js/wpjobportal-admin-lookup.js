/* WP Job Portal short lists (2026-11 design): status tabs, row menus, reorder with Undo,
   Add/Edit side panel, and the colour helper on the job type form. ES5 + jQuery. */
(function ($) {
    'use strict';

    function store(key, value) {
        try {
            if (value === undefined) {
                var v = window.sessionStorage.getItem(key);
                window.sessionStorage.removeItem(key);
                return v;
            }
            window.sessionStorage.setItem(key, value);
        } catch (err) {}
        return null;
    }

    /* ---------- The list ---------- */
    $(function () {
        var $list = $('.wjsl');
        if (!$list.length) {
            return;
        }
        var $filters = $list.find('form.wjsl-filters');
        var $form = $list.find('form.wjpl-bulkform');
        var $body = $list.find('.wjsl-table tbody');

        // A message carried over from a save in the side panel. Only the main window reads it:
        // the list that loads inside the panel after a save runs this file too, and reading
        // it there used the message up just before the main window reloaded to show it.
        var flash = window.top === window.self ? store('wjsl_flash') : null;
        if (flash) {
            try {
                JSON.parse(flash).forEach(function (m) {
                    $('<div class="frontend wjpl-flash"></div>').addClass(m.error ? 'error' : 'updated').append($('<p></p>').text(m.text)).prependTo('#wpjobportaladmin-data');
                });
            } catch (err) {}
        }

        // Status tabs post the filter form (the module keeps the filter, as before).
        $list.on('click', '.wjsl-tab', function () {
            $filters.find('input[name="status"]').val(String($(this).data('status')));
            $filters.trigger('submit');
        });

        // Switch: show the new state at once; the page reloads with the result.
        $list.on('click', 'a.wjsl-switch', function () {
            var on = !$(this).hasClass('is-on');
            $(this).toggleClass('is-on', on).attr('aria-checked', on ? 'true' : 'false');
        });

        // Row ⋯ menus
        function closeMenus(except) {
            $list.find('.wjsl-menu').not(except || []).prop('hidden', true).each(function () {
                $('[aria-controls="' + this.id + '"]').attr('aria-expanded', 'false');
            });
        }
        $list.on('click', '.wjsl-more', function (e) {
            e.stopPropagation();
            var $menu = $('#' + $(this).attr('aria-controls'));
            var open = $menu.prop('hidden');
            closeMenus($menu);
            // No "Move up" on the first row, no "Move down" on the last (rows can move, so checked on each open).
            var $tr = $(this).closest('tr');
            $menu.find('[data-wjsl-move="up"]').prop('hidden', !$tr.prev('tr').length);
            $menu.find('[data-wjsl-move="down"]').prop('hidden', !$tr.next('tr').length);
            $menu.prop('hidden', !open);
            $(this).attr('aria-expanded', open ? 'true' : 'false');
            if (open) {
                // The table box scrolls sideways, which would cut the menu off, so place it on the screen next to the button.
                // The list is a size container, so "fixed" is measured from it, not the screen: measure at 0/0 and shift from there.
                var b = this.getBoundingClientRect();
                $menu.addClass('is-fixed').css({ top: 0, right: 0 });
                var r0 = $menu[0].getBoundingClientRect(), h = r0.height;
                var up = b.bottom + 4 + h > window.innerHeight - 8 && b.top - 4 - h > 8;
                $menu.css({
                    top: Math.round((up ? b.top - 4 - h : b.bottom + 4) - r0.top) + 'px',
                    right: Math.round(r0.right - b.right) + 'px'
                });
                $menu.find('a, button').first().trigger('focus');
            }
        });
        // A placed menu would drift away from its button, so close it when anything scrolls or the window resizes.
        document.addEventListener('scroll', function () { closeMenus(); }, true);
        $(window).on('resize', function () { closeMenus(); });
        $(document).on('click', function (e) {
            if (!$(e.target).closest('.wjsl-menu').length) {
                closeMenus();
            }
        });
        $list.on('keydown', '.wjsl-menu', function (e) {
            var $items = $(this).find('a, button'), at = $items.index(document.activeElement);
            if (e.key === 'Escape') {
                closeMenus();
                $('[aria-controls="' + this.id + '"]').trigger('focus');
            } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                $items.eq((at + (e.key === 'ArrowDown' ? 1 : $items.length - 1)) % $items.length).trigger('focus');
            }
        });

        // Order: drag, or Move up / Move down; nothing is saved until Save order.
        var original = $body.children('tr').map(function () { return this.id; }).get();
        function orderChanged() {
            var now = $body.children('tr').map(function () { return this.id; }).get();
            var changed = now.join() !== original.join();
            $list.find('.wjsl-unsaved').prop('hidden', !changed);
            $form.find('input[name="fields_ordering_new"]').val(now.map(function (id) { return 'id[]=' + id.replace('id_', ''); }).join('&'));
        }
        if ($body.length && $list.find('.wjsl-grip').length && $.fn.sortable) {
            $body.sortable({ handle: '.wjsl-grip', axis: 'y', helper: function (e, tr) {
                var $cells = tr.children(), $helper = tr.clone();
                $helper.children().each(function (i) { $(this).width($cells.eq(i).width()); });
                return $helper;
            }, update: function (e, ui) {
                ui.item.addClass('wjsl-moved');
                orderChanged();
            } });
        }
        $list.on('click', '[data-wjsl-move]', function () {
            var $tr = $(this).closest('tr');
            if ($(this).data('wjsl-move') === 'up') {
                $tr.prev('tr').before($tr);
            } else {
                $tr.next('tr').after($tr);
            }
            $tr.addClass('wjsl-moved');
            closeMenus();
            orderChanged();
            $tr.find('.wjsl-more').trigger('focus');
        });
        $list.on('click', '[data-wjsl-undo]', function () {
            original.forEach(function (id) { $body.append(document.getElementById(id)); });
            $body.children('tr').removeClass('wjsl-moved');
            orderChanged();
        });
        $list.on('click', '[data-wjpl-saveorder]', function () {
            $form.find('input[name="task"]').val('saveordering');
            $form.trigger('submit');
        });

        /* Side panel: the module's own Add/Edit form page, shown in an iframe. */
        // The list is a size container, which would hold a fixed panel inside it; the panel
        // goes just outside, so it spans the window's height as in the design.
        var $panel = $list.find('.wjsl-panel');
        $panel.appendTo($list.closest('#wpjobportaladmin-wrapper').length ? $list.closest('#wpjobportaladmin-wrapper') : document.body);
        var text = $list.data('panel') || {};
        var formLayout = String($list.data('form') || '');
        var opener = null;
        function closePanel() {
            $panel.prop('hidden', true).find('.wjsl-panel-body iframe').remove();
            if (opener) {
                $(opener).trigger('focus');
                opener = null;
            }
        }
        function openPanel(url, isEdit, from) {
            opener = from || null;
            var $bodyBox = $panel.find('.wjsl-panel-body');
            $bodyBox.find('iframe').remove();
            $bodyBox.removeClass('is-ready');
            $panel.find('#wjsl-panel-title').text(isEdit ? text.edit : text.add);
            $panel.find('.wjsl-panel-sub').text(text.sub || '');
            var $frame = $('<iframe></iframe>').attr({ title: isEdit ? text.edit : text.add, src: url + (url.indexOf('?') === -1 ? '?' : '&') + 'wjpl_panel=1' });
            $frame.on('load', function () {
                var win = this.contentWindow, doc;
                try { doc = win.document; } catch (err) { return; }
                if (String(win.location.search).indexOf('wjpl_panel=1') === -1) {
                    // Keep the placeholder while the list reloads (the list is never shown in the panel).
                    // The form was sent: show the list again, with the module's message.
                    var msgs = [];
                    $(doc).find('div.frontend').each(function () {
                        var t = $.trim($(this).text());
                        if (t) { msgs.push({ text: t, error: $(this).hasClass('error') }); }
                    });
                    if (msgs.length) { store('wjsl_flash', JSON.stringify(msgs)); }
                    window.location.href = win.location.href;
                    return;
                }
                // While the form is sent, the placeholder shows (not the half-loaded next page).
                $(doc).on('submit', 'form', function (e) {
                    // Only when the form really goes (a missing required field stops it).
                    setTimeout(function () { if (!e.isDefaultPrevented()) { $bodyBox.removeClass('is-ready'); } }, 0);
                });
                // Cancel closes the panel instead of loading the list inside it.
                $(doc).on('click', '#form-cancel-button, .wpjobportal-form-cancel-btn', function (e) {
                    e.preventDefault();
                    closePanel();
                });
                $(doc).on('keydown', function (e) { if (e.key === 'Escape') { closePanel(); } });
                // Edit: what uses this item, with a link to them (as in the design).
                if (isEdit && text.uses && from) {
                    var $row = $(from).closest('tr'), used = $.trim($row.find('.wjsl-usetext').text()).replace(/\s+/g, ' ');
                    var link = $row.find('.wjsl-usetext a').first().attr('href');
                    var $line = $('<div class="wpjobportal-form-wrapper wjsl-usedline"></div>', doc)
                        .append('<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8h18v12H3zM8 8V5a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v3"/></svg>')
                        .append($('<span class="wjsl-usedline-t"></span>', doc).text(used ? text.uses.replace('%s', used) : text.unused));
                    if (used && link) {
                        $line.append($('<a target="_top"></a>', doc).attr('href', link).text(text.see));
                    }
                    var $grid = $(doc).find('.wjpl-fgrid').first();
                    if ($grid.length) { $grid.append($line); }
                }
                // Button wording as in the design.
                var save = doc.querySelector('.wjpl-form-acts #save');
                if (save && (isEdit ? text.save : text.create)) { save.value = isEdit ? text.save : text.create; }
                $bodyBox.addClass('is-ready');
                var first = doc.querySelector('.wjpl-form input[type="text"], .wjpl-form select, .wjpl-form textarea');
                if (first) { try { first.focus(); } catch (err) {} }
            });
            $bodyBox.append($frame);
            $panel.prop('hidden', false);
            $panel.find('.wjsl-panel-x').trigger('focus');
        }
        function isFormLink(a) {
            return formLayout !== '' && a.href && a.href.indexOf('wpjobportallt=' + formLayout) !== -1;
        }
        $list.on('click', 'a[data-wjsl-edit], .wjpl-head a, .wjpl-empty a', function (e) {
            if (e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1 || !isFormLink(this)) {
                return;
            }
            e.preventDefault();
            openPanel(this.href, this.href.indexOf('wpjobportalid=') !== -1, this);
        });
        $panel.on('click', '.wjsl-panel-x', closePanel);
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape' && !$panel.prop('hidden') && !$('dialog[open]').length) {
                closePanel();
            }
        });
    });

    /* ---------- Yes / No radios as switches (short forms: Published, Default …) ---------- */
    $(function () {
        $('.wjpl-form-simple .wpjobportal-form-value').each(function () {
            var $radios = $(this).find('input[type="radio"]');
            var $yes = $radios.filter('[value="1"]'), $no = $radios.filter('[value="0"]');
            if ($radios.length !== 2 || !$yes.length || !$no.length) {
                return;
            }
            var label = $.trim($(this).siblings('.wpjobportal-form-title').text()).replace(/\s*\*$/, '');
            var name = String($yes.attr('name') || ''), tt = window.wpjobportalLookupText || {};
            var hint = /default/.test(name) ? (tt.defaultHint || '') : (/^(isactive|status|enabled)$/.test(name) ? (tt.publishedHint || '') : '');
            var $text = $('<span class="wjsl-fs-text"></span>').append($('<b></b>').text(label));
            if (hint) { $text.append($('<small></small>').text(hint)); }
            var $sw = $('<button type="button" class="wjsl-fswitch" role="switch"></button>')
                .append('<span class="wjsl-track"><span class="wjsl-knob"></span></span>')
                .append($text);
            $(this).closest('.wpjobportal-form-wrapper').addClass('wjsl-has-switch');
            function sync() { $sw.attr('aria-checked', $yes.prop('checked') ? 'true' : 'false'); }
            $sw.on('click', function () {
                var on = !$yes.prop('checked');
                (on ? $yes : $no).prop('checked', true).trigger('change');
                sync();
            });
            $radios.on('change', sync);
            // The radios stay in the form (and keep posting the value), out of sight.
            $(this).children().addClass('wjsl-radios-hidden');
            $(this).prepend($sw);
            sync();
        });
    });

    /* ---------- Colour field (job type form, on its page and in the panel) ---------- */
    $(function () {
        var $input = $('.wjpl-form input#color');
        if (!$input.length) {
            return;
        }
        var swatches = ['#1d4ed8', '#0e7490', '#047857', '#15803d', '#b45309', '#b91c1c', '#be185d', '#6d28d9', '#4f46e5', '#475569'];
        var t = window.wpjobportalLookupText || {};
        var $title = $('.wjpl-form input#title');
        var $value = $input.closest('.wpjobportal-form-value');
        var $field = $input.closest('.wpjobportal-form-wrapper').addClass('wjsl-colour-field');
        // As in the design: swatches first, then a small code box with the colour in it.
        var $sw = $('<div class="wjsl-swatches" role="radiogroup"></div>').attr('aria-label', t.colours || 'Colours');
        swatches.forEach(function (hex) {
            $('<button type="button" class="wjsl-swatch" role="radio"></button>').attr({ 'aria-label': hex, 'aria-checked': 'false', 'data-hex': hex }).css('background', hex).appendTo($sw);
        });
        $value.prepend($sw);
        $input.wrap('<span class="wjsl-hex"></span>');
        var $chip = $('<span class="wjsl-hex-chip" aria-hidden="true"></span>').insertBefore($input);
        // "How it looks on the site" is its own block under the colour.
        var $badge = $('<span class="wjsl-badge"></span>');
        var $warn = $('<div class="wjsl-contrast" role="status" hidden></div>')
            .append('<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l10 18H2zM12 10v4M12 17.5h.01"/></svg>')
            .append($('<span></span>').text(t.contrast || 'White text is hard to read on this colour. Pick a darker one so every visitor can read it.'));
        var $preview = $('<div class="wjsl-preview"></div>')
            .append($('<div class="wjsl-preview-h"></div>').text(t.preview || 'How it looks on the site'))
            .append($('<div class="wjsl-preview-row"></div>').append($badge).append($('<span></span>').text(t.where || 'on job cards and the job page')))
            .append($warn);
        $('<div class="wpjobportal-form-wrapper wjsl-preview-wrap"></div>').append($preview).insertAfter($field);

        function lum(hex) {
            var m = /^#?([0-9a-f]{6}|[0-9a-f]{3})$/i.exec($.trim(hex));
            if (!m) { return null; }
            var h = m[1].length === 3 ? m[1].replace(/(.)/g, '$1$1') : m[1];
            return [0, 2, 4].map(function (i) {
                var c = parseInt(h.substr(i, 2), 16) / 255;
                return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
            }).reduce(function (sum, c, i) { return sum + c * [0.2126, 0.7152, 0.0722][i]; }, 0);
        }
        function refresh() {
            var hex = $.trim(String($input.val() || '')), l = lum(hex);
            var shown = l === null ? '#9ca3af' : (hex.charAt(0) === '#' ? hex : '#' + hex);
            $badge.text($.trim(String($title.val() || '')) || (t.sample || 'Full-Time')).css('background', shown);
            $chip.css('background', shown);
            $warn.prop('hidden', l === null || (1.05 / (l + 0.05)) >= 4.5);
            $sw.children().each(function () {
                $(this).attr('aria-checked', String($(this).data('hex')).toLowerCase() === hex.toLowerCase() ? 'true' : 'false');
            });
        }
        $sw.on('click', '.wjsl-swatch', function () {
            $input.val($(this).data('hex')).trigger('change');
            refresh();
        });
        $input.add($title).on('input change keyup', refresh);
        // The old colour picker sets the value without an event.
        $(document).on('mouseup', function () { setTimeout(refresh, 0); });
        refresh();
    });
})(jQuery);
