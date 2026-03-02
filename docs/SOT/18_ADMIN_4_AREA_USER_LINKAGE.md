# SoT 18 — 관리자 4대 영역 ↔ 유저 페이지 연동

**기준:** SoT v0.8-10, G1-DATA CLOSE, DB 중심 승인·배포 구조  
**원칙:** 모든 자동화 결과는 **DB 적재 → 관리자 승인 → 배포 반영** 후 유저에 노출.

---

## 0) 고정 전제 (확인 결과)

| 항목 | 현재 서술 | 확인 결과 |
|------|-----------|------------|
| 셔틀 테이블/컬럼 | shuttle_route_stop (is_active=1) + source_doc_id, route_label, stop_order, stop_id | 스키마: source_doc_id, route_label, created_job_id, stop_order, stop_id, stop_name, raw_stop_name, is_active. route_finder_search에서 사용 컬럼 일치. |
| 정책 테이블/컬럼 | issue_targets (target_type=route) + policy_type block/penalty, severity | issue_targets: issue_id, target_type, target_id, policy_type(block/penalty/boost), severity(low,medium,high,critical). penalty는 분 단위 가산(severity→3/6/10/15). |
| 유저 공지 노출 | GET /v1/notices, user/notices.php → status=published | NoticeService·API: status=published, (starts_at/ends_at null = 상시). 기간 조건 일치. |
| home banners | app_banners 없으면 빈 배열 | banners.php: 테이블 없으면 `{ "ok": true, "items": [] }` 반환. 스키마 변경 없음. |

---

## CONTRACT: Admin → User Linkage (MUST)

1. User exposure uses only: `notices.status='published'`, `issues.status='active'`, `shuttle_route_stop.is_active=1`.
2. No user UI/UX changes; only backend candidate/ordering changes allowed.
3. Issue policy match keys are **exact string equality only** (LOCK: route=route_id, line=line_code, station=station_id).
4. For route policies: **block > penalty** precedence; **penalty accumulation** = sum of minutes across all active issues (fixed).
5. Shuttle candidate inclusion is **deterministic and direction-safe**: station key = `stop_id` (seoul_bus_stop_master), seq = `stop_order`; inclusion only when `from_seq < to_seq` on same (source_doc_id, route_label).
6. All new response fields are **additive**; existing response schema must remain backward-compatible.
7. If `app_banners` table missing, API returns `{ "ok": true, "items": [] }` (no schema change).
8. Admin status transitions are restricted by a **defined state machine** (draft → published, published → archived; define allowed edges in ops UI).
9. Any admin publish/activate action must be **auditable** (who/when/what).
10. **Fail-closed:** on query error in route search, omit new candidates (shuttle/policy) rather than breaking whole search response; return bus-only with 200.
11. When response has `_partial: true`, **`_partial_reason` MUST be present** (e.g. `route_search_failed`, `policy_load_failed`) for observability.

---

## STATE MACHINE (MUST ENFORCE IN CODE)

### notices.status
- **allowed:** draft → published, published → draft (unpublish), published → archived
- **forbidden:** archived → published, archived → draft, published → draft (only via explicit "unpublish" action)

### issues.status
- **allowed:** draft → approved, draft → archived, approved → active, approved → archived, active → archived
- **forbidden:** archived → active/approved/draft, active → draft, approved → draft

### shuttle candidates (shuttle_stop_candidate.status, review queue)
- **allowed:** pending → approved (promote), then shuttle_route_stop.is_active=1
- **forbidden:** archived → active/approved/pending, active → pending  
- *(실제 컬럼값은 코드 기준: pending, approved 등)*

### ingest / app_alert_events (published_at)
- **allowed:** draft (published_at IS NULL) → published (published_at SET), published → archived (별도 플래그 없으면 유저 노출만 기간으로 제어)
- **forbidden:** archived → published  
- *(동일 규칙: notices와 유사, content_hash로 중복 방지)*

**코드 반영:** `assertTransition()` in `app/inc/admin/state_transition.php`. notices(notice_ops.php), issues(IssueService), ingest_event(alert_ops.php)에서 호출.

**관리자 화면 vs API 구분:**
- **관리자 화면(notice_ops, alert_ops):** 금지 전이 시 **redirect + flash** (예: `transition_denied`). HTTP 200 리다이렉트.
- **API (IssueService transition):** 금지 전이 시 **HTTP 409** + JSON `{ "ok": false, "error": "invalid_transition", "meta": { "from", "to", "entity", "trace_id" } }`.

**409 재현 (curl):** 이슈 상태 전이 금지 시 409 반환.
```bash
# 예: archived 이슈에 activate 요청 → 409 (archived → active 금지)
curl -s -X POST "BASE_URL/api/index.php?path=v1/admin/issues/ISSUE_CONTEXT_ID/transition" \
  -H "Content-Type: application/json" -H "X-Admin-Session: SESSION" \
  -d '{"action":"activate"}' -w "\n%{http_code}\n"
# 기대: 409, body에 error=invalid_transition, meta.from=archived, meta.to=active
```

---

## 1. 공공데이터 수집·갱신 관리자

| 관리자 기능     | DB/테이블 예시        | 유저 노출 |
|----------------|------------------------|-----------|
| 수동 업로드/스케줄/스키마 검증/diff/승인·배포 | ingest_jobs, raw_import_logs, data_version | 정류장·노선 마스터(seoul_bus_stop_master 등) 반영 후, 유저 **경로 검색·자동완성**에서 사용 |

- 유저 페이지: 홈 지도, 경로 검색, 장소 자동완성  
- 연동 방식: 운영 DB(승인된 버전)를 그대로 조회. versioning 테이블 도입 시 “현재 버전”만 조회.

---

## 2. 이슈·임시셔틀 PDF 파싱 관리자

| 관리자 기능     | DB/테이블           | 유저 노출 |
|----------------|---------------------|-----------|
| PDF 업로드/OCR/정류장 검수/노선 매핑/배포 | shuttle_source_doc, shuttle_stop_candidate, shuttle_route_stop (promote) | **경로 검색** 시 `include_shuttle` 시 승인된 임시 셔틀 포함 |

- 유저 페이지: **경로 검색** (route/search.php, 홈·길찾기)  
- 연동: `route_finder_search()`에서 `shuttle_route_stop` (is_active=1) 조회해 후보에 포함. `route_type=shuttle_approved`, source_doc_id, route_label 반환.

---

## 3. 뉴스·이슈 크롤링 관리자

| 관리자 기능     | DB/테이블     | 유저 노출 |
|----------------|---------------|-----------|
| 키워드 설정/수동 편집/노출 우선순위 | notices (draft → published) | **공지/이벤트** 페이지·API v1/notices |

- 유저 페이지: **공지/이벤트** (user/notices.php), API **GET /v1/notices**  
- 연동: `notices` 테이블 `status=published` 및 기간 조건으로만 조회.  
- 관리자: **notice_ops.php** — 목록/편집/발행·초안·보관 전환.

---

## 4. 이슈–경로 정책 매칭 관리자 (Route Policy Admin)

| 관리자 기능     | DB/테이블     | 유저 노출 |
|----------------|---------------|-----------|
| 타겟 추가/영향도 설정/전이 관리 | issue_targets, issues (status), notices.status | **경로 검색** 시 active 이슈의 block/penalty 반영 |

- 유저 페이지: **경로 검색** (route/search.php)  
- 연동: `issues.status='active'`인 이슈의 `issue_targets` (target_type=route) 로드 → 버스 route_id에 대해 block 제외, penalty 반영 후 est_min 기준 정렬.  
- LOCK: route=route_id, line=line_code, station=station_id, exact string equality only.

---

## 유저 페이지별 데이터 소스 요약

| 유저 페이지/API        | 데이터 소스 (승인 후만) |
|------------------------|-------------------------|
| 홈 이슈 스트립/목록    | app_alert_events (published_at IS NOT NULL), GET /api/home/issues.php |
| 홈 배너                | app_banners (있을 경우 is_active·기간 조건), GET /api/home/banners.php |
| 공지/이벤트            | notices (status=published, 기간), user/notices.php, GET /v1/notices |
| 이슈 목록/상세 (API)   | issues (status=active), GET /v1/issues, GET /v1/issues/{id} |
| 경로 검색              | seoul_bus_route_stop_master, shuttle_temp_route_stop, **shuttle_route_stop**(승인 셔틀), **issue_targets**(정책), POST /api/route/search.php |

---

## 관리자 4대 영역 진입점

| 영역       | 관리자 화면/API |
|------------|------------------|
| 공공데이터 | (구현 시 ingest/version UI) |
| PDF 셔틀   | upload_pdf.php → doc.php → route_review.php → promote.php |
| 뉴스/공지  | **notice_ops.php** (목록·편집·발행·보관) |
| 정책 매칭  | issue_ops.php, v1/admin/issues (targets·transition) |

---

## 고정 규칙 (운영 계약)

### 정책 합성 (이슈–경로)

| 항목 | 규칙 |
|------|------|
| 다중 이슈 동시 적용 | **block 우선** — 1건이라도 block이면 해당 route 제외; 그 외 **penalty 누적(합)** |
| penalty 기준 | **minutes 가산** (severity → low 3, medium 6, high 10, critical 15분) |
| 정렬 | **est_min** 1차 오름차순 (환승수 등 2차는 미적용) |

### 셔틀 후보 포함 조건

- **Station key:** `stop_id` (seoul_bus_stop_master와 동일 ID; shuttle_route_stop.stop_id).
- **Seq:** `shuttle_route_stop.stop_order`; 동일 (source_doc_id, route_label) 내에서만 비교.
- **방향:** `from_seq < to_seq`일 때만 후보 포함 (같은 노선·같은 방향).
- **루프 노선:** 현재는 단순 seq 비교만 사용; 방향성 반영은 동일 route_label 내 stop_order 순서로 결정.

**MVP 제약 (현재 미고려, 향후 이슈):**

| 상황 | 현재 처리 |
|------|-----------|
| 순환 노선 | 미고려 (stop_order 단조 증가만 가정) |
| 역방향 필요 | 미고려 (from_seq < to_seq만 지원) |
| 동일 stop_id 다른 route | route_label 기준 분리 (source_doc_id + route_label으로 구분) |

### 공지 노출 기간

- **starts_at / ends_at:** API·유저 조회 시 `(starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR NOW() <= ends_at)`.
- **null 해석:** starts_at null = 시작 제한 없음, ends_at null = 종료 제한 없음 → **상시 노출**로 간주.

### 관리자 상태 전이 (공지 예시)

- 허용 전이: draft → published, published → archived. (archived → published는 구현 시 정의.)
- 발행 시 필수: 제목, 본문(또는 body_md/body), 노출 기간 검증 권고.

---

## 검증 체크리스트 (실제 스키마 기준)

### 3-1. 데이터 상태 검증 SQL

**(A) 공지 발행 노출**

```sql
SELECT id, category, status, starts_at, ends_at, title
FROM notices
WHERE status IN ('draft','published','archived')
ORDER BY updated_at DESC
LIMIT 50;
```

**(B) active 이슈만 /v1/issues 노출**

```sql
SELECT id, status, title, updated_at
FROM issues
ORDER BY updated_at DESC
LIMIT 50;
```

**(C) 정책 타겟 유효성 (LOCK: target_type = route/line/station만)**

```sql
SELECT issue_id, target_type, target_id, policy_type, severity
FROM issue_targets
WHERE target_type NOT IN ('route','line','station');
-- 0건이어야 함.
```

**(D) 셔틀 promote(is_active=1) 정합성**

```sql
SELECT source_doc_id, route_label, COUNT(*) AS stops, MIN(stop_order) AS min_seq, MAX(stop_order) AS max_seq
FROM shuttle_route_stop
WHERE is_active = 1
GROUP BY source_doc_id, route_label
ORDER BY stops DESC;
```

### 3-2. API 동작 검증 (curl)

BASE_URL은 환경에 맞게 교체 (예: `http://localhost/gilime_mvp_01/public`).

**(A) notices (유저)**

```bash
curl -s "BASE_URL/api/index.php?path=v1/notices" | jq .
```

**(B) issues (active만)**

```bash
curl -s "BASE_URL/api/index.php?path=v1/issues" | jq .
```

**(C) route search (셔틀/정책 반영)**

- 케이스1: 셔틀 정류장 2개가 같은 (source_doc_id, route_label)에 있는 from/to로 요청.
- 케이스2: issue_targets에서 block/penalty 설정한 route_id로 from/to 요청.

```bash
curl -s -X POST "BASE_URL/api/route/search.php" \
  -H "Content-Type: application/json" \
  -d '{"from":"<FROM_STATION_ID_OR_NAME>","to":"<TO_STATION_ID_OR_NAME>","include_shuttle":1}' | jq .
```

검증 포인트: `route_type=shuttle_approved` 후보 포함 여부, block 대상 제외, penalty 적용 시 est_min 가산 및 정렬 변화.

---

## 운영 리스크: Idempotency · 상태 전이 · 인덱스

### Idempotency (운영 전 점검)

| 작업 | 확인 포인트 |
|------|-------------|
| 동일 정책 재적용 | issue_targets는 (issue_id, target_type, target_id, policy_type) UNIQUE → 동일 행 재INSERT 시 중복 오류. 동일 설정 재저장 시 업데이트/무시 정책 명시 필요. |
| 동일 PDF 재업로드 | shuttle_source_doc 신규 행 생성; promote 시 shuttle_route_stop 추가. 동일 문서 재업로드는 별도 doc_id로 누적 가능. 중복 배포 방지는 “동일 source_doc_id + route_label 재promote” 정책으로 제어. |
| 동일 ingest 스텁 반복 | app_alert_events.content_hash UNIQUE → 동일 content_hash 재적재 시 INSERT 실패 또는 ON DUPLICATE KEY 처리. 스텁은 hash 고정이면 1회만 성공. |

### 상태 전이 강제 (코드 레벨)

- **공지 (notice_ops.php):** draft → published만 허용(발행 버튼), published → draft(초안 전환), published → archived(보관). **archived → published 차단** (발행 버튼 비활성/거부).
- **이슈 (IssueService, ADMIN_ISSUE_TRANSITIONS):** draft→approved|archived, approved→active|archived, active→archived, archived→[] . **active → draft 차단** 이미 적용됨.

### 인덱스 (운영 필수)

다음 인덱스가 존재하는지 배포 전 확인. 없으면 데이터 증가 시 경로 검색·정책·공지 조회 성능 저하.

- `shuttle_route_stop`: (source_doc_id, route_label, is_active), (stop_id, is_active) 또는 (route_label, stop_id, is_active) 등 경로 검색 조건에 맞는 복합 인덱스.
- `issue_targets`: (target_type, target_id), (issue_id).
- `issues`: (status).
- `notices`: (status), (status, starts_at, ends_at) 또는 idx_notices_visibility.

실제 인덱스 목록은 `sql/validate/v0.9-03_index_check.sql` 로 점검.
