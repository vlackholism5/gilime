# G1-UI-SPACING-GRID-LOCK — 완료 보고

## 목표
- Spacing을 **4px grid**로 통일
- `08_adapter_home.css`에서 margin/padding/gap의 임의 px 값을 `--sp-*`로 치환
- 레이아웃 변화 최소화

---

## 변경 파일 목록

| 파일 | 변경 내용 |
|------|-----------|
| **01_tokens.css** | 4px grid 주석, --sp-7(28px), --sp-8(32px), --sp-9(40px), --sp-10(48px), --sp-14(56px) 추가 |
| **08_adapter_home.css** | margin/padding/gap의 모든 px → var(--sp-*) 치환, 4px 배수 아님 값은 반올림 후 치환 + 주석 |

---

## Diff 요약

### 01_tokens.css
```diff
-  /* Spacing (8pt grid) */
+  /* Spacing (4px grid): 4→sp-1, 8→sp-2, 12→sp-3, 16→sp-4, 20→sp-5, 24→sp-6, 28→sp-7, 32→sp-8, 40→sp-9, 48→sp-10 */
    --sp-1: 4px;
    --sp-2: 8px;
    --sp-3: 16px;
    --sp-4: 24px;
    --sp-5: 32px;
    --sp-6: 40px;
+   --sp-7: 28px;
+   --sp-8: 32px;
+   --sp-9: 40px;
+   --sp-10: 48px;
+   --sp-14: 56px;
```

### 08_adapter_home.css
| 위치 | 변경 전 | 변경 후 |
|------|---------|---------|
| .g-home-issue-card-content | gap: 2px | gap: var(--sp-1) /* 2px→sp-1 (rounded) */ |
| .g-home-issue-card-meta | margin-top: 2px | margin-top: var(--sp-1) /* 2px→sp-1 (rounded) */ |
| .g-home-issue-card-badges | gap: 4px; margin-top: 4px | gap: var(--sp-1); margin-top: var(--sp-1) |
| .g-issue-badge | padding: 2px 6px | padding: var(--sp-1) var(--sp-2) /* 2,6→sp-1,sp-2 (rounded) */ |
| .g-home-issue-card .content | gap: 6px | gap: var(--sp-2) /* 6px→sp-2 (rounded) */ |
| .g-issue-detail-title | margin-bottom: 4px | margin-bottom: var(--sp-1) |
| .g-issue-detail-badges | gap: 4px; margin-top: 4px | gap: var(--sp-1); margin-top: var(--sp-1) |
| .g-home-map-top | padding: 56px var(--sp-3) 0 | padding: var(--sp-14) var(--sp-3) 0 |
| .g-home-map-top | padding-top: 56px | padding-top: var(--sp-14) |
| .g-home-popular-info | gap: 2px | gap: var(--sp-1) /* 2px→sp-1 (rounded) */ |
| .g-home-map-page .g-bottom-nav a | gap: 2px | gap: var(--sp-1) /* 2px→sp-1 (rounded) */ |
| @media .g-home-filter-chips | gap: 6px | gap: var(--sp-2) /* 6px→sp-2 (rounded) */ |

---

## 4px 배수 위반 리스트

아래 값들은 **4px 배수가 아님**. 수정 시도: 가장 가까운 4px 배수로 반올림 후 `--sp-*`로 치환했으며, 해당 위치에 주석으로 표기함.

| 파일 | 선택자/위치 | 속성 | 원래 값 | 수정 시도 | 비고 |
|------|-------------|------|---------|-----------|------|
| 08_adapter_home.css | .g-home-issue-card-content | gap | **2px** | var(--sp-1) (4px) | 2px → 4px로 반올림 |
| 08_adapter_home.css | .g-home-issue-card-meta | margin-top | **2px** | var(--sp-1) (4px) | 2px → 4px로 반올림 |
| 08_adapter_home.css | .g-issue-badge | padding | **2px 6px** | var(--sp-1) var(--sp-2) (4px 8px) | 2→4, 6→8 반올림 |
| 08_adapter_home.css | .g-home-issue-card .content | gap | **6px** | var(--sp-2) (8px) | 6px → 8px로 반올림 |
| 08_adapter_home.css | .g-home-popular-info | gap | **2px** | var(--sp-1) (4px) | 2px → 4px로 반올림 |
| 08_adapter_home.css | .g-home-map-page .g-bottom-nav a | gap | **2px** | var(--sp-1) (4px) | 2px → 4px로 반올림 |
| 08_adapter_home.css | @media .g-home-filter-chips | gap | **6px** | var(--sp-2) (8px) | 6px → 8px로 반올림 |

**4px 배수였던 값 (치환만 수행, 위반 아님):**
- 4px → var(--sp-1): .g-home-issue-card-badges (gap, margin-top), .g-issue-detail-title (margin-bottom), .g-issue-detail-badges (gap, margin-top)
- 56px → var(--sp-14): .g-home-map-top (padding, padding-top) — 매핑에 없으나 4px grid(56=14×4)이므로 --sp-14 추가 후 치환

---

## 치환 매핑 (적용 기준)

| px 값 | 토큰 | 비고 |
|-------|------|------|
| 4 | --sp-1 | |
| 8 | --sp-2 | |
| 16 | --sp-3 | (기존 유지) |
| 24 | --sp-4 | (기존 유지) |
| 28 | --sp-7 | 신규 |
| 32 | --sp-8 | 신규 (기존 --sp-5와 동일값) |
| 40 | --sp-9 | 신규 (기존 --sp-6와 동일값) |
| 48 | --sp-10 | 신규 |
| 56 | --sp-14 | 신규 (4px grid 확장) |

*12, 20은 08에서 margin/padding/gap으로 사용되지 않아 미정의. 필요 시 --sp-3: 12px, --sp-5: 20px 등 별도 확장 가능.*
