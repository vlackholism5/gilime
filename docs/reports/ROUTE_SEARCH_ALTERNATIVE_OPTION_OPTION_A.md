# Alternative transport option (Option A) — DX demo

**Implemented: Option A** — Policy-generated alternative candidate by tagging the **top-ranked surviving route** with `"대체수단"` when active policy is applied and at least one candidate was blocked. No new segment types; no shuttle table queries. Tags and `meta.debug.alternative_option_added` appear **only when demo mode is on** (`debug=1` or `X-Demo-Mode: 1`).

---

## 1) Option implemented

**Option A.** We do **not** insert a synthetic shuttle candidate (Option B). We annotate an existing candidate: when `policy_applied === true`, `candidates_blocked > 0`, and there is at least one remaining route, the first route in the sorted list (best after policy) gets `tags: ["대체수단"]`. Deterministic and no extra DB or segment types.

---

## 2) Diff patch

**File:** `docs/reports/route_search_alternative_option_option_a.patch`

Apply on top of RouteService that already has: string `issue_context_id`, active-only policy, demo mode (cache bypass + `meta.debug`).

```bash
git apply docs/reports/route_search_alternative_option_option_a.patch
```

---

## 3) Example response (with tags)

**Request:** POST `v1/routes/search` with `issue_context_id: "iss_demo_active"`, `debug=1`, and a candidates list where at least one candidate is blocked by the active issue’s policy.

**Response (relevant parts):**

```json
{
  "ok": true,
  "data": {
    "routes": [
      {
        "issue_context_id": "iss_demo_active",
        "total_min": 32,
        "transfers": 1,
        "walk_m": 300,
        "segments": [],
        "score": 42.5,
        "issue_impact": 0,
        "policy_penalty": 6,
        "policy_boost": 0,
        "tags": ["대체수단"]
      },
      {
        "issue_context_id": "iss_demo_active",
        "total_min": 35,
        "transfers": 0,
        "walk_m": 500,
        "segments": [],
        "score": 44.2,
        "issue_impact": 0,
        "policy_penalty": 0,
        "policy_boost": 0,
        "tags": []
      }
    ],
    "sort": "best"
  },
  "meta": {
    "trace_id": "...",
    "server_time": "2025-02-26T14:00:00+09:00",
    "policy_applied": true,
    "active_issue_context_id": "iss_demo_active",
    "debug": {
      "candidates_in": 4,
      "candidates_blocked": 1,
      "candidates_out": 3,
      "penalty_applied_count": 1,
      "boost_applied_count": 0,
      "active_issue_loaded": true,
      "active_issue_context_id": "iss_demo_active",
      "alternative_option_added": true
    }
  }
}
```

- First route has `tags: ["대체수단"]`; others have `tags: []` in demo mode.
- `meta.debug.alternative_option_added === true` when at least one candidate was blocked and at least one route remains (and demo mode is on).
- Without `debug=1` / `X-Demo-Mode: 1`, routes do **not** include a `tags` field (no product drift).

---

## 4) Demo script — what to say on stage (1 paragraph)

**무대에서 할 말 (요지):**  
“동일한 출발·도착으로 검색했을 때, **이슈가 꺼져 있으면** 기존처럼 후보들이 그대로 나오고, **이슈를 켜면** 정책에 따라 일부 경로는 제외(block)되고, 남은 경로 중 **가장 좋은 한 개를 ‘대체수단 추천’으로 태깅**해서 보여줍니다. 데모 모드로 호출하면 응답에 정책 적용 여부, 차단된 후보 수, 그리고 대체 옵션이 추가되었는지까지 메타로 확인할 수 있어서, 서버 로그 없이도 OFF/ON 비교와 대체수단 노출을 그대로 재현할 수 있습니다.”  
(Do not claim that a separate “shuttle” segment or new route type was inserted; the alternative is the top-ranked **existing** candidate after policy, tagged as 대체수단.)
