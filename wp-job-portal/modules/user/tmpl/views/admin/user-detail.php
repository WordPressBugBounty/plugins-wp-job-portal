<?php if (!defined('ABSPATH')) die('Restricted Access'); ?>
<?php
/**
 * Admin › Users › one user.
 *
 * 2026-11-20 redesign: same parts and words as the Users list (initials avatar,
 * role and status pills, "WordPress: …", "Joined" in the site's date format,
 * Change role / WordPress profile / Disable / Delete), one-colour line icons
 * for the counts. Old version: backups/page-review-2026-11-20/user-detail/.
 *
 * @param object $wpjobportal_user Row of wj_portal_users.
 */
$ui = 'WPJOBPORTAL_Admin_Jobs_List_UI';
$id = (int) $wpjobportal_user->id;
$wpjobportal_name = trim((string) $wpjobportal_user->first_name . ' ' . (string) $wpjobportal_user->last_name);
$wpjobportal_wp_user = !empty($wpjobportal_user->uid) ? get_userdata((int) $wpjobportal_user->uid) : false;
$wpjobportal_login = $wpjobportal_wp_user ? (string) $wpjobportal_wp_user->user_login : '';
/* translators: %d: user id */
$wpjobportal_shown = $wpjobportal_name !== '' ? $wpjobportal_name : ($wpjobportal_login !== '' ? $wpjobportal_login : sprintf(__('User #%d', 'wp-job-portal'), $id));
$wpjobportal_wprole = WPJOBPORTALincluder::getJSModel('user')->getWPRoleNameById($wpjobportal_user->uid);
$wpjobportal_wprole_name = '';
if ($wpjobportal_wprole !== '') {
    $wpjobportal_wp_roles = wp_roles()->get_names();
    $wpjobportal_wprole_name = isset($wpjobportal_wp_roles[$wpjobportal_wprole]) ? translate_user_role($wpjobportal_wp_roles[$wpjobportal_wprole]) : ucfirst($wpjobportal_wprole);
}
$wpjobportal_is_self = $id === (int) WPJOBPORTALincluder::getJSModel('user')->getUserIDByWPUid(get_current_user_id());
$wpjobportal_enabled = (int) $wpjobportal_user->status === 1;
$wpjobportal_photo = '';
if (isset($wpjobportal_user->photo) && trim((string) $wpjobportal_user->photo) !== '') {
    $wpjobportal_upload = wp_upload_dir();
    $wpjobportal_data_dir = wpjobportal::$_config->getConfigurationByConfigName('data_directory');
    $wpjobportal_photo = $wpjobportal_upload['baseurl'] . '/' . $wpjobportal_data_dir . '/data/profile/profile_' . (int) $wpjobportal_user->uid . '/profile/' . $wpjobportal_user->photo;
}
$wpjobportal_nonce_url = function ($task) use ($id) {
    return wp_nonce_url(admin_url('admin.php?page=wpjobportal_user&action=wpjobportaltask&task=' . $task . '&wpjobportalid=' . $id), 'wpjobportal_user_nonce');
};

// Counts: one tile each (icon path, number, singular, plural).
$wpjobportal_tiles = array();
$wpjobportal_icons = array(
    'companies' => 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-4h6v4M9 10h.01M15 10h.01M9 14h.01M15 14h.01',
    'jobs' => 'M3 7h18v13H3zM8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18',
    'department' => 'M12 3v6M5 21v-4h14v4M12 9v8M5 17v-3h14v3M9 3h6v6H9z',
    'jobapply' => 'M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9zM14 3v6h6M9 15l2 2 4-4',
    'resume' => 'M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9zM14 3v6h6M8 13h8M8 17h5',
);
if ((int) $wpjobportal_user->roleid === 1) {
    $wpjobportal_order = array(
        'companies' => array(__('company', 'wp-job-portal'), __('companies', 'wp-job-portal')),
        'jobs' => array(__('job', 'wp-job-portal'), __('jobs', 'wp-job-portal')),
        'department' => array(__('department', 'wp-job-portal'), __('departments', 'wp-job-portal')),
        'jobapply' => array(__('application received', 'wp-job-portal'), __('applications received', 'wp-job-portal')),
    );
} elseif ((int) $wpjobportal_user->roleid === 2) {
    $wpjobportal_order = array(
        'resume' => array(__('resume', 'wp-job-portal'), __('resumes', 'wp-job-portal')),
        'jobapply' => array(__('application sent', 'wp-job-portal'), __('applications sent', 'wp-job-portal')),
    );
} else {
    $wpjobportal_order = array();
}
foreach ($wpjobportal_order as $wpjobportal_key => $wpjobportal_words) {
    if (isset(wpjobportal::$_data[$wpjobportal_key])) {
        $n = (int) wpjobportal::$_data[$wpjobportal_key];
        $wpjobportal_tiles[] = array($wpjobportal_icons[$wpjobportal_key], $n, $n === 1 ? $wpjobportal_words[0] : $wpjobportal_words[1]);
    }
}
?>
<div class="wjjl wjud">
    <section class="wjud-card">
        <div class="wjud-who">
            <?php if ($wpjobportal_photo !== '') : ?>
                <img class="wjud-av" src="<?php echo esc_url($wpjobportal_photo); ?>" alt="">
            <?php else : ?>
                <span class="wjud-av wjud-av-txt" aria-hidden="true"><?php echo esc_html($ui::initials($wpjobportal_shown)); ?></span>
            <?php endif; ?>
            <div class="wjud-who-txt">
                <h2 class="wjud-name"><?php echo esc_html($wpjobportal_shown); ?><?php if ($wpjobportal_is_self) : ?> <span class="wjud-you"><?php echo esc_html__('You', 'wp-job-portal'); ?></span><?php endif; ?></h2>
                <div class="wjud-pills">
                    <?php if ((int) $wpjobportal_user->roleid === 1) : ?>
                        <span class="wjjl-pill wjjl-p-info"><?php echo esc_html__('Employer', 'wp-job-portal'); ?></span>
                    <?php elseif ((int) $wpjobportal_user->roleid === 2) : ?>
                        <span class="wjjl-pill wjjl-p-ok"><?php echo esc_html__('Job Seeker', 'wp-job-portal'); ?></span>
                    <?php else : ?>
                        <span class="wjjl-muted"><?php echo esc_html__('No Portal Role', 'wp-job-portal'); ?></span>
                    <?php endif; ?>
                    <span class="wjjl-pill wjjl-p-<?php echo $wpjobportal_enabled ? 'ok' : 'bad'; ?>"><span class="wjjl-pdot" aria-hidden="true"></span><?php echo esc_html($wpjobportal_enabled ? __('Enabled', 'wp-job-portal') : __('Disabled', 'wp-job-portal')); ?></span>
                    <span class="wjud-pill-note"><?php echo esc_html($wpjobportal_enabled ? __('Can sign in', 'wp-job-portal') : __('Cannot use the portal', 'wp-job-portal')); ?></span>
                </div>
            </div>
        </div>

        <dl class="wjud-facts">
            <div><dt><?php echo esc_html__('Email', 'wp-job-portal'); ?></dt><dd><?php echo trim((string) $wpjobportal_user->emailaddress) !== '' ? '<a href="mailto:' . esc_attr($wpjobportal_user->emailaddress) . '">' . esc_html($wpjobportal_user->emailaddress) . '</a>' : '—'; ?></dd></div>
            <div><dt><?php echo esc_html__('Login', 'wp-job-portal'); ?></dt><dd><?php echo esc_html($wpjobportal_login !== '' ? $wpjobportal_login : '—'); ?></dd></div>
            <div><dt><?php echo esc_html__('WordPress role', 'wp-job-portal'); ?></dt><dd><?php echo esc_html($wpjobportal_wprole_name !== '' ? $wpjobportal_wprole_name : '—'); ?></dd></div>
            <div><dt><?php echo esc_html__('Joined', 'wp-job-portal'); ?></dt><dd><?php echo esc_html($ui::date($wpjobportal_user->created)); ?></dd></div>
            <div><dt><?php echo esc_html__('User ID', 'wp-job-portal'); ?></dt><dd>#<?php echo esc_html($id); ?></dd></div>
        </dl>
        <?php
        $wpjobportal_custom_html = '';
        foreach ((array) WPJOBPORTALincluder::getObjectClass('customfields')->userFieldsData(4) as $wpjobportal_field) {
            $wpjobportal_custom_html .= wpjobportal::$_wpjpcustomfield->showCustomFields($wpjobportal_field, 12, $wpjobportal_user->params);
        }
        if (trim($wpjobportal_custom_html) !== '') : ?>
            <div class="wjud-custom wjportal-custom-field-wrp"><?php echo wp_kses($wpjobportal_custom_html, WPJOBPORTAL_ALLOWED_TAGS); ?></div>
        <?php endif; ?>

        <div class="wjud-acts">
            <?php if ($wpjobportal_wprole !== 'administrator') : ?>
                <a class="wjud-btn" href="<?php echo esc_url(admin_url('admin.php?page=wpjobportal_user&wpjobportallt=changerole&wpjobportalid=' . $id)); ?>"><?php echo esc_html__('Change Role', 'wp-job-portal'); ?></a>
            <?php endif; ?>
            <?php if ($wpjobportal_wp_user) : ?>
                <a class="wjud-btn" href="<?php echo esc_url(admin_url('user-edit.php?user_id=' . (int) $wpjobportal_user->uid)); ?>"><?php echo esc_html__('WordPress Profile', 'wp-job-portal'); ?></a>
            <?php endif; ?>
            <?php if (!$wpjobportal_is_self) : ?>
                <a class="wjud-btn" href="<?php echo esc_url($wpjobportal_nonce_url('changeuserstatus') . '&detail=1'); ?>"><?php echo esc_html($wpjobportal_enabled ? __('Disable', 'wp-job-portal') : __('Enable', 'wp-job-portal')); ?></a>
                <span class="wjud-acts-gap"></span>
                <a class="wjud-btn wjud-btn-bad" href="<?php echo esc_url($wpjobportal_nonce_url('deleteuser')); ?>" onclick="return confirm(<?php echo esc_attr(wp_json_encode(__('Delete this user and their WordPress account? A user who still owns companies, jobs or resumes is kept.', 'wp-job-portal'))); ?>);"><?php echo esc_html__('Delete', 'wp-job-portal'); ?></a>
                <a class="wjud-btn wjud-btn-bad" href="<?php echo esc_url($wpjobportal_nonce_url('enforcedeleteuser')); ?>" onclick="return confirm(<?php echo esc_attr(wp_json_encode(__('Delete this user and everything they own (companies, jobs, resumes, applications and files)? This cannot be undone.', 'wp-job-portal'))); ?>);"><?php echo esc_html__('Delete with All Data', 'wp-job-portal'); ?></a>
            <?php endif; ?>
        </div>
    </section>

    <?php if (!empty($wpjobportal_tiles)) : ?>
        <section class="wjud-card">
            <h2 class="wjud-h"><?php echo esc_html__('Activity', 'wp-job-portal'); ?></h2>
            <div class="wjud-tiles">
                <?php foreach ($wpjobportal_tiles as $wpjobportal_t) : ?>
                    <div class="wjud-tile">
                        <span class="wjud-tile-i"><?php echo wp_kses($ui::icon($wpjobportal_t[0], 18, 1.8), $ui::kses()); ?></span>
                        <span class="wjud-tile-n"><?php echo esc_html(number_format_i18n($wpjobportal_t[1])); ?></span>
                        <span class="wjud-tile-l"><?php echo esc_html($wpjobportal_t[2]); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
