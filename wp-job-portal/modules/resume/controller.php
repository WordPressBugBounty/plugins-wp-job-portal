<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALResumeController {

    private $_msgkey;

    function __construct() {
        self::handleRequest();
        $this->_msgkey = WPJOBPORTALincluder::getJSModel('resume')->getMessagekey();
        $wpjobportal_model_resume  = WPJOBPORTALincluder::getJSModel('resume');
    }

    function handleRequest() {
        $wpjobportal_layout = WPJOBPORTALrequest::getLayout('wpjobportallt', null, 'resumes');
        $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
        if (self::canaddfile($wpjobportal_layout)) {
            $wpjobportal_empflag  = wpjobportal::$_config->getConfigurationByConfigName('disable_employer');
            $wpjobportal_string = "'jscontrolpanel','emcontrolpanel','visitor','resume'" ;
            $wpjobportal_config_array = wpjobportal::$_config->getConfigurationByConfigForMultiple($wpjobportal_string);
            switch ($wpjobportal_layout) {
                case 'myresumes':
                    if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()) {
                        WPJOBPORTALincluder::getJSModel('resume')->getMyResumes($wpjobportal_uid);
                        // to handle jobseeker left menu data
                        WPJOBPORTALincluder::getJSModel('jobseeker')->getResumeInfoForJobSeekerLeftMenu($wpjobportal_uid);
                    } else {
                        if (WPJOBPORTALincluder::getObjectClass('user')->isemployer()) {
                            wpjobportal::$_error_flag_message = WPJOBPORTALLayout::setMessageFor(3,null,null,1);
                            wpjobportal::$_error_flag_message_for=3;
                        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
                            $wpjobportal_link = wpjobportal::$_common->jsMakeRedirectURL('resume', $wpjobportal_layout, 1);
                            $wpjobportal_linktext = esc_html(__('Login','wp-job-portal'));
                            wpjobportal::$_error_flag_message = WPJOBPORTALLayout::setMessageFor(1 , $wpjobportal_link , $wpjobportal_linktext,1);
                            wpjobportal::$_error_flag_message_for=1;
                            wpjobportal::$_error_flag_message_register_for=1; // register as jobseeker
                        } elseif (wpjobportal::$_common->userBoundToAnotherArea('jobseeker')) {
                            $wpjobportal_bound = wpjobportal::$_common->userBoundToAnotherArea('jobseeker');
                            wpjobportal::$_error_flag_message = $wpjobportal_bound['message'];
                            if (!empty($wpjobportal_bound['link'])) {
                                $wpjobportal_link = $wpjobportal_bound['link'];
                                $wpjobportal_linktext = $wpjobportal_bound['linktext'];
                            }
                        } elseif (!WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser()) {
                            $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'common', 'wpjobportallt'=>'newinwpjobportal', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                            $wpjobportal_linktext = esc_html(__('Select Role','wp-job-portal'));
                            wpjobportal::$_error_flag_message = WPJOBPORTALLayout::setMessageFor(9 , $wpjobportal_link , $wpjobportal_linktext,1);
                            wpjobportal::$_error_flag_message_for=9;
                        }
                        if(isset($wpjobportal_link) && isset($wpjobportal_linktext)){
                            wpjobportal::$_error_flag_message_for_link = $wpjobportal_link;
                            wpjobportal::$_error_flag_message_for_link_text = $wpjobportal_linktext;
                        }
                        wpjobportal::$_error_flag = true;
                    }
                    break;
                 case 'resumes':
                    /*
                     * Security (2.9.4, map F8): this list follows "Allow Resume
                     * Search", as the categories page and Pro's resume search
                     * already did. It listed every searchable resume to anyone,
                     * on default settings too. Same refusal as resumebycategory.
                     */
                    if (!wpjobportal::$_common->resumesAreVisible('visitorview_emp_resumesearch')) {
                        if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()) {
                            $wpjobportal_empflag = 1; // as below: no "employer disabled" box for a job seeker here
                        }
                        if ($wpjobportal_empflag == 0) {
                            break; // the "Employer is disabled by admin" box after this switch says it; no second box
                        }
                        try {
                            if ((int) wpjobportal::$_config->getConfigurationByConfigName('allow_search_resume') === 0) {
                                // "Nobody": no login or role would help, so straight to "not allowed" below.
                            } elseif (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()) {
                                wpjobportal::$_error_flag_message_for=2;
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(2,null,null,1));
                            } elseif (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
                                $wpjobportal_link = wpjobportal::$_common->jsMakeRedirectURL('resume', $wpjobportal_layout, 1);
                                $wpjobportal_linktext = esc_html(__('Login','wp-job-portal'));
                                wpjobportal::$_error_flag_message_for=1;
                                wpjobportal::$_error_flag_message_register_for=2; // register as employer
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(1 , $wpjobportal_link , $wpjobportal_linktext,1));
                            } elseif (wpjobportal::$_common->userBoundToAnotherArea('jobseeker')) {
                                $wpjobportal_bound = wpjobportal::$_common->userBoundToAnotherArea('jobseeker');
                                if (!empty($wpjobportal_bound['link'])) {
                                    wpjobportal::$_error_flag_message_for_link = $wpjobportal_bound['link'];
                                    wpjobportal::$_error_flag_message_for_link_text = $wpjobportal_bound['linktext'];
                                }
                                throw new Exception($wpjobportal_bound['message']);
                            } elseif (!WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser()) {
                                $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'common', 'wpjobportallt'=>'newinwpjobportal', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                                $wpjobportal_linktext = esc_html(__('Select Role','wp-job-portal'));
                                wpjobportal::$_error_flag_message_for=9;
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(9 , $wpjobportal_link , $wpjobportal_linktext,1));
                            }
                            // "Nobody", or anyone else the setting leaves out.
                            wpjobportal::$_error_flag_message_for=10;
                            throw new Exception(WPJOBPORTALLayout::setMessageFor(10,null,null,1));
                        } catch (Exception $wpjobportal_ex) {
                            wpjobportal::$_error_flag = true;
                            wpjobportal::$_error_flag_message = $wpjobportal_ex->getMessage();
                        }
                        break;
                    }
                    $wpjobportal_vars = array();
                    $wpjobportal_resume_view_type = WPJOBPORTALrequest::getVar('viewtype',null,1); // 1 for list view 2 for grid view
                    $wpjobportal_resume_view_type=wpjobportalphplib::wpJP_str_replace("vt-","",$wpjobportal_resume_view_type);
                    wpjobportal::$_data['viewtype'] = $wpjobportal_resume_view_type;
                    if($wpjobportal_resume_view_type==2){ // switch list to grid show save serch
                        //wpjobportal::$wpjobportal_data['issearchform'] = 1; casuing issues.
                        //wpjobportal::$_data['filter'] = "";
                    }
                    $wpjobportal_id = WPJOBPORTALrequest::getVar('wpjobportalid');
                    if ($wpjobportal_id) {
                        $wpjobportal_array = wpjobportalphplib::wpJP_explode('_', $wpjobportal_id);
                        if ($wpjobportal_array[0] == 'tags') {
                            unset($wpjobportal_array[0]);
                            $wpjobportal_array = implode(' ', $wpjobportal_array);
                            $wpjobportal_vars['tags'] = $wpjobportal_array;
                            wpjobportal::$_data['tags'] = $wpjobportal_vars['tags'];
                        } else {
                            if(isset($wpjobportal_array[1])){
                                $wpjobportal_id = $wpjobportal_array[1];
                                $clue = $wpjobportal_id[0] . $wpjobportal_id[1];
                                switch ($clue) {
                                    case '10': //Category
                                        $wpjobportal_vars['category'] = wpjobportalphplib::wpJP_substr($wpjobportal_id, 2);
                                        wpjobportal::$_data['categoryid'] = $wpjobportal_array[0] . '-' . $wpjobportal_vars['category'];
                                        break;
                                    case '13': //Search
                                        $wpjobportal_id = wpjobportalphplib::wpJP_substr($wpjobportal_id, 2);
                                        wpjobportal::$_data['searchid'] = $wpjobportal_array[0] . '-' . $wpjobportal_id;
                                        $wpjobportal_vars['searchid'] = $wpjobportal_id;
                                        break;
                                    case '14': //sorting in case of parama and no other option selected
                                        $sortby = $wpjobportal_array[0];
                                        $wpjobportal_id = '';
                                        break;
                                    case '15': //Search
                                        $wpjobportal_id = wpjobportalphplib::wpJP_substr($wpjobportal_id, 2);
                                        wpjobportal::$_data['aisuggestedresumes_job'] = $wpjobportal_array[0] . '-' . $wpjobportal_id;
                                        $wpjobportal_vars['aisuggestedresumes_job'] = $wpjobportal_id;
                                        break;
                                    default:
                                        $wpjobportal_id = '';
                                        break;
                                }
                            }
                            // had to do this to handle a sorting in sef case
                            if(wpjobportalphplib::wpJP_strstr($wpjobportal_id, 'asc') || wpjobportalphplib::wpJP_strstr($wpjobportal_id, 'desc')){
                                wpjobportal::$_data['sanitized_args']['sortby'] = $wpjobportal_id;
                            }
                        }
                    } else {
                        $wpjobportal_searchtext = WPJOBPORTALrequest::getVar('search');
                        if ($wpjobportal_searchtext) {
                            //parse id what is the meaning of it
                            $wpjobportal_array = wpjobportalphplib::wpJP_explode('-', $wpjobportal_searchtext);
                            $wpjobportal_vars['searchid'] = $wpjobportal_array[count($wpjobportal_array) - 1];
                        } else {
                            $wpjobportal_vars['searchid'] = '';
                        }
                        $wpjobportal_id = WPJOBPORTALrequest::getVar('category', 'get');
                        if ($wpjobportal_id) {
                            $wpjobportal_array = wpjobportalphplib::wpJP_explode('-', $wpjobportal_id);
                            $wpjobportal_id = $wpjobportal_array[count($wpjobportal_array) - 1];
                            $wpjobportal_vars['category'] = (int) $wpjobportal_id;
                        }
                        $wpjobportal_tags = WPJOBPORTALrequest::getVar('tags', 'get');
                        if ($wpjobportal_tags) {
                            $wpjobportal_tags = wpjobportal::tagfillout($wpjobportal_tags);
                            $wpjobportal_vars['tags'] = $wpjobportal_tags;
                        }
                        $wpjobportal_aisuggestedresumes_job = WPJOBPORTALrequest::getVar('aisuggestedresumes_job', 'get');
                        if ($wpjobportal_aisuggestedresumes_job) {
                            $wpjobportal_array = wpjobportalphplib::wpJP_explode('-', $wpjobportal_aisuggestedresumes_job);
                            $wpjobportal_aisuggestedresumes_job = $wpjobportal_array[count($wpjobportal_array) - 1];
                            $wpjobportal_vars['aisuggestedresumes_job'] = (int) $wpjobportal_aisuggestedresumes_job;
                        }
                    }
                    if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()) {
                        $wpjobportal_empflag = 1;
                    }
                    WPJOBPORTALincluder::getJSModel('resume')->getResumes($wpjobportal_vars);
                    break;
                case 'viewresume':
                case 'admin_viewresume':
                    //$wpjobportal_layout = 'viewresume';
                    $wpjobportal_resumeid = '';
                    try {
                        $wpjobportal_requested_resumeid = WPJOBPORTALrequest::getVar('wpjobportalid');
                        $wpjobportal_requested_idparts = wpjobportalphplib::wpJP_explode('-', $wpjobportal_requested_resumeid);
                        $wpjobportal_requested_id = end($wpjobportal_requested_idparts);
                        $wpjobportal_extension_access = is_numeric($wpjobportal_requested_id) && (bool) apply_filters(
                            'wpjobportal_authorization_resume',
                            false,
                            absint($wpjobportal_requested_id),
                            get_current_user_id()
                        );
                        if (current_user_can('manage_options') || (WPJOBPORTALincluder::getObjectClass('user')->isemployer() && $wpjobportal_empflag == 1) || wpjobportal::$_config->getConfigurationByConfigName('visitorview_emp_viewresume') == 1 || WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() || $wpjobportal_extension_access ) {
                            // A string even when the address names no resume, so a missing id
                            // reaches "not found" below instead of raising warnings on the way.
                            $wpjobportal_resumeid = (string) WPJOBPORTALrequest::getVar('wpjobportalid');
                            // 2.9.2: Social Login is removed. Its "sc-<id>" / jsscid profile ids skipped the checks below and
                            // then called a class that is not there (a fatal error); every id is now a resume id.
                            {
                                $wpjobportal_resumeowner = true;
                                $wpjobportal_idarray = wpjobportalphplib::wpJP_explode('-', $wpjobportal_resumeid);
                                $wpjobportal_resumeid = !empty($wpjobportal_idarray) ? end($wpjobportal_idarray) : '';
                                // Patchstack 38700 and Audit 40: a resume that is not published (not searchable,
                                // not approved, or made by a visitor while applying) opens only for the admin, its
                                // owner, the visitor's own session, employers whose job received it or who unlocked
                                // it, and add-ons that authorize it. Being an employer is not enough.
                                if (is_numeric($wpjobportal_resumeid) && !current_user_can('manage_options')) {
                                    if (!WPJOBPORTAL_Authorization_Service::can_view_resume((int) $wpjobportal_resumeid)) {
                                        wpjobportal::$_error_flag_message = __('The requested resume is unavailable or you do not have permission to view it.', 'wp-job-portal');
                                        wpjobportal::$_error_flag = true;
                                        break;
                                    }
                                }
                                $wpjobportal_expiryflag = WPJOBPORTALincluder::getJSModel('resume')->getResumeExpiryStatus($wpjobportal_resumeid);
                                if(wpjobportal::$_common->wpjp_isadmin()){
                                    $wpjobportal_expiryflag = true;
                                }
                                if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && !wpjobportal::$_common->wpjp_isadmin()) {
                                    if (WPJOBPORTALincluder::getJSModel('resume')->getIfResumeOwner($wpjobportal_resumeid)) {
                                        $wpjobportal_expiryflag = true;
                                    }else{
                                        wpjobportal::$_error_flag_message = WPJOBPORTALLayout::setMessageFor(10,null,null,1);
                                        wpjobportal::$_error_flag_message_for = 2;
                                        wpjobportal::$_error_flag = true;
                                        break;
                                    }
                                }
                                if ($wpjobportal_expiryflag == false) {
                                    wpjobportal::$_error_flag_message = WPJOBPORTALLayout::setMessageFor(6,null,null,1);
                                    wpjobportal::$_error_flag_message_for=6;
                                    wpjobportal::$_error_flag = true;
                                } else {
                                    if (false === WPJOBPORTALincluder::getJSModel('resume')->getResumeById($wpjobportal_resumeid)) {
                                        wpjobportal::$_error_flag_message = __('The requested resume is unavailable or you do not have permission to view it.', 'wp-job-portal');
                                        wpjobportal::$_error_flag = true;
                                        break;
                                    }
                                    $wpjobportal_empflag = 1;
                                    wpjobportal::$_data['socialprofile'] = false;
                                    // 2.9.3 (board 8c): the employer whose job received this resume has opened it, so the
                                    // candidate's My Applied Jobs can say "Employer Viewed Your Resume". The admin
                                    // "not opened" application counts read the same field.
                                    if ($wpjobportal_layout === 'viewresume' && !current_user_can('manage_options') && WPJOBPORTALincluder::getObjectClass('user')->isemployer()) {
                                        WPJOBPORTALincluder::getJSModel('jobapply')->markResumeViewedByEmployer((int) $wpjobportal_resumeid, (int) WPJOBPORTALincluder::getObjectClass('user')->uid());
                                    }
                                }
                            }
                        } else {
                            if (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
                                $wpjobportal_link = wpjobportal::$_common->jsMakeRedirectURL('resume', $wpjobportal_layout, 1);
                                $wpjobportal_linktext = esc_html(__('Login','wp-job-portal'));
                                wpjobportal::$_error_flag_message_for=1;
                                wpjobportal::$_error_flag_message_register_for=2; // register as employer
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(1 , $wpjobportal_link , $wpjobportal_linktext,1));
                            } elseif (wpjobportal::$_common->userBoundToAnotherArea('jobseeker')) {
                            $wpjobportal_bound = wpjobportal::$_common->userBoundToAnotherArea('jobseeker');
                            wpjobportal::$_error_flag_message = $wpjobportal_bound['message'];
                            if (!empty($wpjobportal_bound['link'])) {
                                $wpjobportal_link = $wpjobportal_bound['link'];
                                $wpjobportal_linktext = $wpjobportal_bound['linktext'];
                            }
                        } elseif (!WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser()) {
                                $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'common', 'wpjobportallt'=>'newinwpjobportal', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                                $wpjobportal_linktext = esc_html(__('Select Role','wp-job-portal'));
                                wpjobportal::$_error_flag_message_for=9;
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(9 , $wpjobportal_link , $wpjobportal_linktext,1));
                            }
                            if(isset($wpjobportal_link) && isset($wpjobportal_linktext)){
                                wpjobportal::$_error_flag_message_for_link = $wpjobportal_link;
                                wpjobportal::$_error_flag_message_for_link_text = $wpjobportal_linktext;
                            }
                        }
                        // was showing error in log code seems redundant
                        // $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');
                        // $wpjobportal_idarray = wpjobportalphplib::wpJP_explode('-', $wpjobportal_jobid);
                        // $wpjobportal_jobid = $wpjobportal_idarray[count($wpjobportal_idarray) - 1];
                    } catch (Exception $wpjobportal_ex) {
                        wpjobportal::$_error_flag = true;
                        wpjobportal::$_error_flag_message=$wpjobportal_ex->getMessage();
                    }
                break;
                case 'resumebycategory':
                    try {
                        /*
                         * The same question the resume list asks, so the two
                         * cannot disagree. They did: this page let a visitor in
                         * on its own toggle while every category link on it led
                         * to the resume list, which refused them.
                         */
                        if (wpjobportal::$_common->resumesAreVisible('visitorview_emp_resumecat')) {
                            $wpjobportal_resumeid = WPJOBPORTALrequest::getVar('resumeid');
                            WPJOBPORTALincluder::getJSModel('resume')->getResumeByCategory();
                        } else {
                            if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()) {
                                wpjobportal::$_error_flag_message_for=2;
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(2,null,null,1));

                            } elseif (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
                                $wpjobportal_link = wpjobportal::$_common->jsMakeRedirectURL('resume', $wpjobportal_layout, 1);
                                $wpjobportal_linktext = esc_html(__('Login','wp-job-portal'));
                                wpjobportal::$_error_flag_message_for=1;
                                wpjobportal::$_error_flag_message_register_for=2; // register as employer
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(1 , $wpjobportal_link , $wpjobportal_linktext,1));

                            } elseif (wpjobportal::$_common->userBoundToAnotherArea('jobseeker')) {
                            $wpjobportal_bound = wpjobportal::$_common->userBoundToAnotherArea('jobseeker');
                            wpjobportal::$_error_flag_message = $wpjobportal_bound['message'];
                            if (!empty($wpjobportal_bound['link'])) {
                                $wpjobportal_link = $wpjobportal_bound['link'];
                                $wpjobportal_linktext = $wpjobportal_bound['linktext'];
                            }
                        } elseif (!WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser()) {
                                $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'common', 'wpjobportallt'=>'newinwpjobportal', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                                $wpjobportal_linktext = esc_html(__('Select Role','wp-job-portal'));
                                wpjobportal::$_error_flag_message_for=9;
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(9 , $wpjobportal_link , $wpjobportal_linktext,1));

                            }
                            if(isset($wpjobportal_link) && isset($wpjobportal_linktext)){
                                wpjobportal::$_error_flag_message_for_link = $wpjobportal_link;
                                wpjobportal::$_error_flag_message_for_link_text = $wpjobportal_linktext;
                            }
                        }
                    } catch (Exception $wpjobportal_ex) {
                        wpjobportal::$_error_flag = true;
                        wpjobportal::$_error_flag_message=$wpjobportal_ex->getMessage();
                    }
                    break;
                case 'admin_formresume':
                    try {
                            wpjobportal::$_error_flag_message = null;
                            $wpjobportal_isouruser = WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser();
                            $wpjobportal_isguest = WPJOBPORTALincluder::getObjectClass('user')->isguest();
                            $guest = false;
                            if($wpjobportal_isguest == true){
                                $guest = true;
                            }
                            if($wpjobportal_isguest == false && $wpjobportal_isouruser == false){
                                $guest = true;
                            }
                            // Check user is guest and is allowed to add resume
                            $guestallowed = 0;

                            if ($guest && in_array('visitorapplyjob', wpjobportal::$_active_addons)) {
                                $guestallowed = $wpjobportal_config_array['visitor_can_add_resume'];
                            }
                            if ((WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && $wpjobportal_config_array['formresume'] == 1)|| ($guestallowed == 1)  || wpjobportal::$_common->wpjp_isadmin()) {
                                wpjobportal::$wpjobportal_data['resumeid'] = WPJOBPORTALrequest::getVar('wpjobportalid');

                                if(is_numeric(wpjobportal::$wpjobportal_data['resumeid'])){
                                    if(!wpjobportal::$_common->wpjp_isadmin()){
                                        $wpjobportal_check = WPJOBPORTALincluder::getJSModel('resume')->getIfResumeOwner(wpjobportal::$wpjobportal_data['resumeid']);
                                    }
                                }else{
                                    $wpjobportal_check = WPJOBPORTALincluder::getJSModel('resume')->canAddResume($wpjobportal_uid);
                                }
                                if (wpjobportal::$_common->wpjp_isadmin() || $guestallowed == 1 || $wpjobportal_check == true) {
                                    if ($guestallowed == 1) {
                                        if (isset($_SESSION['wp-wpjobportal']) && isset($_SESSION['wp-wpjobportal']['resumeid'])) {
                                            wpjobportal::$wpjobportal_data['resumeid'] = sanitize_key($_SESSION['wp-wpjobportal']['resumeid']);
                                        }
                                    }
                                    // code to make sure the current resume being edidted is not quick apply resume
                                    if(isset(wpjobportal::$wpjobportal_data['resumeid']) && is_numeric(wpjobportal::$wpjobportal_data['resumeid'])){
                                        $quick_apply_check = WPJOBPORTALincluder::getJSModel('resume')->checkQuickApply(wpjobportal::$wpjobportal_data['resumeid']);
                                        if($quick_apply_check){// will be true if the resume is quick apply
                                            wpjobportal::$_error_flag_message = WPJOBPORTALLayout::setMessageFor(10,null,null,1);
                                            wpjobportal::$_error_flag_message_for = 2;
                                            wpjobportal::$_error_flag = true;
                                            break;
                                        }
                                    }
                                    WPJOBPORTALincluder::getJSModel('resume')->getResumeById(wpjobportal::$wpjobportal_data['resumeid']);
                                }elseif(is_numeric(wpjobportal::$wpjobportal_data['resumeid'])){
                                    wpjobportal::$_error_flag_message_for= 3;
                                    throw new Exception(WPJOBPORTALLayout::setMessageFor(3,null,null,1));
                                }
                            } else {
                                if (WPJOBPORTALincluder::getObjectClass('user')->isemployer()) {
                                    wpjobportal::$_error_flag_message_for=3;
                                    throw new Exception(WPJOBPORTALLayout::setMessageFor(3,null,null,1));

                                } elseif (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
                                    $wpjobportal_link = wpjobportal::$_common->jsMakeRedirectURL('resume', $wpjobportal_layout, 1);
                                    $wpjobportal_linktext = esc_html(__('Login','wp-job-portal'));
                                    wpjobportal::$_error_flag_message_for=1;
                                    wpjobportal::$_error_flag_message_register_for=1; // register as jobseeker
                                    throw new Exception(WPJOBPORTALLayout::setMessageFor(1 , $wpjobportal_link , $wpjobportal_linktext,1));

                                } elseif (wpjobportal::$_common->userBoundToAnotherArea('jobseeker')) {
                            $wpjobportal_bound = wpjobportal::$_common->userBoundToAnotherArea('jobseeker');
                            wpjobportal::$_error_flag_message = $wpjobportal_bound['message'];
                            if (!empty($wpjobportal_bound['link'])) {
                                $wpjobportal_link = $wpjobportal_bound['link'];
                                $wpjobportal_linktext = $wpjobportal_bound['linktext'];
                            }
                        } elseif (!WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser()) {
                                    $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'common', 'wpjobportallt'=>'newinwpjobportal', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                                    $wpjobportal_linktext = esc_html(__('Select Role','wp-job-portal'));
                                    wpjobportal::$_error_flag_message_for=9;
                                    throw new Exception(WPJOBPORTALLayout::setMessageFor(9 , $wpjobportal_link , $wpjobportal_linktext,1));

                                }
                                if(isset($wpjobportal_link) && isset($wpjobportal_linktext)){
                                    wpjobportal::$_error_flag_message_for_link = $wpjobportal_link;
                                    wpjobportal::$_error_flag_message_for_link_text = $wpjobportal_linktext;
                                }
                            }
                        } catch (Exception $wpjobportal_ex) {
                            wpjobportal::$_error_flag = true;
                            wpjobportal::$_error_flag_message =$wpjobportal_ex->getMessage();
                        }
                    break;
                case 'addresume':
                    wpjobportal::$_error_flag_message = null;

                    /*
                     * Somebody who belongs elsewhere - a recruiting team
                     * member, say - is not a passing visitor. Without this
                     * they fell through to the guest branch below and were
                     * handed the resume form.
                     */
                    $wpjobportal_bound = wpjobportal::$_common->userBoundToAnotherArea('jobseeker');
                    if ($wpjobportal_bound) {
                        wpjobportal::$_error_flag = true;
                        wpjobportal::$_error_flag_message = $wpjobportal_bound['message'];
                        if (!empty($wpjobportal_bound['link'])) {
                            wpjobportal::$_error_flag_message_for_link = $wpjobportal_bound['link'];
                            wpjobportal::$_error_flag_message_for_link_text = $wpjobportal_bound['linktext'];
                        }
                        break;
                    }

                    $wpjobportal_isouruser = WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser();
                    $wpjobportal_isguest = WPJOBPORTALincluder::getObjectClass('user')->isguest();
                    $guest = false;
                    if($wpjobportal_isguest == true){
                        $guest = true;
                    }
                    if($wpjobportal_isguest == false && $wpjobportal_isouruser == false){
                        $guest = true;
                    }
                    // Check user is guest and is allowed to add resume
                    $guestallowed = 0;

                    if ($guest) {
                        $guestallowed = $wpjobportal_config_array['visitor_can_add_resume'];
                    }
                    try {
                        $wpjobportal_visitorcanapply = wpjobportal::$_config->getConfigurationByConfigName('visitor_can_apply_to_job');
                        if($guest && in_array('credits', wpjobportal::$_active_addons) && $wpjobportal_visitorcanapply != 1){
                            $wpjobportal_link = WPJOBPORTALincluder::getJSModel('common')->jsMakeRedirectURL('resume', $wpjobportal_layout, 1);
                            $wpjobportal_linktext = esc_html(__('Login','wp-job-portal'));
                            wpjobportal::$_error_flag_message_for=1;
                            throw new Exception(WPJOBPORTALLayout::setMessageFor(1 , $wpjobportal_link , $wpjobportal_linktext,1));
                        }
                        if ((WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && $wpjobportal_config_array['formresume'] == 1) || ($guestallowed == 1) && in_array('visitorapplyjob', wpjobportal::$_active_addons) || wpjobportal::$_common->wpjp_isadmin()) {
                            wpjobportal::$wpjobportal_data['resumeid'] = WPJOBPORTALrequest::getVar('wpjobportalid');

                            if(is_numeric(wpjobportal::$wpjobportal_data['resumeid'])){
                                if(!wpjobportal::$_common->wpjp_isadmin()){
                                    $wpjobportal_check = WPJOBPORTALincluder::getJSModel('resume')->getIfResumeOwner(wpjobportal::$wpjobportal_data['resumeid']);
                                }
                            }else{
                                $wpjobportal_actionname = "resume";
                                // A visitor's resume is part of applying, which stays open.
                                if(!$guest && !wpjobportal::$_common->wpjp_isadmin() && WPJOBPORTAL_Monetisation::paused()){
                                    wpjobportal::$_error_flag_message_for = 19;
                                    throw new Exception(WPJOBPORTALLayout::setMessageFor(19,null,null,1));
                                }
                                if(in_array('credits',wpjobportal::$_active_addons)){
                                        # Filter Package For Controller
                                    if(WPJOBPORTALincluder::getJSModel('resume')->UserCanAddResume($wpjobportal_uid) == true){
                                        $wpjobportal_data = json_decode(apply_filters('wpjobportal_addons_available_package',false,'resume','resume','canAddResume'));
                                        $wpjobportal_check = $wpjobportal_data->check;
                                    }else{
                                        wpjobportal::$_common->getMessagesForAddMore('Resume');
                                    }
                                        if($wpjobportal_check == true){
                                            if(isset($wpjobportal_data->layout) && $wpjobportal_data->layout == "packageselection" ){
                                                $wpjobportal_layout = $wpjobportal_data->layout;
                                                $wpjobportal_module = 'package';
                                            }
                                       }else{
                                            $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'package', 'wpjobportallt'=>'packages'));
                                            $wpjobportal_linktext = esc_html(__('Buy Package', 'wp-job-portal'));
                                            wpjobportal::$_error_flag = true;
                                            wpjobportal::$_error_flag_message_for=15;
                                            throw new Exception(WPJOBPORTALLayout::setMessageFor(15,$wpjobportal_link,$wpjobportal_linktext,1));
                                       }
                                    }else{
                                        if(WPJOBPORTALincluder::getObjectClass('user')->isguest()){
                                            $wpjobportal_check =  true;
                                        }else{
                                            if(WPJOBPORTALincluder::getJSModel('resume')->canAddResume($wpjobportal_uid) == false){
                                                wpjobportal::$_common->getMessagesForAddMore('Resume');
                                            }else{
                                                $wpjobportal_check =  true;
                                            }
                                        }
                                }
                            }
                            if (wpjobportal::$_common->wpjp_isadmin() || $guestallowed == 1 || $wpjobportal_check == true) {
                                if ($guestallowed == 1) {
                                    if (isset($_SESSION['wp-wpjobportal']) && isset($_SESSION['wp-wpjobportal']['resumeid'])) {
                                        wpjobportal::$wpjobportal_data['resumeid'] = sanitize_key($_SESSION['wp-wpjobportal']['resumeid']);
                                    }
                                }
                                // Security (2.9.2): an existing resume opens in this form only for an
                                // administrator, its owner, or the visitor whose session made it (as Pro's
                                // Multi Resume form does). A signed-in user with no portal role counted as a
                                // "guest" above, so any resume id could be loaded with its contact details.
                                if (isset(wpjobportal::$wpjobportal_data['resumeid']) && is_numeric(wpjobportal::$wpjobportal_data['resumeid']) && (int) wpjobportal::$wpjobportal_data['resumeid'] > 0
                                    && !wpjobportal::$_common->wpjp_isadmin()
                                    && !WPJOBPORTALincluder::getJSModel('resume')->getIfResumeOwner((int) wpjobportal::$wpjobportal_data['resumeid'])) {
                                    wpjobportal::$_error_flag_message = WPJOBPORTALLayout::setMessageFor(10,null,null,1);
                                    wpjobportal::$_error_flag_message_for = 2;
                                    wpjobportal::$_error_flag = true;
                                    break;
                                }
                                // code to make sure the current resume being edidted is not quick apply resume
                                if(isset(wpjobportal::$wpjobportal_data['resumeid']) && is_numeric(wpjobportal::$wpjobportal_data['resumeid'])){
                                    $quick_apply_check = WPJOBPORTALincluder::getJSModel('resume')->checkQuickApply(wpjobportal::$wpjobportal_data['resumeid']);
                                    if($quick_apply_check){// will be true if the resume is quick apply
                                        wpjobportal::$_error_flag_message = WPJOBPORTALLayout::setMessageFor(10,null,null,1);
                                        wpjobportal::$_error_flag_message_for = 2;
                                        wpjobportal::$_error_flag = true;
                                        break;
                                    }
                                }

                                WPJOBPORTALincluder::getJSModel('resume')->getResumeById(wpjobportal::$wpjobportal_data['resumeid']);
                                $wpjobportal_empflag = 1;
                            }elseif(is_numeric(wpjobportal::$wpjobportal_data['resumeid'])){
                                wpjobportal::$_error_flag_message = WPJOBPORTALLayout::setMessageFor(10,null,null,1);
                                wpjobportal::$_error_flag_message_for = 2;
                                wpjobportal::$_error_flag = true;
                                break;
                            }
                        } else {
                            // wpjobportal::$_common->validateEmployerArea();
                            // if(isset($wpjobportal_link) && isset($wpjobportal_linktext)){
                            //     wpjobportal::$_error_flag_message_for_link = $wpjobportal_link;
                            //     wpjobportal::$_error_flag_message_for_link_text = $wpjobportal_linktext;
                            // }
                            if (WPJOBPORTALincluder::getObjectClass('user')->isemployer()) {
                                wpjobportal::$_error_flag_message_for=3;
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(3,null,null,1));

                            } elseif (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
                                $wpjobportal_link = WPJOBPORTALincluder::getJSModel('common')->jsMakeRedirectURL('resume', $wpjobportal_layout, 1);
                                $wpjobportal_linktext = esc_html(__('Login','wp-job-portal'));
                                wpjobportal::$_error_flag_message_for=1;
                                wpjobportal::$_error_flag_message_register_for=1; // register as jobseeker
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(1 , $wpjobportal_link , $wpjobportal_linktext,1));

                            } elseif (wpjobportal::$_common->userBoundToAnotherArea('jobseeker')) {
                            $wpjobportal_bound = wpjobportal::$_common->userBoundToAnotherArea('jobseeker');
                            wpjobportal::$_error_flag_message = $wpjobportal_bound['message'];
                            if (!empty($wpjobportal_bound['link'])) {
                                $wpjobportal_link = $wpjobportal_bound['link'];
                                $wpjobportal_linktext = $wpjobportal_bound['linktext'];
                            }
                        } elseif (!WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser()) {
                                $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'common', 'wpjobportallt'=>'newinwpjobportal', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                                $wpjobportal_linktext = esc_html(__('Select Role','wp-job-portal'));
                                wpjobportal::$_error_flag_message_for=9;
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(9 , $wpjobportal_link , $wpjobportal_linktext,1));

                            }
                            if(isset($wpjobportal_link) && isset($wpjobportal_linktext)){
                                wpjobportal::$_error_flag_message_for_link = $wpjobportal_link;
                                wpjobportal::$_error_flag_message_for_link_text = $wpjobportal_linktext;
                            }
                        }
                    } catch (Exception $wpjobportal_ex) {
                        wpjobportal::$_error_flag = true;
                        wpjobportal::$_error_flag_message = $wpjobportal_ex->getMessage();
                    }
                    break;
                case 'admin_formresume':
                    $wpjobportal_resumeid = WPJOBPORTALrequest::getVar('resumeid');
                    WPJOBPORTALincluder::getJSModel('resume')->getResumebyId($wpjobportal_resumeid);
                    break;
                case 'admin_formresume':
                    wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(3);
                    break;
                /*
                 * 'admin_formresumeuserfield' used to be handled here and is gone.
                 *
                 * It called getResumeUserFields() on the resume model, which does
                 * not define it - and nor does anything else: across Core and the
                 * 41 archived add-ons the name appears only on the line that
                 * called it. There is no admin_formresumeuserfield template
                 * either, in this version or the original, and nothing links to
                 * the layout. So it could never have rendered, and reaching it
                 * would have fataled - after writing an option, which was the
                 * only thing it managed to do.
                 *
                 * Resume user fields are configured through the customfield and
                 * fieldordering modules, which both have real screens.
                 */
                case 'admin_resumequeue':
                    WPJOBPORTAL_Admin_List_UI::approval_queue('resumes');
                    return;
                case 'admin_resumes':
                    // Whoever may open the page (its menu needs the "wpjobportal" capability) gets the
                    // list, as on the Jobs and Companies screens. Administrators only, as before, left a
                    // role with that capability but not manage_options with a fatal error on this screen.
                    // Approving, rejecting and deleting still need an administrator (action policy).
                    if (wpjobportal::$_common->wpjp_isadmin() || current_user_can('wpjobportal')) {
                        WPJOBPORTALincluder::getJSModel('resume')->getAdminResumeList();
                    }
                    break;
                default:
                    return;
            }
            if (WPJOBPORTALincluder::getObjectClass('user')->isemployer() || (('resumes' == $wpjobportal_layout)  || ('resumebycategory' == $wpjobportal_layout)) ) {
                if ($wpjobportal_empflag == 0) {
                    WPJOBPORTALLayout::setMessageFor(5);
                    wpjobportal::$_error_flag = true;
                }
            }
            if(!isset($wpjobportal_module)){
                $wpjobportal_module = (wpjobportal::$_common->wpjp_isadmin()) ? 'page' : 'wpjobportalme';
                $wpjobportal_module = WPJOBPORTALrequest::getVar($wpjobportal_module, null, 'resume');
                $wpjobportal_module = wpjobportalphplib::wpJP_str_replace('wpjobportal_', '', $wpjobportal_module);
                if(is_numeric($wpjobportal_module)){
                    $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'resume');
                }
            }
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_layout, $wpjobportal_module);
        }
    }

    function canaddfile($wpjobportal_layout) {
        // Security (2.9.2, Patchstack 40801): an admin screen only for a user allowed to open the WP Job Portal admin
        // (is_admin() is also true on admin-ajax.php, for visitors too).
        if (strpos((string) $wpjobportal_layout, 'admin_') === 0 && !WPJOBPORTALincluder::current_user_can_see_admin()) {
            return false;
        }
        $wpjobportal_nonce_value = WPJOBPORTALrequest::getVar('wpjobportal_nonce');
        if ( wp_verify_nonce( $wpjobportal_nonce_value, 'wpjobportal_nonce') ) {
            if (isset($_POST['form_request']) && $_POST['form_request'] == 'wpjobportal')
                return false;
            elseif (isset($_GET['action']) && $_GET['action'] == 'wpjobportaltask')
                return false;
            else{
                if(!is_admin() && strpos($wpjobportal_layout, 'admin_') === 0){
                    return false;
                }
                return true;
            }
        }
    }

    function approveQueueResume() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
             die( 'Security check Failed' );
        }
        if(!wpjobportal::$_common->wpjp_isadmin()) return false;
        $wpjobportal_id = WPJOBPORTALrequest::getVar('id');
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('resume')->approveQueueResumeModel($wpjobportal_id);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'resume');
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        $wpjobportal_url = WPJOBPORTAL_Admin_List_UI::return_url("wpjobportal_resume", "admin.php?page=wpjobportal_resume&wpjobportallt=resumequeue");
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    function approveQueueFeatureResume() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
             die( 'Security check Failed' );
        }
        if(!wpjobportal::$_common->wpjp_isadmin()) return false;
        $wpjobportal_id = WPJOBPORTALrequest::getVar('id');
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('resume')->approveQueueFeatureResumeModel($wpjobportal_id);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'resume');
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        $wpjobportal_url = WPJOBPORTAL_Admin_List_UI::return_url("wpjobportal_resume", "admin.php?page=wpjobportal_resume&wpjobportallt=resumequeue");
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    function rejectQueueResume() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
             die( 'Security check Failed' );
        }
        if(!wpjobportal::$_common->wpjp_isadmin()) return false;
        $wpjobportal_id = WPJOBPORTALrequest::getVar('id');
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('resume')->rejectQueueResumeModel($wpjobportal_id);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'resume');
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        $wpjobportal_url = WPJOBPORTAL_Admin_List_UI::return_url("wpjobportal_resume", "admin.php?page=wpjobportal_resume&wpjobportallt=resumequeue");
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    function rejectQueueFeatureResume() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
             die( 'Security check Failed' );
        }
        if(!wpjobportal::$_common->wpjp_isadmin()) return false;
        $wpjobportal_id = WPJOBPORTALrequest::getVar('id');
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('resume')->rejectQueueFeatureResumeModel($wpjobportal_id);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'resume');
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        $wpjobportal_url = WPJOBPORTAL_Admin_List_UI::return_url("wpjobportal_resume", "admin.php?page=wpjobportal_resume&wpjobportallt=resumequeue");
        wp_safe_redirect($wpjobportal_url);
        die();
    }


    function approveQueueAllResumes() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
             die( 'Security check Failed' );
        }
        if(!wpjobportal::$_common->wpjp_isadmin()) return false;
        $wpjobportal_id = WPJOBPORTALrequest::getVar('id');
        $wpjobportal_alltype = WPJOBPORTALrequest::getVar('objid');
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('resume')->approveQueueAllResumesModel($wpjobportal_id, $wpjobportal_alltype);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'resume');
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        $wpjobportal_url = WPJOBPORTAL_Admin_List_UI::return_url("wpjobportal_resume", "admin.php?page=wpjobportal_resume&wpjobportallt=resumequeue");
        WPJOBPORTALincluder::getJSModel('emailtemplate')->sendMail(3, 2, $wpjobportal_id); // 3 for resume,2 for Approve resume
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    function rejectQueueAllResumes() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
             die( 'Security check Failed' );
        }
        if(!wpjobportal::$_common->wpjp_isadmin()) return false;
        $wpjobportal_id = WPJOBPORTALrequest::getVar('id');
        $wpjobportal_alltype = WPJOBPORTALrequest::getVar('objid');
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('resume')->rejectQueueAllResumesModel($wpjobportal_id, $wpjobportal_alltype);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'resume');
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        $wpjobportal_url = WPJOBPORTAL_Admin_List_UI::return_url("wpjobportal_resume", "admin.php?page=wpjobportal_resume&wpjobportallt=resumequeue");
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    /* STRAT EXPORT RESUMES */

    /**
     * Bulk actions from the Resumes list: approve or reject waiting resumes,
     * delete (optionally with everything about them, today's Enforce Delete).
     */
    function bulkresumes() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
             die( 'Security check Failed' );
        }
        if (!current_user_can('manage_options')) {
            die( 'Not Allowed!' );
        }
        $wpjobportal_ids = array_values(array_filter(array_map('absint', (array) WPJOBPORTALrequest::getVar('wpjobportal-cb'))));
        $wpjobportal_op = sanitize_key((string) WPJOBPORTALrequest::getVar('bulkop'));
        $wpjobportal_model = WPJOBPORTALincluder::getJSModel('resume');
        switch ($wpjobportal_op) {
            case 'approve':
            case 'reject':
                $wpjobportal_done = $wpjobportal_model->setWaitingResumesStatus($wpjobportal_ids, $wpjobportal_op === 'approve');
                $wpjobportal_text = ($wpjobportal_op === 'approve')
                    /* translators: 1: resumes changed, 2: resumes selected */
                    ? __('%1$d of %2$d resumes approved (only resumes waiting for approval change).', 'wp-job-portal')
                    /* translators: 1: resumes changed, 2: resumes selected */
                    : __('%1$d of %2$d resumes rejected (only resumes waiting for approval change).', 'wp-job-portal');
                WPJOBPORTALMessages::setLayoutMessage(sprintf($wpjobportal_text, $wpjobportal_done, count($wpjobportal_ids)), $wpjobportal_done ? 'updated' : 'error', $this->_msgkey);
                break;
            case 'delete':
                if (WPJOBPORTALrequest::getVar('deleteall') === '1') {
                    $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
                    $wpjobportal_result = WPJOBPORTAL_DELETED;
                    foreach ($wpjobportal_ids as $wpjobportal_id) {
                        $wpjobportal_one = $wpjobportal_model->resumeEnforceDelete($wpjobportal_id, $wpjobportal_uid);
                        if ($wpjobportal_one != WPJOBPORTAL_DELETED) {
                            $wpjobportal_result = $wpjobportal_one;
                        }
                    }
                } else {
                    $wpjobportal_result = $wpjobportal_model->deleteResume($wpjobportal_ids);
                }
                $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'resume');
                WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'], $this->_msgkey);
                break;
        }
        wp_safe_redirect(WPJOBPORTAL_Admin_List_UI::return_url("wpjobportal_resume", "admin.php?page=wpjobportal_resume"));
        die();
    }

    function resumeenforcedelete() {
        if(!wpjobportal::$_common->wpjp_isadmin()) return false;
        // $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        // if (! wp_verify_nonce( $wpjobportal_nonce, 'delete-resume') ) {
        //      die( 'Security check Failed' );
        // }
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
             die( 'Security check Failed' );
        }
        $wpjobportal_resumeid = WPJOBPORTALrequest::getVar('resumeid');
        $callfrom = WPJOBPORTALrequest::getVar('callfrom');
        $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('resume')->resumeEnforceDelete($wpjobportal_resumeid, $wpjobportal_uid);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'resume');
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);

        if ($callfrom == 1) {
            $wpjobportal_url = esc_url_raw(admin_url("admin.php?page=wpjobportal_resume&wpjobportallt=resumes"));
        } else {
            $wpjobportal_url = WPJOBPORTAL_Admin_List_UI::return_url("wpjobportal_resume", "admin.php?page=wpjobportal_resume&wpjobportallt=resumequeue");
        }
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    // function empappreject() {
    //     $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
    //     if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
    //          die( 'Security check Failed' );
    //     }
    //     $wpjobportal_appid = WPJOBPORTALrequest::getVar('resumeid');
    //     $wpjobportal_result = WPJOBPORTALincluder::getJSModel('resume')->empappReject($wpjobportal_appid);
    //     $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'resume');
    //     WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
    //     wp_safe_redirect(esc_url_raw(admin_url("admin.php?page=wpjobportal_resume&wpjobportallt=resumequeue")));
    //     die();
    // }


    function saveresume() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
             die( 'Security check Failed' );
        }
        try{
            //requesting parameters
            $mresume = WPJOBPORTALincluder::getJSModel('resume');
            $wpjobportal_data = WPJOBPORTALrequest::get('post');
            if (!isset($wpjobportal_data['sec_1']['searchable'])) {
                $wpjobportal_data['sec_1']['searchable'] = 0;
            }
            $wpjobportal_resumeid = (int) $wpjobportal_data['id'];
            $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();

            $wpjobportal_isnew = !$wpjobportal_resumeid;
            if(!wpjobportal::$_common->wpjp_isadmin() && !WPJOBPORTALincluder::getObjectClass('user')->isguest()){
                if($wpjobportal_isnew && !$mresume->checkAlreadyadd($wpjobportal_uid)){
                    throw new Exception(WPJOBPORTAL_SAVE_ERROR, WPJOBPORTAL_RESUME);
                }
            }
            $wpjobportal_resumeid = $mresume->storeResume($wpjobportal_data);
            if(!$wpjobportal_resumeid){
                throw new Exception(WPJOBPORTAL_SAVE_ERROR, WPJOBPORTAL_RESUME);
            }

            $wpjobportal_msg = WPJOBPORTALMessages::getMessage(WPJOBPORTAL_SAVED, WPJOBPORTAL_RESUME);
            WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
            $redirecturl = wpjobportal::wpjobportal_redirectUrl('resume.success',isset(wpjobportal::$_data['id']) ? wpjobportal::$_data['id'] : '');
            // W-4: added from a job's apply form - back to that job
            $wpjobportal_job_return = WPJOBPORTAL_Seeker_Start::return_url_after_resume(isset(wpjobportal::$_data['id']) ? wpjobportal::$_data['id'] : 0, $wpjobportal_isnew);
            if ($wpjobportal_job_return !== '') {
                $redirecturl = $wpjobportal_job_return;
            }

            // visitor add resume redirect configuration not implimented
            if(WPJOBPORTALincluder::getObjectClass('user')->isguest()){
                $wpjobportal_pageid = WPJOBPORTALincluder::getJSModel('configuration')->getConfigurationByConfigName('visitor_add_resume_redirect_page');
                if(isset($wpjobportal_pageid) && $wpjobportal_pageid > 0 && get_post_status($wpjobportal_pageid) == 'publish'){ // a page that is not there, or not published, is the same as none
                    $redirecturl = get_the_permalink($wpjobportal_pageid);
                }else{
                    $redirecturl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobseeker', 'wpjobportallt'=>'controlpanel',"wpjobportalpageid"=>wpjobportal::wpjobportal_getPageid()));
                }
            }

        }catch(Exception $wpjobportal_ex){
            $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_ex->getMessage(), $wpjobportal_ex->getCode());
            WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
            $redirecturl = WPJOBPORTAL_Seeker_Start::keep_return(wpjobportal::wpjobportal_redirectUrl('resume.fail'));
        }
        wp_safe_redirect($redirecturl);
        die();
    }

    function removeresume() {
        // $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        // if (! wp_verify_nonce( $wpjobportal_nonce, 'delete-resume') ) {
        //      die( 'Security check Failed' );
        // }
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
             die( 'Security check Failed' );
        }
        $wpjobportal_data = WPJOBPORTALrequest::get('post');
        $wpjobportal_resumeid = WPJOBPORTALrequest::getVar('wpjobportal-cb');
        if (!isset($wpjobportal_data['callfrom'])) {
            $wpjobportal_data['callfrom'] = $callfrom = WPJOBPORTALrequest::getVar('callfrom');
        }
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('resume')->deleteResume($wpjobportal_resumeid);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'resume');
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        if (wpjobportal::$_common->wpjp_isadmin()) {
            if ($wpjobportal_data['callfrom'] == 1) {
                $wpjobportal_url = esc_url_raw(admin_url("admin.php?page=wpjobportal_resume&wpjobportallt=resumes"));
            } elseif ($wpjobportal_data['callfrom'] == 2) {
                $wpjobportal_url = WPJOBPORTAL_Admin_List_UI::return_url("wpjobportal_resume", "admin.php?page=wpjobportal_resume&wpjobportallt=resumequeue");
            }
        } else {
            if (in_array('multiresume',wpjobportal::$_active_addons)) {
                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'multiresume', 'wpjobportallt'=>'myresumes', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
            } else {
                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'myresumes', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
            }
        }
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    function getallresumefiles() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        $wpjobportal_resumeid = WPJOBPORTALrequest::getVar('resumeid');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce'.$wpjobportal_resumeid) ) {
             die( 'Security check Failed' );
        }
        if (!WPJOBPORTAL_Authorization_Service::can_download_resume_archive($wpjobportal_resumeid)) {
            wp_die(
                esc_html__('You are not allowed to download files for this resume.', 'wp-job-portal'),
                esc_html__('Access denied', 'wp-job-portal'),
                array('response' => 403)
            );
        }
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('resume')->getAllResumeFiles();
        if ($wpjobportal_result === false) {
            wp_die(
                esc_html__('No downloadable resume files are available.', 'wp-job-portal'),
                esc_html__('File not found', 'wp-job-portal'),
                array('response' => 404)
            );
        }
    }

    function getresumefiledownloadbyid() {
        $fileid = WPJOBPORTALrequest::getVar('wpjobportalid');
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce'.$fileid) ) {
             die( 'Security check Failed' );
        }
        if (!WPJOBPORTAL_Authorization_Service::can_download_resume_file($fileid)) {
            wp_die(
                esc_html__('You are not allowed to download this resume file.', 'wp-job-portal'),
                esc_html__('Access denied', 'wp-job-portal'),
                array('response' => 403)
            );
        }
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('resume')->getResumeFileDownloadById($fileid);
        if ($wpjobportal_result === false) {
            wp_die(
                esc_html__('The requested resume file is not available.', 'wp-job-portal'),
                esc_html__('File not found', 'wp-job-portal'),
                array('response' => 404)
            );
        }
    }

    function addviewresumedetail() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_resume_nonce') ) {
             die( 'Security check Failed' );
        }
        // $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        // if (! wp_verify_nonce( $wpjobportal_nonce, 'resume-view') ) {
        //     die( 'Security check Failed' );
        // }
        $wpjobportal_id = WPJOBPORTALrequest::getVar('wpjobportalid');
        $wpjobportal_pageid = WPJOBPORTALrequest::getVar('wpjobportal_pageid');
        $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
        WPJOBPORTALincluder::getJSModel('resume')->addViewContactDetail($wpjobportal_id, $wpjobportal_uid);
        $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'viewresume','wpjobportalid'=>$wpjobportal_id, 'wpjobportalpageid'=>$wpjobportal_pageid));
        wp_safe_redirect($wpjobportal_url);
        die();
    }
}

if (apply_filters('wpjobportal_boot_controller_on_include', true, 'resume')) {
    $WPJOBPORTALResumeController = new WPJOBPORTALResumeController();
}
?>
