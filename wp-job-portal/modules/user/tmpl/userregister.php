<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
?>
<?php
$wpjobportal_shortcode_options = isset(wpjobportal::$_data['shortcode_options']) && is_array(wpjobportal::$_data['shortcode_options'])
    ? wpjobportal::$_data['shortcode_options']
    : array();
$wpjobportal_show_header = !isset($wpjobportal_shortcode_options['show_header']) || !empty($wpjobportal_shortcode_options['show_header']);
$wpjobportal_show_title = !isset($wpjobportal_shortcode_options['show_title']) || !empty($wpjobportal_shortcode_options['show_title']);
$wpjobportal_custom_class = !empty($wpjobportal_shortcode_options['class']) ? ' ' . $wpjobportal_shortcode_options['class'] : '';
// 2.9.3: register in the forms style (one centered card), both designs.
$wpjobportal_auth_cls = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() ? 'wjportal-auth-eleg' : 'wjportal-auth-std';
?>
<div class="wjportal-main-up-wrapper wjportal-auth-page wjportal-register-page <?php echo esc_attr($wpjobportal_auth_cls . $wpjobportal_custom_class); ?>">
<?php
// Messages and errors always; show_header is the trail, show_title the heading.
if (!WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_module' => 'user'))){
    return ;
}
if (!is_user_logged_in()) {
    // WP Job Portal's own sign-up setting, which by default follows
    // WordPress's "Anyone can register"; see WPJOBPORTAL_Registration_Policy.
    $wpjobportal_is_enable = WPJOBPORTAL_Registration_Policy::is_open();
    // only show the registration form if allowed
    if ($wpjobportal_is_enable) { ?>
        <div class="wjportal-main-wrapper wjportal-clearfix">
            <?php if ($wpjobportal_show_title || $wpjobportal_show_header) { ?>
                <div class="wjportal-page-header">
                    <?php
                        WPJOBPORTALincluder::getTemplate('templates/pagetitle',array(
                            'wpjobportal_module' => 'user',
                            'wpjobportal_layout' => 'reg',
                            'wpjobportal_hide_heading' => !$wpjobportal_show_title,
                            'wpjobportal_hide_breadcrumbs' => !$wpjobportal_show_header,
                        ));
                    ?>
                </div>
            <?php } ?>
            <!-- registration form fields -->
            <div class="wjportal-form-wrp wjportal-register-form">
                <div class="wjportal-auth-head">
                    <span class="wjportal-auth-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="4"></circle><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"></path></svg></span>
                    <span class="wjportal-auth-title"><?php echo esc_html__('Account Details', 'wp-job-portal'); ?></span>
                </div>
                <?php
                    // show any error messages after form submission
                    wpjobportal_show_error_messages();
                ?>
                <form id="wpjobportal_registration_form" class="wjportal-form wpjp-ds-form" action="" method="POST" enctype="multipart/form-data">
                    <?php WPJOBPORTALincluder::getTemplate('user/views/frontend/form-field'); ?>
                </form>
            </div>
        </div>
        <?php
    } else {
        WPJOBPORTALlayout::getRegistrationDisabled();
    }
} else {
    // Already logged in. The form above is only for new accounts, so without
    // this a signed-in visitor (an administrator checking the page, or a member
    // who followed a register link) saw an empty page (2.7.1). Point them at
    // their dashboard instead.
    $wpjobportal_dashboard_url = WPJOBPORTALincluder::getObjectClass('user')->isemployer()
        ? wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'employer', 'wpjobportallt' => 'controlpanel'))
        : wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobseeker', 'wpjobportallt' => 'controlpanel'));
    ?>
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <div class="wjportal-form-wrp">
            <p><?php echo esc_html(__('You are already signed in, so there is nothing to register here.', 'wp-job-portal')); ?></p>
            <p><a class="button wjportal-form-btn" href="<?php echo esc_url($wpjobportal_dashboard_url); ?>"><?php echo esc_html(__('Go to your dashboard', 'wp-job-portal')); ?></a></p>
        </div>
    </div>
    <?php
}
?>
</div>
