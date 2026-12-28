<?php if (!defined('ABSPATH')) die('Restricted Access');

// document title (<title> tag value)
// returning any non empty value stops the regular excution of code and prints this value as title
// 99 makes sure that this is executed last to avoid getting it overridden

// add_filter('pre_get_document_title', 'wp_job_portal_document_title', 99);

// function wp_job_portal_document_title($title) {
//     $wpjobportal_resumeid = isset(wpjobportal::$_data[0]['personal_section']->id) ? wpjobportal::$_data[0]['personal_section']->id : '';
//     if($wpjobportal_resumeid == ''){
//         return '';
//     }
//     $wpjobportal_resume_title_options = get_option('wpjobportal_resume_document_title_settings');
//     $wpjobportal_resume_document_title = WPJOBPORTALincluder::getJSModel('resume')->makeResumeSeoDocumentTitle($wpjobportal_resume_title_options , $wpjobportal_resumeid);
//     return $wpjobportal_resume_document_title;
// }


?>
<?php $wpjobportal_protocol = is_ssl() ? "https://" : "http://"; ?>
<?php
    $wpjobportal_mappingservices = wpjobportal::$_config->getConfigValue('mappingservice');
    if($wpjobportal_mappingservices == "gmap"){
        $wpjobportal_filekey = WPJOBPORTALincluder::getJSModel('common')->getGoogleMapApiAddress();
        //echo $wpjobportal_filekey;
        wp_enqueue_script( 'jp-google-map', $wpjobportal_filekey, array(), '1.1.1', false );
    ?>
    <?php }elseif ($wpjobportal_mappingservices == "osm") {
        wp_enqueue_script( 'wpjobportal-ol-script', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/js/ol.min.js', array(), wpjobportal_asset_version('includes/js/ol.min.js'), false );
        wp_enqueue_style('wpjobportal-ol-style', esc_url(WPJOBPORTAL_PLUGIN_URL) . 'includes/css/ol.min.css', array(), wpjobportal_asset_version('includes/css/ol.min.css'));
    }
    // the extra checks are for print resume on deleted resume
if(isset(wpjobportal::$_data[0]) && isset(wpjobportal::$_data[0]['personal_section']) && !empty(wpjobportal::$_data[0]['personal_section']) ) {

    wp_register_script( 'wpjobportal-inline-handle', '', array(), WPJOBPORTAL_VERSION, false );
    wp_enqueue_script( 'wpjobportal-inline-handle' );

    // 2.9.4 (owner decision 5 A, 10 Dec 2026): opened from an application of the viewer's own job -> Send Message starts
    // with the subject "About <job>", as the Recruit workspace does.
    $wpjobportal_sm_jobid = absint(WPJOBPORTALrequest::getVar('jobid', null, 0));
    $wpjobportal_sm_subject = '';
    if ($wpjobportal_sm_jobid > 0 && WPJOBPORTALincluder::getJSModel('job')->getIfJobOwner($wpjobportal_sm_jobid) === true) {
        $wpjobportal_sm_title = (string) WPJOBPORTALincluder::getJSModel('job')->getJobTitleById($wpjobportal_sm_jobid);
        if ($wpjobportal_sm_title !== '') {
            $wpjobportal_sm_subject = sprintf(/* translators: %s: job title */ __('About %s', 'wp-job-portal'), wp_strip_all_tags($wpjobportal_sm_title));
        }
    }
    $wpjobportal_inline_js_script = "
        var ajaxurl = \"" . esc_url_raw(admin_url('admin-ajax.php')) ."\";
        var wpjpSmSubject = '" . esc_js($wpjobportal_sm_subject) . "';
        jQuery(document).ready(function(){
            var print_link = document.getElementById('print-link');
            if (print_link) {
                var href = \"" . esc_url_raw(wpjobportal::wpjobportal_makeUrl(array('wpjobportalme'=>'resume', 'wpjobportallt'=>'printresume', 'wpjobportalid'=>wpjobportal::$_data[0]['personal_section']->id, 'wpjobportalpageid'=>wpjobportal::wpjobportal_getPageid()))) ."\";
                print_link.addEventListener('click', function (event) {
                    print = window.open(href, 'print_win', 'width=1024, height=800, scrollbars=yes');
                    event.preventDefault();
                }, false);
            }
        });
        function showPopupAndSetValues() {
            jQuery('div#full_background').show();
            jQuery('div#popup-main-outer.coverletter').show();
            jQuery('div#popup-main.coverletter').slideDown('slow');
            jQuery('div#full_background').click(function () {
                closePopup();
            });
            jQuery('img#popup_cross').click(function () {
                closePopup();
            });
        }

        function closePopup() {
            var themecall = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : 0;
            if(themecall == 0){
                jQuery('div#popup-main-outer').slideUp('slow');
                setTimeout(function () {
                    jQuery('div#full_background, div#wjportal-popup-background').hide();
                    jQuery('div#popup-main').hide();
                }, 700);
            } else {
                jQuery('div.'+common.theme_chk_prefix+'-popup-wrp').slideUp('slow');
                setTimeout(function () {
                    jQuery('div#'+common.theme_chk_prefix+'-popup-background').hide();
                    jQuery('div.'+common.theme_chk_prefix+'-popup-wrp').hide();
                }, 700);
            }
        }

        // 2.9.4 (owner, 9 Dec): notes inside the popup instead of browser alert() boxes (= Applicants, audit F14).
        window.wpjpPopupNote = window.wpjpPopupNote || function (text, ok, anchor) {
            var a = (anchor && anchor.length) ? anchor : jQuery('input#subject');
            var box = a.closest('form');
            if (!box.length) { box = a.parent().parent(); }
            var note = box.find('.wjportal-popup-note').first();
            if (!note.length) { note = jQuery('<div class=\"wjportal-popup-note\" role=\"alert\"></div>').prependTo(box); }
            note.toggleClass('is-ok', !!ok).toggleClass('is-error', !ok).text(String(text || '').replace(/<[^>]*>/g, '').trim());
            return note;
        };

        function sendMessage() {
            var themecall = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : null;
            var uid = " . esc_attr(wpjobportal::$_data[0]['personal_section']->uid).";
            var resumeid = '". esc_attr(wpjobportal::$_data[0]['personal_section']->id)."';
            var jobid = '". absint(WPJOBPORTALrequest::getVar('jobid', null, 0))."'; // 2.9.4 (LOW): opened from an application -> tie the message to that job (server checks the job is the sender's)
            var subject = jQuery('input#subject').val();
            if (subject == '') {
                wpjpPopupNote(\"" . esc_js(__("Please fill the subject", 'wp-job-portal'))."\", false);
                return false;
            }

            is_tinyMCE_active = false;
            if (typeof(tinyMCE) != 'undefined') {
              if (tinyMCE.activeEditor == null || tinyMCE.activeEditor.isHidden() != false) {
                is_tinyMCE_active = true;
              }
            }

            if (is_tinyMCE_active == false) {
                var message = tinyMCE.get('jobseekermessage').getContent();
            } else {
                var message = jQuery('textarea#jobseekermessage').val();
            }
            if (message == '') {
                wpjpPopupNote(\"" . esc_js(__("Please fill the message", 'wp-job-portal'))."\", false);
                return false;
            }
            jQuery.post(ajaxurl, {action: \"wpjobportal_ajax\", wpjobportalme: \"message\", task: \"sendmessageresume\", subject: subject, message: message, resumeid: resumeid, jobid: jobid, uid: uid, '_wpnonce':'". esc_attr(wp_create_nonce("send-message-resume"))."'}, function (data) {
                if (data) {
                    // \"pending\" = held for admin approval (Message Auto Approve off).
                    var wpjpHeld = (String(data).trim() === 'pending');
                    wpjpPopupNote(wpjpHeld ? \"" . esc_js(__("Message sent. The job seeker will see it after the admin approves it.", 'wp-job-portal'))."\" : \"" . esc_js(__("Message sent", 'wp-job-portal'))."\", true);
                    setTimeout(function () {
                        if(null != themecall){
                            closePopupJobManager();
                        }else{
                            closePopup();
                        }
                    }, wpjpHeld ? 4000 : 1500);
                }else{
                    wpjpPopupNote(\"" . esc_js(__("Message not sent", 'wp-job-portal'))."\", false);
                }
            });
        }

        function sendMessageJobseeker() {
            var themecall = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : 0;
            if (wpjpSmSubject && jQuery('input#subject').val() === '') { jQuery('input#subject').val(wpjpSmSubject); }
            if(themecall == 0){
                jQuery('div#wjportal-popup-background').show();
                jQuery('div#popup-main-outer.sendmessage').show();
                jQuery('div#popup-main.sendmessage').slideDown('slow');
                jQuery('div#wjportal-popup-background').click(function () {
                    closePopup();
                });
                jQuery('img#wjportal-popup-close-btn').click(function () {
                    closePopup();
                });
            }else{
                jQuery('div.'+common.theme_chk_prefix+'-popup-wrp').slideDown('slow');
                jQuery('div#'+common.theme_chk_prefix+'-popup-background').show();
                jQuery('div#'+common.theme_chk_prefix+'-popup-wrp').slideDown();
                jQuery('.'+common.theme_chk_prefix+'-popup-close-icon').click(function () {
                    closePopup(1);
                });
                jQuery('div#'+common.theme_chk_prefix+'-popup-background').click(function () {
                    closePopup(1);
                });
            }
            // per listing mode popup conficts with send message popup since they are using same container.
            jQuery('#payment-popup').hide();
        }

          var wpjpContactPopupBusy = false;
          function getPackagePopup(resumeid) {
            // 2.9.6: the popup waits for the server, and nothing showed that the click worked, so people clicked again
            // (each click sent another request). Now the button says it is loading, repeat clicks wait, and the popup opens quickly.
            if (wpjpContactPopupBusy) {
                return false;
            }
            wpjpContactPopupBusy = true;
            var wpjpContactBtns = jQuery('a[onclick^=\"getPackagePopup\"]');
            wpjpContactBtns.each(function () {
                jQuery(this).data('wpjpHtml', jQuery(this).html()).attr('aria-busy', 'true').css({opacity: 0.7, cursor: 'progress'}).text(\"" . esc_js(__('Loading…', 'wp-job-portal')) . "\");
            });
            var ajaxurl = \"" . esc_url_raw(admin_url('admin-ajax.php')) ."\";
            var jppage_id = ". esc_attr(wpjobportal::wpjobportal_getPageid()) .";
            jQuery.post(ajaxurl, {action: 'wpjobportal_ajax', wpjobportalme: 'resume', task: 'getPackagePopupForResumeContactDetail', wpjobportalid: resumeid, '_wpnonce':'". esc_attr(wp_create_nonce("get-package-popup-for-resume-contact-detail"))."',wpjobportalpageid:jppage_id}, function (data) {
                if (data) {
                    if(jQuery('#package-popup').length)
                    jQuery('#package-popup').remove();
                    jQuery('body').append(data);
                    jQuery('#wjportal-popup-background').show();
                    jQuery('#package-popup').slideDown('fast');

                } else {
                    jQuery('div.logo-container').append(\"<span style='color:Red;'>". esc_html(__('Error While Adding Feature job', 'wp-job-portal'))."\");
                }
            }).always(function () {
                wpjpContactPopupBusy = false;
                wpjpContactBtns.each(function () {
                    jQuery(this).html(jQuery(this).data('wpjpHtml')).removeAttr('aria-busy').css({opacity: '', cursor: ''});
                });
            });
            return false;
        }


        function selectPackage(packageid){
            jQuery('.package-div').css('border','1px solid #ccc');
            jQuery('.wjportal-pkg-item, .wpj-jp-pkg-item').removeClass('wjportal-pkg-selected');
            jQuery('#package-div-'+packageid).addClass('wjportal-pkg-selected');
            jQuery('#wpjobportal_packageid').val(packageid);
            jQuery('#jsre_featured_button').removeAttr('disabled');
        }
         osmMap = null;
         function initialize(lat, lang, mapdiv) {

            ";
            if($wpjobportal_mappingservices == "gmap"){
                $wpjobportal_inline_js_script .= "
                        var myLatlng = new google.maps.LatLng(lat, lang);
                        var myOptions = {
                            zoom: 8,
                            center: myLatlng,
                            mapTypeId: google.maps.MapTypeId.ROADMAP
                        }
                        //var map = new google.maps.Map(document.getElementById(mapdiv), myOptions);
                        var map = new google.maps.Map(document.getElementById(mapdiv), myOptions);
                        var marker = new google.maps.Marker({
                            map: mapdiv,
                            position: myLatlng
                        });";
           }elseif ($wpjobportal_mappingservices == "osm") {
                $wpjobportal_inline_js_script .= "
                    var coordinate = [parseFloat(lang),parseFloat(lat)];
                    if(!osmMap){
                        osmMap = new ol.Map({
                            target: mapdiv,
                            layers: [
                                new ol.layer.Tile({
                                    source: new ol.source.OSM()
                                })
                            ],
                        });
                    }
                    osmMap.setView(new ol.View({
                        center: ol.proj.fromLonLat(coordinate),
                        zoom: 20
                    }));
                    osmAddMarker(osmMap, coordinate);
                    ";
            }
            $wpjobportal_inline_js_script .= "
        }

        jQuery(document).ready(function () {
            jQuery('div.resume-map div.row-title').click(function (e) {
                e.preventDefault();
                var img1 = '". esc_url_raw(WPJOBPORTAL_PLUGIN_URL) . "includes/images/resume/show-map.png';
                var img2 = '". esc_url_raw(WPJOBPORTAL_PLUGIN_URL) . "includes/images/resume/hide-map.png';
                var pdiv = jQuery(this).parent();
                var mdiv = jQuery(pdiv).find('div.row-value');
                if (jQuery(mdiv).css('display') == 'none') {
                    jQuery(mdiv).show();
                    jQuery(this).find('img').attr('src', img2);
                } else {
                    jQuery(mdiv).hide();
                    jQuery(this).find('img').attr('src', img1);
                }
            });
        });
    ";
    wp_add_inline_script( 'wpjobportal-inline-handle', $wpjobportal_inline_js_script );
?>
<?php if(wpjobportal::$wpjobportal_theme_chk == 1) { ?>
<?php
    $wpjobportal_inline_js_script = "
        jQuery(document).ready(function(){
            jQuery('#proceedPaymentBtn').click(function(){
                jQuery('div#'+common.theme_chk_prefix+'-popup-background').show();
                jQuery('#payment-popup').slideDown('slow');
            });
            jQuery('div#'+common.theme_chk_prefix+'-popup-background, .'+common.theme_chk_prefix+'-popup-close-icon').click(function(){
                jQuery('div#wjportal-popup-background').hide();
                jQuery('div#'+common.theme_chk_prefix+'-popup-background').hide();
                jQuery('#payment-popup').slideUp('slow');
            });
        });
    ";
    wp_add_inline_script( 'wpjobportal-inline-handle', $wpjobportal_inline_js_script );
?>
<?php } else {?>
<?php
    $wpjobportal_inline_js_script = "
        jQuery(document).ready(function(){
            jQuery('#proceedPaymentBtn').click(function(){
                jQuery('div#wjportal-popup-background').show();
                jQuery('#payment-popup').slideDown('slow');
            });
        });
    ";
    wp_add_inline_script( 'wpjobportal-inline-handle', $wpjobportal_inline_js_script );
?>
<?php }
} ?>
