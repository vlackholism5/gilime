<?php
declare(strict_types=1);
/**
 * Subway graph: Dijkstra + polyline from seoul_subway_line_station_order + v_seoul_subway_station_geo.
 * Tables: seoul_subway_edges, seoul_subway_line_station_order; view: v_seoul_subway_station_geo.
 */

/**
 * Haversine distance in meters.
 */
function subway_haversine_m(float $lat1, float $lng1, float $lat2, float $lng2): int {
  $R = 6371000;
  $dLat = deg2rad($lat2 - $lat1);
  $dLng = deg2rad($lng2 - $lng1);
  $a = sin($dLat/2)**2 + cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLng/2)**2;
  return (int)round($R * 2 * atan2(sqrt($a), sqrt(1-$a)));
}

/**
 * Find nearest station(s) to (lat,lng) from geo view, by line.
 * @return array [ ['line_no'=>int,'ext_station_code'=>string,'station_name_kr'=>string,'lat'=>float,'lng'=>float,'dist_m'=>int], ... ]
 */
function subway_nearest_stations(PDO $pdo, float $lat, float $lng, int $limit = 5): array {
  $sql = "SELECT line_no, ext_station_code, station_name_kr, lat, lng FROM v_seoul_subway_station_geo WHERE lat IS NOT NULL AND lng IS NOT NULL";
  try {
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  } catch (Throwable $e) {
    return [];
  }
  $out = [];
  foreach ($rows as $r) {
    $dist = subway_haversine_m($lat, $lng, (float)$r['lat'], (float)$r['lng']);
    $out[] = [
      'line_no' => (int)$r['line_no'],
      'ext_station_code' => (string)$r['ext_station_code'],
      'station_name_kr' => (string)$r['station_name_kr'],
      'lat' => (float)$r['lat'],
      'lng' => (float)$r['lng'],
      'dist_m' => $dist,
    ];
  }
  usort($out, fn($a, $b) => $a['dist_m'] <=> $b['dist_m']);
  return array_slice($out, 0, $limit);
}

/**
 * Build polyline points for a segment from station A to B on the same line (by seq_in_line).
 * @return array [[lat,lng],...]
 */
function subway_segment_polyline(PDO $pdo, int $line_no, string $from_code, string $to_code): array {
  $st = $pdo->prepare("SELECT seq_in_line FROM seoul_subway_line_station_order WHERE line_no = ? AND ext_station_code IN (?,?)");
  $st->execute([$line_no, $from_code, $to_code]);
  $seqs = [];
  while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
    $seqs[] = (int)$row['seq_in_line'];
  }
  if (count($seqs) !== 2) return [];
  $seq_lo = min($seqs);
  $seq_hi = max($seqs);
  $stmt = $pdo->prepare("
    SELECT g.lat, g.lng
    FROM seoul_subway_line_station_order o
    JOIN v_seoul_subway_station_geo g ON g.line_no = o.line_no AND g.ext_station_code = o.ext_station_code
    WHERE o.line_no = :line_no AND o.seq_in_line BETWEEN :seq_lo AND :seq_hi
    ORDER BY o.seq_in_line ASC
  ");
  $stmt->execute([':line_no' => $line_no, ':seq_lo' => $seq_lo, ':seq_hi' => $seq_hi]);
  $points = [];
  while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (isset($row['lat'], $row['lng']) && $row['lat'] !== null && $row['lng'] !== null) {
      $points[] = [(float)$row['lat'], (float)$row['lng']];
    }
  }
  return $points;
}

/**
 * Dijkstra on seoul_subway_edges. Node = (line_no, ext_station_code).
 * @param array{line_no: int, ext_station_code: string} $start
 * @param array{line_no: int, ext_station_code: string} $end
 * @return array|null Path as list of [line_no, ext_station_code]; null if no path.
 */
function subway_dijkstra(PDO $pdo, array $start, array $end): ?array {
  $stmt = $pdo->query("SELECT from_line_no, from_ext_station_code, to_line_no, to_ext_station_code, weight_m FROM seoul_subway_edges");
  $edges = [];
  while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $from = (int)$row['from_line_no'] . "\0" . $row['from_ext_station_code'];
    $to = (int)$row['to_line_no'] . "\0" . $row['to_ext_station_code'];
    $w = (int)$row['weight_m'];
    if (!isset($edges[$from])) $edges[$from] = [];
    $edges[$from][] = ['to' => $to, 'weight' => $w, 'line_no' => (int)$row['to_line_no'], 'ext' => $row['to_ext_station_code']];
  }
  $startKey = $start['line_no'] . "\0" . $start['ext_station_code'];
  $endKey = $end['line_no'] . "\0" . $end['ext_station_code'];
  $dist = [$startKey => 0];
  $prev = []; // key => previous key
  $pq = new SplPriorityQueue();
  $pq->setExtractFlags(SplPriorityQueue::EXTR_DATA);
  $pq->insert($startKey, 0);
  while (!$pq->isEmpty()) {
    $u = $pq->extract();
    if ($u === $endKey) break;
    $d = $dist[$u] ?? PHP_INT_MAX;
    foreach ($edges[$u] ?? [] as $e) {
      $v = $e['to'];
      $alt = $d + $e['weight'];
      if ($alt < ($dist[$v] ?? PHP_INT_MAX)) {
        $dist[$v] = $alt;
        $prev[$v] = $u;
        $pq->insert($v, -$alt);
      }
    }
  }
  $path = [];
  $cur = $endKey;
  while ($cur !== '') {
    $path[] = $cur;
    if (!isset($prev[$cur])) break;
    $cur = $prev[$cur];
  }
  $path = array_reverse($path);
  return array_map(function ($key) {
    $p = explode("\0", $key, 2);
    return ['line_no' => (int)$p[0], 'ext_station_code' => $p[1] ?? ''];
  }, $path);
}
