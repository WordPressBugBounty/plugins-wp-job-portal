<?php
if (!defined('ABSPATH')) die('Restricted Access');

/*
 * The setup wizard's page head (2026-11-20): "Setup › <step>", the title with
 * its "Step N of 4" pill, a one-line summary and Exit Setup - the same head as
 * every other admin page.
 *
 * Set first: $wpjobportal_setup_title, $wpjobportal_setup_count ('' for none),
 * $wpjobportal_setup_summary.
 */
?>
<div class="wjsu-head">
    <div class="wjsu-head-text">
        <div class="wjsu-crumbs"><?php echo esc_html__('Setup', 'wp-job-portal'); ?> <span aria-hidden="true">›</span> <?php echo esc_html($wpjobportal_setup_title); ?></div>
        <div class="wjsu-title-row">
            <h1><?php echo esc_html($wpjobportal_setup_title); ?></h1>
            <?php if ($wpjobportal_setup_count !== '') : ?><span class="wjsu-count"><?php echo esc_html($wpjobportal_setup_count); ?></span><?php endif; ?>
        </div>
        <?php if ($wpjobportal_setup_summary !== '') : ?><p class="wjsu-summary"><?php echo esc_html($wpjobportal_setup_summary); ?></p><?php endif; ?>
    </div>
    <a class="wjsu-btn wjsu-btn-sec" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal')); ?>"><?php echo esc_html__('Exit Setup', 'wp-job-portal'); ?></a>
</div>
