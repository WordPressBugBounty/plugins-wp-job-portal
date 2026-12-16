<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
/*
 * 2.9.3 Standard (owner A, 7 Dec 2026): Jobs By Types and Jobs By Cities = Jobs By Categories Standard (board 13 Standard,
 * .wjportal-catpage-std in style.css): heading + 2px primary line, tiles in the "per row" grid, icon (clock / pin), name,
 * count pill, tint when the item has jobs. No back link and no Find box, like Categories. Same links, settings, stop
 * check (templates/header) and empty message as the old pages; the bundled theme keeps the old page.
 *
 * Args:
 *   wpjobportal_kind       'type' or 'city'
 *   wpjobportal_items      array of array('title' => string, 'url' => string, 'count' => int)
 *   wpjobportal_showcount  bool (admin setting: show the number of jobs)
 *   wpjobportal_perrow     int  (admin setting: items per row)
 */
$wpjobportal_sb_kind = (isset($wpjobportal_kind) && $wpjobportal_kind === 'city') ? 'city' : 'type';
$wpjobportal_sb_items = isset($wpjobportal_items) && is_array($wpjobportal_items) ? $wpjobportal_items : array();
$wpjobportal_sb_showcount = !empty($wpjobportal_showcount);
$wpjobportal_sb_cols = isset($wpjobportal_perrow) ? (int) ceil((float) $wpjobportal_perrow) : 3;
if ($wpjobportal_sb_cols < 1 || $wpjobportal_sb_cols > 100) {
    $wpjobportal_sb_cols = 3;
}
$wpjobportal_sb_svg = array('svg' => array('width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true), 'path' => array('d' => true), 'circle' => array('cx' => true, 'cy' => true, 'r' => true));
$wpjobportal_sb_icon = $wpjobportal_sb_kind === 'city'
    ? '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"></path><circle cx="12" cy="9.5" r="2.5"></circle></svg>'
    : '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>';
?>
<div class="wjportal-main-up-wrapper wjportal-catpage-std wjportal-bylist-std wjportal-bylist-<?php echo esc_attr($wpjobportal_sb_kind); ?>">
<?php
if (!WPJOBPORTALincluder::getTemplate('templates/header', array('wpjobportal_module' => 'job'))) {
    echo '</div>';
    return;
}
?>
<div class="wjportal-main-wrapper wjportal-clearfix">
    <div class="wjportal-page-header">
        <div class="wjportal-page-header-cnt">
            <?php
            // 2.9.4 (owner, 8 Dec 2026): "‹ Dashboard" as on Newest Jobs - signed-in job seekers and employers only.
            $wpjobportal_sb_user = WPJOBPORTALincluder::getObjectClass('user');
            if ($wpjobportal_sb_user->isjobseeker() || $wpjobportal_sb_user->isemployer()) {
                WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back'));
            }
            WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'job', 'wpjobportal_layout' => $wpjobportal_sb_kind === 'city' ? 'jobcities' : 'jobtype')); ?>
        </div>
    </div>
    <?php if (!empty($wpjobportal_sb_items)) { ?>
        <div id="wpjobportal-wrapper" class="wjportal-by-categories-main-wrp wjportal-job-by-categories-wrp" style="--wpjp-cat-cols: <?php echo esc_attr($wpjobportal_sb_cols); ?>; --wpjp-cat-cols-md: <?php echo esc_attr(min($wpjobportal_sb_cols, 2)); ?>;">
            <div class="wjportal-by-categories-row-wrp">
                <?php foreach ($wpjobportal_sb_items as $wpjobportal_sb_i) {
                    $wpjobportal_sb_n = (int) $wpjobportal_sb_i['count']; ?>
                    <div class="wjportal-by-category-wrp<?php echo ($wpjobportal_sb_showcount && $wpjobportal_sb_n > 0) ? ' is-filled' : ''; ?>">
                        <a href="<?php echo esc_url($wpjobportal_sb_i['url']); ?>" title="<?php echo esc_attr($wpjobportal_sb_i['title']); ?>">
                            <div class="wjportal-by-category-item">
                                <span class="wjportal-cat-folder" aria-hidden="true"><?php echo wp_kses($wpjobportal_sb_icon, $wpjobportal_sb_svg); ?></span>
                                <span class="wjportal-by-category-item-title"><?php echo esc_html($wpjobportal_sb_i['title']); ?></span>
                                <?php if ($wpjobportal_sb_showcount) { ?>
                                    <span class="wjportal-by-category-item-number"><?php echo esc_html(number_format_i18n($wpjobportal_sb_n)); ?></span>
                                <?php } ?>
                            </div>
                        </a>
                    </div>
                <?php } ?>
            </div>
        </div>
    <?php } else {
        WPJOBPORTALlayout::getNoRecordFound();
    } ?>
</div>
</div>
