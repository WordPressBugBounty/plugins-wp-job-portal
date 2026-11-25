<?php
/**
 * Shared parts for the admin lists drawn in the Jobs list design (2026-11,
 * "Design 1"): title row, status tabs, filter bar, sort menu, table, row
 * actions, footer with rows per page, floating bulk bar and delete dialog.
 * Markup and class names are the Jobs list's (.wjjl, styled in
 * includes/css/wpjobportal-admin-list.css, behaviour in
 * includes/js/wpjobportal-admin-jobs.js), so every list looks and works the same.
 * Each method prints escaped HTML; methods that return strings say so.
 *
 * @package WP_Job_Portal
 */

if (!defined('ABSPATH')) {
    die('Restricted Access');
}

class WPJOBPORTAL_Admin_Jobs_List_UI {

    /** Load the shared list styles and the Jobs list behaviour. */
    public static function enqueue() {
        WPJOBPORTAL_Admin_List_UI::enqueue();
        wp_enqueue_script('wpjobportal-admin-jobs', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/wpjobportal-admin-jobs.js', array('jquery'), wpjobportal_asset_version('includes/js/wpjobportal-admin-jobs.js'), true);
    }

    /** Returns an SVG icon (one path, stroke). */
    public static function icon($path, $size = 16, $width = 2) {
        return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . esc_attr($width) . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr($path) . '"/></svg>';
    }

    /** Allowed tags for icon(). */
    public static function kses() {
        return array('svg' => array('width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true), 'path' => array('d' => true));
    }

    private static function e_icon($path, $size = 16, $width = 2) {
        echo wp_kses(self::icon($path, $size, $width), self::kses());
    }

    /** Returns a date in the site's date format (Settings › General), as on the Jobs list. */
    public static function date($value) {
        return date_i18n(get_option('date_format'), strtotime((string) $value));
    }

    /** Returns up to two initials for a name. */
    public static function initials($name) {
        return strtoupper(implode('', array_map(function ($w) {
            return function_exists('mb_substr') ? mb_substr($w, 0, 1) : substr($w, 0, 1);
        }, array_slice(preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY), 0, 2))));
    }

    /**
     * Title row: h1, summary line, ⋯ menu of links, green Add button.
     *
     * @param string $title   Page title.
     * @param string $summary Summary under the title (parts joined with " · " by the caller).
     * @param array  $more    Label => URL for the ⋯ menu.
     * @param array  $add     array('label' => …, 'url' => …) or empty.
     */
    public static function head($title, $summary, $more = array(), $add = array()) {
        ?>
        <div class="wjjl-head">
            <div class="wjjl-head-text">
                <h1 class="wjjl-h1"><?php echo esc_html($title); ?></h1>
                <?php if ($summary !== '') : ?><p class="wjjl-summary"><?php echo esc_html($summary); ?></p><?php endif; ?>
            </div>
            <div class="wjjl-head-acts">
                <?php if (!empty($more)) : ?>
                    <div class="wjjl-dd">
                        <?php /* translators: %s: page title */ ?>
                        <button type="button" class="wjjl-iconbtn wjjl-bordered" data-wjjl-toggle aria-expanded="false" aria-haspopup="true" aria-label="<?php echo esc_attr(sprintf(__('%s settings and tools', 'wp-job-portal'), $title)); ?>" title="<?php echo esc_attr__('Settings and tools', 'wp-job-portal'); ?>"><?php self::e_icon('M5 12h.01M12 12h.01M19 12h.01', 18, 3); ?></button>
                        <div class="wjjl-menu wjjl-menu-right" role="menu" hidden>
                            <?php foreach ($more as $label => $url) : ?>
                                <a role="menuitem" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (!empty($add['url'])) : ?>
                    <a class="wjjl-btn wjjl-btn-add" href="<?php echo esc_url($add['url']); ?>"><?php self::e_icon('M12 5v14M5 12h14', 16, 2.4); ?><?php echo esc_html($add['label']); ?></a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /** Opens the white card that holds tabs, filters, table and footer. */
    public static function card_open($label) {
        echo '<section class="wjjl-card" aria-label="' . esc_attr($label) . '">';
    }

    public static function card_close() {
        echo '</section>';
    }

    /**
     * Status tabs with counts.
     *
     * @param array    $tabs    Key => label.
     * @param array    $counts  Key => number.
     * @param string   $current Current key.
     * @param callable $link    function ($key) returning the tab URL.
     */
    public static function tabs($tabs, $counts, $current, $link, $label) {
        ?>
        <nav class="wjjl-tabs" aria-label="<?php echo esc_attr($label); ?>">
            <?php foreach ($tabs as $key => $text) :
                $on = (string) $current === (string) $key;
                $n = isset($counts[$key]) ? (int) $counts[$key] : 0; ?>
                <a class="wjjl-tab<?php echo $on ? ' wjjl-on' : ''; ?>" href="<?php echo esc_url(call_user_func($link, $key)); ?>"<?php echo $on ? ' aria-current="page"' : ''; ?>><?php echo esc_html($text); ?><span class="wjjl-count<?php echo $n ? '' : ' wjjl-zero'; ?>"><?php echo esc_html(number_format_i18n($n)); ?></span></a>
            <?php endforeach; ?>
        </nav>
        <?php
    }

    /** Opens the filter form and its first bar; $hidden = name => value (empty values are left out). */
    public static function filters_open($hidden) {
        echo '<form id="wjjl-filters" class="wjjl-filters" method="get" action="' . esc_url(admin_url('admin.php')) . '">';
        foreach ($hidden as $name => $value) {
            if ((string) $value !== '') {
                echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
            }
        }
        echo '<div class="wjjl-bar">';
    }

    public static function search($name, $value, $placeholder, $label) {
        ?>
        <label class="wjjl-search">
            <?php self::e_icon('M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-3.5-3.5', 16); ?>
            <span class="screen-reader-text"><?php echo esc_html($label); ?></span>
            <input type="search" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>" placeholder="<?php echo esc_attr($placeholder); ?>">
        </label>
        <button type="submit" class="wjpl-btn wjpl-btn-sec wjpl-search-go"><?php echo esc_html__('Search', 'wp-job-portal'); ?></button>
        <?php
    }

    /** A filter select that sends the form on change; $options = value => label. */
    public static function select($name, $placeholder, $options, $current, $pill = false) {
        $on = (string) $current !== '' && (string) $current !== '0';
        ?>
        <span class="wjjl-select<?php echo $pill ? ' wjjl-pill' : ''; ?><?php echo $on ? ' wjjl-on' : ''; ?>">
            <select name="<?php echo esc_attr($name); ?>" data-wjjl-autosubmit aria-label="<?php echo esc_attr($placeholder); ?>">
                <option value=""><?php echo esc_html($placeholder); ?></option>
                <?php foreach ($options as $value => $label) : ?>
                    <option value="<?php echo esc_attr($value); ?>"<?php selected((string) $current, (string) $value); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select><?php self::e_icon('M6 9l6 6 6-6', 14); ?>
        </span>
        <?php
    }

    /** "More filters" toggle; $count = how many of the extra filters are on. */
    public static function more_button($count) {
        ?>
        <button type="button" class="wjjl-chipbtn<?php echo $count ? ' wjjl-on' : ''; ?>" data-wjjl-more aria-expanded="<?php echo $count ? 'true' : 'false'; ?>" aria-controls="wjjl-more">
            <?php self::e_icon('M4 5h16l-6 8v6l-4-2v-4z', 15); ?><?php echo esc_html__('More Filters', 'wp-job-portal'); ?>
            <?php if ($count) : ?><span class="wjjl-n"><?php echo esc_html(number_format_i18n($count)); ?></span><?php endif; ?>
        </button>
        <?php
    }

    public static function reset_link($show, $url) {
        if ($show) {
            echo '<a class="wjjl-textbtn" href="' . esc_url($url) . '">' . esc_html__('Reset', 'wp-job-portal') . '</a>';
        }
    }

    /**
     * Sort button + menu, pushed to the right of the bar.
     *
     * @param array    $sorts   'key|dir' => label.
     * @param string   $current Current 'key|dir'.
     * @param string   $default Default 'key|dir' (kept out of links).
     * @param callable $link    function ($sort_or_null) returning the URL.
     */
    public static function sort_menu($sorts, $current, $default, $link) {
        $label = isset($sorts[$current]) ? $sorts[$current] : (isset($sorts[$default]) ? $sorts[$default] : reset($sorts));
        ?>
        <span class="wjjl-grow"></span>
        <div class="wjjl-dd">
            <button type="button" class="wjjl-chipbtn" data-wjjl-toggle aria-expanded="false" aria-haspopup="true">
                <?php self::e_icon('M7 4v16M3 16l4 4 4-4M17 20V4M13 8l4-4 4 4', 15); ?>
                <span class="screen-reader-text"><?php echo esc_html__('Sort:', 'wp-job-portal'); ?> </span><?php echo esc_html($label); ?>
            </button>
            <div class="wjjl-menu wjjl-menu-right wjjl-menu-sort" role="menu" hidden>
                <?php foreach ($sorts as $key => $text) :
                    $on = $current === $key; ?>
                    <a role="menuitemradio" aria-checked="<?php echo $on ? 'true' : 'false'; ?>" class="<?php echo $on ? 'wjjl-on' : ''; ?>" href="<?php echo esc_url(call_user_func($link, $key === $default ? null : $key)); ?>"><?php echo esc_html($text); ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /** Closes the first bar and opens the "More filters" row. */
    public static function more_open($open) {
        echo '</div><div id="wjjl-more" class="wjjl-more"' . ($open ? '' : ' hidden') . '>';
    }

    /** Closes the open bar or More row, and the filter form. */
    public static function filters_close() {
        echo '</div></form>';
    }

    /** A from–to date popover in the More row. */
    public static function dates($label_off, $label_on_format, $from, $to, $from_name = 'from', $to_name = 'to') {
        $on = ($from !== '' || $to !== '');
        ?>
        <div class="wjjl-dd">
            <button type="button" class="wjjl-chipbtn wjjl-pill<?php echo $on ? ' wjjl-on' : ''; ?>" data-wjjl-toggle aria-expanded="false" aria-haspopup="true">
                <?php echo esc_html($on ? sprintf($label_on_format, $from !== '' ? self::date($from) : '…', $to !== '' ? self::date($to) : '…') : $label_off); ?><?php self::e_icon('M6 9l6 6 6-6', 14); ?>
            </button>
            <div class="wjjl-menu wjjl-pop" hidden>
                <label><?php echo esc_html__('From', 'wp-job-portal'); ?><input class="wjjl-input" type="date" name="<?php echo esc_attr($from_name); ?>" value="<?php echo esc_attr($from); ?>"></label>
                <label><?php echo esc_html__('To', 'wp-job-portal'); ?><input class="wjjl-input" type="date" name="<?php echo esc_attr($to_name); ?>" value="<?php echo esc_attr($to); ?>"></label>
                <button type="submit" class="wjjl-btn wjjl-btn-pri"><?php echo esc_html__('Apply', 'wp-job-portal'); ?></button>
            </div>
        </div>
        <?php
    }

    /** A tick-box filter chip. */
    public static function check($name, $label, $on) {
        echo '<label class="wjjl-chipbtn wjjl-pill wjjl-check' . ($on ? ' wjjl-on' : '') . '"><input type="checkbox" name="' . esc_attr($name) . '" value="1" data-wjjl-autosubmit' . ($on ? ' checked' : '') . '>' . esc_html($label) . '</label>';
    }

    /**
     * Opens the bulk form (task, nonce, return address) — rows' tick boxes post through it.
     *
     * @param string $action Form action URL.
     * @param array  $hidden Extra name => value hidden fields.
     */
    public static function bulkform_open($action, $task, $nonce, $returnto, $hidden = array(), $task_map = array()) {
        $map = '';
        // A list whose actions are separate tasks: op => task (e.g. 'delete' => 'remove').
        foreach ($task_map as $op => $op_task) {
            $map .= ' data-task-' . esc_attr($op) . '="' . esc_attr($op_task) . '"';
        }
        ?>
        <form class="wjjl-bulkform" id="wpjobportal-list-form" method="post" action="<?php echo esc_url($action); ?>"<?php echo $map; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above ?> data-delete-confirm="<?php echo esc_attr__('Are you sure to delete', 'wp-job-portal') . ' ?'; ?>">
            <input type="hidden" name="form_request" value="wpjobportal">
            <input type="hidden" name="task" value="<?php echo esc_attr($task); ?>">
            <input type="hidden" name="bulkop" value="">
            <input type="hidden" name="deleteall" value="0">
            <input type="hidden" name="returnto" value="<?php echo esc_attr($returnto); ?>">
            <input type="hidden" name="_wpnonce" value="<?php echo esc_attr($nonce); ?>">
            <?php foreach ($hidden as $name => $value) : ?>
                <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>">
            <?php endforeach; ?>
        <?php
    }

    public static function bulkform_close() {
        echo '</form>';
    }

    /**
     * Opens the table. $cols = list of array(class, label); $select_all = aria label,
     * or '' for a list without tick boxes.
     */
    public static function table_open($cols, $select_all, $extra_class = '') {
        // $extra_class (2026-11-23, C1): e.g. "wjjl-table-main" for the main lists (laptop/tablet/phone layout).
        echo '<div class="wjjl-scroll"><table class="wjjl-table' . ($select_all === '' ? ' wjjl-nocb' : '') . ($extra_class !== '' ? ' ' . esc_attr($extra_class) : '') . '"><thead><tr>';
        if ($select_all !== '') {
            echo '<th scope="col" class="wjjl-c-cb"><input class="wjjl-cb" type="checkbox" data-wjjl-all aria-label="' . esc_attr($select_all) . '"></th>';
        }
        foreach ($cols as $col) {
            echo '<th scope="col" class="' . esc_attr($col[0]) . '">' . esc_html($col[1]) . '</th>';
        }
        echo '</tr></thead><tbody>';
    }

    public static function table_close() {
        echo '</tbody></table></div>';
    }

    /** Opens a row; $pick_label = aria label of its tick box, or '' for none. */
    public static function row_open($dom_id, $id, $pick_label) {
        echo '<tr id="' . esc_attr($dom_id) . '" data-id="' . esc_attr($id) . '">';
        if ($pick_label !== '') {
            echo '<td class="wjjl-c-cb"><input class="wjjl-cb" type="checkbox" name="wpjobportal-cb[]" value="' . esc_attr($id) . '" data-wjjl-pick aria-label="' . esc_attr($pick_label) . '"></td>';
        }
    }

    public static function row_close() {
        echo '</tr>';
    }

    /**
     * The first cell: optional logo/avatar, title link, badges, grey meta line.
     *
     * @param array $a title, url, preview (id or ''), badges (list of array(kind, label, title)),
     *                 meta (list of array(kind '', 'warn' or 'muted', text)), img, initials, round.
     */
    public static function main_cell($a) {
        $a = wp_parse_args($a, array('title' => '', 'url' => '', 'preview' => '', 'badges' => array(), 'meta' => array(), 'img' => '', 'initials' => null, 'round' => false));
        ?>
        <td class="wjjl-c-job">
            <div class="wjjl-job">
                <?php if ($a['img'] !== '') : ?>
                    <img class="wjjl-logo<?php echo $a['round'] ? ' wjjl-round' : ''; ?>" src="<?php echo esc_url($a['img']); ?>" alt="" loading="lazy">
                <?php elseif (null !== $a['initials']) : ?>
                    <span class="wjjl-logo wjjl-logo-txt<?php echo $a['round'] ? ' wjjl-round' : ''; ?>" aria-hidden="true"><?php echo esc_html($a['initials'] !== '' ? $a['initials'] : '—'); ?></span>
                <?php endif; ?>
                <div class="wjjl-job-body">
                    <div class="wjjl-job-top">
                        <?php if ($a['url'] !== '') : ?>
                            <a class="wjjl-title" href="<?php echo esc_url($a['url']); ?>"<?php echo $a['preview'] !== '' ? ' data-wjjl-preview="' . esc_attr($a['preview']) . '"' : ''; ?>><?php echo esc_html($a['title']); ?></a>
                        <?php else : ?>
                            <span class="wjjl-title"><?php echo esc_html($a['title']); ?></span>
                        <?php endif; ?>
                        <?php foreach ($a['badges'] as $b) : ?>
                            <span class="wjjl-badge wjjl-b-<?php echo esc_attr($b[0]); ?>"<?php echo !empty($b[2]) ? ' title="' . esc_attr($b[2]) . '"' : ''; ?>><?php echo esc_html($b[1]); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!empty($a['meta'])) : ?>
                        <div class="wjjl-meta">
                            <?php foreach (array_values($a['meta']) as $i => $m) : ?>
                                <?php if ($i > 0) : ?><span class="wjjl-dot" aria-hidden="true">·</span><?php endif; ?>
                                <span<?php echo $m[0] === 'warn' ? ' class="wjjl-warn"' : ($m[0] === 'muted' ? ' class="wjjl-muted"' : ''); ?>><?php echo esc_html($m[1]); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </td>
        <?php
    }

    /**
     * A two-line cell: strong line (optionally a link) + small grey line.
     * $strong = '' shows $empty in grey instead.
     */
    public static function text_cell($class, $label, $strong, $small = '', $url = '', $empty = '') {
        echo '<td class="' . esc_attr($class) . '" data-label="' . esc_attr($label) . '">';
        if ($strong !== '') {
            echo '<div class="wjjl-strong">' . ($url !== '' ? '<a href="' . esc_url($url) . '">' . esc_html($strong) . '</a>' : esc_html($strong)) . '</div>';
            if ($small !== '') {
                echo '<div class="wjjl-small">' . esc_html($small) . '</div>';
            }
        } else {
            echo '<span class="wjjl-muted">' . esc_html($empty !== '' ? $empty : __('Not set', 'wp-job-portal')) . '</span>';
            if ($small !== '') {
                echo '<div class="wjjl-small">' . esc_html($small) . '</div>';
            }
        }
        echo '</td>';
    }

    /**
     * Status cell: pill (kind ok|wait|bad|hold|info|muted) + small line, optional green Approve link.
     */
    public static function status_cell($kind, $label, $sub = '', $approve_url = '', $approve_op_id = 0, $date_line = '') {
        ?>
        <td class="wjjl-c-status" data-label="<?php echo esc_attr__('Status', 'wp-job-portal'); ?>">
            <span class="wjjl-pill wjjl-p-<?php echo esc_attr($kind); ?>"><span class="wjjl-pdot" aria-hidden="true"></span><?php echo esc_html($label); ?></span>
            <?php if ($sub !== '') : ?><div class="wjjl-small"><?php echo esc_html($sub); ?></div><?php endif; ?>
            <?php if ($date_line !== '') : ?><div class="wjjl-exp-inline"><?php echo esc_html($date_line); ?></div><?php endif; ?>
            <?php if ($approve_url !== '') : ?>
                <a class="wjjl-approve" href="<?php echo esc_url($approve_url); ?>"><?php self::e_icon('M5 12l5 5L20 7', 14, 2.4); ?><?php echo esc_html__('Approve', 'wp-job-portal'); ?></a>
            <?php elseif ($approve_op_id) : ?>
                <?php // Lists that approve through the bulk form (op "approve" for this one row). ?>
                <button type="button" class="wjjl-approve" data-wjjl-op="approve" data-id="<?php echo esc_attr($approve_op_id); ?>"><?php self::e_icon('M5 12l5 5L20 7', 14, 2.4); ?><?php echo esc_html__('Approve', 'wp-job-portal'); ?></button>
            <?php endif; ?>
        </td>
        <?php
    }

    /**
     * Actions cell: up to two icon buttons and a ⋯ menu.
     *
     * @param array  $buttons List of array('url' => …, 'label' => …, 'icon' => 'edit'|'view'|'site'|'people', 'blank' => bool); 'url' '' = greyed.
     * @param array  $menu    List of items: array('label', 'url') link, array('label', 'op' => 'delete') bulk-form action,
     *                        array('sep' => true), array('html' => escaped add-on markup); 'danger' => true for red.
     * @param string $name    Row name for screen readers.
     * @param string $menu_id Optional id for the menu (add-ons that update the row by id).
     */
    public static function actions_cell($buttons, $menu, $name, $menu_id = '') {
        $icons = array(
            'edit' => 'M4 20h4L19 9l-4-4L4 16v4zM13.5 6.5l4 4',
            'view' => 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z',
            'site' => 'M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5',
            'people' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
            'mail' => 'M4 6h16v12H4zM4 7l8 6 8-6',
            'file' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8zM14 3v5h5',
        );
        ?>
        <td class="wjjl-c-acts">
            <div class="wjjl-acts">
                <?php foreach ($buttons as $b) :
                    $path = isset($icons[$b['icon']]) ? $icons[$b['icon']] : $icons['edit'];
                    if ($b['url'] !== '') : ?>
                        <a class="wjjl-iconbtn" href="<?php echo esc_url($b['url']); ?>"<?php echo !empty($b['blank']) ? ' target="_blank" rel="noopener"' : ''; ?> title="<?php echo esc_attr($b['label']); ?>" aria-label="<?php echo esc_attr($b['label'] . ': ' . $name); ?>"><?php self::e_icon($path, 16, 1.9); ?></a>
                    <?php else : ?>
                        <span class="wjjl-iconbtn wjjl-off" title="<?php echo esc_attr($b['label']); ?>" aria-hidden="true"><?php self::e_icon($path, 16, 1.9); ?></span>
                    <?php endif;
                endforeach; ?>
                <?php if (!empty($menu)) : ?>
                    <div class="wjjl-dd">
                        <?php /* translators: %s: row name */ ?>
                        <button type="button" class="wjjl-iconbtn" data-wjjl-toggle aria-expanded="false" aria-haspopup="true" title="<?php echo esc_attr__('More', 'wp-job-portal'); ?>" aria-label="<?php echo esc_attr(sprintf(__('More actions for %s', 'wp-job-portal'), $name)); ?>"><?php self::e_icon('M5 12h.01M12 12h.01M19 12h.01', 16, 3); ?></button>
                        <div class="wjjl-menu wjjl-menu-right wjjl-rowmenu" role="menu"<?php echo $menu_id !== '' ? ' id="' . esc_attr($menu_id) . '"' : ''; ?> hidden>
                            <?php foreach ($menu as $m) :
                                if (!empty($m['sep'])) {
                                    echo '<span class="wjjl-sep" role="separator"></span>';
                                } elseif (isset($m['html'])) {
                                    // Already escaped by the add-on that printed it.
                                    echo $m['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                } elseif (isset($m['op'])) {
                                    echo '<button type="button" role="menuitem"' . (!empty($m['danger']) ? ' class="wjjl-danger"' : '') . ' data-wjjl-op="' . esc_attr($m['op']) . '" data-id="' . esc_attr($m['id']) . '">' . esc_html($m['label']) . '</button>';
                                } else {
                                    echo '<a role="menuitem"' . (!empty($m['danger']) ? ' class="wjjl-danger"' : '') . ' href="' . esc_url($m['url']) . '"' . (!empty($m['blank']) ? ' target="_blank" rel="noopener"' : '') . '>' . esc_html($m['label']) . '</a>';
                                }
                            endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </td>
        <?php
    }

    /**
     * Empty state. $actions = label => URL; the first becomes green when $first_add.
     */
    public static function empty_state($icon_path, $title, $text, $actions = array(), $first_add = false) {
        ?>
        <div class="wjjl-empty">
            <span class="wjjl-empty-icon" aria-hidden="true"><?php self::e_icon($icon_path, 24, 1.8); ?></span>
            <h2><?php echo esc_html($title); ?></h2>
            <p><?php echo esc_html($text); ?></p>
            <?php if (!empty($actions)) : ?>
                <div class="wjjl-empty-acts">
                    <?php $i = 0; foreach ($actions as $label => $url) : ?>
                        <a class="wjjl-btn <?php echo ($first_add && 0 === $i) ? 'wjjl-btn-add' : 'wjjl-btn-sec'; ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
                    <?php $i++; endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Status tab with nothing in it at all (2026-11-20). Tab counts are counted
     * over the whole site, without the filters, so a 0 means the tab itself is
     * empty and "Reset filters" would not help.
     *
     * @param array  $labels  view key => tab label.
     * @param array  $counts  view key => count (whole site).
     * @param string $view    the open tab.
     * @return string the open tab's label when that tab is empty, else ''.
     */
    public static function empty_tab_label($labels, $counts, $view) {
        $view = (string) $view;
        if ($view === '' || $view === 'all' || !isset($labels[$view])) {
            return '';
        }
        $n = isset($counts[$view]) ? (int) $counts[$view] : 0;
        return $n === 0 ? (string) $labels[$view] : '';
    }

    /**
     * Empty state for a status tab that has nothing in it.
     */
    public static function empty_tab_state($icon_path, $tab_label, $show_all_url) {
        self::empty_state(
            $icon_path,
            /* translators: %s: status tab name, e.g. Waiting for Approval */
            sprintf(__('Nothing in %s', 'wp-job-portal'), '“' . $tab_label . '”'),
            __('This tab is empty right now.', 'wp-job-portal'),
            array(__('Show All', 'wp-job-portal') => $show_all_url)
        );
    }

    /**
     * The empty states every list has: page past the end, nothing yet, empty tab, no match.
     *
     * @param array|null $tab optional array('labels' => tabs, 'counts' => counts, 'view' => open tab, 'url' => "All" tab URL).
     */
    public static function empty_states($list_total, $all_count, $first_page_url, $none, $reset_url, $icon_path, $tab = null) {
        $tab_label = is_array($tab) && isset($tab['labels'], $tab['counts'], $tab['view'], $tab['url'])
            ? self::empty_tab_label((array) $tab['labels'], (array) $tab['counts'], $tab['view'])
            : '';
        if ($list_total > 0) {
            self::empty_state($icon_path, __('Nothing on this page', 'wp-job-portal'), __('This list has fewer pages now.', 'wp-job-portal'), array(__('Go to the first page', 'wp-job-portal') => $first_page_url));
        } elseif ($all_count === 0) {
            self::empty_state($icon_path, $none['title'], $none['text'], isset($none['actions']) ? $none['actions'] : array(), !empty($none['add']));
        } elseif ($tab_label !== '') {
            self::empty_tab_state($icon_path, $tab_label, $tab['url']);
        } else {
            self::empty_state($icon_path, $none['nomatch'], __('Try fewer words, or reset the filters.', 'wp-job-portal'), array(__('Reset filters', 'wp-job-portal') => $reset_url));
        }
    }

    /**
     * Footer: "Showing 1–10 of 25 <nouns>", rows per page, page numbers.
     *
     * @param callable $link function ($page) returning the page URL.
     */
    public static function footer($total, $noun_one, $noun_many, $link) {
        $total = (int) $total;
        if ($total < 1) {
            return;
        }
        $limit = max(1, WPJOBPORTALpagination::getLimit());
        $current = max(1, (int) WPJOBPORTALpagination::$_currentpage);
        $pages = max(1, (int) ceil($total / $limit));
        $first = (($current - 1) * $limit) + 1;
        $last = min($total, $current * $limit);
        $noun = 1 === $total ? $noun_one : $noun_many;
        ?>
        <div class="wjjl-foot">
            <span><?php
            if ($first > $total) {
                echo esc_html(number_format_i18n($total) . ' ' . $noun);
            } elseif ($first === $last) {
                /* translators: 1: row shown, 2: total, 3: noun */
                echo wp_kses(sprintf(__('Showing <b>%1$s</b> of %2$s %3$s', 'wp-job-portal'), number_format_i18n($first), number_format_i18n($total), esc_html($noun)), array('b' => array()));
            } else {
                /* translators: 1: first row shown, 2: last row shown, 3: total, 4: noun */
                echo wp_kses(sprintf(__('Showing <b>%1$s–%2$s</b> of %3$s %4$s', 'wp-job-portal'), number_format_i18n($first), number_format_i18n($last), number_format_i18n($total), esc_html($noun)), array('b' => array()));
            }
            ?></span>
            <div class="wjjl-pager">
                <label class="wjjl-per"><?php echo esc_html__('Rows per Page', 'wp-job-portal'); ?>
                    <span class="wjjl-select wjjl-select-sm">
                        <select name="per" form="wjjl-filters" data-wjjl-autosubmit>
                            <?php foreach (array(10, 20, 50, 100) as $n) : ?>
                                <option value="<?php echo esc_attr($n); ?>"<?php selected($limit, $n); ?>><?php echo esc_html(number_format_i18n($n)); ?></option>
                            <?php endforeach; ?>
                        </select><?php self::e_icon('M6 9l6 6 6-6', 14); ?>
                    </span>
                </label>
                <?php if ($pages > 1) : ?>
                    <nav class="wjjl-pages" aria-label="<?php echo esc_attr__('Pages', 'wp-job-portal'); ?>">
                        <?php if ($current > 1) : ?>
                            <a href="<?php echo esc_url(call_user_func($link, $current - 1)); ?>" aria-label="<?php echo esc_attr__('Previous page', 'wp-job-portal'); ?>">‹</a>
                        <?php else : ?><span class="wjjl-off" aria-hidden="true">‹</span><?php endif; ?>
                        <?php
                        for ($p = 1; $p <= $pages; $p++) {
                            if ($p !== 1 && $p !== $pages && abs($p - $current) > 1) {
                                if (abs($p - $current) === 2) {
                                    echo '<span class="wjjl-gap" aria-hidden="true">…</span>';
                                }
                                continue;
                            }
                            if ($p === $current) {
                                echo '<span class="wjjl-on" aria-current="page">' . esc_html(number_format_i18n($p)) . '</span>';
                            } else {
                                echo '<a href="' . esc_url(call_user_func($link, $p)) . '">' . esc_html(number_format_i18n($p)) . '</a>';
                            }
                        }
                        ?>
                        <?php if ($current < $pages) : ?>
                            <a href="<?php echo esc_url(call_user_func($link, $current + 1)); ?>" aria-label="<?php echo esc_attr__('Next page', 'wp-job-portal'); ?>">›</a>
                        <?php else : ?><span class="wjjl-off" aria-hidden="true">›</span><?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Floating bulk bar. $buttons = op => label; the op 'delete' is red and asks first.
     */
    public static function bulk_bar($buttons) {
        ?>
        <div class="wjjl-bulk" role="region" aria-label="<?php echo esc_attr__('Bulk actions', 'wp-job-portal'); ?>" hidden>
            <div class="wjjl-bulk-in">
                <b><span class="wjjl-selcount">0</span> <?php echo esc_html__('selected', 'wp-job-portal'); ?></b>
                <span class="wjjl-vsep" aria-hidden="true"></span>
                <?php foreach ($buttons as $op => $label) : ?>
                    <button type="button"<?php echo 'delete' === $op ? ' class="wjjl-bulk-del"' : ''; ?> data-wjjl-bulk="<?php echo esc_attr($op); ?>"><?php echo esc_html($label); ?></button>
                <?php endforeach; ?>
                <span class="wjjl-vsep" aria-hidden="true"></span>
                <button type="button" class="wjjl-bulk-clear" data-wjjl-clear><?php self::e_icon('M6 6l12 12M18 6L6 18', 14, 2.2); ?><?php echo esc_html__('Clear Selection', 'wp-job-portal'); ?></button>
            </div>
        </div>
        <?php
    }

    /**
     * Delete dialog. $text holds %s for the number of rows; $deleteall = label of the
     * "also delete everything" tick box, or '' for none.
     */
    public static function delete_dialog($title, $text, $deleteall, $ok_label) {
        ?>
        <dialog id="wjjl-delete" class="wjjl-dialog" aria-labelledby="wjjl-delete-title">
            <h2 id="wjjl-delete-title"><?php echo esc_html($title); ?></h2>
            <p><?php echo wp_kses(sprintf(esc_html($text), '<b class="wjjl-dlg-n">1</b>'), array('b' => array('class' => array()))); ?></p>
            <?php if ($deleteall !== '') : ?>
                <label class="wjjl-dlg-check"><input type="checkbox" name="wjjl-deleteall" value="1"><?php echo esc_html($deleteall); ?></label>
            <?php endif; ?>
            <div class="wjjl-dlg-acts">
                <button type="button" class="wjjl-btn wjjl-btn-sec" data-wjjl-dlg-cancel><?php echo esc_html__('Cancel', 'wp-job-portal'); ?></button>
                <button type="button" class="wjjl-btn wjjl-btn-danger" data-wjjl-dlg-ok><?php echo esc_html($ok_label); ?></button>
            </div>
        </dialog>
        <?php
    }
}
