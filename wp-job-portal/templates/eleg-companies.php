<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
/*
 * 2.9.3 Elegant Companies list (owner yes, 4 Dec 2026, seeker pass), shared by modules/allcompanies/tmpl/companies.php and
 * the multi-company add-on's tmpl/companies.php: back link, heading, count line, the My Companies card in public mode.
 */
$wpjobportal_ac_list = isset(wpjobportal::$_data[0]) && is_array(wpjobportal::$_data[0]) ? wpjobportal::$_data[0] : array();
$wpjobportal_ac_class = 'wjportal-main-up-wrapper wjportal-listpage wjportal-mycompanies-page wjportal-allcompanies-page';
if (!empty(wpjobportal::$_data['shortcode_option_hide_company_logo'])) {
    $wpjobportal_ac_class .= ' wjportal-ac-nologo';
}
?>
<div class="<?php echo esc_attr($wpjobportal_ac_class); ?>">
<div class="wjportal-main-wrapper wjportal-clearfix">
    <div class="wjportal-page-header">
        <div class="wjportal-page-header-cnt">
            <?php
            WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'back'));
            if (!WPJOBPORTALincluder::getTemplate('templates/pagetitle', array('wpjobportal_module' => 'company', 'wpjobportal_layout' => 'companies'))) {
                echo '</div></div></div></div>';
                return;
            }
            if (wpjobportal::$_error_flag == null) {
                $wpjobportal_ac_total = isset(wpjobportal::$_data['total']) ? (int) wpjobportal::$_data['total'] : count($wpjobportal_ac_list);
                /* translators: %s: number of companies */
                WPJOBPORTALincluder::getTemplate('templates/page-head-extras', array('wpjobportal_part' => 'sub', 'wpjobportal_sub' => sprintf(_n('%s company', '%s companies', $wpjobportal_ac_total, 'wp-job-portal'), number_format_i18n($wpjobportal_ac_total))));
            }
            ?>
        </div>
        <?php
        if (!WPJOBPORTALincluder::getTemplate('templates/header', array('wpjobportal_module' => 'company'))) {
            echo '</div></div></div>';
            return;
        }
        ?>
    </div>
    <div class="wjportal-company-list-wrapper wjportal-my-company-wrp">
        <?php
        if (!empty($wpjobportal_ac_list)) {
            foreach ($wpjobportal_ac_list as $wpjobportal_ac_company) {
                WPJOBPORTALincluder::getTemplate('company/views/frontend/mycompany', array(
                    'wpjobportal_company' => $wpjobportal_ac_company,
                    'wpjobportal_module' => 'company',
                    'wpjobportal_layout' => 'companies',
                    'wpjobportal_public' => true,
                ));
            }
            if (empty(wpjobportal::$_data['shortcode_option_no_of_companies']) && !empty(wpjobportal::$_data[1])) {
                WPJOBPORTALincluder::getTemplate('templates/pagination', array('pagination' => wpjobportal::$_data[1], 'wpjobportal_module' => 'multicompany'));
            }
        } else {
            WPJOBPORTALlayout::getNoRecordFound(__('No Records Found', 'wp-job-portal'));
        }
        ?>
    </div>
</div>
</div>
<?php
