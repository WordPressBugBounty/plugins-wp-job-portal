<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALUserController {

    private $_msgkey;

    function __construct() {

        self::handleRequest();

        $this->_msgkey = WPJOBPORTALincluder::getJSModel('user')->getMessagekey();
    }

    function handleRequest() {
        $wpjobportal_layout = WPJOBPORTALrequest::getLayout('wpjobportallt', null, 'users');
        if (self::canaddfile($wpjobportal_layout)) {
            switch ($wpjobportal_layout) {
                case 'admin_users':
                    WPJOBPORTALincluder::getJSModel('user')->getAdminUserList();
                    break;
                case 'admin_changerole':
                    $wpjobportal_id = WPJOBPORTALrequest::getVar('wpjobportalid');
                    WPJOBPORTALincluder::getJSModel('user')->getChangeRolebyId($wpjobportal_id);
                    break;
                case 'admin_userdetail':
                    $wpjobportal_id = WPJOBPORTALrequest::getVar('id');
                    WPJOBPORTALincluder::getJSModel('user')->getUserData($wpjobportal_id);
                    break;
                /*
                 * 'admin_userstate_companies' used to be handled here and is gone.
                 *
                 * It called getUserStatsCompanies() on the user model, which does
                 * not define it - and nor does anything else, in this version or
                 * the original distribution. There is no template for the layout
                 * and nothing routes to it, so it could never have rendered and
                 * reaching it would have fataled.
                 *
                 * Per-user statistics are served by the my-stats screens, which
                 * have real models and templates behind them.
                 */
                case 'formprofile':
                    if( WPJOBPORTALincluder::getObjectClass('user')->isguest() ){
                        $wpjobportal_link = WPJOBPORTALincluder::getJSModel('common')->jsMakeRedirectURL('employer', $wpjobportal_layout, 1);
                        $wpjobportal_linktext = esc_html(__('Login','wp-job-portal'));
                        wpjobportal::$_error_flag_message_for = 1;
                        wpjobportal::$_error_flag_message = WPJOBPORTALLayout::setMessageFor(1 , $wpjobportal_link , $wpjobportal_linktext,1);
                        // wpjobportal::$_error_flag_message = WPJOBPORTAL_GUEST;
                    }elseif( !WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser() ){
                        // a WordPress account with no portal role yet has no profile to edit
                        $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'common', 'wpjobportallt'=>'newinwpjobportal', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));
                        $wpjobportal_linktext = esc_html(__('Select Role','wp-job-portal'));
                        wpjobportal::$_error_flag_message_for = 1;
                        wpjobportal::$_error_flag_message = WPJOBPORTALLayout::setMessageFor(9 , $wpjobportal_link , $wpjobportal_linktext,1);
                    }else{
                        $wpjobportal_id = WPJOBPORTALincluder::getObjectClass('user')->uid();
                        WPJOBPORTALincluder::getJSModel('user')->getUserForForm($wpjobportal_id);
                    }
                    break;
                case 'regemployer':
                case 'regjobseeker':
                case 'userregister':
                    $wpjobportal_allow_reg_as_emp = wpjobportal::$_config->getConfigurationByConfigName('showemployerlink');
                    $cpfrom = 0;
                    if($wpjobportal_layout!="userregister"){
                        if ($wpjobportal_layout == 'regemployer') {
                            if ($wpjobportal_allow_reg_as_emp == 1) {
                                $cpfrom = 1;
                            } else {
                                $cpfrom = 2;
                            }
                        } else {
                            $cpfrom = 2;
                        }
                        // $_SESSION['js_cpfrom'] = $cpfrom;
                        $wpjobportal_layout = 'userregister';
                    }

                    $wpjobportal_layout = 'userregister';
                    if($cpfrom != 0){
                        // $_SESSION['js_cpfrom'] = $cpfrom;
                    }

                    break;
                case 'admin_assignrole': // to avoid default case
                    break;
                default:
                    return;
            }
            $wpjobportal_module = (wpjobportal::$_common->wpjp_isadmin()) ? 'page' : 'wpjobportalme';
            $wpjobportal_module = WPJOBPORTALrequest::getVar($wpjobportal_module, null, 'user');
            $wpjobportal_module = wpjobportalphplib::wpJP_str_replace('wpjobportal_', '', $wpjobportal_module);
            if(is_numeric($wpjobportal_module)){
                $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'user');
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

    function saveuserrole() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_user_nonce') ) {
             die( 'Security check Failed' );
        }
        if(!wpjobportal::$_common->wpjp_isadmin())
            return false;
        $wpjobportal_data = WPJOBPORTALrequest::get('post');
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('user')->storeUserRole($wpjobportal_data);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'userrole');
        $wpjobportal_url = esc_url_raw(admin_url("admin.php?page=wpjobportal_user&wpjobportallt=users"));
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        wp_safe_redirect($wpjobportal_url);
        die();
    }

     function saveuser() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_user_nonce') ) {
             die( 'Security check Failed' );
        }

        $wpjobportal_data = WPJOBPORTALrequest::get('post');
        if( !wpjobportal::$_common->wpjp_isadmin() ){
            $wpjobportal_data['id'] = WPJOBPORTALincluder::getObjectClass('user')->uid();
        }
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('user')->storeUser($wpjobportal_data);
        if( wpjobportal::$_common->wpjp_isadmin() ){
            $wpjobportal_msg = WPJOBPORTALmessages::getMessage($wpjobportal_result, 'user');
            WPJOBPORTALmessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
            $wpjobportal_url = esc_url_raw(admin_url("admin.php?page=wpjobportal_user&wpjobportallt=users"));
        }else{
            if (WPJOBPORTALincluder::getObjectClass('user')->isemployer()) {
                $wpjobportal_userrole = 1;
                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'employer', 'wpjobportallt'=>'controlpanel',"wpjobportalpageid"=>wpjobportal::wpjobportal_getPageid()));
                $wpjobportal_usermsgrole = "employer";
            } elseif (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()) {
                $wpjobportal_userrole = 2;
                $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobseeker', 'wpjobportallt'=>'controlpanel',"wpjobportalpageid"=>wpjobportal::wpjobportal_getPageid()));
                $wpjobportal_usermsgrole = "jobseeker";
            }
            $wpjobportal_msg = WPJOBPORTALmessages::getMessage($wpjobportal_result, $wpjobportal_usermsgrole);
            WPJOBPORTALmessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],WPJOBPORTALincluder::getJSModel($wpjobportal_usermsgrole)->getMessagekey());
        }
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    function assignuserrole() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_user_nonce') ) {
             die( 'Security check Failed' );
        }
        if (!current_user_can('manage_options')) { //only admin can change it.
            return false;
        }
        $wpjobportal_data = WPJOBPORTALrequest::get('post');
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('user')->assignUserRole($wpjobportal_data);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'userrole');
        $wpjobportal_url = esc_url_raw(admin_url("admin.php?page=wpjobportal_user&wpjobportallt=users"));
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    function changeuserstatus() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_user_nonce') ) {
             die( 'Security check Failed' );
        }
        if (!current_user_can('manage_options')) { //only admin can change it.
            return false;
        }
        $wpjobportal_userid = WPJOBPORTALrequest::getVar('wpjobportalid');
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('user')->changeUserStatus($wpjobportal_userid);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'user');
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        $wpjobportal_detail = WPJOBPORTALrequest::getVar('detail');
        if($wpjobportal_detail == 1){
            $wpjobportal_url = esc_url_raw(admin_url('admin.php?page=wpjobportal_user&wpjobportallt=userdetail&id='.esc_attr($wpjobportal_userid)));
        }else{
            $wpjobportal_url = WPJOBPORTAL_Admin_List_UI::return_url('wpjobportal_user', 'admin.php?page=wpjobportal_user&wpjobportallt=users');
        }
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    function deleteuser() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_user_nonce') ) {
             die( 'Security check Failed' );
        }
        if (!current_user_can('manage_options')) { //only admin can change it.
            return false;
        }
        $wpjobportal_userid = WPJOBPORTALrequest::getVar('wpjobportalid');
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('user')->deleteUser($wpjobportal_userid);
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'user');
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        $wpjobportal_url = WPJOBPORTAL_Admin_List_UI::return_url('wpjobportal_user', 'admin.php?page=wpjobportal_user&wpjobportallt=users');
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    function enforcedeleteuser() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_user_nonce') ) {
             die( 'Security check Failed' );
        }
        if (!current_user_can('manage_options')) { //only admin can change it.
            return false;
        }
        $wpjobportal_userid = WPJOBPORTALrequest::getVar('wpjobportalid');
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('user')->enforceDeleteUser($wpjobportal_userid);
        //var_dump($wpjobportal_result); die();
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, 'user');
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        $wpjobportal_url = WPJOBPORTAL_Admin_List_UI::return_url('wpjobportal_user', 'admin.php?page=wpjobportal_user&wpjobportallt=users');
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    /**
     * Bulk actions from the Users list: enable, disable, delete (optionally
     * with everything the person owns, today's Enforce Delete). The admin's
     * own account is never disabled or deleted from here.
     */
    function bulkusers() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_user_nonce') ) {
             die( 'Security check Failed' );
        }
        if (!current_user_can('manage_options')) {
            die( 'Not Allowed!' );
        }
        $wpjobportal_ids = array_values(array_filter(array_map('absint', (array) WPJOBPORTALrequest::getVar('wpjobportal-cb'))));
        $wpjobportal_op = sanitize_key((string) WPJOBPORTALrequest::getVar('bulkop'));
        $wpjobportal_model = WPJOBPORTALincluder::getJSModel('user');
        switch ($wpjobportal_op) {
            case 'enable':
            case 'disable':
                $wpjobportal_done = $wpjobportal_model->setUsersStatus($wpjobportal_ids, $wpjobportal_op === 'enable');
                $wpjobportal_text = ($wpjobportal_op === 'enable')
                    /* translators: 1: users changed, 2: users selected */
                    ? __('%1$d of %2$d users enabled (users already enabled stay as they are).', 'wp-job-portal')
                    /* translators: 1: users changed, 2: users selected */
                    : __('%1$d of %2$d users disabled (users already disabled, and your own account, stay as they are).', 'wp-job-portal');
                WPJOBPORTALMessages::setLayoutMessage(sprintf($wpjobportal_text, $wpjobportal_done, count($wpjobportal_ids)), $wpjobportal_done ? 'updated' : 'error', $this->_msgkey);
                break;
            case 'delete':
                $wpjobportal_self = (int) $wpjobportal_model->getUserIDByWPUid(get_current_user_id());
                $wpjobportal_all = WPJOBPORTALrequest::getVar('deleteall') === '1';
                $wpjobportal_done = 0;
                foreach ($wpjobportal_ids as $wpjobportal_id) {
                    if ($wpjobportal_id === $wpjobportal_self) {
                        continue;
                    }
                    $wpjobportal_result = $wpjobportal_all ? $wpjobportal_model->enforceDeleteUser($wpjobportal_id) : $wpjobportal_model->deleteUser($wpjobportal_id);
                    if ($wpjobportal_result == WPJOBPORTAL_DELETED) {
                        $wpjobportal_done++;
                    }
                }
                $wpjobportal_text = $wpjobportal_all
                    /* translators: 1: users deleted, 2: users selected */
                    ? __('%1$d of %2$d users deleted with everything they own (your own account is never deleted here).', 'wp-job-portal')
                    /* translators: 1: users deleted, 2: users selected */
                    : __('%1$d of %2$d users deleted. Users who still own companies, jobs or resumes are kept unless you also delete everything.', 'wp-job-portal');
                WPJOBPORTALMessages::setLayoutMessage(sprintf($wpjobportal_text, $wpjobportal_done, count($wpjobportal_ids)), $wpjobportal_done ? 'updated' : 'error', $this->_msgkey);
                break;
        }
        wp_safe_redirect(WPJOBPORTAL_Admin_List_UI::return_url('wpjobportal_user', 'admin.php?page=wpjobportal_user'));
        die();
    }

}

$WPJOBPORTALUserController = new WPJOBPORTALUserController();
?>
