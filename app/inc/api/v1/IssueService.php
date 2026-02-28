<?php
declare(strict_types=1);
/**
 * API v1 — Issues (user list/detail + Admin CRUD/transition/targets per SoT 15).
 * Admin: issue_context_id string only; target_type route|line|station; trace_id envelope.
 */
require_once __DIR__ . '/../admin/state_transition.php';

/**
 * @param array<string, mixed> $arr
 * @return array<string, mixed>
 */
function api_v1_issue_row_to_api(array $row): array {
  $out = [
    'issue_context_id' => $row['issue_context_id'] ?? (string)($row['id'] ?? ''),
    'title' => $row['title'] ?? '',
    'severity' => $row['severity'] ?? 'medium',
    'status' => $row['status'] ?? 'draft',
    'start_at' => $row['start_at'] ?? null,
    'end_at' => $row['end_at'] ?? null,
    'created_at' => $row['created_at'] ?? null,
    'updated_at' => $row['updated_at'] ?? null,
  ];
  if (isset($row['id'])) $out['id'] = (int)$row['id'];
  return $out;
}

/** LOCKED transitions per SoT 15. */
const ADMIN_ISSUE_TRANSITIONS = [
  'draft' => ['approved', 'archived'],
  'approved' => ['active', 'archived'],
  'active' => ['archived'],
  'archived' => [],
];

/** Allowed target_type per SoT 14/15. */
const ADMIN_TARGET_TYPES = ['route', 'line', 'station'];

function api_v1_issue_dispatch(string $path, string $method, string $trace_id): void {
  $is_admin = strpos($path, 'v1/admin/') === 0;

  if ($is_admin) {
    // TODO: Replace with real admin auth (session, JWT, etc.). SoT 15: 401 on missing/invalid auth.
    $session_key = trim((string)($_SERVER['HTTP_X_ADMIN_SESSION'] ?? $_COOKIE['gilaime_admin_session'] ?? ''));
    if ($session_key === '') {
      http_response_code(401);
      echo json_encode(api_v1_error('UNAUTHORIZED', 'Admin session required', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
  }

  $pdo = pdo();

  // ----- Admin: DELETE /admin/issues/{issue_context_id}/targets/{id} -----
  if ($is_admin && preg_match('#^v1/admin/issues/([^/]+)/targets/(\d+)$#', $path, $m) && $method === 'DELETE') {
    $issue_context_id = $m[1];
    $target_id = (int)$m[2];
    $stmt = $pdo->prepare('SELECT id FROM issues WHERE issue_context_id = ?');
    $stmt->execute([$issue_context_id]);
    $issue = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$issue) {
      http_response_code(404);
      echo json_encode(api_v1_error('NOT_FOUND', 'issue not found', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    $del = $pdo->prepare('DELETE FROM issue_targets WHERE id = ? AND issue_context_id = ?');
    $del->execute([$target_id, $issue_context_id]);
    if ($del->rowCount() === 0) {
      http_response_code(404);
      echo json_encode(api_v1_error('NOT_FOUND', 'target not found', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    http_response_code(200);
    echo json_encode(api_v1_ok(['deleted' => $target_id], $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  // ----- Admin: POST /admin/issues/{issue_context_id}/targets -----
  if ($is_admin && preg_match('#^v1/admin/issues/([^/]+)/targets$#', $path, $m) && $method === 'POST') {
    $issue_context_id = $m[1];
    $stmt = $pdo->prepare('SELECT id FROM issues WHERE issue_context_id = ?');
    $stmt->execute([$issue_context_id]);
    $issue = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$issue) {
      http_response_code(404);
      echo json_encode(api_v1_error('NOT_FOUND', 'issue not found', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true) ?: [];
    $target_type = trim((string)($data['target_type'] ?? ''));
    $target_id = trim((string)($data['target_id'] ?? ''));
    if (!in_array($target_type, ADMIN_TARGET_TYPES, true)) {
      http_response_code(400);
      echo json_encode(api_v1_error('VALIDATION_ERROR', 'target_type must be route, line, or station', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    if ($target_id === '') {
      http_response_code(400);
      echo json_encode(api_v1_error('VALIDATION_ERROR', 'target_id required and non-empty', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    $policy_type = in_array($data['policy_type'] ?? '', ['block', 'penalty', 'boost'], true) ? $data['policy_type'] : 'penalty';
    $severity = in_array($data['severity'] ?? '', ['low', 'medium', 'high', 'critical'], true) ? $data['severity'] : 'medium';
    try {
      $ins = $pdo->prepare('INSERT INTO issue_targets (issue_id, issue_context_id, target_type, target_id, policy_type, severity) VALUES (?, ?, ?, ?, ?, ?)');
      $ins->execute([$issue['id'], $issue_context_id, $target_type, $target_id, $policy_type, $severity]);
    } catch (PDOException $e) {
      if ($e->getCode() == 23000 || strpos($e->getMessage(), 'Duplicate') !== false) {
        http_response_code(400);
        echo json_encode(api_v1_error('VALIDATION_ERROR', 'duplicate target for this issue', $trace_id), JSON_UNESCAPED_UNICODE);
        return;
      }
      throw $e;
    }
    $new_id = (int)$pdo->lastInsertId();
    http_response_code(201);
    echo json_encode(api_v1_ok([
      'id' => $new_id,
      'issue_context_id' => $issue_context_id,
      'target_type' => $target_type,
      'target_id' => $target_id,
      'policy_type' => $policy_type,
      'severity' => $severity,
    ], $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  // ----- Admin: GET /admin/issues/{issue_context_id}/targets -----
  if ($is_admin && preg_match('#^v1/admin/issues/([^/]+)/targets$#', $path, $m) && $method === 'GET') {
    $issue_context_id = $m[1];
    $stmt = $pdo->prepare('SELECT id FROM issues WHERE issue_context_id = ?');
    $stmt->execute([$issue_context_id]);
    if (!$stmt->fetch()) {
      http_response_code(404);
      echo json_encode(api_v1_error('NOT_FOUND', 'issue not found', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    $stmt = $pdo->prepare('SELECT id, issue_context_id, target_type, target_id, policy_type, severity, created_at FROM issue_targets WHERE issue_context_id = ? ORDER BY id');
    $stmt->execute([$issue_context_id]);
    $list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    http_response_code(200);
    echo json_encode(api_v1_ok(['targets' => $list], $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  // ----- Admin: POST /admin/issues/{issue_context_id}/transition -----
  if ($is_admin && preg_match('#^v1/admin/issues/([^/]+)/transition$#', $path, $m) && $method === 'POST') {
    $issue_context_id = $m[1];
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true) ?: [];
    $action = trim((string)($data['action'] ?? ''));
    $to_status = match ($action) {
      'approve' => 'approved',
      'activate' => 'active',
      'archive' => 'archived',
      default => null,
    };
    if ($to_status === null) {
      http_response_code(400);
      echo json_encode(api_v1_error('VALIDATION_ERROR', 'action must be approve, activate, or archive', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    $stmt = $pdo->prepare('SELECT id, status FROM issues WHERE issue_context_id = ?');
    $stmt->execute([$issue_context_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
      http_response_code(404);
      echo json_encode(api_v1_error('NOT_FOUND', 'issue not found', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    $current = $row['status'];
    try {
      assertTransition('issues', $current, $to_status);
    } catch (InvalidTransitionException $e) {
      http_response_code(409);
      echo json_encode([
        'ok' => false,
        'error' => 'invalid_transition',
        'meta' => ['from' => $e->from, 'to' => $e->to, 'entity' => $e->entity, 'trace_id' => $trace_id],
      ], JSON_UNESCAPED_UNICODE);
      return;
    }
    auditStatusChange('issues', $issue_context_id, $current, $to_status, null, $trace_id);
    $pdo->prepare('UPDATE issues SET status = ? WHERE issue_context_id = ?')->execute([$to_status, $issue_context_id]);
    http_response_code(200);
    echo json_encode(api_v1_ok(['issue_context_id' => $issue_context_id, 'status' => $to_status], $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  // ----- Admin: GET /admin/issues (list) -----
  if ($is_admin && $path === 'v1/admin/issues' && $method === 'GET') {
    $status = trim((string)($_GET['status'] ?? ''));
    $q = trim((string)($_GET['q'] ?? ''));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    $sql = 'SELECT id, issue_context_id, title, severity, status, start_at, end_at, created_at, updated_at FROM issues WHERE 1=1';
    $params = [];
    if ($status !== '' && in_array($status, ['draft', 'approved', 'active', 'archived'], true)) {
      $sql .= ' AND status = ?';
      $params[] = $status;
    }
    if ($q !== '') {
      $sql .= ' AND title LIKE ?';
      $params[] = '%' . $q . '%';
    }
    $sql .= ' ORDER BY updated_at DESC LIMIT ' . (int)$limit;
    $stmt = $params === [] ? $pdo->query($sql) : $pdo->prepare($sql);
    if ($params !== []) $stmt->execute($params);
    $list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $items = array_map('api_v1_issue_row_to_api', $list);
    http_response_code(200);
    echo json_encode(api_v1_ok(['issues' => $items], $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  // ----- Admin: GET /admin/issues/{issue_context_id} -----
  if ($is_admin && preg_match('#^v1/admin/issues/([^/]+)$#', $path, $m) && $method === 'GET') {
    $issue_context_id = $m[1];
    $stmt = $pdo->prepare('SELECT id, issue_context_id, title, severity, status, start_at, end_at, created_at, updated_at FROM issues WHERE issue_context_id = ?');
    $stmt->execute([$issue_context_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
      http_response_code(404);
      echo json_encode(api_v1_error('NOT_FOUND', 'issue not found', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    http_response_code(200);
    echo json_encode(api_v1_ok(api_v1_issue_row_to_api($row), $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  // ----- Admin: POST /admin/issues (create draft) -----
  if ($is_admin && $path === 'v1/admin/issues' && $method === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true) ?: [];
    $title = trim((string)($data['title'] ?? ''));
    if ($title === '') {
      http_response_code(400);
      echo json_encode(api_v1_error('VALIDATION_ERROR', 'title required', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    $severity = in_array($data['severity'] ?? 'medium', ['low', 'medium', 'high', 'critical'], true) ? $data['severity'] : 'medium';
    $issue_context_id = 'iss_' . bin2hex(random_bytes(8));
    $stmt = $pdo->prepare('INSERT INTO issues (issue_context_id, title, severity, status, start_at, end_at) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([
      $issue_context_id,
      $title,
      $severity,
      'draft',
      !empty($data['start_at']) ? $data['start_at'] : null,
      !empty($data['end_at']) ? $data['end_at'] : null,
    ]);
    http_response_code(201);
    echo json_encode(api_v1_ok(['issue_context_id' => $issue_context_id, 'title' => $title, 'status' => 'draft'], $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  // ----- Admin: PUT /admin/issues/{issue_context_id} -----
  if ($is_admin && preg_match('#^v1/admin/issues/([^/]+)$#', $path, $m) && $method === 'PUT') {
    $issue_context_id = $m[1];
    $stmt = $pdo->prepare('SELECT id, status FROM issues WHERE issue_context_id = ?');
    $stmt->execute([$issue_context_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
      http_response_code(404);
      echo json_encode(api_v1_error('NOT_FOUND', 'issue not found', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    if (in_array($row['status'], ['active', 'archived'], true)) {
      http_response_code(400);
      echo json_encode(api_v1_error('VALIDATION_ERROR', 'content edit not allowed for active or archived issue', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true) ?: [];
    $updates = [];
    $params = [];
    if (array_key_exists('title', $data)) {
      $t = trim((string)$data['title']);
      if ($t === '') {
        http_response_code(400);
        echo json_encode(api_v1_error('VALIDATION_ERROR', 'title cannot be empty', $trace_id), JSON_UNESCAPED_UNICODE);
        return;
      }
      $updates[] = 'title = ?';
      $params[] = $t;
    }
    if (array_key_exists('severity', $data)) {
      $updates[] = 'severity = ?';
      $params[] = in_array($data['severity'], ['low', 'medium', 'high', 'critical'], true) ? $data['severity'] : 'medium';
    }
    if (array_key_exists('start_at', $data)) { $updates[] = 'start_at = ?'; $params[] = $data['start_at']; }
    if (array_key_exists('end_at', $data)) { $updates[] = 'end_at = ?'; $params[] = $data['end_at']; }
    if ($updates === []) {
      http_response_code(200);
      echo json_encode(api_v1_ok(['issue_context_id' => $issue_context_id], $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    $params[] = $issue_context_id;
    $pdo->prepare('UPDATE issues SET ' . implode(', ', $updates) . ' WHERE issue_context_id = ?')->execute($params);
    http_response_code(200);
    echo json_encode(api_v1_ok(['issue_context_id' => $issue_context_id], $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  // ----- User: GET v1/issues (list) — published only: status = active (SoT 4대 영역 연동) -----
  if ($path === 'v1/issues' && $method === 'GET') {
    $stmt = $pdo->query('SELECT id, issue_context_id, title, severity, status, start_at, end_at, created_at, updated_at FROM issues WHERE status = \'active\' ORDER BY start_at DESC');
    $list = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    $items = array_map('api_v1_issue_row_to_api', $list);
    http_response_code(200);
    echo json_encode(api_v1_ok(['issues' => $items], $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  // ----- User: GET v1/issues/{id or issue_context_id} -----
  if (preg_match('#^v1/issues/([^/]+)$#', $path, $m) && $method === 'GET') {
    $id_or_cid = $m[1];
    $by_cid = !ctype_digit($id_or_cid);
    $stmt = $by_cid
      ? $pdo->prepare('SELECT id, issue_context_id, title, severity, status, start_at, end_at, created_at, updated_at FROM issues WHERE issue_context_id = ?')
      : $pdo->prepare('SELECT id, issue_context_id, title, severity, status, start_at, end_at, created_at, updated_at FROM issues WHERE id = ?');
    $stmt->execute([$id_or_cid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
      http_response_code(404);
      echo json_encode(api_v1_error('NOT_FOUND', 'issue not found', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
    http_response_code(200);
    echo json_encode(api_v1_ok(api_v1_issue_row_to_api($row), $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  http_response_code(404);
  echo json_encode(api_v1_error('NOT_FOUND', 'not found', $trace_id), JSON_UNESCAPED_UNICODE);
}
