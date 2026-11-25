<?php
if (!defined('ABSPATH')) {
    die('Restricted Access');
}

/**
 * The value lists behind the job form (categories, job types, tags, statuses,
 * career levels, education, salary range types, currencies, countries, states,
 * cities), drawn as one list screen: the short-list design of 2026-11 (same
 * style as the Jobs list).
 *
 * Each module's model still loads the rows (wpjobportal::$_data[0], total and
 * filter) and each module's tasks still do the work - publish, unpublish,
 * remove, saveordering and the common makedefault - so nonces, capability
 * checks and hooks are unchanged. A module's template only describes itself:
 *
 *   page          page slug, e.g. wpjobportal_category
 *   title         heading; noun / nouns / noun_title for counts and buttons
 *   crumbs        breadcrumb before the heading: [[label, url], ...]
 *   form          layout of the add/edit form, e.g. formcategory (opens in the side panel)
 *   nonce         the module's nonce action
 *   remove        remove task (remove, removetag)
 *   label         row title: field name, or callable(row): string
 *   published     field holding published (isactive, status, enabled)
 *   default_for   makedefault key for the common task ('' when none)
 *   default       field holding default (isdefault, default)
 *   ordering      rows can be dragged into a new order (saveordering)
 *   search        [post name, value, placeholder]
 *   columns       [[label, callable(row): html, class], ...] after the name
 *   note          one line under the heading
 *   url_args      query args every URL of the list keeps (countryid, stateid)
 *   checks        extra filter checkboxes: [[post name, label, current value], ...]
 *   row_links     callable(row): [label => url] for the row's ⋯ menu
 *   table         the list's own table without prefix (wj_portal_jobtypes → jobtypes), for the tab counts
 *   scope         [column => value] that limit the tab counts (states of one country …)
 *   module        model name whose own rules decide what can be deleted / unpublished
 *   can_delete    that model's method (id): bool — false greys out Delete with the reason
 *   can_unpublish that model's method (id): bool — false locks the Published switch
 *   used_by       [['table' => 'jobs', 'column' => 'jobtype', 'label' => _n_noop('%s job', '%s jobs', 'wp-job-portal'), 'link' => 'admin.php?…%d'], …]
 *   colour        field holding the item's colour (job types), shown as its dot and bar
 */
class WPJOBPORTAL_Admin_Lookup_UI {

    public static function render($c) {
        $c += array('url_args' => array(), 'checks' => array(), 'row_links' => null, 'crumbs' => array(), 'remove' => 'remove', 'published' => 'isactive', 'default_for' => '', 'default' => 'isdefault', 'ordering' => true, 'columns' => array(), 'note' => '', 'search' => array('searchname', '', __('Search by name', 'wp-job-portal')),
            'table' => '', 'scope' => array(), 'module' => '', 'can_delete' => '', 'can_unpublish' => '', 'used_by' => array(), 'colour' => '', 'more' => array());
        WPJOBPORTAL_Admin_List_UI::enqueue();
        if ($c['ordering']) {
            wp_enqueue_script('jquery-ui-sortable');
        }
        WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => str_replace('wpjobportal_', '', $c['page'])));

        $rows = isset(wpjobportal::$_data[0]) && is_array(wpjobportal::$_data[0]) ? wpjobportal::$_data[0] : array();
        $total = isset(wpjobportal::$_data['total']) ? (int) wpjobportal::$_data['total'] : count($rows);
        $status = isset(wpjobportal::$_data['filter']['status']) ? (string) wpjobportal::$_data['filter']['status'] : '';
        $status = is_numeric($status) ? $status : '';
        $searched = (string) $c['search'][1] !== '';
        $filtered = $searched || $status !== '';
        foreach ($c['checks'] as $check) {
            $filtered = $filtered || !empty($check[2]);
        }
        $page = $c['page'];
        $url_args = array_filter((array) $c['url_args']);
        $list_url = add_query_arg(array_map('rawurlencode', array('page' => $page) + $url_args), admin_url('admin.php'));
        $add_url = add_query_arg(array_map('rawurlencode', array('page' => $page, 'wpjobportallt' => $c['form']) + $url_args), admin_url('admin.php'));
        $nonce = wp_create_nonce($c['nonce']);
        $pagenum = max(1, (int) WPJOBPORTALrequest::getVar('pagenum', 'get', 1));
        $can_order = $c['ordering'] && !$filtered && count($rows) > 1;
        $label = function ($row) use ($c) {
            return is_callable($c['label']) ? (string) call_user_func($c['label'], $row) : (string) wpjobportal::wpjobportal_getVariableValue($row->{$c['label']});
        };
        $task_url = function ($task, $id) use ($page, $nonce, $pagenum, $url_args) {
            $args = array('page' => $page, 'task' => $task, 'action' => 'wpjobportaltask', 'wpjobportal-cb[]' => (int) $id, '_wpnonce' => $nonce) + $url_args;
            if ($pagenum > 1) {
                $args['pagenum'] = $pagenum;
            }
            return add_query_arg(array_map('rawurlencode', $args), admin_url('admin.php'));
        };
        $crumbs = array();
        foreach ($c['crumbs'] as $crumb) {
            $crumbs[] = array('label' => $crumb[0], 'url' => isset($crumb[1]) ? $crumb[1] : '');
        }
        $crumbs[] = array('label' => $c['title']);

        // Counts for the tabs and the summary line.
        $counts = self::status_counts($c);
        $used = self::used_counts($c);
        $used_total = 0;
        $first_use = !empty($c['used_by']) ? reset($c['used_by']) : null;
        if ($first_use && isset($used[0])) {
            $used_total = array_sum($used[0]);
        }
        $all_jobs = $first_use ? self::table_count($first_use['table']) : 0;
        $model = $c['module'] !== '' ? WPJOBPORTALincluder::getJSModel($c['module']) : null;

        $summary = sprintf(/* translators: 1: number, 2: what is counted */ __('%1$s %2$s', 'wp-job-portal'), number_format_i18n($counts['all']), $counts['all'] === 1 ? $c['noun'] : $c['nouns']);
        if ($counts['all'] > 0) {
            $summary .= '  ·  ' . sprintf(/* translators: %s: number */ __('%s published', 'wp-job-portal'), number_format_i18n($counts['pub']));
        }
        if ($first_use && $used_total > 0) {
            /* translators: %s: e.g. "10 jobs" */
            $summary .= '  ·  ' . sprintf(__('used by %s', 'wp-job-portal'), sprintf(translate_nooped_plural($first_use['label'], $used_total, 'wp-job-portal'), number_format_i18n($used_total)));
        }
        if ($c['note'] !== '') {
            $summary .= '  ·  ' . $c['note'];
        }
        $panel_text = array(
            'add' => WPJOBPORTAL_Admin_List_UI::title_case(sprintf(/* translators: %s: e.g. job type */ __('Add %s', 'wp-job-portal'), $c['noun'])),
            'edit' => WPJOBPORTAL_Admin_List_UI::title_case(sprintf(/* translators: %s: e.g. job type */ __('Edit %s', 'wp-job-portal'), $c['noun'])),
            'sub' => __('Changes show on the site after you save.', 'wp-job-portal'),
            'save' => __('Save Changes', 'wp-job-portal'),
            // The "6 jobs use this type · See them →" line at the end of the edit panel.
            'uses' => !empty($c['used_by']) ? sprintf(/* translators: 1: e.g. "6 jobs · 1 resume", 2: e.g. job type */ __('%1$s use this %2$s', 'wp-job-portal'), '%s', $c['noun']) : '',
            'unused' => !empty($c['used_by']) ? sprintf(/* translators: %s: e.g. job type */ __('Nothing uses this %s yet.', 'wp-job-portal'), $c['noun']) : '',
            'see' => __('See Them →', 'wp-job-portal'),
            'create' => WPJOBPORTAL_Admin_List_UI::title_case(sprintf(/* translators: %s: e.g. job type */ __('Add %s', 'wp-job-portal'), $c['noun'])),
            'close' => __('Close', 'wp-job-portal'),
            'loading' => __('Loading…', 'wp-job-portal'),
        );
        ?>
        <div id="wpjobportaladmin-wrapper" class="wjpl-page">
            <div id="wpjobportaladmin-leftmenu">
                <?php WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
            </div>
            <div id="wpjobportaladmin-data">
                <div class="wjpl wjsl" data-delete-confirm="<?php echo esc_attr(__('Are you sure to delete', 'wp-job-portal') . ' ?'); ?>" data-form="<?php echo esc_attr($c['form']); ?>" data-panel="<?php echo esc_attr(wp_json_encode($panel_text)); ?>">
                    <?php
                    WPJOBPORTAL_Admin_List_UI::top_bar($crumbs);
                    WPJOBPORTAL_Admin_List_UI::title_row(
                        $c['title'],
                        $summary,
                        $c['more'],
                        array('label' => WPJOBPORTAL_Admin_List_UI::title_case(sprintf(/* translators: %s: what is added, e.g. job type */ __('Add New %s', 'wp-job-portal'), $c['noun'])), 'url' => $add_url)
                    );
                    WPJOBPORTAL_Admin_List_UI::section_tabs();
                    ?>
                    <section class="wjpl-card wjsl-card" aria-label="<?php echo esc_attr($c['title']); ?>">
                        <form class="wjpl-filters wjsl-filters" method="post" action="<?php echo esc_url($list_url); ?>">
                            <input type="hidden" name="WPJOBPORTAL_form_search" value="WPJOBPORTAL_SEARCH">
                            <input type="hidden" name="status" value="<?php echo esc_attr($status); ?>">
                            <div class="wjsl-tabs" role="tablist" aria-label="<?php echo esc_attr(__('Published or not', 'wp-job-portal')); ?>">
                                <?php foreach (array('' => array(__('All', 'wp-job-portal'), $counts['all']), '1' => array(__('Published', 'wp-job-portal'), $counts['pub']), '0' => array(__('Not Published', 'wp-job-portal'), $counts['unpub'])) as $wpjobportal_value => $wpjobportal_tab) : ?>
                                    <button type="button" role="tab" class="wjsl-tab" data-status="<?php echo esc_attr($wpjobportal_value); ?>" aria-selected="<?php echo (string) $wpjobportal_value === $status ? 'true' : 'false'; ?>"><?php echo esc_html($wpjobportal_tab[0]); ?><span class="wjsl-tab-n"><?php echo esc_html(number_format_i18n($wpjobportal_tab[1])); ?></span></button>
                                <?php endforeach; ?>
                            </div>
                            <div class="wjsl-tools">
                                <label class="wjpl-search wjsl-search">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                                    <input class="wjpl-inp" type="search" name="<?php echo esc_attr($c['search'][0]); ?>" value="<?php echo esc_attr((string) $c['search'][1]); ?>" placeholder="<?php echo esc_attr($c['search'][2]); ?>" aria-label="<?php echo esc_attr($c['search'][2]); ?>">
                                </label>
                                <button type="submit" class="wjpl-btn wjpl-btn-sec wjpl-search-go"><?php echo esc_html__('Search', 'wp-job-portal'); ?></button>
                                <?php if (!empty($c['checks'])) : ?>
                                    <span class="wjpl-checks wjsl-checks">
                                        <?php foreach ($c['checks'] as $check) : ?>
                                            <label class="wjsl-chip<?php echo !empty($check[2]) ? ' is-on' : ''; ?>"><input class="wjpl-cb" type="checkbox" name="<?php echo esc_attr($check[0]); ?>" value="1" data-wjpl-autosubmit<?php checked(!empty($check[2])); ?>> <?php echo esc_html($check[1]); ?></label>
                                        <?php endforeach; ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($filtered) : ?>
                                    <button class="wjpl-linkbtn wjsl-reset" type="button" data-wjpl-reset><?php echo esc_html(__('Reset Filters', 'wp-job-portal')); ?></button>
                                <?php endif; ?>
                            </div>
                        </form>

                        <form class="wjpl-bulkform" method="post" action="<?php echo esc_url($list_url); ?>" data-task-publish="publish" data-task-unpublish="unpublish" data-task-delete="<?php echo esc_attr($c['remove']); ?>">
                            <input type="hidden" name="form_request" value="wpjobportal">
                            <input type="hidden" name="task" value="">
                            <input type="hidden" name="bulkop" value="">
                            <input type="hidden" name="deleteall" value="0">
                            <input type="hidden" name="pagenum" value="<?php echo $pagenum > 1 ? esc_attr($pagenum) : ''; ?>">
                            <input type="hidden" name="fields_ordering_new" value="">
                            <input type="hidden" name="_wpnonce" value="<?php echo esc_attr($nonce); ?>">
                            <?php if ($can_order) : ?>
                                <div class="wjsl-unsaved" role="status" hidden>
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                                    <span><?php echo esc_html(sprintf(/* translators: %s: e.g. job types */ __('The new order is not saved yet. The site shows %s in this order.', 'wp-job-portal'), $c['nouns'])); ?></span>
                                    <button class="wjsl-undo" type="button" data-wjsl-undo><?php echo esc_html(__('Undo', 'wp-job-portal')); ?></button>
                                    <button class="wjpl-btn wjpl-btn-pri" type="button" data-wjpl-saveorder><?php echo esc_html(__('Save Order', 'wp-job-portal')); ?></button>
                                </div>
                            <?php endif; ?>
                            <div class="wjpl-tw">
                            <?php if (!empty($rows)) : ?>
                                <table class="wjpl-table wjpl-lookup wjsl-table">
                                    <thead><tr>
                                        <?php if ($can_order) : ?><th class="wjsl-c-grip"><span class="screen-reader-text"><?php echo esc_html(__('Order', 'wp-job-portal')); ?></span></th><?php endif; ?>
                                        <th class="wjpl-c-cb"><input class="wjpl-cb wjpl-all" type="checkbox" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: what is listed */ __('Select all %s', 'wp-job-portal'), $c['nouns'])); ?>"></th>
                                        <th class="wjsl-c-name"><?php echo esc_html($c['noun_title']); ?></th>
                                        <?php foreach ($c['columns'] as $column) : ?>
                                            <th class="<?php echo esc_attr(isset($column[2]) ? $column[2] : ''); ?>"><?php echo esc_html($column[0]); ?></th>
                                        <?php endforeach; ?>
                                        <?php if (!empty($c['used_by'])) : ?><th class="wjsl-c-used"><?php echo esc_html(__('Used By', 'wp-job-portal')); ?></th><?php endif; ?>
                                        <th class="wjsl-c-status"><?php echo esc_html(__('Status', 'wp-job-portal')); ?></th>
                                        <th class="wjsl-c-acts"><?php echo esc_html(__('Actions', 'wp-job-portal')); ?></th>
                                    </tr></thead>
                                    <tbody>
                                    <?php foreach ($rows as $wpjobportal_index => $row) :
                                        $id = (int) $row->id;
                                        $edit = add_query_arg(array_map('rawurlencode', array('page' => $page, 'wpjobportallt' => $c['form'], 'wpjobportalid' => $id) + $url_args), admin_url('admin.php'));
                                        $is_published = (int) $row->{$c['published']} === 1;
                                        $is_default = $c['default_for'] !== '' && isset($row->{$c['default']}) && (int) $row->{$c['default']} === 1;
                                        $name = $label($row);
                                        $colour = ($c['colour'] !== '' && isset($row->{$c['colour']})) ? sanitize_hex_color((string) $row->{$c['colour']}) : '';
                                        // What uses this item, e.g. "6 jobs · 1 resume".
                                        $uses = array();
                                        $use_links = array();
                                        foreach ($c['used_by'] as $wpjobportal_u => $wpjobportal_use) {
                                            $wpjobportal_n = isset($used[$wpjobportal_u][$id]) ? (int) $used[$wpjobportal_u][$id] : 0;
                                            if ($wpjobportal_n > 0) {
                                                $wpjobportal_text = sprintf(translate_nooped_plural($wpjobportal_use['label'], $wpjobportal_n, 'wp-job-portal'), number_format_i18n($wpjobportal_n));
                                                $uses[] = $wpjobportal_text;
                                                $use_links[] = array($wpjobportal_text, !empty($wpjobportal_use['link']) ? admin_url(sprintf($wpjobportal_use['link'], $id)) : '');
                                            }
                                        }
                                        $first_n = isset($used[0][$id]) ? (int) $used[0][$id] : 0;
                                        $pct = $all_jobs > 0 ? max($first_n > 0 ? 3 : 0, min(100, round($first_n * 100 / $all_jobs))) : 0;
                                        // The module's own rules (the same checks its tasks make).
                                        $can_delete = true;
                                        if ($model && $c['can_delete'] !== '' && method_exists($model, $c['can_delete'])) {
                                            $can_delete = (bool) call_user_func(array($model, $c['can_delete']), $id);
                                        }
                                        $can_unpublish = true;
                                        if ($is_published && $model && $c['can_unpublish'] !== '' && method_exists($model, $c['can_unpublish'])) {
                                            $can_unpublish = (bool) call_user_func(array($model, $c['can_unpublish']), $id);
                                        }
                                        if ($is_default) {
                                            $why_not_delete = __('It is the default. Make another one the default first.', 'wp-job-portal');
                                        } elseif ($uses) {
                                            /* translators: %s: e.g. "6 jobs · 1 resume" */
                                            $why_not_delete = sprintf(__('Used by %s.', 'wp-job-portal'), implode(' · ', $uses));
                                        } else {
                                            $why_not_delete = __('Still in use elsewhere on the site.', 'wp-job-portal');
                                        }
                                        $why_locked = $is_default ? __('The default stays published. Make another one the default first.', 'wp-job-portal') : __('This one cannot be unpublished now.', 'wp-job-portal');
                                        $menu_id = 'wjsl-menu-' . $id;
                                        ?>
                                        <tr id="id_<?php echo esc_attr($id); ?>" data-id="<?php echo esc_attr($id); ?>">
                                            <?php if ($can_order) : ?>
                                                <td class="wjsl-c-grip"><span class="wjpl-fo-grip wjsl-grip" title="<?php echo esc_attr(__('Drag to reorder', 'wp-job-portal')); ?>" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg></span></td>
                                            <?php endif; ?>
                                            <td class="wjpl-c-cb">
                                                <input class="wjpl-cb wjpl-pick" type="checkbox" name="wpjobportal-cb[]" value="<?php echo esc_attr($id); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: item name */ __('Select %s', 'wp-job-portal'), $name)); ?>">
                                            </td>
                                            <td class="wjsl-c-name">
                                                <span class="wjsl-name">
                                                    <?php /* Colour dot only on lists that have a colour field (Job Types); the others all showed the same indigo dot. */ if ($c['colour'] !== '') : ?><span class="wjsl-ico" aria-hidden="true"<?php echo $colour ? ' style="background:' . esc_attr(self::tint($colour)) . '"' : ''; ?>><span class="wjsl-dot"<?php echo $colour ? ' style="background:' . esc_attr($colour) . '"' : ''; ?>></span></span><?php endif; ?>
                                                    <a class="wjsl-title" href="<?php echo esc_url($edit); ?>" data-wjsl-edit><?php echo esc_html($name); ?></a>
                                                    <?php if ($is_default) : ?><span class="wjsl-default"><svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l3 7 7 .6-5.3 4.6L18.3 22 12 18.1 5.7 22l1.6-7.8L2 9.6 9 9z"/></svg><?php echo esc_html(__('Default', 'wp-job-portal')); ?></span><?php endif; ?>
                                                </span>
                                            </td>
                                            <?php foreach ($c['columns'] as $column) : ?>
                                                <td class="<?php echo esc_attr(isset($column[2]) ? $column[2] : ''); ?>" data-l="<?php echo esc_attr($column[0]); ?>"><?php echo wp_kses(call_user_func($column[1], $row), WPJOBPORTAL_ALLOWED_TAGS); ?></td>
                                            <?php endforeach; ?>
                                            <?php if (!empty($c['used_by'])) : ?>
                                                <td class="wjsl-c-used" data-l="<?php echo esc_attr(__('Used By', 'wp-job-portal')); ?>">
                                                    <span class="wjsl-used">
                                                        <span class="wjsl-bar" aria-hidden="true"><span style="width:<?php echo esc_attr($pct); ?>%<?php echo $colour ? ';background:' . esc_attr($colour) : ''; ?>"></span></span>
                                                        <?php if ($use_links) : ?>
                                                            <span class="wjsl-usetext">
                                                            <?php foreach ($use_links as $wpjobportal_i => $wpjobportal_l) : ?><?php if ($wpjobportal_i > 0) : ?><span class="wjsl-sep" aria-hidden="true"> · </span><?php endif; ?><?php if ($wpjobportal_l[1] !== '') : ?><a href="<?php echo esc_url($wpjobportal_l[1]); ?>"><?php echo esc_html($wpjobportal_l[0]); ?></a><?php else : ?><span><?php echo esc_html($wpjobportal_l[0]); ?></span><?php endif; ?><?php endforeach; ?>
                                                            </span>
                                                        <?php else : ?>
                                                            <span class="wjsl-unused"><?php echo esc_html(__('Not used yet', 'wp-job-portal')); ?></span>
                                                        <?php endif; ?>
                                                    </span>
                                                </td>
                                            <?php endif; ?>
                                            <td class="wjsl-c-status" data-l="<?php echo esc_attr(__('Status', 'wp-job-portal')); ?>">
                                                <?php if ($is_published && !$can_unpublish) : ?>
                                                    <span class="wjsl-switch is-on is-locked" role="switch" aria-checked="true" aria-disabled="true" title="<?php echo esc_attr($why_locked); ?>"><span class="wjsl-track"><span class="wjsl-knob"></span></span><?php echo esc_html(__('Published', 'wp-job-portal')); ?><svg class="wjsl-lock" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span class="screen-reader-text"> — <?php echo esc_html($why_locked); ?></span></span>
                                                <?php else : ?>
                                                    <a class="wjsl-switch<?php echo $is_published ? ' is-on' : ''; ?>" role="switch" aria-checked="<?php echo $is_published ? 'true' : 'false'; ?>" href="<?php echo esc_url($task_url($is_published ? 'unpublish' : 'publish', $id)); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: item name */ __('Published: %s', 'wp-job-portal'), $name)); ?>"><span class="wjsl-track"><span class="wjsl-knob"></span></span><?php echo esc_html($is_published ? __('Published', 'wp-job-portal') : __('Not Published', 'wp-job-portal')); ?></a>
                                                <?php endif; ?>
                                            </td>
                                            <td class="wjsl-c-acts">
                                                <span class="wjsl-acts">
                                                    <a class="wjsl-ib" href="<?php echo esc_url($edit); ?>" data-wjsl-edit title="<?php echo esc_attr(__('Edit', 'wp-job-portal')); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: item name */ __('Edit %s', 'wp-job-portal'), $name)); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4zM13.5 6.5l4 4"/></svg></a>
                                                    <button class="wjsl-ib wjsl-more" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="<?php echo esc_attr($menu_id); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: item name */ __('More actions for %s', 'wp-job-portal'), $name)); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M5 12h.01M12 12h.01M19 12h.01"/></svg></button>
                                                    <span class="wjsl-menu" id="<?php echo esc_attr($menu_id); ?>" role="menu" hidden>
                                                        <?php if ($can_order) : ?>
                                                            <button type="button" role="menuitem" data-wjsl-move="up"><?php echo esc_html(__('Move Up', 'wp-job-portal')); ?></button>
                                                            <button type="button" role="menuitem" data-wjsl-move="down"><?php echo esc_html(__('Move Down', 'wp-job-portal')); ?></button>
                                                        <?php endif; ?>
                                                        <?php if ($c['default_for'] !== '' && !$is_default) : ?>
                                                            <a role="menuitem" href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=wpjobportal_common&task=makedefault&action=wpjobportaltask&for=' . rawurlencode($c['default_for']) . '&id=' . $id . ($pagenum > 1 ? '&pagenum=' . $pagenum : '')), 'wpjobportal_common_entity_nonce')); ?>"><?php echo esc_html(__('Make Default', 'wp-job-portal')); ?></a>
                                                        <?php endif; ?>
                                                        <?php if ($is_published && $can_unpublish) : ?>
                                                            <a role="menuitem" href="<?php echo esc_url($task_url('unpublish', $id)); ?>"><?php echo esc_html(__('Unpublish', 'wp-job-portal')); ?></a>
                                                        <?php elseif (!$is_published) : ?>
                                                            <a role="menuitem" href="<?php echo esc_url($task_url('publish', $id)); ?>"><?php echo esc_html(__('Publish', 'wp-job-portal')); ?></a>
                                                        <?php endif; ?>
                                                        <?php if ($c['row_links']) : foreach ((array) call_user_func($c['row_links'], $row) as $link_label => $link_url) : ?>
                                                            <a role="menuitem" href="<?php echo esc_url($link_url); ?>"><?php echo esc_html($link_label); ?></a>
                                                        <?php endforeach; endif; ?>
                                                        <span class="wjsl-menu-sep" role="separator"></span>
                                                        <?php if ($can_delete) : ?>
                                                            <a role="menuitem" class="wjsl-del" href="#" data-wjpl-row="delete" data-id="<?php echo esc_attr($id); ?>"><?php echo esc_html(__('Delete', 'wp-job-portal')); ?></a>
                                                        <?php else : ?>
                                                            <span class="wjsl-del is-off" role="menuitem" aria-disabled="true"><?php echo esc_html(__('Delete', 'wp-job-portal')); ?><small><?php echo esc_html($why_not_delete); ?></small></span>
                                                        <?php endif; ?>
                                                    </span>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php elseif ($total > 0) : ?>
                                <?php WPJOBPORTAL_Admin_List_UI::empty_state(__('Nothing on This Page', 'wp-job-portal'), __('This list has fewer pages now.', 'wp-job-portal'), array(__('Go to the first page', 'wp-job-portal') => $list_url)); ?>
                            <?php elseif ($filtered) : ?>
                                <?php WPJOBPORTAL_Admin_List_UI::empty_state(sprintf(/* translators: %s: what is listed */ __('No %s match these filters', 'wp-job-portal'), $c['nouns']), __('Try fewer words, or reset the filters.', 'wp-job-portal')); ?>
                            <?php else : ?>
                                <?php WPJOBPORTAL_Admin_List_UI::empty_state(sprintf(/* translators: %s: what is listed */ __('No %s yet', 'wp-job-portal'), $c['nouns']), __('Add the first one; it then appears in the job form.', 'wp-job-portal'), array(sprintf(/* translators: %s: what is added */ __('Add new %s', 'wp-job-portal'), $c['noun']) => $add_url)); ?>
                            <?php endif; ?>
                            </div>
                        </form>
                        <div class="wjsl-foot">
                        <?php if ($can_order) : ?>
                            <p class="wjsl-hint"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg><?php echo esc_html(__('Drag a row by its handle, or use Move up / Move down in its menu, to change the order on the site.', 'wp-job-portal')); ?></p>
                        <?php endif; ?>
                        <?php WPJOBPORTAL_Admin_List_UI::footer($total, $c['nouns'], function ($p) use ($list_url) {
                            return $p > 1 ? add_query_arg('pagenum', (int) $p, $list_url) : $list_url;
                        }); ?>
                        </div>
                    </section>

                    <div class="wjpl-selbar wjsl-bulkbar" role="region" aria-label="<?php echo esc_attr(__('Bulk actions', 'wp-job-portal')); ?>" hidden>
                        <b><span class="wjpl-selcount">0</span> <?php echo esc_html(__('selected', 'wp-job-portal')); ?></b>
                        <span class="wjsl-bsep" aria-hidden="true"></span>
                        <button class="wjpl-sb" type="button" data-wjpl-bulk="publish"><?php echo esc_html(__('Publish', 'wp-job-portal')); ?></button>
                        <button class="wjpl-sb" type="button" data-wjpl-bulk="unpublish"><?php echo esc_html(__('Unpublish', 'wp-job-portal')); ?></button>
                        <button class="wjpl-sb wjpl-del" type="button" data-wjpl-bulk="delete"><?php echo esc_html(__('Delete', 'wp-job-portal')); ?></button>
                        <span class="wjsl-bsep" aria-hidden="true"></span>
                        <button class="wjpl-sb wjpl-clear" type="button"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg><?php echo esc_html(__('Clear Selection', 'wp-job-portal')); ?></button>
                    </div>

                    <aside class="wjsl-panel" aria-labelledby="wjsl-panel-title" hidden>
                        <div class="wjsl-panel-head">
                            <div>
                                <h2 id="wjsl-panel-title"></h2>
                                <p class="wjsl-panel-sub"></p>
                            </div>
                            <button type="button" class="wjsl-panel-x" aria-label="<?php echo esc_attr($panel_text['close']); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                        </div>
                        <div class="wjsl-panel-body">
                            <div class="wjsl-panel-wait" role="status">
                                <span class="screen-reader-text"><?php echo esc_html($panel_text['loading']); ?></span>
                                <span class="wjsl-sk wjsl-sk-label"></span><span class="wjsl-sk wjsl-sk-input"></span>
                                <span class="wjsl-sk wjsl-sk-label"></span><span class="wjsl-sk wjsl-sk-input"></span>
                                <span class="wjsl-sk-dots"><?php echo str_repeat('<span class="wjsl-sk"></span>', 8); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup ?></span>
                                <span class="wjsl-sk wjsl-sk-box"></span>
                                <span class="wjsl-sk wjsl-sk-row"></span><span class="wjsl-sk wjsl-sk-row"></span>
                            </div>
                        </div>
                    </aside>

                    <dialog id="wjpl-delete" class="wjpl-dialog" aria-labelledby="wjpl-delete-title">
                        <h2 id="wjpl-delete-title"><?php echo esc_html(WPJOBPORTAL_Admin_List_UI::title_case(sprintf(/* translators: %s: what is deleted */ __('Delete %s?', 'wp-job-portal'), $c['nouns']))); ?></h2>
                        <p><?php
                            /* translators: %s: number selected (filled in by script) */
                            echo wp_kses(sprintf(__('Selected: %s. Items that jobs or resumes still use are kept.', 'wp-job-portal'), '<b class="wjpl-dlg-n">1</b>'), array('b' => array('class' => array())));
                        ?></p>
                        <div class="wjpl-dlg-acts">
                            <button type="button" class="wjpl-btn wjpl-btn-sec wjpl-dlg-cancel"><?php echo esc_html(__('Cancel', 'wp-job-portal')); ?></button>
                            <button type="button" class="wjpl-btn wjpl-btn-danger wjpl-dlg-ok"><?php echo esc_html(__('Delete', 'wp-job-portal')); ?></button>
                        </div>
                    </dialog>
                </div>
            </div>
        </div>
        <?php
        // Reset: an empty search posted to the list clears the saved one (as 2.7's reset did).
        wp_add_inline_script('wpjobportal-admin-list', 'jQuery(document).on("click", "[data-wjpl-reset]", function () { var $f = jQuery(this).closest("form"); $f.find("input[type=search], input[name=status]").val(""); $f.find(".wjpl-checks input").prop("checked", false); $f.trigger("submit"); });');
    }

    /**
     * Published / not published counts for the tabs.
     *
     * @param array $c List description.
     * @return array ['all' => int, 'pub' => int, 'unpub' => int]
     */
    private static function status_counts($c) {
        $out = array('all' => 0, 'pub' => 0, 'unpub' => 0);
        $table = preg_replace('/[^a-z0-9_]/', '', (string) $c['table']);
        $field = preg_replace('/[^a-z0-9_]/', '', (string) $c['published']);
        if ($table === '' || $field === '') {
            $out['all'] = isset(wpjobportal::$_data['total']) ? (int) wpjobportal::$_data['total'] : 0;
            return $out;
        }
        $db = wpjobportal::$_db;
        $where = array('1 = 1');
        foreach ((array) $c['scope'] as $column => $value) {
            $column = preg_replace('/[^a-z0-9_]/', '', (string) $column);
            if ($column !== '' && !empty($value)) { // 0 / '' = not limited (e.g. cities of a country, any state)
                $where[] = '`' . $column . '` = ' . (int) $value;
            }
        }
        $rows = (array) $db->get_results('SELECT `' . $field . '` AS s, COUNT(id) AS n FROM `' . $db->prefix . 'wj_portal_' . $table . '` WHERE ' . implode(' AND ', $where) . ' GROUP BY `' . $field . '`');
        foreach ($rows as $row) {
            $out['all'] += (int) $row->n;
            if ((int) $row->s === 1) {
                $out['pub'] += (int) $row->n;
            } else {
                $out['unpub'] += (int) $row->n;
            }
        }
        return $out;
    }

    /**
     * How many records use each item, per used_by entry: [entry index => [item id => count]].
     *
     * @param array $c List description.
     * @return array
     */
    private static function used_counts($c) {
        $out = array();
        $db = wpjobportal::$_db;
        foreach ((array) $c['used_by'] as $index => $use) {
            $table = preg_replace('/[^a-z0-9_]/', '', (string) $use['table']);
            $column = preg_replace('/[^a-z0-9_]/', '', (string) $use['column']);
            $out[$index] = array();
            if ($table === '' || $column === '') {
                continue;
            }
            // 'text' => true: the column holds item names as a comma list (job and resume tags).
            if (!empty($use['text'])) {
                $own = preg_replace('/[^a-z0-9_]/', '', (string) $c['table']);
                $name_col = preg_replace('/[^a-z0-9_]/', '', (string) $c['label']);
                $ids = array();
                foreach ((array) $db->get_results('SELECT id, `' . $name_col . '` AS t FROM `' . $db->prefix . 'wj_portal_' . $own . '`') as $item) {
                    $ids[strtolower(trim((string) $item->t))] = (int) $item->id;
                }
                foreach ((array) $db->get_col('SELECT `' . $column . '` FROM `' . $db->prefix . 'wj_portal_' . $table . "` WHERE `" . $column . "` <> ''") as $list) {
                    foreach (array_unique(array_map('trim', explode(',', strtolower((string) $list)))) as $name) {
                        if ($name !== '' && isset($ids[$name])) {
                            $out[$index][$ids[$name]] = (isset($out[$index][$ids[$name]]) ? $out[$index][$ids[$name]] : 0) + 1;
                        }
                    }
                }
                continue;
            }
            $rows = (array) $db->get_results('SELECT `' . $column . '` AS v, COUNT(id) AS n FROM `' . $db->prefix . 'wj_portal_' . $table . '` WHERE `' . $column . '` > 0 GROUP BY `' . $column . '`');
            foreach ($rows as $row) {
                $out[$index][(int) $row->v] = (int) $row->n;
            }
        }
        return $out;
    }

    /** Number of rows in a plugin table (for the Used by bar's scale). */
    private static function table_count($table) {
        $table = preg_replace('/[^a-z0-9_]/', '', (string) $table);
        if ($table === '') {
            return 0;
        }
        $db = wpjobportal::$_db;
        return (int) $db->get_var('SELECT COUNT(id) FROM `' . $db->prefix . 'wj_portal_' . $table . '`');
    }

    /** A light tint of a colour, for the square behind its dot. */
    public static function tint($colour) {
        $hex = ltrim((string) $colour, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (!preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            return '#eef2ff';
        }
        $rgb = array(hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)));
        foreach ($rgb as $i => $v) {
            $rgb[$i] = (int) round($v + (255 - $v) * 0.86);
        }
        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }

    /** A colour swatch for a cell. */
    public static function swatch($colour) {
        $colour = sanitize_hex_color((string) $colour);
        return $colour ? '<span class="wjpl-swatch" style="background:' . esc_attr($colour) . '"></span> <code>' . esc_html($colour) . '</code>' : '';
    }
}
