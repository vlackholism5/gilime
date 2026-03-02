-- v0.9-03: Admin ↔ User linkage 인덱스 점검 (SoT 18 운영 필수)
-- 실행: 0 rows면 해당 인덱스 없음 → 경로 검색/정책/공지 성능 저하 가능. 필요한 인덱스는 migrations 참고 후 CREATE.
-- 참고: docs/SOT/18_ADMIN_4_AREA_USER_LINKAGE.md

-- 1) shuttle_route_stop: 경로 검색에서 (source_doc_id, route_label, is_active), stop_id 조건 사용
SELECT TABLE_NAME, INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'shuttle_route_stop'
GROUP BY TABLE_NAME, INDEX_NAME;

-- 2) issue_targets: (issue_id), (target_type, target_id)
SELECT TABLE_NAME, INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'issue_targets'
GROUP BY TABLE_NAME, INDEX_NAME;

-- 3) issues: (status)
SELECT TABLE_NAME, INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'issues'
GROUP BY TABLE_NAME, INDEX_NAME;

-- 4) notices: (status), (status, starts_at, ends_at) 등
SELECT TABLE_NAME, INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notices'
GROUP BY TABLE_NAME, INDEX_NAME;
