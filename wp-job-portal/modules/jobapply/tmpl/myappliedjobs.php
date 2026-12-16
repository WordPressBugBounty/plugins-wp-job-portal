 <?php
if (!defined('ABSPATH'))
    die('Restricted Access');
?>
<?php
// 2.9.3 (mockup board 8): the page gets its own class per design (Elegant = 8c, Standard = 8d),
// so the rules for it touch this page only.
$wpjobportal_aj_page_elegant = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
$wpjobportal_aj_counts = isset(wpjobportal::$_data['appliedjobs_tabs']) ? wpjobportal::$_data['appliedjobs_tabs'] : null;
$wpjobportal_aj_tab = isset(wpjobportal::$_data['appliedjobs_tab']) ? wpjobportal::$_data['appliedjobs_tab'] : 'all';
$wpjobportal_aj_show_status = ((string) wpjobportal::$_config->getConfigurationByConfigName('show_applied_resume_status') === '1');
$wpjobportal_aj_tab_labels = array(
    'submitted'    => __('Submitted', 'wp-job-portal'),
    'review'       => __('In Review', 'wp-job-portal'),
    'interviewing' => __('Interviewing', 'wp-job-portal'),
    'offer'        => __('Offer', 'wp-job-portal'),
    'hired'        => __('Hired', 'wp-job-portal'),
    'not_selected' => __('Not Selected', 'wp-job-portal'),
);
?>
<div class="wjportal-main-up-wrapper <?php echo $wpjobportal_aj_page_elegant ? 'wjportal-appliedjobs-eleg' : 'wjportal-appliedjobs-std'; ?>">
<?php
$wpjobportal_labelflag = true;
$wpjobportal_labelinlisting = wpjobportal::$_configuration['labelinlisting'];
if ($wpjobportal_labelinlisting != 1) {
    $wpjobportal_labelflag = false;
} ?>
<div class="wjportal-main-wrapper wjportal-clearfix">
    <div class="wjportal-page-header">
        <div class="wjportal-page-header-cnt">
            <?php
                WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back')); // 2.9.3 one page head, both designs (owner A, 1 Dec)
                WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'jobapply','wpjobportal_layout' => 'myapplied'));
                // 2.9.3 (board 8c): "3 applications · all Submitted" under the heading; both designs since 1 Dec, 0 included.
                if ($wpjobportal_aj_counts) {
                    $wpjobportal_aj_sum = sprintf(_n('%s application', '%s applications', (int) $wpjobportal_aj_counts->all, 'wp-job-portal'), number_format_i18n((int) $wpjobportal_aj_counts->all));
                    if ($wpjobportal_aj_show_status) {
                        foreach ($wpjobportal_aj_tab_labels as $wpjobportal_aj_k => $wpjobportal_aj_l) {
                            if ((int) $wpjobportal_aj_counts->$wpjobportal_aj_k === (int) $wpjobportal_aj_counts->all) {
                                /* translators: 1: number of applications, 2: what they all share, e.g. all Submitted */
                                $wpjobportal_aj_sum = sprintf(__('%1$s · %2$s', 'wp-job-portal'), $wpjobportal_aj_sum, sprintf(/* translators: %s: a status, e.g. Submitted */ __('all %s', 'wp-job-portal'), $wpjobportal_aj_l));
                                break;
                            }
                        }
                    } ?>
                    <p class="wjportal-aj-summary"><?php echo esc_html($wpjobportal_aj_sum); ?></p>
                <?php }
            ?>
        </div>
        <?php if (wpjobportal::$_error_flag == null) { // 2.9.4 (audit V5): no sort box above a login or refusal message ?>
        <div id="my-applied-jobs-wrraper" class="wjportal-header-actions">
            <div class="wjportal-filter-wrp">
                <?php
                    $wpjobportal_image1 = esc_url(WPJOBPORTAL_PLUGIN_URL) . "includes/images/sort-up.png";
                    $wpjobportal_image2 = esc_url(WPJOBPORTAL_PLUGIN_URL) . "includes/images/sort-down.png";
                    if (isset(wpjobportal::$_data['sortby']) && wpjobportal::$_data['sortby'] == 1) {
                        $wpjobportal_image = $wpjobportal_image1;
                    } else {
                        $wpjobportal_image = $wpjobportal_image2;
                    }
                    $wpjobportal_categoryarray = array(
                        (object) array('id' => 1, 'text' => esc_html(__('Job Title', 'wp-job-portal'))),
                        (object) array('id' => 2, 'text' => esc_html(__('Company Name', 'wp-job-portal'))),
                        (object) array('id' => 5, 'text' => esc_html(__('Location', 'wp-job-portal'))),
                        (object) array('id' => 7, 'text' => esc_html(__('Status', 'wp-job-portal'))),
                        (object) array('id' => 4, 'text' => esc_html(__('Job Type', 'wp-job-portal'))),
                        (object) array('id' => 6, 'text' => esc_html(__('Created', 'wp-job-portal'))),
                        (object) array('id' => 8, 'text' => esc_html(__('Salary', 'wp-job-portal')))
                    );
                    // resume filters
                     WPJOBPORTALincluder::getTemplate('jobapply/views/frontend/filter',array(
                        'wpjobportal_sortbylist' => $wpjobportal_categoryarray,
                        'wpjobportal_layout' => 'myjobapplfilter',
                        'wpjobportal_image' => $wpjobportal_image,
                        'wpjobportal_image1' => $wpjobportal_image1,
                        'wpjobportal_image2' => $wpjobportal_image2
                    ));
                ?>
            </div>
        </div>
        <?php } ?>
        <?php if(!WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_hold_messages' => 1, 'wpjobportal_module' => 'jobapply'))){
            return;
        } ?>
    </div>
    <?php WPJOBPORTALMessages::printHeldLayoutMessage(); // 2.9.4 Standard: messages under the heading line ?>
    <?php
    // 2.9.3 Elegant (board 8c): status tabs with counts; a status with no applications is grey and not a link.
    if ($wpjobportal_aj_page_elegant && $wpjobportal_aj_show_status && $wpjobportal_aj_counts && (int) $wpjobportal_aj_counts->all > 0) {
        $wpjobportal_aj_base = remove_query_arg(array('apptab', 'pagenum'));
        $wpjobportal_aj_tabs = array('all' => __('All', 'wp-job-portal')) + $wpjobportal_aj_tab_labels;
        if (!has_filter('wpjobportal_application_stage_slug')) { // Interviewing and Offer exist only with Recruit Suite
            unset($wpjobportal_aj_tabs['interviewing'], $wpjobportal_aj_tabs['offer']);
        } ?>
        <nav class="wjportal-aj-tabs" aria-label="<?php echo esc_attr(__('Filter by status', 'wp-job-portal')); ?>">
            <?php foreach ($wpjobportal_aj_tabs as $wpjobportal_aj_k => $wpjobportal_aj_l) {
                $wpjobportal_aj_n = isset($wpjobportal_aj_counts->$wpjobportal_aj_k) ? (int) $wpjobportal_aj_counts->$wpjobportal_aj_k : 0;
                $wpjobportal_aj_cur = ($wpjobportal_aj_tab === $wpjobportal_aj_k);
                if ($wpjobportal_aj_n === 0 && !$wpjobportal_aj_cur) { ?>
                    <span class="wjportal-aj-tab is-empty" aria-disabled="true"><?php echo esc_html($wpjobportal_aj_l); ?> <span><?php echo esc_html(number_format_i18n(0)); ?></span></span>
                <?php } else {
                    $wpjobportal_aj_url = $wpjobportal_aj_k === 'all' ? $wpjobportal_aj_base : add_query_arg('apptab', $wpjobportal_aj_k, $wpjobportal_aj_base); ?>
                    <a href="<?php echo esc_url($wpjobportal_aj_url); ?>" class="wjportal-aj-tab<?php echo $wpjobportal_aj_cur ? ' is-current' : ''; ?>"<?php echo $wpjobportal_aj_cur ? ' aria-current="page"' : ''; ?>><?php echo esc_html($wpjobportal_aj_l); ?> <span><?php echo esc_html(number_format_i18n($wpjobportal_aj_n)); ?></span></a>
                <?php }
            } ?>
        </nav>
    <?php } ?>
    <?php if (isset(wpjobportal::$_data[0]) && !empty(wpjobportal::$_data[0])) { ?>
                <?php // 2.9.3: the cards sit outside the sort form. Each Withdraw button is a form of its own, and a form
                // inside another form is dropped by the browser, so the first card's Withdraw used to post the sort form. ?>
                <div class="wjportal-jobs-list-wrapper wjportal-applied-jobs-wrp">
                    <?php
                        // 2.9.3 (board 8): this page's own card; the shared job card is left to the Job List and My Jobs.
                        foreach (wpjobportal::$_data[0] AS $wpjobportal_appliedJobs) {
                            WPJOBPORTALincluder::getTemplate('jobapply/views/frontend/appliedjob',array('wpjobportal_job'=>$wpjobportal_appliedJobs));
                        }
                    ?>
                </div>
            <form id="job_form" method="post" action="<?php echo esc_url(add_query_arg($wpjobportal_aj_tab !== 'all' ? array('apptab' => $wpjobportal_aj_tab) : array(), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply','wpjobportallt'=>'myappliedjobs')))); ?>">
                <?php
                    if (wpjobportal::$_data[1]) {
                        if(!WPJOBPORTALincluder::getTemplate('templates/pagination',array('wpjobportal_module' => 'jobapply','pagination' => wpjobportal::$_data[1]))) {
                            return;
                        }
                    }
                    echo wp_kses(WPJOBPORTALformfield::hidden('sortby', wpjobportal::$_data['sortby']),WPJOBPORTAL_ALLOWED_TAGS);
                    echo wp_kses(WPJOBPORTALformfield::hidden('sorton', wpjobportal::$_data['sorton']),WPJOBPORTAL_ALLOWED_TAGS);
                    echo wp_kses(WPJOBPORTALformfield::hidden('WPJOBPORTAL_form_search', 'WPJOBPORTAL_SEARCH'),WPJOBPORTAL_ALLOWED_TAGS);
                    echo wp_kses(WPJOBPORTALformfield::hidden('wpjobportallay', 'appliedjobs'),WPJOBPORTAL_ALLOWED_TAGS);
                ?>
          </form>

          <?php

        } elseif ($wpjobportal_aj_counts && (int) $wpjobportal_aj_counts->all === 0) {
            // 2.9.3 (board 8, both designs): nothing applied for yet - say so, and offer the job list.
            ?>
            <div class="wjportal-aj-empty">
                <span class="wjportal-aj-empty-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" focusable="false"><rect x="3" y="7" width="18" height="13" rx="2"></rect><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></span>
                <h2 class="wjportal-aj-empty-title"><?php echo esc_html__('No Applications Yet', 'wp-job-portal'); ?></h2>
                <p class="wjportal-aj-empty-text"><?php echo esc_html__('Jobs you apply for will show here, with their status.', 'wp-job-portal'); ?></p>
                <a class="wjportal-aj-empty-btn" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'newestjobs'))); ?>"><?php echo esc_html__('Browse Jobs', 'wp-job-portal'); ?></a>
            </div>
            <?php
        } else {
            WPJOBPORTALlayout::getNoRecordFound();
        }
    ?>
</div>
<script>
/* In-page confirm for forms with data-wjp-confirm (no browser popup, audit F14; owner yes, 9 Dec 2026). */
(function () {
    if (window.wpjpInlineConfirmOn) { return; }
    window.wpjpInlineConfirmOn = true;
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f || !f.matches || !f.matches('form[data-wjp-confirm]') || f.getAttribute('data-wjp-confirmed') === '1') { return; }
        e.preventDefault();
        var host = f.closest('.wjp-candidate-actions, .wjportal-aj-actions') || f.parentNode;
        var old = host.parentNode.querySelector('.wjp-inline-confirm');
        if (old) { old.parentNode.removeChild(old); }
        var box = document.createElement('div');
        box.className = 'wjp-inline-confirm' + (f.getAttribute('data-wjp-confirm-tone') === 'danger' ? ' is-danger' : '');
        box.setAttribute('role', 'alertdialog');
        var msg = document.createElement('span');
        msg.textContent = f.getAttribute('data-wjp-confirm');
        var yes = document.createElement('button');
        yes.type = 'button';
        yes.className = f.getAttribute('data-wjp-confirm-yes-class') || 'wjp-ic-btn is-yes';
        yes.textContent = f.getAttribute('data-wjp-confirm-yes') || 'OK';
        var no = document.createElement('button');
        no.type = 'button';
        no.className = f.getAttribute('data-wjp-confirm-no-class') || 'wjp-ic-btn';
        no.textContent = f.getAttribute('data-wjp-confirm-no') || 'Cancel';
        yes.addEventListener('click', function () { f.setAttribute('data-wjp-confirmed', '1'); yes.disabled = true; no.disabled = true; f.submit(); });
        no.addEventListener('click', function () { box.parentNode.removeChild(box); var b = f.querySelector('[type="submit"]'); if (b) { b.focus(); } });
        box.appendChild(msg); box.appendChild(yes); box.appendChild(no);
        host.parentNode.insertBefore(box, host.nextSibling);
        yes.focus();
    }, true);
}());
</script>
