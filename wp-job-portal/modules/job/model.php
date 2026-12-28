<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALjobModel {
        public $class_prefix = '';

        function __construct(){
            if(wpjobportal::$wpjobportal_theme_chk == 1){
                $this->class_prefix = 'jsjb-jm';
            }elseif(wpjobportal::$wpjobportal_theme_chk == 2){
                $this->class_prefix = 'jsjb-jh';
            }
        }

        function getNewestJobsForMap_Widget($wpjobportal_noofjobs) {
            if(!isset($wpjobportal_noofjobs))
                $wpjobportal_noofjobs = 0;
            if( ! is_numeric($wpjobportal_noofjobs))
                $wpjobportal_noofjobs = 0;
            if($wpjobportal_noofjobs > 100)
                $wpjobportal_noofjobs = 100;
            if($wpjobportal_noofjobs < 0)
                $wpjobportal_noofjobs = 0;

            $wpjobportal_id = "job.id AS id";
            $alias = ",CONCAT(job.alias,'-',job.id) AS aliasid ";
            $wpjobportal_companyaliasid = ", CONCAT(company.alias,'-',company.id) AS companyaliasid ";

            $query = "SELECT job.id,job.title, job.jobcategory, job.created, cat.cat_title
                , job.city, job.latitude, job.longitude
                , company.id AS companyid, company.name AS companyname,company.logofilename AS companylogo, jobtype.title AS jobtypetitle
                $alias $wpjobportal_companyaliasid

                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON job.jobcategory = cat.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON job.jobtype = jobtype.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                WHERE job.status = 1 AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE()
                ORDER BY created DESC LIMIT " . absint($wpjobportal_noofjobs);

            $wpjobportal_result = wpjobportaldb::get_results($query);

            foreach ($wpjobportal_result AS $wpjobportal_job) {
                if(!is_numeric($wpjobportal_job->id)){
                    continue;
                }
                if (empty($wpjobportal_job->latitude) || empty($wpjobportal_job->longitude)) {
                    $query = "SELECT city.name AS cityname, country.name AS countryname
                                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` AS job
                                JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = job.cityid
                                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_countries` AS country ON country.id = city.countryid
                                WHERE job.jobid = " . (int) ($wpjobportal_job->id);
                    $wpjobportal_job->multicity = wpjobportaldb::get_results($query);
                }
            }
            $wpjobportal_jobs = $wpjobportal_result;
            foreach ($wpjobportal_jobs AS $wpjobportal_job) {
                $wpjobportal_job->joblink = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'viewjob', 'wpjobportalid'=>$wpjobportal_job->aliasid));
            }
            $wpjobportal_result = $wpjobportal_jobs;
            return $wpjobportal_result;
    }
    function getjobType($wpjobportal_jobid){

    }

    function getJobsByTypes_Widget($wpjobportal_showalltypes, $haverecordss, $wpjobportal_maximumrecords) {
        if ((!is_numeric($wpjobportal_showalltypes)) || ( !is_numeric($haverecordss)) || ( !is_numeric($wpjobportal_maximumrecords)))
            return false;

        $haverecords = '';
        $wpjobportal_maxlimit = '';
        if ($haverecordss == 1) {
            $haverecords = " HAVING totaljobs > 0 ";
        }

        if ($wpjobportal_maximumrecords >= 0) {
            $wpjobportal_maxlimit = " LIMIT " . absint($wpjobportal_maximumrecords);
        }

        if ($wpjobportal_showalltypes == 1) {
            $haverecords = '';
            $wpjobportal_maxlimit = '';
        }

        $wpjobportal_inquery = " (SELECT COUNT(jobs.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS jobs
                        WHERE jobtype.id = jobs.jobtype AND jobs.status = 1
                        AND jobs.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND jobs.stoppublishing >= CURDATE() ) as totaljobs";
        $query = "SELECT DISTINCT jobtype.id, jobtype.title AS objtitle , CONCAT(jobtype.alias, '-' , jobtype.id) AS aliasid , ";
        $query .= $wpjobportal_inquery;
        $query .= " FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON jobtype.id = job.jobcategory
                    WHERE jobtype.isactive = 1 ";
        $query .= $haverecords . " ORDER BY objtitle " . $wpjobportal_maxlimit;
        $wpjobportal_results = wpjobportaldb::get_results($query);
        return $wpjobportal_results;
    }

    function getJobsBycategory_Widget($wpjobportal_showallcats, $haverecordss, $wpjobportal_maximumrecords) {
        if ((!is_numeric($wpjobportal_showallcats)) || ( !is_numeric($haverecordss)) || ( !is_numeric($wpjobportal_maximumrecords)))
            return false;

        $haverecords = '';
        $wpjobportal_maxlimit = '';
        if ($haverecordss == 1) {
            $haverecords = " HAVING totaljobs > 0 ";
        }

        if ($wpjobportal_maximumrecords >= 0) {
            $wpjobportal_maxlimit = " LIMIT " . absint($wpjobportal_maximumrecords);
        }

        if ($wpjobportal_showallcats == 1) {
            $haverecords = '';
            $wpjobportal_maxlimit = '';
        }

        $wpjobportal_inquery = " (SELECT COUNT(jobs.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS jobs
                        WHERE cat.id = jobs.jobcategory AND jobs.status = 1
                        AND jobs.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND jobs.stoppublishing >= CURDATE() ) as totaljobs";
        $query = "SELECT DISTINCT cat.id, cat.cat_title AS objtitle , CONCAT(cat.alias,'-',cat.id) AS aliasid,";
        $query .= $wpjobportal_inquery;
        $query .= " FROM `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON cat.id = job.jobcategory
                    WHERE cat.isactive = 1 ";
        $query .= $haverecords . " ORDER BY objtitle " . $wpjobportal_maxlimit;


        $wpjobportal_results = wpjobportaldb::get_results($query);
        return $wpjobportal_results;
    }

    function getJobsBylocation_Widget($wpjobportal_showjobsby, $wpjobportal_showonlyrecordhavejobs, $wpjobportal_maximumrecords) {
        if ((!is_numeric($wpjobportal_showjobsby)) || ( !is_numeric($wpjobportal_showonlyrecordhavejobs)) || ( !is_numeric($wpjobportal_maximumrecords)))
            return false;

        if ($wpjobportal_maximumrecords > 100)
            $wpjobportal_maximumrecords = 100;
        elseif ($wpjobportal_maximumrecords < 0)
            $wpjobportal_maximumrecords = 20;

        $haverecords = "";
        if ($wpjobportal_showonlyrecordhavejobs == 1) {
            $haverecords = " HAVING totaljobs > 0 ";
        }

        if ($wpjobportal_showjobsby == 1) {
            $query = "SELECT city.id AS locationid, city.name AS locationname, COUNT(job.id) AS totaljobs
                    FROM `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` AS mcity ON mcity.cityid = city.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_countries` AS country ON country.id = city.countryid
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON (job.id = mcity.jobid AND job.status =1 AND job.stoppublishing >= CURDATE() )
                    WHERE country.enabled = 1
                    GROUP BY locationid " . $haverecords . " ORDER BY totaljobs DESC , locationname ASC LIMIT " . absint($wpjobportal_maximumrecords);
        } elseif ($wpjobportal_showjobsby == 2) {
            $query = "SELECT state.id AS locationid, state.name AS locationname, COUNT(job.id) AS totaljobs
                    FROM `" . wpjobportal::$_db->prefix . "wj_portal_states` AS state
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON state.id = city.stateid
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_countries` AS country ON country.id = city.countryid
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` AS mcity ON mcity.cityid = city.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON (job.id = mcity.jobid AND job.status =1 AND job.stoppublishing >= CURDATE() )
                    WHERE country.enabled = 1
                    GROUP BY locationid " . $haverecords . " ORDER BY totaljobs DESC, cityname ASC LIMIT " . absint($wpjobportal_maximumrecords);
        } elseif ($wpjobportal_showjobsby == 3) {
            $query = "SELECT country.id AS locationid, country.name AS locationname,COUNT(job.id) AS totaljobs
                    FROM `" . wpjobportal::$_db->prefix . "wj_portal_countries` AS country
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON country.id = city.countryid
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` AS mcity ON mcity.cityid = city.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON (job.id = mcity.jobid AND job.status =1 AND job.stoppublishing >= CURDATE() )
                    WHERE country.enabled = 1
                    GROUP BY locationid " . $haverecords . " ORDER BY totaljobs DESC, locationname ASC LIMIT " . absint($wpjobportal_maximumrecords);
        } else {
            return '';
        }

        $wpjobportal_results = wpjobportaldb::get_results($query);
        return $wpjobportal_results;
    }

    function getJobs_Widget($typeofjobs, $wpjobportal_noofjobs) {
        if ((!is_numeric($typeofjobs)) || ( !is_numeric($wpjobportal_noofjobs)))
            return '';
        $col = '';
        if ($typeofjobs == 1) { // newest jobs
            $wpjobportal_inquery = " WHERE job.status = 1  AND job.stoppublishing >= CURDATE() ORDER BY job.created DESC LIMIT " . absint($wpjobportal_noofjobs);
        } elseif ($typeofjobs == 2) { //top jobs
            $wpjobportal_inquery = " WHERE job.status = 1  AND job.stoppublishing >= CURDATE() ORDER BY job.hits DESC LIMIT " . absint($wpjobportal_noofjobs);
        } elseif ($typeofjobs == 3) { // hot jobs
            $col = ' COUNT(ja.jobid) as totalapply , ';
            $wpjobportal_inquery = " JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS ja ON ja.jobid = job.id AND ja.status = 1 WHERE job.status = 1 AND job.stoppublishing >= CURDATE() GROUP BY ja.jobid ORDER BY totalapply DESC LIMIT " . absint($wpjobportal_noofjobs);
        }  elseif ($typeofjobs == 5) { // featured jobs
            $wpjobportal_inquery = " WHERE job.status = 1 AND DATE(job.endfeatureddate) >= CURDATE() AND job.isfeaturedjob = 1 AND job.stoppublishing >= CURDATE() ORDER BY job.created DESC LIMIT " . absint($wpjobportal_noofjobs);
        } else {
            return '';
        }
        $query = "SELECT $col job.id AS jobid,job.title,job.created,job.city,CONCAT(job.alias,'-',job.id) AS jobaliasid,job.currency, job.stoppublishing,
                 cat.cat_title,company.id AS companyid,company.name AS companyname,company.logofilename, CONCAT(company.alias,'-',company.id) AS companyaliasid,
                 jobtype.color AS jobtypecolor, jobtype.title AS jobtypetitle,job.salarymax,job.salarymin,job.salarytype,salarytype.title AS srangetypetitle, careerlevel.title AS careerleveltitle,job.hits
                 FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                 ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salarytype ON salarytype.id = job.salaryduration
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = job.jobcategory
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_careerlevels` AS careerlevel ON careerlevel.id = job.careerlevel ";
        $query .= $wpjobportal_inquery;
        $wpjobportal_results = wpjobportaldb::get_results($query);
        foreach ($wpjobportal_results AS $d) {
            $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
        }
        return $wpjobportal_results;
    }

    function approveQueueJobModel($wpjobportal_id) {
        if (is_numeric($wpjobportal_id) == false) return false;

        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('job');
        if($wpjobportal_row->load($wpjobportal_id)){
            $wpjobportal_row->columns['status'] = 1;
            $wpjobportal_startpublishing = strtotime($wpjobportal_row->startpublishing);
            $wpjobportal_stoppublishing = strtotime($wpjobportal_row->stoppublishing);
            $wpjobportal_datediff = $wpjobportal_stoppublishing - $wpjobportal_startpublishing;
            $wpjobportal_diff_days = floor($wpjobportal_datediff/(60*60*24));
            $wpjobportal_row->columns['startpublishing'] = gmdate('Y-m-d H:i:s');
            $wpjobportal_row->columns['stoppublishing'] = gmdate('Y-m-d H:i:s',strtotime(" +$wpjobportal_diff_days days"));
            if(!$wpjobportal_row->store()){
                return WPJOBPORTAL_APPROVE_ERROR;
            }
            // --- NEW HOOK INTEGRATION START ---
            // Blueprint: jobboard_application_status_transition & wpjobportal_job_published
            do_action('wpjobportal_job_status_transition', $wpjobportal_id, 0, 1);
            do_action('wpjobportal_job_published', $wpjobportal_id, $wpjobportal_row->companyid, (array)$wpjobportal_row);
            // --- NEW HOOK INTEGRATION END ---
        }else{
            return WPJOBPORTAL_APPROVE_ERROR;
        }
        WPJOBPORTALincluder::getJSModel('emailtemplate')->sendMail(2, 3, $wpjobportal_id); // 2 for job,3 for Approve or reject Job
        // if job is new and status is apprvoed (instantly sending job alert implimentation)

        // Do NOT send emails here. Schedule a one-time background event immediately.
        // Pass the newly created $job_id to the background processor.
        wp_schedule_single_event(time(), 'wpjobportal_trigger_instant_alerts', array($wpjobportal_id));

        return WPJOBPORTAL_APPROVED;
    }

    function rejectQueueJobModel($wpjobportal_id) {
        if (is_numeric($wpjobportal_id) == false)
            return false;

        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('job');
        if (!$wpjobportal_row->update(array('id' => $wpjobportal_id , 'status' => -1))) {
            return WPJOBPORTAL_REJECT_ERROR;
        }

        // --- NEW HOOK INTEGRATION START ---
        do_action('wpjobportal_job_status_transition', $wpjobportal_id, 0, -1);
        // --- NEW HOOK INTEGRATION END ---

        $wpjobportal_company_approve_email = WPJOBPORTALincluder::getJSModel('emailtemplate')->sendMail(1, -1, $wpjobportal_id);
        WPJOBPORTALincluder::getJSModel('emailtemplate')->sendMail(2, 3, $wpjobportal_id); // 2 for job,3 for reject or approve  Job
        return WPJOBPORTAL_REJECTED;
    }

    function rejectQueueFeaturedJobModel($wpjobportal_id) {
        if (is_numeric($wpjobportal_id) == false)
            return false;

        //8 featured job reject
        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('job');
        if (!$wpjobportal_row->update(array( 'id' => $wpjobportal_id , 'isfeaturedjob' => -1))) {
            return WPJOBPORTAL_REJECT_ERROR;
        }
        WPJOBPORTALincluder::getJSModel('emailtemplate')->sendMail(2, 5, $wpjobportal_id); // 2 for job,5 for reject or approve featured job
        return WPJOBPORTAL_REJECTED;
    }

    function approveQueueFeaturedJobModel($wpjobportal_id) {
        if (is_numeric($wpjobportal_id) == false) return false;

        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('job');
        if($wpjobportal_row->load($wpjobportal_id)){
            $wpjobportal_row->columns['isfeaturedjob'] = 1;
            $wpjobportal_startfeatureddate = strtotime((string) $wpjobportal_row->startfeatureddate);
            $wpjobportal_endfeatureddate = strtotime((string) $wpjobportal_row->endfeatureddate);
            $wpjobportal_datediff = $wpjobportal_endfeatureddate - $wpjobportal_startfeatureddate;
            $wpjobportal_diff_days = floor($wpjobportal_datediff/(60*60*24));
            $wpjobportal_row->columns['startfeatureddate'] = gmdate('Y-m-d H:i:s');
            $wpjobportal_row->columns['endfeatureddate'] = gmdate('Y-m-d H:i:s',strtotime(" +$wpjobportal_diff_days days"));
            if(!$wpjobportal_row->store()){
                return WPJOBPORTAL_APPROVE_ERROR;
            }
            // --- NEW HOOK INTEGRATION START ---
            // Blueprint: wpjobportal_featured_job_activated
            do_action('wpjobportal_featured_job_activated', $wpjobportal_id, $wpjobportal_row->uid, $wpjobportal_row->endfeatureddate);
            // --- NEW HOOK INTEGRATION END ---
        }else{
            return WPJOBPORTAL_APPROVE_ERROR;
        }
        WPJOBPORTALincluder::getJSModel('emailtemplate')->sendMail(2, 5, $wpjobportal_id); // 2 for job,5 for reject or approve featured job
        return WPJOBPORTAL_APPROVED;
    }

    function approveQueueAllJobsModel($wpjobportal_id, $wpjobportal_actionid) {
        /*
         * *  1 for comp&gold
         * *  2 for comp&feature
         * *  3 for gold&feature
         * *  4 for All
         */
        if (!is_numeric($wpjobportal_id))
            return false;
        switch ($wpjobportal_actionid) {
            case '1':
                $wpjobportal_result = $this->approveQueueJobModel($wpjobportal_id);
                break;
            case '2':
                $wpjobportal_result = $this->approveQueueJobModel($wpjobportal_id);
                $wpjobportal_result = $this->approveQueueFeaturedJobModel($wpjobportal_id);
                break;
            case '3':
                $wpjobportal_result = $this->approveQueueFeaturedJobModel($wpjobportal_id);
                break;
            case '4':
                $wpjobportal_result = $this->approveQueueFeaturedJobModel($wpjobportal_id);
                $wpjobportal_result = $this->approveQueueJobModel($wpjobportal_id);
                break;
        }
        return $wpjobportal_result;
    }

    function rejectQueueAllJobsModel($wpjobportal_id, $wpjobportal_actionid) {
        /*
         * *  1 for comp&gold
         * *  2 for comp&feature
         * *  3 for gold&feature
         * *  4 for All
         */
        if (!is_numeric($wpjobportal_id))
            return false;
        switch ($wpjobportal_actionid) {
            case '1':
                $wpjobportal_result = $this->rejectQueueJobModel($wpjobportal_id);
                //$wpjobportal_result = $this->rejectQueueGoldJobModel($wpjobportal_id);
                break;
            case '2':
                $wpjobportal_result = $this->rejectQueueJobModel($wpjobportal_id);
                $wpjobportal_result = $this->rejectQueueFeaturedJobModel($wpjobportal_id);
                break;
            case '3':
                //$wpjobportal_result = $this->rejectQueueGoldJobModel($wpjobportal_id);
                $wpjobportal_result = $this->rejectQueueFeaturedJobModel($wpjobportal_id);
                break;
            case '4':
                //$wpjobportal_result = $this->rejectQueueGoldJobModel($wpjobportal_id);
                $wpjobportal_result = $this->rejectQueueFeaturedJobModel($wpjobportal_id);
                $wpjobportal_result = $this->rejectQueueJobModel($wpjobportal_id);
                break;
        }
        return $wpjobportal_result;
    }

    function getJobbyIdForView($wpjobportal_job_id) {
        ////Start's WOrking From There FRIDAY//31..2020
        if (is_numeric($wpjobportal_job_id) == false) return false;
        global $job_portal_theme_options;
        $query = "SELECT job.*,company.url AS companyurl,company.logofilename,company.city AS compcity,company.isfeaturedcompany,cat.cat_title , company.name as companyname, jobtype.title AS jobtypetitle, company.id As companyid, company.alias AS companyalias,company.description AS company_desc
            ,(SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE jobid = job.id AND status = 1) AS totalapply
                , jobstatus.title AS jobstatustitle";
                 if(in_array('departments', wpjobportal::$_active_addons)){
                    $query .= ", department.name AS departmentname";
                }
                $query .= " , salarytype.id AS salarytypeid
                , education.title AS educationtitle
                ,LOWER(jobtype.title) AS jobtypetit,careerlevel.title AS careerleveltitle,salarytype.title AS srangetypetitle,jobtype.color AS jobtypecolor,company.contactemail AS companyemail
                ,job.is_urgent,job.workplace_type";
                if(in_array('shortlist', wpjobportal::$_active_addons)){
                    $query .= " ,jobshort.jobid AS isshort ";
                }

        $query .= " FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply  ON jobapply.jobid = job.id
                    ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON job.jobcategory = cat.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON job.jobtype = jobtype.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobstatus` AS jobstatus ON job.jobstatus = jobstatus.id ";
                    if(in_array('departments', wpjobportal::$_active_addons)){
                        $query .= " LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_departments` AS department ON job.departmentid = department.id";
                    }

        $query .= " LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salarytype ON salarytype.id = job.salaryduration
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_heighesteducation` AS education ON job.educationid = education.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_careerlevels` AS careerlevel ON careerlevel.id = job.careerlevel ";
        if(in_array('shortlist', wpjobportal::$_active_addons)){
            $query .= "LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobshortlist` AS jobshort ON jobshort.jobid = job.id
        ";
        }
        $query .= " WHERE  job.id = " . (int) ($wpjobportal_job_id) ."";
        wpjobportal::$_data[0] = wpjobportaldb::get_row($query);
        $wpjobportal_job = wpjobportal::$_data[0];

        // No row means no job: an id that does not exist, or a query that could
        // not run. Either way the properties below were assigned straight onto
        // null, which is a fatal in PHP 8 and took the whole page down rather
        // than showing a missing job. A visitor opening a stale link should get
        // an empty view, not a critical error.
        if (!is_object(wpjobportal::$_data[0])) {
            wpjobportal::$_data[2] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2);
            wpjobportal::$_data['config'] = wpjobportal::$_config->getConfigurationByConfigForMultiple("'company', 'jobapply','social'");

            return false;
        }

        wpjobportal::$_data[0]->multicity = WPJOBPORTALincluder::getJSModel('wpjobportal')->getMultiCityDataForView($wpjobportal_job_id, 1);
        wpjobportal::$_data[0]->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView(wpjobportal::$_data[0]->compcity);
        wpjobportal::$_data[2] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2);
        $wpjobportal_string = "'company', 'jobapply','social'";
        wpjobportal::$_data['config'] = wpjobportal::$_config->getConfigurationByConfigForMultiple($wpjobportal_string);
        $wpjobportal_theme = wp_get_theme();

        $wpjobportal_layout = WPJOBPORTALrequest::getVar('wpjobportallt');
        if($wpjobportal_layout == 'viewjob'){
            if(wpjobportal::$_data[0] != '' && wpjobportal::$_data[0]->metakeywords != '' ){
                $_SESSION['m_keywords'] = wpjobportal::$_data[0]->metakeywords;
            }
        }

        if(wpjobportal::$wpjobportal_theme_chk != 0){
            // Related Jobs data
            $wpjobportal_max = $job_portal_theme_options['maximum_relatedjobs'];
            if(!is_numeric($wpjobportal_max)){
                $wpjobportal_max = 5;
            }
            $finaljobs = array();
            $relatedjobs=array();
            //var_dump($job_portal_theme_options['relatedjob_criteria_sorter']['enabled']);
            foreach($job_portal_theme_options['relatedjob_criteria_sorter']['enabled'] AS $wpjobportal_key => $wpjobportal_value){
                $wpjobportal_inquery = '';
                switch($wpjobportal_key){
                    case 'type':
                        if(wpjobportal::$_data[0]->jobtype != '' && is_numeric(wpjobportal::$_data[0]->jobtype)){
                            $wpjobportal_inquery = ' job.jobtype = ' . (int) (wpjobportal::$_data[0]->jobtype);
                        }
                    break;
                    case 'category':
                        if(wpjobportal::$_data[0]->jobcategory != '' && is_numeric(wpjobportal::$_data[0]->jobcategory)){
                            $wpjobportal_inquery = ' job.jobcategory = ' . (int) (wpjobportal::$_data[0]->jobcategory);
                        }
                    break;
                    case 'location':
                        if(wpjobportal::$_data[0]->city != ''){
                            $wpjobportal_city_ids = wpjobportaldb::prepareIn(wpjobportal::$_data[0]->city);
                            $wpjobportal_inquery = $wpjobportal_city_ids ? ' job.city IN (' . $wpjobportal_city_ids . ')' : ' 1=0 ';
                        }
                    break;
                }
                if(!empty($wpjobportal_inquery)){
                    $query = "SELECT job.id,job.title,job.alias,job.created,job.city AS jobcity,company.id AS companyid,company.url AS companyurl,company.logofilename,company.city AS compcity,company.isfeaturedcompany,cat.cat_title , company.name as companyname, jobtype.title AS jobtypetitle
                            ,job.salarytype,job.salarymin,job.salarymax,salarytype.title AS salarydurationtitle,job.currency
                            , jobstatus.title AS jobstatustitle,job.created
                            ,LOWER(jobtype.title) AS jobtypetit,job.isfeaturedjob,job.startfeatureddate,job.endfeatureddate
                            ,jobtype.color AS jobtypecolor,job.params

                    FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                    ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON job.jobcategory = cat.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes`  AS jobtype ON job.jobtype = jobtype.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobstatus` AS jobstatus ON job.jobstatus = jobstatus.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salarytype ON job.salaryduration = salarytype.id

                    WHERE job.status = 1 AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE()
                    AND ".$wpjobportal_inquery." AND job.id != " . (int) ($wpjobportal_job_id)." LIMIT " . absint($wpjobportal_max);
                    $wpjobportal_result = wpjobportaldb::get_results($query);
                    $relatedjobs = array_merge($relatedjobs, $wpjobportal_result);
                    $relatedjobs = array_map('unserialize', array_unique(array_map('serialize', $relatedjobs)));
                    if(COUNT($relatedjobs) >= $wpjobportal_max){
                        break;
                    }
                }
            }
            if(!empty($relatedjobs)){
                foreach ($relatedjobs AS $d) {
                    $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->jobcity);
                    $finaljobs[] = $d;
                }
            }
            wpjobportal::$_data['relatedjobs'] = $finaljobs;
        }
        // P-N3 (Nova, 21 Dec 2026): similar open jobs for a theme that asks for them (read only).
        if (current_theme_supports('wpjobportal-similar-jobs')) {
            $this->fillSimilarJobs($wpjobportal_job_id);
        }
        //update the job view counter
        $query = "UPDATE `" . wpjobportal::$_db->prefix . "wj_portal_jobs` SET hits = hits + 1 WHERE id = " . (int) ($wpjobportal_job_id);
        wpjobportal::$_db->query($query);
        wpjobportal::$_data['submission_type'] =  wpjobportal::$_config->getConfigValue('submission_type');
       return;
    }

    function getPackagePopupJobView(){
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'get-package-popup-job-view') ) {
            die( 'Security check Failed' );
        }
        $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
        $wpjobportal_jobapplyid = WPJOBPORTALrequest::getVar('wpjobportalid');
        $wpjobportal_subtype = wpjobportal::$_config->getConfigValue('submission_type');
        if( $wpjobportal_subtype != 3 ){
            return false;
        }
        $wpjobportal_userpackages = array();
        $wpjobportal_userpackage = apply_filters('wpjobportal_addons_credit_get_Packages_user',false,$wpjobportal_uid,'jobapply');
        if(is_array($wpjobportal_userpackage)){
            foreach($wpjobportal_userpackage as $wpjobportal_package){
                if($wpjobportal_package->jobapply == -1 || $wpjobportal_package->remjobapply > 0){ //-1 = unlimited
                    $wpjobportal_userpackages[] = $wpjobportal_package;
                }
            }
        }
        $wpjobportal_addonclass = '';
        if(WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()){
            $wpjobportal_addonclass = ' wjportal-elegant-addon-packages-popup ';
        }
        if (wpjobportal::$wpjobportal_theme_chk == 1) {
            $wpjobportal_content = '
            <div id="wpj-jp-popup-background" style="display: none;"></div>
            <div id="package-popup" class="wpj-jp-popup-wrp wpj-jp-packages-popup">
                <div class="wpj-jp-popup-cnt-wrp">
                    <i class="fas fa-times wpj-jp-popup-close-icon" data-dismiss="modal"></i>
                    <h3 class="wpj-jp-popup-heading">
                        '.esc_html(__("Select Package",'wp-job-portal')).'
                        <div class="wpj-jp-popup-desc">
                            '.esc_html(__("Please select a package first",'wp-job-portal')).'
                        </div>
                    </h3>
                    <div class="wpj-jp-popup-contentarea">
                        <div class="wpj-jp-packages-wrp">';
                            if(count($wpjobportal_userpackages) == 0  || empty($wpjobportal_userpackages)){
                                $wpjobportal_content .= WPJOBPORTALmessages::showMessage(esc_html(__("You do not have any Job Apply remaining",'wp-job-portal')),'error',1);
                            } else {
                                foreach($wpjobportal_userpackages as $wpjobportal_package){
                                    $wpjobportal_content .= '
                                        <div class="wpj-jp-pkg-item" id="package-div-'.esc_attr($wpjobportal_package->id).'" >
                                            <div class="wpj-jp-pkg-item-top">
                                                <h4 class="wpj-jp-pkg-item-title">
                                                    '.esc_html(wpjobportal::wpjobportal_getVariableValue( $wpjobportal_package->title)).'
                                                </h4>
                                            </div>
                                            <div class="wpj-jp-pkg-item-mid">
                                                <div class="wpj-jp-pkg-item-row">
                                                    <span class="wpj-jp-pkg-item-tit">
                                                        '.esc_html(__("Job Apply",'wp-job-portal')).' :
                                                    </span>
                                                    <span class="wpj-jp-pkg-item-val">
                                                        '.($wpjobportal_package->jobapply==-1 ? esc_html(__("Unlimited",'wp-job-portal')) : esc_attr($wpjobportal_package->jobapply)).'
                                                    </span>
                                                </div>
                                                <div class="wpj-jp-pkg-item-row">
                                                    <span class="wpj-jp-pkg-item-tit">
                                                        '.esc_html(__("Remaining",'wp-job-portal')).' :
                                                    </span>
                                                    <span class="wpj-jp-pkg-item-val">
                                                        '.($wpjobportal_package->jobapply==-1 ? esc_html(__("Unlimited",'wp-job-portal')) : esc_attr($wpjobportal_package->remjobapply)).'
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="wpj-jp-pkg-item-btm">
                                                <a href="#" class="wpj-jp-outline-btn wpj-jp-block-btn" onclick="selectPackage('.esc_attr($wpjobportal_package->id).');" title="'.esc_attr(__("Select package",'wp-job-portal')).'">
                                                    '.esc_html(__("Select Package",'wp-job-portal')).'
                                                </a>
                                            </div>
                                        </div>
                                    ';
                                }
                            }
                        $wpjobportal_content .= '</div>
                        <div class="wpj-jp-popup-msgs" id="wjportal-package-message"> </div>
                    </div>';
                    if(count($wpjobportal_userpackages) != 0  && !empty($wpjobportal_userpackages)){
                        $wpjobportal_content .= '
                        <div class="wpj-jp-visitor-msg-btn-wrp">
                            <input type="hidden" id="wpjobportal_packageid" name="wpjobportal_packageid">
                            <input type="submit" rel="button" id="jsre_featured_button" class="wpj-jp-visitor-msg-btn" onclick="getApplyNowByJobid('. esc_attr($wpjobportal_jobapplyid) .','.wpjobportal::wpjobportal_getPageid().','.$wpjobportal_package->id.')" value="'.esc_attr(__('Apply on This Job','wp-job-portal')).'"  data-dismiss="modal" disabled/>
                        </div>';
                    }
                    $wpjobportal_content .= '
                </div>
            </div>';
        } else {
            $wpjobportal_content = '
            <div id="wjportal-popup-background" style="display: none;"></div>
            <div id="package-popup" class="wjportal-popup-wrp wjportal-packages-popup '.$wpjobportal_addonclass.'">
                <div class="wjportal-popup-cnt">
                    <img id="wjportal-popup-close-btn" alt="' . esc_attr__('Close', 'wp-job-portal') . '" src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'includes/images/popup-close.png">
                    <div class="wjportal-popup-title">
                        '.esc_html(__("Select Package",'wp-job-portal')).'
                        <div class="wjportal-popup-title3">
                            '.esc_html(__("Please select a package first",'wp-job-portal')).'
                        </div>
                    </div>
                    <div class="wjportal-popup-contentarea">
                        <div class="wjportal-packages-wrp">';
                            if(count($wpjobportal_userpackages) == 0  || empty($wpjobportal_userpackages)){
                                $wpjobportal_content .= WPJOBPORTALmessages::showMessage(esc_html(__("You do not have any Job Apply remaining",'wp-job-portal')),'error',1);
                            } else {
                                foreach($wpjobportal_userpackages as $wpjobportal_package){
                                    $wpjobportal_content .= '
                                        <div class="wjportal-pkg-item" id="package-div-'.esc_attr($wpjobportal_package->id).'" >
                                            <div class="wjportal-pkg-item-top">
                                                <div class="wjportal-pkg-item-title">
                                                    '.$wpjobportal_package->title.'
                                                </div>
                                            </div>
                                            <div class="wjportal-pkg-item-btm">
                                                <div class="wjportal-pkg-item-row">
                                                    <span class="wjportal-pkg-item-tit">
                                                        '.esc_html(__("Job Apply",'wp-job-portal')).' :
                                                    </span>
                                                    <span class="wjportal-pkg-item-val">
                                                        '.($wpjobportal_package->jobapply==-1 ? esc_html(__("Unlimited",'wp-job-portal')) : esc_attr($wpjobportal_package->jobapply)).'
                                                    </span>
                                                </div>
                                                <div class="wjportal-pkg-item-row">
                                                    <span class="wjportal-pkg-item-tit">
                                                        '.esc_html(__("Remaining",'wp-job-portal')).' :
                                                    </span>
                                                    <span class="wjportal-pkg-item-val">
                                                        '.($wpjobportal_package->jobapply==-1 ? esc_html(__("Unlimited",'wp-job-portal')) : esc_attr($wpjobportal_package->remjobapply)).'
                                                    </span>
                                                </div>
                                                <div class="wjportal-pkg-item-btn-row">
                                                    <a href="#" class="wjportal-pkg-item-btn" onclick="selectPackage('.esc_attr($wpjobportal_package->id).');">
                                                        '.esc_html(__("Select Package",'wp-job-portal')).'
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    ';
                                }
                                /*$wpjobportal_content .= '<div class="wjportal-pkg-help-txt">
                                        '.esc_html(__("Click on package to select one",'wp-job-portal')).'
                                        </div>';*/
                            }
                        $wpjobportal_content .= '</div>
                        <div class="wjportal-popup-msgs" id="wjportal-package-message"> </div>
                    </div>
                    <div class="wjportal-visitor-msg-btn-wrp">
                        <input type="hidden" id="wpjobportal_packageid" name="wpjobportal_packageid">
                        <input type="submit" selected_pack="0" rel="button" id="jsre_featured_button" class="wjportal-visitor-msg-btn disabled" onclick="hidePackagePopupForJobApply()" value="'.esc_html(__('Apply on This Job','wp-job-portal')).'"  data-dismiss="modal" disabled/>
                    </div>
                </div>
            </div>';
        }
        echo wp_kses($wpjobportal_content, WPJOBPORTAL_ALLOWED_TAGS);
        exit();
    }

    function checkAlreadyAppliedJob($wpjobportal_jobid, $wpjobportal_uid) {
        if (!is_numeric($wpjobportal_jobid))
            return false;
        if (!is_numeric($wpjobportal_uid))
            return false;
        unset($wpjobportal_result);
        $query = "SELECT COUNT(id) as no,status FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE jobid = " . (int) ($wpjobportal_jobid) . " AND uid = " . (int) ($wpjobportal_uid);
        $wpjobportal_result = wpjobportal::$_db->get_row($query);
        return $wpjobportal_result;
    }

    function getJobTitleById($wpjobportal_id) {
        if (!is_numeric($wpjobportal_id))
            return false;
        $query = "SELECT job.title FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job WHERE job.id = " . (int) ($wpjobportal_id);
        $wpjobportal_jobname = wpjobportal::$_db->get_var($query);
        return $wpjobportal_jobname;
    }

    function getJobsExpiryStatus($wpjobportal_jobid) {
        if (!is_numeric($wpjobportal_jobid))
            return false;
        $wpjobportal_curdate = date_i18n('Y-m-d');
        $query = wpjobportal::$_db->prepare("SELECT job.id
        FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
        WHERE job.status = 1 AND job.stoppublishing >= %s
        AND job.id = %d", $wpjobportal_curdate, $wpjobportal_jobid);
        $wpjobportal_result = wpjobportal::$_db->get_var($query);
        if ($wpjobportal_result == null) {
            return false;
        } else {
            return true;
        }
    }


    function getJobPay($wpjobportal_jobid){
        if (!is_numeric($wpjobportal_jobid))
            return false;
        $wpjobportal_curdate = date_i18n('Y-m-d');
        $query = "SELECT job.id
        FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
        WHERE job.status = 3
        AND job.id =" . (int) ($wpjobportal_jobid);
        $wpjobportal_result = wpjobportal::$_db->get_var($query);
        if ($wpjobportal_result == null) {
            return false;
        } else {
            return true;
        }

    }

    function getJobbyId($wpjobportal_jobid) {
        if ($wpjobportal_jobid) {
            if (!is_numeric($wpjobportal_jobid))
                return false;
            $query = "SELECT job.* ,cat.cat_title
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON job.jobcategory = cat.id
                WHERE job.id = " . (int) ($wpjobportal_jobid);
            wpjobportal::$_data[0] = wpjobportaldb::get_row($query);
        } else {
            // A new job starts empty: a job list higher up on the same page leaves its jobs here.
            unset(wpjobportal::$_data[0]);
        }
        $this->restoreJobDraft($wpjobportal_jobid);
        if (isset(wpjobportal::$_data[0])) {
            wpjobportal::$_data[0]->multicity = wpjobportal::$_common->getMultiSelectEdit($wpjobportal_jobid, 1);
            wpjobportal::$_data[0]->jobtags = wpjobportal::$_common->makeFilterdOrEditedTagsToReturn( wpjobportal::$_data[0]->tags );
        }
       wpjobportal::$_data[2] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2); // job fields
    }

    /*
     * D-7: a job form whose save failed comes back with what was typed.
     *
     * The values are kept for ten minutes per signed-in user (visitors share
     * user 0, so they are not kept) as JSON, so 4-byte characters survive even
     * where the options table cannot store them, and are put back once.
     */
    private function jobDraftKey() {
        $uid = get_current_user_id();
        return $uid ? 'wpjobportal_job_draft_' . $uid : '';
    }

    function keepJobDraft($wpjobportal_data) {
        $key = $this->jobDraftKey();
        if ($key === '' || !is_array($wpjobportal_data)) {
            return;
        }
        $keep = array();
        foreach ($wpjobportal_data as $k => $v) {
            if (in_array($k, array('_wpnonce', 'action', 'form_request', 'task', 'save'), true)) {
                continue;
            }
            $keep[$k] = $v;
        }
        set_transient($key, wp_json_encode($keep), 10 * MINUTE_IN_SECONDS);
    }

    private function restoreJobDraft($wpjobportal_jobid) {
        $key = $this->jobDraftKey();
        $json = $key !== '' ? get_transient($key) : false;
        if (!is_string($json) || $json === '') {
            return;
        }
        $draft = json_decode($json, true);
        // Only into the same job (or a new one when the failed save was new).
        if (!is_array($draft) || (int) (isset($draft['id']) ? $draft['id'] : 0) !== (int) $wpjobportal_jobid) {
            return;
        }
        delete_transient($key);
        if (!isset(wpjobportal::$_data[0]) || !is_object(wpjobportal::$_data[0])) {
            wpjobportal::$_data[0] = new stdClass();
        }
        foreach ($draft as $k => $v) {
            if (is_scalar($v) || $v === null) {
                wpjobportal::$_data[0]->{$k} = $v;
            }
        }
        if (!isset(wpjobportal::$_data[0]->tags)) {
            wpjobportal::$_data[0]->tags = '';
        }
        wpjobportal::$_data['job_draft_restored'] = 1;
    }

    /*
     * D-7: emoji and other 4-byte characters cannot be stored in utf8 (utf8mb3)
     * columns until the tables move to utf8mb4 (W-15). Say so before the insert
     * instead of letting the database reject the row.
     */
    function hasUnstorableCharacters($wpjobportal_data) {
        $charset = wpjobportal::$_db->get_col_charset(wpjobportal::$_db->prefix . 'wj_portal_jobs', 'title');
        if (!is_string($charset) || $charset === 'utf8mb4') {
            return false;
        }
        foreach ((array) $wpjobportal_data as $v) {
            if (is_string($v) && preg_match('/[\x{10000}-\x{10FFFF}]/u', $v)) {
                return true;
            }
        }
        return false;
    }

    /**
     * D-8: whether the site should treat a job as closed to applications: its
     * hiring status takes no applications (Closed, On hold; jobstatus model
     * getClosedStatusIds()) or its closing date has passed.
     * The same rule the apply handler enforces (S-2), for what the pages show.
     *
     * @param object $job Needs jobstatus; stoppublishing when known.
     * @return bool
     */
    function isJobClosedForApplications($job) {
        if (!is_object($job)) {
            return false;
        }
        $closed = WPJOBPORTALincluder::getJSModel('jobstatus')->getClosedStatusIds();
        if (isset($job->jobstatus) && in_array((int) $job->jobstatus, $closed, true)) {
            return true;
        }
        if (!empty($job->stoppublishing) && strtotime((string) $job->stoppublishing)) {
            return date_i18n('Y-m-d', strtotime((string) $job->stoppublishing)) < date_i18n('Y-m-d');
        }
        return false;
    }

    /** D-8: the closed label shown instead of every apply button and form. */
    function closedJobLabel() {
        return '<span class="wjportal-job-closed-label">' . esc_html(__('No longer accepting applications', 'wp-job-portal')) . '</span>';
    }

    function getJobForApply($wpjobportal_jobid) {
        $wpjobportal_data = array();
        if ($wpjobportal_jobid) {
            if (!is_numeric($wpjobportal_jobid))
                return false;
            $query = "SELECT job.* ,cat.cat_title, jobtype.title AS jobtypetitle, company.name AS companyname,company.logofilename ,company.id AS companyid,salaryrangetype.title AS salaryrangetype,jobtype.color AS jobtypecolor,salaryrangetype.title AS srangetypetitle
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON job.jobcategory = cat.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON job.jobtype = jobtype.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                WHERE job.id = " . (int) ($wpjobportal_jobid);
            $wpjobportal_data = wpjobportaldb::get_row($query);
        }
        return $wpjobportal_data;
        if (isset(wpjobportal::$_data[0])) {
            wpjobportal::$_data[0]->multicity = wpjobportal::$_common->getMultiSelectEdit($wpjobportal_jobid, 1);
            wpjobportal::$_data[0]->jobtags = wpjobportal::$_common->makeFilterdOrEditedTagsToReturn( wpjobportal::$_data[0]->tags );
        }
       wpjobportal::$_data[2] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2); // job fields
    }

    function sorting() {
        $wpjobportal_pagenum = WPJOBPORTALrequest::getVar('pagenum');
        wpjobportal::$_data['sorton'] = isset(wpjobportal::$_search['jobs']['sorton']) ? wpjobportal::$_search['jobs']['sorton'] : 6;
        wpjobportal::$_data['sortby'] = isset(wpjobportal::$_search['jobs']['sortby']) ? wpjobportal::$_search['jobs']['sortby'] : 2;
        switch (wpjobportal::$_data['sorton']) {
            case 6: // created
                wpjobportal::$_data['sorting'] = ' job.created ';
                break;
            case 2: // company name
                wpjobportal::$_data['sorting'] = ' company.name ';
                break;
            case 3: // category
                wpjobportal::$_data['sorting'] = ' cat.cat_title ';
                break;
            case 5: // location
                wpjobportal::$_data['sorting'] = ' city.name ';
                break;
            case 7: // status
                wpjobportal::$_data['sorting'] = ' job.jobstatus ';
                break;
            case 1: // job title
                wpjobportal::$_data['sorting'] = ' job.title ';
                break;
            case 4: // job type
                wpjobportal::$_data['sorting'] = ' jobtype.title ';
                break;
            case 8:
                wpjobportal::$_data['sorting'] = ' job.salarymax ';
                break;
            default:
                // sorton arrives from the request and is not range-checked.
                // Without this the column is never set and the query goes out
                // as "ORDER BY  DESC".
                wpjobportal::$_data['sorting'] = ' job.created ';
                break;
        }
        if (wpjobportal::$_data['sortby'] == 1) {
            wpjobportal::$_data['sorting'] .= ' ASC ';
        } else {
            wpjobportal::$_data['sorting'] .= ' DESC ';
        }
        wpjobportal::$_data['combosort'] = wpjobportal::$_data['sorton'];
        //die(wpjobportal::$_data['combosort']);
    }

    function checkLinks($wpjobportal_name) {
        if(isset(wpjobportal::$wpjobportal_data['fields'])){
            foreach (wpjobportal::$wpjobportal_data['fields'] as $wpjobportal_field) {
                $wpjobportal_array =  array();
                $wpjobportal_array[0] = 0;
                switch ($wpjobportal_field->field) {
                    case $wpjobportal_name:
                    if($wpjobportal_field->showonlisting == 1){
                        $wpjobportal_array[0] = 1;
                        $wpjobportal_array[1] =  $wpjobportal_field->fieldtitle;
                    }
                    return $wpjobportal_array;
                    break;
                }
            }
            return $wpjobportal_array;
        }else{
            return '';
        }
    }

    function getAllJobs() {
        //die('abc');
        $this->sorting();
        //filters

        $jobs_search = isset(wpjobportal::$_search['jobs']) ? wpjobportal::$_search['jobs'] : [];

        $wpjobportal_searchtitle = isset($jobs_search['searchtitle']) ? $jobs_search['searchtitle'] : null;
        $wpjobportal_searchcompany = isset($jobs_search['searchcompany']) ? $jobs_search['searchcompany'] : null;
        $wpjobportal_searchjobcategory = isset($jobs_search['searchjobcategory']) ? $jobs_search['searchjobcategory'] : null;
        $wpjobportal_searchjobtype = isset($jobs_search['searchjobtype']) ? $jobs_search['searchjobtype'] : null;
        $wpjobportal_status = isset($jobs_search['status']) ? $jobs_search['status'] : null;
        $featured = isset($jobs_search['featured']) ? $jobs_search['featured'] : null;
        $wpjobportal_datestart = isset($jobs_search['datestart'])  ? $jobs_search['datestart'] : null;
        $wpjobportal_dateend = isset($jobs_search['dateend']) ? $jobs_search['dateend'] : null;
        $location = isset($jobs_search['location']) ? $jobs_search['location'] : null;

        wpjobportal::$_data['filter']['searchtitle'] = $wpjobportal_searchtitle;
        wpjobportal::$_data['filter']['searchcompany'] = $wpjobportal_searchcompany;
        wpjobportal::$_data['filter']['searchjobcategory'] = $wpjobportal_searchjobcategory;
        wpjobportal::$_data['filter']['searchjobtype'] = $wpjobportal_searchjobtype;
        wpjobportal::$_data['filter']['status'] = $wpjobportal_status;
        wpjobportal::$_data['filter']['featured'] = $featured;
        wpjobportal::$_data['filter']['datestart'] = $wpjobportal_datestart;
        wpjobportal::$_data['filter']['dateend'] = $wpjobportal_dateend;
        wpjobportal::$_data['filter']['location'] = $location;

        if ($wpjobportal_searchjobcategory)
            if (is_numeric($wpjobportal_searchjobcategory) == false)
                return false;
        if ($wpjobportal_searchjobtype)
            if (is_numeric($wpjobportal_searchjobtype) == false)
                return false;
        if ($wpjobportal_status)
            if (is_numeric($wpjobportal_status) == false)
                return false;

        $this->checkCall();
        $wpjobportal_curdate = gmdate('Y-m-d');
        $wpjobportal_inquery = "";
        if ($wpjobportal_searchtitle)
            $wpjobportal_inquery .= $this->everyWordQuery($wpjobportal_searchtitle);
        if ($wpjobportal_searchcompany)
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND LOWER(company.name) LIKE LOWER(%s)", wpjobportaldb::like($wpjobportal_searchcompany));
        if ($wpjobportal_searchjobcategory && is_numeric($wpjobportal_searchjobcategory))
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.jobcategory = %d", $wpjobportal_searchjobcategory);
        if ($wpjobportal_searchjobtype && is_numeric($wpjobportal_searchjobtype))
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.jobtype = %d", $wpjobportal_searchjobtype);
        if ($wpjobportal_dateend != null){
            $wpjobportal_dateend = gmdate('Y-m-d',strtotime($wpjobportal_dateend));
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND DATE(job.created) <= %s", $wpjobportal_dateend);
        }
        if ($wpjobportal_datestart != null){
            $wpjobportal_datestart = gmdate('Y-m-d',strtotime($wpjobportal_datestart));
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND DATE(job.created) >= %s", $wpjobportal_datestart);
        }
        if ($wpjobportal_status != null && is_numeric($wpjobportal_status))
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.status = %d", $wpjobportal_status);
        if ($featured != null)
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.isfeaturedjob = 1 AND DATE(job.startfeatureddate) <= %s AND DATE(job.endfeatureddate) >= %s", $wpjobportal_curdate, $wpjobportal_curdate);
        if ($location != null)
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND city.name LIKE %s", wpjobportaldb::like($location));

        $query = "SELECT COUNT(job.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = (SELECT cityid FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` WHERE jobid = job.id ORDER BY id DESC LIMIT 1)
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                WHERE job.status != 0 ";
        $query.=$wpjobportal_inquery;

        $wpjobportal_total = wpjobportaldb::get_var($query);
        wpjobportal::$_data['total'] = $wpjobportal_total;
        wpjobportal::$_data[1] = WPJOBPORTALpagination::getPagination($wpjobportal_total);

        //Data
        $query = "SELECT job.*, cat.cat_title, jobtype.title AS jobtypetitle, company.name AS companyname ,company.logofilename AS logo ,company.id AS companyid,salaryrangetype.title AS salaryrangetype
                    ,jobtype.color AS jobtypecolor, job.workplace_type, job.is_urgent,
                ( SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE jobid = job.id AND status = 1) AS totalresume
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON job.jobcategory = cat.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON job.jobtype = jobtype.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = (SELECT cityid FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` WHERE jobid = job.id ORDER BY id DESC LIMIT 1)
                WHERE job.status != 0";
        $query.=$wpjobportal_inquery;
        $query.= " ORDER BY" . wpjobportal::$_data['sorting'];
        $query .= wpjobportal::$_db->prepare(" LIMIT %d,%d", WPJOBPORTALpagination::$_offset, WPJOBPORTALpagination::$_limit);

        wpjobportal::$_data[0] = wpjobportaldb::get_results($query);
        wpjobportal::$wpjobportal_data['fields'] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforView(2);
        wpjobportal::$_data['config'] = wpjobportal::$_config->getConfigByFor('job');

        return;
    }

    /**
     * The admin Jobs list (design 4): one page of jobs for the chosen view,
     * search and filters, plus the counts behind the status chips and the
     * options the filters offer. Everything is read from plain query values,
     * so a filtered list can be bookmarked or shared.
     *
     * Views: all, open (approved, inside its dates, not closed), closed
     * (Closed, On hold), waiting (waiting for approval), expired.
     * The search matches every word, in any order, in the title, company,
     * category or location.
     *
     * Leaves its result in wpjobportal::$_data['joblist'].
     */
    function getAdminJobList() {
        $wpjobportal_db = wpjobportal::$_db;
        $wpjobportal_prefix = $wpjobportal_db->prefix . 'wj_portal_';
        $wpjobportal_get = function ($wpjobportal_key) {
            return trim((string) WPJOBPORTALrequest::getVar($wpjobportal_key, 'get', ''));
        };
        $wpjobportal_closed = WPJOBPORTALincluder::getJSModel('jobstatus')->getClosedStatusIds();
        $wpjobportal_closed_in = implode(',', $wpjobportal_closed ? $wpjobportal_closed : array(0));
        $wpjobportal_in_window = "job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE()";
        $wpjobportal_views = array(
            'all' => '1=1',
            'open' => "job.status = 1 AND " . $wpjobportal_in_window . " AND job.jobstatus NOT IN (" . $wpjobportal_closed_in . ")",
            'closed' => "job.jobstatus IN (" . $wpjobportal_closed_in . ")",
            'waiting' => "job.status = 0",
            'expired' => "job.stoppublishing < CURDATE()",
            // W-20: the Dashboard's "close in the next 7 days" link, and a tab of its own.
            'closing' => "job.status = 1 AND " . $wpjobportal_in_window . " AND job.jobstatus NOT IN (" . $wpjobportal_closed_in . ") AND DATE(job.stoppublishing) <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)",
            // Needs attention: accepting applicants for a week or more, and nobody has applied.
            'attention' => "job.status = 1 AND " . $wpjobportal_in_window . " AND job.jobstatus NOT IN (" . $wpjobportal_closed_in . ") AND DATE(job.created) <= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND NOT EXISTS (SELECT 1 FROM `" . $wpjobportal_prefix . "jobapply` AS att WHERE att.jobid = job.id AND att.status = 1)",
        );

        $wpjobportal_filter = array(
            'view' => isset($wpjobportal_views[$wpjobportal_get('view')]) ? $wpjobportal_get('view') : 'all',
            'q' => $wpjobportal_get('q'),
            'cat' => absint($wpjobportal_get('cat')),
            'type' => absint($wpjobportal_get('type')),
            'loc' => absint($wpjobportal_get('loc')),
            'company' => absint($wpjobportal_get('company')),
            'stat' => in_array($wpjobportal_get('stat'), array('1', '0', '-1', '3'), true) ? $wpjobportal_get('stat') : '',
            'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $wpjobportal_get('from')) ? $wpjobportal_get('from') : '',
            'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $wpjobportal_get('to')) ? $wpjobportal_get('to') : '',
            'featured' => $wpjobportal_get('featured') === '1' ? '1' : '',
            'sort' => $wpjobportal_get('sort'),
            // Rows per page; empty = the site's default page size.
            'per' => in_array($wpjobportal_get('per'), array('10', '20', '50', '100'), true) ? $wpjobportal_get('per') : '',
        );

        // Sort: key|direction. The column list is fixed here, never taken from the request.
        $wpjobportal_sorts = array(
            'posted' => 'job.created', 'exp' => 'job.stoppublishing', 'apps' => 'totalapps',
            'title' => 'job.title', 'company' => 'company.name', 'cat' => 'cat.cat_title',
            'loc' => 'city.name', 'type' => 'jobtype.title', 'stat' => 'job.status',
        );
        $wpjobportal_sort_parts = explode('|', $wpjobportal_filter['sort']);
        $wpjobportal_sort_key = isset($wpjobportal_sorts[$wpjobportal_sort_parts[0]]) ? $wpjobportal_sort_parts[0] : 'posted';
        $wpjobportal_sort_dir = (isset($wpjobportal_sort_parts[1]) && $wpjobportal_sort_parts[1] === '1') ? 'ASC' : 'DESC';
        if ($wpjobportal_filter['sort'] === '') {
            $wpjobportal_sort_dir = 'DESC';
        }
        $wpjobportal_filter['sort'] = $wpjobportal_sort_key . '|' . ($wpjobportal_sort_dir === 'ASC' ? '1' : '-1');

        $wpjobportal_from = " FROM `" . $wpjobportal_prefix . "jobs` AS job
            LEFT JOIN `" . $wpjobportal_prefix . "companies` AS company ON company.id = job.companyid
            LEFT JOIN `" . $wpjobportal_prefix . "categories` AS cat ON cat.id = job.jobcategory
            LEFT JOIN `" . $wpjobportal_prefix . "jobtypes` AS jobtype ON jobtype.id = job.jobtype
            LEFT JOIN `" . $wpjobportal_prefix . "salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
            LEFT JOIN `" . $wpjobportal_prefix . "jobstatus` AS hiring ON hiring.id = job.jobstatus
            LEFT JOIN `" . $wpjobportal_prefix . "cities` AS city ON city.id = (SELECT cityid FROM `" . $wpjobportal_prefix . "jobcities` WHERE jobid = job.id ORDER BY id DESC LIMIT 1)";

        $wpjobportal_where = array();
        foreach (preg_split('/\s+/', $wpjobportal_filter['q'], -1, PREG_SPLIT_NO_EMPTY) as $wpjobportal_word) {
            $wpjobportal_like = '%' . $wpjobportal_db->esc_like($wpjobportal_word) . '%';
            $wpjobportal_where[] = $wpjobportal_db->prepare('(job.title LIKE %s OR company.name LIKE %s OR cat.cat_title LIKE %s OR city.name LIKE %s)', $wpjobportal_like, $wpjobportal_like, $wpjobportal_like, $wpjobportal_like);
        }
        if ($wpjobportal_filter['cat']) {
            $wpjobportal_where[] = $wpjobportal_db->prepare('job.jobcategory = %d', $wpjobportal_filter['cat']);
        }
        if ($wpjobportal_filter['type']) {
            $wpjobportal_where[] = $wpjobportal_db->prepare('job.jobtype = %d', $wpjobportal_filter['type']);
        }
        if ($wpjobportal_filter['loc']) {
            $wpjobportal_where[] = $wpjobportal_db->prepare("job.id IN (SELECT jobid FROM `" . $wpjobportal_prefix . "jobcities` WHERE cityid = %d)", $wpjobportal_filter['loc']);
        }
        if ($wpjobportal_filter['company']) {
            $wpjobportal_where[] = $wpjobportal_db->prepare('job.companyid = %d', $wpjobportal_filter['company']);
        }
        if ($wpjobportal_filter['stat'] !== '') {
            $wpjobportal_where[] = $wpjobportal_db->prepare('job.status = %d', (int) $wpjobportal_filter['stat']);
        }
        if ($wpjobportal_filter['from'] !== '') {
            $wpjobportal_where[] = $wpjobportal_db->prepare('DATE(job.created) >= %s', $wpjobportal_filter['from']);
        }
        if ($wpjobportal_filter['to'] !== '') {
            $wpjobportal_where[] = $wpjobportal_db->prepare('DATE(job.created) <= %s', $wpjobportal_filter['to']);
        }
        if ($wpjobportal_filter['featured'] === '1') {
            $wpjobportal_where[] = 'job.isfeaturedjob = 1 AND DATE(job.startfeatureddate) <= CURDATE() AND DATE(job.endfeatureddate) >= CURDATE()';
        }
        $wpjobportal_filters_sql = $wpjobportal_where ? ' AND ' . implode(' AND ', $wpjobportal_where) : '';
        $wpjobportal_view_sql = ' AND ' . $wpjobportal_views[$wpjobportal_filter['view']];

        // Chip counts: the whole site, in one pass.
        $wpjobportal_count_cols = array();
        foreach ($wpjobportal_views as $wpjobportal_view => $wpjobportal_condition) {
            $wpjobportal_count_cols[] = 'SUM(CASE WHEN ' . $wpjobportal_condition . ' THEN 1 ELSE 0 END) AS `' . $wpjobportal_view . '`';
        }
        $wpjobportal_counts = (array) $wpjobportal_db->get_row('SELECT ' . implode(', ', $wpjobportal_count_cols) . " FROM `" . $wpjobportal_prefix . "jobs` AS job", ARRAY_A);
        $wpjobportal_counts = array_map('absint', $wpjobportal_counts);

        $wpjobportal_total = absint($wpjobportal_db->get_var('SELECT COUNT(job.id)' . $wpjobportal_from . ' WHERE 1=1' . $wpjobportal_view_sql . $wpjobportal_filters_sql));
        if ($wpjobportal_filter['per'] !== '') {
            WPJOBPORTALpagination::setLimit((int) $wpjobportal_filter['per']);
        }
        $wpjobportal_pagination = WPJOBPORTALpagination::getPagination($wpjobportal_total);

        $wpjobportal_rows = (array) $wpjobportal_db->get_results(
            "SELECT job.id, job.title, job.alias, job.uid, job.status, job.jobstatus, job.created, job.startpublishing, job.stoppublishing,
                job.isfeaturedjob, job.startfeatureddate, job.endfeatureddate, job.city, job.salarytype, job.salarymin, job.salarymax,
                job.currency, job.workplace_type, job.is_urgent, job.hits, job.noofjobs, job.hidesalaryrange,
                company.id AS companyid, company.name AS companyname, company.logofilename AS logo,
                cat.cat_title, jobtype.title AS jobtypetitle, salaryrangetype.title AS salaryrangetype, hiring.title AS hiringstatus,
                CONCAT(job.alias, '-', job.id) AS jobaliasid,
                (SELECT COUNT(id) FROM `" . $wpjobportal_prefix . "jobapply` WHERE jobid = job.id AND status = 1) AS totalapps,
                (SELECT COUNT(id) FROM `" . $wpjobportal_prefix . "jobapply` WHERE jobid = job.id AND status = 1 AND action_status = 1) AS newapps,
                (SELECT COUNT(id) FROM `" . $wpjobportal_prefix . "jobapply` WHERE jobid = job.id AND status = 1 AND resumeview = 0) AS notopened,
                (SELECT COUNT(id) FROM `" . $wpjobportal_prefix . "jobapply` WHERE jobid = job.id AND status = 4) AS withdrawn,
                (" . $wpjobportal_in_window . ") AS inwindow, (job.stoppublishing < CURDATE()) AS isexpired,
                DATEDIFF(DATE(job.stoppublishing), CURDATE()) AS daysleft,
                DATEDIFF(CURDATE(), DATE(job.created)) AS daysopen,
                GREATEST(1, DATEDIFF(DATE(job.stoppublishing), DATE(job.startpublishing))) AS windowdays"
            . $wpjobportal_from . ' WHERE 1=1' . $wpjobportal_view_sql . $wpjobportal_filters_sql
            . ' ORDER BY ' . $wpjobportal_sorts[$wpjobportal_sort_key] . ' ' . $wpjobportal_sort_dir . ', job.id DESC'
            . $wpjobportal_db->prepare(' LIMIT %d, %d', WPJOBPORTALpagination::$_offset, WPJOBPORTALpagination::$_limit)
        );

        // Filter options: only values the site's jobs use.
        $wpjobportal_options = array(
            'types' => (array) $wpjobportal_db->get_results("SELECT DISTINCT jobtype.id, jobtype.title FROM `" . $wpjobportal_prefix . "jobs` AS job INNER JOIN `" . $wpjobportal_prefix . "jobtypes` AS jobtype ON jobtype.id = job.jobtype ORDER BY jobtype.title"),
            'locations' => (array) $wpjobportal_db->get_results("SELECT DISTINCT city.id, city.name FROM `" . $wpjobportal_prefix . "jobcities` AS jc INNER JOIN `" . $wpjobportal_prefix . "cities` AS city ON city.id = jc.cityid ORDER BY city.name"),
            'companies' => (array) $wpjobportal_db->get_results("SELECT DISTINCT company.id, company.name FROM `" . $wpjobportal_prefix . "jobs` AS job INNER JOIN `" . $wpjobportal_prefix . "companies` AS company ON company.id = job.companyid ORDER BY company.name"),
            'categories' => (array) $wpjobportal_db->get_results("SELECT id, cat_title AS title FROM `" . $wpjobportal_prefix . "categories` WHERE isactive = 1 ORDER BY cat_title"),
        );

        $wpjobportal_job_ids = array_map('absint', wp_list_pluck($wpjobportal_rows, 'id'));

        wpjobportal::$_data['joblist'] = array(
            'rows' => $wpjobportal_rows,
            'pipelines' => $this->getAdminJobPipelines($wpjobportal_job_ids),
            'notopened' => absint($wpjobportal_db->get_var("SELECT COUNT(id) FROM `" . $wpjobportal_prefix . "jobapply` WHERE status = 1 AND resumeview = 0")),
            'total' => $wpjobportal_total,
            'counts' => $wpjobportal_counts,
            'filter' => $wpjobportal_filter,
            'options' => $wpjobportal_options,
            'pagination' => $wpjobportal_pagination,
            'closed_statuses' => $wpjobportal_closed,
            'config' => wpjobportal::$_config->getConfigByFor('job'),
        );
        // The add-on row actions (Feature, Copy) read the job config from here.
        wpjobportal::$_data['config'] = wpjobportal::$_data['joblist']['config'];
    }

    /**
     * Where each job's active applications are in the hiring process, for the
     * Pipeline column and the preview panel of the admin Jobs list.
     *
     * The core answer uses each application's status (Inbox, Short listed,
     * Hired, Rejected, Spam). Recruit Suite replaces it with the company's own
     * stages through the 'wpjobportal_admin_jobs_pipeline' filter.
     *
     * @param int[] $job_ids Jobs on the current page.
     * @return array job id => list of array('slug', 'label', 'color', 'count'), in hiring order.
     */
    function getAdminJobPipelines($job_ids) {
        $job_ids = array_values(array_filter(array_map('absint', (array) $job_ids)));
        $pipelines = array();
        if (empty($job_ids)) {
            return $pipelines;
        }
        $statuses = array(
            WPJOBPORTAL_Application_Status::INBOX => array('inbox', '#64748b'),
            WPJOBPORTAL_Application_Status::SHORTLISTED => array('shortlisted', '#2563eb'),
            WPJOBPORTAL_Application_Status::HIRED => array('hired', '#059669'),
            WPJOBPORTAL_Application_Status::REJECTED => array('rejected', '#dc2626'),
            WPJOBPORTAL_Application_Status::SPAM => array('spam', '#475569'),
        );
        $labels = WPJOBPORTAL_Application_Status::employer_labels();
        $counts = array();
        $placeholders = implode(',', array_fill(0, count($job_ids), '%d'));
        $query = wpjobportal::$_db->prepare(
            "SELECT jobid, action_status, COUNT(id) AS total FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply`
            WHERE status = 1 AND jobid IN (" . $placeholders . ") GROUP BY jobid, action_status",
            $job_ids
        );
        foreach ((array) wpjobportal::$_db->get_results($query) as $row) {
            $status = isset($statuses[(int) $row->action_status]) ? (int) $row->action_status : WPJOBPORTAL_Application_Status::INBOX;
            $key = (int) $row->jobid;
            $counts[$key][$status] = (isset($counts[$key][$status]) ? $counts[$key][$status] : 0) + (int) $row->total;
        }
        foreach ($job_ids as $job_id) {
            $pipelines[$job_id] = array();
            foreach ($statuses as $status => $info) {
                $pipelines[$job_id][] = array(
                    'slug' => $info[0],
                    'label' => $labels[$status],
                    'color' => $info[1],
                    'count' => isset($counts[$job_id][$status]) ? $counts[$job_id][$status] : 0,
                );
            }
        }
        /**
         * Filters the hiring stages shown for each job on the admin Jobs list.
         *
         * @param array $pipelines job id => list of array('slug', 'label', 'color', 'count').
         * @param int[] $job_ids   Jobs on the current page.
         */
        return (array) apply_filters('wpjobportal_admin_jobs_pipeline', $pipelines, $job_ids);
    }

    /**
     * Close jobs to new applicants, or reopen them with the default hiring
     * status. Returns how many jobs changed.
     */
    function setJobsClosed($wpjobportal_ids, $wpjobportal_close) {
        $wpjobportal_ids = array_values(array_filter(array_map('absint', (array) $wpjobportal_ids)));
        if (empty($wpjobportal_ids)) {
            return 0;
        }
        $wpjobportal_prefix = wpjobportal::$_db->prefix . 'wj_portal_';
        $wpjobportal_closed = WPJOBPORTALincluder::getJSModel('jobstatus')->getClosedStatusIds();
        if ($wpjobportal_close) {
            $wpjobportal_status = $wpjobportal_closed ? $wpjobportal_closed[0] : 3;
        } else {
            // Reopen to the default status, or the first one that takes applications.
            $wpjobportal_status = absint(wpjobportal::$_db->get_var("SELECT id FROM `" . $wpjobportal_prefix . "jobstatus` WHERE isactive = 1" . ($wpjobportal_closed ? " AND id NOT IN (" . implode(',', $wpjobportal_closed) . ")" : '') . " ORDER BY isdefault DESC, ordering LIMIT 1"));
            if ($wpjobportal_status < 1) {
                $wpjobportal_status = 1;
            }
        }
        $wpjobportal_placeholders = implode(',', array_fill(0, count($wpjobportal_ids), '%d'));
        $wpjobportal_changed = wpjobportal::$_db->query(wpjobportal::$_db->prepare(
            "UPDATE `" . $wpjobportal_prefix . "jobs` SET jobstatus = %d WHERE id IN (" . $wpjobportal_placeholders . ")",
            array_merge(array($wpjobportal_status), $wpjobportal_ids)
        ));
        // W-14: a reopened job whose closing date has passed would stay closed; give it its
        // original run again from today. Closing leaves the date alone, so a closed job
        // stays visible with its label instead of dropping out of the lists.
        if (!$wpjobportal_close) {
            wpjobportal::$_db->query(wpjobportal::$_db->prepare(
                "UPDATE `" . $wpjobportal_prefix . "jobs`
                    SET stoppublishing = DATE_ADD(%s, INTERVAL GREATEST(30, DATEDIFF(stoppublishing, startpublishing)) DAY)
                  WHERE stoppublishing < %s AND id IN (" . $wpjobportal_placeholders . ")",
                array_merge(array(date_i18n('Y-m-d H:i:s'), date_i18n('Y-m-d')), $wpjobportal_ids)
            ));
        }
        return absint($wpjobportal_changed);
    }

    function getAllUnapprovedJobs() {
        $this->sorting();
        //filters
        $wpjobportal_searchtitle = wpjobportal::$_search['jobs']['searchtitle'];
        $wpjobportal_searchcompany = wpjobportal::$_search['jobs']['searchcompany'];
        $wpjobportal_searchjobcategory = wpjobportal::$_search['jobs']['searchjobcategory'];
        $wpjobportal_searchjobtype = wpjobportal::$_search['jobs']['searchjobtype'];
        $wpjobportal_status = wpjobportal::$_search['jobs']['status'];
        $featured = wpjobportal::$_search['jobs']['featured'];
        $wpjobportal_datestart = wpjobportal::$_search['jobs']['datestart'];
        $wpjobportal_dateend = wpjobportal::$_search['jobs']['dateend'];
        $location = wpjobportal::$_search['jobs']['location'];

        wpjobportal::$_data['filter']['searchtitle'] = $wpjobportal_searchtitle;
        wpjobportal::$_data['filter']['searchcompany'] = $wpjobportal_searchcompany;
        wpjobportal::$_data['filter']['searchjobcategory'] = $wpjobportal_searchjobcategory;
        wpjobportal::$_data['filter']['searchjobtype'] = $wpjobportal_searchjobtype;
        wpjobportal::$_data['filter']['status'] = $wpjobportal_status;
        wpjobportal::$_data['filter']['featured'] = $featured;
        wpjobportal::$_data['filter']['datestart'] = $wpjobportal_datestart;
        wpjobportal::$_data['filter']['dateend'] = $wpjobportal_dateend;
        wpjobportal::$_data['filter']['location'] = $location;

        if ($wpjobportal_searchjobcategory)
            if (is_numeric($wpjobportal_searchjobcategory) == false)
                return false;
        if ($wpjobportal_searchjobtype)
            if (is_numeric($wpjobportal_searchjobtype) == false)
                return false;
        if ($wpjobportal_status)
            if (is_numeric($wpjobportal_status) == false)
                return false;

        $this->checkCall();

        $wpjobportal_inquery = "";
        if ($wpjobportal_searchtitle)
            $wpjobportal_inquery .= $this->everyWordQuery($wpjobportal_searchtitle);
        if ($wpjobportal_searchcompany)
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND LOWER(company.name) LIKE LOWER(%s)", wpjobportaldb::like($wpjobportal_searchcompany));
        if ($wpjobportal_searchjobcategory && is_numeric($wpjobportal_searchjobcategory))
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.jobcategory = %d", $wpjobportal_searchjobcategory);
        if ($wpjobportal_searchjobtype && is_numeric($wpjobportal_searchjobtype))
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.jobtype = %d", $wpjobportal_searchjobtype);
        if ($wpjobportal_dateend != null){
            $wpjobportal_dateend = gmdate('Y-m-d',strtotime($wpjobportal_dateend));
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND DATE(job.created) <= %s", $wpjobportal_dateend);
        }
        if ($wpjobportal_datestart != null){
            $wpjobportal_datestart = gmdate('Y-m-d',strtotime($wpjobportal_datestart));
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND DATE(job.created) >= %s", $wpjobportal_datestart);
        }
        if ($wpjobportal_status != null && is_numeric($wpjobportal_status))
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.status = %d", $wpjobportal_status);
        if ($featured != null)
            $wpjobportal_inquery .= " AND job.isfeaturedjob = 1";
        if ($location != null)
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND city.name LIKE %s", wpjobportaldb::like($location));

        $query = "SELECT COUNT(job.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = (SELECT cityid FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` WHERE jobid = job.id ORDER BY id DESC LIMIT 1)
                 WHERE (job.status = 0";
        if(in_array('featuredjob', wpjobportal::$_active_addons)){
            $query .= " OR isfeaturedjob = 0)";
        }else{
            $query .= ")";
        }
        $query.=$wpjobportal_inquery;

        $wpjobportal_total = wpjobportaldb::get_var($query);
        wpjobportal::$_data['total'] = $wpjobportal_total;
        wpjobportal::$_data[1] = WPJOBPORTALpagination::getPagination($wpjobportal_total);

        //Data
        // company is must for job so changed it join from left join
        $query = "SELECT job.*, cat.cat_title, jobtype.title AS jobtypetitle,company.logofilename AS logofilename, company.name AS companyname ,salaryrangetype.title AS salaryrangetype,jobtype.color AS jobtypecolor,job.currency,
                ( SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE jobid = job.id) AS totalresume
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON job.jobcategory = cat.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON job.jobtype = jobtype.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = (SELECT cityid FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` WHERE jobid = job.id ORDER BY id DESC LIMIT 1)
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                WHERE (job.status = 0";
        if(in_array('featuredjob', wpjobportal::$_active_addons)){
            $query .= " OR isfeaturedjob = 0)";
        }else{
            $query .= ")";
        }
        $query.= $wpjobportal_inquery;
        $query.= " ORDER BY" . wpjobportal::$_data['sorting'];
        $query .= wpjobportal::$_db->prepare(" LIMIT %d,%d", WPJOBPORTALpagination::$_offset, WPJOBPORTALpagination::$_limit);
        wpjobportal::$_data[0] = wpjobportaldb::get_results($query);
        wpjobportal::$wpjobportal_data['fields'] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforView(2);

        return;
    }

    /**
     * 2.9.3 Short job form (board 10e, owner 30 Nov): the admin can give employers a short form.
     * Admin pages always use the full form.
     */
    /**
     * 2.9.4 (owner, 7 Dec 2026) Elegant job list, Grid or List: a signed-in user's own choice (kept on the account, so it
     * follows them to any device), else the choice this browser made (cookie), else the default in Settings > Jobs.
     * Read on the server, so the page is drawn in that view at once instead of switching after it has loaded.
     */
    function getJobListView() {
        $wpjobportal_views = array('grid', 'list');
        $wpjobportal_uid = get_current_user_id();
        if ($wpjobportal_uid > 0) {
            $wpjobportal_v = get_user_meta($wpjobportal_uid, 'wpjobportal_job_list_view', true);
            if (in_array($wpjobportal_v, $wpjobportal_views, true)) {
                return $wpjobportal_v;
            }
        }
        if (isset($_COOKIE['wpjp_job_view'])) {
            $wpjobportal_v = sanitize_key(wp_unslash($_COOKIE['wpjp_job_view']));
            if (in_array($wpjobportal_v, $wpjobportal_views, true)) {
                return $wpjobportal_v;
            }
        }
        return wpjobportal::$_config->getConfigValue('job_list_default_view') === 'grid' ? 'grid' : 'list';
    }

    /** 2.9.4: saves the Grid / List choice of a signed-in user (admin-ajax, wpjobportal_job_list_view). */
    function saveJobListViewAjax() {
        check_ajax_referer('wpjobportal_job_list_view', 'nonce');
        $wpjobportal_v = isset($_POST['view']) ? sanitize_key(wp_unslash($_POST['view'])) : '';
        if (!is_user_logged_in() || !in_array($wpjobportal_v, array('grid', 'list'), true)) {
            wp_send_json_error(null, 400);
        }
        update_user_meta(get_current_user_id(), 'wpjobportal_job_list_view', $wpjobportal_v);
        wp_send_json_success();
    }

    function isShortJobForm() {
        // Visitors (Visitor Add Job) always get the full form.
        return !wpjobportal::$_common->wpjp_isadmin() && !WPJOBPORTALincluder::getObjectClass('user')->isguest() && wpjobportal::$_config->getConfigValue('employer_job_form') === 'short';
    }

    /** The fields the short form always shows (any field the admin makes required shows too). */
    function getShortJobFormFields() {
        return array('jobtitle', 'jobcategory', 'jobtype', 'company', 'city', 'jobsalaryrange', 'description', 'stoppublishing');
    }

    /** Is this Field Ordering field on the short form? */
    function isOnShortJobForm($wpjobportal_field) {
        if (!is_object($wpjobportal_field) || empty($wpjobportal_field->field)) {
            return true;
        }
        return in_array($wpjobportal_field->field, $this->getShortJobFormFields(), true) || (int) $wpjobportal_field->required === 1 || $wpjobportal_field->field === 'termsandconditions';
    }

    /** Published job fields the employer does not see because of the short form (empty for the full form). */
    function getShortJobFormHiddenFields() {
        if (!$this->isShortJobForm()) {
            return array();
        }
        $wpjobportal_hidden = array();
        foreach ((array) wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2) as $wpjobportal_field) {
            if (!$this->isOnShortJobForm($wpjobportal_field)) {
                $wpjobportal_hidden[] = $wpjobportal_field->field;
            }
        }
        return $wpjobportal_hidden;
    }

    /**
     * Only what the job form may set, before the posted array reaches bind().
     *
     * The save used to take the whole POST, and bind() copies every key that is
     * a real job column. So a post could set columns no form offers: a stored
     * XSS went in through degreetitle (a field switched off in the field
     * manager), an employer could approve or feature their own job (status,
     * isfeaturedjob), and anyone could set its view count or package.
     *
     * Dropped here, for everyone: columns the code keeps itself (counters,
     * dates of record, payment and AI data). For anyone but an administrator,
     * also the approval status, columns of a field switched off for them
     * (published for members, isvisitorpublished for visitors), and old columns
     * no form has any more. Custom fields (ufield_*) are not columns and pass.
     *
     * @param array  $wpjobportal_data The posted job.
     * @param string $wpjobportal_side 'member' or 'visitor'.
     * @return array
     */
    function limitJobDataToForm($wpjobportal_data, $wpjobportal_side = 'member') {
        if (!is_array($wpjobportal_data)) {
            return $wpjobportal_data;
        }
        $wpjobportal_drop = array(
            'hits', 'created', 'created_by', 'modified', 'modified_by', 'jobid', 'currency', 'ordering',
            'serverstatus', 'serverid', 'price', 'userpackageid', 'params', 'aijobsearchtext', 'aijobsearchdescription',
            'isgoldjob', 'startgolddate', 'endgolddate', 'isfeaturedjob', 'startfeatureddate', 'endfeatureddate',
        );
        $wpjobportal_isadmin = wpjobportal::$_common->wpjp_isadmin();
        if (!$wpjobportal_isadmin) {
            $wpjobportal_drop[] = 'status';
            // Columns from old versions that no job form has any more.
            $wpjobportal_drop = array_merge($wpjobportal_drop, array(
                'applyinfo', 'company', 'address1', 'address2', 'companyurl', 'contactname', 'contactphone',
                'contactemail', 'showcontact', 'reference', 'heighestfinisheducation', 'subcategoryid',
                'hidesalaryrange', 'aboutjobfile',
            ));
            // Columns of a field that is switched off for this person: only fields
            // whose inputs are known (form-fields.php). Others write a column the
            // person may set anyway, and some render inputs under another name
            // (metadescription posts metakeywords), so they are left alone.
            $wpjobportal_columns_of = array(
                'heighesteducation' => array('degreetitle', 'educationid'),
                'joblink' => array('joblink', 'jobapplylink'),
                'map' => array('map', 'latitude', 'longitude'),
                'filter' => array('raf_gender', 'raf_degreelevel', 'raf_experience', 'raf_age', 'raf_education', 'raf_category', 'raf_subcategory', 'raf_location'),
            );
            $wpjobportal_flag = $wpjobportal_side === 'visitor' ? 'isvisitorpublished' : 'published';
            $wpjobportal_fields = wpjobportaldb::get_results("SELECT `field`, `" . $wpjobportal_flag . "` AS shown, `cannotunpublish` FROM `" . wpjobportal::$_db->prefix . "wj_portal_fieldsordering` WHERE `fieldfor` = 2 AND `isuserfield` = 0");
            $wpjobportal_present = array();
            foreach ((array) $wpjobportal_fields as $wpjobportal_field) {
                $wpjobportal_present[$wpjobportal_field->field] = true;
                if ((int) $wpjobportal_field->shown === 1 || (int) $wpjobportal_field->cannotunpublish === 1
                    || !isset($wpjobportal_columns_of[$wpjobportal_field->field])) {
                    continue;
                }
                $wpjobportal_drop = array_merge($wpjobportal_drop, $wpjobportal_columns_of[$wpjobportal_field->field]);
            }
            // degreetitle and educationid belong to Highest Education; a site whose
            // field list has no such field has no form input for them either.
            if (!isset($wpjobportal_present['heighesteducation'])) {
                $wpjobportal_drop = array_merge($wpjobportal_drop, array('degreetitle', 'educationid'));
            }
        }
        foreach (array_unique($wpjobportal_drop) as $wpjobportal_key) {
            unset($wpjobportal_data[$wpjobportal_key]);
        }
        return $wpjobportal_data;
    }

    /**
     * How many days a new job runs when no Stop Publishing date was given: the
     * Job Expiry Days (Free) setting. A fresh install sets it to 30. Sites that
     * upgraded with it empty keep the old two years (730 days) until they set it.
     *
     * @return int
     */
    function getDefaultJobDuration() {
        $wpjobportal_days = (int) wpjobportal::$_config->getConfigValue('jobexpiry_days_free');
        return $wpjobportal_days > 0 ? $wpjobportal_days : 730;
    }

    function storeJob($wpjobportal_data) {
       if (empty($wpjobportal_data))
            return false;
        $wpjobportal_data = $this->limitJobDataToForm($wpjobportal_data, 'member');
        // Security (2.9.3): job tags are cleaned like resume tags (no quotes, < > or control characters).
        if (isset($wpjobportal_data['tags']) && is_string($wpjobportal_data['tags'])) {
            $wpjobportal_data['tags'] = WPJOBPORTALincluder::getJSModel('resume')->sanitizeResumeTags($wpjobportal_data['tags']);
        }
        $wpjobportal_isnew  = isset($wpjobportal_data['id']) && ((int)$wpjobportal_data['id']) ? 0 : 1;
        $wpjobportal_user =WPJOBPORTALincluder::getObjectClass('user');
        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('job');
        if(isset($wpjobportal_data['companyid'])){
            $wpjobportal_data['uid'] = WPJOBPORTALincluder::getJSModel('company')->getUidByCompanyId($wpjobportal_data['companyid']);
        }else{
            $wpjobportal_data['uid'] = false;
        }

        /*
         * A job with no company at all.
         *
         * The check below only ever looked at a company that was named, so a
         * post with the field left empty went straight past it and saved a
         * job belonging to company 0 - orphaned, and invisible in My Jobs,
         * which lists a person's jobs by the company they own. The form used
         * to stop this by marking a hidden field required, which stopped the
         * person instead: Save Job did nothing and said nothing. The form now
         * explains itself, and the rule lives here, where it belongs.
         *
         * An administrator posting on somebody's behalf is left alone; they
         * are offered a company chooser and the ownership rules below.
         */
        if (!wpjobportal::$_common->wpjp_isadmin()
            && (!isset($wpjobportal_data['companyid']) || absint($wpjobportal_data['companyid']) < 1)) {
            return WPJOBPORTAL_SAVE_ERROR;
        }

        // Paid posting is on hold while old Credits is paused; editing a job
        // that already exists is not.
        if ($wpjobportal_isnew == 1 && !wpjobportal::$_common->wpjp_isadmin() && WPJOBPORTAL_Monetisation::paused()) {
            return WPJOBPORTAL_SAVE_ERROR;
        }

        // need to reheck this case
        if( isset($wpjobportal_data['companyid']) && $wpjobportal_data['companyid'] !=''){ // handling log error for unpublished company
            if(!wpjobportal::$_common->wpjp_isadmin()){ // maiking sure crrent record is not added/updated by admin
                if(!WPJOBPORTALincluder::getJSModel('company')->getIfCompanyOwner($wpjobportal_data['companyid'])){ // check if current user owns the company for which the job is being created
                    return WPJOBPORTAL_SAVE_ERROR; // if current user does not own the company he is posting job for return false.
                }
            }
        }


        /*
         * A location or a remote flag. Google for Jobs drops a job with neither
         * (round 4: job #8 went out with no location at all). The form checks this
         * before sending; this catches a post that skipped the form. Only while the
         * City field is on the form, or no job could be saved at all.
         */
        $wpjobportal_formfields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldsOrderingforForm(2);
        if (is_array($wpjobportal_formfields) && isset($wpjobportal_formfields['city'])
            && trim((string) (isset($wpjobportal_data['city']) ? $wpjobportal_data['city'] : '')) === ''
            && !(isset($wpjobportal_data['workplace_type']) && (int) $wpjobportal_data['workplace_type'] === 3)) {
            WPJOBPORTALMessages::setLayoutMessage(__('Add a city, or set Workplace Type to Remote. Google for Jobs lists a job only when it has a location or is marked remote.', 'wp-job-portal'), 'error', $this->getMessagekey());
            return WPJOBPORTAL_SAVE_ERROR;
        }

        /*
         * 2.9.4 (audit F1): Title, Description and Salary set to required in Fields were not checked here, so an empty
         * Description (a rich editor the browser check cannot see) went live. Salary counts only when its field is
         * required: Fixed needs the amount, Range at least one figure. The controller keeps what was typed.
         */
        if (is_array($wpjobportal_formfields)) {
            $wpjobportal_missing = array();
            $wpjobportal_is_required = function ($wpjobportal_key) use ($wpjobportal_formfields) {
                return isset($wpjobportal_formfields[$wpjobportal_key]) && (int) $wpjobportal_formfields[$wpjobportal_key]->required === 1;
            };
            $wpjobportal_plain = function ($wpjobportal_value) {
                return is_scalar($wpjobportal_value) ? trim(str_replace(array('&nbsp;', "\xC2\xA0"), ' ', wp_strip_all_tags((string) $wpjobportal_value))) : '';
            };
            if ($wpjobportal_is_required('jobtitle') && $wpjobportal_plain(isset($wpjobportal_data['title']) ? $wpjobportal_data['title'] : '') === '') {
                $wpjobportal_missing[] = wpjobportal::wpjobportal_getVariableValue($wpjobportal_formfields['jobtitle']->fieldtitle);
            }
            if ($wpjobportal_is_required('description') && $wpjobportal_plain(WPJOBPORTALrequest::getVar('description', 'post', '', '', 1)) === '') {
                $wpjobportal_missing[] = wpjobportal::wpjobportal_getVariableValue($wpjobportal_formfields['description']->fieldtitle);
            }
            if ($wpjobportal_is_required('jobsalaryrange')) {
                $wpjobportal_stype = isset($wpjobportal_data['salarytype']) ? (int) $wpjobportal_data['salarytype'] : 0;
                $wpjobportal_has = function ($wpjobportal_key) use ($wpjobportal_data) {
                    return isset($wpjobportal_data[$wpjobportal_key]) && is_numeric($wpjobportal_data[$wpjobportal_key]) && (float) $wpjobportal_data[$wpjobportal_key] > 0;
                };
                if ($wpjobportal_stype < 1
                    || ($wpjobportal_stype == WPJOBPORTAL_SALARY_FIXED && !$wpjobportal_has('salaryfixed'))
                    || ($wpjobportal_stype == WPJOBPORTAL_SALARY_RANGE && !$wpjobportal_has('salarymin') && !$wpjobportal_has('salarymax'))) {
                    $wpjobportal_missing[] = wpjobportal::wpjobportal_getVariableValue($wpjobportal_formfields['jobsalaryrange']->fieldtitle);
                }
            }
            if (!empty($wpjobportal_missing)) {
                // translators: %s: the names of the empty required fields, comma separated.
                WPJOBPORTALMessages::setLayoutMessage(sprintf(__('Please fill in: %s', 'wp-job-portal'), implode(', ', $wpjobportal_missing)), 'error', $this->getMessagekey());
                return WPJOBPORTAL_SAVE_ERROR;
            }
        }

        if($wpjobportal_data['uid'] == false){
            $wpjobportal_data['uid'] = '';
        }
        $wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
        $wpjobportal_ignore_stop_pulbishing_verification = 0;
        $wpjobportal_no_package_needed = 0;
        if ($wpjobportal_data['id'] == '') {
            if(in_array('credits', wpjobportal::$_active_addons)){
                $wpjobportal_submission_type   = wpjobportal::$_config->getConfigValue('submission_type');
                if($wpjobportal_submission_type == 1){
                    #Per listing --Free job Expiry date
                    $wpjobportal_expiry = wpjobportal::$_config->getConfigValue('jobexpiry_days_free');
                    // An empty setting used to make "+ days", which strtotime() rejects, so the
                    // job was saved as 1970-01-01 and expired at once. Left empty here, the
                    // default duration below fills it.
                    if(isset($wpjobportal_data['stoppublishing']) && empty($wpjobportal_data['stoppublishing']) && (int) $wpjobportal_expiry > 0){
                        $wpjobportal_data['stoppublishing'] = gmdate($wpjobportal_dateformat,strtotime($wpjobportal_data['stoppublishing'].'+'.$wpjobportal_expiry.' days') );
                    }
                    if (!wpjobportal::$_common->wpjp_isadmin()) {
                        $wpjobportal_data['status'] = wpjobportal::$_config->getConfigurationByConfigName('jobautoapprove');
                    }
                }elseif ($wpjobportal_submission_type == 2) {
                    #Per listing --Free job Expiry date
                    $wpjobportal_expiry = wpjobportal::$_config->getConfigValue('jobexpiry_days_perlisting');
                    if(isset($wpjobportal_data['stoppublishing']) && empty($wpjobportal_data['stoppublishing']) && (int) $wpjobportal_expiry > 0){
                        $wpjobportal_data['stoppublishing'] = gmdate($wpjobportal_dateformat,strtotime($wpjobportal_data['stoppublishing'].'+'.$wpjobportal_expiry.' days') );
                    }
                    if (!wpjobportal::$_common->wpjp_isadmin()) {
                        // in case of per listing submission mode
                        $wpjobportal_price_check = WPJOBPORTALincluder::getJSModel('credits')->checkIfPriceDefinedForAction('add_job');
                        if($wpjobportal_price_check == 1){ // if price is defined then status 3
                            $wpjobportal_data['status'] = 3;
                        }else{ // if price not defined then status set to auto approve configuration
                            $wpjobportal_data['status'] = wpjobportal::$_config->getConfigValue('jobautoapprove');
                        }
                    }else{
                        $wpjobportal_data['status'] = 1;
                    }
                }elseif ($wpjobportal_submission_type == 3) {
                    if(!wpjobportal::$_common->wpjp_isadmin()){ // to handle different possible cases
                        $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
                    }else{
                        $wpjobportal_uid = $wpjobportal_data['uid'];
                    }
                    // check if there is package defined for current user

                    $wpjobportal_result = WPJOBPORTALincluder::getJSModel('credits')->checkIfPackageDefinedForRole(1); //1 for employer
                    if($wpjobportal_result == 0){ // 0 means no package found. so allow the action.
                        $wpjobportal_no_package_needed = 1;
                        $wpjobportal_expiry = "90 days"; // in case of undefined add job for 90 days
                    }

                    if($wpjobportal_no_package_needed == 0){
                        $wpjobportal_upakid = WPJOBPORTALrequest::getVar('upakid',null,0);
                        if ((!isset($wpjobportal_data['payment']) || $wpjobportal_data['payment'] == 0) && wpjobportal::$_common->wpjp_isadmin()) {
                            $wpjobportal_upakid = WPJOBPORTALrequest::getVar('upakid',null,0);
                            $wpjobportal_data['userpackageid'] = $wpjobportal_upakid;
                        } else {
                            if(!wpjobportal::$_common->wpjp_isadmin()){
                                $wpjobportal_package = WPJOBPORTALincluder::getJSModel('purchasehistory')->getUserPackageById($wpjobportal_upakid,$wpjobportal_user->uid(),'remjob');
                            }elseif (wpjobportal::$_common->wpjp_isadmin()) {
                                $wpjobportal_package = WPJOBPORTALincluder::getJSModel('purchasehistory')->getUserPackageById($wpjobportal_upakid,$wpjobportal_data['uid'],'remjob');
                            }
                            if( !$wpjobportal_package ){
                                return WPJOBPORTAL_SAVE_ERROR;
                            }
                            if( $wpjobportal_package->expired ){
                                return WPJOBPORTAL_SAVE_ERROR;
                            }
                            //if Department are not unlimited & there is no remaining left
                            if( $wpjobportal_package->job!=-1 && !$wpjobportal_package->remjob ){ //-1 = unlimited
                                return WPJOBPORTAL_SAVE_ERROR;
                            }
                        }
                        #user packae id--
                        $wpjobportal_data['userpackageid'] = $wpjobportal_upakid;
                        if(isset($wpjobportal_package) && !empty($wpjobportal_package)){
                            $wpjobportal_jobexpiry = WPJOBPORTALincluder::getJSModel('common')->getPackageJobExpiry($wpjobportal_package);
                            $wpjobportal_expiry = $wpjobportal_jobexpiry[0].' '.$wpjobportal_jobexpiry[1];
                        }else{
                            $wpjobportal_expiry = "30 days"; // in case of undefined add job for 30 days
                        }
                    }
                    if (!wpjobportal::$_common->wpjp_isadmin()) {
                        $wpjobportal_data['status'] = wpjobportal::$_config->getConfigValue('jobautoapprove');
                    }
                    $wpjobportal_curdate = date_i18n('Y-m-d');
                    // An administrator posting without a package keeps the
                    // Stop Publishing date they typed; the default duration
                    // only fills an empty one. A package's own duration still
                    // decides for jobs that use a package.
                    $wpjobportal_admin_own_date = wpjobportal::$_common->wpjp_isadmin()
                        && empty($wpjobportal_data['userpackageid'])
                        && !empty($wpjobportal_data['stoppublishing'])
                        && strtotime((string) $wpjobportal_data['stoppublishing']) !== false;
                    if (!$wpjobportal_admin_own_date) {
                        $wpjobportal_data['stoppublishing'] = gmdate($wpjobportal_dateformat,strtotime($wpjobportal_curdate.'+'.$wpjobportal_expiry));
                    }
                }
            }else{
                if(isset($wpjobportal_data['draft']) && $wpjobportal_data['draft'] == 1 ){
                    $wpjobportal_data['status'] = 4;
                }else{
                    if(!wpjobportal::$_common->wpjp_isadmin()){
                        $wpjobportal_data['status'] = wpjobportal::$_config->getConfigurationByConfigName('jobautoapprove');
                    }
                }
            }
        }else{ // edit
            if(!wpjobportal::$_common->wpjp_isadmin()){ // checking if is admin
                // verify that can current user is editing his owned entity
                $wpjobportal_id = $wpjobportal_data['id'];
                if(! $this->getIfJobOwner($wpjobportal_id)){
                    // if current entity being edited is not owned by current user dont allow to procced further
                    return false;
                }
                //handle stop publishing date in edit case
                if(WPJOBPORTAL_Monetisation::usable('credits')){ // if package system
                    $wpjobportal_submission_type   = wpjobportal::$_config->getConfigValue('submission_type');
                    if($wpjobportal_submission_type == 3){// if membership mode is selected
                        if(!wpjobportal::$_common->wpjp_isadmin()){ // to handle different possible cases
                            $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
                        }else{
                            $wpjobportal_uid = $wpjobportal_data['uid'];
                        }

                        $wpjobportal_result = WPJOBPORTALincluder::getJSModel('credits')->checkIfPackageDefinedForRole(1); //1 for employer
                        if($wpjobportal_result == 0){ // 0 means no package found. so allow the action.
                            $wpjobportal_no_package_needed = 1;
                        }

                        if($wpjobportal_no_package_needed == 0){ // dont allow update for date if package is defined
                            unset($wpjobportal_data['stoppublishing']); // making sure the value does not update
                        	$wpjobportal_ignore_stop_pulbishing_verification = 1;
                        }
                    }
                }
            }
       }
        #Free,per-listing,Package --Adjust
        if($wpjobportal_ignore_stop_pulbishing_verification == 0){ // to handle edit in case in membership mode
            /*
             * A Stop Publishing date that is missing, empty or unreadable. It used to go
             * through strtotime('') and be saved as 1970-01-01, so a job posted with the
             * field left empty (sites that made it optional) expired at once, and an edit
             * with the field cleared expired the job. Now a new job runs for the default
             * duration (Job Expiry Days, Free) and an edit keeps the job's current date.
             */
            $wpjobportal_stopdate = isset($wpjobportal_data['stoppublishing']) ? trim((string) $wpjobportal_data['stoppublishing']) : '';
            $wpjobportal_stoptime = ($wpjobportal_stopdate !== '') ? strtotime($wpjobportal_stopdate) : false;
            if ($wpjobportal_stoptime !== false && $wpjobportal_stoptime > 0) {
                $wpjobportal_data['stoppublishing'] = gmdate('Y-m-d H:i:s', $wpjobportal_stoptime);
            } elseif ($wpjobportal_data['id'] == '') {
                $wpjobportal_curdate = date_i18n('Y-m-d');
                $wpjobportal_data['stoppublishing'] = gmdate('Y-m-d H:i:s', strtotime($wpjobportal_curdate . ' +' . $this->getDefaultJobDuration() . ' days'));
            } else {
                unset($wpjobportal_data['stoppublishing']);
            }
        }

        // 2.9.3 short form: a field the employer did not see keeps its saved value (only on edit).
        $wpjobportal_sf_hidden = $this->getShortJobFormHiddenFields();
        $wpjobportal_sf_keep = function ($wpjobportal_key) use ($wpjobportal_sf_hidden, $wpjobportal_isnew) {
            return !$wpjobportal_isnew && in_array($wpjobportal_key, $wpjobportal_sf_hidden, true);
        };
        if ($wpjobportal_sf_keep('joblink')) {
            unset($wpjobportal_data['jobapplylink']);
        } else {
            $wpjobportal_data['jobapplylink'] = isset($wpjobportal_data['jobapplylink']) ? 1 : 0;
        }
        if ($wpjobportal_isnew && !empty($wpjobportal_sf_hidden)) {
            // New job from the short form: the hidden fields start as the full form would preset them.
            if (in_array('jobstatus', $wpjobportal_sf_hidden, true) && !isset($wpjobportal_data['jobstatus'])) {
                $wpjobportal_data['jobstatus'] = WPJOBPORTALincluder::getJSModel('jobstatus')->getDefaultJobStatusId();
            }
            if (in_array('careerlevel', $wpjobportal_sf_hidden, true) && !isset($wpjobportal_data['careerlevel'])) {
                $wpjobportal_data['careerlevel'] = WPJOBPORTALincluder::getJSModel('careerlevel')->getDefaultCareerlevelId();
            }
            if (in_array('emailsetting', $wpjobportal_sf_hidden, true) && !isset($wpjobportal_data['sendemail'])) {
                $wpjobportal_data['sendemail'] = 1; // the form preselects this choice
            }
        }
        $wpjobportal_jobalias = wpjobportal::$_common->stringToAlias(!empty($wpjobportal_data['alias']) ? $wpjobportal_data['alias'] : $wpjobportal_data['title'], 'job');
        $wpjobportal_data['alias'] = $wpjobportal_jobalias;
        if( isset($wpjobportal_data['salarytype']) && $wpjobportal_data['salarytype'] == WPJOBPORTAL_SALARY_FIXED){ // min field issue
            $wpjobportal_data['salarymin'] = $wpjobportal_data['salaryfixed'];
            $wpjobportal_data['salarymax'] = $wpjobportal_data['salaryfixed'];
        }

        // Salary is typed into a plain text box with the currency symbol shown
        // next to it, so "$50,000" is the obvious thing to write. The columns
        // are floats: unread, that was stored as zero, and the hook fired below
        // then passed the raw string to a function that multiplies it.
        foreach (array('salarymin', 'salarymax') as $wpjobportal_salary_field) {
            if (!isset($wpjobportal_data[$wpjobportal_salary_field])) {
                continue;
            }

            $wpjobportal_salary_value = wpjobportal::$_common->normaliseSalary($wpjobportal_data[$wpjobportal_salary_field]);
            $wpjobportal_data[$wpjobportal_salary_field] = $wpjobportal_salary_value === null ? '' : $wpjobportal_salary_value;
        }
        // Uid must be the same as the company owner id

        if ($wpjobportal_data['id'] == '') {
            $wpjobportal_data['jobid'] = $this->getJobId();
            $wpjobportal_data['created'] = date_i18n("Y-m-d H:i:s");
            $wpjobportal_data['startpublishing'] = date_i18n("Y-m-d H:i:s");
        } else {
            $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
            // 2026-11-19: saving an existing job records when and by whom (it never did, so the
            // Edit job page always read "Not edited since posting"). Set here, after the posted
            // data was limited to the form's fields, so nobody can send their own date.
            $wpjobportal_data['modified'] = date_i18n("Y-m-d H:i:s");
            $wpjobportal_data['modified_by'] = (int) $wpjobportal_uid;
        }

        #Currency For Job
        $wpjobportal_data['currency'] = wpjobportal::$_config->getConfigValue('job_currency');

        $wpjobportal_data = wpjobportal::wpjobportal_sanitizeData($wpjobportal_data);
        $wpjobportal_data['alias'] = $wpjobportal_jobalias; // D-9: after sanitizing, which strips the %xx of non-Latin slugs

        // commented this code to make storing customfields same for all entites.
        // //custom field code start
        // $wpjobportal_userfieldforjob = wpjobportal::$_wpjpfieldordering->getUserfieldsfor(2);
        // $params = array();
        // foreach ($wpjobportal_userfieldforjob AS $ufobj) {
        //     $wpjobportal_vardata = isset($wpjobportal_data[$ufobj->field]) ? $wpjobportal_data[$ufobj->field] : '';
        //     if($wpjobportal_vardata != ''){
        //         /*if($ufobj->userfieldtype == 'multiple'){ // multiple field change its behave
        //             $wpjobportal_vardata = wpjobportalphplib::wpJP_explode(',', $wpjobportal_vardata[0]); // fixed index
        //         }*/
        //         if(is_array($wpjobportal_vardata)){
        //             $wpjobportal_vardata = implode(', ', $wpjobportal_vardata);
        //         }
        //         $params[$ufobj->field] = wpjobportalphplib::wpJP_htmlspecialchars($wpjobportal_vardata);
        //     }
        // }
        // $params = wp_json_encode($params);
        // $wpjobportal_data['params'] = $params;
        //custom field code end
        if(!isset($wpjobportal_data['jobapplylink']) && !$wpjobportal_sf_keep('joblink')){
            $wpjobportal_data['jobapplylink'] = 0;
        }
        if(empty($wpjobportal_data['uid'])){
            $wpjobportal_data['uid'] = $wpjobportal_user->uid();
        }

        // handle email alert for base version job apply
        if(!in_array('jobalert', wpjobportal::$_active_addons)){
            $wpjobportal_data['sendemail'] = 1; // setting this one to make sure for base plugin the email alert is based on admin email settings
        }

// already satinzed above

    	$wpjobportal_description = WPJOBPORTALrequest::getVar('description','post','','',1);// sanitizing description data
        // clean it first
        $wpjobportal_description = str_ireplace(['<script', '< script'], '-', $wpjobportal_description);
        $wpjobportal_data['description'] = wpautop(wptexturize(wp_kses_post($wpjobportal_description)));
        // 2.9.3: Qualifications and Preferred Skills come from editors too (employer form): keep their formatting
        // the same safe way as Description. Only when the form sent them, so a form without them leaves them alone.
        foreach (array('qualifications', 'prefferdskills') as $wpjobportal_html_field) {
            if (isset($_POST[$wpjobportal_html_field])) { // phpcs:ignore WordPress.Security.NonceVerification -- nonce checked by the controller before storeJob
                $wpjobportal_html_value = WPJOBPORTALrequest::getVar($wpjobportal_html_field, 'post', '', '', 1);
                $wpjobportal_html_value = str_ireplace(['<script', '< script'], '-', (string) $wpjobportal_html_value);
                $wpjobportal_data[$wpjobportal_html_field] = wpautop(wptexturize(wp_kses_post($wpjobportal_html_value)));
            }
        }
        // remove slashes with quotes.


        // special case for is_urgent checkbox unchecked
        if ($wpjobportal_sf_keep('is_urgent')) {
            unset($wpjobportal_data['is_urgent']); // short form: not on the form, keep the saved value
        } elseif(empty($wpjobportal_data['is_urgent'])){ // unchecked value does not propogate properly
            $wpjobportal_data['is_urgent'] = 0;
        }

        if (!$wpjobportal_row->bind($wpjobportal_data)) {
           return WPJOBPORTAL_SAVE_ERROR;
        }

        if (!$wpjobportal_row->check()) {
            return WPJOBPORTAL_SAVE_ERROR;
        }
        if (!$wpjobportal_row->store()) {
            return WPJOBPORTAL_SAVE_ERROR;
        }
        $wpjobportal_jobid = $wpjobportal_row->id;
        wpjobportal::$_data['id'] = $wpjobportal_row->id;

        //store custom fields (same as company module)
        wpjobportal::$_wpjpcustomfield->storeCustomFields(2,$wpjobportal_jobid,$wpjobportal_data);
        if(in_array('credits', wpjobportal::$_active_addons)){
            if($wpjobportal_isnew && $wpjobportal_submission_type == 3 && $wpjobportal_no_package_needed == 0){
                $wpjobportal_trans = WPJOBPORTALincluder::getJSTable('transactionlog');
                $wpjobportal_arr = array();
                if(!wpjobportal::$_common->wpjp_isadmin()){
                    $wpjobportal_arr['uid'] = $wpjobportal_user->uid();
                }elseif (wpjobportal::$_common->wpjp_isadmin()) {
                    $wpjobportal_arr['uid'] = $wpjobportal_data['uid'];
                }
                $wpjobportal_arr['userpackageid'] = $wpjobportal_upakid;
                $wpjobportal_arr['recordid'] = $wpjobportal_row->id;
                $wpjobportal_arr['type'] = 'job';
                $wpjobportal_arr['created'] = current_time('mysql');
                $wpjobportal_arr['status'] = 1;
                $wpjobportal_trans->bind($wpjobportal_arr);
                $wpjobportal_trans->store();
            }
        }

        if ($wpjobportal_data['id'] == '') {
            WPJOBPORTALincluder::getJSModel('emailtemplate')->sendMail(2, 1, $wpjobportal_row->id); // 2 for Job,1 for add new Job
            // SEND mail code is only execurted for new job case
            // if job is new and status is apprvoed (instantly sending job alert implimentation)
            if(!empty($wpjobportal_data['status']) && $wpjobportal_data['status'] == 1){
                // Do NOT send emails here. Schedule a one-time background event immediately.
                // Pass the newly created $job_id to the background processor.
                wp_schedule_single_event(time(), 'wpjobportal_trigger_instant_alerts', array($wpjobportal_row->id));
            }
        } else {
            $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
        }
        if (isset($wpjobportal_data['city']))
            $wpjobportal_storemulticity = $this->storeMultiCitiesJob($wpjobportal_data['city'], $wpjobportal_row->id);
        if (isset($wpjobportal_storemulticity) && $wpjobportal_storemulticity == false)
            return false;

        // action hooks add/edit job

        if (empty($wpjobportal_data['id'])) { // add job hook case
            $wpjobportal_data['id'] = $wpjobportal_row->id;
            do_action('wpjobportal_after_store_job_hook',$wpjobportal_data);
        }else{ // edit hook case
            do_action('wpjobportal_after_edit_job_hook',$wpjobportal_data);
        }

        return WPJOBPORTAL_SAVED;
    }

    function captchaValidate($tellafriend = 0,$wpjobportal_token_v3 = '') {
        if (!is_user_logged_in()) {
            $wpjobportal_config_array = wpjobportal::$_config->getConfigByFor('captcha');
            if($tellafriend == 0){
                $wpjobportal_captcha_check = $wpjobportal_config_array['job_captcha'];
            }else{
                $wpjobportal_captcha_check = $wpjobportal_config_array['tell_a_friend_captcha'];
            }

            if ($wpjobportal_captcha_check == 1) {
                if ($wpjobportal_config_array['captcha_selection'] == 1) { // Google recaptcha
                    $gresponse = '';
                    if($wpjobportal_token_v3 == ''){
                        $wpjobportal_google_recaptcha = WPJOBPORTALrequest::getVar('g-recaptcha-response','post','');
                        if($wpjobportal_google_recaptcha != ''){
                            $gresponse = wpjobportal::wpjobportal_sanitizeData($wpjobportal_google_recaptcha);
                        }
                    }else{
                        $gresponse = $wpjobportal_token_v3;
                    }
                    $resp = wpjobportal_googleRecaptchaHTTPPost($wpjobportal_config_array['recaptcha_privatekey'] , $gresponse);

                    if ($resp) {
                        return true;
                    } else {
                        wpjobportal::$_data['google_captchaerror'] = esc_html(__("Invalid captcha",'wp-job-portal'));
                        return false;
                    }
                } else { // own captcha
                    $wpjobportal_captcha = new WPJOBPORTALcaptcha;
                    $wpjobportal_result = $wpjobportal_captcha->checkCaptchaUserForm();
                    if ($wpjobportal_result == 1) {
                        return true;
                    } else {
                        return false;
                    }
                }
            }
        }
        return true;
    }

    function storeMultiCitiesJob($city_id, $wpjobportal_jobid) { // city id comma seprated
        if (!is_numeric($wpjobportal_jobid))
            return false;

        $query = "SELECT cityid FROM " . wpjobportal::$_db->prefix . "wj_portal_jobcities WHERE jobid = " . (int) ($wpjobportal_jobid);

        $old_cities = wpjobportaldb::get_results($query);

        $wpjobportal_id_array = wpjobportalphplib::wpJP_explode(",", $city_id);
        $error = array();

        foreach ($old_cities AS $oldcityid) {
            $wpjobportal_match = false;
            foreach ($wpjobportal_id_array AS $cityid) {
                if ($oldcityid->cityid == $cityid) {
                    $wpjobportal_match = true;
                    break;
                }
            }
            if ($wpjobportal_match == false) {
                $query = "DELETE FROM " . wpjobportal::$_db->prefix . "wj_portal_jobcities WHERE jobid = " . (int) ($wpjobportal_jobid) . " AND cityid = " . (int) ($oldcityid->cityid);
                if (!wpjobportaldb::query($query)) {
                    $error[] = wpjobportal::$_db->last_error;
                }
            }
        }
        foreach ($wpjobportal_id_array AS $cityid) {
            $wpjobportal_insert = true;
            foreach ($old_cities AS $oldcityid) {
                if ($oldcityid->cityid == $cityid) {
                    $wpjobportal_insert = false;
                    break;
                }
            }
            if ($wpjobportal_insert) {
                $wpjobportal_row = WPJOBPORTALincluder::getJSTable('jobcities');
                $cols['jobid'] = $wpjobportal_jobid;
                $cols['cityid'] = $cityid;
                if (!$wpjobportal_row->bind($cols)) {
                    $error[] = wpjobportal::$_db->last_error;
                }
                if (!$wpjobportal_row->store()) {
                    $error[] = wpjobportal::$_db->last_error;
                }
            }
        }
        if (empty($error))
            return true;
        else
            return false;
    }

    function deleteJobs($wpjobportal_ids) {
        if (empty($wpjobportal_ids))
            return false;
        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('job');
        $wpjobportal_notdeleted = 0;

        foreach ($wpjobportal_ids as $wpjobportal_id) {
            if(!is_numeric($wpjobportal_id)){
                continue;
            }
            if ($this->jobCanDelete($wpjobportal_id) == true) {
                $wpjobportal_mailextradata = array();
                $wpjobportal_resultforsendmail = $this->getJobInfoForEmail($wpjobportal_id);
                if(empty($wpjobportal_resultforsendmail)){ // to handle log errors in case of empty object or false coming from the "getJobInfoForEmail" function
                  $wpjobportal_mailextradata['jobtitle'] = '';
                  $wpjobportal_mailextradata['companyname'] = '';
                  $wpjobportal_mailextradata['user'] = '';
                  $wpjobportal_mailextradata['useremail'] = '';
                }else{
                  $wpjobportal_mailextradata['jobtitle'] = $wpjobportal_resultforsendmail->jobtitle;
                  $wpjobportal_mailextradata['companyname'] = $wpjobportal_resultforsendmail->companyname;
                  $wpjobportal_mailextradata['user'] = $wpjobportal_resultforsendmail->username;
                  $wpjobportal_mailextradata['useremail'] = $wpjobportal_resultforsendmail->useremail;
                }

                if (!$wpjobportal_row->delete($wpjobportal_id)) {
                    $wpjobportal_notdeleted += 1;
                } else {
                    $query = "DELETE FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` WHERE jobid = " . (int) ($wpjobportal_id);
                    wpjobportaldb::query($query);
                    if(in_array('shortlist', wpjobportal::$_active_addons)){
                        $query = "DELETE FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobshortlist` WHERE jobid = " . (int) ($wpjobportal_id);
                        wpjobportaldb::query($query);
                    }
                    WPJOBPORTALincluder::getJSModel('emailtemplate')->sendMail(2, 2, $wpjobportal_id,$wpjobportal_mailextradata); // 2 for job,2 for DELETE job
                    // action hook for delete job
                    do_action('wpjobportal_after_delete_job_hook',$wpjobportal_id);
                }
            } else {
                $wpjobportal_notdeleted += 1;
            }
        }
        if ($wpjobportal_notdeleted == 0) {
            WPJOBPORTALMessages::$wpjobportal_counter = false;
            return WPJOBPORTAL_DELETED;
        } else {
            WPJOBPORTALMessages::$wpjobportal_counter = $wpjobportal_notdeleted;
            return WPJOBPORTAL_DELETE_ERROR;
        }
    }

    function jobCanDelete($wpjobportal_jobid) {
        if (!is_numeric($wpjobportal_jobid))
            return false;
        if(!wpjobportal::$_common->wpjp_isadmin()){
            if(!$this->getIfJobOwner($wpjobportal_jobid)){
                return false;
            }
        }
        $query = "SELECT
                    ( SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE jobid = " . (int) ($wpjobportal_jobid) . ")
                    AS total ";
        $wpjobportal_total = wpjobportaldb::get_var($query);
        if ($wpjobportal_total > 0)
            return false;
        else
            return true;
    }

    function getJobInfoForEmail($wpjobportal_jobid) {
        if ((is_numeric($wpjobportal_jobid) == false))
            return false;
        $query = "SELECT job.title AS jobtitle, company.contactemail AS useremail,company.name AS companyname, user.first_name AS username
                    FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                    ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid=company.id
                    JOIN `" . wpjobportal::$_db->prefix . "wj_portal_users` AS user ON user.id = job.uid
                    WHERE job.id =" . (int) ($wpjobportal_jobid);
        $return_value = wpjobportaldb::get_row($query);
        return $return_value;
    }

    function jobEnforceDelete($wpjobportal_jobid, $wpjobportal_uid) {
        if (is_numeric($wpjobportal_jobid) == false)
            return false;
        $wpjobportal_serverjodid = 0;
        $wpjobportal_inquery = "";
        $foq = "";
        $wpjobportal_select_query = "";
        if(in_array('message', wpjobportal::$_active_addons)){
            $wpjobportal_select_query .= ",message";
            $wpjobportal_inquery .= " LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_messages` AS message ON job.id=message.jobid";
        }
        if(in_array('shortlist', wpjobportal::$_active_addons)){
            $wpjobportal_select_query .= ",jobshortlist";
            $wpjobportal_inquery .= " LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobshortlist` AS jobshortlist ON job.id=jobshortlist.jobid";
        }
        $query = "DELETE  job,apply,jobcity ";
        $query .= $wpjobportal_select_query;
        $query .= "
                    FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS apply ON job.id=apply.jobid
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` AS jobcity ON job.id=jobcity.jobid";
                    $query .= $wpjobportal_inquery;
                    $query .= " WHERE job.id = " . (int) ($wpjobportal_jobid);
        if (!wpjobportaldb::query($query)) {
            return WPJOBPORTAL_DELETE_ERROR;
        }
        // action hook for delete job
        do_action('wpjobportal_after_delete_job_hook',$wpjobportal_jobid);
        return WPJOBPORTAL_DELETED;
    }

    function checkCall() {
        // DB class limitations
        $query = "UPDATE `" . wpjobportal::$_db->prefix . "wj_portal_config` SET configvalue = configvalue+1 WHERE configname = 'wpjobportalupdatecount'";
        wpjobportaldb::query($query);
        $query = "SELECT configvalue AS wpjobportalupdatecount FROM `" . wpjobportal::$_db->prefix . "wj_portal_config` WHERE configname = 'wpjobportalupdatecount'";
        $wpjobportal_result = wpjobportaldb::get_var($query);
        if ($wpjobportal_result >= 100) {
            WPJOBPORTALincluder::getJSModel('wpjobportal')->getConcurrentrequestdata();
        }
    }

    function getJobId() {

        $query = "Select jobid from `" . wpjobportal::$_db->prefix . "wj_portal_jobs`";
        $wpjobportal_match = '';
        do {

            $wpjobportal_jobid = "";
            $length = 9;
            $possible = "2346789bcdfghjkmnpqrtvwxyzBCDFGHJKLMNPQRTVWXYZ!@#";
            // we refer to the length of $possible a few times, so let's grab it now
            $wpjobportal_maxlength = wpjobportalphplib::wpJP_strlen($possible);
            // check for length overflow and truncate if necessary
            if ($length > $wpjobportal_maxlength) {
                $length = $wpjobportal_maxlength;
            }
            // set up a counter for how many characters are in the password so far
            $wpjobportal_i = 0;
            // add random characters to $password until $length is reached
            while ($wpjobportal_i < $length) {
                // pick a random character from the possible ones
                $char = wpjobportalphplib::wpJP_substr($possible, wp_rand(0, $wpjobportal_maxlength - 1), 1);
                // have we already used this character in $password?

                if (!wpjobportalphplib::wpJP_strstr($wpjobportal_jobid, $char)) {
                    if ($wpjobportal_i == 0) {
                        if (ctype_alpha($char)) {
                            $wpjobportal_jobid .= $char;
                            $wpjobportal_i++;
                        }
                    } else {
                        $wpjobportal_jobid .= $char;
                        $wpjobportal_i++;
                    }
                }
            }

            $wpjobportal_rows = wpjobportaldb::get_results($query);
            foreach ($wpjobportal_rows as $wpjobportal_row) {
                if ($wpjobportal_jobid == $wpjobportal_row->jobid)
                    $wpjobportal_match = 'Y';
                else
                    $wpjobportal_match = 'N';
            }
        }while ($wpjobportal_match == 'Y');
        return $wpjobportal_jobid;
    }

    function getMyJobs($wpjobportal_uid) {
       if (!is_numeric($wpjobportal_uid)) return false;
        # Sorting
        $this->sorting();
        $this->checkCall();
        # 2.9.3 (mockup board 4): status tabs. All / Published / Waiting For Approval / Closed / Expired,
        # with a count for each and the employer's applicant total. The tab comes from ?jobtab=.
        $wpjobportal_closed_ids = array_map('intval', (array) WPJOBPORTALincluder::getJSModel('jobstatus')->getClosedStatusIds());
        $wpjobportal_closed_in = !empty($wpjobportal_closed_ids) ? implode(',', $wpjobportal_closed_ids) : '0';
        $wpjobportal_tab_sql = array(
            'published' => " AND job.status = 1 AND job.stoppublishing >= CURDATE() AND COALESCE(job.jobstatus, 0) NOT IN (" . $wpjobportal_closed_in . ")",
            'pending'   => " AND job.status = 0",
            'closed'    => " AND COALESCE(job.jobstatus, 0) IN (" . $wpjobportal_closed_in . ")",
            'expired'   => " AND job.status = 1 AND job.stoppublishing < CURDATE()",
        );
        $wpjobportal_tab = sanitize_key((string) WPJOBPORTALrequest::getVar('jobtab', 'get', ''));
        $wpjobportal_tab_where = isset($wpjobportal_tab_sql[$wpjobportal_tab]) ? $wpjobportal_tab_sql[$wpjobportal_tab] : '';
        wpjobportal::$_data['myjobs_tab'] = isset($wpjobportal_tab_sql[$wpjobportal_tab]) ? $wpjobportal_tab : 'all';
        $wpjobportal_count_sql = array();
        foreach ($wpjobportal_tab_sql as $wpjobportal_tab_key => $wpjobportal_tab_cond) {
            $wpjobportal_count_sql[] = "SUM(CASE WHEN 1=1" . $wpjobportal_tab_cond . " THEN 1 ELSE 0 END) AS `" . $wpjobportal_tab_key . "`";
        }
        $query = "SELECT COUNT(job.id) AS `all`, " . implode(', ', $wpjobportal_count_sql) . ",
                (SELECT COUNT(ja.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS ja
                    JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS j2 ON j2.id = ja.jobid
                    WHERE j2.uid = " . (int) $wpjobportal_uid . " AND ja.status = 1) AS applicants
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                WHERE job.uid =" . (int) ($wpjobportal_uid);
        wpjobportal::$_data['myjobs_tabs'] = wpjobportaldb::get_row($query);
        # pagination
        $query = "SELECT COUNT(job.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                WHERE job.uid =" . (int) ($wpjobportal_uid) . $wpjobportal_tab_where;
        $wpjobportal_total = wpjobportaldb::get_var($query);
        wpjobportal::$_data['total'] = $wpjobportal_total;
        wpjobportal::$_data[1] = WPJOBPORTALpagination::getPagination($wpjobportal_total,'myjobs');

        # Data Query Listing
        // company is must for job
        $query = "SELECT job.endfeatureddate,job.id,job.uid,job.title,job.isfeaturedjob,job.serverid,job.noofjobs,job.city,job.status,job.jobstatus,
                CONCAT(job.alias,'-',job.id) AS jobaliasid,job.created,job.serverid,company.name AS companyname,company.id AS companyid,company.logofilename,CONCAT(company.alias,'-',company.id) AS compnayaliasid,job.salarytype,job.salarymin,job.salarymax,salaryrangetype.title AS salarydurationtitle,job.currency,
                cat.cat_title, jobtype.title AS jobtypetitle,salaryrangetype.title AS srangetypetitle,
                (SELECT count(jobapply.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
                 WHERE jobapply.jobid = job.id and jobapply.status = 1) AS resumeapplied ,job.params,job.startpublishing,job.stoppublishing, job.description
                 ,LOWER(jobtype.title) AS jobtypetit,jobtype.color AS jobtypecolor,job.is_urgent, job.workplace_type, job.hits
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = job.jobcategory
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON job.city = city.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                WHERE job.uid =" . (int) ($wpjobportal_uid) . $wpjobportal_tab_where;
        # Sorting Merge In Query
        $query.= " ORDER BY" . wpjobportal::$_data['sorting'];
        $query .= wpjobportal::$_db->prepare(" LIMIT %d,%d", WPJOBPORTALpagination::$_offset, WPJOBPORTALpagination::$_limit);
        $wpjobportal_results = wpjobportaldb::get_results($query);
        $wpjobportal_data = array();
        foreach ($wpjobportal_results AS $d) {
            $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
            $wpjobportal_data[] = $d;
        }
        $wpjobportal_results = $wpjobportal_data;
         wpjobportal::$_data[0] = $wpjobportal_data;
        wpjobportal::$wpjobportal_data['fields'] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2);
        wpjobportal::$_data['fields'] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2);
        wpjobportal::$_data['config'] = wpjobportal::$_config->getConfigByFor('job');
        return;
    }

    /**
     * 2.9.3: how many open (published, live) jobs a company has; same rules as getJobsByCompany().
     */
    function countOpenJobsByCompany($cid) {
        if (!is_numeric($cid)) return 0;
        $query = "SELECT COUNT(job.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                WHERE job.status = 1 AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE() AND job.companyid = " . (int) $cid;
        return (int) wpjobportaldb::get_var($query);
    }

    function getJobsByCompany($cid, $wpjobportal_limit = 3) { // 2.9.3: optional limit (Elegant company page shows 6)
        if (!is_numeric($cid)) return false;
        
        $query = "SELECT job.endfeatureddate,job.id,job.uid,job.title,job.isfeaturedjob,job.city,job.status,
        CONCAT(job.alias,'-',job.id) AS jobaliasid,job.created,company.name AS companyname,company.id AS companyid,company.logofilename,job.salarytype,job.salarymin,job.salarymax,salaryrangetype.title AS salarydurationtitle,job.currency,
                cat.cat_title, jobtype.title AS jobtypetitle,salaryrangetype.title AS srangetypetitle ,job.startpublishing,job.stoppublishing
                 ,LOWER(jobtype.title) AS jobtypetit,jobtype.color AS jobtypecolor
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = job.jobcategory
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON job.city = city.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                WHERE job.status = 1 AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE() and company.id =" . (int) ($cid) ;
        # Sorting Merge In Query
        $query.= " ORDER BY job.created DESC LIMIT " . max(1, (int) $wpjobportal_limit);
        $wpjobportal_results = wpjobportaldb::get_results($query);
        $wpjobportal_data = array();
        foreach ($wpjobportal_results AS $d) {
            $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
            $wpjobportal_data[] = $d;
        }
        $wpjobportal_results = $wpjobportal_data;
        return $wpjobportal_data;
    }

    function getJobsByCategories() {
        $query = "SELECT category.cat_title, CONCAT(category.alias,'-',category.id) AS aliasid,category.serverid,category.id AS categoryid
            ,(SELECT count(job.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                WHERE job.status = 1 AND job.jobcategory = category.id AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE())  AS totaljobs
            FROM `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS category
            WHERE category.isactive = 1 AND category.parentid = 0 ORDER BY category.ordering ASC";
        $wpjobportal_categories = wpjobportaldb::get_results($query);
        $wpjobportal_config_array = wpjobportal::$_config->getConfigByFor('category');
        $wpjobportal_subcategory_limit = 3;
        if($wpjobportal_config_array['subcategory_limit'] != ''){ // to handle float value in configuration
            $wpjobportal_subcategory_limit = ceil($wpjobportal_config_array['subcategory_limit']);
        }
        foreach($wpjobportal_categories AS $wpjobportal_category){
            $wpjobportal_total = 0;
            $query = "SELECT category.cat_title, CONCAT(category.alias,'-',category.id) AS aliasid,category.serverid
                ,(SELECT count(job.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                    WHERE job.jobcategory = category.id AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE())  AS totaljobs
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS category
                WHERE category.isactive = 1 AND category.parentid = " . (int) ($wpjobportal_category->categoryid)." ORDER BY category.ordering ASC ";
            $wpjobportal_subcats = wpjobportal::$_db->get_results($query);
            $wpjobportal_category->subcat_count = is_array($wpjobportal_subcats) ? count($wpjobportal_subcats) : 0; // 2.9.3 Elegant tiles show the full number before the limit trims the list
            $wpjobportal_i = 0;
            foreach ($wpjobportal_subcats as $wpjobportal_id => $scat) {
                $wpjobportal_total += $scat->totaljobs;
                if($wpjobportal_subcategory_limit <= $wpjobportal_i){
                    unset($wpjobportal_subcats[$wpjobportal_id]);
                }
                $wpjobportal_i++;
            }
            $wpjobportal_category->subcat = $wpjobportal_subcats;
            $wpjobportal_category->total_sub_jobs = $wpjobportal_total;
        }


        if(wpjobportal::$_configuration['job_resume_show_all_categories'] == 0){//conifguration based
            $final_arr = array();
            foreach ($wpjobportal_categories as $wpjobportal_job_category) {
                if($wpjobportal_job_category->totaljobs != 0 || $wpjobportal_job_category->total_sub_jobs != 0){
                    $final_arr[] = $wpjobportal_job_category;
                }
            }
            $wpjobportal_categories = $final_arr;
        }

        wpjobportal::$_data[0] = $wpjobportal_categories;
        wpjobportal::$_data['config'] =  wpjobportal::$_config->getConfigByFor('category');
        return;
    }

    function getJobsByTypes() {
        $query = "SELECT jobtype.title,jobtype.id, jobtype.serverid,CONCAT(jobtype.alias,'-',jobtype.id) AS alias
                ,(SELECT count(job.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                where job.status = 1 AND job.jobtype = jobtype.id AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE())  AS totaljobs
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype
                WHERE jobtype.isactive = 1 ORDER BY jobtype.ordering ASC"; // to show job types by the ordering set from admin side
        wpjobportal::$_data[0] = wpjobportaldb::get_results($query);
        wpjobportal::$_data['config'] =  wpjobportal::$_config->getConfigByFor('jobtype');
        return;
    }


    function getJobsByCities(){
        $query="SELECT city.id AS cityid, city.name AS cityname
                ,country.name AS countryname,COUNT(job.id) AS totaljobs
                FROM `". wpjobportal::$_db->prefix ."wj_portal_jobcities` AS jobc
                JOIN `". wpjobportal::$_db->prefix ."wj_portal_jobs` AS job ON jobc.jobid = job.id
                JOIN `". wpjobportal::$_db->prefix ."wj_portal_cities` AS city ON city.id = jobc.cityid
                JOIN `". wpjobportal::$_db->prefix ."wj_portal_countries` AS country ON country.id = city.countryid
                WHERE country.enabled = 1 AND job.status = 1
                AND job.stoppublishing >= CURDATE() AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) GROUP BY city.id ORDER BY cityname";
        $wpjobportal_data = wpjobportaldb::get_results($query);
        wpjobportal::$_data[0] = $wpjobportal_data;
        wpjobportal::$_data['config'] =  wpjobportal::$_config->getConfigByFor('jobcity');
        return;
    }


    private function makeQueryFromArray($for, $wpjobportal_array) {
        if (empty($wpjobportal_array))
            return false;

        if (!is_array($wpjobportal_array) && $for != 'metakeywords' && $for != 'tags') {
            $wpjobportal_newarray[] = $wpjobportal_array;
            $wpjobportal_array = $wpjobportal_newarray;
        }
        $qa = array();
        switch ($for) {
            case 'metakeywords':
                $wpjobportal_array = wpjobportalphplib::wpJP_explode(",", $wpjobportal_array);
                $wpjobportal_total = count($wpjobportal_array);
                if ($wpjobportal_total > 5)
                    $wpjobportal_total = 5;
                for ($wpjobportal_i = 0; $wpjobportal_i < $wpjobportal_total; $wpjobportal_i++) {
                    $qa[] = wpjobportal::$_db->prepare("job.metakeywords LIKE %s", wpjobportaldb::like($wpjobportal_array[$wpjobportal_i]));
                }
                break;
            case 'company':
                foreach ($wpjobportal_array as $wpjobportal_item) {
                    if (is_numeric($wpjobportal_item)) {
                        $qa[] = "job.companyid = " . (int) ($wpjobportal_item);
                    }
                }
                break;
            case 'category':
                foreach ($wpjobportal_array as $wpjobportal_item) {
                    if (is_numeric($wpjobportal_item)) {
                        $query = wpjobportal::$_db->prepare("SELECT id FROM `" . wpjobportal::$_db->prefix . "wj_portal_categories` WHERE parentid = %d", absint($wpjobportal_item));
                        $cats = wpjobportaldb::get_results($query);
                        $wpjobportal_ids = [];
                        foreach ($cats as $cat) {
                            $wpjobportal_ids[] = $cat->id;
                        }
                        $wpjobportal_ids[] = $wpjobportal_item;
                        $wpjobportal_ids = wpjobportaldb::prepareIn($wpjobportal_ids);
                        if ($wpjobportal_ids) {
                            $qa[] = "job.jobcategory IN(" . $wpjobportal_ids . ")";
                        }
                    }
                }
                break;
            case 'careerlevel':
                foreach ($wpjobportal_array as $wpjobportal_item) {
                    if (is_numeric($wpjobportal_item)) {
                        $qa[] = "job.careerlevel = " . (int) ($wpjobportal_item);
                    }
                }
                break;
            case 'jobtype':
                foreach ($wpjobportal_array as $wpjobportal_item) {
                    if (is_numeric($wpjobportal_item)) {
                        $qa[] = "job.jobtype = " . (int) ($wpjobportal_item);
                    }
                }
                break;

            case 'workplace_type':
                foreach ($wpjobportal_array as $wpjobportal_item) {
                    if (is_numeric($wpjobportal_item)) {
                        $qa[] = "job.workplace_type = " . (int) ($wpjobportal_item);
                    }
                }
                break;
            case 'jobstatus':
                foreach ($wpjobportal_array as $wpjobportal_item) {
                    if (is_numeric($wpjobportal_item)) {
                        $qa[] = "job.jobstatus = " . (int) ($wpjobportal_item);
                    }
                }
                break;
            case 'education':
                foreach ($wpjobportal_array as $wpjobportal_item) {
                    if (is_numeric($wpjobportal_item)) {
                        $qa[] = "job.educationid = " . (int) ($wpjobportal_item);
                    }
                }
                break;
            case 'city':
                $a = wpjobportalphplib::wpJP_explode(',', $wpjobportal_array[0]);
                foreach ($a as $wpjobportal_item) {
                    if (is_numeric($wpjobportal_item)) {
                        //$qa[] = "job.city LIKE '%" . esc_sql($wpjobportal_item) . "%'";
                        $qa[] = "  FIND_IN_SET('" . (int) $wpjobportal_item . "', job.city) > 0 ";
                    }
                }
                break;
            case 'job_cities':
                foreach ($wpjobportal_array as $wpjobportal_item) {
                    if (is_numeric($wpjobportal_item)) {
                        //$qa[] = "job.city LIKE '%" . esc_sql($wpjobportal_item) . "%'";
                        $qa[] = "  FIND_IN_SET('" . (int) $wpjobportal_item . "', job.city) > 0 ";
                    }
                }
                break;
            case 'tags':
            case 'job_tags':
                // Both shapes arrive here. The tag control posts a comma
                // separated string, and the AJAX filter posts one value per
                // checked box - an array. Exploding an array is a fatal error
                // in PHP 8, which killed the AJAX request, and a filter request
                // that 500s looks from the page exactly like a tag that matches
                // no jobs at all.
                if (!is_array($wpjobportal_array)) {
                    $wpjobportal_array = wpjobportalphplib::wpJP_explode(',', (string) $wpjobportal_array);
                }

                foreach ($wpjobportal_array as $wpjobportal_item) {
                    if (!is_scalar($wpjobportal_item)) {
                        continue;
                    }

                    $wpjobportal_item = trim((string) $wpjobportal_item);
                    if ($wpjobportal_item === '') {
                        continue;
                    }

                    $qa[] = wpjobportal::$_db->prepare("job.tags LIKE %s", wpjobportaldb::like($wpjobportal_item));
                }
                break;
            case 'jobid': // new case for shortcode atttributes
                // Sanitize every item in the array to an absolute integer
                $sanitized_ids = array_map( 'absint', $wpjobportal_array );

                // Remove any 0 values (invalid/malicious inputs)
                $sanitized_ids = array_filter( $sanitized_ids );

                // Only append to the query if we have valid IDs left
                if ( ! empty( $sanitized_ids ) ) {
                    $wpjobportal_job_id_list = implode( ',', $sanitized_ids );
                    $qa[] = "  job.id IN (" . $wpjobportal_job_id_list . ") ";
                }
                // $wpjobportal_job_id_list = implode(',', $wpjobportal_array);
                // $qa[] = "  job.id IN (" . esc_sql($wpjobportal_job_id_list) . ") ";
                break;
            default:
                return false;
                break;
        }
        $query = implode(" OR ", $qa);
        return $query;
    }

    function getRSSJobs() {
        $wpjobportal_job_rss = wpjobportal::$_config->getConfigurationByConfigName('job_rss');
        if ($wpjobportal_job_rss == 1) {
            $wpjobportal_curdate = gmdate('Y-m-d H:i:s');
            $query = "SELECT job.title,job.noofjobs,job.id, cat.cat_title,company.logofilename AS logofilename,company.id AS companyid,
                        company.name AS comp_title,jobtype.title AS jobtype,jobstatus.title AS jobstatus,job.jobstatus AS jobstatusid,CONCAT(job.alias,'-',job.id) AS jobaliasid,salarytype.title AS salarytype
                        FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                        ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
                        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON job.jobcategory = cat.id
                        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON job.jobtype = jobtype.id
                        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobstatus` AS jobstatus ON job.jobstatus = jobstatus.id
                        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salarytype ON job.salaryduration = salarytype.id
                        WHERE job.status = 1 AND job.startpublishing <= %s AND job.stoppublishing >= %s";
            $query = wpjobportal::$_db->prepare($query, $wpjobportal_curdate, $wpjobportal_curdate);
            $query .= " ORDER BY  job.startpublishing DESC";
            $wpjobportal_jobs = wpjobportal::$_db->get_results($query);
            return $wpjobportal_jobs;
        }
        return false;
    }

    private function processShortcodeAttributes() {
        $wpjobportal_inquery = "";

        /* shortcode attributes
    'companies' => '',
    'categories' => '',
    'types' => '',
    'locations' => '',
    'ids' => '',
         */

        // comapnies
        $wpjobportal_company_list = WPJOBPORTALrequest::getVar('companies', 'shortcode_option', false);
        if ($wpjobportal_company_list && $wpjobportal_company_list !='' ) {
            $wpjobportal_company_array = explode(',', $wpjobportal_company_list);// attribute contains comma seprated list. converting it into array to use exsisting code
            $res = $this->makeQueryFromArray('company', $wpjobportal_company_array);
            if ($res){
                $wpjobportal_inquery .= " AND ( " . $res. " )";
            }
        }

        // cateogries
        $wpjobportal_category_list = WPJOBPORTALrequest::getVar('categories', 'shortcode_option', false);
        if ($wpjobportal_category_list && $wpjobportal_category_list !='' ) {
            $wpjobportal_category_array = explode(',', $wpjobportal_category_list);// attribute contains comma seprated list. converting it into array to use exsisting code
            $res = $this->makeQueryFromArray('category', $wpjobportal_category_array);
            if ($res){
                $wpjobportal_inquery .= " AND ( " . $res. " )";
            }
        }


        // jobtypes
        $wpjobportal_jobtype_list = WPJOBPORTALrequest::getVar('types', 'shortcode_option', false);
        if ($wpjobportal_jobtype_list && $wpjobportal_jobtype_list !='') {
            $wpjobportal_jobtype_array = explode(',', $wpjobportal_jobtype_list);// attribute contains comma seprated list. converting it into array to use exsisting code
            $res = $this->makeQueryFromArray('jobtype', $wpjobportal_jobtype_array);
            if ($res){
                $wpjobportal_inquery .= " AND ( " . $res. " )";
            }
        }

        // cities
        $cities_list = WPJOBPORTALrequest::getVar('locations', 'shortcode_option', false);
        if ($cities_list && $cities_list !='' ) {
            $cities_array = explode(',', $cities_list);// attribute contains comma seprated list. converting it into array to use exsisting code
            $res = $this->makeQueryFromArray('job_cities', $cities_array);
            if ($res){
                $wpjobportal_inquery .= " AND ( " . $res. " )";// $res has quotes can not esc_sql it
            }
        }

        // job ids
        $wpjobportal_job_id_list = WPJOBPORTALrequest::getVar('ids', 'shortcode_option', false);
        if ($wpjobportal_job_id_list && $wpjobportal_job_id_list !='' ) {
            $wpjobportal_job_id_array = explode(',', $wpjobportal_job_id_list);// attribute contains comma seprated list. converting it into array to use exsisting code
            $res = $this->makeQueryFromArray('jobid', $wpjobportal_job_id_array);
            if ($res){
                $wpjobportal_inquery .= " AND ( " . $res. " )";// $res has quotes can not esc_sql it
            }
        }


        // career levels
        $careerlevel_list = WPJOBPORTALrequest::getVar('careerlevels', 'shortcode_option', false);
        if ($careerlevel_list && $careerlevel_list !='' ) {
            $careerlevel_array = explode(',', $careerlevel_list);// attribute contains comma seprated list. converting it into array to use exsisting code
            $res = $this->makeQueryFromArray('careerlevel', $careerlevel_array);
            if ($res){
                $wpjobportal_inquery .= " AND ( " . $res. " )";
            }
        }

        // job statuses
        $wpjobportal_jobstatus_list = WPJOBPORTALrequest::getVar('jobstatuses', 'shortcode_option', false);
        if ($wpjobportal_jobstatus_list && $wpjobportal_jobstatus_list !='' ) {
            $wpjobportal_jobstatus_array = explode(',', $wpjobportal_jobstatus_list);// attribute contains comma seprated list. converting it into array to use exsisting code
            $res = $this->makeQueryFromArray('jobstatus', $wpjobportal_jobstatus_array);
            if ($res){
                $wpjobportal_inquery .= " AND ( " . $res. " )";
            }
        }


        // tags
        $wpjobportal_tags_list = WPJOBPORTALrequest::getVar('tags', 'shortcode_option', false);
        if ($wpjobportal_tags_list && $wpjobportal_tags_list !='' ) {
            $wpjobportal_tags_array = explode(',', $wpjobportal_tags_list);// attribute contains comma seprated list. converting it into array to use exsisting code
            $res = $this->makeQueryFromArray('job_tags', $wpjobportal_tags_array);
            if ($res){
                $wpjobportal_inquery .= " AND ( " . $res. " )";// $res has quotes can not esc_sql it
            }
        }

        //handle attirbute for ordering
        $sorting = WPJOBPORTALrequest::getVar('sorting', 'shortcode_option', false);
        if($sorting && $sorting != ''){
            $this->makeOrderingQueryFromShortcodeAttributes($sorting);
            wpjobportal::$_data['shortcode_option_sorting'] = $sorting;
        }

        //handle attirbute for no of jobs
        $wpjobportal_no_of_jobs = WPJOBPORTALrequest::getVar('no_of_jobs', 'shortcode_option', false);
        if($wpjobportal_no_of_jobs && $wpjobportal_no_of_jobs != ''){
            wpjobportal::$_data['shortcode_option_no_of_jobs'] = (int) $wpjobportal_no_of_jobs;
        }


        // handle visibilty of data based on shortcode
        $this->handleDataVisibilityByShortcodeAttributes();

        return $wpjobportal_inquery;
    }


    function handleDataVisibilityByShortcodeAttributes() {
        /*
            'hide_filter' => '',
            'hide_filter_job_title' => '',
            'hide_filter_job_location' => '',
        */

        //handle attirbute for hide filter on job listing
        $wpjobportal_hide_filter = WPJOBPORTALrequest::getVar('hide_filter', 'shortcode_option', false);
        if($wpjobportal_hide_filter && $wpjobportal_hide_filter != ''){
            wpjobportal::$_data['shortcode_option_hide_filter'] = 1;
        }

        //handle attirbute for hide job title filter on job listing
        $wpjobportal_hide_filter_job_title = WPJOBPORTALrequest::getVar('hide_filter_job_title', 'shortcode_option', false);
        if($wpjobportal_hide_filter_job_title && $wpjobportal_hide_filter_job_title != ''){
            wpjobportal::$_data['shortcode_option_hide_filter_job_title'] = 1;
        }

        //handle attirbute for hide job location filter on job listing
        $wpjobportal_hide_filter_job_location = WPJOBPORTALrequest::getVar('hide_filter_job_location', 'shortcode_option', false);
        if($wpjobportal_hide_filter_job_location && $wpjobportal_hide_filter_job_location != ''){
            wpjobportal::$_data['shortcode_option_hide_filter_job_location'] = 1;
        }

        //handle attirbute for hide company logo on job listing
        $wpjobportal_hide_company_logo = WPJOBPORTALrequest::getVar('hide_company_logo', 'shortcode_option', false);
        if($wpjobportal_hide_company_logo && $wpjobportal_hide_company_logo != ''){
            wpjobportal::$_data['shortcode_option_hide_company_logo'] = 1;
        }

        //handle attirbute for hide company name on job listing
        $wpjobportal_hide_company_name = WPJOBPORTALrequest::getVar('hide_company_name', 'shortcode_option', false);
        if($wpjobportal_hide_company_name && $wpjobportal_hide_company_name != ''){
            wpjobportal::$_data['shortcode_option_hide_company_name'] = 1;
        }

    }

    function makeOrderingQueryFromShortcodeAttributes($sorting) {
        switch ($sorting) {
            case "title_desc":
                wpjobportal::$_ordering = "job.title DESC";
                break;
            case "title_asc":
                wpjobportal::$_ordering = "job.title ASC";
                break;
            case "category_desc":
                wpjobportal::$_ordering = "cat.cat_title DESC";
                break;
            case "category_asc":
                wpjobportal::$_ordering = "cat.cat_title ASC";
                break;
            case "jobtype_desc":
                wpjobportal::$_ordering = "jobtype.title DESC";
                break;
            case "jobtype_asc":
                wpjobportal::$_ordering = "jobtype.title ASC";
                break;
            case "jobstatus_desc":
                wpjobportal::$_ordering = "job.status DESC";
                break;
            case "jobstatus_asc":
                wpjobportal::$_ordering = "job.status ASC";
                break;
            case "company_desc":
                wpjobportal::$_ordering = "company.name DESC";
                break;
            case "company_asc":
                wpjobportal::$_ordering = "company.name ASC";
                break;
            case "salary_desc":
                wpjobportal::$_ordering = "job.salarymax DESC"; // FIXED
                break;
            case "salary_asc":
                wpjobportal::$_ordering = "job.salarymin ASC"; // FIXED
                break;
            case "posted_desc":
                wpjobportal::$_ordering = "job.created DESC";
                break;
            case "posted_asc":
                wpjobportal::$_ordering = "job.created ASC";
                break;
        }

        return;
    }



    /** W-17: every word must appear, in any order, in the title, company, category or tags. */
    private function everyWordQuery($wpjobportal_text) {
        $wpjobportal_db = wpjobportal::$_db;
        $wpjobportal_prefix = $wpjobportal_db->prefix . 'wj_portal_';
        $wpjobportal_query = '';
        foreach (preg_split('/\s+/u', trim((string) $wpjobportal_text), -1, PREG_SPLIT_NO_EMPTY) as $wpjobportal_word) {
            $wpjobportal_like = '%' . $wpjobportal_db->esc_like($wpjobportal_word) . '%';
            $wpjobportal_query .= $wpjobportal_db->prepare(
                " AND (job.title LIKE %s OR job.tags LIKE %s
                    OR job.companyid IN (SELECT id FROM `" . $wpjobportal_prefix . "companies` WHERE name LIKE %s)
                    OR job.jobcategory IN (SELECT id FROM `" . $wpjobportal_prefix . "categories` WHERE cat_title LIKE %s))",
                $wpjobportal_like, $wpjobportal_like, $wpjobportal_like, $wpjobportal_like
            );
        }
        return $wpjobportal_query;
    }

    /**
     * W-17: turn city text into city ids. Null when the value is already ids or
     * empty; otherwise the matching ids ('' when none) and the text as typed.
     */
    private function resolveTypedCity($wpjobportal_city) {
        if (!is_string($wpjobportal_city) || trim($wpjobportal_city) === '') {
            return null;
        }
        $wpjobportal_parts = array_map('trim', explode(',', $wpjobportal_city));
        $wpjobportal_ids = array_filter($wpjobportal_parts, 'is_numeric');
        $wpjobportal_words = array_values(array_diff($wpjobportal_parts, $wpjobportal_ids));
        if (empty($wpjobportal_words) || $wpjobportal_words[0] === '') {
            return null;
        }
        $wpjobportal_db = wpjobportal::$_db;
        $wpjobportal_found = $wpjobportal_db->get_col($wpjobportal_db->prepare(
            "SELECT id FROM `" . $wpjobportal_db->prefix . "wj_portal_cities` WHERE name LIKE %s LIMIT 50",
            $wpjobportal_db->esc_like($wpjobportal_words[0]) . '%'
        ));
        $wpjobportal_all = array_unique(array_merge(array_map('intval', $wpjobportal_ids), array_map('intval', (array) $wpjobportal_found)));
        return array('ids' => implode(',', $wpjobportal_all), 'text' => $wpjobportal_words[0]);
    }

    private function getRefinedJobs($wpjobportal_searchajax = null) {
        $wpjobportal_inquery = "";
        if($wpjobportal_searchajax == null){
            $wpjobportal_keywords_a = isset(wpjobportal::$_search['jobs']['metakeywords']) ? wpjobportal::$_search['jobs']['metakeywords'] : '';
        }else{
            $wpjobportal_keywords_a = isset($wpjobportal_searchajax['metakeywords']) ? $wpjobportal_searchajax['metakeywords'] : '';
        }
        if ($wpjobportal_keywords_a) {
            wpjobportal::$_data['filter']['metakeywords'] = $wpjobportal_keywords_a;
            $res = $this->makeQueryFromArray('metakeywords', $wpjobportal_keywords_a);
            if ($res)
                $wpjobportal_inquery .= " AND ( " . $res . " )";
        }
        if($wpjobportal_searchajax == null){
            $wpjobportal_jobtitle = isset(wpjobportal::$_search['jobs']['jobtitle']) ? wpjobportal::$_search['jobs']['jobtitle'] : '';
        }else{
            $wpjobportal_jobtitle = isset($wpjobportal_searchajax['jobtitle']) ? $wpjobportal_searchajax['jobtitle'] : '';
        }
        if ($wpjobportal_jobtitle) {
            wpjobportal::$_data['filter']['jobtitle'] = $wpjobportal_jobtitle;
            $wpjobportal_inquery .= $this->everyWordQuery($wpjobportal_jobtitle);
        }
        if($wpjobportal_searchajax == null){
            $wpjobportal_company_a = isset(wpjobportal::$_search['jobs']['company']) ? wpjobportal::$_search['jobs']['company'] : '';
        }else{
            $wpjobportal_company_a = isset($wpjobportal_searchajax['company']) ? $wpjobportal_searchajax['company'] : '';
        }
        if ($wpjobportal_company_a) {
            wpjobportal::$_data['filter']['company'] = $wpjobportal_company_a;
            $res = $this->makeQueryFromArray('company', $wpjobportal_company_a);
            if ($res)
                $wpjobportal_inquery .= " AND ( " . $res. " )";
        }
        if($wpjobportal_searchajax == null){
            $wpjobportal_category_a = isset(wpjobportal::$_search['jobs']['category']) ? wpjobportal::$_search['jobs']['category'] : '';
        }else{
            $wpjobportal_category_a = isset($wpjobportal_searchajax['category']) ? $wpjobportal_searchajax['category'] : '';
        }
        if ($wpjobportal_category_a) {
            wpjobportal::$_data['filter']['category'] = $wpjobportal_category_a;
            $res = $this->makeQueryFromArray('category', $wpjobportal_category_a);
            if ($res)
                $wpjobportal_inquery .= " AND ( " . $res . " )";
        }
        if($wpjobportal_searchajax == null){
            $wpjobportal_jobtype_a = isset(wpjobportal::$_search['jobs']['jobtype']) ? wpjobportal::$_search['jobs']['jobtype'] : '';
        }else{
            $wpjobportal_jobtype_a = isset($wpjobportal_searchajax['jobtype']) ? $wpjobportal_searchajax['jobtype'] : '';
        }
        if ($wpjobportal_jobtype_a) {
            wpjobportal::$_data['filter']['jobtype'] = $wpjobportal_jobtype_a;
            $res = $this->makeQueryFromArray('jobtype', $wpjobportal_jobtype_a);
            if ($res)
                $wpjobportal_inquery .= " AND ( " . $res . " )";
        }
        if($wpjobportal_searchajax == null){
            $careerlevel_a = isset(wpjobportal::$_search['jobs']['careerlevel']) ? wpjobportal::$_search['jobs']['careerlevel'] : '';
        }else{
            $careerlevel_a = isset($wpjobportal_searchajax['careerlevel']) ? $wpjobportal_searchajax['careerlevel'] : '';
        }
        if ($careerlevel_a) {
            wpjobportal::$_data['filter']['careerlevel'] = $careerlevel_a;
            $res = $this->makeQueryFromArray('careerlevel', $careerlevel_a);
            if ($res)
                $wpjobportal_inquery .= " AND ( " .$res . " )";
        }
        if($wpjobportal_searchajax == null){
            $wpjobportal_jobstatus_a = isset(wpjobportal::$_search['job']['jobstatus']) ? wpjobportal::$_search['job']['jobstatus'] : '';
        }else{
            $wpjobportal_jobstatus_a = isset($wpjobportal_searchajax['jobstatus']) ? $wpjobportal_searchajax['jobstatus'] : '';
        }
        if ($wpjobportal_jobstatus_a) {
            wpjobportal::$_data['filter']['jobstatus'] = $wpjobportal_jobstatus_a;
            $res = $this->makeQueryFromArray('jobstatus', $wpjobportal_jobstatus_a);
            if ($res)
                $wpjobportal_inquery .= " AND ( " . $res . " )";
        }
        if($wpjobportal_searchajax == null){
            $symbol = isset(wpjobportal::$_search['jobs']['currencyid']) ? wpjobportal::$_search['jobs']['currencyid'] : '';
        }else{
            $symbol = isset($wpjobportal_searchajax['currencyid']) ? $wpjobportal_searchajax['currencyid'] : '';
        }
        if ($symbol) {
            if (is_numeric($symbol)) {
                wpjobportal::$_data['filter']['currencyid'] = $symbol;
                $wpjobportal_inquery .= " AND job.currencyid = " . (int) ($symbol);
            }
        }

        if($wpjobportal_searchajax == null){
            $wpjobportal_salarytype = isset(wpjobportal::$_search['jobs']['salarytype']) ? wpjobportal::$_search['jobs']['salarytype'] : '';
        }else{
            $wpjobportal_salarytype = isset($wpjobportal_searchajax['salarytype']) ? $wpjobportal_searchajax['salarytype'] : '';
        }

        if ($wpjobportal_salarytype) {
            if (is_numeric($wpjobportal_salarytype)) {
                wpjobportal::$_data['filter']['salarytype'] = $wpjobportal_salarytype;
                $wpjobportal_inquery .= " AND job.salarytype = " . (int) ($wpjobportal_salarytype);
            }
        }


        ///Salary max min
        if($wpjobportal_searchajax == null){
            $wpjobportal_salaryfixed = isset(wpjobportal::$_search['jobs']['salaryfixed']) ? wpjobportal::$_search['jobs']['salaryfixed'] : '';
        }else{
            $wpjobportal_salaryfixed = isset($wpjobportal_searchajax['salaryfixed']) ? $wpjobportal_searchajax['salaryfixed'] : '';
        }

        if ($wpjobportal_salaryfixed) {
            if (is_numeric($wpjobportal_salaryfixed)) {
                wpjobportal::$_data['filter']['salaryfixed'] = $wpjobportal_salaryfixed;
                if ($wpjobportal_salarytype == 2) {
                    $wpjobportal_inquery .= " AND job.salarymax = " . (int) ($wpjobportal_salaryfixed);
                }
            }
        }

        if($wpjobportal_searchajax == null){
            $wpjobportal_salaryduration = isset(wpjobportal::$_search['jobs']['salaryduration']) ? wpjobportal::$_search['jobs']['salaryduration'] : '';
        }else{
            $wpjobportal_salaryduration = isset($wpjobportal_searchajax['salaryduration']) ? $wpjobportal_searchajax['salaryduration'] : '';
        }

        if ($wpjobportal_salaryduration) {
            if (is_numeric($wpjobportal_salaryduration)) {
                wpjobportal::$_data['filter']['salaryduration'] = $wpjobportal_salaryduration;
                if ($wpjobportal_salarytype == 2 || $wpjobportal_salarytype == 3) {
                    $wpjobportal_inquery .= " AND job.salaryduration = " . (int) ($wpjobportal_salaryduration);
                }
            }
        }

        if($wpjobportal_searchajax == null){
            $wpjobportal_salarymin = isset(wpjobportal::$_search['jobs']['salarymin']) ? wpjobportal::$_search['jobs']['salarymin'] : '';
        }else{
            $wpjobportal_salarymin = isset($wpjobportal_searchajax['salarymin']) ? $wpjobportal_searchajax['salarymin'] : '';
        }

        if ($wpjobportal_salarymin) {
            if (is_numeric($wpjobportal_salarymin)) {
                wpjobportal::$_data['filter']['salarymin'] = $wpjobportal_salarymin;
                if ($wpjobportal_salarytype == 3) {
                    $wpjobportal_inquery .= " AND job.salarymin >= " . (int) ($wpjobportal_salarymin);
                }
            }
        }

        if($wpjobportal_searchajax == null){
            $wpjobportal_salarymax = isset(wpjobportal::$_search['jobs']['salarymax']) ? wpjobportal::$_search['jobs']['salarymax'] : '';
        }else{
            $wpjobportal_salarymax = isset($wpjobportal_searchajax['salarymax']) ? $wpjobportal_searchajax['salarymax'] : '';
        }

        if ($wpjobportal_salarymax) {
            if (is_numeric($wpjobportal_salarymax)) {
                wpjobportal::$_data['filter']['salarymax'] = $wpjobportal_salarymax;
                if ($wpjobportal_salarytype == 3) {
                    $wpjobportal_inquery .= " AND job.salarymax <= " . (int) ($wpjobportal_salarymax);
                }
            }
        }

        // if($wpjobportal_searchajax == null){
        //     $srangetype = isset(wpjobportal::$_search['jobs']['salaryrangetype']) ? wpjobportal::$_search['jobs']['salaryrangetype'] : '';;
        // }else{
        //     $srangetype = isset($wpjobportal_searchajax['salaryrangetype']) ? $wpjobportal_searchajax['salaryrangetype'] : '';
        // }
        // if ($srangetype) {
        //     if (is_numeric($srangetype)) {
        //         wpjobportal::$_data['filter']['salaryrangetype'] = $srangetype;
        //         $wpjobportal_inquery .= " AND job.salaryrangetype = " . (int) ($srangetype);
        //     }
        // }

        if($wpjobportal_searchajax == null){
            $wpjobportal_educationid_a = isset(wpjobportal::$_search['jobs']['educationid']) ? wpjobportal::$_search['jobs']['educationid'] : '';
        }else{
            $wpjobportal_educationid_a = isset($wpjobportal_searchajax['educationid']) ? $wpjobportal_searchajax['educationid'] : '';
        }
        if ($wpjobportal_educationid_a) {
            wpjobportal::$_data['filter']['educationid'] = $wpjobportal_educationid_a;
            $res = $this->makeQueryFromArray('education', $wpjobportal_educationid_a);
            if ($res)
                $wpjobportal_inquery .= " AND ( " . $res . " )";
        }

        if($wpjobportal_searchajax == null){
            $city_a = isset(wpjobportal::$_search['jobs']['city']) ? wpjobportal::$_search['jobs']['city'] : '';
        }else{
            $city_a = isset($wpjobportal_searchajax['city']) ? $wpjobportal_searchajax['city'] : '';
        }

        // W-17: a city typed but not picked from the list still counts
        $wpjobportal_typed_city = $this->resolveTypedCity($city_a);
        if ($wpjobportal_typed_city !== null) {
            $city_a = $wpjobportal_typed_city['ids'];
            if ($city_a === '') {
                wpjobportal::$_data['filter']['city_not_found'] = $wpjobportal_typed_city['text'];
                $wpjobportal_inquery .= " AND 1 = 0";
            }
        }
        if ($city_a) {
            wpjobportal::$_data['filter']['city_ids'] = $city_a;
            wpjobportal::$_data['filter']['city'] = wpjobportal::$_common->getCitiesForFilter($city_a);
            $res = $this->makeQueryFromArray('city', $city_a);
            if ($res)
                $wpjobportal_inquery .= " AND ( " . $res . " )";
        }
        if($wpjobportal_searchajax == null){
            if(in_array('tag',wpjobportal::$_active_addons)){
                $wpjobportal_tags_a = isset(wpjobportal::$_search['jobs']['tags']) ? wpjobportal::$_search['jobs']['tags'] : '';
            }
        }else{
            if(in_array('tag',wpjobportal::$_active_addons)){
                $wpjobportal_tags_a = isset($wpjobportal_searchajax['tags']) ? $wpjobportal_searchajax['tags'] : '';
            }
        }
        if(in_array('tag',wpjobportal::$_active_addons)){
            if ($wpjobportal_tags_a) {
                wpjobportal::$_data['filter']['tags'] = $wpjobportal_tags_a;
                $res = $this->makeQueryFromArray('tags', $wpjobportal_tags_a);
                if ($res)
                    $wpjobportal_inquery .= " AND ( " . $res . " )";
            }
        }
        if($wpjobportal_searchajax == null){
            $workpermit_a = WPJOBPORTALrequest::getVar('workpermit', 'post'); // workpermit countries
        }else{
            $workpermit_a = isset($wpjobportal_searchajax['workpermit']) ? $wpjobportal_searchajax['workpermit'] : '';
        }
        if ($workpermit_a) {
            wpjobportal::$_data['filter']['workpermit'] = $workpermit_a;
            $res = $this->makeQueryFromArray('workpermit', $workpermit_a);
            if ($res)
                $wpjobportal_inquery .= " AND ( " . $res . " )";
        }
        if($wpjobportal_searchajax == null){
            $wpjobportal_requiredtravel = WPJOBPORTALrequest::getVar('requiredtravel', 'post');
        }else{
            $wpjobportal_requiredtravel = isset($wpjobportal_searchajax['requiredtravel']) ? $wpjobportal_searchajax['requiredtravel'] : '';
        }
        if ($wpjobportal_requiredtravel) {
            if (is_numeric($wpjobportal_requiredtravel)) {
                wpjobportal::$_data['filter']['requiredtravel'] = $wpjobportal_requiredtravel;
                $wpjobportal_inquery .= " AND job.requiredtravel = " . (int) ($wpjobportal_requiredtravel);
            }
        }

        if($wpjobportal_searchajax == null){
            $duration = WPJOBPORTALrequest::getVar('duration', 'post');
        }else{
            $duration = isset($wpjobportal_searchajax['duration']) ? $wpjobportal_searchajax['duration'] : '';
        }
        if ($duration) {
            wpjobportal::$_data['filter']['duration'] = $duration;
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.duration LIKE %s", wpjobportaldb::like($duration));
        }
        if($wpjobportal_searchajax == null){
            $zipcode = WPJOBPORTALrequest::getVar('zipcode', 'post');
        }else{
            $zipcode = isset($wpjobportal_searchajax['zipcode']) ? $wpjobportal_searchajax['zipcode'] : '';
        }
        if ($zipcode) {
            wpjobportal::$_data['filter']['zipcode'] = $zipcode;
            $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.zipcode LIKE %s", wpjobportaldb::like($zipcode));
        }


        if ($wpjobportal_searchajax == null) {
            $dates_a = isset(wpjobportal::$_search['jobs']['dates']) ? wpjobportal::$_search['jobs']['dates'] : '';
        } else {
            $dates_a = isset($wpjobportal_searchajax['dates']) ? $wpjobportal_searchajax['dates'] : '';
        }

        // Process Date Posted logic
        if (!empty($dates_a) && is_array($dates_a)) {
            wpjobportal::$_data['filter']['dates'] = $dates_a;

            // Determine the maximum range requested. If they check multiple, we honor the largest timeframe.
            $days = 0;
            if (in_array('30d', $dates_a)) {
                $days = 30;
            } elseif (in_array('7d', $dates_a)) {
                $days = 7;
            } elseif (in_array('24h', $dates_a)) {
                $days = 1;
            }

            if ($days > 0) {
                // Calculate the cutoff date based on the current GMT time
                $date_limit = gmdate('Y-m-d H:i:s', strtotime("-{$days} days"));
                $wpjobportal_inquery .= wpjobportal::$_db->prepare(" AND job.created >= %s ", $date_limit);
            }
        }

        // if ($wpjobportal_searchajax == null) {
        //     $wpjobportal_worklplace_type = isset(wpjobportal::$_search['jobs']['workplace_type']) ? wpjobportal::$_search['jobs']['workplace_type'] : '';
        // } else {
        //     $wpjobportal_worklplace_type = isset($wpjobportal_searchajax['workplace_type']) ? $wpjobportal_searchajax['workplace_type'] : '';
        // }
        // if ($wpjobportal_worklplace_type) {
        //     if (is_numeric($wpjobportal_worklplace_type)) {
        //         wpjobportal::$_data['filter']['workplace_type'] = $wpjobportal_worklplace_type;
        //         $wpjobportal_inquery .= " AND job.workplace_type = " . (int) ($wpjobportal_worklplace_type);
        //         echo '<br>';
        //         echo '<br>';
        //         echo var_dump($wpjobportal_inquery);
        //         echo '<br>';
        //     }
        // }

        // new field workplace type
        if($wpjobportal_searchajax == null){
            $wpjobportal_worklplace_type_a = isset(wpjobportal::$_search['jobs']['workplace_type']) ? wpjobportal::$_search['jobs']['workplace_type'] : '';
        }else{
            $wpjobportal_worklplace_type_a = isset($wpjobportal_searchajax['workplace_type']) ? $wpjobportal_searchajax['workplace_type'] : '';
        }
        if ($wpjobportal_worklplace_type_a) {
            wpjobportal::$_data['filter']['workplace_type'] = $wpjobportal_worklplace_type_a;
            $res = $this->makeQueryFromArray('workplace_type', $wpjobportal_worklplace_type_a);
            if ($res)
                $wpjobportal_inquery .= " AND ( " . $res . " )";
        }

        // new field is_urgent
        if($wpjobportal_searchajax == null){
            $wpjobportal_is_urgent = isset(wpjobportal::$_search['jobs']['is_urgent']) ? wpjobportal::$_search['jobs']['is_urgent'] : '';
        }else{
            $wpjobportal_is_urgent = isset($wpjobportal_searchajax['is_urgent']) ? $wpjobportal_searchajax['is_urgent'] : '';
        }
        if (!empty($wpjobportal_is_urgent) &&  $wpjobportal_is_urgent == 1) {
            wpjobportal::$_data['filter']['is_urgent'] = $wpjobportal_is_urgent;
            $wpjobportal_inquery .= " AND job.is_urgent = 1 ";
        }

        //Custom field search
        //start
        $wpjobportal_data = wpjobportal::$_wpjpcustomfield->userFieldsData(2)/*apply_filters('wpjobportal_addons_get_custom_field',false,2)*/;
        $wpjobportal_valarray = array();
        if (!empty($wpjobportal_data)) {
            foreach ($wpjobportal_data as $uf) {
                if($wpjobportal_searchajax == null){
                    //$wpjobportal_valarray[$uf->field] = WPJOBPORTALrequest::getVar($uf->field, 'post');
                    $wpjobportal_valarray[$uf->field] = isset(wpjobportal::$_search['jobs'][$uf->field]) ? wpjobportal::$_search['jobs'][$uf->field] : '';
                }else{
                    $wpjobportal_valarray[$uf->field] = isset($wpjobportal_searchajax[$uf->field]) ? $wpjobportal_searchajax[$uf->field] : '';
                }
                if (isset($wpjobportal_valarray[$uf->field]) && $wpjobportal_valarray[$uf->field] != null) {

                    // ==========================================
                    // SECURITY FIX: ESCAPE VALUES AT THE TOP
                    // ==========================================
                    // esc_sql() natively handles both strings and arrays.
                    // If it receives an array (like in checkbox/multiple cases),
                    // it safely loops through and escapes all nested values automatically.
                    $wpjobportal_valarray[$uf->field] = esc_sql($wpjobportal_valarray[$uf->field]);
                    // ==========================================

                    switch ($uf->userfieldtype) {
                        case 'text':
                        case 'email':
                            $wpjobportal_inquery .= ' AND job.params REGEXP \'"' . esc_sql($uf->field) . '":"[^"]*' . wpjobportalphplib::wpJP_htmlspecialchars($wpjobportal_valarray[$uf->field]) . '.*"\' ';
                            break;
                        case 'combo':
                            $wpjobportal_inquery .= ' AND job.params LIKE \'%"' . esc_sql($uf->field) . '":"' . wpjobportalphplib::wpJP_htmlspecialchars($wpjobportal_valarray[$uf->field]) . '"%\' ';
                            break;
                        case 'depandant_field':
                            $wpjobportal_inquery .= ' AND job.params LIKE \'%"' . esc_sql($uf->field) . '":"' . wpjobportalphplib::wpJP_htmlspecialchars($wpjobportal_valarray[$uf->field]) . '"%\' ';
                            break;
                        case 'radio':
                            $wpjobportal_inquery .= ' AND job.params LIKE \'%"' . esc_sql($uf->field) . '":"' . wpjobportalphplib::wpJP_htmlspecialchars($wpjobportal_valarray[$uf->field]) . '"%\' ';
                            break;
                        case 'checkbox':
                            $finalvalue = '';
                            foreach($wpjobportal_valarray[$uf->field] AS $wpjobportal_value){
                                $finalvalue .= $wpjobportal_value.'.*';
                            }
                            $wpjobportal_inquery .= ' AND job.params REGEXP \'"' . esc_sql($uf->field) . '":"[^"]*' . wpjobportalphplib::wpJP_htmlspecialchars($finalvalue) . '.*"\' ';
                            break;
                        case 'date':
                            if (isset($wpjobportal_valarray[$uf->field]) && $wpjobportal_valarray[$uf->field] != '') {
                                $wpjobportal_valarray[$uf->field] = gmdate('Y-m-d H:i:s',strtotime($wpjobportal_valarray[$uf->field]));
                            }
                            $wpjobportal_inquery .= ' AND job.params LIKE \'%"' . esc_sql($uf->field) . '":"' . wpjobportalphplib::wpJP_htmlspecialchars($wpjobportal_valarray[$uf->field]) . '"%\' ';
                            break;
                        case 'textarea':
                            $wpjobportal_inquery .= ' AND job.params REGEXP \'"' . esc_sql($uf->field) . '":"[^"]*' . wpjobportalphplib::wpJP_htmlspecialchars($wpjobportal_valarray[$uf->field]) . '.*"\' ';
                            break;
                        case 'multiple':
                            $finalvalue = '';
                            foreach($wpjobportal_valarray[$uf->field] AS $wpjobportal_value){
                                $finalvalue .= $wpjobportal_value.'.*';
                            }
                            $wpjobportal_inquery .= ' AND job.params REGEXP \'"' . esc_sql($uf->field) . '":"[^"]*'.wpjobportalphplib::wpJP_htmlspecialchars($finalvalue).'"\'';
                            break;

                    }
                    wpjobportal::$_data['filter']['params'] = $wpjobportal_valarray;
                }
            }
        }

        //end
        return $wpjobportal_inquery;
    }

    function getJobs($wpjobportal_vars,$wpjobportal_id='',$only_featured = 0){
        $this->getOrdering();
        $wpjobportal_inquery = '';

        if (isset($wpjobportal_vars['search']) && $wpjobportal_vars['search'] != null) {
            /*
             * The old saved-search link, "<name>-<id>", still used by themes.
             *
             * It called getSaveSearchForView(), which only the resume models
             * have, so following it was a fatal error. It now replays the
             * search the way the savedsearch link does: the stored criteria,
             * only for their owner, through the ordinary job query.
             */
            $wpjobportal_array = wpjobportalphplib::wpJP_explode('-', $wpjobportal_vars['search']);
            $wpjobportal_search = $wpjobportal_array[count($wpjobportal_array) - 1];
            $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
            $wpjobportal_saved = WPJOBPORTALincluder::getJSModel('jobsearch')->getSavedJobSearchData($wpjobportal_search, $wpjobportal_uid);
            if (!empty($wpjobportal_saved)) {
                $this->setSearchVariableForJob($wpjobportal_saved, array());
                wpjobportal::$_data['savedsearchid'] = (int) $wpjobportal_search;
            }
            $wpjobportal_inquery = $this->getRefinedJobs();
        } elseif (empty($wpjobportal_vars)) {
            $wpjobportal_inquery = $this->getRefinedJobs();
        } elseif(isset($wpjobportal_vars['searchajax'])){
            $wpjobportal_inquery = $this->getRefinedJobs($wpjobportal_vars);
        } else {
            if (isset($wpjobportal_vars['company']) && is_numeric($wpjobportal_vars['company'])) { // if action form a <link> defined in cp
                wpjobportal::$_data['filter']['company'] = $wpjobportal_vars['company'];
                $wpjobportal_inquery = " AND job.companyid=" . (int) ($wpjobportal_vars['company']);
            }
            if (isset($wpjobportal_vars['category']) && is_numeric($wpjobportal_vars['category'])) { // if action form a <link> defined in cp
                wpjobportal::$_data['filter']['category'] = $wpjobportal_vars['category'];
                $wpjp_query = "SELECT id FROM `" . wpjobportal::$_db->prefix . "wj_portal_categories` WHERE parentid = " . (int) ($wpjobportal_vars['category']);
                $wpjp_cats = wpjobportaldb::get_results($wpjp_query);
                $wpjp_ids = [];
                foreach ($wpjp_cats as $wpjp_cat) {
                    $wpjp_ids[] = $wpjp_cat->id;
                }
                $wpjp_ids[] = $wpjobportal_vars['category'];
                $wpjp_ids = implode(",",$wpjp_ids);
                $wpjobportal_category_ids = wpjobportaldb::prepareIn($wpjp_ids);
                $wpjobportal_inquery = $wpjobportal_category_ids ? " AND job.jobcategory IN(" . $wpjobportal_category_ids . ")" : "";
            }
            if (isset($wpjobportal_vars['jobtype']) && is_numeric($wpjobportal_vars['jobtype'])) { // if action form a <link> defined in cp
                wpjobportal::$_data['filter']['jobtype'] = $wpjobportal_vars['jobtype'];
                $wpjobportal_inquery = " AND job.jobtype=" . (int) ($wpjobportal_vars['jobtype']);
            }
            if (isset($wpjobportal_vars['tags']) && (!is_numeric($wpjobportal_vars['tags']))) { // if action form a <link> defined in cp
                wpjobportal::$_data['filter']['tags'] = wpjobportal::$_common->makeFilterdOrEditedTagsToReturn($wpjobportal_vars['tags']);
                wpjobportal::$_data['filter']['fromtaglink'] = $wpjobportal_vars['tags'];
                $wpjobportal_inquery = wpjobportal::$_db->prepare(" AND job.tags LIKE %s", wpjobportaldb::like($wpjobportal_vars['tags']));
            }

            if (isset($wpjobportal_vars['city']) && is_numeric($wpjobportal_vars['city'])) { // if action form a <link> defined in cp
                wpjobportal::$_data['filter']['city'] = wpjobportal::$_common->getCitiesForFilter($wpjobportal_vars['city']);
                $res = $this->makeQueryFromArray('city', $wpjobportal_vars['city']);
                if ($res){
                    $wpjobportal_inquery = " AND ( " . $res . " )";
                }
            }

        }
        $city = WPJOBPORTALrequest::getVar('city','GET');
        if($city && is_numeric($city)){
            //$wpjobportal_inquery .= " AND city.id = " . (int) ($city);
            wpjobportal::$_data['filter']['city'] = wpjobportal::$_common->getCitiesForFilter($city);
            $res = $this->makeQueryFromArray('city', $city);
            if ($res){
                $wpjobportal_inquery = " AND ( " . $res . " )";
            }
        }

        $wpjobportal_state = WPJOBPORTALrequest::getVar('state','GET');
        if($wpjobportal_state && is_numeric($wpjobportal_state)){
            $wpjobportal_inquery .= " AND state.id = " . (int) ($wpjobportal_state);
        }

        $wpjobportal_country = WPJOBPORTALrequest::getVar('country','GET');
        if($wpjobportal_country && is_numeric($wpjobportal_country)){
            $wpjobportal_inquery .= " AND country.id = " . (int) ($wpjobportal_country);
        }
        //local vars
        $simplejobs = array();

        // featuerd job short code parameter
        $featured_flag = WPJOBPORTALrequest::getVar('show_only_featured_jobs','',0);
        if($featured_flag == 1){
            $wpjobportal_inquery .= ' AND job.isfeaturedjob = 1 AND DATE(job.endfeatureddate) >= CURDATE() ';
        }// featuerd job short code parameter


        if($only_featured == 1){
            $wpjobportal_inquery .= ' AND job.isfeaturedjob = 1 AND DATE(job.endfeatureddate) >= CURDATE() ';
        }


        $dont_prep_data = 0;
        // AI Job search

        $wpjobportal_aijobsearcch = isset(wpjobportal::$_search['jobs']['aijobsearcch']) ? wpjobportal::$_search['jobs']['aijobsearcch'] : '';
        if ($wpjobportal_aijobsearcch != '') {
            do_action('wpjobportal_addons_aijobsearch_query');
            if( !empty(wpjobportal::$_data['ai_job_data_set']) ){
                $dont_prep_data = 1;
            }
        }

        //echo '<pre>';print_r($wpjobportal_vars);echo '</pre>';

        // AI Suggested Jobs
        if (isset($wpjobportal_vars['aisuggestedjobs_resume']) && is_numeric($wpjobportal_vars['aisuggestedjobs_resume'])) { // if action form a <link> defined in cp
            do_action('wpjobportal_addons_aisuggestesjobs_jobs',$wpjobportal_vars['aisuggestedjobs_resume']);
            if( !empty(wpjobportal::$_data['ai_job_data_set']) ){
                $dont_prep_data = 1;
            }
        }


        //shortcode attribute proceesing (filter,ordering,no of jobs)
        // by detafult set these values to 0 to make sure that these sections are visble
        wpjobportal::$_data['shortcode_option_hide_filter'] = 0;
        wpjobportal::$_data['shortcode_option_hide_filter_job_title'] = 0;
        wpjobportal::$_data['shortcode_option_hide_filter_job_location'] = 0;
        wpjobportal::$_data['shortcode_option_hide_company_logo'] = 0;
        wpjobportal::$_data['shortcode_option_hide_company_name'] = 0;

        $attributes_query = $this->processShortcodeAttributes();
        if($attributes_query != ''){
            $wpjobportal_inquery .= $attributes_query;
        }

        // --- NEW HOOK INTEGRATION START ---
        // Blueprint: jobboard_search_query_args (Adapted for SQL injection safety context)
        $wpjobportal_inquery = apply_filters('wpjobportal_job_search_query_args', $wpjobportal_inquery, $wpjobportal_vars);
        // --- NEW HOOK INTEGRATION END ---

        $wpjobportal_noofjobs = '';
        if(!empty(wpjobportal::$_data['shortcode_option_no_of_jobs'])){
            $wpjobportal_noofjobs = wpjobportal::$_data['shortcode_option_no_of_jobs'];
        }

        if($dont_prep_data == 0){
            $wpjobportal_curdate = gmdate('Y-m-d');
            //Pagination
            if($wpjobportal_noofjobs == ''){ // if no of jobs not set in shortcode then do the pagiatnion total
                $query = "SELECT COUNT(DISTINCT job.id)
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                LEFT JOIN `".wpjobportal::$_db->prefix."wj_portal_jobcities` AS jobcity ON jobcity.jobid = job.id
                LEFT JOIN `".wpjobportal::$_db->prefix."wj_portal_cities` AS city ON city.id = jobcity.cityid
                LEFT JOIN `".wpjobportal::$_db->prefix."wj_portal_states` AS state ON state.countryid = city.countryid
                LEFT JOIN `".wpjobportal::$_db->prefix."wj_portal_countries` AS country ON country.id = city.countryid
                LEFT JOIN `".wpjobportal::$_db->prefix."wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                WHERE job.status = 1 AND job.startpublishing < DATE_ADD('".$wpjobportal_curdate."', INTERVAL 1 DAY) AND job.stoppublishing >= '".$wpjobportal_curdate."'";
                $query .= $wpjobportal_inquery;
                $wpjobportal_total = wpjobportaldb::get_var($query);
                wpjobportal::$_data['total'] = $wpjobportal_total;
                wpjobportal::$_data[1] = WPJOBPORTALpagination::getPagination($wpjobportal_total,'jobs',1);
            }
            //Data/Data
            $query = "SELECT DISTINCT job.id AS jobid,job.id AS id,job.tags AS jobtags,job.title,job.created,job.city,job.endfeatureddate,job.isfeaturedjob,job.status,job.startpublishing,job.stoppublishing,job.currency,
            CONCAT(job.alias,'-',job.id) AS jobaliasid,job.noofjobs,
            cat.cat_title,company.id AS companyid,company.name AS companyname,company.logofilename, jobtype.title AS jobtypetitle,
            job.params,CONCAT(company.alias,'-',company.id) AS companyaliasid,LOWER(jobtype.title) AS jobtypetit,
            job.salarymax,job.salarymin,job.salarytype,srtype.title AS srangetypetitle,jobtype.color AS jobtypecolor, job.jobapplylink, job.joblink, job.description
            ,job.is_urgent, job.workplace_type";

            // new columns needed for data comparison
            $query .= ", job.jobcategory, job.jobtype, job.salaryduration, job.jobstatus";

            $query .="
            FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
            ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
            LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = job.jobcategory
            LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS srtype ON srtype.id = job.salaryduration
            LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
            LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` AS jobcity ON jobcity.jobid = job.id
            LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = jobcity.cityid
            LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_states` AS state ON state.countryid = city.countryid
            LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_countries` AS country ON country.id = city.countryid
            WHERE job.status = 1 AND job.startpublishing < DATE_ADD('".$wpjobportal_curdate."', INTERVAL 1 DAY) AND job.stoppublishing >= '".$wpjobportal_curdate."'";
            $query .= $wpjobportal_inquery;

            // ordering — D-8: jobs closed to new applicants come after the open ones.
            $wpjobportal_closedids = implode(',', WPJOBPORTALincluder::getJSModel('jobstatus')->getClosedStatusIds());
            $query .= " ORDER BY " . ($wpjobportal_closedids !== '' ? "(job.jobstatus IN (" . $wpjobportal_closedids . ")) ASC, " : '') . wpjobportal::$_ordering;


            // limit (no of jobs)
            if($wpjobportal_noofjobs !='' && is_numeric($wpjobportal_noofjobs)){
                $query .= " LIMIT " . absint($wpjobportal_noofjobs);
            }else{
                $query .= " LIMIT " . WPJOBPORTALpagination::$_offset . "," . WPJOBPORTALpagination::$_limit;
            }

            $wpjobportal_results = wpjobportaldb::get_results($query);
            WPJOBPORTAL_Seo_Values::prime_jobs(wp_list_pluck((array) $wpjobportal_results, 'id')); // P-2: one query for all the cards' addresses

            $wpjobportal_data = array();
            foreach ($wpjobportal_results AS $d) {
                $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
                $wpjobportal_data[] = $d;
            }


            // ---  JOB SCORING INTEGRATION START ---
            if(in_array('smartmatching', wpjobportal::$_active_addons)){
                $show_match_score_job_list  = wpjobportal::$_config->getConfigurationByConfigName('show_match_score_job_list');
                if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && !empty($show_match_score_job_list) && !empty($wpjobportal_data)) {
                    $wpjobportal_data = WPJOBPORTALincluder::getJSModel('smartmatching')->assignScoreToJobs($wpjobportal_data);
                }
            }
            // Echo '<Pre>';
            // Foreach ($Wpjobportal_Data As $D) {
            //     Echo Var_Dump($D->Match_Score);
            //     Echo '<Br>';
            // }
            // Exit;
            // ---  JOB SCORING INTEGRATION END ---

            wpjobportal::$_data[0] = $wpjobportal_data;
        }// dont prep data
        if(wpjobportal::$wpjobportal_theme_chk == 1){
            wpjobportal::$_data[2] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforSearch(2);
        }
        wpjobportal::$wpjobportal_data['fields'] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2);
        wpjobportal::$_data['fields'] = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(2);
        wpjobportal::$_data['config'] = wpjobportal::$_config->getConfigByFor('job');
        return;
    }


    /*
     * canAddFeaturedJob() used to sit here and has been removed.
     *
     * Nothing called it. The one dispatcher for this question,
     * WPJOBPORTALUserCredits::getUserCreditsDetailForAction('featured_job'),
     * routes to the featuredjob model - not this one - and both the Featured
     * Job add-on and the Marketplace Suite implement it there.
     *
     * Had it ever been reached it would have answered wrongly: it called
     * getJSModel('credits'), which the includer instantiates without checking
     * the directory exists, and read a balance from two tables that nothing in
     * the product creates. It was the only route to that balance lookup.
     */

   function canAddJob($wpjobportal_uid,$wpjobportal_actionname) {
       if (!is_numeric($wpjobportal_uid))
            return false;
       if(in_array('credits', wpjobportal::$_active_addons)){
            $wpjobportal_credits = apply_filters('wpjobportal_addons_userpackages_module_wise',false,$wpjobportal_uid,$wpjobportal_actionname);//
        return $wpjobportal_credits;
       }else{
        return true;
        }
    }

    function getQuickViewByJobId() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('js_nonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wp-job-portal-nonce') ) {
            die( 'Security check Failed' );
        }
        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');
        if ($wpjobportal_jobid != null && is_numeric($wpjobportal_jobid)) {
            $query = "SELECT job.title AS jobtitle, company.name AS companyname,job.isfeaturedjob , jobtype.title AS jobtypetitle
                        , job.salarytype, job.salarymin, job.salarymax, salaryrangetype.title AS srangetypetitle,company.id AS companyid, job.currency, category.cat_title AS category, job.startpublishing, jobstatus.title AS jobstatustitle, job.degreetitle, job.city, job.longitude,job.latitude, job.description, job.duration,job.jobapplylink,job.joblink
                        FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                        ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS category ON category.id = job.jobcategory
                        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobstatus` AS jobstatus ON jobstatus.id = job.jobstatus
                        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                        WHERE job.id = " . (int) ($wpjobportal_jobid);
            // Security: this task is public. Show only a live job (approved and
            // inside its publishing dates), unless the viewer owns it or is an
            // administrator; pending and unpublished jobs were readable by id.
            if (!wpjobportal::$_common->wpjp_isadmin()) {
                $query .= " AND (job.uid = " . max(-1, (int) WPJOBPORTALincluder::getObjectClass('user')->uid() ?: -1) . " OR (job.status = 1 AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE()))";
            }
            $wpjobportal_job = wpjobportal::$_db->get_row($query);
            if (empty($wpjobportal_job)) {
                return wp_json_encode(array('title' => esc_html(__('No Records Found', 'wp-job-portal')), 'wpjobportal_content' => '<h2>' . esc_html(__('No Records Found', 'wp-job-portal')) . '</h2>'));
            }
            $title = esc_html(__('Job Info', 'wp-job-portal'));
            $wpjobportal_content = '<div class="quickviewupper">';
            $wpjobportal_content .= '<span class="quickviewtitle">' . $wpjobportal_job->jobtitle . '</span>';
            $wpjobportal_comp_name = wpjobportal::$_config->getConfigurationByConfigName('comp_name');
            if($wpjobportal_comp_name == 1){
                $wpjobportal_content .= '<span class="quickviewcompanytitle"><a href="'.esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'company', 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_job->companyid,'wpjobportalpageid'=>WPJOBPORTALRequest::getVar('wpjobportalpageid')))) . '">' . $wpjobportal_job->companyname;
                $wpjobportal_content .= '</a>';
            }

            if ($wpjobportal_job->isfeaturedjob == 1) {
                $wpjobportal_content .= '<span class="quickviewfeatured">' . esc_html(__('Featured', 'wp-job-portal')) . '</span>';
            }
            $wpjobportal_content .= '</span>';
            $wpjobportal_content .= '<span class="quickviewhalfwidth-right">' . WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($wpjobportal_job->city) . '</span>';
            $hourago = esc_html(__('Posted', 'wp-job-portal')) . ": ";
            $wpjobportal_startTimeStamp = strtotime($wpjobportal_job->startpublishing);
            $wpjobportal_endTimeStamp = strtotime("now");
            $timeDiff = abs($wpjobportal_endTimeStamp - $wpjobportal_startTimeStamp);
            $wpjobportal_numberDays = $timeDiff / 86400;  // 86400 seconds in one day
            // and you might want to convert to integer
            $wpjobportal_numberDays = intval($wpjobportal_numberDays);
            if ($wpjobportal_numberDays != 0 && $wpjobportal_numberDays == 1) {
                $wpjobportal_day_text = esc_html(__('Day', 'wp-job-portal'));
            } elseif ($wpjobportal_numberDays > 1) {
                $wpjobportal_day_text = esc_html(__('Days', 'wp-job-portal'));
            } elseif ($wpjobportal_numberDays == 0) {
                $wpjobportal_day_text = esc_html(__('Today', 'wp-job-portal'));
            }
            if ($wpjobportal_numberDays == 0) {
                $hourago .= $wpjobportal_day_text;
            } else {
                // "%s ago" with WordPress's own "3 days" puts the words in each language's
                // order and form ("vor 3 Tagen"), where "3 Tage vor" was built word by word.
                $hourago .= esc_html(sprintf(/* translators: %s: how long ago, e.g. 3 days */ __('%s ago', 'wp-job-portal'), human_time_diff($wpjobportal_startTimeStamp, $wpjobportal_endTimeStamp)));
            }
            $wpjobportal_fieldordering = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforView(2);
            $wpjobportal_content .= '<span class="quickviewhalfwidth">' . $hourago . '</span>';
            $wpjobportal_content .= '</div>';
            $wpjobportal_content .= '<div class="quickviewlower">';
            $wpjobportal_content .= '<span class="quickviewtitle">' . esc_html(__('Overview', 'wp-job-portal')) . '</span>';
            if (isset($wpjobportal_fieldordering['jobtype'])) {
                $wpjobportal_content .= '<div class="quickviewrow">';
                $wpjobportal_content .= '<span class="title">' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_fieldordering['jobtype']) . ':</span>';
                $wpjobportal_content .= wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->jobtypetitle);
                $wpjobportal_content .= '</div>';
            }
            if (isset($wpjobportal_fieldordering['duration'])) {
                $wpjobportal_content .= '<div class="quickviewrow">';
                $wpjobportal_content .= '<span class="title">' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_fieldordering['duration']) . ':</span>';
                $wpjobportal_content .= $wpjobportal_job->duration;
                $wpjobportal_content .= '</div>';
            }
            // B1: the salary columns 2.8.0 has, shown as the job list shows them,
            // and only when there is a figure.
            $wpjobportal_quick_salary = (string) wpjobportal::$_common->getSalaryRangeView($wpjobportal_job->salarytype, $wpjobportal_job->salarymin, $wpjobportal_job->salarymax, $wpjobportal_job->currency);
            if (isset($wpjobportal_fieldordering['jobsalaryrange']) && trim($wpjobportal_quick_salary) !== '') {
                $wpjobportal_content .= '<div class="quickviewrow">';
                $wpjobportal_content .= '<span class="title">' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_fieldordering['jobsalaryrange']) . ':</span>';
                $wpjobportal_content .= esc_html($wpjobportal_quick_salary);
                if (($wpjobportal_job->salarytype == 2 || $wpjobportal_job->salarytype == 3) && !empty($wpjobportal_job->srangetypetitle)) {
                    $wpjobportal_content .= ' / ' . esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->srangetypetitle));
                }
                $wpjobportal_content .= '</div>';
            }
            if (isset($wpjobportal_fieldordering['jobcategory'])) {
                $wpjobportal_content .= '<div class="quickviewrow">';
                $wpjobportal_content .= '<span class="title">' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_fieldordering['jobcategory']) . ':</span>';
                $wpjobportal_content .= wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->category);
                $wpjobportal_content .= '</div>';
            }
            if (isset($wpjobportal_fieldordering['startpublishing'])) {
                $wpjobportal_content .= '<div class="quickviewrow">';
                $wpjobportal_content .= '<span class="title">' . esc_html(__('Posted', 'wp-job-portal')) . ':</span>';
                $wpjobportal_content .= date_i18n(wpjobportal::$_configuration['date_format'], strtotime($wpjobportal_job->startpublishing));
                $wpjobportal_content .= '</div>';
            }
            $wpjobportal_content .= '<span class="quickviewtitle">' . esc_html(__('Location', 'wp-job-portal')) . '</span>';
            if (isset($wpjobportal_fieldordering['city'])) {
                $wpjobportal_content .= '<div class="quickviewrow">';
                $wpjobportal_content .= WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($wpjobportal_job->city);
                $wpjobportal_content .= '</div>';
            }
            if (isset($wpjobportal_fieldordering['map'])) {
                $wpjobportal_content .= '<div class="quickviewrow-without-border">';
                $wpjobportal_content .= '<div id="map"><div id="map_container1"></div></div>';
                $wpjobportal_content .= '<input type="hidden" name="longitude1" id="longitude1" value="' . esc_attr($wpjobportal_job->longitude) . '"/>';
                $wpjobportal_content .= '<input type="hidden" name="latitude1" id="latitude1" value="' . esc_attr($wpjobportal_job->latitude) . '"/>';
                $wpjobportal_content .= '</div>';
            }
            $wpjobportal_content .= '<span class="quickviewtitle">' . esc_html(__('Description', 'wp-job-portal')) . '</span>';
            if (isset($wpjobportal_fieldordering['description'])) {
                $wpjobportal_content .= '<div class="quickviewrow-without-border1">';
                $wpjobportal_content .= $wpjobportal_job->description;
                $wpjobportal_content .= '</div>';
            }
            $wpjobportal_content .= '<div class="quickviewbutton">';
                $wpjobportal_show_apply_form  = wpjobportal::$_config->getConfigurationByConfigName('quick_apply_for_user');
                if (WPJOBPORTALincluder::getObjectClass('user')->isguest()) {
                    $wpjobportal_show_apply_form  = wpjobportal::$_config->getConfigurationByConfigName('quick_apply_for_visitor');
                }
                if (WPJOBPORTALincluder::getJSModel('jobapply')->getJobApplyRefusal($wpjobportal_jobid) !== '') { // D-8: closed, no apply button
                    $wpjobportal_content .= $this->closedJobLabel();
                } elseif($wpjobportal_show_apply_form == 0){ // hide apply now button if quick apply is enabled
                    $wpjobportal_config_array = wpjobportal::$_data[0]['config'] = wpjobportal::$_config->getConfigByFor('jobapply');
                    if($wpjobportal_config_array['showapplybutton'] == 1){
                        if($wpjobportal_job->jobapplylink == 1 && !empty($wpjobportal_job->joblink)){
                            if(!wpjobportalphplib::wpJP_strstr('http',$wpjobportal_job->joblink)){
                                $wpjobportal_joblink = 'http://'.$wpjobportal_job->joblink;
                            }else{
                                $wpjobportal_joblink = $wpjobportal_job->joblink;
                            }
                            $wpjobportal_content .='    <a class="quickviewbutton" id="apply-now-btn" href= "'. esc_url($wpjobportal_joblink).'" target="_blank" >'. esc_html(__('Apply Now','wp-job-portal')).'</a>';
                        }elseif(!empty($wpjobportal_config_array['applybuttonredirecturl'])){
                            if(!wpjobportalphplib::wpJP_strstr('http',$wpjobportal_config_array['applybuttonredirecturl'])){
                                $wpjobportal_joblink = 'http://'.$wpjobportal_config_array['applybuttonredirecturl'];
                            }else{
                                $wpjobportal_joblink = $wpjobportal_config_array['applybuttonredirecturl'];
                            }
                            $wpjobportal_content .='    <a class="quickviewbutton" id="apply-now-btn" href="'.esc_url($wpjobportal_joblink).'" target="_blank" >'. esc_html(__('Apply Now','wp-job-portal')).'</a>';
                        }else{
                            $wpjobportal_isguest = WPJOBPORTALincluder::getObjectClass('user')->isguest();
                            if($wpjobportal_isguest){
                                $wpjobportal_visitorcanapply = wpjobportal::$_config->getConfigurationByConfigName('visitor_can_apply_to_job');
                                if($wpjobportal_visitorcanapply == 1){
                                    $wpjobportal_visitor_show_login_message = wpjobportal::$_config->getConfigurationByConfigName('visitor_show_login_message');
                                    if($wpjobportal_visitor_show_login_message == 1){
                                        $wpjobportal_content .='<a class="quickviewbutton" id="apply-now-btn" href="#" onclick="getApplyNowByJobid('.$wpjobportal_jobid.','.esc_js(wpjobportal::wpjobportal_getPageid()).');">'.esc_html(__('Apply Now','wp-job-portal')).'</a>';
                                    }else{
                                        $wpjobportal_vis_link = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'action'=>'wpjobportaltask', 'task'=>'jobapplyasvisitor', 'wpjobportalid-jobid'=>$wpjobportal_jobid, 'wpjobportalpageid'=>esc_js(wpjobportal::wpjobportal_getPageid())));
                                        $wpjobportal_content .='<a class="quickviewbutton" id="apply-now-btn" href="'.esc_url($wpjobportal_vis_link).'">'.esc_html(__('Apply Now','wp-job-portal')).'</a>';
                                    }
                                }
                            }else{
                                if(WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()){
                                    $wpjobportal_content .='<a class="quickviewbutton" id="apply-now-btn" href="#" onclick="wpjobportalPopup(\'job_apply\','.esc_js(wpjobportal::wpjobportal_getPageid()).','.$wpjobportal_jobid.');">'.esc_html(__('Apply Now','wp-job-portal')).'</a>';
                                }else{
                                    $wpjobportal_content .='<a class="quickviewbutton" id="apply-now-btn" href="#" onclick="getApplyNowByJobid('.$wpjobportal_jobid.','.esc_js(wpjobportal::wpjobportal_getPageid()).');">'.esc_html(__('Apply Now','wp-job-portal')).'</a>';
                                }
                            }
                        }
                    }
                }
                $wpjobportal_content .= '<a href="'.wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'viewjob', 'wpjobportalid'=>$wpjobportal_jobid,'wpjobportalpageid'=>esc_js(wpjobportal::wpjobportal_getPageid()))). '" class="quickviewbutton">' . esc_html(__('Full Detail', 'wp-job-portal')) . '</a>
                            <a href="#" class="quickviewbutton" onclick="closePopup();">' . esc_html(__('Close', 'wp-job-portal')) . '</a>
                        </div>';
            $wpjobportal_content .= '</div>';
        } else {
            $title = esc_html(__('No Records Found', 'wp-job-portal'));
            $wpjobportal_content = '<h2>' . esc_html(__('No Records Found', 'wp-job-portal')) . '</h2>';
        }
        $wpjobportal_array = array('title' => $title, 'wpjobportal_content' => $wpjobportal_content);
        return wp_json_encode($wpjobportal_array);
    }

    function getShortListViewByJobId() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('js_nonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wp-job-portal-nonce') ) {
            die( 'Security check Failed' );
        }
        $wpjobportal_jobid = WPJOBPORTALrequest::getVar('jobid');

        if ($wpjobportal_jobid != null && is_numeric($wpjobportal_jobid)) {
            $wpjobportal_result = $this->getDataForShortlist($wpjobportal_jobid);
            $title = esc_html(__('Save Job', 'wp-job-portal'));
            $wpjobportal_content = '<div class="commentrow">';
            $wpjobportal_content .= '<label for="wpjobportalcomment">' . esc_html(__('Comments', 'wp-job-portal')) . '</label>';
            $wpjobportal_comment = (isset($wpjobportal_result->comments)) ? $wpjobportal_result->comments : '';
            $wpjobportal_content .= '<textarea id="wpjobportalcomment" name="wpjobportalcomment">' . $wpjobportal_comment . '</textarea>';
            $wpjobportal_content .= '<label class="rate" for="wpjobportalrating">' . esc_html(__('Rate', 'wp-job-portal')) . '</label>';
            $wpjobportal_percent = 0;
            if ($wpjobportal_result)
                $wpjobportal_percent = $wpjobportal_result->rate * 20;
            else
                $wpjobportal_percent = 0;
            $wpjobportal_stars = '';
            $wpjobportal_stars = '-small';
            $wpjobportal_content .="
                        <div class=\"wpjobportal-container" . $wpjobportal_stars . "\">
                            <span id='shortlist-stars'><ul class=\"wpjobportal-stars" . $wpjobportal_stars . "\" >
                                <li id=\"rating_" . $wpjobportal_jobid . "\" class=\"current-rating\" style=\"width:" . (int) $wpjobportal_percent . "%;\"></li>
                                <li><a anchor=\"anchor\" href=\"javascript:void(null)\" onclick=\"javascript:setrating('rating_" . $wpjobportal_jobid . "',1);\" title=\"" . esc_html(__('Very Poor', 'wp-job-portal')) . "\" class=\"one-star\">1</a></li>
                                <li><a anchor=\"anchor\" href=\"javascript:void(null)\" onclick=\"javascript:setrating('rating_" . $wpjobportal_jobid . "',2);\" title=\"" . esc_html(__('Poor', 'wp-job-portal')) . "\" class=\"two-stars\">2</a></li>
                                <li><a anchor=\"anchor\" href=\"javascript:void(null)\" onclick=\"javascript:setrating('rating_" . $wpjobportal_jobid . "',3);\" title=\"" . esc_html(__('Regular', 'wp-job-portal')) . "\" class=\"three-stars\">3</a></li>
                                <li><a anchor=\"anchor\" href=\"javascript:void(null)\" onclick=\"javascript:setrating('rating_" . $wpjobportal_jobid . "',4);\" title=\"" . esc_html(__('Good', 'wp-job-portal')) . "\" class=\"four-stars\">4</a></li>
                                <li><a anchor=\"anchor\" href=\"javascript:void(null)\" onclick=\"javascript:setrating('rating_" . $wpjobportal_jobid . "',5);\" title=\"" . esc_html(__('Very Good', 'wp-job-portal')) . "\" class=\"five-stars\">5</a></li>
                            </ul></span>
                        </div>
                        ";

            $wpjobportal_id = (isset($wpjobportal_result->id)) ? $wpjobportal_result->id : "";
            $wpjobportal_content .= '<input type="hidden" name="wpjobportalid" id="wpjobportalid" value="' . $wpjobportal_id . '">';
            $wpjobportal_content .= '<input type="hidden" name="jobid" id="jobid" value="' . $wpjobportal_jobid . '">';
            $wpjobportal_content .= '<div class="quickviewlower">
                            <div class="quickviewbutton">
                                <a href="#" class="quickviewbutton wpjobportal-save-shortlist-popup-button" id="apply-now-btn" onclick="saveJobShortlist()">' . esc_html(__('Save', 'wp-job-portal')) . '</a>
                                <a href="#" class="quickviewbutton" onclick="closePopup();">' . esc_html(__('Close', 'wp-job-portal')) . '</a>
                            </div>
                        </div>';
            $wpjobportal_content .= '</div>';
        }else {
            $title = esc_html(__('No Records Found', 'wp-job-portal'));
            $wpjobportal_content = '<h2>' . esc_html(__('No Records Found', 'wp-job-portal')) . '</h2>';
        }
        $wpjobportal_array = array('title' => $title, 'wpjobportal_content' => $wpjobportal_content);
        return wp_json_encode($wpjobportal_array);
    }


   /**
    * Deprecated in 2.9.2 (Patchstack 40802). This wrote the saved-jobs cookie
    * (wp_wpjobportal_cookie, row id => job id) that the shortlist trusted as
    * proof of ownership; it also unserialize()d the client cookie. Saved jobs
    * now belong to the signed-in job seeker's account only, so nothing is
    * written. Kept so a theme that still calls it keeps working.
    */
   function custom_wpjobportal_cookie($cookievalue, $cookieindex) {
        return;
    }

    function getjobsvar() {
        $wpjobportal_vars = array();
        $wpjobportal_id = WPJOBPORTALrequest::getVar('wpjobportalid');
        if ($wpjobportal_id) {
            //parse id what is the meaning of it
            $wpjobportal_array = wpjobportalphplib::wpJP_explode('_', $wpjobportal_id);

            // this code handles the case where alias for the link enitity (company,category,city etc) contanins  "_"
            if(is_array($wpjobportal_array)){
                $wpjobportal_array_count = count($wpjobportal_array);
                if($wpjobportal_array_count > 2){ // count > 2 means there were other underscores in the urls id section
                    $wpjobportal_array[1] = $wpjobportal_array[($wpjobportal_array_count - 1)];
                }
            }else{// there was a log error for array[0] in the code below
                return $wpjobportal_vars;
            }

            if ($wpjobportal_array[0] == 'tags') {
                unset($wpjobportal_array[0]);
                $wpjobportal_array = implode(' ', $wpjobportal_array);
                $wpjobportal_vars['tags'] = $wpjobportal_array;
            } else {
                if(isset($wpjobportal_array[1])){
                    $wpjobportal_id = $wpjobportal_array[1];
                    // $clue = $wpjobportal_id{0} . $wpjobportal_id{1}; Deprecated syntax

                    $clue = '';
                    if(isset($wpjobportal_id[0])){
                        $clue = $wpjobportal_id[0];
                    }
                    if(isset($wpjobportal_id[1])){
                        $clue .= $wpjobportal_id[1];
                    }

                    $wpjobportal_id = wpjobportalphplib::wpJP_substr($wpjobportal_id, 2);
                    switch ($clue) {
                        case '10':
                            $wpjobportal_vars['category'] = $wpjobportal_id;
                            break;
                        case '11':
                            $wpjobportal_vars['jobtype'] = $wpjobportal_id;
                            break;
                        case '12':
                            $wpjobportal_vars['company'] = $wpjobportal_id;
                            break;
                        case '13':
                            $wpjobportal_vars['search'] = $wpjobportal_id;
                            break;
                        case '14':
                            $wpjobportal_vars['city'] = $wpjobportal_id;
                            break;
                        case '15':
                            $wpjobportal_vars['aisuggestedjobs_resume'] = $wpjobportal_id;
                            break;
                    }
                }
            }
        } else {
            $wpjobportal_id = WPJOBPORTALrequest::getVar('category', 'get');
            if ($wpjobportal_id) {
                $wpjobportal_vars['category'] = $this->parseid($wpjobportal_id);
            }
            $wpjobportal_id = WPJOBPORTALrequest::getVar('bycompany', 'get');
            if($wpjobportal_id){
                $wpjobportal_vars['bycompany'] = $this->parseid($wpjobportal_id);
            }
            $wpjobportal_id = WPJOBPORTALrequest::getVar('jobtype', 'get');
            if ($wpjobportal_id) {
                $wpjobportal_vars['jobtype'] = $this->parseid($wpjobportal_id);
            }
            $wpjobportal_id = WPJOBPORTALrequest::getVar('company', 'get');
            if ($wpjobportal_id) {
                $wpjobportal_vars['company'] = $this->parseid($wpjobportal_id);
            }
            $wpjobportal_id = WPJOBPORTALrequest::getVar('search', 'get');
            if ($wpjobportal_id) {
                $wpjobportal_vars['search'] = $this->parseid($wpjobportal_id);
            }
            $wpjobportal_id = WPJOBPORTALrequest::getVar('city', 'get');
            if ($wpjobportal_id) {
                $wpjobportal_vars['city'] = $this->parseid($wpjobportal_id);
            }
            $wpjobportal_id = WPJOBPORTALrequest::getVar('aisuggestedjobs_resume', 'get');
            if ($wpjobportal_id) {
                $wpjobportal_vars['aisuggestedjobs_resume'] = $this->parseid($wpjobportal_id);
            }

            if(in_array('tag',wpjobportal::$_active_addons)){
                $wpjobportal_id = WPJOBPORTALrequest::getVar('tags', 'get');
                if ($wpjobportal_id) {
                    $wpjobportal_id = wpjobportal::tagfillout($wpjobportal_id);
                    $wpjobportal_vars['tags'] = $wpjobportal_id;
                }
            }
        }
        return $wpjobportal_vars;
    }

    function parseid($wpjobportal_value) {
        $wpjobportal_arr = wpjobportalphplib::wpJP_explode('-', $wpjobportal_value);
        $wpjobportal_id = $wpjobportal_arr[count($wpjobportal_arr) - 1];
        return $wpjobportal_id;
    }

    function getOrdering() {
        $sort = WPJOBPORTALrequest::getVar('sortby', '', 'posteddesc');
        wpjobportal::$_data['sortby'] = $sort;// to manager sorting on ajax loaded jobs.
        $this->getListOrdering($sort);
        $this->getListSorting($sort);
    }

    function getListOrdering($sort) {
        switch ($sort) {
            case "titledesc":
                wpjobportal::$_ordering = "job.title DESC";
                wpjobportal::$_sorton = "title";
                wpjobportal::$_sortorder = "DESC";
                break;
            case "titleasc":
                wpjobportal::$_ordering = "job.title ASC";
                wpjobportal::$_sorton = "title";
                wpjobportal::$_sortorder = "ASC";
                break;
            case "categorydesc":
                wpjobportal::$_ordering = "cat.cat_title DESC";
                wpjobportal::$_sorton = "category";
                wpjobportal::$_sortorder = "DESC";
                break;
            case "categoryasc":
                wpjobportal::$_ordering = "cat.cat_title ASC";
                wpjobportal::$_sorton = "category";
                wpjobportal::$_sortorder = "ASC";
                break;
            case "jobtypedesc":
                wpjobportal::$_ordering = "jobtype.title DESC";
                wpjobportal::$_sorton = "jobtype";
                wpjobportal::$_sortorder = "DESC";
                break;
            case "jobtypeasc":
                wpjobportal::$_ordering = "jobtype.title ASC";
                wpjobportal::$_sorton = "jobtype";
                wpjobportal::$_sortorder = "ASC";
                break;
            case "jobstatusdesc":
                wpjobportal::$_ordering = "job.status DESC";
                wpjobportal::$_sorton = "jobstatus";
                wpjobportal::$_sortorder = "DESC";
                break;
            case "jobstatusasc":
                wpjobportal::$_ordering = "job.status ASC";
                wpjobportal::$_sorton = "jobstatus";
                wpjobportal::$_sortorder = "ASC";
                break;
            case "companydesc":
                wpjobportal::$_ordering = "company.name DESC";
                wpjobportal::$_sorton = "company";
                wpjobportal::$_sortorder = "DESC";
                break;
            case "companyasc":
                wpjobportal::$_ordering = "company.name ASC";
                wpjobportal::$_sorton = "company";
                wpjobportal::$_sortorder = "ASC";
                break;
            case "salarydesc":
                wpjobportal::$_ordering = "job.salarymax DESC"; // FIXED Switched from srfrom.rangestart
                wpjobportal::$_sorton = "salary";
                wpjobportal::$_sortorder = "DESC";
                break;
            case "salaryasc":
                wpjobportal::$_ordering = "job.salarymin ASC";  // FIXED Switched from srfrom.rangestart
                wpjobportal::$_sorton = "salary";
                wpjobportal::$_sortorder = "ASC";
                break;
            case "posteddesc":
                wpjobportal::$_ordering = "job.created DESC";
                wpjobportal::$_sorton = "posted";
                wpjobportal::$_sortorder = "DESC";
                break;
            case "postedasc":
                wpjobportal::$_ordering = "job.created ASC";
                wpjobportal::$_sorton = "posted";
                wpjobportal::$_sortorder = "ASC";
                break;
            case "salary":
                wpjobportal::$_ordering = "job.salarymax DESC";
                wpjobportal::$_sorton = "salarymax";
                wpjobportal::$_sortorder = "DESC";
                wpjobportal::$_data['filter']['sortby'] = 'salary';
                break;
            case "newest":
                wpjobportal::$_ordering = "job.created DESC";
                wpjobportal::$_sorton = "created";
                wpjobportal::$_sortorder = "DESC";
                wpjobportal::$_data['filter']['sortby'] = 'newest';
                break;
            case 'newestasc':
                wpjobportal::$_ordering = "job.created ASC";
                wpjobportal::$_sorton = "newest";
                wpjobportal::$_sortorder = "ASC";
                wpjobportal::$_data['filter']['sortby'] = 'newest';
                break;
            case 'newestdesc':
                wpjobportal::$_ordering = "job.created DESC";
                wpjobportal::$_sorton = "newest";
                wpjobportal::$_sortorder = "DESC";
                wpjobportal::$_data['filter']['sortby'] = 'newest';
                break;
            default: wpjobportal::$_ordering = "job.title DESC";
        }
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
        return "iddesc";
    }

    function getListSorting($sort) {
        wpjobportal::$_sortlinks['title'] = $this->getSortArg("title", $sort);
        wpjobportal::$_sortlinks['category'] = $this->getSortArg("category", $sort);
        wpjobportal::$_sortlinks['jobtype'] = $this->getSortArg("jobtype", $sort);
        wpjobportal::$_sortlinks['jobstatus'] = $this->getSortArg("jobstatus", $sort);
        wpjobportal::$_sortlinks['company'] = $this->getSortArg("company", $sort);
        wpjobportal::$_sortlinks['salary'] = $this->getSortArg("salary", $sort);
        wpjobportal::$_sortlinks['posted'] = $this->getSortArg("posted", $sort);
        wpjobportal::$_sortlinks['newest'] = $this->getSortArg("newest", $sort);
        return;
    }

    function makeJobSeo($wpjobportal_job_seo , $wpjobportalid){
        if(empty($wpjobportal_job_seo))
            return '';

        $wpjobportal_common = wpjobportal::$_common;
        $wpjobportal_id = $wpjobportal_common->parseID($wpjobportalid);
        if(! is_numeric($wpjobportal_id)) return '';
        $wpjobportal_result = '';
        $wpjobportal_job_seo = wpjobportalphplib::wpJP_str_replace( ' ', '', $wpjobportal_job_seo);
        $wpjobportal_job_seo = wpjobportalphplib::wpJP_str_replace( '[', '', $wpjobportal_job_seo);
        $wpjobportal_array = wpjobportalphplib::wpJP_explode(']', $wpjobportal_job_seo);

        $wpjobportal_total = count($wpjobportal_array);
        if($wpjobportal_total > 5)
            $wpjobportal_total = 5;

        for ($wpjobportal_i=0; $wpjobportal_i < $wpjobportal_total; $wpjobportal_i++) {
            {
                $wpjobportal_data = WPJOBPORTAL_Seo_Values::job($wpjobportal_id, $wpjobportal_array[$wpjobportal_i]);
                if(isset($wpjobportal_data->col)){
                    if($wpjobportal_array[$wpjobportal_i] == 'location'){
                        $cityids = wpjobportalphplib::wpJP_explode(',', $wpjobportal_data->col);
                        $location = '';
                        for ($j=0; $j < count($cityids); $j++) {
                            if(is_numeric($cityids[$j])){
                                $cityname = WPJOBPORTAL_Seo_Values::city($cityids[$j]);
                                if(isset($cityname->name)){
                                    if($location == '')
                                        $location .= $cityname->name;
                                    else
                                        $location .= ' '.$cityname->name;
                                }
                            }
                        }
                        $location = $wpjobportal_common->removeSpecialCharacter($location);
                        // if url encoded string is different from the orginal string dont add it to url
                        $wpjobportal_val = $location;
                        $test_val = urlencode($wpjobportal_val);
                        if($wpjobportal_val != $test_val){
                            continue;
                        }
                        if($location != ''){
                            if($wpjobportal_result == '')
                                $wpjobportal_result .= wpjobportalphplib::wpJP_str_replace(' ', '-', $location);
                            else
                                $wpjobportal_result .= '-'.wpjobportalphplib::wpJP_str_replace(' ', '-', $location);
                        }
                    }else{
                        $wpjobportal_val = $wpjobportal_common->removeSpecialCharacter($wpjobportal_data->col);
                        // if url encoded string is different from the orginal string dont add it to url
                        $test_val = urlencode($wpjobportal_val);
                        if($wpjobportal_val != $test_val){
                            continue;
                        }

                        if($wpjobportal_result == '')
                            $wpjobportal_result .= wpjobportalphplib::wpJP_str_replace(' ', '-', $wpjobportal_val);
                        else
                            $wpjobportal_result .= '-'.wpjobportalphplib::wpJP_str_replace(' ', '-', $wpjobportal_val);
                    }
                }
            }
            if($wpjobportal_array[$wpjobportal_i] == "sep"){
                $wpjobportal_result .= " - ";
            }
        }
        if($wpjobportal_result != ''){
            $wpjobportal_result = wpjobportalphplib::wpJP_str_replace('_', '-', $wpjobportal_result);
        }
        return $wpjobportal_result;
    }

    function makeJobSeoDocumentTitle($wpjobportal_job_seo , $wpjobportalid){
        if(empty($wpjobportal_job_seo))
            return '';

        $wpjobportal_common = wpjobportal::$_common;
        $wpjobportal_id = $wpjobportal_common->parseID($wpjobportalid);
        if(! is_numeric($wpjobportal_id))
            return '';
        $wpjobportal_result = '';

        $wpjobportal_jobtitle = '';
        $wpjobportal_companyname = '';
        $wpjobportal_jobcategory = '';
        $wpjobportal_jobtype = '';
        $wpjobportal_joblocation = '';


        $query = "SELECT job.title AS jobtitle, company.name AS companyname, category.cat_title AS categorytitle,
                    jobtype.title AS jobtypetitle, job.city as jobcities
                    FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                    ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS category ON category.id = job.jobcategory
                    WHERE job.id = " . (int) ($wpjobportal_id);
        $wpjobportal_data = wpjobportaldb::get_row($query);

        if(!empty($wpjobportal_data)){
            $wpjobportal_jobtitle = $wpjobportal_data->jobtitle;
            $wpjobportal_companyname = $wpjobportal_data->companyname;
            $wpjobportal_jobcategory = $wpjobportal_data->categorytitle;
            $wpjobportal_jobtype = $wpjobportal_data->jobtypetitle;

            if($wpjobportal_data->jobcities != ''){
                $cityids = wpjobportalphplib::wpJP_explode(',', $wpjobportal_data->jobcities);
                for ($j=0; $j < count($cityids); $j++) {
                    if(is_numeric($cityids[$j])){
                        $query = "SELECT name FROM `" . wpjobportal::$_db->prefix . "wj_portal_cities` WHERE id = " . (int) ($cityids[$j]);
                        $cityname = wpjobportaldb::get_row($query);
                        if(isset($cityname->name)){
                            if($wpjobportal_joblocation == '')
                                $wpjobportal_joblocation .= $cityname->name;
                            else
                                $wpjobportal_joblocation .= ', '.$cityname->name;
                        }
                    }
                }
            }
            $wpjobportal_matcharray = array(
                '[title]' => $wpjobportal_jobtitle,
                '[companyname]' => $wpjobportal_companyname,
                '[jobcategory]' => $wpjobportal_jobcategory,
                '[jobtype]' => $wpjobportal_jobtype,
                '[location]' => $wpjobportal_joblocation,
                '[separator]' => '-',
                '[sitename]' => get_bloginfo( 'name', 'display' )
            );
            $wpjobportal_result = wpjobportal::$_common->tidySeoDocumentTitle($this->replaceMatches($wpjobportal_job_seo,$wpjobportal_matcharray));
        }
        return $wpjobportal_result;
    }

    function replaceMatches($wpjobportal_string, $wpjobportal_matcharray) {
        foreach ($wpjobportal_matcharray AS $find => $replace) {
            $wpjobportal_string = wpjobportalphplib::wpJP_str_replace($find, $replace, $wpjobportal_string);
        }
        return $wpjobportal_string;
    }


    function getIfJobOwner($wpjobportal_jobid) {
       if (!is_numeric($wpjobportal_jobid))
            return false;
        $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
        if(!is_numeric($wpjobportal_uid)) return false;
        $query = wpjobportal::$_db->prepare("SELECT job.id
        FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
        WHERE job.uid = %d
        AND job.id = %d", $wpjobportal_uid, $wpjobportal_jobid);
        $wpjobportal_result = wpjobportal::$_db->get_var($query);
        if ($wpjobportal_result == null) {
            return false;
        } else {
            return true;
        }
    }

    function getMessagekey(){
        $wpjobportal_key = 'job';if(wpjobportal::$_common->wpjp_isadmin()){$wpjobportal_key = 'admin_'.$wpjobportal_key;}return $wpjobportal_key;
    }
    // fucntion for app

    function jobDataStructuredPost($wpjobportal_job_id){
        if(!is_numeric($wpjobportal_job_id))
            return false;
        $query = "SELECT job.*,company.url AS companyurl,company.logofilename,company.city AS compcity,company.isfeaturedcompany,cat.cat_title , company.name as companyname, jobtype.title AS jobtypetitle
                , jobstatus.title AS jobstatustitle, education.title AS educationtitle";
                if(in_array('departments', wpjobportal::$_active_addons)){
                    $query .= " , department.name AS departmentname";
                }
                $query .= " , LOWER(jobtype.title) AS jobtypetit,careerlevel.title AS careerleveltitle,salarytype.title AS srangetypetitle,jobtype.color AS jobtypecolor,company.contactemail AS companyemail
        FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
        ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON job.companyid = company.id
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON job.jobcategory = cat.id
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON job.jobtype = jobtype.id
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobstatus` AS jobstatus ON job.jobstatus = jobstatus.id";
            if(in_array('departments', wpjobportal::$_active_addons)){
                $query .= " LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_departments` AS department ON job.departmentid = department.id";
            }
        // 2.9.4 (audit S2): the period (Per Month...) is job.salaryduration; it was joined on job.salarytype (Fixed/Range),
        // so a monthly range read "Per Week", and the join id overwrote job.salarytype.
        $query .= " LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salarytype ON job.salaryduration = salarytype.id
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_heighesteducation` AS education ON job.educationid = education.id
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_careerlevels` AS careerlevel ON careerlevel.id = job.careerlevel
        WHERE  job.id = %d";
        $query = wpjobportal::$_db->prepare($query, $wpjobportal_job_id);
        $wpjobportal_job = wpjobportaldb::get_row($query);
        if(isset($wpjobportal_job->id)){
            $wpjobportal_job->multicity = WPJOBPORTALincluder::getJSModel('wpjobportal')->getMultiCityDataForView($wpjobportal_job_id, 1);
            $wpjobportal_job->salary = wpjobportal::$_common->getSalaryRangeView($wpjobportal_job->salarytype, $wpjobportal_job->salarymin, $wpjobportal_job->salarymax, $wpjobportal_job->currency);
            $wpjobportal_job->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($wpjobportal_job->city);
        }
        return $wpjobportal_job;
    }

    // get form submit data for frontend side
    function getFrontSideJobSearchFormData($wpjobportal_search_userfields){
        $wpjobportal_jsjp_search_array = array();
        // $wpjobportal_search_userfields = WPJOBPORTALincluder::getObjectClass('customfields')->userFieldsForSearch(1);
        $wpjobportal_jsjp_search_array['metakeywords'] = WPJOBPORTALrequest::getVar('metakeywords', 'post');
        $wpjobportal_jsjp_search_array['jobtitle'] = WPJOBPORTALrequest::getVar('jobtitle', 'post');
        $wpjobportal_jsjp_search_array['company'] = WPJOBPORTALrequest::getVar('company', 'post');
        $wpjobportal_jsjp_search_array['category'] = WPJOBPORTALrequest::getVar('category', 'post');
        $wpjobportal_jsjp_search_array['jobtype'] = WPJOBPORTALrequest::getVar('jobtype', 'post');
        $wpjobportal_jsjp_search_array['careerlevel'] = WPJOBPORTALrequest::getVar('careerlevel', 'post');
        $wpjobportal_jsjp_search_array['jobstatus'] = WPJOBPORTALrequest::getVar('jobstatus', 'post');
        $wpjobportal_jsjp_search_array['currencyid'] = WPJOBPORTALrequest::getVar('currencyid', 'post');
        $wpjobportal_jsjp_search_array['salarytype'] = WPJOBPORTALrequest::getVar('salarytype', 'post');
        $wpjobportal_jsjp_search_array['city'] = WPJOBPORTALrequest::getVar('city', 'post');
        $wpjobportal_jsjp_search_array['salarymin'] = WPJOBPORTALrequest::getVar('salarymin', 'post');
        $wpjobportal_jsjp_search_array['salarymax'] = WPJOBPORTALrequest::getVar('salarymax', 'post');
        $wpjobportal_jsjp_search_array['salaryfixed'] = WPJOBPORTALrequest::getVar('salaryfixed', 'post');
        $wpjobportal_jsjp_search_array['salaryduration'] = WPJOBPORTALrequest::getVar('salaryduration', 'post');
        $wpjobportal_jsjp_search_array['salaryrangetype'] = WPJOBPORTALrequest::getVar('salaryrangetype', 'post');
        $wpjobportal_jsjp_search_array['educationid'] = WPJOBPORTALrequest::getVar('educationid', 'post');
        $wpjobportal_jsjp_search_array['aijobsearcch'] = WPJOBPORTALrequest::getVar('aijobsearcch', 'post');
        $wpjobportal_jsjp_search_array['dates'] = WPJOBPORTALrequest::getVar('dates', 'post');
        $wpjobportal_jsjp_search_array['workplace_type'] = WPJOBPORTALrequest::getVar('workplace_type', 'post');
        $wpjobportal_jsjp_search_array['is_urgent'] = WPJOBPORTALrequest::getVar('is_urgent', 'post');
        if(in_array('tag', wpjobportal::$_active_addons)){
            $wpjobportal_jsjp_search_array['tags'] = WPJOBPORTALrequest::getVar('tags', 'post');
        }
        $wpjobportal_jsjp_search_array['search_from_jobs'] = 1;
        $wpjobportal_search_userfields = WPJOBPORTALincluder::getObjectClass('customfields')->getSearchUserFieldByFieldFor(2);
        if (!empty($wpjobportal_search_userfields)) {
            foreach ($wpjobportal_search_userfields as $uf) {
                $wpjobportal_jsjp_search_array[$uf->field] = WPJOBPORTALrequest::getVar($uf->field, 'post');
            }
        }
        return $wpjobportal_jsjp_search_array;
    }

    // get form submit data for admin jobs
    function getAdminJobSearchFormData($wpjobportal_search_userfields){
        $wpjobportal_jsjp_search_array = array();
        $wpjobportal_jsjp_search_array['searchtitle'] = WPJOBPORTALrequest::getVar('searchtitle');
        $wpjobportal_jsjp_search_array['searchcompany'] = WPJOBPORTALrequest::getVar('searchcompany');
        $wpjobportal_jsjp_search_array['searchjobcategory'] = WPJOBPORTALrequest::getVar('searchjobcategory');
        $wpjobportal_jsjp_search_array['searchjobtype'] = WPJOBPORTALrequest::getVar('searchjobtype');
        $wpjobportal_jsjp_search_array['status'] = WPJOBPORTALrequest::getVar('status');
        $wpjobportal_jsjp_search_array['featured'] = WPJOBPORTALrequest::getVar('featured');
        $wpjobportal_jsjp_search_array['datestart'] = WPJOBPORTALrequest::getVar('datestart');
        $wpjobportal_jsjp_search_array['dateend'] = WPJOBPORTALrequest::getVar('dateend');
        $wpjobportal_jsjp_search_array['location'] = WPJOBPORTALrequest::getVar('location');
        $wpjobportal_jsjp_search_array['sorton'] = WPJOBPORTALrequest::getVar('sorton' , 'post', 6);
        $wpjobportal_jsjp_search_array['sortby'] = WPJOBPORTALrequest::getVar('sortby' , 'post', 2);
        $wpjobportal_jsjp_search_array['aijobsearcch'] = WPJOBPORTALrequest::getVar('aijobsearcch', 'post');
        $wpjobportal_jsjp_search_array['workplace_type'] = WPJOBPORTALrequest::getVar('workplace_type', 'post');
        $wpjobportal_jsjp_search_array['is_urgent'] = WPJOBPORTALrequest::getVar('is_urgent', 'post');
        $wpjobportal_jsjp_search_array['search_from_jobs'] = 1;
        return $wpjobportal_jsjp_search_array;
    }

    function setSearchVariableForJob($wpjobportal_jsjp_search_array,$wpjobportal_search_userfields, $not_admin_hard_case = 0){
        if(wpjobportal::$_common->wpjp_isadmin() && $not_admin_hard_case == 0){ // in ajax call job listing case is_admin check stop working properly because of how ajax system is setup
            wpjobportal::$_search['jobs']['searchtitle'] = isset($wpjobportal_jsjp_search_array['searchtitle']) ? $wpjobportal_jsjp_search_array['searchtitle'] : '';
            wpjobportal::$_search['jobs']['searchcompany'] = isset($wpjobportal_jsjp_search_array['searchcompany']) ? $wpjobportal_jsjp_search_array['searchcompany'] : '';
            wpjobportal::$_search['jobs']['searchjobcategory'] = isset($wpjobportal_jsjp_search_array['searchjobcategory']) ? $wpjobportal_jsjp_search_array['searchjobcategory'] : '';
            wpjobportal::$_search['jobs']['searchjobtype'] = isset($wpjobportal_jsjp_search_array['searchjobtype']) ? $wpjobportal_jsjp_search_array['searchjobtype'] : '';
            wpjobportal::$_search['jobs']['status'] = isset($wpjobportal_jsjp_search_array['status']) ? $wpjobportal_jsjp_search_array['status'] : '';
            wpjobportal::$_search['jobs']['featured'] = isset($wpjobportal_jsjp_search_array['featured']) ? $wpjobportal_jsjp_search_array['featured'] : '';
            wpjobportal::$_search['jobs']['datestart'] = isset($wpjobportal_jsjp_search_array['datestart']) ? $wpjobportal_jsjp_search_array['datestart'] : '';
            wpjobportal::$_search['jobs']['dateend'] = isset($wpjobportal_jsjp_search_array['dateend']) ? $wpjobportal_jsjp_search_array['dateend'] : '';
            wpjobportal::$_search['jobs']['location'] = isset($wpjobportal_jsjp_search_array['location']) ? $wpjobportal_jsjp_search_array['location'] : '';
            wpjobportal::$_search['jobs']['sorton'] = (isset($wpjobportal_jsjp_search_array['sorton']) && $wpjobportal_jsjp_search_array['sorton'] !== '') ? (int) $wpjobportal_jsjp_search_array['sorton'] : 6;
            wpjobportal::$_search['jobs']['sortby'] = (isset($wpjobportal_jsjp_search_array['sortby']) && $wpjobportal_jsjp_search_array['sortby'] !== '') ? ((int) $wpjobportal_jsjp_search_array['sortby'] === 1 ? 1 : 2) : 2;
            wpjobportal::$_search['jobs']['aijobsearcch'] = isset($wpjobportal_jsjp_search_array['aijobsearcch']) ? $wpjobportal_jsjp_search_array['aijobsearcch'] : null;
            wpjobportal::$_search['jobs']['workplace_type'] = isset($wpjobportal_jsjp_search_array['workplace_type']) ? $wpjobportal_jsjp_search_array['workplace_type'] : null;
            wpjobportal::$_search['jobs']['is_urgent'] = isset($wpjobportal_jsjp_search_array['is_urgent']) ? $wpjobportal_jsjp_search_array['is_urgent'] : null;
        }else{
            wpjobportal::$_search['jobs']['jobtitle'] = isset($wpjobportal_jsjp_search_array['jobtitle']) ? $wpjobportal_jsjp_search_array['jobtitle'] : null;
            wpjobportal::$_search['jobs']['city'] = isset($wpjobportal_jsjp_search_array['city']) ? $wpjobportal_jsjp_search_array['city'] : null;
            wpjobportal::$_search['jobs']['company'] = isset($wpjobportal_jsjp_search_array['company']) ? $wpjobportal_jsjp_search_array['company'] : null;
            wpjobportal::$_search['jobs']['metakeywords'] = isset($wpjobportal_jsjp_search_array['metakeywords']) ? $wpjobportal_jsjp_search_array['metakeywords'] : null;
            wpjobportal::$_search['jobs']['category'] = isset($wpjobportal_jsjp_search_array['category']) ? $wpjobportal_jsjp_search_array['category'] : null;
            wpjobportal::$_search['jobs']['jobtype'] = isset($wpjobportal_jsjp_search_array['jobtype']) ? $wpjobportal_jsjp_search_array['jobtype'] : null;
            wpjobportal::$_search['jobs']['careerlevel'] = isset($wpjobportal_jsjp_search_array['careerlevel']) ? $wpjobportal_jsjp_search_array['careerlevel'] : null;
            wpjobportal::$_search['job']['jobstatus'] = isset($wpjobportal_jsjp_search_array['jobstatus']) ? $wpjobportal_jsjp_search_array['jobstatus'] : null;
            wpjobportal::$_search['jobs']['currencyid'] = isset($wpjobportal_jsjp_search_array['currencyid']) ? $wpjobportal_jsjp_search_array['currencyid'] : null;
            wpjobportal::$_search['jobs']['salarytype'] = isset($wpjobportal_jsjp_search_array['salarytype']) ? $wpjobportal_jsjp_search_array['salarytype'] : null;
            wpjobportal::$_search['jobs']['salaryfixed'] = isset($wpjobportal_jsjp_search_array['salaryfixed']) ? $wpjobportal_jsjp_search_array['salaryfixed'] : null;
            wpjobportal::$_search['jobs']['salaryduration'] = isset($wpjobportal_jsjp_search_array['salaryduration']) ? $wpjobportal_jsjp_search_array['salaryduration'] : null;
            wpjobportal::$_search['jobs']['salarymin'] = isset($wpjobportal_jsjp_search_array['salarymin']) ? $wpjobportal_jsjp_search_array['salarymin'] : null;
            wpjobportal::$_search['jobs']['salarymax'] = isset($wpjobportal_jsjp_search_array['salarymax']) ? $wpjobportal_jsjp_search_array['salarymax'] : null;
            wpjobportal::$_search['jobs']['salaryrangetype'] = isset($wpjobportal_jsjp_search_array['salaryrangetype']) ? $wpjobportal_jsjp_search_array['salaryrangetype'] : null;
            wpjobportal::$_search['jobs']['educationid'] = isset($wpjobportal_jsjp_search_array['educationid']) ? $wpjobportal_jsjp_search_array['educationid'] : null;
            wpjobportal::$_search['jobs']['aijobsearcch'] = isset($wpjobportal_jsjp_search_array['aijobsearcch']) ? $wpjobportal_jsjp_search_array['aijobsearcch'] : null;
            wpjobportal::$_search['jobs']['dates'] = isset($wpjobportal_jsjp_search_array['dates']) ? $wpjobportal_jsjp_search_array['dates'] : null;
            wpjobportal::$_search['jobs']['workplace_type'] = isset($wpjobportal_jsjp_search_array['workplace_type']) ? $wpjobportal_jsjp_search_array['workplace_type'] : null;
            wpjobportal::$_search['jobs']['is_urgent'] = isset($wpjobportal_jsjp_search_array['is_urgent']) ? $wpjobportal_jsjp_search_array['is_urgent'] : null;
            if(in_array('tag', wpjobportal::$_active_addons)){
                wpjobportal::$_search['jobs']['tags'] = isset($wpjobportal_jsjp_search_array['tags']) ? $wpjobportal_jsjp_search_array['tags'] : null;
            }
            $wpjobportal_search_userfields = WPJOBPORTALincluder::getObjectClass('customfields')->getSearchUserFieldByFieldFor(2);
                if (!empty($wpjobportal_search_userfields)) {
                    foreach ($wpjobportal_search_userfields as $uf) {
                        wpjobportal::$_search['jobs'][$uf->field] = isset($wpjobportal_jsjp_search_array[$uf->field]) ? $wpjobportal_jsjp_search_array[$uf->field] : null;
                    }
                }
        }
    }

    function getCookiesSavedSearchDataJob($wpjobportal_search_userfields){
        $wpjobportal_jsjp_search_array = array();
        $wpjp_search_cookie_data = '';
        if(WPJOBPORTALrequest::hasCookie('jsjp_jobportal_search_data')){
            $wpjp_search_cookie_data = WPJOBPORTALrequest::cookie('jsjp_jobportal_search_data');
            $wpjp_search_cookie_data = json_decode( wpjobportalphplib::wpJP_safe_decoding($wpjp_search_cookie_data) , true );
        }
        if($wpjp_search_cookie_data != '' && isset($wpjp_search_cookie_data['search_from_jobs']) && $wpjp_search_cookie_data['search_from_jobs'] == 1){
            if(wpjobportal::$_common->wpjp_isadmin()){
                // updated the code below to handle log errors in case of field disabled for search
                $wpjobportal_jsjp_search_array['searchtitle'] = isset($wpjp_search_cookie_data['searchtitle']) ? $wpjp_search_cookie_data['searchtitle']: '';
                $wpjobportal_jsjp_search_array['searchcompany'] = isset($wpjp_search_cookie_data['searchcompany']) ? $wpjp_search_cookie_data['searchcompany']: '';
                $wpjobportal_jsjp_search_array['searchjobcategory'] = isset($wpjp_search_cookie_data['searchjobcategory']) ? $wpjp_search_cookie_data['searchjobcategory']: '';
                $wpjobportal_jsjp_search_array['searchjobtype'] = isset($wpjp_search_cookie_data['searchjobtype']) ? $wpjp_search_cookie_data['searchjobtype']: '';
                $wpjobportal_jsjp_search_array['status'] = isset($wpjp_search_cookie_data['status']) ? $wpjp_search_cookie_data['status']: '';
                $wpjobportal_jsjp_search_array['featured'] = isset($wpjp_search_cookie_data['featured']) ? $wpjp_search_cookie_data['featured']: '';
                $wpjobportal_jsjp_search_array['datestart'] = isset($wpjp_search_cookie_data['datestart']) ? $wpjp_search_cookie_data['datestart']: '';
                $wpjobportal_jsjp_search_array['dateend'] = isset($wpjp_search_cookie_data['dateend']) ? $wpjp_search_cookie_data['dateend']: '';
                $wpjobportal_jsjp_search_array['location'] = isset($wpjp_search_cookie_data['location']) ? $wpjp_search_cookie_data['location']: '';
                $wpjobportal_jsjp_search_array['sorton'] = isset($wpjp_search_cookie_data['sorton']) ? $wpjp_search_cookie_data['sorton']: '';
                $wpjobportal_jsjp_search_array['sortby'] = isset($wpjp_search_cookie_data['sortby']) ? $wpjp_search_cookie_data['sortby']: '';
                $wpjobportal_jsjp_search_array['aijobsearcch'] = isset($wpjp_search_cookie_data['aijobsearcch']) ? $wpjp_search_cookie_data['aijobsearcch']: '';
                $wpjobportal_jsjp_search_array['dates'] = isset($wpjp_search_cookie_data['dates']) ? $wpjp_search_cookie_data['dates']: '';
                $wpjobportal_jsjp_search_array['workplace_type'] = isset($wpjp_search_cookie_data['workplace_type']) ? $wpjp_search_cookie_data['workplace_type']: '';
                $wpjobportal_jsjp_search_array['is_urgent'] = isset($wpjp_search_cookie_data['is_urgent']) ? $wpjp_search_cookie_data['is_urgent']: '';
            }else{
                $wpjobportal_jsjp_search_array['metakeywords'] = isset($wpjp_search_cookie_data['metakeywords']) ? $wpjp_search_cookie_data['metakeywords']: '';
                $wpjobportal_jsjp_search_array['jobtitle'] = isset($wpjp_search_cookie_data['jobtitle']) ? $wpjp_search_cookie_data['jobtitle']: '';
                $wpjobportal_jsjp_search_array['company'] = isset($wpjp_search_cookie_data['company']) ? $wpjp_search_cookie_data['company']: '';
                $wpjobportal_jsjp_search_array['category'] = isset($wpjp_search_cookie_data['category']) ? $wpjp_search_cookie_data['category']: '';
                $wpjobportal_jsjp_search_array['jobtype'] = isset($wpjp_search_cookie_data['jobtype']) ? $wpjp_search_cookie_data['jobtype']: '';
                $wpjobportal_jsjp_search_array['careerlevel'] = isset($wpjp_search_cookie_data['careerlevel']) ? $wpjp_search_cookie_data['careerlevel']: '';
                $wpjobportal_jsjp_search_array['jobstatus'] = isset($wpjp_search_cookie_data['jobstatus']) ? $wpjp_search_cookie_data['jobstatus']: '';
                $wpjobportal_jsjp_search_array['currencyid'] = isset($wpjp_search_cookie_data['currencyid']) ? $wpjp_search_cookie_data['currencyid']: '';
                $wpjobportal_jsjp_search_array['salarytype'] = isset($wpjp_search_cookie_data['salarytype']) ? $wpjp_search_cookie_data['salarytype']: '';
                $wpjobportal_jsjp_search_array['city'] = isset($wpjp_search_cookie_data['city']) ? $wpjp_search_cookie_data['city']: '';
                $wpjobportal_jsjp_search_array['salarymin'] = isset($wpjp_search_cookie_data['salarymin']) ? $wpjp_search_cookie_data['salarymin']: '';
                $wpjobportal_jsjp_search_array['salarymax'] = isset($wpjp_search_cookie_data['salarymax']) ? $wpjp_search_cookie_data['salarymax']: '';
                $wpjobportal_jsjp_search_array['salaryfixed'] = isset($wpjp_search_cookie_data['salaryfixed']) ? $wpjp_search_cookie_data['salaryfixed']: '';
                $wpjobportal_jsjp_search_array['salaryduration'] = isset($wpjp_search_cookie_data['salaryduration']) ? $wpjp_search_cookie_data['salaryduration']: '';
                $wpjobportal_jsjp_search_array['salaryrangetype'] = isset($wpjp_search_cookie_data['salaryrangetype']) ? $wpjp_search_cookie_data['salaryrangetype']: '';
                $wpjobportal_jsjp_search_array['educationid'] = isset($wpjp_search_cookie_data['educationid']) ? $wpjp_search_cookie_data['educationid']: '';
                $wpjobportal_jsjp_search_array['aijobsearcch'] = isset($wpjp_search_cookie_data['aijobsearcch']) ? $wpjp_search_cookie_data['aijobsearcch']: '';
                $wpjobportal_jsjp_search_array['tags'] = isset($wpjp_search_cookie_data['tags']) ? $wpjp_search_cookie_data['tags']: '';
                $wpjobportal_jsjp_search_array['dates'] = isset($wpjp_search_cookie_data['dates']) ? $wpjp_search_cookie_data['dates']: '';
                $wpjobportal_jsjp_search_array['workplace_type'] = isset($wpjp_search_cookie_data['workplace_type']) ? $wpjp_search_cookie_data['workplace_type']: '';
                $wpjobportal_jsjp_search_array['is_urgent'] = isset($wpjp_search_cookie_data['is_urgent']) ? $wpjp_search_cookie_data['is_urgent']: '';
		$wpjobportal_search_userfields = WPJOBPORTALincluder::getObjectClass('customfields')->getSearchUserFieldByFieldFor(2);
                if (!empty($wpjobportal_search_userfields)) {
                    foreach ($wpjobportal_search_userfields as $uf) {
                        $wpjobportal_jsjp_search_array[$uf->field] = $wpjp_search_cookie_data[$uf->field];
                    }
                }
            }
        }
        return $wpjobportal_jsjp_search_array;
    }

    function getJobsForPageBuilderWidget($wpjobportal_no_of_jobs){

        $query="SELECT COUNT(job.id)
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ";
        $query .= " WHERE job.status = 1 AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE() " ;
        $wpjobportal_totaljobs = wpjobportaldb::get_var($query);
        $query = "SELECT DISTINCT job.id AS jobid,job.id AS id,job.tags AS jobtags,job.title,job.created,job.city,job.endfeatureddate,job.isfeaturedjob,job.status,job.startpublishing,job.stoppublishing,job.currency,
                CONCAT(job.alias,'-',job.id) AS jobaliasid,job.noofjobs,
                cat.cat_title,company.id AS companyid,company.name AS companyname,company.logofilename, jobtype.title AS jobtypetitle,
                job.params,CONCAT(company.alias,'-',company.id) AS companyaliasid,LOWER(jobtype.title) AS jobtypetit,
                job.salarymax,job.salarymin,job.salarytype,srtype.title AS srangetypetitle,jobtype.color AS jobtypecolor,job.jobapplylink ,job.joblink
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = job.jobcategory
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS srtype ON srtype.id = job.salaryduration
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` AS jobcity ON jobcity.jobid = job.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = jobcity.cityid
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_states` AS state ON state.countryid = city.countryid
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_countries` AS country ON country.id = city.countryid
                WHERE job.status = 1 AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE()";
        $query .= wpjobportal::$_db->prepare("  ORDER BY job.created DESC LIMIT %d", $wpjobportal_no_of_jobs);
        $wpjobportal_results = wpjobportaldb::get_results($query);
        $latestjobs = array();
        foreach ($wpjobportal_results AS $d) {
            $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
            $latestjobs[] = $d;
        }
        return $latestjobs;
    }

    function getJobStructuredAddressData($wpjobportal_job_id){
        if(!is_numeric($wpjobportal_job_id))
            return array();

        $query = "SELECT city.name AS addressLocality, state.name AS addressRegion, country.name AS addressCountryName, country.namecode AS addressCountryCode
                    FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` AS jobcity
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = jobcity.cityid
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_states` AS state ON state.id = city.stateid
                    LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_countries` AS country ON country.id = city.countryid
                    WHERE jobcity.jobid = %d
                    ORDER BY country.name ASC, state.name ASC, city.name ASC";
        $query = wpjobportal::$_db->prepare($query, $wpjobportal_job_id);
        $wpjobportal_locations = wpjobportaldb::get_results($query);

        if(empty($wpjobportal_locations))
            return array();

        $wpjobportal_addresses = array();
        $wpjobportal_used_addresses = array();
        foreach($wpjobportal_locations AS $wpjobportal_location){
            $wpjobportal_address = array(
                '@type' => 'PostalAddress'
            );

            if(!empty($wpjobportal_location->addressLocality)){
                $wpjobportal_address['addressLocality'] = trim($wpjobportal_location->addressLocality);
            }
            if(!empty($wpjobportal_location->addressRegion)){
                $wpjobportal_address['addressRegion'] = trim($wpjobportal_location->addressRegion);
            }
            $wpjobportal_address_country = '';
            if(!empty($wpjobportal_location->addressCountryCode)){
                $wpjobportal_address_country = wpjobportalphplib::wpJP_strtoupper(trim($wpjobportal_location->addressCountryCode));
            }elseif(!empty($wpjobportal_location->addressCountryName)){
                $wpjobportal_address_country = trim($wpjobportal_location->addressCountryName);
            }
            if(!empty($wpjobportal_address_country)){
                $wpjobportal_address['addressCountry'] = $wpjobportal_address_country;
            }

            if(count($wpjobportal_address) <= 1){
                continue;
            }

            $wpjobportal_address_key = wp_json_encode($wpjobportal_address);
            if(isset($wpjobportal_used_addresses[$wpjobportal_address_key])){
                continue;
            }

            $wpjobportal_used_addresses[$wpjobportal_address_key] = true;
            $wpjobportal_addresses[] = $wpjobportal_address;
        }

        return $wpjobportal_addresses;
    }

    function getJobStructuredTextValue($wpjobportal_value){
        if(is_array($wpjobportal_value) || is_object($wpjobportal_value))
            return '';

        // Decode entities first, then strip tags (security fix, 2.7.1). The old
        // order stripped tags off a value that was still entity-encoded, then
        // decoded it -- turning a stored "&lt;/script&gt;&lt;img ...&gt;" into a
        // live tag in the JSON-LD. Decoding first means any such tag is removed
        // by the strip that follows.
        $wpjobportal_value = html_entity_decode((string) $wpjobportal_value, ENT_QUOTES, get_bloginfo('charset'));
        $wpjobportal_value = wp_strip_all_tags($wpjobportal_value);
        return wpjobportalphplib::wpJP_trim($wpjobportal_value);
    }

    function getJobStructuredJobUrl($wpjobportal_job, $wpjobportal_job_id){
        if(empty($wpjobportal_job_id))
            return '';

        $wpjobportal_job_alias_id = $wpjobportal_job_id;
        if(isset($wpjobportal_job->jobaliasid) && !empty($wpjobportal_job->jobaliasid)){
            $wpjobportal_job_alias_id = $wpjobportal_job->jobaliasid;
        }elseif(isset($wpjobportal_job->alias) && !empty($wpjobportal_job->alias)){
            $wpjobportal_job_alias_id = $wpjobportal_job->alias . '-' . $wpjobportal_job_id;
        }

        $wpjobportal_job_url = wpjobportal::wpjobportal_makeUrl(array(
            'wpjobportalme' => 'job',
            'wpjobportallt' => 'viewjob',
            'wpjobportalid' => $wpjobportal_job_alias_id,
            'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid()
        ));

        if(!empty($wpjobportal_job_url)){
            $wpjobportal_job_url = esc_url_raw($wpjobportal_job_url);
        }

        return $wpjobportal_job_url;
    }

    function getJobStructuredEducationRequirements($wpjobportal_job){
        $wpjobportal_education_requirements = '';
        if(isset($wpjobportal_job->educationtitle) && !empty($wpjobportal_job->educationtitle)){
            $wpjobportal_education_requirements = $this->getJobStructuredTextValue($wpjobportal_job->educationtitle);
        }

        if(isset($wpjobportal_job->degreetitle) && !empty($wpjobportal_job->degreetitle)){
            $wpjobportal_degree_title = $this->getJobStructuredTextValue($wpjobportal_job->degreetitle);
            if(!empty($wpjobportal_degree_title)){
                $wpjobportal_education_requirements .= !empty($wpjobportal_education_requirements) ? ' - ' . $wpjobportal_degree_title : $wpjobportal_degree_title;
            }
        }

        return $wpjobportal_education_requirements;
    }

    function getJobStructuredExperienceMonths($wpjobportal_experience){
        $wpjobportal_experience = $this->getJobStructuredTextValue($wpjobportal_experience);
        if($wpjobportal_experience === ''){
            return 0;
        }

        if(is_numeric($wpjobportal_experience)){
            return max(0, (int) round(floatval($wpjobportal_experience) * 12));
        }

        $wpjobportal_experience_text = wpjobportalphplib::wpJP_strtolower($wpjobportal_experience);
        $wpjobportal_experience_text = wpjobportalphplib::wpJP_str_replace(',', '.', $wpjobportal_experience_text);
        $wpjobportal_matches = array();

        if(wpjobportalphplib::wpJP_preg_match('/([0-9]+(?:\.[0-9]+)?)\s*(?:\+\s*)?(years?|yrs?|yr|y)\b/', $wpjobportal_experience_text, $wpjobportal_matches)){
            return max(0, (int) round(floatval($wpjobportal_matches[1]) * 12));
        }

        if(wpjobportalphplib::wpJP_preg_match('/([0-9]+(?:\.[0-9]+)?)\s*(?:\+\s*)?(months?|mos?|mo|m)\b/', $wpjobportal_experience_text, $wpjobportal_matches)){
            return max(0, (int) round(floatval($wpjobportal_matches[1])));
        }

        return 0;
    }

    function getJobStructuredExperienceRequirements($wpjobportal_job){
        $wpjobportal_months_of_experience = 0;

        if(isset($wpjobportal_job->experience) && $wpjobportal_job->experience !== ''){
            $wpjobportal_months_of_experience = $this->getJobStructuredExperienceMonths($wpjobportal_job->experience);
        }

        if($wpjobportal_months_of_experience <= 0 && isset($wpjobportal_job->experiencetext) && !empty($wpjobportal_job->experiencetext)){
            $wpjobportal_months_of_experience = $this->getJobStructuredExperienceMonths($wpjobportal_job->experiencetext);
        }

        if($wpjobportal_months_of_experience <= 0){
            return '';
        }

        return array(
            '@type' => 'OccupationalExperienceRequirements',
            'monthsOfExperience' => $wpjobportal_months_of_experience
        );
    }

    /**
     * 2.9.4 (audit S3): the job type as the code Google reads (FULL_TIME...). Job types are named by the
     * administrator, so the name is matched by its words; anything else is OTHER. Filter: wpjobportal_schema_employment_type.
     */
    function getJobStructuredEmploymentType($wpjobportal_title) {
        $wpjobportal_t = strtolower(preg_replace('/[^a-z]+/i', ' ', (string) $wpjobportal_title));
        $wpjobportal_code = '';
        if (trim($wpjobportal_t) !== '') {
            $wpjobportal_code = 'OTHER';
            $wpjobportal_map = array(
                'FULL_TIME' => '/\bfull\s*time\b|\bfulltime\b|\bpermanent\b/',
                'PART_TIME' => '/\bpart\s*time\b|\bparttime\b/',
                'INTERN' => '/\bintern(ship)?\b|\btrainee\b/',
                'CONTRACTOR' => '/\bcontract(or)?\b|\bfreelanc/',
                'TEMPORARY' => '/\btemp(orary)?\b|\bseasonal\b/',
                'VOLUNTEER' => '/\bvolunt/',
                'PER_DIEM' => '/\bper\s*diem\b/',
            );
            foreach ($wpjobportal_map as $wpjobportal_key => $wpjobportal_re) {
                if (preg_match($wpjobportal_re, $wpjobportal_t)) {
                    $wpjobportal_code = $wpjobportal_key;
                    break;
                }
            }
        }
        return apply_filters('wpjobportal_schema_employment_type', $wpjobportal_code, $wpjobportal_title);
    }

    /**
     * 2.9.4 (audit S2, S3): baseSalary as Google reads it: an ISO currency code, numbers (Fixed = value, Range =
     * minValue/maxValue) and the period as HOUR/DAY/WEEK/MONTH/YEAR. Nothing for Negotiable, no figures, or a
     * currency that cannot be read as a code (filter: wpjobportal_schema_currency_code).
     */
    function getJobStructuredSalary($wpjobportal_job) {
        $wpjobportal_type = isset($wpjobportal_job->salarytype) ? (int) $wpjobportal_job->salarytype : 0;
        $wpjobportal_min = (isset($wpjobportal_job->salarymin) && is_numeric($wpjobportal_job->salarymin)) ? (float) $wpjobportal_job->salarymin : 0;
        $wpjobportal_max = (isset($wpjobportal_job->salarymax) && is_numeric($wpjobportal_job->salarymax)) ? (float) $wpjobportal_job->salarymax : 0;
        $wpjobportal_value = array('@type' => 'QuantitativeValue');
        if ($wpjobportal_type == WPJOBPORTAL_SALARY_FIXED && $wpjobportal_min > 0) {
            $wpjobportal_value['value'] = $wpjobportal_min + 0;
        } elseif ($wpjobportal_type == WPJOBPORTAL_SALARY_RANGE && ($wpjobportal_min > 0 || $wpjobportal_max > 0)) {
            if ($wpjobportal_min > 0 && $wpjobportal_max > 0 && $wpjobportal_max < $wpjobportal_min) {
                list($wpjobportal_min, $wpjobportal_max) = array($wpjobportal_max, $wpjobportal_min);
            }
            if ($wpjobportal_min > 0) {
                $wpjobportal_value['minValue'] = $wpjobportal_min + 0;
            }
            if ($wpjobportal_max > 0) {
                $wpjobportal_value['maxValue'] = $wpjobportal_max + 0;
            }
        } else {
            return array();
        }
        $wpjobportal_currency = trim((string) (isset($wpjobportal_job->currency) && $wpjobportal_job->currency !== '' ? $wpjobportal_job->currency : wpjobportal::$_config->getConfigValue('job_currency')));
        $wpjobportal_codes = array(
            '$' => 'USD', 'US$' => 'USD', 'USD' => 'USD', "\xE2\x82\xAC" => 'EUR', "\xC2\xA3" => 'GBP', "\xE2\x82\xB9" => 'INR',
            "\xC2\xA5" => 'JPY', "\xE2\x82\xA9" => 'KRW', "\xE2\x82\xBA" => 'TRY', "\xE2\x82\xBD" => 'RUB', "\xE2\x82\xB1" => 'PHP',
            "\xE2\x82\xA6" => 'NGN', "\xE0\xB8\xBF" => 'THB', "\xE2\x82\xAB" => 'VND', 'R$' => 'BRL', 'A$' => 'AUD', 'AU$' => 'AUD',
            'C$' => 'CAD', 'CA$' => 'CAD', 'NZ$' => 'NZD', 'HK$' => 'HKD', 'S$' => 'SGD', 'RS' => 'PKR', 'RS.' => 'PKR',
            'PKR' => 'PKR', 'CHF' => 'CHF', 'AED' => 'AED', 'SAR' => 'SAR', 'ZAR' => 'ZAR', 'R' => 'ZAR', 'KR' => 'SEK', "Z\xC5\x81" => 'PLN',
        );
        $wpjobportal_upper = function_exists('mb_strtoupper') ? mb_strtoupper($wpjobportal_currency, 'UTF-8') : strtoupper($wpjobportal_currency);
        $wpjobportal_code = '';
        if (isset($wpjobportal_codes[$wpjobportal_upper])) {
            $wpjobportal_code = $wpjobportal_codes[$wpjobportal_upper];
        } elseif (isset($wpjobportal_codes[$wpjobportal_currency])) {
            $wpjobportal_code = $wpjobportal_codes[$wpjobportal_currency];
        } elseif (preg_match('/^[A-Z]{3}$/', $wpjobportal_upper)) {
            $wpjobportal_code = $wpjobportal_upper;
        }
        $wpjobportal_code = apply_filters('wpjobportal_schema_currency_code', $wpjobportal_code, $wpjobportal_currency);
        if (!is_string($wpjobportal_code) || !preg_match('/^[A-Z]{3}$/', $wpjobportal_code)) {
            return array();
        }
        $wpjobportal_period = strtolower((string) (isset($wpjobportal_job->srangetypetitle) ? $wpjobportal_job->srangetypetitle : ''));
        foreach (array('HOUR' => 'hour', 'DAY' => 'day', 'WEEK' => 'week', 'MONTH' => 'month', 'YEAR' => 'year') as $wpjobportal_unit => $wpjobportal_word) {
            if (strpos($wpjobportal_period, $wpjobportal_word) !== false) {
                $wpjobportal_value['unitText'] = $wpjobportal_unit;
                break;
            }
        }
        if (!isset($wpjobportal_value['unitText']) && strpos($wpjobportal_period, 'annum') !== false) {
            $wpjobportal_value['unitText'] = 'YEAR';
        }
        return array('@type' => 'MonetaryAmount', 'currency' => $wpjobportal_code, 'value' => $wpjobportal_value);
    }

    function jobDataStructuredPostJSON($wpjobportal_job){
        $wpjobportal_wpdir = wp_upload_dir();
        $wpjobportal_data_directory = WPJOBPORTALincluder::getJSModel('configuration')->getConfigurationByConfigName('data_directory');
        $wpjobportal_path = $wpjobportal_wpdir['baseurl'] . '/' . $wpjobportal_data_directory . '/data/employer/comp_' . $wpjobportal_job->companyid . '/logo/' . $wpjobportal_job->logofilename;
        $wpjobportal_job_id = '';
        if(isset($wpjobportal_job->jobid) && is_numeric($wpjobportal_job->jobid)){
            $wpjobportal_job_id = $wpjobportal_job->jobid;
        }elseif(isset($wpjobportal_job->id) && is_numeric($wpjobportal_job->id)){
            $wpjobportal_job_id = $wpjobportal_job->id;
        }

        $wpjobportal_job_location = array(
            '@type' => 'Place',
            'address' => array(
                '@type' => 'PostalAddress'
            )
        );


        $wpjobportal_structured_addresses = $this->getJobStructuredAddressData($wpjobportal_job_id);
        if(!empty($wpjobportal_structured_addresses)){
            $wpjobportal_locations = array();
            foreach($wpjobportal_structured_addresses AS $wpjobportal_address){
                // 2.9.4 (audit S3): the city list was sent as streetAddress too; the address already names the city.
                $wpjobportal_locations[] = array(
                    '@type' => 'Place',
                    'address' => $wpjobportal_address
                );
            }
            $wpjobportal_job_location = count($wpjobportal_locations) == 1 ? $wpjobportal_locations[0] : $wpjobportal_locations;
        }

        $wpjobportal_job_url = $this->getJobStructuredJobUrl($wpjobportal_job, $wpjobportal_job_id);
        $wpjobportal_education_requirements = $this->getJobStructuredEducationRequirements($wpjobportal_job);
        $wpjobportal_experience_requirements = $this->getJobStructuredExperienceRequirements($wpjobportal_job);

        /*
         * 2.9.4 (audit S3, F13): Google reads these as codes and numbers. The salary went out as display text
         * ("4,500 - 6,000 Per Week") with "$" as the currency, the job type as "Full-Time", every company was
         * linked to facebook.com, and a remote job sent an empty address, description and salary.
         */
        $wpjobportal_description = trim((string) $wpjobportal_job->description);
        if (trim(wp_strip_all_tags(str_replace('&nbsp;', ' ', $wpjobportal_description))) === '') {
            $wpjobportal_description = trim((string) (isset($wpjobportal_job->metadescription) ? $wpjobportal_job->metadescription : ''));
            if ($wpjobportal_description === '') {
                // translators: 1: job title, 2: company name.
                $wpjobportal_description = sprintf(__('%1$s at %2$s', 'wp-job-portal'), $wpjobportal_job->title, $wpjobportal_job->companyname);
            }
        }

        $schema_array = array(
            '@context' => 'https://schema.org/',
            '@type' => 'JobPosting',
            'url' => $wpjobportal_job_url,
            'title' => $wpjobportal_job->title,
            'description' => $wpjobportal_description,
            'identifier' => array(
                '@type' => 'PropertyValue',
                'name' => $wpjobportal_job->companyname,
                'value' => $wpjobportal_job_id
            ),
            'datePosted' => $wpjobportal_job->created ? (new DateTime((string) $wpjobportal_job->created, wp_timezone()))->format('c') : '', // ISO 8601, as Google asks
            // The site keeps a job open through its whole closing day (it compares dates
            // only); the admin form stores the day at 00:00, which read to Google as a
            // day early. Send the end of that day in the site's time zone.
            'validThrough' => $wpjobportal_job->stoppublishing ? (new DateTime(gmdate('Y-m-d', strtotime((string) $wpjobportal_job->stoppublishing)) . ' 23:59:59', wp_timezone()))->format('c') : '',
            'employmentType' => $this->getJobStructuredEmploymentType(isset($wpjobportal_job->jobtypetitle) ? $wpjobportal_job->jobtypetitle : ''),
            'hiringOrganization' => array(
                '@type' => 'Organization',
                'name' => $wpjobportal_job->companyname,
            ),
        );
        foreach (array('datePosted', 'validThrough', 'employmentType') as $wpjobportal_key) {
            if ($schema_array[$wpjobportal_key] === '') {
                unset($schema_array[$wpjobportal_key]);
            }
        }
        $wpjobportal_company_url = isset($wpjobportal_job->companyurl) ? esc_url_raw(trim((string) $wpjobportal_job->companyurl)) : '';
        if ($wpjobportal_company_url !== '' && preg_match('#^https?://#i', $wpjobportal_company_url)) {
            $schema_array['hiringOrganization']['sameAs'] = $wpjobportal_company_url;
        }
        if (!empty($wpjobportal_job->logofilename)) {
            $schema_array['hiringOrganization']['logo'] = $wpjobportal_path;
        }

        // Location: an address only when there is one. A remote job is TELECOMMUTE, open to the
        // countries of its locations when it has any.
        $wpjobportal_has_address = false;
        foreach ((isset($wpjobportal_job_location['@type']) ? array($wpjobportal_job_location) : $wpjobportal_job_location) as $wpjobportal_place) {
            if (isset($wpjobportal_place['address']) && count($wpjobportal_place['address']) > 1) {
                $wpjobportal_has_address = true;
            }
        }
        if ($wpjobportal_has_address) {
            $schema_array['jobLocation'] = $wpjobportal_job_location;
        }
        if (isset($wpjobportal_job->workplace_type) && (int) $wpjobportal_job->workplace_type === 3) {
            $schema_array['jobLocationType'] = 'TELECOMMUTE';
            $wpjobportal_countries = array();
            foreach ((array) $wpjobportal_structured_addresses as $wpjobportal_address) {
                if (!empty($wpjobportal_address['addressCountry'])) {
                    $wpjobportal_countries[$wpjobportal_address['addressCountry']] = array('@type' => 'Country', 'name' => $wpjobportal_address['addressCountry']);
                }
            }
            if (!empty($wpjobportal_countries)) {
                $wpjobportal_countries = array_values($wpjobportal_countries);
                $schema_array['applicantLocationRequirements'] = count($wpjobportal_countries) == 1 ? $wpjobportal_countries[0] : $wpjobportal_countries;
            }
        }

        $wpjobportal_salary = $this->getJobStructuredSalary($wpjobportal_job);
        if (!empty($wpjobportal_salary)) {
            $schema_array['baseSalary'] = $wpjobportal_salary;
        }

        if(empty($schema_array['url'])){
            unset($schema_array['url']);
        }
        if(!empty($wpjobportal_education_requirements)){
            $schema_array['educationRequirements'] = $wpjobportal_education_requirements;
        }
        if(!empty($wpjobportal_experience_requirements)){
            $schema_array['experienceRequirements'] = $wpjobportal_experience_requirements;
        }

        // --- NEW HOOK INTEGRATION START ---
        // Blueprint: wpjobportal_google_job_schema_json_ld
        // Apply filter before encoding to allow safe programmatic schema manipulation.
        $schema_array = apply_filters('wpjobportal_google_job_schema_json_ld', $schema_array, $wpjobportal_job_id);
        // --- NEW HOOK INTEGRATION END ---

        // JSON_HEX_TAG keeps < and > out of the output as < / >, so a
        // value cannot carry a literal </script> and break out of the
        // <script type="application/ld+json"> block it is printed inside
        // (security fix, 2.7.1). Google reads the escaped form fine.
        return wp_json_encode($schema_array, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * 2.9.5: the Google for Jobs check. Reads the JSON-LD the job page prints (filters included), so it
     * cannot disagree with what Google gets, and says what Google wants that the job lacks:
     * - 'required': Google leaves the job out without it (title, description, company, posting date,
     *   a location; a fully remote job needs at least one country, and every address its country);
     * - 'recommended': Google lists the job, with less (salary, job type, a description that is more
     *   than a line or two).
     * Each item is a label for the admin and the employer. Null when there is no such job.
     * Filter: wpjobportal_google_jobs_check ($check, $job_id, $schema).
     */
    function getGoogleJobsCheck($wpjobportal_job_id) {
        $wpjobportal_job = $this->jobDataStructuredPost((int) $wpjobportal_job_id);
        if (!isset($wpjobportal_job->id)) {
            return null;
        }
        $wpjobportal_schema = json_decode((string) $this->jobDataStructuredPostJSON($wpjobportal_job), true);
        if (!is_array($wpjobportal_schema)) {
            $wpjobportal_schema = array();
        }
        $wpjobportal_text = function ($wpjobportal_value) {
            return is_scalar($wpjobportal_value) ? trim(str_replace(array('&nbsp;', "\xC2\xA0"), ' ', wp_strip_all_tags(html_entity_decode((string) $wpjobportal_value, ENT_QUOTES, 'UTF-8')))) : '';
        };
        $wpjobportal_required = array();
        $wpjobportal_recommended = array();

        if ($wpjobportal_text(isset($wpjobportal_schema['title']) ? $wpjobportal_schema['title'] : '') === '') {
            $wpjobportal_required[] = __('Job Title', 'wp-job-portal');
        }
        // An empty description goes out as the meta description or "Title at Company", which Google
        // does not take as the whole job, so the job's own description is what counts.
        $wpjobportal_description = preg_replace('/\s+/u', ' ', $wpjobportal_text($wpjobportal_job->description));
        $wpjobportal_length = function_exists('mb_strlen') ? mb_strlen((string) $wpjobportal_description, 'UTF-8') : strlen((string) $wpjobportal_description);
        if ($wpjobportal_length === 0) {
            $wpjobportal_required[] = __('Description', 'wp-job-portal');
        } elseif ($wpjobportal_length < 150) {
            $wpjobportal_recommended[] = __('A longer description', 'wp-job-portal');
        }
        if ($wpjobportal_text(isset($wpjobportal_schema['hiringOrganization']['name']) ? $wpjobportal_schema['hiringOrganization']['name'] : '') === '') {
            $wpjobportal_required[] = __('Company', 'wp-job-portal');
        }
        if (empty($wpjobportal_schema['datePosted'])) {
            $wpjobportal_required[] = __('Posting date', 'wp-job-portal');
        }
        $wpjobportal_remote = isset($wpjobportal_schema['jobLocationType']) && 'TELECOMMUTE' === $wpjobportal_schema['jobLocationType'];
        if (!empty($wpjobportal_schema['jobLocation'])) {
            $wpjobportal_places = isset($wpjobportal_schema['jobLocation']['@type']) ? array($wpjobportal_schema['jobLocation']) : (array) $wpjobportal_schema['jobLocation'];
            foreach ($wpjobportal_places as $wpjobportal_place) {
                if (empty($wpjobportal_place['address']['addressCountry'])) {
                    $wpjobportal_required[] = __('A country for each city', 'wp-job-portal');
                    break;
                }
            }
        } elseif (!$wpjobportal_remote) {
            $wpjobportal_required[] = __('A city, or Workplace Type set to Remote', 'wp-job-portal');
        }
        if ($wpjobportal_remote && empty($wpjobportal_schema['applicantLocationRequirements']) && empty($wpjobportal_schema['jobLocation'])) {
            $wpjobportal_required[] = __('A city, so Google knows the country remote applicants may live in', 'wp-job-portal');
        }
        if (empty($wpjobportal_schema['baseSalary'])) {
            $wpjobportal_type = (int) $wpjobportal_job->salarytype;
            $wpjobportal_min = is_numeric($wpjobportal_job->salarymin) ? (float) $wpjobportal_job->salarymin : 0;
            $wpjobportal_max = is_numeric($wpjobportal_job->salarymax) ? (float) $wpjobportal_job->salarymax : 0;
            $wpjobportal_figures = ($wpjobportal_type === WPJOBPORTAL_SALARY_FIXED && $wpjobportal_min > 0)
                || ($wpjobportal_type === WPJOBPORTAL_SALARY_RANGE && ($wpjobportal_min > 0 || $wpjobportal_max > 0));
            // Figures but no baseSalary: the currency could not be read as a code (USD, EUR...).
            $wpjobportal_recommended[] = $wpjobportal_figures ? __('A salary currency Google can read, for example USD', 'wp-job-portal') : __('Salary', 'wp-job-portal');
        }
        if (empty($wpjobportal_schema['employmentType'])) {
            $wpjobportal_recommended[] = __('Job Type', 'wp-job-portal');
        }
        $wpjobportal_check = array('required' => $wpjobportal_required, 'recommended' => $wpjobportal_recommended);
        return apply_filters('wpjobportal_google_jobs_check', $wpjobportal_check, (int) $wpjobportal_job_id, $wpjobportal_schema);
    }

    /**
     * 2.9.5: the Google for Jobs check in one sentence, for the admin job list and the message after
     * saving a job. Empty when Google has everything.
     */
    function getGoogleJobsCheckText($wpjobportal_check) {
        if (!is_array($wpjobportal_check)) {
            return '';
        }
        if (!empty($wpjobportal_check['required'])) {
            /* translators: %s: a list of what the job is missing, e.g. "Description and Company" */
            return sprintf(__('Not on Google for Jobs yet. Missing: %s.', 'wp-job-portal'), wp_sprintf_l('%l', $wpjobportal_check['required']));
        }
        if (!empty($wpjobportal_check['recommended'])) {
            /* translators: %s: a list of what would help, e.g. "Salary and Job Type" */
            return sprintf(__('Google for Jobs shows more with: %s.', 'wp-job-portal'), wp_sprintf_l('%l', $wpjobportal_check['recommended']));
        }
        return '';
    }

    // functino for ai addons get jobs by job ids for suggested and ai web search

    function getJobsByJobIds($wpjobportal_job_id_list){
        if($wpjobportal_job_id_list == ''){
            return false;
        }
        $wpjobportal_curdate = gmdate('Y-m-d');
        //Data/Data
        $query = "SELECT DISTINCT job.id AS jobid,job.id AS id,job.tags AS jobtags,job.title,job.created,job.city,job.endfeatureddate,job.isfeaturedjob,job.status,job.startpublishing,job.stoppublishing,job.currency,
        CONCAT(job.alias,'-',job.id) AS jobaliasid,job.noofjobs,
        cat.cat_title,company.id AS companyid,company.name AS companyname,company.logofilename, jobtype.title AS jobtypetitle,
        job.params,CONCAT(company.alias,'-',company.id) AS companyaliasid,LOWER(jobtype.title) AS jobtypetit,
        job.salarymax,job.salarymin,job.salarytype,srtype.title AS srangetypetitle,jobtype.color AS jobtypecolor, job.jobapplylink, job.joblink, job.description,
        job.workplace_type,job.is_urgent,job.jobcategory, job.jobtype, job.salaryduration
        FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
        ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = job.jobcategory
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS srtype ON srtype.id = job.salaryduration
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` AS jobcity ON jobcity.jobid = job.id
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = jobcity.cityid
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_states` AS state ON state.countryid = city.countryid
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_countries` AS country ON country.id = city.countryid
        WHERE job.status = 1 AND job.startpublishing < DATE_ADD(%s, INTERVAL 1 DAY) AND job.stoppublishing >= %s";
        $wpjobportal_job_id_in = wpjobportaldb::prepareIn($wpjobportal_job_id_list, '%d');
        if ($wpjobportal_job_id_in === false) {
            return false;
        }
        $query .= " AND job.id IN (" . $wpjobportal_job_id_in . ")";
        $query = wpjobportal::$_db->prepare($query, $wpjobportal_curdate, $wpjobportal_curdate);

        $wpjobportal_results = wpjobportaldb::get_results($query);
        WPJOBPORTAL_Seo_Values::prime_jobs(wp_list_pluck((array) $wpjobportal_results, 'id')); // P-2: one query for all the cards' addresses
        $wpjobportal_data = [];
        foreach ($wpjobportal_results AS $d) {
            $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
            $wpjobportal_data[] = $d;
        }

        if(in_array('smartmatching', wpjobportal::$_active_addons)){
            $show_match_score_job_list  = wpjobportal::$_config->getConfigurationByConfigName('show_match_score_job_list');
            if (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker() && !empty($show_match_score_job_list) && !empty($wpjobportal_data)) {
                $wpjobportal_data = WPJOBPORTALincluder::getJSModel('smartmatching')->assignScoreToJobs($wpjobportal_data);
            }
        }

        return $wpjobportal_data;
    }

    // function to handle ai column on new/edit job
    function prepareAIStringDataForJob($wpjobportal_data){
        if(empty($wpjobportal_data)){
            return;
        }
        if(empty($wpjobportal_data['id'])){
            return;
        }

        $wpjobportal_job_ai_string = '';

        if (!empty($wpjobportal_data['title'])) {
            $wpjobportal_job_ai_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['title']) . ' ';
        }
        if (!empty($wpjobportal_data['companyid']) && is_numeric($wpjobportal_data['companyid'])) {
            $wpjobportal_company_name = WPJOBPORTALincluder::getJSModel('company')->getCompanynameById($wpjobportal_data['companyid']);
            if($wpjobportal_company_name){ // the above function may return false
                $wpjobportal_job_ai_string .= $wpjobportal_company_name . ' ';
            }
        }

        if (!empty($wpjobportal_data['jobcategory']) && is_numeric($wpjobportal_data['jobcategory'])) {
            $cat_title = WPJOBPORTALincluder::getJSModel('category')->getTitleByCategory($wpjobportal_data['jobcategory']);
            if($cat_title){ // the above function may return false
                $wpjobportal_job_ai_string .= $cat_title . ' ';
            }
        }

        if (!empty($wpjobportal_data['jobtype']) && is_numeric($wpjobportal_data['jobtype'])) {
            $wpjobportal_jobtype_title = WPJOBPORTALincluder::getJSModel('jobtype')->getTitleByid($wpjobportal_data['jobtype']);
            if($wpjobportal_jobtype_title){ // the above function may return false
                $wpjobportal_job_ai_string .= $wpjobportal_jobtype_title . ' ';
            }
        }

        if (!empty($wpjobportal_data['jobstatus']) && is_numeric($wpjobportal_data['jobstatus'])) {
            $wpjobportal_jobstatus_title = WPJOBPORTALincluder::getJSModel('jobstatus')->getTitleByid($wpjobportal_data['jobstatus']);
            if($wpjobportal_jobstatus_title){ // the above function may return false
                $wpjobportal_job_ai_string .= $wpjobportal_jobstatus_title . ' ';
            }
        }

        // handling unpublished fields
        $wpjobportal_salarytype = '';
        if (!empty($wpjobportal_data['salarytype'])) {
            $wpjobportal_salarytype = $wpjobportal_data['salarytype'];
        }
        $wpjobportal_salarymin = '';
        if (!empty($wpjobportal_data['salarymin'])) {
            $wpjobportal_salarymin = $wpjobportal_data['salarymin'];
        }
        $wpjobportal_salarymax = '';
        if (!empty($wpjobportal_data['salarymax'])) {
            $wpjobportal_salarymax = $wpjobportal_data['salarymax'];
        }
        $currency = '';
        if (!empty($wpjobportal_data['currency'])) {
            $currency = $wpjobportal_data['currency'];
        }

        $wpjobportal_salary = wpjobportal::$_common->getSalaryRangeView($wpjobportal_salarytype, $wpjobportal_salarymin, $wpjobportal_salarymax,$currency);
        if($wpjobportal_salary != ''){
            $wpjobportal_job_ai_string .= $wpjobportal_salary.' ';
            if(!empty($wpjobportal_data['salaryduration'])) {
                $wpjobportal_salaryrange_title = WPJOBPORTALincluder::getJSModel('salaryrangetype')->getTitleByid($wpjobportal_data['salaryduration']);
                if($wpjobportal_salaryrange_title){
                    $wpjobportal_job_ai_string .= $wpjobportal_salaryrange_title. ' ';
                }
            }
        }

        if (!empty($wpjobportal_data['careerlevel']) && is_numeric($wpjobportal_data['careerlevel'])) {
            $careerlevel_title = WPJOBPORTALincluder::getJSModel('careerlevel')->getTitleByid($wpjobportal_data['careerlevel']);
            if($careerlevel_title){ // the above function may return false
                $wpjobportal_job_ai_string .= $careerlevel_title . ' ';
            }
        }

        if (!empty($wpjobportal_data['city'])) {
            $location_string = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($wpjobportal_data['city']);
            if($location_string){ // the above function may return false
                $wpjobportal_job_ai_string .= $location_string . ' ';
            }
        }

        if (!empty($wpjobportal_data['duration'])) {
            $wpjobportal_job_ai_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['duration']) . ' ';
        }

        if (!empty($wpjobportal_data['experience'])) {
            $wpjobportal_job_ai_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['experience']) . ' ';
        }


        // handle custom fields
        $custom_fields = WPJOBPORTALincluder::getObjectClass('customfields')->userFieldsData(2);
        // ignore these field types from current case
        $wpjobportal_skip_types = ['file', 'email', 'textarea'];

        $wpjobportal_text_area_field_values = '';

        foreach ($custom_fields as $wpjobportal_single_field) {
            if(!in_array($wpjobportal_single_field->userfieldtype, $wpjobportal_skip_types)){ // check if type agaisnt array
                if (!empty($wpjobportal_data[$wpjobportal_single_field->field])) { // check value exsists
                    if(is_array($wpjobportal_data[$wpjobportal_single_field->field])){ // to handle multi select and check box case
                        $wpjobportal_job_ai_string .= implode(',', $wpjobportal_data[$wpjobportal_single_field->field]) . ' ';
                    }else{
                        $wpjobportal_job_ai_string .= $wpjobportal_data[$wpjobportal_single_field->field] . ' ';
                    }
                }
            }elseif($wpjobportal_single_field->userfieldtype == 'textarea'){ // to handle description case in same loop
                if (!empty($wpjobportal_data[$wpjobportal_single_field->field])) { // check value exsists
                    $wpjobportal_text_area_field_values .= $wpjobportal_data[$wpjobportal_single_field->field] . ' ';
                }
            }
        }

        $wpjobportal_job_ai_string = trim($wpjobportal_job_ai_string); // Clean trailing space

        // SECOND LEVEL FOR DESCRIPTION FIELD

        $wpjobportal_job_ai_desc_string = $wpjobportal_job_ai_string;

        if (!empty($wpjobportal_data['description'])) {
            $wpjobportal_job_ai_desc_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['description']) . ' ';
        }

        if (!empty($wpjobportal_data['tags'])) {
            $wpjobportal_job_ai_desc_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['tags']) . ' ';
        }

        if (!empty($wpjobportal_data['metakeywords'])) {
            $wpjobportal_job_ai_desc_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['metakeywords']) . ' ';
        }

        $wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
        if (!empty($wpjobportal_data['startpublishing'])) {
            $wpjobportal_start_date = date_i18n($wpjobportal_dateformat, strtotime($wpjobportal_data['startpublishing']));
            $wpjobportal_job_ai_desc_string .= $wpjobportal_start_date . ' ';
        }

        $wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
        if (!empty($wpjobportal_data['stoppublishing'])) {
            $wpjobportal_stop_date = date_i18n($wpjobportal_dateformat, strtotime($wpjobportal_data['stoppublishing']));
            $wpjobportal_job_ai_desc_string .= $wpjobportal_stop_date . ' ';
        }


        if (!empty($wpjobportal_data['metadescription'])) {
            $wpjobportal_job_ai_desc_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['metadescription']) . ' ';
        }

        if (!empty($wpjobportal_text_area_field_values)) { // text area type field values from the above loop
            $wpjobportal_job_ai_desc_string .= wpjobportalphplib::wpJP_trim($wpjobportal_text_area_field_values) . ' ';
        }

        // echo '</pre>';print_r($wpjobportal_job_ai_string);echo '</pre>';
        // echo '================================================================================================================';
        // echo '</pre>';print_r($wpjobportal_job_ai_desc_string);echo '</pre>';

        // --- NEW HOOK INTEGRATION START ---
        // Blueprint: wpjobportal_before_ai_job_parse
        // Apply compliance modifications, EEO injections, or data redactions before AI indexing
        $wpjobportal_job_ai_string = apply_filters('wpjobportal_before_ai_job_parse_main', trim($wpjobportal_job_ai_string), $wpjobportal_data['id']);
        $wpjobportal_job_ai_desc_string = apply_filters('wpjobportal_before_ai_job_parse_desc', trim($wpjobportal_job_ai_desc_string), $wpjobportal_data['id']);
        // --- NEW HOOK INTEGRATION END ---

        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('job');
        if ($wpjobportal_row->update(array('id'=>$wpjobportal_data['id'], 'aijobsearchtext' => $wpjobportal_job_ai_string, 'aijobsearchdescription' => $wpjobportal_job_ai_desc_string))) {
            return;
        }
        return;
    }

    // function to handle ai columns for jobs in case of importing exsistin data
    // this fucntion enusres to handle bulk cases efficecntly
    function importAIStringDataForJobs($wpjobportal_data){
        if(empty($wpjobportal_data)){
            return;
        }
        if(empty($wpjobportal_data['id'])){
            return;
        }

        $wpjobportal_job_ai_string = '';

        if (!empty($wpjobportal_data['title'])) {
            $wpjobportal_job_ai_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['title']) . ' ';
        }

        // to keep record of entity titles insted of fetching from db everytime
        if(!isset(wpjobportal::$_data['ai'])){
            wpjobportal::$_data['ai'] = array();
        }
        if(!isset(wpjobportal::$_data['ai']['companies'])){
            wpjobportal::$_data['ai']['companies'] = array();
        }
        if (!empty($wpjobportal_data['companyid']) && is_numeric($wpjobportal_data['companyid'])) {
            if (!isset(wpjobportal::$_data['ai']['companies'][$wpjobportal_data['companyid']])) {
                $wpjobportal_company_name = WPJOBPORTALincluder::getJSModel('company')->getCompanynameById($wpjobportal_data['companyid']);
                wpjobportal::$_data['ai']['companies'][$wpjobportal_data['companyid']] = $wpjobportal_company_name;
            }else{
                $wpjobportal_company_name = wpjobportal::$_data['ai']['companies'][$wpjobportal_data['companyid']];
            }
            if($wpjobportal_company_name){ // the above function may return false
                $wpjobportal_job_ai_string .= $wpjobportal_company_name . ' ';
            }
        }

        if(!isset(wpjobportal::$_data['ai']['categories'])){
            wpjobportal::$_data['ai']['categories'] = array();
        }
        if (!empty($wpjobportal_data['jobcategory']) && is_numeric($wpjobportal_data['jobcategory'])) {
            if (!isset(wpjobportal::$_data['ai']['categories'][$wpjobportal_data['jobcategory']])) {
                $cat_title = WPJOBPORTALincluder::getJSModel('category')->getTitleByCategory($wpjobportal_data['jobcategory']);
                wpjobportal::$_data['ai']['categories'][$wpjobportal_data['jobcategory']] = $cat_title;
            } else {
                $cat_title = wpjobportal::$_data['ai']['categories'][$wpjobportal_data['jobcategory']];
            }

            if ($cat_title) {
                $wpjobportal_job_ai_string .= $cat_title . ' ';
            }
        }

        if(!isset(wpjobportal::$_data['ai']['jobtypes'])){
            wpjobportal::$_data['ai']['jobtypes'] = array();
        }
        if (!empty($wpjobportal_data['jobtype']) && is_numeric($wpjobportal_data['jobtype'])) {
            if (!isset(wpjobportal::$_data['ai']['jobtypes'][$wpjobportal_data['jobtype']])) {
                $wpjobportal_jobtype_title = WPJOBPORTALincluder::getJSModel('jobtype')->getTitleByid($wpjobportal_data['jobtype']);
                wpjobportal::$_data['ai']['jobtypes'][$wpjobportal_data['jobtype']] = $wpjobportal_jobtype_title;
            } else {
                $wpjobportal_jobtype_title = wpjobportal::$_data['ai']['jobtypes'][$wpjobportal_data['jobtype']];
            }

            if ($wpjobportal_jobtype_title) {
                $wpjobportal_job_ai_string .= $wpjobportal_jobtype_title . ' ';
            }
        }

        if(!isset(wpjobportal::$_data['ai']['jobstatuses'])){
            wpjobportal::$_data['ai']['jobstatuses'] = array();
        }

        if (!empty($wpjobportal_data['jobstatus']) && is_numeric($wpjobportal_data['jobstatus'])) {
            if (!isset(wpjobportal::$_data['ai']['jobstatuses'][$wpjobportal_data['jobstatus']])) {
                $wpjobportal_jobstatus_title = WPJOBPORTALincluder::getJSModel('jobstatus')->getTitleByid($wpjobportal_data['jobstatus']);
                wpjobportal::$_data['ai']['jobstatuses'][$wpjobportal_data['jobstatus']] = $wpjobportal_jobstatus_title;
            } else {
                $wpjobportal_jobstatus_title = wpjobportal::$_data['ai']['jobstatuses'][$wpjobportal_data['jobstatus']];
            }

            if ($wpjobportal_jobstatus_title) {
                $wpjobportal_job_ai_string .= $wpjobportal_jobstatus_title . ' ';
            }
        }

        $wpjobportal_salary = wpjobportal::$_common->getSalaryRangeView($wpjobportal_data['salarytype'], $wpjobportal_data['salarymin'], $wpjobportal_data['salarymax'],$wpjobportal_data['currency']);
        if(!isset(wpjobportal::$_data['ai']['salaryranges'])){
            wpjobportal::$_data['ai']['salaryranges'] = array();
        }
        if($wpjobportal_salary != ''){
            $wpjobportal_job_ai_string .= $wpjobportal_salary.' ';
            if(!empty($wpjobportal_data['salaryduration'])) {
                if (!isset(wpjobportal::$_data['ai']['salaryranges'][$wpjobportal_data['salaryduration']])) {
                    $wpjobportal_salaryrange_title = WPJOBPORTALincluder::getJSModel('salaryrangetype')->getTitleByid($wpjobportal_data['salaryduration']);
                    wpjobportal::$_data['ai']['salaryranges'][$wpjobportal_data['salaryduration']] = $wpjobportal_salaryrange_title;
                } else {
                    $wpjobportal_salaryrange_title = wpjobportal::$_data['ai']['salaryranges'][$wpjobportal_data['salaryduration']];
                }
                if($wpjobportal_salaryrange_title){
                    $wpjobportal_job_ai_string .= $wpjobportal_salaryrange_title. ' ';
                }
            }
        }

        if(!isset(wpjobportal::$_data['ai']['careerlevels'])){
            wpjobportal::$_data['ai']['careerlevels'] = array();
        }

        if (!empty($wpjobportal_data['careerlevel']) && is_numeric($wpjobportal_data['careerlevel'])) {
            if (!isset(wpjobportal::$_data['ai']['careerlevels'][$wpjobportal_data['careerlevel']])) {
                $careerlevel_title = WPJOBPORTALincluder::getJSModel('careerlevel')->getTitleByid($wpjobportal_data['careerlevel']);
                wpjobportal::$_data['ai']['careerlevels'][$wpjobportal_data['careerlevel']] = $careerlevel_title;
            } else {
                $careerlevel_title = wpjobportal::$_data['ai']['careerlevels'][$wpjobportal_data['careerlevel']];
            }

            if ($careerlevel_title) {
                $wpjobportal_job_ai_string .= $careerlevel_title . ' ';
            }
        }

        if(!isset(wpjobportal::$_data['ai']['locations'])){
            wpjobportal::$_data['ai']['locations'] = array();
        }

        if (!empty($wpjobportal_data['city'])) {
            if (!isset(wpjobportal::$_data['ai']['locations'][$wpjobportal_data['city']])) {
                $location_string = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($wpjobportal_data['city']);
                wpjobportal::$_data['ai']['locations'][$wpjobportal_data['city']] = $location_string;
            } else {
                $location_string = wpjobportal::$_data['ai']['locations'][$wpjobportal_data['city']];
            }

            $location_string = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($wpjobportal_data['city']);
            if($location_string){ // the above function may return false
                $wpjobportal_job_ai_string .= $location_string . ' ';
            }
        }

        if (!empty($wpjobportal_data['duration'])) {
            $wpjobportal_job_ai_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['duration']) . ' ';
        }

        if (!empty($wpjobportal_data['experience'])) {
            $wpjobportal_job_ai_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['experience']) . ' ';
        }

        // handle custom fields
        if(!isset(wpjobportal::$_data['ai']['customfields_user_2'])){
            wpjobportal::$_data['ai']['customfields_user_2'] = WPJOBPORTALincluder::getObjectClass('customfields')->userFieldsData(2);
        }

        $custom_fields = wpjobportal::$_data['ai']['customfields_user_2'];
        //$custom_fields = WPJOBPORTALincluder::getObjectClass('customfields')->userFieldsData(2);
        // ignore these field types from current case
        $wpjobportal_skip_types = ['file', 'email', 'textarea'];

        $wpjobportal_text_area_field_values = '';

        foreach ($custom_fields as $wpjobportal_single_field) {
            if(!in_array($wpjobportal_single_field->userfieldtype, $wpjobportal_skip_types)){ // check if type agaisnt array
                if (!empty($wpjobportal_data[$wpjobportal_single_field->field])) { // check value exsists
                    if(is_array($wpjobportal_data[$wpjobportal_single_field->field])){ // to handle multi select and check box case
                        $wpjobportal_job_ai_string .= implode(',', $wpjobportal_data[$wpjobportal_single_field->field]) . ' ';
                    }else{
                        $wpjobportal_job_ai_string .= $wpjobportal_data[$wpjobportal_single_field->field] . ' ';
                    }
                }
            }elseif($wpjobportal_single_field->userfieldtype == 'textarea'){ // to handle text area field for description case in same loop
                if (!empty($wpjobportal_data[$wpjobportal_single_field->field])) { // check value exsists
                    $wpjobportal_text_area_field_values .= $wpjobportal_data[$wpjobportal_single_field->field] . ' ';
                }
            }
        }

        $wpjobportal_job_ai_string = trim($wpjobportal_job_ai_string); // Clean trailing space

        // SECOND LEVEL FOR DESCRIPTION FIELD

        $wpjobportal_job_ai_desc_string = $wpjobportal_job_ai_string;

        if (!empty($wpjobportal_data['description'])) {
            $wpjobportal_job_ai_desc_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['description']) . ' ';
        }

        if (!empty($wpjobportal_data['tags'])) {
            $wpjobportal_job_ai_desc_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['tags']) . ' ';
        }

        if (!empty($wpjobportal_data['metakeywords'])) {
            $wpjobportal_job_ai_desc_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['metakeywords']) . ' ';
        }

        $wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
        if (!empty($wpjobportal_data['startpublishing'])) {
            $wpjobportal_start_date = date_i18n($wpjobportal_dateformat, strtotime($wpjobportal_data['startpublishing']));
            $wpjobportal_job_ai_desc_string .= $wpjobportal_start_date . ' ';
        }

        $wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
        if (!empty($wpjobportal_data['stoppublishing'])) {
            $wpjobportal_stop_date = date_i18n($wpjobportal_dateformat, strtotime($wpjobportal_data['stoppublishing']));
            $wpjobportal_job_ai_desc_string .= $wpjobportal_stop_date . ' ';
        }


        if (!empty($wpjobportal_data['metadescription'])) {
            $wpjobportal_job_ai_desc_string .= wpjobportalphplib::wpJP_trim($wpjobportal_data['metadescription']) . ' ';
        }

        if (!empty($wpjobportal_text_area_field_values)) { // text area type field values from the above loop
            $wpjobportal_job_ai_desc_string .= wpjobportalphplib::wpJP_trim($wpjobportal_text_area_field_values) . ' ';
        }

        // echo '</pre>';print_r($wpjobportal_job_ai_string);echo '</pre>';
        // echo '================================================================================================================';
        // echo '</pre>';print_r($wpjobportal_job_ai_desc_string);echo '</pre>';

        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('job');
        if ($wpjobportal_row->update(array('id'=>$wpjobportal_data['id'], 'aijobsearchtext' => $wpjobportal_job_ai_string, 'aijobsearchdescription' => $wpjobportal_job_ai_desc_string))) {
            return;
        }

        return;
    }

    function updateRecordsForAISearchJob(){
        // P-5: 200 at a time, so a big site does not hold every job in memory at once
        $wpjobportal_last = 0;
        do {
            $query = "SELECT job.* FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job WHERE job.id > " . (int) $wpjobportal_last . " ORDER BY job.id ASC LIMIT 200";
            $wpjobportal_jobs = (array) wpjobportaldb::get_results($query);
            foreach ($wpjobportal_jobs as $wpjobportal_job) {
                $wpjobportal_last = (int) $wpjobportal_job->id;
                $wpjobportal_job_arrray = json_decode(wp_json_encode($wpjobportal_job),true); // convert std class
                $this->importAIStringDataForJobs($wpjobportal_job_arrray);
            }
        } while (count($wpjobportal_jobs) === 200);
        return;
    }

    function getNumberOfJobsByCompany($company_id){
        if (is_numeric($company_id) == false) return false;
        $query = " SELECT count(job.id) AS total
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                WHERE job.companyid = ".$company_id." AND job.status = 1 AND job.stoppublishing >= CURDATE() ";
        $wpjobportal_jobs = wpjobportaldb::get_var($query); // fetch all jobs
        return $wpjobportal_jobs;
    }

    function setSearchVariablesForAjax(){

        // function to fetch all values for jobs layout
        $data_array = $this->getFrontSideJobSearchFormData([]);

        // ignore the empty case
        if(empty($data_array)){
            return;
        }

        // true is needed for setting data
        wpjobportal::wpjobportal_setusersearchcookies(true,$data_array);
        // use above fucntion data to set cookie to support pagination


        /*
        $this->_jsjp_search_array = WPJOBPORTALincluder::getJSModel('job')->getCookiesSavedSearchDataJob($wpjobportal_search_userfields);
        WPJOBPORTALincluder::getJSModel('job')->setSearchVariableForJob($this->_jsjp_search_array,$wpjobportal_search_userfields);

        */
        $not_admin_hard_case = 1;
        // passing third parameter as 1 to make sure to ignore the admin case
        $this->setSearchVariableForJob($data_array, [], $not_admin_hard_case);

        // function to fetch all values for jobs layout
        //setSearchVariableForJob

    }

    function getAjaxJobs(){
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wpjobportal_get_ajax_jobs_list') ) {
             die( 'Security check Failed' );
        }

        // Handle pagination for AJAX by setting the GET variable so the pagination class picks it up
        $pagenum = WPJOBPORTALrequest::getVar('pagenum', 'post', 0);
        // this code is needed to make sure that no changes are made in the generic pagiation code
        if($pagenum > 0) {
            $_GET['pagenum'] = $pagenum;
        }


        // Map frontend AJAX 'sort' to backend 'sortby'
        $sort = WPJOBPORTALrequest::getVar('sort', 'post', '');
        if (!empty($sort)) {
            // Map the JS dropdown values to your existing getListOrdering() cases
            $sort_map = array(
                'newest'       => 'newest',
                'oldest'       => 'newestasc',
                'salary-high'  => 'salarydesc',
                'salary-low'   => 'salaryasc',
                'company-asc'  => 'companyasc',
                'company-desc' => 'companydesc',
                'title-asc'    => 'titleasc',
                'title-desc'   => 'titledesc'
            );

            if (isset($sort_map[$sort])) {
                // Inject it so getOrdering() picks it up natively
                $_POST['sortby'] = $sort_map[$sort];
            }
        }

        $this->setSearchVariablesForAjax();
        $wpjobportal_vars = $this->getjobsvar();

        $this->getJobs([]);
        if(wpjobportal::$wpjobportal_theme_chk == 0){
            if(!empty(wpjobportal::$_data[0])){
                $jobs_data = wpjobportal::$_data[0];
                $jobs_html = $this->renderJobsHtmlForAjax($jobs_data);
                echo $jobs_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered output of the job list template.
                $no_of_jobs_total = wpjobportal::$_data['total'];
                $pagination_html = $this->renderPaginationHtmlForAjax($no_of_jobs_total);
                if(!empty($pagination_html)){
                    echo $pagination_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links() output.
                }
            }else{
                $norecord_html = $this->renderNoRecordFoundHtmlForAjax();
                echo $norecord_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered output of the no-record template.
            }
            // Elegant: the number above the list. The script moves it there (wpjobportal-job-filters.js).
            $jobs_found = isset(wpjobportal::$_data['total']) ? (int) wpjobportal::$_data['total'] : 0;
            /* translators: %s: number of jobs */
            echo '<span class="wjportal-jobs-count-new" hidden>' . esc_html(sprintf(_n('%s job found', '%s jobs found', $jobs_found, 'wp-job-portal'), number_format_i18n($jobs_found))) . '</span>';
        }else{ // in case of theme this code will generate listing html
            include_once( get_template_directory() . '/wp-job-portal/fullwidthlist.php');

        }
        exit;
    }

    function renderJobsHtmlForAjax($jobs){
        if(empty($jobs)){
            return;
        }
        ob_start();
        foreach($jobs AS $job){
            WPJOBPORTALincluder::getTemplate('job/views/frontend/joblist', array(
                'wpjobportal_job' => $job,
                'wpjobportal_labelflag' => true,
                'wpjobportal_control' => 'newestjobs'
            ));
        }
        $html = ob_get_clean();
        return $html;
    }

    function renderPaginationHtmlForAjax($wpjobportal_total){
        if(empty($wpjobportal_total)){
            return;
        }
        ob_start();
        $limit = wpjobportal::$_configuration['pagination_default_page_size'];
        if($limit != ''){
            $limit = ceil(wpjobportal::$_configuration['pagination_default_page_size']);
        }else{
            $limit = 10;
        }
        $wpjobportal_num_of_pages = ceil($wpjobportal_total / $limit);

        // Fetch pagenum properly considering AJAX context (POST vs GET)
        $pagenum_post = WPJOBPORTALrequest::getVar('pagenum', 'post', 0);
        $pagenum_get  = WPJOBPORTALrequest::getVar('pagenum', 'get', 1);
        $wpjobportal_pagenum = absint($pagenum_post > 0 ? $pagenum_post : $pagenum_get);

        $base_url = WPJOBPORTALrequest::getVar('current_url_for_pagination');

        $jobs_pagination = paginate_links(array(
            'base' => $base_url,
            'format' => '',
            'prev_next' => true,
            'prev_text' => esc_html(__('Previous', 'wp-job-portal')),
            'next_text' => esc_html(__('Next', 'wp-job-portal')),
            'total' => $wpjobportal_num_of_pages,
            'current' => $wpjobportal_pagenum,
            'add_args' => false,
        ));

        WPJOBPORTALincluder::getTemplate('templates/pagination',array(
            'pagination' => $jobs_pagination,
            'wpjobportal_module' => 'job'
        ));

        $html = ob_get_clean();

        // Wrap output so JS can easily delegate click events to these specific links
        return '<div class="wpjp-ajax-pagination-wrapper">' . $html . '</div>';
    }

    function renderNoRecordFoundHtmlForAjax(){
        ob_start();
        $wpjobportal_msg = esc_html(__('No Records Found','wp-job-portal'));
        WPJOBPORTALlayout::getNoRecordFound($wpjobportal_msg);
        $html = ob_get_clean();
        return $html;
    }

    function getJobsForEmployer($wpjobportal_uid, $wpjobportal_jobid = 0){
        if (!is_numeric($wpjobportal_uid)) return false;
        $query = "SELECT job.id, job.title, job.jobcategory, job.jobtype, job.city,
                         job.salarytype, job.salarymin, job.salarymax, job.salaryduration
                         FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                 WHERE " ;

        // to handle job apply case (single job data for compare.)
        // will get only one job for job apply case or all the jobs or current employer
        if (!empty($wpjobportal_jobid) && is_numeric($wpjobportal_jobid)){
            $query .= ' job.id = '.$wpjobportal_jobid;
        }else{
            $query .= ' job.uid =' . (int) ($wpjobportal_uid);
        }

        $wpjobportal_results = wpjobportaldb::get_results($query);
        // $wpjobportal_data = array();
        // foreach ($wpjobportal_results AS $d) {
        //     $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
        //     $wpjobportal_data[] = $d;
        // }
        //$wpjobportal_results = $wpjobportal_data;
        return $wpjobportal_results;
    }


    /**
     * P-N3 (Nova, 21 Dec 2026): up to 4 open jobs like this one - same category first, then the same
     * job type, then the same city - for themes that declare add_theme_support('wpjobportal-similar-jobs').
     * Sets wpjobportal::$_data['similarjobs'] (rows) and ['similarjobs_category_total'] (open jobs in the
     * category, this one included). Read only; nothing else changes.
     */
    private function fillSimilarJobs($wpjobportal_job_id) {
        wpjobportal::$_data['similarjobs'] = array();
        wpjobportal::$_data['similarjobs_category_total'] = 0;
        $wpjobportal_job = isset(wpjobportal::$_data[0]) ? wpjobportal::$_data[0] : null;
        if (!is_object($wpjobportal_job) || !is_numeric($wpjobportal_job_id)) {
            return;
        }
        $db = wpjobportal::$_db;
        $p = $db->prefix . 'wj_portal_';
        $wpjobportal_id = (int) $wpjobportal_job_id;
        $cat = (int) $wpjobportal_job->jobcategory;
        $type = (int) $wpjobportal_job->jobtype;
        $open = "job.status = 1 AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE()";
        $samecity = "EXISTS (SELECT 1 FROM `{$p}jobcities` AS jc WHERE jc.jobid = job.id AND jc.cityid IN
                (SELECT jc2.cityid FROM `{$p}jobcities` AS jc2 WHERE jc2.jobid = %d))";
        $query = $db->prepare("SELECT job.id, job.title, job.alias, CONCAT(job.alias, '-', job.id) AS jobaliasid, job.created,
                job.is_urgent, job.workplace_type, job.salarytype, job.salarymin, job.salarymax, job.currency,
                salarytype.title AS srangetypetitle, jobtype.title AS jobtypetitle,
                company.id AS companyid, company.name AS companyname, company.logofilename,
                (SELECT city.name FROM `{$p}jobcities` AS jc JOIN `{$p}cities` AS city ON city.id = jc.cityid
                    WHERE jc.jobid = job.id ORDER BY jc.id LIMIT 1) AS cityname
            FROM `{$p}jobs` AS job
            " . wpjobportal::$_company_job_table_join . " JOIN `{$p}companies` AS company ON company.id = job.companyid
            LEFT JOIN `{$p}jobtypes` AS jobtype ON jobtype.id = job.jobtype
            LEFT JOIN `{$p}salaryrangetypes` AS salarytype ON salarytype.id = job.salaryduration
            WHERE {$open} AND job.id <> %d AND (job.jobcategory = %d OR job.jobtype = %d OR {$samecity})
            ORDER BY (job.jobcategory = %d) DESC, (job.jobtype = %d) DESC, job.is_urgent DESC, job.created DESC, job.id DESC
            LIMIT 4", $wpjobportal_id, $cat, $type, $wpjobportal_id, $cat, $type);
        wpjobportal::$_data['similarjobs'] = (array) $db->get_results($query);
        if ($cat > 0) {
            wpjobportal::$_data['similarjobs_category_total'] = (int) $db->get_var($db->prepare("SELECT COUNT(job.id) FROM `{$p}jobs` AS job WHERE {$open} AND job.jobcategory = %d", $cat));
        }
    }

}
?>
