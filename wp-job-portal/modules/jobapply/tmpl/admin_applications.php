<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * Candidates › Applications (2026-11 redesign, same design as the Jobs list:
 * tabs, filter bar, sort menu, Actions column, preview panel). Status changes
 * stay on each job's Applicants page (admin_jobappliedresume.php), so there are
 * no tick boxes or bulk actions here. The AI e-mail drafts live in the preview
 * panel and the row ⋯ menu. Styles: includes/css/wpjobportal-admin-list.css
 * (Jobs list section, .wjjl); behaviour: includes/js/wpjobportal-admin-jobs.js.
 */
WPJOBPORTAL_Admin_List_UI::enqueue();
if (!WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => 'jobapply'))) {
    return;
}
wp_enqueue_script('wpjobportal-admin-jobs', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/wpjobportal-admin-jobs.js', array('jquery'), wpjobportal_asset_version('includes/js/wpjobportal-admin-jobs.js'), true);

$wpjobportal_list = wpjobportal::$_data['applicationlist'];
$wpjobportal_f = $wpjobportal_list['filter'];
$wpjobportal_counts = $wpjobportal_list['counts'];
$link = function ($args = array()) use ($wpjobportal_f) {
    $current = $wpjobportal_f;
    if ($current['view'] === 'all') {
        $current['view'] = '';
    }
    if ($current['sort'] === 'applied|-1') {
        $current['sort'] = '';
    }
    return WPJOBPORTAL_Admin_List_UI::url('wpjobportal_jobapply', array('wpjobportallt' => 'applications') + $current, $args);
};
$wpjobportal_date_format = get_option('date_format');
$wpjobportal_date = function ($wpjobportal_value) use ($wpjobportal_date_format) {
    return date_i18n($wpjobportal_date_format, strtotime((string) $wpjobportal_value));
};
$wpjobportal_tabs = array(
    'all' => __('All', 'wp-job-portal'),
    'new' => __('Not Opened Yet', 'wp-job-portal'),
    'inbox' => __('Inbox', 'wp-job-portal'),
    'shortlisted' => __('Short Listed', 'wp-job-portal'),
    'hired' => __('Hired', 'wp-job-portal'),
    'rejected' => __('Rejected', 'wp-job-portal'),
    'spam' => __('Spam', 'wp-job-portal'),
);
$wpjobportal_sorts = array(
    'applied|-1' => __('Newest First', 'wp-job-portal'),
    'applied|1' => __('Oldest First', 'wp-job-portal'),
    'rating|-1' => __('Highest Rated', 'wp-job-portal'),
    'rating|1' => __('Lowest Rated', 'wp-job-portal'),
    'name|1' => __('Candidate A–Z', 'wp-job-portal'),
    'name|-1' => __('Candidate Z–A', 'wp-job-portal'),
    'job|1' => __('Job A–Z', 'wp-job-portal'),
    'job|-1' => __('Job Z–A', 'wp-job-portal'),
    'stat|1' => __('Status', 'wp-job-portal'),
);
$wpjobportal_sort_label = isset($wpjobportal_sorts[$wpjobportal_f['sort']]) ? $wpjobportal_sorts[$wpjobportal_f['sort']] : $wpjobportal_sorts['applied|-1'];
$wpjobportal_any_filter = ($wpjobportal_f['q'] !== '' || $wpjobportal_f['job'] || $wpjobportal_f['company'] || $wpjobportal_f['view'] !== 'all');
// action_status → pill colour and label.
$wpjobportal_statuses = array(1 => array('sky', __('Inbox', 'wp-job-portal')), 5 => array('info', __('Short Listed', 'wp-job-portal')), 3 => array('ok', __('Hired', 'wp-job-portal')), 4 => array('bad', __('Rejected', 'wp-job-portal')), 2 => array('muted', __('Spam', 'wp-job-portal')));
$wpjobportal_upload = wp_upload_dir();
$wpjobportal_data_dir = wpjobportal::$_config->getConfigurationByConfigName('data_directory');
$wpjobportal_job_title = '';
foreach ($wpjobportal_list['jobs'] as $wpjobportal_j) {
    if ((int) $wpjobportal_j->id === (int) $wpjobportal_f['job']) {
        $wpjobportal_job_title = $wpjobportal_j->title;
    }
}
$wpjobportal_icon = function ($wpjobportal_path, $wpjobportal_size = 16, $wpjobportal_width = 2) {
    return '<svg width="' . (int) $wpjobportal_size . '" height="' . (int) $wpjobportal_size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . esc_attr($wpjobportal_width) . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr($wpjobportal_path) . '"/></svg>';
};
$wpjobportal_icon_kses = array('svg' => array('width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true), 'path' => array('d' => true));
$wpjobportal_chevron = $wpjobportal_icon('M6 9l6 6 6-6', 14);
$wpjobportal_eye = 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z';
$wpjobportal_people = 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8';
$wpjobportal_ai_labels = array(
    'rejection_email' => __('Draft a Rejection E-Mail', 'wp-job-portal'),
    'offer_email' => __('Draft an Offer E-Mail', 'wp-job-portal'),
);
$wpjobportal_ai_on = class_exists('WPJOBPORTAL_AI_Tasks');
$wpjobportal_spark = 'M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9zM19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z'; // the AI icon of the left menu
?>
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <div id="wpjobportaladmin-leftmenu">
        <?php WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <div class="wjpl wjjl">
            <?php
            $wpjobportal_crumbs = array(array('label' => __('Candidates', 'wp-job-portal')));
            if ($wpjobportal_job_title !== '') {
                $wpjobportal_crumbs[] = array('label' => __('Applications', 'wp-job-portal'), 'url' => admin_url('admin.php?page=wpjobportal_jobapply&wpjobportallt=applications'));
                $wpjobportal_crumbs[] = array('label' => $wpjobportal_job_title);
            }
            // All applications is the first page of Candidates (one level): top_bar() shows no breadcrumb for a single crumb.
            WPJOBPORTAL_Admin_List_UI::top_bar($wpjobportal_crumbs);
            ?>

            <div class="wjjl-head">
                <div class="wjjl-head-text">
                    <h1 class="wjjl-h1"><?php echo esc_html($wpjobportal_job_title !== '' ? $wpjobportal_job_title : __('Applications', 'wp-job-portal')); ?></h1>
                    <p class="wjjl-summary"><?php
                    if ((int) $wpjobportal_counts['all'] === 0) {
                        echo esc_html__('No Applications Yet', 'wp-job-portal');
                    } else {
                        $wpjobportal_summary = array(
                            /* translators: %s: number of applications */
                            sprintf(_n('%s application', '%s applications', $wpjobportal_counts['all'], 'wp-job-portal'), number_format_i18n($wpjobportal_counts['all'])),
                            /* translators: %s: number of applications nobody has opened */
                            sprintf(__('%s not opened yet', 'wp-job-portal'), number_format_i18n($wpjobportal_counts['new'])),
                            /* translators: %s: number of short-listed applications */
                            sprintf(__('%s short listed', 'wp-job-portal'), number_format_i18n($wpjobportal_counts['shortlisted'])),
                        );
                        echo esc_html(implode('  ·  ', $wpjobportal_summary));
                    }
                    ?></p>
                </div>
            </div>

            <section class="wjjl-card" aria-label="<?php echo esc_attr__('Applications', 'wp-job-portal'); ?>">
                <nav class="wjjl-tabs" aria-label="<?php echo esc_attr__('Application status', 'wp-job-portal'); ?>">
                    <?php foreach ($wpjobportal_tabs as $wpjobportal_key => $wpjobportal_label) :
                        $wpjobportal_on = $wpjobportal_f['view'] === $wpjobportal_key;
                        $wpjobportal_n = isset($wpjobportal_counts[$wpjobportal_key]) ? (int) $wpjobportal_counts[$wpjobportal_key] : 0; ?>
                        <a class="wjjl-tab<?php echo $wpjobportal_on ? ' wjjl-on' : ''; ?>" href="<?php echo esc_url($link(array('view' => $wpjobportal_key === 'all' ? null : $wpjobportal_key, 'pagenum' => null))); ?>"<?php echo $wpjobportal_on ? ' aria-current="page"' : ''; ?>><?php echo esc_html($wpjobportal_label); ?><span class="wjjl-count<?php echo $wpjobportal_n ? '' : ' wjjl-zero'; ?>"><?php echo esc_html(number_format_i18n($wpjobportal_n)); ?></span></a>
                    <?php endforeach; ?>
                </nav>

                <form id="wjjl-filters" class="wjjl-filters" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
                    <input type="hidden" name="page" value="wpjobportal_jobapply">
                    <input type="hidden" name="wpjobportallt" value="applications">
                    <?php if ($wpjobportal_f['view'] !== 'all') : ?><input type="hidden" name="view" value="<?php echo esc_attr($wpjobportal_f['view']); ?>"><?php endif; ?>
                    <?php if ($wpjobportal_f['sort'] !== 'applied|-1') : ?><input type="hidden" name="sort" value="<?php echo esc_attr($wpjobportal_f['sort']); ?>"><?php endif; ?>
                    <div class="wjjl-bar">
                        <label class="wjjl-search">
                            <?php echo wp_kses($wpjobportal_icon('M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-3.5-3.5', 16), $wpjobportal_icon_kses); ?>
                            <span class="screen-reader-text"><?php echo esc_html__('Search applications', 'wp-job-portal'); ?></span>
                            <input type="search" name="q" value="<?php echo esc_attr($wpjobportal_f['q']); ?>" placeholder="<?php echo esc_attr__('Search candidate, email, resume, job or company', 'wp-job-portal'); ?>">
                        </label>
                        <button type="submit" class="wjpl-btn wjpl-btn-sec wjpl-search-go"><?php echo esc_html__('Search', 'wp-job-portal'); ?></button>
                        <span class="wjjl-select<?php echo $wpjobportal_f['job'] ? ' wjjl-on' : ''; ?>">
                            <select name="job" data-wjjl-autosubmit aria-label="<?php echo esc_attr__('Job', 'wp-job-portal'); ?>">
                                <option value=""><?php echo esc_html__('Job', 'wp-job-portal'); ?></option>
                                <?php foreach ($wpjobportal_list['jobs'] as $wpjobportal_j) : ?>
                                    <option value="<?php echo esc_attr($wpjobportal_j->id); ?>"<?php selected((int) $wpjobportal_f['job'], (int) $wpjobportal_j->id); ?>><?php echo esc_html($wpjobportal_j->title); ?></option>
                                <?php endforeach; ?>
                            </select><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                        </span>
                        <span class="wjjl-select<?php echo $wpjobportal_f['company'] ? ' wjjl-on' : ''; ?>">
                            <select name="company" data-wjjl-autosubmit aria-label="<?php echo esc_attr__('Company', 'wp-job-portal'); ?>">
                                <option value=""><?php echo esc_html__('Company', 'wp-job-portal'); ?></option>
                                <?php foreach ($wpjobportal_list['companies'] as $wpjobportal_co) : ?>
                                    <option value="<?php echo esc_attr($wpjobportal_co->id); ?>"<?php selected((int) $wpjobportal_f['company'], (int) $wpjobportal_co->id); ?>><?php echo esc_html($wpjobportal_co->name); ?></option>
                                <?php endforeach; ?>
                            </select><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                        </span>
                        <?php if ($wpjobportal_any_filter) : ?>
                            <a class="wjjl-textbtn" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_jobapply&wpjobportallt=applications')); ?>"><?php echo esc_html__('Reset', 'wp-job-portal'); ?></a>
                        <?php endif; ?>
                        <span class="wjjl-grow"></span>
                        <div class="wjjl-dd">
                            <button type="button" class="wjjl-chipbtn" data-wjjl-toggle aria-expanded="false" aria-haspopup="true">
                                <?php echo wp_kses($wpjobportal_icon('M7 4v16M3 16l4 4 4-4M17 20V4M13 8l4-4 4 4', 15), $wpjobportal_icon_kses); ?>
                                <span class="screen-reader-text"><?php echo esc_html__('Sort:', 'wp-job-portal'); ?> </span><?php echo esc_html($wpjobportal_sort_label); ?>
                            </button>
                            <div class="wjjl-menu wjjl-menu-right wjjl-menu-sort" role="menu" hidden>
                                <?php foreach ($wpjobportal_sorts as $wpjobportal_key => $wpjobportal_label) :
                                    $wpjobportal_on = $wpjobportal_f['sort'] === $wpjobportal_key; ?>
                                    <a role="menuitemradio" aria-checked="<?php echo $wpjobportal_on ? 'true' : 'false'; ?>" class="<?php echo $wpjobportal_on ? 'wjjl-on' : ''; ?>" href="<?php echo esc_url($link(array('sort' => $wpjobportal_key === 'applied|-1' ? null : $wpjobportal_key, 'pagenum' => null))); ?>"><?php echo esc_html($wpjobportal_label); ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </form>

                <?php if (!empty($wpjobportal_list['rows'])) : ?>
                <div class="wjjl-scroll">
                    <table class="wjjl-table wjjl-nocb wjjl-table-main">
                        <thead><tr>
                            <th scope="col" class="wjjl-c-job"><?php echo esc_html__('Candidate', 'wp-job-portal'); ?></th>
                            <th scope="col" class="wjjl-c-owner"><?php echo esc_html__('Job', 'wp-job-portal'); ?></th>
                            <th scope="col" class="wjjl-c-rate"><?php echo esc_html__('Rating', 'wp-job-portal'); ?></th>
                            <th scope="col" class="wjjl-c-status"><?php echo esc_html__('Status', 'wp-job-portal'); ?></th>
                            <th scope="col" class="wjjl-c-exp"><?php echo esc_html__('Applied', 'wp-job-portal'); ?></th>
                            <th scope="col" class="wjjl-c-acts"><?php echo esc_html__('Actions', 'wp-job-portal'); ?></th>
                        </tr></thead>
                        <tbody>
                        <?php
                        $wpjobportal_previews = array();
                        foreach ($wpjobportal_list['rows'] as $wpjobportal_c) :
                            $id = (int) $wpjobportal_c->id;
                            $wpjobportal_name = trim((string) $wpjobportal_c->first_name . ' ' . (string) $wpjobportal_c->last_name);
                            $wpjobportal_shown = $wpjobportal_name !== '' ? $wpjobportal_name : sprintf(/* translators: %d: application id */ __('Application #%d', 'wp-job-portal'), $id);
                            $wpjobportal_resume = (int) $wpjobportal_c->cvid ? admin_url('admin.php?page=wpjobportal_resume&wpjobportallt=viewresume&wpjobportalid=' . (int) $wpjobportal_c->cvid) : '';
                            $wpjobportal_applicants = admin_url('admin.php?page=wpjobportal_jobapply&wpjobportallt=jobappliedresume&jobid=' . (int) $wpjobportal_c->jobid);
                            $wpjobportal_photo = trim((string) $wpjobportal_c->photo) !== '' ? $wpjobportal_upload['baseurl'] . '/' . $wpjobportal_data_dir . '/data/jobseeker/resume_' . (int) $wpjobportal_c->cvid . '/photo/' . $wpjobportal_c->photo : '';
                            $wpjobportal_initials = strtoupper(implode('', array_map(function ($w) { return function_exists('mb_substr') ? mb_substr($w, 0, 1) : substr($w, 0, 1); }, array_slice(preg_split('/\s+/', $wpjobportal_name, -1, PREG_SPLIT_NO_EMPTY), 0, 2))));
                            $wpjobportal_withdrawn = isset($wpjobportal_c->applystatus) && (int) $wpjobportal_c->applystatus === WPJOBPORTAL_Application_Status::APPLY_WITHDRAWN;
                            $status = isset($wpjobportal_statuses[(int) $wpjobportal_c->action_status]) ? $wpjobportal_statuses[(int) $wpjobportal_c->action_status] : array('muted', __('No status', 'wp-job-portal'));
                            if ($wpjobportal_withdrawn) {
                                $status = array('muted', __('Withdrawn by Candidate', 'wp-job-portal'));
                            }
                            $wpjobportal_stage = ($wpjobportal_list['recruit'] && !empty($wpjobportal_c->stagetitle)) ? (string) $wpjobportal_c->stagetitle : '';
                            $wpjobportal_stage_color = $wpjobportal_stage !== '' && sanitize_hex_color((string) $wpjobportal_c->stagecolor) ? $wpjobportal_c->stagecolor : '#64748b';
                            $wpjobportal_title = trim(wpjobportal::wpjobportal_getVariableValue((string) $wpjobportal_c->application_title));
                            $wpjobportal_email = trim((string) $wpjobportal_c->email_address);
                            $wpjobportal_rating = (float) $wpjobportal_c->rating;
                            $wpjobportal_location = !empty($wpjobportal_c->city) ? WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($wpjobportal_c->city) : '';
                            $wpjobportal_days = max(0, (int) floor((current_time('timestamp') - strtotime((string) $wpjobportal_c->apply_date)) / DAY_IN_SECONDS));
                            if (0 === $wpjobportal_days) {
                                $wpjobportal_ago = __('Today', 'wp-job-portal');
                            } else {
                                /* translators: %s: number of days */
                                $wpjobportal_ago = sprintf(_n('%s day ago', '%s days ago', $wpjobportal_days, 'wp-job-portal'), number_format_i18n($wpjobportal_days));
                            }
                            $wpjobportal_badges = array();
                            if (!(int) $wpjobportal_c->resumeview) {
                                $wpjobportal_badges[] = array('unread', __('Not opened', 'wp-job-portal'));
                            }
                            if ((int) $wpjobportal_c->quick_apply) {
                                $wpjobportal_badges[] = array('mode', __('Quick Apply', 'wp-job-portal'));
                            }
                            $wpjobportal_meta = array();
                            if ($wpjobportal_title !== '') { $wpjobportal_meta[] = $wpjobportal_title; }
                            if ($wpjobportal_email !== '') { $wpjobportal_meta[] = $wpjobportal_email; }
                            if ((int) $wpjobportal_c->coverletterid) { $wpjobportal_meta[] = __('With a cover letter', 'wp-job-portal'); }
                            // AI drafts: only what the AI settings allow (empty when AI is off).
                            $wpjobportal_ai_html = $wpjobportal_ai_on ? (string) WPJOBPORTAL_AI_Tasks::toolbar(array('rejection_email', 'offer_email'), array('application' => $id, 'compact' => true)) : '';
                            $wpjobportal_ai_tasks = array();
                            foreach ($wpjobportal_ai_labels as $wpjobportal_task => $wpjobportal_task_label) {
                                if (strpos($wpjobportal_ai_html, 'wpjp-ai-task-' . $wpjobportal_task) !== false) {
                                    $wpjobportal_ai_tasks[$wpjobportal_task] = $wpjobportal_task_label;
                                }
                            }
                            ?>
                            <tr id="application_<?php echo esc_attr($id); ?>" data-id="<?php echo esc_attr($id); ?>">
                                <td class="wjjl-c-job">
                                    <div class="wjjl-job">
                                        <?php if ($wpjobportal_photo !== '') : ?>
                                            <img class="wjjl-logo wjjl-round" src="<?php echo esc_url($wpjobportal_photo); ?>" alt="" loading="lazy">
                                        <?php else : ?>
                                            <span class="wjjl-logo wjjl-logo-txt wjjl-round" aria-hidden="true"><?php echo esc_html($wpjobportal_initials !== '' ? $wpjobportal_initials : '—'); ?></span>
                                        <?php endif; ?>
                                        <div class="wjjl-job-body">
                                            <div class="wjjl-job-top">
                                                <a class="wjjl-title" href="<?php echo esc_url($wpjobportal_resume !== '' ? $wpjobportal_resume : $wpjobportal_applicants); ?>" data-wjjl-preview="<?php echo esc_attr($id); ?>"><?php echo esc_html($wpjobportal_shown); ?></a>
                                                <?php foreach ($wpjobportal_badges as $wpjobportal_b) : ?>
                                                    <span class="wjjl-badge wjjl-b-<?php echo esc_attr($wpjobportal_b[0]); ?>"><?php echo esc_html($wpjobportal_b[1]); ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="wjjl-meta">
                                                <?php if ($wpjobportal_meta) : ?>
                                                    <?php foreach ($wpjobportal_meta as $wpjobportal_i => $wpjobportal_m) : ?>
                                                        <?php if ($wpjobportal_i > 0) : ?><span class="wjjl-dot" aria-hidden="true">·</span><?php endif; ?>
                                                        <span><?php echo esc_html($wpjobportal_m); ?></span>
                                                    <?php endforeach; ?>
                                                <?php else : ?>
                                                    <span class="wjjl-warn"><?php echo esc_html__('Resume not found', 'wp-job-portal'); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="wjjl-c-owner" data-label="<?php echo esc_attr__('Job', 'wp-job-portal'); ?>">
                                    <div class="wjjl-strong"><a href="<?php echo esc_url($wpjobportal_applicants); ?>"><?php echo esc_html((string) $wpjobportal_c->jobtitle); ?></a></div>
                                    <?php if (trim((string) $wpjobportal_c->companyname) !== '') : ?><div class="wjjl-small"><?php echo esc_html($wpjobportal_c->companyname); ?></div><?php endif; ?>
                                </td>
                                <td class="wjjl-c-rate" data-label="<?php echo esc_attr__('Rating', 'wp-job-portal'); ?>">
                                    <?php if ($wpjobportal_rating > 0) : ?>
                                        <span class="wjjl-stars" title="<?php echo esc_attr(sprintf(/* translators: %s: rating out of 5 */ __('%s out of 5', 'wp-job-portal'), number_format_i18n($wpjobportal_rating, 1))); ?>">★ <?php echo esc_html(number_format_i18n($wpjobportal_rating, 1)); ?></span>
                                    <?php else : ?>
                                        <span class="wjjl-muted"><?php echo esc_html__('Not rated', 'wp-job-portal'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="wjjl-c-status" data-label="<?php echo esc_attr__('Status', 'wp-job-portal'); ?>">
                                    <span class="wjjl-pill wjjl-p-<?php echo esc_attr($status[0]); ?>"><span class="wjjl-pdot" aria-hidden="true"></span><?php echo esc_html($status[1]); ?></span>
                                    <?php if ($wpjobportal_stage !== '') : ?>
                                        <div class="wjjl-small"><span class="wjjl-sq" style="<?php echo esc_attr('background-color:' . $wpjobportal_stage_color); ?>"></span><?php echo esc_html(sprintf(/* translators: %s: pipeline stage */ __('Stage: %s', 'wp-job-portal'), $wpjobportal_stage)); ?></div>
                                    <?php endif; ?>
                                    <?php // 2026-11-23 C1: the date column, shown inside Status on 1252–1439px screens (CSS); hidden otherwise. ?>
                                    <div class="wjjl-exp-inline"><?php echo esc_html(sprintf(/* translators: %s: date */ __('Applied %s', 'wp-job-portal'), $wpjobportal_date($wpjobportal_c->apply_date)) . ' · ' . $wpjobportal_ago); ?></div>
                                </td>
                                <td class="wjjl-c-exp" data-label="<?php echo esc_attr__('Applied', 'wp-job-portal'); ?>">
                                    <div><?php echo esc_html($wpjobportal_date($wpjobportal_c->apply_date)); ?></div>
                                    <div class="wjjl-small"><?php echo esc_html($wpjobportal_ago); ?></div>
                                </td>
                                <td class="wjjl-c-acts">
                                    <div class="wjjl-acts">
                                        <?php if ($wpjobportal_resume !== '') : ?>
                                            <a class="wjjl-iconbtn" href="<?php echo esc_url($wpjobportal_resume); ?>" title="<?php echo esc_attr__('View Resume', 'wp-job-portal'); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: candidate name */ __('View the resume of %s', 'wp-job-portal'), $wpjobportal_shown)); ?>"><?php echo wp_kses($wpjobportal_icon($wpjobportal_eye, 16, 1.9), $wpjobportal_icon_kses); ?></a>
                                        <?php else : ?>
                                            <span class="wjjl-iconbtn wjjl-off" title="<?php echo esc_attr__('Resume not found', 'wp-job-portal'); ?>" aria-hidden="true"><?php echo wp_kses($wpjobportal_icon($wpjobportal_eye, 16, 1.9), $wpjobportal_icon_kses); ?></span>
                                        <?php endif; ?>
                                        <a class="wjjl-iconbtn" href="<?php echo esc_url($wpjobportal_applicants); ?>" title="<?php echo esc_attr__('Change status on the job\'s applicants', 'wp-job-portal'); ?>" data-short="<?php echo esc_attr__('Applicants', 'wp-job-portal'); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: job title */ __('Applicants of %s', 'wp-job-portal'), $wpjobportal_c->jobtitle)); ?>"><?php echo wp_kses($wpjobportal_icon($wpjobportal_people, 16, 1.9), $wpjobportal_icon_kses); ?></a>
                                        <div class="wjjl-dd">
                                            <button type="button" class="wjjl-iconbtn" data-wjjl-toggle aria-expanded="false" aria-haspopup="true" title="<?php echo esc_attr__('More', 'wp-job-portal'); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: candidate name */ __('More actions for %s', 'wp-job-portal'), $wpjobportal_shown)); ?>"><?php echo wp_kses($wpjobportal_icon('M5 12h.01M12 12h.01M19 12h.01', 16, 3), $wpjobportal_icon_kses); ?></button>
                                            <div class="wjjl-menu wjjl-menu-right wjjl-rowmenu" role="menu" hidden>
                                                <a role="menuitem" href="<?php echo esc_url($wpjobportal_applicants); ?>"><?php echo esc_html__('Change Status on the Job\'s Applicants', 'wp-job-portal'); ?></a>
                                                <a role="menuitem" href="<?php echo esc_url($link(array('job' => (int) $wpjobportal_c->jobid, 'pagenum' => null))); ?>"><?php echo esc_html__('Only This Job', 'wp-job-portal'); ?></a>
                                                <?php if ($wpjobportal_ai_tasks) : ?>
                                                    <span class="wjjl-sep" role="separator"></span>
                                                    <?php // 2026-11-20 (owner): the AI actions stand out — own labelled group, sparkle icon, indigo. ?>
                                                    <span class="wjjl-menu-group wjjl-menu-group-ai" aria-hidden="true"><?php echo wp_kses($wpjobportal_icon($wpjobportal_spark, 13, 2), $wpjobportal_icon_kses); ?><?php echo esc_html__('AI Writer', 'wp-job-portal'); ?></span>
                                                    <?php foreach ($wpjobportal_ai_tasks as $wpjobportal_task => $wpjobportal_task_label) : ?>
                                                        <button type="button" role="menuitem" class="wjjl-ai-item" data-wjjl-ai="<?php echo esc_attr($wpjobportal_task); ?>" data-id="<?php echo esc_attr($id); ?>"><?php echo wp_kses($wpjobportal_icon($wpjobportal_spark, 15, 1.9), $wpjobportal_icon_kses); ?><span><?php echo esc_html($wpjobportal_task_label); ?></span></button>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php
                            ob_start();
                            ?>
                            <template id="wjjl-pv-<?php echo esc_attr($id); ?>">
                                <div class="wjjl-pv-head">
                                    <?php if ($wpjobportal_photo !== '') : ?>
                                        <img class="wjjl-logo wjjl-logo-lg wjjl-round" src="<?php echo esc_url($wpjobportal_photo); ?>" alt="">
                                    <?php else : ?>
                                        <span class="wjjl-logo wjjl-logo-lg wjjl-logo-txt wjjl-round" aria-hidden="true"><?php echo esc_html($wpjobportal_initials !== '' ? $wpjobportal_initials : '—'); ?></span>
                                    <?php endif; ?>
                                    <div class="wjjl-pv-titles">
                                        <h2 class="wjjl-pv-title" id="wjjl-pv-title"><?php echo esc_html($wpjobportal_shown); ?></h2>
                                        <div class="wjjl-pv-sub"><?php echo esc_html(sprintf(/* translators: 1: job title, 2: company */ __('Applied to %1$s', 'wp-job-portal'), (string) $wpjobportal_c->jobtitle) . (trim((string) $wpjobportal_c->companyname) !== '' ? '  ·  ' . $wpjobportal_c->companyname : '')); ?></div>
                                    </div>
                                    <button type="button" class="wjjl-iconbtn wjjl-pv-close" data-wjjl-close aria-label="<?php echo esc_attr__('Close preview', 'wp-job-portal'); ?>"><?php echo wp_kses($wpjobportal_icon('M6 6l12 12M18 6L6 18', 16, 2.2), $wpjobportal_icon_kses); ?></button>
                                </div>
                                <div class="wjjl-pv-badges">
                                    <span class="wjjl-pill wjjl-p-<?php echo esc_attr($status[0]); ?>"><span class="wjjl-pdot" aria-hidden="true"></span><?php echo esc_html($status[1]); ?></span>
                                    <?php foreach ($wpjobportal_badges as $wpjobportal_b) : ?>
                                        <span class="wjjl-badge wjjl-b-<?php echo esc_attr($wpjobportal_b[0]); ?>"><?php echo esc_html($wpjobportal_b[1]); ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <div class="wjjl-pv-btns">
                                    <?php if ($wpjobportal_resume !== '') : ?>
                                        <a class="wjjl-btn wjjl-btn-pri" href="<?php echo esc_url($wpjobportal_resume); ?>"><?php echo esc_html__('View Resume', 'wp-job-portal'); ?></a>
                                    <?php endif; ?>
                                    <a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($wpjobportal_applicants); ?>"><?php echo esc_html__('Change status', 'wp-job-portal'); ?></a>
                                    <a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($link(array('job' => (int) $wpjobportal_c->jobid, 'pagenum' => null))); ?>"><?php echo esc_html__('Only This Job', 'wp-job-portal'); ?></a>
                                </div>
                                <?php if ($wpjobportal_ai_html !== '') : ?>
                                    <div class="wjjl-pv-sec wjjl-pv-ai">
                                        <h3><?php echo esc_html__('AI Drafts', 'wp-job-portal'); ?></h3>
                                        <?php echo $wpjobportal_ai_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts by WPJOBPORTAL_AI_Tasks::toolbar() ?>
                                    </div>
                                <?php endif; ?>
                                <div class="wjjl-pv-sec wjjl-pv-grow">
                                    <h3><?php echo esc_html__('Details', 'wp-job-portal'); ?></h3>
                                    <dl class="wjjl-dl">
                                        <?php
                                        $wpjobportal_details = array(
                                            __('Status', 'wp-job-portal') => $status[1],
                                        );
                                        if ($wpjobportal_stage !== '') {
                                            $wpjobportal_details[__('Pipeline stage', 'wp-job-portal')] = $wpjobportal_stage;
                                        }
                                        $wpjobportal_details[__('Rating', 'wp-job-portal')] = $wpjobportal_rating > 0 ? sprintf(/* translators: %s: rating out of 5 */ __('%s out of 5', 'wp-job-portal'), number_format_i18n($wpjobportal_rating, 1)) : __('Not rated', 'wp-job-portal');
                                        $wpjobportal_details[__('Resume', 'wp-job-portal')] = $wpjobportal_title !== '' ? $wpjobportal_title : __('Not set', 'wp-job-portal');
                                        $wpjobportal_details[__('Email', 'wp-job-portal')] = $wpjobportal_email !== '' ? $wpjobportal_email : __('Not set', 'wp-job-portal');
                                        $wpjobportal_details[__('Phone', 'wp-job-portal')] = trim((string) $wpjobportal_c->cell) !== '' ? $wpjobportal_c->cell : __('Not set', 'wp-job-portal');
                                        $wpjobportal_details[__('Location', 'wp-job-portal')] = $wpjobportal_location !== '' ? $wpjobportal_location : __('Not set', 'wp-job-portal');
                                        $wpjobportal_details[__('Expected Salary', 'wp-job-portal')] = trim((string) $wpjobportal_c->salaryfixed) !== '' ? (is_numeric($wpjobportal_c->salaryfixed) ? number_format_i18n((float) $wpjobportal_c->salaryfixed) : $wpjobportal_c->salaryfixed) : __('Not set', 'wp-job-portal');
                                        $wpjobportal_details[__('Cover Letter', 'wp-job-portal')] = (int) $wpjobportal_c->coverletterid ? __('Yes', 'wp-job-portal') : __('No', 'wp-job-portal');
                                        $wpjobportal_details[__('Applied with', 'wp-job-portal')] = (int) $wpjobportal_c->quick_apply ? __('Quick Apply', 'wp-job-portal') : __('A resume', 'wp-job-portal');
                                        $wpjobportal_details[__('Opened', 'wp-job-portal')] = (int) $wpjobportal_c->resumeview ? __('Yes', 'wp-job-portal') : __('Not yet', 'wp-job-portal');
                                        $wpjobportal_details[__('Applied', 'wp-job-portal')] = $wpjobportal_date($wpjobportal_c->apply_date) . '  ·  ' . $wpjobportal_ago;
                                        foreach ($wpjobportal_details as $wpjobportal_k => $wpjobportal_v) : ?>
                                            <dt><?php echo esc_html($wpjobportal_k); ?></dt>
                                            <dd><?php echo esc_html($wpjobportal_v); ?></dd>
                                        <?php endforeach; ?>
                                    </dl>
                                </div>
                            </template>
                            <?php
                            $wpjobportal_previews[] = ob_get_clean();
                        endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php
                // Escaped above, while each template was drawn.
                echo implode('', $wpjobportal_previews); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                ?>
                <?php else : ?>
                    <div class="wjjl-empty">
                        <span class="wjjl-empty-icon" aria-hidden="true"><?php echo wp_kses($wpjobportal_icon('M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z', 24, 1.8), $wpjobportal_icon_kses); ?></span>
                        <?php $wpjobportal_empty_tab = WPJOBPORTAL_Admin_Jobs_List_UI::empty_tab_label($wpjobportal_tabs, $wpjobportal_counts, $wpjobportal_f['view']); ?>
                        <?php if ($wpjobportal_list['total'] > 0) : ?>
                            <h2><?php echo esc_html__('Nothing on This Page', 'wp-job-portal'); ?></h2>
                            <p><?php echo esc_html__('This list has fewer pages now.', 'wp-job-portal'); ?></p>
                            <div class="wjjl-empty-acts"><a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($link(array('pagenum' => null))); ?>"><?php echo esc_html__('Go to the first page', 'wp-job-portal'); ?></a></div>
                        <?php elseif ((int) $wpjobportal_counts['all'] === 0) : ?>
                            <h2><?php echo esc_html__('No Applications Yet', 'wp-job-portal'); ?></h2>
                            <p><?php echo esc_html__('When job seekers apply to jobs, their applications appear here.', 'wp-job-portal'); ?></p>
                            <div class="wjjl-empty-acts"><a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_job')); ?>"><?php echo esc_html__('See the jobs', 'wp-job-portal'); ?></a></div>
                        <?php elseif ('' !== $wpjobportal_empty_tab) : ?>
                            <h2><?php echo esc_html(sprintf(/* translators: %s: status tab name, e.g. Waiting for Approval */ __('Nothing in %s', 'wp-job-portal'), '“' . $wpjobportal_empty_tab . '”')); ?></h2>
                            <p><?php echo esc_html__('This tab is empty right now.', 'wp-job-portal'); ?></p>
                            <div class="wjjl-empty-acts"><a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($link(array('view' => null, 'pagenum' => null))); ?>"><?php echo esc_html__('Show All', 'wp-job-portal'); ?></a></div>
                        <?php else : ?>
                            <h2><?php echo esc_html__('No Applications Match These Filters', 'wp-job-portal'); ?></h2>
                            <p><?php echo esc_html__('Try fewer words, or reset the filters.', 'wp-job-portal'); ?></p>
                            <div class="wjjl-empty-acts"><a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_jobapply&wpjobportallt=applications')); ?>"><?php echo esc_html__('Reset filters', 'wp-job-portal'); ?></a></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php
                $wpjobportal_total = (int) $wpjobportal_list['total'];
                if ($wpjobportal_total > 0) :
                    $wpjobportal_limit = max(1, WPJOBPORTALpagination::getLimit());
                    $wpjobportal_current = max(1, (int) WPJOBPORTALpagination::$_currentpage);
                    $wpjobportal_pages = max(1, (int) ceil($wpjobportal_total / $wpjobportal_limit));
                    $wpjobportal_first = (($wpjobportal_current - 1) * $wpjobportal_limit) + 1;
                    $wpjobportal_last = min($wpjobportal_total, $wpjobportal_current * $wpjobportal_limit);
                    ?>
                    <div class="wjjl-foot">
                        <span><?php
                        if ($wpjobportal_first > $wpjobportal_total) {
                            /* translators: %s: total applications */
                            echo esc_html(sprintf(_n('%s application', '%s applications', $wpjobportal_total, 'wp-job-portal'), number_format_i18n($wpjobportal_total)));
                        } elseif ($wpjobportal_first === $wpjobportal_last) {
                            /* translators: 1: row shown, 2: total applications */
                            echo wp_kses(sprintf(_n('Showing <b>%1$s</b> of %2$s application', 'Showing <b>%1$s</b> of %2$s applications', $wpjobportal_total, 'wp-job-portal'), number_format_i18n($wpjobportal_first), number_format_i18n($wpjobportal_total)), array('b' => array()));
                        } else {
                            /* translators: 1: first row shown, 2: last row shown, 3: total applications */
                            echo wp_kses(sprintf(__('Showing <b>%1$s–%2$s</b> of %3$s applications', 'wp-job-portal'), number_format_i18n($wpjobportal_first), number_format_i18n($wpjobportal_last), number_format_i18n($wpjobportal_total)), array('b' => array()));
                        }
                        ?></span>
                        <div class="wjjl-pager">
                            <label class="wjjl-per"><?php echo esc_html__('Rows per Page', 'wp-job-portal'); ?>
                                <span class="wjjl-select wjjl-select-sm">
                                    <select name="per" form="wjjl-filters" data-wjjl-autosubmit>
                                        <?php foreach (array(10, 20, 50, 100) as $wpjobportal_n) : ?>
                                            <option value="<?php echo esc_attr($wpjobportal_n); ?>"<?php selected($wpjobportal_limit, $wpjobportal_n); ?>><?php echo esc_html(number_format_i18n($wpjobportal_n)); ?></option>
                                        <?php endforeach; ?>
                                    </select><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                                </span>
                            </label>
                            <?php if ($wpjobportal_pages > 1) : ?>
                                <nav class="wjjl-pages" aria-label="<?php echo esc_attr__('Pages', 'wp-job-portal'); ?>">
                                    <?php
                                    $wpjobportal_page_link = function ($page) use ($link) {
                                        return $link(array('pagenum' => $page > 1 ? $page : null));
                                    };
                                    if ($wpjobportal_current > 1) : ?>
                                        <a href="<?php echo esc_url($wpjobportal_page_link($wpjobportal_current - 1)); ?>" aria-label="<?php echo esc_attr__('Previous page', 'wp-job-portal'); ?>">‹</a>
                                    <?php else : ?><span class="wjjl-off" aria-hidden="true">‹</span><?php endif; ?>
                                    <?php
                                    for ($wpjobportal_p = 1; $wpjobportal_p <= $wpjobportal_pages; $wpjobportal_p++) {
                                        if ($wpjobportal_p !== 1 && $wpjobportal_p !== $wpjobportal_pages && abs($wpjobportal_p - $wpjobportal_current) > 1) {
                                            if (abs($wpjobportal_p - $wpjobportal_current) === 2) {
                                                echo '<span class="wjjl-gap" aria-hidden="true">…</span>';
                                            }
                                            continue;
                                        }
                                        if ($wpjobportal_p === $wpjobportal_current) {
                                            echo '<span class="wjjl-on" aria-current="page">' . esc_html(number_format_i18n($wpjobportal_p)) . '</span>';
                                        } else {
                                            echo '<a href="' . esc_url($wpjobportal_page_link($wpjobportal_p)) . '">' . esc_html(number_format_i18n($wpjobportal_p)) . '</a>';
                                        }
                                    }
                                    ?>
                                    <?php if ($wpjobportal_current < $wpjobportal_pages) : ?>
                                        <a href="<?php echo esc_url($wpjobportal_page_link($wpjobportal_current + 1)); ?>" aria-label="<?php echo esc_attr__('Next page', 'wp-job-portal'); ?>">›</a>
                                    <?php else : ?><span class="wjjl-off" aria-hidden="true">›</span><?php endif; ?>
                                </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <aside class="wjjl-pv" role="dialog" aria-modal="false" aria-labelledby="wjjl-pv-title" hidden>
                <div class="wjjl-pv-body"></div>
            </aside>
        </div>
    </div>
</div>
