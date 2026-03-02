<?php
declare(strict_types=1);

/**
 * DX 데모 DB 진단 — 유저 시나리오(셔틀 포함 환승 경로) 데모 가능 여부 자동 점검
 *
 * Usage (repo root):
 *   php scripts/php/dx_demo_diagnosis.php
 *   php scripts/php/dx_demo_diagnosis.php --out=docs/reports/DX_DEMO_DB_DIAGNOSIS_REPORT.md
 *
 * Requires: app/inc/auth/db.php (config from config.php), sql/demo_seed/v2026_dx_demo_diagnosis.sql
 */

require_once __DIR__ . '/../../app/inc/auth/db.php';

if (php_sapi_name() !== 'cli') {
  http_response_code(405);
  exit("CLI only\n");
}

$sqlFile = __DIR__ . '/../../sql/demo_seed/v2026_dx_demo_diagnosis.sql';
if (!is_readable($sqlFile)) {
  fwrite(STDERR, "SQL file not found: {$sqlFile}\n");
  exit(1);
}

$outPath = null;
foreach ($argv as $a) {
  if (strpos($a, '--out=') === 0) {
    $outPath = substr($a, 6);
    break;
  }
}

$fullSql = file_get_contents($sqlFile);
// Run only the SELECT (PDO single-query); strip comments and SET NAMES for the main query
$lines = array_filter(explode("\n", $fullSql), function (string $line): bool {
  $t = trim($line);
  return $t !== '' && strpos($t, '--') !== 0;
});
$sqlToRun = implode("\n", $lines);
// Remove SET NAMES so we have a single SELECT
$sqlToRun = preg_replace('/^SET\s+NAMES\s+\w+;\s*/i', '', $sqlToRun);

try {
  $pdo = pdo();
  $pdo->exec("SET NAMES utf8mb4");
  $stmt = $pdo->query($sqlToRun);
  if ($stmt === false) {
    throw new RuntimeException('Query failed');
  }
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
  fwrite(STDERR, "DB error: " . $e->getMessage() . "\n");
  exit(1);
}

$report = buildReport($rows);
$ts = date('Y-m-d H:i:s');

if ($outPath !== null) {
  $dir = dirname($outPath);
  if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
  }
  $content = "# DX 데모 DB 진단 리포트\n\n";
  $content .= "**생성 시각:** {$ts}\n\n";
  $content .= $report;
  file_put_contents($outPath, $content);
  echo "Report written to {$outPath}\n";
} else {
  echo "# DX 데모 DB 진단 리포트\n\n";
  echo "**생성 시각:** {$ts}\n\n";
  echo $report;
}

function buildReport(array $rows): string {
  $out = "| # | 항목 | 결과 | 상세 | 실패 시 조치 |\n";
  $out .= "|---|------|------|------|---------------|\n";

  $labels = [
    '1_active_issue' => 'active issue 존재',
    '2_issue_targets' => 'issue_targets 존재',
    '3_shuttle_routes' => 'shuttle_routes 존재',
    '4_shuttle_stops_gt1' => 'shuttle_stops > 1',
    '5_shuttle_stops_lat_lng' => 'shuttle_stops lat/lng 존재',
    '6_seoul_bus_stop_master' => 'seoul_bus_stop_master 존재',
    '7_bus_route_data' => '버스 노선 데이터',
    '8_subway_data' => '지하철 노선 데이터',
  ];

  $pass = 0;
  $fail = 0;
  foreach ($rows as $r) {
    $id = $r['check_id'] ?? '';
    $num = preg_replace('/^(\d+).*$/', '$1', $id);
    $label = $labels[$id] ?? $id;
    $status = $r['status'] ?? '';
    $detail = $r['detail'] ?? '';
    $suggestion = $r['suggestion'] ?? '';
    if ($status === 'PASS') {
      $pass++;
      $suggestion = $suggestion === 'OK' ? '—' : $suggestion;
    } else {
      $fail++;
    }
    $out .= sprintf("| %s | %s | **%s** | %s | %s |\n", $num, $label, $status, $detail, $suggestion);
  }

  $out .= "\n---\n\n";
  $out .= "**요약:** PASS {$pass} / FAIL {$fail}";
  if ($fail > 0) {
    $out .= " — 데모 전에 FAIL 항목 조치 필요.";
  } else {
    $out .= " — 데모 가능.";
  }
  $out .= "\n";
  return $out;
}
