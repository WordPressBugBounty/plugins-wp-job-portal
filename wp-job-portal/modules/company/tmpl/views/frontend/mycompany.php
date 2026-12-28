<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
/**
 * 2.9.3 My Companies card (owner A, 1 Dec 2026): the My Jobs (board 4) card, for a company, in both designs.
 *
 * Keeps everything the old card (companylist + logo + detail + control) showed: the logo (the company
 * letters when there is none), the name, the featured label, the status, created, city, website, the
 * description excerpt and the listing custom fields as the site is set up, and the same actions
 * (control.php 'control': Edit, featured, Delete, waiting / rejected / payment).
 * Adds: a View Company button and the open jobs count (the same count as the company page).
 *
 * @param object $wpjobportal_company a row of getMyCompanies()
 */
if (empty($wpjobportal_company)) {
    return;
}
$wpjobportal_mc = $wpjobportal_company;
// 2.9.3 seeker pass (owner yes, 4 Dec 2026): the public Companies list (Elegant) uses this card too, with wpjobportal_public:
// no status pill (the list shows approved companies only) and no owner actions (View Company is the card's own button).
$wpjobportal_mc_public = !empty($wpjobportal_public);
$wpjobportal_mc_mod = in_array('multicompany', wpjobportal::$_active_addons) ? 'multicompany' : 'company';
$wpjobportal_mc_config = wpjobportal::$_data['config'];
$wpjobportal_mc_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingDataForListing(1);
$wpjobportal_mc_view = !empty($wpjobportal_mc->aliasid) ? wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => $wpjobportal_mc_mod, 'wpjobportallt' => 'viewcompany', 'wpjobportalid' => $wpjobportal_mc->aliasid)) : '#';

// status: the same words and the same list classes as before
$wpjobportal_mc_status = (int) $wpjobportal_mc->status;
if ($wpjobportal_mc_status === 1) {
    $wpjobportal_mc_st = array('approved', __('Approved', 'wp-job-portal'));
} elseif ($wpjobportal_mc_status === 0) {
    $wpjobportal_mc_st = array('pending', __('Waiting For Approval', 'wp-job-portal'));
} elseif ($wpjobportal_mc_status === 2) {
    $wpjobportal_mc_st = array('pending', __('Pending For Approval of Payment', 'wp-job-portal'));
} elseif ($wpjobportal_mc_status === 3) {
    $wpjobportal_mc_st = array('no-payment', __('Pending Due To Payment', 'wp-job-portal'));
} else {
    $wpjobportal_mc_st = array('rejected', __('Rejected', 'wp-job-portal'));
}
$wpjobportal_mc_class = 'wjportal-mc-card wpjobportal-list-item-status-' . $wpjobportal_mc_st[0];
if (!empty($wpjobportal_mc->isfeaturedcompany) && (int) $wpjobportal_mc->isfeaturedcompany === 1 && !empty($wpjobportal_mc->endfeatureddate)
    && date_i18n('Y-m-d', strtotime((string) $wpjobportal_mc->endfeatureddate)) >= date_i18n('Y-m-d')) {
    $wpjobportal_mc_class .= ' wpjobportal-list-item-is-featured';
}

// logo, or the letters when there is none (owner 1 Dec)
$wpjobportal_mc_has_logo = !empty($wpjobportal_mc->logofilename);
$wpjobportal_mc_ini = !empty($wpjobportal_mc->name) ? WPJOBPORTALincluder::getJSModel('common')->getCompanyInitials($wpjobportal_mc->name) : '';

// open jobs (approved companies only - the others cannot have live jobs)
$wpjobportal_mc_open = null;
if ($wpjobportal_mc_status === 1) {
    $wpjobportal_mc_open = (int) WPJOBPORTALincluder::getJSModel('job')->countOpenJobsByCompany($wpjobportal_mc->id);
    $wpjobportal_mc_jobs_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'jobs', 'company' => $wpjobportal_mc->aliasid));
}

// Standard (owner A, 3 Dec 2026): the My Jobs Standard card - top line (status, featured, created, city, website), then
// the name; the open jobs count becomes an "Open Jobs (N)" button. Elegant keeps its own card (locked).
$wpjobportal_mc_std = !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1;
$wpjobportal_mc_show_desc = (isset($wpjobportal_mc_fields['description']) && $wpjobportal_mc_fields['description'] != '')
    || wpjobportal::$_config->getConfigurationByConfigName('show_job_description_in_list') == 1;
?>
<div class="<?php echo esc_attr($wpjobportal_mc_class); ?>">
    <div class="wjportal-mc-top object_<?php echo esc_attr($wpjobportal_mc->id); ?>" data-boxid="company_<?php echo esc_attr($wpjobportal_mc->id); ?>">
        <a class="wjportal-mc-logo<?php echo $wpjobportal_mc_has_logo ? ' wjportal-has-logo' : ''; ?>" href="<?php echo esc_url($wpjobportal_mc_view); ?>" aria-hidden="true" tabindex="-1">
            <?php if ($wpjobportal_mc_has_logo) { ?>
                <img src="<?php echo esc_url(WPJOBPORTALincluder::getJSModel('company')->getLogoUrl($wpjobportal_mc->id, $wpjobportal_mc->logofilename)); ?>" alt="" />
            <?php } else { ?>
                <span class="wjportal-mc-letters"><?php echo esc_html($wpjobportal_mc_ini); ?></span>
            <?php } ?>
        </a>
        <div class="wjportal-mc-main">
            <?php if ($wpjobportal_mc_std) { ?>
                <div class="wjportal-md-topline">
                    <?php if (!$wpjobportal_mc_public) { // the public Companies list shows no status (owner A, 7 Dec 2026), like Elegant ?>
                    <span class="wjportal-mc-status is-<?php echo esc_attr($wpjobportal_mc_st[0]); ?>"><?php echo esc_html($wpjobportal_mc_st[1]); ?></span>
                    <?php } ?>
                    <?php do_action('wpjobportal_addons_lable_comp_feature', $wpjobportal_mc); ?>
                    <?php if (!empty($wpjobportal_mc->created)) { ?>
                        <span class="wjportal-mc-meta-created"><?php
                            /* translators: %s: how long ago, e.g. 3 days */
                            echo esc_html(sprintf(__('Created %s ago', 'wp-job-portal'), human_time_diff(strtotime($wpjobportal_mc->created), strtotime(date_i18n('Y-m-d H:i:s')))));
                        ?></span>
                    <?php }
                    if (!empty($wpjobportal_mc->location) && !empty($wpjobportal_mc_config['comp_city']) && $wpjobportal_mc_config['comp_city'] == 1 && isset($wpjobportal_mc_fields['city']) && $wpjobportal_mc_fields['city'] != '') { ?>
                        <span class="wjportal-mc-meta-city"><?php echo WPJOBPORTALincluder::getJSModel('city')->getLocationShortHtml($wpjobportal_mc->location); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the city model ?></span>
                    <?php }
                    if (!empty($wpjobportal_mc->url) && !empty($wpjobportal_mc_config['comp_show_url']) && $wpjobportal_mc_config['comp_show_url'] == 1 && isset($wpjobportal_mc_fields['url']) && $wpjobportal_mc_fields['url'] != '') { ?>
                        <span class="wjportal-mc-meta-url"><?php echo esc_html($wpjobportal_mc->url); ?></span>
                    <?php } ?>
                </div>
                <?php if (wpjobportal::$_config->getConfigValue('comp_name')) { ?>
                    <div class="wjportal-mc-titlerow">
                        <a class="wjportal-mc-name" href="<?php echo esc_url($wpjobportal_mc_view); ?>"><?php echo esc_html($wpjobportal_mc->name); ?></a>
                    </div>
                <?php } ?>
            <?php } else { ?>
            <div class="wjportal-mc-titlerow">
                <?php if (wpjobportal::$_config->getConfigValue('comp_name')) { ?>
                    <a class="wjportal-mc-name" href="<?php echo esc_url($wpjobportal_mc_view); ?>"><?php echo esc_html($wpjobportal_mc->name); ?></a>
                <?php } ?>
                <?php if (!$wpjobportal_mc_public) { ?>
                    <span class="wjportal-mc-status is-<?php echo esc_attr($wpjobportal_mc_st[0]); ?>"><?php echo esc_html($wpjobportal_mc_st[1]); ?></span>
                <?php } ?>
                <?php do_action('wpjobportal_addons_lable_comp_feature', $wpjobportal_mc); ?>
            </div>
            <div class="wjportal-mc-meta">
                <?php
                if (!empty($wpjobportal_mc->location) && !empty($wpjobportal_mc_config['comp_city']) && $wpjobportal_mc_config['comp_city'] == 1 && isset($wpjobportal_mc_fields['city']) && $wpjobportal_mc_fields['city'] != '') { ?>
                    <span class="wjportal-mc-meta-city"><?php echo WPJOBPORTALincluder::getJSModel('city')->getLocationShortHtml($wpjobportal_mc->location); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the city model ?></span>
                <?php }
                if (!empty($wpjobportal_mc->url) && !empty($wpjobportal_mc_config['comp_show_url']) && $wpjobportal_mc_config['comp_show_url'] == 1 && isset($wpjobportal_mc_fields['url']) && $wpjobportal_mc_fields['url'] != '') { ?>
                    <span class="wjportal-mc-meta-url"><?php echo esc_html($wpjobportal_mc->url); ?></span>
                <?php }
                if (!empty($wpjobportal_mc->created)) { ?>
                    <span class="wjportal-mc-meta-created"><?php
                        /* translators: %s: how long ago, e.g. 3 days */
                        echo esc_html(sprintf(__('Created %s ago', 'wp-job-portal'), human_time_diff(strtotime($wpjobportal_mc->created), strtotime(date_i18n('Y-m-d H:i:s')))));
                    ?></span>
                <?php } ?>
            </div>
            <?php } // end Elegant order ?>
            <?php if ($wpjobportal_mc_show_desc && !empty($wpjobportal_mc->description)) { ?>
                <div class="wjportal-mc-desc"><?php echo esc_html(wp_trim_words($wpjobportal_mc->description, 30, '...')); ?></div>
            <?php } ?>
            <div class="wjportal-custom-field-wrp">
                <?php
                $wpjobportal_mc_customfields = WPJOBPORTALincluder::getObjectClass('customfields')->userFieldsData(1, 1);
                foreach ($wpjobportal_mc_customfields as $wpjobportal_mc_field) {
                    echo wp_kses(wpjobportal::$_wpjpcustomfield->showCustomFields($wpjobportal_mc_field, 8, $wpjobportal_mc->params), WPJOBPORTAL_ALLOWED_TAGS);
                }
                ?>
            </div>
        </div>
        <?php if ($wpjobportal_mc_open !== null && !$wpjobportal_mc_std) { ?>
            <a class="wjportal-mc-count<?php echo $wpjobportal_mc_open === 0 ? ' is-zero' : ''; ?>" href="<?php echo esc_url($wpjobportal_mc_jobs_url); ?>">
                <strong><?php echo esc_html(number_format_i18n($wpjobportal_mc_open)); ?></strong>
                <span><?php echo esc_html(_n('Open Job', 'Open Jobs', $wpjobportal_mc_open, 'wp-job-portal')); ?></span>
            </a>
        <?php } ?>
    </div>
    <div class="wjportal-mc-actions">
        <?php if ($wpjobportal_mc_status === 1) { ?>
            <a class="wjportal-company-act-btn wjportal-mc-view" href="<?php echo esc_url($wpjobportal_mc_view); ?>" title="<?php echo esc_attr__('View Company', 'wp-job-portal'); ?>"><?php echo esc_html__('View Company', 'wp-job-portal'); ?></a>
        <?php }
        if ($wpjobportal_mc_open !== null && $wpjobportal_mc_std) { ?>
            <a class="wjportal-company-act-btn wjportal-mc-countbtn" href="<?php echo esc_url($wpjobportal_mc_jobs_url); ?>"><?php echo esc_html(_n('Open Job', 'Open Jobs', $wpjobportal_mc_open, 'wp-job-portal') . ' (' . number_format_i18n($wpjobportal_mc_open) . ')'); ?></a>
        <?php }
        if (!$wpjobportal_mc_public) {
            WPJOBPORTALincluder::getTemplate('company/views/frontend/control', array(
                'wpjobportal_company' => $wpjobportal_mc,
                'wpjobportal_layout' => 'control',
                'wpjobportal_module' => 'company'
            ));
        }
        ?>
    </div>
</div>
