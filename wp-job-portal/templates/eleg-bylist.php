<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
/*
 * 2.9.3 Elegant (owner yes, 4 Dec 2026): Jobs By Types and Jobs By Cities in the same family as Jobs By Categories
 * (templates/eleg-bycategories.php, board 13): back link, heading, count line, one card per item (icon tile, name,
 * "N jobs", View Jobs). Same links, same "show job count" settings, same empty message as the old pages.
 *
 * Args:
 *   wpjobportal_kind   'type' or 'city'
 *   wpjobportal_items  array of array('title' => string, 'url' => string, 'count' => int)
 *   wpjobportal_showcount  bool (admin setting: show the number of jobs)
 *   wpjobportal_perrow     int  (admin setting: items per row; 2.9.4 owner A 7 Dec 2026, was always 1 in Elegant; 1-4 used)
 */
$wpjobportal_bl_kind = (isset($wpjobportal_kind) && $wpjobportal_kind === 'city') ? 'city' : 'type';
$wpjobportal_bl_items = isset($wpjobportal_items) && is_array($wpjobportal_items) ? $wpjobportal_items : array();
$wpjobportal_bl_showcount = !empty($wpjobportal_showcount);
$wpjobportal_bl_cols = isset($wpjobportal_perrow) ? (int) ceil((float) $wpjobportal_perrow) : 1;
$wpjobportal_bl_cols = max(1, min(4, $wpjobportal_bl_cols)); // a card with its View Jobs button needs the room
$wpjobportal_bl_svg = array('svg' => array('width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true), 'path' => array('d' => true), 'circle' => array('cx' => true, 'cy' => true, 'r' => true), 'rect' => array('x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true));
$wpjobportal_bl_icon = $wpjobportal_bl_kind === 'city'
    ? '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"></path><circle cx="12" cy="9.5" r="2.5"></circle></svg>'
    : '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>';
$wpjobportal_bl_viewicon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><rect x="3" y="7" width="18" height="13" rx="2"></rect><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>';
$wpjobportal_bl_jobs = 0;
foreach ($wpjobportal_bl_items as $wpjobportal_bl_i) {
    $wpjobportal_bl_jobs += (int) $wpjobportal_bl_i['count'];
}
?>
<div class="wjportal-main-up-wrapper wjportal-rc-eleg wjportal-rc-job wjportal-bylist-eleg wjportal-bylist-<?php echo esc_attr($wpjobportal_bl_kind); ?>">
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
            WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back'));
            WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'job', 'wpjobportal_layout' => $wpjobportal_bl_kind === 'city' ? 'jobcities' : 'jobtype'));
            if (!empty($wpjobportal_bl_items)) {
                $wpjobportal_bl_n = count($wpjobportal_bl_items);
                $wpjobportal_bl_sum = $wpjobportal_bl_kind === 'city'
                    ? sprintf(/* translators: %s: number of cities */ _n('%s city', '%s cities', $wpjobportal_bl_n, 'wp-job-portal'), number_format_i18n($wpjobportal_bl_n))
                    : sprintf(/* translators: %s: number of job types */ _n('%s job type', '%s job types', $wpjobportal_bl_n, 'wp-job-portal'), number_format_i18n($wpjobportal_bl_n));
                if ($wpjobportal_bl_showcount) {
                    $wpjobportal_bl_sum .= ' · ' . sprintf(/* translators: %s: number of jobs */ _n('%s job', '%s jobs', $wpjobportal_bl_jobs, 'wp-job-portal'), number_format_i18n($wpjobportal_bl_jobs));
                } ?>
                <p class="wjportal-rc-summary"><?php echo esc_html($wpjobportal_bl_sum); ?></p>
            <?php } ?>
        </div>
    </div>
    <?php if (!empty($wpjobportal_bl_items)) { ?>
        <section class="wjportal-rc-section wjportal-bylist-section<?php echo $wpjobportal_bl_cols > 1 ? ' wjportal-bylist-grid' : ''; ?>" style="--wpjp-rc-cols: <?php echo esc_attr($wpjobportal_bl_cols); ?>;">
            <?php foreach ($wpjobportal_bl_items as $wpjobportal_bl_i) { ?>
                <article class="wjportal-rc-card">
                    <span class="wjportal-rc-folder is-large"><?php echo wp_kses($wpjobportal_bl_icon, $wpjobportal_bl_svg); ?></span>
                    <div class="wjportal-rc-card-body">
                        <div class="wjportal-rc-card-head">
                            <a class="wjportal-rc-card-title" href="<?php echo esc_url($wpjobportal_bl_i['url']); ?>"><?php echo esc_html($wpjobportal_bl_i['title']); ?></a>
                            <?php if ($wpjobportal_bl_showcount) { ?>
                                <span class="wjportal-rc-card-meta"><strong><?php echo esc_html(sprintf(/* translators: %s: number of jobs */ _n('%s job', '%s jobs', (int) $wpjobportal_bl_i['count'], 'wp-job-portal'), number_format_i18n((int) $wpjobportal_bl_i['count']))); ?></strong></span>
                            <?php } ?>
                        </div>
                    </div>
                    <a class="wjportal-rc-view" href="<?php echo esc_url($wpjobportal_bl_i['url']); ?>"><?php echo wp_kses($wpjobportal_bl_viewicon, $wpjobportal_bl_svg); ?><span><?php echo esc_html__('View Jobs', 'wp-job-portal'); ?></span></a>
                </article>
            <?php } ?>
        </section>
    <?php } else {
        WPJOBPORTALlayout::getNoRecordFound();
    } ?>
</div>
</div>
