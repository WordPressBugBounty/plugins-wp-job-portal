<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * 2.9.3 Standard form layout (board 10c Standard): numbered section cards that follow the admin's Field Ordering
 * (a new card where the kind of field changes) and a sticky bar at the bottom (required count, Cancel, Save).
 * Same parameters as templates/eleg-form-layout.php, so a form can hand both the same data.
 * Rows come from templates/form-field.php.
 *
 * @param array  $wpjobportal_formfields  rows as given to templates/form-field (field object + content)
 * @param array  $wpjobportal_ef_kinds    field key => card kind; other fields stay in the card they land in
 * @param array  $wpjobportal_ef_titles   card kind => title (translated)
 * @param array  $wpjobportal_ef_icons    optional card kind => SVG paths, shown in the circle when the form has one card
 * @param bool   $wpjobportal_ef_number_one  number the card even when the form has one card (board 11 Standard)
 * @param string $wpjobportal_ef_first    kind of the first card when the first field has no kind
 * @param string $wpjobportal_ef_rows_html  optional ready-made rows (forms that do not use Field Ordering)
 * @param string $wpjobportal_ef_last_html  printed at the end of the last card (captcha, Terms and Conditions)
 * @param string $wpjobportal_ef_save       Save / Cancel buttons (already escaped)
 * @param string $wpjobportal_ef_note       note printed above the bar (already escaped)
 * @param array  $wpjobportal_ef_pre_cards  cards (kind + html) printed before the Field Ordering cards
 * @param array  $wpjobportal_ef_strings    extra strings for the form script
 */
$wpjobportal_sf_kinds = isset($wpjobportal_ef_kinds) ? $wpjobportal_ef_kinds : array();
$wpjobportal_sf_first = isset($wpjobportal_ef_first) ? $wpjobportal_ef_first : 'basics';
$wpjobportal_sf_titles = isset($wpjobportal_ef_titles) ? $wpjobportal_ef_titles : array();
$wpjobportal_sf_cards = array();
if (!empty($wpjobportal_ef_rows_html)) {
    $wpjobportal_sf_cards[] = array('kind' => $wpjobportal_sf_first, 'html' => $wpjobportal_ef_rows_html);
} elseif (!empty($wpjobportal_formfields)) {
    foreach ($wpjobportal_formfields as $wpjobportal_sf_row) {
        $wpjobportal_sf_key = isset($wpjobportal_sf_row['wpjobportal_field']->field) ? $wpjobportal_sf_row['wpjobportal_field']->field : '';
        $wpjobportal_sf_kind = isset($wpjobportal_sf_kinds[$wpjobportal_sf_key]) ? $wpjobportal_sf_kinds[$wpjobportal_sf_key] : '';
        $wpjobportal_sf_last = count($wpjobportal_sf_cards) - 1;
        if ($wpjobportal_sf_last < 0 || ($wpjobportal_sf_kind !== '' && $wpjobportal_sf_kind !== $wpjobportal_sf_cards[$wpjobportal_sf_last]['kind'])) {
            $wpjobportal_sf_cards[] = array('kind' => $wpjobportal_sf_kind !== '' ? $wpjobportal_sf_kind : $wpjobportal_sf_first, 'html' => '', 'keys' => array());
            $wpjobportal_sf_last = count($wpjobportal_sf_cards) - 1;
        }
        if ($wpjobportal_sf_kind !== '') { // built-in fields of this card (key => label), for $wpjobportal_ef_title_fn
            $wpjobportal_sf_lbl = isset($wpjobportal_sf_row['wpjobportal_title']) ? $wpjobportal_sf_row['wpjobportal_title'] : (isset($wpjobportal_sf_row['wpjobportal_field']->fieldtitle) ? $wpjobportal_sf_row['wpjobportal_field']->fieldtitle : '');
            $wpjobportal_sf_cards[$wpjobportal_sf_last]['keys'][$wpjobportal_sf_key] = wpjobportal::wpjobportal_getVariableValue($wpjobportal_sf_lbl);
        }
        ob_start();
        WPJOBPORTALincluder::getTemplate('templates/form-field', $wpjobportal_sf_row);
        $wpjobportal_sf_cards[$wpjobportal_sf_last]['html'] .= ob_get_clean();
    }
}
if (!empty($wpjobportal_ef_pre_cards) && is_array($wpjobportal_ef_pre_cards)) {
    $wpjobportal_sf_cards = array_merge($wpjobportal_ef_pre_cards, $wpjobportal_sf_cards);
}
if (!empty($wpjobportal_ef_last_html) && !empty($wpjobportal_sf_cards)) {
    $wpjobportal_sf_cards[count($wpjobportal_sf_cards) - 1]['html'] .= $wpjobportal_ef_last_html;
}
$wpjobportal_sf_numbered = count($wpjobportal_sf_cards) > 1 || !empty($wpjobportal_ef_number_one); // one card needs no number unless asked
?>
<div class="wjportal-jfs-layout">
    <?php foreach ($wpjobportal_sf_cards as $wpjobportal_sf_i => $wpjobportal_sf_card) { ?>
        <section class="wjportal-jf-card wjportal-jfs-card wjportal-jf-kind-<?php echo esc_attr($wpjobportal_sf_card['kind']); ?>" id="wjportal-jf-sec-<?php echo esc_attr($wpjobportal_sf_i); ?>" aria-labelledby="wjportal-jf-sec-<?php echo esc_attr($wpjobportal_sf_i); ?>-title">
            <div class="wjportal-jfs-head">
                <?php if ($wpjobportal_sf_numbered) { ?><span class="wjportal-jfs-num" aria-hidden="true"><?php echo esc_html(number_format_i18n($wpjobportal_sf_i + 1)); ?></span><?php } elseif (!empty($wpjobportal_ef_icons[$wpjobportal_sf_card['kind']])) { ?><span class="wjportal-jfs-num is-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><?php echo $wpjobportal_ef_icons[$wpjobportal_sf_card['kind']]; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG paths from the caller ?></svg></span><?php } ?>
                <h2 class="wjportal-jfs-title" id="wjportal-jf-sec-<?php echo esc_attr($wpjobportal_sf_i); ?>-title"><?php echo esc_html((!empty($wpjobportal_ef_title_fn) && is_callable($wpjobportal_ef_title_fn)) ? call_user_func($wpjobportal_ef_title_fn, $wpjobportal_sf_card['kind'], isset($wpjobportal_sf_card['keys']) ? $wpjobportal_sf_card['keys'] : array()) : (isset($wpjobportal_sf_titles[$wpjobportal_sf_card['kind']]) ? $wpjobportal_sf_titles[$wpjobportal_sf_card['kind']] : '')); ?></h2>
            </div>
            <div class="wjportal-jf-fields"><?php echo $wpjobportal_sf_card['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- rows built by templates/form-field.php (escaped there) ?></div>
        </section>
    <?php } ?>
    <?php if (!empty($wpjobportal_ef_note)) { echo $wpjobportal_ef_note; } // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the caller ?>
    <div class="wjportal-jfs-bar">
        <div class="wjportal-jf-req" aria-live="polite"></div>
        <div class="wjportal-jfs-actions"><?php echo $wpjobportal_ef_save; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the caller ?></div>
    </div>
</div>
<?php
// The shared form helpers (wpjobportal-jobform.js run in Standard mode: required count, days from today, option rows).
wp_enqueue_script('wpjobportal-jobform', WPJOBPORTAL_PLUGIN_URL . 'includes/js/wpjobportal-jobform.js', array('jquery'), wpjobportal_asset_version('includes/js/wpjobportal-jobform.js'), true);
wp_localize_script('wpjobportal-jobform', 'wpjobportalJobForm', array_merge(isset($wpjobportal_ef_strings) && is_array($wpjobportal_ef_strings) ? $wpjobportal_ef_strings : array(), array(
    'reqAll' => __('Required fields: all %s filled', 'wp-job-portal'),
    'reqSome' => __('Required fields: %1$s of %2$s filled', 'wp-job-portal'),
    'missing' => __('Missing:', 'wp-job-portal'),
    'sectionsDone' => __('%1$s of %2$s sections done', 'wp-job-portal'),
    'words' => __('%s words', 'wp-job-portal'),
    'oneWord' => __('%s word', 'wp-job-portal'),
)));
