<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALbreadcrumbs {

    /*
     * 2.9.4 (owner A, 9 Dec 2026): one way back per page, chosen by the "Show Breadcrumbs" setting.
     * Standard: the trail stands above the heading, where the back link was. Elegant: the back link, no trail.
     * Setting off: neither. Set once the page head has had its say, so the trail is never drawn twice
     * (pagetitle.php and some add-on views ask again further down).
     */
    static $wpjobportal_head_done = false;

    /*
     * What stands above a page heading. $wpjobportal_class is the class the old back link had
     * (wjportal-page-back, or wjportal-jf-back on form heads) so its spacing stays the same.
     * Returns HTML (empty when nothing goes there); every part is escaped here.
     */
    static function getPageBack($wpjobportal_url, $wpjobportal_label, $wpjobportal_class = 'wjportal-page-back') {
        $cur_location = WPJOBPORTALincluder::getJSModel('configuration')->getConfigurationByConfigName('cur_location');
        if ($cur_location != 1) {
            self::$wpjobportal_head_done = true;
            return '';
        }
        if (!WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
            $wpjobportal_trail = self::getBreadcrumbs(true, $wpjobportal_class);
            if ($wpjobportal_trail !== '') {
                return $wpjobportal_trail;
            }
        }
        self::$wpjobportal_head_done = true;
        return '<a class="' . esc_attr($wpjobportal_class) . '" href="' . esc_url($wpjobportal_url) . '"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true" focusable="false"><path d="M15 18l-6-6 6-6"></path></svg>' . esc_html($wpjobportal_label) . '</a>';
    }

    /*
     * $wpjobportal_head = true: return the trail as HTML for the page head (Standard), or '' when this
     * page has fewer than two steps to show. Otherwise print it as before (old place, old look).
     */
    static function getBreadcrumbs($wpjobportal_head = false, $wpjobportal_class = 'wjportal-page-back') {
        $cur_location = WPJOBPORTALincluder::getJSModel('configuration')->getConfigurationByConfigName('cur_location');
        if ($cur_location != 1)
            return $wpjobportal_head ? '' : false;
        if (!is_admin()) {
            // 2.9.4 (owner A, 9 Dec 2026): Elegant shows no trail; the page head drew the trail already.
            if (self::$wpjobportal_head_done || WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
                return $wpjobportal_head ? '' : false;
            }
            if ($wpjobportal_head) {
                self::$wpjobportal_head_done = true;
            }
            $cur_user =  wpjobportalincluder::getObjectClass('user');
            if($cur_user->isjobseeker()){
                $wpjobportal_url = "jobseeker";
            }elseif ($cur_user->isemployer()) {
                $wpjobportal_url = "employer";
            }elseif($cur_user->isguest()){
                $wpjobportal_url = 'jobseeker';
            }else{
                $wpjobportal_url = "employer";
            }
            $editid = WPJOBPORTALrequest::getVar('wpjobportalid');
            $wpjobportal_isnew = ($editid == null) ? true : false;
            $wpjobportal_module = WPJOBPORTALrequest::getVar('wpjobportalme');
            $wpjobportal_layout = WPJOBPORTALrequest::getVar('wpjobportallt');
            $wpjobportal_array[] = array('link' => get_the_permalink(), 'text' => esc_html(__('Control Panel', 'wp-job-portal')));
            $wpjobportal_staticUrl = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_url, 'wpjobportallt'=>'controlpanel')), 'text' => esc_html(__('Dashboard', 'wp-job-portal')));
            if ($wpjobportal_layout == 'printresume' || $wpjobportal_layout == 'pdf')
                return $wpjobportal_head ? '' : false; // b/c we have print and pdf layouts
            if ($wpjobportal_module != null) {
                switch ($wpjobportal_module) {
                    case 'company':
                    case 'multicompany':
                       // Add default module link
                        if(in_array('multicompany', wpjobportal::$_active_addons)){
                                $wpjobportal_mod = "multicompany";

                            }else{
                                $wpjobportal_mod = "company";
                            }
                        switch ($wpjobportal_layout) {
                            case 'addcompany':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=> $wpjobportal_mod, 'wpjobportallt'=>'mycompanies')), 'text' => esc_html(__('My Companies', 'wp-job-portal')));

                                $wpjobportal_text = ($wpjobportal_isnew) ? esc_html(__('Add','wp-job-portal')) .' '. esc_html(__('Company', 'wp-job-portal')) : esc_html(__('Edit','wp-job-portal')) .' '. esc_html(__('Company', 'wp-job-portal'));
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_mod, 'wpjobportallt'=>'addcompany')), 'text' => $wpjobportal_text);
                                break;
                            case 'mycompanies':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_mod, 'wpjobportallt'=>'mycompanies')), 'text' => esc_html(__('My Companies', 'wp-job-portal')));
                                break;
                            case 'companies':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_mod, 'wpjobportallt'=>'companies')), 'text' => esc_html(__('Companies', 'wp-job-portal')));
                                break;
                            case 'featuredcompanies':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'featuredcompany', 'wpjobportallt'=>'featuredcompanies')), 'text' => esc_html(__('Featured Companies', 'wp-job-portal')));
                                break;
                            case 'viewcompany':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                if (WPJOBPORTALincluder::getObjectClass('user')->isemployer()) {
                                    $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=> $wpjobportal_mod, 'wpjobportallt'=>'mycompanies')), 'text' => esc_html(__('My Companies', 'wp-job-portal')));
                                }
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=> $wpjobportal_mod, 'wpjobportallt'=>'viewcompany')), 'text' => esc_html(__('Company Information', 'wp-job-portal')));
                                break;
                        }
                        break;
                    case 'departments':
                    case 'departments':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'adddepartment':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'departments', 'wpjobportallt'=>'mydepartments')), 'text' => esc_html(__('My Departments', 'wp-job-portal')));
                                $wpjobportal_text = ($wpjobportal_isnew) ? esc_html(__('Add','wp-job-portal')) .' '. esc_html(__('Department', 'wp-job-portal')) : esc_html(__('Edit','wp-job-portal')) .' '. esc_html(__('Department', 'wp-job-portal'));
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'departments', 'wpjobportallt'=>'adddepartment')), 'text' => $wpjobportal_text);
                                break;
                            case 'mydepartments':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'departments', 'wpjobportallt'=>'mydepartments')), 'text' => esc_html(__('My Departments', 'wp-job-portal')));
                                break;
                            case 'viewdepartment':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'departments', 'wpjobportallt'=>'mydepartments')), 'text' => esc_html(__('My Departments', 'wp-job-portal')));
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'departments', 'wpjobportallt'=>'viewdepartment')), 'text' => esc_html(__('View Department', 'wp-job-portal')));
					 break;
                        }
                        break;
                    case 'coverletter':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'addcoverletter':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'coverletter', 'wpjobportallt'=>'mycoverletters')), 'text' => esc_html(__('My Cover Letters', 'wp-job-portal')));
                                $wpjobportal_text = ($wpjobportal_isnew) ? esc_html(__('Add','wp-job-portal')) .' '. esc_html(__('Cover Letter', 'wp-job-portal')) : esc_html(__('Edit','wp-job-portal')) .' '. esc_html(__('Cover Letter', 'wp-job-portal'));
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'coverletter', 'wpjobportallt'=>'addcoverletter')), 'text' => $wpjobportal_text);
                                break;
                            case 'mycoverletters':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'coverletter', 'wpjobportallt'=>'mycoverletters')), 'text' => esc_html(__('My Cover Letters', 'wp-job-portal')));
                                break;
                            case 'viewcoverletter':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                if(WPJOBPORTALincluder::getObjectClass('user')->isjobseeker())
                                    $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'coverletter', 'wpjobportallt'=>'mycoverletters')), 'text' => esc_html(__('My Cover Letters', 'wp-job-portal')));

                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'coverletter', 'wpjobportallt'=>'viewcoverletter')), 'text' => esc_html(__('View Cover Letter', 'wp-job-portal')));
                           break;
                        }
                        break;
                    case 'job':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'addjob':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'myjobs')), 'text' => esc_html(__('My Jobs', 'wp-job-portal')));
                                $wpjobportal_text = ($wpjobportal_isnew) ? esc_html(__('Add New','wp-job-portal')) .' '. esc_html(__('Job', 'wp-job-portal')) : esc_html(__('Edit','wp-job-portal')) .' '. esc_html(__('Job', 'wp-job-portal')); // 2.9.4 (owner, 9 Dec 2026): = page heading "Add New Job"
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'addjob')), 'text' => $wpjobportal_text);
                                break;
                            case 'myjobs':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                /*if(!WPJOBPORTALincluder::getObjectClass('user')->isguest()){*/
                                    $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'myjobs')), 'text' => esc_html(__('My Jobs', 'wp-job-portal')));
                                /*}*/
                                break;
                            case 'viewjob':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                if (WPJOBPORTALincluder::getObjectClass('user')->isemployer()) {
                                    $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'myjobs')), 'text' => esc_html(__('My Jobs', 'wp-job-portal')));
                                }
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'viewjob')), 'text' => esc_html(__('View Job', 'wp-job-portal')));
                                break;
                            case 'jobsbycategories':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobsbycategories')), 'text' => esc_html(__('Jobs By Categories', 'wp-job-portal')));
                                break;
                            case 'jobsbytypes':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobsbycategories')), 'text' => esc_html(__('Jobs By Types', 'wp-job-portal')));
                                break;
                            case 'jobsbycities':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobsbycities')), 'text' => esc_html(__('Jobs By Cities', 'wp-job-portal')));
                                break;
                            case 'jobs':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobsbycategories')), 'text' => esc_html(__('Jobs', 'wp-job-portal')));
                                break;
                            case 'newestjobs':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobsbycategories')), 'text' => esc_html(__('Newest Jobs', 'wp-job-portal')));
                                break;
                            case 'featuredjobs':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'featuredjob', 'wpjobportallt'=>'featuredjobs')), 'text' => esc_html(__('Featured Jobs', 'wp-job-portal')));
                                break;
                        }
                            break;
                        case 'shortlist':
                            switch ($wpjobportal_layout) {
                                case 'shortlistedjobs':
                                    $wpjobportal_array[] = $wpjobportal_staticUrl;
                                    $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'shortlistedjobs')), 'text' => esc_html(__('Saved Jobs', 'wp-job-portal')));
                                    break;
                            }
                        break;
                        case 'visitorcanaddjob':
                            switch ($wpjobportal_layout) {
                                case 'visitoraddjob':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_text = ($wpjobportal_isnew) ? esc_html(__('Add','wp-job-portal')) .' '. esc_html(__('Job', 'wp-job-portal')) : esc_html(__('Edit','wp-job-portal')) .' '. esc_html(__('Job', 'wp-job-portal'));
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'addjob')), 'text' => $wpjobportal_text);
                                break;

                            }
                            break;
                        case 'message':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'employermessages':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'message', 'wpjobportallt'=>'employermessages')), 'text' => esc_html(__('Messages', 'wp-job-portal')));
                                break;
                            case 'jobseekermessages':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'message', 'wpjobportallt'=>'jobseekermessages')), 'text' => esc_html(__('Messages', 'wp-job-portal'))); // 2.9.4 (LOW): crumb = heading
                                break;
                            case 'jobmessages':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'message', 'wpjobportallt'=>'employermessages')), 'text' => esc_html(__('Messages', 'wp-job-portal')));
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'message', 'wpjobportallt'=>'jobmessages')), 'text' => esc_html(__('Job Messages', 'wp-job-portal')));
                                break;
                            case 'sendmessage':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                if (wpjobportalincluder::getObjectClass('user')->isemployer()) {
                                    $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'message', 'wpjobportallt'=>'employermessages')), 'text' => esc_html(__('Messages', 'wp-job-portal')));
                                } else {
                                    $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'message', 'wpjobportallt'=>'jobseekermessages')), 'text' => esc_html(__('Messages', 'wp-job-portal')));
                                }
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'message', 'wpjobportallt'=>'sendmessage')), 'text' => esc_html(__('Send Message', 'wp-job-portal')));
                                break;
                        }
                        break;
                    case 'resumesearch':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'resumesearch':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resumesearch', 'wpjobportallt'=>'resumesearch')), 'text' => esc_html(__('Resume Search', 'wp-job-portal')));
                                break;
                            case 'resumesavesearch':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => get_the_permalink(), 'text' => esc_html(__('Saved Searches', 'wp-job-portal')));
                                break;
                            case 'resumes':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => get_the_permalink(), 'text' => esc_html(__('Resume List', 'wp-job-portal')));
                                break;
                        }
                        break;
                case 'purchasehistory':
                        // Add default module link
                switch ($wpjobportal_layout) {
                        case 'employerpurchasehistory':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'purchasehistory', 'wpjobportallt'=>'employerpurchasehistory')), 'text' => esc_html(__('Purchase History', 'wp-job-portal')));
                            break;
                        case 'jobseekerpurchasehistory':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'purchasehistory', 'wpjobportallt'=>'jobseekerpurchasehistory')), 'text' => esc_html(__('Purchase History', 'wp-job-portal')));
                            break;
                        case 'mysubscriptions':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'purchasehistory', 'wpjobportallt'=>'mysubscriptions')), 'text' => esc_html(__('My Subscriptions','wp-job-portal')));
                            break;
                        case 'purchasehistory':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'purchasehistory', 'wpjobportallt'=>'purchasehistory')), 'text' => esc_html(__('My  Packages', 'wp-job-portal')));
                            break;
                        case 'paydepartment':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                           $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'departments', 'wpjobportallt'=>'mydepartments')), 'text' => esc_html(__('My Departments', 'wp-job-portal')));
                                   $wpjobportal_array[] = array('text'=>esc_html(__('Select Payment', 'wp-job-portal')));


                            break;
                        case 'payjobapply':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'wpjobportallt'=>'myappliedjobs')), 'text' => esc_html(__('My Applied Jobs', 'wp-job-portal')));
                                   $wpjobportal_array[] = array('text'=>esc_html(__('Select Payment', 'wp-job-portal')));
                            break;
                        case 'paycompany':
                        case 'payfeaturedcompany':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'multicompany', 'wpjobportallt'=>'mycompanies')), 'text' => esc_html(__('My Companies', 'wp-job-portal')));
                                   $wpjobportal_array[] = array('text'=>esc_html(__('Select Payment', 'wp-job-portal')));
                             break;

                        case 'payjob':
                        case 'payfeaturedjob':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'myjobs')), 'text' => esc_html(__('My Jobs', 'wp-job-portal')));
                                   $wpjobportal_array[] = array('text'=>esc_html(__('Select Payment', 'wp-job-portal')));
                             break;
                         case 'payresumesearch':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resumesearch', 'wpjobportallt'=>'resumesavesearch')), 'text' => esc_html(__('Resume Save Searches', 'wp-job-portal')));
                                   $wpjobportal_array[] = array('text'=>esc_html(__('Select Payment', 'wp-job-portal')));
                            break;
                        case 'payresume':
                        case 'payfeaturedresume':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'multiresume', 'wpjobportallt'=>'myresumes')), 'text' => esc_html(__('My Resumes', 'wp-job-portal')));
                                   $wpjobportal_array[] = array('text'=>esc_html(__('Select Payment', 'wp-job-portal')));
                            break;
                    }
                break;
                case 'package':
                    switch ($wpjobportal_layout) {
                        case 'packages':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'package', 'wpjobportallt'=>'packages')), 'text' => esc_html(__('Packages', 'wp-job-portal')));
                            break;
                    }

                    break;
                case 'invoice':
                    switch ($wpjobportal_layout) {
                        case 'myinvoices':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'invoice', 'wpjobportallt'=>'myinvoices')), 'text' => esc_html(__('My Invoices', 'wp-job-portal')));
                            break;
                    }

                    break;
                case 'folder':
                    // Add default module link
                    switch ($wpjobportal_layout) {
                        case 'addfolder':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'folder', 'wpjobportallt'=>'myfolders')), 'text' => esc_html(__('My Folders', 'wp-job-portal')));
                            $wpjobportal_text = ($wpjobportal_isnew) ? esc_html(__('Add','wp-job-portal')) .' '. esc_html(__('Folder', 'wp-job-portal')) : esc_html(__('Edit','wp-job-portal')) .' '. esc_html(__('Folder', 'wp-job-portal'));
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'folder', 'wpjobportallt'=>'addfolder')), 'text' => $wpjobportal_text);
                            break;
                        case 'myfolders':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'folder', 'wpjobportallt'=>'myfolders')), 'text' => esc_html(__('My Folders', 'wp-job-portal')));
                            break;
                        case 'viewfolder':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'folder', 'wpjobportallt'=>'myfolders')), 'text' => esc_html(__('My Folders', 'wp-job-portal')));
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'folder', 'wpjobportallt'=>'viewfolder')), 'text' => esc_html(__('View Folder', 'wp-job-portal')));
                            break;
                    }
                    break;
                case 'folderresume':
                    // Add default module link
                    switch ($wpjobportal_layout) {
                        case 'folderresume':
                            $wpjobportal_array[] = $wpjobportal_staticUrl;
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'folder', 'wpjobportallt'=>'myfolders')), 'text' => esc_html(__('My Folders', 'wp-job-portal')));
                            $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'folderresume', 'wpjobportallt'=>'folderresume')), 'text' => esc_html(__('Folder Resumes', 'wp-job-portal')));
                            break;
                    }
                    break;
                    case 'resume':
                    case 'multiresume':
                        if(in_array('multiresume', wpjobportal::$_active_addons)){
                            $wpjobportal_modresume = "multiresume";
                        }else{
                            $wpjobportal_modresume = "resume";
                        }
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'addresume':
                                $wpjobportal_text = ($wpjobportal_isnew) ? esc_html(__('Add','wp-job-portal')) .' '. esc_html(__('Resume', 'wp-job-portal')) : esc_html(__('Edit','wp-job-portal')) .' '. esc_html(__('Resume', 'wp-job-portal'));
                                    $wpjobportal_array[] = $wpjobportal_staticUrl;
                                if (!WPJOBPORTALincluder::getObjectClass('user')->isguest() && in_array('multiresume', wpjobportal::$_active_addons)) {
                                    $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'myresumes')), 'text' => esc_html(__('My Resumes', 'wp-job-portal')));
                                    $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'addresume')), 'text' => $wpjobportal_text );
                                } else {
                                    $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'addresume')), 'text' => $wpjobportal_text );
                                }
                                break;
                            case 'myresumes':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=> $wpjobportal_modresume, 'wpjobportallt'=>'myresumes')), 'text' => esc_html(__('My Resumes', 'wp-job-portal')));
                                break;
                            case 'resumes':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'resumebycategory')), 'text' => esc_html(__('Resumes', 'wp-job-portal')));
                                break;
                            case 'featuredresumes':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'featureresume', 'wpjobportallt'=>'featuredresumes')), 'text' => esc_html(__('Featured Resumes', 'wp-job-portal')));
                                break;
                            case 'resumebycategory':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'resumebycategory')), 'text' => esc_html(__('Resume By Categories', 'wp-job-portal')));
                                break;
                            case 'viewresume':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                // 2.9.4 (LOW, 10 Dec 2026): a resume opened as a job application gets the Applicants trail (same check as
                                // the "< Applicants" back link in viewresume.php: the add-on confirms the viewer may manage that job).
                                $wpjobportal_rv_app = (!is_admin() && isset(wpjobportal::$_data[0]['personal_section']))
                                    ? apply_filters('wpjobportal_resume_view_back_args', array(), wpjobportal::$_data[0]['personal_section']) : array();
                                if (is_array($wpjobportal_rv_app) && !empty($wpjobportal_rv_app['url'])) {
                                    $wpjobportal_array[] = array('link' => WPJOBPORTALincluder::getObjectClass('user')->isemployer() ? wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'myjobs')) : '', 'text' => esc_html(__('My Jobs', 'wp-job-portal')));
                                    $wpjobportal_array[] = array('link' => $wpjobportal_rv_app['url'], 'text' => esc_html(__('Applicants', 'wp-job-portal')));
                                } elseif (WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()) {
                                    $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=> $wpjobportal_modresume, 'wpjobportallt'=>'myresumes')), 'text' => esc_html(__('My Resumes', 'wp-job-portal')));
                                }
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=> $wpjobportal_modresume, 'wpjobportallt'=>'viewresume')), 'text' => esc_html(__('View Resume', 'wp-job-portal')));
                                break;
                        }
                        break;
                    case 'jobapply':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'myappliedjobs':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'wpjobportallt'=>'myappliedjobs')), 'text' => esc_html(__('My Applied Jobs', 'wp-job-portal')));
                                break;
                            case 'jobappliedresume':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                /*
                                 * My Jobs is an employer's page - the layout
                                 * requires isemployer() - but this one is
                                 * reached by recruiters too, who are not
                                 * employers. They were being handed a crumb
                                 * that dropped them on the role-selection page,
                                 * which reads like the site has forgotten who
                                 * they are. They keep the step, without the link.
                                 */
                                $wpjobportal_myjobs_link = WPJOBPORTALincluder::getObjectClass('user')->isemployer()
                                    ? wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'myjobs'))
                                    : '';
                                $wpjobportal_array[] = array('link' => $wpjobportal_myjobs_link, 'text' => esc_html(__('My Jobs', 'wp-job-portal')));
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'wpjobportallt'=>'jobappliedresume')), 'text' => esc_html(__('Applicants', 'wp-job-portal'))) /* 2.9.3 owner 2 Dec: was Job Applied Resume */;
                                break;
                        }
                        break;
                        case 'jobalert':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'jobalert':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobalert', 'wpjobportallt'=>'jobalert')), 'text' => esc_html(__('Job Alert Info', 'wp-job-portal'))); // 2.9.4 (owner, 9 Dec 2026): = page heading
                                break;
                        }
                        break;
                    case 'jobsearch':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'jobsearch':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobsearch', 'wpjobportallt'=>'jobsearch')), 'text' => esc_html(__('Job Search', 'wp-job-portal')));
                                break;
                            /*
                             * Saved job searches arrived with 2.7.0 and nothing
                             * here knew the layout, so the trail was built empty
                             * - the wrapper rendered with no crumbs in it and the
                             * page began at "You have not saved any searches
                             * yet", with no way back to the dashboard. The
                             * employer's half has said "Dashboard / Saved
                             * Searches" all along; this is the same, for the
                             * other side.
                             */
                            case 'jobsavesearch':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => get_the_permalink(), 'text' => esc_html(__('Saved Searches', 'wp-job-portal')));
                                break;
                        }
                        break;
                    case 'jobseeker':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'controlpanel':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobseeker', 'wpjobportallt'=>'controlpanel')), 'text' => esc_html(__('Control Panel', 'wp-job-portal')));
                                break;
                        }
                        break;
                    case 'employer':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'controlpanel':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'employer', 'wpjobportallt'=>'controlpanel')), 'text' => esc_html(__('Control Panel', 'wp-job-portal')));
                                break;
                        }
                        break;
                    case 'wpjobportal':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'login':
                                $wpjobportal_defaultUrl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'wpjobportal', 'wpjobportallt'=>'login'));
                                $wpjobportal_lrlink = WPJOBPORTALincluder::getJSModel('configuration')->getLoginRegisterRedirectLink($wpjobportal_defaultUrl,'login');
                                $wpjobportal_array[] = $wpjobportal_staticUrl; // 2.9.4 (owner yes, 14 Dec 2026): login had only one visible step, so no trail
                                $wpjobportal_array[] = array('link' => $wpjobportal_lrlink, 'text' => esc_html(__('Login', 'wp-job-portal'))); // 2.9.4 (LOW): = heading
                                break;
                        }
                        break;
                    case 'user':
                        // Add default module link
                        switch ($wpjobportal_layout) {
                            case 'regemployer':
                                $wpjobportal_defaultUrl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'user', 'wpjobportallt'=>'userregister'));
                                $wpjobportal_lrlink = WPJOBPORTALincluder::getJSModel('configuration')->getLoginRegisterRedirectLink($wpjobportal_defaultUrl,'register');
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => $wpjobportal_lrlink, 'text' => esc_html(__('Register', 'wp-job-portal')));
                                break;
                            case 'userregister': // 2.9.4 (owner yes, 14 Dec 2026): /user-register/ had no trail; same as the job seeker register page
                            case 'regjobseeker':
                                $wpjobportal_defaultUrl = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'user', 'wpjobportallt'=>'userregister'));
                                $wpjobportal_lrlink = WPJOBPORTALincluder::getJSModel('configuration')->getLoginRegisterRedirectLink($wpjobportal_defaultUrl,'register');
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => $wpjobportal_lrlink, 'text' => esc_html(__('Register', 'wp-job-portal')));
                                break;
                            case 'formprofile':
                                $wpjobportal_array[] = $wpjobportal_staticUrl;
                                $wpjobportal_array[] = array('link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'user', 'wpjobportallt'=>'userregister')), 'text' => esc_html(__('Edit Profile', 'wp-job-portal')));
                                break;
                        }
                        break;
                }
            }
        }

        if (isset($wpjobportal_array)) {
            /*
             * Let an add-on name the page it drew.
             *
             * The trail is decided from wpjobportalme and wpjobportallt, which
             * an add-on view does not change: Recruit Suite and Marketplace
             * both render inside employer/controlpanel, so every screen either
             * one of them draws would end on the same "Control Panel" leaf and
             * none of them could say where the reader actually is. They know
             * the title of the view they just rendered; this lets them say so.
             */
            $wpjobportal_array = (array) apply_filters('wpjobportal_breadcrumbs', $wpjobportal_array, $wpjobportal_module, $wpjobportal_layout);
            $wpjobportal_count = count($wpjobportal_array);
            if ($wpjobportal_head) {
                // The first step (Control Panel) is never shown, so two visible steps need three.
                if ($wpjobportal_count < 3) {
                    return '';
                }
                $wpjobportal_html = '<nav class="' . esc_attr($wpjobportal_class) . ' wjportal-page-crumbs" aria-label="' . esc_attr__('Breadcrumb', 'wp-job-portal') . '">';
                $wpjobportal_i = 0;
                foreach ($wpjobportal_array AS $obj) {
                    if ($wpjobportal_i > 0) {
                        $wpjobportal_ct = esc_html(wpjobportal::wpjobportal_getVariableValue($obj['text']));
                        if ($wpjobportal_i == ($wpjobportal_count - 1)) {
                            $wpjobportal_html .= '<span class="wjportal-breadcrumbs-links wjportal-breadcrumbs-lastlink" aria-current="page">' . $wpjobportal_ct . '</span>';
                        } elseif (empty($obj['link'])) {
                            $wpjobportal_html .= '<span class="wjportal-breadcrumbs-links wjportal-breadcrumbs-nolink">' . $wpjobportal_ct . '</span>';
                        } else {
                            $wpjobportal_html .= '<span class="wjportal-breadcrumbs-links"><a class="wjportal-breadcrumbs-link" href="' . esc_url($obj['link']) . '">' . $wpjobportal_ct . '</a></span>';
                        }
                    }
                    $wpjobportal_i++;
                }
                return $wpjobportal_html . '</nav>';
            }
            $wpjobportal_i = 0;
            echo '<div class="wjportal-breadcrumbs-wrp">';
            foreach ($wpjobportal_array AS $obj) {
                if ($wpjobportal_i == 0) {
                   // echo '<div class="wjportal-breadcrumbs-home"><a href="' . esc_url($obj['link']) . '"></a></div>';
                } else {
                    if ($wpjobportal_i == ($wpjobportal_count - 1)) {
                        echo '<div class="wjportal-breadcrumbs-links wjportal-breadcrumbs-lastlink">' . esc_html(wpjobportal::wpjobportal_getVariableValue($obj['text'])) . '</div>';
                    } elseif (empty($obj['link'])) {
                        /*
                         * A step in the trail that this visitor cannot open.
                         *
                         * It still belongs in the trail - it says where they
                         * are - but offering it as a link sends them somewhere
                         * that refuses them, which is worse than not offering
                         * it at all.
                         */
                        echo '<div class="wjportal-breadcrumbs-links wjportal-breadcrumbs-firstlinks wjportal-breadcrumbs-nolink">' . esc_html(wpjobportal::wpjobportal_getVariableValue($obj['text'])) . '</div>';
                    } else {
                        echo '<div class="wjportal-breadcrumbs-links wjportal-breadcrumbs-firstlinks"><a class="wjportal-breadcrumbs-link" href="' . esc_url($obj['link']) . '">' . esc_html(wpjobportal::wpjobportal_getVariableValue($obj['text'])) . '</a></div>';
                    }
                }
                $wpjobportal_i++;
            }
            echo '</div>';
        }
        if ($wpjobportal_head) {
            return '';
        }
    }

}

$WPJOBPORTALbreadcrumbs = new WPJOBPORTALbreadcrumbs;
?>
