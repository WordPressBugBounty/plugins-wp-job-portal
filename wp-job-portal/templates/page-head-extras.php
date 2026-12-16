<?php
if (!defined('ABSPATH')) die('Restricted Access');
/**
 * 2.9.3 One page head on every page, both designs (owner A, 1 Dec 2026): a "‹ Back" link above
 * the heading and one short line under it.
 *
 * Args:
 *   wpjobportal_part        'back' or 'sub'
 *   wpjobportal_back_url    back: where the link goes (default: the user's dashboard)
 *   wpjobportal_back_label  back: link text, already translated (default "Dashboard")
 *   wpjobportal_sub         sub: the line, plain text, already translated
 */
$wpjobportal_ph_part = isset($wpjobportal_part) ? $wpjobportal_part : '';

if ($wpjobportal_ph_part === 'back') {
    $wpjobportal_ph_url = isset($wpjobportal_back_url) ? $wpjobportal_back_url : '';
    if ($wpjobportal_ph_url === '') {
        $wpjobportal_ph_me = WPJOBPORTALincluder::getObjectClass('user')->isemployer() ? 'employer' : 'jobseeker';
        // 2.9.4 (owner yes, 8 Dec 2026): an add-on may say whose dashboard this is - a Recruit Suite recruiter is neither
        // employer nor job seeker, and "Dashboard" led to the job seeker panel, an error page for them.
        $wpjobportal_ph_me_f = apply_filters('wpjobportal_page_back_dashboard', $wpjobportal_ph_me);
        if (in_array($wpjobportal_ph_me_f, array('employer', 'jobseeker'), true)) {
            $wpjobportal_ph_me = $wpjobportal_ph_me_f;
        }
        $wpjobportal_ph_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => $wpjobportal_ph_me, 'wpjobportallt' => 'controlpanel'));
    }
    $wpjobportal_ph_label = !empty($wpjobportal_back_label) ? $wpjobportal_back_label : __('Dashboard', 'wp-job-portal');
    // 2.9.4 (owner A, 9 Dec 2026): the "Show Breadcrumbs" setting decides - Standard trail, Elegant back link, off = none.
    echo WPJOBPORTALbreadcrumbs::getPageBack($wpjobportal_ph_url, $wpjobportal_ph_label); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside getPageBack()
} elseif ($wpjobportal_ph_part === 'sub' && !empty($wpjobportal_sub)) {
    echo '<p class="wjportal-page-sub">' . esc_html($wpjobportal_sub) . '</p>';
}
