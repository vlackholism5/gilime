# 2차 기능 구현 설계: "이 이슈로 인한 임시셔틀 노선 보기"

**기준 문서:** [ISSUE_SHUTTLE_25_DISTRICT_MATCHING.md](./ISSUE_SHUTTLE_25_DISTRICT_MATCHING.md)  
**목표:** 이슈 1건 ↔ N개 임시셔틀 노선을 연결하고, 유저 이슈 상세에서 "이 이슈로 인한 임시셔틀 노선" 목록을 보여 준다.

---

## 0. 이슈·노선 표시 방식 정리 (FAQ)

### Q1. 이슈는 어떤 걸, 어떻게 가져오나?

| 항목 | 설명 |
|------|------|
| **이슈가 뭔가** | 유저가 홈에서 보는 **이슈 카드 1건** = `app_alert_events` 테이블의 1행. (id = `alert_event_id`) |
| **어떻게 가져오나** | 기존과 동일. 홈 진입 시 `GET /api/home/issues.php` 로 이슈 목록 로드 → 이슈 클릭 시 상세는 이미 로드된 `items`에서 `id`로 찾음. 이슈 상세 시트가 열릴 때 사용하는 `alert_event_id`가 곧 "이 이슈"의 ID. |
| **2차에서 추가되는 것** | "이 이벤트에 **관리자가 연결해 둔** 임시셔틀 노선 목록"을 `alert_event_shuttle_routes` 테이블로 조회하는 API + UI. 이슈(이벤트) 자체를 가져오는 방식은 기존과 동일. |

### Q2. 노선은 "즐겨찾기(구독)된 노선만" 보여주나?

**아니다.** "이 이슈로 인한 임시셔틀 노선 보기"에서는 **이 이슈에 관리자가 연결한 노선 전체**를 보여준다.

- **목적:** "이 이슈 때문에 어떤 임시셔틀이 운행 중인지" **전체 목록**을 투명하게 보여주는 것 (예: 자치구별 25개).
- **즐겨찾기/구독:** 유저가 구독한 노선만 보여주면 "이 이슈로 운행하는 노선이 뭐가 있지?"에 대한 답이 되지 않음. 따라서 **기본은 연결된 노선 전부** 표시.
- **선택 확장:** UX에서 "내가 구독한 노선만 보기" 필터를 둘 수는 있음 (2차 이후 옵션).

### Q3. 폴리라인으로 그려져 있는 노선이 보이는 건가?

**2차 기본 범위에는 포함되지 않는다.** 설계상 노선은 **이슈 상세 시트 안의 목록(리스트)** 으로만 표시한다.

| 표시 방식 | 2차 기본 | 비고 |
|-----------|----------|------|
| **목록(리스트)** | ✅ 포함 | "이 이슈로 인한 임시셔틀 노선" 블록에서 노선명·자치구·운행시간·[경로 안내] 링크 등으로 표시. |
| **지도 위 폴리라인** | ❌ 미포함 | 현재 설계에는 없음. 필요 시 확장으로 "노선 선택 시 해당 노선만 지도에 폴리라인 그리기" 등을 추가할 수 있음 (기존 `v1/shuttle/temp_route/{id}` API로 정류장 좌표 조회 후 폴리라인 그리기 재사용). |

---

## 1. 범위 요약

| 구분 | 내용 |
|------|------|
| **DB** | 새 테이블 `alert_event_shuttle_routes` (이벤트–노선 N:N) |
| **관리자** | 알림 운영(alert_ops)에서 "이 이벤트에 연결된 셔틀 노선" 추가/삭제/목록 |
| **API** | 이벤트별 연결 노선 조회 (유저용 읽기 전용) |
| **유저** | 이슈 상세 시트에 "이 이슈로 인한 임시셔틀 노선" 블록 + 노선별 링크 |

---

## 2. DB 설계

### 2.1 새 테이블: `alert_event_shuttle_routes`

이슈(공지) 1건(`app_alert_events.id`)과 임시셔틀 노선 N건을 연결한다.  
노선 소스는 (1) `shuttle_temp_route` 또는 (2) 승인 노선 `shuttle_route_stop`(source_doc_id + route_label) 둘 다 지원한다.

```sql
-- sql/migrations/v1.9-01_alert_event_shuttle_routes.sql (가칭)

CREATE TABLE IF NOT EXISTS alert_event_shuttle_routes (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  alert_event_id     BIGINT UNSIGNED NOT NULL COMMENT 'FK app_alert_events.id',
  route_source       VARCHAR(20) NOT NULL DEFAULT 'shuttle_temp' COMMENT 'shuttle_temp | shuttle_approved',
  temp_route_id      BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'shuttle_temp_route.id when route_source=shuttle_temp',
  source_doc_id      BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'shuttle_route_stop when route_source=shuttle_approved',
  route_label        VARCHAR(80) NULL DEFAULT NULL COMMENT '노선명, shuttle_approved 시 필수',
  district_name      VARCHAR(40) NULL DEFAULT NULL COMMENT '자치구명(표시용)',
  sort_order         INT NOT NULL DEFAULT 0 COMMENT '이벤트 내 표시 순서',
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_alert_temp (alert_event_id, route_source, temp_route_id),
  UNIQUE KEY uk_alert_approved (alert_event_id, route_source, source_doc_id, route_label),
  INDEX idx_alert_event (alert_event_id),
  INDEX idx_temp_route (temp_route_id),
  INDEX idx_approved (source_doc_id, route_label),
  CONSTRAINT fk_aesr_alert FOREIGN KEY (alert_event_id) REFERENCES app_alert_events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='이슈(공지)별 연결 임시셔틀 노선 N:N';
```

**제약 (애플리케이션 레벨 또는 CHECK):**

- `route_source = 'shuttle_temp'` 이면 `temp_route_id` NOT NULL, `source_doc_id`/`route_label` NULL.
- `route_source = 'shuttle_approved'` 이면 `source_doc_id`와 `route_label` NOT NULL, `temp_route_id` NULL.

MySQL 8.0 미만이면 CHECK 없이 PHP/API에서 검증한다.

**UNIQUE 설명:**

- 동일 이벤트에 같은 `temp_route_id` 또는 같은 `(source_doc_id, route_label)`이 중복으로 들어가지 않도록 한다.

---

## 3. API 설계

### 3.1 이벤트별 연결 셔틀 노선 조회 (유저용)

| 항목 | 내용 |
|------|------|
| **URL** | `GET /api/home/issue_shuttle_routes.php?alert_event_id={id}` |
| **인증** | 불필요 (공개 발행 이벤트만 노출하면 됨) |
| **파라미터** | `alert_event_id` (필수, 양의 정수) |
| **응답** | `{ ok: true, items: [ { route_source, temp_route_id?, source_doc_id?, route_label, district_name, first_bus_time?, last_bus_time?, headway_min?, journey_url? } ], meta: { alert_event_id } }` |

**로직 요약:**

1. `app_alert_events`에서 `id = alert_event_id` 이고 `published_at IS NOT NULL` 인지 확인. 아니면 404 또는 빈 items.
2. `alert_event_shuttle_routes`에서 `alert_event_id`로 조회, `sort_order` ASC.
3. 각 행에 대해:
   - `route_source = shuttle_temp` → `shuttle_temp_route` JOIN하여 `route_label`, `district_name`, `first_bus_time`, `last_bus_time`, `headway_min` 채움. `journey_url`은 유저 기준으로 `journey.php` 또는 마이노선 상세 링크(해당 노선이 구독 노선일 때) 등으로 생성 가능. 데모 단계에서는 `route_finder.php?issue_id=&include_shuttle=1` 또는 노선 상세 링크만 넣어도 됨.
   - `route_source = shuttle_approved` → `shuttle_route_stop`에서 `(source_doc_id, route_label)`로 노선 존재 여부·표시명 확인 후 동일 필드로 매핑. `journey_url`은 기존처럼 `doc_id`+`route_label` 기반 경로 안내 URL.
4. `items`만 반환해도 되고, 필요 시 이벤트 제목 등 `meta`에 넣어도 됨.

**파일:** `public/api/home/issue_shuttle_routes.php` (신규).

---

## 4. 관리자 UI 설계

### 4.1 알림 운영(alert_ops.php) 확장

- **위치:** 기존 "대상 미리보기" 카드 아래 또는 테이블 행별 "액션" 옆에 "연결 셔틀 노선" 링크/섹션.
- **진입:** URL에 `event_id`가 있을 때(또는 목록에서 "연결 셔틀" 클릭 시) 해당 이벤트에 대한 "연결된 임시셔틀 노선" 블록 표시.

**블록 구성:**

1. **목록:** `alert_event_shuttle_routes`에서 `alert_event_id`로 조회한 결과를 테이블로 표시.  
   컬럼: 순서(sort_order), 노선 소스(route_source), route_label, district_name, first_bus_time, last_bus_time, 삭제 버튼.
2. **추가 폼:**
   - **노선 소스 선택:** 라디오 또는 셀렉트로 `shuttle_temp` / `shuttle_approved` 선택.
   - `shuttle_temp` 선택 시: `shuttle_temp_route` 목록(드롭다운 또는 검색)에서 선택 → `temp_route_id` 저장. 기존 `shuttle_temp_route` 테이블 조회 시 `district_name`, `route_label` 등 표시.
   - `shuttle_approved` 선택 시: `shuttle_route_stop`에서 `DISTINCT source_doc_id, route_label` 목록 조회해 선택(또는 doc_id + route_label 입력) → `source_doc_id`, `route_label` 저장.
   - (선택) `district_name`, `sort_order` 입력.
3. **저장:** POST `alert_ops.php` 또는 전용 `alert_event_shuttle_routes_save.php`로 `alert_event_id`, `route_source`, `temp_route_id` 또는 `source_doc_id`+`route_label`, `district_name`, `sort_order` 전달 후 INSERT. 중복(UNIQUE) 시 에러 메시지.

**삭제:** POST로 `action=remove`, `id=alert_event_shuttle_routes.id` 전달 후 해당 행 DELETE.

**권한:** 기존 알림 운영과 동일(관리자 로그인, 필요 시 approver만 편집 가능하도록 확장).

---

## 5. 유저 UI 설계 (이슈 상세 시트)

### 5.1 home_map.js — `renderIssueDetailView()` 확장

- **데이터:** 이슈 상세를 그리는 시점에 `UI.issueSelected`(alert_event_id)로 `GET /api/home/issue_shuttle_routes.php?alert_event_id={id}` 호출.
- **표시 방식:** **목록만.** 지도 위 폴리라인은 2차 기본 범위에 포함하지 않음 (섹션 0 참고).
- **표시 위치:** 기존 "영향 노선: …" / "이슈 기반 길찾기" 버튼 **위**에 블록 추가.
  - 제목: "이 이슈로 인한 임시셔틀 노선" (또는 "운행 중인 임시셔틀 노선").
  - `items.length === 0`이면 해당 블록 숨기거나 "연결된 노선 없음" 문구만 표시.
  - `items.length > 0`이면:
    - 자치구별로 묶어서 보여줄 수 있으면 `district_name` 기준으로 그룹핑 후 리스트 출력.
    - 각 노선: `route_label` + (있으면 `district_name`) + 운행 시간대 요약(`first_bus_time`~`last_bus_time`) + [경로 안내] 또는 [노선 상세] 링크.
    - 링크: `journey_url`이 있으면 사용, 없으면 `route_finder.php?issue_id={id}&include_shuttle=1` 또는 `my_routes.php` 등 적절한 기본 URL.
- **로딩/에러:** 로딩 중에는 "노선 목록 불러오는 중…", 실패 시 "노선 목록을 불러올 수 없습니다." 등으로 처리하고, 기존 CTA(이슈 기반 길찾기)는 그대로 유지.

### 5.2 마크업/클래스

- 컨테이너: `g-sheet-issue-detail-shuttles` (기존 `g-sheet-issue-detail` 내부).
- 리스트: `g-sheet-issue-shuttle-list`, 항목: `g-sheet-issue-shuttle-item`.
- 디자인 토큰: 기존 시트 카드·리스트 스타일에 맞춰 `g-card`, `g-route-*` 등 재사용.

---

## 6. 경로 검색(route_finder) 연동 (선택)

- **현재:** `issue_id`(alert_event_id) 전달 시 해당 이벤트의 `route_label` 1개만 사용해 "임시 셔틀 포함" 기본값 등에 반영.
- **확장(선택):** `route_finder_search()` 호출 시 "이 이슈에 연결된 노선만" 포함하도록 필터 옵션 추가.  
  - `alert_event_shuttle_routes`에서 `alert_event_id`로 `temp_route_id` 목록과 `(source_doc_id, route_label)` 목록을 가져온 뒤, 경로 검색 결과를 이 집합으로 필터링.  
  - 우선순위는 낮게 두고, 2차에서 "노선 목록 보기"만 구현한 뒤 필요 시 3차에서 적용해도 됨.

---

## 7. 구현 순서 제안

| 단계 | 작업 | 산출물 |
|------|------|--------|
| 1 | 마이그레이션 작성·적용 | `sql/migrations/v1.9-01_alert_event_shuttle_routes.sql`, 검증 SQL |
| 2 | API 구현 | `public/api/home/issue_shuttle_routes.php` |
| 3 | 관리자: 연결 노선 목록·추가·삭제 | `alert_ops.php` 확장 또는 `alert_event_shuttle_routes_edit.php` |
| 4 | 유저: 이슈 상세에 노선 블록 | `home_map.js` `renderIssueDetailView()` 확장 |
| 5 | (선택) route_finder 이슈 한정 노선 필터 | `app/inc/route/route_finder.php` + route_finder.php |

---

## 8. 검증·테스트 포인트

- 관리자에서 한 이벤트에 `shuttle_temp` 2건, `shuttle_approved` 1건 연결 후 저장 → 목록/재편집 시 동일하게 보이는지.
- 유저: 해당 이벤트로 이슈 상세 진입 시 "이 이슈로 인한 임시셔틀 노선" 블록에 3건 표시되는지.
- `app_alert_events`에서 이벤트 삭제 시 `alert_event_shuttle_routes` CASCADE로 삭제되는지.
- API: `alert_event_id` 없음/잘못된 id/미발행 이벤트 → 400/404 또는 빈 items 처리.

---

*문서 버전: 1.0. 2026-02 기준.*
