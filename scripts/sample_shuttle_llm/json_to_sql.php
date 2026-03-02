<?php
/**
 * LLM 파싱 결과 JSON → shuttle_temp_route / shuttle_temp_route_stop 샘플 SQL 생성
 *
 * Usage:
 *   php scripts/sample_shuttle_llm/json_to_sql.php <parsed1.json> [parsed2.json ...]
 *
 * Output: scripts/sample_shuttle_llm/output/sample_shuttle_temp.sql
 */
declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);
$outDir = dirname(__FILE__) . '/output';
$outFile = $outDir . '/sample_shuttle_temp.sql';

if ($argc < 2) {
    echo "Usage: php json_to_sql.php <parsed1.json> [parsed2.json ...]\n";
    echo "Example: php json_to_sql.php data/derived/source_docs/shuttle_sample/문래_임시셔틀_parsed.json data/derived/source_docs/shuttle_sample/영등포_임시셔틀_parsed.json\n";
    exit(1);
}

function sql_escape(string $s): string {
    return str_replace(["\\", "'", "\r", "\n"], ["\\\\", "''", " ", " "], $s);
}

function sql_null($v): string {
    if ($v === null || $v === '') return 'NULL';
    if (is_numeric($v)) return (string)(int)$v;
    return "'" . sql_escape((string)$v) . "'";
}

$lines = [
    '-- Sample shuttle_temp_route + shuttle_temp_route_stop (LLM parsed, 문래·영등포)',
    '-- Run after schema_21_shuttle_temp.sql. route_label must be unique across files.',
    '',
];

$routeIndex = 0;
for ($i = 1; $i < $argc; $i++) {
    $path = $argv[$i];
    $absPath = $path;
    if (!file_exists($absPath)) {
        $absPath = $projectRoot . '/' . str_replace('\\', '/', ltrim($path, '/'));
    }
    if (!is_file($absPath)) {
        echo "Skip (not found): {$path}\n";
        continue;
    }

    $raw = file_get_contents($absPath);
    $data = json_decode($raw, true);
    if (!is_array($data) || empty($data['routes'])) {
        echo "Skip (invalid or no routes): {$path}\n";
        continue;
    }

    $district = $data['district_name'] ?? null;
    $firstBus = $data['first_bus_time'] ?? null;
    $lastBus = $data['last_bus_time'] ?? null;

    foreach ($data['routes'] as $route) {
        $routeLabel = trim((string)($route['route_label'] ?? ''));
        if ($routeLabel === '') continue;

        $routeIndex++;
        $headway = $route['headway_min'] ?? null;
        if ($headway !== null && is_numeric($headway)) {
            $headway = (string)$headway . '분';
        }
        $distanceKm = isset($route['distance_km']) && $route['distance_km'] !== null && $route['distance_km'] !== ''
            ? (float)$route['distance_km'] : null;
        $busCount = isset($route['bus_count']) && $route['bus_count'] !== null && $route['bus_count'] !== ''
            ? (int)$route['bus_count'] : null;
        $runCount = isset($route['run_count']) && $route['run_count'] !== null && $route['run_count'] !== ''
            ? (int)$route['run_count'] : null;

        $lines[] = '-- Route: ' . $routeLabel;
        $lines[] = "INSERT INTO shuttle_temp_route (route_label, district_name, source_doc_id, first_bus_time, last_bus_time, headway_min, distance_km, bus_count, run_count, raw_json) VALUES (";
        $lines[] = "  " . sql_null($routeLabel) . ", " . sql_null($district) . ", NULL, " . sql_null($firstBus) . ", " . sql_null($lastBus) . ", " . sql_null($headway) . ", ";
        $lines[] = "  " . ($distanceKm !== null ? (string)$distanceKm : 'NULL') . ", " . ($busCount !== null ? (string)$busCount : 'NULL') . ", " . ($runCount !== null ? (string)$runCount : 'NULL') . ", NULL";
        $lines[] = ");";
        $lines[] = "SET @tid = LAST_INSERT_ID();";
        $lines[] = "";

        $stops = $route['stops'] ?? [];
        if (empty($stops)) {
            $lines[] = "-- No stops for this route.";
            $lines[] = "";
            continue;
        }

        $values = [];
        foreach ($stops as $stop) {
            $seq = (int)($stop['seq'] ?? 0);
            if ($seq < 1) continue;
            $rawName = trim((string)($stop['raw_stop_name'] ?? ''));
            $stopId = isset($stop['stop_id']) && $stop['stop_id'] !== null && $stop['stop_id'] !== '' ? (int)$stop['stop_id'] : null;
            $values[] = "(@tid, " . $seq . ", " . sql_null($rawName) . ", " . ($stopId > 0 ? (string)$stopId : 'NULL') . ", NULL, NULL)";
        }
        if ($values !== []) {
            $lines[] = "INSERT INTO shuttle_temp_route_stop (temp_route_id, seq_in_route, raw_stop_name, stop_id, stop_name, match_method) VALUES";
            $lines[] = implode(",\n", $values);
            $lines[] = ";";
        }
        $lines[] = "";
    }
}

if ($routeIndex === 0) {
    echo "No routes found in any JSON. Exit.\n";
    exit(1);
}

if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}
file_put_contents($outFile, implode("\n", $lines) . "\n", LOCK_EX);
echo "Written: {$outFile} ({$routeIndex} route(s))\n";
echo "Apply with: mysql -u ... -p your_db < scripts/sample_shuttle_llm/output/sample_shuttle_temp.sql\n";
