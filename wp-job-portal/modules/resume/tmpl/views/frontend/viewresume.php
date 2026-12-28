<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * @param wp job portal     job object - optional---
 * WP job portal Object's for calling Resume
 * Resume Section wise over Classes
*/
$wpjobportal_extra_featured_class = '';
if( !empty(wpjobportal::$_data[0]) && !empty(wpjobportal::$_data[0]['personal_section']) ){
    $wpjobportal_resume_object = wpjobportal::$_data[0]['personal_section'];
    $wpjobportal_dateformat    = wpjobportal::$_configuration['date_format'];
    $wpjobportal_curdate       = date_i18n('Y-m-d');
    $wpjobportal_featuredexpiry = date_i18n('Y-m-d', strtotime((string) $wpjobportal_resume_object->endfeatureddate));

    if ($wpjobportal_resume_object->isfeaturedresume == 1 && $wpjobportal_featuredexpiry >= $wpjobportal_curdate) {
        $wpjobportal_extra_featured_class = 'wjportal-view-page-featured-flag';
    }
}

    // 2.9.3: Elegant View Resume layout (header card + two columns); see the right wrapper below.
    $wpjobportal_resume_two_col = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && WPJOBPORTALrequest::getVar('wpjobportallt') != 'printresume';
    $wpjobportal_html = '<div class="wjportal-resume-detail-wrapper '.esc_attr($wpjobportal_extra_featured_class).($wpjobportal_resume_two_col ? ' wjportal-resume-elegant-layout' : '').'">';
    $wpjobportal_isowner = (WPJOBPORTALincluder::getObjectClass('user')->uid() == wpjobportal::$_data[0]['personal_section']->uid) ? 1 : 0;
    $wpjobportal_html .= '<div class="wjportal-resume-detail-left-wrapper">';
    $wpjobportal_html .= $wpjobportal_resumeviewlayout->getResumeLeftSection($wpjobportal_isowner, 1);
    $wpjobportal_html .= '</div>';
    /*
     * 2.9.3: Elegant (mockup board 6) shows Work Experience, Education and Skills in a main column and
     * Personal Information, Addresses and Languages in a side column. Each section box also gets a
     * class with its name (both designs). The print page keeps one column.
     */
    $wpjobportal_side_html = '';
    $wpjobportal_add_section = function ($wpjobportal_key, $wpjobportal_inner) use (&$wpjobportal_html, &$wpjobportal_side_html, $wpjobportal_resume_two_col) {
        $wpjobportal_box = '<div class="wjportal-resume-section-records-wrap wjportal-resume-sec-' . $wpjobportal_key . '" >' . $wpjobportal_inner . '</div>';
        if ($wpjobportal_resume_two_col && in_array($wpjobportal_key, array('personal', 'address', 'language'), true)) {
            $wpjobportal_side_html .= $wpjobportal_box;
        } else {
            $wpjobportal_html .= $wpjobportal_box;
        }
    };
    $wpjobportal_rv_wrap_at = strlen($wpjobportal_html); // 2.9.4: where the wrapper starts (see "no main column" below)
    $wpjobportal_html .= '<div class="wjportal-resume-right-wrapper' . ($wpjobportal_resume_two_col ? ' wjportal-resume-two-col' : '') . '">';
    if ($wpjobportal_resume_two_col) {
        $wpjobportal_html .= '<div class="wjportal-resume-main-col">';
    }
    $wpjobportal_rv_main_at = strlen($wpjobportal_html);
    $wpjobportal_personal_section_title = wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles']['section_personal']);
    // 2.9.3 Elegant (board 6, owner): the side box is called "Details" (the name is already in the top card).
    if ($wpjobportal_resume_two_col) {
        $wpjobportal_personal_section_title = __('Details', 'wp-job-portal');
    }
    $wpjobportal_add_section('personal', '<div class="wjportal-resume-section-title">'. esc_html($wpjobportal_personal_section_title) . '</div>' . $wpjobportal_resumeviewlayout->getPersonalSection(0, 1));
    $wpjobportal_resumeviewlayout->wpjp_row_field = '';

    $wpjobportal_show_section_that_have_value = wpjobportal::$_config->getConfigValue('show_only_section_that_have_value');

    $wpjobportal_resume_section_ordering = WPJOBPORTALincluder::getJSModel('fieldordering')->getResumeSections();
    foreach ($wpjobportal_resume_section_ordering as $wpjobportal_resume_section) {
        // to show resume section according to ordering in field ordering
        // also changed the fixed titles to section titles from field ordering.
        switch ($wpjobportal_resume_section->field) {
            case 'section_education':
                $wpjobportal_showflag = 1;
                if ($wpjobportal_show_section_that_have_value == 1 && empty(wpjobportal::$_data[0]['institute_section'][0])){
                    $wpjobportal_showflag = 0;
                }
                if (isset(wpjobportal::$_data[2][3]['section_education']) && $wpjobportal_showflag == 1) {
                    // Handling Advance Resume Builder's Addons
                    $wpjobportal_education_section_title = wpjobportal::wpjobportal_getVariableValue($wpjobportal_resume_section->fieldtitle);
                    $wpjobportal_section_html = apply_filters('wpjobportal_addons_view_resume_by_section',false,'getEducationSection',$wpjobportal_education_section_title);
                    if($wpjobportal_section_html != ''){
                        $wpjobportal_add_section('education', $wpjobportal_section_html);
                    }
                }
            break;
            case 'section_employer':
                $wpjobportal_showflag = 1;
                if ($wpjobportal_show_section_that_have_value == 1 && empty(wpjobportal::$_data[0]['employer_section'][0])){
                    $wpjobportal_showflag = 0;
                }
                if (isset(wpjobportal::$_data[2][4]['section_employer']) && $wpjobportal_showflag == 1) {
                    // Employer Section Resume
                    $wpjobportal_section_html = $wpjobportal_resumeviewlayout->getEmployerSection(0, 0, 1);
                    if($wpjobportal_section_html != ''){
                        $wpjobportal_add_section('employer', $wpjobportal_section_html);
                    }
                }

            break;
            case 'section_address':
                $wpjobportal_showflag = 1;
                if ($wpjobportal_show_section_that_have_value == 1 && empty(wpjobportal::$_data[0]['address_section'][0])){
                    $wpjobportal_showflag = 0;
                }
                if (isset(wpjobportal::$_data[2][2]['section_address']) && $wpjobportal_showflag == 1) {
                    // Address Section Resume
                    $wpjobportal_section_html = $wpjobportal_resumeviewlayout->getAddressesSection(0, 0, 1);
                    // 2.9.3 Elegant (board 6, owner): "Contact & Address" - the email (where it may be shown) above the addresses.
                    if ($wpjobportal_resume_two_col && $wpjobportal_section_html != '') {
                        $wpjobportal_rv_contact = '';
                        if (wpjobportal::$wpjobportal_data['resumecontactdetail'] == true && isset(wpjobportal::$_data[2][1]['email_address'])
                            && is_email(wpjobportal::$_data[0]['personal_section']->email_address)) {
                            $wpjobportal_rv_mail = wpjobportal::$_data[0]['personal_section']->email_address;
                            $wpjobportal_rv_contact = '<a class="wjportal-resume-contact-email" href="' . esc_url('mailto:' . $wpjobportal_rv_mail) . '">' . esc_html($wpjobportal_rv_mail) . '</a>';
                        }
                        // 2.9.4 review: a callback, so "$0" or "\\1" in an e-mail address (allowed by is_email) is not read as a back-reference.
                        $wpjobportal_rv_head = '<div class="wjportal-resume-section-title">' . esc_html(__('Contact & Address', 'wp-job-portal')) . '</div>' . $wpjobportal_rv_contact;
                        $wpjobportal_section_html = preg_replace_callback('/<div class="wjportal-resume-section-title">.*?<\/div>/s', function () use ($wpjobportal_rv_head) { return $wpjobportal_rv_head; }, $wpjobportal_section_html, 1);
                    }
                    if($wpjobportal_section_html != ''){
                        $wpjobportal_add_section('address', $wpjobportal_section_html);
                    }
                }
            break;
            case 'section_skills':
                $wpjobportal_showflag = 1;
                if ($wpjobportal_show_section_that_have_value == 1 && empty(wpjobportal::$_data[0]['personal_section']->skills)){
                    $wpjobportal_showflag = 0;
                }
                if (isset(wpjobportal::$_data[2][5]['section_skills']) && $wpjobportal_showflag == 1) {
                    // Handling Advance Resume Builder's Addons
                    $wpjobportal_skills_section_title = wpjobportal::wpjobportal_getVariableValue($wpjobportal_resume_section->fieldtitle);
                    $wpjobportal_section_html = apply_filters('wpjobportal_addons_view_resume_by_section',false,'getSkillSection',$wpjobportal_skills_section_title);
                    if($wpjobportal_section_html != ''){
                        // 2.9.3: Elegant shows the skills as chips (the list is comma separated).
                        if ($wpjobportal_resume_two_col) {
                            $wpjobportal_section_html = preg_replace_callback('#<div class="resume-section-data">(.*?)</div>#s', function ($wpjobportal_m) {
                                $wpjobportal_items = array_filter(array_map('trim', explode(',', wp_strip_all_tags(html_entity_decode($wpjobportal_m[1], ENT_QUOTES, 'UTF-8')))), 'strlen');
                                if (count($wpjobportal_items) < 2) {
                                    return $wpjobportal_m[0];
                                }
                                $wpjobportal_chips = '';
                                foreach ($wpjobportal_items as $wpjobportal_item) {
                                    $wpjobportal_chips .= '<span class="wjportal-skill-chip">' . esc_html($wpjobportal_item) . '</span>';
                                }
                                return '<div class="resume-section-data wjportal-skill-chips">' . $wpjobportal_chips . '</div>';
                            }, $wpjobportal_section_html, 1);
                        }
                        $wpjobportal_add_section('skills', $wpjobportal_section_html);
                    }
                }
            break;
            case 'section_language':
                $wpjobportal_showflag = 1;
                if ($wpjobportal_show_section_that_have_value == 1 && empty(wpjobportal::$_data[0]['language_section'][0])){
                    $wpjobportal_showflag = 0;
                }
                if (isset(wpjobportal::$_data[2][8]['section_language']) && $wpjobportal_showflag == 1) {
                    $wpjobportal_language_section_title = wpjobportal::wpjobportal_getVariableValue(wpjobportal::$wpjobportal_data['fieldtitles']['section_language']);
                    $wpjobportal_section_html = apply_filters('wpjobportal_addons_view_resume_by_section',false,'getLanguageSection',$wpjobportal_language_section_title);
                    if($wpjobportal_section_html != ''){
                        $wpjobportal_add_section('language', $wpjobportal_section_html);
                    }
                }
            break;
            default:
                $wpjobportal_showflag = 0;
                if (isset(wpjobportal::$_data[0]['personal_section']) && wpjobportal::$_data[0]['personal_section']->quick_apply == 1 ){// to handle quick apply case
                    break;
                }
                if (isset(wpjobportal::$_data[0]['personal_section']) && wpjobportal::$_data[0]['personal_section']->params !='[]' ){// to handle empty section to some extent
                    $wpjobportal_showflag = 1;
                }
                if ($wpjobportal_showflag == 1) {
                    // Handling Advance Resume Builder's Addons
                    if($wpjobportal_resume_section->section > 8){ // to make sure this code only executes for custom resume sections.
                        $wpjobportal_resume_section->fieldtitle = wpjobportal::wpjobportal_getVariableValue($wpjobportal_resume_section->fieldtitle);
                        $wpjobportal_section_html = apply_filters('wpjobportal_addons_view_resume_by_section_custom',false,'getCustomSection',$wpjobportal_resume_section);
                        // 2.9.6: a custom section with nothing to show (switched off, or no fields) printed an empty box;
                        // in Elegant that box also held the main column open, so the Details box did not take the full width.
                        if (is_string($wpjobportal_section_html) && trim($wpjobportal_section_html) !== '') {
                            $wpjobportal_add_section('custom', $wpjobportal_section_html);
                        }
                    }
                }
            break;

        }
    }

    $wpjobportal_rv_tags_done = false; // 2.9.4: set when Elegant printed the tags in the main column
    // 2.9.3: close the Elegant main column and add the side column.
    if ($wpjobportal_resume_two_col) {
        // 2.9.4 Elegant (owner A, 11 Dec 2026): Tags is the last card of the main column, under Skills (it was printed
        // after the whole two-column layout, full width with the old look).
        // 2.9.6: added before the "no main column" check, so a resume whose only main-column card is Tags keeps that card
        // (it fell back to the old look under a full-width Details box).
        if (isset(wpjobportal::$wpjobportal_data['fieldtitles']['tags']) && isset(wpjobportal::$_data[0]['personal_section']) && trim((string) wpjobportal::$_data[0]['personal_section']->viewtags) !== '') {
            $wpjobportal_rv_tags = apply_filters('wpjobportal_addons_makeanchor_for_tags', false, wpjobportal::$_data[0]['personal_section']->viewtags);
            if (is_string($wpjobportal_rv_tags) && trim($wpjobportal_rv_tags) !== '') {
                $wpjobportal_html .= $wpjobportal_rv_tags;
                $wpjobportal_rv_tags_done = true;
            }
        }
        if (strlen($wpjobportal_html) == $wpjobportal_rv_main_at && $wpjobportal_side_html != '') {
            // 2.9.4 Elegant: nothing went into the main column (a quick apply) -> no empty column; the side box takes the full width.
            $wpjobportal_html = substr($wpjobportal_html, 0, $wpjobportal_rv_wrap_at) . '<div class="wjportal-resume-right-wrapper wjportal-resume-two-col wjportal-resume-no-main">';
        } else {
            $wpjobportal_html .= '</div>';
        }
        if ($wpjobportal_side_html != '') {
            $wpjobportal_html .= '<div class="wjportal-resume-side-col">' . $wpjobportal_side_html . '</div>';
        }
    }
    // closing new structure right wrapper div
    $wpjobportal_html .= '</div>';
    /*
     * And the two-column wrapper this opened, which was never closed.
     *
     * The browser closed it at the end of the page instead, so everything
     * printed after this template - the resume tags, the per-listing payment
     * block, and the application workflow an add-on contributes through
     * wpjobportal_resume_detail_extensions - became a further column of the
     * same flex row. The resume's own right-hand column was squeezed to zero
     * width and its text painted underneath the panel beside it.
     */
    $wpjobportal_html .= '</div>';
    // getting Data over resume class and Show
    echo wp_kses($wpjobportal_html, wpjobportal_svg_allowed_tags(WPJOBPORTAL_ALLOWED_TAGS)); // §12.162: + the plugin's safe SVG list (address pin)

    //new change
    if(empty($wpjobportal_rv_tags_done) && isset(wpjobportal::$wpjobportal_data['fieldtitles']['tags'])){
        if (isset(wpjobportal::$_data[0]) && isset(wpjobportal::$_data[0]['personal_section'])) {
            $wpjobportal_viewtags = wpjobportal::$_data[0]['personal_section']->viewtags;
        } else {
            $wpjobportal_viewtags = '';
        }
        $wpjobportal_viewtags = apply_filters('wpjobportal_addons_makeanchor_for_tags',false,$wpjobportal_viewtags);
        echo wp_kses($wpjobportal_viewtags,WPJOBPORTAL_ALLOWED_TAGS);
    }
?>
