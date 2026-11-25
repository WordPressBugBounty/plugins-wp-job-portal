<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALpagination {

    static $_limit;
    static $_offset;
    static $_currentpage;

    static function setLimit($limit){
        if(is_numeric($limit))
            self::$_limit = $limit;
    }

    static function getLimit(){
        return (int) self::$_limit;
    }

    /**
     * The row offset for the current page.
     *
     * Cast, like getLimit(), so a caller concatenating it into SQL cannot end
     * up interpolating null.
     *
     * @return int
     */
    static function getOffset(){
        return max(0, (int) self::$_offset);
    }

    /**
     * Give the page window a value, whatever else happens.
     *
     * @return void
     */
    static function ensureWindow(){
        if(!self::getLimit()){
            $wpjobportal_limit = isset(wpjobportal::$_configuration['pagination_default_page_size'])
                ? wpjobportal::$_configuration['pagination_default_page_size']
                : '';
            self::setLimit($wpjobportal_limit !== '' && is_numeric($wpjobportal_limit) ? ceil($wpjobportal_limit) : 10);
        }

        if(!is_numeric(self::$_offset)){
            self::$_offset = 0;
        }
    }


    static function getPagination($wpjobportal_total,$wpjobportal_searchlayout = null,$is_possible_ajax_call = 0){
        // Establish the window before deciding whether there is anything to
        // paginate. This used to return first, and a caller whose count query
        // returned nothing - a failed query, a missing table - then built its
        // next query with both statics still unset, producing "LIMIT , " and a
        // SQL syntax error on top of whatever had already gone wrong.
        self::ensureWindow();
        // Admin lists (2026-11 design): "Rows per page" in the list footer sends per=10|20|50|100.
        if (is_admin() && isset($_GET['per']) && in_array((string) wp_unslash($_GET['per']), array('10', '20', '50', '100'), true)) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display setting only
            self::setLimit((int) $_GET['per']);
        }

        if(!is_numeric($wpjobportal_total)) return false;
        $wpjobportal_maybe_page_num = 0;
        if(!empty(wpjobportal::$_data['sanitized_args']) && !empty(wpjobportal::$_data['sanitized_args']['backlink_pagenum'])){
            $wpjobportal_maybe_page_num = wpjobportal::$_data['sanitized_args']['backlink_pagenum'];
            $wpjobportal_pagenum = $wpjobportal_maybe_page_num;
        }
        if($wpjobportal_maybe_page_num == 0){
            $wpjobportal_pagenum = absint(wpjobportal::wpjobportal_sanitizeData(WPJOBPORTALrequest::getVar('pagenum','get',1)));
        }
        if(!self::getLimit()){
            $limit = wpjobportal::$_configuration['pagination_default_page_size'];
            if($limit != ''){
                $limit = ceil(wpjobportal::$_configuration['pagination_default_page_size']);
            }else{
                $limit = 10;
            }
            self::setLimit($limit); // number of rows in page
        }
        // 2.9.2: page 1 at least. A non-numeric pagenum (absint() gives 0) made the offset -10, and every
        // list then failed with an SQL error ("LIMIT -10, 10") that anyone could cause with a link.
        $wpjobportal_pagenum = max(1, absint($wpjobportal_pagenum));
        self::$_offset = ( $wpjobportal_pagenum - 1 ) * self::$_limit;
        self::$_currentpage = $wpjobportal_pagenum;
        $wpjobportal_num_of_pages = ceil($wpjobportal_total / self::$_limit);
        $wpjobportal_result = '';
        if(is_admin() && $is_possible_ajax_call == 0){
            $wpjobportal_result = paginate_links(array(
                'base' => add_query_arg('pagenum', '%#%'),
                'format' => '',
                'prev_next' => true,
                'prev_text' => esc_html(__('Previous', 'wp-job-portal')),
                'next_text' => esc_html(__('Next', 'wp-job-portal')),
                'total' => $wpjobportal_num_of_pages,
                'current' => $wpjobportal_pagenum,
                'add_args' => false,
            ));
        }else{
            if(wpjobportal::$wpjobportal_theme_chk == 1) {
                $wpjobportal_links = paginate_links( array(
                    'type' => 'array',
                    'base' => add_query_arg('pagenum', '%#%'),
                    'format' => '',
                    'prev_next' => true,
                    'prev_text' => esc_html(__('Previous', 'wp-job-portal')),
                    'total' => $wpjobportal_num_of_pages,
                    'current' => $wpjobportal_pagenum,
                    'next_text' => esc_html(__('Next', 'wp-job-portal')),
                    'add_args' => false,
                ));
                if(!empty($wpjobportal_links) && is_array($wpjobportal_links)){
                    $wpjobportal_result = '<ul class="pagination pagination-lg">';
                    foreach($wpjobportal_links AS $wpjobportal_link){
                        if(wpjobportalphplib::wpJP_strstr($wpjobportal_link, 'current')){
                            $wpjobportal_result .= '<li class="active">'.$wpjobportal_link.'</li>';
                        }else{
                            $wpjobportal_result .= '<li>'.$wpjobportal_link.'</li>';
                        }
                    }
                    $wpjobportal_result .= '</ul>';
                }
            }else{
                if($wpjobportal_searchlayout != null && get_option( 'permalink_structure' ) != ""){
                    $layargs = add_query_arg(array('pagenum'=>'%#%' , 'wpjobportallay'=>$wpjobportal_searchlayout));
                }else{
                    $layargs = add_query_arg(array('pagenum'=>'%#%'));
                }
                $wpjobportal_result = paginate_links(array(
                            'base' => $layargs,
                            'format' => '',
                            'prev_next' => true,
                            'prev_text' => esc_html(__('Previous', 'wp-job-portal')),
                            'next_text' => esc_html(__('Next', 'wp-job-portal')),
                            'total' => $wpjobportal_num_of_pages,
                            'current' => $wpjobportal_pagenum,
                            'add_args' => false,
                        ));
           }

        }
        return $wpjobportal_result;
    }

    static function isLastOrdering($wpjobportal_total, $wpjobportal_pagenum) {
        $wpjobportal_maxrecord = $wpjobportal_pagenum * wpjobportal::$_configuration['pagination_default_page_size'];
        if ($wpjobportal_maxrecord >= $wpjobportal_total)
            return false;
        else
            return true;
    }

}

?>
