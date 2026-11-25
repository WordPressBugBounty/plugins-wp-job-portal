<?php
if (!defined('ABSPATH')) die('Restricted Access');

/*
 * The setup wizard's step list, in one place.
 *
 * Four steps: choose a mode, the few settings a new site cannot work without,
 * optional sample data, and done. The wizard used to ask 25 settings over three
 * more steps - data directory, slug, date format, default roles - all of which
 * have working defaults and live on the Settings screen, so a new
 * administrator answered them before seeing anything run.
 *
 * 2026-11-20 (owner approved mockup): a plain card with the product logo, the
 * steps numbered, a green tick on the steps already done and indigo on the
 * current one, like the rest of the admin.
 *
 * Set $wpjobportal_setup_active to mode, essentials, sample or done first.
 */
$wpjobportal_setup_active = isset($wpjobportal_setup_active) ? $wpjobportal_setup_active : '';
$wpjobportal_setup_steps = array(
    'mode' => array('quickstart', __('Choose Mode', 'wp-job-portal')),
    'essentials' => array('stepone', __('Essentials', 'wp-job-portal')),
    'sample' => array('stepfour', __('Sample Data', 'wp-job-portal')),
    'done' => array('setupcomplete', __('Setup Complete', 'wp-job-portal')),
);
$wpjobportal_setup_keys = array_keys($wpjobportal_setup_steps);
$wpjobportal_setup_at = array_search($wpjobportal_setup_active, $wpjobportal_setup_keys, true);
$wpjobportal_setup_at = $wpjobportal_setup_at === false ? -1 : $wpjobportal_setup_at;
?>
<nav class="wjsu-nav" aria-label="<?php echo esc_attr__('Setup steps', 'wp-job-portal'); ?>">
    <div class="wjsu-logo">
        <img src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/postinstallation/quickstrt_logo.png" alt="<?php echo esc_attr__('WP Job Portal', 'wp-job-portal'); ?>" width="118" height="138" />
    </div>
    <ol class="wjsu-steps">
        <?php foreach ($wpjobportal_setup_keys as $wpjobportal_setup_i => $wpjobportal_setup_key) :
            $wpjobportal_setup_step = $wpjobportal_setup_steps[$wpjobportal_setup_key];
            // The last step is done the moment it is reached.
            $wpjobportal_setup_done = $wpjobportal_setup_i < $wpjobportal_setup_at || ($wpjobportal_setup_key === 'done' && $wpjobportal_setup_at === $wpjobportal_setup_i);
            $wpjobportal_setup_on = $wpjobportal_setup_i === $wpjobportal_setup_at;
            $wpjobportal_setup_class = trim(($wpjobportal_setup_on ? 'is-current ' : '') . ($wpjobportal_setup_done ? 'is-done' : ''));
            ?>
            <li class="<?php echo esc_attr($wpjobportal_setup_class); ?>">
                <a href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_postinstallation&wpjobportallt=' . $wpjobportal_setup_step[0])); ?>"<?php echo $wpjobportal_setup_on ? ' aria-current="step"' : ''; ?>>
                    <span class="wjsu-step-mark" aria-hidden="true"><?php
                        if ($wpjobportal_setup_done) {
                            echo '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
                        } else {
                            echo esc_html(number_format_i18n($wpjobportal_setup_i + 1));
                        }
                    ?></span>
                    <span class="wjsu-step-label"><?php echo esc_html($wpjobportal_setup_step[1]); ?></span>
                    <?php if ($wpjobportal_setup_done && !$wpjobportal_setup_on) : ?><span class="screen-reader-text"><?php echo esc_html__('(done)', 'wp-job-portal'); ?></span><?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ol>
    <p class="wjsu-nav-note"><?php echo esc_html__('Everything here can be changed later in Settings.', 'wp-job-portal'); ?></p>
</nav>
