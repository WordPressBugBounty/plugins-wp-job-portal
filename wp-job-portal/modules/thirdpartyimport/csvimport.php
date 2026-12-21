<?php
if (!defined('ABSPATH'))
    die('Restricted Access');

/**
 * 2.9.5: import jobs from a CSV file - a spreadsheet, a hosted job board's export, or any job plugin
 * the plugin importers do not read.
 *
 * The first row names the columns (see columns()). Names are compared without case, spaces, "-" and
 * "_", and a few other common names are understood; columns with other names are left out. Only the
 * title is required. Companies, categories and job types are matched by name and made when missing;
 * cities are found the way the plugin importers find them; "Remote" sets the workplace type.
 *
 * Each job that comes over is remembered by its reference, or by its title, company and location, so
 * importing the same file again skips it. If that job was deleted here, it is brought over again.
 * The file is read where PHP put the upload and is never kept.
 */
class WPJOBPORTALthirdpartyimportCsv {

    const MAX_BYTES = 5242880; // 5 MB
    const MAX_ROWS = 5000;
    const MAX_NOTES = 50;
    const DONE_OPTION = 'wpjobportal_csv_imported';   // row key => WP Job Portal job id
    const NOTES_OPTION = 'wpjobportal_import_notes';  // what the result screen lists under the counts

    private $model;
    private $counts = array();
    private $notes = array();
    private $more_notes = 0;
    private $done = array();
    private $uid = 0;
    private $days = 30;
    private $tags_on = false;
    private $category_ids = array();
    private $jobtype_ids = array();
    private $company_ids = array();
    private $tags_seen = array();

    /** Field => the column names it is read from (compared lower case, without spaces, "-" and "_"). */
    public static function columns() {
        return array(
            'title' => array('title', 'jobtitle', 'position', 'positiontitle'),
            'description' => array('description', 'jobdescription', 'details'),
            'company' => array('company', 'companyname', 'employer', 'organization', 'organisation', 'hiringorganization'),
            'company_website' => array('companywebsite', 'companyurl', 'website'),
            'category' => array('category', 'jobcategory', 'categories'),
            'job_type' => array('jobtype', 'type', 'employmenttype'),
            'location' => array('location', 'locations', 'city', 'joblocation'),
            'workplace' => array('workplace', 'workplacetype', 'remote'),
            'salary_min' => array('salarymin', 'minsalary', 'salaryfrom', 'salary'),
            'salary_max' => array('salarymax', 'maxsalary', 'salaryto'),
            'salary_currency' => array('salarycurrency', 'currency'),
            'salary_period' => array('salaryperiod', 'period', 'salaryunit'),
            'positions' => array('positions', 'openings', 'vacancies', 'numberofpositions'),
            'status' => array('status'),
            'start_date' => array('startdate', 'dateposted', 'posted', 'publishdate'),
            'end_date' => array('enddate', 'expirydate', 'expires', 'closingdate', 'validthrough', 'deadline'),
            'apply_url' => array('applyurl', 'applylink', 'applicationurl'),
            'reference' => array('reference', 'ref', 'jobid', 'externalid'),
            'tags' => array('tags'),
        );
    }

    function __construct($wpjobportal_model) {
        $this->model = $wpjobportal_model;
        foreach (array('company', 'job', 'category', 'jobtype') as $wpjobportal_key) {
            $this->counts[$wpjobportal_key] = array('imported' => 0, 'skipped' => 0, 'failed' => 0);
        }
    }

    /**
     * Reads the file and brings every row over.
     *
     * @param string $wpjobportal_path The uploaded file.
     * @return array|WP_Error The counts, or why nothing could be read.
     */
    public function import($wpjobportal_path) {
        $wpjobportal_rows = $this->read($wpjobportal_path);
        if (is_wp_error($wpjobportal_rows)) {
            return $wpjobportal_rows;
        }
        $wpjobportal_header = array_shift($wpjobportal_rows);
        $wpjobportal_map = $this->mapColumns($wpjobportal_header);
        if (!isset($wpjobportal_map['title'])) {
            return new WP_Error('wpjobportal_csv_notitle', __('The file has no Title column. The first row must name the columns; see the sample file.', 'wp-job-portal'));
        }
        if (function_exists('set_time_limit')) {
            @set_time_limit(300); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- a large file takes longer than the default; not allowed on every host
        }

        $this->days = (int) wpjobportal::$_config->getConfigurationByConfigName('jobexpiry_days_free');
        $this->days = $this->days > 0 ? $this->days : 30;
        $this->uid = (int) $this->model->getUserIDFromAuthorID(get_current_user_id());
        $this->tags_on = isset($wpjobportal_map['tags']) && in_array('tag', wpjobportal::$_active_addons);
        if (isset($wpjobportal_map['tags'])) {
            $this->counts['tag'] = array('imported' => 0, 'skipped' => 0, 'failed' => 0);
        }
        $this->loadNames();
        $wpjobportal_done = get_option(self::DONE_OPTION, array());
        $this->done = is_array($wpjobportal_done) ? $wpjobportal_done : array();

        $wpjobportal_line = 1; // the header is row 1, as a spreadsheet numbers it
        foreach ($wpjobportal_rows as $wpjobportal_cells) {
            $wpjobportal_line++;
            if ($wpjobportal_line > self::MAX_ROWS + 1) {
                /* translators: %s: the most rows one file may have, e.g. "5,000" */
                $this->note(sprintf(__('Only the first %s rows were read. Split the file and import the rest.', 'wp-job-portal'), number_format_i18n(self::MAX_ROWS)));
                break;
            }
            $wpjobportal_row = array();
            foreach ($wpjobportal_map as $wpjobportal_field => $wpjobportal_index) {
                $wpjobportal_row[$wpjobportal_field] = isset($wpjobportal_cells[$wpjobportal_index]) ? trim((string) $wpjobportal_cells[$wpjobportal_index]) : '';
            }
            if (implode('', $wpjobportal_row) === '') {
                continue; // an empty line
            }
            $this->importRow($wpjobportal_row, $wpjobportal_line);
            if ($wpjobportal_line % 50 === 0) {
                update_option(self::DONE_OPTION, $this->done, false); // a run that stops half way goes on from here
            }
        }
        update_option(self::DONE_OPTION, $this->done, false);
        if ($this->more_notes > 0) {
            /* translators: %s: a number of further notes */
            $this->notes[] = sprintf(__('And %s more.', 'wp-job-portal'), number_format_i18n($this->more_notes));
        }
        update_option(self::NOTES_OPTION, $this->notes, false);
        return $this->counts;
    }

    // ---- reading the file ------------------------------------------------------------------------

    /** The rows of the file as arrays of cells (UTF-8), the header first. */
    private function read($wpjobportal_path) {
        $wpjobportal_size = is_file($wpjobportal_path) ? (int) filesize($wpjobportal_path) : 0;
        if ($wpjobportal_size <= 0) {
            return new WP_Error('wpjobportal_csv_empty', __('The file is empty or could not be read.', 'wp-job-portal'));
        }
        if ($wpjobportal_size > self::MAX_BYTES) {
            /* translators: %s: the largest file allowed, e.g. "5 MB" */
            return new WP_Error('wpjobportal_csv_size', sprintf(__('The file is larger than %s. Split it and import the parts one by one.', 'wp-job-portal'), size_format(self::MAX_BYTES)));
        }
        $wpjobportal_text = (string) file_get_contents($wpjobportal_path); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local upload
        // Spreadsheet programs save UTF-8 with a byte order mark, UTF-16 ("Unicode text"), or the Windows code page.
        if (strncmp($wpjobportal_text, "\xEF\xBB\xBF", 3) === 0) {
            $wpjobportal_text = substr($wpjobportal_text, 3);
        } elseif (strncmp($wpjobportal_text, "\xFF\xFE", 2) === 0 || strncmp($wpjobportal_text, "\xFE\xFF", 2) === 0) {
            $wpjobportal_order = $wpjobportal_text[0] === "\xFF" ? 'UTF-16LE' : 'UTF-16BE';
            $wpjobportal_text = function_exists('mb_convert_encoding') ? (string) mb_convert_encoding(substr($wpjobportal_text, 2), 'UTF-8', $wpjobportal_order) : '';
        } elseif (!preg_match('//u', $wpjobportal_text)) {
            if (function_exists('mb_convert_encoding')) {
                $wpjobportal_text = mb_convert_encoding($wpjobportal_text, 'UTF-8', 'Windows-1252');
            } elseif (function_exists('iconv')) {
                $wpjobportal_text = (string) iconv('Windows-1252', 'UTF-8//IGNORE', $wpjobportal_text);
            }
        }
        if (trim((string) $wpjobportal_text) === '' || strpos($wpjobportal_text, "\0") !== false) {
            return new WP_Error('wpjobportal_csv_type', __('This does not look like a CSV file. Save the spreadsheet as CSV and try again.', 'wp-job-portal'));
        }

        // Comma, semicolon (spreadsheets set to a language that writes 1,5) or tab: whichever the header uses most.
        $wpjobportal_first = strtok($wpjobportal_text, "\n");
        $wpjobportal_delimiter = ',';
        $wpjobportal_most = substr_count((string) $wpjobportal_first, ',');
        foreach (array(';', "\t") as $wpjobportal_candidate) {
            if (substr_count((string) $wpjobportal_first, $wpjobportal_candidate) > $wpjobportal_most) {
                $wpjobportal_most = substr_count((string) $wpjobportal_first, $wpjobportal_candidate);
                $wpjobportal_delimiter = $wpjobportal_candidate;
            }
        }

        $wpjobportal_handle = fopen('php://temp', 'r+'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- memory stream
        fwrite($wpjobportal_handle, $wpjobportal_text); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
        rewind($wpjobportal_handle);
        $wpjobportal_rows = array();
        while (($wpjobportal_cells = fgetcsv($wpjobportal_handle, 0, $wpjobportal_delimiter, '"', '')) !== false) {
            // A blank line stays as an empty row, so the row numbers in the notes are the spreadsheet's.
            $wpjobportal_rows[] = $wpjobportal_cells === array(null) ? array() : $wpjobportal_cells;
            if (count($wpjobportal_rows) > self::MAX_ROWS + 1) {
                break; // the header, the most rows and one more, so import() can say the rest was left out
            }
        }
        fclose($wpjobportal_handle); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        while (!empty($wpjobportal_rows) && implode('', array_map('trim', array_map('strval', end($wpjobportal_rows)))) === '') {
            array_pop($wpjobportal_rows); // blank lines at the end
        }
        if (count($wpjobportal_rows) < 2) {
            return new WP_Error('wpjobportal_csv_norows', __('The file has no jobs: put the column names in the first row and one job in each row below.', 'wp-job-portal'));
        }
        return $wpjobportal_rows;
    }

    /** Field => column index, from the header row. The first column with a known name wins. */
    private function mapColumns($wpjobportal_header) {
        $wpjobportal_names = array();
        foreach (self::columns() as $wpjobportal_field => $wpjobportal_aliases) {
            foreach ($wpjobportal_aliases as $wpjobportal_alias) {
                if (!isset($wpjobportal_names[$wpjobportal_alias])) {
                    $wpjobportal_names[$wpjobportal_alias] = $wpjobportal_field;
                }
            }
        }
        $wpjobportal_map = array();
        foreach ((array) $wpjobportal_header as $wpjobportal_index => $wpjobportal_name) {
            $wpjobportal_key = strtolower(preg_replace('/[\s_\-]+/u', '', (string) $wpjobportal_name));
            if (isset($wpjobportal_names[$wpjobportal_key]) && !isset($wpjobportal_map[$wpjobportal_names[$wpjobportal_key]])) {
                $wpjobportal_map[$wpjobportal_names[$wpjobportal_key]] = $wpjobportal_index;
            }
        }
        return $wpjobportal_map;
    }

    private function note($wpjobportal_text) {
        if (count($this->notes) < self::MAX_NOTES) {
            $this->notes[] = $wpjobportal_text;
        } else {
            $this->more_notes++;
        }
    }

    // ---- writing to WP Job Portal ---------------------------------------------------------------

    private function store($wpjobportal_table, $wpjobportal_data) {
        $wpjobportal_row = WPJOBPORTALincluder::getJSTable($wpjobportal_table);
        if ($wpjobportal_row->bind($wpjobportal_data) && $wpjobportal_row->check() && $wpjobportal_row->store() && (int) $wpjobportal_row->id > 0) {
            return (int) $wpjobportal_row->id;
        }
        return 0;
    }

    private function loadNames() {
        $db = wpjobportal::$_db;
        foreach ((array) $db->get_results("SELECT id, cat_title FROM `" . $db->prefix . "wj_portal_categories`") as $wpjobportal_row) {
            $this->category_ids[$this->model->cleanStringForCompare($wpjobportal_row->cat_title)] = (int) $wpjobportal_row->id;
        }
        foreach ((array) $db->get_results("SELECT id, title FROM `" . $db->prefix . "wj_portal_jobtypes`") as $wpjobportal_row) {
            $this->jobtype_ids[$this->model->cleanStringForCompare($wpjobportal_row->title)] = (int) $wpjobportal_row->id;
        }
    }

    /** The category for a name: an existing one, or a new one. */
    private function categoryId($wpjobportal_name) {
        $wpjobportal_key = $this->model->cleanStringForCompare($wpjobportal_name);
        if ($wpjobportal_key === '') {
            return '';
        }
        if (isset($this->category_ids[$wpjobportal_key])) {
            return $this->category_ids[$wpjobportal_key];
        }
        $db = wpjobportal::$_db;
        $wpjobportal_id = $this->store('categories', array(
            'id' => '', 'cat_value' => '', 'cat_title' => $wpjobportal_name, 'alias' => wpjobportal::$_common->stringToAlias($wpjobportal_name),
            'isactive' => '1', 'isdefault' => '0', 'ordering' => 1 + (int) $db->get_var("SELECT MAX(ordering) FROM `" . $db->prefix . "wj_portal_categories`"), 'parentid' => '',
        ));
        $this->counts['category'][$wpjobportal_id ? 'imported' : 'failed']++;
        return $this->category_ids[$wpjobportal_key] = $wpjobportal_id ? $wpjobportal_id : '';
    }

    /** The job type for a name: an existing one, or a new one. */
    private function jobTypeId($wpjobportal_name) {
        $wpjobportal_key = $this->model->cleanStringForCompare($wpjobportal_name);
        if ($wpjobportal_key === '') {
            return '';
        }
        if (isset($this->jobtype_ids[$wpjobportal_key])) {
            return $this->jobtype_ids[$wpjobportal_key];
        }
        $db = wpjobportal::$_db;
        $wpjobportal_colors = array('#3E4095', '#ED3237', '#EC268F', '#A8518A', '#F58634', '#84716B', '#48887B', '#6E4D8B');
        $wpjobportal_id = $this->store('jobtype', array(
            'id' => '', 'title' => $wpjobportal_name, 'color' => $wpjobportal_colors[count($this->jobtype_ids) % 8], 'alias' => wpjobportal::$_common->stringToAlias($wpjobportal_name),
            'isactive' => '1', 'isdefault' => '0', 'ordering' => 1 + (int) $db->get_var("SELECT MAX(ordering) FROM `" . $db->prefix . "wj_portal_jobtypes`"), 'status' => '1',
        ));
        $this->counts['jobtype'][$wpjobportal_id ? 'imported' : 'failed']++;
        return $this->jobtype_ids[$wpjobportal_key] = $wpjobportal_id ? $wpjobportal_id : '';
    }

    /** The company for a name: one per name and owner, made on first use. */
    private function companyId($wpjobportal_name, $wpjobportal_url) {
        $wpjobportal_key = strtolower($wpjobportal_name);
        if (isset($this->company_ids[$wpjobportal_key])) {
            return $this->company_ids[$wpjobportal_key];
        }
        $db = wpjobportal::$_db;
        $wpjobportal_id = (int) $db->get_var($db->prepare("SELECT id FROM `" . $db->prefix . "wj_portal_companies` WHERE LOWER(name) = %s AND uid = %d ORDER BY id LIMIT 1",
            $wpjobportal_key, $this->uid));
        if ($wpjobportal_id) {
            $this->counts['company']['skipped']++;
            return $this->company_ids[$wpjobportal_key] = $wpjobportal_id;
        }
        $wpjobportal_id = $this->store('company', array(
            'id' => '', 'uid' => $this->uid, 'name' => $wpjobportal_name, 'alias' => wpjobportal::$_common->stringToAlias($wpjobportal_name),
            'url' => $wpjobportal_url, 'contactemail' => '', 'description' => '', 'tagline' => '',
            'status' => '1', 'created' => current_time('mysql'), 'modified' => current_time('mysql'), 'params' => '',
        ));
        $this->counts['company'][$wpjobportal_id ? 'imported' : 'failed']++;
        return $this->company_ids[$wpjobportal_key] = $wpjobportal_id;
    }

    /** Tag names that exist here (made when the Tags add-on is on), as the job's tag list. */
    private function tagList($wpjobportal_text) {
        $wpjobportal_names = array_filter(array_map('trim', preg_split('/[,|;]/', $wpjobportal_text)));
        if (!$wpjobportal_names) {
            return '';
        }
        $db = wpjobportal::$_db;
        foreach ($wpjobportal_names as $wpjobportal_name) {
            $wpjobportal_name = sanitize_text_field($wpjobportal_name);
            if (isset($this->tags_seen[strtolower($wpjobportal_name)])) {
                continue; // counted at its first row
            }
            $this->tags_seen[strtolower($wpjobportal_name)] = 1;
            if (!$this->tags_on) {
                $this->counts['tag']['failed']++; // needs the Tags add-on
                continue;
            }
            if ($db->get_var($db->prepare("SELECT id FROM `" . $db->prefix . "wj_portal_tags` WHERE LOWER(tag) = %s", strtolower($wpjobportal_name)))) {
                $this->counts['tag']['skipped']++;
                continue;
            }
            $wpjobportal_id = $this->store('tag', array(
                'id' => '', 'tag' => $wpjobportal_name, 'alias' => wpjobportal::$_common->stringToAlias($wpjobportal_name),
                'tagfor' => '1', 'status' => '1', 'created' => date_i18n('Y-m-d H:i:s'), 'createdby' => '',
            ));
            $this->counts['tag'][$wpjobportal_id ? 'imported' : 'failed']++;
        }
        return $this->tags_on ? $this->model->getJobTagsByTitle($wpjobportal_names) : '';
    }

    private function importRow($wpjobportal_row, $wpjobportal_line) {
        $wpjobportal_get = function ($wpjobportal_field) use ($wpjobportal_row) {
            return isset($wpjobportal_row[$wpjobportal_field]) ? $wpjobportal_row[$wpjobportal_field] : '';
        };
        $wpjobportal_title = sanitize_text_field($wpjobportal_get('title'));
        if ($wpjobportal_title === '') {
            $this->counts['job']['failed']++;
            /* translators: %d: row number in the file */
            $this->note(sprintf(__('Row %d: no title, so it was not imported.', 'wp-job-portal'), $wpjobportal_line));
            return;
        }
        $wpjobportal_company = sanitize_text_field($wpjobportal_get('company'));
        if ($wpjobportal_company === '') {
            $wpjobportal_company = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        }
        $wpjobportal_location = $wpjobportal_get('location');
        $wpjobportal_reference = sanitize_text_field($wpjobportal_get('reference'));
        $wpjobportal_key = $wpjobportal_reference !== ''
            ? 'ref:' . strtolower($wpjobportal_reference)
            : 'job:' . md5(strtolower($wpjobportal_title . '|' . $wpjobportal_company . '|' . $wpjobportal_location));
        if (isset($this->done[$wpjobportal_key]) && $this->jobExists($this->done[$wpjobportal_key])) {
            $this->counts['job']['skipped']++;
            return;
        }

        // Places: several may be given, split by "|", ";" or a line break ("City, Country" keeps its comma).
        $wpjobportal_cities = array();
        $wpjobportal_remote = false;
        foreach (preg_split('/[|;\n]+/', $wpjobportal_location) as $wpjobportal_place) {
            $wpjobportal_place = trim(sanitize_text_field($wpjobportal_place));
            if ($wpjobportal_place === '') {
                continue;
            }
            if ($this->model->isRemoteText($wpjobportal_place)) {
                $wpjobportal_remote = true;
                continue;
            }
            $wpjobportal_city = $this->model->findCityId($wpjobportal_place);
            if ($wpjobportal_city) {
                $wpjobportal_cities[(int) $wpjobportal_city] = (int) $wpjobportal_city;
            } else {
                /* translators: 1: row number in the file, 2: the place as written in the file */
                $this->note(sprintf(__('Row %1$d: "%2$s" is not a city in WP Job Portal, so the job came over without it. Add the city, or write it as "City, Country".', 'wp-job-portal'), $wpjobportal_line, $wpjobportal_place));
            }
        }
        $wpjobportal_workplace = strtolower($wpjobportal_get('workplace'));
        $wpjobportal_workplace_type = '';
        if ($wpjobportal_remote || preg_match('/\b(remote|yes|true|1)\b/', $wpjobportal_workplace)) {
            $wpjobportal_workplace_type = 3;
        } elseif (strpos($wpjobportal_workplace, 'hybrid') !== false) {
            $wpjobportal_workplace_type = 2;
        } elseif (preg_match('/\b(on[\s-]?site|office|in[\s-]?person)\b/', $wpjobportal_workplace)) {
            $wpjobportal_workplace_type = 1;
        }

        // Salary: two figures are a range, one is a fixed salary, none leaves it to be agreed.
        $wpjobportal_min = $this->model->readSalary($wpjobportal_get('salary_min'));
        $wpjobportal_max = $this->model->readSalary($wpjobportal_get('salary_max'));
        if ($wpjobportal_min > 0 && $wpjobportal_max > 0 && $wpjobportal_max < $wpjobportal_min) {
            list($wpjobportal_min, $wpjobportal_max) = array($wpjobportal_max, $wpjobportal_min);
        }
        if ($wpjobportal_min > 0 && $wpjobportal_max > 0 && $wpjobportal_max != $wpjobportal_min) {
            $wpjobportal_salarytype = WPJOBPORTAL_SALARY_RANGE;
        } elseif ($wpjobportal_min > 0 || $wpjobportal_max > 0) {
            $wpjobportal_salarytype = WPJOBPORTAL_SALARY_FIXED;
            $wpjobportal_min = $wpjobportal_max = max($wpjobportal_min, $wpjobportal_max);
        } else {
            $wpjobportal_salarytype = WPJOBPORTAL_SALARY_NEGOTIABLE;
        }
        $wpjobportal_currency = sanitize_text_field($wpjobportal_get('salary_currency'));
        if (preg_match('/^[a-z]{3}$/i', $wpjobportal_currency)) {
            $wpjobportal_currency = strtoupper($wpjobportal_currency); // a code, which Google reads
        }
        $wpjobportal_period = $wpjobportal_salarytype === WPJOBPORTAL_SALARY_NEGOTIABLE ? '' : $this->model->salaryPeriodId($wpjobportal_get('salary_period'));

        // Live unless the file says otherwise; a draft waits for approval here.
        $wpjobportal_status = preg_match('/^\s*(draft|pending|no|0|false|inactive|unpublished|hidden)\s*$/i', $wpjobportal_get('status')) ? 0 : 1;
        $wpjobportal_start_time = strtotime($wpjobportal_get('start_date'));
        $wpjobportal_start = $wpjobportal_start_time ? gmdate('Y-m-d H:i:s', $wpjobportal_start_time) : date_i18n('Y-m-d H:i:s');
        $wpjobportal_end_time = strtotime($wpjobportal_get('end_date'));
        $wpjobportal_end = $wpjobportal_end_time
            ? gmdate('Y-m-d 23:59:59', $wpjobportal_end_time)
            : gmdate('Y-m-d H:i:s', strtotime($wpjobportal_start . ' +' . $this->days . ' days'));

        $wpjobportal_apply = esc_url_raw($wpjobportal_get('apply_url'), array('http', 'https'));
        $wpjobportal_description = $wpjobportal_get('description');
        if ($wpjobportal_description !== '' && $wpjobportal_description === wp_strip_all_tags($wpjobportal_description)) {
            $wpjobportal_description = wpautop(esc_html($wpjobportal_description)); // plain text: keep its paragraphs
        }
        $wpjobportal_positions = (int) $wpjobportal_get('positions');
        $wpjobportal_website = esc_url_raw($wpjobportal_get('company_website'), array('http', 'https'));

        $wpjobportal_job_model = WPJOBPORTALincluder::getJSModel('job');
        $wpjobportal_id = $this->store('job', array(
            'id' => '',
            'uid' => $this->uid,
            'companyid' => $this->companyId($wpjobportal_company, $wpjobportal_website),
            'title' => $wpjobportal_title,
            'alias' => wpjobportal::$_common->stringToAlias($wpjobportal_title),
            'jobcategory' => $this->categoryId(sanitize_text_field($wpjobportal_get('category'))),
            'jobtype' => $this->jobTypeId(sanitize_text_field($wpjobportal_get('job_type'))),
            'jobstatus' => '1',
            'description' => wp_kses_post($wpjobportal_description),
            'city' => implode(',', $wpjobportal_cities),
            'noofjobs' => $wpjobportal_positions > 0 ? $wpjobportal_positions : 1,
            'reference' => $wpjobportal_reference,
            'created' => $wpjobportal_start,
            'created_by' => get_current_user_id(),
            'modified' => current_time('mysql'),
            'startpublishing' => $wpjobportal_start,
            'stoppublishing' => $wpjobportal_end,
            'status' => $wpjobportal_status,
            'salarytype' => $wpjobportal_salarytype,
            'salarymin' => $wpjobportal_min > 0 ? $wpjobportal_min : '',
            'salarymax' => $wpjobportal_max > 0 ? $wpjobportal_max : '',
            'salaryduration' => $wpjobportal_period,
            'currency' => $wpjobportal_currency,
            'joblink' => $wpjobportal_apply,
            'jobapplylink' => $wpjobportal_apply !== '' ? 1 : 0,
            'jobid' => $wpjobportal_job_model->getJobId(),
            'workplace_type' => $wpjobportal_workplace_type,
            'tags' => isset($this->counts['tag']) ? $this->tagList($wpjobportal_get('tags')) : '',
            'params' => '',
        ));
        if (!$wpjobportal_id) {
            $this->counts['job']['failed']++;
            /* translators: %d: row number in the file */
            $this->note(sprintf(__('Row %d: the job could not be saved.', 'wp-job-portal'), $wpjobportal_line));
            return;
        }
        if (!empty($wpjobportal_cities)) {
            $wpjobportal_job_model->storeMultiCitiesJob(implode(',', $wpjobportal_cities), $wpjobportal_id);
        }
        $this->done[$wpjobportal_key] = $wpjobportal_id;
        $this->counts['job']['imported']++;
    }

    private function jobExists($wpjobportal_id) {
        $db = wpjobportal::$_db;
        return (bool) $db->get_var($db->prepare("SELECT id FROM `" . $db->prefix . "wj_portal_jobs` WHERE id = %d", (int) $wpjobportal_id));
    }
}
