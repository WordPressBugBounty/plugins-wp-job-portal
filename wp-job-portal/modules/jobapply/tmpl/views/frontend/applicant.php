<?php
if (!defined('ABSPATH')) die('Restricted Access');
/**
 * 2.9.3 Job Applicants card (mockup board 9 = 9b, both designs).
 *
 * This page used to borrow the shared resume card (resume/views/frontend/resumelist),
 * which the resume search lists also use. It has its own card now, so those lists
 * never move with it.
 *
 * Every action button is still printed by the add-on that owns it (Recruit Suite,
 * Folder, Message, Export, Print/PDF) through the same hook as before, so each one
 * keeps its own handler. This card only decides where each button sits: the output
 * of the hook is read, and each button is placed by what it does. A button this card
 * does not know goes under More (Elegant) or Tools (Standard), so nothing is lost.
 *
 * @param object $wpjobportal_resume One row of getJobAppliedResume(): id/appid = resume, jobapplyid = application.
 */
if (!isset($wpjobportal_resume) || !is_object($wpjobportal_resume)) {
    return;
}
$wpjobportal_ap = $wpjobportal_resume;
$wpjobportal_ap_elegant = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
$wpjobportal_ap_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingDataForListing(3);
$wpjobportal_ap_svg = wpjobportal_svg_allowed_tags();
$wpjobportal_ap_rid = (int) $wpjobportal_ap->appid;

// --- Status (action_status: 1 inbox, 2 spam, 3 hired, 4 rejected, 5 short listed) ---
$wpjobportal_ap_states = array(
    1 => array('inbox', __('Inbox', 'wp-job-portal')),
    5 => array('shortlisted', __('Shortlisted', 'wp-job-portal')),
    3 => array('hired', __('Hired', 'wp-job-portal')),
    4 => array('rejected', __('Rejected', 'wp-job-portal')),
    2 => array('spam', __('Spam', 'wp-job-portal')),
);
$wpjobportal_ap_state = isset($wpjobportal_ap_states[(int) $wpjobportal_ap->action_status]) ? $wpjobportal_ap_states[(int) $wpjobportal_ap->action_status] : $wpjobportal_ap_states[1];
$wpjobportal_ap_not_viewed = isset($wpjobportal_ap->resumeview) && (int) $wpjobportal_ap->resumeview === 0;

// --- Facts ---
$wpjobportal_ap_name = trim($wpjobportal_ap->first_name . ' ' . $wpjobportal_ap->last_name);
$wpjobportal_ap_profile_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resume', 'wpjobportallt' => 'viewresume', 'jobid' => (isset($wpjobportal_ap->jobid) ? $wpjobportal_ap->jobid : ''), 'wpjobportalid' => $wpjobportal_ap->resumealiasid, 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid()));
// Same rules as the old card: a quick application shows the name only; city and experience
// need the Advanced Resume Builder; each field follows its listing setting.
$wpjobportal_ap_quick = (isset($wpjobportal_ap->quick_apply) && (int) $wpjobportal_ap->quick_apply === 1);
$wpjobportal_ap_arb = in_array('advanceresumebuilder', wpjobportal::$_active_addons);
$wpjobportal_ap_title = (!$wpjobportal_ap_quick && !empty($wpjobportal_ap->applicationtitle)) ? (string) $wpjobportal_ap->applicationtitle : '';
$wpjobportal_ap_city = (!$wpjobportal_ap_quick && $wpjobportal_ap_arb && empty(wpjobportal::$_data['shortcode_option_hide_resume_location']) && isset($wpjobportal_ap_fields['address_city']) && trim((string) $wpjobportal_ap->location, ' ,') !== '') ? (string) $wpjobportal_ap->location : '';
$wpjobportal_ap_exp = (!$wpjobportal_ap_quick && $wpjobportal_ap_arb && WPJOBPORTALincluder::getJSModel('common')->canShowTotalExp()) ? (string) wpjobportal::wpjobportal_getVariableValue(WPJOBPORTALincluder::getJSModel('common')->getTotalExp($wpjobportal_ap->resumeid)) : '';
$wpjobportal_ap_catval = !empty($wpjobportal_ap->resume_category) ? $wpjobportal_ap->resume_category : (isset($wpjobportal_ap->cat_title) ? $wpjobportal_ap->cat_title : '');
$wpjobportal_ap_cat = (!$wpjobportal_ap_quick && isset($wpjobportal_ap_fields['job_category']) && !empty($wpjobportal_ap_catval)) ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_ap_catval) : '';
$wpjobportal_ap_type = (isset($wpjobportal_ap_fields['jobtype']) && !empty($wpjobportal_ap->jobtypetitle)) ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_ap->jobtypetitle) : '';
$wpjobportal_ap_applied = '';
if (!empty($wpjobportal_ap->apply_date) && strtotime($wpjobportal_ap->apply_date)) {
    /* translators: 1: date of the application, 2: how long ago, e.g. 5 days ago */
    $wpjobportal_ap_applied = sprintf(__('%1$s · %2$s', 'wp-job-portal'),
        date_i18n(wpjobportal::wpjobportal_dateFormat(), strtotime($wpjobportal_ap->apply_date)),
        /* translators: %s: how long ago, e.g. 3 days */
        sprintf(__('%s ago', 'wp-job-portal'), human_time_diff(strtotime($wpjobportal_ap->apply_date), strtotime(date_i18n('Y-m-d H:i:s')))));
}

// --- Photo: the candidate's own, else initials (Elegant) or the person icon (Standard), as on My Resumes ---
$wpjobportal_ap_photo = '';
if (isset($wpjobportal_ap_fields['photo']) && empty(wpjobportal::$_data['shortcode_option_hide_resume_photo']) && !empty($wpjobportal_ap->photo)) {
    $wpjobportal_ap_dir = wp_upload_dir();
    $wpjobportal_ap_photo = $wpjobportal_ap_dir['baseurl'] . '/' . wpjobportal::$_config->getConfigurationByConfigName('data_directory') . '/data/jobseeker/resume_' . $wpjobportal_ap_rid . '/photo/' . $wpjobportal_ap->photo;
}
$wpjobportal_ap_ini = '';
foreach (array('first_name', 'last_name') as $wpjobportal_ap_part) {
    if (!empty($wpjobportal_ap->$wpjobportal_ap_part)) {
        $wpjobportal_ap_ini .= function_exists('mb_substr') ? mb_strtoupper(mb_substr(trim($wpjobportal_ap->$wpjobportal_ap_part), 0, 1)) : strtoupper(substr(trim($wpjobportal_ap->$wpjobportal_ap_part), 0, 1));
    }
}
$wpjobportal_ap_person_icon = '<svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>';
$wpjobportal_ap_avatar = '<a class="wjportal-ap-avatar" href="' . esc_url($wpjobportal_ap_profile_url) . '" aria-hidden="true" tabindex="-1">'
    . ($wpjobportal_ap_photo !== '' ? '<img src="' . esc_url($wpjobportal_ap_photo) . '" alt="">' : ($wpjobportal_ap_elegant ? esc_html($wpjobportal_ap_ini) : wp_kses($wpjobportal_ap_person_icon, $wpjobportal_ap_svg)))
    . '</a>';

// --- Match (only with reasons), stars (Recruit Suite), cover letter (only when sent) ---
$wpjobportal_ap_match = '';
if (in_array('smartmatching', wpjobportal::$_active_addons)
    && !empty(wpjobportal::$_config->getConfigurationByConfigName('show_match_score_resume_list'))
    && !empty($wpjobportal_ap->match_score) && !empty($wpjobportal_ap->match_reasons)) {
    ob_start();
    do_action('wpjobportal_addon_resumelisting_match_score', (int) $wpjobportal_ap->match_score, $wpjobportal_ap->match_reasons);
    $wpjobportal_ap_match = (string) ob_get_clean();
}
ob_start();
do_action('wpjobportal_addons_credit_applied_resume_rating', $wpjobportal_ap);
$wpjobportal_ap_stars = (string) ob_get_clean();
$wpjobportal_ap_cover = '';
if (in_array('coverletter', wpjobportal::$_active_addons) && isset($wpjobportal_ap->coverletterid) && is_numeric($wpjobportal_ap->coverletterid) && $wpjobportal_ap->coverletterid > 0) {
    $wpjobportal_ap_cl = (int) $wpjobportal_ap->coverletterid;
    $wpjobportal_ap_cl_t = (!empty($wpjobportal_ap->coverletterdata) && isset($wpjobportal_ap->coverletterdata->title)) ? $wpjobportal_ap->coverletterdata->title : '';
    $wpjobportal_ap_cl_d = (!empty($wpjobportal_ap->coverletterdata) && isset($wpjobportal_ap->coverletterdata->description)) ? $wpjobportal_ap->coverletterdata->description : '';
    $wpjobportal_ap_cover = '<div id="cover_letter_data_title_' . esc_attr($wpjobportal_ap_cl) . '" style="display:none;">' . esc_html($wpjobportal_ap_cl_t) . '</div>'
        . '<div id="cover_letter_data_desc_' . esc_attr($wpjobportal_ap_cl) . '" style="display:none;">' . wp_kses_post($wpjobportal_ap_cl_d) . '</div>'
        . '<a class="wjportal-coverletter-act-btn wjportal-ap-cover" href="#" onclick="showCoverLetterData(' . esc_attr($wpjobportal_ap_cl) . '); return false;">' . esc_html__('Cover Letter', 'wp-job-portal') . '</a>';
}

// --- Action buttons: the add-ons print them; this card only places them ---
ob_start();
do_action('wpjobportal_addons_resume_bottom_action_appliedresume', $wpjobportal_ap, 'action-links');
$wpjobportal_ap_raw = trim((string) ob_get_clean());
$wpjobportal_ap_btn = array('status' => array(), 'message' => array(), 'tools' => array());
$wpjobportal_ap_order = array(5 => 0, 3 => 1, 4 => 2, 2 => 3, 1 => 4); // Short List, Hired, Rejected, Mark Spam, Not Spam
if ($wpjobportal_ap_raw !== '' && class_exists('DOMDocument')) {
    $wpjobportal_ap_doc = new DOMDocument();
    $wpjobportal_ap_prev = libxml_use_internal_errors(true);
    $wpjobportal_ap_doc->loadHTML('<?xml encoding="UTF-8"><div id="wjportal-ap-root">' . $wpjobportal_ap_raw . '</div>');
    libxml_clear_errors();
    libxml_use_internal_errors($wpjobportal_ap_prev);
    $wpjobportal_ap_xp = new DOMXPath($wpjobportal_ap_doc);
    // Every link, form or button that is not inside another one is one action.
    foreach ($wpjobportal_ap_xp->query('//a[not(ancestor::a) and not(ancestor::form)] | //form | //button[not(ancestor::form) and not(contains(@class,"dropdown-toggle"))]') as $wpjobportal_ap_node) {
        $wpjobportal_ap_on = (string) $wpjobportal_ap_node->getAttribute('onclick');
        $wpjobportal_ap_cls = (string) $wpjobportal_ap_node->getAttribute('class');
        $wpjobportal_ap_status = null;
        if (preg_match('/changeStatusOfResume\([^)]*,\s*(\d)\s*(?:,|\))/', $wpjobportal_ap_on, $wpjobportal_ap_m)) {
            $wpjobportal_ap_status = (int) $wpjobportal_ap_m[1];
        }
        $wpjobportal_ap_group = 'tools';
        $wpjobportal_ap_extra = '';
        // 2.9.4 (owner, 9 Dec 2026): "Not Spam" only on an applicant in spam, "Mark Spam" not on one already there,
        // and the button of the status the applicant has now is shown as the current one.
        $wpjobportal_ap_cur = (int) $wpjobportal_ap->action_status;
        if (($wpjobportal_ap_status === 1 && $wpjobportal_ap_cur !== 2) || ($wpjobportal_ap_status === 2 && $wpjobportal_ap_cur === 2)) {
            continue;
        }
        if ($wpjobportal_ap_status !== null && isset($wpjobportal_ap_order[$wpjobportal_ap_status])) {
            $wpjobportal_ap_group = 'status';
            $wpjobportal_ap_extra = ' wjportal-ap-st-' . $wpjobportal_ap_status . (in_array($wpjobportal_ap_status, array(2, 4), true) ? ' wjportal-ap-danger' : '');
            if ($wpjobportal_ap_status === $wpjobportal_ap_cur && in_array($wpjobportal_ap_cur, array(3, 4, 5), true)) {
                $wpjobportal_ap_extra .= ' is-current';
                $wpjobportal_ap_node->setAttribute('aria-pressed', 'true');
            }
        } elseif (wpjobportalphplib::wpJP_strpos($wpjobportal_ap_on, 'sendMessageToCandidate') !== false || wpjobportalphplib::wpJP_strpos($wpjobportal_ap_cls, 'send-message') !== false) {
            $wpjobportal_ap_group = 'message';
        }
        $wpjobportal_ap_node->setAttribute('class', trim($wpjobportal_ap_cls . ' wjportal-ap-btn' . $wpjobportal_ap_extra));
        // Elegant (board 9b): the bar's buttons carry an icon, as on the board.
        $wpjobportal_ap_icon = '';
        if ($wpjobportal_ap_elegant) {
            if ($wpjobportal_ap_group === 'message') {
                $wpjobportal_ap_icon = '<path d="M4 4h16v12H5.2L4 17.2z"/>';
            } elseif ($wpjobportal_ap_status === 5) {
                $wpjobportal_ap_icon = '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>';
            } elseif ($wpjobportal_ap_status === 3) {
                $wpjobportal_ap_icon = '<path d="M5 12l5 5L20 7"/>';
            } elseif ($wpjobportal_ap_status === 4) {
                $wpjobportal_ap_icon = '<path d="M18 6L6 18M6 6l12 12"/>';
            }
        }
        if ($wpjobportal_ap_icon !== '' && $wpjobportal_ap_node->nodeName === 'a') {
            $wpjobportal_ap_frag = $wpjobportal_ap_doc->createDocumentFragment();
            if ($wpjobportal_ap_frag->appendXML('<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">' . $wpjobportal_ap_icon . '</svg>')) {
                $wpjobportal_ap_node->insertBefore($wpjobportal_ap_frag, $wpjobportal_ap_node->firstChild);
            }
        }
        $wpjobportal_ap_html = (string) $wpjobportal_ap_doc->saveHTML($wpjobportal_ap_node);
        if ($wpjobportal_ap_group === 'status') {
            $wpjobportal_ap_btn['status'][$wpjobportal_ap_order[$wpjobportal_ap_status]] = $wpjobportal_ap_html;
        } else {
            $wpjobportal_ap_btn[$wpjobportal_ap_group][] = $wpjobportal_ap_html;
        }
    }
    ksort($wpjobportal_ap_btn['status']);
} elseif ($wpjobportal_ap_raw !== '') {
    $wpjobportal_ap_btn['tools'][] = $wpjobportal_ap_raw; // no DOM support: show the add-ons' buttons as they printed them
}
$wpjobportal_ap_icon_eye = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
$wpjobportal_ap_view = '<a class="wjportal-ap-view" href="' . esc_url($wpjobportal_ap_profile_url) . '">' . ($wpjobportal_ap_elegant ? wp_kses($wpjobportal_ap_icon_eye, $wpjobportal_ap_svg) : '') . '<span>' . esc_html__('View Profile', 'wp-job-portal') . '</span></a>';
$wpjobportal_ap_notes = (!empty($wpjobportal_ap->comments)) ? '<p class="wjportal-ap-notes"><strong>' . esc_html__('Notes', 'wp-job-portal') . ':</strong> ' . esc_html($wpjobportal_ap->comments) . '</p>' : '';

ob_start();
do_action('wpjobportal_addons_feature_resume_lable', $wpjobportal_ap); // featured resume label, as on the old card
$wpjobportal_ap_featured = trim((string) ob_get_clean());

// --- 2.9.3 (owner A, 2 Dec): restored from the old card (resume/views/frontend/main.php): Skills and the resume
// custom fields set to show on listings. Not for a quick application (it has no resume fields), as before. ---
$wpjobportal_ap_extra = '';
if (!$wpjobportal_ap_quick) {
    if (isset($wpjobportal_ap_fields['skills']) && !empty($wpjobportal_ap->skills)) {
        $wpjobportal_ap_extra .= '<p class="wjportal-ap-skills">' . esc_html(wp_trim_words($wpjobportal_ap->skills, 30, '...')) . '</p>';
    }
    static $wpjobportal_ap_cfields = null;
    if ($wpjobportal_ap_cfields === null) {
        $wpjobportal_ap_cfields = (array) wpjobportal::$_wpjpcustomfield->userFieldsData(3, 1, 1);
    }
    $wpjobportal_ap_cf = '';
    foreach ($wpjobportal_ap_cfields as $wpjobportal_ap_cfield) {
        $wpjobportal_ap_cf .= wp_kses((string) wpjobportal::$_wpjpcustomfield->showCustomFields($wpjobportal_ap_cfield, 9, $wpjobportal_ap->params), WPJOBPORTAL_ALLOWED_TAGS);
    }
    if (trim(wp_strip_all_tags($wpjobportal_ap_cf)) !== '') {
        $wpjobportal_ap_extra .= '<div class="wjportal-custom-field-wrp wjportal-ap-cf">' . $wpjobportal_ap_cf . '</div>';
    }
}

// 2.9.4 (audit J1): answers to the Quick Apply questions when the job seeker applied with their own resume.
if (!empty($wpjobportal_ap->apply_params)) {
    $wpjobportal_ap_extra .= WPJOBPORTALincluder::getJSModel('jobapply')->getApplyAnswersHtml($wpjobportal_ap->apply_params);
}

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- pieces above are escaped as built; add-on buttons, stars and match badge are printed as the add-ons print them on the old card
?>
<article class="wjportal-ap-card wjportal-ap-is-<?php echo esc_attr($wpjobportal_ap_state[0]); ?>">
    <div class="wjportal-ap-top">
        <?php if ($wpjobportal_ap_elegant) { ?>
            <?php echo $wpjobportal_ap_avatar; ?>
            <div class="wjportal-ap-main">
                <div class="wjportal-ap-namerow">
                    <h2 class="wjportal-ap-name"><?php echo esc_html($wpjobportal_ap_name); ?></h2><?php echo $wpjobportal_ap_featured; ?>
                    <?php if ($wpjobportal_ap_not_viewed) { ?><span class="wjportal-ap-new"><?php echo esc_html__('Not Viewed Yet', 'wp-job-portal'); ?></span><?php } ?>
                </div>
                <?php if ($wpjobportal_ap_title !== '') { ?><a class="wjportal-ap-title" href="<?php echo esc_url($wpjobportal_ap_profile_url); ?>"><?php echo esc_html($wpjobportal_ap_title); ?></a><?php } ?>
                <p class="wjportal-ap-meta">
                    <?php if ($wpjobportal_ap_city !== '') { ?><span><?php echo esc_html($wpjobportal_ap_city); ?></span><?php } ?>
                    <?php if ($wpjobportal_ap_exp !== '') { ?><span><?php echo esc_html($wpjobportal_ap_exp); ?></span><?php } ?>
                    <?php if ($wpjobportal_ap_cat !== '') { ?><span><?php echo esc_html($wpjobportal_ap_cat); ?></span><?php } ?>
                    <?php if ($wpjobportal_ap_type !== '') { ?><span><?php echo esc_html($wpjobportal_ap_type); ?></span><?php } ?>
                    <?php if ($wpjobportal_ap_applied !== '') { ?><span><?php echo esc_html(sprintf(/* translators: %s: date of the application and how long ago */ __('Applied %s', 'wp-job-portal'), $wpjobportal_ap_applied)); ?></span><?php } ?>
                </p>
                <?php echo $wpjobportal_ap_extra; ?>
                <?php if ($wpjobportal_ap_match !== '') { ?><div class="wjportal-ap-match"><?php echo $wpjobportal_ap_match; ?></div><?php } ?>
                <?php echo $wpjobportal_ap_notes; ?>
            </div>
            <div class="wjportal-ap-side">
                <?php if ($wpjobportal_ap_stars !== '') { ?><div class="wjportal-ap-stars"><?php echo $wpjobportal_ap_stars; ?></div><?php } ?>
                <?php echo $wpjobportal_ap_cover; ?>
            </div>
        <?php } else { ?>
            <?php echo $wpjobportal_ap_avatar; ?>
            <div class="wjportal-ap-main">
                <p class="wjportal-ap-topline">
                    <span class="wjportal-ap-pill"><?php echo esc_html($wpjobportal_ap_state[1]); ?></span>
                    <?php if ($wpjobportal_ap_applied !== '') { ?><span><?php echo esc_html__('Applied On', 'wp-job-portal'); ?>: <?php echo esc_html($wpjobportal_ap_applied); ?></span><?php } ?>
                    <?php if ($wpjobportal_ap_not_viewed) { ?><span class="wjportal-ap-new"><?php echo esc_html__('Not Viewed Yet', 'wp-job-portal'); ?></span><?php } ?>
                </p>
                <div class="wjportal-ap-namerow">
                    <h2 class="wjportal-ap-name"><?php echo esc_html($wpjobportal_ap_name); ?></h2><?php echo $wpjobportal_ap_featured; ?>
                    <?php if ($wpjobportal_ap_type !== '') { ?><span class="wjportal-ap-type"><?php echo esc_html($wpjobportal_ap_type); ?></span><?php } ?>
                </div>
                <?php if ($wpjobportal_ap_title !== '') { ?><a class="wjportal-ap-title" href="<?php echo esc_url($wpjobportal_ap_profile_url); ?>"><?php echo esc_html($wpjobportal_ap_title); ?></a><?php } ?>
                <p class="wjportal-ap-meta">
                    <?php if ($wpjobportal_ap_city !== '') { ?><span><?php echo esc_html($wpjobportal_ap_city); ?></span><?php } ?>
                    <?php if ($wpjobportal_ap_exp !== '') { ?><span><?php echo esc_html($wpjobportal_ap_exp); ?></span><?php } ?>
                    <?php if ($wpjobportal_ap_cat !== '') { ?><span><?php echo esc_html($wpjobportal_ap_cat); ?></span><?php } ?>
                </p>
                <?php echo $wpjobportal_ap_extra; ?>
                <div class="wjportal-ap-matchrow">
                    <?php if ($wpjobportal_ap_match !== '') { ?><div class="wjportal-ap-match"><?php echo $wpjobportal_ap_match; ?></div><?php } ?>
                    <?php echo $wpjobportal_ap_cover; ?>
                    <?php if ($wpjobportal_ap_stars !== '') { ?><div class="wjportal-ap-stars"><?php echo $wpjobportal_ap_stars; ?></div><?php } ?>
                </div>
                <?php echo $wpjobportal_ap_notes; ?>
            </div>
        <?php } ?>
    </div>
    <div id="wjportal-<?php echo esc_attr($wpjobportal_ap_rid); ?>"></div>
    <div id="comments" class="wjportal-applied-job-actions-popup <?php echo esc_attr($wpjobportal_ap_rid); ?>" style="display:none"></div>
    <?php if ($wpjobportal_ap_elegant) { ?>
        <div class="wjportal-ap-bar">
            <?php echo $wpjobportal_ap_view; ?>
            <?php if (!empty($wpjobportal_ap_btn['status'])) { ?>
                <div class="wjportal-ap-group" role="group" aria-label="<?php echo esc_attr__('Set status', 'wp-job-portal'); ?>"><?php
                    foreach ($wpjobportal_ap_btn['status'] as $wpjobportal_ap_k => $wpjobportal_ap_b) {
                        if ($wpjobportal_ap_k <= 2) { echo $wpjobportal_ap_b; } // Short List, Hired, Rejected; spam goes under More
                    } ?></div>
            <?php } ?>
            <?php echo implode('', $wpjobportal_ap_btn['message']); ?>
            <?php
            $wpjobportal_ap_more = $wpjobportal_ap_btn['tools'];
            foreach ($wpjobportal_ap_btn['status'] as $wpjobportal_ap_k => $wpjobportal_ap_b) {
                if ($wpjobportal_ap_k > 2) { $wpjobportal_ap_more[] = $wpjobportal_ap_b; }
            }
            if (!empty($wpjobportal_ap_more)) { ?>
                <details class="wjportal-ap-more">
                    <summary><?php echo esc_html__('More', 'wp-job-portal'); ?></summary>
                    <div class="wjportal-ap-menu"><?php echo implode('', $wpjobportal_ap_more); ?></div>
                </details>
            <?php } ?>
        </div>
    <?php } else { ?>
        <div class="wjportal-ap-rows">
            <?php if (!empty($wpjobportal_ap_btn['status'])) { ?>
                <div class="wjportal-ap-row"><span class="wjportal-ap-rowlbl"><?php echo esc_html__('Status', 'wp-job-portal'); ?></span><?php echo implode('', $wpjobportal_ap_btn['status']); ?></div>
            <?php } ?>
            <div class="wjportal-ap-row"><?php if (!empty($wpjobportal_ap_btn['tools']) || !empty($wpjobportal_ap_btn['message'])) { ?><span class="wjportal-ap-rowlbl"><?php echo esc_html__('Tools', 'wp-job-portal'); ?></span><?php } ?><?php
                // Board 9b order: Add Note, View Details, Email Candidate, Send Message, Recruitment Details,
                // Copy To Folder, Print, PDF, Export; unknown add-on buttons keep their own order at the end.
                $wpjobportal_ap_rank = array('wpjp-recruit-application-action' => 4, 'wjportal-list-act-btn-add-note' => 0, 'wjportal-list-act-btn-info-details' => 1, 'wjportal-list-act-btn-tell-a-friend' => 2, 'wjportal-list-act-btn-copy-to-folder' => 5, 'wjportal-list-act-btn-print-resume' => 6, 'wjportal-list-act-btn-pdf-resume' => 7, 'wjportal-list-act-btn-export-resume' => 8);
                $wpjobportal_ap_sorted = array();
                foreach (array_merge($wpjobportal_ap_btn['tools'], $wpjobportal_ap_btn['message']) as $wpjobportal_ap_i => $wpjobportal_ap_b) {
                    $wpjobportal_ap_r = in_array($wpjobportal_ap_b, $wpjobportal_ap_btn['message'], true) ? 3 : 9;
                    if ($wpjobportal_ap_r === 9) {
                        foreach ($wpjobportal_ap_rank as $wpjobportal_ap_c => $wpjobportal_ap_v) {
                            if (wpjobportalphplib::wpJP_strpos($wpjobportal_ap_b, $wpjobportal_ap_c) !== false) {
                                $wpjobportal_ap_r = $wpjobportal_ap_v;
                                break;
                            }
                        }
                    }
                    $wpjobportal_ap_sorted[] = array($wpjobportal_ap_r, $wpjobportal_ap_i, $wpjobportal_ap_b);
                }
                usort($wpjobportal_ap_sorted, function ($a, $b) { return ($a[0] === $b[0]) ? $a[1] - $b[1] : $a[0] - $b[0]; });
                foreach ($wpjobportal_ap_sorted as $wpjobportal_ap_s) {
                    echo $wpjobportal_ap_s[2]; // buttons printed by the add-ons, unchanged
                }
            ?><?php echo $wpjobportal_ap_view; ?></div>
        </div>
    <?php } ?>
    <?php
    // 2.9.0: e-mail drafts for this application, sent by the employer, never by the AI.
    if (!empty($wpjobportal_ap->jobapplyid) && class_exists('WPJOBPORTAL_AI_Tasks')) {
        echo '<div class="wjportal-ap-ai">' . WPJOBPORTAL_AI_Tasks::toolbar(array('rejection_email', 'offer_email'), array('application' => (int) $wpjobportal_ap->jobapplyid, 'compact' => true)) . '</div>';
    }
    ?>
</article>
<?php
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
