<?php
    if (!defined('ABSPATH'))
        die('Restricted Access');
    wp_enqueue_script('jquery-ui-datepicker');
    $wpjobportal_protocol = is_ssl() ? "https://" : "http://";
    
    wp_enqueue_style('wp-jquery-ui-dialog');
    wp_enqueue_style('jquery-ui-css', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/jquery-ui-smoothness.css', array(), wpjobportal_asset_version('includes/css/jquery-ui-smoothness.css'));

    $wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
    if ($wpjobportal_dateformat == 'm/d/Y' || $wpjobportal_dateformat == 'd/m/y' || $wpjobportal_dateformat == 'm/d/y' || $wpjobportal_dateformat == 'd/m/Y') {
        $wpjobportal_dash = '/';
    } else {
        $wpjobportal_dash = '-';
    }
    $wpjobportal_firstdash = wpjobportalphplib::wpJP_strpos($wpjobportal_dateformat, $wpjobportal_dash, 0);
    $wpjobportal_firstvalue = wpjobportalphplib::wpJP_substr($wpjobportal_dateformat, 0, $wpjobportal_firstdash);
    $wpjobportal_firstdash = $wpjobportal_firstdash + 1;
    $wpjobportal_seconddash = wpjobportalphplib::wpJP_strpos($wpjobportal_dateformat, $wpjobportal_dash, $wpjobportal_firstdash);
    $wpjobportal_secondvalue = wpjobportalphplib::wpJP_substr($wpjobportal_dateformat, $wpjobportal_firstdash, $wpjobportal_seconddash - $wpjobportal_firstdash);
    $wpjobportal_seconddash = $wpjobportal_seconddash + 1;
    $wpjobportal_thirdvalue = wpjobportalphplib::wpJP_substr($wpjobportal_dateformat, $wpjobportal_seconddash, wpjobportalphplib::wpJP_strlen($wpjobportal_dateformat) - $wpjobportal_seconddash);
    $wpjobportal_js_dateformat = '%' . $wpjobportal_firstvalue . $wpjobportal_dash . '%' . $wpjobportal_secondvalue . $wpjobportal_dash . '%' . $wpjobportal_thirdvalue;
    $wpjobportal_js_scriptdateformat = $wpjobportal_firstvalue . $wpjobportal_dash . $wpjobportal_secondvalue . $wpjobportal_dash . $wpjobportal_thirdvalue;
    $wpjobportal_js_scriptdateformat = wpjobportalphplib::wpJP_str_replace('Y', 'yy', $wpjobportal_js_scriptdateformat);

    wp_register_script( 'wpjobportal-inline-handle', '', array(), WPJOBPORTAL_VERSION, false );
    wp_enqueue_script( 'wpjobportal-inline-handle' );

    $wpjobportal_inline_js_script = "
        function makeExpiry() {
            //start Approval queue jquery
            jQuery('.goldnew').hover(function () {
                jQuery(this).find('.goldnew-onhover').show();
            }, function () {
                jQuery(this).find('span.goldnew-onhover').fadeOut('slow');
            });
            jQuery('.featurednew').hover(function () {
                jQuery(this).find('span.featurednew-onhover').show();
            }, function () {
                jQuery(this).find('.featurednew-onhover').fadeOut('slow');
            });
            //end approval queue jquery
        }

        function selectPackage(packageid){
            jQuery('#package-div-'+packageid).addClass('pkg-selected');
            jQuery('#wpjobportal_packageid').val(packageid);
            jQuery('#upakid').val(packageid);
            jQuery('#pkg-disabled-btn').removeAttr('disabled');
            jQuery('.pkg-item').removeClass('pkg-selected');
            jQuery('#package-div-'+packageid).addClass('pkg-selected');
            jQuery('.proceed-without-paying').removeClass('disabled-btn');
            if (jQuery('#package-div-'+packageid).hasClass('pkg-selected')) {
                jQuery('.proceed-without-paying').addClass('disabled-btn');
            }
        }

        jQuery(document).ready(function () {
            jQuery('div#full_background,img#popup_cross').click(function () {
                closePopup();
            });
            makeExpiry();
            jQuery('.custom_date').datepicker({dateFormat: '". esc_js($wpjobportal_js_scriptdateformat)."'});
            jQuery('div.wpjobportal-jobs-list').each(function () {
                jQuery('div#' + this.id).hover(function () {
                    jQuery('div#' + this.id + ' div span.selector').show();
                }, function () {
                    if (jQuery('div#' + this.id + ' div span.selector input:checked').length > 0) {
                        jQuery('div#' + this.id + ' div span.selector').show();
                    } else {
                        jQuery('div#' + this.id + ' div span.selector').hide();
                    }
                });
            });
            jQuery('span#showhidefilter').click(function (e) {
                e.preventDefault();
                var img2 = '". esc_url(WPJOBPORTAL_PLUGIN_URL) . "includes/images/filter-up.png';
                var img1 = '". esc_url(WPJOBPORTAL_PLUGIN_URL) . "includes/images/filter-down.png';
                if (jQuery('.default-hidden').is(':visible')) {
                    jQuery(this).find('img').attr('src', img1);
                } else {
                    jQuery(this).find('img').attr('src', img2);
                }
                jQuery('.default-hidden').toggle();
                var height = jQuery(this).height();
                var imgheight = jQuery(this).find('img').height();
                var currenttop = (height - imgheight) / 2;
                jQuery(this).find('img').css('top', currenttop);
            });
        });

        function highlight(id) {
            if (jQuery('div#job_' + id + ' div span input:checked').length > 0) {
                showBorder(id);
            } else {
                hideBorder(id);
            }
        }
        function showBorder(id) {
            jQuery('div#job_' + id).addClass('blue');
        }
        function hideBorder(id) {
            jQuery('div#job_' + id).removeClass('blue');
        }
        function highlightAll() {
            if (jQuery('span.selector input').is(':checked') == false) {
                jQuery('span.selector').css('display', 'none');
                jQuery('div.wpjobportal-jobs-list').removeClass('blue');
            }
            if (jQuery('span.selector input').is(':checked') == true) {
                jQuery('span.selector').css('display', 'block');
                jQuery('div.wpjobportal-jobs-list').addClass('blue');
            }
        }

        function addBadgeToObject(cid, specialtype, expiry) {
            // The rebuilt list has no old badge/button markup to patch: reload so the Featured tag, the menu and the counts show at once.
            window.location.reload();
            return;
            var html = '';
            html = '<span class=\"featurednew wpjobportal-featured-tag-icon-wrp\" data-id=\"' + cid + '\">';
            html += '<span id=\"badge_featured\" class=\"wpjobportal-featured-tag-icon\">". esc_html(__('Featured', 'wp-job-portal'))."<i class=\"fa fa-star\"></i></span>';
            html += '<span class=\"featurednew-onhover wpjobportal-featured-hover-wrp\" id=\"gold' + cid + '\" style=\"display: none;\">';
            html += \"". esc_html(__('Expiry Date', 'wp-job-portal'))." : \" + expiry;
            html += '</span>';
            html += '</span>';
            jQuery('div#job_' + cid).find('div#item-data div.wpjobportal-jobs-list-top-wrp').append(html);
            changeButton(cid,specialtype);
        }

        function showHideThings(listid, specialtype, status) {
            if (specialtype == 'featured') {
                if (status == 1) {
                    jQuery('div#for_ajax_only_' + listid + ' ' + 'a#js_feature').show();
                    jQuery('div#for_ajax_only_' + listid + ' ' + 'a#js_feature_not').hide();
                    jQuery('#job_' + listid + ' ' + '#badge_featured').show();
                } else {
                    jQuery('div#for_ajax_only_' + listid + ' ' + 'a#js_feature').hide();
                    jQuery('div#for_ajax_only_' + listid + ' ' + 'a#js_feature_not').show();
                    jQuery('#job_' + listid + ' ' + '#badge_featured').hide();
                }
            }
        }

        function copyJob(jobsid) {
            var ajaxurl = \"". esc_url_raw(admin_url('admin-ajax.php')) ."\";
            if (jobsid) {
                jQuery('#js_ajax_pleasewait').show();
            }
            jQuery.post(ajaxurl, {action: 'wpjobportal_ajax', wpjobportalme: 'job', task: 'makeJobCopyAjax', jobid: jobsid, '_wpnonce':'". esc_attr(wp_create_nonce("make-job-copy-ajax"))."'}, function (data) {
                if (data) {
                    jQuery('#js_ajax_pleasewait').hide();
                    if (data == 'copied') {
                        jQuery('p#js_jobcopid').slideDown();
                        setTimeout(function () {
                            location.reload();
                        }, 700);
                    }
                }
            });
        }

        function resetFrom() {
            document.getElementById('location').value = '';
            document.getElementById('searchtitle').value = '';
            document.getElementById('searchcompany').value = '';
            document.getElementById('searchjobcategory').value = '';
            document.getElementById('searchjobtype').value = '';
            document.getElementById('status').value = '';
            document.getElementById('datestart').value = '';
            document.getElementById('dateend').value = '';
            //jQuery('#gold1').prop('checked', false);
            jQuery('#featured1').prop('checked', false);
            document.getElementById('wpjobportalform').submit();
        }

        function changeButton(cid, specialtype) {
            var non = jQuery('#featuredwpnonce').val();
            var html = '<a href=\"admin.php?page=wpjobportal_featuredjob&task=removefeaturedjob&action=wpjobportaltask&wpjobportal-cb[]=' + cid + '&_wpnonce='+non+'\" class=\"wpjobportal-jobs-act-btn\" title=\"". esc_html(__('Remove Featured', 'wp-job-portal'))."\">". esc_html(__('Remove Featured', 'wp-job-portal'))."</a>';
            jQuery('a.' + specialtype + '_' + cid).replaceWith(html);
        }
    ";
    wp_add_inline_script( 'wpjobportal-inline-handle', $wpjobportal_inline_js_script );
?>
<?php
/*
 * Jobs › All jobs (2026-11 redesign, "Design 1"). The script block above is
 * the 2.7 list's, unchanged: the Feature and Copy add-on actions in each row
 * still rely on it. Styles: includes/css/wpjobportal-admin-list.css (Jobs list section); behaviour
 * (menus, selection, bulk bar, preview panel, delete dialog):
 * includes/js/wpjobportal-admin-jobs.js.
 */
WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => 'job'));
wp_enqueue_script('wpjobportal-admin-jobs', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/wpjobportal-admin-jobs.js', array('jquery'), wpjobportal_asset_version('includes/js/wpjobportal-admin-jobs.js'), true);

$wpjobportal_list = wpjobportal::$_data['joblist'];
$wpjobportal_f = $wpjobportal_list['filter'];
$wpjobportal_counts = $wpjobportal_list['counts'];
$wpjobportal_opts = $wpjobportal_list['options'];
$wpjobportal_pipelines = $wpjobportal_list['pipelines'];
$wpjobportal_page_slug = 'wpjobportal_job';
$wpjobportal_link = function ($args = array()) use ($wpjobportal_page_slug, $wpjobportal_f) {
    $wpjobportal_current = $wpjobportal_f;
    if ($wpjobportal_current['view'] === 'all') {
        $wpjobportal_current['view'] = '';
    }
    if ($wpjobportal_current['sort'] === 'posted|-1') {
        $wpjobportal_current['sort'] = '';
    }
    return WPJOBPORTAL_Admin_List_UI::url($wpjobportal_page_slug, $wpjobportal_current, $args);
};
$wpjobportal_here = $wpjobportal_link(array('pagenum' => WPJOBPORTALpagination::$_currentpage > 1 ? WPJOBPORTALpagination::$_currentpage : null));
$wpjobportal_has_featured = in_array('featuredjob', wpjobportal::$_active_addons, true);
$wpjobportal_has_enhancer = in_array('joblistingenhancer', wpjobportal::$_active_addons, true);
$wpjobportal_new_days = $wpjobportal_has_enhancer ? (int) wpjobportal::$_config->getConfigValue('job_new_badge_days') : 0;
$wpjobportal_date_format = get_option('date_format');
$wpjobportal_date = function ($wpjobportal_value) use ($wpjobportal_date_format) {
    return date_i18n($wpjobportal_date_format, strtotime((string) $wpjobportal_value));
};
$wpjobportal_more_on = (int) (bool) $wpjobportal_f['company'] + (int) ($wpjobportal_f['stat'] !== '') + (int) ($wpjobportal_f['from'] !== '' || $wpjobportal_f['to'] !== '') + (int) ($wpjobportal_f['featured'] !== '');
$wpjobportal_any_filter = ($wpjobportal_f['q'] !== '' || $wpjobportal_f['cat'] || $wpjobportal_f['type'] || $wpjobportal_f['loc'] || $wpjobportal_more_on || $wpjobportal_f['view'] !== 'all');
$wpjobportal_job_nonce = wp_create_nonce('wpjobportal_job_nonce');
$wpjobportal_tabs = array(
    'all' => __('All', 'wp-job-portal'),
    'open' => __('Accepting Applicants', 'wp-job-portal'),
    'waiting' => __('Waiting for Approval', 'wp-job-portal'),
    'closing' => __('Closing in 7 Days', 'wp-job-portal'),
    'closed' => __('Closed', 'wp-job-portal'),
    'expired' => __('Expired', 'wp-job-portal'),
);
$wpjobportal_sorts = array(
    'posted|-1' => __('Newest First', 'wp-job-portal'),
    'posted|1' => __('Oldest First', 'wp-job-portal'),
    'exp|1' => __('Expiring Soonest', 'wp-job-portal'),
    'exp|-1' => __('Expiring Latest', 'wp-job-portal'),
    'apps|-1' => __('Most Applications', 'wp-job-portal'),
    'apps|1' => __('Fewest Applications', 'wp-job-portal'),
    'title|1' => __('Title A–Z', 'wp-job-portal'),
    'title|-1' => __('Title Z–A', 'wp-job-portal'),
    'company|1' => __('Company A–Z', 'wp-job-portal'),
    'company|-1' => __('Company Z–A', 'wp-job-portal'),
    'cat|1' => __('Category A–Z', 'wp-job-portal'),
    'cat|-1' => __('Category Z–A', 'wp-job-portal'),
    'loc|1' => __('Location A–Z', 'wp-job-portal'),
    'loc|-1' => __('Location Z–A', 'wp-job-portal'),
    'type|1' => __('Job Type A–Z', 'wp-job-portal'),
    'type|-1' => __('Job Type Z–A', 'wp-job-portal'),
    'stat|1' => __('Approval Status', 'wp-job-portal'),
);
$wpjobportal_sort_label = isset($wpjobportal_sorts[$wpjobportal_f['sort']]) ? $wpjobportal_sorts[$wpjobportal_f['sort']] : $wpjobportal_sorts['posted|-1'];
$wpjobportal_task_url = function ($task, $args) use ($wpjobportal_job_nonce, $wpjobportal_here) {
    return add_query_arg(array_map('rawurlencode', array_merge(array('page' => 'wpjobportal_job', 'action' => 'wpjobportaltask', 'task' => $task, '_wpnonce' => $wpjobportal_job_nonce, 'returnto' => $wpjobportal_here), $args)), admin_url('admin.php'));
};
$wpjobportal_icon = function ($wpjobportal_path, $wpjobportal_size = 16, $wpjobportal_width = 2) {
    return '<svg width="' . (int) $wpjobportal_size . '" height="' . (int) $wpjobportal_size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . esc_attr($wpjobportal_width) . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr($wpjobportal_path) . '"/></svg>';
};
$wpjobportal_icon_kses = array('svg' => array('width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true), 'path' => array('d' => true));
$wpjobportal_chevron = $wpjobportal_icon('M6 9l6 6 6-6', 14);
$wpjobportal_modes = array(1 => __('On-site', 'wp-job-portal'), 2 => __('Hybrid', 'wp-job-portal'), 3 => __('Remote', 'wp-job-portal'));
$wpjobportal_wpdir = wp_upload_dir();
$wpjobportal_data_dir = WPJOBPORTALincluder::getJSModel('configuration')->getConfigurationByConfigName('data_directory');
$wpjobportal_add_url = admin_url('admin.php?page=wpjobportal_job&wpjobportallt=formjob');
$wpjobportal_import_url = admin_url('admin.php?page=wpjobportal_thirdpartyimport');
?>
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <div id="wpjobportaladmin-leftmenu">
        <?php WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <div class="wjpl wjjl">
            <?php WPJOBPORTAL_Admin_List_UI::top_bar(array(array('label' => __('Jobs', 'wp-job-portal')))); ?>

            <div class="wjjl-head">
                <div class="wjjl-head-text">
                    <h1 class="wjjl-h1"><?php echo esc_html__('Jobs', 'wp-job-portal'); ?></h1>
                    <p class="wjjl-summary"><?php
                    if ((int) $wpjobportal_counts['all'] === 0) {
                        echo esc_html__('No jobs posted yet', 'wp-job-portal');
                    } else {
                        $wpjobportal_summary = array(
                            /* translators: %s: number of jobs */
                            sprintf(_n('%s job', '%s jobs', $wpjobportal_counts['all'], 'wp-job-portal'), number_format_i18n($wpjobportal_counts['all'])),
                            /* translators: %s: number of jobs accepting applicants */
                            sprintf(__('%s accepting applicants', 'wp-job-portal'), number_format_i18n($wpjobportal_counts['open'])),
                            /* translators: %s: number of applications nobody has opened */
                            sprintf(_n('%s application not opened yet', '%s applications not opened yet', $wpjobportal_list['notopened'], 'wp-job-portal'), number_format_i18n($wpjobportal_list['notopened'])),
                        );
                        echo esc_html(implode('  ·  ', $wpjobportal_summary));
                    }
                    ?></p>
                    <?php // 2.9.5: Google for Jobs cannot read any job while WordPress asks search engines to stay away. ?>
                    <?php if ((int) $wpjobportal_counts['all'] > 0 && '0' === (string) get_option('blog_public') && current_user_can('manage_options')) : ?>
                        <p class="wjjl-summary wjjl-warn"><?php echo esc_html__('Search engines are blocked in Settings > Reading, so Google for Jobs cannot see any job.', 'wp-job-portal'); ?> <a href="<?php echo esc_url(admin_url('options-reading.php')); ?>"><?php echo esc_html__('Change it', 'wp-job-portal'); ?></a></p>
                    <?php endif; ?>
                </div>
                <div class="wjjl-head-acts">
                    <div class="wjjl-dd">
                        <button type="button" class="wjjl-iconbtn wjjl-bordered" data-wjjl-toggle aria-expanded="false" aria-haspopup="true" aria-label="<?php echo esc_attr__('Job settings and tools', 'wp-job-portal'); ?>" title="<?php echo esc_attr__('Job settings and tools', 'wp-job-portal'); ?>"><?php echo wp_kses($wpjobportal_icon('M5 12h.01M12 12h.01M19 12h.01', 18, 3), $wpjobportal_icon_kses); ?></button>
                        <div class="wjjl-menu wjjl-menu-right" role="menu" hidden>
                            <?php
                            $wpjobportal_head_links = array(
                                __('Job Form Fields', 'wp-job-portal') => admin_url('admin.php?page=wpjobportal_fieldordering&ff=2'),
                                __('Job Search Fields', 'wp-job-portal') => admin_url('admin.php?page=wpjobportal_fieldordering&wpjobportallt=searchfields&ff=2'),
                                __('Apply Settings', 'wp-job-portal') => admin_url('admin.php?page=wpjobportal_configuration&wpjobportallt=configurations&wpjpconfigid=job_apply'),
                                __('Approval Queue', 'wp-job-portal') => admin_url('admin.php?page=wpjobportal_job&wpjobportallt=jobqueue'),
                                __('Import Jobs', 'wp-job-portal') => $wpjobportal_import_url,
                            );
                            foreach ($wpjobportal_head_links as $wpjobportal_label => $wpjobportal_url) : ?>
                                <a role="menuitem" href="<?php echo esc_url($wpjobportal_url); ?>"><?php echo esc_html($wpjobportal_label); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <a class="wjjl-btn wjjl-btn-add" href="<?php echo esc_url($wpjobportal_add_url); ?>"><?php echo wp_kses($wpjobportal_icon('M12 5v14M5 12h14', 16, 2.4), $wpjobportal_icon_kses); ?><?php echo esc_html__('Add New Job', 'wp-job-portal'); ?></a>
                </div>
            </div>

            <div id="js_ajax_pleasewait" style="display:none;"><img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/spinning-wheel.gif" alt=""/></div>
            <p id="js_jobcopid" class="wjjl-flash" style="display:none;"><?php echo esc_html__('Job Copied Successfully', 'wp-job-portal'); ?></p>

            <section class="wjjl-card" aria-label="<?php echo esc_attr__('Jobs', 'wp-job-portal'); ?>">
                <nav class="wjjl-tabs" aria-label="<?php echo esc_attr__('Job status', 'wp-job-portal'); ?>">
                    <?php foreach ($wpjobportal_tabs as $wpjobportal_key => $wpjobportal_label) :
                        $wpjobportal_on = $wpjobportal_f['view'] === $wpjobportal_key;
                        $wpjobportal_n = isset($wpjobportal_counts[$wpjobportal_key]) ? (int) $wpjobportal_counts[$wpjobportal_key] : 0; ?>
                        <a class="wjjl-tab<?php echo $wpjobportal_on ? ' wjjl-on' : ''; ?>" href="<?php echo esc_url($wpjobportal_link(array('view' => $wpjobportal_key === 'all' ? null : $wpjobportal_key, 'pagenum' => null))); ?>"<?php echo $wpjobportal_on ? ' aria-current="page"' : ''; ?>><?php echo esc_html($wpjobportal_label); ?><span class="wjjl-count<?php echo $wpjobportal_n ? '' : ' wjjl-zero'; ?>"><?php echo esc_html(number_format_i18n($wpjobportal_n)); ?></span></a>
                    <?php endforeach; ?>
                    <span class="wjjl-grow"></span>
                    <?php $wpjobportal_attn_on = $wpjobportal_f['view'] === 'attention'; ?>
                    <?php // 2026-11-23 C5: no warning chip when nothing needs attention (still shown while its view is open, to switch it off). ?>
                    <?php if ($wpjobportal_attn_on || (int) $wpjobportal_counts['attention'] > 0) : ?>
                    <a class="wjjl-attn<?php echo $wpjobportal_attn_on ? ' wjjl-on' : ''; ?>" href="<?php echo esc_url($wpjobportal_link(array('view' => $wpjobportal_attn_on ? null : 'attention', 'pagenum' => null))); ?>"<?php echo $wpjobportal_attn_on ? ' aria-current="page"' : ''; ?> title="<?php echo esc_attr__('Accepting applicants for 7 days or more, and nobody has applied', 'wp-job-portal'); ?>">
                        <?php echo wp_kses($wpjobportal_icon('M12 3l10 18H2zM12 10v4M12 17.5h.01', 15), $wpjobportal_icon_kses); ?>
                        <?php echo esc_html__('Needs Attention', 'wp-job-portal'); ?><span class="wjjl-attn-n"><?php echo esc_html(number_format_i18n((int) $wpjobportal_counts['attention'])); ?></span>
                    </a>
                    <?php endif; ?>
                </nav>

                <form id="wjjl-filters" class="wjjl-filters" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
                    <input type="hidden" name="page" value="wpjobportal_job">
                    <?php if ($wpjobportal_f['view'] !== 'all') : ?><input type="hidden" name="view" value="<?php echo esc_attr($wpjobportal_f['view']); ?>"><?php endif; ?>
                    <?php if ($wpjobportal_f['sort'] !== 'posted|-1') : ?><input type="hidden" name="sort" value="<?php echo esc_attr($wpjobportal_f['sort']); ?>"><?php endif; ?>
                    <div class="wjjl-bar">
                        <label class="wjjl-search">
                            <?php echo wp_kses($wpjobportal_icon('M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-3.5-3.5', 16), $wpjobportal_icon_kses); ?>
                            <span class="screen-reader-text"><?php echo esc_html__('Search jobs', 'wp-job-portal'); ?></span>
                            <input type="search" name="q" value="<?php echo esc_attr($wpjobportal_f['q']); ?>" placeholder="<?php echo esc_attr__('Search title, company, category or location', 'wp-job-portal'); ?>">
                        </label>
                        <button type="submit" class="wjpl-btn wjpl-btn-sec wjpl-search-go"><?php echo esc_html__('Search', 'wp-job-portal'); ?></button>
                        <span class="wjjl-select<?php echo $wpjobportal_f['cat'] ? ' wjjl-on' : ''; ?>">
                            <select name="cat" data-wjjl-autosubmit aria-label="<?php echo esc_attr__('Category', 'wp-job-portal'); ?>">
                                <option value=""><?php echo esc_html__('Category', 'wp-job-portal'); ?></option>
                                <?php foreach ($wpjobportal_opts['categories'] as $wpjobportal_o) : ?>
                                    <option value="<?php echo esc_attr($wpjobportal_o->id); ?>"<?php selected((int) $wpjobportal_f['cat'], (int) $wpjobportal_o->id); ?>><?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_o->title)); ?></option>
                                <?php endforeach; ?>
                            </select><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                        </span>
                        <span class="wjjl-select<?php echo $wpjobportal_f['type'] ? ' wjjl-on' : ''; ?>">
                            <select name="type" data-wjjl-autosubmit aria-label="<?php echo esc_attr__('Job Type', 'wp-job-portal'); ?>">
                                <option value=""><?php echo esc_html__('Job Type', 'wp-job-portal'); ?></option>
                                <?php foreach ($wpjobportal_opts['types'] as $wpjobportal_o) : ?>
                                    <option value="<?php echo esc_attr($wpjobportal_o->id); ?>"<?php selected((int) $wpjobportal_f['type'], (int) $wpjobportal_o->id); ?>><?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_o->title)); ?></option>
                                <?php endforeach; ?>
                            </select><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                        </span>
                        <span class="wjjl-select<?php echo $wpjobportal_f['loc'] ? ' wjjl-on' : ''; ?>">
                            <select name="loc" data-wjjl-autosubmit aria-label="<?php echo esc_attr__('Location', 'wp-job-portal'); ?>">
                                <option value=""><?php echo esc_html__('Location', 'wp-job-portal'); ?></option>
                                <?php foreach ($wpjobportal_opts['locations'] as $wpjobportal_o) : ?>
                                    <option value="<?php echo esc_attr($wpjobportal_o->id); ?>"<?php selected((int) $wpjobportal_f['loc'], (int) $wpjobportal_o->id); ?>><?php echo esc_html($wpjobportal_o->name); ?></option>
                                <?php endforeach; ?>
                            </select><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                        </span>
                        <button type="button" class="wjjl-chipbtn<?php echo $wpjobportal_more_on ? ' wjjl-on' : ''; ?>" data-wjjl-more aria-expanded="<?php echo $wpjobportal_more_on ? 'true' : 'false'; ?>" aria-controls="wjjl-more">
                            <?php echo wp_kses($wpjobportal_icon('M4 5h16l-6 8v6l-4-2v-4z', 15), $wpjobportal_icon_kses); ?><?php echo esc_html__('More Filters', 'wp-job-portal'); ?>
                            <?php if ($wpjobportal_more_on) : ?><span class="wjjl-n"><?php echo esc_html(number_format_i18n($wpjobportal_more_on)); ?></span><?php endif; ?>
                        </button>
                        <?php if ($wpjobportal_any_filter) : ?>
                            <a class="wjjl-textbtn" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_job')); ?>"><?php echo esc_html__('Reset', 'wp-job-portal'); ?></a>
                        <?php endif; ?>
                        <span class="wjjl-grow"></span>
                        <div class="wjjl-dd">
                            <button type="button" class="wjjl-chipbtn" data-wjjl-toggle aria-expanded="false" aria-haspopup="true">
                                <?php echo wp_kses($wpjobportal_icon('M7 4v16M3 16l4 4 4-4M17 20V4M13 8l4-4 4 4', 15), $wpjobportal_icon_kses); ?>
                                <span class="screen-reader-text"><?php echo esc_html__('Sort:', 'wp-job-portal'); ?> </span><?php echo esc_html($wpjobportal_sort_label); ?>
                            </button>
                            <div class="wjjl-menu wjjl-menu-right wjjl-menu-sort" role="menu" hidden>
                                <?php foreach ($wpjobportal_sorts as $wpjobportal_key => $wpjobportal_label) :
                                    $wpjobportal_on = $wpjobportal_f['sort'] === $wpjobportal_key; ?>
                                    <a role="menuitemradio" aria-checked="<?php echo $wpjobportal_on ? 'true' : 'false'; ?>" class="<?php echo $wpjobportal_on ? 'wjjl-on' : ''; ?>" href="<?php echo esc_url($wpjobportal_link(array('sort' => $wpjobportal_key === 'posted|-1' ? null : $wpjobportal_key, 'pagenum' => null))); ?>"><?php echo esc_html($wpjobportal_label); ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div id="wjjl-more" class="wjjl-more"<?php echo $wpjobportal_more_on ? '' : ' hidden'; ?>>
                        <span class="wjjl-select wjjl-pill<?php echo $wpjobportal_f['company'] ? ' wjjl-on' : ''; ?>">
                            <select name="company" data-wjjl-autosubmit aria-label="<?php echo esc_attr__('Company', 'wp-job-portal'); ?>">
                                <option value=""><?php echo esc_html__('Company', 'wp-job-portal'); ?></option>
                                <?php foreach ($wpjobportal_opts['companies'] as $wpjobportal_o) : ?>
                                    <option value="<?php echo esc_attr($wpjobportal_o->id); ?>"<?php selected((int) $wpjobportal_f['company'], (int) $wpjobportal_o->id); ?>><?php echo esc_html($wpjobportal_o->name); ?></option>
                                <?php endforeach; ?>
                            </select><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                        </span>
                        <span class="wjjl-select wjjl-pill<?php echo $wpjobportal_f['stat'] !== '' ? ' wjjl-on' : ''; ?>">
                            <select name="stat" data-wjjl-autosubmit aria-label="<?php echo esc_attr__('Approval Status', 'wp-job-portal'); ?>">
                                <option value=""><?php echo esc_html__('Approval Status', 'wp-job-portal'); ?></option>
                                <?php foreach (array('1' => __('Approved', 'wp-job-portal'), '0' => __('Waiting for Approval', 'wp-job-portal'), '-1' => __('Rejected', 'wp-job-portal'), '3' => __('Pending Payment', 'wp-job-portal')) as $wpjobportal_v => $wpjobportal_l) : ?>
                                    <option value="<?php echo esc_attr($wpjobportal_v); ?>"<?php selected($wpjobportal_f['stat'], (string) $wpjobportal_v); ?>><?php echo esc_html($wpjobportal_l); ?></option>
                                <?php endforeach; ?>
                            </select><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                        </span>
                        <div class="wjjl-dd">
                            <?php $wpjobportal_dates_on = ($wpjobportal_f['from'] !== '' || $wpjobportal_f['to'] !== ''); ?>
                            <button type="button" class="wjjl-chipbtn wjjl-pill<?php echo $wpjobportal_dates_on ? ' wjjl-on' : ''; ?>" data-wjjl-toggle aria-expanded="false" aria-haspopup="true">
                                <?php
                                if ($wpjobportal_dates_on) {
                                    /* translators: 1: from date, 2: to date */
                                    echo esc_html(sprintf(__('Posted %1$s – %2$s', 'wp-job-portal'), $wpjobportal_f['from'] !== '' ? $wpjobportal_date($wpjobportal_f['from']) : '…', $wpjobportal_f['to'] !== '' ? $wpjobportal_date($wpjobportal_f['to']) : '…'));
                                } else {
                                    echo esc_html__('Posted Between', 'wp-job-portal');
                                }
                                ?><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                            </button>
                            <div class="wjjl-menu wjjl-pop" hidden>
                                <label><?php echo esc_html__('From', 'wp-job-portal'); ?><input class="wjjl-input" type="date" name="from" value="<?php echo esc_attr($wpjobportal_f['from']); ?>"></label>
                                <label><?php echo esc_html__('To', 'wp-job-portal'); ?><input class="wjjl-input" type="date" name="to" value="<?php echo esc_attr($wpjobportal_f['to']); ?>"></label>
                                <button type="submit" class="wjjl-btn wjjl-btn-pri"><?php echo esc_html__('Apply', 'wp-job-portal'); ?></button>
                            </div>
                        </div>
                        <?php if ($wpjobportal_has_featured) : ?>
                            <label class="wjjl-chipbtn wjjl-pill wjjl-check<?php echo $wpjobportal_f['featured'] === '1' ? ' wjjl-on' : ''; ?>"><input type="checkbox" name="featured" value="1" data-wjjl-autosubmit<?php checked($wpjobportal_f['featured'], '1'); ?>><?php echo esc_html__('Featured Jobs Only', 'wp-job-portal'); ?></label>
                        <?php endif; ?>
                    </div>
                </form>

                <form class="wjjl-bulkform" id="wpjobportal-list-form" method="post" action="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_job')); ?>" data-delete-confirm="<?php echo esc_attr__('Are you sure to delete', 'wp-job-portal') . ' ?'; ?>">
                    <input type="hidden" name="form_request" value="wpjobportal">
                    <input type="hidden" name="task" value="bulkjobs">
                    <input type="hidden" name="bulkop" value="">
                    <input type="hidden" name="deleteall" value="0">
                    <input type="hidden" name="returnto" value="<?php echo esc_attr($wpjobportal_here); ?>">
                    <input type="hidden" name="_wpnonce" value="<?php echo esc_attr($wpjobportal_job_nonce); ?>">
                    <?php // Read by the Feature add-on's popup, as on the 2.7 list. ?>
                    <?php echo wp_kses(WPJOBPORTALformfield::hidden('featuredwpnonce', esc_html(wp_create_nonce('delete-featured-job'))), WPJOBPORTAL_ALLOWED_TAGS); ?>
                    <?php echo wp_kses(WPJOBPORTALformfield::hidden('upakid', ''), WPJOBPORTAL_ALLOWED_TAGS); ?>
                    <?php echo wp_kses(WPJOBPORTALformfield::hidden('package', 'featuredjob'), WPJOBPORTAL_ALLOWED_TAGS); ?>

                    <?php if (!empty($wpjobportal_list['rows'])) : ?>
                    <div class="wjjl-scroll">
                        <table class="wjjl-table wjjl-table-main">
                            <thead><tr>
                                <th scope="col" class="wjjl-c-cb"><input class="wjjl-cb" type="checkbox" data-wjjl-all aria-label="<?php echo esc_attr__('Select all jobs', 'wp-job-portal'); ?>"></th>
                                <th scope="col" class="wjjl-c-job"><?php echo esc_html__('Job', 'wp-job-portal'); ?></th>
                                <th scope="col" class="wjjl-c-pipe"><?php echo esc_html__('Pipeline', 'wp-job-portal'); ?></th>
                                <th scope="col" class="wjjl-c-sal"><?php echo esc_html__('Salary', 'wp-job-portal'); ?></th>
                                <th scope="col" class="wjjl-c-status"><?php echo esc_html__('Status', 'wp-job-portal'); ?></th>
                                <th scope="col" class="wjjl-c-exp"><?php echo esc_html__('Expires', 'wp-job-portal'); ?></th>
                                <th scope="col" class="wjjl-c-acts"><?php echo esc_html__('Actions', 'wp-job-portal'); ?></th>
                            </tr></thead>
                            <tbody>
                            <?php
                            $wpjobportal_previews = array();
                            $wpjobportal_job_model = WPJOBPORTALincluder::getJSModel('job');
                            foreach ($wpjobportal_list['rows'] as $wpjobportal_job) :
                                $wpjobportal_id = (int) $wpjobportal_job->id;
                                $wpjobportal_status = (int) $wpjobportal_job->status;
                                $wpjobportal_closed = in_array((int) $wpjobportal_job->jobstatus, $wpjobportal_list['closed_statuses'], true);
                                $wpjobportal_today = date_i18n('Y-m-d');
                                $wpjobportal_featured_on = (int) $wpjobportal_job->isfeaturedjob === 1 && date_i18n('Y-m-d', strtotime((string) $wpjobportal_job->endfeatureddate)) >= $wpjobportal_today;
                                $wpjobportal_feature_waiting = $wpjobportal_has_featured && (int) $wpjobportal_job->isfeaturedjob === 0;
                                $wpjobportal_not_started = date_i18n('Y-m-d', strtotime((string) $wpjobportal_job->startpublishing)) > $wpjobportal_today;
                                $wpjobportal_edit = admin_url('admin.php?page=wpjobportal_job&wpjobportallt=formjob&wpjobportalid=' . $wpjobportal_id);
                                $wpjobportal_apps_url = admin_url('admin.php?page=wpjobportal_jobapply&wpjobportallt=jobappliedresume&jobid=' . $wpjobportal_id);
                                $wpjobportal_view_url = (1 === $wpjobportal_status) ? wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'viewjob', 'wpjobportalid' => $wpjobportal_job->jobaliasid, 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid())) : '';
                                $wpjobportal_logo = '';
                                if (!empty($wpjobportal_job->logo)) {
                                    $wpjobportal_logo = $wpjobportal_wpdir['baseurl'] . '/' . $wpjobportal_data_dir . '/data/employer/comp_' . (int) $wpjobportal_job->companyid . '/logo/' . $wpjobportal_job->logo;
                                }
                                $wpjobportal_initials = strtoupper(implode('', array_map(function ($w) { return function_exists('mb_substr') ? mb_substr($w, 0, 1) : substr($w, 0, 1); }, array_slice(preg_split('/\s+/', trim((string) $wpjobportal_job->companyname), -1, PREG_SPLIT_NO_EMPTY), 0, 2))));
                                $wpjobportal_location = $wpjobportal_job->city !== '' ? WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($wpjobportal_job->city) : '';
                                $wpjobportal_salary = wpjobportal::$_common->getSalaryRangeView($wpjobportal_job->salarytype, $wpjobportal_job->salarymin, $wpjobportal_job->salarymax, $wpjobportal_job->currency);
                                $wpjobportal_per = (((int) $wpjobportal_job->salarytype === 2 || (int) $wpjobportal_job->salarytype === 3) && !empty($wpjobportal_job->salaryrangetype)) ? '/ ' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_job->salaryrangetype) : '';
                                $wpjobportal_days = (int) $wpjobportal_job->daysleft;
                                $wpjobportal_total_apps = (int) $wpjobportal_job->totalapps;
                                $wpjobportal_notopened = (int) $wpjobportal_job->notopened;
                                $wpjobportal_withdrawn = (int) $wpjobportal_job->withdrawn;
                                $wpjobportal_views = (int) $wpjobportal_job->hits;
                                $wpjobportal_openings = (int) $wpjobportal_job->noofjobs;
                                $wpjobportal_category = wpjobportal::wpjobportal_getVariableValue((string) $wpjobportal_job->cat_title);
                                $wpjobportal_jobtype = wpjobportal::wpjobportal_getVariableValue((string) $wpjobportal_job->jobtypetitle);
                                $wpjobportal_hiring = trim(wpjobportal::wpjobportal_getVariableValue((string) $wpjobportal_job->hiringstatus));
                                $wpjobportal_stages = isset($wpjobportal_pipelines[$wpjobportal_id]) ? $wpjobportal_pipelines[$wpjobportal_id] : array();
                                $wpjobportal_inbox = 0;
                                $wpjobportal_hired = 0;
                                foreach ($wpjobportal_stages as $wpjobportal_s) {
                                    if ($wpjobportal_s['slug'] === 'inbox') { $wpjobportal_inbox += (int) $wpjobportal_s['count']; }
                                    if ($wpjobportal_s['slug'] === 'hired') { $wpjobportal_hired += (int) $wpjobportal_s['count']; }
                                }
                                $wpjobportal_attention = (1 === $wpjobportal_status) && !$wpjobportal_closed && !(int) $wpjobportal_job->isexpired && !$wpjobportal_not_started && 0 === $wpjobportal_total_apps && (int) $wpjobportal_job->daysopen >= 7;

                                // Status: approval first, then the dates, then the hiring status.
                                if (0 === $wpjobportal_status) {
                                    /* translators: %s: date */
                                    $wpjobportal_pill = array('wait', __('Waiting for Approval', 'wp-job-portal'), sprintf(__('Posted %s', 'wp-job-portal'), $wpjobportal_date($wpjobportal_job->created)));
                                } elseif (-1 === $wpjobportal_status) {
                                    $wpjobportal_pill = array('bad', __('Rejected', 'wp-job-portal'), __('Not shown on the site', 'wp-job-portal'));
                                } elseif (3 === $wpjobportal_status) {
                                    $wpjobportal_pill = array('wait', __('Pending Payment', 'wp-job-portal'), __('Waiting for the employer to pay', 'wp-job-portal'));
                                } elseif ((int) $wpjobportal_job->isexpired) {
                                    $wpjobportal_pill = array('bad', __('Expired', 'wp-job-portal'), __('Not shown on the site', 'wp-job-portal'));
                                } elseif ($wpjobportal_not_started) {
                                    /* translators: %s: date */
                                    $wpjobportal_pill = array('wait', __('Not Published Yet', 'wp-job-portal'), sprintf(__('Starts %s', 'wp-job-portal'), $wpjobportal_date($wpjobportal_job->startpublishing)));
                                } elseif ($wpjobportal_closed) {
                                    $wpjobportal_pill = array('hold', $wpjobportal_hiring !== '' ? $wpjobportal_hiring : __('Closed', 'wp-job-portal'), __('Closed to new applicants', 'wp-job-portal'));
                                } else {
                                    $wpjobportal_pill = array('ok', $wpjobportal_hiring !== '' ? $wpjobportal_hiring : __('Open', 'wp-job-portal'), __('Accepting Applicants', 'wp-job-portal'));
                                }

                                // 2.9.5: the Google for Jobs check, for jobs that are on the site or on their way (not
                                // rejected, expired or closed). Nothing when Google has everything.
                                $wpjobportal_google = '';
                                $wpjobportal_google_out = false;
                                if (-1 !== $wpjobportal_status && !(int) $wpjobportal_job->isexpired && !$wpjobportal_closed) {
                                    $wpjobportal_google_check = $wpjobportal_job_model->getGoogleJobsCheck($wpjobportal_id);
                                    $wpjobportal_google = $wpjobportal_job_model->getGoogleJobsCheckText($wpjobportal_google_check);
                                    $wpjobportal_google_out = !empty($wpjobportal_google_check['required']);
                                }

                                // Badges next to the title.
                                $wpjobportal_badges = array();
                                if ($wpjobportal_has_enhancer && isset($wpjobportal_modes[(int) $wpjobportal_job->workplace_type])) {
                                    $wpjobportal_badges[] = array('mode', $wpjobportal_modes[(int) $wpjobportal_job->workplace_type], '');
                                }
                                if ($wpjobportal_featured_on) {
                                    /* translators: %s: date */
                                    $wpjobportal_badges[] = array('feat', __('Featured', 'wp-job-portal'), sprintf(__('Featured until %s', 'wp-job-portal'), $wpjobportal_date($wpjobportal_job->endfeatureddate)));
                                }
                                if ($wpjobportal_feature_waiting) {
                                    $wpjobportal_badges[] = array('wait', __('Featured Request Waiting', 'wp-job-portal'), '');
                                }
                                if ($wpjobportal_has_enhancer && !empty($wpjobportal_job->is_urgent)) {
                                    $wpjobportal_badges[] = array('urgent', __('Urgent', 'wp-job-portal'), '');
                                }
                                if ($wpjobportal_new_days > 0 && (current_time('timestamp') - strtotime((string) $wpjobportal_job->created)) <= $wpjobportal_new_days * DAY_IN_SECONDS) {
                                    $wpjobportal_badges[] = array('new', __('New', 'wp-job-portal'), '');
                                }
                                $wpjobportal_meta = array($wpjobportal_job->companyname, $wpjobportal_location !== '' ? $wpjobportal_location : null, $wpjobportal_category, $wpjobportal_jobtype);

                                // Expiry bar: how much of the publishing window is used.
                                $wpjobportal_window = max(1, (int) $wpjobportal_job->windowdays);
                                $wpjobportal_used = $wpjobportal_not_started ? 0 : max(0, min(100, (int) round(($wpjobportal_window - max(0, $wpjobportal_days)) / $wpjobportal_window * 100)));
                                if ($wpjobportal_days < 0) {
                                    /* translators: %s: number of days */
                                    $wpjobportal_left = sprintf(_n('Ended %s day ago', 'Ended %s days ago', -$wpjobportal_days, 'wp-job-portal'), number_format_i18n(-$wpjobportal_days));
                                } elseif (0 === $wpjobportal_days) {
                                    $wpjobportal_left = __('Ends today', 'wp-job-portal');
                                } else {
                                    /* translators: %s: number of days */
                                    $wpjobportal_left = sprintf(_n('%s day left', '%s days left', $wpjobportal_days, 'wp-job-portal'), number_format_i18n($wpjobportal_days));
                                }
                                $wpjobportal_soon = $wpjobportal_days >= 0 && $wpjobportal_days <= 7;

                                // Menu: the add-on actions draw themselves; the Feature add-on has nothing to offer
                                // while a featured request waits (the badge and Approve/Reject feature cover it).
                                ob_start();
                                if (!$wpjobportal_feature_waiting) {
                                    do_action('wpjobportal_addons_admin_feature_for_job', $wpjobportal_list['config'], $wpjobportal_job, !$wpjobportal_featured_on);
                                }
                                do_action('wpjobportal_addons_copyjob_credit_for_job', $wpjobportal_job);
                                $wpjobportal_addon_actions = trim(ob_get_clean());
                                /* translators: %s: number of applications */
                                $wpjobportal_apps_label = sprintf(__('Applications (%s)', 'wp-job-portal'), number_format_i18n($wpjobportal_total_apps));
                                ?>
                                <tr id="job_<?php echo esc_attr($wpjobportal_id); ?>" data-id="<?php echo esc_attr($wpjobportal_id); ?>">
                                    <td class="wjjl-c-cb"><input class="wjjl-cb" type="checkbox" name="wpjobportal-cb[]" value="<?php echo esc_attr($wpjobportal_id); ?>" data-wjjl-pick aria-label="<?php echo esc_attr(sprintf(/* translators: %s: job title */ __('Select %s', 'wp-job-portal'), $wpjobportal_job->title)); ?>"></td>
                                    <td class="wjjl-c-job">
                                        <div class="wjjl-job">
                                            <?php if ($wpjobportal_logo !== '') : ?>
                                                <img class="wjjl-logo" src="<?php echo esc_url($wpjobportal_logo); ?>" alt="" loading="lazy">
                                            <?php else : ?>
                                                <span class="wjjl-logo wjjl-logo-txt" aria-hidden="true"><?php echo esc_html($wpjobportal_initials !== '' ? $wpjobportal_initials : '—'); ?></span>
                                            <?php endif; ?>
                                            <div class="wjjl-job-body">
                                                <div class="wjjl-job-top">
                                                    <a class="wjjl-title" href="<?php echo esc_url($wpjobportal_edit); ?>" data-wjjl-preview="<?php echo esc_attr($wpjobportal_id); ?>"><?php echo esc_html($wpjobportal_job->title); ?></a>
                                                    <?php foreach ($wpjobportal_badges as $wpjobportal_b) : ?>
                                                        <span class="wjjl-badge wjjl-b-<?php echo esc_attr($wpjobportal_b[0]); ?>"<?php echo $wpjobportal_b[2] !== '' ? ' title="' . esc_attr($wpjobportal_b[2]) . '"' : ''; ?>><?php if ('feat' === $wpjobportal_b[0]) : ?><svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg><?php endif; ?><?php echo esc_html($wpjobportal_b[1]); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                                <div class="wjjl-meta">
                                                    <?php foreach ($wpjobportal_meta as $wpjobportal_i => $wpjobportal_m) : ?>
                                                        <?php if ($wpjobportal_i > 0) : ?><span class="wjjl-dot" aria-hidden="true">·</span><?php endif; ?>
                                                        <?php if (0 === $wpjobportal_i) : ?>
                                                            <a href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_company&wpjobportallt=formcompany&wpjobportalid=' . (int) $wpjobportal_job->companyid)); ?>"><?php echo esc_html($wpjobportal_m); ?></a>
                                                        <?php elseif (null === $wpjobportal_m) : ?>
                                                            <span class="wjjl-warn"><?php echo esc_html__('No location', 'wp-job-portal'); ?></span>
                                                        <?php else : ?>
                                                            <span><?php echo esc_html($wpjobportal_m); ?></span>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </div>
                                                <?php if ($wpjobportal_google !== '') : ?>
                                                    <div class="wjjl-signal<?php echo $wpjobportal_google_out ? ' wjjl-signal-warn' : ''; ?>"><?php if ($wpjobportal_google_out) { echo wp_kses($wpjobportal_icon('M12 8v5M12 16.5h.01M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z', 13), $wpjobportal_icon_kses); } ?><span><?php echo esc_html($wpjobportal_google); ?></span></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="wjjl-c-pipe" data-label="<?php echo esc_attr__('Pipeline', 'wp-job-portal'); ?>">
                                        <?php if ($wpjobportal_total_apps > 0) :
                                            $wpjobportal_parts = array();
                                            foreach ($wpjobportal_stages as $wpjobportal_s) {
                                                if ((int) $wpjobportal_s['count'] > 0) {
                                                    $wpjobportal_parts[] = $wpjobportal_s['label'] . ': ' . number_format_i18n($wpjobportal_s['count']);
                                                }
                                            }
                                            /* translators: %s: number of applications in the Inbox */
                                            $wpjobportal_bar_title = sprintf(__('%s in Inbox', 'wp-job-portal'), number_format_i18n($wpjobportal_inbox)) . ' — ' . implode(', ', $wpjobportal_parts); ?>
                                            <span class="wjjl-stagebar" role="img" aria-label="<?php echo esc_attr($wpjobportal_bar_title); ?>" title="<?php echo esc_attr($wpjobportal_bar_title); ?>">
                                                <?php foreach ($wpjobportal_stages as $wpjobportal_s) : if ((int) $wpjobportal_s['count'] < 1) { continue; } ?>
                                                    <span style="<?php echo esc_attr('flex-grow:' . (int) $wpjobportal_s['count'] . ';background-color:' . $wpjobportal_s['color']); ?>"></span>
                                                <?php endforeach; ?>
                                            </span>
                                            <div class="wjjl-pipe-line">
                                                <a href="<?php echo esc_url($wpjobportal_apps_url); ?>"><?php echo esc_html(sprintf(/* translators: %s: number of applicants */ _n('%s applicant', '%s applicants', $wpjobportal_total_apps, 'wp-job-portal'), number_format_i18n($wpjobportal_total_apps))); ?></a>
                                                <?php if ($wpjobportal_notopened > 0) : ?><span class="wjjl-unread"> · <?php echo esc_html(sprintf(/* translators: %s: number of applications not opened */ __('%s not opened', 'wp-job-portal'), number_format_i18n($wpjobportal_notopened))); ?></span><?php endif; ?>
                                            </div>
                                            <div class="wjjl-small"><?php
                                            if ($wpjobportal_views > 0) {
                                                /* translators: 1: number of views, 2: apply rate in percent */
                                                echo esc_html(sprintf(_n('%1$s view · %2$s%% apply rate', '%1$s views · %2$s%% apply rate', $wpjobportal_views, 'wp-job-portal'), number_format_i18n($wpjobportal_views), number_format_i18n(min(100, round($wpjobportal_total_apps / $wpjobportal_views * 100)))));
                                            } else {
                                                echo esc_html__('No views counted yet', 'wp-job-portal');
                                            }
                                            ?></div>
                                        <?php else : ?>
                                            <div class="wjjl-pipe-none"><?php
                                                echo esc_html($wpjobportal_withdrawn > 0 ? __('No active applicants', 'wp-job-portal') : __('No applicants yet', 'wp-job-portal'));
                                                if ($wpjobportal_views > 0) {
                                                    /* translators: %s: number of views */
                                                    echo esc_html('  ·  ' . sprintf(_n('%s view', '%s views', $wpjobportal_views, 'wp-job-portal'), number_format_i18n($wpjobportal_views)));
                                                }
                                            ?></div>
                                            <?php if ($wpjobportal_attention) : ?>
                                                <div class="wjjl-signal wjjl-signal-warn"><?php echo wp_kses($wpjobportal_icon('M12 8v5M12 16.5h.01M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z', 13), $wpjobportal_icon_kses); ?><?php echo esc_html(sprintf(/* translators: %s: number of days */ __('Open %s days, no applicants', 'wp-job-portal'), number_format_i18n((int) $wpjobportal_job->daysopen))); ?></div>
                                            <?php elseif ($wpjobportal_withdrawn > 0) : ?>
                                                <div class="wjjl-signal"><?php echo esc_html(sprintf(/* translators: %s: number of withdrawn applications */ __('%s withdrawn', 'wp-job-portal'), number_format_i18n($wpjobportal_withdrawn))); ?></div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="wjjl-c-sal" data-label="<?php echo esc_attr__('Salary', 'wp-job-portal'); ?>">
                                        <?php if ($wpjobportal_salary !== '') : ?>
                                            <div class="wjjl-strong"><?php echo esc_html($wpjobportal_salary); ?></div>
                                            <div class="wjjl-small"><?php echo esc_html($wpjobportal_per); ?><?php if ((int) $wpjobportal_job->hidesalaryrange === 1) : ?><?php echo $wpjobportal_per !== '' ? ' · ' : ''; ?><?php echo esc_html__('Hidden on the site', 'wp-job-portal'); ?><?php endif; ?></div>
                                        <?php else : ?>
                                            <span class="wjjl-muted"><?php echo esc_html__('Not set', 'wp-job-portal'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="wjjl-c-status" data-label="<?php echo esc_attr__('Status', 'wp-job-portal'); ?>">
                                        <span class="wjjl-pill wjjl-p-<?php echo esc_attr($wpjobportal_pill[0]); ?>"><span class="wjjl-pdot" aria-hidden="true"></span><?php echo esc_html($wpjobportal_pill[1]); ?></span>
                                        <div class="wjjl-small"><?php echo esc_html($wpjobportal_pill[2]); ?></div>
                                        <?php // 2026-11-23 C1: the date column, shown inside Status on 1252–1439px screens (CSS); hidden otherwise. ?>
                                        <div class="wjjl-exp-inline"><?php echo esc_html($wpjobportal_date($wpjobportal_job->stoppublishing) . ' · ' . $wpjobportal_left); ?></div>
                                        <?php if (0 === $wpjobportal_status) : ?>
                                            <a class="wjjl-approve" href="<?php echo esc_url($wpjobportal_task_url('approveQueueJob', array('id' => $wpjobportal_id))); ?>"><?php echo wp_kses($wpjobportal_icon('M5 12l5 5L20 7', 14, 2.4), $wpjobportal_icon_kses); ?><?php echo esc_html__('Approve', 'wp-job-portal'); ?></a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="wjjl-c-exp" data-label="<?php echo esc_attr__('Expires', 'wp-job-portal'); ?>">
                                        <div><?php echo esc_html($wpjobportal_date($wpjobportal_job->stoppublishing)); ?></div>
                                        <div class="wjjl-exp">
                                            <span class="wjjl-track" aria-hidden="true"><span class="<?php echo $wpjobportal_soon ? 'wjjl-soon' : ''; ?>" style="<?php echo esc_attr('width:' . $wpjobportal_used . '%'); ?>"></span></span>
                                            <span class="wjjl-small<?php echo $wpjobportal_soon ? ' wjjl-soon-txt' : ''; ?>"><?php echo esc_html($wpjobportal_left); ?></span>
                                        </div>
                                    </td>
                                    <td class="wjjl-c-acts">
                                        <div class="wjjl-acts">
                                            <a class="wjjl-iconbtn" href="<?php echo esc_url($wpjobportal_edit); ?>" title="<?php echo esc_attr__('Edit', 'wp-job-portal'); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: job title */ __('Edit %s', 'wp-job-portal'), $wpjobportal_job->title)); ?>"><?php echo wp_kses($wpjobportal_icon('M4 20h4L19 9l-4-4L4 16v4zM13.5 6.5l4 4', 16, 1.9), $wpjobportal_icon_kses); ?></a>
                                            <?php if ($wpjobportal_view_url !== '') : ?>
                                                <a class="wjjl-iconbtn" href="<?php echo esc_url($wpjobportal_view_url); ?>" target="_blank" rel="noopener" title="<?php echo esc_attr__('View on Site', 'wp-job-portal'); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: job title */ __('View %s on the site (opens in a new tab)', 'wp-job-portal'), $wpjobportal_job->title)); ?>"><?php echo wp_kses($wpjobportal_icon('M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5', 16, 1.9), $wpjobportal_icon_kses); ?></a>
                                            <?php else : ?>
                                                <span class="wjjl-iconbtn wjjl-off" title="<?php echo esc_attr__('Not shown on the site yet', 'wp-job-portal'); ?>" aria-hidden="true"><?php echo wp_kses($wpjobportal_icon('M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5', 16, 1.9), $wpjobportal_icon_kses); ?></span>
                                            <?php endif; ?>
                                            <div class="wjjl-dd">
                                                <button type="button" class="wjjl-iconbtn" data-wjjl-toggle aria-expanded="false" aria-haspopup="true" title="<?php echo esc_attr__('More', 'wp-job-portal'); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: job title */ __('More actions for %s', 'wp-job-portal'), $wpjobportal_job->title)); ?>"><?php echo wp_kses($wpjobportal_icon('M5 12h.01M12 12h.01M19 12h.01', 16, 3), $wpjobportal_icon_kses); ?></button>
                                                <div class="wjjl-menu wjjl-menu-right wjjl-rowmenu" role="menu" id="for_ajax_only_<?php echo esc_attr($wpjobportal_id); ?>" hidden>
                                                    <a role="menuitem" href="<?php echo esc_url($wpjobportal_apps_url); ?>"><?php echo esc_html($wpjobportal_apps_label); ?></a>
                                                    <?php if (0 === $wpjobportal_status) : ?>
                                                        <a role="menuitem" class="wjjl-danger" href="<?php echo esc_url($wpjobportal_task_url('rejectQueueJob', array('id' => $wpjobportal_id))); ?>"><?php echo esc_html__('Reject', 'wp-job-portal'); ?></a>
                                                    <?php endif; ?>
                                                    <?php if ($wpjobportal_feature_waiting) : ?>
                                                        <a role="menuitem" href="<?php echo esc_url($wpjobportal_task_url('approveQueueFeaturedJob', array('id' => $wpjobportal_id))); ?>"><?php echo esc_html__('Approve Feature', 'wp-job-portal'); ?></a>
                                                        <a role="menuitem" href="<?php echo esc_url($wpjobportal_task_url('rejectQueueFeaturedJob', array('id' => $wpjobportal_id))); ?>"><?php echo esc_html__('Reject Feature', 'wp-job-portal'); ?></a>
                                                    <?php endif; ?>
                                                    <?php if ($wpjobportal_closed) : ?>
                                                        <button type="button" role="menuitem" data-wjjl-op="reopen" data-id="<?php echo esc_attr($wpjobportal_id); ?>"><?php echo esc_html__('Reopen to Applicants', 'wp-job-portal'); ?></button>
                                                    <?php else : ?>
                                                        <button type="button" role="menuitem" data-wjjl-op="close" data-id="<?php echo esc_attr($wpjobportal_id); ?>"><?php echo esc_html__('Close to New Applicants', 'wp-job-portal'); ?></button>
                                                    <?php endif; ?>
                                                    <?php
                                                    if ($wpjobportal_addon_actions !== '') {
                                                        // Already escaped by the add-ons that print it (Feature, Copy job).
                                                        echo $wpjobportal_addon_actions; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                                    }
                                                    ?>
                                                    <span class="wjjl-sep" role="separator"></span>
                                                    <button type="button" role="menuitem" class="wjjl-danger" data-wjjl-op="delete" data-id="<?php echo esc_attr($wpjobportal_id); ?>"><?php echo esc_html__('Delete', 'wp-job-portal'); ?></button>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php
                                ob_start();
                                ?>
                                <template id="wjjl-pv-<?php echo esc_attr($wpjobportal_id); ?>">
                                    <div class="wjjl-pv-head">
                                        <?php if ($wpjobportal_logo !== '') : ?>
                                            <img class="wjjl-logo wjjl-logo-lg" src="<?php echo esc_url($wpjobportal_logo); ?>" alt="">
                                        <?php else : ?>
                                            <span class="wjjl-logo wjjl-logo-lg wjjl-logo-txt" aria-hidden="true"><?php echo esc_html($wpjobportal_initials !== '' ? $wpjobportal_initials : '—'); ?></span>
                                        <?php endif; ?>
                                        <div class="wjjl-pv-titles">
                                            <h2 class="wjjl-pv-title" id="wjjl-pv-title"><?php echo esc_html($wpjobportal_job->title); ?></h2>
                                            <div class="wjjl-pv-sub"><?php echo esc_html($wpjobportal_job->companyname . '  ·  ' . ($wpjobportal_location !== '' ? $wpjobportal_location : __('No location set', 'wp-job-portal'))); ?></div>
                                        </div>
                                        <button type="button" class="wjjl-iconbtn wjjl-pv-close" data-wjjl-close aria-label="<?php echo esc_attr__('Close preview', 'wp-job-portal'); ?>"><?php echo wp_kses($wpjobportal_icon('M6 6l12 12M18 6L6 18', 16, 2.2), $wpjobportal_icon_kses); ?></button>
                                    </div>
                                    <div class="wjjl-pv-badges">
                                        <span class="wjjl-pill wjjl-p-<?php echo esc_attr($wpjobportal_pill[0]); ?>"><span class="wjjl-pdot" aria-hidden="true"></span><?php echo esc_html($wpjobportal_pill[1]); ?></span>
                                        <?php foreach ($wpjobportal_badges as $wpjobportal_b) : ?>
                                            <span class="wjjl-badge wjjl-b-<?php echo esc_attr($wpjobportal_b[0]); ?>"><?php echo esc_html('feat' === $wpjobportal_b[0] ? $wpjobportal_b[2] : $wpjobportal_b[1]); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="wjjl-pv-btns">
                                        <a class="wjjl-btn wjjl-btn-pri" href="<?php echo esc_url($wpjobportal_edit); ?>"><?php echo esc_html__('Edit Job', 'wp-job-portal'); ?></a>
                                        <a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($wpjobportal_apps_url); ?>"><?php echo esc_html($wpjobportal_apps_label); ?></a>
                                        <?php if ($wpjobportal_view_url !== '') : ?>
                                            <a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($wpjobportal_view_url); ?>" target="_blank" rel="noopener"><?php echo esc_html__('View on Site', 'wp-job-portal'); ?><?php echo wp_kses($wpjobportal_icon('M14 4h6v6M20 4l-9 9', 14), $wpjobportal_icon_kses); ?></a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="wjjl-pv-sec">
                                        <h3><?php echo esc_html__('Hiring Progress', 'wp-job-portal'); ?></h3>
                                        <?php if ($wpjobportal_openings > 0) : ?>
                                            <div class="wjjl-small"><?php echo esc_html(sprintf(/* translators: 1: hired, 2: openings */ _n('%1$s of %2$s opening filled', '%1$s of %2$s openings filled', $wpjobportal_openings, 'wp-job-portal'), number_format_i18n($wpjobportal_hired), number_format_i18n($wpjobportal_openings))); ?></div>
                                            <span class="wjjl-track wjjl-track-wide" aria-hidden="true"><span class="wjjl-filled" style="<?php echo esc_attr('width:' . min(100, (int) round($wpjobportal_hired / $wpjobportal_openings * 100)) . '%'); ?>"></span></span>
                                        <?php else : ?>
                                            <div class="wjjl-small"><?php echo esc_html__('Number of openings not set', 'wp-job-portal'); ?></div>
                                        <?php endif; ?>
                                        <div class="wjjl-stages">
                                            <?php
                                            $wpjobportal_den = max(1, $wpjobportal_total_apps + $wpjobportal_withdrawn);
                                            $wpjobportal_rows_pv = $wpjobportal_stages;
                                            if ($wpjobportal_withdrawn > 0) {
                                                $wpjobportal_rows_pv[] = array('slug' => 'withdrawn', 'label' => __('Withdrawn', 'wp-job-portal'), 'color' => '#9ca3af', 'count' => $wpjobportal_withdrawn);
                                            }
                                            foreach ($wpjobportal_rows_pv as $wpjobportal_s) : ?>
                                                <div class="wjjl-stage">
                                                    <span class="wjjl-stage-name"><span class="wjjl-sq" style="<?php echo esc_attr('background-color:' . $wpjobportal_s['color']); ?>"></span><?php echo esc_html($wpjobportal_s['label']); ?></span>
                                                    <span class="wjjl-track wjjl-track-wide" aria-hidden="true"><span style="<?php echo esc_attr('width:' . (int) round($wpjobportal_s['count'] / $wpjobportal_den * 100) . '%;background-color:' . $wpjobportal_s['color']); ?>"></span></span>
                                                    <span class="wjjl-stage-n<?php echo (int) $wpjobportal_s['count'] ? '' : ' wjjl-muted'; ?>"><?php echo esc_html(number_format_i18n($wpjobportal_s['count'])); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="wjjl-pv-sec">
                                        <h3><?php echo esc_html__('Reach', 'wp-job-portal'); ?></h3>
                                        <div class="wjjl-stats">
                                            <div><b><?php echo esc_html(number_format_i18n($wpjobportal_views)); ?></b><span><?php echo esc_html__('Views', 'wp-job-portal'); ?></span></div>
                                            <div><b><?php echo esc_html(number_format_i18n($wpjobportal_total_apps)); ?></b><span><?php echo esc_html__('Applications', 'wp-job-portal'); ?></span></div>
                                            <div><b><?php echo esc_html(($wpjobportal_views > 0 && $wpjobportal_total_apps > 0) ? number_format_i18n(min(100, round($wpjobportal_total_apps / $wpjobportal_views * 100))) . '%' : '—'); ?></b><span><?php echo esc_html__('Apply Rate', 'wp-job-portal'); ?></span></div>
                                        </div>
                                    </div>
                                    <div class="wjjl-pv-sec wjjl-pv-grow">
                                        <h3><?php echo esc_html__('Details', 'wp-job-portal'); ?></h3>
                                        <dl class="wjjl-dl">
                                            <?php
                                            $wpjobportal_approval = array(1 => __('Approved', 'wp-job-portal'), 0 => __('Waiting for Approval', 'wp-job-portal'), -1 => __('Rejected', 'wp-job-portal'), 3 => __('Pending Payment', 'wp-job-portal'));
                                            $wpjobportal_details = array(
                                                __('Approval', 'wp-job-portal') => isset($wpjobportal_approval[$wpjobportal_status]) ? $wpjobportal_approval[$wpjobportal_status] : '—',
                                                __('Hiring Status', 'wp-job-portal') => $wpjobportal_hiring !== '' ? $wpjobportal_hiring : __('Not set', 'wp-job-portal'),
                                                __('Category', 'wp-job-portal') => $wpjobportal_category !== '' ? $wpjobportal_category : __('Not set', 'wp-job-portal'),
                                                __('Job Type', 'wp-job-portal') => $wpjobportal_jobtype !== '' ? $wpjobportal_jobtype : __('Not set', 'wp-job-portal'),
                                                __('Workplace', 'wp-job-portal') => isset($wpjobportal_modes[(int) $wpjobportal_job->workplace_type]) ? $wpjobportal_modes[(int) $wpjobportal_job->workplace_type] : __('Not set', 'wp-job-portal'),
                                                __('Location', 'wp-job-portal') => $wpjobportal_location !== '' ? $wpjobportal_location : __('Not set', 'wp-job-portal'),
                                                __('Salary', 'wp-job-portal') => $wpjobportal_salary !== '' ? trim($wpjobportal_salary . ' ' . $wpjobportal_per) : __('Not set', 'wp-job-portal'),
                                                __('Openings', 'wp-job-portal') => $wpjobportal_openings > 0 ? number_format_i18n($wpjobportal_openings) : __('Not set', 'wp-job-portal'),
                                                __('Posted', 'wp-job-portal') => $wpjobportal_date($wpjobportal_job->created),
                                                __('Starts', 'wp-job-portal') => $wpjobportal_date($wpjobportal_job->startpublishing),
                                                __('Expires', 'wp-job-portal') => $wpjobportal_date($wpjobportal_job->stoppublishing) . '  ·  ' . $wpjobportal_left,
                                            );
                                            foreach ($wpjobportal_details as $wpjobportal_k => $wpjobportal_v) : ?>
                                                <dt><?php echo esc_html($wpjobportal_k); ?></dt>
                                                <dd><?php echo esc_html($wpjobportal_v); ?></dd>
                                            <?php endforeach; ?>
                                        </dl>
                                    </div>
                                    <div class="wjjl-pv-foot">
                                        <?php if ($wpjobportal_closed) : ?>
                                            <button type="button" class="wjjl-btn wjjl-btn-soft" data-wjjl-op="reopen" data-id="<?php echo esc_attr($wpjobportal_id); ?>"><?php echo esc_html__('Reopen to Applicants', 'wp-job-portal'); ?></button>
                                        <?php else : ?>
                                            <button type="button" class="wjjl-btn wjjl-btn-soft" data-wjjl-op="close" data-id="<?php echo esc_attr($wpjobportal_id); ?>"><?php echo esc_html__('Close to New Applicants', 'wp-job-portal'); ?></button>
                                        <?php endif; ?>
                                        <button type="button" class="wjjl-btn wjjl-btn-softdanger" data-wjjl-op="delete" data-id="<?php echo esc_attr($wpjobportal_id); ?>"><?php echo esc_html__('Delete', 'wp-job-portal'); ?></button>
                                    </div>
                                </template>
                                <?php
                                $wpjobportal_previews[] = ob_get_clean();
                            endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    // Escaped above, while each template was drawn.
                    echo implode('', $wpjobportal_previews); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    ?>
                    <?php else : ?>
                        <div class="wjjl-empty">
                            <span class="wjjl-empty-icon" aria-hidden="true"><?php echo wp_kses($wpjobportal_icon('M3 8h18v12H3zM8 8V5a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v3M3 13h18', 24, 1.8), $wpjobportal_icon_kses); ?></span>
                            <?php $wpjobportal_empty_tab = WPJOBPORTAL_Admin_Jobs_List_UI::empty_tab_label($wpjobportal_tabs, $wpjobportal_counts, $wpjobportal_f['view']); ?>
                            <?php if ($wpjobportal_list['total'] > 0) : ?>
                                <h2><?php echo esc_html__('Nothing on This Page', 'wp-job-portal'); ?></h2>
                                <p><?php echo esc_html__('This list has fewer pages now.', 'wp-job-portal'); ?></p>
                                <div class="wjjl-empty-acts"><a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($wpjobportal_link(array('pagenum' => null))); ?>"><?php echo esc_html__('Go to the first page', 'wp-job-portal'); ?></a></div>
                            <?php elseif ((int) $wpjobportal_counts['all'] === 0) : ?>
                                <h2><?php echo esc_html__('No Jobs Yet', 'wp-job-portal'); ?></h2>
                                <p><?php echo esc_html__('Jobs you or your employers post appear here.', 'wp-job-portal'); ?></p>
                                <div class="wjjl-empty-acts">
                                    <a class="wjjl-btn wjjl-btn-add" href="<?php echo esc_url($wpjobportal_add_url); ?>"><?php echo esc_html__('Add New Job', 'wp-job-portal'); ?></a>
                                    <a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($wpjobportal_import_url); ?>"><?php echo esc_html__('Import Jobs', 'wp-job-portal'); ?></a>
                                </div>
                            <?php elseif ('' !== $wpjobportal_empty_tab) : ?>
                                <h2><?php echo esc_html(sprintf(/* translators: %s: status tab name, e.g. Waiting for Approval */ __('Nothing in %s', 'wp-job-portal'), '“' . $wpjobportal_empty_tab . '”')); ?></h2>
                                <p><?php echo esc_html__('This tab is empty right now.', 'wp-job-portal'); ?></p>
                                <div class="wjjl-empty-acts"><a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($wpjobportal_link(array('view' => null, 'pagenum' => null))); ?>"><?php echo esc_html__('Show All', 'wp-job-portal'); ?></a></div>
                            <?php else : ?>
                                <h2><?php echo esc_html__('No Jobs Match These Filters', 'wp-job-portal'); ?></h2>
                                <p><?php echo esc_html__('Try fewer words, or reset the filters.', 'wp-job-portal'); ?></p>
                                <div class="wjjl-empty-acts"><a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_job')); ?>"><?php echo esc_html__('Reset filters', 'wp-job-portal'); ?></a></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </form>

                <?php
                $wpjobportal_total = (int) $wpjobportal_list['total'];
                if ($wpjobportal_total > 0) :
                    $wpjobportal_limit = max(1, WPJOBPORTALpagination::getLimit());
                    $wpjobportal_current = max(1, (int) WPJOBPORTALpagination::$_currentpage);
                    $wpjobportal_pages = max(1, (int) ceil($wpjobportal_total / $wpjobportal_limit));
                    $wpjobportal_first = (($wpjobportal_current - 1) * $wpjobportal_limit) + 1;
                    $wpjobportal_last = min($wpjobportal_total, $wpjobportal_current * $wpjobportal_limit);
                    ?>
                    <div class="wjjl-foot">
                        <span><?php
                        if ($wpjobportal_first > $wpjobportal_total) {
                            /* translators: %s: total jobs */
                            echo esc_html(sprintf(_n('%s job', '%s jobs', $wpjobportal_total, 'wp-job-portal'), number_format_i18n($wpjobportal_total)));
                        } elseif ($wpjobportal_first === $wpjobportal_last) {
                            /* translators: 1: row shown, 2: total jobs */
                            echo wp_kses(sprintf(_n('Showing <b>%1$s</b> of %2$s job', 'Showing <b>%1$s</b> of %2$s jobs', $wpjobportal_total, 'wp-job-portal'), number_format_i18n($wpjobportal_first), number_format_i18n($wpjobportal_total)), array('b' => array()));
                        } else {
                            /* translators: 1: first row shown, 2: last row shown, 3: total jobs */
                            echo wp_kses(sprintf(__('Showing <b>%1$s–%2$s</b> of %3$s jobs', 'wp-job-portal'), number_format_i18n($wpjobportal_first), number_format_i18n($wpjobportal_last), number_format_i18n($wpjobportal_total)), array('b' => array()));
                        }
                        ?></span>
                        <div class="wjjl-pager">
                            <label class="wjjl-per"><?php echo esc_html__('Rows per Page', 'wp-job-portal'); ?>
                                <span class="wjjl-select wjjl-select-sm">
                                    <select name="per" form="wjjl-filters" data-wjjl-autosubmit>
                                        <?php foreach (array(10, 20, 50, 100) as $wpjobportal_n) : ?>
                                            <option value="<?php echo esc_attr($wpjobportal_n); ?>"<?php selected($wpjobportal_limit, $wpjobportal_n); ?>><?php echo esc_html(number_format_i18n($wpjobportal_n)); ?></option>
                                        <?php endforeach; ?>
                                    </select><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                                </span>
                            </label>
                            <?php if ($wpjobportal_pages > 1) : ?>
                                <nav class="wjjl-pages" aria-label="<?php echo esc_attr__('Pages', 'wp-job-portal'); ?>">
                                    <?php
                                    $wpjobportal_page_link = function ($page) use ($wpjobportal_link) {
                                        return $wpjobportal_link(array('pagenum' => $page > 1 ? $page : null));
                                    };
                                    if ($wpjobportal_current > 1) : ?>
                                        <a href="<?php echo esc_url($wpjobportal_page_link($wpjobportal_current - 1)); ?>" aria-label="<?php echo esc_attr__('Previous page', 'wp-job-portal'); ?>">‹</a>
                                    <?php else : ?><span class="wjjl-off" aria-hidden="true">‹</span><?php endif; ?>
                                    <?php
                                    for ($wpjobportal_p = 1; $wpjobportal_p <= $wpjobportal_pages; $wpjobportal_p++) {
                                        if ($wpjobportal_p !== 1 && $wpjobportal_p !== $wpjobportal_pages && abs($wpjobportal_p - $wpjobportal_current) > 1) {
                                            if (abs($wpjobportal_p - $wpjobportal_current) === 2) {
                                                echo '<span class="wjjl-gap" aria-hidden="true">…</span>';
                                            }
                                            continue;
                                        }
                                        if ($wpjobportal_p === $wpjobportal_current) {
                                            echo '<span class="wjjl-on" aria-current="page">' . esc_html(number_format_i18n($wpjobportal_p)) . '</span>';
                                        } else {
                                            echo '<a href="' . esc_url($wpjobportal_page_link($wpjobportal_p)) . '">' . esc_html(number_format_i18n($wpjobportal_p)) . '</a>';
                                        }
                                    }
                                    ?>
                                    <?php if ($wpjobportal_current < $wpjobportal_pages) : ?>
                                        <a href="<?php echo esc_url($wpjobportal_page_link($wpjobportal_current + 1)); ?>" aria-label="<?php echo esc_attr__('Next page', 'wp-job-portal'); ?>">›</a>
                                    <?php else : ?><span class="wjjl-off" aria-hidden="true">›</span><?php endif; ?>
                                </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <div class="wjjl-bulk" role="region" aria-label="<?php echo esc_attr__('Bulk actions', 'wp-job-portal'); ?>" hidden>
                <div class="wjjl-bulk-in">
                    <b><span class="wjjl-selcount">0</span> <?php echo esc_html__('selected', 'wp-job-portal'); ?></b>
                    <span class="wjjl-vsep" aria-hidden="true"></span>
                    <button type="button" data-wjjl-bulk="approve"><?php echo esc_html__('Approve', 'wp-job-portal'); ?></button>
                    <button type="button" data-wjjl-bulk="close"><?php echo esc_html__('Close to New Applicants', 'wp-job-portal'); ?></button>
                    <button type="button" data-wjjl-bulk="reopen"><?php echo esc_html__('Reopen', 'wp-job-portal'); ?></button>
                    <button type="button" class="wjjl-bulk-del" data-wjjl-bulk="delete"><?php echo esc_html__('Delete', 'wp-job-portal'); ?></button>
                    <span class="wjjl-vsep" aria-hidden="true"></span>
                    <button type="button" class="wjjl-bulk-clear" data-wjjl-clear><?php echo wp_kses($wpjobportal_icon('M6 6l12 12M18 6L6 18', 14, 2.2), $wpjobportal_icon_kses); ?><?php echo esc_html__('Clear Selection', 'wp-job-portal'); ?></button>
                </div>
            </div>

            <aside class="wjjl-pv" role="dialog" aria-modal="false" aria-labelledby="wjjl-pv-title" hidden>
                <div class="wjjl-pv-body"></div>
            </aside>

            <dialog id="wjjl-delete" class="wjjl-dialog" aria-labelledby="wjjl-delete-title">
                <h2 id="wjjl-delete-title"><?php echo esc_html__('Delete Jobs?', 'wp-job-portal'); ?></h2>
                <p><?php
                    /* translators: %s: number of selected jobs (filled in by script) */
                    echo wp_kses(sprintf(__('Selected: %s. Jobs that have applications are kept unless you also tick the box below.', 'wp-job-portal'), '<b class="wjjl-dlg-n">1</b>'), array('b' => array('class' => array())));
                ?></p>
                <label class="wjjl-dlg-check"><input type="checkbox" name="wjjl-deleteall" value="1"><?php echo esc_html__('Also delete everything about these jobs (applications and related records). This cannot be undone.', 'wp-job-portal'); ?></label>
                <div class="wjjl-dlg-acts">
                    <button type="button" class="wjjl-btn wjjl-btn-sec" data-wjjl-dlg-cancel><?php echo esc_html__('Cancel', 'wp-job-portal'); ?></button>
                    <button type="button" class="wjjl-btn wjjl-btn-danger" data-wjjl-dlg-ok><?php echo esc_html__('Delete', 'wp-job-portal'); ?></button>
                </div>
            </dialog>
        </div>
    </div>
</div>
