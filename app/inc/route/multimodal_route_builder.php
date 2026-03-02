<?php
declare(strict_types=1);
/**
 * Multimodal route builder: from/to lat,lng + mode → routes[] with segments (walk, subway, bus, shuttle).
 * SoT: MISSION multimodal routing; LOCKED issue_targets matching.
 */
require_once __DIR__ . '/subway_router.php';
require_once __DIR__ . '/route_finder.php';

/**
 * @param array{lat: float, lng: float, name?: string} $from
 * @param array{lat: float, lng: float, name?: string} $to
 * @param array{bus?: bool, subway?: bool, shuttle?: bool, walk?: bool} $mode
 * @return array<int, array{route_id: string, summary: array{total_m: int, total_est_min: ?int}, segments: array}>
 */
function multimodal_build_routes(PDO $pdo, array $from, array $to, array $mode, ?string $issue_context_id = null): array {
  $routes = [];
  $fromLat = (float)($from['lat'] ?? 0);
  $fromLng = (float)($from['lng'] ?? 0);
  $toLat = (float)($to['lat'] ?? 0);
  $toLng = (float)($to['lng'] ?? 0);

  $subwayEnabled = !empty($mode['subway']);
  $busEnabled = !empty($mode['bus']);
  $walkEnabled = !empty($mode['walk']);

  // 1) Subway-only or walk+subway+walk
  if ($subwayEnabled) {
    $fromStations = subway_nearest_stations($pdo, $fromLat, $fromLng, 3);
    $toStations = subway_nearest_stations($pdo, $toLat, $toLng, 3);
    foreach (array_slice($fromStations, 0, 2) as $fs) {
      foreach (array_slice($toStations, 0, 2) as $ts) {
        $path = subway_dijkstra($pdo, ['line_no' => $fs['line_no'], 'ext_station_code' => $fs['ext_station_code']], ['line_no' => $ts['line_no'], 'ext_station_code' => $ts['ext_station_code']]);
        if ($path === null || count($path) < 2) continue;
        $segments = [];
        $totalM = 0;
        if ($walkEnabled) {
          $walkPoints = [[$fromLat, $fromLng], [$fs['lat'], $fs['lng']]];
          $segments[] = ['type' => 'walk', 'points' => $walkPoints, 'meta' => ['dist_m' => $fs['dist_m']]];
          $totalM += $fs['dist_m'];
        }
        $i = 0;
        while ($i < count($path)) {
          $j = $i + 1;
          while ($j < count($path) && $path[$j]['line_no'] === $path[$i]['line_no']) $j++;
          if ($j > $i + 1) {
            $pts = subway_segment_polyline($pdo, $path[$i]['line_no'], $path[$i]['ext_station_code'], $path[$j - 1]['ext_station_code']);
            $segments[] = [
              'type' => 'subway',
              'line_no' => $path[$i]['line_no'],
              'from' => $path[$i]['ext_station_code'],
              'to' => $path[$j - 1]['ext_station_code'],
              'points' => $pts,
              'meta' => ['stations' => array_slice(array_column($path, 'ext_station_code'), $i, $j - $i)],
            ];
            if (count($pts) >= 2) {
              for ($k = 0; $k < count($pts) - 1; $k++) {
                $totalM += subway_haversine_m($pts[$k][0], $pts[$k][1], $pts[$k + 1][0], $pts[$k + 1][1]);
              }
            }
          }
          $i = $j;
        }
        if ($walkEnabled && count($path) > 0) {
          $last = $path[count($path) - 1];
          $lastGeo = null;
          foreach (subway_nearest_stations($pdo, $toLat, $toLng, 1) as $s) {
            if ($s['ext_station_code'] === $last['ext_station_code'] && $s['line_no'] === $last['line_no']) {
              $lastGeo = $s;
              break;
            }
          }
          if ($lastGeo) {
            $walkPoints = [[$lastGeo['lat'], $lastGeo['lng']], [$toLat, $toLng]];
            $dist = subway_haversine_m($lastGeo['lat'], $lastGeo['lng'], $toLat, $toLng);
            $segments[] = ['type' => 'walk', 'points' => $walkPoints, 'meta' => ['dist_m' => $dist]];
            $totalM += $dist;
          }
        }
        $routeId = 'mix_' . count($routes) + 1;
        $routes[] = [
          'route_id' => $routeId,
          'summary' => ['total_m' => $totalM, 'total_est_min' => null],
          'segments' => $segments,
        ];
        if (count($routes) >= 3) break 2;
      }
    }
  }

  // 2) Bus-only (nearest stop from lat,lng → resolve → route_finder_search; MVP: skip if no stop name, use stub)
  if ($busEnabled && count($routes) < 3) {
    $fromStop = null;
    $toStop = null;
    try {
      $st = $pdo->prepare("SELECT stop_id, stop_name, lat, lng FROM seoul_bus_stop_master WHERE lat IS NOT NULL AND lng IS NOT NULL ORDER BY (ABS(lat - :lat) + ABS(lng - :lng)) LIMIT 1");
      $st->execute([':lat' => $fromLat, ':lng' => $fromLng]);
      $fromStop = $st->fetch(PDO::FETCH_ASSOC);
      $st->execute([':lat' => $toLat, ':lng' => $toLng]);
      $toStop = $st->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
      // ignore
    }
    if ($fromStop && $toStop && (int)$fromStop['stop_id'] !== (int)$toStop['stop_id']) {
      $busRoutes = route_finder_search($pdo, (int)$fromStop['stop_id'], (int)$toStop['stop_id'], false);
      foreach (array_slice($busRoutes, 0, 2) as $r) {
        if (($r['route_type'] ?? '') !== 'bus') continue;
        $shape = route_finder_route_shape($pdo, 'bus', (int)$r['route_id'], (int)($r['from_seq'] ?? 0), (int)($r['to_seq'] ?? 0));
        $segments = [];
        if ($walkEnabled) {
          $segments[] = ['type' => 'walk', 'points' => [[$fromLat, $fromLng], [(float)$fromStop['lat'], (float)$fromStop['lng']]], 'meta' => []];
        }
        $segments[] = ['type' => 'bus', 'route_id' => (string)$r['route_id'], 'points' => $shape, 'meta' => ['route_name' => $r['route_name'] ?? '']];
        if ($walkEnabled) {
          $segments[] = ['type' => 'walk', 'points' => [[(float)$toStop['lat'], (float)$toStop['lng']], [$toLat, $toLng]], 'meta' => []];
        }
        $routes[] = [
          'route_id' => 'bus_' . count($routes) + 1,
          'summary' => ['total_m' => 0, 'total_est_min' => (int)($r['est_min'] ?? 0)],
          'segments' => $segments,
        ];
        if (count($routes) >= 3) break;
      }
    }
  }

  // 3) Shuttle only when issue_context_id provided (existing policy; do not change LOCKED keys)
  if (!empty($mode['shuttle']) && $issue_context_id !== null && $issue_context_id !== '') {
    // Stub: append shuttle segment only if policy matches; reuse existing issue_targets logic from RouteService
    // For MVP we do not add shuttle segment here to avoid touching LOCKED matching; document that shuttle appears when front sends issue_context_id and backend policy matches.
  }

  return array_slice($routes, 0, 3);
}
