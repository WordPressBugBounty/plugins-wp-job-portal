<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * @param wpjob portal      job object - optional
*/
wpjobportal::$wpjobportal_data['layout_values']['map_field_enalbed'] = 0;
wpjobportal::$wpjobportal_data['layout_values']['tags_field_enalbed'] = 0;
?>
<!-- Popup Loading For Job Apply -->
<div id="wjportal-popup-background"></div>
<div id="wjportal-listpopup" class="wjportal-popup-wrp">
    <div class="wjportal-popup-cnt">
        <img id="wjportal-popup-close-btn" alt="<?php echo esc_attr__('Close', 'wp-job-portal'); ?>" src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/popup-close.png">
        <div class="wjportal-popup-title">
            <span class="wjportal-popup-title2"></span>
        </div>
        <div class="wjportal-popup-contentarea"></div>
    </div>
</div>
<!-- Popup Ends there -->
<!-- Page Title View Job  -->
<?php
// 2.9.3: the job title is the page heading (both designs). Work out the
// "New" badge here so the heading can show it next to the title.
$wpjobportal_heading_new_badge = false;
if (in_array('joblistingenhancer', wpjobportal::$_active_addons)) {
    $wpjobportal_heading_badge_days = (int) wpjobportal::$_config->getConfigValue('job_new_badge_days');
    if (!empty($wpjobportal_heading_badge_days) && !empty($wpjobportal_job->created)) {
        $wpjobportal_heading_days_old = round((current_time('timestamp') - strtotime($wpjobportal_job->created)) / (60 * 60 * 24));
        $wpjobportal_heading_new_badge = ($wpjobportal_heading_days_old <= $wpjobportal_heading_badge_days);
    }
}
// When the heading is shown it carries the title, so the card below does not repeat it.
$wpjobportal_title_in_heading = (wpjobportal::$_config->getConfigurationByConfigName('show_wpjobportal_page_title') == 1) ? ' wjportal-title-in-heading' : '';
?>
<?php
// 2.9.3 Elegant (board 2): the heading is printed inside the top band, beside the logo; Standard keeps it here.
$wpjobportal_jp_elegant = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
ob_start(); ?>
<div class="wjportal-page-header">
    <?php
    // 2.9.4 §12.151 (owner): every Standard view page has a back link - the job's owner "< My Jobs", other signed-in users
    // "< Dashboard", visitors none (as View Cover Letter / View Resume).
    if (!$wpjobportal_jp_elegant) {
        $wpjobportal_jt_me = (int) WPJOBPORTALincluder::getObjectClass('user')->uid();
        if ($wpjobportal_jt_me > 0 && isset($wpjobportal_job->uid) && (int) $wpjobportal_job->uid === $wpjobportal_jt_me) {
            WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back', 'wpjobportal_back_url' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'myjobs')), 'wpjobportal_back_label' => __('My Jobs', 'wp-job-portal')));
        } elseif ($wpjobportal_jt_me > 0) {
            WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back'));
        }
    }
    WPJOBPORTALincluder::getTemplate('templates/pagetitle',array(
        'wpjobportal_module' => 'job'
        ,'wpjobportal_layout' => 'jobdetail'
        ,'wpjobportal_job' => $wpjobportal_job
        ,'wpjobportal_new_badge' => $wpjobportal_heading_new_badge
    )); ?>
</div>
<?php $wpjobportal_page_header_html = ob_get_clean();
if (!$wpjobportal_jp_elegant) { echo $wpjobportal_page_header_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the pagetitle template
} ?>
<!-- Page Title Ends there -->

<div class="wjportal-jobdetail-wrapper<?php echo esc_attr($wpjobportal_title_in_heading); ?>">
    <?php
    /**
    * @param template redirection 
    * Frontend => detail with icon
    * # case Upper detail =>job_seeker
    **/
    $wpjobportal_comapny_listing_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingData(1);
    $wpjobportal_job_listing_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingData(2);
    ?>
    <?php
    // 2.9.3: Elegant job page breadcrumb "Jobs / <category>" (board 2).
    if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
        $wpjobportal_bc_cat = '';
        if (!empty($wpjobportal_job->jobcategory) && !empty($wpjobportal_job->cat_title)) {
            $wpjobportal_bc_alias = wpjobportal::$_db->get_var(wpjobportal::$_db->prepare("SELECT alias FROM `" . wpjobportal::$_db->prefix . "wj_portal_categories` WHERE id = %d", (int) $wpjobportal_job->jobcategory));
            if (!empty($wpjobportal_bc_alias)) {
                $wpjobportal_bc_cat = '<a href="' . esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'category'=>$wpjobportal_bc_alias . '-' . (int) $wpjobportal_job->jobcategory))) . '">' . wpjobportal::wpjobportal_categoryNameHtml($wpjobportal_job->cat_title) . '</a>';
            }
        } ?>
        <div class="wjportal-job-hero">
        <nav class="wjportal-job-breadcrumb" aria-label="<?php echo esc_attr(__('Breadcrumb', 'wp-job-portal')); ?>">
            <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs'))); ?>"><?php echo esc_html(__('Jobs', 'wp-job-portal')); ?></a>
            <?php if ($wpjobportal_bc_cat !== '') { ?><span aria-hidden="true">/</span><?php echo wp_kses($wpjobportal_bc_cat, WPJOBPORTAL_ALLOWED_TAGS); } ?>
        </nav>
    <?php } ?>
    <?php ob_start(); // the company card: in the top band (Elegant) or at the top of the main column (Standard) ?>
            <div class="wjportal-job-company-wrp">
                <?php
                /**
                * @param template redirection 
                * Frontend => file logo
                * # case logo
                **/
                    WPJOBPORTALincluder::getTemplate('job/views/frontend/logo',array(
                        'wpjobportal_job' => $wpjobportal_job,
                        'wpjobportal_layout' => 'logo'
                    ));
                ?>
                <div class="wjportal-job-company-cnt">
                    <?php if ($wpjobportal_jp_elegant) { echo $wpjobportal_page_header_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the pagetitle template
                    } ?>
                    <div class="wjportal-view-job-title-wrp">
                        <?php echo esc_html($wpjobportal_job->title);

                        if(in_array('joblistingenhancer',wpjobportal::$_active_addons)){
                            $wpjobportal_new_badge_days = (int) wpjobportal::$_config->getConfigValue('job_new_badge_days');
                            $wpjobportal_is_new_job = false;
                            if(!empty($wpjobportal_new_badge_days)){ // to handle no badge case 'vakue will be zero'
                                if (!empty($wpjobportal_job->created)) {
                                    $wpjobportal_job_created_timestamp = strtotime($wpjobportal_job->created);
                                    $wpjobportal_current_timestamp = current_time('timestamp');
                                    $wpjobportal_days_old = round(($wpjobportal_current_timestamp - $wpjobportal_job_created_timestamp) / (60 * 60 * 24));
                                    if ($wpjobportal_days_old <= $wpjobportal_new_badge_days) {
                                        $wpjobportal_is_new_job = true;
                                    }
                                }


                                if ($wpjobportal_is_new_job){ ?>
                                    <span class="wpjp-badge-new">
                                        <?php echo esc_html__('New', 'wp-job-portal'); ?>
                                    </span>
                                <?php
                                }
                            }
                        }

                    ?>
                    </div>
                    <?php

                    // urgent badge
                    if(in_array('joblistingenhancer',wpjobportal::$_active_addons)){
                        $wpjobportal_is_urgent_job = false;
                        //  check for published field
                        if(isset($wpjobportal_job_listing_fields['is_urgent']) && $wpjobportal_job_listing_fields['is_urgent'] !='' ){
                            if (isset($wpjobportal_job->is_urgent) && $wpjobportal_job->is_urgent == 1) {
                                $wpjobportal_is_urgent_job = true;
                            }
                            if ($wpjobportal_is_urgent_job) { ?>
                            <span class="wpjp-badge-urgent-flag">
                                <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                                <?php echo esc_html__('Urgent', 'wp-job-portal'); ?>
                            </span>
                            <?php
                            }
                        }
                    }

                    do_action('wpjobportal_credit_addons_feature_job_popup_for_emp',$wpjobportal_job); ?>
                    <div class="wjportal-job-company-info">
                        <?php 
                        if(in_array('multicompany', wpjobportal::$_active_addons)){
                            $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'multicompany', 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_job->companyid));
                        }else{
                            $wpjobportal_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_job->companyid));
                        }
                        ?>
                        <?php if (wpjobportal::$_config->getConfigValue('comp_name')) { ?>
                            <a class="wjportal-job-company-name" href="<?php echo esc_url($wpjobportal_url);?>">
                                <?php echo esc_html($wpjobportal_job->companyname); ?>
                            </a>
                        <?php }?>
                        <?php // 2.9.3: Elegant "Posted ... ago" beside the company name (board 2).
                        if (!empty($wpjobportal_job->created) && WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) { ?>
                            <span class="wjportal-job-posted-ago"><?php echo esc_html(sprintf(/* translators: %s: how long ago, e.g. 3 days */ __('Posted %s ago', 'wp-job-portal'), human_time_diff(strtotime($wpjobportal_job->created), strtotime(date_i18n('Y-m-d H:i:s'))))); ?></span>
                        <?php } ?>
                    </div>
                    <?php

                    if(isset($wpjobportal_job) && !empty($wpjobportal_job->companyemail)) :
                        $wpjobportal_config_array = wpjobportal::$_data['config'];
                        if ($wpjobportal_config_array['comp_email_address'] == 1) :
                            if(isset($wpjobportal_comapny_listing_fields['contactemail']) && $wpjobportal_comapny_listing_fields['contactemail'] !='' ){
                    ?>
                                <div class="wjportal-job-company-info">
                                    <span class="wjportal-job-company-info-tit"><?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_comapny_listing_fields['contactemail'])); ?>:</span>
                                    <span class="wjportal-job-company-info-val"><?php echo esc_html($wpjobportal_job->companyemail); ?></span>
                                </div>
                        <?php } ?>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php
                        if(isset($wpjobportal_comapny_listing_fields['url']) && $wpjobportal_comapny_listing_fields['url'] !='' ){
                            if(isset($wpjobportal_job) && !empty($wpjobportal_job->url)) :?>
                                <div class="wjportal-job-company-info">
                                    <span class="wjportal-job-company-info-tit"><?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_comapny_listing_fields['url'])); ?>:</span>
                                    <span class="wjportal-job-company-info-val"><?php echo esc_html($wpjobportal_job->companyurl); ?></span>
                                </div>
                    <?php endif; ?>
                    <?php } ?>

                </div>
                <?php
                // 2.9.3: Elegant job page (mockup board 2): Location, Job Type, Salary and Category as tiles in the
                // banner. Same published-field rules as Basic Info, which hides these three rows in Elegant.
                if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
                    $wpjobportal_pf = isset(wpjobportal::$wpjobportal_data['published_fields']) ? wpjobportal::$wpjobportal_data['published_fields'] : array();
                    $wpjobportal_tiles = array();
                    if (isset($wpjobportal_pf['city']) && !empty($wpjobportal_job->multicity)) {
                        $wpjobportal_tiles[] = array('location', __('Location', 'wp-job-portal'), WPJOBPORTALincluder::getJSModel('city')->getLocationListHtml($wpjobportal_job->multicity));
                    }
                    if (isset($wpjobportal_pf['jobtype']) && !empty($wpjobportal_job->jobtypetitle)) {
                        $wpjobportal_tiles[] = array('jobtype', __('Job Type', 'wp-job-portal'), esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->jobtypetitle)));
                    }
                    if (isset($wpjobportal_pf['jobsalaryrange'])) {
                        $wpjobportal_tile_salary = (string) wpjobportal::$_common->getSalaryRangeView($wpjobportal_job->salarytype, $wpjobportal_job->salarymin, $wpjobportal_job->salarymax, $wpjobportal_job->currency);
                        if ($wpjobportal_tile_salary !== '') {
                            $wpjobportal_tile_salary = wp_kses($wpjobportal_tile_salary, WPJOBPORTAL_ALLOWED_TAGS);
                            if (($wpjobportal_job->salarytype == 2 || $wpjobportal_job->salarytype == 3) && !empty($wpjobportal_job->srangetypetitle)) {
                                $wpjobportal_tile_salary .= ' / ' . esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->srangetypetitle));
                            }
                            $wpjobportal_tiles[] = array('salary', __('Salary', 'wp-job-portal'), $wpjobportal_tile_salary);
                        }
                    }
                    if (isset($wpjobportal_pf['jobcategory']) && !empty($wpjobportal_job->cat_title)) {
                        $wpjobportal_tiles[] = array('category', __('Category', 'wp-job-portal'), wpjobportal::wpjobportal_categoryNameHtml($wpjobportal_job->cat_title));
                    }
                    if (!empty($wpjobportal_tiles)) { ?>
                        <div class="wjportal-job-fact-tiles">
                            <?php foreach ($wpjobportal_tiles as $wpjobportal_tile) { ?>
                                <div class="wjportal-job-fact-tile wjportal-job-fact-tile-<?php echo esc_attr($wpjobportal_tile[0]); ?>">
                                    <span class="wjportal-job-fact-tile-tit"><?php echo esc_html($wpjobportal_tile[1]); ?></span>
                                    <span class="wjportal-job-fact-tile-val"><?php echo wp_kses($wpjobportal_tile[2], WPJOBPORTAL_ALLOWED_TAGS + array('details' => array('class' => array()), 'summary' => array('class' => array()))); ?></span>
                                </div>
                            <?php } ?>
                        </div>
                    <?php }
                } ?>

            </div>
    <?php
    $wpjobportal_company_html = ob_get_clean();
    if ($wpjobportal_jp_elegant) {
        echo $wpjobportal_company_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped as it was built above
        echo '</div>'; // .wjportal-job-hero
    }
    // About the company: built once; in the main column (Elegant, board 2) or in the sidebar (Standard).
    ob_start(); ?>
            <div class="wjportal-job-detail-about-company-wrap" >

                <div class="wjportal-job-detail-about-company-title" >
                    <?php
                        if ($wpjobportal_jp_elegant) {
                            echo esc_html(__('About The Company','wp-job-portal')); // 2.9.3 Elegant (board 2): the name sits in the row below
                        } else {
                            echo esc_html(__('About','wp-job-portal')). " " .esc_html($wpjobportal_job->companyname);
                        }
                    ?>
                </div>
                <?php if ($wpjobportal_jp_elegant) {
                    // 2.9.3 Elegant (board 2): letters tile + company name, the two links under the name.
                    ob_start();
                } else { ?>
                <div class="wjportal-job-detail-about-company-description" >
                    <?php echo esc_html( wp_trim_words( $wpjobportal_job->company_desc, 30, '...' ) ); ?>
                </div>
                <?php } ?>
                <div class="wjportal-job-detail-about-company-buttons-wrap" >
                    <div class="wjportal-company-btn-wrp">
                         <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_job->companyid))); ?>" class="wjportal-company-view-company-btn" title="<?php echo esc_attr(__('View Company', 'wp-job-portal')); ?>"><?php echo esc_html(__('View Company', 'wp-job-portal')); ?></a>
                    </div>
                    <?php
                    $wpjobportal_config_array = wpjobportal::$_data['config'];
                    if ($wpjobportal_config_array['comp_viewalljobs']==1 && !empty(wpjobportal::$_data['0'])) {
                        $wpjobportal_compalias = wpjobportal::$_data[0]->companyalias.'-'.wpjobportal::$_data[0]->companyid;
                        ?>
                       <div class="wjportal-company-btn-wrp-viewjobs">
                            <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'company'=>$wpjobportal_compalias))); ?>" class="wjportal-company-view-all-jobs-btn" title="<?php echo esc_attr(__('View Company Jobs', 'wp-job-portal')); ?>"><?php echo esc_html(__('View Company Jobs', 'wp-job-portal')); ?></a>
                       </div>
                       <?php
                    }
                        ?>

            </div>
            <?php if ($wpjobportal_jp_elegant) {
                $wpjobportal_about_links = ob_get_clean();
                $wpjobportal_about_ini = WPJOBPORTALincluder::getJSModel('common')->getCompanyInitials($wpjobportal_job->companyname); ?>
                <div class="wjportal-job-about-row">
                    <?php if (!empty($wpjobportal_job->logofilename)) { // 1 Dec 2026 (owner): the logo when there is one, else the letters ?>
                    <span class="wjportal-job-about-logo wjportal-has-logo" aria-hidden="true"><img src="<?php echo esc_url(WPJOBPORTALincluder::getJSModel('company')->getLogoUrl($wpjobportal_job->companyid, $wpjobportal_job->logofilename)); ?>" alt="" /></span>
                    <?php } else { ?>
                    <span class="wjportal-job-about-logo" aria-hidden="true"><?php echo esc_html($wpjobportal_about_ini); ?></span>
                    <?php } ?>
                    <div class="wjportal-job-about-id">
                        <span class="wjportal-job-about-name"><?php echo esc_html($wpjobportal_job->companyname); ?></span>
                        <?php echo $wpjobportal_about_links; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built above ?>
                    </div>
                </div>
                <div class="wjportal-job-detail-about-company-description" >
                    <?php echo esc_html( wp_trim_words( $wpjobportal_job->company_desc, 30, '...' ) ); ?>
                </div>
            <?php } ?>
    </div>
    <?php $wpjobportal_about_html = ob_get_clean(); ?>
    <div class="wjportal-company-job-viewjob-wrp">
        <div class="wjportal-company-job-viewjob-leftwrp">
            <?php if (!$wpjobportal_jp_elegant) { echo $wpjobportal_company_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped as it was built above
            } ?>
            <div class="wjportal-job-data-wrp">
                <?php
                /**
                * @param template redirection 
                * Frontend => View Body Data 
                * # case detail body
                **/
                    WPJOBPORTALincluder::getTemplate('job/views/frontend/title',array(
                        'wpjobportal_job' => $wpjobportal_job,
                        'wpjobportal_jobfields' => $wpjobportal_jobfields,
                        'wpjobportal_layout' => 'detailbody'
                    ));
                ?> 
            </div>
                <?php
                if(wpjobportal::$wpjobportal_data['layout_values']['map_field_enalbed'] == 1) { ?>
                    <div class="wjportal-job-data-map-wrp"> <?php
                        do_action('wpjobportal_addons_addressdata_jobview',$wpjobportal_job); ?>
                    </div>
                    <?php
                }

                if(wpjobportal::$wpjobportal_data['layout_values']['tags_field_enalbed'] == 1 && wpjobportal::$_data[0]->tags != '') { ?>
                    <div class="wjportal-job-data-tags-wrp">
                        <?php
                        do_action('wpjobportal_credit_addons_search_job_ref_tags',$wpjobportal_job); ?>
                    </div> <?php
                }

            // job apply form
                    // D-8: a closed job has no apply form. Its "No longer accepting
                    // applications" label is already shown where the Apply button goes
                    // (title.php), so it is not printed a second time here (finding 28).
                    if (!WPJOBPORTALincluder::getJSModel('job')->isJobClosedForApplications($wpjobportal_job)) {
                        WPJOBPORTALincluder::getTemplate('job/views/frontend/jobapply', array('wpjobportal_job' => $wpjobportal_job));
                    }
            ?>
            <?php if ($wpjobportal_jp_elegant) { echo $wpjobportal_about_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built
            } ?>
            <div class="wjportal-job-btn-wrp">
                <?php
                /**
                * @param template redirection 
                * Frontend => View btn Job View 
                * # case apply
                **/
                    // design upgraded
                    // WPJOBPORTALincluder::getTemplate('job/views/frontend/title',array(
                    //     'wpjobportal_job' => $wpjobportal_job,
                    //     'wpjobportal_layout' => 'apply'
                    // ));
                ?>
            </div>
        </div>
        <div class="wjportal-company-job-viewjob-rightwrp"> 
            <?php
            /**
            * @param template redirection
            * Frontend => View Body Data
            * # case apply lower btn
            *
            * 2.9.3: the box was printed even when it had nothing in it (an employer, a
            * closed job), which left an empty white card above "Basic Info". It is now
            * printed only when it has a button, a form, a link or some text.
            **/
            ob_start();
                WPJOBPORTALincluder::getTemplate('job/views/frontend/title',array(
                    'wpjobportal_job' => $wpjobportal_job,
                    'wpjobportal_layout' => 'apply1'
                ));
            $wpjobportal_apply_html = (string) ob_get_clean();
            $wpjobportal_apply_visible = trim(wp_strip_all_tags(preg_replace('/<!--.*?-->/s', '', $wpjobportal_apply_html))) !== ''
                || preg_match('/<(a|button|form|input|select|textarea|img)\b/i', $wpjobportal_apply_html);
            if ($wpjobportal_apply_visible) { ?>
            <div class="wjportal-job-company-btn-wrp">
                <?php echo $wpjobportal_apply_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup escaped by the apply1 template. ?>
            </div>
            <?php } ?>

            <?php 
            WPJOBPORTALincluder::getTemplate('job/views/frontend/title',array(
                'wpjobportal_job' => $wpjobportal_job,
                'wpjobportal_layout' =>'job_seeker'
            )); ?>

            <?php if (!$wpjobportal_jp_elegant) { echo $wpjobportal_about_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built
            } ?>
</div>
