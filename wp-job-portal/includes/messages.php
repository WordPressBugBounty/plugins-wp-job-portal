<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class WPJOBPORTALMessages {
    /*
     * setLayoutMessage
     * @params $message = Your message to display
     * @params $type = Messages types => 'updated','error','update-nag'
     */

    public static $wpjobportal_counter;

    /**
     * 2.9.4 Standard design (owner, 7 Dec 2026): on pages whose heading block calls templates/header, the
     * messages are held there and printed by printHeldLayoutMessage() right after the heading closes, so
     * they sit under the heading line instead of above it. Elegant and admin print them as before.
     */
    public static $wpjobportal_held = '';

    public static function printHeldLayoutMessage() {
        if (self::$wpjobportal_held !== '') {
            echo wp_kses(self::$wpjobportal_held, WPJOBPORTAL_ALLOWED_TAGS);
            self::$wpjobportal_held = '';
        }
    }

    public static function setLayoutMessage($message, $type, $wpjobportal_msgkey) {
        WPJOBPORTALincluder::getObjectClass('wpjpnotification')->addSessionNotificationDataToTable($message,$type,'notification',$wpjobportal_msgkey);
    }

    public static function getLayoutMessage($wpjobportal_msgkey) {
        $frontend = (is_admin()) ? '' : 'frontend';
        $wpjobportal_divHtml = '';
        $wpjobportal_notificationdata = WPJOBPORTALincluder::getObjectClass('wpjpnotification')->getNotificationDatabySessionId('notification',$wpjobportal_msgkey,true);
        if (isset($wpjobportal_notificationdata['msg'][0]) && isset($wpjobportal_notificationdata['type'][0])) {
            for ($wpjobportal_i = 0; $wpjobportal_i < COUNT($wpjobportal_notificationdata['msg']); $wpjobportal_i++){
                if (isset($wpjobportal_notificationdata['msg'][$wpjobportal_i]) && isset($wpjobportal_notificationdata['type'][$wpjobportal_i])) {
                    if(is_admin()){
                        $wpjobportal_divHtml .= '<div class="frontend ' . $wpjobportal_notificationdata['type'][$wpjobportal_i] . '"><p>' . $wpjobportal_notificationdata['msg'][$wpjobportal_i] . '</p></div>';
                    }else{
                        if(wpjobportal::$wpjobportal_theme_chk != 0){
                            if($wpjobportal_notificationdata['type'][$wpjobportal_i] == 'updated'){
                                $alert_class = 'success';
                                $wpjobportal_img_name = 'job-alert-successful.png';
                            }elseif($wpjobportal_notificationdata['type'][$wpjobportal_i] == 'saved'){
                                $alert_class = 'success';
                                $wpjobportal_img_name = 'job-alert-successful.png';
                            }elseif($wpjobportal_notificationdata['type'][$wpjobportal_i] == 'saved'){
                                        //$alert_class = 'info';
                                        //$alert_class = 'warning';
                            }elseif($wpjobportal_notificationdata['type'][$wpjobportal_i] == 'error'){
                                $alert_class = 'danger';
                                $wpjobportal_img_name = 'job-alert-unsuccessful.png';
                            }
                            $wpjobportal_divHtml .= '<div class="alert alert-' . $alert_class . '" role="alert" id="autohidealert">
                                            <img class="leftimg" src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'includes/images/'.$wpjobportal_img_name.'" />
                                            <button type="button" class="close" data-dismiss="alert" aria-label="' . esc_attr__('Close', 'wp-job-portal') . '">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                            '. $wpjobportal_notificationdata['msg'][$wpjobportal_i] . '
                                        </div>';
                         }else{
                             $wpjobportal_pu = "";
                             if($wpjobportal_notificationdata['type'][$wpjobportal_i] == 'updated'){
                                 $wpjobportal_pu = 'published';
                             }
                            $wpjobportal_divHtml .= '<div class="'. $frontend." ".$wpjobportal_notificationdata['type'][$wpjobportal_i]." ".$wpjobportal_pu.'"><p>' . $wpjobportal_notificationdata['msg'][$wpjobportal_i] . '</p></div>';
                          
                            
                        }
                    }
                }
            }
        }

	    echo wp_kses($wpjobportal_divHtml, WPJOBPORTAL_ALLOWED_TAGS);
    }

    public static function getMSelectionEMessage() { // multi selection error message
        return esc_html(__('Please first make a selection from the list', 'wp-job-portal'));
    }

    public static function getMessage($wpjobportal_result, $wpjobportal_entity) {
       $wpjobportal_msg['message'] = esc_html(__('Unknown', 'wp-job-portal'));
        $wpjobportal_msg['status'] = "updated";
        $wpjobportal_msg1 = WPJOBPORTALMessages::getEntityName($wpjobportal_entity);

        switch ($wpjobportal_result) {
            case WPJOBPORTAL_INVALID_REQUEST:
                $wpjobportal_msg['message'] = esc_html(__('Invalid request', 'wp-job-portal'));
                $wpjobportal_msg['status'] = 'error';
                break;
            /*
             * 2026-11-19: short, plain messages ("Job type saved.", "3 jobs published.") instead of
             * "Job Type has been successfully saved"; the name in sentence case, a count when more
             * than one item was changed.
             */
            case WPJOBPORTAL_SAVED:
                if ($wpjobportal_msg1) {
                    /* translators: %s: what was saved, e.g. Job type */
                    $wpjobportal_msg['message'] = esc_html(sprintf(__('%s saved.', 'wp-job-portal'), self::sentenceName($wpjobportal_msg1)));
                }
                break;
            case WPJOBPORTAL_SAVE_ERROR:
                $wpjobportal_msg['status'] = "error";
                if ($wpjobportal_msg1) {
                    /* translators: %s: what could not be saved, e.g. Job type */
                    $wpjobportal_msg['message'] = esc_html(sprintf(__('%s could not be saved.', 'wp-job-portal'), self::sentenceName($wpjobportal_msg1)));
                }
                break;
            case WPJOBPORTAL_CITY_NO_COUNTRY:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg['message'] = esc_html(__('The city has not been saved: no country was chosen. Open Countries, then the Cities of that country, and add the city there.', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_DELETED:
                if ($wpjobportal_msg1) {
                    $wpjobportal_msg['message'] = self::doneMessage($wpjobportal_msg1, 'deleted', false);
                }
                break;
            case WPJOBPORTAL_NOT_EXIST:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg['message'] = esc_html(__('Not found. It may have been deleted already.', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_DELETE_ERROR:
                $wpjobportal_msg['status'] = "error";
                if ($wpjobportal_msg1) {
                    $wpjobportal_msg['message'] = self::doneMessage($wpjobportal_msg1, 'not_deleted', true);
                }
                break;
            case WPJOBPORTAL_PUBLISHED:
                if ($wpjobportal_msg1) {
                    $wpjobportal_msg['message'] = self::doneMessage($wpjobportal_msg1, 'published', false);
                }
                break;
            case WPJOBPORTAL_VERIFIED:
                $wpjobportal_msg['message'] = esc_html(__('Transaction verified.', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_UN_VERIFIED:
                $wpjobportal_msg['message'] = esc_html(__('Transaction marked as not verified.', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_VERIFIED_ERROR:
                $wpjobportal_msg['message'] = esc_html(__('The transaction could not be verified.', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_NOTENOUGHCREDITS:
                $this->notEnoughCredits();
                break;
            case WPJOBPORTAL_UN_VERIFIED_ERROR:
                $wpjobportal_msg['message'] = esc_html(__('The transaction could not be marked as not verified.', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_PUBLISH_ERROR:
                $wpjobportal_msg['status'] = "error";
                if ($wpjobportal_msg1) {
                    $wpjobportal_msg['message'] = self::doneMessage($wpjobportal_msg1, 'not_published', true);
                }
                break;
            case WPJOBPORTAL_UN_PUBLISHED:
                // (2.8 had a mistyped class name here, WPJOBPORTemALMessages: a fatal error when several were unpublished.)
                if ($wpjobportal_msg1) {
                    $wpjobportal_msg['message'] = self::doneMessage($wpjobportal_msg1, 'unpublished', false);
                }
                break;
            case WPJOBPORTAL_UN_PUBLISH_ERROR:
                $wpjobportal_msg['status'] = "error";
                if ($wpjobportal_msg1) {
                    $wpjobportal_msg['message'] = self::doneMessage($wpjobportal_msg1, 'not_unpublished', true);
                }
                break;
            case WPJOBPORTAL_REQUIRED:
                $wpjobportal_msg['message'] = esc_html(__('Fields are now required.', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_REQUIRED_ERROR:
                $wpjobportal_msg['status'] = "error";
                if (WPJOBPORTALMessages::$wpjobportal_counter) {
                    if (WPJOBPORTALMessages::$wpjobportal_counter == 1)
                        $wpjobportal_msg['message'] = WPJOBPORTALMessages::$wpjobportal_counter . ' ' . esc_html(__('Field has not been required', 'wp-job-portal'));
                    else
                        $wpjobportal_msg['message'] = WPJOBPORTALMessages::$wpjobportal_counter . ' ' . esc_html(__('Fields has not been required', 'wp-job-portal'));
                }else {
                    $wpjobportal_msg['message'] = esc_html(__('Field has not been required', 'wp-job-portal'));
                }
                break;
            case WPJOBPORTAL_NOT_REQUIRED:
                $wpjobportal_msg['message'] = esc_html(__('Fields are now optional.', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_NOT_REQUIRED_ERROR:
                $wpjobportal_msg['status'] = "error";
                if (WPJOBPORTALMessages::$wpjobportal_counter) {
                    if (WPJOBPORTALMessages::$wpjobportal_counter == 1)
                        $wpjobportal_msg['message'] = WPJOBPORTALMessages::$wpjobportal_counter . ' ' . esc_html(__('Field has not been not required', 'wp-job-portal'));
                    else
                        $wpjobportal_msg['message'] = WPJOBPORTALMessages::$wpjobportal_counter . ' ' . esc_html(__('Fields has not been not required', 'wp-job-portal'));
                }else {
                    $wpjobportal_msg['message'] = esc_html(__('Field has not been not required', 'wp-job-portal'));
                }
                break;
            case WPJOBPORTAL_ORDER_UP:
                $wpjobportal_msg['message'] = esc_html(__('Field order up successfully', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_ORDER_UP_ERROR:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg['message'] = esc_html(__('Field order up error', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_ORDER_DOWN:
                $wpjobportal_msg['message'] = esc_html(__('Field order down successfully', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_ORDER_DOWN_ERROR:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg['message'] = esc_html(__('Field order up error', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_REJECTED:
                $wpjobportal_msg2 = esc_html(__('has been rejected', 'wp-job-portal'));
                if ($wpjobportal_msg1)
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2;
                break;
            case WPJOBPORTAL_APPLY:
                $wpjobportal_msg['status'] = "updated";
                $wpjobportal_msg2 = esc_html(__('Job applied successfully', 'wp-job-portal'));
                $wpjobportal_msg['message'] = $wpjobportal_msg2;
                break;
            case WPJOBPORTAL_APPLY_ERROR:
                $wpjobportal_msg2 = esc_html(__('Error in applying job', 'wp-job-portal'));
                $wpjobportal_msg['message'] = $wpjobportal_msg2;
                $wpjobportal_msg['status'] = "error";
                break;
            case WPJOBPORTAL_REJECT_ERROR:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg2 = esc_html(__('has not been rejected', 'wp-job-portal'));
                if ($wpjobportal_msg1)
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2;
                break;
            case WPJOBPORTAL_APPROVED:
                $wpjobportal_msg2 = esc_html(__('has been approved', 'wp-job-portal'));
                if ($wpjobportal_msg1)
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2;
                break;
            case WPJOBPORTAL_APPROVE_ERROR:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg2 = esc_html(__('has not been approved', 'wp-job-portal'));
                if ($wpjobportal_msg1) {
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2;
                    if (WPJOBPORTALMessages::$wpjobportal_counter) {
                        $wpjobportal_msg['message'] = WPJOBPORTALMessages::$wpjobportal_counter . ' ' . $wpjobportal_msg['message'];
                    }
                }
                break;
            case WPJOBPORTAL_SET_DEFAULT:
                $wpjobportal_msg2 = esc_html(__('has been set as default', 'wp-job-portal'));
                if ($wpjobportal_msg1)
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2;
                break;
            case WPJOBPORTAL_UNPUBLISH_DEFAULT_ERROR:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg['message'] = esc_html(__('Unpublished field cannot set default', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_SET_DEFAULT_ERROR:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg2 = esc_html(__('has not been set as default', 'wp-job-portal'));
                if ($wpjobportal_msg1)
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2;
                break;
            case WPJOBPORTAL_STATUS_CHANGED:
                $wpjobportal_msg2 = esc_html(__('status has been updated', 'wp-job-portal'));
                if ($wpjobportal_msg1)
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2;
                break;
            case WPJOBPORTAL_STATUS_CHANGED_ERROR:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg2 = esc_html(__('has not been updated', 'wp-job-portal'));
                if ($wpjobportal_msg1)
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2;
                break;
            case WPJOBPORTAL_IN_USE:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg2 = esc_html(__('is in use', 'wp-job-portal'));
                $wpjobportal_msg3 = esc_html(__('can not deleted it', 'wp-job-portal'));
                if ($wpjobportal_msg1)
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2 . ', ' . $wpjobportal_msg3;
                break;
            case WPJOBPORTAL_ALREADY_EXIST:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg2 = esc_html(__('already exist', 'wp-job-portal'));
                if ($wpjobportal_msg1)
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2;
                break;
            case WPJOBPORTAL_FILE_TYPE_ERROR:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg['message'] = esc_html(__('File type error', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_FILE_SIZE_ERROR:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg['message'] = esc_html(__('File size error', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_ENABLED:
                $wpjobportal_msg['status'] = "updated";
                $wpjobportal_msg2 = esc_html(__('has been enabled', 'wp-job-portal'));
                if ($wpjobportal_msg1) {
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2;
                }
                break;
            case WPJOBPORTAL_PACKAGE_ALREADY_PURCHASED:
                $wpjobportal_msg['status'] = "error";
                $wpjobportal_msg2 = esc_html(__('Can not buy free package more than once', 'wp-job-portal'));
                $wpjobportal_msg['message'] = $wpjobportal_msg2;
                break;
            case WPJOBPORTAL_DISABLED:
                $wpjobportal_msg['status'] = "updated";
                $wpjobportal_msg2 = esc_html(__('has been disabled', 'wp-job-portal'));
                if ($wpjobportal_msg1) {
                    $wpjobportal_msg['message'] = $wpjobportal_msg1 . ' ' . $wpjobportal_msg2;
                }
                break;
        }
        return $wpjobportal_msg;
    }
        private function notEnoughCredits(){
            $wpjobportal_html = '
                    <div class="jsre-error-page-message-wrapper">
                        <div class="jsre-error-page-message-image">
                            <img alt="'.esc_attr(__('No Active Package','wp-job-portal')).'" src="'.esc_url(WPJOBPORTAL_IMAGE).'/no-package.jpg'.'" />
                        </div>
                        <div class="jsre-error-page-message-text">
                            <div class="jsre-error-page-message-txt">
                                ' . esc_html(__('You do not have enough credits','wp-job-portal')) . '
                            </div>
                        </div>
                        <div class="jsre-error-page-message-btn">
                            <a title="'.esc_attr(__('Buy Package','wp-job-portal')).'" class="jsre-error-page-message-btn-link" href="'.esc_url(wpjobportal::wpjobportal_makeUrl(array('jsreme'=>'package', 'jsrelt'=>'packages'))).'" >'. esc_html(__('Buy Package','wp-job-portal')) .'</a>
                        </div>
                    </div>
            ';
            echo wp_kses($wpjobportal_html, WPJOBPORTAL_ALLOWED_TAGS);
        }
    /** "Highest Education" → "Highest education" (the first letter stays as it is). */
    static function sentenceName($wpjobportal_name) {
        $wpjobportal_name = trim(wp_strip_all_tags(html_entity_decode((string) $wpjobportal_name, ENT_QUOTES)));
        if ($wpjobportal_name === '') {
            return '';
        }
        // Sentence case only in English, where the names are Title Case ("Job Type" -> "Job type").
        // Other languages keep the translated name as it is: German capitalises every noun, and
        // most translations are already in the case the sentence needs.
        $wpjobportal_locale = function_exists('determine_locale') ? determine_locale() : get_locale();
        if (strpos((string) $wpjobportal_locale, 'en') !== 0) {
            return $wpjobportal_name;
        }
        $wpjobportal_first = function_exists('mb_substr') ? mb_substr($wpjobportal_name, 0, 1) : substr($wpjobportal_name, 0, 1);
        $wpjobportal_rest = function_exists('mb_substr') ? mb_substr($wpjobportal_name, 1) : substr($wpjobportal_name, 1);
        return $wpjobportal_first . (function_exists('mb_strtolower') ? mb_strtolower($wpjobportal_rest) : strtolower($wpjobportal_rest));
    }

    /**
     * "Job type deleted." / "Job type: 3 deleted." - a whole sentence per action, so that every
     * language can put the words in its own order (the action is not a separate fragment). The
     * count is shown when more than one item was changed, or for a failure whenever it is known.
     *
     * @param string $wpjobportal_name     What was changed, e.g. Job type.
     * @param string $wpjobportal_action   deleted, not_deleted, published, not_published, unpublished, not_unpublished.
     * @param bool   $wpjobportal_is_error True for the not_* actions.
     * @return string Escaped message.
     */
    static function doneMessage($wpjobportal_name, $wpjobportal_action, $wpjobportal_is_error) {
        $wpjobportal_n = (int) WPJOBPORTALMessages::$wpjobportal_counter;
        $wpjobportal_name = self::sentenceName($wpjobportal_name);
        $wpjobportal_count = ($wpjobportal_n > 1 || ($wpjobportal_is_error && $wpjobportal_n > 0));
        switch ($wpjobportal_action) {
            case 'not_deleted':
                /* translators: 1: what, e.g. Job type, 2: how many */
                $wpjobportal_count_text = __('%1$s: %2$s could not be deleted.', 'wp-job-portal');
                /* translators: %s: what, e.g. Job type */
                $wpjobportal_text = __('%s could not be deleted.', 'wp-job-portal');
                break;
            case 'published':
                /* translators: 1: what, e.g. Job type, 2: how many */
                $wpjobportal_count_text = __('%1$s: %2$s published.', 'wp-job-portal');
                /* translators: %s: what, e.g. Job type */
                $wpjobportal_text = __('%s published.', 'wp-job-portal');
                break;
            case 'not_published':
                /* translators: 1: what, e.g. Job type, 2: how many */
                $wpjobportal_count_text = __('%1$s: %2$s could not be published.', 'wp-job-portal');
                /* translators: %s: what, e.g. Job type */
                $wpjobportal_text = __('%s could not be published.', 'wp-job-portal');
                break;
            case 'unpublished':
                /* translators: 1: what, e.g. Job type, 2: how many */
                $wpjobportal_count_text = __('%1$s: %2$s unpublished.', 'wp-job-portal');
                /* translators: %s: what, e.g. Job type */
                $wpjobportal_text = __('%s unpublished.', 'wp-job-portal');
                break;
            case 'not_unpublished':
                /* translators: 1: what, e.g. Job type, 2: how many */
                $wpjobportal_count_text = __('%1$s: %2$s could not be unpublished.', 'wp-job-portal');
                /* translators: %s: what, e.g. Job type */
                $wpjobportal_text = __('%s could not be unpublished.', 'wp-job-portal');
                break;
            case 'deleted':
            default:
                /* translators: 1: what, e.g. Job type, 2: how many */
                $wpjobportal_count_text = __('%1$s: %2$s deleted.', 'wp-job-portal');
                /* translators: %s: what, e.g. Job type */
                $wpjobportal_text = __('%s deleted.', 'wp-job-portal');
                break;
        }
        if ($wpjobportal_count) {
            return esc_html(sprintf($wpjobportal_count_text, $wpjobportal_name, number_format_i18n($wpjobportal_n)));
        }
        return esc_html(sprintf($wpjobportal_text, $wpjobportal_name));
    }

    static function getEntityName($wpjobportal_entity) {
        $wpjobportal_name = "";
        $wpjobportal_entity = wpjobportalphplib::wpJP_strtolower($wpjobportal_entity);
        switch ($wpjobportal_entity) {
            case WPJOBPORTAL_SALARYRANGE:$wpjobportal_name = esc_html(__('Salary Range', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_ADDRESSDATA:$wpjobportal_name = esc_html(__('Address Data', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_AGE:$wpjobportal_name = esc_html(__('Age', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_CATEGORY:$wpjobportal_name = esc_html(__('Category', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_CITY:$wpjobportal_name = esc_html(__('City', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_COMPANY:
                    $wpjobportal_name = esc_html(__('Company', 'wp-job-portal'));
                    if(WPJOBPORTALMessages::$wpjobportal_counter){
                        if(WPJOBPORTALMessages::$wpjobportal_counter >1){
                            $wpjobportal_name = esc_html(__('Companies', 'wp-job-portal'));
                        }
                    }
                break;
            case WPJOBPORTAL_RESUME:
                $wpjobportal_name = esc_html(__('Resume', 'wp-job-portal'));
                    if(WPJOBPORTALMessages::$wpjobportal_counter){
                        if(WPJOBPORTALMessages::$wpjobportal_counter >1){
                            $wpjobportal_name = esc_html(__('Resume', 'wp-job-portal'));
                        }
                    }
                break;
            case 'company':
                    $wpjobportal_name = esc_html(__('Company', 'wp-job-portal'));
                    if(WPJOBPORTALMessages::$wpjobportal_counter){
                        if(WPJOBPORTALMessages::$wpjobportal_counter >1){
                            $wpjobportal_name = esc_html(__('Companies', 'wp-job-portal'));
                        }
                    }
                break;
            case 'featuredcompany':$wpjobportal_name = esc_html(__('Featured Company', 'wp-job-portal'));
                break;
            case 'message':$wpjobportal_name = esc_html(__('Message', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_COUNTRY:$wpjobportal_name = esc_html(__('Country', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_CURRENCY:$wpjobportal_name = esc_html(__('Currency', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_CUSTOMFIELD:
            case WPJOBPORTAL_FIELDORDERING:$wpjobportal_name = esc_html(__('Field', 'wp-job-portal'));
                break;
            case 'department':case 'departments':$wpjobportal_name = esc_html(__('Department', 'wp-job-portal'));
                break;
            case 'coverletter':case 'coverletters':$wpjobportal_name = esc_html(__('Cover Letter', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_EMPLOYERPACKAGES:$wpjobportal_name = esc_html(__('Employer package', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_EXPERIENCE:$wpjobportal_name = esc_html(__('Experience', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_HIGHESTEDUCATION:$wpjobportal_name = esc_html(__('Highest Education', 'wp-job-portal'));
                break;
            case 'job':
                $wpjobportal_name = esc_html(__('Job', 'wp-job-portal'));
                if(WPJOBPORTALMessages::$wpjobportal_counter){
                    if(WPJOBPORTALMessages::$wpjobportal_counter >1){
                        $wpjobportal_name = esc_html(__('Jobs', 'wp-job-portal'));
                    }
                }
                break;
             case 'jobtype':$wpjobportal_name = esc_html(__('Job type', 'wp-job-portal'));
                break;
            case 'featuredjob':$wpjobportal_name = esc_html(__('Featured Job', 'wp-job-portal'));
                break;
            case 'jobalert':$wpjobportal_name = esc_html(__('Job Alert', 'wp-job-portal'));
                break;
            case 'jobstatus':$wpjobportal_name = esc_html(__('Job Status', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_JOBTYPE:$wpjobportal_name = esc_html(__('Job type', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_SALARYRANGE:$wpjobportal_name = esc_html(__('Salary Range', 'wp-job-portal'));
                break;
            case 'city':$wpjobportal_name = esc_html(__('City', 'wp-job-portal'));
            break;
            case WPJOBPORTAL_SALARYRANGETYPE:$wpjobportal_name = esc_html(__('Salary Range Type', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_SHIFT:$wpjobportal_name = esc_html(__('Shift', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_STATE:$wpjobportal_name = esc_html(__('State', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_USER:$wpjobportal_name = esc_html(__('User', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_USERROLE:$wpjobportal_name = esc_html(__('User Role', 'wp-job-portal'));
                break;
            case 'tag':$wpjobportal_name = esc_html(__('Tag', 'wp-job-portal'));
                break;
            case 'shortlisted':$wpjobportal_name = esc_html(__('Saved job', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_CONFIGURATION:$wpjobportal_name = esc_html(__('Configuration', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_EMAILTEMPLATE:$wpjobportal_name = esc_html(__('Email Template', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_JOBSAVESEARCH:$wpjobportal_name = esc_html(__('Job Search', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_RESUMESEARCH:$wpjobportal_name = esc_html(__('Resume Search', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_RECORD:
            case 'record':
                // 2026-11-19: was "record(s)".
                $wpjobportal_name = esc_html(__('Item', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_SLUG:
                    $wpjobportal_name = esc_html(__('Slug', 'wp-job-portal')).'('. esc_html(__('s','wp-job-portal')) .')';
                break;
            case 'slug':
                $wpjobportal_name = esc_html(__('Slug', 'wp-job-portal')).'('. esc_html(__('s','wp-job-portal')) .')';
            break;
             case 'currency':$wpjobportal_name = esc_html(__('Currency', 'wp-job-portal'));
                break;
            case 'country':$wpjobportal_name = esc_html(__('Country', 'wp-job-portal'));
            break;
            case 'state':$wpjobportal_name = esc_html(__('State', 'wp-job-portal'));
                break;
            case 'prefix':
                $wpjobportal_name = esc_html(__('Prefix', 'wp-job-portal')).'('. esc_html(__('s','wp-job-portal')) .')';
            break;
            case 'folder':$wpjobportal_name = esc_html(__('Folder', 'wp-job-portal'));
                break;
            case 'folderresume':$wpjobportal_name = esc_html(__('Folder Resume', 'wp-job-portal'));
                break;
            case 'resume':
                $wpjobportal_name = esc_html(__('Resume', 'wp-job-portal'));
                if(WPJOBPORTALMessages::$wpjobportal_counter){
                    if(WPJOBPORTALMessages::$wpjobportal_counter >1){
                        $wpjobportal_name = esc_html(__('Resume', 'wp-job-portal'));
                    }
                }
                break;
            case 'featuredresume':$wpjobportal_name = esc_html(__('Featured Resume', 'wp-job-portal'));
            case 'folder':$wpjobportal_name = esc_html(__('Folder', 'wp-job-portal'));
            break;
            case 'folderresume':$wpjobportal_name = esc_html(__('Folder Resume', 'wp-job-portal'));
                break;
            case WPJOBPORTAL_PREFIX:
                    $wpjobportal_name = esc_html(__('Prefix', 'wp-job-portal')).'('. esc_html(__('s','wp-job-portal')) .')';
                break;
            break;
        case 'resumesearch':$wpjobportal_name = esc_html(__('Resume Search', 'wp-job-portal'));
            break;
        // Named for what the visitor sees, not for the module: "Saved search
        // has been successfully saved" reads better than "Job Search has".
        case 'jobsearch':$wpjobportal_name = esc_html(__('Saved search', 'wp-job-portal'));
            break;
        case 'package':$wpjobportal_name=esc_html(__('Package','wp-job-portal'));
            break;
            case 'purchasehistory':$wpjobportal_name=esc_html(__('Package','wp-job-portal'));
            break;
        case 'user':$wpjobportal_name = esc_html(__('User', 'wp-job-portal'));
                break;
        case 'userrole':$wpjobportal_name = esc_html(__('User Role', 'wp-job-portal'));
            break;
         case 'configuration':$wpjobportal_name = esc_html(__('Configuration', 'wp-job-portal'));
            break;
        case 'highesteducation':$wpjobportal_name = esc_html(__('Highest Education', 'wp-job-portal'));
                break;
        case 'category':$wpjobportal_name = esc_html(__('Category', 'wp-job-portal'));
                break;
        case 'salaryrangetype':$wpjobportal_name = esc_html(__('Salary Range Type', 'wp-job-portal'));
                break;
        case 'emailtemplate':$wpjobportal_name = esc_html(__('Email Template', 'wp-job-portal'));
                break;
        case 'careerlevel':$wpjobportal_name = esc_html(__('Career Level', 'wp-job-portal'));
                break;
        case 'employer':$wpjobportal_name = esc_html(__('Employer', 'wp-job-portal'));
                break;
        case 'jobseeker':$wpjobportal_name = esc_html(__('Job Seeker', 'wp-job-portal'));
                break;
        case 'invoice':$wpjobportal_name = esc_html(__('Invoice', 'wp-job-portal'));
                break;
        case 'customfield':
            case 'fieldordering':$wpjobportal_name = esc_html(__('Field', 'wp-job-portal'));
                break;
        case 'wpjobportal':
            $wpjobportal_name = esc_html(__('Options', 'wp-job-portal'));
                break;
        case 'addressdata':
            $wpjobportal_name = esc_html(__('Address Data', 'wp-job-portal'));
                break;
        }
        return $wpjobportal_name;
    }

    public static function showMessage($message,$type,$return=0) {
        $wpjobportal_divHtml = '';
        if($type == 'updated'){
            $alert_class = 'success';
            $wpjobportal_img_name = 'job-alert-successful.png';
        }else if($type == 'saved'){
            $alert_class = 'success';
            $wpjobportal_img_name = 'job-alert-successful.png';
        }else if($type == 'error'){
            $alert_class = 'danger';
            $wpjobportal_img_name = 'job-alert-unsuccessful.png';
        }
        $wpjobportal_divHtml .= '<div class="alert alert-' . $alert_class . '" role="alert" id="autohidealert">
            <img class="leftimg" src="'.esc_url(WPJOBPORTAL_PLUGIN_URL).'includes/images/'.$wpjobportal_img_name.'" />
            <button type="button" class="close" data-dismiss="alert" aria-label="' . esc_attr__('Close', 'wp-job-portal') . '">
                <span aria-hidden="true">&times;</span>
            </button>
            '. $message . '
        </div>';
        if($return){
            return $wpjobportal_divHtml;
        }
        echo wp_kses($wpjobportal_divHtml, WPJOBPORTAL_ALLOWED_TAGS);
    }

}

?>
