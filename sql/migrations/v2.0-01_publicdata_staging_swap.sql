-- v2.0-01: 공공데이터 연 1회 적재 — staging 테이블 및 swap 로그
-- 목적: staging(__stg) 생성, swap 시 __bak 는 RENAME으로 생성되므로 DDL에서 생성하지 않음.
-- 대상(MVP): 버스 3종 (seoul_bus_stop_master, seoul_bus_route_master, seoul_bus_route_stop_master)
-- 실행: Workbench 등에서 수동 실행. 기존 base 테이블이 있어야 함.
-- 운영 참고: swap 후에는 __stg 가 사라지므로, 다음 연도 적재 시 이 마이그레이션을 다시 실행해
--            빈 __stg 를 만든 뒤 CSV 적재 → validate → swap 순으로 진행하면 됨.

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- 1. Swap 로그 테이블 (swap/rollback 시마다 행 INSERT)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ops_publicdata_swap_log (
  swap_id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  dataset_name      VARCHAR(64)  NOT NULL COMMENT '예: bus_stops, bus_routes, bus_route_stops',
  swapped_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  base_rows_before  INT UNSIGNED NULL DEFAULT NULL COMMENT 'swap 직전 base 테이블 행 수',
  stg_rows_before   INT UNSIGNED NULL DEFAULT NULL COMMENT 'swap 직전 __stg 테이블 행 수',
  operator_note     VARCHAR(255) NULL DEFAULT NULL,
  action            VARCHAR(32)  NOT NULL DEFAULT 'swap' COMMENT 'swap | rollback',
  KEY idx_swap_dataset (dataset_name),
  KEY idx_swap_at (swapped_at),
  KEY idx_swap_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='공공데이터 swap/rollback 이력';

-- -----------------------------------------------------------------------------
-- 2. Staging 테이블 — base와 동일 스키마 (CREATE TABLE ... LIKE)
--    base 테이블이 없으면 에러. 먼저 v0.6-10, v1.7 schema_18 적용 여부 확인.
--    기존 base 테이블은 변경/삭제하지 않음.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS seoul_bus_stop_master__stg LIKE seoul_bus_stop_master;
CREATE TABLE IF NOT EXISTS seoul_bus_route_master__stg LIKE seoul_bus_route_master;
CREATE TABLE IF NOT EXISTS seoul_bus_route_stop_master__stg LIKE seoul_bus_route_stop_master;

-- Staging은 생성 직후 비어 있어야 함 (재실행 시 이전 데이터 제거)
TRUNCATE TABLE seoul_bus_stop_master__stg;
TRUNCATE TABLE seoul_bus_route_master__stg;
TRUNCATE TABLE seoul_bus_route_stop_master__stg;
