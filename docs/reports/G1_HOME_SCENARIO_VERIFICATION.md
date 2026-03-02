# 길찾기 시나리오 01 — 구현 일치 검증

문서 기준: 유저 시나리오 길찾기 01 + 길라임 Home UI 상태 머신 설계안

---

## 1. 시나리오 흐름 vs 구현

### Scenario 01 — 홈 진입

| 요구 | 구현 | 일치 |
|------|------|:----:|
| 지도 Full 영역 | `#g-home-map` 항상 DOM 유지, Layer 0 | ✅ |
| 상단 고정 검색창 | `#g-home-top` / `#g-home-search-trigger` fixed | ✅ |
| Bottom Sheet = half 기본 | `init()`에서 `setUiState({ sheet_state: 'half' })` + 시트 기본 `is-half` | ✅ |
| 지도 인터랙션 가능 | overlay 닫힌 상태에서 `#g-home-map`에 pointer-events 차단 없음 | ✅ |
| 배너/이슈/추천 = Sheet 내부 | 이슈 Top3·경로 탭 모두 `#g-home-bottom-sheet` 내부 | ✅ |

**구조:** Layer 0 Map → Layer 1 Top Search Bar → Layer 2 Bottom Sheet (half) ✅

---

### Scenario 02 — 검색창 터치

| 요구 | 구현 | 일치 |
|------|------|:----:|
| 검색창 탭 → Overlay 등장 | `#g-home-search-trigger` click → `setUiState({ overlay_open: true })` | ✅ |
| body scroll lock | `body.is-overlay-open { overflow: hidden }` (04_shell_overlays.css) | ✅ |
| Bottom Sheet 입력 비활성 | `body.is-overlay-open #g-home-bottom-sheet { pointer-events: none }` | ✅ |
| 지도 비인터랙션 | `body.is-overlay-open #g-home-map { pointer-events: none }` | ✅ |
| 최근검색/추천 리스트 | `#g-home-search-overlay` 내부 `#g-search-recent`, `#g-search-route-panel` (출발/도착 입력) | ✅ |

**상태:** `overlay_open=true` → sheet·map 모두 CSS로 비활성 (전역 body pointer-events 미사용) ✅

---

### Scenario 03 — 출발/도착 입력 → 결과 선택

| 요구 | 구현 | 일치 |
|------|------|:----:|
| 자동완성 리스트 | `route_autocomplete.js` + `#g-route-from` / `#g-route-to` (오버레이·시트 둘 다) | ✅ |
| 결과 확정(검색) 시 overlay 닫힘 | 오버레이 내 "길찾기" → `setUiState({ overlay_open: false, sheet_state: 'full', route_mode: true, tab: 'route' })` | ✅ |
| Sheet full 전환 | `sheet_state: 'full'` → detents `applyState('full')` | ✅ |
| 경로 리스트 렌더링 | `submitRouteSearch()` → `renderRouteResults()` → `#g-route-result-list` | ✅ |
| 지도 경로 그리기 | 결과 항목 클릭 → `drawRouteStub(route)` (폴리라인 스텁) | ✅ |

**전이:** overlay_open true→false, sheet_state half→full, route_mode true, ROUTE_READY 시 route layer draw ✅

---

### Scenario 04 — Bottom Sheet 드래그

| 요구 | 구현 | 일치 |
|------|------|:----:|
| 위로 드래그 → half→full | `bottom_sheet_detents.js` (velocity + ty 기반 스냅) | ✅ |
| 아래로 드래그 → half→collapsed | 동일 detents | ✅ |
| collapsed 시 핸들만 노출 | `collapsedVisible`(64px), `is-collapsed` 클래스 | ✅ |
| full 시 지도 최소 영역 유지 | fullRatio 0.86, 시트만 확장 | ✅ |
| 지도·시트 사이 빈 공간 없음 | 시트 `bottom: 0`, `padding-bottom: env(safe-area-inset-bottom)` | ✅ |
| transition 부드럽게 | `transition: transform 250ms ease-out` | ✅ |

---

## 2. 네이버 구조 핵심 UX 패턴

| 패턴 | 구현 | 일치 |
|------|------|:----:|
| Map First (지도 위 Overlay) | 지도 DOM 유지, 오버레이/시트는 fixed overlay | ✅ |
| Bottom Sheet 3단 (collapsed/half/full) | detents + `is-collapsed` / `is-half` / `is-full` | ✅ |
| 단일 상태 관리 | `setUiState({ overlay_open, sheet_state, route_mode })` 단일 진입점 | ✅ |

---

## 3. UI Contract (상태 정의서)

| 필드 | 구현 | 비고 |
|------|------|------|
| overlay_open | `UI.overlay === 'open'` | setUiState에서 overlay_open으로 설정 |
| sheet_state | `UI.sheet` ('collapsed'\|'half'\|'full') | setUiState에서 sheet_state/sheet로 설정 |
| map_interactive | 별도 필드 없음 | `!overlay_open` 시 CSS로 활성 (pointer-events 미차단) |
| sheet_interactive | 별도 필드 없음 | `!overlay_open` 시 CSS로 활성 |
| route_mode | `UI.route_mode` | 경로 탭 진입/제출 시 true, 이슈 탭 시 false |
| issue_context_id | `UI.issueSelected` | 이슈 상세 진입 시 설정 |

---

## 4. 전이 규칙 (고정 계약)

| 규칙 | 구현 | 일치 |
|------|------|:----:|
| HOME_IDLE 진입 시 sheet_state='half' 강제 | init()에서 `setUiState({ overlay_open: false, sheet_state: 'half', route_mode: false })` | ✅ |
| 지도 DOM unmount 금지 | home.php에서 #g-home-map 제거 없음 | ✅ |
| SEARCH_OVERLAY 시 sheet/map 비활성 | body.is-overlay-open + pointer-events 스코프 제한 | ✅ |
| ROUTE_RESULT 진입 시 sheet_state='full', route_mode=true | 오버레이 제출·길찾기 시작 시 setUiState에 sheet_state:'full', route_mode:true | ✅ |
| body 전역 pointer-events 금지 | 조건부 class `body.is-overlay-open` 으로만 차단 | ✅ |
| safe-area 고려 | `#g-home-bottom-sheet`에 `padding-bottom: env(safe-area-inset-bottom)` | ✅ |

---

## 5. 단일 진입점 포맷

- **요구:** 모든 전이가 `setUiState({ overlay_open?, sheet_state?, route_mode? })` 형태로만 수행.
- **구현:** overlay 표시/숨김, body class, sheet class, tab/패널 활성은 모두 setUiState 내부에서만 처리. 드래그 상태는 detents 모듈이 ty/velocity로 결정한 뒤 `applyState` 호출로 반영. ✅

---

## 6. 결론

- **시나리오 01~04:** 요구한 흐름과 상태 전이가 현재 구현과 일치합니다.
- **상태 머신 설계안:** HOME_IDLE / SEARCH_OVERLAY / ROUTE_RESULT 및 시트 3단, overlay 시 map·sheet 비활성 규칙이 반영되어 있습니다.
- **보완 반영 사항:** ROUTE_RESULT 진입 시 `route_mode: true` 명시 및 경로 탭↔이슈 탭 전환 시 route_mode 동기화를 추가했습니다.

위 검증 기준으로 **“아래 사항하고 맞게 작업되었나요?” → 예, 맞게 작업되어 있습니다.**
