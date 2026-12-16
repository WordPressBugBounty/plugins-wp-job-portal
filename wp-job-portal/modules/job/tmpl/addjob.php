<?php
if (!defined('ABSPATH'))
die('Restricted Access');
$wpjobportal_jf_eleg = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
$wpjobportal_jf_short = WPJOBPORTALincluder::getJSModel('job')->isShortJobForm(); // 2.9.3 board 10e
?>
<?php // 2.9.3 (board 10c): page class per design; Elegant gets cards in Field Ordering order, a side card and live helpers. ?>
<div class="wjportal-main-up-wrapper <?php echo $wpjobportal_jf_eleg ? 'wjportal-jobform-eleg' : 'wjportal-jobform-std'; ?>">
<?php
$wpjobportal_job = isset(wpjobportal::$_data[0]) ? wpjobportal::$_data[0] : null;
$wpjobportal_company = isset(wpjobportal::$_data['company']) ? wpjobportal::$_data['company'] : null;
$wpjobportal_msg = isset(wpjobportal::$_data[0]) ? esc_html(__('Edit', 'wp-job-portal')) : esc_html(__('Add New', 'wp-job-portal'));
$wpjobportal_jf_myjobs_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'myjobs'));
/*
 * Live preview logo (owner yes, 3 Dec 2026): company id => saved logo url for the companies this form can pick
 * (an admin: every company; an employer: their own) plus the job's own company. wpjobportal-jobform.js shows the
 * picture of the picked company, or its initials when it has no logo - the same picture as the job listing.
 */
$wpjobportal_jf_logos = array();
if ($wpjobportal_jf_eleg) {
    $wpjobportal_jf_uid = (int) WPJOBPORTALincluder::getObjectClass('user')->uid();
    $wpjobportal_jf_own = isset($wpjobportal_job->companyid) ? (int) $wpjobportal_job->companyid : 0;
    $wpjobportal_jf_table = wpjobportal::$_db->prefix . 'wj_portal_companies';
    if (wpjobportal::$_common->wpjp_isadmin()) {
        $wpjobportal_jf_rows = wpjobportal::$_db->get_results(wpjobportal::$_db->prepare("SELECT id, logofilename FROM %i WHERE logofilename <> ''", $wpjobportal_jf_table));
    } else {
        $wpjobportal_jf_rows = wpjobportal::$_db->get_results(wpjobportal::$_db->prepare("SELECT id, logofilename FROM %i WHERE logofilename <> '' AND (uid = %d OR id = %d)", $wpjobportal_jf_table, $wpjobportal_jf_uid, $wpjobportal_jf_own));
    }
    if (!empty($wpjobportal_jf_rows)) {
        $wpjobportal_jf_updir = wp_upload_dir();
        $wpjobportal_jf_logobase = $wpjobportal_jf_updir['baseurl'] . '/' . WPJOBPORTALincluder::getJSModel('configuration')->getConfigValue('data_directory') . '/data/employer/comp_';
        foreach ($wpjobportal_jf_rows as $wpjobportal_jf_row) {
            $wpjobportal_jf_logos[(int) $wpjobportal_jf_row->id] = esc_url_raw($wpjobportal_jf_logobase . (int) $wpjobportal_jf_row->id . '/logo/' . $wpjobportal_jf_row->logofilename);
        }
    }
}
?>
<div class="wjportal-main-wrapper wjportal-clearfix">
    <div class="wjportal-page-header">
        <?php
            if (true) { // 2.9.3 head in both designs (owner A, 1 Dec)
                // Board 10c header: back link, H1, one status line (edit only), Preview Job on the right (edit only).
                echo '<div class="wjportal-jf-head"><div class="wjportal-jf-headtext">';
                echo WPJOBPORTALbreadcrumbs::getPageBack($wpjobportal_jf_myjobs_url, __('My Jobs', 'wp-job-portal'), 'wjportal-jf-back'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 2.9.4 (owner A, 9 Dec 2026): setting decides trail/back link; escaped inside getPageBack()
            }
            WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'job' , 'wpjobportal_layout' => 'addjob','wpjobportal_job' => $wpjobportal_job));
            if (true) { // 2.9.3 head in both designs (owner A, 1 Dec)
                if (!empty($wpjobportal_job->id)) {
                    $wpjobportal_jf_parts = array();
                    if (!empty($wpjobportal_job->title)) {
                        $wpjobportal_jf_parts[] = esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->title));
                    }
                    $wpjobportal_jf_stop = !empty($wpjobportal_job->stoppublishing) ? strtotime((string) $wpjobportal_job->stoppublishing) : 0;
                    $wpjobportal_jf_now = strtotime(date_i18n('Y-m-d H:i:s'));
                    if ((int) $wpjobportal_job->status === 0) {
                        $wpjobportal_jf_parts[] = esc_html__('Waiting For Approval', 'wp-job-portal');
                    } elseif ((int) $wpjobportal_job->status === -1) {
                        $wpjobportal_jf_parts[] = esc_html__('Rejected', 'wp-job-portal');
                    } elseif ($wpjobportal_jf_stop && $wpjobportal_jf_stop < $wpjobportal_jf_now) {
                        $wpjobportal_jf_parts[] = esc_html__('Expired', 'wp-job-portal');
                    } else {
                        $wpjobportal_jf_parts[] = esc_html__('Published', 'wp-job-portal');
                    }
                    if ($wpjobportal_jf_stop && $wpjobportal_jf_stop >= $wpjobportal_jf_now) {
                        $wpjobportal_jf_parts[] = esc_html(sprintf(__('Closes %s', 'wp-job-portal'), date_i18n(wpjobportal::$_configuration['date_format'], $wpjobportal_jf_stop)));
                        $wpjobportal_jf_left = (int) floor((strtotime(date('Y-m-d', $wpjobportal_jf_stop)) - strtotime(date_i18n('Y-m-d'))) / DAY_IN_SECONDS); // calendar days, same sum as My Jobs (joblist.php)
                        $wpjobportal_jf_parts[] = esc_html(sprintf(_n('%s day left', '%s days left', $wpjobportal_jf_left, 'wp-job-portal'), number_format_i18n($wpjobportal_jf_left)));
                    }
                    echo '<p class="wjportal-jf-status">' . implode(' · ', $wpjobportal_jf_parts) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- parts escaped above
                } elseif ($wpjobportal_jf_short) {
                    echo '<p class="wjportal-jf-status">' . esc_html__('Post a job in a minute: only the key details.', 'wp-job-portal') . '</p>';
                } else {
                    echo '<p class="wjportal-jf-status">' . esc_html__('Describe the role so the right people apply.', 'wp-job-portal') . '</p>';
                }
                echo '</div>';
                if (!empty($wpjobportal_job->id) && !empty($wpjobportal_job->alias)) {
                    $wpjobportal_jf_view_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'viewjob', 'wpjobportalid'=>$wpjobportal_job->alias . '-' . $wpjobportal_job->id));
                    echo '<a class="wjportal-jf-preview-btn" href="' . esc_url($wpjobportal_jf_view_url) . '" target="_blank" rel="noopener"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>' . esc_html__('Preview Job', 'wp-job-portal') . '</a>';
                }
                echo '</div>';
            }
            if(!WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_hold_messages' => 1, 'wpjobportal_module' =>'job'))){
                return;
            }
        ?>
    </div>
    <?php WPJOBPORTALMessages::printHeldLayoutMessage(); // 2.9.4 Standard: messages under the heading line ?>
    <?php if (wpjobportal::$_error_flag == null) { ?>
    <?php
    // W-3: say up front that a company comes first, not halfway down the form.
    $wpjobportal_start_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
    if (!WPJOBPORTALincluder::getObjectClass('user')->isguest() && WPJOBPORTALincluder::getObjectClass('user')->isemployer() && !WPJOBPORTAL_Employer_Start::has_company($wpjobportal_start_uid)) { ?>
        <div class="wjportal-needs-company-top" role="note">
            <div>
                <strong><?php echo esc_html__('First, add your company', 'wp-job-portal'); ?></strong>
                <p><?php echo esc_html__('Every job is posted under a company. Add yours - it takes a minute - and you will come straight back here to post the job.', 'wp-job-portal'); ?></p>
            </div>
            <a class="wjportal-needs-company-btn" href="<?php echo esc_url(WPJOBPORTAL_Employer_Start::add_company_url()); ?>"><?php echo esc_html__('Add your company', 'wp-job-portal'); ?></a>
        </div>
    <?php } ?>
    <div class="wjportal-form-wrp wjportal-add-job-form">
        <form class="wjportal-form wpjp-ds-form" id="wpjobportal-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'task'=>'savejob'))); ?>">
            <?php
                if(in_array('credits', wpjobportal::$_active_addons)){
                    $wpjobportal_submissionType = wpjobportal::$_config->getConfigValue('submission_type');
                    if($wpjobportal_submissionType == 3  && !empty(wpjobportal::$_data['package'])){
                        WPJOBPORTALincluder::getTemplate('job/views/packages',array('wpjobportal_package' => wpjobportal::$_data['package']));
                    }
                }
                $wpjobportal_termsandconditions_flag = 0;
                $wpjobportal_formfields = WPJOBPORTALincluder::getTemplate('job/form-fields', array(
                    'wpjobportal_job' => $wpjobportal_job,
                    'wpjobportal_company' => $wpjobportal_company
                ));
                // Cards follow the admin's Field Ordering (both designs): walk the fields in order and start a new card
                // where the kind of field changes. Custom fields (and any field not listed) stay in the card they
                // land in, so the admin's order is never changed. Labels come from Field Ordering.
                    $wpjobportal_jf_kinds = array(
                        'jobtitle' => 'basics', 'jobcategory' => 'basics', 'company' => 'basics', 'jobtype' => 'basics', 'department' => 'basics', 'jobstatus' => 'basics',
                        'jobsalaryrange' => 'pay', 'workplace_type' => 'pay', 'city' => 'pay', 'map' => 'pay',
                        'duration' => 'details', 'experience' => 'details', 'careerlevel' => 'details', 'is_urgent' => 'details', 'noofjobs' => 'details', 'tags' => 'details', 'joblink' => 'details', 'heighesteducation' => 'details',
                        'description' => 'desc', 'qualifications' => 'desc', 'prefferdskills' => 'desc', 'agreement' => 'desc',
                        'startpublishing' => 'publish', 'stoppublishing' => 'publish', 'emailsetting' => 'publish', 'sendemail' => 'publish', 'sendmeresume' => 'publish', 'filter' => 'publish', 'metakeywords' => 'publish', 'metadescription' => 'publish', 'termsandconditions' => 'publish',
                    );
                    $wpjobportal_jf_titles = array(
                        'basics' => __('Basics', 'wp-job-portal'),
                        'pay' => __('Salary & Location', 'wp-job-portal'),
                        'details' => __('Details', 'wp-job-portal'),
                        'desc' => __('Description', 'wp-job-portal'),
                        'publish' => __('Publishing', 'wp-job-portal'),
                        'short' => __('Job Details', 'wp-job-portal'),
                        'extra' => __('Additional Information', 'wp-job-portal'),
                    );
                    /*
                     * 2.9.4 (owner, 10 Dec): custom fields after the LAST built-in field get their own card ("Additional
                     * Information") instead of joining the last card (Publishing). New custom fields are added at the end of
                     * Field Ordering, so this is where they normally are. Custom fields placed between built-in fields stay
                     * in the card they land in (the admin's order wins).
                     */
                    if (!$wpjobportal_jf_short && is_array($wpjobportal_formfields)) {
                        $wpjobportal_jf_tail = array();
                        foreach ($wpjobportal_formfields as $wpjobportal_jf_row) {
                            $wpjobportal_jf_rk = isset($wpjobportal_jf_row['wpjobportal_field']->field) ? $wpjobportal_jf_row['wpjobportal_field']->field : '';
                            if (isset($wpjobportal_jf_kinds[$wpjobportal_jf_rk])) {
                                $wpjobportal_jf_tail = array(); // a built-in field: what came before is not the tail
                            } elseif ($wpjobportal_jf_rk !== '' && !empty($wpjobportal_jf_row['wpjobportal_field']->isuserfield)) {
                                $wpjobportal_jf_tail[] = $wpjobportal_jf_rk;
                            }
                        }
                        foreach ($wpjobportal_jf_tail as $wpjobportal_jf_rk) {
                            $wpjobportal_jf_kinds[$wpjobportal_jf_rk] = 'extra';
                        }
                    }
                    /*
                     * 2.9.4 (owner, 10 Dec - tester): a card's title says what it holds. With a custom Field Ordering
                     * (or the 2.9.3 order kept on upgrade) a kind can be split over several cards, so "Salary & Location"
                     * could hold only City/Map and "Basics" only Type. $keys = the card's built-in fields (key => label),
                     * custom fields not counted. Grouped order (fresh 2.9.4) keeps the titles above.
                     */
                    $wpjobportal_jf_card_title = function ($kind, $keys) use ($wpjobportal_jf_titles) {
                        $wpjobportal_ct_default = isset($wpjobportal_jf_titles[$kind]) ? $wpjobportal_jf_titles[$kind] : '';
                        $wpjobportal_ct_known = array_keys((array) $keys);
                        if (empty($wpjobportal_ct_known)) {
                            return $wpjobportal_ct_default;
                        }
                        if ($kind === 'pay') {
                            $wpjobportal_ct_pay = array_intersect($wpjobportal_ct_known, array('jobsalaryrange', 'workplace_type'));
                            $wpjobportal_ct_loc = array_intersect($wpjobportal_ct_known, array('city', 'map'));
                            if (!empty($wpjobportal_ct_pay) && !empty($wpjobportal_ct_loc)) {
                                return $wpjobportal_ct_default;
                            }
                            if (!empty($wpjobportal_ct_loc)) {
                                return __('Location', 'wp-job-portal');
                            }
                            return count($wpjobportal_ct_pay) > 1 ? __('Salary & Workplace', 'wp-job-portal') : (string) reset($keys);
                        }
                        if ($kind === 'publish') {
                            return array_intersect($wpjobportal_ct_known, array('startpublishing', 'stoppublishing')) ? $wpjobportal_ct_default : __('Settings', 'wp-job-portal');
                        }
                        if (($kind === 'basics' || $kind === 'details') && count($wpjobportal_ct_known) === 1) {
                            return (string) reset($keys); // one built-in field: its own name from Field Ordering (e.g. Type, Tags)
                        }
                        return $wpjobportal_ct_default;
                    };
                    $wpjobportal_jf_field_label = function ($row) {
                        $wpjobportal_fl = isset($row['wpjobportal_title']) ? $row['wpjobportal_title'] : (isset($row['wpjobportal_field']->fieldtitle) ? $row['wpjobportal_field']->fieldtitle : '');
                        return wpjobportal::wpjobportal_getVariableValue($wpjobportal_fl);
                    };
                if ($wpjobportal_jf_eleg) {
                    $wpjobportal_jf_icons = array(
                        'basics' => '<rect x="3" y="7" width="18" height="13" rx="2"></rect><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path>',
                        'pay' => '<path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"></path><circle cx="12" cy="10" r="2.5"></circle>',
                        'details' => '<path d="M4 6h16M4 12h10M4 18h7"></path><circle cx="18" cy="16" r="3"></circle>',
                        'desc' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path><path d="M14 3v6h6M8 13h8M8 17h5"></path>',
                        'publish' => '<rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M3 10h18M8 3v4M16 3v4"></path>',
                        'short' => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"></path>',
                        'salary' => '<rect x="2" y="6" width="20" height="12" rx="2"></rect><circle cx="12" cy="12" r="2.5"></circle><path d="M6 12h.01M18 12h.01"></path>',
                        'extra' => '<path d="M9 6h11M9 12h11M9 18h11"></path><circle cx="4.5" cy="6" r="1"></circle><circle cx="4.5" cy="12" r="1"></circle><circle cx="4.5" cy="18" r="1"></circle>',
                    );
                    $wpjobportal_jf_cards = array();
                    foreach ($wpjobportal_formfields as $wpjobportal_formfield) {
                        $wpjobportal_jf_key = isset($wpjobportal_formfield['wpjobportal_field']->field) ? $wpjobportal_formfield['wpjobportal_field']->field : '';
                        $wpjobportal_jf_kind = isset($wpjobportal_jf_kinds[$wpjobportal_jf_key]) ? $wpjobportal_jf_kinds[$wpjobportal_jf_key] : '';
                        if ($wpjobportal_jf_short) {
                            $wpjobportal_jf_kind = 'short'; // board 10e: the short form is one card
                        }
                        $wpjobportal_jf_last = count($wpjobportal_jf_cards) - 1;
                        if ($wpjobportal_jf_last < 0 || ($wpjobportal_jf_kind !== '' && $wpjobportal_jf_kind !== $wpjobportal_jf_cards[$wpjobportal_jf_last]['kind'])) {
                            $wpjobportal_jf_cards[] = array('kind' => $wpjobportal_jf_kind !== '' ? $wpjobportal_jf_kind : 'details', 'html' => '', 'keys' => array());
                            $wpjobportal_jf_last = count($wpjobportal_jf_cards) - 1;
                        }
                        if ($wpjobportal_jf_kind !== '' && !$wpjobportal_jf_short) {
                            $wpjobportal_jf_cards[$wpjobportal_jf_last]['keys'][$wpjobportal_jf_key] = $wpjobportal_jf_field_label($wpjobportal_formfield);
                        }
                        ob_start();
                        WPJOBPORTALincluder::getTemplate('templates/form-field', $wpjobportal_formfield);
                        $wpjobportal_jf_cards[$wpjobportal_jf_last]['html'] .= ob_get_clean();
                    }
                }
                $wpjobportal_termsandconditions_flag = 0;
                if(isset(wpjobportal::$_data[2]) && !empty(wpjobportal::$_data[2])){ // to handle log errors
                    foreach (wpjobportal::$_data[2] AS $wpjobportal_field) {
                        switch ($wpjobportal_field->field) {
                            case 'termsandconditions':
                            if(!isset(wpjobportal::$_data[0])){
                                $wpjobportal_termsandconditions_flag = 1;
                                $wpjobportal_termsandconditions_fieldtitle = $wpjobportal_field->fieldtitle;
                                $wpjobportal_termsandconditions_link = get_the_permalink(wpjobportal::$_configuration['terms_and_conditions_page_job']);
                            }
                        break;
                        }
                    }
                }
                ob_start();
                if($wpjobportal_termsandconditions_flag == 1){
                ?>
                    <div class="wpjobportal-terms-and-conditions-wrap" data-wpjobportal-terms-and-conditions="1" >
                        <?php echo wp_kses(WPJOBPORTALformfield::checkbox('termsconditions', array('1' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_termsandconditions_fieldtitle)), 0, array('class' => 'checkbox')),WPJOBPORTAL_ALLOWED_TAGS); ?>
                        <a title="<?php echo esc_attr(__('Terms and Conditions','wp-job-portal')); ?>" href="<?php echo esc_url($wpjobportal_termsandconditions_link); ?>" target="_blank" >
                            <img alt="<?php echo esc_attr(__('Terms and Conditions','wp-job-portal')); ?>" title="<?php echo esc_attr(__('Terms and Conditions','wp-job-portal')); ?>" src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL).'includes/images/widget-link.png'; ?>" />
                        </a>
                    </div>
                <?php }
                $wpjobportal_jf_terms_html = ob_get_clean();
                ob_start(); ?>
                <div class="wjportal-form-btn-wrp" id="save-button">
                    <?php
                        if (isset(wpjobportal::$_data[0]->id)) { // edit case form
                            echo wp_kses(WPJOBPORTALformfield::submitbutton('save', esc_html(__('Save','wp-job-portal')) .' '. esc_html(__('Job', 'wp-job-portal')), array('class' => 'button wjportal-form-btn wjportal-save-btn')),WPJOBPORTAL_ALLOWED_TAGS);
                        } else { // new case form
                            echo "<div class='wjportal-form-2-btn'>". wp_kses(WPJOBPORTALformfield::button('save', esc_html(__('Save','wp-job-portal')) .' '. esc_html(__('Job', 'wp-job-portal')), array('class' => 'button wjportal-form-btn wjportal-save-btn','onclick'=>'submitjobform()')),WPJOBPORTAL_ALLOWED_TAGS) ."</div>";
                           if(!isset($wpjobportal_company)){
                            // echo "<div class='wjportal-form-2-btn'>". wp_kses(WPJOBPORTALformfield::button('saveasdraft', esc_html(__('Save As Draft','wp-job-portal')), array('class' => 'button wjportal-form-btn wjportal-form-cancel-btn')),WPJOBPORTAL_ALLOWED_TAGS) ."</div>";
                           }
                        }
                        echo '<a class="wjportal-jf-cancel" href="' . esc_url($wpjobportal_jf_myjobs_url) . '">' . esc_html__('Cancel', 'wp-job-portal') . '</a>';
                    ?>
                </div>
                <?php
                $wpjobportal_jf_save_html = ob_get_clean();
                if ($wpjobportal_jf_eleg) {
                    // Terms (new jobs, when the admin turns the field on) is the last item of the last card.
                    if ($wpjobportal_jf_terms_html !== '' && !empty($wpjobportal_jf_cards)) {
                        $wpjobportal_jf_cards[count($wpjobportal_jf_cards) - 1]['html'] .= $wpjobportal_jf_terms_html;
                    }
                    $wpjobportal_jf_check = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true" focusable="false"><path d="M5 12l5 5L20 7"></path></svg>';
                    ?>
                    <div class="wjportal-jf-layout">
                        <div class="wjportal-jf-main">
                            <?php if (count($wpjobportal_jf_cards) > 1) { ?>
                            <nav class="wjportal-jf-nav" aria-label="<?php echo esc_attr__('Form sections', 'wp-job-portal'); ?>">
                                <div class="wjportal-jf-pills">
                                    <?php foreach ($wpjobportal_jf_cards as $wpjobportal_jf_i => $wpjobportal_jf_card) { ?>
                                        <a class="wjportal-jf-pill" href="#wjportal-jf-sec-<?php echo esc_attr($wpjobportal_jf_i); ?>" data-wpjp-sec="<?php echo esc_attr($wpjobportal_jf_i); ?>"><span class="wjportal-jf-pill-mark" aria-hidden="true"></span><?php echo esc_html($wpjobportal_jf_card_title($wpjobportal_jf_card['kind'], $wpjobportal_jf_card['keys'])); ?></a>
                                    <?php } ?>
                                </div>
                                <div class="wjportal-jf-progress"><div class="wjportal-jf-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="<?php echo esc_attr(count($wpjobportal_jf_cards)); ?>" aria-valuenow="0"><div class="wjportal-jf-progress-bar"></div></div><span class="wjportal-jf-progress-txt" aria-live="polite"></span></div>
                            </nav>
                            <?php } ?>
                            <?php foreach ($wpjobportal_jf_cards as $wpjobportal_jf_i => $wpjobportal_jf_card) { ?>
                                <section class="wjportal-jf-card wjportal-jf-kind-<?php echo esc_attr($wpjobportal_jf_card['kind']); ?>" id="wjportal-jf-sec-<?php echo esc_attr($wpjobportal_jf_i); ?>" aria-labelledby="wjportal-jf-sec-<?php echo esc_attr($wpjobportal_jf_i); ?>-title">
                                    <div class="wjportal-jf-card-head">
                                        <span class="wjportal-jf-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><?php echo ($wpjobportal_jf_card['kind'] === 'pay' && !empty($wpjobportal_jf_card['keys']) && !array_intersect(array_keys($wpjobportal_jf_card['keys']), array('city', 'map'))) ? $wpjobportal_jf_icons['salary'] : $wpjobportal_jf_icons[$wpjobportal_jf_card['kind']]; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG paths above; 2.9.4: salary-only card gets the money icon, not the map pin ?></svg></span>
                                        <h2 class="wjportal-jf-card-title" id="wjportal-jf-sec-<?php echo esc_attr($wpjobportal_jf_i); ?>-title"><?php echo esc_html($wpjobportal_jf_card_title($wpjobportal_jf_card['kind'], $wpjobportal_jf_card['keys'])); ?></h2>
                                        <span class="wjportal-jf-done" title="<?php echo esc_attr__('Done', 'wp-job-portal'); ?>"><?php echo $wpjobportal_jf_check; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG ?><span class="wpjp-ds-visually-hidden"><?php echo esc_html__('Done', 'wp-job-portal'); ?></span></span>
                                    </div>
                                    <div class="wjportal-jf-fields"><?php echo $wpjobportal_jf_card['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- rows built by templates/form-field.php, escaped there ?></div>
                                </section>
                            <?php } ?>
                        </div>
                        <aside class="wjportal-jf-side">
                            <div class="wjportal-jf-preview" aria-hidden="true">
                                <div class="wjportal-jf-preview-head"><span class="wjportal-jf-preview-lbl"><?php echo esc_html__('Preview', 'wp-job-portal'); ?></span><span class="wjportal-jf-live"><?php echo esc_html__('Live', 'wp-job-portal'); ?></span></div>
                                <div class="wjportal-jf-preview-body">
                                    <div class="wjportal-jf-pcard">
                                        <div class="wjportal-jf-ptop"><span class="wjportal-jf-plogo" data-wpjp-logos="<?php echo esc_attr(wp_json_encode((object) $wpjobportal_jf_logos)); ?>"></span><div class="wjportal-jf-pnames"><span class="wjportal-jf-ptitle"></span><span class="wjportal-jf-pcompany"></span></div></div>
                                        <div class="wjportal-jf-pchips"></div>
                                        <div class="wjportal-jf-pfoot"><span class="wjportal-jf-psalary"></span><span class="wjportal-jf-pleft"></span></div>
                                    </div>
                                    <p class="wjportal-jf-preview-note"><?php echo esc_html__('Changes show here as you type, as job seekers will see them.', 'wp-job-portal'); ?></p>
                                </div>
                            </div>
                            <div class="wjportal-jf-savecard">
                                <div class="wjportal-jf-unsaved" hidden><?php echo esc_html__('You have unsaved changes', 'wp-job-portal'); ?></div>
                                <div class="wjportal-jf-req" aria-live="polite"></div>
                                <?php echo $wpjobportal_jf_save_html; // phpcs:ignore WordPress.Security.EscapeOutput -- built above with wp_kses ?>
                            </div>
                        </aside>
                    </div>
                    <?php
                } else {
                    // Board 10c Standard: numbered section cards (no help lines) + sticky bar with the required count.
                    WPJOBPORTALincluder::getTemplate('templates/std-form-layout', array(
                        'wpjobportal_formfields' => $wpjobportal_formfields,
                        'wpjobportal_ef_kinds' => $wpjobportal_jf_short ? array() : $wpjobportal_jf_kinds,
                        'wpjobportal_ef_titles' => $wpjobportal_jf_titles,
                        'wpjobportal_ef_title_fn' => $wpjobportal_jf_short ? null : $wpjobportal_jf_card_title, // 2.9.4: title from the card's fields
                        'wpjobportal_ef_icons' => array('short' => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"></path>'), // board 10e Standard: bolt in the circle
                        'wpjobportal_ef_first' => $wpjobportal_jf_short ? 'short' : 'details',
                        'wpjobportal_ef_last_html' => $wpjobportal_jf_terms_html,
                        'wpjobportal_ef_save' => $wpjobportal_jf_save_html,
                        'wpjobportal_ef_strings' => array(
                            'daysFromToday' => __('%s days from today.', 'wp-job-portal'),
                            'oneDayFromToday' => __('%s day from today.', 'wp-job-portal'),
                            'dateFormat' => (string) wpjobportal::$_configuration['date_format'],
                        ),
                    ));
                }
                ?>
                <?php
                echo wp_kses(WPJOBPORTALformfield::hidden('id', isset(wpjobportal::$_data[0]->id) ? wpjobportal::$_data[0]->id : '' ),WPJOBPORTAL_ALLOWED_TAGS);
                echo wp_kses(WPJOBPORTALformfield::hidden('draft', ''),WPJOBPORTAL_ALLOWED_TAGS);

                echo wp_kses(WPJOBPORTALformfield::hidden('uid', esc_html(WPJOBPORTALincluder::getObjectClass('user')->uid())),WPJOBPORTAL_ALLOWED_TAGS);
                echo wp_kses(WPJOBPORTALformfield::hidden('created', isset(wpjobportal::$_data[0]->created) ? esc_html(wpjobportal::$_data[0]->created) : gmdate('Y-m-d H:i:s')),WPJOBPORTAL_ALLOWED_TAGS);
                echo wp_kses(WPJOBPORTALformfield::hidden('action', 'job_savejob'),WPJOBPORTAL_ALLOWED_TAGS);
                echo wp_kses(WPJOBPORTALformfield::hidden('wpjobportalpageid', get_the_ID()),WPJOBPORTAL_ALLOWED_TAGS);
                echo wp_kses(WPJOBPORTALformfield::hidden('form_request', 'wpjobportal'),WPJOBPORTAL_ALLOWED_TAGS);
                echo wp_kses(WPJOBPORTALformfield::hidden('upakid', isset(wpjobportal::$_data['package']) ? esc_html(wpjobportal::$_data['package']->id) : 0),WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('_wpnonce', esc_html(wp_create_nonce('wpjobportal_job_nonce'))),WPJOBPORTAL_ALLOWED_TAGS); ?>
                <input type="hidden" id="default_longitude" name="default_longitude" value="<?php echo  esc_attr(wpjobportal::$_configuration['default_longitude']); ?>"/>
                <input type="hidden" id="default_latitude" name="default_latitude" value="<?php echo esc_attr(wpjobportal::$_configuration['default_latitude']); ?>"/>
                <input type="hidden" id="edit_longitude" name="edit_longitude" value="<?php echo  isset(wpjobportal::$_data[0]->longitude) ? esc_attr(wpjobportal::$_data[0]->longitude) : ''; ?>"/>
                <input type="hidden" id="edit_latitude" name="edit_latitude" value="<?php echo  isset(wpjobportal::$_data[0]->latitude) ? esc_attr(wpjobportal::$_data[0]->latitude) : ''; ?>"/>
        </form>
    </div>
<?php
} else {
    echo wp_kses_post(wpjobportal::$_error_flag_message);
}
?>
    </div>
</div>
<?php
if ($wpjobportal_jf_eleg && wpjobportal::$_error_flag == null) {
    // Board 10c helpers (section progress, live preview, required count, workplace pills, date picks, word count, unsaved note).
    wp_enqueue_script('wpjobportal-jobform', WPJOBPORTAL_PLUGIN_URL . 'includes/js/wpjobportal-jobform.js', array('jquery'), wpjobportal_asset_version('includes/js/wpjobportal-jobform.js'), true);
    wp_localize_script('wpjobportal-jobform', 'wpjobportalJobForm', array(
        'reqAll' => __('Required fields: all %s filled', 'wp-job-portal'),
        'reqSome' => __('Required fields: %1$s of %2$s filled', 'wp-job-portal'),
        'missing' => __('Missing:', 'wp-job-portal'),
        'sectionsDone' => __('%1$s of %2$s sections done', 'wp-job-portal'),
        'words' => __('%s words', 'wp-job-portal'),
        'oneWord' => __('%s word', 'wp-job-portal'),
        'plusDays' => __('+%s Days', 'wp-job-portal'),
        'daysFromToday' => __('%s days from today.', 'wp-job-portal'),
        'oneDayFromToday' => __('%s day from today.', 'wp-job-portal'),
        'daysLeft' => __('%s days left', 'wp-job-portal'),
        'oneDayLeft' => __('%s day left', 'wp-job-portal'),
        'notSet' => __('Not Set', 'wp-job-portal'),
        'urgent' => __('Urgent', 'wp-job-portal'),
        'jobTitle' => __('Job Title', 'wp-job-portal'),
        'negotiable' => __('Negotiable', 'wp-job-portal'),
        'currencyAlign' => (int) wpjobportal::$_config->getConfigValue('currency_align'),
        'dateFormat' => (string) wpjobportal::$_configuration['date_format'],
    ));
}
?>
