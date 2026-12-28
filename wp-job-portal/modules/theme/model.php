<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALthemeModel {
    function getCurrentTheme() {


        $wpjobportal_color1 = "#2f6fc4";
        $wpjobportal_color2 = "#333333";
        $wpjobportal_color3 = "#575757";

        $wpjobportal_json_values = array();
        $wpjobportal_color_string_values = get_option("wpjp_set_theme_colors");
        if($wpjobportal_color_string_values != ''){
            $wpjobportal_json_values = (array) json_decode($wpjobportal_color_string_values,true);
        }
        // 2.9.3: nothing stored yet (an older site, or the option was lost): show what the site really
        // uses, read from the live colour files, so saving without changes leaves the site as it is.
        if (!is_array($wpjobportal_json_values) || empty($wpjobportal_json_values)) {
            $wpjobportal_json_values = self::wpjpLiveValuesFromFiles();
        }
        if (isset($wpjobportal_json_values['color1'])) { $wpjobportal_color1 = $wpjobportal_json_values['color1']; }
        if (isset($wpjobportal_json_values['color2'])) { $wpjobportal_color2 = $wpjobportal_json_values['color2']; }
        if (isset($wpjobportal_json_values['color3'])) { $wpjobportal_color3 = $wpjobportal_json_values['color3']; }

        $wpjobportal_theme['color1'] = esc_attr(self::wpjpHexColor($wpjobportal_color1, '#2f6fc4'));
        $wpjobportal_theme['color2'] = esc_attr(self::wpjpHexColor($wpjobportal_color2, '#333333'));
        $wpjobportal_theme['color3'] = esc_attr(self::wpjpHexColor($wpjobportal_color3, '#575757'));

        /*
         * The type scale belongs to whoever runs the site, not to a stylesheet.
         *
         * These four sizes were literals inside the generator, so changing them
         * meant editing CSS - which is exactly what a site owner should never
         * have to do, and what a plugin update would overwrite. They are read
         * here with the published defaults and clamped on the way out, so a
         * stored value that is missing, empty or nonsense still renders a
         * usable page.
         */
        foreach (self::wpjpFontSizeFields() as $wpjobportal_key => $wpjobportal_rules) {
            $wpjobportal_stored = isset($wpjobportal_json_values[$wpjobportal_key])
                ? $wpjobportal_json_values[$wpjobportal_key]
                : null;
            $wpjobportal_theme[$wpjobportal_key] = self::wpjpFontSize($wpjobportal_stored, $wpjobportal_rules);
        }
        $wpjobportal_json_values = self::wpjpWithElegantPrimary($wpjobportal_json_values);
        foreach (array_merge(self::wpjpElegantFields(), self::wpjpStandardFields()) as $wpjobportal_key => $wpjobportal_rules) {
            $wpjobportal_theme[$wpjobportal_key] = self::wpjpElegantValue(
                isset($wpjobportal_json_values[$wpjobportal_key]) ? $wpjobportal_json_values[$wpjobportal_key] : null,
                $wpjobportal_rules
            );
        }
        wpjobportal::$_data[0] = $wpjobportal_theme;
        return $wpjobportal_theme;
    }

    /** 2.9.3: stylesheets the last save could not write (shown to the admin). */
    public $wpjp_failed_files = array();

    /** 2.9.4: labels of the colours the last save replaced with their default (not a colour code). */
    public $wpjp_replaced_colours = array();

    /**
     * 2.9.4: the Design page's colour boxes, by field name, with the label the page shows.
     *
     * @return array
     */
    public static function wpjpColourLabels() {
        $wpjobportal_labels = array(
            'color1'     => __('Primary', 'wp-job-portal'),
            'color2'     => __('Secondary', 'wp-job-portal'),
            'color3'     => __('Content', 'wp-job-portal'),
            'border'     => __('Border', 'wp-job-portal'),
            'background' => __('Page Background', 'wp-job-portal'),
            'card'       => __('Card Background', 'wp-job-portal'),
        );
        return array(
            'color1' => $wpjobportal_labels['color1'], 'color2' => $wpjobportal_labels['color2'], 'color3' => $wpjobportal_labels['color3'],
            'std_border' => $wpjobportal_labels['border'], 'std_background' => $wpjobportal_labels['background'], 'std_card' => $wpjobportal_labels['card'],
            'ed_color1' => $wpjobportal_labels['color1'], 'ed_color2' => $wpjobportal_labels['color2'], 'ed_color3' => $wpjobportal_labels['color3'],
            'ed_border' => $wpjobportal_labels['border'], 'ed_background' => $wpjobportal_labels['background'], 'ed_card' => $wpjobportal_labels['card'],
        );
    }

    function storeTheme($wpjobportal_data) {

        if (empty($wpjobportal_data))
            return false;
        $wpjobportal_data = wpjobportal::wpjobportal_sanitizeData($wpjobportal_data);
        unset($wpjobportal_data['form_request']);

        // 2.9.4: a colour box is plain text. Note each entry that is not a colour code, so the
        // save can say which colours fell back to their default instead of only "saved".
        $this->wpjp_replaced_colours = array();
        foreach (self::wpjpColourLabels() as $wpjobportal_key => $wpjobportal_label) {
            if (isset($wpjobportal_data[$wpjobportal_key]) && is_scalar($wpjobportal_data[$wpjobportal_key])
                && trim((string) $wpjobportal_data[$wpjobportal_key]) !== ''
                && self::wpjpHexColor($wpjobportal_data[$wpjobportal_key], '') === '') {
                $this->wpjp_replaced_colours[] = $wpjobportal_label;
            }
        }
        $this->wpjp_replaced_colours = array_values(array_unique($this->wpjp_replaced_colours));

        // Each design shows only its own fields, so a save from one must not
        // wipe what was set under the other: start from what is stored.
        $wpjobportal_stored = json_decode((string) get_option('wpjp_set_theme_colors', ''), true);
        $wpjobportal_stored = self::wpjpWithElegantPrimary(is_array($wpjobportal_stored) ? $wpjobportal_stored : array());
        unset($wpjobportal_stored['form_request']);
        $wpjobportal_data = array_merge($wpjobportal_stored, $wpjobportal_data);
        $wpjobportal_data['color1'] = self::wpjpHexColor(isset($wpjobportal_data['color1']) ? $wpjobportal_data['color1'] : '', '#2f6fc4');
        $wpjobportal_data['color2'] = self::wpjpHexColor(isset($wpjobportal_data['color2']) ? $wpjobportal_data['color2'] : '', '#333333');
        $wpjobportal_data['color3'] = self::wpjpHexColor(isset($wpjobportal_data['color3']) ? $wpjobportal_data['color3'] : '', '#575757');
        foreach (array_merge(self::wpjpElegantFields(), self::wpjpStandardFields()) as $wpjobportal_key => $wpjobportal_rules) {
            $wpjobportal_data[$wpjobportal_key] = self::wpjpElegantValue(
                isset($wpjobportal_data[$wpjobportal_key]) ? $wpjobportal_data[$wpjobportal_key] : null,
                $wpjobportal_rules
            );
        }

        $wpjobportal_elegant = self::wpjpElegantActive();

        // Core's sheet always, so pages outside the design's wrapper keep the
        // site's colours; the design's own sheet too while it is the design.
        $return = $this->wpjpGenerateColorVariablesFile($wpjobportal_data);
        if ($wpjobportal_elegant) {
            $return = $this->wpjpGenerateColorVariablesFileElegant($wpjobportal_data) && $return;
        }

        // Store the sizes as they were applied, not as they were typed. A row
        // holding 999 while the stylesheet says 36px is a record that disagrees
        // with the site, and the next person to read it believes the row.
        foreach (self::wpjpFontSizeFields() as $wpjobportal_key => $wpjobportal_rules) {
            $wpjobportal_data[$wpjobportal_key] = self::wpjpFontSize(
                isset($wpjobportal_data[$wpjobportal_key]) ? $wpjobportal_data[$wpjobportal_key] : null,
                $wpjobportal_rules
            );
        }

        update_option('wpjp_set_theme_colors', wp_json_encode($wpjobportal_data));
        // $return = require(WPJOBPORTAL_PLUGIN_PATH . 'includes/css/style_color.php');
        if($return){
            return WPJOBPORTAL_SAVED;
        } else {
            return WPJOBPORTAL_SAVE_ERROR;
        }
    }

    /**
     * The four sizes the Themes screen owns, with the published defaults and
     * the range each one is allowed to take.
     *
     * The bounds are not decoration. Every one of these values is written
     * verbatim into includes/css/job_portal_variables.css, a file that every
     * front-end page then loads, so an unchecked value is arbitrary CSS - and
     * "16px; } html { display: none" is a defacement typed into a text box.
     * Clamping to an integer count of pixels makes that impossible to express.
     */
    /**
     * The four sizes, with the default and the range each one is held to.
     *
     * Public because the Colors screen reads the defaults from here to fill
     * its Reset control. Stating them twice - once here, once in a button -
     * is how the two quietly come to disagree.
     */
    public static function wpjpFontSizeFields() {
        return array(
            'mainheading'       => array('default' => 32, 'min' => 18, 'max' => 64),
            'secondsubheading'  => array('default' => 27, 'min' => 16, 'max' => 48),
            'subheading'        => array('default' => 22, 'min' => 14, 'max' => 36),
            'bodyfontsize'      => array('default' => 17, 'min' => 12, 'max' => 24),
        );
    }

    /**
     * A stored size as a whole number of pixels inside its allowed range.
     *
     * Anything that is not a number at all - empty, absent, "large", markup -
     * becomes the default rather than nothing, because a missing font-size
     * would hand the page back to whatever the theme happens to set, which is
     * the inconsistency this screen exists to remove.
     */
    private static function wpjpFontSize($wpjobportal_value, $wpjobportal_rules) {
        if (!is_scalar($wpjobportal_value) || !is_numeric(trim((string) $wpjobportal_value))) {
            return (int) $wpjobportal_rules['default'];
        }
        $wpjobportal_size = (int) round((float) trim((string) $wpjobportal_value));
        if ($wpjobportal_size < $wpjobportal_rules['min']) {
            return (int) $wpjobportal_rules['min'];
        }
        if ($wpjobportal_size > $wpjobportal_rules['max']) {
            return (int) $wpjobportal_rules['max'];
        }
        return $wpjobportal_size;
    }

    /**
     * The Design screen's stylesheets, in the page head.
     *
     * Called on admin_enqueue_scripts for this screen only, and again by the
     * template, which needs the answer; the second call adds nothing.
     *
     * With a design add-on active (Elegant Design) the preview is styled the
     * way the front end is: Core's sheets in the wpjp-legacy layer and the
     * add-on's theme unlayered on top.
     *
     * @return bool Whether a design add-on is active.
     */
    public static function enqueueScreenStyles() {
        static $wpjobportal_done = null;
        if ($wpjobportal_done !== null) {
            return $wpjobportal_done;
        }
        wp_enqueue_style('wpjobportal-style1', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/theme-interface.css', array('wpjobportal-design-tokens'), wpjobportal_asset_version('includes/css/theme-interface.css'));
        /*
         * With a design add-on active (Elegant Design) the preview is styled the way
         * the front end is: Core's sheets in the wpjp-legacy layer and the add-on's
         * theme unlayered on top. Loaded plainly, style.css would outrank the theme
         * and the preview would not look like the site.
         */
        $wpjobportal_look = apply_filters('wpjobportal_look_provider', array());
        $wpjobportal_look_active = !empty($wpjobportal_look['theme']['src']);
        if ($wpjobportal_look_active) {
            $wpjobportal_look_css = '@layer wpjp-legacy, wpjp-foundation;' . "\n";
            foreach (array('job_portal_variables.css', 'style.css', 'jobseekercp.css', 'employercp.css') as $wpjobportal_core_sheet) {
                $wpjobportal_look_css .= wpjobportal_layered_import('includes/css/' . $wpjobportal_core_sheet, 'wpjp-legacy');
            }
            foreach ((array) (isset($wpjobportal_look['legacy']) ? $wpjobportal_look['legacy'] : array()) as $wpjobportal_sheet) {
                if (!empty($wpjobportal_sheet['src'])) {
                    $wpjobportal_look_css .= wpjobportal_layered_import(
                        $wpjobportal_sheet['src'],
                        'wpjp-legacy',
                        isset($wpjobportal_sheet['media']) ? $wpjobportal_sheet['media'] : '',
                        isset($wpjobportal_sheet['ver']) ? $wpjobportal_sheet['ver'] : ''
                    );
                }
            }
            $wpjobportal_look_css .= wpjobportal_layered_import('includes/css/wpjobportal-design-system.css', 'wpjp-foundation');
            $wpjobportal_look_css .= wpjobportal_layered_import(
                $wpjobportal_look['theme']['src'],
                '',
                '',
                isset($wpjobportal_look['theme']['ver']) ? $wpjobportal_look['theme']['ver'] : ''
            );
            // The admin sheet sizes the preview's page heading for the standard
            // design; under the design add-on it follows the design, as on the site.
            $wpjobportal_look_css .= '#wpjobportal-admin-wrapper .js_effect_preview .wjportal-page-heading{font-size:var(--wpjp-ed-fs-h1);}' . "\n";
            wp_register_style( 'wpjobportal-style2', false, array(), WPJOBPORTAL_VERSION );
            wp_enqueue_style('wpjobportal-style2');
            wp_add_inline_style('wpjobportal-style2', $wpjobportal_look_css);
        }
        if (!$wpjobportal_look_active) {
            wp_enqueue_style('wpjobportal-style2', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/style.css', array(), wpjobportal_asset_version('includes/css/style.css'));
        }

        if (is_rtl()) {
            wp_register_style('wpjobportal-style-rtl', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/stylertl.css', array(), wpjobportal_asset_version('includes/css/stylertl.css'));
            wp_enqueue_style('wpjobportal-style-rtl');
        }

        $wpjobportal_done = $wpjobportal_look_active;
        return $wpjobportal_done;
    }

    /**
     * A colour as a lowercase hex, or the fallback.
     *
     * Colours are written verbatim into stylesheets every front-end page
     * loads, so only a hex is let through; anything else would be arbitrary
     * CSS typed into a text box.
     */
    public static function wpjpHexColor($wpjobportal_value, $wpjobportal_fallback) {
        $wpjobportal_value = is_scalar($wpjobportal_value) ? trim((string) $wpjobportal_value) : '';
        if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $wpjobportal_value)) {
            return strtolower($wpjobportal_value);
        }
        return $wpjobportal_fallback;
    }

    /**
     * What the Design screen sets under Elegant Design.
     *
     * Each design keeps its own settings: these are stored apart from the
     * standard design's color1-3 and font sizes, and saving one design never
     * changes the other. The defaults are Elegant Design's own, the same ones
     * its stylesheet falls back to, so a site that never touches them looks
     * exactly as it did. 'var' is the custom property the variables sheet
     * writes; elegant-theme.css reads it.
     */
    public static function wpjpElegantFields() {
        return array(
            'ed_color1'           => array('type' => 'color', 'default' => '#2f6fc4', 'var' => '--primary-color'),
            'ed_color2'           => array('type' => 'color', 'default' => '#12172b', 'var' => '--wpjp-ed-user-secondary'),
            'ed_color3'           => array('type' => 'color', 'default' => '#4d5566', 'var' => '--wpjp-ed-user-text'),
            'ed_border'           => array('type' => 'color', 'default' => '#e3e6ee', 'var' => '--wpjp-ed-user-border'),
            'ed_background'       => array('type' => 'color', 'default' => '#f6f7fb', 'var' => '--wpjp-ed-user-canvas'),
            'ed_card'             => array('type' => 'color', 'default' => '#ffffff', 'var' => '--wpjp-ed-user-card'),
            'ed_mainheading'      => array('type' => 'size', 'default' => 36, 'min' => 18, 'max' => 64, 'var' => '--wpjp-ed-user-fs-h1'),
            'ed_secondsubheading' => array('type' => 'size', 'default' => 24, 'min' => 16, 'max' => 48, 'var' => '--wpjp-ed-user-fs-h2'),
            'ed_subheading'       => array('type' => 'size', 'default' => 20, 'min' => 14, 'max' => 48, 'var' => '--wpjp-ed-user-fs-card'),
            'ed_bodyfontsize'     => array('type' => 'size', 'default' => 17, 'min' => 12, 'max' => 24, 'var' => '--wpjp-ed-user-fs-body'),
            // 2.9.3: mockup defaults - corners Round (was Normal), Card Title 20px (was 34px).
            'ed_corners'          => array('type' => 'choice', 'default' => 'round', 'choices' => array(
                'square' => array('--wpjp-ed-user-radius' => '0', '--wpjp-ed-user-radius-sm' => '0', '--wpjp-ed-user-radius-lg' => '0', '--wpjp-ed-user-radius-xs' => '0', '--wpjp-ed-user-field-radius' => '0'),
                'normal' => array('--wpjp-ed-user-radius' => '10px', '--wpjp-ed-user-radius-sm' => '6px', '--wpjp-ed-user-radius-lg' => '14px', '--wpjp-ed-user-radius-xs' => '5px', '--wpjp-ed-user-field-radius' => '6px'),
                'round'  => array('--wpjp-ed-user-radius' => '18px', '--wpjp-ed-user-radius-sm' => '12px', '--wpjp-ed-user-radius-lg' => '22px', '--wpjp-ed-user-radius-xs' => '10px', '--wpjp-ed-user-field-radius' => '12px'),
            )),
            'ed_font'             => array('type' => 'choice', 'default' => 'theme', 'choices' => array(
                'theme'  => array('--wpjp-ed-user-font' => 'inherit'),
                'system' => array('--wpjp-ed-user-font' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif'),
            )),
            // 2.9.3 (Design page mockup): card shadows and spacing.
            'ed_shadow'           => array('type' => 'choice', 'default' => 'soft', 'choices' => array(
                'none'   => array('--wpjp-ed-user-shadow' => 'none'),
                'soft'   => array('--wpjp-ed-user-shadow' => '0 1px 2px rgba(18, 23, 43, 0.05), 0 1px 3px rgba(18, 23, 43, 0.04)'),
                'strong' => array('--wpjp-ed-user-shadow' => '0 8px 24px rgba(18, 23, 43, 0.10), 0 2px 6px rgba(18, 23, 43, 0.06)'),
            )),
            'ed_density'          => array('type' => 'choice', 'default' => 'comfortable', 'choices' => array(
                'comfortable' => array('--wpjp-ed-user-gap-1' => '6px', '--wpjp-ed-user-gap-2' => '10px', '--wpjp-ed-user-gap-3' => '16px', '--wpjp-ed-user-gap-4' => '24px', '--wpjp-ed-user-gap-5' => '32px'),
                'compact'     => array('--wpjp-ed-user-gap-1' => '4px', '--wpjp-ed-user-gap-2' => '8px', '--wpjp-ed-user-gap-3' => '12px', '--wpjp-ed-user-gap-4' => '16px', '--wpjp-ed-user-gap-5' => '24px'),
            )),
            // 2.9.6: colour on the job cards. The rules are in elegant-theme.css behind the body class
            // wpjobportal-joblist-colourful; the variable only records the choice in the colour file.
            'ed_joblist'          => array('type' => 'choice', 'default' => 'calm', 'choices' => array(
                'calm'      => array('--wpjp-ed-user-joblist' => 'calm'),
                'colourful' => array('--wpjp-ed-user-joblist' => 'colourful'),
            )),
        );
    }

    /** Did the site choose Colourful for Job List Colours on the Design screen (Elegant)? */
    public static function wpjpJobListColourful() {
        $wpjobportal_saved = json_decode((string) get_option('wpjp_set_theme_colors', ''), true);
        return is_array($wpjobportal_saved) && isset($wpjobportal_saved['ed_joblist']) && $wpjobportal_saved['ed_joblist'] === 'colourful';
    }

    /**
     * 2.9.3 (Design page mockup, audit D4): the Standard design's extra settings, the same kinds
     * Elegant has. Colours set the variables style.css already reads; corners and font add a few
     * rules to the variables sheet. Same rule shape as wpjpElegantFields().
     */
    public static function wpjpStandardFields() {
        return array(
            'std_border'     => array('type' => 'color', 'default' => '#e9ecef', 'var' => '--wpjp-border-color'),
            'std_background' => array('type' => 'color', 'default' => '#f6f6f6', 'var' => '--wpjp-background-color'),
            'std_card'       => array('type' => 'color', 'default' => '#ffffff', 'var' => '--wpjp-card-background'),
            'std_corners'    => array('type' => 'choice', 'default' => 'normal', 'choices' => array('square' => array(), 'normal' => array(), 'round' => array())),
            'std_font'       => array('type' => 'choice', 'default' => 'theme', 'choices' => array('theme' => array(), 'system' => array())),
        );
    }

    /**
     * Is Elegant Design the site's design right now?
     *
     * Asked the way the Colors screen asks: through the plugin that provides
     * the design (Pro), or the old standalone add-on. isElegantDesignEnabled()
     * knows only the add-on, so with Pro it answered no.
     */
    public static function wpjpElegantActive() {
        $wpjobportal_look = apply_filters('wpjobportal_look_provider', array());
        if (!empty($wpjobportal_look['theme']['src']) && wpjobportal_elegant_design_path() !== '') {
            return true;
        }
        return (bool) WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
    }

    /**
     * Square corners for the whole portal, not only for the parts that read
     * Elegant Design's corner sizes.
     *
     * Core, the design system and the suites set some fifty corners as fixed
     * sizes - logos, chips, badges, filter fields - so "Square" left them
     * round. Chasing each one would never finish, so Square adds this one
     * rule instead. Written into the variables sheet, which loads in the
     * legacy cascade layer, its !important outranks every one of them.
     * Dots, spinners, circular progress and radio buttons keep their shape:
     * square, they stop being what they are.
     *
     * @param string $scope The wrapper the rule is limited to.
     * @return string
     */
    /**
     * 2.9.3: "Round" corners for the Standard design: larger corners on the portal's cards, boxes,
     * fields and buttons (Standard has no corner variables, so these are set directly).
     *
     * @return string
     */
    public static function wpjpStandardRoundCss() {
        $s = '.wjportal-main-up-wrapper';
        return $s . ' :is(.wjportal-jobs-list, .wjportal-resume-list, .wjportal-company-list, .wjportal-company-wrp, .wjportal-job-company-wrp, .wjportal-job-data-wrp, .wjportal-jobinfo-wrp, .wjportal-filter-search-main-wrp, .wjportal-resume-section-records-wrap, .wjportal-cp-box, .wjportal-form-upload) { border-radius: 16px !important; } '
            . $s . ' :is(input:not([type="checkbox"]):not([type="radio"]), select, textarea, .wjportal-jobs-act-btn, .wjportal-act-btn, .wjportal-resume-act-btn, .wjportal-filter-search-btn, button) { border-radius: 12px !important; }';
    }

    /**
     * 2.9.4: the Standard login form sets its fields and button by the form's ID
     * (style.css .wjportal-auth-std #loginform-custom), which outranks the Square
     * and Round rules. This rule names the ID too, so the login page follows them.
     *
     * @param string $radius The corner size for the login fields and button.
     * @return string
     */
    public static function wpjpStandardLoginCornersCss($radius) {
        return 'body .wjportal-main-up-wrapper :is(#loginform-custom input[type="text"], #loginform-custom input[type="password"], #loginform-custom #wp-submit, .wjportal-login-form .wjportal-form-reg-btn) { border-radius: ' . $radius . ' !important; }';
    }

    public static function wpjpElegantSquareCss($scope = '.wjportal-main-up-wrapper') {
        $keep = ':not(input[type="radio"]):not([class*="dot"]):not([class*="spin"]):not([class*="loader"]):not([class*="loading"])'
            . ':not([class*="circle"]):not([class*="circle"] *):not(.mask):not(.mask *)';
        return $scope . ', ' . $scope . ' *' . $keep . ' { border-radius: 0 !important; }';
    }

    /**
     * 2.9.4: Shadows "None" for the whole portal, not only the cards that read
     * Elegant Design's shadow setting.
     *
     * Side cards, form preview cards and logos set their own shadows, so "None"
     * left them in place. One rule removes them, as Square does for corners.
     * What a shadow tells the user stays: menus, dropdowns, popups and tooltips
     * (they float over the page), buttons and fields, and the ring that marks
     * the active or focused card or field.
     *
     * @param string $scope The wrapper the rule is limited to.
     * @return string
     */
    public static function wpjpElegantNoShadowCss($scope = '.wjportal-main-up-wrapper') {
        $keep = ':not(:is(button, input, select, textarea, [class*="btn"], [class*="button"], [class*="menu"], [class*="drop"],'
            . ' [class*="popup"], [class*="popover"], [class*="modal"], [class*="dialog"], [class*="tooltip"], [class*="reasons"],'
            . ' [role="dialog"], [role="menu"], [role="listbox"], .is-on, .is-active, .is-open, :focus, :focus-visible, :focus-within))';
        return $scope . ', ' . $scope . ' *' . $keep . ' { box-shadow: none !important; }';
    }

    /**
     * Elegant Design's primary colour, for settings saved before it had one.
     *
     * Until 2.7.0 both designs shared color1, so a site that has not saved
     * since starts Elegant Design from that colour rather than from a default
     * it never chose.
     *
     * @param array $wpjobportal_values Stored settings.
     * @return array
     */
    public static function wpjpWithElegantPrimary($wpjobportal_values) {
        $wpjobportal_values = is_array($wpjobportal_values) ? $wpjobportal_values : array();
        if (!isset($wpjobportal_values['ed_color1']) && isset($wpjobportal_values['color1'])) {
            $wpjobportal_values['ed_color1'] = $wpjobportal_values['color1'];
        }
        return $wpjobportal_values;
    }

    /** One Elegant Design setting, held to its type; anything else is the default. */
    public static function wpjpElegantValue($wpjobportal_value, $wpjobportal_rules) {
        if ($wpjobportal_rules['type'] === 'color') {
            return self::wpjpHexColor($wpjobportal_value, $wpjobportal_rules['default']);
        }
        if ($wpjobportal_rules['type'] === 'size') {
            return self::wpjpFontSize($wpjobportal_value, $wpjobportal_rules);
        }
        $wpjobportal_value = is_scalar($wpjobportal_value) ? (string) $wpjobportal_value : '';
        return isset($wpjobportal_rules['choices'][$wpjobportal_value]) ? $wpjobportal_value : $wpjobportal_rules['default'];
    }

    /**
     * "#2f6fc4" as "47, 111, 196", for the one place a colour has to be stated
     * as components rather than as a hex. Anything that is not a hex - a named
     * colour a site has typed in by hand, say - falls back rather than writing
     * a broken rgba() into a stylesheet every page then loads.
     */
    private static function wpjpHexToRgb($wpjobportal_hex, $wpjobportal_fallback) {
        $wpjobportal_hex = ltrim(trim((string) $wpjobportal_hex), '#');
        if (strlen($wpjobportal_hex) === 3) {
            $wpjobportal_hex = $wpjobportal_hex[0] . $wpjobportal_hex[0]
                . $wpjobportal_hex[1] . $wpjobportal_hex[1]
                . $wpjobportal_hex[2] . $wpjobportal_hex[2];
        }
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $wpjobportal_hex)) {
            return $wpjobportal_fallback;
        }
        return hexdec(substr($wpjobportal_hex, 0, 2)) . ', '
            . hexdec(substr($wpjobportal_hex, 2, 2)) . ', '
            . hexdec(substr($wpjobportal_hex, 4, 2));
    }

    function wpjpGenerateColorVariablesFile($wpjobportal_data) {
        $css_content = $this->wpjpColorVariablesCss($wpjobportal_data);
        if ($css_content === false) {
            return false; // nothing to do
        }
        $css_file = WPJOBPORTAL_PLUGIN_PATH . 'includes/css/job_portal_variables.css';

        // Initialize WordPress filesystem API
        global $wp_filesystem;
        $wp_filesystem = wpjobportal::wpjobportal_filesystem();

        // 2.9.3 (audit D5): report whether the file was really written; a failed write used to say "saved".
        if ($wp_filesystem && $wp_filesystem->put_contents($css_file, $css_content, FS_CHMOD_FILE)) {
            return true;
        }
        $this->wpjp_failed_files[] = $css_file;
        return false;
    }

    /** @return string|false What job_portal_variables.css holds for these settings; false without the three colours. */
    function wpjpColorVariablesCss($wpjobportal_data) {
        if (empty($wpjobportal_data['color1']) || empty($wpjobportal_data['color2']) || empty($wpjobportal_data['color3'])) {
            return false; // nothing to do
        }

        $wpjobportal_data['color1'] = self::wpjpHexColor($wpjobportal_data['color1'], '#2f6fc4');
        $wpjobportal_data['color2'] = self::wpjpHexColor($wpjobportal_data['color2'], '#333333');
        $wpjobportal_data['color3'] = self::wpjpHexColor($wpjobportal_data['color3'], '#575757');

        /*
         * The focus ring follows the colour that was actually chosen.
         *
         * It had been written out as a fixed rgba(98, 36, 198, .25) - a purple
         * belonging to no palette in the picker - so a site on Ruby Red or
         * Ocean Cyan still outlined every focused field in violet.
         */
        $wpjobportal_focus_rgb = self::wpjpHexToRgb($wpjobportal_data['color1'], '47, 111, 196');

        // 2.9.3: the Standard design's extra settings, held to their types.
        $wpjobportal_std = array();
        foreach (self::wpjpStandardFields() as $wpjobportal_key => $wpjobportal_rules) {
            $wpjobportal_std[$wpjobportal_key] = self::wpjpElegantValue(isset($wpjobportal_data[$wpjobportal_key]) ? $wpjobportal_data[$wpjobportal_key] : null, $wpjobportal_rules);
        }

        // Clamped here as well as on read: this is the value that reaches the
        // stylesheet, and it must be safe whatever the form posted.
        $wpjobportal_fonts = array();
        foreach (self::wpjpFontSizeFields() as $wpjobportal_key => $wpjobportal_rules) {
            $wpjobportal_fonts[$wpjobportal_key] = self::wpjpFontSize(
                isset($wpjobportal_data[$wpjobportal_key]) ? $wpjobportal_data[$wpjobportal_key] : null,
                $wpjobportal_rules
            );
        }

        /*
         * 2.9.4: the Standard dashboards, category tiles and search form set their headings
         * in black, a step darker than the default Secondary (#333333). While Secondary is
         * at its default they stay black; once it is changed they follow it.
         */
        $wpjobportal_ink = ($wpjobportal_data['color2'] !== '#333333')
            ? "\n            --wpjp-std-ink: {$wpjobportal_data['color2']}; /* headings that are black at the default Secondary */"
            : '';

        // Prepare CSS content
        $css_content = "
        :root {
            --wpjp-primary-color: {$wpjobportal_data['color1']};
            --wpjp-secondary-color: {$wpjobportal_data['color2']};{$wpjobportal_ink}
            --wpjp-body-font-color: {$wpjobportal_data['color3']};
            --wpjp-border-color: {$wpjobportal_std['std_border']};
            --wpjp-background-color: {$wpjobportal_std['std_background']};
            --wpjp-card-background: {$wpjobportal_std['std_card']};
            --wpjp-highlight-color: #FFC300; /* Gold Accent (repurposed from old design) */
            --wpjp-success-color: #16803c; /* 2.9.3: was #28a745 (3.1:1 under white text, e.g. the New badge); now 5.0:1, Elegant's green */
            --wpjp-warning-color: #a15c00; /* amber, as the design system has always expected; this had been a cyan */
            --wpjp-danger-color: #dc3545;

            /* Font Variables - set on the Themes screen */
            --wpjp-main-heading: {$wpjobportal_fonts['mainheading']}px;
            --wpjp-second-sub-heading: {$wpjobportal_fonts['secondsubheading']}px;
            --wpjp-sub-heading: {$wpjobportal_fonts['subheading']}px;
            --wpjp-body-font-size: {$wpjobportal_fonts['bodyfontsize']}px;


            /* Other Variables */
            --wpjp-card-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            --wpjp-card-hover-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            --wpjp-focus-shadow-color: 0 0 0 3px rgba({$wpjobportal_focus_rgb}, 0.25);
            --wpjp-error-color: #e53e3e;
            --wpjp-error-focus-shadow: 0 0 0 3px rgba(229, 62, 62, 0.25);
        }
        ";
        // 2.9.3: Standard corners and font (Design page > Style).
        if ($wpjobportal_std['std_corners'] === 'square') {
            $css_content .= "\n        /* Corners: Square */\n        " . self::wpjpElegantSquareCss() . "\n        " . self::wpjpStandardLoginCornersCss('0') . "\n";
        } elseif ($wpjobportal_std['std_corners'] === 'round') {
            $css_content .= "\n        /* Corners: Round */\n        " . self::wpjpStandardRoundCss() . "\n        " . self::wpjpStandardLoginCornersCss('12px') . "\n";
        }
        if ($wpjobportal_std['std_font'] === 'system') {
            $css_content .= "\n        /* Font: System */\n        .wjportal-main-up-wrapper, .wjportal-main-up-wrapper :is(input, select, textarea, button) { font-family: system-ui, -apple-system, \"Segoe UI\", Roboto, \"Helvetica Neue\", Arial, sans-serif; }\n";
        }
        // 2.9.4: Page Background paints the area behind the portal only once it is changed from
        // the default, so sites that never touched it keep their white page. Standard only.
        $wpjobportal_std_fields = self::wpjpStandardFields();
        if (strtolower($wpjobportal_std['std_background']) !== strtolower($wpjobportal_std_fields['std_background']['default'])) {
            $css_content .= "\n        /* Page Background: changed from the default */\n        body.wpjobportal-design-standard .wjportal-main-up-wrapper { background: var(--wpjp-background-color); padding: 24px !important; }\n";
        }
        return $css_content;
    }

    function wpjpGenerateColorVariablesFileElegant($wpjobportal_data) {
        $css_content = $this->wpjpColorVariablesCssElegant($wpjobportal_data);
        if ($css_content === false) {
            return false; // nothing to do
        }
        $css_file = wpjobportal_elegant_design_path().'includes/css/elegantdesignvariables.css';

        // Initialize WordPress filesystem API
        global $wp_filesystem;
        $wp_filesystem = wpjobportal::wpjobportal_filesystem();

        // 2.9.3 (audit D5): report whether the file was really written; a failed write used to say "saved".
        if ($wp_filesystem && $wp_filesystem->put_contents($css_file, $css_content, FS_CHMOD_FILE)) {
            return true;
        }
        $this->wpjp_failed_files[] = $css_file;
        return false;
    }

    /**
     * The saved colours, when the colour file does not hold them.
     *
     * The colours are written into files inside the plugin folders, so an update brings the stock
     * files back, and on a server where PHP may not write there the restore after it fails. The
     * pages then print the saved colours themselves, in place of the file. While the file is right
     * it is used as before. A file written by an Elementor page (its own colours, on purpose) is
     * left alone: it does not carry the line below.
     *
     * @param string $wpjobportal_sheet 'core' or 'elegant'.
     * @return string CSS, or '' to use the file.
     */
    function wpjpMissingColoursCss($wpjobportal_sheet) {
        static $wpjobportal_done = array();
        if (isset($wpjobportal_done[$wpjobportal_sheet])) {
            return $wpjobportal_done[$wpjobportal_sheet];
        }
        $wpjobportal_done[$wpjobportal_sheet] = '';
        $wpjobportal_saved = json_decode((string) get_option('wpjp_set_theme_colors', ''), true);
        if (!is_array($wpjobportal_saved) || empty($wpjobportal_saved)) {
            return '';
        }
        if ($wpjobportal_sheet === 'elegant') {
            $wpjobportal_file = wpjobportal_elegant_design_path() . 'includes/css/elegantdesignvariables.css';
            $wpjobportal_css = $this->wpjpColorVariablesCssElegant($wpjobportal_saved);
        } else {
            $wpjobportal_file = WPJOBPORTAL_PLUGIN_PATH . 'includes/css/job_portal_variables.css';
            $wpjobportal_css = $this->wpjpColorVariablesCss($wpjobportal_saved);
        }
        if ($wpjobportal_css === false) {
            return '';
        }
        $wpjobportal_now = is_readable($wpjobportal_file) ? (string) file_get_contents($wpjobportal_file) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file of this plugin
        if (preg_replace('/\s+/', '', $wpjobportal_now) === preg_replace('/\s+/', '', $wpjobportal_css)) {
            return '';
        }
        if ($wpjobportal_sheet === 'elegant' && trim($wpjobportal_now) !== '' && strpos($wpjobportal_now, 'Set on WP Job Portal > Colors') === false) {
            return ''; // from an Elementor page
        }
        $wpjobportal_done[$wpjobportal_sheet] = wp_strip_all_tags($wpjobportal_css);
        return $wpjobportal_done[$wpjobportal_sheet];
    }

    /** @return string|false What elegantdesignvariables.css holds for these settings; false without the three colours. */
    function wpjpColorVariablesCssElegant($wpjobportal_data) {
        if (empty($wpjobportal_data['color1']) || empty($wpjobportal_data['color2']) || empty($wpjobportal_data['color3'])) {
            return false; // nothing to do
        }
        // Elegant Design's own colours. The three legacy names stay, because
        // wpjobportal-design-bridge.css still reads them.
        $wpjobportal_data = self::wpjpWithElegantPrimary($wpjobportal_data);
        $wpjobportal_fields = self::wpjpElegantFields();
        $wpjobportal_color1 = self::wpjpElegantValue(isset($wpjobportal_data['ed_color1']) ? $wpjobportal_data['ed_color1'] : null, $wpjobportal_fields['ed_color1']);
        $wpjobportal_color2 = self::wpjpElegantValue(isset($wpjobportal_data['ed_color2']) ? $wpjobportal_data['ed_color2'] : null, $wpjobportal_fields['ed_color2']);
        $wpjobportal_color3 = self::wpjpElegantValue(isset($wpjobportal_data['ed_color3']) ? $wpjobportal_data['ed_color3'] : null, $wpjobportal_fields['ed_color3']);

        // The Colors screen's Elegant Design settings, each held to its type
        // before it reaches the stylesheet. Only those changed from their
        // default are written; elegant-theme.css falls back to its own values
        // for the rest, so an untouched site is unchanged.
        $wpjobportal_settings = '';
        foreach (self::wpjpElegantFields() as $wpjobportal_key => $wpjobportal_rules) {
            $wpjobportal_value = self::wpjpElegantValue(
                isset($wpjobportal_data[$wpjobportal_key]) ? $wpjobportal_data[$wpjobportal_key] : null,
                $wpjobportal_rules
            );
            if ($wpjobportal_key === 'ed_color1' || $wpjobportal_value === $wpjobportal_rules['default']) {
                continue; // the primary is written above; otherwise the stylesheet's own value stands
            }
            if ($wpjobportal_rules['type'] === 'choice') {
                foreach ($wpjobportal_rules['choices'][$wpjobportal_value] as $wpjobportal_var => $wpjobportal_css) {
                    $wpjobportal_settings .= "                {$wpjobportal_var}: {$wpjobportal_css};\n";
                }
                continue;
            }
            $wpjobportal_css = $wpjobportal_rules['type'] === 'size' ? $wpjobportal_value . 'px' : $wpjobportal_value;
            $wpjobportal_settings .= "                {$wpjobportal_rules['var']}: {$wpjobportal_css};\n";
        }

        // Prepare CSS content
        $css_content = "
        /*  Variables */
            :root {
                --primary-color: {$wpjobportal_color1};
                --secondary-color: {$wpjobportal_color2};
                --body-color: {$wpjobportal_color3};
                --border-color: #dedede;
                --font-size: 17px;
                --main-title-font-size:40px;
                --second-sub-heading:35px;
                --sub-heading:24px;

                /* Set on WP Job Portal > Colors under Elegant Design */
{$wpjobportal_settings}            }
        ";
        if (isset($wpjobportal_data['ed_corners']) && $wpjobportal_data['ed_corners'] === 'square') {
            $css_content .= "\n        /* Corners: Square */\n        " . self::wpjpElegantSquareCss() . "\n";
        }
        if (isset($wpjobportal_data['ed_shadow']) && $wpjobportal_data['ed_shadow'] === 'none') {
            $css_content .= "\n        /* Shadows: None */\n        " . self::wpjpElegantNoShadowCss() . "\n";
        }
        return $css_content;
    }

    /**
     * 2.9.3: the values the site uses now, read back from the two colour files, for when the
     * wpjp_set_theme_colors option is empty. Keys as in the option; a value not in a file is left
     * out (the form then shows the default, which is also what the site uses without it).
     *
     * @return array
     */
    public static function wpjpLiveValuesFromFiles() {
        $values = array();
        $read = static function ($file) {
            if (!is_readable($file)) {
                return array();
            }
            $css = (string) file_get_contents($file);
            $vars = array();
            if (preg_match_all('/(--[a-z0-9-]+)\s*:\s*([^;]+);/i', $css, $m, PREG_SET_ORDER)) {
                foreach ($m as $hit) {
                    $vars[strtolower($hit[1])] = trim(preg_replace('#/\*.*?\*/#s', '', $hit[2]));
                }
            }
            return $vars;
        };
        // Standard design (core): colours and sizes.
        $core = $read(WPJOBPORTAL_PLUGIN_PATH . 'includes/css/job_portal_variables.css');
        $map = array('color1' => '--wpjp-primary-color', 'color2' => '--wpjp-secondary-color', 'color3' => '--wpjp-body-font-color');
        foreach ($map as $key => $var) {
            if (isset($core[$var]) && preg_match('/^#[0-9a-f]{6}$/i', $core[$var])) {
                $values[$key] = strtolower($core[$var]);
            }
        }
        foreach (self::wpjpStandardFields() as $key => $rules) {
            if ($rules['type'] === 'color' && isset($core[$rules['var']]) && preg_match('/^#[0-9a-f]{6}$/i', $core[$rules['var']])) {
                $values[$key] = strtolower($core[$rules['var']]);
            }
        }
        if (isset($core['--wpjp-primary-color'])) {
            $css_all = (string) @file_get_contents(WPJOBPORTAL_PLUGIN_PATH . 'includes/css/job_portal_variables.css');
            $values['std_corners'] = strpos($css_all, 'Corners: Square') !== false ? 'square' : (strpos($css_all, 'Corners: Round') !== false ? 'round' : 'normal');
            $values['std_font'] = strpos($css_all, 'Font: System') !== false ? 'system' : 'theme';
        }
        $sizes = array('mainheading' => '--wpjp-main-heading', 'secondsubheading' => '--wpjp-second-sub-heading', 'subheading' => '--wpjp-sub-heading', 'bodyfontsize' => '--wpjp-body-font-size');
        foreach ($sizes as $key => $var) {
            if (isset($core[$var]) && preg_match('/^(\d+)px$/', $core[$var], $px)) {
                $values[$key] = (int) $px[1];
            }
        }
        // Elegant Design (Pro), when its file is there.
        if (function_exists('wpjobportal_elegant_design_path') && wpjobportal_elegant_design_path() !== '') {
            $ed = $read(wpjobportal_elegant_design_path() . 'includes/css/elegantdesignvariables.css');
            foreach (self::wpjpElegantFields() as $key => $rules) {
                if ($rules['type'] === 'choice') {
                    foreach ($rules['choices'] as $choice => $choice_vars) {
                        $first = key($choice_vars);
                        if (isset($ed[$first]) && $ed[$first] === $choice_vars[$first]) {
                            $values[$key] = $choice;
                            break;
                        }
                    }
                } elseif (isset($rules['var'], $ed[$rules['var']])) {
                    if ($rules['type'] === 'color' && preg_match('/^#[0-9a-f]{6}$/i', $ed[$rules['var']])) {
                        $values[$key] = strtolower($ed[$rules['var']]);
                    } elseif ($rules['type'] === 'size' && preg_match('/^(\d+)px$/', $ed[$rules['var']], $px)) {
                        $values[$key] = (int) $px[1];
                    }
                }
            }
        }
        return $values;
    }

    /**
     * 2.9.3: fixed sample jobs for the Design page previews (the two design cards and the My Jobs preview).
     *
     * The same jobs on every site, so the preview only shows how the colours, sizes and corners
     * look; it never shows a site's own (or test) data.
     *
     * @param int $limit How many jobs (1-4).
     * @return array List of arrays: title, company, logo, category, location, city, jobtype,
     *               jobtypecolor, salary, ago, applied, featured, is_sample.
     */
    public static function getDesignPreviewJobs($limit = 4) {
        $limit = max(1, min(4, (int) $limit));
        $now = current_time('timestamp');
        $per_month = __('Per Month', 'wp-job-portal');
        $company = __('Brightpath Solutions', 'wp-job-portal');
        $logo = WPJOBPORTAL_PLUGIN_URL . 'includes/images/default_logo.png';
        $fixed = array(
            array(__('Senior PHP Developer', 'wp-job-portal'), __('Computer/IT', 'wp-job-portal'), __('Honolulu, Hawaii, United States', 'wp-job-portal'), __('Full-Time', 'wp-job-portal'), '#00abfa', '4,500 - 6,000 $ / ' . $per_month, 1, 3, true),
            array(__('Front-End Developer', 'wp-job-portal'), __('Web Site Development', 'wp-job-portal'), __('Chula Vista, California, United States', 'wp-job-portal'), __('Full-Time', 'wp-job-portal'), '#00abfa', '3,000 - 4,200 $ / ' . $per_month, 2, 1, false),
            array(__('UX Designer', 'wp-job-portal'), __('Design', 'wp-job-portal'), __('Yuma, Arizona, United States', 'wp-job-portal'), __('Full-Time', 'wp-job-portal'), '#00abfa', '3,800 - 5,000 $ / ' . $per_month, 3, 0, false),
            array(__('Marketing Coordinator', 'wp-job-portal'), __('Marketing', 'wp-job-portal'), __('Chula Vista, California, United States', 'wp-job-portal'), __('Part-Time', 'wp-job-portal'), '#16803c', '1,800 - 2,400 $ / ' . $per_month, 4, 2, false),
        );
        $jobs = array();
        foreach (array_slice($fixed, 0, $limit) as $job) {
            $jobs[] = array(
                'title' => $job[0],
                'company' => $company,
                'logo' => $logo,
                'category' => $job[1],
                'location' => $job[2],
                'city' => trim((string) strtok($job[2], ',')),
                'jobtype' => $job[3],
                'jobtypecolor' => $job[4],
                'salary' => $job[5],
                /* translators: %s: how long ago, e.g. 3 days */
                'ago' => sprintf(__('%s ago', 'wp-job-portal'), human_time_diff($now - $job[6] * DAY_IN_SECONDS, $now)),
                'applied' => $job[7],
                'featured' => $job[8],
                'is_sample' => true,
            );
        }
        return $jobs;
    }
}

?>
