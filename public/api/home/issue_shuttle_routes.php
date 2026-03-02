<?php
declare(strict_types=1);
/**
 * GET /api/home/issue_shuttle_routes.php?alert_event_id={id}
 * 이슈(공지) 1건(app_alert_events.id)에 연결된 임시셔틀/승인 셔틀 노선 목록을 반환.
 *
 * Response:
 * {
 *   ok: true,
 *   items: [
 *     {
 *       route_source: "shuttle_temp"|"shuttle_approved",
 *       temp_route_id?: int,
 *       source_doc_id?: int,
 *       route_label: string,
 *       district_name?: string,
 *       first_bus_time?: string,
 *       last_bus_time?: string,
 *       headway_min?: string,
 *       journey_url?: string
 *     },
 *     ...
 *   ],
 *   meta: { alert_event_id: int }
 * }
 */

require_once __DIR__ . '/../../../app/inc/config/config.php';
require_once __DIR__ . '/../../../app/inc/auth/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=30');

$alertEventId = isset($_GET['alert_event_id']) ? (int)$_GET['alert_event_id'] : 0;
if ($alertEventId <= 0) {
  http_response_code(400);
  echo json_encode([
    'ok' => false,
    'items' => [],
    'error' => 'invalid_alert_event_id',
  ], JSON_UNESCAPED_UNICODE);
  exit;
}

try {
  $pdo = pdo();

  // 발행된(app_alert_events.published_at IS NOT NULL) 이벤트만 대상으로 함
  $stEv = $pdo->prepare("SELECT id, route_label FROM app_alert_events WHERE id = :id AND published_at IS NOT NULL LIMIT 1");
  $stEv->execute([':id' => $alertEventId]);
  $eventRow = $stEv->fetch(PDO::FETCH_ASSOC);
  if (!$eventRow) {
    http_response_code(404);
    echo json_encode([
      'ok' => false,
      'items' => [],
      'error' => 'event_not_found',
    ], JSON_UNESCAPED_UNICODE);
    exit;
  }

  $st = $pdo->prepare("
    SELECT
      route_source,
      temp_route_id,
      source_doc_id,
      route_label,
      district_name,
      sort_order
    FROM alert_event_shuttle_routes
    WHERE alert_event_id = :eid
    ORDER BY sort_order ASC, id ASC
  ");
  $st->execute([':eid' => $alertEventId]);
  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

  $items = [];
  $userBase = (string)(defined('APP_BASE') ? APP_BASE : '') . '/user';

  foreach ($rows as $r) {
    $routeSource = (string)($r['route_source'] ?? 'shuttle_temp');
    $tempRouteId = isset($r['temp_route_id']) ? (int)$r['temp_route_id'] : 0;
    $sourceDocId = isset($r['source_doc_id']) ? (int)$r['source_doc_id'] : 0;
    $routeLabel = trim((string)($r['route_label'] ?? ''));
    $districtName = trim((string)($r['district_name'] ?? ''));

    $first = null;
    $last = null;
    $headway = null;

    if ($routeSource === 'shuttle_temp' && $tempRouteId > 0) {
      try {
        $stTemp = $pdo->prepare("
          SELECT route_label, district_name, first_bus_time, last_bus_time, headway_min
          FROM shuttle_temp_route
          WHERE id = :id
          LIMIT 1
        ");
        $stTemp->execute([':id' => $tempRouteId]);
        $t = $stTemp->fetch(PDO::FETCH_ASSOC);
        if ($t) {
          if ($routeLabel === '' && isset($t['route_label'])) {
            $routeLabel = (string)$t['route_label'];
          }
          if ($districtName === '' && isset($t['district_name'])) {
            $districtName = (string)$t['district_name'];
          }
          $first = $t['first_bus_time'] ?? null;
          $last = $t['last_bus_time'] ?? null;
          $headway = $t['headway_min'] ?? null;
        }
      } catch (Throwable $e) {
        // fail-closed: 메타 없으면 시간/배차만 빠지고 노선은 그대로 노출
      }
    } elseif ($routeSource === 'shuttle_approved' && $sourceDocId > 0 && $routeLabel !== '') {
      // 승인 셔틀은 shuttle_route_stop에서 존재 여부만 확인하고, 시간/배차는 생략 (별도 테이블이 있을 경우 확장)
      try {
        $stApr = $pdo->prepare("
          SELECT COUNT(*) AS c
          FROM shuttle_route_stop
          WHERE source_doc_id = :doc AND route_label = :rl AND is_active = 1
        ");
        $stApr->execute([':doc' => $sourceDocId, ':rl' => $routeLabel]);
        $c = (int)($stApr->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);
        if ($c === 0) {
          // 비활성/미존재 시 그냥 표시만 하고 시간/배차는 없음
        }
      } catch (Throwable $e) {
        // ignore
      }
    }

    $journeyUrl = null;
    // 기본값: 이슈 기반 길찾기 페이지로 딥링크
    $journeyUrl = $userBase . '/route_finder.php?issue_id=' . urlencode((string)$alertEventId) . '&include_shuttle=1';

    $items[] = [
      'route_source' => $routeSource,
      'temp_route_id' => $tempRouteId > 0 ? $tempRouteId : null,
      'source_doc_id' => $sourceDocId > 0 ? $sourceDocId : null,
      'route_label' => $routeLabel,
      'district_name' => $districtName !== '' ? $districtName : null,
      'first_bus_time' => $first,
      'last_bus_time' => $last,
      'headway_min' => $headway,
      'journey_url' => $journeyUrl,
    ];
  }

  echo json_encode([
    'ok' => true,
    'items' => $items,
    'meta' => ['alert_event_id' => $alertEventId],
  ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode([
    'ok' => false,
    'items' => [],
    'error' => 'server_error',
  ], JSON_UNESCAPED_UNICODE);
}

