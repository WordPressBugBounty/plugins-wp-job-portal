<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
/**
 * @param wp job portal      job object - optional
 * & section wise Company Detail
*/
?>

<div class="wjportal-company-wrp wjportal-company-wrp-has-cover">
    <?php
    // 2.9.3: cover banner at the top of the company card (both designs).
    // The company's cover image when it has one, otherwise a band in the site's main colour.
    $wpjobportal_cover_url = '';
    if (!empty(wpjobportal::$_data[0]->id) && !empty(wpjobportal::$_data[0]->coverfilename)) {
        $wpjobportal_cover_url = WPJOBPORTALincluder::getJSModel('company')->getCoverUrl(wpjobportal::$_data[0]->id, wpjobportal::$_data[0]->coverfilename);
    }
    if ($wpjobportal_cover_url != '') { ?>
        <div class="wjportal-company-cover wjportal-company-cover-image" style="background-image: url('<?php echo esc_url($wpjobportal_cover_url); ?>');" role="img" aria-label="<?php echo esc_attr(__('Cover Image','wp-job-portal')); ?>"></div>
    <?php } else { ?>
        <div class="wjportal-company-cover wjportal-company-cover-band" aria-hidden="true"></div>
    <?php } ?>
    <div class="wjportal-companyinfo-left-wrap" >
        <?php
        if (isset(wpjobportal::$_data[2]['logo'])) { ?>
            <?php
                $wpjobportal_html='';
                    WPJOBPORTALincluder::getTemplate('company/views/frontend/logo',array(
                        'wpjobportal_layout' => 'complogo',
                        'wpjobportal_html' => $wpjobportal_html,
                        'wpjobportal_classname' => 'wjportal-company-logo-image',
                        'wpjobportal_module' => $wpjobportal_module
                ));
        } ?>
    </div>
    <div class="wjportal-companyinfo-middle-wrap" >
        <?php

            $wpjobportal_data = wpjobportal::$_data[0];
            if (!empty(wpjobportal::$_data['wpjp_company_h1'])) {
                // 2.9.3 Elegant (board 3): the page heading, moved here from above the card.
                echo wpjobportal::$_data['wpjp_company_h1']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped by templates/pagetitle.php
            } elseif (isset($wpjobportal_data->name) && $wpjobportal_config_array['comp_name'] == 1) {
                echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_data->name));
            }// to show tag line when company name is hidden from configuration
            if(isset(wpjobportal::$_data[2]) && isset(wpjobportal::$_data[2]['tagline']) && wpjobportal::$_data[2]['tagline'] != '' && !empty($wpjobportal_data->tagline) ){
                echo '<span class="wjportal-company-salogon">
                            '.esc_html($wpjobportal_data->tagline).'
                    </span>';
            }
            do_action('wpjobportal_addons_lable_comp_feature',$wpjobportal_data);
            WPJOBPORTALincluder::getTemplate('company/views/frontend/title',array(
                'wpjobportal_layouts' => 'viewcomp_uppersection',
                'wpjobportal_config_array' => $wpjobportal_config_array,
                'wpjobportal_data_class' => $wpjobportal_data_class,
                'wpjobportal_module' => $wpjobportal_module
            ));
        ?>
    </div>
    <div class="wjportal-companyinfo-right-wrap" >
        <?php
        // 2.9.3: Elegant "View N Open Jobs" button in the company header (board 3).
        if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && !empty(wpjobportal::$_data[0]->id)) {
            $wpjobportal_open_count = WPJOBPORTALincluder::getJSModel('job')->countOpenJobsByCompany(wpjobportal::$_data[0]->id);
            if ($wpjobportal_open_count > 0) { ?>
                <a class="wjportal-company-open-jobs-btn" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'company'=>wpjobportal::$_data[0]->alias . '-' . (int) wpjobportal::$_data[0]->id))); ?>"><?php echo esc_html(sprintf(_n('View %s Open Job', 'View %s Open Jobs', $wpjobportal_open_count, 'wp-job-portal'), number_format_i18n($wpjobportal_open_count))); ?></a>
            <?php }
        } ?>
        <div class="wjportal-companyinfo-social-links-wrapper" >
            <?php
            // Tester report: the button box printed empty (a white box) whenever there was
            // nothing to put in it; it is now printed only when it has content.
            // 2.9.3: the payment popup (hidden until "Show Company Contact" is pressed) is caught on its own and
            // printed after the social links box: inside the button box it made the box print even with no
            // button in it (an empty white box), and it took the social icons' font size.
            $wpjobportal_popup_html = '';
            ob_start();
                if(in_array('credits', wpjobportal::$_active_addons)){
                    if(wpjobportal::$_config->getConfigValue('submission_type') == 2){
                        $wpjobportal_paymentconfig = wpjobportal::$_data['paymentconfig'];
                        $wpjobportal_price = wpjobportal::$_config->getConfigValue('job_viewcompanycontact_price_perlisting');
                        $wpjobportal_currencyid = wpjobportal::$_config->getConfigValue('job_currency_viewcompanycontact_perlisting');
                        $wpjobportal_decimals = WPJOBPORTALincluder::getJSModel('currency')->getDecimalPlaces($wpjobportal_currencyid);
                        $wpjobportal_formattedPrice = wpjobportalphplib::wpJP_number_format($wpjobportal_price,$wpjobportal_decimals);
                        //Price Listing For Department
                        $wpjobportal_companyid = wpjobportal::$_data[0]->id;
                        $wpjobportal_companyname = wpjobportal::$_data[0]->name;
                        $wpjobportal_priceCompanytlist = wpjobportal::$_common->getFancyPrice($wpjobportal_price,$wpjobportal_currencyid,array('decimal_places'=>$wpjobportal_decimals));
                        //Apply Filter's
                        ob_start();
                        do_action('wpjobportal_addons_perlisting_payment',$wpjobportal_paymentconfig,$wpjobportal_companyid,'listingpaypalCompanyView','job_viewcompanycontact_price_perlisting','listingCompanyViewstripe','companytitle',$wpjobportal_companyname,$wpjobportal_price,$wpjobportal_currencyid,'Department',wpjobportal::wpjobportal_getPageid());
                        $wpjobportal_popup_html = trim(ob_get_clean());
                    }
                }
                do_action('wpjobportal_addons_company_contact_detail',wpjobportal::$_data[0],wpjobportal::$_data['companycontactdetail']);
            $wpjobportal_btn_html = trim(ob_get_clean());
            if ($wpjobportal_btn_html !== '') {
                echo '<div class="wjportal-job-btn-wrp">' . $wpjobportal_btn_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already-escaped markup from the hooks above.
            }
            if (wpjobportal::$_data['companycontactdetail'] == true){
                foreach (wpjobportal::$_data[2] AS $wpjobportal_key => $wpjobportal_val) {
                    switch ($wpjobportal_key) {
                        case 'facebook_link':
                            if(isset(wpjobportal::$_data[0]->facebook_link) && wpjobportal::$_data[0]->facebook_link != ''){ ?>
                                <a class="wjportal-companyinfo-social-link" href="<?php echo esc_url(wpjobportal::$_data[0]->facebook_link);?>"><i class="fa fa-facebook"></i></a>
                                <?php
                            }
                        break;
                        case 'youtube_link':
                            if(isset(wpjobportal::$_data[0]->youtube_link) && wpjobportal::$_data[0]->youtube_link != ''){ ?>
                                <a class="wjportal-companyinfo-social-link" href="<?php echo esc_url(wpjobportal::$_data[0]->youtube_link);?>"><i class="fa fa-youtube"></i></a>
                                <?php
                            }
                        break;
                        case 'linkedin_link':
                            if(isset(wpjobportal::$_data[0]->linkedin_link) && wpjobportal::$_data[0]->linkedin_link != ''){ ?>
                                <a class="wjportal-companyinfo-social-link" href="<?php echo esc_url(wpjobportal::$_data[0]->linkedin_link);?>"><i class="fa fa-linkedin"></i></a>
                                <?php
                            }
                        break;
                        case 'twiter_link':
                            if(isset(wpjobportal::$_data[0]->twiter_link) && wpjobportal::$_data[0]->twiter_link != ''){ ?>
                                <a class="wjportal-companyinfo-social-link" href="<?php echo esc_url(wpjobportal::$_data[0]->twiter_link);?>"><i class="fa fa-twitter"></i></a>
                                <?php
                            }
                        break;
                    }
                }
            }
            ?>
        </div>
    </div>
    <?php
    if ($wpjobportal_popup_html !== '') {
        echo $wpjobportal_popup_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already-escaped markup from the payment hook above.
    } ?>
</div>
<?php
    /**
     * @param Middle Section
     * Company Contact Body Detail
     **/
    WPJOBPORTALincluder::getTemplate('company/views/frontend/detail',array(
        'wpjobportal_layout' => 'companydetail',
        'wpjobportal_data_class' => $wpjobportal_data_class,
        'wpjobportal_config_array' => $wpjobportal_config_array,
        'wpjobportal_module' => $wpjobportal_module
    ));
?>
<?php
    /**
     * @param Button Section
     * To view All job's Related Companies
     **/
    WPJOBPORTALincluder::getTemplate('company/views/frontend/control',array(
        'wpjobportal_config_array' => $wpjobportal_config_array,
        'wpjobportal_layout' => 'showalljobs',
        'wpjobportal_module' => $wpjobportal_module
    ));
?>    
