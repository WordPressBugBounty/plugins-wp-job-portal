<?php
if (!defined('ABSPATH')) die('Restricted Access');
/**
 * The plugin's admin menu (design 4): 6 groups, 14 sections. What it holds and
 * which entry lights up for the page being shown is decided by
 * WPJOBPORTAL_Admin_Menu_Service; this file only draws it.
 *
 * Every admin screen includes this file in its left column, so all of them get
 * the menu without their own template changing.
 */
$wpjobportal_sections = WPJOBPORTAL_Admin_Menu_Service::sections();
$wpjobportal_current = WPJOBPORTAL_Admin_Menu_Service::current($wpjobportal_sections);
$wpjobportal_counts = WPJOBPORTAL_Admin_Menu_Service::counts();
// Not cached with the others: WordPress's own update data changes on its own schedule.
$wpjobportal_counts['updates'] = WPJOBPORTAL_Admin_Menu_Service::update_count();
$wpjobportal_groups = WPJOBPORTAL_Admin_Menu_Service::groups();

// Frame A: Website, Setup and System start folded; the admin's own choice is kept in
// a cookie (read here, so the menu is drawn folded or open without a jump). The group
// that holds the current page is always open.
$wpjobportal_folded_cookie = WPJOBPORTALrequest::cookie('wpjobportaladmin_menu_folded');
if ($wpjobportal_folded_cookie === null) {
    $wpjobportal_folded = array('website', 'setup', 'system');
} else {
    $wpjobportal_folded = array_filter(array_map('sanitize_key', explode('.', (string) $wpjobportal_folded_cookie)));
}
$wpjobportal_current_group = '';
foreach ($wpjobportal_sections as $wpjobportal_s) {
    if ($wpjobportal_s['id'] === $wpjobportal_current['section'] && isset($wpjobportal_s['group'])) {
        $wpjobportal_current_group = $wpjobportal_s['group'];
    }
}

wp_register_script('wpjobportal-menu-handle', '', array(), WPJOBPORTAL_VERSION, false);
wp_enqueue_script('wpjobportal-menu-handle');

// Wide by default, as in the design; the toggle narrows it to icons and the
// choice is kept in a cookie. It is applied as the page is drawn, so the menu
// does not first appear in one width and then jump to the other. On a phone or
// a small tablet the wide menu fills the screen above the page, so it starts
// narrow there unless it was opened.
$wpjobportal_menu_cookie = WPJOBPORTALrequest::cookie('wpjobportaladmin_menu_mini');
if ($wpjobportal_menu_cookie !== '1') {
    $wpjobportal_small_check = ($wpjobportal_menu_cookie === '0') ? 'true' : 'window.innerWidth>782';
    wp_print_inline_script_tag('(function(w){if(w&&(' . $wpjobportal_small_check . ')){w.classList.add("menu-collasped-active");}})(document.getElementById("wpjobportaladmin-wrapper"));');
}
?>
<?php
$wpjobportal_mode_label = class_exists('WPJOBPORTAL_Product_Mode_Service') ? WPJOBPORTAL_Product_Mode_Service::get_label() : '';
// Frame A: the "+" create menu, the bell and the search are at the top right of the page (WPJOBPORTAL_Admin_Menu_Service::top_search()).
?>
<div class="wjpm-brand">
    <a class="wjpm-mark" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal')); ?>" aria-label="<?php echo esc_attr(__('WP Job Portal dashboard', 'wp-job-portal')); ?>">
        <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL . 'includes/images/wpjobportal-mark.png'); ?>" width="30" height="30" alt="">
    </a>
    <span class="wjpm-bt">
        <a class="wjpm-name" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal')); ?>"><?php echo esc_html(__('WP Job Portal', 'wp-job-portal')); ?></a>
        <?php if ($wpjobportal_mode_label !== '') : ?>
            <a class="wjpm-mode" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_postinstallation&wpjobportallt=quickstart')); ?>" title="<?php echo esc_attr(__('Site mode', 'wp-job-portal')); ?>"><?php echo esc_html($wpjobportal_mode_label); ?><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></a>
        <?php endif; ?>
    </span>
    <button type="button" class="wjpm-burger wjpm-toggle" aria-label="<?php echo esc_attr(__('Show or hide the menu', 'wp-job-portal')); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
</div>
<nav class="wjpm" aria-label="<?php echo esc_attr(__('WP Job Portal', 'wp-job-portal')); ?>">
<?php foreach ($wpjobportal_groups as $wpjobportal_group_id => $wpjobportal_group_label) :
    $wpjobportal_in_group = array_filter($wpjobportal_sections, function ($section) use ($wpjobportal_group_id) {
        return isset($section['group']) && $section['group'] === $wpjobportal_group_id;
    });
    if (empty($wpjobportal_in_group)) {
        continue;
    } ?>
    <?php
    $wpjobportal_is_folded = in_array($wpjobportal_group_id, $wpjobportal_folded, true) && $wpjobportal_group_id !== $wpjobportal_current_group;
    $wpjobportal_group_body = 'wjpm-grp-' . sanitize_html_class($wpjobportal_group_id);
    ?>
    <div class="wjpm-grp<?php echo $wpjobportal_is_folded ? ' wjpm-folded' : ''; ?>" data-group="<?php echo esc_attr($wpjobportal_group_id); ?>">
        <h6><button type="button" class="wjpm-gtoggle" aria-expanded="<?php echo $wpjobportal_is_folded ? 'false' : 'true'; ?>" aria-controls="<?php echo esc_attr($wpjobportal_group_body); ?>"><span><?php echo esc_html($wpjobportal_group_label); ?></span><?php echo WPJOBPORTAL_Admin_Menu_Service::icon('chev'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup ?></button></h6>
        <div class="wjpm-gbody" id="<?php echo esc_attr($wpjobportal_group_body); ?>">
        <?php foreach ($wpjobportal_in_group as $wpjobportal_section) :
            $wpjobportal_is_current = $wpjobportal_section['id'] === $wpjobportal_current['section'];
            $wpjobportal_subs = array();
            foreach ($wpjobportal_section['subs'] as $wpjobportal_index => $wpjobportal_sub) {
                $wpjobportal_sub_current = $wpjobportal_is_current && $wpjobportal_current['sub'] === $wpjobportal_index;
                if (!empty($wpjobportal_sub['only_when_current']) && !$wpjobportal_sub_current) {
                    continue;
                }
                $wpjobportal_sub['is_current'] = $wpjobportal_sub_current;
                $wpjobportal_subs[] = $wpjobportal_sub;
            }
            // A section opens its first page; one without pages has its own link.
            $wpjobportal_first = null;
            foreach ($wpjobportal_subs as $wpjobportal_sub) {
                if (empty($wpjobportal_sub['only_when_current'])) {
                    $wpjobportal_first = $wpjobportal_sub;
                    break;
                }
            }
            $wpjobportal_href = $wpjobportal_first ? WPJOBPORTAL_Admin_Menu_Service::link($wpjobportal_first) : WPJOBPORTAL_Admin_Menu_Service::link($wpjobportal_section);
            $wpjobportal_count_key = isset($wpjobportal_section['count']) ? $wpjobportal_section['count'] : '';
            $wpjobportal_fresh_key = isset($wpjobportal_section['fresh']) ? $wpjobportal_section['fresh'] : '';
            $wpjobportal_sub_id = 'wjpm-sub-' . sanitize_html_class($wpjobportal_section['id']);
            ?>
            <div class="wjpm-sec<?php echo $wpjobportal_is_current ? ' cur open' : ''; ?>">
                <a class="wjpm-it" href="<?php echo esc_url($wpjobportal_href); ?>" title="<?php echo esc_attr($wpjobportal_section['label']); ?>"<?php echo $wpjobportal_is_current ? ' aria-current="true"' : ''; ?>>
                    <span class="wjpm-ibox"><?php echo WPJOBPORTAL_Admin_Menu_Service::icon($wpjobportal_section['icon']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from the service ?></span>
                    <span class="wjpm-lbl"><?php echo esc_html($wpjobportal_section['label']); ?></span>
                    <span class="wjpm-end">
                        <?php if ($wpjobportal_fresh_key !== '' && !empty($wpjobportal_counts[$wpjobportal_fresh_key])) : ?>
                            <span class="wjpm-new" title="<?php echo esc_attr(sprintf(/* translators: %s: number of applications */ _n('%s application not opened yet', '%s applications not opened yet', $wpjobportal_counts[$wpjobportal_fresh_key], 'wp-job-portal'), number_format_i18n($wpjobportal_counts[$wpjobportal_fresh_key]))); ?>"><i></i><?php echo esc_html(sprintf(/* translators: %s: number of applications not opened yet */ __('%s new', 'wp-job-portal'), number_format_i18n($wpjobportal_counts[$wpjobportal_fresh_key]))); ?></span>
                        <?php elseif ($wpjobportal_count_key !== '' && isset($wpjobportal_counts[$wpjobportal_count_key]) && $wpjobportal_counts[$wpjobportal_count_key] > 0) : ?>
                            <span class="wjpm-cnt wjpm-due"><?php echo esc_html(number_format_i18n($wpjobportal_counts[$wpjobportal_count_key])); ?></span>
                        <?php endif; ?>
                    </span>
                </a>
                <?php if (!empty($wpjobportal_subs)) : ?>
                    <button type="button" class="wjpm-chev" aria-expanded="<?php echo $wpjobportal_is_current ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr($wpjobportal_sub_id); ?>" title="<?php echo esc_attr(sprintf(/* translators: %s: menu section */ __('Show the pages in %s', 'wp-job-portal'), $wpjobportal_section['label'])); ?>"><?php echo WPJOBPORTAL_Admin_Menu_Service::icon('chev'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup ?></button>
                    <div class="wjpm-sub" id="<?php echo esc_attr($wpjobportal_sub_id); ?>">
                        <span class="wjpm-flyhead"><?php echo esc_html($wpjobportal_section['label']); ?></span>
                        <?php foreach ($wpjobportal_subs as $wpjobportal_sub) : ?>
                            <a class="<?php echo $wpjobportal_sub['is_current'] ? 'on' : ''; ?>" href="<?php echo esc_url(WPJOBPORTAL_Admin_Menu_Service::link($wpjobportal_sub)); ?>"<?php echo $wpjobportal_sub['is_current'] ? ' aria-current="page"' : ''; ?>>
                                <?php echo esc_html($wpjobportal_sub['label']); ?><?php if (!empty($wpjobportal_sub['addon'])) : ?><span class="wjpm-ao"><?php echo esc_html(__('add-on', 'wp-job-portal')); ?></span><?php endif; ?>
                            </a>
                            <?php if ($wpjobportal_sub['is_current'] && !empty($wpjobportal_sub['third'])) : ?>
                                <div class="wjpm-3" role="group" aria-label="<?php echo esc_attr($wpjobportal_sub['label']); ?>">
                                    <?php foreach ($wpjobportal_sub['third'] as $wpjobportal_third_index => $wpjobportal_third) :
                                        $wpjobportal_third_on = $wpjobportal_current['third'] === $wpjobportal_third_index; ?>
                                        <a class="<?php echo $wpjobportal_third_on ? 'on3' : ''; ?>" href="<?php echo esc_url(WPJOBPORTAL_Admin_Menu_Service::link($wpjobportal_third)); ?>"<?php echo $wpjobportal_third_on ? ' aria-current="page"' : ''; ?>>
                                            <?php echo esc_html($wpjobportal_third['label']); ?><?php if (!empty($wpjobportal_third['addon'])) : ?><span class="wjpm-ao"><?php echo esc_html(__('add-on', 'wp-job-portal')); ?></span><?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php
// Add-ons that still print their own links into the old menu: our suites now
// register through the menu service, so anything printed here comes from a
// third-party add-on. Shown under its own heading rather than dropped.
$wpjobportal_controller = sanitize_key((string) WPJOBPORTALrequest::getVar('page', 'get', 'wpjobportal'));
$wpjobportal_layout = sanitize_key((string) WPJOBPORTALrequest::getVar('wpjobportallt', 'get', ''));
ob_start();
foreach (array('wpjobportal_addons_sidemenue_admin_jobalert', 'wpjobportal_addons_admin_sidemenu_suite_groups', 'wpjobportal_addons_admin_sidemenu_links_for_reports', 'wpjobportal_addons_admin_sidemenu_links_for_message', 'wpjobportal_addons_admin_sidemenu_package', 'wpjobportal_addons_admin_sidemenu_links_for_folder', 'wpjobportal_addons_admin_sidemenu_links_for_tags') as $wpjobportal_legacy_hook) {
    do_action($wpjobportal_legacy_hook, $wpjobportal_controller, $wpjobportal_layout);
}
$wpjobportal_legacy_links = trim(ob_get_clean());
if ($wpjobportal_legacy_links !== '') : ?>
    <div class="wjpm-grp wjpm-legacy">
        <h6><?php echo esc_html(__('More add-ons', 'wp-job-portal')); ?></h6>
        <ul class="wpjobportaladmin-sidebar-menu"><?php echo $wpjobportal_legacy_links; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup printed by add-on callbacks, as before ?></ul>
    </div>
<?php endif; ?>
    <div class="wjpm-foot">
        <button type="button" class="wjpm-toggle" id="wpjobportaladmin-menu-toggle" title="<?php echo esc_attr(__('Collapse or expand the menu', 'wp-job-portal')); ?>">
            <?php echo WPJOBPORTAL_Admin_Menu_Service::icon('collapse'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup ?>
            <span class="wjpm-lbl"><?php echo esc_html(__('Collapse', 'wp-job-portal')); ?></span>
        </button>
        <a class="<?php echo ($wpjobportal_controller === 'wpjobportal' && $wpjobportal_layout === 'help') ? 'cur' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal&wpjobportallt=help')); ?>" title="<?php echo esc_attr(__('Help & Docs', 'wp-job-portal')); ?>">
            <?php echo WPJOBPORTAL_Admin_Menu_Service::icon('help'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup ?>
            <span class="wjpm-lbl"><?php echo esc_html(__('Help & Docs', 'wp-job-portal')); ?></span>
        </a>
        <span class="wjpm-ver"><?php echo esc_html(sprintf(/* translators: %s: version */ __('Version %s', 'wp-job-portal'), WPJOBPORTAL_VERSION)); ?></span>
    </div>
</nav>
<?php
// Every page in the menu, for the jump-to-page search.
$wpjobportal_jump = array();
foreach ($wpjobportal_sections as $wpjobportal_section) {
    if (empty($wpjobportal_section['subs'])) {
        $wpjobportal_jump[] = array('t' => $wpjobportal_section['label'], 'p' => '', 'u' => WPJOBPORTAL_Admin_Menu_Service::link($wpjobportal_section));
    }
    foreach ($wpjobportal_section['subs'] as $wpjobportal_sub) {
        if (empty($wpjobportal_sub['only_when_current'])) {
            $wpjobportal_jump[] = array('t' => $wpjobportal_sub['label'], 'p' => $wpjobportal_section['label'], 'u' => WPJOBPORTAL_Admin_Menu_Service::link($wpjobportal_sub));
        }
        foreach (isset($wpjobportal_sub['third']) ? $wpjobportal_sub['third'] : array() as $wpjobportal_third) {
            $wpjobportal_jump[] = array('t' => $wpjobportal_third['label'], 'p' => $wpjobportal_section['label'] . ' › ' . $wpjobportal_sub['label'], 'u' => WPJOBPORTAL_Admin_Menu_Service::link($wpjobportal_third));
        }
    }
}
$wpjobportal_jump[] = array('t' => __('Help & Docs', 'wp-job-portal'), 'p' => '', 'u' => admin_url('admin.php?page=wpjobportal&wpjobportallt=help'));
$wpjobportal_menu_js_script = 'window.wpjobportalMenuPages = ' . wp_json_encode($wpjobportal_jump) . ';
    window.wpjobportalMenuText = ' . wp_json_encode(array('none' => __('Nothing matches', 'wp-job-portal'), 'pages' => __('Pages', 'wp-job-portal'), 'searching' => __('Searching jobs and people…', 'wp-job-portal'))) . ';
    window.wpjobportalMenuSearch = ' . wp_json_encode(array('url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('wpjobportal_admin_search'))) . ';
    jQuery(function ($) {
        var pageWrapper = $("#wpjobportaladmin-wrapper");
        $(".wjpm-toggle").on("click", function (e) {
            e.preventDefault();
            // Phones (2026-11-20): the menu starts closed and the burger opens it, without
            // touching the desktop wide/narrow choice.
            if (window.matchMedia && window.matchMedia("(max-width: 782px)").matches) {
                var open = !pageWrapper.hasClass("wjpm-m-open");
                pageWrapper.toggleClass("wjpm-m-open", open);
                $(".wjpm-burger").attr("aria-expanded", open ? "true" : "false");
                return;
            }
            var wide = !pageWrapper.hasClass("menu-collasped-active");
            pageWrapper.toggleClass("menu-collasped-active", wide);
            document.cookie = "wpjobportaladmin_menu_mini=" + (wide ? "0" : "1") + "; expires=Sat, 01 Jan 2050 00:00:00 UTC; path=/";
        });
        $(".wjpm .wjpm-chev").on("click", function () {
            var sec = $(this).closest(".wjpm-sec");
            sec.toggleClass("open");
            $(this).attr("aria-expanded", sec.hasClass("open") ? "true" : "false");
        });

        // Search: pages of the menu at once, then jobs, companies, resumes and
        // people from the server. Every word must appear, in any order.
        var $q = $("#wjpm-q"), $res = $("#wjpm-results"), pages = [], records = [], hits = [], at = 0, timer = null, asked = "";
        function render(loading) {
            hits = pages.map(function (p) { return $.extend({ g: window.wpjobportalMenuText.pages }, p); }).concat(records);
            at = 0;
            $res.empty();
            var group = "";
            hits.forEach(function (p, i) {
                if (p.g !== group) { group = p.g; $res.append($("<div class=\"wjpm-grp-h\"></div>").text(group)); }
                var $a = $("<a role=\"option\"></a>").attr("href", p.u).toggleClass("on", i === 0);
                $a.append($("<span></span>").text(p.t));
                if (p.p) { $a.append($("<small></small>").text(p.p)); }
                $res.append($a);
            });
            if (loading) { $res.append($("<div class=\"wjpm-none\"></div>").text(window.wpjobportalMenuText.searching)); }
            else if (!hits.length) { $res.append($("<div class=\"wjpm-none\"></div>").text(window.wpjobportalMenuText.none)); }
            $res.prop("hidden", false); $q.attr("aria-expanded", "true");
            place();
        }
        // The list is fixed to the window, under the search box (top right of the page).
        function place() {
            if ($res.prop("hidden")) { return; }
            var box = $q.closest(".wjpm-search")[0].getBoundingClientRect(), vw = document.documentElement.clientWidth;
            var width = Math.max(box.width + 2, Math.min(460, vw - 16));
            var left = document.dir === "rtl" ? box.right + 1 - width : box.left - 1;
            $res.css({ top: box.bottom + 6, left: Math.max(8, Math.min(left, vw - width - 8)), width: width });
        }
        $(window).on("resize scroll", place);
        function draw() {
            var text = $q.val().trim(), words = text.toLowerCase().split(/\s+/).filter(Boolean);
            clearTimeout(timer);
            records = [];
            if (!words.length) { pages = []; hits = []; $res.prop("hidden", true).empty(); $q.attr("aria-expanded", "false"); return; }
            pages = window.wpjobportalMenuPages.filter(function (p) {
                var hay = (p.p + " " + p.t).toLowerCase();
                return words.every(function (w) { return hay.indexOf(w) !== -1; });
            }).slice(0, 6);
            var ask = words.join("").length >= 2;
            render(ask);
            if (!ask) { return; }
            timer = setTimeout(function () {
                asked = text;
                $.getJSON(window.wpjobportalMenuSearch.url, { action: "wpjobportal_admin_search", nonce: window.wpjobportalMenuSearch.nonce, q: text }).done(function (r) {
                    if (asked !== $q.val().trim()) { return; }
                    records = (r && r.success && r.data) ? r.data : [];
                    render(false);
                }).fail(function () { if (asked === $q.val().trim()) { render(false); } });
            }, 250);
        }
        $q.on("input", draw).on("keydown", function (e) {
            if (e.key === "ArrowDown" || e.key === "ArrowUp") {
                e.preventDefault();
                if (!hits.length) { return; }
                at = (at + (e.key === "ArrowDown" ? 1 : hits.length - 1)) % hits.length;
                var $on = $res.children("a").removeClass("on").eq(at).addClass("on"); if ($on[0] && $on[0].scrollIntoView) { $on[0].scrollIntoView({ block: "nearest" }); }
            } else if (e.key === "Enter" && hits.length) {
                e.preventDefault(); window.location.href = hits[at].u;
            } else if (e.key === "Escape") {
                $q.val(""); draw(); $q.blur();
            }
        }).on("blur", function () { setTimeout(function () { $res.prop("hidden", true); }, 150); });
        // "/" jumps to the search (Ctrl K belongs to the WordPress command palette).
        $(document).on("keydown", function (e) {
            if (e.key !== "/" || e.ctrlKey || e.metaKey || e.altKey) { return; }
            var t = e.target, tag = t && t.tagName ? t.tagName.toLowerCase() : "";
            if (tag === "input" || tag === "textarea" || tag === "select" || (t && t.isContentEditable)) { return; }
            if (!$q.length) { return; }
            e.preventDefault();
            $q.trigger("focus");
        });
        $(document).on("click", function (e) {
            if (!$(e.target).closest(".wjpm-new").length) { $(".wjpm-new").removeAttr("open"); }
            if (!$(e.target).closest(".wjpl-bell").length) { $(".wjpl-bell").removeAttr("open"); }
        });
        $(document).on("keydown", function (e) {
            if (e.key === "Escape" && $(".wjpl-bell[open]").length) { $(".wjpl-bell").removeAttr("open").children("summary").trigger("focus"); }
        });

        // Frame A: the WordPress menu is always shown. Undo the old full-screen mode for
        // anyone who had switched it on.
        $("body").removeClass("wjpm-focus");
        try { window.localStorage.removeItem("wpjobportal_focus"); } catch (err) {}

        // Folding groups (Website, Setup, System start folded); the choice is kept in a cookie.
        $(".wjpm .wjpm-gtoggle").on("click", function () {
            var $grp = $(this).closest(".wjpm-grp"), folded = !$grp.hasClass("wjpm-folded");
            $grp.toggleClass("wjpm-folded", folded);
            $(this).attr("aria-expanded", folded ? "false" : "true");
            var list = $(".wjpm .wjpm-grp.wjpm-folded").map(function () { return $(this).data("group"); }).get();
            document.cookie = "wpjobportaladmin_menu_folded=" + encodeURIComponent(list.join(".")) + "; expires=Sat, 01 Jan 2050 00:00:00 UTC; path=/; SameSite=Lax";
        });

        var $bell = $(".wjpf-topsearch .wjpl-bell");

        // Notices printed above the page by WordPress and other plugins go into the bell.
        // WordPress update notices are left out (the black bar shows them); the
        // plugin email warning stays on the page as a slim red line at the top.
        var $body = $("#wpbody-content"), $data = $("#wpjobportaladmin-data");
        if ($data.length) {
            $body.children(".update-nag").hide();
            $body.children(".wpjobportal-mail-notice").prependTo($data);
            // The plugin flash message after a save, delete or publish ("Job type has been saved")
            // answers what the admin just did: it stays on the page, at the top of the content.
            $body.children(".frontend").addClass("wjpl-flash").prependTo($data);
            var $notices = $body.children(".notice, .updated, .error").not(".inline, .hidden, .update-nag, .wpjobportal-mail-notice, .frontend");
            if ($notices.length && $bell.length) {
                var $box = $bell.find(".wjpl-bell-notices");
                $box.find(".wjpl-bell-nlist").append($notices);
                $box.prop("hidden", false);
                $bell.find("[data-empty]").prop("hidden", true);
                var n = (parseInt($bell.data("count"), 10) || 0) + $notices.length, $sum = $bell.children("summary");
                var $n = $sum.find(".wjpl-bell-n");
                if (!$n.length) { $n = $("<span class=\"wjpl-bell-n\" aria-hidden=\"true\"></span>").appendTo($sum); }
                $n.text(n > 99 ? "99+" : String(n));
                $sum.attr("aria-label", $bell.data("label") + " (" + n + ")");
            }
        } else {
            // No content area to move them into: show the notices where WordPress printed them
            // (the stylesheet hides them there on plugin pages, so they do not flash full width first).
            $("body").addClass("wjpl-notices-free");
        }
    });
';
wp_add_inline_script('wpjobportal-menu-handle', $wpjobportal_menu_js_script);
?>
