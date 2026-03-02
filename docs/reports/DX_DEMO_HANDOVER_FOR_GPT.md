# DX 데모 작업 보고 — GPT 전달용

**목적:** 지금까지 한 작업 요약 + 내가 할 작업(SQL/PowerShell) + 앞으로 할 작업 + GPT에게 다음 지시 요청할 때 붙여넣을 문구.

---

## 1. 배경·목표

- **Repo:** gilime_mvp_01  
- **목표:** DX 시연용 deterministic 데모 데이터(실제 경로 알고리즘 아님).  
  이슈 ON 시 버스 일부 block, 대체 셔틀+지하철 환승 경로 3건 반환 데모.
- **현재 DB:** **v0.8-03** 기준. `issues`·`issue_targets`에 **issue_context_id 없음**.  
  이슈 선택/삭제는 **issues.id** 기준만 사용. Runbook의 `v2026_dx_demo_seed.sql`·`v2026_dx_demo_cleanup.sql`(issue_context_id 기준)은 이 환경에서 사용하지 않고, **v0803용** 파일 사용.

---

## 2. 지금까지 한 작업

| 구분 | 내용 |
|------|------|
| 진단·문서 | `docs/reports/DX_DEMO_SCHEMA_GAP_DIAGNOSIS.md` — 원인(issue_context_id 부재, stop_id 타입/collation), 로그 포맷, 확인용 SQL, 안전 JOIN 패턴 정리. |
| 검증 SQL | `sql/validate/v2026_dx_demo_schema_verify.sql` — SHOW CREATE TABLE(세미콜론만, \G 제거), issues/issue_targets 컬럼, stop_id 타입/collation, 마스터 샘플. |
| Cleanup (v0.8-03) | `sql/demo_seed/v2026_dx_demo_cleanup_v0803.sql` — issue_id 기준 삭제, FK 순서 준수, Workbench safe update(1175) 대응(sql_safe_updates 0/1). **실행 검증 완료(에러 없음).** |
| Publish (v0.8-03) | `sql/demo_seed/v2026_dx_demo_publish_v0803.sql` — idempotent 삽입(issues → shuttle_routes → shuttle_stops → issue_targets). |
| lat/lng 보정 | `sql/demo_seed/v2026_dx_demo_shuttle_stops_lat_lng_v0803.sql` — seoul_bus_stop_master(BIGINT stop_id)와 JOIN, CAST 패턴 사용. |
| 데모 경로 시드 | `sql/migrations/v2026-01_demo_routes_seed.sql`(테이블), `sql/demo_seed/v2026_dx_demo_routes_seed_data.sql`(양천구청역→여의도역 3건). RouteService는 demo_routes_seed 있으면 해당 3건 반환. |
| GPT 전달 패킷 | `docs/reports/DX_DEMO_GPT_SHARE_PACKET.md` — 컨텍스트, 실행 결과, 확정 사항(issues.id 기준, safe join 패턴), NEXT_SQL_PATCH 기록. |

---

## 3. 내가 해야 하는 작업 (SQL / PowerShell)

### 3.1 SQL (MySQL Workbench 또는 CLI)

**순서대로 실행.**

| 순서 | 파일 | 설명 |
|------|------|------|
| (0) | (선택) `sql/validate/v2026_dx_demo_schema_verify.sql` | 스키마·컬럼·stop_id 확인. 필요 시에만. |
| 1 | `sql/demo_seed/v2026_dx_demo_cleanup_v0803.sql` | 기존 데모 데이터 제거. **실행 전 `SET @demo_issue_id = 1;` 등으로 id 설정.** (이미 한 번 성공적으로 실행함.) |
| 2 | `sql/demo_seed/v2026_dx_demo_publish_v0803.sql` | 데모 이슈 1건 + 셔틀 노선 1건 + 정류장 2건 + issue_targets 1건 삽입. |
| 3 | (선택) `sql/demo_seed/v2026_dx_demo_shuttle_stops_lat_lng_v0803.sql` | shuttle_stops의 lat/lng를 seoul_bus_stop_master에서 채움. **현재 시드 stop_id '100','200'은 마스터에 없을 수 있어 0건일 수 있음.** |
| 4 | (선택) `sql/migrations/v2026-01_demo_routes_seed.sql` + `sql/demo_seed/v2026_dx_demo_routes_seed_data.sql` | 데모 경로 3건(양천구청역→여의도역) 테이블·시드. API가 demo_routes_seed에서 3건 읽어 반환하려면 필요. |

**검증 쿼리 (publish 후):**

```sql
SELECT id, title, status FROM issues WHERE title LIKE '%데모%';
SELECT id, issue_id, route_name FROM shuttle_routes WHERE route_name = 'DX데모 셔틀';
SELECT id, shuttle_route_id, stop_order, stop_id, stop_name, lat, lng FROM shuttle_stops WHERE shuttle_route_id = (SELECT id FROM shuttle_routes WHERE route_name = 'DX데모 셔틀' LIMIT 1);
SELECT id, issue_id, target_type, target_id, policy_type FROM issue_targets WHERE issue_id = (SELECT id FROM issues WHERE title LIKE '%데모%' LIMIT 1);
```

### 3.2 PowerShell (repo root)

- **DB 진단 리포트 생성 (선택):**  
  `php scripts/php/dx_demo_diagnosis.php --out=docs/reports/DX_DEMO_DB_DIAGNOSIS_REPORT.md`  
  (진단 SQL은 v0.9-01 전제 항목 포함. v0.8-03만 있으면 일부 FAIL 나올 수 있음.)
- **API 테스트:** Runbook 4절의 curl(OFF/ON) 실행. YOUR_BASE_URL 치환.

---

## 4. 앞으로 해야 하는 작업 (미완·선택)

| 항목 | 설명 | 담당 |
|------|------|------|
| Runbook v0.8-03 반영 | 현재 Runbook은 issue_context_id·v2026_dx_demo_seed.sql/cleanup 기준. v0.8-03 환경에서는 v0803용 cleanup/publish와 issues.id 기준 검증/cleanup 절 추가 필요. | 문서 수정 |
| 데모 시드 stop_id와 lat/lng | publish 시드의 stop_id '100','200'을 seoul_bus_stop_master에 있는 값(예: 100000001, 100000002)으로 바꾸면 lat/lng 보정이 실제로 채워짐. 필요 시 시드 또는 Runbook에 선택지 명시. | SQL/문서 |
| API issue_context_id | v0.8-03 DB에서는 API에 issue_context_id를 넘겨도 issues에 컬럼이 없으면 정책 로드 실패할 수 있음. RouteService가 issue_context_id 없을 때 issues.id로 조회하는 fallback 여부 확인·문서화. | 코드/문서 |

---

## 5. GPT에게 전달할 문구 (다음 작업 지시 요청)

아래 블록을 복사해 ChatGPT(또는 다음 대화)에 붙여넣으면, GPT가 맥락을 알고 다음 작업 지시를 줄 수 있음.

```
[컨텍스트]
- gilime_mvp_01 레포. DX 시연용 deterministic 데모(이슈 ON 시 block + 셔틀·지하철 환승 3건) 목표.
- 현재 DB는 v0.8-03만 적용(issue_context_id 없음). 이슈 선택/삭제는 issues.id 기준.
- 이미 한 작업: DX_DEMO_SCHEMA_GAP_DIAGNOSIS, v2026_dx_demo_schema_verify.sql, v2026_dx_demo_cleanup_v0803.sql(1175 대응 적용 후 실행 성공), v2026_dx_demo_publish_v0803.sql, v2026_dx_demo_shuttle_stops_lat_lng_v0803.sql, demo_routes_seed 테이블·시드, DX_DEMO_GPT_SHARE_PACKET.md.

[내가 실행한 것]
- v2026_dx_demo_cleanup_v0803.sql 실행 완료(에러 없음). 그 다음 v2026_dx_demo_publish_v0803.sql, (선택) lat/lng 보정·demo_routes_seed 시드는 아직 실행 여부/결과 미확정.

[요청]
1) 지금 상태에서 데모를 끝까지 맞추려면 내가 실행할 SQL·PowerShell 순서를 단계별로 지시해 주세요.
2) Runbook을 v0.8-03(issue_context_id 없음) 환경에 맞게 수정할 초안을 제안해 주세요(cleanup/publish 파일명, 검증 쿼리, curl 시 issue_context_id 사용 가능 여부).
3) 필요하면 API(RouteService)가 issue_context_id 없을 때 issues.id로 active issue를 찾는 방식으로 동작하는지 확인하고, 문서화할 내용을 알려 주세요.
```

---

**파일 위치:** `docs/reports/DX_DEMO_HANDOVER_FOR_GPT.md`
