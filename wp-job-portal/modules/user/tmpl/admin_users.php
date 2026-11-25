<?php
if (!defined('ABSPATH')) die('Restricted Access');
/*
 * Setup › Users (design 4, built from the Jobs list's parts).
 * Classic screen: admin_users_classic.php.
 */
WPJOBPORTAL_Admin_Jobs_List_UI::enqueue();
if (!WPJOBPORTALincluder::getTemplate('templates/admin/header', array('wpjobportal_module' => 'user'))) {
    return;
}

$wpjobportal_list = wpjobportal::$_data['userlist'];
$wpjobportal_f = $wpjobportal_list['filter'];
$wpjobportal_counts = $wpjobportal_list['counts'];
$link = function ($args = array()) use ($wpjobportal_f) {
    $current = $wpjobportal_f;
    if ($current['view'] === 'all') {
        $current['view'] = '';
    }
    if ($current['sort'] === 'created|-1') {
        $current['sort'] = '';
    }
    return WPJOBPORTAL_Admin_List_UI::url('wpjobportal_user', $current, $args);
};
$wpjobportal_here = $link(array('pagenum' => WPJOBPORTALpagination::$_currentpage > 1 ? WPJOBPORTALpagination::$_currentpage : null));
$wpjobportal_nonce = wp_create_nonce('wpjobportal_user_nonce');
$wpjobportal_dateformat = wpjobportal::$_configuration['date_format'];
$self = (int) WPJOBPORTALincluder::getJSModel('user')->getUserIDByWPUid(get_current_user_id());
$wpjobportal_views = array(
    'all' => array(__('All', 'wp-job-portal'), ''),
    'employer' => array(__('Employers', 'wp-job-portal'), '#4f46e5'),
    'jobseeker' => array(__('Job Seekers', 'wp-job-portal'), '#059669'),
    'norole' => array(__('No Portal Role', 'wp-job-portal'), '#6b7280'),
    'disabled' => array(__('Disabled', 'wp-job-portal'), '#dc2626'),
);
// The last two only when there is something in them (or one is open).
foreach (array('norole', 'disabled') as $wpjobportal_key) {
    if ($wpjobportal_counts[$wpjobportal_key] === 0 && $wpjobportal_f['view'] !== $wpjobportal_key) {
        unset($wpjobportal_views[$wpjobportal_key]);
    }
}
$wpjobportal_roles = array(1 => array('feat', __('Employer', 'wp-job-portal')), 2 => array('ok', __('Job Seeker', 'wp-job-portal')));
$wpjobportal_upload = wp_upload_dir();
$wpjobportal_data_dir = wpjobportal::$_config->getConfigurationByConfigName('data_directory');
$wpjobportal_assign_url = admin_url('admin.php?page=wpjobportal_user&wpjobportallt=assignrole');
?>
<?php
/* 2026-11 redesign: same design as the Jobs list (parts: WPJOBPORTAL_Admin_Jobs_List_UI). */
$ui = 'WPJOBPORTAL_Admin_Jobs_List_UI';
$wpjobportal_tabs = array();
foreach ($wpjobportal_views as $wpjobportal_key => $wpjobportal_v) {
    $wpjobportal_tabs[$wpjobportal_key] = $wpjobportal_v[0];
}
$wpjobportal_any_filter = ($wpjobportal_f['q'] !== '' || $wpjobportal_f['view'] !== 'all');
$wpjobportal_icon = 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8';
?>
<div id="wpjobportaladmin-wrapper" class="wjpl-page">
    <div id="wpjobportaladmin-leftmenu">
        <?php WPJOBPORTALincluder::getClassesInclude('wpjobportaladminsidemenu'); ?>
    </div>
    <div id="wpjobportaladmin-data">
        <div class="wjpl wjjl">
            <?php
            // A section's first page is one level deep: no breadcrumb (frame A).
            WPJOBPORTAL_Admin_List_UI::top_bar(array(array('label' => __('Users', 'wp-job-portal'))));
            $wpjobportal_summary = implode('  ·  ', array(
                /* translators: %s: number of users */
                sprintf(_n('%s user', '%s users', $wpjobportal_counts['all'], 'wp-job-portal'), number_format_i18n($wpjobportal_counts['all'])),
                /* translators: %s: number of employers */
                sprintf(_n('%s employer', '%s employers', $wpjobportal_counts['employer'], 'wp-job-portal'), number_format_i18n($wpjobportal_counts['employer'])),
                /* translators: %s: number of job seekers */
                sprintf(_n('%s job seeker', '%s job seekers', $wpjobportal_counts['jobseeker'], 'wp-job-portal'), number_format_i18n($wpjobportal_counts['jobseeker'])),
            ));
            $ui::head(__('Users', 'wp-job-portal'), $wpjobportal_summary, array(
                __('User Profile Fields', 'wp-job-portal') => admin_url('admin.php?page=wpjobportal_fieldordering&ff=4'),
                __('WordPress Users', 'wp-job-portal') => admin_url('users.php'),
            ), array('label' => __('Assign Role', 'wp-job-portal'), 'url' => $wpjobportal_assign_url));

            $ui::card_open(__('Users', 'wp-job-portal'));
            $ui::tabs($wpjobportal_tabs, $wpjobportal_counts, $wpjobportal_f['view'], function ($wpjobportal_key) use ($link) {
                return $link(array('view' => $wpjobportal_key === 'all' ? null : $wpjobportal_key, 'pagenum' => null));
            }, __('User role', 'wp-job-portal'));
            $ui::filters_open(array('page' => 'wpjobportal_user', 'view' => $wpjobportal_f['view'] !== 'all' ? $wpjobportal_f['view'] : '', 'sort' => $wpjobportal_f['sort'] !== 'created|-1' ? $wpjobportal_f['sort'] : ''));
            $ui::search('q', $wpjobportal_f['q'], __('Search name, email, login, company or resume', 'wp-job-portal'), __('Search users', 'wp-job-portal'));
            $ui::reset_link($wpjobportal_any_filter, admin_url('admin.php?page=wpjobportal_user'));
            $ui::sort_menu(array(
                'created|-1' => __('Newest First', 'wp-job-portal'),
                'created|1' => __('Oldest First', 'wp-job-portal'),
                'name|1' => __('Name A–Z', 'wp-job-portal'),
                'name|-1' => __('Name Z–A', 'wp-job-portal'),
                'login|1' => __('Login A–Z', 'wp-job-portal'),
                'login|-1' => __('Login Z–A', 'wp-job-portal'),
                'role|1' => __('Role', 'wp-job-portal'),
                'stat|1' => __('Status', 'wp-job-portal'),
            ), $wpjobportal_f['sort'], 'created|-1', function ($sort) use ($link) {
                return $link(array('sort' => $sort, 'pagenum' => null));
            });
            $ui::filters_close();

            $ui::bulkform_open(admin_url('admin.php?page=wpjobportal_user'), 'bulkusers', $wpjobportal_nonce, $wpjobportal_here);
            if (!empty($wpjobportal_list['rows'])) :
                $ui::table_open(array(
                    array('wjjl-c-job', __('User', 'wp-job-portal')),
                    array('wjjl-c-role', __('Role', 'wp-job-portal')),
                    array('wjjl-c-owner', __('Company / Resume', 'wp-job-portal')),
                    array('wjjl-c-status', __('Status', 'wp-job-portal')),
                    array('wjjl-c-exp', __('Joined', 'wp-job-portal')),
                    array('wjjl-c-acts', __('Actions', 'wp-job-portal')),
                ), __('Select all users', 'wp-job-portal'), 'wjjl-table-main');
                foreach ($wpjobportal_list['rows'] as $wpjobportal_u) :
                    $id = (int) $wpjobportal_u->id;
                    $wpjobportal_name = trim((string) $wpjobportal_u->first_name . ' ' . (string) $wpjobportal_u->last_name);
                    /* translators: %d: user id */
                    $wpjobportal_shown = $wpjobportal_name !== '' ? $wpjobportal_name : ((string) $wpjobportal_u->user_login !== '' ? (string) $wpjobportal_u->user_login : sprintf(__('User #%d', 'wp-job-portal'), $id));
                    $wpjobportal_detail = admin_url('admin.php?page=wpjobportal_user&wpjobportallt=userdetail&id=' . $id);
                    $wpjobportal_photo = trim((string) $wpjobportal_u->photo) !== '' ? $wpjobportal_upload['baseurl'] . '/' . $wpjobportal_data_dir . '/data/profile/profile_' . (int) $wpjobportal_u->uid . '/profile/' . $wpjobportal_u->photo : '';
                    $wpjobportal_is_self = $id === $self;
                    $wpjobportal_enabled = (int) $wpjobportal_u->status === 1;
                    $wpjobportal_meta = array();
                    if (trim((string) $wpjobportal_u->emailaddress) !== '') { $wpjobportal_meta[] = array('', (string) $wpjobportal_u->emailaddress); }
                    /* translators: %s: WordPress login */
                    if ((string) $wpjobportal_u->user_login !== '') { $wpjobportal_meta[] = array('', sprintf(__('Login %s', 'wp-job-portal'), $wpjobportal_u->user_login)); }
                    $wpjobportal_meta[] = array('', '#' . $id);
                    $wpjobportal_owns = array();
                    $wpjobportal_first = '';
                    if ((int) $wpjobportal_u->totalcompanies || (int) $wpjobportal_u->totaljobs) {
                        $wpjobportal_first = (string) $wpjobportal_u->companyname;
                        /* translators: %s: number of companies */
                        $wpjobportal_owns[] = sprintf(_n('%s company', '%s companies', (int) $wpjobportal_u->totalcompanies, 'wp-job-portal'), number_format_i18n($wpjobportal_u->totalcompanies));
                        /* translators: %s: number of jobs */
                        $wpjobportal_owns[] = sprintf(_n('%s job', '%s jobs', (int) $wpjobportal_u->totaljobs, 'wp-job-portal'), number_format_i18n($wpjobportal_u->totaljobs));
                    }
                    if ((int) $wpjobportal_u->totalresumes || (int) $wpjobportal_u->totalapps) {
                        if ($wpjobportal_first === '') { $wpjobportal_first = wpjobportal::wpjobportal_getVariableValue((string) $wpjobportal_u->resumetitle); }
                        /* translators: %s: number of resumes */
                        $wpjobportal_owns[] = sprintf(_n('%s resume', '%s resumes', (int) $wpjobportal_u->totalresumes, 'wp-job-portal'), number_format_i18n($wpjobportal_u->totalresumes));
                        /* translators: %s: number of applications */
                        $wpjobportal_owns[] = sprintf(_n('%s application', '%s applications', (int) $wpjobportal_u->totalapps, 'wp-job-portal'), number_format_i18n($wpjobportal_u->totalapps));
                    }
                    if ($wpjobportal_is_self) {
                        $ui::row_open('user_' . $id, $id, '');
                        echo '<td class="wjjl-c-cb"></td>';
                    } else {
                        $ui::row_open('user_' . $id, $id, sprintf(/* translators: %s: user name */ __('Select %s', 'wp-job-portal'), $wpjobportal_shown));
                    }
                    $ui::main_cell(array('title' => $wpjobportal_shown, 'url' => $wpjobportal_detail, 'badges' => $wpjobportal_is_self ? array(array('mode', __('You', 'wp-job-portal'))) : array(), 'meta' => $wpjobportal_meta, 'img' => $wpjobportal_photo, 'initials' => $ui::initials($wpjobportal_shown), 'round' => true));
                    ?>
                    <td class="wjjl-c-role" data-label="<?php echo esc_attr__('Role', 'wp-job-portal'); ?>">
                        <?php if (isset($wpjobportal_roles[(int) $wpjobportal_u->roleid])) : ?>
                            <span class="wjjl-pill wjjl-p-<?php echo (int) $wpjobportal_u->roleid === 1 ? 'info' : 'ok'; ?>"><?php echo esc_html($wpjobportal_roles[(int) $wpjobportal_u->roleid][1]); ?></span>
                        <?php else : ?>
                            <span class="wjjl-muted"><?php echo esc_html__('No Portal Role', 'wp-job-portal'); ?></span>
                        <?php endif; ?>
                        <?php if ($wpjobportal_u->wprolename !== '') : ?><div class="wjjl-small"><?php echo esc_html(sprintf(/* translators: %s: WordPress role name */ __('WordPress: %s', 'wp-job-portal'), $wpjobportal_u->wprolename)); ?></div><?php endif; ?>
                    </td>
                    <?php
                    $ui::text_cell('wjjl-c-owner wjjl-c-wrap', __('Company / Resume', 'wp-job-portal'), $wpjobportal_owns ? (trim($wpjobportal_first) !== '' ? $wpjobportal_first : '—') : '', $wpjobportal_owns ? implode(' · ', $wpjobportal_owns) : '', '', __('Nothing yet', 'wp-job-portal'));
                    $ui::status_cell($wpjobportal_enabled ? 'ok' : 'bad', $wpjobportal_enabled ? __('Enabled', 'wp-job-portal') : __('Disabled', 'wp-job-portal'), $wpjobportal_enabled ? __('Can sign in', 'wp-job-portal') : __('Cannot use the portal', 'wp-job-portal'), '', 0, sprintf(/* translators: %s: date */ __('Joined %s', 'wp-job-portal'), $ui::date($wpjobportal_u->created)));
                    $ui::text_cell('wjjl-c-exp', __('Joined', 'wp-job-portal'), $ui::date($wpjobportal_u->created));
                    $wpjobportal_menu = array();
                    if ($wpjobportal_u->wprole !== 'administrator') {
                        $wpjobportal_menu[] = array('label' => __('Change Role', 'wp-job-portal'), 'url' => admin_url('admin.php?page=wpjobportal_user&wpjobportallt=changerole&wpjobportalid=' . $id));
                    }
                    if ($wpjobportal_u->wpuid) {
                        $wpjobportal_menu[] = array('label' => __('WordPress Profile', 'wp-job-portal'), 'url' => admin_url('user-edit.php?user_id=' . (int) $wpjobportal_u->wpuid));
                    }
                    if (!$wpjobportal_is_self) {
                        $wpjobportal_menu[] = array('label' => $wpjobportal_enabled ? __('Disable', 'wp-job-portal') : __('Enable', 'wp-job-portal'), 'op' => $wpjobportal_enabled ? 'disable' : 'enable', 'id' => $id);
                        $wpjobportal_menu[] = array('sep' => true);
                        $wpjobportal_menu[] = array('label' => __('Delete', 'wp-job-portal'), 'op' => 'delete', 'id' => $id, 'danger' => true);
                    }
                    $ui::actions_cell(array(array('url' => $wpjobportal_detail, 'label' => __('Details', 'wp-job-portal'), 'icon' => 'view')), $wpjobportal_menu, $wpjobportal_shown);
                    $ui::row_close();
                endforeach;
                $ui::table_close();
            else :
                $ui::empty_states((int) $wpjobportal_list['total'], (int) $wpjobportal_counts['all'], $link(array('pagenum' => null)), array(
                    'title' => __('No Users Yet', 'wp-job-portal'),
                    'text' => __('People who register as employers or job seekers appear here. You can also give a portal role to an existing WordPress user.', 'wp-job-portal'),
                    'actions' => array(__('Assign Role', 'wp-job-portal') => $wpjobportal_assign_url),
                    'add' => true,
                    'nomatch' => __('No users match these filters', 'wp-job-portal'),
                ), admin_url('admin.php?page=wpjobportal_user'), $wpjobportal_icon, array('labels' => $wpjobportal_tabs, 'counts' => $wpjobportal_counts, 'view' => $wpjobportal_f['view'], 'url' => $link(array('view' => null, 'pagenum' => null))));
            endif;
            $ui::bulkform_close();
            $ui::footer($wpjobportal_list['total'], __('user', 'wp-job-portal'), __('users', 'wp-job-portal'), function ($page) use ($link) {
                return $link(array('pagenum' => $page > 1 ? $page : null));
            });
            $ui::card_close();

            $ui::bulk_bar(array('enable' => __('Enable', 'wp-job-portal'), 'disable' => __('Disable', 'wp-job-portal'), 'delete' => __('Delete', 'wp-job-portal')));
            /* translators: %s: number of selected users (filled in by script) */
            $ui::delete_dialog(__('Delete Users?', 'wp-job-portal'), __('Selected: %s. They are deleted with their WordPress accounts. Users who still own companies, jobs or resumes are kept unless you also tick the box below.', 'wp-job-portal'), __('Also delete everything these users own (companies, jobs, resumes, applications and files). This cannot be undone.', 'wp-job-portal'), __('Delete', 'wp-job-portal'));
            ?>
        </div>
    </div>
</div>
