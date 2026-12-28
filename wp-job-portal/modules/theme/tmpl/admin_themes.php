<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
wp_enqueue_script('iris');
/*
 * The screen's stylesheets load in the page head (the admin class calls this
 * on admin_enqueue_scripts). Asked for from here, mid-page, WordPress could
 * only print them in the footer, and until the page finished loading the
 * layout was unstyled: the presets showed up in the top right corner. The
 * call here only reads back whether a design add-on is active.
 */
$wpjobportal_look_active = WPJOBPORTALthemeModel::enqueueScreenStyles();
// The design add-on has its own settings; the standard design's fields stay
// in the form, hidden, so a save keeps what they hold.
$wpjobportal_look_hide = $wpjobportal_look_active ? 'display:none' : '';
?>
<!-- main wrapper -->
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <!-- left menu -->
    <div id="wpjobportaladmin-leftmenu">
        <?php WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <?php WPJOBPORTAL_Admin_List_UI::page_head(__('Design', 'wp-job-portal'), __('How your job board looks to visitors.', 'wp-job-portal')); ?>
        <?php WPJOBPORTALMessages::getLayoutMessage('admin_theme'); // 2.9.3 (audit D5): saved / could not save ?>
        <!-- page content -->
        <div id="wpjobportal-admin-wrapper" class="p0 wpjobportal-admin-themepge-wrapper">
            <?php if (wpjobportal_elegant_pro_outdated() && get_option('wpjobportal_pro_elegant_design') === 'on') { // 2.9.4 review: see wpjobportal_elegant_pro_outdated() ?>
                <div class="notice notice-warning inline"><p><?php echo esc_html(sprintf(/* translators: %s: version number of WP Job Portal Pro, e.g. 1.1.3 */ __('Elegant Design needs WP Job Portal Pro %s or later. Until Pro is updated, your site shows the standard design.', 'wp-job-portal'), '1.1.3')); ?></p></div>
            <?php } ?>
            <?php include __DIR__ . '/design-switch.php'; ?>
            <?php
            /*
             * 2.9.3 Design page (mockup "Design Page Mockup", approved 26 Nov 2026): the settings sit in
             * four tabs (Presets, Colors, Text, Style) beside a preview of fixed sample jobs, instead of
             * one long column. Every field keeps its name and id, so saving and the scripts below are
             * unchanged; a tab only shows or hides its part of the same form.
             */
            $wpjobportal_d = wpjobportal::$_data[0];
            $wpjobportal_design_offer = apply_filters('wpjobportal_design_switch', array());
            if (is_array($wpjobportal_design_offer) && !empty($wpjobportal_design_offer['label'])) {
                /* translators: %s: design name, e.g. Elegant Design or Standard design */
                $wpjobportal_customize_title = sprintf(__('Customize: %s', 'wp-job-portal'), $wpjobportal_look_active ? $wpjobportal_design_offer['label'] : __('Standard Design', 'wp-job-portal'));
            } else {
                $wpjobportal_customize_title = __('Customize', 'wp-job-portal');
            }
            $wpjobportal_std_fields = WPJOBPORTALthemeModel::wpjpStandardFields();
            $wpjobportal_font_defaults = array();
            foreach (WPJOBPORTALthemeModel::wpjpFontSizeFields() as $wpjobportal_fs_key => $wpjobportal_fs_rules) {
                $wpjobportal_font_defaults[$wpjobportal_fs_key] = $wpjobportal_fs_rules['default'];
            }
            $wpjobportal_size_labels = array(
                'main'    => array(__('Page Heading', 'wp-job-portal'), __('top title', 'wp-job-portal')),
                'section' => array(__('Section Heading', 'wp-job-portal'), __('box titles', 'wp-job-portal')),
                'card'    => array(__('Card Title', 'wp-job-portal'), __('job titles', 'wp-job-portal')),
                'body'    => array(__('Body Text', 'wp-job-portal'), __('all text', 'wp-job-portal')),
            );
            /*
             * 2.9.3: name, primary, heading, body text, and the primary this preset had before 2.9.3.
             * Six primaries were too light for white button text and for links (2.1:1 to 4.4:1);
             * each is now the same hue made darker, so buttons, links, the Elegant job banner and
             * its badge all read at 4.6:1 or more. The old primary is kept only so a site saved
             * with it still sees its preset marked; saved colours are never changed.
             */
            $wpjobportal_presets = array(
                array(__('Teal Slate', 'wp-job-portal'), '#237b64', '#333333', '#575757', '#36bc9a'),
                array(__('Ruby Red', 'wp-job-portal'), '#d21b25', '#940007', '#575757', '#e43039'),
                array(__('Ocean Cyan', 'wp-job-portal'), '#1d7598', '#333333', '#575757', '#3baeda'),
                array(__('Royal Azure', 'wp-job-portal'), '#2f6fc4', '#000000', '#575757', ''),
                array(__('Forest Lime', 'wp-job-portal'), '#54782b', '#366600', '#575757', '#8cc051'),
                array(__('Rose Berry', 'wp-job-portal'), '#ce2838', '#80000d', '#575757', '#db4453'),
                array(__('Deep Amethyst', 'wp-job-portal'), '#7957d2', '#391a8c', '#575757', '#967bdc'),
                array(__('Midnight Mode', 'wp-job-portal'), '#000000', '#120045', '#575757', ''),
            );
            // 2.9.3 (mockup): in Elegant, a preset's neutral heading (#000000 / #333333) becomes the
            // mockup ink #12172b and its body text the mockup #4d5566; coloured headings stay.
            if (!empty($wpjobportal_look_active)) {
                foreach ($wpjobportal_presets as $wpjobportal_pi => $wpjobportal_pv) {
                    if (in_array(strtolower($wpjobportal_pv[2]), array('#000000', '#333333'), true)) {
                        $wpjobportal_presets[$wpjobportal_pi][2] = '#12172b';
                    }
                    if (strtolower($wpjobportal_pv[3]) === '#575757') {
                        $wpjobportal_presets[$wpjobportal_pi][3] = '#4d5566';
                    }
                }
            }
            // One colour row: the same markup the pickers and the save already use.
            $wpjobportal_color_row = function ($wpjobportal_name, $wpjobportal_label, $wpjobportal_hint, $wpjobportal_value, $wpjobportal_class = '', $wpjobportal_attrs = '', $wpjobportal_new = false, $wpjobportal_contrast = '') {
                $wpjobportal_hex = ltrim((string) $wpjobportal_value, '#');
                if (strlen($wpjobportal_hex) === 3) {
                    $wpjobportal_hex = $wpjobportal_hex[0] . $wpjobportal_hex[0] . $wpjobportal_hex[1] . $wpjobportal_hex[1] . $wpjobportal_hex[2] . $wpjobportal_hex[2];
                }
                ?>
                <div class="color_portion wpjp-dp-color">
                    <?php /* translators: %s: colour name, e.g. Primary */ ?>
                    <button type="button" class="wpjp-swatch" data-wpjp-for="<?php echo esc_attr($wpjobportal_name); ?>" style="background-color: <?php echo esc_attr($wpjobportal_value); ?>;" aria-label="<?php echo esc_attr(sprintf(__('Pick %s colour', 'wp-job-portal'), $wpjobportal_label)); ?>"></button>
                    <span class="color_title"><label for="<?php echo esc_attr($wpjobportal_name); ?>"><?php echo esc_html($wpjobportal_label); ?></label><?php if ($wpjobportal_new) { ?> <span class="wpjp-dp-new"><?php echo esc_html(__('New', 'wp-job-portal')); ?></span><?php } ?></span>
                    <span class="wpjp-color-hint"><?php echo esc_html($wpjobportal_hint); ?></span>
                    <?php if ($wpjobportal_contrast !== '') { ?><span class="wpjp-contrast" <?php echo $wpjobportal_contrast; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_attr() values. ?> aria-live="polite"></span><?php } ?>
                    <span class="color_wrp">
                        <input type="text" name="<?php echo esc_attr($wpjobportal_name); ?>" id="<?php echo esc_attr($wpjobportal_name); ?>" class="<?php echo esc_attr($wpjobportal_class); ?>" <?php echo $wpjobportal_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() values below. ?>
                            value="<?php echo esc_attr($wpjobportal_value); ?>" maxlength="7" spellcheck="false" autocomplete="off" />
                    </span>
                </div>
                <?php
            };
            $wpjobportal_size_row = function ($wpjobportal_name, $wpjobportal_labels, $wpjobportal_value, $wpjobportal_min, $wpjobportal_max, $wpjobportal_default, $wpjobportal_class, $wpjobportal_var = '') {
                ?>
                <div class="color_portion wpjp-dp-size">
                    <span class="color_title"><label for="<?php echo esc_attr($wpjobportal_name); ?>"><?php echo esc_html($wpjobportal_labels[0]); ?></label> <span class="wpjp-size-hint">&middot; <?php echo esc_html($wpjobportal_labels[1]); ?></span></span>
                    <input type="range" class="wpjp-size-range" data-wpjp-for="<?php echo esc_attr($wpjobportal_name); ?>" min="<?php echo esc_attr($wpjobportal_min); ?>" max="<?php echo esc_attr($wpjobportal_max); ?>" step="1" value="<?php echo esc_attr($wpjobportal_value); ?>" aria-label="<?php echo esc_attr($wpjobportal_labels[0]); ?>" />
                    <span class="color_wrp">
                        <input type="number" name="<?php echo esc_attr($wpjobportal_name); ?>" id="<?php echo esc_attr($wpjobportal_name); ?>" class="<?php echo esc_attr($wpjobportal_class); ?>"
                            data-wpjp-default="<?php echo esc_attr($wpjobportal_default); ?>"<?php if ($wpjobportal_var !== '') { ?> data-wpjp-var="<?php echo esc_attr($wpjobportal_var); ?>"<?php } ?>
                            min="<?php echo esc_attr($wpjobportal_min); ?>" max="<?php echo esc_attr($wpjobportal_max); ?>" step="1" value="<?php echo esc_attr($wpjobportal_value); ?>" />
                        <span class="wpjp-font-size-unit">px</span>
                    </span>
                </div>
                <?php
            };
            $wpjobportal_choice_row = function ($wpjobportal_name, $wpjobportal_label, $wpjobportal_options, $wpjobportal_value, $wpjobportal_class, $wpjobportal_attrs = '', $wpjobportal_new = false) {
                ?>
                <div class="color_portion wpjp-dp-choice">
                    <span class="color_title" id="wpjp-lbl-<?php echo esc_attr($wpjobportal_name); ?>"><?php echo esc_html($wpjobportal_label); ?><?php if ($wpjobportal_new) { ?> <span class="wpjp-dp-new"><?php echo esc_html(__('New', 'wp-job-portal')); ?></span><?php } ?></span>
                    <span class="wpjp-seg-choice" role="group" aria-labelledby="wpjp-lbl-<?php echo esc_attr($wpjobportal_name); ?>" data-wpjp-for="<?php echo esc_attr($wpjobportal_name); ?>">
                        <?php foreach ($wpjobportal_options as $wpjobportal_opt_value => $wpjobportal_opt_text) { ?>
                            <button type="button" data-value="<?php echo esc_attr($wpjobportal_opt_value); ?>" aria-pressed="<?php echo ((string) $wpjobportal_value === (string) $wpjobportal_opt_value) ? 'true' : 'false'; ?>"><?php echo esc_html($wpjobportal_opt_text); ?></button>
                        <?php } ?>
                    </span>
                    <span class="color_wrp wpjp-seg-select" aria-hidden="true">
                        <select tabindex="-1" name="<?php echo esc_attr($wpjobportal_name); ?>" id="<?php echo esc_attr($wpjobportal_name); ?>" class="<?php echo esc_attr($wpjobportal_class); ?>" <?php echo $wpjobportal_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_attr() values. ?>>
                            <?php foreach ($wpjobportal_options as $wpjobportal_opt_value => $wpjobportal_opt_text) { ?>
                                <option value="<?php echo esc_attr($wpjobportal_opt_value); ?>"<?php selected($wpjobportal_value, $wpjobportal_opt_value); ?>><?php echo esc_html($wpjobportal_opt_text); ?></option>
                            <?php } ?>
                        </select>
                    </span>
                </div>
                <?php
            };
            $wpjobportal_corner_opts = array('square' => __('Square', 'wp-job-portal'), 'normal' => __('Normal', 'wp-job-portal'), 'round' => __('Round', 'wp-job-portal'));
            $wpjobportal_font_opts = array('theme' => __('Theme font', 'wp-job-portal'), 'system' => __('System font', 'wp-job-portal'));
            $wpjobportal_contrast_attrs = function ($wpjobportal_fg, $wpjobportal_bg, $wpjobportal_what) {
                return 'data-wpjp-fg="' . esc_attr($wpjobportal_fg) . '" data-wpjp-bg="' . esc_attr($wpjobportal_bg) . '" data-wpjp-what="' . esc_attr($wpjobportal_what) . '"';
            };
            ?>
            <div id="theme_heading" class="wpjp-dp-settings">
                <div class="wpjp-dp-head">
                    <h2><?php echo esc_html($wpjobportal_customize_title); ?></h2>
                    <button type="button" class="button wpjp-dp-reset" id="<?php echo esc_attr($wpjobportal_look_active ? 'wpjpResetElegant' : 'wpjpResetStandard'); ?>"><?php echo esc_html(__('Reset to Defaults', 'wp-job-portal')); ?></button>
                </div>
                <div class="wpjp-dp-tabs" role="tablist" aria-label="<?php echo esc_attr(__('Design settings', 'wp-job-portal')); ?>">
                    <?php foreach (array('presets' => __('Presets', 'wp-job-portal'), 'colors' => __('Colors', 'wp-job-portal'), 'text' => __('Text', 'wp-job-portal'), 'style' => __('Style', 'wp-job-portal')) as $wpjobportal_tab_key => $wpjobportal_tab_label) { ?>
                        <button type="button" role="tab" class="wpjp-dp-tab" id="wpjp-dp-tab-<?php echo esc_attr($wpjobportal_tab_key); ?>" data-wpjp-tab="<?php echo esc_attr($wpjobportal_tab_key); ?>" aria-controls="wpjp-dp-panel-<?php echo esc_attr($wpjobportal_tab_key); ?>" aria-selected="<?php echo $wpjobportal_tab_key === 'colors' ? 'true' : 'false'; ?>"><?php echo esc_html($wpjobportal_tab_label); ?></button>
                    <?php } ?>
                </div>

                <div class="wpjp-dp-panel js_themes_presets" role="tabpanel" id="wpjp-dp-panel-presets" aria-labelledby="wpjp-dp-tab-presets" hidden>
                    <p class="wpjp-preset-hint"><?php echo esc_html(__('A preset fills in the colours. Nothing changes on your site until you save.', 'wp-job-portal')); ?></p>
                    <?php foreach ($wpjobportal_presets as $wpjobportal_preset) { ?>
                        <div class="theme_platte">
                            <div class="color_wrapper">
                                <div class="color 1" style="background:<?php echo esc_attr($wpjobportal_preset[1]); ?>;"></div>
                                <div class="color 2" style="background:<?php echo esc_attr($wpjobportal_preset[2]); ?>;"></div>
                                <div class="color 3" style="background:<?php echo esc_attr($wpjobportal_preset[3]); ?>;"></div>
                                <a href="#" class="set_theme" data-wpjp-old="<?php echo esc_attr($wpjobportal_preset[4]); ?>"><?php echo esc_html($wpjobportal_preset[0]); ?></a>
                            </div>
                        </div>
                    <?php } ?>
                </div>

                <form action="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=wpjobportal_theme&task=savetheme&action=task'), 'wpjobportal_theme_nonce')); ?>" method="POST" name="adminForm" id="adminForm">
                    <div class="wpjp-dp-panel" role="tabpanel" id="wpjp-dp-panel-colors" aria-labelledby="wpjp-dp-tab-colors">
                        <div class="wpjp-quick-presets" role="group" aria-label="<?php echo esc_attr(__('Presets', 'wp-job-portal')); ?>">
                            <?php foreach ($wpjobportal_presets as $wpjobportal_qi => $wpjobportal_preset) { ?>
                                <button type="button" class="wpjp-quick-preset" data-wpjp-preset="<?php echo esc_attr($wpjobportal_qi); ?>" data-wpjp-color="<?php echo esc_attr($wpjobportal_preset[1]); ?>" data-wpjp-old="<?php echo esc_attr($wpjobportal_preset[4]); ?>" style="background-color: <?php echo esc_attr($wpjobportal_preset[1]); ?>;" title="<?php echo esc_attr($wpjobportal_preset[0]); ?>" aria-label="<?php echo esc_attr($wpjobportal_preset[0]); ?>" aria-pressed="false"></button>
                            <?php } ?>
                            <span class="wpjp-quick-presets-label" aria-hidden="true"><?php echo esc_html(__('Presets', 'wp-job-portal')); ?></span>
                        </div>
                        <?php if ($wpjobportal_look_active) {
                            $wpjobportal_ed_fields = WPJOBPORTALthemeModel::wpjpElegantFields();
                            $wpjobportal_ed_colors = array(
                                'ed_color1'     => array(__('Primary', 'wp-job-portal'), __('Buttons, links and highlights', 'wp-job-portal'), $wpjobportal_contrast_attrs('#ed_color1', '#ffffff', 'button')),
                                'ed_color2'     => array(__('Secondary', 'wp-job-portal'), __('Headings and job titles', 'wp-job-portal'), $wpjobportal_contrast_attrs('#ed_color2', '#ed_card', 'text')),
                                'ed_color3'     => array(__('Content', 'wp-job-portal'), __('Body text', 'wp-job-portal'), $wpjobportal_contrast_attrs('#ed_color3', '#ed_card', 'text')),
                                'ed_border'     => array(__('Border', 'wp-job-portal'), __('Lines around cards and fields', 'wp-job-portal'), ''),
                                'ed_background' => array(__('Page Background', 'wp-job-portal'), __('Behind everything on the page', 'wp-job-portal'), ''),
                                'ed_card'       => array(__('Card Background', 'wp-job-portal'), __('Inside job cards and boxes', 'wp-job-portal'), ''),
                            );
                            foreach ($wpjobportal_ed_colors as $wpjobportal_ed_key => $wpjobportal_ed_info) {
                                $wpjobportal_color_row($wpjobportal_ed_key, $wpjobportal_ed_info[0], $wpjobportal_ed_info[1], $wpjobportal_d[$wpjobportal_ed_key], 'wpjp-ed-field wpjp-ed-color',
                                    'data-wpjp-default="' . esc_attr($wpjobportal_ed_fields[$wpjobportal_ed_key]['default']) . '" data-wpjp-var="' . esc_attr($wpjobportal_ed_fields[$wpjobportal_ed_key]['var']) . '"', false, $wpjobportal_ed_info[2]);
                            }
                        } ?>
                        <div class="wpjp-dp-standard"<?php echo $wpjobportal_look_active ? ' style="display:none"' : ''; ?>>
                            <?php
                            $wpjobportal_color_row('color1', __('Primary', 'wp-job-portal'), __('Buttons, links and highlights', 'wp-job-portal'), $wpjobportal_d['color1'], '', 'data-wpjp-default="#2f6fc4"', false, $wpjobportal_contrast_attrs('#color1', '#ffffff', 'button'));
                            $wpjobportal_color_row('color2', __('Secondary', 'wp-job-portal'), __('Headings and job titles', 'wp-job-portal'), $wpjobportal_d['color2'], '', 'data-wpjp-default="#333333"', false, $wpjobportal_contrast_attrs('#color2', '#std_card', 'text'));
                            $wpjobportal_color_row('color3', __('Content', 'wp-job-portal'), __('Body text', 'wp-job-portal'), $wpjobportal_d['color3'], '', 'data-wpjp-default="#575757"', false, $wpjobportal_contrast_attrs('#color3', '#std_card', 'text'));
                            $wpjobportal_color_row('std_border', __('Border', 'wp-job-portal'), __('Lines around cards and fields', 'wp-job-portal'), $wpjobportal_d['std_border'], 'wpjp-std-color', 'data-wpjp-default="' . esc_attr($wpjobportal_std_fields['std_border']['default']) . '"', true);
                            $wpjobportal_color_row('std_background', __('Page Background', 'wp-job-portal'), __('Behind the job portal area. Leave the default for no colour.', 'wp-job-portal'), $wpjobportal_d['std_background'], 'wpjp-std-color', 'data-wpjp-default="' . esc_attr($wpjobportal_std_fields['std_background']['default']) . '"', true);
                            $wpjobportal_color_row('std_card', __('Card Background', 'wp-job-portal'), __('Inside job cards and boxes', 'wp-job-portal'), $wpjobportal_d['std_card'], 'wpjp-std-color', 'data-wpjp-default="' . esc_attr($wpjobportal_std_fields['std_card']['default']) . '"', true);
                            ?>
                        </div>
                    </div>

                    <div class="wpjp-dp-panel" role="tabpanel" id="wpjp-dp-panel-text" aria-labelledby="wpjp-dp-tab-text" hidden>
                        <?php if ($wpjobportal_look_active) {
                            foreach (array('ed_mainheading' => 'main', 'ed_secondsubheading' => 'section', 'ed_subheading' => 'card', 'ed_bodyfontsize' => 'body') as $wpjobportal_ed_key => $wpjobportal_lab) {
                                $wpjobportal_r = $wpjobportal_ed_fields[$wpjobportal_ed_key];
                                $wpjobportal_size_row($wpjobportal_ed_key, $wpjobportal_size_labels[$wpjobportal_lab], $wpjobportal_d[$wpjobportal_ed_key], $wpjobportal_r['min'], $wpjobportal_r['max'], $wpjobportal_r['default'], 'wpjp-ed-field wpjp-ed-size wpjp-font-size-field', $wpjobportal_r['var']);
                            }
                        } ?>
                        <div class="wpjp-dp-standard"<?php echo $wpjobportal_look_active ? ' style="display:none"' : ''; ?>>
                            <div class="wpjp-dp-size-tools">
                                <button type="button" class="button button-small wpjp-font-size-reset" id="wpjpResetFontSizes"><?php echo esc_html(__('Reset Sizes', 'wp-job-portal')); ?></button>
                            </div>
                            <?php
                            $wpjobportal_size_row('mainheading', $wpjobportal_size_labels['main'], $wpjobportal_d['mainheading'], 18, 64, $wpjobportal_font_defaults['mainheading'], 'wpjp-font-size-field');
                            $wpjobportal_size_row('secondsubheading', $wpjobportal_size_labels['section'], $wpjobportal_d['secondsubheading'], 16, 48, $wpjobportal_font_defaults['secondsubheading'], 'wpjp-font-size-field');
                            $wpjobportal_size_row('subheading', $wpjobportal_size_labels['card'], $wpjobportal_d['subheading'], 14, 36, $wpjobportal_font_defaults['subheading'], 'wpjp-font-size-field');
                            $wpjobportal_size_row('bodyfontsize', $wpjobportal_size_labels['body'], $wpjobportal_d['bodyfontsize'], 12, 24, $wpjobportal_font_defaults['bodyfontsize'], 'wpjp-font-size-field');
                            ?>
                        </div>
                    </div>

                    <div class="wpjp-dp-panel" role="tabpanel" id="wpjp-dp-panel-style" aria-labelledby="wpjp-dp-tab-style" hidden>
                        <?php if ($wpjobportal_look_active) {
                            $wpjobportal_ed_choices = array(
                                'ed_corners' => array(__('Corners', 'wp-job-portal'), $wpjobportal_corner_opts, false),
                                'ed_font'    => array(__('Font', 'wp-job-portal'), $wpjobportal_font_opts, false),
                                'ed_shadow'  => array(__('Shadows', 'wp-job-portal'), array('none' => __('None', 'wp-job-portal'), 'soft' => __('Soft', 'wp-job-portal'), 'strong' => __('Strong', 'wp-job-portal')), true),
                                'ed_density' => array(__('Density', 'wp-job-portal'), array('comfortable' => __('Comfortable', 'wp-job-portal'), 'compact' => __('Compact', 'wp-job-portal')), true),
                                'ed_joblist' => array(__('Job List Colours', 'wp-job-portal'), array('calm' => __('Calm', 'wp-job-portal'), 'colourful' => __('Colourful', 'wp-job-portal')), true),
                            );
                            foreach ($wpjobportal_ed_choices as $wpjobportal_ed_key => $wpjobportal_ch) {
                                $wpjobportal_r = $wpjobportal_ed_fields[$wpjobportal_ed_key];
                                $wpjobportal_attrs = 'data-wpjp-default="' . esc_attr($wpjobportal_r['default']) . '" data-wpjp-vars="' . esc_attr(wp_json_encode($wpjobportal_r['choices'])) . '"';
                                if ($wpjobportal_ed_key === 'ed_corners') {
                                    $wpjobportal_attrs .= ' data-wpjp-square="' . esc_attr(WPJOBPORTALthemeModel::wpjpElegantSquareCss('.js_effect_preview .wpjp-pv')) . '"';
                                }
                                $wpjobportal_choice_row($wpjobportal_ed_key, $wpjobportal_ch[0], $wpjobportal_ch[1], $wpjobportal_d[$wpjobportal_ed_key], 'wpjp-ed-field wpjp-ed-choice', $wpjobportal_attrs, $wpjobportal_ch[2]);
                            }
                        } ?>
                        <div class="wpjp-dp-standard"<?php echo $wpjobportal_look_active ? ' style="display:none"' : ''; ?>>
                            <?php
                            $wpjobportal_choice_row('std_corners', __('Corners', 'wp-job-portal'), $wpjobportal_corner_opts, $wpjobportal_d['std_corners'], 'wpjp-std-choice', 'data-wpjp-default="normal"', true);
                            $wpjobportal_choice_row('std_font', __('Font', 'wp-job-portal'), $wpjobportal_font_opts, $wpjobportal_d['std_font'], 'wpjp-std-choice', 'data-wpjp-default="theme"', true);
                            ?>
                        </div>
                    </div>
                    <input type="hidden" name="form_request" value="wpjobportal" />
                </form>

                <div class="wpjp-dp-foot">
                    <div class="wpjobportal-sugestion-alert"><?php echo esc_html(__('If your site uses a caching plugin, clear its cache after saving so visitors see the new look.', 'wp-job-portal')); ?></div>
                </div>
            </div>

            <?php
            /*
             * The preview: fixed sample jobs (the same on every site) drawn in the choices above. Every
             * look value is a custom property on #wpjpPreview, set from the fields as they change.
             */
            $wpjobportal_pv_jobs = WPJOBPORTALthemeModel::getDesignPreviewJobs(3);
            $wpjobportal_pv_close = date_i18n(wpjobportal::$_configuration['date_format'], current_time('timestamp') + 29 * DAY_IN_SECONDS);
            $wpjobportal_pv_initials = 'BS';
            ?>
            <div class="js_effect_preview wpjp-dp-preview" id="wpjpPreviewWrap">
                <div class="wpjp-dp-preview-head">
                    <span class="wpjp-preview-titles"><span><?php echo esc_html(__('Preview', 'wp-job-portal')); ?> <em class="wpjp-preview-unsaved" hidden><?php echo esc_html(__('(not saved yet)', 'wp-job-portal')); ?></em></span>
                        <small><?php echo esc_html(__('Sample jobs in your choices. Its buttons do nothing here.', 'wp-job-portal')); ?></small></span>
                    <span class="wpjp-dp-toggles">
                        <span class="wpjp-dp-seg" role="group" aria-label="<?php echo esc_attr(__('Page', 'wp-job-portal')); ?>">
                            <button type="button" data-wpjp-pv-page="list" aria-pressed="false"><?php echo esc_html(__('Job List', 'wp-job-portal')); ?></button>
                            <button type="button" data-wpjp-pv-page="my" aria-pressed="true"><?php /* 2.9.4 (owner, 10 Dec 2026): My Jobs is the preview shown first */ ?><?php echo esc_html(__('My Jobs', 'wp-job-portal')); ?></button>
                        </span>
                        <span class="wpjp-dp-seg" role="group" aria-label="<?php echo esc_attr(__('Device', 'wp-job-portal')); ?>">
                            <button type="button" data-wpjp-pv-device="desktop" aria-pressed="true"><?php echo esc_html(__('Desktop', 'wp-job-portal')); ?></button>
                            <button type="button" data-wpjp-pv-device="phone" aria-pressed="false"><?php echo esc_html(__('Phone', 'wp-job-portal')); ?></button>
                        </span>
                    </span>
                </div>
                <div class="wpjp-pv-stage">
                    <div class="wpjp-pv" id="wpjpPreview" data-wpjp-design="<?php echo esc_attr($wpjobportal_look_active ? 'elegant' : 'standard'); ?>" data-wpjp-device="desktop" aria-label="<?php echo esc_attr(__('Preview', 'wp-job-portal')); ?>">
                        <?php
                        /*
                         * 2.9.3: the preview draws each design's own layout (mockup boards 1 and 4):
                         * Elegant = grid cards on Job List, applicants box and More menu on My Jobs;
                         * Standard = today's cards with the logo on the right. Fixed sample jobs, and
                         * every colour, size, corner, shadow and spacing comes from the fields.
                         */
                        $wpjobportal_pv_views = array(12, 3, 2);
                        $wpjobportal_pv_days = 29;
                        ?>
                        <div class="wpjp-pv-view" data-wpjp-pv-view="list" hidden>
                            <div class="wpjp-pv-top"><span class="wpjp-pv-h1"><?php echo esc_html(__('Newest Jobs', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn"><?php echo esc_html(__('Find Jobs', 'wp-job-portal')); ?></span></div>
                            <?php if ($wpjobportal_look_active) { ?>
                                <div class="wpjp-pv-grid">
                                    <?php foreach ($wpjobportal_pv_jobs as $wpjobportal_pj) { ?>
                                        <div class="wpjp-pv-gcard">
                                            <span class="wpjp-pv-gtop"><span class="wpjp-pv-logo"><?php echo esc_html($wpjobportal_pv_initials); ?></span><span class="wpjp-pv-icons"><span class="wpjp-pv-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg></span><span class="wpjp-pv-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"></path></svg></span></span></span>
                                            <span class="wpjp-pv-titlerow"><span class="wpjp-pv-title"><?php echo esc_html($wpjobportal_pj['title']); ?></span><span class="wpjp-pv-badge"><?php echo esc_html(__('New', 'wp-job-portal')); ?></span></span>
                                            <span class="wpjp-pv-meta"><span class="wpjp-pv-company"><?php echo esc_html($wpjobportal_pj['company']); ?></span> &middot; <?php echo esc_html($wpjobportal_pj['category']); ?></span>
                                            <span class="wpjp-pv-chips"><span class="wpjp-pv-chip"><?php echo esc_html($wpjobportal_pj['city']); ?></span><span class="wpjp-pv-type"><?php echo esc_html($wpjobportal_pj['jobtype']); ?></span></span>
                                            <span class="wpjp-pv-gfoot"><span class="wpjp-pv-gsal"><span class="wpjp-pv-salary"><?php echo esc_html($wpjobportal_pj['salary']); ?></span><span class="wpjp-pv-ago"><?php echo esc_html($wpjobportal_pj['ago']); ?></span></span><span class="wpjp-pv-btn"><?php echo esc_html(__('Apply Now', 'wp-job-portal')); ?></span></span>
                                        </div>
                                    <?php } ?>
                                </div>
                            <?php } else { ?>
                                <?php foreach ($wpjobportal_pv_jobs as $wpjobportal_pj) { ?>
                                    <div class="wpjp-pv-card wpjp-pv-std">
                                        <span class="wpjp-pv-main">
                                            <span class="wpjp-pv-line"><span class="wpjp-pv-company"><?php echo esc_html($wpjobportal_pj['company']); ?></span><span class="wpjp-pv-loc"><?php echo esc_html($wpjobportal_pj['location']); ?></span></span>
                                            <span class="wpjp-pv-titlerow"><span class="wpjp-pv-title"><?php echo esc_html($wpjobportal_pj['title']); ?></span><span class="wpjp-pv-badge is-new"><?php echo esc_html(__('New', 'wp-job-portal')); ?></span></span>
                                            <span class="wpjp-pv-meta"><?php echo esc_html($wpjobportal_pj['jobtype'] . ' · ' . $wpjobportal_pj['category']); ?> &middot; <b><?php echo esc_html($wpjobportal_pj['salary']); ?></b> &middot; <?php echo esc_html($wpjobportal_pj['ago']); ?></span>
                                            <span class="wpjp-pv-actions is-flat"><span class="wpjp-pv-btn"><?php echo esc_html(__('Apply Now', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn is-ghost"><?php echo esc_html(__('Save Job', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn is-ghost"><?php echo esc_html(__('Tell A Friend', 'wp-job-portal')); ?></span></span>
                                        </span>
                                        <span class="wpjp-pv-logo is-big"><?php echo esc_html($wpjobportal_pv_initials); ?></span>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                        </div>
                        <div class="wpjp-pv-view" data-wpjp-pv-view="my">
                            <div class="wpjp-pv-top"><span class="wpjp-pv-h1"><?php echo esc_html(__('My Jobs', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn"><?php echo esc_html(__('Add New Job', 'wp-job-portal')); ?></span></div>
                            <?php foreach ($wpjobportal_pv_jobs as $wpjobportal_pi => $wpjobportal_pj) {
                                $wpjobportal_pv_v = isset($wpjobportal_pv_views[$wpjobportal_pi]) ? $wpjobportal_pv_views[$wpjobportal_pi] : 0; ?>
                                <?php if ($wpjobportal_look_active) { ?>
                                    <div class="wpjp-pv-card wpjp-pv-mj">
                                        <span class="wpjp-pv-logo"><?php echo esc_html($wpjobportal_pv_initials); ?></span>
                                        <span class="wpjp-pv-main">
                                            <span class="wpjp-pv-titlerow"><span class="wpjp-pv-title"><?php echo esc_html($wpjobportal_pj['title']); ?></span><span class="wpjp-pv-badge is-ok"><?php echo esc_html(__('Published', 'wp-job-portal')); ?></span></span>
                                            <span class="wpjp-pv-meta"><?php echo esc_html($wpjobportal_pj['category'] . ' · ' . $wpjobportal_pj['city'] . ' · ' . $wpjobportal_pj['jobtype']); ?> &middot; <b><?php echo esc_html($wpjobportal_pj['salary']); ?></b></span>
                                            <span class="wpjp-pv-insights"><?php echo esc_html(sprintf(/* translators: %s: number of views */ _n('%s view', '%s views', $wpjobportal_pv_v, 'wp-job-portal'), number_format_i18n($wpjobportal_pv_v))); ?> &nbsp;&middot;&nbsp; <?php echo esc_html(sprintf(/* translators: 1: date, 2: number of days */ _n('Expires %1$s · %2$s day left', 'Expires %1$s · %2$s days left', $wpjobportal_pv_days, 'wp-job-portal'), $wpjobportal_pv_close, number_format_i18n($wpjobportal_pv_days))); ?></span>
                                        </span>
                                        <span class="wpjp-pv-appbox"><b><?php echo esc_html(number_format_i18n($wpjobportal_pj['applied'])); ?></b><small><?php echo esc_html(_n('Applicant', 'Applicants', $wpjobportal_pj['applied'], 'wp-job-portal')); ?></small></span>
                                        <span class="wpjp-pv-actions"><span class="wpjp-pv-btn"><?php echo esc_html(__('View Applicants', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn is-ghost"><?php echo esc_html(__('Edit Job', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn is-ghost"><?php echo esc_html(__('Suggested Resumes', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn is-ghost wpjp-pv-more"><?php echo esc_html(__('More', 'wp-job-portal')); ?> &#9662;</span></span>
                                    </div>
                                <?php } else { ?>
                                    <div class="wpjp-pv-card wpjp-pv-std wpjp-pv-std-mj">
                                        <span class="wpjp-pv-main">
                                            <span class="wpjp-pv-line"><span class="wpjp-pv-badge is-ok is-solid"><?php echo esc_html(__('Published', 'wp-job-portal')); ?></span><span><?php echo esc_html($wpjobportal_pj['ago']); ?></span><span class="wpjp-pv-company"><?php echo esc_html($wpjobportal_pj['company']); ?></span><span class="wpjp-pv-loc"><?php echo esc_html($wpjobportal_pj['location']); ?></span></span>
                                            <span class="wpjp-pv-titlerow"><span class="wpjp-pv-title"><?php echo esc_html($wpjobportal_pj['title']); ?></span><span class="wpjp-pv-badge is-new"><?php echo esc_html(__('New', 'wp-job-portal')); ?></span></span>
                                            <span class="wpjp-pv-meta"><?php echo esc_html($wpjobportal_pj['jobtype'] . ' · ' . $wpjobportal_pj['category']); ?> &middot; <b><?php echo esc_html($wpjobportal_pj['salary']); ?></b></span>
                                        </span>
                                        <span class="wpjp-pv-logo is-big"><?php echo esc_html($wpjobportal_pv_initials); ?></span>
                                        <span class="wpjp-pv-actions is-flat"><span class="wpjp-pv-btn is-ghost"><?php echo esc_html(__('Edit Job', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn is-ghost"><?php echo esc_html(__('Add Featured', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn is-ghost"><?php echo esc_html(__('Copy Job', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn is-ghost"><?php echo esc_html(__('Close Job', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn is-ghost"><?php echo esc_html(sprintf(/* translators: %s: number */ __('Resume (%s)', 'wp-job-portal'), number_format_i18n($wpjobportal_pj['applied']))); ?></span><span class="wpjp-pv-btn is-ghost"><?php echo esc_html(__('Suggested Resumes', 'wp-job-portal')); ?></span><span class="wpjp-pv-btn is-ghost is-danger"><?php echo esc_html(__('Delete Job', 'wp-job-portal')); ?></span></span>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="wpjp-unsaved-bar" id="wpjpUnsavedBar" hidden role="status">
                <span><?php echo esc_html(__('You have unsaved changes.', 'wp-job-portal')); ?></span>
                <a href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_theme')); ?>" class="wjpl-btn"><?php echo esc_html(__('Discard', 'wp-job-portal')); ?></a>
                <button type="button" class="wjpl-btn wjpl-btn-pri" id="wpjpUnsavedSave"><?php echo esc_html(__('Save Changes', 'wp-job-portal')); ?></button>
            </div>
            <?php if (function_exists('wpjobportal_mark_feature_seen')) { wpjobportal_mark_feature_seen('typography'); } ?>
        </div>
    </div>
</div>
<?php
wp_register_script( 'wpjobportal-inline-handle', '', array(), WPJOBPORTAL_VERSION, false );
wp_enqueue_script('wpjobportal-inline-handle');

$wpjobportal_inline_js_script = "
        /* 2.9.3 (mockup): a colour shows in the swatch beside its hex box; the box itself stays plain. */
        function wpjpPaint(input, hex) {
            var el = jQuery(input);
            el.removeAttr('style');
            if (/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(String(hex))) {
                el.closest('.color_portion').find('.wpjp-swatch').css('background-color', hex);
            }
        }
        /* Under a design add-on the preview reads the primary colour from one
           custom property, as the front end does; nothing is painted inline. */
        var wpjpLookActive = " . ($wpjobportal_look_active ? 'true' : 'false') . ";
        function wpjpLookPrimary(hex) {
            jQuery('.js_effect_preview .wjportal-main-up-wrapper').each(function () {
                this.style.setProperty('--primary-color', hex);
            });
        }
        jQuery(document).ready(function () {
            makeColorPicker('" . esc_js(wpjobportal::$_data[0]['color1']) . "', '" . esc_js(wpjobportal::$_data[0]['color2']) . "', '" . esc_js(wpjobportal::$_data[0]['color3']) . "');

        function makeColorPicker(color1, color2, color3) {
            jQuery('input#color1').iris({
                color: color1,
                onShow: function (colpkr) {
                    jQuery(colpkr).fadeIn(500);
                    return false;
                },
                onHide: function (colpkr) {
                    jQuery(colpkr).fadeOut(500);
                    return false;
                },
                change: function (c_event, ui) {
                    hex = ui.color.toString();
                    jQuery('input#color1').val(hex).trigger('change'); /* 2.9.4 review: Iris sets the value without a change event, so the Save bar never showed. Write the value first: Iris itself listens for change and would reset to the old value. */
                    if (wpjpLookActive) {
                        wpjpLookPrimary(hex);
                        wpjpPaint('input#color1', hex);
                        return;
                    }
                    jQuery('div#wpjobportal-header-main-wrapper').css('background-color', hex);
                    jQuery('.wjportal-jobs-act-btn.wjportal-jobs-act-btn-ai-suggested-resumes').css('background-color', hex);
                    jQuery('.wjportal-jobs-act-btn.wjportal-jobs-act-btn-ai-suggested-resumes').css('borderColor', hex);
                    jQuery('.wjportal-act-btn-wrp a.wjportal-act-btn').css('background-color', hex);
                    jQuery('div.wjportal-breadcrumbs-wrp div.wjportal-breadcrumbs-links a.wjportal-breadcrumbs-link').css('color', hex);
                    jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data a.wjportal-companyname').css('color', hex);
                    jQuery('a.headerlinks').mouseover(function () {
                        jQuery(this).css('color', '#' + hex);
                    });
                    jQuery('a.headerlinks').mouseout(function () {
                        jQuery(this).css('color', jQuery('input#color7').val());
                    });
                    jQuery('span.wjportal-featured-tag-icon-wrp span.wjportal-featured-tag-icon').css('background-color',hex);
                    wpjpPaint('input#color1', hex);
                    jQuery('.wjportal-jobs-act-btn.wjportal-jobs-act-btn-ai-suggested-resumes').hover(function () {
                        jQuery(this).css('borderColor', jQuery('input#color2').val());
                        jQuery(this).css('background-color', jQuery('input#color2').val());
                        jQuery(this).css('color', '#fff');
                    }, function () {
                        jQuery(this).css('borderColor', jQuery('input#color1').val());
                        jQuery(this).css('color', jQuery('input#color2').val());
                        jQuery(this).css('background-color', jQuery('input#color1').val());
                    })
                    jQuery('.wjportal-act-btn-wrp a.wjportal-act-btn').hover(function () {
                        jQuery(this).css('borderColor', jQuery('input#color2').val());
                        jQuery(this).css('background-color', jQuery('input#color2').val());
                        jQuery(this).css('color', '#fff');
                    }, function () {
                        jQuery(this).css('borderColor', jQuery('input#color1').val());
                        jQuery(this).css('background-color', jQuery('input#color1').val());
                        jQuery(this).css('color', '#fff');

                    })
                    jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data a.wjportal-companyname').hover(function () {
                        jQuery(this).css('color', jQuery('input#color2').val());
                    }, function () {
                        jQuery(this).css('color', jQuery('input#color1').val());
                    })

                }
            });
            jQuery('input#color2').iris({
                color: color2,
                onShow: function (colpkr) {
                    jQuery(colpkr).fadeIn(500);
                    return false;
                },
                onHide: function (colpkr) {
                    jQuery(colpkr).fadeOut(500);
                    return false;
                },
                change: function (c_event, ui) {
                    hex = ui.color.toString()
                    jQuery('input#color2').val(hex).trigger('change'); /* 2.9.4 review: Iris sets the value without a change event, so the Save bar never showed. Write the value first: Iris itself listens for change and would reset to the old value. */
                    if (wpjpLookActive) {
                        wpjpPaint('input#color2', hex);
                        return;
                    }
                    jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-right-wrp div.wjportal-jobs-info div.wjportal-jobs-salary').css('color', hex);
                    jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data span.wjportal-job-title a').css('color',hex);
                    jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-btm-wrp div.wjportal-jobs-action-wrp a.wjportal-jobs-act-btn').css('color',hex);
                    jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-right-wrp div.wjportal-jobs-info').css('color', hex);
                    jQuery('.wjportal-page-heading').css('color', hex);
                    jQuery('div.wjportal-jobs-list.wpjobportal-list-item-is-featured div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data span.wjportal-jobs-data-text').css('color', hex);
                    jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-btm-wrp div.wjportal-jobs-action-wrp a.wjportal-jobs-act-btn').hover(function () {
                        jQuery(this).css('borderColor', jQuery('input#color2').val());
                        jQuery(this).css('background-color', jQuery('input#color2').val());
                        jQuery(this).css('color', '#fff');
                    }, function () {
                        jQuery(this).css('borderColor', '#e9ecef');
                        jQuery(this).css('color', jQuery('input#color2').val());
                        jQuery(this).css('background-color', '#fff');
                    })
                    jQuery('.wjportal-jobs-act-btn.wjportal-jobs-act-btn-ai-suggested-resumes').hover(function () {
                        jQuery(this).css('borderColor', jQuery('input#color2').val());
                        jQuery(this).css('background-color', jQuery('input#color2').val());
                        jQuery(this).css('color', '#fff');
                    }, function () {
                        jQuery(this).css('borderColor', jQuery('input#color1').val());
                        jQuery(this).css('color', jQuery('input#color2').val());
                        jQuery(this).css('background-color', jQuery('input#color1').val());
                    })
                    jQuery('.wjportal-act-btn-wrp a.wjportal-act-btn').hover(function () {
                        jQuery(this).css('borderColor', jQuery('input#color2').val());
                        jQuery(this).css('background-color', jQuery('input#color2').val());
                        jQuery(this).css('color', '#fff');
                    }, function () {
                        jQuery(this).css('borderColor', jQuery('input#color1').val());
                        jQuery(this).css('background-color', jQuery('input#color1').val());
                        jQuery(this).css('color', '#fff');
                    })
                    jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data a.wjportal-companyname').hover(function () {
                        jQuery(this).css('color', jQuery('input#color2').val());
                    }, function () {
                        jQuery(this).css('color', jQuery('input#color1').val());
                    })
                    wpjpPaint('input#color2', hex);
                }
            });
            jQuery('input#color3').iris({
                color: color3,
                onShow: function (colpkr) {
                    jQuery(colpkr).fadeIn(500);
                    return false;
                },
                onHide: function (colpkr) {
                    jQuery(colpkr).fadeOut(500);
                    return false;
                },
                change: function (c_event, ui) {
                    hex = ui.color.toString()
                    jQuery('input#color3').val(hex).trigger('change'); /* 2.9.4 review: Iris sets the value without a change event, so the Save bar never showed. Write the value first: Iris itself listens for change and would reset to the old value. */
                    if (wpjpLookActive) {
                        wpjpPaint('input#color3', hex);
                        return;
                    }
                    jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data span.wjportal-jobs-data-text').css('color', hex);
                    jQuery('.wjportal-breadcrumbs-links.wjportal-breadcrumbs-lastlink').css('color', hex);
                    jQuery('.wjportal-main-up-wrapper').css('color', hex);
                    jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-right-wrp div.wjportal-jobs-info').css('color', hex);
                    jQuery('.wjportal-main-up-wrapper select')
                    .attr('style', 'color: ' + hex + ' !important');
                    wpjpPaint('input#color3', hex);
                    jQuery('span.wjportal-jobs-data-text')
                        .css('--wpjp-body-font-color', hex)
                        .css('color', hex);
                    jQuery('div.wjportal-jobs-list.wpjobportal-list-item-is-featured div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data span.wjportal-jobs-data-text')
                        .css('color', jQuery('input#color2').val())
                                                    }

            });
            jQuery(document).click(function (e) {
                if (!jQuery(e.target).is('#color1, #color2, #color3')) {
                    jQuery('#color1, #color2, #color3').iris('hide');
                }
            });
            jQuery('#color1, #color2, #color3').click(function (event) {
                jQuery('#color1, #color2, #color3').iris('hide');
                jQuery(this).iris('show');
                return false;
            });
        }
        });
    ";
wp_add_inline_script('wpjobportal-inline-handle', $wpjobportal_inline_js_script);
?>
<?php
if ($wpjobportal_look_active) {
    /*
     * The Elegant Design fields: each one sets the custom property its
     * data-wpjp-var names on the preview, the same property the variables
     * sheet writes for the front end, so the preview is the site.
     */
    $wpjobportal_inline_js_script = "
        function wpjpEdPreview(field) {
            var el = jQuery(field), wrap = jQuery('.js_effect_preview .wjportal-main-up-wrapper');
            if (el.hasClass('wpjp-ed-choice')) {
                var sets = el.data('wpjp-vars') || {}, set = sets[el.val()] || {};
                wrap.each(function () {
                    for (var name in set) { this.style.setProperty(name, set[name]); }
                });
                /* Square also flattens the fixed corners; the same rule the
                   variables sheet gets, limited to the preview. */
                if (el.data('wpjp-square')) {
                    var tag = jQuery('#wpjp-ed-square-preview');
                    if (!tag.length) { tag = jQuery('<style id=\"wpjp-ed-square-preview\"></style>').appendTo('head'); }
                    tag.text(el.val() === 'square' ? el.data('wpjp-square') : '');
                }
                return;
            }
            var value = el.val();
            if (el.hasClass('wpjp-ed-size')) {
                var n = parseInt(value, 10), min = parseInt(el.attr('min'), 10), max = parseInt(el.attr('max'), 10);
                if (isNaN(n)) { n = parseInt(el.data('wpjp-default'), 10); }
                value = Math.min(max, Math.max(min, n)) + 'px';
            } else if (!/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(value)) {
                return;
            }
            wrap.each(function () { this.style.setProperty(el.data('wpjp-var'), value); });
        }
        function wpjpEdSwatch(el, hex) {
            var h = hex.replace('#', '');
            if (h.length === 3) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; }
            var lum = 0.299 * parseInt(h.substr(0, 2), 16) + 0.587 * parseInt(h.substr(2, 2), 16) + 0.114 * parseInt(h.substr(4, 2), 16);
            wpjpPaint(el, hex);
        }
        function wpjpEdSet(field, value) {
            var el = jQuery(field);
            el.val(value);
            if (el.hasClass('wpjp-ed-color')) {
                el.iris('color', value);
                wpjpEdSwatch(el, value);
            }
            wpjpEdPreview(el);
        }
        jQuery(document).ready(function () {
            jQuery('input.wpjp-ed-color').each(function () {
                var el = jQuery(this);
                el.iris({
                    color: el.val(),
                    change: function (c_event, ui) {
                        var hex = ui.color.toString();
                        wpjpEdSwatch(el, hex);
                        el.val(hex);
                        wpjpEdPreview(el);
                        el.trigger('change'); /* 2.9.4 (owner, 11 Dec 2026): lets the unsaved-changes bar (Save Changes) appear, as the Standard picker does */
                    }
                });
            });
            jQuery('input.wpjp-ed-color').on('click', function () {
                jQuery('#color1, #color2, #color3, input.wpjp-ed-color').not(this).iris('hide');
                jQuery(this).iris('show');
                return false;
            });
            jQuery(document).on('click', function (e) {
                if (!jQuery(e.target).closest('.iris-picker, input.wpjp-ed-color').length) {
                    jQuery('input.wpjp-ed-color').iris('hide');
                }
            });
            jQuery('.wpjp-ed-field').on('input change', function () { wpjpEdPreview(this); });
            /* Fills the fields with Elegant Design's defaults; nothing is
               stored until Save Changes. */
            jQuery('#wpjpResetElegant').on('click', function (e) {
                e.preventDefault();
                jQuery('.wpjp-ed-field').each(function () {
                    wpjpEdSet(this, String(jQuery(this).data('wpjp-default')));
                });
            });
            /* A preset fills this design's primary, heading and text
               colours, as it does the standard design's on that design. */
            jQuery('a.set_theme').on('click', function (e) {
                e.preventDefault();
                var div = jQuery(this).parent();
                wpjpEdSet('#ed_color1', rgb2hex(div.find('div.1').css('background-color')));
                wpjpEdSet('#ed_color2', rgb2hex(div.find('div.2').css('background-color')));
                wpjpEdSet('#ed_color3', rgb2hex(div.find('div.3').css('background-color')));
            });
        });
    ";
    wp_add_inline_script('wpjobportal-inline-handle', $wpjobportal_inline_js_script);
}
$wpjobportal_inline_js_script = "
        jQuery(document).ready(function () {
            jQuery('#saveColors').click(function (e) {
                jQuery('form#adminForm').submit();
            });
            /* Presets and fields change only the preview until saved: say so
               in a bar that stays in view, and warn before leaving. */
            var wpjpDirty = false;
            function wpjpMarkDirty() {
                if (!wpjpDirty) {
                    wpjpDirty = true;
                    jQuery('#wpjpUnsavedBar').prop('hidden', false);
                    jQuery('.wpjp-preview-unsaved').prop('hidden', false);
                }
            }
            jQuery('form#adminForm').on('input change', ':input', wpjpMarkDirty);
            jQuery('a.set_theme, #wpjpResetElegant, #wpjpResetFontSizes').on('click', wpjpMarkDirty);
            jQuery('#wpjpUnsavedSave').on('click', function () { jQuery('form#adminForm').submit(); });
            jQuery('form#adminForm').on('submit', function () { wpjpDirty = false; });
            jQuery(window).on('beforeunload', function () { if (wpjpDirty) { return true; } });
            jQuery('#wpjpUnsavedBar a').on('click', function () { wpjpDirty = false; });
            /* The picked preset is marked, and on load the one matching the saved primary colour
               (or the primary that preset had before 2.9.3). */
            function wpjpMarkPreset(link) {
                jQuery('div.theme_platte').removeClass('is-picked').find('a.set_theme').attr('aria-pressed', 'false');
                jQuery(link).attr('aria-pressed', 'true').closest('div.theme_platte').addClass('is-picked');
            }
            jQuery('a.set_theme').attr({role: 'button', 'aria-pressed': 'false'}).on('click', function () { wpjpMarkPreset(this); });
            var wpjpSaved = String(jQuery(wpjpLookActive ? '#ed_color1' : '#color1').val() || '').toLowerCase();
            jQuery('a.set_theme').each(function () {
                var wpjpOld = String(jQuery(this).data('wpjp-old') || '').toLowerCase();
                if (rgb2hex(jQuery(this).parent().find('div.1').css('background-color')).toLowerCase() === wpjpSaved || (wpjpSaved !== '' && wpjpOld === wpjpSaved)) { wpjpMarkPreset(this); }
            });
            /* Puts the four sizes back to the shipped defaults. It fills the
               fields and leaves them; nothing is stored until Save Changes, so
               a Reset pressed by mistake costs nothing. */
            jQuery('#wpjpResetFontSizes').on('click', function (e) {
                e.preventDefault();
                jQuery('.wpjp-font-size-field').each(function () {
                    var d = jQuery(this).data('wpjp-default');
                    if (typeof d !== 'undefined' && d !== '') {
                        jQuery(this).val(d);
                    }
                });
            });
            jQuery('a#preset_theme').click(function (e) {
                e.preventDefault();
                jQuery('div#js_jobapply_main_wrapper').fadeIn();
                jQuery('div#black_wrapper_jobapply').fadeIn();
            });
            jQuery('div#black_wrapper_jobapply , img.closepp').click(function () {
                jQuery('div#js_jobapply_main_wrapper').fadeOut();
                jQuery('div#black_wrapper_jobapply').fadeOut();
            });
            jQuery('a.preview').each(function (index, element) {
                jQuery(this).hover(function () {
                    if (index > 2)
                        jQuery(this).parent().find('img.preview').css('top', '-110px');
                    jQuery(jQuery(this).parent().find('img.preview')).show();
                }, function () {
                    jQuery(jQuery(this).parent().find('img.preview')).hide();
                });
            });
            jQuery('a.set_theme').each(function (index, element) {
                jQuery(this).click(function (e) {
                    e.preventDefault();
                    var div = jQuery(this).parent();
                    var color1 = rgb2hex(jQuery(div.find('div.1')).css('background-color'));
                    var color2 = rgb2hex(jQuery(div.find('div.2')).css('background-color'));
                    var color3 = rgb2hex(jQuery(div.find('div.3')).css('background-color'));
                    /* Under a design add-on the preset fills that design's own
                       fields (its handler); the standard design's stay as saved. */
                    if (wpjpLookActive) {
                        return;
                    }


                    wpjpPaint('input#color1', color1);
                    wpjpPaint('input#color2', color2);
                    wpjpPaint('input#color3', color3);
                    jQuery('input#color1').val(color1);
                    jQuery('input#color2').val(color2);
                    jQuery('input#color3').val(color3);

                    jQuery('input.submit-button').css('background-color', color2);
                    themeSelectionEffect();
                    jQuery('div#js_jobapply_main_wrapper').fadeOut();
                    jQuery('div#black_wrapper_jobapply').fadeOut();
                });
            });
        });
        function rgb2hex(rgb) {
            rgb = rgb.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*(\d+))?\)$/);
            function hex(x) {
                return ('0' + parseInt(x).toString(16)).slice(-2);
            }
            return '#' + hex(rgb[1]) + hex(rgb[2]) + hex(rgb[3]);
        }
        function themeSelectionEffect() {
            if (wpjpLookActive) {
                wpjpLookPrimary(jQuery('input#color1').val());
                return;
            }
            jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data a.wjportal-companyname').css('color', jQuery('input#color1').val());
            jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data a.wjportal-companyname').hover(function () {
                jQuery(this).css('color', jQuery('input#color2').val());
            }, function () {
                    jQuery(this).css('color', jQuery('input#color1').val());
            })
            jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data span.wjportal-job-title a').css('color', jQuery('input#color2').val());
            jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data span.wjportal-jobs-data-text').css('color', jQuery('input#color3').val());
            jQuery('span.wjportal-featured-tag-icon-wrp span.wjportal-featured-tag-icon').css('background-color', jQuery('input#color1').val());
            jQuery('.wjportal-page-heading').css('color', jQuery('input#color2').val());
            jQuery('div.wjportal-breadcrumbs-wrp div.wjportal-breadcrumbs-links a.wjportal-breadcrumbs-link').css('color', jQuery('input#color1').val());
            jQuery('.wjportal-breadcrumbs-links.wjportal-breadcrumbs-lastlink').css('color', jQuery('input#color3').val());
            jQuery('.wjportal-main-up-wrapper select')
            .attr('style', 'color: ' + jQuery('input#color3').val() + ' !important;');
            jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-right-wrp div.wjportal-jobs-info').css('color', jQuery('input#color3').val());
            jQuery('.wjportal-main-up-wrapper').css('color', jQuery('input#color3').val());
            jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-right-wrp div.wjportal-jobs-info div.wjportal-jobs-salary').css('color', jQuery('input#color2').val());
            jQuery('div.wjportal-jobs-list.wpjobportal-list-item-is-featured div.wjportal-jobs-list-top-wrp div.wjportal-jobs-cnt-wrp div.wjportal-jobs-middle-wrp div.wjportal-jobs-data span.wjportal-jobs-data-text').css('color', jQuery('input#color2').val());
            jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-btm-wrp div.wjportal-jobs-action-wrp a.wjportal-jobs-act-btn').css('color', jQuery('input#color2').val());
            jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-btm-wrp div.wjportal-jobs-action-wrp a.wjportal-jobs-act-btn').hover(function () {
                jQuery(this).css('borderColor', jQuery('input#color2').val());
                jQuery(this).css('background-color', jQuery('input#color2').val());
                jQuery(this).css('color', '#fff');
            }, function () {
                jQuery(this).css('borderColor', '#e9ecef');
                jQuery(this).css('color', jQuery('input#color2').val());
                jQuery(this).css('background-color', '#fff');
            })
            jQuery('.wjportal-act-btn-wrp a.wjportal-act-btn').css('background-color', jQuery('input#color1').val());
            jQuery('.wjportal-act-btn-wrp a.wjportal-act-btn').hover(function () {
                jQuery(this).css('borderColor', jQuery('input#color2').val());
                jQuery(this).css('background-color', jQuery('input#color2').val());
                jQuery(this).css('color', '#fff');
            }, function () {
                jQuery(this).css('borderColor', jQuery('input#color1').val());
                jQuery(this).css('background-color', jQuery('input#color1').val());
                jQuery(this).css('color', '#fff');
            })
            jQuery('.wjportal-jobs-act-btn.wjportal-jobs-act-btn-ai-suggested-resumes').css('background-color', jQuery('input#color1').val());
            jQuery('.wjportal-jobs-act-btn.wjportal-jobs-act-btn-ai-suggested-resumes').css('borderColor', jQuery('input#color1').val());
            jQuery('.wjportal-jobs-act-btn.wjportal-jobs-act-btn-ai-suggested-resumes').hover(function () {
                jQuery(this).css('borderColor', jQuery('input#color2').val());
                jQuery(this).css('background-color', jQuery('input#color2').val());
                jQuery(this).css('color', '#fff');
            }, function () {
                jQuery(this).css('borderColor', jQuery('input#color1').val());
                jQuery(this).css('background-color', jQuery('input#color1').val());
                jQuery(this).css('color', '#fff');
            })
            jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-btm-wrp div.wjportal-jobs-action-wrp a.wjportal-jobs-apply-res').css('color', jQuery('input#color2').val());
            jQuery('div.wjportal-jobs-list div.wjportal-jobs-list-btm-wrp div.wjportal-jobs-action-wrp a.wjportal-jobs-apply-res').hover(function () {
                jQuery(this).css('borderColor', jQuery('input#color2').val());
                jQuery(this).css('background-color', jQuery('input#color2').val());
                jQuery(this).css('color', '#fff');
            }, function () {
                jQuery(this).css('borderColor', '#d4d4d5');
                jQuery(this).css('color', jQuery('input#color2').val());
                jQuery(this).css('background-color', '#fff');
            })
            jQuery('span.wjportal-jobs-data-text')
            .css('--wpjp-body-font-color', jQuery('input#color3').val())
            .css('color', jQuery('input#color3').val());
        }
    ";
wp_add_inline_script('wpjobportal-inline-handle', $wpjobportal_inline_js_script);
?><?php
/*
 * 2.9.3 Design page (mockup): tabs, the preview's page and device switches, the preview drawn from
 * the fields as they change, the contrast check under the text colours, and the Standard design's
 * new colour pickers and Reset. Tabs and switches only show and hide; nothing here saves.
 */
$wpjobportal_dp_i18n = array(
    'btnOk'   => __('%s:1 · white button text is readable', 'wp-job-portal'),
    'btnBad'  => __('%s:1 · white button text is hard to read, pick a darker colour', 'wp-job-portal'),
    'textOk'  => __('%s:1 on cards · readable', 'wp-job-portal'),
    'textBad' => __('%s:1 on cards · too light for text, pick a darker colour', 'wp-job-portal'),
);
$wpjobportal_dp_defaults = array('color1' => '#2f6fc4', 'color2' => '#333333', 'color3' => '#575757');
foreach (WPJOBPORTALthemeModel::wpjpStandardFields() as $wpjobportal_k => $wpjobportal_r) {
    $wpjobportal_dp_defaults[$wpjobportal_k] = $wpjobportal_r['default'];
}
$wpjobportal_inline_js_script = "
(function ($) {
    var T = " . wp_json_encode($wpjobportal_dp_i18n) . ", STD = " . wp_json_encode($wpjobportal_dp_defaults) . ";
    $(function () {
        var pv = $('#wpjpPreview');
        if (!pv.length) { return; }
        /* Tabs */
        var tabs = $('.wpjp-dp-tab');
        function showTab(key) {
            tabs.each(function () {
                var on = $(this).data('wpjp-tab') === key;
                $(this).attr({ 'aria-selected': on ? 'true' : 'false', tabindex: on ? '0' : '-1' });
                $('#' + $(this).attr('aria-controls')).prop('hidden', !on);
            });
            try { window.localStorage.setItem('wpjpDesignTab', key); } catch (e) {}
        }
        tabs.on('click', function () { showTab($(this).data('wpjp-tab')); });
        tabs.on('keydown', function (e) {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') { return; }
            var i = tabs.index(this) + (e.key === 'ArrowRight' ? 1 : -1);
            var next = tabs.eq((i + tabs.length) % tabs.length);
            showTab(next.data('wpjp-tab')); next.trigger('focus'); e.preventDefault();
        });
        var startTab = 'colors';
        try { startTab = window.localStorage.getItem('wpjpDesignTab') || 'colors'; } catch (e) {}
        if (!tabs.filter('[data-wpjp-tab=\"' + startTab + '\"]').length) { startTab = 'colors'; }
        showTab(startTab);
        /* Preview: Job List / My Jobs, Desktop / Phone */
        $('[data-wpjp-pv-page]').on('click', function () {
            var v = $(this).data('wpjp-pv-page');
            $('[data-wpjp-pv-page]').each(function () { $(this).attr('aria-pressed', $(this).data('wpjp-pv-page') === v ? 'true' : 'false'); });
            pv.find('[data-wpjp-pv-view]').each(function () { this.hidden = $(this).data('wpjp-pv-view') !== v; });
        });
        $('[data-wpjp-pv-device]').on('click', function () {
            var v = $(this).data('wpjp-pv-device');
            $('[data-wpjp-pv-device]').each(function () { $(this).attr('aria-pressed', $(this).data('wpjp-pv-device') === v ? 'true' : 'false'); });
            pv.attr('data-wpjp-device', v);
        });
        /* The preview follows the fields */
        var ed = pv.data('wpjp-design') === 'elegant';
        var M = ed ? { primary: 'ed_color1', heading: 'ed_color2', text: 'ed_color3', border: 'ed_border', page: 'ed_background', card: 'ed_card', h1: 'ed_mainheading', title: 'ed_subheading', body: 'ed_bodyfontsize', corners: 'ed_corners', font: 'ed_font' }
                   : { primary: 'color1', heading: 'color2', text: 'color3', border: 'std_border', page: 'std_background', card: 'std_card', h1: 'mainheading', title: 'subheading', body: 'bodyfontsize', corners: 'std_corners', font: 'std_font' };
        var RADIUS = ed ? { square: ['0', '0'], normal: ['14px', '10px'], round: ['22px', '16px'] } : { square: ['0', '0'], normal: ['8px', '6px'], round: ['16px', '12px'] };
        var SHADOW = { none: 'none', soft: '0 1px 2px rgba(18,23,43,.05), 0 1px 3px rgba(18,23,43,.04)', strong: '0 8px 24px rgba(18,23,43,.10), 0 2px 6px rgba(18,23,43,.06)' };
        var GAP = { comfortable: ['16px', '12px'], compact: ['10px', '8px'] };
        function val(id, d) { var e = document.getElementById(id); var v = e ? String(e.value).trim() : ''; return v || d; }
        function hex(v, d) { return /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(v) ? v : d; }
        function px(v, d) { var n = parseInt(v, 10); return (isNaN(n) ? d : n) + 'px'; }
        function full(h) { h = h.replace('#', ''); if (h.length === 3) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; } return h; }
        function lum(h) { h = full(h); return [0, 2, 4].map(function (i) { var c = parseInt(h.substr(i, 2), 16) / 255; return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4); }).reduce(function (a, c, i) { return a + c * [0.2126, 0.7152, 0.0722][i]; }, 0); }
        function ratio(a, b) { var x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); }
        function contrast() {
            $('.wpjp-contrast').each(function () {
                var fg = hex(String($($(this).data('wpjp-fg')).val() || ''), '');
                var bgRef = String($(this).data('wpjp-bg'));
                var bg = /^#[0-9a-f]{6}$/i.test(bgRef) ? bgRef : hex(String($(bgRef).val() || ''), '#ffffff');
                if (!fg) { $(this).text(''); return; }
                var r = ratio(fg, bg), ok = r >= 4.5, n = r.toFixed(1);
                var msg = $(this).data('wpjp-what') === 'button' ? (ok ? T.btnOk : T.btnBad) : (ok ? T.textOk : T.textBad);
                $(this).text((ok ? '\\u2713 ' : '! ') + msg.replace('%s', n)).toggleClass('is-bad', !ok);
            });
        }
        var last = '';
        function sync() {
            var c = val(M.corners, 'normal'), r = RADIUS[c] || RADIUS.normal;
            var g = ed ? (GAP[val('ed_density', 'comfortable')] || GAP.comfortable) : GAP.comfortable;
            var vars = {
                '--pv-primary': hex(val(M.primary), '#2f6fc4'), '--pv-heading': hex(val(M.heading), '#12172b'), '--pv-text': hex(val(M.text), '#4d5566'),
                '--pv-border': hex(val(M.border), '#e3e6ee'), '--pv-page': hex(val(M.page), '#f6f7fb'), '--pv-card': hex(val(M.card), '#ffffff'),
                '--pv-h1': px(val(M.h1), 36), '--pv-title': px(val(M.title), 20), '--pv-body': px(val(M.body), 16),
                '--pv-radius': r[0], '--pv-radius-sm': r[1], '--pv-gap': g[0], '--pv-gap-sm': g[1],
                '--pv-font': val(M.font, 'theme') === 'system' ? 'system-ui, -apple-system, \"Segoe UI\", Roboto, Arial, sans-serif' : 'inherit',
                '--pv-shadow': ed ? (SHADOW[val('ed_shadow', 'soft')] || SHADOW.soft) : '0 1px 2px rgba(0,0,0,.05)'
            };
            if (ed) { pv.attr('data-wpjp-joblist', val('ed_joblist', 'calm')); }
            var key = JSON.stringify(vars);
            if (key === last) { return; }
            last = key;
            for (var k in vars) { pv[0].style.setProperty(k, vars[k]); }
            contrast();
        }
        sync();
        window.setInterval(sync, 300);
        /* Standard: pickers for the new colours, and Reset */
        function swatch(el, h) {
            var x = full(h), l = 0.299 * parseInt(x.substr(0, 2), 16) + 0.587 * parseInt(x.substr(2, 2), 16) + 0.114 * parseInt(x.substr(4, 2), 16);
            wpjpPaint(el, h);
        }
        $('input.wpjp-std-color').each(function () {
            var el = $(this);
            el.iris({ color: el.val(), change: function (e, ui) { var h = ui.color.toString(); el.val(h); swatch(el, h); el.trigger('change'); } });
        });
        $('input.wpjp-std-color').on('click', function () {
            $('input.wpjp-std-color').not(this).iris('hide');
            $(this).iris('show');
            return false;
        });
        $(document).on('click', function (e) {
            if (!$(e.target).closest('.iris-picker, input.wpjp-std-color').length) { $('input.wpjp-std-color').iris('hide'); }
        });
        $('#wpjpResetStandard').on('click', function (e) {
            e.preventDefault();
            $.each(STD, function (id, v) {
                var el = $('#' + id);
                if (!el.length) { return; }
                el.val(v);
                if (el.is('input[type=text]')) { try { el.iris('color', v); } catch (x) {} swatch(el, v); }
                el.trigger('change');
            });
            $('#wpjpResetFontSizes').trigger('click');
        });
    });
})(jQuery);
";
wp_add_inline_script('wpjobportal-inline-handle', $wpjobportal_inline_js_script);
?>

<?php
/*
 * 2.9.3 Design page (mockup, 27 Nov): the swatch opens its colour picker, typing a hex code repaints the
 * swatch, the quick preset circles pick a preset, each size has a slider, and the style choices are
 * segmented buttons that set the form's own selects. Only the controls change; the fields, their names
 * and the save are the same as before.
 */
$wpjobportal_inline_js_script = "
(function ($) {
    $(function () {
        $(document).on('click', '.wpjp-swatch', function (e) {
            e.preventDefault();
            $('#' + $(this).data('wpjp-for')).trigger('focus').trigger('click');
            return false;
        });
        $('#theme_heading').on('input change', '.wpjp-dp-color input[type=text]', function () { wpjpPaint(this, String(this.value).trim()); });
        /* Quick preset circles */
        var quick = $('.wpjp-quick-preset');
        function markQuick(hex) {
            hex = String(hex || '').toLowerCase();
            quick.each(function () {
                var old = String($(this).data('wpjp-old') || '').toLowerCase();
                $(this).attr('aria-pressed', (String($(this).data('wpjp-color')).toLowerCase() === hex || (hex !== '' && old === hex)) ? 'true' : 'false');
            });
        }
        quick.on('click', function () {
            $('a.set_theme').eq(parseInt($(this).data('wpjp-preset'), 10)).trigger('click');
            markQuick($(this).data('wpjp-color'));
        });
        $('a.set_theme').on('click', function () {
            var c = $(this).parent().find('div.1').css('background-color');
            var m = String(c).match(/\\d+/g);
            if (m) { markQuick('#' + m.slice(0, 3).map(function (x) { return ('0' + parseInt(x, 10).toString(16)).slice(-2); }).join('')); }
        });
        markQuick($(wpjpLookActive ? '#ed_color1' : '#color1').val());
        /* Size sliders */
        $('.wpjp-size-range').on('input change', function () {
            var f = $('#' + $(this).data('wpjp-for'));
            f.val(this.value).trigger('input').trigger('change');
        });
        /* Segmented style choices */
        $('.wpjp-seg-choice').on('click', 'button', function () {
            var g = $(this).closest('.wpjp-seg-choice');
            $('#' + g.data('wpjp-for')).val($(this).data('value')).trigger('change');
            g.find('button').attr('aria-pressed', 'false');
            $(this).attr('aria-pressed', 'true');
        });
        /* Keep sliders and buttons in step when Reset or a preset fills the fields */
        window.setInterval(function () {
            $('.wpjp-size-range').each(function () {
                var f = document.getElementById($(this).data('wpjp-for'));
                if (f && document.activeElement !== this && String(this.value) !== String(f.value) && f.value !== '') { this.value = f.value; }
            });
            $('.wpjp-seg-choice').each(function () {
                var v = String($('#' + $(this).data('wpjp-for')).val());
                $(this).find('button').each(function () { $(this).attr('aria-pressed', String($(this).data('value')) === v ? 'true' : 'false'); });
            });
        }, 300);
    });
})(jQuery);
";
wp_add_inline_script('wpjobportal-inline-handle', $wpjobportal_inline_js_script);
