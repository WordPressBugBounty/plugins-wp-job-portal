<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * 2.9.3 board 12 (Elegant): Add / Edit Resume page header, around the page title (templates/pagetitle).
 * 'open'  = back link to My Resumes (signed-in job seekers only).
 * 'close' = one status line (edit only) and the View Resume button (edit only).
 *
 * @param string $wpjobportal_rf_part 'open' or 'close'
 */
$wpjobportal_rf_part = isset($wpjobportal_rf_part) ? $wpjobportal_rf_part : 'open';
$wpjobportal_rf_resume = isset(wpjobportal::$_data[0]['personal_section']) ? wpjobportal::$_data[0]['personal_section'] : null;
$wpjobportal_rf_visitor = WPJOBPORTALrequest::hasCookie('wpjobportal_apply_visitor') && !is_user_logged_in();
$wpjobportal_rf_member = is_user_logged_in() && !$wpjobportal_rf_visitor;

if ($wpjobportal_rf_part === 'open') {
    echo '<div class="wjportal-jf-head"><div class="wjportal-jf-headtext">';
    if ($wpjobportal_rf_member) {
        if (in_array('multiresume', wpjobportal::$_active_addons)) {
            $wpjobportal_rf_back = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'multiresume', 'wpjobportallt' => 'myresumes'));
        } else {
            $wpjobportal_rf_back = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resume', 'wpjobportallt' => 'myresumes'));
        }
        echo WPJOBPORTALbreadcrumbs::getPageBack($wpjobportal_rf_back, __('My Resumes', 'wp-job-portal'), 'wjportal-jf-back'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 2.9.4 (owner A, 9 Dec 2026): setting decides trail/back link; escaped inside getPageBack()
    }
    return;
}

if (!empty($wpjobportal_rf_resume->id)) {
    $wpjobportal_rf_parts = array();
    if (!empty($wpjobportal_rf_resume->application_title)) {
        $wpjobportal_rf_parts[] = esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_rf_resume->application_title));
    }
    $wpjobportal_rf_status = isset($wpjobportal_rf_resume->status) ? (int) $wpjobportal_rf_resume->status : 1;
    if ($wpjobportal_rf_status === 0) {
        $wpjobportal_rf_parts[] = esc_html__('Waiting For Approval', 'wp-job-portal');
    } elseif ($wpjobportal_rf_status === -1) {
        $wpjobportal_rf_parts[] = esc_html__('Rejected', 'wp-job-portal');
    } elseif ($wpjobportal_rf_status === 3) {
        $wpjobportal_rf_parts[] = esc_html__('Pending Payment', 'wp-job-portal');
    } else {
        $wpjobportal_rf_parts[] = esc_html__('Published', 'wp-job-portal');
    }
    if (!empty($wpjobportal_rf_resume->searchable)) {
        $wpjobportal_rf_parts[] = esc_html__('Searchable', 'wp-job-portal');
    }
    echo '<p class="wjportal-jf-status">' . implode(' · ', $wpjobportal_rf_parts) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- parts escaped above
} else {
    // 2.9.3 one line under every heading (owner A, 1 Dec): a new resume says what it is for.
    echo '<p class="wjportal-jf-status">' . esc_html__('Fill in your details so employers can find you.', 'wp-job-portal') . '</p>';
}
echo '</div>';
if (!empty($wpjobportal_rf_resume->id) && $wpjobportal_rf_member) {
    $wpjobportal_rf_view = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resume', 'wpjobportallt' => 'viewresume', 'wpjobportalid' => $wpjobportal_rf_resume->id, 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid()));
    echo '<a class="wjportal-jf-preview-btn" href="' . esc_url($wpjobportal_rf_view) . '" target="_blank" rel="noopener"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>' . esc_html__('View Resume', 'wp-job-portal') . '</a>';
}
echo '</div>';
