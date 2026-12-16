<?php
if (!defined('ABSPATH')) die('Restricted Access');
/**
 * 2.9.3 Elegant pay-per-listing card (owner A, 3 Dec 2026): the item being paid for, in the My Companies card family
 * (wjportal-mc-*): tile (logo or letters), name, "Pending Due To Payment" pill, meta line, price in the count box,
 * and the same Cancel Payment / Proceed To Payment buttons as before (wpjobportal_addons_proceedPayment_PerListing).
 * Used by every pay page in the marketplace suite when Elegant is on.
 *
 * Args:
 *   wpjobportal_pc_title    item name (plain text)
 *   wpjobportal_pc_logo     logo URL or '' (letters are used then)
 *   wpjobportal_pc_letters  letters for the tile ('' = a generic icon)
 *   wpjobportal_pc_meta     array of plain-text meta parts, shown "a · b · c"
 *   wpjobportal_pc_price    price text (already formatted) or ''
 *   wpjobportal_pc_status   pill text ('' = no pill; default "Pending Due To Payment"; featured payments pass '')
 *   wpjobportal_pc_id       id / alias passed to the payment hook
 *   wpjobportal_pc_module   module for the Cancel Payment link
 *   wpjobportal_pc_action   layout for the Cancel Payment link
 */
$wpjobportal_pc_title = isset($wpjobportal_pc_title) ? (string) $wpjobportal_pc_title : '';
$wpjobportal_pc_logo = isset($wpjobportal_pc_logo) ? (string) $wpjobportal_pc_logo : '';
$wpjobportal_pc_letters = isset($wpjobportal_pc_letters) ? (string) $wpjobportal_pc_letters : '';
$wpjobportal_pc_meta = (isset($wpjobportal_pc_meta) && is_array($wpjobportal_pc_meta)) ? array_filter($wpjobportal_pc_meta, 'strlen') : array();
$wpjobportal_pc_price = isset($wpjobportal_pc_price) ? (string) $wpjobportal_pc_price : '';
$wpjobportal_pc_status = isset($wpjobportal_pc_status) ? (string) $wpjobportal_pc_status : __('Pending Due To Payment', 'wp-job-portal');
$wpjobportal_pc_svg = array('svg' => array('width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true), 'path' => array('d' => true), 'rect' => array('x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true));
// Standard (owner A x2, 3 Dec 2026): the My Companies / My Jobs Standard card - top line (pill, meta, "Price 12$"), then the
// name; no price box. Elegant keeps its own card below (locked).
$wpjobportal_pc_std = !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && wpjobportal::$wpjobportal_theme_chk != 1;
$wpjobportal_pc_has_price = ($wpjobportal_pc_price !== '' && preg_match('/\d/', $wpjobportal_pc_price));
?>
<div class="wjportal-mc-card wjportal-pc-card<?php echo $wpjobportal_pc_status !== '' ? ' wjportal-pc-due' : ''; ?>"><?php // wjportal-pc-due: waiting for payment (Standard draws the red My Companies edge) ?>
    <div class="wjportal-mc-top">
        <span class="wjportal-mc-logo<?php echo $wpjobportal_pc_logo !== '' ? ' wjportal-has-logo' : ''; ?>" aria-hidden="true">
            <?php if ($wpjobportal_pc_logo !== '') { ?>
                <img src="<?php echo esc_url($wpjobportal_pc_logo); ?>" alt="" />
            <?php } elseif ($wpjobportal_pc_letters !== '') { ?>
                <span class="wjportal-mc-letters"><?php echo esc_html($wpjobportal_pc_letters); ?></span>
            <?php } else { ?>
                <span class="wjportal-mc-letters"><?php echo wp_kses('<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h4"></path></svg>', $wpjobportal_pc_svg); ?></span>
            <?php } ?>
        </span>
        <div class="wjportal-mc-main">
            <?php if ($wpjobportal_pc_std) { ?>
                <div class="wjportal-md-topline">
                    <?php if ($wpjobportal_pc_status !== '') { ?><span class="wjportal-mc-status is-no-payment"><?php echo esc_html($wpjobportal_pc_status); ?></span><?php } ?>
                    <?php foreach ($wpjobportal_pc_meta as $wpjobportal_pc_m) { ?>
                        <span class="wjportal-pc-meta-part"><?php echo esc_html($wpjobportal_pc_m); ?></span>
                    <?php } ?>
                    <?php if ($wpjobportal_pc_has_price) { ?>
                        <span class="wjportal-pc-price-line"><?php echo esc_html__('Price', 'wp-job-portal'); ?> <strong><?php echo esc_html($wpjobportal_pc_price); ?></strong></span>
                    <?php } ?>
                </div>
                <div class="wjportal-mc-titlerow">
                    <span class="wjportal-mc-name"><?php echo esc_html($wpjobportal_pc_title); ?></span>
                </div>
            <?php } else { ?>
            <div class="wjportal-mc-titlerow">
                <span class="wjportal-mc-name"><?php echo esc_html($wpjobportal_pc_title); ?></span>
                <?php if ($wpjobportal_pc_status !== '') { ?><span class="wjportal-mc-status is-no-payment"><?php echo esc_html($wpjobportal_pc_status); ?></span><?php } ?>
            </div>
            <?php if (!empty($wpjobportal_pc_meta)) { ?>
                <div class="wjportal-mc-meta">
                    <?php foreach ($wpjobportal_pc_meta as $wpjobportal_pc_m) { ?>
                        <span><?php echo esc_html($wpjobportal_pc_m); ?></span>
                    <?php } ?>
                </div>
            <?php } ?>
            <?php } // end Elegant order ?>
        </div>
        <?php if (!$wpjobportal_pc_std && $wpjobportal_pc_has_price) { ?>
            <span class="wjportal-mc-count wjportal-pc-price">
                <strong><?php echo esc_html($wpjobportal_pc_price); ?></strong>
                <span><?php echo esc_html__('Price', 'wp-job-portal'); ?></span>
            </span>
        <?php } ?>
    </div>
    <div class="wjportal-mc-actions wjportal-pc-actions">
        <?php
        if (!empty($wpjobportal_pc_id)) {
            do_action('wpjobportal_addons_proceedPayment_PerListing', $wpjobportal_pc_id, isset($wpjobportal_pc_module) ? $wpjobportal_pc_module : '', isset($wpjobportal_pc_action) ? $wpjobportal_pc_action : '');
        }
        ?>
    </div>
</div>
<?php
return true;
