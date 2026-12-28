<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALjobapplyModel {
    public $class_prefix = '';
    // Set by applyOnJob() once quick apply has stored its resume; never read from the request.
    private $wpjobportal_server_quick_apply = 0;
    // 2.9.4 (audit J1): set when a job seeker applied with their own resume from the quick apply form.
    private $wpjobportal_answers_on_apply = 0;
    // Why the last application was refused, for the message the applicant sees.
    private $wpjobportal_refusal = '';
    // The theme popup shows the refusal itself; a layout message would resurface on the next page.
    private $wpjobportal_popup_call = false;

    function __construct(){
        if(wpjobportal::$wpjobportal_theme_chk == 1){
            $this->class_prefix = 'wpj-jp';
        }elseif(wpjobportal::$wpjobportal_theme_chk == 2){
            $this->class_prefix = 'jsjb-jh';
        } else {
            $this->class_prefix = 'wjportal';
        }
    }

    function jsGetPrefix(){
        global $wpdb;
        if(is_multisite()) {
            $wpjobportal_prefix = $wpdb->base_prefix;
        }else{
            $wpjobportal_prefix = wpjobportal::$_db->prefix;
        }
        return $wpjobportal_prefix;
    }

    /**
     * The admin Applications list (design 4, the Jobs list's parts): every
     * application across jobs, which 2.7 only showed one job at a time. Chips
     * for the status (action_status; with Recruit Suite the pipeline stage is
     * shown too), a search over every word (candidate, email, resume, job,
     * company), job and company filters, from plain query values.
     *
     * Status changes stay on each job's applicants screen until the status
     * model work (D-1 / W-1) lands; this list reads and links.
     *
     * Leaves its result in wpjobportal::$_data['applicationlist'].
     */
    function getAdminApplicationList() {
        // Security (2.9.2, Patchstack 40801): admin data, only for a user allowed to open the WP Job Portal admin.
        if (!WPJOBPORTALincluder::current_user_can_see_admin()) {
            return;
        }
        $db = wpjobportal::$_db;
        $p = $db->prefix . 'wj_portal_';
        $get = function ($key) {
            return trim((string) WPJOBPORTALrequest::getVar($key, 'get', ''));
        };
        $views = array(
            'all' => '1=1',
            'new' => 'ja.resumeview = 0',
            'inbox' => 'ja.action_status = 1',
            'shortlisted' => 'ja.action_status = 5',
            'hired' => 'ja.action_status = 3',
            'rejected' => 'ja.action_status = 4',
            'spam' => 'ja.action_status = 2',
        );
        $filter = array(
            'view' => isset($views[$get('view')]) ? $get('view') : 'all',
            'q' => $get('q'),
            'job' => absint($get('job')),
            'company' => absint($get('company')),
            'sort' => $get('sort'),
            // Rows per page; empty = the site's default page size.
            'per' => in_array($get('per'), array('10', '20', '50', '100'), true) ? $get('per') : '',
        );
        $sorts = array('applied' => 'ja.apply_date', 'name' => "CONCAT_WS(' ', resume.first_name, resume.last_name)", 'job' => 'job.title', 'stat' => 'ja.action_status', 'rating' => 'ja.rating');
        $parts = explode('|', $filter['sort']);
        $key = isset($sorts[$parts[0]]) ? $parts[0] : 'applied';
        $dir = isset($parts[1]) ? ($parts[1] === '1' ? 'ASC' : 'DESC') : 'DESC';
        $filter['sort'] = $key . '|' . ($dir === 'ASC' ? '1' : '-1');

        $recruit = class_exists('WPJOBPORTAL_Recruit_Pipeline_Service') && in_array('recruitsuite', (array) wpjobportal::$_active_addons, true);
        $from = " FROM `{$p}jobapply` AS ja
            INNER JOIN `{$p}jobs` AS job ON job.id = ja.jobid
            LEFT JOIN `{$p}companies` AS company ON company.id = job.companyid
            LEFT JOIN `{$p}resume` AS resume ON resume.id = ja.cvid";
        $stage_cols = '';
        if ($recruit) {
            $from .= ' LEFT JOIN `' . esc_sql(WPJOBPORTAL_Recruit_Pipeline_Service::application_stages_table()) . '` AS mapping ON mapping.application_id = ja.id'
                . ' LEFT JOIN `' . esc_sql(WPJOBPORTAL_Recruit_Pipeline_Service::stages_table()) . '` AS stage ON stage.id = mapping.stage_id';
            $stage_cols = ', stage.title AS stagetitle, stage.color AS stagecolor';
        }
        $where = array();
        foreach (preg_split('/\s+/', $filter['q'], -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%' . $db->esc_like($word) . '%';
            $where[] = $db->prepare("(CONCAT_WS(' ', resume.first_name, resume.last_name) LIKE %s OR resume.email_address LIKE %s OR resume.application_title LIKE %s OR job.title LIKE %s OR company.name LIKE %s)", $like, $like, $like, $like, $like);
        }
        if ($filter['job']) { $where[] = $db->prepare('ja.jobid = %d', $filter['job']); }
        if ($filter['company']) { $where[] = $db->prepare('job.companyid = %d', $filter['company']); }
        $filters_sql = $where ? ' AND ' . implode(' AND ', $where) : '';
        $view_sql = ' AND ' . $views[$filter['view']];

        $cols = array();
        foreach ($views as $view => $condition) {
            $cols[] = 'SUM(CASE WHEN ' . $condition . ' THEN 1 ELSE 0 END) AS `' . $view . '`';
        }
        $counts = array_map('absint', (array) $db->get_row('SELECT ' . implode(', ', $cols) . " FROM `{$p}jobapply` AS ja INNER JOIN `{$p}jobs` AS job ON job.id = ja.jobid", ARRAY_A));
        $total = absint($db->get_var('SELECT COUNT(ja.id)' . $from . ' WHERE 1=1' . $view_sql . $filters_sql));
        if ($filter['per'] !== '') {
            WPJOBPORTALpagination::setLimit((int) $filter['per']);
        }
        WPJOBPORTALpagination::getPagination($total);
        $rows = (array) $db->get_results(
            "SELECT ja.id, ja.jobid, ja.cvid, ja.uid, ja.apply_date, ja.resumeview, ja.rating, ja.action_status, ja.status AS applystatus, ja.coverletterid, ja.quick_apply,
                job.title AS jobtitle, job.companyid, company.name AS companyname,
                resume.first_name, resume.last_name, resume.email_address, resume.application_title, resume.photo, resume.cell, resume.salaryfixed,
                (SELECT address_city FROM `{$p}resumeaddresses` WHERE resumeid = resume.id ORDER BY id DESC LIMIT 1) AS city" . $stage_cols
            . $from . ' WHERE 1=1' . $view_sql . $filters_sql
            . ' ORDER BY ' . $sorts[$key] . ' ' . $dir . ', ja.id DESC'
            . $db->prepare(' LIMIT %d, %d', WPJOBPORTALpagination::$_offset, WPJOBPORTALpagination::$_limit)
        );
        wpjobportal::$_data['applicationlist'] = array(
            'rows' => $rows, 'total' => $total, 'counts' => $counts, 'filter' => $filter, 'recruit' => $recruit,
            'jobs' => (array) $db->get_results("SELECT DISTINCT job.id, job.title FROM `{$p}jobapply` AS ja INNER JOIN `{$p}jobs` AS job ON job.id = ja.jobid ORDER BY job.title"),
            'companies' => (array) $db->get_results("SELECT DISTINCT company.id, company.name FROM `{$p}jobapply` AS ja INNER JOIN `{$p}jobs` AS job ON job.id = ja.jobid INNER JOIN `{$p}companies` AS company ON company.id = job.companyid ORDER BY company.name"),
        );
    }

    function getAppliedResume() {
        // Security (2.9.2, Patchstack 40801): admin data, only for a user allowed to open the WP Job Portal admin.
        if (!WPJOBPORTALincluder::current_user_can_see_admin()) {
            return;
        }
        //Filters
        $wpjobportal_searchtitle = WPJOBPORTALrequest::getVar('searchtitle');
        $wpjobportal_searchcompany = WPJOBPORTALrequest::getVar('searchcompany');
        $wpjobportal_searchjobcategory = WPJOBPORTALrequest::getVar('searchjobcategory');
        $wpjobportal_searchjobtype = WPJOBPORTALrequest::getVar('searchjobtype');
        $wpjobportal_searchjobstatus = WPJOBPORTALrequest::getVar('searchjobstatus');

        wpjobportal::$_data['filter']['searchtitle'] = $wpjobportal_searchtitle;
        wpjobportal::$_data['filter']['searchcompany'] = $wpjobportal_searchcompany;
        wpjobportal::$_data['filter']['searchjobcategory'] = $wpjobportal_searchjobcategory;
        wpjobportal::$_data['filter']['searchjobtype'] = $wpjobportal_searchjobtype;
        wpjobportal::$_data['filter']['searchjobstatus'] = $wpjobportal_searchjobstatus;

        if ($wpjobportal_searchjobcategory)
            if (is_numeric($wpjobportal_searchjobcategory) == false)
                return false;
        if ($wpjobportal_searchjobtype)
            if (is_numeric($wpjobportal_searchjobtype) == false)
                return false;
        if ($wpjobportal_searchjobstatus)
            if (is_numeric($wpjobportal_searchjobstatus) == false)
                return false;

        $wpjobportal_inquery = "";
        if ($wpjobportal_searchtitle)
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND LOWER(job.title) LIKE LOWER(%s)", wpjobportaldb::like($wpjobportal_searchtitle));
        if ($wpjobportal_searchcompany)
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND LOWER(company.name) LIKE LOWER(%s)", wpjobportaldb::like($wpjobportal_searchcompany));
        if ($wpjobportal_searchjobcategory && is_numeric($wpjobportal_searchjobcategory))
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.jobcategory = %d", $wpjobportal_searchjobcategory);
        if ($wpjobportal_searchjobtype && is_numeric($wpjobportal_searchjobtype))
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.jobtype = %d", $wpjobportal_searchjobtype);
        if ($wpjobportal_searchjobstatus && is_numeric($wpjobportal_searchjobstatus))
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.jobstatus = %d", $wpjobportal_searchjobstatus);

        //Pagination
        $query = "SELECT COUNT(job.id) FROM " . wpjobportal::$_db->prefix . "wj_portal_jobs AS job
        ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
        WHERE job.status <> 0";
        $query.=$wpjobportal_inquery;

        $wpjobportal_total = wpjobportaldb::get_var($query);
        wpjobportal::$_data['total'] = $wpjobportal_total;
        wpjobportal::$_data[1] = WPJOBPORTALpagination::getPagination($wpjobportal_total);

        //Data
        $query = "SELECT job.*, cat.cat_title, jobtype.title AS jobtypetitle, jobstatus.title AS jobstatustitle, company.name AS companyname
                , ( SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE jobid = job.id) AS totalresume
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON job.jobcategory = cat.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON job.jobtype = jobtype.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobstatus` AS jobstatus ON job.jobstatus = jobstatus.id
                WHERE job.status <> 0";
        $query.=$wpjobportal_inquery;
        $query .= " ORDER BY job.created DESC";
        $query .= wpjobportal::$_db->prepare(" LIMIT %d,%d", WPJOBPORTALpagination::$_offset, WPJOBPORTALpagination::$_limit);
        wpjobportal::$_data[0] = wpjobportaldb::get_results($query);
        return;
    }

    function canApplyOnJob($wpjobportal_jobid, $wpjobportal_uid) {
        $wpjobportal_result = $this->checkAlreadyAppliedJob($wpjobportal_jobid, $wpjobportal_uid);

        if($wpjobportal_result){// check credits if user has not already applied on this job
           return true;
        }else{// if already applied on this job return false
            return -1;
        }

    }

    function canAddJobApply($wpjobportal_jobapplyid,$wpjobportal_userid){
        $wpjobportal_result = $this->checkAlreadyAppliedJob($wpjobportal_jobapplyid, $wpjobportal_userid);
       if($wpjobportal_result && in_array('credits', wpjobportal::$_active_addons)){
            $wpjobportal_credits = WPJOBPORTALincluder::getObjectClass('userpackage')->do_action($wpjobportal_userid,'jobapply');
        }
    }

    function getJobAppliedResume($wpjobportal_tab_action, $wpjobportal_jobid, $wpjobportal_uid) {
        if (!is_numeric($wpjobportal_jobid))
            return false;
        if($wpjobportal_uid)
        if (!is_numeric($wpjobportal_uid))
            return false;

        $query = wpjobportal::$_db->prepare("SELECT title FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` WHERE id = %d", $wpjobportal_jobid);
        wpjobportal::$_data['jobtitle'] = wpjobportal::$_db->get_var($query);

        $title = isset(wpjobportal::$_search['search_filter']['title']) ? wpjobportal::$_search['search_filter']['title']: '';

        $wpjobportal_name = isset(wpjobportal::$_search['search_filter']['name']) ? wpjobportal::$_search['search_filter']['name']: '';
        $wpjobportal_nationality = isset(wpjobportal::$_search['search_filter']['nationality']) ? wpjobportal::$_search['search_filter']['nationality']: '';
        $wpjobportal_jobcategory = isset(wpjobportal::$_search['search_filter']['jobcategory']) ? wpjobportal::$_search['search_filter']['jobcategory']: '';
        $wpjobportal_gender = isset(wpjobportal::$_search['search_filter']['gender']) ? wpjobportal::$_search['search_filter']['gender']: '';
        $wpjobportal_jobtype = isset(wpjobportal::$_search['search_filter']['jobtype']) ? wpjobportal::$_search['search_filter']['jobtype']: '';
        $currency = isset(wpjobportal::$_search['search_filter']['currency']) ? wpjobportal::$_search['search_filter']['currency']: '';
        $wpjobportal_jobsalaryrange = isset(wpjobportal::$_search['search_filter']['jobsalaryrange']) ? wpjobportal::$_search['search_filter']['jobsalaryrange']: '';
        $wpjobportal_salarytype = isset(wpjobportal::$_search['search_filter']['salarytype']) ? wpjobportal::$_search['search_filter']['salarytype']: '';
        $wpjobportal_salaryfixed = isset(wpjobportal::$_search['search_filter']['salaryfixed']) ? wpjobportal::$_search['search_filter']['salaryfixed']: '';
        $wpjobportal_salarymin = isset(wpjobportal::$_search['search_filter']['salarymin']) ? wpjobportal::$_search['search_filter']['salarymin']: '';
        $wpjobportal_salarymax = isset(wpjobportal::$_search['search_filter']['salarymax']) ? wpjobportal::$_search['search_filter']['salarymax']: '';
        $heighestfinisheducation = isset(wpjobportal::$_search['search_filter']['heighestfinisheducation']) ? wpjobportal::$_search['search_filter']['heighestfinisheducation']: '';


        $wpjobportal_inquery = "";
        if ($wpjobportal_tab_action !== '' && $wpjobportal_tab_action !== null) {
            if (!is_numeric($wpjobportal_tab_action)) {
                return false;
            }
            $wpjobportal_tab_action = (int) $wpjobportal_tab_action;
            // 0 is the admin list's "All" view: every stage.
            if ($wpjobportal_tab_action !== 0) {
                $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND jobapply.action_status = %d", $wpjobportal_tab_action);
            }
        }
        if ($title) {
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND app.application_title LIKE %s", wpjobportaldb::like($title));
        }
        if ($wpjobportal_name) {
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND LOWER(app.first_name) LIKE LOWER(%s)", wpjobportaldb::like($wpjobportal_name));
        }

        if (is_numeric($wpjobportal_nationality)) {
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND app.nationality = %d", $wpjobportal_nationality);
        }
        if (is_numeric($wpjobportal_gender)) {
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND app.gender = %d", $wpjobportal_gender);
        }
        if (is_numeric($wpjobportal_jobtype)) {
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND app.jobtype = %d", $wpjobportal_jobtype);
        }
        /*
         * Currency, on the job rather than on the resume.
         *
         * This read app.currencyid, a column the resume table does not have -
         * and nor does any other. A job records its currency as the symbol
         * itself while the filter supplies a currency id, so the id is resolved
         * through the currencies table rather than compared against a symbol.
         */
        if (is_numeric($currency)) {
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(
                " AND job.currency = (SELECT symbol FROM `" . wpjobportal::$_db->prefix . "wj_portal_currencies` WHERE id = %d)",
                $currency);
        }
        /*
         * Salary, filtered on the job these applications are for.
         *
         * This replaces a clause that read rangestart/rangeend from
         * `wj_portal_salaryrange` - a table nothing in the product creates -
         * and compared them against a `dsalarystart` alias this query never
         * joins. Both belonged to a data model that is gone. A job carries its
         * own salary now: a type, then either one figure or a band.
         *
         * The rules are the job search's, deliberately, so that picking the
         * same salary on either screen means the same thing:
         *
         *   fixed (2)  the job's figure is exactly the one asked for
         *   range (3)  the job's band sits inside the one asked for
         *
         * Nothing is applied without a type, because a bare minimum would
         * silently exclude every negotiable job.
         */
        if (is_numeric($wpjobportal_salarytype)) {
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.salarytype = %d", $wpjobportal_salarytype);

            if ($wpjobportal_salarytype == WPJOBPORTAL_SALARY_FIXED && is_numeric($wpjobportal_salaryfixed)) {
                $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.salarymax = %d", $wpjobportal_salaryfixed);
            }

            if ($wpjobportal_salarytype == WPJOBPORTAL_SALARY_RANGE) {
                if (is_numeric($wpjobportal_salarymin)) {
                    $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.salarymin >= %d", $wpjobportal_salarymin);
                }
                if (is_numeric($wpjobportal_salarymax)) {
                    $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.salarymax <= %d", $wpjobportal_salarymax);
                }
            }
        }
        // heighestfinisheducation is a column on the job, not on the resume,
        // and the job is already joined here - so this was the right filter
        // pointed at the wrong alias, and every search using it failed.
        if (is_numeric($heighestfinisheducation)) {
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.heighestfinisheducation = %d", $heighestfinisheducation);
        }
        if (is_numeric($wpjobportal_jobcategory)) {
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND app.job_category = %d", $wpjobportal_jobcategory);
        }


        $wpjobportal_restrict_to_legacy_owner = (bool) apply_filters(
            'wpjobportal_job_applied_resume_restrict_legacy_owner',
            !wpjobportal::$_common->wpjp_isadmin(),
            absint($wpjobportal_jobid),
            get_current_user_id()
        );
        if ($wpjobportal_restrict_to_legacy_owner) {
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.uid = %d", $wpjobportal_uid);
        }

        wpjobportal::$_data['filter']['title'] = $title;
        wpjobportal::$_data['filter']['name'] = $wpjobportal_name;
        wpjobportal::$_data['filter']['nationality'] = $wpjobportal_nationality;
        wpjobportal::$_data['filter']['jobcategory'] = $wpjobportal_jobcategory;

        wpjobportal::$_data['filter']['gender'] = $wpjobportal_gender;
        wpjobportal::$_data['filter']['jobtype'] = $wpjobportal_jobtype;
        wpjobportal::$_data['filter']['jobsalaryrange'] = $wpjobportal_jobsalaryrange;
        wpjobportal::$_data['filter']['salarytype'] = $wpjobportal_salarytype;
        wpjobportal::$_data['filter']['salaryfixed'] = $wpjobportal_salaryfixed;
        wpjobportal::$_data['filter']['salarymin'] = $wpjobportal_salarymin;
        wpjobportal::$_data['filter']['salarymax'] = $wpjobportal_salarymax;
        wpjobportal::$_data['filter']['heighestfinisheducation'] = $heighestfinisheducation;


        // $wpjobportal_tab_action is already validated and applied above.
        if(wpjobportal::$_common->wpjp_isadmin()){
            wpjobportal::$_data[4]['jobinfo'] = $this->getJobApp($wpjobportal_jobid);
        }else{
            wpjobportal::$_data[4]['jobinfo'] = $this->getMyJobs($wpjobportal_uid,$wpjobportal_jobid);
            wpjobportal::$wpjobportal_data['fields'] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2);
            wpjobportal::$_data['fields'] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2);
            wpjobportal::$_data['config'] = wpjobportal::$_config->getConfigByFor('job');
        }

        //Pagination
        $query = wpjobportal::$_db->prepare("SELECT COUNT(job.id)
        FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
           , `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
           , `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS app
        WHERE jobapply.jobid = job.id AND jobapply.cvid = app.id AND jobapply.jobid = %d AND jobapply.status = 1 ", $wpjobportal_jobid);
        $query.=$wpjobportal_inquery;
        $wpjobportal_total = wpjobportaldb::get_var($query);
        wpjobportal::$_data['total'] = $wpjobportal_total;

        wpjobportal::$_data[1] = WPJOBPORTALpagination::getPagination($wpjobportal_total);
        $this->sorting();
        // there was an error. the data was showing job category in the resume resume category data
        $query = "SELECT app.uid AS jobseekerid,company.uid AS employerid,jobapply.comments,jobapply.id AS jobapplyid ,job.id,job.uid as userid,cat.cat_title ,jobapply.apply_date, jobapply.resumeview, jobapply.socialprofileid, jobtype.title AS jobtypetitle,app.endfeatureddate,app.isfeaturedresume,app.id AS appid,app.id AS id, app.first_name, app.last_name,app.email_address, app.jobtype,app.gender,job.id AS jobid
                , app.id as resumeid ,job.hits AS jobview,app.last_modified,app.salaryfixed as salary,jobapply.rating,jobtype.color as jobtypecolor
                ,(SELECT address_city FROM `" . wpjobportal::$_db->prefix . "wj_portal_resumeaddresses` WHERE resumeid = app.id ORDER BY created DESC LIMIT 1) AS resumecity ,app.photo AS photo,app.application_title AS applicationtitle
                ,CONCAT(app.alias,'-',app.id) resumealiasid, CONCAT(job.alias,'-',job.id) AS jobaliasid
                ,( Select rinsitute.institute FROM `" . wpjobportal::$_db->prefix . "wj_portal_resumeinstitutes` AS rinsitute Where rinsitute.resumeid = app.id LIMIT 1 ) AS institute
                ,( Select rinsitute.institute_study_area FROM `" . wpjobportal::$_db->prefix . "wj_portal_resumeinstitutes` AS rinsitute Where rinsitute.resumeid = app.id LIMIT 1 ) AS institute_study_area
                ,job.companyid,app.params, jobapply.coverletterid, jobapply.action_status,resum_cat.cat_title AS resume_category,jobapply.apply_message,jobapply.quick_apply,jobapply.params AS apply_params, app.skills
                , job.workplace_type, job.is_urgent
                , app.job_category, app.job_category as jobcategory, app.jobtype, app.salaryfixed
                ";
                $query.=" FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply  ON jobapply.jobid = job.id
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                JOIN `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS app ON app.id = jobapply.cvid
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = job.jobcategory
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS resum_cat ON resum_cat.id = app.job_category
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = app.jobtype
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = (SELECT address_city FROM `" . wpjobportal::$_db->prefix . "wj_portal_resumeaddresses` WHERE resumeid = app.id LIMIT 1)";
            $query .= wpjobportal::$_db->prepare(" WHERE jobapply.jobid = %d AND jobapply.status = 1 ", $wpjobportal_jobid);
        $query.= $wpjobportal_inquery;
        $query .= " ORDER BY " . wpjobportal::$_data['sorting'];
        $query .= wpjobportal::$_db->prepare(" LIMIT %d,%d", WPJOBPORTALpagination::$_offset, WPJOBPORTALpagination::$_limit);
        $wpjobportal_result = wpjobportaldb::get_results($query);
        wpjobportal::$_data[0]['ta'] = $wpjobportal_jobid;
        wpjobportal::$_data[0]['tabaction'] = $wpjobportal_tab_action;
        wpjobportal::$_data[0]['jobid'] = $wpjobportal_jobid;
        $wpjobportal_data = array();
        foreach ($wpjobportal_result AS $d) {
            $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->resumecity);
            if(in_array('coverletter',wpjobportal::$_active_addons)){
                $d->coverletterdata = WPJOBPORTALincluder::getJSModel('coverletter')->getCoverLetterTitleDescFromID($d->coverletterid);
            }
            $wpjobportal_data[] = $d;
        }
        // SCORE MATCHING CODE START
        if(in_array('smartmatching', wpjobportal::$_active_addons)){
            $show_match_score_applied_resume  = wpjobportal::$_config->getConfigurationByConfigName('show_match_score_applied_resume');
            if ((WPJOBPORTALincluder::getObjectClass('user')->isemployer() || current_user_can('manage_options')) && !empty($show_match_score_applied_resume) && !empty($wpjobportal_data)) {
                $wpjobportal_data = WPJOBPORTALincluder::getJSModel('smartmatching')->assignScoreToResumes($wpjobportal_data,$wpjobportal_jobid);
            }
        }
        // SCORE MATCHING CODE END

        // echo '<pre>';
        // foreach ($wpjobportal_data AS $d) {
        //     echo var_dump($d->match_score);
        //     echo '<br>';
        // }
        // exit;

        wpjobportal::$_data[0]['data'] = $wpjobportal_data;
        $query = wpjobportal::$_db->prepare("Select Count(id) from`" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE action_status=1 AND jobid = %d AND status = 1", $wpjobportal_jobid);
        wpjobportal::$_data[0]['inbox'] = wpjobportaldb::get_var($query);


        $query = wpjobportal::$_db->prepare("Select Count(id) from`" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE action_status=2 AND jobid = %d AND status = 1", $wpjobportal_jobid);
        wpjobportal::$_data[0]['spam'] = wpjobportaldb::get_var($query);


        $query = wpjobportal::$_db->prepare("Select Count(id) from`" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE action_status=3 AND jobid = %d AND status = 1", $wpjobportal_jobid);
        wpjobportal::$_data[0]['hired'] = wpjobportaldb::get_var($query);

        $query = wpjobportal::$_db->prepare("Select Count(id) from`" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE jobid = %d AND status = 1 ", $wpjobportal_jobid);
        wpjobportal::$_data[0]['applied'] = wpjobportaldb::get_var($query);

        $query = wpjobportal::$_db->prepare("Select hits from`" . wpjobportal::$_db->prefix . "wj_portal_jobs` WHERE id = %d", $wpjobportal_jobid);
        wpjobportal::$_data[0]['hits'] = wpjobportaldb::get_var($query);


        $query = wpjobportal::$_db->prepare("Select Count(id) from`" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE action_status=4 AND jobid = %d AND status = 1", $wpjobportal_jobid);
        wpjobportal::$_data[0]['reject'] = wpjobportaldb::get_var($query);


        $query = wpjobportal::$_db->prepare("Select Count(id) from`" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE action_status=5 AND jobid = %d AND status = 1", $wpjobportal_jobid);
        wpjobportal::$_data[0]['shortlisted'] = wpjobportaldb::get_var($query);

        $query = wpjobportal::$_db->prepare("Select job.title,jobtype.title AS jobtypetitle,LOWER(jobtype.title) AS jobtypetit, job.workplace_type, job.is_urgent
                    FROM`" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON job.jobtype = jobtype.id
                    WHERE job.id = %d", $wpjobportal_jobid);
        $wpjobportal_job_info = wpjobportaldb::get_row($query);
        if(!empty($wpjobportal_job_info)){ // to handle log error
            wpjobportal::$_data[0]['jobtitle'] = $wpjobportal_job_info->title;
            wpjobportal::$_data[0]['jobtypetitle'] = $wpjobportal_job_info->jobtypetitle;
            wpjobportal::$_data[0]['jobtypetit'] = $wpjobportal_job_info->jobtypetit;
        }

        // wpjobportal::$wpjobportal_data['fields'] = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldsOrderingforSearch(3);// search fields
        wpjobportal::$wpjobportal_data['field'] = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldsOrderingforView(2);

        wpjobportal::$_data['listingfields'] = wpjobportal::$_wpjpfieldordering->getFieldsForListing(3);

        return;
    }

    /**
     * The resume's files as local paths for wp_mail() (D-6).
     *
     * These were built from the uploads *URL*, and wp_mail() attaches only files
     * on disk, so "Email me resume and attachments" sent every email with nothing
     * attached. Missing files and files over the limit are left out, and what was
     * attached or skipped is logged (counts only).
     *
     * @param int    $resumeid
     * @param string $source   Which email, for the log.
     * @return array|string Paths, or '' when there is nothing to attach.
     */
    function getResumeAttachmentPaths($resumeid, $source) {
        $files = WPJOBPORTALincluder::getJSModel('resume')->getResumeFilesByResumeId($resumeid);
        if (empty($files)) {
            return '';
        }
        $upload = wp_upload_dir();
        $dir = trailingslashit($upload['basedir']) . wpjobportal::$_config->getConfigurationByConfigName('data_directory') . '/data/jobseeker/resume_' . absint($resumeid) . '/resume/';
        $max_file = (int) apply_filters('wpjobportal_resume_attachment_max_bytes', 10 * MB_IN_BYTES);
        $max_total = (int) apply_filters('wpjobportal_resume_attachments_max_total_bytes', 20 * MB_IN_BYTES);
        $paths = array();
        $total = 0;
        $missing = 0;
        $too_large = 0;
        foreach ($files as $file) {
            $path = WPJOBPORTAL_Resume_File_Store::path($resumeid, $file->filename); // S-4
            if ((string) $file->filename === '' || $path === '' || !is_readable($path)) {
                $missing++;
                continue;
            }
            $size = (int) filesize($path);
            if ($size > $max_file || $total + $size > $max_total) {
                $too_large++;
                continue;
            }
            $total += $size;
            $paths[basename((string) $file->filename)] = $path; // S-4: sent under its plain name
        }
        if (class_exists('WPJOBPORTAL_Audit_Service')) {
            WPJOBPORTAL_Audit_Service::record('resume_attachments', ($missing || $too_large) ? 'warning' : 'success', array(
                'source' => $source,
                'resume_id' => absint($resumeid),
                'attached' => count($paths),
                'missing' => $missing,
                'too_large' => $too_large,
                'bytes' => $total,
            ));
        }
        return $paths ? $paths : '';
    }

    function getResumeDetail($wpjobportal_themecall=null) {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'get-resume-detail') ) {
            die( 'Security check Failed' );
        }
        /*
         * S-5: this used to print the salary the browser sent, unescaped. The value now
         * comes from the resume itself, after checking the viewer may see it (admin,
         * the resume's owner, or an employer the resume applied to), and everything is
         * escaped. A caller that sends no resume id (older theme code) still gets the
         * posted values, escaped.
         */
        $wpjobportal_rid = absint(WPJOBPORTALrequest::getVar('rid'));
        if ($wpjobportal_rid > 0) {
            if (!$this->canViewResumeDetail($wpjobportal_rid)) {
                return esc_html(__('You are not allowed to view this resume.', 'wp-job-portal'));
            }
            $wpjobportal_salary = (string) wpjobportal::$_db->get_var(wpjobportal::$_db->prepare("SELECT salaryfixed FROM `" . wpjobportal::$_db->prefix . "wj_portal_resume` WHERE id = %d", $wpjobportal_rid));
            // Experience and education also come from the resume itself (same check as the salary).
            $wpjobportal_exprince = wpjobportal::$_common->canShowTotalExp() ? (string) wpjobportal::wpjobportal_getVariableValue(wpjobportal::$_common->getTotalExp($wpjobportal_rid)) : '';
            $wpjobportal_edu = wpjobportal::$_db->get_row(wpjobportal::$_db->prepare("SELECT institute, institute_study_area FROM `" . wpjobportal::$_db->prefix . "wj_portal_resumeinstitutes` WHERE resumeid = %d ORDER BY id ASC LIMIT 1", $wpjobportal_rid));
            $wpjobportal_insitute = $wpjobportal_edu ? (string) $wpjobportal_edu->institute : '';
            $wpjobportal_study = $wpjobportal_edu ? (string) $wpjobportal_edu->institute_study_area : '';
        } else {
            $wpjobportal_salary = sanitize_text_field((string) WPJOBPORTALrequest::getVar('sal'));
            $wpjobportal_exprince = sanitize_text_field((string) WPJOBPORTALrequest::getVar('expe'));
            $wpjobportal_insitute = sanitize_text_field((string) WPJOBPORTALrequest::getVar('institue'));
            $wpjobportal_study = sanitize_text_field((string) WPJOBPORTALrequest::getVar('stud'));
        }
        $available = (int) WPJOBPORTALrequest::getVar('ava');

        if ($available == 1) {
            $res = "Yes";
        } else {
            $res = "No";
        }
        if(null != $wpjobportal_themecall){
            $return['salary']=$wpjobportal_salary;
            $return['exprince']=$wpjobportal_exprince;
            $return['insitute']=$wpjobportal_insitute;
            $return['study']=$wpjobportal_study;
            $return['available']=$available;
            $return['res']=$res;
            return $return;
        }
        $wpjobportal_html = '';
        // The value is the resume's salaryfixed field: shown under that field's own name from
        // Forms & fields ("Desired Salary" by default), not as "Current Salary".
        $wpjobportal_salary_label = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldTitleByFieldAndFieldfor('salaryfixed', 3);
        $wpjobportal_salary_label = ($wpjobportal_salary_label !== null && $wpjobportal_salary_label !== false && $wpjobportal_salary_label !== '') ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_salary_label) : __('Desired Salary', 'wp-job-portal');
        // 2026-11-19 (owner): View details also shows the total experience and the education
        // (institute · study area); before, only the salary was shown although both were sent.
        $wpjobportal_education = implode(' · ', array_filter(array(trim($wpjobportal_insitute), trim($wpjobportal_study)), 'strlen'));
        $wpjobportal_rows = array(array($wpjobportal_salary_label, $wpjobportal_salary));
        if (trim($wpjobportal_exprince) !== '') {
            $wpjobportal_rows[] = array(__('Experience', 'wp-job-portal'), $wpjobportal_exprince);
        }
        if ($wpjobportal_education !== '') {
            $wpjobportal_rows[] = array(__('Education', 'wp-job-portal'), $wpjobportal_education);
        }
        if (wpjobportal::$wpjobportal_theme_chk == 1) {
            $wpjobportal_html.='<img id="close-section" onclick="closeSection()" src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/no.png"/>';
            $wpjobportal_html.='<div class="wpj-jp-applied-resume-cnt wpj-jp-actions-detail-wrp">';
            foreach ($wpjobportal_rows as $wpjobportal_row) {
                $wpjobportal_html.='<div class="wpj-jp-applied-resume-cnt-row">';
                $wpjobportal_html.='<span class="wpj-jp-applied-resume-cnt-tit">' . esc_html($wpjobportal_row[0]) . ': </span><span class="wpj-jp-applied-resume-cnt-val">' . esc_html($wpjobportal_row[1]);
                $wpjobportal_html.='</span></div>';
            }
            $wpjobportal_html.='</div>';
        } else {
            $wpjobportal_html.='<img id="close-section" onclick="closeSection()" src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/no.png"/>';
            $wpjobportal_html.='<div class="wjportal-applied-job-actions-wrp wjportal-job-actions-detail-wrp">';
            foreach ($wpjobportal_rows as $wpjobportal_row) {
                $wpjobportal_html.='<div class="wjportal-job-actions-detail-row">';
                $wpjobportal_html.='<span class="wjportal-job-actions-detail-tit">' . esc_html($wpjobportal_row[0]) . ': </span><span class="wjportal-job-actions-detail-val">' . esc_html($wpjobportal_row[1]);
                $wpjobportal_html.='</span></div>';
            }
            $wpjobportal_html.='</div>';
        }
        return $wpjobportal_html;
    }

    /**
     * S-5: who may see a resume's details from the applicants screens: an admin, the
     * resume's owner, or an employer one of whose jobs the resume applied to.
     * Security (2.9.4, recheck 15 Dec 2026): through a sent application (status 1) only.
     */
    private function canViewResumeDetail($resumeid) {
        if (wpjobportal::$_common->wpjp_isadmin()) {
            return true;
        }
        $uid = (int) WPJOBPORTALincluder::getObjectClass('user')->uid();
        if ($uid < 1) {
            return false;
        }
        $query = wpjobportal::$_db->prepare(
            "SELECT COUNT(resume.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS resume
             LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS apply ON apply.cvid = resume.id AND apply.status = 1
             LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON job.id = apply.jobid
             WHERE resume.id = %d AND (resume.uid = %d OR job.uid = %d)",
            $resumeid, $uid, $uid
        );
        return (int) wpjobportal::$_db->get_var($query) > 0;
    }

    function getApplyNowByJobid() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('js_nonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wp-job-portal-nonce') ) {
            die( 'Security check Failed' );
        }
        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');
        $wpjobportal_themecall = WPJOBPORTALrequest::getVar('themecall');
        // page id from ajax call
        $wpjobportal_pageid_ajax = absint(WPJOBPORTALrequest::getVar('wpjobportal_pageid','',wpjobportal::wpjobportal_getPageid())); // Security: printed into onclick
        $wpjobportal_upakid = WPJOBPORTALrequest::getVar('upkid','',0);
        $wpjobportal_config_array = wpjobportal::$_config->getConfigByFor('jobapply');
        $wpjobportal_user = WPJOBPORTALincluder::getObjectClass('user');
        $wpjobportal_config_array = wpjobportal::$_config->getConfigByFor('jobapply');
        if ($wpjobportal_jobid && is_numeric($wpjobportal_jobid)) {
                // D-8: a closed job's apply window says so instead of offering a form.
                $wpjobportal_refusal = $this->getJobApplyRefusal($wpjobportal_jobid);
                if ($wpjobportal_refusal !== '') {
                    return wp_json_encode(array('title' => esc_html__('Apply Now', 'wp-job-portal'), 'wpjobportal_content' => '<p class="wjportal-job-closed-msg">' . esc_html($wpjobportal_refusal) . '</p>'));
                }

                // redundunt code
                // $query = "SELECT job.title FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job WHERE job.id = " . (int) ($wpjobportal_jobid);
                // $wpjobportal_jobtitle = wpjobportal::$_db->get_var($query);

                # Credit Member Ship Type
                $wpjobportal_visitorcanapply = wpjobportal::$_config->getConfigurationByConfigName('visitor_can_apply_to_job');
                if((in_array('credits', wpjobportal::$_active_addons) && WPJOBPORTALincluder::getObjectClass('user')->isguest() && $wpjobportal_visitorcanapply != 1) || (in_array('credits', wpjobportal::$_active_addons) && !WPJOBPORTALincluder::getObjectClass('user')->isguest())){
                    if(wpjobportal::$_config->getConfigValue('submission_type') == 3){
                        /** 21/02/2019***/
                        //Member ship Show
                        $title = '';
                        $wpjobportal_content = '';
                        $wpjobportal_package = apply_filters('wpjobportal_addons_userpackages_permodule',false,$wpjobportal_upakid,$wpjobportal_user->uid(),'remjobapply');
                        if( !$wpjobportal_package ){
                            $title = esc_html(__('Apply Now Failed', 'wp-job-portal'));
                            $wpjobportal_content = esc_html(__('You do not have package required for job apply', 'wp-job-portal'));
                        }else{
                            if( $wpjobportal_package->expired ){
                                $title = esc_html(__('Apply Now Failed', 'wp-job-portal'));
                                $wpjobportal_content = esc_html(__('You package has expired', 'wp-job-portal'));
                            }
                            //if Department are not unlimited & there is no remaining left
                            if( $wpjobportal_package->jobapply!=-1 && !$wpjobportal_package->remjobapply ){ //-1 = unlimited
                                $title = esc_html(__('Apply Now Failed', 'wp-job-portal'));
                                $wpjobportal_content = esc_html(__('You do not any more job apply available', 'wp-job-portal'));
                            }
                        }
                        // show proper messages
                        if($title != '' && $wpjobportal_content != ''){
                            // $title = wpjobportalphplib::wpJP_safe_encoding($title);
                            // $wpjobportal_content = wpjobportalphplib::wpJP_safe_encoding($wpjobportal_content);

                            $title = mb_convert_encoding($title, 'UTF-8', mb_detect_encoding($title));
                            $wpjobportal_content = mb_convert_encoding($wpjobportal_content, 'UTF-8', mb_detect_encoding($wpjobportal_content));

                            $wpjobportal_array = array('title' => $title, 'wpjobportal_content' => $wpjobportal_content);
                            return wp_json_encode($wpjobportal_array);
                        }

                        $wpjobportal_data['status'] = 1;
                        $wpjobportal_data['userpackageid'] = $wpjobportal_upakid;
                    }
               }

                // die($wpjobportal_user->uid());
                $wpjobportal_result = $this->getJobByid($wpjobportal_jobid);


                if(isset($wpjobportal_result) && !empty($wpjobportal_result)){
                    $wpjobportal_job = $wpjobportal_result[0];
                }else{
                    $title = __("Job Not Found","wp-job-portal");
                  	$wpjobportal_content = __("Job does not exist in the system","wp-job-portal");
                    $wpjobportal_array = array('title' => $title, 'wpjobportal_content' => $wpjobportal_content);
                    return wp_json_encode($wpjobportal_array);
                }
                $title = esc_html(__('Apply Now', 'wp-job-portal'));
                $wpjobportal_content = '';// to handle log error of appending to non exsistent variable content
                $wpjobportal_listing_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingDataForListing(2);// get published fields labals
                if (wpjobportal::$wpjobportal_theme_chk == 1) {
                    /*Pop up detail data For Job(Extra Detail)*/
                    $wpjobportal_content .=  '<div class="wpj-jp-popup-cnt-wrp">';
                    $wpjobportal_content .=  '<i class="fas fa-times wpj-jp-popup-close-icon" data-dismiss="modal"></i>';
                    $wpjobportal_content .=  '<div class="wpj-jp-popup-right">';
                    $wpjobportal_content .=  '<div class="wpj-jp-popup-list">';
                    if($wpjobportal_job->companyid != ''){
                        if ($wpjobportal_job->logofilename != "") {
                            $wpjobportal_wpdir = wp_upload_dir();
                            $wpjobportal_data_directory = wpjobportal::$_config->getConfigurationByConfigName('data_directory');
                            $wpjobportal_path = $wpjobportal_wpdir['baseurl'] . '/' . $wpjobportal_data_directory . '/data/employer/comp_' . $wpjobportal_job->companyid . '/logo/' . $wpjobportal_job->logofilename;
                        } else {
                            $wpjobportal_path = WPJOBPORTALincluder::getJSModel('common')->getDefaultImage('employer');
                        }
                        if(in_array('multicompany', wpjobportal::$_active_addons)){
                            $wpjobportal_mod = "multicompany";
                        }else{
                            $wpjobportal_mod = "company";
                        }
                        $wpjobportal_published_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingData(1);
                        if(isset($wpjobportal_published_fields['logo']) && $wpjobportal_published_fields['logo'] != ''){
                            $wpjobportal_content .= '<div class="wpj-jp-popup-list-logo">';
                            $wpjobportal_content .=     '<a href="'. esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_mod, 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_job->companyid,'wpjobportalpageid'=>$wpjobportal_pageid_ajax))) .'" title="'. esc_attr(__('Company Logo','wp-job-portal')).'">';
                            $wpjobportal_content .=         '<img src="'. esc_url($wpjobportal_path) .'" alt="'.esc_attr(__('Company Logo','wp-job-portal')).'" >';
                            $wpjobportal_content .=     '</a>';
                            $wpjobportal_content .= '</div>';

                        }
                    }

                    $wpjobportal_content .= '<div class="wpj-jp-popup-list-cnt-wrp">';
                    $wpjobportal_content .=     '<div class="wpj-jp-popup-list-cnt">';
                    $wpjobportal_content .=          '<span class="wpj-jp-job-type" style="color:'.esc_attr(WPJOBPORTAL_Color::on_white($wpjobportal_job->jobtypecolor)).'">';
                    $wpjobportal_content .=             wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->jobtypetitle);
                    $wpjobportal_content .=          '</span>';
                    $wpjobportal_content .=     '</div>';
                    $wpjobportal_content .=     '<div class="wpj-jp-popup-list-cnt">';
                    $wpjobportal_content .=         '<a class="wpj-jp-popup-list-comp-tit" href="'. esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_mod, 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_job->companyid,'wpjobportalpageid'=>$wpjobportal_pageid_ajax))).'" title="'.esc_attr(__('Company Name','wp-job-portal')).'">
                                            '.wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->companyname).'
                                        </a>';
                    $wpjobportal_content .=     '</div>';
                    $wpjobportal_content .=     '<div class="wpj-jp-popup-list-cnt">';
                    $wpjobportal_content .=         '<h5 class="wpj-jp-popup-list-tit">
                                            <a href="'.esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'viewjob', 'wpjobportalid'=>$wpjobportal_job->jobaliasid,'wpjobportalpageid'=>$wpjobportal_pageid_ajax))).'" title="'.esc_attr(__('Job Title','wp-job-portal')).'">
                                                '.wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->title).'
                                            </a>
                                        </h5>';
                    $wpjobportal_content .=     '</div>';
                    $wpjobportal_content .=     '<div class="wpj-jp-popup-list-cnt">';
                    $wpjobportal_content .=         '<ul>';
                                            if(isset($wpjobportal_listing_fields['jobcategory'])){
                                                if(isset($wpjobportal_job) && !empty($wpjobportal_job->cat_title)){
                    $wpjobportal_content .=             '<li>';
                    $wpjobportal_content .=                     '<span class="wpj-jp-popup-list-meta-tit">';
                    $wpjobportal_content .=                         wpjobportal::wpjobportal_getVariableValue($wpjobportal_listing_fields['jobcategory']). ':';
                    $wpjobportal_content .=                     '</span>';
                    $wpjobportal_content .=                      wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->cat_title);
                    $wpjobportal_content .=             '</li>';
                                                }
                                            }
                                            // With no figure on file this printed "Salary: - Per Month".
                                            $wpjobportal_salaryview = (string) wpjobportal::$_common->getSalaryRangeView($wpjobportal_job->salarytype, $wpjobportal_job->salarymin, $wpjobportal_job->salarymax,$wpjobportal_job->currency);
                                            if(isset($wpjobportal_listing_fields['jobsalaryrange']) && $wpjobportal_salaryview !== ''){
                        $wpjobportal_content .=             '<li>';
                        $wpjobportal_content .=                  '<span class="wpj-jp-popup-list-meta-tit">';
                        $wpjobportal_content .=                       wpjobportal::wpjobportal_getVariableValue($wpjobportal_listing_fields['jobsalaryrange']). ':';
                        $wpjobportal_content .=                   '</span>';
                                                       $wpjobportal_content .= $wpjobportal_salaryview;
                                                       if($wpjobportal_job->salarytype==3 || $wpjobportal_job->salarytype==2) {
                        $wpjobportal_content .=                      ' - ' .wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->srangetypetitle);
                                                       }
                        $wpjobportal_content .=             '</li>';
                                               }
                    $wpjobportal_content .=             '<li>';
                                            if(isset($wpjobportal_listing_fields['city'])){
                                                    if(isset($wpjobportal_job) && !empty($wpjobportal_job->location)){
                        $wpjobportal_content .=                     '<span class="wpj-jp-popup-list-meta-tit">';
                        $wpjobportal_content .=                         wpjobportal::wpjobportal_getVariableValue($wpjobportal_listing_fields['city']). ':';
                        $wpjobportal_content .=                     '</span>';
                        $wpjobportal_content .=                     wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->location);
                        $wpjobportal_content .=             '</li>';
                                                    }
                                                }
                    $wpjobportal_content .=         '</ul>';
                    $wpjobportal_content .=     '</div>';
                    $wpjobportal_content .= '</div>';
                    $wpjobportal_content .= '</div>'; // end job list
                    $wpjobportal_content .= '</div>'; // right div
                    // Pop up detail data For Job Ends there
                } else {
                    /*Pop up detail data For Job(Extra Detail)*/
                    $wpjobportal_content =  '<div class="wjportal-jobs-list">';
                    $wpjobportal_content .= ' <div class="wjportal-jobs-list-top-wrp">';
                    if(in_array('multicompany', wpjobportal::$_active_addons)){
                        $wpjobportal_mod = "multicompany";
                    }else{
                        $wpjobportal_mod = "company";
                    }
                    if($wpjobportal_job->companyid != ''){
                        $wpjobportal_path = WPJOBPORTALincluder::getJSModel('common')->getDefaultImage('employer');
                        if ($wpjobportal_job->logofilename != "") {
                            $wpjobportal_wpdir = wp_upload_dir();
                            $wpjobportal_data_directory = wpjobportal::$_config->getConfigurationByConfigName('data_directory');
                            $wpjobportal_path = $wpjobportal_wpdir['baseurl'] . '/' . $wpjobportal_data_directory . '/data/employer/comp_' . $wpjobportal_job->companyid . '/logo/' . $wpjobportal_job->logofilename;
                        }
                        if(in_array('multicompany', wpjobportal::$_active_addons)){
                            $wpjobportal_mod = "multicompany";
                        }else{
                            $wpjobportal_mod = "company";
                        }
                        $wpjobportal_published_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingData(1);
                        if(isset($wpjobportal_published_fields['logo']) && $wpjobportal_published_fields['logo'] != ''){
                            $wpjobportal_content .= '<div class="wjportal-jobs-logo">';
                            $wpjobportal_content .=     '<a href="'. esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_mod, 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_job->companyid,'wpjobportalpageid'=>$wpjobportal_pageid_ajax))) .'">';
                            $wpjobportal_content .=         '<img src="'. $wpjobportal_path .'" alt="'.esc_attr(__('Company Logo','wp-job-portal')).'" >';
                            $wpjobportal_content .=     '</a>';
                            $wpjobportal_content .= '</div>';
                        }
                    }
                    $wpjobportal_content .= '<div class="wjportal-jobs-cnt-wrp">';
                    $wpjobportal_content .= '<div class="wjportal-jobs-middle-wrp">';
                    $wpjobportal_content .=     '<div class="wjportal-jobs-data">';
                    if (wpjobportal::$_config->getConfigValue('comp_name')) {
                        $wpjobportal_content .=         '<a class="wjportal-companyname" href="'. esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_mod, 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_job->companyid,'wpjobportalpageid'=>$wpjobportal_pageid_ajax))).'" title="'.esc_attr(__('Company Name','wp-job-portal')).'">'. $wpjobportal_job->companyname.'</a>';
                    }

                    $wpjobportal_content .=     '</div>';
                    $wpjobportal_content .=     '<div class="wjportal-jobs-data">';
                    $wpjobportal_content .=         '<span class="wjportal-job-title">';
                    $wpjobportal_content .=             '<a href="'.esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'viewjob', 'wpjobportalid'=>$wpjobportal_job->jobaliasid,'wpjobportalpageid'=>$wpjobportal_pageid_ajax))).'" title="'.esc_attr(__('Job Title','wp-job-portal')).'">';
                    $wpjobportal_content .=                 $wpjobportal_job->title;
                    $wpjobportal_content .=             '</a>';
                    $wpjobportal_content .=         '</span>';
                    $wpjobportal_content .=     '</div>';
                    $wpjobportal_content .=     '<div class="wjportal-jobs-data">';
                    if(isset($wpjobportal_listing_fields['jobcategory'])){
                        if(isset($wpjobportal_job) && !empty($wpjobportal_job->cat_title)){
                            $wpjobportal_content .= '<span class="wjportal-jobs-data-text wjportal-jobs-data-icon-class-category">
                                            '. wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->cat_title).'
                                        </span>';
                        }
                    }


                    if(isset($wpjobportal_listing_fields['city'])){
                        if(isset($wpjobportal_job) && !empty($wpjobportal_job->location)){
                            $wpjobportal_content .= '<span class="wjportal-jobs-data-text wjportal-jobs-data-icon-class-location">'. WPJOBPORTALincluder::getJSModel('city')->getLocationShortHtml($wpjobportal_job->location).'</span>';
                        }
                    }
                    $wpjobportal_content .=     '</div>';
                    $wpjobportal_content .= '</div>';
                    $wpjobportal_content .= '<div class="wjportal-jobs-right-wrp">';
                    $wpjobportal_content .=     '<div class="wjportal-jobs-info">';
                                        // if ($wpjobportal_print[0] == 1) {
                    $wpjobportal_content .=            '<span class="wjportal-job-type" style="--wpjp-jobtype-color:'.esc_attr(WPJOBPORTAL_Color::on_white($wpjobportal_job->jobtypecolor)).'">';
                    $wpjobportal_content .=                 wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->jobtypetitle);
                    $wpjobportal_content .=             '</span>';
                                        //}
                    $wpjobportal_content .=     '</div>';
                    // An empty salary card is a box with a rate suffix in it.
                    $wpjobportal_salaryview = (string) wpjobportal::$_common->getSalaryRangeView($wpjobportal_job->salarytype, $wpjobportal_job->salarymin, $wpjobportal_job->salarymax,$wpjobportal_job->currency);
                    if(isset($wpjobportal_listing_fields['jobsalaryrange']) && $wpjobportal_salaryview !== ''){
                        $wpjobportal_content .=     '<div class="wjportal-jobs-info">';
                        $wpjobportal_content .=         '<div class="wjportal-jobs-salary">';
                        $wpjobportal_content .=             $wpjobportal_salaryview;
                                                if($wpjobportal_job->salarytype==3 || $wpjobportal_job->salarytype==2) {
                        $wpjobportal_content .=                 '<span class="wjportal-salary-type">'. ' / ' .wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->srangetypetitle).'</span>';
                                                }
                        $wpjobportal_content .=         '</div>';
                        $wpjobportal_content .=     '</div>';
                    }
                    $wpjobportal_content .=     '<div class="wjportal-jobs-info">';
                    $wpjobportal_dateformat =       wpjobportal::$_configuration['date_format'];
                    $wpjobportal_content .=         date_i18n($wpjobportal_dateformat, strtotime($wpjobportal_job->created));
                    $wpjobportal_print =            WPJOBPORTALincluder::getJSModel('job')->checkLinks('jobtype');
                    $wpjobportal_content .=     '</div>';
                    $wpjobportal_content .= '</div>';
                    $wpjobportal_content .= '</div>';
                    $wpjobportal_content .= '</div>';
                    $wpjobportal_content .= '</div>';
                    /*Pop up detail data For Job Ends there*/
                }
                // to handle log errors
                $wpjobportal_text2 = '';
                $wpjobportal_class2 = '';
                $wpjobportal_showlink = true;
                if (wpjobportal::$wpjobportal_theme_chk == 1) {
                    $wpjobportal_content .= '<div class="wpj-jp-popup-left  ">';
                    $wpjobportal_content .=  '<h3 class="wpj-jp-popup-heading">'.$title.'</h3>';
                }
                if (!WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
                    $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
                    $wpjobportal_resumelist = null;
                    $wpjobportal_isjobseeker = WPJOBPORTALincluder::getObjectClass('user')->isjobseeker();
                    $wpjobportal_isemployer = WPJOBPORTALincluder::getObjectClass('user')->isemployer();
                    if (is_numeric($wpjobportal_uid) && $wpjobportal_uid != 0 && $wpjobportal_isjobseeker == true) {
                        $query = wpjobportal::$_db->prepare("SELECT id,application_title,first_name,last_name FROM `" . wpjobportal::$_db->prefix . "wj_portal_resume` WHERE status = 1 AND (quick_apply IS NULL OR quick_apply <> 1) AND uid = %d", $wpjobportal_uid);
                        // code to handle unpublished application_title
                        $wpjobportal_resume_data = wpjobportal::$_db->get_results($query);
                        $wpjobportal_resume_list = array();
                        foreach ($wpjobportal_resume_data as $wpjobportal_single_resume) {
                            $wpjobportal_resume_record = new stdClass();
                            $wpjobportal_resume_record->id = $wpjobportal_single_resume->id;
                            if($wpjobportal_single_resume->application_title != ''){
                                $wpjobportal_resume_record->text = $wpjobportal_single_resume->application_title;
                            }else{
                                $wpjobportal_resume_record->text = $wpjobportal_single_resume->first_name.' '.$wpjobportal_single_resume->last_name;
                            }
                            $wpjobportal_resume_list[] = $wpjobportal_resume_record;
                        }
                        $wpjobportal_resumelist = $wpjobportal_resume_list;
                    }

                    if ($wpjobportal_resumelist != null && $wpjobportal_isjobseeker == true) {
                        $wpjobportal_content .= '<div class="'.esc_attr($this->class_prefix).'-popup-field-wrp">';
                        $wpjobportal_content .= '<div class="'.esc_attr($this->class_prefix).'-popup-field">';
                        $wpjobportal_content .= '<label for="cvid">' . esc_html(__('Apply With Resume', 'wp-job-portal')) . '</label>';
                        $wpjobportal_content .= WPJOBPORTALformfield::select('cvid', $wpjobportal_resumelist, '');
                        $wpjobportal_content .= '</div>';

                        // to add coverletter combo box on popup
                        if(in_array('coverletter', wpjobportal::$_active_addons)){

                            $wpjobportal_cover_letter_list = WPJOBPORTALincluder::getJSModel('coverletter')->getCoverLetterForCombocoverletter($wpjobportal_uid);
                            $wpjobportal_content .= '<div class="'.esc_attr($this->class_prefix).'-popup-field">';
                                $wpjobportal_content .= '<label for="coverletterid">' . esc_html(__('Cover Letter', 'wp-job-portal')) . '</label>';
                            if($wpjobportal_cover_letter_list !='' && !empty($wpjobportal_cover_letter_list)){
                                $wpjobportal_content .= WPJOBPORTALformfield::select('coverletterid', $wpjobportal_cover_letter_list, '');
                            }else{
                                $wpjobportal_content .= esc_html(__('No Cover Letter', 'wp-job-portal'));
                            }
                            $wpjobportal_content .= '</div>';

                        }
                        $wpjobportal_content .= '</div>';
                        if (wpjobportal::$wpjobportal_theme_chk == 1) {
                            if (!isset($wpjobportal_upakid)) {
                                $wpjobportal_upakid = 0;
                            }
                            $wpjobportal_link1 = 'href="#" onclick="jobApply(' . $wpjobportal_jobid . ',' . (int) $wpjobportal_upakid . ','.$wpjobportal_pageid_ajax.',1);"';
                        } else {
                            $wpjobportal_link1 = 'href="#" onclick="jobApply(' . $wpjobportal_jobid . ',' . (int) $wpjobportal_upakid . ','.$wpjobportal_pageid_ajax.');"';
                        }
                        $wpjobportal_link2 = 'href="#" onclick="closePopup();"';
                        $wpjobportal_text1 = esc_html(__('Apply Now', 'wp-job-portal'));
                        $wpjobportal_text2 = '';
                        $wpjobportal_class1 = '';
                        $wpjobportal_class2 = '';
                    } else {
                        $wpjobportal_showlink = false;
                        if ($wpjobportal_isjobseeker == true) {
                            $wpjobportal_content .= '<div class="'.esc_attr($this->class_prefix).'-visitor-msg-wrp">';
                            if (wpjobportal::$wpjobportal_theme_chk == 1) {
                                $wpjobportal_content .= '<span class="'.esc_attr($this->class_prefix).'-visitor-msg">' . esc_html(__('You do not have any resume!', 'wp-job-portal')) . '</span>';
                            } else {
                                $wpjobportal_content .= '<span class="'.esc_attr($this->class_prefix).'-visitor-msg"><img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/not-loggedin.png" />' . esc_html(__('You do not have any resume!', 'wp-job-portal')) . '</span>';
                            }
                            $wpjobportal_content .= '</div>';
                            $wpjobportal_content .= '   <div class="'.esc_attr($this->class_prefix).'-visitor-msg-btn-wrp">
                                                <a class="'.esc_attr($this->class_prefix).'-visitor-msg-btn wpj-jp-visitor-msg-primary-btn" href="'.esc_url(WPJOBPORTAL_Seeker_Start::add_resume_url($wpjobportal_jobid, $wpjobportal_pageid_ajax)).'" class="resumeaddlink">' . esc_html(__('Add Resume', 'wp-job-portal')) . '</a>
                                            </div>';
                        } elseif($wpjobportal_isemployer == true) {
                            $wpjobportal_content .= '<div class="'.esc_attr($this->class_prefix).'-visitor-msg-wrp">';
                            if (wpjobportal::$wpjobportal_theme_chk == 1) {
                                $wpjobportal_content .= '<span class="'.esc_attr($this->class_prefix).'-visitor-msg"><img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/not-loggedin.png" />' . esc_html(__('You are employer, you can not apply to job', 'wp-job-portal')) . '!</span>';
                            }else{
                                $wpjobportal_content .= '<span class="'.esc_attr($this->class_prefix).'-visitor-msg">' . esc_html(__('You are employer, you can not apply to job', 'wp-job-portal')) . '!</span>';
                            }
                            $wpjobportal_content .= '</div>';
                        } else {
                            $wpjobportal_showlink = true;
                            $wpjobportal_content .= '<div class="'.esc_attr($this->class_prefix).'-visitor-msg-wrp">';
                            if (wpjobportal::$wpjobportal_theme_chk == 1) {
                                $wpjobportal_content .= '<span class="'.esc_attr($this->class_prefix).'-visitor-msg">' . esc_html(__('You do not have any role', 'wp-job-portal')) . '!</span>';
                            } else {
                                $wpjobportal_content .= '<span class="'.esc_attr($this->class_prefix).'-visitor-msg"><img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/not-loggedin.png" />' . esc_html(__('You do not have any role', 'wp-job-portal')) . '!</span>';
                            }
                            $wpjobportal_content .= '</div>';
                            $wpjobportal_link1 = 'href="' . esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'common','wpjobportallt'=>'newinwpjobportal', 'wpjobportalid-jobid'=>$wpjobportal_jobid, 'wpjobportalpageid'=>$wpjobportal_pageid_ajax))) . '" target="_blank" ';
                            $wpjobportal_text1 = esc_html(__('Select Role', 'wp-job-portal'));
                            // $wpjobportal_link2 = 'href="#" onclick="closePopup();"';
                            // $wpjobportal_text2 = esc_html(__('Close', 'wp-job-portal'));
                        }
                    }
                } else {
                    $wpjobportal_msgapply = "You are not a logged in member. Please select below option";
                    $wpjobportal_content .= '<div class="'.esc_attr($this->class_prefix).'-visitor-msg-wrp">';
                    if (wpjobportal::$wpjobportal_theme_chk == 1) {
                        $wpjobportal_content .= '<span class="'.esc_attr($this->class_prefix).'-visitor-msg">' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_msgapply) . '</span>';
                    } else {
                        $wpjobportal_content .= '<span class="'.esc_attr($this->class_prefix).'-visitor-msg"><img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/not-loggedin.png" />' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_msgapply) . '</span>';
                    }
                    $wpjobportal_content .= '</div>';
                    $wpjobportal_link1 = 'href="' . wp_nonce_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'action'=>'wpjobportaltask', 'task'=>'jobapplyasvisitor', 'wpjobportalid-jobid'=>$wpjobportal_jobid, 'wpjobportalpageid'=>$wpjobportal_pageid_ajax)),'wpjobportal_job_apply_nonce') . '"';
                    $wpjobportal_thiscpurl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'viewjob', 'wpjobportalid'=>$wpjobportal_jobid, 'wpjobportalpageid'=>$wpjobportal_pageid_ajax));
                    $wpjobportal_thiscpurl = wpjobportalphplib::wpJP_safe_encoding($wpjobportal_thiscpurl);
                    $wpjobportal_link2 = 'href="'.esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'wpjobportal', 'wpjobportallt'=>'login', 'wpjobportalredirecturl'=>$wpjobportal_thiscpurl, 'wpjobportalpageid'=>$wpjobportal_pageid_ajax))).'"';
                    $wpjobportal_text1 = esc_html(__('Apply As Visitor', 'wp-job-portal'));
                    $wpjobportal_text2 = esc_html(__('Login', 'wp-job-portal'));
                    $wpjobportal_class1 = 'login';
                    $wpjobportal_class2 = 'applyvisitor';
                }
                $wpjobportal_jsnext = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job','wpjobportallt'=>'viewjob','wpjobportalid'=>$wpjobportal_jobid,'wpjobportalpageid'=>$wpjobportal_pageid_ajax));
                $wpjobportal_visitor_can_apply_to_job = wpjobportal::$_config->getConfigurationByConfigName('visitor_can_apply_to_job');
                if ($wpjobportal_showlink == true) {
                    $wpjobportal_content .= '   <div class="'.esc_attr($this->class_prefix).'-visitor-msg-btn-wrp">';
                     if($wpjobportal_text2 != ''){
                        $wpjobportal_content .= ' <div class="quickviewbutton">
                                        <a ' . $wpjobportal_link2 . ' class="'.esc_attr($this->class_prefix).'-visitor-msg-btn ' . $wpjobportal_class1 . '" >' . $wpjobportal_text2 . '</a>';
                     }
                    if(WPJOBPORTALincluder::getObjectClass('user')->isguest()){
                        if($wpjobportal_visitor_can_apply_to_job == 1){
                            $wpjobportal_content .= apply_filters('wpjobportal_addons_apply_as_visitor',false,$wpjobportal_link1,$wpjobportal_class2,$wpjobportal_text1);
                        }
                    }else{
                        $wpjobportal_content .= '<a ' . $wpjobportal_link1 . ' class="'.esc_attr($this->class_prefix).'-visitor-msg-btn login' . $wpjobportal_class2 . '" id="apply-now-btn" >' . $wpjobportal_text1 . '</a>';
                    }                    $wpjobportal_content .= ' </div>';
                }
                $wpjobportal_content .= '</div>';
                if (wpjobportal::$wpjobportal_theme_chk == 1) {
                    $wpjobportal_content .= '</div>'; /// end left wrp
                    $wpjobportal_content .= '</div>'; /// end cnt wrp
                }
            } else {
                $title = esc_html(__('No Records Found', 'wp-job-portal'));
                $wpjobportal_content = '<h2>' . esc_html(__('No Records Found', 'wp-job-portal')) . '</h2>';
            }
        $title = mb_convert_encoding($title, 'UTF-8', mb_detect_encoding($title));
        $wpjobportal_content = mb_convert_encoding($wpjobportal_content, 'UTF-8', mb_detect_encoding($wpjobportal_content));
        $wpjobportal_array = array('title' => $title, 'wpjobportal_content' => $wpjobportal_content);
        return wp_json_encode($wpjobportal_array);
    }

    function jobapplyjobmanager(){
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('js_nonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wp-job-portal-nonce') ) {
            die( 'Security check Failed' );
        }
        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');
        $this->wpjobportal_popup_call = true;
        $return_val=$this->jobapply(1);
        if($return_val===1){
            $wpjobportal_msg = '<div id="'.esc_attr($this->class_prefix).'-notification-not-ok"><div id="'.esc_attr($this->class_prefix).'-popup_message">
            <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/unpublish.png"/><spam class="'.esc_attr($this->class_prefix).'-popup_msg_txt">' . esc_html(__("please select a resume first", 'wp-job-portal')) . '</spam><button class="applynow-closebutton" onclick="wpjobportalClosePopup(1);" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div></div>';
        }elseif($return_val === 2) {
            $wpjobportal_msg = '<div id="'.esc_attr($this->class_prefix).'-notification-ok"><div id="'.esc_attr($this->class_prefix).'-popup_message">
            <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/approve.png"/><spam class="'.esc_attr($this->class_prefix).'-popup_msg_txt">' . esc_html(__("You have already applied on this job.", 'wp-job-portal')) . '</spam><button class="applynow-closebutton" onclick="wpjobportalClosePopup(1);" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div></div>';
        }elseif($return_val == WPJOBPORTAL_SAVE_ERROR) {
            $wpjobportal_msg = '<div id="'.esc_attr($this->class_prefix).'-notification-not-ok"><div id="'.esc_attr($this->class_prefix).'-popup_message">
            <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/unpublish.png"/><spam class="'.esc_attr($this->class_prefix).'-popup_msg_txt">' . esc_html(__("Failed while performing this action", 'wp-job-portal')) . '</spam><button class="applynow-closebutton" onclick="wpjobportalClosePopup(1);" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div></div>';
        }elseif($return_val == 3) { //payment
            $wpjobportal_arr = array('wpjobportalme'=>'purchasehistory','wpjobportallt'=>'payjobapply','wpjobportalid'=>$wpjobportal_jobid,'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid());
            $wpjobportal_msg = '<div id="'.esc_attr($this->class_prefix).'-notification-ok"><div id="'.esc_attr($this->class_prefix).'-popup_message">
            <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/approve.png"/><spam class="'.esc_attr($this->class_prefix).'-popup_msg_txt"><a href="'.esc_url(wpjobportal::wpjobportal_makeUrl($wpjobportal_arr)).'">' . esc_html(__("Job has been Pending Due to Payment", 'wp-job-portal')) . '</a></spam><button class="applynow-closebutton" onclick="wpjobportalClosePopup(1);" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div></div>';
        }elseif($return_val === false) {
            $wpjobportal_msg = '<div id="'.esc_attr($this->class_prefix).'-notification-not-ok"><div id="'.esc_attr($this->class_prefix).'-popup_message">
            <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/unpublish.png"/><spam class="'.esc_attr($this->class_prefix).'-popup_msg_txt">' . esc_html($this->wpjobportal_refusal) . '</spam><button class="applynow-closebutton" onclick="wpjobportalClosePopup(1);" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div></div>';
        }elseif($return_val == WPJOBPORTAL_SAVED) {
            $wpjobportal_msg = '<div id="'.esc_attr($this->class_prefix).'-notification-ok"><div id="'.esc_attr($this->class_prefix).'-popup_message">
            <img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/approve.png"/><spam class="'.esc_attr($this->class_prefix).'-popup_msg_txt">' . esc_html(__("Job has been applied", 'wp-job-portal')) . '</spam><button class="applynow-closebutton" onclick="wpjobportalClosePopup(1);" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div></div>';
        }
        return $wpjobportal_msg;
    }

    function jobapply($wpjobportal_themecall=null) {
        // Called straight from the apply popup. The theme popup (jobapplyjobmanager) and
        // the apply form (applyOnJob) pass 1 and have checked their own nonce already.
        if (null === $wpjobportal_themecall) {
            $wpjobportal_nonce = WPJOBPORTALrequest::getVar('js_nonce');
            if (! wp_verify_nonce( $wpjobportal_nonce, 'wp-job-portal-nonce') ) {
                die( 'Security check Failed' );
            }
        }
        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');
        $cvid = WPJOBPORTALrequest::getVar('cvid');
        $coverletterid = WPJOBPORTALrequest::getVar('coverletterid');
        $wpjobportal_upkid = WPJOBPORTALrequest::getVar('upkid');
        // Quick apply is decided here, never by the browser: a posted quick_apply=1 used to
        // skip the screening filters and the already-applied check.
        $quick_apply = $this->wpjobportal_server_quick_apply;
        if ($quick_apply == 1) {
            // the resume quick apply has just stored for this request
            $cvid = wpjobportal::$_data['sanitized_args']['cvid'];
        }
        if (!empty(wpjobportal::$_data['sanitized_args']['coverletterid'])) {
            // the cover letter applyOnJob() has just written with AI
            $coverletterid = wpjobportal::$_data['sanitized_args']['coverletterid'];
        }
        $message = WPJOBPORTALrequest::getVar('message','','');
        $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
        $wpjobportal_user = WPJOBPORTALincluder::getObjectClass('user');
        $wpjobportal_action_status = 1;

        $wpjobportal_refusal = $this->getJobApplyRefusal($wpjobportal_jobid);
        if ($wpjobportal_refusal == '' && is_numeric($cvid) && !$this->canApplyWithResume($cvid, $quick_apply)) {
            $wpjobportal_refusal = __('Failed while performing this action', 'wp-job-portal');
        }
        if ($wpjobportal_refusal == '' && !empty($coverletterid) && !$this->canApplyWithCoverLetter($coverletterid)) {
            $wpjobportal_refusal = __('Failed while performing this action', 'wp-job-portal');
        }
        if ($wpjobportal_refusal != '') {
            return $this->refuseJobApply($wpjobportal_refusal, $wpjobportal_themecall);
        }

        // 2.9.4 (audit F9): a visitor applying with their full resume: the same email on this job once only.
        // (Visitor quick apply checks this in quickApplyOnJob(), before its resume is stored.)
        if ($quick_apply != 1 && is_numeric($cvid) && WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
            $wpjobportal_guest_email = wpjobportaldb::get_var(wpjobportal::$_db->prepare("SELECT email_address FROM `" . wpjobportal::$_db->prefix . "wj_portal_resume` WHERE id = %d", $cvid));
            if ($this->guestAlreadyAppliedByEmail($wpjobportal_jobid, $wpjobportal_guest_email)) {
                return $this->refuseJobApply(__('You have already applied on this job.', 'wp-job-portal'), $wpjobportal_themecall);
            }
        }

        if (! is_numeric($cvid)) {
            if(null !=$wpjobportal_themecall) return 1;
            $wpjobportal_msg = '<div id="notification-not-ok"><label id="popup_message"><img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/unpublish.png"/>' . esc_html(__("please select a resume first", 'wp-job-portal')) . '</label><button class="applynow-closebutton" onclick="closePopup();" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div>';
            return $wpjobportal_msg;
        }
        // spam check ignoreed in case of quick job apply
        if($quick_apply == 0){
            $wpjobportal_isspam = $this->validateJobFilters($wpjobportal_jobid , $cvid);
            if($wpjobportal_isspam === false){
                return WPJOBPORTAL_SAVE_ERROR;
            }elseif($wpjobportal_isspam == 1){
                $wpjobportal_action_status = 2;
            }
        }

        $wpjobportal_data = array();
        $wpjobportal_data['jobid'] = $wpjobportal_jobid;
        $wpjobportal_data['cvid'] = $cvid;
        $wpjobportal_data['coverletterid'] = $coverletterid;
        $wpjobportal_data['uid'] = $wpjobportal_uid;
        $wpjobportal_data['action_status'] = $wpjobportal_action_status;

        // quick apply columns
        $wpjobportal_data['apply_message'] = $message;
        $wpjobportal_data['quick_apply'] = $quick_apply;

        $wpjobportal_data['apply_date'] = gmdate('Y-m-d H:i:s');
        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('jobapply');
        $wpjobportal_result = array();
        if($quick_apply != 1 && !WPJOBPORTALincluder::getObjectClass('user')->isguest()){// if current user is guest ignore the already applied check.(it returns error on missing uid value check)
            $alreadycheck = $this->checkAlreadyAppliedJob($wpjobportal_data['jobid'], $wpjobportal_data['uid']);
            if ($alreadycheck == false) {
                if(null !=$wpjobportal_themecall) return 2;
                $wpjobportal_msg = '<div id="notification-ok"><label id="popup_message"><img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/approve.png"/>' . esc_html(__("You have already applied on this job.", 'wp-job-portal')) . '</label><button class="applynow-closebutton" onclick="closePopup();" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div>';
                return $wpjobportal_msg;
            }
        }
        $return = WPJOBPORTAL_SAVED;
        $wpjobportal_visitor_can_apply_to_job = wpjobportal::$_config->getConfigurationByConfigName('visitor_can_apply_to_job');
        // package system checks need to ignored for visitor job apply
        $wpjobportal_submitType = wpjobportal::$_config->getConfigValue('submission_type'); // was showing as undefined in below cases
        if(WPJOBPORTALincluder::getObjectClass('user')->isguest() &&  $wpjobportal_visitor_can_apply_to_job == 1){
            $wpjobportal_data['status'] = 1;// job apply status 1 in case of visitor apply on job
        }else{
            if(WPJOBPORTAL_Monetisation::usable('credits')){
                if($wpjobportal_submitType == 2){
                    # Perlisting
                    // in case of per listing submission mode
                    $wpjobportal_price_check = WPJOBPORTALincluder::getJSModel('credits')->checkIfPriceDefinedForAction('job_apply');
                    if($wpjobportal_price_check == 1){ // if price is defined then status 3
                        $wpjobportal_data['status'] = 3;
                    }else{ // if price not defined then status set to auto approve configuration
                        $wpjobportal_data['status'] = 1;
                    }
                }elseif ($wpjobportal_submitType == 1) {
                    $wpjobportal_data['status'] = 1;
                }elseif ($wpjobportal_submitType == 3) {
                    if($wpjobportal_uid == '' || $wpjobportal_uid == 0){ // to handle different possible cases
                        $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
                    }
                    // check if there is package defined for current user
                    $wpjobportal_no_package_needed = 0;

                    $wpjobportal_result = WPJOBPORTALincluder::getJSModel('credits')->checkIfPackageDefinedForRole(2); //2 for job seeker
                    if($wpjobportal_result == 0){ // 0 means no package found. so allow the action.
                        $wpjobportal_no_package_needed = 1;
                    }

                    if($wpjobportal_no_package_needed == 0){
                        $wpjobportal_package = WPJOBPORTALincluder::getJSModel('purchasehistory')->getUserPackageById($wpjobportal_upkid,$wpjobportal_uid,'remjobapply');
                        if( !$wpjobportal_package ){
                            return WPJOBPORTAL_SAVE_ERROR;
                        }
                        if( $wpjobportal_package->expired ){
                            return WPJOBPORTAL_SAVE_ERROR;
                        }
                        //if job apply are not unlimited & there is no remaining left
                        if( $wpjobportal_package->jobapply!=-1 && !$wpjobportal_package->remjobapply ){ //-1 = unlimited
                            return WPJOBPORTAL_SAVE_ERROR;
                        }
                        $wpjobportal_data['userpackageid'] = $wpjobportal_upkid;
                    }
                    $wpjobportal_data['status'] = 1;
                }
            }else{
                if(isset($wpjobportal_data) && empty($wpjobportal_data['status'])){
                    $wpjobportal_data['status'] = 1;
                }
            }
        }

        $wpjobportal_data = wpjobportal::wpjobportal_sanitizeData($wpjobportal_data);
        if (!$wpjobportal_row->bind($wpjobportal_data)) {
            $return = WPJOBPORTAL_SAVE_ERROR;
        }
        if (!$wpjobportal_row->store()) {
            $return = WPJOBPORTAL_SAVE_ERROR;
        }
        $wpjobportal_job_apply_id = $wpjobportal_row->id;
        // 2.9.4 (audit J1): applied with their own resume from the quick apply form: the Quick Apply answers go on the application.
        if ($return != WPJOBPORTAL_SAVE_ERROR && $this->wpjobportal_answers_on_apply == 1 && is_numeric($wpjobportal_job_apply_id)) {
            wpjobportal::$_wpjpcustomfield->storeCustomFields(5, $wpjobportal_job_apply_id, WPJOBPORTALrequest::get('post'), 'jobapply');
        }
        // needed for per listing mode redirect
        wpjobportal::$_data['job_apply_id'] = $wpjobportal_job_apply_id;
        // //if($quick_apply == 1){ // package system & apply message ignored in case of quickapply
        //     if ($return != WPJOBPORTAL_SAVE_ERROR) {
        //         $this->sendMail($wpjobportal_jobid,$cvid,$wpjobportal_job_apply_id);
        //         //return $return;
        //     }
        // //}

        if(in_array('credits', wpjobportal::$_active_addons)){
            if($wpjobportal_submitType == 3 &&  WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && $wpjobportal_no_package_needed == 0){
            # Transaction For Job Apply--
                $wpjobportal_trans = WPJOBPORTALincluder::getJSTable('transactionlog');
                $wpjobportal_arr = array();
                $wpjobportal_arr['uid'] = $wpjobportal_uid;
                $wpjobportal_arr['userpackageid'] = $wpjobportal_upkid;
                $wpjobportal_arr['recordid'] = $wpjobportal_row->id;
                $wpjobportal_arr['type'] = 'jobapply';
                $wpjobportal_arr['created'] = current_time('mysql');
                $wpjobportal_arr['status'] = 1;
                $wpjobportal_trans->bind($wpjobportal_arr);
                $wpjobportal_trans->store();
            }
        }

        if ($return != WPJOBPORTAL_SAVE_ERROR) {

            // --- NEW HOOK INTEGRATION START ---
            // Blueprint: wpjobportal_application_submitted & contextual routing
            if ($quick_apply == 1) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- handed unchanged to this action's listeners; the apply form's nonce was checked by the controller.
                do_action('wpjobportal_quick_apply_submitted', $wpjobportal_job_apply_id, $wpjobportal_jobid, $wpjobportal_data, $_FILES);
            } elseif (WPJOBPORTALincluder::getObjectClass('user')->isguest() && $wpjobportal_visitor_can_apply_to_job == 1) {
                do_action('wpjobportal_visitor_application_submitted', $wpjobportal_job_apply_id, $wpjobportal_jobid, $wpjobportal_data);
            } else {
                do_action('wpjobportal_application_submitted', $wpjobportal_job_apply_id, $wpjobportal_jobid);
            }
            // --- NEW HOOK INTEGRATION END ---

            // 2.9.4 (owner, 8 Dec 2026): a visitor never pays (status 1 above), so skip the payment branch for guests -
            // it told them "Make Payment" and skipped the employer's e-mail.
            if($wpjobportal_submitType == 2 && in_array('credits', wpjobportal::$_active_addons) && !WPJOBPORTALincluder::getObjectClass('user')->isguest()){
                if(wpjobportal::$_config->getConfigValue('job_jobapply_price_perlisting') > 0){
                    $wpjobportal_arr = array('wpjobportalme'=>'purchasehistory','wpjobportallt'=>'payjobapply','wpjobportalid'=>$wpjobportal_row->jobid,'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid());
                    $wpjobportal_msg = '<div id="notification-ok"><label id="popup_message"><img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/approve.png"/>' . esc_html(__("Job has been Pending Due to Payment", 'wp-job-portal')) . '</label><a class="wjportal-job-act-btn" href="'. esc_url(wpjobportal::wpjobportal_makeUrl($wpjobportal_arr)).'" title="'. esc_attr(__('Make Payment','wp-job-portal')).'">
                                '. esc_html(__('Make Payment To Apply', 'wp-job-portal')).'
                        </a>
                    </div>';
                    $return = 3;
                }else{
                    $wpjobportal_msg = '<div id="notification-ok"><label id="popup_message"><img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/approve.png"/>' . esc_html(__("Job has been applied", 'wp-job-portal')) . '</label><button class="applynow-closebutton" onclick="closePopup();" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div>';
                    $this->sendMail($wpjobportal_jobid,$cvid,$wpjobportal_job_apply_id);
                }
            }else{
                $wpjobportal_msg = '<div id="notification-ok"><label id="popup_message"><img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/approve.png"/>' . esc_html(__("Job has been applied", 'wp-job-portal')) . '</label><button class="applynow-closebutton" onclick="closePopup();" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div>';
                $this->sendMail($wpjobportal_jobid,$cvid,$wpjobportal_job_apply_id);
            }
            $wpjobportal_uid = wpjobportal::$_common->getUidByObjectId('job', $wpjobportal_row->jobid);
        } else {
            $wpjobportal_msg = '<div id="notification-not-ok"><label id="popup_message"><img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/unpublish.png"/>' . esc_html(__("Failed while performing this action", 'wp-job-portal')) . '</label><button class="applynow-closebutton" onclick="closePopup();" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div>';
        }

        do_action('wpjobportal_after_job_apply_hook',$wpjobportal_data);

        if(null !=$wpjobportal_themecall) return $return;
        return $wpjobportal_msg;
    }

    /**
     * Fill a placeholder that may have nothing to say (no cover letter, no resume data).
     *
     * Empty, it used to leave its line behind: "( )." in older templates, a lone
     * "." in the current ones. Then the block holding only the placeholder (with
     * its strong, brackets or full stop) is removed; any other use becomes ''.
     */
    private function fillOptionalEmailPlaceholder($body, $placeholder, $value) {
        if (strpos((string) $body, $placeholder) === false) {
            return $body;
        }
        $value = (string) $value;
        if (trim(wp_strip_all_tags(str_replace('&nbsp;', ' ', $value))) !== '') {
            return str_replace($placeholder, $value, $body);
        }
        $tag = preg_quote($placeholder, '/');
        $body = preg_replace('/<(div|p)\b[^>]*>\s*(?:<strong\b[^>]*>)?\s*\(?\s*' . $tag . '\s*\)?\s*(?:<\/strong>)?\s*\.?\s*<\/\1>\s*/i', '', $body);
        $body = preg_replace('/\(\s*' . $tag . '\s*\)\s*\.?/', '', $body);
        return str_replace($placeholder, '', $body);
    }

    private function sendMail($wpjobportal_jobid, $wpjobportal_resumeid,$wpjobportal_jobapplyid = '') {
        //this code is not moved into email template model bcz of its high complextiy and low usage

        if ($wpjobportal_jobid)
            if ((is_numeric($wpjobportal_jobid) == false) || ($wpjobportal_jobid == 0) || ($wpjobportal_jobid == ''))
                return false;
        if ($wpjobportal_resumeid)
            if ((is_numeric($wpjobportal_resumeid) == false) || ($wpjobportal_resumeid == 0) || ($wpjobportal_resumeid == ''))
                return false;
        if ($wpjobportal_jobapplyid)
            if ((is_numeric($wpjobportal_jobapplyid) == false) || ($wpjobportal_jobapplyid == 0) || ($wpjobportal_jobapplyid == ''))
                return false;


        $wpjobportal_jobquery = wpjobportal::$_db->prepare("SELECT company.name AS companyname, company.contactemail AS email, job.title, job.sendemail
                        ,TRIM(CONCAT_WS(' ', user.first_name, user.last_name)) AS username, user.uid AS wpuid, user.emailaddress AS useremail
            FROM `".wpjobportal::$_db->prefix."wj_portal_jobs` AS job
            LEFT JOIN `".wpjobportal::$_db->prefix."wj_portal_companies` AS company ON company.id = job.companyid
            LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_users` AS user ON user.id = job.uid
            WHERE job.id = %d", $wpjobportal_jobid);

        $wpjobportal_jobuser = wpjobportaldb::get_row($wpjobportal_jobquery);
        // CONCAT() of an empty or NULL name gave "Dear ," in the emails. The name the
        // employer gave, else their WordPress display name, else the company's name.
        $wpjobportal_employer_name = $wpjobportal_jobuser ? trim((string) $wpjobportal_jobuser->username) : '';
        if ($wpjobportal_employer_name === '' && $wpjobportal_jobuser && !empty($wpjobportal_jobuser->wpuid)) {
            $wpjobportal_wpuser = get_userdata((int) $wpjobportal_jobuser->wpuid);
            $wpjobportal_employer_name = $wpjobportal_wpuser ? trim((string) $wpjobportal_wpuser->display_name) : '';
        }
        if ($wpjobportal_employer_name === '' && $wpjobportal_jobuser) {
            $wpjobportal_employer_name = (string) $wpjobportal_jobuser->companyname;
        }

        $wpjobportal_userquery = wpjobportal::$_db->prepare("SELECT TRIM(CONCAT_WS(' ', first_name, last_name)) AS name, email_address AS email,application_title FROM `".wpjobportal::$_db->prefix."wj_portal_resume`
            WHERE id = %d", $wpjobportal_resumeid);
        $wpjobportal_user = wpjobportaldb::get_row($wpjobportal_userquery);
        $wpjobportal_emailconfig = wpjobportal::$_config->getConfigByFor('email');

//MAIL TO ADMIN ON JOBAPPLY
        $wpjobportal_templatefor = 'jobapply-jobapply';
        $query = wpjobportal::$_db->prepare("SELECT template.* FROM `".wpjobportal::$_db->prefix."wj_portal_emailtemplates` AS template WHERE template.templatefor = %s", $wpjobportal_templatefor);

        $wpjobportal_template = wpjobportaldb::get_row($query);
        $wpjobportal_msgSubject = $wpjobportal_template->subject;
        $wpjobportal_msgBody = $wpjobportal_template->body;

        $ApplicantName = $wpjobportal_user->name;
        $EmployerEmail = $wpjobportal_emailconfig['adminemailaddress'];


        $JobTitle = $wpjobportal_jobuser->title;
        $EmployerName = $wpjobportal_employer_name;

        $Emailtoemployer = $wpjobportal_jobuser->email;
        if ($Emailtoemployer == '') {
            $Emailtoemployer = $wpjobportal_jobuser->useremail;
        }

        $siteTitle = WPJOBPORTALincluder::getJSModel('emailtemplate')->siteTitle();

        $wpjobportal_msgSubject = wpjobportalphplib::wpJP_str_replace('{JOBSEEKER_NAME}', $ApplicantName, $wpjobportal_msgSubject);
        $wpjobportal_msgSubject = wpjobportalphplib::wpJP_str_replace('{EMPLOYER_NAME}', $EmployerName, $wpjobportal_msgSubject);
        $wpjobportal_msgSubject = wpjobportalphplib::wpJP_str_replace('{JOB_TITLE}', $JobTitle, $wpjobportal_msgSubject);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{JOBSEEKER_NAME}', $ApplicantName, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{EMPLOYER_NAME}', $EmployerName, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{JOB_TITLE}', $JobTitle, $wpjobportal_msgBody);

        // fatal error cause setting up string type variable as a array
        // $wpjobportal_msgSubject['{SITETITLE}'] = $siteTitle;
        // $wpjobportal_msgBody['{SITETITLE}'] = $siteTitle;
        // $wpjobportal_msgBody['{EMAIL}'] = $EmployerEmail;
        // $wpjobportal_msgBody['{CURRENT_YEAR}'] = gmdate('Y');

        $wpjobportal_msgSubject = wpjobportalphplib::wpJP_str_replace('{SITETITLE}', $siteTitle, $wpjobportal_msgSubject);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{SITETITLE}', $siteTitle, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{EMAIL}', $EmployerEmail, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{CURRENT_YEAR}', gmdate('Y'), $wpjobportal_msgBody);
        if(in_array('coverletter', wpjobportal::$_active_addons)){
            $wpjobportal_jobquery = wpjobportal::$_db->prepare("SELECT jobapply.coverletterid
            FROM `".wpjobportal::$_db->prefix."wj_portal_jobapply` AS jobapply
            WHERE jobapply.id = %d", $wpjobportal_jobapplyid);
            $coverletterid = wpjobportaldb::get_var($wpjobportal_jobquery);
            $coverletdata = WPJOBPORTALincluder::getJSModel('coverletter')->getCoverLetterTitleDescFromID($coverletterid);
            if(!empty($coverletdata) && isset($coverletdata->description)){
                $wpjobportal_msgBody = $this->fillOptionalEmailPlaceholder($wpjobportal_msgBody, '{COVER_LETTER_DESCRIPTION}', $coverletdata->description);
            }
        }
        // No cover letter (add-on off, or none chosen for this application): drop its line.
        $wpjobportal_msgBody = $this->fillOptionalEmailPlaceholder($wpjobportal_msgBody, '{COVER_LETTER_DESCRIPTION}', '');

        $wpjobportal_emailstatus = WPJOBPORTALincluder::getJSModel('emailtemplatestatus')->getEmailTemplateStatus('jobapply_jobapply');
        $wpjobportal_senderName = $wpjobportal_emailconfig['mailfromname'];
        $wpjobportal_senderEmail = $wpjobportal_emailconfig['mailfromaddress'];
        $wpjobportal_resume_data = $this->prepareResumeDataForEmployer($wpjobportal_resumeid);
        $wpjobportal_msgBody = $this->fillOptionalEmailPlaceholder($wpjobportal_msgBody, '{RESUME_DATA}', $wpjobportal_resume_data);
            $parsed_url_admin = esc_url_raw(admin_url('admin.php?page=wpjobportal_resume&wpjobportallt=viewresume&wpjobportalid='.esc_attr($wpjobportal_resumeid)));
            //$wpjobportal_applied_resume_link_admin = '<br><a href="' . esc_url($parsed_url_admin) . '" target="_blank" >' . esc_html(__('Resume','wp-job-portal')) . '</a>';
            $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{RESUME_LINK}', $parsed_url_admin , $wpjobportal_msgBody);
            $recevierEmail = $EmployerEmail;
            $wpjobportal_subject = $wpjobportal_msgSubject;
            $body = $wpjobportal_msgBody;
        if ($wpjobportal_emailstatus->admin == 1) {
            $attachments = $this->getResumeAttachmentPaths($wpjobportal_resumeid, 'jobapply_admin');
            wpjobportal::$_common->sendEmail($recevierEmail, $wpjobportal_subject, $body, $wpjobportal_senderEmail, $wpjobportal_senderName, $attachments);
        }
    //MAIL TO EMPLOYER
        $wpjobportal_templatefor = 'jobapply-employer';
        $query = wpjobportal::$_db->prepare("SELECT template.* FROM `".wpjobportal::$_db->prefix."wj_portal_emailtemplates` AS template WHERE template.templatefor = %s", $wpjobportal_templatefor);

        $wpjobportal_template = wpjobportaldb::get_row($query);
        $wpjobportal_msgSubject = $wpjobportal_template->subject;
        $wpjobportal_msgBody = $wpjobportal_template->body;

        $ApplicantName = $wpjobportal_user->name;
        $EmployerEmail = $wpjobportal_jobuser->email;
        if ($EmployerEmail == '') {
            $EmployerEmail = $wpjobportal_jobuser->useremail;
        }
        //$EmployerName = $wpjobportal_jobuser->companyname;
        $EmployerName = $wpjobportal_employer_name;
        $JobTitle = $wpjobportal_jobuser->title;
        $siteTitle = WPJOBPORTALincluder::getJSModel('emailtemplate')->siteTitle();
        $wpjobportal_msgSubject = wpjobportalphplib::wpJP_str_replace('{JOBSEEKER_NAME}', $ApplicantName, $wpjobportal_msgSubject);
        $wpjobportal_msgSubject = wpjobportalphplib::wpJP_str_replace('{JOB_TITLE}', $JobTitle, $wpjobportal_msgSubject);
        $wpjobportal_msgSubject = wpjobportalphplib::wpJP_str_replace('{SITETITLE}', $siteTitle, $wpjobportal_msgSubject);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{SITETITLE}', $siteTitle, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{JOBSEEKER_NAME}', $ApplicantName, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{JOB_TITLE}', $JobTitle, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{EMPLOYER_NAME}', $EmployerName, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{EMAIL}', $EmployerEmail, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{CURRENT_YEAR}', gmdate('Y'), $wpjobportal_msgBody);
        if(in_array('coverletter', wpjobportal::$_active_addons)){
            $wpjobportal_jobquery = wpjobportal::$_db->prepare("SELECT jobapply.coverletterid
            FROM `".wpjobportal::$_db->prefix."wj_portal_jobapply` AS jobapply
            WHERE jobapply.id = %d", $wpjobportal_jobapplyid);
            $coverletterid = wpjobportaldb::get_var($wpjobportal_jobquery);
            $coverletdata = WPJOBPORTALincluder::getJSModel('coverletter')->getCoverLetterTitleDescFromID($coverletterid);
            if(!empty($coverletdata) && isset($coverletdata->description)){
                $wpjobportal_msgBody = $this->fillOptionalEmailPlaceholder($wpjobportal_msgBody, '{COVER_LETTER_DESCRIPTION}', $coverletdata->description);
            }
        }
        // No cover letter (add-on off, or none chosen for this application): drop its line.
        $wpjobportal_msgBody = $this->fillOptionalEmailPlaceholder($wpjobportal_msgBody, '{COVER_LETTER_DESCRIPTION}', '');

        //$wpjobportal_msgBody['{EMAIL}'] = $EmployerEmail;
        $wpjobportal_emailconfig = wpjobportal::$_config->getConfigByFor('email');
        $wpjobportal_senderName = $wpjobportal_emailconfig['mailfromname'];
        $wpjobportal_senderEmail = $wpjobportal_emailconfig['mailfromaddress'];
        $wpjobportal_resume_data = $this->prepareResumeDataForEmployer($wpjobportal_resumeid);
        $wpjobportal_msgBody = $this->fillOptionalEmailPlaceholder($wpjobportal_msgBody, '{RESUME_DATA}', $wpjobportal_resume_data);
        $parsed_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'viewresume','wpjobportalid'=>$wpjobportal_resumeid,'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()));

        // to handle job apply action status
        $wpjobportal_jobquery = wpjobportal::$_db->prepare("SELECT jobapply.action_status
            FROM `".wpjobportal::$_db->prefix."wj_portal_jobapply` AS jobapply
            WHERE jobapply.id = %d", $wpjobportal_jobapplyid);
        $wpjobportal_job_apply_action_status = wpjobportaldb::get_var($wpjobportal_jobquery);

        $wpjobportal_applied_resume_status = esc_html(WPJOBPORTAL_Application_Status::employer_label_for($wpjobportal_jobapplyid, $wpjobportal_job_apply_action_status));


        //$wpjobportal_applied_resume_link = '<br><a href="' . esc_url($parsed_url) . '" target="_blank" >' . esc_html(__('Resume','wp-job-portal')) . '</a>';
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{RESUME_LINK}', $parsed_url, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{RESUME_APPLIED_STATUS}', $wpjobportal_applied_resume_status, $wpjobportal_msgBody);
        $recevierEmail = $EmployerEmail;
        $wpjobportal_subject = $wpjobportal_msgSubject;
        $body = $wpjobportal_msgBody;
        if ($wpjobportal_jobuser->sendemail == 1 && $wpjobportal_emailstatus->employer == 1) {
            $attachments = '';
            wpjobportal::$_common->sendEmail($recevierEmail, $wpjobportal_subject, $body, $wpjobportal_senderEmail, $wpjobportal_senderName, $attachments);
        }elseif ($wpjobportal_jobuser->sendemail == 2 && $wpjobportal_emailstatus->employer == 1) {
            // "Email me resume and attachments" (sendemail 2).
            $attachments = $this->getResumeAttachmentPaths($wpjobportal_resumeid, 'jobapply_employer');
            wpjobportal::$_common->sendEmail($recevierEmail, $wpjobportal_subject, $body, $wpjobportal_senderEmail, $wpjobportal_senderName, $attachments);
        }

    // MAIL TO JOB SEEKER
        $wpjobportal_templatefor = 'jobapply-jobseeker';
        $query = wpjobportal::$_db->prepare("SELECT template.* FROM `".wpjobportal::$_db->prefix."wj_portal_emailtemplates` AS template WHERE template.templatefor = %s", $wpjobportal_templatefor);
        $wpjobportal_template = wpjobportaldb::get_row($query);
        $wpjobportal_msgSubject = $wpjobportal_template->subject;
        $wpjobportal_msgBody = $wpjobportal_template->body;

        $wpjobportal_applied_resume_status = '';
        $wpjobportal_jobquery = wpjobportal::$_db->prepare("SELECT jobapply.action_status
            FROM `".wpjobportal::$_db->prefix."wj_portal_jobapply` AS jobapply
            WHERE jobapply.id = %d", $wpjobportal_jobapplyid);
        $wpjobportal_job_apply_action_status = wpjobportaldb::get_var($wpjobportal_jobquery);

        // The candidate's words (W-1): Submitted, In review, ...; never Spam.
        $wpjobportal_applied_resume_status = esc_html(WPJOBPORTAL_Application_Status::public_label_for($wpjobportal_jobapplyid, $wpjobportal_job_apply_action_status));
        $wpjobportal_msgSubject = wpjobportalphplib::wpJP_str_replace('{JOB_TITLE}', $JobTitle, $wpjobportal_msgSubject);
        $wpjobportal_msgSubject = wpjobportalphplib::wpJP_str_replace('{SITETITLE}', $siteTitle, $wpjobportal_msgSubject);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{SITETITLE}', $siteTitle, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{JOBSEEKER_NAME}', $ApplicantName, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{JOB_TITLE}', $JobTitle, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{RESUME_APPLIED_STATUS}', $wpjobportal_applied_resume_status, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{RESUME_TITLE}', $wpjobportal_user->application_title, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{COMPANY_NAME}', $wpjobportal_jobuser->companyname, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{EMAIL}', $wpjobportal_user->email, $wpjobportal_msgBody);
        $wpjobportal_msgBody = wpjobportalphplib::wpJP_str_replace('{CURRENT_YEAR}', gmdate('Y'), $wpjobportal_msgBody);
        $wpjobportal_subject = $wpjobportal_msgSubject;
        $body = $wpjobportal_msgBody;
        $recevierEmail = $wpjobportal_user->email;
        $attachments ='';
        if($wpjobportal_emailstatus->jobseeker == 1){
            wpjobportal::$_common->sendEmail($recevierEmail, $wpjobportal_subject, $body, $wpjobportal_senderEmail, $wpjobportal_senderName, $attachments);
        }
        return true;
    }


    /**
     * Why a job can't take applications right now, or '' when it can: it must exist,
     * be approved, be inside its publishing dates and not be closed to new applicants.
     */
    function getJobApplyRefusal($wpjobportal_jobid) {
        if (!is_numeric($wpjobportal_jobid) || (int) $wpjobportal_jobid < 1) {
            return __('This job is not available.', 'wp-job-portal');
        }
        $query = wpjobportal::$_db->prepare("SELECT job.status, job.jobstatus,
                    (job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE()) AS inwindow
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                WHERE job.id = %d", $wpjobportal_jobid);
        $wpjobportal_job = wpjobportaldb::get_row($query);
        if (!$wpjobportal_job || (int) $wpjobportal_job->status !== 1) {
            return __('This job is not available.', 'wp-job-portal');
        }
        // Closed and On hold, or any status set not to take applications (W-2).
        $wpjobportal_closed = WPJOBPORTALincluder::getJSModel('jobstatus')->getClosedStatusIds();
        if (!$wpjobportal_job->inwindow || in_array((int) $wpjobportal_job->jobstatus, array_map('intval', $wpjobportal_closed), true)) {
            return __('No longer accepting applications', 'wp-job-portal');
        }
        return '';
    }

    // A logged-in user applies with their own resume. A visitor only with the one quick
    // apply stored in this request or the one their session created: every visitor resume
    // has uid 0, so ownership by uid alone would match anybody's.
    private function canApplyWithResume($cvid, $quick_apply) {
        // Quick apply is decided on the server (wpjobportal_server_quick_apply) and
        // its resume id comes from sanitized_args, created in this request.
        if ($quick_apply == 1) {
            return true;
        }
        if (!WPJOBPORTALincluder::getJSModel('resume')->getIfResumeOwner($cvid)) {
            return false;
        }
        if (!WPJOBPORTALincluder::getObjectClass('user')->isguest() || $quick_apply == 1) {
            return true;
        }
        return isset($_SESSION['wp-wpjobportal']['resumeid'])
            && absint($_SESSION['wp-wpjobportal']['resumeid']) === absint($cvid);
    }

    private function canApplyWithCoverLetter($coverletterid) {
        if (!is_numeric($coverletterid) || !in_array('coverletter', wpjobportal::$_active_addons)) {
            return false;
        }
        if (!empty(wpjobportal::$_data['sanitized_args']['coverletterid'])
            && (int) wpjobportal::$_data['sanitized_args']['coverletterid'] === (int) $coverletterid) {
            return true; // written by applyOnJob() in this request
        }
        if (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
            return false;
        }
        return WPJOBPORTALincluder::getJSModel('coverletter')->getIfCoverLetterOwner($coverletterid);
    }

    // The popup gets the message as HTML. The form and the theme popup get false, with
    // the reason kept for their own message: anything else they would read as success.
    private function refuseJobApply($wpjobportal_reason, $wpjobportal_themecall) {
        $this->wpjobportal_refusal = $wpjobportal_reason;
        if (null === $wpjobportal_themecall) {
            return '<div id="notification-not-ok"><label id="popup_message"><img src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/unpublish.png"/>' . esc_html($wpjobportal_reason) . '</label><button class="applynow-closebutton" onclick="closePopup();" ><img src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/images/popupcloseicon.png"/>'.esc_html(__('Close','wp-job-portal')).'</button></div>';
        }
        if (!$this->wpjobportal_popup_call) {
            WPJOBPORTALmessages::setLayoutMessage($wpjobportal_reason, 'error', 'job');
        }
        return false;
    }

    function checkAlreadyAppliedJob($wpjobportal_jobid, $wpjobportal_uid) {
        if (!is_numeric($wpjobportal_jobid))
            return false;
        if (!is_numeric($wpjobportal_uid))
            return false;
        unset($wpjobportal_result);
        $query = wpjobportal::$_db->prepare("SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE jobid = %d AND uid = %d", $wpjobportal_jobid, $wpjobportal_uid);
        $wpjobportal_result = wpjobportal::$_db->get_var($query);
        if ($wpjobportal_result == 0) {
            return true;
        } else {
            return false;
        }
    }

    function checkjobappllystats($wpjobportal_jobid,$wpjobportal_uid){
        if (!is_numeric($wpjobportal_jobid))
            return false;
        if (!is_numeric($wpjobportal_uid))
            return false;
        unset($wpjobportal_result);
        $query = wpjobportal::$_db->prepare("SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE jobid = %d AND uid = %d and status = 3", $wpjobportal_jobid, $wpjobportal_uid);
        $wpjobportal_result = wpjobportal::$_db->get_var($query);
        if ($wpjobportal_result == 0) {
            return true;
        } else {
            return false;
        }
    }

    function getEmailFieldsJobManager(){
        // 2.9.0: the same checks as getEmailFields. resumeid was printed into
        // onclick unquoted, so a crafted link could run script (reported 12 Nov 2026).
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'get-email-fields') ) {
            die( 'Security check Failed' );
        }
        $wpjobportal_email = WPJOBPORTALrequest::getVar('em');
        $wpjobportal_resumeid = WPJOBPORTALrequest::getVar('resumeid');
        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');
        if (!is_numeric($wpjobportal_jobid) || !is_numeric($wpjobportal_resumeid)) {
            return '';
        }
        $wpjobportal_jobid = (int) $wpjobportal_jobid;
        $wpjobportal_resumeid = absint($wpjobportal_resumeid);
        $wpjobportal_job_owner = WPJOBPORTALincluder::getJSModel('job')->getIfJobOwner($wpjobportal_jobid);
        if (!wpjobportal::$_common->wpjp_isadmin() && $wpjobportal_job_owner !== true) {
            return '';
        }
        $wpjobportal_html = '<div class="'.esc_attr($this->class_prefix).'-sendemail-form">
                    <form class="">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="jobseeker">'. esc_html(__('To', 'wp-job-portal')). ':</label>
                                <input type="text" id="jobseeker" class="form-control" value="' . esc_attr($wpjobportal_email) . '" disabled >
                            </div>
                            <div class="form-group">
                                <label for="exampleInputName2">'. esc_html(__('Subject', 'wp-job-portal')). ':</label>
                                <input type="text" id="subject" class="form-control" placeholder="' . esc_html(__('Subject', 'wp-job-portal')) . '">
                            </div>
                            <div class="form-group">
                                <label for="exampleInputName2">'. esc_html(__('Sender Email Address', 'wp-job-portal')). ':</label>
                                <input type="email" id="sender"  class="form-control " placeholder="'. esc_html(__('Sender Email Address', 'wp-job-portal')). '">
                            </div>
                        </div>
                        <div class="col-md-4 '.esc_attr($this->class_prefix).'-ar-se">
                            <div class="form-group">
                                <textarea id="email-body" placeholder="' . esc_html(__('Type here', 'wp-job-portal')) . '" class="form-control note-txt" rows="8"></textarea>
                            </div>
                        </div>
                        <div class="col-md-4 '.esc_attr($this->class_prefix).'-sendemail-btn-wrp">
                            <div class="form-group '.esc_attr($this->class_prefix).'-sendemail-btn-data">
                                <input type="button" class="form-control '.esc_attr($this->class_prefix).'-sendemail-btn" value="' . esc_html(__('Send', 'wp-job-portal')) . '" onclick="sendEmail('.esc_attr(absint($wpjobportal_resumeid)).')">
                                <input type="button" class="form-control '.esc_attr($this->class_prefix).'-sendemail-btn" onclick="closeSection()" value="' . esc_html(__('Cancel', 'wp-job-portal')) . '">
                            </div>
                        </div>
                    </form>
                </div>';
        return $wpjobportal_html;
    }


    private function validateJobFilters($wpjobportal_jobid , $cvid ){

        if( (! is_numeric($wpjobportal_jobid)) || (! is_numeric($cvid)) )
            return false;

        $wpjobportal_isspam = 0;

        $query = wpjobportal::$_db->prepare("SELECT job.raf_gender AS gender, job.raf_location AS location, job.raf_education AS education, job.raf_category AS category, job.raf_experience AS experience
                    FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                    WHERE job.id = %d", $wpjobportal_jobid);
        $wpjobportal_job_filters = wpjobportaldb::get_row($query);
        if($wpjobportal_job_filters){
            $query = wpjobportal::$_db->prepare("SELECT job.educationid,job.jobcategory,job.city
                    FROM `".wpjobportal::$_db->prefix."wj_portal_jobs` AS job
                    WHERE job.id = %d", $wpjobportal_jobid);
            $wpjobportal_job = wpjobportaldb::get_row($query);

            $query = wpjobportal::$_db->prepare("SELECT resume.gender,resume.job_category,address.address_city
                    FROM `".wpjobportal::$_db->prefix."wj_portal_resume` AS resume
                    LEFT JOIN `".wpjobportal::$_db->prefix."wj_portal_resumeaddresses` AS address ON resume.id = address.resumeid
                    WHERE resume.id = %d", $cvid);
            $wpjobportal_resume = wpjobportaldb::get_row($query);

            if($wpjobportal_job_filters->gender == 1){
                if($wpjobportal_job->gender != $wpjobportal_resume->gender)
                    $wpjobportal_isspam = 1;
            }
            if($wpjobportal_job_filters->category == 1){
                if($wpjobportal_job->jobcategory != $wpjobportal_resume->job_category)
                    $wpjobportal_isspam = 1;
            }
            if($wpjobportal_job_filters->education == 1){
                if($wpjobportal_job->educationid != $wpjobportal_resume->heighestfinisheducation)
                    $wpjobportal_isspam = 1;
            }
            if($wpjobportal_job_filters->location == 1){
                $wpjobportal_joblocation = wpjobportalphplib::wpJP_explode(',', $wpjobportal_job->city);
                if(! in_array($wpjobportal_resume->address_city, $wpjobportal_joblocation))
                    $wpjobportal_isspam = 1;
            }
        }

        return $wpjobportal_isspam;
    }


    function getOrdering() {
        $sort = WPJOBPORTALrequest::getVar('sortby', '');
        $this->getListOrdering($sort);
        $this->getListSorting($sort);
    }

    /**
     * 2.9.3 (board 8c): marks the applications of one resume as opened, for the jobs
     * this employer owns. Called when the employer opens the resume.
     *
     * @param int $wpjobportal_resumeid
     * @param int $wpjobportal_employer_uid Portal user id of the employer.
     * @return bool
     */
    function markResumeViewedByEmployer($wpjobportal_resumeid, $wpjobportal_employer_uid) {
        $wpjobportal_resumeid = absint($wpjobportal_resumeid);
        $wpjobportal_employer_uid = absint($wpjobportal_employer_uid);
        if ($wpjobportal_resumeid < 1 || $wpjobportal_employer_uid < 1) {
            return false;
        }
        $query = wpjobportal::$_db->prepare("UPDATE `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
                 JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON job.id = jobapply.jobid
                 SET jobapply.resumeview = 1
                 WHERE jobapply.cvid = %d AND job.uid = %d AND jobapply.resumeview = 0", $wpjobportal_resumeid, $wpjobportal_employer_uid);
        return wpjobportaldb::query($query);
    }

    /**
     * 2.9.4: the SELECT of My Applied Jobs (columns and joins, up to "WHERE jobapply.uid = %d"), shared by
     * getMyAppliedJobs() and getMyAppliedJobForPayment() so the pay page card gets exactly the list card's row.
     */
    private function getMyAppliedJobsSelectSql() {
        return "SELECT job.id AS jobid,job.city,job.title,job.noofjobs,job.currency,CONCAT(job.alias,'-',job.id) AS jobaliasid ,CONCAT(company.alias,'-',companyid) AS companyaliasid, job.serverid,job.status,job.endfeatureddate,job.isfeaturedjob,job.startpublishing,job.stoppublishing,job.description,
                 jobapply.action_status AS resumestatus,jobapply.apply_date,
                 company.id AS companyid, company.name AS companyname,company.logofilename,category.cat_title,
                 jobtype.title AS jobtypetitle, jobstatus.title AS jobstatustitle,resume.id AS resumeid,resume.salaryfixed as salary,resume.application_title,job.params,job.created,LOWER(jobtype.title) AS jobtype
                ,jobapply.id AS id,resume.first_name,resume.last_name,job.salarytype,job.salarymin,job.salarymax,jobapply.status AS applystatus,
                salaryrangetype.title AS srangetypetitle,jobtype.color AS jobtypecolor, jobapply.coverletterid
                ,jobapply.apply_message, jobapply.resumeview, job.jobstatus, job.workplace_type,job.is_urgent,job.jobcategory, job.jobtype, job.salaryduration
                 FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
                 JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON job.id = jobapply.jobid
                 JOIN `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS resume ON resume.id = jobapply.cvid
                 ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS category ON category.id = job.jobcategory
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON job.city = city.id
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobstatus` AS jobstatus ON jobstatus.id = job.jobstatus
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                 WHERE jobapply.uid = %d";
    }

    /**
     * 2.9.4 (owner B, 8 Dec 2026): one application of the user that waits for payment (status 3), as a
     * My Applied Jobs row, for the Standard Pay For Apply Job card. Returns null when it is not theirs or is paid.
     */
    function getMyAppliedJobForPayment($wpjobportal_uid, $wpjobportal_jobapplyid) {
        if (!is_numeric($wpjobportal_uid) || !is_numeric($wpjobportal_jobapplyid) || (int) $wpjobportal_uid <= 0) return null;
        $query = wpjobportal::$_db->prepare($this->getMyAppliedJobsSelectSql() . " AND jobapply.id = %d AND jobapply.status = 3 LIMIT 1", $wpjobportal_uid, $wpjobportal_jobapplyid);
        $d = wpjobportaldb::get_row($query);
        if (!$d) return null;
        $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
        if (in_array('coverletter', wpjobportal::$_active_addons)) {
            $d->coverlettertitle = WPJOBPORTALincluder::getJSModel('coverletter')->getCoverLetterTitleFromID($d->coverletterid);
        }
        if (in_array('smartmatching', wpjobportal::$_active_addons)) {
            $show_match_score_job_list = wpjobportal::$_config->getConfigurationByConfigName('show_match_score_job_list');
            if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && !empty($show_match_score_job_list)) {
                $scored = WPJOBPORTALincluder::getJSModel('smartmatching')->assignScoreToJobs(array($d));
                if (!empty($scored) && is_array($scored)) $d = reset($scored);
            }
        }
        return $d;
    }

    function getMyAppliedJobs($wpjobportal_uid) {
        if (!is_numeric($wpjobportal_uid)) return false;

        WPJOBPORTALincluder::getJSModel('job')->sorting();
        $query = "SELECT COUNT(jobapply.id)
                 FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
                 JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON job.id = jobapply.jobid
                 JOIN `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS resume ON resume.id = jobapply.cvid
                 ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS category ON category.id = job.jobcategory
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                 WHERE jobapply.uid = %d";
        $query = wpjobportal::$_db->prepare($query, $wpjobportal_uid);

        /*
         * 2.9.3 (mockup board 8): status tabs with counts. The candidate-facing
         * status of an application can come from Recruit Suite's stage, which
         * SQL cannot see, so each application's key is worked out here with the
         * same rules the status badge uses. A candidate has few applications, so
         * this is one small query. Withdrawn applications and those waiting for
         * payment are counted in All only.
         */
        $wpjobportal_apptab_keys = array('all', 'submitted', 'review', 'interviewing', 'offer', 'hired', 'not_selected');
        $wpjobportal_apptab = sanitize_key((string) WPJOBPORTALrequest::getVar('apptab'));
        if (!in_array($wpjobportal_apptab, $wpjobportal_apptab_keys, true)) {
            $wpjobportal_apptab = 'all';
        }
        $wpjobportal_apptab_counts = array_fill_keys($wpjobportal_apptab_keys, 0);
        $wpjobportal_apptab_ids = array();
        $wpjobportal_apptab_rows = wpjobportaldb::get_results(wpjobportal::$_db->prepare("SELECT jobapply.id, jobapply.action_status, jobapply.status
                 FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
                 JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON job.id = jobapply.jobid
                 JOIN `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS resume ON resume.id = jobapply.cvid
                 ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                 WHERE jobapply.uid = %d", $wpjobportal_uid));
        if (is_array($wpjobportal_apptab_rows)) {
            foreach ($wpjobportal_apptab_rows as $wpjobportal_apptab_row) {
                $wpjobportal_apptab_counts['all']++;
                $wpjobportal_apptab_apply = (int) $wpjobportal_apptab_row->status;
                if ($wpjobportal_apptab_apply === WPJOBPORTAL_Application_Status::APPLY_WITHDRAWN || $wpjobportal_apptab_apply === 3) {
                    continue;
                }
                $wpjobportal_apptab_key = WPJOBPORTAL_Application_Status::public_key($wpjobportal_apptab_row->action_status, WPJOBPORTAL_Application_Status::stage_slug($wpjobportal_apptab_row->id));
                $wpjobportal_apptab_counts[$wpjobportal_apptab_key]++;
                $wpjobportal_apptab_ids[$wpjobportal_apptab_key][] = (int) $wpjobportal_apptab_row->id;
            }
        }
        wpjobportal::$_data['appliedjobs_tabs'] = (object) $wpjobportal_apptab_counts;
        wpjobportal::$_data['appliedjobs_tab'] = $wpjobportal_apptab;
        $wpjobportal_apptab_sql = '';
        if ($wpjobportal_apptab !== 'all') {
            $wpjobportal_apptab_in = isset($wpjobportal_apptab_ids[$wpjobportal_apptab]) ? array_map('absint', $wpjobportal_apptab_ids[$wpjobportal_apptab]) : array();
            // Every value is an integer from absint(), so the list is safe to place in the query.
            $wpjobportal_apptab_sql = empty($wpjobportal_apptab_in) ? ' AND 1 = 0' : ' AND jobapply.id IN (' . implode(',', $wpjobportal_apptab_in) . ')';
        }
        $query .= $wpjobportal_apptab_sql;

        $wpjobportal_total = wpjobportaldb::get_var($query);
        wpjobportal::$_data['total'] = $wpjobportal_total;
        wpjobportal::$_data[1] = WPJOBPORTALpagination::getPagination($wpjobportal_total,'appliedjobs');
        $query = $this->getMyAppliedJobsSelectSql();
        $query = wpjobportal::$_db->prepare($query, $wpjobportal_uid);
        $query .= $wpjobportal_apptab_sql;
        $query.= " ORDER BY " . wpjobportal::$_data['sorting'];
        $query .= wpjobportal::$_db->prepare(" LIMIT %d,%d", WPJOBPORTALpagination::$_offset, WPJOBPORTALpagination::$_limit);
        $wpjobportal_results = wpjobportaldb::get_results($query);
        $wpjobportal_data = array();
        foreach ($wpjobportal_results AS $d) {
            $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
            if(in_array('coverletter', wpjobportal::$_active_addons)){
                $d->coverlettertitle = WPJOBPORTALincluder::getJSModel('coverletter')->getCoverLetterTitleFromID($d->coverletterid);
            }
            $wpjobportal_data[] = $d;
        }
        if(in_array('smartmatching', wpjobportal::$_active_addons)){
            $show_match_score_job_list  = wpjobportal::$_config->getConfigurationByConfigName('show_match_score_job_list');
            if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && !empty($show_match_score_job_list) && !empty($wpjobportal_data)) {
                $wpjobportal_data = WPJOBPORTALincluder::getJSModel('smartmatching')->assignScoreToJobs($wpjobportal_data);
            }
        }

        $wpjobportal_results = $wpjobportal_data;
        $wpjobportal_data = array();
        foreach ($wpjobportal_results AS $d) {
            $wpjobportal_data[] = $d;
        }
        wpjobportal::$_data[0] = $wpjobportal_data;
        wpjobportal::$wpjobportal_data['fields'] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2);
        wpjobportal::$_data['fields'] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2);
        wpjobportal::$_data['config'] = wpjobportal::$_config->getConfigByFor('job');
        return;
    }

    function getListOrdering($sort) {
        switch ($sort) {
          case 'newest':
                wpjobportal::$_ordering = "resumeid DESC";
                wpjobportal::$_sorton = "newest";
                wpjobportal::$_sortorder = "DESC";
                break;
            case 'salary':
                wpjobportal::$_ordering = "app.salaryfixed DESC";
                wpjobportal::$_sorton = "salary";
                wpjobportal::$_sortorder = "DESC";
                break;
            case 'newestdesc':
                wpjobportal::$_ordering = "resumeid DESC";
                wpjobportal::$_sorton = "newest";
                wpjobportal::$_sortorder = "DESC";
                break;
            case 'newestasc':
                wpjobportal::$_ordering = "resumeid ASC";
                wpjobportal::$_sorton = "newest";
                wpjobportal::$_sortorder = "ASC";
                break;
            default: wpjobportal::$_ordering = "job.title DESC";
            break;
        }
        return;
    }

    function getListSorting($sort) {
        wpjobportal::$_sortlinks['title'] = $this->getSortArg("title", $sort);
        wpjobportal::$_sortlinks['category'] = $this->getSortArg("category", $sort);
        wpjobportal::$_sortlinks['jobtype'] = $this->getSortArg("jobtype", $sort);
        wpjobportal::$_sortlinks['jobstatus'] = $this->getSortArg("jobstatus", $sort);
        wpjobportal::$_sortlinks['company'] = $this->getSortArg("company", $sort);
        wpjobportal::$_sortlinks['salary'] = $this->getSortArg("salary", $sort);
        wpjobportal::$_sortlinks['posted'] = $this->getSortArg("posted", $sort);
        wpjobportal::$_sortlinks['newest'] = $this->getSortArg("newest",$sort);
        return;
    }

    function getSortArg($type, $sort) {
        $wpjobportal_mat = array();
        if (wpjobportalphplib::wpJP_preg_match("/(\w+)(asc|desc)/i", $sort, $wpjobportal_mat)) {
            if ($type == $wpjobportal_mat[1]) {
                return ( $wpjobportal_mat[2] == "asc" ) ? "{$type}desc" : "{$type}asc";
            } else {
                return $type . $wpjobportal_mat[2];
            }
        }
        if(WPJOBPORTALrequest::getVar('wpjobportallt')=="jobappliedresume"){
            return "newestasc";
        }else{
        return "iddesc";
        }
    }

    function prepareResumeDataForEmployer($wpjobportal_resumeid) {
        $wpjobportal_send_only_filled_fields = wpjobportal::$_config->getConfigByFor('employer_resume_alert_fields');
        $wpjobportal_show_only_section_that_have_value = wpjobportal::$_config->getConfigByFor('show_only_section_that_have_value');

        WPJOBPORTALincluder::getJSModel('resume')->getResumebyId($wpjobportal_resumeid);
        if(empty(wpjobportal::$_data[0]['personal_section'])){
            return '';;
        }
        $wpjobportal_personalInfo = wpjobportal::$_data[0]['personal_section'];
        $wpjobportal_addresses = wpjobportal::$_data[0]['address_section'];
        $wpjobportal_institutes = wpjobportal::$_data[0]['institute_section'];
        $wpjobportal_employers = wpjobportal::$_data[0]['employer_section'];
        $wpjobportal_languages = wpjobportal::$_data[0]['language_section'];
        $wpjobportal_show_contact_detail =  wpjobportal::$wpjobportal_data['resumecontactdetail'];

        $wpjobportal_userfields = ''; // Ask form Shees
        $wpjobportal_fieldsordering = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(3); // resume fields
        wpjobportal::$_data[2] = array();
        foreach ($wpjobportal_fieldsordering AS $wpjobportal_field) {
            wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field->field] = $wpjobportal_field->fieldtitle;
            wpjobportal::$_data[2][$wpjobportal_field->section][$wpjobportal_field->field] = $wpjobportal_field->published;
        }
        $wpjobportal_fieldsordering = wpjobportal::$_data[2];
        $wpjobportal_resume_sections = WPJOBPORTALincluder::getJSModel('fieldordering')->getPublishedResumeSections();
        // get resume sections and titles by ordering
        $wpjobportal_msgBody = "<table cellpadding='5' style='border-color: #666;' cellspacing='0' border='0' width='100%'>";

        $wpjobportal_temp_body = '';
        $flag = 0;
        if(isset($wpjobportal_fieldsordering[1]))
        foreach ($wpjobportal_fieldsordering[1] as $wpjobportal_field => $wpjobportal_required) {
            switch ($wpjobportal_field) {
                case "section_personal":
                    $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                    $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . $wpjobportal_resume_sections['section_personal'] . "</strong></td></tr>";
                    break;
                case "application_title":
                    $this->getRowForResume(wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_personalInfo->application_title, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                    break;
                case "first_name":
                    $this->getRowForResume(wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_personalInfo->first_name, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                    break;
                case "last_name":
                    $this->getRowForResume(wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_personalInfo->last_name, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                    break;
                case "email_address":
                    if($wpjobportal_show_contact_detail){
                        $this->getRowForResume(wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_personalInfo->email_address, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                    }
                    break;
                case "cell":
                    if($wpjobportal_show_contact_detail){
                        $this->getRowForResume(wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_personalInfo->cell, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                    }
                    break;
                case "gender":
                    // made this code same as resume export. the old code was not correct.
                    $wpjobportal_genderText = __('Does not matter','wp-job-portal');
                    if($wpjobportal_personalInfo->gender == 1){
                        $wpjobportal_genderText = esc_html(__('Male','wp-job-portal'));
                    }elseif($wpjobportal_personalInfo->gender == 2){
                        $wpjobportal_genderText = esc_html(__('Female','wp-job-portal'));
                    }
                    $this->getRowForResume(wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_genderText, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                    break;
                case "nationality":
                    $this->getRowForResume(wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_personalInfo->nationality, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                    break;
                case "category":
                    $this->getRowForResume(wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_personalInfo->categorytitle, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                    break;

                case "salaryfixed":
                    $wpjobportal_salary = $wpjobportal_personalInfo->salaryfixed;
                    $this->getRowForResume(wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_salary, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                    break;

                case "jobtype":
                    $this->getRowForResume(wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_personalInfo->jobtypetitle, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                    break;
                default:
                    $wpjobportal_data = apply_filters('wpjobportal_addons_show_customfields_params',false,$wpjobportal_field,11,$wpjobportal_personalInfo->params);
                    if(!empty($wpjobportal_data)){
                        if($wpjobportal_send_only_filled_fields == 1){
                            if(! empty($wpjobportal_data['value'])){
                                $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                            }
                        }else{
                            if(is_array($wpjobportal_data)){
                                $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                            }
                        }
                    }
                break;
            }
        }
        if($wpjobportal_show_only_section_that_have_value == 1){
            if($flag > 0){
                $wpjobportal_msgBody .= $wpjobportal_temp_body;
            }
        }else{
            $wpjobportal_msgBody .= $wpjobportal_temp_body;
        }

        // to print resume sections according thier ordering in field ordering
        foreach ($wpjobportal_resume_sections as $wpjobportal_section_field => $wpjobportal_section_fieldtitle) { // loop over all the active sections
            switch ($wpjobportal_section_field) {
                case 'section_address':
                    $flag = 0;
                    $wpjobportal_temp_body = '';
                    $wpjobportal_i = 0;
                    $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                    $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . esc_html($wpjobportal_section_fieldtitle) . "</strong></td></tr>";
                    if(isset($wpjobportal_addresses) && is_array($wpjobportal_addresses))
                    foreach ($wpjobportal_addresses as $wpjobportal_address) {
                        $wpjobportal_i++;
                        foreach ($wpjobportal_fieldsordering[2] as $wpjobportal_field => $wpjobportal_required) {
                            switch ($wpjobportal_field) {
                                case "section_address":
                                    if ($wpjobportal_required == 1) {
                                        $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                        $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . esc_html(__('Address','wp-job-portal')) . "-" . $wpjobportal_i . "</strong></td></tr>";
                                    }
                                    break;
                                case "address_city":
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_address->cityname, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;
                                case "address":
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_address->address, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;
                                default:
                                    $wpjobportal_data = apply_filters('wpjobportal_addons_show_customfields_params',false,$wpjobportal_field,11,$wpjobportal_address->params);
                                    if(!empty($wpjobportal_data)){
                                        if($wpjobportal_send_only_filled_fields == 1){
                                            if(! empty($wpjobportal_data['value'])){
                                                $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                                $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                                $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                            }
                                        }else{
                                            $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                            $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                            $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                        }
                                    }
                                    break;
                            }
                        }
                    }

                    if($wpjobportal_show_contact_detail){
                        if($wpjobportal_show_only_section_that_have_value == 1){
                            if($flag > 0){
                                $wpjobportal_msgBody .= $wpjobportal_temp_body;
                            }
                        }else{
                            $wpjobportal_msgBody .= $wpjobportal_temp_body;
                        }
                    }
                break;
                case 'section_education':
                    $flag = 0;
                    $wpjobportal_temp_body = '';

                    $wpjobportal_i = 0;
                    $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                    $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . esc_html($wpjobportal_section_fieldtitle) . "</strong></td></tr>";
                    if(isset($wpjobportal_institutes) && is_array($wpjobportal_institutes))
                    foreach ($wpjobportal_institutes as $wpjobportal_institute) {
                        $wpjobportal_i++;
                        foreach ($wpjobportal_fieldsordering[3] as $wpjobportal_field => $wpjobportal_required) {
                            switch ($wpjobportal_field) {
                                case "section_education":
                                    if ($wpjobportal_required == 1) {
                                        $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                        $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . esc_html(__('Institute','wp-job-portal')) . "-" . $wpjobportal_i . "</strong></td></tr>";
                                    }
                                    break;
                                case "institute":
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_institute->institute, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;
                                    // added the missing fields
                                case "institute_certificate_name":
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_institute->institute_certificate_name, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;

                                case "institute_study_area":
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_institute->institute_study_area, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;

                                case "institute_date_from":
                                    // to handle empty date or 1970 date(which is used as default value to avoid mysql error on in valid value)
                                    $fromdate = '';
                                    if($wpjobportal_institute->fromdate != '' && !strstr($wpjobportal_institute->fromdate, '1970')){
                                        $fromdate = date_i18n(wpjobportal::$_configuration['date_format'],strtotime($wpjobportal_institute->fromdate));
                                    }
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $fromdate, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;

                                case "institute_date_to":
                                    // to handle empty date or 1970 date(which is used as default value to avoid mysql error on in valid value)
                                    $wpjobportal_todate = '';
                                    if($wpjobportal_institute->todate != '' && !strstr($wpjobportal_institute->todate, '1970')){
                                        $wpjobportal_todate = date_i18n(wpjobportal::$_configuration['date_format'],strtotime($wpjobportal_institute->todate));
                                    }
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_todate, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;

                                default:
                                    $wpjobportal_data = apply_filters('wpjobportal_addons_show_customfields_params',false,$wpjobportal_field,11,$wpjobportal_institute->params);
                                    if(!empty($wpjobportal_data)){
                                        if($wpjobportal_send_only_filled_fields == 1){
                                            if(! empty($wpjobportal_data['value'])){
                                                $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                                $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                                $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                            }
                                        }else{
                                            $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                            $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                            $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                        }
                                    }
                                    break;
                            }
                        }
                    }

                    if($wpjobportal_show_only_section_that_have_value == 1){
                        if($flag > 0){
                            $wpjobportal_msgBody .= $wpjobportal_temp_body;
                        }
                    }else{
                        $wpjobportal_msgBody .= $wpjobportal_temp_body;
                    }
                    break;

                case 'section_employer':
                    $flag = 0;
                    $wpjobportal_temp_body = '';

                    $wpjobportal_i = 0;
                    $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                    $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . esc_html($wpjobportal_section_fieldtitle) . "</strong></td></tr>";
                    if(isset($wpjobportal_employers) && is_array($wpjobportal_employers))
                    foreach ($wpjobportal_employers as $wpjobportal_employer) {
                        $wpjobportal_i++;
                        foreach ($wpjobportal_fieldsordering[4] as $wpjobportal_field => $wpjobportal_required) {
                            switch ($wpjobportal_field) {
                                case "section_employer":
                                    if ($wpjobportal_required == 1) {
                                        $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                        $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . esc_html(__('Employer','wp-job-portal')) . "-" . $wpjobportal_i . "</strong></td></tr>";
                                    }
                                    break;
                                case "employer":
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_employer->employer, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;
                                case "employer_position":
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_employer->employer_position, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;
                                case "employer_from_date":
                                    // to handle empty date or 1970 date(which is used as default value to avoid mysql error on in valid value)
                                    $fromdate = '';
                                    if($wpjobportal_employer->employer_from_date != '' && !strstr($wpjobportal_employer->employer_from_date, '1970')){
                                        $fromdate = date_i18n(wpjobportal::$_configuration['date_format'],strtotime($wpjobportal_employer->employer_from_date));
                                    }
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $fromdate, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;
                                case "employer_to_date":
                                    // to handle empty date or 1970 date(which is used as default value to avoid mysql error on in valid value)
                                    $wpjobportal_todate = '';
                                    if($wpjobportal_employer->employer_to_date != '' && !strstr($wpjobportal_employer->employer_to_date, '1970')){
                                        $wpjobportal_todate = date_i18n(wpjobportal::$_configuration['date_format'],strtotime($wpjobportal_employer->employer_to_date));
                                    }
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_todate, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;
                               case "employer_city":
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_employer->cityname, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;
                                case "employer_address":
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_employer->employer_address, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;
                                case "employer_phone":
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_employer->employer_phone, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;
                                default:
                                    $wpjobportal_data = apply_filters('wpjobportal_addons_show_customfields_params',false,$wpjobportal_field,11,$wpjobportal_employer->params);
                                    if(!empty($wpjobportal_data)){
                                        if($wpjobportal_send_only_filled_fields == 1){
                                            if(! empty($wpjobportal_data['value'])){
                                                $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                                $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                                $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                            }
                                        }else{
                                            $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                            $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                            $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                        }
                                    }
                                    break;
                            }
                        }
                    }

                    if($wpjobportal_show_only_section_that_have_value == 1){
                        if($flag > 0){
                            $wpjobportal_msgBody .= $wpjobportal_temp_body;
                        }
                    }else{
                        $wpjobportal_msgBody .= $wpjobportal_temp_body;
                    }
                break;

                case 'section_skills':
                    $flag = 0;
                    $wpjobportal_temp_body = '';

                    foreach ($wpjobportal_fieldsordering[5] as $wpjobportal_field => $wpjobportal_required) {
                        switch ($wpjobportal_field) {
                            case "section_skills":
                                if ($wpjobportal_required == 1) {
                                    $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                    $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . esc_html($wpjobportal_section_fieldtitle) . "</strong></td></tr>";
                                }
                                break;
                            case "skills":
                                $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_personalInfo->skills, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                break;
                            default:
                                $wpjobportal_data = apply_filters('wpjobportal_addons_show_customfields_params',false,$wpjobportal_field,11,$wpjobportal_personalInfo->params);
                                if(!empty($wpjobportal_data)){
                                    if($wpjobportal_send_only_filled_fields == 1){
                                        if(! empty($wpjobportal_data['value'])){
                                            $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                            $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                            $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                        }
                                    }else{
                                        $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                        $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                        $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                    }
                                }
                                break;
                        }
                    }

                    if($wpjobportal_show_only_section_that_have_value == 1){
                        if($flag > 0){
                            $wpjobportal_msgBody .= $wpjobportal_temp_body;
                        }
                    }else{
                        $wpjobportal_msgBody .= $wpjobportal_temp_body;
                    }

                break;

                case 'section_language':
                    $flag = 0;
                    $wpjobportal_temp_body = '';


                    $wpjobportal_i = 0;
                    $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                    $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . esc_html($wpjobportal_section_fieldtitle) . "</strong></td></tr>";
                    if(isset($wpjobportal_languages) && is_array($wpjobportal_languages))
                    foreach ($wpjobportal_languages as $wpjobportal_language) {
                        $wpjobportal_i++;
                        foreach ($wpjobportal_fieldsordering[8] as $wpjobportal_field => $wpjobportal_required) {
                            switch ($wpjobportal_field) {
                                case "section_language":
                                    if ($wpjobportal_required == 1) {
                                        $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                        $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . esc_html(__('Language','wp-job-portal')) . "-" . $wpjobportal_i . "</strong></td></tr>";
                                    }
                                    break;
                                case "language_name":
                                    $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_language->language, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                                    break;
                                default:
                                    $wpjobportal_data = apply_filters('wpjobportal_addons_show_customfields_params',false,$wpjobportal_field,11,$wpjobportal_language->params);
                                    if(!empty($wpjobportal_data)){
                                        if($wpjobportal_send_only_filled_fields == 1){
                                            if(! empty($wpjobportal_data['value'])){
                                                $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                                $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                                $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                            }
                                        }else{
                                            $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                            $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                            $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                        }
                                    }
                                    break;
                            }
                        }
                    }

                    if($wpjobportal_show_only_section_that_have_value == 1){
                        if($flag > 0){
                            $wpjobportal_msgBody .= $wpjobportal_temp_body;
                        }
                    }else{
                        $wpjobportal_msgBody .= $wpjobportal_temp_body;
                    }

                break;

                default:

                    if($wpjobportal_section_field == 'section_resume'){
                        break;
                    }

                    $flag = 0;
                    $wpjobportal_temp_body = '';
                    $wpjobportal_resume_section_value = WPJOBPORTALincluder::getJSModel('fieldordering')->getResumeCustomSectionFromSectionField($wpjobportal_section_field);
                    if($wpjobportal_resume_section_value == ''){
                        break;
                    }
                    $wpjobportal_resume_section_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getResumeCustomSectionFields($wpjobportal_resume_section_value);
                    foreach ($wpjobportal_resume_section_fields as $wpjobportal_field) {
                        switch ($wpjobportal_field) {
                            // case "section_skills":
                            //     if ($wpjobportal_required == 1) {
                            //         $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                            //         $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . esc_html($wpjobportal_section_fieldtitle) . "</strong></td></tr>";
                            //     }
                            //     break;
                            // case "skills":
                            //     $this->getRowForResume(esc_html(wpjobportal::$wpjobportal_data['fieldtitles'][$wpjobportal_field]), $wpjobportal_personalInfo->skills, $wpjobportal_temp_body, $wpjobportal_required,$wpjobportal_send_only_filled_fields , $flag);
                            //     break;
                            default:
                                if($wpjobportal_field->is_section_headline == 1){
                                    $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                    $wpjobportal_temp_body .= "<td colspan='2' align='center'><strong>" . esc_html($wpjobportal_section_fieldtitle) . "</strong></td></tr>";
                                    break;
                                }
                                $wpjobportal_data = apply_filters('wpjobportal_addons_show_customfields_params',false,$wpjobportal_field->field,11,$wpjobportal_personalInfo->params);
                                if(!empty($wpjobportal_data)){
                                    if($wpjobportal_send_only_filled_fields == 1){
                                        if(! empty($wpjobportal_data['value'])){
                                            $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                            $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                            $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                        }
                                    }else{
                                        $wpjobportal_temp_body .= "<tr style='background: #eee;'>";
                                        $wpjobportal_temp_body .= "<td><strong>" . $wpjobportal_data['title'] . "</strong></td>";
                                        $wpjobportal_temp_body .= "<td>" . $wpjobportal_data['value'] . "</td></tr>";
                                    }
                                    $flag = 1;
                                }
                                break;
                        }
                    }

                    if($wpjobportal_show_only_section_that_have_value == 1){
                        if($flag > 0){
                            $wpjobportal_msgBody .= $wpjobportal_temp_body;
                        }
                    }else{
                        $wpjobportal_msgBody .= $wpjobportal_temp_body;
                    }

                break;
            }
        }

        $wpjobportal_msgBody .= "</table>";

        return $wpjobportal_msgBody;
    }

    protected function getRowForResume($title, $wpjobportal_value, &$wpjobportal_msgBody, $wpjobportal_published , $wpjobportal_send_ifnotempty , &$flag) {

        if ($wpjobportal_published == 1) {
            if($wpjobportal_send_ifnotempty == 1){
                if(! empty($wpjobportal_value)){
                    $wpjobportal_msgBody .= "<tr style='background: #eee;'>";
                    $wpjobportal_msgBody .= "<td><strong>" . $title . "</strong></td>";
                    $wpjobportal_msgBody .= "<td>" . $wpjobportal_value . "</td></tr>";
                    $flag++;
                }
            }else{
                    $wpjobportal_msgBody .= "<tr style='background: #eee;'>";
                    $wpjobportal_msgBody .= "<td><strong>" . $title . "</strong></td>";
                    $wpjobportal_msgBody .= "<td>" . $wpjobportal_value . "</td></tr>";
                    $flag++;
            }

        }
    }

    function canceljobapplyasvisitor(){
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'cancel-jobapply-as-visitor') ) {
            die( 'Security check Failed' );
        }
        wpjobportalphplib::wpJP_setcookie('wpjobportal_apply_visitor' , '' , time() - 3600 , COOKIEPATH);
        if ( SITECOOKIEPATH != COOKIEPATH ){
            wpjobportalphplib::wpJP_setcookie('wpjobportal_apply_visitor' , '' , time() - 3600 , SITECOOKIEPATH);
        }

        //unset($_SESSION['wp-wpjobportal']);
        $wpjobportal_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'newestjobs'));
        echo esc_url($wpjobportal_link);
        die();
    }

    function getJobByid($wpjobportal_jobid){
        if(!is_numeric($wpjobportal_jobid))
            return false;
        $query = "SELECT job.endfeatureddate,job.id,job.uid,job.title,job.isfeaturedjob,job.serverid,job.noofjobs,job.city,job.status,job.currency,
                CONCAT(job.alias,'-',job.id) AS jobaliasid,job.created,job.serverid,company.name AS companyname,company.id AS companyid,company.logofilename,CONCAT(company.alias,'-',company.id) AS compnayaliasid,job.salarytype,job.salarymin,job.salarymax,salaryrangetype.title AS salarydurationtitle,
                cat.cat_title, jobtype.title AS jobtypetitle,salaryrangetype.title AS srangetypetitle,jobtype.color AS jobtypecolor,
                (SELECT count(jobapply.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
                 WHERE jobapply.jobid = job.id AND jobapply.status = 1) AS resumeapplied ,job.params,job.startpublishing,job.stoppublishing
                 ,LOWER(jobtype.title) AS jobtypetit
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = job.jobcategory
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                WHERE  job.id = %d";
        $query = wpjobportal::$_db->prepare($query, $wpjobportal_jobid);

        $wpjobportal_results = wpjobportaldb::get_results($query);
        $wpjobportal_data = array();
        foreach ($wpjobportal_results AS $d) {
            $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
            $wpjobportal_data[] = $d;
        }
        $wpjobportal_results = $wpjobportal_data;
       return $wpjobportal_results;
    }

     function getMyJobs($wpjobportal_uid,$wpjobportal_jobid='') {
       if (!is_numeric($wpjobportal_uid)) return false;
        # Data Query Listing
        $query = "SELECT job.endfeatureddate,job.id,job.uid,job.title,job.isfeaturedjob,job.serverid,job.noofjobs,job.city,job.status,job.currency,job.description,
                CONCAT(job.alias,'-',job.id) AS jobaliasid,job.created,job.serverid,company.name AS companyname,company.id AS companyid,company.logofilename,CONCAT(company.alias,'-',company.id) AS compnayaliasid,job.salarytype,job.salarymin,job.salarymax,salaryrangetype.title AS salarydurationtitle,
                cat.cat_title, jobtype.title AS jobtypetitle,salaryrangetype.title AS srangetypetitle,
                (SELECT count(jobapply.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
                 WHERE jobapply.jobid = job.id AND jobapply.status = 1) AS resumeapplied ,job.params,job.startpublishing,job.stoppublishing
                 ,LOWER(jobtype.title) AS jobtypetit,jobtype.color as jobtypecolor, job.workplace_type, job.is_urgent
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = job.jobcategory
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                WHERE job.uid = %d";
                $query .= " AND job.id = %d";
                $query = wpjobportal::$_db->prepare($query, $wpjobportal_uid, $wpjobportal_jobid);

        # Sorting Merge In Query
        $wpjobportal_results = wpjobportaldb::get_results($query);
        $wpjobportal_data = array();
        foreach ($wpjobportal_results AS $d) {
            $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
            $wpjobportal_data[] = $d;
        }
        return  $wpjobportal_data;
    }


     function sorting() {
        $wpjobportal_pagenum = WPJOBPORTALrequest::getVar('pagenum');
        // The admin applicants list sorts from its link (GET); the site's forms post.
        wpjobportal::$_data['sorton'] = WPJOBPORTALrequest::getVar('sorton', null, is_admin() ? 8 : 6);
        wpjobportal::$_data['sortby'] = WPJOBPORTALrequest::getVar('sortby', null, 2);
        /*
        if($wpjobportal_pagenum > 1 && isset($_SESSION['resume'])){
            wpjobportal::$_data['sorton'] = sanitize_key($_SESSION['resume']['sorton']);
            wpjobportal::$_data['sortby'] = sanitize_key($_SESSION['resume']['sortby']);
        }else{
            $_SESSION['resume']['sorton'] = wpjobportal::$_data['sorton'];
            $_SESSION['resume']['sortby'] = wpjobportal::$_data['sortby'];
        }
        */
        switch (wpjobportal::$_data['sorton']) {
            case 1: // appilcation title
                wpjobportal::$_data['sorting'] = ' app.application_title ';
                break;
            case 2: // first name
                wpjobportal::$_data['sorting'] = ' app.first_name ';
                break;
            case 3: // category
                wpjobportal::$_data['sorting'] = ' cat.cat_title ';
                break;
            case 4: // job type
                wpjobportal::$_data['sorting'] = ' app.jobtype ';
                break;
            case 5: // location
                wpjobportal::$_data['sorting'] = ' city.name ';
                break;
            case 6: // created
                wpjobportal::$_data['sorting'] = ' app.created ';
                break;
            case 7: // status
                wpjobportal::$_data['sorting'] = ' app.status ';
                break;
            case 8: // applied (admin applicants list)
                wpjobportal::$_data['sorting'] = ' jobapply.apply_date ';
                break;
            case 9: // rating (admin applicants list)
                wpjobportal::$_data['sorting'] = ' jobapply.rating ';
                break;
            default:
                // sorton arrives from the request and is not range-checked.
                // Without this the column is never set and the query goes out
                // as "ORDER BY  DESC".
                wpjobportal::$_data['sorting'] = ' app.created ';
                break;
        }
        if (wpjobportal::$_data['sortby'] == 1) {
            wpjobportal::$_data['sorting'] .= ' ASC ';
        } else {
            wpjobportal::$_data['sorting'] .= ' DESC ';
        }
        wpjobportal::$_data['combosort'] = wpjobportal::$_data['sorton'];
    }

    function sendEmailToJobSeeker() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'send-email-to-jobseeker') ) {
            die( 'Security check Failed' );
        }
        $wpjobportal_jobseekeremail = WPJOBPORTALrequest::getVar('jobseekerid');
        $wpjobportal_subject = WPJOBPORTALrequest::getVar('emailsubject');
        $wpjobportal_senderemail = WPJOBPORTALrequest::getVar('senderid');
        $wpjobportal_mail = WPJOBPORTALrequest::getVar('mailbody');

        // code to verify the sender & reciver of email are valid
        $wpjobportal_resumeid = WPJOBPORTALrequest::getVar('resumeid');
        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');

        // check if job owner is sending the email
        $wpjobportal_job_owner = WPJOBPORTALincluder::getJSModel('job')->getIfJobOwner($wpjobportal_jobid);
        $wpjobportal_employer_email = '';
        $wpjobportal_jobseeker_email = '';
        if (current_user_can('manage_options') || $wpjobportal_job_owner == true) { //admin or job owner can send email

            // getting employer email address
            $wpjobportal_employer_record =  $this->getEmployerEmailByJobId($wpjobportal_jobid);
            if(!empty($wpjobportal_employer_record)){
                $wpjobportal_employer_email = $wpjobportal_employer_record->companyuseremail;
                if($wpjobportal_employer_email == ''){ // if comapny contact email is not set
                    $wpjobportal_employer_email = $wpjobportal_employer_record->useremail;
                }
            }

            // getting jobseeker email address
            $wpjobportal_jobseeker_record =  $this->getJobSeekerEmailByResumeId($wpjobportal_resumeid);
            if(!empty($wpjobportal_jobseeker_record)){
                $wpjobportal_jobseeker_email = $wpjobportal_jobseeker_record->useremailfromresume;
                if($wpjobportal_jobseeker_email == ''){ // if comapny contact email is not set
                    $wpjobportal_jobseeker_email = $wpjobportal_jobseeker_record->useremail;
                }
            }

        }
        $return = 0;
        if($wpjobportal_employer_email != '' && $wpjobportal_jobseeker_email != ''){
            $wpjobportal_senderemail = $wpjobportal_employer_email;
            $wpjobportal_jobseekeremail = $wpjobportal_jobseeker_email;
            $wpjobportal_subject = sanitize_text_field( $wpjobportal_subject );
            $wpjobportal_mail = sanitize_textarea_field( $wpjobportal_mail );
            $return = wpjobportal::$_common->sendEmail($wpjobportal_jobseekeremail, $wpjobportal_subject, $wpjobportal_mail, $wpjobportal_senderemail, '');
        }
        if($return == 1){
            return esc_html(__('Email has been sent','wp-job-portal'));
        }else{
            return esc_html(__('Email has not been sent','wp-job-portal'));
        }
    }

    function getEmailFields() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'get-email-fields') ) {
            die( 'Security check Failed' );
        }
        $wpjobportal_email = WPJOBPORTALrequest::getVar('em');
        $wpjobportal_resumeid = WPJOBPORTALrequest::getVar('resumeid');
        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');

        if (!is_numeric($wpjobportal_jobid) || !is_numeric($wpjobportal_resumeid)) {
            return '';
        }
        $wpjobportal_jobid = (int) $wpjobportal_jobid;
        $wpjobportal_resumeid = (int) $wpjobportal_resumeid;

        $wpjobportal_job_owner = WPJOBPORTALincluder::getJSModel('job')->getIfJobOwner($wpjobportal_jobid);
        if (!wpjobportal::$_common->wpjp_isadmin() && $wpjobportal_job_owner !== true) {
            return '';
        }

        $wpjobportal_employer_email = '';

        // filling employer email in text field and making it disabled
        $wpjobportal_employer_record =  $this->getEmployerEmailByJobId($wpjobportal_jobid);
        if(!empty($wpjobportal_employer_record)){
            $wpjobportal_employer_email = $wpjobportal_employer_record->companyuseremail;
            if($wpjobportal_employer_email == ''){ // if company contact email is not set
                $wpjobportal_employer_email = $wpjobportal_employer_record->useremail;
            }
        }

        $wpjobportal_html = '';
        if (wpjobportal::$wpjobportal_theme_chk == 1) {
            $wpjobportal_html.='<img id="close-section" onclick="closeSection()" src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/no.png"/>';
            $wpjobportal_html.='<div class="email-feilds wpj-jp-applied-resume-cnt wpj-jp-email-actions-wrp"><div class="wpj-jp-applied-resume-cnt-row">';
            $wpjobportal_html.='<label for="jobseeker">'
                    . esc_html(__('To', 'wp-job-portal')) // 2.9.4 (LOW): the field holds the candidate's email
                    . '</label>';
            $wpjobportal_html.='<input type="text" id="jobseeker" value="' . esc_attr($wpjobportal_email) . '" disabled="disabled" /></div><div class="wpj-jp-applied-resume-cnt-row"><label for="subject">'
                    . esc_html(__('Subject', 'wp-job-portal')) .
                    '</label>';
            $wpjobportal_html.='<input type="text" id="e-subject" />';
            $wpjobportal_html.='</div><div class="wpj-jp-applied-resume-cnt-row">';
            $wpjobportal_html.='<label for="sender">' . esc_html(__('Sender Email Address', 'wp-job-portal')) . '</label>';
            $wpjobportal_html.='<input type="text" id="sender" value="'.esc_attr($wpjobportal_employer_email).'" disabled="disabled" /></div>';
            $wpjobportal_html.='<div class="wpj-jp-applied-resume-cnt-row"><textarea id="email-body" placeholder="' . esc_html(__('Type here', 'wp-job-portal')) . '">';
            $wpjobportal_html.='</textarea></div> <div class="wpj-jp-applied-resume-cnt-row"><input class="wpj-jp-outline-btn" type="button" id="send" value="' . esc_html(__("Send", 'wp-job-portal')) . '" onclick="sendEmail('.esc_js($wpjobportal_resumeid).')" /></div></div>';
        } else {
            $wpjobportal_html.='<img id="close-section" onclick="closeSection()" src="' . esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/images/no.png"/>';
            $wpjobportal_html.='<div class="email-feilds wjportal-applied-job-actions-wrp wjportal-email-actions-wrp"><div class="wjportal-applied-job-actions-row">';
            $wpjobportal_html.='<label for="jobseeker">'
                    . esc_html(__('To', 'wp-job-portal')) // 2.9.4 (LOW): the field holds the candidate's email
                    . '</label>';
            $wpjobportal_html.='<input type="text" id="jobseeker" value="' . esc_attr($wpjobportal_email) . '" disabled /></div><div class="wjportal-applied-job-actions-row"><label for="subject">'
                    . esc_html(__('Subject', 'wp-job-portal')) .
                    '</label>';
            $wpjobportal_html.='<input type="text" id="e-subject" />';
            $wpjobportal_html.='</div><div class="wjportal-applied-job-actions-row">';
            $wpjobportal_html.='<label for="sender">' . esc_html(__('Sender Email Address', 'wp-job-portal')) . '</label>';
            $wpjobportal_html.='<input type="text" id="sender" value="'.esc_attr($wpjobportal_employer_email).'" disabled="disabled"  /></div>';
            $wpjobportal_html.='<div class="wjportal-applied-job-actions-row"><label for="email-body">' . esc_html__('Message', 'wp-job-portal') . '</label><textarea id="email-body" placeholder="' . esc_html(__('Type here', 'wp-job-portal')) . '">';
            $wpjobportal_html.='</textarea></div> <div class="wjportal-job-applied-actions-btn-wrp"><input class="wjportal-job-applied-actions-btn" type="button" id="send" value="' . esc_html(__('Send', 'wp-job-portal')) . '" onclick="sendEmail('.esc_js($wpjobportal_resumeid).')" /></div></div>';
        }
        // added these values to handle some verifications before sending email
        $wpjobportal_html .= '<input type="hidden" id="jobid" id="jobid" value="'.esc_attr($wpjobportal_jobid).'" />';
        $wpjobportal_html .= '<input type="hidden" id="resumeid" id="resumeid" value="'.esc_attr($wpjobportal_resumeid).'" />';
        return $wpjobportal_html;
    }

    // function to fetch employer emial by job id
    function getEmployerEmailByJobId($wpjobportal_jobid){
        if(!is_numeric($wpjobportal_jobid))
            return false;
        $query = wpjobportal::$_db->prepare('SELECT company.contactemail AS companyuseremail, user.emailaddress AS useremail
                    FROM `' . wpjobportal::$_db->prefix . 'wj_portal_jobs` AS job
                    '.wpjobportal::$_company_job_table_join.' JOIN `' . wpjobportal::$_db->prefix . 'wj_portal_companies` AS company ON job.companyid = company.id
                    LEFT JOIN `' . wpjobportal::$_db->prefix . 'wj_portal_users` AS user ON user.id = job.uid
                    WHERE job.id = %d', $wpjobportal_jobid);
        $wpjobportal_result = wpjobportaldb::get_row($query);
        return $wpjobportal_result;
    }
    // function to fetch jobseeker emial by resume id
    function getJobSeekerEmailByResumeId($wpjobportal_resumeid){
        if(!is_numeric($wpjobportal_resumeid))
            return false;
        $query = wpjobportal::$_db->prepare('SELECT resume.email_address AS useremailfromresume, user.emailaddress as useremail
                    FROM `' . wpjobportal::$_db->prefix . 'wj_portal_resume` AS resume
                    JOIN `' . wpjobportal::$_db->prefix . 'wj_portal_users` AS user ON user.id = resume.uid
                    WHERE resume.id = %d', $wpjobportal_resumeid);
        $wpjobportal_result = wpjobportaldb::get_row($query);
        return $wpjobportal_result;
    }


    function getJobApp($wpjobportal_jobid){
        if(!is_numeric($wpjobportal_jobid))
            return false;
        /*
         * The job above an administrator's list of applications, by the names
         * the employer's own query uses as well as the admin screen's: an
         * administrator opening the page on the front end is given this row,
         * and the front-end templates read logofilename, jobaliasid,
         * srangetypetitle and location - which this did not carry ("Undefined
         * property: stdClass::$logofilename"). The admin names stay too.
         */
        $query = "SELECT job.*, cat.cat_title, jobtype.title AS jobtypetitle, company.name AS companyname ,company.logofilename AS logo ,company.logofilename ,CONCAT(job.alias,'-',job.id) AS jobaliasid ,company.id AS companyid,salaryrangetype.title AS salaryrangetype,salaryrangetype.title AS srangetypetitle,jobtype.color AS jobtypecolor,( SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE jobid = job.id AND status = 1) AS totalresume
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON job.jobcategory = cat.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON job.jobtype = jobtype.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = (SELECT cityid FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` WHERE jobid = job.id ORDER BY id DESC LIMIT 1)
                WHERE job.status != 0 AND job.id = %d";
        $query = wpjobportal::$_db->prepare($query, $wpjobportal_jobid);
        $wpjobportal_result = wpjobportaldb::get_results($query);
        foreach ((array) $wpjobportal_result as $wpjobportal_row) {
            if (!isset($wpjobportal_row->location)) {
                $wpjobportal_row->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($wpjobportal_row->city);
            }
        }

        return $wpjobportal_result;
    }


    // 2.9.4 (audit J1): the Quick Apply answers kept on an application (applied with an own resume), as
    // "Title: value" lines for the applicant card and the admin Applicants list. '' when there are none.
    function getApplyAnswersHtml($wpjobportal_apply_params) {
        if (empty($wpjobportal_apply_params) || $wpjobportal_apply_params === '[]') {
            return '';
        }
        $wpjobportal_fields = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(5);
        $wpjobportal_html = '';
        foreach ((array) $wpjobportal_fields as $wpjobportal_field) {
            if ((int) $wpjobportal_field->isuserfield !== 1 || $wpjobportal_field->userfieldtype == 'file') {
                continue;
            }
            $wpjobportal_array = wpjobportal::$_wpjpcustomfield->showCustomFields($wpjobportal_field->field, 11, $wpjobportal_apply_params);
            if (is_array($wpjobportal_array) && trim(wp_strip_all_tags((string) $wpjobportal_array['value'])) !== '') {
                $wpjobportal_html .= '<div class="wjportal-apply-answer"><span class="wjportal-apply-answer-tit">' . esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_array['title'])) . ':</span> <span class="wjportal-apply-answer-val">' . wp_kses((string) $wpjobportal_array['value'], WPJOBPORTAL_ALLOWED_TAGS) . '</span></div>';
            }
        }
        return $wpjobportal_html === '' ? '' : '<div class="wjportal-apply-answers">' . $wpjobportal_html . '</div>';
    }

    // 2.9.4 (audit F9): a visitor has no account, so "already applied" is the same email on an earlier visitor
    // application to the same job (case and spaces ignored). True when one exists.
    function guestAlreadyAppliedByEmail($wpjobportal_jobid, $wpjobportal_email) {
        $wpjobportal_email = strtolower(trim((string) $wpjobportal_email));
        if (!is_numeric($wpjobportal_jobid) || $wpjobportal_email === '') {
            return false;
        }
        $query = wpjobportal::$_db->prepare("SELECT COUNT(jobapply.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
            JOIN `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS resume ON resume.id = jobapply.cvid
            WHERE jobapply.jobid = %d AND jobapply.uid = 0 AND LOWER(TRIM(resume.email_address)) = %s", $wpjobportal_jobid, $wpjobportal_email);
        return (int) wpjobportaldb::get_var($query) > 0;
    }

    function getQuickApplyMessageByresume($cvid) {
        if (!is_numeric($cvid))
            return false;

        $query = wpjobportal::$_db->prepare("SELECT apply_message FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE cvid = %d", $cvid);
        $wpjobportal_result = wpjobportal::$_db->get_var($query);
        return $wpjobportal_result;
    }

    function getMessagekey(){
        $wpjobportal_key = 'jobapply';if(wpjobportal::$_common->wpjp_isadmin()){$wpjobportal_key = 'admin_'.$wpjobportal_key;}return $wpjobportal_key;
    }

    function applyOnJob(){
        $wpjobportal_data  = WPJOBPORTALrequest::get('post');

        // Refuse before quick apply stores a resume or AI writes a cover letter for nothing.
        $wpjobportal_refusal = $this->getJobApplyRefusal(WPJOBPORTALrequest::getVar('jobid'));
        if ($wpjobportal_refusal != '') {
            return $this->refuseJobApply($wpjobportal_refusal, 1);
        }

        $quick_apply_flag = WPJOBPORTALrequest::getVar('quickapply','','');

        // 2.9.4 review: before the AI cover letter is stored, so a refused apply leaves none behind.
        // 2.9.4 (audit J1): on the quick apply form a signed-in job seeker can pick "My Resume". Then it is a regular
        // application with that resume (ownership, screening and already-applied checks as usual) and no extra
        // resume is stored; the Quick Apply answers are kept on the application.
        if ($quick_apply_flag == 1 && WPJOBPORTALrequest::getVar('wpjp_apply_with', '', '') === 'resume'
            && WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && is_numeric(WPJOBPORTALrequest::getVar('cvid'))) {
            $quick_apply_flag = 0;
            $this->wpjobportal_answers_on_apply = 1;
            // 2.9.4 (audit F1): Message, when set to required, is checked on the server too (name, email and phone
            // come from the resume on this path).
            $wpjobportal_field_error = WPJOBPORTALincluder::getJSModel('quickapply')->getQuickApplyFieldError(WPJOBPORTALrequest::get('post'), array('message'));
            if ($wpjobportal_field_error != '') {
                WPJOBPORTALMessages::setLayoutMessage($wpjobportal_field_error, 'error', WPJOBPORTALincluder::getJSModel('job')->getMessagekey());
                return false;
            }
        }

        // modified the code accomadte ai cover letter generation from job apply form
        // store ai cover letter in system to apply with it on job
        if(in_array('coverletter', wpjobportal::$_active_addons)){
            $cl_mode = WPJOBPORTALrequest::getVar('cl_mode','','');
            // W-4: a cover letter is optional, so an empty writer stores nothing
            if(!empty($cl_mode) && $cl_mode == 'ai' && trim(wp_strip_all_tags((string) (isset($wpjobportal_data['coverletter_text']) ? $wpjobportal_data['coverletter_text'] : ''))) !== ''){
                $post_array = [];
                $post_array['id'] = '';
                $post_array['title'] = !empty($wpjobportal_data['coverletter_title']) ? $wpjobportal_data['coverletter_title'] : __('Cover Letter', 'wp-job-portal');
                // below paratmeter for refrence only it will not work since editor data is fetched directly from $_POST
                $post_array['description'] = $wpjobportal_data['coverletter_text'];
                $cover_letter_id = WPJOBPORTALincluder::getJSModel('coverletter')->storeCoverLetter($post_array,1);// 1 as second parmeter
                if(!empty($cover_letter_id) && is_numeric($cover_letter_id)){
                    // returned id is for newly created cover letter set it sanitized args (no change in the next flow)
                    wpjobportal::$_data['sanitized_args']['coverletterid']  = $cover_letter_id;
                }
            }
        }

        // store resume check for quick apply
        $wpjobportal_store_resume_for_apply = 1;
        if($quick_apply_flag == 1){
            $wpjobportal_store_resume_for_apply = WPJOBPORTALincluder::getJSModel('quickapply')->quickApplyOnJob();
        }

        // if resume stored this variable will contain resume id
        if(is_numeric($wpjobportal_store_resume_for_apply)){ // regular job apply
            $this->wpjobportal_server_quick_apply = ($quick_apply_flag == 1) ? 1 : 0;
            return $this->jobapply(1);
        }
        // Quick apply refused. Nothing was returned here before, which the controller took for success,
        // so a visitor whose captcha failed also read "Successfully applied on job". false = refused
        // with its own message already set (captcha); anything else is a save error.
        return $wpjobportal_store_resume_for_apply === false ? false : WPJOBPORTAL_SAVE_ERROR;
    }

}
?>
