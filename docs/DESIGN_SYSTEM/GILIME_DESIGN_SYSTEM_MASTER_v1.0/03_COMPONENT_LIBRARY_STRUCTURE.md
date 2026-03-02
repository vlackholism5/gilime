# 03_COMPONENT_LIBRARY_STRUCTURE — GILIME v1.0 (LOCK)

## 목적
- 길라임 UI를 “임의 스타일 조합”이 아닌
  컴포넌트 단위 구조로 강제한다.
- 모든 UI는:
  1) Token 기반
  2) Core → Components → Adapter 순서
  를 반드시 따른다.

---

# 1. 디렉토리 구조 (Frontend 기준)

public/assets/

  css/
    00_reset.css
    01_tokens.css
    02_typography.css
    03_shell_map.css
    04_shell_overlays.css
    05_components_core.css
    06_components_route.css
    07_components_issue.css
    08_adapter_home.css

  icons/
    gilaime_nav.svg  (sprite only)

  js/
    home_map.js
    route_autocomplete.js
    ...

---

# 2. CSS 계층 구조 규칙 (LOCK)

## 2.1 Layer 정의

Layer 0 — Reset
- 브라우저 초기화

Layer 1 — Tokens
- 색상 / spacing / radius / z-index 등
- 디자인 시스템의 “유일한 정의 지점”

Layer 2 — Typography
- 폰트 / weight / line-height

Layer 3 — Shell
- 지도 레이아웃
- 오버레이
- 바텀시트 구조

Layer 4 — Components
- Button
- Chip
- Card
- Tab
- Banner
- RouteCard
- IssueCard

Layer 5 — Adapter
- 페이지별 glue
- 구조 재배치만 허용

---

# 3. 컴포넌트 카테고리 정의

## 3.1 Core Components (05_components_core.css)

### Button

Class:
- .g-btn
- .g-btn--primary
- .g-btn--secondary
- .g-btn--ghost

규칙:
- height: 48px
- border-radius: var(--r-md)
- background는 반드시 var(--color-primary) 등 토큰 사용

금지:
- inline style
- HEX 직접 사용

---

### Chip

Class:
- .g-chip
- .g-chip--active
- .g-chip--disabled

규칙:
- radius: var(--r-pill)
- padding: spacing 토큰 사용

---

### Card

Class:
- .g-card
- .g-card--elevated (shadow 강화)
- .g-card--interactive (hover 시 surface-weak, 클릭 가능)
- .g-card--disabled (opacity + pointer-events: none)

규칙:
- border-radius: var(--r-lg)
- background: var(--surface)
- .card.g-card .card-body 패딩: var(--sp-4)

---

### Page structure (Apple HIG / Material hierarchy)

Class:
- .g-page-head (제목 + .helper 보조문)
- .g-page-header-row (flex, 제목과 액션 나란히)
- .helper, .text-muted-g (보조 텍스트, var(--muted))

---

### Table (Material data table / 네이버 리스트)

Class:
- .table.g-table (Bootstrap .table와 병행)
- .table.g-table.g-table-dense (패딩 축소)
- thead th / tbody td 토큰 색·패딩
- tbody tr:hover → var(--surface-weak)

---

### Form (Material / Apple form controls)

Class:
- .g-form-group, .g-label, .g-input, .g-hint
- .g-input--error (에러 테두리)
- .g-form-inline (flex wrap gap)
- .g-form-file-input
- 터치 타깃 min-height 44px, :focus-visible 링 var(--brand-ring)

---

### Empty state (Apple / Material empty pattern)

Class:
- .g-empty-state (중앙 정렬, min-height 200px)
- .g-empty-state__icon, .g-empty-state__title, .g-empty-state__desc, .g-empty-state__action

---

### Loading

Class:
- .g-loading-spinner (회전 원)
- .g-skeleton, .g-skeleton--text, .g-skeleton--line
- prefers-reduced-motion 시 애니메이션 비활성

---

### Interaction states (08_INTERACTION_STATE_SYSTEM 정합)

- :focus-visible → outline 2px var(--brand), offset 2px
- :disabled / .g-card--disabled → opacity 0.6, pointer-events: none
- 입력 포커스 시 outline 대신 box-shadow 링 사용 가능 (.g-input:focus-visible)

---

## 3.2 Route Domain Components (06_components_route.css)

### Route Input Panel

Class:
- .g-route-input
- .g-route-field
- .g-route-submit

규칙:
- Typography는 02_typography.css 기준
- disabled 상태 명확히 표현

---

### Route Card

Class:
- .g-route-card
- .g-route-time
- .g-route-meta
- .g-route-badge

구성:
- title
- eta
- distance
- badge (셔틀/환승)

---

## 3.3 Issue Domain Components (07_components_issue.css)

### Issue Banner

Class:
- .g-issue-banner
- .g-issue-banner--error
- .g-issue-banner--warning
- .g-issue-banner--info

규칙:
- 지도 위 과도한 강조 금지
- 배경색은 토큰 기반

---

### Issue Card

Class:
- .g-issue-card
- .g-issue-rank
- .g-issue-title
- .g-issue-summary

규칙:
- Featured(1위)는 modifier class로 처리
- ellipsis 정책 통일

---

# 4. Shell Components (03,04 레이어)

## 4.1 Map Shell

ID:
- #g-home-map
- .g-home-map-shell

규칙:
- overflow: hidden
- height > 0 보장

Leaflet LOCK 준수 (04_UI_ARCHITECTURE_GOVERNANCE 참조)

---

## 4.2 Bottom Sheet

Class:
- .g-bottom-sheet
- .g-bottom-sheet--collapsed
- .g-bottom-sheet--half
- .g-bottom-sheet--full

상태는 JS에서 class toggle 방식만 허용

애니메이션:
- 250ms ease-out

---

# 5. Adapter 규칙 (08_adapter_home.css)

허용:
- 레이아웃 정렬
- gap 조정
- 페이지별 구조 보완

금지:
- 새로운 버튼 시스템 생성
- 새로운 카드 시스템 생성
- 색상 직접 정의
- radius 직접 정의

Adapter는 반드시
Core/Components를 조합만 한다.

---

# 6. 아이콘 시스템 (LOCK)

- sprite 방식만 허용
- <use href="gilaime_nav.svg#icon-xxx">
- 개별 svg 파일 inline 삽입 금지
- .g-icon-svg 클래스 강제 사용

---

# 7. 컴포넌트 생성 절차 (CTO 승인 프로세스)

새 UI 필요 시:

1. Adapter에서 먼저 만들지 않는다.
2. 공통 사용 가능 여부 판단
3. components_core 또는 domain으로 승격
4. 토큰만 사용
5. CHECKLIST 통과 후 merge

---

# 8. Merge Gate (강제)

PR 통과 조건:

- HEX 검색 0건
- RGBA 검색 0건
- 44px 미만 터치 없음
- bottom-sheet radius 위반 없음
- sprite 외 icon 없음

---

# 9. 장기 확장 고려

향후 SPA 전환 시:

- 이 구조는 React/Vue 컴포넌트 단위로 매핑 가능
- Token JSON → Theme 객체로 변환 가능

현재는 PHP + Vanilla 기준 최적 구조

---

# LOCK 선언

이 문서는
길라임 UI 구조의 “컴포넌트 헌법”이다.

임의 스타일 추가는 허용하지 않는다.