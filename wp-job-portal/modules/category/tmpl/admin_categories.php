<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * Jobs › Categories (design 4).
 * Drawn by WPJOBPORTAL_Admin_Lookup_UI; the module's model loads the rows and its tasks do the work.
 */
WPJOBPORTAL_Admin_Lookup_UI::render(array(
    // Header ⋯ menu: where these values are used.
    'more' => array(__('Job Form Fields', 'wp-job-portal') => admin_url('admin.php?page=wpjobportal_fieldordering&ff=2'), __('View “Jobs by Category” on the Site', 'wp-job-portal') => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'jobsbycategories'))),
    'page' => 'wpjobportal_category', 'form' => 'formcategory', 'nonce' => 'wpjobportal_category_nonce',
    'title' => __('Categories', 'wp-job-portal'), 'noun' => __('category', 'wp-job-portal'), 'nouns' => __('categories', 'wp-job-portal'), 'noun_title' => __('Category', 'wp-job-portal'),
    'crumbs' => array(array(__('Jobs', 'wp-job-portal'), admin_url('admin.php?page=wpjobportal_job'))),
    'label' => 'cat_title', 'published' => 'isactive', 'default_for' => 'categories', 'default' => 'isdefault',
    'search' => array('searchname', isset(wpjobportal::$_data['filter']['searchname']) ? wpjobportal::$_data['filter']['searchname'] : '', __('Search categories', 'wp-job-portal')),
    'table' => 'categories', 'module' => 'category', 'can_delete' => 'categoryCanDelete', 'can_unpublish' => 'categoryCanUnpublish',
    'used_by' => array(
        array('table' => 'jobs', 'column' => 'jobcategory', 'label' => _n_noop('%s job', '%s jobs', 'wp-job-portal'), 'link' => 'admin.php?page=wpjobportal_job&cat=%d'),
        array('table' => 'resume', 'column' => 'job_category', 'label' => _n_noop('%s resume', '%s resumes', 'wp-job-portal')),
    ),
));
