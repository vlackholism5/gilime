<?php
/**
 * 문래·영등포 샘플 임시 셔틀 시뮬레이션 일괄 실행
 * - 스키마 적용(없을 때) → 샘플 SQL 적재 → 정류장 stop_id 매칭 → 테스트 URL 출력
 *
 * Usage:
 *   php scripts/sample_shuttle_llm/run_sample_shuttle_simulation.php
 *   php scripts/sample_shuttle_llm/run_sample_shuttle_simulation.php --reset  (기존 데이터 비우고 샘플만 적재)
 */
declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);
require_once $projectRoot . '/app/inc/auth/db.php';

$pdo = pdo();
$scriptDir = __DIR__;
$doReset = in_array('--reset', array_slice($argv ?? [], 1), true);

echo "=== Sample shuttle simulation (문래·영등포) ===\n\n";

// 0) --reset: 기존 임시 셔틀 데이터 비우기
if ($doReset) {
    try {
        $pdo->exec("DELETE FROM shuttle_temp_route_stop");
        $pdo->exec("DELETE FROM shuttle_temp_route");
        echo "[0] Cleared shuttle_temp_route + shuttle_temp_route_stop.\n";
    } catch (Throwable $e) {
        echo "[0] Clear failed (tables may not exist): " . $e->getMessage() . "\n";
    }
}

// 1) 스키마
$schemaPath = $projectRoot . '/sql/releases/v1.7/schema/schema_21_shuttle_temp.sql';
try {
    $pdo->query("SELECT 1 FROM shuttle_temp_route LIMIT 1");
    echo "[1] shuttle_temp_route exists.\n";
} catch (Throwable $e) {
    if (is_file($schemaPath)) {
        $sql = file_get_contents($schemaPath);
        $pdo->exec($sql);
        echo "[1] Applied schema_21_shuttle_temp.sql\n";
    } else {
        echo "[1] ERROR: schema file not found: {$schemaPath}\n";
        exit(1);
    }
}

// 2) 샘플 데이터 (비어 있으면 적재; --reset 후에는 무조건 적재)
$count = (int)$pdo->query("SELECT COUNT(*) FROM shuttle_temp_route")->fetchColumn();
if ($count > 0 && !$doReset) {
    echo "[2] shuttle_temp_route already has {$count} row(s). Skip sample insert. (Use --reset to replace with sample.)\n";
} else {
    $samplePath = $scriptDir . '/output/sample_shuttle_temp.sql';
    if (!is_file($samplePath)) {
        echo "[2] ERROR: sample SQL not found. Run json_to_sql.php first.\n";
        exit(1);
    }
    $sql = file_get_contents($samplePath);
    // 주석만 제거하고 한 연결에서 다중 문장 실행 (@tid 유지)
    $sql = preg_replace('/^\s*--[^\n]*\n/m', '', $sql);
    $sql = trim($sql);
    try {
        $pdo->setAttribute(PDO::MYSQL_ATTR_MULTI_STATEMENTS, true);
        $pdo->exec($sql);
    } catch (Throwable $e) {
        $pdo->setAttribute(PDO::MYSQL_ATTR_MULTI_STATEMENTS, false);
        throw $e;
    }
    $pdo->setAttribute(PDO::MYSQL_ATTR_MULTI_STATEMENTS, false);
    $count = (int)$pdo->query("SELECT COUNT(*) FROM shuttle_temp_route")->fetchColumn();
    echo "[2] Loaded sample_shuttle_temp.sql ({$count} route(s)).\n";
}

// 3) 정류장 stop_id 매칭 (길찾기에서 검색되려면 필수)
require_once $projectRoot . '/app/inc/parse/temp_shuttle_parser.php';
$sel = $pdo->query("
    SELECT id, raw_stop_name FROM shuttle_temp_route_stop
    WHERE stop_id IS NULL AND TRIM(COALESCE(raw_stop_name,'')) != ''
");
$rows = $sel->fetchAll(PDO::FETCH_ASSOC);
$updated = 0;
foreach ($rows as $r) {
    $match = match_temp_stop_to_master($pdo, trim($r['raw_stop_name']), null);
    if ($match) {
        $pdo->prepare("
            UPDATE shuttle_temp_route_stop SET stop_id = ?, stop_name = ?, match_method = ?
            WHERE id = ?
        ")->execute([$match['stop_id'], $match['stop_name'] ?? $r['raw_stop_name'], $match['match_method'] ?? 'manual', $r['id']]);
        $updated++;
    }
}
echo "[3] Filled stop_id: {$updated} stop(s).\n";

// 4) 테스트 URL
$base = defined('APP_BASE') ? rtrim(APP_BASE, '/') : '/gilime_mvp_01';
$userBase = $base . '/public/user';
$url = $userBase . '/route_finder.php?step=result&from=' . urlencode('문래역') . '&to=' . urlencode('영등포역') . '&include_shuttle=1';
echo "\n--- 테스트 방법 ---\n";
echo "1) 브라우저에서 아래 URL로 접속 (XAMPP 등 로컬 서버 기준):\n";
echo "   http://localhost" . $url . "\n\n";
echo "2) 또는 길찾기 페이지에서 직접:\n";
echo "   - 출발: 문래역, 도착: 영등포역\n";
echo "   - '임시 셔틀 포함' 체크 후 검색\n";
echo "   - 결과에 '문래1(임시)', '영등포 임시1번' 노선이 보이면 성공.\n";
echo "\n※ seoul_bus_stop_master에 문래역·영등포역이 없으면 임시 셔틀 경로가 0건으로 나올 수 있습니다.\n";
