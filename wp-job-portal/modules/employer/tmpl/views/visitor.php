<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * 2.9.4 Employer visitor dashboard, Elegant (owner, 7 Dec 2026). The content column for a visitor, in the classes of
 * the signed-in dashboards (Get Started, panels, Quick Links tiles): Get Started with Register first, then what a
 * visitor can open without an account (the menu's own checks).
 *
 * Args: wpjobportal_vis_register (url), wpjobportal_vis_design 'eleg'|'std' (each design's own dashboard classes).
 */
$wpjobportal_vis_register = isset($wpjobportal_vis_register) ? (string) $wpjobportal_vis_register : '';
$wpjobportal_vis_design = (isset($wpjobportal_vis_design) && $wpjobportal_vis_design === 'eleg') ? 'eleg' : 'std';
$wpjobportal_vis_svg = function ($wpjobportal_d, $wpjobportal_size = 16) {
    return '<svg width="' . absint($wpjobportal_size) . '" height="' . absint($wpjobportal_size) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr($wpjobportal_d) . '"/></svg>';
};
$wpjobportal_vis_steps = array(
    array(__('Create Your Account', 'wp-job-portal'), __('It is free and takes a minute.', 'wp-job-portal')),
    array(__('Add Your Company', 'wp-job-portal'), __('Candidates see who is hiring.', 'wp-job-portal')),
    array(__('Post A Job', 'wp-job-portal'), __('Applications come straight to you.', 'wp-job-portal')),
);
$wpjobportal_vis_links = array();
$wpjobportal_vis_visitor_post = (int) wpjobportal::$_config->getConfigValue('visitor_can_post_job') === 1;
if ($wpjobportal_vis_visitor_post) {
    $wpjobportal_vis_links[] = array('M12 8v8M8 12h8M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z', __('Post A Job', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'addjob')));
}
if (in_array('resumesearch', wpjobportal::$_active_addons) && wpjobportal_employercheckLinks('resumesearch')) {
    $wpjobportal_vis_links[] = array('M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4.3-4.3', __('Resume Search', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resumesearch', 'wpjobportallt' => 'resumesearch')));
}
if (wpjobportal_employercheckLinks('resumebycategory')) {
    $wpjobportal_vis_links[] = array('M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z', __('Resumes By Categories', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resume', 'wpjobportallt' => 'resumebycategory')));
}
?>
<section class="wjportal-get-started" aria-labelledby="wjportal-get-started-title">
    <div class="wjportal-get-started-head">
        <h2 id="wjportal-get-started-title"><?php echo esc_html__('Get Started', 'wp-job-portal'); ?></h2>
    </div>
    <ol class="wjportal-get-started-steps">
        <?php foreach ($wpjobportal_vis_steps as $wpjobportal_vis_i => $wpjobportal_vis_s) { ?>
            <li class="<?php echo $wpjobportal_vis_i === 0 ? 'is-next' : ''; ?>">
                <span class="wjportal-gs-num" aria-hidden="true"><?php echo esc_html($wpjobportal_vis_i + 1); ?></span>
                <span class="wjportal-gs-text"><strong><?php echo esc_html($wpjobportal_vis_s[0]); ?></strong><small><?php echo esc_html($wpjobportal_vis_s[1]); ?></small></span>
                <?php if ($wpjobportal_vis_i === 0 && $wpjobportal_vis_register !== '') { ?><a class="wjportal-gs-btn" href="<?php echo esc_url($wpjobportal_vis_register); ?>"><?php echo esc_html__('Register', 'wp-job-portal'); ?></a><?php } ?>
            </li>
        <?php } ?>
    </ol>
</section>
<?php if (!empty($wpjobportal_vis_links)) { ?>
<div class="wjportal-dash wjportal-dash-<?php echo esc_attr($wpjobportal_vis_design); ?> wjportal-dash-visitor">
    <section class="wjportal-dash-panel wpjp-dash-rc wjportal-dash-qlinks" aria-labelledby="wjportal-dash-ql-title">
        <div class="wjportal-dash-phead"><h2 id="wjportal-dash-ql-title"><?php echo esc_html__('Quick Links', 'wp-job-portal'); ?></h2></div>
        <ul class="wpjp-dash-rc-links">
            <?php foreach ($wpjobportal_vis_links as $wpjobportal_vis_l) { ?>
                <li><a href="<?php echo esc_url($wpjobportal_vis_l[2]); ?>">
                    <span class="wpjp-dash-rc-ic"><?php echo $wpjobportal_vis_svg($wpjobportal_vis_l[0]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></span>
                    <span class="wpjp-dash-rc-lab"><?php echo esc_html($wpjobportal_vis_l[1]); ?></span>
                    <span class="wpjp-dash-rc-chev"><?php echo $wpjobportal_vis_svg('M9 18l6-6-6-6'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></span>
                </a></li>
            <?php } ?>
        </ul>
    </section>
</div>
<?php }
// New Jobs By Month: the site's hiring activity, the job seeker dashboard's own panel (and data: job types + months).
if (wpjobportal_employercheckLinks('jobs_graph')) {
    WPJOBPORTALincluder::getJSModel('jobseeker')->getGraphDataNew();
    WPJOBPORTALincluder::getTemplate('jobseeker/views/dashboard', array(
        'wpjobportal_dash_design' => $wpjobportal_vis_design,
        'wpjobportal_dash_visitor' => 1,
        'wpjobportal_dash_chart_only' => 1,
        'wpjobportal_dash_graph' => empty(wpjobportal::$_data['shortcode_option_hide_graph']),
    ));
}
