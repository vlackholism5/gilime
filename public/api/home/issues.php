<?php
declare(strict_types=1);
/**
 * GET /api/home/issues.php — Home 이슈 TopN (admin-editable, app_alert_events)
 * Returns: { items: [{ id, event_type, title, body, route_label, thumbnail_url, published_at, created_at, has_shuttle }], ... }
 * has_shuttle: derived from route_label presence (TODO: explicit column if added to schema)
 */
require_once __DIR__ . '/../../../app/inc/config/config.php';
require_once __DIR__ . '/../../../app/inc/auth/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=60');

$limit = min(20, max(1, (int)($_GET['limit'] ?? 10)));

try {
  $pdo = pdo();
  $sqlWithRoute = "SELECT id, event_type, title, body, published_at, created_at, route_label, thumbnail_url FROM app_alert_events WHERE published_at IS NOT NULL ORDER BY created_at DESC LIMIT :lim";
  $sqlBase = "SELECT id, event_type, title, body, published_at, created_at FROM app_alert_events WHERE published_at IS NOT NULL ORDER BY created_at DESC LIMIT :lim";
  $stmt = $pdo->prepare($sqlWithRoute);
  $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
  try {
    $stmt->execute();
  } catch (Throwable $e) {
    if (strpos((string)$e->getMessage(), 'route_label') !== false || strpos((string)$e->getMessage(), 'thumbnail_url') !== false || strpos((string)$e->getMessage(), 'Unknown column') !== false) {
      $stmt = $pdo->prepare($sqlBase);
      $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
      $stmt->execute();
    } else {
      throw $e;
    }
  }
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $hasRouteLabel = isset($rows[0]['route_label']);
  $hasThumbnailUrl = isset($rows[0]['thumbnail_url']);
  $baseUrl = (string)(defined('APP_BASE') ? APP_BASE : '');
  $items = [];
  foreach ($rows as $r) {
    $routeLabel = $hasRouteLabel ? ($r['route_label'] ?? null) : null;
    $body = $r['body'] ?? '';
    $publishedAt = $r['published_at'] ?? null;
    $createdAt = $r['created_at'] ?? null;
    $thumbRaw = $hasThumbnailUrl ? ($r['thumbnail_url'] ?? null) : null;
    $thumbUrl = null;
    if ($thumbRaw !== null && trim((string)$thumbRaw) !== '') {
      $u = trim((string)$thumbRaw);
      $thumbUrl = (strpos($u, 'http://') === 0 || strpos($u, 'https://') === 0) ? $u : (rtrim($baseUrl, '/') . '/public/' . ltrim(str_replace('\\', '/', $u), '/'));
    }
    $items[] = [
      'id' => (int)$r['id'],
      'event_type' => $r['event_type'] ?? '',
      'title' => $r['title'] ?? '',
      'body' => $body,
      'summary' => mb_substr(trim($body), 0, 100) . (mb_strlen(trim($body)) > 100 ? '…' : ''),
      'route_label' => $routeLabel,
      'thumbnail_url' => $thumbUrl,
      'scope_label' => trim((string)($routeLabel ?? '')) !== '' ? $routeLabel : ($r['event_type'] ?? ''),
      'scope_type' => 'line',
      'severity' => 'info',
      'published_at' => $publishedAt,
      'created_at' => $createdAt,
      'updated_at' => $publishedAt ?? $createdAt,
      'has_shuttle' => !empty(trim((string)($routeLabel ?? ''))),
    ];
  }
  echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'items' => [], 'error' => 'server error'], JSON_UNESCAPED_UNICODE);
}
