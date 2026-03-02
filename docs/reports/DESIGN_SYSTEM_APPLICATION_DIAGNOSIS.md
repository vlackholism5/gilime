# 디자인 시스템 적용 진단 — “공통 규칙이 안 느껴지는 이유”

## 요약

- **PK 컬러(라임)** 는 01_tokens 기반으로 잘 적용되어 있음.
- **“공통 규칙이 제대로 적용 안 된다”** 느낌은 **User와 Admin이 서로 다른 CSS 스택**을 쓰기 때문입니다.
- **“완성도 부족”** 느낌은 **HOME만 새 디자인 시스템**을 쓰고, **컴포넌트/상태 정의는 최소만** 반영된 상태이기 때문입니다.

---

## 1. 원인: CSS 스택 이원화

### 1.1 현재 로드 구조

| 대상 | 로드하는 CSS | 비고 |
|------|----------------|------|
| **User/Admin 전부** | Bootstrap + **00_reset → 01_tokens → … → 08_adapter_home** (필요 시 leaflet_guard) | `app/inc/design_system_css.php`의 `design_system_css_links()` 사용. **gilaime_ui.css 사용 중단.** |

- **HOME만** SoT 문서(04_UI_ARCHITECTURE_GOVERNANCE)대로 **01_tokens → 02_typography → 03~08** 체인을 사용합니다.
- **(2026-02 적용) User·Admin 전부** 새 체계(00~08)로 전환 완료. `gilaime_ui.css` 미사용.

그래서 “user/admin에서 공통으로 쓰던 규칙”이 **한 가지 체계로** 적용되지 않고, **두 체계**로 나뉜 상태입니다.

### 1.2 gilaime_ui.css 위치

- 실제 파일: `public/assets/css/_legacy/gilaime_ui.css`
- 각 페이지가 요청하는 경로: `public/assets/css/gilaime_ui.css` (루트)
- 루트에 `gilaime_ui.css`가 없으면 Admin/User(비HOME)는 **404 또는 미로드**가 되어, Bootstrap 기본만 보일 수 있습니다.

---

## 2. “예전엔 완성도 있었던 것 같다”는 느낌의 이유

### 2.1 문서·과거 설계

- **SoT 03_UIUX_BRAND_SYSTEM**:  
  “Bootstrap 우선 + **공통 CSS 1개**(`public/assets/css/gilaime_ui.css`)”
- **v1.7 spec**:  
  “공통 커스텀은 **gilaime_ui.css** 최소 보정만 사용”
- **docs/ux**:  
  Apple iOS, Google Material, **네이버 지도 UI/UX**를 **공통 참조**로 두고,  
  NAVER_MAP_UI, NAVER_MAP_GRID_GUIDE 등으로 그리드·컴포넌트 패턴을 정리함.

즉, **과거 설계**는 “user/admin이 **같은 gilaime_ui.css**로 통일되고, 외부 가이드(Apple/Material/네이버)는 그 한 파일/한 체계에 반영한다”는 방향이었습니다.

### 2.2 지금과의 차이

- **HOME**은 그 공통 1개 파일을 쓰지 않고, **01~08 토큰/타이포/컴포넌트 체인**으로만 구성되어 있습니다.
- **Admin·User(비HOME)** 는 여전히 “공통 1개”인 **gilaime_ui**를 참조하는데,
  - 파일이 `_legacy`로만 있으면 경로 불일치·미적용 가능성이 있고,
  - 토큰(01_tokens), 타이포(02_typography), 4px 그리드 등 **새 디자인 시스템과는 연결되어 있지 않습니다.**

그래서:

- **같은 “공통 규칙”** 이 user/admin에 **동일하게** 적용된 느낌이 줄었고,
- Apple/Material/네이버를 “공통 규칙으로 반영했던” 그 한 덩어리(gilaime_ui + 그때의 컴포넌트/스타일)가 **지금은 HOME에만** 새 체계로 부분 반영된 상태라, **완성도는 부족해 보이는 것**입니다.

---

## 3. “깔끔한데 완성도 부족”의 구체적 이유

### 3.1 HOME(새 디자인 시스템) 쪽

- **토큰·타이포·스페이싱**은 01/02/08 등으로 정리되어 있어 **깔끔**하게 보입니다.
- 다만 **컴포넌트 라이브러리**는:
  - 카드, 칩, 버튼, 시트, 검색 오버레이 등 **핵심만** 정의된 상태이고,
  - Apple HIG / Material / 네이버 지도 수준의 **풀 세트**(테이블, 폼, 네비게이션, 빈 상태, 툴팁, 로딩, 에러 상태 등)는 아직 반영되지 않았습니다.
- 그래서 **구조·색·타이포는 정돈**되었지만, **상태·패턴·컴포넌트 다양성**이 부족해 “완성도가 낮다”고 느껴질 수 있습니다.

### 3.2 Admin / User(비HOME) 쪽

- **gilaime_ui.css**에 의존하는데, 이 파일이:
  - **01_tokens / 02_typography**와 **연동되어 있지 않고**,
  - **SoT 03**의 `--g-brand-*`, `--g-neutral-*` 등과 **01_tokens의 --brand, --surface** 등이 **다른 체계**입니다.
- Admin 화면(예: 별칭 감사)은 **Bootstrap 기본 + gilaime_ui** 조합이라,
  - “길라임 공통 UI”보다 **Bootstrap 기본 느낌**이 강하고,
  - 테이블·버튼·링크 등이 **디자인 시스템 문서(토큰·타이포·4px 그리드)** 와 일치하지 않을 수 있습니다.

정리하면:

- **완성도** = “Apple/Material/네이버를 공통 규칙으로 반영한, 풀 컴포넌트·상태 정의”라고 보면,
- **현재**는 “그 공통 규칙”이 **한쪽(HOME)은 새 토큰 체계**, **다른 쪽(Admin·나머지 User)은 gilaime_ui**로 쪼개져 있고,
- 새 체계 쪽도 **컴포넌트/상태는 최소만** 있어서, **완성도가 부족해 보이는 것**입니다.

---

## 4. 권장 방향 (요지만)

1. **공통 규칙을 “한 체계”로 다시 맞추기**
   - **옵션 A**: Admin·User(비HOME)도 **01_tokens, 02_typography, 03~08** 를 로드하고,  
     gilaime_ui는 “레거시 보정”만 쓰거나 단계적으로 제거.
   - **옵션 B**: gilaime_ui를 유지할 경우, **01_tokens/02_typography를 먼저 로드**하고 gilaime_ui는 그 위에 “어댑터”처럼 두어, **같은 토큰·타이포**를 쓰도록 정리.

2. **gilaime_ui.css 경로**
   - Admin/User(비HOME)가 참조하는 `public/assets/css/gilaime_ui.css`가 **실제로 서빙되는지** 확인.
   - 필요하면 `_legacy/gilaime_ui.css`를 루트로 복사하거나, 로드 경로를 `_legacy` 쪽으로 맞추기.

3. **완성도 올리기**
   - 05~07(컴포넌트)·08(어댑터)에,
     - **테이블, 폼, 네비게이션, 빈 상태, 로딩/에러** 등 Apple/Material/네이버 가이드에 맞는 **공통 컴포넌트·상태**를 단계적으로 추가.
   - SoT 03(브랜드/토큰)과 DESIGN_SYSTEM LOCK 문서를 **한 번 더 맞춰**,  
     “공통 규칙 = 01_tokens + 02_typography + 03~08”로 문서와 구현이 일치하도록 정리.

---

## 5. 참고 문서

- **SoT 03** — UI/UX + Brand: `docs/SOT/03_UIUX_BRAND_SYSTEM.md`
- **로드 체인·거버넌스**: `docs/DESIGN_SYSTEM/.../04_UI_ARCHITECTURE_GOVERNANCE.md`
- **네이버 지도 UX**: `docs/ux/NAVER_MAP_UI_SYSTEM_APPLY_v1_0.md`, `NAVER_MAP_GRID_GUIDE_v1_8.md`
- **토큰 리팩터**: `docs/reports/G1_UI_TOKEN_REFACTOR_LOCK.md`

이 진단을 바탕으로 “공통 규칙 = 01~08 + (선택) gilaime_ui 보정”으로 범위를 정하고, Admin/User(비HOME) 마이그레이션 순서를 정하면, 이전처럼 **user/admin에서 동일한 디자인 시스템이 적용된 느낌**과 **완성도**를 함께 잡을 수 있습니다.
