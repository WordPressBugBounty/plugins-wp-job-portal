-- =========================================================================
-- 2.9.5
-- =========================================================================

-- ---------------------------------------------------------------------------
-- Resume total experience: it is worked out from the Employer section, and from 2.9.5 it follows that
-- section's settings in Forms & Fields > Resume, including a new "Show on Listing" switch on the section.
-- Before 2.9.5 the switch did not exist (the column held its shipped 0) and the experience showed on every
-- list, so it is turned on here to keep that. Runs once (the migration ledger).
UPDATE `#__wj_portal_fieldsordering` SET `showonlisting` = 1 WHERE `fieldfor` = 3 AND `field` = 'section_employer' AND `showonlisting` = 0;

-- ---------------------------------------------------------------------------
-- Last of all, the version (see 270.sql for why it comes last).
REPLACE INTO `#__wj_portal_config` (`configname`, `configvalue`, `configfor`) VALUES ('versioncode', '2.9.5', 'default');
