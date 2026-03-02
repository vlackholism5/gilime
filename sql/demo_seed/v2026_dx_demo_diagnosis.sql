-- 유저 시나리오(셔틀 포함 환승 경로) 데모 가능 여부 DB 진단
-- 실행: mysql -u USER -p DATABASE < sql/demo_seed/v2026_dx_demo_diagnosis.sql
-- 결과를 보고 각 항목 PASS/FAIL 및 조치 제안을 확인.

SET NAMES utf8mb4;

SELECT '1_active_issue' AS check_id,
  CASE WHEN (SELECT COUNT(*) FROM issues WHERE status = 'active') > 0 THEN 'PASS' ELSE 'FAIL' END AS status,
  COALESCE((SELECT CONCAT(COUNT(*), '건') FROM issues WHERE status = 'active'), '0건') AS detail,
  CASE WHEN (SELECT COUNT(*) FROM issues WHERE status = 'active') = 0
    THEN 'issues에 status=active인 이슈가 1건 이상 필요. Admin에서 이슈 생성 후 transition(activate) 또는 sql/demo_seed/v2026_dx_demo_seed.sql 적용.'
    ELSE 'OK' END AS suggestion
UNION ALL
SELECT '2_issue_targets',
  CASE WHEN (SELECT COUNT(*) FROM issue_targets) > 0 THEN 'PASS' ELSE 'FAIL' END,
  (SELECT CONCAT(COUNT(*), '건') FROM issue_targets),
  CASE WHEN (SELECT COUNT(*) FROM issue_targets) = 0
    THEN 'issue_targets에 정책(block/penalty/boost) 타겟이 1건 이상 필요. Admin API 또는 v2026_dx_demo_seed.sql로 추가.'
    ELSE 'OK' END
UNION ALL
SELECT '3_shuttle_routes',
  CASE WHEN (SELECT COUNT(*) FROM shuttle_routes) > 0 THEN 'PASS' ELSE 'FAIL' END,
  (SELECT CONCAT(COUNT(*), '건') FROM shuttle_routes),
  CASE WHEN (SELECT COUNT(*) FROM shuttle_routes) = 0
    THEN 'shuttle_routes에 노선이 1건 이상 필요. Admin Shuttle API로 노선 등록 또는 파이프라인(승격) 미구현 시 임시 셔틀(shuttle_temp_route)으로 데모.'
    ELSE 'OK' END
UNION ALL
SELECT '4_shuttle_stops_gt1',
  CASE WHEN (SELECT COUNT(*) FROM shuttle_stops) > 1 THEN 'PASS' ELSE 'FAIL' END,
  (SELECT CONCAT(COUNT(*), '건') FROM shuttle_stops),
  CASE WHEN (SELECT COUNT(*) FROM shuttle_stops) <= 1
    THEN 'shuttle_stops에 정류장이 2건 이상 필요. 셔틀 노선별로 최소 2개 정류장 등록.'
    ELSE 'OK' END
UNION ALL
SELECT '5_shuttle_stops_lat_lng',
  CASE WHEN (SELECT COUNT(*) FROM shuttle_stops WHERE lat IS NOT NULL AND lng IS NOT NULL) > 0 THEN 'PASS' ELSE 'FAIL' END,
  (SELECT CONCAT(SUM(CASE WHEN lat IS NOT NULL AND lng IS NOT NULL THEN 1 ELSE 0 END), ' / ', COUNT(*), '건') FROM shuttle_stops),
  CASE WHEN (SELECT COUNT(*) FROM shuttle_stops WHERE lat IS NOT NULL AND lng IS NOT NULL) = 0
    THEN 'shuttle_stops에 lat, lng가 채워진 행이 1건 이상 필요. 정류장 등록 시 좌표 입력 또는 seoul_bus_stop_master와 매칭 후 보정.'
    ELSE 'OK' END
UNION ALL
SELECT '6_seoul_bus_stop_master',
  CASE
    WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'seoul_bus_stop_master') = 0 THEN 'FAIL'
    WHEN (SELECT COUNT(*) FROM seoul_bus_stop_master) = 0 THEN 'FAIL'
    ELSE 'PASS' END,
  CASE WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'seoul_bus_stop_master') = 1
    THEN (SELECT CONCAT(COUNT(*), '건') FROM seoul_bus_stop_master)
    ELSE '테이블 없음' END,
  CASE WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'seoul_bus_stop_master') = 0
    THEN 'seoul_bus_stop_master 테이블 생성 및 CSV import. scripts/php/import_seoul_bus_stop_master_full.php 또는 마이그레이션 적용.'
  WHEN (SELECT COUNT(*) FROM seoul_bus_stop_master) = 0
    THEN 'seoul_bus_stop_master에 정류장 데이터 적재. data/inbound/seoul/bus/stop_master/ CSV 기준 import.'
    ELSE 'OK' END
UNION ALL
SELECT '7_bus_route_data',
  CASE
    WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'seoul_bus_route_master') = 0 THEN 'FAIL'
    WHEN (SELECT COUNT(*) FROM seoul_bus_route_master) = 0 THEN 'FAIL'
    WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'seoul_bus_route_stop_master') = 0 THEN 'FAIL'
    WHEN (SELECT COUNT(*) FROM seoul_bus_route_stop_master) = 0 THEN 'FAIL'
    ELSE 'PASS' END,
  CONCAT(
    (SELECT COALESCE(COUNT(*), 0) FROM seoul_bus_route_master), ' routes, ',
    (SELECT COALESCE(COUNT(*), 0) FROM seoul_bus_route_stop_master), ' route_stops'
  ),
  CASE WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'seoul_bus_route_master') = 0
    THEN 'seoul_bus_route_master / seoul_bus_route_stop_master 테이블 생성 및 서울시 공공데이터 import.'
  WHEN (SELECT COUNT(*) FROM seoul_bus_route_master) = 0 OR (SELECT COUNT(*) FROM seoul_bus_route_stop_master) = 0
    THEN '버스 노선·노선별 정류장 데이터 적재. import_seoul_bus_route_master_full.php, import_seoul_bus_route_stop_master_full.php 등 실행.'
    ELSE 'OK' END
UNION ALL
SELECT '8_subway_data',
  CASE
    WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'subway_stations_master') = 1
      AND (SELECT COUNT(*) FROM subway_stations_master) > 0
      AND (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'subway_edges_g1') = 1
      AND (SELECT COUNT(*) FROM subway_edges_g1) > 0 THEN 'PASS'
    WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'seoul_subway_edges') = 1
      AND (SELECT COUNT(*) FROM seoul_subway_edges WHERE edge_type = 'ride') > 0 THEN 'PASS'
    ELSE 'FAIL' END,
  CASE
    WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'subway_stations_master') = 1
      THEN (SELECT CONCAT((SELECT COUNT(*) FROM subway_stations_master), ' stations, ', (SELECT COUNT(*) FROM subway_edges_g1), ' edges') FROM DUAL)
    WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'seoul_subway_edges') = 1
      THEN (SELECT CONCAT(COUNT(*), ' ride edges') FROM seoul_subway_edges WHERE edge_type = 'ride')
    ELSE '테이블 없음' END,
  CASE
    WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'subway_stations_master') = 0
      AND (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'seoul_subway_edges') = 0
      THEN '지하철 데이터 없음. subway_stations_master + subway_edges_g1 또는 seoul_subway_edges 마이그레이션·시드 적용.'
    WHEN (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'subway_stations_master') = 1
      AND ((SELECT COUNT(*) FROM subway_stations_master) = 0 OR (SELECT COUNT(*) FROM subway_edges_g1) = 0)
      THEN 'subway_stations_master / subway_edges_g1 데이터 적재. data/derived/seoul/subway CSV import.'
    ELSE 'OK' END
ORDER BY check_id;
