<?php
declare(strict_types=1);
/**
 * 길찾기 가능한 정류장 예시 목록 출력
 *
 * seoul_bus_route_stop_master에 등록된 정류장(버스 노선 경유)만 길찾기 검색 가능.
 * 자동완성/근처 정류장은 seoul_bus_stop_master 전체를 사용.
 *
 * 목록이 비어 있으면: php scripts/php/seed_route_finder_sample_stops.php 실행 후 재실행.
 *
 * 실행: php scripts/php/list_route_finder_sample_stops.php
 */
require_once __DIR__ . '/../../app/inc/auth/db.php';
require_once __DIR__ . '/../../app/inc/route/route_finder.php';

$pdo = pdo();
$stops = route_finder_sample_stops($pdo, 50);
$pairs = route_finder_sample_route_pairs($pdo, 10);

echo "=== 경로 검색 가능한 정류장 예시 (최대 50건) ===\n";
echo "※ 아래 정류장명 또는 '이름 · ID' 형식으로 입력하면 경로 검색이 가능합니다.\n";
echo "※ 목록이 비어 있으면: php scripts/php/seed_route_finder_sample_stops.php 실행 후 재실행하세요.\n";
echo "※ 실데이터: import_seoul_bus_stop_master_full.php, import_seoul_bus_route_master_full.php, import_seoul_bus_route_stop_master_full.php\n\n";

if ($stops === []) {
  echo "(목록 없음 - 시드 실행: php scripts/php/seed_route_finder_sample_stops.php)\n";
  echo "  또는 CSV import 후 seoul_bus_* 테이블 데이터를 확인하세요.\n";
  exit(0);
}

foreach ($stops as $s) {
  $name = $s['stop_name'] ?? '';
  $id = (int)($s['stop_id'] ?? 0);
  echo "- " . ($id > 0 ? $name . " · " . $id : $name) . "\n";
}

echo "\n총 " . count($stops) . "건\n";

if ($pairs !== []) {
  echo "\n=== 경로가 나오는 출발→도착 예시 (테스트용) ===\n";
  foreach ($pairs as $i => $p) {
    echo ($i + 1) . ". " . ($p['from'] ?? '') . " → " . ($p['to'] ?? '') . "\n";
  }
  echo "\n총 " . count($pairs) . "쌍\n";
}
