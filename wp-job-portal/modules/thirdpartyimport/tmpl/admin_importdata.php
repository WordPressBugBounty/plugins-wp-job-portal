<?php
if (!defined('ABSPATH'))
die('Restricted Access');
?>
<!-- main wrapper -->
<div id="wpjobportaladmin-wrapper">
    <div id="wpjobportaladmin-leftmenu">
        <?php  WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <?php
            $wpjobportal_msgkey = WPJOBPORTALincluder::getJSModel('thirdpartyimport')->getMessagekey();
            WPJOBPORTALMessages::getLayoutMessage($wpjobportal_msgkey);
        ?>
        <?php WPJOBPORTAL_Admin_List_UI::legacy_top(); ?>
        <!-- top head -->
        <?php WPJOBPORTALincluder::getTemplate('templates/admin/pagetitle',array('wpjobportal_module' => 'thirdpartyimport' , 'wpjobportal_layouts' => 'importdata')); ?>
        <!-- page content -->
        <div id="wpjobportal-admin-wrapper" class="wpjobportal-importdata-adddons-main-wrap">
            <?php
                $wpjobportal_count_for = wpjobportal::$_data['count_for'];
                $wpjobportal_entity_counts = [];
                if($wpjobportal_count_for > 0 &&  !empty(wpjobportal::$_data['entity_counts'])){
                    $wpjobportal_entity_counts = wpjobportal::$_data['entity_counts'];
                }
                //echo '<pre>';print_r($wpjobportal_entity_counts);echo '</pre>';

                // plugins for which we support importing data
                $wpjobportal_plguins_array = [];

                // plugin data
                // $wpjobportal_plguins_array['dummp_plgn'] = [];
                // $wpjobportal_plguins_array['dummp_plgn']['name'] = esc_html(__('Dummy Plugin','wp-job-portal'));
                // $wpjobportal_plguins_array['dummp_plgn']['path'] = "dummy-manager/dummy-manager.php"; // needed to check if plugin is active
                // $wpjobportal_plguins_array['dummp_plgn']['internalid'] = 2; // value used to identfy the plugin

                // plugin data
                $wpjobportal_plguins_array['wp_job_manager'] = [];
                $wpjobportal_plguins_array['wp_job_manager']['name'] = esc_html(__('WP Job Manager','wp-job-portal'));
                $wpjobportal_plguins_array['wp_job_manager']['path'] = "wp-job-manager/wp-job-manager.php";  // needed to check if plugin is active
                $wpjobportal_plguins_array['wp_job_manager']['internalid'] = 1; // value used to identfy the plugin

                // 2.9.5: Simple Job Board and HireZoot (formerly WP Job Openings)
                $wpjobportal_plguins_array['simple_job_board'] = array('name' => 'Simple Job Board', 'path' => 'simple-job-board/simple-job-board.php', 'internalid' => 2);
                $wpjobportal_plguins_array['hirezoot'] = array('name' => 'HireZoot (WP Job Openings)', 'path' => 'wp-job-openings/wp-job-openings.php', 'internalid' => 3);
                $wpjobportal_plguins_array['job_postings'] = array('name' => 'Job Postings', 'path' => 'job-postings/job-postings.php', 'internalid' => 4);

                // plugin data
                // $wpjobportal_plguins_array['dummp_plgn2'] = [];
                // $wpjobportal_plguins_array['dummp_plgn2']['name'] = esc_html(__('Dummy Plugin 2','wp-job-portal'));
                // $wpjobportal_plguins_array['dummp_plgn2']['path'] = "dummy-manager/dummy-manager.php"; // needed to check if plugin is active
                // $wpjobportal_plguins_array['dummp_plgn2']['internalid'] = 3; // value used to identfy the plugin


            foreach ($wpjobportal_plguins_array as $plugin) {
                // check if Plugin is active
                if($wpjobportal_count_for != $plugin['internalid']){
                    $wpjobportal_extr_clss = 'wpjobportal-plugin-notinstalled';
                    if ( is_plugin_active( $plugin['path'] ) ) {
                        $wpjobportal_extr_clss = '';
                    }
                ?>
                    <div class="wpjobportal-plugins-imprt-datasec <?php echo esc_attr($wpjobportal_extr_clss);?>">
                        <span class="wpjobportal-plugins-imprt-data-plgnnme"><?php echo esc_html($plugin['name']); ?>
                            <?php if ($wpjobportal_extr_clss != '') : ?>
                                <span class="wjim-help"><?php
                                    /* translators: %s: name of the other job plugin */
                                    echo esc_html(sprintf(__('Install and activate %s to bring its jobs, companies and resumes over.', 'wp-job-portal'), $plugin['name']));
                                ?></span>
                            <?php endif; ?>
                        </span>
                        <?php if($wpjobportal_extr_clss != ''){ ?>
                            <span class="wjim-status"><?php echo esc_html__('Not Installed', 'wp-job-portal'); ?></span>
                        <?php }else{ ?>
                            <a class="wpjobportal-plugins-imprt-databtn" href="<?php echo esc_url_raw(admin_url("admin.php?page=wpjobportal_thirdpartyimport&wpjobportallt=importdata&selected_plugin=".$plugin['internalid'])); ?>" title="<?php echo esc_attr(__('Fetch Data','wp-job-portal')); ?>"><?php echo esc_html(__('Fetch Data','wp-job-portal')); ?></a>
                        <?php } ?>
                    </div>
                <?php
                }else{
                    if(!empty($wpjobportal_entity_counts)){ ?>
                        <div class="wpjobportal-singleplugin-imprt-data-sec">
                            <span class="wpjobportal-singleplugin-imprt-datatitle"><?php echo esc_html($plugin['name']); ?></span>


                            <?php foreach ($wpjobportal_entity_counts as $wpjobportal_entity_name => $wpjobportal_entity_val) {
                                $wpjobportal_entity_name = ucwords(str_replace('_', ' ', $wpjobportal_entity_name));
                                $wpjobportal_extr_clss = '';
                                if($wpjobportal_entity_name == "Tags"){
                                    if(!in_array('tag', wpjobportal::$_active_addons)){
                                        $wpjobportal_extr_clss = 'wpjobportal-singleplugin-imprt-data-addonnot-instllwrp';
                                    }
                                }
                            ?>
                                <div class="wpjobportal-singleplugin-imprt-datadisc <?php echo esc_attr($wpjobportal_extr_clss);?>">
                                    <?php echo esc_html($wpjobportal_entity_val).'&nbsp;'.esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_entity_name)).'&nbsp;'.esc_html(__('found','wp-job-portal'));

                                    if($wpjobportal_entity_name == "Resumes"){
                                        if(!in_array('advanceresumebuilder', wpjobportal::$_active_addons)){
                                         ?>
                                            <br>
                                            <span class="wpjobportal-import-data-addon-message"><?php echo esc_html(__('Advanced Resume Builder Addon missing, resume sections data will not be imported!','wp-job-portal')); ?></span>
                                            <?php
                                        }
                                    }
                                    if($wpjobportal_extr_clss != ''){ ?>
                                    <span class="wpjobportal-singleplugin-imprt-data-addonnot-instll">
                                        <img class="wpjobportal-plugins-imprterror-image" alt="<?php echo esc_attr(__('Icons','wp-job-portal')); ?>" src="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL); ?>includes/images/imprt-icon.png" />
                                        <?php echo esc_html(__('Addon not installed please install addon first.','wp-job-portal')); ?>

                                    </span> <?php
                                    } ?>
                                </div>
                                <?php
                            } ?>
                            <div class="wpjobportal-singleplugin-imprt-databtn-wrp">
                                    <a class="wpjobportal-singleplugin-imprt-databtn" title="<?php echo esc_attr(__('Import Data','wp-job-portal')); ?>" href="<?php echo esc_url_raw(wp_nonce_url(admin_url("admin.php?page=wpjobportal_thirdpartyimport&task=importjobmanagerdata&action=wpjobportaltask&selected_plugin=".$plugin['internalid']),'wpjobportal_job_manager_import_nonce')) ?>"><?php echo esc_html(__('Import Data','wp-job-portal')); ?></a>
                            </div>
                        </div><?php
                    }
                }
            }

            // 2.9.5: jobs from a CSV file - a spreadsheet, a hosted job board's export, or a plugin not listed above
            $wpjobportal_csv_limit = min(5242880, (int) wp_max_upload_size());
            ?>
            <form class="wpjobportal-plugins-imprt-datasec wjim-csv" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_thirdpartyimport&task=importcsv&action=wpjobportaltask')); ?>">
                <div class="wjim-csv-text">
                    <h2 class="wpjobportal-plugins-imprt-data-plgnnme"><?php echo esc_html__('Import jobs from a CSV file', 'wp-job-portal'); ?></h2>
                    <p class="wjim-help"><?php echo esc_html__('For jobs in a spreadsheet, another job board, or a plugin not listed above: save them as a CSV file with one job per row and the column names in the first row.', 'wp-job-portal'); ?>
                        <a href="<?php echo esc_url(WPJOBPORTAL_PLUGIN_URL . 'includes/sample-data/wp-job-portal-jobs-sample.csv'); ?>" download><?php echo esc_html__('Download the sample file', 'wp-job-portal'); ?></a></p>
                    <details class="wjim-csv-columns">
                        <summary><?php echo esc_html__('Columns', 'wp-job-portal'); ?></summary>
                        <p><code>title</code>, <code>description</code>, <code>company</code>, <code>company_website</code>, <code>category</code>, <code>job_type</code>, <code>location</code>, <code>workplace</code>, <code>salary_min</code>, <code>salary_max</code>, <code>salary_currency</code>, <code>salary_period</code>, <code>positions</code>, <code>status</code>, <code>start_date</code>, <code>end_date</code>, <code>apply_url</code>, <code>reference</code>, <code>tags</code></p>
                        <ul>
                            <li><?php echo esc_html__('Only the title is required. Columns with other names are left out.', 'wp-job-portal'); ?></li>
                            <li><?php echo esc_html__('Companies, categories and job types are matched by name and added when missing. Cities must already be in WP Job Portal; write "City, Country" when a name is in more than one country, separate several places with |, and write Remote for remote jobs.', 'wp-job-portal'); ?></li>
                            <li><?php echo esc_html__('Importing the same file again skips the jobs it brought over before.', 'wp-job-portal'); ?></li>
                        </ul>
                    </details>
                </div>
                <div class="wjim-csv-action">
                    <label class="screen-reader-text" for="wpjobportal_csv"><?php echo esc_html__('CSV file', 'wp-job-portal'); ?></label>
                    <input type="file" id="wpjobportal_csv" name="wpjobportal_csv" accept=".csv,.txt,text/csv" required>
                    <span class="wjim-csv-limit"><?php
                        /* translators: 1: the largest file allowed, e.g. "5 MB", 2: the most rows, e.g. "5,000" */
                        echo esc_html(sprintf(__('Up to %1$s and %2$s rows.', 'wp-job-portal'), size_format($wpjobportal_csv_limit), number_format_i18n(5000)));
                    ?></span>
                    <?php wp_nonce_field('wpjobportal_job_manager_import_nonce'); ?>
                    <button type="submit" class="wpjobportal-singleplugin-imprt-databtn"><?php echo esc_html__('Import Jobs', 'wp-job-portal'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php

/*

<div class="wpjobportal-singleplugin-imprt-datadisc wpjobportal-singleplugin-imprt-data-addonnot-instllwrp">
                                <?php echo esc_html(__('10254 Departments found','wp-job-portal')); ?>

                            </div>

*/

?>
