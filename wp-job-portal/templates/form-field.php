<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * @param field 		fieldordering field object
 * @param title 		field title or name
 * @param required  	is field required
 * @param content 		field html
 * @param description 	field description
 */
if (isset($wpjobportal_field)) {
	if (!isset($wpjobportal_title)) {
		$wpjobportal_title = $wpjobportal_field->fieldtitle;
	}
	if (!isset($wpjobportal_required)) {
		$wpjobportal_required = $wpjobportal_field->required;
	}
	 if (!isset($wpjobportal_description)) {
	 	$wpjobportal_description = $wpjobportal_field->description;
	 }
} else {
    if (!isset($wpjobportal_title)) {
        $wpjobportal_title = '';
    }
    if (!isset($wpjobportal_required)) {
        $wpjobportal_required = false;
    }
    if (!isset($wpjobportal_description)) {
        $wpjobportal_description = '';
    }
}
$wpjobportal_visibleclass = "";
if (isset($wpjobportal_field->visibleparams) && $wpjobportal_field->visibleparams != ''){
    // Finding 45: start shown when the saved parent value already meets the condition.
    // js-form-custm-flds-wrp stays either way: the show/hide script finds the field by it.
    $wpjobportal_starts_shown = isset(wpjobportal::$_wpjpcustomfield) && is_object(wpjobportal::$_wpjpcustomfield) && wpjobportal::$_wpjpcustomfield->visibleFieldStartsShown($wpjobportal_field);
    $wpjobportal_visibleclass = $wpjobportal_starts_shown ? " js-form-custm-flds-wrp" : " visible js-form-custm-flds-wrp";
}
$wpjobportal_field_key = isset($wpjobportal_field->field) ? sanitize_key($wpjobportal_field->field) : '';
$wpjobportal_field_uid = wp_unique_id('wpjp-field-' . ($wpjobportal_field_key ? $wpjobportal_field_key . '-' : ''));
$wpjobportal_label_id = $wpjobportal_field_uid . '-label';
$wpjobportal_description_id = !empty($wpjobportal_description) ? $wpjobportal_field_uid . '-help' : '';
$wpjobportal_content = WPJOBPORTALformfield::prepareAccessibleContent(
    $wpjobportal_content,
    $wpjobportal_label_id,
    $wpjobportal_description_id,
    1 == $wpjobportal_required
);
$wpjobportal_control_id = WPJOBPORTALformfield::getFirstControlId($wpjobportal_content);
?>
<?php // 2.9.3 (job form board 10c): the field key as a class and data attribute, so a design can lay rows out by field. ?>
<div class="wjportal-form-row wpjp-ds-field<?php echo $wpjobportal_field_key !== '' ? ' wjportal-form-row-' . esc_attr($wpjobportal_field_key) : ''; ?> <?php echo esc_attr($wpjobportal_visibleclass);?>"<?php echo $wpjobportal_field_key !== '' ? ' data-wpjp-field="' . esc_attr($wpjobportal_field_key) . '"' : ''; ?><?php echo (isset($wpjobportal_field->isuserfield) && (int) $wpjobportal_field->isuserfield === 1) ? ' data-wpjp-userfield="' . esc_attr(isset($wpjobportal_field->userfieldtype) ? $wpjobportal_field->userfieldtype : '') . '"' : ''; ?>>
    <?php if ('' !== $wpjobportal_control_id) : ?>
    <label class="wjportal-form-title wpjp-ds-label" id="<?php echo esc_attr($wpjobportal_label_id); ?>" for="<?php echo esc_attr($wpjobportal_control_id); ?>">
    <?php else : ?>
    <span class="wjportal-form-title wpjp-ds-label" id="<?php echo esc_attr($wpjobportal_label_id); ?>">
    <?php endif; ?>

        <?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_title)); ?>
        
        <?php if($wpjobportal_required == 1 && WPJOBPORTALrequest::getVar('wpjobportalme') != "jobsearch"): ?>
	        	<span class="wpjp-ds-required" aria-hidden="true">*</span>
            <span class="wpjp-ds-visually-hidden"><?php echo esc_html__('Required', 'wp-job-portal'); ?></span>
    	<?php endif; ?>

    <?php if ('' !== $wpjobportal_control_id) : ?></label><?php else : ?></span><?php endif; ?>
    <div class="wjportal-form-value" role="group" aria-labelledby="<?php echo esc_attr($wpjobportal_label_id); ?>">

           <?php
            /*
            if( (is_admin() && current_user_can( 'manage_options' )) && isset($wpjobportal_field->field) && ($wpjobportal_field->field == 'description' || $wpjobportal_field->field == 'skills')  ){
               echo '<a href="#" id="zywrap-open-modal-button" class="button" title="' . esc_attr__('AI Content Generation', 'wp-job-portal') . '">
                     <span class="dashicons dashicons-testimonial"></span>
                     ' . esc_html__('AI Content Generation', 'wp-job-portal') . '
                     </a>';
            wp_enqueue_script('media-upload');
            wp_enqueue_script('thickbox');
            wp_enqueue_style('thickbox');
            echo wp_kses(WPJOBPORTALformfield::hidden('wpjobportal_content_generation_fieldfor', $wpjobportal_field->fieldfor),WPJOBPORTAL_ALLOWED_TAGS);

            }
            */
        ?>
        <?php echo wp_kses($wpjobportal_content, WPJOBPORTAL_ALLOWED_TAGS); ?>

        <?php if(!empty($wpjobportal_description)): ?>
	        	<div class="wjportal-form-help-txt wpjp-ds-help" id="<?php echo esc_attr($wpjobportal_description_id); ?>"><?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_description)); ?></div>
        <?php endif; ?>

    </div>
</div>
