<?php

if (!defined('ABSPATH')) {
    die('Restricted Access');
}

/**
 * 2.9.5: ask for a WordPress.org review, once the board works.
 *
 * Asked only of administrators, only on WP Job Portal's own admin pages (never
 * the WordPress dashboard or other plugins' screens), and only after a real
 * success: a published job that is not the setup wizard's sample data, and the
 * wording changes once real applications arrive. Not before this version has
 * run for three days, so it never meets someone in the middle of an update or
 * the setup wizard.
 *
 * Three answers, kept per administrator: Leave a review (opens the review form
 * on WordPress.org; not asked again), Maybe later (asked again in 30 days; the
 * second "later" ends it) and Don't ask again. Nothing is offered in return.
 *
 * Filter: wpjobportal_show_review_request (bool) turns it off for a site.
 */
class WPJOBPORTAL_Review_Request {

    const META = 'wpjobportal_review_request';

    const SINCE_OPTION = 'wpjobportal_review_request_since';

    const ACTION = 'wpjobportal_review_request';

    const REVIEW_URL = 'https://wordpress.org/support/plugin/wp-job-portal/reviews/#new-post';

    const WAIT = 3 * DAY_IN_SECONDS;

    const LATER = 30 * DAY_IN_SECONDS;

    public static function register() {
        // Last, under any notice that needs something done (they all go into the admin bell, in this order).
        add_action('admin_notices', array(__CLASS__, 'render'), 99);
        add_action('admin_post_' . self::ACTION, array(__CLASS__, 'answer'));
    }

    /**
     * What to say, or '' when not to ask: 'applications' or 'jobs'.
     *
     * @return string
     */
    public static function moment() {
        if (!current_user_can('manage_options') || !apply_filters('wpjobportal_show_review_request', true)) {
            return '';
        }
        $page = sanitize_key((string) WPJOBPORTALrequest::getVar('page', 'get', ''));
        if (strpos($page, 'wpjobportal') !== 0 || strpos($page, 'wpjobportal_postinstallation') === 0) {
            return '';
        }
        $state = self::state(get_current_user_id());
        if (!empty($state['done']) || time() < (int) $state['until']) {
            return '';
        }
        $since = (int) get_option(self::SINCE_OPTION, 0);
        if ($since <= 0) {
            add_option(self::SINCE_OPTION, time(), '', 'no');
            return '';
        }
        if (time() - $since < self::WAIT) {
            return '';
        }
        if (!self::has_real('jobs', 'jobs', 'status = 1')) {
            return '';
        }
        return self::has_real('jobapply', 'applications', '1 = 1') ? 'applications' : 'jobs';
    }

    /**
     * @return void
     */
    public static function render() {
        $moment = self::moment();
        if ($moment === '') {
            return;
        }
        $title = 'applications' === $moment
            ? __('Your job board is getting applications.', 'wp-job-portal')
            : __('Your job board is live.', 'wp-job-portal');
        ?>
        <div class="notice notice-info wpjobportal-review-request">
            <p>
                <strong><?php echo esc_html($title); ?></strong>
                <?php echo esc_html__('If WP Job Portal helps you, a short review on WordPress.org helps other site owners find it. It takes a minute.', 'wp-job-portal'); ?>
            </p>
            <p>
                <a class="button button-primary" href="<?php echo esc_url(self::url('review')); ?>" target="_blank" rel="noopener"><?php echo esc_html__('Leave a review', 'wp-job-portal'); ?><span class="screen-reader-text"> <?php echo esc_html__('(opens in a new tab)', 'wp-job-portal'); ?></span></a>
                <a href="<?php echo esc_url(self::url('later')); ?>"><?php echo esc_html__('Maybe later', 'wp-job-portal'); ?></a>
                &nbsp;·&nbsp;
                <a href="<?php echo esc_url(self::url('never')); ?>"><?php echo esc_html__("Don't ask again", 'wp-job-portal'); ?></a>
            </p>
        </div>
        <?php
    }

    /**
     * One of the three answers, then back (or on to the review form).
     *
     * @return void
     */
    public static function answer() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to do this.', 'wp-job-portal'));
        }
        check_admin_referer(self::ACTION);
        $do = sanitize_key((string) WPJOBPORTALrequest::getVar('do', 'get', ''));
        $user_id = get_current_user_id();
        $state = self::state($user_id);
        if ('later' === $do) {
            $state['later'] = (int) $state['later'] + 1;
            $state['until'] = time() + self::LATER;
            if ($state['later'] >= 2) {
                $state['done'] = 'later';
            }
        } elseif ('review' === $do || 'never' === $do) {
            $state['done'] = $do;
        } else {
            wp_die(esc_html__('You are not allowed to do this.', 'wp-job-portal'));
        }
        update_user_meta($user_id, self::META, $state);
        if ('review' === $do) {
            // A fixed WordPress.org address, so not wp_safe_redirect (which keeps to this site).
            wp_redirect(self::REVIEW_URL); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
            exit;
        }
        $back = wp_get_referer();
        wp_safe_redirect($back ? $back : admin_url('admin.php?page=wpjobportal'));
        exit;
    }

    /**
     * Ask this administrator again from the start. For tests and support.
     *
     * @param int $user_id WordPress user id.
     * @return bool
     */
    public static function reopen($user_id) {
        $user_id = absint($user_id);
        if ($user_id <= 0) {
            return false;
        }
        delete_user_meta($user_id, self::META);
        return true;
    }

    /**
     * @param int $user_id
     * @return array{done:string, until:int, later:int}
     */
    private static function state($user_id) {
        $state = get_user_meta($user_id, self::META, true);
        $state = is_array($state) ? $state : array();
        return array(
            'done' => isset($state['done']) ? (string) $state['done'] : '',
            'until' => isset($state['until']) ? (int) $state['until'] : 0,
            'later' => isset($state['later']) ? (int) $state['later'] : 0,
        );
    }

    /**
     * Whether the table has a row (matching $where) that is not the wizard's sample data.
     * Stops at the first one.
     *
     * @param string $table   jobs or jobapply.
     * @param string $type    The sample data type: jobs or applications.
     * @param string $where   A fixed condition.
     * @return bool
     */
    private static function has_real($table, $type, $where) {
        global $wpdb;
        $sample = class_exists('WPJOBPORTAL_Sample_Data_Service') ? array_map('absint', WPJOBPORTAL_Sample_Data_Service::tracked_ids($type)) : array();
        $not = empty($sample) ? '' : ' AND `id` NOT IN (' . implode(',', $sample) . ')';
        return null !== wpjobportaldb_direct::get_var('SELECT `id` FROM `' . $wpdb->prefix . 'wj_portal_' . $table . '` WHERE ' . $where . $not . ' LIMIT 1');
    }

    /**
     * @param string $do review, later or never.
     * @return string
     */
    private static function url($do) {
        return wp_nonce_url(admin_url('admin-post.php?action=' . self::ACTION . '&do=' . $do), self::ACTION);
    }
}
