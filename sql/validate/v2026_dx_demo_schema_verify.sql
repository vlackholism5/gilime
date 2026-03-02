-- v2026 DX Demo — 스키마 갭 확인용 (복붙 실행)
-- Purpose: issues/issue_targets 컬럼 존재 여부, stop_id 타입·collation 비교
-- Run in MySQL Workbench: run each block separately (\G not supported in batch).

SET NAMES utf8mb4;

-- ========== 1) SHOW CREATE TABLE (한 번에 하나씩 실행) ==========
SHOW CREATE TABLE issues;
SHOW CREATE TABLE issue_targets;
SHOW CREATE TABLE shuttle_routes;
SHOW CREATE TABLE shuttle_stops;

-- ========== 2) issues 생성/선택 방식 확정 ==========
SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_KEY
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'issues'
ORDER BY ORDINAL_POSITION;

SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'issue_targets'
ORDER BY ORDINAL_POSITION;

-- ========== 3) stop_id 타입·collation 비교 ==========
SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, CHARACTER_SET_NAME, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('shuttle_stops', 'seoul_bus_stop_master')
  AND COLUMN_NAME = 'stop_id'
ORDER BY TABLE_NAME;

-- ========== 4) seoul_bus_stop_master 샘플 ==========
SELECT stop_id, stop_name, lat, lng FROM seoul_bus_stop_master LIMIT 3;
