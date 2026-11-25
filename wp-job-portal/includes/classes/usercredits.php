<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALUserCredits {

    function doAction($wpjobportal_actionname) {
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('js_nonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wp-job-portal-nonce') ) {
            die( 'Security check Failed' );
        }
        $wpjobportal_result = false;
        $wpjobportal_id = WPJOBPORTALRequest::getVar('id');
        $wpjobportal_payment = WPJOBPORTALRequest::getVar('payment');
        $wpjobportal_actionid = WPJOBPORTALRequest::getVar('actiona');
        // Security (2.9.2): this popup action is open to everyone (wp_ajax_nopriv) and its
        // only check was common.js_nonce, which every page prints, visitors included. The
        // add-ons then took the owner from the record, so a visitor could feature (or reset
        // the featuring of) any resume, job or company, and send its e-mail. Now only an
        // administrator, or the signed-in owner of that record, may act on it.
        if (!current_user_can('manage_options') && !$this->callerOwnsRecord($wpjobportal_actionname, $wpjobportal_id)) {
            return false;
        }
        switch ($wpjobportal_actionname) {
            case 'featured_company':
            $wpjobportal_result = apply_filters('wpjobportal_addons_company_credit_featurecompany',$wpjobportal_id,$wpjobportal_actionid,false,$wpjobportal_payment);
                break;
            case 'featured_job':
                $wpjobportal_result = apply_filters('wpjobportal_addons_admin_feature_credit_popupaction',$wpjobportal_id,$wpjobportal_actionid,false,$wpjobportal_payment);
                break;
            case 'featured_resume':
                $wpjobportal_result = apply_filters('wpjobportal_resume_feauture_action_bottom',$wpjobportal_id,$wpjobportal_actionid,false,$wpjobportal_payment);
                break;
            case 'copy_job': // here we use the add job just for the copy job functionality
                $wpjobportal_result = apply_filters('wpjobportal_addon_action_credit_copyjob',$wpjobportal_id,$wpjobportal_actionid,false);
                break;
        }
        return $wpjobportal_result;
    }

    /**
     * Whether the signed-in portal user owns the record a popup action names.
     * A visitor (portal uid 0) owns nothing, so records stored with uid 0 (a
     * visitor's job, an import) are not theirs either.
     *
     * @param string $wpjobportal_actionname featured_company, featured_job, featured_resume or copy_job.
     * @param mixed  $wpjobportal_id         Record id from the request.
     * @return bool
     */
    private function callerOwnsRecord($wpjobportal_actionname, $wpjobportal_id) {
        $wpjobportal_tables = array(
            'featured_company' => 'wj_portal_companies',
            'featured_job' => 'wj_portal_jobs',
            'copy_job' => 'wj_portal_jobs',
            'featured_resume' => 'wj_portal_resume',
        );
        $wpjobportal_uid = absint(WPJOBPORTALincluder::getObjectClass('user')->uid());
        $wpjobportal_id = absint($wpjobportal_id);
        if ($wpjobportal_uid < 1 || $wpjobportal_id < 1 || !isset($wpjobportal_tables[$wpjobportal_actionname])) {
            return false;
        }
        $wpjobportal_owner = wpjobportal::$_db->get_var(wpjobportal::$_db->prepare(
            'SELECT uid FROM `' . wpjobportal::$_db->prefix . $wpjobportal_tables[$wpjobportal_actionname] . '` WHERE id = %d',
            $wpjobportal_id
        ));
        return $wpjobportal_owner !== null && absint($wpjobportal_owner) === $wpjobportal_uid;
    }

    function getUserCreditsDetailForAction($wpjobportal_actionname) {
        // Security: these values are printed into the popup's inline script.
        $wpjobportal_actionname = preg_replace('/[^a-z0-9_]/', '', strtolower((string) $wpjobportal_actionname));
        $wpjobportal_nonce = WPJOBPORTALrequest::getVar('js_nonce');
        if (! wp_verify_nonce( $wpjobportal_nonce, 'wp-job-portal-nonce') ) {
            die( 'Security check Failed' );
        }
        $wpjobportal_isadmin = (current_user_can('manage_options') ? WPJOBPORTALrequest::getVar('isadmin') : ''); // Security: admin-only flag, never trusted from a non-admin request.
        $wpjobportal_id = WPJOBPORTALrequest::getVar('id');
        $wpjobportal_themecall = WPJOBPORTALrequest::getVar('themecall'); $wpjobportal_themecall = ($wpjobportal_themecall === null || $wpjobportal_themecall === '') ? null : absint($wpjobportal_themecall); // Security: numeric flag
        $wpjobportal_pageid = absint(WPJOBPORTALrequest::getVar('wpjobportal_pageid')); // Security: numeric page id
        if($wpjobportal_isadmin != 1){
            $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
            if ($wpjobportal_uid == 0)
                return false;
            $wpjobportal_result = false; // by default action is not default if case is not found
            switch ($wpjobportal_actionname) {
                case 'featured_company':
                    $wpjobportal_result = $this->getValidate($wpjobportal_uid, 'featuredcompany', 'canAddFeaturedCompany');
                    break;
                case 'featured_job':
                    $wpjobportal_result = $this->getValidate($wpjobportal_uid, 'featuredjob', 'canAddFeaturedJob');
                    break;
                case 'featured_resume':
                    $wpjobportal_result = $this->getValidate($wpjobportal_uid, 'featureresume', 'canAddFeaturedResume');
                    break;
                case 'view_company_contact_detail':
                    $wpjobportal_result = true; // always set to true b/c if company contact detail is allowed then this button show contact detail not be shown
                    break;
                case 'view_resume_contact_detail':
                    $wpjobportal_result = true; // always set to true b/c if company contact detail is allowed then this button show contact detail not be shown
                    break;
                case 'resume_save_search':
                    if(in_array('resumesearch', wpjobportal::$_active_addons)){
                        $wpjobportal_result = apply_filters('wpjobportal_addons_admin_resume_save_search',false);  // always set to true b/c if company contact detail is allowed then this button show contact detail not be shown
                    }
                    break;
                case 'add_department':
                    $wpjobportal_result = $this->getValidate($wpjobportal_uid, 'departments', 'canAddDepartment');
                    break;
                case 'add_job':
                case 'copy_job':
                    $wpjobportal_result = $this->getValidate($wpjobportal_uid, 'job', 'canAddJob',$wpjobportal_id);
                    break;
                case 'add_company':
                    $wpjobportal_result = $this->getValidate($wpjobportal_uid, 'company', 'canAddCompany');
                    break;
                case 'add_resume':
                    $wpjobportal_result = $this->getValidate($wpjobportal_uid, 'resume', 'canAddResume');
                    break;
                case 'add_job_alert':
                   $wpjobportal_result = $this->getValidate($wpjobportal_uid, 'jobalert', 'canAddJobAlert');
                    break;
                case 'job_apply':
                    $wpjobportal_result = $this->getValidate($wpjobportal_uid, 'jobapply', 'canApplyOnJob',$wpjobportal_id);
                    break;
            }
        }else{
            $wpjobportal_result = true;
        }
        if ($wpjobportal_result === true) {
            if($wpjobportal_isadmin == 1){
                $wpjobportal_html = WPJOBPORTALincluder::getObjectClass('popup')->getPopupForAdmin($wpjobportal_actionname,$wpjobportal_themecall,$wpjobportal_pageid);
            }else{
                $wpjobportal_html = WPJOBPORTALincluder::getObjectClass('popup')->getPopupFor($wpjobportal_actionname,$wpjobportal_themecall,$wpjobportal_pageid);
            }
        } else {
            $wpjobportal_html = WPJOBPORTALincluder::getObjectClass('popup')->getErrorPopupFor($wpjobportal_actionname,$wpjobportal_pageid,$wpjobportal_themecall,$wpjobportal_result);// fourth parameter ($wpjobportal_result) is to manager already applied on a job case.
        }
        return $wpjobportal_html;
    }

    private function getValidate($wpjobportal_uid, $wpjobportal_model, $function,$wpjobportal_id=0) {
        if (!is_numeric($wpjobportal_uid))
            return false;
        if($wpjobportal_id == 0){
            $wpjobportal_result = WPJOBPORTALincluder::getJSModel($wpjobportal_model)->$function($wpjobportal_uid);
        }else{// to handle job appply case
            $wpjobportal_result = WPJOBPORTALincluder::getJSModel($wpjobportal_model)->$function($wpjobportal_id,$wpjobportal_uid);
        }
        return $wpjobportal_result;
    }
}

?>
