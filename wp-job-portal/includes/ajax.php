<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALajax {

    function __construct() {
        add_action("wp_ajax_wpjobportal_ajax", array($this, "ajaxhandler")); // when user is login
        add_action("wp_ajax_nopriv_wpjobportal_ajax", array($this, "ajaxhandler")); // when user is not login
        add_action("wp_ajax_wpjobportal_ajax_popup", array($this, "ajaxhandlerpopup")); // when user is login
        add_action("wp_ajax_nopriv_wpjobportal_ajax_popup", array($this, "ajaxhandlerpopup")); // when user is not login
        add_action("wp_ajax_wpjobportal_ajax_popup_action", array($this, "ajaxhandlerpopupaction")); // when user is login
        add_action("wp_ajax_nopriv_wpjobportal_ajax_popup_action", array($this, "ajaxhandlerpopupaction")); // when user is not login
        // Security (2.9.2): Social Login is removed, with its wpjobportal_loginwith_ajax handler.
    }

    /**
     * Security (2.9.3, Patchstack): these answers are read by the plugin's scripts, never opened as
     * pages. Many are HTML inside wp_json_encode(), which turns every " into \", so in a text/html
     * response an attribute's quotes no longer hold: a space in a request value that the answer
     * echoes (even an esc_attr()'d one) starts a new attribute, e.g. "autofocus onfocus=...", and a
     * link from another site that opens the address runs it. As text/plain, with nosniff, the
     * browser shows such a response as text. The scripts read it exactly as before: jQuery passes
     * a text/plain answer to the callback as the same string it passed for text/html.
     */
    private function sendNotAPageHeaders() {
        if (!headers_sent()) {
            header('Content-Type: text/plain; charset=' . get_option('blog_charset'));
            send_nosniff_header();
        }
    }

    function ajaxhandler() {
        $this->sendNotAPageHeaders();
        // Who may call each task. Visitors reach this handler too (wp_ajax_nopriv), so
        // anything that needs an account or the admin is listed apart and checked here
        // before the model runs, on top of each task's own nonce.
        $wpjobportal_public_tasks = array(
            'DataForDepandantFieldResume', 'DataForDepandantField', 'getQuickViewByJobId',
            'getApplyNowByJobid', 'jobapply', 'jobapplyjobmanager', 'getTellaFriend',
            'sendmailtofriend', 'deletecompanylogo', 'deleteResumeLogo', 'listdepartments', 'listDepartments', 'saveTokenInputTag',
            'getsubcategorypopup', 'canceljobapplyasvisitor', 'visitorapplyjob', 'removeResumeFileById', 'getResumeSectionAjax',
            'deleteResumeSectionAjax', 'savetokeninputcity', 'getPackagePopupJobView',
            'getPackagePopupForCompanyContactDetail', 'getPackagePopupForResumeContactDetail', 'isFieldRequired', 'getAjaxJobs',
            'executeCompanyCopilot', 'executeJobCopilot', 'executeResumeCopilot', 'executeCoverLetterCopilot');
        $wpjobportal_user_tasks = array(
            // Security (2.9.2, Patchstack 40802): the saved-job popup moved here from the public list; it shows the
            // signed-in job seeker's own note and rating, so a visitor has nothing to ask it for.
            'getShortListViewByJobId', 'getShortListViewByJobIdJobPortal',
            'saveJobShortlist', 'saveJobShortlistJobManager', 'toggleJobShortlist', 'changeNotifyOfNotifications', 'changeViewOfNotifications',
            'makeJobCopyAjax', 'updateJobApplyResumeStatus', 'getResumeCommentSection', 'getResumeCommentSectionJobManager',
            'storeResumeComments', 'setResumeRatting', 'getFolderSection', 'getFolderSectionJobManager', 'saveToFolderResume',
            'getResumeDetail', 'getResumeDetailJobManager', 'getEmailFields', 'getEmailFieldsJobManager', 'sendEmailToJobSeeker',
            'sendmessageresume', 'getPaymentPopup', 'getPackagePopupForFeaturedCompany', 'getPackagePopupForFeaturedJob',
            'getPackagePopupForFeaturedResume', 'getPackagePopupForCopyJob', 'deleteUserPhoto', 'getWrappersByCategory',
            'executeZywrapProxy', 'getZywrapAllWrappers', 'getSchemaByUseCode', 'executeAiTask');
        $wpjobportal_admin_tasks = array(
            'getuserlistajax', 'getAllRoleLessUsersAjax', 'getUserRoleBasedInfo', 'getUserIdByCompanyid', 'getFieldsForComboByFieldFor',
            'getSectionToFillValues', 'getFieldsForComboBySection', 'getChildForVisibleCombobox', 'getOptionsForFieldEdit',
            'getOptionsForEditSlug', 'getStripePlans', 'getListTranslations', 'validateandshowdownloadfilename', 'getlanguagetranslation',
            'importZywrapData', 'checkZywrapApiKey', 'importZywrapBatchProcess');
        $fucntin_allowed = $wpjobportal_public_tasks;
        if (is_user_logged_in()) {
            $fucntin_allowed = array_merge($fucntin_allowed, $wpjobportal_user_tasks);
        }
        if (current_user_can('manage_options')) {
            $fucntin_allowed = array_merge($fucntin_allowed, $wpjobportal_admin_tasks);
        }
        $wpjobportal_task = preg_replace('/[^A-Za-z0-9_]/', '', (string) WPJOBPORTALrequest::getVar('task'));
        if($wpjobportal_task != '' && in_array($wpjobportal_task, $fucntin_allowed, true)){
            // Tasks that touch one application also need the job's owner, an
            // administrator or a recruit-team member.
            if (!WPJOBPORTAL_Core_Action_Policy_Service::authorize_ajax($wpjobportal_task)) {
                die('Not Allowed!');
            }
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');

            // $wpjobportal_module = str_replace("..","",$wpjobportal_module);
			// $wpjobportal_module = str_replace("/","",$wpjobportal_module);
            $wpjobportal_module = sanitize_key( $wpjobportal_module );
            if (empty($wpjobportal_module)) {
                die('Not Allowed!');
            }
            $wpjobportal_model_path = WPJOBPORTALincluder::getPluginPath($wpjobportal_module, 'model');
            if (empty($wpjobportal_model_path) || !file_exists($wpjobportal_model_path)) {
                die('Not Allowed!');
            }
            $wpjobportal_model = WPJOBPORTALincluder::getJSModel($wpjobportal_module);
            if (!is_object($wpjobportal_model) || !method_exists($wpjobportal_model, $wpjobportal_task) || !is_callable(array($wpjobportal_model, $wpjobportal_task))) {
                die('Not Allowed!');
            }
            $wpjobportal_reflection = new ReflectionMethod($wpjobportal_model, $wpjobportal_task);
            if ($wpjobportal_reflection->getNumberOfRequiredParameters() > 0) {
                die('Not Allowed!');
            }
            $wpjobportal_result = $wpjobportal_model->$wpjobportal_task();
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentional raw response (AJAX / HTML)
            echo $wpjobportal_result;
            die();
        }else{
            die('Not Allowed!');
        }
    }

    function ajaxhandlerpopup() {
        $this->sendNotAPageHeaders();
        $wpjobportal_task = preg_replace('/[^A-Za-z0-9_]/', '', (string) WPJOBPORTALrequest::getVar('task'));
        $wpjobportal_allowed = array('featured_company','featured_job','featured_resume','view_company_contact_detail','view_resume_contact_detail','resume_save_search','add_department','add_job','copy_job','add_company','add_resume','add_job_alert','job_apply');
        if (!in_array($wpjobportal_task, $wpjobportal_allowed, true)) {
            die('Not Allowed!');
        }
        $wpjobportal_result = WPJOBPORTALincluder::getObjectClass('usercredits')->getUserCreditsDetailForAction($wpjobportal_task);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentional raw response (AJAX / HTML)
        echo $wpjobportal_result;
        die();
    }

    function ajaxhandlerpopupaction() {
        $this->sendNotAPageHeaders();
        $wpjobportal_task = preg_replace('/[^A-Za-z0-9_]/', '', (string) WPJOBPORTALrequest::getVar('task'));
        $wpjobportal_allowed = array('featured_company','featured_job','featured_resume','copy_job');
        if (!in_array($wpjobportal_task, $wpjobportal_allowed, true)) {
            die('Not Allowed!');
        }
        $wpjobportal_result = WPJOBPORTALincluder::getObjectClass('usercredits')->doAction($wpjobportal_task);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentional raw response (AJAX / HTML)
        echo $wpjobportal_result;
        die();
    }


}

$wpjobportal_jsajax = new WPJOBPORTALajax();
?>
