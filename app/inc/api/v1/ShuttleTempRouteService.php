<?php
declare(strict_types=1);
/**
 * API v1 — Shuttle temp route stops (demo only).
 * GET v1/shuttle/temp_route/{temp_route_id}?debug=1
 * Returns stops with lat/lng from seoul_bus_stop_master for polyline + marker rendering.
 * Gate: debug=1 required (404 otherwise) to avoid product drift.
 */

/**
 * Dispatch GET v1/shuttle/temp_route/{temp_route_id}.
 * Response: { ok, data: { temp_route_id, route_label, stops: [{ seq_in_route, raw_stop_name, stop_id, stop_name, lat, lng }] }, meta }
 */
function api_v1_shuttle_temp_route_dispatch(int $temp_route_id, string $trace_id): void {
  $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
  if ($method !== 'GET') {
    http_response_code(405);
    echo json_encode(api_v1_error('METHOD_NOT_ALLOWED', 'GET only', $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  /* Demo gate: only when debug=1 */
  $debug = isset($_GET['debug']) ? trim((string)$_GET['debug']) : '';
  if ($debug !== '1') {
    http_response_code(404);
    echo json_encode(api_v1_error('NOT_FOUND', 'not found', $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  if ($temp_route_id <= 0) {
    http_response_code(400);
    echo json_encode(api_v1_error('VALIDATION_ERROR', 'temp_route_id must be positive', $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  require_once __DIR__ . '/../../auth/db.php';
  $pdo = pdo();

  /* Route label */
  $stmt = $pdo->prepare('SELECT id, route_label FROM shuttle_temp_route WHERE id = ? LIMIT 1');
  $stmt->execute([$temp_route_id]);
  $routeRow = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$routeRow) {
    http_response_code(404);
    echo json_encode(api_v1_error('NOT_FOUND', 'temp route not found', $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  /* Stops with lat/lng from seoul_bus_stop_master (exact match on stop_id) */
  $st = $pdo->prepare("
    SELECT
      r.seq_in_route,
      r.raw_stop_name,
      r.stop_id,
      COALESCE(NULLIF(TRIM(r.stop_name), ''), m.stop_name, r.raw_stop_name) AS stop_name,
      m.lat,
      m.lng
    FROM shuttle_temp_route_stop r
    LEFT JOIN seoul_bus_stop_master m ON m.stop_id = r.stop_id AND m.lat IS NOT NULL AND m.lng IS NOT NULL
    WHERE r.temp_route_id = ?
    ORDER BY r.seq_in_route ASC
  ");
  $st->execute([$temp_route_id]);
  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

  $stops = [];
  foreach ($rows as $row) {
    $stops[] = [
      'seq_in_route' => (int)$row['seq_in_route'],
      'raw_stop_name' => (string)($row['raw_stop_name'] ?? ''),
      'stop_id' => isset($row['stop_id']) && $row['stop_id'] !== null ? (int)$row['stop_id'] : null,
      'stop_name' => (string)($row['stop_name'] ?? $row['raw_stop_name'] ?? ''),
      'lat' => isset($row['lat']) && $row['lat'] !== null && $row['lat'] !== '' ? (float)$row['lat'] : null,
      'lng' => isset($row['lng']) && $row['lng'] !== null && $row['lng'] !== '' ? (float)$row['lng'] : null,
    ];
  }

  $payload = api_v1_ok([
    'temp_route_id' => $temp_route_id,
    'route_label' => (string)($routeRow['route_label'] ?? ''),
    'stops' => $stops,
  ], $trace_id);

  http_response_code(200);
  echo json_encode($payload, JSON_UNESCAPED_UNICODE);
}
