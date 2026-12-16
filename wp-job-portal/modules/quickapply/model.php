<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALquickapplyModel {
   function quickapply($wpjobportal_jobid, $wpjobportal_actionid) {
        if (is_numeric($wpjobportal_jobid)) {
            // Security: only the job's owner (or an administrator) may copy it;
            // the copy keeps the original owner, so anyone could add jobs to
            // another employer's account.
            if (!$this->canCopyJob($wpjobportal_jobid)) {
                return WPJOBPORTAL_SAVE_ERROR;
            }
            $query = "SELECT * FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` WHERE id = " . (int) ($wpjobportal_jobid);
            $wpjobportal_job = wpjobportaldb::get_row($query);
            $wpjobportal_data = (array) $wpjobportal_job;
            $wpjobportal_data['id'] = '';
            $wpjobportal_data['title'] = $wpjobportal_data['title'] . ' ' . __('Copy', 'wp-job-portal');
            $wpjobportal_data['jobid'] = WPJOBPORTALincluder::getJSModel('job')->getJobId();
            $wpjobportal_data['isjob'] = 2;
            $wpjobportal_isadmin = (current_user_can('manage_options') ? WPJOBPORTALrequest::getVar('isadmin') : ''); // Security: admin-only flag, never trusted from a non-admin request.
            $wpjobportal_user = WPJOBPORTALincluder::getObjectClass('user');
            $wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
            $wpjobportal_subType = wpjobportal::$_config->getConfigValue('submission_type');
            $wpjobportal_expiry = false; // to handle log error
            if(in_array('credits', wpjobportal::$_active_addons)){
                if($wpjobportal_subType == 1){
                     $wpjobportal_expiry = wpjobportal::$_config->getConfigValue('jobexpiry_days_free');
                    if(isset($wpjobportal_data['stoppublishing']) && empty($wpjobportal_data['stoppublishing'])){
                        $wpjobportal_data['stoppublishing'] = gmdate($wpjobportal_dateformat,strtotime($wpjobportal_data['startpublishing'].'+'.$wpjobportal_expiry.' days') );
                    }
                    if (!wpjobportal::$_common->wpjp_isadmin()) {
                        $wpjobportal_data['status'] = wpjobportal::$_config->getConfigurationByConfigName('jobautoapprove');
                    }
                }elseif ($wpjobportal_subType == 2) {
                    #Per listing --Free job Expiry date
                    $wpjobportal_expiry = wpjobportal::$_config->getConfigValue('jobexpiry_days_perlisting');
                    if(isset($wpjobportal_data['stoppublishing']) && empty($wpjobportal_data['stoppublishing'])){
                        $wpjobportal_data['stoppublishing'] = gmdate($wpjobportal_dateformat,strtotime($wpjobportal_data['startpublishing'].'+'.$wpjobportal_expiry.' days') );
                    }else{
                        $wpjobportal_data['stoppublishing'] = gmdate($wpjobportal_dateformat,strtotime($wpjobportal_expiry.' days') );
                    }
                    $wpjobportal_data['status'] = 3;
                }elseif ($wpjobportal_subType == 3) {
                    if(!wpjobportal::$_common->wpjp_isadmin()){
                        $wpjobportal_upakid = WPJOBPORTALrequest::getVar('wpjobportal_packageid',null,0);
                        $wpjobportal_package = apply_filters('wpjobportal_addons_userpackages_permodule',false,$wpjobportal_upakid,$wpjobportal_user->uid(),'remjob');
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
                    }elseif (wpjobportal::$_common->wpjp_isadmin()) { // checking if admin is trying to perform action
                        $wpjobportal_payment = WPJOBPORTALrequest::getVar('payment',null,0);
                        if ($wpjobportal_payment == 0) { // proceed without payment option
                            $wpjobportal_upakid = WPJOBPORTALrequest::getVar('upakid',null,0);
                            $wpjobportal_data['userpackageid'] = $wpjobportal_upakid;
                        } else { // if admin clicked on proceed with payment option
                            $wpjobportal_upakid = WPJOBPORTALrequest::getVar('upakid',null,0);
                            $wpjobportal_uid = WPJOBPORTALrequest::getVar('uid');
                            $wpjobportal_package = apply_filters('wpjobportal_addons_userpackages_permodule',false,$wpjobportal_upakid,$wpjobportal_data['uid'],'remjob');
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
                    }
                    // if($wpjobportal_package == ''){ // to handle log errors since we are trying to access elements from package object.
                    //     return WPJOBPORTAL_SAVE_ERROR;
                    // }
                    #user packae id--
                    $wpjobportal_data['status'] = wpjobportal::$_config->getConfigValue('jobautoapprove');
                    $wpjobportal_data['userpackageid'] = $wpjobportal_upakid;

                    if(isset($wpjobportal_package) && !empty($wpjobportal_package)){
                        $wpjobportal_jobexpiry = WPJOBPORTALincluder::getJSModel('common')->getPackageJobExpiry($wpjobportal_package);
                        $wpjobportal_expiry = $wpjobportal_jobexpiry[0].' '.$wpjobportal_jobexpiry[1];
                    }else{
                        $wpjobportal_expiry = "30 days"; // in case of undefined add job for 30 days
                    }

                    //if(isset($wpjobportal_data['stoppublishing']) && empty($wpjobportal_data['stoppublishing'])){
                    $wpjobportal_data['stoppublishing'] = gmdate($wpjobportal_dateformat,strtotime($wpjobportal_data['startpublishing'].'+'.$wpjobportal_expiry) );
                    // }else{
                    //     $wpjobportal_data['stoppublishing'] = gmdate($wpjobportal_dateformat,strtotime($wpjobportal_package->jobtime.''.$wpjobportal_package->jobtimeunit));
                    // }
                    if(isset($wpjobportal_data['price']) && !empty($wpjobportal_data['status'])){
                        $wpjobportal_data['price'] = '';
                    }
                }
            }
            if($wpjobportal_expiry == false){
                $tdate1 = strtotime($wpjobportal_data['startpublishing']);
                $tdate2 = strtotime($wpjobportal_data['stoppublishing']);
                $wpjobportal_seconds_diff = $tdate2 - $tdate1;
                if($wpjobportal_seconds_diff > 86400){
                    $wpjobportal_expiry = $wpjobportal_seconds_diff / 86400;
                }else{
                    $wpjobportal_expiry = 1;
                }
                $wpjobportal_data['startpublishing'] = date_i18n("Y-m-d H:i:s");
                $wpjobportal_data['stoppublishing'] = gmdate($wpjobportal_dateformat,strtotime($wpjobportal_data['startpublishing'].'+'.round($wpjobportal_expiry).' days') );
            }
            if(isset($wpjobportal_data['stoppublishing'])){
                $wpjobportal_data['stoppublishing'] = gmdate('Y-m-d H:i:s', strtotime($wpjobportal_data['stoppublishing']));
            }
            $wpjobportal_data['created'] = date_i18n("Y-m-d H:i:s");
            $wpjobportal_data['startpublishing'] = date_i18n("Y-m-d H:i:s");
            if(isset($wpjobportal_data['isfeaturedjob'])){
                $wpjobportal_data['isfeaturedjob'] = 2;
            }

            if(isset($wpjobportal_data['startfeatureddate'])){
                $wpjobportal_data['startfeatureddate'] = '';
            }

            if(isset($wpjobportal_data['endfeatureddate'])){
                $wpjobportal_data['endfeatureddate'] = '';
            }
            $wpjobportal_row = WPJOBPORTALincluder::getJSTable('job');
            if (!$wpjobportal_row->bind($wpjobportal_data)) {
                $res = "error";
            }
            if (!$wpjobportal_row->store()) {
                return false;
            }
            if ($wpjobportal_row->city){
                $wpjobportal_storemulticity = WPJOBPORTALincluder::getJSModel('job')->storeMultiCitiesJob($wpjobportal_row->city, $wpjobportal_row->id);
            }
            if (isset($wpjobportal_storemulticity) && $wpjobportal_storemulticity == false){
                return false;
            }
            if(in_array('credits', wpjobportal::$_active_addons) && $wpjobportal_subType == 3){
                if(!wpjobportal::$_common->wpjp_isadmin()){
                    apply_filters('wpjobportal_addons_user_transactionlog',$wpjobportal_row,'job',$wpjobportal_upakid,$wpjobportal_row->uid);
                }elseif(wpjobportal::$_common->wpjp_isadmin()){
                    apply_filters('wpjobportal_addons_user_transactionlog',$wpjobportal_row,'job',$wpjobportal_upakid,$wpjobportal_data['uid']);
                }
            }
            WPJOBPORTALMessages::setLayoutMessage(__('Job Copied Successfully', 'wp-job-portal'), 'updated',WPJOBPORTALincluder::getJSModel('job')->getMessagekey());
        }
        if(in_array('credits', wpjobportal::$_active_addons)){
            return true;
        }else{
            return WPJOBPORTAL_SAVED;
        }
    }

    function makeJobCopyAjax() {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('_wpnonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'make-job-copy-ajax') ) {
            die( 'Security check Failed' );
        }
        $wpjobportal_jobid = (int) WPJOBPORTALrequest::getVar('jobid');
        $res = "error";
        if ($wpjobportal_jobid && is_numeric($wpjobportal_jobid) && !$this->canCopyJob($wpjobportal_jobid)) {
            return "error"; // Security: owner or administrator only
        }
        if ($wpjobportal_jobid && is_numeric($wpjobportal_jobid)) {
            $res = "copied";
            $query = "SELECT * FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` WHERE id = " . (int) ($wpjobportal_jobid);
            $wpjobportal_job = wpjobportaldb::get_row($query);
            $wpjobportal_data = (array) $wpjobportal_job;

            $wpjobportal_data['id'] = '';
            $wpjobportal_data['title'] = $wpjobportal_data['title'] . ' ' . __('Copy', 'wp-job-portal');
            $wpjobportal_data['jobid'] = WPJOBPORTALincluder::getJSModel('job')->getJobId();
            $wpjobportal_data['isjob'] = 0;
            $wpjobportal_data['status'] = 0;
            $wpjobportal_data['startpublishing'] = gmdate('Y-m-d H:i:s');
            $wpjobportal_data['created'] = gmdate("Y-m-d H:i:s");
            $wpjobportal_row = WPJOBPORTALincluder::getJSTable('job');
            if (!$wpjobportal_row->bind($wpjobportal_data)) {
                $res = "error";
            }
            if (!$wpjobportal_row->check($wpjobportal_data)) {
                $res = "error";
            }
            if (!$wpjobportal_row->store($wpjobportal_data)) {
                $res = "error";
            }
            if ($wpjobportal_data['city'])
                $wpjobportal_storemulticity = WPJOBPORTALincluder::getJSModel('job')->storeMultiCitiesJob($wpjobportal_data['city'], $wpjobportal_row->id);
            if (isset($wpjobportal_storemulticity) && $wpjobportal_storemulticity == false)
                $res = "savecitieserror";

        }
        return $res;
    }

    function captchaValidate() {
        if (!is_user_logged_in()) {
            $wpjobportal_config_array = wpjobportal::$_config->getConfigByFor('captcha');
            //$wpjobportal_captcha_check = $wpjobportal_config_array['job_captcha'];
            $wpjobportal_captcha_check  = wpjobportal::$_config->getConfigurationByConfigName('quick_apply_captcha');
            if ($wpjobportal_captcha_check == 1) {
                if ($wpjobportal_config_array['captcha_selection'] == 1) { // Google recaptcha
                    $wpjobportal_google_recaptcha = WPJOBPORTALrequest::getVar('g-recaptcha-response','post','');
                    if($wpjobportal_google_recaptcha != ''){
                        $gresponse = wpjobportal::wpjobportal_sanitizeData($wpjobportal_google_recaptcha);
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



    /**
     * 2.9.4 (audit F1): the Quick Apply fields set to required in Fields (Name, Email, Phone, Message) checked on the
     * server too, and the email format. Custom fields keep their browser checks: a conditional field can be hidden on
     * purpose. $wpjobportal_only limits the check to some of the four (the "apply with my resume" path sends Message only).
     * Returns the message to show, or '' when all is well.
     */
    function getQuickApplyFieldError($wpjobportal_data, $wpjobportal_only = array()) {
        $wpjobportal_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldsOrderingforForm(5);
        if (!is_array($wpjobportal_fields)) {
            return '';
        }
        $wpjobportal_value = function ($wpjobportal_name) use ($wpjobportal_data) {
            if (!is_array($wpjobportal_data) || !isset($wpjobportal_data[$wpjobportal_name]) || !is_scalar($wpjobportal_data[$wpjobportal_name])) {
                return '';
            }
            return trim(str_replace('&nbsp;', ' ', wp_strip_all_tags((string) $wpjobportal_data[$wpjobportal_name])));
        };
        $wpjobportal_missing = array();
        foreach (array('full_name', 'email', 'phone', 'message') as $wpjobportal_name) {
            if (!empty($wpjobportal_only) && !in_array($wpjobportal_name, $wpjobportal_only, true)) {
                continue;
            }
            if (!isset($wpjobportal_fields[$wpjobportal_name]) || (int) $wpjobportal_fields[$wpjobportal_name]->required !== 1) {
                continue;
            }
            if ($wpjobportal_value($wpjobportal_name) === '') {
                $wpjobportal_missing[] = wpjobportal::wpjobportal_getVariableValue($wpjobportal_fields[$wpjobportal_name]->fieldtitle);
            }
        }
        if (!empty($wpjobportal_missing)) {
            // translators: %s: the names of the empty required fields, comma separated.
            return sprintf(__('Please fill in: %s', 'wp-job-portal'), implode(', ', $wpjobportal_missing));
        }
        if ((empty($wpjobportal_only) || in_array('email', $wpjobportal_only, true)) && isset($wpjobportal_fields['email'])
            && $wpjobportal_value('email') !== '' && !is_email($wpjobportal_value('email'))) {
            return __('Enter a valid email address.', 'wp-job-portal');
        }
        return '';
    }

    function quickApplyOnJob(){
        $wpjobportal_data = WPJOBPORTALrequest::get('post'); // form data
        if(empty($wpjobportal_data)){
            return false;
        }

        // Security (2.9.3, map F2): quick apply ran whenever the form posted quickapply=1, also when
        // the administrator had switched it off for visitors or for members. It is allowed only when
        // its switch is on for this user, and a member gets one application per job, as with the
        // regular form. Both checks come before a resume is stored.
        $wpjobportal_user = WPJOBPORTALincluder::getObjectClass('user');
        $wpjobportal_switch = $wpjobportal_user->isguest() ? 'quick_apply_for_visitor' : 'quick_apply_for_user';
        if ((int) wpjobportal::$_config->getConfigurationByConfigName($wpjobportal_switch) !== 1) {
            WPJOBPORTALMessages::setLayoutMessage(__('Failed while performing this action', 'wp-job-portal'), 'error', WPJOBPORTALincluder::getJSModel('job')->getMessagekey());
            return false;
        }
        if (!$wpjobportal_user->isguest()
            && !WPJOBPORTALincluder::getJSModel('jobapply')->checkAlreadyAppliedJob(WPJOBPORTALrequest::getVar('jobid'), $wpjobportal_user->uid())
        ) {
            WPJOBPORTALMessages::setLayoutMessage(__('You have already applied on this job.', 'wp-job-portal'), 'error', WPJOBPORTALincluder::getJSModel('job')->getMessagekey());
            return false;
        }

        // 2.9.4 (audit F2): the job checks (not published, closed, expired) run before a resume is stored, so a
        // refused apply no longer leaves an extra resume behind. Same check and message as the regular apply.
        $wpjobportal_refusal = WPJOBPORTALincluder::getJSModel('jobapply')->getJobApplyRefusal(WPJOBPORTALrequest::getVar('jobid'));
        if ($wpjobportal_refusal != '') {
            WPJOBPORTALMessages::setLayoutMessage($wpjobportal_refusal, 'error', WPJOBPORTALincluder::getJSModel('job')->getMessagekey());
            return false;
        }

        if(!$this->captchaValidate()){
            WPJOBPORTALMessages::setLayoutMessage(__('Incorrect Captcha code', 'wp-job-portal'), 'error',WPJOBPORTALincluder::getJSModel('job')->getMessagekey());
            return false;
        }

        // captcha

        // make sure that minimum data is present
        // 2.9.4 (audit F1): this check had an empty body, so a post that skipped the browser checks saved a resume with
        // no name or email. The fields set to required in Fields are checked here, before a resume is stored.
        $wpjobportal_field_error = $this->getQuickApplyFieldError($wpjobportal_data);
        if ($wpjobportal_field_error != '') {
            WPJOBPORTALMessages::setLayoutMessage($wpjobportal_field_error, 'error', WPJOBPORTALincluder::getJSModel('job')->getMessagekey());
            return false;
        }

        // 2.9.4 (audit F9): a visitor gets one application per job too, matched by email, before a resume is stored.
        // 2.9.4 review: after the captcha and the field checks, so the answer cannot be used to test which
        // e-mail addresses applied to a job without solving the captcha.
        if ($wpjobportal_user->isguest()
            && WPJOBPORTALincluder::getJSModel('jobapply')->guestAlreadyAppliedByEmail(WPJOBPORTALrequest::getVar('jobid'), isset($wpjobportal_data['email']) ? $wpjobportal_data['email'] : '')
        ) {
            WPJOBPORTALMessages::setLayoutMessage(__('You have already applied on this job.', 'wp-job-portal'), 'error', WPJOBPORTALincluder::getJSModel('job')->getMessagekey());
            return false;
        }

        $wpjobportal_resume_data = array();

        $wpjobportal_resume_data['first_name'] = !empty($wpjobportal_data['full_name']) ? $wpjobportal_data['full_name'] : '';
        $wpjobportal_resume_data['email_address'] = !empty($wpjobportal_data['email']) ? $wpjobportal_data['email'] : '';
        $wpjobportal_resume_data['cell'] = !empty($wpjobportal_data['phone']) ? $wpjobportal_data['phone'] : '';
        $wpjobportal_resume_data['created'] = gmdate('Y-m-d H:i:s');
        $wpjobportal_resume_data['last_modified'] = gmdate('Y-m-d H:i:s');
        $wpjobportal_resume_data['status'] = 1;
        $wpjobportal_resume_data['uid'] = WPJOBPORTALincluder::getObjectClass('user')->uid();
        //
        $wpjobportal_resume_data['quick_apply'] = 1;

        $alias = wpjobportalphplib::wpJP_str_replace(' ', '-', $wpjobportal_resume_data['first_name']);
        $alias = wpjobportalphplib::wpJP_str_replace('_', '-', $alias);

        $wpjobportal_resume_data['alias'] = $alias;

        $wpjobportal_resume_data = wpjobportal::wpjobportal_sanitizeData($wpjobportal_resume_data);
        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('resume');

        // 2.9.4 (audit F2): a database error returns the normal "problem" message instead of a white page (die()).
        if (!$wpjobportal_row->bind($wpjobportal_resume_data)) {
            return WPJOBPORTAL_SAVE_ERROR;
        }
        if (!$wpjobportal_row->store()) {
            return WPJOBPORTAL_SAVE_ERROR;
        }

        // 2.9.3: answers to the Quick Apply custom fields go into this resume's params
        // (file uploads into its custom_uploads folder), so the employer sees them on View Resume.
        wpjobportal::$_wpjpcustomfield->storeCustomFields(5, $wpjobportal_row->id, $wpjobportal_data);

        // uploading file to resume files

        // the below code is to modify the data to use existing file upload code
        $wpjobportal_quick_file = WPJOBPORTALrequest::file('resumefiles');
        if($wpjobportal_quick_file){
            $outputArray = array(
                'name' => array($wpjobportal_quick_file['name']),
                'type' => array($wpjobportal_quick_file['type']),
                'tmp_name' => array($wpjobportal_quick_file['tmp_name']),
                'error' => array($wpjobportal_quick_file['error']),
                'size' => array($wpjobportal_quick_file['size'])
            );
            $_FILES['resumefiles'] = $outputArray;

            WPJOBPORTALincluder::getJSmodel('resume')->uploadResume($wpjobportal_row->id);
        }

        // setting variables here to accomodate exsisting code without change
        wpjobportal::$_data['sanitized_args']['js_nonce'] = wp_create_nonce('wp-job-portal-nonce');
        wpjobportal::$_data['sanitized_args']['jobid'] = $wpjobportal_data['jobid'] ;
        wpjobportal::$_data['sanitized_args']['cvid'] = $wpjobportal_row->id;// newly created resume id
        wpjobportal::$_data['sanitized_args']['quick_apply'] = 1;
        if(isset($wpjobportal_data['message'])){
            wpjobportal::$_data['sanitized_args']['message'] = $wpjobportal_data['message'];
        }

        // calling the job apply function with "1" for $wpjobportal_themecall to make sure it returns a numric value for the status of job apply
        //$wpjobportal_job_applied = WPJOBPORTALincluder::getJSmodel('jobapply')->jobapply(1);

        return $wpjobportal_row->id; // returning resume id

        return WPJOBPORTAL_SAVED;
    }

    /*
     * uploadFile() used to sit here and has been removed.
     *
     * It called uploads->uploadQuickApplyResume(), a method the uploads class
     * does not define and never has, so reaching it was a fatal. Nothing
     * reached it: no caller anywhere in Core, and quick apply does not need one
     * because it already uploads the CV itself, in quickApplyOnJob() above -
     * it reshapes $_FILES['resumefiles'] and hands it to the resume model,
     * which is the same path the full resume form uses.
     *
     * So this was a second, unfinished attempt at a job already done thirty
     * lines up. Removing it loses nothing and takes a fatal with it.
     */


    function getMessagekey(){
        $wpjobportal_key = 'job';if(wpjobportal::$_common->wpjp_isadmin()){$wpjobportal_key = 'admin_'.$wpjobportal_key;}return $wpjobportal_key;
    }

    /**
     * May the current user copy this job? Its owner or an administrator.
     */
    private function canCopyJob($jobid) {
        if (wpjobportal::$_common->wpjp_isadmin()) {
            return true;
        }
        $me = (int) WPJOBPORTALincluder::getObjectClass('user')->uid();
        if ($me < 1) {
            return false;
        }
        $owner = wpjobportal::$_db->get_var(wpjobportal::$_db->prepare(
            "SELECT uid FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs` WHERE id = %d", (int) $jobid
        ));
        return $owner !== null && (int) $owner === $me;
    }
}

?>
