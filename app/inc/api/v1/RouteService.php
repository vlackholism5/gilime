<?php
declare(strict_types=1);
/**
 * API v1 — Route search with scoring v1. SoT: docs/SOT/Route_Scoring_Model.md, Route_Scoring_Simulation_Model_v1.md
 */

const ROUTE_SCORE_ALPHA = 5;
const ROUTE_SCORE_BETA  = 8;
const ROUTE_SCORE_GAMMA = 3;

/** severity weight: low=1, medium=3, high=6, critical=10 */
function route_severity_weight(string $s): float {
  return match (strtolower($s)) {
    'low' => 1.0,
    'medium' => 3.0,
    'high' => 6.0,
    'critical' => 10.0,
    default => 3.0,
  };
}

/**
 * Compute IssueImpact for one candidate: Σ(severity_weight × duration_ratio) per segment.
 * @param array<int, array{duration_min?: float, issue_exposed?: bool, issue_severity?: string}> $segments
 */
function route_compute_issue_impact(array $segments, float $total_min): float {
  if ($total_min <= 0) return 0.0;
  $sum = 0.0;
  foreach ($segments as $seg) {
    $dur = (float)($seg['duration_min'] ?? 0);
    if (($seg['issue_exposed'] ?? false) && $dur > 0) {
      $ratio = $dur / $total_min;
      $sum += route_severity_weight((string)($seg['issue_severity'] ?? 'medium')) * $ratio;
    }
  }
  return $sum;
}

/**
 * Score = T + α·TransferPenalty + β·IssueImpact + γ·WalkCost
 * TransferPenalty = (transfers)^1.2, WalkCost = walk_m/400
 */
function route_compute_score(float $total_min, int $transfers, float $walk_m, float $issue_impact): float {
  $tp = $transfers > 0 ? pow((float)$transfers, 1.2) : 0.0;
  $wc = $walk_m / 400.0;
  return $total_min + ROUTE_SCORE_ALPHA * $tp + ROUTE_SCORE_BETA * $issue_impact + ROUTE_SCORE_GAMMA * $wc;
}

function route_penalty_minutes(string $severity): float {
  return match (strtolower($severity)) {
    'critical' => 15.0,
    'high' => 10.0,
    'medium' => 6.0,
    'low' => 3.0,
    default => 6.0,
  };
}

function route_boost_ratio(string $severity): float {
  return match (strtolower($severity)) {
    'critical' => 0.25,
    'high' => 0.20,
    'medium' => 0.15,
    'low' => 0.08,
    default => 0.10,
  };
}

/**
 * Resolve an active issue by issue_context_id (string). Returns row or null.
 * Policy MUST only apply when issue.status = 'active'.
 * @return array{id: int, issue_context_id: string, status: string}|null
 */
function route_resolve_active_issue_by_context_id(string $ctx): ?array {
  $ctx = trim($ctx);
  if ($ctx === '') return null;
  $pdo = pdo();
  $stmt = $pdo->prepare("SELECT id, issue_context_id, status FROM issues WHERE issue_context_id = ? AND status = 'active' LIMIT 1");
  $stmt->execute([$ctx]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  return $row ? [
    'id' => (int)$row['id'],
    'issue_context_id' => (string)$row['issue_context_id'],
    'status' => (string)$row['status'],
  ] : null;
}

/**
 * @return array{
 *   blocked: array<string, array<int, string>>,
 *   penalty: array<string, array<string, float>>,
 *   boost: array<string, array<string, float>>
 * }
 */
function route_load_issue_policy_set(int $issue_id): array {
  $empty = [
    'blocked' => ['route' => [], 'line' => [], 'station' => []],
    'penalty' => ['route' => [], 'line' => [], 'station' => []],
    'boost' => ['route' => [], 'line' => [], 'station' => []],
  ];
  if ($issue_id <= 0) return $empty;
  $pdo = pdo();
  $stmt = $pdo->prepare("
    SELECT target_type, target_id, policy_type, severity
    FROM issue_targets
    WHERE issue_id = ?
  ");
  try {
    $stmt->execute([$issue_id]);
  } catch (Throwable $e) {
    return $empty;
  }
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
  foreach ($rows as $r) {
    $type = strtolower(trim((string)($r['target_type'] ?? '')));
    $targetId = trim((string)($r['target_id'] ?? ''));
    $policy = strtolower(trim((string)($r['policy_type'] ?? '')));
    $severity = trim((string)($r['severity'] ?? 'medium'));
    if (!in_array($type, ['route', 'line', 'station'], true) || $targetId === '') continue;
    if ($policy === 'block') {
      $empty['blocked'][$type][] = $targetId;
    } elseif ($policy === 'penalty') {
      $empty['penalty'][$type][$targetId] = route_penalty_minutes($severity);
    } elseif ($policy === 'boost') {
      $empty['boost'][$type][$targetId] = route_boost_ratio($severity);
    }
  }
  return $empty;
}

/**
 * @param array<string,mixed> $candidate
 */
function route_collect_candidate_keys(array $candidate): array {
  $routeIds = [];
  $lineCodes = [];
  $stationIds = [];
  if (!empty($candidate['route_id'])) $routeIds[] = (string)$candidate['route_id'];
  if (!empty($candidate['line_code'])) $lineCodes[] = (string)$candidate['line_code'];
  if (!empty($candidate['station_id'])) $stationIds[] = (string)$candidate['station_id'];
  $segments = isset($candidate['segments']) && is_array($candidate['segments']) ? $candidate['segments'] : [];
  foreach ($segments as $seg) {
    if (!is_array($seg)) continue;
    if (!empty($seg['route_id'])) $routeIds[] = (string)$seg['route_id'];
    if (!empty($seg['line_code'])) $lineCodes[] = (string)$seg['line_code'];
    /* SoT14 NON-SCOPE: MUST NOT USE segments.from_station_cd, segments.to_station_cd */
    if (!empty($seg['station_id'])) $stationIds[] = (string)$seg['station_id'];
  }
  return [
    'route' => array_values(array_unique($routeIds)),
    'line' => array_values(array_unique($lineCodes)),
    'station' => array_values(array_unique($stationIds)),
  ];
}

/**
 * @param array<string,mixed> $candidate
 * @param array<string,mixed> $policySet
 * @return array{blocked: bool, penalty: float, boost: float}
 */
function route_apply_policy_to_candidate(array $candidate, array $policySet): array {
  $keys = route_collect_candidate_keys($candidate);
  foreach (['route', 'line', 'station'] as $type) {
    foreach ($keys[$type] as $id) {
      if (in_array($id, $policySet['blocked'][$type] ?? [], true)) {
        return ['blocked' => true, 'penalty' => 0.0, 'boost' => 0.0];
      }
    }
  }
  $penalty = 0.0;
  $boost = 0.0;
  foreach (['route', 'line', 'station'] as $type) {
    foreach ($keys[$type] as $id) {
      if (isset($policySet['penalty'][$type][$id])) {
        $penalty += (float)$policySet['penalty'][$type][$id];
      }
      if (isset($policySet['boost'][$type][$id])) {
        $boost = max($boost, (float)$policySet['boost'][$type][$id]);
      }
    }
  }
  return ['blocked' => false, 'penalty' => $penalty, 'boost' => $boost];
}

/**
 * Build cache key for route search. SoT12: ROUTE:{from}:{to}:{issue_context_id|none}:{mode}
 */
function route_build_cache_key(string $from, string $to, $issue_context_id, string $mode): string {
  $issue = $issue_context_id !== null && $issue_context_id !== '' ? (string)$issue_context_id : 'none';
  return 'ROUTE:' . $from . ':' . $to . ':' . $issue . ':' . $mode;
}

/** Demo mode: bypass cache for immediate OFF/ON comparison. Read from GET or header. */
function route_is_demo_mode(): bool {
  if (isset($_GET['debug']) && (string)$_GET['debug'] === '1') return true;
  $h = isset($_SERVER['HTTP_X_DEMO_MODE']) ? trim((string)$_SERVER['HTTP_X_DEMO_MODE']) : '';
  return $h === '1';
}

/**
 * 데모 전용: 셔틀+지하철 환승 경로 3건 반환 (debug=1 && policy 적용 시 사용).
 * demo_routes_seed 테이블에 데이터가 있으면 해당 3건 사용, 없으면 하드코딩 fallback.
 *
 * @return array<int, array{segments: array<array{type: string}>, total_min: float, transfers: int, walk_m?: float, tags?: array<string>}>
 */
function route_build_demo_routes(?string $activeIssueContextId): array {
  $fromSeed = route_load_demo_routes_from_seed($activeIssueContextId);
  if (count($fromSeed) >= 3) {
    return $fromSeed;
  }
  $base = [
    'issue_context_id' => $activeIssueContextId,
    'walk_m' => 0.0,
    'score' => 0.0,
    'issue_impact' => 0.0,
    'policy_penalty' => 0.0,
    'policy_boost' => 0.0,
  ];
  $segmentsTemplate = [
    ['type' => 'walk'],
    ['type' => 'shuttle'],
    ['type' => 'subway'],
  ];
  return [
    array_merge($base, [
      'segments' => $segmentsTemplate,
      'total_min' => 28.0,
      'transfers' => 1,
      'tags' => ['대체수단'],
    ]),
    array_merge($base, [
      'segments' => $segmentsTemplate,
      'total_min' => 32.0,
      'transfers' => 1,
      'tags' => [],
    ]),
    array_merge($base, [
      'segments' => $segmentsTemplate,
      'total_min' => 36.0,
      'transfers' => 2,
      'tags' => [],
    ]),
  ];
}

/**
 * demo_routes_seed 테이블에서 경로 3건 로드 (DX 시연용 deterministic).
 * 테이블 없거나 행 부족 시 빈 배열 반환.
 */
function route_load_demo_routes_from_seed(?string $activeIssueContextId): array {
  $pdo = pdo();
  try {
    $stmt = $pdo->query("
      SELECT route_seq, segment_types, total_min, transfers, tags
      FROM demo_routes_seed
      ORDER BY route_seq
      LIMIT 3
    ");
  } catch (Throwable $e) {
    return [];
  }
  $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
  if (count($rows) < 3) {
    return [];
  }
  $base = [
    'issue_context_id' => $activeIssueContextId,
    'walk_m' => 0.0,
    'score' => 0.0,
    'issue_impact' => 0.0,
    'policy_penalty' => 0.0,
    'policy_boost' => 0.0,
  ];
  $out = [];
  foreach ($rows as $r) {
    $types = $r['segment_types'] ?? null;
    if (is_string($types)) {
      $types = json_decode($types, true);
    }
    if (!is_array($types)) {
      $types = ['walk', 'shuttle', 'subway'];
    }
    $segments = [];
    foreach ($types as $t) {
      $segments[] = ['type' => (string)$t];
    }
    $tags = $r['tags'] ?? null;
    if (is_string($tags)) {
      $tags = json_decode($tags, true);
    }
    if (!is_array($tags)) {
      $tags = [];
    }
    $out[] = array_merge($base, [
      'segments' => $segments,
      'total_min' => (float)($r['total_min'] ?? 0),
      'transfers' => (int)($r['transfers'] ?? 0),
      'tags' => $tags,
    ]);
  }
  return $out;
}

function api_v1_routes_search_dispatch(string $trace_id): void {
  $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
  if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(api_v1_error('METHOD_NOT_ALLOWED', 'POST required', $trace_id), JSON_UNESCAPED_UNICODE);
    return;
  }

  $raw = file_get_contents('php://input');
  $body = json_decode($raw ?: '{}', true) ?: [];

  // Multimodal: from/to {lat,lng} + mode {bus,subway,shuttle,walk} → routes[].segments
  $fromObj = $body['from'] ?? null;
  $toObj = $body['to'] ?? null;
  $modeObj = isset($body['mode']) && is_array($body['mode']) ? $body['mode'] : [];
  $issueContextId = isset($body['issue_context_id']) ? trim((string)$body['issue_context_id']) : null;
  if ($issueContextId === '') $issueContextId = null;
  $hasFromLatLng = is_array($fromObj) && isset($fromObj['lat'], $fromObj['lng']) && is_numeric($fromObj['lat']) && is_numeric($fromObj['lng']);
  $hasToLatLng = is_array($toObj) && isset($toObj['lat'], $toObj['lng']) && is_numeric($toObj['lat']) && is_numeric($toObj['lng']);
  if ($hasFromLatLng && $hasToLatLng && (!empty($modeObj['subway']) || !empty($modeObj['bus']) || !empty($modeObj['walk']))) {
    try {
      require_once __DIR__ . '/../../route/multimodal_route_builder.php';
      $pdo = pdo();
      $routes = multimodal_build_routes($pdo, $fromObj, $toObj, $modeObj, $issueContextId);
      http_response_code(200);
      echo json_encode([
        'ok' => true,
        'routes' => $routes,
        'meta' => ['trace_id' => $trace_id, 'server_time' => date('Y-m-d\TH:i:sP')],
      ], JSON_UNESCAPED_UNICODE);
      return;
    } catch (Throwable $e) {
      error_log("[TRACE {$trace_id}] RouteService multimodal: " . $e->getMessage());
      http_response_code(500);
      echo json_encode(api_v1_error('INTERNAL_ERROR', 'server error', $trace_id), JSON_UNESCAPED_UNICODE);
      return;
    }
  }

  $candidates = isset($body['candidates']) && is_array($body['candidates']) ? $body['candidates'] : [];
  $sort = trim((string)($body['sort'] ?? 'best'));
  $issue_context_id_raw = isset($body['issue_context_id']) ? trim((string)$body['issue_context_id']) : null;
  if ($issue_context_id_raw === '') $issue_context_id_raw = null;
  if (!in_array($sort, ['best', 'fastest', 'least_issue', 'least_transfer'], true)) $sort = 'best';

  $from = trim((string)($body['from'] ?? ''));
  $to = trim((string)($body['to'] ?? ''));
  $mode = trim((string)($body['mode'] ?? 'transit'));
  $cacheKey = route_build_cache_key($from, $to, $issue_context_id_raw !== null ? $issue_context_id_raw : null, $mode);
  $isDemoMode = route_is_demo_mode();
  require_once __DIR__ . '/../../lib/cache_factory.php';
  $cache = get_route_cache();

  try {
    if (!$isDemoMode) {
    $cached = $cache->get($cacheKey);
    if ($cached !== null && is_array($cached)) {
      $routesOut = isset($cached['routes']) && is_array($cached['routes']) ? $cached['routes'] : $cached;
      $policyApplied = isset($cached['policy_applied']) ? (bool)$cached['policy_applied'] : false;
      $activeIssueContextId = isset($cached['active_issue_context_id']) ? $cached['active_issue_context_id'] : null;
      if ($activeIssueContextId !== null) $activeIssueContextId = (string)$activeIssueContextId;
      http_response_code(200);
      $payload = api_v1_ok(['routes' => $routesOut, 'sort' => $sort, 'from_cache' => true], $trace_id);
      $payload['meta']['policy_applied'] = $policyApplied;
      $payload['meta']['active_issue_context_id'] = $activeIssueContextId;
      echo json_encode($payload, JSON_UNESCAPED_UNICODE);
      return;
    }
    }
  } catch (Throwable $e) {
    error_log("[TRACE {$trace_id}] RouteService cache get failed: " . $e->getMessage());
  }

  try {
  /* Resolve active issue by string issue_context_id; policy ONLY when status='active'. SoT14 LOCK. */
  $activeIssue = $issue_context_id_raw !== null ? route_resolve_active_issue_by_context_id($issue_context_id_raw) : null;
  $policySet = null;
  $policyApplied = false;
  $activeIssueContextId = null;
  if ($activeIssue !== null) {
    $policySet = route_load_issue_policy_set($activeIssue['id']);
    $policyApplied = true;
    $activeIssueContextId = $activeIssue['issue_context_id'];
  }

  $routes = [];
  $candidatesBlocked = 0;
  foreach ($candidates as $c) {
    $total_min = (float)($c['total_min'] ?? 0);
    $transfers = (int)($c['transfers'] ?? 0);
    $walk_m = (float)($c['walk_m'] ?? 0);
    $segments = isset($c['segments']) && is_array($c['segments']) ? $c['segments'] : [];
    $policyPenalty = 0.0;
    $policyBoost = 0.0;
    if (is_array($policySet)) {
      $policyEval = route_apply_policy_to_candidate(is_array($c) ? $c : [], $policySet);
      if ($policyEval['blocked']) {
        $candidatesBlocked++;
        continue;
      }
      $policyPenalty = (float)$policyEval['penalty'];
      $policyBoost = (float)$policyEval['boost'];
      $total_min += $policyPenalty;
      if ($policyBoost > 0) {
        $total_min = max(1.0, $total_min * (1.0 - $policyBoost));
      }
    }
    $issue_impact = route_compute_issue_impact($segments, $total_min);
    $score = route_compute_score($total_min, $transfers, $walk_m, $issue_impact);
    $routes[] = [
      'issue_context_id' => $activeIssueContextId,
      'total_min' => $total_min,
      'transfers' => $transfers,
      'walk_m' => $walk_m,
      'segments' => $segments,
      'score' => round($score, 4),
      'issue_impact' => round($issue_impact, 4),
      'policy_penalty' => round($policyPenalty, 4),
      'policy_boost' => round($policyBoost, 4),
    ];
  }

  $candidatesIn = count($candidates);
  $candidatesOut = count($routes);
  $penaltyAppliedCount = 0;
  $boostAppliedCount = 0;
  foreach ($routes as $r) {
    if (($r['policy_penalty'] ?? 0) > 0) $penaltyAppliedCount++;
    if (($r['policy_boost'] ?? 0) > 0) $boostAppliedCount++;
  }

  usort($routes, function ($a, $b) use ($sort) {
    switch ($sort) {
      case 'fastest': return $a['total_min'] <=> $b['total_min'];
      case 'least_issue': return $a['issue_impact'] <=> $b['issue_impact'];
      case 'least_transfer': return $a['transfers'] <=> $b['transfers'];
      default: return $a['score'] <=> $b['score'];
    }
  });

  /* Option A: When active policy blocked at least one candidate, tag top-ranked surviving route as "대체수단" (demo only). */
  $alternativeOptionAdded = false;
  if ($isDemoMode && $policyApplied && $candidatesBlocked > 0 && count($routes) > 0) {
    $routes[0]['tags'] = ['대체수단'];
    $alternativeOptionAdded = true;
  }
  if ($isDemoMode) {
    for ($i = 0; $i < count($routes); $i++) {
      if (!isset($routes[$i]['tags'])) $routes[$i]['tags'] = [];
    }
  }

  /* 데모 전용: debug=1 && 이슈 ON이면 기존 버스 block 후보 대신 셔틀+지하철 환승 경로 3건 반환. */
  if ($isDemoMode && $policyApplied) {
    $routes = route_build_demo_routes($activeIssueContextId);
    $alternativeOptionAdded = true; // 첫 경로에 이미 대체수단 태그 포함
  }

  try {
    if (!$isDemoMode) {
    $cache->set($cacheKey, [
      'routes' => $routes,
      'policy_applied' => $policyApplied,
      'active_issue_context_id' => $activeIssueContextId,
    ], 300);
    }
  } catch (Throwable $e) {
    error_log("[TRACE {$trace_id}] RouteService cache set failed: " . $e->getMessage());
  }

  http_response_code(200);
  $payload = api_v1_ok(['routes' => $routes, 'sort' => $sort], $trace_id);
  $payload['meta']['policy_applied'] = $policyApplied;
  $payload['meta']['active_issue_context_id'] = $activeIssueContextId;
  if ($isDemoMode) {
    $payload['meta']['debug'] = [
      'candidates_in' => $candidatesIn,
      'candidates_blocked' => $candidatesBlocked,
      'candidates_out' => $candidatesOut,
      'penalty_applied_count' => $penaltyAppliedCount,
      'boost_applied_count' => $boostAppliedCount,
      'active_issue_loaded' => $activeIssue !== null,
      'active_issue_context_id' => $activeIssueContextId,
      'alternative_option_added' => $alternativeOptionAdded,
      'demo_routes_returned' => $isDemoMode && $policyApplied,
    ];
  }
  echo json_encode($payload, JSON_UNESCAPED_UNICODE);
  } catch (Throwable $e) {
    error_log("[TRACE {$trace_id}] RouteService exception: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(api_v1_error('INTERNAL_ERROR', 'server error', $trace_id), JSON_UNESCAPED_UNICODE);
  }
}
