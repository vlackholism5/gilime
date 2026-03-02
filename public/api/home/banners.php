<?php
declare(strict_types=1);
/**
 * GET /api/home/banners.php — Home 배너 (관리자 편집 가능)
 * app_banners 테이블이 있으면 노출 기간·활성 조건으로 조회, 없으면 빈 목록 (UI 변경 없음).
 */
require_once __DIR__ . '/../../../app/inc/config/config.php';
require_once __DIR__ . '/../../../app/inc/auth/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=120');

$items = [];
try {
  $pdo = pdo();
  $exists = $pdo->query("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'app_banners' LIMIT 1")->fetch();
  if ($exists) {
    $st = $pdo->query("
      SELECT id, banner_type, position, title, body, link_url, semantic_color, sort_order, starts_at, ends_at
      FROM app_banners
      WHERE is_active = 1
        AND (starts_at IS NULL OR starts_at <= NOW())
        AND (ends_at IS NULL OR NOW() <= ends_at)
      ORDER BY sort_order ASC, id ASC
      LIMIT 10
    ");
    if ($st) {
      while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $items[] = [
          'id' => (int)($row['id'] ?? 0),
          'banner_type' => $row['banner_type'] ?? 'info',
          'position' => $row['position'] ?? 'below_search',
          'title' => $row['title'] ?? '',
          'body' => $row['body'] ?? null,
          'url' => $row['link_url'] ?? null,
          'image_url' => null,
          'semantic_color' => $row['semantic_color'] ?? 'info',
          'priority' => (int)($row['sort_order'] ?? 0),
          'start_at' => $row['starts_at'] ?? null,
          'end_at' => $row['ends_at'] ?? null,
        ];
      }
    }
  }
} catch (Throwable $e) {
  // keep items empty
}
echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
