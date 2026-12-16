<?php
if (!defined('ABSPATH')) die('Restricted Access');
$wpjobportal_company = isset(wpjobportal::$_data[0]) ? wpjobportal::$_data[0] : null;
?>
<?php $wpjobportal_ec_eleg = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled(); // 2.9.3 Elegant company form ?>
<div class="wjportal-main-up-wrapper<?php echo $wpjobportal_ec_eleg ? ' wjportal-jobform-eleg wjportal-compform-eleg' : ' wjportal-jobform-std wjportal-compform-std'; ?>">
<div class="wjportal-main-wrapper wjportal-clearfix">
    <div class="wjportal-page-header">
        <?php
        if (true) { // 2.9.3 head in both designs (owner A, 1 Dec)
            echo '<div class="wjportal-jf-head"><div class="wjportal-jf-headtext">' . WPJOBPORTALbreadcrumbs::getPageBack(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'mycompanies')), __('My Companies', 'wp-job-portal'), 'wjportal-jf-back'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 2.9.4 (owner A, 9 Dec 2026): setting decides trail/back link; escaped inside getPageBack()
        }
        WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'company' , 'wpjobportal_layout' => 'companyinfo','wpjobportal_company'=>$wpjobportal_company));
        if (true) { // 2.9.3 head in both designs (owner A, 1 Dec)
            if (empty($wpjobportal_company)) {
                echo '<p class="wjportal-jf-status">' . esc_html__('Tell job seekers who you are; every job is posted under a company.', 'wp-job-portal') . '</p>';
            } else {
                echo '<p class="wjportal-jf-status">' . esc_html__('Keep your company details up to date.', 'wp-job-portal') . '</p>';
            }
            echo '</div></div>';
        }
        if ( !WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_hold_messages' => 1, 'wpjobportal_module' => 'company'))) {
                return;
            }
        ?>
    </div>
    <?php WPJOBPORTALMessages::printHeldLayoutMessage(); // 2.9.4 Standard: messages under the heading line ?>
    <div class="wjportal-form-wrp wjportal-add-company-form">
        <?php
            $wpjobportal_userinfo = WPJOBPORTALincluder::getObjectClass('user')->getEmployerProfile();
            if(isset(wpjobportal::$_data['package']) && in_array('credits', wpjobportal::$_active_addons) ){
                # package change
                WPJOBPORTALincluder::getTemplate('company/views/packages',array('wpjobportal_module' => 'company','wpjobportal_packages'=>wpjobportal::$_data['package']));
            }
        ?>
        <form class="wjportal-form wpjp-ds-form" id="wpjobportal-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'task'=>'savecompany'))); ?>">
            <?php
                $wpjobportal_formfields = WPJOBPORTALincluder::getTemplate('company/form-fields', array(
                    'wpjobportal_company' => $wpjobportal_company,
                    'wpjobportal_userinfo' => $wpjobportal_userinfo
                ));
                $wpjobportal_termsandconditions_flag = 0;
                if(isset(wpjobportal::$_data[2])){
                    foreach (wpjobportal::$_data[2] AS $wpjobportal_field) {
                        switch ($wpjobportal_field->field) {
                            case 'termsandconditions':
                            if(!isset(wpjobportal::$_data[0])){
                                $wpjobportal_termsandconditions_flag = 1;
                                $wpjobportal_termsandconditions_fieldtitle = $wpjobportal_field->fieldtitle;
                                $wpjobportal_termsandconditions_link = get_the_permalink(wpjobportal::$_configuration['terms_and_conditions_page_company']);
                            }
                        break;
                        }
                    }
                }

                ob_start();
                if($wpjobportal_termsandconditions_flag == 1){
                    ?>
                    <div class="wpjobportal-terms-and-conditions-wrap" data-wpjobportal-terms-and-conditions="1" >
                        <?php echo wp_kses(WPJOBPORTALformfield::checkbox('termsconditions', array('1' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_termsandconditions_fieldtitle)), 0, array('class' => 'checkbox')),WPJOBPORTAL_ALLOWED_TAGS); ?>
                        <a title="<?php echo esc_attr(__('Terms and Conditions','wp-job-portal')); ?>" href="<?php echo esc_url($wpjobportal_termsandconditions_link); ?>" target="_blank" >
                        <img alt="<?php echo esc_attr(__('Terms and Conditions','wp-job-portal')); ?>" title="<?php echo esc_attr(__('Terms and Conditions','wp-job-portal')); ?>" src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL).'includes/images/widget-link.png'; ?>" /></a>
                    </div>
                <?php }
        	?>
                <?php $wpjobportal_ec_terms = ob_get_clean();
            ?>
            <?php ob_start(); ?>
            <div class="wjportal-form-btn-wrp">
                <?php echo wp_kses(WPJOBPORTALformfield::submitbutton('save', esc_html(__('Save','wp-job-portal')) .' '. esc_html(__('Company', 'wp-job-portal')), array('class' => 'button wjportal-form-btn wjportal-save-btn','onclick'=>"submitresume()")),WPJOBPORTAL_ALLOWED_TAGS); ?>
            </div>
            <?php
            $wpjobportal_ec_saveh = ob_get_clean();
            // 2.9.3: one partial for both designs (Elegant cards + side card / Standard numbered cards + bar).
            WPJOBPORTALincluder::getTemplate('company/views/frontend/eleg-form', array(
                    'wpjobportal_formfields' => $wpjobportal_formfields,
                    'wpjobportal_terms_html' => $wpjobportal_ec_terms,
                    'wpjobportal_save_html' => $wpjobportal_ec_saveh,
                    'wpjobportal_cancel_url' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'mycompanies')),
                    'wpjobportal_std' => !$wpjobportal_ec_eleg,
                ));

            ?>
            <?php echo wp_kses(WPJOBPORTALformfield::hidden('id', $wpjobportal_company ? esc_html($wpjobportal_company->id) : '' ),WPJOBPORTAL_ALLOWED_TAGS); ?>
            <?php echo wp_kses(WPJOBPORTALformfield::hidden('wpjobportalpageid', get_the_ID()),WPJOBPORTAL_ALLOWED_TAGS); ?>
            <?php if (class_exists('WPJOBPORTAL_Employer_Start') && WPJOBPORTAL_Employer_Start::requested_return() !== '') { echo wp_kses(WPJOBPORTALformfield::hidden('wpjobportal_return', WPJOBPORTAL_Employer_Start::requested_return()), WPJOBPORTAL_ALLOWED_TAGS); } // W-3: back to Add Job after saving ?>
            <?php echo wp_kses(WPJOBPORTALformfield::hidden('form_request', 'wpjobportal'),WPJOBPORTAL_ALLOWED_TAGS); ?>
            <?php echo wp_kses(WPJOBPORTALformfield::hidden('created', isset(wpjobportal::$_data[0]->created) ? esc_html(wpjobportal::$_data[0]->created) : gmdate('Y-m-d H:i:s')),WPJOBPORTAL_ALLOWED_TAGS); ?>
            <?php echo wp_kses(WPJOBPORTALformfield::hidden('_wpnonce', esc_html(wp_create_nonce('wpjobportal_company_nonce'))),WPJOBPORTAL_ALLOWED_TAGS); ?>
            <?php
                if(in_array('credits', wpjobportal::$_active_addons)){
                 echo wp_kses(WPJOBPORTALformfield::hidden('upakid', isset(wpjobportal::$_data['package']) ? esc_html(wpjobportal::$_data['package']->id) : 0),WPJOBPORTAL_ALLOWED_TAGS);
                }
            ?>
        </form>
    </div>
</div>
</div>
