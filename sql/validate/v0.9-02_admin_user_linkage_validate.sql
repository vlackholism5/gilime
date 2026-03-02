-- v0.9-02: Admin 4-area ↔ User linkage validation (SoT 18)
-- 실행: 프로젝트 DB에 대해 수동 실행. 0건/정상 범위 확인용.
-- 참고: docs/SOT/18_ADMIN_4_AREA_USER_LINKAGE.md

-- (A) 공지: draft/published/archived 구분 확인 (유저는 published만 노출)
SELECT id, category, status, starts_at, ends_at, title
FROM notices
WHERE status IN ('draft','published','archived')
ORDER BY updated_at DESC
LIMIT 50;

-- (B) 이슈: active만 /v1/issues 노출 (유저는 status='active'만)
SELECT id, status, title, updated_at
FROM issues
ORDER BY updated_at DESC
LIMIT 50;

-- (C) 정책 타겟 LOCK: target_type은 route/line/station만 허용. 이 쿼리 결과 0건이어야 함.
SELECT issue_id, target_type, target_id, policy_type, severity
FROM issue_targets
WHERE target_type NOT IN ('route','line','station');

-- (D) 셔틀 승인 노선 정합성 (is_active=1, (source_doc_id, route_label)별 정류장 수·seq 범위)
SELECT source_doc_id, route_label, COUNT(*) AS stops, MIN(stop_order) AS min_seq, MAX(stop_order) AS max_seq
FROM shuttle_route_stop
WHERE is_active = 1
GROUP BY source_doc_id, route_label
ORDER BY stops DESC;
