# 길라임(Gilime) 브랜드 적용 및 UI/UX 개편 기획 문서

**문서 버전:** 1.0  
**작성 기준:** 제공된 브랜딩 기획안 + 기존 코드베이스 분석  
**대상:** 길라임 웹앱 서비스 (PHP SSR, CSS Variables, 단일 CSS 체인)

---

## 목차

1. [브랜드 요약 및 현행 대비](#1-브랜드-요약-및-현행-대비)
2. [Design System 업데이트 계획](#2-design-system-업데이트-계획)
3. [Core UI 컴포넌트 설계 — 길라임 스위치](#3-core-ui-컴포넌트-설계--길라임-스위치)
4. [Tone & Manner (다국어/텍스트) 적용 방안](#4-tone--manner-다국어텍스트-적용-방안)
5. [단계별 적용 로드맵 (Action Plan)](#5-단계별-적용-로드맵-action-plan)

---

## 1. 브랜드 요약 및 현행 대비

### 1.1 브랜드 콘셉트 (기획안)

| 구분 | 내용 |
|------|------|
| **Mission** | 멈춰버린 도시의 이동을 다시 연결한다. |
| **Vision** | 어떤 돌발 상황에서도 시민이 가장 먼저 찾는 단 하나의 모빌리티 나침반. |
| **Persona** | 당황스러운 순간에 나타나 길을 알려주는 든든한 로컬 가이드이자, 복잡한 공문을 쉽게 번역해 주는 똑똑한 친구. |

### 1.2 CI/BI 컬러 (기획안 → 토큰 매핑)

| 역할 | 기획안 표현 | 용도 | 현행 코드 대비 |
|------|-------------|------|----------------|
| **Primary** | 라임 그린 (Lime Green) | 초록불의 안전함, 문제 해결의 청량감 | `01_tokens.css`의 `--c-primary` (#66d400)와 정렬, 톤 통일 필요 |
| **Secondary** | 아스팔트 다크 그레이 (Asphalt Dark Gray) | 도로 상징, 텍스트 가독성 | `--c-text`, `--c-text-subtle` 등 Neutral 계열로 확장 정의 |
| **Point** | 이슈 오렌지 (잠시멈춤·노란불) | 정부 안내 '잠시멈춤' 단계 — 파업·통제 등 신호등 노란불 상황 안내 | `--c-warning` 계열을 이슈용 시맨틱 토큰으로 확장(오렌지 톤) |

### 1.3 BX & 카피 (기획안)

- **Tone & Manner:** 토스·당근처럼 친절하고 명쾌한 대화체.
- **Core UI:** 앱 상단 **‘길라임 스위치’** — 이슈 토글(ON/OFF). ON 시 앱 포인트 컬러 라임으로 켜지고, 임시 셔틀 포함 우회 경로 노출.
- **콘셉트 정리:** 정부는 빨간불이 켜지기 **전**에 **잠시멈춤** 상태로 안내한다. 셔틀버스 제공만으로는 대중교통이 ‘초록불’로 바뀌기 어려운 구조인데, 길라임이 **이슈가 포함된 길찾기 경로**를 제공함으로써 시민에게 **막힘 없는 길찾기(초록불)** 를 만든다.
- **슬로건 예시:**  
  - "대중교통이 잠시 멈출 때, 길라임을 켜세요." (잠시멈춤 → 길라임 ON → 셔틀 포함 경로로 막힘 없이)  
  - "멈춰버린 도시를 연결하는 초록불, 길라임"
- **로고:** 지도 핀 형태 머리 부분이 **동그란 라임의 단면(8갈래 나침반 방위표)**인 미니멀 심볼, 단색(Solid Lime Green) 플랫.

---

## 2. Design System 업데이트 계획

### 2.1 적용 원칙

- **단일 소스:** 색상·타이포·간격·라디우스는 `public/assets/css/01_tokens.css` 및 `02_typography.css`에만 HEX/원시값 정의.
- **다른 CSS 파일:** HEX 직접 사용 금지, `var(--토큰명)` 만 사용.
- **기존 체인 유지:** `design_system_css_links()` 로드 순서(00_reset → 01_tokens → … → 08_adapter_home) 유지.

### 2.2 컬러 시스템 (CSS Variables)

아래는 **추가·수정 제안**이며, 기존 `--c-*`, `--brand*`, `--on-brand`와의 호환을 위해 alias를 함께 정리한다.

#### 2.2.1 Brand (Primary = 라임 그린)

```css
/* 01_tokens.css — Core (raw) 섹션 수정/추가 제안 */
--c-primary: #7ED957;           /* 라임 그린 (초록불·청량감) — 기획안 정렬 */
--c-primary-press: #6AC447;     /* Pressed */
--c-primary-hover: #8FE06C;    /* Hover */
--c-on-primary: #ffffff;       /* 라임 배경 위 글씨·아이콘 (기존 규칙 유지) */
--c-primary-ring: rgba(126, 217, 87, 0.28);
--c-primary-surface-soft: rgba(126, 217, 87, 0.11);
--c-primary-border-soft: rgba(126, 217, 87, 0.55);
```

- 현재 `#66d400` 계열을 쓰는 경우, 위 Primary 값으로 단계적 교체 시 **길라임 스위치 ON** 시 포인트 컬러와 동일 라임 톤으로 통일 가능.

#### 2.2.2 Secondary (아스팔트 다크 그레이)

```css
/* 텍스트·도로·중립 UI */
--c-asphalt: #374151;          /* 아스팔트 다크 그레이 (본문·제목) */
--c-asphalt-muted: #6B7280;     /* 보조 텍스트 */
--c-asphalt-subtle: #9CA3AF;    /* 비활성·캡션 */
```

- 기존 `--c-text`, `--c-text-subtle`를 이 톤으로 재정의하거나, `--c-text: var(--c-asphalt)` 형태로 alias 연결.

#### 2.2.3 Point (이슈 오렌지 — 잠시멈춤·노란불)

```css
/* 잠시멈춤 단계 전용 — 신호등 노란불, 정부 안내 '잠시멈춤' 상황 */
--c-issue-amber: #F59E0B;       /* 이슈 오렌지 (기획안 Point, 노란불) */
--c-issue-amber-soft: rgba(245, 158, 11, 0.12);
--c-issue-amber-border: rgba(245, 158, 11, 0.4);
```

- 기획: 파업·통제 등은 **빨간불 전 잠시멈춤(노란불)** 단계로 정부가 안내한다. UI에서도 이 단계를 **오렌지/앰버** 로 일관 표시.
- 기존 `--c-error`와 역할 분리: 에러(폼·시스템)는 기존 유지, **이슈(돌발·잠시멈춤)** 는 `--c-issue-amber` 사용 권장.

#### 2.2.4 Neutral·Surface (기존 유지 + 정리)

- `--c-bg`, `--c-surface`, `--c-surface-variant`, `--c-outline`, `--c-line` 등은 유지.
- 필요 시 SoT 문서(`05_DESIGN_TOKENS_SPEC.md`, `03_UIUX_BRAND_SYSTEM.md`)와 한 번에 맞춰 정리.

### 2.3 타이포그래피

- **현행:** `02_typography.css` — Pretendard, `--tx-display` ~ `--tx-caption` (G1-UI-TYPOGRAPHY-LOCK).
- **변경 없음.** 브랜드 톤은 문구(Tone & Manner)와 컬러로 반영하고, 폰트 스케일은 유지 권장.
- **선택:** 대화체 강조를 위해 `--tx-body-lg` 사용 비율을 강조 문구에 늘리는 가이드만 문서화.

### 2.4 로고·SVG 자산

| 자산 | 현행 | 기획안 반영 방안 |
|------|------|------------------|
| **심볼 로고** | `gilaime_nav.svg` 내 `#icon-gilime-logo` — 지도핀 형상, 상단 라임+흰색 내부 | **신규:** 머리 부분이 **8방위 나침반 단면(동그란 라임 단면)** 인 지도핀 SVG 제작 후 교체. 단색 `fill="currentColor"` 사용 시 `color: var(--c-primary)` 로 라임 적용. |
| **로고 사용처** | `route_finder.php`, `issues.php` 등 `g-page-head-with-logo` | 동일 위치 유지, 새 심볼로 스왑. |
| **아이콘 스프라이트** | `gilaime_nav.svg` (icon-home, icon-issue, icon-route 등) | stroke/currentColor 규칙 유지. 활성 색은 `var(--c-primary)` 로 통일 (기존 `#03c75a`, `#2f80ff` 제거 정책 유지). |

- **파일 위치:** `public/assets/icons/gilaime_nav.svg` (기존) 또는 `public/assets/icons/gilime_logo_symbol.svg` (로고만 분리 시).
- **규격:** viewBox 통일(예: 24x24 또는 32x32), 단색 플랫, 접근성용 `aria-hidden`/대체 텍스트 유지.

### 2.5 전역 스타일링 체크리스트

- [ ] `01_tokens.css`에 위 Brand / Asphalt / Issue Amber(잠시멈춤·노란불) 토큰 반영 및 기존 alias 매핑.
- [ ] `05_DESIGN_TOKENS_SPEC.md`, `03_UIUX_BRAND_SYSTEM.md` 에 신규 토큰 문서화.
- [ ] 홈·길찾기·이슈 등에서 HEX 직접 사용 제거 및 토큰으로 치환.
- [ ] 로고 SVG 신규 제작 후 `icon-gilime-logo` 교체 및 배포 경로 반영.
- [ ] `SOT_GILAIME_SVG_ICON_SYSTEM.md` 에 active 컬러를 `var(--c-primary)` 기준으로 수정.

---

## 3. Core UI 컴포넌트 설계 — 길라임 스위치

### 3.1 정의

- **이름:** 길라임 스위치(Gilime Switch).
- **역할:** 앱 상단의 **이슈 토글(ON/OFF)**.  
  - **OFF:** 일반 경로만 표시, 포인트 컬러 최소 사용.  
  - **ON:** 임시 셔틀 포함 우회 경로 노출, 앱 포인트 컬러를 라임으로 강조.

### 3.2 위치·구조

- **위치:** 앱 상단(홈: 검색바 위 또는 검색바와 같은 줄).  
  - 예: `public/user/home.php` 상단 영역, 이슈 필터 칩(`#g-home-chips`) 위 또는 왼쪽.
- **DOM 예시 (의미만):**

```html
<div class="g-gilime-switch-wrap" role="group" aria-label="이슈 모드">
  <button type="button"
          class="g-gilime-switch"
          id="g-gilime-switch"
          role="switch"
          aria-checked="false"
          aria-label="임시 셔틀 포함 경로 보기">
    <span class="g-gilime-switch__track">
      <span class="g-gilime-switch__thumb"></span>
    </span>
    <span class="g-gilime-switch__label g-gilime-switch__label--off">길라임 끔</span>
    <span class="g-gilime-switch__label g-gilime-switch__label--on" hidden>길라임 켬</span>
  </button>
</div>
```

### 3.3 상태별 UI/UX 정의

| 상태 | `aria-checked` | 시각 | 동작 |
|------|----------------|------|------|
| **OFF** | `false` | 트랙: Neutral 배경(outline). 썸: 회색/아스팔트. 라벨: "길라임 끔" | 일반 경로만 조회. 상단·시트 포인트 컬러 최소화. |
| **ON** | `true` | 트랙: 라임 배경(`--c-primary`). 썸: 흰색, 오른쪽. 라벨: "길라임 켬" | 임시 셔틀 포함 경로 노출. 상단/시트에 라임 포인트 강조(필터 칩·버튼·배지 등). |
| **Focus** | — | `box-shadow: 0 0 0 3px var(--c-primary-ring)` | 키보드 포커스 시 링 표시. |
| **Disabled** | — | opacity 0.5, pointer-events: none | API 또는 기능 비활성 시. |

### 3.4 스타일링 방안

- **트랙:**  
  - OFF: `background: var(--c-outline);` 또는 `--c-surface-variant`, `border-radius: var(--r-pill);`  
  - ON: `background: var(--c-primary);`
- **썸:**  
  - 크기: 높이 24px, 너비 24px 등 터치 타깃 44px 확보를 위해 패딩으로 보완.  
  - ON: `transform: translateX(100%)` (또는 트랙 너비의 절반만큼 이동), `background: var(--c-on-primary);`
- **라벨:**  
  - `--tx-label` 또는 `--tx-body-sm`, OFF 시 `--c-text-subtle`, ON 시 `--c-primary` 또는 `--c-on-primary`(배경이 라임일 때는 흰색).
- **전환:** `transition: background 0.2s ease, transform 0.2s ease` (prefers-reduced-motion 시 축소/제거).

### 3.5 JS 연동

- 스위치 클릭 시 `aria-checked` 토글.
- 상태를 전역(예: `window.GILAIME_ISSUE_MODE` 또는 데이터 속성) 또는 URL/세션에 반영.
- 경로 검색·이슈 필터·지도 오버레이가 해당 상태를 읽어 **임시 셔틀 포함 여부** 및 **라임 강조 여부** 결정.
- 기존 홈 JS(`home_map.js` 등)의 이슈/경로 로직과 연동하여, ON일 때만 셔틀 포함 API 호출 또는 필터 적용.

### 3.6 접근성

- `role="switch"`, `aria-checked`, `aria-label` 필수.
- 키보드로 포커스 이동 및 Space로 토글 가능.
- 스크린 리더: "임시 셔틀 포함 경로 보기, 스위치, 꺼짐" / "켜짐" 안내.

---

## 4. Tone & Manner (다국어/텍스트) 적용 방안

### 4.1 원칙

- **방향:** 하드코딩된 딱딱한 문구를 **친절한 대화체**로 교체 (토스·당근 톤).
- **적용 범위:** 빈 상태(Empty State), 버튼 라벨, 안내 문구, 에러/이슈 메시지.
- **구조:** 단계적으로 **텍스트 키 → 메시지** 매핑 테이블 도입 후, PHP/JS에서 키로 참조.

### 4.2 가이드라인

1. **문장 종결:** "~해 주세요.", "~할 수 있어요." 등 해요체 유지.
2. **주어:** "길라임이 ~", "우리가 ~" 처럼 서비스가 친구처럼 말하는 톤 허용.
3. **금지:** "확인하십시오", "데이터가 없습니다" 등 경어체·격식체 지양.
4. **길이:** 한 줄 안내는 가능한 짧게, 필요 시 두 줄까지.
5. **다국어:** 키 기반이면 추후 `lang/ko.php`, `lang/en.php` 등으로 확장 가능.

### 4.3 주요 텍스트 매핑 테이블 (예시)

| 키 (key) | 현행 문구 (딱딱한 톤) | 제안 문구 (친절한 대화체) | 비고 |
|----------|------------------------|----------------------------|------|
| `search.placeholder` | 정류장 또는 지하철역을 검색해주세요! | 어디로 갈까요? 정류장·역 이름을 입력해 보세요. | 검색창 placeholder |
| `search.aria` | 장소 검색 시작 | 장소 검색하기 | aria-label |
| `route.from.placeholder` | 출발지 | 출발지 입력 | 출발 입력창 |
| `route.to.placeholder` | 도착지 입력 | 도착지 입력 | 도착 입력창 |
| `route.cta.search` | 경로 검색 | 경로 찾기 | 버튼 |
| `route.cta.guide` | 바로 안내시작 | 바로 안내 시작할게요 | CTA 버튼 |
| `route.result.back` | ← 다시 검색 | 다시 검색할게요 | 오버레이 |
| `route.result.only` | 결과만 보기 | 결과만 볼게요 | 오버레이 |
| `route.empty` | (없음) | 아직 저장한 경로가 없어요. 이슈에서 셔틀을 구독해 보세요! | 빈 상태 |
| `issue.tab.latest` | 최신이슈 1건 | 지금 뜨는 이슈 | 칩 라벨 (현재도 유사) |
| `issue.headline` | (이슈 헤드라인) | 지금 뜨는 이슈 | 헤드라인 |
| `issue.empty` | 이슈가 없습니다 | 지금 알려진 이슈가 없어요. 잠시 뒤 다시 확인해 주세요! | 빈 상태 |
| `sheet.saved.empty` | 저장한 항목이 없습니다 | 아직 저장한 장소가 없어요. 검색해서 저장해 보세요! | 시트 빈 상태 |
| `sheet.route.empty` | (없음) | 구독한 경로가 없어요. 이슈에서 셔틀 노선을 구독해 보세요. | 경로 탭 빈 상태 |
| `switch.off` | — | 길라임 끔 | 길라임 스위치 라벨 |
| `switch.on` | — | 길라임 켬 | 길라임 스위치 라벨 |
| `switch.aria` | — | 임시 셔틀 포함 경로 보기 | 스위치 aria-label |
| `slogan.primary` | — | 대중교통이 잠시 멈출 때, 길라임을 켜세요. | 랜딩/빈 상태 등 (잠시멈춤 → 길라임 ON → 막힘 없는 경로) |
| `slogan.secondary` | — | 멈춰버린 도시를 연결하는 초록불, 길라임 | 보조 슬로건 |

### 4.4 적용 방식 제안

1. **Phase 1:**  
   - `app/inc/lang/` 또는 `app/inc/copy/` 에 `ko.php` 배열로 위 키-문구 매핑 정의.  
   - 예: `return [ 'search.placeholder' => '어디로 갈까요? ...', ... ];`
2. **Phase 2:**  
   - 각 페이지/레이아웃에서 `require` 후 `$copy['search.placeholder']` 형태로 출력.  
   - JS가 필요한 경우 `window.GILAIME_COPY = <?= json_encode($copy) ?>` 등으로 주입.
3. **Phase 3:**  
   - 다국어 시 `locale`에 따라 `en.php` 로드하도록 확장.
4. **주의:** 관리자 배너·이슈 제목 등 DB 기반 콘텐츠는 기존처럼 운영자가 직접 입력. 위 테이블은 **시스템 고정 문구**만 대상.

---

## 5. 단계별 적용 로드맵 (Action Plan)

### Phase 1 — 토큰·로고·문서 (우선순위: 높음)

| 순서 | 작업 | 산출물 | 비고 |
|------|------|--------|------|
| 1.1 | `01_tokens.css`에 라임 Primary(#7ED957 계열), Asphalt, Issue Amber(잠시멈춤·노란불) 토큰 반영 및 기존 alias 유지 | 수정된 `01_tokens.css` | HEX는 이 파일에만 |
| 1.2 | SoT 문서 업데이트 (`05_DESIGN_TOKENS_SPEC.md`, `03_UIUX_BRAND_SYSTEM.md`) | 갱신된 md | 새 토큰·의도 기록 |
| 1.3 | 로고 SVG 제작 — 8방위 나침반 단면 지도핀, 단색 currentColor | `gilaime_nav.svg` 내 symbol 또는 별도 파일 | 디자이너 산출물 연동 |
| 1.4 | `icon-gilime-logo` 교체 및 사용처에서 라임 색 적용 확인 | 배포 가능 로고 | route_finder, issues 등 |
| 1.5 | 홈·길찾기·시트 CSS에서 HEX 직접 사용 제거, 토큰으로 치환 | 08_adapter_home 등 | SoT 준수 |

### Phase 2 — 길라임 스위치 + BX 반영 (우선순위: 높음)

| 순서 | 작업 | 산출물 | 비고 |
|------|------|--------|------|
| 2.1 | 길라임 스위치 HTML/CSS 컴포넌트 추가 (상단 위치, OFF/ON/Focus 상태) | `08_adapter_home.css` 또는 `05_components_core.css`, home.php 스니펫 | 접근성 포함 |
| 2.2 | 스위치 JS 연동 — 상태 저장, 경로/이슈 API와 연동(임시 셔틀 포함 여부) | `home_map.js` 또는 별도 모듈 | 기존 이슈 필터와 정책 정리 |
| 2.3 | ON 시 상단·시트 포인트 컬러 라임 강조 (필터 칩·CTA·배지) | CSS 변수 또는 body class | 예: `.g-gilime-on` |
| 2.4 | 빈 상태(Empty State) 1차 반영 — 슬로건·안내 문구 교체 (하드코딩 → 키 참조 준비) | home, route, issue 시트 등 | Phase 3와 연계 |

### Phase 3 — 카피·다국어·일관성 (우선순위: 중간)

| 순서 | 작업 | 산출물 | 비고 |
|------|------|--------|------|
| 3.1 | 시스템 문구용 키-문구 테이블 파일 도입 (`app/inc/lang/ko.php` 등) | copy 배열 | 위 매핑 테이블 기준 |
| 3.2 | PHP 뷰에서 키로 문구 출력하도록 변경 (placeholder, aria-label, 빈 상태 문구 등) | 수정된 home.php, route_finder.php, 시트 마크업 등 | 점진 교체 |
| 3.3 | JS에서 사용하는 문구를 `window.GILAIME_COPY` 또는 data 속성으로 주입 후 사용 | home_map.js 등 | 동적 라벨·토스트 |
| 3.4 | 슬로건 노출 위치 확정 및 반영 ("대중교통이 잠시 멈출 때~" 등) | 랜딩·로그인 전·빈 상태 | 기획 확인 |
| 3.5 | (선택) 다국어 구조만 준비 — `locale` 파라미터, `en.php` 스켈레톤 | 구조만 | 실제 영문 문구는 별도 단계 |

### 우선순위 요약

- **먼저:** Phase 1 (토큰·로고·SoT) → Phase 2 (길라임 스위치 + ON 시 라임 강조).
- **이어서:** Phase 3 (카피 키 도입 및 교체, 슬로건).
- **유지:** `design_system_css_links()` 체인, 라임 배경 시 흰색 글씨/아이콘 규칙(`.cursor/rules/gilime-lime-on-brand.mdc`), 접근성(포커스·터치 타깃).

---

## 부록 — 참조

- **디자인 시스템:** `docs/DESIGN_SYSTEM/GILIME_DESIGN_SYSTEM_MASTER_v1.0/` (01~08)
- **토큰 SoT:** `docs/DESIGN_SYSTEM/.../05_DESIGN_TOKENS_SPEC.md`, `docs/SOT/03_UIUX_BRAND_SYSTEM.md`
- **CSS 체인:** `app/inc/design_system_css.php` → `public/assets/css/00_reset.css` ~ `08_adapter_home.css`
- **아이콘 SoT:** `docs/ui/SOT_GILAIME_SVG_ICON_SYSTEM.md`, `public/assets/icons/gilaime_nav.svg`
- **규칙:** `.cursor/rules/gilime-lime-on-brand.mdc`, `gilime-radius-tokens.mdc`

---

*이 문서는 코드 수정 없이 기획·설계만 다룹니다. 실제 구현 시 위 단계별 계획에 따라 순차 적용하면 됩니다.*
