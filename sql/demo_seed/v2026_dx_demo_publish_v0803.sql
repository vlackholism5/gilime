-- v2026 DX Demo publish — v0.8-03 스키마용 (issue_context_id 없음)
-- idempotent: 동일 title 이슈·동일 route_name 있으면 재삽입하지 않음.
-- Prerequisite: issues.id 존재 시 해당 id 사용, 없으면 1건 INSERT.

SET NAMES utf8mb4;

-- 1) 데모 이슈 없으면 삽입
INSERT INTO issues (title, severity, status, start_at, end_at)
SELECT '2026년 1월 버스 노조 파업 (DX 데모)', 'high', 'active', '2026-01-15 00:00:00', '2026-01-20 23:59:59'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM issues i WHERE i.title = '2026년 1월 버스 노조 파업 (DX 데모)' LIMIT 1);

SET @demo_issue_id = (SELECT id FROM issues WHERE title = '2026년 1월 버스 노조 파업 (DX 데모)' LIMIT 1);

-- 2) 셔틀 노선 (없을 때만)
INSERT INTO shuttle_routes (issue_id, route_name, headway_min, status)
SELECT @demo_issue_id, 'DX데모 셔틀', 10, 'active'
FROM DUAL
WHERE @demo_issue_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM shuttle_routes WHERE issue_id = @demo_issue_id AND route_name = 'DX데모 셔틀' LIMIT 1);

SET @route_id = (SELECT id FROM shuttle_routes WHERE issue_id = @demo_issue_id AND route_name = 'DX데모 셔틀' LIMIT 1);

-- 3) 정류장 2건 (route 있을 때만)
INSERT INTO shuttle_stops (shuttle_route_id, stop_order, stop_id, stop_name, lat, lng)
SELECT @route_id, 1, '100', '양천구청역', NULL, NULL FROM DUAL WHERE @route_id IS NOT NULL
UNION ALL
SELECT @route_id, 2, '200', '여의도역', NULL, NULL FROM DUAL WHERE @route_id IS NOT NULL;

-- 4) issue_targets (데모 정책 1건)
INSERT INTO issue_targets (issue_id, target_type, target_id, policy_type, severity)
SELECT @demo_issue_id, 'route', '1001', 'block', 'high'
FROM DUAL
WHERE @demo_issue_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM issue_targets WHERE issue_id = @demo_issue_id AND target_type = 'route' AND target_id = '1001' LIMIT 1);

-- 검증
-- SELECT id, title, status FROM issues WHERE id = @demo_issue_id;
-- SELECT id, issue_id, route_name FROM shuttle_routes WHERE issue_id = @demo_issue_id;
-- SELECT id, shuttle_route_id, stop_order, stop_id, stop_name FROM shuttle_stops WHERE shuttle_route_id = @route_id;
-- SELECT id, issue_id, target_type, target_id, policy_type FROM issue_targets WHERE issue_id = @demo_issue_id;
