<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALquickapplyController {

    private $_msgkey;

    function __construct() {
        self::handleRequest();
        $this->_msgkey = WPJOBPORTALincluder::getJSModel('job')->getMessagekey();
    }

    function handleRequest() {
        $wpjobportal_layout = WPJOBPORTALrequest::getLayout('wpjobportallt', null, 'job');
        if (self::canaddfile($wpjobportal_layout)) {
            return;// this module does not have any layout at the moment
            $wpjobportal_module = (wpjobportal::$_common->wpjp_isadmin()) ? 'page' : 'wpjobportalme';
            $wpjobportal_module = WPJOBPORTALrequest::getVar($wpjobportal_module, null, 'job');
            $wpjobportal_module = wpjobportalphplib::wpJP_str_replace('wpjobportal_', '', $wpjobportal_module);
            WPJOBPORTALincluder::include_file($wpjobportal_layout, $wpjobportal_module);
        }
    }

    function canaddfile($wpjobportal_layout) {
        // Security (2.9.2, Patchstack 40801): an admin screen only for a user allowed to open the WP Job Portal admin
        // (is_admin() is also true on admin-ajax.php, for visitors too).
        if (strpos((string) $wpjobportal_layout, 'admin_') === 0 && !WPJOBPORTALincluder::current_user_can_see_admin()) {
            return false;
        }
        if (WPJOBPORTALrequest::getVar('form_request', 'post', '') == 'wpjobportal')
            return false;
        elseif (WPJOBPORTALrequest::getVar('action', 'get', '') == 'wpjobportaltask')
            return false;
        else{
                if(!is_admin() && strpos($wpjobportal_layout, 'admin_') === 0){
                    return false;
                }
                return true;
            }
    }

    function addtoquickapply() {

        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if(! wp_verify_nonce( $wpjobportal_nonce, 'copy-job')) {
            die( 'Security check Failed' );
        }
        $wpjobportal_id = WPJOBPORTALrequest::getVar('wpjobportalid');
        $wpjobportal_action = "job";
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('quickapply')->quickapply($wpjobportal_id,$wpjobportal_action);

        if($wpjobportal_result == WPJOBPORTAL_SAVED){
           //WPJOBPORTALmessages::setLayoutMessage(__('Job Copied Successfully', 'wp-job-portal'),'updated',$this->_msgkey);
        }else{
            WPJOBPORTALmessages::setLayoutMessage(__("There was some problem performing action",'wp-job-portal'),'error',$this->_msgkey);
        }
        if(wpjobportal::$_common->wpjp_isadmin()){
            $wpjobportal_url = admin_url("admin.php?page=wpjobportal_job&wpjobportal=jobs");
        }else{
            $wpjobportal_url = array('wpjobportalme'=>'job','wpjobportallt'=>'myjobs');
            $wpjobportal_url = wpjobportal::wpjobportal_makeUrl($wpjobportal_url);
        }
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    function quickapplyonjob() {

        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if(! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_quick_apply_nonce')) {
            die( 'Security check Failed' );
        }

        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('quickapply')->quickApplyOnJob();
        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');
        $page_id = WPJOBPORTALrequest::getVar('wpjobportalpageid');
        if($wpjobportal_result == WPJOBPORTAL_SAVED){
           WPJOBPORTALmessages::setLayoutMessage(__('Your application has been sent.','wp-job-portal'),'updated','job'); // 2.9.4 (audit F8)
        }elseif($wpjobportal_result !== false){ // false: refused, and the model has already said why (one message, not two)
            WPJOBPORTALmessages::setLayoutMessage(__('Your application could not be sent. Please try again.','wp-job-portal'),'error','job');
        }

        $wpjobportal_url = array('wpjobportalme'=>'job','wpjobportallt'=>'viewjob','wpjobportalid'=>$wpjobportal_jobid,'wpjobportalpageid'=>$page_id);
        $wpjobportal_url = wpjobportal::wpjobportal_makeUrl($wpjobportal_url);

        wp_safe_redirect(esc_url_raw($wpjobportal_url));
        die();
    }

}

$WPJOBPORTALquickapplyController = new WPJOBPORTALquickapplyController();
?>
