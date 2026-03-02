<?php
/**
 * shuttle_temp_route_stop의 stop_id가 NULL인 행을 seoul_bus_stop_master와 매칭해 채움.
 * 길찾기가 임시 셔틀을 검색하려면 정류장에 stop_id가 있어야 함.
 *
 * Usage: php scripts/sample_shuttle_llm/fill_stop_ids.php
 */
declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);
require_once $projectRoot . '/app/inc/auth/db.php';
require_once $projectRoot . '/app/inc/parse/temp_shuttle_parser.php';

$pdo = pdo();

// shuttle_temp_route_stop 테이블 없으면 스킵
try {
    $pdo->query("SELECT 1 FROM shuttle_temp_route_stop LIMIT 1");
} catch (Throwable $e) {
    echo "shuttle_temp_route_stop table not found. Run schema_21_shuttle_temp.sql first.\n";
    exit(1);
}

// seoul_bus_stop_master 없으면 스킵
try {
    $pdo->query("SELECT 1 FROM seoul_bus_stop_master LIMIT 1");
} catch (Throwable $e) {
    echo "seoul_bus_stop_master not found. Import Seoul bus stop master first.\n";
    exit(1);
}

$sel = $pdo->query("
    SELECT id, temp_route_id, seq_in_route, raw_stop_name
    FROM shuttle_temp_route_stop
    WHERE stop_id IS NULL AND TRIM(COALESCE(raw_stop_name,'')) != ''
");
$rows = $sel->fetchAll(PDO::FETCH_ASSOC);
$updated = 0;
$notMatched = [];

foreach ($rows as $r) {
    $match = match_temp_stop_to_master($pdo, trim($r['raw_stop_name']), null);
    if ($match) {
        $up = $pdo->prepare("
            UPDATE shuttle_temp_route_stop
            SET stop_id = :sid, stop_name = :sname, match_method = :method
            WHERE id = :id
        ");
        $up->execute([
            ':sid' => $match['stop_id'],
            ':sname' => $match['stop_name'] ?? trim($r['raw_stop_name']),
            ':method' => $match['match_method'] ?? 'manual',
            ':id' => $r['id'],
        ]);
        $updated += $up->rowCount();
    } else {
        $notMatched[] = $r['raw_stop_name'];
    }
}

echo "Updated stop_id: {$updated} row(s).\n";
if ($notMatched !== []) {
    echo "Not matched (no seoul_bus_stop_master): " . implode(', ', array_unique($notMatched)) . "\n";
}
