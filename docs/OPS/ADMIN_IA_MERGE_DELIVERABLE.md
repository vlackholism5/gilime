# Admin IA 점진 병합 — Deliverable

## 1) 생성 파일 목록

| 파일 | 비고 |
|------|------|
| `public/admin/dashboard.php` | 신규 생성 (Phase 1) |
| `public/admin/work_queue.php` | 스펙에 맞게 재작성 (기존 있음) |
| `public/admin/pipelines/ingest.php` | 스펙에 맞게 재작성 |
| `public/admin/pipelines/shuttle.php` | 스펙에 맞게 재작성 |
| `public/admin/pipelines/notices.php` | 스펙에 맞게 재작성 |
| `public/admin/pipelines/policy.php` | 스펙에 맞게 재작성 |
| `public/admin/deployments.php` | 스펙에 맞게 재작성 |
| `public/admin/logs.php` | 스펙에 맞게 재작성 |

- `public/admin/pipelines/` 디렉토리는 기존 존재. 파일 4개만 수정/덮어씀.

## 2) 수정 파일 목록

| 파일 | 변경 내용 |
|------|-----------|
| `public/admin/index.php` | 본문 전부 제거. `require auth` → `require_admin()` → `header('Location: ' . APP_BASE . '/admin/dashboard.php', true, 302); exit;` 만 유지. |

- `login.php` 수정 없음.
- 기존 `public/admin/*` 파일 삭제/이동/이름변경 없음.

## 3) 각 파일 Skeleton 코드

### dashboard.php

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/inc/auth/auth.php';
require_once __DIR__ . '/../../app/inc/admin/admin_header.php';
require_once __DIR__ . '/../../app/inc/design_system_css.php';
require_admin();
$base = defined('APP_BASE') ? APP_BASE : '';
$adminBase = $base . '/admin';
// h() 헬퍼
?>
<!doctype html>... render_admin_nav(); render_admin_header([['label' => 'Admin Dashboard', 'url' => null]], false);
// 본문: 제목 "Admin Dashboard", 링크 카드 — Work Queue, Pipelines(ingest), Deployments, Logs, User Preview
// 하단 User Preview 섹션 (Home / Notices / Issues, 새 탭)
<?php render_admin_tutorial_modal(); ?>
```

### index.php (수정 후)

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/inc/auth/auth.php';
require_admin();
header('Location: ' . APP_BASE . '/admin/dashboard.php', true, 302);
exit;
```

### work_queue.php

```php
// auth + admin_header + design_system_css + require_admin()
// 본문 링크: review_queue.php, route_review.php, upload_pdf.php, alert_ops.php
// 하단 User Preview (Home / Notices / Issues)
```

### pipelines/ingest.php

```php
// auth + admin_header + design_system_css + require_admin()
// 링크: upload_pdf.php, review_queue.php
// User Preview
```

### pipelines/shuttle.php

```php
// 링크: route_review.php
// User Preview
```

### pipelines/notices.php

```php
// 링크: notice_ops.php, issue_ops.php
// User Preview
```

### pipelines/policy.php

```php
// 링크: alias_audit.php, alert_event_audit.php
// User Preview
```

### deployments.php

```php
// 링크: promote.php, run_job.php
// User Preview
```

### logs.php

```php
// 링크: alias_audit.php, alert_event_audit.php, export_candidates.php
// User Preview
```

## 4) 검증 URL 목록

- Base: `http://localhost/gilime_mvp_01` (또는 실제 APP_BASE 값)

| 목적 | URL |
|------|-----|
| Phase 0 존재 확인 | `.../public/admin/workflow.php`, `.../public/admin/index.php` (리다이렉트 전 호출 시 302 → dashboard) |
| Dashboard 고정 | `.../admin/dashboard.php` (또는 `.../admin/index.php` → 302 → dashboard) |
| index → dashboard 302 | `.../admin/index.php` → Location: `.../admin/dashboard.php`, status 302 |
| Work Queue 허브 | `.../admin/work_queue.php` |
| Pipelines Ingest | `.../admin/pipelines/ingest.php` |
| Pipelines Shuttle | `.../admin/pipelines/shuttle.php` |
| Pipelines Notices | `.../admin/pipelines/notices.php` |
| Pipelines Policy | `.../admin/pipelines/policy.php` |
| Deployments | `.../admin/deployments.php` |
| Logs | `.../admin/logs.php` |
| User Preview (새 탭) | `.../user/home.php?preview=1`, `.../user/notices.php?preview=1`, `.../user/issues.php?preview=1` |

- 로그인 필요: 위 admin URL은 `require_admin()` 적용. 미로그인 시 `.../admin/login.php`로 리다이렉트되는지 확인.

## 5) 롤백 절차

1. **index.php 복원**  
   - 문서 허브 본문이 있던 이전 버전으로 되돌리기 (git 또는 백업에서 `require admin_header.php`, `design_system_css.php`, 문서 목록/테이블 HTML 복원).

2. **dashboard.php 제거(선택)**  
   - `public/admin/dashboard.php` 삭제 시, index.php를 복원한 뒤 index가 다시 문서 허브로 동작하도록 할 것.  
   - index를 dashboard로 리다이렉트하는 경우, 리다이렉트 대상 경로를 예전 진입점(예: workflow.php)으로 변경해 두었던 경우 그에 맞게 복원.

3. **work_queue / pipelines / deployments / logs 복원**  
   - 이전 버전 내용이 있으면 git/백업에서 해당 파일들만 복원.  
   - `public/admin/pipelines/` 내 ingest, shuttle, notices, policy 4개 파일도 동일하게 복원.

4. **검증**  
   - `.../admin/index.php` → 문서 허브 또는 기존 진입 페이지로 정상 표시.  
   - `.../admin/workflow.php` 등 기존 URL 그대로 동작하는지 확인.

5. **Git 사용 시 예시**  
   ```bash
   git checkout -- public/admin/index.php
   git rm public/admin/dashboard.php   # 생성만 했던 경우
   git checkout -- public/admin/work_queue.php public/admin/deployments.php public/admin/logs.php
   git checkout -- public/admin/pipelines/ingest.php public/admin/pipelines/shuttle.php public/admin/pipelines/notices.php public/admin/pipelines/policy.php
   ```

- **제약 준수**: 기존 admin 파일 삭제/이동/이름변경 없음. include로 다른 admin 페이지를 합치지 않음. login.php 수정 없음. 301 미사용, 302만 사용.
