-- v1.9: Multimodal routing — subway topology (line order + graph edges)
-- Depends: v_seoul_subway_station_geo (line_no, ext_station_code, station_name_kr, lat, lng)

-- 1) Station order per line (for polyline drawing and adjacency)
CREATE TABLE IF NOT EXISTS seoul_subway_line_station_order (
  line_no TINYINT NOT NULL,
  ext_station_code VARCHAR(16) NOT NULL,
  seq_in_line INT NOT NULL,
  station_name_kr VARCHAR(64) NOT NULL,
  PRIMARY KEY (line_no, ext_station_code),
  INDEX idx_line_seq (line_no, seq_in_line)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT '역 순서(노선별) — 폴리라인·인접 관계';

-- 2) Graph edges for routing (ride = same line adjacent, transfer = whitelist)
CREATE TABLE IF NOT EXISTS seoul_subway_edges (
  edge_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  from_line_no TINYINT NOT NULL,
  from_ext_station_code VARCHAR(16) NOT NULL,
  to_line_no TINYINT NOT NULL,
  to_ext_station_code VARCHAR(16) NOT NULL,
  edge_type ENUM('ride','transfer') NOT NULL DEFAULT 'ride',
  weight_m INT NOT NULL COMMENT 'distance meters or penalty',
  UNIQUE KEY uq_edge (from_line_no, from_ext_station_code, to_line_no, to_ext_station_code, edge_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT '지하철 그래프 엣지 — 라이드/환승';

-- 3) Transfer whitelist: same station_name_kr across lines (avoid false matches)
CREATE TABLE IF NOT EXISTS seoul_subway_transfer_whitelist (
  line_no_a TINYINT NOT NULL,
  ext_station_code_a VARCHAR(16) NOT NULL,
  line_no_b TINYINT NOT NULL,
  ext_station_code_b VARCHAR(16) NOT NULL,
  PRIMARY KEY (line_no_a, ext_station_code_a, line_no_b, ext_station_code_b)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT '환승 허용 쌍 — 여기 있는 경우만 transfer edge 생성';
