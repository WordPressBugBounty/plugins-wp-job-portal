<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
/**
* @param wp job portal 
* Company => Detail via Template 
* redirection's 
*/
$wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];

/**
* @param wp job portal
* # company list 
* generic module for cases
*/
$wpjobportal_listing_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingDataForListing(1);
 if(in_array('multicompany', wpjobportal::$_active_addons)){
    $wpjobportal_mod = "multicompany";
}else{
    $wpjobportal_mod = "company";
} 
?>
<?php
switch ($wpjobportal_layout) {
    case 'companydetail':
        $wpjobportal_config_array = wpjobportal::$_data['config'];
        $wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
        $wpjobportal_description_field_label = '';
        $wpjobportal_company_content = ''; // collect valid rows
        $wpjobportal_company_content_heading = ''; // collect valid rows

        // 2.9.4 §12.156 (owner, 8 Dec 2026): Standard always titles this card "Company Information" (like View Job's "Job Info");
        // before, the title showed only with the contact details, so the card had no heading for most visitors.
        $wpjobportal_cd_std = !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1;
        if (wpjobportal::$_data['companycontactdetail'] == true || $wpjobportal_cd_std) {
            $wpjobportal_company_content_heading .= '<div class="wjportal-company-sec-title">'
                . esc_html(__('Company Information','wp-job-portal'))
                . '</div>';
        }

        foreach (wpjobportal::$_data[2] as $wpjobportal_key => $wpjobportal_val) {

            switch ($wpjobportal_key) {
                case 'contactemail':
                    if (wpjobportal::$_data['companycontactdetail'] == true && !empty($wpjobportal_config_array['comp_email_address'])&& isset(wpjobportal::$_data[0]->contactemail) && wpjobportal::$_data[0]->contactemail !== '') {
                        $wpjobportal_company_content .= wp_kses(
                            wpjobportal_getDataRow(wpjobportal::wpjobportal_getVariableValue($wpjobportal_val), (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() ? '<a class="wjportal-company-data-mail" href="mailto:' . esc_attr(antispambot((string) wpjobportal::$_data[0]->contactemail)) . '">' . esc_html(antispambot((string) wpjobportal::$_data[0]->contactemail)) . '</a>' : wpjobportal::$_data[0]->contactemail)), // 2.9.3 Elegant: the email as a link
                            WPJOBPORTAL_ALLOWED_TAGS
                        );
                    }
                    break;

                case 'address1':
                    if (wpjobportal::$_data['companycontactdetail'] == true && !empty(wpjobportal::$_data[0]->address1)) {
                        $wpjobportal_company_content .= wp_kses(
                            wpjobportal_getDataRow(wpjobportal::wpjobportal_getVariableValue($wpjobportal_val), wpjobportal::$_data[0]->address1),
                            WPJOBPORTAL_ALLOWED_TAGS
                        );
                    }
                    break;

                case 'address2':
                    if (wpjobportal::$_data['companycontactdetail'] == true && !empty(wpjobportal::$_data[0]->address2) ) {
                        $wpjobportal_company_content .= wp_kses(
                            wpjobportal_getDataRow(wpjobportal::wpjobportal_getVariableValue($wpjobportal_val), wpjobportal::$_data[0]->address2),
                            WPJOBPORTAL_ALLOWED_TAGS
                        );
                    }
                    break;

                default: // handle custom/user fields
                    if ($wpjobportal_key == 'description') {
                        $wpjobportal_description_field_label = $wpjobportal_val;
                    }

                    $wpjobportal_customfields = WPJOBPORTALincluder::getObjectClass('customfields')->userFieldsData(1);
                    foreach ($wpjobportal_customfields as $wpjobportal_field) {
                        if ($wpjobportal_key == $wpjobportal_field->field) {
                            // 2.9.3 (owner, 2 Dec): a custom value is a Company Information row like the built-in
                            // ones (same wpjobportal_getDataRow markup, both designs).
                            $wpjobportal_cf_row = wpjobportal::$_wpjpcustomfield->showCustomFields($wpjobportal_field->field, 11, wpjobportal::$_data[0]->params, 'company', wpjobportal::$_data[0]->id);
                            if (is_array($wpjobportal_cf_row)) {
                                $wpjobportal_company_content .= wp_kses(wpjobportal_getDataRow(esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_cf_row['title'])), wp_kses((string) $wpjobportal_cf_row['value'], WPJOBPORTAL_ALLOWED_TAGS)), WPJOBPORTAL_ALLOWED_TAGS);
                            }
                        }
                    }
                    break;
            }
        }

        // Output company info section only if not empty

        if (trim($wpjobportal_company_content) !== '') {
            echo '<div class="wjportal-company-data-wrp wjportal-company-info-sec">' .wp_kses($wpjobportal_company_content_heading,WPJOBPORTAL_ALLOWED_TAGS) . wp_kses($wpjobportal_company_content,WPJOBPORTAL_ALLOWED_TAGS) . '</div>';
        }

        // Handle description separately
        if ( $wpjobportal_description_field_label !== '' &&  !empty($wpjobportal_config_array['comp_description']) && !empty(wpjobportal::$_data[0]->description)) {
            echo '<div class="wjportal-company-data-wrp wjportal-company-desc-sec">
                    <div class="wjportal-company-sec-title">' .
                        esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_description_field_label)) .
                    '</div>
                    <div class="wjportal-company-desc">' .
                        wp_kses(wpjobportal::$_data[0]->description, WPJOBPORTAL_SAFE_EDITOR_TAGS) .
                    '</div>
                </div>';
        }

    break;
    case 'detail':
     $wpjobportal_config_array = wpjobportal::$_data['config']; ?>
        <div class="wjportal-company-cnt-wrp">
            <div class="wjportal-company-middle-wrp">
                <?php if(isset($wpjobportal_listing_fields['url']) && $wpjobportal_listing_fields['url'] !='' ){ ?>
                    <?php if( $wpjobportal_config_array['comp_show_url'] == 1): ?>
                            <div class="wjportal-company-data">
                                <span class="wjportal-companyname">
                                    <?php echo esc_html($wpjobportal_company->url); ?>
                                </span>
                            </div>
                    <?php endif; ?>
                <?php } ?>

                <div class="wjportal-company-data"> 
                    <?php
                        if(empty(wpjobportal::$_data['shortcode_option_hide_company_name'])){
                            if (wpjobportal::$_config->getConfigValue('comp_name')) { ?>
                                <span class="wjportal-company-title">
                                    <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_mod, 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_company->aliasid))); ?>">
                                        <?php echo esc_html($wpjobportal_company->name); ?>
                                    </a>
                                </span>
                                <?php
                            }
                        }
                        // to show featured tag on all companies layout
                        if(WPJOBPORTALincluder::getObjectClass('user')->isemployer() || (isset($wpjobportal_companies_layout) && $wpjobportal_companies_layout == 'companies')){
                            do_action('wpjobportal_addons_lable_comp_feature',$wpjobportal_company);
                        }
                    ?>
                </div>
                <div class="wjportal-company-data">
                    <?php if(!isset($wpjobportal_showcreated) || $wpjobportal_showcreated): ?>
                        <div class="wjportal-company-data-text wjportal-company-data-text-created">
                            <span class="wjportal-company-data-title">
                                <?php echo esc_html(__('Created', 'wp-job-portal')) . ':'; ?>
                            </span>
                            <span class="wjportal-company-data-value">
                                <?php echo esc_html(sprintf(/* translators: %s: how long ago, e.g. 3 days */ __('%s ago', 'wp-job-portal'), human_time_diff(strtotime($wpjobportal_company->created),strtotime(date_i18n("Y-m-d H:i:s"))))); ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <?php if(WPJOBPORTALincluder::getObjectClass('user')->isemployer()){ ?>
                    <div class="wjportal-company-data-text wjportal-company-data-status">
                        <span class="wjportal-company-data-title">
                            <?php echo esc_html(__('Status', 'wp-job-portal')) . ':'; ?>
                        </span>
                        <?php
                            $wpjobportal_color = ($wpjobportal_company->status == 1) ? "green" : "red";
                            if ($wpjobportal_company->status == 1) {
                                $wpjobportal_statusCheck = esc_html(__('Approved', 'wp-job-portal'));
                            } elseif ($wpjobportal_company->status == 0) {
                                $wpjobportal_statusCheck = esc_html(__('Waiting For Approval', 'wp-job-portal'));
                            }elseif($wpjobportal_company->status == 2){
                                 $wpjobportal_statusCheck = esc_html(__('Pending For Approval of Payment', 'wp-job-portal'));
                            }elseif ($wpjobportal_company->status == 3) {
                                $wpjobportal_statusCheck = esc_html(__('Pending Due To Payment', 'wp-job-portal'));
                            }else {
                                $wpjobportal_statusCheck = esc_html(__('Rejected', 'wp-job-portal'));
                            }
                        ?>
                        <span class="wjportal-company-data-value <?php echo esc_attr($wpjobportal_color); ?>">
                            <?php echo esc_html($wpjobportal_statusCheck); ?>
                        </span>
                    </div>
                    <?php }
                    if(empty(wpjobportal::$_data['shortcode_option_hide_company_location'])){
                        if(isset($wpjobportal_company) && !empty($wpjobportal_company->location) && $wpjobportal_config_array['comp_city'] == 1):
                             if(isset($wpjobportal_listing_fields['city']) && $wpjobportal_listing_fields['city'] !='' ){ ?>
                                <div class="wjportal-company-data-text wjportal-company-data-location">
                                    <span class="wjportal-company-data-title">
                                        <?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_listing_fields['city'])) . ':'; ?>
                                    </span>
                                    <span class="wjportal-company-data-value">
                                        <?php echo esc_html($wpjobportal_company->location); ?>
                                    </span>
                                </div><?php
                            }
                         endif;
                    } ?>
                </div>

                <!-- custom fields -->
                <?php
                /*
                 * The excerpt shows when the administrator put description in
                 * this listing's field ordering, or when the site has said
                 * once - through show_job_description_in_list - that its list
                 * cards carry an excerpt. The Elegant Design add-on used to
                 * draw its own company card for exactly this, on its own
                 * setting; one decision now covers the job card, the resume
                 * card and this one.
                 */
                $wpjobportal_show_description = (isset($wpjobportal_listing_fields['description']) && $wpjobportal_listing_fields['description'] != '')
                    || wpjobportal::$_config->getConfigurationByConfigName('show_job_description_in_list') == 1;
                if($wpjobportal_show_description && !empty($wpjobportal_company->description)){ ?>
                    <div class="wjportal-company-listing-data-description">
                        <?php
                            echo esc_html( wp_trim_words( $wpjobportal_company->description, 30, '...' ) )
                        ?>
                    </div>
                <?php } ?>
                <!-- custom fields -->
                <div class="wjportal-custom-field-wrp">
                    <?php
                        $wpjobportal_customfields = WPJOBPORTALincluder::getObjectClass('customfields')->userFieldsData(1,1);
                            foreach ($wpjobportal_customfields as $wpjobportal_field) {
                                $wpjobportal_showCustom =  wpjobportal::$_wpjpcustomfield->showCustomFields($wpjobportal_field,8,$wpjobportal_company->params);
                                echo wp_kses($wpjobportal_showCustom, WPJOBPORTAL_ALLOWED_TAGS);
                            }
                    ?>
                </div>
            </div>
            <?php /*
            <div class="wjportal-company-right-wrp">
                <div class="wjportal-company-action">
                    <a class="wjportal-company-act-btn" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_mod, 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_company->aliasid))); ?>" title="<?php echo esc_attr(__('View Company','wp-job-portal')); ?>">
                        <?php echo esc_html(__('View Company','wp-job-portal')); ?>
                    </a>
                </div>
            </div>
            */ ?>
        </div>
        <?php
    break;
   }
