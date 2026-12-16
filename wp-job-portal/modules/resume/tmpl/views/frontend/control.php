<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * @param WP JOB PORTAL 
 * @param Control 
 */
$wpjobportal_html = '';

switch ($wpjobportal_control) {
	case 'myresumes':
        if ($wpjobportal_myresume->status == 1 || $wpjobportal_myresume->status == 3) {
            $wpjobportal_config_array_res = wpjobportal::$_data['config'];
            if(in_array('multiresume', wpjobportal::$_active_addons)){
                $wpjobportal_mod = "multiresume";
            }else{
                $wpjobportal_mod = "resume";
            }
            ?>
            <div class="wjportal-resume-list-btm-wrp">
                <?php
                // 2.9.3 Elegant design (board 7): how many applications were sent with this resume.
                if (WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && !empty($wpjobportal_myresume->id)) {
                    $wpjobportal_sent = (int) wpjobportal::$_db->get_var(wpjobportal::$_db->prepare(
                        "SELECT COUNT(*) FROM `" . wpjobportal::$_db->prefix . "wj_portal_jobapply` WHERE cvid = %d",
                        (int) $wpjobportal_myresume->id
                    ));
                    echo '<span class="wjportal-resume-sent-count"><strong>' . esc_html(number_format_i18n($wpjobportal_sent)) . '</strong> ' . esc_html(_n('Application Sent', 'Applications Sent', $wpjobportal_sent, 'wp-job-portal')) . '</span>';
                    // 2.9.3: "Created <date>" (board 7).
                    if (!empty($wpjobportal_myresume->created)) {
                        echo '<span class="wjportal-resume-created">' . esc_html(sprintf(/* translators: %s: date */ __('Created %s', 'wp-job-portal'), date_i18n(wpjobportal::$_configuration['date_format'], strtotime($wpjobportal_myresume->created)))) . '</span>';
                    }
                }
                ?>
                <div class="wjportal-resume-action-wrp">
                    <a class="wjportal-resume-act-btn wjportal-list-act-btn-edit" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_mod, 'wpjobportallt'=>'addresume', 'wpjobportalid'=>$wpjobportal_myresume->id, 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()))); ?>">
                        <?php echo esc_html(__('Edit Resume', 'wp-job-portal')); ?>
                    </a>
                    <?php if ($wpjobportal_myresume->status != 3){ ?>
                            <?php if(in_array('multiresume', wpjobportal::$_active_addons)){ ?>
                                <a class="wjportal-resume-act-btn wjportal-list-act-btn-view" href="<?php echo esc_url( wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'viewresume', 'wpjobportalid'=>$wpjobportal_myresume->id, 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()))); ?>">
                            <?php echo esc_html(__('View Resume', 'wp-job-portal')); ?>
                        </a>
                        <?php    } 
                    }
                    // 2.9.4 (owner, 11 Dec 2026): Make Payment is the unpaid resume's main action - in the button row like My Jobs /
                    // My Companies (owner 3 Dec: solid primary, first), not inside the More menu. Featured needs status != 3, so
                    // Standard keeps the same order.
                    if($wpjobportal_myresume->status == 3){
                        do_action('wpjobportal_addons_makePayment_for_department',$wpjobportal_myresume,"payresume");
                    }
                    // 2.9.3 Elegant design (board 7): Add To Featured and Delete Resume sit in a More menu.
                    $wpjobportal_elegant_more = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
                    if ($wpjobportal_elegant_more) {
                        echo '<details class="wjportal-more-menu"><summary class="wjportal-resume-act-btn wjportal-more-menu-btn">' . esc_html(__('More', 'wp-job-portal')) . '</summary><div class="wjportal-more-menu-list">';
                    }
                    if ($wpjobportal_config_array_res['system_have_featured_resume'] == 1 && $wpjobportal_featuredflag == true && $wpjobportal_myresume->status !=3) {
                        do_action('wpjobportal_addons_feature_multiresume',$wpjobportal_myresume);
                     } 
                    ?>

                    <a class="wjportal-resume-act-btn wjportal-list-act-btn-delete" href="<?php echo esc_url(wp_nonce_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'task'=>'removeresume', 'action'=>'wpjobportaltask', 'wpjobportal-cb[]'=>$wpjobportal_myresume->id, 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid())),'wpjobportal_resume_nonce')); ?>" onclick='return confirmdelete("<?php echo esc_js(__('Are you sure to delete','wp-job-portal')).' ?'; ?>");'>
                        <?php echo esc_html(__('Delete Resume', 'wp-job-portal')); ?>
                    </a>
                    <?php if (!empty($wpjobportal_elegant_more)) { echo '</div></details>'; } ?>
                    <?php
                    $wpjobportal_show_suggested_jobs_button = wpjobportal::$_config->getConfigValue('show_suggested_jobs_button');
                    if(in_array('aisuggestedjobs', wpjobportal::$_active_addons)){
                        if($wpjobportal_show_suggested_jobs_button == 1){ // show button for suggested jobs
                        ?>
                            <a class="wjportal-resume-act-btn wjportal-resume-act-btn-ai-suggested-jobs" href="<?php echo esc_url(wp_nonce_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'job', 'wpjobportallt'=>'jobs', 'aisuggestedjobs_resume'=> $wpjobportal_myresume->resumealiasid, 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid())),'wpjobportal_resume_nonce')); ?>">
                                <?php echo esc_html(__('Suggested Jobs', 'wp-job-portal')); ?>
                            </a>
                        <?php
                        }
                    }  ?>

                </div>
            </div>
        <?php } elseif ($wpjobportal_myresume->status == 0) { ?>
            <div class="wjportal-resume-list-btm-wrp">
                <span class="wjportal-item-act-status wjportal-waiting">
                    <?php echo esc_html(__('Waiting For Approval', 'wp-job-portal')); ?>
                </span>
            </div>
        <?php } elseif ($wpjobportal_myresume->status == -1){ ?>
            <div class="wjportal-resume-list-btm-wrp">
                <span class="wjportal-item-act-status wjportal-rejected">
                    <?php echo esc_html(__('Rejected', 'wp-job-portal')); ?>
                </span>
            </div>
          <?php
              } 
         break;
     case 'folderresume':
            do_action('wpjobportal_addons_folderresume_control',$wpjobportal_myresume);
         break;
     case 'jobapply': ?>
         <div class="wjportal-resume-list-btm-wrp">
            <div class="wjportal-resume-action-wrp">
                        <?php
                        // the below code is written in this way to accomodate the design
                            echo '
                            <a class="wjportal-resume-act-btn wjportal-list-act-btn-view-profile" href="'. esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'viewresume', 'jobid'=>(isset($wpjobportal_myresume->jobid) ? $wpjobportal_myresume->jobid : $wpjobportal_myresume->id), 'wpjobportalid'=>$wpjobportal_myresume->resumealiasid, 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()))).'" title="'. esc_html(__('View Profile', 'wp-job-portal')) .'">
                                '. esc_html(__('View Profile', 'wp-job-portal')) .'
                            </a>';
                            if ( has_action( 'wpjobportal_addons_resume_bottom_action_appliedresume' ) ) {
                                // The menu opened upward only, so with the button mid-screen its first
                                // options sat under the WordPress toolbar. As it opens, it now goes
                                // down when there is more room below, and is no taller than the room.
                                if (!wp_script_is('wpjobportal-actions-dropdown', 'enqueued')) {
                                    wp_register_script('wpjobportal-actions-dropdown', '', array(), WPJOBPORTAL_VERSION, true);
                                    wp_enqueue_script('wpjobportal-actions-dropdown');
                                    wp_add_inline_script('wpjobportal-actions-dropdown', '(function(){'
                                        . 'function place(dd){var m=dd.querySelector(".wjportal-resume-act-actions-dropdown-menu");if(!m){return;}'
                                        . 'var bar=document.getElementById("wpadminbar"),top=(bar&&getComputedStyle(bar).position==="fixed")?bar.offsetHeight:0,'
                                        . 'r=dd.getBoundingClientRect(),above=r.top-top-12,below=window.innerHeight-r.bottom-12,need=Math.min(m.scrollHeight,420),'
                                        . 'down=above<need&&below>above;dd.classList.toggle("wjportal-dd-down",down);'
                                        . 'm.style.maxHeight=Math.max(160,Math.min(420,down?below:above))+"px";}'
                                        . 'function on(e){var dd=e.target&&e.target.closest?e.target.closest(".wjportal-resume-act-actions-dropdown"):null;'
                                        . 'if(dd&&!(e.relatedTarget&&dd.contains(e.relatedTarget))){place(dd);}}'
                                        . 'document.addEventListener("mouseover",on);document.addEventListener("focusin",on);})();');
                                }
                                ?>
                                <div class="wjportal-resume-act-actions-dropdown">
                                    <button class="wjportal-resume-act-actions-dropdown-toggle" onclick="return false;">
                                        <?php echo esc_html__('More Actions', 'wp-job-portal'); ?> <span>&#9662;</span>
                                    </button>

                                    <div class="wjportal-resume-act-actions-dropdown-menu">
                                        <?php
                                            $wpjobportal_class = 'action-links';
                                            do_action('wpjobportal_addons_resume_bottom_action_appliedresume',$wpjobportal_myresume,$wpjobportal_class);

                                        // quick fix
                                        // }else{
                                        // if resumeaction addon is missing then these two div will remain open closing them to handle that case
                                        if(!in_array('resumeaction',wpjobportal::$_active_addons)){  ?>
                                    </div>
                                </div>
                                            <?php
                                        }  ?>
                                <?php
                            }  ?>


            </div>
        </div>
        <?php
        break;
    case 'payresume':
    case 'payfeaturedresume': ?>
            <div class="wjportal-resume-list-btm-wrp">
                <div class="wjportal-resume-action-wrp"> <?php
                    // 2.9.4 §12.149 (Standard pay twin): the price at the left of the bar, the hook's buttons on the right.
                    if (!empty($wpjobportal_pay_price)) {
                        echo '<span class="wjportal-resume-pay-price">' . esc_html__('Price', 'wp-job-portal') . ' ' . esc_html(wp_strip_all_tags((string) $wpjobportal_pay_price)) . '</span>'; // = "Price 12$" on the cover letter / applied job pay cards
                    }
                    do_action('wpjobportal_addons_proceedPayment_PerListing',$wpjobportal_myresume->resumealiasid,'resume','myresumes'); ?>
                </div>
            </div> <?php
        break;
    case 'resumelisting':
    case 'resumedashboard':
     ?>
        <div class="wjportal-resume-list-btm-wrp">
            <div class="wjportal-resume-action-wrp">
                <a class="wjportal-resume-act-btn-view wjportal-list-act-btn-view" href="<?php echo esc_url( wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'viewresume', 'wpjobportalid'=>$wpjobportal_myresume->id, 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()))); ?>">
                    <?php echo esc_html(__('View Resume', 'wp-job-portal')); ?>
                </a>
            </div>
        </div>
            <?php
        break;
    default:
        /*
         * A list of resumes that belongs to an extension.
         *
         * As with the job card: every case above is one of Core's own
         * screens, so an extension wanting this card had nowhere to put its
         * own buttons and built a card of its own instead. The row is
         * Core's; what goes in its action bar, on a screen Core does not
         * own, is the extension's. Nothing is printed if nobody answers.
         *
         * @param string   $wpjobportal_control  The screen asking.
         * @param stdClass $wpjobportal_myresume The resume on this row.
         */
        ob_start();
        do_action('wpjobportal_resume_list_controls', $wpjobportal_control, $wpjobportal_myresume);
        $wpjobportal_extension_controls = ob_get_clean();
        if (trim($wpjobportal_extension_controls) !== '') {
            echo '<div class="wjportal-resume-list-btm-wrp"><div class="wjportal-resume-action-wrp">'
                . $wpjobportal_extension_controls // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- printed by the extension's own escaped output.
                . '</div></div>';
        }
        break;

}
?>
