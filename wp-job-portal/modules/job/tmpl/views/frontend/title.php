<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * @param job      job object - optional
 */
$wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
$wpjobportal_html = '';
switch ($wpjobportal_layout) {
    case 'job':
            if(in_array('multicompany', wpjobportal::$_active_addons)){
                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_job->companyid));
            }else{
                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_job->companyid));
            } ?>
            <div class="wjportal-jobs-middle-wrp">
                <div class="wjportal-jobs-data">
                </div>
                <div class="wjportal-jobs-data">
                    <span class="wjportal-job-title wpjp-job-title-flex">
                        <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'viewjob', 'wpjobportalid'=>$wpjobportal_job->jobaliasid))); ?>">
                            <?php echo esc_html($wpjobportal_job->title); ?>
                        </a>

                        <?php
                        if(in_array('joblistingenhancer',wpjobportal::$_active_addons)){
                            $wpjobportal_new_badge_days = (int) wpjobportal::$_config->getConfigValue('job_new_badge_days');
                            $wpjobportal_is_new_job = false;
                            if(!empty($wpjobportal_new_badge_days)){ // to handle no badge case 'vakue will be zero'
                                if (!empty($wpjobportal_job->created)) {
                                    $wpjobportal_job_created_timestamp = strtotime($wpjobportal_job->created);
                                    $wpjobportal_current_timestamp = current_time('timestamp');
                                    $wpjobportal_days_old = round(($wpjobportal_current_timestamp - $wpjobportal_job_created_timestamp) / (60 * 60 * 24));
                                    if ($wpjobportal_days_old <= $wpjobportal_new_badge_days) {
                                        $wpjobportal_is_new_job = true;
                                    }
                                }


                                if ($wpjobportal_is_new_job){ ?>
                                    <span class="wpjp-badge-new">
                                        <?php echo esc_html__('New', 'wp-job-portal'); ?>
                                    </span>
                                <?php
                                }
                            }
                        }
                             ?>

                        <?php  do_action('wpjobportal_credit_addons_feature_job_popup_for_emp',$wpjobportal_job); ?>
                        <?php if (WPJOBPORTALincluder::getJSModel('job')->isJobClosedForApplications($wpjobportal_job)) { // D-8
                            echo wp_kses(WPJOBPORTALincluder::getJSModel('job')->closedJobLabel(), WPJOBPORTAL_ALLOWED_TAGS);
                        } ?>
                    </span>
                    <?php
                    if(in_array('joblistingenhancer',wpjobportal::$_active_addons)){
                        $wpjobportal_print = WPJOBPORTALincluder::getJSModel('job')->checkLinks('is_urgent');
                        if (isset($wpjobportal_print[0]) && $wpjobportal_print[0] == 1) {
                            $wpjobportal_is_urgent_job = false;
                            if (isset($wpjobportal_job->is_urgent) && $wpjobportal_job->is_urgent == 1) {
                                $wpjobportal_is_urgent_job = true;
                            }
                            if ($wpjobportal_is_urgent_job) { ?>
                            <span class="wpjp-badge-urgent-flag">
                                <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                                <?php echo esc_html__('Urgent', 'wp-job-portal'); ?>
                            </span>
                            <?php
                            }
                        }
                    }
                        $wpjobportal_featuredexpiry = date_i18n('Y-m-d', strtotime((string) $wpjobportal_job->endfeatureddate));
                        $wpjobportal_startdate = date_i18n('Y-m-d',strtotime($wpjobportal_job->startpublishing));
                        $wpjobportal_enddate = date_i18n('Y-m-d',strtotime($wpjobportal_job->stoppublishing));
                        $wpjobportal_curdate = date_i18n('Y-m-d');
                        /*
                         * The status pill carries a white label, so the colour
                         * behind it has to be one white can be read on. These
                         * were picked as signal colours rather than as grounds:
                         * white on #fea702 is 1.9:1 and on #00a859 is 3.1:1,
                         * both below what a 15px label needs. The design
                         * system's own three are chosen for exactly this and
                         * follow whatever palette the site is wearing, so a
                         * theme that changes them changes these too.
                         */
                        if($wpjobportal_startdate > $wpjobportal_curdate){
                            $wpjobportal_publishstatus = esc_html(__('Not Published','wp-job-portal'));
                            $wpjobportal_publishstyle = '--wpjp-status-color:var(--wpjp-ds-color-warning, #a15c00);background:var(--wpjp-status-color);'; // 2.9.3: the colour also as a variable, for the Elegant soft chip
                        }elseif($wpjobportal_startdate <= $wpjobportal_curdate && $wpjobportal_enddate >= $wpjobportal_curdate && WPJOBPORTALincluder::getJSModel('job')->isJobClosedForApplications($wpjobportal_job)){
                            // D-8: the employer closed it to new applicants; green "Publish" said it was live.
                            // Audit 11: the owner chose the status (e.g. On hold); show it rather than always "Closed".
                            $wpjobportal_statustitle = !empty($wpjobportal_job->jobstatustitle) ? $wpjobportal_job->jobstatustitle : '';
                            if ($wpjobportal_statustitle === '' && !empty($wpjobportal_job->jobstatus)) { // My Jobs selects the status id only
                                $wpjobportal_statustitle = (string) wpjobportal::$_db->get_var(wpjobportal::$_db->prepare("SELECT title FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobstatus` WHERE id = %d", (int) $wpjobportal_job->jobstatus));
                            }
                            $wpjobportal_publishstatus = $wpjobportal_statustitle !== '' ? esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_statustitle)) : esc_html(__('Closed','wp-job-portal'));
                            $wpjobportal_publishstyle = '--wpjp-status-color:#475569;background:var(--wpjp-status-color);'; // 2.9.3: the colour also as a variable, for the Elegant soft chip
                        }elseif($wpjobportal_startdate <= $wpjobportal_curdate && $wpjobportal_enddate >= $wpjobportal_curdate){
                            $wpjobportal_publishstatus = esc_html(__('Published','wp-job-portal')); // 2.9.3: a status, not a verb (was "Publish")
                            $wpjobportal_publishstyle = '--wpjp-status-color:var(--wpjp-ds-color-success, #16803c);background:var(--wpjp-status-color);'; // 2.9.3: the colour also as a variable, for the Elegant soft chip
                        }else{
                            $wpjobportal_publishstatus = esc_html(__('Expired','wp-job-portal'));
                            $wpjobportal_publishstyle = '--wpjp-status-color:var(--wpjp-ds-color-danger, #c52a35);background:var(--wpjp-status-color);'; // 2.9.3: the colour also as a variable, for the Elegant soft chip
                        }
                    if($wpjobportal_job->status == 1 && WPJOBPORTALrequest::getVar('wpjobportallt') == "myjobs"){ ?>
                        <span class="wjportal-item-status" style="<?php echo esc_attr($wpjobportal_publishstyle); ?>"><?php echo esc_html($wpjobportal_publishstatus); ?>
                        </span><?php
                    } elseif (in_array((int) $wpjobportal_job->status, array(2, 3), true) && WPJOBPORTALrequest::getVar('wpjobportallt') == "myjobs"
                        && !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
                        // 2.9.3 Standard (owner, 7 Dec 2026): a job waiting for payment showed no status at all; the same words and
                        // colours as My Companies. Waiting For Approval / Rejected already show in the button row.
                        if ((int) $wpjobportal_job->status === 3) {
                            $wpjobportal_paystatus = __('Pending Due To Payment', 'wp-job-portal');
                            $wpjobportal_paystyle = '--wpjp-status-color:#dc3545;background:var(--wpjp-status-color);';
                        } else {
                            $wpjobportal_paystatus = __('Pending For Approval of Payment', 'wp-job-portal');
                            $wpjobportal_paystyle = '--wpjp-status-color:#d97706;background:var(--wpjp-status-color);';
                        } ?>
                        <span class="wjportal-item-status" style="<?php echo esc_attr($wpjobportal_paystyle); ?>"><?php echo esc_html($wpjobportal_paystatus); ?></span><?php
                    }

                    if(empty(wpjobportal::$_data['shortcode_option_hide_company_name'])){ // if this value is set means hide this company name is set in shortcode
                        if (wpjobportal::$_config->getConfigValue('comp_name')) { ?>
                            <a class="wjportal-companyname" href="<?php echo esc_url($wpjobportal_url) ; ?>"><?php echo esc_html($wpjobportal_job->companyname);
                            // "Verified" sits inside the link, so it stays beside the name in every card design (they reorder the row).
                            if (!empty($wpjobportal_job->companyid)) {
                                $wpjobportal_company_model = WPJOBPORTALincluder::getJSModel('company');
                                echo wp_kses($wpjobportal_company_model->getVerifiedBadge($wpjobportal_job->companyid), $wpjobportal_company_model->getVerifiedBadgeTags());
                            } ?></a>
                        <?php
                        }
                    }
                    ?>
                </div>
                <div class="wjportal-jobs-data">
                    <?php  $wpjobportal_print = WPJOBPORTALincluder::getJSModel('job')->checkLinks('jobcategory');
                    if(isset($wpjobportal_print[0]) && $wpjobportal_print[0] == 1){// field publihsed check
                        if(isset($wpjobportal_job) && !empty($wpjobportal_job->cat_title)){ ?>
                            <span class="wjportal-jobs-data-text wjportal-jobs-data-icon-class-category">
                                <?php echo wpjobportal::wpjobportal_categoryNameHtml($wpjobportal_job->cat_title); ?>
                            </span>
                        <?php
                        }
                    } ?>
                    <?php  $wpjobportal_print = WPJOBPORTALincluder::getJSModel('job')->checkLinks('city'); ?>
                    <?php
                    if(isset($wpjobportal_print[0]) && $wpjobportal_print[0] == 1){// field publihsed check
                        if(isset($wpjobportal_job) && !empty($wpjobportal_job->location)){ ?>
                        <span class="wjportal-jobs-data-text wjportal-jobs-data-icon-class-location">
                            <?php echo WPJOBPORTALincluder::getJSModel('city')->getLocationShortHtml($wpjobportal_job->location); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the city model ?>
                        </span>
                    <?php
                        }
                    }
                    ?>
                </div>
            </div>
            <div class="wjportal-jobs-right-wrp">
                <div class="wjportal-jobs-info">
                    <?php
                    // --- WP Job Portal: Workplace Type Badges ---

                        $wpjobportal_print = WPJOBPORTALincluder::getJSModel('job')->checkLinks('workplace_type');
                        if (isset($wpjobportal_print[0]) && $wpjobportal_print[0] == 1) {
                            if (isset($wpjobportal_job->workplace_type) && $wpjobportal_job->workplace_type != 0) {
                                $wpjp_badge_class = '';
                                $wpjp_badge_label = '';
                                $wpjp_badge_icon  = '';

                                switch ($wpjobportal_job->workplace_type) {
                                    case '1': // On-site
                                        $wpjp_badge_class = 'wpjp-badge-onsite';
                                        $wpjp_badge_label = __('On-site', 'wp-job-portal');
                                        $wpjp_badge_icon  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="wpjp-badge-icon"><rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect><line x1="9" y1="22" x2="9" y2="22"></line><line x1="15" y1="22" x2="15" y2="22"></line><line x1="12" y1="18" x2="12" y2="18"></line><line x1="12" y1="14" x2="12" y2="14"></line><line x1="12" y1="10" x2="12" y2="10"></line><line x1="8" y1="18" x2="8" y2="18"></line><line x1="8" y1="14" x2="8" y2="14"></line><line x1="8" y1="10" x2="8" y2="10"></line><line x1="16" y1="18" x2="16" y2="18"></line><line x1="16" y1="14" x2="16" y2="14"></line><line x1="16" y1="10" x2="16" y2="10"></line></svg>';
                                        break;
                                    case '2': // Hybrid
                                        $wpjp_badge_class = 'wpjp-badge-hybrid';
                                        $wpjp_badge_label = __('Hybrid', 'wp-job-portal');
                                        $wpjp_badge_icon  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="wpjp-badge-icon"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>';
                                        break;
                                    case '3': // Remote
                                        $wpjp_badge_class = 'wpjp-badge-remote';
                                        $wpjp_badge_label = __('Remote', 'wp-job-portal');
                                        $wpjp_badge_icon  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="wpjp-badge-icon"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>';
                                        break;
                                }

                                if (!empty($wpjp_badge_class)) {
                                    echo '<div class="wpjp-badge-mode ' . esc_attr($wpjp_badge_class) . '">';
                                    echo wp_kses($wpjp_badge_icon, wpjobportal_svg_allowed_tags());
                                    echo '<span>' . esc_html($wpjp_badge_label) . '</span>';
                                    echo '</div>';
                                }
                            }
                        }

                    ?>
                    <?php $wpjobportal_print = WPJOBPORTALincluder::getJSModel('job')->checkLinks('jobtype'); ?>
                    <?php if (isset($wpjobportal_print[0]) && $wpjobportal_print[0] == 1) { ?>
                        <span class="wjportal-job-type" style="--wpjp-jobtype-color:<?php echo esc_attr(WPJOBPORTAL_Color::on_white($wpjobportal_job->jobtypecolor)); ?>">
                            <?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->jobtypetitle)); ?>
                        </span>
                    <?php } ?>

                </div>

                <?php

                        $wpjobportal_print = WPJOBPORTALincluder::getJSModel('job')->checkLinks('jobsalaryrange');

                        // A job posted without a salary has nothing to say here,
                        // and the rate suffix - "/ Per Month" - says nothing on
                        // its own. Both wait on there being a figure.
                        $wpjobportal_salaryview = (string) wpjobportal::$_common->getSalaryRangeView($wpjobportal_job->salarytype, $wpjobportal_job->salarymin, $wpjobportal_job->salarymax, $wpjobportal_job->currency);
                        if (isset($wpjobportal_print[0]) && $wpjobportal_print[0] == 1 && $wpjobportal_salaryview !== '') {  ?>
                            <div class="wjportal-jobs-info">
                                <div class="wjportal-jobs-salary">
                                    <?php echo esc_html($wpjobportal_salaryview); ?>
                                    <?php if($wpjobportal_job->salarytype==3 || $wpjobportal_job->salarytype==2) { ?>
                                        <span class="wjportal-salary-type"> <?php echo ' / ' .esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->srangetypetitle)) ?></span>
                                    <?php }?>
                                </div>
                            </div>
                        <?php
                        } elseif (isset($wpjobportal_print[0]) && $wpjobportal_print[0] == 1) {
                            /*
                             * 2.9.6: no salary on the job. A theme may say so in plain words
                             * ("Pay not listed"), so every card reads the same way; by default
                             * nothing is printed, as before.
                             */
                            $wpjobportal_nopay = (string) apply_filters('wpjobportal_job_card_no_salary_text', '', $wpjobportal_job);
                            if ($wpjobportal_nopay !== '') { ?>
                                <div class="wjportal-jobs-info">
                                    <div class="wjportal-jobs-salary is-empty"><?php echo esc_html($wpjobportal_nopay); ?></div>
                                </div>
                            <?php
                            }
                        }
                        ?>
                        <div class="wjportal-jobs-info wjportal-jobs-posted">
                            <?php
                            if($wpjobportal_control != 'newestjobs' || !empty(wpjobportal::$_data['wpjp_std_joblist'])){ // 2.9.3: the Standard Job List shows it here (board 1)
                                $wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
                                echo esc_html(sprintf(/* translators: %s: how long ago, e.g. 3 days */ __('%s ago', 'wp-job-portal'), human_time_diff(strtotime($wpjobportal_job->created),strtotime(date_i18n("Y-m-d H:i:s")))));
                            }
                            ?>
                        </div>
                        <?php
                        /*
                         * A job card used to show its own status here. The line that
                         * printed it was commented out, and what was left behind was a
                         * wrapper around an empty span - nothing to read, but something
                         * for a stylesheet to find and draw a small empty badge on.
                         *
                         * The card does not show status, so it no longer says it does.
                         * Approved, waiting and rejected are still what My Jobs shows,
                         * from its own status column.
                         */
                        ?>
                    <?php
                    // --- WP Job Portal: AI Match Score Badge ---
                    // TODO: Replace 'rand(40, 99)' with your actual backend AI score variable (e.g., $wpjobportal_job->ai_match_score)
                    //$wpjobportal_ai_match_score = rand(40, 99);

                    if(in_array('smartmatching', wpjobportal::$_active_addons)){
                        $wpjobportal_show_match_score_job_list  = wpjobportal::$_config->getConfigurationByConfigName('show_match_score_job_list');
                        if (! empty($wpjobportal_show_match_score_job_list) && !empty($wpjobportal_job->match_score)) {
                            $wpjobportal_ai_match_score = (int) $wpjobportal_job->match_score;
                            do_action('wpjobportal_addon_joblisting_match_score',$wpjobportal_ai_match_score, isset($wpjobportal_job->match_reasons) ? $wpjobportal_job->match_reasons : array());
                        }
                    }
                    // -------------------------------------------
                    ?>
            </div>

            <div class="wjportal-jobs-bottom-full-wrp">
                <div class="wjportal-jobs-data">
                    <?php
                    $wpjobportal_print = WPJOBPORTALincluder::getJSModel('job')->checkLinks('description');
                    if (isset($wpjobportal_print[0]) && $wpjobportal_print[0] == 1) { ?>
                        <div class="wjportal-job-listing-description-wrap">
                            <span class="wjportal-job-listing-description-val">
                                <?php
                                if(!empty($wpjobportal_job->description)){
                                    echo esc_html( wp_trim_words( $wpjobportal_job->description, 30, '...' ) );
                                }
                                 ?>
                            </span>
                        </div><?php
                    } ?>
                    <!-- custom fields -->
                    <div class="wjportal-custom-field-wrp">
                        <?php
                            // custom fiedls
                                $wpjobportal_customfields = wpjobportal::$_wpjpcustomfield->userFieldsData(2,1);
                                foreach ($wpjobportal_customfields as $wpjobportal_field) {
                                   $wpjobportal_showCustom = wpjobportal::$_wpjpcustomfield->showCustomFields($wpjobportal_field,7,$wpjobportal_job->params);
                                   echo wp_kses($wpjobportal_showCustom, WPJOBPORTAL_ALLOWED_TAGS);
                                }
                          /*  }*/
                        ?>
                    </div>
                    <?php
                        if(isset($wpjobportal_control) && $wpjobportal_control == "shortlistjob"){
                            do_action('wpjobportal_addons_shortlist_comments',$wpjobportal_job);
                        }
                    ?>
                </div>
            </div>

            <?php
        break;
        case 'detailbody':
            // 2.9.4 §12.159 (owner, 8 Dec 2026): Standard headings say "Information" in full, like View Company's "Company Information".
            echo' <div class="wjportal-job-sec-title">'.  esc_html((!WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1) ? __('Job Information','wp-job-portal') : __("Job Info",'wp-job-portal')) .'</div>';
                $wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
                $wpjobportal_description_field_label = '';
                $wpjobportal_extra_text_sections = array(); // 2.9.3: qualifications / prefferdskills titles
                $wpjobportal_map_field_enalbed = 0;
                $wpjobportal_tags_field_enalbed = 0;
                wpjobportal::$wpjobportal_data['fields_titles_array'] = array();// to print correct field titles from field ordering for hook/filter fields
                $wpjobportal_html ='<div class="wpjp-jobtype-info">';
                            foreach ($wpjobportal_jobfields AS $wpjobportal_key => $wpjobportal_fields) {
                                switch ($wpjobportal_fields->field) {
                                    case 'department':
                                        if(in_array('departments', wpjobportal::$_active_addons)){
                                            echo wp_kses(wpjobportal_getDataRow(wpjobportal::wpjobportal_getVariableValue($wpjobportal_fields->fieldtitle), esc_html($wpjobportal_job->departmentname)), WPJOBPORTAL_ALLOWED_TAGS);
                                        }
                                    break;
                                    case 'jobstatus':
                                        // Visitors read "Interviewing" as too late to apply: they see only
                                        // whether the job takes applications (the rule the apply handler
                                        // uses). The job's owner and admins keep the hiring status.
                                        $wpjobportal_viewer = WPJOBPORTALincluder::getObjectClass('user')->uid();
                                        if (current_user_can('manage_options') || ($wpjobportal_viewer && (int) $wpjobportal_viewer === (int) $wpjobportal_job->uid)) {
                                            $wpjobportal_statuslabel = wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->jobstatustitle);
                                        } else {
                                            $wpjobportal_isclosed = WPJOBPORTALincluder::getJSModel('job')->isJobClosedForApplications($wpjobportal_job);
                                            $wpjobportal_statuslabel = $wpjobportal_isclosed ? __('Closed', 'wp-job-portal') : __('Accepting applications', 'wp-job-portal');
                                        }
                                        // 2.9.3 Elegant (board 2): the hiring status in green when the job takes applications.
                                        if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
                                            $wpjobportal_isclosed_cls = WPJOBPORTALincluder::getJSModel('job')->isJobClosedForApplications($wpjobportal_job) ? 'wjportal-job-status-closed' : 'wjportal-job-status-open';
                                            $wpjobportal_statuslabel = '<span class="' . $wpjobportal_isclosed_cls . '">' . esc_html($wpjobportal_statuslabel) . '</span>';
                                        }
                                        echo wp_kses(wpjobportal_getDataRow(wpjobportal::wpjobportal_getVariableValue($wpjobportal_fields->fieldtitle), $wpjobportal_statuslabel), WPJOBPORTAL_ALLOWED_TAGS);
                                    break;
                                    case 'noofjobs':
                                        // Left blank, this column stores a zero, and
                                        // "Number of Jobs: 0" reads as a job that is
                                        // not hiring anyone.
                                        $wpjobportal_noofjobs = (int) $wpjobportal_job->noofjobs > 0 ? (int) $wpjobportal_job->noofjobs : '';
                                        echo wp_kses(wpjobportal_getDataRow(wpjobportal::wpjobportal_getVariableValue($wpjobportal_fields->fieldtitle), $wpjobportal_noofjobs), WPJOBPORTAL_ALLOWED_TAGS);
                                    break;
                                    case 'duration':
                                        echo wp_kses(wpjobportal_getDataRow(wpjobportal::wpjobportal_getVariableValue($wpjobportal_fields->fieldtitle), esc_html($wpjobportal_job->duration)), WPJOBPORTAL_ALLOWED_TAGS);
                                    break;
                                    case 'careerlevel':
                                        echo wp_kses(wpjobportal_getDataRow(wpjobportal::wpjobportal_getVariableValue($wpjobportal_fields->fieldtitle), wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->careerleveltitle)), WPJOBPORTAL_ALLOWED_TAGS);
                                    break;
                                    case 'experience':
                                        $wpjobportal_experience = !empty($wpjobportal_job->experience) ? $wpjobportal_job->experience.' '.esc_html(__("Years",'wp-job-portal')) : '';
                                        echo wp_kses(wpjobportal_getDataRow(wpjobportal::wpjobportal_getVariableValue($wpjobportal_fields->fieldtitle), $wpjobportal_experience), WPJOBPORTAL_ALLOWED_TAGS);
                                    break;
                                    case 'heighesteducation':
                                        echo wp_kses(wpjobportal_getDataRow(wpjobportal::wpjobportal_getVariableValue($wpjobportal_fields->fieldtitle), $wpjobportal_job->educationtitle), WPJOBPORTAL_ALLOWED_TAGS);
                                        echo wp_kses(wpjobportal_getDataRow(esc_html(__('Degree Title', 'wp-job-portal')), esc_html($wpjobportal_job->degreetitle)), WPJOBPORTAL_ALLOWED_TAGS);
                                    break;
                                    case 'startpublishing':
                                        // 2.9.4 §12.158 (owner, 8 Dec 2026): Standard shows Posted / Closes once, in Basic Info (right card).
                                        if (!WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1) { break; }
                                        echo wp_kses(wpjobportal_getDataRow(esc_html(__('Posted', 'wp-job-portal')), date_i18n($wpjobportal_dateformat, strtotime($wpjobportal_job->startpublishing))), WPJOBPORTAL_ALLOWED_TAGS);
                                    break;
                                    case 'stoppublishing':
                                        if (!WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1) { break; } // §12.158: = Basic Info "Closes"
                                        echo wp_kses(wpjobportal_getDataRow(esc_html(__('Apply Before', 'wp-job-portal')), date_i18n($wpjobportal_dateformat, strtotime($wpjobportal_job->stoppublishing))), WPJOBPORTAL_ALLOWED_TAGS);

                                    break;
                                    default:
                                        wpjobportal::$wpjobportal_data['fields_titles_array'][$wpjobportal_fields->field] = $wpjobportal_fields->fieldtitle;
                                        if($wpjobportal_fields->field == 'description'){
                                            $wpjobportal_description_field_label =$wpjobportal_fields->fieldtitle;
                                        }
                                        // 2.9.3: Qualifications and Preferred Skills print after the description, under their Field Ordering titles.
                                        if($wpjobportal_fields->field == 'qualifications' || $wpjobportal_fields->field == 'prefferdskills'){
                                            $wpjobportal_extra_text_sections[$wpjobportal_fields->field] = $wpjobportal_fields->fieldtitle;
                                        }
                                        if($wpjobportal_fields->field == 'map'){
                                            wpjobportal::$wpjobportal_data['layout_values']['map_field_enalbed'] = 1;

                                        }
                                        if($wpjobportal_fields->field == 'tags'){
                                            wpjobportal::$wpjobportal_data['layout_values']['tags_field_enalbed'] = 1;
                                        }
                                        if($wpjobportal_fields->isuserfield == 1){
                                            // if(!in_array('customfield', wpjobportal::$_active_addons)){
                                            //     if($wpjobportal_fields->userfieldtype == 'text' || $wpjobportal_fields->userfieldtype == 'email'){
                                                    // 2.9.3 (owner, 2 Dec): a custom value is a Job Info row like the built-in ones (same
                                                    // wpjobportal_getDataRow markup, both designs); it was the My Jobs card output (type 7).
                                                    $wpjobportal_cf_row = wpjobportal::$_wpjpcustomfield->showCustomFields($wpjobportal_fields->field, 11, $wpjobportal_job->params, 'job', $wpjobportal_job->id);
                                                    if (is_array($wpjobportal_cf_row)) {
                                                        echo wp_kses(wpjobportal_getDataRow(esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_cf_row['title'])), wp_kses((string) $wpjobportal_cf_row['value'], WPJOBPORTAL_ALLOWED_TAGS)), WPJOBPORTAL_ALLOWED_TAGS);
                                                    }
                                            //     }
                                            // }else{
                                            //     $wpjobportal_showCustom = wpjobportal::$_wpjpcustomfield->showCustomFields($wpjobportal_fields,7,$wpjobportal_job->params);
                                            //     echo wp_kses($wpjobportal_showCustom, WPJOBPORTAL_ALLOWED_TAGS);
                                            // }
                                        }
                                    break;
                                    }
                                }
                            if($wpjobportal_description_field_label != '' && $wpjobportal_job->description != ''){// to handle min fields
                            echo '</div>
                                <div class="wjportal-job-data-wrp"> ';
                                echo '
                                    <div class="wjportal-job-desc">
                                        <div class="wjportal-job-sec-title">'. esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_description_field_label)) .'</div>
                                        '. wp_kses($wpjobportal_job->description, WPJOBPORTAL_SAFE_EDITOR_TAGS) .'
                                    </div>';
                            }
                            // 2.9.3: Qualifications / Preferred Skills, each only when it has text (same look as Description).
                            if (!empty($wpjobportal_extra_text_sections)) {
                                foreach ($wpjobportal_extra_text_sections as $wpjobportal_extra_key => $wpjobportal_extra_title) {
                                    if (empty($wpjobportal_job->{$wpjobportal_extra_key}) || trim(wp_strip_all_tags($wpjobportal_job->{$wpjobportal_extra_key})) === '') {
                                        continue;
                                    }
                                    echo '
                                    <div class="wjportal-job-desc wjportal-job-desc-' . esc_attr($wpjobportal_extra_key) . '">
                                        <div class="wjportal-job-sec-title">' . esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_extra_title)) . '</div>
                                        ' . wp_kses($wpjobportal_job->{$wpjobportal_extra_key}, WPJOBPORTAL_SAFE_EDITOR_TAGS) . '
                                    </div>';
                                }
                            }


        break;
        case 'job_seeker':
            echo ' <div class="wjportal-jobinfo-wrp">'; ?>
                        <div class="wjportal-job-detail-about-job-title" >
                            <?php
                                echo esc_html((!WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1) ? __('Basic Information','wp-job-portal') : __('Basic Info','wp-job-portal')); // §12.159
                            ?>
                        </div>
                    <?php
                    if(isset(wpjobportal::$wpjobportal_data['published_fields']['jobtype'])){
                        if(isset($wpjobportal_job) && !empty($wpjobportal_job->jobtypetitle)){
                            echo'<div class="wjportal-jobinfo wjportal-jobinfo-right-data-jobtype">
                                   <span class="wjportal-jobtype" style="--wpjp-jobtype-color:'.esc_attr(WPJOBPORTAL_Color::on_white($wpjobportal_job->jobtypecolor)).'">'.esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->jobtypetitle)).'</span>
                                </div>';
                        }
                    }

                    if(isset(wpjobportal::$wpjobportal_data['published_fields']['jobsalaryrange'])){
                        $wpjobportal_salaryview = isset($wpjobportal_job) ? (string) wpjobportal::$_common->getSalaryRangeView($wpjobportal_job->salarytype, $wpjobportal_job->salarymin, $wpjobportal_job->salarymax, $wpjobportal_job->currency) : '';
                        if($wpjobportal_salaryview !== ''){
                         $wpjobportal_side_eleg = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
                         echo '<div class="wjportal-jobinfo  wjportal-jobinfo-right-data-salary">'
                                . ($wpjobportal_side_eleg ? '<span class="wjportal-jobinfo-lbl">' . esc_html(__('Salary', 'wp-job-portal')) . '</span>' : '') /* 2.9.3 Elegant (board 2) */ . '
                                <span class="wjportal-jobinfo-data">
                                    <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/salary.png" alt="'.esc_attr(__("salary",'wp-job-portal')).'" title="'.esc_attr(__("salary",'wp-job-portal')).'" />
                                    '.wp_kses($wpjobportal_salaryview, WPJOBPORTAL_ALLOWED_TAGS).'
                                 </span>';if($wpjobportal_job->salarytype==3 || $wpjobportal_job->salarytype==2) { ?>
                                    <span class="wjportal-salary-type"> <?php  echo ($wpjobportal_side_eleg ? '' : ' / ') .esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->srangetypetitle)); ?></span>
                                <?php }
                         echo '</div>';
                        }
                    }
                    if(isset(wpjobportal::$wpjobportal_data['published_fields']['jobcategory'])){
                        if(isset($wpjobportal_job) && !empty($wpjobportal_job->cat_title)){
                            echo '<div class="wjportal-jobinfo  wjportal-jobinfo-right-data-category">
                                    <span class="wjportal-jobinfo-data">
                                        <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/category.png" alt="'.esc_attr(__("category",'wp-job-portal')).'" title="'.esc_attr(__("category",'wp-job-portal')).'" />
                                        '. wpjobportal::wpjobportal_categoryNameHtml($wpjobportal_job->cat_title) .'
                                     </span>
                                    </div>';
                        }
                    }

                    if(isset($wpjobportal_job) && $wpjobportal_job->created){
                        echo ' <div class="wjportal-jobinfo  wjportal-jobinfo-right-data-created">
                                    <span class="wjportal-jobinfo-data">
                                        <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/calander.png" alt="'.esc_attr(__("created",'wp-job-portal')).'" title="'.esc_attr(__("created",'wp-job-portal')).'" />
                                        '.(WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() ? '' : esc_html(__('Posted','wp-job-portal')).': ' /* 2.9.3 Standard (board 2): "Posted: date" */).esc_html(date_i18n(wpjobportal::$_configuration['date_format'],strtotime($wpjobportal_job->created))).'
                                     </span>
                                </div>';
                    }
                    if(isset(wpjobportal::$wpjobportal_data['published_fields']['stoppublishing'])){
                       if(isset($wpjobportal_job) && $wpjobportal_job->stoppublishing){
                            if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
                                // 2.9.3 Elegant (board 2): label left, date right.
                                echo '<div class="wjportal-jobinfo-highlight  wjportal-jobinfo-right-data-close-date"><span class="wjportal-jobinfo-lbl">' . esc_html(__('Closes','wp-job-portal')) . '</span><span class="wjportal-jobinfo-val">' . esc_html(date_i18n(wpjobportal::$_configuration['date_format'],strtotime($wpjobportal_job->stoppublishing))) . '</span></div>';
                            } else {
                            // 2.9.4 (audit V8): the red box only in the last 3 days (or once closed); a normal row before.
                            $wpjobportal_close_days = (int) round((strtotime(date('Y-m-d', strtotime($wpjobportal_job->stoppublishing))) - strtotime(current_time('Y-m-d'))) / DAY_IN_SECONDS);
                            echo '<div class="' . ($wpjobportal_close_days <= 3 ? 'wjportal-jobinfo-highlight' : 'wjportal-jobinfo') . '  wjportal-jobinfo-right-data-close-date">
                                        <span class="wjportal-jobinfo-data ">
                                            <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/end-date.png" alt="'.esc_attr(__("End date",'wp-job-portal')).'" title="'.esc_attr(__("End date",'wp-job-portal')).'" />'.esc_html(__('Closes','wp-job-portal')).':
                                            '.esc_html(date_i18n(wpjobportal::$_configuration['date_format'],strtotime($wpjobportal_job->stoppublishing))) .'
                                         </span>
                                    </div>';
                            }
                            // 2.9.3: Elegant "Time Left" under Closes (mockup board 2); not shown once the job has closed.
                            if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
                                $wpjobportal_days_left = (int) round((strtotime(date('Y-m-d', strtotime($wpjobportal_job->stoppublishing))) - strtotime(current_time('Y-m-d'))) / DAY_IN_SECONDS); // calendar days
                                if ($wpjobportal_days_left > 0) {
                                    echo '<div class="wjportal-jobinfo wjportal-jobinfo-right-data-time-left">
                                            <span class="wjportal-jobinfo-lbl">' . esc_html(__('Time Left', 'wp-job-portal')) . '</span><span class="wjportal-jobinfo-val">' . esc_html(sprintf(_n('%d day', '%d days', $wpjobportal_days_left, 'wp-job-portal'), $wpjobportal_days_left)) . '</span>
                                        </div>';
                                }
                            }
                        }
                    }
                    if(isset(wpjobportal::$wpjobportal_data['published_fields']['city'])){
                       if(isset($wpjobportal_job) && !empty($wpjobportal_job->multicity)){
                            echo '<div class="wjportal-jobinfo  wjportal-jobinfo-right-data-location">
                                    <span class="wjportal-jobinfo-data">
                                        <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/locationn.png" alt="'.esc_attr(__("Location",'wp-job-portal')).'" title="'.esc_attr(__("Location",'wp-job-portal')).'"/>
                                        '. WPJOBPORTALincluder::getJSModel('city')->getLocationListHtml($wpjobportal_job->multicity) .'
                                     </span>
                                    </div>';
                        }
                    }
                    if(isset($wpjobportal_job) && !empty($wpjobportal_job->hits)){
if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
                            // 2.9.3 Elegant (board 2): label left, number right.
                            echo '<div class="wjportal-jobinfo  wjportal-jobinfo-right-data-views"><span class="wjportal-jobinfo-lbl">' . esc_html(__('Views','wp-job-portal')) . '</span><span class="wjportal-jobinfo-val">' . esc_html($wpjobportal_job->hits) . '</span></div>';
                        } else {
                                                echo '<div class="wjportal-jobinfo  wjportal-jobinfo-right-data-views">
                                    <span class="wjportal-jobinfo-data-view">
                                        <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/job-views.png" alt="'.esc_attr(__("Views",'wp-job-portal')).'" title="'.esc_attr(__("Views",'wp-job-portal')).'"/>
                                        '.esc_html(__('Views','wp-job-portal')).':&nbsp;'. esc_html($wpjobportal_job->hits) .'
                                    </span>
                                </div>';
                        }
                    }
                    // --- WP Job Portal: Workplace Type Badges ---

                    if(isset(wpjobportal::$wpjobportal_data['published_fields']['workplace_type'])){
                        if (isset($wpjobportal_job->workplace_type) && $wpjobportal_job->workplace_type != 0) {
                            $wpjp_badge_label = '';
                            switch ($wpjobportal_job->workplace_type) {
                                case '1': // On-site
                                    $wpjp_badge_class = 'wpjp-badge-onsite';
                                    $wpjp_badge_label = __('On-site', 'wp-job-portal');
                                    break;
                                case '2': // Hybrid
                                    $wpjp_badge_class = 'wpjp-badge-hybrid';
                                    $wpjp_badge_label = __('Hybrid', 'wp-job-portal');
                                    break;
                                case '3': // Remote
                                    $wpjp_badge_class = 'wpjp-badge-remote';
                                    $wpjp_badge_label = __('Remote', 'wp-job-portal');
                                    break;
                            }

                            if(!empty($wpjp_badge_label) && WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()){
                                // 2.9.4 (owner, 10 Dec 2026): Elegant - a label-left, value-right row like Closes and Views above it.
                                echo '<div class="wjportal-jobinfo  wjportal-jobinfo-right-data-workplace-type"><span class="wjportal-jobinfo-lbl">' . esc_html(__('Workplace Type','wp-job-portal')) . '</span><span class="wjportal-jobinfo-val">' . esc_html($wpjp_badge_label) . '</span></div>';
                            } elseif(!empty($wpjp_badge_label)){
                                echo '<div class="wjportal-jobinfo  wjportal-jobinfo-right-data-workplace-type">
                                        <span class="wjportal-jobinfo-data '. esc_attr($wpjp_badge_class).'" >
                                            <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/category.png" alt="'.esc_attr(__("Workplace Type",'wp-job-portal')).'" title="'.esc_attr(__("Workplace Type",'wp-job-portal')).'"/>
                                            '.esc_html($wpjp_badge_label) .'
                                        </span>
                                    </div>';
                            }

                        }
                    }

            echo '</div>';                
        break;
    case 'apply1':
        $wpjobportal_html = '';
        /*
        $wpjobportal_show_apply_form  = wpjobportal::$_config->getConfigurationByConfigName('quick_apply_for_user');
        if (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
            $wpjobportal_show_apply_form  = wpjobportal::$_config->getConfigurationByConfigName('quick_apply_for_visitor');
        }

        if($wpjobportal_show_apply_form == 0){ // show apply button if not showing form
            if(!WPJOBPORTALincluder::getObjectClass('user')->isguest()){
                $wpjobportal_applied = WPJOBPORTALincluder::getJSModel('job')->checkAlreadyAppliedJob($wpjobportal_job->id,$wpjobportal_uid);
                $wpjobportal_applied_note = WPJOBPORTAL_Seeker_Start::applied_notice($wpjobportal_job->id, $wpjobportal_uid); // W-4
                if($wpjobportal_applied_note !== ''){
                    echo wp_kses($wpjobportal_applied_note, WPJOBPORTAL_ALLOWED_TAGS);
                }elseif(wpjobportal::$_config->getConfigValue('showapplybutton') == 1){
                    if($wpjobportal_job->jobapplylink == 1 && !empty($wpjobportal_job->joblink)){
                        echo '<a class="wjportal-job-company-btn" href="'.esc_url($wpjobportal_job->joblink).'"  target="_blank">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                    }elseif(in_array('credits', wpjobportal::$_active_addons)){
                        $wpjobportal_submission_Type = wpjobportal::$_data['submission_type'];
                        do_action('wpjobportal_addons_addressdata_job_apply_btn',$wpjobportal_submission_Type,$wpjobportal_applied,$wpjobportal_job);
                    }else{
                        if(isset($wpjobportal_applied) && !empty($wpjobportal_applied)){
                            if($wpjobportal_applied->no == 1){
                                echo'<span class="wjportal-job-company-apply-status" >'. esc_html(__("You have already applied for this job",'wp-job-portal')) .' </span>';
                            }elseif ($wpjobportal_applied->no == 0) {
                                echo '<a class="wjportal-job-company-btn" href="#" role="button" onclick="getApplyNowByJobid('.esc_js($wpjobportal_job->id).','.esc_js(wpjobportal::wpjobportal_getPageid()).'); return false;">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                            }
                        }else{
                            echo '<a class="wjportal-job-company-btn" href="#" role="button" onclick="getApplyNowByJobid('.esc_js($wpjobportal_job->id).','.esc_js(wpjobportal::wpjobportal_getPageid()).'); return false;">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                        }
                    }
                }
            }else{
                if(wpjobportal::$_config->getConfigValue('showapplybutton') == 1){
                    $wpjobportal_visitorcanapply = wpjobportal::$_config->getConfigurationByConfigName('visitor_can_apply_to_job');
					if($wpjobportal_job->jobapplylink == 1 && !empty($wpjobportal_job->joblink)){
						echo '<a class="wjportal-job-act-btn" href="'.esc_url($wpjobportal_job->joblink).'"  target="_blank" >' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                    }elseif(in_array('credits', wpjobportal::$_active_addons) && $wpjobportal_visitorcanapply != 1){
                        $wpjobportal_finalurl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'wpjobportal', 'wpjobportallt'=>'login'));
                        echo '<a href="'.esc_url($wpjobportal_finalurl).'" class="wjportal-job-company-btn" title="' . esc_attr(__('Log In to Apply on This Job', 'wp-job-portal')) . '">' . esc_html(__('Log In to Apply on This Job', 'wp-job-portal')) . '</a>';
                    } else {
                        $wpjobportal_visitor_show_login_message = wpjobportal::$_config->getConfigurationByConfigName('visitor_show_login_message');
                        if ($wpjobportal_visitor_show_login_message == 1) {
                            echo '<a class="wjportal-job-company-btn" href="#" role="button" onclick="getApplyNowByJobid('.esc_js($wpjobportal_job->id).','.esc_js(wpjobportal::wpjobportal_getPageid()).'); return false;">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                        } else {
                            echo '<a class="wjportal-job-company-btn" href="' . esc_url(wp_nonce_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'action'=>'wpjobportaltask', 'task'=>'jobapplyasvisitor', 'wpjobportalid-jobid'=>esc_attr($wpjobportal_job->id), 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid())),'wpjobportal_job_apply_nonce')) . '">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                        }
                    }
                }
            }
        }
        */

        // D-8: a closed job shows the label instead of any way to apply.
        $wpjobportal_job_closed = WPJOBPORTALincluder::getJSModel('job')->isJobClosedForApplications($wpjobportal_job);
        if ($wpjobportal_job_closed) {
            echo wp_kses(WPJOBPORTALincluder::getJSModel('job')->closedJobLabel(), WPJOBPORTAL_ALLOWED_TAGS);
        } else {
        $wpjobportal_package = '';
        if(!WPJOBPORTALincluder::getObjectClass('user')->isguest()){
            $wpjobportal_applied = WPJOBPORTALincluder::getJSModel('job')->checkAlreadyAppliedJob($wpjobportal_job->id,$wpjobportal_uid);
            $wpjobportal_applied_note = WPJOBPORTAL_Seeker_Start::applied_notice($wpjobportal_job->id, $wpjobportal_uid); // W-4
            if($wpjobportal_applied_note !== ''){
                echo wp_kses($wpjobportal_applied_note, WPJOBPORTAL_ALLOWED_TAGS);
            }elseif(WPJOBPORTALincluder::getObjectClass('user')->isemployer()){
                // 2.9.3: an employer cannot apply - no Apply button (the apply section says why).
            }elseif($wpjobportal_job->jobapplylink == 1 && !empty($wpjobportal_job->joblink)){
                echo '<a class="wjportal-job-act-btn" href="'.esc_url($wpjobportal_job->joblink).'"  target="_blank" >' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
            }elseif(in_array('credits', wpjobportal::$_active_addons)){
                //do_action('wpjobportal_addons_job_apply_jobseeker',$wpjobportal_job,$wpjobportal_package,$wpjobportal_applied);
                echo '<a class="wjportal-job-act-btn" href="#wjportal-view-job-page-job-apply-form-bottom-wraper">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
            }else{
                if(wpjobportal::$_config->getConfigValue('showapplybutton') == 1){
                    if(isset($wpjobportal_applied) && !empty($wpjobportal_applied)){
                        if($wpjobportal_applied->no != 1){
                            echo '<a class="wjportal-job-act-btn" href="#wjportal-view-job-page-job-apply-form-bottom-wraper">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                        }
                    }
                }
            }
        }else{
            if(wpjobportal::$_config->getConfigValue('showapplybutton') == 1){
                $wpjobportal_visitorcanapply = wpjobportal::$_config->getConfigurationByConfigName('visitor_can_apply_to_job');
                if($wpjobportal_job->jobapplylink == 1 && !empty($wpjobportal_job->joblink)){
                    echo '<a class="wjportal-job-act-btn" href="'.esc_url($wpjobportal_job->joblink).'"  target="_blank" >' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                }elseif(in_array('credits', wpjobportal::$_active_addons) && $wpjobportal_visitorcanapply != 1){
                    $wpjobportal_finalurl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'wpjobportal', 'wpjobportallt'=>'login'));
                    echo '<a href="'.esc_url($wpjobportal_finalurl).'" class="wjportal-job-act-btn" title="' . esc_attr(__('Log In to Apply on This Job', 'wp-job-portal')) . '">' . esc_html(__('Log In to Apply on This Job', 'wp-job-portal')) . '</a>';
                } else {
                    $wpjobportal_visitor_show_login_message = wpjobportal::$_config->getConfigurationByConfigName('visitor_show_login_message');
                    if ($wpjobportal_visitor_show_login_message == 1) {
                        echo '<a class="wjportal-job-act-btn" href="#wjportal-view-job-page-job-apply-form-bottom-wraper">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                    } else {
                        echo '<a class="wjportal-job-act-btn" href="' . esc_url(wp_nonce_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'action'=>'wpjobportaltask', 'task'=>'jobapplyasvisitor', 'wpjobportalid-jobid'=>esc_attr($wpjobportal_job->id), 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid())),'wpjobportal_job_apply_nonce')) . '">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                    }
                }
            }
        }
        }

        $wpjobportal_allow_tellafriend  = wpjobportal::$_config->getConfigurationByConfigName('allow_tellafriend');
        if($wpjobportal_allow_tellafriend == 1 ){
            # Apply shortlist,Alertjob..
            do_action('wpjobportal_addons_newestjob_btm_btn_for_tellfriend',$wpjobportal_job);
        }
        $wpjobportal_allow_jobshortlist  = wpjobportal::$_config->getConfigurationByConfigName('allow_jobshortlist');
        if($wpjobportal_allow_jobshortlist == 1 AND (! WPJOBPORTALincluder::getObjectClass('user')->isemployer())){
            if(!WPJOBPORTALincluder::getObjectClass('user')->isguest()){
                do_action('wpjobportal_addons_newestjob_btm_btn_for_shortlist',$wpjobportal_job);
            }
        }

        # Social Share
        do_action('wpjobportal_credit_addons_social_share_links_job',$wpjobportal_job);
        # Social Comment's
        do_action('wpjobportal_credit_social_comments_for_jobs');
        break;

    case 'apply':
        // D-8: a closed job shows the label instead of any way to apply.
        if (WPJOBPORTALincluder::getJSModel('job')->isJobClosedForApplications($wpjobportal_job)) {
            echo wp_kses(WPJOBPORTALincluder::getJSModel('job')->closedJobLabel(), WPJOBPORTAL_ALLOWED_TAGS);
        } else {
        $wpjobportal_package = '';
        $wpjobportal_show_apply_form  = wpjobportal::$_config->getConfigurationByConfigName('quick_apply_for_user');
        if (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
            $wpjobportal_show_apply_form  = wpjobportal::$_config->getConfigurationByConfigName('quick_apply_for_visitor');
        }
        if($wpjobportal_show_apply_form == 0){ // hide apply now button if quick apply is enabled
            if(!WPJOBPORTALincluder::getObjectClass('user')->isguest()){
                $wpjobportal_applied = WPJOBPORTALincluder::getJSModel('job')->checkAlreadyAppliedJob($wpjobportal_job->id,$wpjobportal_uid);
                if($wpjobportal_job->jobapplylink == 1 && !empty($wpjobportal_job->joblink)){
                    echo '<a class="wjportal-job-act-btn" href="'.esc_url($wpjobportal_job->joblink).'"  target="_blank" >' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                }elseif(in_array('credits', wpjobportal::$_active_addons)){
                    do_action('wpjobportal_addons_job_apply_jobseeker',$wpjobportal_job,$wpjobportal_package,$wpjobportal_applied);
                }else{
                    if(wpjobportal::$_config->getConfigValue('showapplybutton') == 1){
                        if(isset($wpjobportal_applied) && !empty($wpjobportal_applied)){
                            if($wpjobportal_applied->no != 1){
                                echo '<a class="wjportal-job-act-btn" href="#" role="button" onclick="getApplyNowByJobid('.esc_js($wpjobportal_job->id).','.esc_js(wpjobportal::wpjobportal_getPageid()).','.esc_js($wpjobportal_package).'); return false;">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                            }
                        }
                    }
                }
            }else{
                if(wpjobportal::$_config->getConfigValue('showapplybutton') == 1){
                    $wpjobportal_visitorcanapply = wpjobportal::$_config->getConfigurationByConfigName('visitor_can_apply_to_job');
					if($wpjobportal_job->jobapplylink == 1 && !empty($wpjobportal_job->joblink)){
						echo '<a class="wjportal-job-act-btn" href="'.esc_url($wpjobportal_job->joblink).'"  target="_blank" >' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                    }elseif(in_array('credits', wpjobportal::$_active_addons) && $wpjobportal_visitorcanapply != 1){
                        $wpjobportal_finalurl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'wpjobportal', 'wpjobportallt'=>'login'));
                        echo '<a href="'.esc_url($wpjobportal_finalurl).'" class="wjportal-job-act-btn" title="' . esc_attr(__('Log In to Apply on This Job', 'wp-job-portal')) . '">' . esc_html(__('Log In to Apply on This Job', 'wp-job-portal')) . '</a>';
                    } else {
                        $wpjobportal_visitor_show_login_message = wpjobportal::$_config->getConfigurationByConfigName('visitor_show_login_message');
                        if ($wpjobportal_visitor_show_login_message == 1) {
                            echo '<a class="wjportal-job-act-btn" href="#" role="button" onclick="getApplyNowByJobid('.esc_js($wpjobportal_job->id).','.esc_js(wpjobportal::wpjobportal_getPageid()).'); return false;">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                        } else {
                            echo '<a class="wjportal-job-act-btn" href="' . esc_url(wp_nonce_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'action'=>'wpjobportaltask', 'task'=>'jobapplyasvisitor', 'wpjobportalid-jobid'=>esc_attr($wpjobportal_job->id), 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid())),'wpjobportal_job_apply_nonce')) . '">' . esc_html(__('Apply on This Job', 'wp-job-portal')).'</a>';
                        }
                    }
                }
            }
        }
        }
         # Social Share
         do_action('wpjobportal_credit_addons_social_share_links_job',$wpjobportal_job);
         # Social Comment's
         do_action('wpjobportal_credit_social_comments_for_jobs');
       break;
    }
?>
