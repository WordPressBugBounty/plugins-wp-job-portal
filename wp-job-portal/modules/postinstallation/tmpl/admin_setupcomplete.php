<?php
if (!defined('ABSPATH')) die('Restricted Access');

/*
 * Setup Complete (2026-11-23, owner-approved mockup B): an "all set" banner
 * with the Dashboard and job board buttons, the next open steps of the
 * Site Mode & Setup checklist as tiles, and a slim sample data strip.
 */
$wpjobportal_mode_status = WPJOBPORTAL_Product_Mode_Service::get_status();
$wpjobportal_mode_label = $wpjobportal_mode_status['label'];
$wpjobportal_setup_active = 'done';

$wpjobportal_onboarding = WPJOBPORTAL_Onboarding_Service::get_state();
$wpjobportal_open_steps = array();
foreach ($wpjobportal_onboarding['items'] as $wpjobportal_step) {
    if (empty($wpjobportal_step['complete'])) {
        $wpjobportal_open_steps[] = $wpjobportal_step;
    }
}
$wpjobportal_open_count = count($wpjobportal_open_steps);
$wpjobportal_open_steps = array_slice($wpjobportal_open_steps, 0, 3);
$wpjobportal_checklist_url = admin_url('admin.php?page=wpjobportal_postinstallation&wpjobportallt=quickstart');

// The public job board: the configured main portal page when it is published, else the site's home page.
$wpjobportal_board_page = absint(WPJOBPORTALincluder::getJSModel('configuration')->getConfigValue('default_pageid'));
$wpjobportal_board_url = ($wpjobportal_board_page > 0 && get_post_status($wpjobportal_board_page) === 'publish')
    ? get_permalink($wpjobportal_board_page)
    : home_url('/');

// Outline icons per checklist step (decorative; the step title says it all).
$wpjobportal_step_icons = array(
    'mode' => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M12 12l8-4.5M12 12v9M12 12L4 7.5"/>',
    'employer_registration' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
    'cities' => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    'company' => '<path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h2a2 2 0 0 1 2 2v10M3 21h18M8 7h4M8 11h4M8 15h4"/>',
    'portal_page' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
    'job' => '<path d="M3 8h18v12H3zM8 8V5a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v3M3 13h18"/>',
    'applications' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5h13L22 12v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-6z"/>',
);
$wpjobportal_icon_kses = array(
    'svg' => array('width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true),
    'path' => array('d' => true),
    'circle' => array('cx' => true, 'cy' => true, 'r' => true),
);
?>
<div id="wpjobportaladmin-wrapper" class="wjsu">
    <div class="wjsu-layout">
        <?php include __DIR__ . '/setup-steps.php'; ?>
        <div class="wjsu-main wjsu-fin">
            <div class="wjsu-crumbs"><?php echo esc_html__('Setup', 'wp-job-portal'); ?> <span aria-hidden="true">›</span> <?php echo esc_html__('Setup Complete', 'wp-job-portal'); ?></div>

            <section class="wjsu-card wjsu-fin-hero">
                <span class="wjsu-fin-tick" aria-hidden="true"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
                <div class="wjsu-fin-text">
                    <span class="wjsu-count"><?php echo esc_html($wpjobportal_mode_label); ?></span>
                    <h1><?php echo esc_html__("You're All Set", 'wp-job-portal'); ?></h1>
                    <p>
                        <?php
                        echo esc_html($wpjobportal_open_count > 0
                            ? __('Your settings are saved and your job board is live. A few steps below will get it ready for real employers and job seekers.', 'wp-job-portal')
                            : __('Your settings are saved and your job board is live.', 'wp-job-portal'));
                        ?>
                    </p>
                </div>
                <div class="wjsu-fin-acts">
                    <a class="wjsu-btn wjsu-btn-pri" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal')); ?>"><?php echo esc_html__('Open WP Job Portal Dashboard', 'wp-job-portal'); ?><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                    <a class="wjsu-btn wjsu-btn-sec" href="<?php echo esc_url($wpjobportal_board_url); ?>" target="_blank" rel="noopener"><?php echo esc_html__('View Your Job Board', 'wp-job-portal'); ?><span aria-hidden="true"> &#8599;</span><span class="screen-reader-text"><?php echo esc_html__('(opens in a new tab)', 'wp-job-portal'); ?></span></a>
                </div>
            </section>

            <?php if (!empty($wpjobportal_open_steps)) : // Every checklist step done: the banner says it, no empty "Next Steps" block. ?>
                <div class="wjsu-fin-head">
                    <h2><?php echo esc_html__('Next Steps', 'wp-job-portal'); ?></h2>
                    <span>
                        <?php
                        echo esc_html(sprintf(
                            /* translators: 1: open checklist steps, 2: all checklist steps. */
                            __('%1$d of %2$d left', 'wp-job-portal'),
                            $wpjobportal_open_count,
                            (int) $wpjobportal_onboarding['total']
                        ));
                        ?>
                        <span aria-hidden="true">·</span>
                        <a href="<?php echo esc_url($wpjobportal_checklist_url); ?>"><?php echo esc_html__('See Full Checklist', 'wp-job-portal'); ?></a>
                    </span>
                </div>
                <div class="wjsu-fin-steps">
                    <?php foreach ($wpjobportal_open_steps as $wpjobportal_i => $wpjobportal_step) : ?>
                        <section class="wjsu-fin-step">
                            <?php if (isset($wpjobportal_step_icons[$wpjobportal_step['id']])) : ?>
                                <span class="wjsu-fin-icon"><?php echo wp_kses('<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $wpjobportal_step_icons[$wpjobportal_step['id']] . '</svg>', $wpjobportal_icon_kses); ?></span>
                            <?php endif; ?>
                            <h3><?php echo esc_html($wpjobportal_step['label']); ?></h3>
                            <p><?php echo esc_html($wpjobportal_step['description']); ?></p>
                            <a class="wjsu-btn <?php echo $wpjobportal_i === 0 ? 'wjsu-btn-pri' : 'wjsu-btn-sec'; ?>" href="<?php echo esc_url($wpjobportal_step['url']); ?>"><?php echo esc_html($wpjobportal_step['action']); ?></a>
                        </section>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php
            // With sample data in, say who owns it and where to look: the demo is
            // only visible from those accounts' dashboards and the front end.
            if (!empty(WPJOBPORTAL_Sample_Data_Service::tracked_ids('jobs'))) :
                $wpjobportal_demo_links = WPJOBPORTAL_Sample_Data_Service::result_links();
                $wpjobportal_demo_owners = array();
                foreach (array(WPJOBPORTAL_Sample_Data_Service::ROLE_EMPLOYER, WPJOBPORTAL_Sample_Data_Service::ROLE_JOBSEEKER) as $wpjobportal_demo_role) {
                    $wpjobportal_demo_user = get_userdata(WPJOBPORTAL_Sample_Data_Service::current_owner($wpjobportal_demo_role));
                    $wpjobportal_demo_owners[$wpjobportal_demo_role] = $wpjobportal_demo_user ? $wpjobportal_demo_user->display_name : '';
                }
                $wpjobportal_demo_labels = array(
                    'jobs' => __('Sample Jobs', 'wp-job-portal'),
                    'employer' => __('Employer Dashboard', 'wp-job-portal'),
                    'jobseeker' => __('Job Seeker Dashboard', 'wp-job-portal'),
                );
                ?>
                <section class="wjsu-fin-demo">
                    <p>
                        <strong><?php echo esc_html__('Sample data is in.', 'wp-job-portal'); ?></strong>
                        <?php
                        if ($wpjobportal_demo_owners[1] !== '' && $wpjobportal_demo_owners[2] !== '') {
                            echo esc_html(sprintf(
                                /* translators: 1: employer's name, 2: job seeker's name. */
                                __('Sign in as %1$s (employer) or %2$s (job seeker) to see each side.', 'wp-job-portal'),
                                $wpjobportal_demo_owners[1],
                                $wpjobportal_demo_owners[2]
                            ));
                        }
                        ?>
                        <a href="<?php echo esc_url($wpjobportal_checklist_url); ?>"><?php echo esc_html__('Manage in Site Mode & Setup', 'wp-job-portal'); ?></a>
                    </p>
                    <?php if (!empty($wpjobportal_demo_links)) : ?>
                        <div class="wjsu-fin-demo-links">
                            <?php
                            foreach ($wpjobportal_demo_labels as $wpjobportal_demo_key => $wpjobportal_demo_label) :
                                if (empty($wpjobportal_demo_links[$wpjobportal_demo_key])) { continue; }
                                ?>
                                <a class="wjsu-btn wjsu-btn-sec" href="<?php echo esc_url($wpjobportal_demo_links[$wpjobportal_demo_key]); ?>" target="_blank" rel="noopener"><?php echo esc_html($wpjobportal_demo_label); ?><span aria-hidden="true"> &#8599;</span><span class="screen-reader-text"><?php echo esc_html__('(opens in a new tab)', 'wp-job-portal'); ?></span></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>
    </div>
</div>
