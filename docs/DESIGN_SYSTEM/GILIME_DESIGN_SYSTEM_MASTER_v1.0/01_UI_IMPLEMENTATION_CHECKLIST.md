# 01_UI_IMPLEMENTATION_CHECKLIST — GILIME v1.0 (Home-first)

## Scope (FACT)
- Target: `public/user/home.php`
- CSS chain loaded (FACT): `00_reset.css` → `01_tokens.css` → `02_typography.css` → `03_shell_map.css` → `04_shell_overlays.css` → `05_components_core.css` → `06_components_route.css` → `07_components_issue.css` → `08_adapter_home.css`
- Legacy fallback (FACT): `gilaime_ui.css` link exists but commented out (rollback only)

## 목표
- “네이버 지도 패턴”을 1:1로 참고하되, Gilime 도메인(이슈/임시셔틀/경로/구독)에 맞게 UI 동작을 체계적으로 정리
- 기능 추가(과거 AI로 억지 구현)보다 **UI 기준/컴포넌트 규칙/토큰 규칙**을 먼저 고정

---

## A. Home Map Shell (지도/상단/오버레이/바텀시트)

### A1. Map Canvas
- [ ] `#g-home-map`이 viewport를 채운다. (스크롤이 아니라 지도 위에 UI가 떠야 함)
- [ ] 로딩 레이어 `#g-home-map-loading`이 지도 위에 표시되고, map ready 후 숨김 처리된다.
- [ ] 지도 위 UI는 `pointer-events` 정책이 충돌하지 않는다.
  - 원칙: top container는 `pointer-events:none`, 하위 버튼/입력은 `pointer-events:auto`

### A2. Top Search Bar (네이버 패턴 기준)
- [ ] 검색바는 “지도 위 floating pill” 형태로 보인다.
- [ ] 검색바 전체 클릭 시 “검색 오버레이”가 열린다.
- [ ] 우측 위치 버튼(트래킹)은 독립 클릭 가능, hover/focus 상태가 있다.

### A3. Filter Chips (Layer/Mode)
- [ ] 칩은 한 줄 우선, 화면 폭 부족 시 줄바꿈 허용 여부를 정한다(현재는 1줄 가정).
- [ ] active 상태 표현(테두리/인디케이터)은 토큰 기반으로만 처리한다.
- [ ] disabled 상태는 시각적으로 구분되며 클릭 불가.

### A4. Issue Strip Banner (Home top)
- [ ] 이슈가 있으면: count + top issue title이 1줄로 표시된다.
- [ ] 이슈가 없으면: muted 스타일로 “이슈 0”이 표시된다.
- [ ] 클릭 시 이슈 상세/목록으로 이동한다.

---

## B. Search Overlay (향후 확장 포함, 지금은 구조만 고정)

### B1. Overlay Base
- [ ] overlay는 `display:none` + `aria-hidden=true`로 시작하고, 트리거로 열린다.
- [ ] 상단 닫기 버튼, 검색 input, submit 버튼이 존재한다.

### B2. Recent Searches
- [ ] “최근 검색어” 영역은 비어도 레이아웃이 깨지지 않는다.
- [ ] “전체 삭제”는 UX 상 확인/토스트 정책을 추후 결정한다.

### B3. Route Input Panel
- [ ] 출발/도착 input은 autocomplete dropdown 구조를 공유한다.
- [ ] submit 버튼은 입력 유효성에 따라 disabled/enabled가 전환된다.

---

## C. Bottom Sheet (Home core pattern)

### C1. States (LOCK 선언)
- [ ] collapsed / half / full 3상태를 기준으로 한다.
- [ ] “이슈 없어도 full은 빈화면 유지” 원칙을 유지한다.
- [ ] 내비게이션과 바텀시트 사이에 빈 공간이 생기지 않는다(특히 iOS safe-area 고려는 WORK 항목).

### C2. Handle
- [ ] handle은 “드래그 시작점”이며 클릭으로 토글 동작을 제공할지 결정한다.
- [ ] handle만 남는 collapsed 상태에서도 터치 영역이 충분해야 한다.

### C3. Tabs (Issue / Route)
- [ ] 탭 UI는 상단 고정 + active 인디케이터 1개(underline).
- [ ] 탭 전환은 패널 전환만 수행(지도/오버레이 상태를 함부로 바꾸지 않는다).

---

## D. Issue Panel (Home bottom sheet - Issue tab)

### D1. Top3 list
- [ ] 1번(Featured) 카드와 2~3번 카드의 시각적 위계를 유지한다.
- [ ] 카드 구성: rank / tag / thumb-caption / title / summary
- [ ] summary는 길면 줄임 처리(ellipsis) 정책을 통일한다.

### D2. CTA Row
- [ ] “전체 이슈 보기 / 공지·이벤트 / 길찾기 시작”이 존재한다.
- [ ] 버튼 크기/간격/정렬 규칙을 컴포넌트 규칙으로 고정한다.

---

## E. Route Panel (Home bottom sheet - Route tab)

### E1. Input
- [ ] 출발/도착 입력 + “경로 찾기” 버튼이 정상 동작한다.
- [ ] 입력 UI는 “오버레이 route input”과 스타일/동작을 가능한 한 공유한다(중복 최소화).

### E2. Recommendation List
- [ ] 추천 경로 버튼 클릭 시 지도에 pan/marker 등 반응이 발생한다(지도 JS 연결).
- [ ] 추천 경로 항목은 title/eta/distance 최소 정보를 제공한다.

### E3. Saved Routes
- [ ] 저장된 경로 리스트는 비어도 레이아웃 안정.
- [ ] 항목 클릭 시 my_routes로 이동(후속에서 상세로 확장 가능).

---

## F. 품질/운영 체크 (Token enforcement)
- [ ] adapter css에서 HEX/RGBA 직접값이 없어야 한다.
- [ ] “px 라운드 값”은 토큰 사용으로 바꿀 수 있으면 바꾼다(단, pill=999px는 예외 허용).
- [ ] 변경 전/후 스크린샷 2장(Desktop 1366+ / Mobile 375)을 logs에 남긴다(향후).

---

## 확인 필요 (현재 증거 부족)
- `home.php`에서 `$mainClass`/`g-home-map-page`가 실제로 선언되고 있는지 확인 필요.
  - 대체 확인 커맨드(권장):
    - `Select-String -Path "public\user\home.php" -Pattern "mainClass|g-home-map-page|g-home-map-shell"`
    - `Select-String -Path "public\user\home.php" -Pattern "g-home-bottom-sheet|g-search-overlay"`