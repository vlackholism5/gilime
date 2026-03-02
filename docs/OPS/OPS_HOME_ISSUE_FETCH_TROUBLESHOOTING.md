# 홈 이슈 연동 점검 (이슈가 안 보일 때)

## 0. 원래 이슈 화면처럼 안 나올 때 (원인 정리)

첨부한 레퍼런스처럼 **저장한 이슈 + 지금 이슈 Top3 카드**가 나오려면:

| 원인 | 화면에 보이는 것 | 조치 |
|------|------------------|------|
| **이슈 API 요청 실패** (URL 오류, 404, 500, 네트워크) | "이슈를 불러오지 못했습니다. 새로고침 해 주세요." | 아래 1·2번으로 URL·API 확인. |
| **API는 성공했지만 items 빈 배열** | "등록된 이슈가 없습니다" (빈 placeholder) | DB에 발행 이슈 확인(3번). 관리자에서 이슈 발행. |
| **다른 홈 페이지 사용** | "저장한 이슈" 섹션 없음, 탭이 "이슈/경로"로만 보임 | **유저 홈** 사용: `/user/home.php` (탭: 지금 뜨는 이슈 \| 셔틀버스 노선구독). |

- **저장한 이슈** 블록은 localStorage `gilime_issue_favs`에 즐겨찾기가 있을 때만 표시됩니다.

## 1. 확인 순서

### 1) 브라우저에서 API 직접 호출
- URL 예: `http://localhost/gilime_mvp_01/public/api/home/issues.php?limit=20`
- **200 + JSON** `{ "ok": true, "items": [ ... ] }` → API·경로 정상. DB에 발행된 이슈가 없을 수 있음.
- **404** → `APP_BASE` 또는 서버 라우팅 확인. 홈 URL에 `?debug=1` 붙인 뒤 콘솔의 `[G1-HOME] 이슈 요청:` 로그에서 사용 중인 URL 확인.
- **500** → `public/api/home/issues.php` 또는 DB 오류. 서버/ PHP 로그 확인.

### 2) 홈 페이지 디버그 모드
- 홈 URL에 `?debug=1` 추가 후 콘솔 확인:
  - `[G1-HOME] 이슈 요청: ...` → 실제 요청 URL
  - `[G1-HOME] 이슈 수: N` → 수신 건수
  - `[G1-HOME] 이슈 로드 실패:` → 네트워크/URL 오류

### 3) DB 발행 이슈 확인
```sql
SELECT COUNT(*) AS total,
       SUM(CASE WHEN published_at IS NOT NULL THEN 1 ELSE 0 END) AS published
FROM app_alert_events;
```
- `published = 0` 이면 API가 빈 배열을 주는 것이 정상. 관리자에서 이슈 발행(published_at 설정) 후 다시 확인.

## 2. API Base 동작

- 이슈 API URL은 **fetch 시점**의 `window.GILAIME_API_BASE`로 만듦.
- `GILAIME_API_BASE`가 비어 있으면:
  1) **현재 경로에 `/public/`이 있으면** 그 앞까지를 base로 사용 (예: `…/public/user/home.php` → base `/gilime_mvp_01`).
  2) **경로에 `/public/`이 없으면** 첫 path 세그먼트를 앱 루트로 사용 (예: `/gilime_mvp_01/user/home.php` → base `/gilime_mvp_01` → URL `/gilime_mvp_01/public/api/home/issues.php`).
- `app/inc/config/config.php`의 `APP_BASE`와 홈에서 설정하는 `GILAIME_API_BASE`가 일치하는지 확인.

## 3. 참고

- 홈 스크립트: `public/assets/js/home_map.js` (이슈 fetch·렌더링).
- API: `public/api/home/issues.php` (출력: `app_alert_events` 중 `published_at IS NOT NULL`).
