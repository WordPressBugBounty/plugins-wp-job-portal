<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
/*
 * 2.9.3 Job Seeker Dashboard, board 6a (owner yes, 4 Dec 2026): the new dashboard home, Standard and Elegant, in the
 * Employer Dashboard family. Job seekers only; the bundled theme, visitors and admins keep the old dashboard below.
 */
$wpjobportal_dash_new = wpjobportal::$wpjobportal_theme_chk != 1
    && (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()
        // 2.9.4 (owner, 10 Dec 2026): a site admin without a portal role gets the new dashboard too, not the old one.
        || (wpjobportal::$_common->wpjp_isadmin() && !WPJOBPORTALincluder::getObjectClass('user')->isemployer()))
    && wpjobportal::$_error_flag == null;
$wpjobportal_dash_eleg = $wpjobportal_dash_new && WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
/*
 * 2.9.4 Visitor dashboard (owner, 7 Dec 2026), Elegant and Standard (each in its own design): the same frame, menu and
 * header as the signed-in dashboard; Login / Register in the header instead of the blue band; Get Started + Newest Jobs
 * + New Jobs By Month + Browse Jobs.
 */
$wpjobportal_dash_visitor = !$wpjobportal_dash_new && wpjobportal::$wpjobportal_theme_chk != 1 && wpjobportal::$_error_flag == null
    && WPJOBPORTALincluder::getObjectClass('user')->isguest();
$wpjobportal_dash_visitor_eleg = $wpjobportal_dash_visitor && WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
$wpjobportal_dash_other = !$wpjobportal_dash_new && !$wpjobportal_dash_visitor && wpjobportal::$wpjobportal_theme_chk != 1 && wpjobportal::$_error_flag == null
    && WPJOBPORTALincluder::getObjectClass('user')->isemployer() && WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
// 2.9.4 (owner B, 9 Dec 2026): Standard - the employer gets Standard's "not allowed" box (page-for text + Employer Dashboard
// button) instead of the job seeker menu and charts, as on the other job seeker pages.
$wpjobportal_dash_other_std = !$wpjobportal_dash_new && !$wpjobportal_dash_visitor && !$wpjobportal_dash_other && wpjobportal::$wpjobportal_theme_chk != 1
    && wpjobportal::$_error_flag == null && WPJOBPORTALincluder::getObjectClass('user')->isemployer()
    && !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
?>
<div class="wjportal-main-up-wrapper<?php echo $wpjobportal_dash_new ? ($wpjobportal_dash_eleg ? ' wjportal-listpage wjportal-cpframe-eleg wjportal-dash-page-eleg wjportal-dash-page-seeker' : ' wjportal-cpframe-std wjportal-dash-page-std wjportal-dash-page-seeker') : ($wpjobportal_dash_visitor ? ($wpjobportal_dash_visitor_eleg ? ' wjportal-listpage wjportal-cpframe-eleg wjportal-dash-page-eleg wjportal-dash-page-seeker wjportal-dash-page-visitor' : ' wjportal-cpframe-std wjportal-dash-page-std wjportal-dash-page-seeker wjportal-dash-page-visitor') : ''); ?><?php echo $wpjobportal_dash_other ? ' wjportal-listpage wjportal-cpframe-eleg wjportal-dash-page-eleg wjportal-dash-page-other' : ''; ?>">
    <?php
    //$wpjobportal_protocol = is_ssl() ? "https://" : "http://";
    if ( !WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_module' => 'jobseeker')) ) {
        return;
    }
    ?>
    <?php
    /* 2.9.4 (owner B, 9 Dec 2026): Elegant - a signed-in user of the other role sees a short notice in the new design and a
       button to their own dashboard (the old dashboard showed menus they cannot use). */
    if ($wpjobportal_dash_other_std) {
        echo wp_kses(WPJOBPORTALLayout::setMessageFor(3, null, null, 1), WPJOBPORTAL_ALLOWED_TAGS);
        echo '</div>';
        return;
    }
    if ($wpjobportal_dash_other) {
        ?>
        <div class="wjportal-main-wrapper wjportal-clearfix">
            <div class="wjportal-page-header"><h1 class="wjportal-page-heading"><?php echo esc_html__('Job Seeker Dashboard', 'wp-job-portal'); ?></h1></div>
            <div class="wjportal-dash-other">
                <span class="wjportal-dash-other-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" focusable="false"><circle cx="12" cy="8" r="4"></circle><path d="M4 21v-1a7 7 0 0 1 14 0v1"></path></svg></span>
                <h2 class="wjportal-dash-other-title"><?php echo esc_html__('This Dashboard Is For Job Seekers', 'wp-job-portal'); ?></h2>
                <p class="wjportal-dash-other-text"><?php echo esc_html__('You are signed in as an employer. Your jobs, applicants and company tools are on the Employer Dashboard.', 'wp-job-portal'); ?></p>
                <a class="wjportal-dash-other-btn" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'employer', 'wpjobportallt'=>'controlpanel'))); ?>"><?php echo esc_html__('Go To Employer Dashboard', 'wp-job-portal'); ?></a>
            </div>
        </div>
        </div>
        <?php
        return;
    }
    ?>
    <?php
    $wpjobportal_application_title = isset(wpjobportal::$_data['application_title'][0]) ? wpjobportal::$_data['application_title'][0] :null;
    $wpjobportal_jobs = isset(wpjobportal::$_data['appliedjobs']) ? wpjobportal::$_data['appliedjobs']:null;
    $wpjobportal_newestjobs = isset(wpjobportal::$_data['latestjobs']) ? wpjobportal::$_data['latestjobs'] :null;
    if (wpjobportal::$_error_flag == null) {
        $wpjobportal_guestflag = false;
        $wpjobportal_isouruser = WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser();
        $wpjobportal_isguest = WPJOBPORTALincluder::getObjectClass('user')->isguest();
        $wpjobportal_profile = isset(wpjobportal::$_data['userprofile'][0]) ? wpjobportal::$_data['userprofile'][0] : null;
        if($wpjobportal_isguest == true){
            $wpjobportal_guestflag = true;
        }
        if($wpjobportal_isguest == false && $wpjobportal_isouruser == false){
            $wpjobportal_guestflag = true;
        }
        $wpjobportal_labelflag = true;
        $wpjobportal_labelinlisting = wpjobportal::$_configuration['labelinlisting'];
        if ($wpjobportal_labelinlisting != 1) {
            $wpjobportal_labelflag = false;
        }
        $wpjobportal_resumeid = '';
        if(WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()){
            if(isset(wpjobportal::$_data[0]['resume']['info'][0]) && wpjobportal::$_data[0]['resume']['info'][0]->resumeid != ''){
                $wpjobportal_resumeid =  wpjobportal::$_data[0]['resume']['info'][0]->resumeid;
            }
        }
        ////***************Section's 1 LEFT SIDE PORTION***************//////
        ?>
        <div class="wjportal-main-wrapper wjportal-clearfix">
            <div class="wjportal-page-header">
                <?php
                if ($wpjobportal_dash_new) {
                    // Board 6a: heading + "Welcome back, name" on the left, the old band's three links on the right.
                    $wpjobportal_dash_profile_on = wpjobportal::$_config->getConfigurationByConfigName('job_seeker_profile_section') == 1 && empty(wpjobportal::$_data['shortcode_option_hide_profile_section']);
                    $wpjobportal_dash_welcome = '';
                    if ($wpjobportal_dash_profile_on && $wpjobportal_profile) {
                        $wpjobportal_dash_name = trim(wpjobportal::wpjobportal_getVariableValue(isset($wpjobportal_profile->first_name) ? $wpjobportal_profile->first_name : '') . ' ' . wpjobportal::wpjobportal_getVariableValue(isset($wpjobportal_profile->last_name) ? $wpjobportal_profile->last_name : ''));
                        if ($wpjobportal_dash_name !== '') {
                            /* translators: %s: the job seeker's name */
                            $wpjobportal_dash_welcome = sprintf(__('Welcome back, %s', 'wp-job-portal'), $wpjobportal_dash_name);
                        }
                    }
                    echo '<div class="wjportal-page-header-cnt">';
                    WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'employer', 'wpjobportal_layout' => 'employer_cp', 'wpjobportal_pt_sub' => $wpjobportal_dash_welcome));
                    echo '</div>';
                    if ($wpjobportal_dash_profile_on) {
                        $wpjobportal_dash_btns = array(
                            array('M12 5v14M5 12h14', __('Add Resume', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => in_array('multiresume', wpjobportal::$_active_addons) ? 'multiresume' : 'resume', 'wpjobportallt' => 'addresume')), ' is-primary'),
                            array('M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4.3-4.3', __('Search Job', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobsearch', 'wpjobportallt' => 'jobsearch')), ''),
                            array('M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z', __('Edit Profile', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'user', 'wpjobportallt' => 'formprofile')), ''),
                        );
                        echo '<div class="wjportal-header-actions wjportal-dash-actions">';
                        foreach ($wpjobportal_dash_btns as $wpjobportal_dash_b) {
                            echo '<a class="wjportal-dash-btn' . esc_attr($wpjobportal_dash_b[3]) . '" href="' . esc_url($wpjobportal_dash_b[2]) . '"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr($wpjobportal_dash_b[0]) . '"/></svg>' . esc_html($wpjobportal_dash_b[1]) . '</a>';
                        }
                        echo '</div>';
                    }
                } elseif ($wpjobportal_dash_visitor) {
                    // 2.9.4 visitor: the band's words under the heading, its Login / Register as the header buttons.
                    $wpjobportal_vis_cpurl = wpjobportalphplib::wpJP_safe_encoding(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobseeker','wpjobportallt'=>'controlpanel','wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid())));
                    $wpjobportal_vis_login = WPJOBPORTALincluder::getJSModel('configuration')->getLoginRegisterRedirectLink(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'wpjobportal','wpjobportallt'=>'login','wpjobportalredirecturl'=>$wpjobportal_vis_cpurl,'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid())), 'login');
                    $wpjobportal_vis_register = WPJOBPORTALincluder::getJSModel('configuration')->getLoginRegisterRedirectLink(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'user','wpjobportallt'=>'regjobseeker')), 'register');
                    echo '<div class="wjportal-page-header-cnt">';
                    WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'employer', 'wpjobportal_layout' => 'employer_cp', 'wpjobportal_pt_sub' => __('Welcome, Visitor', 'wp-job-portal') . '! ' . __('Please log in or register to continue.', 'wp-job-portal')));
                    echo '</div>';
                    WPJOBPORTALincluder::getTemplate('templates/visitor-actions', array('wpjobportal_vis_login' => $wpjobportal_vis_login, 'wpjobportal_vis_register' => $wpjobportal_vis_register));
                } else {
                    WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'employer','wpjobportal_layout' => 'employer_cp' ));
                } ?>
            </div>
            <div id="wjportal-job-cp-wrp">
                <?php
                $wpjobportal_job_seeker_profile_section = wpjobportal::$_config->getConfigurationByConfigName('job_seeker_profile_section');
                $wpjobportal_print_jobseeker_stat_boxes = false;
                if(WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()){
                    $wpjobportal_print_jobseeker_stat_boxes = wpjobportal_jobseekercheckLinks('jobseekerstatboxes');
                }
                if(!$wpjobportal_dash_new && WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && ($wpjobportal_job_seeker_profile_section == 1 || $wpjobportal_print_jobseeker_stat_boxes)){ ?>
                    <div class="wjportal-cp-top">
                        <?php
                            // hide shortcode option to hide profile section

                            if ( $wpjobportal_job_seeker_profile_section == 1 && empty(wpjobportal::$_data['shortcode_option_hide_profile_section'])) {
                                if(WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()|| wpjobportal::$_common->wpjp_isadmin()) { ?>
                                    <div class="wjportal-cp-user">
                                        <?php
                                            WPJOBPORTALincluder::getTemplate('jobseeker/views/logo',array(
                                                'wpjobportal_profile' => $wpjobportal_profile,
                                                'wpjobportal_application_title' => $wpjobportal_application_title,
                                                'wpjobportal_layout' => 'profile'
                                            ));
                                        ?>
                                        <div class="wjportal-cp-user-action">
                                            <?php
                                            if(in_array('multiresume', wpjobportal::$_active_addons)){
                                                $wpjobportal_addresume_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'multiresume', 'wpjobportallt'=> 'addresume'));
                                            }else{
                                                $wpjobportal_addresume_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'addresume'));
                                            }
                                            ?>
                                            <a class="wjportal-cp-user-act-btn wjportal-cp-user-act-profile-add-resume" href="<?php echo esc_url($wpjobportal_addresume_url); ?>" title="<?php echo esc_attr(__('Add Resume', 'wp-job-portal')); ?>">
                                                <?php echo esc_html(__('Add Resume', 'wp-job-portal')); ?>
                                            </a>
                                            <a class="wjportal-cp-user-act-btn wjportal-cp-user-act-profile-search-job" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobsearch', 'wpjobportallt'=>'jobsearch'))) ?>" title="<?php echo esc_attr(__('Search Job', 'wp-job-portal')); ?>">
                                                <?php echo esc_html(__('Search Job', 'wp-job-portal')); ?>
                                            </a>
                                            <a class="wjportal-cp-user-act-btn wjportal-cp-user-act-profile-edit-profile" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'user', 'wpjobportallt'=>'formprofile'))) ?>" title="<?php echo esc_attr(__('Edit Profile', 'wp-job-portal')); ?>">
                                                <?php echo esc_html(__('Edit Profile', 'wp-job-portal')); ?>
                                            </a>
                                        </div>
                                    </div>
                                <?php }
                            }
                            // simplified the above code
                            if(empty(wpjobportal::$_data['shortcode_option_hide_stat_boxes'])){ // handle shortcode option to hide stat boxes
                                if ($wpjobportal_print_jobseeker_stat_boxes) { ?>
                                    <!-- cp boxes -->
                                    <div class="wjportal-cp-boxes">
                                        <div class="wjportal-cp-box box1">
                                            <div class="wjportal-cp-box-top">
                                                <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/control_panel/jobseeker/cp-my-resume.png" alt="<?php echo esc_attr(__("My Resumes",'wp-job-portal')); ?>">
                                                <?php
                                                if(in_array('multiresume', wpjobportal::$_active_addons)){
                                                    $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'multiresume', 'wpjobportallt'=> 'myresumes'));
                                                }else{
                                                    $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'myresumes'));
                                                }
                                                ?>
                                                <div class="wjportal-cp-box-num">
                                                    <?php echo isset(wpjobportal::$_data['totalresume']) ? esc_html(wpjobportal::$_data['totalresume']) : ''; ?>
                                                </div>
                                                <div class="wjportal-cp-box-tit">
                                                    <?php echo esc_html(__('My Resumes','wp-job-portal')); ?>
                                                </div>
                                            </div>
                                            <div class="wjportal-cp-box-btm clearfix">
                                                <a href="<?php echo esc_url($wpjobportal_url); ?>" title="<?php echo esc_attr(__('View Detail','wp-job-portal')); ?>">
                                                    <span class="wjportal-cp-box-text">
                                                       <?php echo esc_html(__('View Detail','wp-job-portal')); ?>
                                                    </span>
                                                    <i class="fa fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                        <div class="wjportal-cp-box box2">
                                            <div class="wjportal-cp-box-top">
                                                <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/control_panel/jobseeker/cp-applied-job.png" alt="<?php echo esc_attr(__("Applied Jobs","wp-job-portal")); ?>">
                                                <div class="wjportal-cp-box-num">
                                                   <?php echo isset(wpjobportal::$_data['totaljobapply'])  ? esc_html(wpjobportal::$_data['totaljobapply']) : 0; ?>
                                                </div>
                                                <div class="wjportal-cp-box-tit">
                                                   <?php echo esc_html(__('Applied Jobs','wp-job-portal')); ?>
                                                </div>
                                            </div>
                                            <div class="wjportal-cp-box-btm clearfix">
                                                <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'wpjobportallt'=>'myappliedjobs'))); ?>" title="<?php echo esc_attr(__('View Detail','wp-job-portal')); ?>">
                                                    <span class="wjportal-cp-box-text">
                                                       <?php echo esc_html(__('View Detail','wp-job-portal')); ?>
                                                    </span>
                                                    <i class="fa fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                        <div class="wjportal-cp-box box3">
                                            <div class="wjportal-cp-box-top">
                                                <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/control_panel/jobseeker/cp-newest-jobs.png" alt="<?php echo esc_attr(__("Newest Jobs","wp-job-portal")); ?>">
                                                <div class="wjportal-cp-box-num">
                                                    <?php echo isset(wpjobportal::$_data['totalnewjobs']) ? esc_html(wpjobportal::$_data['totalnewjobs']) : 0 ; ?>
                                                </div>
                                                <div class="wjportal-cp-box-tit">
                                                    <?php echo esc_html(__('Newest Jobs','wp-job-portal')); ?>
                                                </div>
                                            </div>
                                            <div class="wjportal-cp-box-btm clearfix">
                                                <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'newestjobs'))); ?>" title="<?php echo esc_attr(__('View Detail','wp-job-portal')); ?>">
                                                    <span class="wjportal-cp-box-text">
                                                       <?php echo esc_html(__('View Detail','wp-job-portal')); ?>
                                                    </span>
                                                    <i class="fa fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                        <?php
                                        if(in_array('shortlist', wpjobportal::$_active_addons) && wpjobportal::$_config->getConfigurationByConfigName('allow_jobshortlist') == 1){ ?>
                                            <div class="wjportal-cp-box box4">
                                                <div class="wjportal-cp-box-top">
                                                    <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/control_panel/jobseeker/cp-shortlisted-jobs.png" alt="<?php echo esc_attr(__("saved jobs","wp-job-portal")); ?>">
                                                    <div class="wjportal-cp-box-num">
                                                        <?php echo isset(wpjobportal::$_data['totalshorlistjob']) ? esc_html(wpjobportal::$_data['totalshorlistjob']) : 0 ; ?>
                                                    </div>
                                                    <div class="wjportal-cp-box-tit">
                                                        <?php echo esc_html(__('Saved Jobs','wp-job-portal')); ?>
                                                    </div>
                                                </div>
                                                    <div class="wjportal-cp-box-btm clearfix">
                                                        <a href=" <?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'shortlist', 'wpjobportallt'=> 'shortlistedjobs'))); ?>" title="<?php echo esc_attr(__('View Detail','wp-job-portal')) ?>">
                                                            <span class="wjportal-cp-box-text">
                                                                <?php echo esc_html(__('View Detail','wp-job-portal')) ?>
                                                            </span>
                                                            <i class="fa fa-arrow-right"></i>
                                                        </a>
                                                    </div>
                                            </div> <?php
                                        } ?>
                                    </div>
                                <?php
                                }
                            }?>
                    </div>
                    <?php
                }

                if(!$wpjobportal_dash_visitor && WPJOBPORTALincluder::getObjectClass('user')->isguest()){ ?>
                    <div class="wjportal-cp-guest-banner-wrap" >
                        <div class="wjportal-cp-guest-banner-left" >
                            <div class="wjportal-cp-guest-banner-left-icon-wrap">
                                <!-- Empty section for icon  -->
                            </div>
                        </div>
                        <div class="wjportal-cp-guest-banner-middle" >
                            <div class="wjportal-cp-guest-banner-middle-top" >
                                <?php echo esc_html(__('Welcome, Visitor', 'wp-job-portal')); ?>!
                            </div>
                            <div class="wjportal-cp-guest-banner-middle-bottom" >
                                <?php echo esc_html(__('Please log in or register to continue.', 'wp-job-portal')); ?>
                                <?php // W-11: what a visitor came for, without an account ?>
                                <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs'))); ?>"><?php echo esc_html(__('Find jobs', 'wp-job-portal')); ?></a>
                                <?php if ((int) wpjobportal::$_config->getConfigValue('visitor_can_post_job') === 1) { ?>
                                    &middot; <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'addjob'))); ?>"><?php echo esc_html(__('Post a job', 'wp-job-portal')); ?></a>
                                <?php } ?>
                            </div>
                        </div>
                        <div class="wjportal-cp-guest-banner-right" >
                            <?php
                            $wpjobportal_thiscpurl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobseeker','wpjobportallt'=>'controlpanel','wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                            $wpjobportal_thiscpurl = wpjobportalphplib::wpJP_safe_encoding($wpjobportal_thiscpurl);
                            $wpjobportal_defaultUrl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'wpjobportal','wpjobportallt'=>'login','wpjobportalredirecturl'=>$wpjobportal_thiscpurl,'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                            $wpjobportal_loginlink = WPJOBPORTALincluder::getJSModel('configuration')->getLoginRegisterRedirectLink($wpjobportal_defaultUrl,'login');
                            ?>
                            <a class="wjportal-cp-guest-banner-login-link" href="<?php echo esc_url($wpjobportal_loginlink); ?>" title="<?php echo esc_attr(__('Login', 'wp-job-portal')); ?>">
                                <?php echo esc_html(__('Login', 'wp-job-portal')); ?>
                            </a>
                            <?php
                            $wpjobportal_defaultUrl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'user','wpjobportallt'=>'regjobseeker'));
                            $wpjobportal_register_url = WPJOBPORTALincluder::getJSModel('configuration')->getLoginRegisterRedirectLink($wpjobportal_defaultUrl,'register');
                            ?>
                            <a class="wjportal-cp-guest-banner-register-link" href="<?php echo esc_url($wpjobportal_register_url) ?>" title="<?php echo esc_attr(__('Register', 'wp-job-portal')); ?>">
                                <?php echo esc_html(__('Register', 'wp-job-portal')); ?>
                            </a>
                        </div>
                    </div>
                    <?php
                }
                ?>
	        <div class="wjportal-cp-content-mainwrp">
                <?php WPJOBPORTALincluder::getTemplate('templates/cp-menu-toggle', array()); // 2.9.4: phone / tablet Menu button ?>
                <div class="wjportal-cp-left" id="wjportal-cp-menu">
                    <div class="wjportal-cp-short-links-wrp">
                        <div class="wjportal-cp-sec-title">
                            <?php echo esc_html(__('Short Links', 'wp-job-portal')); ?>
                        </div>
                        <div class="wjportal-cp-short-links-list">
                            <?php
                                /*
                                 * The menu is folded into collapsible sections
                                 * after it is built, so that the sections an
                                 * add-on contributes are folded with the rest.
                                 */
                                ob_start();
                                WPJOBPORTALincluder::getTemplate('jobseeker/views/leftmenue',array(
                                ));
                                echo wpjobportal_group_control_panel_menu(ob_get_clean()); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            ?>
                        </div>
                    </div>
                </div>
                <div class="wjportal-cp-right">
                    <?php
                    if ($wpjobportal_dash_visitor) {
                        WPJOBPORTALincluder::getTemplate('jobseeker/views/dashboard', array(
                            'wpjobportal_dash_design' => $wpjobportal_dash_visitor_eleg ? 'eleg' : 'std',
                            'wpjobportal_dash_visitor' => 1,
                            'wpjobportal_dash_register_url' => $wpjobportal_vis_register,
                            'wpjobportal_dash_graph' => empty(wpjobportal::$_data['shortcode_option_hide_graph']) && wpjobportal_jobseekercheckLinks('jsactivejobs_graph'),
                            'wpjobportal_dash_newest' => empty(wpjobportal::$_data['shortcode_option_hide_newest_jobs']) && wpjobportal_jobseekercheckLinks('jobseekernewestjobs'),
                        ));
                    } elseif ($wpjobportal_dash_new) {
                        WPJOBPORTALincluder::getTemplate('jobseeker/views/dashboard', array(
                            'wpjobportal_dash_design' => $wpjobportal_dash_eleg ? 'eleg' : 'std',
                            'wpjobportal_dash_stats' => empty(wpjobportal::$_data['shortcode_option_hide_stat_boxes']) && wpjobportal_jobseekercheckLinks('jobseekerstatboxes'),
                            'wpjobportal_dash_graph' => empty(wpjobportal::$_data['shortcode_option_hide_graph']) && wpjobportal_jobseekercheckLinks('jsactivejobs_graph'),
                            'wpjobportal_dash_recent' => empty(wpjobportal::$_data['shortcode_option_hide_job_applies']) && wpjobportal_jobseekercheckLinks('jobseekerjobapply'),
                            'wpjobportal_dash_newest' => empty(wpjobportal::$_data['shortcode_option_hide_newest_jobs']) && wpjobportal_jobseekercheckLinks('jobseekernewestjobs'),
                            // The old Resume Status switch (Dashboard settings) now drives Profile Status.
                            'wpjobportal_dash_status' => wpjobportal::$_config->getConfigValue('jobseeker_show_resume_status_section') == 1,
                        ));
                    } else {

                    // handle shortcode option to hide this section
                    //if(empty(wpjobportal::$_data['shortcode_option_hide_job_applies'])){
                        // only show this section if advanced resume builder addon is active
                        if(WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && in_array('advanceresumebuilder', wpjobportal::$_active_addons)){
                            $wpjobportal_print_resume_status = wpjobportal::$_config->getConfigValue('jobseeker_show_resume_status_section');
                            if ($wpjobportal_print_resume_status == 1) { ?>
                                <div id='wpjobportal-center' class="wjportal-cp-sect-wrp wjportal-resume-status-dashboard-wrap">
                                    <div class="wjportal-cp-sec-title">
                                        <?php echo esc_html(__('Resume Status','wp-job-portal')); ?>
                                    </div>
                                    <?php
                                    if (!empty(wpjobportal::$_data['jobseeker_data']['resumes'])) { ?>
                                        <div class="wjportal-cp-cnt">
                                            <?php
                                            foreach (wpjobportal::$_data['jobseeker_data']['resumes'] AS $wpjobportal_resume) {
                                                WPJOBPORTALincluder::getTemplate('resume/views/frontend/resumestatuslist',array('wpjobportal_resume'=>$wpjobportal_resume));
                                            }?>
                                        </div>
                                        <?php
                                    } else {
                                        // W-4: only unfinished resumes are listed; say which empty this is
                                        if (!empty(wpjobportal::$_data['jobseeker_data']['has_resume'])) {
                                            echo wp_kses(WPJOBPORTALlayout::emptyState(array('title' => __('Your resume is complete','wp-job-portal'), 'description' => __('Nothing is missing. Employers see everything you have filled in.','wp-job-portal'))), WPJOBPORTAL_ALLOWED_TAGS);
                                        } else {
                                            echo wp_kses(WPJOBPORTALlayout::emptyState(array('title' => __('You have no resume yet','wp-job-portal'), 'description' => __('Add one to start applying for jobs.','wp-job-portal'), 'actions' => array(array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'addresume')), 'text' => __('Add Resume','wp-job-portal'))))), WPJOBPORTAL_ALLOWED_TAGS);
                                        }
                                    }?>
                                    <div class="wjportal-cp-view-all-wrp">
                                        <?php
                                        if(in_array('multiresume', wpjobportal::$_active_addons)){
                                            $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'multiresume', 'wpjobportallt'=>'myresumes','wpjobportalpageid' =>wpjobportal::wpjobportal_getPageid()));
                                        }else{
                                            $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'myresumes','wpjobportalpageid' =>wpjobportal::wpjobportal_getPageid()));
                                        }

                                        ?>
                                        <div class="wjportal-cp-view-btn-wrp">
                                            <a class="wjportal-cp-view-btn" href="<?php echo esc_url($wpjobportal_link); ?>" title="<?php echo esc_attr(__('View All','wp-job-portal')); ?>">
                                                <?php echo esc_html(__('View All','wp-job-portal')); ?>
                                            </a>

                                        </div>
                                    </div>
                                </div><?php
                            }
                        }
                    //}

                        // handle shortcode option to hide graph
                        if(empty(wpjobportal::$_data['shortcode_option_hide_graph'])){
                            $wpjobportal_print = wpjobportal_jobseekercheckLinks('jsactivejobs_graph');
                            if ($wpjobportal_print) { ?>
                                <div id="job-applied-resume-wrapper" class="wjportal-cp-graph-wrp wjportal-cp-sect-wrp">
                                    <div class="wjportal-cp-sec-title">
                                        <?php echo esc_html(__('Jobs By Types','wp-job-portal')); ?>
                                    </div>
                                    <div>
                                        <?php WPJOBPORTALincluder::getTemplate('jobseeker/views/graph');?>
                                    </div>
                                </div>
                            <?php
                            }
                        }

                        if(empty(wpjobportal::$_data['shortcode_option_hide_job_applies'])){
                            if(WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()){
                                $wpjobportal_print = wpjobportal_jobseekercheckLinks('jobseekerjobapply');
                                if ($wpjobportal_print) { ?>
                                    <div id='wpjobportal-center' class="wjportal-cp-sect-wrp wjportal-applied-jobs-wrp">
                                        <div class="wjportal-cp-sec-title">
                                            <?php echo esc_html(__('Jobs Applied Recently','wp-job-portal')); ?>
                                        </div>
                                        <?php
                                        if (!empty($wpjobportal_jobs)) { ?>
                                            <div class="wjportal-cp-cnt">
                                                <?php
                                                foreach ($wpjobportal_jobs AS $wpjobportal_job) {
                                                    WPJOBPORTALincluder::getTemplate('job/views/frontend/joblist',array('wpjobportal_job'=>$wpjobportal_job,'wpjobportal_labelflag'=>$wpjobportal_labelflag,'wpjobportal_control'=>'resumetitle'));
                                                }?>
                                            </div>
                                            <div class="wjportal-cp-view-btn-wrp">
                                                <a class="wjportal-cp-view-btn" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'wpjobportallt'=>'myappliedjobs'))); ?>" title="<?php echo esc_attr(__('View All','wp-job-portal')); ?>">
                                                    <?php echo esc_html(__('View All','wp-job-portal')); ?>
                                                </a>
                                            </div><?php
                                        } else {
                                            $wpjobportal_msg = esc_html(__('No Records Found','wp-job-portal'));
                                            WPJOBPORTALlayout::getNoRecordFound($wpjobportal_msg, '');
                                        }?>
                                    </div><?php
                                }
                            }
                        }
                    ?>
                    <!-- Section Newest Job's -->
                    <?php
                    if(empty(wpjobportal::$_data['shortcode_option_hide_newest_jobs'])){
                         ?>
                            <?php $wpjobportal_print = wpjobportal_jobseekercheckLinks('jobseekernewestjobs');
                            if ($wpjobportal_print) { ?>
                            <div id="job-applied-resume-wrapper" class="wjportal-cp-sect-wrp wjportal-newest-jobs-wrp">
                                <div class="wjportal-cp-sec-title">
                                    <?php echo esc_html(__('Newest Jobs','wp-job-portal')); ?>
                                </div><?php
                                if(!empty($wpjobportal_newestjobs)){ ?>
                                    <div class="wjportal-cp-cnt">
                                        <?php
                                        foreach ($wpjobportal_newestjobs AS $wpjobportal_job) {
                                            WPJOBPORTALincluder::getTemplate('job/views/frontend/joblist', array(
                                                'wpjobportal_job' => $wpjobportal_job,
                                                'wpjobportal_labelflag' => $wpjobportal_labelflag,
                                                'wpjobportal_control' => ''
                                            ));
                                        }
                                        ?>
                                    </div>
                                    <div class="wjportal-cp-view-btn-wrp">
                                        <a class="wjportal-cp-view-btn" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'newestjobs'))); ?>" title="<?php echo esc_attr(__('View All','wp-job-portal')); ?>">
                                            <?php echo esc_html(__('View All','wp-job-portal')); ?>
                                        </a>
                                    </div><?php
                                }else{
                                    $wpjobportal_msg = esc_html(__('No Records Found','wp-job-portal'));
                                    WPJOBPORTALlayout::getNoRecordFound($wpjobportal_msg, '');
                                } ?>
                                </div>
                                <?php
                            } ?>
                        <?php
                    }
                    } // end old dashboard blocks

                    // suggested jobs
                    $wpjobportal_show_suggested_jobs_dashboard = wpjobportal::$_config->getConfigValue('show_suggested_jobs_dashboard');
                    if($wpjobportal_show_suggested_jobs_dashboard == 1){
                        if( in_array('aisuggestedjobs', wpjobportal::$_active_addons)){
                            // this hook prepares the data for suggested jobs
                            do_action('wpjobportal_addons_aisuggestedjobs_dashboard');
                            if(isset(wpjobportal::$_data['suggested_jobs']) && !empty(wpjobportal::$_data['suggested_jobs'])){
                                //the data is set from addon
                                $wpjobportal_suggestedjobs = wpjobportal::$_data['suggested_jobs']; ?>
                                <div  id="job-applied-resume-wrapper" class="wjportal-cp-sect-wrp wjportal-newest-jobs-wrp">
                                    <?php
                                    $wpjobportal_print = TRUE;
                                    if ($wpjobportal_print) { ?>
                                        <div class="wjportal-cp-sec-title">
                                            <?php echo esc_html(__('Suggested Jobs','wp-job-portal')); ?>
                                        </div>
                                        <div class="wjportal-cp-cnt">
                                                <?php
                                                foreach ($wpjobportal_suggestedjobs AS $wpjobportal_job) {
                                                    WPJOBPORTALincluder::getTemplate('job/views/frontend/joblist', array(
                                                        'wpjobportal_job' => $wpjobportal_job,
                                                        'wpjobportal_labelflag' => $wpjobportal_labelflag,
                                                        'wpjobportal_control' => ''
                                                    ));
                                                }
                                                ?>
                                        </div>
                                        <div class="wjportal-cp-view-btn-wrp">

                                        </div><?php
                                    } ?>
                                </div><?php
                            }
                        }
                    }
                    $wpjobportal_show_jobseeker_dashboard_invoices = wpjobportal::$_config->getConfigValue('show_jobseeker_dashboard_invoices');
                    if($wpjobportal_show_jobseeker_dashboard_invoices == 1){
                        if(empty(wpjobportal::$_data['shortcode_option_hide_invoices'])){
                            if(WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()){
                                //Invoices
                                if (in_array('credits', wpjobportal::$_active_addons)) {
                                    do_action('wpjobportal_addons_invoices_dasboard_emp',wpjobportal::$_data[0]['invoices']);
                                }
                            }
                        }
                    }

                    // New dashboard: tell add-ons which layout they print into (Recruit Suite moves its numbers to Today).
                    if ($wpjobportal_dash_new || $wpjobportal_dash_visitor) {
                        wpjobportal::$_data['dash_layout'] = ($wpjobportal_dash_eleg || $wpjobportal_dash_visitor_eleg) ? 'eleg' : 'std';
                    }
                    /** Native dashboard surface for candidate-facing premium extensions. */
                    do_action(
                        'wpjobportal_jobseeker_dashboard_extension_content',
                        WPJOBPORTALincluder::getObjectClass('user')->uid(),
                        wpjobportal::$_data
                    );
                    unset(wpjobportal::$_data['dash_layout']);


                        ?>
                    </div>
                </div>
            </div>
            <?php
            // --- NEW HOOK INTEGRATION START ---
            // Blueprint: wpjobportal_jobseeker_dashboard_loaded
            // Fires immediately after the job seeker portal data is initialized.
            // Developers can utilize this to query external APIs and display real-time background check statuses or inject customized modal pop-ups.
            $wpjobportal_jobseeker_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
            do_action('wpjobportal_jobseeker_dashboard_loaded', $wpjobportal_jobseeker_uid, wpjobportal::$_data);
            // --- NEW HOOK INTEGRATION END ---
            ?>
        </div>
    <?php
    } else {
        echo wp_kses_post(wpjobportal::$_error_flag_message);
    }
    ?>
</div>
