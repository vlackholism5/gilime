# [G1-HOME] 실제 DOM 계약 및 작업지시서 매핑

작업지시서 "Minimal Diff, PASS 계약"에 따른 **실제 repo DOM** 위치와 ID 매핑.  
Cursor 패치 시 이 문서의 ID/구조를 기준으로 적용한다.

---

## 1. 실제 DOM 구조 (home.php 기준)

### 1.1 검색 트리거 · Topbar

| 작업지시서 ID | 실제 DOM | 위치 (대략) |
|---------------|----------|-------------|
| `#g-home-topbar` | **없음** (상단 전체는 `#g-home-top` 사용) | — |
| `#g-home-search-trigger` | **있음** `#g-home-search-trigger` | home.php 134행 근처 |

**실제 마크업 (요지):**

```html
<div id="g-home-top" class="g-home-map-top">
  <div class="g-home-searchbar-wrap">
    <button type="button" id="g-home-search-trigger" class="g-home-searchbar" ...>
      <svg ...></svg>
      <span id="g-home-search-pill-label">금천구 가산동</span>
    </button>
    ...
  </div>
  <div id="g-home-chips" class="g-home-filter-chips">행사 / 파업 / 최신이슈 1건</div>
</div>
```

- **검색 트리거**: `#g-home-search-trigger` (클릭 시 overlay open).
- Topbar 역할은 `#g-home-top`이 담당. 작업지시서의 `#g-home-topbar`는 `#g-home-top`으로 매핑해 사용 가능.

---

### 1.2 Overlay (검색)

| 작업지시서 ID | 실제 DOM | 비고 |
|---------------|----------|------|
| `#g-home-search-overlay` | **있음** | 154행 |
| `#g-home-overlay-close` | **있음** | 156행 |

**실제 마크업 (요지):**

```html
<div id="g-home-search-overlay" class="g-search-overlay g-overlay" aria-hidden="true" role="dialog" aria-label="검색">
  <div class="g-search-overlay-inner">
    <button type="button" id="g-home-overlay-close" class="g-search-close" aria-label="검색 닫기">닫기</button>
    <div class="g-search-input-wrap">...</div>
    <div id="g-search-recent" class="g-search-recent"></div>
    <div id="g-search-route-panel" class="g-search-route-panel">출발/도착 입력</div>
  </div>
</div>
```

- Overlay open 시 `body.is-overlay-open` 적용.
- `04_shell_overlays.css` / `05_components_core.css`에서  
  `body.is-overlay-open #g-home-map`, `body.is-overlay-open #g-home-bottom-sheet` → `pointer-events: none` 적용됨 (PASS-02 충족).

---

### 1.3 Bottom Sheet

| 작업지시서 ID | 실제 DOM | 비고 |
|---------------|----------|------|
| `#g-home-bottom-sheet` | **있음** | 203행 |
| `#g-home-sheet-handle` | **있음** | 204행 (작업지시서의 `#g-sheet-handle`과 동일 역할) |
| `#g-sheet-tabs` | **있음** | 206행 (이슈/길찾기 탭) |

**실제 마크업 (요지):**

```html
<section id="g-home-bottom-sheet" class="g-home-bottom-sheet g-sheet is-half" aria-label="home bottom sheet">
  <div id="g-home-sheet-handle" class="g-home-sheet-handle g-sheet-handle" aria-label="시트 핸들"></div>
  <div id="g-sheet-tabs" class="g-home-main-tabs" role="tablist">이슈 | 길찾기</div>
  <div class="g-home-shuttle-cta-layer" id="g-home-shuttle-cta-layer">...</div>
  <div class="g-home-sheet-content">
    <section id="g-panel-issue" class="g-home-panel active" data-home-panel="issue">
      <h2 class="g-home-section-title">지금 이슈 Top3</h2>
      <div class="g-home-issue-list" id="g-home-issue-list">...</div>
      <div id="g-issue-detail">...</div>
      <div class="g-home-actions">...</div>
    </section>
    <section id="g-panel-route" class="g-home-panel" data-home-panel="route">
      <h2 class="g-home-section-title">경로 검색</h2>
      ...
      <div id="g-route-result-list" class="g-route-result-list"></div>
    </section>
    <!-- 아래 두 섹션은 작업지시서 Required IDs 충족용 추가 -->
    <h2 class="g-home-section-title">구독 노선</h2>
    <div id="g-home-subscriptions"></div>
    <h2 class="g-home-section-title">최근 경로</h2>
    <div id="g-home-recent"></div>
  </div>
</section>
```

---

### 1.4 이슈 카드 · 구독 · 최근 경로 컨테이너

| 작업지시서 ID | 실제 DOM | 비고 |
|---------------|----------|------|
| `#g-home-issue-top-grid` | **#g-home-issue-list** | 이슈 카드 그리드가 렌더되는 컨테이너. JS는 `#g-home-issue-list` 사용. |
| `#g-home-subscriptions` | **있음** (본 문서 반영 후) | 구독 노선 컨테이너 |
| `#g-home-recent` | **있음** (본 문서 반영 후) | 최근 경로 컨테이너 |

- **검증 스크립트**에서 “이슈 카드 컨테이너”를 찾을 때는 `#g-home-issue-list`를 사용하면 된다.

---

### 1.5 Map

| 작업지시서 ID | 실제 DOM |
|---------------|----------|
| `#g-home-map` | **있음** (124행) |

---

## 2. 상태 계약 (작업지시서 ↔ 실제 JS)

- 작업지시서: `overlay_open` (boolean), `sheet_state` ('collapsed'|'half'|'full').
- 실제 `home_map.js`: `UI.overlay` ('open'|'closed'), `UI.sheet` ('collapsed'|'half'|'full').
- `setUiState({ overlay_open: true })` → 실제로는 `setUiState({ overlay: 'open' })` 또는 `overlay_open: true`를 `UI.overlay = 'open'`으로 매핑해 사용 중.
- Sheet 상태는 `bottom_sheet_detents.js`의 `applyState(state)`로 `is-collapsed` / `is-half` / `is-full` 클래스 적용.

---

## 3. Verification 스크립트 (실제 ID 사용)

콘솔에 붙여넣어 실행. overlay on/off 각각에서 기대 결과 참고.

```js
(function () {
  const sheet = document.getElementById('g-home-bottom-sheet');
  const overlay = document.getElementById('g-home-search-overlay');
  const map = document.getElementById('g-home-map');
  const list = document.getElementById('g-home-issue-list'); // 이슈 카드 컨테이너 (spec의 g-home-issue-top-grid)
  if (!sheet || !overlay || !map) return { ok: false, reason: 'missing DOM' };

  const bodyOverlayOpen = document.body.classList.contains('is-overlay-open');
  return {
    ok: true,
    bodyOverlayOpen: bodyOverlayOpen,
    sheetClass: sheet.className,
    sheetState: sheet.dataset.sheetState || (sheet.classList.contains('is-full') ? 'full' : sheet.classList.contains('is-collapsed') ? 'collapsed' : 'half'),
    overlayHidden: overlay.getAttribute('aria-hidden'),
    overlayDisplay: getComputedStyle(overlay).display,
    mapPointerEvents: getComputedStyle(map).pointerEvents,
    sheetPointerEvents: getComputedStyle(sheet).pointerEvents,
    issueListId: list ? 'g-home-issue-list' : null,
    subscriptionsId: document.getElementById('g-home-subscriptions') ? 'g-home-subscriptions' : null,
    recentId: document.getElementById('g-home-recent') ? 'g-home-recent' : null
  };
})();
```

**예상 결과 (overlay 닫힌 상태)**  
- `bodyOverlayOpen: false`  
- `overlayHidden: "true"`, `overlayDisplay: "none"`  
- `mapPointerEvents: "auto"`, `sheetPointerEvents: "auto"`

**예상 결과 (overlay 연 상태)**  
- `bodyOverlayOpen: true`  
- `overlayHidden: "false"`, `overlayDisplay: "flex"`  
- `mapPointerEvents: "none"`, `sheetPointerEvents: "none"`

---

## 4. PASS 기준 대조 요약

| PASS | 내용 | 현재 구현 |
|------|------|-----------|
| PASS-01 | 진입 시 sheet_state='half', 지도 정상 | `is-half` 기본, detents 적용 |
| PASS-02 | Overlay open 시 map/sheet 비활성 | `body.is-overlay-open` + pointer-events: none (04/05) |
| PASS-03 | Sheet 3-state 드래그 (threshold 60px 등) | `bottom_sheet_detents.js` (옵션으로 threshold 조정 가능) |
| PASS-04 | 이슈 TOP 2열 그리드, 카드 제목/태그/즐겨찾기 | `#g-home-issue-list` + 08_adapter_home.css 그리드, escapeHtml 적용 |
| PASS-05 | Home load 시 issues(+ subscriptions) fetch, 이슈 선택 시 context 등 | home_map.js에서 issues fetch, setUiState(issueSelected) 등 |

---

## 5. 파일별 수정 포인트 (Minimal Diff)

- **home.php**: `#g-home-subscriptions`, `#g-home-recent` 추가(구독/최근 경로 섹션). 기존 ID/구조 유지.
- **home_map.js**: 상태 키를 `overlay_open` / `sheet_state`로 통일하거나, setUiState 내부에서 작업지시서 키를 현재 UI 키로 매핑. 데이터 플로우(loadHomeData, issue 선택 시 issue_context_id)는 기존 issues fetch와 연결.
- **04_shell_overlays.css**: 이미 `body.is-overlay-open` 시 map/sheet pointer-events none 적용됨. 유지.
- **08_adapter_home.css**: 이슈 그리드(.g-home-issue-grid, .g-issue-card)는 이미 2열 및 카드 스타일 적용. 작업지시서의 .g-issue-grid / .g-issue-card 클래스명이 다르면 선택자만 맞춰 주면 됨.

이 문서는 “실제 DOM에 맞춘” 작업지시서 보조 자료로 사용한다.
