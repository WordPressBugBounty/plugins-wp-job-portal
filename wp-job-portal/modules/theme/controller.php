<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALthemeController {

    private $_msgkey;

    function __construct() {

        self::handleRequest();
        
    }

    function handleRequest() {
        $wpjobportal_layout = WPJOBPORTALrequest::getLayout('wpjobportallt', null, 'themes');
        $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
        if (self::canaddfile($wpjobportal_layout)) {
            $wpjobportal_string = "'jscontrolpanel','emcontrolpanel'";
            $wpjobportal_config_array = WPJOBPORTALincluder::getJSModel('configuration')->getConfigurationByConfigForMultiple($wpjobportal_string);

            switch ($wpjobportal_layout) {
                case 'admin_themes':
                    WPJOBPORTALincluder::getJSModel('theme')->getCurrentTheme();
                    WPJOBPORTALincluder::getJSModel('wpjobportal')->getCPJobs();
                   break;
                default:
                    return;
            }

            // One Colors screen for every design. Under Elegant Design it loads
            // the design's own stylesheets, so the preview is the front end's.

            $wpjobportal_module = (wpjobportal::$_common->wpjp_isadmin()) ? 'page' : 'wpjobportalme';
            $wpjobportal_module = WPJOBPORTALrequest::getVar($wpjobportal_module, null, 'theme');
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

    function savetheme() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_theme_nonce') ) {
             die( 'Security check Failed' );
        }
        if(!wpjobportal::$_common->wpjp_isadmin())
            return false;
        $wpjobportal_data = WPJOBPORTALrequest::get('post');
        $wpjobportal_theme_model = WPJOBPORTALincluder::getJSModel('theme');
        $wpjobportal_result = $wpjobportal_theme_model->storeTheme($wpjobportal_data);
        // 2.9.3 (audit D5): say whether the save worked. The colours live in stylesheets written into the
        // plugin folder; when that folder is not writable the old colours stayed on the site with no message.
        if ($wpjobportal_result === WPJOBPORTAL_SAVED) {
            WPJOBPORTALMessages::setLayoutMessage(esc_html(__('Design saved. Visitors see the new look now (clear your cache plugin if you use one).', 'wp-job-portal')), 'updated', 'admin_theme');
        }
        // 2.9.4: name each colour that was not a colour code and fell back to its default.
        if (!empty($wpjobportal_theme_model->wpjp_replaced_colours)) {
            WPJOBPORTALMessages::setLayoutMessage(esc_html(sprintf(
                /* translators: %s: colour names, e.g. "Primary, Border" */
                __('Not a colour code, so the default colour is used: %s. Enter a code like #2f6fc4 and save again.', 'wp-job-portal'),
                implode(', ', $wpjobportal_theme_model->wpjp_replaced_colours)
            )), 'error', 'admin_theme');
        }
        if ($wpjobportal_result !== WPJOBPORTAL_SAVED) {
            $wpjobportal_files = array_map('wpjobportalphplib::wpJP_basename', (array) $wpjobportal_theme_model->wpjp_failed_files);
            WPJOBPORTALMessages::setLayoutMessage(esc_html(sprintf(
                /* translators: %s: file names */
                __('Your choices are stored, but the site still shows the old look: the colour file could not be written (%s). Make the plugin\'s includes/css folder writable, then save again.', 'wp-job-portal'),
                implode(', ', $wpjobportal_files)
            )), 'error', 'admin_theme');
        }
        $wpjobportal_url = esc_url_raw(admin_url("admin.php?page=wpjobportal_theme&wpjobportallt=themes"));
        wp_safe_redirect($wpjobportal_url);
        die();
    }

    /**
     * The design switch (tmpl/design-switch.php): hand the choice to the plugin
     * that offers the design. Core stores nothing itself.
     */
    function savedesign() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_theme_nonce') ) {
             die( 'Security check Failed' );
        }
        if (!current_user_can('manage_options')) {
            return false;
        }
        $wpjobportal_design = WPJOBPORTALrequest::getVar('design', 'post', '');
        $wpjobportal_url = admin_url('admin.php?page=wpjobportal_theme&wpjobportallt=themes');
        if (in_array($wpjobportal_design, array('standard', 'alternative'), true)) {
            do_action('wpjobportal_design_switch_save', $wpjobportal_design === 'alternative');
            // Tells the picker to confirm the switch and offer to undo it.
            $wpjobportal_url = add_query_arg('wpjobportal_design_switched', $wpjobportal_design, $wpjobportal_url);
        }
        wp_safe_redirect($wpjobportal_url);
        die();
    }
}

$WPJOBPORTALthemeController = new WPJOBPORTALthemeController();
?>
