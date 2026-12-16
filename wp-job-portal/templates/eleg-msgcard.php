<?php
if (!defined('ABSPATH')) die('Restricted Access');
/**
 * 2.9.3 Elegant conversation card (owner A, 4 Dec 2026): one conversation on Messages (employer + job seeker) and
 * Job Messages, in the My Companies card family (wjportal-mc-*): tile (company logo or letters), name (opens the
 * conversation), meta "Company: <link> · Started <date>" or "Resume: <link> · ...", message count in the count box,
 * and "View Messages" in the bottom bar. Keeps every link the old row had.
 *
 * Args:
 *   wpjobportal_mg_name        title of the card (job title or person name), plain text
 *   wpjobportal_mg_logo        logo URL or '' (letters are used then)
 *   wpjobportal_mg_letters     letters for the tile when there is no logo
 *   wpjobportal_mg_is_photo    true when the logo URL is a person's photo (fills the tile)
 *   wpjobportal_mg_label       'Company' / 'Resume' label, already translated ('' = no link part)
 *   wpjobportal_mg_label_text  linked name after the label, plain text
 *   wpjobportal_mg_label_url   URL of that link
 *   wpjobportal_mg_created     date the conversation started (DB date) or ''
 *   wpjobportal_mg_count       number of messages
 *   wpjobportal_mg_view_url    URL that opens the conversation (or the job's conversations)
 *   wpjobportal_mg_subject     (optional) conversation subject, shown as "Subject: ..." under the meta row (job seeker's job
 *                              cards, owner decision 6 A, 10 Dec 2026: two conversations about one job looked identical)
 *   wpjobportal_mg_label_fallback  (Standard only) link text when the linked name is empty, e.g. the person's name for a
 *                              resume without a title (the old row printed "Resume:" with an empty link)
 *
 * Standard (owner A, 3 Dec 2026): the My Companies Standard card - top line "Started <date> · N messages", the name, the
 * "Company: / Resume:" link row, the tile on the right (Std CSS), the count box replaced by the top line, View Messages.
 */
$wpjobportal_mg_name = isset($wpjobportal_mg_name) ? (string) $wpjobportal_mg_name : '';
$wpjobportal_mg_logo = isset($wpjobportal_mg_logo) ? (string) $wpjobportal_mg_logo : '';
$wpjobportal_mg_letters = isset($wpjobportal_mg_letters) ? (string) $wpjobportal_mg_letters : '';
$wpjobportal_mg_is_photo = !empty($wpjobportal_mg_is_photo) && $wpjobportal_mg_logo !== ''; // a person's photo fills the tile (logos are contained)
$wpjobportal_mg_label = isset($wpjobportal_mg_label) ? (string) $wpjobportal_mg_label : '';
$wpjobportal_mg_label_text = isset($wpjobportal_mg_label_text) ? (string) $wpjobportal_mg_label_text : '';
$wpjobportal_mg_label_url = isset($wpjobportal_mg_label_url) ? (string) $wpjobportal_mg_label_url : '';
$wpjobportal_mg_created = isset($wpjobportal_mg_created) ? (string) $wpjobportal_mg_created : '';
$wpjobportal_mg_count = isset($wpjobportal_mg_count) ? (int) $wpjobportal_mg_count : 0;
$wpjobportal_mg_view_url = isset($wpjobportal_mg_view_url) ? (string) $wpjobportal_mg_view_url : '';
$wpjobportal_mg_subject = isset($wpjobportal_mg_subject) ? trim(wp_strip_all_tags((string) $wpjobportal_mg_subject)) : '';
$wpjobportal_mg_std = !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1;
if ($wpjobportal_mg_std && $wpjobportal_mg_label_text === '' && !empty($wpjobportal_mg_label_fallback)) {
    $wpjobportal_mg_label_text = (string) $wpjobportal_mg_label_fallback;
}
$wpjobportal_mg_svg = array('svg' => array('width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true), 'path' => array('d' => true), 'rect' => array('x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true));
?>
<div class="wjportal-mc-card wjportal-msgc-card<?php echo $wpjobportal_mg_std ? ' wpjobportal-list-item-status-approved' : ''; ?>">
    <div class="wjportal-mc-top">
        <span class="wjportal-mc-logo<?php echo $wpjobportal_mg_logo !== '' ? ' wjportal-has-logo' : ''; echo $wpjobportal_mg_is_photo ? ' wjportal-mc-photo' : ''; ?>" aria-hidden="true">
            <?php if ($wpjobportal_mg_logo !== '') { ?>
                <img src="<?php echo esc_url($wpjobportal_mg_logo); ?>" alt="" />
            <?php } elseif ($wpjobportal_mg_letters !== '') { ?>
                <span class="wjportal-mc-letters"><?php echo esc_html($wpjobportal_mg_letters); ?></span>
            <?php } else { ?>
                <span class="wjportal-mc-letters"><?php echo wp_kses('<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 7l9 6 9-6"></path></svg>', $wpjobportal_mg_svg); ?></span>
            <?php } ?>
        </span>
        <div class="wjportal-mc-main">
            <?php if ($wpjobportal_mg_std) { ?>
                <div class="wjportal-md-topline">
                    <?php if ($wpjobportal_mg_created !== '' && strtotime($wpjobportal_mg_created)) { ?>
                        <span class="wjportal-mc-meta-created"><?php
                            /* translators: %s: date the conversation started */
                            echo esc_html(sprintf(__('Started %s', 'wp-job-portal'), date_i18n(wpjobportal::$_configuration['date_format'], strtotime($wpjobportal_mg_created))));
                        ?></span>
                    <?php } ?>
                    <span class="wjportal-msgc-count"><?php echo esc_html(sprintf(_n('%s message', '%s messages', $wpjobportal_mg_count, 'wp-job-portal'), number_format_i18n($wpjobportal_mg_count))); ?></span>
                </div>
            <?php } ?>
            <div class="wjportal-mc-titlerow">
                <?php if ($wpjobportal_mg_view_url !== '') { ?>
                    <a class="wjportal-mc-name" href="<?php echo esc_url($wpjobportal_mg_view_url); ?>"><?php echo esc_html($wpjobportal_mg_name); ?></a>
                <?php } else { ?>
                    <span class="wjportal-mc-name"><?php echo esc_html($wpjobportal_mg_name); ?></span>
                <?php } ?>
            </div>
            <div class="wjportal-mc-meta">
                <?php if ($wpjobportal_mg_label !== '' && $wpjobportal_mg_label_text !== '') { ?>
                    <span class="wjportal-msgc-about"><?php echo esc_html($wpjobportal_mg_label) . ': '; ?><a href="<?php echo esc_url($wpjobportal_mg_label_url); ?>" title="<?php echo esc_attr($wpjobportal_mg_label_text); ?>"><?php echo esc_html($wpjobportal_mg_label_text); ?></a></span>
                <?php }
                if (!$wpjobportal_mg_std && $wpjobportal_mg_created !== '' && strtotime($wpjobportal_mg_created)) { ?>
                    <span class="wjportal-msgc-created"><?php
                        /* translators: %s: date the conversation started */
                        echo esc_html(sprintf(__('Started %s', 'wp-job-portal'), date_i18n(wpjobportal::$_configuration['date_format'], strtotime($wpjobportal_mg_created))));
                    ?></span>
                <?php } ?>
            </div>
            <?php if ($wpjobportal_mg_subject !== '') { ?>
                <div class="wjportal-mc-desc wjportal-msgc-subject"><span class="wjportal-msgc-subject-label"><?php echo esc_html__('Subject', 'wp-job-portal') . ': '; ?></span><?php echo esc_html($wpjobportal_mg_subject); ?></div>
            <?php } ?>
        </div>
        <?php if (!$wpjobportal_mg_std) { // Standard: the count is in the top line ?>
        <?php if ($wpjobportal_mg_view_url !== '') { ?>
            <a class="wjportal-mc-count" href="<?php echo esc_url($wpjobportal_mg_view_url); ?>">
        <?php } else { ?>
            <span class="wjportal-mc-count">
        <?php } ?>
                <strong><?php echo esc_html(number_format_i18n($wpjobportal_mg_count)); ?></strong>
                <span><?php echo esc_html(_n('Message', 'Messages', $wpjobportal_mg_count, 'wp-job-portal')); ?></span>
        <?php echo $wpjobportal_mg_view_url !== '' ? '</a>' : '</span>'; ?>
        <?php } // end count box ?>
    </div>
    <?php if ($wpjobportal_mg_view_url !== '') { ?>
        <div class="wjportal-mc-actions">
            <a class="wjportal-msgc-act-btn wjportal-mc-view wjportal-list-act-btn-view-message" href="<?php echo esc_url($wpjobportal_mg_view_url); ?>"><?php echo esc_html__('View Messages', 'wp-job-portal'); ?></a>
        </div>
    <?php } ?>
</div>
