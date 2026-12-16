<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
/**
 * @param job      job object - optional
*/
?>
<?php

switch ($wpjobportal_layouts) {
    case 'viewcomp_uppersection': ?>
        <div class="wjportal-companyinfo-wrp">
            <?php if(wpjobportal::$_data[0]->status == 3){ ?>
                    <div class="wjportal-companyinfo">
                        <span class="wjportal-comp-status"><?php echo esc_html(__('Pending Payment','wp-job-portal')); ?></span>
                    </div>
            <?php } ?>
            <?php if (isset(wpjobportal::$_data[2]['url']) && wpjobportal::$_data['companycontactdetail'] == true && $wpjobportal_config_array['comp_show_url'] == 1 && wpjobportal::$_data[0]->url != '') { ?>
                    <div class="wjportal-companyinfo wjportal-companyinfo-url">
                        <a class="wjportal-companyinfo-link" href="<?php echo esc_url(wpjobportal::$_data[0]->url); ?>" target="_blank">
                            <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/website.png" alt="<?php echo esc_attr(__('Website','wp-job-portal')); ?>" title="<?php echo esc_attr(__('Website','wp-job-portal')); ?>">
                            <?php
                            // 2.9.3 Elegant (board 3): the address without "https://" and the trailing slash.
                            $wpjobportal_cv_url_txt = (string) wpjobportal::$_data[0]->url;
                            if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
                                $wpjobportal_cv_url_txt = rtrim(preg_replace('#^https?://(www\.)?#i', '', $wpjobportal_cv_url_txt), '/');
                            }
                            echo esc_html($wpjobportal_cv_url_txt); ?>
                        </a>
                    </div>
            <?php } ?>
            <?php if (isset(wpjobportal::$_data[2]['city']) && !empty(wpjobportal::$_data[0]->location) && $wpjobportal_config_array['comp_city'] == 1) { ?>
                <div class="wjportal-companyinfo wjportal-companyinfo-city">
                    <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/location.png" alt="<?php echo esc_attr(__('Location','wp-job-portal')); ?>" title="<?php echo esc_attr(__('Location','wp-job-portal')); ?>">
                    <span class="wjportal-companyinfo-data"><?php echo esc_html(wpjobportal::$_data[0]->location); ?></span>
                </div>
            <?php } ?>
            <?php
            // 2.9.3 Elegant (board 3): the contact email on the same line, under the same rules as the
            // Company Information card (contact details may be shown, field published, setting on).
            if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()
                && isset(wpjobportal::$_data[2]['contactemail']) && wpjobportal::$_data['companycontactdetail'] == true
                && !empty($wpjobportal_config_array['comp_email_address']) && !empty(wpjobportal::$_data[0]->contactemail)) { ?>
                <div class="wjportal-companyinfo wjportal-companyinfo-email">
                    <a class="wjportal-companyinfo-mail" href="mailto:<?php echo esc_attr(antispambot((string) wpjobportal::$_data[0]->contactemail)); ?>"><?php echo esc_html(antispambot((string) wpjobportal::$_data[0]->contactemail)); ?></a>
                </div>
            <?php } ?>
        </div>
        <?php
    break;
}
?>