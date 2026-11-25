<?php
if (!defined('ABSPATH')) die('Restricted Access');
    // The owner pickers are plain selects. They used the Chosen widget, which
    // drew them taller and squarer than every other field in the wizard with
    // a clipped arrow; a native select takes the wizard's own field style and
    // still jumps to a user as their name is typed.
    wp_register_script( 'wpjobportal-inline-handle', '', array(), WPJOBPORTAL_VERSION, false );
    wp_enqueue_script( 'wpjobportal-inline-handle' );

    $wpjobportal_inline_js_script = "
        // The owner lists follow the Users screen: an administrator who adds a
        // user in the other tab finds them here on coming back, without
        // reloading the form they were filling in.
        function wpjpRefreshOwnerLists() {
            fetch(window.location.href, {credentials: 'same-origin'}).then(function (r) { return r.text(); }).then(function (html) {
                var fresh = new DOMParser().parseFromString(html, 'text/html');
                ['employer_id', 'jobseeker_id'].forEach(function (id) {
                    var now = document.getElementById(id), next = fresh.getElementById(id);
                    if (!now || !next) { return; }
                    var keep = now.value;
                    now.innerHTML = next.innerHTML;
                    now.value = keep;
                });
                wpjpSyncOwners();
            }).catch(function () {});
        }
        // Whoever is chosen for one role is greyed out in the other list, so
        // the same account cannot be picked twice; and once both are chosen,
        // one line says what each of them will own.
        function wpjpOwnerName(select) {
            var option = select.options[select.selectedIndex];
            return option && option.value ? (option.getAttribute('data-name') || option.text).replace(/ \(.*$/, '') : '';
        }
        function wpjpSyncOwners() {
            var employer = document.getElementById('employer_id'), seeker = document.getElementById('jobseeker_id');
            if (!employer || !seeker) { return; }
            [[employer, seeker, '" . esc_js(__('chosen as employer', 'wp-job-portal')) . "'], [seeker, employer, '" . esc_js(__('chosen as job seeker', 'wp-job-portal')) . "']].forEach(function (pair) {
                var taken = pair[0].value;
                Array.prototype.forEach.call(pair[1].options, function (option) {
                    if (!option.hasAttribute('data-name')) { option.setAttribute('data-name', option.text); }
                    var off = option.value !== '' && option.value === taken;
                    option.disabled = off;
                    option.text = off ? option.getAttribute('data-name').replace(/ - .*$/, '') + ' - ' + pair[2] : option.getAttribute('data-name');
                });
            });
            var summary = document.getElementById('wpjp-sample-owner-summary');
            var who = wpjpOwnerName(employer), whom = wpjpOwnerName(seeker);
            if (who && whom) {
                summary.querySelector('span').textContent = '" . esc_js(/* translators: 1: value, 2: value */ __('%1$s will own the sample companies and jobs, and %2$s the sample resumes and applications.', 'wp-job-portal')) . "'.replace('%1\$s', who).replace('%2\$s', whom);
                summary.hidden = false;
            } else {
                summary.hidden = true;
            }
        }
        jQuery(document).on('change', '#employer_id, #jobseeker_id', wpjpSyncOwners);
        jQuery(wpjpSyncOwners);
        // Coming back to this tab fires one or the other depending on the
        // browser, so both are heard.
        window.addEventListener('focus', wpjpRefreshOwnerLists);
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') { wpjpRefreshOwnerLists(); }
        });
        jQuery(document).on('change', '#employer_id, #jobseeker_id', function () {
            document.getElementById('wpjp-sample-owner-error').hidden = true;
        });
        function wpjpSampleNext() {
            var message = '';
            if (jQuery('#sampledata').val() == 1) {
                var employer = jQuery('#employer_id').val(), seeker = jQuery('#jobseeker_id').val();
                if (!employer || !seeker) {
                    message = '" . esc_js(__('Choose who owns the sample data: an employer and a job seeker. Add a user first if you need one, or choose No to skip the sample data.', 'wp-job-portal')) . "';
                } else if (employer === seeker) {
                    message = '" . esc_js(__('Choose different users for the employer and the job seeker. One account cannot be both.', 'wp-job-portal')) . "';
                }
            }
            var box = document.getElementById('wpjp-sample-owner-error');
            if (message) {
                box.textContent = message;
                box.hidden = false;
                box.scrollIntoView({block: 'center'});
                return;
            }
            box.hidden = true;
            document.getElementById('wpjobportal-form-ins').submit();
        }
        function showHideUserForm() {
            var sampledata = jQuery('#sampledata').val();
            if (sampledata == 0) {
                jQuery('.wpjobportal-post-show-default-user-form').addClass('wpjobportal-post-hide-default-user-form');
            } else {
                jQuery('.wpjobportal-post-show-default-user-form').removeClass('wpjobportal-post-hide-default-user-form');
            }
        }
        jQuery(document).ready(function () {
            jQuery('.inputbox').on('focus', function () {
              jQuery(this)
                .closest('.wpjobportal-post-val')
                .prev('.wpjobportal-post-tit')
                .css('color', '#1572e8');
            });
            jQuery('.inputbox').on('blur', function () {
              jQuery(this)
                .closest('.wpjobportal-post-val')
                .prev('.wpjobportal-post-tit')
                .css('color', '');
            });
          });
               
    ";
    wp_add_inline_script( 'wpjobportal-inline-handle', $wpjobportal_inline_js_script );

$wpjobportal_yesno = array((object) array('id' => 1, 'text' => esc_html(__('Yes', 'wp-job-portal')))
                    , (object) array('id' => 0, 'text' => esc_html(__('No', 'wp-job-portal'))));
?>
<?php
// Sample data needs an owner for each role; see WPJOBPORTAL_Sample_Data_Service.
// The first entry is a prompt, not a choice, so it posts nothing.
$wpjobportal_owner_lists = array();
foreach (array('employer' => WPJOBPORTAL_Sample_Data_Service::ROLE_EMPLOYER, 'jobseeker' => WPJOBPORTAL_Sample_Data_Service::ROLE_JOBSEEKER) as $wpjobportal_owner_key => $wpjobportal_owner_role) {
    $wpjobportal_owner_list = WPJOBPORTAL_Sample_Data_Service::owner_candidates($wpjobportal_owner_role);
    $wpjobportal_owner_list[0] = (object) array('id' => '', 'text' => __('Choose a user', 'wp-job-portal'));
    $wpjobportal_owner_lists[$wpjobportal_owner_key] = $wpjobportal_owner_list;
}
$wpjobportal_owner_notice = isset(wpjobportal::$_data['sample_owner_notice']) ? wpjobportal::$_data['sample_owner_notice'] : null;
$wpjobportal_owners = array(
    'employer_id' => array(
        __('Sample Employer', 'wp-job-portal'),
        WPJOBPORTALformfield::select('employer_id', $wpjobportal_owner_lists['employer'], WPJOBPORTAL_Sample_Data_Service::default_owner(WPJOBPORTAL_Sample_Data_Service::ROLE_EMPLOYER) ?: '', '', array('class' => 'inputbox wpjobportal-userselect')),
        __('Owns the sample companies and jobs, and sees them in the employer dashboard. A new user added on the WordPress Users screen appears here when you come back to this tab.', 'wp-job-portal'),
    ),
    'jobseeker_id' => array(
        __('Sample Job Seeker', 'wp-job-portal'),
        WPJOBPORTALformfield::select('jobseeker_id', $wpjobportal_owner_lists['jobseeker'], WPJOBPORTAL_Sample_Data_Service::default_owner(WPJOBPORTAL_Sample_Data_Service::ROLE_JOBSEEKER) ?: '', '', array('class' => 'inputbox wpjobportal-userselect')),
        __('Owns the sample resumes and applications, and sees them in the job seeker dashboard. Choose a different user from the employer; one account cannot be both.', 'wp-job-portal'),
    ),
);
$wpjobportal_setup_title = __('Sample Data', 'wp-job-portal');
$wpjobportal_setup_count = __('Step 3 of 4', 'wp-job-portal');
$wpjobportal_setup_summary = __('Choose who owns the sample data: an employer and a job seeker. Add a user first if you need one, or choose No to skip it.', 'wp-job-portal');
$wpjobportal_setup_active = 'sample';
$wpjobportal_new_tab = '<span class="screen-reader-text">' . esc_html__('(opens in a new tab)', 'wp-job-portal') . '</span>';
?>
<div id="wpjobportaladmin-wrapper" class="wjsu">
    <div class="wjsu-layout">
        <?php include __DIR__ . '/setup-steps.php'; ?>
        <div class="wjsu-main">
            <?php include __DIR__ . '/setup-head.php'; ?>
            <form id="wpjobportal-form-ins" class="wpjobportal-form wjsu-form" method="post" action="<?php echo esc_url_raw(admin_url("admin.php?page=wpjobportal_postinstallation&task=savesampledata")); ?>">
                <div id="wpjp-sample-owner-error" class="wjsu-error" role="alert"<?php echo empty($wpjobportal_owner_notice['text']) ? ' hidden' : ''; ?>><?php echo empty($wpjobportal_owner_notice['text']) ? '' : esc_html($wpjobportal_owner_notice['text']); ?></div>
                <section class="wjsu-card">
                    <h2><?php echo esc_html__('Sample Data', 'wp-job-portal'); ?></h2>
                    <div class="wjsu-row">
                        <label class="wjsu-label" for="sampledata"><?php echo esc_html__('Insert Sample Data', 'wp-job-portal'); ?></label>
                        <div class="wjsu-field">
                            <?php echo wp_kses(WPJOBPORTALformfield::select('sampledata', $wpjobportal_yesno, 1, '', array('class' => 'inputbox', 'onchange' => 'showHideUserForm()')), WPJOBPORTAL_ALLOWED_TAGS); ?>
                            <p class="wjsu-help"><?php echo esc_html__('Adds example companies, jobs, resumes and applications so you can see the site working. Remove them any time from Site Mode & Setup.', 'wp-job-portal'); ?></p>
                        </div>
                    </div>
                    <?php foreach ($wpjobportal_owners as $wpjobportal_owner_id => $wpjobportal_owner) : ?>
                        <div class="wjsu-row wpjobportal-post-show-default-user-form">
                            <label class="wjsu-label" for="<?php echo esc_attr($wpjobportal_owner_id); ?>"><?php echo esc_html($wpjobportal_owner[0]); ?></label>
                            <div class="wjsu-field">
                                <div class="wjsu-inline">
                                    <?php echo wp_kses($wpjobportal_owner[1], WPJOBPORTAL_ALLOWED_TAGS); ?>
                                    <a class="wjsu-btn wjsu-btn-sec" target="_blank" rel="noopener" href="<?php echo esc_url(admin_url('user-new.php')); ?>"><?php echo esc_html__('Add New User', 'wp-job-portal'); ?><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9"/></svg><?php echo wp_kses_post($wpjobportal_new_tab); ?></a>
                                </div>
                                <p class="wjsu-help"><?php echo esc_html($wpjobportal_owner[2]); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div id="wpjp-sample-owner-summary" class="wjsu-owner-summary wpjobportal-post-show-default-user-form" role="status" hidden><span></span></div>
                </section>

                <?php if (wpjobportal::$wpjobportal_theme_chk == 0) : ?>
                    <?php $wpjobportal_multiple_employers = get_option('wpjobportal_multiple_employers', 1); ?>
                    <section class="wjsu-card">
                        <h2><?php echo esc_html__('Menus', 'wp-job-portal'); ?></h2>
                        <div class="wjsu-row">
                            <label class="wjsu-label" for="jsmenu"><?php echo esc_html__('Job Seeker Menu', 'wp-job-portal'); ?></label>
                            <div class="wjsu-field"><?php echo wp_kses(WPJOBPORTALformfield::select('jsmenu', $wpjobportal_yesno, 1, '', array('class' => 'inputbox')), WPJOBPORTAL_ALLOWED_TAGS); ?></div>
                        </div>
                        <?php if ($wpjobportal_multiple_employers == 1) : ?>
                            <div class="wjsu-row">
                                <label class="wjsu-label" for="empmenu"><?php echo esc_html__('Employer Menu', 'wp-job-portal'); ?></label>
                                <div class="wjsu-field"><?php echo wp_kses(WPJOBPORTALformfield::select('empmenu', $wpjobportal_yesno, 1, '', array('class' => 'inputbox')), WPJOBPORTAL_ALLOWED_TAGS); ?></div>
                            </div>
                        <?php else : ?>
                            <div class="wjsu-row">
                                <label class="wjsu-label" for="job_listing_menu"><?php echo esc_html__('Jobs Listing Menu', 'wp-job-portal'); ?></label>
                                <div class="wjsu-field"><?php echo wp_kses(WPJOBPORTALformfield::select('job_listing_menu', $wpjobportal_yesno, 1, '', array('class' => 'inputbox')), WPJOBPORTAL_ALLOWED_TAGS); ?></div>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php elseif (wpjobportal::$wpjobportal_theme_chk != 1) : ?>
                    <section class="wjsu-card">
                        <h2><?php echo esc_html__('Theme Pages', 'wp-job-portal'); ?></h2>
                        <div class="wjsu-row">
                            <label class="wjsu-label" for="temp_data"><?php echo esc_html__('Job Hub Sample Data', 'wp-job-portal'); ?></label>
                            <div class="wjsu-field">
                                <?php echo wp_kses(WPJOBPORTALformfield::select('temp_data', $wpjobportal_yesno, 1, '', array('class' => 'inputbox')), WPJOBPORTAL_ALLOWED_TAGS); ?>
                                <p class="wjsu-help"><?php echo esc_html__('Yes creates and publishes the pages and menus of the job manager template.', 'wp-job-portal'); ?></p>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>

                <div class="wjsu-foot">
                    <a class="wjsu-btn wjsu-btn-sec" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_postinstallation&wpjobportallt=stepone')); ?>"><?php echo esc_html__('Back', 'wp-job-portal'); ?></a>
                    <button type="button" class="wjsu-btn wjsu-btn-pri" onclick="wpjpSampleNext();"><?php echo esc_html__('Next', 'wp-job-portal'); ?><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
                </div>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('form_request', 'wpjobportal'), WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('step', 3), WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('_wpnonce', esc_html(wp_create_nonce('wpjobportal_postinstallation_nonce'))), WPJOBPORTAL_ALLOWED_TAGS); ?>
            </form>
        </div>
    </div>
</div>
