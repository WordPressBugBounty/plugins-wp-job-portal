<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
wp_enqueue_script( 'wpjobportal-res-tables', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/responsivetable.js', array(), wpjobportal_asset_version('includes/js/responsivetable.js'), false );
wp_enqueue_script('jquery-ui-sortable');
$wpjobportal_protocol = is_ssl() ? "https://" : "http://";
wp_enqueue_style('jquery-ui-css', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/jquery-ui-smoothness.css', array(), wpjobportal_asset_version('includes/css/jquery-ui-smoothness.css'));
wp_enqueue_script( 'jquery-multisortable', esc_url(WPJOBPORTAL_PLUGIN_URL).'/includes/js/jquery.multisortable.js', array(), wpjobportal_asset_version('includes/js/jquery.multisortable.js'), false );
?>
<!-- main wrapper -->
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
     <!-- left menu -->
    <div id="wpjobportaladmin-leftmenu">
        <?php  WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <div id="full_background" style="display:none;"></div>
        <div id="popup_main" style="display:none;"></div>
        <?php
            $wpjobportal_msgkey = WPJOBPORTALincluder::getJSModel('fieldordering')->getMessagekey();
            WPJOBPORTALMessages::getLayoutMessage($wpjobportal_msgkey);
        ?>
        <?php
        /*
         * Settings › Forms & fields, 2026-11: the short lists' design (Job types mockup) - title row
         * with a summary line, the white tab bar of the forms, a card with tabs (All / On for users /
         * Off for users / Required), search, the fields in their form order with On/Off switches,
         * Edit + ⋯ per row, an amber "order not saved" bar, the dark bulk bar. Behaviour unchanged:
         * the same switch, bulk, delete and save-ordering tasks; rows dragged with 2.7's
         * multisortable (several selected rows move together) or Move up / Move down.
         */
        WPJOBPORTAL_Admin_List_UI::enqueue();
        wp_enqueue_script('wpjobportal-admin-lookup');
        $wpjobportal_ff = (int) wpjobportal::$wpjobportal_data['fieldfor'];
        $wpjobportal_rows = !empty(wpjobportal::$_data[0]) ? (array) wpjobportal::$_data[0] : array();
        $wpjobportal_fnonce = 'wpjobportal_field_nonce';
        $wpjobportal_forms = array(1 => __('Company', 'wp-job-portal'), 2 => __('Job', 'wp-job-portal'), 3 => __('Resume', 'wp-job-portal'), 4 => __('User', 'wp-job-portal'), 5 => __('Quick Apply', 'wp-job-portal'), 6 => __('Job Alert', 'wp-job-portal'));
        /* translators: %s: form name, e.g. Company */
        $wpjobportal_title = WPJOBPORTAL_Admin_List_UI::title_case(isset($wpjobportal_forms[$wpjobportal_ff]) ? sprintf(__('%s Fields', 'wp-job-portal'), $wpjobportal_forms[$wpjobportal_ff]) : __('Form Fields', 'wp-job-portal'));
        $wpjobportal_list_url = admin_url('admin.php?page=wpjobportal_fieldordering&ff=' . $wpjobportal_ff);
        $wpjobportal_add_url = ($wpjobportal_ff !== 5 && $wpjobportal_ff !== 6) ? admin_url('admin.php?page=wpjobportal_customfield&wpjobportallt=formuserfield&ff=' . $wpjobportal_ff) : '';

        // Counts for the summary and the tabs: the fields this list shows, without the filters.
        $wpjobportal_base = 'FROM `' . wpjobportal::$_db->prefix . 'wj_portal_fieldsordering` AS field WHERE field.fieldfor = ' . $wpjobportal_ff;
        if ($wpjobportal_ff === 3) {
            $wpjobportal_base .= " AND field.field NOT IN ('heighestfinisheducation','employer_supervisor','resume','section_resume')";
            if (!in_array('advanceresumebuilder', wpjobportal::$_active_addons, true)) {
                $wpjobportal_base .= ' AND field.section = 1';
            }
        } elseif ($wpjobportal_ff === 2) {
            $wpjobportal_base .= " AND field.field NOT IN ('sendmeresume','sendemail')";
        }
        $wpjobportal_c = wpjobportal::$_db->get_row('SELECT COUNT(field.id) AS total, SUM(field.published = 1) AS uon, SUM(field.published = 0) AS uoff, SUM(field.required = 1) AS req, SUM(field.isuserfield = 1) AS custom ' . $wpjobportal_base);
        $wpjobportal_cnt = array(
            'all' => $wpjobportal_c ? (int) $wpjobportal_c->total : count($wpjobportal_rows),
            'on' => $wpjobportal_c ? (int) $wpjobportal_c->uon : 0,
            'off' => $wpjobportal_c ? (int) $wpjobportal_c->uoff : 0,
            'req' => $wpjobportal_c ? (int) $wpjobportal_c->req : 0,
            'custom' => $wpjobportal_c ? (int) $wpjobportal_c->custom : 0,
        );
        // 2.9.2: the filter may not be set (an unknown field group in the address); read it with defaults.
        $wpjobportal_flt = (isset(wpjobportal::$_data['filter']) && is_array(wpjobportal::$_data['filter'])) ? wpjobportal::$_data['filter'] : array();
        $wpjobportal_f_title = isset($wpjobportal_flt['title']) ? (string) $wpjobportal_flt['title'] : '';
        $wpjobportal_f_u = (isset($wpjobportal_flt['ustatus']) && is_numeric($wpjobportal_flt['ustatus'])) ? (string) (int) $wpjobportal_flt['ustatus'] : '';
        $wpjobportal_f_r = (isset($wpjobportal_flt['required']) && is_numeric($wpjobportal_flt['required'])) ? (string) (int) $wpjobportal_flt['required'] : '';
        $wpjobportal_tab = $wpjobportal_f_r === '1' ? 'req' : ($wpjobportal_f_u === '1' ? 'on' : ($wpjobportal_f_u === '0' ? 'off' : 'all'));
        $wpjobportal_odd_filter = ($wpjobportal_f_r !== '' && $wpjobportal_f_r !== '1') || ($wpjobportal_f_r === '1' && $wpjobportal_f_u !== '');
        $wpjobportal_filtered = $wpjobportal_f_title !== '' || $wpjobportal_f_u !== '' || $wpjobportal_f_r !== '';
        $wpjobportal_can_order = !$wpjobportal_filtered && count($wpjobportal_rows) > 1;

        /* translators: 1: number of fields, 2: number of custom fields */
        $wpjobportal_summary = sprintf(_n('%1$s field', '%1$s fields', $wpjobportal_cnt['all'], 'wp-job-portal'), number_format_i18n($wpjobportal_cnt['all']));
        /* translators: %s: number */
        $wpjobportal_summary .= '  ·  ' . sprintf(__('%s custom', 'wp-job-portal'), number_format_i18n($wpjobportal_cnt['custom']));
        /* translators: %s: number */
        $wpjobportal_summary .= '  ·  ' . sprintf(__('%s required', 'wp-job-portal'), number_format_i18n($wpjobportal_cnt['req']));
        $wpjobportal_more = array();
        $wpjobportal_form_links = array(
            1 => array(__('Open the company form', 'wp-job-portal'), 'admin.php?page=wpjobportal_company&wpjobportallt=formcompany'),
            2 => array(__('Open the Job Form', 'wp-job-portal'), 'admin.php?page=wpjobportal_job&wpjobportallt=formjob'),
            3 => array(__('Open the resume form', 'wp-job-portal'), 'admin.php?page=wpjobportal_resume&wpjobportallt=formresume'),
            6 => array(__('Open the job alert form', 'wp-job-portal'), 'admin.php?page=wpjobportal_jobalert&wpjobportallt=formjobalert'),
        );
        if (isset($wpjobportal_form_links[$wpjobportal_ff])) {
            $wpjobportal_more[$wpjobportal_form_links[$wpjobportal_ff][0]] = admin_url($wpjobportal_form_links[$wpjobportal_ff][1]);
        }

        $wpjobportal_switch = function ($row, $task_on, $task_off, $is_on, $label) use ($wpjobportal_ff, $wpjobportal_fnonce) {
            $task = $is_on ? $task_off : $task_on;
            $url = wp_nonce_url(admin_url('admin.php?page=wpjobportal_fieldordering&task=' . $task . '&action=wpjobportaltask&wpjobportal-cb[]=' . (int) $row->id . '&ff=' . $wpjobportal_ff), $wpjobportal_fnonce);
            /* translators: 1: Users / Visitors / Required, 2: field title */
            $aria = sprintf(__('%1$s: %2$s', 'wp-job-portal'), $label, wpjobportal::wpjobportal_getVariableValue($row->fieldtitle));
            // The switch alone (owner 2026-11-19: calmer than three columns of On/Off words); the state is in aria and the tooltip.
            echo '<a class="wjsl-switch wjff-sw' . ($is_on ? ' is-on' : '') . '" role="switch" aria-checked="' . ($is_on ? 'true' : 'false') . '" href="' . esc_url($url) . '" aria-label="' . esc_attr($aria) . '" title="' . esc_attr($label . ': ' . ($is_on ? __('On', 'wp-job-portal') : __('Off', 'wp-job-portal'))) . '"><span class="wjsl-track"><span class="wjsl-knob"></span></span></a>';
        };
        $wpjobportal_locked = function ($text, $on, $why) {
            // A small grey lock; what it means (Always on, Always, Not allowed) is in the tooltip and for screen readers.
            echo '<span class="wjff-lock' . ($on ? ' is-on' : '') . '" title="' . esc_attr($text . ' — ' . $why) . '"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span class="screen-reader-text">' . esc_html($text . ' — ' . $why) . '</span></span>';
        };
        $wpjobportal_detail = array('WPJOBPORTAL_Admin_List_UI', 'field_detail');
        ?>
        <div class="wjpl wjsl wjff" data-form="" data-panel="{}">
            <?php
            WPJOBPORTAL_Admin_List_UI::top_bar(WPJOBPORTAL_Admin_List_UI::menu_crumbs());
            WPJOBPORTAL_Admin_List_UI::title_row($wpjobportal_title, $wpjobportal_summary, $wpjobportal_more, $wpjobportal_add_url !== '' ? array('label' => __('Add New Field', 'wp-job-portal'), 'url' => $wpjobportal_add_url) : array());
            // What the two switch columns mean (owner 2026-11-20: "Users / Visitors" was unclear).
            echo '<p class="wjff-help">' . esc_html__('Turn each field on or off for signed-in users and for visitors, and choose which are required.', 'wp-job-portal') . '</p>';
            WPJOBPORTAL_Admin_List_UI::section_tabs();
            ?>
            <section class="wjpl-card wjsl-card" aria-label="<?php echo esc_attr($wpjobportal_title); ?>">
                <?php // A post form, so the saved search keeps working (the model reads title, ustatus, required). ?>
                <form class="wjpl-filters wjsl-filters" name="wpjobportalform" id="wpjobportalform" method="post" action="<?php echo esc_url($wpjobportal_list_url); ?>">
                    <input type="hidden" name="WPJOBPORTAL_form_search" value="WPJOBPORTAL_SEARCH">
                    <input type="hidden" name="ustatus" value="<?php echo esc_attr($wpjobportal_f_u); ?>">
                    <input type="hidden" name="required" value="<?php echo esc_attr($wpjobportal_f_r); ?>">
                    <div class="wjsl-tabs" role="tablist" aria-label="<?php echo esc_attr(__('Show', 'wp-job-portal')); ?>">
                        <?php foreach (array(
                            'all' => array(__('All', 'wp-job-portal'), '', ''),
                            'on' => array(__('Shown When Signed In', 'wp-job-portal'), '1', ''),
                            'off' => array(__('Hidden When Signed In', 'wp-job-portal'), '0', ''),
                            'req' => array(__('Required', 'wp-job-portal'), '', '1'),
                        ) as $wpjobportal_key => $wpjobportal_t) : ?>
                            <button type="button" role="tab" class="wjsl-tab wjff-tab" data-ustatus="<?php echo esc_attr($wpjobportal_t[1]); ?>" data-required="<?php echo esc_attr($wpjobportal_t[2]); ?>" aria-selected="<?php echo ($wpjobportal_key === $wpjobportal_tab && !$wpjobportal_odd_filter) ? 'true' : 'false'; ?>"><?php echo esc_html($wpjobportal_t[0]); ?><span class="wjsl-tab-n"><?php echo esc_html(number_format_i18n($wpjobportal_cnt[$wpjobportal_key])); ?></span></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="wjsl-tools">
                        <label class="wjpl-search wjsl-search">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                            <input class="wjpl-inp" type="search" name="title" id="title" value="<?php echo esc_attr($wpjobportal_f_title); ?>" placeholder="<?php echo esc_attr(__('Search field titles', 'wp-job-portal')); ?>" aria-label="<?php echo esc_attr(__('Search field titles', 'wp-job-portal')); ?>">
                        </label>
                        <button class="wjpl-btn wjpl-btn-sec wjpl-search-go" type="submit" name="btnsubmit" value="1"><?php echo esc_html(__('Search', 'wp-job-portal')); ?></button>
                        <?php if ($wpjobportal_filtered) : ?>
                            <button class="wjpl-linkbtn wjsl-reset" type="button" data-wjff-reset><?php echo esc_html(__('Reset Filters', 'wp-job-portal')); ?></button>
                        <?php endif; ?>
                    </div>
                </form>

                <form id="wpjobportal-list-form" class="wjpl-bulkform" method="post" action="<?php echo esc_url_raw(admin_url('admin.php?page=wpjobportal_fieldordering')); ?>"
                    data-saveorder-action="<?php echo esc_url(admin_url('admin.php?page=wpjobportal&task=saveordering')); ?>"
                    data-task-upub="fieldpublished" data-task-uunpub="fieldunpublished" data-task-vpub="visitorfieldpublished" data-task-vunpub="visitorfieldunpublished" data-task-req="fieldrequired" data-task-notreq="fieldnotrequired">
                    <?php if ($wpjobportal_can_order) : ?>
                        <div class="wjsl-unsaved" role="status" hidden>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                            <span><?php echo esc_html(__('The new order is not saved yet. The form shows the fields in this order.', 'wp-job-portal')); ?></span>
                            <button class="wjsl-undo" type="button" data-wjsl-undo><?php echo esc_html(__('Undo', 'wp-job-portal')); ?></button>
                            <button class="wjpl-btn wjpl-btn-pri" type="button" id="saveordering" data-wjpl-saveorder><?php echo esc_html(__('Save Order', 'wp-job-portal')); ?></button>
                        </div>
                    <?php endif; ?>
                    <div class="wjpl-tw">
                    <?php if (!empty($wpjobportal_rows)) : ?>
                        <table class="wjpl-table wjsl-table wjff-table" id="wpjobportal-table">
                            <thead><tr>
                                <?php if ($wpjobportal_can_order) : ?><th class="wjsl-c-grip"><span class="screen-reader-text"><?php echo esc_html(__('Order', 'wp-job-portal')); ?></span></th><?php endif; ?>
                                <th class="wjpl-c-cb"><input class="wjpl-cb wjpl-all" type="checkbox" aria-label="<?php echo esc_attr(__('Select all fields', 'wp-job-portal')); ?>"></th>
                                <th class="wjsl-c-name"><?php echo esc_html(__('Field', 'wp-job-portal')); ?></th>
                                <th class="wjff-c-sw" title="<?php echo esc_attr(__('Shown on the form to people who are signed in.', 'wp-job-portal')); ?>"><?php echo esc_html(__('Signed In', 'wp-job-portal')); ?></th>
                                <th class="wjff-c-sw" title="<?php echo esc_attr(__('Shown on the form to visitors who are not signed in.', 'wp-job-portal')); ?>"><?php echo esc_html(__('Visitors', 'wp-job-portal')); ?></th>
                                <th class="wjff-c-sw"><?php echo esc_html(__('Required', 'wp-job-portal')); ?></th>
                                <th class="wjsl-c-acts"><?php echo esc_html(__('Actions', 'wp-job-portal')); ?></th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($wpjobportal_rows as $wpjobportal_row) :
                                $wpjobportal_id = (int) $wpjobportal_row->id;
                                $wpjobportal_is_head = (int) $wpjobportal_row->is_section_headline === 1;
                                $wpjobportal_is_custom = (int) $wpjobportal_row->isuserfield === 1;
                                $wpjobportal_ftitle = wpjobportal::wpjobportal_getVariableValue($wpjobportal_row->fieldtitle);
                                $wpjobportal_edit = admin_url('admin.php?page=wpjobportal_fieldordering&wpjobportallt=formuserfield&ff=' . $wpjobportal_ff . '&wpjobportalid=' . $wpjobportal_id);
                                $wpjobportal_menu_id = 'wjsl-menu-' . $wpjobportal_id;
                                ?>
                                <tr class="sortable<?php echo $wpjobportal_is_head ? ' wjff-head' : ''; ?>" id="id_<?php echo esc_attr($wpjobportal_id); ?>" data-id="<?php echo esc_attr($wpjobportal_id); ?>">
                                    <?php if ($wpjobportal_can_order) : ?>
                                        <td class="wjsl-c-grip"><span class="wjpl-fo-grip wjff-grip" title="<?php echo esc_attr(__('Drag to reorder', 'wp-job-portal')); ?>" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg></span></td>
                                    <?php endif; ?>
                                    <td class="wjpl-c-cb"><input class="wjpl-cb wjpl-pick wpjobportal-cb" type="checkbox" name="wpjobportal-cb[]" value="<?php echo esc_attr($wpjobportal_id); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: field title */ __('Select %s', 'wp-job-portal'), $wpjobportal_ftitle)); ?>"></td>
                                    <td class="wjsl-c-name">
                                        <span class="wjff-name">
                                            <span class="wjff-name-1">
                                                <a class="wjsl-title" href="<?php echo esc_url($wpjobportal_edit); ?>"><?php echo esc_html($wpjobportal_ftitle); ?></a>
                                                <?php if ($wpjobportal_is_custom) : ?><span class="wjff-badge wjff-b-custom"><?php echo esc_html(__('Custom', 'wp-job-portal')); ?></span><?php endif; ?>
                                            </span>
                                            <span class="wjff-meta"><?php echo esc_html(call_user_func($wpjobportal_detail, $wpjobportal_row)); ?></span>
                                        </span>
                                    </td>
                                    <td class="wjff-c-sw" data-l="<?php echo esc_attr(__('Signed In', 'wp-job-portal')); ?>">
                                        <?php if ((int) $wpjobportal_row->cannotunpublish === 1) { $wpjobportal_locked(__('Always on', 'wp-job-portal'), true, __('The form needs this field.', 'wp-job-portal')); } else { $wpjobportal_switch($wpjobportal_row, 'fieldpublished', 'fieldunpublished', (int) $wpjobportal_row->published === 1, __('Signed In', 'wp-job-portal')); } ?>
                                    </td>
                                    <td class="wjff-c-sw" data-l="<?php echo esc_attr(__('Visitors', 'wp-job-portal')); ?>">
                                        <?php if ((int) $wpjobportal_row->cannotunpublish === 1) { $wpjobportal_locked(__('Always on', 'wp-job-portal'), true, __('The form needs this field.', 'wp-job-portal')); } else { $wpjobportal_switch($wpjobportal_row, 'visitorfieldpublished', 'visitorfieldunpublished', (int) $wpjobportal_row->isvisitorpublished === 1, __('Visitors', 'wp-job-portal')); } ?>
                                    </td>
                                    <td class="wjff-c-sw" data-l="<?php echo esc_attr(__('Required', 'wp-job-portal')); ?>">
                                        <?php
                                        if ($wpjobportal_is_head) {
                                            echo '<span class="wjff-na" aria-label="' . esc_attr(__('Not a field', 'wp-job-portal')) . '">—</span>';
                                        } elseif ((int) $wpjobportal_row->sys === 1 || $wpjobportal_row->field === 'termsandconditions') {
                                            $wpjobportal_locked(__('Always', 'wp-job-portal'), true, __('The form always asks for this field.', 'wp-job-portal'));
                                        } elseif (in_array($wpjobportal_row->field, array('resumefiles', 'photo', 'logo'), true) || $wpjobportal_row->userfieldtype === 'file') {
                                            $wpjobportal_locked(__('Not allowed', 'wp-job-portal'), false, __('File upload fields cannot be made required.', 'wp-job-portal'));
                                        } else {
                                            $wpjobportal_switch($wpjobportal_row, 'fieldrequired', 'fieldnotrequired', (int) $wpjobportal_row->required === 1, __('Required', 'wp-job-portal'));
                                        }
                                        ?>
                                    </td>
                                    <td class="wjsl-c-acts">
                                        <span class="wjsl-acts">
                                            <a class="wjsl-ib" href="<?php echo esc_url($wpjobportal_edit); ?>" title="<?php echo esc_attr(__('Edit', 'wp-job-portal')); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: field title */ __('Edit %s', 'wp-job-portal'), $wpjobportal_ftitle)); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4zM13.5 6.5l4 4"/></svg></a>
                                            <button class="wjsl-ib wjsl-more" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="<?php echo esc_attr($wpjobportal_menu_id); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: field title */ __('More actions for %s', 'wp-job-portal'), $wpjobportal_ftitle)); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M5 12h.01M12 12h.01M19 12h.01"/></svg></button>
                                            <span class="wjsl-menu" id="<?php echo esc_attr($wpjobportal_menu_id); ?>" role="menu" hidden>
                                                <?php if ($wpjobportal_can_order) : ?>
                                                    <button type="button" role="menuitem" data-wjsl-move="up"><?php echo esc_html(__('Move Up', 'wp-job-portal')); ?></button>
                                                    <button type="button" role="menuitem" data-wjsl-move="down"><?php echo esc_html(__('Move Down', 'wp-job-portal')); ?></button>
                                                <?php endif; ?>
                                                <a role="menuitem" href="<?php echo esc_url($wpjobportal_edit); ?>"><?php echo esc_html(__('Edit', 'wp-job-portal')); ?></a>
                                                <span class="wjsl-menu-sep" role="separator"></span>
                                                <?php if ($wpjobportal_is_custom) : ?>
                                                    <a role="menuitem" class="wjsl-del" href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=wpjobportal_fieldordering&task=remove&action=wpjobportaltask&fieldid=' . $wpjobportal_id . '&ff=' . $wpjobportal_ff . ($wpjobportal_is_head ? '&is_section_headline=1' : '')), $wpjobportal_fnonce)); ?>" onclick="return confirm('<?php echo esc_js(__('Delete this field? Values people entered in it are deleted too.', 'wp-job-portal')); ?>');"><?php echo esc_html(__('Delete', 'wp-job-portal')); ?></a>
                                                <?php else : ?>
                                                    <span class="wjsl-del is-off" role="menuitem" aria-disabled="true"><?php echo esc_html(__('Delete', 'wp-job-portal')); ?><small><?php echo esc_html(__('Only custom fields can be deleted. Switch it off instead.', 'wp-job-portal')); ?></small></span>
                                                <?php endif; ?>
                                            </span>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else : ?>
                        <?php
                        $wpjobportal_actions = array();
                        if ($wpjobportal_add_url !== '') {
                            $wpjobportal_actions[__('Add New Field', 'wp-job-portal')] = $wpjobportal_add_url;
                        }
                        WPJOBPORTAL_Admin_List_UI::empty_state(__('No Fields Match These Filters', 'wp-job-portal'), __('Try fewer words, or reset the filters.', 'wp-job-portal'), $wpjobportal_actions);
                        ?>
                    <?php endif; ?>
                    </div>
                    <input type="hidden" name="task" id="task" value="">
                    <input type="hidden" name="bulkop" value="">
                    <input type="hidden" name="pagenum" value="">
                    <input type="hidden" name="form_request" value="wpjobportal">
                    <input type="hidden" name="fieldfor" value="<?php echo esc_attr($wpjobportal_ff); ?>">
                    <input type="hidden" name="ff" value="<?php echo esc_attr($wpjobportal_ff); ?>">
                    <input type="hidden" name="fields_ordering_new" id="fields_ordering_new" value="">
                    <input type="hidden" name="ordering_for" value="fieldordering">
                    <input type="hidden" name="pagenum_for_ordering" value="<?php echo esc_attr(WPJOBPORTALrequest::getVar('pagenum', 'get', 1)); ?>">
                    <input type="hidden" name="_wpnonce" value="<?php echo esc_attr(wp_create_nonce($wpjobportal_fnonce)); ?>">
                </form>
                <div class="wjsl-foot">
                    <p class="wjsl-hint">
                        <?php if ($wpjobportal_can_order) : ?><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg><?php echo esc_html(__('Drag a row by its handle (tick several to move them together), or use Move up / Move down in its menu.', 'wp-job-portal')); ?><?php else : ?><?php echo esc_html(__('Reset the filters to change the order.', 'wp-job-portal')); ?><?php endif; ?>
                        <span class="wjff-note"><?php echo esc_html(__('File upload fields and text editor fields cannot be made required.', 'wp-job-portal')); ?></span>
                    </p>
                    <span class="wjsl-count"><?php /* translators: %s: number of fields */ echo esc_html(sprintf(_n('Showing %s field', 'Showing %s fields', count($wpjobportal_rows), 'wp-job-portal'), number_format_i18n(count($wpjobportal_rows)))); ?></span>
                </div>
            </section>

            <div class="wjpl-selbar wjsl-bulkbar wjff-bulkbar" role="region" aria-label="<?php echo esc_attr(__('Bulk actions', 'wp-job-portal')); ?>" hidden>
                <b><span class="wjpl-selcount">0</span> <?php echo esc_html(__('selected', 'wp-job-portal')); ?></b>
                <span class="wjsl-bsep" aria-hidden="true"></span>
                <span class="wjff-bgrp"><?php echo esc_html(__('Signed In', 'wp-job-portal')); ?>
                    <button class="wjpl-sb" type="button" data-wjpl-bulk="upub"><?php echo esc_html(__('On', 'wp-job-portal')); ?></button>
                    <button class="wjpl-sb" type="button" data-wjpl-bulk="uunpub"><?php echo esc_html(__('Off', 'wp-job-portal')); ?></button>
                </span>
                <span class="wjff-bgrp"><?php echo esc_html(__('Visitors', 'wp-job-portal')); ?>
                    <button class="wjpl-sb" type="button" data-wjpl-bulk="vpub"><?php echo esc_html(__('On', 'wp-job-portal')); ?></button>
                    <button class="wjpl-sb" type="button" data-wjpl-bulk="vunpub"><?php echo esc_html(__('Off', 'wp-job-portal')); ?></button>
                </span>
                <span class="wjff-bgrp"><?php echo esc_html(__('Required', 'wp-job-portal')); ?>
                    <button class="wjpl-sb" type="button" data-wjpl-bulk="req"><?php echo esc_html(__('On', 'wp-job-portal')); ?></button>
                    <button class="wjpl-sb" type="button" data-wjpl-bulk="notreq"><?php echo esc_html(__('Off', 'wp-job-portal')); ?></button>
                </span>
                <span class="wjsl-bsep" aria-hidden="true"></span>
                <button class="wjpl-sb wjpl-clear" type="button"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg><?php echo esc_html(__('Clear Selection', 'wp-job-portal')); ?></button>
            </div>
        </div>
    </div>
</div>
<?php
wp_register_script('wpjobportal-inline-handle', '', array(), WPJOBPORTAL_VERSION, false);
wp_enqueue_script('wpjobportal-inline-handle');
wp_add_inline_script('wpjobportal-inline-handle', "
    jQuery(function ($) {
        var \$list = $('.wjff'), \$filters = \$list.find('form.wjsl-filters'), \$form = \$list.find('form.wjpl-bulkform'), \$body = $('#wpjobportal-table tbody');
        // Tabs set the two filters the model reads (users On/Off, required), then post the filter form.
        \$list.find('.wjff-tab').on('click', function (e) {
            e.stopPropagation();
            \$filters.find('input[name=ustatus]').val(String($(this).data('ustatus')));
            \$filters.find('input[name=required]').val(String($(this).data('required')));
            \$filters.trigger('submit');
        });
        // Reset: empty filters posted clear the saved search (as 2.7's Reset did).
        \$list.on('click', '[data-wjff-reset]', function () {
            \$filters.find('input[name=title], input[name=ustatus], input[name=required]').val('');
            \$filters.trigger('submit');
        });
        // Save order posts to the plugin's saveordering task (it returns here).
        \$list.find('#saveordering').on('click', function () { \$form.attr('action', \$form.data('saveorder-action')); });
        // 2.7's drag ordering (multisortable: ticked rows move together); after a move the amber bar shows.
        if (\$body.length && \$list.find('.wjff-grip').length && $.fn.multisortable) {
            var original = \$body.children('tr').map(function () { return this.id; }).get();
            \$body.multisortable({
                items: '.sortable',
                selectedClass: 'wjff-dragsel',
                handle: '.wjff-grip',
                stop: function () {
                    var now = \$body.children('tr').map(function () { return this.id; }).get();
                    \$body.children('tr').each(function () { if (original.indexOf(this.id) !== now.indexOf(this.id)) { $(this).addClass('wjsl-moved'); } });
                    \$list.find('.wjsl-unsaved').prop('hidden', now.join() === original.join());
                    $('input#fields_ordering_new').val(\$body.sortable('serialize'));
                }
            });
        }
    });
");
