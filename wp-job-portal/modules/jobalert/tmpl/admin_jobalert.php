<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * Jobs › Job alerts (2026-11 redesign, same design as the Jobs list).
 * Parts: WPJOBPORTAL_Admin_Jobs_List_UI. Classic screen: admin_jobalert_classic.php.
 */
WPJOBPORTAL_Admin_Jobs_List_UI::enqueue();
if (!WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => 'jobalert'))) {
    return;
}
$ui = 'WPJOBPORTAL_Admin_Jobs_List_UI';

$wpjobportal_list = wpjobportal::$_data['jobalertlist'];
$wpjobportal_f = $wpjobportal_list['filter'];
$wpjobportal_counts = $wpjobportal_list['counts'];
$link = function ($args = array()) use ($wpjobportal_f) {
    $current = $wpjobportal_f;
    if ($current['view'] === 'all') {
        $current['view'] = '';
    }
    if ($current['sort'] === 'created|-1') {
        $current['sort'] = '';
    }
    return WPJOBPORTAL_Admin_List_UI::url('wpjobportal_jobalert', $current, $args);
};
$wpjobportal_here = $link(array('pagenum' => WPJOBPORTALpagination::$_currentpage > 1 ? WPJOBPORTALpagination::$_currentpage : null));
$wpjobportal_nonce = wp_create_nonce('wpjobportal_job_alert_nonce');
$wpjobportal_all_tabs = array(
    'all' => __('All', 'wp-job-portal'),
    'approved' => __('Approved', 'wp-job-portal'),
    'waiting' => __('Waiting for Approval', 'wp-job-portal'),
    'rejected' => __('Rejected', 'wp-job-portal'),
    'payment' => __('Pending Payment', 'wp-job-portal'),
);
$wpjobportal_tabs = array_intersect_key($wpjobportal_all_tabs, array_flip($wpjobportal_list['views']));
$wpjobportal_statuses = array(1 => array('ok', __('Approved', 'wp-job-portal')), 0 => array('wait', __('Waiting for Approval', 'wp-job-portal')), -1 => array('bad', __('Rejected', 'wp-job-portal')), 3 => array('wait', __('Pending Payment', 'wp-job-portal')));
$wpjobportal_frequencies = array(1 => __('Daily', 'wp-job-portal'), 2 => __('Weekly', 'wp-job-portal'), 3 => __('Monthly', 'wp-job-portal'), 4 => __('Instant', 'wp-job-portal'));
$wpjobportal_add_url = admin_url('admin.php?page=wpjobportal_jobalert&wpjobportallt=formjobalert');
$wpjobportal_any_filter = ($wpjobportal_f['q'] !== '' || $wpjobportal_f['cat'] || $wpjobportal_f['freq'] !== '' || $wpjobportal_f['view'] !== 'all');
$wpjobportal_categories = array();
foreach ($wpjobportal_list['categories'] as $cat) {
    $wpjobportal_categories[$cat->id] = wpjobportal::wpjobportal_getVariableValue($cat->title);
}
$wpjobportal_icon_bell = 'M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0';
?>
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <div id="wpjobportaladmin-leftmenu">
        <?php WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <div class="wjpl wjjl">
            <?php
            WPJOBPORTAL_Admin_List_UI::top_bar(array(array('label' => __('Jobs', 'wp-job-portal'), 'url' => admin_url('admin.php?page=wpjobportal_job')), array('label' => __('Job Alerts', 'wp-job-portal'))));
            $wpjobportal_summary = (int) $wpjobportal_counts['all'] === 0 ? __('No Job Alerts Yet', 'wp-job-portal') : implode('  ·  ', array_filter(array(
                /* translators: %s: number of job alerts */
                sprintf(_n('%s alert', '%s alerts', $wpjobportal_counts['all'], 'wp-job-portal'), number_format_i18n($wpjobportal_counts['all'])),
                /* translators: %s: number of approved job alerts */
                isset($wpjobportal_counts['approved']) ? sprintf(__('%s sending emails', 'wp-job-portal'), number_format_i18n($wpjobportal_counts['approved'])) : '',
            )));
            $ui::head(__('Job Alerts', 'wp-job-portal'), $wpjobportal_summary,
                array(__('Job Alert Form Fields', 'wp-job-portal') => admin_url('admin.php?page=wpjobportal_fieldordering&ff=6')),
                array('label' => __('Add New Job Alert', 'wp-job-portal'), 'url' => $wpjobportal_add_url));

            $ui::card_open(__('Job Alerts', 'wp-job-portal'));
            if (count($wpjobportal_tabs) > 1) {
                $ui::tabs($wpjobportal_tabs, $wpjobportal_counts, $wpjobportal_f['view'], function ($key) use ($link) {
                    return $link(array('view' => $key === 'all' ? null : $key, 'pagenum' => null));
                }, __('Job alert status', 'wp-job-portal'));
            }
            $ui::filters_open(array('page' => 'wpjobportal_jobalert', 'view' => $wpjobportal_f['view'] !== 'all' ? $wpjobportal_f['view'] : '', 'sort' => $wpjobportal_f['sort'] !== 'created|-1' ? $wpjobportal_f['sort'] : ''));
            $ui::search('q', $wpjobportal_f['q'], __('Search name, email or keywords', 'wp-job-portal'), __('Search job alerts', 'wp-job-portal'));
            $ui::select('cat', __('Category', 'wp-job-portal'), $wpjobportal_categories, $wpjobportal_f['cat']);
            $ui::select('freq', __('Frequency', 'wp-job-portal'), $wpjobportal_frequencies, $wpjobportal_f['freq']);
            $ui::reset_link($wpjobportal_any_filter, admin_url('admin.php?page=wpjobportal_jobalert'));
            $ui::sort_menu(array(
                'created|-1' => __('Newest First', 'wp-job-portal'),
                'created|1' => __('Oldest First', 'wp-job-portal'),
                'name|1' => __('Name A–Z', 'wp-job-portal'),
                'name|-1' => __('Name Z–A', 'wp-job-portal'),
                'sent|-1' => __('Last Sent', 'wp-job-portal'),
                'freq|1' => __('Frequency', 'wp-job-portal'),
                'cat|1' => __('Category A–Z', 'wp-job-portal'),
                'stat|1' => __('Status', 'wp-job-portal'),
            ), $wpjobportal_f['sort'], 'created|-1', function ($sort) use ($link) {
                return $link(array('sort' => $sort, 'pagenum' => null));
            });
            $ui::filters_close();

            $ui::bulkform_open(admin_url('admin.php?page=wpjobportal_jobalert'), 'bulkjobalerts', $wpjobportal_nonce, $wpjobportal_here);
            if (!empty($wpjobportal_list['rows'])) :
                $ui::table_open(array(
                    array('wjjl-c-job', __('Alert', 'wp-job-portal')),
                    array('wjjl-c-owner', __('Category', 'wp-job-portal')),
                    array('wjjl-c-jobs', __('Frequency', 'wp-job-portal')),
                    array('wjjl-c-status', __('Status', 'wp-job-portal')),
                    array('wjjl-c-exp', __('Created', 'wp-job-portal')),
                    array('wjjl-c-acts', __('Actions', 'wp-job-portal')),
                ), __('Select all job alerts', 'wp-job-portal'));
                foreach ($wpjobportal_list['rows'] as $wpjobportal_a) :
                    $id = (int) $wpjobportal_a->id;
                    $wpjobportal_edit = admin_url('admin.php?page=wpjobportal_jobalert&wpjobportallt=formjobalert&wpjobportalid=' . $id);
                    $status = isset($wpjobportal_statuses[(int) $wpjobportal_a->status]) ? $wpjobportal_statuses[(int) $wpjobportal_a->status] : array('hold', (string) $wpjobportal_a->status);
                    /* translators: %d: job alert id */
                    $wpjobportal_name = trim((string) $wpjobportal_a->name) !== '' ? (string) $wpjobportal_a->name : sprintf(__('Job alert #%d', 'wp-job-portal'), $id);
                    $wpjobportal_sent = (string) $wpjobportal_a->lastmailsend !== '' && strpos((string) $wpjobportal_a->lastmailsend, '0000') !== 0 ? $wpjobportal_a->lastmailsend : '';
                    $wpjobportal_meta = array();
                    $wpjobportal_meta[] = trim((string) $wpjobportal_a->contactemail) !== '' ? array('', (string) $wpjobportal_a->contactemail) : array('warn', __('No email', 'wp-job-portal'));
                    if (trim((string) $wpjobportal_a->keywords) !== '') {
                        /* translators: %s: alert keywords */
                        $wpjobportal_meta[] = array('', sprintf(__('Keywords: %s', 'wp-job-portal'), $wpjobportal_a->keywords));
                    }
                    if ((int) $wpjobportal_a->totalcities) {
                        /* translators: %s: number of cities */
                        $wpjobportal_meta[] = array('', sprintf(_n('%s city', '%s cities', (int) $wpjobportal_a->totalcities, 'wp-job-portal'), number_format_i18n($wpjobportal_a->totalcities)));
                    }
                    $ui::row_open('jobalert_' . $id, $id, sprintf(/* translators: %s: job alert name */ __('Select %s', 'wp-job-portal'), $wpjobportal_name));
                    $ui::main_cell(array('title' => $wpjobportal_name, 'url' => $wpjobportal_edit, 'meta' => $wpjobportal_meta, 'initials' => $ui::initials($wpjobportal_name), 'round' => true));
                    $ui::text_cell('wjjl-c-owner', __('Category', 'wp-job-portal'), trim((string) $wpjobportal_a->cat_title) !== '' ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_a->cat_title) : '', '', '', __('Any category', 'wp-job-portal'));
                    $ui::text_cell('wjjl-c-jobs', __('Frequency', 'wp-job-portal'), isset($wpjobportal_frequencies[(int) $wpjobportal_a->alerttype]) ? $wpjobportal_frequencies[(int) $wpjobportal_a->alerttype] : '',
                        /* translators: %s: date */
                        $wpjobportal_sent !== '' ? sprintf(__('Last sent %s', 'wp-job-portal'), $ui::date($wpjobportal_sent)) : __('Not sent yet', 'wp-job-portal'));
                    $ui::status_cell($status[0], $status[1], (int) $wpjobportal_a->status === 1 ? __('Sending emails', 'wp-job-portal') : __('Not sending emails', 'wp-job-portal'));
                    $ui::text_cell('wjjl-c-exp', __('Created', 'wp-job-portal'), $ui::date($wpjobportal_a->created));
                    $ui::actions_cell(
                        array(array('url' => $wpjobportal_edit, 'label' => __('Edit', 'wp-job-portal'), 'icon' => 'edit')),
                        array(array('label' => __('Unsubscribe', 'wp-job-portal'), 'op' => 'delete', 'id' => $id, 'danger' => true)),
                        $wpjobportal_name
                    );
                    $ui::row_close();
                endforeach;
                $ui::table_close();
            else :
                $ui::empty_states((int) $wpjobportal_list['total'], (int) $wpjobportal_counts['all'], $link(array('pagenum' => null)), array(
                    'title' => __('No Job Alerts Yet', 'wp-job-portal'),
                    'text' => __('Visitors and job seekers subscribe to job alerts from the site and get matching jobs by email. You can add one here too.', 'wp-job-portal'),
                    'actions' => array(__('Add New Job Alert', 'wp-job-portal') => $wpjobportal_add_url),
                    'add' => true,
                    'nomatch' => __('No job alerts match these filters', 'wp-job-portal'),
                ), admin_url('admin.php?page=wpjobportal_jobalert'), $wpjobportal_icon_bell, array('labels' => $wpjobportal_tabs, 'counts' => $wpjobportal_counts, 'view' => $wpjobportal_f['view'], 'url' => $link(array('view' => null, 'pagenum' => null))));
            endif;
            $ui::bulkform_close();
            $ui::footer($wpjobportal_list['total'], __('job alert', 'wp-job-portal'), __('job alerts', 'wp-job-portal'), function ($page) use ($link) {
                return $link(array('pagenum' => $page > 1 ? $page : null));
            });
            $ui::card_close();

            $ui::bulk_bar(array('delete' => __('Unsubscribe', 'wp-job-portal')));
            /* translators: %s: number of selected job alerts (filled in by script) */
            $ui::delete_dialog(__('Unsubscribe Job Alerts?', 'wp-job-portal'), __('Selected: %s. They will be removed and stop sending emails. This cannot be undone.', 'wp-job-portal'), '', __('Unsubscribe', 'wp-job-portal'));
            ?>
        </div>
    </div>
</div>
