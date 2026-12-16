<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * W-3: the three first-run steps until they are all done. Moved here unchanged from controlpanel.php (2.9.3, 4 Dec 2026)
 * so the old dashboard and the new one (board 5f) print the same block.
 */
if (WPJOBPORTALincluder::getObjectClass('user')->isemployer()) {
    $wpjobportal_start_steps = WPJOBPORTAL_Employer_Start::steps(WPJOBPORTALincluder::getObjectClass('user')->uid());
    $wpjobportal_start_done = count(array_filter(array_column($wpjobportal_start_steps, 'done')));
    if ($wpjobportal_start_done < count($wpjobportal_start_steps)) { ?>
    <section class="wjportal-get-started" aria-labelledby="wjportal-get-started-title">
        <div class="wjportal-get-started-head">
            <h2 id="wjportal-get-started-title"><?php echo esc_html__('Get Started', 'wp-job-portal'); ?></h2>
            <span><?php /* translators: 1: steps done, 2: all steps */ echo esc_html(sprintf(__('%1$d of %2$d done', 'wp-job-portal'), $wpjobportal_start_done, count($wpjobportal_start_steps))); ?></span>
        </div>
        <ol class="wjportal-get-started-steps">
            <?php $wpjobportal_next = true; foreach ($wpjobportal_start_steps as $wpjobportal_i => $wpjobportal_step) :
                $wpjobportal_is_next = !$wpjobportal_step['done'] && $wpjobportal_next;
                if ($wpjobportal_is_next) { $wpjobportal_next = false; } ?>
                <li class="<?php echo $wpjobportal_step['done'] ? 'is-done' : ($wpjobportal_is_next ? 'is-next' : ''); ?>">
                    <span class="wjportal-gs-num" aria-hidden="true"><?php echo $wpjobportal_step['done'] ? '✓' : esc_html($wpjobportal_i + 1); ?></span>
                    <span class="wjportal-gs-text"><strong><?php echo esc_html($wpjobportal_step['label']); ?></strong><small><?php echo esc_html($wpjobportal_step['done'] ? __('Done', 'wp-job-portal') : $wpjobportal_step['hint']); ?></small></span>
                    <?php if ($wpjobportal_is_next) : ?><a class="wjportal-gs-btn" href="<?php echo esc_url($wpjobportal_step['url']); ?>"><?php echo esc_html($wpjobportal_step['action']); ?></a><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
<?php }
}
