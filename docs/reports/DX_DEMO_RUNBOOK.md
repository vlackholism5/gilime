# DX Demo Runbook — OFF/ON route search comparison

Reproducible demo using **issue_context_id: iss_demo_bus_strike_2026_01** with one blocked candidate, one penalty, and one boost. Uses only `issues` and `issue_targets`; no master data changes.

---

## 0. DB 진단 (데모 가능 여부 점검)

유저 시나리오(셔틀 포함 환승 경로) 데모 전에 DB 상태를 자동 점검한다.

**실행 (repo root):**

```bash
php scripts/php/dx_demo_diagnosis.php
```

파일로 저장:

```bash
php scripts/php/dx_demo_diagnosis.php --out=docs/reports/DX_DEMO_DB_DIAGNOSIS_REPORT.md
```

**점검 항목:** active issue, issue_targets, shuttle_routes, shuttle_stops(>1, lat/lng), seoul_bus_stop_master, 버스 노선 데이터, 지하철 노선 데이터.  
각 항목 **PASS** / **FAIL** 및 FAIL 시 조치 제안이 표로 출력된다.  
SQL만 직접 실행하려면: `mysql -u USER -p DATABASE < sql/demo_seed/v2026_dx_demo_diagnosis.sql`

---

## 1. Prerequisites

- DB migrations applied: v0.8-03 (issues), v0.8-13 (issue_targets), v0.9-01 (issue_context_id, status ENUM).
- API entry: replace `YOUR_BASE_URL` with your base URL (e.g. `https://localhost/gilime_mvp_01/public/api/index.php`).

---

## 2. Apply demo seed

From repo root:

```bash
mysql -u YOUR_USER -p YOUR_DATABASE < sql/demo_seed/v2026_dx_demo_seed.sql
```

Or in MySQL Workbench: open `sql/demo_seed/v2026_dx_demo_seed.sql` and execute.

**Result:** One issue `iss_demo_bus_strike_2026_01` (status=active) and three issue_targets:

| target_type | target_id | policy_type | effect on candidates |
|-------------|-----------|-------------|------------------------|
| route       | 1001      | block       | candidate with route_id 1001 excluded |
| route       | 1002      | penalty     | candidate with route_id 1002 gets penalty |
| route       | 1003      | boost       | candidate with route_id 1003 gets boost |

**셔틀 포함 환승 경로 데모(고정 3건):** 발표 시연용 deterministic 데이터를 쓰려면 아래 순서로 적용.

```bash
mysql -u YOUR_USER -p YOUR_DATABASE < sql/migrations/v2026-01_demo_routes_seed.sql
mysql -u YOUR_USER -p YOUR_DATABASE < sql/demo_seed/v2026_dx_demo_routes_seed_data.sql
```

- **demo_routes_seed** 테이블: origin=양천구청역, destination=여의도역, 경로 3건 (walk→shuttle→subway / walk→shuttle→bus / walk→subway).
- `debug=1` + 이슈 ON일 때 API는 이 테이블에서 3건을 읽어 반환하며, 테이블이 비어 있으면 기존 하드코딩 3건을 씁니다.

---

## 3. Verification SQL

**Issue (expect 1 row):**

```sql
SELECT id, issue_context_id, title, severity, status, start_at, end_at
FROM issues
WHERE issue_context_id = 'iss_demo_bus_strike_2026_01' AND status = 'active';
```

**Targets (expect 3 rows):**

```sql
SELECT id, issue_context_id, target_type, target_id, policy_type, severity
FROM issue_targets
WHERE issue_context_id = 'iss_demo_bus_strike_2026_01'
ORDER BY policy_type, target_id;
```

---

## 4. Curl commands

Use a request body with **candidates that include route_id 1001, 1002, 1003** so that OFF returns 4 routes and ON returns 3 (1001 blocked), with penalty/boost on 1002/1003.

**OFF (no policy):** omit `issue_context_id`. Expect `meta.policy_applied === false`, `meta.debug.candidates_in === 4`, `meta.debug.candidates_out === 4`, `meta.debug.candidates_blocked === 0`.

```bash
curl -s -X POST "YOUR_BASE_URL?path=v1/routes/search&debug=1" \
  -H "Content-Type: application/json" \
  -d '{
    "from": "A",
    "to": "B",
    "mode": "transit",
    "candidates": [
      {"total_min": 24, "transfers": 0, "walk_m": 200, "segments": [], "route_id": "1001"},
      {"total_min": 26, "transfers": 1, "walk_m": 300, "segments": [], "route_id": "1002"},
      {"total_min": 28, "transfers": 0, "walk_m": 400, "segments": [], "route_id": "1003"},
      {"total_min": 30, "transfers": 2, "walk_m": 100, "segments": [], "route_id": "2000"}
    ]
  }'
```

**ON (policy applied):** include `issue_context_id`. Expect `meta.policy_applied === true`, `meta.debug.demo_routes_returned === true`, **routes** 배열이 **항상 3건** (데모 전용 셔틀+지하철 환승 경로).

- 각 route: `segments: [{ type: 'walk' }, { type: 'shuttle' }, { type: 'subway' }]`, `total_min`, `transfers`.
- 첫 경로에 `tags: ["대체수단"]`.
- `meta.debug.candidates_in` / `candidates_blocked`는 정책 적용 전 후보 수·block된 수를 의미.

```bash
curl -s -X POST "YOUR_BASE_URL?path=v1/routes/search&debug=1" \
  -H "Content-Type: application/json" \
  -d '{
    "from": "A",
    "to": "B",
    "mode": "transit",
    "issue_context_id": "iss_demo_bus_strike_2026_01",
    "candidates": [
      {"total_min": 24, "transfers": 0, "walk_m": 200, "segments": [], "route_id": "1001"},
      {"total_min": 26, "transfers": 1, "walk_m": 300, "segments": [], "route_id": "1002"},
      {"total_min": 28, "transfers": 0, "walk_m": 400, "segments": [], "route_id": "1003"},
      {"total_min": 30, "transfers": 2, "walk_m": 100, "segments": [], "route_id": "2000"}
    ]
  }'
```

Replace `YOUR_BASE_URL` (e.g. `https://localhost/gilime_mvp_01/public/api/index.php`).

---

## 5. Expected response summary

| Request   | meta.policy_applied | data.routes.length | meta.debug.demo_routes_returned | meta.debug.alternative_option_added |
|----------|---------------------|--------------------|----------------------------------|-------------------------------------|
| OFF      | false               | 4 (입력 후보 수)   | (absent or false)               | (absent or false)                   |
| ON       | true                | **3** (데모 고정)  | true                             | true                                |

ON 응답: `routes[].segments` = `[{type:'walk'},{type:'shuttle'},{type:'subway'}]`, `total_min`, `transfers`. 첫 경로 `tags: ["대체수단"]`. 데모 전용이므로 실제 최적 경로 알고리즘이 아닌 demo_seed 형식.

---

## 6. Cleanup (after demo)

```bash
mysql -u YOUR_USER -p YOUR_DATABASE < sql/demo_seed/v2026_dx_demo_cleanup.sql
```

Or run in MySQL:

```sql
DELETE FROM issue_targets WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';
DELETE FROM issues WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';
```

Verify: `SELECT COUNT(*) FROM issues WHERE issue_context_id = 'iss_demo_bus_strike_2026_01';` → 0.

---

## 7. Step-by-step checklist (operator)

1. [ ] Run `sql/demo_seed/v2026_dx_demo_seed.sql`.
2. [ ] Run verification SQL: issue 1 row, issue_targets 3 rows.
3. [ ] Call OFF curl; confirm `policy_applied === false`, `candidates_out === 4`.
4. [ ] Call ON curl; confirm `policy_applied === true`, `data.routes.length === 3`, each route has `segments: [{type:'walk'},{type:'shuttle'},{type:'subway'}]`, first route has `tags: ["대체수단"]`, `meta.debug.demo_routes_returned === true`.
5. [ ] (Optional) Run `sql/demo_seed/v2026_dx_demo_cleanup.sql` after demo.
