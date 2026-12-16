<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
?>
<?php
/*
 * 2.9.3 Elegant frame for add-on screens shown in this shell (Recruiting views, Marketplace) - owner A, 4 Dec 2026:
 * the grey page panel, the heading with a grey line under it (the screen's own description, from the add-on) and the
 * plain menu card. The dashboard home itself is not changed here.
 */
$wpjobportal_cp_frame_eleg = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()
    && (bool) apply_filters('wpjobportal_employer_dashboard_extension_view_active', false);
/*
 * 2.9.3 Standard frame (owner yes, 4 Dec 2026 - Recruiting views step 1): heading with the 2px blue line and the
 * screen's description as one line under it, like the other Standard pages. Only for add-on screens that ask for it
 * (filter returns their extra wrapper classes); the bundled theme keeps its own look.
 */
$wpjobportal_cp_frame_std_class = '';
if (!WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1
    && (bool) apply_filters('wpjobportal_employer_dashboard_extension_view_active', false)) {
    $wpjobportal_cp_frame_std_class = trim((string) apply_filters('wpjobportal_employer_dashboard_extension_view_frame_std', ''));
}
$wpjobportal_cp_frame_std = ($wpjobportal_cp_frame_std_class !== '');
/*
 * 2.9.3 Employer Dashboard, board 5f (owner yes, 4 Dec 2026): the new dashboard home, Standard and Elegant. Employers
 * only; the bundled theme, visitors and admins keep the old dashboard below. Elegant uses the Recruiting views' frame.
 */
$wpjobportal_dash_new = wpjobportal::$wpjobportal_theme_chk != 1
    && !(bool) apply_filters('wpjobportal_employer_dashboard_extension_view_active', false)
    && (WPJOBPORTALincluder::getObjectClass('user')->isemployer()
        // 2.9.4 (owner, 10 Dec 2026): a site admin without a portal role gets the new dashboard too, not the old one.
        || (wpjobportal::$_common->wpjp_isadmin() && !WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()))
    && wpjobportal::$_error_flag == null;
$wpjobportal_dash_eleg = $wpjobportal_dash_new && WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
/*
 * 2.9.4 Visitor dashboard (owner, 7 Dec 2026), Elegant and Standard (each in its own design): the same frame, menu and
 * header as the signed-in dashboard; Login / Register in the header instead of the blue band; Get Started + Quick Links
 * + New Jobs By Month (employer/views/visitor).
 */
$wpjobportal_dash_visitor = !$wpjobportal_dash_new && wpjobportal::$wpjobportal_theme_chk != 1 && wpjobportal::$_error_flag == null
    && !(bool) apply_filters('wpjobportal_employer_dashboard_extension_view_active', false)
    && WPJOBPORTALincluder::getObjectClass('user')->isguest();
$wpjobportal_dash_visitor_eleg = $wpjobportal_dash_visitor && WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
$wpjobportal_dash_other = !$wpjobportal_dash_new && wpjobportal::$wpjobportal_theme_chk != 1
    && !(bool) apply_filters('wpjobportal_employer_dashboard_extension_view_active', false)
    && WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
?>
<div class="wjportal-main-up-wrapper<?php echo $wpjobportal_dash_new ? ($wpjobportal_dash_eleg ? ' wjportal-listpage wjportal-cpframe-eleg wjportal-dash-page-eleg' : ' wjportal-cpframe-std wjportal-dash-page-std') : ($wpjobportal_dash_visitor ? ($wpjobportal_dash_visitor_eleg ? ' wjportal-listpage wjportal-cpframe-eleg wjportal-dash-page-eleg wjportal-dash-page-visitor' : ' wjportal-cpframe-std wjportal-dash-page-std wjportal-dash-page-visitor') : ''); ?><?php echo $wpjobportal_cp_frame_eleg ? ' wjportal-listpage wjportal-cpframe-eleg' : ''; ?><?php echo $wpjobportal_dash_other ? ' wjportal-listpage wjportal-cpframe-eleg wjportal-dash-page-eleg wjportal-dash-page-other' : ''; ?><?php echo $wpjobportal_cp_frame_std ? ' wjportal-cpframe-std ' . esc_attr(implode(' ', array_map('sanitize_html_class', preg_split('/\s+/', $wpjobportal_cp_frame_std_class)))) : ''; ?>">
    <?php
    // 2.9.4 (owner B): for a job seeker the header would print the "not allowed" error and stop; hold that error back here.
    $wpjobportal_dash_other_err = $wpjobportal_dash_other ? wpjobportal::$_error_flag_message : null;
    if ($wpjobportal_dash_other) {
        wpjobportal::$_error_flag_message = null;
    }
    $wpjobportal_header_ok = WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_module' => 'employer'));
    if ($wpjobportal_dash_other) {
        wpjobportal::$_error_flag_message = $wpjobportal_dash_other_err;
    }
    if ( !$wpjobportal_header_ok ) {
        return;
    }
    /* 2.9.4 (owner B, 9 Dec 2026): Elegant - a signed-in user of the other role sees a short notice in the new design and a
       button to their own dashboard (a job seeker got the "not allowed" error page here). */
    if ($wpjobportal_dash_other) {
        ?>
        <div class="wjportal-main-wrapper wjportal-clearfix">
            <div class="wjportal-page-header"><h1 class="wjportal-page-heading"><?php echo esc_html__('Employer Dashboard', 'wp-job-portal'); ?></h1></div>
            <div class="wjportal-dash-other">
                <span class="wjportal-dash-other-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" focusable="false"><circle cx="12" cy="8" r="4"></circle><path d="M4 21v-1a7 7 0 0 1 14 0v1"></path></svg></span>
                <h2 class="wjportal-dash-other-title"><?php echo esc_html__('This Dashboard Is For Employers', 'wp-job-portal'); ?></h2>
                <p class="wjportal-dash-other-text"><?php echo esc_html__('You are signed in as a job seeker. Your resumes, applications and job alerts are on the Job Seeker Dashboard.', 'wp-job-portal'); ?></p>
                <a class="wjportal-dash-other-btn" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobseeker', 'wpjobportallt'=>'controlpanel'))); ?>"><?php echo esc_html__('Go To Job Seeker Dashboard', 'wp-job-portal'); ?></a>
            </div>
        </div>
        </div>
        <?php
        return;
    }
    ?>
    <?php


    if (wpjobportal::$_error_flag == null) {
        /**
         * Premium extensions may claim the native dashboard content area for a
         * role-scoped view while preserving WP Job Portal's page shell and menu.
         */
        $wpjobportal_extension_view_active = (bool) apply_filters(
            'wpjobportal_employer_dashboard_extension_view_active',
            false
        );
        $wpjobportal_extension_view_title = (string) apply_filters(
            'wpjobportal_employer_dashboard_extension_view_title',
            ''
        );
        ?>
        <div class="wjportal-main-wrapper wjportal-clearfix">
            <div class="wjportal-page-header">
                <?php
                    if ($wpjobportal_extension_view_active && $wpjobportal_extension_view_title !== '') {
                        /*
                         * An add-on view still needs the trail.
                         *
                         * templates/pagetitle draws the heading and the
                         * breadcrumbs together, so taking the heading into our
                         * own hands here quietly took the breadcrumbs with it,
                         * and every Recruit Suite and Marketplace screen lost
                         * the one way back that Core gives every other page.
                         */
                        if ($wpjobportal_cp_frame_eleg || $wpjobportal_cp_frame_std) {
                            echo '<div class="wjportal-page-header-cnt">';
                            // "‹ Dashboard" above the heading, as on every other page (owner yes, 4 Dec 2026).
                            // 2.9.4 (owner yes, 8 Dec 2026): an add-on may drop it on a screen that is the user's dashboard (recruiter's Overview).
                            if (apply_filters('wpjobportal_employer_dashboard_extension_view_back', true)) {
                                // 2.9.4 (owner A, 9 Dec 2026): Standard draws the trail here now - end it on the view's own title.
                                $wpjobportal_head_leaf = function ($wpjobportal_crumbs) use ($wpjobportal_extension_view_title) {
                                    if (is_array($wpjobportal_crumbs) && !empty($wpjobportal_crumbs)) {
                                        $wpjobportal_crumbs[count($wpjobportal_crumbs) - 1]['text'] = $wpjobportal_extension_view_title;
                                    }
                                    return $wpjobportal_crumbs;
                                };
                                add_filter('wpjobportal_breadcrumbs', $wpjobportal_head_leaf, 20);
                                WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back'));
                                remove_filter('wpjobportal_breadcrumbs', $wpjobportal_head_leaf, 20);
                            }
                        }
                        echo '<h1 class="wjportal-page-heading">' . esc_html($wpjobportal_extension_view_title) . '</h1>';
                        if ($wpjobportal_cp_frame_eleg || $wpjobportal_cp_frame_std) {
                            // The screen's one-line description under the heading (Elegant), as on the other pages.
                            $wpjobportal_extension_view_sub = (string) apply_filters('wpjobportal_employer_dashboard_extension_view_subtitle', '');
                            if ($wpjobportal_extension_view_sub !== '') {
                                WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'sub', 'wpjobportal_sub' => $wpjobportal_extension_view_sub));
                            }
                            echo '</div>';
                        }
                        if (!WPJOBPORTALincluder::renderingOverride()) {
                            // The trail ends on the view's own title, as on any
                            // other page, not on "Control Panel".
                            $wpjobportal_leaf = function ($wpjobportal_crumbs) use ($wpjobportal_extension_view_title) {
                                if (is_array($wpjobportal_crumbs) && !empty($wpjobportal_crumbs)) {
                                    $wpjobportal_crumbs[count($wpjobportal_crumbs) - 1]['text'] = $wpjobportal_extension_view_title;
                                }
                                return $wpjobportal_crumbs;
                            };
                            add_filter('wpjobportal_breadcrumbs', $wpjobportal_leaf, 20);
                            WPJOBPORTALbreadcrumbs::getBreadcrumbs();
                            remove_filter('wpjobportal_breadcrumbs', $wpjobportal_leaf, 20);
                        }
                    } elseif ($wpjobportal_dash_new) {
                        // Board 5f: heading + "Welcome back, name · company" on the left, the old band's links on the right.
                        $wpjobportal_dash_profile_on = wpjobportal::$_config->getConfigurationByConfigName('employer_profile_section') == 1 && empty(wpjobportal::$_data['shortcode_option_hide_profile_section']);
                        $wpjobportal_dash_welcome = '';
                        if ($wpjobportal_dash_profile_on) {
                            $wpjobportal_dash_who = WPJOBPORTALincluder::getJSModel('employer')->getDashboardOverview(WPJOBPORTALincluder::getObjectClass('user')->uid());
                            $wpjobportal_dash_parts = array_filter(array($wpjobportal_dash_who['name'], $wpjobportal_dash_who['company'] !== '' ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_who['company']) : ''));
                            if (!empty($wpjobportal_dash_parts)) {
                                /* translators: %s: the employer's name and company */
                                $wpjobportal_dash_welcome = sprintf(__('Welcome back, %s', 'wp-job-portal'), implode(' · ', $wpjobportal_dash_parts));
                            }
                        }
                        echo '<div class="wjportal-page-header-cnt">';
                        WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'employer', 'wpjobportal_layout' => 'employer_cp', 'wpjobportal_pt_sub' => $wpjobportal_dash_welcome));
                        echo '</div>';
                        if ($wpjobportal_dash_profile_on) {
                            $wpjobportal_dash_btns = array(array('plus', __('Add New Job', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'addjob')), ' is-primary'));
                            if (in_array('resumesearch', wpjobportal::$_active_addons) && wpjobportal_employercheckLinks('resumesearch')) {
                                $wpjobportal_dash_btns[] = array('search', __('Resume Search', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resumesearch', 'wpjobportallt' => 'resumesearch')), '');
                            }
                            $wpjobportal_dash_btns[] = array('building', __('My Companies', 'wp-job-portal'), in_array('multicompany', wpjobportal::$_active_addons) ? wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'multicompany', 'wpjobportallt' => 'mycompanies')) : wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'company', 'wpjobportallt' => 'mycompanies')), '');
                            $wpjobportal_dash_btns[] = array('user', __('Edit Profile', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'user', 'wpjobportallt' => 'formprofile')), '');
                            $wpjobportal_dash_btn_ic = array(
                                'plus' => 'M12 5v14M5 12h14', 'search' => 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4.3-4.3',
                                'building' => 'M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h3a1 1 0 0 1 1 1v11M8 7h4M8 11h4M8 15h4M2 21h20',
                                'user' => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
                            );
                            echo '<div class="wjportal-header-actions wjportal-dash-actions">';
                            foreach ($wpjobportal_dash_btns as $wpjobportal_dash_b) {
                                echo '<a class="wjportal-dash-btn' . esc_attr($wpjobportal_dash_b[3]) . '" href="' . esc_url($wpjobportal_dash_b[2]) . '"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr($wpjobportal_dash_btn_ic[$wpjobportal_dash_b[0]]) . '"/></svg>' . esc_html($wpjobportal_dash_b[1]) . '</a>';
                            }
                            echo '</div>';
                        }
                    } elseif ($wpjobportal_dash_visitor) {
                        // 2.9.4 visitor: the band's words under the heading, its Login / Register as the header buttons.
                        $wpjobportal_vis_cpurl = wpjobportalphplib::wpJP_safe_encoding(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'employer','wpjobportallt'=>'controlpanel','wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid())));
                        $wpjobportal_vis_login = WPJOBPORTALincluder::getJSModel('configuration')->getLoginRegisterRedirectLink(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'wpjobportal','wpjobportallt'=>'login','wpjobportalredirecturl'=>$wpjobportal_vis_cpurl,'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid())), 'login');
                        $wpjobportal_vis_register = WPJOBPORTALincluder::getJSModel('configuration')->getLoginRegisterRedirectLink(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'user','wpjobportallt'=>'regemployer')), 'register');
                        echo '<div class="wjportal-page-header-cnt">';
                        WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'employer', 'wpjobportal_layout' => 'employer_cp', 'wpjobportal_pt_sub' => __('Welcome, Visitor', 'wp-job-portal') . '! ' . __('Please log in or register to continue.', 'wp-job-portal')));
                        echo '</div>';
                        WPJOBPORTALincluder::getTemplate('templates/visitor-actions', array('wpjobportal_vis_login' => $wpjobportal_vis_login, 'wpjobportal_vis_register' => $wpjobportal_vis_register));
                    } else {
                        WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'employer','wpjobportal_layout' => 'employer_cp' ));
                    }
                    $wpjobportal_guestflag = false;
                    $wpjobportal_visitorallowed = wpjobportal::$_config->getConfigurationByConfigName('visitorview_emp_conrolpanel');
                    $wpjobportal_isouruser = WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser();
                    $wpjobportal_isguest = WPJOBPORTALincluder::getObjectClass('user')->isguest();
                    if($wpjobportal_isguest == true && $wpjobportal_visitorallowed == true){
                        $wpjobportal_guestflag = true;
                    }
                    if($wpjobportal_isguest == false && $wpjobportal_isouruser == false && $wpjobportal_visitorallowed == true){
                        $wpjobportal_guestflag = true;
                    }
                ?>
            </div>
            <div id="wjportal-emp-cp-wrp">
                <?php
                /**
                 * A header for somebody this panel was not built for.
                 *
                 * The band below - the avatar, the name, Add Job and Edit
                 * Profile - is printed only for an employer or an admin, which
                 * is right: it is about the person who owns the account. A
                 * recruiter on a company's team holds no portal role, so the
                 * panel opened straight onto the content with nothing at the
                 * top at all - no name, no company, no way back to the company
                 * they are recruiting for.
                 *
                 * An extension that knows who else may be standing here can
                 * say so. Whoever listens is responsible for deciding that the
                 * person is theirs, and for printing nothing when they are not.
                 *
                 * @param array $wpjobportal_data The dashboard's own data.
                 */
                do_action('wpjobportal_employer_dashboard_header', wpjobportal::$_data);
                ?>
                <?php
                $wpjobportal_employer_profile_section = wpjobportal::$_config->getConfigurationByConfigName('employer_profile_section');
                $wpjobportal_print_employerstatboxes = false;
                if(WPJOBPORTALincluder::getObjectClass('user')->isemployer()){
                    $wpjobportal_print_employerstatboxes = wpjobportal_employercheckLinks('employerstatboxes');
                }
                if(!$wpjobportal_dash_new && !$wpjobportal_extension_view_active && (WPJOBPORTALincluder::getObjectClass('user')->isemployer() || wpjobportal::$_common->wpjp_isadmin()) && ($wpjobportal_employer_profile_section == 1 || $wpjobportal_print_employerstatboxes) ) { ?>
                    <?php
                    // W-3: the three first-run steps until they are all done (same block as the new dashboard).
                    WPJOBPORTALincluder::getTemplate('employer/views/getstarted');
                    ?>
                    <div class="wjportal-cp-top">
                        <?php
                        if($wpjobportal_employer_profile_section == 1 && empty(wpjobportal::$_data['shortcode_option_hide_profile_section'])){
                             ?>
                            <div class="wjportal-cp-user">
                                <?php
                                    WPJOBPORTALincluder::getTemplate('employer/views/controlpanel',array(
                                        'wpjobportal_layouts' => 'logo'
                                    ));
                                ?>
                                <div class="wjportal-cp-user-action">
                                    <a class="wjportal-cp-user-act-btn wjportal-cp-user-act-profile-add-job" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'addjob'))) ?>" title="<?php echo esc_attr(__('Add Job', 'wp-job-portal')); ?>">
                                        <?php echo esc_html(__('Add Job', 'wp-job-portal')); ?>
                                    </a>
                                    <?php
                                    if(in_array('multicompany', wpjobportal::$_active_addons)){
                                        $wpjobportal_mycompany_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'multicompany', 'wpjobportallt'=>'mycompanies'));
                                    }else{
                                        $wpjobportal_mycompany_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'mycompanies'));
                                    }
                                    ?>
                                    <a class="wjportal-cp-user-act-btn wjportal-cp-user-act-profile-my-companies" href="<?php echo esc_url($wpjobportal_mycompany_url) ?>" title="<?php echo esc_attr(__('My Companies', 'wp-job-portal')); ?>">
                                        <?php echo esc_html(__('My Companies', 'wp-job-portal')); ?>
                                    </a>
                                    <a class="wjportal-cp-user-act-btn wjportal-cp-user-act-profile-edit-profile" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'user', 'wpjobportallt'=>'formprofile'))) ?>" title="<?php echo esc_attr(__('Edit Profile', 'wp-job-portal')); ?>">
                                        <?php echo esc_html(__('Edit Profile', 'wp-job-portal')); ?>
                                    </a>
                                </div>
                            </div><?php
                        }
                        if(empty(wpjobportal::$_data['shortcode_option_hide_stat_boxes'])){
                         ?>
                            <!-- cp boxes -->
                            <?php
                            if ($wpjobportal_print_employerstatboxes) { ?>
                                <div class="wjportal-cp-boxes">
                                    <div class="wjportal-cp-box box1">
                                        <div class="wjportal-cp-box-top">
                                            <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/control_panel/employer/cp-posted-jobs.png" alt="<?php echo esc_attr(__("Posted Jobs",'wp-job-portal')); ?>">
                                            <div class="wjportal-cp-box-num">
                                                <?php echo isset(wpjobportal::$_data['totaljobs']) ? esc_html(wpjobportal::$_data['totaljobs']) : ''; ?>
                                            </div>
                                            <div class="wjportal-cp-box-tit">
                                                <?php echo esc_html(__('Posted Jobs','wp-job-portal')); ?>
                                            </div>
                                        </div>
                                        <div class="wjportal-cp-box-btm clearfix">
                                            <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'myjobs'))); ?>" title="<?php echo esc_attr(__('View Detail','wp-job-portal')); ?>">
                                                <span class="wjportal-cp-box-text">
                                                    <?php echo esc_html(__('View Detail','wp-job-portal')); ?>
                                                </span>
                                                <i class="fa fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="wjportal-cp-box box2">
                                        <div class="wjportal-cp-box-top">
                                            <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/control_panel/employer/cp-applied-resume.png" alt="<?php echo esc_attr(__("Applied Resume",'wp-job-portal')); ?>">
                                            <div class="wjportal-cp-box-num">
                                                <?php echo isset(wpjobportal::$_data['totaljobapply']) ? esc_html(wpjobportal::$_data['totaljobapply']) : ''; ?>
                                            </div>
                                            <div class="wjportal-cp-box-tit">
                                                <?php echo esc_html(__('Applicants','wp-job-portal')) /* 2.9.4 (audit E6): was Applied Resume */; ?>
                                            </div>
                                        </div>
                                        <?php // W-10: all applicants in one place when the Candidate Workspace is there
                                        $wpjobportal_workspace_page = WPJOBPORTAL_Page_Provisioning_Service::page_carrying('wpjobportal_recruit_workspace');
                                        $wpjobportal_applicants_url = ($wpjobportal_workspace_page && get_post_status($wpjobportal_workspace_page) === 'publish') ? get_the_permalink($wpjobportal_workspace_page) : wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'myjobs')); ?>
                                        <div class="wjportal-cp-box-btm clearfix">
                                            <a href="<?php echo esc_url($wpjobportal_applicants_url); ?>" title="<?php echo esc_attr(__('View Detail','wp-job-portal')); ?>">
                                                <span class="wjportal-cp-box-text">
                                                    <?php echo esc_html(__('View Detail','wp-job-portal')); ?>
                                                </span>
                                                <i class="fa fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="wjportal-cp-box box3">
                                        <?php
                                            if(in_array('multicompany', wpjobportal::$_active_addons)){
                                                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'multicompany', 'wpjobportallt'=>'mycompanies'));
                                            }else{
                                                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'mycompanies'));
                                            }
                                         ?>
                                        <div class="wjportal-cp-box-top">
                                            <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/control_panel/employer/cp-my-company.png" alt="<?php echo esc_attr(__("My Companies",'wp-job-portal')); ?>">
                                            <div class="wjportal-cp-box-num">
                                                <?php echo isset(wpjobportal::$_data['totalcompanies']) ? esc_html(wpjobportal::$_data['totalcompanies']) : ''; ?>
                                            </div>
                                            <div class="wjportal-cp-box-tit">
                                                <?php echo esc_html(__('My Companies','wp-job-portal')); ?>
                                            </div>
                                        </div>
                                        <div class="wjportal-cp-box-btm clearfix">
                                            <a href="<?php echo esc_url($wpjobportal_url);; ?>" title="<?php echo esc_attr(__('View Detail','wp-job-portal')); ?>">
                                                <span class="wjportal-cp-box-text">
                                                    <?php  echo esc_html(__('View Detail','wp-job-portal')); ?>
                                                </span>
                                                <i class="fa fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                    <?php if(in_array('resumesearch', wpjobportal::$_active_addons)){ ?>
                                        <div class="wjportal-cp-box box4">
                                            <div class="wjportal-cp-box-top">
                                                <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/control_panel/employer/cp-save-searches.png" alt="<?php echo esc_attr(__("Resume Save Search",'wp-job-portal')); ?>">
                                                <div class="wjportal-cp-box-num">
                                                    <?php echo isset( wpjobportal::$_data['totalresumesearch']) ?  esc_html(wpjobportal::$_data['totalresumesearch']) : ''; ?>
                                                </div>
                                                <div class="wjportal-cp-box-tit">
                                                    <?php echo esc_html(__('Saved Resume Searches','wp-job-portal')) /* 2.9.4 (audit E6): was Resume Save Search */; ?>
                                                </div>
                                            </div>
                                            <div class="wjportal-cp-box-btm clearfix">
                                                <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resumesearch', 'wpjobportallt'=>'resumesavesearch'))); ?>" title="<?php echo esc_attr(__('View Detail','wp-job-portal')); ?>">
                                                    <span class="wjportal-cp-box-text">
                                                        <?php echo esc_html(__('View Detail','wp-job-portal')); ?>
                                                    </span>
                                                    <i class="fa fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    <?php } ?>
                                </div>
                            <?php
                            }
                        }
                    ?>
                </div>
                <?php } 

                // show guest banner (2.9.4: not on the Elegant visitor dashboard - its header has Login / Register)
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
                            </div>
                        </div>
                        <div class="wjportal-cp-guest-banner-right" >
                            <?php
                            $wpjobportal_thiscpurl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'employer','wpjobportallt'=>'controlpanel','wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                            $wpjobportal_thiscpurl = wpjobportalphplib::wpJP_safe_encoding($wpjobportal_thiscpurl);
                            $wpjobportal_defaultUrl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'wpjobportal','wpjobportallt'=>'login','wpjobportalredirecturl'=>$wpjobportal_thiscpurl,'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                            $wpjobportal_loginlink = WPJOBPORTALincluder::getJSModel('configuration')->getLoginRegisterRedirectLink($wpjobportal_defaultUrl,'login');
                            ?>
                            <a class="wjportal-cp-guest-banner-login-link" href="<?php echo esc_url($wpjobportal_loginlink); ?>" title="<?php echo esc_attr(__('Login', 'wp-job-portal')); ?>">
                                <?php echo esc_html(__('Login', 'wp-job-portal')); ?>
                            </a>
                            <?php
                            $wpjobportal_defaultUrl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'user','wpjobportallt'=>'regemployer'));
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
                <?php
                /*
                 * The menu stays on an add-on screen shown in this shell
                 * (Recruiting, Marketplace) too, so the way to every other
                 * dashboard screen is where it is everywhere else.
                 */
                ?>
                <?php WPJOBPORTALincluder::getTemplate('templates/cp-menu-toggle', array()); // 2.9.4: phone / tablet Menu button ?>
                <div class="wjportal-cp-left" id="wjportal-cp-menu"><?php
                     ?>
                    <div class="wjportal-cp-short-links-wrp">
                        <div class="wjportal-cp-sec-title">
                            <?php echo esc_html(__('Short Links', 'wp-job-portal')); ?>
                        </div>
                        <div class="wjportal-cp-short-links-list">
                            <?php
                                //$wpjobportal_arrayList = array('1' => array('formjob','myjobs','resumesearch','resumebycategory','my_resumesearches','formcompany','mycompanies','formdepartment','mydepartment','empmessages','myfolders','newfolders','invoice','empresume_rss','empregister','emploginlogout'));
                                /*
                                 * The menu is folded into collapsible sections
                                 * after it is built, so that the sections an
                                 * add-on contributes are folded with the rest.
                                 */
                                ob_start();
                                WPJOBPORTALincluder::getTemplate('employer/views/leftmenue', array(

                                ));
                                echo wpjobportal_group_control_panel_menu(ob_get_clean()); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                // WPJOBPORTALincluder::getTemplate('employer/views/leftmenue', array(
                                //     'layout' =>reset($wpjobportal_arrayList)
                                // ));
                            ?>
                        </div>
                    </div>
                </div>

                <div class="wjportal-cp-right">
                    <?php
                    if ($wpjobportal_extension_view_active) {
                        do_action(
                            'wpjobportal_employer_dashboard_extension_view',
                            WPJOBPORTALincluder::getObjectClass('user')->uid(),
                            wpjobportal::$_data
                        );
                    } else {
                    if ($wpjobportal_dash_new) {
                        WPJOBPORTALincluder::getTemplate('employer/views/dashboard', array(
                            'wpjobportal_dash_design' => $wpjobportal_dash_eleg ? 'eleg' : 'std',
                            'wpjobportal_dash_stats' => empty(wpjobportal::$_data['shortcode_option_hide_stat_boxes']) && wpjobportal_employercheckLinks('employerstatboxes'),
                            'wpjobportal_dash_graph' => empty(wpjobportal::$_data['shortcode_option_hide_graph']) && wpjobportal_employercheckLinks('jobs_graph'),
                            'wpjobportal_dash_recent' => empty(wpjobportal::$_data['shortcode_option_hide_recent_applications']) && wpjobportal_employercheckLinks('employerresumebox'),
                        ));
                    } elseif ($wpjobportal_dash_visitor) {
                        WPJOBPORTALincluder::getTemplate('employer/views/visitor', array('wpjobportal_vis_register' => $wpjobportal_vis_register, 'wpjobportal_vis_design' => $wpjobportal_dash_visitor_eleg ? 'eleg' : 'std'));
                    } else {
                    if(empty(wpjobportal::$_data['shortcode_option_hide_graph'])){
                        $wpjobportal_print = wpjobportal_employercheckLinks('jobs_graph');
                        // An empty frame with a heading and no chart in it is
                        // worse than no section at all.
                        if ($wpjobportal_print && !WPJOBPORTALincluder::getObjectClass('user')->isguest() && !empty(wpjobportal::$_data['stack_chart_horizontal']['data'])) { ?>
                        <div id="job-applied-resume-wrapper" class="wjportal-cp-graph-wrp wjportal-cp-sect-wrp">
                            <div class="wjportal-cp-sec-title">
                                <?php echo esc_html(__('Applied Jobs','wp-job-portal')); ?>
                            </div>
                            <?php WPJOBPORTALincluder::getTemplate('employer/views/graph'); ?>
                        </div>    <?php
                        }

                    /*
                     * Recruiting before the reading matter.
                     *
                     * This surface was printed last, under the graph, Recent
                     * Applications, Suggested Resumes and the invoices - so the
                     * one block that says what needs doing today, open tasks,
                     * upcoming interviews, approvals waiting, unread alerts, was
                     * the one nobody scrolled to. It goes above the lists, for the
                     * same reason the candidate portal leads with work.
                     */
                    /** Native dashboard surface for employer-facing premium extensions. */
                    do_action(
                        'wpjobportal_employer_dashboard_extension_content',
                        WPJOBPORTALincluder::getObjectClass('user')->uid(),
                        wpjobportal::$_data
                    );
                    }
                    if(empty(wpjobportal::$_data['shortcode_option_hide_recent_applications'])){
                        $wpjobportal_print = wpjobportal_employercheckLinks('employerresumebox');
                        if ($wpjobportal_print) { ?>
                            <div id="job-applied-resume-wrapper" class="wjportal-cp-sect-wrp wjportal-applied-resume-wrp">
                                <div class="wjportal-cp-sec-title">
                                    <?php echo esc_html(__("Recent Applications","wp-job-portal")); ?>
                                </div>
                                <div class="wjportal-cp-cnt">
                                    <?php WPJOBPORTALincluder::getTemplate('employer/views/recentapplication');?>
                                </div>
                            </div><?php
                        }
                    }
                    } // end old dashboard blocks

                    $wpjobportal_show_suggested_resumes_dashboard = wpjobportal::$_config->getConfigValue('show_suggested_resumes_dashboard');
                    if($wpjobportal_show_suggested_resumes_dashboard == 1){
                        do_action('wpjobportal_addons_aisuggestedresumes_dashboard');
                        if (isset(wpjobportal::$_data['suggested_resumes']) && !empty(wpjobportal::$_data['suggested_resumes'])) { ?>
                            <div id="job-applied-resume-wrapper" class="wjportal-cp-sect-wrp wjportal-applied-resume-wrp">
                                <div class="wjportal-cp-sec-title">
                                    <?php echo esc_html(__("Suggested Resumes","wp-job-portal")); ?>
                                </div>
                                <div class="wjportal-cp-cnt">
                                    <div class="wjportal-resume-list-wrp">
                                        <?php
                                            $wpjobportal_suggested_resumes = wpjobportal::$_data['suggested_resumes'];
                                            foreach ($wpjobportal_suggested_resumes AS $wpjobportal_resume) {
                                                WPJOBPORTALincluder::getTemplate('resume/views/frontend/resumelist',array(
                                                    'wpjobportal_myresume' => $wpjobportal_resume,
                                                    'wpjobportal_module' => 'dashboard',
                                                    'wpjobportal_control' => 'resumedashboard',
                                                    'wpjobportal_percentage' => ''
                                                ));
                                            }
                                        ?>
                                    </div>
                                </div>
                            </div><?php
                        }
                    }

                    $wpjobportal_show_employer_dashboard_invoices = wpjobportal::$_config->getConfigValue('show_employer_dashboard_invoices');
                    if($wpjobportal_show_employer_dashboard_invoices == 1){
                        if(empty(wpjobportal::$_data['shortcode_option_hide_invoices'])){
                            //Invoices
                            if (in_array('credits', wpjobportal::$_active_addons)) {
                                do_action('wpjobportal_addons_invoices_dasboard_emp',wpjobportal::$_data[0]['invoices']);
                            }
                        }
                    }

                    }
                    ?>
                </div>
            </div>
            <?php

            // --- NEW HOOK INTEGRATION START ---
            // Blueprint: wpjobportal_employer_dashboard_loaded
            // Executes when the employer portal initializes.
            // Essential for third-party scripts to inject operational alerts, such as pulling external billing data from an accounting API.
            $wpjobportal_employer_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
            do_action('wpjobportal_employer_dashboard_loaded', $wpjobportal_employer_uid, wpjobportal::$_data);
            // --- NEW HOOK INTEGRATION END ---

            ?>
        </div>
    <?php
    } else {
        if(wpjobportal::$_error_flag_message != null){
            echo wp_kses_post(wpjobportal::$_error_flag_message);
        }
    }
    ?>
</div>
