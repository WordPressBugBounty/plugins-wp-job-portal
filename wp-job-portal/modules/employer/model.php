<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALEmployerModel {
    // if not use than remove
   function getLatestResumeIdNew($wpjobportal_uid){
        if(!is_numeric($wpjobportal_uid))
            return false;
        // One row per job: apply.quick_apply was in this DISTINCT list, so a job with both a normal and
        // a quick application came back twice, filled both slots of the LIMIT and hid the other job.
        // Security (2.9.4, recheck 15 Dec 2026): sent applications (status 1) only, as in the applicant
        // lists; a withdrawn (4) or unpaid (3) applicant is no longer shown here.
        $query = "SELECT DISTINCT apply.jobid,company.id as companyid,jobs.title as title,company.uid as userid
                    FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` as apply
                    JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` as jobs on apply.jobid=jobs.id AND apply.status = 1
                    ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` as company ON company.id=jobs.companyid
                    WHERE company.uid='".esc_sql($wpjobportal_uid)."' ORDER BY apply.jobid DESC limit 0,2 ";
        $wpjobportal_result = wpjobportaldb::get_results($query);
        $wpjobportal_jobtype = $wpjobportal_result;
        wpjobportal::$_data['employer_info']['jobid'] = $wpjobportal_jobtype;
        $wpjobportal_i=0;
        //////******To Get Job Wise Resume****///////
        foreach ($wpjobportal_jobtype as $wpjobportal_key) {
            if(!is_numeric($wpjobportal_key->jobid)){
                continue;
            }
            $query = "SELECT app.uid AS jobseekerid,company.uid AS employerid,jobapply.id AS jobapplyid ,job.id,job.uid as userid
                , cat.cat_title ,jobapply.apply_date, jobapply.resumeview, jobtype.title AS jobtypetitle
                ,app.id AS appid,app.id AS id,app.first_name,app.last_name, app.email_address,app.gender,app.isfeaturedresume,app.endfeatureddate,app.params,
                app.jobtype AS jobtype
                ,app.id AS resumeid ,job.hits AS jobview,app.last_modified,app.salaryfixed AS salary,app.skills
                ,(SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE jobid = job.id AND status = 1) AS totalapply
                ,(SELECT address_city FROM `" . wpjobportal::$_db->prefix . "wj_portal_resumeaddresses` WHERE resumeid = app.id ORDER BY created DESC LIMIT 1) AS resumecity,app.photo AS photo,app.application_title AS applicationtitle
                ,CONCAT(app.alias,'-',app.id) resumealiasid, CONCAT(job.alias,'-',job.id) AS jobaliasid
                ,( Select rinsitute.institute From`" . wpjobportal::$_db->prefix . "wj_portal_resumeinstitutes` AS rinsitute Where rinsitute.resumeid = app.id LIMIT 1 ) AS institute
                ,( Select rinsitute.institute_study_area From`" . wpjobportal::$_db->prefix . "wj_portal_resumeinstitutes` AS rinsitute Where rinsitute.resumeid = app.id LIMIT 1 ) AS institute_study_area
                ,job.companyid,jobtype.color as jobtypecolor,app.quick_apply
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply  ON jobapply.jobid = job.id AND jobapply.status = 1
                JOIN `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS app ON app.id = jobapply.cvid
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = app.job_category
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = app.jobtype
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
            WHERE jobapply.jobid = " . (int) ($wpjobportal_key->jobid);
            $wpjobportal_result = wpjobportaldb::get_results($query);
            $wpjobportal_data = array();
            foreach ($wpjobportal_result AS $d) {
                $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->resumecity);
                $d->jobtype = WPJOBPORTALincluder::getJSModel('job')->getjobType($d->jobtype);
                $wpjobportal_data[] = $d;
            }
            wpjobportal::$_data[0]['data'][$wpjobportal_key->jobid] = $wpjobportal_data;
        }
    }

    /**
     * The three counts the My Stats page shows an employer.
     *
     * Mirrors the job seeker page: the headline numbers that employer already
     * sees on the dashboard, on a page of their own. Same queries as the
     * dashboard so the two cannot disagree, and the Multi Company cap is kept
     * for the same reason the dashboard keeps it.
     *
     * @param int $wpjobportal_uid WP Job Portal user id.
     * @return bool False when the id is not usable.
     */
    function getMyStats($wpjobportal_uid) {
        if (!is_numeric($wpjobportal_uid)) {
            return false;
        }

        $wpjobportal_stats = array(
            'totaljobs' => 0,
            'totalcompanies' => 0,
            'totalapplied' => 0,
        );

        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` WHERE uid = " . (int) ($wpjobportal_uid) . " AND status = 1";
        $wpjobportal_stats['totaljobs'] = (int) wpjobportal::$_db->get_var($query);

        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_companies` WHERE uid = " . (int) ($wpjobportal_uid) . " AND status = 1";
        $wpjobportal_stats['totalcompanies'] = (int) wpjobportal::$_db->get_var($query);
        if (!in_array('multicompany', wpjobportal::$_active_addons) && $wpjobportal_stats['totalcompanies'] > 1) {
            $wpjobportal_stats['totalcompanies'] = 1;
        }

        $query = "SELECT COUNT(jobapply.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
                    JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON jobapply.jobid = job.id AND job.uid = " . (int) ($wpjobportal_uid) . " AND jobapply.status = 1";
        $wpjobportal_stats['totalapplied'] = (int) wpjobportal::$_db->get_var($query);

        wpjobportal::$_data[0] = $wpjobportal_stats;

        return true;
    }

    function getEmployerinfo($wpjobportal_uid){
        if (!is_numeric($wpjobportal_uid))
            return false;
        $query = "SELECT COUNT(*) as record,company.id,company.name,company.logofilename,CONCAT(company.alias,'-',company.id) AS aliasid,company.created,company.serverid,company.city,company.status,company.isfeaturedcompany
                 ,company.endfeatureddate,company.tagline,company.url
                FROM " . wpjobportal::$_db->prefix . "wj_portal_companies AS company
                WHERE company.uid = " . (int) ($wpjobportal_uid);
        if(wpjobportal::$wpjobportal_theme_chk == 1){
            $query .= " ORDER BY company.created DESC LIMIT 0,5";
            // setting data to $_data[0] was causing issues
            $wpjobportal_result_data = wpjobportaldb::get_results($query);
            $wpjobportal_data = array();
            foreach ($wpjobportal_result_data AS $d) {
                $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city); 
                $wpjobportal_data[] = $d;
            }
            wpjobportal::$_data['employer_info']['companies'] = $wpjobportal_data;
        }else{
            $query .= " ORDER BY company.created DESC LIMIT 0,1";
            wpjobportal::$_data['employer_info']['companies'] = wpjobportaldb::get_results($query);
        }
        wpjobportal::$_data['emp_profile']['company'] = WPJOBPORTALincluder::getObjectClass('user')->getEmployerProfile();

        if(wpjobportal::$wpjobportal_theme_chk == 1){
            wpjobportal::$_data['config'] = wpjobportal::$_config->getConfigByFor('company');
            $query = "SELECT job.endfeatureddate,job.id,job.uid,job.title,job.isfeaturedjob,job.serverid,job.noofjobs,job.city,job.status,
                CONCAT(job.alias,'-',job.id) AS jobaliasid,job.created,job.serverid,company.name AS companyname,company.id AS companyid,company.logofilename,CONCAT(company.alias,'-',company.id) AS compnayaliasid,job.salarytype,job.salarymin,job.salarymax,salaryrangetype.title AS salarydurationtitle,job.currency,
                cat.cat_title, jobtype.title AS jobtypetitle,salaryrangetype.title AS srangetypetitle,
                (SELECT count(jobapply.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
                 WHERE jobapply.jobid = job.id and jobapply.status = 1) AS resumeapplied ,job.params,job.startpublishing,job.stoppublishing
                 ,LOWER(jobtype.title) AS jobtypetit,jobtype.color AS jobtypecolor
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                JOIN `" . wpjobportal::$_db->prefix . "wj_portal_categories` AS cat ON cat.id = job.jobcategory
                ".wpjobportal::$_company_job_table_join." JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_cities` AS city ON job.city = city.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_salaryrangetypes` AS salaryrangetype ON salaryrangetype.id = job.salaryduration
                WHERE job.uid =" . (int) ($wpjobportal_uid) ;
                # Sorting Merge In Query
                $query.= " ORDER BY job.created DESC";
                $query.=" LIMIT 0,5";
                $wpjobportal_results = wpjobportaldb::get_results($query);
                $wpjobportal_data = array();
                foreach ($wpjobportal_results AS $d) {
                    $d->location = WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($d->city);
                    $wpjobportal_data[] = $d;
                }
                $wpjobportal_results = $wpjobportal_data;
                wpjobportal::$_data[0]['myjobs'] = $wpjobportal_data;
                wpjobportal::$_data[0]['myjobs'] = $wpjobportal_results;
            if(in_array('message', wpjobportal::$_active_addons)){
                $query = "SELECT m.id,m.created,m.serverid,m.subject AS msgsubject,m.message,m.isread,job.title AS jobtitle,company.name AS companyname,company.id AS companyid,job.id AS jobid,resume.quick_apply,
                        (SELECT count(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_messages` WHERE replytoid = m.id) + 1 AS totalmessages,
                        (SELECT count(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_messages` WHERE replytoid = m.id and isread = 0) AS unreadmessages,resume.id AS resumeid,resume.first_name,resume.last_name,resume.application_title,resume.photo,m.created
                        FROM `" . wpjobportal::$_db->prefix . "wj_portal_messages` AS m
                        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS resume ON resume.id = m.resumeid
                        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON job.id = m.jobid
                        LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_companies` AS company ON company.id = job.companyid
                        WHERE m.status = 1 AND m.employerid = " . (int) ($wpjobportal_uid) . " AND m.replytoid = 0 LIMIT 0,5";
                $messages = wpjobportaldb::get_results($query);
                wpjobportal::$_data[0]['mymessages'] = $messages;
            }

            $query = "SELECT resume.id,job.uid,job.title,job.jobtype,resume.application_title AS applicationtitle,resume.photo,resume.first_name,resume.last_name,resume.endfeatureddate,resume.isfeaturedresume,jobtype.title AS jobtypetitle,jobtype.color as jobtypecolor,resume.quick_apply
                FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobtypes` AS jobtype ON jobtype.id = job.jobtype
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply ON jobapply.jobid = job.id
                LEFT JOIN `" . wpjobportal::$_db->prefix . "wj_portal_resume` AS resume ON jobapply.cvid = resume.id
                WHERE jobapply.status = 1 and job.uid =" . (int) ($wpjobportal_uid) ;
                # Sorting Merge In Query
                $query.= " ORDER BY jobapply.apply_date DESC"; // U-2: recent applications, not recent jobs
                $query.=" LIMIT 0,5";
            $wpjobportal_myappliedresume = wpjobportaldb::get_results($query);
            wpjobportal::$_data[0]['myappliedresume'] = $wpjobportal_myappliedresume;
        }
        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` where uid = " . (int) ($wpjobportal_uid)." and status = 1";
        wpjobportal::$_data['totaljobs'] = wpjobportal::$_db->get_var($query);
        $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_companies` where `uid` = " . (int) ($wpjobportal_uid)." AND status = 1";
        wpjobportal::$_data['totalcompanies'] = wpjobportal::$_db->get_var($query);
        if(!in_array('multicompany', wpjobportal::$_active_addons) && wpjobportal::$_data['totalcompanies'] > 1){
            wpjobportal::$_data['totalcompanies'] = 1;
        }
        $query = "SELECT count(jobapply.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
                    JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job ON jobapply.jobid = job.id AND job.uid = " . (int) ($wpjobportal_uid)." AND jobapply.status = 1";
        wpjobportal::$_data['totaljobapply'] = wpjobportal::$_db->get_var($query);
        if(in_array('resumesearch', wpjobportal::$_active_addons)){
            $query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_resumesearches` where status = 1  and uid =" . (int) ($wpjobportal_uid);
            wpjobportal::$_data['totalresumesearch'] = wpjobportal::$_db->get_var($query);
        }
    }

    function getDataForDashboard($wpjobportal_uid){
        wpjobportal::$_data[0]['invoices'] = apply_filters('wpjobportal_addons_cp_invoices_detail',false,$wpjobportal_uid,6);
    }

    function getGraphDataNew($wpjobportal_uid){

        $query = "SELECT * FROM `".wpjobportal::$_db->prefix."wj_portal_jobtypes`
         WHERE `id`>0 LIMIT 0,3";
         $wpjobportal_data = wpjobportaldb::get_results($query);
         wpjobportal::$_data['jobtype']=$wpjobportal_data;
         $wpjobportal_html = "['" . esc_html(__('Dates', 'wp-job-portal')) . "'";
         ///Days Section In Graph
          foreach (wpjobportal::$_data['jobtype'] as $wpjobportal_key ) {
            // 2.9.3: a JS string, not text in quotes: a job type named "Driver's job" broke the chart's script
            $wpjobportal_html .= "," . wp_json_encode((string) wpjobportal::wpjobportal_getVariableValue($wpjobportal_key->title), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            $wpjobportal_jobtype[] = $wpjobportal_key->id;
        }
        $query = "SELECT count(jobapply.id) AS job,MONTH(jobapply.apply_date) AS MONTH, YEAR(jobapply.apply_date) AS YEAR ,type.id AS jobtype
            FROM `".wpjobportal::$_db->prefix."wj_portal_jobapply` AS jobapply
            JOIN `".wpjobportal::$_db->prefix."wj_portal_jobs` AS job ON job.id=jobapply.jobid AND jobapply.status = 1
            LEFT JOIN `".wpjobportal::$_db->prefix."wj_portal_jobtypes` AS type ON job.jobtype=type.id";
            /*
             * Whose applications this chart counts.
             *
             * Ownership is the right answer for an employer looking at their
             * own dashboard, and the wrong one for anybody else standing on
             * it: a recruiter owns no jobs, so job.uid matched nothing and the
             * chart drew twelve months of zeros under a heading that promised
             * otherwise. Anything that knows the viewer reaches further than
             * ownership can hand back the jobs they may see instead; an empty
             * list means exactly that, and is not quietly widened to
             * everything.
             */
            $wpjobportal_graph_jobs = apply_filters('wpjobportal_dashboard_graph_job_scope', null, $wpjobportal_uid);
            $wpjobportal_graph_where = '';
            if (is_array($wpjobportal_graph_jobs)) {
                $wpjobportal_graph_jobs = array_filter(array_map('absint', $wpjobportal_graph_jobs));
                $wpjobportal_graph_where = $wpjobportal_graph_jobs
                    ? "job.id IN (" . implode(',', $wpjobportal_graph_jobs) . ")"
                    : "1 = 0";
            } elseif($wpjobportal_uid){
                $wpjobportal_graph_where = "job.uid = " . (int) ($wpjobportal_uid);
            } else {
                // A visitor owns no jobs. With no filter at all the chart
                // counted every application on the site and showed it to
                // anyone who opened the dashboard logged out.
                $wpjobportal_graph_where = "1 = 0";
            }

            /*
             * In a WHERE, not on the end of the LEFT JOIN.
             *
             * This condition used to be appended straight after
             * "ON job.jobtype=type.id", which made it part of the join rather
             * than a filter: a LEFT JOIN keeps every row on its left whatever
             * the ON clause says, so applications belonging to other people
             * were still counted - they simply came back with type.id NULL and
             * were dropped further down, where the results are indexed by job
             * type. The right total by the wrong route, and it would have
             * started returning other employers' numbers the moment that join
             * became an INNER JOIN or a NULL job type was counted.
             */
            if ('' !== $wpjobportal_graph_where) {
                $query .= " WHERE " . $wpjobportal_graph_where;
            }
        $query .= " GROUP by MONTH(jobapply.apply_date),YEAR(jobapply.apply_date),type.id ORDER BY YEAR(jobapply.apply_date),MONTH(jobapply.apply_date) ASC";

         $wpjobportal_result = wpjobportaldb::get_results($query);
         wpjobportal::$_data['employer_info']['title'] = $wpjobportal_result;
         $wpjobportal_prev_workstations = '';
         //////************Swapping If same jobtype than dont change in array*******///////
        foreach (wpjobportal::$_data['employer_info']['title'] as $parent) {
            $crm_workstations = $parent->jobtype;
            if (($crm_workstations !='') && ($crm_workstations != $wpjobportal_prev_workstations)){
                $wpjobportal_prev_workstations = $crm_workstations;
               $crm_workstations;
            }
           if(wpjobportalphplib::wpJP_strlen($parent->MONTH) <= 1){
           $parent->MONTH = '0'.$parent->MONTH;
           }
            wpjobportal::$_data['datachart'][$crm_workstations][$parent->YEAR][$parent->MONTH] = $parent->job;
        }
        $wpjobportal_html.="]";
        wpjobportal::$_data['stack_chart_horizontal']['data']='';
        wpjobportal::$_data['stack_chart_horizontal']['title'] = $wpjobportal_html;
         ///////*****TO Show All Month Till Last Month ****////////
         for ($wpjobportal_i=0; $wpjobportal_i<=11; $wpjobportal_i++) {
                $Date = gmdate('Y-m', strtotime("-$wpjobportal_i month"));
                $Time = wpjobportalphplib::wpJP_explode('-',$Date);
                $Month = $Time[1];
                $Year = $Time[0];
                $wpjobportal_dateObj = DateTime::createFromFormat('!m', $Month);
                $wpjobportal_monthName = $wpjobportal_dateObj->format('M');
                $MonthName = $wpjobportal_monthName.'-'.wpjobportalphplib::wpJP_substr($Year,-2);
                /////******Passing Data To Graph*********//////////
                $FullTime = isset(wpjobportal::$_data['jobtype'][0]->id) ? wpjobportal::$_data['jobtype'][0]->id : null;
                $PartTime = isset(wpjobportal::$_data['jobtype'][1]->id) ? wpjobportal::$_data['jobtype'][1]->id : null;
                $wpjobportal_internship = isset(wpjobportal::$_data['jobtype'][2]->id) ? wpjobportal::$_data['jobtype'][2]->id : null;
                wpjobportal::$_data['stack_chart_horizontal']['data'] .= "['" . $MonthName . "',";
                $FullTimeData = isset(wpjobportal::$_data['datachart'][$FullTime][$Year][$Month]) ? wpjobportal::$_data['datachart'][$FullTime][$Year][$Month] : 0;
                $ParTimeData = isset(wpjobportal::$_data['datachart'][$PartTime][$Year][$Month]) ? wpjobportal::$_data['datachart'][$PartTime][$Year][$Month] : 0;
                $wpjobportal_internshipData = isset(wpjobportal::$_data['datachart'][$wpjobportal_internship][$Year][$Month]) ? wpjobportal::$_data['datachart'][$wpjobportal_internship][$Year][$Month] : 0;
                //Data Section For Graph
                wpjobportal::$_data['stack_chart_horizontal']['data'] .= "$FullTimeData,$ParTimeData,$wpjobportal_internshipData]";
                if($wpjobportal_i!=12){
                wpjobportal::$_data['stack_chart_horizontal']['data'] .= ',';
                }
        }
        return ;
    }

    // function to handle add/edit company button in left menu
    function getEmployerCompanyinfo($wpjobportal_uid){
        if (!is_numeric($wpjobportal_uid))
            return false;
        $query = "SELECT company.id,company.name,company.logofilename,CONCAT(company.alias,'-',company.id) AS aliasid,company.created,company.serverid,company.city,company.status,company.isfeaturedcompany
                 ,company.endfeatureddate,company.tagline,company.url
                FROM " . wpjobportal::$_db->prefix . "wj_portal_companies AS company
                WHERE company.uid = " . (int) ($wpjobportal_uid);
            $query .= " ORDER BY company.created DESC LIMIT 0,1";
            $wpjobportal_company = wpjobportaldb::get_row($query);
            return $wpjobportal_company;
    }

    function handleShortCodeOptions(){

        /*
        hide_profile_section' => '',
                    'hide_graph' => '',
                    'hide_recent_applications' => '',
                    'hide_stat_boxes' => '',
                    'hide_invoices' => '', */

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
        $wpjobportal_hide_recent_applications = WPJOBPORTALrequest::getVar('hide_recent_applications', 'shortcode_option', false);
        if($wpjobportal_hide_recent_applications && $wpjobportal_hide_recent_applications != ''){
            wpjobportal::$_data['shortcode_option_hide_recent_applications'] = 1;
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

    function getMessagekey(){
        $wpjobportal_key = 'employer';if(wpjobportal::$_common->wpjp_isadmin()){$wpjobportal_key = 'admin_'.$wpjobportal_key;}return $wpjobportal_key;
    }

    /**
     * 2.9.3 Employer Dashboard (board 5f, owner yes 4 Dec 2026): the numbers the new dashboard shows that the old one
     * did not - notes under the four number cards, the Today rows, six of the employer's jobs, the five newest
     * applications with their date and stage, and six months of applications by job type. Read only.
     *
     * @param int $wpjobportal_uid portal user id of the employer
     * @return array
     */
    function getDashboardOverview($wpjobportal_uid) {
        static $wpjobportal_cache = array();
        $wpjobportal_uid = (int) $wpjobportal_uid;
        if (isset($wpjobportal_cache[$wpjobportal_uid])) {
            return $wpjobportal_cache[$wpjobportal_uid];
        }
        $wpjobportal_cache[$wpjobportal_uid] = $this->buildDashboardOverview($wpjobportal_uid);
        return $wpjobportal_cache[$wpjobportal_uid];
    }

    private function buildDashboardOverview($wpjobportal_uid) {
        $db = wpjobportal::$_db;
        $p = $db->prefix . 'wj_portal_';
        $out = array(
            'name' => '', 'company' => '', 'jobs' => array(), 'jobs_all' => 0, 'jobs_open' => 0, 'jobs_attention' => 0,
            'apps_month' => 0, 'companies_payment' => 0, 'companies_waiting' => 0, 'new_week' => 0, 'new_week_jobs' => array(),
            'closing' => 0, 'closing_jobs' => array(), 'payment_jobs' => 0, 'apps' => array(), 'months' => array(), 'types' => array(),
        );
        if ($wpjobportal_uid < 1) {
            return $out;
        }
        $profile = WPJOBPORTALincluder::getObjectClass('user')->getEmployerProfile();
        if ($profile && isset($profile->first_name)) {
            $out['name'] = trim(wpjobportal::wpjobportal_getVariableValue($profile->first_name) . ' ' . wpjobportal::wpjobportal_getVariableValue($profile->last_name));
        }
        $out['company'] = (string) $db->get_var($db->prepare("SELECT name FROM `{$p}companies` WHERE uid = %d AND status = 1 ORDER BY id ASC LIMIT 1", $wpjobportal_uid));

        $closed = array_map('intval', (array) WPJOBPORTALincluder::getJSModel('jobstatus')->getClosedStatusIds());
        $closed_in = $closed ? implode(',', $closed) : '0';
        $open_sql = "job.status = 1 AND job.startpublishing < DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND job.stoppublishing >= CURDATE() AND COALESCE(job.jobstatus, 0) NOT IN ({$closed_in})";
        $row = $db->get_row($db->prepare(
            "SELECT COUNT(*) AS jobs_all, SUM(CASE WHEN {$open_sql} THEN 1 ELSE 0 END) AS jobs_open,
                SUM(CASE WHEN job.status IN (0, -1, 3) THEN 1 ELSE 0 END) AS jobs_attention,
                SUM(CASE WHEN job.status = 3 THEN 1 ELSE 0 END) AS payment_jobs,
                SUM(CASE WHEN {$open_sql} AND job.stoppublishing < DATE_ADD(CURDATE(), INTERVAL 8 DAY) THEN 1 ELSE 0 END) AS closing
             FROM `{$p}jobs` AS job WHERE job.uid = %d", $wpjobportal_uid)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed SQL fragments, ids cast to int
        if ($row) {
            foreach (array('jobs_all', 'jobs_open', 'jobs_attention', 'payment_jobs', 'closing') as $k) {
                $out[$k] = (int) $row->$k;
            }
        }
        if ($out['closing'] > 0) {
            $out['closing_jobs'] = (array) $db->get_col($db->prepare("SELECT job.title FROM `{$p}jobs` AS job WHERE job.uid = %d AND {$open_sql} AND job.stoppublishing < DATE_ADD(CURDATE(), INTERVAL 8 DAY) ORDER BY job.stoppublishing ASC LIMIT 3", $wpjobportal_uid)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }
        $row = $db->get_row($db->prepare("SELECT SUM(CASE WHEN status = 3 THEN 1 ELSE 0 END) AS pay, SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) AS wait FROM `{$p}companies` WHERE uid = %d", $wpjobportal_uid));
        if ($row) {
            $out['companies_payment'] = (int) $row->pay;
            $out['companies_waiting'] = (int) $row->wait;
        }
        $month_start = wp_date('Y-m-01 00:00:00');
        $week_start = wp_date('Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS);
        $out['apps_month'] = (int) $db->get_var($db->prepare("SELECT COUNT(ja.id) FROM `{$p}jobapply` AS ja JOIN `{$p}jobs` AS job ON job.id = ja.jobid WHERE job.uid = %d AND ja.status = 1 AND ja.apply_date >= %s", $wpjobportal_uid, $month_start));
        $week = (array) $db->get_results($db->prepare("SELECT job.id, job.title, COUNT(ja.id) AS n FROM `{$p}jobapply` AS ja JOIN `{$p}jobs` AS job ON job.id = ja.jobid WHERE job.uid = %d AND ja.status = 1 AND ja.apply_date >= %s GROUP BY job.id, job.title ORDER BY n DESC, job.id ASC", $wpjobportal_uid, $week_start));
        foreach ($week as $w) {
            $out['new_week'] += (int) $w->n;
        }
        $out['new_week_jobs'] = $week;

        // Six jobs: open ones first, most new applicants on top, then the soonest to close.
        $jobs = (array) $db->get_results($db->prepare(
            "SELECT job.id, job.title, job.status, job.jobstatus, job.startpublishing, job.stoppublishing, job.hits, job.is_urgent,
                (SELECT COUNT(ja.id) FROM `{$p}jobapply` AS ja WHERE ja.jobid = job.id AND ja.status = 1) AS applicants,
                (SELECT COUNT(ja.id) FROM `{$p}jobapply` AS ja WHERE ja.jobid = job.id AND ja.status = 1 AND ja.resumeview = 0) AS newapps,
                CASE WHEN {$open_sql} THEN 1 ELSE 0 END AS isopen
             FROM `{$p}jobs` AS job WHERE job.uid = %d
             ORDER BY isopen DESC, newapps DESC, applicants DESC, job.stoppublishing ASC, job.id DESC LIMIT 6", $wpjobportal_uid)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $today = strtotime(wp_date('Y-m-d') . ' 00:00:00');
        foreach ($jobs as $j) {
            $stop = strtotime(substr((string) $j->stoppublishing, 0, 10) . ' 00:00:00');
            $start = strtotime(substr((string) $j->startpublishing, 0, 10) . ' 00:00:00');
            $status = (int) $j->status;
            if ($status === 0) {
                $state = array('wait', __('Waiting For Approval', 'wp-job-portal'));
            } elseif ($status === -1) {
                $state = array('bad', __('Rejected', 'wp-job-portal'));
            } elseif ($status === 3) {
                $state = array('wait', __('Pending Payment', 'wp-job-portal'));
            } elseif ($stop && $stop < $today) {
                $state = array('bad', __('Expired', 'wp-job-portal'));
            } elseif ($start && $start > $today) {
                $state = array('wait', __('Not Published Yet', 'wp-job-portal'));
            } elseif (in_array((int) $j->jobstatus, $closed, true)) {
                $state = array('hold', __('Closed', 'wp-job-portal'));
            } else {
                $state = array('ok', __('Open', 'wp-job-portal'));
            }
            $j->state = $state[0];
            $j->statelabel = $state[1];
            $j->daysleft = $stop ? (int) round(($stop - $today) / DAY_IN_SECONDS) : null;
            $j->closes = $stop ? date_i18n(wpjobportal::wpjobportal_dateFormat(), $stop) : '';
            $out['jobs'][] = $j;
        }

        // Five newest applications, with the date and the employer's stage label.
        $apps = (array) $db->get_results($db->prepare(
            "SELECT ja.id AS applyid, ja.apply_date, ja.action_status, ja.resumeview, job.id AS jobid, job.title AS jobtitle,
                resume.id AS resumeid, CONCAT(resume.alias, '-', resume.id) AS resumealiasid, resume.first_name, resume.last_name,
                resume.application_title, resume.quick_apply, resume.photo
             FROM `{$p}jobapply` AS ja
             JOIN `{$p}jobs` AS job ON job.id = ja.jobid
             LEFT JOIN `{$p}resume` AS resume ON resume.id = ja.cvid
             WHERE job.uid = %d AND ja.status = 1 ORDER BY ja.apply_date DESC, ja.id DESC LIMIT 5", $wpjobportal_uid));
        foreach ($apps as $a) {
            $a->stage = class_exists('WPJOBPORTAL_Application_Status') ? WPJOBPORTAL_Application_Status::employer_label_for((int) $a->applyid, $a->action_status) : '';
            $a->applied = $a->apply_date ? date_i18n(wpjobportal::wpjobportal_dateFormat(), strtotime($a->apply_date)) : '';
            // 2.9.4 (owner, 11 Dec 2026 - tester): the resume photo for the avatar, as on Suggested Resumes.
            $a->photourl = (!empty($a->photo) && !empty($a->resumeid)) ? wp_upload_dir()['baseurl'] . '/' . wpjobportal::$_config->getConfigurationByConfigName('data_directory') . '/data/jobseeker/resume_' . (int) $a->resumeid . '/photo/' . $a->photo : '';
            $out['apps'][] = $a;
        }

        // Six months of applications by job type, from the numbers the old chart used (getGraphDataNew).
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
        $this->fillNovaDashboard($out, $wpjobportal_uid, $open_sql);
        return $out;
    }

    /**
     * Job Portal Nova theme dashboard (owner yes, 21 Dec 2026). Read only. Adds:
     * apps_total, pipeline (new/shortlisted/interview/hired/rejected), companies_total, companies (with open jobs),
     * jobs_recent (5 newest, with company name/logo/workplace), jobs_urgent, jobs_ended, folders, resume_searches,
     * resumes_public, package (credits add-on: newest active package and what is left), apps_by_month (six months,
     * oldest first: label + count), new_ids (application ids still in the New stage).
     *
     * @param array  $out             buildDashboardOverview() result, by reference
     * @param int    $wpjobportal_uid portal user id of the employer
     * @param string $open_sql        the open-job SQL condition used above
     */
    private function fillNovaDashboard(&$out, $wpjobportal_uid, $open_sql) {
        $db = wpjobportal::$_db;
        $p = $db->prefix . 'wj_portal_';
        $out['apps_total'] = 0;
        $out['pipeline'] = array('new' => 0, 'shortlisted' => 0, 'interview' => 0, 'hired' => 0, 'rejected' => 0);
        $out['companies_total'] = 0;
        $out['companies'] = array();
        $out['jobs_recent'] = array();
        $out['jobs_urgent'] = 0;
        $out['jobs_ended'] = 0;
        $out['folders'] = 0;
        $out['resume_searches'] = 0;
        $out['resumes_public'] = 0;
        $out['package'] = null;
        $out['apps_by_month'] = array();
        $out['new_ids'] = array();

        // Pipeline: every live application on this employer's jobs (spam left out).
        $hasStatus = class_exists('WPJOBPORTAL_Application_Status');
        $rows = (array) $db->get_results($db->prepare("SELECT ja.id, ja.action_status FROM `{$p}jobapply` AS ja JOIN `{$p}jobs` AS job ON job.id = ja.jobid WHERE job.uid = %d AND ja.status = 1", $wpjobportal_uid));
        foreach ($rows as $r) {
            $status = (int) $r->action_status;
            $stage = $hasStatus ? sanitize_key(WPJOBPORTAL_Application_Status::stage_slug((int) $r->id)) : '';
            if ($stage === 'spam' || ($stage === '' && $status === 2)) {
                continue;
            }
            $out['apps_total']++;
            if ($stage === 'interviewing' || $stage === 'offer') {
                $out['pipeline']['interview']++;
            } elseif ($stage === 'hired' || ($stage === '' && $status === 3)) {
                $out['pipeline']['hired']++;
            } elseif ($stage === 'rejected' || ($stage === '' && $status === 4)) {
                $out['pipeline']['rejected']++;
            } elseif ($stage === 'shortlisted' || ($stage === '' && $status === 5)) {
                $out['pipeline']['shortlisted']++;
            } else {
                $out['pipeline']['new']++;
                $out['new_ids'][] = (int) $r->id;
            }
        }

        // Applications in each of the last six months.
        $first = wp_date('Y-m-01', strtotime(wp_date('Y-m-01') . ' -5 month'));
        $by = (array) $db->get_results($db->prepare("SELECT DATE_FORMAT(ja.apply_date, '%%Y-%%m') AS ym, COUNT(ja.id) AS n FROM `{$p}jobapply` AS ja JOIN `{$p}jobs` AS job ON job.id = ja.jobid WHERE job.uid = %d AND ja.status = 1 AND ja.apply_date >= %s GROUP BY ym", $wpjobportal_uid, $first . ' 00:00:00'));
        $map = array();
        foreach ($by as $b) {
            $map[$b->ym] = (int) $b->n;
        }
        for ($i = 5; $i >= 0; $i--) {
            $ts = strtotime(wp_date('Y-m-01') . " -{$i} month");
            $ym = gmdate('Y-m', $ts);
            $out['apps_by_month'][] = array('label' => date_i18n('M', $ts), 'count' => isset($map[$ym]) ? $map[$ym] : 0);
        }

        // Companies, most open jobs first.
        $out['companies'] = (array) $db->get_results($db->prepare(
            "SELECT c.id, c.name, CONCAT(c.alias, '-', c.id) AS aliasid, c.logofilename, c.status,
                (SELECT COUNT(job.id) FROM `{$p}jobs` AS job WHERE job.companyid = c.id AND {$open_sql}) AS openjobs
             FROM `{$p}companies` AS c WHERE c.uid = %d ORDER BY openjobs DESC, c.name ASC", $wpjobportal_uid)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed SQL fragment
        $out['companies_total'] = count($out['companies']);

        // Five newest jobs with their company.
        $out['jobs_recent'] = (array) $db->get_results($db->prepare(
            "SELECT job.id, job.title, CONCAT(job.alias, '-', job.id) AS aliasid, job.status, job.jobstatus, job.startpublishing, job.stoppublishing,
                job.hits, job.is_urgent, job.workplace_type, job.companyid, c.name AS companyname, c.logofilename,
                (SELECT COUNT(ja.id) FROM `{$p}jobapply` AS ja WHERE ja.jobid = job.id AND ja.status = 1) AS applicants,
                CASE WHEN {$open_sql} THEN 1 ELSE 0 END AS isopen
             FROM `{$p}jobs` AS job LEFT JOIN `{$p}companies` AS c ON c.id = job.companyid
             WHERE job.uid = %d ORDER BY job.created DESC, job.id DESC LIMIT 5", $wpjobportal_uid)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        foreach ($out['jobs_recent'] as $j) {
            $j->companyname = wpjobportal::wpjobportal_getVariableValue((string) $j->companyname);
        }

        $row = $db->get_row($db->prepare(
            "SELECT SUM(CASE WHEN {$open_sql} AND job.is_urgent = 1 THEN 1 ELSE 0 END) AS urgent,
                SUM(CASE WHEN job.status = 1 AND job.stoppublishing < CURDATE() THEN 1 ELSE 0 END) AS ended
             FROM `{$p}jobs` AS job WHERE job.uid = %d", $wpjobportal_uid)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if ($row) {
            $out['jobs_urgent'] = (int) $row->urgent;
            $out['jobs_ended'] = (int) $row->ended;
        }

        // Pro creates these two tables, so they are only counted while its feature is on.
        if (in_array('folder', wpjobportal::$_active_addons)) {
            $out['folders'] = (int) $db->get_var($db->prepare("SELECT COUNT(id) FROM `{$p}folders` WHERE uid = %d", $wpjobportal_uid));
        }
        if (in_array('resumesearch', wpjobportal::$_active_addons)) {
            $out['resume_searches'] = (int) $db->get_var($db->prepare("SELECT COUNT(id) FROM `{$p}resumesearches` WHERE uid = %d", $wpjobportal_uid));
        }
        $out['resumes_public'] = (int) $db->get_var("SELECT COUNT(id) FROM `{$p}resume` WHERE status = 1 AND searchable = 1 AND COALESCE(quick_apply, 0) = 0");

        // Credits add-on: the newest active package and what is left in it (same counting as My Packages).
        if (in_array('credits', wpjobportal::$_active_addons)) {
            $pak = $db->get_row($db->prepare(
                "SELECT upak.id, upak.enddate, package.title, package.job, package.featuredjob
                 FROM `{$p}userpackages` AS upak JOIN `{$p}packages` AS package ON package.id = upak.packageid
                 WHERE upak.status = 1 AND upak.uid = %d AND (upak.enddate IS NULL OR upak.enddate = '0000-00-00 00:00:00' OR upak.enddate >= NOW())
                 ORDER BY upak.created DESC LIMIT 1", $wpjobportal_uid));
            if ($pak) {
                $left = function ($total, $type) use ($db, $p, $pak) {
                    if ((int) $total === -1) {
                        return -1;
                    }
                    $used = (int) $db->get_var($db->prepare("SELECT COUNT(id) FROM `{$p}transactionlog` WHERE userpackageid = %d AND status = 1 AND `type` = %s", (int) $pak->id, $type));
                    return max(0, (int) $total - $used);
                };
                $end = (!empty($pak->enddate) && $pak->enddate !== '0000-00-00 00:00:00') ? date_i18n(wpjobportal::wpjobportal_dateFormat(), strtotime($pak->enddate)) : '';
                $out['package'] = array(
                    'title' => wpjobportal::wpjobportal_getVariableValue((string) $pak->title),
                    'ends' => $end,
                    'jobs_left' => $left($pak->job, 'job'),
                    'featured_left' => $left($pak->featuredjob, 'featuredjob'),
                );
            }
        }
    }

}

?>
