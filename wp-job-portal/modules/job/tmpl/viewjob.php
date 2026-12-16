<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
?>
<?php // 2.9.3 Standard design (mockup board 2, Standard): its own class for the Standard Job Page rules in style.css. ?>
<div class="wjportal-main-up-wrapper<?php echo WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() ? ' wjportal-jobpage-eleg' : ' wjportal-jobpage-std'; ?>">
<?php
if ( !WPJOBPORTALincluder::getTemplate('templates/header', array('wpjobportal_module' => 'job') )) {
    return;
}
if (wpjobportal::$_error_flag == null) {
    $wpjobportal_job = isset(wpjobportal::$_data[0]) ? wpjobportal::$_data[0]  : null;
    $wpjobportal_jobfields = wpjobportal::$_data[2];
    
    /* Member Package Pop-up */
    // 2.9.2: the job and company views declare the same helper; declare it once.
    if (!function_exists('wpjobportal_getDataRow')) {
        function wpjobportal_getDataRow($title, $wpjobportal_value) {
            // A field the employer left blank used to print its label and a colon
            // with nothing after it. No answer is not an answer worth a row.
            if (trim(wp_strip_all_tags((string) $wpjobportal_value)) === '') {
                return '';
            }

            $wpjobportal_html = '<div class="wjportal-job-data">
                        <span class="wjportal-job-data-tit">' . $title . (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() ? '' : ': ') . '</span>
                        <span class="wjportal-job-data-val">' . $wpjobportal_value . '</span>
                    </div>';
            return $wpjobportal_html;
        }
    }

    // 2.9.4 (audit S5): two <meta> tags were printed here, inside the page body (often empty); the description and
    // keywords are in <head> already (wpjobportal_socialmedia_metatags).

    // published fields title array to handle visibilty on layouts
    wpjobportal::$wpjobportal_data['published_fields'] = array();
    foreach (wpjobportal::$_data[2] as $wpjobportal_key => $wpjobportal_value) {
        wpjobportal::$wpjobportal_data['published_fields'][$wpjobportal_key] = $wpjobportal_value->fieldtitle;
    }

    WPJOBPORTALincluder::getTemplate('job/views/frontend/viewjobdetail',array(
        'wpjobportal_job' => $wpjobportal_job,
        'wpjobportal_jobfields' => $wpjobportal_jobfields
    ));
    ?>
    <?php
} else {
    if(wpjobportal::$_error_flag_message !=''){
        echo wp_kses_post(wpjobportal::$_error_flag_message);
    }
}
?>
</div>
