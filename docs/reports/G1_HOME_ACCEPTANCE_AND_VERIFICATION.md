# G1-HOME — Naver Map 패턴 적용 Acceptance & Verification

## 1) 변경 파일 리스트

| 파일 | 변경 요약 |
|------|-----------|
| `public/user/home.php` | DOM 계약 ID: `g-home-search-trigger`, `g-home-search-overlay`→`g-home-search-overlay`, `g-search-close`→`g-home-overlay-close`, 시트 루트 `section`+`g-home-sheet-handle`, 닫기 버튼 텍스트 "닫기" |
| `public/assets/js/home_map.js` | `setUiState(next)`에 `overlay_open`/`sheet_state`/`route_mode` 지원, 명세 ID 사용(폴백 유지), 초기 `setUiState({ overlay_open: false, sheet_state: 'half', route_mode: false })` |
| `public/assets/css/04_shell_overlays.css` | `#g-home-search-overlay` 셀렉터, `body.is-overlay-open #g-home-map { pointer-events: none }`, `:root`에 `--sheet-collapsed`/`--sheet-half`/`--sheet-full`/`--topbar-h` |
| `public/assets/css/03_shell_map.css` | 시트 `padding-bottom: env(safe-area-inset-bottom)` (safe-area) |

---

## 2) PASS 조건별 충족 내역

### PASS-01: Default
- **Home 진입 직후 sheet_state = half 강제**  
  `init()` 내부에서 `setUiState({ overlay_open: false, sheet_state: 'half', route_mode: false })` 호출. 기존 `#g-home-bottom-sheet` 기본 클래스 `is-half` 및 `bottom_sheet_detents.js` 초기 상태와 일치.
- **지도 항상 보이고 인터랙션 가능**  
  overlay 닫힌 상태에서는 `body.is-overlay-open` 미적용 → `#g-home-map`에 `pointer-events: none` 없음. 지도 터치/드래그 가능.

### PASS-02: Overlay Contract
- **검색창 탭 → overlay open**  
  `#g-home-search-trigger` click → `setUiState({ overlay_open: true })` → overlay 표시, `body.is-overlay-open` 추가.
- **overlay open 동안 map/sheet 인터랙션 불가**  
  `body.is-overlay-open #g-home-bottom-sheet { pointer-events: none; }`, `body.is-overlay-open #g-home-map { pointer-events: none; }` (04_shell_overlays.css).
- **overlay close 시 map/sheet 정상 복귀**  
  `#g-home-overlay-close` click / Escape → `setUiState({ overlay_open: false })` → body 클래스 제거, overlay hidden → pointer-events 복귀.

### PASS-03: Sheet Drag
- **Drag up/down 전이**  
  `bottom_sheet_detents.js`가 기존대로 deltaY·velocity 기반으로 collapsed↔half↔full 스냅. 시트 클래스 `is-collapsed`/`is-half`/`is-full` 및 `--g-sheet-ty`로 제어.
- **collapsed 시 핸들만 노출**  
  detents 옵션 `collapsedVisible`(64px)로 핸들만 보이도록 유지.
- **전환 transition**  
  `#g-home-bottom-sheet`에 `transition: transform 250ms ease-out` 적용됨 (03_shell_map.css).

### PASS-04: No Global Block
- **전역 pointer-events 차단 없음**  
  `body { pointer-events: none }` 미사용.  
  차단은 `body.is-overlay-open` 일 때만 `#g-home-bottom-sheet`, `#g-home-map`에 한정 적용.

---

## 3) DOM Contract (1.1 Required IDs)

| ID | 적용 위치 |
|----|-----------|
| `#g-home-map` | 지도 컨테이너 (기존 유지) |
| `#g-home-bottom-sheet` | 바텀 시트 루트 (기존 유지, 태그만 `section`으로) |
| `#g-home-sheet-handle` | 시트 핸들 (기존 `#g-sheet-handle` → 변경) |
| `#g-home-search-trigger` | 검색 바 트리거 (기존 `#g-home-search-pill` → 변경) |
| `#g-home-search-overlay` | 검색 오버레이 루트 (기존 `#g-search-overlay` → 변경) |
| `#g-home-overlay-close` | 오버레이 닫기 버튼 (기존 `#g-search-close` → 변경) |

---

## 4) Verification 스크립트 예상 결과

콘솔에서 실행:

```js
(() => {
  const sheet = document.getElementById('g-home-bottom-sheet');
  const overlay = document.getElementById('g-home-search-overlay');
  if (!sheet || !overlay) return { ok:false, reason:'missing DOM' };

  const b = document.body.classList.contains('is-overlay-open');
  const csSheet = getComputedStyle(sheet);
  const csOverlay = getComputedStyle(overlay);

  return {
    ok: true,
    bodyOverlayOpen: b,
    sheetClass: sheet.className,
    sheetPos: csSheet.position,
    sheetBottom: csSheet.bottom,
    overlayAriaHidden: overlay.getAttribute('aria-hidden'),
    overlayDisplay: csOverlay.display
  };
})()
```

**초기(오버레이 닫힌 상태) 예상:**
- `ok: true`
- `bodyOverlayOpen: false`
- `sheetClass: "g-home-bottom-sheet g-sheet is-half"` (또는 detents에 의해 is-half 유지)
- `sheetPos: "fixed"`
- `sheetBottom: "0px"`
- `overlayAriaHidden: "true"`
- `overlayDisplay: "none"`

**오버레이 연 후 예상:**
- `bodyOverlayOpen: true`
- `overlayAriaHidden: "false"`
- `overlayDisplay: "flex"`

---

## 5) Drag threshold (5.2) 참고

- half에서 **위로 60px 이상** 드래그 후 놓으면 → full로 스냅 (detents velocity/위치 기반).
- half에서 **아래로 60px 이상** 드래그 후 놓으면 → collapsed로 스냅.
- 실제 픽셀 임계값은 `bottom_sheet_detents.js`의 `nearestStateByTy`/`pickByVelocity`에 의해 결정됨.
