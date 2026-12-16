<?php
if (!defined('ABSPATH')) {
    die('Restricted Access');
}

/**
 * W-12: leaving job alerts from the email itself, without logging in. Gmail and
 * Yahoo require this of bulk senders (RFC 8058). The link holds only a signed
 * alert id. Opening it asks first, because mail scanners follow links; the
 * POST, which is what a mail client's own Unsubscribe button sends, does it.
 */
class WPJOBPORTAL_Alert_Unsubscribe {

    const ACTION = 'wpjobportal_alert_unsubscribe';

    public static function register() {
        add_action('admin_post_nopriv_' . self::ACTION, array(__CLASS__, 'handle'));
        add_action('admin_post_' . self::ACTION, array(__CLASS__, 'handle'));
    }

    private static function token($alertid, $email) {
        return wp_hash('alert-unsubscribe|' . (int) $alertid . '|' . strtolower((string) $email));
    }

    public static function url($alertid, $email) {
        return add_query_arg(array('action' => self::ACTION, 'a' => (int) $alertid, 't' => self::token($alertid, $email)), admin_url('admin-post.php'));
    }

    /** The mail headers for one alert email. */
    public static function headers($alertid, $email) {
        return array('List-Unsubscribe: <' . self::url($alertid, $email) . '>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click');
    }

    /** The email's own link, added after the template so an edited template has it too. */
    public static function footer($alertid, $email) {
        return '<p style="text-align: center; font-size: 13px; color: #727376;">' . esc_html__('Do not want these emails any more?', 'wp-job-portal')
            . ' <a href="' . esc_url(self::url($alertid, $email)) . '">' . esc_html__('Unsubscribe', 'wp-job-portal') . '</a></p>';
    }

    public static function handle() {
        $alertid = absint(WPJOBPORTALrequest::getVar('a'));
        $token = sanitize_text_field((string) WPJOBPORTALrequest::getVar('t'));
        $db = wpjobportal::$_db;
        $email = $db->get_var($db->prepare("SELECT contactemail FROM `" . $db->prefix . "wj_portal_jobalertsetting` WHERE id = %d", $alertid));
        if (!$email || !hash_equals(self::token($alertid, $email), $token)) {
            // A used link lands here too, and says nothing about whether an alert exists.
            self::render('inactive', __('Link No Longer Active', 'wp-job-portal'), __('This unsubscribe link is no longer active. You may already be unsubscribed.', 'wp-job-portal'));
        }
        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            // The token above proves this request comes from the mailbox itself. It is signed
            // for this one alert, so only this alert goes; other alerts and saved-search
            // emails at the same address stay (2.9.0; before, every alert at the address went).
            WPJOBPORTALincluder::getJSModel('jobalert')->unSubscribeJobAlert($alertid, true);
            self::render('done', __('You Are Unsubscribed', 'wp-job-portal'), __('You are unsubscribed and will not receive these job alerts any more.', 'wp-job-portal'));
        }
        self::render('ask', __('Unsubscribe From Job Alerts', 'wp-job-portal'), __('Stop receiving job alerts by email?', 'wp-job-portal'), self::url($alertid, $email));
    }

    /**
     * 2.9.3 (owner A, 3 Dec 2026): the three screens were the bare wp_die box (no site name, no heading,
     * no way back). Now one small card: site name, icon, Title Case heading, the same text, a 44 Unsubscribe
     * button on the ask screen, and "Back To Site". Colours come from the site's colour settings; Elegant
     * gets the softer Elegant shapes. Same flow as before: GET only asks, the POST unsubscribes.
     *
     * @param string $state  ask | done | inactive
     * @param string $title  heading (also the browser tab title)
     * @param string $text   the line under the heading
     * @param string $action form action (ask screen only)
     */
    private static function render($state, $title, $text, $action = '') {
        $theme = WPJOBPORTALincluder::getJSModel('theme')->getCurrentTheme();
        $primary = sanitize_hex_color($theme['color1']) ? $theme['color1'] : '#2f6fc4';
        $ink = sanitize_hex_color($theme['color2']) ? $theme['color2'] : '#333333';
        $elegant = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
        $icons = array(
            'ask' => '<path d="M4 6h16v12H4z"></path><path d="M4 7l8 6 8-6"></path>',
            'done' => '<path d="M5 12l5 5L20 7"></path>',
            'inactive' => '<circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16h.01"></path>',
        );
        $tone = array('ask' => $primary, 'done' => '#047857', 'inactive' => '#6b7385');
        $color = isset($tone[$state]) ? $tone[$state] : $primary;
        $site = get_bloginfo('name');
        if (!headers_sent()) {
            status_header(200);
            nocache_headers();
            header('Content-Type: text/html; charset=' . get_option('blog_charset'));
            header('X-Robots-Tag: noindex, nofollow');
        }
        ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php echo esc_attr(get_option('blog_charset')); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html($title . ' – ' . $site); ?></title>
<style>
:root { --p: <?php echo esc_attr($primary); ?>; --ink: <?php echo esc_attr($ink); ?>; --tone: <?php echo esc_attr($color); ?>; --r: <?php echo $elegant ? '18px' : '8px'; ?>; --br: <?php echo $elegant ? '12px' : '6px'; ?>; }
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; }
body { min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: flex-start; padding: 64px 16px 32px; background: <?php echo $elegant ? '#f6f7fb' : '#f1f1f1'; ?>; color: #4d5566; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Ubuntu, "Helvetica Neue", Arial, sans-serif; font-size: 15px; line-height: 1.55; }
.wjp-us-site { margin: 0 0 18px; font-size: 15px; font-weight: 600; color: var(--ink); text-decoration: none; }
.wjp-us-site:hover { color: var(--p); }
.wjp-us-card { width: 100%; max-width: 440px; padding: 32px 28px 28px; border: 1px solid #e3e6ee; border-radius: var(--r); background: #fff; text-align: center; }
.wjp-us-icon { width: 56px; height: 56px; display: inline-flex; align-items: center; justify-content: center; margin: 0 0 16px; border-radius: 50%; background: #f6f7fb; color: var(--tone); }
.wjp-us-icon svg { width: 26px; height: 26px; }
h1 { margin: 0 0 8px; font-size: 22px; font-weight: 700; line-height: 1.3; color: var(--ink); }
p { margin: 0; }
form { margin: 22px 0 0; }
.wjp-us-btn { display: inline-flex; align-items: center; justify-content: center; width: 100%; height: 44px; padding: 0 18px; border: 1px solid var(--p); border-radius: var(--br); background: var(--p); color: #fff; font: inherit; font-size: 15px; font-weight: 600; cursor: pointer; transition: filter .15s; }
.wjp-us-btn:hover { filter: brightness(.92); }
.wjp-us-btn:focus-visible, .wjp-us-back:focus-visible, .wjp-us-site:focus-visible { outline: 2px solid var(--p); outline-offset: 2px; }
.wjp-us-back { display: inline-block; margin: 18px 0 0; font-size: 14px; font-weight: 600; color: var(--p); text-decoration: none; }
.wjp-us-back:hover { text-decoration: underline; }
@media (max-width: 480px) { body { padding-top: 32px; } .wjp-us-card { padding: 26px 18px 22px; } h1 { font-size: 20px; } }
@media (prefers-reduced-motion: reduce) { .wjp-us-btn { transition: none; } }
</style>
</head>
<body>
<a class="wjp-us-site" href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html($site); ?></a>
<main class="wjp-us-card">
    <span class="wjp-us-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><?php echo $icons[$state]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG paths above ?></svg></span>
    <h1><?php echo esc_html($title); ?></h1>
    <p><?php echo esc_html($text); ?></p>
    <?php if ('ask' === $state && $action !== '') { ?>
        <form method="post" action="<?php echo esc_url($action); ?>"><button type="submit" class="wjp-us-btn"><?php echo esc_html__('Unsubscribe', 'wp-job-portal'); ?></button></form>
    <?php } ?>
    <a class="wjp-us-back" href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html__('Back To Site', 'wp-job-portal'); ?></a>
</main>
</body>
</html>
<?php
        exit;
    }
}
