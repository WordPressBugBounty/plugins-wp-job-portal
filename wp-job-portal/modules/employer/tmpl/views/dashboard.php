<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * 2.9.3 Employer Dashboard, board 5f (owner yes, 4 Dec 2026). The content column of the dashboard home:
 * Get Started (until done) | four number cards | Today + Applications By Month | Your Jobs |
 * Recent Applications + whatever an add-on prints on wpjobportal_employer_dashboard_extension_content (Recruit Suite:
 * Recruiting Center). Suggested Resumes and Invoices follow in controlpanel.php, as before.
 *
 * Args (from controlpanel.php):
 *   wpjobportal_dash_stats   bool  number cards allowed (Dashboard settings + shortcode)
 *   wpjobportal_dash_graph   bool  Applications By Month allowed
 *   wpjobportal_dash_recent  bool  Recent Applications allowed
 *   wpjobportal_dash_design  'std'|'eleg'  which design's markup details (Elegant: icon circles, Chart/Table switch, initials)
 */
$wpjobportal_dash_design = (isset($wpjobportal_dash_design) && $wpjobportal_dash_design === 'eleg') ? 'eleg' : 'std';
$wpjobportal_dash_is_eleg = ($wpjobportal_dash_design === 'eleg');
$wpjobportal_dash_uid = (int) WPJOBPORTALincluder::getObjectClass('user')->uid();
$wpjobportal_dash = WPJOBPORTALincluder::getJSModel('employer')->getDashboardOverview($wpjobportal_dash_uid);
$wpjobportal_dash_stats = !empty($wpjobportal_dash_stats);
$wpjobportal_dash_graph = !empty($wpjobportal_dash_graph);
$wpjobportal_dash_recent = !empty($wpjobportal_dash_recent);

$wpjobportal_dash_icons = array(
    'brief'    => 'M3 7h18v13H3zM8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2',
    'users'    => 'M16 21v-2a4 4 0 0 0-8 0v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
    'building' => 'M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h3a1 1 0 0 1 1 1v11M8 7h4M8 11h4M8 15h4M2 21h20',
    'bookmark' => 'M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z',
    'user'     => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
    'chev'     => 'M9 18l6-6-6-6',
    'apps'     => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM19 8v6M22 11h-6',
    'cal'      => 'M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zM16 2v4M8 2v4M3 10h18',
    'clock'    => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5l3 2',
    'check'    => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM8 12l3 3 5-6',
    'card'     => 'M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zM2 10h20',
);
$wpjobportal_dash_svg = function ($wpjobportal_name, $wpjobportal_size = 18) use ($wpjobportal_dash_icons) {
    $wpjobportal_d = isset($wpjobportal_dash_icons[$wpjobportal_name]) ? $wpjobportal_dash_icons[$wpjobportal_name] : '';
    return '<svg width="' . absint($wpjobportal_size) . '" height="' . absint($wpjobportal_size) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr($wpjobportal_d) . '"/></svg>';
};

// Links (the same ones the old dashboard used).
$wpjobportal_dash_myjobs_url = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'myjobs'));
// 2.9.4 (owner decision 1, 10 Dec 2026): Applicants card, "All Applicants" and Today "Review" (several jobs) open My Jobs, which
// lists each job with its applicant count; the Candidate Workspace page is only a picker of single applications.
$wpjobportal_dash_applicants_url = $wpjobportal_dash_myjobs_url;
$wpjobportal_dash_companies_url = in_array('multicompany', wpjobportal::$_active_addons)
    ? wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'multicompany', 'wpjobportallt' => 'mycompanies'))
    : wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'company', 'wpjobportallt' => 'mycompanies'));
$wpjobportal_dash_job_apps_url = function ($wpjobportal_jobid) {
    return wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobapply', 'wpjobportallt' => 'jobappliedresume', 'jobid' => absint($wpjobportal_jobid)));
};

// Get Started (unchanged block).
WPJOBPORTALincluder::getTemplate('employer/views/getstarted');
?>
<div class="wjportal-dash wjportal-dash-<?php echo esc_attr($wpjobportal_dash_design); ?>">
<?php
/* ---------------- Number cards: the old four stat boxes, with a short note under each ---------------- */
if ($wpjobportal_dash_stats) {
    $wpjobportal_dash_cards = array();
    $wpjobportal_dash_note = sprintf(/* translators: %d: number of open jobs */ _n('%d open', '%d open', $wpjobportal_dash['jobs_open'], 'wp-job-portal'), $wpjobportal_dash['jobs_open']);
    if ($wpjobportal_dash['jobs_attention'] > 0) {
        $wpjobportal_dash_note .= ' · ' . sprintf(/* translators: %d: number of jobs */ _n('%d needs attention', '%d need attention', $wpjobportal_dash['jobs_attention'], 'wp-job-portal'), $wpjobportal_dash['jobs_attention']);
    }
    // 2.9.4 (owner yes, 8 Dec 2026): every job of this employer, as "View All N Jobs" and the note ("1 needs attention") count them;
    // totaljobs counts approved jobs only, so the card said 8 and the button 9.
    $wpjobportal_dash_cards[] = array('brief', isset($wpjobportal_dash['jobs_all']) ? (int) $wpjobportal_dash['jobs_all'] : (isset(wpjobportal::$_data['totaljobs']) ? (int) wpjobportal::$_data['totaljobs'] : 0), __('Posted Jobs', 'wp-job-portal'), $wpjobportal_dash_note, $wpjobportal_dash_myjobs_url);
    $wpjobportal_dash_cards[] = array('users', isset(wpjobportal::$_data['totaljobapply']) ? (int) wpjobportal::$_data['totaljobapply'] : 0, __('Applicants', 'wp-job-portal'),
        $wpjobportal_dash['apps_month'] > 0
            ? sprintf(/* translators: 1: number of applications, 2: month name */ __('+%1$d in %2$s', 'wp-job-portal'), $wpjobportal_dash['apps_month'], date_i18n('F'))
            : sprintf(/* translators: %s: month name */ __('None in %s', 'wp-job-portal'), date_i18n('F')), $wpjobportal_dash_applicants_url);
    $wpjobportal_dash_total_companies = isset(wpjobportal::$_data['totalcompanies']) ? (int) wpjobportal::$_data['totalcompanies'] : 0;
    if ($wpjobportal_dash_total_companies < 1) {
        $wpjobportal_dash_note = __('No companies yet', 'wp-job-portal');
    } elseif ($wpjobportal_dash['companies_payment'] > 0) {
        $wpjobportal_dash_note = sprintf(/* translators: %d: number of companies */ _n('%d waiting for payment', '%d waiting for payment', $wpjobportal_dash['companies_payment'], 'wp-job-portal'), $wpjobportal_dash['companies_payment']);
    } elseif ($wpjobportal_dash['companies_waiting'] > 0) {
        $wpjobportal_dash_note = sprintf(/* translators: %d: number of companies */ _n('%d waiting for approval', '%d waiting for approval', $wpjobportal_dash['companies_waiting'], 'wp-job-portal'), $wpjobportal_dash['companies_waiting']);
    } else {
        $wpjobportal_dash_note = __('All approved', 'wp-job-portal');
    }
    $wpjobportal_dash_cards[] = array('building', isset(wpjobportal::$_data['totalcompanies']) ? (int) wpjobportal::$_data['totalcompanies'] : 0, __('My Companies', 'wp-job-portal'), $wpjobportal_dash_note, $wpjobportal_dash_companies_url);
    if (in_array('resumesearch', wpjobportal::$_active_addons)) {
        $wpjobportal_dash_saved = isset(wpjobportal::$_data['totalresumesearch']) ? (int) wpjobportal::$_data['totalresumesearch'] : 0;
        $wpjobportal_dash_cards[] = array('bookmark', $wpjobportal_dash_saved, __('Saved Resume Searches', 'wp-job-portal'),
            $wpjobportal_dash_saved > 0 ? __('Run it again in one click', 'wp-job-portal') : __('No saved searches yet', 'wp-job-portal'), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resumesearch', 'wpjobportallt' => 'resumesavesearch')));
    } ?>
    <section class="wjportal-dash-nums is-<?php echo (int) count($wpjobportal_dash_cards); ?>" aria-label="<?php echo esc_attr__('Summary', 'wp-job-portal'); ?>">
        <?php foreach ($wpjobportal_dash_cards as $wpjobportal_dash_card) { ?>
            <a class="wjportal-dash-num" href="<?php echo esc_url($wpjobportal_dash_card[4]); ?>">
                <span class="wjportal-dash-num-ic"><?php echo $wpjobportal_dash_svg($wpjobportal_dash_card[0], 24); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG built above ?></span>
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
if ($wpjobportal_dash['new_week'] > 0) {
    $wpjobportal_dash_meta = array();
    foreach (array_slice($wpjobportal_dash['new_week_jobs'], 0, 2) as $wpjobportal_dash_w) {
        $wpjobportal_dash_meta[] = wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_w->title) . ' ' . (int) $wpjobportal_dash_w->n;
    }
    $wpjobportal_dash_today[] = array(
        'key' => 'new_applicants', 'tone' => 'blue', 'value' => (string) $wpjobportal_dash['new_week'],
        'title' => _n('New applicant this week', 'New applicants this week', $wpjobportal_dash['new_week'], 'wp-job-portal'),
        'meta' => implode(' · ', $wpjobportal_dash_meta), 'action' => __('Review', 'wp-job-portal'),
        'url' => count($wpjobportal_dash['new_week_jobs']) === 1 ? $wpjobportal_dash_job_apps_url($wpjobportal_dash['new_week_jobs'][0]->id) : $wpjobportal_dash_applicants_url,
    );
}
$wpjobportal_dash_core_count = count($wpjobportal_dash_today);
/**
 * Rows an add-on adds to the dashboard's Today card (Recruit Suite: next interview, overdue tasks, offers waiting).
 * Each row: key, tone (blue|purple|red|amber|green), value, title, meta, action, url, and optional icon
 * (apps|cal|clock|check|card; Elegant shows it in a round icon). Plain text; escaped here.
 *
 * @param array $wpjobportal_dash_today rows so far
 * @param int   $wpjobportal_dash_uid   portal user id
 */
$wpjobportal_dash_today = (array) apply_filters('wpjobportal_employer_dashboard_today_items', $wpjobportal_dash_today, $wpjobportal_dash_uid);
if (count($wpjobportal_dash_today) === $wpjobportal_dash_core_count) {
    // No add-on brought any rows (owner, 4 Dec 2026): two core rows instead.
    if ($wpjobportal_dash['closing'] > 0) {
        $wpjobportal_dash_today[] = array(
            'key' => 'closing', 'tone' => 'amber', 'value' => (string) $wpjobportal_dash['closing'],
            'title' => _n('Job closing in 7 days', 'Jobs closing in 7 days', $wpjobportal_dash['closing'], 'wp-job-portal'),
            'meta' => implode(' · ', array_map(array('wpjobportal', 'wpjobportal_getVariableValue'), $wpjobportal_dash['closing_jobs'])),
            'action' => __('View', 'wp-job-portal'), 'url' => $wpjobportal_dash_myjobs_url,
        );
    }
    $wpjobportal_dash_pay = $wpjobportal_dash['payment_jobs'] + $wpjobportal_dash['companies_payment'];
    if ($wpjobportal_dash_pay > 0) {
        $wpjobportal_dash_meta = array();
        if ($wpjobportal_dash['payment_jobs'] > 0) {
            $wpjobportal_dash_meta[] = sprintf(/* translators: %d: number of jobs */ _n('%d job', '%d jobs', $wpjobportal_dash['payment_jobs'], 'wp-job-portal'), $wpjobportal_dash['payment_jobs']);
        }
        if ($wpjobportal_dash['companies_payment'] > 0) {
            $wpjobportal_dash_meta[] = sprintf(/* translators: %d: number of companies */ _n('%d company', '%d companies', $wpjobportal_dash['companies_payment'], 'wp-job-portal'), $wpjobportal_dash['companies_payment']);
        }
        $wpjobportal_dash_today[] = array(
            'key' => 'payment', 'tone' => 'red', 'value' => (string) $wpjobportal_dash_pay, 'title' => __('Waiting for payment', 'wp-job-portal'),
            'meta' => implode(' · ', $wpjobportal_dash_meta), 'action' => __('Open', 'wp-job-portal'),
            'url' => $wpjobportal_dash['payment_jobs'] > 0 ? $wpjobportal_dash_myjobs_url : $wpjobportal_dash_companies_url,
        );
    }
}
$wpjobportal_dash_tones = array('blue', 'purple', 'red', 'amber', 'green');
$wpjobportal_dash_key_icons = array('new_applicants' => 'apps', 'interview' => 'cal', 'overdue_tasks' => 'clock', 'offer_approval' => 'check', 'closing' => 'clock', 'payment' => 'card');
$wpjobportal_dash_tone_icons = array('blue' => 'apps', 'purple' => 'cal', 'red' => 'clock', 'amber' => 'check', 'green' => 'check');

/* ---------------- Applications By Month ---------------- */
$wpjobportal_dash_mtotal = 0;
$wpjobportal_dash_mmax = 0;
$wpjobportal_dash_busiest = '';
foreach ($wpjobportal_dash['months'] as $wpjobportal_dash_m) {
    $wpjobportal_dash_mtotal += $wpjobportal_dash_m['total'];
    if ($wpjobportal_dash_m['total'] > $wpjobportal_dash_mmax) {
        $wpjobportal_dash_mmax = $wpjobportal_dash_m['total'];
        $wpjobportal_dash_busiest = $wpjobportal_dash_m['label'];
    }
}
?>
    <div class="wjportal-dash-two">
        <section class="wjportal-dash-panel wjportal-dash-today" aria-labelledby="wjportal-dash-today-title">
            <div class="wjportal-dash-phead">
                <h2 id="wjportal-dash-today-title"><?php echo esc_html__('Today', 'wp-job-portal'); ?></h2>
                <?php if (!empty($wpjobportal_dash_today)) { ?>
                    <span class="wjportal-dash-phead-note"><?php echo esc_html(sprintf(/* translators: %d: number of things */ _n('%d thing needs you', '%d things need you', count($wpjobportal_dash_today), 'wp-job-portal'), count($wpjobportal_dash_today))); ?></span>
                <?php } ?>
            </div>
            <?php if (empty($wpjobportal_dash_today)) { ?>
                <p class="wjportal-dash-empty"><?php echo esc_html__('Nothing needs you today.', 'wp-job-portal'); ?></p>
            <?php } else { ?>
                <ul class="wjportal-dash-today-list">
                    <?php foreach ($wpjobportal_dash_today as $wpjobportal_dash_t) {
                        $wpjobportal_dash_t = wp_parse_args((array) $wpjobportal_dash_t, array('key' => '', 'tone' => 'blue', 'value' => '', 'title' => '', 'meta' => '', 'action' => '', 'url' => '', 'icon' => ''));
                        $wpjobportal_dash_tone = in_array($wpjobportal_dash_t['tone'], $wpjobportal_dash_tones, true) ? $wpjobportal_dash_t['tone'] : 'blue';
                        $wpjobportal_dash_ic = in_array($wpjobportal_dash_t['icon'], array('apps', 'cal', 'clock', 'check', 'card'), true) ? $wpjobportal_dash_t['icon']
                            : (isset($wpjobportal_dash_key_icons[$wpjobportal_dash_t['key']]) ? $wpjobportal_dash_key_icons[$wpjobportal_dash_t['key']] : $wpjobportal_dash_tone_icons[$wpjobportal_dash_tone]);
                        $wpjobportal_dash_long = function_exists('mb_strlen') ? mb_strlen((string) $wpjobportal_dash_t['value']) > 3 : strlen((string) $wpjobportal_dash_t['value']) > 3; ?>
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

        <?php if ($wpjobportal_dash_graph) { ?>
        <section class="wjportal-dash-panel wjportal-dash-chart" aria-labelledby="wjportal-dash-chart-title">
            <div class="wjportal-dash-phead">
                <h2 id="wjportal-dash-chart-title"><?php echo esc_html__('Applications By Month', 'wp-job-portal'); ?></h2>
                <?php if ($wpjobportal_dash_mtotal > 0 && $wpjobportal_dash_is_eleg) { ?>
                    <div class="wjportal-dash-seg" role="group" aria-label="<?php echo esc_attr__('Applications By Month', 'wp-job-portal'); ?>">
                        <button type="button" data-view="chart" aria-pressed="true"><?php echo esc_html__('Chart', 'wp-job-portal'); ?></button>
                        <button type="button" data-view="table" aria-pressed="false"><?php echo esc_html__('Table', 'wp-job-portal'); ?></button>
                    </div>
                <?php } elseif ($wpjobportal_dash_mtotal > 0) { ?>
                    <button type="button" class="wjportal-dash-sbtn wjportal-dash-tabletoggle" aria-pressed="false" data-chart-label="<?php echo esc_attr__('Show As Chart', 'wp-job-portal'); ?>" data-table-label="<?php echo esc_attr__('Show As Table', 'wp-job-portal'); ?>"><?php echo esc_html__('Show As Table', 'wp-job-portal'); ?></button>
                <?php } ?>
            </div>
            <div class="wjportal-dash-chart-body">
                <?php if ($wpjobportal_dash_mtotal < 1) { ?>
                    <p class="wjportal-dash-empty"><?php echo esc_html__('No applications in the last 6 months.', 'wp-job-portal'); ?></p>
                <?php } else { ?>
                    <div class="wjportal-dash-chart-top">
                        <span><?php echo esc_html(sprintf(/* translators: 1: number of applications, 2: month */ __('%1$d in the last 6 months · busiest %2$s', 'wp-job-portal'), $wpjobportal_dash_mtotal, $wpjobportal_dash_busiest)); ?></span>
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
                                            <span class="is-t<?php echo (int) $wpjobportal_dash_i + 1; ?>" style="height:<?php echo esc_attr(round($wpjobportal_dash_v * ($wpjobportal_dash_is_eleg ? 150 : 100) / max(1, $wpjobportal_dash_mmax), 1)); ?>px"></span>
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
                        <caption class="screen-reader-text"><?php echo esc_html__('Applications By Month', 'wp-job-portal'); ?></caption>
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

    <?php /* ---------------- Your Jobs ---------------- */ ?>
    <section class="wjportal-dash-panel wjportal-dash-jobs" aria-labelledby="wjportal-dash-jobs-title">
        <div class="wjportal-dash-phead">
            <h2 id="wjportal-dash-jobs-title"><?php echo esc_html__('Your Jobs', 'wp-job-portal'); ?></h2>
            <?php if ($wpjobportal_dash['jobs_all'] > 0) { ?>
                <a class="wjportal-dash-sbtn" href="<?php echo esc_url($wpjobportal_dash_myjobs_url); ?>"><?php echo esc_html(sprintf(/* translators: %d: number of jobs */ _n('View %d Job', 'View All %d Jobs', $wpjobportal_dash['jobs_all'], 'wp-job-portal'), $wpjobportal_dash['jobs_all'])); ?><?php echo $wpjobportal_dash_is_eleg ? $wpjobportal_dash_svg('chev', 14) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></a>
            <?php } ?>
        </div>
        <?php if (empty($wpjobportal_dash['jobs'])) { ?>
            <p class="wjportal-dash-empty"><?php echo esc_html__('No jobs yet.', 'wp-job-portal'); ?> <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'addjob'))); ?>"><?php echo esc_html__('Add New Job', 'wp-job-portal'); ?></a></p>
        <?php } else { ?>
            <table class="wjportal-dash-table wjportal-dash-jobtable">
                <thead><tr>
                    <th scope="col"><?php echo esc_html__('Job', 'wp-job-portal'); ?></th>
                    <th scope="col"><?php echo esc_html__('Status', 'wp-job-portal'); ?></th>
                    <th scope="col"><?php echo esc_html__('Applicants', 'wp-job-portal'); ?></th>
                    <th scope="col"><?php echo esc_html__('Views', 'wp-job-portal'); ?></th>
                    <th scope="col"><?php echo esc_html__('Closes', 'wp-job-portal'); ?></th>
                    <th scope="col"><span class="screen-reader-text"><?php echo esc_html__('Open', 'wp-job-portal'); ?></span></th>
                </tr></thead>
                <tbody>
                <?php
                // 2.9.4 (owner, 11 Dec 2026): Urgent tag beside the title, on the same terms as the job cards
                // (Job Listing Enhancer add-on on + the Is Urgent field published and shown on listing).
                $wpjobportal_dash_urgent_on = false;
                if (in_array('joblistingenhancer', wpjobportal::$_active_addons)) {
                    $wpjobportal_dash_listfields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingDataForListing(2);
                    $wpjobportal_dash_urgent_on = is_array($wpjobportal_dash_listfields) && isset($wpjobportal_dash_listfields['is_urgent']);
                }
                foreach ($wpjobportal_dash['jobs'] as $wpjobportal_dash_j) {
                    $wpjobportal_dash_jt = wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_j->title);
                    $wpjobportal_dash_ju = $wpjobportal_dash_job_apps_url($wpjobportal_dash_j->id); ?>
                    <tr>
                        <td class="wjportal-dash-jt"><a href="<?php echo esc_url($wpjobportal_dash_ju); ?>"><?php echo esc_html($wpjobportal_dash_jt); ?></a><?php if ($wpjobportal_dash_urgent_on && isset($wpjobportal_dash_j->is_urgent) && (int) $wpjobportal_dash_j->is_urgent === 1) { ?><span class="wjportal-dash-urgent"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg><?php echo esc_html__('Urgent', 'wp-job-portal'); ?></span><?php } ?></td>
                        <td class="wjportal-dash-js"><span class="wjportal-dash-badge is-<?php echo esc_attr($wpjobportal_dash_j->state); ?>"><?php echo esc_html($wpjobportal_dash_j->statelabel); ?></span></td>
                        <td class="wjportal-dash-ja"><span class="wjportal-dash-ja-n<?php echo (int) $wpjobportal_dash_j->applicants ? '' : ' is-zero'; ?>"><?php echo esc_html(number_format_i18n((int) $wpjobportal_dash_j->applicants)); ?></span>
                            <?php if ((int) $wpjobportal_dash_j->newapps > 0) { ?><span class="wjportal-dash-badge is-new"><?php echo esc_html(sprintf(/* translators: %d: number of new applicants */ __('+%d New', 'wp-job-portal'), (int) $wpjobportal_dash_j->newapps)); ?></span><?php } ?></td>
                        <td class="wjportal-dash-jv"><span class="wjportal-dash-cell-lab"><?php echo esc_html__('Views', 'wp-job-portal'); ?></span><?php echo esc_html(number_format_i18n((int) $wpjobportal_dash_j->hits)); ?></td>
                        <td class="wjportal-dash-jc"><?php if ($wpjobportal_dash_j->closes !== '') { ?>
                            <span class="wjportal-dash-jc-d"><?php echo esc_html($wpjobportal_dash_j->closes); ?></span>
                            <?php if ($wpjobportal_dash_j->daysleft !== null && $wpjobportal_dash_j->daysleft >= 0) { ?>
                                <span class="wjportal-dash-jc-l<?php echo $wpjobportal_dash_j->daysleft <= 7 ? ' is-soon' : ''; ?>"><?php echo esc_html(sprintf(/* translators: %d: number of days */ _n('%d day left', '%d days left', $wpjobportal_dash_j->daysleft, 'wp-job-portal'), $wpjobportal_dash_j->daysleft)); ?></span>
                            <?php } else { ?>
                                <span class="wjportal-dash-jc-l is-ended"><?php echo esc_html__('Ended', 'wp-job-portal'); ?></span>
                            <?php } ?>
                        <?php } ?></td>
                        <td class="wjportal-dash-jo"><a class="wjportal-dash-chev" href="<?php echo esc_url($wpjobportal_dash_ju); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: job title */ __('Applicants for %s', 'wp-job-portal'), $wpjobportal_dash_jt)); ?>"><?php echo $wpjobportal_dash_svg('chev', 15); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></a></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </section>

<?php
/* ---------------- Recent Applications + add-on column (Recruit Suite: Recruiting Center) ---------------- */
wpjobportal::$_data['dash_layout'] = $wpjobportal_dash_design;
ob_start();
/** Native dashboard surface for employer-facing premium extensions (now beside Recent Applications). */
do_action('wpjobportal_employer_dashboard_extension_content', $wpjobportal_dash_uid, wpjobportal::$_data);
$wpjobportal_dash_ext = trim((string) ob_get_clean());
if ($wpjobportal_dash_recent || $wpjobportal_dash_ext !== '') { ?>
    <div class="wjportal-dash-two is-apps<?php echo ($wpjobportal_dash_recent && $wpjobportal_dash_ext !== '') ? '' : ' is-one'; ?>">
        <?php if ($wpjobportal_dash_recent) { ?>
        <section class="wjportal-dash-panel wjportal-dash-apps" aria-labelledby="wjportal-dash-apps-title">
            <div class="wjportal-dash-phead">
                <h2 id="wjportal-dash-apps-title"><?php echo esc_html__('Recent Applications', 'wp-job-portal'); ?></h2>
                <?php if (!empty($wpjobportal_dash['apps'])) { ?><a class="wjportal-dash-sbtn" href="<?php echo esc_url($wpjobportal_dash_applicants_url); ?>"><?php echo esc_html__('All Applicants', 'wp-job-portal'); ?><?php echo $wpjobportal_dash_is_eleg ? $wpjobportal_dash_svg('chev', 14) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></a><?php } ?>
            </div>
            <?php if (empty($wpjobportal_dash['apps'])) { ?>
                <p class="wjportal-dash-empty"><?php echo esc_html__('No applications yet.', 'wp-job-portal'); ?></p>
            <?php } else { ?>
                <table class="wjportal-dash-table wjportal-dash-apptable">
                    <thead><tr>
                        <th scope="col"><?php echo esc_html__('Candidate', 'wp-job-portal'); ?></th>
                        <th scope="col"><?php echo esc_html__('Applied For', 'wp-job-portal'); ?></th>
                        <th scope="col"><?php echo esc_html__('Stage', 'wp-job-portal'); ?></th>
                        <th scope="col"><span class="screen-reader-text"><?php echo esc_html__('Resume', 'wp-job-portal'); ?></span></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($wpjobportal_dash['apps'] as $wpjobportal_dash_a) {
                        $wpjobportal_dash_an = trim(wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_a->first_name) . ' ' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_a->last_name));
                        if ($wpjobportal_dash_an === '') {
                            $wpjobportal_dash_an = __('Applicant', 'wp-job-portal');
                        }
                        $wpjobportal_dash_ru = wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'resume', 'wpjobportallt' => 'viewresume', 'jobid' => (int) $wpjobportal_dash_a->jobid, 'wpjobportalid' => $wpjobportal_dash_a->resumealiasid, 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid())); ?>
                        <tr>
                            <td class="wjportal-dash-ac">
                                <?php if (!empty($wpjobportal_dash_a->photourl)) { /* 2.9.4 (owner, 11 Dec 2026): resume photo when there is one */ ?>
                                    <span class="wjportal-dash-av is-photo" aria-hidden="true"><img src="<?php echo esc_url($wpjobportal_dash_a->photourl); ?>" alt="" loading="lazy" /></span>
                                <?php } elseif ($wpjobportal_dash_is_eleg) {
                                    // Elegant: the initials in a soft circle (board 5f).
                                    $wpjobportal_dash_ini = '';
                                    foreach (array($wpjobportal_dash_a->first_name, $wpjobportal_dash_a->last_name) as $wpjobportal_dash_np) {
                                        $wpjobportal_dash_np = trim((string) wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_np));
                                        if ($wpjobportal_dash_np !== '') {
                                            $wpjobportal_dash_ini .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($wpjobportal_dash_np, 0, 1)) : strtoupper(substr($wpjobportal_dash_np, 0, 1));
                                        }
                                    } ?>
                                    <span class="wjportal-dash-av is-ini" aria-hidden="true"><?php echo $wpjobportal_dash_ini !== '' ? esc_html($wpjobportal_dash_ini) : $wpjobportal_dash_svg('user', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped text or fixed SVG ?></span>
                                <?php } else { ?>
                                <span class="wjportal-dash-av"><?php echo $wpjobportal_dash_svg('user', 20); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG ?></span>
                                <?php } ?>
                                <span class="wjportal-dash-ac-t"><strong><?php echo esc_html($wpjobportal_dash_an); ?></strong>
                                    <?php if (!empty($wpjobportal_dash_a->application_title)) { ?><span><?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_a->application_title)); ?></span><?php } ?></span>
                            </td>
                            <td class="wjportal-dash-af"><strong><?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_dash_a->jobtitle)); ?></strong><span><?php echo esc_html($wpjobportal_dash_a->applied); ?></span></td>
                            <td class="wjportal-dash-ag"><?php if ($wpjobportal_dash_a->stage !== '') { ?><span class="wjportal-dash-badge is-stage" title="<?php echo esc_attr($wpjobportal_dash_a->stage); ?>"><span class="wjportal-dash-badge-txt"><?php echo esc_html($wpjobportal_dash_a->stage); ?></span></span><?php } ?></td>
                            <td class="wjportal-dash-ar"><?php if (!empty($wpjobportal_dash_a->resumeid)) { if ($wpjobportal_dash_is_eleg) { ?><a class="wjportal-dash-tlink" href="<?php echo esc_url($wpjobportal_dash_ru); ?>"><?php echo esc_html__('View Resume', 'wp-job-portal'); ?></a><?php } else { /* 2.9.4 board 15 (owner yes, 8 Dec 2026): the Your Jobs arrow button */ ?><a class="wjportal-dash-chev" href="<?php echo esc_url($wpjobportal_dash_ru); ?>" aria-label="<?php echo esc_attr__('View Resume', 'wp-job-portal'); ?>" title="<?php echo esc_attr__('View Resume', 'wp-job-portal'); ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 18l6-6-6-6"/></svg></a><?php } } ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            <?php } ?>
        </section>
        <?php }
        if ($wpjobportal_dash_ext !== '') { ?>
            <div class="wjportal-dash-ext"><?php echo $wpjobportal_dash_ext; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- add-on output, escaped by the add-on ?></div>
        <?php } ?>
    </div>
<?php }
unset(wpjobportal::$_data['dash_layout']);
?>
</div>
<?php
if ($wpjobportal_dash_graph && $wpjobportal_dash_mtotal > 0) {
    wp_register_script('wpjobportal-inline-handle', '', array(), WPJOBPORTAL_VERSION, false);
    wp_enqueue_script('wpjobportal-inline-handle');
    // Standard: one "Show As Table / Show As Chart" button. Elegant: a Chart | Table switch (two pressed-state buttons).
    wp_add_inline_script('wpjobportal-inline-handle', "if(!window.wpjpDashToggle){window.wpjpDashToggle=1;document.addEventListener('click',function(e){var s=e.target.closest?e.target.closest('.wjportal-dash-seg button[data-view]'):null;if(s){var sp=s.closest('.wjportal-dash-chart');var st=sp.querySelector('.wjportal-dash-mtable');var son=s.getAttribute('data-view')==='table';if(son){st.removeAttribute('hidden');}else{st.setAttribute('hidden','');}sp.classList.toggle('is-table',son);Array.prototype.forEach.call(s.parentNode.querySelectorAll('button'),function(x){x.setAttribute('aria-pressed',x===s?'true':'false');});return;}var b=e.target.closest?e.target.closest('.wjportal-dash-tabletoggle'):null;if(!b){return;}var p=b.closest('.wjportal-dash-chart');if(!p){return;}var t=p.querySelector('.wjportal-dash-mtable');var on=t.hasAttribute('hidden');if(on){t.removeAttribute('hidden');}else{t.setAttribute('hidden','');}p.classList.toggle('is-table',on);b.setAttribute('aria-pressed',on?'true':'false');b.textContent=on?b.getAttribute('data-chart-label'):b.getAttribute('data-table-label');});}"); // 2.9.4 review: one listener even with two dashboards on a page (it toggled twice)
}
