<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
?>
<?php // 2.9.3 Standard (owner yes, 7 Dec 2026): wjportal-savedjobs-std = the 2px primary line under the head, like My Resumes Std.
// 2.9.4 (owner A, 7 Dec 2026): + wjportal-joblist-std, so the Saved Jobs card is the same card as Newest Jobs / Job Search. ?>
<div class="wjportal-main-up-wrapper wjportal-listpage<?php echo (!WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1) ? ' wjportal-savedjobs-std wjportal-joblist-std' : ''; ?>">
<div id="wjportal-popup-background"></div>
<div id="wjportal-listpopup" class="wjportal-popup-wrp">
    <div class="wjportal-popup-cnt">
        <img id="wjportal-popup-close-btn" alt="<?php echo esc_attr__('Close', 'wp-job-portal'); ?>" src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL . 'includes/images/popup-close.png'); ?>">
        <div class="wjportal-popup-title">
            <span class="wjportal-popup-title2"></span>
        </div>
        <div class="wjportal-popup-contentarea"></div>
    </div>
</div>
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <div class="wjportal-page-header">
            <div class="wjportal-page-header-cnt"><?php
                WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back')); // 2.9.3 one page head, both designs (owner A, 1 Dec)
                WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module'=>'job','wpjobportal_layout'=> 'shortListedJob'));
                if (wpjobportal::$_error_flag == null) { WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'sub', 'wpjobportal_sub' => sprintf(_n('%s saved job', '%s saved jobs', (int) (isset(wpjobportal::$_data['total']) ? wpjobportal::$_data['total'] : 0), 'wp-job-portal'), number_format_i18n((int) (isset(wpjobportal::$_data['total']) ? wpjobportal::$_data['total'] : 0))))); }
             ?></div><?php
                if(!WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_hold_messages' => 1, 'wpjobportal_module' => 'job'))){
                    return;
                }
             ?>
        </div>
        <?php WPJOBPORTALMessages::printHeldLayoutMessage(); // 2.9.4 Standard: messages under the heading line ?>
        <?php
if (wpjobportal::$_error_flag == null) {
    $wpjobportal_labelflag = true;
    $wpjobportal_labelinlisting = wpjobportal::$_configuration['labelinlisting'];
    if ($wpjobportal_labelinlisting != 1) {
        $wpjobportal_labelflag = false;
    }
    ?>
        <div class="wjportal-jobs-list-wrapper wjportal-shortlisted-jobs-wrp">
            <?php
                if (!empty(wpjobportal::$_data[0])) {
                    $wpjobportal_wpdir = wp_upload_dir();
                    $wpjobportal_data_directory = WPJOBPORTALincluder::getJSModel('configuration')->getConfigurationByConfigName('data_directory');
                    foreach (wpjobportal::$_data[0] AS $wpjobportal_shortListedJob) {
                        if ($wpjobportal_shortListedJob->logofilename != "") {
                            $path = $wpjobportal_wpdir['baseurl'] . '/' . $wpjobportal_data_directory . '/data/employer/comp_' . $wpjobportal_shortListedJob->companyid . '/logo/' . $wpjobportal_shortListedJob->logofilename;
                        } else {
                            $path = WPJOBPORTALincluder::getJSModel('common')->getDefaultImage('employer');
                        }
                        WPJOBPORTALincluder::getTemplate('job/views/frontend/joblist', array(
                            'wpjobportal_job' => $wpjobportal_shortListedJob,
                            'wpjobportal_labelflag' => $wpjobportal_labelflag,
                            'wpjobportal_control' => 'shortlistjob'
                        ));
                    }
                    if (wpjobportal::$_data[1]) {
                        WPJOBPORTALincluder::getTemplate('templates/pagination',array('wpjobportal_module'=>'shortlist','pagination'=>wpjobportal::$_data[1]));
                    }
                    ?>
                    <?php
                } else {
                    // 2.9.3 (owner A, 7 Dec 2026): title + one line + one button, like My Applied Jobs and the billing pages.
                    echo wp_kses(WPJOBPORTALlayout::emptyState(array('title' => __('No Saved Jobs Yet', 'wp-job-portal'), 'description' => __('Jobs you save show here.', 'wp-job-portal'), 'actions' => array(array('text' => __('Newest Jobs', 'wp-job-portal'), 'link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'newestjobs')))))), WPJOBPORTAL_ALLOWED_TAGS);
                }
            ?>
        </div>
<?php
} else {
    if(wpjobportal::$_error_flag_message !=''){
        echo wp_kses_post(wpjobportal::$_error_flag_message);
    }
}
?>
</div>
</div>
