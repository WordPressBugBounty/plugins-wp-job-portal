<?php

if (!defined('ABSPATH')) {
    die('Restricted Access');
}

/**
 * The parts every admin list shares in the redesign (design 4), with the Jobs
 * list as the reference: title row, status chips, sort list, pager and empty
 * state, plus the link builder that keeps the active filters.
 *
 * A list keeps its state in plain query values, so each part builds its links
 * from the page's current values and changes only what it is about.
 */
class WPJOBPORTAL_Admin_List_UI {

    /**
     * admin.php link for this list with the current filters, changed by $args.
     * Empty values are dropped and the page number resets unless given.
     *
     * @param string $page    The list's page slug.
     * @param array  $current The list's current filter values.
     * @param array  $args    Values to change (null removes one).
     * @return string
     */
    public static function url($page, $current, $args = array()) {
        $wpjobportal_query = array_merge((array) $current, array('pagenum' => null), $args);
        // Keep the "Rows per page" choice on every link of the list.
        if (!array_key_exists('per', $wpjobportal_query) && isset($_GET['per']) && in_array((string) wp_unslash($_GET['per']), array('10', '20', '50', '100'), true)) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display setting only
            $wpjobportal_query['per'] = (string) wp_unslash($_GET['per']);
        }
        // An unset filter is null, '' or 0 (ids); the string '0' is a real value (an approval status).
        $wpjobportal_query = array_filter($wpjobportal_query, function ($value) {
            return $value !== null && $value !== '' && $value !== 0;
        });
        return add_query_arg(array_map('rawurlencode', array('page' => $page) + $wpjobportal_query), admin_url('admin.php'));
    }

    /**
     * Title row: heading, a short count, the ⋯ menu of related pages and the
     * green Add New button.
     *
     * @param string $title
     * @param string $count_text
     * @param array  $more  [label => url] for the ⋯ menu.
     * @param array  $add   ['label' => .., 'url' => ..] or empty.
     */
    public static function title_row($title, $count_text, $more = array(), $add = array()) {
        ?>
        <div class="wjpl-head">
            <div class="wjpl-titles">
            <h1><?php echo esc_html($title); ?></h1>
            <?php if ($count_text !== '') : ?><span class="wjpl-count"><?php
                // The form note's "*" is shown in the same red as the * on each required field.
                if ($count_text === __('Fields marked * are required.', 'wp-job-portal')) {
                    echo wp_kses(str_replace('*', '<span class="wjpl-req">*</span>', esc_html($count_text)), array('span' => array('class' => array())));
                } else {
                    echo esc_html($count_text);
                }
            ?></span><?php endif; ?>
            </div>
            <div class="wjpl-acts">
                <?php if (!empty($more)) : ?>
                    <details class="wjpl-more">
                        <summary class="wjpl-iconbtn" aria-label="<?php echo esc_attr(__('More pages', 'wp-job-portal')); ?>" title="<?php echo esc_attr(__('More', 'wp-job-portal')); ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
                        </summary>
                        <div class="wjpl-menu" role="menu">
                            <?php foreach ($more as $wpjobportal_label => $wpjobportal_url) : ?>
                                <a role="menuitem" href="<?php echo esc_url($wpjobportal_url); ?>"><?php echo esc_html($wpjobportal_label); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endif; ?>
                <?php
                // One button (url, label, tone) or a list of them. Green with + = create
                // something new; 'tone' => 'pri' = indigo main action (owner 2026-11-19);
                // 'tone' => 'sec' = white. 'external' => true opens a new tab with a ↗ mark.
                $wpjobportal_buttons = empty($add) ? array() : (isset($add[0]) ? $add : array($add));
                foreach ($wpjobportal_buttons as $wpjobportal_button) :
                    $wpjobportal_tone = isset($wpjobportal_button['tone']) ? $wpjobportal_button['tone'] : 'add';
                    $wpjobportal_tone_class = $wpjobportal_tone === 'pri' ? 'wjpl-btn-pri' : ($wpjobportal_tone === 'sec' ? 'wjpl-btn-sec' : 'wjpl-btn-add');
                    $wpjobportal_external = !empty($wpjobportal_button['external']);
                    ?>
                    <a class="wjpl-btn <?php echo esc_attr($wpjobportal_tone_class); ?>" href="<?php echo esc_url($wpjobportal_button['url']); ?>"<?php echo $wpjobportal_external ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                        <?php if ($wpjobportal_tone === 'add') : ?><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><?php endif; ?>
                        <?php echo esc_html($wpjobportal_button['label']); ?>
                        <?php if ($wpjobportal_external) : ?><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg><span class="screen-reader-text"><?php echo esc_html__('(opens in a new tab)', 'wp-job-portal'); ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Status chips with counts. Each chip is a link, so it works without
     * script and can be opened in a new tab.
     *
     * @param array  $views   [key => [label, colour or '']].
     * @param array  $counts  [key => n].
     * @param string $current Current view key.
     * @param callable $link  function ($key): url.
     */
    public static function chips($views, $counts, $current, $link) {
        foreach ($views as $wpjobportal_key => $wpjobportal_view) {
            list($wpjobportal_label, $wpjobportal_colour) = $wpjobportal_view;
            $wpjobportal_on = $wpjobportal_key === $current;
            ?>
            <a class="wjpl-chip" href="<?php echo esc_url($link($wpjobportal_key)); ?>"<?php echo $wpjobportal_on ? ' aria-current="true"' : ''; ?>>
                <?php if ($wpjobportal_colour !== '') : ?><span class="wjpl-dot" style="background:<?php echo esc_attr($wpjobportal_colour); ?>"></span><?php endif; ?>
                <?php echo esc_html($wpjobportal_label); ?>
                <span class="wjpl-c"><?php echo esc_html(number_format_i18n(isset($counts[$wpjobportal_key]) ? $counts[$wpjobportal_key] : 0)); ?></span>
            </a>
            <?php
        }
    }

    /**
     * Sort list. Changing it reloads the list (script), with a button for
     * browsers without script.
     *
     * @param array  $options [value => label], value is "key|1" or "key|-1".
     * @param string $current
     */
    public static function sort_select($options, $current) {
        ?>
        <label class="wjpl-sort"><span class="wjpl-sort-l"><?php echo esc_html(__('Sort', 'wp-job-portal')); ?></span>
            <select class="wjpl-sel" name="sort" data-wjpl-autosubmit aria-label="<?php echo esc_attr(__('Sort by', 'wp-job-portal')); ?>">
                <?php foreach ($options as $wpjobportal_value => $wpjobportal_label) : ?>
                    <option value="<?php echo esc_attr($wpjobportal_value); ?>"<?php selected($current, $wpjobportal_value); ?>><?php echo esc_html($wpjobportal_label); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php
    }

    /**
     * Footer: "Showing a–b of n" and the pager.
     *
     * @param int      $total
     * @param string   $noun_plural e.g. "jobs".
     * @param callable $link  function ($page): url.
     */
    public static function footer($total, $noun_plural, $link) {
        if ((int) $total === 0) {
            return; // the empty state already says there is nothing
        }
        $wpjobportal_limit = max(1, WPJOBPORTALpagination::getLimit());
        $wpjobportal_current = max(1, (int) WPJOBPORTALpagination::$_currentpage);
        $wpjobportal_pages = max(1, (int) ceil($total / $wpjobportal_limit));
        $wpjobportal_first = $total ? (($wpjobportal_current - 1) * $wpjobportal_limit) + 1 : 0;
        $wpjobportal_last = min($total, $wpjobportal_current * $wpjobportal_limit);
        if ($wpjobportal_first > $total) {
            // A page number past the end (an old link, a changed filter).
            $wpjobportal_first = $wpjobportal_last = 0;
        }
        ?>
        <div class="wjpl-foot">
            <span><?php
                if ((int) $total === 1) {
                    // The noun is passed in the plural only ("1 jobs"), so one result goes without it
                    echo esc_html(__('Showing 1 of 1', 'wp-job-portal'));
                } else {
                    /* translators: 1: first row shown, 2: last row shown, 3: total, 4: what is listed, e.g. jobs */
                    echo esc_html(sprintf(__('Showing %1$s–%2$s of %3$s %4$s', 'wp-job-portal'), number_format_i18n($wpjobportal_first), number_format_i18n($wpjobportal_last), number_format_i18n($total), $noun_plural));
                }
            ?></span>
            <?php if ($wpjobportal_pages > 1) : ?>
                <nav class="wjpl-pager" aria-label="<?php echo esc_attr(__('Pages', 'wp-job-portal')); ?>">
                    <?php if ($wpjobportal_current > 1) : ?>
                        <a href="<?php echo esc_url($link($wpjobportal_current - 1)); ?>" aria-label="<?php echo esc_attr(__('Previous page', 'wp-job-portal')); ?>">‹</a>
                    <?php else : ?><span class="wjpl-off" aria-hidden="true">‹</span><?php endif; ?>
                    <?php foreach (self::page_numbers($wpjobportal_current, $wpjobportal_pages) as $wpjobportal_page) : ?>
                        <?php if ($wpjobportal_page === 0) : ?>
                            <span class="wjpl-gap" aria-hidden="true">…</span>
                        <?php elseif ($wpjobportal_page === $wpjobportal_current) : ?>
                            <span class="wjpl-on" aria-current="page"><?php echo esc_html(number_format_i18n($wpjobportal_page)); ?></span>
                        <?php else : ?>
                            <a href="<?php echo esc_url($link($wpjobportal_page)); ?>"><?php echo esc_html(number_format_i18n($wpjobportal_page)); ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($wpjobportal_current < $wpjobportal_pages) : ?>
                        <a href="<?php echo esc_url($link($wpjobportal_current + 1)); ?>" aria-label="<?php echo esc_attr(__('Next page', 'wp-job-portal')); ?>">›</a>
                    <?php else : ?><span class="wjpl-off" aria-hidden="true">›</span><?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Empty state.
     *
     * @param string $title
     * @param string $text
     * @param array  $actions [label => url]
     */
    public static function empty_state($title, $text, $actions = array()) {
        ?>
        <div class="wjpl-empty">
            <b><?php echo esc_html($title); ?></b>
            <?php echo esc_html($text); ?>
            <?php if (!empty($actions)) : ?>
                <div class="wjpl-empty-acts">
                    <?php foreach ($actions as $wpjobportal_label => $wpjobportal_url) : ?>
                        <a class="wjpl-btn wjpl-btn-sec" href="<?php echo esc_url($wpjobportal_url); ?>"><?php echo esc_html(self::title_case($wpjobportal_label)); ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Frame A: the small grey breadcrumb line above a screen's title, shown only
     * on pages two or more levels deep (e.g. "Jobs › Job types"). The bell lives
     * in the plugin menu now, and there is no top strip or full-screen button.
     *
     * Every redesigned screen calls this, so it also brings the shared list CSS
     * and script.
     *
     * @param array $crumbs List of array('label' => .., 'url' => ..); the last is the current page.
     */
    public static function top_bar($crumbs) {
        self::enqueue();
        // 2026-11-19 (owner): no breadcrumb on the Dashboard overview - it is the top page.
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which screen this is
        $layout = isset($_GET['wpjobportallt']) ? sanitize_key(wp_unslash($_GET['wpjobportallt'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which screen this is
        if ($page === 'wpjobportal' && ($layout === '' || $layout === 'controlpanel')) {
            return;
        }
        $crumbs = array_values(array_filter((array) $crumbs, function ($crumb) {
            return is_array($crumb) && isset($crumb['label']) && (string) $crumb['label'] !== '';
        }));
        if (count($crumbs) < 2) {
            return;
        }
        $last = count($crumbs) - 1;
        ?>
        <nav class="wjpl-crumbline" aria-label="<?php echo esc_attr(__('Breadcrumb', 'wp-job-portal')); ?>">
            <?php foreach ($crumbs as $wpjobportal_i => $wpjobportal_crumb) : ?>
                <?php if ($wpjobportal_i > 0) : ?><span class="wjpl-crumbsep" aria-hidden="true">›</span><?php endif; ?>
                <?php if ($wpjobportal_i === $last) : ?>
                    <span aria-current="page"><?php echo esc_html($wpjobportal_crumb['label']); ?></span>
                <?php elseif (!empty($wpjobportal_crumb['url'])) : ?>
                    <a href="<?php echo esc_url($wpjobportal_crumb['url']); ?>"><?php echo esc_html($wpjobportal_crumb['label']); ?></a>
                <?php else : ?>
                    <span><?php echo esc_html($wpjobportal_crumb['label']); ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <?php
    }

    /**
     * The notifications bell: approvals waiting and applications of the last
     * seven days, from the menu's cached counts. The number is their total.
     */
    public static function bell() {
        // Security (2.9.2, Patchstack 40801): admin data, only for a user allowed to open the WP Job Portal admin.
        if (!WPJOBPORTALincluder::current_user_can_see_admin()) {
            return;
        }
        $wpjobportal_counts = WPJOBPORTAL_Admin_Menu_Service::counts();
        $wpjobportal_items = array();
        $wpjobportal_waiting = array();
        $wpjobportal_approvals = 0;
        foreach (WPJOBPORTAL_Admin_Menu_Service::approval_queues() as $wpjobportal_key => $wpjobportal_queue) {
            $wpjobportal_n = isset($wpjobportal_counts['approvals_' . $wpjobportal_key]) ? (int) $wpjobportal_counts['approvals_' . $wpjobportal_key] : 0;
            if ($wpjobportal_n > 0) {
                $wpjobportal_waiting[] = $wpjobportal_queue['label'] . ' ' . $wpjobportal_n;
                $wpjobportal_approvals += $wpjobportal_n;
            }
        }
        if ($wpjobportal_approvals > 0) {
            $wpjobportal_items[] = array(
                'kind' => 'approval',
                /* translators: %d: number of items waiting for approval */
                'title' => sprintf(_n('%d waiting for approval', '%d waiting for approval', $wpjobportal_approvals, 'wp-job-portal'), $wpjobportal_approvals),
                'sub' => implode(' · ', $wpjobportal_waiting),
                'url' => admin_url('admin.php?page=wpjobportal_approvals'),
            );
        }
        $wpjobportal_new = isset($wpjobportal_counts['new_applications']) ? (int) $wpjobportal_counts['new_applications'] : 0;
        if ($wpjobportal_new > 0) {
            // The site's date format (Settings › General), as on the lists.
            $wpjobportal_format = get_option('date_format');
            foreach (WPJOBPORTAL_Admin_Menu_Service::recent_applications() as $wpjobportal_row) {
                $wpjobportal_items[] = array(
                    'kind' => 'application',
                    'title' => __('New Application', 'wp-job-portal'),
                    /* translators: 1: candidate name, 2: job title */
                    'sub' => sprintf(__('%1$s applied to %2$s', 'wp-job-portal'), $wpjobportal_row['name'] !== '' ? $wpjobportal_row['name'] : __('A candidate', 'wp-job-portal'), (string) $wpjobportal_row['jobtitle']),
                    'date' => $wpjobportal_row['apply_date'] ? date_i18n($wpjobportal_format, strtotime($wpjobportal_row['apply_date'])) : '',
                    'url' => admin_url('admin.php?page=wpjobportal_jobapply&wpjobportallt=jobappliedresume&jobid=' . (int) $wpjobportal_row['jobid']),
                );
            }
        }
        $wpjobportal_total = $wpjobportal_approvals + $wpjobportal_new;
        $wpjobportal_label = $wpjobportal_total
            /* translators: %d: number of notifications */
            ? sprintf(_n('Notifications, %d new', 'Notifications, %d new', $wpjobportal_total, 'wp-job-portal'), $wpjobportal_total)
            : __('Notifications', 'wp-job-portal');
        ?>
        <details class="wjpl-bell" data-count="<?php echo esc_attr($wpjobportal_total); ?>" data-label="<?php echo esc_attr(__('Notifications', 'wp-job-portal')); ?>">
            <summary class="wjpl-ib" aria-label="<?php echo esc_attr($wpjobportal_label); ?>" title="<?php echo esc_attr(__('Notifications', 'wp-job-portal')); ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9a6 6 0 0 1 12 0c0 6 2 7 2 7H4s2-1 2-7M10 20a2 2 0 0 0 4 0"/></svg>
                <?php if ($wpjobportal_total) : ?><span class="wjpl-bell-n" aria-hidden="true"><?php echo esc_html($wpjobportal_total > 99 ? '99+' : (string) $wpjobportal_total); ?></span><?php endif; ?>
            </summary>
            <div class="wjpl-bell-pop">
                <?php // The inner box scrolls, so the rounded corners of the panel stay round (the scrollbar sits inside them). ?>
                <div class="wjpl-bell-scroll">
                <div class="wjpl-bell-h"><?php echo esc_html(__('Notifications', 'wp-job-portal')); ?></div>
                <?php if (!$wpjobportal_items) : ?>
                    <p class="wjpl-bell-none" data-empty><?php echo esc_html(__('Nothing new. No approvals are waiting and no one applied in the last seven days.', 'wp-job-portal')); ?></p>
                <?php endif; ?>
                <?php foreach ($wpjobportal_items as $wpjobportal_item) : ?>
                    <a class="wjpl-bell-it is-<?php echo esc_attr($wpjobportal_item['kind']); ?>" href="<?php echo esc_url($wpjobportal_item['url']); ?>">
                        <span class="wjpl-bell-k" aria-hidden="true"><?php echo WPJOBPORTAL_Admin_Menu_Service::icon($wpjobportal_item['kind'] === 'approval' ? 'check' : 'user'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup ?></span>
                        <span class="wjpl-bell-t">
                            <b><?php echo esc_html($wpjobportal_item['title']); ?></b>
                            <span><?php echo esc_html($wpjobportal_item['sub']); ?></span>
                            <?php if (!empty($wpjobportal_item['date'])) : ?><small><?php echo esc_html($wpjobportal_item['date']); ?></small><?php endif; ?>
                        </span>
                    </a>
                <?php endforeach; ?>
                <?php // Frame A: notices from WordPress and other plugins are moved in here by the menu script. ?>
                <div class="wjpl-bell-notices" hidden>
                    <div class="wjpl-bell-h wjpl-bell-sub"><?php echo esc_html(__('From WordPress and other plugins', 'wp-job-portal')); ?></div>
                    <div class="wjpl-bell-nlist"></div>
                </div>
                <?php if ($wpjobportal_new > 0) : ?>
                    <a class="wjpl-bell-all" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_jobapply&wpjobportallt=applications')); ?>">
                        <?php /* translators: %d: applications in the last seven days */ echo esc_html(sprintf(_n('See all applications (%d this week)', 'See all applications (%d this week)', $wpjobportal_new, 'wp-job-portal'), $wpjobportal_new)); ?>
                    </a>
                <?php endif; ?>
                </div>
            </div>
        </details>
        <?php
    }

    /**
     * Where an action goes afterwards: back to the list the admin came from
     * (filters kept) when the request names one of that list's own links,
     * otherwise the given default.
     *
     * @param string $page    The list's page slug, e.g. wpjobportal_job.
     * @param string $default admin.php path.
     * @return string
     */
    public static function return_url($page, $default) {
        // Raw, then URL-escaped: the text sanitizer behind getVar() strips the encoded
        // characters of a link (a space in a search became nothing).
        $wpjobportal_return = WPJOBPORTALrequest::raw('returnto');
        $wpjobportal_return = is_string($wpjobportal_return) ? esc_url_raw($wpjobportal_return) : '';
        if ($wpjobportal_return !== '' && strpos($wpjobportal_return, admin_url('admin.php')) === 0) {
            parse_str((string) wp_parse_url($wpjobportal_return, PHP_URL_QUERY), $wpjobportal_query);
            // Back to the list, or to Approvals when the action was taken there.
            if (isset($wpjobportal_query['page']) && in_array($wpjobportal_query['page'], array($page, 'wpjobportal_approvals'), true)) {
                return $wpjobportal_return;
            }
        }
        return esc_url_raw(admin_url($default));
    }

    /**
     * The Approvals tabs: Everything waiting, then one tab per active queue with
     * its count. Drawn on the Approvals page and above each queue screen.
     *
     * @param string $current Tab key ('all' or a queue key).
     */
    public static function approvals_tabs($current) {
        $wpjobportal_counts = WPJOBPORTAL_Admin_Menu_Service::counts();
        $wpjobportal_tabs = array('all' => array('label' => __('Everything Waiting', 'wp-job-portal'), 'url' => 'wpjobportal_approvals', 'n' => isset($wpjobportal_counts['approvals']) ? $wpjobportal_counts['approvals'] : 0));
        foreach (WPJOBPORTAL_Admin_Menu_Service::approval_queues() as $wpjobportal_key => $wpjobportal_queue) {
            $wpjobportal_tabs[$wpjobportal_key] = array('label' => $wpjobportal_queue['label'], 'url' => $wpjobportal_queue['url'], 'n' => isset($wpjobportal_counts['approvals_' . $wpjobportal_key]) ? $wpjobportal_counts['approvals_' . $wpjobportal_key] : 0);
        }
        ?>
        <nav class="wjpl-tabs" aria-label="<?php echo esc_attr(__('Approvals', 'wp-job-portal')); ?>">
            <?php foreach ($wpjobportal_tabs as $wpjobportal_key => $wpjobportal_tab) : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=' . $wpjobportal_tab['url'])); ?>"<?php echo $wpjobportal_key === $current ? ' aria-current="page"' : ''; ?>>
                    <?php echo esc_html($wpjobportal_tab['label']); ?><span class="wjpl-tab-n<?php echo $wpjobportal_tab['n'] ? ' wjpl-due' : ''; ?>"><?php echo esc_html(number_format_i18n($wpjobportal_tab['n'])); ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php
    }

    /**
     * Tabs for a page that combines several of today's screens (design 4):
     * Reports, Categories, Job attributes, Locations, Forms & fields,
     * Site mode (from the menu's third-level links), and Emails and AI (their pages).
     * Draws nothing on other pages, so screens can call it unconditionally.
     */
    public static function section_tabs() {
        $wpjobportal_sections = WPJOBPORTAL_Admin_Menu_Service::sections();
        $wpjobportal_current = WPJOBPORTAL_Admin_Menu_Service::current($wpjobportal_sections);
        $wpjobportal_tabs = array();
        $wpjobportal_on = -1;
        foreach ($wpjobportal_sections as $wpjobportal_section) {
            if ($wpjobportal_section['id'] !== $wpjobportal_current['section'] || $wpjobportal_current['sub'] < 0) {
                continue;
            }
            $wpjobportal_sub = $wpjobportal_section['subs'][$wpjobportal_current['sub']];
            if (!empty($wpjobportal_sub['third']) && count($wpjobportal_sub['third']) > 1) {
                $wpjobportal_tabs = $wpjobportal_sub['third'];
                $wpjobportal_on = $wpjobportal_current['third'];
                $wpjobportal_label = $wpjobportal_sub['label'];
            }
            // 2026-11-20 (owner, option B "one row, underline"): Emails, Reports, Licences and AI no longer repeat their
            // pages as a tab row - the left menu lists the same pages. The row stays only for third-level pages the
            // menu hides (Plans & credits, Locations …), drawn as underline tabs (wpjobportal-admin-list.css).
        }
        if (empty($wpjobportal_tabs)) {
            return;
        }
        ?>
        <nav class="wjpl-tabs" aria-label="<?php echo esc_attr($wpjobportal_label); ?>">
            <?php foreach ($wpjobportal_tabs as $wpjobportal_index => $wpjobportal_tab) : ?>
                <a href="<?php echo esc_url(WPJOBPORTAL_Admin_Menu_Service::link($wpjobportal_tab)); ?>"<?php echo $wpjobportal_index === $wpjobportal_on ? ' aria-current="page"' : ''; ?>><?php echo esc_html($wpjobportal_tab['label']); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php
    }

    /**
     * Breadcrumb from the menu: section › page › tab, the last without a link.
     * For the screens that keep their 2.7 body inside the new frame.
     *
     * @return array For top_bar().
     */
    public static function menu_crumbs() {
        $wpjobportal_sections = WPJOBPORTAL_Admin_Menu_Service::sections();
        $wpjobportal_current = WPJOBPORTAL_Admin_Menu_Service::current($wpjobportal_sections);
        $wpjobportal_crumbs = array();
        foreach ($wpjobportal_sections as $wpjobportal_section) {
            if ($wpjobportal_section['id'] !== $wpjobportal_current['section']) {
                continue;
            }
            $wpjobportal_first = !empty($wpjobportal_section['subs']) ? reset($wpjobportal_section['subs']) : null;
            // 2026-11-20: a section without sub-pages (Hooks & Filters, Shortcodes) starts with its menu
            // group, so it still gets a breadcrumb (the bar needs two steps): System › Hooks & Filters.
            if (!$wpjobportal_first && isset($wpjobportal_section['group'])) {
                $wpjobportal_groups = WPJOBPORTAL_Admin_Menu_Service::groups();
                if (isset($wpjobportal_groups[$wpjobportal_section['group']])) {
                    $wpjobportal_crumbs[] = array('label' => $wpjobportal_groups[$wpjobportal_section['group']], 'url' => '');
                }
            }
            $wpjobportal_crumbs[] = array('label' => $wpjobportal_section['label'], 'url' => $wpjobportal_first ? self::menu_link($wpjobportal_first) : (isset($wpjobportal_section['url']) ? admin_url('admin.php?page=' . $wpjobportal_section['url']) : ''));
            if ($wpjobportal_current['sub'] >= 0 && isset($wpjobportal_section['subs'][$wpjobportal_current['sub']])) {
                $wpjobportal_sub = $wpjobportal_section['subs'][$wpjobportal_current['sub']];
                if ($wpjobportal_sub['label'] !== $wpjobportal_section['label']) {
                    $wpjobportal_crumbs[] = array('label' => $wpjobportal_sub['label'], 'url' => self::menu_link($wpjobportal_sub));
                }
                // A third-level page named like its parent (Categories › Categories) adds no crumb.
                if ($wpjobportal_current['third'] >= 0 && isset($wpjobportal_sub['third'][$wpjobportal_current['third']]) && $wpjobportal_sub['third'][$wpjobportal_current['third']]['label'] !== $wpjobportal_sub['label']) {
                    $wpjobportal_crumbs[] = array('label' => $wpjobportal_sub['third'][$wpjobportal_current['third']]['label'], 'url' => '');
                }
            }
        }
        if ($wpjobportal_crumbs) {
            $wpjobportal_crumbs[count($wpjobportal_crumbs) - 1]['url'] = '';
        }
        return $wpjobportal_crumbs;
    }

    /**
     * Breadcrumb, title row and section tabs for a screen whose body keeps its own
     * markup (it replaces legacy_top() plus the 2.7 banner title).
     *
     * @param string $title
     * @param string $subtitle Line beside the title.
     * @param array  $more     [label => url] for the ⋯ menu.
     * @param array  $add      ['label' => .., 'url' => ..] for the green button.
     */
    public static function page_head($title, $subtitle = '', $more = array(), $add = array()) {
        self::$top_done = true;
        $crumbs = self::menu_crumbs();
        if (!$crumbs) {
            // A screen outside the menu's sections (Help, Shortcodes …) still names itself.
            $crumbs = array(array('label' => $title));
        }
        echo '<div class="wjpl wjpl-formhead">';
        self::top_bar($crumbs);
        self::title_row($title, $subtitle, $more, $add);
        self::section_tabs();
        echo '</div>';
    }

    /** Whether this request already printed the design 4 top bar (legacy_top or pagetitle). */
    private static $top_done = false;

    /**
     * The design 4 top bar where a 2.7 screen had its own top strip (breadcrumb,
     * Configuration and Help buttons, version). Breadcrumb from the menu.
     */
    public static function legacy_top() {
        if (self::$top_done) {
            return;
        }
        self::$top_done = true;
        echo '<div class="wjpl wjpl-shell wjpl-shell-top">';
        self::top_bar(self::menu_crumbs());
        echo '</div>';
    }

    /** For templates/admin/pagetitle.php: true when it should print the top bar itself. */
    public static function claim_top() {
        if (self::$top_done) {
            return false;
        }
        self::$top_done = true;
        return true;
    }

    private static function menu_link($item) {
        return WPJOBPORTAL_Admin_Menu_Service::link($item);
    }

    /**
     * A 2.7 approval queue URL (jobqueue, companiesqueue, …) draws the Approvals
     * page for that one queue, so old links and bookmarks still land there.
     *
     * @param string $type Queue key: jobs, companies, resumes, departments, coverletters, folders, messages.
     */
    public static function approval_queue($type) {
        // Security (2.9.2, Patchstack 40801): admin data, only for a user allowed to open the WP Job Portal admin.
        if (!WPJOBPORTALincluder::current_user_can_see_admin()) {
            return;
        }
        WPJOBPORTALincluder::getJSModel('approvals')->getEverythingWaiting($type, sanitize_text_field((string) WPJOBPORTALrequest::getVar('q')));
        WPJOBPORTALincluder::include_file('admin_approvals', 'approvals');
    }

    /**
     * The grey line under a field's name on Settings › Forms & fields (form and search lists):
     * what kind of field it is, built-in or custom.
     *
     * @param object $row A fieldsordering row (field, isuserfield, userfieldtype, is_section_headline).
     * @return string
     */
    public static function field_detail($row) {
        static $wpjobportal_detail = null;
        if ($wpjobportal_detail === null) {
            $wpjobportal_types = array(
                'text' => __('Text', 'wp-job-portal'), '' => __('Text', 'wp-job-portal'), 'textarea' => __('Text area', 'wp-job-portal'), 'combo' => __('Dropdown', 'wp-job-portal'),
                'multiple' => __('Multi-select', 'wp-job-portal'), 'checkbox' => __('Checkboxes', 'wp-job-portal'), 'radio' => __('Radio buttons', 'wp-job-portal'),
                'date' => __('Date', 'wp-job-portal'), 'email' => __('Email', 'wp-job-portal'), 'file' => __('File upload', 'wp-job-portal'),
            );
            $wpjobportal_builtin = array();
            foreach (array(
                'Text' => array('wpjobportal_user_first', 'wpjobportal_user_last', 'wpjobportal_user_login', 'keywords', 'zipcode', 'name', 'tagline', 'address1', 'address2', 'jobtitle', 'duration', 'experience', 'application_title', 'first_name', 'last_name', 'institute', 'institute_certificate_name', 'institute_study_area', 'employer', 'employer_position', 'employer_address', 'full_name', 'address', 'address_location', 'language'),
                'Web address' => array('url', 'facebook_link', 'youtube_link', 'twiter_link', 'linkedin_link', 'joblink'),
                'Email' => array('contactemail', 'email_address', 'email', 'wpjobportal_user_email'),
                'Phone' => array('cell', 'phone', 'employer_phone'),
                'Dropdown' => array('categoryid', 'alerttype', 'category', 'jobcategory', 'jobtype', 'department', 'jobstatus', 'careerlevel', 'workplace_type', 'status', 'nationality', 'gender', 'job_category'),
                'Company picker' => array('company'),
                'User picker' => array('uid'),
                'Image upload' => array('logo', 'photo'),
                'File upload' => array('resumefiles', 'resume'),
                'Text editor' => array('description', 'qualifications', 'prefferdskills'),
                'Text area' => array('metakeywords', 'metadescription', 'message', 'skills'),
                'City picker' => array('city', 'address_city', 'employer_city'),
                'Tags' => array('tags'),
                'Salary' => array('jobsalaryrange', 'salaryfixed'),
                'Date' => array('startpublishing', 'stoppublishing', 'institute_date_to', 'institute_date_from', 'employer_from_date', 'employer_to_date'),
                'Number' => array('noofjobs'),
                'Checkbox' => array('is_urgent', 'searchable', 'termsandconditions', 'agreement', 'employer_current_status'),
                'Map' => array('map'),
                'Choice' => array('emailsetting', 'sendemail', 'sendmeresume'),
            ) as $wpjobportal_tname => $wpjobportal_keys) {
                foreach ($wpjobportal_keys as $wpjobportal_k) {
                    $wpjobportal_builtin[$wpjobportal_k] = $wpjobportal_tname;
                }
            }
            $wpjobportal_type_names = array('Text' => __('Text', 'wp-job-portal'), 'Web address' => __('Web address', 'wp-job-portal'), 'Email' => __('Email', 'wp-job-portal'), 'Phone' => __('Phone', 'wp-job-portal'), 'Dropdown' => __('Dropdown', 'wp-job-portal'), 'Company picker' => __('Company picker', 'wp-job-portal'), 'User picker' => __('User picker', 'wp-job-portal'), 'Image upload' => __('Image upload', 'wp-job-portal'), 'File upload' => __('File upload', 'wp-job-portal'), 'Text editor' => __('Text editor', 'wp-job-portal'), 'Text area' => __('Text area', 'wp-job-portal'), 'City picker' => __('City picker', 'wp-job-portal'), 'Tags' => __('Tags', 'wp-job-portal'), 'Salary' => __('Salary', 'wp-job-portal'), 'Date' => __('Date', 'wp-job-portal'), 'Number' => __('Number', 'wp-job-portal'), 'Checkbox' => __('Checkbox', 'wp-job-portal'), 'Map' => __('Map', 'wp-job-portal'), 'Choice' => __('Choice', 'wp-job-portal'));
            $wpjobportal_detail = function ($row) use ($wpjobportal_types, $wpjobportal_builtin, $wpjobportal_type_names) {
                if (isset($row->is_section_headline) && (int) $row->is_section_headline === 1 || strpos((string) (isset($row->field) ? $row->field : ''), 'section_') === 0) {
                    return isset($row->isuserfield) && (int) $row->isuserfield === 1 ? __('Section heading · custom', 'wp-job-portal') : __('Section heading', 'wp-job-portal');
                }
                if (isset($row->isuserfield) && (int) $row->isuserfield === 1) {
                    $t = isset($wpjobportal_types[(string) (isset($row->userfieldtype) ? $row->userfieldtype : '')]) ? $wpjobportal_types[(string) (isset($row->userfieldtype) ? $row->userfieldtype : '')] : __('Text', 'wp-job-portal');
                    /* translators: %s: field type, e.g. Dropdown */
                    return sprintf(__('%s · custom field', 'wp-job-portal'), $t);
                }
                if (isset($row->field) && isset($wpjobportal_builtin[(string) $row->field])) {
                    /* translators: %s: field type, e.g. Dropdown */
                    return sprintf(__('%s · built-in field', 'wp-job-portal'), $wpjobportal_type_names[$wpjobportal_builtin[(string) $row->field]]);
                }
                return __('Built-in field', 'wp-job-portal');
            };
        }
        return $wpjobportal_detail($row);
    }

    /**
     * Title Case for a heading or button built from parts ("Add new" + "job status" → "Add New Job Status").
     * Owner rule 2026-11-20: admin titles, headings, buttons, tabs and menu items in Title Case; small words
     * (a, an, the, and, of, to, …) stay lowercase inside, names keep their capitals (AI, WooCommerce), web
     * addresses stay lowercase. Only for English admin screens: other languages keep their own capitals.
     *
     * @param string $text Finished, translated text.
     * @return string
     */
    public static function title_case($text) {
        $text = (string) $text;
        if (strpos(determine_locale(), 'en') !== 0) {
            return $text;
        }
        $small = array('a', 'an', 'the', 'and', 'but', 'or', 'nor', 'for', 'so', 'yet', 'at', 'by', 'in', 'of', 'on', 'to', 'up', 'as', 'per', 'via', 'vs', 'with', 'from', 'into', 'onto', 'off', 'out', 'over');
        $words = explode(' ', $text);
        $last = count($words) - 1;
        foreach ($words as $i => $word) {
            if (!preg_match('/^([^A-Za-z]*)([A-Za-z].*)$/', $word, $m)) {
                continue;
            }
            $core = $m[2];
            if (preg_match('/[a-z]\.[a-z]/', $core) || preg_match('/[A-Z]/', substr($core, 1))) {
                continue; // zywrap.com, WooCommerce, AI
            }
            if ($i !== 0 && $i !== $last && in_array(strtolower(rtrim($core, '.,:;!?)')), $small, true)) {
                $words[$i] = $m[1] . strtolower($core);
                continue;
            }
            $words[$i] = $m[1] . preg_replace_callback('/(^|[-\/])([a-z])/', function ($c) {
                return $c[1] . strtoupper($c[2]);
            }, $core);
        }
        return implode(' ', $words);
    }

    /** Shared list stylesheet and behaviour (select all, bulk bar, delete dialog, auto-submit). */
    public static function enqueue() {
        wp_enqueue_style('wpjobportal-admin-list', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/wpjobportal-admin-list.css', array('wpjobportal-admin-desktop-css'), wpjobportal_asset_version('includes/css/wpjobportal-admin-list.css'));
        // 2.9.3: the Multi Select picker is shared with the site (custom field forms).
        wp_register_script('wpjobportal-multiselect', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/wpjobportal-multiselect.js', array('jquery'), wpjobportal_asset_version('includes/js/wpjobportal-multiselect.js'), true);
        wp_enqueue_script('wpjobportal-admin-list', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/wpjobportal-admin-list.js', array('jquery', 'wpjobportal-multiselect'), wpjobportal_asset_version('includes/js/wpjobportal-admin-list.js'), true);
        static $wpjobportal_list_text = false;
        if (!$wpjobportal_list_text) {
            $wpjobportal_list_text = true;
            // Words for the "10 rows + Show all" tables (Payments pages), 2026-11-20.
            wp_add_inline_script('wpjobportal-admin-list', 'window.wpjobportalListText = ' . wp_json_encode(array(
                /* translators: %s: number of rows in the table */
                'showAll' => __('Show All %s', 'wp-job-portal'),
                'showFewer' => __('Show Fewer', 'wp-job-portal'),
                'emailTemplate' => __('Email Template', 'wp-job-portal'),
            )) . ';', 'before');
        }
        // Short lists (2026-11): status tabs, row menus, reorder, Add/Edit side panel, colour helper (styles are in wpjobportal-admin-list.css).
        if (!wp_script_is('wpjobportal-admin-lookup', 'enqueued')) {
            wp_enqueue_script('wpjobportal-admin-lookup', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/wpjobportal-admin-lookup.js', array('jquery', 'wpjobportal-admin-list'), wpjobportal_asset_version('includes/js/wpjobportal-admin-lookup.js'), true);
            wp_add_inline_script('wpjobportal-admin-lookup', 'window.wpjobportalLookupText = ' . wp_json_encode(array(
                'colours' => __('Colours', 'wp-job-portal'),
                'preview' => __('How It Looks on the Site', 'wp-job-portal'),
                'where' => __('on job cards and the job page', 'wp-job-portal'),
                'contrast' => __('White text is hard to read on this colour. Pick a darker one so every visitor can read it.', 'wp-job-portal'),
                'sample' => __('Full-Time', 'wp-job-portal'),
                'publishedHint' => __('Shown on the site and in the forms.', 'wp-job-portal'),
                'defaultHint' => __('Selected first when a new form opens.', 'wp-job-portal'),
            )) . ';', 'before');
        }
    }

    /** Page numbers with gaps (0) around the current page. */
    private static function page_numbers($current, $pages) {
        $wpjobportal_out = array();
        $wpjobportal_last = 0;
        for ($wpjobportal_page = 1; $wpjobportal_page <= $pages; $wpjobportal_page++) {
            if ($wpjobportal_page === 1 || $wpjobportal_page === $pages || abs($wpjobportal_page - $current) <= 2) {
                if ($wpjobportal_last && $wpjobportal_page - $wpjobportal_last > 1) {
                    $wpjobportal_out[] = 0;
                }
                $wpjobportal_out[] = $wpjobportal_page;
                $wpjobportal_last = $wpjobportal_page;
            }
        }
        return $wpjobportal_out;
    }
}
