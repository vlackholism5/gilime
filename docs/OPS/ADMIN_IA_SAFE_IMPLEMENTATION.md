# Admin IA 안전 구현 — 변경 목록·스켈레톤·검증·롤백

**목표:** workflow.php를 Admin Dashboard(메인 허브)로 고정, IA 메뉴 반영, User Preview 연결. 기존 `public/admin/*` 라우트 유지.

**제약:** 기존 파일 삭제/이동 금지. 302만 사용. login.php 수정 금지. 다른 페이지 include 금지.

---

## A) 변경 파일 리스트

### 신규
| 파일 | 설명 |
|------|------|
| `public/admin/work_queue.php` | Work Queue 링크 허브 + User Preview |
| `public/admin/pipelines/ingest.php` | Ingest 파이프라인 링크 허브 + User Preview |
| `public/admin/pipelines/shuttle.php` | Shuttle 파이프라인 링크 허브 + User Preview |
| `public/admin/pipelines/notices.php` | Notices 파이프라인 링크 허브 + User Preview |
| `public/admin/pipelines/policy.php` | Policy 파이프라인 링크 허브 + User Preview |
| `public/admin/deployments.php` | Deployments 링크 허브 + User Preview |
| `public/admin/logs.php` | Logs 링크 허브 + User Preview |

### 수정
| 파일 | 변경 내용 |
|------|------------|
| `public/admin/workflow.php` | IA 메뉴 섹션 추가(Dashboard/Work Queue/Pipelines/Deployments/Logs), User Preview 3링크(preview=1)로 확장 |
| `public/admin/index.php` | **(미적용)** 선택 사항. 302 → workflow.php 원하면 별도 적용. 현재는 문서 허브 유지. |

---

## B) 스켈레톤 + 링크 섹션

### 공통 패턴 (신규 페이지)
- `declare(strict_types=1);`
- `require_once __DIR__ . '/../../app/inc/auth/auth.php';`
- `require_once __DIR__ . '/../../app/inc/admin/admin_header.php';` (pipelines는 `../` 한 단계 더)
- `require_once __DIR__ . '/../../app/inc/design_system_css.php';`
- `require_admin();`
- `$base`, `$adminBase` 정의 후 동일 HTML 뼈대: `render_admin_nav()`, `render_admin_header()`, 본문(제목 + 해당 링크들), **User Preview 섹션**, `</main></body></html>`

### User Preview 섹션 (모든 허브 공통)
- 제목: "User Preview"
- 설명: 발행된 공지/이슈·경로가 유저 화면에서 어떻게 보이는지 확인 (새 탭)
- 링크 1: `<?= $base ?>/user/home.php?preview=1` — 유저 홈 미리보기
- 링크 2: `<?= $base ?>/user/notices.php?preview=1` — 유저 공지 리스트 미리보기
- 링크 3: `<?= $base ?>/user/issues.php?preview=1` — 유저 이슈 리스트 미리보기
- 모두 `target="_blank" rel="noopener"`

### workflow.php 변경 요약
- "실무 메뉴" 위에 **IA 메뉴** 블록 추가:
  - Dashboard → workflow.php
  - Work Queue → work_queue.php
  - Pipelines → ingest, shuttle, notices, policy (각 pipelines/*.php)
  - Deployments → deployments.php
  - Logs → logs.php
- "유저 화면" 카드: 기존 1링크를 **User Preview** 3링크로 교체 (home/notices/issues?preview=1).

### index.php 변경 (선택)
- 기존 본문 대신: auth → require_admin → `header('Location: ' . APP_BASE . '/admin/workflow.php', true, 302); exit;`

---

## C) 검증 체크리스트

### PHP Lint (PowerShell)
```powershell
cd c:\xampp\htdocs\gilime_mvp_01
php -l public/admin/work_queue.php
php -l public/admin/deployments.php
php -l public/admin/logs.php
php -l public/admin/pipelines/ingest.php
php -l public/admin/pipelines/shuttle.php
php -l public/admin/pipelines/notices.php
php -l public/admin/pipelines/policy.php
php -l public/admin/workflow.php
```
(한 줄: `php -l public/admin/work_queue.php; php -l public/admin/deployments.php; ...`)

### 브라우저 URL (로그인 후)
- `GET /admin/workflow.php` → 200, IA 메뉴·User Preview 3링크 노출
- `GET /admin/work_queue.php` → 200
- `GET /admin/pipelines/ingest.php` → 200
- `GET /admin/pipelines/shuttle.php` → 200
- `GET /admin/pipelines/notices.php` → 200
- `GET /admin/pipelines/policy.php` → 200
- `GET /admin/deployments.php` → 200
- `GET /admin/logs.php` → 200
- 기존: `index.php`, `route_review.php`, `review_queue.php`, `notice_ops.php`, `issue_ops.php`, `alert_ops.php` 등 → 200 유지
- (선택 적용 시) `GET /admin/index.php` → 302, Location: `.../admin/workflow.php`
- User Preview 링크 클릭 → 새 탭에서 `.../user/home.php?preview=1` 등 200

---

## D) 롤백 플랜

1. **신규 파일 삭제**
   - `public/admin/work_queue.php`
   - `public/admin/deployments.php`
   - `public/admin/logs.php`
   - `public/admin/pipelines/ingest.php`, `shuttle.php`, `notices.php`, `policy.php`
   - (빈 디렉터리) `public/admin/pipelines/` 삭제 가능
2. **workflow.php** — IA 메뉴 블록 제거, User Preview를 기존 "사용자 홈 미리보기" 1링크로 복원
3. **index.php** — 이번 구현에서 수정하지 않음. 추후 302 적용했다면 제거 후 문서 허브 복원.

---

## public/admin/*.php 스캔 요약 (참고)

| 파일 | require_admin | 비고 |
|------|---------------|------|
| index.php | ✓ | |
| login.php | ✗ | 수정 금지 |
| logout.php | ✗ | |
| doc.php | ✗ | auth만 |
| doc_ping.php | ✗ | ping 전용 |
| workflow.php | ✓ | Dashboard 허브 |
| alert_event_audit.php, alias_audit.php, alert_ops.php | ✓ | |
| upload_pdf.php, route_review.php, review_queue.php | ✓ | |
| ops_summary.php, ops_dashboard.php, ops_control.php | ✓ | |
| issue_ops.php, notice_ops.php, tutorial_test.php | ✓ | |
| run_job.php, import_candidate_review.php, parse_match.php, promote.php, run_gpt_review.php, export_candidates.php | ✓ | 액션/API형 |
