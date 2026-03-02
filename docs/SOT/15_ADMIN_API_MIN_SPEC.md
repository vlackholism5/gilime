# SoT 15 — Admin API Minimal Spec (LOCKED)

## Decision checklist (LOCKED)

| Id | Decision | Result |
|----|----------|--------|
| D1 | issue_context_id is STRING-only across all APIs (User + Admin) | **YES** |
| D2 | Allowed transitions LOCKED: draft→approved, approved→active, active→archived, draft→archived, approved→archived; NOT allowed: active→approved, archived→active | **YES** |
| D3 | Pending = draft | **YES** |
| D4 | Shuttle status model: uploaded → parsed → approved (no "reviewed") | **YES** |

---

## Purpose

Single source of truth for **Admin API** scope, auth, and minimal endpoints (MVP+ → BETA). No endpoint addition/removal without updating this doc and 13_ROADMAP. Application code is not changed by this document alone.

**Status:** LOCKED (FACT).

---

## 1. Scope and non-goals

### 1.1 In scope (Admin API)

| Phase | In scope |
|-------|----------|
| **MVP+** | Issues CRUD, issue state transitions (draft → approved → active → archived), Issue Targets CRUD (LOCKED types only). Optional: Shuttle upload/parse/approve. |
| **BETA** | All of MVP+; Shuttle upload/parse/approve required for 운영; Audit read; Subscriptions stats (read-only). |

### 1.2 Non-goals (Admin API)

- User-facing API changes (those remain in 12_API_V1_MVP_SPEC).
- Public access to Admin endpoints (Admin requires auth).
- AI auto-decision on approve/archive (확인 필요: 자동 승인 정책 여부).
- Real-time push to clients when issue state changes (확인 필요).

---

## 2. Auth model

- **Assumption:** Admin requests are identified by an **admin session** (e.g. admin_id or session token).  
- **확인 필요:** Exact mechanism (admin_id in session vs X-ADMIN-TOKEN vs cookie) is implementation-defined; this spec keeps the **interface** stable (all Admin endpoints require auth; 401/403 on missing or invalid auth).
- **Response:** Unauthorized → 401; Forbidden → 403. Both responses MUST include `trace_id` in envelope (see below).

---

## 3. Response envelope

All Admin API responses (success and error) MUST include:

- **Success:** `{ "ok": true, "data": { ... }, "meta": { "trace_id": "...", "server_time": "..." } }`
- **Error:** `{ "ok": false, "error": { "code": "...", "message": "..." }, "meta": { "trace_id": "...", "server_time": "..." } }`

Same structure as User API (12_API_V1_MVP_SPEC). trace_id is required for observability and log correlation.

---

## 4. Minimal endpoints

Base path for Admin is **`/admin`** (e.g. `/api/index.php?path=v1/admin/...` or prefix as implemented). Paths below are relative to that base.

---

### 4.1 Issues

| Method | Path | Description |
|--------|------|-------------|
| GET | `/admin/issues` | List issues. Query: `status`, `q`, `limit`. |
| GET | `/admin/issues/{issue_context_id}` | Single issue by id. **issue_context_id: string (LOCKED).** |
| POST | `/admin/issues` | Create issue (draft). Body: title, body, severity, event_type, etc. (필드 상세 확인 필요) |
| PUT | `/admin/issues/{issue_context_id}` | Update issue (draft or approved only; active/archived are read-only for content edits). |
| POST | `/admin/issues/{issue_context_id}/transition` | State transition. Body: `{ "action": "approve" \| "activate" \| "archive" }`. |

- **State model:** draft → approved → active → archived (13_ROADMAP, ERD).
- **Allowed transitions (LOCKED):** draft → approved; draft → archived; approved → active; approved → archived; active → archived.
- **Forbidden transitions (LOCKED):** active → approved; archived → active. Any other transition returns 400.
- Required fields for create/update: 확인 필요 (title required; others implementation-defined).

---

### 4.2 Issue Targets (LOCKED)

Issue targets drive RouteService matching. **Hard LOCK:** target_type only **route | line | station**; target_id **exact string equality** only. **NON-SCOPE:** segments.from_station_cd, segments.to_station_cd MUST NOT be used (14_CONTRACTS_LOCK).

| Method | Path | Description |
|--------|------|-------------|
| GET | `/admin/issues/{issue_context_id}/targets` | List targets for the issue. Response: array of { id, target_type, target_id, policy_type, severity, ... }. |
| POST | `/admin/issues/{issue_context_id}/targets` | Add one target. Body: `{ "target_type": "route" \| "line" \| "station", "target_id": "string", "policy_type": "block" \| "penalty" \| "boost", "severity": "..." }`. Validation: reject target_type not in (route, line, station). |
| DELETE | `/admin/issues/{issue_context_id}/targets/{id}` | Remove target by row id. |
| POST | `/admin/issues/{issue_context_id}/targets/import` | **(Optional)** Bulk import (e.g. CSV paste). Format and validation 확인 필요. |

- **Validation:** Server MUST reject any target_type other than route, line, station. target_id must be non-empty string. No use of from_station_cd/to_station_cd in matching or storage.

---

### 4.3 Shuttle upload (MVP+ optional, BETA required)

| Method | Path | Description |
|--------|------|-------------|
| POST | `/admin/shuttle/uploads` | Upload PDF + bind to issue. Body: multipart or JSON with issue_context_id (string) + file reference. (확인 필요: exact body) |
| POST | `/admin/shuttle/uploads/{upload_id}/parse` | Trigger parse job for uploaded file. |
| GET | `/admin/shuttle/uploads/{upload_id}/result` | Get parse result (stops, match status, etc.). |
| POST | `/admin/shuttle/uploads/{upload_id}/approve` | Approve parsed result → create/update shuttle_routes and shuttle_stops. |

- **Status flow (LOCKED):** uploaded → parsed → approved. No "reviewed" state.
- Storage of uploaded file, parse result storage, idempotency of approve: 확인 필요.

---

### 4.4 Audit

| Method | Path | Description |
|--------|------|-------------|
| GET | `/admin/audit` | List audit log entries. Query: filters (admin_id, action, target_type, from, to, limit). Response: array of { timestamp, admin_id, action, target_type, target_id, diff_summary?, ... }. |

- **확인 필요:** Schema of audit log table, which actions are logged, retention.

---

## 5. Error codes (common)

- **400** — VALIDATION_ERROR (e.g. invalid target_type, missing required field).
- **401** — UNAUTHORIZED (no or invalid auth).
- **403** — FORBIDDEN (auth present but not allowed for this action).
- **404** — NOT_FOUND (issue, target, or upload not found).
- **500** — INTERNAL_ERROR (with trace_id; no internal detail exposed).

---

## 6. LOCK summary

- **issue identifier:** All Admin (and User) APIs use **issue_context_id as string (LOCKED)**. No integer issue id in API paths or body.
- **issue_targets:** target_type only **route | line | station**. target_id **exact string equality** only. NON-SCOPE: **from_station_cd, to_station_cd** MUST NOT be used in matching or Admin target logic.
- **Pending:** In filters and KPIs, **pending = draft** (LOCKED).
- **Envelope:** trace_id in every response (success and error).
- **Auth:** Admin endpoints require auth; exact scheme is 구현/확인 필요.

---

## 7. 연계 문서

- **12_API_V1_MVP_SPEC.md** — User API envelope and endpoints
- **13_ROADMAP_MVP_MVPP_BETA.md** — MVP+ / BETA phase scope
- **14_CONTRACTS_LOCK.md** — RouteService match keys, NON-SCOPE
- **OPS_CACHE_POLICY.md** — Cache keys (ROUTE; issue_version invalidation future)
- **Gilime_Admin_ERD_MVP_v1.md**, **Gilime_Admin_Wireframe_MVP_v2.md** — ERD and wireframes
