<?php
//deleteUserPhoto
if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALJobseekerModel {

    function getConfigurationForControlPanel() {
        // configuration for layout
        $wpjobportal_config =  wpjobportal::$_config->getConfigByFor('jscontrolpanel');
        $wpjobportal_config['show_applied_resume_status'] = wpjobportal::$_config->getConfigurationByConfigName('show_applied_resume_status');
        wpjobportal::$_data['configs'] = $wpjobportal_config;
    }

    function getMessagekey(){
        $wpjobportal_key = 'jobseeker';if(wpjobportal::$_common->wpjp_isadmin()){$wpjobportal_key = 'admin_'.$wpjobportal_key;}return $wpjobportal_key;
    }

    function getResumeStatusByUid($wpjobportal_uid) {
        if (!is_numeric($wpjobportal_uid))
            return false;
        $query = "SELECT jobapply.action_status, job.title, job.city ,resume.application_title, resume.photo,job.id AS jobid
                    , resume.email_address,jobcat.cat_title,resume.id,jobapply.apply_date As jobapply,company.id AS companyid,company.logofilename AS companylogo
                    FROM " . wpjobportal::$_db->prefix . "wj_portal_resume AS resume
                    JOIN " . wpjobportal::$_db->prefix . "wj_portal_jobapply AS jobapply ON jobapply.cvid = resume.id
                    JOIN " . wpjobportal::$_db->prefix . "wj_portal_jobs AS job ON job.id = jobapply.jobid
                    ".wpjobportal::$_company_job_table_join." JOIN " . wpjobportal::$_db->prefix . "wj_portal_companies AS company ON company.id = job.companyid
                    LEFT JOIN " . wpjobportal::$_db->prefix . "wj_portal_categories AS jobcat ON jobcat.id = resume.job_category
                    WHERE resume.uid = " . (int) ($wpjobportal_uid)." GROUP BY jobapply.id LIMIT 0,5";

        wpjobportal::$_data[0]['resume'] = wpjobportaldb::get_results($query);

        $query = "SELECT resume.id as resumeid ,count(*) as resumeno
                    FROM " . wpjobportal::$_db->prefix . "wj_portal_resume AS resume
                    WHERE `uid`=" . (int) ($wpjobportal_uid)." AND (resume.quick_apply IS NULL OR resume.quick_apply <> 1)
                    GROUP BY resume.id  ORDER BY resume.id ASC LIMIT 0,1 ";// 2.9.4 (audit F2): quick apply copies are not the seeker's resumes// ASC to change to same resume shown in my resume listing in case of missing mutlti resume addon
        wpjobportal::$_data[0]['resume']['info'] = wpjobportaldb::get_results($query);
    }

    // tried using the above getResumeStatusByUid function
    //but setting data in "wpjobportal::$_data[0]['resume']" causes listings to break
    // listings have foreach on "wpjobportal::$_data[0]"
    function getResumeInfoForJobSeekerLeftMenu($wpjobportal_uid){
        if (!is_numeric($wpjobportal_uid))
            return false;
        $query = "SELECT resume.id as resumeid, resume.application_title as application_title
                    FROM " . wpjobportal::$_db->prefix . "wj_portal_resume AS resume
                    WHERE `uid`='".esc_sql($wpjobportal_uid)."' AND (resume.quick_apply IS NULL OR resume.quick_apply <> 1)
                    ORDER BY resume.id ASC ";// 2.9.4 (audit F2): skip quick apply copies
        wpjobportal::$wpjobportal_data['resume_info_menu'] = wpjobportaldb::get_row($query);
     }

    function getLatestJobs() {
        $query = "SELECT DISTINCT job.id AS jobid,job.tags AS jobtags,job.title,job.created,job.city,job.currency,
        CONCAT(job.alias,'-',job.id) AS jobaliasid,job.noofjobs,job.endfeatureddate,
        job.isfeaturedjob,job.status,job.startpublishing,job.stoppublishing,cat.cat_title,company.id AS companyid,company.name AS companyname,company.logofilename, jobtype.title AS jobtypetitle,job.id AS id,
        job.params,CONCAT(company.alias,'-',company.id) AS companyaliasid,LOWER(jobtype.title) AS jobtypetit,
        job.salarymax,job.salarymin,job.salarytype,job.description,srtype.title AS srangetypetitle,jobtype.color AS jobtypecolor,job.is_urgent
        FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
        ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = job.jobcategory
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS srtype ON srtype.id = job.salaryduration
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobcities` AS jobcity ON jobcity.jobid = job.id
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = jobcity.cityid
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_states` AS state ON state.countryid = city.countryid
        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_countries` AS country ON country.id = city.countryid
        WHERE job.status = 1 AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE()
                    ORDER BY job.created DESC
                    LIMIT 0,4";
        $wpjobportal_data = wpjobportaldb::get_results($query);
        foreach ($wpjobportal_data as $wpjobportal_job) {
            $wpjobportal_job->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($wpjobportal_job->city);
        }
        wpjobportal::$_data['latestjobs'] = $wpjobportal_data;
        wpjobportal::$wpjobportal_data['fields'] = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldsOrderingforForm(2);
        wpjobportal::$_data['config'] = wpjobportal::$_config->getConfigByFor('job');
    }

    function getJobsAppliedRecently($wpjobportal_uid){
        if (!is_numeric($wpjobportal_uid))
            return false;
        $query = "SELECT job.id AS jobid,job.city,job.title,job.noofjobs,CONCAT(job.alias,'-',job.id) AS jobaliasid ,CONCAT(company.alias,'-',companyid) AS companyaliasid, job.serverid,
                 jobapply.action_status AS resumestatus,jobapply.apply_date,jobapply.status AS applystatus,job.currency,
                 company.id AS companyid, company.name AS companyname,company.logofilename,category.cat_title,
                 jobtype.title AS jobtypetitle, jobstatus.title AS jobstatustitle,resume.id AS resumeid,resume.salaryfixed as salary,resume.application_title,job.params,job.created,LOWER(jobtype.title) AS jobtype
                ,jobapply.id AS id,resume.first_name,resume.last_name,job.salarymin,job.salarymax,job.salarytype,
                                salaryrangetype.title AS srangetypetitle,job.endfeatureddate,job.isfeaturedjob,job.status,job.startpublishing,job.stoppublishing,jobtype.color AS jobtypecolor,jobapply.coverletterid,job.description
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
                 JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON job.id = jobapply.jobid
                 JOIN `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS resume ON resume.id = jobapply.cvid
                 ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS category ON category.id = job.jobcategory
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobstatus` AS jobstatus ON jobstatus.id = job.jobstatus
                 LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                 WHERE jobapply.uid = " . (int) ($wpjobportal_uid);
        $query.= " ORDER BY resume.id ";
        $query.=" LIMIT  0,4";
        $wpjobportal_results = wpjobportaldb::get_results($query);
        $wpjobportal_data = array();
        foreach ($wpjobportal_results AS $d) {
            $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
            if(in_array('coverletter', wpjobportal::$_active_addons)){
                $d->coverlettertitle = WPJOBPORTALincluder::getJSModel('coverletter')->getCoverLetterTitleFromID($d->coverletterid);
            }
            $wpjobportal_data[] = $d;
        }
        wpjobportal::$_data['appliedjobs'] = $wpjobportal_data;
        wpjobportal::$wpjobportal_data['fields'] = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldsOrderingforForm(2);
        wpjobportal::$_data['config'] = wpjobportal::$_config->getConfigByFor('job');
        return;
    }

    /**
     * The three counts the My Stats page shows a job seeker.
     *
     * Same queries the control panel uses, so the two screens cannot disagree.
     * The resume count keeps the Multi Resume cap for the same reason: a seeker
     * without that feature owns one usable resume however many rows exist.
     *
     * @param int $wpjobportal_uid WP Job Portal user id.
     * @return bool False when the id is not usable.
     */
    function getMyStats($wpjobportal_uid) {
        if (!is_numeric($wpjobportal_uid)) {
            return false;
        }

        $wpjobportal_stats = array(
            'totalresume' => 0,
            'totalcoverletter' => 0,
            'totalapplied' => 0,
        );

        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_resume` WHERE uid = " . (int) ($wpjobportal_uid) . " AND status = 1 AND (quick_apply IS NULL OR quick_apply <> 1)";// 2.9.4 (audit F2)
        $wpjobportal_stats['totalresume'] = (int) wpjobportal::$_db->get_var($query);
        if (!in_array('multiresume', wpjobportal::$_active_addons) && $wpjobportal_stats['totalresume'] > 1) {
            $wpjobportal_stats['totalresume'] = 1;
        }

        // Only counted where the feature exists. The table can survive an
        // uninstall, and reporting letters a seeker has no way to open would be
        // worse than reporting none.
        if (in_array('coverletter', wpjobportal::$_active_addons)) {
            $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_coverletters` WHERE uid = " . (int) ($wpjobportal_uid);
            $wpjobportal_stats['totalcoverletter'] = (int) wpjobportal::$_db->get_var($query);
        }

        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE status = 1 AND uid = " . (int) ($wpjobportal_uid);
        $wpjobportal_stats['totalapplied'] = (int) wpjobportal::$_db->get_var($query);

        wpjobportal::$_data[0] = $wpjobportal_stats;

        return true;
    }

    function getUserinfo($wpjobportal_uid){
        if (!is_numeric($wpjobportal_uid))
            return false;
        $query = "SELECT * FROM `".wpjobportal::$_db->prefix."wj_portal_users` as users
        WHERE `id`=" . (int) ($wpjobportal_uid);
        $wpjobportal_data = wpjobportaldb::get_results($query);
        wpjobportal::$_data['userprofile'] = $wpjobportal_data;
         $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs`";
        wpjobportal::$_data['totaljobs'] = wpjobportal::$_db->get_var($query);
        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_companies`";
        wpjobportal::$_data['totalcompanies'] = wpjobportal::$_db->get_var($query);
        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_resume` where uid = " . (int) ($wpjobportal_uid)." AND status = 1 AND (quick_apply IS NULL OR quick_apply <> 1)";// 2.9.4 (audit F2)
        wpjobportal::$_data['totalresume'] = wpjobportal::$_db->get_var($query);
        if(!in_array('multiresume', wpjobportal::$_active_addons) && wpjobportal::$_data['totalresume'] > 1){
            wpjobportal::$_data['totalresume'] = 1;
        }
        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` where status = 1 and uid=" . (int) ($wpjobportal_uid);
        wpjobportal::$_data['totaljobapply'] = wpjobportal::$_db->get_var($query);
        if(in_array('shortlist', wpjobportal::$_active_addons)){
            // modified the below code to make sure that the jobs that are shown on shortlisted job listing are counted for dashboard stat
            $query23 = "SELECT COUNT(shortlist.id)
                            FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobshortlist` AS shortlist
                            JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON  job.id = shortlist.jobid
                            WHERE shortlist.status = 1  AND shortlist.uid =" . (int) ($wpjobportal_uid)."
                            AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE()";
            wpjobportal::$_data['totalshorlistjob'] = wpjobportal::$_db->get_var($query23);
        }
        $wpjobportal_curdate = gmdate('Y-m-d');
        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` WHERE startpublishing < DATE_ADD('".esc_sql($wpjobportal_curdate)."', INTERVAL 1 DAY) AND stoppublishing >= '".esc_sql($wpjobportal_curdate)."' AND status = 1";
        wpjobportal::$_data['totalactivejobs'] = wpjobportal::$_db->get_var($query);
        $wpjobportal_newindays = wpjobportal::$_config->getConfigurationByConfigName('newdays');
        if ($wpjobportal_newindays == 0) {
            $wpjobportal_newindays = 7;
        }
        $time = strtotime($wpjobportal_curdate . ' -' . $wpjobportal_newindays . ' days');
        $lastdate = gmdate("Y-m-d", $time);
        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` WHERE DATE(created) >= DATE('".esc_sql($lastdate)."') AND DATE(created) <= DATE('".esc_sql($wpjobportal_curdate)."')";
        wpjobportal::$_data['totalnewjobs'] = wpjobportal::$_db->get_var($query);
        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_companies` WHERE DATE(created) >= DATE('".esc_sql($lastdate)."') AND DATE(created) <= DATE('".esc_sql($wpjobportal_curdate)."')";
        wpjobportal::$_data['totalnewcompanies'] = wpjobportal::$_db->get_var($query);
        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_resume` WHERE DATE(created) >= DATE('".esc_sql($lastdate)."') AND DATE(created) <= DATE('".esc_sql($wpjobportal_curdate)."')";
        wpjobportal::$_data['totalnewresume'] = wpjobportal::$_db->get_var($query);
        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE DATE(apply_date) >= DATE('".esc_sql($lastdate)."') AND DATE(apply_date) <= DATE('".esc_sql($wpjobportal_curdate)."')";
        wpjobportal::$_data['totalnewjobapply'] = wpjobportal::$_db->get_var($query);

    }

    function getJobsekerResumeTitle($wpjobportal_uid){
        if(!is_numeric($wpjobportal_uid))
            return false;
        $query="SELECT application_title as tite FROM `".wpjobportal::$_db->prefix."wj_portal_resume`
        WHERE `uid`=" . (int) ($wpjobportal_uid)." AND (quick_apply IS NULL OR quick_apply <> 1) ORDER BY ID DESC LIMIT 0,1";// 2.9.4 (audit F2): the newest quick apply copy has no title
        $wpjobportal_data=wpjobportaldb::get_var($query);
        wpjobportal::$_data['application_title'] = $wpjobportal_data;
    }

    function getGraphDataNew($wpjobportal_uid=''){

        $query = "SELECT * FROM `".wpjobportal::$_db->prefix."wj_portal_jobtypes`
         WHERE `id`>0 LIMIT 0,3";
         $wpjobportal_data = wpjobportaldb::get_results($query);
         wpjobportal::$_data['jobtype'] = $wpjobportal_data;
         $wpjobportal_html = "['" . esc_html(__('Dates', 'wp-job-portal')) . "'";
          foreach (wpjobportal::$_data['jobtype'] as $wpjobportal_key ) {
            // 2.9.3: a JS string, not text in quotes: a job type named "Driver's job" broke the chart's script
            $wpjobportal_html .= "," . wp_json_encode((string) wpjobportal::wpjobportal_getVariableValue($wpjobportal_key->title), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            $wpjobportal_jobtype[] = $wpjobportal_key->id;
        }
        $query = "SELECT count(job.id) AS job,MONTH(job.created) AS MONTH, YEAR(job.created) AS YEAR ,type.id AS jobtype
                    FROM `".wpjobportal::$_db->prefix."wj_portal_jobs` AS job
                    RIGHT JOIN `".wpjobportal::$_db->prefix."wj_portal_jobtypes` AS type ON job.jobtype=type.id  ";
        $query .= " GROUP by MONTH(job.created),YEAR(job.created),type.id
                    ORDER BY YEAR(job.created),MONTH(job.created) ASC";
        $wpjobportal_result = wpjobportaldb::get_results($query);
        wpjobportal::$_data['jobseeker_info']['title'] = $wpjobportal_result;
        $wpjobportal_prev_workstations = '';
        foreach (wpjobportal::$_data['jobseeker_info']['title'] as $parent) {
            $crm_workstations = $parent->jobtype;
            if (($crm_workstations !='') && ($crm_workstations != $wpjobportal_prev_workstations)){
                $wpjobportal_prev_workstations = $crm_workstations;
               $crm_workstations;
            }
            // php 8 issue md_strlen function
            if($parent->MONTH != ''){
                if(wpjobportalphplib::wpJP_strlen($parent->MONTH) <= 1){
                    $parent->MONTH='0'.$parent->MONTH;
                }
            }
            wpjobportal::$_data['datachart'][$crm_workstations][$parent->YEAR][$parent->MONTH]=$parent->job;
        }
        $wpjobportal_html.="]";
         wpjobportal::$_data['stack_chart_horizontal']['title'] = $wpjobportal_html;
         wpjobportal::$_data['stack_chart_horizontal']['data']='';
         ///////*****TO Show All Month Till Last Month ****////////
         for ($wpjobportal_i=0; $wpjobportal_i<=11; $wpjobportal_i++) {
            $Date = gmdate('Y-m', strtotime("-$wpjobportal_i month"));
            $Time = wpjobportalphplib::wpJP_explode('-',$Date);
            $Month = $Time[1];
            $Year = $Time[0];
            $wpjobportal_dateObj = DateTime::createFromFormat('!m', $Month);
            $wpjobportal_monthName = $wpjobportal_dateObj->format('M');
             $MonthName=$wpjobportal_monthName.'-'.wpjobportalphplib::wpJP_substr($Year,-2);
            /////******Passing Data To Graph*********//////////
            $FullTime = wpjobportal::$_data['jobtype'][0]->id;
            $PartTime = wpjobportal::$_data['jobtype'][1]->id;
            $wpjobportal_internship = wpjobportal::$_data['jobtype'][2]->id;
            wpjobportal::$_data['stack_chart_horizontal']['data'] .= "['" . $MonthName . "',";
            $FullTimeData = isset(wpjobportal::$_data['datachart'][$FullTime][$Year][$Month]) ? wpjobportal::$_data['datachart'][$FullTime][$Year][$Month] : 0;
            $ParTimeData = isset(wpjobportal::$_data['datachart'][$PartTime][$Year][$Month]) ? wpjobportal::$_data['datachart'][$PartTime][$Year][$Month] : 0;
            $wpjobportal_internshipData = isset(wpjobportal::$_data['datachart'][$wpjobportal_internship][$Year][$Month]) ? wpjobportal::$_data['datachart'][$wpjobportal_internship][$Year][$Month] : 0;
            wpjobportal::$_data['stack_chart_horizontal']['data'] .=  $FullTimeData.",".$ParTimeData.",".$wpjobportal_internshipData."]";
            if($wpjobportal_i!=12){
             wpjobportal::$_data['stack_chart_horizontal']['data'] .= ',';
            }
        }
        return ;
    }

    function handleShortCodeOptions(){
        //handle attirbute for hide profile section on dashboard
        $wpjobportal_hide_profile_section = WPJOBPORTALrequest::getVar('hide_profile_section', 'shortcode_option', false);
        if($wpjobportal_hide_profile_section && $wpjobportal_hide_profile_section != ''){
            wpjobportal::$_data['shortcode_option_hide_profile_section'] = 1;
        }

        //handle attirbute for hide profile section on dashboard
        $wpjobportal_hide_graph = WPJOBPORTALrequest::getVar('hide_graph', 'shortcode_option', false);
        if($wpjobportal_hide_graph && $wpjobportal_hide_graph != ''){
            wpjobportal::$_data['shortcode_option_hide_graph'] = 1;
        }

        //handle attirbute for hide profile section on dashboard
        $wpjobportal_hide_newest_jobs = WPJOBPORTALrequest::getVar('hide_newest_jobs', 'shortcode_option', false);
        if($wpjobportal_hide_newest_jobs && $wpjobportal_hide_newest_jobs != ''){
            wpjobportal::$_data['shortcode_option_hide_newest_jobs'] = 1;
        }

        //handle attirbute for hide profile section on dashboard
        $wpjobportal_hide_job_applies = WPJOBPORTALrequest::getVar('hide_job_applies', 'shortcode_option', false);
        if($wpjobportal_hide_job_applies && $wpjobportal_hide_job_applies != ''){
            wpjobportal::$_data['shortcode_option_hide_job_applies'] = 1;
        }

        //handle attirbute for hide profile section on dashboard
        $wpjobportal_hide_stat_boxes = WPJOBPORTALrequest::getVar('hide_stat_boxes', 'shortcode_option', false);
        if($wpjobportal_hide_stat_boxes && $wpjobportal_hide_stat_boxes != ''){
            wpjobportal::$_data['shortcode_option_hide_stat_boxes'] = 1;
        }

        //handle attirbute for hide profile section on dashboard
        $wpjobportal_hide_invoices = WPJOBPORTALrequest::getVar('hide_invoices', 'shortcode_option', false);
        if($wpjobportal_hide_invoices && $wpjobportal_hide_invoices != ''){
            wpjobportal::$_data['shortcode_option_hide_invoices'] = 1;
        }

    }

    function getJobSeekerResumeData(){
        $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();

        if(!is_numeric($wpjobportal_uid)){
            return false;
        }




        $query = "SELECT SUM(resume.hits) FROM `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS resume
                    WHERE resume.uid = " . (int) ($wpjobportal_uid)." AND (resume.quick_apply IS NULL OR resume.quick_apply <> 1) ";
        $wpjobportal_total_hits = wpjobportal::$_db->get_var($query);

        $query = "SELECT resume.id,resume.first_name,resume.last_name,resume.application_title as applicationtitle,CONCAT(resume.alias,'-',resume.id) resumealiasid,resume.email_address,category.cat_title,resume.created,jobtype.title AS jobtypetitle,resume.photo,resume.salaryfixed as salary,
                resume.isfeaturedresume,resume.status,city.name AS cityname,state.name AS statename,country.name AS countryname,resume.id as resumeid,resume.endfeatureddate,resume.params,resume.last_modified,LOWER(jobtype.title) AS jobtypetit,jobtype.color as jobtypecolor,resume.skills
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS resume
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS category ON category.id = resume.job_category
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = resume.jobtype
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON city.id = (SELECT address_city FROM `" . wpjobportal::$_db->prefix . "wj_portal_resumeaddresses` WHERE resumeid = resume.id LIMIT 1)
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_states` AS state ON state.id = city.stateid
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_countries` AS country ON country.id = city.countryid
                WHERE resume.uid = " . (int) ($wpjobportal_uid)." AND (resume.quick_apply IS NULL OR resume.quick_apply <> 1) ";
        if(in_array('multiresume', wpjobportal::$_active_addons)){
            $query.= " ORDER BY resume.created DESC LIMIT 10 "; // fetching upto 20 resumes at the moment. but will only show 5 most uncomplete onse
        }else{
            $query.=" ORDER BY resume.id ASC LIMIT 0,1 ";
        }
        $wpjobportal_results = wpjobportal::$_db->get_results($query);
        $wpjobportal_resume_array = [];

        //collect resumes with percentage less than 100
        foreach ($wpjobportal_results as $wpjobportal_resume) {
            $wpjobportal_resumestatus = WPJOBPORTALincluder::getJSModel('resume')->getResumePercentage($wpjobportal_resume->id);
            $wpjobportal_percentage = $wpjobportal_resumestatus['percentage'];

            if ($wpjobportal_percentage < 100) {
                $wpjobportal_resume->resumestatus = $wpjobportal_resumestatus;
                $wpjobportal_resume->percentage = $wpjobportal_percentage;
                $wpjobportal_resume_array[] = $wpjobportal_resume;
            }
        }

        //sort by percentage descending (simplified)
        usort($wpjobportal_resume_array, fn($a, $b) => $b->percentage <=> $a->percentage);

        //keep only top 5 from array
        $wpjobportal_resume_array = array_slice($wpjobportal_resume_array, 0, 3);

        wpjobportal::$_data['jobseeker_data']['hits'] = $wpjobportal_total_hits;
        wpjobportal::$_data['jobseeker_data']['resumes'] = $wpjobportal_resume_array;
        // W-4: the widget lists only unfinished resumes, so it must know "none unfinished" from "none at all"
        wpjobportal::$_data['jobseeker_data']['has_resume'] = !empty($wpjobportal_results);

    }

    /**
     * 2.9.3 Job Seeker Dashboard, board 6a (owner yes, 4 Dec 2026): the numbers the new dashboard shows that the old
     * one did not have. Read-only, always scoped to this seeker. Uses the data the controller already loaded
     * (latestjobs, jobtype/datachart, jobseeker_data) where it can.
     *
     * @param int $wpjobportal_uid portal user id
     * @return array
     */
    function getDashboardOverview($wpjobportal_uid) {
        $out = array('apps' => array(), 'apps_total' => 0, 'apps_hired' => 0, 'apps_waiting' => 0, 'interviewing' => array(), 'offers' => array(), 'new_jobs' => array(),
            'newest' => array(), 'types' => array(), 'months' => array(), 'resume' => null, 'resume_pct' => null, 'resume_missing' => array(), 'match_on' => false);
        $wpjobportal_uid = (int) $wpjobportal_uid;
        if ($wpjobportal_uid < 1) {
            // 2.9.4 visitor dashboard (Elegant): only the public parts - the newest jobs and new jobs by month.
            foreach ((isset(wpjobportal::$_data['latestjobs']) ? (array) wpjobportal::$_data['latestjobs'] : array()) as $j) {
                $j->dash_applied = false;
                $out['newest'][] = $j;
            }
            $this->fillDashboardMonths($out);
            return $out;
        }
        $db = wpjobportal::$_db;
        $p = $db->prefix . 'wj_portal_';
        $hasStatus = class_exists('WPJOBPORTAL_Application_Status');

        // Applications: all of this seeker's (withdrawn ones too, as My Applied Jobs lists them), newest first.
        $out['apps_total'] = (int) $db->get_var($db->prepare("SELECT COUNT(id) FROM `{$p}jobapply` WHERE uid = %d", $wpjobportal_uid));
        $rows = (array) $db->get_results($db->prepare(
            "SELECT ja.id AS applyid, ja.apply_date, ja.action_status, ja.status AS applystatus, job.id AS jobid, job.title AS jobtitle, job.is_urgent,
                CONCAT(job.alias, '-', job.id) AS jobaliasid, company.id AS companyid, company.name AS companyname, company.logofilename
             FROM `{$p}jobapply` AS ja
             JOIN `{$p}jobs` AS job ON job.id = ja.jobid
             LEFT JOIN `{$p}companies` AS company ON company.id = job.companyid
             WHERE ja.uid = %d ORDER BY ja.apply_date DESC, ja.id DESC LIMIT 200", $wpjobportal_uid));
        foreach ($rows as $i => $r) {
            $withdrawn = $hasStatus && (int) $r->applystatus === WPJOBPORTAL_Application_Status::APPLY_WITHDRAWN;
            $key = $withdrawn ? 'withdrawn' : ($hasStatus ? WPJOBPORTAL_Application_Status::public_key($r->action_status, WPJOBPORTAL_Application_Status::stage_slug((int) $r->applyid)) : 'submitted');
            $r->stagekey = $key;
            if ($withdrawn) {
                $r->stage = __('Withdrawn', 'wp-job-portal');
            } else {
                $labels = $hasStatus ? WPJOBPORTAL_Application_Status::public_labels() : array();
                $r->stage = isset($labels[$key]) ? $labels[$key] : __('Submitted', 'wp-job-portal');
            }
            $r->applied = $r->apply_date ? date_i18n(wpjobportal::wpjobportal_dateFormat(), strtotime($r->apply_date)) : '';
            if ($key === 'interviewing') {
                $out['interviewing'][] = $r;
            } elseif ($key === 'offer') {
                $out['offers'][] = $r;
            } elseif ($key === 'hired') {
                $out['apps_hired']++; // 2.9.4 (owner, 9 Dec 2026): the Applied Jobs tile no longer says "Waiting for replies" after a hire
            } elseif ($key === 'submitted' || $key === 'review') {
                $out['apps_waiting']++;
            }
            if ($i < 5) {
                $out['apps'][] = $r;
            }
        }

        // New jobs in the site's "new" window (the same count as the old Newest Jobs box).
        $days = (int) wpjobportal::$_config->getConfigurationByConfigName('newdays');
        if ($days < 1) {
            $days = 7;
        }
        $out['new_jobs'] = (array) $db->get_results($db->prepare(
            "SELECT id, title FROM `{$p}jobs` WHERE status = 1 AND DATE(created) >= DATE(%s)
                AND startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND stoppublishing >= CURDATE() ORDER BY created DESC LIMIT 20",
            gmdate('Y-m-d', strtotime(gmdate('Y-m-d') . ' -' . $days . ' days'))));

        // Newest jobs (the old block's list) + whether this seeker already applied.
        $newest = isset(wpjobportal::$_data['latestjobs']) ? (array) wpjobportal::$_data['latestjobs'] : array();
        $applied = array();
        foreach ($rows as $r) {
            $applied[(int) $r->jobid] = true;
        }
        foreach ($newest as $j) {
            $j->dash_applied = isset($applied[(int) $j->jobid]);
            $out['newest'][] = $j;
        }
        // Match label (Smart Matching, when the job list shows it too). The scorer needs columns the newest-jobs query
        // does not load, so score copies with them added, then keep the newest-first order.
        $out['match_on'] = false;
        if (!empty($out['newest']) && in_array('smartmatching', wpjobportal::$_active_addons)
            && !empty(wpjobportal::$_config->getConfigurationByConfigName('show_match_score_job_list'))) {
            $ids = array_map('intval', wp_list_pluck($out['newest'], 'jobid'));
            $extra = array();
            foreach ((array) $db->get_results("SELECT id, jobcategory, jobtype, careerlevel, experience, tags FROM `{$p}jobs` WHERE id IN (" . implode(',', $ids) . ")") as $x) {
                $extra[(int) $x->id] = $x;
            }
            $copies = array();
            foreach ($out['newest'] as $j) {
                $c = clone $j;
                if (isset($extra[(int) $j->jobid])) {
                    foreach (array('jobcategory', 'jobtype', 'careerlevel', 'experience', 'tags') as $f) {
                        $c->$f = $extra[(int) $j->jobid]->$f;
                    }
                }
                $copies[] = $c;
            }
            $scores = array();
            foreach ((array) WPJOBPORTALincluder::getJSModel('smartmatching')->assignScoreToJobs($copies) as $c) {
                if (isset($c->match_score)) {
                    $scores[(int) $c->jobid] = (int) round($c->match_score);
                }
            }
            if (!empty($scores)) {
                $out['match_on'] = true;
                foreach ($out['newest'] as $j) {
                    $j->dash_match = isset($scores[(int) $j->jobid]) ? $scores[(int) $j->jobid] : null;
                }
            }
        }
        // Saved (shortlisted) already?
        if (!empty($out['newest']) && in_array('shortlist', wpjobportal::$_active_addons)) {
            $ids = array_map('intval', wp_list_pluck($out['newest'], 'jobid'));
            $saved = array_map('intval', (array) $db->get_col($db->prepare("SELECT jobid FROM `{$p}jobshortlist` WHERE uid = %d AND jobid IN (" . implode(',', $ids) . ")", $wpjobportal_uid)));
            foreach ($out['newest'] as $j) {
                $j->dash_saved = in_array((int) $j->jobid, $saved, true);
            }
        }

        $this->fillDashboardMonths($out);

        // Profile Status: the least complete resume when one is unfinished (the old Resume Status), else the first resume.
        $res = $db->get_row($db->prepare(
            "SELECT id, application_title, CONCAT(alias, '-', id) AS aliasid FROM `{$p}resume`
             WHERE uid = %d AND (quick_apply IS NULL OR quick_apply <> 1) ORDER BY id ASC LIMIT 1", $wpjobportal_uid));
        if (!empty(wpjobportal::$_data['jobseeker_data']['resumes'])) {
            $u = wpjobportal::$_data['jobseeker_data']['resumes'][count(wpjobportal::$_data['jobseeker_data']['resumes']) - 1];
            $res = (object) array('id' => (int) $u->id, 'application_title' => $u->applicationtitle, 'aliasid' => $u->resumealiasid);
            $out['resume_pct'] = (int) round((float) $u->percentage);
            if (!empty($u->resumestatus) && is_array($u->resumestatus)) {
                foreach ($u->resumestatus as $sec) { // getResumePercentage(): one row per section + 'percentage'
                    if (is_array($sec) && empty($sec['status']) && !empty($sec['name'])) {
                        $out['resume_missing'][] = $sec['name'];
                    }
                }
            }
        } elseif ($res) {
            $out['resume_pct'] = 100;
        }
        $out['resume'] = $res ? $res : null;

        // Nova theme: applications per step (Applied, Viewed, Shortlisted, Interview, Decision); withdrawn ones are left out.
        $out['apps_steps'] = array('applied' => 0, 'viewed' => 0, 'shortlisted' => 0, 'interview' => 0, 'decision' => 0);
        foreach ($rows as $r) {
            if ($r->stagekey === 'withdrawn') {
                continue;
            }
            if ($hasStatus && (int) $r->action_status === WPJOBPORTAL_Application_Status::SHORTLISTED) {
                $out['apps_steps']['shortlisted']++;
            } elseif ($r->stagekey === 'submitted') {
                $out['apps_steps']['applied']++;
            } elseif ($r->stagekey === 'review') {
                $out['apps_steps']['viewed']++;
            } elseif ($r->stagekey === 'interviewing') {
                $out['apps_steps']['interview']++;
            } else {
                $out['apps_steps']['decision']++;
            }
        }
        // Nova theme: the resume card (status, views, last change, category).
        $out['resume_info'] = null;
        if ($res) {
            $out['resume_info'] = $db->get_row($db->prepare(
                "SELECT r.status, r.hits, r.created, r.last_modified, r.first_name, r.last_name, c.cat_title AS category FROM `{$p}resume` AS r
                 LEFT JOIN `{$p}categories` AS c ON c.id = r.job_category WHERE r.id = %d AND r.uid = %d", (int) $res->id, $wpjobportal_uid));
            if ($out['resume_info']) {
                $out['resume_info']->category = wpjobportal::wpjobportal_getVariableValue((string) $out['resume_info']->category);
            }
        }

        $this->fillDashboardExplore($out, $wpjobportal_uid);
        return $out;
    }

    /**
     * Job Portal Nova theme dashboard (owner yes, 21 Dec 2026): "Explore all jobs" and "Hiring in your field".
     * Open jobs only, by the same rule as new_jobs above (published, started, not stopped).
     *
     * $out['explore'] = array('total' => n, 'workplace' => array(1 => n, 2 => n, 3 => n), 'cities' => array(array('id','name','count'), ...))
     * $out['hiring']  = array(array('id','name','aliasid','logofilename','count'), ...) - companies with open jobs in this
     *                   seeker's resume category (the first resume's), most open jobs first.
     *
     * @param array $out getDashboardOverview() result, by reference
     * @param int   $wpjobportal_uid portal user id
     */
    private function fillDashboardExplore(&$out, $wpjobportal_uid) {
        $db = wpjobportal::$_db;
        $p = $db->prefix . 'wj_portal_';
        $open = "job.status = 1 AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE()";
        $out['explore'] = array('total' => 0, 'workplace' => array(), 'cities' => array());
        $out['hiring'] = array();
        $out['hiring_total'] = 0;
        $out['field'] = array('id' => 0, 'title' => '', 'total' => 0, 'jobs' => array());
        $out['tools'] = array('alerts' => 0, 'coverletters' => 0, 'savedsearches' => 0);

        $out['explore']['total'] = (int) $db->get_var("SELECT COUNT(job.id) FROM `{$p}jobs` AS job WHERE {$open}");
        foreach ((array) $db->get_results("SELECT job.workplace_type AS wt, COUNT(job.id) AS n FROM `{$p}jobs` AS job
                WHERE {$open} AND job.workplace_type IN (1, 2, 3) GROUP BY job.workplace_type") as $r) {
            $out['explore']['workplace'][(int) $r->wt] = (int) $r->n;
        }
        foreach ((array) $db->get_results("SELECT city.id, city.name, COUNT(DISTINCT job.id) AS n FROM `{$p}jobs` AS job
                JOIN `{$p}jobcities` AS jc ON jc.jobid = job.id
                JOIN `{$p}cities` AS city ON city.id = jc.cityid
                WHERE {$open} GROUP BY city.id, city.name ORDER BY n DESC, city.name ASC LIMIT 8") as $r) {
            $out['explore']['cities'][] = array('id' => (int) $r->id, 'name' => wpjobportal::wpjobportal_getVariableValue($r->name), 'count' => (int) $r->n);
        }

        $out['hiring_total'] = (int) $db->get_var("SELECT COUNT(DISTINCT job.companyid) FROM `{$p}jobs` AS job
                JOIN `{$p}companies` AS company ON company.id = job.companyid WHERE {$open} AND company.status = 1");

        $wpjobportal_uid = (int) $wpjobportal_uid;
        if ($wpjobportal_uid < 1) {
            return;
        }
        $out['tools']['alerts'] = (int) $db->get_var($db->prepare("SELECT COUNT(id) FROM `{$p}jobalertsetting` WHERE uid = %d", $wpjobportal_uid));
        if (in_array('coverletter', wpjobportal::$_active_addons)) { // Pro creates this table
            $out['tools']['coverletters'] = (int) $db->get_var($db->prepare("SELECT COUNT(id) FROM `{$p}coverletters` WHERE uid = %d", $wpjobportal_uid));
        }
        $out['tools']['savedsearches'] = (int) $db->get_var($db->prepare("SELECT COUNT(id) FROM `{$p}jobsearches` WHERE uid = %d", $wpjobportal_uid));
        $cat = (int) $db->get_var($db->prepare("SELECT job_category FROM `{$p}resume`
                WHERE uid = %d AND (quick_apply IS NULL OR quick_apply <> 1) ORDER BY id ASC LIMIT 1", $wpjobportal_uid));
        if ($cat < 1) {
            return;
        }
        // "Jobs for you": open jobs in the resume's category, newest first.
        $out['field']['id'] = $cat;
        $out['field']['title'] = wpjobportal::wpjobportal_getVariableValue((string) $db->get_var($db->prepare("SELECT cat_title FROM `{$p}categories` WHERE id = %d", $cat)));
        $out['field']['total'] = (int) $db->get_var($db->prepare("SELECT COUNT(job.id) FROM `{$p}jobs` AS job WHERE {$open} AND job.jobcategory = %d", $cat));
        $jobs = (array) $db->get_results($db->prepare("SELECT job.id AS jobid, job.title, CONCAT(job.alias, '-', job.id) AS jobaliasid, job.created, job.is_urgent,
                    job.workplace_type, job.salarytype, job.salarymin, job.salarymax, job.currency, srt.title AS salaryduration, jt.title AS jobtypetitle,
                    company.id AS companyid, company.name AS companyname, company.logofilename,
                    (SELECT city.name FROM `{$p}jobcities` AS jc JOIN `{$p}cities` AS city ON city.id = jc.cityid WHERE jc.jobid = job.id ORDER BY jc.id LIMIT 1) AS cityname
                FROM `{$p}jobs` AS job
                LEFT JOIN `{$p}companies` AS company ON company.id = job.companyid
                LEFT JOIN `{$p}jobtypes` AS jt ON jt.id = job.jobtype
                LEFT JOIN `{$p}salaryrangetypes` AS srt ON srt.id = job.salaryduration
                WHERE {$open} AND job.jobcategory = %d ORDER BY job.is_urgent DESC, job.created DESC, job.id DESC LIMIT 3", $cat));
        $applied = array();
        foreach ((array) $db->get_col($db->prepare("SELECT jobid FROM `{$p}jobapply` WHERE uid = %d", $wpjobportal_uid)) as $jid) {
            $applied[(int) $jid] = true;
        }
        foreach ($jobs as $j) {
            $j->salary = (string) wpjobportal::$_common->getSalaryRangeView($j->salarytype, $j->salarymin, $j->salarymax, $j->currency);
            $j->salaryduration = wpjobportal::wpjobportal_getVariableValue((string) $j->salaryduration);
            $j->jobtypetitle = wpjobportal::wpjobportal_getVariableValue((string) $j->jobtypetitle);
            $j->cityname = wpjobportal::wpjobportal_getVariableValue((string) $j->cityname);
            $j->dash_applied = isset($applied[(int) $j->jobid]);
            $out['field']['jobs'][] = $j;
        }
        foreach ((array) $db->get_results($db->prepare("SELECT company.id, company.name, CONCAT(company.alias, '-', company.id) AS aliasid,
                    company.logofilename, ccity.name AS cityname, cstate.name AS statename, COUNT(job.id) AS n
                FROM `{$p}jobs` AS job JOIN `{$p}companies` AS company ON company.id = job.companyid
                LEFT JOIN `{$p}cities` AS ccity ON ccity.id = company.city
                LEFT JOIN `{$p}states` AS cstate ON cstate.id = ccity.stateid
                WHERE {$open} AND company.status = 1 AND job.jobcategory = %d
                GROUP BY company.id, company.name, company.alias, company.logofilename, ccity.name, cstate.name ORDER BY n DESC, company.name ASC LIMIT 4", $cat)) as $r) {
            $out['hiring'][] = array('id' => (int) $r->id, 'name' => $r->name, 'aliasid' => $r->aliasid, 'logofilename' => $r->logofilename,
                'location' => implode(', ', array_filter(array(wpjobportal::wpjobportal_getVariableValue((string) $r->cityname), wpjobportal::wpjobportal_getVariableValue((string) $r->statename)))),
                'count' => (int) $r->n);
        }
    }


    /**
     * Six months of new jobs by type (the old "Jobs By Types" chart's numbers) into $out['types'] and $out['months'].
     * Shared by the job seeker dashboard and the 2.9.4 visitor dashboard.
     *
     * @param array $out getDashboardOverview() result, by reference
     */
    private function fillDashboardMonths(&$out) {
        // Six months of new jobs by type (the old "Jobs By Types" chart's numbers, getGraphDataNew).
        $types = isset(wpjobportal::$_data['jobtype']) ? array_slice((array) wpjobportal::$_data['jobtype'], 0, 3) : array();
        foreach ($types as $t) {
            $out['types'][] = array('id' => (int) $t->id, 'title' => wpjobportal::wpjobportal_getVariableValue($t->title));
        }
        for ($i = 5; $i >= 0; $i--) {
            $ts = strtotime(wp_date('Y-m-01') . " -{$i} month");
            $y = gmdate('Y', $ts);
            $m = gmdate('m', $ts);
            $vals = array();
            foreach ($out['types'] as $t) {
                $vals[] = isset(wpjobportal::$_data['datachart'][$t['id']][$y][$m]) ? (int) wpjobportal::$_data['datachart'][$t['id']][$y][$m] : 0;
            }
            $out['months'][] = array('label' => date_i18n('M', $ts) . '-' . gmdate('y', $ts), 'values' => $vals, 'total' => array_sum($vals));
        }
    }

}

?>
