<?php
if (!defined('ABSPATH')) die('Restricted Access');
    $wpjobportal_labelflag = true;
    $wpjobportal_labelinlisting = wpjobportal::$_configuration['labelinlisting'];
    if ($wpjobportal_labelinlisting != 1)
        $wpjobportal_labelflag = false;
    ?>
    <?php
    // 2.9.3 Elegant design (mockup board 4): the page gets its own class, and the summary line
    // ("7 jobs · 5 applicants") sits under the heading, beside the sort and Add New Job.
    $wpjobportal_mj_elegant = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
    ?>
    <?php // 2.9.3 Standard design (mockup board 4, Standard): its own class, so the Standard My Jobs rules in style.css touch this page only. ?>
    <div class="wjportal-main-up-wrapper<?php echo $wpjobportal_mj_elegant ? ' wjportal-myjobs-page' : ' wjportal-myjobs-std'; ?>">
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <div class="wjportal-page-header">
            <div class="wjportal-page-header-cnt">
                <?php
                WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back')); // 2.9.3 one page head, both designs (owner A, 1 Dec)
                WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'myjob','wpjobportal_layout' => 'myjob'));
                if (wpjobportal::$_error_flag == null && !empty(wpjobportal::$_data['myjobs_tabs'])) {
                    $wpjobportal_mj_sum = wpjobportal::$_data['myjobs_tabs']; ?>
                    <p class="wjportal-myjobs-summary"><?php
                        echo esc_html(sprintf(
                            /* translators: 1: number of jobs, 2: number of applicants */
                            __('%1$s · %2$s', 'wp-job-portal'),
                            sprintf(_n('%s job', '%s jobs', (int) $wpjobportal_mj_sum->all, 'wp-job-portal'), number_format_i18n((int) $wpjobportal_mj_sum->all)),
                            sprintf(_n('%s applicant', '%s applicants', (int) $wpjobportal_mj_sum->applicants, 'wp-job-portal'), number_format_i18n((int) $wpjobportal_mj_sum->applicants))
                        ));
                    ?></p>
                <?php }
                ?>
            </div>
            <?php if(wpjobportal::$_error_flag == null){ ?>
                    <div class="wjportal-header-actions">
                    <?php
                    #Search List
                        $wpjobportal_categoryarray = array(
                            (object) array('id' => 1, 'text' => esc_html(__('Job Title', 'wp-job-portal'))),
                            (object) array('id' => 2, 'text' => esc_html(__('Company Name', 'wp-job-portal'))),
                            (object) array('id' => 3, 'text' => esc_html(__('Category', 'wp-job-portal'))),
                            (object) array('id' => 5, 'text' => esc_html(__('Location', 'wp-job-portal'))),
                            (object) array('id' => 7, 'text' => esc_html(__('Status', 'wp-job-portal'))),
                            (object) array('id' => 4, 'text' => esc_html(__('Job Type', 'wp-job-portal'))),
                            (object) array('id' => 6, 'text' => esc_html(__('Created', 'wp-job-portal'))),
                            (object) array('id' => 8, 'text' => esc_html(__('Salary', 'wp-job-portal')))
                        );
                    //Filter js-job
                        $wpjobportal_image1 = esc_url(WPJOBPORTAL_PLUGIN_URL) . "includes/images/sort-up.png";
                        $wpjobportal_image2 = esc_url(WPJOBPORTAL_PLUGIN_URL) . "includes/images/sort-down.png";
                        if (wpjobportal::$_data['sortby'] == 1) {
                            $wpjobportal_image = $wpjobportal_image1;
                        } else {
                            $wpjobportal_image = $wpjobportal_image2;
                        }
                        WPJOBPORTALincluder::getTemplate('job/views/frontend/filter',array(
                            'wpjobportal_sortbylist' => $wpjobportal_categoryarray,
                            'wpjobportal_layout' => 'myjobfilter',
                            'wpjobportal_image' => $wpjobportal_image,
                            'wpjobportal_image1' => $wpjobportal_image1,
                            'wpjobportal_image2' => $wpjobportal_image2
                        ));
                    ?>
                    </div>
            <?php } ?>
            <?php
            if ( !WPJOBPORTALincluder::getTemplate('templates/header',array('wpjobportal_hold_messages' => 1, 'wpjobportal_module' => 'job')) ) {
                return;
            }
            ?>
        </div>
        <?php WPJOBPORTALMessages::printHeldLayoutMessage(); // 2.9.4 Standard: messages under the heading line ?>
        <?php if (wpjobportal::$_error_flag == null) { ?>
                <?php
                // 2.9.3 Elegant design (mockup board 4): status tabs with counts (the summary line is in the header above).
                $wpjobportal_mj_tab = isset(wpjobportal::$_data['myjobs_tab']) ? wpjobportal::$_data['myjobs_tab'] : 'all';
                if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && !empty(wpjobportal::$_data['myjobs_tabs'])) {
                    $wpjobportal_mj_counts = wpjobportal::$_data['myjobs_tabs'];
                    $wpjobportal_mj_base = remove_query_arg(array('jobtab', 'pagenum'));
                    $wpjobportal_mj_tabs = array(
                        'all'       => __('All', 'wp-job-portal'),
                        'published' => __('Published', 'wp-job-portal'),
                        'pending'   => __('Waiting For Approval', 'wp-job-portal'),
                        'closed'    => __('Closed', 'wp-job-portal'),
                        'expired'   => __('Expired', 'wp-job-portal'),
                    );
                    ?>
                    <nav class="wjportal-myjobs-tabs" aria-label="<?php echo esc_attr(__('Filter by status', 'wp-job-portal')); ?>">
                        <?php foreach ($wpjobportal_mj_tabs as $wpjobportal_mj_key => $wpjobportal_mj_label) {
                            $wpjobportal_mj_n = isset($wpjobportal_mj_counts->$wpjobportal_mj_key) ? (int) $wpjobportal_mj_counts->$wpjobportal_mj_key : 0;
                            $wpjobportal_mj_url = $wpjobportal_mj_key === 'all' ? $wpjobportal_mj_base : add_query_arg('jobtab', $wpjobportal_mj_key, $wpjobportal_mj_base); ?>
                            <a href="<?php echo esc_url($wpjobportal_mj_url); ?>" class="wjportal-myjobs-tab<?php echo $wpjobportal_mj_tab === $wpjobportal_mj_key ? ' is-current' : ''; ?>"<?php echo $wpjobportal_mj_tab === $wpjobportal_mj_key ? ' aria-current="page"' : ''; ?>><?php echo esc_html($wpjobportal_mj_label); ?> <span><?php echo esc_html(number_format_i18n($wpjobportal_mj_n)); ?></span></a>
                        <?php } ?>
                    </nav>
                <?php } ?>
                <div class="wjportal-jobs-list-wrapper wjportal-my-jobs-wrp">
                    <form id="job_form" method="post" action="<?php echo esc_url(add_query_arg($wpjobportal_mj_tab !== 'all' ? array('jobtab' => $wpjobportal_mj_tab) : array(), wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job','wpjobportallt'=>'myjobs')))); ?>">
                        <?php
                            if (!empty(wpjobportal::$_data[0])) {
                                foreach (wpjobportal::$_data[0] AS $wpjobportal_job) {
                                    # Template For Job View
                                    WPJOBPORTALincluder::getTemplate('job/views/frontend/joblist',array(
                                        'wpjobportal_job' => $wpjobportal_job,
                                        'wpjobportal_labelflag' => $wpjobportal_labelflag,
                                        'wpjobportal_control' => 'myjobs'
                                    ));
                                }
                                # pagination Template
                                if (wpjobportal::$_data[1]) {
                                    WPJOBPORTALincluder::getTemplate('templates/pagination',array('wpjobportal_module' => 'job','pagination' => wpjobportal::$_data[1]));
                                }
                                echo wp_kses(WPJOBPORTALformfield::hidden('sortby', wpjobportal::$_data['sortby']),WPJOBPORTAL_ALLOWED_TAGS);
                                echo wp_kses(WPJOBPORTALformfield::hidden('sorton', wpjobportal::$_data['sorton']),WPJOBPORTAL_ALLOWED_TAGS);
                                echo wp_kses(WPJOBPORTALformfield::hidden('WPJOBPORTAL_form_search', 'WPJOBPORTAL_SEARCH'),WPJOBPORTAL_ALLOWED_TAGS);
                                echo wp_kses(WPJOBPORTALformfield::hidden('wpjobportallay', 'appliedjobs'),WPJOBPORTAL_ALLOWED_TAGS);
                        ?>
                    </form>
                </div>
        <?php
            } else {
                $wpjobportal_msg = esc_html(__('No Records Found','wp-job-portal'));
                $wpjobportal_linkmyjobs[] = array(
                    'link' => wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'addjob')),
                    'text' => esc_html(__('Add New','wp-job-portal')) .' '. esc_html(__('Job', 'wp-job-portal'))
                );
                // 2.9.3 (owner A, 7 Dec 2026): employer empty state = title + one line + one button, like the seeker pages.
                echo wp_kses(WPJOBPORTALlayout::emptyState(array('title' => __('No Jobs Yet', 'wp-job-portal'), 'description' => __('Post a job to start getting applicants.', 'wp-job-portal'), 'actions' => $wpjobportal_linkmyjobs)), WPJOBPORTAL_ALLOWED_TAGS);
            }
        ?>
    </div>
<?php
} else {
    if(wpjobportal::$_error_flag_message != ''){
        echo wp_kses_post(wpjobportal::$_error_flag_message);
    }
}
?>
</div>
