-- v2026 DX Demo cleanup — v0.8-03 스키마용 (issue_context_id 없음)
-- FK 순서: issue_targets → shuttle_stops → shuttle_routes → issues
-- 실행 전 @demo_issue_id를 실제 데모 이슈 id로 설정하세요.

SET NAMES utf8mb4;

-- 데모 이슈 ID 확정 (아래 중 하나로 설정)
-- 방법 A: 수동 지정
SET @demo_issue_id = 1;

-- 방법 B: title로 조회 (데모 1건만 있을 때)
-- SET @demo_issue_id = (SELECT id FROM issues WHERE title LIKE '%데모%' OR title LIKE '%DX%' LIMIT 1);

-- FK 순서: issue_targets → shuttle_stops → shuttle_routes → issues
-- Safe update mode: IN (SELECT ...) 도 1175 발생 시 세션에서 잠시 끔.

DELETE FROM issue_targets WHERE issue_id = @demo_issue_id;

SET @_safe = @@sql_safe_updates;
SET SESSION sql_safe_updates = 0;
DELETE FROM shuttle_stops WHERE shuttle_route_id IN (SELECT id FROM shuttle_routes WHERE issue_id = @demo_issue_id);
SET SESSION sql_safe_updates = IFNULL(@_safe, 1);

DELETE FROM shuttle_routes WHERE issue_id = @demo_issue_id;
DELETE FROM issues WHERE id = @demo_issue_id;

-- 검증 (expect 0)
-- SELECT COUNT(*) AS issues_left FROM issues WHERE id = @demo_issue_id;
-- SELECT COUNT(*) AS targets_left FROM issue_targets WHERE issue_id = @demo_issue_id;
