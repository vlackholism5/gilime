# 02_TOKEN_ENFORCEMENT_STRATEGY — GILIME v1.0 (LOCK)

## 목표
- UI 구현은 "토큰 기반"으로만 진행
- adapter는 레이아웃 glue만 허용, 토큰 정의/임의 컬러/임의 shadow 생성 금지

---

## 1) 토큰 사용 규칙 (LOCK)

### 1.1 금지
- HEX 직접 사용 금지: `#fff`, `#FFFFFF`, `#0f0`, `#11223344` 등
- RGBA 직접 사용 금지: `rgba(255,255,255,0.96)` 등
- 임의 컬러 명칭 금지: `--primary`, `--secondary` 같은 모호 토큰(정의 없이 사용 금지)

### 1.2 허용
- `01_tokens.css`에 정의된 토큰만 사용
- 예외(허용): `border-radius: 999px;` (pill 형태 표준 표현)
  - 단, 가능하면 `var(--r-pill)`이 있으면 그걸 사용

### 1.3 adapter(08_*)의 책임 범위
- 페이지별 레이아웃/간격/배치 조정만
- core/components에서 제공되는 클래스/토큰을 조합하여 적용
- 신규 토큰 정의 금지
- 신규 "컴포넌트 성격" 스타일(버튼 시스템/카드 시스템)을 adapter에 만들지 말 것

---

## 2) 검사 커맨드 (PowerShell) (LOCK)

### 2.1 HEX/RGBA 직접값 검사
```powershell
cd C:\xampp\htdocs\gilime_mvp_01
Select-String -Path "public\assets\css\08_adapter_home.css" -Pattern "#[0-9a-fA-F]{3,8}\b"
Select-String -Path "public\assets\css\08_adapter_home.css" -Pattern "rgba\("