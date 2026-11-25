<?php
if (!defined('ABSPATH')) {
    die('Restricted Access');
}
/*
 * Help (owner picked option B, 2026-11-20): actions in the title row, three
 * "Start here" videos, then one card with the topic list on the left and the
 * videos on the right, searchable across every topic. The same 38 videos as
 * before, regrouped from 12 headings into 9 topics.
 */
WPJOBPORTAL_Admin_List_UI::enqueue();

$wpjobportal_help_youtube = 'https://www.youtube.com/channel/UCk_qYTzV6gusKmMHxTrgU2Q';
$wpjobportal_help_ticket = 'https://wpjobportal.com/support/';

// Topic => list of array(title, YouTube video id).
$wpjobportal_help_topics = array(
    'start' => array(__('Getting Started', 'wp-job-portal'), array(
        array(__('Plugin Walkthrough', 'wp-job-portal'), 'UmO6EwsNMZo'),
        array(__('How to Set Up WP Job Portal', 'wp-job-portal'), 'eHUMwjFuV2I'),
        array(__('Theme Installation', 'wp-job-portal'), 'qZyfgDAtCX0'),
    )),
    'jobs' => array(__('Jobs', 'wp-job-portal'), array(
        array(__('Add a Job', 'wp-job-portal'), 'F0j8iDirJGU'),
        array(__('Copy a Job', 'wp-job-portal'), 'zU10SjrwgAM'),
        array(__('Featured Jobs', 'wp-job-portal'), 'PrBB2Znkfu4'),
        array(__('Shortlist Jobs', 'wp-job-portal'), 'WgAdjOC7Uoo'),
        array(__('Visitor Creates a Job', 'wp-job-portal'), 'xx2VWlbwuGw'),
        array(__('Job Alerts', 'wp-job-portal'), 'iaYjzbceigg'),
        array(__('Tell a Friend', 'wp-job-portal'), 'DRNLvfBsbSs'),
        array(__('Apply as a Visitor', 'wp-job-portal'), 'YiDasKFGhjY'),
    )),
    'resumes' => array(__('Resumes', 'wp-job-portal'), array(
        array(__('Add a Resume', 'wp-job-portal'), 'Fy6eWUya2GY'),
        array(__('Featured Resumes', 'wp-job-portal'), 'RQteSRpy5gM'),
        array(__('Advanced Resume', 'wp-job-portal'), 'B1YoPITnjPY'),
        array(__('Resume Search', 'wp-job-portal'), 'WvwHLsg5XGk'),
        array(__('Resume Actions', 'wp-job-portal'), '-QgsW3YL7F4'),
    )),
    'resumedata' => array(__('Resume Data', 'wp-job-portal'), array(
        array(__('PDF', 'wp-job-portal'), 'lIaJhOr4fX8'),
        array(__('Export (CSV)', 'wp-job-portal'), 'G-uwkNg5Za4'),
        array(__('Print', 'wp-job-portal'), 'Ao_9ald1Z4g'),
    )),
    'companies' => array(__('Companies', 'wp-job-portal'), array(
        array(__('Create a Company', 'wp-job-portal'), 'm9dp0EzzIdI'),
        array(__('Featured Companies', 'wp-job-portal'), 'ShHfBG516NM'),
    )),
    'settings' => array(__('Settings and Add-Ons', 'wp-job-portal'), array(
        array(__('Credit System', 'wp-job-portal'), '_BLvpMvnUis'),
        array(__('Slugs', 'wp-job-portal'), 'E8bKqHEK2zY'),
        array(__('Captcha', 'wp-job-portal'), '9DyCo7sh2ng'),
        array(__('Install Add-Ons', 'wp-job-portal'), 'VW4KqwDoWNw'),
    )),
    'system' => array(__('System', 'wp-job-portal'), array(
        array(__('Activity Log and System Errors', 'wp-job-portal'), 'MZKv9jltC9M'),
        array(__('Reports', 'wp-job-portal'), '0kj6JmMbZsk'),
        array(__('Shortcodes', 'wp-job-portal'), 'ySAb0uKgxLk'),
    )),
    'fields' => array(__('Custom Fields and Social', 'wp-job-portal'), array(
        array(__('Custom Fields', 'wp-job-portal'), 'JVWShD3SeuQ'),
        array(__('Social Share', 'wp-job-portal'), 'Xw88w-21VWQ'),
    )),
    'more' => array(__('More Tools', 'wp-job-portal'), array(
        array(__('Widget Settings', 'wp-job-portal'), 'wC7g6ELwMGE'),
        array(__('Tags', 'wp-job-portal'), 'hE6-blhggeg'),
        array(__('RSS', 'wp-job-portal'), '_m2Y2WuvzN8'),
        array(__('Folders', 'wp-job-portal'), 'hLj8fsgwE6E'),
        array(__('Departments', 'wp-job-portal'), 'HNopX7oU6NU'),
        array(__('Colour Manager', 'wp-job-portal'), 'ERjwnU7ps98'),
        array(__('Address Data', 'wp-job-portal'), 'N2PqbNOtqs4'),
    )),
);
$wpjobportal_help_starts = array(
    array(__('Plugin Walkthrough', 'wp-job-portal'), __('A tour of everything WP Job Portal does.', 'wp-job-portal'), 'UmO6EwsNMZo'),
    array(__('How to Set Up WP Job Portal', 'wp-job-portal'), __('Pages, settings and your first job.', 'wp-job-portal'), 'eHUMwjFuV2I'),
    array(__('Theme Installation', 'wp-job-portal'), __('Make the job board match your site.', 'wp-job-portal'), 'qZyfgDAtCX0'),
);
// C43 (2026-11-23): one line icon per Start Here card (fixed SVG markup, no external images): compass, gear, palette.
$wpjobportal_help_step_icons = array(
    '<circle cx="12" cy="12" r="10"/><path d="M16.24 7.76l-2.12 6.36-6.36 2.12 2.12-6.36z"/>',
    '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
    '<circle cx="13.5" cy="6.5" r="1" fill="currentColor"/><circle cx="17.5" cy="10.5" r="1" fill="currentColor"/><circle cx="8.5" cy="7.5" r="1" fill="currentColor"/><circle cx="6.5" cy="12.5" r="1" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.93 0 1.65-.75 1.65-1.69 0-.44-.18-.84-.44-1.13-.29-.29-.44-.65-.44-1.13a1.64 1.64 0 0 1 1.67-1.67h2c3.05 0 5.55-2.5 5.55-5.55C21.97 6.01 17.46 2 12 2z"/>',
);
$wpjobportal_help_total = 0;
foreach ($wpjobportal_help_topics as $wpjobportal_help_topic) {
    $wpjobportal_help_total += count($wpjobportal_help_topic[1]);
}
$wpjobportal_help_first = 'jobs'; // opens on Jobs, as in the mockup
$wpjobportal_help_video_url = function ($id) {
    return 'https://www.youtube.com/watch?v=' . rawurlencode($id);
};
$wpjobportal_help_new_tab = '<span class="screen-reader-text">' . esc_html__('(opens in a new tab)', 'wp-job-portal') . '</span>';
$wpjobportal_help_play = '<svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>';

wp_add_inline_script('wpjobportal-admin-list', '(function () {
    var root = document.getElementById("wjhp-guides");
    if (!root) { return; }
    var buttons = root.querySelectorAll(".wjhp-topic");
    var rows = root.querySelectorAll(".wjhp-video");
    var title = root.querySelector(".wjhp-pane-title");
    var empty = root.querySelector(".wjhp-nomatch");
    var emptyWord = root.querySelector(".wjhp-nomatch-q");
    var search = root.querySelector(".wjhp-search input");
    var text = ' . wp_json_encode(array(
        /* translators: %s: search words */
        'one' => __('1 video for “%s”', 'wp-job-portal'),
        /* translators: 1: number of videos, 2: search words */
        'many' => __('%1$d videos for “%2$s”', 'wp-job-portal'),
    )) . ';
    var topic = root.getAttribute("data-first");
    function show() {
        var q = search.value.toLowerCase().trim();
        var mixed = q !== "" || topic === "all";
        var n = 0;
        Array.prototype.forEach.call(rows, function (row) {
            var on = q !== ""
                ? (row.getAttribute("data-title") + " " + row.getAttribute("data-topic-name")).toLowerCase().indexOf(q) !== -1
                : (topic === "all" || row.getAttribute("data-topic") === topic);
            row.hidden = !on;
            row.classList.toggle("is-mixed", mixed);
            if (on) { n++; }
        });
        Array.prototype.forEach.call(buttons, function (b) {
            b.setAttribute("aria-pressed", q === "" && b.getAttribute("data-topic") === topic ? "true" : "false");
        });
        if (q !== "") {
            var w = search.value.trim();
            title.textContent = n === 1 ? text.one.replace("%s", function () { return w; }) : text.many.replace("%1$d", String(n)).replace("%2$s", function () { return w; });
        } else {
            var cur = root.querySelector(".wjhp-topic[data-topic=\"" + topic + "\"] .wjhp-topic-l");
            title.textContent = cur ? cur.textContent : "";
        }
        empty.hidden = n !== 0;
        emptyWord.textContent = search.value.trim();
    }
    Array.prototype.forEach.call(buttons, function (b) {
        b.addEventListener("click", function () {
            topic = b.getAttribute("data-topic");
            search.value = "";
            show();
        });
    });
    search.addEventListener("input", show);
    root.classList.add("is-ready");
    show();
})();');
?>
<!-- main wrapper -->
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <!-- left menu -->
    <div id="wpjobportaladmin-leftmenu">
        <?php WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <?php
            $wpjobportal_msgkey = WPJOBPORTALincluder::getJSModel('wpjobportal')->getMessagekey();
            WPJOBPORTALMessages::getLayoutMessage($wpjobportal_msgkey);
            WPJOBPORTAL_Admin_List_UI::page_head(
                __('Help', 'wp-job-portal'),
                /* translators: 1: number of videos, 2: number of topics */
                sprintf(__('Video guides and support · %1$d videos in %2$d topics', 'wp-job-portal'), $wpjobportal_help_total, count($wpjobportal_help_topics)),
                array(),
                array(
                    array('label' => __('Submit a Ticket', 'wp-job-portal'), 'url' => $wpjobportal_help_ticket, 'tone' => 'sec', 'external' => true),
                    array('label' => __('All Videos on YouTube', 'wp-job-portal'), 'url' => $wpjobportal_help_youtube, 'tone' => 'pri', 'external' => true),
                )
            );
        ?>
        <div class="wjpl wjhp">
            <section class="wjhp-start" aria-labelledby="wjhp-start-h">
                <h2 id="wjhp-start-h" class="wjhp-h2"><?php echo esc_html__('Start Here', 'wp-job-portal'); ?></h2>
                <div class="wjhp-start-grid">
                    <?php foreach ($wpjobportal_help_starts as $wpjobportal_i => $wpjobportal_start) : ?>
                        <a class="wjhp-step" href="<?php echo esc_url($wpjobportal_help_video_url($wpjobportal_start[2])); ?>" target="_blank" rel="noopener noreferrer">
                            <span class="wjhp-step-art wjhp-step-art-<?php echo esc_attr($wpjobportal_i + 1); ?>" aria-hidden="true"><?php if (isset($wpjobportal_help_step_icons[$wpjobportal_i])) : ?><svg class="wjhp-step-icon" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><?php echo $wpjobportal_help_step_icons[$wpjobportal_i]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup ?></svg><?php endif; ?><span class="wjhp-step-play"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span></span>
                            <span class="wjhp-step-body">
                                <span class="wjhp-step-n"><?php echo esc_html(sprintf(/* translators: %d: step number */ __('Step %d', 'wp-job-portal'), $wpjobportal_i + 1)); ?></span>
                                <span class="wjhp-step-t"><?php echo esc_html($wpjobportal_start[0]); ?></span>
                                <span class="wjhp-step-d"><?php echo esc_html($wpjobportal_start[1]); ?></span>
                            </span>
                            <?php echo wp_kses_post($wpjobportal_help_new_tab); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <section id="wjhp-guides" class="wjhp-guides" data-first="<?php echo esc_attr($wpjobportal_help_first); ?>" aria-label="<?php echo esc_attr__('All video guides', 'wp-job-portal'); ?>">
                <nav class="wjhp-topics" aria-label="<?php echo esc_attr__('Topics', 'wp-job-portal'); ?>">
                    <div class="wjhp-topics-h"><?php echo esc_html__('Topics', 'wp-job-portal'); ?></div>
                    <button type="button" class="wjhp-topic" data-topic="all" aria-pressed="false"><span class="wjhp-topic-l"><?php echo esc_html__('All Videos', 'wp-job-portal'); ?></span><span class="wjhp-topic-n"><?php echo esc_html(number_format_i18n($wpjobportal_help_total)); ?></span></button>
                    <?php foreach ($wpjobportal_help_topics as $wpjobportal_key => $wpjobportal_help_topic) : ?>
                        <button type="button" class="wjhp-topic" data-topic="<?php echo esc_attr($wpjobportal_key); ?>" aria-pressed="false"><span class="wjhp-topic-l"><?php echo esc_html($wpjobportal_help_topic[0]); ?></span><span class="wjhp-topic-n"><?php echo esc_html(number_format_i18n(count($wpjobportal_help_topic[1]))); ?></span></button>
                    <?php endforeach; ?>
                </nav>
                <div class="wjhp-pane">
                    <div class="wjhp-pane-head">
                        <h2 class="wjhp-h2 wjhp-pane-title" aria-live="polite"><?php echo esc_html__('All Videos', 'wp-job-portal'); ?></h2>
                        <label class="wjhp-search">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                            <span class="screen-reader-text"><?php echo esc_html__('Search all videos', 'wp-job-portal'); ?></span>
                            <input type="search" placeholder="<?php echo esc_attr__('Search all videos', 'wp-job-portal'); ?>" autocomplete="off">
                        </label>
                    </div>
                    <div class="wjhp-list">
                        <?php foreach ($wpjobportal_help_topics as $wpjobportal_key => $wpjobportal_help_topic) : ?>
                            <?php foreach ($wpjobportal_help_topic[1] as $wpjobportal_video) : ?>
                                <a class="wjhp-video" href="<?php echo esc_url($wpjobportal_help_video_url($wpjobportal_video[1])); ?>" target="_blank" rel="noopener noreferrer" data-topic="<?php echo esc_attr($wpjobportal_key); ?>" data-topic-name="<?php echo esc_attr($wpjobportal_help_topic[0]); ?>" data-title="<?php echo esc_attr($wpjobportal_video[0]); ?>">
                                    <span class="wjhp-video-icon" aria-hidden="true"><?php echo $wpjobportal_help_play; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup ?></span>
                                    <span class="wjhp-video-txt"><span class="wjhp-video-t"><?php echo esc_html($wpjobportal_video[0]); ?></span><span class="wjhp-video-topic"><?php echo esc_html($wpjobportal_help_topic[0]); ?></span></span>
                                    <span class="wjhp-video-go"><?php echo esc_html__('Watch on YouTube', 'wp-job-portal'); ?> <span aria-hidden="true">↗</span><?php echo wp_kses_post($wpjobportal_help_new_tab); ?></span>
                                </a>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                        <p class="wjhp-nomatch" hidden><?php
                            echo wp_kses(
                                sprintf(
                                    /* translators: 1: search words, 2: support link */
                                    __('No video matches “%1$s”. Try another word, or %2$s.', 'wp-job-portal'),
                                    '<span class="wjhp-nomatch-q"></span>',
                                    '<a href="' . esc_url($wpjobportal_help_ticket) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('submit a ticket', 'wp-job-portal') . '</a>'
                                ),
                                array('span' => array('class' => array()), 'a' => array('href' => array(), 'target' => array(), 'rel' => array()))
                            );
                        ?></p>
                    </div>
                </div>
            </section>

            <div class="wjhp-stuck">
                <span class="wjhp-stuck-icon" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 13v-1a8 8 0 0 1 16 0v1M4 13h3v5H4zM17 13h3v5h-3z"/></svg></span>
                <span class="wjhp-stuck-txt"><b><?php echo esc_html__('Still stuck?', 'wp-job-portal'); ?></b> <?php echo esc_html__('Send a ticket and the WP Job Portal team answers you.', 'wp-job-portal'); ?></span>
                <a class="wjhp-stuck-link" href="<?php echo esc_url($wpjobportal_help_ticket); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Submit a Ticket', 'wp-job-portal'); ?> <span aria-hidden="true">↗</span><?php echo wp_kses_post($wpjobportal_help_new_tab); ?></a>
            </div>
        </div>
    </div>
</div>
