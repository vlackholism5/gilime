<?php
declare(strict_types=1);
/**
 * 관리자 작업 1회씩 시뮬레이션
 * 실행: 프로젝트 루트에서 php scripts/php/run_admin_workflow_simulation.php
 *
 * 1. 공지 1건 작성(초안) → 발행
 * 2. 이슈(알림) 1건 작성(초안) → 발행
 * 3. PDF 파싱: 문서 1건 등록 + 파싱 성공 job + 후보 1건(검수 대기)
 * 4. 운영/ingest: 지표 수집 스텁 1건 생성 → 알림 운영에서 검토
 */
require_once __DIR__ . '/../../app/inc/config/config.php';
require_once __DIR__ . '/../../app/inc/auth/db.php';

$pdo = pdo();
$baseUrl = (getenv('APP_BASE') ?: (defined('APP_BASE') ? APP_BASE : ''));

function step(string $label, callable $fn): void {
  echo "\n--- {$label} ---\n";
  try {
    $fn();
    echo "OK\n";
  } catch (Throwable $e) {
    echo "SKIP 또는 오류: " . $e->getMessage() . "\n";
  }
}

// ----- 1. 공지 1건: 초안 생성 → 발행 -----
step('1. 공지 1건 작성(초안) → 발행', function () use ($pdo) {
  $cols = $pdo->query("SHOW COLUMNS FROM notices WHERE Field IN ('body_md','body')")->fetchAll(PDO::FETCH_COLUMN);
  $bodyCol = in_array('body_md', $cols) ? 'body_md' : (in_array('body', $cols) ? 'body' : null);
  if ($bodyCol === null) {
    throw new RuntimeException('notices 테이블에 body_md 또는 body 컬럼이 없습니다.');
  }
  $title = '[시뮬레이션] 관리자 콘솔 시험 공지 ' . date('Y-m-d H:i');
  $stmt = $pdo->prepare("INSERT INTO notices (category, label, status, is_pinned, title, {$bodyCol}) VALUES ('notice', '공지', 'draft', 0, ?, ?)");
  $stmt->execute([$title, '시뮬레이션으로 생성된 공지입니다.']);
  $id = (int)$pdo->lastInsertId();
  echo "  공지 id={$id} 초안 생성\n";

  $pdo->prepare("UPDATE notices SET status = 'published', published_at = NOW() WHERE id = ?")->execute([$id]);
  echo "  공지 id={$id} 발행 완료 → 유저 공지/이벤트에 노출\n";
});

// ----- 2. 이슈(알림) 1건: 초안 생성 → 발행 -----
step('2. 이슈(알림) 1건 작성(초안) → 발행', function () use ($pdo) {
  $title = '[시뮬레이션] 관리자 워크플로우 시험 이슈 ' . date('Y-m-d H:i');
  $contentHash = hash('sha256', 'admin_simulation_issue_' . time());
  $pdo->prepare("
    INSERT INTO app_alert_events (event_type, title, body, ref_type, ref_id, route_label, content_hash, published_at, created_at)
    VALUES ('update', ?, ?, 'route', 1, 'R1', ?, NULL, NOW())
  ")->execute([$title, '시뮬레이션으로 생성된 이슈입니다.', $contentHash]);
  $id = (int)$pdo->lastInsertId();
  echo "  이슈 id={$id} 초안 생성\n";

  $pdo->prepare("UPDATE app_alert_events SET published_at = NOW() WHERE id = ?")->execute([$id]);
  echo "  이슈 id={$id} 발행 완료 → 유저 홈 이슈 스트립에 노출\n";
});

// ----- 3. PDF 파싱: 문서 1건 + 파싱 job 성공 + 후보 1건(검수 대기) -----
step('3. PDF 파싱 시뮬레이션(문서 1건 + 파싱 성공 + 후보 1건)', function () use ($pdo) {
  $pdo->query("SELECT 1 FROM shuttle_source_doc LIMIT 1");
  $pdo->query("SELECT 1 FROM shuttle_doc_job_log LIMIT 1");
  $pdo->query("SELECT 1 FROM shuttle_stop_candidate LIMIT 1");

  $pdo->prepare("
    INSERT INTO shuttle_source_doc (source_name, title, file_path, ocr_status, parse_status, validation_status, created_at, updated_at)
    VALUES ('simulation', ?, 'simulation_doc_placeholder.pdf', 'done', 'success', 'pending', NOW(), NOW())
  ")->execute(['[시뮬레이션] PDF 파싱 테스트 문서 ' . date('Y-m-d H:i')]);
  $docId = (int)$pdo->lastInsertId();

  $pdo->prepare("
    INSERT INTO shuttle_doc_job_log (source_doc_id, job_type, job_status, request_note, created_at, updated_at)
    VALUES (?, 'PARSE_MATCH', 'success', 'run_admin_workflow_simulation', NOW(), NOW())
  ")->execute([$docId]);
  $jobId = (int)$pdo->lastInsertId();

  $pdo->prepare("
    INSERT INTO shuttle_stop_candidate (source_doc_id, created_job_id, route_label, seq_in_route, raw_stop_name, matched_stop_id, matched_stop_name, match_score, match_method, status, is_active, created_at, updated_at)
    VALUES (?, ?, 'R1', 1, '시뮬레이션 정류장', NULL, NULL, NULL, NULL, 'pending', 1, NOW(), NOW())
  ")->execute([$docId, $jobId]);

  echo "  문서 id={$docId}, job id={$jobId}, 후보 1건(pending) 생성 → 검수 대기열에 1건 표시\n";
  echo "  실제 검수·승격은 관리자 화면 [검수 대기] → [노선 검수] → 승격으로 진행하세요.\n";
});

// ----- 4. 운영/ingest: 지표 수집 스텁 1건 -----
step('4. 운영/ingest 시뮬레이션(지표 이벤트 1건)', function () use ($pdo) {
  $script = __DIR__ . '/run_alert_ingest_stub.php';
  if (!is_file($script)) {
    echo "  run_alert_ingest_stub.php 없음. 수동: 운영 제어 화면에서 ingest CLI 안내 확인\n";
    return;
  }
  ob_start();
  try {
    require $script;
  } finally {
    ob_end_clean();
  }
  $pdo->prepare("UPDATE app_alert_events SET published_at = NULL WHERE content_hash = ?")
    ->execute([hash('sha256', 'stub_strike_1')]);
  $pdo->prepare("UPDATE app_alert_events SET published_at = NULL WHERE content_hash = ?")
    ->execute([hash('sha256', 'stub_event_1')]);
  $pdo->prepare("UPDATE app_alert_events SET published_at = NULL WHERE content_hash = ?")
    ->execute([hash('sha256', 'stub_update_1')]);
  echo "  ingest 스텁 실행 후 이벤트 3건 초안 상태로 유지 → 알림 운영에서 검토·발행\n";
});

echo "\n========== 시뮬레이션 완료 ==========\n";
echo "확인: 관리자 콘솔 " . (defined('APP_BASE') ? APP_BASE . '/admin/workflow.php' : '/admin/workflow.php') . "\n";
echo "  - 공지/이벤트: 발행 1건 추가됨\n";
echo "  - 이슈 관리: 발행 1건 추가됨\n";
echo "  - 검수 대기: 후보 1건(문서 시뮬레이션) 표시됨\n";
echo "  - 알림 운영: ingest 스텁 이벤트 초안 확인 가능\n";
