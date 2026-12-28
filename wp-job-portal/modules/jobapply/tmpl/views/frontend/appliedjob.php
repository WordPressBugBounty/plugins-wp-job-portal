<?php
if (!defined('ABSPATH')) die('Restricted Access');
/**
 * 2.9.3 My Applied Jobs card (mockup board 8: Elegant = 8c, Standard = 8d).
 *
 * This page used to borrow the shared job card (job/views/frontend/joblist),
 * which the Job List and My Jobs also use. It has its own card now, so a change
 * here can never move those two pages. Everything the old card showed is kept:
 * the resume used (or the name when the resume has no title), the status, the
 * Withdraw button (same handler, nonce and confirm), the cover letter title,
 * Make Payment, the match badge and the Recruit Suite updates link.
 *
 * @param object $wpjobportal_job One row of getMyAppliedJobs(): id is the application.
 */
if (!isset($wpjobportal_job) || !is_object($wpjobportal_job)) {
    return;
}
$wpjobportal_aj = $wpjobportal_job;
// 2.9.4 (owner B, 8 Dec 2026): the Standard Pay For Apply Job page prints this card too. Pay mode adds "Price 12$" to
// row 1 and puts the payment hook's Proceed To Payment / Cancel Payment in the button bar instead of the list buttons.
// Args: wpjobportal_aj_pay = array('price' => text, 'id' => alias for the hook, 'module' => ..., 'action' => ...).
$wpjobportal_aj_pay = (isset($wpjobportal_aj_pay) && is_array($wpjobportal_aj_pay)) ? $wpjobportal_aj_pay : null;
$wpjobportal_aj_elegant = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
$wpjobportal_aj_jobmodel = WPJOBPORTALincluder::getJSModel('job');

// --- Status ---------------------------------------------------------------
$wpjobportal_aj_apply = isset($wpjobportal_aj->applystatus) ? (int) $wpjobportal_aj->applystatus : WPJOBPORTAL_Application_Status::APPLY_ACTIVE;
$wpjobportal_aj_withdrawn = ($wpjobportal_aj_apply === WPJOBPORTAL_Application_Status::APPLY_WITHDRAWN);
$wpjobportal_aj_unpaid = ($wpjobportal_aj_apply === 3);
$wpjobportal_aj_key = WPJOBPORTAL_Application_Status::public_key(isset($wpjobportal_aj->resumestatus) ? $wpjobportal_aj->resumestatus : 0, WPJOBPORTAL_Application_Status::stage_slug($wpjobportal_aj->id));
$wpjobportal_aj_show_status = ((string) wpjobportal::$_config->getConfigurationByConfigName('show_applied_resume_status') === '1');
$wpjobportal_aj_labels = array(
    'submitted'    => __('Submitted', 'wp-job-portal'),
    'review'       => __('In Review', 'wp-job-portal'),
    'interviewing' => __('Interviewing', 'wp-job-portal'),
    'offer'        => __('Offer', 'wp-job-portal'),
    'hired'        => __('Hired', 'wp-job-portal'),
    'not_selected' => __('Not Selected', 'wp-job-portal'),
);
$wpjobportal_aj_state = $wpjobportal_aj_withdrawn ? 'withdrawn' : ($wpjobportal_aj_unpaid ? 'unpaid' : $wpjobportal_aj_key);
$wpjobportal_aj_can_withdraw = (!$wpjobportal_aj_withdrawn && !$wpjobportal_aj_unpaid && !in_array($wpjobportal_aj_key, array('hired', 'not_selected'), true));

// --- Job facts ------------------------------------------------------------
$wpjobportal_aj_job_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'viewjob', 'wpjobportalid' => $wpjobportal_aj->jobaliasid));
$wpjobportal_aj_company_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'company', 'wpjobportallt' => 'viewcompany', 'wpjobportalid' => $wpjobportal_aj->companyid));
$wpjobportal_aj_show_company = (empty(wpjobportal::$_data['shortcode_option_hide_company_name']) && wpjobportal::$_config->getConfigValue('comp_name'));
$wpjobportal_aj_closed = $wpjobportal_aj_jobmodel->isJobClosedForApplications($wpjobportal_aj);
$wpjobportal_aj_now = date_i18n('Y-m-d H:i:s');

$wpjobportal_aj_new = false; // same rule as the job card (Job Listing Enhancer)
if (in_array('joblistingenhancer', wpjobportal::$_active_addons)) {
    $wpjobportal_aj_new_days = (int) wpjobportal::$_config->getConfigValue('job_new_badge_days');
    if ($wpjobportal_aj_new_days > 0 && !empty($wpjobportal_aj->created)) {
        $wpjobportal_aj_new = (round((current_time('timestamp') - strtotime($wpjobportal_aj->created)) / DAY_IN_SECONDS) <= $wpjobportal_aj_new_days);
    }
}

$wpjobportal_aj_print = $wpjobportal_aj_jobmodel->checkLinks('jobcategory');
$wpjobportal_aj_cat = (isset($wpjobportal_aj_print[0]) && $wpjobportal_aj_print[0] == 1 && !empty($wpjobportal_aj->cat_title)) ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_aj->cat_title) : '';
$wpjobportal_aj_print = $wpjobportal_aj_jobmodel->checkLinks('city');
$wpjobportal_aj_city = (isset($wpjobportal_aj_print[0]) && $wpjobportal_aj_print[0] == 1 && !empty($wpjobportal_aj->location)) ? (string) $wpjobportal_aj->location : '';
$wpjobportal_aj_print = $wpjobportal_aj_jobmodel->checkLinks('jobtype');
$wpjobportal_aj_type = (isset($wpjobportal_aj_print[0]) && $wpjobportal_aj_print[0] == 1 && !empty($wpjobportal_aj->jobtypetitle)) ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_aj->jobtypetitle) : '';
$wpjobportal_aj_print = $wpjobportal_aj_jobmodel->checkLinks('jobsalaryrange');
$wpjobportal_aj_salary = (isset($wpjobportal_aj_print[0]) && $wpjobportal_aj_print[0] == 1) ? (string) wpjobportal::$_common->getSalaryRangeView($wpjobportal_aj->salarytype, $wpjobportal_aj->salarymin, $wpjobportal_aj->salarymax, $wpjobportal_aj->currency) : '';
$wpjobportal_aj_salary_per = ($wpjobportal_aj_salary !== '' && ($wpjobportal_aj->salarytype == 2 || $wpjobportal_aj->salarytype == 3) && !empty($wpjobportal_aj->srangetypetitle)) ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_aj->srangetypetitle) : '';

/* translators: %s: how long ago, e.g. 3 days */
$wpjobportal_aj_posted = !empty($wpjobportal_aj->created) ? sprintf(__('Posted %s ago', 'wp-job-portal'), human_time_diff(strtotime($wpjobportal_aj->created), strtotime($wpjobportal_aj_now))) : '';

$wpjobportal_aj_applied = '';
if (!empty($wpjobportal_aj->apply_date) && strtotime($wpjobportal_aj->apply_date)) {
    /* translators: 1: date of the application, 2: how long ago, e.g. 5 days ago */
    $wpjobportal_aj_applied = sprintf(__('%1$s · %2$s', 'wp-job-portal'),
        date_i18n(wpjobportal::wpjobportal_dateFormat(), strtotime($wpjobportal_aj->apply_date)),
        /* translators: %s: how long ago, e.g. 3 days */
        sprintf(__('%s ago', 'wp-job-portal'), human_time_diff(strtotime($wpjobportal_aj->apply_date), strtotime($wpjobportal_aj_now))));
}

$wpjobportal_aj_closes = '';
$wpjobportal_aj_daysleft = '';
if (!$wpjobportal_aj_closed && !empty($wpjobportal_aj->stoppublishing) && strtotime((string) $wpjobportal_aj->stoppublishing)) {
    $wpjobportal_aj_stop = strtotime(date_i18n('Y-m-d', strtotime((string) $wpjobportal_aj->stoppublishing)));
    $wpjobportal_aj_left = (int) floor(($wpjobportal_aj_stop - strtotime(date_i18n('Y-m-d'))) / DAY_IN_SECONDS);
    if ($wpjobportal_aj_left >= 0) {
        /* translators: %s: the day the job closes, e.g. 25 Dec */
        $wpjobportal_aj_closes = sprintf(__('Closes %s', 'wp-job-portal'), date_i18n(wpjobportal::wpjobportal_dateFormat(), $wpjobportal_aj_stop));
        /* translators: %s: number of days */
        $wpjobportal_aj_daysleft = sprintf(_n('%s day left', '%s days left', $wpjobportal_aj_left, 'wp-job-portal'), number_format_i18n($wpjobportal_aj_left));
    }
}

// --- Resume used ----------------------------------------------------------
$wpjobportal_aj_resume_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resume', 'wpjobportallt' => 'viewresume', 'wpjobportalid' => $wpjobportal_aj->resumeid, 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid()));
if (isset($wpjobportal_aj->application_title) && $wpjobportal_aj->application_title != '') {
    $wpjobportal_aj_resume_lbl = $wpjobportal_aj_elegant ? __('Resume', 'wp-job-portal') : __('Resume Title', 'wp-job-portal');
    $wpjobportal_aj_resume_val = $wpjobportal_aj->application_title;
} else {
    $wpjobportal_aj_resume_lbl = __('Name', 'wp-job-portal');
    $wpjobportal_aj_resume_val = trim($wpjobportal_aj->first_name . ' ' . $wpjobportal_aj->last_name);
}
$wpjobportal_aj_cover = (in_array('coverletter', wpjobportal::$_active_addons) && isset($wpjobportal_aj->coverlettertitle) && trim((string) $wpjobportal_aj->coverlettertitle) !== '') ? (string) $wpjobportal_aj->coverlettertitle : '';
$wpjobportal_aj_initials = !empty($wpjobportal_aj->companyname) ? WPJOBPORTALincluder::getJSModel('common')->getCompanyInitials($wpjobportal_aj->companyname) : '';

$wpjobportal_aj_icon_pin = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>';
$wpjobportal_aj_icon_clock = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>';
$wpjobportal_aj_icon_tag = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M20 12l-8 8-9-9V3h8z"></path><circle cx="7.5" cy="7.5" r="1.5"></circle></svg>';
$wpjobportal_aj_icon_eye = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
$wpjobportal_aj_icon_x = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M18 6L6 18M6 6l12 12"></path></svg>';
$wpjobportal_aj_icon_cal = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg>';
$wpjobportal_aj_icon_file = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6"></path></svg>';
$wpjobportal_aj_icon_lock = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true" focusable="false"><rect x="5" y="11" width="14" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>';
$wpjobportal_aj_svg = wpjobportal_svg_allowed_tags();

/**
 * The Withdraw button: the same form, action, nonce and confirm as
 * WPJOBPORTAL_Application_Status::render_candidate_badge(), dressed per design.
 */
$wpjobportal_aj_withdraw = '';
if ($wpjobportal_aj_can_withdraw) {
    $wpjobportal_aj_confirm = __('Withdraw this application? The employer will no longer see it, and you cannot apply to this job again.', 'wp-job-portal');
    $wpjobportal_aj_withdraw = '<form class="wjportal-app-withdraw wjportal-aj-withdraw" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" data-wjp-confirm="' . esc_attr($wpjobportal_aj_confirm) . '" data-wjp-confirm-tone="danger" data-wjp-confirm-yes="' . esc_attr__('Yes, Withdraw', 'wp-job-portal') . '" data-wjp-confirm-no="' . esc_attr__('Cancel', 'wp-job-portal') . '">'
        . '<input type="hidden" name="action" value="' . esc_attr(WPJOBPORTAL_Application_Status::WITHDRAW_ACTION) . '">'
        . '<input type="hidden" name="application" value="' . esc_attr((int) $wpjobportal_aj->id) . '">'
        . wp_nonce_field(WPJOBPORTAL_Application_Status::WITHDRAW_ACTION . (int) $wpjobportal_aj->id, '_wpnonce', true, false)
        . '<button type="submit" class="wjportal-aj-withdraw-btn">' . ($wpjobportal_aj_elegant ? wp_kses($wpjobportal_aj_icon_x, $wpjobportal_aj_svg) : '') . '<span>' . esc_html__('Withdraw Application', 'wp-job-portal') . '</span></button>'
        . '</form>';
}

/** The match badge and its reasons (Matching Suite), only when there are reasons. */
$wpjobportal_aj_match = '';
if (in_array('smartmatching', wpjobportal::$_active_addons)
    && !empty(wpjobportal::$_config->getConfigurationByConfigName('show_match_score_job_list'))
    && !empty($wpjobportal_aj->match_score) && !empty($wpjobportal_aj->match_reasons)) {
    ob_start();
    do_action('wpjobportal_addon_joblisting_match_score', (int) $wpjobportal_aj->match_score, $wpjobportal_aj->match_reasons);
    $wpjobportal_aj_match = (string) ob_get_clean();
}

/** Make Payment (Credits add-on), when the application is not paid yet. */
$wpjobportal_aj_payment = '';
if (in_array('credits', wpjobportal::$_active_addons) && $wpjobportal_aj_unpaid) {
    ob_start();
    do_action('wpjobportal_addons_makePayment_for_department', $wpjobportal_aj, 'payjobapply');
    $wpjobportal_aj_payment = (string) ob_get_clean();
}

/** Recruit Suite: "View recruitment updates", when there is activity. */
ob_start();
do_action('wpjobportal_my_applied_job_extensions', $wpjobportal_aj);
$wpjobportal_aj_ext = (string) ob_get_clean();

$wpjobportal_aj_closed_tag = $wpjobportal_aj_closed ? '<span class="wjportal-aj-closed">' . ($wpjobportal_aj_elegant ? wp_kses($wpjobportal_aj_icon_lock, $wpjobportal_aj_svg) : '') . esc_html__('Job Closed', 'wp-job-portal') . '</span>' : '';
$wpjobportal_aj_new_tag = $wpjobportal_aj_new ? '<span class="wpjp-badge-new wjportal-aj-new">' . esc_html__('New', 'wp-job-portal') . '</span>' : '';
// 2.9.4 (owner, 11 Dec 2026): the Urgent badge, as the old job card (job/views/frontend/title.php) showed it here before the
// rebuild - same checks: Job Listing Enhancer active, the is_urgent field shown, the job marked urgent.
$wpjobportal_aj_urgent_tag = '';
if (in_array('joblistingenhancer', wpjobportal::$_active_addons) && isset($wpjobportal_aj->is_urgent) && $wpjobportal_aj->is_urgent == 1) {
    $wpjobportal_aj_urgent_print = $wpjobportal_aj_jobmodel->checkLinks('is_urgent');
    if (isset($wpjobportal_aj_urgent_print[0]) && $wpjobportal_aj_urgent_print[0] == 1) {
        $wpjobportal_aj_urgent_tag = '<span class="wpjp-badge-urgent-flag wjportal-aj-urgent"><svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>' . esc_html__('Urgent', 'wp-job-portal') . '</span>';
    }
}
// 1 Dec 2026 (owner): the company logo when there is one, else the letters.
if (!empty($wpjobportal_aj->logofilename) && !empty($wpjobportal_aj->companyid)) {
    $wpjobportal_aj_logo = '<a class="wjportal-aj-logo wjportal-has-logo" href="' . esc_url($wpjobportal_aj_company_url) . '" aria-hidden="true" tabindex="-1"><img src="' . esc_url(WPJOBPORTALincluder::getJSModel('company')->getLogoUrl($wpjobportal_aj->companyid, $wpjobportal_aj->logofilename)) . '" alt="" /></a>';
} else {
    $wpjobportal_aj_logo = '<a class="wjportal-aj-logo" href="' . esc_url($wpjobportal_aj_company_url) . '" aria-hidden="true" tabindex="-1">' . esc_html($wpjobportal_aj_initials) . '</a>';
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the prebuilt pieces above are escaped as they are built; add-on output is printed as the add-ons print it on the old card
if ($wpjobportal_aj_elegant) {
    // ===================== Elegant (mockup 8c) =====================
    $wpjobportal_aj_recruit = has_filter('wpjobportal_application_stage_slug');
    $wpjobportal_aj_steps = $wpjobportal_aj_recruit ? array('submitted', 'review', 'interviewing', 'offer', 'hired') : array('submitted', 'review', 'hired');
    if ($wpjobportal_aj_key === 'not_selected') {
        $wpjobportal_aj_steps = array('submitted', 'review', 'not_selected');
    }
    $wpjobportal_aj_pos = array_search($wpjobportal_aj_key, $wpjobportal_aj_steps, true);
    $wpjobportal_aj_pos = ($wpjobportal_aj_pos === false) ? 0 : (int) $wpjobportal_aj_pos;
    $wpjobportal_aj_bar = ($wpjobportal_aj_show_status && !$wpjobportal_aj_withdrawn && !$wpjobportal_aj_unpaid);
    ?>
    <article class="wjportal-aj-card wjportal-aj-is-<?php echo esc_attr($wpjobportal_aj_state); ?>">
        <div class="wjportal-aj-top">
            <?php echo $wpjobportal_aj_logo; ?>
            <div class="wjportal-aj-main">
                <div class="wjportal-aj-titlerow">
                    <h2 class="wjportal-aj-title"><a href="<?php echo esc_url($wpjobportal_aj_job_url); ?>"><?php echo esc_html($wpjobportal_aj->title); ?></a></h2>
                    <?php echo $wpjobportal_aj_new_tag . $wpjobportal_aj_urgent_tag . $wpjobportal_aj_closed_tag; ?>
                    <?php if ($wpjobportal_aj_withdrawn && $wpjobportal_aj_show_status) { ?><span class="wjportal-aj-chip wjportal-aj-chip-withdrawn"><?php echo esc_html__('Withdrawn', 'wp-job-portal'); ?></span><?php } ?>
                </div>
                <p class="wjportal-aj-meta">
                    <?php if ($wpjobportal_aj_show_company) { ?><a href="<?php echo esc_url($wpjobportal_aj_company_url); ?>"><?php echo esc_html($wpjobportal_aj->companyname); ?></a><?php } ?>
                    <?php if ($wpjobportal_aj_cat !== '') { ?><span><?php echo esc_html($wpjobportal_aj_cat); ?></span><?php } ?>
                    <?php if ($wpjobportal_aj_city !== '') { ?><span><?php echo WPJOBPORTALincluder::getJSModel('city')->getLocationShortHtml($wpjobportal_aj_city); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the city model ?></span><?php } ?>
                    <?php if ($wpjobportal_aj_type !== '') { ?><span><?php echo esc_html($wpjobportal_aj_type); ?></span><?php } ?>
                    <?php if ($wpjobportal_aj_posted !== '') { ?><span><?php echo esc_html($wpjobportal_aj_posted); ?></span><?php } ?>
                    <?php if ($wpjobportal_aj_closes !== '') { ?><span><?php echo esc_html($wpjobportal_aj_closes); ?> · <strong class="wjportal-aj-left"><?php echo esc_html($wpjobportal_aj_daysleft); ?></strong></span><?php } ?>
                </p>
                <?php if ($wpjobportal_aj_match !== '') { ?><div class="wjportal-aj-match"><?php echo $wpjobportal_aj_match; ?></div><?php } ?>
            </div>
            <?php if ($wpjobportal_aj_salary !== '') { ?>
                <div class="wjportal-aj-side"><span class="wjportal-aj-salary"><?php echo esc_html($wpjobportal_aj_salary); ?><?php if ($wpjobportal_aj_salary_per !== '') { ?><span> / <?php echo esc_html($wpjobportal_aj_salary_per); ?></span><?php } ?></span></div>
            <?php } ?>
        </div>
        <?php if ($wpjobportal_aj_bar) { ?>
            <ol class="wjportal-aj-steps" aria-label="<?php echo esc_attr__('Application progress', 'wp-job-portal'); ?>">
                <?php foreach ($wpjobportal_aj_steps as $wpjobportal_aj_i => $wpjobportal_aj_step) {
                    $wpjobportal_aj_done = ($wpjobportal_aj_i <= $wpjobportal_aj_pos);
                    if ($wpjobportal_aj_i > 0) { ?><li class="wjportal-aj-step-line<?php echo $wpjobportal_aj_done ? ' is-done' : ''; ?>" aria-hidden="true"></li><?php } ?>
                    <li class="wjportal-aj-step<?php echo $wpjobportal_aj_done ? ' is-done' : ''; ?><?php echo $wpjobportal_aj_step === 'not_selected' ? ' is-no' : ''; ?>"<?php echo $wpjobportal_aj_i === $wpjobportal_aj_pos ? ' aria-current="step"' : ''; ?>><span class="wjportal-aj-step-dot" aria-hidden="true"><?php
                        if ($wpjobportal_aj_done) {
                            echo $wpjobportal_aj_step === 'not_selected' ? '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" focusable="false"><path d="M18 6L6 18M6 6l12 12"></path></svg>' : '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" focusable="false"><path d="M5 12l5 5L20 7"></path></svg>';
                        } ?></span><?php echo esc_html($wpjobportal_aj_labels[$wpjobportal_aj_step]); ?></li>
                <?php } ?>
            </ol>
            <div class="wjportal-aj-steps-phone" aria-hidden="true">
                <div class="wjportal-aj-steps-phone-txt"><strong><?php echo esc_html($wpjobportal_aj_labels[$wpjobportal_aj_steps[$wpjobportal_aj_pos]]); ?></strong><span><?php
                    /* translators: 1: step number, 2: number of steps */
                    echo esc_html(sprintf(__('Step %1$s of %2$s', 'wp-job-portal'), number_format_i18n($wpjobportal_aj_pos + 1), number_format_i18n(count($wpjobportal_aj_steps))));
                ?></span></div>
                <div class="wjportal-aj-steps-phone-bar"><?php foreach ($wpjobportal_aj_steps as $wpjobportal_aj_i => $wpjobportal_aj_step) { ?><span<?php echo $wpjobportal_aj_i <= $wpjobportal_aj_pos ? ' class="is-done"' : ''; ?>></span><?php } ?></div>
            </div>
        <?php } ?>
        <div class="wjportal-aj-bar">
            <?php if ($wpjobportal_aj_applied !== '') { ?><span class="wjportal-aj-fact"><?php echo wp_kses($wpjobportal_aj_icon_cal, $wpjobportal_aj_svg); ?><?php
                /* translators: %s: date of the application and how long ago */
                echo esc_html(sprintf(__('Applied %s', 'wp-job-portal'), $wpjobportal_aj_applied)); ?></span><?php } ?>
            <span class="wjportal-aj-fact"><?php echo wp_kses($wpjobportal_aj_icon_file, $wpjobportal_aj_svg); ?><?php echo esc_html($wpjobportal_aj_resume_lbl); ?>: <a href="<?php echo esc_url($wpjobportal_aj_resume_url); ?>"><?php echo esc_html($wpjobportal_aj_resume_val); ?></a></span>
            <?php if (!empty($wpjobportal_aj->resumeview) && !$wpjobportal_aj_withdrawn) { ?><span class="wjportal-aj-viewed"><?php echo wp_kses(wpjobportalphplib::wpJP_str_replace('width="16" height="16"', 'width="13" height="13"', $wpjobportal_aj_icon_eye), $wpjobportal_aj_svg); ?><?php echo esc_html__('Employer Viewed Your Resume', 'wp-job-portal'); ?></span><?php } ?>
            <?php if ($wpjobportal_aj_cover !== '') { ?><span class="wjportal-aj-fact"><?php echo esc_html__('Cover Letter', 'wp-job-portal'); ?>: <strong><?php echo esc_html($wpjobportal_aj_cover); ?></strong></span><?php } ?>
            <span class="wjportal-aj-actions">
                <?php echo $wpjobportal_aj_payment; ?>
                <a class="wjportal-aj-view" href="<?php echo esc_url($wpjobportal_aj_job_url); ?>"><?php echo wp_kses($wpjobportal_aj_icon_eye, $wpjobportal_aj_svg); ?><span><?php echo esc_html__('View Job', 'wp-job-portal'); ?></span></a>
                <?php echo $wpjobportal_aj_ext; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the add-on. Recruitment Updates button in the button row like Standard (owner yes, 9 Dec 2026). ?>
                <?php echo $wpjobportal_aj_withdraw; ?>
            </span>
            <?php if (isset($wpjobportal_aj->apply_message) && trim((string) $wpjobportal_aj->apply_message) !== '') { ?>
                <details class="wjportal-aj-message">
                    <summary><?php echo esc_html__('Your Message', 'wp-job-portal'); ?></summary>
                    <p><?php echo esc_html($wpjobportal_aj->apply_message); ?></p>
                </details>
            <?php } ?>
        </div>
    </article>
    <?php
} else {
    // ===================== Standard (mockup 8d) =====================
    ?>
    <article class="wjportal-aj-card wjportal-aj-is-<?php echo esc_attr($wpjobportal_aj_state); ?><?php echo $wpjobportal_aj_show_status ? '' : ' wjportal-aj-no-status'; ?>">
        <div class="wjportal-aj-top">
            <div class="wjportal-aj-main">
                <div class="wjportal-aj-topline"><?php // 2.9.4 (owner, 8 Dec): a div, so the match badge (a div) can sit in this row ?>
                    <?php if ($wpjobportal_aj_show_status) { // 2.9.4 (owner, 8 Dec 2026): an unpaid application shows "Pending Due To Payment" (as on its pay page and My Cover Letters), so every card starts with a pill ?><span class="wjportal-aj-pill"><?php echo esc_html($wpjobportal_aj_withdrawn ? __('Withdrawn', 'wp-job-portal') : ($wpjobportal_aj_unpaid ? __('Pending Due To Payment', 'wp-job-portal') : $wpjobportal_aj_labels[$wpjobportal_aj_key])); ?></span><?php } ?>
                    <?php if ($wpjobportal_aj_applied !== '') { ?><span><?php echo esc_html__('Applied On', 'wp-job-portal'); ?>: <?php echo esc_html($wpjobportal_aj_applied); ?></span><?php } ?>
                    <?php if ($wpjobportal_aj_show_company) { ?><a class="wjportal-aj-company" href="<?php echo esc_url($wpjobportal_aj_company_url); ?>"><?php echo esc_html($wpjobportal_aj->companyname); ?></a><?php } ?>
                    <?php if ($wpjobportal_aj_city !== '') { ?><span class="wjportal-aj-city"><?php echo wp_kses($wpjobportal_aj_icon_pin, $wpjobportal_aj_svg); ?><?php echo WPJOBPORTALincluder::getJSModel('city')->getLocationShortHtml($wpjobportal_aj_city); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the city model ?></span><?php } ?>
                    <?php // 2.9.4 §12.171 (owner A, 8 Dec 2026): the pay price moved from row 1 (it wrapped to a line of its own) to the button bar, before Proceed To Payment. ?>
                    <?php
                    // 2.9.4 (owner, 8 Dec 2026): the match badge at the end of row 1, like the Standard Job List (Newest Jobs);
                    // its reasons open as a small popup on the badge, so the badge takes focus as it does there.
                    if ($wpjobportal_aj_match !== '') {
                        echo (strpos($wpjobportal_aj_match, 'tabindex') === false) ? preg_replace('/<div class="wpjp-ai-badge /', '<div tabindex="0" class="wpjp-ai-badge ', $wpjobportal_aj_match, 1) : $wpjobportal_aj_match;
                    } ?>
                </div>
                <h2 class="wjportal-aj-title"><a href="<?php echo esc_url($wpjobportal_aj_job_url); ?>"><?php echo esc_html($wpjobportal_aj->title); ?></a><?php echo $wpjobportal_aj_new_tag . $wpjobportal_aj_urgent_tag . $wpjobportal_aj_closed_tag; ?></h2>
                <p class="wjportal-aj-meta">
                    <?php if ($wpjobportal_aj_type !== '') { ?><span><?php echo wp_kses($wpjobportal_aj_icon_clock, $wpjobportal_aj_svg); ?><?php echo esc_html($wpjobportal_aj_type); ?></span><?php } ?>
                    <?php if ($wpjobportal_aj_cat !== '') { ?><span><?php echo wp_kses($wpjobportal_aj_icon_tag, $wpjobportal_aj_svg); ?><?php echo esc_html($wpjobportal_aj_cat); ?></span><?php } ?>
                    <?php if ($wpjobportal_aj_salary !== '') { ?><span class="wjportal-aj-salary"><?php echo esc_html($wpjobportal_aj_salary); ?><?php if ($wpjobportal_aj_salary_per !== '') { ?> <span>/ <?php echo esc_html($wpjobportal_aj_salary_per); ?></span><?php } ?></span><?php } ?>
                    <?php if ($wpjobportal_aj_posted !== '') { ?><span class="wjportal-aj-posted"><?php echo wp_kses($wpjobportal_aj_icon_clock, $wpjobportal_aj_svg); ?><?php echo esc_html($wpjobportal_aj_posted); ?></span><?php } ?>
                </p>
                <?php
                // 2.9.4 §12.174 (owner yes, 8 Dec 2026): the job's custom fields (set to show on listings) as chips, as on Newest
                // Jobs - the old My Applied Jobs card (the job list card) showed them. 4 shown + "+N more" (wpjobportal-cardfields.js).
                $wpjobportal_aj_cf = '';
                foreach (wpjobportal::$_wpjpcustomfield->userFieldsData(2, 1) as $wpjobportal_aj_field) {
                    $wpjobportal_aj_cf .= (string) wpjobportal::$_wpjpcustomfield->showCustomFields($wpjobportal_aj_field, 7, isset($wpjobportal_aj->params) ? $wpjobportal_aj->params : '');
                }
                if (trim(wp_strip_all_tags($wpjobportal_aj_cf)) !== '') { ?><div class="wjportal-custom-field-wrp wjportal-aj-cf"><?php echo wp_kses($wpjobportal_aj_cf, WPJOBPORTAL_ALLOWED_TAGS); ?></div><?php } ?>
                <p class="wjportal-aj-resume"><strong><?php echo esc_html($wpjobportal_aj_resume_lbl); ?>:</strong> <a href="<?php echo esc_url($wpjobportal_aj_resume_url); ?>"><?php echo esc_html($wpjobportal_aj_resume_val); ?></a></p>
                <?php if ($wpjobportal_aj_cover !== '') { ?><p class="wjportal-aj-resume"><strong><?php echo esc_html__('Cover Letter Title', 'wp-job-portal'); ?>:</strong> <?php echo esc_html($wpjobportal_aj_cover); ?></p><?php } ?>
            </div>
            <?php echo $wpjobportal_aj_logo; ?>
        </div>
        <div class="wjportal-aj-actions">
            <?php if ($wpjobportal_aj_pay) {
                if (isset($wpjobportal_aj_pay['price']) && preg_match('/\d/', (string) $wpjobportal_aj_pay['price'])) { ?><span class="wjportal-aj-price"><?php echo esc_html__('Price', 'wp-job-portal'); ?> <?php echo esc_html($wpjobportal_aj_pay['price']); ?></span><?php }
                if (!empty($wpjobportal_aj_pay['id'])) {
                    do_action('wpjobportal_addons_proceedPayment_PerListing', $wpjobportal_aj_pay['id'], isset($wpjobportal_aj_pay['module']) ? $wpjobportal_aj_pay['module'] : '', isset($wpjobportal_aj_pay['action']) ? $wpjobportal_aj_pay['action'] : '');
                }
            } else { ?>
            <a class="wjportal-aj-view" href="<?php echo esc_url($wpjobportal_aj_job_url); ?>"><?php echo esc_html__('View Job', 'wp-job-portal'); ?></a>
            <?php echo $wpjobportal_aj_ext; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the add-on. Recruitment Updates button sits in the button row (owner B, 9 Dec 2026). ?>
            <?php echo $wpjobportal_aj_payment; ?>
            <?php echo $wpjobportal_aj_withdraw; ?>
            <?php } ?>
        </div>
    </article>
    <?php
}
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
