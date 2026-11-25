<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * Jobs › Categories › Job types (design 4).
 * Drawn by WPJOBPORTAL_Admin_Lookup_UI; the module's model loads the rows and its tasks do the work.
 */
WPJOBPORTAL_Admin_Lookup_UI::render(array(
    // Header ⋯ menu: where these values are used.
    'more' => array(__('Job Form Fields', 'wp-job-portal') => admin_url('admin.php?page=wpjobportal_fieldordering&ff=2'), __('View “Jobs by Type” on the Site', 'wp-job-portal') => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'jobsbytypes'))),
    'page' => 'wpjobportal_jobtype', 'form' => 'formjobtype', 'nonce' => 'wpjobportal_job_type_nonce',
    'title' => __('Job Types', 'wp-job-portal'), 'noun' => __('job type', 'wp-job-portal'), 'nouns' => __('job types', 'wp-job-portal'), 'noun_title' => __('Job Type', 'wp-job-portal'),
    'crumbs' => array(array(__('Jobs', 'wp-job-portal'), admin_url('admin.php?page=wpjobportal_job'))),
    'label' => 'title', 'published' => 'isactive', 'default_for' => 'jobtypes', 'default' => 'isdefault',
    'search' => array('title', isset(wpjobportal::$_data['filter']['title']) ? wpjobportal::$_data['filter']['title'] : '', __('Search job types', 'wp-job-portal')),
    // The colour shows as the row's dot and Used by bar (it is edited in the side panel).
    'table' => 'jobtypes', 'module' => 'jobtype', 'can_delete' => 'jobTypeCanDelete', 'can_unpublish' => 'jobTypeCanUnpublish', 'colour' => 'color',
    'used_by' => array(
        array('table' => 'jobs', 'column' => 'jobtype', 'label' => _n_noop('%s job', '%s jobs', 'wp-job-portal'), 'link' => 'admin.php?page=wpjobportal_job&type=%d'),
        array('table' => 'resume', 'column' => 'jobtype', 'label' => _n_noop('%s resume', '%s resumes', 'wp-job-portal')),
    ),
));
