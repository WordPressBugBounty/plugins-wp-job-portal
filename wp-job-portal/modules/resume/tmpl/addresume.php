<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
// 2.9.3 board 12: Elegant = cards + side card (built in includes/classes/resumeformlayout.php) + includes/js/wpjobportal-resumeform.js.
$wpjobportal_rf_eleg = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
?>
<div class="wjportal-main-up-wrapper<?php echo $wpjobportal_rf_eleg ? ' wjportal-jobform-eleg wjportal-resumeform-eleg' : (is_admin() ? '' : ' wjportal-jobform-std wjportal-resumeform-std'); ?>">
<?php
wpjobportal::$wpjobportal_data['resumeid'] = isset(wpjobportal::$wpjobportal_data['resumeid']) ? wpjobportal::$wpjobportal_data['resumeid'] : '';
echo wp_kses(WPJOBPORTALformfield::hidden('resume_temp', wpjobportal::$wpjobportal_data['resumeid']),WPJOBPORTAL_ALLOWED_TAGS);
    ?>
    <div id="resume-wating" class="loading"></div>
    <div id="black_wrapper_jobapply" style="display:none;"></div>
    <div id="warn-message" style="display: none;">
        <span class="close-warnmessage"><img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>/includes/images/close-icon.png" /></span>
        <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>/includes/images/warning-icon.png" />
        <span class="text"></span>
    </div>
    <div id="resume-files-popup-wrapper" class="wpjp-resume-popup-wrp"style="display:none;">
        <span class="close-resume-files">
            <?php echo esc_html(__('Resume Files', 'wp-job-portal')); ?>
            <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>/includes/images/popup-close.png" />
        </span>
        <div class="wpjp-resumepopup-section-wrapper">
            <span class="wpjp-clickable-files"><img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/resume/select-file.png"/><?php echo esc_html(__('Select files', 'wp-job-portal')); ?></span>
            <span class="clickablefiles"><?php echo esc_html(__('Selected files', 'wp-job-portal')); ?></span>
            <span id="resume-files-selected"><?php echo esc_html(__('No file selected', 'wp-job-portal')); ?></span>
            <div class="wpjp-resume-filepopup-lowersection-wrapper">
                <div class="allowedfiles"><?php echo esc_html(__('Files allowed', 'wp-job-portal')) . ' ( ' . esc_html(wpjobportal::$_config->getConfigurationByConfigName('document_max_files')) . ' )'; ?></div>
                <div class="allowedextension">( <?php echo esc_html(wpjobportal::$_config->getConfigurationByConfigName('document_file_type')); ?> )</div>
                <div class="allowedsize"><?php echo esc_html(__('Maximum file size', 'wp-job-portal')) . ' ( ' . esc_html(wpjobportal::$_config->getConfigurationByConfigName('document_file_size')) . ' KB )'; ?></div>
            </div>
        </div>
    </div>
    <div class="wjportal-main-wrapper wjportal-clearfix" <?php if (WPJOBPORTALrequest::hasCookie('wpjobportal_apply_visitor')) echo 'style="padding-bottom:63px;"'; ?>>
        <?php $wpjobportal_msg = isset(wpjobportal::$_data[0]) ? esc_html(__('Edit Resume', 'wp-job-portal')) : esc_html(__('Add New Resume', 'wp-job-portal'));
            if(WPJOBPORTALrequest::hasCookie('wpjobportal_apply_visitor')){
                if (!is_user_logged_in()) {
                    $wpjobportal_msg = esc_html(__('Job Apply', 'wp-job-portal'));
                }
            }
        ?>
        <div class="wjportal-page-header">
            <?php
               if (!is_admin()) {
                   if (true) { // 2.9.3 head in both designs (owner A, 1 Dec)
                       WPJOBPORTALincluder::getTemplate('templates/eleg-resume-head', array('wpjobportal_rf_part' => 'open'));
                   }
                   WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'resume','wpjobportal_layout'=>'myresume','wpjobportal_msg'=> $wpjobportal_msg));
                   if (true) { // 2.9.3 head in both designs (owner A, 1 Dec)
                       WPJOBPORTALincluder::getTemplate('templates/eleg-resume-head', array('wpjobportal_rf_part' => 'close'));
                   }
               }
                if(in_array('credits', wpjobportal::$_active_addons) && wpjobportal::$_config->getConfigValue('submission_type') ==3 && isset(wpjobportal::$_data['package'])){
                    # Package Inclder
                    do_action('wpjobportal_addons_module_packagesdetail',wpjobportal::$_data['package'],'multiresume');
                }
            ?>
        </div>
        <?php
        if ( !WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_module' => 'resume'))) {
            return;
        }
        ?>
        <?php
        if(WPJOBPORTALrequest::hasCookie('wpjobportal_apply_visitor') && in_array('visitorapplyjob', wpjobportal::$_active_addons)){
            if (!is_user_logged_in()) {
                $wpjobportal_visitorJobInfo = apply_filters('wpjobportal_wpjobaddnos_visitor_apply_job',false,absint(WPJOBPORTALrequest::cookie('wpjobportal_apply_visitor', '')),wpjobportal::$_data['jobinfo'],wpjobportal::$_configuration['labelinlisting']);
            }
        }
        ////***For Calling Input Parameter***///
            $wpjobportal_layouts="resumeformlayout";
            WPJOBPORTALincluder::getTemplate('resume/form-field',$wpjobportal_layout=array(
                'wpjobportal_layouts' => $wpjobportal_layouts
            ));
        ?>
    </div>
    <div id="ajax-loader" style="display:none"><img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>/includes/images/loading.gif"></div>
</div>
<?php
if (!is_admin()) { // both designs (board 12)
    WPJOBPORTALincluder::getTemplate('templates/eleg-resume-script');
}
?>
