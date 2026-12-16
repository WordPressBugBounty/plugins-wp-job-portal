<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALjobSearchModel {

    function getSearchJobs_Widget($title, $wpjobportal_showtitle, $wpjobportal_fieldtitle, $wpjobportal_category, $wpjobportal_jobtype, $wpjobportal_jobstatus, $wpjobportal_salaryrange, $shift, $duration, $wpjobportal_startpublishing, $wpjobportal_stoppublishing, $wpjobportal_company, $wpjobportal_address, $columnperrow, $wpjobportal_layout = 'vertical', $wpjobportal_show_adv_button = true, $use_icons_for_buttons = false, $wpjobportal_field_custom_class = '',$wpjobportal_show_labels = 1,$wpjobportal_show_placeholders = 0) {
        // new variables
        //$wpjobportal_layout = 'vertical', $wpjobportal_show_adv_button = false, $use_icons_for_buttons = false, $custom_css_classes = '', $wpjobportal_field_custom_class = ''

        // Count how many fields are enabled
        $wpjobportal_enabled_fields = array_filter([
            $wpjobportal_fieldtitle,
            $wpjobportal_category,
            $wpjobportal_jobtype,
            $wpjobportal_company,
            $wpjobportal_address
        ]);

        $wpjobportal_count = 0;
        foreach ($wpjobportal_enabled_fields as $wpjobportal_enabled) {
            if ($wpjobportal_enabled) {
                $wpjobportal_count++;
            }
        }
        $wpjobportal_visible_field_count = $wpjobportal_count;
        // to handle button widths ( mainly for horizental style and advnce search diasble case for less then four fields)
        $button_wrap_class = '';
        // Set widths
        if ($wpjobportal_layout === 'vertical') {
            $wpjobportal_field_width = '100';
            $button_style = '100';
        } else {
            if ($wpjobportal_visible_field_count > 3) {
                $columns = max(1, (int) $columnperrow); // a shortcode attribute: 0 or a non-number stopped the page
                $wpjobportal_field_width = round(100 / $columns, 2);
                $button_style = $wpjobportal_field_width;
            } else {
                $button_style = $wpjobportal_show_adv_button ? 25 : 15;
                $button_wrap_class = $wpjobportal_show_adv_button ? '' : 'wpjobportal-search-btn-full-width';// to handle button widths ( mainly for horizental style and advnce search diasble case for less then four fields)
                $wpjobportal_field_columns = max(1, (int) $columnperrow); // avoid divide-by-zero (0 or a non-number)
                $wpjobportal_field_width = round((100 - $button_style) / $wpjobportal_field_columns, 2);
            }
        }
        // 2.9.4 (12 Dec): Horizontal with up to three fields is a search bar in one row: the fields
        // share the width and the buttons take the room their text needs (style.css,
        // wjportal-form-one-row), so no fixed widths are printed. Before, the fields took
        // (75% / Columns per Row) each - with the default 1 column every field sat on a line of its
        // own - and the fixed 25% split two buttons too narrow and put "Search Job" on two lines.
        // Columns per Row still lays out four or more fields.
        $wpjobportal_rendered_fields = 0;
        foreach (array($wpjobportal_fieldtitle, $wpjobportal_category, $wpjobportal_jobtype, $wpjobportal_jobstatus, $duration, $wpjobportal_company, $wpjobportal_address) as $wpjobportal_shown) {
            if ($wpjobportal_shown == 1) {
                $wpjobportal_rendered_fields++;
            }
        }
        $wpjobportal_one_row = ($wpjobportal_layout === 'horizontal' && $wpjobportal_visible_field_count <= 3 && $wpjobportal_rendered_fields <= 3);
        if ($wpjobportal_one_row) {
            $wpjobportal_field_width = '';
            $button_style = '';
        }
        if(!function_exists('wpjobportal_renderCurrentFieldJP')){
            // Defined the same way in getAISearchJobs_Widget(); keep the two alike.
            function wpjobportal_renderCurrentFieldJP($title_str, $wpjobportal_field_html, $wpjobportal_field_width) {
                // 2.9.4 (12 Dec): no width in a one-row form, and no empty label box when labels are
                // off - it still took its margin and gap, so the fields sat lower than the buttons.
                $wpjobportal_width_attr = ($wpjobportal_field_width !== '') ? ' style="width:' . esc_attr($wpjobportal_field_width) . '%;"' : '';
                $current_html = '<div class="wjportal-form-row "' . $wpjobportal_width_attr . '>';
                if ($title_str !== '') {
                    $current_html .= '
                    <div class="wjportal-form-tit">' . esc_html($title_str) . '</div>';
                }
                $current_html .= '
                    <div class="wjportal-form-val">' . wp_kses($wpjobportal_field_html, WPJOBPORTAL_ALLOWED_TAGS) . '</div>
                </div>';
                return $current_html;
            }
        }


        $wpjobportal_layout_class = $wpjobportal_layout == 'horizontal' ? 'wjportal-form-horizontal' : 'wjportal-form-vertical';
        if ($wpjobportal_one_row) {
            $wpjobportal_layout_class .= ' wjportal-form-one-row';
        }

        $wpjobportal_html = '<div id="wpjobportal_mod_wrapper" class="wjportal-search-mod wjportal-form-mod ' . esc_attr($wpjobportal_layout_class) . '">';

        // if ($wpjobportal_showtitle == 1 && $title != '') {
        //     $wpjobportal_html .= '<div id="wpjobportal-mod-heading" class="wjportal-mod-heading">' . esc_html($title) . '</div>';
        // }

        $wpjobportal_html .= '<form class="job_form wjportal-form" id="job_form" method="post" action="' . esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageidForWidgets()))) . '">';


        if ($wpjobportal_fieldtitle == 1) {
            $title = '';
            $placeholder = '';
            if($wpjobportal_show_labels == 1){
                $title = esc_html(__('Job Title', 'wp-job-portal'));
            }
            if($wpjobportal_show_placeholders == 1){
                $placeholder = esc_html(__('Job Title', 'wp-job-portal'));
            }
            $wpjobportal_value = WPJOBPORTALformfield::text('jobtitle', '', array('class' => 'inputbox'.' '.$wpjobportal_field_custom_class, 'placeholder' => $placeholder));
            $wpjobportal_html .= wpjobportal_renderCurrentFieldJP($title, $wpjobportal_value, $wpjobportal_field_width);
        }

        if ($wpjobportal_category == 1) {
            $title = '';
            $placeholder = '';
            if($wpjobportal_show_labels == 1){
                $title = esc_html(__('Job Category', 'wp-job-portal'));
            }
            // 2.9.4 (12 Dec): a list always starts with its empty "Select ..." choice. With placeholders off
            // (the [wpjobportal_searchjob] shortcode's default) it had none, so the browser chose the first
            // entry and every search was also limited to the first category, type, status and company.
            $placeholder = esc_html(__('Select Job Category', 'wp-job-portal'));
            $wpjobportal_value = WPJOBPORTALformfield::select('category[]', WPJOBPORTALincluder::getJSModel('category')->getCategoriesForCombo(), isset(wpjobportal::$_data['filter']['category']) ? wpjobportal::$_data['filter']['category'] : '', $placeholder, array('class' => 'inputbox'.' '.$wpjobportal_field_custom_class));
            $wpjobportal_html .= wpjobportal_renderCurrentFieldJP($title, $wpjobportal_value, $wpjobportal_field_width);
        }

        if ($wpjobportal_jobtype == 1) {
            $title = '';
            $placeholder = '';
            if($wpjobportal_show_labels == 1){
                $title = esc_html(__('Job Type', 'wp-job-portal'));
            }
            $placeholder = esc_html(__('Select Job Type', 'wp-job-portal')); // 2.9.4: always, as for Job Category
            $wpjobportal_value = WPJOBPORTALformfield::select('jobtype[]', WPJOBPORTALincluder::getJSModel('jobtype')->getJobTypeForCombo(), isset(wpjobportal::$_data['filter']['jobtype']) ? wpjobportal::$_data['filter']['jobtype'] : '', $placeholder, array('class' => 'inputbox'.' '.$wpjobportal_field_custom_class));
            $wpjobportal_html .= wpjobportal_renderCurrentFieldJP($title, $wpjobportal_value, $wpjobportal_field_width);
        }

        if ($wpjobportal_jobstatus == 1) {
            $title = '';
            $placeholder = '';
            if($wpjobportal_show_labels == 1){
                $title = esc_html(__('Job Status', 'wp-job-portal'));
            }
            $placeholder = esc_html(__('Select Job Status', 'wp-job-portal')); // 2.9.4: always, as for Job Category
            $wpjobportal_value = WPJOBPORTALformfield::select('jobstatus[]', WPJOBPORTALincluder::getJSModel('jobstatus')->getJobStatusForCombo(true), isset(wpjobportal::$_data['filter']['jobstatus']) ? wpjobportal::$_data['filter']['jobstatus'] : '', $placeholder, array('class' => 'inputbox'.' '.$wpjobportal_field_custom_class));
            $wpjobportal_html .= wpjobportal_renderCurrentFieldJP($title, $wpjobportal_value, $wpjobportal_field_width);
        }

        if ($duration == 1) {
            $title = '';
            $placeholder = '';
            if($wpjobportal_show_labels == 1){
                $title = esc_html(__('Duration', 'wp-job-portal'));
            }
            if($wpjobportal_show_placeholders == 1){
                $placeholder = esc_html(__('Duration', 'wp-job-portal'));
            }
            $wpjobportal_value = WPJOBPORTALformfield::text('duration', isset(wpjobportal::$_data['filter']['duration']) ? wpjobportal::$_data['filter']['duration'] : '', array('class' => 'inputbox'.' '.$wpjobportal_field_custom_class, 'placeholder' => $placeholder));
            $wpjobportal_html .= wpjobportal_renderCurrentFieldJP($title, $wpjobportal_value, $wpjobportal_field_width);
        }

        if ($wpjobportal_company == 1) {
            $title = '';
            $placeholder = '';
            if($wpjobportal_show_labels == 1){
                $title = esc_html(__('Company', 'wp-job-portal'));
            }
            $placeholder = esc_html(__('Select Company', 'wp-job-portal')); // 2.9.4: always, as for Job Category
            $wpjobportal_value = WPJOBPORTALformfield::select('company[]', WPJOBPORTALincluder::getJSModel('company')->getCompaniesForCombo(), isset(wpjobportal::$_data['filter']['company']) ? wpjobportal::$_data['filter']['company'] : '', $placeholder, array('class' => 'inputbox'.' '.$wpjobportal_field_custom_class));
            $wpjobportal_html .= wpjobportal_renderCurrentFieldJP($title, $wpjobportal_value, $wpjobportal_field_width);
        }

        if ($wpjobportal_address == 1) {
            $title = '';
            $placeholder = '';
            if($wpjobportal_show_labels == 1){
                $title = esc_html(__('City', 'wp-job-portal'));
            }
            if($wpjobportal_show_placeholders == 1){
                $placeholder = esc_html(__('City', 'wp-job-portal'));
            }
            $wpjobportal_value = WPJOBPORTALformfield::text('city', isset(wpjobportal::$_data['filter']['city']) ? wpjobportal::$_data['filter']['city'] : '', array('class' => 'inputbox wpjobportal-job-search-widget-city-field', 'placeholder' => $placeholder));
            $wpjobportal_html .= wpjobportal_renderCurrentFieldJP($title, $wpjobportal_value, $wpjobportal_field_width);
        }


        if ($wpjobportal_salaryrange == 1) {
            // $title = esc_html(__('Salary Range', 'wp-job-portal'));
            // $wpjobportal_value  = WPJOBPORTALformfield::select('currencyid', WPJOBPORTALincluder::getJSModel('currency')->getCurrencyForCombo(), isset(wpjobportal::$_data[0]['filter']->currencyid) ? wpjobportal::$_data[0]['filter']->currencyid : '', esc_html(__('Select','wp-job-portal')) . ' ' . esc_html(__('Currency', 'wp-job-portal')), array('class' => 'inputbox sal'.' '.$wpjobportal_field_custom_class));
            // $wpjobportal_value .= WPJOBPORTALformfield::select('salaryrangestart', WPJOBPORTALincluder::getJSModel('salaryrange')->getJobStartSalaryRangeForCombo(), isset(wpjobportal::$_data[0]['filter']->salaryrange) ? wpjobportal::$_data[0]['filter']->salaryrange : '', esc_html(__('Select','wp-job-portal')) .' '. esc_html(__('Salary Range','wp-job-portal')) .' '. esc_html(__('Start', 'wp-job-portal')), array('class' => 'inputbox sal'.' '.$wpjobportal_field_custom_class));
            // $wpjobportal_value .= WPJOBPORTALformfield::select('salaryrangeend', WPJOBPORTALincluder::getJSModel('salaryrange')->getJobEndSalaryRangeForCombo(), isset(wpjobportal::$_data[0]['filter']->salaryrange) ? wpjobportal::$_data[0]['filter']->salaryrange : '', esc_html(__('Select','wp-job-portal')) .' '. esc_html(__('Salary Range','wp-job-portal')) .' '. esc_html(__('End', 'wp-job-portal')), array('class' => 'inputbox sal'.' '.$wpjobportal_field_custom_class));
            // $wpjobportal_value .= WPJOBPORTALformfield::select('salaryrangetype', WPJOBPORTALincluder::getJSModel('salaryrangetype')->getSalaryRangeTypesForCombo(), isset(wpjobportal::$_data[0]['filter']->salaryrangetype) ? wpjobportal::$_data[0]['filter']->salaryrangetype : '', esc_html(__('Select','wp-job-portal')) .' '. esc_html(__('Salary Range Type', 'wp-job-portal')), array('class' => 'inputbox sal'.' '.$wpjobportal_field_custom_class));
            // $wpjobportal_html .= wpjobportal_renderCurrentFieldJP($title, $wpjobportal_value, $wpjobportal_field_width);
        }

        if ($wpjobportal_startpublishing == 1) {
            // $title = esc_html(__('Start Publishing', 'wp-job-portal'));
            // $wpjobportal_value = WPJOBPORTALformfield::date('startpublishing', isset(wpjobportal::$_data['filter']['startpublishing']) ? wpjobportal::$_data['filter']['startpublishing'] : '', array('class' => 'inputbox'.' '.$wpjobportal_field_custom_class));
            // $wpjobportal_html .= wpjobportal_renderCurrentFieldJP($title, $wpjobportal_value, $wpjobportal_field_width);
        }

        if ($wpjobportal_stoppublishing == 1) {
            // $title = esc_html(__('Stop Publishing', 'wp-job-portal'));
            // $wpjobportal_value = WPJOBPORTALformfield::date('stoppublishing', isset(wpjobportal::$_data['filter']['stoppublishing']) ? wpjobportal::$_data['filter']['stoppublishing'] : '', array('class' => 'inputbox'.' '.$wpjobportal_field_custom_class));
            // $wpjobportal_html .= wpjobportal_renderCurrentFieldJP($title, $wpjobportal_value, $wpjobportal_field_width);
        }

        // Buttons
        $wpjobportal_search_label = $use_icons_for_buttons ? ' <i class="fa fa-search"></i> ' : esc_html(__('Search Job', 'wp-job-portal'));
        $adv_label = $use_icons_for_buttons ? ' <i class="fa fa-cogs"></i> ' : esc_html(__('Advanced Search', 'wp-job-portal'));

        $wpjobportal_btn_width_attr = ($button_style !== '') ? ' style="width:' . esc_attr($button_style) . '%;"' : ''; // 2.9.4: none in a one-row form
        $wpjobportal_html .= '<div class="wjportal-form-btn-row '.esc_attr($button_wrap_class).' "' . $wpjobportal_btn_width_attr . '> ';
                if($wpjobportal_show_labels == 1){
                    $wpjobportal_html .='    <div class="wjportal-form-tit">&nbsp;</div>';
                }
        $wpjobportal_html .='
                        <button type="submit" class="wjportal-filter-search-btn">
                            ' . $wpjobportal_search_label . '
                        </button>
            ' . ( ($wpjobportal_show_adv_button) ? '<a class="anchor wjportal-form-btn wjportal-form-adv-srch-btn" href="' . esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobsearch', 'wpjobportallt'=>'jobsearch', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageidForWidgets()))) . '">' . $adv_label . '</a>' : '') . '
        </div>';

        $wpjobportal_html .= '
            <input type="hidden" id="issearchform" name="issearchform" value="1"/>
            <input type="hidden" id="WPJOBPORTAL_form_search" name="WPJOBPORTAL_form_search" value="WPJOBPORTAL_SEARCH"/>
            <input type="hidden" id="wpjobportallay" name="wpjobportallay" value="jobs"/>
        </form>
        </div>';

        wp_register_script( 'wpjobportal-inline-handle', '', array(), WPJOBPORTAL_VERSION, false );
        wp_enqueue_script( 'wpjobportal-inline-handle' );
        $wpjobportal_inline_js_script = '
            function getTokenInputWidget() {
                var cityArray = "' . esc_url_raw(admin_url("admin.php?page=wpjobportal_city&action=wpjobportaltask&task=getaddressdatabycityname")) . '";
                jQuery(".wpjobportal-job-search-widget-city-field").tokenInput(cityArray, {
                    theme: "wpjobportal",
                    preventDuplicates: true,
                    hintText: "' . esc_html(__('Type In A Search Term', 'wp-job-portal')) . '",
                    noResultsText: "' . esc_html(__('No Results', 'wp-job-portal')) . '",
                    searchingText: "' . esc_html(__('Searching', 'wp-job-portal')) . '"
                });
            }
            jQuery(document).ready(function(){
                getTokenInputWidget();
            });
        ';
        wp_add_inline_script( 'wpjobportal-inline-handle', $wpjobportal_inline_js_script );

        return $wpjobportal_html;
    }

    function getAISearchJobs_Widget($title, $wpjobportal_showtitle, $wpjobportal_layout = 'vertical', $wpjobportal_show_adv_button = true, $use_icons_for_buttons = false, $wpjobportal_field_custom_class = '',$wpjobportal_show_labels = 1,$wpjobportal_show_placeholders = 0, $wpjobportal_label_value = '', $placeholder_value = '') {
        // to handle button widths ( mainly for horizental style and advnce search diasble case for less then four fields)
        $button_wrap_class = '';
        // Set widths
        if ($wpjobportal_layout === 'vertical') {
            $wpjobportal_field_width = '100';
            $button_style = '100';
        } else {
            $button_style = $wpjobportal_show_adv_button ? 25 : 15;
            $button_wrap_class = $wpjobportal_show_adv_button ? '' : 'wpjobportal-search-btn-full-width';// to handle button widths ( mainly for horizental style and advnce search diasble case for less then four fields)
            $wpjobportal_field_width = round((100 - $button_style) , 2);
        }
        // 2.9.4 (12 Dec): one field, so Horizontal is a one-row search bar (see getSearchJobs_Widget()).
        $wpjobportal_one_row = ($wpjobportal_layout === 'horizontal');
        if ($wpjobportal_one_row) {
            $wpjobportal_field_width = '';
            $button_style = '';
        }
        if(!function_exists('wpjobportal_renderCurrentFieldJP')){
            // Defined the same way in getSearchJobs_Widget(); keep the two alike.
            function wpjobportal_renderCurrentFieldJP($title_str, $wpjobportal_field_html, $wpjobportal_field_width) {
                // 2.9.4 (12 Dec): no width in a one-row form, and no empty label box when labels are
                // off - it still took its margin and gap, so the fields sat lower than the buttons.
                $wpjobportal_width_attr = ($wpjobportal_field_width !== '') ? ' style="width:' . esc_attr($wpjobportal_field_width) . '%;"' : '';
                $current_html = '<div class="wjportal-form-row "' . $wpjobportal_width_attr . '>';
                if ($title_str !== '') {
                    $current_html .= '
                    <div class="wjportal-form-tit">' . esc_html($title_str) . '</div>';
                }
                $current_html .= '
                    <div class="wjportal-form-val">' . wp_kses($wpjobportal_field_html, WPJOBPORTAL_ALLOWED_TAGS) . '</div>
                </div>';
                return $current_html;
            }
        }


        $wpjobportal_layout_class = $wpjobportal_layout == 'horizontal' ? 'wjportal-form-horizontal' : 'wjportal-form-vertical';
        if ($wpjobportal_one_row) {
            $wpjobportal_layout_class .= ' wjportal-form-one-row';
        }

        $wpjobportal_html = '<div id="wpjobportal_mod_wrapper" class="wjportal-search-mod wjportal-form-mod ' . esc_attr($wpjobportal_layout_class) . '">';

        $wpjobportal_html .= '<form class="job_form wjportal-form" id="job_form" method="post" action="' . esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageidForWidgets()))) . '">';


        if (1 == 1) {
            $title = '';
            $placeholder = '';
            if($wpjobportal_show_labels == 1){
                //$title = esc_html(__('AI Search Job', 'wp-job-portal'));
                $title = esc_html($wpjobportal_label_value);
            }
            if($wpjobportal_show_placeholders == 1){
                $placeholder = esc_html($placeholder_value);
            }
            $wpjobportal_value = WPJOBPORTALformfield::text('aijobsearcch', '', array('class' => 'inputbox'.' '.$wpjobportal_field_custom_class, 'placeholder' => $placeholder));
            $wpjobportal_html .= wpjobportal_renderCurrentFieldJP($title, $wpjobportal_value, $wpjobportal_field_width);
        }

        // Buttons
        $wpjobportal_search_label = $use_icons_for_buttons ? ' <i class="fa fa-search"></i> ' : esc_html(__('Search Job', 'wp-job-portal'));
        $adv_label = $use_icons_for_buttons ? ' <i class="fa fa-cogs"></i> ' : esc_html(__('Advanced Search', 'wp-job-portal'));

        $wpjobportal_btn_width_attr = ($button_style !== '') ? ' style="width:' . esc_attr($button_style) . '%;"' : ''; // 2.9.4: none in a one-row form
        $wpjobportal_html .= '<div class="wjportal-form-btn-row '.esc_attr($button_wrap_class).' "' . $wpjobportal_btn_width_attr . '> ';
                if($wpjobportal_show_labels == 1){
                    $wpjobportal_html .='    <div class="wjportal-form-tit">&nbsp;</div>';
                }
        $wpjobportal_html .='
                    <button type="submit" class="wjportal-filter-search-btn">
                        ' . $wpjobportal_search_label . '
                    </button>
            ' . ( ($wpjobportal_show_adv_button) ? '<a class="anchor wjportal-form-btn wjportal-form-adv-srch-btn" href="' . esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobsearch', 'wpjobportallt'=>'jobsearch', 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageidForWidgets()))) . '">' . $adv_label . '</a>' : '') . '
        </div>';

        $wpjobportal_html .= '
            <input type="hidden" id="issearchform" name="issearchform" value="1"/>
            <input type="hidden" id="WPJOBPORTAL_form_search" name="WPJOBPORTAL_form_search" value="WPJOBPORTAL_SEARCH"/>
            <input type="hidden" id="wpjobportallay" name="wpjobportallay" value="jobs"/>
        </form>
        </div>';

        wp_register_script( 'wpjobportal-inline-handle', '', array(), WPJOBPORTAL_VERSION, false );
        wp_enqueue_script( 'wpjobportal-inline-handle' );
        $wpjobportal_inline_js_script = '
            function getTokenInputWidget() {
                var cityArray = "' . esc_url_raw(admin_url("admin.php?page=wpjobportal_city&action=wpjobportaltask&task=getaddressdatabycityname")) . '";
                jQuery(".wpjobportal-job-search-widget-city-field").tokenInput(cityArray, {
                    theme: "wpjobportal",
                    preventDuplicates: true,
                    hintText: "' . esc_html(__('Type In A Search Term', 'wp-job-portal')) . '",
                    noResultsText: "' . esc_html(__('No Results', 'wp-job-portal')) . '",
                    searchingText: "' . esc_html(__('Searching', 'wp-job-portal')) . '"
                });
            }
            jQuery(document).ready(function(){
                getTokenInputWidget();
            });
        ';
        wp_add_inline_script( 'wpjobportal-inline-handle', $wpjobportal_inline_js_script );

        return $wpjobportal_html;
    }


    function getJobSearchOptions() {
        wpjobportal::$_data[2] = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldsOrderingforSearch(2);
    }

    /**
     * Keep the search the visitor has just run, under a name of their choosing.
     *
     * What is stored is the array the search form produced - the same one the
     * search cookie carries - and nothing is translated on the way in. That is
     * deliberate: replaying it hands that array straight back to
     * setSearchVariableForJob(), so a saved search runs the ordinary job query.
     * The alternative, rebuilding a WHERE clause field by field, is how the
     * resume side does it, and it is why a filter on a column the resume table
     * does not have survived there for years.
     *
     * @return int A WPJOBPORTAL_* result constant.
     */
    function storeJobSearch() {
        $wpjobportal_uid = WPJOBPORTALincluder::getObjectClass('user')->uid();
        if (!is_numeric($wpjobportal_uid) || $wpjobportal_uid == 0) {
            return WPJOBPORTAL_SAVE_ERROR;
        }

        $wpjobportal_name = trim((string) WPJOBPORTALrequest::getVar('searchname', 'post'));
        if ($wpjobportal_name === '') {
            return WPJOBPORTAL_SAVE_ERROR;
        }
        // The column is varchar(50). Trimming here means a long name is stored
        // as the visitor will see it, rather than however the database decides
        // to truncate it.
        $wpjobportal_name = wpjobportalphplib::wpJP_substr($wpjobportal_name, 0, 50);

        $wpjobportal_criteria = $this->getCurrentJobSearchCriteria();
        if (empty($wpjobportal_criteria)) {
            // Nothing was actually searched for. Saving "everything" is not a
            // search, and it would replay as an empty form.
            return WPJOBPORTAL_SAVE_ERROR;
        }

        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('jobsearch');
        $wpjobportal_data = array(
            'id' => '',
            'uid' => $wpjobportal_uid,
            'searchname' => $wpjobportal_name,
            'searchparams' => wp_json_encode($wpjobportal_criteria),
            'params' => '',
            'created' => gmdate('Y-m-d H:i:s'),
            'status' => 1,
        );

        if (!$wpjobportal_row->bind($wpjobportal_data)) {
            return WPJOBPORTAL_SAVE_ERROR;
        }
        if (!$wpjobportal_row->check()) {
            return WPJOBPORTAL_SAVE_ERROR;
        }
        if (!$wpjobportal_row->store()) {
            return WPJOBPORTAL_SAVE_ERROR;
        }

        wpjobportal::$_data['searchname'] = $wpjobportal_name;
        wpjobportal::$_data['id'] = $wpjobportal_row->id;

        return WPJOBPORTAL_SAVED;
    }

    /**
     * Is there a search here worth keeping?
     *
     * Deliberately the same test storeJobSearch() applies, so the button is
     * offered exactly when pressing it would work. Asking the question two
     * different ways is how a form comes to exist that always fails.
     *
     * @return bool
     */
    function hasSavableJobSearch() {
        return !empty($this->getCurrentJobSearchCriteria());
    }

    /**
     * 2.9.3 (owner, 7 Dec 2026): true only when this request ran a job search (criteria in memory, not the cookie), so the
     * results page can say "Search Results" while a plain Newest Jobs visit keeps its own name.
     *
     * @return bool
     */
    function isJobSearchInRequest() {
        $wpjobportal_source = (isset(wpjobportal::$_search['jobs']) && is_array(wpjobportal::$_search['jobs'])) ? wpjobportal::$_search['jobs'] : array();
        return !empty($this->cleanJobSearchCriteria($wpjobportal_source));
    }

    /**
     * The search that produced the page the visitor is looking at.
     *
     * Two sources, because neither one covers both moments this is needed:
     *
     *  - On the request that runs the search, the criteria are in
     *    wpjobportal::$_search['jobs'] but the cookie has only just been sent
     *    in the response, so $_COOKIE is still empty. This is when the Save
     *    Search button has to decide whether to appear.
     *  - On the request that saves it, the save form is posted on its own -
     *    the search form is not resubmitted - so $_search['jobs'] is empty and
     *    the cookie, set a moment ago, is the record of what was searched.
     *
     * Preferring the request in memory over the cookie also means a saved
     * search being replayed reports its own criteria rather than whatever was
     * searched for before it.
     *
     * @return array Empty when no job search is in effect.
     */
    private function getCurrentJobSearchCriteria() {
        $wpjobportal_source = array();
        if (isset(wpjobportal::$_search['jobs']) && is_array(wpjobportal::$_search['jobs'])) {
            $wpjobportal_source = wpjobportal::$_search['jobs'];
        }
        $wpjobportal_criteria = $this->cleanJobSearchCriteria($wpjobportal_source);
        // Judged after cleaning: the request may carry only form defaults (the
        // salary period) while the search the visitor ran is in the cookie.
        if (empty($wpjobportal_criteria)) {
            $wpjobportal_criteria = $this->cleanJobSearchCriteria((array) $this->getJobSearchCookie());
        }
        return $wpjobportal_criteria;
    }

    /**
     * Drop the empties, so an untouched form does not count as criteria and
     * so what is stored stays small and readable. Sorting goes too: it is how
     * the results are arranged, not what was searched for, and keeping it
     * would pin a saved search to one ordering forever.
     *
     * @param array $wpjobportal_source
     * @return array
     */
    private function cleanJobSearchCriteria($wpjobportal_source) {
        $wpjobportal_criteria = array();
        foreach ($wpjobportal_source as $wpjobportal_key => $wpjobportal_value) {
            if (in_array($wpjobportal_key, array('search_from_jobs', 'sorton', 'sortby', 'backlink_pagenum'), true)) {
                continue;
            }
            if (is_array($wpjobportal_value)) {
                $wpjobportal_value = array_values(array_filter($wpjobportal_value, array($this, 'isRealSearchValue')));
            }
            if (!$this->isRealSearchValue($wpjobportal_value)) {
                continue;
            }
            $wpjobportal_criteria[$wpjobportal_key] = $wpjobportal_value;
        }

        // The form always posts a salary period (per month by default), but the
        // job query only filters by it together with a salary type. On its own
        // it is not something the visitor searched for: kept, an untouched form
        // saved as a search for every job, and its alert mailed every new job.
        if (empty($wpjobportal_criteria['salarytype'])) {
            unset($wpjobportal_criteria['salaryduration']);
        }

        return $wpjobportal_criteria;
    }

    /**
     * Did the visitor actually put something in this field?
     *
     * @param mixed $wpjobportal_value
     * @return bool
     */
    private function isRealSearchValue($wpjobportal_value) {
        if (is_array($wpjobportal_value)) {
            return !empty($wpjobportal_value);
        }

        return $wpjobportal_value !== '' && $wpjobportal_value !== null;
    }

    /**
     * The search cookie, when it is carrying a job search.
     *
     * @return array
     */
    private function getJobSearchCookie() {
        if (!WPJOBPORTALrequest::hasCookie('jsjp_jobportal_search_data')) {
            return array();
        }

        $wpjobportal_raw = WPJOBPORTALrequest::cookie('jsjp_jobportal_search_data');
        $wpjobportal_decoded = json_decode(wpjobportalphplib::wpJP_safe_decoding($wpjobportal_raw), true);

        if (!is_array($wpjobportal_decoded)) {
            return array();
        }
        if (!isset($wpjobportal_decoded['search_from_jobs']) || $wpjobportal_decoded['search_from_jobs'] != 1) {
            // The cookie is carrying somebody else's search - a resume search,
            // say - and storing that under a job search name would replay as
            // nothing at all.
            return array();
        }

        return $wpjobportal_decoded;
    }

    /**
     * A saved search, ready to be handed back to the job search.
     *
     * @param int $wpjobportal_searchid The saved search.
     * @param int $wpjobportal_uid      Who is asking. A saved search is private
     *                                  to the person who saved it.
     * @return array Empty when it does not exist or is not theirs.
     */
    function getSavedJobSearchData($wpjobportal_searchid, $wpjobportal_uid) {
        if (!is_numeric($wpjobportal_searchid) || !is_numeric($wpjobportal_uid) || $wpjobportal_uid == 0) {
            return array();
        }

        $wpjobportal_query = "SELECT searchparams FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobsearches`
                              WHERE id = " . (int) ($wpjobportal_searchid) . " AND uid = " . (int) ($wpjobportal_uid);
        $wpjobportal_params = wpjobportaldb::get_var($wpjobportal_query);

        if ($wpjobportal_params === null || $wpjobportal_params === '') {
            return array();
        }

        $wpjobportal_decoded = json_decode($wpjobportal_params, true);
        if (!is_array($wpjobportal_decoded)) {
            return array();
        }

        // Put back the marker the search pipeline uses to tell a job search from
        // any other, which getCurrentJobSearchCriteria() strips on the way in.
        $wpjobportal_decoded['search_from_jobs'] = 1;

        return $wpjobportal_decoded;
    }

    /**
     * The searches this job seeker has kept.
     *
     * @param int      $wpjobportal_uid    Owner.
     * @param int|null $wpjobportal_cpcall 1 for the control panel summary, which
     *                                     shows a handful and no pager.
     * @return array|bool|void
     */
    function getMyJobSearchesbyUid($wpjobportal_uid, $wpjobportal_cpcall = null) {
        if (!is_numeric($wpjobportal_uid) || $wpjobportal_uid == 0) {
            return false;
        }

        $wpjobportal_query = "SELECT COUNT(id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobsearches`
                              WHERE uid = " . (int) ($wpjobportal_uid);
        $wpjobportal_total = wpjobportaldb::get_var($wpjobportal_query);

        $wpjobportal_query = "SELECT search.* FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobsearches` AS search
                              WHERE search.uid = " . (int) ($wpjobportal_uid) . " ORDER BY search.created DESC ";

        if ($wpjobportal_cpcall == 1) {
            $wpjobportal_query .= " LIMIT 5 ";
            return wpjobportaldb::get_results($wpjobportal_query);
        }

        wpjobportal::$_data['total'] = $wpjobportal_total;
        wpjobportal::$_data[1] = WPJOBPORTALpagination::getPagination($wpjobportal_total);

        $wpjobportal_query .= " LIMIT " . WPJOBPORTALpagination::$_offset . ", " . WPJOBPORTALpagination::$_limit;
        wpjobportal::$_data[0] = wpjobportaldb::get_results($wpjobportal_query);

        return;
    }

    /**
     * Forget a saved search.
     *
     * @param int $wpjobportal_searchid The saved search.
     * @param int $wpjobportal_uid      Owner, checked before anything is removed.
     * @return int A WPJOBPORTAL_* result constant.
     */
    /** W-9: the alert made from this saved search, or 0. */
    function getSearchAlertId($wpjobportal_searchid, $wpjobportal_uid) {
        $wpjobportal_db = wpjobportal::$_db;
        return (int) $wpjobportal_db->get_var($wpjobportal_db->prepare(
            "SELECT id FROM `" . $wpjobportal_db->prefix . "wj_portal_jobalertsetting` WHERE serverstatus = 'saved_search' AND serverid = %d AND uid = %d",
            $wpjobportal_searchid, $wpjobportal_uid
        ));
    }

    /**
     * W-9: "Email me new matches" on a saved search: a job alert built from its
     * criteria, or that alert removed again.
     *
     * @return bool
     */
    function setSearchAlert($wpjobportal_searchid, $wpjobportal_uid, $wpjobportal_on) {
        $wpjobportal_db = wpjobportal::$_db;
        $wpjobportal_search = $wpjobportal_db->get_row($wpjobportal_db->prepare(
            "SELECT id, searchname, searchparams FROM `" . $wpjobportal_db->prefix . "wj_portal_jobsearches` WHERE id = %d AND uid = %d",
            $wpjobportal_searchid, $wpjobportal_uid
        ));
        if (!in_array('jobalert', (array) wpjobportal::$_active_addons, true)) {
            return false;
        }
        $wpjobportal_alert = $this->getSearchAlertId($wpjobportal_searchid, $wpjobportal_uid);
        if (!$wpjobportal_on) {
            return !$wpjobportal_alert || WPJOBPORTALincluder::getJSModel('jobalert')->unSubscribeJobAlert($wpjobportal_alert) === WPJOBPORTAL_DELETED;
        }
        if (!$wpjobportal_search) {
            return false;
        }
        if ($wpjobportal_alert) {
            return true;
        }
        $wpjobportal_email = $wpjobportal_db->get_var($wpjobportal_db->prepare("SELECT emailaddress FROM `" . $wpjobportal_db->prefix . "wj_portal_users` WHERE id = %d", $wpjobportal_uid));
        if (!$wpjobportal_email) {
            return false;
        }
        $wpjobportal_criteria = json_decode((string) $wpjobportal_search->searchparams, true);
        $wpjobportal_criteria = is_array($wpjobportal_criteria) ? $wpjobportal_criteria : array();
        $wpjobportal_first = function ($wpjobportal_key) use ($wpjobportal_criteria) {
            $wpjobportal_value = isset($wpjobportal_criteria[$wpjobportal_key]) ? $wpjobportal_criteria[$wpjobportal_key] : 0;
            return absint(is_array($wpjobportal_value) ? reset($wpjobportal_value) : $wpjobportal_value);
        };
        $wpjobportal_words = trim((isset($wpjobportal_criteria['jobtitle']) ? (string) $wpjobportal_criteria['jobtitle'] : '') . ' ' . (isset($wpjobportal_criteria['metakeywords']) && !is_array($wpjobportal_criteria['metakeywords']) ? (string) $wpjobportal_criteria['metakeywords'] : ''));
        $wpjobportal_types = WPJOBPORTALincluder::getJSModel('jobalert')->getAlertTypeForCombo();
        $wpjobportal_now = date_i18n('Y-m-d H:i:s');
        $wpjobportal_done = $wpjobportal_db->insert($wpjobportal_db->prefix . 'wj_portal_jobalertsetting', array(
            'uid' => (int) $wpjobportal_uid, 'categoryid' => $wpjobportal_first('category'), 'subcategoryid' => 0,
            'name' => substr((string) $wpjobportal_search->searchname, 0, 255), 'contactemail' => $wpjobportal_email,
            'country' => '', 'sendtime' => $wpjobportal_now, 'status' => 1, 'created' => $wpjobportal_now, 'price' => 0, 'userpackageid' => 0,
            'keywords' => substr($wpjobportal_words, 0, 255), 'company' => $wpjobportal_first('company'), 'jobtype' => $wpjobportal_first('jobtype'),
            'workplace_type' => $wpjobportal_first('workplace_type'), 'is_urgent' => empty($wpjobportal_criteria['is_urgent']) ? 0 : 1,
            'tags' => isset($wpjobportal_criteria['tags']) && !is_array($wpjobportal_criteria['tags']) ? substr((string) $wpjobportal_criteria['tags'], 0, 255) : '',
            'alerttype' => !empty($wpjobportal_types) ? (int) reset($wpjobportal_types)->id : 1,
            'coordinatesradius' => 0, 'lastmailsend' => $wpjobportal_now, 'serverid' => (int) $wpjobportal_search->id, 'serverstatus' => 'saved_search',
        ));
        if (!$wpjobportal_done) {
            return false;
        }
        if (!empty($wpjobportal_criteria['city']) && !is_array($wpjobportal_criteria['city'])) {
            WPJOBPORTALincluder::getJSModel('jobalert')->storeMultiJobAlertCities((string) $wpjobportal_criteria['city'], $wpjobportal_db->insert_id);
        }
        return true;
    }

    function deleteJobSearch($wpjobportal_searchid, $wpjobportal_uid) {
        if (!is_numeric($wpjobportal_searchid) || !is_numeric($wpjobportal_uid) || $wpjobportal_uid == 0) {
            return WPJOBPORTAL_DELETE_ERROR;
        }

        $wpjobportal_query = "SELECT COUNT(search.id) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobsearches` AS search
                              WHERE search.id = " . (int) ($wpjobportal_searchid) . " AND search.uid = " . (int) ($wpjobportal_uid);
        if (wpjobportaldb::get_var($wpjobportal_query) == 0) {
            return WPJOBPORTAL_NOT_EXIST;
        }

        $wpjobportal_row = WPJOBPORTALincluder::getJSTable('jobsearch');
        if (!$wpjobportal_row->delete($wpjobportal_searchid)) {
            return WPJOBPORTAL_DELETE_ERROR;
        }
        $this->setSearchAlert($wpjobportal_searchid, $wpjobportal_uid, false); // W-9: no search, no emails

        return WPJOBPORTAL_DELETED;
    }

    function getMessagekey(){
        $wpjobportal_key = 'jobsearch';if(wpjobportal::$_common->wpjp_isadmin()){$wpjobportal_key = 'admin_'.$wpjobportal_key;}return $wpjobportal_key;
    }
}

?>
