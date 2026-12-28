<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
/**
 * @param company      company details - optional
 * @param inputprefix  prefix to concat with input name and id - optional
 * @param fields       company fields - optional
 */
$wpjobportal_email = '';
if (!isset($wpjobportal_company) && !wpjobportal::$_common->wpjp_isadmin()) {
	$wpjobportal_company = null;
    if(!empty($wpjobportal_userinfo) && !empty($wpjobportal_userinfo->emailaddress)){
        $wpjobportal_email = $wpjobportal_userinfo->emailaddress;
    }
    if(!empty($userinfo) && !empty($userinfo->emailaddress)){
        $wpjobportal_email = $userinfo->emailaddress;
    }

}else{
    $wpjobportal_email = '';
}
if(WPJOBPORTALincluder::getObjectClass('user')->isguest()){
    $wpjobportal_startNod = "company[";
    $wpjobportal_endnote = "]";
    $wpjobportal_sys = "company";
}else{
    $wpjobportal_startNod = "";
    $wpjobportal_endnote = "";
    $wpjobportal_sys = "";
}
if (!isset($wpjobportal_inputprefix)) {
    $wpjobportal_inputprefix = '';
}
if (!isset($wpjobportal_fields)) {
    $wpjobportal_fields = wpjobportal::$_wpjpfieldordering->getFieldsOrderingforForm(1);
}

$wpjobportal_formfields = array();

foreach($wpjobportal_fields AS $wpjobportal_field){
	$wpjobportal_content = '';
    switch ($wpjobportal_field->field){
        case 'name':
            $wpjobportal_content = WPJOBPORTALformfield::text($wpjobportal_inputprefix.$wpjobportal_startNod.'name'.$wpjobportal_endnote, isset($wpjobportal_company->name) ? $wpjobportal_company->name : null, array('data-validation' => $wpjobportal_field->validation,'placeholder' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_field->placeholder),'class' => 'inputbox wjportal-form-input-field'));
        break;
        case 'tagline':
            //if(in_array('tag', wpjobportal::$_active_addons)){
                $wpjobportal_content = WPJOBPORTALformfield::text($wpjobportal_inputprefix.$wpjobportal_startNod.'tagline'.$wpjobportal_endnote, isset($wpjobportal_company->tagline) ? $wpjobportal_company->tagline : '',array('data-validation' => $wpjobportal_field->validation,'placeholder' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_field->placeholder),'class' => 'inputbox wjportal-form-input-field'));;
            ///}
        break;
        case 'contactemail':
            $wpjobportal_content = WPJOBPORTALformfield::email($wpjobportal_inputprefix.$wpjobportal_startNod.'contactemail'.$wpjobportal_endnote,isset($wpjobportal_company->contactemail) ? $wpjobportal_company->contactemail : $wpjobportal_email,array('data-validation' => 'email'.'  '.$wpjobportal_field->validation,'placeholder' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_field->placeholder),'class' => 'inputbox wjportal-form-input-field'));
        break;
        case 'url':
            $wpjobportal_content = WPJOBPORTALformfield::text($wpjobportal_inputprefix.$wpjobportal_startNod.'url'.$wpjobportal_endnote, isset($wpjobportal_company->url) ? $wpjobportal_company->url : '',array('data-validation' => $wpjobportal_field->validation,'placeholder' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_field->placeholder),'class' => 'inputbox wjportal-form-input-field'));
        break;
        case 'description':
                $wpjobportal_content = WPJOBPORTALformfield::editor($wpjobportal_inputprefix.$wpjobportal_sys.'description', isset($wpjobportal_company->description) ? $wpjobportal_company->description : '', array('class' => 'inputbox one wjportal-form-textarea-field'));
                $wpjobportal_api_key = WPJOBPORTAL_AI_Engine::usable() ? '1' : ''; // 2.9.0: is an AI engine ready (any of the three)
                if(!empty($wpjobportal_api_key) && !WPJOBPORTALincluder::getObjectClass('user')->isguest()){
                    $wpjobportal_enable_company_copilot  = wpjobportal::$_config->getConfigurationByConfigName('enable_company_copilot');
                    if(!empty($wpjobportal_enable_company_copilot) || current_user_can('manage_options')){
                        $wpjobportal_content = WPJOBPORTALincluder::getTemplate('company/views/frontend/content-generation-company', array(
                            'wpjobportal_desc_editor' => $wpjobportal_content
                        ));
                    }
                }
        break;
        case 'city':
            $wpjobportal_content = WPJOBPORTALformfield::text($wpjobportal_inputprefix.$wpjobportal_sys.'city', '',array('data-validation' => $wpjobportal_field->validation,'placeholder' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_field->placeholder),'class'=>'wpjobportal-company-form-city-field'));
            $wpjobportal_content .= WPJOBPORTALformfield::hidden('cityforedit', isset($wpjobportal_company->multicity) ? $wpjobportal_company->multicity : '');
        break;
        case 'address1':
            $wpjobportal_content = WPJOBPORTALformfield::text($wpjobportal_inputprefix.$wpjobportal_startNod.'address1'.$wpjobportal_endnote, isset($wpjobportal_company->address1) ? $wpjobportal_company->address1 : '',array('data-validation' => $wpjobportal_field->validation,'placeholder' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_field->placeholder),'class' => 'inputbox wjportal-form-input-field'));
        break;
        case 'address2':
            $wpjobportal_content = WPJOBPORTALformfield::text($wpjobportal_inputprefix.$wpjobportal_startNod.'address2'.$wpjobportal_endnote, $wpjobportal_company ? $wpjobportal_company->address2 : '',array('data-validation' => $wpjobportal_field->validation,'placeholder' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_field->placeholder),'class' => 'inputbox wjportal-form-input-field'));
            break;
        case 'logo':
        	ob_start();
            $wpjobportal_diplay_prop = '';
            $wpjobportal_logo_name = isset($wpjobportal_company->logofilename) ? esc_html($wpjobportal_company->logofilename) : '';
            if($wpjobportal_logo_name == ''){
                $wpjobportal_diplay_prop = 'none';
            }
            ?>
            <div class="wjportal-form-upload">
                <div class="wjportal-form-upload-btn-wrp">
                    <span class="wjportal-form-upload-btn-wrp-txt" style="display: <?php echo esc_attr($wpjobportal_diplay_prop); ?>"><?php echo esc_html($wpjobportal_logo_name); ;?> </span>
                    <span class="wjportal-form-upload-btn">
                        <?php echo esc_html(__('Upload Image','wp-job-portal')); ?>
                        <input id="logo" name="logo" type="file">
                    </span>
                </div>
                <?php
                if (isset($wpjobportal_company->logofilename) && $wpjobportal_company->logofilename != "") {
                    $wpjobportal_data_directory = WPJOBPORTALincluder::getJSModel('configuration')->getConfigValue('data_directory');
                    $wpjobportal_wpdir = wp_upload_dir();
                    $wpjobportal_path = $wpjobportal_wpdir['baseurl'] . '/' . $wpjobportal_data_directory . '/data/employer/comp_' . $wpjobportal_company->id . '/logo/' . $wpjobportal_company->logofilename;
                    $wpjobportal_class = '';
                }else{
                    $wpjobportal_path = '';
                    $wpjobportal_class = 'none';
                }?>
                <div class="wjportal-form-image-wrp" style="display:<?php echo esc_attr($wpjobportal_class); ?> ;">
                    <img class="rs_photo wjportal-form-image"<?php if (!empty($wpjobportal_path)) { echo ' src="' . esc_url($wpjobportal_path) . '"'; } // 2.9.4 (audit E8): no src="" without a logo ?> id="rs_photo" alt="" />
                    <img id="wjportal-form-delete-image" src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL);?>includes/images/no.png" alt="<?php echo esc_attr(__('cross','wp-job-portal')); ?>">
                </div>
                <?php
                $wpjobportal_logoformat = wpjobportal::$_config->getConfigValue('image_file_type');
                $wpjobportal_maxsize = wpjobportal::$_config->getConfigValue('company_logofilezize');
                echo '<div class="wjportal-form-help-txt">'.esc_html($wpjobportal_logoformat).'</div>';
                echo '<div class="wjportal-form-help-txt">'.esc_html(__("Maximum","wp-job-portal")).' '.esc_html($wpjobportal_maxsize).' Kb'.'</div>';
                ?>

            </div>
            <?php
            // 2.9.3: cover image, shown as a banner at the top of the company page.
            $wpjobportal_cover_url = '';
            if (!empty($wpjobportal_company->id) && !empty($wpjobportal_company->coverfilename)) {
                $wpjobportal_cover_url = WPJOBPORTALincluder::getJSModel('company')->getCoverUrl($wpjobportal_company->id, $wpjobportal_company->coverfilename);
            }
            ?>
            <div class="wjportal-form-upload wjportal-form-cover-upload">
                <label class="wjportal-form-cover-title" id="wjportal-cover-label" for="cover"><?php echo esc_html(__('Cover Image','wp-job-portal')); ?></label>
                <div class="wjportal-form-upload-btn-wrp">
                    <span class="wjportal-form-upload-btn">
                        <?php echo esc_html(__('Upload Image','wp-job-portal')); ?>
                        <?php // wpjp-own-label: keep this field's own label/help (the logo row's label is not this field's name). ?>
                        <input id="cover" name="cover" type="file" accept="image/*" class="wpjp-own-label" aria-labelledby="wjportal-cover-label" aria-describedby="wjportal-cover-types wjportal-cover-size wjportal-cover-help wjportal-cover-error">
                    </span>
                </div>
                <div class="wjportal-form-cover-preview" style="display: <?php echo ($wpjobportal_cover_url != '') ? 'block' : 'none'; ?>;">
                    <img<?php if ($wpjobportal_cover_url != '') { echo ' src="' . esc_url($wpjobportal_cover_url) . '"'; } // no src="" without a cover (the browser would load the page again) ?> alt="<?php echo esc_attr(__('Cover Image','wp-job-portal')); ?>" />
                    <span class="wjportal-form-cover-filename" style="display: none;"></span>
                    <?php if ($wpjobportal_cover_url != '') { ?>
                        <label class="wjportal-form-cover-remove"><input type="checkbox" name="company_cover_deleted" value="1" class="wpjp-own-label" aria-labelledby="wjportal-cover-remove-label"> <span id="wjportal-cover-remove-label"><?php echo esc_html(__('Remove cover image','wp-job-portal')); ?></span></label>
                    <?php } ?>
                </div>
                <div class="wjportal-form-cover-error" id="wjportal-cover-error" role="alert"></div>
                <?php
                $wpjobportal_coverformat = wpjobportal::$_config->getConfigValue('image_file_type');
                $wpjobportal_covermaxsize = wpjobportal::$_config->getConfigValue('company_logofilezize');
                ?>
                <div class="wjportal-form-help-txt" id="wjportal-cover-types"><?php echo esc_html($wpjobportal_coverformat); ?></div>
                <div class="wjportal-form-help-txt" id="wjportal-cover-size"><?php echo esc_html(__('Maximum','wp-job-portal')).' '.esc_html($wpjobportal_covermaxsize).' Kb'; ?></div>
                <div class="wjportal-form-help-txt" id="wjportal-cover-help"><?php echo esc_html(__('Wide image, at least 1200 x 300 px. Without one, a band in the site colour is shown.','wp-job-portal')); ?></div>
            </div>
            <?php
            // 2.9.3: preview + file name when a cover is picked, with the same type/size checks as the logo
            // (shown as text under the field, not an alert). One script for the site and admin company forms.
            wp_register_script('wpjobportal-cover-preview', '', array(), WPJOBPORTAL_VERSION, true);
            wp_enqueue_script('wpjobportal-cover-preview');
            wp_add_inline_script('wpjobportal-cover-preview', "(function(){
                var maxKb = " . (int) $wpjobportal_covermaxsize . ";
                var types = " . wp_json_encode(array_values(array_filter(array_map(function ($wpjobportal_ext) { return strtolower(trim(trim($wpjobportal_ext), '.')); }, explode(',', (string) $wpjobportal_coverformat))))) . ";
                var msgType = " . wp_json_encode(__('This file type is not allowed', 'wp-job-portal')) . ";
                var msgSize = " . wp_json_encode(__('File size is greater then allowed file size', 'wp-job-portal')) . ";
                var savedSrc = new WeakMap();
                document.addEventListener('change', function (e) {
                    var input = e.target;
                    if (!input || input.id !== 'cover' || !input.files) { return; }
                    var box = input.closest('.wjportal-form-cover-upload');
                    if (!box) { return; }
                    var preview = box.querySelector('.wjportal-form-cover-preview');
                    var img = preview ? preview.querySelector('img') : null;
                    var name = box.querySelector('.wjportal-form-cover-filename');
                    var error = box.querySelector('.wjportal-form-cover-error');
                    error.textContent = '';
                    if (img && !savedSrc.has(img)) { savedSrc.set(img, img.getAttribute('src') || ''); }
                    var file = input.files[0];
                    if (!file) { return; }
                    var ext = file.name.split('.').pop().toLowerCase();
                    var problem = '';
                    if (types.length && types.indexOf(ext) === -1) { problem = msgType; }
                    else if (maxKb > 0 && file.size / 1024 > maxKb) { problem = msgSize; }
                    if (problem) {
                        input.value = '';
                        error.textContent = problem;
                        // Back to the saved cover (or nothing): the refused file will not be sent.
                        if (img) { if (savedSrc.get(img)) { img.setAttribute('src', savedSrc.get(img)); } else { img.removeAttribute('src'); } }
                        if (preview && img && !img.getAttribute('src')) { preview.style.display = 'none'; }
                        if (name) { name.textContent = ''; name.style.display = 'none'; }
                        return;
                    }
                    var reader = new FileReader();
                    reader.onload = function (ev) {
                        if (img) { img.src = ev.target.result; }
                        if (name) { name.textContent = file.name; name.style.display = 'block'; }
                        if (preview) { preview.style.display = 'block'; }
                    };
                    reader.readAsDataURL(file);
                });
            })();");
                $wpjobportal_content = ob_get_clean();
        break;
        case 'facebook_link':
            $wpjobportal_content = WPJOBPORTALformfield::text($wpjobportal_inputprefix.$wpjobportal_startNod.'facebook_link'.$wpjobportal_endnote, $wpjobportal_company ? $wpjobportal_company->facebook_link : '',array('data-validation' => $wpjobportal_field->validation,'placeholder' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_field->placeholder),'class' => 'inputbox wjportal-form-input-field'));
            break;
        case 'youtube_link':
            $wpjobportal_content = WPJOBPORTALformfield::text($wpjobportal_inputprefix.$wpjobportal_startNod.'youtube_link'.$wpjobportal_endnote, $wpjobportal_company ? $wpjobportal_company->youtube_link : '',array('data-validation' => $wpjobportal_field->validation,'placeholder' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_field->placeholder),'class' => 'inputbox wjportal-form-input-field'));
            break;
        case 'twiter_link':
            $wpjobportal_content = WPJOBPORTALformfield::text($wpjobportal_inputprefix.$wpjobportal_startNod.'twiter_link'.$wpjobportal_endnote, $wpjobportal_company ? $wpjobportal_company->twiter_link : '',array('data-validation' => $wpjobportal_field->validation,'placeholder' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_field->placeholder),'class' => 'inputbox wjportal-form-input-field'));
            break;
        case 'linkedin_link':
            $wpjobportal_content = WPJOBPORTALformfield::text($wpjobportal_inputprefix.$wpjobportal_startNod.'linkedin_link'.$wpjobportal_endnote, $wpjobportal_company ? $wpjobportal_company->linkedin_link : '',array('data-validation' => $wpjobportal_field->validation,'placeholder' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_field->placeholder),'class' => 'inputbox wjportal-form-input-field'));
            break;
        case 'termsandconditions':
            if(!isset($wpjobportal_company)){
                $wpjobportal_termsandconditions_flag = 1;
                $wpjobportal_termsandconditions_fieldtitle = $wpjobportal_field->fieldtitle;
                // $wpjobportal_content = get_the_permalink(wpjobportal::$_configuration['terms_and_conditions_page_company']);
            }
            break;
        default:
            $wpjobportal_content = wpjobportal::$_wpjpcustomfield->formCustomFields($wpjobportal_field);
    	break;
    }
    if (!empty($wpjobportal_content)) {
        $wpjobportal_formfields[] = array(
            'wpjobportal_field' => $wpjobportal_field,
            'wpjobportal_content' => $wpjobportal_content
        );
    }
}
return $wpjobportal_formfields;
