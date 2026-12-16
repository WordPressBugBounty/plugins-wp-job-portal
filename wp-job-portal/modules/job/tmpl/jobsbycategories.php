<?php
if (!defined('ABSPATH'))
die('Restricted Access');
?>
<?php
// 2.9.3 Elegant design (owner 3 Dec 2026: same design as Resume By Categories, board 13 v4): shared markup in
// templates/eleg-bycategories.php. Standard below is unchanged.
if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
    WPJOBPORTALincluder::getTemplate('templates/eleg-bycategories', array('wpjobportal_part' => 'page', 'wpjobportal_kind' => 'job'));
} else { // Standard design: unchanged markup below.
?>
<div class="wjportal-main-up-wrapper wjportal-catpage-std">
<?php
$wpjobportal_msgkey = WPJOBPORTALincluder::getJSModel('job')->getMessagekey();
WPJOBPORTALMessages::getLayoutMessage($wpjobportal_msgkey);

//WPJOBPORTALbreadcrumbs::getBreadcrumbs();
//include_once(WPJOBPORTAL_PLUGIN_PATH . 'includes/header.php');
?>
<div class="wjportal-main-wrapper wjportal-clearfix">
    <?php if (wpjobportal::$_error_flag == null) { ?>
        <div class="wjportal-page-header">
            <div class="wjportal-page-header-cnt">
            <?php
                $wpjobportal_bl_user = WPJOBPORTALincluder::getObjectClass('user'); // 2.9.4 (owner, 8 Dec 2026): "‹ Dashboard" as on Newest Jobs - signed-in job seekers and employers only
                if ($wpjobportal_bl_user->isjobseeker() || $wpjobportal_bl_user->isemployer()) {
                    WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back'));
                }
                WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'jobbycatagory','wpjobportal_layout'=>'jobbycatagory'));
            ?>
            </div>
            <?php if (!empty(wpjobportal::$_data[0])) { // 2.9.3 Standard (board 13, owner A 3 Dec 2026): find a category - filters the tiles on this page ?>
                <label class="wjportal-cat-search">
                    <span class="wjportal-cat-search-txt"><?php echo esc_html__('Find a category', 'wp-job-portal'); ?></span>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.3-4.3"></path></svg>
                    <input type="search" class="wjportal-cat-search-input" placeholder="<?php echo esc_attr__('Find a category', 'wp-job-portal'); ?>" autocomplete="off">
                </label>
            <?php } ?>
        </div>
        <div id="wjportal-popup-background"></div>
        <div id="wjportal-listpopup" class="wjportal-popup-wrp wjportal-job-by-catg-popup">
            <div class="wjportal-popup-cnt">
                <img id="wjportal-popup-close-btn" alt="<?php echo esc_attr__('Close', 'wp-job-portal'); ?>" src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/popup-close.png">
                <div class="wjportal-popup-title">
                    <span class="wjportal-popup-title2"></span>
                </div>
                <div class="wjportal-popup-contentarea"></div>
            </div>
        </div>
            <?php
                $wpjobportal_number = 3;
                if(wpjobportal::$_data['config']['categories_colsperrow'] != ''){ // to handle float value in configuration
                    $wpjobportal_number = ceil(wpjobportal::$_data['config']['categories_colsperrow']);
                }
                if ($wpjobportal_number < 1 || $wpjobportal_number > 100) {
                    $wpjobportal_number = 3; // by default set to 3
                }
                // The grid takes its column count from here; narrower screens cap it at two, then one.
                echo '<div id="wpjobportal-wrapper" class="wjportal-by-categories-main-wrp wjportal-job-by-categories-wrp" style="--wpjp-cat-cols: ' . esc_attr($wpjobportal_number) . '; --wpjp-cat-cols-md: ' . esc_attr(min($wpjobportal_number, 2)) . ';">';
                $wpjobportal_width = 100 / $wpjobportal_number;
                $wpjobportal_count = 0;
                if (isset(wpjobportal::$_data[0]) && !empty(wpjobportal::$_data[0])) {
                    foreach (wpjobportal::$_data[0] AS $wpjobportal_jobsByCategories) {
                        if (($wpjobportal_count % $wpjobportal_number) == 0) {
                            if ($wpjobportal_count == 0)
                                echo '<div class="wjportal-by-categories-row-wrp">';
                            else
                                echo '</div><div class="wjportal-by-categories-row-wrp">';
                        }
                        ?>
                        <?php $wpjobportal_cat_total = (int) $wpjobportal_jobsByCategories->totaljobs + (int) $wpjobportal_jobsByCategories->total_sub_jobs; // 2.9.3 Standard count pill + filled tile ?>
                <div class="wjportal-by-category-wrp<?php echo (wpjobportal::$_data['config']['categories_numberofjobs'] == 1 && $wpjobportal_cat_total > 0) ? ' is-filled' : ''; ?>" style="width: calc(<?php echo esc_attr($wpjobportal_width); ?>% - 10px);" data-id="<?php echo esc_attr($wpjobportal_jobsByCategories->aliasid); ?>">
                            <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'category'=>$wpjobportal_jobsByCategories->aliasid))); ?>">
                                <div class="wjportal-by-category-item">
                                    <span class="wjportal-cat-folder" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" focusable="false"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg></span>
                                    <span class="wjportal-by-category-item-title">
                                        <?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_jobsByCategories->cat_title)); ?>
                                    </span>
                                    <?php if(wpjobportal::$_data['config']['categories_numberofjobs'] == 1){ ?>
                                        <span class="wjportal-by-category-item-number"><?php echo esc_html($wpjobportal_cat_total); ?></span>
                                    <?php } ?>
                                </div>
                            </a>
                            <?php
                                $wpjobportal_config_array = WPJOBPORTALincluder::getJSModel('configuration')->getConfigByFor('category');
                                $wpjobportal_subcategory_limit = 3;
                                if($wpjobportal_config_array['subcategory_limit'] != ''){ // to handle float value in configuration
                                    $wpjobportal_subcategory_limit = ceil($wpjobportal_config_array['subcategory_limit']);
                                }
                                if (!empty($wpjobportal_jobsByCategories->subcat)) {
                                    $wpjobportal_html = '<div class="wjportal-by-sub-catagory" style="display:none;">';
                                    $wpjobportal_subcount = 0;
                                    foreach ($wpjobportal_jobsByCategories->subcat AS $cat) {
                                        //$wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'resumes', 'category'=>$cat->aliasid));
                                        $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'category'=>$cat->aliasid));
                                        $wpjobportal_html .= '  <div class="wjportal-by-category-wrp" style="width:100%;">
                                                        <a href="' . esc_url($wpjobportal_link) . '">
                                                            <div class="wjportal-by-category-item">
                                                                <span class="wjportal-by-category-item-title">' . wpjobportal::wpjobportal_getVariableValue($cat->cat_title) . '</span>';
                                                                if($wpjobportal_config_array['categories_numberofjobs'] == 1){
                                                                    $wpjobportal_html .= '<span class="wjportal-by-category-item-number">' . esc_html($cat->totaljobs) . '</span>';
                                                                }
                                        $wpjobportal_html .=    '       </div>
                                                        </a>
                                                    </div>';
                                        $wpjobportal_subcount++;
                                    }
                                    if ($wpjobportal_subcount >= $wpjobportal_subcategory_limit) {
                                        $wpjobportal_html .= '  <div class="wjportal-by-category-item-btn-wrp">
                                                        <a href="#" class="wjportal-by-category-item-btn" onclick="getPopupAjax(\'' . esc_js($wpjobportal_jobsByCategories->aliasid) . '\', \'' . esc_js(wpjobportal::wpjobportal_getVariableValue($wpjobportal_jobsByCategories->cat_title)) . '\');">' . __('Show More', 'wp-job-portal') . '</a>
                                                    </div>';
                                    }
                                    $wpjobportal_html .= '</div>';
                                    echo wp_kses($wpjobportal_html, WPJOBPORTAL_ALLOWED_TAGS);
                                }
                            ?>
                        </div>
                        <?php
                        $wpjobportal_count++;
                    }
                    echo '</div>';
                    // 2.9.3 Standard: shown by the Find a category box when nothing matches
                    echo '<div class="wjportal-cat-nomatch" hidden><span class="wjportal-cat-nomatch-title">' . esc_html__('No Record Found', 'wp-job-portal') . '</span></div>';
                } else {
                    WPJOBPORTALlayout::getNoRecordFound();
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
<?php } // end Standard design ?>
