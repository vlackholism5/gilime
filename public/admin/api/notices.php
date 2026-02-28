<?php
declare(strict_types=1);
/**
 * Admin API: notices — 목록/단건/수정/전이/일괄 전이
 * 모든 뮤테이션 응답: { success, reason?, trace_id } (일괄은 results[] 포함)
 */
require_once __DIR__ . '/../../../app/inc/config/config.php';
require_once __DIR__ . '/../../../app/inc/auth/auth.php';
require_once __DIR__ . '/../../../app/inc/admin/state_transition.php';

require_admin();

header('Content-Type: application/json; charset=utf-8');

$pdo = pdo();

function jsonMutation(bool $success, ?string $reason = null, string $traceId = ''): void {
  echo json_encode([
    'success' => $success,
    'reason' => $reason,
    'trace_id' => $traceId,
  ], JSON_UNESCAPED_UNICODE);
}

function newTraceId(): string {
  return 'adm_' . bin2hex(random_bytes(6));
}

// GET: list or single
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  if ($id > 0) {
    $stmt = $pdo->prepare('SELECT id, category, label, title, body_md, is_pinned, status, starts_at, ends_at, published_at, created_at FROM notices WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
      http_response_code(404);
      echo json_encode(['ok' => false, 'error' => 'not_found', 'item' => null], JSON_UNESCAPED_UNICODE);
      exit;
    }
    echo json_encode(['ok' => true, 'item' => $row], JSON_UNESCAPED_UNICODE);
    exit;
  }

  $category = isset($_GET['category']) && in_array($_GET['category'], ['notice', 'event'], true) ? $_GET['category'] : null;
  $status = isset($_GET['status']) && in_array($_GET['status'], ['draft', 'published', 'archived'], true) ? $_GET['status'] : null;
  $page = max(1, (int)($_GET['page'] ?? 1));
  $perPage = min(200, max(1, (int)($_GET['per_page'] ?? 50)));
  $offset = ($page - 1) * $perPage;
  $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

  $sql = "SELECT id, category, label, title, status, is_pinned, starts_at, ends_at, published_at, created_at FROM notices WHERE 1=1";
  $params = [];
  if ($category !== null) {
    $sql .= " AND category = :cat";
    $params[':cat'] = $category;
  }
  if ($status !== null) {
    $sql .= " AND status = :st";
    $params[':st'] = $status;
  }
  if ($q !== '') {
    $sql .= " AND (title LIKE :q OR body_md LIKE :q2)";
    $params[':q'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
  }
  $sql .= " ORDER BY is_pinned DESC, COALESCE(published_at, created_at) DESC, id DESC LIMIT " . $perPage . " OFFSET " . $offset;
  $stmt = $params === [] ? $pdo->query($sql) : $pdo->prepare($sql);
  if ($params !== []) {
    $stmt->execute($params);
  }
  $list = $stmt->fetchAll(PDO::FETCH_ASSOC);
  echo json_encode(['ok' => true, 'items' => $list, 'page' => $page, 'per_page' => $perPage], JSON_UNESCAPED_UNICODE);
  exit;
}

// POST: update | transition | bulk_transition
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  jsonMutation(false, 'method_not_allowed', newTraceId());
  exit;
}

$input = file_get_contents('php://input') ?: '';
$body = $input !== '' && preg_match('/^application\/json/i', (string)($_SERVER['CONTENT_TYPE'] ?? '')) ? json_decode($input, true) : $_POST;
$body = is_array($body) ? $body : [];

$action = trim((string)($body['action'] ?? ''));
$traceId = newTraceId();

if ($action === 'update') {
  $id = isset($body['id']) ? (int)$body['id'] : 0;
  if ($id <= 0) {
    jsonMutation(false, 'invalid_id', $traceId);
    exit;
  }
  $stmt = $pdo->prepare('SELECT id, status FROM notices WHERE id = ?');
  $stmt->execute([$id]);
  if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
    jsonMutation(false, 'not_found', $traceId);
    exit;
  }
  $title = isset($body['title']) ? mb_substr(trim((string)$body['title']), 0, 200) : '';
  if ($title === '') {
    jsonMutation(false, 'validation: title required', $traceId);
    exit;
  }
  $bodyMd = isset($body['body_md']) ? trim((string)$body['body_md']) : '';
  $bodyMd = $bodyMd !== '' ? mb_substr($bodyMd, 0, 50000) : null;
  $category = isset($body['category']) && in_array($body['category'], ['notice', 'event'], true) ? $body['category'] : 'notice';
  $label = isset($body['label']) ? mb_substr(trim((string)$body['label']), 0, 16) : '공지';
  $isPinned = !empty($body['is_pinned']) ? 1 : 0;
  $startsAt = isset($body['starts_at']) && (string)$body['starts_at'] !== '' ? $body['starts_at'] : null;
  $endsAt = isset($body['ends_at']) && (string)$body['ends_at'] !== '' ? $body['ends_at'] : null;

  try {
    $pdo->prepare('UPDATE notices SET category=?, label=?, title=?, body_md=?, is_pinned=?, starts_at=?, ends_at=? WHERE id=?')
      ->execute([$category, $label, $title, $bodyMd, $isPinned, $startsAt, $endsAt, $id]);
    jsonMutation(true, null, $traceId);
  } catch (Throwable $e) {
    jsonMutation(false, 'server_error: ' . $e->getMessage(), $traceId);
  }
  exit;
}

if ($action === 'transition') {
  $id = isset($body['id']) ? (int)$body['id'] : 0;
  $to = isset($body['to']) ? trim((string)$body['to']) : '';
  if ($id <= 0 || $to === '') {
    jsonMutation(false, 'invalid_id_or_to', $traceId);
    exit;
  }
  if (!in_array($to, ['draft', 'published', 'archived'], true)) {
    jsonMutation(false, 'invalid_to', $traceId);
    exit;
  }
  $stmt = $pdo->prepare('SELECT id, status FROM notices WHERE id = ?');
  $stmt->execute([$id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$row) {
    jsonMutation(false, 'not_found', $traceId);
    exit;
  }
  try {
    assertTransition('notices', $row['status'], $to);
  } catch (InvalidTransitionException $e) {
    jsonMutation(false, $e->getMessage(), $traceId);
    exit;
  }
  auditStatusChange('notices', $id, $row['status'], $to, null, $traceId);
  if ($to === 'published') {
    $pdo->prepare('UPDATE notices SET status = ?, published_at = COALESCE(published_at, NOW()) WHERE id = ?')->execute([$to, $id]);
  } else {
    $pdo->prepare('UPDATE notices SET status = ? WHERE id = ?')->execute([$to, $id]);
  }
  jsonMutation(true, null, $traceId);
  exit;
}

if ($action === 'bulk_transition') {
  $ids = $body['ids'] ?? [];
  if (!is_array($ids)) {
    $ids = [];
  }
  $ids = array_filter(array_map('intval', $ids), fn($i) => $i > 0);
  $to = isset($body['to']) ? trim((string)$body['to']) : '';
  if ($ids === [] || !in_array($to, ['draft', 'published', 'archived'], true)) {
    echo json_encode([
      'success' => false,
      'reason' => $ids === [] ? 'ids_required' : 'invalid_to',
      'trace_id' => $traceId,
      'results' => [],
    ], JSON_UNESCAPED_UNICODE);
    exit;
  }
  $results = [];
  foreach ($ids as $id) {
    $rowTrace = newTraceId();
    $stmt = $pdo->prepare('SELECT id, status FROM notices WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
      $results[] = ['id' => $id, 'success' => false, 'reason' => 'not_found', 'trace_id' => $rowTrace];
      continue;
    }
    try {
      assertTransition('notices', $row['status'], $to);
    } catch (InvalidTransitionException $e) {
      $results[] = ['id' => $id, 'success' => false, 'reason' => $e->getMessage(), 'trace_id' => $rowTrace];
      continue;
    }
    auditStatusChange('notices', $id, $row['status'], $to, null, $rowTrace);
    if ($to === 'published') {
      $pdo->prepare('UPDATE notices SET status = ?, published_at = COALESCE(published_at, NOW()) WHERE id = ?')->execute([$to, $id]);
    } else {
      $pdo->prepare('UPDATE notices SET status = ? WHERE id = ?')->execute([$to, $id]);
    }
    $results[] = ['id' => $id, 'success' => true, 'reason' => null, 'trace_id' => $rowTrace];
  }
  $allOk = !in_array(false, array_column($results, 'success'), true);
  echo json_encode([
    'success' => $allOk,
    'reason' => $allOk ? null : 'partial_failure',
    'trace_id' => $traceId,
    'results' => $results,
  ], JSON_UNESCAPED_UNICODE);
  exit;
}

http_response_code(400);
jsonMutation(false, 'unknown_action', $traceId);
