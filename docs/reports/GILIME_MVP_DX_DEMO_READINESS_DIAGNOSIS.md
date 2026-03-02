# GILIME MVP — DX 발표 기준 구현 상태 진단

**목적:** DX 발표용 실증 데모 준비  
**기준일:** 2025-02-26  
**Repo:** gilime_mvp_01  

---

## TASK 1 — 코드 분석 요약

### 1. 정책 개입 위치 (파일/라인)

| 위치 | 파일 | 라인 | 설명 |
|------|------|------|------|
| **정책 로드** | `app/inc/api/v1/RouteService.php` | 76–109 | `route_load_issue_policy_set(int $issue_id)` — issue_targets에서 target_type/target_id/policy_type/severity 조회 |
| **정책 적용** | `app/inc/api/v1/RouteService.php` | 141–164 | `route_apply_policy_to_candidate()` — blocked/penalty/boost 적용 |
| **디스패치 내 개입** | `app/inc/api/v1/RouteService.php` | 237–256 | `$policySet = ... route_load_issue_policy_set($issue_context_id)` 후 각 candidate에 `route_apply_policy_to_candidate()` 호출, blocked 시 `continue`, penalty/boost 반영 후 score 계산 |
| **멀티모달** | `app/inc/route/multimodal_route_builder.php` | 127–132 | 셔틀 분기만 존재, **정책 로드/적용 없음** (stub) |
| **레거시 경로 검색** | `public/api/route/search.php` | 18–54, 116–121, 136–144 | `route_search_load_policy()`로 **active 이슈만** 로드 후 block/penalty 적용 (별도 진입점, API v1 아님) |

**요약:** Policy Engine 개입은 **RouteService.php**의 **candidates 기반 POST /v1/routes/search** 경로에만 존재. 멀티모달(from/to lat,lng) 경로에는 정책 로드/적용이 없음.

---

### 2. 매칭 방식 (exact / LIKE 여부)

| 구분 | 위치 | 방식 | 비고 |
|------|------|------|------|
| **issue_targets 조회** | RouteService.php 84–90 | **exact** `WHERE issue_id = ?` | LIKE 미사용 |
| **target_id 매칭** | RouteService.php 146, 154–159 | **exact** `in_array($id, ...)`, `isset($policySet['penalty'][$type][$id])` | 문자열 동등 비교 |
| **IssueService 이슈 목록** | IssueService.php 203–205 | **LIKE** `title LIKE ?` (`%q%`) | **관리자 목록 검색용만**, 정책/issue_targets와 무관 |
| **공지/이슈 식별** | NoticeService, IssueService 기타 | **exact** (id, issue_context_id = ?) | LIKE 없음 |

**결론:** 정책/경로 관련 매칭은 **exact만 사용**. LIKE는 관리자 이슈 목록 제목 검색에만 사용되며, SoT 14 LOCK(issue_targets exact match) 준수.

---

### 3. active 상태 필터 존재 여부

| 진입점 | active 필터 | 비고 |
|--------|-------------|------|
| **RouteService.php** (v1/routes/search) | **없음** | `route_load_issue_policy_set($issue_context_id)` 호출 시 **issues.status 조건 없음**. 전달된 issue_id에 대해 무조건 정책 로드. 따라서 draft/approved/archived 이슈 id를 넘겨도 정책 적용됨. |
| **GET v1/issues** | **있음** | `WHERE status = 'active'` (IssueService.php 308) |
| **public/api/route/search.php** | **있음** | `SELECT id FROM issues WHERE status = 'active'` 후 해당 id들로만 issue_targets 로드 (22행) |

**결론:** **API v1 경로 검색(RouteService)에는 active 필터가 없음.** DX 데모에서 “active일 때만 정책 적용”을 보장하려면 RouteService에서 정책 로드 전에 `issues.status = 'active'` 조건 추가 필요.

---

### 4. 셔틀 삽입 로직 존재 여부

| 위치 | 존재 여부 | 내용 |
|------|-----------|------|
| **multimodal_route_builder.php** | **stub만** | 127–132행: `if (!empty($mode['shuttle']) && $issue_context_id !== null && $issue_context_id !== '')` 안에 실제 셔틀 구간 생성 없음. 주석: “For MVP we do not add shuttle segment here …” |
| **RouteService** | **없음** | candidates 기반 경로에 셔틀 노선 삽입 로직 없음. |
| **ShuttleService** | **CRUD만** | 셔틀 노선/정류장 등록·활성화 API만 존재, 경로 결과에 셔틀 삽입하는 부분 없음. |

**결론:** **셔틀 노선을 경로 결과에 삽입하는 로직은 없음.** 데모 시 “셔틀 노선이 경로 후보에 포함되는 것”은 현재 코드로는 불가.

---

### 5. 로그 출력 가능 여부

| 구분 | 구현 |
|------|------|
| **trace_id** | 모든 API 응답 `meta.trace_id`에 포함 (ApiResponder.php). |
| **error_log** | RouteService: 예외 시 `error_log("[TRACE {$trace_id}] RouteService ...")` (206, 233, 285, 291행). 정상 경로에는 별도 디버그 로그 없음. |
| **정책 적용 가시화** | 응답에 **수치 노출**: 각 route에 `policy_penalty`, `policy_boost`, `issue_impact`, `score` 포함 (262–268행). 데모 시 “이 경로에 페널티/부스트가 얼마 적용됐는지”는 응답으로 확인 가능. |

**결론:** 예외는 trace_id와 함께 error_log 가능. 정책 적용량은 **응답 필드로 확인 가능**하며, 단계별 상세 로그를 원하면 RouteService에 optional debug 로그 추가 필요.

---

### 6. 현재 DX 데모 기준 부족한 부분

1. **issue_context_id vs issue_id 불일치**  
   - SoT/Admin API는 **issue_context_id(문자열, 예: iss_xxx)** 사용.  
   - RouteService legacy 경로는 `$issue_context_id = (int)($body['issue_context_id'] ?? 0)` (215행)로 **정수만** 받음.  
   - 문자열 `iss_xxx` 전달 시 (int) 변환으로 0이 되어 **정책 미적용**.  
   - **필요:** issue_context_id(문자열) → issue_id(정수) 변환 후 정책 로드, 또는 정책 로드 쿼리를 issue_context_id 기준으로 변경.

2. **active만 적용하는 규칙 미반영**  
   - RouteService가 **status 무시**하고 전달된 id의 정책을 적용.  
   - **필요:** 정책 로드 시 `JOIN issues i ON i.id = issue_targets.issue_id AND i.status = 'active'` 또는 동일 의미의 조건.

3. **멀티모달 경로에 정책 미적용**  
   - from/to lat,lng + mode(subway, bus, walk) 요청은 multimodal_build_routes만 사용하며, 여기엔 `route_load_issue_policy_set` 호출이 없음.  
   - **필요:** 멀티모달 경로 후보에 대해서도 동일 정책(block/penalty/boost) 적용 및 정렬.

4. **셔틀 경로 미삽입**  
   - 셔틀 모드 + issue_context_id가 있어도 실제 셔틀 구간이 routes[]에 추가되지 않음.  
   - **필요:** shuttle_routes/shuttle_stops와 연동해 O/D 근처 셔틀 구간을 후보에 삽입하는 로직.

5. **캐시와 OFF/ON 시연**  
   - 캐시 키에 issue_context_id(현재 legacy에서는 정수) 포함되어 있어, 이슈별로 결과는 분리됨.  
   - 이슈 상태 전이(active ↔ archived) 시 같은 O/D라도 캐시가 갱신되려면 TTL(300초) 경과 또는 캐시 무효화 필요.  
   - **권장:** 데모용으로 상태 전이 시 해당 issue 관련 캐시 키 삭제 또는 짧은 TTL.

---

## TASK 2 — DB 상태 점검

### issue_context (별도 테이블 없음)

- **issues** 테이블에 **issue_context_id** 컬럼으로 존재.  
- **v0.9-01_admin_lock.sql** 기준:  
  - `issue_context_id` VARCHAR(64) NOT NULL UNIQUE (issues 테이블 컬럼).  
- 별도 `issue_context` 테이블은 없음.

### issues

| 컬럼 | 타입 | PK/인덱스 | 비고 |
|------|------|-----------|------|
| id | BIGINT UNSIGNED AUTO_INCREMENT | PRIMARY KEY | |
| issue_context_id | VARCHAR(64) NOT NULL | UNIQUE | API 식별자 (LOCK) |
| title | VARCHAR(255) NOT NULL | | |
| severity | VARCHAR(32) NOT NULL | | low, medium, high, critical |
| status | ENUM('draft','approved','active','archived') NOT NULL | idx_issues_status (v0.8-03) | LOCK |
| start_at, end_at | DATETIME NULL | idx_issues_start_end | |
| created_at, updated_at | DATETIME NOT NULL | | |

**정책 적용 충분성:** 구조적으로 충분. RouteService에서 **status = 'active'** 조건만 추가하면 됨.

---

### issue_targets

| 컬럼 | 타입 | PK/인덱스 | 비고 |
|------|------|-----------|------|
| id | BIGINT UNSIGNED AUTO_INCREMENT | PRIMARY KEY | |
| issue_id | BIGINT UNSIGNED NOT NULL | idx_issue_targets_issue, FK → issues(id) | |
| issue_context_id | VARCHAR(64) NOT NULL (v0.9-01) | uk_issue_targets_context_type_id (issue_context_id, target_type, target_id) | |
| target_type | VARCHAR(16) NOT NULL | idx_issue_targets_target (target_type, target_id) | route, line, station |
| target_id | VARCHAR(100) NOT NULL | (위 UNIQUE/INDEX에 포함) | |
| policy_type | VARCHAR(16) NOT NULL | uk_issue_targets_policy (issue_id, target_type, target_id, policy_type) (v0.8-13) | block, penalty, boost |
| severity | VARCHAR(16) NOT NULL | | low, medium, high, critical |
| created_at | DATETIME NOT NULL | | |

**정책 적용 충분성:** 충분. RouteService는 현재 `issue_id`로만 조회하므로, **issue_context_id(문자열)로 조회**하도록 바꾸면 API 스펙과 일치.

---

### notices

| 컬럼 | 타입 | PK/인덱스 | 비고 |
|------|------|-----------|------|
| id | BIGINT UNSIGNED AUTO_INCREMENT | PRIMARY KEY | |
| category | VARCHAR(16) NOT NULL | idx_notices_category | notice, event |
| label | VARCHAR(16) NOT NULL | | 공지, 안내, 이벤트 |
| status | VARCHAR(16) NOT NULL | idx_notices_status | draft, published, archived |
| is_pinned | TINYINT(1) NOT NULL | idx_notices_sort (is_pinned, published_at) | |
| title | VARCHAR(200) NOT NULL | | |
| body_md | MEDIUMTEXT NULL | | |
| starts_at, ends_at | DATETIME NULL | idx_notices_visibility (status, starts_at, ends_at) | |
| published_at | DATETIME NULL | (위 sort 인덱스) | |
| created_at, updated_at | DATETIME NOT NULL | | |

**정책 적용:** notices는 경로 정책과 무관. 유저 공지/이벤트 노출용이며 구조 충분.

---

**DB 정책 적용 판단:**  
- **issues**: status ENUM, issue_context_id UNIQUE → 정책 “active만” 적용 가능.  
- **issue_targets**: issue_id/issue_context_id, target_type, target_id, policy_type, severity → 정책 로드에 충분.  
- **notices**: 경로 정책과 무관, 현재 용도에 맞음.

---

## TASK 3 — OFF/ON 시연 가능성 판단

- **의도:** 동일 O/D 검색 시 이슈 **active 여부**에 따라 후보/순위가 달라지는지 시연.

- **현재 구조:**
  - **OFF:** `issue_context_id` 없이 또는 0으로 요청 → RouteService에서 `$issue_context_id <= 0` → `$policySet = null` → 정책 미적용.  
  - **ON:** `issue_context_id`에 (현재는 정수) active 이슈 id 전달 → 해당 이슈의 정책 로드·적용.  
  - **문제 1:** RouteService가 **status를 보지 않으므로** archived/draft id를 넘겨도 정책이 적용됨. 즉 “active일 때만 ON”이 서버에서 강제되지 않음.  
  - **문제 2:** API 스펙상 **issue_context_id는 문자열**이므로, 클라이언트가 `iss_xxx`를 보내면 현재 구현에서는 0으로 떨어져 항상 OFF와 동일.

- **동일 O/D에서 후보 변화 가능 여부:**  
  - **가능:**  
    - OFF: `issue_context_id` 생략/0 → 정책 없음.  
    - ON: (수정 후) `issue_context_id`(문자열) 전달 + 서버에서 **active 이슈만** 정책 로드 → block/penalty/boost로 순위·제외 변경.  
  - **필요한 변경:**  
    1. RouteService에서 **issue_context_id를 문자열로 받고**, issue_context_id → issue_id 변환 시 **status = 'active'** 조건 추가.  
    2. 정책 로드 시 `issue_targets`를 **issue_context_id**로 조회하거나, `issues.id`를 **active인 경우만** 사용.

**결론:** **구조적으로 OFF/ON 시연은 가능**하나, 다음이 선행되어야 함.  
- issue_context_id(문자열) 수용 및 active만 정책 적용.  
- 데모 시나리오: 동일 from/to로 1) issue_context_id 없음 → OFF, 2) active 이슈의 issue_context_id 전달 → ON, 응답의 `policy_penalty`/`policy_boost`/순위 비교.

---

## 결론: DX 데모 기준 준비도

| 항목 | 반영 여부 | 배점 |
|------|-----------|------|
| issue_context_id / issue_targets 구조 | DB·API 구조 존재, RouteService는 issue_id만 사용 | 70% |
| RouteService Policy Engine 개입 | candidates 경로에 개입 존재 | 100% |
| exact match (LIKE 금지) | 정책/타겟 매칭 exact만 사용 | 100% |
| active 상태만 적용 | RouteService에 없음, public/api/route/search.php에만 있음 | 40% |
| 셔틀 노선 삽입 | stub만, 실제 삽입 없음 | 10% |
| OFF/ON 비교 가능 구조 | 캐시 키 분리·정책 유무 분기는 가능, active 강제·문자열 id 미반영 | 50% |
| 로그/가시화 | trace_id·응답에 policy_penalty/boost 있음, 상세 로그는 없음 | 70% |

**종합:**  
- **현재 구현만으로:** 정책 개입·exact match·응답 수치 노출은 갖춰져 있어 **약 55–60%** 수준.  
- **데모 전 필수 보완(issue_context_id 문자열 + active만 적용)** 반영 시 **약 75%**.  
- **셔틀 삽입·멀티모달 정책**까지 구현 시 **85–90%** 수준으로 평가 가능.

**DX 데모 준비도 수치: 55%**  
(보고서 작성 시점 기준, “동일 O/D OFF/ON 비교”와 “정책 수치 시연”은 가능하나, API 스펙(issue_context_id 문자열)·active 강제·셔틀 삽입이 미비한 상태.)
