<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * @param job      job object - optional
 */

$wpjobportal_published_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingData(1);
if(isset($wpjobportal_published_fields['logo']) && $wpjobportal_published_fields['logo'] != ''){
	switch ($wpjobportal_layout) {
		case 'toprowlogo':
			if($wpjobportal_job->companyid != '' && is_numeric($wpjobportal_job->companyid) && $wpjobportal_job->companyid > 0){
				if(empty(wpjobportal::$_data['shortcode_option_hide_company_logo'])){
		            $wpjobportal_path = WPJOBPORTALincluder::getJSModel('common')->getDefaultImage('employer');
					if (isset($wpjobportal_job->logofilename) && $wpjobportal_job->logofilename != "") {
			            $wpjobportal_wpdir = wp_upload_dir();
			            $wpjobportal_data_directory = WPJOBPORTALincluder::getJSModel('configuration')->getConfigurationByConfigName('data_directory');
			            $wpjobportal_path = $wpjobportal_wpdir['baseurl'] . '/' . $wpjobportal_data_directory . '/data/employer/comp_' . $wpjobportal_job->companyid . '/logo/' . $wpjobportal_job->logofilename;
			        }
			        if(in_array('multicompany', wpjobportal::$_active_addons)){
			        	$wpjobportal_url = "multicompany";
			        }else{
			        	$wpjobportal_url = "company";
			        }
					// 2.9.3 (mockup board 4): a company with no logo gets its initials on a tile;
					// the My Jobs page (both designs) shows them in place of the default picture (CSS).
					$wpjobportal_logo_initials = '';
					$wpjobportal_logo_letters = '';
					$wpjobportal_logo_elegant = WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled();
					if (!empty($wpjobportal_job->companyname)) {
						$wpjobportal_ini = WPJOBPORTALincluder::getJSModel('common')->getCompanyInitials($wpjobportal_job->companyname);
						if ($wpjobportal_ini !== '') {
							// 2.9.3 (board 1): the Job List always shows the letters on a tile (CSS) - Elegant, and the Standard Job List.
							// 1 Dec 2026 (owner): the letters only when the company has no logo; a logo shows itself.
							if (($wpjobportal_logo_elegant || !empty(wpjobportal::$_data['wpjp_std_joblist'])) && (!isset($wpjobportal_job->logofilename) || $wpjobportal_job->logofilename == '')) {
								$wpjobportal_logo_letters = '<span class="wjportal-jobs-logo-letters" aria-hidden="true">' . esc_html($wpjobportal_ini) . '</span>';
							}
							if (!isset($wpjobportal_job->logofilename) || $wpjobportal_job->logofilename == '') {
								$wpjobportal_logo_initials = '<span class="wjportal-jobs-logo-initials" aria-hidden="true">' . esc_html($wpjobportal_ini) . '</span>';
							}
						}
					}
					$wpjobportal_logo_has = (isset($wpjobportal_job->logofilename) && $wpjobportal_job->logofilename != '');
					echo '<div class="wjportal-jobs-logo' . ($wpjobportal_logo_initials !== '' ? ' has-initials' : '') . ($wpjobportal_logo_has ? ' wjportal-has-logo' : '') . '">
		                    <a href="'. esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>$wpjobportal_url, 'wpjobportallt'=>'viewcompany', 'wpjobportalid'=>$wpjobportal_job->companyid))) .'">
		                        <img src="'. esc_url($wpjobportal_path) .'" alt="'.esc_attr(__('Company Logo','wp-job-portal')).'" />'
		                        . $wpjobportal_logo_initials . $wpjobportal_logo_letters . '
		                    </a>
		                </div>
						';
				}
			}
			break;
		case 'logo':
			if($wpjobportal_job->companyid != '' && is_numeric($wpjobportal_job->companyid) && $wpjobportal_job->companyid > 0){
				// 2.9.3 Job Page (board 2, both designs): the company letters on a tile (CSS shows them on the job page only).
				$wpjobportal_jp_letters = '';
				$wpjobportal_jp_has = (isset($wpjobportal_job->logofilename) && $wpjobportal_job->logofilename != ''); // 1 Dec 2026 (owner): letters only without a logo
				if (!$wpjobportal_jp_has && !empty($wpjobportal_job->companyname)) {
					$wpjobportal_jp_ini = WPJOBPORTALincluder::getJSModel('common')->getCompanyInitials($wpjobportal_job->companyname);
					if ($wpjobportal_jp_ini !== '') {
						$wpjobportal_jp_letters = '<span class="wjportal-jobs-logo-letters" aria-hidden="true">' . esc_html($wpjobportal_jp_ini) . '</span>';
					}
				}
				echo ' <div class="wjportal-job-company-logo' . ($wpjobportal_jp_has ? ' wjportal-has-logo' : '') . '">
		                    <img class="wjportal-job-company-logo-image" src="'. esc_url(WPJOBPORTALincluder::getJSModel('company')->getLogoUrl($wpjobportal_job->companyid,$wpjobportal_job->logofilename)) .'"  alt="'.esc_attr(__('Company Logo','wp-job-portal')).'">'
		                    . $wpjobportal_jp_letters . '
		                </div>';
			}
		break;
	}
}
?>

