<?php
/**
 * 문래·영등포 샘플 PDF 2개에서 텍스트만 추출 → .txt 저장
 * 관리자 페이지 사용 없음. LLM 파싱용 입력 생성.
 *
 * Usage:
 *   php scripts/sample_shuttle_llm/extract_pdf_text.php <pdf1> [pdf2 ...]
 *
 * Output: data/derived/source_docs/shuttle_sample/<basename>.txt
 */
declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);
$outDir = $projectRoot . '/data/derived/source_docs/shuttle_sample';

if ($argc < 2) {
    echo "Usage: php extract_pdf_text.php <path_to_pdf> [path_to_pdf2 ...]\n";
    echo "Example: php extract_pdf_text.php data/inbound/source_docs/shuttle_sample/문래_임시셔틀.pdf data/inbound/source_docs/shuttle_sample/영등포_임시셔틀.pdf\n";
    exit(1);
}

// PDF 텍스트 추출: temp_shuttle_parser의 extract_pdf_text 사용 (smalot/pdfparser 또는 OCR)
require_once $projectRoot . '/app/inc/parse/temp_shuttle_parser.php';

if (!function_exists('extract_pdf_text')) {
    echo "Error: extract_pdf_text() not found. Check app/inc/parse/temp_shuttle_parser.php\n";
    exit(1);
}

if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}

$resolvedOutDir = realpath($outDir);
if ($resolvedOutDir === false) {
    echo "Error: Could not create output dir: {$outDir}\n";
    exit(1);
}

$ok = 0;
$fail = 0;

for ($i = 1; $i < $argc; $i++) {
    $pdfPath = $argv[$i];
    $absPath = $projectRoot . '/' . str_replace('\\', '/', ltrim($pdfPath, '/'));
    if (!file_exists($absPath)) {
        $absPath = $pdfPath;
    }
    if (!is_file($absPath)) {
        echo "Skip (not found): {$pdfPath}\n";
        $fail++;
        continue;
    }

    $base = pathinfo($absPath, PATHINFO_FILENAME);
    $text = extract_pdf_text($absPath);

    if ($text === null || trim($text) === '') {
        echo "Skip (no text): {$pdfPath}\n";
        $fail++;
        continue;
    }

    $outFile = $resolvedOutDir . '/' . $base . '.txt';
    file_put_contents($outFile, $text, LOCK_EX);
    echo "OK: " . basename($absPath) . " -> " . basename($outFile) . " (" . strlen($text) . " bytes)\n";
    $ok++;
}

echo "\nDone: {$ok} extracted, {$fail} skipped.\n";
echo "Next: Use LLM with LLM_PROMPT_AND_SCHEMA.md and the .txt content, then save as *_parsed.json and run json_to_sql.php\n";
