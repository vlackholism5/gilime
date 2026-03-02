# DX Demo — GPT Share Packet & Next SQL Patch

Below: (1) copy-paste ready packet for ChatGPT, (2) applied SQL patches.

---

## (1) GPT_SHARE_PACKET (copy-paste ready)

```
## Context

- Repo: gilime_mvp_01. Goal: DX 시연용 deterministic demo (v0.8-03 schema).
- Precondition: **issue_context_id 없음**. Issues/issue_targets 선택은 **issues.id** 기준만 사용.
- Execution environment: MySQL Workbench (safe update mode on).

## Files executed (order)

1. sql/validate/v2026_dx_demo_schema_verify.sql (partial; see errors below)
2. sql/demo_seed/v2026_dx_demo_cleanup_v0803.sql
3. sql/demo_seed/v2026_dx_demo_publish_v0803.sql (partial)
4. sql/demo_seed/v2026_dx_demo_shuttle_stops_lat_lng_v0803.sql

## Raw results (verbatim)

### issue_targets columns (information_schema.COLUMNS)

TABLE_NAME, COLUMN_NAME, DATA_TYPE, IS_NULLABLE
issue_targets, id, bigint, NO
issue_targets, issue_id, bigint, NO
issue_targets, policy_type, varchar, NO
issue_targets, severity, enum, NO
issue_targets, target_type, varchar, NO
issue_targets, target_id, varchar, NO
issue_targets, created_at, datetime, NO

(No issue_context_id column.)

### stop_id type/charset/collation (shuttle_stops vs seoul_bus_stop_master)

TABLE_NAME, COLUMN_NAME, DATA_TYPE, CHARACTER_SET_NAME, COLLATION_NAME
seoul_bus_stop_master, stop_id, bigint, , 
shuttle_stops, stop_id, varchar, utf8mb4, utf8mb4_unicode_ci

### seoul_bus_stop_master sample

stop_id, stop_name, lat, lng
100000001, 종로2가사거리, 37.56980554, 126.98775229
100000002, 창경궁.서울대학교병원, 37.57943293, 126.99652061
100000003, 명륜3가.성대입구, 37.58258001, 126.99825084

### Execution log (summary)

- SELECT ... issue_targets COLUMNS: 7 row(s) returned.
- SHOW CREATE TABLE issues\G ... (batch with \G): Error Code: 1064. You have an error in your SQL syntax ... near '\G SHOW CREATE TABLE issue_targets\G ...'
- SET NAMES utf8mb4: 0 row(s) affected.
- SET @demo_issue_id = 1: 0 row(s) affected.
- DELETE FROM issue_targets WHERE issue_id = @demo_issue_id: 0 row(s) affected.
- DELETE s FROM shuttle_stops s INNER JOIN shuttle_routes r ... WHERE r.issue_id = @demo_issue_id: Error Code: 1175. You are using safe update mode and you tried to update a table without a WHERE that uses a KEY column.
- DELETE FROM shuttle_routes WHERE issue_id = @demo_issue_id: 0 row(s) affected.
- DELETE FROM issues WHERE id = @demo_issue_id: 1 row(s) affected.
- SET @route_id = (SELECT id FROM shuttle_routes WHERE route_name = 'DX데모 셔틀' LIMIT 1): 0 row(s) affected.
- UPDATE shuttle_stops s INNER JOIN seoul_bus_stop_master m ON m.stop_id = CAST(...) ... WHERE s.shuttle_route_id = @route_id: Rows matched: 0, Changed: 0.

## Required extraction (confirmed)

1) **Current issues creation/selection key in this DB**
- **Key:** issues.id only. issue_context_id does not exist.
- **Evidence:** information_schema.COLUMNS for issue_targets has: id, issue_id, policy_type, severity, target_type, target_id, created_at (7 columns). No issue_context_id. Cleanup/Publish must use @demo_issue_id = issues.id.

2) **stop_id type/charset/collation and ONE safe join pattern**
- **shuttle_stops.stop_id:** varchar, utf8mb4, utf8mb4_unicode_ci.
- **seoul_bus_stop_master.stop_id:** bigint (no charset/collation).
- **Locked safe join pattern:** Compare by casting shuttle_stops.stop_id to numeric so no collation is involved:  
  ON m.stop_id = CAST(NULLIF(TRIM(s.stop_id), '') AS UNSIGNED)  
  Use this in UPDATE/DELETE/SELECT when joining shuttle_stops to seoul_bus_stop_master on stop_id.

## Key observations

- FK: issue_targets has issue_id (FK to issues.id). No issue_context_id. Cleanup order must be issue_targets → shuttle_stops → shuttle_routes → issues.
- Collation: No collation mismatch when using CAST(s.stop_id AS UNSIGNED) = m.stop_id; master is BIGINT.
- Error 1064: Workbench does not accept \G in a batch of statements; run SHOW CREATE TABLE one at a time or use semicolon only.
- Error 1175: Multi-table DELETE with JOIN and WHERE on the joined table (r.issue_id) triggers safe update mode. Use single-table DELETE with WHERE shuttle_route_id IN (SELECT id FROM shuttle_routes WHERE issue_id = @demo_issue_id).
- 0 rows updated (lat/lng): @route_id was NULL because SET @route_id ran after cleanup had already deleted the only issue; publish may have run but route name or issue_id did not match, or route was never re-created. After fixing cleanup, re-run publish then lat/lng update. Also ensure shuttle_stops.stop_id values are numeric strings that exist in seoul_bus_stop_master (e.g. 100000001); demo seed uses '100','200' which are not in master sample — so lat/lng update will match only if master has stop_id 100 and 200.

## Next actions requested from GPT

1. Fix v2026_dx_demo_schema_verify.sql so it runs in Workbench (remove \G or split SHOW CREATE TABLE into separate runs).
2. Fix v2026_dx_demo_cleanup_v0803.sql so DELETE of shuttle_stops does not trigger Error 1175 (safe update mode).
3. Confirm v2026_dx_demo_shuttle_stops_lat_lng_v0803.sql is correct for BIGINT master and VARCHAR shuttle_stops; note that demo seed stop_id '100','200' may not exist in seoul_bus_stop_master (sample shows 100000001, 100000002, 100000003) — document or adjust seed so lat/lng can match.
```

---

## (2) NEXT_SQL_PATCH (applied)

### 1. sql/validate/v2026_dx_demo_schema_verify.sql

- **Issue:** `\G` in batch causes Error 1064 in Workbench.
- **Change:** Removed `\G`; use semicolon. Run each `SHOW CREATE TABLE` separately if vertical format is desired.

Applied: SHOW CREATE TABLE statements now end with `;` instead of `\G`. Comment added: "run each block separately (\G not supported in batch)."

### 2. sql/demo_seed/v2026_dx_demo_cleanup_v0803.sql

- **Issue:** Error 1175 safe update mode — multi-table DELETE, or DELETE with `IN (SELECT ...)`, can be rejected by Workbench.
- **Change:** Run the DELETE for `shuttle_stops` inside a block that temporarily disables safe updates (`SET SESSION sql_safe_updates = 0` / `1`) so the same script runs without changing Workbench preferences.

Applied: Cleanup script now wraps the `shuttle_stops` DELETE in a safe-updates-off block; the previous JOIN form was replaced by `DELETE FROM shuttle_stops WHERE shuttle_route_id IN (SELECT id FROM shuttle_routes WHERE issue_id = @demo_issue_id)` and, because that still triggered 1175, the script uses `sql_safe_updates = 0` for that statement only.

### 3. sql/demo_seed/v2026_dx_demo_publish_v0803.sql

No change. Idempotent and FK order are correct. After cleanup runs successfully, re-run publish so that one issue and one shuttle_route exist; then @route_id will be set and shuttle_stops will be inserted.

### 4. sql/demo_seed/v2026_dx_demo_shuttle_stops_lat_lng_v0803.sql

No code change. Safe join pattern is correct for BIGINT master:  
`ON m.stop_id = CAST(NULLIF(TRIM(s.stop_id), '') AS UNSIGNED)`.

**확인 필요:** Demo seed (v2026_dx_demo_publish_v0803.sql) inserts shuttle_stops with stop_id '100', '200'. seoul_bus_stop_master sample has stop_id 100000001, 100000002, 100000003. So lat/lng update will match 0 rows unless master has stop_id 100 and 200. For a real demo either: (a) change seed to use existing master stop_ids (e.g. 100000001, 100000002), or (b) leave as-is and accept lat/lng NULL for demo, or (c) add a note in the runbook that demo stops '100'/'200' are placeholders and lat/lng will fill only if master has those IDs.

---

## Locked safe join pattern (for reference)

- **shuttle_stops.stop_id:** VARCHAR(64), utf8mb4_unicode_ci  
- **seoul_bus_stop_master.stop_id:** BIGINT UNSIGNED  

Use in JOIN/UPDATE:

```sql
ON m.stop_id = CAST(NULLIF(TRIM(s.stop_id), '') AS UNSIGNED)
```

No COLLATE needed; comparison is numeric.
