/* WP Job Portal admin lists (design 4): select all, bulk bar, row actions that post the bulk form, delete dialog. */
(function ($) {
    'use strict';

    // Frame A: notices from WordPress and other plugins are moved into the bell by the menu script.

    $(function () {
        var $list = $('.wjpl');
        if (!$list.length) {
            return;
        }
        var $form = $list.find('form.wjpl-bulkform');
        var $picks = function () { return $form.find('input.wjpl-pick'); };

        // Filters and sort reload the list as soon as they change. Empty fields stay
        // out of the address, so a filtered list has a short link.
        $list.on('submit', 'form.wjpl-filters', function () {
            $(this).find(':input[name]').filter(function () { return this.value === ''; }).prop('disabled', true);
        });
        $list.on('change', '[data-wjpl-autosubmit]', function () {
            $(this.form).trigger('submit');
        });

        function refresh() {
            var n = $picks().filter(':checked').length;
            $picks().each(function () {
                $(this).closest('tr').toggleClass('picked', this.checked);
            });
            $list.find('.wjpl-selbar').prop('hidden', n === 0);
            $list.find('.wjpl-tb1').prop('hidden', n > 0);
            $list.find('.wjpl-selcount').text(n);
            var $all = $list.find('input.wjpl-all');
            $all.prop('checked', n > 0 && n === $picks().length);
            $all.prop('indeterminate', n > 0 && n < $picks().length);
        }

        $list.on('change', 'input.wjpl-all', function () {
            $picks().prop('checked', this.checked);
            refresh();
        });
        $list.on('change', 'input.wjpl-pick', refresh);
        $list.on('click', '.wjpl-clear', function () {
            $picks().prop('checked', false);
            refresh();
        });

        function submit(op, ids) {
            if (ids) {
                $picks().each(function () {
                    this.checked = ids.indexOf(this.value) !== -1;
                });
            }
            $form.find('input[name="bulkop"]').val(op);
            // A list whose actions are separate tasks names them on the form (data-task-approve="approve").
            var task = $form.data('task-' + op);
            if (task) {
                $form.find('input[name="task"]').val(task);
            }
            $form.trigger('submit');
        }

        var dialog = document.getElementById('wjpl-delete');
        var pendingIds = null;
        function askDelete(ids) {
            pendingIds = ids;
            var n = ids ? ids.length : $picks().filter(':checked').length;
            if (!dialog || typeof dialog.showModal !== 'function') {
                if (window.confirm($list.data('delete-confirm'))) {
                    submit('delete', ids);
                }
                return;
            }
            $(dialog).find('.wjpl-dlg-n').text(n);
            $(dialog).find('input[name="wjpl-deleteall"]').prop('checked', false);
            dialog.showModal();
        }

        $list.on('click', '[data-wjpl-bulk]', function () {
            var op = $(this).data('wjpl-bulk');
            if (op === 'delete') {
                askDelete(null);
            } else {
                submit(op, null);
            }
        });
        $list.on('click', '[data-wjpl-row]', function (e) {
            e.preventDefault();
            var op = $(this).data('wjpl-row');
            var ids = [String($(this).data('id'))];
            if (op === 'delete') {
                askDelete(ids);
            } else {
                submit(op, ids);
            }
        });

        if (dialog) {
            $(dialog).on('click', '.wjpl-dlg-cancel', function () {
                dialog.close();
            });
            $(dialog).on('click', '.wjpl-dlg-ok', function () {
                $form.find('input[name="deleteall"]').val($(dialog).find('input[name="wjpl-deleteall"]').is(':checked') ? '1' : '0');
                dialog.close();
                submit('delete', pendingIds);
            });
        }

        refresh();
    });
    // Firefox before 121 has no CSS :has(); these classes stand in for it (see wpjobportal-admin-list.css).
    $(function () {
        var $wrap = $('#wpjobportaladmin-wrapper'), $data = $('#wpjobportaladmin-data');
        if ($data.children('.wjpl-shell').length) { $data.addClass('wjpl-has-shell'); }
        $wrap.find('.wjpl-form .wpjobportal-form-wrapper').has('.wpjobportal-form-description').addClass('wjpl-has-desc');
        $wrap.find('form.wjpl-form-simple').parent().addClass('wjpl-cq');
        // Recruiting (add-on sheet uses :has()): checkbox labels in the rejection form, the chosen role card in the team form.
        $wrap.find('.wjp-rejection-form label').filter(function () { return $(this).children('input[type=checkbox]').length > 0; }).addClass('wjpl-has-cb');
        var roleMark = function () { $('.wjp-team-member-form .wjp-team-role').each(function () { $(this).toggleClass('wjpl-is-checked', $(this).find('input:checked').length > 0); }); };
        roleMark();
        $(document).on('change', '.wjp-team-member-form .wjp-team-role input', roleMark);
        // Dashboard cards holding a table clip it to their rounded corners (redesign sheet uses :has()).
        $('#wjp-dashboard-wrapper div.wjp-card').filter(function () { return $(this).children('.wjp-table-wrapper').length > 0; }).addClass('wjp-card-has-table');
        $wrap.find('form.wjpl-form-simple .wpjobportal-city-data-table-wrap').filter(function () { return !$(this).find('table').length; }).addClass('wjpl-is-empty');
        $wrap.find('.wjpl-form .wpjobportal-form-value').filter(function () { return $(this).children('#userpopup').length > 0; }).addClass('wjpl-has-userpopup');
        // Applicants page: messages and forms are written into the panel later, so re-check whenever its content changes.
        function aplCheck(panel) {
            var found = false;
            $(panel).children('div').each(function () {
                var next = this.nextElementSibling;
                if (!this.childNodes.length && next && next.tagName === 'DIV' && !next.childNodes.length) { found = true; }
            });
            $(panel).toggleClass('wjpl-apl-empty', found);
        }
        $('.wjpl .wjpl-apl-panel').each(function () {
            var panel = this;
            aplCheck(panel);
            if (window.MutationObserver) {
                new MutationObserver(function () { aplCheck(panel); }).observe(panel, { childList: true, subtree: true });
            }
        });
        $wrap.filter('.wjpl-page').find('.wpjobportal-templates-status-table td a').each(function () {
            var $img = $(this).children('img[src*="view-"]');
            if ($img.length) { $(this).addClass('wjpl-tgl').toggleClass('wjpl-tgl-on', /view-enable/.test(String($img.attr('src')))); }
        });
        function emailCards() {
            $wrap.find('.wjpl-form .wjportal-form-email-field-wrp').each(function () { $(this).toggleClass('is-checked', $(this).find('input:checked').length > 0); });
        }
        emailCards();
        $wrap.on('change', '.wjpl-form .wjportal-form-email-field-wrp input', emailCards);
    });
})(jQuery);

/*
 * Admin forms, 2026-11 form mockup (Edit job; the same parts on every form): required-fields
 * box and "unsaved changes" note in the side panel, dates shown in the site's date format,
 * multi-selects as chips, file fields as a drop area, the currency inside the salary boxes,
 * the visual editor in the page font. The fields and what they send are unchanged.
 */
(function ($) {
    'use strict';
    var T = window.wpjobportalFormText || {};
    var fmt = function (s) {
        var args = Array.prototype.slice.call(arguments, 1), n = 0;
        return String(s || '').replace(/%(\d)\$s|%s/g, function (m, i) { return args[i ? i - 1 : n++]; });
    };
    var svg = function (d, size, sw) {
        return '<svg width="' + size + '" height="' + size + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' + (sw || 2) + '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + d + '"></path></svg>';
    };
    var X = svg('M6 6l12 12M18 6L6 18', 12, 2.6);
    var edit = function (el) { $(el).closest('form').trigger('wjpl:edit'); };

    /* Required fields: N of M filled, the missing ones as links; "unsaved changes" note. */
    function requiredBox($form) {
        var $acts = $form.find('.wjpl-form-side .wjpl-form-acts').first();
        if (!$acts.length || !$form.find('.wjpl-form-main').length) { return; }
        var $box = $('<div class="wjpl-req-box" role="status" aria-live="polite"></div>').insertBefore($acts);
        var $note = $('<div class="wjpl-unsaved" role="status" hidden><span aria-hidden="true"></span>' + $('<i>').text(T.unsaved || '').html() + '</div>').insertBefore($acts);
        var tried = false;
        var rowOf = function (w) { var $r = $(w).closest('.wjpl-f'); return $r.length ? $r : $(w); };
        // Long forms mark a required field with .wpjp-ds-required; short forms with a plain "*".
        var isRequired = function ($w) {
            var $t = $w.children('.wpjobportal-form-title, .wjportal-form-title');
            if ($t.find('.wpjp-ds-required').length) { return true; }
            return $t.find('span, font').filter(function () { return $.trim($(this).text()) === '*'; }).length > 0;
        };
        var filled = function ($wrap) {
            var ok = false;
            // The owner picker (company form): the chosen user is a hidden "uid" outside the row; the row shows the name.
            if ($wrap.find('#username-div, #userpopup').length) {
                return !!$.trim($form.find('input[name="uid"]').val() || '') && $form.find('input[name="uid"]').val() !== '0';
            }
            if (window.tinymce && $wrap.find('.wp-editor-area').length) {
                var ed = window.tinymce.get($wrap.find('.wp-editor-area').attr('id'));
                if (ed && !ed.isHidden()) { return $.trim(ed.getContent({ format: 'text' })) !== ''; }
            }
            $wrap.find('.wpjobportal-form-value, .wjportal-form-value').find('input, select, textarea').each(function () {
                var t = (this.type || '').toLowerCase();
                if (t === 'button' || t === 'submit' || /_1$/.test(this.name || '')) { return; }
                if (t === 'radio' || t === 'checkbox') { if (this.checked) { ok = true; } return; }
                if (t === 'file') { if (this.value) { ok = true; } return; }
                if (t === 'hidden' && /_2$/.test(this.name || '')) {
                    if (this.value && $wrap.find('input[name="' + this.name.replace(/_2$/, '_1') + '"]').val() !== '1') { ok = true; }
                    return;
                }
                var v = $(this).val();
                if (v !== null && v !== undefined && $.trim(String(v)) !== '' && !(this.tagName === 'SELECT' && String(v) === '0' && !$(this).find('option[value="0"]').text())) { ok = true; }
            });
            return ok;
        };
        var update = function () {
            var req = [], miss = [];
            $form.find('.wjpl-form-main .wpjobportal-form-wrapper, .wjpl-form-main .wjportal-form-row').each(function () {
                var $w = $(this);
                if (!isRequired($w)) { return; }
                if ($w.hasClass('visible') || !$w.is(':visible') && !$w.closest('details:not([open])').length) { return; }
                var $row = rowOf(this);
                if (!$row.attr('id')) { $row.attr('id', 'wjpl-row-' + ($row.data('field') || 'r' + req.length)); }
                var $tt = $w.children('.wpjobportal-form-title, .wjportal-form-title').clone();
                $tt.find('.error-msg, .wpjp-ds-required, .wpjp-ds-visually-hidden').remove();
                var label = $.trim($tt.text()).replace(/\s*[*:]\s*$/, '').replace(/\s*:\s*$/, '');
                req.push(label);
                if (!filled($w)) { miss.push({ label: label, id: $row.attr('id') }); }
            });
            if (!req.length) { $box.prop('hidden', true); return; }
            $box.prop('hidden', false).toggleClass('is-ok', !miss.length).toggleClass('is-missing', !!miss.length).toggleClass('is-tried', tried && !!miss.length);
            if (!miss.length) {
                $box.html(svg('M9 12l2 2 4-4M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z', 18, 2.2) + '<span></span>').find('span').text(fmt(T.reqAll, req.length));
                return;
            }
            var $t = $('<div class="wjpl-req-t"></div>').text(fmt(T.reqSome, req.length - miss.length, req.length));
            var $l = $('<div class="wjpl-req-l"></div>');
            miss.forEach(function (m) {
                $('<a></a>').attr('href', '#' + m.id).text(m.label).append(' <span aria-hidden="true">→</span>').appendTo($l);
            });
            $box.empty().append($t, $l);
        };
        $box.on('click', 'a', function (e) {
            var $row = $($(this).attr('href'));
            if (!$row.length) { return; }
            e.preventDefault();
            if ($row.is('details')) { $row.prop('open', true); }
            $row[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            var $c = $row.find('.wjpl-date-show, input:visible, select:visible, textarea:visible').first();
            setTimeout(function () { $c.trigger('focus'); }, 300);
        });
        $form.on('input change keyup wjpl:recheck', function () { setTimeout(update, 0); });
        // Pickers that fill hidden inputs by script (owner popup): check again after a click anywhere.
        $(document).on('click', function () { setTimeout(update, 50); });
        $form.on('click', '.wpjobportal-form-save-btn, input[type=submit]', function () { tried = true; setTimeout(update, 0); setTimeout(syncErrors, 50); });
        $form.on('wjpl:dirty', function () { $note.prop('hidden', false); });
        if (window.tinymce) {
            var watch = function (ed) { if (ed && ed.on) { ed.on('input change keyup SetContent', function () { setTimeout(update, 0); }); } };
            (window.tinymce.editors || []).forEach(watch);
            window.tinymce.on('AddEditor', function (e) { watch(e.editor); });
        }
        update();
        setTimeout(update, 800); // token pickers and the editor fill in after load
    }

    /* The validator marks the real (hidden) date input: the box the user sees turns red too. */
    function syncErrors() {
        $('.wjpl-date-src').each(function () {
            $(this).siblings('.wjpl-datebox').toggleClass('error', $(this).hasClass('error'));
        });
    }

    /* Dates: shown and picked in the site's date format, sent in the plugin's own format. */
    function dates($form) {
        if (!$.fn.datepicker || !T.showDate) { return; }
        $form.find('.wjpl-form-main input.custom_date').each(function () {
            var $src = $(this);
            if ($src.data('wjplDate')) { return; }
            $src.data('wjplDate', 1);
            if ($src.hasClass('hasDatepicker')) { $src.datepicker('destroy'); }
            var d = null;
            try { d = $src.val() ? $.datepicker.parseDate(T.serverDate, $src.val()) : null; } catch (err) { d = null; }
            var $box = $('<div class="wjpl-datebox"><span class="wjpl-date-i">' + svg('M4 6h16v14H4zM4 10h16M8 3v4M16 3v4', 16) + '</span></div>');
            var $show = $('<input type="text" class="wjpl-date-show" readonly autocomplete="off">').attr({
                placeholder: $src.attr('placeholder') || T.pickDate,
                'aria-label': $src.attr('aria-label') || null,
                'aria-labelledby': $src.attr('aria-labelledby') || null,
                'aria-describedby': $src.attr('aria-describedby') || null
            });
            var id = $src.attr('id');
            if (id) {
                // The row's label points at what the user sees.
                $form.find('label[for="' + id + '"]').attr('for', id + '-show');
                $show.attr('id', id + '-show');
            }
            $box.append($show);
            $src.addClass('wjpl-date-src').attr({ tabindex: '-1', 'aria-hidden': 'true' }).after($box);
            // Hidden whatever width rules the page's other styles give inputs (the site's resume styles).
            ['position:absolute', 'width:1px', 'height:1px', 'min-height:0', 'min-width:0', 'padding:0', 'margin:-1px', 'border:0', 'overflow:hidden', 'clip:rect(0 0 0 0)', 'flex:none'].forEach(function (rule) {
                var i = rule.indexOf(':');
                $src[0].style.setProperty(rule.slice(0, i), rule.slice(i + 1), 'important');
            });
            $show.datepicker({
                dateFormat: T.showDate,
                altField: $src,
                altFormat: T.serverDate,
                changeMonth: true,
                changeYear: true,
                showButtonPanel: false,
                onSelect: function () { $src.trigger('change'); edit($src); syncErrors(); }
            });
            if (d) { $show.datepicker('setDate', d); }
            $show.on('keydown', function (e) {
                if (e.key === 'Backspace' || e.key === 'Delete') {
                    e.preventDefault();
                    $show.val('');
                    $src.val('').trigger('change');
                    edit($src);
                }
            });
        });
    }

    /* Multi-selects (custom fields): the chosen options as chips, the rest in a small list. */
    function multis($form) {
        $form.find('.wjpl-form-main select[multiple]').each(function () {
            var sel = this, $sel = $(sel);
            if ($sel.data('wjplChips') || $sel.next('.chosen-container').length) { return; }
            $sel.data('wjplChips', 1).addClass('wjpl-visually-hidden').attr({ tabindex: '-1', 'aria-hidden': 'true' });
            var $wrap = $('<div class="wjpl-chipsel"><div class="wjpl-chips"></div><div class="wjpl-chipmenu" role="listbox" aria-multiselectable="true" hidden></div></div>').insertAfter($sel);
            var $chips = $wrap.find('.wjpl-chips'), $menu = $wrap.find('.wjpl-chipmenu');
            var name = $.trim($form.find('label[for="' + sel.id + '"], #' + ($sel.attr('aria-labelledby') || 'x-none')).first().text());
            $menu.attr('aria-label', name || null);
            var draw = function () {
                $chips.empty();
                var any = false;
                $.each(sel.options, function (i, o) {
                    if (!o.selected || o.value === '') { return; }
                    any = true;
                    var $c = $('<span class="wjpl-chip"></span>').text(o.text);
                    $('<button type="button" class="wjpl-chip-x"></button>').attr('aria-label', fmt(T.remove, o.text)).html(X)
                        .on('click', function () { o.selected = false; $sel.trigger('change'); edit(sel); draw(); }).appendTo($c);
                    $chips.append($c);
                });
                $('<button type="button" class="wjpl-chip-add" aria-haspopup="listbox"></button>').attr('aria-expanded', !$menu.prop('hidden')).text(any ? T.addMore : T.add).appendTo($chips);
                $menu.empty();
                $.each(sel.options, function (i, o) {
                    if (o.value === '') { return; }
                    $('<button type="button" role="option"></button>').attr('aria-selected', o.selected ? 'true' : 'false')
                        .append($('<span class="wjpl-chipmenu-m" aria-hidden="true"></span>').text(o.selected ? '✓' : ''), document.createTextNode(o.text))
                        .on('click', function () { o.selected = !o.selected; $sel.trigger('change'); edit(sel); draw(); $menu.find('[role=option]').eq(i).trigger('focus'); })
                        .appendTo($menu);
                });
            };
            $chips.on('click', '.wjpl-chip-add', function () {
                $menu.prop('hidden', !$menu.prop('hidden'));
                $(this).attr('aria-expanded', !$menu.prop('hidden'));
                if (!$menu.prop('hidden')) { $menu.find('[role=option]').first().trigger('focus'); }
            });
            $(document).on('click', function (e) { if (!$menu.prop('hidden') && !$.contains($wrap[0], e.target)) { $menu.prop('hidden', true); $chips.find('.wjpl-chip-add').attr('aria-expanded', 'false'); } });
            $wrap.on('keydown', function (e) { if (e.key === 'Escape' && !$menu.prop('hidden')) { $menu.prop('hidden', true); $chips.find('.wjpl-chip-add').attr('aria-expanded', 'false').trigger('focus'); } });
            draw();
        });
    }

    /* File fields (custom fields): a drop area; the saved or chosen file as a card with a remove button. */
    function files($form) {
        var size = function (b) { return b >= 1048576 ? (Math.round(b / 104857.6) / 10) + ' MB' : b >= 1024 ? Math.round(b / 1024) + ' KB' : b + ' B'; };
        $form.find('.wjpl-form-main input[type=file].cf_uploadfile').each(function () {
            var input = this, $in = $(input), field = input.name;
            if ($in.data('wjplFile')) { return; }
            $in.data('wjplFile', 1);
            var $val = $in.closest('.wpjobportal-form-value');
            var $box = $('<div class="wjpl-file"></div>').insertBefore($in);
            var card = function (name, sub, onRemove) {
                var ext = (String(name).split('.').pop() || '').slice(0, 4).toUpperCase();
                var $c = $('<div class="wjpl-file-card"><span class="wjpl-file-ext" aria-hidden="true"></span><span class="wjpl-file-txt"><span class="wjpl-file-n"></span><span class="wjpl-file-s"></span></span></div>');
                $c.find('.wjpl-file-ext').text(ext);
                $c.find('.wjpl-file-n').text(name).attr('title', name);
                $c.find('.wjpl-file-s').text(sub);
                $('<button type="button" class="wjpl-file-x"></button>').attr('aria-label', fmt(T.remove, name)).html(svg('M6 6l12 12M18 6L6 18', 14, 2.4)).on('click', onRemove).appendTo($c);
                return $c;
            };
            var $drop = $('<label class="wjpl-drop"></label>').attr('for', input.id || null)
                .html(svg('M12 16V4M7 9l5-5 5 5M4 16v4h16v-4', 22) + '<span><b></b> <span class="wjpl-drop-or"></span> <span class="wjpl-drop-b"></span></span>');
            $drop.find('b').text(T.drop);
            $drop.find('.wjpl-drop-or').text(T.or);
            $drop.find('.wjpl-drop-b').text(T.browse);
            $in.addClass('wjpl-visually-hidden').appendTo($drop);
            // The saved file: "name( Delete )" from the custom field, as a card.
            var $old = $val.find('span.' + field + '_1').first(), $oldCard = null;
            if ($old.length) {
                var oldName = $.trim($old.clone().children().remove().end().text()).replace(/\(\s*\)?\s*$/, '').trim();
                $oldCard = card(oldName, ext2(oldName), function () {
                    $val.find('input[name="' + field + '_1"]').val('1');
                    $oldCard.remove();
                    $oldCard = null;
                    $drop.prop('hidden', false);
                    edit(input);
                    $form.trigger('wjpl:recheck');
                });
                $old.hide();
                $drop.prop('hidden', true);
                $box.append($oldCard);
            }
            function ext2(n) { return (String(n).split('.').pop() || '').toUpperCase(); }
            var $newCard = null;
            $in.on('change', function () {
                if ($newCard) { $newCard.remove(); $newCard = null; }
                var f = input.files && input.files[0];
                if (!f) { if (!$oldCard) { $drop.prop('hidden', false); } return; }
                if ($oldCard) { $oldCard.hide(); }
                $newCard = card(f.name, ext2(f.name) + ' · ' + size(f.size), function () {
                    input.value = '';
                    $newCard.remove();
                    $newCard = null;
                    if ($oldCard) { $oldCard.show(); } else { $drop.prop('hidden', false); }
                    $form.trigger('wjpl:recheck');
                });
                $drop.prop('hidden', true);
                $box.prepend($newCard);
            });
            $drop.on('dragover dragenter', function (e) { e.preventDefault(); $drop.addClass('is-over'); })
                .on('dragleave drop', function () { $drop.removeClass('is-over'); })
                .on('drop', function (e) {
                    e.preventDefault();
                    var dt = e.originalEvent.dataTransfer;
                    if (dt && dt.files && dt.files.length) { try { input.files = dt.files; } catch (err) { return; } $in.trigger('change'); edit(input); }
                });
            $box.append($drop);
            // "Files (pdf,doc,...)  Maximum Size 3072(kb)" as one help line.
            var $ext = $val.find('#js_cust_file_ext').first();
            if ($ext.length) {
                var txt = $ext.text(), m = txt.match(/\(([^)]*)\)/), kb = txt.match(/(\d+)\s*\(kb\)/i);
                if (m) {
                    var types = m[1].split(',').map(function (x) { return $.trim(x).toUpperCase().replace('JPEG', 'JPG'); }).filter(function (x, i, a) { return x && a.indexOf(x) === i; });
                    var help = types.join(', ') + (kb ? ' · ' + fmt(T.upTo, size(parseInt(kb[1], 10) * 1024)) : '');
                    $('<div class="wjpl-help"></div>').text(help).insertAfter($box);
                    $ext.hide();
                }
            }
        });
    }

    /* Image upload (company logo, resume photo): drop area like the file fields; the image as a card. */
    function images($form) {
        $form.find('.wjpl-form-main .wjportal-form-upload').each(function () {
            var $up = $(this);
            if ($up.data('wjplImg')) { return; }
            // The resume's Files uploader (several files, its own popup and list) is handled apart.
            if ($up.find('#resumefileswrapper, input[type=file][multiple]').length) { resumeFiles($up); return; }
            $up.data('wjplImg', 1).addClass('wjpl-up');
            var $wrp = $up.find('.wjportal-form-upload-btn-wrp').first(), $btn = $wrp.find('.wjportal-form-upload-btn').first();
            var $in = $wrp.find('input[type=file]').first();
            if (!$in.length) { return; }
            // The file box covers the whole area, so a dropped file lands in it as well.
            $wrp.addClass('wjpl-drop wjpl-drop-img');
            var $txt = $('<span class="wjpl-drop-txt"><b></b> <span class="wjpl-drop-or"></span> <span class="wjpl-drop-b"></span></span>');
            $txt.find('b').text(T.drop);
            $txt.find('.wjpl-drop-or').text(T.or);
            $txt.find('.wjpl-drop-b').text(T.browse);
            $btn.addClass('wjpl-visually-hidden-text');
            $wrp.prepend($txt).prepend(svg('M12 16V4M7 9l5-5 5 5M4 16v4h16v-4', 22));
            $wrp.on('dragover dragenter', function () { $wrp.addClass('is-over'); }).on('dragleave drop', function () { $wrp.removeClass('is-over'); });
            // The image and its name as a card; × uses the page's own delete control.
            var $imgWrp = $up.find('.wjportal-form-image-wrp').first(), $name = $wrp.find('.wjportal-form-upload-btn-wrp-txt').first();
            if ($imgWrp.length) {
                var $del = $imgWrp.find('#wjportal-form-delete-image, img:not(.wjportal-form-image)').last();
                var $card = $('<div class="wjpl-file-card wjpl-img-card"><span class="wjpl-file-txt"><span class="wjpl-file-n"></span><span class="wjpl-file-s"></span></span></div>');
                $imgWrp.addClass('wjpl-img-thumb').prependTo($card);
                var label = function () { return $.trim($name.text()) || $.trim(String($imgWrp.find('img.wjportal-form-image').attr('src') || '').split('/').pop()); };
                if ($del.length) {
                    $del.addClass('wjpl-visually-hidden');
                    $('<button type="button" class="wjpl-file-x"></button>').attr('aria-label', fmt(T.remove, label())).html(svg('M6 6l12 12M18 6L6 18', 14, 2.4))
                        .on('click', function () { $del.trigger('click'); edit($in[0]); setTimeout(sync, 0); }).appendTo($card);
                }
                $card.insertBefore($wrp);
                var sync = function () {
                    var on = $imgWrp[0].style.display !== 'none' && !!$imgWrp.find('img.wjportal-form-image').attr('src');
                    $card.toggle(on);
                    $card.find('.wjpl-file-n').text(label());
                    var n = label(), ext = (n.split('.').pop() || '').toUpperCase();
                    $card.find('.wjpl-file-s').text(ext);
                };
                $in.on('change', function () { setTimeout(sync, 300); });
                sync();
                setTimeout(sync, 600);
            }
            uploadHelp($up);
        });
    }

    /* "(png,jpeg,gif,jpg)" + "Maximum 2048 Kb" as one help line: "PNG, JPG, GIF · up to 2 MB". */
    function uploadHelp($up) {
        var $help = $up.find('.wjportal-form-help-txt');
        if ($help.length < 2) { return; }
        var types = $help.eq(0).text().replace(/[()]/g, '').split(',').map(function (x) { return $.trim(x).toUpperCase().replace('JPEG', 'JPG'); }).filter(function (x, i, a) { return x && a.indexOf(x) === i; });
        var kb = $help.eq(1).text().match(/(\d+)/);
        var size = kb ? parseInt(kb[1], 10) : 0;
        var sz = size >= 1024 ? (Math.round(size / 102.4) / 10) + ' MB' : size + ' KB';
        $help.eq(0).text(types.join(', ') + (size ? ' · ' + fmt(T.upTo, sz) : '')).addClass('wjpl-help');
        $help.eq(1).hide();
    }

    /*
     * Resume Files: the builder keeps its own hidden input, checks, popup and list of files
     * (span.livefiles); only the look changes - a drop area that opens the same input, the
     * saved files as chips. A dropped set of files goes through the builder's own change handler.
     */
    function resumeFiles($up) {
        if ($up.data('wjplFiles')) { return; }
        $up.data('wjplFiles', 1).addClass('wjpl-up wjpl-files-up');
        var $wrp = $up.find('.wjportal-form-upload-btn-wrp').first(), $in = $up.find('input[type=file]').first();
        $wrp.addClass('wjpl-drop wjpl-drop-files').attr({ role: 'button', tabindex: '0' });
        var $txt = $('<span class="wjpl-drop-txt"><b></b> <span class="wjpl-drop-or"></span> <span class="wjpl-drop-b"></span></span>');
        $txt.find('b').text(T.dropMany || T.drop);
        $txt.find('.wjpl-drop-or').text(T.or);
        $txt.find('.wjpl-drop-b').text(T.browse);
        $wrp.find('.clickablefiles').addClass('wjpl-visually-hidden');
        $wrp.prepend($txt).prepend(svg('M12 16V4M7 9l5-5 5 5M4 16v4h16v-4', 22));
        var open = function (e) {
            // The input sits inside this area: its own click comes back up here and is left alone.
            if (e.target === $in[0] || $(e.target).closest('a.file, .clickablefiles').length) { return; }
            e.preventDefault();
            $in[0].click();
        };
        $wrp.on('click', open).on('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { open(e); } });
        $wrp.on('dragover dragenter', function (e) { e.preventDefault(); $wrp.addClass('is-over'); })
            .on('dragleave drop', function () { $wrp.removeClass('is-over'); })
            .on('drop', function (e) {
                e.preventDefault();
                var dt = e.originalEvent.dataTransfer;
                if (dt && dt.files && dt.files.length) { try { $in[0].files = dt.files; } catch (err) { return; } $in.trigger('change'); edit($in[0]); }
            });
        uploadHelp($up);
    }

    /* Salary: the currency inside the amount boxes (not a box of its own) and how it shows on the site. */
    function salary($form) {
        $form.find('.wjpl-form-main .wjportal-form-symbol-row').each(function () {
            var $row = $(this);
            if ($row.data('wjplSal')) { return; }
            $row.data('wjplSal', 1);
            var cur = $.trim($row.find('.wjportal-form-symbol').text());
            $row.find('.wjportal-form-symbol-fields').addClass('wjpl-cur-src');
            ['salaryfixed', 'salarymin', 'salarymax'].forEach(function (id) {
                var $wrap = $row.find('#' + id).closest('.wjportal-form-inner-fields');
                if (cur) { $wrap.addClass('wjpl-has-cur' + (T.curRight ? ' wjpl-cur-right' : '')).prepend($('<span class="wjpl-cur" aria-hidden="true"></span>').text(cur)); }
            });
            $('<span class="wjpl-sal-to" aria-hidden="true"></span>').text(T.to || '').insertBefore($row.find('#salarymax').closest('.wjportal-form-inner-fields'));
            var $help = $('<div class="wjpl-help wjpl-sal-preview"></div>').insertAfter($row);
            var num = function (v) { var n = parseFloat(String(v || '').replace(/[^\d.]/g, '')); return isNaN(n) ? '' : n.toLocaleString(); };
            var money = function (v) { return v === '' ? '' : (T.curRight ? v + ' ' + cur : cur + v); };
            var draw = function () {
                var type = String($row.find('#salarytype').val() || ''), per = $row.find('#salaryduration option:selected');
                var perTxt = per.length && per.val() !== '' ? ' ' + $.trim(per.text()).toLowerCase() : '';
                var shown = '';
                if (type === '1') { shown = $.trim($row.find('#salarytype option:selected').text()); }
                else if (type === '2') { shown = money(num($row.find('#salaryfixed').val())); shown = shown && shown + perTxt; }
                else if (type === '3') {
                    var a = money(num($row.find('#salarymin').val())), b = money(num($row.find('#salarymax').val()));
                    shown = a && b ? a + ' – ' + b + perTxt : '';
                }
                $row.find('.wjpl-sal-to').toggle(type === '3');
                $help.prop('hidden', !shown).empty();
                if (shown) {
                    var parts = String(T.shownAs || '%s').split('%s');
                    $help.append(document.createTextNode(parts[0]), $('<b></b>').text(shown), document.createTextNode(parts[1] || ''));
                }
            };
            $row.on('change input', draw);
            draw();
        });
    }

    /* The visual editor writes in the page font (it used the browser's serif). */
    function editorFont($form) {
        if (!window.tinymce) { return; }
        var font = window.getComputedStyle(document.body).fontFamily;
        var apply = function (ed) {
            if (!ed || !$form.find('#' + ed.id).length) { return; }
            var go = function () { var b = ed.getBody && ed.getBody(); if (b) { b.style.fontFamily = font; b.style.fontSize = '14.5px'; b.style.lineHeight = '1.6'; b.style.color = '#111827'; } };
            if (ed.initialized) { go(); } else { ed.on('init', go); }
        };
        (window.tinymce.editors || []).forEach(apply);
        window.tinymce.on('AddEditor', function (e) { apply(e.editor); });
    }

    /* Side card "This job": Delete asks in place; the Feature add-on's popup reads #package. */
    function sideCard($form) {
        $form.on('click', '[data-wjpl-delyes]', function () {
            $(this).prop('hidden', true).attr('aria-expanded', 'true');
            $form.find('#wjpl-delask').prop('hidden', false).find('[data-wjpl-delno]').trigger('focus');
        }).on('click', '[data-wjpl-delno]', function () {
            $form.find('#wjpl-delask').prop('hidden', true);
            $form.find('[data-wjpl-delyes]').prop('hidden', false).attr('aria-expanded', 'false').trigger('focus');
        });
        var acts = $form.find('[data-wjpl-package]').get(0);
        if (acts) {
            // Capture phase: runs before the link's own onclick, which reads #package at once.
            acts.addEventListener('click', function () {
                var $p = $('#package'), was = $p.val();
                $p.val(acts.getAttribute('data-wjpl-package'));
                setTimeout(function () { $p.val(was); }, 0);
            }, true);
        }
    }

    /*
     * Admin resume form: the job seekers' resume builder (shared with the site, so its markup is
     * not changed) laid out like the other admin forms - fields in a main card, Status and Save
     * in the side panel with the "This resume" card. Admin page only (.wjpl-resume-admin).
     */
    function resumeLayout() {
        var $host = $('.wjpl-resume-admin'), $form = $host.find('form#resumeform').first();
        if (!$form.length || $form.hasClass('wjpl-form')) { return; }
        var d = $host.data();
        $form.addClass('wjpl-form wjpl-resume-form');
        var $main = $('<div class="wjpl-form-main"><section class="wjpl-card wjpl-fcard wjpl-resume-card"><div class="wjpl-fhead"><h2></h2></div><div class="wjpl-fgrid"></div></section></div>');
        $main.find('h2').text(d.card || '');
        if (d.note) {
            $('<span class="wjpl-fhead-note"></span>').text(d.note + ' ').append($('<a></a>').attr('href', d.noteUrl).text(d.noteLink)).appendTo($main.find('.wjpl-fhead'));
        }
        var $side = $('<aside class="wjpl-form-side"><section class="wjpl-card wjpl-fcard wjpl-publish"><h2></h2><div class="wjpl-form-acts"></div></section></aside>');
        $side.find('h2').text(d.publishing || '');
        var $acts = $side.find('.wjpl-form-acts');
        // Status (admins only) as the side panel's first field.
        var $sb = $form.find('.wpjp-resume-section-button').first();
        var $status = $sb.children('.wjportal-form-row').has('select#status').first();
        if ($status.length) {
            var $pf = $('<div class="wjpl-pubfield"></div>');
            $('<label for="status"></label>').text(d.statusLabel || '').appendTo($pf);
            $status.find('select#status').appendTo($pf);
            $('<div class="wjpl-help"></div>').text(d.statusHelp || '').appendTo($pf);
            $status.remove();
            $acts.before($pf);
        }
        // Save and Cancel: the builder's own (Save runs submitresume()).
        var $btns = $form.find('#save-button').first();
        $btns.find('.wjportal-form-save-btn').addClass('wpjobportal-form-save-btn').val(d.save || $btns.find('.wjportal-form-save-btn').val()).appendTo($acts);
        var $cancel = $btns.find('.wjportal-form-cancel-btn');
        if ($cancel.length) {
            $cancel.addClass('wpjobportal-form-cancel-btn').text(d.cancel || $cancel.text()).attr('href', d.cancelUrl || $cancel.attr('href')).appendTo($acts);
        }
        $btns.addClass('wjpl-emptied');
        // Everything else of the form goes into the main card, in its order.
        $main.find('.wjpl-fgrid').append($form.children());
        $form.append($main, $side);
        var $card = $('#wjpl-resume-sidecard');
        if ($card.length) { $card.prop('hidden', false).appendTo($side); }
    }

    $(function () {
        resumeLayout();
        $('form.wjpl-form').each(function () {
            var $form = $(this);
            if ($form.closest('body.wjpl-in-panel').length) { return; } // short-list side panel keeps its own look
            dates($form);
            multis($form);
            files($form);
            images($form);
            salary($form);
            editorFont($form);
            sideCard($form);
            requiredBox($form);
        });
    });
})(jQuery);

/*
 * Filters on the pages without a mockup (Team, Automation, Permalinks, AI logs, Error log),
 * 2026-11-19: as on the lists, they apply when a choice changes; the Search / Filter button is
 * hidden but stays in the form, so Enter in a search box still works. Reset links stay.
 */
(function ($) {
    'use strict';
    $(function () {
        var $data = $('#wpjobportaladmin-data');
        if (!$data.length) { return; }
        var isGo = function (el) { return /^(search|filter|go)$/i.test($.trim(el.tagName === 'INPUT' ? el.value : ($(el).text() || el.value))); };
        $data.find('form.wpjobportal-filter-form, form.wjportal-filter-search-form, form.wjpl-filters').each(function () {
            var $f = $(this), $go = $f.find('button, input[type=submit]').filter(function () { return isGo(this); });
            if (!$go.length) { return; }
            // 2026-11-20: a bar with a text box keeps a visible Search button (otherwise typed text only
            // searched on Enter, which nothing showed) and also searches when the changed box is left.
            var $text = $f.find('input[type=text], input[type=search]');
            if ($text.length) {
                // Show one Search button only: a form that already has a visible one (.wjpl-search-go)
                // keeps it, and a hidden screen-reader button is never made visible (2026-11-20: the
                // short lists showed two Search buttons).
                var $shown = $go.filter('.wjpl-search-go');
                if (!$shown.length) { var $pick = $go.not('.screen-reader-text'); ($pick.length ? $pick : $go).first().addClass('wjpl-search-go'); }
                $f.on('change', 'input[type=text], input[type=search]', function () {
                    if ($go[0].form === $f[0] && typeof $go[0].click === 'function') { $go[0].click(); } else { $f.trigger('submit'); }
                });
            } else {
                $go.addClass('wjpl-visually-hidden').attr('tabindex', '-1');
            }
            $f.on('change', 'select, input[type=date], input[type=checkbox], input[type=radio]', function () {
                // The form's own submit (with the hidden button, so its name/value is sent as before).
                if ($go[0].form === $f[0] && typeof $go[0].click === 'function') { $go[0].click(); } else { $f.trigger('submit'); }
            });
        });
        // AI logs: the filter bar is applied by its button's script, not a form.
        var $apply = $data.find('#wpjobportal-apply-filter');
        if ($apply.length) {
            if ($apply.closest('.wpjobportal-filter-bar').find('input[type=text], input[type=search]').length) { $apply.addClass('wjpl-search-go'); } else { $apply.addClass('wjpl-visually-hidden').attr('tabindex', '-1'); }
            $apply.closest('.wpjobportal-filter-bar').on('change', 'select, input', function () { $apply.trigger('click'); })
                .on('keydown', 'input[type=text], input[type=search]', function (e) { if (e.key === 'Enter') { e.preventDefault(); $apply.trigger('click'); } });
        }
    });
})(jQuery);

/* 2026-11-19 Applicants filter panel: an empty plain select ("Select Job Type") shows in the same grey as the
   empty text boxes and the other dropdowns; it turns dark once something is picked. */
(function ($) {
	'use strict';
	$(function () {
		var $sel = $('#wpjobportal_appliedresume_tab_search > select');
		if (!$sel.length) { return; }
		function mark() { $(this).toggleClass('wjpl-sel-empty', !$(this).val()); }
		$sel.each(mark).on('change', mark);
	});
}(jQuery));

/* 2026-11-20 Reset in filters, as on the Companies list (owner): a plain indigo "Reset" link, shown only while a
   filter is set (a search word, a chosen option, a ticked box). Lists drawn in the Jobs style already do this on the
   server (.wjjl-textbtn); this covers the other pages (Team, Permalinks, Error log, Applicants…). "Reset all to
   defaults" and other longer labels are different actions and stay as they are. */
(function ($) {
	'use strict';
	$(function () {
		var $data = $('#wpjobportaladmin-data');
		if (!$data.length) { return; }
		var $resets = $data.find('a, button, input[type=button], input[type=reset], input[type=submit]').filter(function () {
			if ($(this).hasClass('wjjl-textbtn') || $(this).closest('.wjjl, .wjsl, dialog').length) { return false; }
			var label = this.tagName === 'INPUT' ? this.value : $(this).text();
			return /^reset$/i.test($.trim(label || ''));
		});
		$resets.each(function () {
			var $r = $(this);
			var $box = $r.closest('form');
			if (!$box.length) { $box = $r.closest('.wjpl-tb2, .wpjobportal-filter-bar, .wpjobportal-search-wrp, .wjpl-filters'); }
			if (!$box.length) { return; }
			$r.addClass('wjpl-reset-link');
			function update() {
				var on = false;
				$box.find('input, select, textarea').not($r).each(function () {
					var t = (this.type || '').toLowerCase();
					if (t === 'hidden' || t === 'submit' || t === 'button' || t === 'reset' || this.disabled) { return; }
					if (t === 'checkbox' || t === 'radio') { if (this.checked) { on = true; } return; }
					if (this.tagName === 'SELECT') { if (this.selectedIndex > 0 && $(this).val() !== '' && $(this).val() !== null) { on = true; } return; }
					if ($.trim($(this).val() || '') !== '') { on = true; }
				});
				$r.toggleClass('wjpl-reset-off', !on);
			}
			update();
			$box.on('input change', update);
		});
	});
}(jQuery));

/* 2026-11-20 (owner): Payments tables (Marketplace Suite) show 10 rows, then a "Show all N" button for the
   rest — they used to scroll inside their own box, so rows hid behind a second scrollbar. */
(function ($) {
	'use strict';
	$(function () {
		var text = window.wpjobportalListText || { showAll: 'Show all %s', showFewer: 'Show fewer' };
		var LIMIT = 10;
		$('#wpjobportaladmin-data .wpjobportal-marketplace-admin .wpjobportal-marketplace-table-wrap').each(function () {
			var $wrap = $(this);
			$wrap.addClass('wjpl-mp-open-table');
			var $rows = $wrap.find('table > tbody > tr');
			if ($rows.length <= LIMIT) { return; }
			var $extra = $rows.slice(LIMIT).addClass('wjpl-row-more').attr('hidden', 'hidden');
			var $btn = $('<button type="button" class="wjpl-show-all" aria-expanded="false"></button>')
				.text(text.showAll.replace('%s', $rows.length));
			$('<div class="wjpl-show-all-wrap"></div>').append($btn).insertAfter($wrap);
			$btn.on('click', function () {
				var open = $btn.attr('aria-expanded') === 'true';
				if (open) { $extra.attr('hidden', 'hidden'); } else { $extra.removeAttr('hidden'); }
				$btn.attr('aria-expanded', open ? 'false' : 'true').text(open ? text.showAll.replace('%s', $rows.length) : text.showFewer);
			});
		});
	});
}(jQuery));

/*
 * 2026-11-20 Filter dropdowns fit the text they show. A <select> is as wide as its
 * longest option, so "Company" (company names) and "Approval Status" ("Waiting for
 * approval") left a wide empty gap before the arrow. The CSS max-width still caps it.
 */
(function () {
	var canvas = document.createElement('canvas');
	var ctx = canvas.getContext && canvas.getContext('2d');
	if (!ctx) {
		return;
	}
	function fit(select) {
		var option = select.options[select.selectedIndex];
		if (!option || !select.getClientRects().length) {
			return;
		}
		var style = window.getComputedStyle(select);
		ctx.font = style.fontWeight + ' ' + style.fontSize + ' ' + style.fontFamily;
		var extra = parseFloat(style.paddingLeft) + parseFloat(style.paddingRight) + parseFloat(style.borderLeftWidth) + parseFloat(style.borderRightWidth);
		select.style.width = Math.ceil(ctx.measureText(option.text).width + extra + 4) + 'px';
	}
	function fitAll() {
		var list = document.querySelectorAll('.wjjl-select:not(.wjjl-select-sm) > select');
		for (var i = 0; i < list.length; i++) {
			fit(list[i]);
		}
	}
	document.addEventListener('change', function (e) {
		if (e.target && e.target.matches && e.target.matches('.wjjl-select:not(.wjjl-select-sm) > select')) {
			fit(e.target);
		}
	});
	// Hidden rows (More Filters) are measured when they open.
	document.addEventListener('click', function () {
		window.setTimeout(fitAll, 0);
	});
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', fitAll);
	} else {
		fitAll();
	}
	if (document.fonts && document.fonts.ready) {
		document.fonts.ready.then(fitAll);
	}
}());

/* 2026-11-20 RESPONSIVE: on phones the Email Templates page lists 24 template names as boxes before the editor;
   a "Email Template" dropdown (same links) replaces them there (CSS shows one or the other by width). */
(function ($) {
	'use strict';
	$(function () {
		var text = window.wpjobportalListText || {};
		$('#wpjobportaladmin-data .wpjobportal-email-menu').each(function () {
			var $menu = $(this);
			var $links = $menu.find('a.wpjobportal-email-link');
			if ($links.length < 2) { return; }
			var $label = $('<label class="wjpl-email-pick"></label>');
			$('<span></span>').text(text.emailTemplate || 'Email Template').appendTo($label);
			var $sel = $('<select></select>').appendTo($label);
			$links.each(function () {
				var $a = $(this);
				var $o = $('<option></option>').val($a.attr('href')).text($.trim($a.text()));
				if ($a.closest('.wpjobportal-email-menu-link').hasClass('selected')) { $o.prop('selected', true); }
				$sel.append($o);
			});
			$sel.on('change', function () { if (this.value) { window.location.href = this.value; } });
			$label.insertBefore($menu);
		});
	});
}(jQuery));

/* 2026-11-20: Email On/Off group rows get a class (stand-in for tr:has(), Firefox 115). */
(function ($) {
	'use strict';
	$(function () {
		$('.wpjobportal-templates-status-table td.wpjobportal-table-section-header').parent('tr').addClass('wjpl-sec-row');
	});
}(jQuery));

/* 2026-11-20 RESPONSIVE (owner: Pipeline dropdown at 400px): on phones an opened searchable dropdown (Chosen) can sit
   low on the screen with its list below the bottom edge; the page scrolls just enough to show the whole list. */
(function ($) {
	'use strict';
	$(document).on('chosen:showing_dropdown', function (e, params) {
		if (window.innerWidth > 600 || !params || !params.chosen || !params.chosen.container) { return; }
		var drop = params.chosen.container.find('.chosen-drop')[0];
		if (!drop || !drop.getBoundingClientRect) { return; }
		window.setTimeout(function () {
			var r = drop.getBoundingClientRect();
			var over = r.bottom - (window.innerHeight - 12);
			if (over > 0) { window.scrollBy({ top: over, behavior: 'smooth' }); }
		}, 30);
	});
}(jQuery));

/* 2026-11-20 RESPONSIVE (owner: How Modes Work at 400px "dont need the scroll"): the mode comparison table gets the
   column names on its cells, so on phones each feature can stack (CSS) instead of scrolling a 700px table sideways. */
(function ($) {
	'use strict';
	$(function () {
		$('table.wjp-mode-guide-table').each(function () {
			var names = $(this).find('thead th').map(function () { return $.trim($(this).text()); }).get();
			$(this).find('tbody tr').each(function () {
				$(this).children().each(function (i) {
					if (names[i] && !this.hasAttribute('data-label')) { this.setAttribute('data-label', names[i]); }
				});
			});
		});
	});
}(jQuery));

/*
 * 2026-11-20 List search boxes (tester: "no way to search a company by its title"): the dropdowns apply as
 * soon as they change, but the text box only on Enter, which nothing showed. Now the search also runs when
 * the text was changed and the box is left, when the magnifier icon is clicked, and when the box is cleared
 * with its x. Page reload per search, so not on every key press.
 */
(function () {
	var SEL = '.wjjl-search input[type="search"], .wjpl-search input[type="search"]';
	function run(input) {
		var form = input.form;
		if (!form || input.getAttribute('data-wjpl-sent') === '1') {
			return;
		}
		input.setAttribute('data-wjpl-sent', '1');
		if (typeof form.requestSubmit === 'function') {
			form.requestSubmit();
		} else {
			form.submit();
		}
	}
	function changed(input) {
		return input.value !== input.defaultValue;
	}
	document.addEventListener('change', function (e) {
		if (e.target.matches && e.target.matches(SEL) && changed(e.target)) {
			run(e.target);
		}
	});
	// The x in a search box empties it: show the whole list again.
	document.addEventListener('search', function (e) {
		if (e.target.matches && e.target.matches(SEL) && e.target.value === '' && changed(e.target)) {
			run(e.target);
		}
	}, true);
	document.addEventListener('click', function (e) {
		var icon = e.target.closest && e.target.closest('.wjjl-search > svg, .wjpl-search > svg');
		if (!icon) {
			return;
		}
		var input = icon.parentNode.querySelector('input[type="search"]');
		if (input) {
			e.preventDefault();
			run(input);
		}
	});
}());

// 2026-11-23 C48: a click anywhere in the checkbox cell of a list row ticks its checkbox (bigger tap area).
// Same block in wpjobportal-admin-list.js and wpjobportal-admin-jobs.js; the flag keeps it to one listener.
(function () {
	if (window.wpjobportalCbCell) {
		return;
	}
	window.wpjobportalCbCell = true;
	document.addEventListener("click", function (e) {
		if (!e.target.closest || e.target.closest("input, label, a, button")) {
			return;
		}
		var cell = e.target.closest("td.wjpl-c-cb, th.wjpl-c-cb, td.wjjl-c-cb, th.wjjl-c-cb");
		var box = cell && cell.querySelector("input[type=\"checkbox\"]");
		if (box && !box.disabled) {
			box.click();
		}
	});
}());
