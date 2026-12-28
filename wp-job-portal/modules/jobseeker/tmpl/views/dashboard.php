<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * 2.9.3 Job Seeker Dashboard, board 6a (owner yes, 4 Dec 2026), Standard and Elegant. The content column of the
 * dashboard home, in the Employer Dashboard family (board 5f, same CSS classes where the part is the same):
 * Get Started (until done) | four number cards | Today + Recent Applications beside Profile Status + Quick Links |
 * Newest Jobs beside New Jobs By Month. Keeps every old block: Resume Status -> Profile Status, Jobs By Types chart ->
 * New Jobs By Month, Jobs Applied Recently -> Recent Applications, Newest Jobs. Suggested Jobs, Invoices and the
 * add-on content hook follow in controlpanel.php, as before.
 *
 * Args (from controlpanel.php):
 *   wpjobportal_dash_design 'std'|'eleg'
 *   wpjobportal_dash_stats  bool  number cards allowed (Dashboard settings + shortcode)
 *   wpjobportal_dash_graph  bool  chart allowed
 *   wpjobportal_dash_recent bool  Recent Applications allowed
 *   wpjobportal_dash_newest bool  Newest Jobs allowed
 *   wpjobportal_dash_status bool  Profile Status allowed
 *   wpjobportal_dash_visitor bool 2.9.4 visitor (Elegant): Get Started with Register, then Newest Jobs + New Jobs By Month only
 *   wpjobportal_dash_register_url string  visitor: where Register goes
 *   wpjobportal_dash_chart_only bool  visitor: only the New Jobs By Month panel (the employer visitor dashboard)
 */
$wpjobportal_dash_design = (isset($wpjobportal_dash_design) && $wpjobportal_dash_design === 'eleg') ? 'eleg' : 'std';
$wpjobportal_dash_is_eleg = ($wpjobportal_dash_design === 'eleg');
$wpjobportal_dash_uid = (int) WPJOBPORTALincluder::getObjectClass('user')->uid();
$wpjobportal_dash = WPJOBPORTALincluder::getJSModel('jobseeker')->getDashboardOverview($wpjobportal_dash_uid);
$wpjobportal_dash_stats = !empty($wpjobportal_dash_stats);
$wpjobportal_dash_visitor = !empty($wpjobportal_dash_visitor);
$wpjobportal_dash_chart_only = $wpjobportal_dash_visitor && !empty($wpjobportal_dash_chart_only);
$wpjobportal_dash_register_url = isset($wpjobportal_dash_register_url) ? (string) $wpjobportal_dash_register_url : '';
$wpjobportal_dash_graph = !empty($wpjobportal_dash_graph);
$wpjobportal_dash_recent = !empty($wpjobportal_dash_recent);
$wpjobportal_dash_newest = !empty($wpjobportal_dash_newest);
$wpjobportal_dash_status = !empty($wpjobportal_dash_status);

$wpjobportal_dash_icons = array(
    'doc'      => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6',
    'send'     => 'M22 2L11 13M22 2l-7 20-4-9-9-4z',
    'bookmark' => 'M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z',
    'brief'    => 'M3 7h18v13H3zM8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2',
    'chev'     => 'M9 18l6-6-6-6',
    'cal'      => 'M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zM16 2v4M8 2v4M3 10h18',
    'check'    => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM8 12l3 3 5-6',
    'clock'    => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5l3 2',
    'apps'     => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM19 8v6M22 11h-6',
    'card'     => 'M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zM2 10h20',
    'portal'   => 'M3 3h18v14H3zM8 21h8M12 17v4M7 8h10M7 12h6',
    'msg'      => 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z',
    'bell'     => 'M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0',
    'mail'     => 'M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zM22 6l-10 7L2 6',
    'eye'      => 'M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
    'pen'      => 'M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z',
    'x'        => 'M18 6L6 18M6 6l12 12',
    // 2.9.4 visitor Browse Jobs tiles (the menu's outline drawings)
    'building' => 'M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h3a1 1 0 0 1 1 1v11M8 7h4M8 11h4M8 15h4M2 21h20',
    'grid'     => 'M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z',
    'pin'      => 'M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21zM12 12a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
);
$wpjobportal_dash_svg = function ($wpjobportal_name, $wpjobportal_size = 18) use ($wpjobportal_dash_icons) {
    $wpjobportal_d = isset($wpjobportal_dash_icons[$wpjobportal_name]) ? $wpjobportal_dash_icons[$wpjobportal_name] : '';
    return '<svg width="' . absint($wpjobportal_size) . '" height="' . absint($wpjobportal_size) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr($wpjobportal_d) . '"/></svg>';
};
$wpjobportal_dash_ini = function ($wpjobportal_text) {
    $wpjobportal_out = '';
    foreach (preg_split('/\s+/', trim((string) $wpjobportal_text)) as $wpjobportal_w) {
        if ($wpjobportal_w === '' || (function_exists('mb_strlen') ? mb_strlen($wpjobportal_out) : strlen($wpjobportal_out)) >= 2) {
            continue;
        }
        $wpjobportal_out .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($wpjobportal_w, 0, 1)) : strtoupper(substr($wpjobportal_w, 0, 1));
    }
    return $wpjobportal_out;
};

// Links (the same ones the old dashboard and the menu use).
$wpjobportal_dash_multiresume = in_array('multiresume', wpjobportal::$_active_addons);
$wpjobportal_dash_myresumes_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => $wpjobportal_dash_multiresume ? 'multiresume' : 'resume', 'wpjobportallt' => 'myresumes'));
$wpjobportal_dash_addresume_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => $wpjobportal_dash_multiresume ? 'multiresume' : 'resume', 'wpjobportallt' => 'addresume'));
$wpjobportal_dash_applied_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobapply', 'wpjobportallt' => 'myappliedjobs'));
$wpjobportal_dash_newest_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'newestjobs'));
$wpjobportal_dash_search_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobsearch', 'wpjobportallt' => 'jobsearch'));
$wpjobportal_dash_shortlist_on = in_array('shortlist', wpjobportal::$_active_addons) && wpjobportal::$_config->getConfigurationByConfigName('allow_jobshortlist') == 1;
$wpjobportal_dash_job_url = function ($wpjobportal_aliasid) {
    return wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'viewjob', 'wpjobportalid' => $wpjobportal_aliasid));
};
$wpjobportal_dash_logo = function ($wpjobportal_companyid, $wpjobportal_file, $wpjobportal_name) use ($wpjobportal_dash_ini) {
    if (!empty($wpjobportal_file)) {
        $wpjobportal_src = WPJOBPORTALincluder::getJSModel('company')->getLogoUrl((int) $wpjobportal_companyid, $wpjobportal_file);
        if ($wpjobportal_src) {
            return '<span class="wjportal-dash-co has-logo"><img src="' . esc_url($wpjobportal_src) . '" alt="" loading="lazy"></span>';
        }
    }
    return '<span class="wjportal-dash-co" aria-hidden="true">' . esc_html($wpjobportal_dash_ini(wpjobportal::wpjobportal_getVariableValue($wpjobportal_name))) . '</span>';
};

/* ---------------- Get Started (new job seekers, until the three steps are done) ---------------- */
$wpjobportal_gs_steps = array(
    array('label' => __('Add Your Resume', 'wp-job-portal'), 'hint' => __('Employers find you through it.', 'wp-job-portal'),
        'done' => !empty($wpjobportal_dash['resume']), 'url' => $wpjobportal_dash_addresume_url, 'action' => __('Add Resume', 'wp-job-portal')),
    array('label' => __('Complete Your Resume', 'wp-job-portal'), 'hint' => __('A full resume is shown higher in searches.', 'wp-job-portal'),
        'done' => $wpjobportal_dash['resume_pct'] !== null && $wpjobportal_dash['resume_pct'] >= 100,
        'url' => !empty($wpjobportal_dash['resume']) ? wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resume', 'wpjobportallt' => 'addresume', 'wpjobportalid' => (int) $wpjobportal_dash['resume']->id)) : $wpjobportal_dash_addresume_url,
        'action' => __('Edit Resume', 'wp-job-portal')),
    array('label' => __('Apply For A Job', 'wp-job-portal'), 'hint' => __('Your applications show up here.', 'wp-job-portal'),
        'done' => $wpjobportal_dash['apps_total'] > 0, 'url' => $wpjobportal_dash_search_url, 'action' => __('Search Job', 'wp-job-portal')),
);
if ($wpjobportal_dash_visitor) {
    // 2.9.4 visitor: the account comes first; the other two steps follow it.
    $wpjobportal_gs_steps = array(
        array('label' => __('Create Your Account', 'wp-job-portal'), 'hint' => __('It is free and takes a minute.', 'wp-job-portal'),
            'done' => false, 'url' => $wpjobportal_dash_register_url, 'action' => __('Register', 'wp-job-portal')),
        $wpjobportal_gs_steps[0],
        $wpjobportal_gs_steps[2],
    );
}
$wpjobportal_gs_done = count(array_filter(array_column($wpjobportal_gs_steps, 'done')));
if ($wpjobportal_gs_done < count($wpjobportal_gs_steps) && !$wpjobportal_dash_chart_only) { ?>
    <section class="wjportal-get-started" aria-labelledby="wjportal-get-started-title">
        <div class="wjportal-get-started-head">
            <h2 id="wjportal-get-started-title"><?php echo esc_html__('Get Started', 'wp-job-portal'); ?></h2>
            <?php if (!$wpjobportal_dash_visitor) { ?><span><?php /* translators: 1: steps done, 2: all steps */ echo esc_html(sprintf(__('%1$d of %2$d done', 'wp-job-portal'), $wpjobportal_gs_done, count($wpjobportal_gs_steps))); ?></span><?php } ?>
        </div>
        <ol class="wjportal-get-started-steps">
            <?php $wpjobportal_gs_next = true; foreach ($wpjobportal_gs_steps as $wpjobportal_gs_i => $wpjobportal_gs) {
                $wpjobportal_gs_is_next = !$wpjobportal_gs['done'] && $wpjobportal_gs_next;
                if ($wpjobportal_gs_is_next) { $wpjobportal_gs_next = false; } ?>
                <li class="<?php echo $wpjobportal_gs['done'] ? 'is-done' : ($wpjobportal_gs_is_next ? 'is-next' : ''); ?>">
                    <span class="wjportal-gs-num" aria-hidden="true"><?php echo $wpjobportal_gs['done'] ? '&#10003;' : esc_html($wpjobportal_gs_i + 1); ?></span>
                    <span class="wjportal-gs-text"><strong><?php echo esc_html($wpjobportal_gs['label']); ?></strong><small><?php echo esc_html($wpjobportal_gs['done'] ? __('Done', 'wp-job-portal') : $wpjobportal_gs['hint']); ?></small></span>
                    <?php if ($wpjobportal_gs_is_next) { ?><a class="wjportal-gs-btn" href="<?php echo esc_url($wpjobportal_gs['url']); ?>"><?php echo esc_html($wpjobportal_gs['action']); ?></a><?php } ?>
                </li>
            <?php } ?>
        </ol>
    </section>
<?php } ?>
<?php
// 2.9.4 (owner, 11 Dec 2026): Urgent tag in Newest Jobs and Recent Applications, on the same terms as the job cards
// (Job Listing Enhancer add-on on + the Is Urgent field published and shown on listing).
$wpjobportal_dash_urgent_on = false;
if (in_array('joblistingenhancer', wpjobportal::$_active_addons)) {
    $wpjobportal_dash_listfields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingDataForListing(2);
    $wpjobportal_dash_urgent_on = is_array($wpjobportal_dash_listfields) && isset($wpjobportal_dash_listfields['is_urgent']);
}
?>
<div class="wjportal-dash wjportal-dash-<?php echo esc_attr($wpjobportal_dash_design); ?> wjportal-dash-seeker">
<?php
/* ---------------- Number cards: the old four boxes, with a short note under each ---------------- */
if ($wpjobportal_dash_stats) {
    $wpjobportal_dash_cards = array();
    $wpjobportal_dash_tr = isset(wpjobportal::$_data['totalresume']) ? (int) wpjobportal::$_data['totalresume'] : 0;
    if ($wpjobportal_dash_tr < 1) {
        $wpjobportal_dash_note = __('No resume yet', 'wp-job-portal');
    } else {
        $wpjobportal_dash_rt = !empty($wpjobportal_dash['resume']->application_title) ? wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash['resume']->application_title) : __('Resume', 'wp-job-portal');
        $wpjobportal_dash_note = $wpjobportal_dash_rt . ' · ' . (int) $wpjobportal_dash['resume_pct'] . '%';
    }
    $wpjobportal_dash_cards[] = array('doc', $wpjobportal_dash_tr, __('My Resumes', 'wp-job-portal'), $wpjobportal_dash_note, $wpjobportal_dash_myresumes_url);
    $wpjobportal_dash_ni = count($wpjobportal_dash['interviewing']);
    // 2.9.4 (owner, 9 Dec 2026): the line says where the applications really stand - interview, offer, hired, waiting.
    $wpjobportal_dash_no = count($wpjobportal_dash['offers']);
    $wpjobportal_dash_nh = isset($wpjobportal_dash['apps_hired']) ? (int) $wpjobportal_dash['apps_hired'] : 0;
    $wpjobportal_dash_nw = isset($wpjobportal_dash['apps_waiting']) ? (int) $wpjobportal_dash['apps_waiting'] : 0;
    if ($wpjobportal_dash_ni > 0) {
        $wpjobportal_dash_an = sprintf(/* translators: %d: number of applications */ _n('%d in interview stage', '%d in interview stage', $wpjobportal_dash_ni, 'wp-job-portal'), $wpjobportal_dash_ni);
    } elseif ($wpjobportal_dash_no > 0) {
        $wpjobportal_dash_an = sprintf(/* translators: %d: number of job offers */ _n('%d offer received', '%d offers received', $wpjobportal_dash_no, 'wp-job-portal'), $wpjobportal_dash_no);
    } elseif ($wpjobportal_dash_nh > 0) {
        $wpjobportal_dash_an = sprintf(/* translators: %d: number of applications that ended in a hire */ _n('%d hired', '%d hired', $wpjobportal_dash_nh, 'wp-job-portal'), $wpjobportal_dash_nh);
    } elseif ($wpjobportal_dash_nw > 0) {
        $wpjobportal_dash_an = __('Waiting for replies', 'wp-job-portal');
    } elseif ($wpjobportal_dash['apps_total'] > 0) {
        $wpjobportal_dash_an = __('No open applications', 'wp-job-portal');
    } else {
        $wpjobportal_dash_an = __('No applications yet', 'wp-job-portal');
    }
    $wpjobportal_dash_cards[] = array('send', isset(wpjobportal::$_data['totaljobapply']) ? (int) wpjobportal::$_data['totaljobapply'] : 0, __('Applied Jobs', 'wp-job-portal'),
        $wpjobportal_dash_an, $wpjobportal_dash_applied_url);
    $wpjobportal_dash_nn = isset(wpjobportal::$_data['totalnewjobs']) ? (int) wpjobportal::$_data['totalnewjobs'] : 0;
    $wpjobportal_dash_cards[] = array('brief', $wpjobportal_dash_nn, __('Newest Jobs', 'wp-job-portal'),
        $wpjobportal_dash_nn > 0 ? ($wpjobportal_dash['match_on'] ? __('Match your resume', 'wp-job-portal') : __('Posted recently', 'wp-job-portal')) : __('Nothing new yet', 'wp-job-portal'), $wpjobportal_dash_newest_url);
    if ($wpjobportal_dash_shortlist_on) {
        $wpjobportal_dash_ns = isset(wpjobportal::$_data['totalshorlistjob']) ? (int) wpjobportal::$_data['totalshorlistjob'] : 0;
        $wpjobportal_dash_cards[] = array('bookmark', $wpjobportal_dash_ns, __('Saved Jobs', 'wp-job-portal'),
            $wpjobportal_dash_ns > 0 ? __('Ready when you are', 'wp-job-portal') : __('No saved jobs yet', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'shortlist', 'wpjobportallt' => 'shortlistedjobs')));
    } ?>
    <section class="wjportal-dash-nums is-<?php echo (int) count($wpjobportal_dash_cards); ?>" aria-label="<?php echo esc_attr__('Summary', 'wp-job-portal'); ?>">
        <?php foreach ($wpjobportal_dash_cards as $wpjobportal_dash_card) { ?>
            <a class="wjportal-dash-num" href="<?php echo esc_url($wpjobportal_dash_card[4]); ?>">
                <span class="wjportal-dash-num-ic"><?php echo $wpjobportal_dash_svg($wpjobportal_dash_card[0], 24); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></span>
                <span class="wjportal-dash-num-txt">
                    <span class="wjportal-dash-num-val"><?php echo esc_html(number_format_i18n($wpjobportal_dash_card[1])); ?></span>
                    <span class="wjportal-dash-num-lab"><?php echo esc_html($wpjobportal_dash_card[2]); ?></span>
                    <span class="wjportal-dash-num-note"><?php echo esc_html($wpjobportal_dash_card[3]); ?></span>
                </span>
            </a>
        <?php } ?>
    </section>
<?php }

/* ---------------- Today ---------------- */
$wpjobportal_dash_today = array();
$wpjobportal_dash_jobmeta = function ($wpjobportal_rows) {
    $wpjobportal_r = reset($wpjobportal_rows);
    return trim(wpjobportal::wpjobportal_getVariableValue($wpjobportal_r->jobtitle) . ($wpjobportal_r->companyname ? ' · ' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_r->companyname) : ''));
};
if (!empty($wpjobportal_dash['offers'])) {
    $wpjobportal_dash_n = count($wpjobportal_dash['offers']);
    $wpjobportal_dash_today[] = array('key' => 'offer', 'tone' => 'amber', 'icon' => 'check', 'value' => (string) $wpjobportal_dash_n,
        'title' => _n('Application at offer stage', 'Applications at offer stage', $wpjobportal_dash_n, 'wp-job-portal'),
        'meta' => $wpjobportal_dash_jobmeta($wpjobportal_dash['offers']), 'action' => __('Open', 'wp-job-portal'), 'url' => $wpjobportal_dash_applied_url);
}
if (!empty($wpjobportal_dash['interviewing'])) {
    $wpjobportal_dash_n = count($wpjobportal_dash['interviewing']);
    $wpjobportal_dash_today[] = array('key' => 'interviewing', 'tone' => 'purple', 'icon' => 'cal', 'value' => (string) $wpjobportal_dash_n,
        'title' => _n('Application in interview stage', 'Applications in interview stage', $wpjobportal_dash_n, 'wp-job-portal'),
        'meta' => $wpjobportal_dash_jobmeta($wpjobportal_dash['interviewing']), 'action' => __('Open', 'wp-job-portal'), 'url' => $wpjobportal_dash_applied_url);
}
if (!empty($wpjobportal_dash['new_jobs'])) {
    $wpjobportal_dash_n = count($wpjobportal_dash['new_jobs']);
    $wpjobportal_dash_meta = array();
    foreach (array_slice($wpjobportal_dash['new_jobs'], 0, 2) as $wpjobportal_dash_w) {
        $wpjobportal_dash_meta[] = wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_w->title);
    }
    if ($wpjobportal_dash_n > 2) { // 2.9.4 (owner, 9 Dec 2026): "3 new jobs" named only 2 - say how many more
        /* translators: %d: number of further jobs not named */
        $wpjobportal_dash_meta[] = sprintf(__('+%d more', 'wp-job-portal'), $wpjobportal_dash_n - 2);
    }
    $wpjobportal_dash_today[] = array('key' => 'new_jobs', 'tone' => 'blue', 'icon' => 'brief', 'value' => (string) $wpjobportal_dash_n,
        'title' => _n('New job posted recently', 'New jobs posted recently', $wpjobportal_dash_n, 'wp-job-portal'),
        'meta' => implode(' · ', $wpjobportal_dash_meta), 'action' => __('View', 'wp-job-portal'), 'url' => $wpjobportal_dash_newest_url);
}
/**
 * Rows an add-on adds to the job seeker dashboard's Today card (for example interview invites, action requests,
 * offers from Recruit Suite). Each row: key, tone (blue|purple|red|amber|green), value, title, meta, action, url,
 * optional icon (apps|cal|clock|check|card). Plain text; escaped here.
 *
 * @param array $wpjobportal_dash_today rows so far
 * @param int   $wpjobportal_dash_uid   portal user id
 */
$wpjobportal_dash_today = (array) apply_filters('wpjobportal_jobseeker_dashboard_today_items', $wpjobportal_dash_today, $wpjobportal_dash_uid);
$wpjobportal_dash_tones = array('blue', 'purple', 'red', 'amber', 'green');
$wpjobportal_dash_tone_icons = array('blue' => 'apps', 'purple' => 'cal', 'red' => 'clock', 'amber' => 'check', 'green' => 'check');

/* ---------------- Quick Links (the old dashboard's extra links, as tiles / a list) ---------------- */
$wpjobportal_dash_links = array();
if (class_exists('WPJOBPORTAL_Recruit_Integration_Service') && method_exists('WPJOBPORTAL_Recruit_Integration_Service', 'candidate_url')
    && (!function_exists('wpjobportal_menu_link_on') || wpjobportal_menu_link_on('js_recruitment_center', 'jscontrolpanel'))) {
    $wpjobportal_dash_links[] = array('portal', __('Candidate Portal', 'wp-job-portal'), WPJOBPORTAL_Recruit_Integration_Service::candidate_url(), '');
}
if (in_array('message', wpjobportal::$_active_addons)) {
    $wpjobportal_dash_links[] = array('msg', __('Messages', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'message', 'wpjobportallt' => 'jobseekermessages')), '');
}
if (in_array('jobalert', wpjobportal::$_active_addons)) {
    $wpjobportal_dash_links[] = array('bell', __('Job Alert', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobalert', 'wpjobportallt' => 'jobalert')), '');
}
if (in_array('coverletter', wpjobportal::$_active_addons)) {
    $wpjobportal_dash_cl = (int) wpjobportal::$_db->get_var(wpjobportal::$_db->prepare('SELECT COUNT(id) FROM `' . wpjobportal::$_db->prefix . 'wj_portal_coverletters` WHERE uid = %d', $wpjobportal_dash_uid));
    $wpjobportal_dash_links[] = array('mail', __('My Cover Letters', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'coverletter', 'wpjobportallt' => 'mycoverletters')), $wpjobportal_dash_cl > 0 ? (string) $wpjobportal_dash_cl : '');
}

/* ---------------- Chart numbers ---------------- */
$wpjobportal_dash_mtotal = 0;
$wpjobportal_dash_mmax = 0;
foreach ($wpjobportal_dash['months'] as $wpjobportal_dash_m) {
    $wpjobportal_dash_mtotal += $wpjobportal_dash_m['total'];
    $wpjobportal_dash_mmax = max($wpjobportal_dash_mmax, $wpjobportal_dash_m['total']);
}
$wpjobportal_dash_side = $wpjobportal_dash_status || !empty($wpjobportal_dash_links);
if (!$wpjobportal_dash_visitor) { // 2.9.4: a visitor has no Today, applications, profile or own links
?>
    <div class="wjportal-dash-cols<?php echo $wpjobportal_dash_side ? '' : ' is-one'; ?>">
        <div class="wjportal-dash-col">
            <section class="wjportal-dash-panel wjportal-dash-today" aria-labelledby="wjportal-dash-today-title">
                <div class="wjportal-dash-phead">
                    <h2 id="wjportal-dash-today-title"><?php echo esc_html__('Today', 'wp-job-portal'); ?></h2>
                    <?php if (!empty($wpjobportal_dash_today)) { ?>
                        <span class="wjportal-dash-phead-note"><?php echo esc_html(sprintf(/* translators: %d: number of things */ _n('%d thing for you', '%d things for you', count($wpjobportal_dash_today), 'wp-job-portal'), count($wpjobportal_dash_today))); ?></span>
                    <?php } ?>
                </div>
                <?php if (empty($wpjobportal_dash_today)) { ?>
                    <p class="wjportal-dash-empty"><?php echo esc_html__('Nothing new today.', 'wp-job-portal'); ?></p>
                <?php } else { ?>
                    <ul class="wjportal-dash-today-list">
                        <?php foreach ($wpjobportal_dash_today as $wpjobportal_dash_t) {
                            $wpjobportal_dash_t = wp_parse_args((array) $wpjobportal_dash_t, array('key' => '', 'tone' => 'blue', 'value' => '', 'title' => '', 'meta' => '', 'action' => '', 'url' => '', 'icon' => ''));
                            $wpjobportal_dash_tone = in_array($wpjobportal_dash_t['tone'], $wpjobportal_dash_tones, true) ? $wpjobportal_dash_t['tone'] : 'blue';
                            $wpjobportal_dash_ic = in_array($wpjobportal_dash_t['icon'], array('apps', 'cal', 'clock', 'check', 'card', 'brief'), true) ? $wpjobportal_dash_t['icon'] : $wpjobportal_dash_tone_icons[$wpjobportal_dash_tone];
                            $wpjobportal_dash_long = (function_exists('mb_strlen') ? mb_strlen((string) $wpjobportal_dash_t['value']) : strlen((string) $wpjobportal_dash_t['value'])) > 3; ?>
                            <li>
                                <a class="wjportal-dash-trow is-<?php echo esc_attr($wpjobportal_dash_tone); ?>" href="<?php echo esc_url($wpjobportal_dash_t['url']); ?>">
                                    <?php if ($wpjobportal_dash_is_eleg) { ?><span class="wjportal-dash-tic"><?php echo $wpjobportal_dash_svg($wpjobportal_dash_ic, 19); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></span><?php } ?>
                                    <span class="wjportal-dash-tval<?php echo $wpjobportal_dash_long ? ' is-long' : ''; ?>"><?php echo esc_html($wpjobportal_dash_t['value']); ?></span>
                                    <span class="wjportal-dash-ttxt">
                                        <strong><?php echo esc_html($wpjobportal_dash_t['title']); ?></strong>
                                        <?php if ($wpjobportal_dash_t['meta'] !== '') { ?><span><?php echo esc_html($wpjobportal_dash_t['meta']); ?></span><?php } ?>
                                    </span>
                                    <?php if ($wpjobportal_dash_t['action'] !== '') { ?><span class="wjportal-dash-sbtn"><?php echo esc_html($wpjobportal_dash_t['action']); ?></span><?php } ?>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            </section>

            <?php if ($wpjobportal_dash_recent) { ?>
            <section class="wjportal-dash-panel wjportal-dash-apps wjportal-dash-sapps" aria-labelledby="wjportal-dash-apps-title">
                <div class="wjportal-dash-phead">
                    <h2 id="wjportal-dash-apps-title"><?php echo esc_html__('Recent Applications', 'wp-job-portal'); ?></h2>
                    <?php if ($wpjobportal_dash['apps_total'] > 0) { ?><a class="wjportal-dash-sbtn" href="<?php echo esc_url($wpjobportal_dash_applied_url); ?>"><?php echo esc_html(sprintf(/* translators: %d: number of applications */ _n('View %d Application', 'All %d Applications', $wpjobportal_dash['apps_total'], 'wp-job-portal'), $wpjobportal_dash['apps_total'])); ?><?php echo $wpjobportal_dash_is_eleg ? $wpjobportal_dash_svg('chev', 14) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></a><?php } ?>
                </div>
                <?php if (empty($wpjobportal_dash['apps'])) { ?>
                    <p class="wjportal-dash-empty"><?php echo esc_html__('No applications yet.', 'wp-job-portal'); ?> <a href="<?php echo esc_url($wpjobportal_dash_search_url); ?>"><?php echo esc_html__('Search Job', 'wp-job-portal'); ?></a></p>
                <?php } else { ?>
                    <table class="wjportal-dash-table wjportal-dash-sapptable">
                        <thead><tr>
                            <th scope="col"><?php echo esc_html__('Job', 'wp-job-portal'); ?></th>
                            <th scope="col"><?php echo esc_html__('Applied', 'wp-job-portal'); ?></th>
                            <th scope="col"><?php echo esc_html__('Stage', 'wp-job-portal'); ?></th>
                            <th scope="col"><span class="screen-reader-text"><?php echo esc_html__('Job', 'wp-job-portal'); ?></span></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($wpjobportal_dash['apps'] as $wpjobportal_dash_a) {
                            $wpjobportal_dash_ju = $wpjobportal_dash_job_url($wpjobportal_dash_a->jobaliasid); ?>
                            <tr>
                                <td class="wjportal-dash-ac">
                                    <?php echo $wpjobportal_dash_logo($wpjobportal_dash_a->companyid, $wpjobportal_dash_a->logofilename, $wpjobportal_dash_a->companyname); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper ?>
                                    <span class="wjportal-dash-ac-t"><strong><?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_a->jobtitle)); ?></strong><?php if ($wpjobportal_dash_urgent_on && isset($wpjobportal_dash_a->is_urgent) && (int) $wpjobportal_dash_a->is_urgent === 1) { ?><span class="wjportal-dash-urgent"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg><?php echo esc_html__('Urgent', 'wp-job-portal'); ?></span><?php } ?>
                                        <?php if (!empty($wpjobportal_dash_a->companyname)) { ?><span><?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_a->companyname)); ?></span><?php } ?></span>
                                </td>
                                <td class="wjportal-dash-sd"><?php echo esc_html($wpjobportal_dash_a->applied); ?></td>
                                <td class="wjportal-dash-ag"><span class="wjportal-dash-badge is-stage is-<?php echo esc_attr(sanitize_html_class($wpjobportal_dash_a->stagekey)); ?>"><?php echo esc_html($wpjobportal_dash_a->stage); ?></span></td>
                                <td class="wjportal-dash-ar"><?php if ($wpjobportal_dash_is_eleg) { ?><a class="wjportal-dash-tlink" href="<?php echo esc_url($wpjobportal_dash_ju); ?>"><?php echo esc_html__('View Job', 'wp-job-portal'); ?></a><?php } else { /* 2.9.4 board 15 (owner yes, 8 Dec 2026): the Your Jobs arrow button */ ?><a class="wjportal-dash-chev" href="<?php echo esc_url($wpjobportal_dash_ju); ?>" aria-label="<?php echo esc_attr__('View Job', 'wp-job-portal'); ?>" title="<?php echo esc_attr__('View Job', 'wp-job-portal'); ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 18l6-6-6-6"/></svg></a><?php } ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                <?php } ?>
            </section>
            <?php } ?>
        </div>

        <?php if ($wpjobportal_dash_side) { ?>
        <div class="wjportal-dash-col is-side">
            <?php if ($wpjobportal_dash_status) {
                $wpjobportal_dash_pct = $wpjobportal_dash['resume_pct']; ?>
                <section class="wjportal-dash-panel wjportal-dash-profile" aria-labelledby="wjportal-dash-profile-title">
                    <div class="wjportal-dash-phead"><h2 id="wjportal-dash-profile-title"><?php echo esc_html__('Profile Status', 'wp-job-portal'); ?></h2></div>
                    <div class="wjportal-dash-profile-body">
                        <?php if (empty($wpjobportal_dash['resume'])) { ?>
                            <p class="wjportal-dash-empty"><?php echo esc_html__('You have no resume yet. Add one to start applying for jobs.', 'wp-job-portal'); ?></p>
                            <div class="wjportal-dash-profile-btns"><a class="wjportal-dash-sbtn is-primary" href="<?php echo esc_url($wpjobportal_dash_addresume_url); ?>"><?php echo esc_html__('Add Resume', 'wp-job-portal'); ?></a></div>
                        <?php } else {
                            $wpjobportal_dash_full = $wpjobportal_dash_pct >= 100; ?>
                            <div class="wjportal-dash-profile-top">
                                <span class="wjportal-dash-ring<?php echo $wpjobportal_dash_full ? ' is-full' : ''; ?>" style="--wjp-pct:<?php echo esc_attr((int) $wpjobportal_dash_pct); ?>"><span><?php echo esc_html((int) $wpjobportal_dash_pct . '%'); ?></span></span>
                                <span class="wjportal-dash-profile-txt">
                                    <strong><?php echo esc_html($wpjobportal_dash_full ? __('Your resume is complete', 'wp-job-portal') : __('Your resume is not complete', 'wp-job-portal')); ?></strong>
                                    <span><?php
                                        if ($wpjobportal_dash_full) {
                                            echo esc_html__('Employers see everything you filled in.', 'wp-job-portal');
                                        } elseif (!empty($wpjobportal_dash['resume_missing'])) {
                                            /* translators: %s: list of resume sections */
                                            echo esc_html(sprintf(__('Missing: %s', 'wp-job-portal'), implode(', ', array_map('ucfirst', $wpjobportal_dash['resume_missing']))));
                                        } else {
                                            echo esc_html__('Fill in the rest so employers find you.', 'wp-job-portal');
                                        } ?></span>
                                </span>
                            </div>
                            <span class="wjportal-dash-meter<?php echo $wpjobportal_dash_full ? ' is-full' : ''; ?>" aria-hidden="true"><i style="width:<?php echo esc_attr(min(100, max(0, (int) $wpjobportal_dash_pct))); ?>%"></i></span>
                            <div class="wjportal-dash-profile-btns">
                                <a class="wjportal-dash-sbtn" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resume', 'wpjobportallt' => 'viewresume', 'wpjobportalid' => $wpjobportal_dash['resume']->aliasid))); ?>"><?php echo $wpjobportal_dash_is_eleg ? $wpjobportal_dash_svg('eye', 15) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?><?php echo esc_html__('View Resume', 'wp-job-portal'); ?></a>
                                <a class="wjportal-dash-sbtn" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resume', 'wpjobportallt' => 'addresume', 'wpjobportalid' => (int) $wpjobportal_dash['resume']->id))); ?>"><?php echo $wpjobportal_dash_is_eleg ? $wpjobportal_dash_svg('pen', 15) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?><?php echo esc_html__('Edit Resume', 'wp-job-portal'); ?></a>
                            </div>
                        <?php } ?>
                    </div>
                </section>
            <?php }
            if (!empty($wpjobportal_dash_links)) { ?>
                <section class="wjportal-dash-panel wpjp-dash-rc wjportal-dash-qlinks" aria-labelledby="wjportal-dash-ql-title">
                    <div class="wjportal-dash-phead"><h2 id="wjportal-dash-ql-title"><?php echo esc_html__('Quick Links', 'wp-job-portal'); ?></h2></div>
                    <ul class="wpjp-dash-rc-links">
                        <?php foreach ($wpjobportal_dash_links as $wpjobportal_dash_l) { ?>
                            <li><a href="<?php echo esc_url($wpjobportal_dash_l[2]); ?>">
                                <span class="wpjp-dash-rc-ic"><?php echo $wpjobportal_dash_svg($wpjobportal_dash_l[0], 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></span>
                                <span class="wpjp-dash-rc-lab"><?php echo esc_html($wpjobportal_dash_l[1]); ?></span>
                                <?php if ($wpjobportal_dash_l[3] !== '') { ?><span class="wpjp-dash-rc-count"><?php echo esc_html($wpjobportal_dash_l[3]); ?></span><?php } ?>
                                <span class="wpjp-dash-rc-chev"><?php echo $wpjobportal_dash_svg('chev', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></span>
                            </a></li>
                        <?php } ?>
                    </ul>
                </section>
            <?php } ?>
        </div>
        <?php } ?>
    </div>
<?php } // end not visitor ?>

    <?php if ($wpjobportal_dash_newest || $wpjobportal_dash_graph) { ?>
    <?php // 2.9.4 board 15 D2 (owner yes, 8 Dec 2026): Standard stacks Newest Jobs and New Jobs By Month, each full width. ?>
    <div class="wjportal-dash-two is-newest<?php echo ($wpjobportal_dash_newest && $wpjobportal_dash_graph && $wpjobportal_dash_is_eleg) ? '' : ' is-one'; ?>">
        <?php if ($wpjobportal_dash_newest) { ?>
        <section class="wjportal-dash-panel wjportal-dash-newest" aria-labelledby="wjportal-dash-newest-title">
            <div class="wjportal-dash-phead">
                <div class="wjportal-dash-phead-t">
                    <h2 id="wjportal-dash-newest-title"><?php echo esc_html__('Newest Jobs', 'wp-job-portal'); ?></h2>
                    <?php if ($wpjobportal_dash['match_on']) { ?><p><?php echo esc_html__('Matched to your resume', 'wp-job-portal'); ?></p><?php } ?>
                </div>
                <?php if (!empty($wpjobportal_dash['newest'])) { ?><a class="wjportal-dash-sbtn" href="<?php echo esc_url($wpjobportal_dash_newest_url); ?>"><?php echo esc_html__('View All Newest Jobs', 'wp-job-portal'); ?><?php echo $wpjobportal_dash_is_eleg ? $wpjobportal_dash_svg('chev', 14) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></a><?php } ?>
            </div>
            <?php if (empty($wpjobportal_dash['newest'])) { ?>
                <p class="wjportal-dash-empty"><?php echo esc_html__('No new jobs right now.', 'wp-job-portal'); ?></p>
            <?php } else { ?>
                <ul class="wjportal-dash-jlist">
                    <?php foreach ($wpjobportal_dash['newest'] as $wpjobportal_dash_j) {
                        $wpjobportal_dash_ju = $wpjobportal_dash_job_url($wpjobportal_dash_j->jobaliasid);
                        $wpjobportal_dash_bits = array();
                        if (!empty($wpjobportal_dash_j->companyname)) { $wpjobportal_dash_bits[] = wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_j->companyname); }
                        if (!empty($wpjobportal_dash_j->location)) { $wpjobportal_dash_bits[] = wp_strip_all_tags(WPJOBPORTALincluder::getJSModel('city')->getLocationShort($wpjobportal_dash_j->location)); }
                        if (!empty($wpjobportal_dash_j->jobtypetitle)) { $wpjobportal_dash_bits[] = wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_j->jobtypetitle); }
                        if (!empty($wpjobportal_dash_j->created)) {
                            /* translators: %s: time, e.g. 3 days */
                            $wpjobportal_dash_bits[] = sprintf(__('%s ago', 'wp-job-portal'), human_time_diff(strtotime($wpjobportal_dash_j->created), strtotime(date_i18n('Y-m-d H:i:s'))));
                        } ?>
                        <li class="wjportal-dash-jrow">
                            <?php echo $wpjobportal_dash_logo($wpjobportal_dash_j->companyid, $wpjobportal_dash_j->logofilename, $wpjobportal_dash_j->companyname); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper ?>
                            <span class="wjportal-dash-jtxt">
                                <span class="wjportal-dash-jtop">
                                    <a class="wjportal-dash-jname" href="<?php echo esc_url($wpjobportal_dash_ju); ?>"><?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_j->title)); ?></a>
                                    <?php if ($wpjobportal_dash_urgent_on && isset($wpjobportal_dash_j->is_urgent) && (int) $wpjobportal_dash_j->is_urgent === 1) { ?><span class="wjportal-dash-urgent"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg><?php echo esc_html__('Urgent', 'wp-job-portal'); ?></span><?php } ?>
                                    <?php if (isset($wpjobportal_dash_j->dash_match) && $wpjobportal_dash_j->dash_match !== null) {
                                        // Same bands and words as the job list's match badge (Smart Matching).
                                        $wpjobportal_dash_ms = (int) $wpjobportal_dash_j->dash_match;
                                        if ($wpjobportal_dash_ms >= 80) { $wpjobportal_dash_mk = array('excellent', __('Excellent Match', 'wp-job-portal')); }
                                        elseif ($wpjobportal_dash_ms >= 60) { $wpjobportal_dash_mk = array('good', __('Strong Match', 'wp-job-portal')); }
                                        elseif ($wpjobportal_dash_ms >= 40) { $wpjobportal_dash_mk = array('avg', __('Good Match', 'wp-job-portal')); }
                                        elseif ($wpjobportal_dash_ms >= 20) { $wpjobportal_dash_mk = array('partial', __('Partial Match', 'wp-job-portal')); }
                                        else { $wpjobportal_dash_mk = array('poor', __('Limited Match', 'wp-job-portal')); } ?>
                                        <span class="wjportal-dash-badge is-match is-<?php echo esc_attr($wpjobportal_dash_mk[0]); ?>"><?php echo esc_html($wpjobportal_dash_mk[1]); ?></span>
                                    <?php } ?>
                                </span>
                                <span class="wjportal-dash-jmeta"><?php echo esc_html(implode(' · ', $wpjobportal_dash_bits)); ?></span>
                            </span>
                            <span class="wjportal-dash-jact">
                                <?php if ($wpjobportal_dash_shortlist_on && !$wpjobportal_dash_visitor) {
                                    $wpjobportal_dash_sv = !empty($wpjobportal_dash_j->dash_saved); ?>
                                    <button type="button" class="wjportal-dash-ibtn<?php echo $wpjobportal_dash_sv ? ' is-on' : ''; ?>" onclick="getShortlistViewByJobid(<?php echo (int) $wpjobportal_dash_j->jobid; ?>);" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: job title */ __('Save Job: %s', 'wp-job-portal'), wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_j->title))); ?>" title="<?php echo esc_attr($wpjobportal_dash_sv ? __('Saved', 'wp-job-portal') : __('Save Job', 'wp-job-portal')); ?>"><?php echo $wpjobportal_dash_svg('bookmark', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></button>
                                <?php }
                                if (!empty($wpjobportal_dash_j->dash_applied)) { ?>
                                    <span class="wjportal-dash-badge is-applied"><?php echo $wpjobportal_dash_svg('check', 14); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?><?php echo esc_html__('Applied', 'wp-job-portal'); ?></span>
                                <?php } else { ?>
                                    <a class="wjportal-dash-sbtn is-primary" href="<?php echo esc_url($wpjobportal_dash_ju); ?>"><?php echo esc_html__('Apply Now', 'wp-job-portal'); ?></a>
                                <?php } ?>
                            </span>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </section>
        <?php }
        if ($wpjobportal_dash_graph) { ?>
        <section class="wjportal-dash-panel wjportal-dash-chart" aria-labelledby="wjportal-dash-chart-title">
            <div class="wjportal-dash-phead">
                <div class="wjportal-dash-phead-t">
                    <h2 id="wjportal-dash-chart-title"><?php echo esc_html__('New Jobs By Month', 'wp-job-portal'); ?></h2>
                    <?php // 2.9.4 (owner yes, 8 Dec 2026): Standard prints this line in the chart body, as the employer's chart does. ?>
                    <?php if ($wpjobportal_dash_mtotal > 0 && $wpjobportal_dash_is_eleg) { ?><p><?php echo esc_html(sprintf(/* translators: %d: number of jobs */ _n('%d job posted in the last 6 months', '%d jobs posted in the last 6 months', $wpjobportal_dash_mtotal, 'wp-job-portal'), $wpjobportal_dash_mtotal)); ?></p><?php } ?>
                </div>
                <?php if ($wpjobportal_dash_mtotal > 0 && $wpjobportal_dash_is_eleg) { ?>
                    <div class="wjportal-dash-seg" role="group" aria-label="<?php echo esc_attr__('New Jobs By Month', 'wp-job-portal'); ?>">
                        <button type="button" data-view="chart" aria-pressed="true"><?php echo esc_html__('Chart', 'wp-job-portal'); ?></button>
                        <button type="button" data-view="table" aria-pressed="false"><?php echo esc_html__('Table', 'wp-job-portal'); ?></button>
                    </div>
                <?php } elseif ($wpjobportal_dash_mtotal > 0) { ?>
                    <button type="button" class="wjportal-dash-sbtn wjportal-dash-tabletoggle" aria-pressed="false" data-chart-label="<?php echo esc_attr__('Show As Chart', 'wp-job-portal'); ?>" data-table-label="<?php echo esc_attr__('Show As Table', 'wp-job-portal'); ?>"><?php echo esc_html__('Show As Table', 'wp-job-portal'); ?></button>
                <?php } ?>
            </div>
            <div class="wjportal-dash-chart-body">
                <?php if ($wpjobportal_dash_mtotal < 1) { ?>
                    <p class="wjportal-dash-empty"><?php echo esc_html__('No new jobs in the last 6 months.', 'wp-job-portal'); ?></p>
                <?php } else { ?>
                    <div class="wjportal-dash-chart-top">
                        <?php if (!$wpjobportal_dash_is_eleg) { ?><span><?php echo esc_html(sprintf(/* translators: %d: number of jobs */ _n('%d job posted in the last 6 months', '%d jobs posted in the last 6 months', $wpjobportal_dash_mtotal, 'wp-job-portal'), $wpjobportal_dash_mtotal)); ?></span><?php } ?>
                        <span class="wjportal-dash-legend">
                            <?php foreach ($wpjobportal_dash['types'] as $wpjobportal_dash_i => $wpjobportal_dash_type) { ?>
                                <span><i class="is-t<?php echo (int) $wpjobportal_dash_i + 1; ?>" aria-hidden="true"></i><?php echo esc_html($wpjobportal_dash_type['title']); ?></span>
                            <?php } ?>
                        </span>
                    </div>
                    <div class="wjportal-dash-bars" aria-hidden="true">
                        <div class="wjportal-dash-axis">
                            <span style="bottom:100%"><?php echo esc_html($wpjobportal_dash_mmax); ?></span>
                            <span style="bottom:50%"><?php echo esc_html(floor($wpjobportal_dash_mmax / 2)); ?></span>
                            <span style="bottom:0"><?php echo esc_html('0'); ?></span>
                        </div>
                        <div class="wjportal-dash-plot">
                            <span class="wjportal-dash-grid" style="bottom:100%"></span>
                            <span class="wjportal-dash-grid" style="bottom:50%"></span>
                            <?php foreach ($wpjobportal_dash['months'] as $wpjobportal_dash_m) { ?>
                                <div class="wjportal-dash-bar">
                                    <b><?php echo $wpjobportal_dash_m['total'] ? esc_html($wpjobportal_dash_m['total']) : ''; ?></b>
                                    <span class="wjportal-dash-stack<?php echo $wpjobportal_dash_m['total'] ? '' : ' is-empty'; ?>">
                                        <?php for ($wpjobportal_dash_i = count($wpjobportal_dash_m['values']) - 1; $wpjobportal_dash_i >= 0; $wpjobportal_dash_i--) {
                                            $wpjobportal_dash_v = (int) $wpjobportal_dash_m['values'][$wpjobportal_dash_i];
                                            if ($wpjobportal_dash_v < 1) { continue; } ?>
                                            <span class="is-t<?php echo (int) $wpjobportal_dash_i + 1; ?>" style="height:<?php echo esc_attr(round($wpjobportal_dash_v * 150 / max(1, $wpjobportal_dash_mmax), 1)); ?>px"></span>
                                        <?php } ?>
                                    </span>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="wjportal-dash-months" aria-hidden="true">
                        <?php foreach ($wpjobportal_dash['months'] as $wpjobportal_dash_m) { ?><span><?php echo esc_html($wpjobportal_dash_m['label']); ?></span><?php } ?>
                    </div>
                    <table class="wjportal-dash-mtable" hidden>
                        <caption class="screen-reader-text"><?php echo esc_html__('New Jobs By Month', 'wp-job-portal'); ?></caption>
                        <thead><tr>
                            <th scope="col"><?php echo esc_html__('Month', 'wp-job-portal'); ?></th>
                            <?php foreach ($wpjobportal_dash['types'] as $wpjobportal_dash_type) { ?><th scope="col"><?php echo esc_html($wpjobportal_dash_type['title']); ?></th><?php } ?>
                            <th scope="col"><?php echo esc_html__('Total', 'wp-job-portal'); ?></th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($wpjobportal_dash['months'] as $wpjobportal_dash_m) { ?>
                                <tr><th scope="row"><?php echo esc_html($wpjobportal_dash_m['label']); ?></th>
                                    <?php foreach ($wpjobportal_dash_m['values'] as $wpjobportal_dash_v) { ?><td><?php echo esc_html($wpjobportal_dash_v); ?></td><?php } ?>
                                    <td><?php echo esc_html($wpjobportal_dash_m['total']); ?></td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                <?php } ?>
            </div>
        </section>
        <?php } ?>
    </div>
    <?php } ?>
    <?php
    // 2.9.4 visitor: the menu's Discover links as tiles (same checks as the menu), so the page is not empty beside it.
    if ($wpjobportal_dash_visitor && !$wpjobportal_dash_chart_only) {
        $wpjobportal_dash_browse = array();
        if (in_array('multicompany', wpjobportal::$_active_addons) && wpjobportal_jobseekercheckLinks('listallcompanies')) {
            $wpjobportal_dash_browse[] = array('building', __('Companies', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'multicompany', 'wpjobportallt' => 'companies')));
        }
        if (wpjobportal_jobseekercheckLinks('jobcat')) {
            $wpjobportal_dash_browse[] = array('grid', __('Jobs By Categories', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'jobsbycategories')));
        }
        if (wpjobportal_jobseekercheckLinks('listjobbytype')) {
            $wpjobportal_dash_browse[] = array('clock', __('Jobs By Types', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'jobsbytypes')));
        }
        if (wpjobportal_jobseekercheckLinks('jobsbycities')) {
            $wpjobportal_dash_browse[] = array('pin', __('Jobs By Cities', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'jobsbycities')));
        }
        if (!empty($wpjobportal_dash_browse)) { ?>
        <section class="wjportal-dash-panel wpjp-dash-rc wjportal-dash-qlinks wjportal-dash-browse" aria-labelledby="wjportal-dash-browse-title">
            <div class="wjportal-dash-phead"><h2 id="wjportal-dash-browse-title"><?php echo esc_html__('Browse Jobs', 'wp-job-portal'); ?></h2></div>
            <ul class="wpjp-dash-rc-links">
                <?php foreach ($wpjobportal_dash_browse as $wpjobportal_dash_l) { ?>
                    <li><a href="<?php echo esc_url($wpjobportal_dash_l[2]); ?>">
                        <span class="wpjp-dash-rc-ic"><?php echo $wpjobportal_dash_svg($wpjobportal_dash_l[0], 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></span>
                        <span class="wpjp-dash-rc-lab"><?php echo esc_html($wpjobportal_dash_l[1]); ?></span>
                        <span class="wpjp-dash-rc-chev"><?php echo $wpjobportal_dash_svg('chev', 16); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></span>
                    </a></li>
                <?php } ?>
            </ul>
        </section>
        <?php }
    } ?>
</div>
<?php if ($wpjobportal_dash_newest && $wpjobportal_dash_shortlist_on && !$wpjobportal_dash_visitor && !empty($wpjobportal_dash['newest'])) { ?>
    <div id="wjportal-popup-background"></div>
    <div id="wjportal-listpopup" class="wjportal-popup-wrp wjportal-job-by-catg-popup">
        <div class="wjportal-popup-cnt">
            <?php if ($wpjobportal_dash_is_eleg) { ?>
                <img id="wjportal-popup-close-btn" alt="<?php echo esc_attr__('Close', 'wp-job-portal'); ?>" src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/popup-close.png">
            <?php } else { ?>
                <button type="button" id="wjportal-popup-close-btn" class="wjportal-popup-close" aria-label="<?php echo esc_attr__('Close', 'wp-job-portal'); ?>"><?php echo $wpjobportal_dash_svg('x', 18); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></button>
            <?php } ?>
            <div class="wjportal-popup-title"><span class="wjportal-popup-title2"></span></div>
            <div class="wjportal-popup-contentarea"></div>
        </div>
    </div>
<?php }
if ($wpjobportal_dash_graph && $wpjobportal_dash_mtotal > 0) {
    // Same Chart | Table switch as the employer dashboard (one document-level listener; the handle is shared).
    wp_register_script('wpjobportal-inline-handle', '', array(), WPJOBPORTAL_VERSION, false);
    wp_enqueue_script('wpjobportal-inline-handle');
    wp_add_inline_script('wpjobportal-inline-handle', "if(!window.wpjpDashToggle){window.wpjpDashToggle=1;document.addEventListener('click',function(e){var s=e.target.closest?e.target.closest('.wjportal-dash-seg button[data-view]'):null;if(s){var sp=s.closest('.wjportal-dash-chart');var st=sp.querySelector('.wjportal-dash-mtable');var son=s.getAttribute('data-view')==='table';if(son){st.removeAttribute('hidden');}else{st.setAttribute('hidden','');}sp.classList.toggle('is-table',son);Array.prototype.forEach.call(s.parentNode.querySelectorAll('button'),function(x){x.setAttribute('aria-pressed',x===s?'true':'false');});return;}var b=e.target.closest?e.target.closest('.wjportal-dash-tabletoggle'):null;if(!b){return;}var p=b.closest('.wjportal-dash-chart');if(!p){return;}var t=p.querySelector('.wjportal-dash-mtable');var on=t.hasAttribute('hidden');if(on){t.removeAttribute('hidden');}else{t.setAttribute('hidden','');}p.classList.toggle('is-table',on);b.setAttribute('aria-pressed',on?'true':'false');b.textContent=on?b.getAttribute('data-chart-label'):b.getAttribute('data-table-label');});}"); // 2.9.4 review: one listener even with two dashboards on a page (it toggled twice)
}
