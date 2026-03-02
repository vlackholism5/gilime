# PAGE → BOTTOM SHEET 마이그레이션 전 계약·라우팅 진단 보고서

**범위:** `public/user/*` (관리자 `public/admin/*` 제외)  
**목적:** 페이지 삭제·바텀시트 이전 전, 키 계약·라우팅·딥링크 의존성 사실 확인 (리팩터 없음).

---

## ROUTE_DETAIL_KEY_REPORT

| 항목 | 내용 |
|------|------|
| **identifier_name** | `route_type` (GET) + `route_id` (GET). 상세 렌더 시 두 파라미터 조합으로 1건 식별. |
| **source (file + line)** | `public/user/route_finder.php` L97–98: `$routeType = isset($_GET['route_type'])...`, `$routeId = isset($_GET['route_id']) ? (int)$_GET['route_id'] : 0` |
| **DB table (if any)** | **bus:** `seoul_bus_route_master` (PK `route_id`), `seoul_bus_route_stop_master` (L103–108). **shuttle_temp:** `shuttle_temp_route` (PK `id`), `shuttle_temp_route_stop` (L111–118). 동일 쿼리 파라미터명이 `route_id`이며, bus일 때는 공공 노선 ID, shuttle_temp일 때는 `shuttle_temp_route.id` 사용. |
| **stable_for_deeplink** | **yes.** bus의 `route_id`는 공공데이터 PK, shuttle_temp의 `route_id`(실제로는 `temp_route_id`)는 DB PK. 둘 다 변경되지 않는 식별자. |
| **risks** | (1) 홈 시트 `route_detail`은 현재 **URL/해시로 `route_type`·`route_id`를 받지 않음.** `home_map.js`는 검색 결과의 in-memory `selectedRoute` 객체만 사용( L206, L2344–2346 ). 따라서 `home.php#route_detail`만으로 같은 상세를 복원하는 딥링크는 **미구현**. (2) `route_finder.php?step=detail` 링크에는 `from`, `to`도 포함되어 있으나 상세 조회에는 불필요(표시용). |

---

## JOURNEY_KEY_REPORT

| 항목 | 내용 |
|------|------|
| **parameter_name** | `doc_id` (GET, int), `route_label` (GET, string). 선택: `route_key` (GET, 형식 `doc_id|route_label`) → 동일 페이지로 `doc_id`+`route_label` 리다이렉트. |
| **source (file + line)** | `public/user/journey.php` L34–35: `$selectedDocId = isset($_GET['doc_id']) ? (int)$_GET['doc_id'] : 0`, `$selectedRouteLabel = isset($_GET['route_label']) ? trim(...) : ''`. L37–44: `route_key` 파싱 및 리다이렉트. |
| **related_table** | `app_subscriptions` (user_id, target_type='route', target_id=`doc_id`_`route_label`), `shuttle_route_stop` (source_doc_id, route_label, stop_order, stop_id, stop_name), `seoul_bus_route_master` / `seoul_bus_route_stop_master` (공공 노선 매칭·참고용), `app_alert_events` (최신 알림 1건). |
| **is_subscription_based** | **yes.** L52–57: 선택한 (doc_id, route_label)이 `$subscribedRoutes`에 있을 때만 `$isAllowedRoute = true`. 구독 목록은 `app_subscriptions`에서 target_type='route'로 조회. |
| **deeplink_safe** | **부분.** `doc_id`+`route_label`이 있으면 동일 노선으로 재진입 가능. 단, **admin `doc.php` L589**에서는 `journey.php?route_label=...`만 전달하고 **doc_id 없음** → journey.php는 doc_id가 0이면 첫 구독 노선으로 채움(L46–49). 동일 route_label을 가진 구독이 여러 doc일 경우 잘못된 노선이 선택될 수 있음. |
| **risks** | (1) 관리자 “사용자 경로안내 확인” 링크에 doc_id 누락. (2) 비구독자에게 동일 URL 공유 시 “선택한 노선을 확인할 수 없습니다”만 표시(의도된 접근 제어). |

---

## ALERTS_CONTRACT_REPORT

| 항목 | 내용 |
|------|------|
| **filters_supported** | `type` (event_type: strike/event/update 등), `route_label`, `subscribed` (1이면 구독 노선만), `page` (페이징). |
| **source (file + line)** | `public/user/alerts.php` L11–15: `$typeFilter`, `$routeFilter`, `$subscribedOnly`, `$page`. L29–51: WHERE 조합. |
| **tables_used** | `app_alert_events` (id, event_type, title, body, ref_type, ref_id, route_label, published_at, created_at). `route_label` 컬럼 없으면 route 필터·구독 필터 비활성화(L18–26). 구독 필터 시 서브쿼리로 `app_subscriptions` 사용(L44–48). |
| **delivery_tracking_table** | `app_alert_deliveries`. `app/inc/alert/alert_delivery.php` L12–21: `record_alert_delivery()`가 `UPDATE app_alert_deliveries SET status=:status, sent_at=NOW() WHERE alert_event_id=... AND user_id=... AND channel=... AND status='pending'` 실행. 즉 pending→shown 기록만 함. |
| **unread/read logic location** | **알림 목록 UI에는 “미읽음” 배지/필터 없음.** 배달 상태는 `app_alert_deliveries.status`(pending/shown 등)에만 존재. alerts.php는 published 이벤트만 노출하고, 렌더 시 해당 이벤트에 대해 shown 기록(L64–73). “unread”를 노출하는 코드는 **확인 필요** (다른 화면/API 여부). |
| **deeplink_safe** | **yes.** `alerts.php?type=strike&route_label=...&page=2` 등 쿼리만 유지하면 동일 목록·필터로 복원 가능. |
| **risks** | (1) 시트로 이전 시 목록 렌더 시점에 `record_alert_delivery()` 호출 위치를 동일하게 유지해야 함. (2) `app_alert_deliveries`에 행이 없으면 UPDATE만 하는 현재 구현상, Publish 시점에 pending 행 생성(admin 쪽)이 선행되어야 “shown” 기록 가능. |

---

## PAGE_REFERENCE_SCAN

대상 페이지: `issue.php`, `issues.php`, `route_finder.php`, `routes.php`, `my_routes.php`, `alerts.php`, `notices.php`, `journey.php`.

### public/user/* (유저 영역)

| file | line | reference_type | target_page |
|------|------|----------------|-------------|
| public/user/route_finder.php | 68 | header("Location:") | route_finder.php |
| public/user/route_finder.php | 275 | &lt;a href&gt; | issue.php |
| public/user/route_finder.php | 287 | form action="" | route_finder.php |
| public/user/route_finder.php | 359 | &lt;a href&gt; | route_finder.php |
| public/user/route_finder.php | 366 | &lt;a href&gt; | my_routes.php |
| public/user/route_finder.php | 392-394 | &lt;a href&gt; | route_finder.php |
| public/user/route_finder.php | 440-443 | &lt;a href&gt; | route_finder.php |
| public/user/route_finder.php | 483 | &lt;a href&gt; | route_finder.php (step=detail) |
| public/user/route_finder.php | 550, 557, 577, 585 | &lt;a href&gt; | route_finder.php |
| public/user/home.php | 387 | &lt;a href&gt; | routes.php |
| public/user/home.php | 395 | &lt;a href&gt; | alerts.php |
| public/user/issues.php | 84-86 | &lt;a href&gt; | issues.php, route_finder.php, my_routes.php |
| public/user/issues.php | 103-112, 133-134, 138 | &lt;a href&gt; | issues.php, issue.php, route_finder.php |
| public/user/journey.php | 43 | header("Location:") | journey.php |
| public/user/journey.php | 196-198 | &lt;a href&gt; | issues.php, route_finder.php, my_routes.php |
| public/user/alerts.php | 103-105, 119-127, 164-166 | &lt;a href&gt; | issues.php, route_finder.php, my_routes.php, alerts.php |
| public/user/my_routes.php | 66-68, 91-92, 101, 119, 127 | &lt;a href&gt; | issues.php, route_finder.php, my_routes.php, alerts.php, journey.php, routes.php, issue.php |
| public/user/routes.php | 61-63, 68 | &lt;a href&gt; | issues.php, route_finder.php, my_routes.php |
| public/user/notices.php | 44-46, 57-59 | &lt;a href&gt; | home.php, issues.php, route_finder.php, notices.php |

### app/inc/user/* (공통 레이아웃)

| file | line | reference_type | target_page |
|------|------|----------------|-------------|
| app/inc/user/user_layout_end.php | 19 | &lt;a href&gt; | issues.php |
| app/inc/user/user_layout_end.php | 25 | &lt;a href&gt; | my_routes.php |
| app/inc/user/user_layout_end.php | 39 | &lt;a href&gt; | my_routes.php |

### public/assets/js/* (클라이언트)

| file | line | reference_type | target_page |
|------|------|----------------|-------------|
| public/assets/js/home_map.js | 220 | (변수) | issue.php |
| public/assets/js/home_map.js | 236-237 | (변수) | route_finder.php, issues.php |
| public/assets/js/home_map.js | 295 | (문자열) | route_finder.php |
| public/assets/js/home_map.js | 937 | (변수) | issue.php |
| public/assets/js/home_map.js | 1192 | (data-attr) | issue.php |
| public/assets/js/home_map.js | 1544 | API | (api/home/my_routes.php) |
| public/assets/js/home_map.js | 1625 | (href 구성) | journey.php, my_routes.php |
| public/assets/js/home_map.js | 2158, 2167, 2176 | (selector) | issues.php, route_finder.php, my_routes.php |

### public (루트·데모 등)

| file | line | reference_type | target_page |
|------|------|----------------|-------------|
| public/home.php | 220 | &lt;a href&gt; | issues.php |

### public/admin/* (관리자 — 참고만, 삭제 대상 아님)

| file | line | reference_type | target_page |
|------|------|----------------|-------------|
| public/admin/notice_ops_console.php | 51, 150 | &lt;a href&gt;, API | notices.php |
| public/admin/logs.php | 47-48 | &lt;a href&gt; | user/notices.php, user/issues.php |
| public/admin/deployments.php | 46-47 | &lt;a href&gt; | user/notices.php, user/issues.php |
| public/admin/pipelines/*.php | 45-47 | &lt;a href&gt; | user/notices.php, user/issues.php |
| public/admin/work_queue.php | 48-49 | &lt;a href&gt; | user/notices.php, user/issues.php |
| public/admin/dashboard.php | 84-85 | &lt;a href&gt; | user/notices.php, user/issues.php |
| public/admin/workflow.php | 169, 267-268 | &lt;a href&gt; | user/route_finder.php, user/notices.php, user/issues.php |
| public/admin/doc.php | 589 | &lt;a href&gt; | user/journey.php (route_label만) |
| public/admin/alert_ops.php | 408 | (변수) | user/alerts.php |

- **form action:** `route_finder.php` 1건(public/user/route_finder.php L287).
- **header("Location:"):** public/user 2건 — route_finder.php(L68), journey.php(L43).
- **fetch/axios:** 위 스캔에서 대상 8개 페이지로 직접 요청하는 fetch/axios 엔드포인트는 없음. home_map.js는 `/api/home/issues.php`, `/api/home/my_routes.php` 등 API만 호출.

---

## DEEPLINK_VERDICT

| 대상 | 판정 | 이유 |
|------|------|------|
| **route_detail** | **unsafe (현재 홈 시트 기준)** | 페이지 `route_finder.php?step=detail&route_type=...&route_id=...`는 식별자가 안정적이라 **페이지 URL 자체는 safe**. 그러나 **홈 바텀시트 route_detail**은 URL/해시에서 `route_type`·`route_id`를 읽지 않고, 검색 세션의 `selectedRoute` 객체만 사용하므로, `home.php#route_detail&route_type=bus&route_id=123` 같은 딥링크는 **미구현**. |
| **journey** | **safe (조건부)** | `doc_id`+`route_label`이 모두 있으면 동일 노선 재진입 가능. 단 admin에서 `doc_id` 없이 `route_label`만 쓰는 링크 1건 보정 필요. |
| **alerts** | **safe** | type, route_label, subscribed, page 쿼리만 유지하면 동일 목록·필터 복원 가능. |

### required refactor before migration (if any)

1. **route_detail (홈 시트):**  
   - 홈에서 “경로 상세” 딥링크를 지원하려면: `home.php` 로드 시 쿼리 또는 해시에서 `route_type`, `route_id`( 및 필요 시 `from`, `to`) 파싱 후, **해당 1건을 조회하는 API**를 호출해 시트에 채우거나, 기존 `setSheetView('route_detail', { route })`에 대응하는 route 객체를 API로 받아서 사용해야 함.  
   - 또는 딥링크를 “검색 결과 재현”이 아니라 “상세 페이지만 열기”로 한정하면 `route_finder.php?step=detail&...`로 리다이렉트하는 방식도 가능(문서 PAGE_TO_BOTTOM_SHEET_MIGRATION.md의 “별도 페이지 없음” 목표와는 상충).

2. **journey:**  
   - `public/admin/doc.php` L589: `journey.php?route_label=...`에 **doc_id** 추가 권장. 현재는 journey.php가 doc_id 없을 때 첫 구독 노선으로 채우므로, route_label만으로는 노선이 유일하지 않을 수 있음.

3. **alerts:**  
   - 시트로 이전 시에도 목록을 그리는 시점에 `record_alert_delivery()`가 호출되도록 동일 계약 유지 필요. “미읽음” UI가 나중에 추가되면 `app_alert_deliveries.status`(pending/shown)를 사용하는 API/로직 위치 확인 필요.

---

**보고서 작성일:** 2025-02-27  
**진단 규칙:** 사실만 기재, 가정·리팩터·파일 삭제 없음. 확인 불가 시 "확인 필요" 표기.
