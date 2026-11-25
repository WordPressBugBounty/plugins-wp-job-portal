-- =========================================================================
-- 2.9.2
-- =========================================================================
--
-- Runs once, when the plugin moves to 2.9.2. 2.9.2 is the admin redesign:
-- it needs no new tables, columns or settings. This file renames four shipped
-- field labels (only where unchanged) and records the new version. Idempotent.

-- ---------------------------------------------------------------------------
-- Admin labels are Title Case from 2.9.2. Four shipped form-field labels were
-- not; each is changed only while it still has the shipped wording, so a label
-- the site owner renamed is left alone.
UPDATE `#__wj_portal_fieldsordering` SET `fieldtitle` = 'Terms and Conditions' WHERE `field` = 'termsandconditions' AND `fieldtitle` = 'Terms And Conditions';
UPDATE `#__wj_portal_fieldsordering` SET `fieldtitle` = 'Hiring Status' WHERE `field` = 'jobstatus' AND `fieldfor` = 2 AND `fieldtitle` = 'Hiring status';
UPDATE `#__wj_portal_fieldsordering` SET `fieldtitle` = 'Send Me Resume' WHERE `field` = 'sendmeresume' AND `fieldfor` = 2 AND `fieldtitle` = 'Send me Resume';
UPDATE `#__wj_portal_fieldsordering` SET `fieldtitle` = 'Redirect on Apply' WHERE `field` = 'joblink' AND `fieldfor` = 2 AND `fieldtitle` = 'Redirect on apply';

-- ---------------------------------------------------------------------------
-- Security: Social Login is removed in 2.9.2. Its twelve settings (some hold a
-- Facebook, LinkedIn or Xing app secret) and the two transients it left behind
-- are deleted. Nothing reads them any more.
DELETE FROM `#__wj_portal_config` WHERE `addon` = 'sociallogin' AND `configname` IN ('loginwithfacebook', 'apikeyfacebook', 'clientsecretfacebook', 'applywithfacebook', 'loginwithlinkedin', 'apikeylinkedin', 'clientsecretlinkedin', 'applywithlinkedin', 'loginwithxing', 'apikeyxing', 'clientsecretxing', 'applywithxing');
DELETE FROM `#__options` WHERE `option_name` IN ('_transient_wpjobportal-social-login-data', '_transient_timeout_wpjobportal-social-login-data', '_transient_wpjobportal-social-login-logout-cookies', '_transient_timeout_wpjobportal-social-login-logout-cookies');

-- ---------------------------------------------------------------------------
-- Last of all, the version (see 270.sql for why it comes last).
REPLACE INTO `#__wj_portal_config` (`configname`, `configvalue`, `configfor`) VALUES ('versioncode', '2.9.2', 'default');
