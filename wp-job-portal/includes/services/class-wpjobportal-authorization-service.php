<?php

if (!defined('ABSPATH')) {
    die('Restricted Access');
}

/**
 * Object-level authorization for sensitive legacy download routes.
 *
 * A valid nonce proves request intent, but it does not prove that the caller
 * may read the requested candidate or entity. This service resolves the
 * requested object from the database and applies the same ownership and
 * visibility rules on every download request.
 */
class WPJOBPORTAL_Authorization_Service {

    const STATS_OPTION = 'wpjobportal_authorization_stats';

    /**
     * Authorize a single resume attachment by its resumefiles record.
     *
     * @param mixed $file_id        Resume-file record ID.
     * @param bool  $record_denial  Whether to retain a privacy-safe denial.
     * @return bool
     */
    public static function can_download_resume_file($file_id, $record_denial = true) {
        if (!is_numeric($file_id) || absint($file_id) < 1) {
            return self::deny('resume_attachment', 'invalid_object', $record_denial);
        }

        $query = wpjobportal::$_db->prepare(
            "SELECT resumeid
             FROM `" . wpjobportal::$_db->prefix . "wj_portal_resumefiles`
             WHERE id = %d",
            absint($file_id)
        );
        $resume_id = wpjobportaldb::get_var($query);

        if (!is_numeric($resume_id) || absint($resume_id) < 1) {
            return self::deny('resume_attachment', 'object_not_found', $record_denial);
        }

        if (!self::can_access_resume(absint($resume_id), false)) {
            return self::deny('resume_attachment', 'object_access_denied', $record_denial);
        }

        return true;
    }

    /**
     * Authorize the ZIP download containing every attachment for one resume.
     *
     * @param mixed $resume_id      Resume record ID.
     * @param bool  $record_denial  Whether to retain a privacy-safe denial.
     * @return bool
     */
    public static function can_download_resume_archive($resume_id, $record_denial = true) {
        if (!self::can_access_resume($resume_id, false)) {
            return self::deny('resume_archive', 'object_access_denied', $record_denial);
        }

        return true;
    }

    /**
     * Authorize a custom-field attachment and confirm that the requested file
     * is actually referenced by the requested entity's saved field data.
     *
     * @param string $upload_for    company, job, resume, profile or user.
     * @param mixed  $entity_id     Entity record ID.
     * @param string $file_name     Requested basename.
     * @param bool   $record_denial Whether to retain a privacy-safe denial.
     * @return bool
     */
    public static function can_download_custom_file($upload_for, $entity_id, $file_name, $record_denial = true) {
        $upload_for = sanitize_key($upload_for);
        if ($upload_for === 'profile') {
            $upload_for = 'user';
        }

        if (!in_array($upload_for, array('company', 'job', 'resume', 'user'), true)
            || !is_numeric($entity_id)
            || absint($entity_id) < 1
        ) {
            return self::deny('custom_field', 'invalid_object', $record_denial);
        }

        $file_name = sanitize_file_name(
            wpjobportalphplib::wpJP_basename(
                wpjobportalphplib::wpJP_clean_file_path((string) $file_name)
            )
        );
        if ($file_name === '') {
            return self::deny('custom_field', 'invalid_file', $record_denial);
        }

        $entity = self::get_custom_file_entity($upload_for, absint($entity_id));
        if (!$entity) {
            return self::deny('custom_field', 'object_not_found', $record_denial);
        }

        // $manages: the user owns the record or manages it for the owner (an add-on's team
        // member). Anyone else reaches the file only through the record's public page.
        $allowed = false;
        $manages = false;
        if (current_user_can('manage_options')) {
            $allowed = $manages = true;
        } elseif ($upload_for === 'resume') {
            $allowed = self::can_access_resume(absint($entity_id), false);
            $manages = $allowed && self::is_own_resume(absint($entity_id), $entity);
        } elseif ($upload_for === 'user') {
            $allowed = $manages = self::current_internal_user_id() === absint($entity_id);
        } else {
            $owner_id = isset($entity->uid) ? absint($entity->uid) : 0;
            $allowed = $owner_id > 0 && $owner_id === self::current_internal_user_id();

            $allowed = (bool) apply_filters(
                'wpjobportal_authorization_custom_file',
                $allowed,
                $upload_for,
                absint($entity_id),
                get_current_user_id()
            );
            $manages = $allowed;

            // Published company and currently published job attachments are
            // intentionally public because their links are rendered on the
            // corresponding public detail pages.
            if (!$allowed && $upload_for === 'company') {
                $allowed = isset($entity->status) && (int) $entity->status === 1;
            } elseif (!$allowed && $upload_for === 'job') {
                $allowed = !empty($entity->is_public);
            }
        }

        if (!$allowed) {
            return self::deny('custom_field', 'object_access_denied', $record_denial);
        }

        if (!self::filename_is_referenced($file_name, isset($entity->params) ? $entity->params : '')) {
            return self::deny('custom_field', 'file_not_referenced', $record_denial);
        }

        // Security (2.9.3, map F1): the file is handed out only where its field is shown. The pages
        // hide a field from visitors (isvisitorpublished = 0) or from signed-in users (published = 0),
        // but the file was handed out to anyone who could open the record and knew the file's name.
        // The owner, those who manage the record for the owner, and the administrator still get it.
        if (!$manages
            && !self::custom_file_field_is_visible($upload_for, isset($entity->params) ? $entity->params : '', $file_name)
        ) {
            return self::deny('custom_field', 'field_hidden', $record_denial);
        }

        return true;
    }

    /**
     * Whether the resume is the current user's own: their account's, or a visitor's
     * resume from this session while they apply (see can_access_resume()).
     *
     * @param int    $resume_id
     * @param object $entity    Row from get_custom_file_entity().
     * @return bool
     */
    private static function is_own_resume($resume_id, $entity) {
        $internal_user_id = self::current_internal_user_id();
        if ($internal_user_id > 0 && isset($entity->uid) && absint($entity->uid) === $internal_user_id) {
            return true;
        }
        return isset($_SESSION['wp-wpjobportal']['resumeid'])
            && absint($_SESSION['wp-wpjobportal']['resumeid']) === $resume_id;
    }

    /**
     * Whether a field that holds this file is shown to the current user, by the rule the
     * pages use: a signed-in portal user sees fields with published = 1, anyone else
     * (visitors, and WordPress users without a portal role) fields with isvisitorpublished = 1.
     * A file whose field no longer exists is not shown to anyone but the owner and the admin.
     *
     * @param string $upload_for company, job, resume or user.
     * @param string $params     The record's saved custom-field values (JSON, keyed by field).
     * @param string $file_name  Cleaned basename.
     * @return bool
     */
    private static function custom_file_field_is_visible($upload_for, $params, $file_name) {
        $fieldfor = array('company' => 1, 'job' => 2, 'resume' => 3, 'user' => 4);
        if (!isset($fieldfor[$upload_for]) || !is_string($params) || $params === '') {
            return false;
        }
        $decoded = json_decode($params, true);
        if (!is_array($decoded)) {
            return false;
        }
        $column = self::current_internal_user_id() > 0 ? 'published' : 'isvisitorpublished';
        foreach ($decoded as $field => $value) {
            if (!is_string($field) || $field === '' || !self::array_contains_filename(array($value), $file_name)) {
                continue;
            }
            $visible = wpjobportaldb::get_var(wpjobportal::$_db->prepare(
                "SELECT `" . $column . "`
                 FROM `" . wpjobportal::$_db->prefix . "wj_portal_fieldsordering`
                 WHERE field = %s AND fieldfor = %d",
                $field,
                $fieldfor[$upload_for]
            ));
            if ($visible !== null && (int) $visible === 1) {
                return true;
            }
        }
        return false;
    }

    /**
     * Apply the configured resume contact-detail policy to a resume object.
     *
     * @param mixed $resume_id      Resume record ID.
     * @param bool  $record_denial  Whether to retain a privacy-safe denial.
     * @return bool
     */
    private static $resume_rows = array();

    private static function resume_row($resume_id) {
        static $listening = false;
        if (!$listening) {
            $listening = true;
            add_filter('query', function ($query) {
                if (self::$resume_rows && preg_match('/^\s*(UPDATE|DELETE|REPLACE|INSERT)\b[^;]*wj_portal_resume(?![a-z0-9_])/i', (string) $query)) {
                    self::$resume_rows = array();
                }
                return $query;
            });
        }
        if (!array_key_exists($resume_id, self::$resume_rows)) {
            self::$resume_rows[$resume_id] = wpjobportaldb::get_row(wpjobportal::$_db->prepare(
                "SELECT id, uid, status, searchable
                 FROM `" . wpjobportal::$_db->prefix . "wj_portal_resume`
                 WHERE id = %d",
                $resume_id
            ));
        }
        return self::$resume_rows[$resume_id];
    }

    public static function can_access_resume($resume_id, $record_denial = true) {
        if (!is_numeric($resume_id) || absint($resume_id) < 1) {
            return self::deny('resume', 'invalid_object', $record_denial);
        }

        // P-7: an applicant card asks this several times for the same resume; read the row once per
        // request, and again after anything writes to the resume table
        $resume = self::resume_row(absint($resume_id));
        if (!$resume) {
            return self::deny('resume', 'object_not_found', $record_denial);
        }

        if (current_user_can('manage_options')) {
            return true;
        }

        $internal_user_id = self::current_internal_user_id();
        if ($internal_user_id > 0 && absint($resume->uid) === $internal_user_id) {
            return true;
        }

        // Visitor-created resumes are associated with a server-side session
        // until the visitor completes or abandons the application.
        if (isset($_SESSION['wp-wpjobportal']['resumeid'])
            && absint($_SESSION['wp-wpjobportal']['resumeid']) === absint($resume_id)
        ) {
            return true;
        }

        // Audit 40: a resume a visitor made while applying (no owner) is never a
        // published resume, even when its Searchable box was left ticked; the admin,
        // the visitor and the employers whose job received it are let in above and below.
        $is_public_resume = (int) $resume->status === 1 && (int) $resume->searchable === 1 && absint($resume->uid) > 0;
        $contact_policy = absint(
            wpjobportal::$_config->getConfigValue('resume_contact_detail')
        );

        if ($contact_policy === 1 && $is_public_resume) {
            return true;
        }

        $user = WPJOBPORTALincluder::getObjectClass('user');
        $is_employer = is_object($user) && $user->isemployer();
        if ($contact_policy === 2 && $is_employer && $is_public_resume) {
            return true;
        }

        // B3: "Paid access only" with nothing to pay (no credits add-on, Free
        // mode, a per-listing price of 0, or no package for the user's role)
        // shows the contact details on the resume page, so the PDF and print
        // copies follow the same rule instead of refusing.
        if ($contact_policy === 3 && $is_public_resume && self::resume_contact_is_free($internal_user_id)) {
            return true;
        }

        // An employer always reaches the resumes that applied to their own jobs
        // or that they already unlocked. Quick-apply and visitor resumes are
        // never searchable, so the contact-detail policy cannot cover them.
        // Security (2.9.4, recheck 15 Dec 2026): an account the admin disabled gets no resume through a
        // link (an application, an unlock, an add-on's team); published resumes follow the settings above.
        if (is_object($user) && $user->isdisabled()) {
            return self::deny('resume', 'object_access_denied', $record_denial);
        }

        if ($is_employer
            && self::employer_has_resume_relationship(absint($resume_id), $internal_user_id)
        ) {
            return true;
        }

        if ((bool) apply_filters(
            'wpjobportal_authorization_resume',
            false,
            absint($resume_id),
            get_current_user_id()
        )) {
            return true;
        }

        return self::deny('resume', 'object_access_denied', $record_denial);
    }

    /**
     * Whether the current user may open a resume's page (Patchstack 38700).
     *
     * A published resume (approved, searchable, with an owner) may be opened by
     * anyone the resume settings let in; its contact details stay under their own
     * rule. Any other resume - not searchable, not approved, or made by a visitor
     * while applying - only by the administrator, its owner, the visitor's own
     * session, an employer whose job received it or who unlocked it, and add-ons
     * that authorize it: everyone can_access_resume() lets in.
     *
     * @param int $resume_id Resume id.
     * @return bool
     */
    public static function can_view_resume($resume_id) {
        if (!is_numeric($resume_id) || absint($resume_id) < 1) {
            return false;
        }
        if (current_user_can('manage_options')) {
            return true;
        }
        $resume = self::resume_row(absint($resume_id));
        if (!$resume) {
            return false;
        }
        if ((int) $resume->status === 1 && (int) $resume->searchable === 1 && absint($resume->uid) > 0) {
            return true;
        }
        return self::can_access_resume(absint($resume_id), false);
    }

    /**
     * Return privacy-safe authorization diagnostics.
     *
     * @return array
     */
    public static function get_status() {
        $stats = get_option(self::STATS_OPTION, array());
        if (!is_array($stats)) {
            $stats = array();
        }

        return array(
            'protected_routes' => 3,
            'denied' => isset($stats['denied']) ? absint($stats['denied']) : 0,
            'last_denied_at' => isset($stats['last_denied_at'])
                ? sanitize_text_field($stats['last_denied_at'])
                : '',
            'last_resource' => isset($stats['last_resource'])
                ? sanitize_key($stats['last_resource'])
                : '',
            'last_reason' => isset($stats['last_reason'])
                ? sanitize_key($stats['last_reason'])
                : '',
        );
    }

    /**
     * @return int
     */
    /**
     * Whether "Paid access only" has nothing to charge for resume contact
     * details. Same cases as the resume page (resume model getResumeById).
     *
     * @param int $internal_user_id
     * @return bool
     */
    private static function resume_contact_is_free($internal_user_id) {
        if (!in_array('credits', wpjobportal::$_active_addons)) {
            return true;
        }
        $submission_type = (int) wpjobportal::$_config->getConfigValue('submission_type');
        if ($submission_type === 1) {
            return true;
        }
        if ($submission_type === 2) {
            return (float) wpjobportal::$_config->getConfigValue('job_viewresumecontact_price_perlisting') <= 0;
        }
        if ($submission_type === 3) {
            if ($internal_user_id < 1) {
                return false;
            }
            $credits = WPJOBPORTALincluder::getJSModel('credits');
            return is_object($credits) && method_exists($credits, 'checkIfPackageDefinedForUserRole')
                && (int) $credits->checkIfPackageDefinedForUserRole($internal_user_id) === 0;
        }

        return false;
    }

    private static function current_internal_user_id() {
        $user = WPJOBPORTALincluder::getObjectClass('user');
        if (!is_object($user)) {
            return 0;
        }

        return absint($user->uid());
    }

    /**
     * @param int $resume_id
     * @param int $employer_id
     * @return bool
     */
    private static function employer_has_resume_relationship($resume_id, $employer_id) {
        if ($resume_id < 1 || $employer_id < 1) {
            return false;
        }

        // Security (2.9.4, Patchstack 14 Dec 2026): only an application the employer still sees
        // (status 1, sent) counts. A withdrawn (4) or unpaid (3) one is not in their applicant
        // list, so it must not open the candidate's current resume and files either.
        $query = wpjobportal::$_db->prepare(
            "SELECT COUNT(jobapply.id)
             FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` AS jobapply
             INNER JOIN `" . wpjobportal::$_db->prefix . "wj_portal_jobs` AS job
                ON job.id = jobapply.jobid
             WHERE job.uid = %d
               AND jobapply.cvid = %d
               AND jobapply.status = 1",
            $employer_id,
            $resume_id
        );
        if (absint(wpjobportaldb::get_var($query)) > 0) {
            return true;
        }

        $query = wpjobportal::$_db->prepare(
            "SELECT COUNT(id)
             FROM `" . wpjobportal::$_db->prefix . "wj_portal_employer_view_resume`
             WHERE uid = %d
               AND resumeid = %d",
            $employer_id,
            $resume_id
        );

        return absint(wpjobportaldb::get_var($query)) > 0;
    }

    /**
     * @param string $upload_for
     * @param int    $entity_id
     * @return object|null
     */
    private static function get_custom_file_entity($upload_for, $entity_id) {
        if ($upload_for === 'company') {
            $query = wpjobportal::$_db->prepare(
                "SELECT uid, status, params
                 FROM `" . wpjobportal::$_db->prefix . "wj_portal_companies`
                 WHERE id = %d",
                $entity_id
            );
        } elseif ($upload_for === 'job') {
            $today = current_time('Y-m-d');
            $query = wpjobportal::$_db->prepare(
                "SELECT uid, status, params,
                    CASE
                        WHEN status = 1
                         AND startpublishing < DATE_ADD(%s, INTERVAL 1 DAY)
                         AND stoppublishing >= %s
                        THEN 1 ELSE 0
                    END AS is_public
                 FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobs`
                 WHERE id = %d",
                $today,
                $today,
                $entity_id
            );
        } elseif ($upload_for === 'resume') {
            $query = wpjobportal::$_db->prepare(
                "SELECT uid, status, searchable, params
                 FROM `" . wpjobportal::$_db->prefix . "wj_portal_resume`
                 WHERE id = %d",
                $entity_id
            );
        } else {
            $query = wpjobportal::$_db->prepare(
                "SELECT id, params
                 FROM `" . wpjobportal::$_db->prefix . "wj_portal_users`
                 WHERE id = %d",
                $entity_id
            );
        }

        return wpjobportaldb::get_row($query);
    }

    /**
     * @param string $file_name
     * @param string $params
     * @return bool
     */
    private static function filename_is_referenced($file_name, $params) {
        if (!is_string($params) || $params === '') {
            return false;
        }

        $decoded = json_decode($params, true);
        if (!is_array($decoded)) {
            return false;
        }

        return self::array_contains_filename($decoded, $file_name);
    }

    /**
     * @param array  $values
     * @param string $file_name
     * @return bool
     */
    private static function array_contains_filename($values, $file_name) {
        foreach ($values as $value) {
            if (is_array($value) && self::array_contains_filename($value, $file_name)) {
                return true;
            }

            if (is_string($value)) {
                $candidate = sanitize_file_name(
                    wpjobportalphplib::wpJP_basename(
                        htmlspecialchars_decode($value, ENT_QUOTES)
                    )
                );
                if ($candidate !== '' && hash_equals($file_name, $candidate)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param string $resource
     * @param string $reason
     * @param bool   $record
     * @return false
     */
    private static function deny($resource, $reason, $record) {
        if (!$record) {
            return false;
        }

        $stats = get_option(self::STATS_OPTION, array());
        if (!is_array($stats)) {
            $stats = array();
        }

        $stats = array(
            'denied' => isset($stats['denied']) ? absint($stats['denied']) + 1 : 1,
            'last_denied_at' => current_time('mysql', true),
            'last_resource' => sanitize_key($resource),
            'last_reason' => sanitize_key($reason),
        );

        if (get_option(self::STATS_OPTION, null) === null) {
            add_option(self::STATS_OPTION, $stats, '', 'no');
        } else {
            update_option(self::STATS_OPTION, $stats, false);
        }

        if (class_exists('WPJOBPORTAL_Audit_Service')) {
            WPJOBPORTAL_Audit_Service::record(
                'sensitive_download_denied',
                'warning',
                array(
                    'resource' => sanitize_key($resource),
                    'reason' => sanitize_key($reason),
                )
            );
        }

        return false;
    }
}
