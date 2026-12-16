<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * @param WP JOB PORTAL 
 */
$wpjobportal_listing_fields = WPJOBPORTALincluder::getJSModel('fieldordering')->getFieldOrderingDataForListing(3);

if(!isset($wpjobportal_control)){
	$wpjobportal_control = '';
}

$wpjobportal_list_item_status_extra_class = '';
// 2.9.4 §12.149: the Standard resume pay pages print this card as My Resumes (module myresumes) - same status edge.
$wpjobportal_is_paytwin = (isset($wpjobportal_module) && $wpjobportal_module === 'myresumes' && in_array($wpjobportal_control, array('payresume', 'payfeaturedresume'), true));
if($wpjobportal_control == 'myresumes' || $wpjobportal_is_paytwin){
    // handling staus class for main wrap
    if($wpjobportal_myresume->status == -1){
        $wpjobportal_list_item_status_extra_class = ' wpjobportal-list-item-status-rejected ';
    }elseif($wpjobportal_myresume->status == 0){
        $wpjobportal_list_item_status_extra_class = ' wpjobportal-list-item-status-pending ';

    }elseif($wpjobportal_myresume->status == 1){
        $wpjobportal_list_item_status_extra_class = ' wpjobportal-list-item-status-approved ';

    }elseif($wpjobportal_myresume->status == 3){
        $wpjobportal_list_item_status_extra_class = ' wpjobportal-list-item-status-no-payment ';
    }
}
    // handling featured class for main wrap
   	$wpjobportal_curdate = date_i18n('Y-m-d');
   	if(!empty($wpjobportal_myresume->isfeaturedresume)){
        $wpjobportal_featuredexpiry = date_i18n('Y-m-d', strtotime((string) $wpjobportal_myresume->endfeatureddate));
        if($wpjobportal_myresume->isfeaturedresume == 1 && $wpjobportal_featuredexpiry >= $wpjobportal_curdate){
            $wpjobportal_list_item_status_extra_class .= ' wpjobportal-list-item-is-featured ';
        }
    }


 echo '<div id="job-applied-resume" class="wjportal-resume-list '. esc_attr($wpjobportal_list_item_status_extra_class).' ">
		<div class="wjportal-resume-list-top-wrp object_'.esc_attr($wpjobportal_myresume->id).'" data-boxid="resume_'.esc_attr($wpjobportal_myresume->id).'" >';
		if(isset($wpjobportal_listing_fields['photo'])){// show photo if its published and set visible for listing
			WPJOBPORTALincluder::getTemplate('resume/views/frontend/logo',array(
			    'wpjobportal_myresume' => $wpjobportal_myresume
			));
		}

			WPJOBPORTALincluder::getTemplate('resume/views/frontend/main',array(
			    'wpjobportal_myresume' => $wpjobportal_myresume,
			    'wpjobportal_percentage' => $wpjobportal_percentage,
			    'wpjobportal_module' => $wpjobportal_module,
			    'wpjobportal_control'=>$wpjobportal_control
			));
	echo	'</div>
		';
		/*
		 * The skills excerpt, once only the Elegant Design fork of this card
		 * carried. Behind the same setting as the job card's excerpt: one
		 * decision about list cards, not one switch per card.
		 * 2.9.4 (owner yes, 11 Dec 2026): not when Field Ordering already shows Skills on the card (main.php), so the
		 * skills never print twice.
		 */
		if (wpjobportal::$_config->getConfigurationByConfigName('show_job_description_in_list') == 1 && !isset($wpjobportal_listing_fields['skills'])) {
			WPJOBPORTALincluder::getTemplate('resume/views/frontend/description', array(
			    'wpjobportal_myresume' => $wpjobportal_myresume
			));
		}
		echo '<div id="wjportal-'.esc_attr($wpjobportal_myresume->id).'" > </div>
            	<div id="comments" class="wjportal-applied-job-actions-popup '.esc_attr($wpjobportal_myresume->id).'" style="display:none" ></div>';
				WPJOBPORTALincluder::getTemplate('resume/views/frontend/control',array(
			        'wpjobportal_control' => $wpjobportal_control,
			        'wpjobportal_myresume'=> $wpjobportal_myresume,
			        'wpjobportal_featuredflag' => true,
			        'wpjobportal_pay_price' => isset($wpjobportal_pay_price) ? $wpjobportal_pay_price : ''
			    ));
				if ($wpjobportal_control === 'myresumes') {
					do_action('wpjobportal_my_resume_extensions', $wpjobportal_myresume);
				}
				// 2.9.0: e-mail drafts for this application, sent by the employer, never by the AI.
				if ($wpjobportal_control === 'jobapply' && !empty($wpjobportal_myresume->jobapplyid) && class_exists('WPJOBPORTAL_AI_Tasks')) {
					echo WPJOBPORTAL_AI_Tasks::toolbar(array('rejection_email', 'offer_email'), array('application' => (int) $wpjobportal_myresume->jobapplyid, 'compact' => true)); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts
				}
		echo  '</div>';
