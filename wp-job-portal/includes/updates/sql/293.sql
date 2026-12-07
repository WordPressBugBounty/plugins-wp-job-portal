-- =========================================================================
-- 2.9.3
-- =========================================================================
--
-- Runs once, when the plugin moves to 2.9.3. 2.9.3 is a security and fix
-- release: it needs no new tables, columns or settings. This file only records
-- the new version, which the migration service needs the target's own file for.

-- ---------------------------------------------------------------------------
-- Last of all, the version (see 270.sql for why it comes last).
REPLACE INTO `#__wj_portal_config` (`configname`, `configvalue`, `configfor`) VALUES ('versioncode', '2.9.3', 'default');
