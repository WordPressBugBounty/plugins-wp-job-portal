<?php if (!defined('ABSPATH')) die('Restricted Access');

wp_register_script( 'wpjobportal-inline-handle', '', array(), WPJOBPORTAL_VERSION, false );
wp_enqueue_script( 'wpjobportal-inline-handle' );

if(wpjobportal::$wpjobportal_theme_chk == 1){
?>
<?php

    $wpjobportal_inline_js_script = "
        var ajaxurl = \"". esc_url_raw(admin_url('admin-ajax.php')) ."\";
        function addTouchEvent(){
             jQuery('div.'+common.theme_chk_prefix+'-by-category-wrp').on('touchstart', function (e) {
                'use strict'; //satisfy code inspectors
                var link = jQuery(this); //preselect the link
                if (link.hasClass('touch')) {
                    return true;
                }else {
                    jQuery('div.'+common.theme_chk_prefix+'-by-category-wrp').not(this).removeClass('touch');
                    link.addClass('touch');
                    jQuery('div.'+common.theme_chk_prefix+'-by-category-wrp').not(jQuery(this).parents()).find('div.'+common.theme_chk_prefix+'-by-sub-category').slideUp('slow');
                    jQuery(this).find('div.'+common.theme_chk_prefix+'-by-sub-category').slideDown('slow');
                    e.preventDefault();
                    return false; //extra, and to make sure the function has consistent return points
                }
            });
            jQuery('div.'+common.theme_chk_prefix+'-by-category-wrp').hover(function(){
                jQuery(this).find('div.'+common.theme_chk_prefix+'-by-sub-category').slideDown('slow');
            },function(){
                jQuery(this).find('div.'+common.theme_chk_prefix+'-by-sub-category').slideUp('slow');
            });
        }
        function attachClosePopup() {
            jQuery('i.'+common.theme_chk_prefix+'-popup-close-icon, div#'+common.theme_chk_prefix+'-popup-background').click(function(){
                jQuery('div.'+common.theme_chk_prefix+'-popup-wrp').slideUp('slow');
                setTimeout(function () {
                    jQuery('div#'+common.theme_chk_prefix+'-popup-background').hide();
                }, 700);
            });
        }
        function getPopupAjax(category,categorytitle){
            jQuery('div.'+common.theme_chk_prefix+'-by-sub-category').hide();
            var page_id = '". wpjobportal::wpjobportal_getPageid()."';
            jQuery.post(ajaxurl, {action: 'wpjobportal_ajax', wpjobportalme: 'category', task: 'getsubcategorypopup', category: category, page_id:page_id, '_wpnonce':'". esc_attr(wp_create_nonce("get-subcategory-popup"))."'}, function (data) {
                if (data) {
                    jQuery('div.'+common.theme_chk_prefix+'-popup-wrp div.'+common.theme_chk_prefix+'-popup-cnt-wrp h1.'+common.theme_chk_prefix+'-popup-heading').text(categorytitle);
                    jQuery('div#'+common.theme_chk_prefix+'-popup-background').show();
                    jQuery('div.'+common.theme_chk_prefix+'-popup-wrp div.'+common.theme_chk_prefix+'-popup-cnt-wrp div.'+common.theme_chk_prefix+'-popup-contentarea').html(data);
                    jQuery('div.'+common.theme_chk_prefix+'-popup-wrp').show();
                    addTouchEvent();
                    attachClosePopup();
                }
            });
        }
        jQuery(document).ready(function(){
            addTouchEvent();
        });
    ";
    wp_add_inline_script( 'wpjobportal-inline-handle', $wpjobportal_inline_js_script );
?>

<?php
}else{
?>
<?php

    $wpjobportal_inline_js_script = "
        var ajaxurl = \"". esc_url_raw(admin_url('admin-ajax.php')) ."\";
        function addTouchEvent(){
            jQuery('div.wjportal-by-category-wrp').on('touchstart', function (e) {
                'use strict'; //satisfy code inspectors
                var link = jQuery(this); //preselect the link
                if (link.hasClass('touch')) {
                    return true;
                }else {
                    jQuery('div.wjportal-by-category-wrp').not(this).removeClass('touch');
                    link.addClass('touch');
                    jQuery('div.wjportal-by-category-wrp').not(jQuery(this).parents()).find('div.wjportal-by-sub-catagory').slideUp('slow');
                    jQuery(this).find('div.wjportal-by-sub-catagory').slideDown('slow');
                    e.preventDefault();
                    return false; //extra, and to make sure the function has consistent return points
                }
            });
            jQuery('div.wjportal-by-category-wrp').hover(function(){
                jQuery(this).find('div.wjportal-by-sub-catagory').slideDown(150);
            },function(){
                jQuery(this).find('div.wjportal-by-sub-catagory').slideUp(150);
            });
        }
        function attachClosePopup() {
            jQuery('img#wjportal-popup-close-btn,div#wjportal-popup-background').click(function(){
                jQuery('div#wpjobportal-search-popup,div#wjportal-listpopup').slideUp('slow');
                setTimeout(function () {
                    jQuery('div#wjportal-popup-background').hide();
                }, 700);
            });
        }
        function getPopupAjax(category,categorytitle){
            jQuery('div.wjportal-by-sub-catagory').hide();
            var page_id = '". wpjobportal::wpjobportal_getPageid()."';
            jQuery.post(ajaxurl, {action: 'wpjobportal_ajax', wpjobportalme: 'category', task: 'getsubcategorypopup', category: category, page_id:page_id, '_wpnonce':'". esc_attr(wp_create_nonce("get-subcategory-popup"))."'}, function (data) {
                if (data) {
                    jQuery('div#wjportal-listpopup div.wjportal-popup-title span.wjportal-popup-title2').text(categorytitle);
                    jQuery('div#wjportal-popup-background').show();
                    jQuery('div#wjportal-listpopup div.wjportal-popup-contentarea').html(data);
                    // 2.9.3 Standard: counts as plain numbers in the popup too (the server sends them in brackets)
                    jQuery('div#wjportal-listpopup .wjportal-by-category-item-number').each(function(){ var t = jQuery(this); t.text(jQuery.trim(t.text().replace(/[()]/g, ''))); });
                    jQuery('div#wjportal-listpopup').show();
                    addTouchEvent();
                    attachClosePopup();
                }
            });
        }
        jQuery(document).ready(function(){
            addTouchEvent();
        });
    ";
    wp_add_inline_script( 'wpjobportal-inline-handle', $wpjobportal_inline_js_script );
?>

<?php } ?>
<?php
// 2.9.3 Elegant design: script shared with Resume By Categories (templates/eleg-bycategories.php).
if (wpjobportal::$wpjobportal_theme_chk != 1 && WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
    WPJOBPORTALincluder::getTemplate('templates/eleg-bycategories', array('wpjobportal_part' => 'script', 'wpjobportal_kind' => 'job'));
}
?>
<?php
// 2.9.3 Standard design (board 13, owner A 3 Dec 2026): "Find a category" filters the tiles by their name and their
// subcategory names; a card shows when nothing matches.
if (wpjobportal::$wpjobportal_theme_chk != 1 && !WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
    $wpjobportal_catstd_js = "
        jQuery(function ($) {
            var page = $('.wjportal-catpage-std');
            if (!page.length) { return; }
            var tiles = page.find('.wjportal-by-categories-main-wrp > .wjportal-by-categories-row-wrp > .wjportal-by-category-wrp');
            var none = page.find('.wjportal-cat-nomatch');
            page.find('.wjportal-cat-search-input').on('input', function () {
                var q = $.trim(this.value).toLowerCase(), shown = 0;
                tiles.each(function () {
                    var names = $(this).find('.wjportal-by-category-item-title').map(function () { return $(this).text(); }).get().join(' ').toLowerCase();
                    var hit = q === '' || names.indexOf(q) !== -1;
                    $(this).toggle(hit);
                    if (hit) { shown++; }
                });
                none.prop('hidden', shown > 0);
            });
        });
    ";
    wp_add_inline_script('wpjobportal-inline-handle', $wpjobportal_catstd_js);
}
?>
