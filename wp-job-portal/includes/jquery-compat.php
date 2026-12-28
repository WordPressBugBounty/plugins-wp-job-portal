<?php
if (!defined('ABSPATH'))
    die('Restricted Access');

/*
 * jQuery 4 (WordPress plans to ship it) removed helpers that the plugin, its add-ons and the libraries it ships still use:
 * $.trim, $.parseJSON, $.isArray, $.isFunction, $.type... Without them forms, date pickers and popups stop working.
 * This puts them back exactly as jQuery 3 had them, and only when jQuery has none of its own, so nothing changes with
 * jQuery 3 or with jQuery Migrate. A script without a file, loaded as part of "jquery" right after jQuery itself: it runs
 * before every script that needs jQuery, and WordPress keeps joining its admin scripts into one file.
 */
function wpjobportal_jquery_compat_script() {
    return '(function($){if(!$){return;}var o={'
        . 'trim:function(t){return t==null?"":(t+"").replace(/^[\s\uFEFF\xA0]+|[\s\uFEFF\xA0]+$/g,"");},'
        . 'parseJSON:function(t){return JSON.parse(t+"");},'
        . 'isArray:Array.isArray,'
        . 'isFunction:function(f){return typeof f==="function"&&typeof f.nodeType!=="number"&&typeof f.item!=="function";},'
        . 'isNumeric:function(n){var t=typeof n;return(t==="number"||t==="string")&&!isNaN(n-parseFloat(n));},'
        . 'isWindow:function(w){return w!=null&&w===w.window;},'
        . 'type:function(v){if(v==null){return v+"";}var t=typeof v;if(t!=="object"&&t!=="function"){return t;}var c=Object.prototype.toString.call(v).slice(8,-1);return/^(Boolean|Number|String|Function|Array|Date|RegExp|Object|Error|Symbol)$/.test(c)?c.toLowerCase():"object";},'
        . 'now:Date.now,'
        . 'camelCase:function(s){return(s+"").replace(/^-ms-/,"ms-").replace(/-([a-z])/g,function(a,l){return l.toUpperCase();});},'
        . 'nodeName:function(e,n){return !!e.nodeName&&e.nodeName.toLowerCase()===(n+"").toLowerCase();}'
        . '};for(var k in o){if(typeof $[k]!=="function"){$[k]=o[k];}}})(window.jQuery);';
}

function wpjobportal_jquery_compat( $wpjobportal_scripts = null ) {
    if ( ! ( $wpjobportal_scripts instanceof WP_Scripts ) ) {
        if ( ! isset( $GLOBALS['wp_scripts'] ) || ! ( $GLOBALS['wp_scripts'] instanceof WP_Scripts ) ) {
            return; // not made yet: the wp_default_scripts action below runs when it is
        }
        $wpjobportal_scripts = $GLOBALS['wp_scripts'];
    }
    if ( isset( $wpjobportal_scripts->registered['wpjobportal-jquery-compat'] ) || ! isset( $wpjobportal_scripts->registered['jquery'], $wpjobportal_scripts->registered['jquery-core'] ) ) {
        return;
    }
    $wpjobportal_scripts->add( 'wpjobportal-jquery-compat', false, array( 'jquery-core' ), '1' );
    $wpjobportal_scripts->add_inline_script( 'wpjobportal-jquery-compat', wpjobportal_jquery_compat_script(), 'after' );
    $wpjobportal_scripts->registered['jquery']->deps[] = 'wpjobportal-jquery-compat';
}
add_action( 'wp_default_scripts', 'wpjobportal_jquery_compat', 11 );
add_action( 'init', 'wpjobportal_jquery_compat', 0 ); // when another plugin made the script list before this one was loaded
