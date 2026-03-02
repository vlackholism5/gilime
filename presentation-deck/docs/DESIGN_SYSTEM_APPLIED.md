# 발표 덱에 적용된 디자인시스템

이 디렉터리의 `src/deck/theme.css` 및 `src/demo/demo-screens.css`는 아래 문서를 기준으로 적용되었습니다.

## 기준 문서

- **docs/DESIGN_SYSTEM/GILIME_DESIGN_SYSTEM_MASTER_v1.0/**
  - **05_DESIGN_TOKENS_SPEC** — 색상, 스페이싱(4px grid), radius, shadow, z-index
  - **06_TYPOGRAPHY_SYSTEM** — Pretendard, type scale (display ~ caption, tx-label)
  - **07_SPACING_GRID_SYSTEM** — 4px 배수, 카드 padding sp-4, 칩 gap sp-2, 시트 padding
  - **08_INTERACTION_STATE_SYSTEM** — hover(primary-hover), active(press), focus-visible(ring), disabled(0.5)
- **docs/SOT/03_UIUX_BRAND_SYSTEM.md** — 브랜딩·토큰 레이어
- **.cursor/rules/gilime-lime-on-brand.mdc** — 라임 배경 시 흰색 글씨 (`--on-brand`)
- **.cursor/rules/gilime-radius-tokens.mdc** — `--r-button` 12px, `--r-input` 28px

## 적용 요약

| 항목 | 적용 내용 |
|------|-----------|
| 색상 | HEX는 theme.css에만, 나머지는 `var(--c-*)` / `var(--brand)` 등 사용. 라임 배경 시 `--on-brand` |
| 스페이싱 | 4px grid (--sp-1 ~ --sp-10), 카드/시트 padding sp-4·sp-3, 칩 gap sp-2 |
| 타이포 | --tx-title-md(카드 제목), --tx-body-md(바텀시트 탭 600), --tx-body-sm(이슈 서브), --tx-caption(메타) |
| 인터랙션 | 버튼/칩/토글에 hover, active, :focus-visible(3px ring), disabled(opacity 0.5, pointer-events: none) |
| 터치 타깃 | CTA/탭 최소 44px (접근성) |
| 지도 영역 | 그라데이션은 `--c-map-tint-start` / `--c-map-tint-end` 토큰 사용 |

## docs/ui, docs/ux

- **docs/ui**: SOT는 `docs/SOT/03_UIUX_BRAND_SYSTEM.md`로 통합됨. 덱은 위 토큰·규칙 준수.
- **docs/ux**: 홈/길찾기/시트 UX 플로우는 데모 시나리오(Home → Result)에 반영.
