# OPS — API v1 검증 (Phase B)

## Purpose

API v1 엔드포인트 curl 시나리오 및 검증 체크리스트. SoT: docs/SOT/11_API_V1_IMPL_PLAN.md.

Base URL 예: `http://localhost/gilime_mvp_01/public/api/index.php` (path 쿼리로 라우팅).

---

## 사전 조건

- v0.8-03, v0.9-01 migrations 적용 (issues.issue_context_id, issue_targets, SoT 15 LOCK)
- Admin API: `X-Admin-Session` 헤더 또는 `gilaime_admin_session` 쿠키 필요 (미제공 시 401)

---

## curl 시나리오

### v1/ping (liveness)

```bash
curl -s "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/ping"
```

기대: 200, `ok: true`, `data.pong: true`, `meta.trace_id`, `meta.server_time`

### v1/issues (User — 목록)

```bash
curl -s "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/issues"
```

기대: 200, `data.issues` (배열)

### v1/admin/issues (Admin — 목록, X-Admin-Session 필요)

```bash
curl -s -H "X-Admin-Session: stub-session" "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/admin/issues"
```

기대: 200, `data.issues` (각 항목에 `issue_context_id` string). 세션 없으면 401.

### v1/admin/issues (Admin — 생성, draft)

```bash
curl -s -X POST -H "Content-Type: application/json" -H "X-Admin-Session: stub-session" \
  -d "{\"title\":\"Test issue\",\"severity\":\"medium\"}" \
  "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/admin/issues"
```

기대: 201, `data.issue_context_id` (string), `data.status: "draft"`, `meta.trace_id`

### v1/admin/issues/{issue_context_id} (단건 조회 · 수정)

```bash
# 조회 (issue_context_id는 문자열, 예: iss_xxx 또는 legacy-1)
curl -s -H "X-Admin-Session: stub-session" "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/admin/issues/iss_abc123def4567890"

# 수정 (draft/approved만; active/archived는 400)
curl -s -X PUT -H "Content-Type: application/json" -H "X-Admin-Session: stub-session" \
  -d "{\"title\":\"Updated title\"}" \
  "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/admin/issues/iss_abc123def4567890"
```

### v1/admin/issues/{issue_context_id}/transition (approve | activate | archive)

```bash
curl -s -X POST -H "Content-Type: application/json" -H "X-Admin-Session: stub-session" \
  -d "{\"action\":\"approve\"}" \
  "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/admin/issues/iss_abc123def4567890/transition"
```

### v1/admin/issues/{issue_context_id}/targets (목록 · 추가 · 삭제)

```bash
# 목록
curl -s -H "X-Admin-Session: stub-session" "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/admin/issues/iss_abc123def4567890/targets"

# 추가 (target_type: route|line|station 만 허용)
curl -s -X POST -H "Content-Type: application/json" -H "X-Admin-Session: stub-session" \
  -d "{\"target_type\":\"line\",\"target_id\":\"2\",\"policy_type\":\"penalty\",\"severity\":\"medium\"}" \
  "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/admin/issues/iss_abc123def4567890/targets"

# 삭제 (id = target 행 id)
curl -s -X DELETE -H "X-Admin-Session: stub-session" \
  "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/admin/issues/iss_abc123def4567890/targets/1"
```

### v1/admin/shuttles/routes (목록 / 생성)

```bash
# 목록
curl -s -H "X-ADMIN-TOKEN: your-token" "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/admin/shuttles/routes"

# 생성
curl -s -X POST -H "Content-Type: application/json" -H "X-ADMIN-TOKEN: your-token" \
  -d "{\"issue_id\":1,\"route_name\":\"Shuttle A\"}" \
  "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/admin/shuttles/routes"
```

### v1/admin/shuttles/routes/{id}/stops (PUT — 정류장 순서)

```bash
curl -s -X PUT -H "Content-Type: application/json" -H "X-ADMIN-TOKEN: your-token" \
  -d "{\"stops\":[{\"stop_id\":\"S1\",\"stop_name\":\"A\"},{\"stop_id\":\"S2\",\"stop_name\":\"B\"}]}" \
  "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/admin/shuttles/routes/1/stops"
```

기대: 200. 2미만 정류장 또는 중복 stop_id 시 400.

### v1/routes/search (스코어링 v1)

```bash
curl -s -X POST -H "Content-Type: application/json" \
  -d "{\"sort\":\"best\",\"candidates\":[{\"total_min\":30,\"transfers\":1,\"walk_m\":200,\"segments\":[{\"duration_min\":20,\"issue_exposed\":true,\"issue_severity\":\"medium\"}]}]}" \
  "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/routes/search"
```

기대: 200, `data.routes` 각 항목에 `score`, `issue_impact` 포함, `sort` 반영.

### v1/guidance/start, v1/subscriptions (stub)

```bash
curl -s -X POST -H "Content-Type: application/json" -d "{}" \
  "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/guidance/start"
curl -s "http://localhost/gilime_mvp_01/public/api/index.php?path=v1/subscriptions"
```

기대: 201 / 200, stub 응답.

---

## 스코어링 검증 스크립트

```bash
php scripts/php/verify_scoring_model_v1.php
```

동일 입력 → 동일 출력 확인. Test Set A~D 정답표는 docs/SOT/Route_Scoring_Simulation_Model_v1.md 확정 후 비교.

---

## 체크리스트

- [ ] v0.8-03 migration 적용 후 v0.8-11 검증 쿼리 0건
- [ ] v1/ping 200
- [ ] v1/issues GET 200
- [ ] v1/admin/* 미토큰 시 403
- [ ] v1/admin/issues CRUD + activate/deactivate 200/201/400
- [ ] v1/admin/shuttles/routes + stops PUT + activate/deactivate
- [ ] v1/routes/search 응답에 score, issue_impact 포함
- [ ] verify_scoring_model_v1.php 실행 성공
