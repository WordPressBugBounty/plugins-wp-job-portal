<?php
if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALzywraplogsController {

    private $_msgkey;

    function __construct() {
        self::handleRequest();
        $this->_msgkey = WPJOBPORTALincluder::getJSModel('zywraplogs')->getMessagekey();
    }

    function handleRequest() {

        $wpjobportal_layout = WPJOBPORTALrequest::getLayout('wpjobportallt', null, 'logs');
        
        if (self::canaddfile($wpjobportal_layout)) {
            switch ($wpjobportal_layout) {
                case 'admin_logs':
                case 'logs':
                    WPJOBPORTALincluder::getJSModel('zywraplogs')->getAdminLogList(); // 2026-11-20: both AI tables (was wpjobportalGetLogsData, Zywrap events only)
                    break;
                default:
                    exit;
            }
            $wpjobportal_module = (wpjobportal::$_common->wpjp_isadmin()) ? 'page' : 'wpjobportalme';
            $wpjobportal_module = WPJOBPORTALrequest::getVar($wpjobportal_module, null, 'wpjobportal');
            $wpjobportal_module = wpjobportalphplib::wpJP_str_replace('wpjobportal_', '', $wpjobportal_module);
            if($wpjobportal_layout=="thankyou"){
                if($wpjobportal_module=="" || $wpjobportal_module!="wpjobportal") $wpjobportal_module="wpjobportal";
            }
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_layout, $wpjobportal_module);
        }
    }

    /*
     * Security (2.9.2, Patchstack 40801): the AI logs are an admin screen. This
     * check did not look at the layout and said yes to every plain request, so
     * ?wpjobportalme=zywraplogs&wpjobportallt=admin_logs on any page with a
     * WP Job Portal shortcode drew the admin screen, side menu and notification
     * bell for a visitor. Now only inside wp-admin, for a user allowed to open
     * the WP Job Portal admin, and never while a form post or task is handled.
     */
    function canaddfile($wpjobportal_layout = '') {
        if (WPJOBPORTALrequest::raw('form_request', 'post') === 'wpjobportal' || WPJOBPORTALrequest::raw('action', 'get') === 'wpjobportaltask') {
            return false;
        }
        if (!is_admin() || strpos((string) $wpjobportal_layout, 'admin_') !== 0) {
            return false;
        }
        return WPJOBPORTALincluder::current_user_can_see_admin();
    }
}
$WPJOBPORTALzywraplogsController = new WPJOBPORTALzywraplogsController();
?>