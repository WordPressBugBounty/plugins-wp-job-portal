<?php
if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALshortcodes {

    /**
     * A colour from a shortcode attribute, for the widget's inline CSS.
     *
     * Security (2.9.2): the colour attributes (titlecolor, backgroundcolor, bordercolor, datalabelcolor,
     * datavaluecolor) were written into the CSS as they were, so anyone who may write a post could put
     * any CSS on the page ("red;position:fixed;..."). Only a colour is kept: #hex, rgb()/rgba(),
     * hsl()/hsla() with numbers, or a colour name; anything else becomes '' (the widget's own colour).
     *
     * @param mixed $wpjobportal_value Attribute value.
     * @return string
     */
    private function cssColor($wpjobportal_value) {
        $wpjobportal_value = trim((string) $wpjobportal_value);
        if ($wpjobportal_value === '') {
            return '';
        }
        if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $wpjobportal_value)
            || preg_match('/^(?:rgb|rgba|hsl|hsla)\(\s*[0-9.%\s,\/]+\)$/i', $wpjobportal_value)
            || preg_match('/^[a-zA-Z]{3,30}$/', $wpjobportal_value)) {
            return $wpjobportal_value;
        }
        return '';
    }

    function __construct() {

        add_shortcode('wpjobportal_employer_controlpanel', array($this, 'show_employer_controlpanel'));
        add_shortcode('wpjobportal_jobseeker_controlpanel', array($this, 'show_jobseeker_controlpanel'));

        add_shortcode('wpjobportal_job_search', array($this, 'show_job_search'));
        add_shortcode('wpjobportal_job', array($this, 'show_job'));

        add_shortcode('wpjobportal_job_categories', array($this, 'show_job_categories'));
        add_shortcode('wpjobportal_job_types', array($this, 'show_job_types'));
        add_shortcode('wpjobportal_my_appliedjobs', array($this, 'show_my_appliedjobs'));
        add_shortcode('wpjobportal_my_companies', array($this, 'show_my_companies'));

        add_shortcode('wpjobportal_my_departments', array($this, 'show_my_departments'));
        add_shortcode('wpjobportal_my_jobs', array($this, 'show_my_jobs'));
        add_shortcode('wpjobportal_my_resumes', array($this, 'show_my_resumes'));
        add_shortcode('wpjobportal_add_company', array($this, 'show_add_company'));
        add_shortcode('wpjobportal_add_department', array($this, 'show_add_department'));
        add_shortcode('wpjobportal_add_job', array($this, 'show_add_job'));
        add_shortcode('wpjobportal_add_resume', array($this, 'show_add_resume'));
        add_shortcode('wpjobportal_employer_registration', array($this, 'show_employer_registration'));
        add_shortcode('wpjobportal_jobseeker_registration', array($this, 'show_jobseeker_registration'));
        add_shortcode('wpjobportal_registration', array($this, 'show_registration'));

        add_shortcode('wpjobportal_jobseeker_my_stats', array($this, 'show_jobseeker_my_stats'));
        add_shortcode('wpjobportal_employer_my_stats', array($this, 'show_employer_my_stats'));
        add_shortcode('wpjobportal_login_page', array($this, 'show_login_page'));
        /**
        * @param wp job portal widgets Shortcdes
        * Support Blog template
        * add_shortcodes widget
        */
        add_shortcode('wpjobportal_jobs', array($this, 'show_job')); // same list as [wpjobportal_job]; show_jobs() never existed
        add_shortcode('wpjobportal_resumes', array($this, 'show_resumes'));
        add_shortcode('wpjobportal_companies', array($this, 'show_companies'));
        add_shortcode('wpjobportal_searchjob', array($this, 'show_searchjob'));
        add_shortcode('wpjobportal_searchresume', array($this, 'show_searchresume'));
        add_shortcode('wpjobportal_jobbycategory', array($this, 'show_jobbycategory'));
        add_shortcode('wpjobportal_jobbytypes', array($this, 'show_jobbytypes'));
        add_shortcode('wpjobportal_jobstats', array($this, 'show_jobstats'));
        add_shortcode('wpjobportal_jobsbycities', array($this, 'show_jobsbycity'));
        add_shortcode('wpjobportal_jobsbystate', array($this, 'show_jobsbystate'));
        add_shortcode('wpjobportal_jobsbycountries', array($this, 'show_jobsbycountries'));
        add_shortcode('wpjobportal_jobsonmap', array($this, 'show_jobsonmap'));

    }

    function show_employer_controlpanel($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'employer',
            'wpjobportallt' => 'controlpanel',
        );

        $wpjobportal_default_short_code_options = array(
            'hide_profile_section' => '',
            'hide_graph' => '',
            'hide_recent_applications' => '',
            'hide_stat_boxes' => '',
            'hide_invoices' => '',
        );

        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        $shortcode_options = shortcode_atts($wpjobportal_default_short_code_options, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }

        if(isset(wpjobportal::$_data['shortcode_options']) && !empty(wpjobportal::$_data['shortcode_options'])){
            wpjobportal::$_data['shortcode_options'] += $shortcode_options;
        }else{
            wpjobportal::$_data['shortcode_options'] = $shortcode_options;
        }

        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'employer');
            $wpjobportal_layout = WPJOBPORTALrequest::getLayout('wpjobportallt', null, 'controlpanel');
            $wpjobportal_employerarray = array('addcompany', 'mycompanies', 'adddepartment', 'mydepartments', 'addfolder', 'myfolders', 'addjob', 'myjobs');
            $wpjobportal_isouruser = WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser();
            $wpjobportal_isguest = WPJOBPORTALincluder::getObjectClass('user')->isguest();
            $wpjobportal_bound = wpjobportal::$_common->userBoundToAnotherArea('employer');
            if ($wpjobportal_bound) {
                /*
                 * Somebody who belongs to another part of the product. They
                 * hold no portal role, so the test below reads them as a
                 * newcomer and offers the role picker; choosing one would make
                 * them something they are not. A recruiting team member is not
                 * turned away here - this panel is where their work lives.
                 */
                WPJOBPORTALlayout::getBoundElsewhereMsg($wpjobportal_bound);
            } elseif (in_array($wpjobportal_layout, $wpjobportal_employerarray) && $wpjobportal_isouruser == false && $wpjobportal_isguest == false) {
                WPJOBPORTALincluder::include_file('newinwpjobportal', 'common');
            } else {
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
            }
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_jobseeker_controlpanel($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'jobseeker',
            'wpjobportallt' => 'controlpanel',
        );

        $wpjobportal_default_short_code_options = array(
            'hide_profile_section' => '',
            'hide_graph' => '',
            'hide_job_applies' => '',
            'hide_newest_jobs' => '',
            'hide_stat_boxes' => '',
            'hide_invoices' => '',
        );

        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        $shortcode_options = shortcode_atts($wpjobportal_default_short_code_options, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }

        if(isset(wpjobportal::$_data['shortcode_options']) && !empty(wpjobportal::$_data['shortcode_options'])){
            wpjobportal::$_data['shortcode_options'] += $shortcode_options;
        }else{
            wpjobportal::$_data['shortcode_options'] = $shortcode_options;
        }

        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'jobseeker');
            $wpjobportal_layout = WPJOBPORTALrequest::getLayout('wpjobportallt', null, 'controlpanel');
            $wpjobportal_jobseekerarray = array('myresumes','myappliedjobs');
            $wpjobportal_isouruser = WPJOBPORTALincluder::getObjectClass('user')->isWPJOBPortalUser();
            $wpjobportal_isguest = WPJOBPORTALincluder::getObjectClass('user')->isguest();
            $wpjobportal_bound = wpjobportal::$_common->userBoundToAnotherArea('jobseeker');
            if ($wpjobportal_bound) {
                // See the employer panel above: a person who already belongs
                // somewhere is not a newcomer to be given a role.
                WPJOBPORTALlayout::getBoundElsewhereMsg($wpjobportal_bound);
            } elseif (in_array($wpjobportal_layout, $wpjobportal_jobseekerarray) && $wpjobportal_isouruser == false && $wpjobportal_isguest == false) {
                WPJOBPORTALincluder::include_file('newinwpjobportal', 'common');
            } else {
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
            }
        }
        unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_job_search($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'jobsearch',
            'wpjobportallt' => 'jobsearch',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'jobsearch');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
        unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_job($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'job',
            'wpjobportallt' => 'jobs',
            'show_only_featured_jobs' => '0',
        );

        $wpjobportal_default_short_code_options = array(
            'no_of_jobs' => '',
            'hide_filter' => '',
            'hide_filter_job_title' => '',
            'hide_filter_job_location' => '',
            'hide_company_logo' => '',
            'hide_company_name' => '',

            'companies' => '',
            'categories' => '',
            'types' => '',
            'locations' => '',
            'ids' => '',
            'careerlevels' => '',
            'jobstatuses' => '',
            'tags' => '',
            'sorting' => '',
        );

        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        $shortcode_options = shortcode_atts($wpjobportal_default_short_code_options, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }

        if(isset(wpjobportal::$_data['shortcode_options']) && !empty(wpjobportal::$_data['shortcode_options'])){
            wpjobportal::$_data['shortcode_options'] += $shortcode_options;
        }else{
            wpjobportal::$_data['shortcode_options'] = $shortcode_options;
        }

        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'job');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
        unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_job_categories($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'job',
            'wpjobportallt' => 'jobsbycategories',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'job');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_job_types($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'job',
            'wpjobportallt' => 'jobsbytypes',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'job');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_my_appliedjobs($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'jobapply',
            'wpjobportallt' => 'myappliedjobs',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'jobapply');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_my_companies($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        if(in_array('multicompany', wpjobportal::$_active_addons)){
            $wpjobportal_mod = "multicompany";
        }else{
            $wpjobportal_mod = "company";
        }
        $wpjobportal_defaults = array(
            'wpjobportalme' => $wpjobportal_mod,
            'wpjobportallt' => 'mycompanies',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'company');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }


    function show_my_departments($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'departments',
            'wpjobportallt' => 'mydepartments',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'departments');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_my_jobs($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'job',
            'wpjobportallt' => 'myjobs',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'job');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_my_resumes($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'resume',
            'wpjobportallt' => 'myresumes',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'resume');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_add_company($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        if(in_array('multicompany', wpjobportal::$_active_addons)){
            $wpjobportal_mod = "multicompany";
        }else{
            $wpjobportal_mod = "company";
        }
        $wpjobportal_defaults = array(
            'wpjobportalme' => $wpjobportal_mod,
            'wpjobportallt' => 'addcompany',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'company');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }



    function show_add_department($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'departments',
            'wpjobportallt' => 'adddepartment',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'departments');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_add_job($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'job',
            'wpjobportallt' => 'addjob',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'job');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_add_resume($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        if(in_array('multiresume', wpjobportal::$_active_addons)){
            $wpjobportal_mod = "multiresume";
        }else{
            $wpjobportal_mod = "resume";
        }
        $wpjobportal_defaults = array(
            'wpjobportalme' => $wpjobportal_mod,
            'wpjobportallt' => 'addresume',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'resume');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }



    function show_employer_registration($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'user',
            'wpjobportallt' => 'regemployer',
        );
        $wpjobportal_default_shortcode_options = array(
            'hide' => '',
            'hide_role' => '',
            'show_header' => '1',
            'show_title' => '1',
            'button_text' => '',
            'redirect_url' => '',
            'class' => '',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        $wpjobportal_shortcode_options = $this->sanitizeRegistrationShortcodeOptions(
            shortcode_atts($wpjobportal_default_shortcode_options, $raw_args),
            1
        );
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        if(isset(wpjobportal::$_data['shortcode_options']) && !empty(wpjobportal::$_data['shortcode_options'])){
            wpjobportal::$_data['shortcode_options'] += $wpjobportal_shortcode_options;
        }else{
            wpjobportal::$_data['shortcode_options'] = $wpjobportal_shortcode_options;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'user');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_registration($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'user',
            'wpjobportallt' => 'userregister',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'user');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
        unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_jobseeker_registration($raw_args, $wpjobportal_content = null) {
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'user',
            'wpjobportallt' => 'regjobseeker',
        );
        $wpjobportal_default_shortcode_options = array(
            'hide' => '',
            'hide_role' => '',
            'show_header' => '1',
            'show_title' => '1',
            'button_text' => '',
            'redirect_url' => '',
            'class' => '',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        $wpjobportal_shortcode_options = $this->sanitizeRegistrationShortcodeOptions(
            shortcode_atts($wpjobportal_default_shortcode_options, $raw_args),
            2
        );
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        if(isset(wpjobportal::$_data['shortcode_options']) && !empty(wpjobportal::$_data['shortcode_options'])){
            wpjobportal::$_data['shortcode_options'] += $wpjobportal_shortcode_options;
        }else{
            wpjobportal::$_data['shortcode_options'] = $wpjobportal_shortcode_options;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'user');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_jobseeker_my_stats($raw_args, $wpjobportal_content = null){
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'jobseeker',
            'wpjobportallt' => 'mystats',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'jobseeker');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_employer_my_stats($raw_args, $wpjobportal_content = null){
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'employer',
            'wpjobportallt' => 'mystats',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'employer');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_login_page($raw_args, $wpjobportal_content = null){
        //default set of parameters for the front end shortcodes
        ob_start();
        $wpjobportal_defaults = array(
            'wpjobportalme' => 'wpjobportal',
            'wpjobportallt' => 'login',
        );
        $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $raw_args);
        if(isset(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args'])){
            wpjobportal::$_data['sanitized_args'] += $wpjobportal_sanitized_args;
        }else{
            wpjobportal::$_data['sanitized_args'] = $wpjobportal_sanitized_args;
        }
        $wpjobportal_pageid = get_the_ID();
        wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } elseif (WPJOBPORTALincluder::getObjectClass('user')->isdisabled()) { // handling for the user disabled
            WPJOBPORTALlayout::getUserDisabledMsg();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme', null, 'wpjobportal');
            wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
            WPJOBPORTALincluder::include_file($wpjobportal_module);
        }
                unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_searchjob($raw_args, $wpjobportal_content = null) {

        ob_start();

        $wpjobportal_defaults = array(
            'title' => esc_html(__('Search Job', 'wp-job-portal')),
            'showtitle' => '1',
            'jobtitle' => '1',
            'category' => '1',
            'jobtype' => '1',
            'jobstatus' => '1',
            'salaryrange' => '1',
            'shift' => '1',
            'duration' => '1',
            'startpublishing' => '1',
            'stoppublishing' => '1',
            'company' => '1',
            'address' => '1',
            'columnperrow' => '1',
        );

        $wpjobportal_arr = (object) shortcode_atts($wpjobportal_defaults, $raw_args);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            if($wpjobportal_module != null){
                $wpjobportal_pageid = get_the_ID();
                wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
                wpjobportal::wpjobportal_addStyleSheets();
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
                $wpjobportal_content .= ob_get_clean();
                return $wpjobportal_content;
            }
            $wpjobportal_modules_html = WPJOBPORTALincluder::getJSModel('jobsearch')->getSearchJobs_Widget($wpjobportal_arr->title, $wpjobportal_arr->showtitle, $wpjobportal_arr->jobtitle, $wpjobportal_arr->category, $wpjobportal_arr->jobtype, $wpjobportal_arr->jobstatus, $wpjobportal_arr->salaryrange, $wpjobportal_arr->shift, $wpjobportal_arr->duration, $wpjobportal_arr->startpublishing, $wpjobportal_arr->stoppublishing, $wpjobportal_arr->company, $wpjobportal_arr->address, $wpjobportal_arr->columnperrow);
            echo wp_kses((string) $wpjobportal_modules_html, WPJOBPORTAL_ALLOWED_TAGS);
        }
        unset(wpjobportal::$_data['sanitized_args']);
        unset(wpjobportal::$_data['shortcode_options']);
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_resumes($raw_args, $wpjobportal_content = null) {
        // Security (2.9.4, map F8): follows "Allow Resume Search" like the resume list. Nothing is shown when it says no.
        if (!wpjobportal::$_common->resumesAreVisible('visitorview_emp_resumesearch')) {
            return '';
        }

        ob_start();

        $wpjobportal_defaults = array(
            'title' => esc_html(__('Resumes', 'wp-job-portal')),
            'typeofresume' => '1',
            'showtitle' => '1',
            'applicationtitle' => '1',
            'name' => '1',
            'category' => '1',
            'jobtype' => '1',
            'experience' => '1',
            'available' => '1',
            'gender' => '1',
            'nationality' => '1',
            'location' => '1',
            'posted' => '1',
            'noofresume' => '5',
            'listingstyle' => '1',
            'boxstyle' => '1',
            'fieldcolumn' => '1',
            'moduleheight' => '400',
            'resumeheight' => '250',
            'logowidth' => '150',
            'logoheight' => '90',
            'resumephoto' => '1',
            'nofresumedesktop' => '1',
            'nofresumetablet' => '1',
            'topmargin' => '10',
            'leftmargin' => '10',
            'titlecolor' => '',
            'titleborderbottom' => '',
            'backgroundcolor' => '',
            'bordercolor' => '',
            'datalabelcolor' => '',
            'datavaluecolor' => '',
        );

        $wpjobportal_arr = (object) shortcode_atts($wpjobportal_defaults, $raw_args);
        $wpjobportal_arr->subcategory = 0;

        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            if($wpjobportal_module != null){
                $wpjobportal_pageid = get_the_ID();
                wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
                wpjobportal::wpjobportal_addStyleSheets();
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
                $wpjobportal_content .= ob_get_clean();
                return $wpjobportal_content;
            }
            //Frontend HTML starts -----------
            $wpjobportal_mod = 'fd';
            if ($wpjobportal_arr->typeofresume == 1) {
                $wpjobportal_mod = 'newestresume';
            } elseif ($wpjobportal_arr->typeofresume == 2) {
                $wpjobportal_mod = 'topresume';
            }  elseif ($wpjobportal_arr->typeofresume == 4) {
                $wpjobportal_mod = 'featuredresume';
            }

            $wpjobportal_layoutName = $wpjobportal_mod . uniqid();

            if ($wpjobportal_arr->typeofresume != 0) {

                $wpjobportal_resumes = WPJOBPORTALincluder::getJSModel('resume')->getResumes_Widget($wpjobportal_arr->typeofresume, $wpjobportal_arr->noofresume);
                // parameters [for later use]
                $speedTest = '';
                $sliding = '';
                $consecutivesliding = '';
                $slidingdirection = '';
                $wpjobportal_separator = '';

                $wpjobportal_modules_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->listModuleResumes($wpjobportal_layoutName, $wpjobportal_resumes, $wpjobportal_arr->noofresume, $wpjobportal_arr->applicationtitle, $wpjobportal_arr->name, $wpjobportal_arr->experience, $wpjobportal_arr->available, $wpjobportal_arr->gender, $wpjobportal_arr->nationality, $wpjobportal_arr->location, $wpjobportal_arr->category, $wpjobportal_arr->subcategory, $wpjobportal_arr->jobtype, $wpjobportal_arr->posted, $wpjobportal_separator, $wpjobportal_arr->moduleheight, $wpjobportal_arr->resumeheight, $wpjobportal_arr->topmargin, $wpjobportal_arr->leftmargin, $wpjobportal_arr->logowidth, $wpjobportal_arr->logoheight, $wpjobportal_arr->fieldcolumn, $wpjobportal_arr->listingstyle, $wpjobportal_arr->title, $wpjobportal_arr->showtitle, $speedTest, $sliding, $consecutivesliding, $slidingdirection, $wpjobportal_arr->resumephoto, $wpjobportal_arr->nofresumedesktop, $wpjobportal_arr->nofresumetablet, $wpjobportal_arr->boxstyle);
                echo wp_kses((string) $wpjobportal_modules_html, WPJOBPORTAL_ALLOWED_TAGS);
                $wpjobportal_classname = $wpjobportal_layoutName;

                $wpjobportal_color1 = $this->cssColor($wpjobportal_arr->titlecolor);
                $wpjobportal_color2 = $this->cssColor($wpjobportal_arr->titleborderbottom);
                $wpjobportal_color3 = $this->cssColor($wpjobportal_arr->backgroundcolor);
                $wpjobportal_color4 = $this->cssColor($wpjobportal_arr->bordercolor);
                $wpjobportal_color5 = $this->cssColor($wpjobportal_arr->datalabelcolor);
                $wpjobportal_color6 = $this->cssColor($wpjobportal_arr->datavaluecolor);

                $echo_style = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->perpareStyleSheet($wpjobportal_classname , $wpjobportal_color1 , $wpjobportal_color2 , $wpjobportal_color3 , $wpjobportal_color4 , $wpjobportal_color5 , $wpjobportal_color6 );
                echo wp_kses($echo_style, WPJOBPORTAL_ALLOWED_TAGS);
            }
        }

        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_companies($raw_args, $wpjobportal_content = null) {

        ob_start();

        $wpjobportal_defaults = array(
            'title' => esc_html(__('Companies', 'wp-job-portal')),
            'companytype' => '1',
            'showtitle' => '1',
            'companylogo' => '1',
            'category' => '1',
            'location' => '1',
            'posted' => '1',
            'noofcompanies' => '5',
            'listingstyle' => '1',
            'boxstyle' => '1',
            'fieldcolumn' => '1',
            'moduleheight' => '400',
            'companyheight' => '250',
            'complogowidth' => '150',
            'complogoheight' => '90',
            'nofcompanies' => '1',
            'nofcompaniesrowtab' => '1',
            'topmargin' => '10',
            'leftmargin' => '10',
            'titlecolor' => '',
            'titleborderbottom' => '',
            'backgroundcolor' => '',
            'bordercolor' => '',
            'datalabelcolor' => '',
            'datavaluecolor' => '',
        );

        $wpjobportal_arr = (object) shortcode_atts($wpjobportal_defaults, $raw_args);

        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            if($wpjobportal_module != null){
                $wpjobportal_pageid = get_the_ID();
                wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
                wpjobportal::wpjobportal_addStyleSheets();
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
                $wpjobportal_content .= ob_get_clean();
                return $wpjobportal_content;
            }
            $wpjobportal_mod = 'abc';
            if ($wpjobportal_arr->companytype == 2) {
                $wpjobportal_mod = 'featuredcompany';
            }
            $wpjobportal_layoutName = $wpjobportal_mod . uniqid();

            if ($wpjobportal_arr->companytype != 0) {

                $wpjobportal_companies = WPJOBPORTALincluder::getJSModel('company')->getCompanies_Widget($wpjobportal_arr->companytype, $wpjobportal_arr->noofcompanies);
                //parameters [for later use]
                $wpjobportal_theme = '';
                $wpjobportal_jobwidth = '';
                $wpjobportal_jobfloat = '';
                $speedTest = '';
                $sliding = '';
                $slidingdirection = '';
                $consecutivesliding = '';

                $wpjobportal_modules_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->listModuleCompanies($wpjobportal_layoutName, $wpjobportal_companies, $wpjobportal_arr->noofcompanies, $wpjobportal_arr->category, $wpjobportal_arr->posted, $wpjobportal_arr->listingstyle, $wpjobportal_theme, $wpjobportal_arr->location, $wpjobportal_arr->moduleheight, $wpjobportal_jobwidth, $wpjobportal_arr->companyheight, $wpjobportal_jobfloat, $wpjobportal_arr->topmargin, $wpjobportal_arr->leftmargin, $wpjobportal_arr->companylogo, $wpjobportal_arr->complogowidth, $wpjobportal_arr->complogoheight, $wpjobportal_arr->fieldcolumn, $wpjobportal_arr->listingstyle, $wpjobportal_arr->title, $wpjobportal_arr->showtitle, $speedTest, $sliding, $slidingdirection, $consecutivesliding, $wpjobportal_arr->nofcompanies, $wpjobportal_arr->nofcompaniesrowtab, $wpjobportal_arr->boxstyle);

                echo wp_kses((string) $wpjobportal_modules_html, WPJOBPORTAL_ALLOWED_TAGS);
                $wpjobportal_classname = $wpjobportal_layoutName;

                $wpjobportal_color1 = $this->cssColor($wpjobportal_arr->titlecolor);
                $wpjobportal_color2 = $this->cssColor($wpjobportal_arr->titleborderbottom);
                $wpjobportal_color3 = $this->cssColor($wpjobportal_arr->backgroundcolor);
                $wpjobportal_color4 = $this->cssColor($wpjobportal_arr->bordercolor);
                $wpjobportal_color5 = $this->cssColor($wpjobportal_arr->datalabelcolor);
                $wpjobportal_color6 = $this->cssColor($wpjobportal_arr->datavaluecolor);

                $echo_style = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->perpareStyleSheet($wpjobportal_classname , $wpjobportal_color1 , $wpjobportal_color2 , $wpjobportal_color3 , $wpjobportal_color4 , $wpjobportal_color5 , $wpjobportal_color6 );
                echo wp_kses($echo_style, WPJOBPORTAL_ALLOWED_TAGS);
            }
        }
        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_searchresume($raw_args, $wpjobportal_content = null) {

        ob_start();

        $wpjobportal_defaults = array(
            'title' => esc_html(__('Search Resume', 'wp-job-portal')),
            'showtitle' => '1',
            'apptitle' => '1',
            'name' => '1',
            'natinality' => '1',
            'gender' => '1',
            'iamavailable' => '1',
            'category' => '1',
            'jobtype' => '1',
            'salaryrange' => '1',
            'heighesteducation' => '1',
            'experience' => '1',
            'columnperrow' => '1',
        );

        $wpjobportal_arr = (object) shortcode_atts($wpjobportal_defaults, $raw_args);

        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            if($wpjobportal_module != null){
                $wpjobportal_pageid = get_the_ID();
                wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
                wpjobportal::wpjobportal_addStyleSheets();
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
                $wpjobportal_content .= ob_get_clean();
                return $wpjobportal_content;
            }
            // Resume search is a Pro feature: without Pro its model does not exist, and the shortcode
            // stopped the page with a fatal error (2.9.2).
            if (in_array('resumesearch', wpjobportal::$_active_addons)) {
                $wpjobportal_modules_html = WPJOBPORTALincluder::getJSModel('resumesearch')->getSearchResume_Widget(
                    // 2.9.2: in the order Pro's getSearchResume_Widget() takes them. They were passed shifted
                    // (title as the first switch, category as the number of columns), so the switches did
                    // not match their names and a non-numeric category stopped the page with a fatal error.
                    $wpjobportal_arr->apptitle, $wpjobportal_arr->name, $wpjobportal_arr->natinality, $wpjobportal_arr->gender,
                    $wpjobportal_arr->category, $wpjobportal_arr->jobtype, $wpjobportal_arr->salaryrange, $wpjobportal_arr->columnperrow);
                echo wp_kses((string) $wpjobportal_modules_html, WPJOBPORTAL_ALLOWED_TAGS);
            }
        }

        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_jobbycategory($raw_args, $wpjobportal_content = null) {

        ob_start();

        $wpjobportal_defaults = array(
            'title' => esc_html(__('Jobs By Categories', 'wp-job-portal')),
            'showtitle' => '1',
            'maximumrecords' => '20',
            'haverecords' => '1',
            'showallcats' => '2',
            'columnperrow' => '3',
            'titlecolor' => '',
            'backgroundcolor' => '',
            'bordercolor' => '',
        );

        $wpjobportal_arr = (object) shortcode_atts($wpjobportal_defaults, $raw_args);

        wpjobportal::wpjobportal_addStyleSheets();

        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            if($wpjobportal_module != null){
                $wpjobportal_pageid = get_the_ID();
                wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
                wpjobportal::wpjobportal_addStyleSheets();
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
                $wpjobportal_content .= ob_get_clean();
                return $wpjobportal_content;
            }
            $wpjobportal_classname = 'category' . uniqid();

            $wpjobportal_color1 = $this->cssColor($wpjobportal_arr->titlecolor);
            $wpjobportal_color2 = $this->cssColor($wpjobportal_arr->backgroundcolor);
            $wpjobportal_color3 = $this->cssColor($wpjobportal_arr->bordercolor);

            $wpjobportal_categories = WPJOBPORTALincluder::getJSModel('job')->getJobsBycategory_Widget($wpjobportal_arr->showallcats, $wpjobportal_arr->haverecords, $wpjobportal_arr->maximumrecords);

            $wpjobportal_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->listModuleByJobcatOrType($wpjobportal_categories, $wpjobportal_classname, $wpjobportal_arr->showtitle, $wpjobportal_arr->title, $wpjobportal_arr->columnperrow, 2 );
            echo wp_kses($wpjobportal_html, WPJOBPORTAL_ALLOWED_TAGS);

            $echo_style = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->prepareStyleForBlocks($wpjobportal_classname, $wpjobportal_color1, $wpjobportal_color2, $wpjobportal_color3);
            echo wp_kses($echo_style, WPJOBPORTAL_ALLOWED_TAGS);

        }

        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_jobbytypes($raw_args, $wpjobportal_content = null) {

        ob_start();

        $wpjobportal_defaults = array(
            'title' => esc_html(__('Jobs By Types', 'wp-job-portal')),
            'showtitle' => '1',
            'maximumrecords' => '20',
            'haverecords' => '1',
            'showallcats' => '2',
            'columnperrow' => '3',
            'titlecolor' => '',
            'backgroundcolor' => '',
            'bordercolor' => '',
        );

        $wpjobportal_arr = (object) shortcode_atts($wpjobportal_defaults, $raw_args);

        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            if($wpjobportal_module != null){
                $wpjobportal_pageid = get_the_ID();
                wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
                wpjobportal::wpjobportal_addStyleSheets();
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
                $wpjobportal_content .= ob_get_clean();
                return $wpjobportal_content;
            }
            $wpjobportal_classname = 'jobtype' . uniqid();
            $wpjobportal_color1 = $this->cssColor($wpjobportal_arr->titlecolor);
            $wpjobportal_color2 = $this->cssColor($wpjobportal_arr->backgroundcolor);
            $wpjobportal_color3 = $this->cssColor($wpjobportal_arr->bordercolor);

            $types = WPJOBPORTALincluder::getJSModel('job')->getJobsByTypes_Widget($wpjobportal_arr->showallcats, $wpjobportal_arr->haverecords, $wpjobportal_arr->maximumrecords);

            $wpjobportal_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->listModuleByJobcatOrType($types, $wpjobportal_classname, $wpjobportal_arr->showtitle, $wpjobportal_arr->title, $wpjobportal_arr->columnperrow, 1 );
            echo wp_kses($wpjobportal_html, WPJOBPORTAL_ALLOWED_TAGS);

            $echo_style = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->prepareStyleForBlocks($wpjobportal_classname, $wpjobportal_color1, $wpjobportal_color2, $wpjobportal_color3);
            echo wp_kses($echo_style, WPJOBPORTAL_ALLOWED_TAGS);

        }

        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_jobsonmap($raw_args, $wpjobportal_content = null) {

        ob_start();

        $wpjobportal_defaults = array(
            'title' => esc_html(__('Hot Jobs', 'wp-job-portal')),
            'showtitle' => 1,
            'numberofjobs' => 20,
            'company' => 1,
            'category' => 1,
            'moduleheight' => 300,
            'mapzoom' => 10,
        );

        $wpjobportal_arr = (object) shortcode_atts($wpjobportal_defaults, $raw_args);

        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            if($wpjobportal_module != null){
                $wpjobportal_pageid = get_the_ID();
                wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
                wpjobportal::wpjobportal_addStyleSheets();
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
                $wpjobportal_content .= ob_get_clean();
                return $wpjobportal_content;
            }
            $wpjobportal_jobs = WPJOBPORTALincluder::getJSModel('job')->getNewestJobsForMap_Widget($wpjobportal_arr->numberofjobs);
            $wpjobportal_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->listModuleJobsForMap($wpjobportal_jobs, $wpjobportal_arr->title, $wpjobportal_arr->showtitle, $wpjobportal_arr->company, $wpjobportal_arr->category, $wpjobportal_arr->moduleheight, $wpjobportal_arr->mapzoom);
            echo wp_kses((string) $wpjobportal_html, WPJOBPORTAL_ALLOWED_TAGS);
        }

        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_jobstats($raw_args, $wpjobportal_content = null) {

        ob_start();

        $wpjobportal_defaults = array(
            'title' => esc_html(__('Stats', 'wp-job-portal')),
            'showtitle' => '1',
            'employer' => '1',
            'jobseeker' => '1',
            'jobs' => '1',
            'companies' => '1',
            'activejobs' => '1',
            'resumes' => '1',
            'todaystats' => '1',
            'titlecolor' => '',
            'backgroundcolor' => '',
            'bordercolor' => '',
        );

        $wpjobportal_arr = (object) shortcode_atts($wpjobportal_defaults, $raw_args);

        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            if($wpjobportal_module != null){
                $wpjobportal_pageid = get_the_ID();
                wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
                wpjobportal::wpjobportal_addStyleSheets();
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
                $wpjobportal_content .= ob_get_clean();
                return $wpjobportal_content;
            }
            $wpjobportal_classname = 'stats' . uniqid();
            $wpjobportal_data = WPJOBPORTALincluder::getJSModel('common')->getJobsStats_Widget($wpjobportal_classname, $wpjobportal_arr->title, $wpjobportal_arr->showtitle, $wpjobportal_arr->employer, $wpjobportal_arr->jobseeker, $wpjobportal_arr->jobs, $wpjobportal_arr->companies, $wpjobportal_arr->activejobs, $wpjobportal_arr->resumes, $wpjobportal_arr->todaystats);
            $wpjobportal_modules_html = WPJOBPORTALincluder::getJSModel('common')->listModuleJobsStats($wpjobportal_classname, $wpjobportal_arr->title, $wpjobportal_arr->showtitle, $wpjobportal_arr->employer, $wpjobportal_arr->jobseeker, $wpjobportal_arr->jobs, $wpjobportal_arr->companies, $wpjobportal_arr->activejobs, $wpjobportal_arr->resumes, $wpjobportal_arr->todaystats,$wpjobportal_data);
            echo wp_kses((string) $wpjobportal_modules_html, WPJOBPORTAL_ALLOWED_TAGS);

            $wpjobportal_color1 = $this->cssColor($wpjobportal_arr->titlecolor);
            $wpjobportal_color2 = $this->cssColor($wpjobportal_arr->backgroundcolor);
            $wpjobportal_color3 = $this->cssColor($wpjobportal_arr->bordercolor);

            $echo_style = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->prepareStyleForStats($wpjobportal_classname, $wpjobportal_color1, $wpjobportal_color2, $wpjobportal_color3);
            echo wp_kses($echo_style, WPJOBPORTAL_ALLOWED_TAGS);
        }

        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_jobsbycity($raw_args, $wpjobportal_content = null) {

        ob_start();

        $wpjobportal_defaults = array(
            'title' => esc_html(__('Jobs By Cities', 'wp-job-portal')),
            'showtitle' => '1',
            'maximumrecords' => '20',
            'haverecords' => '1',
            'columnperrow' => '3',
            'titlecolor' => '',
            'backgroundcolor' => '',
            'bordercolor' => '',
        );

        $wpjobportal_showjobsby = 1; //for cities

        $wpjobportal_arr = (object) shortcode_atts($wpjobportal_defaults, $raw_args);
        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            if($wpjobportal_module != null){
                $wpjobportal_pageid = get_the_ID();
                wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
                wpjobportal::wpjobportal_addStyleSheets();
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
                $wpjobportal_content .= ob_get_clean();
                return $wpjobportal_content;
            }
            if ($wpjobportal_showjobsby != 0) {

                $wpjobportal_jobs = WPJOBPORTALincluder::getJSModel('job')->getJobsBylocation_Widget($wpjobportal_showjobsby, $wpjobportal_arr->haverecords, $wpjobportal_arr->maximumrecords);

                $wpjobportal_classname = 'city' . uniqid();

                $wpjobportal_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->listModuleLocation($wpjobportal_jobs, $wpjobportal_classname, $wpjobportal_arr->showtitle, $wpjobportal_arr->title, $wpjobportal_arr->columnperrow, $wpjobportal_showjobsby);

                echo wp_kses($wpjobportal_html, WPJOBPORTAL_ALLOWED_TAGS);

                $wpjobportal_color1 = $this->cssColor($wpjobportal_arr->titlecolor);
                $wpjobportal_color2 = $this->cssColor($wpjobportal_arr->backgroundcolor);
                $wpjobportal_color3 = $this->cssColor($wpjobportal_arr->bordercolor);

                $echo_style = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->prepareStyleForBlocks($wpjobportal_classname, $wpjobportal_color1, $wpjobportal_color2, $wpjobportal_color3);

                echo wp_kses($echo_style, WPJOBPORTAL_ALLOWED_TAGS);

            }
        }

        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_jobsbystate($raw_args, $wpjobportal_content = null) {

        ob_start();

        $wpjobportal_defaults = array(
            'title' => esc_html(__('Jobs by states', 'wp-job-portal')),
            'showtitle' => '1',
            'maximumrecords' => '20',
            'haverecords' => '1',
            'columnperrow' => '3',
            'titlecolor' => '',
            'backgroundcolor' => '',
            'bordercolor' => '',
        );

        $wpjobportal_showjobsby = 2; //for state

        $wpjobportal_arr = (object) shortcode_atts($wpjobportal_defaults, $raw_args);

        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            if($wpjobportal_module != null){
                $wpjobportal_pageid = get_the_ID();
                wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
                wpjobportal::wpjobportal_addStyleSheets();
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
                $wpjobportal_content .= ob_get_clean();
                return $wpjobportal_content;
            }
            $wpjobportal_jobs = '';
            if ($wpjobportal_showjobsby != 0) {

                $wpjobportal_jobs = WPJOBPORTALincluder::getJSModel('job')->getJobsBylocation_Widget($wpjobportal_showjobsby, $wpjobportal_arr->haverecords, $wpjobportal_arr->maximumrecords);

                $wpjobportal_classname = 'state' . uniqid();

                $wpjobportal_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->listModuleLocation($wpjobportal_jobs, $wpjobportal_classname, $wpjobportal_arr->showtitle, $wpjobportal_arr->title, $wpjobportal_arr->columnperrow, $wpjobportal_showjobsby);

                echo wp_kses($wpjobportal_html, WPJOBPORTAL_ALLOWED_TAGS);

                $wpjobportal_color1 = $this->cssColor($wpjobportal_arr->titlecolor);
                $wpjobportal_color2 = $this->cssColor($wpjobportal_arr->backgroundcolor);
                $wpjobportal_color3 = $this->cssColor($wpjobportal_arr->bordercolor);

                $echo_style = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->prepareStyleForBlocks($wpjobportal_classname, $wpjobportal_color1, $wpjobportal_color2, $wpjobportal_color3);

                echo wp_kses($echo_style, WPJOBPORTAL_ALLOWED_TAGS);
            }
        }

        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    function show_jobsbycountries($raw_args, $wpjobportal_content = null) {

        ob_start();

        $wpjobportal_defaults = array(
            'title' => esc_html(__('Jobs by countries', 'wp-job-portal')),
            'showtitle' => '1',
            'maximumrecords' => '20',
            'haverecords' => '1',
            'columnperrow' => '3',
            'titlecolor' => '',
            'backgroundcolor' => '',
            'bordercolor' => '',
        );

        $wpjobportal_showjobsby = 3; //for countries

        $wpjobportal_arr = (object) shortcode_atts($wpjobportal_defaults, $raw_args);

        wpjobportal::wpjobportal_addStyleSheets();
        $offline = wpjobportal::$_config->getConfigurationByConfigName('offline');
        if ($offline == 1) {
            WPJOBPORTALlayout::getSystemOffline();
        } else {
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            if($wpjobportal_module != null){
                $wpjobportal_pageid = get_the_ID();
                wpjobportal::wpjobportal_setPageID($wpjobportal_pageid);
                wpjobportal::wpjobportal_addStyleSheets();
                wpjobportal::$_data['sanitized_args']['wpjobportal_nonce'] = esc_html(wp_create_nonce('wpjobportal_nonce'));
                WPJOBPORTALincluder::include_file($wpjobportal_module);
                $wpjobportal_content .= ob_get_clean();
                return $wpjobportal_content;
            }
            $wpjobportal_jobs = '';
            if ($wpjobportal_showjobsby != 0) {

                $wpjobportal_jobs = WPJOBPORTALincluder::getJSModel('job')->getJobsBylocation_Widget($wpjobportal_showjobsby, $wpjobportal_arr->haverecords, $wpjobportal_arr->maximumrecords);

                $wpjobportal_classname = 'country' . uniqid();

                $wpjobportal_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->listModuleLocation($wpjobportal_jobs, $wpjobportal_classname, $wpjobportal_arr->showtitle, $wpjobportal_arr->title, $wpjobportal_arr->columnperrow, $wpjobportal_showjobsby);

                echo wp_kses($wpjobportal_html, WPJOBPORTAL_ALLOWED_TAGS);

                $wpjobportal_color1 = $this->cssColor($wpjobportal_arr->titlecolor);
                $wpjobportal_color2 = $this->cssColor($wpjobportal_arr->backgroundcolor);
                $wpjobportal_color3 = $this->cssColor($wpjobportal_arr->bordercolor);

                $echo_style = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->prepareStyleForBlocks($wpjobportal_classname, $wpjobportal_color1, $wpjobportal_color2, $wpjobportal_color3);

                echo wp_kses($echo_style, WPJOBPORTAL_ALLOWED_TAGS);
            }
        }

        $wpjobportal_content .= ob_get_clean();
        return $wpjobportal_content;
    }

    private function sanitizeRegistrationShortcodeOptions($wpjobportal_options, $wpjobportal_role_id) {
        // The employer and job seeker shortcodes already decide the account
        // type, so their role field is hidden unless hide_role="0" (or the older
        // hide="0") asks for it (2.7.1). It used to be shown by default, and
        // sites setting up separate employer / job seeker pages kept finding a
        // role dropdown on them.
        $wpjobportal_hide_role = $this->shortcodeBooleanValue(
            isset($wpjobportal_options['hide_role']) && $wpjobportal_options['hide_role'] !== ''
                ? $wpjobportal_options['hide_role']
                : $wpjobportal_options['hide'],
            true
        );

        $wpjobportal_class_names = array();
        if (!empty($wpjobportal_options['class'])) {
            foreach (preg_split('/\s+/', (string) $wpjobportal_options['class']) as $wpjobportal_class_name) {
                $wpjobportal_class_name = sanitize_html_class($wpjobportal_class_name);
                if ($wpjobportal_class_name !== '') {
                    $wpjobportal_class_names[] = $wpjobportal_class_name;
                }
            }
        }

        $wpjobportal_redirect_url = '';
        if (!empty($wpjobportal_options['redirect_url'])) {
            $wpjobportal_redirect_url = wp_validate_redirect(esc_url_raw($wpjobportal_options['redirect_url']), '');
        }

        return array(
            'registration_shortcode' => 1,
            'registration_role' => (int) $wpjobportal_role_id,
            'hide_role' => $wpjobportal_hide_role ? 1 : 0,
            'show_header' => $this->shortcodeBooleanValue($wpjobportal_options['show_header'], true) ? 1 : 0,
            'show_title' => $this->shortcodeBooleanValue($wpjobportal_options['show_title'], true) ? 1 : 0,
            'button_text' => sanitize_text_field($wpjobportal_options['button_text']),
            'redirect_url' => $wpjobportal_redirect_url,
            'class' => implode(' ', array_unique($wpjobportal_class_names)),
        );
    }

    private function shortcodeBooleanValue($wpjobportal_value, $wpjobportal_default = false) {
        if (is_bool($wpjobportal_value)) {
            return $wpjobportal_value;
        }

        $wpjobportal_value = strtolower(trim((string) $wpjobportal_value));
        if ($wpjobportal_value === '') {
            return (bool) $wpjobportal_default;
        }

        if (in_array($wpjobportal_value, array('1', 'true', 'yes', 'on'), true)) {
            return true;
        }

        if (in_array($wpjobportal_value, array('0', 'false', 'no', 'off'), true)) {
            return false;
        }

        return (bool) $wpjobportal_default;
    }

}

$wpjobportal_shortcodes = new WPJOBPORTALshortcodes();

/**
 * Register the shared editor assets used by all first-party dynamic blocks.
 * Existing block names and server render callbacks remain unchanged so saved
 * content continues to work.
 */
function wpjobportal_register_block_editor_assets() {
    if (!wp_script_is('wpjobportal-blocks-editor', 'registered')) {
        wp_register_script(
            'wpjobportal-blocks-editor',
            esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/gutenberg/blocks.js',
            array(
                'wp-blocks',
                'wp-element',
                'wp-block-editor',
                'wp-components',
                'wp-i18n',
                'wp-server-side-render',
            ),
            WPJOBPORTAL_VERSION,
            true
        );

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations(
                'wpjobportal-blocks-editor',
                'wp-job-portal',
                WPJOBPORTAL_PLUGIN_PATH . 'languages'
            );
        }
    }

    if (!wp_style_is('wpjobportal-blocks-editor', 'registered')) {
        wp_register_style(
            'wpjobportal-blocks-editor',
            esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/wpjobportal-block-editor.css',
            array('wp-edit-blocks'),
            WPJOBPORTAL_VERSION
        );
    }
}

/**
 * Put WP Job Portal blocks in a dedicated inserter category.
 */
function wpjobportal_register_block_category($categories) {
    foreach ($categories as $category) {
        if (isset($category['slug']) && 'wp-job-portal' === $category['slug']) {
            return $categories;
        }
    }

    array_unshift(
        $categories,
        array(
            'slug' => 'wp-job-portal',
            'title' => __('WP Job Portal', 'wp-job-portal'),
            'icon' => 'businessperson',
        )
    );

    return $categories;
}
add_filter('block_categories_all', 'wpjobportal_register_block_category');

function wpjobportal_block_string($value, $default = '') {
    $value = sanitize_text_field((string) $value);
    return '' === $value ? $default : $value;
}

function wpjobportal_block_choice($value, $allowed, $default) {
    $value = (string) $value;
    return in_array($value, $allowed, true) ? $value : (string) $default;
}

function wpjobportal_block_number($value, $default, $minimum, $maximum) {
    $value = absint($value);
    if ($value < $minimum || $value > $maximum) {
        return absint($default);
    }
    return $value;
}

function wpjobportal_block_wrap($html, $class_name) {
    if ('' === trim((string) $html)) {
        return '';
    }

    $attributes = function_exists('get_block_wrapper_attributes')
        ? get_block_wrapper_attributes(array('class' => $class_name))
        : 'class="' . esc_attr('wp-block-wpjobportal ' . $class_name) . '"';

    return '<div ' . $attributes . '>' . $html . '</div>';
}

add_action( 'init', 'wpjobportal_jobs_block' );

function wpjobportal_jobs_block(){
    if(!function_exists("register_block_type")){
        return;
    }
    wpjobportal_register_block_editor_assets();
    register_block_type( 'wpjobportal/wpjobportaljobsblock', array(
        'api_version' => 2,
        'attributes'      => array(
            'title'    => array(
                'type'      => 'string',
                'default'   => '',
            ),
            'typeofjobs'    => array(
                'type'      => 'string',
                'default'   => '',
            ),
            'noofjobs'    => array(
                'type'      => 'string',
                'default'   => '',
            ),
            'fieldcolumn'    => array(
                'type'      => 'string',
                'default'   => '',
            ),
            'listingstyle' => array(
                'type' => 'string',
                'default' => ''
            ),
        ),
        'render_callback' => 'wpjobportal_jobs_block_widgets',
        'editor_script' => 'wpjobportal-blocks-editor',
        'editor_style' => 'wpjobportal-blocks-editor',
        'supports' => array('html' => false, 'align' => array('wide', 'full')),
    ) );
}

function wpjobportal_jobs_block_widgets($attributes, $wpjobportal_content){
    $wpjobportal_defaults = array(
        'wpjobportalpageid' => '0',
        'title' => esc_html(__('Newest Jobs','wp-job-portal')),
        'typeofjobs' => '1',
        'noofjobs' => '5',
        'fieldcolumn' => '1',
        'listingstyle' => '0',
    );

    $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $attributes);
    $wpjobportal_sanitized_args['title'] = wpjobportal_block_string($wpjobportal_sanitized_args['title'], __('Latest Jobs', 'wp-job-portal'));
    $wpjobportal_sanitized_args['typeofjobs'] = wpjobportal_block_choice($wpjobportal_sanitized_args['typeofjobs'], array('1', '2', '3', '5'), '1');
    $wpjobportal_sanitized_args['noofjobs'] = wpjobportal_block_number($wpjobportal_sanitized_args['noofjobs'], 5, 1, 50);
    $wpjobportal_sanitized_args['fieldcolumn'] = wpjobportal_block_number($wpjobportal_sanitized_args['fieldcolumn'], 1, 1, 5);
    $wpjobportal_sanitized_args['listingstyle'] = wpjobportal_block_choice($wpjobportal_sanitized_args['listingstyle'], array('0', '1'), '1');
    if($wpjobportal_sanitized_args['fieldcolumn'] == '' || $wpjobportal_sanitized_args['fieldcolumn'] == 0){
        $wpjobportal_sanitized_args['fieldcolumn'] = 1;
    }
    if($wpjobportal_sanitized_args['noofjobs'] == '' || $wpjobportal_sanitized_args['noofjobs'] == 0){
        $wpjobportal_sanitized_args['noofjobs'] = 1;
    }
    if($wpjobportal_sanitized_args['title'] == ''){
        $wpjobportal_sanitized_args['title'] = 'Latest Jobs';
    }
    if($wpjobportal_sanitized_args['wpjobportalpageid'] == '' || $wpjobportal_sanitized_args['wpjobportalpageid'] == 0){
        $wpjobportal_sanitized_args['wpjobportalpageid'] = wpjobportal::wpjobportal_getPageid();
    }
    if($wpjobportal_sanitized_args['typeofjobs'] == '' || $wpjobportal_sanitized_args['typeofjobs'] == 0){
        $wpjobportal_sanitized_args['typeofjobs'] = 1;
    }
    if($wpjobportal_sanitized_args['listingstyle'] == ''){
        $wpjobportal_sanitized_args['listingstyle'] = 1;
    }

    $wpjobportal_jobs = WPJOBPORTALincluder::getJSModel('job')->getJobs_Widget($wpjobportal_sanitized_args['typeofjobs'], $wpjobportal_sanitized_args['noofjobs']);
    //Frontend HTML starts -----------
    $wpjobportal_mod = 'newestjobs';
    if ($wpjobportal_sanitized_args['typeofjobs'] == 1) {
        $wpjobportal_mod = 'newestjobs';
    } elseif ($wpjobportal_sanitized_args['typeofjobs'] == 2) {
        $wpjobportal_mod = 'topjobs';
    } elseif ($wpjobportal_sanitized_args['typeofjobs'] == 3) {
        $wpjobportal_mod = 'hotjobs';
    }  elseif ($wpjobportal_sanitized_args['typeofjobs'] == 5) {
        $wpjobportal_mod = 'featuredjobs';
    }
    $wpjobportal_layoutName = $wpjobportal_mod . uniqid();
    // parameeters to be use later
    $wpjobportal_html = '';
    if ($wpjobportal_jobs != '') {
        $wpjobportal_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->getJOBSWidgetHTML($wpjobportal_jobs,$wpjobportal_sanitized_args['wpjobportalpageid'],$wpjobportal_sanitized_args['title'],$wpjobportal_sanitized_args['fieldcolumn'],$wpjobportal_layoutName,$wpjobportal_sanitized_args['listingstyle'],$wpjobportal_sanitized_args['typeofjobs']);
    }
    wp_enqueue_style('wpjobportal-style', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/style.css', array(), wpjobportal_asset_version('includes/css/style.css'));
    if (is_rtl()) {
        wp_enqueue_style('wpjobportal-site-rtl', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/stylertl.css', array(), wpjobportal_asset_version('includes/css/stylertl.css'));
    }
    return wpjobportal_block_wrap($wpjobportal_html, 'wpjobportal-jobs-block');
}

add_action( 'init', 'wpjobportal_companies_block');

function wpjobportal_companies_block(){
    if(!function_exists("register_block_type")){
        return;
    }
    wpjobportal_register_block_editor_assets();
    register_block_type( 'wpjobportal/wpjobportalcompaniesblock', array(
        'api_version' => 2,
        'attributes'      => array(
            'title' => array(
                'type' => 'string',
                'default' => ''
            ),
            'companytype' => array(
                'type' => 'string',
                'default' => ''
            ),
            'listingstyle' => array(
                'type' => 'string',
                'default' => ''
            ),
            'fieldcolumn' => array(
                'type' => 'string',
                'default' =>''
            ),
            'noofcompanies' => array(
                'type' => 'string',
                'default' => ''
            ),
        ),
        'render_callback' => 'wpjobportal_companies_block_widgets',
        'editor_script' => 'wpjobportal-blocks-editor',
        'editor_style' => 'wpjobportal-blocks-editor',
        'supports' => array('html' => false, 'align' => array('wide', 'full')),
    ) );
}

function wpjobportal_companies_block_widgets($attributes, $wpjobportal_content){
    $wpjobportal_defaults = array(
        'wpjobportalpageid' => '0',
        'title' => esc_html(__('Companies','wp-job-portal')),
        'companytype' => '1',
        'fieldcolumn' => '1',
        'listingstyle' => '0',
        'noofcompanies' => '1',
    );
    $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $attributes);
    $wpjobportal_sanitized_args['title'] = wpjobportal_block_string($wpjobportal_sanitized_args['title'], __('Companies', 'wp-job-portal'));
    $wpjobportal_sanitized_args['companytype'] = wpjobportal_block_choice($wpjobportal_sanitized_args['companytype'], array('2'), '2');
    $wpjobportal_sanitized_args['noofcompanies'] = wpjobportal_block_number($wpjobportal_sanitized_args['noofcompanies'], 5, 1, 50);
    $wpjobportal_sanitized_args['fieldcolumn'] = wpjobportal_block_number($wpjobportal_sanitized_args['fieldcolumn'], 1, 1, 5);
    $wpjobportal_sanitized_args['listingstyle'] = wpjobportal_block_choice($wpjobportal_sanitized_args['listingstyle'], array('0', '1'), '1');
    if($wpjobportal_sanitized_args['fieldcolumn'] == '' || $wpjobportal_sanitized_args['fieldcolumn'] == 0){
        $wpjobportal_sanitized_args['fieldcolumn'] = 1;
    }
    if($wpjobportal_sanitized_args['title'] == ''){
        $wpjobportal_sanitized_args['title'] = 'Companies';
    }
    if($wpjobportal_sanitized_args['wpjobportalpageid'] == '' || $wpjobportal_sanitized_args['wpjobportalpageid'] == 0){
        $wpjobportal_sanitized_args['wpjobportalpageid'] = wpjobportal::wpjobportal_getPageid();
    }
    if($wpjobportal_sanitized_args['companytype'] == '' || $wpjobportal_sanitized_args['companytype'] == 0){
        $wpjobportal_sanitized_args['companytype'] = 2;
    }
    if($wpjobportal_sanitized_args['noofcompanies'] == '' || $wpjobportal_sanitized_args['noofcompanies'] == 0){
        $wpjobportal_sanitized_args['noofcompanies'] = 1;
    }
    if($wpjobportal_sanitized_args['listingstyle'] == ''){
        $wpjobportal_sanitized_args['listingstyle'] = 1;
    }


    if ($wpjobportal_sanitized_args['companytype'] == 2) {
        $wpjobportal_mod = 'featuredcompany';
    }
    $wpjobportal_layoutName = $wpjobportal_mod . uniqid();
    $wpjobportal_html = '';
    $wpjobportal_companies = WPJOBPORTALincluder::getJSModel('company')->getCompanies_Widget($wpjobportal_sanitized_args['companytype'], $wpjobportal_sanitized_args['noofcompanies']);
    $wpjobportal_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->getCompanies_WidgetHtml($wpjobportal_sanitized_args['title'],$wpjobportal_layoutName, $wpjobportal_companies, $wpjobportal_sanitized_args['noofcompanies'], $wpjobportal_sanitized_args['listingstyle'],$wpjobportal_sanitized_args['companytype'],$wpjobportal_sanitized_args['fieldcolumn']);
    wp_enqueue_style('wpjobportal-style', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/style.css', array(), wpjobportal_asset_version('includes/css/style.css'));
    if (is_rtl()) {
        wp_enqueue_style('wpjobportal-site-rtl', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/stylertl.css', array(), wpjobportal_asset_version('includes/css/stylertl.css'));
    }
    return wpjobportal_block_wrap($wpjobportal_html, 'wpjobportal-companies-block');
}

add_action( 'init', 'wpjobportal_resumes_block');

function wpjobportal_resumes_block(){
    if(!function_exists("register_block_type")){
        return;
    }
    wpjobportal_register_block_editor_assets();
    register_block_type( 'wpjobportal/wpjobportalresumesblock', array(
        'api_version' => 2,
        'attributes'      => array(
            'title' => array(
                'type' => 'string',
                'default' => ''
            ),
            'typeofresume' => array(
                'type' => 'string',
                'default' => ''
            ),
            'listingstyle' => array(
                'type' => 'string',
                'default' => ''
            ),
            'fieldcolumn' => array(
                'type' => 'string',
                'default' =>''
            ),
            'noofresumes' => array(
                'type' => 'string',
                'default' => ''
            ),
        ),
        'render_callback' => 'wpjobportal_resumes_block_widgets',
        'editor_script' => 'wpjobportal-blocks-editor',
        'editor_style' => 'wpjobportal-blocks-editor',
        'supports' => array('html' => false, 'align' => array('wide', 'full')),
    ) );
}

function wpjobportal_resumes_block_widgets($attributes, $wpjobportal_content){
    // Security (2.9.4, map F8): follows "Allow Resume Search" like the resume list. Nothing is shown when it says no.
    if (!wpjobportal::$_common->resumesAreVisible('visitorview_emp_resumesearch')) {
        return '';
    }
    $wpjobportal_defaults = array(
        'wpjobportalpageid' => '0',
        'title' => esc_html(__('Latest Resumes','wp-job-portal')),
        'typeofresume' => '1',
        'fieldcolumn' => '1',
        'listingstyle' => '0',
        'noofresumes' => '1',
    );
    $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $attributes);
    $wpjobportal_sanitized_args['title'] = wpjobportal_block_string($wpjobportal_sanitized_args['title'], __('Latest Resumes', 'wp-job-portal'));
    $wpjobportal_sanitized_args['typeofresume'] = wpjobportal_block_choice($wpjobportal_sanitized_args['typeofresume'], array('1', '2', '4'), '1');
    $wpjobportal_sanitized_args['noofresumes'] = wpjobportal_block_number($wpjobportal_sanitized_args['noofresumes'], 5, 1, 50);
    $wpjobportal_sanitized_args['fieldcolumn'] = wpjobportal_block_number($wpjobportal_sanitized_args['fieldcolumn'], 1, 1, 5);
    $wpjobportal_sanitized_args['listingstyle'] = wpjobportal_block_choice($wpjobportal_sanitized_args['listingstyle'], array('0', '1'), '1');
    if($wpjobportal_sanitized_args['fieldcolumn'] == '' || $wpjobportal_sanitized_args['fieldcolumn'] == 0){
        $wpjobportal_sanitized_args['fieldcolumn'] = 1;
    }
    if($wpjobportal_sanitized_args['title'] == ''){
        $wpjobportal_sanitized_args['title'] = 'Latest Resumes';
    }
    if($wpjobportal_sanitized_args['wpjobportalpageid'] == '' || $wpjobportal_sanitized_args['wpjobportalpageid'] == 0){
        $wpjobportal_sanitized_args['wpjobportalpageid'] = wpjobportal::wpjobportal_getPageid();
    }
    if($wpjobportal_sanitized_args['typeofresume'] == '' || $wpjobportal_sanitized_args['typeofresume'] == 0){
        $wpjobportal_sanitized_args['typeofresume'] = 1;
    }
    if($wpjobportal_sanitized_args['noofresumes'] == '' || $wpjobportal_sanitized_args['noofresumes'] == 0){
        $wpjobportal_sanitized_args['noofresumes'] = 1;
    }
    if($wpjobportal_sanitized_args['listingstyle'] == ''){
        $wpjobportal_sanitized_args['listingstyle'] = 1;
    }

    $wpjobportal_mod = 'newestresume';
    if ($wpjobportal_sanitized_args['typeofresume'] == 1) {
        $wpjobportal_mod = 'newestresume';
    } elseif ($wpjobportal_sanitized_args['typeofresume'] == 2) {
        $wpjobportal_mod = 'topresume';
    } elseif ($wpjobportal_sanitized_args['typeofresume'] == 4) {
        $wpjobportal_mod = 'featuredresume';
    }
    $wpjobportal_layoutName = $wpjobportal_mod . uniqid();
    $wpjobportal_html = '';
    $wpjobportal_resumes = WPJOBPORTALincluder::getJSModel('resume')->getResumes_Widget($wpjobportal_sanitized_args['typeofresume'], $wpjobportal_sanitized_args['noofresumes']);
    $wpjobportal_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->getResume_WidgetHtml($wpjobportal_sanitized_args['title'],$wpjobportal_layoutName, $wpjobportal_resumes, $wpjobportal_sanitized_args['noofresumes'], $wpjobportal_sanitized_args['listingstyle'],$wpjobportal_sanitized_args['typeofresume'],$wpjobportal_sanitized_args['fieldcolumn']);
    wp_enqueue_style('wpjobportal-style', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/style.css', array(), wpjobportal_asset_version('includes/css/style.css'));
    if (is_rtl()) {
        wp_enqueue_style('wpjobportal-site-rtl', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/stylertl.css', array(), wpjobportal_asset_version('includes/css/stylertl.css'));
    }
    return wpjobportal_block_wrap($wpjobportal_html, 'wpjobportal-resumes-block');
}

add_action( 'init', 'wpjobportal_jobsearch_block');

function wpjobportal_jobsearch_block(){
    if(!function_exists("register_block_type")){
        return;
    }
    wpjobportal_register_block_editor_assets();
    register_block_type( 'wpjobportal/wpjobportaljobsearchblock', array(
        'api_version' => 2,
        'attributes'      => array(
            'title' => array(
                'type' => 'string',
                'default' => 'Job Search'
            ),
            'showtitle' => array(
                'type' => 'string',
                'default' => ''
            ),
            'jobtitle' => array(
                'type' => 'string',
                'default' => ''
            ),
            'category' => array(
                'type' => 'string',
                'default' =>''
            ),
            'jobtype' => array(
                'type' => 'string',
                'default' =>''
            ),
            'jobstatus' => array(
                'type' => 'string',
                'default' =>''
            ),
            'salaryrange' => array(
                'type' => 'string',
                'default' =>''
            ),
            'shift' => array(
                'type' => 'string',
                'default' =>''
            ),
            'duration' => array(
                'type' => 'string',
                'default' =>''
            ),
            'startpublishing' => array(
                'type' => 'string',
                'default' =>''
            ),
            'stoppublishing' => array(
                'type' => 'string',
                'default' =>''
            ),
            'company' => array(
                'type' => 'string',
                'default' =>''
            ),
            'address' => array(
                'type' => 'string',
                'default' =>''
            ),
            'columnperrow' => array(
                'type' => 'string',
                'default' => ''
            ),
        ),
        'render_callback' => 'wpjobportal_jobsearch_block_widgets',
        'editor_script' => 'wpjobportal-blocks-editor',
        'editor_style' => 'wpjobportal-blocks-editor',
        'supports' => array('html' => false, 'align' => array('wide', 'full')),
    ) );
}

function wpjobportal_jobsearch_block_widgets($attributes, $wpjobportal_content){
    /* 2.9.3: block themes render blocks before wp_head; without this the block's scripts printed before jQuery (City field never started). */
    wp_enqueue_script('jquery');
    $wpjobportal_defaults = array(
        'wpjobportalpageid' => '0',
        'title' => esc_html(__('Job Search','wp-job-portal')),
        'showtitle' => '1',
        'jobtitle' => '1',
        'category' => '1',
        'jobtype' => '1',
        'jobstatus' => '1',
        'salaryrange' => '1',
        'shift' => '1',
        'duration' => '1',
        'startpublishing' => '1',
        'stoppublishing' => '1',
        'company' => '1',
        'address' => '1',
        'columnperrow' => '1',
    );
    $wpjobportal_sanitized_args = shortcode_atts($wpjobportal_defaults, $attributes);
    $wpjobportal_sanitized_args['title'] = wpjobportal_block_string($wpjobportal_sanitized_args['title'], __('Job Search', 'wp-job-portal'));
    foreach (array('showtitle', 'jobtitle', 'category', 'jobtype', 'jobstatus', 'salaryrange', 'shift', 'duration', 'startpublishing', 'stoppublishing', 'company', 'address') as $wpjobportal_toggle) {
        $wpjobportal_sanitized_args[$wpjobportal_toggle] = wpjobportal_block_choice($wpjobportal_sanitized_args[$wpjobportal_toggle], array('0', '1'), '1');
    }
    $wpjobportal_sanitized_args['columnperrow'] = wpjobportal_block_number($wpjobportal_sanitized_args['columnperrow'], 1, 1, 4);
    if($wpjobportal_sanitized_args['wpjobportalpageid'] == '' || $wpjobportal_sanitized_args['wpjobportalpageid'] == 0){
        $wpjobportal_sanitized_args['wpjobportalpageid'] = wpjobportal::wpjobportal_getPageid();
    }
    if($wpjobportal_sanitized_args['title'] == ''){
        $wpjobportal_sanitized_args['title'] = 'Job Search';
    }
    if($wpjobportal_sanitized_args['showtitle'] == ''){
        $wpjobportal_sanitized_args['showtitle'] = 1;
    }
    if($wpjobportal_sanitized_args['jobtitle'] == ''){
        $wpjobportal_sanitized_args['jobtitle'] = 1;
    }
    if($wpjobportal_sanitized_args['category'] == ''){
        $wpjobportal_sanitized_args['category'] = 1;
    }
    if($wpjobportal_sanitized_args['jobtype'] == ''){
        $wpjobportal_sanitized_args['jobtype'] = 1;
    }
    if($wpjobportal_sanitized_args['jobstatus'] == ''){
        $wpjobportal_sanitized_args['jobstatus'] = 1;
    }
    if($wpjobportal_sanitized_args['salaryrange'] == ''){
        $wpjobportal_sanitized_args['salaryrange'] = 1;
    }
    if($wpjobportal_sanitized_args['shift'] == ''){
        $wpjobportal_sanitized_args['shift'] = 1;
    }
    if($wpjobportal_sanitized_args['duration'] == ''){
        $wpjobportal_sanitized_args['duration'] = 1;
    }
    if($wpjobportal_sanitized_args['startpublishing'] == ''){
        $wpjobportal_sanitized_args['startpublishing'] = 1;
    }
    if($wpjobportal_sanitized_args['stoppublishing'] == ''){
        $wpjobportal_sanitized_args['stoppublishing'] = 1;
    }
    if($wpjobportal_sanitized_args['company'] == ''){
        $wpjobportal_sanitized_args['company'] = 1;
    }
    if($wpjobportal_sanitized_args['address'] == ''){
        $wpjobportal_sanitized_args['address'] = 1;
    }
    if($wpjobportal_sanitized_args['columnperrow'] == '' || $wpjobportal_sanitized_args['columnperrow'] == ''){
        $wpjobportal_sanitized_args['columnperrow'] = 1;
    }

    $wpjobportal_html = '';
    $wpjobportal_html = WPJOBPORTALincluder::getJSModel('wpjobportalwidgets')->getSearchJobs_WidgetHTML($wpjobportal_sanitized_args['title'], $wpjobportal_sanitized_args['showtitle'], $wpjobportal_sanitized_args['jobtitle'], $wpjobportal_sanitized_args['category'], $wpjobportal_sanitized_args['jobtype'], $wpjobportal_sanitized_args['jobstatus'], $wpjobportal_sanitized_args['salaryrange'], $wpjobportal_sanitized_args['shift'], $wpjobportal_sanitized_args['duration'], $wpjobportal_sanitized_args['startpublishing'], $wpjobportal_sanitized_args['stoppublishing'], $wpjobportal_sanitized_args['company'], $wpjobportal_sanitized_args['address'], $wpjobportal_sanitized_args['columnperrow']);
    wp_enqueue_style('wpjobportal-style', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/style.css', array(), wpjobportal_asset_version('includes/css/style.css'));
    wp_enqueue_style('wpjobportal-tokeninput', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/tokeninput.css', array(), wpjobportal_asset_version('includes/css/tokeninput.css'));
    wp_enqueue_script( 'wpjobportal-tokeninput', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/jquery.tokeninput.js', array(), wpjobportal_asset_version('includes/js/jquery.tokeninput.js'), false );
    if (is_rtl()) {
        wp_enqueue_style('wpjobportal-site-rtl', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/stylertl.css', array(), wpjobportal_asset_version('includes/css/stylertl.css'));
    }
    return wpjobportal_block_wrap($wpjobportal_html, 'wpjobportal-job-search-block');

}
?>
