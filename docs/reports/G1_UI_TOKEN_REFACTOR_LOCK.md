# G1-UI-TOKEN-REFACTOR-LOCK — 완료 보고

## 목표
- `01_tokens.css`를 **Core → Semantic → Legacy** 3단계 구조로 재정렬
- HEX/RGBA는 `01_tokens.css` 내부에서만 허용
- 나머지 CSS에서는 `var(--semantic-token)`만 사용

---

## 변경 파일 목록

| 파일 | 변경 내용 |
|------|-----------|
| **01_tokens.css** | Core / Semantic / Legacy 3단계 재정렬, Semantic 레이어 추가, Legacy는 하단 유지 |
| **02_typography.css** | 토큰 중복 제거, 타이포그래피 전용(--tx-*), HEX/RGBA 제거 |
| **03_shell_map.css** | `--c-surface` → `--surface` |
| **04_shell_overlays.css** | `--c-*` → semantic(--brand, --surface, --outline, --text 등) |
| **05_components_core.css** | semantic 토큰만 사용하도록 정리(복구 및 통일) |
| **06_components_route.css** | `--c-primary-surface-soft`/`--c-primary-border-soft` → `--brand-surface`/`--brand-border` |
| **07_components_issue.css** | `--c-*` → semantic, feedback만 `--c-error`/`--c-warning` 유지 |
| **08_adapter_home.css** | `--lime-*`, `--slate-900-*`, `--line-70`, `--g-lime` → semantic 전부 교체 |

---

## 토큰 매핑 (Legacy → Semantic)

| 제거 (Legacy) | 교체 (Semantic) |
|---------------|-----------------|
| `--lime-11` | `--brand-surface` |
| `--lime-55` | `--brand-border` |
| `--lime-18` | `--brand-ring` |
| `--slate-900-04` | `--thumb-bg` |
| `--slate-900-08` | `--rank-bg` |
| `--line-70` | `--outline-soft` |
| `--c-primary` | `--brand` |
| `--c-on-primary` | `--on-brand` |
| `--c-primary-press` | `--brand-press` |
| `--c-primary-ring` | `--brand-ring` |
| `--c-primary-border-soft` | `--brand-border` |
| `--c-primary-surface-soft` | `--brand-surface` |
| `--c-surface` | `--surface` |
| `--c-outline` | `--outline` |
| `--c-text` | `--text` |
| `--c-text-subtle` | `--muted` |
| `--c-bg` | `--bg` |

---

## 01_tokens.css 구조 (요약)

```diff
+ /* 1) CORE */ — HEX/RGBA, spacing, radius, z-index, shadows
+ /* 2) SEMANTIC */ — --brand, --brand-hover, --brand-press, --on-brand, --brand-ring,
+   --brand-border, --brand-surface, --bg, --surface, --surface-strong, --surface-weak,
+   --text, --muted, --outline, --outline-soft, --thumb-bg, --rank-bg
  /* 3) LEGACY */ — --lime-*, --slate-900-*, --line-70, --g-lime 등 (하단 유지)
```

---

## Validation 체크리스트

- [x] **01_tokens.css**  
  - [x] Core / Semantic / Legacy 3단계 구조  
  - [x] Semantic 레이어에 지정된 토큰 모두 정의  
  - [x] Legacy alias는 하단에만 존재  

- [x] **02~08 CSS**  
  - [x] `--lime-*`, `--slate-900-*`, `--line-70` 제거 후 semantic으로 교체  
  - [x] 컴포넌트/어댑터는 `var(--semantic-token)` 또는 `var(--c-*)`(01에서 정의)만 사용  

- [x] **HEX/RGBA**  
  - [x] `public/assets/css/` 내 01~08 파일 중 HEX/RGBA는 **01_tokens.css**에만 존재  
  - [x] 02_typography: HEX/RGBA 제거(타이포만, 주석만 예외)  
  - [x] 04, 05: 주석 "No HEX/rgba"만 해당, 실제 색상 값 없음  

- [x] **07_components_issue.css**  
  - [x] feedback용 `--c-error`, `--c-warning`, `--c-*-container`는 01_tokens Core에 정의되어 있어 그대로 사용  

---

## Diff 요약 (파일별)

### 01_tokens.css
- `:root`를 Core / Semantic / Legacy 3개 블록으로 분리
- Semantic에 `--brand`, `--brand-hover`, `--brand-press`, `--on-brand`, `--brand-ring`, `--brand-border`, `--brand-surface`, `--bg`, `--surface`, `--surface-strong`, `--surface-weak`, `--text`, `--muted`, `--outline`, `--outline-soft`, `--thumb-bg`, `--rank-bg` 추가
- Core에 `--c-primary-container`, `--c-warning-container`, `--c-error-container` 추가
- Legacy에서 `--lime-*`, `--slate-900-*`, `--line-70`을 semantic 참조로 변경

### 02_typography.css
- 01_tokens 복사본 제거
- `--tx-display`, `--tx-title`, `--tx-body-md`, `--tx-body-sm`, `--tx-meta`, `--tx-caption` 등 타이포만 정의 (HEX/RGBA 없음)

### 03_shell_map.css
- `var(--c-surface)` → `var(--surface)` (1곳)

### 04_shell_overlays.css
- `--c-surface` → `--surface`, `--c-outline` → `--outline`, `--c-text` → `--text`, `--c-primary` → `--brand`, `--c-on-primary` → `--on-brand`, `--c-primary-ring` → `--brand-ring`, `--c-surface-variant` → `--surface-weak`, `--c-primary-press` → `--brand-press` 등 일괄 교체

### 05_components_core.css
- 코어 컴포넌트(Card, Chip, Button, Search Overlay) 전부 semantic 토큰만 사용하도록 정리

### 06_components_route.css
- `--c-primary-surface-soft` → `--brand-surface`, `--c-primary-border-soft` → `--brand-border`

### 07_components_issue.css
- outline/surface/text/muted/primary/primary-container → semantic; error/warning 계열은 `--c-error`, `--c-warning`, `--c-*-container` 유지

### 08_adapter_home.css
- `--lime-11` → `--brand-surface`, `--lime-55` → `--brand-border`, `--lime-18` → `--brand-ring`
- `--slate-900-04` → `--thumb-bg`, `--slate-900-08` → `--rank-bg`
- `--line-70` → `--outline-soft`
- `--g-lime` → `--brand`, `--c-primary`/`--c-on-primary`/`--c-surface`/`--c-outline`/`--c-text-subtle` → 해당 semantic으로 교체

---

*작업 범위: `public/assets/css/` 01~08. `_legacy` 및 기타 CSS는 미포함.*
