<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * Settings › Activity log (2026-11 redesign, same design as the Jobs list; parts:
 * WPJOBPORTAL_Admin_Jobs_List_UI): what admins,
 * employers and job seekers added, changed or deleted, newest first.
 */
WPJOBPORTAL_Admin_Jobs_List_UI::enqueue();
if (!WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => 'activitylog'))) {
    return;
}

$wpjobportal_list = wpjobportal::$_data['activitylist'];
$wpjobportal_f = $wpjobportal_list['filter'];
$wpjobportal_counts = $wpjobportal_list['counts'];
$wpjobportal_types = $wpjobportal_list['types'];
$link = function ($args = array()) use ($wpjobportal_f) {
    $current = $wpjobportal_f;
    if ($current['view'] === 'all') {
        $current['view'] = '';
    }
    if ($current['sort'] === 'created|-1') {
        $current['sort'] = '';
    }
    return WPJOBPORTAL_Admin_List_UI::url('wpjobportal_activitylog', $current, $args);
};
$wpjobportal_type_label = function ($wpjobportal_key) use ($wpjobportal_types) {
    return isset($wpjobportal_types[$wpjobportal_key]) ? $wpjobportal_types[$wpjobportal_key] : wpjobportalphplib::wpJP_ucwords((string) $wpjobportal_key);
};
$wpjobportal_views = array('all' => array(__('All', 'wp-job-portal'), ''));
foreach ($wpjobportal_counts as $wpjobportal_key => $wpjobportal_n) {
    if ($wpjobportal_key !== 'all') {
        $wpjobportal_views[$wpjobportal_key] = array($wpjobportal_type_label($wpjobportal_key), '');
    }
}
$wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
?>
<?php
$ui = 'WPJOBPORTAL_Admin_Jobs_List_UI';
$wpjobportal_tabs = array();
foreach ($wpjobportal_views as $wpjobportal_key => $wpjobportal_v) {
    $wpjobportal_tabs[$wpjobportal_key] = $wpjobportal_v[0];
}
$wpjobportal_any_filter = ($wpjobportal_f['q'] !== '' || $wpjobportal_f['view'] !== 'all');
$wpjobportal_icon = 'M12 8v4l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z';
?>
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <div id="wpjobportaladmin-leftmenu">
        <?php WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <div class="wjpl wjjl">
            <?php
            WPJOBPORTAL_Admin_List_UI::top_bar(WPJOBPORTAL_Admin_List_UI::menu_crumbs());
            /* translators: %s: number of log entries */
            $ui::head(__('Activity Log', 'wp-job-portal'), sprintf(_n('%s entry', '%s entries', $wpjobportal_counts['all'], 'wp-job-portal'), number_format_i18n($wpjobportal_counts['all'])) . '  ·  ' . __('What was added, changed or deleted, and by whom.', 'wp-job-portal'));
            WPJOBPORTAL_Admin_List_UI::section_tabs();

            $ui::card_open(__('Activity Log', 'wp-job-portal'));
            // Few types: tabs, as on every list. Many types would wrap the tab row, so they become a Type filter.
            $wpjobportal_type_tabs = count($wpjobportal_tabs) <= 6;
            if ($wpjobportal_type_tabs) {
                $ui::tabs($wpjobportal_tabs, $wpjobportal_counts, $wpjobportal_f['view'], function ($wpjobportal_key) use ($link) {
                    return $link(array('view' => $wpjobportal_key === 'all' ? null : $wpjobportal_key, 'pagenum' => null));
                }, __('Activity type', 'wp-job-portal'));
            }
            $ui::filters_open(array('page' => 'wpjobportal_activitylog', 'view' => ($wpjobportal_type_tabs && $wpjobportal_f['view'] !== 'all') ? $wpjobportal_f['view'] : '', 'sort' => $wpjobportal_f['sort'] !== 'created|-1' ? $wpjobportal_f['sort'] : ''));
            $ui::search('q', $wpjobportal_f['q'], __('Search what happened or who did it', 'wp-job-portal'), __('Search the activity log', 'wp-job-portal'));
            if (!$wpjobportal_type_tabs) {
                $wpjobportal_type_options = array();
                foreach ($wpjobportal_tabs as $wpjobportal_key => $wpjobportal_label) {
                    if ($wpjobportal_key !== 'all') {
                        $wpjobportal_type_options[$wpjobportal_key] = $wpjobportal_label . ' (' . number_format_i18n((int) $wpjobportal_counts[$wpjobportal_key]) . ')';
                    }
                }
                $ui::select('view', __('Type', 'wp-job-portal'), $wpjobportal_type_options, $wpjobportal_f['view'] !== 'all' ? $wpjobportal_f['view'] : '');
            }
            $ui::reset_link($wpjobportal_any_filter, admin_url('admin.php?page=wpjobportal_activitylog'));
            $ui::sort_menu(array(
                'created|-1' => __('Newest First', 'wp-job-portal'),
                'created|1' => __('Oldest First', 'wp-job-portal'),
                'user|1' => __('User A–Z', 'wp-job-portal'),
                'user|-1' => __('User Z–A', 'wp-job-portal'),
                'type|1' => __('Type A–Z', 'wp-job-portal'),
                'type|-1' => __('Type Z–A', 'wp-job-portal'),
                'id|-1' => __('ID, Highest First', 'wp-job-portal'),
                'id|1' => __('ID, Lowest First', 'wp-job-portal'),
            ), $wpjobportal_f['sort'], 'created|-1', function ($sort) use ($link) {
                return $link(array('sort' => $sort, 'pagenum' => null));
            });
            $ui::filters_close();

            if (!empty($wpjobportal_list['rows'])) :
                $ui::table_open(array(
                    array('wjjl-c-job', __('What Happened', 'wp-job-portal')),
                    array('wjjl-c-role', __('Type', 'wp-job-portal')),
                    array('wjjl-c-owner', __('By', 'wp-job-portal')),
                    array('wjjl-c-exp', __('When', 'wp-job-portal')),
                    array('wjjl-c-num', __('ID', 'wp-job-portal')),
                ), '');
                foreach ($wpjobportal_list['rows'] as $wpjobportal_row) :
                    $wpjobportal_name = trim((string) $wpjobportal_row->first_name . ' ' . (string) $wpjobportal_row->last_name);
                    $wpjobportal_time = strtotime((string) $wpjobportal_row->created);
                    $ui::row_open('activity_' . (int) $wpjobportal_row->id, (int) $wpjobportal_row->id, '');
                    ?>
                    <td class="wjjl-c-job wjjl-log-desc"><?php /* Security (2.9.3): rows store HTML built earlier; control characters out before kses. */ echo wp_kses(wpjobportal::wpjobportal_no_controls((string) $wpjobportal_row->description), WPJOBPORTAL_ALLOWED_TAGS); ?></td>
                    <td class="wjjl-c-role" data-label="<?php echo esc_attr__('Type', 'wp-job-portal'); ?>"><span class="wjjl-pill wjjl-p-muted"><?php echo esc_html($wpjobportal_type_label($wpjobportal_row->referencefor)); ?></span></td>
                    <?php
                    if ($wpjobportal_name !== '' && (int) $wpjobportal_row->uid) {
                        $ui::text_cell('wjjl-c-owner', __('By', 'wp-job-portal'), $wpjobportal_name, '', admin_url('admin.php?page=wpjobportal_user&wpjobportallt=userdetail&id=' . (int) $wpjobportal_row->uid));
                    } else {
                        $ui::text_cell('wjjl-c-owner', __('By', 'wp-job-portal'), '', '', '', $wpjobportal_name !== '' ? $wpjobportal_name : __('Unknown user', 'wp-job-portal'));
                    }
                    $ui::text_cell('wjjl-c-exp', __('When', 'wp-job-portal'), $wpjobportal_time ? $ui::date($wpjobportal_row->created) : '', $wpjobportal_time ? date_i18n(get_option('time_format'), $wpjobportal_time) : '', '', '—');
                    $ui::text_cell('wjjl-c-num', __('ID', 'wp-job-portal'), (string) $wpjobportal_row->id);
                    $ui::row_close();
                endforeach;
                $ui::table_close();
            else :
                $ui::empty_states((int) $wpjobportal_list['total'], (int) $wpjobportal_counts['all'], $link(array('pagenum' => null)), array(
                    'title' => __('No Activity Yet', 'wp-job-portal'),
                    'text' => __('Each time a job, company, resume or setting is added, changed or deleted, it is noted here.', 'wp-job-portal'),
                    'nomatch' => __('Nothing matches these filters', 'wp-job-portal'),
                ), admin_url('admin.php?page=wpjobportal_activitylog'), $wpjobportal_icon, array('labels' => $wpjobportal_tabs, 'counts' => $wpjobportal_counts, 'view' => $wpjobportal_f['view'], 'url' => $link(array('view' => null, 'pagenum' => null))));
            endif;
            $ui::footer($wpjobportal_list['total'], __('entry', 'wp-job-portal'), __('entries', 'wp-job-portal'), function ($page) use ($link) {
                return $link(array('pagenum' => $page > 1 ? $page : null));
            });
            $ui::card_close();
            ?>
        </div>
    </div>
</div>
