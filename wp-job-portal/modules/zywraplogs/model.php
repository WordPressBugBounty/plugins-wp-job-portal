<?php
if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALzywraplogsModel {

    function getMessagekey(){
        $key = 'zywraplogs';
        if(is_admin()){
            $key = 'admin_'.$key;
        }
        return $key;
    }
    /**
     * Labels for what a log row was: the AI tasks, the Playground, connection
     * tests, and the Zywrap account events (key check, catalogue download).
     *
     * @return array key => label
     */
    function getLogLabels() {
        $labels = array();
        if (class_exists('WPJOBPORTAL_AI_Tasks')) {
            foreach ((array) WPJOBPORTAL_AI_Tasks::catalogue() as $key => $task) {
                $labels[$key] = isset($task['label']) ? $task['label'] : $key;
            }
        }
        $labels['playground'] = __('Playground and editor', 'wp-job-portal');
        $labels['test'] = __('Connection test', 'wp-job-portal');
        $labels['key_check'] = __('Zywrap key check', 'wp-job-portal');
        $labels['sync_full'] = __('Catalogue download', 'wp-job-portal');
        return $labels;
    }

    /**
     * Admin › AI › Logs (2026-11-20, the Jobs list's parts): every AI request
     * (wj_portal_ai_usage: forms, Playground, editor, connection tests) and every
     * Zywrap account event (wj_portal_zywrap_logs: key checks, catalogue
     * downloads) in one list, newest first. Before, the page read only the second
     * table, so it said "Every AI request" and showed none of them.
     *
     * Leaves its result in wpjobportal::$_data['ailoglist'].
     */
    function getAdminLogList() {
        // Security (2.9.2, Patchstack 40801): admin data, only for a user allowed to open the WP Job Portal admin.
        if (!WPJOBPORTALincluder::current_user_can_see_admin()) {
            return;
        }
        $db = wpjobportal::$_db;
        $usage = $db->prefix . 'wj_portal_ai_usage';
        $zlogs = $db->prefix . 'wj_portal_zywrap_logs';
        $has = function ($table) use ($db) {
            return (string) $db->get_var($db->prepare('SHOW TABLES LIKE %s', $db->esc_like($table))) === $table;
        };
        $parts = array();
        if ($has($usage)) {
            $parts[] = "SELECT 'ai' AS src, id, created AS at, CONVERT(feature USING utf8mb4) COLLATE utf8mb4_unicode_ci AS what, userid AS wpuid, CONVERT(engine USING utf8mb4) COLLATE utf8mb4_unicode_ci AS engine, CONVERT(model USING utf8mb4) COLLATE utf8mb4_unicode_ci AS model, CONVERT(funded USING utf8mb4) COLLATE utf8mb4_unicode_ci AS funded,
                        intokens AS tin, outtokens AS tout, tokensknown AS tknown, cost, priced, ms, ok, CONVERT(error USING utf8mb4) COLLATE utf8mb4_unicode_ci AS detail
                        FROM `" . $usage . "`";
        }
        if ($has($zlogs)) {
            $parts[] = "SELECT 'zy' AS src, id, `timestamp` AS at, CONVERT(action USING utf8mb4) COLLATE utf8mb4_unicode_ci AS what, user_id AS wpuid, CONVERT('zywrap' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS engine, CONVERT(model_code USING utf8mb4) COLLATE utf8mb4_unicode_ci AS model, CONVERT('' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS funded,
                        prompt_tokens AS tin, completion_tokens AS tout, (total_tokens IS NOT NULL) AS tknown, 0 AS cost, 0 AS priced, NULL AS ms,
                        (status <> 'error' AND (http_code IS NULL OR http_code < 400)) AS ok, CONVERT(error_message USING utf8mb4) COLLATE utf8mb4_unicode_ci AS detail
                        FROM `" . $zlogs . "`";
        }
        $labels = $this->getLogLabels();
        $get = function ($key) {
            return trim((string) WPJOBPORTALrequest::getVar($key, 'get', ''));
        };
        $filter = array(
            'view' => in_array($get('view'), array('ai', 'zy'), true) ? $get('view') : 'all',
            'result' => in_array($get('result'), array('ok', 'failed'), true) ? $get('result') : '',
            'q' => $get('q'),
            'sort' => $get('sort') === 'at|1' ? 'at|1' : 'at|-1',
        );
        $out = array('rows' => array(), 'total' => 0, 'counts' => array('all' => 0, 'ai' => 0, 'zy' => 0), 'filter' => $filter, 'labels' => $labels, 'day' => array('runs' => 0, 'failed' => 0, 'model' => ''));
        if (empty($parts)) {
            WPJOBPORTALpagination::getPagination(0);
            wpjobportal::$_data['ailoglist'] = $out;
            return;
        }
        // Text columns in one character set and collation: the two tables can differ per site, and UNION refuses a mix.
        $from = ' FROM (' . implode(' UNION ALL ', $parts) . ') AS l LEFT JOIN `' . $db->users . '` AS wu ON wu.ID = l.wpuid';

        foreach ((array) $db->get_results('SELECT l.src, COUNT(*) AS n' . $from . ' GROUP BY l.src') as $row) {
            $out['counts'][(string) $row->src] = absint($row->n);
        }
        $out['counts']['all'] = $out['counts']['ai'] + $out['counts']['zy'];

        // Rows are written in the site's own time (current_time('mysql')), so the 24-hour cut-off is too.
        $since = gmdate('Y-m-d H:i:s', current_time('timestamp') - DAY_IN_SECONDS);
        $day = $db->get_row($db->prepare('SELECT COUNT(*) AS runs, SUM(l.ok = 0) AS failed' . $from . " WHERE l.src = 'ai' AND l.at >= %s", $since));
        $out['day']['runs'] = $day ? absint($day->runs) : 0;
        $out['day']['failed'] = $day ? absint($day->failed) : 0;
        $out['day']['model'] = (string) $db->get_var($db->prepare('SELECT l.model' . $from . " WHERE l.src = 'ai' AND l.at >= %s AND l.model <> '' GROUP BY l.model ORDER BY COUNT(*) DESC LIMIT 1", $since));

        $where = array('1=1');
        if ($filter['view'] !== 'all') {
            $where[] = $db->prepare('l.src = %s', $filter['view']);
        }
        if ($filter['result'] === 'ok') {
            $where[] = 'l.ok = 1';
        } elseif ($filter['result'] === 'failed') {
            $where[] = 'l.ok = 0';
        }
        foreach (preg_split('/\s+/', $filter['q'], -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%' . $db->esc_like($word) . '%';
            $or = $db->prepare('l.what LIKE %s OR l.model LIKE %s OR l.engine LIKE %s OR l.detail LIKE %s OR wu.user_login LIKE %s OR wu.display_name LIKE %s', $like, $like, $like, $like, $like, $like);
            // The words people see are the task names, not the stored keys.
            $keys = array();
            foreach ($labels as $key => $label) {
                if (false !== stripos($label, $word)) {
                    $keys[] = $db->prepare('%s', $key);
                }
            }
            if ($keys) {
                $or .= ' OR l.what IN (' . implode(',', $keys) . ')';
            }
            $where[] = '(' . $or . ')';
        }
        $where_sql = ' WHERE ' . implode(' AND ', $where);
        $out['total'] = absint($db->get_var('SELECT COUNT(*)' . $from . $where_sql));
        WPJOBPORTALpagination::getPagination($out['total']);
        $dir = $filter['sort'] === 'at|1' ? 'ASC' : 'DESC';
        $out['rows'] = (array) $db->get_results(
            'SELECT l.*, wu.user_login, wu.display_name' . $from . $where_sql
            . ' ORDER BY l.at ' . $dir . ', l.id ' . $dir
            . $db->prepare(' LIMIT %d, %d', WPJOBPORTALpagination::$_offset, WPJOBPORTALpagination::$_limit)
        );
        wpjobportal::$_data['ailoglist'] = $out;
    }

    /**
     * Fetches log data from the database and calculates summary statistics for the dashboard.
     *
     * It uses the 'model_code' column for model data and completely excludes 'cost' data.
     *
     * @return array An array containing 'logs' (the main table data) and 'summary' (dashboard cards data).
     */
    function wpjobportalGetLogsData() {
        // Security (2.9.2, Patchstack 40801): admin data, only for a user allowed to open the WP Job Portal admin.
        if (!WPJOBPORTALincluder::current_user_can_see_admin()) {
            return;
        }
        global $wpdb;
        $table_name = $wpdb->prefix . 'wj_portal_zywrap_logs';
        $text_domain = 'wp-job-portal';
        $results = array(
            'logs'    => array(),
            'summary' => array(),
        );
        
        // --- 1. Security and Pagination Setup ---
        
        // Sanitize the page number input
        $pagenum = WPJOBPORTALrequest::has('pagenum', 'get') ? absint(WPJOBPORTALrequest::getVar('pagenum', 'get', 0)) : 1;
        if ( $pagenum < 1 ) {
            $pagenum = 1;
        }

        // You must load configuration dynamically for production, using a fallback here.
        // Assuming your custom methods return the correct values:
        $limit = 20; // Fallback page size, replace with your config model call if necessary.
        // $limit = WPJOBPORTALincluder::WPJOBPORTAL_getModel('configuration')->getConfigValue('pagination_default_page_size');
        
        $offset = ( $pagenum - 1 ) * $limit;

        // --- 2. Calculate Summary Data (Last 24 Hours) ---
        
        // Rows are written in the site's own time (current_time('mysql')), so the cutoff is too (2.9.0).
        $cutoff_time = gmdate('Y-m-d H:i:s', current_time('timestamp') - DAY_IN_SECONDS);
        
        // Count total runs in the last 24 hours
        $total_runs_24h = wpjobportaldb_direct::get_var( $wpdb->prepare( 
            "SELECT COUNT(id) FROM %i WHERE timestamp >= %s", 
            $table_name, 
            $cutoff_time 
        ) );
        
        // Count errors in the last 24 hours. status holds 'error' or 'success' (2.8.0 compared it with 400, so it was always 0).
        $api_errors_24h = wpjobportaldb_direct::get_var( $wpdb->prepare( 
            "SELECT COUNT(id) FROM %i WHERE timestamp >= %s AND (status = 'error' OR http_code >= 400)", 
            $table_name, 
            $cutoff_time 
        ) );

        // Find the most frequent model used, using the existing 'model_code' column
        $top_model_used = wpjobportaldb_direct::get_var( $wpdb->prepare(
            "SELECT model_code FROM %i WHERE timestamp >= %s GROUP BY model_code ORDER BY COUNT(model_code) DESC LIMIT 1",
            $table_name,
            $cutoff_time
        ) );
        
        $results['summary'] = array(
            'runs'    => number_format_i18n( absint($total_runs_24h) ),
            'errors'  => number_format_i18n( absint($api_errors_24h) ),
            'model'   => empty( $top_model_used ) ? __('N/A', 'wp-job-portal') : esc_html( $top_model_used ),
        );

        // --- 3. Fetch Main Log Data (with Pagination) ---
        
        $total_logs = wpjobportaldb_direct::get_var( $wpdb->prepare("SELECT COUNT(id) FROM %i", $table_name) );
        wpjobportal::$_data['total'] = $total_logs;
        wpjobportal::$_data[1] = WPJOBPORTALpagination::getPagination($total_logs);
        
        // Query to get the logs: We still use SELECT * to avoid hardcoding every column name, 
        // but the presentation layer must only use columns we know exist (like model_code).
        $query = $wpdb->prepare( 
            "SELECT * FROM %i ORDER BY timestamp DESC LIMIT %d OFFSET %d", 
            $table_name, 
            WPJOBPORTALpagination::$_limit,
            WPJOBPORTALpagination::$_offset
        );
        
        $results['logs'] = wpjobportaldb_direct::get_results( $query, ARRAY_A );
        wpjobportal::$_data[0] = $results;
        return ;
    }
}
?>