<?php
if (!defined('ABSPATH'))
die('Restricted Access');
?>
<?php // 2.9.3 Elegant View Resume (board 6): page class for the Elegant rules. ?>
<div class="wjportal-main-up-wrapper<?php echo (!is_admin() && WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && WPJOBPORTALrequest::getVar('wpjobportallt') != 'printresume') ? ' wjportal-resumeview-eleg' : ((!is_admin() && !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && WPJOBPORTALrequest::getVar('wpjobportallt') != 'printresume') ? ' wjportal-resumeview-std' : ''); ?>">
<?php
$wpjobportal_printResume = WPJOBPORTALrequest::getVar('wpjobportallt');
if ($wpjobportal_printResume == 'printresume')
    wp_head();
// Template header calling per module **Module => resume...
if(!WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_module' => 'resume'))){
    return;
}
if(! wpjobportal::$_common->wpjp_isadmin()){
    if(!WPJOBPORTALincluder::getTemplate('templates/admin/header',array('wpjobportal_module' => 'resume'))){
        return;
    }  
}
$wpjobportal_resumeid = isset(wpjobportal::$_data[0]['personal_section']->id) ? wpjobportal::$_data[0]['personal_section']->id :'';
$wpjobportal_has_resume = isset(wpjobportal::$_data[0]['personal_section']) && is_object(wpjobportal::$_data[0]['personal_section']);
if (wpjobportal::$_error_flag == null && $wpjobportal_has_resume) {
    $wpjobportal_resumeviewlayout = WPJOBPORTALincluder::getObjectClass('resumeviewlayout');
    $wpjobportal_name = wpjobportal::$_data[0]['personal_section']->first_name .  ' ' . wpjobportal::$_data[0]['personal_section']->last_name;
    ?>
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <div id="full_background" style="display:none;"></div>
        <?php
        // 2.9.3 Elegant View Resume (board 6): the name is printed inside the top card (resumeviewlayout.php).
        $wpjobportal_rv_hero = !is_admin() && WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && WPJOBPORTALrequest::getVar('wpjobportallt') != 'printresume';
        // 2.9.3 (owner A, 7 Dec 2026): the resume's owner gets "< My Resumes" like every other seeker page (Standard: in the head
        // above the name; Elegant: above the top card). Employers and visitors who view the resume do not.
        $wpjobportal_rv_ownuid = isset(wpjobportal::$_data[0]['personal_section']->uid) ? (int) wpjobportal::$_data[0]['personal_section']->uid : 0;
        $wpjobportal_rv_back = !is_admin() && WPJOBPORTALrequest::getVar('wpjobportallt') != 'printresume' && $wpjobportal_rv_ownuid > 0
            && $wpjobportal_rv_ownuid === (int) WPJOBPORTALincluder::getObjectClass('user')->uid();
        $wpjobportal_rv_back_args = array('wpjobportal_part' => 'back', 'wpjobportal_back_url' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resume', 'wpjobportallt' => 'myresumes')), 'wpjobportal_back_label' => __('My Resumes', 'wp-job-portal'));
        // 2.9.4 (owner yes, 8 Dec 2026): a resume opened as a job application (Recruit Suite workflow) gets "< Applicants" of that
        // job; the add-on checks the viewer may manage the job. Other viewers of someone else's resume still get none (7 Dec).
        if (!$wpjobportal_rv_back && !is_admin() && WPJOBPORTALrequest::getVar('wpjobportallt') != 'printresume') {
            $wpjobportal_rv_app_back = apply_filters('wpjobportal_resume_view_back_args', array(), wpjobportal::$_data[0]['personal_section']);
            if (is_array($wpjobportal_rv_app_back) && !empty($wpjobportal_rv_app_back['url'])) {
                $wpjobportal_rv_back = true;
                $wpjobportal_rv_back_args = array('wpjobportal_part' => 'back', 'wpjobportal_back_url' => $wpjobportal_rv_app_back['url'], 'wpjobportal_back_label' => isset($wpjobportal_rv_app_back['label']) ? (string) $wpjobportal_rv_app_back['label'] : '');
            }
        }
        if ($wpjobportal_rv_back && $wpjobportal_rv_hero) { ?>
            <div class="wjportal-rv-back"><?php WPJOBPORTALincluder::getTemplate('templates/page-head-extras', $wpjobportal_rv_back_args); ?></div>
        <?php }
        ob_start(); ?>
        <div class="wjportal-page-header">
            <?php
                if ($wpjobportal_rv_back && !$wpjobportal_rv_hero) {
                    WPJOBPORTALincluder::getTemplate('templates/page-head-extras', $wpjobportal_rv_back_args);
                }
            ?>
            <?php 
                /**
                * @param get Template Method
                * Page Title For Module 
                * with Data Heading's
                **/
                WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'resume','wpjobportal_layout' =>'viewresume','wpjobportal_name' =>$wpjobportal_name));
            ?>
        </div>
        <?php
        $wpjobportal_rv_heading_html = ob_get_clean();
        if ($wpjobportal_rv_hero) {
            wpjobportal::$_data['wpjp_resume_heading_html'] = $wpjobportal_rv_heading_html;
        } else {
            echo $wpjobportal_rv_heading_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the pagetitle template
        } ?>
        <?php do_action('wpjobportal_addons_popup_main_outer_resume',wpjobportal::$_data[0]['personal_section']); ?>
        <?php
            { // 2.9.2: Social Login is removed; a resume is always shown by the resume view
                /**
                * @param get Template Method
                * recalling files redirection
                * Module resume Frontend / view resume
                **/
               WPJOBPORTALincluder::getTemplate('resume/views/frontend/viewresume',array(
                    'wpjobportal_resumeviewlayout' => $wpjobportal_resumeviewlayout,
               ));
            }
        ?>
        <?php
            /**
             * Contextual application extensions may add workflow panels to the
             * existing resume/application detail without replacing its shell.
             */
            do_action(
                'wpjobportal_resume_detail_extensions',
                wpjobportal::$_data[0]['personal_section']
            );
        ?>
        <?php 
            if(in_array('credits', wpjobportal::$_active_addons)){
                if(wpjobportal::$_config->getConfigValue('submission_type') == 2){
                    $wpjobportal_paymentconfig = wpjobportal::$_data['paymentconfig'];
                    $wpjobportal_price = wpjobportal::$_config->getConfigValue('job_viewresumecontact_price_perlisting');
                    $wpjobportal_currencyid = wpjobportal::$_config->getConfigValue('job_currency_viewresumecontact_perlisting');
                    $wpjobportal_decimals = WPJOBPORTALincluder::getJSModel('currency')->getDecimalPlaces($wpjobportal_currencyid);
                    $wpjobportal_formattedPrice = wpjobportalphplib::wpJP_number_format($wpjobportal_price,$wpjobportal_decimals);
                    // Fantacy price To calculate overplaces Amount's
                    $wpjobportal_priceCompanytlist =wpjobportal::$_common->getFancyPrice($wpjobportal_price,$wpjobportal_currencyid,array('decimal_places'=>$wpjobportal_decimals));
                    /**
                    * @param wp job portal wp hooks
                    * To redirect and check listing Price
                    *   Pay for Resume    
                    **/
                    do_action('wpjobportal_addons_perlisting_payment',$wpjobportal_paymentconfig,$wpjobportal_resumeid,'listingpaypalResumeView','job_viewresumecontact_price_perlisting','listingResumeViewstripe','resumetitle',wpjobportal::$_data[0]['personal_section']->application_title,$wpjobportal_price,$wpjobportal_currencyid,'Resume');
                }
            } ?>
    </div>
<?php 
} else {
    // Through Error Flag's Over the Page
    $wpjobportal_error_message = !empty(wpjobportal::$_error_flag_message)
        ? wpjobportal::$_error_flag_message
        : __('The requested resume is unavailable or you do not have permission to view it.', 'wp-job-portal');
    echo '<div class="wjportal-error-msg">' . wp_kses_post($wpjobportal_error_message) . '</div>';
} 
?>
</div>
