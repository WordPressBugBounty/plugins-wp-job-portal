<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * @param job      job object - optional
 */
/*
 * A card with no job is nothing to draw.
 *
 * This used to read `if (!isset($wpjobportal_job->id)) { $wpjobportal_job->id = ''; }`,
 * which on PHP 8 is a fatal when the variable is null rather than an object:
 * assigning a property on null stopped being a silent auto-vivification and
 * became an Error. Any caller that reaches this template without a job - or
 * that passes one under a different name, which is how the Elegant Design
 * add-on's own callers do it - took the whole page down with it.
 */
if (!is_object($wpjobportal_job)) {
	return;
}
if (!isset($wpjobportal_job->id)) {
	$wpjobportal_job->id = '';
}
$wpjobportal_list_item_status_extra_class = '';
if(isset($wpjobportal_control)){
	// 2.9.3: the pay page shows the My Jobs status edge too; so does a screen that asks for the owner card
	// (Recruit Suite Assigned Jobs) in Standard (owner yes, 4 Dec 2026). Elegant cards have no edge.
	if($wpjobportal_control == 'myjobs' || $wpjobportal_control == 'payjob'
		|| (!WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && (bool) apply_filters('wpjobportal_job_list_owner_card', false, $wpjobportal_control))){
	    // handling staus class for main wrap
	    if($wpjobportal_job->status == -1){
	        $wpjobportal_list_item_status_extra_class = ' wpjobportal-list-item-status-rejected ';
	    }elseif($wpjobportal_job->status == 0){
	        $wpjobportal_list_item_status_extra_class = ' wpjobportal-list-item-status-pending ';

	    }elseif($wpjobportal_job->status == 1){
	        $wpjobportal_list_item_status_extra_class = ' wpjobportal-list-item-status-approved ';

	    }elseif($wpjobportal_job->status == 3){
	        $wpjobportal_list_item_status_extra_class = ' wpjobportal-list-item-status-no-payment ';
	    }
    }
    
	   // handling featured class for main wrap
	   $wpjobportal_curdate = date_i18n('Y-m-d');
	   if(!empty($wpjobportal_job->isfeaturedjob)){
	        $wpjobportal_featuredexpiry = date_i18n('Y-m-d', strtotime((string) $wpjobportal_job->endfeatureddate));
	        if($wpjobportal_job->isfeaturedjob == 1 && $wpjobportal_featuredexpiry >= $wpjobportal_curdate){
	            $wpjobportal_list_item_status_extra_class .= ' wpjobportal-list-item-is-featured ';
	        }
	    }
}

?>
<div class="wjportal-jobs-list <?php echo esc_attr($wpjobportal_list_item_status_extra_class);?> ">
	<div class="wjportal-jobs-list-top-wrp object_<?php echo esc_attr($wpjobportal_job->id);?>" data-boxid="job_<?php echo esc_attr($wpjobportal_job->id); ?>">
		<?php
			WPJOBPORTALincluder::getTemplate('job/views/frontend/logo',array(
			    'wpjobportal_layout' => 'toprowlogo',
			    'wpjobportal_job' => $wpjobportal_job
			)); 
			WPJOBPORTALincluder::getTemplate('job/views/frontend/main',array(
			    'wpjobportal_labelflag' => $wpjobportal_labelflag,
			    'wpjobportal_job' => $wpjobportal_job,
			    'wpjobportal_control' => $wpjobportal_control
			));
		?>
	</div>
	<?php
		/*
		 * 2.9.3 Elegant design (mockup board 4, My Jobs): the applicant count in a box on the right,
		 * and views and expiry in one quiet line under the job's details.
		 */
		/*
		 * 'wpjobportal_job_list_owner_card' (4 Dec 2026): another screen that lists jobs for the people who run them
		 * (the recruiter's Assigned Jobs) can ask for the same box. Default: My Jobs only.
		 */
		if (isset($wpjobportal_control)
			&& ($wpjobportal_control == 'myjobs' || (bool) apply_filters('wpjobportal_job_list_owner_card', false, $wpjobportal_control))
			&& WPJOBPORTALincluder::getJSModel('common')->isElegantDesignEnabled() && !empty($wpjobportal_job->id)) {
			if (isset($wpjobportal_job->resumeapplied)) {
				$wpjobportal_applied_n = (int) $wpjobportal_job->resumeapplied;
			} else {
				$wpjobportal_applied_n = isset($wpjobportal_job->application_count) ? (int) $wpjobportal_job->application_count : 0;
			}
			$wpjobportal_views_n = isset($wpjobportal_job->hits) ? (int) $wpjobportal_job->hits : 0;
			$wpjobportal_expiry_txt = '';
			if (!empty($wpjobportal_job->stoppublishing) && strtotime((string) $wpjobportal_job->stoppublishing)) {
				$wpjobportal_stop_day = date_i18n('Y-m-d', strtotime((string) $wpjobportal_job->stoppublishing));
				$wpjobportal_days_left = (int) floor((strtotime($wpjobportal_stop_day) - strtotime(date_i18n('Y-m-d'))) / DAY_IN_SECONDS);
				$wpjobportal_expiry_date = date_i18n(wpjobportal::$_configuration['date_format'], strtotime((string) $wpjobportal_job->stoppublishing));
				if ($wpjobportal_days_left >= 0) {
					/* translators: 1: date, 2: number of days */
					$wpjobportal_expiry_txt = sprintf(_n('Expires %1$s · %2$s day left', 'Expires %1$s · %2$s days left', $wpjobportal_days_left, 'wp-job-portal'), $wpjobportal_expiry_date, number_format_i18n($wpjobportal_days_left));
				} else {
					/* translators: %s: date */
					$wpjobportal_expiry_txt = sprintf(__('Expired %s', 'wp-job-portal'), $wpjobportal_expiry_date);
				}
			}
			?>
			<a class="wjportal-myjob-applicants<?php echo $wpjobportal_applied_n === 0 ? ' is-zero' : ''; ?>" href="<?php echo esc_url(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'jobapply', 'wpjobportallt'=>'jobappliedresume', 'jobid'=>$wpjobportal_job->id))); ?>">
				<strong><?php echo esc_html(number_format_i18n($wpjobportal_applied_n)); ?></strong>
				<span><?php echo esc_html(_n('Applicant', 'Applicants', $wpjobportal_applied_n, 'wp-job-portal')); ?></span>
			</a>
			<div class="wjportal-myjob-insights">
				<span class="wjportal-myjob-views"><?php
					/* translators: %s: number of views */
					echo esc_html(sprintf(_n('%s view', '%s views', $wpjobportal_views_n, 'wp-job-portal'), number_format_i18n($wpjobportal_views_n)));
				?></span>
				<?php if ($wpjobportal_expiry_txt !== '') { ?><span class="wjportal-myjob-expiry"><?php echo esc_html($wpjobportal_expiry_txt); ?></span><?php } ?>
			</div>
			<?php
		}
		/*
		 * The description and the tag list used to exist only in the Elegant
		 * Design add-on's copy of this card, which is why that add-on had to
		 * fork the card at all - and forking the card forked every rule in it.
		 * Both are Core's now, so one card serves both looks and the difference
		 * between them is a stylesheet.
		 *
		 * The description is behind a setting because turning it on is a
		 * visible change to a site that has never shown it. Default off: a
		 * Core site looks exactly as it did.
		 */
		if (wpjobportal::$_config->getConfigurationByConfigName('show_job_description_in_list') == 1) {
			WPJOBPORTALincluder::getTemplate('job/views/frontend/description',array(
			    'wpjobportal_job' => $wpjobportal_job
			));
		}

		/*
		 * Tags, on the newest-jobs listing only, and only when the Tags feature
		 * is present and the administrator has the tag links switched on. Those
		 * three conditions were being evaluated inside the add-on, where Core
		 * could not see them - so a site that turned tag links off still saw
		 * them on an Elegant Design job card.
		 */
		if (isset($wpjobportal_control) && $wpjobportal_control == 'newestjobs'
			&& !empty($wpjobportal_job->jobtags)
			&& in_array('tag', wpjobportal::$_active_addons)
		) {
			$wpjobportal_tag_links = WPJOBPORTALincluder::getJSModel('job')->checkLinks('tags');
			if (isset($wpjobportal_tag_links[0]) && $wpjobportal_tag_links[0] == 1) {
				$wpjobportal_tags = array_filter(array_map('trim', explode(',', $wpjobportal_job->jobtags)));
				if ($wpjobportal_tags) {
					echo '<div class="wpjp-job-tags-list">';
					foreach ($wpjobportal_tags as $wpjobportal_tag) {
						echo '<a href="#" class="wpjp-clickable-tag" data-tag="' . esc_attr($wpjobportal_tag) . '">#' . esc_html($wpjobportal_tag) . '</a>';
					}
					echo '</div>';
				}
			}
		}

		WPJOBPORTALincluder::getTemplate('job/views/frontend/controls',array(
		    'wpjobportal_job' => $wpjobportal_job,
		    'wpjobportal_control' => $wpjobportal_control
		)); 
		if (isset($wpjobportal_control) && $wpjobportal_control === 'resumetitle') {
			do_action('wpjobportal_my_applied_job_extensions', $wpjobportal_job);
		}
 	?>
</div>
