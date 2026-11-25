<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * Approvals (2026-11 redesign, same design as the Jobs list; parts:
 * WPJOBPORTAL_Admin_Jobs_List_UI). Everything waiting lists what waits across all queues;
 * each queue's tab is the same page for one queue (?type=jobs, and the 2.7
 * queue URLs such as wpjobportallt=jobqueue), with all of its items, search and
 * delete. Approve / Reject / Delete run the queue's own tasks and come back.
 */
WPJOBPORTAL_Admin_Jobs_List_UI::enqueue();
// The queue tasks leave their messages under their own module.
WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => 'job'));
WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => 'company'));
WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => 'resume'));
foreach (array('departments', 'coverletter', 'folder', 'message') as $wpjobportal_addon) {
    if (in_array($wpjobportal_addon, (array) wpjobportal::$_active_addons, true)) {
        WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => $wpjobportal_addon === 'departments' ? 'departments' : $wpjobportal_addon));
    }
}

$wpjobportal_data = wpjobportal::$_data['approvals'];
$wpjobportal_rows = $wpjobportal_data['rows'];
$wpjobportal_queues = $wpjobportal_data['queues'];
$wpjobportal_view = isset($wpjobportal_data['type']) ? $wpjobportal_data['type'] : '';
$wpjobportal_q = isset($wpjobportal_data['q']) ? $wpjobportal_data['q'] : '';
$wpjobportal_here = add_query_arg(array_map('rawurlencode', array_filter(array('page' => 'wpjobportal_approvals', 'type' => $wpjobportal_view, 'q' => $wpjobportal_q))), admin_url('admin.php'));
$wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
// The task, nonce and edit screen behind each kind of item.
$wpjobportal_actions = array(
    'jobs' => array('page' => 'wpjobportal_job', 'nonce' => 'wpjobportal_job_nonce', 'edit' => 'wpjobportal_job&wpjobportallt=formjob&wpjobportalid=',
        'approval' => array('approveQueueJob', 'rejectQueueJob'), 'feature' => array('approveQueueFeaturedJob', 'rejectQueueFeaturedJob')),
    'companies' => array('page' => 'wpjobportal_company', 'nonce' => 'wpjobportal_company_nonce', 'edit' => 'wpjobportal_company&wpjobportallt=formcompany&wpjobportalid=',
        'approval' => array('approveQueueCompany', 'rejectQueueCompany'), 'feature' => array('approveQueueFeaturedCompany', 'rejectQueueFeatureCompany')),
    'resumes' => array('page' => 'wpjobportal_resume', 'nonce' => 'wpjobportal_resume_nonce', 'edit' => 'wpjobportal_resume&wpjobportallt=formresume&wpjobportalid=',
        'approval' => array('approveQueueResume', 'rejectQueueResume')),
    'departments' => array('page' => 'wpjobportal_departments', 'nonce' => 'wpjobportal_department_nonce', 'edit' => 'wpjobportal_departments&wpjobportallt=formdepartment&wpjobportalid=',
        'approval' => array('approve', 'reject'), 'list_ids' => true),
    'coverletters' => array('page' => 'wpjobportal_coverletter', 'nonce' => 'wpjobportal_coverletter_nonce', 'edit' => 'wpjobportal_coverletter&wpjobportallt=formcoverletter&wpjobportalid=',
        'approval' => array('approve', 'reject'), 'list_ids' => true),
    'folders' => array('page' => 'wpjobportal_folder', 'nonce' => 'wpjobportal_folder_nonce', 'edit' => 'wpjobportal_folder&wpjobportallt=formfolder&wpjobportalid=',
        'approval' => array('approve', 'reject'), 'list_ids' => true),
    'messages' => array('page' => 'wpjobportal_message', 'nonce' => 'wpjobportal_message_nonce', 'edit' => 'wpjobportal_message&wpjobportallt=messagedetail&wpjobportalid=',
        'approval' => array('publishmessages', 'unpublishmessages'), 'id_param' => 'messageid'),
);
// The delete task behind each queue (callfrom 2 sends jobs and companies back to their queue).
$wpjobportal_removes = array('jobs' => 'remove', 'companies' => 'remove', 'resumes' => 'removeresume', 'departments' => 'remove', 'coverletters' => 'remove', 'folders' => 'remove', 'messages' => 'remove');
$wpjobportal_nonces = array();
$wpjobportal_task_url = function ($type, $task, $id) use ($wpjobportal_actions, $wpjobportal_here, &$wpjobportal_nonces) {
    $a = $wpjobportal_actions[$type];
    if (!isset($wpjobportal_nonces[$a['nonce']])) {
        $wpjobportal_nonces[$a['nonce']] = wp_create_nonce($a['nonce']);
    }
    $args = array('page' => $a['page'], 'action' => 'wpjobportaltask', 'task' => $task, '_wpnonce' => $wpjobportal_nonces[$a['nonce']], 'returnto' => $wpjobportal_here);
    $args[!empty($a['id_param']) ? $a['id_param'] : (!empty($a['list_ids']) ? 'wpjobportal-cb[]' : 'id')] = (int) $id;
    return add_query_arg(array_map('rawurlencode', $args), admin_url('admin.php'));
};
$wpjobportal_type_labels = array(
    'jobs' => __('Job', 'wp-job-portal'), 'companies' => __('Company', 'wp-job-portal'), 'resumes' => __('Resume', 'wp-job-portal'),
    'departments' => __('Department', 'wp-job-portal'), 'coverletters' => __('Cover Letter', 'wp-job-portal'), 'folders' => __('Folder', 'wp-job-portal'), 'messages' => __('Message', 'wp-job-portal'),
);
$wpjobportal_counts = WPJOBPORTAL_Admin_Menu_Service::counts();
?>
<?php
$ui = 'WPJOBPORTAL_Admin_Jobs_List_UI';
$wpjobportal_one = $wpjobportal_view !== '' ? $wpjobportal_queues[$wpjobportal_view] : null;
$wpjobportal_act_one = $wpjobportal_one && isset($wpjobportal_actions[$wpjobportal_view]) ? $wpjobportal_actions[$wpjobportal_view] : null;
// Queue tabs: Everything waiting + one per queue, each with its count.
$wpjobportal_tab_labels = array('all' => __('Everything Waiting', 'wp-job-portal'));
$wpjobportal_tab_urls = array('all' => 'wpjobportal_approvals');
$wpjobportal_tab_counts = array('all' => isset($wpjobportal_counts['approvals']) ? (int) $wpjobportal_counts['approvals'] : 0);
foreach (WPJOBPORTAL_Admin_Menu_Service::approval_queues() as $wpjobportal_key => $wpjobportal_queue) {
    $wpjobportal_tab_labels[$wpjobportal_key] = $wpjobportal_queue['label'];
    $wpjobportal_tab_urls[$wpjobportal_key] = $wpjobportal_queue['url'];
    $wpjobportal_tab_counts[$wpjobportal_key] = isset($wpjobportal_counts['approvals_' . $wpjobportal_key]) ? (int) $wpjobportal_counts['approvals_' . $wpjobportal_key] : 0;
}
$wpjobportal_icon = 'M9 12l2 2 4-4M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z';
?>
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <div id="wpjobportaladmin-leftmenu">
        <?php WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <div class="wjpl wjjl">
            <?php
            $wpjobportal_crumbs = array(array('label' => __('Approvals', 'wp-job-portal'), 'url' => $wpjobportal_one ? admin_url('admin.php?page=wpjobportal_approvals') : ''));
            if ($wpjobportal_one) {
                $wpjobportal_crumbs[] = array('label' => $wpjobportal_one['label']);
            }
            WPJOBPORTAL_Admin_List_UI::top_bar($wpjobportal_crumbs);
            $wpjobportal_waiting = $wpjobportal_one ? (int) (isset($wpjobportal_counts['approvals_' . $wpjobportal_view]) ? $wpjobportal_counts['approvals_' . $wpjobportal_view] : count($wpjobportal_rows)) : (int) $wpjobportal_counts['approvals'];
            $ui::head(
                $wpjobportal_one ? WPJOBPORTAL_Admin_List_UI::title_case(sprintf(/* translators: %s: queue name, e.g. Jobs */ __('%s waiting for approval', 'wp-job-portal'), $wpjobportal_one['label'])) : __('Approvals', 'wp-job-portal'),
                /* translators: %s: number of items waiting */
                sprintf(_n('%s item waiting for a decision', '%s items waiting for a decision', $wpjobportal_waiting, 'wp-job-portal'), number_format_i18n($wpjobportal_waiting))
            );

            $ui::card_open($wpjobportal_one ? $wpjobportal_one['label'] : __('Everything Waiting', 'wp-job-portal'));
            $ui::tabs($wpjobportal_tab_labels, $wpjobportal_tab_counts, $wpjobportal_one ? $wpjobportal_view : 'all', function ($wpjobportal_key) use ($wpjobportal_tab_urls) {
                return admin_url('admin.php?page=' . $wpjobportal_tab_urls[$wpjobportal_key]);
            }, __('Approvals', 'wp-job-portal'));
            if ($wpjobportal_one) {
                $ui::filters_open(array('page' => 'wpjobportal_approvals', 'type' => $wpjobportal_view));
                $ui::search('q', $wpjobportal_q, __('Search by name or who sent it', 'wp-job-portal'), __('Search', 'wp-job-portal'));
                $ui::reset_link($wpjobportal_q !== '', add_query_arg(array('page' => 'wpjobportal_approvals', 'type' => $wpjobportal_view), admin_url('admin.php')));
                $ui::filters_close();
            }
            if ($wpjobportal_act_one) {
                $ui::bulkform_open(admin_url('admin.php?page=' . $wpjobportal_act_one['page']), '', wp_create_nonce($wpjobportal_act_one['nonce']), $wpjobportal_here, array('callfrom' => '2'), array('delete' => $wpjobportal_removes[$wpjobportal_view]));
            }
            if (!empty($wpjobportal_rows)) :
                $ui::table_open(array(
                    array('wjjl-c-job', __('Waiting', 'wp-job-portal')),
                    array('wjjl-c-owner', __('From', 'wp-job-portal')),
                    array('wjjl-c-status', __('Needs', 'wp-job-portal')),
                    array('wjjl-c-exp', __('Submitted', 'wp-job-portal')),
                    array('wjjl-c-acts', __('Actions', 'wp-job-portal')),
                ), $wpjobportal_act_one ? __('Select all', 'wp-job-portal') : '');
                foreach ($wpjobportal_rows as $wpjobportal_row) :
                    $wpjobportal_type = $wpjobportal_row->type;
                    $wpjobportal_act = isset($wpjobportal_actions[$wpjobportal_type]) ? $wpjobportal_actions[$wpjobportal_type] : null;
                    $wpjobportal_queue_url = admin_url('admin.php?page=' . $wpjobportal_queues[$wpjobportal_type]['url']);
                    $wpjobportal_open = $wpjobportal_act ? admin_url('admin.php?page=' . $wpjobportal_act['edit'] . (int) $wpjobportal_row->id) : $wpjobportal_queue_url;
                    /* translators: %d: record id */
                    $wpjobportal_title = trim((string) $wpjobportal_row->title) !== '' ? $wpjobportal_row->title : sprintf(__('Untitled (#%d)', 'wp-job-portal'), (int) $wpjobportal_row->id);
                    $wpjobportal_feature = $wpjobportal_row->reason === 'feature';
                    $wpjobportal_tasks = ($wpjobportal_act && isset($wpjobportal_act[$wpjobportal_row->reason])) ? $wpjobportal_act[$wpjobportal_row->reason] : null;
                    $ui::row_open('approval_' . $wpjobportal_type . '_' . $wpjobportal_row->reason . '_' . (int) $wpjobportal_row->id, (int) $wpjobportal_row->id, $wpjobportal_act_one ? sprintf(/* translators: %s: item name */ __('Select %s', 'wp-job-portal'), $wpjobportal_title) : '');
                    $ui::main_cell(array('title' => $wpjobportal_title, 'url' => $wpjobportal_open, 'meta' => $wpjobportal_one ? array() : array(array('', $wpjobportal_type_labels[$wpjobportal_type]))));
                    $ui::text_cell('wjjl-c-owner', __('From', 'wp-job-portal'), trim((string) $wpjobportal_row->context), '', '', '—');
                    $ui::status_cell($wpjobportal_feature ? 'hold' : 'wait', $wpjobportal_feature ? __('Featured Request', 'wp-job-portal') : __('Approval', 'wp-job-portal'), '', ($wpjobportal_tasks && !$wpjobportal_feature) ? $wpjobportal_task_url($wpjobportal_type, $wpjobportal_tasks[0], $wpjobportal_row->id) : '');
                    $ui::text_cell('wjjl-c-exp', __('Submitted', 'wp-job-portal'), $ui::date($wpjobportal_row->created));
                    // Approve is the green button under the pill (as on every list); a featured request is approved from ⋯.
                    $wpjobportal_menu = array();
                    if ($wpjobportal_tasks) {
                        if ($wpjobportal_feature) {
                            $wpjobportal_menu[] = array('label' => __('Approve Feature', 'wp-job-portal'), 'url' => $wpjobportal_task_url($wpjobportal_type, $wpjobportal_tasks[0], $wpjobportal_row->id));
                        }
                        $wpjobportal_menu[] = array('label' => $wpjobportal_feature ? __('Reject Feature', 'wp-job-portal') : __('Reject', 'wp-job-portal'), 'url' => $wpjobportal_task_url($wpjobportal_type, $wpjobportal_tasks[1], $wpjobportal_row->id), 'danger' => true);
                    }
                    if (!$wpjobportal_one) {
                        /* translators: %s: queue name, e.g. Jobs */
                        $wpjobportal_menu[] = array('label' => sprintf(__('Open in %s', 'wp-job-portal'), $wpjobportal_queues[$wpjobportal_type]['label']), 'url' => $wpjobportal_queue_url);
                    }
                    if ($wpjobportal_act_one) {
                        $wpjobportal_menu[] = array('sep' => true);
                        $wpjobportal_menu[] = array('label' => __('Delete', 'wp-job-portal'), 'op' => 'delete', 'id' => (int) $wpjobportal_row->id, 'danger' => true);
                    }
                    $wpjobportal_buttons = $wpjobportal_act ? array(array('url' => $wpjobportal_open, 'label' => __('Edit', 'wp-job-portal'), 'icon' => 'edit')) : array();
                    $ui::actions_cell($wpjobportal_buttons, $wpjobportal_menu, $wpjobportal_title);
                    $ui::row_close();
                endforeach;
                $ui::table_close();
            elseif ($wpjobportal_q !== '') :
                $ui::empty_state($wpjobportal_icon, __('Nothing waiting matches', 'wp-job-portal'), __('Try fewer words, or reset the search.', 'wp-job-portal'), array(__('Reset', 'wp-job-portal') => add_query_arg(array('page' => 'wpjobportal_approvals', 'type' => $wpjobportal_view), admin_url('admin.php'))));
            else :
                $ui::empty_state($wpjobportal_icon, __('Nothing Is Waiting', 'wp-job-portal'), $wpjobportal_one ? __('Items that need your approval appear here.', 'wp-job-portal') : __('New jobs, companies, resumes and other items that need your approval appear here.', 'wp-job-portal'));
            endif;
            if ($wpjobportal_act_one) {
                $ui::bulkform_close();
            }
            $ui::card_close();

            if ($wpjobportal_act_one) {
                $ui::bulk_bar(array('delete' => __('Delete', 'wp-job-portal')));
                /* translators: %s: number selected (filled in by script) */
                $ui::delete_dialog(__('Delete?', 'wp-job-portal'), __('Selected: %s. They will be deleted.', 'wp-job-portal'), '', __('Delete', 'wp-job-portal'));
            }
            ?>
        </div>
    </div>
</div>
