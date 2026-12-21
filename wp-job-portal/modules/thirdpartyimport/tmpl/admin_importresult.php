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
        <div id="wpjobportal-admin-wrapper">
            <?php
/*
            $wpjobportal_results_array = [
                'company' => [
                    'imported' => 10,
                    'skipped'  => 2,
                    'failed'   => 3,
                ],
                'job' => [
                    'imported' => 10,
                    'skipped'  => 2,
                    'failed'   => 3,
                ],
                'resume' => [
                    'imported' => 10,
                    'skipped'  => 2,
                    'failed'   => 3,
                ],
                'user' => [
                    'imported' => 10,
                    'skipped'  => 2,
                    'failed'   => 3,
                ],
                'jobapply' => [
                    'imported' => 10,
                    'skipped'  => 2,
                    'failed'   => 3,
                ],
                'field' => [
                    'imported' => 10,
                    'skipped'  => 2,
                    'failed'   => 3,
                ],

                'jobtype' => [
                    'imported' => 10,
                    'skipped'  => 2,
                    'failed'   => 3,
                ],
                'category' => [
                    'imported' => 10,
                    'skipped'  => 2,
                    'failed'   => 3,
                ],
                'tag' => [
                    'imported' => 10,
                    'skipped'  => 2,
                    'failed'   => 3,
                ]
            ];
*/
            // $wpjobportal_results_array = wpjobportal::$_data['import_counts'];
            $wpjobportal_results_array = get_option('wpjob_portal_import_counts');

            $wpjobportal_plugin_label = 'WP Job Manager';
            if(!empty(wpjobportal::$_data['import_for'])){
                $wpjobportal_import_for = wpjobportal::$_data['import_for'];
                if($wpjobportal_import_for == 1){
                    $wpjobportal_plugin_label = 'WP Job Manager';
                }
            }
            // 2.9.5: a CSV import also lists the rows that need a look (row number and why)
            $wpjobportal_import_notes = (int) get_option('wpjobportal_import_for', 1) == 5 ? get_option('wpjobportal_import_notes', array()) : array();
            ?>
            <table class="wpjobportal-import-data-result-import-table">
                <thead>
                    <tr>
                        <th style="width:50%;"><?php echo  esc_html__('Entity','wp-job-portal'); ?></th>
                        <th style="text-align: center;background-color: #006D3A;width:16.6%;"><?php echo  esc_html__('Imported','wp-job-portal'); ?></th>
                        <th style="text-align: center;background-color: #A75424;width:16.6%;"><?php echo  esc_html__('Similar Found','wp-job-portal'); ?></th>
                        <th style="text-align: center;background-color: #891518;width:16.6%;"><?php echo  esc_html__('Not Imported','wp-job-portal'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($wpjobportal_results_array as $type => $wpjobportal_counts){
                        $wpjobportal_label = ucwords(str_replace(['_', 'jobtype', 'jobapply'], [' ', 'Job Type', 'Job Application'], $type));
                        $wpjobportal_imported = (int) $wpjobportal_counts['imported'];
                        $wpjobportal_skipped  = (int) $wpjobportal_counts['skipped'];
                        $wpjobportal_failed   = (int) $wpjobportal_counts['failed'];

                        // 2.9.5: the add-on is 'tag', and this count is WP Job Manager's; the other importers count tags themselves
                        if(strtolower($wpjobportal_label) == 'tag' && (int) get_option('wpjobportal_import_for', 1) == 1){
                            if(!in_array('tag', wpjobportal::$_active_addons)){
                                $wpjobportal_query = "SELECT taxonomy.*, terms.*
                                            FROM `" . wpjobportal::$_db->prefix . "term_taxonomy` AS taxonomy
                                            JOIN `" . wpjobportal::$_db->prefix . "terms` AS terms ON terms.term_id = taxonomy.term_id
                                            WHERE taxonomy.taxonomy = 'job_listing_tag';";
                                $wpjobportal_tags = wpjobportal::$_db->get_results($wpjobportal_query);
                                $wpjobportal_failed = is_array($wpjobportal_tags) ? count($wpjobportal_tags) : 0;
				$wpjobportal_skipped = 0;
                            }
                        }
			if($wpjobportal_imported > 1){
		                if($wpjobportal_label == 'Company'){
		                    $wpjobportal_label = 'Companies';
		                }elseif(strtolower($wpjobportal_label) == 'category'){
		                    $wpjobportal_label = 'Categories';
		                }else{
		                    $wpjobportal_label = $wpjobportal_label.'s';
		                }
			}
                        ?>
                        <tr>
                            <td><?php echo esc_html(wpjobportal::wpjobportal_getVariableValue($wpjobportal_label)); ?></td>

                            <td class="wpjobportal-import-data-result-success">
                                <?php echo esc_html( $wpjobportal_imported .' '. __('Imported','wp-job-portal') ); ?>
                            </td>

                            <td class="wpjobportal-import-data-result-similar">
                                <?php echo esc_html( $wpjobportal_skipped .' '. __('Skipped','wp-job-portal') ); ?>
                            </td>

                            <td class="wpjobportal-import-data-result-failed">
                                <?php echo esc_html( $wpjobportal_failed .' '. __('Failed','wp-job-portal') ); ?>
                            </td>

                        </tr>
                    <?php } ?>
                </tbody>
            </table>

        <?php if (!empty($wpjobportal_import_notes) && is_array($wpjobportal_import_notes)) { ?>
            <div class="wjim-csv-notes">
                <h2><?php echo esc_html__('Rows to check', 'wp-job-portal'); ?></h2>
                <ul>
                    <?php foreach ($wpjobportal_import_notes as $wpjobportal_import_note) { ?>
                        <li><?php echo esc_html($wpjobportal_import_note); ?></li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>
        <div>
            <span class="wpjobportal-import-data-addon-message"><?php echo esc_html(__('Please verify Locations and salaries for imported data entities','wp-job-portal')); ?></span>
        </div>
        <?php
        // 2.9.5: after jobs came over from another plugin or a CSV file, the switch offer (not when Pro is active).
        // Nothing is sent: the button only opens wpjobportal.com, where the offer, its code and the prices are kept.
        $wpjobportal_switch = get_option('wpjobportal_imported_from');
        $wpjobportal_switch_from = array(1 => 'wp-job-manager', 2 => 'simple-job-board', 3 => 'hirezoot', 4 => 'job-postings', 5 => 'csv');
        $wpjobportal_switch_source = is_array($wpjobportal_switch) && isset($wpjobportal_switch['source']) ? (int) $wpjobportal_switch['source'] : 0;
        if (isset($wpjobportal_switch_from[$wpjobportal_switch_source]) && $wpjobportal_switch_source === (int) get_option('wpjobportal_import_for', 1)
            && is_array($wpjobportal_results_array) && !empty($wpjobportal_results_array['job']['imported'])
            && !in_array('pro', wpjobportal::$_active_addons, true)
            && time() <= (int) apply_filters('wpjobportal_switch_offer_until', 1806537599)) { // 31 Mar 2027, end of day UTC
            $wpjobportal_switch_names = array(1 => 'WP Job Manager', 2 => 'Simple Job Board', 3 => 'HireZoot', 4 => 'Job Postings');
            $wpjobportal_switch_url = add_query_arg(array('from' => $wpjobportal_switch_from[$wpjobportal_switch_source], 'utm_source' => 'wp-job-portal', 'utm_medium' => 'import-result', 'utm_campaign' => 'switch-offer'), 'https://wpjobportal.com/switch/');
            ?>
            <div class="wjim-switch">
                <h2><?php
                    if (isset($wpjobportal_switch_names[$wpjobportal_switch_source])) {
                        /* translators: %s: the plugin the jobs came from, e.g. WP Job Manager */
                        echo esc_html(sprintf(__('Moving from %s?', 'wp-job-portal'), $wpjobportal_switch_names[$wpjobportal_switch_source]));
                    } else {
                        echo esc_html__('Moving from another job board?', 'wp-job-portal');
                    }
                ?></h2>
                <p><?php echo esc_html__('Sites that switch to WP Job Portal get a discount on their first year of Pro.', 'wp-job-portal'); ?></p>
                <a class="button button-primary" href="<?php echo esc_url($wpjobportal_switch_url); ?>" target="_blank" rel="noopener"><?php echo esc_html__('See the offer', 'wp-job-portal'); ?><span class="screen-reader-text"> <?php echo esc_html__('(opens in a new tab)', 'wp-job-portal'); ?></span></a>
            </div>
        <?php } ?>
        </div>
    </div>
</div>
