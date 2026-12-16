<?php
/**
 * The job searches this job seeker has kept.
 *
 * "Run search" replays a saved search by id rather than by name: the name is
 * the visitor's label and they may reuse it, so it is not an identifier.
 */

if (!defined('ABSPATH'))
    die('Restricted Access');
?>
<?php
/*
 * 2.9.3 Elegant (owner yes, 4 Dec 2026): the job seeker's Saved Searches in the My Resumes family, the same card as the
 * employer's Resume Saved Searches (wjportal-savedsearch-page + wjportal-mc-card): back link, heading, count line, bookmark
 * tile, name, saved date; Run Search, Email Me New Matches / Stop Emailing Me (job alert add-on), Delete red at the right.
 * Keeps: the same URLs, nonces and confirm, pagination, the empty message. Standard keeps the old page below.
 */
// 2.9.3 Standard (owner A, 7 Dec 2026): the same page in Standard = employer Resume Saved Searches Standard (resumesavesearch.php):
// status edge on the card and a "Created <date>" top line above the name. The bundled theme keeps the old page below.
$wpjobportal_js_std = !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1;
if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() || $wpjobportal_js_std) {
    ?>
    <div class="wjportal-main-up-wrapper wjportal-listpage wjportal-savedsearch-page wjportal-jobsavedsearch-page">
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <div class="wjportal-page-header">
            <div class="wjportal-page-header-cnt">
                <?php
                WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back'));
                WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'jobsearch', 'wpjobportal_layout' => 'jobsavesearch'));
                if (wpjobportal::$_error_flag == null) {
                    $wpjobportal_js_total = isset(wpjobportal::$_data['total']) ? (int) wpjobportal::$_data['total'] : 0;
                    /* translators: %s: number of saved searches */
                    WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'sub', 'wpjobportal_sub' => sprintf(_n('%s saved search', '%s saved searches', $wpjobportal_js_total, 'wp-job-portal'), number_format_i18n($wpjobportal_js_total))));
                }
                ?>
            </div>
            <?php
            if (!WPJOBPORTALincluder::getTemplate('templates/header', array('wpjobportal_module' => 'jobsearch'))) {
                echo '</div></div></div>';
                return;
            }
            ?>
        </div>
        <div class="wjportal-save-search-list-wrapper wjportal-ss-list">
            <?php
            if (!empty(wpjobportal::$_data[0])) {
                $wpjobportal_js_dateformat = wpjobportal::$_configuration['date_format'];
                $wpjobportal_js_icon = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z"></path></svg>';
                $wpjobportal_js_svg = array('svg' => array('width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true), 'path' => array('d' => true));
                $wpjobportal_js_alerts = in_array('jobalert', (array) wpjobportal::$_active_addons, true);
                foreach (wpjobportal::$_data[0] as $wpjobportal_js) {
                    // Same run URL as the old page: wpjobportal_makeUrl() drops unknown args, so these two are appended after.
                    $wpjobportal_js_run = add_query_arg(
                        array('savedsearch' => (int) $wpjobportal_js->id, 'wpjobportallay' => 'jobs'),
                        wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'jobs', 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid()))
                    );
                    $wpjobportal_js_delete = wp_nonce_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobsearch', 'task' => 'removeSavedJobSearch', 'action' => 'wpjobportaltask', 'wpjobportalid' => $wpjobportal_js->id, 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid())), 'wpjobportal_job_search_nonce');
                    ?>
                    <div class="wjportal-mc-card wjportal-ss-card<?php echo $wpjobportal_js_std ? ' wpjobportal-list-item-status-approved' : ''; ?>">
                        <div class="wjportal-mc-top">
                            <span class="wjportal-mc-logo" aria-hidden="true"><span class="wjportal-mc-letters"><?php echo wp_kses($wpjobportal_js_icon, $wpjobportal_js_svg); ?></span></span>
                            <div class="wjportal-mc-main">
                                <?php if ($wpjobportal_js_std) { ?>
                                    <?php if (!empty($wpjobportal_js->created)) { ?>
                                        <div class="wjportal-md-topline"><span class="wjportal-mc-meta-created"><?php echo esc_html__('Created', 'wp-job-portal') . ' ' . esc_html(date_i18n($wpjobportal_js_dateformat, strtotime($wpjobportal_js->created))); ?></span></div>
                                    <?php } ?>
                                    <div class="wjportal-mc-titlerow">
                                        <a class="wjportal-mc-name" href="<?php echo esc_url($wpjobportal_js_run); ?>"><?php echo esc_html($wpjobportal_js->searchname); ?></a>
                                    </div>
                                <?php } else { ?>
                                <div class="wjportal-mc-titlerow">
                                    <a class="wjportal-mc-name" href="<?php echo esc_url($wpjobportal_js_run); ?>"><?php echo esc_html($wpjobportal_js->searchname); ?></a>
                                </div>
                                <?php if (!empty($wpjobportal_js->created)) { ?>
                                    <div class="wjportal-mc-meta"><span><?php echo esc_html__('Saved', 'wp-job-portal') . ' ' . esc_html(date_i18n($wpjobportal_js_dateformat, strtotime($wpjobportal_js->created))); ?></span></div>
                                <?php } ?>
                                <?php } ?>
                            </div>
                        </div>
                        <div class="wjportal-mc-actions">
                            <a class="wjportal-ss-act-btn wjportal-mc-view wjportal-list-act-btn-view" href="<?php echo esc_url($wpjobportal_js_run); ?>"><?php echo esc_html__('Run Search', 'wp-job-portal'); ?></a>
                            <?php if ($wpjobportal_js_alerts) {
                                $wpjobportal_js_alert_on = WPJOBPORTALincluder::getJSModel('jobsearch')->getSearchAlertId($wpjobportal_js->id, WPJOBPORTALincluder::getObjectClass('user')->uid()) > 0; ?>
                                <a class="wjportal-ss-act-btn wjportal-list-act-btn-alert<?php echo $wpjobportal_js_alert_on ? ' is-on' : ''; ?>" href="<?php echo esc_url(wp_nonce_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobsearch', 'task' => 'togglesearchalert', 'action' => 'wpjobportaltask', 'wpjobportalid' => $wpjobportal_js->id, 'op' => $wpjobportal_js_alert_on ? 'off' : 'on', 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid())), 'wpjobportal_job_search_nonce')); ?>"><?php echo esc_html($wpjobportal_js_alert_on ? __('Stop Emailing Me', 'wp-job-portal') : __('Email Me New Matches', 'wp-job-portal')); ?></a>
                            <?php } ?>
                            <a class="wjportal-ss-act-btn wjportal-list-act-btn-delete" href="<?php echo esc_url($wpjobportal_js_delete); ?>" onclick="return confirmdelete('<?php echo esc_js(__('Are you sure to delete', 'wp-job-portal') . ' ?'); ?>');"><?php echo esc_html__('Delete', 'wp-job-portal'); ?></a>
                        </div>
                    </div>
                    <?php
                }
                if (wpjobportal::$_data[1]) {
                    WPJOBPORTALincluder::getTemplate('templates/pagination', array('wpjobportal_module' => 'jobsearch', 'pagination' => wpjobportal::$_data[1]));
                }
            } else {
                // 2.9.3 (owner A, 7 Dec 2026): title + one line + one button, like My Applied Jobs and the billing pages.
                echo wp_kses(WPJOBPORTALlayout::emptyState(array('title' => __('No Saved Searches Yet', 'wp-job-portal'), 'description' => __('You have not saved any searches yet. Run a job search, then use Save Search to keep it here.', 'wp-job-portal'), 'actions' => array(array('text' => __('Search Job', 'wp-job-portal'), 'link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobsearch', 'wpjobportallt' => 'jobsearch')))))), WPJOBPORTAL_ALLOWED_TAGS);
            }
            ?>
        </div>
    </div>
    </div>
    <?php
    return;
}
?>
<div class="wjportal-main-up-wrapper">
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <div class="wjportal-page-header">
            <?php
            WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'jobsearch', 'wpjobportal_layout' => 'jobsavesearch'));
            if (!WPJOBPORTALincluder::getTemplate('templates/header', array('wpjobportal_hold_messages' => 1, 'wpjobportal_module' => 'jobsearch'))) {
                return;
            }
            ?>
        </div>
        <?php WPJOBPORTALMessages::printHeldLayoutMessage(); // 2.9.4 Standard: messages under the heading line ?>
        <div class="wjportal-save-search-list-wrapper">
            <?php
            if (!empty(wpjobportal::$_data[0])) {
                $wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
                foreach (wpjobportal::$_data[0] AS $wpjobportal_savedsearch) {
                    ?>
                    <div class="wjportal-save-search-list">
                        <div class="wjportal-save-search-title">
                            <?php echo esc_html($wpjobportal_savedsearch->searchname); ?>
                        </div>
                        <div class="wjportal-save-search-created">
                            <span class="wjportal-save-search-created-text">
                                <?php echo esc_html__('Saved', 'wp-job-portal') . ': ' . esc_html(date_i18n($wpjobportal_dateformat, strtotime($wpjobportal_savedsearch->created))); ?>
                            </span>
                        </div>
                        <div class="wjportal-save-search-action-wrp">
                            <?php if (in_array('jobalert', (array) wpjobportal::$_active_addons, true)) { // W-9
                                $wpjobportal_alert_on = WPJOBPORTALincluder::getJSModel('jobsearch')->getSearchAlertId($wpjobportal_savedsearch->id, WPJOBPORTALincluder::getObjectClass('user')->uid()) > 0; ?>
                                <a class="wjportal-save-search-act-btn wjportal-list-act-btn-alert<?php echo $wpjobportal_alert_on ? ' is-on' : ''; ?>" href="<?php echo esc_url(wp_nonce_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobsearch', 'task' => 'togglesearchalert', 'action' => 'wpjobportaltask', 'wpjobportalid' => $wpjobportal_savedsearch->id, 'op' => $wpjobportal_alert_on ? 'off' : 'on', 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid())), 'wpjobportal_job_search_nonce')); ?>"><?php echo esc_html($wpjobportal_alert_on ? __('Stop emailing me', 'wp-job-portal') : __('Email me new matches', 'wp-job-portal')); ?></a>
                            <?php } ?>
                            <a class="wjportal-save-search-act-btn-remove wjportal-list-act-btn-delete" href="<?php echo esc_url(wp_nonce_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobsearch', 'task' => 'removeSavedJobSearch', 'action' => 'wpjobportaltask', 'wpjobportalid' => $wpjobportal_savedsearch->id, 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid())), 'wpjobportal_job_search_nonce')); ?>" onclick="return confirmdelete('<?php echo esc_js(__('Are you sure to delete', 'wp-job-portal') . ' ?'); ?>');">
                                <?php echo esc_html__('Delete', 'wp-job-portal'); ?>
                            </a>
                            <?php
                            /*
                             * wpjobportal_makeUrl() builds the pretty path from a
                             * fixed set of arguments and quietly drops the rest, so
                             * these two are appended afterwards.
                             *
                             * wpjobportallay is what tells the search pipeline this
                             * request is a job listing. The search form posts it for
                             * the same reason; the pretty path alone is not enough,
                             * because the layout is only resolved from it later, on
                             * parse_request, by which time the pipeline has run.
                             */
                            $wpjobportal_run_url = add_query_arg(
                                array(
                                    'savedsearch' => (int) $wpjobportal_savedsearch->id,
                                    'wpjobportallay' => 'jobs',
                                ),
                                wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'jobs', 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid()))
                            );
                            ?>
                            <a class="wjportal-save-search-act-btn wjportal-list-act-btn-view" href="<?php echo esc_url($wpjobportal_run_url); ?>">
                                <?php echo esc_html__('Run Search', 'wp-job-portal'); ?>
                            </a>
                        </div>
                    </div>
                    <?php
                }
                if (wpjobportal::$_data[1]) {
                    WPJOBPORTALincluder::getTemplate('templates/pagination', array('wpjobportal_module' => 'jobsearch', 'pagination' => wpjobportal::$_data[1]));
                }
            } else {
                // Say what the page is for, rather than only that it is empty:
                // somebody arriving from the menu has not seen the button yet.
                // 2.9.3 (owner A, 7 Dec 2026): title + one line + one button, like My Applied Jobs and the billing pages.
                echo wp_kses(WPJOBPORTALlayout::emptyState(array('title' => __('No Saved Searches Yet', 'wp-job-portal'), 'description' => __('You have not saved any searches yet. Run a job search, then use Save Search to keep it here.', 'wp-job-portal'), 'actions' => array(array('text' => __('Search Job', 'wp-job-portal'), 'link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobsearch', 'wpjobportallt' => 'jobsearch')))))), WPJOBPORTAL_ALLOWED_TAGS);
            }
            ?>
        </div>
    </div>
</div>
