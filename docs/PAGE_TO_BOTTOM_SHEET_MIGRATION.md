# 페이지 → 바텀시트 이전 목록

**목적:** 현재 별도 페이지로 있는 기능을 **유저 앱(홈)** 의 바텀시트에서 모두 수행 가능하도록 옮기고, 이전이 끝나면 해당 **유저 페이지**를 삭제한다.

**범위:** `public/user/` 사용자 페이지만 해당. **관리자 페이지(`public/admin/` 등)는 페이지→페이지(풀 페이지) 방식으로 기존처럼 유지**하며, 바텀시트 이전 대상이 아니다.

**기준:** 유저 하단 네비/사이드 드로어 링크.

---

## 1. 현재 페이지 vs 바텀시트 상태

| 페이지 | 하는 일 | 바텀시트 대응 | 비고 |
|--------|----------|----------------|------|
| **issues.php** | 전체 이슈 목록 (필터·정렬·페이징) | `issue_list` 뷰 있음 | 필터/정렬/페이징 시트에 반영 여부 확인 필요 |
| **issue.php** | 이슈 상세 1건 | `issue_detail` 뷰 있음 | 링크만 홈+시트 열기로 바꾸면 대체 가능 |
| **route_finder.php** | 길찾기 (출발/도착 입력 + 결과) | 홈 검색 오버레이 + 시트 `route` / `route_detail` | 진입 링크를 전부 홈 오버레이(+ 옵션 쿼리)로 변경 후 페이지 삭제 |
| **routes.php** | 노선 구독/해제 (전체 노선 테이블) | 없음 | 시트에 “노선 구독 관리” 뷰 또는 saved 탭 내 블록 추가 필요 |
| **my_routes.php** | 마이노선 (구독 현황 + 구독 노선 알림) | 시트 `saved` (저장한 장소 \| 저장한 경로) | saved 뷰에 구독 수·최근 알림 등 my_routes와 동일 내용 채우면 대체 가능 |
| **alerts.php** | 알림 목록 (타입/노선 필터, delivery 기록) | 없음 | 시트 새 뷰 `alerts` 또는 issue_list와 탭/필터 통합 |
| **notices.php** | 공지/이벤트 (공지사항 \| 이벤트 탭) | 없음 | 시트 새 뷰 `notices` 또는 메뉴에서만 진입 후 시트로 표시 |
| **journey.php** | 구독 노선별 여정/정류장 목록 | 없음 | 시트 새 뷰 `journey` 또는 saved 경로 클릭 시 해당 노선 정류장 표시 |

---

## 2. 이전 시 필요한 작업 (요약)

### 2.1 이미 시트에 있는 것 — 링크·진입만 정리

- **issue.php**
  - `issue.php?id=123` 링크를 모두 `home.php#issue/123` 또는 `home.php?sheet=issue_detail&id=123` 형태로 변경.
  - 홈 로드 시 쿼리/해시에 따라 시트를 `issue_detail`로 열고 해당 이슈 로드.
- **issues.php**
  - 하단 네비 “이슈”를 `issues.php`가 아니라 `home.php` + 시트 `issue_list` 열기로 변경.
  - (선택) 시트 `issue_list`에 필터/정렬/페이징이 없으면 추가.

### 2.2 길찾기 — 전부 홈 오버레이 + 시트로

- **route_finder.php**
  - “이슈 기반 길찾기”, “길찾기”, 네비/드로어의 길찾기 링크를 `home.php`로 하고, 홈에서 검색 오버레이 열기 (필요 시 `?open=search` 또는 `?from=…&to=…&issue_id=…` 등으로 초기값 전달).
  - 경로 결과는 계속 시트 `route` / `route_detail`에만 표시 (별도 페이지 없음).
  - 위 적용 후 `route_finder.php` 삭제.

### 2.3 저장/마이노선 — saved 뷰 보강

- **my_routes.php**
  - 시트 `saved` 뷰에서 “저장한 경로”를 my_routes와 동일하게: 구독 노선 수, 최근 알림 N건 등.
  - 하단 네비 “저장”을 `my_routes.php` → `home.php` + 시트 `saved` 열기로 변경.
  - 적용 후 `my_routes.php` 삭제.

### 2.4 노선 구독/해제 — 시트에 새 블록 또는 뷰

- **routes.php**
  - 바텀시트에 “노선 구독 관리” 블록 추가 (예: saved 탭 안에 “노선 구독 관리” 섹션 또는 별도 시트 뷰).
  - 현재 routes.php의 테이블(구독/해제) 로직을 API 또는 홈 JS에서 호출해 시트 안에 동일 UI 구현.
  - 사이드 드로어 “마이노선” 링크를 홈 + 시트 saved(또는 노선 구독 블록)로 변경.
  - 적용 후 `routes.php` 삭제.

### 2.5 알림 — 시트에 알림 뷰 또는 이슈와 통합

- **alerts.php**
  - 바텀시트에 `alerts` 뷰 추가하거나, `issue_list`에 “알림” 필터/탭 추가해 동일 목록·필터 제공.
  - delivery 기록 등 기존 alerts.php 동작 유지.
  - 알림으로 들어오는 링크를 홈 + 시트 alerts(또는 issue_list)로 변경.
  - 적용 후 `alerts.php` 삭제.

### 2.6 공지/이벤트 — 시트에 공지 뷰

- **notices.php**
  - 바텀시트에 `notices` 뷰 추가 (공지사항 | 이벤트 탭, 진행중/전체 보기).
  - 메뉴(드로어)에 “공지/이벤트” 링크를 홈 + 시트 `notices` 열기로 변경.
  - 적용 후 `notices.php` 삭제.

### 2.7 구독 노선 여정 — 시트에 여정 뷰

- **journey.php**
  - 바텀시트에 `journey`(또는 `route_stops`) 뷰 추가: 구독 노선 선택 시 해당 노선 정류장 목록 표시.
  - saved “저장한 경로”에서 노선 클릭 시 기존 journey.php로 가지 않고 시트 `journey`로 전환 + 해당 노선 id 전달.
  - 적용 후 `journey.php` 삭제.

---

## 3. 삭제 예정 페이지 (이전 완료 후)

- `public/user/issue.php`
- `public/user/issues.php`
- `public/user/route_finder.php`
- `public/user/routes.php`
- `public/user/my_routes.php`
- `public/user/alerts.php`
- `public/user/notices.php`
- `public/user/journey.php`

(설정 등 다른 페이지는 별도 유지.)

---

## 4. 관리자 페이지

- **관리자(admin)는 이전 대상이 아님.** 계속 풀 페이지로 관리된다.
- 로그인 → 메뉴/사이드바 등으로 페이지 간 이동하는 기존 방식 유지.

---

## 5. 네비/드로어 변경 요약

- **하단 네비**
  - 홈: `home.php` 유지.
  - 이슈: `issues.php` → `home.php` + 시트 `issue_list`.
  - 저장: `my_routes.php` → `home.php` + 시트 `saved`.
- **사이드 드로어**
  - 마이노선: `my_routes.php` → `home.php` + 시트 `saved`(또는 노선 구독 블록).
  - 설정: `settings.php` 유지 (이전 범위 아님).
- **기타**
  - 모든 `route_finder.php` 링크 → 홈 + 검색 오버레이.
  - 모든 `issue.php?id=…` → 홈 + 시트 `issue_detail`.
  - 공지/이벤트 링크 → 홈 + 시트 `notices` (구현 후).

---

이 문서는 “어떤 것들이 있나요?”에 대한 목록이자, 수정이 끝난 뒤 페이지를 삭제하기 위한 체크리스트로 사용하면 됩니다.
