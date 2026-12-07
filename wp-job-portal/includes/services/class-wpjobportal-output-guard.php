<?php
if (!defined('ABSPATH')) {
    die('Restricted Access');
}

/**
 * Keeps the plugin's HTML inert after it leaves the plugin.
 *
 * 1. Shortcode text. Blocks, Elementor widgets, widget areas and second do_shortcode() passes
 *    run do_shortcode() over HTML the plugin has already drawn, so a typed value such as
 *    "[video poster=...]" in a resume title or a searched city became a live shortcode
 *    (Patchstack 42534, 42451). Every "[" and "]" in that HTML is written as &#091; / &#093;,
 *    which browsers show as brackets and do_shortcode() never reads (it turns only &#91; back).
 *    Inside <script> and <style> entities are not decoded, so there only a "[" that starts a
 *    registered shortcode is escaped, as [ (JS) or \00005b (CSS).
 *
 * 2. "< script>". wp_kses() reads "<", spaces, then a name as that element, and WPJOBPORTAL_ALLOWED_TAGS
 *    allows <script>, so a stored "< script>" (text in a browser) came out as a working <script>
 *    (Wordfence, job Duration). Before kses runs with that list, a "<" followed by white space is
 *    written as &lt;: the text a browser would have shown anyway.
 */
class WPJOBPORTAL_Output_Guard {

    public static function register() {
        add_filter('do_shortcode_tag', array(__CLASS__, 'shortcode_output'), 10, 2);
        add_filter('render_block', array(__CLASS__, 'block_output'), 10, 2);
        add_filter('elementor/widget/render_content', array(__CLASS__, 'elementor_output'), 10, 2);
        add_filter('pre_kses', array(__CLASS__, 'kses_input'), 10, 2);
    }

    public static function shortcode_output($output, $tag) {
        return (is_string($tag) && strpos($tag, 'wpjobportal') === 0) ? self::inert($output) : $output;
    }

    public static function block_output($content, $block) {
        return (is_array($block) && isset($block['blockName']) && is_string($block['blockName']) && strpos($block['blockName'], 'wpjobportal/') === 0) ? self::inert($content) : $content;
    }

    public static function elementor_output($content, $widget) {
        return (is_object($widget) && stripos(get_class($widget), 'WPJOBPORTAL') === 0) ? self::inert($content) : $content;
    }

    public static function kses_input($content, $allowed_html) {
        if (is_string($content) && defined('WPJOBPORTAL_ALLOWED_TAGS') && $allowed_html === WPJOBPORTAL_ALLOWED_TAGS && strpos($content, '<') !== false) {
            $content = preg_replace('/<(?=\s)/', '&lt;', $content);
        }
        return $content;
    }

    /** The HTML with no shortcode a later do_shortcode() pass could run. Safe to call more than once. */
    public static function inert($html) {
        if (!is_string($html) || (strpos($html, '[') === false && strpos($html, ']') === false)) {
            return $html;
        }
        $out = '';
        $pos = 0;
        $len = strlen($html);
        while ($pos < $len) {
            if (!preg_match('/<(script|style)\b/i', $html, $m, PREG_OFFSET_CAPTURE, $pos)) {
                $out .= self::text(substr($html, $pos));
                break;
            }
            $start = $m[0][1];
            $open_end = strpos($html, '>', $start);
            if ($open_end === false) {
                $out .= self::text(substr($html, $pos));
                break;
            }
            $close = stripos($html, '</' . $m[1][0], $open_end);
            $end = ($close === false) ? $len : $close;
            $out .= self::text(substr($html, $pos, $open_end + 1 - $pos));
            $out .= self::raw(substr($html, $open_end + 1, $end - $open_end - 1), strtolower($m[1][0]));
            $pos = $end;
        }
        return $out;
    }

    private static function text($html) {
        return strtr($html, array('[' => '&#091;', ']' => '&#093;'));
    }

    private static function raw($code, $kind) {
        $tags = self::tags_pattern();
        if ($tags === '' || strpos($code, '[') === false) {
            return $code;
        }
        return preg_replace('/\[(?=\[?(?:' . $tags . ')(?![\w-]))/', $kind === 'script' ? '\\\\u005b' : '\\\\00005b', $code);
    }

    private static function tags_pattern() {
        global $shortcode_tags;
        static $count = -1, $pattern = '';
        $names = is_array($shortcode_tags) ? array_keys($shortcode_tags) : array();
        if (count($names) !== $count) {
            $count = count($names);
            $pattern = implode('|', array_map(function ($name) {
                return preg_quote((string) $name, '/');
            }, $names));
        }
        return $pattern;
    }
}
