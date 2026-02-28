<?php
declare(strict_types=1);
/**
 * Work Queue — 작업 대기열 링크 허브. 링크만 제공.
 */
require_once __DIR__ . '/../../app/inc/auth/auth.php';
require_once __DIR__ . '/../../app/inc/admin/admin_header.php';
require_once __DIR__ . '/../../app/inc/design_system_css.php';
require_admin();

$base = defined('APP_BASE') ? APP_BASE : '';
$adminBase = $base . '/admin';

function h(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Work Queue - 관리자</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <?= design_system_css_links(false) ?>
</head>
<body class="gilaime-app">
  <main class="container-fluid py-4">
  <?php render_admin_nav(); ?>
  <?php render_admin_header([['label' => 'Work Queue', 'url' => null]], false); ?>

  <div class="g-page-head mb-3">
    <h1 class="h2 mb-2">Work Queue</h1>
    <p class="helper mb-0">검수 대기·노선 검수·업로드·알림 운영으로 이동합니다.</p>
  </div>

  <div class="d-flex flex-wrap gap-2 mb-4">
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/review_queue.php">review_queue.php</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/route_review.php">route_review.php</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/upload_pdf.php">upload_pdf.php</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/alert_ops.php">alert_ops.php</a>
  </div>

  <h2 class="h6 text-muted mb-2">User Preview</h2>
  <p class="small text-muted mb-2">발행된 공지/이슈·경로가 유저 화면에서 어떻게 보이는지 확인 (새 탭)</p>
  <div class="d-flex flex-wrap gap-2 mb-4">
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($base) ?>/user/home.php?preview=1" target="_blank" rel="noopener">Home Preview</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($base) ?>/user/notices.php?preview=1" target="_blank" rel="noopener">Notices Preview</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($base) ?>/user/issues.php?preview=1" target="_blank" rel="noopener">Issues Preview</a>
  </div>
  </main>
  <?php render_admin_tutorial_modal(); ?>
</body>
</html>
