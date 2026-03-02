# 발표 실전용 기능 테스트 체크리스트

## 변경 파일 목록

| 파일 | 변경 내용 |
|------|-----------|
| `src/demo/DevNote.ts` | `toggle()` 추가, `DevNoteApi` 타입 export |
| `src/deck/shortcuts.ts` | **신규** — D/N/R 단축키 (Dev Note 토글, step 다음, flow reset) |
| `src/deck/persist.ts` | **신규** — 상태 저장/복원, `?persist=1`, localStorage |
| `src/deck/deck.ts` | persist 연동, 복원 시 `slide()` 호출, mount 옵션, 단축키 등록, 체크박스 연동 |
| `src/deck/deck.css` | 발표자 모드 가독성 CSS, 상태 복원 토글 스타일 |
| `src/deck/reveal.d.ts` | `getIndices()`, `slide()` API 추가 |
| `src/demo/DemoPlayer.ts` | `start(initialStepIndex?)`, `runStep(..., { skipAnimation })`, DATA_BASE에 `import.meta.env.BASE_URL` 반영 |
| `src/demo/mount.ts` | `MountOptions` (getRestoreState, saveState, getSlideIndex), 복원 시 `start(initialStep)` |
| `index.html` | 상태 복원 체크박스 마크업 |
| `vite.config.ts` | `base: './'` (정적 호스팅) |

---

## 1. 발표자 모드 (reveal.js)

| # | 동작 | 기대 결과 |
|---|------|-----------|
| 1.1 | 슬라이드 화면에서 **S** 키 | 발표자 모드 창/뷰 열림 (현재 슬라이드 + 다음 슬라이드 미리보기) |
| 1.2 | 발표자 모드에서 현재/다음 슬라이드 | 글자 크기·데모 영역이 잘 보임 (clamp·데모 컨테이너 max-height 적용) |
| 1.3 | 데모 슬라이드가 다음 슬라이드로 보일 때 | 미리보기에서도 데모 플레이어·버튼이 축소되어 보임 |

---

## 2. 단축키 (데모 슬라이드에서만 유효)

| # | 동작 | 기대 결과 |
|---|------|-----------|
| 2.1 | **D** 키 | Dev Note 패널 열림/닫힘 토글 (버튼 클릭과 동일) |
| 2.2 | **N** 키 | 현재 데모 step 한 단계 진행 (다음 버튼과 동일, locked 중이면 무시) |
| 2.3 | **R** 키 | 현재 데모 flow 리셋 후 step 0부터 다시 시작 |
| 2.4 | 입력창 포커스 시 D/N/R | 입력 중에는 단축키 무시 (이벤트 전파 차단) |
| 2.5 | 데모가 아닌 슬라이드에서 D/N/R | 아무 동작 없음 (또는 reveal 기본 동작만) |

---

## 3. 상태 저장/복원 (옵션)

| # | 동작 | 기대 결과 |
|---|------|-----------|
| 3.1 | **상태 복원** 체크박스 체크 후 슬라이드/step 이동 | 이동 시마다 localStorage에 `slideIndex`, `demoStepIndex`(데모일 때) 저장 |
| 3.2 | 데모 슬라이드에서 step 2까지 진행 후 **새로고침** | 같은 슬라이드(데모)의 step 2 화면으로 복원 (애니 없이) |
| 3.3 | 일반 슬라이드 2번으로 이동 후 새로고침 | 슬라이드 2번으로 복원 |
| 3.4 | **상태 복원** 체크 해제 후 새로고침 | 복원하지 않음 (항상 1번 슬라이드부터) |
| 3.5 | URL에 `?persist=1` 추가 후 접속 | 체크박스와 무관하게 이번 세션에서 복원 활성화, 복원 후 저장도 동작 |

---

## 4. 정적 호스팅 (dist)

| # | 동작 | 기대 결과 |
|---|------|-----------|
| 4.1 | `npm run build` 후 `dist/` 업로드 | `dist/index.html`, `dist/assets/*`, `dist/data/*` 모두 포함 |
| 4.2 | 서버 루트에 dist 내용 배포 (예: `https://example.com/`) | `https://example.com/index.html` 접속 시 슬라이드·데모·데이터 정상 로드 |
| 4.3 | 서브경로에 배포 (예: `https://example.com/deck/`) | `base: './'`로 상대 경로 사용 → `https://example.com/deck/index.html` 접속 시 `./data/`, `./assets/` 정상 요청 |
| 4.4 | `npx vite preview` 또는 로컬 정적 서버로 dist 서빙 | 새로고침·단축키·persist 동작 |

---

## 5. 통합 시나리오

| # | 시나리오 | 확인 항목 |
|---|----------|-----------|
| 5.1 | 발표자 모드 + 단축키 | S로 발표자 뷰 → 데모 슬라이드에서 D로 Dev Note → N으로 step 진행 → R로 리셋 |
| 5.2 | 복원 E2E | 상태 복원 체크 → 데모에서 step 1 → 새로고침 → step 1 화면 유지 |
| 5.3 | 정적 호스팅 | dist를 다른 경로에 올린 뒤 접속 → 5장 슬라이드 + 데모 + data fetch 성공 |

---

## 요약 체크

- [ ] 1.1~1.3 발표자 모드
- [ ] 2.1~2.5 단축키 D/N/R
- [ ] 3.1~3.5 상태 복원 옵션
- [ ] 4.1~4.4 dist 정적 호스팅
- [ ] 5.1~5.3 통합 시나리오
