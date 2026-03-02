<?php
declare(strict_types=1);
/**
 * POST/GET /api/route/search.php — 경로 검색 (from/to 정류장 → 결과 목록)
 * Params: from (정류장명 또는 정류장ID:n), to, include_shuttle (0|1)
 * Returns: { ok, routes: [...], from_label, to_label }
 * 이슈–경로 정책: active issue의 issue_targets(route) 적용 — block 제외, penalty 반영 후 정렬.
 */
require_once __DIR__ . '/../../../app/inc/config/config.php';
require_once __DIR__ . '/../../../app/inc/auth/db.php';
require_once __DIR__ . '/../../../app/inc/route/route_finder.php';

header('Content-Type: application/json; charset=utf-8');

$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? (file_get_contents('php://input') ?: '') : '';
if ($input) {
  $data = json_decode($input, true);
  $from = isset($data['from']) ? trim((string)$data['from']) : '';
  $to = isset($data['to']) ? trim((string)$data['to']) : '';
  $includeShuttle = !empty($data['include_shuttle']);
} else {
  $from = trim((string)($_GET['from'] ?? ''));
  $to = trim((string)($_GET['to'] ?? ''));
  $includeShuttle = (int)($_GET['include_shuttle'] ?? 0) === 1;
}

if ($from === '' || $to === '') {
  echo json_encode(['ok' => false, 'error' => 'from and to required', 'routes' => []], JSON_UNESCAPED_UNICODE);
  exit;
}

$pdo = null;
$fromResolved = null;
$toResolved = null;
try {
  $pdo = pdo();
  $fromResolved = route_finder_resolve_stop($pdo, $from);
  $toResolved = route_finder_resolve_stop($pdo, $to);
  if (!$fromResolved || !$toResolved) {
    echo json_encode([
      'ok' => false,
      'error' => 'resolve_failed',
      'routes' => [],
      'from_label' => $from,
      'to_label' => $to,
    ], JSON_UNESCAPED_UNICODE);
    exit;
  }
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'server error', 'routes' => []], JSON_UNESCAPED_UNICODE);
  exit;
}

$fromStopId = (int)$fromResolved['stop_id'];
$toStopId = (int)$toResolved['stop_id'];
$routes = [];
$policy = ['blocked' => [], 'penalty' => []];
$partial = false;
$partialReason = null;
try {
  $routes = route_finder_search($pdo, $fromStopId, $toStopId, $includeShuttle);
} catch (Throwable $e) {
  $partial = true;
  $partialReason = 'route_search_failed';
  try {
    $routes = route_finder_search($pdo, $fromStopId, $toStopId, false);
  } catch (Throwable $e2) {
    $routes = [];
    $partialReason = 'route_search_fallback_failed';
  }
}
if (!$partial) {
  $routes = route_apply_issue_policy($pdo, $routes);
}

try {
  $fromLabel = route_finder_stop_display_label($pdo, $from);
  $toLabel = route_finder_stop_display_label($pdo, $to);
} catch (Throwable $e) {
  $fromLabel = $from;
  $toLabel = $to;
}

$fromCoords = route_finder_stop_coords($pdo, $fromStopId);
$toCoords = route_finder_stop_coords($pdo, $toStopId);

$out = [];
foreach ($routes as $r) {
  $stopsSummary = '';
  if (isset($r['route_type'], $r['route_id']) && $r['route_type'] === 'bus') {
    $stopsSummary = route_finder_stops_summary($pdo, 'bus', $r['route_id'], (int)($r['from_seq'] ?? 0), (int)($r['to_seq'] ?? 0));
  } elseif (isset($r['route_type'], $r['temp_route_id']) && $r['route_type'] === 'shuttle_temp') {
    $stopsSummary = route_finder_stops_summary($pdo, 'shuttle_temp', $r['temp_route_id'], (int)($r['from_seq'] ?? 0), (int)($r['to_seq'] ?? 0));
  } elseif (isset($r['route_type'], $r['source_doc_id'], $r['route_label']) && $r['route_type'] === 'shuttle_approved') {
    $stopsSummary = route_finder_stops_summary($pdo, 'shuttle_approved', ['source_doc_id' => $r['source_doc_id'], 'route_label' => $r['route_label']], (int)($r['from_seq'] ?? 0), (int)($r['to_seq'] ?? 0));
  }
  $shape = [];
  if (isset($r['route_type']) && $r['route_type'] === 'bus' && isset($r['route_id'], $r['from_seq'], $r['to_seq'])) {
    $shape = route_finder_route_shape($pdo, 'bus', $r['route_id'], (int)$r['from_seq'], (int)$r['to_seq']);
  } elseif (isset($r['route_type'], $r['temp_route_id']) && $r['route_type'] === 'shuttle_temp') {
    $shape = route_finder_route_shape($pdo, 'shuttle_temp', $r['temp_route_id'], (int)($r['from_seq'] ?? 0), (int)($r['to_seq'] ?? 0));
  } elseif (isset($r['route_type'], $r['source_doc_id'], $r['route_label']) && $r['route_type'] === 'shuttle_approved') {
    $shape = route_finder_route_shape($pdo, 'shuttle_approved', ['source_doc_id' => $r['source_doc_id'], 'route_label' => $r['route_label']], (int)($r['from_seq'] ?? 0), (int)($r['to_seq'] ?? 0));
  }
  $out[] = array_merge($r, ['stops_summary' => $stopsSummary, 'shape' => $shape]);
}

$payload = [
  'ok' => true,
  'routes' => $out,
  'from_label' => $fromLabel,
  'to_label' => $toLabel,
  'from_coords' => $fromCoords,
  'to_coords' => $toCoords,
];
if ($partial) {
  $payload['_partial'] = true;
  if ($partialReason !== null) {
    $payload['_partial_reason'] = $partialReason;
  }
}
echo json_encode($payload, JSON_UNESCAPED_UNICODE);
