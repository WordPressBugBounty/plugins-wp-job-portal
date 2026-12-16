<?php
if (!defined('ABSPATH')) die('Restricted Access');
// 2.9.3 Elegant design (mockup board 1): the page gets its own class; heading row = heading + count
// on the left, Sort + Grid / List on the right; search and filters share one card.
$wpjobportal_jl_elegant = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
?>
<?php
// 2.9.3 Standard design (mockup board 1, Standard): its own page class for the Standard rules in
// style.css, and the card shows "X ago" in its details row (title.php) instead of the bottom bar.
if (!$wpjobportal_jl_elegant) {
    wpjobportal::$_data['wpjp_std_joblist'] = true;
}
?>
<div class="wjportal-main-up-wrapper<?php echo $wpjobportal_jl_elegant ? ' wjportal-joblist-page' : ' wjportal-joblist-std'; ?>">
    <?php
    if ( !WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_module' => 'job')) ) {
        return;
    }
    wpjobportal::$_data['fields_titles_array'] = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingData(2); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- a static property of the wpjobportal class, not a global.
    $wpjobportal_jobs = isset(wpjobportal::$_data[0]) ? wpjobportal::$_data[0] : null;
    $wpjobportal_labelflag = true;
    $wpjobportal_labelinlisting = wpjobportal::$_configuration['labelinlisting'];
    if ($wpjobportal_labelinlisting != 1)
        $wpjobportal_labelflag = false;
    ?>
    <?php
    $wpjobportal_elegant_grid = $wpjobportal_jl_elegant && !empty($wpjobportal_jobs);
    // 2.9.4 (owner, 7 Dec 2026): Grid / List as the user last chose it (account, else this browser), else the Settings default.
    $wpjobportal_jl_view = $wpjobportal_elegant_grid ? WPJOBPORTALincluder::getJSModel('job')->getJobListView() : '';
    // Elegant: the filter bar is built first, so its Sort can sit in the heading row (board 1).
    $wpjobportal_jl_filters_html = null;
    $wpjobportal_jl_show_filters = false;
    if (in_array('joblistingenhancer', wpjobportal::$_active_addons)) {
        $wpjobportal_joblisting_ajax_filter_tags = wpjobportal::$_config->getConfigValue('joblisting_ajax_filter_tags');
        $wpjobportal_joblisting_ajax_show_sorting = wpjobportal::$_config->getConfigValue('joblisting_ajax_show_sorting');
        $wpjobportal_jl_show_filters = (!empty($wpjobportal_joblisting_ajax_filter_tags) || $wpjobportal_joblisting_ajax_show_sorting == 1);
    }
    if ($wpjobportal_elegant_grid && $wpjobportal_jl_show_filters) {
        wpjobportal::$_data['wpjp_sort_separate'] = true;
        ob_start();
        WPJOBPORTALincluder::getTemplate('/frontend/filters', array('module_name'=>'joblistingenhancer'));
        $wpjobportal_jl_filters_html = ob_get_clean();
    }
    ?>
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <div class="wjportal-page-header">
            <?php if ($wpjobportal_elegant_grid) { ?><div class="wjportal-page-header-cnt"><?php } ?>
            <?php
                // 2.9.3 (owner, 7 Dec 2026): "Search Results" after a search or when a saved search is opened; "Newest Jobs" otherwise.
                // 2.9.4 (owner A, 7 Dec 2026): "‹ Dashboard" above the heading for signed-in job seekers and employers, as on
                // their other pages. Visitors and shortcode pages have no dashboard to go back to, so they get none.
                $wpjobportal_jl_user = WPJOBPORTALincluder::getObjectClass('user');
                // 2.9.4 §12.173 (owner B, 8 Dec 2026), Standard: a saved search opened from Saved Searches is headed by its own
                // name, goes back to Saved Searches and shows "N jobs" under the heading. Other searches keep "Search Results".
                $wpjobportal_jl_ss_name = '';
                if (!empty(wpjobportal::$_data['savedsearchid']) && !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1) {
                    $wpjobportal_jl_ss_name = (string) wpjobportal::$_db->get_var(wpjobportal::$_db->prepare(
                        "SELECT searchname FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobsearches` WHERE id = %d AND uid = %d",
                        (int) wpjobportal::$_data['savedsearchid'], (int) $wpjobportal_jl_user->uid()
                    ));
                }
                $wpjobportal_jl_title = ($wpjobportal_jl_ss_name !== '') ? 'jobsavedsearch' : ((!empty(wpjobportal::$_data['savedsearchid']) || WPJOBPORTALincluder::getJSModel('jobsearch')->isJobSearchInRequest()) ? 'jobsearchresults' : 'newestjob');
                // 2.9.4 (owner, 9 Dec 2026): the trail's last step uses the same words as the heading below (Newest Jobs / Search Results / saved search name).
                $wpjobportal_jl_leaf_text = ($wpjobportal_jl_ss_name !== '') ? $wpjobportal_jl_ss_name : (($wpjobportal_jl_title === 'jobsearchresults') ? __('Search Results', 'wp-job-portal') : __('Newest Jobs', 'wp-job-portal'));
                $wpjobportal_jl_leaf = function ($wpjobportal_crumbs) use ($wpjobportal_jl_leaf_text) {
                    if (is_array($wpjobportal_crumbs) && !empty($wpjobportal_crumbs)) {
                        $wpjobportal_crumbs[count($wpjobportal_crumbs) - 1]['text'] = $wpjobportal_jl_leaf_text;
                    }
                    return $wpjobportal_crumbs;
                };
                add_filter('wpjobportal_breadcrumbs', $wpjobportal_jl_leaf, 20);
                if ($wpjobportal_jl_user->isjobseeker() || $wpjobportal_jl_user->isemployer()) {
                    if ($wpjobportal_jl_ss_name !== '') {
                        WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back', 'wpjobportal_back_url' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobsearch', 'wpjobportallt' => 'jobsavesearch', 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid())), 'wpjobportal_back_label' => __('Saved Searches', 'wp-job-portal')));
                    } else {
                        WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back'));
                    }
                }
                $wpjobportal_jl_pt_ok = WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'job', 'wpjobportal_layout' => $wpjobportal_jl_title, 'wpjobportal_ss_name' => $wpjobportal_jl_ss_name ));
                remove_filter('wpjobportal_breadcrumbs', $wpjobportal_jl_leaf, 20);
                if (!$wpjobportal_jl_pt_ok) {
                    return;
                }
                if ($wpjobportal_jl_ss_name !== '') {
                    $wpjobportal_jl_ss_total = isset(wpjobportal::$_data['total']) ? (int) wpjobportal::$_data['total'] : (isset($wpjobportal_jobs) && is_array($wpjobportal_jobs) ? count($wpjobportal_jobs) : 0);
                    /* translators: %s: number of jobs */
                    WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'sub', 'wpjobportal_sub' => sprintf(_n('%s job', '%s jobs', $wpjobportal_jl_ss_total, 'wp-job-portal'), number_format_i18n($wpjobportal_jl_ss_total))));
                }
            ?>
            <?php if ($wpjobportal_elegant_grid) {
                $wpjobportal_jobs_total = isset(wpjobportal::$_data['total']) ? (int) wpjobportal::$_data['total'] : count($wpjobportal_jobs); ?>
                <p class="wjportal-jobs-count"><?php echo esc_html(sprintf(_n('%s job found', '%s jobs found', $wpjobportal_jobs_total, 'wp-job-portal'), number_format_i18n($wpjobportal_jobs_total))); ?></p>
                </div>
                <div class="wjportal-header-actions wjportal-jobs-header-actions">
                    <?php
                    if (!empty(wpjobportal::$_data['wpjp_sort_html'])) {
                        echo wpjobportal::$_data['wpjp_sort_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped in joblistingenhancer/filters.php
                    }
                    ?>
                    <div class="wjportal-view-toggle" role="group" aria-label="<?php echo esc_attr(__('View', 'wp-job-portal')); ?>">
                        <button type="button" class="wjportal-view-toggle-btn<?php echo $wpjobportal_jl_view === 'grid' ? ' is-active' : ''; ?>" data-wpjp-view="grid" aria-pressed="<?php echo $wpjobportal_jl_view === 'grid' ? 'true' : 'false'; ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect></svg>
                            <span><?php echo esc_html(__('Grid', 'wp-job-portal')); ?></span>
                        </button>
                        <button type="button" class="wjportal-view-toggle-btn<?php echo $wpjobportal_jl_view === 'list' ? ' is-active' : ''; ?>" data-wpjp-view="list" aria-pressed="<?php echo $wpjobportal_jl_view === 'list' ? 'true' : 'false'; ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13"></path><circle cx="4" cy="6" r="1"></circle><circle cx="4" cy="12" r="1"></circle><circle cx="4" cy="18" r="1"></circle></svg>
                            <span><?php echo esc_html(__('List', 'wp-job-portal')); ?></span>
                        </button>
                    </div>
                </div>
            <?php } ?>
        </div>
        <div class="wjportal-newest-jobs">
            <?php if ($wpjobportal_elegant_grid) { ?><div class="wjportal-joblist-search-card"><?php } ?>
            <?php
            $wpjobportal_job_list_ai_filter = wpjobportal::$_config->getConfigValue('job_list_ai_filter');
            $wpjobportal_ai_extra_cls = "";
            if($wpjobportal_job_list_ai_filter != 0){ // show job filter without ai
                $wpjobportal_ai_extra_cls = "wjportal-filter-aisearch-main-wrp";
            }
            $wpjobportal_show_job_listing_top_filter = wpjobportal::$_config->getConfigValue('show_job_listing_top_filter');
            if($wpjobportal_show_job_listing_top_filter == 1){
                if(empty(wpjobportal::$_data['shortcode_option_hide_filter'])){ ?>
                    <div class="wjportal-filter-search-main-wrp  <?php echo esc_attr($wpjobportal_ai_extra_cls);?>">
                        <form class="wjportal-form-wrp" id="job_form" method="post" action="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs'))); ?>">
                            <?php
                                if($wpjobportal_job_list_ai_filter == 0){ // show job filter without ai
                                    WPJOBPORTALincluder::getTemplate('job/views/frontend/filter',array('wpjobportal_layout' => 'newestjobsfilter'));
                                }else{
                                    WPJOBPORTALincluder::getTemplate('job/views/frontend/filter',array('wpjobportal_layout' => 'aijobfilter'));
                                }
                            ?>
                        </form>
                    </div>
                <?php }
            }

            /*
             * Keep this search.
             *
             * Only offered once a search has actually been run - saving an
             * untouched form would store nothing and replay as nothing - and
             * only to a signed-in job seeker, because a saved search has to
             * belong to somebody. A guest sees nothing rather than a button
             * that sends them to a login screen and loses their search.
             */
            $wpjobportal_show_save_search = wpjobportal::$_config->getConfigValue('search_job_showsave');
            if ($wpjobportal_show_save_search == 1
                && WPJOBPORTALincluder::getObjectClass('user')->isjobseeker()
                && empty(wpjobportal::$_data['savedsearchid'])
                && WPJOBPORTALincluder::getJSModel('jobsearch')->isJobSearchInRequest()) { // 2.9.4 (owner): only on a list this search really filtered (the cookie alone showed it on plain Newest Jobs) ?>
                <?php
                // 2.9.4 Elegant (owner A, 7 Dec 2026): the same box as the employer's Resume Search results (header + one row).
                $wpjobportal_ss_eleg = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
                ?>
                <div class="wjportal-save-search-form-wrp<?php echo $wpjobportal_ss_eleg ? ' wjportal-save-search-eleg' : ''; ?>">
                    <?php if ($wpjobportal_ss_eleg) { ?>
                    <div class="wjportal-ssave-head"><span class="wjportal-ssave-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z"></path></svg></span><span class="wjportal-ssave-titles"><span class="wjportal-ssave-title"><?php echo esc_html__('Save This Search', 'wp-job-portal'); ?></span><span class="wjportal-ssave-help"><?php echo esc_html__('Give it a name to run it again from Saved Searches.', 'wp-job-portal'); ?></span></span></div>
                    <?php } ?>
                    <form class="wjportal-save-search-form" id="job_form_search" method="post" action="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'jobsearch', 'task' => 'saveJobSearch', 'action' => 'wpjobportaltask', 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid()))); ?>">
                        <label class="wjportal-save-search-label" for="searchname"><?php echo esc_html(__('Search Name', 'wp-job-portal')); ?>*</label>
                        <?php
                        echo wp_kses(WPJOBPORTALformfield::text('searchname', '', array('class' => 'inputbox wjportal-save-search-input-field', 'data-validation' => 'required')), WPJOBPORTAL_ALLOWED_TAGS);
                        echo wp_kses(WPJOBPORTALformfield::submitbutton('save', __('Save Search', 'wp-job-portal'), array('class' => 'button wjportal-save-search-btn')), WPJOBPORTAL_ALLOWED_TAGS);
                        echo wp_kses(WPJOBPORTALformfield::hidden('form_request', 'wpjobportal'), WPJOBPORTAL_ALLOWED_TAGS);
                        echo wp_kses(WPJOBPORTALformfield::hidden('_wpnonce', wp_create_nonce('wpjobportal_job_search_nonce')), WPJOBPORTAL_ALLOWED_TAGS);
                        ?>
                    </form>
                </div>
            <?php }

            if ($wpjobportal_jl_filters_html !== null) {
                echo $wpjobportal_jl_filters_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the add-on template's own escaped output, buffered above
            } elseif(in_array('joblistingenhancer', wpjobportal::$_active_addons)){ // make sure addon exsists
                if($wpjobportal_jl_show_filters){ // makeing sure some section will be visisble
                    WPJOBPORTALincluder::getTemplate('/frontend/filters', array('module_name'=>'joblistingenhancer'));
                }
            }
            if ($wpjobportal_elegant_grid) { ?></div><?php } // .wjportal-joblist-search-card
            ?>

            <?php
            // 2.9.3 Elegant design: Grid / List view toggle (the mockup's board 1); the buttons and the
            // job count are in the heading row above. 2.9.4: default and remembered choice decided on the server (getJobListView).
            if ($wpjobportal_elegant_grid) {
                wp_register_script('wpjobportal-view-toggle', '', array(), WPJOBPORTAL_VERSION, true);
                wp_enqueue_script('wpjobportal-view-toggle');
                wp_add_inline_script('wpjobportal-view-toggle', '(function(){
                    var wrap = document.querySelector(".wjportal-jobs-list-wrapper");
                    var btns = document.querySelectorAll(".wjportal-view-toggle-btn");
                    if (!wrap || !btns.length) { return; }
                    var ajax = ' . wp_json_encode(is_user_logged_in() ? array('url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('wpjobportal_job_list_view')) : null) . ';
                    function setView(v) {
                        wrap.classList.toggle("wjportal-view-grid", v === "grid");
                        wrap.classList.toggle("wjportal-view-list", v !== "grid");
                        for (var i = 0; i < btns.length; i++) {
                            var on = btns[i].getAttribute("data-wpjp-view") === v;
                            btns[i].classList.toggle("is-active", on);
                            btns[i].setAttribute("aria-pressed", on ? "true" : "false");
                        }
                    }
                    // The page is drawn in the saved view by the server; a click changes it and remembers it:
                    // in this browser (a cookie, a year) and, when signed in, on the account.
                    for (var j = 0; j < btns.length; j++) {
                        btns[j].addEventListener("click", function () {
                            var v = this.getAttribute("data-wpjp-view") === "grid" ? "grid" : "list";
                            setView(v);
                            document.cookie = "wpjp_job_view=" + v + "; path=/; max-age=31536000; SameSite=Lax";
                            if (ajax && window.fetch) {
                                var body = new URLSearchParams();
                                body.append("action", "wpjobportal_job_list_view");
                                body.append("nonce", ajax.nonce);
                                body.append("view", v);
                                fetch(ajax.url, { method: "POST", credentials: "same-origin", body: body }).catch(function () {});
                            }
                        });
                    }
                })();');
            } ?>
            <?php // 2.9.3 Standard design: the popup's keyboard behaviour is in includes/js/wpjobportal-std-popup.js (all pages). ?>
            <div class="wjportal-jobs-list-wrapper<?php echo $wpjobportal_elegant_grid ? ' wjportal-view-' . esc_attr($wpjobportal_jl_view) : ''; ?>">
                <?php
                    if (!empty($wpjobportal_jobs)) {
                        foreach ($wpjobportal_jobs AS $wpjobportal_job) {
                            WPJOBPORTALincluder::getTemplate('job/views/frontend/joblist', array(
                                'wpjobportal_job' => $wpjobportal_job,
                                'wpjobportal_labelflag' => $wpjobportal_labelflag,
                                'wpjobportal_control' => 'newestjobs'
                            ));
                        }

                        if(empty(wpjobportal::$_data['shortcode_option_no_of_jobs'])){ // if no_of_jobs is set in shortcode dont show pagiantion
                            if (wpjobportal::$_data[1]) {
                                WPJOBPORTALincluder::getTemplate('templates/pagination',array(
                                    'pagination' => wpjobportal::$_data[1],
                                    'wpjobportal_module' => 'job'
                                ));
                            }
                        }
                    } else {
                        $wpjobportal_msg = esc_html(__('No Records Found','wp-job-portal'));
                        WPJOBPORTALlayout::getNoRecordFound($wpjobportal_msg);
                    }
                ?>
            </div>
            <div id="wjportal-popup-background"></div>
            <div id="wjportal-listpopup" class="wjportal-popup-wrp wjportal-job-by-catg-popup">
                <div class="wjportal-popup-cnt">
                    <?php if ($wpjobportal_jl_elegant) { ?>
                    <img id="wjportal-popup-close-btn" alt="<?php echo esc_attr__('Close', 'wp-job-portal'); ?>" src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/popup-close.png">
                    <?php } else {
                        // 2.9.3 Standard design: a real button, so the keyboard can reach it (Escape closes too, below).
                        ?>
                    <button type="button" id="wjportal-popup-close-btn" class="wjportal-popup-close" aria-label="<?php echo esc_attr__('Close', 'wp-job-portal'); ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg></button>
                    <?php } ?>
                    <div class="wjportal-popup-title">
                        <span class="wjportal-popup-title2"></span>
                    </div>
                    <div class="wjportal-popup-contentarea"></div>
                </div>
            </div>
        </div>
    </div>
</div>
