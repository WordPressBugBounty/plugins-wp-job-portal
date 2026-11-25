<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
    //include_once WPJOBPORTAL_PLUGIN_PATH.'includes/css/style_color.php';
//wp_enqueue_style('wpjobportal-color', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/color.css');
wp_enqueue_style('wpjobportal-style', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/style.css', array(), wpjobportal_asset_version('includes/css/style.css'));
wp_enqueue_style('wpjobportal-style-mobile', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/style_mobile.css',array(),'1.1.1','(max-width: 480px)');;
wp_enqueue_style('wpjobportal-jobseeker-style', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/jobseekercp.css', array('wpjobportal-design-system'), wpjobportal_asset_version('includes/css/jobseekercp.css'));
wp_enqueue_style('wpjobportal-employer-style', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/employercp.css', array(), wpjobportal_asset_version('includes/css/employercp.css'));
if (is_rtl()) {
    wp_register_style('wpjobportal-style-rtl', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/stylertl.css', array(), wpjobportal_asset_version('includes/css/stylertl.css'));
    wp_enqueue_style('wpjobportal-style-rtl');
}
// update_option( 'wpjobportalresumeeditadmin', 1 ); // extra no in use
?>
<!-- main wrapper -->
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <!-- left menu -->
    <div id="wpjobportaladmin-leftmenu">
	   <?php WPJOBPORTALincluder::getTemplate('templates/admin/leftmenue',array('wpjobportal_module' => 'resume')); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <?php
        // 2026-11 form mockup. The resume builder is the one job seekers use on the site, so it is
        // not changed: wpjobportal-admin-list.js lays it out here like the other admin forms (fields in
        // a main card, Status and Save in the side panel), and the header and "This resume" card come
        // from this template.
        $wpjobportal_rid = (int) WPJOBPORTALrequest::getVar('wpjobportalid');
        $wpjobportal_r = $wpjobportal_rid > 0 ? wpjobportal::$_db->get_row('SELECT id, application_title, first_name, last_name, email_address, photo, status, created, last_modified, hits, searchable FROM `' . wpjobportal::$_db->prefix . 'wj_portal_resume` WHERE id = ' . $wpjobportal_rid) : null;
        $wpjobportal_r_edit = (bool) $wpjobportal_r;
        $wpjobportal_r_name = $wpjobportal_r ? trim($wpjobportal_r->first_name . ' ' . $wpjobportal_r->last_name) : '';
        $wpjobportal_r_apps = $wpjobportal_r ? (int) wpjobportal::$_db->get_var('SELECT COUNT(id) FROM `' . wpjobportal::$_db->prefix . 'wj_portal_jobapply` WHERE cvid = ' . (int) $wpjobportal_r->id) : 0;
        $wpjobportal_r_apps_url = $wpjobportal_r ? add_query_arg(array('page' => 'wpjobportal_jobapply', 'q' => (string) $wpjobportal_r->email_address), admin_url('admin.php')) : '';
        $wpjobportal_r_photo = '';
        if ($wpjobportal_r && !empty($wpjobportal_r->photo)) {
            $wpjobportal_up = wp_upload_dir();
            $wpjobportal_r_photo = $wpjobportal_up['baseurl'] . '/' . WPJOBPORTALincluder::getJSModel('configuration')->getConfigurationByConfigName('data_directory') . '/data/jobseeker/resume_' . (int) $wpjobportal_r->id . '/photo/' . $wpjobportal_r->photo;
        }
        $wpjobportal_r_meta = array();
        if ($wpjobportal_r) {
            $wpjobportal_approval = array(1 => array('ok', __('Approved', 'wp-job-portal')), 0 => array('wait', __('Waiting for Approval', 'wp-job-portal')), -1 => array('bad', __('Rejected', 'wp-job-portal')), 3 => array('wait', __('Pending Payment', 'wp-job-portal')));
            if (isset($wpjobportal_approval[(int) $wpjobportal_r->status])) {
                $wpjobportal_r_meta[] = array('pill' => $wpjobportal_approval[(int) $wpjobportal_r->status][0], 'text' => $wpjobportal_approval[(int) $wpjobportal_r->status][1]);
            }
            if (trim((string) $wpjobportal_r->application_title) !== '') {
                $wpjobportal_r_meta[] = array('text' => (string) $wpjobportal_r->application_title);
            }
            if (trim((string) $wpjobportal_r->email_address) !== '') {
                $wpjobportal_r_meta[] = array('text' => (string) $wpjobportal_r->email_address);
            }
            /* translators: %s: number of applications */
            $wpjobportal_r_meta[] = array('text' => sprintf(_n('%s application', '%s applications', $wpjobportal_r_apps, 'wp-job-portal'), number_format_i18n($wpjobportal_r_apps)), 'url' => $wpjobportal_r_apps_url);
        } else {
            $wpjobportal_r_meta[] = array('text' => __('Not saved yet · it shows to employers when you save it as Approved.', 'wp-job-portal'));
        }
        $wpjobportal_r_token = WPJOBPORTALincluder::getJSModel('common')->getUniqueIdForTransient();
        $wpjobportal_r_back = get_transient('current_user_token_resume_' . $wpjobportal_r_token) ? admin_url('admin.php?page=wpjobportal_resume&wpjobportal_restore_results=' . $wpjobportal_r_token) : admin_url('admin.php?page=wpjobportal_resume');
        $wpjobportal_r_more = array();
        if ($wpjobportal_r) {
            $wpjobportal_r_more[__('View Resume', 'wp-job-portal')] = admin_url('admin.php?page=wpjobportal_resume&wpjobportallt=viewresume&wpjobportalid=' . (int) $wpjobportal_r->id);
        }
        echo '<div class="wjpl wjpl-formhead">';
        WPJOBPORTAL_Admin_Form_UI::form_top(array(
            'crumbs' => array(
                array('label' => __('Candidates', 'wp-job-portal')),
                array('label' => __('Resumes', 'wp-job-portal'), 'url' => $wpjobportal_r_back),
                array('label' => $wpjobportal_r_edit ? __('Edit Resume', 'wp-job-portal') : __('Add New Resume', 'wp-job-portal')),
            ),
            'title' => $wpjobportal_r_name !== '' ? $wpjobportal_r_name : ($wpjobportal_r_edit ? __('Edit Resume', 'wp-job-portal') : __('Add New Resume', 'wp-job-portal')),
            'logo' => $wpjobportal_r_photo,
            'initials' => $wpjobportal_r_name !== '' ? WPJOBPORTAL_Admin_Form_UI::initials($wpjobportal_r_name) : '',
            'meta' => $wpjobportal_r_meta,
            'more' => $wpjobportal_r_more,
        ));
        echo '</div>';
        WPJOBPORTAL_Admin_Form_UI::scripts('resumeform');
        ?>
        <!-- page content -->
        <div id="wpjobportal-admin-wrapper" class="wjpl-resume-admin"
            data-card="<?php echo esc_attr(__('Resume Details', 'wp-job-portal')); ?>"
            data-note="<?php echo esc_attr(current_user_can('manage_options') ? __('Rows follow this site’s resume form order · order set in', 'wp-job-portal') : ''); ?>"
            data-note-link="<?php echo esc_attr(__('Forms & Fields', 'wp-job-portal')); ?>"
            data-note-url="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_fieldordering&ff=3')); ?>"
            data-publishing="<?php echo esc_attr(__('Publishing', 'wp-job-portal')); ?>"
            data-status-label="<?php echo esc_attr(__('Approval Status', 'wp-job-portal')); ?>"
            data-status-help="<?php echo esc_attr(__('Only approved resumes show to employers.', 'wp-job-portal')); ?>"
            data-save="<?php echo esc_attr(__('Save Resume', 'wp-job-portal')); ?>"
            data-cancel="<?php echo esc_attr(__('Cancel', 'wp-job-portal')); ?>"
            data-cancel-url="<?php echo esc_url($wpjobportal_r_back); ?>">
            <?php // "Back To Listing" is the breadcrumb's Resumes link now (same saved list). ?>
            <?php
                require_once(WPJOBPORTAL_PLUGIN_PATH . 'modules/resume/tmpl/addresume.inc.php');
                require_once(WPJOBPORTAL_PLUGIN_PATH . 'modules/resume/tmpl/addresume.php');
            ?>
            <?php if ($wpjobportal_r) : ?>
                <?php // Moved into the side panel by wpjobportal-admin-list.js. ?>
                <section class="wjpl-card wjpl-fcard wjpl-sidecard" id="wjpl-resume-sidecard" aria-labelledby="wjpl-fs-thisresume" hidden>
                    <h2 id="wjpl-fs-thisresume"><?php echo esc_html(__('This Resume', 'wp-job-portal')); ?></h2>
                    <dl class="wjpl-sidefacts">
                        <dt><?php echo esc_html(__('Applications', 'wp-job-portal')); ?></dt>
                        <dd><a href="<?php echo esc_url($wpjobportal_r_apps_url); ?>"><?php echo esc_html(number_format_i18n($wpjobportal_r_apps)); ?></a></dd>
                        <dt><?php echo esc_html(__('Views by employers', 'wp-job-portal')); ?></dt>
                        <dd class="is-strong"><?php echo esc_html(number_format_i18n((int) $wpjobportal_r->hits)); ?></dd>
                        <dt><?php echo esc_html(__('In resume search', 'wp-job-portal')); ?></dt>
                        <dd><?php echo esc_html((int) $wpjobportal_r->searchable === 1 ? __('Yes', 'wp-job-portal') : __('No', 'wp-job-portal')); ?></dd>
                        <dt><?php echo esc_html(__('Created', 'wp-job-portal')); ?></dt>
                        <dd><?php echo esc_html(WPJOBPORTAL_Admin_Form_UI::site_date($wpjobportal_r->created)); ?></dd>
                        <dt><?php echo esc_html(__('Last Edited', 'wp-job-portal')); ?></dt>
                        <dd><?php $wpjobportal_r_ed = WPJOBPORTAL_Admin_Form_UI::site_date($wpjobportal_r->last_modified); echo esc_html($wpjobportal_r_ed !== '' ? $wpjobportal_r_ed : __('Not edited since it was added', 'wp-job-portal')); ?></dd>
                    </dl>
                    <div class="wjpl-sidelinks">
                        <a class="wjpl-sidelink" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_resume&wpjobportallt=viewresume&wpjobportalid=' . (int) $wpjobportal_r->id)); ?>"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/></svg><span><?php echo esc_html(__('View Resume', 'wp-job-portal')); ?></span></a>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </div>
</div>
