<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
// 2.9.3 (mockup board 9 = 9b): the page gets its own class per design, so its rules touch this page only.
$wpjobportal_ar_elegant = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
?>
<div class="wjportal-main-up-wrapper <?php echo $wpjobportal_ar_elegant ? 'wjportal-applicants-eleg' : 'wjportal-applicants-std'; ?>">
<?php
if ( !WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_module' => 'jobapply'))) {
    return;
}
if (wpjobportal::$_error_flag == null) {
    $wpjobportal_ids=absint(WPJOBPORTALrequest::getVar('jobid'));
    $wpjobportal_id=isset($wpjobportal_ids) ? $wpjobportal_ids : null;
    $wpjobportal_ar_job = (isset(wpjobportal::$_data[4]['jobinfo'][0]) && is_object(wpjobportal::$_data[4]['jobinfo'][0])) ? wpjobportal::$_data[4]['jobinfo'][0] : null;
    $wpjobportal_ar_counts = isset(wpjobportal::$_data[0]) && is_array(wpjobportal::$_data[0]) ? wpjobportal::$_data[0] : array();
    $wpjobportal_ar_n = function ($wpjobportal_k) use ($wpjobportal_ar_counts) { return isset($wpjobportal_ar_counts[$wpjobportal_k]) ? (int) $wpjobportal_ar_counts[$wpjobportal_k] : 0; };
    $wpjobportal_ar_applied = $wpjobportal_ar_n('applied');
    $wpjobportal_ar_ta = (int) WPJOBPORTALrequest::getVar('ta', null, 1);
    ?>
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <?php do_action('wpjobportal_addons_sendmessage_popup_main_outer'); ?>
        <?php do_action('wpjobportal_addons_coverletter_popup_main_outer'); ?>
        <div class="wjportal-page-header">
            <div class="wjportal-page-header-cnt">
                <?php
                    if (true) { // 9b: a way back to My Jobs above the heading (2.9.3: both designs, owner A 1 Dec)
                        echo WPJOBPORTALbreadcrumbs::getPageBack(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'myjobs')), __('My Jobs', 'wp-job-portal'), 'wjportal-ar-back'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 2.9.4 (owner, 9 Dec 2026): setting decides trail/back link; escaped inside getPageBack()
                    }
                    if(!WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'jobapply','wpjobportal_layout' =>'appliedres'))){
                        return;
                    }
                    if ($wpjobportal_ar_job) { // 2.9.3: both designs ?>
                        <p class="wjportal-ar-summary"><?php
                            /* translators: 1: number of applicants, 2: job title */
                            echo esc_html(sprintf(_n('%1$s applicant for %2$s', '%1$s applicants for %2$s', $wpjobportal_ar_applied, 'wp-job-portal'), number_format_i18n($wpjobportal_ar_applied), $wpjobportal_ar_job->title));
                        ?></p>
                    <?php }
                ?>
            </div>
            <div class="wjportal-header-actions">
                <?php
                $wpjobportal_image1 = esc_url(WPJOBPORTAL_PLUGIN_URL) . "includes/images/sort-up.png";
                $wpjobportal_image2 = esc_url(WPJOBPORTAL_PLUGIN_URL) . "includes/images/sort-down.png";
                if (wpjobportal::$_data['sortby'] == 1) {
                    $wpjobportal_image = $wpjobportal_image1;
                } else {
                    $wpjobportal_image = $wpjobportal_image2;
                }
                $wpjobportal_categoryarray = array(
                    (object) array('id' => 1, 'text' => esc_html(__('Application Title', 'wp-job-portal'))),
                    (object) array('id' => 2, 'text' => esc_html(__('First Name', 'wp-job-portal'))),
                    (object) array('id' => 3, 'text' => esc_html(__('Category', 'wp-job-portal'))),
                    (object) array('id' => 4, 'text' => esc_html(__('Job Type', 'wp-job-portal'))),
                    (object) array('id' => 5, 'text' => esc_html(__('Location', 'wp-job-portal'))),
                    (object) array('id' => 6, 'text' => esc_html(__('Created', 'wp-job-portal')))
                );
            // resume filters
                WPJOBPORTALincluder::getTemplate('jobapply/views/frontend/filter',array(
                    'wpjobportal_sortbylist' => $wpjobportal_categoryarray,
                    'wpjobportal_layout' => 'sortby',
                    'wpjobportal_image' => $wpjobportal_image,
                    'wpjobportal_image1' => $wpjobportal_image1,
                    'wpjobportal_image2' => $wpjobportal_image2
                ));
                if ($wpjobportal_ar_elegant) { // 9b Elegant: Export All beside the sort, with its download icon
                    ob_start();
                    do_action('wpjobportal_addons_resume_top_buttons_actions_export', wpjobportal::$_data['jobid']);
                    $wpjobportal_ar_export = (string) ob_get_clean();
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the Export add-on's own escaped link, with a fixed icon added after its opening tag
                    echo preg_replace('/(<a\b[^>]*>)/', '$1<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"></path></svg>', $wpjobportal_ar_export, 1);
                }
            ?>
            </div>
        </div>
        <div id="job-applied-resume-wrapper" class="wjportal-job-applied-resume">
            <?php if (!$wpjobportal_ar_elegant) { ?>
                <div class="wjportal-section-heading"><?php echo esc_html(__('Job Info','wp-job-portal')); ?></div>
            <?php } ?>
            <?php
            /*
             * 2.9.3 (9b): this page's own job summary. It used to borrow the shared
             * job card, which the Job List and My Jobs also use.
             */
            if ($wpjobportal_ar_job) {
                $wpjobportal_ar_jobmodel = WPJOBPORTALincluder::getJSModel('job');
                $wpjobportal_ar_job_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'viewjob', 'wpjobportalid'=>$wpjobportal_ar_job->jobaliasid));
                $wpjobportal_ar_comp_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_ar_job->companyid));
                $wpjobportal_ar_print = $wpjobportal_ar_jobmodel->checkLinks('jobcategory');
                $wpjobportal_ar_cat = (isset($wpjobportal_ar_print[0]) && $wpjobportal_ar_print[0] == 1 && !empty($wpjobportal_ar_job->cat_title)) ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_ar_job->cat_title) : '';
                $wpjobportal_ar_print = $wpjobportal_ar_jobmodel->checkLinks('city');
                $wpjobportal_ar_city = (isset($wpjobportal_ar_print[0]) && $wpjobportal_ar_print[0] == 1 && !empty($wpjobportal_ar_job->location)) ? (string) $wpjobportal_ar_job->location : '';
                $wpjobportal_ar_print = $wpjobportal_ar_jobmodel->checkLinks('jobtype');
                $wpjobportal_ar_type = (isset($wpjobportal_ar_print[0]) && $wpjobportal_ar_print[0] == 1 && !empty($wpjobportal_ar_job->jobtypetitle)) ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_ar_job->jobtypetitle) : '';
                $wpjobportal_ar_print = $wpjobportal_ar_jobmodel->checkLinks('jobsalaryrange');
                $wpjobportal_ar_salary = (isset($wpjobportal_ar_print[0]) && $wpjobportal_ar_print[0] == 1) ? (string) wpjobportal::$_common->getSalaryRangeView($wpjobportal_ar_job->salarytype, $wpjobportal_ar_job->salarymin, $wpjobportal_ar_job->salarymax, $wpjobportal_ar_job->currency) : '';
                $wpjobportal_ar_per = ($wpjobportal_ar_salary !== '' && ($wpjobportal_ar_job->salarytype == 2 || $wpjobportal_ar_job->salarytype == 3) && !empty($wpjobportal_ar_job->srangetypetitle)) ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_ar_job->srangetypetitle) : '';
                $wpjobportal_ar_show_comp = (empty(wpjobportal::$_data['shortcode_option_hide_company_name']) && wpjobportal::$_config->getConfigValue('comp_name'));
                $wpjobportal_ar_new = false;
                if (in_array('joblistingenhancer', wpjobportal::$_active_addons)) {
                    $wpjobportal_ar_new_days = (int) wpjobportal::$_config->getConfigValue('job_new_badge_days');
                    if ($wpjobportal_ar_new_days > 0 && !empty($wpjobportal_ar_job->created)) {
                        $wpjobportal_ar_new = (round((current_time('timestamp') - strtotime($wpjobportal_ar_job->created)) / DAY_IN_SECONDS) <= $wpjobportal_ar_new_days);
                    }
                }
                $wpjobportal_ar_left = null;
                if (!empty($wpjobportal_ar_job->stoppublishing) && strtotime((string) $wpjobportal_ar_job->stoppublishing)) {
                    $wpjobportal_ar_left = max(0, (int) floor((strtotime(date_i18n('Y-m-d', strtotime((string) $wpjobportal_ar_job->stoppublishing))) - strtotime(date_i18n('Y-m-d'))) / DAY_IN_SECONDS));
                }
                $wpjobportal_ar_views = $wpjobportal_ar_n('hits');
                /* translators: %s: how long ago, e.g. 3 days */
                $wpjobportal_ar_posted = !empty($wpjobportal_ar_job->created) ? sprintf(__('Posted %s ago', 'wp-job-portal'), human_time_diff(strtotime($wpjobportal_ar_job->created), strtotime(date_i18n('Y-m-d H:i:s')))) : '';
                $wpjobportal_ar_ini = !empty($wpjobportal_ar_job->companyname) ? WPJOBPORTALincluder::getJSModel('common')->getCompanyInitials($wpjobportal_ar_job->companyname) : '';
                $wpjobportal_ar_new_tag = $wpjobportal_ar_new ? '<span class="wpjp-badge-new wjportal-ar-newtag">' . esc_html__('New', 'wp-job-portal') . '</span>' : '';
                if ($wpjobportal_ar_elegant) { ?>
                    <section class="wjportal-ar-job" aria-label="<?php echo esc_attr__('Job', 'wp-job-portal'); ?>">
                        <?php if (!empty($wpjobportal_ar_job->logofilename) && !empty($wpjobportal_ar_job->companyid)) { // 1 Dec 2026 (owner): logo when there is one ?>
                        <a class="wjportal-ar-logo wjportal-has-logo" href="<?php echo esc_url($wpjobportal_ar_comp_url); ?>" aria-hidden="true" tabindex="-1"><img src="<?php echo esc_url(WPJOBPORTALincluder::getJSModel('company')->getLogoUrl($wpjobportal_ar_job->companyid, $wpjobportal_ar_job->logofilename)); ?>" alt="" /></a>
                        <?php } else { ?>
                        <a class="wjportal-ar-logo" href="<?php echo esc_url($wpjobportal_ar_comp_url); ?>" aria-hidden="true" tabindex="-1"><?php echo esc_html($wpjobportal_ar_ini); ?></a>
                        <?php } ?>
                        <div class="wjportal-ar-jobmain">
                            <div class="wjportal-ar-jobtitle"><a href="<?php echo esc_url($wpjobportal_ar_job_url); ?>"><?php echo esc_html($wpjobportal_ar_job->title); ?></a><?php echo wp_kses($wpjobportal_ar_new_tag, WPJOBPORTAL_ALLOWED_TAGS); ?></div>
                            <p class="wjportal-ar-jobmeta">
                                <?php if ($wpjobportal_ar_show_comp) { ?><a href="<?php echo esc_url($wpjobportal_ar_comp_url); ?>"><?php echo esc_html($wpjobportal_ar_job->companyname); ?></a><?php } ?>
                                <?php if ($wpjobportal_ar_cat !== '') { ?><span><?php echo esc_html($wpjobportal_ar_cat); ?></span><?php } ?>
                                <?php if ($wpjobportal_ar_city !== '') { ?><span><?php echo WPJOBPORTALincluder::getJSModel('city')->getLocationShortHtml($wpjobportal_ar_city); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the city model ?></span><?php } ?>
                                <?php if ($wpjobportal_ar_type !== '') { ?><span><?php echo esc_html($wpjobportal_ar_type); ?></span><?php } ?>
                                <?php if ($wpjobportal_ar_salary !== '') { ?><strong><?php echo esc_html($wpjobportal_ar_salary . ($wpjobportal_ar_per !== '' ? ' / ' . $wpjobportal_ar_per : '')); ?></strong><?php } ?>
                            </p>
                        </div>
                        <div class="wjportal-ar-counts">
                            <div class="wjportal-ar-count"><strong><?php echo esc_html(number_format_i18n($wpjobportal_ar_views)); ?></strong><span><?php echo esc_html(_n('View', 'Views', $wpjobportal_ar_views, 'wp-job-portal')); ?></span></div>
                            <div class="wjportal-ar-count is-applied"><strong><?php echo esc_html(number_format_i18n($wpjobportal_ar_applied)); ?></strong><span><?php echo esc_html__('Applied', 'wp-job-portal'); ?></span></div>
                            <?php if ($wpjobportal_ar_left !== null) { ?><div class="wjportal-ar-count is-left"><strong><?php echo esc_html(number_format_i18n($wpjobportal_ar_left)); ?></strong><span><?php echo esc_html__('Days Left', 'wp-job-portal'); ?></span></div><?php } ?>
                        </div>
                    </section>
                <?php } else { ?>
                    <section class="wjportal-ar-job" aria-label="<?php echo esc_attr__('Job', 'wp-job-portal'); ?>">
                        <div class="wjportal-ar-jobmain">
                            <p class="wjportal-ar-topline">
                                <?php if ($wpjobportal_ar_show_comp) { ?><a class="wjportal-ar-company" href="<?php echo esc_url($wpjobportal_ar_comp_url); ?>"><?php echo esc_html($wpjobportal_ar_job->companyname); ?></a><?php } ?>
                                <?php if ($wpjobportal_ar_city !== '') { ?><span class="wjportal-ar-city"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"></path><circle cx="12" cy="10" r="2.5"></circle></svg><?php echo WPJOBPORTALincluder::getJSModel('city')->getLocationShortHtml($wpjobportal_ar_city); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the city model ?></span><?php } ?>
                            </p>
                            <h2 class="wjportal-ar-jobtitle"><a href="<?php echo esc_url($wpjobportal_ar_job_url); ?>"><?php echo esc_html($wpjobportal_ar_job->title); ?></a><?php echo wp_kses($wpjobportal_ar_new_tag, WPJOBPORTAL_ALLOWED_TAGS); ?></h2>
                            <p class="wjportal-ar-jobmeta">
                                <?php if ($wpjobportal_ar_type !== '') { ?><span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg><?php echo esc_html($wpjobportal_ar_type); ?></span><?php } ?>
                                <?php if ($wpjobportal_ar_cat !== '') { ?><span><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M20 12l-8 8-9-9V3h8z"></path><circle cx="7.5" cy="7.5" r="1.5"></circle></svg><?php echo esc_html($wpjobportal_ar_cat); ?></span><?php } ?>
                                <?php if ($wpjobportal_ar_salary !== '') { ?><span class="wjportal-ar-salary"><?php echo esc_html($wpjobportal_ar_salary); ?><?php if ($wpjobportal_ar_per !== '') { ?> <span>/ <?php echo esc_html($wpjobportal_ar_per); ?></span><?php } ?></span><?php } ?>
                                <?php if ($wpjobportal_ar_posted !== '') { ?><span class="wjportal-ar-posted"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg><?php echo esc_html($wpjobportal_ar_posted); ?></span><?php } ?>
                            </p>
                            <p class="wjportal-ar-stats">
                                <span><strong><?php echo esc_html__('Views', 'wp-job-portal'); ?>:</strong> <?php echo esc_html(number_format_i18n($wpjobportal_ar_views)); ?></span>
                                <span><strong><?php echo esc_html__('Applied', 'wp-job-portal'); ?>:</strong> <?php echo esc_html(number_format_i18n($wpjobportal_ar_applied)); ?></span>
                                <?php if ($wpjobportal_ar_left !== null) { ?><span><strong><?php echo esc_html__('Days Left', 'wp-job-portal'); ?>:</strong> <em><?php echo esc_html(number_format_i18n($wpjobportal_ar_left)); ?></em></span><?php } ?>
                            </p>
                        </div>
                        <?php if (!empty($wpjobportal_ar_job->logofilename) && !empty($wpjobportal_ar_job->companyid)) { // 1 Dec 2026 (owner): logo when there is one ?>
                        <a class="wjportal-ar-logo wjportal-has-logo" href="<?php echo esc_url($wpjobportal_ar_comp_url); ?>" aria-hidden="true" tabindex="-1"><img src="<?php echo esc_url(WPJOBPORTALincluder::getJSModel('company')->getLogoUrl($wpjobportal_ar_job->companyid, $wpjobportal_ar_job->logofilename)); ?>" alt="" /></a>
                        <?php } else { ?>
                        <a class="wjportal-ar-logo" href="<?php echo esc_url($wpjobportal_ar_comp_url); ?>" aria-hidden="true" tabindex="-1"><?php echo esc_html($wpjobportal_ar_ini); ?></a>
                        <?php } ?>
                    </section>
                <?php }
            }
            ?>
            <?php
            /*
             * 2.9.3 (9b): the status tabs, drawn here with Recruit Suite's own links and
             * counts (that add-on drew them before; it still has to be active for them to
             * show). Board order, Title Case, and a status with nobody in it is grey.
             */
            if (has_action('wpjobportal_addons_resume_top_buttons_actions') && !empty($wpjobportal_ar_counts['jobid'])) {
                $wpjobportal_ar_tabs = array(
                    1 => array(__('Inbox', 'wp-job-portal'), 'inbox'),
                    5 => array(__('Shortlisted', 'wp-job-portal'), 'shortlisted'),
                    3 => array(__('Hired', 'wp-job-portal'), 'hired'),
                    4 => array(__('Rejected', 'wp-job-portal'), 'reject'),
                    2 => array(__('Spam', 'wp-job-portal'), 'spam'),
                ); ?>
                <div class="wjportal-ar-tabsrow" id="wjportal-ar-tabs"><?php /* 2.9.4 (owner decision 9 A, 10 Dec 2026): tab links open the page at this row, not at the top */ ?>
                    <nav class="wjportal-ar-tabs" aria-label="<?php echo esc_attr(__('Filter by status', 'wp-job-portal')); ?>">
                        <?php foreach ($wpjobportal_ar_tabs as $wpjobportal_ar_k => $wpjobportal_ar_t) {
                            $wpjobportal_ar_c = $wpjobportal_ar_n($wpjobportal_ar_t[1]);
                            $wpjobportal_ar_cur = ($wpjobportal_ar_ta === $wpjobportal_ar_k);
                            $wpjobportal_ar_lbl = $wpjobportal_ar_elegant ? esc_html($wpjobportal_ar_t[0]) . ' <span>' . esc_html(number_format_i18n($wpjobportal_ar_c)) . '</span>' : esc_html($wpjobportal_ar_t[0] . ' (' . number_format_i18n($wpjobportal_ar_c) . ')');
                            if ($wpjobportal_ar_c === 0 && !$wpjobportal_ar_cur) { ?>
                                <span class="wjportal-ar-tab is-empty" aria-disabled="true"><?php echo wp_kses($wpjobportal_ar_lbl, WPJOBPORTAL_ALLOWED_TAGS); ?></span>
                            <?php } else { ?>
                                <a class="wjportal-ar-tab<?php echo $wpjobportal_ar_cur ? ' is-current' : ''; ?>"<?php echo $wpjobportal_ar_cur ? ' aria-current="page"' : ''; ?> href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'wpjobportallt'=>'jobappliedresume', 'jobid'=>$wpjobportal_ar_counts['jobid'], 'ta'=>$wpjobportal_ar_k, 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid())) . '#wjportal-ar-tabs'); ?>"><?php echo wp_kses($wpjobportal_ar_lbl, WPJOBPORTAL_ALLOWED_TAGS); ?></a>
                            <?php }
                        }
                        if (!$wpjobportal_ar_elegant) { ?>
                            <a href="#" class="wjportal-ar-tab wjportal-ar-search" id="appliedresume_tabnarmalsearch" onclick="tabsearch(<?php echo esc_js($wpjobportal_ar_counts['ta']); ?>, 'search', 'appliedresume_tabnarmalsearch'); return false;"><?php echo esc_html__('Advanced Search', 'wp-job-portal'); ?></a>
                        <?php } ?>
                    </nav>
                    <?php if ($wpjobportal_ar_elegant) { ?>
                        <a href="#" class="wjportal-ar-search" id="appliedresume_tabnarmalsearch" onclick="tabsearch(<?php echo esc_js($wpjobportal_ar_counts['ta']); ?>, 'search', 'appliedresume_tabnarmalsearch'); return false;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.3-4.3"></path></svg><?php echo esc_html__('Advanced Search', 'wp-job-portal'); ?></a>
                    <?php } else {
                        do_action('wpjobportal_addons_resume_top_buttons_actions_export', wpjobportal::$_data['jobid']);
                    } ?>
                </div>
            <?php } elseif (!$wpjobportal_ar_elegant) { ?>
                <div class="wjportal-ar-tabsrow"><?php do_action('wpjobportal_addons_resume_top_buttons_actions_export', wpjobportal::$_data['jobid']); ?></div>
            <?php } ?>
            <?php do_action('wpjobportal_addons_top_btn_action_popup'); ?>
            <div class="wjportal-job-applied-resume-list">
                <?php if (!$wpjobportal_ar_elegant) { ?>
                    <div class="wjportal-section-heading"><?php echo esc_html(__('Applications','wp-job-portal')); // 2.9.3 owner 2 Dec: was "Resume Applied On Job" ?></div>
                <?php } ?>
                <?php
                    if (isset(wpjobportal::$_data[0]['data']) && !empty(wpjobportal::$_data[0]['data'])) {
                        // 2.9.3 (9b): this page's own applicant card; the shared resume card is left to the resume lists.
                        foreach (wpjobportal::$_data[0]['data'] AS $wpjobportal_resume) {
                            WPJOBPORTALincluder::getTemplate('jobapply/views/frontend/applicant',array('wpjobportal_resume' => $wpjobportal_resume));
                        }
                    } elseif ($wpjobportal_ar_applied === 0) {
                        // 2.9.3 (9b): nobody has applied yet - say so, and offer the way back.
                        ?>
                        <div class="wjportal-ar-empty">
                            <span class="wjportal-ar-empty-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" focusable="false"><circle cx="9" cy="8" r="3.5"></circle><path d="M2.5 20a6.5 6.5 0 0 1 13 0"></path><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18.5 20a6.5 6.5 0 0 0-3-5.5"></path></svg></span>
                            <h2 class="wjportal-ar-empty-title"><?php echo esc_html__('No Applicants Yet', 'wp-job-portal'); ?></h2>
                            <p class="wjportal-ar-empty-text"><?php echo esc_html__('When someone applies to this job, they will show here.', 'wp-job-portal'); ?></p>
                            <a class="wjportal-ar-empty-btn" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'myjobs'))); ?>"><?php echo esc_html__('Back To My Jobs', 'wp-job-portal'); ?></a>
                        </div>
                        <?php
                    } else {
                        // 2.9.4 (owner, 9 Dec 2026): an empty status tab says which tab it is and offers the Inbox, not a bare "No Records Found".
                        $wpjobportal_ar_elabel = (isset($wpjobportal_ar_tabs) && isset($wpjobportal_ar_tabs[$wpjobportal_ar_ta])) ? $wpjobportal_ar_tabs[$wpjobportal_ar_ta][0] : '';
                        $wpjobportal_ar_eacts = array();
                        if ($wpjobportal_ar_ta !== 1 && !empty($wpjobportal_ar_counts['jobid'])) {
                            $wpjobportal_ar_eacts[] = array('text' => __('Open Inbox', 'wp-job-portal'), 'link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'wpjobportallt'=>'jobappliedresume', 'jobid'=>$wpjobportal_ar_counts['jobid'], 'ta'=>1, 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid())));
                        }
                        echo wp_kses(WPJOBPORTALlayout::emptyState(array(
                            'title' => __('No Applicants Here', 'wp-job-portal'),
                            /* translators: %s: applicant status tab name, e.g. Shortlisted */
                            'description' => $wpjobportal_ar_elabel !== '' ? sprintf(__('No applicant for this job is under %s right now.', 'wp-job-portal'), $wpjobportal_ar_elabel) : '',
                            'actions' => $wpjobportal_ar_eacts,
                        )), WPJOBPORTAL_ALLOWED_TAGS);
                    }
                ?>
            </div>
        </div>
        <?php
        /*
         * 2.9.3: only the sort fields and the pager sit in this form now. The cards and
         * the Advanced Search panel (a form of its own) used to be inside it, and a form
         * inside another form is dropped by the browser.
         */
        ?>
        <form class="wjportal-form" id="job_form" method="post" action="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply','wpjobportallt'=>'jobappliedresume', 'jobid'=>$wpjobportal_id))); ?>">
            <?php
            if (isset(wpjobportal::$_data[0]['data']) && !empty(wpjobportal::$_data[0]['data'])) {
                if (wpjobportal::$_data[1]) {
                    WPJOBPORTALincluder::getTemplate('templates/pagination',array(
                        'wpjobportal_pagination' => wpjobportal::$_data[1],
                        'wpjobportal_module' => 'jobapply'
                    ));
                }
                echo wp_kses(WPJOBPORTALformfield::hidden('sortby', wpjobportal::$_data['sortby']),WPJOBPORTAL_ALLOWED_TAGS);
                echo wp_kses(WPJOBPORTALformfield::hidden('sorton', wpjobportal::$_data['sorton']),WPJOBPORTAL_ALLOWED_TAGS);
            }
            ?>
        </form>
    </div>

<?php
} else {
    echo wp_kses_post(wpjobportal::$_error_flag_message);
}
?>
</div>
