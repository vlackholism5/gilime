# v1/routes/search — Policy Active-Only + issue_context_id String Verification

**Change:** RouteService accepts `issue_context_id` as string (`iss_xxx`) and applies policy **only** when `issues.status = 'active'`.  
**Files modified:** `app/inc/api/v1/RouteService.php`

---

## Curl examples

Base URL: replace with your API entry (e.g. `https://localhost/gilime_mvp_01/public/api/index.php?path=v1/routes/search` or your front controller).

### OFF — omit issue_context_id

Policy is not applied; `meta.policy_applied` should be `false`, `meta.active_issue_context_id` should be `null`.

```bash
curl -s -X POST "https://YOUR_HOST/path/to/api?path=v1/routes/search" \
  -H "Content-Type: application/json" \
  -d '{
    "from": "A",
    "to": "B",
    "mode": "transit",
    "candidates": [
      {"total_min": 30, "transfers": 0, "walk_m": 200, "segments": []},
      {"total_min": 25, "transfers": 1, "walk_m": 400, "segments": []}
    ]
  }'
```

**Expect in response:**  
`"meta": { "policy_applied": false, "active_issue_context_id": null, ... }`  
Each route: `"policy_penalty": 0`, `"policy_boost": 0`, `"issue_context_id": null`.

---

### ON — include issue_context_id (active issue)

Use an `issue_context_id` that exists and has `status = 'active'` (e.g. created via Admin and transitioned to active).

```bash
curl -s -X POST "https://YOUR_HOST/path/to/api?path=v1/routes/search" \
  -H "Content-Type: application/json" \
  -d '{
    "from": "A",
    "to": "B",
    "mode": "transit",
    "issue_context_id": "iss_demo_active",
    "candidates": [
      {"total_min": 30, "transfers": 0, "walk_m": 200, "segments": [], "route_id": "R1", "line_code": "L1"},
      {"total_min": 25, "transfers": 1, "walk_m": 400, "segments": [], "route_id": "R2"}
    ]
  }'
```

**Expect when issue exists and is active:**  
`"meta": { "policy_applied": true, "active_issue_context_id": "iss_demo_active", ... }`  
Routes matching issue_targets may have non-zero `policy_penalty` / `policy_boost` or be excluded (blocked).

---

### ON — issue_context_id provided but not active (draft/archived)

Policy must NOT apply; same as OFF.

```bash
curl -s -X POST "https://YOUR_HOST/path/to/api?path=v1/routes/search" \
  -H "Content-Type: application/json" \
  -d '{
    "from": "A",
    "to": "B",
    "mode": "transit",
    "issue_context_id": "iss_draft_or_archived",
    "candidates": [{"total_min": 30, "transfers": 0, "walk_m": 0, "segments": []}]
  }'
```

**Expect:**  
`"meta": { "policy_applied": false, "active_issue_context_id": null, ... }`  
(No policy applied because issue is not active.)

---

## Verification checklist

- [ ] **OFF:** Request without `issue_context_id` (or empty string) returns `meta.policy_applied === false` and `meta.active_issue_context_id === null`. All routes have `policy_penalty === 0` and `policy_boost === 0`.
- [ ] **ON (active):** Request with `issue_context_id: "iss_xxx"` for an issue with `status = 'active'` returns `meta.policy_applied === true` and `meta.active_issue_context_id === "iss_xxx"`. At least one route shows non-zero `policy_penalty` or `policy_boost` if issue_targets match, or a route is excluded when blocked.
- [ ] **ON (not active):** Same `issue_context_id` for draft/approved/archived issue returns `meta.policy_applied === false` and `meta.active_issue_context_id === null` (policy not applied).
- [ ] **Cache:** Same request (same from/to/mode/issue_context_id) served from cache preserves `meta.policy_applied` and `meta.active_issue_context_id` in response.
- [ ] **Exact match unchanged:** No LIKE/normalize in policy load; `route_load_issue_policy_set` still uses `WHERE issue_id = ?`; candidate keys matched by exact string (in_array/isset). No new LIKE introduced.

---

## CLI snippet (PHP one-liner)

Ensure DB has an active issue (e.g. `issue_context_id = 'iss_demo_active'`, `status = 'active'`) and issue_targets for it. Then from repo root:

```bash
php -r "
require 'app/inc/config/config.php';
require 'app/inc/auth/db.php';
require 'app/inc/api/v1/RouteService.php';
\$ctx = 'iss_demo_active';
\$row = route_resolve_active_issue_by_context_id(\$ctx);
var_dump(\$row);
# Expect: array with id, issue_context_id, status='active' when issue exists and is active; null otherwise.
"
```
