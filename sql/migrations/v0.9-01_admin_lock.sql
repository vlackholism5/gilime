-- v0.9-01: Admin LOCK enforcement at DB level (SoT 15/16)
-- SoT: docs/SOT/15_ADMIN_API_MIN_SPEC.md, docs/SOT/16_ADMIN_UI_WIREFRAMES.md
--
-- Enforces:
--   - issue_context_id VARCHAR UNIQUE NOT NULL (string-only API identifier)
--   - issues.status ENUM('draft','approved','active','archived')
--   - issue_targets UNIQUE(issue_context_id, target_type, target_id)
--   - shuttle_uploads with status ENUM('uploaded','parsed','approved')
--   - admin_audit_logs table
--
-- Prerequisites: v0.8-03 (issues), v0.8-13 (issue_targets) applied.

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- 1. issues: add issue_context_id (string, UNIQUE NOT NULL)
-- -----------------------------------------------------------------------------
ALTER TABLE issues
  ADD COLUMN issue_context_id VARCHAR(64) NULL UNIQUE
  COMMENT 'API identifier (string, LOCKED)'
  AFTER id;

UPDATE issues
SET issue_context_id = CONCAT('legacy-', id)
WHERE issue_context_id IS NULL;

ALTER TABLE issues
  MODIFY COLUMN issue_context_id VARCHAR(64) NOT NULL;

-- -----------------------------------------------------------------------------
-- 2. issues: status ENUM LOCKED (draft, approved, active, archived)
-- -----------------------------------------------------------------------------
UPDATE issues SET status = 'archived' WHERE status NOT IN ('draft', 'approved', 'active', 'archived') AND status = 'ended';

ALTER TABLE issues
  MODIFY COLUMN status ENUM('draft','approved','active','archived') NOT NULL DEFAULT 'draft'
  COMMENT 'LOCKED: draft→approved→active→archived; pending=draft';

-- -----------------------------------------------------------------------------
-- 3. issue_targets: add issue_context_id, UNIQUE(issue_context_id, target_type, target_id)
-- -----------------------------------------------------------------------------
ALTER TABLE issue_targets
  ADD COLUMN issue_context_id VARCHAR(64) NULL
  COMMENT 'References issues.issue_context_id'
  AFTER issue_id;

UPDATE issue_targets t
INNER JOIN issues i ON i.id = t.issue_id
SET t.issue_context_id = i.issue_context_id
WHERE t.issue_context_id IS NULL;

ALTER TABLE issue_targets
  MODIFY COLUMN issue_context_id VARCHAR(64) NOT NULL;

ALTER TABLE issue_targets
  ADD UNIQUE KEY uk_issue_targets_context_type_id (issue_context_id, target_type, target_id);

-- -----------------------------------------------------------------------------
-- 4. shuttle_uploads (status: uploaded → parsed → approved; no 'reviewed')
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS shuttle_uploads (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  upload_id         VARCHAR(64) NOT NULL COMMENT 'API identifier e.g. UUID',
  issue_context_id  VARCHAR(64) NOT NULL,
  status            ENUM('uploaded','parsed','approved') NOT NULL DEFAULT 'uploaded'
    COMMENT 'LOCKED: uploaded→parsed→approved',
  file_path         VARCHAR(512) NULL DEFAULT NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_shuttle_uploads_upload_id (upload_id),
  INDEX idx_shuttle_uploads_issue (issue_context_id),
  INDEX idx_shuttle_uploads_status (status),
  CONSTRAINT fk_shuttle_uploads_issue FOREIGN KEY (issue_context_id) REFERENCES issues(issue_context_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Shuttle PDF uploads; status LOCKED per SoT 15/16';

-- -----------------------------------------------------------------------------
-- 5. admin_audit_logs
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_audit_logs (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  admin_id      VARCHAR(64) NOT NULL DEFAULT '',
  action        VARCHAR(64) NOT NULL DEFAULT '',
  target_type   VARCHAR(32) NULL DEFAULT NULL,
  target_id     VARCHAR(100) NULL DEFAULT NULL,
  diff_summary  TEXT NULL DEFAULT NULL,
  INDEX idx_admin_audit_created (created_at),
  INDEX idx_admin_audit_admin (admin_id),
  INDEX idx_admin_audit_action (action),
  INDEX idx_admin_audit_target (target_type, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Admin audit trail (Dashboard recent changes, GET /admin/audit)';

-- =============================================================================
-- ROLLBACK (run manually if needed; order matters)
-- =============================================================================
-- -- 5. Drop admin_audit_logs
-- DROP TABLE IF EXISTS admin_audit_logs;
--
-- -- 4. Drop shuttle_uploads
-- DROP TABLE IF EXISTS shuttle_uploads;
--
-- -- 3. issue_targets: remove unique and column
-- ALTER TABLE issue_targets DROP KEY uk_issue_targets_context_type_id;
-- ALTER TABLE issue_targets DROP COLUMN issue_context_id;
--
-- -- 2. issues: revert status to VARCHAR (and optionally 'ended' for former archived)
-- ALTER TABLE issues
--   MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'draft'
--   COMMENT 'draft, active, ended';
-- -- UPDATE issues SET status = 'ended' WHERE status = 'archived';
--
-- -- 1. issues: drop issue_context_id
-- ALTER TABLE issues DROP COLUMN issue_context_id;
