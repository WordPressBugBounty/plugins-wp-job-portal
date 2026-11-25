<?php
if (!defined('ABSPATH')) {
    die('Restricted Access');
}

$wpjobportal_selected_mode = WPJOBPORTAL_Product_Mode_Service::get_suggested_mode();
$wpjobportal_is_marketplace = WPJOBPORTAL_Product_Mode_Service::MODE_MARKETPLACE === $wpjobportal_selected_mode;
$wpjobportal_onboarding = isset(wpjobportal::$_data['onboarding']) && is_array(wpjobportal::$_data['onboarding'])
    ? wpjobportal::$_data['onboarding']
    : WPJOBPORTAL_Onboarding_Service::get_state();
$wpjobportal_sample_preview = isset(wpjobportal::$_data['sample_cleanup_preview']) && is_array(wpjobportal::$_data['sample_cleanup_preview'])
    ? wpjobportal::$_data['sample_cleanup_preview']
    : WPJOBPORTAL_Sample_Data_Service::get_preview();
$wpjobportal_cleanup_result = isset(wpjobportal::$_data['sample_cleanup_result']) && is_array(wpjobportal::$_data['sample_cleanup_result'])
    ? wpjobportal::$_data['sample_cleanup_result']
    : array();
$wpjobportal_action_url = admin_url('admin.php?page=wpjobportal_postinstallation&action=wpjobportaltask');
/*
 * A site that already picked a mode gets an overview, not "Step 1 of 4": the
 * checklist first, in the normal admin layout with the plugin menu, and the
 * mode choice behind "Change mode" with what changing it does. The full-screen
 * wizard is for a first install (or wizard=1).
 */
$wpjobportal_setup_done = WPJOBPORTAL_Product_Mode_Service::is_selected() && WPJOBPORTALrequest::getVar('wizard', 'get', '') !== '1';
?>
<?php ob_start(); ?>
            <form id="wpjobportal-form-ins" class="wpjobportal-form wpjobportal-mode-form" method="post" action="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_postinstallation&task=save&action=wpjobportaltask')); ?>">
                <?php if (absint(WPJOBPORTALrequest::getVar('wpjobportal_setup_error')) === 1) { ?>
                    <div class="notice notice-error inline wpjobportal-mode-error" role="alert">
                        <p><?php echo esc_html__('The setup mode could not be saved. No mode settings were applied. Please review System Status and try again.', 'wp-job-portal'); ?></p>
                    </div>
                <?php } ?>
                <fieldset class="wpjobportal-mode-fieldset">
                    <legend><?php echo esc_html__('What are you building?', 'wp-job-portal'); ?></legend>
                    <p class="wpjobportal-mode-intro">
                        <?php echo esc_html__('This choice tailors setup and navigation. You can change it later without deleting jobs, companies, candidates, or applications.', 'wp-job-portal'); ?>
                        <a class="wpjobportal-mode-guide-link" href="<?php echo esc_url(WPJOBPORTAL_Mode_Policy_Service::guide_url()); ?>"><?php echo esc_html__('See exactly what changes in each mode', 'wp-job-portal'); ?></a>
                    </p>

                    <div class="wpjobportal-post-employer-mode-wrap">
                        <label class="wpjobportal-post-employer-mode-single<?php echo WPJOBPORTAL_Product_Mode_Service::MODE_CAREERS === $wpjobportal_selected_mode ? ' wpj-is-selected' : ''; ?>" for="wpjobportal-product-mode-careers">
                            <span class="wpjobportal-post-employer-mode-single-img-wrap">
                                <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/postinstallation/single-company.png" alt="" />
                            </span>
                            <span class="wpjobportal-post-card-mainwrp">
                                <span class="wpjobportal-post-card-leftclm">
                                    <span class="wpjobportal-post-employer-mode-single-title"><?php echo esc_html__('Careers & ATS', 'wp-job-portal'); ?></span>
                                    <span class="wpjobportal-post-employer-mode-single-desc"><?php echo esc_html__('Publish your company jobs, receive applications, and manage candidates in one hiring workspace.', 'wp-job-portal'); ?></span>
                                    <span class="wpjobportal-mode-points">
                                        <span><?php echo esc_html__('One company careers site', 'wp-job-portal'); ?></span>
                                        <span><?php echo esc_html__('Admin-managed jobs and company profile', 'wp-job-portal'); ?></span>
                                        <span><?php echo esc_html__('Candidate applications and resumes', 'wp-job-portal'); ?></span>
                                    </span>
                                </span>
                                <span class="wpjobportal-mode-radio-wrap">
                                    <input type="radio" id="wpjobportal-product-mode-careers" name="product_mode" value="<?php echo esc_attr(WPJOBPORTAL_Product_Mode_Service::MODE_CAREERS); ?>" required <?php checked(WPJOBPORTAL_Product_Mode_Service::MODE_CAREERS, $wpjobportal_selected_mode); ?> />
                                    <span aria-hidden="true" class="wpjobportal-mode-radio-indicator"></span>
                                    <span class="screen-reader-text"><?php echo esc_html__('Select Careers & ATS', 'wp-job-portal'); ?></span>
                                </span>
                            </span>
                        </label>

                        <label class="wpjobportal-post-employer-mode-single<?php echo WPJOBPORTAL_Product_Mode_Service::MODE_MARKETPLACE === $wpjobportal_selected_mode ? ' wpj-is-selected' : ''; ?>" for="wpjobportal-product-mode-marketplace">
                            <span class="wpjobportal-post-employer-mode-single-img-wrap">
                                <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/postinstallation/job-board-icon.png" alt="" />
                            </span>
                            <span class="wpjobportal-post-card-mainwrp">
                                <span class="wpjobportal-post-card-leftclm">
                                    <span class="wpjobportal-post-employer-mode-single-title"><?php echo esc_html__('Job Marketplace', 'wp-job-portal'); ?></span>
                                    <span class="wpjobportal-post-employer-mode-single-desc"><?php echo esc_html__('Run a multi-employer job portal where companies register, publish jobs, and connect with candidates.', 'wp-job-portal'); ?></span>
                                    <span class="wpjobportal-mode-points">
                                        <span><?php echo esc_html__('Multiple employer accounts', 'wp-job-portal'); ?></span>
                                        <span><?php echo esc_html__('Company and job moderation controls', 'wp-job-portal'); ?></span>
                                        <span><?php echo esc_html__('Marketplace-ready listings and search', 'wp-job-portal'); ?></span>
                                    </span>
                                </span>
                                <span class="wpjobportal-mode-radio-wrap">
                                    <input type="radio" id="wpjobportal-product-mode-marketplace" name="product_mode" value="<?php echo esc_attr(WPJOBPORTAL_Product_Mode_Service::MODE_MARKETPLACE); ?>" required <?php checked(WPJOBPORTAL_Product_Mode_Service::MODE_MARKETPLACE, $wpjobportal_selected_mode); ?> />
                                    <span aria-hidden="true" class="wpjobportal-mode-radio-indicator"></span>
                                    <span class="screen-reader-text"><?php echo esc_html__('Select Job Marketplace', 'wp-job-portal'); ?></span>
                                </span>
                            </span>
                        </label>
                    </div>
                </fieldset>

                <div class="wpjobportal-post-action-btn">
                    <button type="submit" class="next-step wpjobportal-post-act-btn"><?php echo esc_html__('Continue Setup', 'wp-job-portal'); ?></button>
                </div>

                <?php // W-18: exactly what each mode would change here, shown for the mode selected above.
                foreach (array(WPJOBPORTAL_Product_Mode_Service::MODE_CAREERS, WPJOBPORTAL_Product_Mode_Service::MODE_MARKETPLACE) as $wpjobportal_preview_mode) :
                    $wpjobportal_changes = WPJOBPORTAL_Product_Mode_Service::changes_for($wpjobportal_preview_mode); ?>
                    <div class="wpjp-mode-preview" data-mode="<?php echo esc_attr($wpjobportal_preview_mode); ?>" style="display: none; margin: 16px 0;">
                        <?php if (empty($wpjobportal_changes)) : ?>
                            <p><?php echo esc_html__('This mode changes none of your settings.', 'wp-job-portal'); ?></p>
                        <?php else : ?>
                            <p><strong><?php echo esc_html__('This mode will change these settings:', 'wp-job-portal'); ?></strong></p>
                            <ul style="list-style: disc; margin: 0 0 8px 20px;">
                                <?php foreach ($wpjobportal_changes as $wpjobportal_change) : ?>
                                    <li><?php echo esc_html($wpjobportal_change['label'] . ': ' . $wpjobportal_change['from'] . ' → ' . $wpjobportal_change['to']); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if (WPJOBPORTAL_Product_Mode_Service::has_saved_settings($wpjobportal_preview_mode)) : ?>
                            <label><input type="checkbox" class="wpjp-mode-restore" name="restore_mode_settings" value="1" checked disabled> <?php echo esc_html__('Restore my previous settings for this mode', 'wp-job-portal'); ?></label>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('enable_multiple_employers_mode', $wpjobportal_is_marketplace ? 1 : 0), WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('action', 'postinstallation_save'), WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('form_request', 'wpjobportal'), WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('setup_stage', 'mode'), WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('step', 1), WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('_wpnonce', wp_create_nonce('wpjobportal_postinstallation_nonce')), WPJOBPORTAL_ALLOWED_TAGS); ?>
            </form>
<?php $wpjobportal_mode_form = ob_get_clean(); ?>
<?php ob_start(); ?>
            <section class="wpjobportal-onboarding-card" aria-labelledby="wpjobportal-onboarding-title">
                <?php if (!empty($wpjobportal_onboarding['dismissed'])) : ?>
                    <div class="wpjobportal-onboarding-dismissed">
                        <div>
                            <h2 id="wpjobportal-onboarding-title"><?php echo esc_html__('Onboarding Checklist', 'wp-job-portal'); ?></h2>
                            <p><?php echo esc_html__('The checklist is hidden for your administrator account. Completion still reflects the real site state.', 'wp-job-portal'); ?></p>
                        </div>
                        <form method="post" action="<?php echo esc_url(add_query_arg('task', 'reopenonboarding', $wpjobportal_action_url)); ?>">
                            <input type="hidden" name="form_request" value="wpjobportal" />
                            <?php wp_nonce_field('wpjobportal_postinstallation_nonce'); ?>
                            <button type="submit" class="wjpl-btn wjpl-btn-sec"><?php echo esc_html__('Reopen Checklist', 'wp-job-portal'); ?></button>
                        </form>
                    </div>
                <?php else : ?>
                    <div class="wpjobportal-onboarding-heading">
                        <div>
                            <h2 id="wpjobportal-onboarding-title"><?php echo esc_html__('Onboarding Checklist', 'wp-job-portal'); ?></h2>
                            <p>
                                <?php
                                echo esc_html(sprintf(
                                    /* translators: 1: onboarding completed, 2: onboarding total, 3: onboarding mode label */ __('%1$d of %2$d steps complete for %3$s. It updates as you complete each step.', 'wp-job-portal'),
                                    absint($wpjobportal_onboarding['completed']),
                                    absint($wpjobportal_onboarding['total']),
                                    $wpjobportal_onboarding['mode_label']
                                ));
                                ?>
                            </p>
                        </div>
                        <span class="wpjobportal-onboarding-progress" aria-label="<?php echo esc_attr(sprintf(/* translators: 1: onboarding completed, 2: onboarding total */ __('Onboarding progress: %1$d of %2$d', 'wp-job-portal'), absint($wpjobportal_onboarding['completed']), absint($wpjobportal_onboarding['total']))); ?>">
                            <?php echo esc_html(absint($wpjobportal_onboarding['completed']) . '/' . absint($wpjobportal_onboarding['total'])); ?>
                        </span>
                    </div>

                    <ol class="wpjobportal-onboarding-list">
                        <?php $wpjobportal_item_number = 0; ?>
                        <?php foreach ((array) $wpjobportal_onboarding['items'] as $wpjobportal_item) : ?>
                            <?php $wpjobportal_item_number++; ?>
                            <li class="<?php echo !empty($wpjobportal_item['complete']) ? 'is-complete' : 'is-pending'; ?>">
                                <span class="wpjobportal-onboarding-state" aria-hidden="true"><?php echo !empty($wpjobportal_item['complete']) ? '&#10003;' : esc_html($wpjobportal_item_number); ?></span>
                                <div class="wpjobportal-onboarding-copy">
                                    <h3><?php echo esc_html($wpjobportal_item['label']); ?></h3>
                                    <p><?php echo esc_html($wpjobportal_item['description']); ?></p>
                                    <span class="screen-reader-text">
                                        <?php echo !empty($wpjobportal_item['complete']) ? esc_html__('Complete', 'wp-job-portal') : esc_html__('Pending', 'wp-job-portal'); ?>
                                    </span>
                                </div>
                                <a class="wjpl-btn wjpl-btn-sec" href="<?php echo esc_url($wpjobportal_item['url']); ?>"><?php echo esc_html($wpjobportal_item['action']); ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ol>

                    <form class="wpjobportal-onboarding-dismiss-form" method="post" action="<?php echo esc_url(add_query_arg('task', 'dismissonboarding', $wpjobportal_action_url)); ?>">
                        <input type="hidden" name="form_request" value="wpjobportal" />
                        <?php wp_nonce_field('wpjobportal_postinstallation_nonce'); ?>
                        <button type="submit" class="button-link"><?php echo esc_html__('Hide Checklist for My Account', 'wp-job-portal'); ?></button>
                    </form>
                <?php endif; ?>
            </section>

            <section class="wpjobportal-sample-cleanup-card" aria-labelledby="wpjobportal-sample-cleanup-title">
                <h2 id="wpjobportal-sample-cleanup-title"><?php echo esc_html__('Sample Data', 'wp-job-portal'); ?></h2>

                <?php $wpjobportal_owner_notice = isset(wpjobportal::$_data['sample_owner_notice']) ? wpjobportal::$_data['sample_owner_notice'] : null; ?>
                <?php if (!empty($wpjobportal_owner_notice['text'])) : ?>
                    <div class="notice <?php echo $wpjobportal_owner_notice['type'] === 'success' ? 'notice-success' : 'notice-error'; ?> inline" role="status">
                        <p><?php echo esc_html($wpjobportal_owner_notice['text']); ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($wpjobportal_cleanup_result)) : ?>
                    <div class="notice <?php echo !empty($wpjobportal_cleanup_result['failed']) ? 'notice-error' : 'notice-success'; ?> inline" role="status">
                        <p>
                            <?php
                            echo esc_html(sprintf(
                                /* translators: 1: cleanup result deleted, 2: cleanup result skipped, 3: cleanup result failed */ __('Sample data cleanup: %1$d removed, %2$d kept, %3$d could not be removed.', 'wp-job-portal'),
                                absint($wpjobportal_cleanup_result['deleted']),
                                absint($wpjobportal_cleanup_result['skipped']),
                                absint($wpjobportal_cleanup_result['failed'])
                            ));
                            ?>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($wpjobportal_sample_preview['has_markers'])) : ?>
                    <?php
                    // 2026-11-20: plain wording and count tiles (was "strongly marked / tracked / eligible / protected").
                    $wpjobportal_sample_eligible = absint($wpjobportal_sample_preview['eligible']);
                    $wpjobportal_sample_kept = absint($wpjobportal_sample_preview['skipped']);
                    ?>
                    <p class="wjsd-lead">
                        <?php
                        if ($wpjobportal_sample_eligible === 0) {
                            /* translators: %d: number of sample records kept */
                            echo esc_html(sprintf(_n('Nothing to remove: the %d sample record left was changed or other data uses it, so it is kept.', 'Nothing to remove: the %d sample records left were changed or other data uses them, so they are kept.', $wpjobportal_sample_kept, 'wp-job-portal'), $wpjobportal_sample_kept));
                        } else {
                            /* translators: %d: number of sample records */
                            echo esc_html(sprintf(_n('%d sample record can be removed.', '%d sample records can be removed.', $wpjobportal_sample_eligible, 'wp-job-portal'), $wpjobportal_sample_eligible));
                        }
                        if ($wpjobportal_sample_eligible > 0 && $wpjobportal_sample_kept > 0) {
                            echo ' ';
                            /* translators: %d: number of sample records kept */
                            echo esc_html(sprintf(_n('%d is kept because it was changed or other data uses it.', '%d are kept because they were changed or other data uses them.', $wpjobportal_sample_kept, 'wp-job-portal'), $wpjobportal_sample_kept));
                        }
                        ?>
                    </p>
                    <ul class="wpjobportal-sample-counts wjsd-counts">
                        <?php
                        $wpjobportal_sample_labels = array(
                            'companies' => __('Companies', 'wp-job-portal'),
                            'jobs' => __('Jobs', 'wp-job-portal'),
                            'resumes' => __('Resumes', 'wp-job-portal'),
                            'applications' => __('Applications', 'wp-job-portal'),
                            'pages' => __('Pages', 'wp-job-portal'),
                        );
                        foreach ($wpjobportal_sample_labels as $wpjobportal_type => $wpjobportal_label) :
                            $wpjobportal_type_counts = isset($wpjobportal_sample_preview['counts'][$wpjobportal_type])
                                ? $wpjobportal_sample_preview['counts'][$wpjobportal_type]
                                : array('tracked' => 0, 'eligible' => 0, 'skipped' => 0);
                            if (absint($wpjobportal_type_counts['tracked']) === 0) {
                                continue;
                            }
                            ?>
                            <li>
                                <span class="wjsd-n"><?php echo esc_html(number_format_i18n(absint($wpjobportal_type_counts['eligible']))); ?></span>
                                <span class="wjsd-l"><?php echo esc_html($wpjobportal_label); ?></span>
                                <?php if (absint($wpjobportal_type_counts['skipped']) > 0) : ?>
                                    <span class="wjsd-k"><?php /* translators: %d: records kept */ echo esc_html(sprintf(__('%d kept', 'wp-job-portal'), absint($wpjobportal_type_counts['skipped']))); ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="wjsd-note"><?php echo esc_html__('Only records added by the sample import are removed. Your own jobs, companies, users, settings, payments and files are never touched.', 'wp-job-portal'); ?></p>
                    <?php if ($wpjobportal_sample_eligible === 0) : ?>
                        <?php // Nothing can be removed: no disabled checkbox and button. ?>
                    <?php elseif (current_user_can('manage_options')) : ?>
                        <form class="wpjobportal-sample-cleanup-form" method="post" action="<?php echo esc_url(add_query_arg('task', 'cleansampledata', $wpjobportal_action_url)); ?>">
                            <input type="hidden" name="form_request" value="wpjobportal" />
                            <?php wp_nonce_field('wpjobportal_postinstallation_nonce'); ?>
                            <label>
                                <input type="checkbox" name="sample_cleanup_confirmation" value="cleanup_marked_sample_data" required />
                                <?php echo esc_html__('I understand these sample records will be deleted permanently.', 'wp-job-portal'); ?>
                            </label>
                            <button type="submit" class="wjpl-btn wjpl-btn-sec wjsd-remove" <?php disabled(0, absint($wpjobportal_sample_preview['eligible'])); ?>><?php echo esc_html__('Remove Sample Data', 'wp-job-portal'); ?></button>
                        </form>
                    <?php else : ?>
                        <p class="wjsd-note"><?php echo esc_html__('Only an administrator can remove sample data.', 'wp-job-portal'); ?></p>
                    <?php endif; ?>

                    <?php
                    // Who owns the sample data, and a way to change it. An
                    // administrator who skipped the choice, or picked the wrong
                    // account, should not have to import the demo again.
                    if (current_user_can('manage_options')) :
                        $wpjobportal_owner_roles = array(
                            'employer' => array(WPJOBPORTAL_Sample_Data_Service::ROLE_EMPLOYER, __('Employer', 'wp-job-portal'), __('companies and jobs', 'wp-job-portal')),
                            'jobseeker' => array(WPJOBPORTAL_Sample_Data_Service::ROLE_JOBSEEKER, __('Job Seeker', 'wp-job-portal'), __('resumes and applications', 'wp-job-portal')),
                        );
                        ?>
                        <form class="wpjobportal-sample-owner-form" method="post" action="<?php echo esc_url(add_query_arg('task', 'assignsampleowner', $wpjobportal_action_url)); ?>">
                            <input type="hidden" name="form_request" value="wpjobportal" />
                            <?php wp_nonce_field('wpjobportal_postinstallation_nonce'); ?>
                            <h3><?php echo esc_html__('Sample Data Owner', 'wp-job-portal'); ?></h3>
                            <p class="wjsd-note"><?php echo esc_html__('The sample data shows in these accounts\' dashboards.', 'wp-job-portal'); ?></p>
                            <?php foreach ($wpjobportal_owner_roles as $wpjobportal_owner_key => $wpjobportal_owner_role) :
                                $wpjobportal_owner_now = WPJOBPORTAL_Sample_Data_Service::current_owner($wpjobportal_owner_role[0]);
                                $wpjobportal_owner_user = $wpjobportal_owner_now > 0 ? get_userdata($wpjobportal_owner_now) : false;
                                $wpjobportal_owner_list = WPJOBPORTAL_Sample_Data_Service::owner_candidates($wpjobportal_owner_role[0]);
                                $wpjobportal_owner_list[0] = (object) array('id' => '', 'text' => __('Keep as it is', 'wp-job-portal'));
                                $wpjobportal_owner_field = 'sample_' . $wpjobportal_owner_key . '_owner';
                                ?>
                                <div class="wpjobportal-sample-owner-row">
                                    <label for="<?php echo esc_attr($wpjobportal_owner_field); ?>"><?php echo esc_html($wpjobportal_owner_role[1]); ?></label>
                                    <p class="wpjobportal-sample-owner-now">
                                        <?php
                                        echo esc_html($wpjobportal_owner_user
                                            ? sprintf(
                                                /* translators: 1: user's name, 2: what they own. */
                                                __('%1$s owns the sample %2$s.', 'wp-job-portal'), $wpjobportal_owner_user->display_name, $wpjobportal_owner_role[2])
                                            : sprintf(
                                                /* translators: %s: what is unowned. */
                                                __('Nobody owns the sample %s yet, so no dashboard lists them.', 'wp-job-portal'), $wpjobportal_owner_role[2]));
                                        ?>
                                    </p>
                                    <?php echo wp_kses(WPJOBPORTALformfield::select($wpjobportal_owner_field, $wpjobportal_owner_list, '', '', array('class' => 'inputbox')), WPJOBPORTAL_ALLOWED_TAGS); ?>
                                </div>
                            <?php endforeach; ?>
                            <p class="wpjobportal-sample-owner-actions">
                                <button type="submit" class="wjpl-btn wjpl-btn-sec"><?php echo esc_html__('Change Owner', 'wp-job-portal'); ?></button>
                                <a href="<?php echo esc_url(admin_url('user-new.php')); ?>" target="_blank" rel="noopener"><?php echo esc_html__('Add New User', 'wp-job-portal'); ?></a>
                            </p>
                        </form>
                    <?php endif; ?>
                <?php else : ?>
                    <p class="wjsd-note"><?php echo esc_html__('There is no sample data to remove. Content that only looks like sample data is never removed automatically, because it may be yours.', 'wp-job-portal'); ?></p>
                <?php endif; ?>
            </section>
<?php $wpjobportal_setup_cards = ob_get_clean(); ?>
<?php if ($wpjobportal_setup_done) :
    $wpjobportal_steps_left = max(0, absint($wpjobportal_onboarding['total']) - absint($wpjobportal_onboarding['completed']));
    $wpjobportal_mode_error = absint(WPJOBPORTALrequest::getVar('wpjobportal_setup_error')) === 1;
    ?>
<div id="wpjobportaladmin-wrapper" class="wjpl-page wpjp-setup-overview">
    <div id="wpjobportaladmin-leftmenu">
        <?php WPJOBPORTALincluder::getTemplate('templates/admin/leftmenue', array('wpjobportal_module' => 'postinstallation')); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <div class="wjpl">
            <?php
            WPJOBPORTAL_Admin_List_UI::page_head(
                __('Site Mode & Setup', 'wp-job-portal'),
                $wpjobportal_steps_left === 0
                    /* translators: %s: site mode, e.g. Job Marketplace */
                    ? sprintf(__('Your setup is complete. The site runs as %s.', 'wp-job-portal'), WPJOBPORTAL_Product_Mode_Service::get_label())
                    /* translators: 1: steps left, 2: site mode */
                    : sprintf(_n('%1$d setup step left. The site runs as %2$s.', '%1$d setup steps left. The site runs as %2$s.', $wpjobportal_steps_left, 'wp-job-portal'), $wpjobportal_steps_left, WPJOBPORTAL_Product_Mode_Service::get_label()),
                array(__('How Modes Work', 'wp-job-portal') => admin_url('admin.php?page=wpjobportal_postinstallation&wpjobportallt=modeguide'))
            );
            ?>
            <div class="wpjobportal-post-data wpjp-setup-overview-body">
                <details class="wjpl-card wpjp-mode-change"<?php echo $wpjobportal_mode_error ? ' open' : ''; ?>>
                    <summary>
                        <?php /* 2026-11-20: the mode first, as a one-line bar; the choice opens below it. */ ?>
                        <span class="wpjp-mode-change-title"><?php echo esc_html__('Site Mode', 'wp-job-portal'); ?></span>
                        <span class="wjpl-pill wjpl-pill-info wpjp-mode-change-now"><?php echo esc_html(WPJOBPORTAL_Product_Mode_Service::get_label()); ?></span>
                        <span class="wpjp-mode-change-act"><?php echo esc_html__('Change Mode', 'wp-job-portal'); ?><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></span>
                    </summary>
                    <div class="wpjp-mode-change-warning" role="note">
                        <?php echo esc_html__('Changing mode applies the new mode\'s defaults to registration, approvals and the admin menu, so settings you changed by hand there may be reset. Jobs, companies, candidates and applications are kept. You then go through the setup steps again.', 'wp-job-portal'); ?>
                    </div>
                    <?php echo $wpjobportal_mode_form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it was built above ?>
                </details>
                <?php echo $wpjobportal_setup_cards; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it was built above ?>
            </div>
        </div>
    </div>
</div>
<?php else :
    $wpjobportal_setup_title = __('Choose Mode', 'wp-job-portal');
    $wpjobportal_setup_count = __('Step 1 of 4', 'wp-job-portal');
    $wpjobportal_setup_summary = __('Pick how your site will be used. You can change the mode later under Site Mode.', 'wp-job-portal');
    $wpjobportal_setup_active = 'mode';
    ?>
<div id="wpjobportaladmin-wrapper" class="wjsu">
    <div class="wjsu-layout">
        <?php include __DIR__ . '/setup-steps.php'; ?>
        <div class="wjsu-main">
            <?php include __DIR__ . '/setup-head.php'; ?>
            <div class="wjsu-modeform wpjobportal-post-data wpjp-setup-overview-body">
<?php echo $wpjobportal_mode_form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it was built above ?>
            </div>
<?php
// The checklist and sample-data cards belong to the overview after setup. Here,
// before a mode is saved, their buttons only led away from the first step.
?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
wp_register_script( 'wpjobportal-mode-setup', '', array('jquery'), WPJOBPORTAL_VERSION, true );
wp_enqueue_script('wpjobportal-mode-setup');
wp_add_inline_script(
    'wpjobportal-mode-setup',
    "jQuery(function ($) {
        var updateMode = function () {
            var selected = $('input[name=\"product_mode\"]:checked');
            $('.wpjobportal-post-employer-mode-single').removeClass('wpj-is-selected');
            selected.closest('.wpjobportal-post-employer-mode-single').addClass('wpj-is-selected');
            $('#enable_multiple_employers_mode').val(selected.val() === 'marketplace' ? '1' : '0');
            $('.second-part').toggleClass('wpjobportal-mode-step-optional', selected.val() !== 'marketplace');
            $('.wpjp-mode-preview').hide().find('.wpjp-mode-restore').prop('disabled', true);
            $('.wpjp-mode-preview[data-mode=\"' + selected.val() + '\"]').show().find('.wpjp-mode-restore').prop('disabled', false);
            var stepCount = $('#wpjobportal-mode-step-count');
            stepCount.text(selected.val() === 'marketplace' ? stepCount.data('marketplace') : stepCount.data('careers'));
        };
        $('input[name=\"product_mode\"]').on('change', updateMode);
        updateMode();
    });"
);
?>
