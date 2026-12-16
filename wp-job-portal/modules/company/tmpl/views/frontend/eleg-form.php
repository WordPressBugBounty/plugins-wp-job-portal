<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * 2.9.3 Add / Edit Company - both designs (same look as the job form, board 10c): Elegant cards + side card, or
 * Standard numbered cards + bottom bar ($wpjobportal_std). Used by the core form and by the Multi-Company add-on form.
 * Cards follow the admin's Field Ordering (labels from Field Ordering).
 *
 * @param array  $wpjobportal_formfields  rows from company/form-fields
 * @param string $wpjobportal_terms_html  Terms and Conditions box (new company, when the admin turns it on)
 * @param string $wpjobportal_save_html   the form's own Save button (already escaped)
 * @param string $wpjobportal_cancel_url  where Cancel goes
 * @param bool   $wpjobportal_std         true = Standard design
 */
$wpjobportal_ec_save = $wpjobportal_save_html;
$wpjobportal_ec_save = preg_replace('#</div>\s*$#', '<a class="wjportal-jf-cancel" href="' . esc_url($wpjobportal_cancel_url) . '">' . esc_html__('Cancel', 'wp-job-portal') . '</a></div>', trim($wpjobportal_ec_save), 1);
$wpjobportal_ec_kinds = array(
    'name' => 'basics', 'tagline' => 'about', 'category' => 'basics', 'url' => 'basics', 'contactemail' => 'basics', 'uid' => 'basics', 'status' => 'basics',
    'logo' => 'media',
    'description' => 'about',
    'address1' => 'location', 'address2' => 'location', 'city' => 'location',
    'facebook_link' => 'social', 'youtube_link' => 'social', 'twiter_link' => 'social', 'linkedin_link' => 'social',
);
$wpjobportal_ec_titles = array(
    'basics' => __('Company Details', 'wp-job-portal'),
    'media' => __('Logo & Cover', 'wp-job-portal'),
    'about' => __('About', 'wp-job-portal'),
    'location' => __('Location', 'wp-job-portal'),
    'social' => __('Social Links', 'wp-job-portal'),
);
if (!empty($wpjobportal_std)) {
    WPJOBPORTALincluder::getTemplate('templates/std-form-layout', array(
        'wpjobportal_formfields' => $wpjobportal_formfields,
        'wpjobportal_ef_kinds' => $wpjobportal_ec_kinds,
        'wpjobportal_ef_titles' => $wpjobportal_ec_titles,
        'wpjobportal_ef_first' => 'basics',
        'wpjobportal_ef_last_html' => $wpjobportal_terms_html,
        'wpjobportal_ef_save' => $wpjobportal_ec_save,
    ));
    return;
}
// Live preview logo: the saved logo when the company has one (same as Edit Profile's photo), else the name's initials.
$wpjobportal_ec_pcompany = isset(wpjobportal::$_data[0]) && is_object(wpjobportal::$_data[0]) ? wpjobportal::$_data[0] : null;
$wpjobportal_ec_plogo_url = '';
if ($wpjobportal_ec_pcompany && !empty($wpjobportal_ec_pcompany->logofilename) && !empty($wpjobportal_ec_pcompany->id)) {
    $wpjobportal_ec_pdir = wp_upload_dir();
    $wpjobportal_ec_plogo_url = $wpjobportal_ec_pdir['baseurl'] . '/' . WPJOBPORTALincluder::getJSModel('configuration')->getConfigValue('data_directory') . '/data/employer/comp_' . absint($wpjobportal_ec_pcompany->id) . '/logo/' . $wpjobportal_ec_pcompany->logofilename;
}
$wpjobportal_ec_preview = '<div class="wjportal-jf-pcard">'
    . '<div class="wjportal-jf-ptop">'
    . ($wpjobportal_ec_plogo_url !== ''
        ? '<span class="wjportal-jf-plogo wjportal-ec-plogo"><img src="' . esc_url($wpjobportal_ec_plogo_url) . '" alt=""></span>'
        : '<span class="wjportal-jf-plogo" data-wpjp-bind="#name" data-wpjp-initials="1"></span>')
    . '<div class="wjportal-jf-pnames"><span class="wjportal-jf-ptitle" data-wpjp-bind="#name" data-wpjp-empty="' . esc_attr__('Company Name', 'wp-job-portal') . '"></span>'
    . '<span class="wjportal-jf-pcompany" data-wpjp-bind="#tagline"></span></div></div>'
    . '<div class="wjportal-jf-pchips is-bound"><span class="wjportal-jf-pchip" data-wpjp-bind=".wjportal-form-row-city .wpjobportal-input-token-wpjobportal p"></span><span class="wjportal-jf-pchip is-type" data-wpjp-bind="#url"></span></div>'
    . '</div>'
    . '<p class="wjportal-jf-preview-note">' . esc_html__('Changes show here as you type, as job seekers will see them.', 'wp-job-portal') . '</p>';
WPJOBPORTALincluder::getTemplate('templates/eleg-form-layout', array(
    'wpjobportal_formfields' => $wpjobportal_formfields,
    'wpjobportal_ef_kinds' => $wpjobportal_ec_kinds,
    'wpjobportal_ef_titles' => $wpjobportal_ec_titles,
    'wpjobportal_ef_icons' => array(
        'basics' => '<path d="M3 21h18M5 21V5a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v16M15 9h4a1 1 0 0 1 1 1v11M8 8h3M8 12h3M8 16h3"></path>',
        'media' => '<rect x="3" y="4" width="18" height="16" rx="2"></rect><circle cx="9" cy="10" r="2"></circle><path d="M21 16l-5-5-9 9"></path>',
        'about' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path><path d="M14 3v6h6M8 13h8M8 17h5"></path>',
        'location' => '<path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"></path><circle cx="12" cy="10" r="2.5"></circle>',
        'social' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"></path>',
    ),
    'wpjobportal_ef_first' => 'basics',
    'wpjobportal_ef_last_html' => $wpjobportal_terms_html,
    'wpjobportal_ef_preview' => $wpjobportal_ec_preview,
    'wpjobportal_ef_save' => $wpjobportal_ec_save,
));
