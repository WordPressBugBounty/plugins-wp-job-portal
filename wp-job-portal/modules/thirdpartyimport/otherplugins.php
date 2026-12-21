<?php
if (!defined('ABSPATH'))
    die('Restricted Access');

/**
 * 2.9.5: import from Simple Job Board (2), HireZoot, the plugin formerly called WP Job Openings (3), and
 * Job Postings by BlueGlass (4).
 *
 * All three keep jobs as posts with their own categories, and applications as posts under the job.
 * Simple Job Board and HireZoot keep job types and locations as terms; Job Postings keeps them, the
 * salary and the end date as meta on the job. Companies are not posts: Simple Job Board and Job
 * Postings keep the company on each job, HireZoot (and Job Postings, when a job has none) has one
 * company name in its settings.
 *
 * Each job and application that comes over gets the meta _wpjobportal_imported_id (the WP Job Portal
 * row it became), so a second run skips it and a run that stopped half way goes on from there. If
 * that row was deleted here, the next run brings the post over again. Companies, categories and
 * job types are matched by name. Nothing else in the other plugin is changed.
 */
class WPJOBPORTALthirdpartyimportOtherPlugins {

    const IMPORTED_META = '_wpjobportal_imported_id';

    private $model;
    private $source;
    private $counts = array();
    private $category_ids = array();  // compare name => WP Job Portal category id
    private $jobtype_ids = array();   // compare name => WP Job Portal job type id
    private $company_ids = array();   // lower name|uid => WP Job Portal company id
    private $job_ids = array();       // job post id => WP Job Portal job id

    /** The plugins this class reads, by the number the import screen uses. */
    public static function sources() {
        return array(
            2 => array(
                'name' => 'Simple Job Board',
                'path' => 'simple-job-board/simple-job-board.php',
                'job' => 'jobpost',
                'application' => 'jobpost_applicants',
                'category' => 'jobpost_category',
                'jobtype' => 'jobpost_job_type',
                'location' => 'jobpost_location',
                'tag' => 'jobpost_tag',
            ),
            3 => array(
                'name' => 'HireZoot',
                'path' => 'wp-job-openings/wp-job-openings.php',
                'job' => 'awsm_job_openings',
                'application' => 'awsm_job_application',
                'category' => 'job-category',
                'jobtype' => 'job-type',
                'location' => 'job-location',
                'tag' => '',
            ),
            4 => array(
                'name' => 'Job Postings',
                'path' => 'job-postings/job-postings.php',
                'job' => 'jobs',
                'application' => 'job-entry',
                'category' => 'jobs_category',
                'jobtype' => '',  // meta position_employment_type
                'location' => '', // meta position_job_location...
                'tag' => '',
            ),
        );
    }

    /** Job Postings' employment types, with the names WP Job Portal gives the common ones. */
    private static function employmentTypes() {
        return array(
            'FULL_TIME' => 'Full-Time', 'PART_TIME' => 'Part-Time', 'CONTRACTOR' => 'Contract', 'TEMPORARY' => 'Temporary',
            'INTERN' => 'Internship', 'VOLUNTEER' => 'Volunteer', 'PER_DIEM' => 'Per Diem',
        );
    }

    function __construct($wpjobportal_model, $wpjobportal_source) {
        $wpjobportal_sources = self::sources();
        $this->model = $wpjobportal_model;
        $this->source = $wpjobportal_sources[(int) $wpjobportal_source];
        $this->source['id'] = (int) $wpjobportal_source;
        foreach (array('company', 'job', 'jobapply', 'category', 'jobtype') as $wpjobportal_key) {
            $this->counts[$wpjobportal_key] = array('imported' => 0, 'skipped' => 0, 'failed' => 0);
        }
        if ($this->source['tag'] !== '') {
            $this->counts['tag'] = array('imported' => 0, 'skipped' => 0, 'failed' => 0);
        }
    }

    /** What the import screen lists before the import. */
    public function stats() {
        $wpjobportal_companies = array();
        foreach ($this->posts($this->source['job']) as $wpjobportal_post) {
            $wpjobportal_company = $this->companyFor($wpjobportal_post);
            $wpjobportal_companies[strtolower($wpjobportal_company['name'])] = 1;
        }
        $wpjobportal_stats = array(
            'jobs' => count($this->posts($this->source['job'])),
            'companies' => count($wpjobportal_companies),
            'job_applies' => count($this->posts($this->source['application'])),
            'job_categories' => count($this->terms($this->source['category'])),
            'job_types' => count($this->jobTypeNames()),
        );
        if ($this->source['tag'] !== '') {
            $wpjobportal_stats['tags'] = count($this->terms($this->source['tag']));
        }
        return $wpjobportal_stats;
    }

    /** Brings everything over; returns the counts the result screen shows. */
    public function import() {
        $this->importCategories();
        $this->importJobTypes();
        if ($this->source['tag'] !== '') {
            $this->importTags();
        }
        $this->importJobs();
        $this->importApplications();
        return $this->counts;
    }

    // ---- reading the other plugin -------------------------------------------------------------

    /** Every post of a type except trash and auto-drafts, oldest first. */
    private function posts($wpjobportal_type) {
        $db = wpjobportal::$_db;
        return $db->get_results($db->prepare("SELECT ID, post_title, post_content, post_status, post_date, post_modified, post_author, post_parent
            FROM `" . $db->prefix . "posts` WHERE post_type = %s AND post_status NOT IN ('trash', 'auto-draft', 'inherit') ORDER BY ID", $wpjobportal_type));
    }

    /** All terms of a taxonomy, parents first. Read from the tables, so it works with the plugin switched off. */
    private function terms($wpjobportal_taxonomy) {
        if ($wpjobportal_taxonomy === '') {
            return array();
        }
        $db = wpjobportal::$_db;
        return $db->get_results($db->prepare("SELECT t.term_id, t.name, tt.parent FROM `" . $db->prefix . "terms` AS t
            JOIN `" . $db->prefix . "term_taxonomy` AS tt ON tt.term_id = t.term_id
            WHERE tt.taxonomy = %s ORDER BY tt.parent, t.term_id", $wpjobportal_taxonomy));
    }

    /** The terms of one post in one taxonomy. */
    private function postTerms($wpjobportal_post_id, $wpjobportal_taxonomy) {
        if ($wpjobportal_taxonomy === '') {
            return array();
        }
        $db = wpjobportal::$_db;
        return $db->get_results($db->prepare("SELECT t.term_id, t.name, tt.parent FROM `" . $db->prefix . "term_relationships` AS tr
            JOIN `" . $db->prefix . "term_taxonomy` AS tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
            JOIN `" . $db->prefix . "terms` AS t ON t.term_id = tt.term_id
            WHERE tr.object_id = %d AND tt.taxonomy = %s ORDER BY tr.term_order, t.term_id", $wpjobportal_post_id, $wpjobportal_taxonomy));
    }

    /** WordPress keeps "&" in a term name as "&amp;". */
    private function termName($wpjobportal_term) {
        return trim(wp_specialchars_decode((string) $wpjobportal_term->name, ENT_QUOTES));
    }

    private function meta($wpjobportal_post_id, $wpjobportal_key) {
        $wpjobportal_value = get_post_meta($wpjobportal_post_id, $wpjobportal_key, true);
        return is_scalar($wpjobportal_value) ? trim((string) $wpjobportal_value) : $wpjobportal_value;
    }

    /** Job Postings: an option kept per language (jobs_currency_symbol_en...), for the site's language. */
    private function languageOption($wpjobportal_prefix) {
        $wpjobportal_lang = (class_exists('Job_Postings') && is_string(Job_Postings::$lang) && Job_Postings::$lang !== '') ? Job_Postings::$lang : strtok(get_locale(), '_');
        $wpjobportal_value = get_option($wpjobportal_prefix . $wpjobportal_lang);
        if (!is_string($wpjobportal_value) || trim($wpjobportal_value) === '') {
            $wpjobportal_value = get_option($wpjobportal_prefix . 'en');
        }
        return is_string($wpjobportal_value) ? trim($wpjobportal_value) : '';
    }

    /** Job Postings: the label the site gives one of its fields (its own translation), or one made from the key. */
    private function fieldLabel($wpjobportal_post_id, $wpjobportal_key) {
        $wpjobportal_title = $this->meta($wpjobportal_post_id, $wpjobportal_key . '-custom-title');
        if (is_string($wpjobportal_title) && $wpjobportal_title !== '') {
            return $wpjobportal_title;
        }
        if (class_exists('Job_Postings') && is_array(Job_Postings::$fields) && isset(Job_Postings::$fields[$wpjobportal_key]['name']) && is_string(Job_Postings::$fields[$wpjobportal_key]['name'])) {
            return Job_Postings::$fields[$wpjobportal_key]['name'];
        }
        return ucfirst(strtolower(trim(preg_replace('/([a-z])([A-Z])/', '$1 $2', str_replace(array('position_', '_'), array('', ' '), $wpjobportal_key)))));
    }

    /** The job type names of one job (Job Postings: from its employment types) or, without a job, of all jobs. */
    private function jobTypeNames($wpjobportal_post = null) {
        if ($this->source['id'] !== 4) {
            $wpjobportal_terms = $wpjobportal_post ? $this->postTerms($wpjobportal_post->ID, $this->source['jobtype']) : $this->terms($this->source['jobtype']);
            return array_values(array_filter(array_map(array($this, 'termName'), $wpjobportal_terms), 'strlen'));
        }
        if (!$wpjobportal_post) {
            $wpjobportal_all = array();
            foreach ($this->posts($this->source['job']) as $wpjobportal_job) {
                foreach ($this->jobTypeNames($wpjobportal_job) as $wpjobportal_name) {
                    $wpjobportal_all[$this->model->cleanStringForCompare($wpjobportal_name)] = $wpjobportal_name;
                }
            }
            return array_values($wpjobportal_all);
        }
        $wpjobportal_value = maybe_unserialize(get_post_meta($wpjobportal_post->ID, 'position_employment_type', true));
        if (is_string($wpjobportal_value)) { // before Job Postings 2.5: the text itself
            $wpjobportal_value = trim($wpjobportal_value) === '' ? array() : array(trim($wpjobportal_value));
        }
        $wpjobportal_codes = self::employmentTypes();
        $wpjobportal_labels = (class_exists('Job_Postings') && isset(Job_Postings::$fields['position_employment_type']['options']) && is_array(Job_Postings::$fields['position_employment_type']['options']))
            ? Job_Postings::$fields['position_employment_type']['options'] : array();
        $wpjobportal_names = array();
        foreach ((array) $wpjobportal_value as $wpjobportal_k => $wpjobportal_code) {
            if ($wpjobportal_k === 'other_input' || !is_string($wpjobportal_code) || trim($wpjobportal_code) === '') {
                continue;
            }
            $wpjobportal_code = trim($wpjobportal_code);
            if ($wpjobportal_code === 'OTHER') { // "Other" with the text typed next to it
                if (isset($wpjobportal_value['other_input']) && is_string($wpjobportal_value['other_input']) && trim($wpjobportal_value['other_input']) !== '') {
                    $wpjobportal_names[] = trim($wpjobportal_value['other_input']);
                }
            } elseif (isset($wpjobportal_codes[$wpjobportal_code])) {
                // The name WP Job Portal has for it when there is one, else the site's own label.
                $wpjobportal_english = $wpjobportal_codes[$wpjobportal_code];
                $wpjobportal_have = isset($this->jobtype_ids[$this->model->cleanStringForCompare($wpjobportal_english)]);
                $wpjobportal_names[] = ($wpjobportal_have || !isset($wpjobportal_labels[$wpjobportal_code])) ? $wpjobportal_english : (string) $wpjobportal_labels[$wpjobportal_code];
            } else {
                $wpjobportal_names[] = $wpjobportal_code;
            }
        }
        return array_values(array_unique(array_map('trim', $wpjobportal_names)));
    }

    /** Job Postings: one address per job, or remote. Returns array(city ids, remote). */
    private function jobPostingsPlace($wpjobportal_post) {
        $wpjobportal_remote = $this->meta($wpjobportal_post->ID, 'position_job_location_remote') === 'on';
        $wpjobportal_parts = array();
        foreach (array('position_job_location', 'position_job_location_addressRegion', 'position_job_location_addressCountry') as $wpjobportal_key) {
            $wpjobportal_part = $this->meta($wpjobportal_post->ID, $wpjobportal_key);
            if (is_string($wpjobportal_part) && $wpjobportal_part !== '') {
                $wpjobportal_parts[] = str_replace(',', ' ', wp_specialchars_decode($wpjobportal_part, ENT_QUOTES));
            }
        }
        $wpjobportal_city = $this->meta($wpjobportal_post->ID, 'position_job_location');
        if (!is_string($wpjobportal_city) || $wpjobportal_city === '') {
            return array(array(), $wpjobportal_remote);
        }
        if ($this->model->isRemoteText($wpjobportal_city)) {
            return array(array(), true);
        }
        // "City, Region, Country", then "City, Country": the model drops what it cannot place and tries the city alone.
        $wpjobportal_id = $this->model->findCityId(implode(', ', $wpjobportal_parts));
        if (!$wpjobportal_id && count($wpjobportal_parts) === 3) {
            $wpjobportal_id = $this->model->findCityId($wpjobportal_parts[0] . ', ' . $wpjobportal_parts[2]);
        }
        return array($wpjobportal_id ? array((int) $wpjobportal_id => (int) $wpjobportal_id) : array(), $wpjobportal_remote);
    }

    /** Job Postings: the last day of a job, from its "valid through" date (none: ''). */
    private function jobPostingsEnd($wpjobportal_post) {
        $wpjobportal_date = $this->meta($wpjobportal_post->ID, 'position_valid_through_date');
        if (is_string($wpjobportal_date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $wpjobportal_date) && $wpjobportal_date !== '1970-01-01') {
            return $wpjobportal_date . ' 23:59:59'; // what the plugin saves; 1970-01-01 is how it saves "no date"
        }
        $wpjobportal_text = $this->meta($wpjobportal_post->ID, 'position_valid_through');
        if (!is_string($wpjobportal_text) || $wpjobportal_text === '') {
            return '';
        }
        $wpjobportal_day = DateTime::createFromFormat('!d.m.Y', $wpjobportal_text);
        if ($wpjobportal_day) {
            return $wpjobportal_day->format('Y-m-d') . ' 23:59:59';
        }
        $wpjobportal_time = strtotime($wpjobportal_text);
        return $wpjobportal_time ? gmdate('Y-m-d', $wpjobportal_time) . ' 23:59:59' : '';
    }

    /** Job Postings: salary from - up to, the period and the site's currency. */
    private function jobPostingsSalary($wpjobportal_post) {
        $wpjobportal_min = $this->model->readSalary($this->meta($wpjobportal_post->ID, 'position_base_salary'));
        $wpjobportal_max = $this->model->readSalary($this->meta($wpjobportal_post->ID, 'position_base_salary_upto'));
        if ($wpjobportal_min > 0 && $wpjobportal_max > 0 && $wpjobportal_max < $wpjobportal_min) {
            list($wpjobportal_min, $wpjobportal_max) = array($wpjobportal_max, $wpjobportal_min);
        }
        if ($wpjobportal_min <= 0 && $wpjobportal_max <= 0) {
            return array('salarytype' => WPJOBPORTAL_SALARY_NEGOTIABLE);
        }
        $wpjobportal_range = $wpjobportal_min > 0 && $wpjobportal_max > 0 && $wpjobportal_max != $wpjobportal_min;
        if (!$wpjobportal_range) {
            $wpjobportal_min = $wpjobportal_max = max($wpjobportal_min, $wpjobportal_max);
        }
        $wpjobportal_currency = $this->languageOption('jobs_currency_symbol_');
        $wpjobportal_unit = $this->meta($wpjobportal_post->ID, 'position_base_salary_unittext');
        return array(
            'salarytype' => $wpjobportal_range ? WPJOBPORTAL_SALARY_RANGE : WPJOBPORTAL_SALARY_FIXED,
            'salarymin' => $wpjobportal_min,
            'salarymax' => $wpjobportal_max,
            'currency' => $wpjobportal_currency !== '' ? $wpjobportal_currency : "\xE2\x82\xAC", // the plugin's own default, the euro
            'salaryduration' => $this->model->salaryPeriodId(is_string($wpjobportal_unit) ? $wpjobportal_unit : ''),
        );
    }

    /** Job Postings: where it keeps CV files when "secure" storage is on (its default): a folder above WordPress. */
    private function jobPostingsFilesDir() {
        return defined('JOBPOSTINGSFILESDIR') ? (string) JOBPOSTINGSFILESDIR : ABSPATH . '../jobs-dir/';
    }

    /** The WP Job Portal row a post became in an earlier run, if that row is still there. */
    private function importedId($wpjobportal_post_id, $wpjobportal_table) {
        $wpjobportal_id = (int) get_post_meta($wpjobportal_post_id, self::IMPORTED_META, true);
        if ($wpjobportal_id <= 0) {
            return 0;
        }
        $db = wpjobportal::$_db;
        return (int) $db->get_var($db->prepare("SELECT id FROM `" . $db->prefix . "wj_portal_" . $wpjobportal_table . "` WHERE id = %d", $wpjobportal_id));
    }

    /** The company a job belongs to: name, website, tagline, logo URL. */
    private function companyFor($wpjobportal_post) {
        if ($this->source['id'] === 2) {
            $wpjobportal_company = array(
                'name' => $this->meta($wpjobportal_post->ID, 'simple_job_board_company_name'),
                'url' => $this->meta($wpjobportal_post->ID, 'simple_job_board_company_website'),
                'tagline' => $this->meta($wpjobportal_post->ID, 'simple_job_board_company_tagline'),
                'logo' => $this->meta($wpjobportal_post->ID, 'simple_job_board_company_logo'),
            );
        } elseif ($this->source['id'] === 4) { // the job's own company, else the one in the settings; the logo is a URL
            $wpjobportal_name = $this->meta($wpjobportal_post->ID, 'position_hiring_organization_name');
            $wpjobportal_logo = $this->meta($wpjobportal_post->ID, 'position_logo');
            $wpjobportal_company = array(
                'name' => is_string($wpjobportal_name) && $wpjobportal_name !== '' ? wp_specialchars_decode($wpjobportal_name, ENT_QUOTES) : $this->languageOption('jobs_hiring_organization_'),
                'url' => '', 'tagline' => '',
                'logo' => is_string($wpjobportal_logo) && $wpjobportal_logo !== '' ? $wpjobportal_logo : trim((string) get_option('jobs_company_logo')),
            );
        } else {
            $wpjobportal_company = array('name' => trim((string) get_option('awsm_job_company_name')), 'url' => home_url('/'), 'tagline' => '', 'logo' => '');
        }
        if ($wpjobportal_company['name'] === '') { // no company given: the site's own name, as both plugins show it
            $wpjobportal_company['name'] = trim(wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES));
            if ($wpjobportal_company['url'] === '') {
                $wpjobportal_company['url'] = home_url('/');
            }
        }
        if ($wpjobportal_company['name'] === '') {
            $wpjobportal_company['name'] = __('Company', 'wp-job-portal');
        }
        return $wpjobportal_company;
    }

    /** Name, e-mail, phone, message and CV file of an application. */
    private function applicantFor($wpjobportal_post) {
        $wpjobportal_out = array('first' => '', 'last' => '', 'email' => '', 'phone' => '', 'message' => array(), 'file' => '');
        if ($this->source['id'] === 4) {
            return $this->jobPostingsApplicant($wpjobportal_post, $wpjobportal_out);
        }
        if ($this->source['id'] === 3) {
            $wpjobportal_out['first'] = $this->meta($wpjobportal_post->ID, 'awsm_applicant_name');
            $wpjobportal_out['email'] = $this->meta($wpjobportal_post->ID, 'awsm_applicant_email');
            $wpjobportal_out['phone'] = $this->meta($wpjobportal_post->ID, 'awsm_applicant_phone');
            $wpjobportal_letter = $this->meta($wpjobportal_post->ID, 'awsm_applicant_letter');
            if (is_string($wpjobportal_letter) && $wpjobportal_letter !== '') {
                $wpjobportal_out['message'][] = $wpjobportal_letter;
            }
            $wpjobportal_attachment = (int) $this->meta($wpjobportal_post->ID, 'awsm_attachment_id');
            if ($wpjobportal_attachment > 0) {
                $wpjobportal_out['file'] = (string) get_attached_file($wpjobportal_attachment);
            }
            if ($wpjobportal_out['first'] === '') {
                $wpjobportal_out['first'] = trim((string) $wpjobportal_post->post_title); // HireZoot titles an application with the name
            }
            return $wpjobportal_out;
        }
        // Simple Job Board: one meta per form field, jobapp_<field>; the form settings have the labels.
        $wpjobportal_fields = get_option('jobapp_settings_options');
        foreach ((array) get_post_meta($wpjobportal_post->ID) as $wpjobportal_key => $wpjobportal_values) {
            if (strpos($wpjobportal_key, 'jobapp_') !== 0 || !isset($wpjobportal_values[0])) {
                continue;
            }
            $wpjobportal_value = maybe_unserialize($wpjobportal_values[0]);
            $wpjobportal_value = trim(is_array($wpjobportal_value) ? implode(', ', array_filter(array_map('strval', $wpjobportal_value))) : (string) $wpjobportal_value);
            if ($wpjobportal_value === '') {
                continue;
            }
            $wpjobportal_k = strtolower($wpjobportal_key);
            if ($wpjobportal_out['email'] === '' && is_email($wpjobportal_value)) {
                $wpjobportal_out['email'] = $wpjobportal_value;
            } elseif ($wpjobportal_out['first'] === '' && strpos($wpjobportal_k, 'name') !== false && strpos($wpjobportal_k, 'last') === false) {
                $wpjobportal_out['first'] = $wpjobportal_value;
            } elseif ($wpjobportal_out['last'] === '' && strpos($wpjobportal_k, 'name') !== false) {
                $wpjobportal_out['last'] = $wpjobportal_value;
            } elseif ($wpjobportal_out['phone'] === '' && preg_match('/phone|mobile|tel/', $wpjobportal_k)) {
                $wpjobportal_out['phone'] = $wpjobportal_value;
            } elseif (preg_match('/cover|letter|message/', $wpjobportal_k)) {
                array_unshift($wpjobportal_out['message'], $wpjobportal_value);
            } else { // any other question on the form: kept with its label
                $wpjobportal_label = (is_array($wpjobportal_fields) && isset($wpjobportal_fields[$wpjobportal_key]['label']) && is_string($wpjobportal_fields[$wpjobportal_key]['label']))
                    ? $wpjobportal_fields[$wpjobportal_key]['label'] : ucwords(str_replace('_', ' ', substr($wpjobportal_key, 7)));
                $wpjobportal_out['message'][] = $wpjobportal_label . ': ' . $wpjobportal_value;
            }
        }
        $wpjobportal_path = $this->meta($wpjobportal_post->ID, 'resume_path');
        $wpjobportal_url = $this->meta($wpjobportal_post->ID, 'resume');
        // The path when it is there; older versions stored Windows paths without their backslashes, so then the URL.
        $wpjobportal_out['file'] = (is_string($wpjobportal_path) && $wpjobportal_path !== '' && is_file($wpjobportal_path)) ? $wpjobportal_path : (is_string($wpjobportal_url) ? $wpjobportal_url : '');
        if ($wpjobportal_out['first'] === '') {
            $wpjobportal_out['first'] = $wpjobportal_out['email']; // Simple Job Board titles an application with the job
        }
        return $wpjobportal_out;
    }

    /**
     * Job Postings: one meta per form field, named by field type and label (job_applicant_name, email_<label>,
     * phone_<label>, text_<label>...), with the label inside; jobs_attachment_<key> per file. The form saved the
     * text HTML-encoded. Older versions: job_fullname, job_email, job_phone.
     */
    private function jobPostingsApplicant($wpjobportal_post, $wpjobportal_out) {
        $wpjobportal_out['file'] = array();
        foreach ((array) get_post_meta($wpjobportal_post->ID) as $wpjobportal_key => $wpjobportal_values) {
            if (!isset($wpjobportal_values[0]) || $wpjobportal_key === '' || $wpjobportal_key[0] === '_') {
                continue;
            }
            $wpjobportal_value = maybe_unserialize($wpjobportal_values[0]);
            if (strpos($wpjobportal_key, 'jobs_attachment_') === 0) { // saved serialized twice
                $wpjobportal_raw = $wpjobportal_value;
                $wpjobportal_value = is_string($wpjobportal_value) ? maybe_unserialize($wpjobportal_value) : $wpjobportal_value;
                if ($wpjobportal_value === false && is_string($wpjobportal_raw) && preg_match('/s:5:"value";s:\d+:"([^"]*)"/', $wpjobportal_raw, $wpjobportal_m)) {
                    // On a Windows server WordPress took the backslashes out of the saved path, which breaks the record; the URL is still in it.
                    $wpjobportal_value = array('value' => $wpjobportal_m[1]);
                }
                $wpjobportal_path = is_array($wpjobportal_value) && isset($wpjobportal_value['path']) && is_string($wpjobportal_value['path']) ? $wpjobportal_value['path'] : '';
                $wpjobportal_url = is_array($wpjobportal_value) && isset($wpjobportal_value['value']) && is_string($wpjobportal_value['value']) ? $wpjobportal_value['value'] : '';
                if ($wpjobportal_path !== '' && is_file($wpjobportal_path)) {
                    $wpjobportal_out['file'][] = $wpjobportal_path;
                } elseif (strpos($wpjobportal_url, '/job-postings-get-file/') !== false) { // the site was moved: the same name in its folder
                    $wpjobportal_out['file'][] = trailingslashit($this->jobPostingsFilesDir()) . basename($wpjobportal_url);
                } elseif ($wpjobportal_url !== '') { // kept in the media library
                    $wpjobportal_out['file'][] = $wpjobportal_url;
                }
                continue;
            }
            $wpjobportal_label = is_array($wpjobportal_value) && isset($wpjobportal_value['label']) && is_scalar($wpjobportal_value['label']) ? (string) $wpjobportal_value['label'] : '';
            if (is_array($wpjobportal_value) && isset($wpjobportal_value['options']) && is_array($wpjobportal_value['options'])) { // checkboxes, radio, select
                $wpjobportal_chosen = array();
                foreach ($wpjobportal_value['options'] as $wpjobportal_option) {
                    foreach ((array) $wpjobportal_option as $wpjobportal_choice) {
                        if (is_scalar($wpjobportal_choice) && trim((string) $wpjobportal_choice) !== '') {
                            $wpjobportal_chosen[] = (string) $wpjobportal_choice;
                        }
                    }
                }
                $wpjobportal_text = implode(', ', $wpjobportal_chosen);
            } elseif (is_array($wpjobportal_value) && isset($wpjobportal_value['value']) && is_scalar($wpjobportal_value['value'])) {
                $wpjobportal_text = (string) $wpjobportal_value['value'];
            } elseif (is_scalar($wpjobportal_value)) {
                $wpjobportal_text = (string) $wpjobportal_value;
            } else {
                continue;
            }
            $wpjobportal_text = trim(html_entity_decode($wpjobportal_text, ENT_QUOTES, 'UTF-8'));
            $wpjobportal_label = trim(html_entity_decode($wpjobportal_label, ENT_QUOTES, 'UTF-8'));
            if ($wpjobportal_text === '') {
                continue;
            }
            if ($wpjobportal_key === 'job_applicant_name' || $wpjobportal_key === 'job_fullname') {
                $wpjobportal_out['first'] = $wpjobportal_out['first'] === '' ? $wpjobportal_text : $wpjobportal_out['first'];
            } elseif (($wpjobportal_key === 'job_email' || strpos($wpjobportal_key, 'email_') === 0) && $wpjobportal_out['email'] === '' && is_email($wpjobportal_text)) {
                $wpjobportal_out['email'] = $wpjobportal_text;
            } elseif (($wpjobportal_key === 'job_phone' || strpos($wpjobportal_key, 'phone_') === 0) && $wpjobportal_out['phone'] === '') {
                $wpjobportal_out['phone'] = $wpjobportal_text;
            } elseif (preg_match('/^(text|textarea|checkbox|radio|select|email|phone)_/', $wpjobportal_key)) { // any other answer, with its label
                $wpjobportal_out['message'][] = ($wpjobportal_label !== '' ? $wpjobportal_label . ': ' : '') . $wpjobportal_text;
            }
        }
        if ($wpjobportal_out['first'] === '') {
            $wpjobportal_out['first'] = $wpjobportal_out['email'];
        }
        return $wpjobportal_out;
    }

    /** What the job post has that WP Job Portal has no field for, as a list under the description. */
    private function extraDescription($wpjobportal_post) {
        $wpjobportal_items = array();
        if ($this->source['id'] === 4) { // the job's other fields, as the site shows them; fields switched off there stay out
            $wpjobportal_html = '';
            $wpjobportal_blocks = array('position_responsibilities', 'position_qualifications', 'position_skills', 'position_experienceRequirements',
                'position_educationRequirements', 'position_job_benefits', 'position_custom_text_1', 'position_custom_text_2', 'position_custom_text_3', 'position_contacts');
            $wpjobportal_lines = array('position_industry', 'position_employment_begining', 'position_employment_duration', 'position_work_hours');
            foreach (array_merge($wpjobportal_lines, $wpjobportal_blocks) as $wpjobportal_key) {
                $wpjobportal_value = $this->meta($wpjobportal_post->ID, $wpjobportal_key);
                $wpjobportal_sort = $this->meta($wpjobportal_post->ID, 'sort-' . $wpjobportal_key);
                if (!is_string($wpjobportal_value) || trim(wp_strip_all_tags($wpjobportal_value)) === '' || (is_string($wpjobportal_sort) && strpos($wpjobportal_sort, 'sort-disabled') !== false)) {
                    continue;
                }
                if (in_array($wpjobportal_key, $wpjobportal_lines, true)) {
                    $wpjobportal_items[] = array($this->fieldLabel($wpjobportal_post->ID, $wpjobportal_key), preg_replace('/\s*\n\s*/', ', ', $wpjobportal_value));
                    continue;
                }
                // Custom text blocks show no heading there unless one was given.
                $wpjobportal_heading = strpos($wpjobportal_key, 'position_custom_text_') === 0 ? $this->meta($wpjobportal_post->ID, $wpjobportal_key . '-custom-title') : $this->fieldLabel($wpjobportal_post->ID, $wpjobportal_key);
                $wpjobportal_html .= "\n" . (is_string($wpjobportal_heading) && $wpjobportal_heading !== '' ? '<h3>' . esc_html($wpjobportal_heading) . "</h3>\n" : '') . wp_kses_post($wpjobportal_value);
            }
            if (empty($wpjobportal_items)) {
                return $wpjobportal_html;
            }
            $wpjobportal_list = "\n<ul>";
            foreach ($wpjobportal_items as $wpjobportal_item) {
                $wpjobportal_list .= "\n<li><strong>" . esc_html($wpjobportal_item[0]) . ':</strong> ' . esc_html($wpjobportal_item[1]) . '</li>';
            }
            return $wpjobportal_list . "\n</ul>" . $wpjobportal_html;
        }
        if ($this->source['id'] === 2) { // job features: jobfeature_<key> = array(label, value) or, in old versions, the value
            foreach ((array) get_post_meta($wpjobportal_post->ID) as $wpjobportal_key => $wpjobportal_values) {
                if (strpos($wpjobportal_key, 'jobfeature_') !== 0 || !isset($wpjobportal_values[0])) {
                    continue;
                }
                $wpjobportal_value = maybe_unserialize($wpjobportal_values[0]);
                $wpjobportal_label = (is_array($wpjobportal_value) && isset($wpjobportal_value['label'])) ? $wpjobportal_value['label'] : ucwords(str_replace('_', ' ', substr($wpjobportal_key, 11)));
                $wpjobportal_value = is_array($wpjobportal_value) ? (isset($wpjobportal_value['value']) ? $wpjobportal_value['value'] : '') : $wpjobportal_value;
                if (is_scalar($wpjobportal_value) && trim((string) $wpjobportal_value) !== '' && $wpjobportal_value !== 'empty') {
                    $wpjobportal_items[] = array((string) $wpjobportal_label, (string) $wpjobportal_value);
                }
            }
        } else { // job specifications other than category, type and location
            $wpjobportal_specs = get_option('awsm_jobs_filter');
            foreach (is_array($wpjobportal_specs) ? $wpjobportal_specs : array() as $wpjobportal_spec) {
                if (!is_array($wpjobportal_spec) || empty($wpjobportal_spec['taxonomy']) || in_array($wpjobportal_spec['taxonomy'], array('job-category', 'job-type', 'job-location'), true)) {
                    continue;
                }
                $wpjobportal_names = array_map(array($this, 'termName'), $this->postTerms($wpjobportal_post->ID, (string) $wpjobportal_spec['taxonomy']));
                if (!empty($wpjobportal_names)) {
                    $wpjobportal_items[] = array(isset($wpjobportal_spec['filter']) ? (string) $wpjobportal_spec['filter'] : (string) $wpjobportal_spec['taxonomy'], implode(', ', $wpjobportal_names));
                }
            }
        }
        if (empty($wpjobportal_items)) {
            return '';
        }
        $wpjobportal_html = "\n<ul>";
        foreach ($wpjobportal_items as $wpjobportal_item) {
            $wpjobportal_html .= "\n<li><strong>" . esc_html($wpjobportal_item[0]) . ':</strong> ' . esc_html($wpjobportal_item[1]) . '</li>';
        }
        return $wpjobportal_html . "\n</ul>";
    }

    // ---- writing to WP Job Portal ---------------------------------------------------------------

    private function store($wpjobportal_table, $wpjobportal_data) {
        $wpjobportal_row = WPJOBPORTALincluder::getJSTable($wpjobportal_table);
        if ($wpjobportal_row->bind($wpjobportal_data) && $wpjobportal_row->check() && $wpjobportal_row->store() && (int) $wpjobportal_row->id > 0) {
            return (int) $wpjobportal_row->id;
        }
        return 0;
    }

    private function importCategories() {
        $db = wpjobportal::$_db;
        foreach ((array) $db->get_results("SELECT id, cat_title FROM `" . $db->prefix . "wj_portal_categories`") as $wpjobportal_category) {
            $this->category_ids[$this->model->cleanStringForCompare($wpjobportal_category->cat_title)] = (int) $wpjobportal_category->id;
        }
        $wpjobportal_ordering = (int) $db->get_var("SELECT MAX(ordering) FROM `" . $db->prefix . "wj_portal_categories`");
        $wpjobportal_terms = $this->terms($this->source['category']);
        $wpjobportal_names = array();
        foreach ($wpjobportal_terms as $wpjobportal_term) {
            $wpjobportal_names[$wpjobportal_term->term_id] = $this->termName($wpjobportal_term);
        }
        foreach ($wpjobportal_terms as $wpjobportal_term) {
            $wpjobportal_name = $wpjobportal_names[$wpjobportal_term->term_id];
            $wpjobportal_key = $this->model->cleanStringForCompare($wpjobportal_name);
            if ($wpjobportal_key === '') {
                continue;
            }
            if (isset($this->category_ids[$wpjobportal_key])) {
                $this->counts['category']['skipped']++;
                continue;
            }
            $wpjobportal_parent = '';
            if ($wpjobportal_term->parent && isset($wpjobportal_names[$wpjobportal_term->parent])) {
                $wpjobportal_parent_key = $this->model->cleanStringForCompare($wpjobportal_names[$wpjobportal_term->parent]);
                $wpjobportal_parent = isset($this->category_ids[$wpjobportal_parent_key]) ? $this->category_ids[$wpjobportal_parent_key] : '';
            }
            $wpjobportal_id = $this->store('categories', array(
                'id' => '', 'cat_value' => '', 'cat_title' => $wpjobportal_name, 'alias' => wpjobportal::$_common->stringToAlias($wpjobportal_name),
                'isactive' => '1', 'isdefault' => '0', 'ordering' => ++$wpjobportal_ordering, 'parentid' => $wpjobportal_parent,
            ));
            if ($wpjobportal_id) {
                $this->category_ids[$wpjobportal_key] = $wpjobportal_id;
                $this->counts['category']['imported']++;
            } else {
                $this->counts['category']['failed']++;
            }
        }
    }

    private function loadJobTypeIds() {
        $db = wpjobportal::$_db;
        foreach ((array) $db->get_results("SELECT id, title FROM `" . $db->prefix . "wj_portal_jobtypes`") as $wpjobportal_type) {
            $this->jobtype_ids[$this->model->cleanStringForCompare($wpjobportal_type->title)] = (int) $wpjobportal_type->id;
        }
    }

    private function importJobTypes() {
        $db = wpjobportal::$_db;
        $this->loadJobTypeIds();
        $wpjobportal_ordering = (int) $db->get_var("SELECT MAX(ordering) FROM `" . $db->prefix . "wj_portal_jobtypes`");
        $wpjobportal_colors = array('#3E4095', '#ED3237', '#EC268F', '#A8518A', '#F58634', '#84716B', '#48887B', '#6E4D8B');
        foreach ($this->jobTypeNames() as $wpjobportal_i => $wpjobportal_name) {
            $wpjobportal_key = $this->model->cleanStringForCompare($wpjobportal_name);
            if ($wpjobportal_key === '') {
                continue;
            }
            if (isset($this->jobtype_ids[$wpjobportal_key])) {
                $this->counts['jobtype']['skipped']++;
                continue;
            }
            $wpjobportal_id = $this->store('jobtype', array(
                'id' => '', 'title' => $wpjobportal_name, 'color' => $wpjobportal_colors[$wpjobportal_i % 8], 'alias' => wpjobportal::$_common->stringToAlias($wpjobportal_name),
                'isactive' => '1', 'isdefault' => '0', 'ordering' => ++$wpjobportal_ordering, 'status' => '1',
            ));
            if ($wpjobportal_id) {
                $this->jobtype_ids[$wpjobportal_key] = $wpjobportal_id;
                $this->counts['jobtype']['imported']++;
            } else {
                $this->counts['jobtype']['failed']++;
            }
        }
    }

    /** Tags need the Tags add-on; without it they are counted as not imported. */
    private function importTags() {
        $wpjobportal_terms = $this->terms($this->source['tag']);
        if (!in_array('tag', wpjobportal::$_active_addons)) {
            $this->counts['tag']['failed'] = count($wpjobportal_terms);
            return;
        }
        $db = wpjobportal::$_db;
        foreach ($wpjobportal_terms as $wpjobportal_term) {
            $wpjobportal_name = $this->termName($wpjobportal_term);
            if ($wpjobportal_name === '') {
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
    }

    /** The WP Job Portal company for a job: one per name and owner, made on first use. */
    private function companyId($wpjobportal_post, $wpjobportal_uid) {
        $wpjobportal_company = $this->companyFor($wpjobportal_post);
        $wpjobportal_key = strtolower($wpjobportal_company['name']) . '|' . (int) $wpjobportal_uid;
        if (isset($this->company_ids[$wpjobportal_key])) {
            return $this->company_ids[$wpjobportal_key];
        }
        $db = wpjobportal::$_db;
        $wpjobportal_id = (int) $db->get_var($db->prepare("SELECT id FROM `" . $db->prefix . "wj_portal_companies` WHERE LOWER(name) = %s AND uid = %d ORDER BY id LIMIT 1",
            strtolower($wpjobportal_company['name']), (int) $wpjobportal_uid));
        if ($wpjobportal_id) {
            $this->counts['company']['skipped']++;
            return $this->company_ids[$wpjobportal_key] = $wpjobportal_id;
        }
        $wpjobportal_id = $this->store('company', array(
            'id' => '', 'uid' => (int) $wpjobportal_uid, 'name' => $wpjobportal_company['name'], 'alias' => wpjobportal::$_common->stringToAlias($wpjobportal_company['name']),
            'url' => esc_url_raw($wpjobportal_company['url']), 'contactemail' => '', 'description' => '', 'tagline' => $wpjobportal_company['tagline'],
            'status' => '1', 'created' => $wpjobportal_post->post_date, 'modified' => current_time('mysql'), 'params' => '',
        ));
        if (!$wpjobportal_id) {
            $this->counts['company']['failed']++;
            return $this->company_ids[$wpjobportal_key] = 0;
        }
        $this->counts['company']['imported']++;
        if (is_string($wpjobportal_company['logo']) && $wpjobportal_company['logo'] !== '') {
            // Copied only when it is a file in this site's uploads; the name is kept only when the copy is there.
            $this->model->handleUploadFile(1, $wpjobportal_id, $wpjobportal_company['logo']);
            $wpjobportal_upload = wp_upload_dir();
            $wpjobportal_name = basename($wpjobportal_company['logo']);
            $wpjobportal_copy = $wpjobportal_upload['basedir'] . '/' . wpjobportal::$_config->getConfigurationByConfigName('data_directory') . '/data/employer/comp_' . $wpjobportal_id . '/logo/' . $wpjobportal_name;
            if (is_file($wpjobportal_copy)) {
                $db->update($db->prefix . 'wj_portal_companies', array('logofilename' => $wpjobportal_name, 'logoisfile' => 1), array('id' => $wpjobportal_id));
            }
        }
        return $this->company_ids[$wpjobportal_key] = $wpjobportal_id;
    }

    private function importJobs() {
        $db = wpjobportal::$_db;
        $wpjobportal_days = (int) wpjobportal::$_config->getConfigurationByConfigName('jobexpiry_days_free');
        $wpjobportal_days = $wpjobportal_days > 0 ? $wpjobportal_days : 30;
        $wpjobportal_tags_on = $this->source['tag'] !== '' && in_array('tag', wpjobportal::$_active_addons);
        $wpjobportal_job_model = WPJOBPORTALincluder::getJSModel('job');

        foreach ($this->posts($this->source['job']) as $wpjobportal_post) {
            $wpjobportal_done = $this->importedId($wpjobportal_post->ID, 'jobs');
            if ($wpjobportal_done) {
                $this->job_ids[$wpjobportal_post->ID] = $wpjobportal_done;
                $this->counts['job']['skipped']++;
                continue;
            }
            $wpjobportal_uid = (int) $this->model->getUserIDFromAuthorID($wpjobportal_post->post_author);

            $wpjobportal_category = '';
            foreach ($this->postTerms($wpjobportal_post->ID, $this->source['category']) as $wpjobportal_term) {
                $wpjobportal_key = $this->model->cleanStringForCompare($this->termName($wpjobportal_term));
                if (isset($this->category_ids[$wpjobportal_key])) {
                    $wpjobportal_category = $this->category_ids[$wpjobportal_key];
                    break;
                }
            }
            $wpjobportal_jobtype = '';
            foreach ($this->jobTypeNames($wpjobportal_post) as $wpjobportal_name) {
                $wpjobportal_key = $this->model->cleanStringForCompare($wpjobportal_name);
                if (isset($this->jobtype_ids[$wpjobportal_key])) {
                    $wpjobportal_jobtype = $this->jobtype_ids[$wpjobportal_key];
                    break;
                }
            }
            $wpjobportal_tags = array();
            if ($wpjobportal_tags_on) {
                foreach ($this->postTerms($wpjobportal_post->ID, $this->source['tag']) as $wpjobportal_term) {
                    $wpjobportal_tags[] = $this->termName($wpjobportal_term);
                }
            }

            // Locations: a city we know ("Honolulu", "Honolulu, US", or a city under its country term), or remote.
            $wpjobportal_cities = array();
            $wpjobportal_remote = false;
            $wpjobportal_places = $this->postTerms($wpjobportal_post->ID, $this->source['location']);
            if ($this->source['id'] === 4) {
                list($wpjobportal_cities, $wpjobportal_remote) = $this->jobPostingsPlace($wpjobportal_post);
            }
            foreach ($wpjobportal_places as $wpjobportal_term) {
                $wpjobportal_place = $this->termName($wpjobportal_term);
                if ($this->model->isRemoteText($wpjobportal_place)) {
                    $wpjobportal_remote = true;
                    continue;
                }
                $wpjobportal_city = null;
                if ($wpjobportal_term->parent) {
                    $wpjobportal_parent = get_term((int) $wpjobportal_term->parent);
                    if ($wpjobportal_parent && !is_wp_error($wpjobportal_parent)) {
                        $wpjobportal_city = $this->model->findCityId($wpjobportal_place . ', ' . $this->termName($wpjobportal_parent));
                    }
                }
                if (!$wpjobportal_city) {
                    $wpjobportal_city = $this->model->findCityId($wpjobportal_place);
                }
                if ($wpjobportal_city) {
                    $wpjobportal_cities[(int) $wpjobportal_city] = (int) $wpjobportal_city;
                }
            }

            // Live only when it is live there; drafts and posts waiting for review wait for approval here.
            $wpjobportal_status = in_array($wpjobportal_post->post_status, array('publish', 'expired', 'future'), true) ? 1 : 0;
            $wpjobportal_stop = '';
            if ($this->source['id'] === 3 && $this->meta($wpjobportal_post->ID, 'awsm_set_exp_list') === 'set_listing') {
                $wpjobportal_expiry = $this->meta($wpjobportal_post->ID, 'awsm_job_expiry');
                if (is_string($wpjobportal_expiry) && strtotime($wpjobportal_expiry)) {
                    $wpjobportal_stop = gmdate('Y-m-d 23:59:59', strtotime($wpjobportal_expiry));
                }
            }
            if ($this->source['id'] === 4) {
                $wpjobportal_stop = $this->jobPostingsEnd($wpjobportal_post);
            }
            if ($wpjobportal_stop === '' && $wpjobportal_post->post_status === 'expired') {
                $wpjobportal_stop = $wpjobportal_post->post_modified;
            }
            if ($wpjobportal_stop === '') { // no end date there: open for the usual number of days from now
                $wpjobportal_stop = gmdate('Y-m-d H:i:s', strtotime(date_i18n('Y-m-d H:i:s') . ' +' . $wpjobportal_days . ' days'));
            }

            $wpjobportal_title = $wpjobportal_post->post_title;
            $wpjobportal_description = $wpjobportal_post->post_content;
            $wpjobportal_salary = array('salarytype' => 1);
            if ($this->source['id'] === 4) { // the title and text the site shows are meta; post_title is only the admin's name for it
                $wpjobportal_shown = $this->meta($wpjobportal_post->ID, 'position_title');
                $wpjobportal_title = is_string($wpjobportal_shown) && $wpjobportal_shown !== '' ? $wpjobportal_shown : $wpjobportal_title;
                $wpjobportal_text = $this->meta($wpjobportal_post->ID, 'position_description');
                $wpjobportal_description = (is_string($wpjobportal_text) ? $wpjobportal_text : '') . $wpjobportal_description;
                $wpjobportal_salary = $this->jobPostingsSalary($wpjobportal_post);
            }
            $wpjobportal_id = $this->store('job', array_merge(array(
                'id' => '',
                'uid' => $wpjobportal_uid,
                'companyid' => $this->companyId($wpjobportal_post, $wpjobportal_uid),
                'title' => $wpjobportal_title,
                'alias' => wpjobportal::$_common->stringToAlias($wpjobportal_title),
                'jobcategory' => $wpjobportal_category,
                'jobtype' => $wpjobportal_jobtype,
                'jobstatus' => '1',
                'description' => $wpjobportal_description . $this->extraDescription($wpjobportal_post),
                'city' => implode(',', $wpjobportal_cities),
                'noofjobs' => '1',
                'created' => $wpjobportal_post->post_date,
                'created_by' => (int) $wpjobportal_post->post_author,
                'modified' => $wpjobportal_post->post_modified,
                'hits' => $this->source['id'] === 3 ? (int) $this->meta($wpjobportal_post->ID, 'awsm_views_count') : 0,
                'startpublishing' => $wpjobportal_post->post_date,
                'stoppublishing' => $wpjobportal_stop,
                'status' => $wpjobportal_status,
                'jobid' => $wpjobportal_job_model->getJobId(),
                'workplace_type' => $wpjobportal_remote ? 3 : '',
                'tags' => $wpjobportal_tags ? $this->model->getJobTagsByTitle($wpjobportal_tags) : '',
                'params' => '',
            ), $wpjobportal_salary));
            if (!$wpjobportal_id) {
                $this->counts['job']['failed']++;
                continue;
            }
            if (!empty($wpjobportal_cities)) {
                $wpjobportal_job_model->storeMultiCitiesJob(implode(',', $wpjobportal_cities), $wpjobportal_id);
            }
            update_post_meta($wpjobportal_post->ID, self::IMPORTED_META, $wpjobportal_id);
            $this->job_ids[$wpjobportal_post->ID] = $wpjobportal_id;
            $this->counts['job']['imported']++;
        }
    }

    /** Each application becomes a quick-apply resume (name, e-mail, phone, CV) and an application to its job. */
    private function importApplications() {
        foreach ($this->posts($this->source['application']) as $wpjobportal_post) {
            if ($this->importedId($wpjobportal_post->ID, 'jobapply')) {
                $this->counts['jobapply']['skipped']++;
                continue;
            }
            $wpjobportal_jobid = isset($this->job_ids[$wpjobportal_post->post_parent]) ? $this->job_ids[$wpjobportal_post->post_parent] : 0;
            if (!$wpjobportal_jobid) { // the job is in the trash or did not come over
                $this->counts['jobapply']['failed']++;
                continue;
            }
            // Job Postings writes every application as user 1, so there the applicant is a visitor.
            $wpjobportal_uid = $this->source['id'] === 4 ? 0 : (int) $this->model->getUserIDFromAuthorID($wpjobportal_post->post_author);
            $wpjobportal_a = $this->applicantFor($wpjobportal_post);
            $wpjobportal_name = trim($wpjobportal_a['first'] . ' ' . $wpjobportal_a['last']);
            $wpjobportal_resumeid = $this->store('resume', array(
                'id' => '',
                'uid' => $wpjobportal_uid,
                'first_name' => $wpjobportal_a['first'],
                'last_name' => $wpjobportal_a['last'],
                'email_address' => is_email($wpjobportal_a['email']) ? $wpjobportal_a['email'] : '',
                'cell' => $wpjobportal_a['phone'],
                'alias' => wpjobportal::$_common->stringToAlias($wpjobportal_name !== '' ? $wpjobportal_name : 'applicant'),
                'status' => 1,
                'quick_apply' => 1,
                'created' => $wpjobportal_post->post_date,
                'last_modified' => $wpjobportal_post->post_date,
            ));
            if (!$wpjobportal_resumeid) {
                $this->counts['jobapply']['failed']++;
                continue;
            }
            foreach (array_filter((array) $wpjobportal_a['file'], 'strlen') as $wpjobportal_file) {
                // The model copies only a real file inside the uploads folder (or Job Postings' own folder), of a type
                // WordPress allows, and hides it. Job Postings puts "<time>-<random>-" before the name; that is left off.
                $wpjobportal_filename = basename($wpjobportal_file);
                $wpjobportal_extra = '';
                $wpjobportal_rename = '';
                if ($this->source['id'] === 4) {
                    $wpjobportal_filename = $wpjobportal_rename = sanitize_file_name(preg_replace('/^\d{9,}-[A-Za-z0-9]{12}-(?=.)/', '', $wpjobportal_filename));
                    $wpjobportal_extra = $this->jobPostingsFilesDir();
                }
                $this->model->handleUploadFile(4, $wpjobportal_resumeid, $wpjobportal_file, $wpjobportal_extra, $wpjobportal_rename);
                $wpjobportal_stored = WPJOBPORTAL_Resume_File_Store::path($wpjobportal_resumeid, $wpjobportal_filename);
                if ($wpjobportal_stored !== '') {
                    $wpjobportal_type = wp_check_filetype($wpjobportal_filename);
                    $this->store('resumefile', array(
                        'resumeid' => $wpjobportal_resumeid, 'filename' => $wpjobportal_filename, 'filetype' => (string) $wpjobportal_type['type'],
                        'filesize' => (int) filesize($wpjobportal_stored), 'created' => $wpjobportal_post->post_date,
                    ));
                }
            }
            $wpjobportal_id = $this->store('jobapply', array(
                'id' => '',
                'jobid' => $wpjobportal_jobid,
                'uid' => $wpjobportal_uid,
                'cvid' => $wpjobportal_resumeid,
                'apply_date' => $wpjobportal_post->post_date,
                'action_status' => 1,
                'status' => 1,
                'quick_apply' => 1,
                'apply_message' => implode("\n\n", $wpjobportal_a['message']),
                'params' => '',
            ));
            if (!$wpjobportal_id) {
                $this->counts['jobapply']['failed']++;
                continue;
            }
            update_post_meta($wpjobportal_post->ID, self::IMPORTED_META, $wpjobportal_id);
            $this->counts['jobapply']['imported']++;
        }
    }
}
