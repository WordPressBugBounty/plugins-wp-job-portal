<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * @param WPJOB PORTAL
 * @param Logo 
 */
?>

<?php
$wpjobportal_photourl = WPJOBPORTALincluder::getJSModel('common')->getDefaultImage('jobseeker');
if (isset($wpjobportal_myresume->photo) && $wpjobportal_myresume->photo != "") {
    $wpjobportal_wpdir = wp_upload_dir();
    $wpjobportal_data_directory = wpjobportal::$_config->getConfigurationByConfigName('data_directory');
    $wpjobportal_photourl = $wpjobportal_wpdir['baseurl'] . '/' . $wpjobportal_data_directory . '/data/jobseeker/resume_' . $wpjobportal_myresume->id . '/photo/' . $wpjobportal_myresume->photo;
}
$wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'viewresume', 'wpjobportalid'=>$wpjobportal_myresume->id, 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));

if(empty(wpjobportal::$_data['shortcode_option_hide_resume_photo'])){ ?>
    <?php // 2.9.3: marks a resume without its own photo, so a design can show an icon tile instead of the stock picture (Standard My Resumes, board 7). ?>
    <div class="wjportal-resume-logo<?php echo (isset($wpjobportal_myresume->photo) && $wpjobportal_myresume->photo != '') ? '' : ' is-default-photo'; ?>">
        <span class="fir">
            <a href="<?php echo esc_url($wpjobportal_url); ?>">
                <img alt="<?php echo esc_attr__('View resume', 'wp-job-portal'); ?>" src="<?php echo esc_url($wpjobportal_photourl); ?>" />
                <?php
                // 2.9.3 Elegant My Resumes (board 7): no photo -> the person's initials in a round tile (shown by CSS there only).
                if (!(isset($wpjobportal_myresume->photo) && $wpjobportal_myresume->photo != '')) {
                    $wpjobportal_rs_ini = '';
                    foreach (array('first_name', 'last_name') as $wpjobportal_rs_part) {
                        if (!empty($wpjobportal_myresume->$wpjobportal_rs_part)) {
                            $wpjobportal_rs_ini .= function_exists('mb_substr') ? mb_strtoupper(mb_substr(trim($wpjobportal_myresume->$wpjobportal_rs_part), 0, 1)) : strtoupper(substr(trim($wpjobportal_myresume->$wpjobportal_rs_part), 0, 1));
                        }
                    }
                    if ($wpjobportal_rs_ini !== '') {
                        echo '<span class="wjportal-resume-initials" aria-hidden="true">' . esc_html($wpjobportal_rs_ini) . '</span>';
                    }
                } ?>
            </a>
        </span>
    </div>
<?php
}
?>