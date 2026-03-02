# Home Naver-Map UX 리팩터 리포트

## NAVER-LIKE LOCK (고정 사항)

- **시트 헤더**: "이슈" / "경로" 2탭은 시트 상단 고정(sticky). 스크롤은 탭 아래 패널만.
- **지금 이슈 Top3**: 네이버 스타일 카드 — 제목(1줄), 요약(2줄 ellipsis), 메타(scope_label + updated_at), 배지(severity, 임시셔틀).
- **이슈 카드 클릭**: 페이지 이동 없음 → 시트 full + 이슈 상세 서브패널(헤더+본문+CTA).
- **상세 CTA**: "경로 보기" → 경로 탭 + sheet full + 출발지 포커스. "임시셔틀 적용"(has_shuttle 시) → 셔틀 플래그 + 경로 재검색.
- **탭 전환**: 시트 높이 유지. 탭만 바꾸고 sheet는 변경하지 않음.
- **데이터**: 이슈/배너는 API·DB 연동, 하드코딩 없음. 없으면 빈 목록+스켈레톤.

---

## 1) 사용한 엔드포인트 / 테이블

| 구분 | 경로/테이블 | 용도 |
|------|-------------|------|
| **API** | `GET /public/api/home/issues.php?limit=10` | 홈 이슈 TopN (app_alert_events) |
| **API** | `GET /public/api/home/banners.php` | 홈 배너 (스텁, 빈 배열) |
| **API** | `GET /public/api/home/my_routes.php` | 마이노선(구독) 목록 (로그인 시) |
| **API** | `POST /public/api/route/search.php` (JSON: from, to, include_shuttle) | 경로 검색 (페이지 이동 없음) |
| **기존** | `GET /public/api/route/suggest_stops.php?q=` | 정류장 자동완성 (route_autocomplete.js) |
| **테이블** | `app_alert_events` | 이슈 (id, event_type, title, body, route_label, published_at, created_at) |
| **테이블** | `app_subscriptions` | 구독 (user_id, target_type='route', target_id, updated_at) |
| **PHP 함수** | `app/inc/route/route_finder.php`: `route_finder_resolve_stop`, `route_finder_search`, `route_finder_stop_display_label`, `route_finder_stops_summary` | 경로 검색 API에서 사용 |

## 2) 확인 필요 사항 및 폴백

- **app_banners 테이블**  
  - 확인 필요: 스키마에 없음.  
  - 폴백: `GET /api/home/banners.php` 스텁으로 `{ ok: true, items: [] }` 반환, 프론트는 빈 목록/스켈레톤 처리.

- **has_shuttle (이슈)**  
  - 확인 필요: `app_alert_events`에 `has_shuttle` 컬럼 없음.  
  - 폴백: `route_label`이 있으면 `has_shuttle: true`로 파생 (issues.php). DB에 컬럼 추가 시 전환 가능.

- **Issue 스키마 (관리자 수정 가능 전제)**  
  - API가 반환하는 최소 필드: id, title, summary, scope_label, scope_type, severity, updated_at, has_shuttle, (body, route_label, published_at, created_at).  
  - severity/scope_type: DB 컬럼 없음 → 현재 scope_label=route_label\|event_type, severity='info' 고정.  
  - Top3 선정: publish_status=published(published_at IS NOT NULL), created_at DESC, LIMIT 10 (프론트에서 Top3 표시).

- **경로 검색 API base**  
  - `GILAIME_API_BASE`가 `/public`을 포함하지 않을 경우, home_map.js에서 `/api/...` 요청 시 자동으로 `base + '/public'`을 붙여 요청.

## 3) 수동 테스트 체크리스트

| # | 단계 | 기대 | PASS/FAIL |
|---|------|------|-----------|
| 1 | 홈 접속 | 시트가 half로 보임 |  |
| 2 | 시트를 위로 드래그 | half → full |  |
| 3 | 시트를 아래로 드래그 | full → half → collapsed |  |
| 4 | 검색 필 클릭 | 검색 오버레이 열림, 시트는 드래그 불가 |  |
| 5 | 오버레이 닫기 | 닫힘, 포커스가 검색 필로 복귀, 시트 다시 드래그 가능 |  |
| 6 | 이슈 카드 클릭 | 홈 유지, 시트 full + 이슈 상세 |  |
| 7 | 이슈 상세에서 "길찾기 시작" | 홈 유지, 길찾기 탭으로 전환, 시트 full |  |
| 8 | FAB 또는 "길찾기 시작" 클릭 | 홈 유지, 길찾기 탭 full, 출발 입력에 포커스 |  |
| 9 | 출발/도착 입력 후 검색 | 결과가 시트 내 목록에 표시 |  |
| 10 | 경로 결과 항목 클릭 | 지도에 폴리라인 스텁 표시(또는 로그) |  |
| 11 | 탭만 전환(이슈↔경로) | 시트 높이 유지(half면 half, full이면 full) |  |
| 12 | 이슈 상세에서 "임시셔틀 적용" 토글 | 셔틀 포함 체크 반영, 출발/도착 있으면 경로 재검색 |  |

**작업 완료 후 확인용 스크린샷 2장**

1. 이슈 카드 클릭 직후: 시트 full + 상세 패널(헤더/본문/경로 보기·임시셔틀 CTA) 노출.
2. "길찾기 시작" 클릭 직후: 경로 탭으로 전환, 페이지 이동 없음, 출발지 포커스.

---

**변경 파일 요약**

- `public/user/home.php`: DOM 계약 ID, 검색 오버레이, 이슈/경로 패널, 길찾기/이슈 네비게이션 제거(인페이지 전환)
- `public/assets/js/home_map.js`: 단일 `setUiState` 기반 상태 머신, 데이터 로더, 경로 검색 연동
- `public/assets/css/04_shell_overlays.css`: 검색 오버레이 스타일
- `public/assets/css/08_adapter_home.css`: 경로 폼/결과/이슈 상세 글루
- `public/api/home/issues.php`, `banners.php`, `my_routes.php` 신규
- `public/api/route/search.php` 신규
