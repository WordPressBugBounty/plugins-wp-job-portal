<?php
if (!defined('ABSPATH')) die('Restricted Access');

$wpjobportal_companies = isset(wpjobportal::$_data[0]) && is_array(wpjobportal::$_data[0]) ? wpjobportal::$_data[0] : array();
?>
<div class="wjportal-main-up-wrapper wjportal-listpage wjportal-mycompanies-page">
<div class="wjportal-main-wrapper wjportal-clearfix">
    <div class="wjportal-page-header">
        <div class="wjportal-page-header-cnt">
            <?php 
                WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back')); // 2.9.3 one page head (owner A, 1 Dec)
                if (!WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'company','wpjobportal_layout' => 'mycompany'))){
                    return;
                }
                if (wpjobportal::$_error_flag == null) { WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'sub', 'wpjobportal_sub' => (isset(wpjobportal::$_data['total']) ? sprintf(_n('%s company', '%s companies', (int) wpjobportal::$_data['total'], 'wp-job-portal'), number_format_i18n((int) wpjobportal::$_data['total'])) : ''))); }
                
            ?>
        </div>
        <div class="wjportal-header-actions">
            <div class="wjportal-act-btn-wrp">
                <?php
                if(wpjobportal::$_error_flag == null && WPJOBPORTALincluder::getObjectClass('user')->isemployer()){
                    if(in_array('multicompany',wpjobportal::$_active_addons)){
                        echo '<a class="wjportal-act-btn" href="'.esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'multicompany', 'wpjobportallt'=>'addcompany'))).'"><i class="fa fa-plus"></i>'.esc_html(__('Add New','wp-job-portal')) .' '. esc_html(__('Company', 'wp-job-portal')) .'</a> ';
                    }else{
                        echo '<a class="wjportal-act-btn" href="'.esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'addcompany'))).'"><i class="fa fa-plus"></i>'.esc_html(__('Add New','wp-job-portal')) .' '. esc_html(__('Company', 'wp-job-portal')) .'</a> ';
                    }
                }
                ?>
            </div>
        </div>
        <?php
        if ( !WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_hold_messages' => 1, 'wpjobportal_module' => 'company')) ) {
                return;
        }
        ?>
    </div>
    <?php WPJOBPORTALMessages::printHeldLayoutMessage(); // 2.9.4 Standard: messages under the heading line ?>
    <div class="wjportal-company-list-wrapper wjportal-my-company-wrp">
        <?php
        if (!empty($wpjobportal_companies)) {
            //////******Data Listing*********//////
            foreach ($wpjobportal_companies AS $wpjobportal_company) {
               WPJOBPORTALincluder::getTemplate('company/views/frontend/mycompany', array( // 2.9.3 My Jobs style card (owner A, 1 Dec)
                   'wpjobportal_company' => $wpjobportal_company,
                   'wpjobportal_module' => 'company',
                   'wpjobportal_layout' => 'control'
                ));
            }
            ///**pagination Calling*******///
            if (wpjobportal::$_data[1]) {
                WPJOBPORTALincluder::getTemplate('templates/pagination',array(
                    'pagination' => wpjobportal::$_data[1],
                    'wpjobportal_module' => 'multicompany'
                ));
            }
        }else{
            $wpjobportal_msg = esc_html(__('No Records Found','wp-job-portal'));
            $wpjobportal_linkcompany[] = array(
                'link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'addcompany')),
                'text' => esc_html(__('Add New','wp-job-portal')) .' '. esc_html(__('Company', 'wp-job-portal'))
            );
            // 2.9.3 (owner A, 7 Dec 2026): employer empty state = title + one line + one button, like the seeker pages.
            echo wp_kses(WPJOBPORTALlayout::emptyState(array('title' => __('No Companies Yet', 'wp-job-portal'), 'description' => __('Add your company before you post jobs.', 'wp-job-portal'), 'actions' => $wpjobportal_linkcompany)), WPJOBPORTAL_ALLOWED_TAGS);
        }
        ?>
    </div>
</div>
</div>
