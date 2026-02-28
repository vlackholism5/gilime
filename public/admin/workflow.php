<?php
declare(strict_types=1);
/**
 * 관리자 콘솔 — 실무에서 쓰는 대시보드. 시스템 상태·할 일·바로가기.
 * 길찾기/파싱/이슈/썸네일 등 "어떤 작업이 어떻게 되는지" 한눈에 확인.
 */
require_once __DIR__ . '/../../app/inc/auth/auth.php';
require_once __DIR__ . '/../../app/inc/admin/admin_header.php';
require_once __DIR__ . '/../../app/inc/design_system_css.php';
require_admin();

$base = defined('APP_BASE') ? APP_BASE : '';
$adminBase = $base . '/admin';
$pdo = pdo();

function h(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// ----- 시스템 상태 수집 (테이블 없으면 0 또는 메시지로 표시) -----
$stats = [
  'route_ok' => false,
  'route_bus_stops' => 0,
  'route_bus_routes' => 0,
  'route_shuttle_active' => 0,
  'parse_recent_success' => 0,
  'parse_recent_failed' => 0,
  'review_pending' => 0,
  'review_risky' => 0,
  'issues_published' => 0,
  'issues_draft' => 0,
  'notices_published' => 0,
  'notices_draft' => 0,
];
try {
  $st = $pdo->query("SELECT COUNT(*) AS c FROM seoul_bus_stop_master");
  if ($st) $stats['route_bus_stops'] = (int)$st->fetch(PDO::FETCH_ASSOC)['c'];
} catch (Throwable $e) { /* ignore */ }
try {
  $st = $pdo->query("SELECT COUNT(*) AS c FROM seoul_bus_route_stop_master");
  if ($st) $stats['route_bus_routes'] = (int)$st->fetch(PDO::FETCH_ASSOC)['c'];
} catch (Throwable $e) { /* ignore */ }
try {
  $st = $pdo->query("SELECT COUNT(*) AS c FROM shuttle_route_stop WHERE is_active = 1");
  if ($st) $stats['route_shuttle_active'] = (int)$st->fetch(PDO::FETCH_ASSOC)['c'];
} catch (Throwable $e) { /* ignore */ }
$stats['route_ok'] = $stats['route_bus_stops'] > 0 || $stats['route_bus_routes'] > 0;

try {
  $st = $pdo->query("
    SELECT job_status, COUNT(*) AS c FROM shuttle_doc_job_log
    WHERE job_type = 'PARSE_MATCH' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    GROUP BY job_status
  ");
  if ($st) {
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
      if (($row['job_status'] ?? '') === 'success') $stats['parse_recent_success'] = (int)$row['c'];
      if (($row['job_status'] ?? '') === 'failed') $stats['parse_recent_failed'] = (int)$row['c'];
    }
  }
} catch (Throwable $e) { /* ignore */ }
try {
  $st = $pdo->query("
    SELECT COUNT(*) AS c FROM shuttle_stop_candidate c
    INNER JOIN shuttle_doc_job_log j ON j.id = c.created_job_id AND j.job_type = 'PARSE_MATCH' AND j.job_status = 'success'
    WHERE c.status = 'pending'
  ");
  if ($st) $stats['review_pending'] = (int)$st->fetch(PDO::FETCH_ASSOC)['c'];
} catch (Throwable $e) { /* ignore */ }
try {
  $st = $pdo->query("
    SELECT COUNT(*) AS c FROM shuttle_stop_candidate c
    INNER JOIN shuttle_doc_job_log j ON j.id = c.created_job_id AND j.job_type = 'PARSE_MATCH' AND j.job_status = 'success'
    WHERE c.status = 'pending' AND (c.match_method = 'like_prefix' OR c.match_method IS NULL)
  ");
  if ($st) $stats['review_risky'] = (int)$st->fetch(PDO::FETCH_ASSOC)['c'];
} catch (Throwable $e) { /* ignore */ }

try {
  $st = $pdo->query("SELECT COUNT(*) AS c FROM app_alert_events WHERE published_at IS NOT NULL");
  if ($st) $stats['issues_published'] = (int)$st->fetch(PDO::FETCH_ASSOC)['c'];
  $st = $pdo->query("SELECT COUNT(*) AS c FROM app_alert_events WHERE published_at IS NULL");
  if ($st) $stats['issues_draft'] = (int)$st->fetch(PDO::FETCH_ASSOC)['c'];
} catch (Throwable $e) { /* ignore */ }
try {
  $st = $pdo->query("SELECT COUNT(*) AS c FROM notices WHERE status = 'published'");
  if ($st) $stats['notices_published'] = (int)$st->fetch(PDO::FETCH_ASSOC)['c'];
  $st = $pdo->query("SELECT COUNT(*) AS c FROM notices WHERE status = 'draft'");
  if ($st) $stats['notices_draft'] = (int)$st->fetch(PDO::FETCH_ASSOC)['c'];
} catch (Throwable $e) { /* ignore */ }
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>관리자 콘솔</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <?= design_system_css_links(false) ?>
  <style>
    .g-console-status { border-left: 4px solid var(--c-primary, #85c88a); }
    .g-console-status.warning { border-left-color: #fd7e14; }
    .g-console-status.muted { border-left-color: #dee2e6; }
    .g-console-stat { font-size: 1.25rem; font-weight: 600; }
    .g-console-todo { background: #f8f9fa; border-radius: 0.375rem; padding: 0.5rem 0.75rem; }
  </style>
</head>
<body class="gilaime-app">
  <main class="container-fluid py-4">
  <?php render_admin_nav(); ?>
  <?php render_admin_header([['label' => '관리자 콘솔', 'url' => null]], false); ?>

  <div class="g-page-head mb-3">
    <h1 class="h2 mb-2">관리자 콘솔</h1>
    <p class="helper mb-0">시스템 상태와 할 일을 확인한 뒤, 아래 메뉴에서 작업하세요.</p>
  </div>

  <!-- IA 메뉴: Dashboard / Work Queue / Pipelines / Deployments / Logs -->
  <h2 class="h6 text-muted mb-2">IA 메뉴</h2>
  <div class="d-flex flex-wrap gap-2 mb-4">
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/workflow.php">Dashboard</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/work_queue.php">Work Queue</a>
    <span class="align-self-center small text-muted">Pipelines:</span>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/pipelines/ingest.php">Ingest</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/pipelines/shuttle.php">Shuttle</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/pipelines/notices.php">Notices</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/pipelines/policy.php">Policy</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/deployments.php">Deployments</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/logs.php">Logs</a>
  </div>

  <!-- 지금 할 일 -->
  <?php
  $todoItems = [];
  if ($stats['review_pending'] > 0) {
    $todoItems[] = ['label' => '검수 대기 ' . $stats['review_pending'] . '건', 'url' => $adminBase . '/review_queue.php?only_risky=1', 'emphasis' => $stats['review_risky'] > 0];
  }
  if ($stats['issues_draft'] > 0) {
    $todoItems[] = ['label' => '이슈 초안 ' . $stats['issues_draft'] . '건', 'url' => $adminBase . '/issue_ops.php?draft_only=1', 'emphasis' => false];
  }
  if ($stats['notices_draft'] > 0) {
    $todoItems[] = ['label' => '공지 초안 ' . $stats['notices_draft'] . '건', 'url' => $adminBase . '/notice_ops_console.php?status=draft', 'emphasis' => false];
  }
  if ($todoItems !== []):
  ?>
  <div class="g-console-todo mb-4">
    <span class="small fw-bold me-2">지금 할 일:</span>
    <?php foreach ($todoItems as $t): ?>
      <a href="<?= h($t['url']) ?>" class="btn btn-sm <?= $t['emphasis'] ? 'btn-warning' : 'btn-outline-secondary' ?> me-2"><?= h($t['label']) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- 시스템 상태: 길찾기 / 파싱 / 이슈 / 썸네일 -->
  <h2 class="h6 text-muted mb-2">시스템 상태</h2>
  <div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card g-card g-console-status <?= $stats['route_ok'] ? '' : 'muted' ?>">
        <div class="card-body py-3">
          <h3 class="h6 mb-2">길찾기</h3>
          <p class="mb-1 small text-muted">경로 검색에 필요한 데이터</p>
          <?php if ($stats['route_ok']): ?>
            <p class="g-console-stat mb-0">정상</p>
            <p class="small mb-0">버스 정류장 <?= number_format($stats['route_bus_stops']) ?>건, 노선 구간 <?= number_format($stats['route_bus_routes']) ?>건, 승인 셔틀 <?= number_format($stats['route_shuttle_active']) ?>건</p>
          <?php else: ?>
            <p class="g-console-stat text-muted mb-0">데이터 없음</p>
            <p class="small mb-0">버스/정류장 마스터가 있으면 경로 검색 가능</p>
          <?php endif; ?>
          <a class="btn btn-outline-secondary btn-sm mt-2" href="<?= h($base) ?>/user/route_finder.php" target="_blank" rel="noopener">길찾기 화면 테스트</a>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card g-card g-console-status <?= $stats['parse_recent_failed'] > $stats['parse_recent_success'] ? 'warning' : '' ?>">
        <div class="card-body py-3">
          <h3 class="h6 mb-2">파싱</h3>
          <p class="mb-1 small text-muted">PDF 파싱·매칭 (최근 24시간)</p>
          <p class="g-console-stat mb-0">성공 <?= $stats['parse_recent_success'] ?>건 / 실패 <?= $stats['parse_recent_failed'] ?>건</p>
          <p class="small mb-0">검수 대기 <strong><?= $stats['review_pending'] ?></strong>건 (리스크 <?= $stats['review_risky'] ?>건)</p>
          <a class="btn btn-outline-secondary btn-sm mt-2" href="<?= h($adminBase) ?>/review_queue.php?only_risky=1">검수 대기열</a>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card g-card g-console-status">
        <div class="card-body py-3">
          <h3 class="h6 mb-2">이슈</h3>
          <p class="mb-1 small text-muted">홈 이슈 스트립 노출</p>
          <p class="g-console-stat mb-0">발행 <?= $stats['issues_published'] ?>건 / 초안 <?= $stats['issues_draft'] ?>건</p>
          <p class="small mb-0">이슈는 <strong>알림 운영</strong>에서 작성·발행. 크롤링 시 draft 저장 후 발행.</p>
          <a class="btn btn-outline-secondary btn-sm mt-2" href="<?= h($adminBase) ?>/issue_ops.php">이슈 관리</a>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="card g-card g-console-status">
        <div class="card-body py-3">
          <h3 class="h6 mb-2">공지·썸네일</h3>
          <p class="mb-1 small text-muted">공지/이벤트 · 이미지</p>
          <p class="g-console-stat mb-0">공지 발행 <?= $stats['notices_published'] ?>건 / 초안 <?= $stats['notices_draft'] ?>건</p>
          <p class="small mb-0"><strong>이슈 썸네일:</strong> 이슈 관리 &gt; 수정에서 이미지 업로드 또는 URL 입력 가능. 공지는 추후 지원 예정.</p>
          <a class="btn btn-outline-secondary btn-sm mt-2" href="<?= h($adminBase) ?>/notice_ops_console.php">공지/이벤트</a>
        </div>
      </div>
    </div>
  </div>

  <!-- 실무 바로가기 -->
  <h2 class="h6 text-muted mb-2">실무 메뉴</h2>
  <div class="row g-3 mb-4">
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card g-card h-100">
        <div class="card-body">
          <h3 class="h6">문서 · PDF 파싱</h3>
          <p class="small text-muted mb-2">임시 셔틀 PDF 업로드 → 파싱 실행 → 검수 → 승격 시 유저 경로에 반영</p>
          <a class="btn btn-gilaime-primary btn-sm me-1" href="<?= h($adminBase) ?>/upload_pdf.php">PDF 업로드</a>
          <a class="btn btn-outline-secondary btn-sm me-1" href="<?= h($adminBase) ?>/index.php">문서 목록</a>
          <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/review_queue.php?only_risky=1">검수 대기</a>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card g-card h-100">
        <div class="card-body">
          <h3 class="h6">공지 · 이벤트</h3>
          <p class="small text-muted mb-2">공지/이벤트 작성·수정·발행. 발행 시 유저 공지 페이지에 노출</p>
          <a class="btn btn-gilaime-primary btn-sm" href="<?= h($adminBase) ?>/notice_ops_console.php">공지/이벤트 관리</a>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card g-card h-100">
        <div class="card-body">
          <h3 class="h6">이슈 · 알림</h3>
          <p class="small text-muted mb-2">홈 이슈 스트립. 알림 운영에서 작성·발행 시 유저 홈에 노출</p>
          <a class="btn btn-gilaime-primary btn-sm me-1" href="<?= h($adminBase) ?>/alert_ops.php">알림 운영</a>
          <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/issue_ops.php">이슈 관리</a>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card g-card h-100">
        <div class="card-body">
          <h3 class="h6">운영 · 데이터</h3>
          <p class="small text-muted mb-2">ingest 안내, 전달 현황, 최근 지표 이벤트</p>
          <a class="btn btn-outline-secondary btn-sm me-1" href="<?= h($adminBase) ?>/ops_control.php">운영 제어</a>
          <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/ops_dashboard.php">운영 대시보드</a>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card g-card h-100">
        <div class="card-body">
          <h3 class="h6">감사 · 검수</h3>
          <p class="small text-muted mb-2">별칭 감사, 알림 감사</p>
          <a class="btn btn-outline-secondary btn-sm me-1" href="<?= h($adminBase) ?>/alias_audit.php">별칭 감사</a>
          <a class="btn btn-outline-secondary btn-sm" href="<?= h($adminBase) ?>/alert_event_audit.php">알림 감사</a>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-6 col-lg-4">
      <div class="card g-card h-100">
        <div class="card-body">
          <h3 class="h6">User Preview</h3>
          <p class="small text-muted mb-2">발행한 이슈·공지·경로가 유저 화면에서 어떻게 보이는지 확인 (새 탭)</p>
          <a class="btn btn-outline-secondary btn-sm me-1" href="<?= h($base) ?>/user/home.php?preview=1" target="_blank" rel="noopener">유저 홈</a>
          <a class="btn btn-outline-secondary btn-sm me-1" href="<?= h($base) ?>/user/notices.php?preview=1" target="_blank" rel="noopener">유저 공지</a>
          <a class="btn btn-outline-secondary btn-sm" href="<?= h($base) ?>/user/issues.php?preview=1" target="_blank" rel="noopener">유저 이슈</a>
        </div>
      </div>
    </div>
  </div>

  <details class="small text-muted">
    <summary>작업 흐름 참고 (1단계→2단계)</summary>
    <ul class="mt-2 mb-0">
      <li><strong>PDF 셔틀:</strong> PDF 업로드 → 문서 허브에서 파싱 실행 → 검수 대기 → 노선 검수에서 승격</li>
      <li><strong>공지:</strong> 공지/이벤트에서 작성·수정 → 발행</li>
      <li><strong>이슈:</strong> 알림 운영에서 작성 → 발행 (또는 이슈 관리에서 초안 수정 후 발행)</li>
      <li><strong>데이터 수집:</strong> 운영 제어에서 ingest CLI 안내 확인</li>
    </ul>
  </details>
  </main>
  <?php render_admin_tutorial_modal(); ?>
</body>
</html>
