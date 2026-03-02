<?php
declare(strict_types=1);
/**
 * 경로 검색 가능한 정류장 목록 채우기 — 데모 시드 SQL 실행
 *
 * sql/demo_seed/v2026_route_finder_sample_stops_seed.sql 을 실행하여
 * seoul_bus_stop_master, seoul_bus_route_master, seoul_bus_route_stop_master 에
 * 최소 데이터를 넣고, list_route_finder_sample_stops.php 가 비어 있지 않게 함.
 *
 * 실행: php scripts/php/seed_route_finder_sample_stops.php
 */
require_once __DIR__ . '/../../app/inc/auth/db.php';

$pdo = pdo();
$sqlFile = __DIR__ . '/../../sql/demo_seed/v2026_route_finder_sample_stops_seed.sql';

if (!is_file($sqlFile)) {
  fwrite(STDERR, "ERROR: SQL 파일 없음: {$sqlFile}\n");
  exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false || $sql === '') {
  fwrite(STDERR, "ERROR: SQL 파일 읽기 실패\n");
  exit(1);
}

// 주석·빈 줄 제거 후 문 단위 실행 (PDO::exec는 한 문만 실행)
$statements = array_filter(
  array_map('trim', explode(';', $sql)),
  fn($s) => $s !== '' && !preg_match('/^\s*--/', $s)
);

echo "=== 경로 검색 가능한 정류장 시드 실행 ===\n";
echo "파일: {$sqlFile}\n";

try {
  foreach ($statements as $stmt) {
    if ($stmt === '') continue;
    $pdo->exec($stmt);
  }
  echo "OK: 시드 적용 완료.\n";
} catch (Throwable $e) {
  fwrite(STDERR, "ERROR: " . $e->getMessage() . "\n");
  exit(1);
}

echo "목록 확인: php scripts/php/list_route_finder_sample_stops.php\n";
