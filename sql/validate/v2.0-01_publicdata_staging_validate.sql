-- v2.0-01: 공공데이터 staging 적재/전환 전후 최소 검증
-- 실행: Workbench 등에서 블록 단위로 실행. 테이블 없으면 에러로 안내됨.
-- 버스 관련 섹션 1·2·3에서 FAIL 이면 절대 swap 실행하지 말 것.

-- =============================================================================
-- 1. Rowcount — base 및 __stg
--    __stg 행 수가 0이면 FAIL (swap 실행 금지). stg 는 반드시 모두 > 0 이어야 함.
-- =============================================================================

SELECT 'seoul_bus_stop_master' AS tbl, COUNT(*) AS rowcount,
  CASE WHEN COUNT(*) = 0 THEN 'FAIL' ELSE 'OK' END AS status
FROM seoul_bus_stop_master
UNION ALL
SELECT 'seoul_bus_route_master', COUNT(*), CASE WHEN COUNT(*) = 0 THEN 'FAIL' ELSE 'OK' END FROM seoul_bus_route_master
UNION ALL
SELECT 'seoul_bus_route_stop_master', COUNT(*), CASE WHEN COUNT(*) = 0 THEN 'FAIL' ELSE 'OK' END FROM seoul_bus_route_stop_master;

-- Staging: swap 전 검증. __stg 중 하나라도 rowcount = 0 이면 FAIL → swap 절대 금지
SELECT 'seoul_bus_stop_master__stg' AS tbl, COUNT(*) AS rowcount,
  CASE WHEN COUNT(*) = 0 THEN 'FAIL' ELSE 'OK' END AS status
FROM seoul_bus_stop_master__stg
UNION ALL
SELECT 'seoul_bus_route_master__stg', COUNT(*), CASE WHEN COUNT(*) = 0 THEN 'FAIL' ELSE 'OK' END FROM seoul_bus_route_master__stg
UNION ALL
SELECT 'seoul_bus_route_stop_master__stg', COUNT(*), CASE WHEN COUNT(*) = 0 THEN 'FAIL' ELSE 'OK' END FROM seoul_bus_route_stop_master__stg;


-- =============================================================================
-- 2. Duplicate checks — staging 테이블 전용 (__stg)
--    중복 있으면 dup_cnt > 0 → FAIL (dup_cnt = 0 이어야 함). swap 실행하지 말 것.
-- =============================================================================

-- stop_master __stg: PK stop_id 중복
SELECT 'stop_master__stg PK dup' AS check_name,
  (SELECT COUNT(*) FROM (SELECT stop_id, COUNT(*) AS c FROM seoul_bus_stop_master__stg GROUP BY stop_id HAVING c > 1) t) AS dup_cnt,
  CASE WHEN (SELECT COUNT(*) FROM (SELECT stop_id, COUNT(*) AS c FROM seoul_bus_stop_master__stg GROUP BY stop_id HAVING c > 1) t) > 0 THEN 'FAIL' ELSE 'OK' END AS status;

-- route_master __stg: PK route_id 중복
SELECT 'route_master__stg PK dup' AS check_name,
  (SELECT COUNT(*) FROM (SELECT route_id, COUNT(*) AS c FROM seoul_bus_route_master__stg GROUP BY route_id HAVING c > 1) t) AS dup_cnt,
  CASE WHEN (SELECT COUNT(*) FROM (SELECT route_id, COUNT(*) AS c FROM seoul_bus_route_master__stg GROUP BY route_id HAVING c > 1) t) > 0 THEN 'FAIL' ELSE 'OK' END AS status;

-- route_stop_master __stg: (route_id, seq_in_route) unique 위반
SELECT 'route_stop_master__stg uk_route_seq dup' AS check_name,
  (SELECT COUNT(*) FROM (SELECT route_id, seq_in_route, COUNT(*) AS c FROM seoul_bus_route_stop_master__stg GROUP BY route_id, seq_in_route HAVING c > 1) t) AS dup_cnt,
  CASE WHEN (SELECT COUNT(*) FROM (SELECT route_id, seq_in_route, COUNT(*) AS c FROM seoul_bus_route_stop_master__stg GROUP BY route_id, seq_in_route HAVING c > 1) t) > 0 THEN 'FAIL' ELSE 'OK' END AS status;


-- =============================================================================
-- 3. Coordinate sanity — staging 정류장 (seoul_bus_stop_master__stg)
--    서울 범위: lat 37.2~38.0, lng 126.5~127.5. 범위 밖이면 FAIL.
--    FAIL 시 아래 쿼리로 범위 밖 행 샘플 출력.
-- =============================================================================

SELECT 'stop_master__stg coord sanity' AS check_name,
  SUM(CASE WHEN lat IS NOT NULL AND (lat < 37.2 OR lat > 38.0 OR lng < 126.5 OR lng > 127.5) THEN 1 ELSE 0 END) AS out_of_range_cnt,
  CASE WHEN SUM(CASE WHEN lat IS NOT NULL AND (lat < 37.2 OR lat > 38.0 OR lng < 126.5 OR lng > 127.5) THEN 1 ELSE 0 END) > 0 THEN 'FAIL' ELSE 'OK' END AS status
FROM seoul_bus_stop_master__stg;

-- FAIL 시 참고: 범위 밖 행 샘플 (최대 10행)
SELECT stop_id, stop_name, lat, lng
FROM seoul_bus_stop_master__stg
WHERE lat IS NOT NULL AND (lat < 37.2 OR lat > 38.0 OR lng < 126.5 OR lng > 127.5)
LIMIT 10;


-- =============================================================================
-- 4. Subway status (validate-only, 버스 swap 차단하지 않음)
--    지하철 테이블은 현재 비어 있을 수 있음(known FAIL). MVP에서 버스 swap 은 지하철 결과와 무관하게 진행 가능.
--    아래는 참고용 플래그만 출력. v_seoul_subway_station_geo >= 200 OK/FAIL,
--    seoul_subway_line_station_order != 0 OK/FAIL, seoul_subway_edges ride != 0 OK/FAIL.
-- =============================================================================

-- 4.1 v_seoul_subway_station_geo rowcount >= 200 이면 OK (아니면 FAIL, 버스 swap 은 차단 안 함)
SELECT 'v_seoul_subway_station_geo' AS check_name,
  (SELECT COUNT(*) FROM v_seoul_subway_station_geo) AS rowcount,
  CASE WHEN (SELECT COUNT(*) FROM v_seoul_subway_station_geo) < 200 THEN 'FAIL' ELSE 'OK' END AS status;

-- 4.2 seoul_subway_line_station_order rowcount != 0 이면 OK (flag only, 버스 swap 차단 안 함)
SELECT 'seoul_subway_line_station_order' AS check_name,
  (SELECT COUNT(*) FROM seoul_subway_line_station_order) AS rowcount,
  CASE WHEN (SELECT COUNT(*) FROM seoul_subway_line_station_order) = 0 THEN 'FAIL' ELSE 'OK' END AS status;

-- 4.3 seoul_subway_edges ride rowcount != 0 이면 OK (flag only, 버스 swap 차단 안 함)
SELECT 'seoul_subway_edges ride' AS check_name,
  (SELECT COUNT(*) FROM seoul_subway_edges WHERE edge_type = 'ride') AS rowcount,
  CASE WHEN (SELECT COUNT(*) FROM seoul_subway_edges WHERE edge_type = 'ride') = 0 THEN 'FAIL' ELSE 'OK' END AS status;


-- =============================================================================
-- 5. (참고) base 테이블 존재 여부만 확인
-- =============================================================================
-- SELECT TABLE_NAME FROM information_schema.TABLES
-- WHERE TABLE_SCHEMA = DATABASE()
--   AND TABLE_NAME IN ('seoul_bus_stop_master','seoul_bus_route_master','seoul_bus_route_stop_master');
