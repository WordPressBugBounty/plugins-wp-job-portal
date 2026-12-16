-- WP Job Portal 2.9.4 (these changes were built as 2.9.3; 2.9.3 went live as the security release, so they ship in 2.9.4)
-- ---------------------------------------------------------------------------
-- Company cover image (shown as a banner on the company page, both designs).
-- Guarded so it can run more than once and on sites that already have it.
SET @wpjp_cover_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '#__wj_portal_companies' AND COLUMN_NAME = 'coverfilename');
SET @wpjp_cover_sql := IF(@wpjp_cover_exists = 0, 'ALTER TABLE `#__wj_portal_companies` ADD `coverfilename` VARCHAR(255) NULL DEFAULT NULL AFTER `logofilename`', 'SELECT 1');
PREPARE wpjp_cover_stmt FROM @wpjp_cover_sql;
EXECUTE wpjp_cover_stmt;
DEALLOCATE PREPARE wpjp_cover_stmt;

-- ---------------------------------------------------------------------------
-- Job form for employers: 'full' (default) or 'short' (Settings > Jobs). Kept if it already exists.
INSERT IGNORE INTO `#__wj_portal_config` (`configname`, `configvalue`, `configfor`, `addon`) VALUES ('employer_job_form', 'full', 'job', NULL);

-- ---------------------------------------------------------------------------
-- "I currently work there" (resume Employer section): the default row shipped with shifted values,
-- placeholder '16' and help text '4', so a stray "4" showed under the switch. Cleared only while they
-- still hold those shipped values (an admin's own text is kept).
UPDATE `#__wj_portal_fieldsordering` SET `placeholder` = NULL WHERE `field` = 'employer_current_status' AND `placeholder` = '16';
UPDATE `#__wj_portal_fieldsordering` SET `description` = NULL WHERE `field` = 'employer_current_status' AND `description` = '4';

-- ---------------------------------------------------------------------------
-- Resume Education: "Date From" before "Date To". The shipped Field Ordering had them the other way round
-- (Date To 35, Date From 36). Swapped only while both still hold those shipped values (an admin's own order is kept).
SET @wpjp_edu_dates := (SELECT COUNT(*) FROM `#__wj_portal_fieldsordering` WHERE `fieldfor` = 3 AND ((`field` = 'institute_date_to' AND `ordering` = 35) OR (`field` = 'institute_date_from' AND `ordering` = 36)));
UPDATE `#__wj_portal_fieldsordering` SET `ordering` = CASE `field` WHEN 'institute_date_from' THEN 35 ELSE 36 END WHERE `fieldfor` = 3 AND `field` IN ('institute_date_from', 'institute_date_to') AND @wpjp_edu_dates = 2;

-- ---------------------------------------------------------------------------
-- Applicants page: the heading and breadcrumb now say "Applicants"; the browser title follows. Changed only
-- while it still holds the shipped default (an admin's own Page SEO title is kept). Default updated too.
UPDATE `#__wj_portal_slug` SET `pagetitle` = 'Applicants [separator] [sitename]' WHERE `filename` = 'jobappliedresume' AND `pagetitle` = 'Job Applied Resume [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `defaultpagetitle` = 'Applicants [separator] [sitename]' WHERE `filename` = 'jobappliedresume' AND `defaultpagetitle` = 'Job Applied Resume [separator] [sitename]';

-- ---------------------------------------------------------------------------
-- Job Alert custom fields: the alert had no column for their answers, so they were never saved.
-- Guarded so it can run more than once and on sites that already have it.
SET @wpjp_alertparams_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '#__wj_portal_jobalertsetting' AND COLUMN_NAME = 'params');
SET @wpjp_alertparams_sql := IF(@wpjp_alertparams_exists = 0, 'ALTER TABLE `#__wj_portal_jobalertsetting` ADD `params` LONGTEXT NULL DEFAULT NULL', 'SELECT 1');
PREPARE wpjp_alertparams_stmt FROM @wpjp_alertparams_sql;
EXECUTE wpjp_alertparams_stmt;
DEALLOCATE PREPARE wpjp_alertparams_stmt;

-- ---------------------------------------------------------------------------
-- Elegant job list: the view new visitors see first, 'list' (default) or 'grid' (Settings > Jobs). Kept if it already exists.
INSERT IGNORE INTO `#__wj_portal_config` (`configname`, `configvalue`, `configfor`, `addon`) VALUES ('job_list_default_view', 'list', 'job', NULL);

-- ---------------------------------------------------------------------------
-- (2.9.4 review: the F5 clean-up of current jobs' end dates is left out. On forms before Pro 1.1.3 the
-- "I currently work there" flag could be saved on another employer's row, and clearing the end date of
-- every flagged row would erase real dates. New saves are handled in the resume model.)

-- ---------------------------------------------------------------------------
-- Audit J1: a job seeker can apply with their own resume from the quick apply form. Their answers to the
-- Quick Apply custom fields (Field Ordering > Quick Apply) are kept on the application, which had no column
-- for them. Guarded so it can run more than once and on sites that already have it.
SET @wpjp_applyparams_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '#__wj_portal_jobapply' AND COLUMN_NAME = 'params');
SET @wpjp_applyparams_sql := IF(@wpjp_applyparams_exists = 0, 'ALTER TABLE `#__wj_portal_jobapply` ADD `params` LONGTEXT NULL DEFAULT NULL', 'SELECT 1');
PREPARE wpjp_applyparams_stmt FROM @wpjp_applyparams_sql;
EXECUTE wpjp_applyparams_stmt;
DEALLOCATE PREPARE wpjp_applyparams_stmt;

-- ---------------------------------------------------------------------------
-- Owner decision 2 (10 Dec 2026): Job Alert dropdowns showed the field name as their empty option ("Frequency") and the
-- company form showed "Address1"/"Address2". Only rows still holding the shipped text change; an admin's own text stays.
UPDATE `#__wj_portal_fieldsordering` SET `placeholder` = 'Select Category' WHERE `fieldfor` = 6 AND `field` = 'categoryid' AND `placeholder` = 'Category';
UPDATE `#__wj_portal_fieldsordering` SET `placeholder` = 'Select Job Type' WHERE `fieldfor` = 6 AND `field` = 'jobtype' AND `placeholder` = 'Job Type';
UPDATE `#__wj_portal_fieldsordering` SET `placeholder` = 'Select Workplace Type' WHERE `fieldfor` = 6 AND `field` = 'workplace_type' AND `placeholder` = 'Workplace Type';
UPDATE `#__wj_portal_fieldsordering` SET `placeholder` = 'Select Company' WHERE `fieldfor` = 6 AND `field` = 'company' AND `placeholder` = 'Company';
UPDATE `#__wj_portal_fieldsordering` SET `placeholder` = 'Select Frequency' WHERE `fieldfor` = 6 AND `field` = 'alerttype' AND `placeholder` = 'Frequency';
UPDATE `#__wj_portal_fieldsordering` SET `fieldtitle` = 'Address Line 1' WHERE `fieldfor` = 1 AND `field` = 'address1' AND `fieldtitle` = 'Address1';
UPDATE `#__wj_portal_fieldsordering` SET `fieldtitle` = 'Address Line 2' WHERE `fieldfor` = 1 AND `field` = 'address2' AND `fieldtitle` = 'Address2';

-- ---------------------------------------------------------------------------
-- Owner decision 3 (10 Dec 2026): browser tab titles without the plugin name, and "Job Seeker" in every title.
-- The page title changes only while it is still the shipped one; the default (used by Reset) follows the new wording.
UPDATE `#__wj_portal_slug` SET `pagetitle` = 'Choose Your Role [separator] [sitename]' WHERE `id` = 1 AND `pagetitle` = 'New In WP Job Portal [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `defaultpagetitle` = 'Choose Your Role [separator] [sitename]' WHERE `id` = 1 AND `defaultpagetitle` = 'New In WP Job Portal [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `pagetitle` = 'Login [separator] [sitename]' WHERE `id` = 2 AND `pagetitle` = 'WP Job Portal Login [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `defaultpagetitle` = 'Login [separator] [sitename]' WHERE `id` = 2 AND `defaultpagetitle` = 'WP Job Portal Login [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `pagetitle` = 'Job Seeker Control Panel [separator] [sitename]' WHERE `id` = 3 AND `pagetitle` = 'Jobseeker Control Panel [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `defaultpagetitle` = 'Job Seeker Control Panel [separator] [sitename]' WHERE `id` = 3 AND `defaultpagetitle` = 'Jobseeker Control Panel [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `pagetitle` = 'Job Seeker My Stats [separator] [sitename]' WHERE `id` = 5 AND `pagetitle` = 'Jobseeker My Stats [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `defaultpagetitle` = 'Job Seeker My Stats [separator] [sitename]' WHERE `id` = 5 AND `defaultpagetitle` = 'Jobseeker My Stats [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `pagetitle` = 'Job Seeker Messages [separator] [sitename]' WHERE `id` = 24 AND `pagetitle` = 'Jobseeker Messages [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `defaultpagetitle` = 'Job Seeker Messages [separator] [sitename]' WHERE `id` = 24 AND `defaultpagetitle` = 'Jobseeker Messages [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `pagetitle` = 'Job Seeker Credits [separator] [sitename]' WHERE `id` = 35 AND `pagetitle` = 'Jobseeker Credits [separator] [sitename]';
UPDATE `#__wj_portal_slug` SET `defaultpagetitle` = 'Job Seeker Credits [separator] [sitename]' WHERE `id` = 35 AND `defaultpagetitle` = 'Jobseeker Credits [separator] [sitename]';

-- ---------------------------------------------------------------------------
-- Job form Field Ordering (owner, 10 Dec 2026 - tester): sites upgraded from 2.9.3 kept the old shipped order, where City,
-- Tags and Map sat between other groups, so Add Job showed 9 cards with repeated titles. Set the 2.9.4 shipped order
-- (Basics, Salary & Location, Details, Description, Publishing) ONLY while all 30 built-in job fields still hold the old
-- shipped values and no custom job field sits among them (an admin's own order is kept).
SET @wpjp_job_order_old := (SELECT COUNT(*) FROM `#__wj_portal_fieldsordering` WHERE `fieldfor` = 2 AND `isuserfield` = 0 AND ((`field` = 'jobtitle' AND `ordering` = 1) OR (`field` = 'jobcategory' AND `ordering` = 2) OR (`field` = 'company' AND `ordering` = 3) OR (`field` = 'jobtype' AND `ordering` = 4) OR (`field` = 'department' AND `ordering` = 5) OR (`field` = 'jobstatus' AND `ordering` = 6) OR (`field` = 'jobsalaryrange' AND `ordering` = 7) OR (`field` = 'workplace_type' AND `ordering` = 8) OR (`field` = 'duration' AND `ordering` = 9) OR (`field` = 'experience' AND `ordering` = 10) OR (`field` = 'careerlevel' AND `ordering` = 11) OR (`field` = 'is_urgent' AND `ordering` = 12) OR (`field` = 'noofjobs' AND `ordering` = 13) OR (`field` = 'city' AND `ordering` = 14) OR (`field` = 'tags' AND `ordering` = 15) OR (`field` = 'startpublishing' AND `ordering` = 16) OR (`field` = 'metakeywords' AND `ordering` = 17) OR (`field` = 'map' AND `ordering` = 18) OR (`field` = 'stoppublishing' AND `ordering` = 19) OR (`field` = 'sendemail' AND `ordering` = 20) OR (`field` = 'sendmeresume' AND `ordering` = 21) OR (`field` = 'description' AND `ordering` = 22) OR (`field` = 'qualifications' AND `ordering` = 23) OR (`field` = 'prefferdskills' AND `ordering` = 24) OR (`field` = 'agreement' AND `ordering` = 25) OR (`field` = 'filter' AND `ordering` = 26) OR (`field` = 'emailsetting' AND `ordering` = 27) OR (`field` = 'joblink' AND `ordering` = 28) OR (`field` = 'metadescription' AND `ordering` = 29) OR (`field` = 'termsandconditions' AND `ordering` = 30)));
SET @wpjp_job_order_all := (SELECT COUNT(*) FROM `#__wj_portal_fieldsordering` WHERE `fieldfor` = 2 AND `isuserfield` = 0);
SET @wpjp_job_order_cf := (SELECT COUNT(*) FROM `#__wj_portal_fieldsordering` WHERE `fieldfor` = 2 AND `isuserfield` = 1 AND `ordering` <= 30);
UPDATE `#__wj_portal_fieldsordering` SET `ordering` = CASE `field` WHEN 'jobtitle' THEN 1 WHEN 'jobcategory' THEN 2 WHEN 'company' THEN 3 WHEN 'jobtype' THEN 4 WHEN 'department' THEN 5 WHEN 'jobstatus' THEN 6 WHEN 'jobsalaryrange' THEN 7 WHEN 'workplace_type' THEN 8 WHEN 'duration' THEN 11 WHEN 'experience' THEN 12 WHEN 'careerlevel' THEN 13 WHEN 'is_urgent' THEN 14 WHEN 'noofjobs' THEN 15 WHEN 'city' THEN 9 WHEN 'tags' THEN 16 WHEN 'startpublishing' THEN 21 WHEN 'metakeywords' THEN 28 WHEN 'map' THEN 10 WHEN 'stoppublishing' THEN 22 WHEN 'sendemail' THEN 24 WHEN 'sendmeresume' THEN 25 WHEN 'description' THEN 18 WHEN 'qualifications' THEN 19 WHEN 'prefferdskills' THEN 20 WHEN 'agreement' THEN 26 WHEN 'filter' THEN 27 WHEN 'emailsetting' THEN 23 WHEN 'joblink' THEN 17 WHEN 'metadescription' THEN 29 WHEN 'termsandconditions' THEN 30 ELSE `ordering` END WHERE `fieldfor` = 2 AND `isuserfield` = 0 AND `field` IN ('jobtitle', 'jobcategory', 'company', 'jobtype', 'department', 'jobstatus', 'jobsalaryrange', 'workplace_type', 'duration', 'experience', 'careerlevel', 'is_urgent', 'noofjobs', 'city', 'tags', 'startpublishing', 'metakeywords', 'map', 'stoppublishing', 'sendemail', 'sendmeresume', 'description', 'qualifications', 'prefferdskills', 'agreement', 'filter', 'emailsetting', 'joblink', 'metadescription', 'termsandconditions') AND @wpjp_job_order_old = 30 AND @wpjp_job_order_all = 30 AND @wpjp_job_order_cf = 0;

-- ---------------------------------------------------------------------------
-- Last of all, the version (see 270.sql for why it comes last).
REPLACE INTO `#__wj_portal_config` (`configname`, `configvalue`, `configfor`) VALUES ('versioncode', '2.9.4', 'default');
