<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * @param module 		module name - optional
 */
if (!isset($wpjobportal_module)) {
	// if module name is not passed than pick from url
	$wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
}


/*
show module wise flash messages
*/
if ($wpjobportal_module) {
	$wpjobportal_model = WPJOBPORTALincluder::getJSModel($wpjobportal_module);
	if ($wpjobportal_model) {
		$wpjobportal_msgkey = $wpjobportal_model->getMessagekey();
		// 2.9.4 Standard: held for printHeldLayoutMessage() after the heading (see includes/messages.php).
		$wpjobportal_hold_msgs = !empty($wpjobportal_hold_messages) && !is_admin() && wpjobportal::$wpjobportal_theme_chk == 0
			&& !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
		if ($wpjobportal_hold_msgs) {
			ob_start();
			WPJOBPORTALMessages::getLayoutMessage($wpjobportal_msgkey);
			WPJOBPORTALMessages::$wpjobportal_held .= (string) ob_get_clean();
		} else {
			WPJOBPORTALMessages::getLayoutMessage($wpjobportal_msgkey);
		}
	}
}


/*
show breadcrumbs
*/


/*
show menu for jobseeker and employer
*/
//include_once(WPJOBPORTAL_PLUGIN_PATH . 'includes/header.php');



/*
if there is any error, show error and return from page
*/
if (wpjobportal::$_error_flag != null &&  wpjobportal::$_error_flag_message != null) {
	WPJOBPORTALMessages::printHeldLayoutMessage(); // the page stops here, so held messages print now
	echo wp_kses_post(wpjobportal::$_error_flag_message);
    return false;
}