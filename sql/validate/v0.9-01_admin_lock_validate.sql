-- v0.9-01: Validate Admin LOCK enforcement (SoT 15/16)
-- Run after sql/migrations/v0.9-01_admin_lock.sql
-- Expect: no invalid rows; counts and ENUMs as below.

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- 1. issues: issue_context_id present and unique
-- -----------------------------------------------------------------------------
SELECT COUNT(*) AS issues_total FROM issues;
SELECT COUNT(*) AS issues_null_context FROM issues WHERE issue_context_id IS NULL;
SELECT COUNT(*) AS issues_blank_context FROM issues WHERE issue_context_id = '';
SELECT issue_context_id, COUNT(*) AS cnt
FROM issues
GROUP BY issue_context_id
HAVING COUNT(*) > 1;

-- -----------------------------------------------------------------------------
-- 2. issues: status in LOCKED ENUM only
-- -----------------------------------------------------------------------------
SELECT status, COUNT(*) AS cnt FROM issues GROUP BY status;
SELECT id, issue_context_id, status FROM issues WHERE status NOT IN ('draft','approved','active','archived') LIMIT 100;

-- -----------------------------------------------------------------------------
-- 3. issue_targets: issue_context_id present; UNIQUE(issue_context_id, target_type, target_id)
-- -----------------------------------------------------------------------------
SELECT COUNT(*) AS issue_targets_total FROM issue_targets;
SELECT COUNT(*) AS issue_targets_null_context FROM issue_targets WHERE issue_context_id IS NULL;
SELECT issue_context_id, target_type, target_id, COUNT(*) AS cnt
FROM issue_targets
GROUP BY issue_context_id, target_type, target_id
HAVING COUNT(*) > 1;

-- -----------------------------------------------------------------------------
-- 4. issue_targets: target_type only route | line | station (SoT 14/15)
-- -----------------------------------------------------------------------------
SELECT id, issue_context_id, target_type FROM issue_targets WHERE target_type NOT IN ('route','line','station') LIMIT 100;

-- -----------------------------------------------------------------------------
-- 5. shuttle_uploads: table exists; status ENUM uploaded|parsed|approved only
-- -----------------------------------------------------------------------------
SHOW TABLES LIKE 'shuttle_uploads';
DESCRIBE shuttle_uploads;
SELECT status, COUNT(*) AS cnt FROM shuttle_uploads GROUP BY status;
SELECT id, upload_id, issue_context_id, status FROM shuttle_uploads WHERE status NOT IN ('uploaded','parsed','approved') LIMIT 100;

-- -----------------------------------------------------------------------------
-- 6. admin_audit_logs: table exists
-- -----------------------------------------------------------------------------
SHOW TABLES LIKE 'admin_audit_logs';
DESCRIBE admin_audit_logs;
SELECT COUNT(*) AS admin_audit_logs_total FROM admin_audit_logs;

-- -----------------------------------------------------------------------------
-- 7. Referential: shuttle_uploads.issue_context_id → issues.issue_context_id
-- -----------------------------------------------------------------------------
SELECT u.id, u.upload_id, u.issue_context_id
FROM shuttle_uploads u
LEFT JOIN issues i ON i.issue_context_id = u.issue_context_id
WHERE i.issue_context_id IS NULL
LIMIT 100;
