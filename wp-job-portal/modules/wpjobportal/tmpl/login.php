<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
// 2.9.3: login in the forms style (one centered card), both designs.
$wpjobportal_auth_cls = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() ? 'wjportal-auth-eleg' : 'wjportal-auth-std';
?>
<div class="wjportal-main-up-wrapper wjportal-auth-page wjportal-login-page <?php echo esc_attr($wpjobportal_auth_cls); ?>">
<?php
$wpjobportal_isouruser = WPJOBPORTALincluder::getObjectClass('user')->isisWPJobportalUser();
if($wpjobportal_isouruser != true){
    $wpjobportal_link_url = wpjobportal::$_config->getConfigurationByConfigName('loginlinkforwpuser');
    if($wpjobportal_link_url != ''){
        wpjobportal::$wpjobportal_data[0]['redirect_url'] = $wpjobportal_link_url;
    }
}
//echo var_dump(wpjobportal::$wpjobportal_data[0]['redirect_url']);
if (wpjobportal::$_error_flag == null) {
    ?>
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <div class="wjportal-page-header">
            <?php
                WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'login' , 'wpjobportal_layout' => 'login'));
            ?>
            <?php
                if(!WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_hold_messages' => 1, 'wpjobportal_module' =>'user'))){
                    return;
                }
            ?>
        </div>
        <?php WPJOBPORTALMessages::printHeldLayoutMessage(); // 2.9.4 Standard: messages under the heading line ?>
        <div class="wjportal-form-wrp wjportal-login-form">
            <div class="wjportal-form-sec-heading wjportal-auth-head">
                <span class="wjportal-auth-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><rect x="4" y="11" width="16" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg></span>
                <span class="wjportal-auth-title"><?php echo esc_html(__('Log in to your account', 'wp-job-portal')); ?></span>
            </div>
            <?php
                if (!is_user_logged_in()) { // Display WordPress login form:
                    $wpjobportal_args = array(
                        'redirect' => wpjobportal::$wpjobportal_data[0]['redirect_url'],
                      	'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid(),
                        'form_id' => 'loginform-custom',
                        'label_username' => esc_html(__('Username', 'wp-job-portal')),
                        'label_password' => esc_html(__('Password', 'wp-job-portal')),
                        'label_remember' => esc_html(__('Keep me logged in', 'wp-job-portal')),
                        'label_log_in' => esc_html(__('Login', 'wp-job-portal')),
                        'remember' => true
                    );
                    wp_login_form($wpjobportal_args);
                } /* else { // If logged in:
                  wp_loginout( home_url() ); // Display "Log Out" link.
                  echo " | ";
                  wp_register('', ''); // Display "Site Admin" link.
                  } */
                    if(class_exists('wpjobportal')){ ?>
                        <?php
                            $wpjobportal_defaultUrl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid(), 'wpjobportalme'=>'user', 'wpjobportallt'=>'userregister'));
                            $wpjobportal_lrlink = WPJOBPORTALincluder::getJSModel('configuration')->getLoginRegisterRedirectLink($wpjobportal_defaultUrl,'register');
                        ?>
                            <a class="wjportal-form-reg-btn" title="<?php echo esc_attr(__('register','wp-job-portal')); ?>" href="<?php echo esc_url($wpjobportal_lrlink); ?>" >
                                <?php echo esc_html(__('Register an account', 'wp-job-portal')); ?>
                            </a>
                        <?php 
                        }       
                 ?>

        </div>
    </div>
<?php 
} ?>
</div>
