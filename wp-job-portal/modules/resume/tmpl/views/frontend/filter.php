<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
* 
*/
?>
<?php
switch ($wpjobportal_filter) {
    case 'resume':
    ?>
        <?php
        // 2.9.3 Elegant My Resumes (board 7): a "Sort By" label and the order in words beside the arrow.
        // Printed in Elegant only and shown only on that page (CSS); other lists that share this filter look as before.
        $wpjobportal_rs_eleg = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
        $wpjobportal_rs_dir = '';
        if ($wpjobportal_rs_eleg) {
            $wpjobportal_rs_on = isset(wpjobportal::$_data['combosort']) ? (string) wpjobportal::$_data['combosort'] : '';
            $wpjobportal_rs_asc = (isset(wpjobportal::$_data['sortby']) && wpjobportal::$_data['sortby'] == 1);
            if ($wpjobportal_rs_on === '' || $wpjobportal_rs_on === '6') {
                $wpjobportal_rs_dir = $wpjobportal_rs_asc ? __('Oldest First', 'wp-job-portal') : __('Newest First', 'wp-job-portal');
            } else {
                $wpjobportal_rs_dir = $wpjobportal_rs_asc ? __('Ascending', 'wp-job-portal') : __('Descending', 'wp-job-portal');
            }
        }
        ?>
        <div id="resume-list-navebar" class="wjportal-filter-wrp">
            <div class="wjportal-filter">
                <?php if ($wpjobportal_rs_eleg) { ?><label class="wjportal-resume-sort-label" for="sorting"><?php echo esc_html(__('Sort By', 'wp-job-portal')); ?></label><?php } ?>
                <?php echo wp_kses(WPJOBPORTALformfield::select('sorting', $wpjobportal_sortbylist, isset(wpjobportal::$_data['combosort']) ? wpjobportal::$_data['combosort'] : null,esc_html(__("Default",'wp-job-portal')),array('aria-label'=>esc_attr__('Sort by', 'wp-job-portal'),'onchange'=>'changeCombo()')), WPJOBPORTAL_ALLOWED_TAGS); ?>
            </div>
        <div class="wjportal-filter-image">
            <a class="sort-icon" href="#" data-image1="<?php echo esc_attr($wpjobportal_image1); ?>" data-image2="<?php echo esc_attr($wpjobportal_image2); ?>" data-sortby="<?php echo esc_attr(wpjobportal::$_data['sortby']); ?>"><img alt="<?php echo esc_attr__('Change sort order', 'wp-job-portal'); ?>" id="sortingimage" src="<?php echo esc_url($wpjobportal_image); ?>" /><?php if ($wpjobportal_rs_dir !== '') { ?><span class="wjportal-resume-sort-dir"><?php echo esc_html($wpjobportal_rs_dir); ?></span><?php } ?></a>
        </div>
    </div>
        <?php
    break;

    case 'airesumesearch':
        //do_action('wpjobportal_addons_airesumesearch_field');
        $wpjobportal_html = '';
        $wpjobportal_html.='<div class="wjportal-filter-ai-searchfrm-wrp">
                    <div class="wjportal-ai-searchfrm-logo-wrp">
                        <img class="wjportal-ai-searchfrm-logo" src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . '/includes/images/ai-icon.png " alt="' . esc_attr(__('AI Search', 'wp-job-portal')) . '" />
                    </div>
                 ';
            $wpjobportal_html.='<div class="wjportal-aifilter-search-wrp">
                <span class="wjportal-filter-ai-searchfrm-title">' . esc_html(__('Find your next star hire with AI-driven resume search', 'wp-job-portal')) . '</span>
             ';
            // Hide job title filter based on shortcode option
                $wpjobportal_html.='    <div class="wjportal-filter-search-field-wrp">
                            '. WPJOBPORTALformfield::text('airesumesearcch',isset(wpjobportal::$_data['filter']['airesumesearcch']) ? wpjobportal::$_data['filter']['airesumesearcch'] : '',array('placeholder'=>esc_html(__("Ready to find your potential employee? Let's get started",'wp-job-portal')), 'class'=>'wjportal-filter-search-input-field')).'
                        </div>';
            $wpjobportal_html.='    <div class="wjportal-filter-search-btn-wrp">
                            <button type="submit" class="wjportal-filter-search-btn">
                                <img class="wjportal-filter-search-field-icon" src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . '/includes/images/search-icon.png " alt="' . esc_attr(__('Search', 'wp-job-portal')) . '" />
                                ' . esc_html(__('Search Resumes', 'wp-job-portal')) . '
                            </button>
                        </div>';
                //$wpjobportal_html.='        <span class="wjportal-filter-ai-searchfrm-discription">' . esc_html(__('Start typing what you know – our AI will help you find the best matching resumes.', 'wp-job-portal')) . '</span>';
                $wpjobportal_html.='
                </div>
        </div>';
        $wpjobportal_html .= WPJOBPORTALformfield::hidden('wpjobportallay' , 'resumes');
        $wpjobportal_html .= WPJOBPORTALformfield::hidden('WPJOBPORTAL_form_search' , 'WPJOBPORTAL_SEARCH');
        echo wp_kses($wpjobportal_html,WPJOBPORTAL_ALLOWED_TAGS);
    break;
}
