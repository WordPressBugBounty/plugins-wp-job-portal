<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
// 2.9.3 Elegant: the forms family (owner A, 30 Nov): header, one card "Account Details", side card (preview, required count, Update).
// Standard: numbered card + bar (templates/std-form-layout.php). Rows still come from user/tmpl/views/frontend/form-field.php (shared with Register, unchanged).
$wpjobportal_pf_eleg = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
?>
<div class="wjportal-main-up-wrapper<?php echo $wpjobportal_pf_eleg ? ' wjportal-jobform-eleg wjportal-profform-eleg' : ' wjportal-jobform-std wjportal-profform-std'; ?>">
    <?php
    if ( !WPJOBPORTALincluder::getTemplate('templates/header', array('wpjobportal_module' => 'company')) ) {
        return;
    }
    ?>
    <div class="wjportal-main-wrapper wjportal-clearfix">
        <div class="wjportal-form-wrp wjportal-edit-profile-form">
            <div class="wjportal-page-header">
                <?php
                if (true) { // 2.9.3 head in both designs (owner A, 1 Dec)
                    $wpjobportal_pf_me = WPJOBPORTALincluder::getObjectClass('user')->isemployer() ? 'employer' : 'jobseeker';
                    echo '<div class="wjportal-jf-head"><div class="wjportal-jf-headtext">' . WPJOBPORTALbreadcrumbs::getPageBack(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => $wpjobportal_pf_me, 'wpjobportallt' => 'controlpanel')), __('Dashboard', 'wp-job-portal'), 'wjportal-jf-back'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 2.9.4 (owner A, 9 Dec 2026): setting decides trail/back link; escaped inside getPageBack()
                }
                WPJOBPORTALincluder::getTemplate('templates/pagetitle',array('wpjobportal_module' => 'user','wpjobportal_layout'=>'update'));
                if (true) { // 2.9.3 head in both designs (owner A, 1 Dec)
                    echo '<p class="wjportal-jf-status">' . esc_html__('Your name and photo.', 'wp-job-portal') /* 2.9.4 (LOW): no email field on this form */ . '</p>';
                    echo '</div></div>';
                }
                ?>
            </div>
            <?php
            if( wpjobportal::$_error_flag_message == null ){ ?>
                <form id="wpjobportal-form" class="wjportal-form wpjp-ds-form" method="post" action="<?php echo esc_url(wp_nonce_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'user','action'=>'wpjobportaltask','task'=>'saveuser','wpjobportal'=>wpjobportal::wpjobportal_getPageid())),'wpjobportal_user_nonce')); ?>" enctype="multipart/form-data">
                    <?php
                    // both designs: rows from the shared partial (unchanged), adjusted here only
                    {
                        ob_start();
                        WPJOBPORTALincluder::getTemplate('user/views/frontend/form-field',array('user' => wpjobportal::$_data[0]));
                        $wpjobportal_pf_rows = ob_get_clean();
                        // design-system star (the form script counts required fields by it; the inputs already carry aria-required)
                        $wpjobportal_pf_rows = str_replace('<font class="required-notifier">*</font>', '<span class="wpjp-ds-required" aria-hidden="true">*</span>', $wpjobportal_pf_rows);
                        // the photo row takes the full width; its box shows the person's initials until a photo is added
                        $wpjobportal_pf_rows = preg_replace('/<div class="wjportal-form-row wpjp-ds-field">(\s*<label class="wjportal-form-title wpjp-ds-label" for="photo")/', '<div class="wjportal-form-row wpjp-ds-field" data-wpjp-field="photo">$1', $wpjobportal_pf_rows, 1);
                        $wpjobportal_pf_rows = preg_replace('/<div class="wjportal-form-upload">/', '<div class="wjportal-form-upload wjportal-pf-photo"><span class="wjportal-pf-avatar"' . ($wpjobportal_pf_eleg ? ' data-wpjp-bind="#wpjobportal_user_first, #wpjobportal_user_last" data-wpjp-initials="1"' : '') . ' aria-hidden="true"></span>', $wpjobportal_pf_rows, 1);
                        $wpjobportal_pf_icon = '<circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path>';
                        $wpjobportal_pf_photo = '';
                        if (!empty(wpjobportal::$_data[0]->photo)) {
                            $wpjobportal_pf_dir = wp_upload_dir();
                            $wpjobportal_pf_photo = $wpjobportal_pf_dir['baseurl'] . '/' . wpjobportal::$_config->getConfigurationByConfigName('data_directory') . '/data/profile/profile_' . wpjobportal::$_data[0]->uid . '/profile/' . wpjobportal::$_data[0]->photo;
                        }
                        $wpjobportal_pf_role = WPJOBPORTALincluder::getObjectClass('user')->isemployer() ? __('Employer', 'wp-job-portal') : __('Job Seeker', 'wp-job-portal');
                        $wpjobportal_pf_preview = '<div class="wjportal-jf-pcard wjportal-pf-pcard"><div class="wjportal-jf-ptop">'
                            . ($wpjobportal_pf_photo !== ''
                                ? '<span class="wjportal-jf-plogo wjportal-pf-plogo"><img src="' . esc_url($wpjobportal_pf_photo) . '" alt=""></span>'
                                : '<span class="wjportal-jf-plogo wjportal-pf-plogo" data-wpjp-bind="#wpjobportal_user_first, #wpjobportal_user_last" data-wpjp-initials="1"></span>')
                            . '<div class="wjportal-jf-pnames"><span class="wjportal-jf-ptitle" data-wpjp-bind="#wpjobportal_user_first, #wpjobportal_user_last" data-wpjp-empty="' . esc_attr__('First Name', 'wp-job-portal') . '"></span>'
                            . '<span class="wjportal-jf-pcompany">' . esc_html($wpjobportal_pf_role) . '</span></div></div></div>';
                        // 2.9.4 (LOW, 9 Dec 2026): "Save Profile" + Cancel, as the other forms (Cancel = back link target)
                        $wpjobportal_pf_save = '<div class="wjportal-form-btn-wrp">' . wp_kses(WPJOBPORTALformfield::submitbutton('save', esc_html(__('Save Profile', 'wp-job-portal')), array('class' => 'wjportal-form-btn wjportal-save-btn')), WPJOBPORTAL_ALLOWED_TAGS)
                            . '<a class="wjportal-jf-cancel" href="' . esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme' => $wpjobportal_pf_me, 'wpjobportallt' => 'controlpanel'))) . '">' . esc_html__('Cancel', 'wp-job-portal') . '</a></div>';
                        if ($wpjobportal_pf_eleg) {
                        WPJOBPORTALincluder::getTemplate('templates/eleg-form-layout', array(
                            'wpjobportal_ef_rows_html' => $wpjobportal_pf_rows,
                            'wpjobportal_ef_first' => 'account',
                            'wpjobportal_ef_titles' => array('account' => __('Account Details', 'wp-job-portal')),
                            'wpjobportal_ef_icons' => array('account' => $wpjobportal_pf_icon),
                            'wpjobportal_ef_preview' => $wpjobportal_pf_preview,
                            'wpjobportal_ef_save' => $wpjobportal_pf_save,
                        ));
                        } else {
                            // Standard: numbered card 1 + bar (required count, Update), as the Standard Folder / Department forms
                            WPJOBPORTALincluder::getTemplate('templates/std-form-layout', array(
                                'wpjobportal_ef_rows_html' => $wpjobportal_pf_rows,
                                'wpjobportal_ef_first' => 'account',
                                'wpjobportal_ef_titles' => array('account' => __('Account Details', 'wp-job-portal')),
                                'wpjobportal_ef_number_one' => true,
                                'wpjobportal_ef_save' => $wpjobportal_pf_save,
                            ));
                        }
                    }
                    ?>
                    <?php echo wp_kses(WPJOBPORTALformfield::hidden('form_request', 'wpjobportal'),WPJOBPORTAL_ALLOWED_TAGS); ?>
                    <?php echo wp_kses(WPJOBPORTALformfield::hidden('wpjobportalpageid', wpjobportal::wpjobportal_getPageid()),WPJOBPORTAL_ALLOWED_TAGS); ?>
                </form>
            <?php
            }else{
                // $obj = new wpjobportal_Messages();
                echo wp_kses(wpjobportal::$_error_flag_message,WPJOBPORTAL_ALLOWED_TAGS);
            }
            ?>
        </div>
    </div>
</div>
