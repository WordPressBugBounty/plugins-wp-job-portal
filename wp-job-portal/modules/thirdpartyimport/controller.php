<?php
if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALthirdpartyimportController {
    private $_msgkey;
    function __construct() {
        self::handleRequest();
        $this->_msgkey = WPJOBPORTALincluder::getJSModel('thirdpartyimport')->getMessagekey();
    }

    function handleRequest() {
        $wpjobportal_layout = WPJOBPORTALrequest::getLayout('wpjobportallt', null, 'importdata');
        if (self::canaddfile($wpjobportal_layout)) {
            switch ($wpjobportal_layout) {
                case 'admin_importdata':
                    
                    $wpjobportal_selected_plugin = WPJOBPORTALrequest::getVar('selected_plugin', '', 0);
                    wpjobportal::$_data['count_for'] = $wpjobportal_selected_plugin;
                    if($wpjobportal_selected_plugin == 1){
                        // prepare data for selected plugin
                        WPJOBPORTALincluder::getJSModel('thirdpartyimport')->getJobManagerDataStats($wpjobportal_selected_plugin);
                    }elseif(in_array((int) $wpjobportal_selected_plugin, array(2, 3, 4), true)){ // 2.9.5: Simple Job Board, HireZoot, Job Postings
                        WPJOBPORTALincluder::getJSModel('thirdpartyimport')->getOtherPluginDataStats($wpjobportal_selected_plugin);
                    }
                    // no plugin selected
                    break;
                case 'admin_importresult':
                    
                    break;
                default:
                    return;
            }
            $wpjobportal_module = 'page';
            $wpjobportal_module = WPJOBPORTALrequest::getVar($wpjobportal_module, null, 'thirdpartyimport');
            $wpjobportal_module = wpjobportalphplib::wpJP_str_replace('wpjobportal_', '', $wpjobportal_module);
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


    function importjobmanagerdata() {
        
        // $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        // if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_job_manager_import_nonce') ) {
        //      die( 'Security check Failed' );
        // }

        if (!current_user_can('manage_options')) { //only admin can change it.
            return false;
        }
        $wpjobportal_selected_plugin = WPJOBPORTALrequest::getVar('selected_plugin', '', 0);
        if($wpjobportal_selected_plugin == 1){
            $wpjobportal_result = WPJOBPORTALincluder::getJSModel('thirdpartyimport')->importJobManagerData();
            $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, "thirdpartyimport");
            WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        }elseif(in_array((int) $wpjobportal_selected_plugin, array(2, 3, 4), true)){ // 2.9.5: Simple Job Board, HireZoot, Job Postings
            WPJOBPORTALincluder::getJSModel('thirdpartyimport')->importOtherPluginData($wpjobportal_selected_plugin);
        }
        $wpjobportal_url = esc_url_raw(admin_url("admin.php?page=wpjobportal_thirdpartyimport&wpjobportallt=importresult"));
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    /**
     * 2.9.5: jobs from a CSV file. The route allows only an administrator's POST with this screen's nonce
     * (core action policy); the file is read where PHP put it and not kept.
     */
    function importcsv() {
        if (!current_user_can('manage_options')) {
            return false;
        }
        $wpjobportal_back = esc_url_raw(admin_url('admin.php?page=wpjobportal_thirdpartyimport&wpjobportallt=importdata'));
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked by the core action policy; the upload's parts are checked one by one below
        $wpjobportal_file = isset($_FILES['wpjobportal_csv']) && is_array($_FILES['wpjobportal_csv']) ? $_FILES['wpjobportal_csv'] : array();
        $wpjobportal_error = isset($wpjobportal_file['error']) ? (int) $wpjobportal_file['error'] : UPLOAD_ERR_NO_FILE;
        $wpjobportal_tmp = isset($wpjobportal_file['tmp_name']) ? (string) $wpjobportal_file['tmp_name'] : '';
        $wpjobportal_name = isset($wpjobportal_file['name']) ? sanitize_file_name(wp_unslash((string) $wpjobportal_file['name'])) : '';
        $wpjobportal_problem = '';
        if ($wpjobportal_error === UPLOAD_ERR_NO_FILE || $wpjobportal_tmp === '') {
            $wpjobportal_problem = __('Choose a CSV file first.', 'wp-job-portal');
        } elseif ($wpjobportal_error === UPLOAD_ERR_INI_SIZE || $wpjobportal_error === UPLOAD_ERR_FORM_SIZE) {
            /* translators: %s: the largest upload this server takes, e.g. "2 MB" */
            $wpjobportal_problem = sprintf(__('The file is larger than this server takes (%s). Split it and import the parts one by one.', 'wp-job-portal'), size_format(wp_max_upload_size()));
        } elseif ($wpjobportal_error !== UPLOAD_ERR_OK || !is_uploaded_file($wpjobportal_tmp)) {
            $wpjobportal_problem = __('The file did not arrive. Try again.', 'wp-job-portal');
        } elseif (!preg_match('/\.(csv|txt)$/i', $wpjobportal_name)) {
            $wpjobportal_problem = __('This does not look like a CSV file. Save the spreadsheet as CSV and try again.', 'wp-job-portal');
        }
        if ($wpjobportal_problem === '') {
            $wpjobportal_result = WPJOBPORTALincluder::getJSModel('thirdpartyimport')->importCsvData($wpjobportal_tmp);
            if (is_wp_error($wpjobportal_result)) {
                $wpjobportal_problem = $wpjobportal_result->get_error_message();
            }
        }
        if ($wpjobportal_problem !== '') {
            WPJOBPORTALMessages::setLayoutMessage($wpjobportal_problem, 'error', $this->_msgkey);
            wp_safe_redirect($wpjobportal_back);
            die();
        }
        wp_safe_redirect(esc_url_raw(admin_url('admin.php?page=wpjobportal_thirdpartyimport&wpjobportallt=importresult')));
        die();
    }

    function getjobmanagerdatastats() {
        
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_job_manager_import_nonce') ) {
            die( 'Security check Failed' );
        }

        if (!current_user_can('manage_options')) { //only admin can change it.
            return false;
        }
        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('thirdpartyimport')->getJobManagerDataStats();
        $wpjobportal_msg = WPJOBPORTALMessages::getMessage($wpjobportal_result, "thirdpartyimport");
        WPJOBPORTALMessages::setLayoutMessage($wpjobportal_msg['message'], $wpjobportal_msg['status'],$this->_msgkey);
        $wpjobportal_url = esc_url_raw(admin_url("admin.php?page=wpjobportal_thirdpartyimport&wpjobportallt=importresult"));
        wp_safe_redirect($wpjobportal_url);
        die();
    }
}

$WPJOBPORTALthirdpartyimportController = new WPJOBPORTALthirdpartyimportController();
?>
