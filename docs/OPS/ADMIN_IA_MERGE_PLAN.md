# Admin IA 머지 — 교차검증 계획 및 안전 실행 순서 (롤백 포함)

**목표:** Admin IA 머지 전 단계별 검증·최소 diff·롤백 전략만 수립. 기존 `/public/admin/*` 라우트 동작 훼손 금지.

**제약:**  
- 다른 페이지 include 금지 (pipelines에서 `require route_review.php` 등 금지).  
- 301 사용 금지. **302만** 사용.  
- `login.php` 수정 금지.

---

## 1) Admin 진입 페이지 목록 (`public/admin/*.php`)

| # | 파일 | 비고 |
|---|------|------|
| 1 | `index.php` | 문서 허브. `require_admin()` 있음. |
| 2 | `login.php` | 로그인. 수정 금지. |
| 3 | `logout.php` | 로그아웃. auth만 사용, `require_admin()` 없음. |
| 4 | `doc.php` | 문서 상세. `auth.php`만 있고 **`require_admin()` 없음** (ping 시 조기 exit). |
| 5 | `doc_ping.php` | ping 응답만. 인증 없음. |
| 6 | `alert_event_audit.php` | 알림 감사. |
| 7 | `alias_audit.php` | Alias 감사. |
| 8 | `alert_ops.php` | 알림 운영. |
| 9 | `upload_pdf.php` | PDF 업로드. |
| 10 | `route_review.php` | 경로 검수. |
| 11 | `review_queue.php` | 검수 대기. |
| 12 | `ops_summary.php` | 운영 요약. |
| 13 | `ops_dashboard.php` | 운영 대시보드. |
| 14 | `issue_ops.php` | 이슈 관리. |
| 15 | `workflow.php` | 관리자 콘솔(실무 대시). |
| 16 | `notice_ops.php` | 공지/이벤트. |
| 17 | `ops_control.php` | 운영 제어. |
| 18 | `tutorial_test.php` | 튜토리얼. |
| 19 | `run_job.php` | POST 전용. HTML 없음. |
| 20 | `import_candidate_review.php` | POST 후 리다이렉트. |
| 21 | `parse_match.php` | 액션. |
| 22 | `promote.php` | 액션. |
| 23 | `run_gpt_review.php` | 액션. |
| 24 | `export_candidates.php` | 액션. |

**총 24개 PHP.**  
- **인증 진입:** `require_admin()` 호출 파일 21개 (login, logout, doc_ping 제외; doc.php는 비-ping 시 인증 없음 → 별도 보안 검토 권장).  
- **풀 HTML 보일러플레이트:** `admin_header.php` include 하는 페이지는 모두 자체 `<!doctype html>`, `<head>`, `<body>`, `render_admin_nav()`, `render_admin_header()` 후 본문 출력.  
- **공유 레이아웃:** 단일 wrapper include 구조는 없음. 각 페이지가 동일 패턴(admin_header + design_system_css 등)으로 자체 전체 HTML 출력.

---

## 2) 인증 진입 패턴

- **정의:** `app/inc/auth/auth.php` 내 `require_admin()`.  
- **호출 위치:**  
  - 대부분: `require_once ... admin_header.php` 다음 줄에 `require_admin();`  
  - `run_job.php`, `import_candidate_review.php`, `parse_match.php`, `promote.php`, `run_gpt_review.php`, `export_candidates.php`: `auth.php` 직후 `require_admin();` (헤더 없음).  
- **예외:**  
  - `doc.php`: `require_admin()` 없음 (ping이 아닐 때도 인증 없음).  
  - `doc_ping.php`, `logout.php`, `login.php`: `require_admin()` 없음.

---

## 3) 풀 HTML vs 공유 레이아웃

- **풀 HTML 보일러플레이트:**  
  `index.php`, `workflow.php`, `ops_dashboard.php`, `alert_ops.php`, `route_review.php`, `review_queue.php`, `doc.php`, 기타 `admin_header` 사용 페이지는 모두 **각자** `<!doctype html>`, `<head>`, `<body>`, `render_admin_nav()`, `render_admin_header()`, 본문, `</main></body></html>` 출력.  
- **공유 레이아웃:**  
  별도 “한 번만 정의한 레이아웃 + 콘텐츠만 include” 구조 없음. `admin_header.php`는 네비/브레드크럼/로그아웃 **함수**만 제공.

---

## 4) 단계별 최소 diff 제안

### Phase 1: `dashboard.php` 생성 + `index.php`에서 302 리다이렉트

**목적:** 새 진입점 `dashboard.php` 추가, `index.php`는 302로만 전환.

**주의:** Phase 1만 적용 시 현재 “문서 허브” 내용은 `index.php`에서 더 이상 제공되지 않음. 문서 허브 유지가 필요하면 Phase 1 안에 또는 별도 단계로 `doc_hub.php` 등에 기존 `index.php` 본문 복사 후, `dashboard.php`에서 해당 URL로 링크하는 방식 권장.

| 항목 | 내용 |
|------|------|
| **파일 목록** | 신규: `public/admin/dashboard.php` / 수정: `public/admin/index.php` |
| **diff (dashboard.php)** | 새 파일. 최소: `declare(strict_types=1);` + `require_once auth.php` + `require_once admin_header.php` + `require_once design_system_css.php` + `require_admin();` + 동일 보일러플레이트(네비·헤더) + 제목 "Admin Dashboard" + 필요 시 링크 목록(문서 허브 등). **다른 페이지 require/include 금지.** |
| **diff (index.php)** | 기존 본문 제거 후 상단에만: `require_once auth.php`; `require_admin();` 후 `header('Location: ' . APP_BASE . '/admin/dashboard.php', true, 302); exit;` |
| **검증** | 1) `GET /admin/index.php` → 302, `Location: .../admin/dashboard.php`. 2) `GET /admin/dashboard.php` → 200, HTML. 3) 기존 `/admin/route_review.php` 등 직접 URL 200 유지. |
| **롤백** | `dashboard.php` 삭제. `index.php`를 git/백업에서 복원(기존 문서 허브 본문 복구). |

---

### Phase 2: `work_queue.php` + `pipelines/*` 링크 허브만

**목적:** `work_queue.php`와 `pipelines/` 하위 페이지를 “링크 허브”로만 추가. 기존 페이지를 include/require 하지 않음.

| 항목 | 내용 |
|------|------|
| **파일 목록** | 신규: `public/admin/work_queue.php`, `public/admin/pipelines/route_review.php`, `public/admin/pipelines/review_queue.php` (필요 시 동일 패턴으로 `pipelines/upload_pdf.php` 등 추가). |
| **diff (work_queue.php)** | auth + admin_header + design_system_css + `require_admin();` + 동일 보일러플레이트 + "작업 대기열" 제목 + 기존 페이지로 가는 링크만 (예: `route_review.php`, `review_queue.php`, `upload_pdf.php` 등). **다른 PHP include/require 금지.** |
| **diff (pipelines/*.php)** | 각 파일: auth + admin_header + design_system_css + `require_admin();` + 보일러플레이트 + 해당 파이프라인 제목 + `../route_review.php` 등 **링크만**. **`require route_review.php` 등 금지.** |
| **검증** | 1) `GET /admin/work_queue.php` → 200. 2) `GET /admin/pipelines/route_review.php` 등 → 200, 링크 클릭 시 기존 페이지로 이동. 3) 기존 `route_review.php`, `review_queue.php` 등 직접 호출 200 유지. |
| **롤백** | `work_queue.php` 삭제. `public/admin/pipelines/` 디렉터리 및 내부 PHP 전부 삭제. |

---

### Phase 3: `deployments.php` + `logs.php` 링크 허브만

**목적:** 배포·로그 진입용 링크 허브만 추가.

| 항목 | 내용 |
|------|------|
| **파일 목록** | 신규: `public/admin/deployments.php`, `public/admin/logs.php` |
| **diff** | 각 파일: auth + admin_header + design_system_css + `require_admin();` + 동일 보일러플레이트 + "배포" / "로그" 제목 + 향후 해당 기능으로 갈 링크만. **다른 페이지 include/require 금지.** |
| **검증** | 1) `GET /admin/deployments.php` → 200. 2) `GET /admin/logs.php` → 200. 3) 기존 admin 라우트 동작 변화 없음. |
| **롤백** | `deployments.php`, `logs.php` 삭제. |

---

## 5) 실행·검증·롤백 체크리스트

### 공통 전제
- [ ] 현재 `main` 또는 작업 브랜치에서 `public/admin/*` 직접 접근으로 주요 페이지 200 확인.
- [ ] `login.php` 수정 없음 유지.
- [ ] 모든 리다이렉트는 **302**만 사용 (301 금지).

### Phase 1
- [ ] `dashboard.php` 생성 (auth + admin_header + require_admin + 최소 HTML, 링크만).
- [ ] `index.php`를 302 리다이렉트 전용으로 수정 (기존 본문 제거).
- [ ] (선택) 문서 허브 유지 시 `doc_hub.php`에 기존 index 본문 복사 후 dashboard에서 링크.
- [ ] 검증: `GET /admin/index.php` → 302 → `dashboard.php`, `GET /admin/dashboard.php` → 200.
- [ ] 롤백: `dashboard.php` 삭제, `index.php` 복원.

### Phase 2
- [ ] `work_queue.php` 생성 (링크 허브만).
- [ ] `pipelines/` 생성 및 `pipelines/*.php` 링크 허브만 추가 (include 금지).
- [ ] 검증: work_queue, pipelines/* 200, 기존 route_review 등 직접 URL 200.
- [ ] 롤백: `work_queue.php` 삭제, `pipelines/` 전체 삭제.

### Phase 3
- [ ] `deployments.php`, `logs.php` 생성 (링크 허브만).
- [ ] 검증: 두 URL 200, 기존 라우트 유지.
- [ ] 롤백: 두 파일 삭제.

### 머지 후
- [ ] 전체 admin 진입 URL 스모크 테스트 (로그인 → 각 메뉴 클릭).
- [ ] 기존 북마크/외부 링크 중 `index.php` 사용처는 302 후 `dashboard.php`로 이동함을 문서화.

---

## 6) 최소 diff 스니펫 (참고용)

### Phase 1 — index.php 상단만 (기존 본문 대체)

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/inc/auth/auth.php';
require_admin();
header('Location: ' . (defined('APP_BASE') ? APP_BASE : '') . '/admin/dashboard.php', true, 302);
exit;
```

### Phase 1 — dashboard.php (뼈대만)

- `declare(strict_types=1);`
- `require_once __DIR__ . '/../../app/inc/auth/auth.php';`
- `require_once __DIR__ . '/../../app/inc/admin/admin_header.php';`
- `require_once __DIR__ . '/../../app/inc/design_system_css.php';`
- `require_admin();`
- 동일한 `<!doctype html>` ~ `</body></html>` 구조 (제목 "Admin Dashboard", `render_admin_nav();`, `render_admin_header([['label' => '대시보드', 'url' => null]], false);`, 필요 시 문서 허브 등 링크 목록만).

### Phase 2 / Phase 3
- 동일 패턴: auth → admin_header → design_system_css → require_admin → 보일러플레이트 → 제목 + 링크만.  
- **어디에도 `require 'route_review.php';` 등 페이지 include 없음.**

---

**문서 끝.** 구현 시 위 단계와 제약만 따르면 기존 `/public/admin/*` 라우트를 깨지 않고 Admin IA 머지를 진행할 수 있음.
