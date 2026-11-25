/* WP Job Portal admin Jobs list (2026-11 redesign): menus, filters, selection and bulk bar,
   row actions through the bulk form, the preview panel and the delete dialog.
   Plain ES5 + jQuery so it runs in every browser WordPress supports. */
(function ($) {
	'use strict';

	$(function () {
		var $page = $('.wjjl');
		if (!$page.length) {
			return;
		}
		var $form = $page.find('form.wjjl-bulkform');
		var $bulk = $page.find('.wjjl-bulk');
		var $panel = $page.find('.wjjl-pv');
		var dialog = document.getElementById('wjjl-delete');
		var pendingIds = null;
		var lastFocus = null;

		function picks() {
			return $form.find('input[data-wjjl-pick]');
		}

		/* ---------- dropdown menus (sort, title ⋯, row ⋯, posted between) ---------- */
		function closeMenus(except) {
			$page.find('[data-wjjl-toggle][aria-expanded="true"]').each(function () {
				if (this !== except) {
					$(this).attr('aria-expanded', 'false').siblings('.wjjl-menu').prop('hidden', true).removeClass('wjjl-up wjjl-fixed').css({ top: '', left: '', right: '', bottom: '' });
				}
			});
		}
		$page.on('click', '[data-wjjl-toggle]', function (e) {
			e.preventDefault();
			e.stopPropagation();
			var $btn = $(this);
			var $menu = $btn.siblings('.wjjl-menu');
			var open = $btn.attr('aria-expanded') !== 'true';
			closeMenus(this);
			$btn.attr('aria-expanded', open ? 'true' : 'false');
			$menu.prop('hidden', !open).removeClass('wjjl-up wjjl-fixed').css({ top: '', left: '', right: '', bottom: '' });
			if (open && $btn.closest('.wjjl-scroll').length) {
				// Row menus: the table box scrolls sideways, which also cuts off anything below its edge
				// (the last rows' menus were clipped). Placed on the screen next to the button instead,
				// opening upwards when there is no room below. Fixed is measured from the nearest size
				// container, so it is placed at 0/0 first and shifted from there.
				var b = $btn[0].getBoundingClientRect();
				$menu.addClass('wjjl-fixed').css({ top: 0, left: 0, right: 'auto', bottom: 'auto' });
				var r0 = $menu[0].getBoundingClientRect(), h = r0.height, w = r0.width;
				var up = b.bottom + 6 + h > window.innerHeight - 8 && b.top - 6 - h > 8;
				var top = up ? b.top - 6 - h : b.bottom + 6;
				var left = Math.max(8, Math.min(b.right - w, window.innerWidth - w - 8));
				$menu.css({ top: Math.round(top - r0.top) + 'px', left: Math.round(left - r0.left) + 'px' });
				$menu.find('a, button, input, select').filter(':visible').first().trigger('focus');
			} else if (open) {
				// Open upwards when there is no room below.
				var rect = $menu[0].getBoundingClientRect();
				if (rect.bottom > window.innerHeight - 8 && rect.top - $menu.outerHeight() - $btn.outerHeight() > 8) {
					$menu.addClass('wjjl-up');
				}
				$menu.find('a, button, input, select').filter(':visible').first().trigger('focus');
			}
		});
		$(document).on('click', function (e) {
			if (!$(e.target).closest('.wjjl-menu').length) {
				closeMenus(null);
			}
		});
		// A placed row menu would drift away from its button: close it when anything scrolls or the window resizes.
		document.addEventListener('scroll', function (e) {
			if ($(e.target).closest && $(e.target).closest('.wjjl-menu').length) { return; }
			if ($page.find('.wjjl-menu.wjjl-fixed:not([hidden])').length) { closeMenus(null); }
		}, true);
		$(window).on('resize', function () {
			if ($page.find('.wjjl-menu.wjjl-fixed:not([hidden])').length) { closeMenus(null); }
		});
		$(document).on('keydown', function (e) {
			if (e.key === 'Escape' || e.keyCode === 27) {
				var $open = $page.find('[data-wjjl-toggle][aria-expanded="true"]');
				if ($open.length) {
					closeMenus(null);
					$open.first().trigger('focus');
				} else if (!$panel.prop('hidden')) {
					closePreview();
				}
			}
		});
		// Arrow keys move inside an open menu.
		$page.on('keydown', '.wjjl-menu[role="menu"]', function (e) {
			var key = e.key || '';
			if (key !== 'ArrowDown' && key !== 'ArrowUp') {
				return;
			}
			e.preventDefault();
			var $items = $(this).find('a, button').filter(':visible');
			var i = $items.index(document.activeElement);
			i = key === 'ArrowDown' ? (i + 1) % $items.length : (i - 1 + $items.length) % $items.length;
			$items.eq(i).trigger('focus');
		});

		/* ---------- filters ---------- */
		var $filters = $('#wjjl-filters');
		// Empty fields stay out of the address, so a filtered list has a short link.
		$filters.on('submit', function () {
			$filters.find(':input[name]').add('select[form="wjjl-filters"]').filter(function () {
				return this.value === '' || (this.type === 'checkbox' && !this.checked);
			}).prop('disabled', true);
		});
		$page.on('change', '[data-wjjl-autosubmit]', function () {
			$filters.trigger('submit');
		});
		$page.on('click', '[data-wjjl-more]', function () {
			var open = $(this).attr('aria-expanded') !== 'true';
			$(this).attr('aria-expanded', open ? 'true' : 'false');
			$('#wjjl-more').prop('hidden', !open);
		});

		/* ---------- selection + floating bulk bar ---------- */
		function refresh() {
			var $all = picks();
			var n = $all.filter(':checked').length;
			$all.each(function () {
				$(this).closest('tr').toggleClass('wjjl-picked', this.checked);
			});
			$bulk.prop('hidden', n === 0);
			$bulk.find('.wjjl-selcount').text(n);
			var $head = $page.find('input[data-wjjl-all]');
			$head.prop('checked', n > 0 && n === $all.length);
			$head.prop('indeterminate', n > 0 && n < $all.length);
		}
		$page.on('change', 'input[data-wjjl-all]', function () {
			picks().prop('checked', this.checked);
			refresh();
		});
		$page.on('change', 'input[data-wjjl-pick]', refresh);
		$page.on('click', '[data-wjjl-clear]', function () {
			picks().prop('checked', false);
			refresh();
		});

		function submit(op, ids) {
			if (ids) {
				picks().each(function () {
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

		function askDelete(ids) {
			pendingIds = ids;
			var n = ids ? ids.length : picks().filter(':checked').length;
			if (!dialog || typeof dialog.showModal !== 'function') {
				if (window.confirm($form.data('delete-confirm'))) {
					submit('delete', ids);
				}
				return;
			}
			$(dialog).find('.wjjl-dlg-n').text(n);
			$(dialog).find('input[name="wjjl-deleteall"]').prop('checked', false);
			dialog.showModal();
		}

		$page.on('click', '[data-wjjl-bulk]', function () {
			var op = $(this).data('wjjl-bulk');
			if (op === 'delete') {
				askDelete(null);
			} else {
				submit(op, null);
			}
		});
		// Row and preview actions: Close, Reopen, Delete for one job.
		$page.on('click', '[data-wjjl-op]', function (e) {
			e.preventDefault();
			var op = $(this).data('wjjl-op');
			var ids = [String($(this).data('id'))];
			closeMenus(null);
			if (op === 'delete') {
				askDelete(ids);
			} else {
				submit(op, ids);
			}
		});

		if (dialog) {
			$(dialog).on('click', '[data-wjjl-dlg-cancel]', function () {
				dialog.close();
			});
			$(dialog).on('click', '[data-wjjl-dlg-ok]', function () {
				$form.find('input[name="deleteall"]').val($(dialog).find('input[name="wjjl-deleteall"]').is(':checked') ? '1' : '0');
				dialog.close();
				submit('delete', pendingIds);
			});
		}

		/* ---------- preview panel ---------- */
		function closePreview() {
			$panel.prop('hidden', true).find('.wjjl-pv-body').empty();
			$page.find('tr.wjjl-previewing').removeClass('wjjl-previewing');
			$('body').removeClass('wjjl-pv-open');
			if (lastFocus) {
				$(lastFocus).trigger('focus');
				lastFocus = null;
			}
		}
		function openPreview(id, opener) {
			var tpl = document.getElementById('wjjl-pv-' + id);
			if (!tpl) {
				return false;
			}
			var $body = $panel.find('.wjjl-pv-body').empty();
			if (tpl.content) {
				$body.append(document.importNode(tpl.content, true));
			} else {
				$body.html(tpl.innerHTML); // very old browsers without <template>
			}
			$page.find('tr.wjjl-previewing').removeClass('wjjl-previewing');
			$page.find('tr[data-id="' + id + '"]').addClass('wjjl-previewing');
			$panel.prop('hidden', false);
			$('body').addClass('wjjl-pv-open');
			lastFocus = opener;
			$panel.find('[data-wjjl-close]').trigger('focus');
			return true;
		}
		// A plain click on a title opens the preview; Ctrl/Cmd/Shift/middle click still opens the edit page.
		$page.on('click', '[data-wjjl-preview]', function (e) {
			if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.which === 2) {
				return;
			}
			if (openPreview($(this).data('wjjl-preview'), this)) {
				e.preventDefault();
			}
		});
		$panel.on('click', '[data-wjjl-close]', closePreview);
		// Row ⋯ AI drafts (Applications): open the preview and start the same AI tool there.
		$page.on('click', '[data-wjjl-ai]', function (e) {
			e.preventDefault();
			var task = String($(this).data('wjjl-ai'));
			closeMenus(null);
			if (openPreview($(this).data('id'), $(this).closest('.wjjl-dd').find('[data-wjjl-toggle]')[0])) {
				var $tool = $panel.find('.wpjp-ai-task-' + task).first();
				if ($tool.length) {
					$tool.trigger('click');
					var sec = $tool.closest('.wjjl-pv-sec')[0];
					if (sec && sec.scrollIntoView) {
						sec.scrollIntoView({ block: 'start' });
					}
				}
			}
		});

		refresh();
	});
})(jQuery);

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
