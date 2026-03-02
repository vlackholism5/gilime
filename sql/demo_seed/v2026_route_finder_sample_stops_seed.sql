-- 경로 검색 가능한 정류장 목록 채우기 (데모/QA용 시드)
-- seoul_bus_stop_master, seoul_bus_route_master, seoul_bus_route_stop_master 에
-- 최소한의 행을 넣어 route_finder_sample_stops / route_finder_search 가 동작하도록 함.
-- 실행: mysql -u root -p gilime_db < sql/demo_seed/v2026_route_finder_sample_stops_seed.sql
-- 또는 Admin Run Job / 수동 실행.

SET NAMES utf8mb4;

-- 1) 정류장 마스터 (이미 있으면 유지)
INSERT IGNORE INTO seoul_bus_stop_master (stop_id, stop_name, lat, lng) VALUES
(122000606, '강남역', 37.497950, 127.027636),
(122000604, '역삼역', 37.500595, 127.036455),
(122000748, '역삼1동주민센터', 37.501234, 127.039876),
(122000612, '선릉역', 37.504584, 127.049704),
(122000620, '삼성역', 37.508844, 127.063141),
(122000628, '종합운동장역', 37.510995, 127.073837);

-- 2) 노선 마스터 (데모용 노선 1개)
INSERT IGNORE INTO seoul_bus_route_master (route_id, route_name, route_type, start_stop_name, end_stop_name, term_min) VALUES
(99901, '데모노선(강남~종합운동장)', '간선', '강남역', '종합운동장역', 10);

-- 3) 노선별 정류장 순서 (같은 노선이 출발→도착 순서로 경유하므로 경로 검색 가능)
INSERT IGNORE INTO seoul_bus_route_stop_master (route_id, seq_in_route, stop_id, stop_name) VALUES
(99901, 1, 122000606, '강남역'),
(99901, 2, 122000604, '역삼역'),
(99901, 3, 122000748, '역삼1동주민센터'),
(99901, 4, 122000612, '선릉역'),
(99901, 5, 122000620, '삼성역'),
(99901, 6, 122000628, '종합운동장역');

-- 검증 (실행 후 확인)
-- SELECT COUNT(*) AS stop_count FROM seoul_bus_route_stop_master rs INNER JOIN seoul_bus_stop_master s ON s.stop_id = rs.stop_id;
-- SELECT f.stop_name AS from_name, t.stop_name AS to_name FROM seoul_bus_route_stop_master f INNER JOIN seoul_bus_route_stop_master t ON f.route_id = t.route_id AND f.seq_in_route < t.seq_in_route WHERE f.route_id = 99901 LIMIT 5;
