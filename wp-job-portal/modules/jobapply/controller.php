<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALJobapplyController {

    private $_msgkey;

    function __construct() {

        self::handleRequest();

        $this->_msgkey = WPJOBPORTALincluder::getJSModel('jobapply')->getMessagekey();
    }

    function handleRequest() {
        // Admin opened without a layout (admin.php?page=wpjobportal_jobapply): the old default
        // "appliedresumes" has no admin template any more and drew an empty page → show Applications.
        $wpjobportal_layout = WPJOBPORTALrequest::getLayout('wpjobportallt', null, is_admin() && !wp_doing_ajax() ? 'applications' : 'appliedresumes');
        if (self::canaddfile($wpjobportal_layout)) {
            switch ($wpjobportal_layout) {
                case 'admin_appliedresumes':
                    WPJOBPORTALincluder::getJSModel('jobapply')->getAppliedResume();
                    break;
                case 'admin_applications':
                    WPJOBPORTALincluder::getJSModel('jobapply')->getAdminApplicationList();
                    break;
                case 'myappliedjobs':
                    try {
                        $conflag = wpjobportal::$_config->getConfigurationByConfigName('myappliedjobs');
                        if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()) {
                            $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
                            WPJOBPORTALincluder::getJSModel('jobapply')->getMyAppliedJobs($wpjobportal_uid);
                            // to handle jobseeker left menu data
                            WPJOBPORTALincluder::getJSModel('jobseeker')->getResumeInfoForJobSeekerLeftMenu($wpjobportal_uid);
                        } else {
                            if (WPJOBPORTALincluder::getObjectClass('user')->isemployer()) {
                                wpjobportal::$_error_flag_message_for=3;
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(3,null,null,1));

                            } elseif (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
                                $wpjobportal_link = wpjobportal::$_common->jsMakeRedirectURL('jobapply', $wpjobportal_layout, 1);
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
                                $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'common', 'wpjobportallt'=>'newinwpjobportal'));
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
                        if(isset($wpjobportal_link) && isset($wpjobportal_linktext) && wpjobportal::$wpjobportal_theme_chk == 1){
                            wpjobportal::$_error_flag_message_for_link=$wpjobportal_link;
                            wpjobportal::$_error_flag_message_for_link_text=$wpjobportal_linktext;
                        }


                    }

                    break;
                case 'jobappliedresume':
                case 'admin_jobappliedresume':
                    try {
                        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');
                        $wpjobportal_extension_access = (bool) apply_filters(
                            'wpjobportal_job_applied_resume_extension_access',
                            false,
                            absint($wpjobportal_jobid),
                            get_current_user_id()
                        );
                        if (WPJOBPORTALincluder::getObjectClass('user')->isemployer() || wpjobportal::$_common->wpjp_isadmin() || $wpjobportal_extension_access) {
                            $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
                            // The admin list opens on every stage (0); the site's opens on the inbox.
                            $wpjobportal_tab_action = WPJOBPORTALrequest::getVar('ta', null, is_admin() ? 0 : 1);
                            /*
                             * This screen is the applications for one job, and every
                             * line of it - the tab counts, the filters, the list -
                             * reads what the model loads. Reached without a job, or
                             * with one that is not there, the model loads nothing and
                             * says so by returning false; the screen used to draw
                             * itself anyway and fill the page with notices about the
                             * job that was not named.
                             */
                            // Another employer's job: the list stayed empty, but the page still showed its
                            // view count, applicant count and tab counts. Refused as if it were not there.
                            if (!wpjobportal::$_common->wpjp_isadmin() && !$wpjobportal_extension_access) {
                                $wpjobportal_job_owner = wpjobportaldb::get_var(wpjobportal::$_db->prepare("SELECT uid FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` WHERE id = %d", absint($wpjobportal_jobid)));
                                if ($wpjobportal_job_owner === null || (int) $wpjobportal_job_owner !== (int) $wpjobportal_uid) {
                                    wpjobportal::$_error_flag_message_for = 6;
                                    throw new Exception(WPJOBPORTALLayout::setMessageFor(6, null, null, 1));
                                }
                            }
                            $wpjobportal_applications = WPJOBPORTALincluder::getJSModel('jobapply')->getJobAppliedResume($wpjobportal_tab_action, $wpjobportal_jobid, $wpjobportal_uid);
                            if ($wpjobportal_applications === false) {
                                wpjobportal::$_error_flag_message_for = 6;
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(6, null, null, 1));
                            }
                            wpjobportal::$_data['jobid'] = $wpjobportal_jobid;
                            wpjobportal::$_data['tab_action_value'] = $wpjobportal_tab_action;
                        } else {
                            if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()) {
                                wpjobportal::$_error_flag_message_for=2;
                                throw new Exception(WPJOBPORTALLayout::setMessageFor(2,null,null,1));

                            } elseif (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
                                $wpjobportal_link = wpjobportal::$_common->jsMakeRedirectURL('jobapply', $wpjobportal_layout, 1);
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
                                $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'common', 'wpjobportallt'=>'newinwpjobportal'));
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
                        if(isset($wpjobportal_link) && isset($wpjobportal_linktext) && wpjobportal::$wpjobportal_theme_chk == 1){
                            wpjobportal::$_error_flag_message_for_link=$wpjobportal_link;
                            wpjobportal::$_error_flag_message_for_link_text=$wpjobportal_linktext;
                        }
                    }
                    break;
                default:
                    return;
            }
            $wpjobportal_module = (wpjobportal::$_common->wpjp_isadmin()) ? 'page' : 'wpjobportalme';
            $wpjobportal_module = WPJOBPORTALrequest::getVar($wpjobportal_module, null, 'jobapply');
            $wpjobportal_module = wpjobportalphplib::wpJP_str_replace('wpjobportal_', '', $wpjobportal_module);
            if(is_numeric($wpjobportal_module)){
                $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'jobapply');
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


    function jobapplyasvisitor() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_job_apply_nonce') ) {
             die( 'Security check Failed' );
        }
        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('wpjobportalid-jobid');
        if (!is_numeric($wpjobportal_jobid)) { // redirect to jobs page if id is not numeric
            if (wpjobportal::$wpjobportal_theme_chk == 1) {
                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs'));
            } else {
                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs'));
            }
        } elseif (($wpjobportal_refusal = WPJOBPORTALincluder::getJSModel('jobapply')->getJobApplyRefusal($wpjobportal_jobid)) != '') {
            // Don't send a visitor off to write a resume for a job that won't take it.
            WPJOBPORTALmessages::setLayoutMessage($wpjobportal_refusal, 'error', 'job');
            $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'viewjob', 'wpjobportalid'=>$wpjobportal_jobid));
        } else {
            wpjobportalphplib::wpJP_setcookie('wpjobportal_apply_visitor' , $wpjobportal_jobid , 0 , COOKIEPATH);
            if ( SITECOOKIEPATH != COOKIEPATH ){
                wpjobportalphplib::wpJP_setcookie('wpjobportal_apply_visitor' , $wpjobportal_jobid , 0 , SITECOOKIEPATH);
            }
            if (in_array('multiresume',wpjobportal::$_active_addons)) {
                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'multiresume', 'wpjobportallt'=>'addresume'));
            } else {
                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'addresume'));
            }
        }
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    function applyonjob() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if(! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_job_apply_nonce')) {
            die( 'Security check Failed' );
        }

        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('jobapply')->applyOnJob();
        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');
        $page_id = WPJOBPORTALrequest::getVar('wpjobportalpageid');
        if($wpjobportal_result === false){
            // Refused, and the model has already said why (e.g. Incorrect Captcha code).
        }elseif($wpjobportal_result === 2){
            // 2.9.4 review: already applied (the quick apply form's "My Resume" choice); it read "sent".
            WPJOBPORTALmessages::setLayoutMessage(__('You have already applied on this job.','wp-job-portal'),'error','job');
        }elseif($wpjobportal_result == WPJOBPORTAL_SAVE_ERROR){
            WPJOBPORTALmessages::setLayoutMessage(__('Your application could not be sent. Please try again.','wp-job-portal'),'error','job'); // 2.9.4 (audit F8)
        }elseif($wpjobportal_result == 3){
            WPJOBPORTALmessages::setLayoutMessage(__("Make Payment To Complete The Job Apply",'wp-job-portal'),'updated','job');
        }else{
            WPJOBPORTALmessages::setLayoutMessage(__('Your application has been sent.','wp-job-portal'),'updated','job'); // 2.9.4 (audit F8)
        }

        $wpjobportal_url = array('wpjobportalme'=>'job','wpjobportallt'=>'viewjob','wpjobportalid'=>$wpjobportal_jobid,'wpjobportalpageid'=>$page_id);
        $wpjobportal_url = wpjobportal::wpjobportal_makeUrl($wpjobportal_url);
        if(in_array('credits', wpjobportal::$_active_addons)){ // check for credit system
            $wpjobportal_subtype = wpjobportal::$_config->getConfigValue('submission_type');
            if( $wpjobportal_subtype == 2 ){ // per listing mode is on
                $wpjobportal_selected_payment_method = WPJOBPORTALrequest::getVar('selected_payment_method');
                if(isset(wpjobportal::$_data['job_apply_id'])){
                    $wpjobportal_id = wpjobportal::$_data['job_apply_id'];
                    $wpjobportal_paymentconfig = wpjobportal::$_wpjppaymentconfig->getPaymentConfigFor('paypal,stripe,woocommerce',true);
                    if($wpjobportal_selected_payment_method == 1 || $wpjobportal_selected_payment_method == 3){
                        // PayPal and Stripe both check out from the pay screen. The PayPal
                        // task this used to name no longer exists, so the button went nowhere.
                        $wpjobportal_url =  wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'purchasehistory','wpjobportallt'=>'payjobapply','wpjobportalid'=>$wpjobportal_jobid,'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                    }elseif($wpjobportal_selected_payment_method == 2) {
                        $wpjobportal_url =  wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'purchase','action'=>'wpjobportaltask','task'=>'woocommedeptrceorder','wpjobportalid'=>'job_jobapply_price_perlisting','wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid(),'moduleid'=>$wpjobportal_id));
                    }elseif($wpjobportal_selected_payment_method == 3) {
                        //$wpjobportal_url =  wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'purchase','action'=>'wpjobportaltask','task'=>'woocommedeptrceorder','wpjobportalid'=>'job_jobapply_price_perlisting','wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid(),'moduleid'=>$wpjobportal_id));
                        $wpjobportal_url =  wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'purchasehistory','wpjobportallt'=>'payjobapply','wpjobportalid'=>$wpjobportal_jobid,'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                    }
                }
            }
        }
        // echo var_dump($wpjobportal_url);
        // die(' in job apply controller apply function ');

        wp_safe_redirect(esc_url_raw($wpjobportal_url));
        die();
    }

}

$WPJOBPORTALJobapplyController = new WPJOBPORTALJobapplyController();
?>
