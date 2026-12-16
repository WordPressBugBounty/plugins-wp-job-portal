/**
 * 2.9.3 Multi Select picker (owner A, 2 Dec 2026) - one script for the admin and the site.
 *
 * A <select multiple> (custom field "Multi Select") is kept in the form, visually hidden, so it
 * still sends its values and the form checks still see it. In its place: a box that looks like a
 * field - the chosen options as chips (x removes one), else the placeholder (the empty first
 * option, e.g. "Select Job Multi Select") with an arrow. Clicking the box opens a list as wide as
 * the field; picking an option keeps the list open (several picks in one go); a click outside or
 * Esc closes it. Keys: Down/Up move in the list, Space/Enter pick, Esc closes.
 *
 * window.wpjpMultiSelect(select, { text: {...}, onChange: fn }) - builds one picker.
 * Words: window.wpjobportalMultiSelectText = { select, addMore, remove } (remove has %s).
 * The site builds every custom multi-select (name contains "ufield_") on load.
 */
(function ($) {
    'use strict';

    var X = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>';
    var uid = 0;

    function fmt(s, v) { return String(s || '').replace('%s', v); }

    function build(sel, opts) {
        var $sel = $(sel);
        if (!sel || !sel.multiple || $sel.data('wpjpMsel') || $sel.next('.chosen-container').length) { return; }
        opts = opts || {};
        var T = $.extend({ select: 'Select', addMore: '+ Add more', remove: 'Remove %s' }, window.wpjobportalMultiSelectText || {}, opts.text || {});
        var changed = typeof opts.onChange === 'function' ? opts.onChange : function () {};

        // the empty first option is the placeholder, not a choice
        var placeholder = '';
        $.each(sel.options, function (i, o) { if (o.value === '' && !placeholder) { placeholder = $.trim(o.text); } });
        placeholder = placeholder || T.select;

        $sel.data('wpjpMsel', 1).addClass('wpjp-msel-native').attr({ tabindex: '-1', 'aria-hidden': 'true' });
        var id = 'wpjp-msel-' + (++uid);
        var label = $.trim($('label').filter(function () { return this.htmlFor === sel.id; }).first().text()) || placeholder;

        var $wrap = $('<div class="wpjp-msel"></div>').insertAfter($sel);
        var $box = $('<div class="wpjp-msel-box"></div>').appendTo($wrap);
        var $chips = $('<span class="wpjp-msel-chips"></span>').appendTo($box);
        var $toggle = $('<button type="button" class="wpjp-msel-toggle" aria-haspopup="listbox" aria-expanded="false"></button>')
            .attr('aria-controls', id).appendTo($box);
        var $menu = $('<div class="wpjp-msel-menu" role="listbox" aria-multiselectable="true" hidden></div>')
            .attr({ id: id, 'aria-label': label }).appendTo($wrap);

        // the list (built once; only its ticks change, so a click never lands on a removed button)
        $.each(sel.options, function (i, o) {
            if (o.value === '') { return; }
            $('<button type="button" role="option" class="wpjp-msel-opt"></button>')
                .data('opt', o)
                .append('<span class="wpjp-msel-tick" aria-hidden="true"></span>', $('<span class="wpjp-msel-txt"></span>').text(o.text))
                .appendTo($menu);
        });

        function isOpen() { return !$menu.prop('hidden'); }
        // the form check (jquery.form-validator) runs on blur of the real select: run it again once the
        // field has been checked, so a pick clears "You have not answered all required fields"
        function recheck(force) {
            if (force || $sel.hasClass('error') || $sel.hasClass('valid')) { $sel.trigger('blur'); }
        }
        function open() {
            if (isOpen()) { return; }
            $menu.prop('hidden', false);
            $wrap.addClass('is-open');
            $toggle.attr('aria-expanded', 'true');
        }
        function close(focusBox) {
            if (!isOpen()) { return; }
            $menu.prop('hidden', true);
            $wrap.removeClass('is-open');
            $toggle.attr('aria-expanded', 'false');
            if (focusBox) { $toggle.trigger('focus'); }
            recheck(true); // leaving the field = blur, as for any other field
        }
        function draw() {
            var any = false;
            $chips.empty();
            $.each(sel.options, function (i, o) {
                if (!o.selected || o.value === '') { return; }
                any = true;
                var $c = $('<span class="wpjp-msel-chip"></span>').append($('<span class="wpjp-msel-chip-txt"></span>').text(o.text));
                $('<button type="button" class="wpjp-msel-x"></button>').attr('aria-label', fmt(T.remove, o.text)).html(X)
                    .on('click', function (e) {
                        e.stopPropagation();
                        o.selected = false;
                        $sel.trigger('change');
                        changed(sel);
                        draw();
                        recheck(false);
                        $toggle.trigger('focus');
                    }).appendTo($c);
                $chips.append($c);
            });
            $wrap.toggleClass('is-empty', !any);
            $toggle.text(any ? T.addMore : placeholder);
            $menu.children('.wpjp-msel-opt').each(function () {
                $(this).attr('aria-selected', $(this).data('opt').selected ? 'true' : 'false');
            });
        }

        // open / close: the whole box, not only the button
        $box.on('click', function (e) {
            if ($(e.target).closest('.wpjp-msel-x').length) { return; }
            if (isOpen()) { close(false); } else { open(); $menu.children('.wpjp-msel-opt').first().trigger('focus'); }
        });
        // pick: the list stays open
        $menu.on('click', '.wpjp-msel-opt', function (e) {
            e.stopPropagation();
            var o = $(this).data('opt');
            o.selected = !o.selected;
            $sel.trigger('change');
            changed(sel);
            draw();
            recheck(false);
        });
        $wrap.on('keydown', function (e) {
            var $opts = $menu.children('.wpjp-msel-opt'), i = $opts.index(document.activeElement);
            if (e.key === 'Escape' && isOpen()) { e.preventDefault(); close(true); }
            else if (e.key === 'ArrowDown') { e.preventDefault(); open(); $opts.eq(i < 0 ? 0 : Math.min(i + 1, $opts.length - 1)).trigger('focus'); }
            else if (e.key === 'ArrowUp' && i >= 0) { e.preventDefault(); if (i === 0) { $toggle.trigger('focus'); } else { $opts.eq(i - 1).trigger('focus'); } }
            else if (e.key === 'Tab' && isOpen() && i >= 0) { close(false); }
        });
        $(document).on('click', function (e) {
            if (isOpen() && document.contains(e.target) && !$.contains($wrap[0], e.target)) { close(false); }
        });
        // the label opens the picker (the real select is hidden)
        if (sel.id) {
            $('label').filter(function () { return this.htmlFor === sel.id; }).on('click', function (e) { e.preventDefault(); $toggle.trigger('focus'); });
        }
        // a script that changes the select (reset, edit form fill) - redraw
        $sel.on('change.wpjpMsel', function (e, own) { if (!own) { draw(); } });
        draw();
        return $wrap;
    }

    window.wpjpMultiSelect = build;

    // the site: every custom multi-select (the admin calls wpjpMultiSelect itself)
    $(function () {
        if (document.body.classList.contains('wp-admin')) { return; }
        $('select[multiple]').filter(function () { return /ufield_/.test(this.name || ''); }).each(function () { build(this); });
    });
})(jQuery);
