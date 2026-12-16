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
            $wpjobportal_bl_title = wpjobportal::wpjobportal_getVariableValue($wpjobportal_bl_row->cityname);
            if (wpjobportal::$_configuration['jobsbycities_countryname'] == 1) {
                $wpjobportal_bl_title .= ', ' . wpjobportal::wpjobportal_getVariableValue($wpjobportal_bl_row->countryname);
            }
            $wpjobportal_bl_list[] = array(
                'title' => $wpjobportal_bl_title,
                'url' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => 'job', 'wpjobportallt' => 'jobs', 'city' => $wpjobportal_bl_row->cityid)),
                'count' => (int) $wpjobportal_bl_row->totaljobs,
            );
        }
    }
    if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled()) {
        WPJOBPORTALincluder::getTemplate('templates/eleg-bylist', array('wpjobportal_kind' => 'city', 'wpjobportal_items' => $wpjobportal_bl_list, 'wpjobportal_showcount' => !empty(wpjobportal::$_configuration['jobsbycities_jobcount']), 'wpjobportal_perrow' => wpjobportal::$_configuration['jobcity_per_row']));
    } else {
        WPJOBPORTALincluder::getTemplate('templates/std-bylist', array('wpjobportal_kind' => 'city', 'wpjobportal_items' => $wpjobportal_bl_list, 'wpjobportal_showcount' => !empty(wpjobportal::$_configuration['jobsbycities_jobcount']), 'wpjobportal_perrow' => wpjobportal::$_configuration['jobcity_per_row']));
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
                WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module'=>'job','wpjobportal_layout'=>'jobcities'));
            ?>
        </div>
        <div class="wjportal-by-type-wrp wjportal-by-cities-wrp">
            <?php
                $wpjobportal_number = wpjobportal::$_configuration['jobcity_per_row'];
                if ($wpjobportal_number < 1 || $wpjobportal_number > 100) {
                    $wpjobportal_number = 3; // by default set to 3
                }
                $wpjobportal_width = 100 / $wpjobportal_number;
                $wpjobportal_count = 0;
                if (isset(wpjobportal::$_data[0]) && !empty(wpjobportal::$_data[0])) {
                    foreach (wpjobportal::$_data[0] AS $wpjobportal_jobsBycity) {
                        if (($wpjobportal_count % $wpjobportal_number) == 0) {
                            if ($wpjobportal_count == 0)
                                echo '<div class="wjportal-type-row-wrapper">';
                            else
                                echo '</div><div class="wjportal-type-row-wrapper">';
                        }
                        ?>
                        <div class="wjportal-type-wrapper" style="width:<?php echo esc_attr($wpjobportal_width); ?>%;">
                            <a href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'city'=>$wpjobportal_jobsBycity->cityid))); ?>" title="<?php echo esc_attr(wpjobportal::wpjobportal_getVariableValue($wpjobportal_jobsBycity->cityname)); ?>">
                                <span class="wjportal-type-title">
                                    <?php
                                        if(wpjobportal::$_configuration['jobsbycities_countryname'] == 1){
                                            echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_jobsBycity->cityname)).', '.esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_jobsBycity->countryname));
                                        }else{
                                            echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_jobsBycity->cityname));
                                        }
                                    ?>
                                </span>
                                <?php if(wpjobportal::$_configuration['jobsbycities_jobcount']){ ?>
                                    <span class="wjportal-type-num">
                                        <?php echo esc_html($wpjobportal_jobsBycity->totaljobs); ?>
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
