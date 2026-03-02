<?php
declare(strict_types=1);
/**
 * GET /api/home/my_routes.php — 구독 노선(셔틀 노선 구독) 목록 (로그인 시)
 * Returns: { items: [{ target_id, label, updated_at }], ... }
 */
require_once __DIR__ . '/../../../app/inc/config/config.php';
require_once __DIR__ . '/../../../app/inc/auth/db.php';
require_once __DIR__ . '/../../../app/inc/auth/user_session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=60');

$userId = user_session_user_id();
if ($userId <= 0) {
  echo json_encode(['ok' => true, 'items' => []], JSON_UNESCAPED_UNICODE);
  exit;
}

try {
  $pdo = pdo();
  $st = $pdo->prepare("
    SELECT target_id, updated_at
    FROM app_subscriptions
    WHERE user_id = :uid AND target_type = 'route' AND is_active = 1
    ORDER BY updated_at DESC
    LIMIT 20
  ");
  $st->execute([':uid' => $userId]);
  $items = [];
  foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $parts = explode('_', (string)$row['target_id'], 2);
    $label = trim((string)($parts[1] ?? $row['target_id']));
    $items[] = [
      'target_id' => $row['target_id'],
      'label' => $label !== '' ? $label : '구독 노선',
      'updated_at' => (string)($row['updated_at'] ?? ''),
    ];
  }
  echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['ok' => false, 'items' => []], JSON_UNESCAPED_UNICODE);
}
