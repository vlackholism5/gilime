# 페이지 삭제·바텀시트 이전 — 삭제 판단·리팩토링·제거 플랜·리다이렉트

**기준 문서:** `PAGE_TO_BOTTOM_SHEET_MIGRATION.md`, `PAGE_TO_BOTTOM_SHEET_MIGRATION_AUDIT_REPORT.md`  
**범위:** `public/user/` 8개 페이지. 관리자 페이지는 제외.

---

## 1. 삭제 가능/불가 판단

| 페이지 | 삭제 가능? | 조건 |
|--------|------------|------|
| **issue.php** | ✅ **가능** | (1) 모든 `issue.php?id=N` 링크를 홈+시트 `issue_detail` 진입으로 교체. (2) 홈 로드 시 `?sheet=issue_detail&id=N` 또는 `#issue/N` 파싱 후 시트 열기+이슈 로드 구현. |
| **issues.php** | ✅ **가능** | (1) 하단 네비·드로어·내부 링크를 `home.php` + 시트 `issue_list`로 변경. (2) 시트 `issue_list`에 필터/정렬/페이징이 있거나 “최소 동등” 기능 확보. |
| **route_finder.php** | ⚠️ **조건부** | (1) 검색·결과·상세가 모두 홈 오버레이+시트로 동작. (2) **경로 상세 딥링크:** `route_finder.php?step=detail&route_type=...&route_id=...` 대체처 필요. 선택지: (A) 홈에서 `route_type`·`route_id` 파싱 후 API로 1건 조회해 시트에 채우기, 또는 (B) 해당 URL은 `home.php?sheet=route_detail&route_type=...&route_id=...`로 리다이렉트만 하고, 상세 데이터는 해당 쿼리로 API 호출해 시트에 주입. |
| **routes.php** | ⚠️ **조건부** | 시트(또는 saved 내)에 “노선 구독 관리” 블록/뷰가 있고, 구독·해제 API 호출로 동일 동작이 가능해야 함. **없으면 삭제 불가.** |
| **my_routes.php** | ✅ **가능** | 시트 `saved`에 구독 노선 수·최근 알림·“경로 안내” 진입이 my_routes와 동등하면 삭제 가능. |
| **alerts.php** | ⚠️ **조건부** | 시트에 `alerts` 뷰(또는 issue_list와 탭/필터 통합)가 있고, **목록 렌더 시 `record_alert_delivery()` 호출**이 유지되어야 함. |
| **notices.php** | ✅ **가능** | 시트에 `notices` 뷰(공지|이벤트 탭, 진행중/전체)가 있으면 삭제 가능. |
| **journey.php** | ⚠️ **조건부** | 시트에 `journey`(또는 `route_stops`) 뷰가 있고, `doc_id`+`route_label`(또는 `route_key`)로 정류장 목록 로드 가능해야 함. admin `doc.php`의 journey 링크는 **doc_id 포함**으로 수정 권장. |

### 요약

- **즉시 삭제 가능(시트 이미 있음):** 없음. 모두 “링크 교체 + 시트 동작 확인” 또는 “시트 신규 구현” 후 삭제.
- **시트만 채우면 삭제 가능:** issue.php, issues.php, my_routes.php, notices.php.
- **시트 + API/계약 보강 후 삭제:** route_finder.php(상세 딥링크), routes.php(구독 관리 UI), alerts.php(delivery 기록), journey.php(doc_id 보정).

---

## 2. 최소 리팩토링 범위

삭제 전에 **반드시** 필요한 최소 변경만 정리. (선택적 개선은 제외.)

### 2.1 공통(모든 삭제에 앞서)

| 항목 | 최소 범위 |
|------|-----------|
| **진입점 통일** | `app/inc/user/user_layout_end.php`: 이슈 링크 → `home.php`+시트 `issue_list`, 저장 링크 → `home.php`+시트 `saved`. |
| **홈 쿼리/해시 파싱** | `home.php` 또는 `home_map.js`에서 `sheet`, `id`, `route_type`, `route_id`, `doc_id`, `route_label` 등 목적지 시트와 식별자 파싱. |

### 2.2 페이지별 최소 리팩토링

| 페이지 | 삭제 전 최소 리팩토링 |
|--------|------------------------|
| **issue.php** | (1) issue.php를 가리키는 모든 링크를 `home.php?sheet=issue_detail&id=N`(또는 `#issue/N`)으로 변경. (2) 홈에서 해당 쿼리/해시 시 `issue_detail` 시트 열고 id로 이슈 로드(기존 API 또는 동일 쿼리). |
| **issues.php** | (1) 네비/드로어/내부의 issues.php 링크를 home + `issue_list`로 변경. (2) issue_list 시트에 최소한 “전체/필터·정렬·더보기”가 있거나, 없으면 동일 데이터 소스로 목록만이라도 표시. |
| **route_finder.php** | (1) 길찾기 진입 링크를 home + 검색 오버레이로 변경. (2) POST 검색은 home에서 처리(기존 API 재사용)하고 결과를 시트 `route`에 표시. (3) **상세 딥링크:** `home.php?sheet=route_detail&route_type=&route_id=` 지원: 해당 파라미터 있으면 API로 1건 조회 후 시트에 주입. (4) form action 등 route_finder.php 참조 제거. |
| **routes.php** | (1) saved 시트 또는 전용 시트에 “노선 구독 관리” 블록 추가. (2) 구독/해제는 기존 subscription API 호출. (3) home.php의 routes.php 링크를 home + 해당 시트로 변경. |
| **my_routes.php** | (1) saved 시트에 구독 노선 목록·최근 알림·“경로 안내” 진입이 있도록 보강. (2) 네비 “저장”·드로어 “마이노선”을 home + saved로 변경. (3) journey.php로 가는 링크를 home + 시트 journey + doc_id/route_label 전달로 변경. |
| **alerts.php** | (1) 시트에 alerts 뷰 추가(또는 issue_list와 탭 통합). (2) 목록을 그릴 때 `record_alert_delivery()` 호출 유지(서버 렌더면 기존 로직 이동, 클라이언트면 목록 API 응답 후 호출하는 별도 API 필요). (3) home 등 alerts.php 링크를 home + 시트 alerts로 변경. |
| **notices.php** | (1) 시트에 notices 뷰 추가(공지|이벤트 탭, status=active|all). (2) notices.php 링크를 home + 시트 notices로 변경. |
| **journey.php** | (1) 시트에 journey(또는 route_stops) 뷰 추가. (2) `doc_id`+`route_label`(또는 route_key)로 정류장 목록 로드. (3) admin doc.php의 journey 링크에 doc_id 추가. (4) my_routes 등에서 journey.php 링크를 home + 시트 journey + doc_id&route_label로 변경. |

---

## 3. 안전한 단계별 제거 플랜

의존성과 “다른 페이지에 영향 없이 검증 가능”한 순서로 단계 구성.

### Phase A — 링크만 바꿔도 되는 것 (시트 이미 존재)

| 단계 | 작업 | 검증 후 삭제 |
|------|------|--------------|
| A1 | **issue.php** | 모든 `issue.php?id=N` → home + issue_detail. 홈에서 id 파싱해 시트 열기. → **issue.php 삭제** |
| A2 | **issues.php** | 네비/드로어/내부 issues.php → home + issue_list. issue_list 동작 확인. → **issues.php 삭제** |

### Phase B — saved/구독 플로우 (시트 보강 필요)

| 단계 | 작업 | 검증 후 삭제 |
|------|------|--------------|
| B1 | **my_routes.php** | saved 시트에 구독 노선·알림·경로 안내 진입 보강. 네비/드로어를 home + saved로 변경. → **my_routes.php 삭제** |
| B2 | **routes.php** | 시트에 “노선 구독 관리” 블록 + subscription API 연동. home의 routes 링크를 해당 시트로. → **routes.php 삭제** |
| B3 | **journey.php** | 시트에 journey 뷰 + doc_id/route_label 로드. admin doc.php에 doc_id 추가. saved에서 노선 클릭 시 시트 journey로. → **journey.php 삭제** |

### Phase C — 길찾기·알림·공지 (시트 또는 API 보강)

| 단계 | 작업 | 검증 후 삭제 |
|------|------|--------------|
| C1 | **route_finder.php** | 검색·결과·상세를 홈 오버레이+시트로 이전. 상세 딥링크용 `route_type`·`route_id` 파싱 + API 1건 조회. form/링크를 home으로. → **route_finder.php 삭제** |
| C2 | **alerts.php** | 시트 alerts 뷰 + 목록 렌더 시 record_alert_delivery 유지. 링크를 home + 시트 alerts로. → **alerts.php 삭제** |
| C3 | **notices.php** | 시트 notices 뷰. 링크를 home + 시트 notices로. → **notices.php 삭제** |

### 권장 순서 요약

1. **A1 → A2** (이슈 상세·목록)
2. **B1 → B2 → B3** (저장·구독·여정)
3. **C1 → C2 → C3** (길찾기·알림·공지)

각 단계: “링크/시트/API 변경 → 스모크 테스트(진입·필터·딥링크)·관리자 미리보기 확인 → 해당 페이지만 삭제”.

---

## 4. 서버 리다이렉트 전략

삭제한 페이지 URL로 접근이 들어왔을 때(북마크·외부 링크·관리자 미리보기 등) 처리 방식.

### 4.1 목표

- 기존 URL은 **301 Moved Permanently** 또는 **302 Found**로 **홈 + 적절한 시트(및 쿼리)** 로 보낸다.
- 쿼리 파라미터는 가능한 한 보존해 동일 화면/필터로 복원한다.

### 4.2 권장: 전용 리다이렉트 진입점

**옵션 A — `public/user/redirect_legacy.php` (권장)**

- 목적: 삭제된 8개 페이지 경로를 한 곳에서 처리.
- 동작: `GET path`(또는 `SCRIPT_NAME`/`REQUEST_URI` 파싱)와 쿼리로 목적지 결정 후 `Location` 헤더로 이동.

| 요청 경로 | 보존할 쿼리 | 리다이렉트 목적지 |
|-----------|--------------|-------------------|
| `/user/issue.php` | `id` | `home.php?sheet=issue_detail&id={id}` |
| `/user/issues.php` | `filter`, `sort`, `page` | `home.php?sheet=issue_list&filter=...&sort=...&page=...` |
| `/user/route_finder.php` | `step`, `route_type`, `route_id`, `from`, `to`, `issue_id`, `include_shuttle`, `apply_issue_policy`, `route_filter`, `route_sort`, `stair_avoid`, `page` 등 | `step=detail`이면 `home.php?sheet=route_detail&route_type=...&route_id=...&from=...&to=...` / 그 외는 `home.php?open=search&from=...&to=...&issue_id=...` 등 |
| `/user/routes.php` | (없어도 됨) | `home.php?sheet=saved` 또는 `home.php?sheet=subscriptions` |
| `/user/my_routes.php` | (없어도 됨) | `home.php?sheet=saved` |
| `/user/alerts.php` | `type`, `route_label`, `subscribed`, `page` | `home.php?sheet=alerts&type=...&route_label=...&subscribed=...&page=...` |
| `/user/notices.php` | `tab`, `status` | `home.php?sheet=notices&tab=...&status=...` |
| `/user/journey.php` | `doc_id`, `route_label` 또는 `route_key` | `home.php?sheet=journey&doc_id=...&route_label=...` (route_key면 파싱 후 doc_id, route_label로) |

- HTTP 상태: **302 Found** (캐시하지 말고 항상 “이 주소로 가라”만 전달). 나중에 클라이언트가 모두 갱신되면 **301**로 바꿀 수 있음.
- 구현:  
  - Apache/Nginx에서 삭제된 8개 PHP를 실제 파일이 없으므로 404 대신 `redirect_legacy.php?path=...&원본쿼리`로 라우팅하거나,  
  - **파일은 남겨두고** 8개 파일 내용을 “리다이렉트만 수행”하도록 교체(아래 4.3).

### 4.3 대안: 파일 유지·내용을 리다이렉트로 교체

삭제하지 않고, 각 PHP를 “리다이렉트 스크립트”로 바꾸는 방법.

- `issue.php` → `home.php?sheet=issue_detail&id=` + 기존 `id`
- `issues.php` → `home.php?sheet=issue_list` + 기존 `filter`, `sort`, `page`
- … (위 표와 동일 매핑)

- **장점:** 가상 경로/rewrite 설정 불필요.  
- **단점:** 파일 8개가 계속 존재하며, 수정 시 실수로 로직이 다시 들어갈 수 있음.

### 4.4 관리자 영역

- admin에서 **user 미리보기** 링크는 **삭제 전**에 이미 `home.php?sheet=...` 형태로 바꾸는 것이 좋음.
- 바꾸기 전까지는 위 리다이렉트(옵션 A 또는 4.3)가 user URL을 받아서 home으로 보내 주면, 관리자에서 기존 user URL을 그대로 써도 동작함.

### 4.5 정리

| 전략 | 설명 |
|------|------|
| **302 → home + 쿼리** | 삭제된 URL 접근 시 `home.php?sheet=...&기존파라미터`로 302 리다이렉트. |
| **쿼리 보존** | issue의 `id`, issues의 `filter/sort/page`, route_finder의 `step/route_type/route_id/from/to` 등 표에 명시한 항목 유지. |
| **구현** | (1) `redirect_legacy.php` 하나로 path+쿼리 파싱 후 Location 설정, 또는 (2) 8개 파일을 리다이렉트 전용 스크립트로 교체. |

---

**문서 버전:** 1.0  
**기준:** PAGE_TO_BOTTOM_SHEET_MIGRATION_AUDIT_REPORT.md 사실 기반.  
**다음 단계:** Phase A1(issue.php 링크 교체 + 시트 연동)부터 적용 후, 단계별로 삭제·리다이렉트 반영.
