# OPS — 연 1회 공공데이터 적재 런북

## 목적

MVP 단계에서 **버스 3종** 공공데이터를 연 1회 안전하게 갱신하기 위한 절차입니다.  
DB는 자동 실행하지 않고, **운영자가 Workbench에서 SQL을 복사·붙여넣기로 수동 실행**합니다.  
비개발 운영자도 단계별로 따라 할 수 있도록 구성했습니다.

---

## 대상 범위 (MVP)

| 구분 | 테이블 | 비고 |
|------|--------|------|
| 버스 | `seoul_bus_stop_master` | staging·swap 대상 |
| 버스 | `seoul_bus_route_master` | staging·swap 대상 |
| 버스 | `seoul_bus_route_stop_master` | staging·swap 대상 |
| 지하철 | `v_seoul_subway_station_geo`, `seoul_subway_line_station_order`, `seoul_subway_edges` | **validate만** (지하철 FAIL이어도 버스 swap 가능, MVP에서 버스 swap 차단 안 함) |

---

## 절대 swap 하지 말 것 (이 조건이면 Block B 실행 금지)

다음 중 **하나라도 해당하면** `sql/ops/publicdata_swap_runbook.sql` 의 **B. Swap** 블록을 실행하지 마세요.

- **__stg 행 수가 0** — 세 개 __stg 테이블 중 하나라도 rowcount = 0 이면 swap 금지. (Block B 실행 시 프로시저가 에러를 내어 중단됨.)
- **중복(dup_cnt > 0)** — validate 섹션 2에서 stop_id / route_id / (route_id, seq_in_route) 중복이 하나라도 있으면 금지.
- **좌표 범위 FAIL** — validate 섹션 3에서 stop_master__stg 의 lat(37.2~38.0), lng(126.5~127.5) 범위 위반이 있으면 금지.
- **__bak 이미 존재** — Precheck A.3에서 __bak 테이블이 나오면 RENAME이 실패하므로, 먼저 __bak 을 DROP 또는 백업 후 제거할 때까지 swap 금지.

지하철 섹션(섹션 4) FAIL은 **버스 swap 을 막지 않습니다.** MVP에서는 버스만 전환 대상입니다.

---

## Step 1. 마이그레이션 적용 (stg + 로그 생성)

최초 1회 또는 **swap 이후 다음 적재 전**에 적용합니다.  
swap 후에는 `*__stg` 가 없어지므로, 다음 연도 적재 시 이 마이그레이션을 다시 실행해 빈 `*__stg` 를 만든 뒤 Step 2부터 진행합니다.

1. **파일:** `sql/migrations/v2.0-01_publicdata_staging_swap.sql`
2. DDL 전체 선택 후 실행.
   - `ops_publicdata_swap_log` 테이블 생성 (없으면)
   - 버스 3종 `*__stg` 테이블 생성 (`CREATE TABLE ... LIKE` base)
   - 각 `*__stg` TRUNCATE 로 비우기
3. base 테이블(`seoul_bus_stop_master` 등)이 없으면 `CREATE TABLE ... LIKE` 가 실패하므로, v0.6-10·v1.7 스키마 적용 여부를 먼저 확인합니다.

---

## Step 2. Staging에 CSV 적재

**운영자가 별도 도구로 수행합니다.**  
LOAD DATA INFILE, mysqlimport, 또는 기존 INSERT/임포트 스크립트로 아래 테이블에만 적재합니다.

- `seoul_bus_stop_master__stg`
- `seoul_bus_route_master__stg`
- `seoul_bus_route_stop_master__stg`

적재 후 `*__stg` 만 채워지고, 기존 base 테이블은 변경되지 않습니다.

---

## Step 3. Validate 실행 및 OK/FAIL 해석

적재 품질과 전환 가능 여부를 확인합니다.

1. **파일:** `sql/validate/v2.0-01_publicdata_staging_validate.sql`
2. **섹션 1** — Rowcount: base·`*__stg` 행 수. **`*__stg` 중 하나라도 rowcount = 0 이면 FAIL** → swap 실행하지 말 것.
3. **섹션 2** — Staging 중복: `*__stg` 에 대해 stop_id, route_id, (route_id, seq_in_route) 중복. **dup_cnt > 0 이면 FAIL.**
4. **섹션 3** — Staging 정류장 좌표: `seoul_bus_stop_master__stg` 의 lat(37.2~38.0), lng(126.5~127.5). **out_of_range_cnt > 0 이면 FAIL.** FAIL 시 바로 아래 샘플 쿼리로 범위 밖 행 확인.
5. **섹션 4** — 지하철: 참고용. v_seoul_subway_station_geo ≥ 200, line_station_order ≠ 0, edges ride ≠ 0. **지하철 FAIL은 MVP에서 버스 swap 을 막지 않음.**

**버스 관련(섹션 1·2·3)에서 하나라도 FAIL 이면 swap 하지 말 것.**

---

## Step 4. Swap 실행

전환은 한 번에 원자적으로 수행합니다.

1. **파일:** `sql/ops/publicdata_swap_runbook.sql`
2. **A. Precheck** 블록 실행  
   - base·stg 행 수, `*__bak` 존재 여부 확인.  
   - `*__bak` 이 이미 있으면 결과에 경고 행이 나옴 → **이 상태로는 Block B 실행하지 말 것.** (기존 `*__bak` DROP 또는 백업 후 DROP 후 진행)
3. **B. Swap** 블록만 선택해 실행.  
   - __stg 행 수가 하나라도 0이면 프로시저가 에러를 내어 **실행이 중단**됩니다.  
   - 통과하면: RENAME TABLE 한 문장으로 base → `*__bak`, `*__stg` → base.  
   - 이어서 `ops_publicdata_swap_log` 에 3행 INSERT (dataset_name, swapped_at, base_rows_before, stg_rows_before, operator_note, action='swap').
4. 실행 후 base 테이블이 새 데이터, `*__bak` 이 이전 데이터가 됩니다. `*__stg` 는 사라집니다.

---

## Step 5. 문제 시 Rollback 실행

직전 1회 swap 만 되돌립니다.

1. **파일:** `sql/ops/publicdata_swap_runbook.sql`
2. **C. Rollback** 블록만 선택해 실행.  
   - RENAME TABLE 한 문장: base → `*__bad`, `*__bak` → base, `*__bad` → `*__stg`.  
   - 이어서 `ops_publicdata_swap_log` 에 3행 INSERT (action='rollback', operator_note='rollback').
3. 롤백 후 base 는 예전 데이터로 복구되고, `*__stg` 에는 방금 전 base(문제 있던 새 데이터)가 들어 있습니다. 다음 적재 시 Step 1로 `*__stg` 를 다시 만들고 CSV 적재를 반복하거나, 팀 정책에 따라 처리합니다.

---

## Step 6. Swap 로그 확인

갱신·롤백 이력을 확인합니다.

```sql
SELECT * FROM ops_publicdata_swap_log ORDER BY swap_id DESC LIMIT 20;
```

---

## 파일 참조 (고정 경로)

| 용도 | 파일 경로 |
|------|-----------|
| Staging·로그 DDL | `sql/migrations/v2.0-01_publicdata_staging_swap.sql` |
| Precheck·Swap·Rollback | `sql/ops/publicdata_swap_runbook.sql` |
| 적재/전환 전후 검증 | `sql/validate/v2.0-01_publicdata_staging_validate.sql` |
| 본 런북 | `docs/OPS/OPS_PUBLICDATA_YEARLY_LOAD.md` |

---

## 확장 포인트 (이번 MVP 제외)

- **Job/상태 머신:** 스케줄·재시도·알림 등은 이번에 구현하지 않음. 필요 시 별도 설계 후 문서·스크립트 확장.
- **지하철 staging/swap:** 추후 지하철도 동일 패턴(`*__stg` / `*__bak` + RENAME)으로 넣을 수 있음. 마이그레이션·런북에 항목만 추가하면 됨.
- **N회 롤백 보존:** 현재는 직전 1회만 지원. 여러 시점 롤백이 필요하면 `ops_publicdata_swap_log` 와 백업 테이블 네이밍 정책을 확장해야 함.
