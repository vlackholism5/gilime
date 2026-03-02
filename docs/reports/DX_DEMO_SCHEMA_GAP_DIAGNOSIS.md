# DX 데모 스키마 갭 진단 — 원인·로그 포맷·해결 체크리스트

**목적:** Publish/Cleanup 및 lat/lng 보정 단계에서 발생하는 FK 실패·collation mismatch의 원인 정리, 재현 로그 포맷 고정, 확인용 SQL 및 v0.8-03 전제 수정 SQL 제공.

---

## A. 원인 요약 (3~6줄)

1. **issue_context_id 부재**  
   Runbook·demo_seed는 **v0.9-01** 적용을 전제로 `issues.issue_context_id`, `issue_targets.issue_context_id`를 사용합니다.  
   **v0.8-03만** 적용된 DB에는 이 컬럼이 없어 `Unknown column 'issue_context_id'` 가 발생합니다.  
   → 이슈 선택/삭제는 **issues.id** 기준으로 해야 합니다.

2. **stop_id 타입·collation 불일치**  
   `shuttle_stops.stop_id`는 **VARCHAR(64)** (utf8mb4_unicode_ci),  
   `seoul_bus_stop_master.stop_id`는 마이그레이션에 따라 **BIGINT UNSIGNED** 또는 **VARCHAR**일 수 있습니다.  
   타입이 다르거나 테이블/컬럼 collation이 다르면 JOIN/UPDATE 시 **Illegal mix of collations** 가 납니다.  
   → JOIN/UPDATE 시 한쪽을 통일해 비교해야 합니다(아래 “안전한 JOIN 패턴” 참고).

3. **FK·실존 보장**  
   Cleanup/Publish에서 `issue_id`·`shuttle_route_id`를 참조할 때, 해당 PK가 실제로 존재하는지와 삭제 순서(FK 자식 → 부모)를 지키지 않으면 FK 오류가 납니다.  
   → 삭제는 **issue_targets → shuttle_stops → shuttle_routes → issues** 순서, 삽입은 **issues → shuttle_routes → shuttle_stops / issue_targets** 순서로 idempotent하게 작성해야 합니다.

---

## B. 재현 로그 기록 포맷 (고정)

다음 3가지를 **항상** 포함해 공유/기록합니다.

| 항목 | 내용 |
|------|------|
| **실행한 SQL (원문)** | Workbench에서 실행한 SQL 전체(주석 제거해도 됨). |
| **결과** | 행 수, 에러 코드(있을 경우), 핵심 출력(에러 메시지 또는 결과 그리드 요약). |
| **다음 액션** | 수정된 SQL 제안 또는 추가 확인 쿼리. |

**예시:**

```
[실행 SQL]
DELETE FROM issue_targets WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';

[결과]
Error Code: 1054. Unknown column 'issue_context_id' in 'where clause'
행 수: 0

[다음 액션]
issue_context_id 미존재 스키마이므로 issue_id 기준으로 삭제하도록 수정.
확인: SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='issue_targets';
```

---

## C. 확인용 SQL 세트 (복붙 가능)

### 1) SHOW CREATE TABLE (스키마·키·FK 확인)

```sql
-- 1) issues
SHOW CREATE TABLE issues\G

-- 2) issue_targets
SHOW CREATE TABLE issue_targets\G

-- 3) shuttle_routes
SHOW CREATE TABLE shuttle_routes\G

-- 4) shuttle_stops
SHOW CREATE TABLE shuttle_stops\G
```

### 2) issues 생성/선택 방식 확정 (issue_context_id 유무)

```sql
-- issues에 issue_context_id 컬럼 존재 여부
SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_KEY
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'issues'
ORDER BY ORDINAL_POSITION;

-- issue_targets에 issue_context_id 컬럼 존재 여부
SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'issue_targets'
ORDER BY ORDINAL_POSITION;
```

**해석:**

- `issues`에 **issue_context_id 없음**  
  → 이슈 선택/삭제는 **issues.id**만 사용.  
  데모 이슈는 예: `WHERE id = ?` 또는 `WHERE title LIKE '%데모%'` 등으로 특정.
- `issues`에 **issue_context_id 있음**  
  → Runbook처럼 `issue_context_id = 'iss_demo_bus_strike_2026_01'` 사용 가능.

### 3) stop_id 타입·collation 비교 (shuttle_stops vs seoul_bus_stop_master)

```sql
SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, CHARACTER_SET_NAME, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('shuttle_stops', 'seoul_bus_stop_master')
  AND COLUMN_NAME = 'stop_id'
ORDER BY TABLE_NAME;
```

**해석:**

- `shuttle_stops.stop_id`: VARCHAR(64), utf8mb4_unicode_ci (v0.8-03 기준).
- `seoul_bus_stop_master.stop_id`: BIGINT면 숫자 비교, VARCHAR면 collation 통일 필요.

### 4) 안전한 JOIN/UPDATE 패턴 1개 (고정)

- **seoul_bus_stop_master.stop_id가 BIGINT UNSIGNED인 경우**  
  (문자열인 shuttle_stops.stop_id를 숫자로 비교)

```sql
-- JOIN 예시 (lat/lng 보정용)
UPDATE shuttle_stops s
INNER JOIN seoul_bus_stop_master m
  ON m.stop_id = CAST(NULLIF(TRIM(s.stop_id), '') AS UNSIGNED)
SET s.lat = m.lat, s.lng = m.lng
WHERE s.shuttle_route_id = :route_id;
```

- **seoul_bus_stop_master.stop_id가 VARCHAR인 경우**  
  (collation 통일)

```sql
UPDATE shuttle_stops s
INNER JOIN seoul_bus_stop_master m
  ON BINARY TRIM(s.stop_id) = BINARY TRIM(m.stop_id)
SET s.lat = m.lat, s.lng = m.lng
WHERE s.shuttle_route_id = :route_id;
```

또는 한쪽으로 collation 맞추기:

```sql
ON CONVERT(s.stop_id USING utf8mb4) COLLATE utf8mb4_unicode_ci
 = CONVERT(m.stop_id USING utf8mb4) COLLATE utf8mb4_unicode_ci
```

**다음 턴에서 위 “stop_id 타입·collation 비교” 결과를 알려주시면, 위 둘 중 어떤 패턴을 쓸지 1개로 고정해 드리겠습니다.**

---

## D. Publish/Cleanup SQL (v0.8-03 전제, idempotent)

**전제:**  
- `issues`에 **issue_context_id 없음**.  
- `issue_targets`에 **issue_id**만 있음 (FK → issues.id).  
- 데모 이슈는 **issues.id** 한 건으로 특정 (아래는 `@demo_issue_id` 사용).

### Cleanup (데모 이슈 1건 제거, FK 순서 준수)

```sql
-- v2026 DX Demo cleanup (v0.8-03 schema: no issue_context_id)
-- 1) 데모 이슈 ID 확정 (실행 전 수동으로 1개 선택)
-- SELECT id FROM issues WHERE title LIKE '%데모%' OR title LIKE '%DX%' LIMIT 1;
SET @demo_issue_id = 1;  -- ← 실제 데모 이슈 id로 변경

-- 2) FK 순서: issue_targets → shuttle_stops → shuttle_routes → issues
DELETE FROM issue_targets WHERE issue_id = @demo_issue_id;
DELETE s FROM shuttle_stops s INNER JOIN shuttle_routes r ON r.id = s.shuttle_route_id WHERE r.issue_id = @demo_issue_id;
DELETE FROM shuttle_routes WHERE issue_id = @demo_issue_id;
DELETE FROM issues WHERE id = @demo_issue_id;

-- 3) 검증 (expect 0)
-- SELECT COUNT(*) FROM issues WHERE id = @demo_issue_id;
-- SELECT COUNT(*) FROM issue_targets WHERE issue_id = @demo_issue_id;
-- SELECT COUNT(*) FROM shuttle_routes WHERE issue_id = @demo_issue_id;
```

### Publish (데모 이슈 1건 + 셔틀 노선/정류장 생성, 실존 보장)

```sql
-- v2026 DX Demo publish (v0.8-03 schema: no issue_context_id)
-- Prerequisite: issues 1건 존재(또는 아래 INSERT로 생성). idempotent는 기존 동일 title 검사 후 삽입.

SET NAMES utf8mb4;

-- 1) 데모 이슈 존재 시 해당 id 사용, 없으면 삽입
INSERT INTO issues (title, severity, status, start_at, end_at)
SELECT '2026년 1월 버스 노조 파업 (DX 데모)', 'high', 'active', '2026-01-15 00:00:00', '2026-01-20 23:59:59'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM issues i WHERE i.title = '2026년 1월 버스 노조 파업 (DX 데모)' LIMIT 1);

SET @demo_issue_id = (SELECT id FROM issues WHERE title = '2026년 1월 버스 노조 파업 (DX 데모)' LIMIT 1);

-- 2) 셔틀 노선 (같은 이름 있으면 재사용)
INSERT INTO shuttle_routes (issue_id, route_name, headway_min, status)
SELECT @demo_issue_id, 'DX데모 셔틀', 10, 'active'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM shuttle_routes WHERE issue_id = @demo_issue_id AND route_name = 'DX데모 셔틀' LIMIT 1);

SET @route_id = (SELECT id FROM shuttle_routes WHERE issue_id = @demo_issue_id AND route_name = 'DX데모 셔틀' LIMIT 1);

-- 3) 정류장 2건 (route 존재할 때만, stop_order 1,2)
INSERT INTO shuttle_stops (shuttle_route_id, stop_order, stop_id, stop_name, lat, lng)
SELECT @route_id, 1, '100', '양천구청역', NULL, NULL FROM DUAL WHERE @route_id IS NOT NULL
UNION ALL
SELECT @route_id, 2, '200', '여의도역', NULL, NULL FROM DUAL WHERE @route_id IS NOT NULL;

-- 4) issue_targets (데모 정책 1건)
INSERT INTO issue_targets (issue_id, target_type, target_id, policy_type, severity)
SELECT @demo_issue_id, 'route', '1001', 'block', 'high'
FROM DUAL
WHERE @demo_issue_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM issue_targets WHERE issue_id = @demo_issue_id AND target_type = 'route' AND target_id = '1001' LIMIT 1);

-- 5) 검증
-- SELECT id, title, status FROM issues WHERE id = @demo_issue_id;
-- SELECT id, issue_id, route_name FROM shuttle_routes WHERE issue_id = @demo_issue_id;
-- SELECT id, shuttle_route_id, stop_order, stop_id, stop_name FROM shuttle_stops WHERE shuttle_route_id = @route_id;
```

### lat/lng 보정 (stop_id 타입 확정 후 사용)

- **seoul_bus_stop_master.stop_id = BIGINT** 인 경우:

```sql
-- shuttle_stops.lat/lng를 seoul_bus_stop_master에서 채우기 (BIGINT stop_id 기준)
UPDATE shuttle_stops s
INNER JOIN seoul_bus_stop_master m
  ON m.stop_id = CAST(NULLIF(TRIM(s.stop_id), '') AS UNSIGNED)
SET s.lat = m.lat, s.lng = m.lng
WHERE s.shuttle_route_id = (SELECT id FROM shuttle_routes WHERE issue_id = @demo_issue_id AND route_name = 'DX데모 셔틀' LIMIT 1);
```

- **seoul_bus_stop_master.stop_id = VARCHAR** 인 경우:  
  위 “안전한 JOIN 패턴”의 VARCHAR용 쿼리로 `ON` 조건만 바꿔 사용.

---

## E. 해결 체크리스트

- [ ] **1. 스키마 확정**  
  위 “확인용 SQL” 1)·2)·3) 실행 후,  
  - issues/issue_targets에 **issue_context_id 존재 여부**,  
  - **shuttle_stops.stop_id / seoul_bus_stop_master.stop_id** 타입·collation  
  을 기록해 두었는지 확인.

- [ ] **2. 이슈 선택 방식**  
  - issue_context_id 없음 → Cleanup/Publish는 **issues.id** 기준 (`@demo_issue_id`).  
  - issue_context_id 있음 → Runbook대로 **issue_context_id** 사용 가능.

- [ ] **3. JOIN/보정 패턴**  
  - stop_id 비교는 “안전한 JOIN 패턴” 1개만 사용 (BIGINT vs VARCHAR 구분 반영).

- [ ] **4. FK 순서**  
  - Cleanup: issue_targets → shuttle_stops → shuttle_routes → issues.  
  - Publish: issues → shuttle_routes → shuttle_stops, issue_targets.

- [ ] **5. 재현 로그**  
  - 문제 발생 시 “실행 SQL / 결과 / 다음 액션” 3종으로 정리해 두었는지 확인.

---

**다음 턴에 공유해 주시면 좋은 것:**

1. 위 **SHOW CREATE TABLE** 4개 결과(또는 스크린샷).  
2. **issues / issue_targets** 의 `information_schema.COLUMNS` 결과.  
3. **shuttle_stops / seoul_bus_stop_master** 의 `stop_id` 타입·collation 결과.

이걸 기준으로 **안전한 JOIN/CAST/COLLATE 패턴 1개**와, 필요 시 Publish/Cleanup 문을 최종 한 번 더 맞춰 드리겠습니다.

---

## F. 참조 SQL 파일

| 용도 | 파일 |
|------|------|
| 스키마·컬럼·collation 확인 | `sql/validate/v2026_dx_demo_schema_verify.sql` |
| Cleanup (v0.8-03, id 기준) | `sql/demo_seed/v2026_dx_demo_cleanup_v0803.sql` |
| Publish (v0.8-03, idempotent) | `sql/demo_seed/v2026_dx_demo_publish_v0803.sql` |
| lat/lng 보정 (BIGINT master 가정) | `sql/demo_seed/v2026_dx_demo_shuttle_stops_lat_lng_v0803.sql` |
