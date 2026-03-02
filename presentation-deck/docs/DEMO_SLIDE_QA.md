# 데모 슬라이드 수동 QA 시나리오

데모 슬라이드에서 "녹화본처럼" 자연스러운 연출과 Dev Note, 중복 클릭 방지가 기대대로 동작하는지 점검한다.

---

## 사전 조건

- `npm run dev` 또는 `npm run preview`로 덱 실행
- 4번째 슬라이드(데모: 경로 검색)로 이동

---

## 1. step 진행 · locked 상태

| # | 동작 | 기대 결과 |
|---|------|-----------|
| 1.1 | 데모 슬라이드 진입 직후 | "1 / 2" 표시, 홈 화면(지도+시트+이슈 카드)이 fadeIn으로 등장 |
| 1.2 | **다음** 버튼 한 번 클릭 | 즉시 **다음** 버튼 비활성화(회색), step 2 진행 시작 |
| 1.3 | step 2 진행 중 **다음** 버튼을 연타 | 추가 클릭 무시(locked), 리스트 stagger 애니메이션만 한 번 재생 |
| 1.4 | 리스트 애니메이션 종료 후 | **다음** 버튼 다시 활성화, "2 / 2" 유지, 마지막 step이면 버튼 비활성 유지 |

---

## 2. delay

| # | 동작 | 기대 결과 |
|---|------|-----------|
| 2.1 | step 1 → 2 전환 시 | scenario의 `delay: 200` 적용: 클릭 후 약 0.2초 뒤에 결과 화면(Result) 렌더·listStaggerIn 시작 |
| 2.2 | step 0 → 1 전환 시 | `delay: 0`: 클릭 직후 홈 화면 표시 |

---

## 3. UI 연출

| # | 항목 | 점검 내용 |
|---|------|-----------|
| 3.1 | **리스트 등장** | step 2에서 경로 결과 3개 항목이 순차 등장, 살짝 위로 튀었다 내려오는 overshoot(back.out) 느낌 |
| 3.2 | **버튼 클릭**(다른 화면에 버튼이 있을 경우) | scale 눌림 → ripple 퍼짐 → 스피너 잠깐 회전 후 사라짐 (현재 route_search에는 클릭 타겟 버튼 없음; 필요 시 scenario에 click step 추가) |
| 3.3 | **타이핑**(type step 있을 경우) | 커서(\|) 깜빡임 + 글자 단위 입력. (현재 route_search에는 type step 없음; 필요 시 scenario에 type step 추가) |
| 3.4 | **지도/패널** | panelPanZoom 사용 step이 있으면 pan/zoom 느낌의 transform 전환 (현재 시나리오에는 미사용) |

---

## 4. Dev Note 패널

| # | 동작 | 기대 결과 |
|---|------|-----------|
| 4.1 | 데모 슬라이드 진입 직후 | 오른쪽 하단에 "Dev Note" 버튼만 보임, 패널은 숨김 |
| 4.2 | "Dev Note" 클릭 | 패널 열림, 현재 step의 dataRef·devNote·action·screen 등 한 줄로 표시 |
| 4.3 | step 1일 때 패널 내용 | "dataRef: … · devNote: 홈 Screen 렌더… · action: render · screen: Home" 등 |
| 4.4 | **다음** 클릭 후 step 2로 전환 | 패널이 열려 있으면 step 2 기준으로 갱신(mock/routes_3.json, listStaggerIn 등) |
| 4.5 | "Dev Note" 다시 클릭 | 패널 닫힘 |
| 4.6 | 다른 슬라이드로 이동 후 데모 슬라이드 복귀 | Dev Note 패널/토글 초기화, 다시 숨김 상태 |

---

## 5. 성능 · 토큰

| # | 항목 | 점검 내용 |
|---|------|-----------|
| 5.1 | 60fps | step 전환·리스트 stagger·fadeIn 시 끊김 없이 부드럽게 재생 (DevTools Performance로 확인 가능) |
| 5.2 | blur/filter | 과한 blur/filter 미사용. 버튼 연출은 scale·opacity·transform 위주 |
| 5.3 | 디자인 토큰 | 데모 영역·Dev Note·버튼·리스트가 theme.css 토큰(색, 간격, 반경)만 사용, 임의 hex/px 없음 |

---

## 6. onEnter / onExit (동작 검증)

| # | 동작 | 기대 결과 |
|---|------|-----------|
| 6.1 | **다음** 클릭 시점 | 이전 step에 대한 onExit 호출 후, delay 후 새 step에 대한 onEnter 호출 후 렌더·애니메이션 |
| 6.2 | Dev Note | onStepEnter 시점에 패널 내용이 해당 step으로 갱신됨 |

---

## 체크리스트 요약

- [ ] 1.2~1.4: locked 상태에서 연타 무시, 애니 종료 후 버튼 재활성화
- [ ] 2.1: step 2 진입 전 약 0.2초 delay
- [ ] 3.1: 리스트 overshoot
- [ ] 4.1~4.5: Dev Note 토글·내용 갱신
- [ ] 5.1~5.3: 60fps·토큰 준수

---

## 데모 스크립트 (경로 검색 · 대체수단)

경로 검색 데모에서 “이슈 켰을 때 대체수단이 나온다”를 설명할 때 사용할 한 문단은 **docs/reports/ROUTE_SEARCH_ALTERNATIVE_OPTION_OPTION_A.md** §4 참고. 요지: 이슈 OFF면 후보 그대로, ON이면 정책으로 일부 차단되고 **남은 후보 중 1순위를 ‘대체수단 추천’으로 태깅**해 노출한다고만 설명하고, 별도 셔틀 구간/신규 노선 삽입은 주장하지 않는다.
