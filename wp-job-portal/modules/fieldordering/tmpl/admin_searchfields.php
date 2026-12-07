<?php
    if(!defined('ABSPATH'))
     die('Restricted Access');
    wp_enqueue_script( 'wpjobportal-res-tables', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/responsivetable.js', array(), wpjobportal_asset_version('includes/js/responsivetable.js'), false );
    wp_enqueue_script('jquery-ui-sortable');
    $wpjobportal_protocol = is_ssl() ? "https://" : "http://";
    wp_enqueue_style('jquery-ui-css', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/jquery-ui-smoothness.css', array(), wpjobportal_asset_version('includes/css/jquery-ui-smoothness.css'));
    $wpjobportal_searchable_combo = array(
         (object) array('id' => 1, 'text' => esc_html(__('Enabled', 'wp-job-portal'))),
         (object) array('id' => 0, 'text' => esc_html(__('Disabled', 'wp-job-portal'))));
?>
<!-- main wrapper -->
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <!-- left menu -->
    <div id="wpjobportaladmin-leftmenu">
        <?php  WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <div id="full_background" style="display:none;"></div>
        <div id="popup_main" style="display:none;">
            <span class="popup-top">
                <span id="popup_title" ></span>
                <img id="popup_cross" alt="<?php echo esc_attr__('Close', 'wp-job-portal'); ?>" onClick="closePopup();" src="<?php echo  esc_url(WPJOBPORTAL_PLUGIN_URL);?>includes/images/popup-close.png">
            </span>
            <?php $wpjobportal_ff = wpjobportal::$wpjobportal_data["fieldfor"]; ?>
            <form id="wpjobportal-form" class="popup-field-from" method="post" action="<?php echo esc_url_raw(admin_url("admin.php?page=wpjobportal_fieldordering&task=savesearchfieldordering&action=wpjobportaltask&fieldfor=$wpjobportal_ff&ff=$wpjobportal_ff"));?>">
                <div class="popup-field-wrapper">
                    <div class="popup-field-title"><?php echo  esc_html(__('User Search', 'wp-job-portal'));?></div>
                    <div class="popup-field-obj"><?php echo  wp_kses(WPJOBPORTALformfield::select('search_user', $wpjobportal_searchable_combo, 0, '', array('class' => 'inputbox one')),WPJOBPORTAL_ALLOWED_TAGS);?></div>
                </div>
                <div class="popup-field-wrapper">
                    <div class="popup-field-title"><?php echo  esc_html(__('Visitor Search', 'wp-job-portal'));?></div>
                    <div class="popup-field-obj"><?php echo  wp_kses(WPJOBPORTALformfield::select('search_visitor', $wpjobportal_searchable_combo, 0, '', array('class' => 'inputbox one')),WPJOBPORTAL_ALLOWED_TAGS);?></div>
                </div>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('form_request', 'wpjobportal'),WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('id',''),WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('fieldfor',wpjobportal::$wpjobportal_data['fieldfor']),WPJOBPORTAL_ALLOWED_TAGS); ?>
                <?php echo wp_kses(WPJOBPORTALformfield::hidden('_wpnonce',wp_create_nonce('wpjobportal_field_nonce')),WPJOBPORTAL_ALLOWED_TAGS); ?>
                <div class="popup-act-btn-wrp">
                    <?php echo  wp_kses(WPJOBPORTALformfield::submitbutton('save', esc_html(__('Save', 'wp-job-portal')), array('class' => 'button popup-act-btn')),WPJOBPORTAL_ALLOWED_TAGS); ?>
                </div>
            </form>
        </div>
        <?php
            wp_register_script( 'wpjobportal-inline-handle', '', array(), WPJOBPORTAL_VERSION, false );
            wp_enqueue_script( 'wpjobportal-inline-handle' );
            $wpjobportal_inline_js_script = "
                jQuery(document).ready(function () {
                    jQuery('div#full_background').click(function () {
                        closePopup();
                    });
                    // Drag ordering: wpjobportal-admin-lookup.js (handle, amber bar, Undo, Save order).
                });

                function showPopupAndSetValues(id,title_string, search_user, search_visitor) {
                    jQuery('select#search_user').val(search_user);
                    jQuery('select#search_visitor').val(search_visitor);
                    jQuery('input#id').val(id);
                    jQuery('span#popup_title').text(title_string); /* 2.9.3: as text */
                    jQuery('div#full_background').css('display', 'block');
                    jQuery('div#popup_main').slideDown('slow');
                }

                function closePopup() {
                    jQuery('div#popup_main').slideUp('slow');
                    setTimeout(function () {
                        jQuery('div#full_background').hide();
                    }, 700);
                }
            ";
            wp_add_inline_script( 'wpjobportal-inline-handle', $wpjobportal_inline_js_script );
        ?>
        <?php
            $wpjobportal_msgkey = WPJOBPORTALincluder::getJSModel('fieldordering')->getMessagekey();
            WPJOBPORTALMessages::getLayoutMessage($wpjobportal_msgkey);
            $wpjobportal_search_combo = array(
                (object) array('id' => 0, 'text' => esc_html(__('Search Fields', 'wp-job-portal'))),
                (object) array('id' => 1, 'text' => esc_html(__('All Fields', 'wp-job-portal'))));
        ?>
        <?php
        /*
         * Settings › Forms & fields › Job search / Resume search (2026-11): the short lists' design,
         * like the form-field lists - title row with a summary, the forms' tab bar, a card with the
         * search form's fields in their order (drag, or Move up / Move down, then Save order in the
         * amber bar), who can search by each field shown as switches; changing them opens the
         * field's Edit window, as in 2.7. The old "Show: Search fields / All fields" choice is not
         * offered: the plugin returns the same fields for both (its filter was switched off).
         */
        WPJOBPORTAL_Admin_List_UI::enqueue();
        $wpjobportal_ff = (int) wpjobportal::$wpjobportal_data['fieldfor'];
        $wpjobportal_rows = !empty(wpjobportal::$_data[0]) ? (array) wpjobportal::$_data[0] : array();
        $wpjobportal_names = array(1 => __('Company', 'wp-job-portal'), 2 => __('Job', 'wp-job-portal'), 3 => __('Resume', 'wp-job-portal'));
        /* translators: %s: Job or Resume */
        $wpjobportal_title = isset($wpjobportal_names[$wpjobportal_ff]) ? sprintf(__('%s Search Fields', 'wp-job-portal'), $wpjobportal_names[$wpjobportal_ff]) : __('Search fields', 'wp-job-portal');
        $wpjobportal_u = 0;
        $wpjobportal_v = 0;
        foreach ($wpjobportal_rows as $wpjobportal_r) {
            $wpjobportal_u += (int) $wpjobportal_r->search_user === 1 ? 1 : 0;
            $wpjobportal_v += (int) $wpjobportal_r->search_visitor === 1 ? 1 : 0;
        }
        /* translators: %s: number of fields */
        $wpjobportal_summary = sprintf(_n('%s field', '%s fields', count($wpjobportal_rows), 'wp-job-portal'), number_format_i18n(count($wpjobportal_rows)));
        /* translators: %s: number */
        $wpjobportal_summary .= '  ·  ' . sprintf(__('%s for users', 'wp-job-portal'), number_format_i18n($wpjobportal_u));
        /* translators: %s: number */
        $wpjobportal_summary .= '  ·  ' . sprintf(__('%s for visitors', 'wp-job-portal'), number_format_i18n($wpjobportal_v));
        $wpjobportal_can_order = count($wpjobportal_rows) > 1;
        // A switch that opens the field's Edit window (where 2.7 changed who can search by it).
        $wpjobportal_state = function ($on, $open, $label, $title) {
            // A button, not a link: the shared script flips link switches at once, but this one only opens the window.
            echo '<button type="button" class="wjsl-switch wjff-sw wjff-sw-open' . ($on ? ' is-on' : '') . '" onclick="' . esc_attr($open) . '" aria-label="' . esc_attr(sprintf(/* translators: 1: User search / Visitor search, 2: On or Off, 3: field */ __('%1$s: %2$s for %3$s, change', 'wp-job-portal'), $label, $on ? __('On', 'wp-job-portal') : __('Off', 'wp-job-portal'), $title)) . '" title="' . esc_attr($label . ': ' . ($on ? __('On', 'wp-job-portal') : __('Off', 'wp-job-portal'))) . '"><span class="wjsl-track"><span class="wjsl-knob"></span></span></button>';
        };
        ?>
        <div class="wjpl wjsl wjff" data-form="" data-panel="{}">
            <?php
            WPJOBPORTAL_Admin_List_UI::top_bar(WPJOBPORTAL_Admin_List_UI::menu_crumbs());
            WPJOBPORTAL_Admin_List_UI::title_row($wpjobportal_title, $wpjobportal_summary);
            WPJOBPORTAL_Admin_List_UI::section_tabs();
            ?>
            <section class="wjpl-card wjsl-card" aria-label="<?php echo esc_attr($wpjobportal_title); ?>">
                <?php if (!empty($wpjobportal_rows)) : ?>
                    <form id="wjpl-sf-form" class="wjpl-bulkform search-fields-form" method="post" action="<?php echo esc_url_raw(admin_url("admin.php?page=wpjobportal_fieldordering&action=wpjobportaltask&task=savesearchfieldorderingFromForm&fieldfor=$wpjobportal_ff&ff=$wpjobportal_ff")); ?>">
                        <div class="wjsl-unsaved" role="status" hidden>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                            <span><?php echo esc_html(__('The new order is not saved yet. The search form shows the fields in this order.', 'wp-job-portal')); ?></span>
                            <button class="wjsl-undo" type="button" data-wjsl-undo><?php echo esc_html(__('Undo', 'wp-job-portal')); ?></button>
                            <button class="wjpl-btn wjpl-btn-pri" type="button" data-wjpl-saveorder><?php echo esc_html(__('Save Order', 'wp-job-portal')); ?></button>
                        </div>
                        <div class="wjpl-tw">
                            <table class="wjpl-table wjsl-table wjff-table" id="wpjobportal-table">
                                <thead><tr>
                                    <?php if ($wpjobportal_can_order) : ?><th class="wjsl-c-grip"><span class="screen-reader-text"><?php echo esc_html(__('Order', 'wp-job-portal')); ?></span></th><?php endif; ?>
                                    <th class="wjsl-c-name"><?php echo esc_html(__('Field', 'wp-job-portal')); ?></th>
                                    <th class="wjff-c-sw wjff-c-sw-wide"><?php echo esc_html(__('User Search', 'wp-job-portal')); ?></th>
                                    <th class="wjff-c-sw wjff-c-sw-wide"><?php echo esc_html(__('Visitor Search', 'wp-job-portal')); ?></th>
                                    <th class="wjsl-c-acts"><?php echo esc_html(__('Actions', 'wp-job-portal')); ?></th>
                                </tr></thead>
                                <tbody>
                                <?php foreach ($wpjobportal_rows as $wpjobportal_row) :
                                    $wpjobportal_id = (int) $wpjobportal_row->id;
                                    $wpjobportal_ftitle = wpjobportal::wpjobportal_getVariableValue($wpjobportal_row->fieldtitle);
                                    $wpjobportal_open = 'showPopupAndSetValues(' . $wpjobportal_id . ", '" . esc_js($wpjobportal_ftitle) . "', " . (int) $wpjobportal_row->search_user . ', ' . (int) $wpjobportal_row->search_visitor . '); return false;';
                                    $wpjobportal_menu_id = 'wjsl-menu-' . $wpjobportal_id;
                                    ?>
                                    <tr id="id_<?php echo esc_attr($wpjobportal_id); ?>" data-id="<?php echo esc_attr($wpjobportal_id); ?>">
                                        <?php if ($wpjobportal_can_order) : ?>
                                            <td class="wjsl-c-grip"><span class="wjpl-fo-grip wjsl-grip" title="<?php echo esc_attr(__('Drag to reorder', 'wp-job-portal')); ?>" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg></span></td>
                                        <?php endif; ?>
                                        <td class="wjsl-c-name">
                                            <span class="wjff-name">
                                                <span class="wjff-name-1">
                                                    <a class="wjsl-title" href="#" onclick="<?php echo esc_attr($wpjobportal_open); ?>"><?php echo esc_html($wpjobportal_ftitle); ?></a>
                                                    <?php if (isset($wpjobportal_row->isuserfield) && (int) $wpjobportal_row->isuserfield === 1) : ?><span class="wjff-badge wjff-b-custom"><?php echo esc_html(__('Custom', 'wp-job-portal')); ?></span><?php endif; ?>
                                                </span>
                                                <span class="wjff-meta"><?php echo esc_html(WPJOBPORTAL_Admin_List_UI::field_detail($wpjobportal_row)); ?></span>
                                            </span>
                                        </td>
                                        <td class="wjff-c-sw wjff-c-sw-wide" data-l="<?php echo esc_attr(__('User Search', 'wp-job-portal')); ?>"><?php $wpjobportal_state((int) $wpjobportal_row->search_user === 1, $wpjobportal_open, __('User Search', 'wp-job-portal'), $wpjobportal_ftitle); ?></td>
                                        <td class="wjff-c-sw wjff-c-sw-wide" data-l="<?php echo esc_attr(__('Visitor Search', 'wp-job-portal')); ?>"><?php $wpjobportal_state((int) $wpjobportal_row->search_visitor === 1, $wpjobportal_open, __('Visitor Search', 'wp-job-portal'), $wpjobportal_ftitle); ?></td>
                                        <td class="wjsl-c-acts">
                                            <span class="wjsl-acts">
                                                <a class="wjsl-ib" href="#" onclick="<?php echo esc_attr($wpjobportal_open); ?>" title="<?php echo esc_attr(__('Edit', 'wp-job-portal')); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: field title */ __('Edit %s', 'wp-job-portal'), $wpjobportal_ftitle)); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4zM13.5 6.5l4 4"/></svg></a>
                                                <?php if ($wpjobportal_can_order) : ?>
                                                    <button class="wjsl-ib wjsl-more" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="<?php echo esc_attr($wpjobportal_menu_id); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: field title */ __('More actions for %s', 'wp-job-portal'), $wpjobportal_ftitle)); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M5 12h.01M12 12h.01M19 12h.01"/></svg></button>
                                                    <span class="wjsl-menu" id="<?php echo esc_attr($wpjobportal_menu_id); ?>" role="menu" hidden>
                                                        <button type="button" role="menuitem" data-wjsl-move="up"><?php echo esc_html(__('Move Up', 'wp-job-portal')); ?></button>
                                                        <button type="button" role="menuitem" data-wjsl-move="down"><?php echo esc_html(__('Move Down', 'wp-job-portal')); ?></button>
                                                        <a role="menuitem" href="#" onclick="<?php echo esc_attr($wpjobportal_open); ?>"><?php echo esc_html(__('Edit', 'wp-job-portal')); ?></a>
                                                    </span>
                                                <?php endif; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <input type="hidden" name="form_request" value="wpjobportal">
                        <input type="hidden" name="fieldfor" value="<?php echo esc_attr($wpjobportal_ff); ?>">
                        <input type="hidden" name="fields_ordering_new" id="fields_ordering_new" value="">
                        <input type="hidden" name="_wpnonce" value="<?php echo esc_attr(wp_create_nonce('wpjobportal_field_nonce')); ?>">
                    </form>
                    <div class="wjsl-foot">
                        <p class="wjsl-hint"><?php if ($wpjobportal_can_order) : ?><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg><?php echo esc_html(__('Drag a row by its handle, or use Move up / Move down in its menu, to change the order on the search form.', 'wp-job-portal')); ?><?php endif; ?></p>
                        <span class="wjsl-count"><?php /* translators: %s: number of fields */ echo esc_html(sprintf(_n('Showing %s field', 'Showing %s fields', count($wpjobportal_rows), 'wp-job-portal'), number_format_i18n(count($wpjobportal_rows)))); ?></span>
                    </div>
                <?php else : ?>
                    <?php WPJOBPORTAL_Admin_List_UI::empty_state(__('No Search Fields', 'wp-job-portal'), __('Fields that people can search by show here.', 'wp-job-portal')); ?>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
