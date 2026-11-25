<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * AI › Logs (2026-11-20 rebuild, the Jobs list's parts: WPJOBPORTAL_Admin_Jobs_List_UI).
 * Every AI request (forms, Playground, editor, connection tests) and every Zywrap
 * account event (key checks, catalogue downloads), newest first, with a real search,
 * result filter, sort and pages. The old page read only the Zywrap events, and its
 * Filter and Details buttons showed sample data in a browser alert.
 * Old version: backups/page-review-2026-11-20/ai/admin_logs.php.
 */
WPJOBPORTAL_Admin_Jobs_List_UI::enqueue();
if (!WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => 'zywraplogs'))) {
    return;
}

$wpjobportal_list = wpjobportal::$_data['ailoglist'];
$wpjobportal_f = $wpjobportal_list['filter'];
$wpjobportal_counts = $wpjobportal_list['counts'];
$wpjobportal_labels = $wpjobportal_list['labels'];
$wpjobportal_day = $wpjobportal_list['day'];
$link = function ($args = array()) use ($wpjobportal_f) {
    $current = $wpjobportal_f;
    if ($current['view'] === 'all') {
        $current['view'] = '';
    }
    if ($current['sort'] === 'at|-1') {
        $current['sort'] = '';
    }
    return WPJOBPORTAL_Admin_List_UI::url('wpjobportal_zywraplogs', $current, $args);
};
$ui = 'WPJOBPORTAL_Admin_Jobs_List_UI';
$wpjobportal_tabs = array(
    'all' => __('All', 'wp-job-portal'),
    'ai' => __('AI Requests', 'wp-job-portal'),
    'zy' => __('Zywrap Key and Catalogue', 'wp-job-portal'),
);
$wpjobportal_any_filter = ($wpjobportal_f['q'] !== '' || $wpjobportal_f['view'] !== 'all' || $wpjobportal_f['result'] !== '');
$wpjobportal_icon = 'M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9zM19 15l.9 2.1 2.1.9-2.1.9-.9 2.1-.9-2.1-2.1-.9 2.1-.9z';

/* translators: %s: number of log entries */
$wpjobportal_summary = sprintf(_n('%s entry', '%s entries', $wpjobportal_counts['all'], 'wp-job-portal'), number_format_i18n($wpjobportal_counts['all']));
/* translators: 1: AI requests in the last 24 hours, 2: how many of them failed */
$wpjobportal_summary .= '  ·  ' . sprintf(_n('Last 24 hours: %1$s AI request, %2$s failed', 'Last 24 hours: %1$s AI requests, %2$s failed', $wpjobportal_day['runs'], 'wp-job-portal'), number_format_i18n($wpjobportal_day['runs']), number_format_i18n($wpjobportal_day['failed']));
if ($wpjobportal_day['model'] !== '') {
    /* translators: %s: AI model name */
    $wpjobportal_summary .= '  ·  ' . sprintf(__('most used model: %s', 'wp-job-portal'), $wpjobportal_day['model']);
}
?>
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <div id="wpjobportaladmin-leftmenu">
        <?php WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <div class="wjpl wjjl">
            <?php
            WPJOBPORTAL_Admin_List_UI::top_bar(WPJOBPORTAL_Admin_List_UI::menu_crumbs());
            $ui::head(__('AI Logs', 'wp-job-portal'), $wpjobportal_summary);
            WPJOBPORTAL_Admin_List_UI::section_tabs();

            $ui::card_open(__('AI Logs', 'wp-job-portal'));
            $ui::tabs($wpjobportal_tabs, $wpjobportal_counts, $wpjobportal_f['view'], function ($wpjobportal_key) use ($link) {
                return $link(array('view' => $wpjobportal_key === 'all' ? null : $wpjobportal_key, 'pagenum' => null));
            }, __('Log type', 'wp-job-portal'));
            $ui::filters_open(array('page' => 'wpjobportal_zywraplogs', 'view' => $wpjobportal_f['view'] !== 'all' ? $wpjobportal_f['view'] : '', 'sort' => $wpjobportal_f['sort'] !== 'at|-1' ? $wpjobportal_f['sort'] : ''));
            $ui::search('q', $wpjobportal_f['q'], __('Search task, user, model or error', 'wp-job-portal'), __('Search the AI logs', 'wp-job-portal'));
            $ui::select('result', __('Any Result', 'wp-job-portal'), array('ok' => __('Succeeded', 'wp-job-portal'), 'failed' => __('Failed', 'wp-job-portal')), $wpjobportal_f['result']);
            $ui::reset_link($wpjobportal_any_filter, admin_url('admin.php?page=wpjobportal_zywraplogs'));
            $ui::sort_menu(array(
                'at|-1' => __('Newest First', 'wp-job-portal'),
                'at|1' => __('Oldest First', 'wp-job-portal'),
            ), $wpjobportal_f['sort'], 'at|-1', function ($sort) use ($link) {
                return $link(array('sort' => $sort, 'pagenum' => null));
            });
            $ui::filters_close();

            if (!empty($wpjobportal_list['rows'])) :
                $ui::table_open(array(
                    array('wjjl-c-job', __('Request', 'wp-job-portal')),
                    array('wjjl-c-status', __('Result', 'wp-job-portal')),
                    array('wjjl-c-owner', __('User', 'wp-job-portal')),
                    array('wjjl-c-num', __('Tokens', 'wp-job-portal')),
                    array('wjjl-c-num', __('Time and Cost', 'wp-job-portal')),
                    array('wjjl-c-exp', __('When', 'wp-job-portal')),
                ), '');
                foreach ($wpjobportal_list['rows'] as $wpjobportal_r) :
                    $wpjobportal_is_ai = $wpjobportal_r->src === 'ai';
                    $wpjobportal_what = (string) $wpjobportal_r->what;
                    $wpjobportal_label = isset($wpjobportal_labels[$wpjobportal_what]) ? $wpjobportal_labels[$wpjobportal_what] : ucfirst(str_replace('_', ' ', $wpjobportal_what));
                    $wpjobportal_ok = (int) $wpjobportal_r->ok === 1;
                    $wpjobportal_detail = trim((string) $wpjobportal_r->detail);

                    $wpjobportal_meta = array();
                    $wpjobportal_engine = trim((string) $wpjobportal_r->engine . ((string) $wpjobportal_r->model !== '' && (string) $wpjobportal_r->model !== (string) $wpjobportal_r->engine ? ' · ' . $wpjobportal_r->model : ''));
                    if ($wpjobportal_engine !== '') {
                        $wpjobportal_meta[] = array('', $wpjobportal_engine);
                    }
                    if (!$wpjobportal_is_ai && $wpjobportal_ok && $wpjobportal_detail !== '') {
                        // A successful Zywrap event keeps a note here ("Imported version: …").
                        $wpjobportal_meta[] = array('muted', $wpjobportal_detail);
                    }
                    $ui::row_open('ailog_' . $wpjobportal_r->src . '_' . (int) $wpjobportal_r->id, (int) $wpjobportal_r->id, '');
                    $ui::main_cell(array('title' => $wpjobportal_label, 'meta' => $wpjobportal_meta));

                    $wpjobportal_why = '';
                    if (!$wpjobportal_ok) {
                        $wpjobportal_why = $wpjobportal_detail !== '' ? $wpjobportal_detail : __('No reason was recorded.', 'wp-job-portal');
                        if (function_exists('mb_strimwidth')) {
                            $wpjobportal_why = mb_strimwidth($wpjobportal_why, 0, 140, '…');
                        }
                    }
                    $ui::status_cell($wpjobportal_ok ? 'ok' : 'bad', $wpjobportal_ok ? __('Succeeded', 'wp-job-portal') : __('Failed', 'wp-job-portal'), $wpjobportal_why);

                    $wpjobportal_who = (string) $wpjobportal_r->display_name !== '' ? (string) $wpjobportal_r->display_name : (string) $wpjobportal_r->user_login;
                    if ($wpjobportal_who !== '') {
                        $ui::text_cell('wjjl-c-owner', __('User', 'wp-job-portal'), $wpjobportal_who, (string) $wpjobportal_r->user_login !== $wpjobportal_who ? (string) $wpjobportal_r->user_login : '', admin_url('user-edit.php?user_id=' . (int) $wpjobportal_r->wpuid));
                    } else {
                        $ui::text_cell('wjjl-c-owner', __('User', 'wp-job-portal'), '', '', '', (int) $wpjobportal_r->wpuid ? __('Deleted user', 'wp-job-portal') : __('Site (no user)', 'wp-job-portal'));
                    }

                    $wpjobportal_in = (int) $wpjobportal_r->tin;
                    $wpjobportal_out = (int) $wpjobportal_r->tout;
                    if ((int) $wpjobportal_r->tknown && ($wpjobportal_in + $wpjobportal_out) > 0) {
                        /* translators: 1: tokens sent, 2: tokens received */
                        $ui::text_cell('wjjl-c-num', __('Tokens', 'wp-job-portal'), number_format_i18n($wpjobportal_in + $wpjobportal_out), sprintf(__('%1$s in · %2$s out', 'wp-job-portal'), number_format_i18n($wpjobportal_in), number_format_i18n($wpjobportal_out)));
                    } else {
                        $ui::text_cell('wjjl-c-num', __('Tokens', 'wp-job-portal'), '', '', '', '—');
                    }

                    $wpjobportal_speed = $wpjobportal_r->ms !== null && (int) $wpjobportal_r->ms > 0 ? sprintf(/* translators: %s: seconds */ __('%s s', 'wp-job-portal'), number_format_i18n((int) $wpjobportal_r->ms / 1000, 1)) : '';
                    $wpjobportal_cost = '';
                    if ($wpjobportal_is_ai && class_exists('WPJOBPORTAL_AI_Usage')) {
                        if ((string) $wpjobportal_r->funded === WPJOBPORTAL_AI_Usage::FUNDED_ZYWRAP) {
                            $wpjobportal_cost = WPJOBPORTAL_AI_Usage::fundedLabel($wpjobportal_r->funded);
                        } elseif ((int) $wpjobportal_r->priced) {
                            $wpjobportal_cost = WPJOBPORTAL_AI_Usage::money($wpjobportal_r->cost) . ' · ' . __('own key', 'wp-job-portal');
                        }
                    }
                    $ui::text_cell('wjjl-c-num', __('Time and Cost', 'wp-job-portal'), $wpjobportal_speed, $wpjobportal_cost, '', $wpjobportal_cost !== '' ? $wpjobportal_cost : '—');

                    $wpjobportal_time = strtotime((string) $wpjobportal_r->at);
                    $ui::text_cell('wjjl-c-exp', __('When', 'wp-job-portal'), $wpjobportal_time ? $ui::date($wpjobportal_r->at) : '', $wpjobportal_time ? date_i18n(get_option('time_format'), $wpjobportal_time) : '', '', '—');
                    $ui::row_close();
                endforeach;
                $ui::table_close();
            else :
                $ui::empty_states((int) $wpjobportal_list['total'], (int) $wpjobportal_counts['all'], $link(array('pagenum' => null)), array(
                    'title' => __('No AI Activity Yet', 'wp-job-portal'),
                    'text' => __('Each time someone uses an AI button, the Playground or a connection test, it is listed here, with Zywrap key checks and catalogue downloads. Only counts are kept, never the text.', 'wp-job-portal'),
                    'nomatch' => __('Nothing matches these filters', 'wp-job-portal'),
                ), admin_url('admin.php?page=wpjobportal_zywraplogs'), $wpjobportal_icon, array('labels' => $wpjobportal_tabs, 'counts' => $wpjobportal_counts, 'view' => $wpjobportal_f['view'], 'url' => $link(array('view' => null, 'pagenum' => null))));
            endif;
            $ui::footer($wpjobportal_list['total'], __('entry', 'wp-job-portal'), __('entries', 'wp-job-portal'), function ($page) use ($link) {
                return $link(array('pagenum' => $page > 1 ? $page : null));
            });
            $ui::card_close();
            ?>
        </div>
    </div>
</div>
