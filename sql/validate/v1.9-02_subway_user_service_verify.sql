-- v1.9-02: 지하철 1~8호선 유저 서비스용 데이터 확인 (쿼리로 넣어둔 뒤 검증)
-- 실행: Workbench 등에서 그대로 실행. 뷰/테이블 없으면 에러 → 7절 DDL 먼저 적용.

-- 1) 역 좌표 뷰 — 기대: 276행 내외 (1~8호선)
SELECT COUNT(*) AS station_geo_count FROM v_seoul_subway_station_geo;

-- 2) 노선별 역 순서 — line_no별 행 수 (2호선=43, 전노선이면 수백)
SELECT line_no, COUNT(*) AS cnt FROM seoul_subway_line_station_order GROUP BY line_no ORDER BY line_no;

-- 3) 라이드 엣지 — 노선별 개수 (전노선 넣었으면 수백)
SELECT from_line_no AS line_no, COUNT(*) AS ride_edges FROM seoul_subway_edges WHERE edge_type = 'ride' GROUP BY from_line_no ORDER BY from_line_no;

-- 4) 환승 엣지 (선택)
SELECT COUNT(*) AS transfer_edges FROM seoul_subway_edges WHERE edge_type = 'transfer';

-- 5) 샘플 (line_station_order 2호선 상위 5행)
SELECT line_no, ext_station_code, seq_in_line, station_name_kr FROM seoul_subway_line_station_order WHERE line_no = 2 ORDER BY seq_in_line LIMIT 5;
