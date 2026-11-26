-- Keep the audit history available if the schema migration is rolled back.
SET @rollback_sql = IF(
    EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='audit_events')
    AND NOT EXISTS(SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='audit_events_legacy_20261126'),
    'RENAME TABLE audit_events TO audit_events_legacy_20261126',
    'SELECT 1'
);
PREPARE rollback_audit_events FROM @rollback_sql;
EXECUTE rollback_audit_events;
DEALLOCATE PREPARE rollback_audit_events;
DELETE FROM schema_migrations WHERE migration='20261126_012_audit_events.php';
