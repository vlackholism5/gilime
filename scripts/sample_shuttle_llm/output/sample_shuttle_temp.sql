-- Sample shuttle_temp_route + shuttle_temp_route_stop (LLM parsed, 문래·영등포)
-- Run after schema_21_shuttle_temp.sql. route_label must be unique across files.

-- Route: 문래1(임시)
INSERT INTO shuttle_temp_route (route_label, district_name, source_doc_id, first_bus_time, last_bus_time, headway_min, distance_km, bus_count, run_count, raw_json) VALUES (
  '문래1(임시)', '문래', NULL, '06:00', '22:00', '20분', 
  8.5, NULL, NULL, NULL
);
SET @tid = LAST_INSERT_ID();

INSERT INTO shuttle_temp_route_stop (temp_route_id, seq_in_route, raw_stop_name, stop_id, stop_name, match_method) VALUES
(@tid, 1, '문래역', NULL, NULL, NULL),
(@tid, 2, '영등포역', NULL, NULL, NULL)
;

-- Route: 영등포 임시1번
INSERT INTO shuttle_temp_route (route_label, district_name, source_doc_id, first_bus_time, last_bus_time, headway_min, distance_km, bus_count, run_count, raw_json) VALUES (
  '영등포 임시1번', '영등포', NULL, '06:00', '22:00', '15분', 
  NULL, NULL, NULL, NULL
);
SET @tid = LAST_INSERT_ID();

INSERT INTO shuttle_temp_route_stop (temp_route_id, seq_in_route, raw_stop_name, stop_id, stop_name, match_method) VALUES
(@tid, 1, '영등포역', NULL, NULL, NULL),
(@tid, 2, '문래역', NULL, NULL, NULL)
;

