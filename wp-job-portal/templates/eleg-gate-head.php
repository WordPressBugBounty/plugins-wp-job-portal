<?php
if (!defined('ABSPATH')) die('Restricted Access');
/**
 * 2.9.3 Elegant (4 Dec 2026, visitor loop): a page that stops with a message ("You are not logged in", "not allowed")
 * still shows its page head - "< Dashboard", the heading - with the message under it, like My Resumes / My Jobs.
 * 7 Dec 2026 (owner A): also used by the same pages in Standard (not the bundled theme); .wjportal-gate-wrap lets style.css
 * draw the Standard 2px line under the head.
 * Without it the WordPress page title of the parent page ("Employer") showed above a bare message box.
 *
 * Args:
 *   wpjobportal_module        module name passed to templates/header (the check that may stop the page)
 *   wpjobportal_title_module  templates/pagetitle module
 *   wpjobportal_title_layout  templates/pagetitle layout
 * Returns true when the page may go on (header output already printed), false when it stopped: the head and the message
 * are printed and .wjportal-main-wrapper is closed; the caller closes its own .wjportal-main-up-wrapper and returns.
 */
ob_start();
$wpjobportal_gh_ok = WPJOBPORTALincluder::getTemplate('templates/header', array('wpjobportal_module' => $wpjobportal_module));
$wpjobportal_gh_out = ob_get_clean();
if ($wpjobportal_gh_ok) {
    echo $wpjobportal_gh_out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/header output, escaped there
    return true;
}
?>
<div class="wjportal-main-wrapper wjportal-clearfix wjportal-gate-wrap">
    <div class="wjportal-page-header">
        <div class="wjportal-page-header-cnt">
            <?php
            WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back'));
            WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => $wpjobportal_title_module, 'wpjobportal_layout' => $wpjobportal_title_layout));
            ?>
        </div>
        <?php echo $wpjobportal_gh_out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates/header output, escaped there ?>
    </div>
</div>
<?php
return false;
