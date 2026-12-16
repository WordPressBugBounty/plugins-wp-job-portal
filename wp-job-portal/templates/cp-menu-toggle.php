<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * 2.9.4 Dashboard Menu button (owner, 7 Dec 2026), job seeker and employer, Elegant and Standard. Where the menu stacks
 * (Elegant under 900px, Standard under 1080px) it was drawn after the whole screen - about 3,660px down the dashboard on
 * a phone. The button sits at the top and opens / closes the menu there; the screen still comes first.
 * Without JavaScript the button stays hidden and the menu stays where it was. Needs the menu as #wjportal-cp-menu.
 */
?>
<button type="button" class="wjportal-cp-menu-toggle" aria-expanded="false" aria-controls="wjportal-cp-menu" hidden>
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
    <span class="wjportal-cp-menu-toggle-text"><?php echo esc_html__('Menu', 'wp-job-portal'); ?></span>
    <svg class="wjportal-cp-menu-toggle-chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>
</button>
<?php
wp_register_script('wpjobportal-cp-menu-toggle', '', array(), WPJOBPORTAL_VERSION, true);
wp_enqueue_script('wpjobportal-cp-menu-toggle');
wp_add_inline_script('wpjobportal-cp-menu-toggle', '(function () {
    var btn = document.querySelector(".wjportal-cp-menu-toggle");
    var menu = document.getElementById("wjportal-cp-menu");
    if (!btn || !menu || !btn.parentNode) { return; }
    var wrap = btn.parentNode;
    btn.hidden = false;
    wrap.classList.add("wjportal-cp-has-toggle");
    function setOpen(open) {
        btn.setAttribute("aria-expanded", open ? "true" : "false");
        wrap.classList.toggle("wjportal-cp-menu-open", open);
    }
    btn.addEventListener("click", function () {
        setOpen(btn.getAttribute("aria-expanded") !== "true");
    });
    menu.addEventListener("keydown", function (e) {
        if ((e.key === "Escape" || e.key === "Esc") && btn.getAttribute("aria-expanded") === "true" && btn.offsetParent !== null) {
            setOpen(false);
            btn.focus();
        }
    });
})();');
