<?php
if (!defined('ABSPATH')) die('Restricted Access');
/**
 * 2.9.3 Elegant design: Resume By Categories (mockup board 13 v4, approved 3 Dec 2026) and Jobs By Categories
 * (owner 3 Dec: same design). One markup for both pages; Standard keeps each page's own old markup.
 *
 * Keeps every old setting: columns (categories_colsperrow), count on/off (categories_numberofresumes /
 * categories_numberofjobs), subcategory limit + Show More popup (same ajax task), only-filled categories (model).
 *
 * Args:
 *   wpjobportal_part  'page' (markup) or 'script' (adds the inline script to wpjobportal-inline-handle)
 *   wpjobportal_kind  'resume' or 'job'
 */
$wpjobportal_bc_part = isset($wpjobportal_part) ? $wpjobportal_part : 'page';
$wpjobportal_bc_kind = (isset($wpjobportal_kind) && $wpjobportal_kind === 'job') ? 'job' : 'resume';

if ($wpjobportal_bc_part === 'script') {
    $wpjobportal_bc_js = "
    (function ($) {
        $(function () {
            var root = $('.wjportal-rc-eleg');
            if (!root.length) { return; }
            var filter = 'all', term = '', lastMore = null;
            var pop = root.find('.wjportal-rc-pop'), popBg = root.find('.wjportal-rc-pop-bg');
            function closeMenus(except) {
                root.find('.wjportal-rc-subtoggle[aria-expanded=\"true\"]').each(function () {
                    if (this === except) { return; }
                    $(this).attr('aria-expanded', 'false');
                    $(document.getElementById($(this).attr('aria-controls'))).prop('hidden', true);
                    $(this).closest('.wjportal-rc-tile').removeClass('is-open');
                });
            }
            function matches(el, t) {
                return !t || String(el.attr('data-rc-search') || '').toLowerCase().indexOf(t) !== -1;
            }
            function apply() {
                var t = term.toLowerCase(), shown = 0;
                root.find('.wjportal-rc-tile').each(function () {
                    var el = $(this);
                    var ok = (filter === 'all' || el.attr('data-rc-filled') === '1') && matches(el, t);
                    el.prop('hidden', !ok);
                    if (ok) { shown++; }
                });
                root.find('.wjportal-rc-card').each(function () {
                    $(this).prop('hidden', !matches($(this), t));
                });
                var fs = root.find('.wjportal-rc-filled-section');
                fs.prop('hidden', fs.find('.wjportal-rc-card').not('[hidden]').length === 0);
                root.find('.wjportal-rc-nomatch').prop('hidden', shown > 0);
                closeMenus();
            }
            function closePopup() {
                if (pop.prop('hidden')) { return; }
                pop.prop('hidden', true);
                popBg.prop('hidden', true);
                if (lastMore) { lastMore.focus(); }
            }
            root.on('input', '.wjportal-rc-search-input', function () {
                term = $.trim(this.value);
                apply();
            });
            root.on('click', '.wjportal-rc-tab', function () {
                if (this.disabled) { return; }
                filter = $(this).attr('data-rc-filter');
                root.find('.wjportal-rc-tab').removeClass('is-current').attr('aria-pressed', 'false');
                $(this).addClass('is-current').attr('aria-pressed', 'true');
                apply();
            });
            root.on('click', '.wjportal-rc-subtoggle', function (e) {
                e.stopPropagation();
                var open = $(this).attr('aria-expanded') === 'true';
                closeMenus(this);
                $(this).attr('aria-expanded', open ? 'false' : 'true');
                $(document.getElementById($(this).attr('aria-controls'))).prop('hidden', open);
                $(this).closest('.wjportal-rc-tile').toggleClass('is-open', !open);
            });
            $(document).on('click', function (e) {
                if (!$(e.target).closest('.wjportal-rc-menu, .wjportal-rc-subtoggle').length) { closeMenus(); }
            });
            $(document).on('keydown', function (e) {
                if (e.key === 'Escape') { closeMenus(); closePopup(); }
            });
            root.on('click', '.wjportal-rc-more', function (e) {
                e.preventDefault();
                var btn = $(this);
                lastMore = btn.closest('.wjportal-rc-tile').find('.wjportal-rc-subtoggle').get(0) || null; // the list closes, so focus returns to its toggle
                var post = {action: 'wpjobportal_ajax', wpjobportalme: 'category', task: 'getsubcategorypopup', category: btn.attr('data-rc-alias'), page_id: root.attr('data-rc-pageid'), '_wpnonce': root.attr('data-rc-nonce')};
                if (root.attr('data-rc-kind') === 'resume') { post.resume = 1; }
                $.post(ajaxurl, post, function (data) {
                    if (!data) { return; }
                    var showCount = pop.attr('data-rc-showcount') === '1';
                    var list = pop.find('.wjportal-rc-pop-list').empty();
                    var doc = document.implementation.createHTMLDocument(''), wrap = $(doc.createElement('div')).append($.parseHTML(String(data), doc)); /* inert document: nothing in the reply runs */
                    wrap.children('.wjportal-by-sub-catagory').children('.wjportal-by-category-wrp').each(function () {
                        var link = $(this).children('a').first();
                        var title = $.trim(link.find('.wjportal-by-category-item-title').first().text());
                        var num = $.trim(link.find('.wjportal-by-category-item-number').first().text()).replace(/[()]/g, '');
                        var href = link.attr('href') || '#';
                        if (!/^(https?:)?\\/\\//i.test(href) && href.charAt(0) !== '/' && href.charAt(0) !== '?') { href = '#'; }
                        var row = $('<a class=\"wjportal-rc-pop-item\"></a>').attr('href', href).append($('<span></span>').text(title));
                        if (showCount && num !== '') {
                            row.append($('<span class=\"wjportal-rc-count\"></span>').toggleClass('is-filled', parseInt(num, 10) > 0).text(num));
                        }
                        list.append(row);
                    });
                    pop.find('.wjportal-rc-pop-title').text(btn.attr('data-rc-title') || '');
                    pop.find('.wjportal-rc-pop-sub').text(btn.attr('data-rc-subs') || '');
                    closeMenus();
                    popBg.prop('hidden', false);
                    pop.prop('hidden', false);
                    pop.find('.wjportal-rc-pop-close').trigger('focus');
                });
            });
            root.on('click', '.wjportal-rc-pop-close, .wjportal-rc-pop-bg', closePopup);
        });
    })(jQuery);
    ";
    wp_add_inline_script('wpjobportal-inline-handle', $wpjobportal_bc_js);
    return true;
}

// ---- page markup ----
$wpjobportal_bc_isresume = ($wpjobportal_bc_kind === 'resume');
$wpjobportal_bc_cfg = isset(wpjobportal::$_data['config']) && is_array(wpjobportal::$_data['config']) ? wpjobportal::$_data['config'] : array();
$wpjobportal_bc_countkey = $wpjobportal_bc_isresume ? 'categories_numberofresumes' : 'categories_numberofjobs';
$wpjobportal_bc_showcount = (isset($wpjobportal_bc_cfg[$wpjobportal_bc_countkey]) && $wpjobportal_bc_cfg[$wpjobportal_bc_countkey] == 1);
$wpjobportal_bc_cols = !empty($wpjobportal_bc_cfg['categories_colsperrow']) ? (int) ceil($wpjobportal_bc_cfg['categories_colsperrow']) : 3;
if ($wpjobportal_bc_cols < 1 || $wpjobportal_bc_cols > 6) {
    $wpjobportal_bc_cols = 3;
}
$wpjobportal_bc_limit = (isset($wpjobportal_bc_cfg['subcategory_limit']) && $wpjobportal_bc_cfg['subcategory_limit'] != '') ? (int) ceil($wpjobportal_bc_cfg['subcategory_limit']) : 3;
$wpjobportal_bc_cats = (isset(wpjobportal::$_data[0]) && is_array(wpjobportal::$_data[0])) ? wpjobportal::$_data[0] : array();
$wpjobportal_bc_pageid = wpjobportal::wpjobportal_getPageid();
$wpjobportal_bc_link = static function ($wpjobportal_alias) use ($wpjobportal_bc_isresume, $wpjobportal_bc_pageid) {
    if ($wpjobportal_bc_isresume) {
        return wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resume', 'wpjobportallt' => 'resumes', 'category' => $wpjobportal_alias, 'wpjobportalpageid' => $wpjobportal_bc_pageid));
    }
    return wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'jobs', 'category' => $wpjobportal_alias)); // same link the old Jobs By Categories page used
};
$wpjobportal_bc_items = static function ($wpjobportal_n) use ($wpjobportal_bc_isresume) {
    $wpjobportal_n = (int) $wpjobportal_n;
    return $wpjobportal_bc_isresume
        ? sprintf(_n('%s resume', '%s resumes', $wpjobportal_n, 'wp-job-portal'), number_format_i18n($wpjobportal_n))
        : sprintf(_n('%s job', '%s jobs', $wpjobportal_n, 'wp-job-portal'), number_format_i18n($wpjobportal_n));
};
$wpjobportal_bc_subs_label = static function ($wpjobportal_n) {
    $wpjobportal_n = (int) $wpjobportal_n;
    return sprintf(_n('%s subcategory', '%s subcategories', $wpjobportal_n, 'wp-job-portal'), number_format_i18n($wpjobportal_n));
};
$wpjobportal_bc_with = $wpjobportal_bc_isresume ? __('With Resumes', 'wp-job-portal') : __('With Jobs', 'wp-job-portal');
$wpjobportal_bc_view = $wpjobportal_bc_isresume ? __('View Resumes', 'wp-job-portal') : __('View Jobs', 'wp-job-portal');
$wpjobportal_bc_total = 0;
$wpjobportal_bc_filled = array();
foreach ($wpjobportal_bc_cats as $wpjobportal_bc_c) {
    $wpjobportal_bc_c->rc_count = (int) $wpjobportal_bc_c->totaljobs + (int) $wpjobportal_bc_c->total_sub_jobs;
    $wpjobportal_bc_total += $wpjobportal_bc_c->rc_count;
    if ($wpjobportal_bc_c->rc_count > 0) {
        $wpjobportal_bc_filled[] = $wpjobportal_bc_c;
    }
}
// Owner A (3 Dec): the "With ..." section shows at most 3 cards, the categories with the most items (ties keep the admin order);
// the "With ..." tab still lists every category that has items.
$wpjobportal_bc_top = $wpjobportal_bc_filled;
$wpjobportal_bc_order = array();
foreach ($wpjobportal_bc_top as $wpjobportal_bc_k => $wpjobportal_bc_c) {
    $wpjobportal_bc_order[$wpjobportal_bc_k] = array(-$wpjobportal_bc_c->rc_count, $wpjobportal_bc_k);
}
uksort($wpjobportal_bc_top, static function ($wpjobportal_a, $wpjobportal_b) use ($wpjobportal_bc_order) {
    return $wpjobportal_bc_order[$wpjobportal_a] <=> $wpjobportal_bc_order[$wpjobportal_b];
});
$wpjobportal_bc_top = array_slice($wpjobportal_bc_top, 0, 3);
$wpjobportal_bc_svg_tags = array('svg' => array('width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'aria-hidden' => true, 'focusable' => true), 'path' => array('d' => true), 'circle' => array('cx' => true, 'cy' => true, 'r' => true), 'rect' => array('x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true));
$wpjobportal_bc_folder = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>';
$wpjobportal_bc_viewicon = $wpjobportal_bc_isresume
    ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path><path d="M14 3v6h6M8 13h8M8 17h5"></path></svg>'
    : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><rect x="3" y="7" width="18" height="13" rx="2"></rect><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>';
?>
<div class="wjportal-main-up-wrapper wjportal-rc-eleg wjportal-rc-<?php echo esc_attr($wpjobportal_bc_kind); ?>" data-rc-kind="<?php echo esc_attr($wpjobportal_bc_kind); ?>" data-rc-pageid="<?php echo esc_attr($wpjobportal_bc_pageid); ?>" data-rc-nonce="<?php echo esc_attr(wp_create_nonce('get-subcategory-popup')); ?>">
<?php
if ($wpjobportal_bc_isresume) {
    // 2.9.3 (4 Dec): the head stays above the "not logged in" message (templates/eleg-gate-head.php)
    if (!WPJOBPORTALincluder::getTemplate('templates/eleg-gate-head', array('wpjobportal_module' => 'resume', 'wpjobportal_title_module' => 'resumebycatagory', 'wpjobportal_title_layout' => 'resumebycatagory'))) {
        echo '</div>';
        return true;
    }
} else {
    $wpjobportal_bc_msgkey = WPJOBPORTALincluder::getJSModel('job')->getMessagekey();
    WPJOBPORTALMessages::getLayoutMessage($wpjobportal_bc_msgkey);
}
?>
<div class="wjportal-main-wrapper wjportal-clearfix">
    <?php if (wpjobportal::$_error_flag == null) { ?>
        <div class="wjportal-page-header">
            <div class="wjportal-page-header-cnt">
                <?php
                WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back'));
                $wpjobportal_bc_titlekey = $wpjobportal_bc_isresume ? 'resumebycatagory' : 'jobbycatagory';
                WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => $wpjobportal_bc_titlekey, 'wpjobportal_layout' => $wpjobportal_bc_titlekey));
                if (!empty($wpjobportal_bc_cats)) {
                    $wpjobportal_bc_sum = sprintf(_n('%s category', '%s categories', count($wpjobportal_bc_cats), 'wp-job-portal'), number_format_i18n(count($wpjobportal_bc_cats)));
                    if ($wpjobportal_bc_showcount) {
                        $wpjobportal_bc_sum = sprintf(
                            /* translators: 1: number of categories, 2: number of resumes or jobs */
                            __('%1$s · %2$s', 'wp-job-portal'),
                            $wpjobportal_bc_sum,
                            $wpjobportal_bc_items($wpjobportal_bc_total)
                        );
                    } ?>
                    <p class="wjportal-rc-summary"><?php echo esc_html($wpjobportal_bc_sum); ?></p>
                <?php } ?>
            </div>
            <?php if (!empty($wpjobportal_bc_cats)) { ?>
                <div class="wjportal-header-actions wjportal-rc-tools">
                    <label class="wjportal-rc-search">
                        <span class="wjportal-rc-sr"><?php echo esc_html__('Find a category', 'wp-job-portal'); ?></span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.3-4.3"></path></svg>
                        <input type="search" class="wjportal-rc-search-input" placeholder="<?php echo esc_attr__('Find a category', 'wp-job-portal'); ?>" autocomplete="off">
                    </label>
                    <?php if ($wpjobportal_bc_showcount) { ?>
                        <div class="wjportal-rc-tabs" role="group" aria-label="<?php echo esc_attr__('Show', 'wp-job-portal'); ?>">
                            <button type="button" class="wjportal-rc-tab is-current" data-rc-filter="all" aria-pressed="true"><?php echo esc_html__('All', 'wp-job-portal'); ?> <span><?php echo esc_html(number_format_i18n(count($wpjobportal_bc_cats))); ?></span></button>
                            <button type="button" class="wjportal-rc-tab<?php echo empty($wpjobportal_bc_filled) ? ' is-empty' : ''; ?>" data-rc-filter="filled" aria-pressed="false"<?php echo empty($wpjobportal_bc_filled) ? ' disabled' : ''; ?>><?php echo esc_html($wpjobportal_bc_with); ?> <span><?php echo esc_html(number_format_i18n(count($wpjobportal_bc_filled))); ?></span></button>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
        <div class="wjportal-rc-pop-bg" hidden></div>
        <div class="wjportal-rc-pop" role="dialog" aria-modal="true" aria-labelledby="wjportal-rc-pop-title" hidden data-rc-showcount="<?php echo $wpjobportal_bc_showcount ? '1' : '0'; ?>">
            <div class="wjportal-rc-pop-head">
                <span class="wjportal-rc-folder"><?php echo wp_kses($wpjobportal_bc_folder, $wpjobportal_bc_svg_tags); ?></span>
                <span class="wjportal-rc-pop-titles"><span class="wjportal-rc-pop-title" id="wjportal-rc-pop-title"></span><span class="wjportal-rc-pop-sub"></span></span>
                <button type="button" class="wjportal-rc-pop-close" aria-label="<?php echo esc_attr__('Close', 'wp-job-portal'); ?>"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"></path></svg></button>
            </div>
            <div class="wjportal-rc-pop-list"></div>
        </div>
        <?php if (empty($wpjobportal_bc_cats)) {
            WPJOBPORTALlayout::getNoRecordFound();
        } else { ?>
            <?php if ($wpjobportal_bc_showcount && !empty($wpjobportal_bc_filled)) { ?>
                <section class="wjportal-rc-section wjportal-rc-filled-section">
                    <h2 class="wjportal-rc-section-title"><?php echo esc_html($wpjobportal_bc_with); ?> <span><?php
                        if (count($wpjobportal_bc_filled) > count($wpjobportal_bc_top)) {
                            /* translators: 1: categories shown, 2: all categories that have items */
                            echo esc_html(sprintf(__('Top %1$s of %2$s', 'wp-job-portal'), number_format_i18n(count($wpjobportal_bc_top)), number_format_i18n(count($wpjobportal_bc_filled))));
                        } else {
                            echo esc_html(sprintf(_n('%s category', '%s categories', count($wpjobportal_bc_filled), 'wp-job-portal'), number_format_i18n(count($wpjobportal_bc_filled))));
                        } ?></span></h2>
                    <?php foreach ($wpjobportal_bc_top as $wpjobportal_bc_c) {
                        $wpjobportal_bc_url = $wpjobportal_bc_link($wpjobportal_bc_c->aliasid);
                        $wpjobportal_bc_title = wpjobportal::wpjobportal_getVariableValue($wpjobportal_bc_c->cat_title);
                        $wpjobportal_bc_subs = !empty($wpjobportal_bc_c->subcat) ? $wpjobportal_bc_c->subcat : array();
                        $wpjobportal_bc_subn = isset($wpjobportal_bc_c->subcat_count) ? (int) $wpjobportal_bc_c->subcat_count : count($wpjobportal_bc_subs);
                        $wpjobportal_bc_search = $wpjobportal_bc_title;
                        foreach ($wpjobportal_bc_subs as $wpjobportal_bc_s) {
                            $wpjobportal_bc_search .= ' ' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_bc_s->cat_title);
                        } ?>
                        <article class="wjportal-rc-card" data-rc-search="<?php echo esc_attr($wpjobportal_bc_search); ?>">
                            <span class="wjportal-rc-folder is-large"><?php echo wp_kses(str_replace(array('width="18"', 'height="18"'), array('width="24"', 'height="24"'), $wpjobportal_bc_folder), $wpjobportal_bc_svg_tags); ?></span>
                            <div class="wjportal-rc-card-body">
                                <div class="wjportal-rc-card-head">
                                    <a class="wjportal-rc-card-title" href="<?php echo esc_url($wpjobportal_bc_url); ?>"><?php echo wpjobportal::wpjobportal_categoryNameHtml($wpjobportal_bc_title, false); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper ?></a>
                                    <span class="wjportal-rc-card-meta"><strong><?php echo esc_html($wpjobportal_bc_items($wpjobportal_bc_c->rc_count)); ?></strong><?php if ($wpjobportal_bc_subn > 0) { echo ' · ' . esc_html($wpjobportal_bc_subs_label($wpjobportal_bc_subn)); } ?></span>
                                </div>
                                <?php if (!empty($wpjobportal_bc_subs)) { ?>
                                    <div class="wjportal-rc-chips">
                                        <?php foreach ($wpjobportal_bc_subs as $wpjobportal_bc_s) { ?>
                                            <a class="wjportal-rc-chip" href="<?php echo esc_url($wpjobportal_bc_link($wpjobportal_bc_s->aliasid)); ?>"><span><?php echo wpjobportal::wpjobportal_categoryNameHtml($wpjobportal_bc_s->cat_title); ?></span><span class="wjportal-rc-count<?php echo ((int) $wpjobportal_bc_s->totaljobs > 0) ? ' is-filled' : ''; ?>"><?php echo esc_html(number_format_i18n((int) $wpjobportal_bc_s->totaljobs)); ?></span></a>
                                        <?php } ?>
                                    </div>
                                <?php } ?>
                            </div>
                            <a class="wjportal-rc-view" href="<?php echo esc_url($wpjobportal_bc_url); ?>"><?php echo wp_kses($wpjobportal_bc_viewicon, $wpjobportal_bc_svg_tags); ?><span><?php echo esc_html($wpjobportal_bc_view); ?></span></a>
                        </article>
                    <?php } ?>
                </section>
            <?php } ?>
            <section class="wjportal-rc-section">
                <h2 class="wjportal-rc-section-title"><?php echo esc_html__('All Categories', 'wp-job-portal'); ?> <span><?php echo esc_html(number_format_i18n(count($wpjobportal_bc_cats))); ?></span></h2>
                <div class="wjportal-rc-grid" style="--wpjp-rc-cols: <?php echo esc_attr($wpjobportal_bc_cols); ?>; --wpjp-rc-cols-md: <?php echo esc_attr(min($wpjobportal_bc_cols, 2)); ?>;">
                    <?php foreach ($wpjobportal_bc_cats as $wpjobportal_bc_c) {
                        $wpjobportal_bc_url = $wpjobportal_bc_link($wpjobportal_bc_c->aliasid);
                        $wpjobportal_bc_title = wpjobportal::wpjobportal_getVariableValue($wpjobportal_bc_c->cat_title);
                        $wpjobportal_bc_subs = !empty($wpjobportal_bc_c->subcat) ? $wpjobportal_bc_c->subcat : array();
                        $wpjobportal_bc_subn = isset($wpjobportal_bc_c->subcat_count) ? (int) $wpjobportal_bc_c->subcat_count : count($wpjobportal_bc_subs);
                        $wpjobportal_bc_menuid = 'wjportal-rc-menu-' . (int) $wpjobportal_bc_c->categoryid;
                        $wpjobportal_bc_search = $wpjobportal_bc_title;
                        foreach ($wpjobportal_bc_subs as $wpjobportal_bc_s) {
                            $wpjobportal_bc_search .= ' ' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_bc_s->cat_title);
                        }
                        $wpjobportal_bc_isfilled = ($wpjobportal_bc_showcount && $wpjobportal_bc_c->rc_count > 0); ?>
                        <div class="wjportal-rc-tile<?php echo $wpjobportal_bc_isfilled ? ' is-filled' : ''; ?>" data-rc-search="<?php echo esc_attr($wpjobportal_bc_search); ?>" data-rc-filled="<?php echo ($wpjobportal_bc_c->rc_count > 0) ? '1' : '0'; ?>">
                            <span class="wjportal-rc-folder"><?php echo wp_kses($wpjobportal_bc_folder, $wpjobportal_bc_svg_tags); ?></span>
                            <div class="wjportal-rc-tile-body">
                                <a class="wjportal-rc-name" href="<?php echo esc_url($wpjobportal_bc_url); ?>"><?php echo wpjobportal::wpjobportal_categoryNameHtml($wpjobportal_bc_title, false); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper ?></a>
                                <?php if (!empty($wpjobportal_bc_subs)) { ?>
                                    <button type="button" class="wjportal-rc-subtoggle" aria-expanded="false" aria-controls="<?php echo esc_attr($wpjobportal_bc_menuid); ?>"><?php echo esc_html($wpjobportal_bc_subs_label($wpjobportal_bc_subn)); ?><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"></path></svg></button>
                                <?php } ?>
                            </div>
                            <?php if ($wpjobportal_bc_showcount) { ?>
                                <span class="wjportal-rc-count<?php echo $wpjobportal_bc_isfilled ? ' is-filled' : ''; ?>"><?php echo esc_html(number_format_i18n($wpjobportal_bc_c->rc_count)); ?></span>
                            <?php } ?>
                            <?php if (!empty($wpjobportal_bc_subs)) { ?>
                                <div class="wjportal-rc-menu" id="<?php echo esc_attr($wpjobportal_bc_menuid); ?>" hidden>
                                    <?php foreach ($wpjobportal_bc_subs as $wpjobportal_bc_s) { ?>
                                        <a class="wjportal-rc-item" href="<?php echo esc_url($wpjobportal_bc_link($wpjobportal_bc_s->aliasid)); ?>"><span><?php echo wpjobportal::wpjobportal_categoryNameHtml($wpjobportal_bc_s->cat_title); ?></span><?php if ($wpjobportal_bc_showcount) { ?><span class="wjportal-rc-count<?php echo ((int) $wpjobportal_bc_s->totaljobs > 0) ? ' is-filled' : ''; ?>"><?php echo esc_html(number_format_i18n((int) $wpjobportal_bc_s->totaljobs)); ?></span><?php } ?></a>
                                    <?php } ?>
                                    <?php if (count($wpjobportal_bc_subs) >= $wpjobportal_bc_limit) { ?>
                                        <span class="wjportal-rc-menu-line" aria-hidden="true"></span>
                                        <button type="button" class="wjportal-rc-more" data-rc-alias="<?php echo esc_attr($wpjobportal_bc_c->aliasid); ?>" data-rc-title="<?php echo esc_attr($wpjobportal_bc_title); ?>" data-rc-subs="<?php echo esc_attr($wpjobportal_bc_subs_label($wpjobportal_bc_subn)); ?>"><?php echo esc_html__('Show More', 'wp-job-portal'); ?><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"></path></svg></button>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>
                <div class="wjportal-rc-nomatch" hidden>
                    <span class="wjportal-rc-nomatch-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.3-4.3"></path></svg></span>
                    <span class="wjportal-rc-nomatch-title"><?php echo esc_html__('No Categories Found', 'wp-job-portal'); ?></span>
                    <span class="wjportal-rc-nomatch-text"><?php echo esc_html__('Try another word, or show all categories.', 'wp-job-portal'); ?></span>
                </div>
            </section>
        <?php } ?>
    <?php } else {
        echo wp_kses_post(wpjobportal::$_error_flag_message);
    } ?>
</div>
</div>
<?php
return true;
