# G1-HOME Bottom-Sheet–Driven Flows — QA Checklist

## Mission
Convert page-based flows into bottom-sheet–driven flows (Naver Map–like). Home remains the main surface; content switches inside the bottom sheet. My Page / Settings use a side drawer.

---

## Manual QA Checklist

### 1. First load — Issue/Route tabs (home_tabs)
- [ ] **1.1** 첫 로드 시 바텀시트에 **이슈** / **경로** 두 탭이 보인다.
- [ ] **1.2** 기본 선택 탭은 **이슈**이다.
- [ ] **1.3** 이슈 탭에서 이슈 리스트(또는 스켈레톤)가 보인다.
- [ ] **1.4** 경로 탭으로 전환 시 구독 노선·최근 경로 영역이 보인다.

### 2. Search → Place View
- [ ] **2.1** 상단 검색바(장소, 주소, 역 검색) 클릭 시 검색 오버레이가 열린다.
- [ ] **2.2** 검색어 입력 시 자동완성 드롭다운이 노출된다.
- [ ] **2.3** 자동완성에서 **한 건 선택** 시:
  - 오버레이가 닫힌다.
  - 지도가 해당 장소로 이동·마커가 표시된다.
  - **바텀시트가 Place View로 전환**되고, 시트는 half 정도로 유지된다.
- [ ] **2.4** Place View에 장소명과 **「길찾기 (현재 위치 → 이 장소)」** 버튼이 보인다.

### 3. Place View → Route View (no page navigation)
- [ ] **3.1** Place View에서 **「길찾기」** 버튼 클릭 시:
  - **페이지 이동 없이** 바텀시트만 **Route View**로 전환된다.
- [ ] **3.2** Route View에 출발(기본) → 도착(선택한 장소) 요약이 보인다.
- [ ] **3.3** 경로 검색이 실행되고, 결과 목록이 시트 내에 표시된다(또는 “경로 검색 중…” 후 결과/빈 상태).

### 4. Route select → map + route_detail
- [ ] **4.1** Route View의 경로 결과 목록에서 **한 경로 선택** 시:
  - 바텀시트가 **route_detail** 뷰로 전환된다.
- [ ] **4.2** 지도에 해당 경로가 **폴리라인(또는 스텁)**으로 그려진다.
- [ ] **4.3** route_detail 뷰에 경로 제목 등 요약이 보인다.

### 5. Back to home_tabs
- [ ] **5.1** Place / Route / Route detail 뷰에서 **「뒤로」** 버튼 클릭 시 **home_tabs**(이슈/경로 탭)로 복귀한다.
- [ ] **5.2** 복귀 후 이슈·경로 탭과 기존 콘텐츠가 정상 표시된다.

### 6. Side drawer (My Page / Settings)
- [ ] **6.1** 상단 좌측 **「메뉴」** 버튼 클릭 시 **사이드 드로어**가 열린다(왼쪽에서 패널 슬라이드, 배경 딤).
- [ ] **6.2** 드로어에서 **닫기** 또는 **배경 클릭** 시 드로어가 닫힌다.
- [ ] **6.3** 드로어가 열려 있는 동안 **바텀시트·지도와의 상호작용이 차단**된다(pointer-events, body.is-drawer-open).
- [ ] **6.4** 「내 경로」「설정」 링크 클릭 시 해당 페이지로 이동한다(설정 페이지 미구현 시 404 가능).

### 7. Contracts (no regression)
- [ ] **7.1** 지도 초기화: 첫 로드 시 지도가 정상 표시·줌/패닝 동작한다.
- [ ] **7.2** 오버레이 게이팅: 검색 오버레이가 열린 동안 지도·바텀시트는 클릭 불가(pointer-events).
- [ ] **7.3** 바텀시트 드래그: 핸들 드래그로 collapsed ↔ half ↔ full 전환이 된다.
- [ ] **7.4** 하단 네비: **홈**에서 「이슈」「대중교통」 클릭 시 **페이지 이동 없이** 시트 내 탭만 이슈/경로로 전환된다.

---

## Notes
- 경로 검색 API는 출발지 문자열(예: “금천구 가산동”)을 정류장으로 해석하지 못하면 결과가 비어 있을 수 있음. 이 경우 Route View에 “검색 결과가 없습니다” 등이 표시되면 정상 동작으로 간주.
- 설정 페이지(`settings.php`)가 없으면 「설정」 링크는 404 가능. 드로어 진입점 제공이 목표.
