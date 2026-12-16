<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * 2.9.4 Visitor dashboard, Elegant (owner, 7 Dec 2026): Login and Register as the header buttons, in the place and
 * style of the signed-in dashboard's header buttons (job seeker and employer control panels).
 *
 * Args: wpjobportal_vis_login (url), wpjobportal_vis_register (url).
 */
$wpjobportal_vis_btns = array(
    array('M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3', __('Login', 'wp-job-portal'), isset($wpjobportal_vis_login) ? $wpjobportal_vis_login : '', ' is-primary'),
    array('M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M8.5 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM20 8v6M23 11h-6', __('Register', 'wp-job-portal'), isset($wpjobportal_vis_register) ? $wpjobportal_vis_register : '', ''),
);
echo '<div class="wjportal-header-actions wjportal-dash-actions">';
foreach ($wpjobportal_vis_btns as $wpjobportal_vis_b) {
    if ($wpjobportal_vis_b[2] === '') {
        continue;
    }
    echo '<a class="wjportal-dash-btn' . esc_attr($wpjobportal_vis_b[3]) . '" href="' . esc_url($wpjobportal_vis_b[2]) . '"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr($wpjobportal_vis_b[0]) . '"/></svg>' . esc_html($wpjobportal_vis_b[1]) . '</a>';
}
echo '</div>';
