<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * 2.9.3 board 12 (both designs): loads the Add / Edit Resume helpers (Elegant: section pills, preview, side card; Standard: status strip + bottom bar; both: entry rows, status, required count).
 */
wp_enqueue_script('wpjobportal-resumeform', WPJOBPORTAL_PLUGIN_URL . 'includes/js/wpjobportal-resumeform.js', array('jquery'), wpjobportal_asset_version('includes/js/wpjobportal-resumeform.js'), true);
$wpjobportal_rf_maxfiles = (int) wpjobportal::$_config->getConfigurationByConfigName('document_max_files');
wp_localize_script('wpjobportal-resumeform', 'wpjobportalResumeForm', array(
    'reqAll' => __('Required fields: all %s filled', 'wp-job-portal'),
    'reqSome' => __('Required fields: %1$s of %2$s filled', 'wp-job-portal'),
    'missing' => __('Missing:', 'wp-job-portal'),
    /* translators: %s: how many more missing fields are not listed */
    'more' => __('+%s more', 'wp-job-portal'),
    'sectionsDone' => __('%1$s of %2$s sections done', 'wp-job-portal'),
    'completed' => __('Profile Completed', 'wp-job-portal'),
    'pctDone' => __('%s complete', 'wp-job-portal'),
    'profilePct' => __('Profile %s', 'wp-job-portal'),
    'edit' => __('Edit', 'wp-job-portal'),
    'remove' => __('Remove', 'wp-job-portal'),
    'done' => __('Done', 'wp-job-portal'),
    'undo' => __('Undo', 'wp-job-portal'),
    'removed' => __('Removed', 'wp-job-portal'),
    'editing' => __('Editing', 'wp-job-portal'),
    'current' => __('Current', 'wp-job-portal'),
    'present' => __('Present', 'wp-job-portal'),
    'appTitle' => __('Application Title', 'wp-job-portal'),
    'searchableHelp' => __('Employers can find this resume in Resume Search.', 'wp-job-portal'),
    'std' => WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() ? 0 : 1,
    'photoNone' => WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() ? __('No photo: employers see your initials.', 'wp-job-portal') : __('No photo: employers see the person icon.', 'wp-job-portal'),
    'noFiles' => __('No files yet', 'wp-job-portal'),
    'maxFiles' => $wpjobportal_rf_maxfiles > 0 ? sprintf(_n('up to %s file', 'up to %s files', $wpjobportal_rf_maxfiles, 'wp-job-portal'), number_format_i18n($wpjobportal_rf_maxfiles)) : '',
    'empty' => array(
        'address' => __('No address added yet.', 'wp-job-portal'),
        'education' => __('No education added yet.', 'wp-job-portal'),
        'employer' => __('No employer added yet.', 'wp-job-portal'),
        'skills' => __('No skills added yet.', 'wp-job-portal'),
        'language' => __('No language added yet.', 'wp-job-portal'),
    ),
));
