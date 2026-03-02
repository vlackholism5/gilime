# G1-UI-TYPOGRAPHY-LOCK — 완료 보고

## 목표
- `02_typography.css`를 **Pretendard + type tokens** 기반으로 정리
- 다른 CSS에서 `font-size`/`line-height`/`font-weight` 직접 지정을 가능한 범위에서 `font: var(--tx-*)`로 치환
- UI 레이아웃 변경 금지 (위험 구간은 유지 + TODO 주석)

---

## 변경 파일 목록

| 파일 | 변경 내용 |
|------|-----------|
| **02_typography.css** | Pretendard 폰트 스택, 7개 semantic 토큰 정의, body 기본 폰트/컬러, --tx-title/--tx-meta alias |
| **04_shell_overlays.css** | .g-btn-primary / .btn-primary에 font: var(--tx-*) 추가 + font-weight 유지, TODO 주석 |
| **05_components_core.css** | 동일 (CTA/버튼 font 토큰 + TODO) |
| **08_adapter_home.css** | 다수 font-size → font: var(--tx-caption|tx-body-sm|tx-body-md|tx-body-lg|tx-title-md), 11px/13px·line-height 고정부는 TODO |

---

## Diff 요약

### 02_typography.css
```diff
- :root {
-   --tx-display: 700 28px/36px system-ui, sans-serif;
-   ... (system-ui 기반)
- }
+ :root {
+   --tx-display: 700 28px/36px "Pretendard", -apple-system, BlinkMacSystemFont, system-ui, sans-serif;
+   --tx-title-lg: 700 20px/28px "Pretendard", ...;
+   --tx-title-md: 600 18px/26px "Pretendard", ...;
+   --tx-body-lg: 400 16px/24px "Pretendard", ...;
+   --tx-body-md: 400 15px/22px "Pretendard", ...;
+   --tx-body-sm: 400 14px/20px "Pretendard", ...;
+   --tx-caption: 400 12px/16px "Pretendard", ...;
+   --tx-title: var(--tx-title-md);
+   --tx-meta: var(--tx-caption);
+ }
+ body {
+   font-family: "Pretendard", -apple-system, BlinkMacSystemFont, system-ui, sans-serif;
+   color: var(--text);
+   font: var(--tx-body-md);
+ }
```

### 04_shell_overlays.css / 05_components_core.css
```diff
  .g-btn-primary {
    ...
-   font-weight: 700;
+   font: var(--tx-body-md);
+   font-weight: 700;
+   /* TODO(TYPO): font-weight만 토큰으로 통합 시 레이아웃 검증 필요 */
  }
  .btn-primary, .btn-gilaime-primary {
-   font-weight:700;
+   font: var(--tx-body-sm);
+   font-weight: 700;
+   /* TODO(TYPO): font-weight만 토큰으로 통합 시 레이아웃 검증 필요 */
  }
```

### 08_adapter_home.css (요약)
- `font-size: 12px` → `font: var(--tx-caption)` (top banner, rank, caption, nav, saved list, weather, update info, popular 등)
- `font-size: 14px` → `font: var(--tx-body-sm)` (filter chips, tabs, card title/summary, route item, shuttle CTA, detail body, weather, more btn)
- `font-size: 15px` → `font: var(--tx-body-md)` (searchbar, shuttle CTA banner)
- `font-size: 16px` → `font: var(--tx-body-lg)` (issue detail title)
- `font-size: 18px` + 700 → `font: var(--tx-title-md); font-weight: 700` + TODO
- 11px, 13px, line-height 1.3/1.35/1.5 → 유지 + TODO 주석

---

## 치환 불가(위험) 목록

| 파일 | 선택자/위치 | 사유 |
|------|-------------|------|
| **05_components_core.css** | `.g-btn-primary` | font-weight: 700만 있어 토큰으로 통합 시 CTA 높이/가독성 검증 필요 |
| **05_components_core.css** | `.btn-primary`, `.btn-gilaime-primary` | 동일 (font-weight만 통합 시 검증 필요) |
| **04_shell_overlays.css** | `.g-btn-primary`, `.btn-primary` 등 | 위와 동일 |
| **08_adapter_home.css** | `.g-home-issue-card-meta` | 11px — tx 토큰 없음 (caption 12px와 차이) |
| **08_adapter_home.css** | `.g-issue-badge` | 11px — tx 토큰 없음 |
| **08_adapter_home.css** | `.g-route-shuttle-opt` | 13px — tx 토큰 없음 |
| **08_adapter_home.css** | `.g-route-result-summary` | 13px — tx 토큰 없음 |
| **08_adapter_home.css** | `.g-home-popular-info strong` | 13px — tx 토큰 없음 |
| **08_adapter_home.css** | `.g-home-issue-card-tile .g-home-issue-card-title` | line-height: 1.3 고정 — 토큰 치환 시 클램프/레이아웃 검증 필요 |
| **08_adapter_home.css** | `.g-home-issue-card-summary` | line-height: 1.35 고정 — 동일 |
| **08_adapter_home.css** | `.g-issue-detail-body` | line-height: 1.5 고정 — 동일 |
| **08_adapter_home.css** | `.g-home-popular-rank` | 18px + font-weight: 700 — tx-title-md(600)와 weight 차이, override 유지 |

---

## 토큰 정의 (02_typography.css)

| 토큰 | 스펙 (weight size/line-height) |
|------|--------------------------------|
| --tx-display | 700 28px/36px |
| --tx-title-lg | 700 20px/28px |
| --tx-title-md | 600 18px/26px |
| --tx-body-lg | 400 16px/24px |
| --tx-body-md | 400 15px/22px |
| --tx-body-sm | 400 14px/20px |
| --tx-caption | 400 12px/16px |

폰트 스택: `"Pretendard", -apple-system, BlinkMacSystemFont, system-ui, sans-serif`  
body 기본: `color: var(--text); font: var(--tx-body-md);`
