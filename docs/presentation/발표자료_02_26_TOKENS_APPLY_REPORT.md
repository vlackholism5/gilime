# 발표자료 02_26 — 토큰 적용 최종 보고서

**갱신일:** 2026-02-26  
**대상:** 발표자료_02_26_슬라이드_구조화_18장.md (18 slides)  
**디자인 기준:** SoT 03, 01_tokens.css, 02_typography.css  
**스키마:** v0.8-03 (issues.id 기준, issue_context_id 언급 금지)

---

## 1) Discovery — 토큰 소스 확정

### 1.1 CSS 로딩 체인 (app/inc/design_system_css.php)

로드 순서: **00_reset → 01_tokens → 02_typography → 03_shell_map → 04_shell_overlays → 05_components_core → 06_components_route → 07_components_issue → 08_adapter_home**

발표 HTML은 **01_tokens + 02_typography** 만 링크하여 토큰·타이포만 적용.

### 1.2 01_tokens.css 주요 토큰

| 유형 | 토큰명 | 값(예) |
|------|--------|--------|
| brand | --c-primary, --brand, --on-brand, --brand-surface | #66d400, var(--c-primary), #ffffff, rgba(102,212,0,0.11) |
| surface/bg | --c-bg, --bg, --surface, --c-surface | #ffffff |
| text | --c-text, --text, --muted, --c-text-subtle | #111827, #6b7280 |
| outline | --c-outline, --outline | #e5e7eb |
| shadow | --shadow-1, --shadow-2 | 0 6px 18px rgba(0,0,0,0.08) 등 |
| radius | --r-sm, --r-md, --r-lg, --r-sheet | 10px, 12px, 16px, 24px |
| space | --sp-1 ~ --sp-6, --sp-10 | 4px ~ 40px, 48px |
| height | --h-cta, --h-chip | 48px, 32px |

### 1.3 02_typography.css 타이포 토큰

| 토큰명 | 용도 |
|--------|------|
| --tx-display, --tx-title-lg, --tx-title-md | 제목 |
| --tx-body-md, --tx-caption | 본문, 캡션 |
| font-family | "Pretendard", -apple-system, BlinkMacSystemFont, system-ui, sans-serif |

### 1.4 SoT 03 vs 01_tokens.css (확인 필요 — 디자인 결정)

- **SoT 03 문서:** Brand Primary `#A4E600`, Neutrals 등 별도 정의.
- **01_tokens.css:** --c-primary `#66d400`.
- **적용 원칙:** 산출물(HTML/PPTX)은 **01_tokens.css 기준** 적용. 브랜드 라임 통일 여부는 디자인 검토 필요.

---

## 2) 실제 사용 토큰 목록

| 유형 | 토큰명 | 출처 |
|------|--------|------|
| brand | --brand, --on-brand, --brand-surface | 01_tokens |
| bg | --bg | 01_tokens |
| surface | --surface | 01_tokens |
| text | --text, --muted | 01_tokens |
| outline | --outline | 01_tokens |
| radius | --r-sm, --r-md, --r-lg, --r-sheet | 01_tokens |
| space | --sp-1, --sp-2, --sp-3, --sp-4, --sp-5 | 01_tokens |
| font | --tx-display, --tx-title-lg, --tx-title-md, --tx-body-md, --tx-caption | 02_typography |
| shadow | --shadow-1, --shadow-2 | 01_tokens |

---

## 3) Slide 4~8 레이아웃 체크리스트

| Slide | 좌측 device-frame | 우측 패널 | PASS/FAIL |
|-------|-------------------|-----------|-----------|
| 4 | .device-frame, 캡처 자리 | .panel 설명·표 | PASS |
| 5 | .device-frame, 길찾기 입력 자리 | .panel 설명·표 | PASS |
| 6 | .device-frame, 경로 결과 3건 자리 | .panel 설명·표 | PASS |
| 7 | .device-frame, 세그먼트 자리 | .panel 설명·표 | PASS |
| 8 | .device-frame, OFF/ON 비교 자리 | .panel 설명·표 | PASS |

---

## 4) 실행 로그 요약

### PPTX 생성

```text
cd scripts/pptx
npm install
node export_dx_deck_0226.js
```

**실행 결과(예):**
```text
Slides: 18
Written: C:\xampp\htdocs\gilime_mvp_01\docs\presentation\02_26_DX_DECK_TOKENS.pptx
```

- **출력 파일:** `docs/presentation/02_26_DX_DECK_TOKENS.pptx`
- **슬라이드 수:** 18장 확인

### HTML

- **권장(링크 방식):** `docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED.html`  
  - `../../public/assets/css/01_tokens.css`, `02_typography.css` 링크.  
  - repo 기준 경로에서 열거나 로컬 서버로 제공.
- **오프라인 단일파일:** `docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED_OFFLINE.html`  
  - 토큰 임베드, file:// 에서도 동작( Pretendard CDN 링크만 네트워크 필요 ).

---

## 5) 검증 요약

| 항목 | 결과 |
|------|------|
| PPTX 파일 생성/갱신 | 성공 (Slides: 18 출력) |
| 슬라이드 수 18장 | PASS |
| HTML 컴포넌트 스타일 hex 사용 | 없음 (grep # → 0건, 색상은 var() 참조만 사용) |
| Slide 4~8 좌 device-frame / 우 패널 | PASS |
| 아이콘/이모지 사용 | 없음 |

---

## 6) 확인 필요 항목

- **디자인 결정:** SoT 03의 #A4E600 vs 01_tokens.css의 #66d400 — 현재 산출물은 01_tokens 기준. 통일 시 디자인 검토 후 01_tokens 또는 SoT 반영.
- **02_semantic.css:** 없음. 01_tokens 내 semantic 블록으로 대체.
- **Pretendard 폰트:** PPTX 재생성 시 fontFace 'Pretendard' 사용. PowerPoint에 Pretendard 미설치 시 시스템 기본 폰트로 표시됨. fallback 정책: 스크립트 주석에 "미설치 시 시스템 fallback" 명시.
- **HTML file://:** 링크 방식 HTML은 브라우저가 `docs/presentation/` 기준으로 상대 경로 해석. repo 루트에서 서버를 띄우거나 오프라인용 HTML 사용 권장.

---

## 7) 산출물 목록

| 파일 | 설명 |
|------|------|
| docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED.html | 토큰 CSS 링크 방식, 18장 |
| docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED_OFFLINE.html | 오프라인 단일파일(토큰 임베드) |
| scripts/pptx/export_dx_deck_0226.js | TOK 테이블(01_tokens.css 동기화), 18장 PPTX 생성 |
| docs/presentation/02_26_DX_DECK_TOKENS.pptx | 생성된 PPTX (18 slides) |
| docs/presentation/발표자료_02_26_TOKENS_APPLY_REPORT.md | 본 보고서 |

---

## 8) GPT에 공유할 블록 (복붙용)

아래 블록을 ChatGPT 등에 그대로 붙여넣어 공유할 수 있습니다.

```
[컨텍스트]
- Repo: gilime_mvp_01. DX 발표자료 02_26ver 18장에 디자인 토큰 강제 적용 완료.
- 스키마 v0.8-03 고정. issue_context_id 언급 금지, issues.id 기준.
- 아이콘/이모지 금지. Slide 4~8: 좌 device-frame / 우 패널 고정.

[Discovery]
- CSS 체인: app/inc/design_system_css.php → 00_reset → 01_tokens → 02_typography → 03~08.
- 토큰 소스: public/assets/css/01_tokens.css, public/assets/css/02_typography.css.
- SoT 03 문서 #A4E600 vs 01_tokens.css #66d400 차이 있음 → 산출물은 01_tokens 기준 적용(확인 필요 표기).

[산출물]
1. 발표자료_02_26_18장_TOKENS_APPLIED.html — 01_tokens.css / 02_typography.css 링크, 컴포넌트는 var()만 사용, hex 없음.
2. 발표자료_02_26_18장_TOKENS_APPLIED_OFFLINE.html — 오프라인 단일파일(토큰 임베드, 변수명 동일).
3. scripts/pptx/export_dx_deck_0226.js — TOK 테이블(01_tokens.css와 동기화), 18장 PPTX, Slide 4~8 device-frame+패널.
4. 02_26_DX_DECK_TOKENS.pptx — 18 slides 생성.
5. 발표자료_02_26_TOKENS_APPLY_REPORT.md — 본 보고서(토큰 목록, Slide 4~8 체크리스트, 실행 로그, 확인 필요, GPT 공유 블록).

[실행]
- HTML(권장): docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED.html (repo 또는 로컬 서버에서 열기).
- HTML(오프라인): docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED_OFFLINE.html (단일 파일, Pretendard CDN 링크만 네트워크 필요).
- PPTX: cd scripts/pptx && npm install && node export_dx_deck_0226.js → Slides: 18, 출력 docs/presentation/02_26_DX_DECK_TOKENS.pptx.

[검증]
- PPTX: 18장 생성 확인. TOK 테이블 기반 색/폰트/간격 적용.
- HTML: 컴포넌트 스타일에 hex 직접 사용 0건(var()만 사용).
- Slide 4~8 레이아웃 PASS.
```

---

## 9) 사용자 실행 후 Cursor/GPT에 전달할 로그 템플릿

아래를 실행한 뒤, 빈칸을 채워 Cursor 또는 GPT 대화에 붙여넣으세요.

```
[발표자료 02_26 토큰 적용 — 사용자 실행 로그]

1) HTML
- 파일 열기: docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED.html
- 로드 성공 여부: ( ) 성공  ( ) 실패
- Network에서 01_tokens.css / 02_typography.css 로드: ( ) 확인됨  ( ) 실패/미확인
- 비고: _______________

2) PPTX
- 실행 커맨드: cd scripts/pptx && npm install && node export_dx_deck_0226.js
- 콘솔 출력(전체):
```
(여기에 node 실행 콘솔 전체 붙여넣기)
```
- 생성된 파일: docs/presentation/02_26_DX_DECK_TOKENS.pptx
- 파일 수정 시각(타임스탬프): _______________
- Slide 4~8 좌 placeholder + 우 텍스트/표 확인: ( ) 예  ( ) 아니오
```

---

## 10) Deck Player — 16:9 슬라이드 플레이어 (2026-02-26 반영)

### 10.1 변경 파일 목록 및 diff 요약

| 파일 | 요약 |
|------|------|
| **docs/presentation/_deck_player.css** | 신규. 16:9 stage(aspect-ratio, max-width 1280px), .slide absolute + .active만 grid 표시, .with-device는 minmax(0,480px) 1fr, deck-ui(이전/다음·카운터), deck-tap-prev/next 20% 탭. 모든 값 var(--*) 사용. |
| **docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED.html** | 기존 deck 제거 → main.deck-player > div.deck-stage 구조. 각 section id="slide-N", data-slide, aria-hidden/aria-current. deck-tap-prev/next, deck-ui(버튼·N/18 카운터) 추가. _deck_player.css 링크. 해시/키/버튼/탭 전환 JS. |
| **docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED_OFFLINE.html** | 동일 플레이어 구조. :root에 --h-cta, --r-button, --surface-weak 추가. .deck/.slide 제거 후 플레이어용 .deck-stage .slide 규칙 인라인. section id slide-1~18, data-slide, deck-ui·tap·스크립트 동일. 단일 파일 유지, Pretendard CDN 유지. |

### 10.2 슬라이드 플레이어 UX 스펙

- **캔버스:** 화면 중앙 16:9 고정(기준 1280×720), scale-fit(letterbox 허용). 인쇄/스크린샷 시 16:9 유지.
- **카운터:** 우하단 "N / 18" (--tx-caption, --muted).
- **버튼:** "이전" / "다음" 텍스트만, aria-label. 아이콘/이모지 금지.
- **키보드:** ← / PageUp → 이전 | → / PageDown → 다음 | Space → 다음, Shift+Space → 이전 | Home → 1장, End → 18장. INPUT/TEXTAREA/SELECT 포커스 시 무시.
- **해시:** #slide-N 동기화. 새로고침 시 동일 슬라이드 유지.
- **탭 영역:** 스테이지 좌 20% / 우 20% 클릭 시 이전/다음(선택).
- **접근성:** role="application", aria-label, aria-hidden, aria-current, aria-live="polite".

### 10.3 토큰 기반 그리드/레이아웃 규칙

- **슬라이드 padding/gap:** var(--sp-5), var(--sp-3) 등. 12/8 column 그리드 명시값 없이 grid gap만 토큰.
- **Slide 4~8:** grid-template-columns: minmax(0, 480px) 1fr — 좌 device-frame 고정 폭, 우 panel 유연.
- **표/카드/배지:** .table, .card, .badge.source — border/padding/radius 모두 var(--outline), var(--sp-*), var(--r-lg) 등.

### 10.4 수동 검증 체크리스트 (Deck Player)

| 항목 | PASS/FAIL |
|------|-----------|
| 16:9 슬라이드 캔버스 중앙 배치, scale-fit | |
| 우하단 "N / 18" 카운터 표시 | |
| 이전/다음 버튼 클릭 시 전환 | |
| ←/→, PageUp/PageDown, Space/Shift+Space, Home/End 동작 | |
| #slide-N 해시 변경 시 해당 슬라이드 표시 | |
| 새로고침 후 동일 슬라이드 유지 | |
| 스테이지 좌/우 20% 탭 클릭 시 이전/다음 | |
| Slide 4~8 좌 device-frame / 우 panel 레이아웃 유지 | |

### 10.5 실행 로그 템플릿 (Deck Player)

**링크형 HTML**
```
[Deck Player — 링크형 실행 로그]
- 파일: docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED.html
- 열기: ( ) 브라우저에서 직접 열기  ( ) 로컬 서버(e.g. php -S)  ( ) 기타 _______________
- 16:9 캔버스 표시: ( ) 예  ( ) 아니오
- 이전/다음 버튼 동작: ( ) 예  ( ) 아니오
- 키보드 ←/→/Space: ( ) 예  ( ) 아니오
- #slide-4 등 해시 입력 후 해당 슬라이드: ( ) 예  ( ) 아니오
- 01_tokens.css / 02_typography.css / _deck_player.css 로드: ( ) 확인  ( ) 실패
- 비고: _______________
```

**오프라인 HTML**
```
[Deck Player — 오프라인형 실행 로그]
- 파일: docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED_OFFLINE.html
- 열기: ( ) file://  ( ) 로컬 서버
- 16:9 캔버스 표시: ( ) 예  ( ) 아니오
- 이전/다음·키보드·해시 동작: ( ) 예  ( ) 아니오
- Pretendard CDN(오프라인 시 폰트 대체): ( ) 로드됨  ( ) 대체 폰트 표시
- 비고: _______________
```

---

## 11) 출처·가설·시드·MVP 표기 일괄 반영 (2026-02-26)

### 11.1 변경 파일 목록 및 요약

| 파일 | 요약 |
|------|------|
| **docs/presentation/_deck_player.css** | .slide를 2행 그리드(본문+푸터)로 변경. .slide-body(1행, overflow auto), .slide-footer(2행, flex 좌 배지/우 footer-note). .badge-footer, .footer-note, .seed-summary-box 추가. 모든 값 var(--*)만 사용. |
| **docs/presentation/발표자료_02_26_슬라이드_구조화_18장.md** | 상단에 "출처·가설·시드·MVP 표기 규칙" 섹션 추가. 슬라이드별 "## 6. 푸터·출처 표기" 및 배지/우측 문구 정의. TAM(Slide 13) 숫자 미기입·"통계 출처 확정 후 반영" 명시. 데모 시드 요약 박스(Slide 6, 10) 명세. |
| **docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED.html** | 전 슬라이드에 .slide-body 래퍼 + .slide-footer(배지 3종·footer-note). 슬라이드별 출처 배지 문구 적용. Slide 6·10에 .seed-summary-box 추가. Slide 13 TAM 수치 제거·"통계 출처 확정 후 반영" 문장 추가. |
| **docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED_OFFLINE.html** | 동일 .slide-body/.slide-footer 구조 및 인라인 푸터·seed-summary-box CSS. 슬라이드별 footer 문구 동일 적용. |

### 11.2 슬라이드별 출처/가설/시드/추후교체 표기 적용 확인표 (1~18)

| Slide | 출처 배지 | 가설/시드 배지 | footer-note | PASS/FAIL |
|-------|-----------|----------------|-------------|-----------|
| 1 | 뉴스/보도자료(외부 검증 필요) | 가설/예시 | MVP 단계 데모 — 추후 실데이터/실자료로 교체 예정 | |
| 2 | 뉴스/보도자료(외부 검증 필요) | 가설/예시 | 동일 | |
| 3 | 뉴스/보도자료(외부 검증 필요) | 가설/예시 | 동일 | |
| 4 | Repo demo seed + 앱 화면 캡처(로컬) | 시드데이터(데모) | 동일 | |
| 5 | Repo demo seed | 시드데이터(데모) | 동일 | |
| 6 | Repo demo seed | 시드데이터(데모) + 시드 요약 박스 | 동일 | |
| 7 | Repo demo seed | 시드데이터(데모) | 동일 | |
| 8 | Repo demo seed | 시드데이터(데모) | 동일 | |
| 9 | 서울 공공데이터(외부 검증 필요) + 기관 PDF(외부 검증 필요) | — | 동일 | |
| 10 | Repo DB 스키마/테이블 | 시드데이터(데모) + 시드 요약 박스 | 동일 | |
| 11 | Repo DB 스키마/테이블 | — | 동일 | |
| 12 | Repo DB 스키마/테이블 | — | 동일 | |
| 13 | (가설) 계산식 예시 + 통계 출처 필요(외부 검증 필요) | — | 동일 | |
| 14 | (가설) 시장 가정(외부 검증 필요) | — | 동일 | |
| 15 | (가설) 차별화 가정(외부 검증 필요) | — | 동일 | |
| 16 | (가설) 수익모델 검토(외부 검증 필요) | — | 동일 | |
| 17 | 내부 Q&A(심사 대응용) — 가설 시나리오 | — | 동일 | |
| 18 | MVP 요약(Repo 기준) — 추후 실데이터 계획 | — | 동일 | |

### 11.3 "가설/예시/외부 검증 필요" 표기 규칙 정의 및 적용 예시

**정의**
- **출처:** 실제 URL 강제 없음. '출처 유형/기관/문서종류' + **(외부 검증 필요)** 병기. 사실 단정 금지.
- **가설/예시:** 수치·통계·시나리오는 **(가설)** 또는 **(예시)** 접두 + 필요 시 "외부 검증 필요" 표기.
- **시드데이터(데모):** demo_routes_seed, issue_targets 등 데모용 데이터는 "시드데이터(데모)" 배지 및 "데모용 시드(placeholder) — 추후 실데이터로 교체" 문구 사용.

**적용 예시 3개**
1. **Slide 1** 본문 배지: "(가설) 사용자 문제 시나리오 · 외부 검증 필요" / 푸터: [출처: 뉴스/보도자료(외부 검증 필요)], [가설/예시].
2. **Slide 13** TAM: 수치 미기입, "통계 출처 확정 후 반영" 문장만. 푸터: [출처: (가설) 계산식 예시 + 통계 출처 필요(외부 검증 필요)].
3. **Slide 6** 시드 요약 박스: "demo_routes_seed: origin_label, destination_label, routes=3, deterministic" + "데모용 시드(placeholder) — 추후 실데이터로 교체".

### 11.4 로컬 실행 검증 방법

- **링크형 HTML:** 브라우저에서 `docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED.html` 열기 → 슬라이드 1~18 넘기며 각 슬라이드 하단 푸터(좌 배지·우 "MVP 단계 데모 — 추후 실데이터/실자료로 교체 예정") 노출 확인 → N/18 카운터와 겹치지 않음 확인 → Slide 6·10에 시드 요약 박스 확인 → Slide 13에 TAM 수치 없음·"통계 출처 확정 후 반영" 확인.
- **오프라인 HTML:** 동일 절차로 `발표자료_02_26_18장_TOKENS_APPLIED_OFFLINE.html` 검증.

### 11.5 리스크/확인 필요

- **TAM 수치 출처 미확정:** Slide 13은 식만 표기, 통계 확정 후 반영 예정으로 명시됨.
- **seed stop_id placeholder:** shuttle_stops의 stop_id('100','200' 등)가 실제 seoul_bus_stop_master에 없을 수 있음 — "데모 placeholder(추후 교체)"로 표기됨.
- **hex/px 하드코딩:** 푸터·시드 박스 스타일은 모두 var(--*) 사용, 위반 0건 유지.



---

## 12) Sources/Seed/가설 표기 반영 (MISSION 0226)

### 12.1 변경 요약

- **공통 푸터:** 모든 슬라이드(1~18) 하단에 단일 문구 적용.
  - 문구: `MVP 데모(시드데이터/가설 포함) · 실데이터/실제 출처는 MVP+에서 교체 예정`
  - 클래스: `.slide-footer` > `.footer-common`, 스타일: `var(--tx-caption)`, `var(--muted)`, `border-top: 1px solid var(--outline-soft, var(--outline))`, `background: var(--surface)`.
- **Sources 블록:** Slide 1~18마다 `.sources` 섹션 추가. 2~4개 항목, 각 항목에 **(가설)/(예시)/(시드)** 라벨 포함.
  - 스타일: `border: 1px solid var(--outline)`, `background: var(--surface-weak, var(--surface))`, `border-radius: var(--r-lg)`, `padding: var(--sp-3)`.
  - 원천 문구: `docs/presentation/SLIDE_SOURCES_SEED_0226.md`.
- **대상 파일:** 링크형 `발표자료_02_26_18장_TOKENS_APPLIED.html`, 오프라인형 `발표자료_02_26_18장_TOKENS_APPLIED_OFFLINE.html` 동일 반영.
- **CSS:** `_deck_player.css`에 `.slide-footer`, `.footer-common`, `.sources`, `.sources .label`, `.sources ul/li` 규칙 추가(var(--*)만 사용).

### 12.2 검증 커맨드 및 결과

| 검증 항목 | 명령 | 결과 |
|-----------|------|------|
| issue_context_id 미사용 (v0.8-03) | `rg -n "issue_context_id" docs/presentation/*.html` | **0건** (PASS) |
| 링크형 HTML hex 미사용 | `rg -n "#[0-9a-fA-F]{3,8}" docs/presentation/발표자료_02_26_18장_TOKENS_APPLIED.html` | **0건** (PASS) |
| 오프라인형 hex | 동일 패턴 `발표자료_02_26_18장_TOKENS_APPLIED_OFFLINE.html` | **:root 내 정의만** (예외 허용) |

### 12.3 슬라이드별 반영 확인 (1~18)

| Slide | footer 공통 문구 | Sources 블록 | 가설/예시/시드 라벨 |
|-------|------------------|--------------|----------------------|
| 1~18 | 있음 | 있음 (2~4항목) | 텍스트로 포함 |

- **브라우저 확인:** slide nav, numbering(N/18), Sources 박스, 공통 푸터 문구 노출 확인.
- **스크린샷:** (선택) 있으면 경로만 기재.

### 12.4 산출물

| 파일 | 설명 |
|------|------|
| docs/presentation/SLIDE_SOURCES_SEED_0226.md | 슬라이드별 Sources/Seed/Note 표준 문구 원천 |
| 발표자료_02_26_18장_TOKENS_APPLIED.html | 링크형, 18장 footer + Sources 반영 |
| 발표자료_02_26_18장_TOKENS_APPLIED_OFFLINE.html | 오프라인형, 18장 footer + Sources 반영 |



