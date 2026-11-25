<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/*
 * Setup, step 2 of 4: Essentials.
 *
 * Only what a new job board cannot work without, and nothing it already has a
 * good default for. This step used to be "General Settings" followed by
 * "Employer Settings" and "Job Seeker Settings" - 25 settings in all, from the
 * data directory to the date format - which a new administrator answered
 * before seeing a single job on the site. Every one of them is still under
 * Configurations, and the mode chosen on the previous step has already set
 * them sensibly.
 *
 * What is asked here: who can sign up, where notifications go, and whether
 * new listings go live straight away. Approval questions the chosen mode has
 * already answered (a careers site publishes its own jobs) are not asked.
 */
$wpjobportal_yesno = array(
    (object) array('id' => 1, 'text' => esc_html(__('Yes', 'wp-job-portal'))),
    (object) array('id' => 0, 'text' => esc_html(__('No', 'wp-job-portal'))),
);
$wpjobportal_config_value = function ($wpjobportal_name, $wpjobportal_default = '') {
    $wpjobportal_value = wpjobportal::$_config->getConfigurationByConfigName($wpjobportal_name);
    return $wpjobportal_value === null ? $wpjobportal_default : $wpjobportal_value;
};
$wpjobportal_is_free = function ($wpjobportal_name) {
    return !class_exists('WPJOBPORTAL_Mode_Policy_Service') || empty(WPJOBPORTAL_Mode_Policy_Service::get_setting_lock($wpjobportal_name));
};

// Suggests Open while sign-up is not open yet; the administrator's choice is
// what is saved. See WPJOBPORTAL_Registration_Policy.
$wpjobportal_signup = WPJOBPORTAL_Registration_Policy::setting();
if ($wpjobportal_signup === WPJOBPORTAL_Registration_Policy::FOLLOW_WORDPRESS && !get_option('users_can_register')) {
    $wpjobportal_signup = '1';
}

$wpjobportal_approvals = array(
    'companyautoapprove' => array(__('Publish New Companies', 'wp-job-portal'), __('Yes: a company an employer adds is live at once. No: you approve it first, under Companies.', 'wp-job-portal')),
    'jobautoapprove' => array(__('Publish New Jobs', 'wp-job-portal'), __('Yes: a job is live as soon as it is posted. No: you approve each one first, under Jobs.', 'wp-job-portal')),
    'empautoapprove' => array(__('Publish New Resumes', 'wp-job-portal'), __('Yes: a job seeker\'s resume is visible at once. No: you approve it first, under Resumes.', 'wp-job-portal')),
);
?>
<?php
// Two cards, as in the approved mockup: who can sign up and where mail goes,
// then which new listings go live without approval.
$wpjobportal_row = function ($wpjobportal_label, $wpjobportal_for, $wpjobportal_field, $wpjobportal_help) {
    ?>
    <div class="wjsu-row">
        <label class="wjsu-label" for="<?php echo esc_attr($wpjobportal_for); ?>"><?php echo esc_html($wpjobportal_label); ?></label>
        <div class="wjsu-field">
            <?php echo wp_kses($wpjobportal_field, WPJOBPORTAL_ALLOWED_TAGS); ?>
            <p class="wjsu-help"><?php echo esc_html($wpjobportal_help); ?></p>
        </div>
    </div>
    <?php
};
$wpjobportal_setup_title = __('Essentials', 'wp-job-portal');
$wpjobportal_setup_count = __('Step 2 of 4', 'wp-job-portal');
$wpjobportal_setup_summary = __('A few things your job board needs to know. Everything else already has a working default.', 'wp-job-portal');
$wpjobportal_setup_active = 'essentials';
?>
<div id="wpjobportaladmin-wrapper" class="wjsu">
    <div class="wjsu-layout">
        <?php include __DIR__ . '/setup-steps.php'; ?>
        <div class="wjsu-main">
            <?php include __DIR__ . '/setup-head.php'; ?>
            <form id="wpjobportal-form-ins" class="wpjobportal-form wjsu-form" method="post" action="<?php echo esc_url_raw(admin_url("admin.php?page=wpjobportal_postinstallation&task=save&action=wpjobportaltask")); ?>">
                <section class="wjsu-card">
                    <h2><?php echo esc_html__('Accounts and Notifications', 'wp-job-portal'); ?></h2>
                    <?php
                    $wpjobportal_row(
                        __('Account Sign-Up', 'wp-job-portal'),
                        'account_signup',
                        WPJOBPORTALformfield::select('account_signup', WPJOBPORTAL_Registration_Policy::options(), $wpjobportal_signup, '', array('class' => 'inputbox')),
                        __('Lets employers and job seekers create their own accounts on your registration page. This is WP Job Portal\'s own setting; WordPress\'s "Anyone can register" is not changed.', 'wp-job-portal')
                    );
                    $wpjobportal_row(
                        __('Send Notifications To', 'wp-job-portal'),
                        'adminemailaddress',
                        WPJOBPORTALformfield::text('adminemailaddress', $wpjobportal_config_value('adminemailaddress', get_option('admin_email')), array('class' => 'inputbox')),
                        __('New registrations, jobs, companies and applications are reported to this address.', 'wp-job-portal')
                    );
                    if ($wpjobportal_is_free('visitor_can_apply_to_job')) {
                        $wpjobportal_row(
                            __('Visitors Can Apply', 'wp-job-portal'),
                            'visitor_can_apply_to_job',
                            WPJOBPORTALformfield::select('visitor_can_apply_to_job', $wpjobportal_yesno, $wpjobportal_config_value('visitor_can_apply_to_job', 1), '', array('class' => 'inputbox')),
                            __('Lets someone apply to a job without creating an account first.', 'wp-job-portal')
                        );
                    }
                    ?>
                </section>

                <?php
                $wpjobportal_free_approvals = array();
                foreach ($wpjobportal_approvals as $wpjobportal_approval => $wpjobportal_approval_text) {
                    if ($wpjobportal_is_free($wpjobportal_approval)) {
                        $wpjobportal_free_approvals[$wpjobportal_approval] = $wpjobportal_approval_text;
                    }
                }
                ?>
                <?php if (!empty($wpjobportal_free_approvals)) : ?>
                    <section class="wjsu-card">
                        <h2><?php echo esc_html__('Approvals', 'wp-job-portal'); ?></h2>
                        <?php foreach ($wpjobportal_free_approvals as $wpjobportal_approval => $wpjobportal_approval_text) {
                            $wpjobportal_row(
                                $wpjobportal_approval_text[0],
                                $wpjobportal_approval,
                                WPJOBPORTALformfield::select($wpjobportal_approval, $wpjobportal_yesno, $wpjobportal_config_value($wpjobportal_approval, 1), '', array('class' => 'inputbox')),
                                $wpjobportal_approval_text[1]
                            );
                        } ?>
                    </section>
                <?php endif; ?>

                <div class="wjsu-foot">
                    <p class="wjsu-foot-note">
                        <?php
                        printf(
                            /* translators: %s: link to the Settings screen. */
                            esc_html__('Site title, email sender, date format, user roles and every other setting are under %s, whenever you need them.', 'wp-job-portal'),
                            '<a href="' . esc_url(admin_url('admin.php?page=wpjobportal_configuration&wpjobportallt=configurations')) . '" target="_blank" rel="noopener">' . esc_html__('Settings', 'wp-job-portal') . '</a>'
                        );
                        ?>
                    </p>
                    <a class="wjsu-btn wjsu-btn-sec" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_postinstallation&wpjobportallt=quickstart')); ?>"><?php echo esc_html__('Back', 'wp-job-portal'); ?></a>
                    <button type="submit" class="wjsu-btn wjsu-btn-pri"><?php echo esc_html__('Next', 'wp-job-portal'); ?><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
                </div>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('action', 'postinstallation_save'),WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('form_request', 'wpjobportal'),WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('step', 1),WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('_wpnonce', esc_html(wp_create_nonce('wpjobportal_postinstallation_nonce'))),WPJOBPORTAL_ALLOWED_TAGS); ?>
            </form>
        </div>
    </div>
</div>
