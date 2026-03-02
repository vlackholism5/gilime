-- v2026 DX Demo — shuttle_stops lat/lng 보정 (seoul_bus_stop_master와 매칭)
-- 전제: seoul_bus_stop_master.stop_id = BIGINT UNSIGNED
--       shuttle_stops.stop_id = VARCHAR(64) (숫자 문자열이면 CAST 가능)
-- seoul_bus_stop_master.stop_id가 VARCHAR이면 docs/reports/DX_DEMO_SCHEMA_GAP_DIAGNOSIS.md 의 VARCHAR용 패턴으로 교체.

SET NAMES utf8mb4;

-- 보정 대상: 데모 셔틀 노선의 정류장
SET @route_id = (SELECT id FROM shuttle_routes WHERE route_name = 'DX데모 셔틀' LIMIT 1);

-- BIGINT stop_id 기준 JOIN (collation 불일치 회피)
UPDATE shuttle_stops s
INNER JOIN seoul_bus_stop_master m
  ON m.stop_id = CAST(NULLIF(TRIM(s.stop_id), '') AS UNSIGNED)
SET s.lat = m.lat, s.lng = m.lng
WHERE s.shuttle_route_id = @route_id;

-- 검증
-- SELECT s.id, s.stop_id, s.stop_name, s.lat, s.lng FROM shuttle_stops s WHERE s.shuttle_route_id = @route_id;
