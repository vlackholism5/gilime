-- =============================================================================
-- 공공데이터 Swap 런북 — 운영자가 Workbench에서 복붙 실행
-- 전제: v2.0-01 마이그레이션 적용됨, __stg 에 CSV 적재 완료, validate 통과 후 실행
-- MySQL RENAME TABLE 다중 실행은 한 문장 내에서 원자적으로 동작함.
-- =============================================================================

-- -----------------------------------------------------------------------------
-- A. Precheck (read-only)
--    base·stg 행 수 확인, __bak 존재 시 경고(swap 전에 __bak 이 있으면 RENAME 실패함)
-- -----------------------------------------------------------------------------

-- A.1 Base 테이블 행 수
SELECT 'base' AS target, 'seoul_bus_stop_master' AS tbl, COUNT(*) AS rowcount FROM seoul_bus_stop_master
UNION ALL SELECT 'base', 'seoul_bus_route_master', COUNT(*) FROM seoul_bus_route_master
UNION ALL SELECT 'base', 'seoul_bus_route_stop_master', COUNT(*) FROM seoul_bus_route_stop_master;

-- A.2 Staging 테이블 행 수 (swap 실행 전 __stg 가 비어 있으면 안 됨)
SELECT 'stg' AS target, 'seoul_bus_stop_master__stg' AS tbl, COUNT(*) AS rowcount FROM seoul_bus_stop_master__stg
UNION ALL SELECT 'stg', 'seoul_bus_route_master__stg', COUNT(*) FROM seoul_bus_route_master__stg
UNION ALL SELECT 'stg', 'seoul_bus_route_stop_master__stg', COUNT(*) FROM seoul_bus_route_stop_master__stg;

-- A.3 __bak 테이블 존재 여부 — 1행 이상 나오면 경고: swap 전에 __bak 을 DROP 하거나 별도 백업 후 진행 필요 (자동 DROP 없음)
SELECT TABLE_NAME AS existing_bak_table, 'WARNING: __bak exists; RENAME in Block B will fail. Drop or backup __bak first.' AS message
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'seoul_bus_stop_master__bak',
    'seoul_bus_route_master__bak',
    'seoul_bus_route_stop_master__bak'
  );


-- -----------------------------------------------------------------------------
-- B. Swap (write)
--    __stg 행 수가 하나라도 0이면 프로시저가 에러를 내서 실행 중단(Workbench에서 이후 문장 미실행).
--    그 후: rowcount 변수 저장 -> RENAME TABLE base->__bak, __stg->base -> 로그 3행 INSERT (action='swap').
--    __bak 이 이미 있으면 RENAME 자체가 실패하므로 Precheck에서 반드시 확인할 것.
-- -----------------------------------------------------------------------------

DELIMITER //
CREATE PROCEDURE _ops_check_stg_non_empty()
BEGIN
  IF (SELECT MIN(c) FROM (
    SELECT COUNT(*) AS c FROM seoul_bus_stop_master__stg
    UNION ALL SELECT COUNT(*) FROM seoul_bus_route_master__stg
    UNION ALL SELECT COUNT(*) FROM seoul_bus_route_stop_master__stg
  ) t) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Abort: at least one __stg table has 0 rows. Load CSV into __stg first. Do not run swap.';
  END IF;
END //
DELIMITER ;

CALL _ops_check_stg_non_empty();
DROP PROCEDURE IF EXISTS _ops_check_stg_non_empty;

-- B.2 swap 직전 행 수 저장 (INSERT 로그용)
SET @base_stop   = (SELECT COUNT(*) FROM seoul_bus_stop_master);
SET @stg_stop   = (SELECT COUNT(*) FROM seoul_bus_stop_master__stg);
SET @base_route = (SELECT COUNT(*) FROM seoul_bus_route_master);
SET @stg_route  = (SELECT COUNT(*) FROM seoul_bus_route_master__stg);
SET @base_rs    = (SELECT COUNT(*) FROM seoul_bus_route_stop_master);
SET @stg_rs     = (SELECT COUNT(*) FROM seoul_bus_route_stop_master__stg);

-- B.3 원자적 RENAME (base -> __bak, __stg -> base) — 3개 데이터셋 한 문장
RENAME TABLE
  seoul_bus_stop_master            TO seoul_bus_stop_master__bak,
  seoul_bus_stop_master__stg       TO seoul_bus_stop_master,
  seoul_bus_route_master           TO seoul_bus_route_master__bak,
  seoul_bus_route_master__stg      TO seoul_bus_route_master,
  seoul_bus_route_stop_master      TO seoul_bus_route_stop_master__bak,
  seoul_bus_route_stop_master__stg TO seoul_bus_route_stop_master;

-- B.4 Swap 로그 3행 INSERT
INSERT INTO ops_publicdata_swap_log (dataset_name, swapped_at, base_rows_before, stg_rows_before, operator_note, action) VALUES
('bus_stops',        NOW(), @base_stop, @stg_stop,   NULL, 'swap'),
('bus_routes',       NOW(), @base_route, @stg_route, NULL, 'swap'),
('bus_route_stops',  NOW(), @base_rs, @stg_rs,       NULL, 'swap');


-- -----------------------------------------------------------------------------
-- C. Rollback (write)
--    직전 1회 swap 되돌리기: base -> __bad(임시), __bak -> base, __bad -> __stg
--    한 문장 RENAME 후 로그에 action='rollback', operator_note='rollback' 3행 INSERT.
-- -----------------------------------------------------------------------------

-- C.1 원자적 RENAME (base -> __bad, __bak -> base, __bad -> __stg)
RENAME TABLE
  seoul_bus_stop_master         TO seoul_bus_stop_master__bad,
  seoul_bus_stop_master__bak    TO seoul_bus_stop_master,
  seoul_bus_stop_master__bad    TO seoul_bus_stop_master__stg,
  seoul_bus_route_master        TO seoul_bus_route_master__bad,
  seoul_bus_route_master__bak   TO seoul_bus_route_master,
  seoul_bus_route_master__bad   TO seoul_bus_route_master__stg,
  seoul_bus_route_stop_master   TO seoul_bus_route_stop_master__bad,
  seoul_bus_route_stop_master__bak TO seoul_bus_route_stop_master,
  seoul_bus_route_stop_master__bad TO seoul_bus_route_stop_master__stg;

-- C.2 Rollback 로그 3행 INSERT
INSERT INTO ops_publicdata_swap_log (dataset_name, swapped_at, base_rows_before, stg_rows_before, operator_note, action) VALUES
('bus_stops',        NOW(), NULL, NULL, 'rollback', 'rollback'),
('bus_routes',       NOW(), NULL, NULL, 'rollback', 'rollback'),
('bus_route_stops',  NOW(), NULL, NULL, 'rollback', 'rollback');
