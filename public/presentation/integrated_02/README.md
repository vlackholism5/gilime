# 발표자료 통합버전_02

유저 화면 시나리오 기반 데모 시연이 포함된 HTML 슬라이드(PPT 대체).

## 구성

- **reveal.js** — 슬라이드 전환, 키보드 내비게이션, 발표자 모드
- **DemoPlayer** — 시나리오 JSON 기반 단계별 시연(stepper)
- **GSAP** — step별 애니메이션(fadeIn, listStaggerIn, overlayOpen 등)
- **GILIME 디자인 토큰** — theme.css / demo-screens.css

## 실행 방법

- **웹 서버 필요**: `fetch` 사용으로 `file://`에서는 동작하지 않습니다.
- XAMPP 기준: `http://localhost/gilime_mvp_01/public/presentation/integrated_02/index.html`
- 또는 프로젝트 루트에서 `php -S localhost:8080` 후 `http://localhost:8080/public/presentation/integrated_02/index.html`

## 조작

| 동작 | 설명 |
|------|------|
| ← / → / 스페이스 | 슬라이드 이전/다음 |
| F | 전체화면 |
| S | 발표자 모드(노트·다음 슬라이드 미리보기) |
| 데모 슬라이드 내 **다음** 버튼 | 시연 step만 진행(슬라이드는 넘어가지 않음) |

## 폴더 구조

```
integrated_02/
  index.html          # 진입점
  theme.css           # GILIME 토큰
  deck.css            # 슬라이드·데모 컨테이너
  deck.js             # reveal 초기화, 데모 슬라이드 연동
  data/
    scenario.json     # 시나리오 정의(flows, steps, dataRef)
    mock/
      issues.json
      routes_3.json
  demo/
    DemoPlayer.js     # step 엔진
    animations.js     # GSAP 매핑
    registry.js       # Screen 등록
    demo-screens.css  # 데모 기기 내 UI
    screens/
      HomeScreen.js
      SearchOverlayScreen.js
      RouteResultScreen.js
```

## 시나리오 수정

`data/scenario.json`에서 steps 추가/수정 후 저장하면, 새로고침 시 반영됩니다.  
`dataRef`로 `data/mock/*.json`을 참조하면 해당 데이터가 Screen에 전달됩니다.
