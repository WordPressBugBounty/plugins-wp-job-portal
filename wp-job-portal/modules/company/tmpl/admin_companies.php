<?php
    if (!defined('ABSPATH'))
        die('Restricted Access');
    wp_enqueue_script('jquery-ui-datepicker');
    $wpjobportal_protocol = is_ssl() ? "https://" : "http://";
    wp_enqueue_style('jquery-ui-css', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/jquery-ui-smoothness.css', array(), wpjobportal_asset_version('includes/css/jquery-ui-smoothness.css'));
    if(!WPJOBPORTALincluder::getTemplate('templates/admin/header',array('wpjobportal_module' => 'company'))){
        return;
    }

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
        jQuery(document).ready(function () {
            jQuery('a.sort-icon').click(function (e) {
                e.preventDefault();
                changeSortBy();
            });
            // featured tag
            jQuery('.featurednew').hover(function () {
                jQuery(this).find('span.featurednew-onhover').show();
            }, function () {
                jQuery(this).find('.featurednew-onhover').fadeOut('slow');
            });
            jQuery('.custom_date').datepicker({dateFormat: '". esc_js($wpjobportal_js_scriptdateformat)."'});
            jQuery('div.wpjobportal-company-list').each(function () {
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
            jQuery('div#full_background,img#popup_cross').click(function () {
                closePopup();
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

        function highlight(id) {
            if (jQuery('div#company_' + id + ' div span input:checked').length > 0) {
                showBorder(id);
            } else {
                hideBorder(id);
            }
        }
        function showBorder(id) {
            jQuery('div#company_' + id).addClass('blue');
        }
        function hideBorder(id) {
            jQuery('div#company_' + id).removeClass('blue');
        }
        function highlightAll() {
            if (jQuery('span.selector input').is(':checked') == false) {
                jQuery('span.selector').css('display', 'none');
                jQuery('div.wpjobportal-company-list').removeClass('blue');
            }
            if (jQuery('span.selector input').is(':checked') == true) {
                jQuery('span.selector').css('display', 'block');
                jQuery('div.wpjobportal-company-list').addClass('blue');
            }
        }

        function changeButton(cid, specialtype) {
            var non = jQuery('#featuredwpnonce').val();
            var html = '<a href=\"admin.php?page=wpjobportal_featuredcompany&task=removefeaturedcompany&action=wpjobportaltask&wpjobportal-cb[]=' + cid + '&_wpnonce='+non+'\" class=\"wpjobportal-company-act-btn\" title=\"". esc_html(__('Remove Featured', 'wp-job-portal'))."\">". esc_html(__('Remove Featured', 'wp-job-portal'))."</a>';
            jQuery('a.' + specialtype + '_' + cid).replaceWith(html);
        }

        function addBadgeToObject(cid, specialtype, expiry) {
            // The rebuilt list has no old badge/button markup to patch: reload so the Featured tag, the menu and the counts show at once.
            window.location.reload();
            return;
            var html = '';
            html = '<span class=\"featurednew wpjobportal-featured-tag-icon-wrp\" data-id=\"' + cid + '\">';
            html += '<span id=\"badge_featured\" class=\"wpjobportal-featured-tag-icon\">\"". esc_html(__('Featured', 'wp-job-portal'))."\"</span>';
            html += '<span class=\"featurednew-onhover wpjobportal-featured-hover-wrp\" id=\"gold' + cid + '\" style=\"display: none;\">';
            html += \"". esc_html(__('Expiry Date', 'wp-job-portal')).":\"  + expiry;
            html += '</span>';
            html += '</span>';
            jQuery('div#company_' + cid).find('div#item-data div.wpjobportal-company-list-top-wrp').append(html);
            changeButton(cid,specialtype);
        }

        function resetFrom() {
            document.getElementById('searchcompany').value = '';
            document.getElementById('status').value = '';
            document.getElementById('datestart').value = '';
            document.getElementById('dateend').value = '';
            if (jQuery('#featured1').prop('checked') == true) {
                jQuery('#featured1').prop('checked',false);
            }
            document.getElementById('wpjobportalform').submit();
        }

        function changeSortBy() {
            var value = jQuery('a.sort-icon').attr('data-sortby');
            var img = '';
            if (value == 1) {
                value = 2;
                img = jQuery('a.sort-icon').attr('data-image2');
            } else {
                img = jQuery('a.sort-icon').attr('data-image1');
                value = 1;
            }
            jQuery('img#sortingimage').attr('src', img);
            jQuery('input#sortby').val(value);
            jQuery('form#wpjobportalform').submit();
        }
        function changeCombo() {
            jQuery('input#sorton').val(jQuery('select#sorting').val());
            changeSortBy();
        }

    ";
    wp_add_inline_script( 'wpjobportal-inline-handle', $wpjobportal_inline_js_script );

    ?>
<?php
/*
 * Companies › All companies (2026-11 redesign, same design as the Jobs list:
 * tabs, filter bar, sort menu, Actions column, preview panel, bulk bar). The
 * script block above is the 2.7 list's, unchanged: the Feature add-on's row
 * action still relies on it. Styles: includes/css/wpjobportal-admin-list.css
 * (Jobs list section, .wjjl); behaviour: includes/js/wpjobportal-admin-jobs.js.
 */
WPJOBPORTAL_Admin_List_UI::enqueue();
WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => 'company'));
wp_enqueue_script('wpjobportal-admin-jobs', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/wpjobportal-admin-jobs.js', array('jquery'), wpjobportal_asset_version('includes/js/wpjobportal-admin-jobs.js'), true);

$wpjobportal_list = wpjobportal::$_data['companylist'];
$wpjobportal_f = $wpjobportal_list['filter'];
$wpjobportal_counts = $wpjobportal_list['counts'];
$wpjobportal_opts = $wpjobportal_list['options'];
$wpjobportal_link = function ($args = array()) use ($wpjobportal_f) {
    $wpjobportal_current = $wpjobportal_f;
    if ($wpjobportal_current['view'] === 'all') {
        $wpjobportal_current['view'] = '';
    }
    if ($wpjobportal_current['sort'] === 'name|1') {
        $wpjobportal_current['sort'] = '';
    }
    return WPJOBPORTAL_Admin_List_UI::url('wpjobportal_company', $wpjobportal_current, $args);
};
$wpjobportal_here = $wpjobportal_link(array('pagenum' => WPJOBPORTALpagination::$_currentpage > 1 ? WPJOBPORTALpagination::$_currentpage : null));
$wpjobportal_has_featured = in_array('featuredcompany', wpjobportal::$_active_addons, true);
$wpjobportal_has_departments = in_array('departments', wpjobportal::$_active_addons, true);
$wpjobportal_date_format = get_option('date_format');
$wpjobportal_date = function ($wpjobportal_value) use ($wpjobportal_date_format) {
    return date_i18n($wpjobportal_date_format, strtotime((string) $wpjobportal_value));
};
$wpjobportal_more_on = (int) (bool) $wpjobportal_f['owner'] + (int) ($wpjobportal_f['from'] !== '' || $wpjobportal_f['to'] !== '');
$wpjobportal_any_filter = ($wpjobportal_f['q'] !== '' || $wpjobportal_f['loc'] || $wpjobportal_more_on || $wpjobportal_f['view'] !== 'all');
$wpjobportal_nonce = wp_create_nonce('wpjobportal_company_nonce');
$wpjobportal_tabs = array(
    'all' => __('All', 'wp-job-portal'),
    'approved' => __('Approved', 'wp-job-portal'),
    'waiting' => __('Waiting for Approval', 'wp-job-portal'),
    'rejected' => __('Rejected', 'wp-job-portal'),
);
if ($wpjobportal_has_featured) {
    $wpjobportal_tabs['featured'] = __('Featured', 'wp-job-portal');
}
$wpjobportal_sorts = array(
    'name|1' => __('Name A–Z', 'wp-job-portal'),
    'name|-1' => __('Name Z–A', 'wp-job-portal'),
    'created|-1' => __('Newest First', 'wp-job-portal'),
    'created|1' => __('Oldest First', 'wp-job-portal'),
    'jobs|-1' => __('Most Jobs', 'wp-job-portal'),
    'jobs|1' => __('Fewest Jobs', 'wp-job-portal'),
    'loc|1' => __('Location A–Z', 'wp-job-portal'),
    'loc|-1' => __('Location Z–A', 'wp-job-portal'),
);
$wpjobportal_sort_label = isset($wpjobportal_sorts[$wpjobportal_f['sort']]) ? $wpjobportal_sorts[$wpjobportal_f['sort']] : $wpjobportal_sorts['name|1'];
$wpjobportal_task_url = function ($task, $args) use ($wpjobportal_nonce, $wpjobportal_here) {
    return add_query_arg(array_map('rawurlencode', array_merge(array('page' => 'wpjobportal_company', 'action' => 'wpjobportaltask', 'task' => $task, '_wpnonce' => $wpjobportal_nonce, 'returnto' => $wpjobportal_here), $args)), admin_url('admin.php'));
};
$wpjobportal_icon = function ($wpjobportal_path, $wpjobportal_size = 16, $wpjobportal_width = 2) {
    return '<svg width="' . (int) $wpjobportal_size . '" height="' . (int) $wpjobportal_size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . esc_attr($wpjobportal_width) . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr($wpjobportal_path) . '"/></svg>';
};
$wpjobportal_icon_kses = array('svg' => array('width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true), 'path' => array('d' => true));
$wpjobportal_chevron = $wpjobportal_icon('M6 9l6 6 6-6', 14);
$wpjobportal_wpdir = wp_upload_dir();
$wpjobportal_data_dir = WPJOBPORTALincluder::getJSModel('configuration')->getConfigurationByConfigName('data_directory');
$wpjobportal_add_url = admin_url('admin.php?page=wpjobportal_company&wpjobportallt=formcompany');
$wpjobportal_import_url = admin_url('admin.php?page=wpjobportal_thirdpartyimport');
$wpjobportal_head_links = array(
    __('Company Form Fields', 'wp-job-portal') => admin_url('admin.php?page=wpjobportal_fieldordering&ff=1'),
);
if ($wpjobportal_has_departments) {
    $wpjobportal_head_links[__('Departments', 'wp-job-portal')] = admin_url('admin.php?page=wpjobportal_departments');
}
$wpjobportal_head_links[__('Approval Queue', 'wp-job-portal')] = admin_url('admin.php?page=wpjobportal_company&wpjobportallt=companiesqueue');
$wpjobportal_head_links[__('Import Companies', 'wp-job-portal')] = $wpjobportal_import_url;
$wpjobportal_approval = array(1 => __('Approved', 'wp-job-portal'), 0 => __('Waiting for Approval', 'wp-job-portal'), -1 => __('Rejected', 'wp-job-portal'), 3 => __('Pending Payment', 'wp-job-portal'));
?>
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <div id="wpjobportaladmin-leftmenu">
        <?php WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <div class="wjpl wjjl">
            <?php WPJOBPORTAL_Admin_List_UI::top_bar(array(array('label' => __('Companies', 'wp-job-portal')))); ?>

            <div class="wjjl-head">
                <div class="wjjl-head-text">
                    <h1 class="wjjl-h1"><?php echo esc_html__('Companies', 'wp-job-portal'); ?></h1>
                    <p class="wjjl-summary"><?php
                    if ((int) $wpjobportal_counts['all'] === 0) {
                        echo esc_html__('No Companies Yet', 'wp-job-portal');
                    } else {
                        $wpjobportal_summary = array(
                            /* translators: %s: number of companies */
                            sprintf(_n('%s company', '%s companies', $wpjobportal_counts['all'], 'wp-job-portal'), number_format_i18n($wpjobportal_counts['all'])),
                            /* translators: %s: number of approved companies */
                            sprintf(__('%s approved', 'wp-job-portal'), number_format_i18n($wpjobportal_counts['approved'])),
                            /* translators: %s: number of companies waiting for approval */
                            sprintf(__('%s waiting for approval', 'wp-job-portal'), number_format_i18n($wpjobportal_counts['waiting'])),
                        );
                        echo esc_html(implode('  ·  ', $wpjobportal_summary));
                    }
                    ?></p>
                </div>
                <div class="wjjl-head-acts">
                    <div class="wjjl-dd">
                        <button type="button" class="wjjl-iconbtn wjjl-bordered" data-wjjl-toggle aria-expanded="false" aria-haspopup="true" aria-label="<?php echo esc_attr__('Company settings and tools', 'wp-job-portal'); ?>" title="<?php echo esc_attr__('Company settings and tools', 'wp-job-portal'); ?>"><?php echo wp_kses($wpjobportal_icon('M5 12h.01M12 12h.01M19 12h.01', 18, 3), $wpjobportal_icon_kses); ?></button>
                        <div class="wjjl-menu wjjl-menu-right" role="menu" hidden>
                            <?php foreach ($wpjobportal_head_links as $wpjobportal_label => $wpjobportal_url) : ?>
                                <a role="menuitem" href="<?php echo esc_url($wpjobportal_url); ?>"><?php echo esc_html($wpjobportal_label); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <a class="wjjl-btn wjjl-btn-add" href="<?php echo esc_url($wpjobportal_add_url); ?>"><?php echo wp_kses($wpjobportal_icon('M12 5v14M5 12h14', 16, 2.4), $wpjobportal_icon_kses); ?><?php echo esc_html__('Add New Company', 'wp-job-portal'); ?></a>
                </div>
            </div>

            <section class="wjjl-card" aria-label="<?php echo esc_attr__('Companies', 'wp-job-portal'); ?>">
                <nav class="wjjl-tabs" aria-label="<?php echo esc_attr__('Company status', 'wp-job-portal'); ?>">
                    <?php foreach ($wpjobportal_tabs as $wpjobportal_key => $wpjobportal_label) :
                        $wpjobportal_on = $wpjobportal_f['view'] === $wpjobportal_key;
                        $wpjobportal_n = isset($wpjobportal_counts[$wpjobportal_key]) ? (int) $wpjobportal_counts[$wpjobportal_key] : 0; ?>
                        <a class="wjjl-tab<?php echo $wpjobportal_on ? ' wjjl-on' : ''; ?>" href="<?php echo esc_url($wpjobportal_link(array('view' => $wpjobportal_key === 'all' ? null : $wpjobportal_key, 'pagenum' => null))); ?>"<?php echo $wpjobportal_on ? ' aria-current="page"' : ''; ?>><?php echo esc_html($wpjobportal_label); ?><span class="wjjl-count<?php echo $wpjobportal_n ? '' : ' wjjl-zero'; ?>"><?php echo esc_html(number_format_i18n($wpjobportal_n)); ?></span></a>
                    <?php endforeach; ?>
                </nav>

                <form id="wjjl-filters" class="wjjl-filters" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
                    <input type="hidden" name="page" value="wpjobportal_company">
                    <?php if ($wpjobportal_f['view'] !== 'all') : ?><input type="hidden" name="view" value="<?php echo esc_attr($wpjobportal_f['view']); ?>"><?php endif; ?>
                    <?php if ($wpjobportal_f['sort'] !== 'name|1') : ?><input type="hidden" name="sort" value="<?php echo esc_attr($wpjobportal_f['sort']); ?>"><?php endif; ?>
                    <div class="wjjl-bar">
                        <label class="wjjl-search">
                            <?php echo wp_kses($wpjobportal_icon('M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-3.5-3.5', 16), $wpjobportal_icon_kses); ?>
                            <span class="screen-reader-text"><?php echo esc_html__('Search companies', 'wp-job-portal'); ?></span>
                            <input type="search" name="q" value="<?php echo esc_attr($wpjobportal_f['q']); ?>" placeholder="<?php echo esc_attr__('Search name, website, email, owner or location', 'wp-job-portal'); ?>">
                        </label>
                        <button type="submit" class="wjpl-btn wjpl-btn-sec wjpl-search-go"><?php echo esc_html__('Search', 'wp-job-portal'); ?></button>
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
                            <a class="wjjl-textbtn" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_company')); ?>"><?php echo esc_html__('Reset', 'wp-job-portal'); ?></a>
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
                                    <a role="menuitemradio" aria-checked="<?php echo $wpjobportal_on ? 'true' : 'false'; ?>" class="<?php echo $wpjobportal_on ? 'wjjl-on' : ''; ?>" href="<?php echo esc_url($wpjobportal_link(array('sort' => $wpjobportal_key === 'name|1' ? null : $wpjobportal_key, 'pagenum' => null))); ?>"><?php echo esc_html($wpjobportal_label); ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div id="wjjl-more" class="wjjl-more"<?php echo $wpjobportal_more_on ? '' : ' hidden'; ?>>
                        <span class="wjjl-select wjjl-pill<?php echo $wpjobportal_f['owner'] ? ' wjjl-on' : ''; ?>">
                            <select name="owner" data-wjjl-autosubmit aria-label="<?php echo esc_attr__('Owner', 'wp-job-portal'); ?>">
                                <option value=""><?php echo esc_html__('Owner', 'wp-job-portal'); ?></option>
                                <?php foreach ($wpjobportal_opts['owners'] as $wpjobportal_o) : ?>
                                    <option value="<?php echo esc_attr($wpjobportal_o->id); ?>"<?php selected((int) $wpjobportal_f['owner'], (int) $wpjobportal_o->id); ?>><?php echo esc_html($wpjobportal_o->name); ?></option>
                                <?php endforeach; ?>
                            </select><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                        </span>
                        <div class="wjjl-dd">
                            <?php $wpjobportal_dates_on = ($wpjobportal_f['from'] !== '' || $wpjobportal_f['to'] !== ''); ?>
                            <button type="button" class="wjjl-chipbtn wjjl-pill<?php echo $wpjobportal_dates_on ? ' wjjl-on' : ''; ?>" data-wjjl-toggle aria-expanded="false" aria-haspopup="true">
                                <?php
                                if ($wpjobportal_dates_on) {
                                    /* translators: 1: from date, 2: to date */
                                    echo esc_html(sprintf(__('Created %1$s – %2$s', 'wp-job-portal'), $wpjobportal_f['from'] !== '' ? $wpjobportal_date($wpjobportal_f['from']) : '…', $wpjobportal_f['to'] !== '' ? $wpjobportal_date($wpjobportal_f['to']) : '…'));
                                } else {
                                    echo esc_html__('Created Between', 'wp-job-portal');
                                }
                                ?><?php echo wp_kses($wpjobportal_chevron, $wpjobportal_icon_kses); ?>
                            </button>
                            <div class="wjjl-menu wjjl-pop" hidden>
                                <label><?php echo esc_html__('From', 'wp-job-portal'); ?><input class="wjjl-input" type="date" name="from" value="<?php echo esc_attr($wpjobportal_f['from']); ?>"></label>
                                <label><?php echo esc_html__('To', 'wp-job-portal'); ?><input class="wjjl-input" type="date" name="to" value="<?php echo esc_attr($wpjobportal_f['to']); ?>"></label>
                                <button type="submit" class="wjjl-btn wjjl-btn-pri"><?php echo esc_html__('Apply', 'wp-job-portal'); ?></button>
                            </div>
                        </div>
                    </div>
                </form>

                <form class="wjjl-bulkform" id="wpjobportal-list-form" method="post" action="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_company')); ?>" data-delete-confirm="<?php echo esc_attr__('Are you sure to delete', 'wp-job-portal') . ' ?'; ?>">
                    <input type="hidden" name="form_request" value="wpjobportal">
                    <input type="hidden" name="task" value="bulkcompanies">
                    <input type="hidden" name="bulkop" value="">
                    <input type="hidden" name="deleteall" value="0">
                    <input type="hidden" name="returnto" value="<?php echo esc_attr($wpjobportal_here); ?>">
                    <input type="hidden" name="_wpnonce" value="<?php echo esc_attr($wpjobportal_nonce); ?>">
                    <?php // Read by the Feature add-on's popup, as on the 2.7 list. ?>
                    <?php echo wp_kses(WPJOBPORTALformfield::hidden('featuredwpnonce', esc_html(wp_create_nonce('delete-featuredcompany'))), WPJOBPORTAL_ALLOWED_TAGS); ?>
                    <?php echo wp_kses(WPJOBPORTALformfield::hidden('creditid', ''), WPJOBPORTAL_ALLOWED_TAGS); ?>
                    <?php // The package popup's selectPackage() writes the chosen package here and "Proceed With Paying" posts it (as on the Jobs list). ?>
                    <?php echo wp_kses(WPJOBPORTALformfield::hidden('upakid', ''), WPJOBPORTAL_ALLOWED_TAGS); ?>
                    <?php echo wp_kses(WPJOBPORTALformfield::hidden('package', 'featuredcompany'), WPJOBPORTAL_ALLOWED_TAGS); ?>

                    <?php if (!empty($wpjobportal_list['rows'])) : ?>
                    <div class="wjjl-scroll">
                        <table class="wjjl-table wjjl-table-companies wjjl-table-main">
                            <thead><tr>
                                <th scope="col" class="wjjl-c-cb"><input class="wjjl-cb" type="checkbox" data-wjjl-all aria-label="<?php echo esc_attr__('Select all companies', 'wp-job-portal'); ?>"></th>
                                <th scope="col" class="wjjl-c-job"><?php echo esc_html__('Company', 'wp-job-portal'); ?></th>
                                <th scope="col" class="wjjl-c-owner"><?php echo esc_html__('Owner', 'wp-job-portal'); ?></th>
                                <th scope="col" class="wjjl-c-jobs"><?php echo esc_html__('Jobs', 'wp-job-portal'); ?></th>
                                <th scope="col" class="wjjl-c-status"><?php echo esc_html__('Status', 'wp-job-portal'); ?></th>
                                <th scope="col" class="wjjl-c-exp"><?php echo esc_html__('Created', 'wp-job-portal'); ?></th>
                                <th scope="col" class="wjjl-c-acts"><?php echo esc_html__('Actions', 'wp-job-portal'); ?></th>
                            </tr></thead>
                            <tbody>
                            <?php
                            $wpjobportal_previews = array();
                            foreach ($wpjobportal_list['rows'] as $wpjobportal_company) :
                                $wpjobportal_id = (int) $wpjobportal_company->id;
                                $wpjobportal_status = (int) $wpjobportal_company->status;
                                $wpjobportal_edit = admin_url('admin.php?page=wpjobportal_company&wpjobportallt=formcompany&wpjobportalid=' . $wpjobportal_id);
                                $wpjobportal_jobs_url = admin_url('admin.php?page=wpjobportal_job&company=' . $wpjobportal_id);
                                $wpjobportal_depts_url = admin_url('admin.php?page=wpjobportal_departments&wpjobportallt=departments&companyid=' . $wpjobportal_id);
                                $wpjobportal_view_url = (1 === $wpjobportal_status) ? wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'company', 'wpjobportallt' => 'viewcompany', 'wpjobportalid' => $wpjobportal_company->aliasid, 'wpjobportalpageid' => wpjobportal::wpjobportal_getPageid())) : '';
                                $wpjobportal_logo = '';
                                if (!empty($wpjobportal_company->logofilename)) {
                                    $wpjobportal_logo = $wpjobportal_wpdir['baseurl'] . '/' . $wpjobportal_data_dir . '/data/employer/comp_' . $wpjobportal_id . '/logo/' . $wpjobportal_company->logofilename;
                                }
                                $wpjobportal_initials = strtoupper(implode('', array_map(function ($w) { return function_exists('mb_substr') ? mb_substr($w, 0, 1) : substr($w, 0, 1); }, array_slice(preg_split('/\s+/', trim((string) $wpjobportal_company->name), -1, PREG_SPLIT_NO_EMPTY), 0, 2))));
                                $wpjobportal_location = $wpjobportal_company->city !== '' ? WPJOBPORTALincluder::getJSModel('city')->getLocationDataForView($wpjobportal_company->city) : '';
                                $wpjobportal_site = preg_replace('#^https?://#i', '', rtrim((string) $wpjobportal_company->url, '/'));
                                $wpjobportal_featured_on = (int) $wpjobportal_company->featurednow === 1;
                                $wpjobportal_feature_waiting = $wpjobportal_has_featured && (int) $wpjobportal_company->isfeaturedcompany === 0;
                                $wpjobportal_total_jobs = (int) $wpjobportal_company->totaljobs;
                                $wpjobportal_open_jobs = (int) $wpjobportal_company->openjobs;
                                $wpjobportal_total_apps = (int) $wpjobportal_company->totalapps;
                                $wpjobportal_views = (int) $wpjobportal_company->hits;
                                $wpjobportal_owner = trim((string) $wpjobportal_company->ownername);

                                if (0 === $wpjobportal_status) {
                                    /* translators: %s: date */
                                    $wpjobportal_pill = array('wait', __('Waiting for Approval', 'wp-job-portal'), sprintf(__('Added %s', 'wp-job-portal'), $wpjobportal_date($wpjobportal_company->created)));
                                } elseif (-1 === $wpjobportal_status) {
                                    $wpjobportal_pill = array('bad', __('Rejected', 'wp-job-portal'), __('Not shown on the site', 'wp-job-portal'));
                                } elseif (3 === $wpjobportal_status) {
                                    $wpjobportal_pill = array('wait', __('Pending Payment', 'wp-job-portal'), __('Waiting for the employer to pay', 'wp-job-portal'));
                                } elseif (1 === $wpjobportal_status) {
                                    $wpjobportal_pill = array('ok', __('Approved', 'wp-job-portal'), __('Shown on the site', 'wp-job-portal'));
                                } else {
                                    $wpjobportal_pill = array('hold', (string) $wpjobportal_company->status, '');
                                }

                                $wpjobportal_badges = array();
                                if ($wpjobportal_featured_on) {
                                    /* translators: %s: date */
                                    $wpjobportal_badges[] = array('feat', __('Featured', 'wp-job-portal'), sprintf(__('Featured until %s', 'wp-job-portal'), $wpjobportal_date($wpjobportal_company->endfeatureddate)));
                                }
                                if ($wpjobportal_feature_waiting) {
                                    $wpjobportal_badges[] = array('wait', __('Featured Request Waiting', 'wp-job-portal'), '');
                                }
                                $wpjobportal_meta = array();
                                if ($wpjobportal_location !== '') {
                                    $wpjobportal_meta[] = array('', $wpjobportal_location);
                                } else {
                                    $wpjobportal_meta[] = array('warn', __('No location', 'wp-job-portal'));
                                }
                                if ($wpjobportal_site !== '') {
                                    $wpjobportal_meta[] = array('', $wpjobportal_site);
                                }
                                if (!empty($wpjobportal_company->contactemail)) {
                                    $wpjobportal_meta[] = array('', (string) $wpjobportal_company->contactemail);
                                }

                                // Add-on actions draw themselves; while a featured request waits the badge
                                // and Approve/Reject feature cover it, as on the Jobs list.
                                ob_start();
                                if (!$wpjobportal_feature_waiting) {
                                    $wpjobportal_company->isfeaturedcompany = (int) $wpjobportal_company->isfeaturedcompany;
                                    do_action('wpjobportal_addons_control_company_admin', $wpjobportal_company);
                                }
                                $wpjobportal_addon_actions = trim(ob_get_clean());
                                /* translators: %s: number of jobs */
                                $wpjobportal_jobs_label = sprintf(__('Jobs (%s)', 'wp-job-portal'), number_format_i18n($wpjobportal_total_jobs));
                                ?>
                                <tr id="company_<?php echo esc_attr($wpjobportal_id); ?>" data-id="<?php echo esc_attr($wpjobportal_id); ?>">
                                    <td class="wjjl-c-cb"><input class="wjjl-cb" type="checkbox" name="wpjobportal-cb[]" value="<?php echo esc_attr($wpjobportal_id); ?>" data-wjjl-pick aria-label="<?php echo esc_attr(sprintf(/* translators: %s: company name */ __('Select %s', 'wp-job-portal'), $wpjobportal_company->name)); ?>"></td>
                                    <td class="wjjl-c-job">
                                        <div class="wjjl-job">
                                            <?php if ($wpjobportal_logo !== '') : ?>
                                                <img class="wjjl-logo" src="<?php echo esc_url($wpjobportal_logo); ?>" alt="" loading="lazy">
                                            <?php else : ?>
                                                <span class="wjjl-logo wjjl-logo-txt" aria-hidden="true"><?php echo esc_html($wpjobportal_initials !== '' ? $wpjobportal_initials : '—'); ?></span>
                                            <?php endif; ?>
                                            <div class="wjjl-job-body">
                                                <div class="wjjl-job-top">
                                                    <a class="wjjl-title" href="<?php echo esc_url($wpjobportal_edit); ?>" data-wjjl-preview="<?php echo esc_attr($wpjobportal_id); ?>"><?php echo esc_html($wpjobportal_company->name); ?></a>
                                                    <?php foreach ($wpjobportal_badges as $wpjobportal_b) : ?>
                                                        <span class="wjjl-badge wjjl-b-<?php echo esc_attr($wpjobportal_b[0]); ?>"<?php echo $wpjobportal_b[2] !== '' ? ' title="' . esc_attr($wpjobportal_b[2]) . '"' : ''; ?>><?php if ('feat' === $wpjobportal_b[0]) : ?><svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg><?php endif; ?><?php echo esc_html($wpjobportal_b[1]); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                                <div class="wjjl-meta">
                                                    <?php foreach ($wpjobportal_meta as $wpjobportal_i => $wpjobportal_m) : ?>
                                                        <?php if ($wpjobportal_i > 0) : ?><span class="wjjl-dot" aria-hidden="true">·</span><?php endif; ?>
                                                        <span<?php echo $wpjobportal_m[0] === 'warn' ? ' class="wjjl-warn"' : ''; ?>><?php echo esc_html($wpjobportal_m[1]); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="wjjl-c-owner" data-label="<?php echo esc_attr__('Owner', 'wp-job-portal'); ?>">
                                        <?php if ($wpjobportal_owner !== '') : ?>
                                            <div class="wjjl-strong"><a href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_user&wpjobportallt=userdetail&id=' . (int) $wpjobportal_company->uid)); ?>"><?php echo esc_html($wpjobportal_owner); ?></a></div>
                                            <div class="wjjl-small"><?php echo esc_html(!empty($wpjobportal_company->owneremail) ? $wpjobportal_company->owneremail : __('Employer', 'wp-job-portal')); ?></div>
                                        <?php else : ?>
                                            <span class="wjjl-muted"><?php echo esc_html__('No owner', 'wp-job-portal'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="wjjl-c-jobs" data-label="<?php echo esc_attr__('Jobs', 'wp-job-portal'); ?>">
                                        <?php if ($wpjobportal_total_jobs > 0) : ?>
                                            <div class="wjjl-pipe-line"><a href="<?php echo esc_url($wpjobportal_jobs_url); ?>"><?php echo esc_html(sprintf(/* translators: %s: number of jobs */ _n('%s job', '%s jobs', $wpjobportal_total_jobs, 'wp-job-portal'), number_format_i18n($wpjobportal_total_jobs))); ?></a></div>
                                            <div class="wjjl-small"><?php echo esc_html(sprintf(/* translators: 1: open jobs, 2: applications */ _n('%1$s open · %2$s application', '%1$s open · %2$s applications', $wpjobportal_total_apps, 'wp-job-portal'), number_format_i18n($wpjobportal_open_jobs), number_format_i18n($wpjobportal_total_apps))); ?></div>
                                        <?php else : ?>
                                            <div class="wjjl-pipe-none"><?php echo esc_html__('No jobs yet', 'wp-job-portal'); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="wjjl-c-status" data-label="<?php echo esc_attr__('Status', 'wp-job-portal'); ?>">
                                        <span class="wjjl-pill wjjl-p-<?php echo esc_attr($wpjobportal_pill[0]); ?>"><span class="wjjl-pdot" aria-hidden="true"></span><?php echo esc_html($wpjobportal_pill[1]); ?></span>
                                        <?php if ($wpjobportal_pill[2] !== '') : ?><div class="wjjl-small"><?php echo esc_html($wpjobportal_pill[2]); ?></div><?php endif; ?>
                                        <?php // 2026-11-23 C1: the date column, shown inside Status on 1252–1439px screens (CSS); hidden otherwise. ?>
                                        <div class="wjjl-exp-inline"><?php echo esc_html(sprintf(/* translators: %s: date */ __('Created %s', 'wp-job-portal'), $wpjobportal_date($wpjobportal_company->created))); ?></div>
                                        <?php if (0 === $wpjobportal_status) : ?>
                                            <a class="wjjl-approve" href="<?php echo esc_url($wpjobportal_task_url('approveQueueCompany', array('id' => $wpjobportal_id))); ?>"><?php echo wp_kses($wpjobportal_icon('M5 12l5 5L20 7', 14, 2.4), $wpjobportal_icon_kses); ?><?php echo esc_html__('Approve', 'wp-job-portal'); ?></a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="wjjl-c-exp" data-label="<?php echo esc_attr__('Created', 'wp-job-portal'); ?>">
                                        <div><?php echo esc_html($wpjobportal_date($wpjobportal_company->created)); ?></div>
                                        <div class="wjjl-small"><?php echo esc_html(sprintf(/* translators: %s: number of views */ _n('%s profile view', '%s profile views', $wpjobportal_views, 'wp-job-portal'), number_format_i18n($wpjobportal_views))); ?></div>
                                    </td>
                                    <td class="wjjl-c-acts">
                                        <div class="wjjl-acts">
                                            <a class="wjjl-iconbtn" href="<?php echo esc_url($wpjobportal_edit); ?>" title="<?php echo esc_attr__('Edit', 'wp-job-portal'); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: company name */ __('Edit %s', 'wp-job-portal'), $wpjobportal_company->name)); ?>"><?php echo wp_kses($wpjobportal_icon('M4 20h4L19 9l-4-4L4 16v4zM13.5 6.5l4 4', 16, 1.9), $wpjobportal_icon_kses); ?></a>
                                            <?php if ($wpjobportal_view_url !== '') : ?>
                                                <a class="wjjl-iconbtn" href="<?php echo esc_url($wpjobportal_view_url); ?>" target="_blank" rel="noopener" title="<?php echo esc_attr__('View on Site', 'wp-job-portal'); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: company name */ __('View %s on the site (opens in a new tab)', 'wp-job-portal'), $wpjobportal_company->name)); ?>"><?php echo wp_kses($wpjobportal_icon('M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5', 16, 1.9), $wpjobportal_icon_kses); ?></a>
                                            <?php else : ?>
                                                <span class="wjjl-iconbtn wjjl-off" title="<?php echo esc_attr__('Not shown on the site yet', 'wp-job-portal'); ?>" aria-hidden="true"><?php echo wp_kses($wpjobportal_icon('M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5', 16, 1.9), $wpjobportal_icon_kses); ?></span>
                                            <?php endif; ?>
                                            <div class="wjjl-dd">
                                                <button type="button" class="wjjl-iconbtn" data-wjjl-toggle aria-expanded="false" aria-haspopup="true" title="<?php echo esc_attr__('More', 'wp-job-portal'); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: company name */ __('More actions for %s', 'wp-job-portal'), $wpjobportal_company->name)); ?>"><?php echo wp_kses($wpjobportal_icon('M5 12h.01M12 12h.01M19 12h.01', 16, 3), $wpjobportal_icon_kses); ?></button>
                                                <div class="wjjl-menu wjjl-menu-right wjjl-rowmenu" role="menu" id="for_ajax_only_<?php echo esc_attr($wpjobportal_id); ?>" hidden>
                                                    <a role="menuitem" href="<?php echo esc_url($wpjobportal_jobs_url); ?>"><?php echo esc_html($wpjobportal_jobs_label); ?></a>
                                                    <?php if ($wpjobportal_has_departments) : ?>
                                                        <a role="menuitem" href="<?php echo esc_url($wpjobportal_depts_url); ?>"><?php echo esc_html(sprintf(/* translators: %s: number of departments */ __('Departments (%s)', 'wp-job-portal'), number_format_i18n((int) $wpjobportal_company->totaldepartments))); ?></a>
                                                    <?php endif; ?>
                                                    <?php if (0 === $wpjobportal_status) : ?>
                                                        <a role="menuitem" class="wjjl-danger" href="<?php echo esc_url($wpjobportal_task_url('rejectQueueCompany', array('id' => $wpjobportal_id))); ?>"><?php echo esc_html__('Reject', 'wp-job-portal'); ?></a>
                                                    <?php endif; ?>
                                                    <?php if ($wpjobportal_feature_waiting) : ?>
                                                        <a role="menuitem" href="<?php echo esc_url($wpjobportal_task_url('approveQueueFeaturedCompany', array('id' => $wpjobportal_id))); ?>"><?php echo esc_html__('Approve Feature', 'wp-job-portal'); ?></a>
                                                        <a role="menuitem" href="<?php echo esc_url($wpjobportal_task_url('rejectQueueFeatureCompany', array('id' => $wpjobportal_id))); ?>"><?php echo esc_html__('Reject Feature', 'wp-job-portal'); ?></a>
                                                    <?php endif; ?>
                                                    <?php
                                                    if ($wpjobportal_addon_actions !== '') {
                                                        // Already escaped by the add-on that prints it (Feature).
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
                                            <h2 class="wjjl-pv-title" id="wjjl-pv-title"><?php echo esc_html($wpjobportal_company->name); ?></h2>
                                            <div class="wjjl-pv-sub"><?php echo esc_html(trim((string) $wpjobportal_company->tagline) !== '' ? $wpjobportal_company->tagline : ($wpjobportal_location !== '' ? $wpjobportal_location : __('No location set', 'wp-job-portal'))); ?></div>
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
                                        <a class="wjjl-btn wjjl-btn-pri" href="<?php echo esc_url($wpjobportal_edit); ?>"><?php echo esc_html__('Edit company', 'wp-job-portal'); ?></a>
                                        <a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($wpjobportal_jobs_url); ?>"><?php echo esc_html($wpjobportal_jobs_label); ?></a>
                                        <?php if ($wpjobportal_view_url !== '') : ?>
                                            <a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($wpjobportal_view_url); ?>" target="_blank" rel="noopener"><?php echo esc_html__('View on Site', 'wp-job-portal'); ?><?php echo wp_kses($wpjobportal_icon('M14 4h6v6M20 4l-9 9', 14), $wpjobportal_icon_kses); ?></a>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (0 === $wpjobportal_status || $wpjobportal_feature_waiting) : ?>
                                        <div class="wjjl-pv-sec">
                                            <h3><?php echo esc_html__('Waiting for You', 'wp-job-portal'); ?></h3>
                                            <div class="wjjl-pv-btns wjjl-pv-btns-flat">
                                                <?php if (0 === $wpjobportal_status) : ?>
                                                    <a class="wjjl-btn wjjl-btn-soft" href="<?php echo esc_url($wpjobportal_task_url('approveQueueCompany', array('id' => $wpjobportal_id))); ?>"><?php echo esc_html__('Approve company', 'wp-job-portal'); ?></a>
                                                    <a class="wjjl-btn wjjl-btn-softdanger" href="<?php echo esc_url($wpjobportal_task_url('rejectQueueCompany', array('id' => $wpjobportal_id))); ?>"><?php echo esc_html__('Reject', 'wp-job-portal'); ?></a>
                                                <?php endif; ?>
                                                <?php if ($wpjobportal_feature_waiting) : ?>
                                                    <a class="wjjl-btn wjjl-btn-soft" href="<?php echo esc_url($wpjobportal_task_url('approveQueueFeaturedCompany', array('id' => $wpjobportal_id))); ?>"><?php echo esc_html__('Approve Feature', 'wp-job-portal'); ?></a>
                                                    <a class="wjjl-btn wjjl-btn-softdanger" href="<?php echo esc_url($wpjobportal_task_url('rejectQueueFeatureCompany', array('id' => $wpjobportal_id))); ?>"><?php echo esc_html__('Reject Feature', 'wp-job-portal'); ?></a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <div class="wjjl-pv-sec">
                                        <h3><?php echo esc_html__('Hiring', 'wp-job-portal'); ?></h3>
                                        <div class="wjjl-stats">
                                            <div><b><?php echo esc_html(number_format_i18n($wpjobportal_total_jobs)); ?></b><span><?php echo esc_html__('Jobs', 'wp-job-portal'); ?></span></div>
                                            <div><b><?php echo esc_html(number_format_i18n($wpjobportal_open_jobs)); ?></b><span><?php echo esc_html__('Accepting Applicants', 'wp-job-portal'); ?></span></div>
                                            <div><b><?php echo esc_html(number_format_i18n($wpjobportal_total_apps)); ?></b><span><?php echo esc_html__('Applications', 'wp-job-portal'); ?></span></div>
                                        </div>
                                    </div>
                                    <?php
                                    $wpjobportal_about = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags(preg_replace('~<(?:br\s*/?|/p|/div|/li|/h[1-6])\s*>~i', '$0 ', (string) $wpjobportal_company->description))));
                                    if ($wpjobportal_about !== '') : ?>
                                        <div class="wjjl-pv-sec">
                                            <h3><?php echo esc_html__('About', 'wp-job-portal'); ?></h3>
                                            <p class="wjjl-pv-text"><?php echo esc_html(wp_trim_words($wpjobportal_about, 45)); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    <div class="wjjl-pv-sec wjjl-pv-grow">
                                        <h3><?php echo esc_html__('Details', 'wp-job-portal'); ?></h3>
                                        <dl class="wjjl-dl">
                                            <?php
                                            if ($wpjobportal_featured_on) {
                                                /* translators: %s: date */
                                                $wpjobportal_feat_text = sprintf(__('Until %s', 'wp-job-portal'), $wpjobportal_date($wpjobportal_company->endfeatureddate));
                                            } elseif ($wpjobportal_feature_waiting) {
                                                $wpjobportal_feat_text = __('Request waiting', 'wp-job-portal');
                                            } else {
                                                $wpjobportal_feat_text = __('No', 'wp-job-portal');
                                            }
                                            $wpjobportal_details = array(
                                                __('Approval', 'wp-job-portal') => isset($wpjobportal_approval[$wpjobportal_status]) ? $wpjobportal_approval[$wpjobportal_status] : '—',
                                                __('Owner', 'wp-job-portal') => $wpjobportal_owner !== '' ? $wpjobportal_owner . (!empty($wpjobportal_company->owneremail) ? '  ·  ' . $wpjobportal_company->owneremail : '') : __('No owner', 'wp-job-portal'),
                                                __('Website', 'wp-job-portal') => $wpjobportal_site !== '' ? $wpjobportal_site : __('Not set', 'wp-job-portal'),
                                                __('Contact email', 'wp-job-portal') => !empty($wpjobportal_company->contactemail) ? $wpjobportal_company->contactemail : __('Not set', 'wp-job-portal'),
                                                __('Location', 'wp-job-portal') => $wpjobportal_location !== '' ? $wpjobportal_location : __('Not set', 'wp-job-portal'),
                                            );
                                            if ($wpjobportal_has_departments) {
                                                $wpjobportal_details[__('Departments', 'wp-job-portal')] = number_format_i18n((int) $wpjobportal_company->totaldepartments);
                                            }
                                            if ($wpjobportal_has_featured) {
                                                $wpjobportal_details[__('Featured', 'wp-job-portal')] = $wpjobportal_feat_text;
                                            }
                                            $wpjobportal_details[__('Profile views', 'wp-job-portal')] = number_format_i18n($wpjobportal_views);
                                            $wpjobportal_details[__('Created', 'wp-job-portal')] = $wpjobportal_date($wpjobportal_company->created);
                                            foreach ($wpjobportal_details as $wpjobportal_k => $wpjobportal_v) : ?>
                                                <dt><?php echo esc_html($wpjobportal_k); ?></dt>
                                                <dd><?php echo esc_html($wpjobportal_v); ?></dd>
                                            <?php endforeach; ?>
                                        </dl>
                                    </div>
                                    <div class="wjjl-pv-foot">
                                        <?php if ($wpjobportal_has_departments) : ?>
                                            <a class="wjjl-btn wjjl-btn-soft" href="<?php echo esc_url($wpjobportal_depts_url); ?>"><?php echo esc_html__('Departments', 'wp-job-portal'); ?></a>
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
                            <span class="wjjl-empty-icon" aria-hidden="true"><?php echo wp_kses($wpjobportal_icon('M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16M15 9h4a1 1 0 0 1 1 1v11M3 21h18M8 8h3M8 12h3M8 16h3', 24, 1.8), $wpjobportal_icon_kses); ?></span>
                            <?php $wpjobportal_empty_tab = WPJOBPORTAL_Admin_Jobs_List_UI::empty_tab_label($wpjobportal_tabs, $wpjobportal_counts, $wpjobportal_f['view']); ?>
                            <?php if ($wpjobportal_list['total'] > 0) : ?>
                                <h2><?php echo esc_html__('Nothing on This Page', 'wp-job-portal'); ?></h2>
                                <p><?php echo esc_html__('This list has fewer pages now.', 'wp-job-portal'); ?></p>
                                <div class="wjjl-empty-acts"><a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($wpjobportal_link(array('pagenum' => null))); ?>"><?php echo esc_html__('Go to the first page', 'wp-job-portal'); ?></a></div>
                            <?php elseif ((int) $wpjobportal_counts['all'] === 0) : ?>
                                <h2><?php echo esc_html__('No Companies Yet', 'wp-job-portal'); ?></h2>
                                <p><?php echo esc_html__('Companies you or your employers add appear here.', 'wp-job-portal'); ?></p>
                                <div class="wjjl-empty-acts">
                                    <a class="wjjl-btn wjjl-btn-add" href="<?php echo esc_url($wpjobportal_add_url); ?>"><?php echo esc_html__('Add New Company', 'wp-job-portal'); ?></a>
                                    <a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($wpjobportal_import_url); ?>"><?php echo esc_html__('Import Companies', 'wp-job-portal'); ?></a>
                                </div>
                            <?php elseif ('' !== $wpjobportal_empty_tab) : ?>
                                <h2><?php echo esc_html(sprintf(/* translators: %s: status tab name, e.g. Waiting for Approval */ __('Nothing in %s', 'wp-job-portal'), '“' . $wpjobportal_empty_tab . '”')); ?></h2>
                                <p><?php echo esc_html__('This tab is empty right now.', 'wp-job-portal'); ?></p>
                                <div class="wjjl-empty-acts"><a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url($wpjobportal_link(array('view' => null, 'pagenum' => null))); ?>"><?php echo esc_html__('Show All', 'wp-job-portal'); ?></a></div>
                            <?php else : ?>
                                <h2><?php echo esc_html__('No Companies Match These Filters', 'wp-job-portal'); ?></h2>
                                <p><?php echo esc_html__('Try fewer words, or reset the filters.', 'wp-job-portal'); ?></p>
                                <div class="wjjl-empty-acts"><a class="wjjl-btn wjjl-btn-sec" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_company')); ?>"><?php echo esc_html__('Reset filters', 'wp-job-portal'); ?></a></div>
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
                            /* translators: %s: total companies */
                            echo esc_html(sprintf(_n('%s company', '%s companies', $wpjobportal_total, 'wp-job-portal'), number_format_i18n($wpjobportal_total)));
                        } elseif ($wpjobportal_first === $wpjobportal_last) {
                            /* translators: 1: row shown, 2: total companies */
                            echo wp_kses(sprintf(_n('Showing <b>%1$s</b> of %2$s company', 'Showing <b>%1$s</b> of %2$s companies', $wpjobportal_total, 'wp-job-portal'), number_format_i18n($wpjobportal_first), number_format_i18n($wpjobportal_total)), array('b' => array()));
                        } else {
                            /* translators: 1: first row shown, 2: last row shown, 3: total companies */
                            echo wp_kses(sprintf(__('Showing <b>%1$s–%2$s</b> of %3$s companies', 'wp-job-portal'), number_format_i18n($wpjobportal_first), number_format_i18n($wpjobportal_last), number_format_i18n($wpjobportal_total)), array('b' => array()));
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
                    <button type="button" data-wjjl-bulk="reject"><?php echo esc_html__('Reject', 'wp-job-portal'); ?></button>
                    <button type="button" class="wjjl-bulk-del" data-wjjl-bulk="delete"><?php echo esc_html__('Delete', 'wp-job-portal'); ?></button>
                    <span class="wjjl-vsep" aria-hidden="true"></span>
                    <button type="button" class="wjjl-bulk-clear" data-wjjl-clear><?php echo wp_kses($wpjobportal_icon('M6 6l12 12M18 6L6 18', 14, 2.2), $wpjobportal_icon_kses); ?><?php echo esc_html__('Clear Selection', 'wp-job-portal'); ?></button>
                </div>
            </div>

            <aside class="wjjl-pv" role="dialog" aria-modal="false" aria-labelledby="wjjl-pv-title" hidden>
                <div class="wjjl-pv-body"></div>
            </aside>

            <dialog id="wjjl-delete" class="wjjl-dialog" aria-labelledby="wjjl-delete-title">
                <h2 id="wjjl-delete-title"><?php echo esc_html__('Delete Companies?', 'wp-job-portal'); ?></h2>
                <p><?php
                    /* translators: %s: number of selected companies (filled in by script) */
                    echo wp_kses(sprintf(__('Selected: %s. Companies that still have jobs or departments are kept unless you also tick the box below.', 'wp-job-portal'), '<b class="wjjl-dlg-n">1</b>'), array('b' => array('class' => array())));
                ?></p>
                <label class="wjjl-dlg-check"><input type="checkbox" name="wjjl-deleteall" value="1"><?php echo esc_html__('Also delete everything about these companies (their jobs, departments and applications). This cannot be undone.', 'wp-job-portal'); ?></label>
                <div class="wjjl-dlg-acts">
                    <button type="button" class="wjjl-btn wjjl-btn-sec" data-wjjl-dlg-cancel><?php echo esc_html__('Cancel', 'wp-job-portal'); ?></button>
                    <button type="button" class="wjjl-btn wjjl-btn-danger" data-wjjl-dlg-ok><?php echo esc_html__('Delete', 'wp-job-portal'); ?></button>
                </div>
            </dialog>
        </div>
    </div>
</div>
