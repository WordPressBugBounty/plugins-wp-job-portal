<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * 2.9.3 Elegant form layout (same look as the job form, board 10c): cards that follow the admin's Field Ordering,
 * a section bar when there is more than one card, and a side card (preview, required count, Save / Cancel, note).
 * Used by the employer forms that are not the job form. Rows come from templates/form-field.php.
 *
 * @param array  $wpjobportal_formfields  rows as given to templates/form-field (field object + content)
 * @param array  $wpjobportal_ef_kinds    field key => card kind; other fields stay in the card they land in
 * @param array  $wpjobportal_ef_titles   card kind => title (translated)
 * @param array  $wpjobportal_ef_icons    card kind => SVG paths
 * @param string $wpjobportal_ef_first    kind of the first card when the first field has no kind
 * @param string $wpjobportal_ef_rows_html  optional ready-made rows (forms that do not use Field Ordering)
 * @param string $wpjobportal_ef_last_html  printed at the end of the last card (Terms and Conditions)
 * @param string $wpjobportal_ef_preview    side preview body (already escaped)
 * @param string $wpjobportal_ef_save       Save / Cancel buttons (already escaped)
 * @param string $wpjobportal_ef_note       note under the side card (already escaped)
 * @param array  $wpjobportal_ef_pre_cards  cards (kind + html) printed before the Field Ordering cards
 * @param array  $wpjobportal_ef_strings    extra strings for the form script (e.g. the job preview)
 * @param string $wpjobportal_ef_side_title small title at the top of the side card (search forms; plain text)
 * @param string $wpjobportal_ef_side_help  help line under that title (plain text)
 */
$wpjobportal_ef_kinds = isset($wpjobportal_ef_kinds) ? $wpjobportal_ef_kinds : array();
$wpjobportal_ef_first = isset($wpjobportal_ef_first) ? $wpjobportal_ef_first : 'basics';
$wpjobportal_ef_cards = array();
if (!empty($wpjobportal_ef_rows_html)) {
    $wpjobportal_ef_cards[] = array('kind' => $wpjobportal_ef_first, 'html' => $wpjobportal_ef_rows_html);
} elseif (!empty($wpjobportal_formfields)) {
    foreach ($wpjobportal_formfields as $wpjobportal_ef_row) {
        $wpjobportal_ef_key = isset($wpjobportal_ef_row['wpjobportal_field']->field) ? $wpjobportal_ef_row['wpjobportal_field']->field : '';
        $wpjobportal_ef_kind = isset($wpjobportal_ef_kinds[$wpjobportal_ef_key]) ? $wpjobportal_ef_kinds[$wpjobportal_ef_key] : '';
        $wpjobportal_ef_last = count($wpjobportal_ef_cards) - 1;
        if ($wpjobportal_ef_last < 0 || ($wpjobportal_ef_kind !== '' && $wpjobportal_ef_kind !== $wpjobportal_ef_cards[$wpjobportal_ef_last]['kind'])) {
            $wpjobportal_ef_cards[] = array('kind' => $wpjobportal_ef_kind !== '' ? $wpjobportal_ef_kind : $wpjobportal_ef_first, 'html' => '', 'keys' => array());
            $wpjobportal_ef_last = count($wpjobportal_ef_cards) - 1;
        }
        if ($wpjobportal_ef_kind !== '') { // built-in fields of this card (key => label), for $wpjobportal_ef_title_fn (same as std-form-layout)
            $wpjobportal_ef_lbl = isset($wpjobportal_ef_row['wpjobportal_title']) ? $wpjobportal_ef_row['wpjobportal_title'] : (isset($wpjobportal_ef_row['wpjobportal_field']->fieldtitle) ? $wpjobportal_ef_row['wpjobportal_field']->fieldtitle : '');
            $wpjobportal_ef_cards[$wpjobportal_ef_last]['keys'][$wpjobportal_ef_key] = wpjobportal::wpjobportal_getVariableValue($wpjobportal_ef_lbl);
        }
        ob_start();
        WPJOBPORTALincluder::getTemplate('templates/form-field', $wpjobportal_ef_row);
        $wpjobportal_ef_cards[$wpjobportal_ef_last]['html'] .= ob_get_clean();
    }
}
// Ready-made cards placed before the rest (e.g. the visitor's company block on Visitor Add Job).
if (!empty($wpjobportal_ef_pre_cards) && is_array($wpjobportal_ef_pre_cards)) {
    $wpjobportal_ef_cards = array_merge($wpjobportal_ef_pre_cards, $wpjobportal_ef_cards);
}
if (!empty($wpjobportal_ef_last_html) && !empty($wpjobportal_ef_cards)) {
    $wpjobportal_ef_cards[count($wpjobportal_ef_cards) - 1]['html'] .= $wpjobportal_ef_last_html;
}
// 2.9.4 (11 Dec 2026): optional $wpjobportal_ef_title_fn($kind, $keys) names a card from its fields (as std-form-layout does),
// e.g. Visitor Add Job with a split Field Ordering. Without it: the title of the kind, as before.
$wpjobportal_ef_tfn = (isset($wpjobportal_ef_title_fn) && is_callable($wpjobportal_ef_title_fn)) ? $wpjobportal_ef_title_fn : null;
$wpjobportal_ef_title = function ($wpjobportal_card) use ($wpjobportal_ef_titles, $wpjobportal_ef_tfn) {
    $wpjobportal_kind = is_array($wpjobportal_card) ? $wpjobportal_card['kind'] : $wpjobportal_card;
    if (is_array($wpjobportal_card) && $wpjobportal_ef_tfn) {
        return (string) call_user_func($wpjobportal_ef_tfn, $wpjobportal_kind, isset($wpjobportal_card['keys']) ? $wpjobportal_card['keys'] : array());
    }
    return isset($wpjobportal_ef_titles[$wpjobportal_kind]) ? $wpjobportal_ef_titles[$wpjobportal_kind] : '';
};
$wpjobportal_ef_icon = function ($wpjobportal_kind) use ($wpjobportal_ef_icons) {
    return isset($wpjobportal_ef_icons[$wpjobportal_kind]) ? $wpjobportal_ef_icons[$wpjobportal_kind] : '<circle cx="12" cy="12" r="9"></circle>';
};
?>
<div class="wjportal-jf-layout">
    <div class="wjportal-jf-main">
        <?php if (count($wpjobportal_ef_cards) > 1) { ?>
            <nav class="wjportal-jf-nav" aria-label="<?php echo esc_attr__('Form sections', 'wp-job-portal'); ?>">
                <div class="wjportal-jf-pills">
                    <?php foreach ($wpjobportal_ef_cards as $wpjobportal_ef_i => $wpjobportal_ef_card) { ?>
                        <a class="wjportal-jf-pill" href="#wjportal-jf-sec-<?php echo esc_attr($wpjobportal_ef_i); ?>" data-wpjp-sec="<?php echo esc_attr($wpjobportal_ef_i); ?>"><span class="wjportal-jf-pill-mark" aria-hidden="true"></span><?php echo esc_html($wpjobportal_ef_title($wpjobportal_ef_card)); ?></a>
                    <?php } ?>
                </div>
                <div class="wjportal-jf-progress"><div class="wjportal-jf-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="<?php echo esc_attr(count($wpjobportal_ef_cards)); ?>" aria-valuenow="0"><div class="wjportal-jf-progress-bar"></div></div><span class="wjportal-jf-progress-txt" aria-live="polite"></span></div>
            </nav>
        <?php } ?>
        <?php foreach ($wpjobportal_ef_cards as $wpjobportal_ef_i => $wpjobportal_ef_card) { ?>
            <section class="wjportal-jf-card wjportal-jf-kind-<?php echo esc_attr($wpjobportal_ef_card['kind']); ?>" id="wjportal-jf-sec-<?php echo esc_attr($wpjobportal_ef_i); ?>" aria-labelledby="wjportal-jf-sec-<?php echo esc_attr($wpjobportal_ef_i); ?>-title">
                <div class="wjportal-jf-card-head">
                    <span class="wjportal-jf-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><?php echo $wpjobportal_ef_icon($wpjobportal_ef_card['kind']); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG paths from the caller ?></svg></span>
                    <h2 class="wjportal-jf-card-title" id="wjportal-jf-sec-<?php echo esc_attr($wpjobportal_ef_i); ?>-title"><?php echo esc_html($wpjobportal_ef_title($wpjobportal_ef_card)); ?></h2>
                    <span class="wjportal-jf-done" title="<?php echo esc_attr__('Done', 'wp-job-portal'); ?>"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true" focusable="false"><path d="M5 12l5 5L20 7"></path></svg><span class="wpjp-ds-visually-hidden"><?php echo esc_html__('Done', 'wp-job-portal'); ?></span></span>
                </div>
                <div class="wjportal-jf-fields"><?php echo $wpjobportal_ef_card['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- rows built by templates/form-field.php (escaped there) ?></div>
            </section>
        <?php } ?>
    </div>
    <aside class="wjportal-jf-side">
        <?php if (!empty($wpjobportal_ef_preview)) { ?>
            <div class="wjportal-jf-preview" aria-hidden="true">
                <div class="wjportal-jf-preview-head"><span class="wjportal-jf-preview-lbl"><?php echo esc_html__('Preview', 'wp-job-portal'); ?></span><span class="wjportal-jf-live"><?php echo esc_html__('Live', 'wp-job-portal'); ?></span></div>
                <div class="wjportal-jf-preview-body"><?php echo $wpjobportal_ef_preview; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the caller ?></div>
            </div>
        <?php } ?>
        <div class="wjportal-jf-savecard">
            <?php if (!empty($wpjobportal_ef_side_title)) { // 2.9.3 search forms: the side card says what it is (owner A, 3 Dec 2026) ?>
                <div class="wjportal-jf-sidehead">
                    <span class="wjportal-jf-sidetitle"><?php echo esc_html($wpjobportal_ef_side_title); ?></span>
                    <?php if (!empty($wpjobportal_ef_side_help)) { ?><span class="wjportal-jf-sidehelp"><?php echo esc_html($wpjobportal_ef_side_help); ?></span><?php } ?>
                </div>
            <?php } ?>
            <div class="wjportal-jf-unsaved" hidden><?php echo esc_html__('You have unsaved changes', 'wp-job-portal'); ?></div>
            <div class="wjportal-jf-req" aria-live="polite"></div>
            <?php echo $wpjobportal_ef_save; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the caller ?>
        </div>
        <?php if (!empty($wpjobportal_ef_note)) { echo $wpjobportal_ef_note; } // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the caller ?>
    </aside>
</div>
<?php
// The shared form helpers (wpjobportal-jobform.js) with the strings they need.
wp_enqueue_script('wpjobportal-jobform', WPJOBPORTAL_PLUGIN_URL . 'includes/js/wpjobportal-jobform.js', array('jquery'), wpjobportal_asset_version('includes/js/wpjobportal-jobform.js'), true);
wp_localize_script('wpjobportal-jobform', 'wpjobportalJobForm', array_merge(isset($wpjobportal_ef_strings) && is_array($wpjobportal_ef_strings) ? $wpjobportal_ef_strings : array(), array(
    'reqAll' => __('Required fields: all %s filled', 'wp-job-portal'),
    'reqSome' => __('Required fields: %1$s of %2$s filled', 'wp-job-portal'),
    'missing' => __('Missing:', 'wp-job-portal'),
    /* translators: %s: how many more missing fields are not listed */
    'more' => __('+%s more', 'wp-job-portal'),
    'sectionsDone' => __('%1$s of %2$s sections done', 'wp-job-portal'),
    'words' => __('%s words', 'wp-job-portal'),
    'oneWord' => __('%s word', 'wp-job-portal'),
)));
