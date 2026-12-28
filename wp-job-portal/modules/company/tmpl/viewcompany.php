<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
?>
<?php // 2.9.3 (board 3): page class for the Standard / Elegant company page rules. ?>
<div class="wjportal-main-up-wrapper<?php echo WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() ? ' wjportal-companyview-eleg' : ' wjportal-companyview-std'; ?>">
<?php
if ( !WPJOBPORTALincluder::getTemplate('templates/header', array('wpjobportal_module' => 'company')) ) {
    return;
}
//get Company id && Company Name

$wpjobportal_companyname = isset(wpjobportal::$_data[0]->name) ? wpjobportal::$_data[0]->name : '';
$wpjobportal_companyid = isset(wpjobportal::$_data[0]->id) ? wpjobportal::$_data[0]->id : '';
if (wpjobportal::$_error_flag == null) {
    // 2.9.2: the job and company views declare the same helper; declare it once.
    if (!function_exists('wpjobportal_getDataRow')) {
        function wpjobportal_getDataRow($title, $wpjobportal_value) {
            // A field the employer left blank used to print its label and a colon
            // with nothing after it. No answer is not an answer worth a row.
            if (trim(wp_strip_all_tags((string) $wpjobportal_value)) === '') {
                return '';
            }

            $wpjobportal_html = '<div class="wjportal-company-data">
                        <span class="wjportal-company-data-tit">' . $title . (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() ? '' : ':') . '</span>
                        <span class="wjportal-company-data-val">' . $wpjobportal_value . '</span>
                    </div>';
            return $wpjobportal_html;
        }
    }
    $wpjobportal_data_class = (isset(wpjobportal::$_data[2]['logo'])) ? 'two_column' : 'one_column';
    $wpjobportal_config_array = wpjobportal::$_data['config'];
    ?>
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <?php
        // 2.9.3 Elegant (board 3): the company name (the page heading) moves into the company card,
        // beside the logo; anything else the title template prints (breadcrumbs) stays here.
        $wpjobportal_cv_eleg = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
        ?>
        <div class="wjportal-page-header">
            <?php
                // 2.9.4 §12.151 (owner): Standard back link - owner "< My Companies", other signed-in users "< Dashboard".
                // §12.190 (owner, 8 Dec 2026): Elegant shows it too, like View Department / Folder / Cover Letter.
                if (isset(wpjobportal::$_data[0]) && is_object(wpjobportal::$_data[0])) {
                    $wpjobportal_cvb_me = (int) WPJOBPORTALincluder::getObjectClass('user')->uid();
                    if ($wpjobportal_cvb_me > 0 && isset(wpjobportal::$_data[0]->uid) && (int) wpjobportal::$_data[0]->uid === $wpjobportal_cvb_me) {
                        WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back', 'wpjobportal_back_url' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'company', 'wpjobportallt' => 'mycompanies')), 'wpjobportal_back_label' => __('My Companies', 'wp-job-portal')));
                    } elseif ($wpjobportal_cvb_me > 0) {
                        WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back'));
                    }
                }
                if ($wpjobportal_cv_eleg) { ob_start(); }
                WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'company', 'wpjobportal_layout' => 'company','wpjobportal_data' => wpjobportal::$_data[0],'wpjobportal_config_array' => $wpjobportal_config_array));
                if ($wpjobportal_cv_eleg) {
                    $wpjobportal_cv_title = ob_get_clean();
                    if (preg_match('#<h1 class="wjportal-page-heading">.*?</h1>#s', $wpjobportal_cv_title, $wpjobportal_cv_m)) {
                        wpjobportal::$_data['wpjp_company_h1'] = $wpjobportal_cv_m[0];
                        $wpjobportal_cv_title = str_replace($wpjobportal_cv_m[0], '', $wpjobportal_cv_title);
                    }
                    echo $wpjobportal_cv_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the title template's own escaped output
                }
            ?>
        </div>
        <?php
        $wpjobportal_extra_featured_class = '';
        if(!empty(wpjobportal::$_data[0]) && !empty(wpjobportal::$_data[0]->isfeaturedcompany) && wpjobportal::$_data[0]->isfeaturedcompany == 1){
            $wpjobportal_curdate = date_i18n('Y-m-d');
            $wpjobportal_featuredexpiry = date_i18n('Y-m-d', strtotime(wpjobportal::$_data[0]->endfeatureddate));
            if($wpjobportal_featuredexpiry >= $wpjobportal_curdate){
                $wpjobportal_extra_featured_class = 'wjportal-view-page-featured-flag';
            }
        }
        ?>
        <?php
        // 2.9.3 Elegant design (board 3): the company's newest open jobs, in a column beside the description.
        $wpjobportal_company_jobs = array();
        if ($wpjobportal_cv_eleg && is_numeric($wpjobportal_companyid)) {
            $wpjobportal_company_jobs = WPJOBPORTALincluder::getJSModel('job')->getJobsByCompany($wpjobportal_companyid, 6);
        }
        ?>
        <div class="wjportal-companydetail-wrapper <?php echo esc_attr($wpjobportal_extra_featured_class); echo !empty($wpjobportal_company_jobs) ? ' has-open-jobs-card' : ''; ?>">
            <?php
            /**
            * @param Details Section For Company View
            * @param config => admin Configuration
            **/

            WPJOBPORTALincluder::getTemplate('company/views/frontend/viewcompany',array(
                'wpjobportal_config_array' => $wpjobportal_config_array,
                'wpjobportal_data_class' => $wpjobportal_data_class,
                'wpjobportal_module' => 'company',
                'wpjobportal_config_array' => wpjobportal::$_data['config']
            ));
            // 2.9.3 Elegant design (board 3): the Open Jobs card (jobs read above).
            if (!empty($wpjobportal_company_jobs)) { ?>
                    <div class="wjportal-company-open-jobs">
                        <h2 class="wjportal-company-open-jobs-title"><?php echo esc_html(__('Open Jobs', 'wp-job-portal')); ?></h2>
                        <ul class="wjportal-company-open-jobs-list">
                            <?php foreach ($wpjobportal_company_jobs as $wpjobportal_cjob) { ?>
                                <li>
                                    <a class="wjportal-company-open-job" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'viewjob', 'wpjobportalid'=>$wpjobportal_cjob->jobaliasid))); ?>">
                                        <span class="wjportal-company-open-job-title"><?php echo esc_html($wpjobportal_cjob->title); ?></span>
                                        <span class="wjportal-company-open-job-meta"><?php echo esc_html(trim(wp_strip_all_tags(WPJOBPORTALincluder::getJSModel('city')->getLocationShort($wpjobportal_cjob->location)) . (!empty($wpjobportal_cjob->jobtypetitle) ? ' · ' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_cjob->jobtypetitle) : ''), ' ·')); ?></span>
                                    </a>
                                </li>
                            <?php } ?>
                        </ul>
                        <?php
                        // Board 3: "View All Jobs →" closes the card (the big button below the details is hidden in Elegant).
                        if (!empty($wpjobportal_config_array['comp_viewalljobs']) && $wpjobportal_config_array['comp_viewalljobs'] == 1) { ?>
                            <a class="wjportal-company-open-jobs-all" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'company'=>wpjobportal::$_data[0]->alias . '-' . wpjobportal::$_data[0]->id))); ?>"><?php echo esc_html(__('View All Jobs', 'wp-job-portal')); ?> <span aria-hidden="true">&rarr;</span></a>
                        <?php } ?>
                    </div>
            <?php }
            if (WPJOBPORTALincluder::getObjectClass('user')->isemployer() == 0) { ?>
                <div class="wjportal-job-btn-wrp">
                    <?php $wpjobportal_compalias = wpjobportal::$_data[0]->alias.'-'.wpjobportal::$_data[0]->id; ?>
                </div>
            <?php } ?>
            <?php // 2.9.3: the pay-to-view payment popup is printed once, by company/views/frontend/viewcompanydetail.php
            // (it was printed here too: two #payment-popup on the page). ?>
        </div>
    </div>
        <?php 
        } else {
            // Error Message Throw
            if(wpjobportal::$_error_flag_message !=''){
                echo wp_kses_post(wpjobportal::$_error_flag_message);
            }
        }
        ?>
</div>
