<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
$wpjobportal_js_classic = (int) wpjobportal::$_config->getConfigValue('job_search_ai_form') === 0;
$wpjobportal_js_eleg = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && $wpjobportal_js_classic; // 2.9.3 Elegant search form
$wpjobportal_js_std = !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && $wpjobportal_js_classic; // 2.9.3 Standard search form
?>
<div class="wjportal-main-up-wrapper<?php echo $wpjobportal_js_eleg ? ' wjportal-jobform-eleg wjportal-jsearch-eleg' : ($wpjobportal_js_std ? ' wjportal-jobform-std wjportal-jsearch-std' : ''); ?>">
<?php
if ( !WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_module' => 'jobsearch')) ) {
    return;
}
if (wpjobportal::$_error_flag == null) {
    $wpjobportal_radiustype = array(
        (object) array('id' => '0', 'text' => esc_html(__('Select One', 'wp-job-portal'))),
        (object) array('id' => '1', 'text' => esc_html(__('Meters', 'wp-job-portal'))),
        (object) array('id' => '2', 'text' => esc_html(__('Kilometers', 'wp-job-portal'))),
        (object) array('id' => '3', 'text' => esc_html(__('Miles', 'wp-job-portal'))),
        (object) array('id' => '4', 'text' => esc_html(__('Nautical Miles', 'wp-job-portal'))),
    );
    ?>

<div class="wjportal-main-wrapper wjportal-clearfix">
    <div class="wjportal-page-header">
        <div class="wjportal-page-header-cnt"><?php
        // 2.9.3 one page head, both designs (owner A, 1 Dec)
        if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()) { WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back')); }
        WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'jobsearch' , 'wpjobportal_layout' => 'jobsearch'));
        WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'sub', 'wpjobportal_sub' => __('Find jobs by title, place, category and type.', 'wp-job-portal'))); ?></div>
    </div>
    <div class="wjportal-form-wrp wjportal-search-job-form">
        <form class="wjportal-form wjportal-aisearch-form wpjp-ds-form" id="job_form" method="post" action="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()))); ?>">
            <?php
            $wpjobportal_job_search_ai_form = wpjobportal::$_config->getConfigValue('job_search_ai_form');
            if($wpjobportal_job_search_ai_form == 0){ // show job search form without ai
                    $wpjobportal_formfields = WPJOBPORTALincluder::getTemplate('jobsearch/form-field',array(
                        'wpjobportal_fields' => wpjobportal::$_data[2],
                        'wpjobportal_radiustype' => $wpjobportal_radiustype
                    ));
                    ob_start();
                ?>
                <div class="wjportal-form-btn-wrp" id="save-button">
                    <?php echo wp_kses(WPJOBPORTALformfield::submitbutton('save', esc_html(__('Search Job', 'wp-job-portal')), array('class' => 'button wjportal-form-btn wjportal-save-btn')),WPJOBPORTAL_ALLOWED_TAGS); ?>
                </div>
            <?php
                $wpjobportal_js_btn = ob_get_clean();
                // 2.9.3: same as Resume Search - one card with the search fields (admin's search settings order and titles)
                // and the search button in the side card (Elegant) or the bar (Standard).
                WPJOBPORTALincluder::getTemplate($wpjobportal_js_eleg ? 'templates/eleg-form-layout' : 'templates/std-form-layout', array(
                    'wpjobportal_formfields' => $wpjobportal_formfields,
                    'wpjobportal_ef_first' => 'search',
                    'wpjobportal_ef_titles' => array('search' => __('Search Jobs', 'wp-job-portal')),
                    'wpjobportal_ef_icons' => array('search' => '<circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.3-4.3"></path>'),
                    'wpjobportal_ef_save' => $wpjobportal_js_btn,
                    'wpjobportal_ef_side_title' => __('Search', 'wp-job-portal'),
                    'wpjobportal_ef_side_help' => __('Only the fields you fill in are used.', 'wp-job-portal'),
                ));
            }else{ ?>
                <div class="wjportal-form-wrp wjportal-search-job-aiform">
                        <div class="wjportal-filter-ai-searchfrm-wrp">
                            <div class="wjportal-ai-searchfrm-logo-wrp">
                                <img class="wjportal-ai-searchfrm-logo" src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL) . '/includes/images/ai-icon.png'; ?>" alt="<?php echo esc_attr(__('AI Search', 'wp-job-portal')) ?>" />
                            </div>
                            <div class="wjportal-aifilter-search-wrp">
                                <span class="wjportal-filter-ai-searchfrm-title"><?php echo esc_html(__('Unlock your career potential with AI-driven job search', 'wp-job-portal')) ?></span>
                                <div class="wjportal-filter-search-field-wrp">
                                    <?php echo  wp_kses(WPJOBPORTALformfield::text('aijobsearcch',isset(wpjobportal::$_data['filter']['aijobsearcch']) ? wpjobportal::$_data['filter']['aijobsearcch'] : '',array('placeholder'=>esc_html(__("Ready to find your dream job? Let's get started",'wp-job-portal')), 'class'=>'wjportal-elegant-addon-filter-search-input-field')),WPJOBPORTAL_ALLOWED_TAGS); ?>
                                </div>
                                <span class="wjportal-filter-ai-searchfrm-discription"><?php echo esc_html(__('Search smarter – just type anything you know about the job: title, category, type, skills, or even a description!', 'wp-job-portal')) ?></span>
                                <div class="wjportal-filter-search-btn-wrp">
                                    <button type="submit" class="wjportal-filter-search-btn">
                                        <img class="wjportal-filter-search-field-icon" src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL) . '/includes/images/search-icon.png'; ?>" alt="<?php echo esc_attr(__('Search', 'wp-job-portal')) ?>" />
                                        <?php echo esc_html(__("Search Jobs", 'wp-job-portal')) ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                </div>
            <?php } ?>
            <input type="hidden" id="default_longitude" name="default_longitude" value="<?php echo esc_attr(wpjobportal::$_configuration['default_longitude']); ?>"/>
            <input type="hidden" id="default_latitude" name="default_latitude" value="<?php echo esc_attr(wpjobportal::$_configuration['default_latitude']); ?>"/>
            <input type="hidden" id="issearchform" name="issearchform" value="1"/>
            <input type="hidden" id="WPJOBPORTAL_form_search" name="WPJOBPORTAL_form_search" value="WPJOBPORTAL_SEARCH"/>
            <input type="hidden" id="wpjobportallay" name="wpjobportallay" value="jobs"/>
        </form>
    </div>
    <?php
    } else {
        echo wp_kses_post(wpjobportal::$_error_flag_message);
    } ?>
</div>
</div>
