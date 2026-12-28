-- =========================================================================
-- 2.9.6
-- =========================================================================
--
-- Runs once, when the plugin moves to 2.9.6. This release needs no new tables, columns or settings.

-- ---------------------------------------------------------------------------
-- Last of all, the version (see 270.sql for why it comes last).
REPLACE INTO `#__wj_portal_config` (`configname`, `configvalue`, `configfor`) VALUES ('versioncode', '2.9.6', 'default');
