<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
?>
<?php
// 2.9.3 Elegant (owner yes, 4 Dec 2026): Jobs By Categories family, shared markup in templates/eleg-bylist.php. Standard below is unchanged.
// + Standard (owner A, 7 Dec 2026): same list, printed by templates/std-bylist.php (Jobs By Categories Standard look).
if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() || wpjobportal::$wpjobportal_theme_chk != 1) {
    $wpjobportal_bl_list = array();
    if (!empty(wpjobportal::$_data[0])) {
        foreach (wpjobportal::$_data[0] as $wpjobportal_bl_row) {
            $wpjobportal_bl_list[] = array(
                'title' => wpjobportal::wpjobportal_getVariableValue($wpjobportal_bl_row->title),
                'url' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'jobs', 'jobtype' => $wpjobportal_bl_row->alias)),
                'count' => (int) $wpjobportal_bl_row->totaljobs,
            );
        }
    }
    if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
        WPJOBPORTALincluder::getTemplate('templates/eleg-bylist', array('wpjobportal_kind' => 'type', 'wpjobportal_items' => $wpjobportal_bl_list, 'wpjobportal_showcount' => !empty(wpjobportal::$_data['config']['jobtype_numberofjobs']), 'wpjobportal_perrow' => wpjobportal::$_data['config']['jobtype_per_row']));
    } else {
        WPJOBPORTALincluder::getTemplate('templates/std-bylist', array('wpjobportal_kind' => 'type', 'wpjobportal_items' => $wpjobportal_bl_list, 'wpjobportal_showcount' => !empty(wpjobportal::$_data['config']['jobtype_numberofjobs']), 'wpjobportal_perrow' => wpjobportal::$_data['config']['jobtype_per_row']));
    }
    return;
}
?>
<div class="wjportal-main-up-wrapper">
<?php
if(!WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_module'=>'job'))){
    return;
}
?>   
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <div class="wjportal-page-header">
            <?php
                WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module'=>'job','wpjobportal_layout'=>'jobtype'));
            ?>
        </div>
        <div class="wjportal-by-type-wrp wjportal-by-types-wrp">
            <?php
                $wpjobportal_number = 3;
                if(wpjobportal::$_data['config']['jobtype_per_row'] != ''){ // to handle float value in configuration
                    $wpjobportal_number = ceil(wpjobportal::$_data['config']['jobtype_per_row']);
                }

                if ($wpjobportal_number < 1 || $wpjobportal_number > 100) {
                    $wpjobportal_number = 3; // by default set to 3
                }
                $wpjobportal_width = 100 / $wpjobportal_number;
                $wpjobportal_count = 0;
                if (isset(wpjobportal::$_data[0]) && !empty(wpjobportal::$_data[0])) {
                    foreach (wpjobportal::$_data[0] AS $wpjobportal_jobsBytype) {
                        if (($wpjobportal_count % $wpjobportal_number) == 0) {
                            if ($wpjobportal_count == 0)
                                echo '<div class="wjportal-type-row-wrapper">';
                            else
                                echo '</div><div class="wjportal-type-row-wrapper">';
                        }
                        ?>
                        <div class="wjportal-type-wrapper" style="width:<?php echo esc_attr($wpjobportal_width); ?>%;">
                            <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'jobtype'=>$wpjobportal_jobsBytype->alias))); ?>" title="<?php echo esc_attr(wpjobportal::wpjobportal_getVariableValue($wpjobportal_jobsBytype->title)); ?>">
                                <span class="wjportal-type-title">
                                    <?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_jobsBytype->title)); ?>
                                </span>
                                <?php if(wpjobportal::$_data['config']['jobtype_numberofjobs']){ ?>
                                    <span class="wjportal-type-num">
                                        <?php echo esc_html($wpjobportal_jobsBytype->totaljobs); ?>
                                    </span>
                                <?php } ?>
                            </a>
                        </div>
                    <?php
                    $wpjobportal_count++;
                }
                echo '</div>';
                }
            else {
                WPJOBPORTALlayout::getNoRecordFound();?>
            <?php }
            ?>
        </div>
    </div>	
</div>
