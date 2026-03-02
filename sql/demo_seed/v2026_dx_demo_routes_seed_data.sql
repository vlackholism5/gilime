-- v2026 DX Demo routes seed — deterministic 3 routes for presentation
-- Origin: 양천구청역, Destination: 여의도역
-- Route1: walk → shuttle → subway
-- Route2: walk → shuttle → bus
-- Route3: walk → subway
-- Prerequisites: sql/migrations/v2026-01_demo_routes_seed.sql

SET NAMES utf8mb4;

DELETE FROM demo_routes_seed
WHERE origin_label = '양천구청역' AND destination_label = '여의도역';

INSERT INTO demo_routes_seed (route_seq, origin_label, destination_label, segment_types, total_min, transfers, tags)
VALUES
  (1, '양천구청역', '여의도역', JSON_ARRAY('walk', 'shuttle', 'subway'), 28.0, 1, JSON_ARRAY('대체수단')),
  (2, '양천구청역', '여의도역', JSON_ARRAY('walk', 'shuttle', 'bus'), 32.0, 1, NULL),
  (3, '양천구청역', '여의도역', JSON_ARRAY('walk', 'subway'), 36.0, 0, NULL);

-- Verification:
-- SELECT route_seq, origin_label, destination_label, segment_types, total_min, transfers, tags FROM demo_routes_seed ORDER BY route_seq;
