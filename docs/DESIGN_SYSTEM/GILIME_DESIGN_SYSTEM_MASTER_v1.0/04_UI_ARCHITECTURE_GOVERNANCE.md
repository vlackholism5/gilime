# 04_UI_ARCHITECTURE_GOVERNANCE — GILIME v1.0 (LOCK)

## 목적
- “과거 AI로 억지 구현된 UI”를 기능별로 뜯어고치기 전에,
  UI가 어디서 로드되고 어떤 규칙으로 바뀌는지 거버넌스부터 고정한다.

---

## 1) 로드 체인 거버넌스 (LOCK)

### 1.1 CSS 로드 순서 (FACT)
- `app/inc/design_system_css.php`의 `design_system_css_links($with_leaflet_guard)`가 아래 순서로 링크 출력. 각 페이지는 이 함수를 require 후 head에서 호출.
  - 00_reset → 01_tokens → 02_typography → 03_shell_map → 04_shell_overlays → 05_components_core → 06_components_route → 07_components_issue → 08_adapter_home (필요 시 leaflet_guard)

### 1.2 공통 로드 (FACT)
- User/Admin 모든 페이지는 `design_system_css_links(false)` 또는 HOME만 `design_system_css_links(true)`로 00~08(+ leaflet_guard) 체인을 로드한다.
- `gilaime_ui.css`는 사용 중단(레거시 보관용 `_legacy`만 유지).

---

## 2) 페이지별 adapter 정책 (LOCK)

### 2.1 원칙
- 페이지는 adapter를 1개만 가진다.
  - 예: HOME = `08_adapter_home.css`
- “페이지 2개 이상에서 공통으로 쓰이는 스타일”은 05~07로 승격한다.
- adapter는 “레이아웃 glue”만 담당한다.

### 2.2 새 페이지 추가 시 규칙
- 새 페이지가 생기면:
  - `08_adapter_<page>.css`를 추가
  - `user_layout_start.php`에서 조건부 로드(권장) 또는 전체 로드(단순) 중 하나를 선택
- 단, 현재는 단순화를 위해 전체 로드(00~08) 유지 가능
  - 조건부 로드는 WORK에서 검토

---

## 3) 아이콘(SVG) 거버넌스 (LOCK)

### 3.1 사실(Fact)
- `public/assets/icons/gilaime_nav.svg` 파일이 존재하고, `<use href="...#icon-...">` 방식으로 사용 중
- 아이콘은 CSS가 아니라 “asset + use 참조”이므로, CSS 리팩터링과 분리해서 관리해야 한다.

### 3.2 원칙(LOCK)
- 페이지에서 아이콘을 “개별 SVG 파일로 직접 삽입”하는 패턴 금지(혼재 방지)
- 원칙적으로 sprite 방식(`gilaime_nav.svg#icon-*`)만 사용
- icon id 네이밍은 `icon-<semantic>`로 통일

---

## 4) 운영 규칙(LOCK)

### 4.1 토큰 규칙
- HEX/RGBA 직접값 금지 (02 문서 준수)

### 4.2 검증 로그
- UI 관련 커밋은 최소:
  - `Select-String` 검사 결과(HEX/RGBA) 0
  - 로드 체인 변경 여부(레이아웃 start diff)
  를 남긴다.

### 4.3 “네이버 패턴 흡수” 방식
- 한번에 완벽 구현 금지
- 우선순위:
  1) Home top bar / chips / banner
  2) bottom sheet 상태/탭
  3) issue cards
  4) route input + result list
- 각 단계는 “UI 동작 정의 → 컴포넌트 구조 승격 여부 판단 → CSS 최소 수정”으로 진행

---

## 확인 필요 (현재 증거 부족)
- `public/user/home.php`에서 `$mainClass='g-home-map-page'`가 실제 존재하는지:
  - 사용자의 `Select-String` 명령 결과가 0이므로, 파일 경로/문자열이 다를 가능성 있음.
  - 다음 명령으로 재확인 권장:
    - `Select-String -Path "public\user\home.php" -Pattern "mainClass|g-home-map-page|g-home-map-shell|g-home-bottom-sheet"`

---

## LOCK — 3rd Party Stability Rules (Leaflet & Global Reset Protection)

### LOCK-01 — Leaflet must not inherit global img constraints
Rule:
- No global CSS may alter map tile layout.
- Leaflet tiles must ignore `img { max-width:100% }`.

Required CSS:
```css
.leaflet-container img {
  max-width: none !important;
}
```

### LOCK-02 — Map canvas must clip overflow
Rule:
- Map container must prevent tile leakage.
- Map canvas must be isolated via positioning and overflow control.

Required CSS:
```css
#g-home-map,
.leaflet-container {
  overflow: hidden;
}
```

### LOCK-03 — SVG Icon Sizing is mandatory
Rule:
- All SVG icons must have enforced dimensions.
- No SVG should rely on intrinsic size.

Required CSS:
```css
.g-icon-svg {
  width: 20px;
  height: 20px;
  display: inline-block;
  flex: 0 0 auto;
}
```

### LOCK-00 — Leaflet core CSS/JS load order (MUST)
- Rule:
  - Leaflet official CSS must be loaded (no partial copy).
  - Load order must be: leaflet.css → our CSS bundle → leaflet.js → home_map.js
- Validation checklist:
  - DevTools: .leaflet-tile computed style includes position:absolute
  - Network: leaflet.css returns 200 OK

### LOCK-04 — Protect Leaflet layout primitives from global reset
- Rule:
  - Global CSS must not override Leaflet primitives’ position/transform/display/overflow.
  - Apply minimal defensive overrides only for critical selectors.
- Required CSS:
```css
.leaflet-pane, .leaflet-tile, .leaflet-marker-icon, .leaflet-marker-shadow, .leaflet-tile-container, .leaflet-pane > svg, .leaflet-pane > canvas, .leaflet-zoom-box, .leaflet-image-layer, .leaflet-layer {
  position: absolute;
  left: 0;
  top: 0;
}
```

### LOCK-05 — Map height contract (Home shell)
- Rule:
  - #g-home-map must have non-zero computed height and fill its parent.
  - Parent (.g-home-map-shell) must define a sizing context (flex:1 + min-height:0 is allowed).
- Validation checklist:
  - computed height > 0 for #g-home-map
  - no scroll-leaking tiles
```