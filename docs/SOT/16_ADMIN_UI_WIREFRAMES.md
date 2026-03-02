# SoT 16 — Admin UI Wireframes (LOCKED)

## Decision checklist (LOCKED)

| Id | Decision | Result |
|----|----------|--------|
| D1 | issue_context_id is STRING-only across all APIs (User + Admin) | **YES** |
| D2 | Allowed transitions LOCKED: draft→approved, approved→active, active→archived, draft→archived, approved→archived; NOT allowed: active→approved, archived→active | **YES** |
| D3 | Pending = draft | **YES** |
| D4 | Shuttle status model: uploaded → parsed → approved (no "reviewed") | **YES** |

---

## Purpose

Single source of truth for **Admin UI** information architecture, screens, layout blocks, primary actions, and data/state (MVP+ → BETA). Application code is not changed by this document alone.

**Status:** LOCKED (FACT).

---

## 1. Admin IA (Information Architecture)

| Screen | MVP+ | BETA | Note |
|--------|------|------|------|
| **Dashboard** | ✓ | ✓ | Summary KPIs, recent changes, optional error summary |
| **Issues** | ✓ | ✓ | List, filter, create, edit, state transitions |
| **Issue Targets** | ✓ | ✓ | Per-issue targets (route/line/station only) |
| **Shuttle (uploads)** | Optional | ✓ Required | PDF upload → parse → result → approve |
| **Audit** | Optional | ✓ | Read-only audit log |
| **Subscriptions stats** | — | ✓ | Read-only stats (target_type, count, trend) |

---

## 2. Dashboard

### 2.1 Layout (wireframe text)

```
┌─────────────────────────────────────────────────────────┐
│ [Admin] Header / Nav (Dashboard | Issues | Shuttle | Audit)  │
├─────────────────────────────────────────────────────────┤
│ KPI summary                                              │
│   Active issues: N   Pending: N (draft)   (BETA: error rate) │
├─────────────────────────────────────────────────────────┤
│ Recent changes (list)                                    │
│   (timestamp) (admin) (action) (target_type) (target_id)│
├─────────────────────────────────────────────────────────┤
│ (BETA) Recent API errors (path, count, last trace_id)    │
└─────────────────────────────────────────────────────────┘
```

### 2.2 Primary actions

- Navigate to Issues, Shuttle, Audit (and Subscriptions stats in BETA).
- No primary create/edit on Dashboard.

### 2.3 Required data fields

- Active issues count (status = active).
- **Pending count (LOCKED):** count of issues with status = **draft**.
- BETA: API error summary (window, aggregation 확인 필요).
- Recent changes: admin_id, action, target_type, target_id, timestamp.

### 2.4 State transitions

- None (read-only). Navigation only.

### 2.5 MVP+ vs BETA

- **MVP+:** KPI + recent changes. Error summary block optional or hidden.
- **BETA:** Error summary visible; audit link and subscriptions stats link available.

---

## 3. Issues

### 3.1 Layout (wireframe text)

```
┌─────────────────────────────────────────────────────────┐
│ [Admin] Issues                                           │
├─────────────────────────────────────────────────────────┤
│ Filters: [status ▼] [q: search] [limit]  [Apply]        │
├─────────────────────────────────────────────────────────┤
│ Table: issue_context_id | title | status | valid_to | updated_at | [Edit] [Targets] [Transition] │
├─────────────────────────────────────────────────────────┤
│ [Create issue]                                           │
└─────────────────────────────────────────────────────────┘
```

- **Detail/Edit panel (inline or side):** title, body, severity, event_type, valid_from, valid_to, status. Buttons: Save (PUT), Transition (approve | activate | archive). Link to Issue Targets.

### 3.2 Primary actions

- Create issue (POST /admin/issues) → draft.
- Edit issue (PUT /admin/issues/{issue_context_id}); issue_context_id is string.
- Open Issue Targets for issue (navigate to Targets screen with issue_context_id string).
- Transition (POST .../transition with action approve | activate | archive).

### 3.3 Required data fields

- List: **issue_context_id (string)**, title, status, valid_to, updated_at (확인 필요: exact field set).
- Create: title, body (optional?), severity, event_type (확인 필요).
- Edit: same as create + status display; valid_from, valid_to optional (확인 필요).

### 3.4 State transitions (LOCKED)

- **Allowed:** draft → approved; draft → archived; approved → active; approved → archived; active → archived.
- **Forbidden:** active → approved; archived → active.

### 3.5 MVP+ vs BETA

- **MVP+:** List, create, edit, transition. Filters may be minimal.
- **BETA:** Full filters; valid_from/valid_to and visibility rules enforced.

---

## 4. Issue Targets

### 4.1 Layout (wireframe text)

```
┌─────────────────────────────────────────────────────────┐
│ [Admin] Issue Targets — issue_context_id: {id}           │
├─────────────────────────────────────────────────────────┤
│ [Add target]  (optional) [Import] [Export]              │
├─────────────────────────────────────────────────────────┤
│ Add: [target_type ▼ route|line|station] [target_id] [policy_type ▼] [severity] [Add] │
├─────────────────────────────────────────────────────────┤
│ Table: id | target_type | target_id | policy_type | severity | [Delete] │
├─────────────────────────────────────────────────────────┤
│ Validation: Invalid target_type count: 0  Duplicate target_id: none │
└─────────────────────────────────────────────────────────┘
```

### 4.2 Primary actions

- Add single target (POST .../targets): target_type (route|line|station), target_id (string), policy_type, severity.
- Delete target (DELETE .../targets/{id}).
- Optional: Import (POST .../targets/import). Export (확인 필요: endpoint or client-side).

### 4.3 Required data fields

- target_type: route | line | station only (validation enforced).
- target_id: non-empty string.
- policy_type: block | penalty | boost (확인 필요: from issue_targets schema).
- severity: string (e.g. low, medium, high, critical).

### 4.4 State transitions

- None for targets themselves. Issue state is on Issues screen. Saving a new target does not change issue state.

### 4.5 MVP+ vs BETA

- Same. LOCK applies in both phases (target_type only route|line|station; exact string target_id).

---

## 5. Shuttle (uploads)

### 5.1 Layout (wireframe text)

```
┌─────────────────────────────────────────────────────────┐
│ [Admin] Shuttle uploads                                  │
├─────────────────────────────────────────────────────────┤
│ Upload: [file] [issue_context_id ▼] [Upload]             │
├─────────────────────────────────────────────────────────┤
│ List: upload_id | issue_context_id (string) | status (uploaded|parsed|approved) | created_at | [Open] │
├─────────────────────────────────────────────────────────┤
│ (Detail) Parse result table: stop_name, matched_station_id, override | [Approve] [Re-parse] │
└─────────────────────────────────────────────────────────┘
```

### 5.2 Primary actions

- Upload file (POST .../shuttle/uploads) with issue_context_id.
- Trigger parse (POST .../uploads/{id}/parse).
- View result (GET .../uploads/{id}/result).
- Approve (POST .../uploads/{id}/approve) → creates/updates shuttle_routes and shuttle_stops.

### 5.3 Required data fields

- Upload: issue_context_id, file (PDF). (확인 필요: multipart field names.)
- Result: stop list (stop_name, matched_station_id, confidence?, override?) (확인 필요).
- Approve: no extra body; server uses current result state.

### 5.4 State transitions (LOCKED)

- **uploaded** → **parsed** (after parse job).
- **parsed** → **approved** (approve action). No "reviewed" state.

### 5.5 MVP+ vs BETA

- **MVP+:** Optional; some environments may hide or limit Shuttle.
- **BETA:** Required for 운영; full flow visible and used.

---

## 6. Audit

### 6.1 Layout (wireframe text)

```
┌─────────────────────────────────────────────────────────┐
│ [Admin] Audit log                                        │
├─────────────────────────────────────────────────────────┤
│ Filters: [admin_id] [action] [target_type] [from] [to] [limit] [Apply] │
├─────────────────────────────────────────────────────────┤
│ Table: timestamp | admin | action | target_type | target_id | diff_summary? │
└─────────────────────────────────────────────────────────┘
```

### 6.2 Primary actions

- Filter and load (GET /admin/audit?...).
- Read-only; no create/edit/delete.

### 6.3 Required data fields

- timestamp, admin_id (or display name; 확인 필요), action, target_type, target_id. Optional: diff_summary or payload (확인 필요).

### 6.4 State transitions

- None (read-only).

### 6.5 MVP+ vs BETA

- **MVP+:** Optional or minimal (e.g. recent N only).
- **BETA:** Full audit screen with filters; retention and schema 확인 필요.

---

## 7. Subscriptions stats (BETA only)

### 7.1 Layout (wireframe text)

```
┌─────────────────────────────────────────────────────────┐
│ [Admin] Subscriptions stats                             │
├─────────────────────────────────────────────────────────┤
│ Summary: Line top N | Route top N (subscriber count)     │
├─────────────────────────────────────────────────────────┤
│ Table: target_type | target_id | subscribers | trend(7d?) │
└─────────────────────────────────────────────────────────┘
```

### 7.2 Primary actions

- View only. No create/edit/delete.

### 7.3 Required data fields

- target_type (line|route), target_id, subscribers count. Optional: trend (확인 필요: definition and source).

### 7.4 State transitions

- None.

### 7.5 MVP+ vs BETA

- **BETA only.** Not shown in MVP+.

---

## 8. Cross-cutting

- **Auth:** Every Admin screen assumes authenticated admin; otherwise redirect to login or 401 (확인 필요: login URL and flow).
- **trace_id:** All API calls use the same envelope as 15_ADMIN_API_MIN_SPEC; errors and success include trace_id for support.
- **Navigation:** Dashboard is the default landing; nav entries for Issues, Targets (per-issue), Shuttle, Audit, and (BETA) Subscriptions stats.

---

## 9. 연계 문서

- **15_ADMIN_API_MIN_SPEC.md** — Admin API endpoints and LOCK
- **13_ROADMAP_MVP_MVPP_BETA.md** — Phase scope
- **14_CONTRACTS_LOCK.md** — issue_targets LOCK, NON-SCOPE
- **Gilime_Admin_ERD_MVP_v1.md**, **Gilime_Admin_Wireframe_MVP_v2.md** — ERD and legacy wireframe
