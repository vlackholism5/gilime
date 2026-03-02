# DX Demo Mode — v1/routes/search

**Purpose:** Reproducible OFF/ON comparison; policy evidence in response without server logs.

---

## 1) Unified diff patch

Apply the demo-mode–only patch (assumes active-only + string `issue_context_id` already applied):

- **File:** `docs/reports/route_search_demo_mode.patch`

```bash
git apply docs/reports/route_search_demo_mode.patch
```

---

## 2) Enabling demo mode

- **Query:** `debug=1` (e.g. `?path=v1/routes/search&debug=1`)
- **Header:** `X-Demo-Mode: 1`

When either is set:

- Cache is **bypassed** (no read, no write) so status/issue changes show immediately.
- Response includes **meta.debug** with policy counts (no extra DB queries).

---

## 3) Example response JSON — meta only

### OFF (no policy)

Request: same body **without** `issue_context_id`, with `debug=1` (query or header).

```json
{
  "meta": {
    "trace_id": "...",
    "server_time": "2025-02-26T12:00:00+09:00",
    "policy_applied": false,
    "active_issue_context_id": null,
    "debug": {
      "candidates_in": 4,
      "candidates_blocked": 0,
      "candidates_out": 4,
      "penalty_applied_count": 0,
      "boost_applied_count": 0,
      "active_issue_loaded": false,
      "active_issue_context_id": null
    }
  }
}
```

### ON (policy applied)

Request: body includes `issue_context_id: "iss_demo_active"` (issue exists and `status = 'active'`), with `debug=1`.

```json
{
  "meta": {
    "trace_id": "...",
    "server_time": "2025-02-26T12:00:00+09:00",
    "policy_applied": true,
    "active_issue_context_id": "iss_demo_active",
    "debug": {
      "candidates_in": 4,
      "candidates_blocked": 1,
      "candidates_out": 3,
      "penalty_applied_count": 2,
      "boost_applied_count": 0,
      "active_issue_loaded": true,
      "active_issue_context_id": "iss_demo_active"
    }
  }
}
```

---

## 4) Quick manual test steps (demo operator)

1. **Setup**
   - Ensure one issue has `issue_context_id = 'iss_demo_active'` and `status = 'active'`, with at least one `issue_targets` row (e.g. block or penalty on a route_id that appears in your test candidates).
   - Call POST `v1/routes/search` with a fixed body (same `from`, `to`, `mode`, `candidates`).

2. **OFF**
   - Omit `issue_context_id` from the body.
   - Add `debug=1` to the URL (e.g. `...?path=v1/routes/search&debug=1`) or send header `X-Demo-Mode: 1`.
   - Send the request.
   - **Check:** `meta.policy_applied === false`, `meta.debug.active_issue_loaded === false`, `meta.debug.candidates_blocked === 0`, `meta.debug.penalty_applied_count === 0`, `meta.debug.boost_applied_count === 0`, `meta.debug.candidates_in === meta.debug.candidates_out`.

3. **ON**
   - Add to body: `"issue_context_id": "iss_demo_active"`.
   - Keep `debug=1` (or `X-Demo-Mode: 1`).
   - Send the request again (no cache, so result is fresh).
   - **Check:** `meta.policy_applied === true`, `meta.debug.active_issue_loaded === true`, `meta.debug.active_issue_context_id === "iss_demo_active"`. If you have a blocked candidate: `meta.debug.candidates_blocked >= 1` and `meta.debug.candidates_out < meta.debug.candidates_in`. If you have penalty/boost targets: `penalty_applied_count` or `boost_applied_count` > 0.

4. **Immediate change**
   - With `debug=1`, run OFF then ON (or vice versa) in sequence.
   - **Check:** Second response reflects the new policy (different `candidates_out` / counts) without waiting for cache TTL and without reading server logs.

5. **Without debug**
   - Same OFF/ON bodies, but **omit** `debug=1` and `X-Demo-Mode`.
   - **Check:** Response has no `meta.debug`; cache may be used (e.g. `from_cache: true` on repeat same key).

---

## Curl examples (debug=1)

**OFF:**
```bash
curl -s -X POST "https://YOUR_HOST/api?path=v1/routes/search&debug=1" \
  -H "Content-Type: application/json" \
  -d '{"from":"A","to":"B","mode":"transit","candidates":[{"total_min":30,"transfers":0,"walk_m":200,"segments":[]},{"total_min":25,"transfers":1,"walk_m":400,"segments":[]}]}'
```

**ON:**
```bash
curl -s -X POST "https://YOUR_HOST/api?path=v1/routes/search&debug=1" \
  -H "Content-Type: application/json" \
  -d '{"from":"A","to":"B","mode":"transit","issue_context_id":"iss_demo_active","candidates":[{"total_min":30,"transfers":0,"walk_m":200,"segments":[]},{"total_min":25,"transfers":1,"walk_m":400,"segments":[]}]}'
```

**Using header instead of query:**
```bash
curl -s -X POST "https://YOUR_HOST/api?path=v1/routes/search" \
  -H "Content-Type: application/json" \
  -H "X-Demo-Mode: 1" \
  -d '{"from":"A","to":"B","mode":"transit","issue_context_id":"iss_demo_active","candidates":[...]}'
```
