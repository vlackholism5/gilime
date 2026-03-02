# SoT 12 — API v1 MVP Spec (LOCKED)

## Purpose

Single source of truth for the **minimal API set** supporting GILIME MVP. No endpoint addition/removal without updating this doc and roadmap. All clients and servers MUST conform.

**Status:** LOCKED (FACT). Code MUST NOT introduce breaking changes to paths, methods, or response shapes below.

---

## Base

- **Prefix:** `/v1` (e.g. `/api/index.php?path=v1/...` or base path `/v1/...`)
- **Format:** JSON, UTF-8
- **Response wrapper:** `{ "ok": true|false, "data"?: {...}, "error"?: { "code", "message" }, "meta"?: { "trace_id", "server_time" } }`

---

## MVP Minimal Set (6 Endpoints)

| # | Method | Path | Description |
|---|--------|------|-------------|
| 1 | GET | `/v1/home/bootstrap` | Home 진입 시 한 번에 로드: 배너 + 이슈 TopN + (선택) 구독 요약 |
| 2 | GET | `/v1/issues` | 이슈 목록 (admin-editable, published) |
| 3 | GET | `/v1/issues/{issue_context_id}` | 이슈 상세 (issue_context_id: string, LOCKED) |
| 4 | GET | `/v1/places/autocomplete` | 장소/정류장 자동완성 (검색 오버레이용) |
| 5 | POST | `/v1/routes/search` | 경로 검색 (from/to → 후보 목록, 스코어·이슈 반영) |
| 6 | POST | `/v1/subscriptions` | 구독 생성 (target_type: line | route, target_id, device_id/user_id 정책은 14_CONTRACTS_LOCK) |

---

## 1. GET /v1/home/bootstrap

**Purpose:** 첫 화면 로딩 시 배너·이슈·구독 요약을 한 번에 가져와 지연 최소화.

**Request:** No body. Optional query: `limit` (issues limit, default 10, max 20).

**Response (200):**
```json
{
  "ok": true,
  "data": {
    "banners": [{ "id", "title", "url", "image_url", "priority", "start_at", "end_at" }],
    "issues": [{ "id", "event_type", "title", "body", "summary", "route_label", "published_at", "has_shuttle" }],
    "subscriptions_summary": { "count": 0, "items": [] }
  }
}
```
- `banners`: admin-editable 배너 목록 (빈 배열 허용).
- `issues`: published 이슈 TopN (스키마는 GET /v1/issues 항목과 호환).
- `subscriptions_summary`: 현재 사용자/디바이스 구독 수·요약 (MVP는 빈/스텁 가능).

---

## 2. GET /v1/issues

**Purpose:** 이슈 목록 (목록/필터용).

**Request:** Query: `limit` (default 10, max 20), `event_type` (optional filter).

**Response (200):**
```json
{
  "ok": true,
  "data": {
    "items": [
      {
        "id": 1,
        "event_type": "strike",
        "title": "...",
        "body": "...",
        "summary": "...",
        "route_label": "...",
        "scope_label": "...",
        "scope_type": "line",
        "severity": "info",
        "published_at": "...",
        "created_at": "...",
        "has_shuttle": false
      }
    ]
  }
}
```

---

## 3. GET /v1/issues/{issue_context_id}

**Purpose:** 이슈 상세 (이슈 패널·컨텍스트용).

**Request:** Path parameter **issue_context_id** (string, LOCKED). No integer issue id.

**Response (200):** 단일 이슈 객체 (위 items 한 건과 동일 스키마).  
**Response (404):** `ok: false`, `error: { "code": "NOT_FOUND", "message": "..." }`.

---

## 4. GET /v1/places/autocomplete

**Purpose:** 검색 오버레이에서 출발/도착 입력 시 장소·정류장 자동완성.

**Request:** Query: `q` (string, required), `limit` (optional, default 10).

**Response (200):**
```json
{
  "ok": true,
  "data": {
    "suggestions": [
      { "id": "...", "label": "...", "type": "station|place|...", "meta": {} }
    ]
  }
}
```

---

## 5. POST /v1/routes/search

**Purpose:** 출발/도착으로 경로 후보 검색. 스코어·이슈 영향 반영. RouteService 매칭 키는 **14_CONTRACTS_LOCK** 준수 (route_id, line_code, station_id 만 사용, from_station_cd/to_station_cd 비사용).

**Request (JSON body):**
```json
{
  "from": "정류장명 또는 ID",
  "to": "정류장명 또는 ID",
  "include_shuttle": true
}
```

**Response (200):**
```json
{
  "ok": true,
  "data": {
    "from_label": "...",
    "to_label": "...",
    "candidates": [
      {
        "route_id": "...",
        "line_code": "...",
        "station_id": "...",
        "segments": [...],
        "score": 12.5,
        "issue_impact": 1.2,
        "total_min": 35,
        "transfers": 1,
        "walk_m": 200
      }
    ]
  }
}
```
- 매칭 규칙: **LOCKED** — 14_CONTRACTS_LOCK의 RouteService Match Keys 절 참조.

---

## 6. POST /v1/subscriptions

**Purpose:** 구독 생성. target_type은 `line` 또는 `route` 만 지원 (14_CONTRACTS_LOCK 정책).

**Request (JSON body):**
```json
{
  "target_type": "line|route",
  "target_id": "문자열 식별자",
  "alert_type": "optional csv"
}
```
- MVP: device_id 로 식별 가능 (헤더/쿼리 등 구현 정의). MVP+/BETA: user_id 필수.

**Response (201):**
```json
{
  "ok": true,
  "data": { "id": "...", "status": "subscribed" }
}
```

---

## Error Responses (공통)

- **400:** `error: { "code": "VALIDATION_ERROR", "message": "..." }`
- **404:** `error: { "code": "NOT_FOUND", "message": "..." }`
- **500:** `error: { "code": "INTERNAL_ERROR", "message": "..." }` (상세 미노출)

---

## 연계 문서

- **14_CONTRACTS_LOCK.md** — RouteService 매칭 키, NON-SCOPE 필드, 구독 정책
- **13_ROADMAP_MVP_MVPP_BETA.md** — MVP / MVP+ / BETA 단계별 API·정책
- **11_API_V1_IMPL_PLAN.md** — 구현 계획·Admin API
