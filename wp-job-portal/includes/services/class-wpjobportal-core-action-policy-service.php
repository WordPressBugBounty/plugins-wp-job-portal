<?php

if (!defined('ABSPATH')) {
    die('Restricted Access');
}

/**
 * Central authorization policies for state-changing core controller routes.
 *
 * The legacy controllers keep their existing checks. This service runs before
 * controller construction so method, capability, nonce, identifier schema and
 * object ownership are enforced consistently at the dispatch boundary.
 */
class WPJOBPORTAL_Core_Action_Policy_Service {

    const STATS_OPTION = 'wpjobportal_core_action_policy_stats';

    /**
     * Why the last refusal happened, for the message the person is shown.
     *
     * Every check here - method, role, nonce, input shape, ownership - ended
     * in the same sentence: "You are not allowed to perform this WP Job Portal
     * action." A tester reporting that has told us nothing, and neither the
     * support desk nor the person at the screen could tell an expired form
     * from a missing portal role. The reason was written to an option nobody
     * reads; it is worth saying out loud.
     */
    private static $wpjobportal_last_reason = '';

    /** The reason for the most recent refusal in this request, if any. */
    public static function last_denial_reason() {
        return self::$wpjobportal_last_reason;
    }

    /**
     * Authorize a registered core route when it changes application state.
     *
     * Read-only routes are intentionally absent from the policy map and retain
     * the Beta 2E route-registry behavior.
     *
     * @param string $module  Core module.
     * @param string $task    Controller method.
     * @param string $channel form or task.
     * @return bool
     */
    public static function authorize($module, $task, $channel) {
        $module = sanitize_key($module);
        $task = strtolower(preg_replace('/[^A-Za-z0-9_]/', '', (string) $task));
        $channel = sanitize_key($channel);
        $policies = self::policies();
        $route = $module . '.' . $task;

        if (!isset($policies[$route])) {
            return true;
        }

        $policy = $policies[$route];
        $request_method = isset($_SERVER['REQUEST_METHOD'])
            ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])))
            : '';

        if (!in_array($request_method, $policy['methods'], true)) {
            return self::deny($module, $task, $channel, 'http_method');
        }

        if (!self::role_is_allowed($policy['role'])) {
            return self::deny($module, $task, $channel, 'capability');
        }

        $nonce_field = isset($policy['nonce_field']) ? $policy['nonce_field'] : '_wpnonce';
        $nonce = WPJOBPORTALrequest::getVar($nonce_field);
        if (!is_string($nonce)
            || $nonce === ''
            || !wp_verify_nonce($nonce, $policy['nonce_action'])
        ) {
            return self::deny($module, $task, $channel, 'nonce');
        }

        if (!self::schema_is_valid($policy['schema'])) {
            return self::deny($module, $task, $channel, 'input_schema');
        }

        self::$conflicting_input = false;

        if ($policy['ownership'] !== ''
            && !self::ownership_is_allowed($policy['ownership'])
        ) {
            return self::deny($module, $task, $channel, 'object_ownership');
        }

        // Security: the checks above read each field the way the controller
        // will (query string first). A field sent with one value in the query
        // string and another in the body could otherwise be authorized for one
        // record while the controller acts on the other. Refuse such requests.
        if (self::$conflicting_input) {
            return self::deny($module, $task, $channel, 'conflicting_input');
        }

        return true;
    }

    /**
     * Return all core mutation policies.
     *
     * Every registered core action except the six reviewed read-only download
     * and lookup routes receives an explicit policy.
     *
     * @return array
     */
    public static function policies() {
        $routes = WPJOBPORTAL_Route_Registry_Service::core_routes();
        $read_only = array(
            'category.getcategorydatabyname',
            'city.getaddressdatabycityname',
            'customfield.downloadcustomfile',
            'resume.getallresumefiles',
            'resume.getresumefiledownloadbyid',
            'thirdpartyimport.getjobmanagerdatastats',
        );
        $policies = array();

        foreach ($routes as $module => $tasks) {
            foreach ($tasks as $task) {
                $task = strtolower($task);
                $route = $module . '.' . $task;
                if (in_array($route, $read_only, true)) {
                    continue;
                }

                $policies[$route] = array(
                    'methods' => self::methods_for($module, $task),
                    'role' => 'administrator',
                    'nonce_action' => self::nonce_action_for($module, $task),
                    'nonce_field' => self::nonce_field_for($module, $task),
                    'schema' => self::schema_for($module, $task),
                    'ownership' => '',
                );
            }
        }

        self::override_policy($policies, 'common.savenewinwpjobportal', 'wordpress_user_without_portal_role');

        self::override_policy($policies, 'company.savecompany', 'employer_or_administrator', 'company_save');
        self::override_policy($policies, 'company.remove', 'employer_or_administrator', 'company_remove');
        self::override_policy($policies, 'company.addviewcontactdetail', 'jobseeker_or_administrator');

        self::override_policy($policies, 'job.savejob', 'employer_or_administrator', 'job_save');
        self::override_policy($policies, 'job.remove', 'employer_or_administrator', 'job_remove');
        self::override_policy($policies, 'job.setjobclosed', 'employer_or_administrator'); // the controller checks ownership

        self::override_policy($policies, 'jobapply.jobapplyasvisitor', 'public');
        self::override_policy($policies, 'jobapply.applyonjob', 'jobseeker_or_permitted_visitor');

        self::override_policy($policies, 'quickapply.addtoquickapply', 'employer_or_administrator');
        self::override_policy($policies, 'quickapply.quickapplyonjob', 'jobseeker');

        self::override_policy($policies, 'jobsearch.savejobsearch', 'jobseeker');
        self::override_policy($policies, 'jobsearch.removesavedjobsearch', 'jobseeker');
        self::override_policy($policies, 'jobsearch.togglesearchalert', 'jobseeker');

        self::override_policy($policies, 'resume.saveresume', 'resume_submitter', 'resume_save');
        self::override_policy($policies, 'resume.removeresume', 'resume_submitter', 'resume_remove');
        self::override_policy($policies, 'resume.addviewresumedetail', 'employer_or_administrator');

        self::override_policy($policies, 'user.saveuser', 'portal_user_or_administrator', 'user_self');

        /**
         * Allows narrowly scoped extensions to adjust a core policy without
         * replacing the dispatcher. Removing a policy is not supported.
         */
        $filtered = apply_filters('wpjobportal_core_action_policies', $policies);
        return is_array($filtered) ? $filtered : $policies;
    }

    /**
     * Authorize an AJAX task that reads or changes one application.
     *
     * The AJAX dispatcher resolves a task against whichever module the request
     * names, so the policy is keyed by task alone: the same check applies no
     * matter which model ends up answering. Tasks not listed here keep the
     * dispatcher's allowlist behaviour.
     *
     * @param string $task Model method requested.
     * @return bool
     */
    public static function authorize_ajax($task) {
        $task = strtolower(preg_replace('/[^A-Za-z0-9_]/', '', (string) $task));
        $policies = self::ajax_policies();
        if (!isset($policies[$task])) {
            return true;
        }

        if (!is_user_logged_in()) {
            return self::deny('ajax', $task, 'ajax', 'capability');
        }
        // Security (2.9.4, recheck 15 Dec 2026): a portal account the admin disabled no longer acts on
        // applications (e-mails, folders, notes, status, resume details), whatever links it still has.
        if (!current_user_can('manage_options') && WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) {
            return self::deny('ajax', $task, 'ajax', 'disabled');
        }
        if (!self::ownership_is_allowed($policies[$task]['ownership'])) {
            return self::deny('ajax', $task, 'ajax', 'object_ownership');
        }
        return true;
    }

    /**
     * Application AJAX tasks and the ownership rule each one needs.
     *
     * @return array
     */
    public static function ajax_policies() {
        $policies = array(
            'getresumecommentsection' => array('ownership' => 'application'),
            'storeresumecomments' => array('ownership' => 'application'),
            'updatejobapplyresumestatus' => array('ownership' => 'application'),
            'setresumeratting' => array('ownership' => 'application'),
            'getfoldersection' => array('ownership' => 'folder_applicant'),
            'getfoldersectionjobmanager' => array('ownership' => 'folder_applicant'),
            'savetofolderresume' => array('ownership' => 'folder_save'),
            'getemailfields' => array('ownership' => 'email_applicant'),
            'getemailfieldsjobmanager' => array('ownership' => 'email_applicant'),
            'sendemailtojobseeker' => array('ownership' => 'email_applicant'),
            // Security (2.9.2, Patchstack 40802): saved jobs are a job seeker's own; any row id sent must be theirs.
            'getshortlistviewbyjobid' => array('ownership' => 'shortlist_owner'),
            'getshortlistviewbyjobidjobportal' => array('ownership' => 'shortlist_owner'),
            'savejobshortlist' => array('ownership' => 'shortlist_owner'),
            'savejobshortlistjobmanager' => array('ownership' => 'shortlist_owner'),
        );
        $filtered = apply_filters('wpjobportal_core_ajax_policies', $policies);
        return is_array($filtered) ? $filtered : $policies;
    }

    /**
     * Whether a WordPress user may manage a job and its applications: an
     * administrator, the employer who owns the job, or anyone an add-on vouches
     * for (Recruit Suite adds its company admins, recruiters and assigned
     * users through the filter).
     *
     * @param int $job_id
     * @param int $wp_user_id Defaults to the current user.
     * @return bool
     */
    public static function can_manage_job($job_id, $wp_user_id = 0) {
        $job_id = absint($job_id);
        $wp_user_id = $wp_user_id ? absint($wp_user_id) : get_current_user_id();
        if ($job_id < 1 || $wp_user_id < 1) {
            return false;
        }
        if (user_can($wp_user_id, 'manage_options')) {
            return true;
        }

        $query = wpjobportal::$_db->prepare(
            'SELECT portal_user.uid
             FROM `' . wpjobportal::$_db->prefix . 'wj_portal_jobs` AS job
             INNER JOIN `' . wpjobportal::$_db->prefix . 'wj_portal_users` AS portal_user ON portal_user.id = job.uid
             WHERE job.id = %d',
            $job_id
        );
        if (absint(wpjobportaldb::get_var($query)) === $wp_user_id) {
            return true;
        }
        return (bool) apply_filters('wpjobportal_can_manage_job', false, $job_id, $wp_user_id);
    }

    /**
     * Whether a WordPress user may read or change one application (notes,
     * rating, status, folders, emails): the same people who manage its job.
     *
     * @param int $application_id jobapply.id
     * @param int $wp_user_id     Defaults to the current user.
     * @return bool
     */
    public static function can_manage_application($application_id, $wp_user_id = 0) {
        $application_id = absint($application_id);
        if ($application_id < 1) {
            return false;
        }
        // Security (2.9.4, recheck 15 Dec 2026): only a sent application (status 1), the ones in the
        // applicant lists; a withdrawn (4) or unpaid (3) one only for an administrator.
        $check_user = $wp_user_id ? absint($wp_user_id) : get_current_user_id();
        $query = wpjobportal::$_db->prepare(
            'SELECT jobid FROM `' . wpjobportal::$_db->prefix . 'wj_portal_jobapply` WHERE id = %d'
            . (user_can($check_user, 'manage_options') ? '' : ' AND status = 1'),
            $application_id
        );
        $job_id = absint(wpjobportaldb::get_var($query));
        return $job_id > 0 && self::can_manage_job($job_id, $wp_user_id);
    }

    /**
     * Whether a resume has applied to a job, so a job's manager may act on it.
     *
     * @param int $resume_id
     * @param int $job_id
     * @return bool
     */
    public static function resume_applied_to_job($resume_id, $job_id) {
        $resume_id = absint($resume_id);
        $job_id = absint($job_id);
        if ($resume_id < 1 || $job_id < 1) {
            return false;
        }
        // Security (2.9.4, Patchstack 14 Dec 2026): a withdrawn (4) or unpaid (3) application is not
        // in the employer's applicant list; only a sent one (1) lets them e-mail or file the applicant.
        $query = wpjobportal::$_db->prepare(
            'SELECT COUNT(id) FROM `' . wpjobportal::$_db->prefix . 'wj_portal_jobapply` WHERE cvid = %d AND jobid = %d AND status = 1',
            $resume_id,
            $job_id
        );
        return absint(wpjobportaldb::get_var($query)) > 0;
    }

    /**
     * Return privacy-safe policy diagnostics.
     *
     * @return array
     */
    public static function get_status() {
        $policies = self::policies();
        $stats = get_option(self::STATS_OPTION, array());
        if (!is_array($stats)) {
            $stats = array();
        }

        $ownership_routes = 0;
        $schema_routes = 0;
        $post_only_routes = 0;
        foreach ($policies as $policy) {
            if (!empty($policy['ownership'])) {
                $ownership_routes++;
            }
            if (!empty($policy['schema'])) {
                $schema_routes++;
            }
            if ($policy['methods'] === array('POST')) {
                $post_only_routes++;
            }
        }

        // Application AJAX tasks always enforce ownership.
        $ajax_routes = count(self::ajax_policies());

        return array(
            'protected_routes' => count($policies),
            'ajax_routes' => $ajax_routes,
            'ownership_routes' => $ownership_routes,
            'schema_routes' => $schema_routes,
            'post_only_routes' => $post_only_routes,
            'denied' => isset($stats['denied']) ? absint($stats['denied']) : 0,
            'last_denied_at' => isset($stats['last_denied_at'])
                ? sanitize_text_field($stats['last_denied_at'])
                : '',
            'last_module' => isset($stats['last_module'])
                ? sanitize_key($stats['last_module'])
                : '',
            'last_task' => isset($stats['last_task'])
                ? sanitize_key($stats['last_task'])
                : '',
            'last_reason' => isset($stats['last_reason'])
                ? sanitize_key($stats['last_reason'])
                : '',
        );
    }

    /**
     * @param array  $policies
     * @param string $route
     * @param string $role
     * @param string $ownership
     * @return void
     */
    private static function override_policy(&$policies, $route, $role, $ownership = '') {
        if (!isset($policies[$route])) {
            return;
        }
        $policies[$route]['role'] = $role;
        $policies[$route]['ownership'] = $ownership;
    }

    /**
     * @param string $module
     * @param string $task
     * @return array
     */
    private static function methods_for($module, $task) {
        $post_only = array(
            'common.savenewinwpjobportal',
            'company.savecompany',
            'configuration.saveconfiguration',
            'customfield.saveuserfield',
            'emailtemplate.saveemailtemplate',
            'fieldordering.saveuserfield',
            'jobsearch.savejobsearch',
            'fieldordering.savesearchfieldordering',
            'fieldordering.savesearchfieldorderingfromform',
            'job.savejob',
            'job.bulkjobs',
            'company.bulkcompanies',
            'resume.bulkresumes',
            'user.bulkusers',
            'jobalert.bulkjobalerts',
            'message.bulkmessages',
            'purchasehistory.bulkuserpackages',
            'jobapply.applyonjob',
            'postinstallation.save',
            'postinstallation.savesampledata',
            'postinstallation.getdemocode',
            'postinstallation.dismissonboarding',
            'postinstallation.reopenonboarding',
            'postinstallation.cleansampledata',
            'postinstallation.assignsampleowner',
            'quickapply.quickapplyonjob',
            'resume.saveresume',
            'user.saveuserrole',
            'user.saveuser',
            'user.assignuserrole',
            'wpjobportal.saveordering',
            'wpjobportal.savedocumenttitleoptions',
            'wpjobportal.savescreenoptions',
            'zywrap.save_zywrap_settings',
            'zywrap.save_ai_settings',
            'thirdpartyimport.importcsv', // 2.9.5: the CSV upload form
        );
        $route = $module . '.' . $task;

        if (in_array($route, $post_only, true)
            || strpos($task, 'save') === 0
        ) {
            // Some historical "save" actions are links rather than forms.
            if (in_array($route, array(
                    'postinstallation.savetemplatesampledata',
            ), true)) {
                return array('GET');
            }
            return array('POST');
        }

        if ($route === 'jobapply.jobapplyasvisitor'
            || $route === 'quickapply.addtoquickapply'
            || $route === 'common.makedefault'
            || $route === 'common.wpjobportal_synchronize_ai_search_data'
            || $route === 'thirdpartyimport.importjobmanagerdata'
        ) {
            return array('GET');
        }

        // Legacy single actions use GET links; multi-operation controls submit
        // the same route by POST. Both remain intentional and nonce protected.
        return array('GET', 'POST');
    }

    /**
     * @param string $module
     * @param string $task
     * @return string
     */
    private static function nonce_action_for($module, $task) {
        $module_nonces = array(
            'careerlevel' => 'wpjobportal_careerlevel_nonce',
            'category' => 'wpjobportal_category_nonce',
            'company' => 'wpjobportal_company_nonce',
            'configuration' => 'wpjobportal_configuration_nonce',
            'country' => 'wpjobportal_country_nonce',
            'currency' => 'wpjobportal_currency_nonce',
            'customfield' => 'wpjobportal_field_nonce',
            'emailtemplate' => 'wpjobportal_email_nonce',
            'emailtemplatestatus' => 'wpjobportal_emailstatus_nonce',
            'fieldordering' => 'wpjobportal_field_nonce',
            'highesteducation' => 'wpjobportal_highest_education_nonce',
            'job' => 'wpjobportal_job_nonce',
            'jobapply' => 'wpjobportal_job_apply_nonce',
            'jobstatus' => 'wpjobportal_job_status_nonce',
            'jobtype' => 'wpjobportal_job_type_nonce',
            'postinstallation' => 'wpjobportal_postinstallation_nonce',
            'resume' => 'wpjobportal_resume_nonce',
            'salaryrangetype' => 'wpjobportal_salary_range_type_nonce',
            'slug' => 'wpjobportal_slug_nonce',
            'state' => 'wpjobportal_state_nonce',
            'theme' => 'wpjobportal_theme_nonce',
            'thirdpartyimport' => 'wpjobportal_job_manager_import_nonce',
            'user' => 'wpjobportal_user_nonce',
        );
        $route_nonces = array(
            'city.loadaddressdata' => 'wpjobportal_address_data_nonce',
            'city.savecitynamesettings' => 'wpjobportal_address_data_nonce',
            'common.makedefault' => 'wpjobportal_common_entity_nonce',
            'common.savenewinwpjobportal' => 'wpjobportal_new_in_jobportal_nonce',
            'common.wpjobportal_synchronize_ai_search_data' => 'synchronize_ai_search_data',
            'jobsearch.savejobsearch' => 'wpjobportal_job_search_nonce',
            'jobsearch.removesavedjobsearch' => 'wpjobportal_job_search_nonce',
            'jobsearch.togglesearchalert' => 'wpjobportal_job_search_nonce',
            'quickapply.addtoquickapply' => 'copy-job',
            'quickapply.quickapplyonjob' => 'wpjobportal_quick_apply_nonce',
            'wpjobportal.saveordering' => 'wpjobportal_field_nonce',
            'wpjobportal.savedocumenttitleoptions' => 'wpjobportal_document_title_nonce',
            'wpjobportal.savescreenoptions' => 'wjp_dashboard_options_nonce',
            'zywrap.save_zywrap_settings' => 'save-zywrap-settings',
            'zywrap.save_ai_settings' => 'save-ai-settings',
        );
        $route = $module . '.' . $task;

        if (isset($route_nonces[$route])) {
            return $route_nonces[$route];
        }
        if ($module === 'city') {
            return 'wpjobportal_city_nonce';
        }
        return isset($module_nonces[$module])
            ? $module_nonces[$module]
            : 'wpjobportal_nonce';
    }

    /**
     * @param string $module
     * @param string $task
     * @return string
     */
    private static function nonce_field_for($module, $task) {
        if ($module === 'wpjobportal' && $task === 'savescreenoptions') {
            return 'wjp_dashboard_nonce';
        }
        return '_wpnonce';
    }

    /**
     * Return the security-relevant input schema for one mutation.
     *
     * Complex form bodies continue to be sanitized and validated by their
     * models. The dispatch boundary validates identifiers, enums and secrets
     * that affect authorization or select the mutation target.
     *
     * @param string $module
     * @param string $task
     * @return array
     */
    private static function schema_for($module, $task) {
        $route = $module . '.' . $task;
        $schema = array();

        if (strpos($task, 'save') === 0) {
            $schema['id'] = array('type' => 'optional_id');
        }

        if (in_array($task, array(
            'remove',
            'removecity',
            'publish',
            'unpublish',
            'fieldrequired',
            'fieldnotrequired',
            'fieldpublished',
            'fieldunpublished',
            'visitorfieldpublished',
            'visitorfieldunpublished',
        ), true)) {
            $schema['wpjobportal-cb'] = array('type' => 'id_list', 'required' => true);
        }

        if (strpos($task, 'saveordering') !== false) {
            $schema['fields_ordering_new'] = array('type' => 'optional_text', 'max' => 20000);
        }

        $overrides = array(
            'common.makedefault' => array(
                'id' => array('type' => 'id', 'required' => true),
                'for' => array(
                    'type' => 'enum',
                    'required' => true,
                    'values' => array(
                        'jobstatus',
                        'jobtypes',
                        'careerlevels',
                        'salaryrangetypes',
                        'currencies',
                        'heighesteducation',
                        'categories',
                    ),
                ),
            ),
            'common.savenewinwpjobportal' => array(
                'roleid' => array('type' => 'enum', 'required' => true, 'values' => array('1', '2')),
            ),
            'company.approvequeuecompany' => self::required_id('id'),
            'company.approvequeuefeaturedcompany' => self::required_id('id'),
            'company.rejectqueuecompany' => self::required_id('id'),
            'company.rejectqueuefeaturecompany' => self::required_id('id'),
            'company.approvequeueallcompanies' => self::required_id_list('id'),
            'company.rejectqueueallcompanies' => self::required_id_list('id'),
            'resume.bulkresumes' => array(
                'wpjobportal-cb' => array('type' => 'id_list', 'required' => true),
                'bulkop' => array('type' => 'enum', 'required' => true, 'values' => array('approve', 'reject', 'delete')),
            ),
            'purchasehistory.bulkuserpackages' => array(
                'wpjobportal-cb' => array('type' => 'id_list', 'required' => true),
                'bulkop' => array('type' => 'enum', 'required' => true, 'values' => array('enable', 'disable', 'delete')),
            ),
            'message.bulkmessages' => array(
                'wpjobportal-cb' => array('type' => 'id_list', 'required' => true),
                'bulkop' => array('type' => 'enum', 'required' => true, 'values' => array('approve', 'reject', 'delete')),
            ),
            'jobalert.bulkjobalerts' => array(
                'wpjobportal-cb' => array('type' => 'id_list', 'required' => true),
                'bulkop' => array('type' => 'enum', 'required' => true, 'values' => array('delete')),
            ),
            'company.bulkcompanies' => array(
                'wpjobportal-cb' => array('type' => 'id_list', 'required' => true),
                'bulkop' => array('type' => 'enum', 'required' => true, 'values' => array('approve', 'reject', 'delete')),
            ),
            'company.savecompany' => array('id' => array('type' => 'optional_id')),
            'company.enforcedelete' => self::required_id('id'),
            'company.addviewcontactdetail' => array(
                '__any_id' => array(
                    'type' => 'any_id',
                    'required' => true,
                    'fields' => array('companyid', 'wpjobportalid'),
                ),
            ),
            'customfield.remove' => array(
                '__any_id' => array(
                    'type' => 'any_id',
                    'required' => true,
                    'fields' => array('fieldid', 'wpjobportal-cb'),
                ),
            ),
            'fieldordering.remove' => array(
                '__any_id' => array(
                    'type' => 'any_id',
                    'required' => true,
                    'fields' => array('fieldid', 'wpjobportal-cb'),
                ),
            ),
            'emailtemplatestatus.sendemail' => array(
                'wpjobportalid' => array('type' => 'id', 'required' => true),
                'actionfor' => array(
                    'type' => 'enum',
                    'required' => true,
                    'values' => array('1', '2', '3', '4', '5'),
                ),
            ),
            'emailtemplatestatus.nosendemail' => array(
                'wpjobportalid' => array('type' => 'id', 'required' => true),
                'actionfor' => array(
                    'type' => 'enum',
                    'required' => true,
                    'values' => array('1', '2', '3', '4', '5'),
                ),
            ),
            'job.approvequeuejob' => self::required_id('id'),
            'job.rejectqueuejob' => self::required_id('id'),
            'job.approvequeuefeaturedjob' => self::required_id('id'),
            'job.rejectqueuefeaturedjob' => self::required_id('id'),
            // The company field is configurable, so it can be unpublished or
            // left unselected. The value is still constrained when supplied.
            'job.savejob' => array(
                'id' => array('type' => 'optional_id'),
                'companyid' => array('type' => 'optional_id'),
            ),
            'job.jobenforcedelete' => self::required_id('jobid'),
            'job.bulkjobs' => array(
                'wpjobportal-cb' => array('type' => 'id_list', 'required' => true),
                'bulkop' => array('type' => 'enum', 'required' => true, 'values' => array('approve', 'close', 'reopen', 'delete')),
            ),
            'jobapply.jobapplyasvisitor' => self::required_id('wpjobportalid-jobid'),
            'jobapply.applyonjob' => self::required_id('jobid'),
            'postinstallation.save' => array(
                'step' => array('type' => 'enum', 'required' => true, 'values' => array('1', '2', '3')),
            ),
            'postinstallation.savesampledata' => array(
                'sampledata' => array('type' => 'enum', 'required' => true, 'values' => array('0', '1')),
                'jsmenu' => array('type' => 'enum', 'values' => array('0', '1')),
                'empmenu' => array('type' => 'enum', 'values' => array('0', '1')),
                'job_listing_menu' => array('type' => 'enum', 'values' => array('0', '1')),
                'temp_data' => array('type' => 'enum', 'values' => array('0', '1')),
                'employer_id' => array('type' => 'optional_id'),
                'jobseeker_id' => array('type' => 'optional_id'),
            ),
            'postinstallation.savetemplatesampledata' => array(
                'flag' => array('type' => 'enum', 'required' => true, 'values' => array('f', 'p', 'ftp')),
            ),
            'postinstallation.getdemocode' => array(
                'demoid' => array('type' => 'safe_key', 'required' => true, 'max' => 100),
            ),
            'postinstallation.assignsampleowner' => array(
                'sample_employer_owner' => array('type' => 'optional_id'),
                'sample_jobseeker_owner' => array('type' => 'optional_id'),
            ),
            'postinstallation.cleansampledata' => array(
                'sample_cleanup_confirmation' => array(
                    'type' => 'enum',
                    'required' => true,
                    'values' => array('cleanup_marked_sample_data'),
                ),
            ),
            'quickapply.addtoquickapply' => self::required_id('wpjobportalid'),
            'quickapply.quickapplyonjob' => self::required_id('jobid'),
            'resume.approvequeueresume' => self::required_id('id'),
            'resume.approvequeuefeatureresume' => self::required_id('id'),
            'resume.rejectqueueresume' => self::required_id('id'),
            'resume.rejectqueuefeatureresume' => self::required_id('id'),
            'resume.approvequeueallresumes' => self::required_id_list('id'),
            'resume.rejectqueueallresumes' => self::required_id_list('id'),
            'resume.resumeenforcedelete' => self::required_id('resumeid'),
            'resume.saveresume' => array('id' => array('type' => 'optional_id')),
            'resume.removeresume' => self::required_id_list('wpjobportal-cb'),
            'resume.addviewresumedetail' => self::required_id('wpjobportalid'),
            'thirdpartyimport.importjobmanagerdata' => array(
                'selected_plugin' => array('type' => 'enum', 'required' => true, 'values' => array('1', '2', '3', '4')), // 2.9.5: + Simple Job Board, HireZoot, Job Postings
            ),
            'user.saveuserrole' => array(
                'id' => array('type' => 'id', 'required' => true),
                'roleid' => array('type' => 'enum', 'required' => true, 'values' => array('1', '2')),
            ),
            'user.saveuser' => array('id' => array('type' => 'optional_id')),
            'user.assignuserrole' => array(
                'uid' => array('type' => 'id', 'required' => true),
                'roleid' => array('type' => 'enum', 'required' => true, 'values' => array('1', '2')),
            ),
            'user.changeuserstatus' => self::required_id('wpjobportalid'),
            'user.deleteuser' => self::required_id('wpjobportalid'),
            'user.enforcedeleteuser' => self::required_id('wpjobportalid'),
            'user.bulkusers' => array(
                'wpjobportal-cb' => array('type' => 'id_list', 'required' => true),
                'bulkop' => array('type' => 'enum', 'required' => true, 'values' => array('enable', 'disable', 'delete')),
            ),
        );

        if (isset($overrides[$route])) {
            return $overrides[$route];
        }

        return $schema;
    }

    /**
     * @param string $field
     * @return array
     */
    private static function required_id($field) {
        return array($field => array('type' => 'id', 'required' => true));
    }

    /**
     * @param string $field
     * @return array
     */
    private static function required_id_list($field) {
        return array($field => array('type' => 'id_list', 'required' => true));
    }

    /**
     * @param string $role
     * @return bool
     */
    private static function role_is_allowed($role) {
        if ($role === 'public') {
            return true;
        }
        if ($role === 'administrator') {
            return current_user_can('manage_options');
        }

        $user = WPJOBPORTALincluder::getObjectClass('user');
        if (!is_object($user) || (method_exists($user, 'isdisabled') && $user->isdisabled())) {
            return false;
        }

        if ($role === 'employer_or_administrator') {
            return current_user_can('manage_options') || $user->isemployer();
        }
        if ($role === 'jobseeker_or_administrator') {
            return current_user_can('manage_options') || $user->isjobseeker();
        }
        if ($role === 'jobseeker') {
            return $user->isjobseeker();
        }
        if ($role === 'jobseeker_or_permitted_visitor') {
            if ($user->isjobseeker()) {
                return true;
            }
            // Job apply also runs for guests when an administrator enabled the
            // visitor quick apply form or visitor job applications.
            return $user->isguest()
                && (absint(wpjobportal::$_config->getConfigValue('quick_apply_for_visitor')) === 1
                    || absint(wpjobportal::$_config->getConfigValue('visitor_can_apply_to_job')) === 1);
        }
        if ($role === 'portal_user_or_administrator') {
            return current_user_can('manage_options') || $user->isemployer() || $user->isjobseeker();
        }
        if ($role === 'wordpress_user_without_portal_role') {
            return is_user_logged_in()
                && !current_user_can('manage_options')
                && !$user->isemployer()
                && !$user->isjobseeker();
        }
        if ($role === 'resume_submitter') {
            if (current_user_can('manage_options') || $user->isjobseeker()) {
                return true;
            }
            return $user->isguest()
                && in_array('visitorapplyjob', (array) wpjobportal::$_active_addons, true)
                && absint(wpjobportal::$_config->getConfigValue('visitor_can_add_resume')) === 1;
        }

        return false;
    }

    /**
     * @param array $schema
     * @return bool
     */
    private static function schema_is_valid($schema) {
        foreach ((array) $schema as $field => $rule) {
            if (!is_array($rule) || empty($rule['type'])) {
                return false;
            }

            if ($rule['type'] === 'any_id') {
                $valid = false;
                foreach ((array) $rule['fields'] as $candidate) {
                    $value = self::request_value($candidate);
                    if (self::valid_id_or_list($value)) {
                        $valid = true;
                        break;
                    }
                }
                if (!$valid) {
                    return false;
                }
                continue;
            }

            $value = self::request_value($field);
            $required = !empty($rule['required']);
            if (self::is_empty_value($value)) {
                if ($required) {
                    return false;
                }
                continue;
            }

            switch ($rule['type']) {
                case 'id':
                    if (!self::valid_id($value)) {
                        return false;
                    }
                    break;
                case 'optional_id':
                    if (!self::valid_id($value)) {
                        return false;
                    }
                    break;
                case 'id_list':
                    if (!self::valid_id_or_list($value)) {
                        return false;
                    }
                    break;
                case 'enum':
                    if (is_array($value)
                        || !in_array((string) $value, (array) $rule['values'], true)
                    ) {
                        return false;
                    }
                    break;
                case 'text':
                case 'optional_text':
                    if (is_array($value)) {
                        return false;
                    }
                    $max = isset($rule['max']) ? absint($rule['max']) : 255;
                    if ($max < 1 || strlen((string) $value) > $max) {
                        return false;
                    }
                    break;
                case 'safe_key':
                    if (is_array($value)) {
                        return false;
                    }
                    $max = isset($rule['max']) ? absint($rule['max']) : 100;
                    if ($max < 1
                        || strlen((string) $value) > $max
                        || !preg_match('/^[A-Za-z0-9_-]+$/', (string) $value)
                    ) {
                        return false;
                    }
                    break;
                default:
                    return false;
            }
        }

        return true;
    }

    /**
     * @param string $resolver
     * @return bool
     */
    private static function ownership_is_allowed($resolver) {
        if (current_user_can('manage_options')) {
            return true;
        }

        if ($resolver === 'company_save') {
            $id = self::request_value('id');
            return self::is_empty_value($id)
                || self::owns_records('wj_portal_companies', array($id));
        }
        if ($resolver === 'company_remove') {
            return self::owns_records(
                'wj_portal_companies',
                self::normalize_ids(self::request_value('wpjobportal-cb'))
            );
        }
        if ($resolver === 'job_save') {
            $id = self::request_value('id');
            $company_id = self::request_value('companyid');
            return (self::is_empty_value($id)
                    || self::owns_records('wj_portal_jobs', array($id)))
                && (self::is_empty_value($company_id)
                    || self::owns_records('wj_portal_companies', array($company_id)));
        }
        if ($resolver === 'job_remove') {
            return self::owns_records(
                'wj_portal_jobs',
                self::normalize_ids(self::request_value('wpjobportal-cb'))
            );
        }
        if ($resolver === 'resume_save') {
            $id = self::request_value('id');
            return self::is_empty_value($id) || self::owns_resume(array($id));
        }
        if ($resolver === 'resume_remove') {
            return self::owns_resume(
                self::normalize_ids(self::request_value('wpjobportal-cb'))
            );
        }
        if ($resolver === 'shortlist_owner') {
            // Security (2.9.2, Patchstack 40802): only a job seeker has saved jobs,
            // and a row id (slid) in the request has to be one of theirs. The
            // model also ignores slid and works on (uid, jobid).
            $user = WPJOBPORTALincluder::getObjectClass('user');
            if (!is_object($user) || !$user->isjobseeker() || self::current_internal_user_id() < 1) {
                return false;
            }
            $id = self::request_value('slid');
            return self::is_empty_value($id) || self::owns_records('wj_portal_jobshortlist', array($id));
        }
        if ($resolver === 'user_self') {
            $id = self::request_value('id');
            return self::is_empty_value($id)
                || absint($id) === self::current_internal_user_id();
        }
        if ($resolver === 'application') {
            $id = self::request_value('jobapplyid');
            return self::valid_id($id) && self::can_manage_application($id);
        }
        if ($resolver === 'folder_applicant' || $resolver === 'folder_save') {
            $job_id = self::request_value('jid');
            $resume_id = self::request_value('rid');
            if (!self::valid_id($job_id) || !self::valid_id($resume_id)
                || !self::can_manage_job($job_id)
                || !self::resume_applied_to_job($resume_id, $job_id)
            ) {
                return false;
            }
            return $resolver === 'folder_applicant'
                || self::owns_records('wj_portal_folders', array(self::request_value('folid')));
        }
        if ($resolver === 'email_applicant') {
            $job_id = self::request_value('jobid');
            $resume_id = self::request_value('resumeid');
            return self::valid_id($job_id) && self::valid_id($resume_id)
                && self::can_manage_job($job_id)
                && self::resume_applied_to_job($resume_id, $job_id);
        }

        return false;
    }

    /**
     * @param string $table_suffix
     * @param array  $ids
     * @return bool
     */
    private static function owns_records($table_suffix, $ids) {
        $ids = self::normalize_ids($ids);
        $user_id = self::current_internal_user_id();
        if (empty($ids) || $user_id < 1) {
            return false;
        }

        foreach ($ids as $id) {
            $query = wpjobportal::$_db->prepare(
                'SELECT uid FROM `' . wpjobportal::$_db->prefix . $table_suffix . '` WHERE id = %d',
                $id
            );
            if (absint(wpjobportaldb::get_var($query)) !== $user_id) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param array $ids
     * @return bool
     */
    private static function owns_resume($ids) {
        $ids = self::normalize_ids($ids);
        if (empty($ids)) {
            return false;
        }

        $user = WPJOBPORTALincluder::getObjectClass('user');
        if (is_object($user) && $user->isguest()) {
            if (count($ids) !== 1
                || !isset($_SESSION['wp-wpjobportal']['resumeid'])
            ) {
                return false;
            }
            return absint($_SESSION['wp-wpjobportal']['resumeid']) === $ids[0];
        }

        return self::owns_records('wj_portal_resume', $ids);
    }

    /**
     * @return int
     */
    private static function current_internal_user_id() {
        $user = WPJOBPORTALincluder::getObjectClass('user');
        return is_object($user) ? absint($user->uid()) : 0;
    }

    /**
     * @param string $field
     * @return mixed
     */
    /** @var bool Set when a checked field differs between GET and POST. */
    private static $conflicting_input = false;

    private static function request_value($field) {
        // Read in the same order as WPJOBPORTALrequest::getVar(), which is what
        // the controllers use: query string first, then the body. Before, this
        // read the body first, so the id that was authorized and the id the
        // controller acted on could be two different records.
        $in_get = isset($_GET[$field]);
        $in_post = isset($_POST[$field]);
        if ($in_get && $in_post && wp_unslash($_GET[$field]) !== wp_unslash($_POST[$field])) {
            self::$conflicting_input = true;
        }
        if ($in_get) {
            return wp_unslash($_GET[$field]);
        }
        return WPJOBPORTALrequest::raw($field, 'post');
    }

    /**
     * @param mixed $value
     * @return bool
     */
    private static function valid_id($value) {
        return !is_array($value)
            && is_numeric($value)
            && (string) absint($value) === (string) $value
            && absint($value) > 0;
    }

    /**
     * @param mixed $value
     * @return bool
     */
    private static function valid_id_or_list($value) {
        $ids = self::normalize_ids($value);
        return !empty($ids) && count($ids) <= 1000;
    }

    /**
     * @param mixed $value
     * @return array
     */
    private static function normalize_ids($value) {
        if (is_array($value)) {
            $values = $value;
        } elseif (is_string($value) && strpos($value, ',') !== false) {
            $values = explode(',', $value);
        } else {
            $values = array($value);
        }

        $ids = array();
        foreach ($values as $candidate) {
            if (!self::valid_id($candidate)) {
                return array();
            }
            $ids[] = absint($candidate);
        }
        return array_values(array_unique($ids));
    }

    /**
     * @param mixed $value
     * @return bool
     */
    private static function is_empty_value($value) {
        return $value === null || $value === '';
    }

    /**
     * Record a denial without request data, record IDs, nonces or form values.
     *
     * @param string $module
     * @param string $task
     * @param string $channel
     * @param string $reason
     * @return false
     */
    private static function deny($module, $task, $channel, $reason) {
        self::$wpjobportal_last_reason = sanitize_key($reason);
        $old = get_option(self::STATS_OPTION, array());
        if (!is_array($old)) {
            $old = array();
        }
        $stats = array(
            'denied' => isset($old['denied']) ? absint($old['denied']) + 1 : 1,
            'last_denied_at' => current_time('mysql', true),
            'last_module' => sanitize_key($module),
            'last_task' => sanitize_key($task),
            'last_reason' => sanitize_key($reason),
        );

        if (get_option(self::STATS_OPTION, null) === null) {
            add_option(self::STATS_OPTION, $stats, '', 'no');
        } else {
            update_option(self::STATS_OPTION, $stats, false);
        }

        if (class_exists('WPJOBPORTAL_Audit_Service')) {
            WPJOBPORTAL_Audit_Service::record(
                'core_mutation_denied',
                'warning',
                array(
                    'module' => sanitize_key($module),
                    'task' => sanitize_key($task),
                    'channel' => sanitize_key($channel),
                    'reason' => sanitize_key($reason),
                )
            );
        }

        return false;
    }
}
