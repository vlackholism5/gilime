-- v2026-01: DX 데모용 고정 경로 시드 테이블
-- Purpose: 발표 시연용 deterministic 데이터 (실제 경로 알고리즘 아님)
-- Origin: 양천구청역, Destination: 여의도역

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS demo_routes_seed (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  route_seq         TINYINT UNSIGNED NOT NULL COMMENT '1,2,3 표시 순서',
  origin_label      VARCHAR(100) NOT NULL DEFAULT '' COMMENT '출발지 라벨',
  destination_label VARCHAR(100) NOT NULL DEFAULT '' COMMENT '도착지 라벨',
  segment_types     JSON NOT NULL COMMENT '세그먼트 순서 e.g. ["walk","shuttle","subway"]',
  total_min         DECIMAL(5,1) NOT NULL DEFAULT 0 COMMENT '총 소요 시간(분)',
  transfers         TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '환승 횟수',
  tags              JSON NULL COMMENT 'e.g. ["대체수단"]',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_demo_routes_seed_origin_dest_seq (origin_label(50), destination_label(50), route_seq)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='DX 데모용 고정 경로 시드 (양천구청역→여의도역 등)';
