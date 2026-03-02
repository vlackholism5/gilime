<?php
declare(strict_types=1);
/**
 * v1.8 U-HOME — 출발/도착 + 이슈 Top3 (길찾기 우선)
 * @see docs/ux/WIREFRAME_ISSUE_FIRST_ROUTE_FINDER_v1_8.md
 */
require_once __DIR__ . '/../../app/inc/config/config.php';
require_once __DIR__ . '/../../app/inc/auth/user_session.php';
require_once __DIR__ . '/../../app/inc/alert/alert_event_type.php';

$pdo = pdo();
$userId = user_session_user_id();
$base = APP_BASE . '/user';
$homeCenter = ['lat' => 37.4764, 'lng' => 126.8827, 'label' => '금천구 가산동'];

// 페이지 메타
$pageTitle = 'GILIME';
$mainClass = 'g-home-map-page';

require_once __DIR__ . '/../../app/inc/design_system_css.php';
$extraHeadHtml = design_system_css_links(true) . "\n";

// layout start
require_once __DIR__ . '/../../app/inc/user/user_layout_start.php';

// 이슈/배너/경로는 JS에서 GET /api/home/issues.php 등으로 로드 (admin-editable, no hardcode)

// 주변 장소(정류장 기반) — 배너/위젯용 보조 데이터 — 하드코딩 대신 DB 반영
$nearbyPlaces = [];
try {
  $st = $pdo->prepare("
    SELECT stop_id, stop_name, lat, lng
    FROM seoul_bus_stop_master
    WHERE lat IS NOT NULL AND lng IS NOT NULL
    ORDER BY ABS(lat - :lat) + ABS(lng - :lng)
    LIMIT 12
  ");
  $st->execute([':lat' => $homeCenter['lat'], ':lng' => $homeCenter['lng']]);
  $nearbyPlaces = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
  $nearbyPlaces = [];
}

// 구독 노선(셔틀 노선 구독 — 알림 + 길찾기 시 우선 노출)
$savedRoutes = [];
try {
  $st = $pdo->prepare("SELECT target_id, updated_at FROM app_subscriptions WHERE user_id = :uid AND target_type = 'route' AND is_active = 1 ORDER BY updated_at DESC LIMIT 6");
  $st->execute([':uid' => $userId]);
  foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $parts = explode('_', (string)$row['target_id'], 2);
    $label = trim((string)($parts[1] ?? $row['target_id']));
    $savedRoutes[] = [
      'label' => $label !== '' ? $label : '구독 노선',
      'updated_at' => (string)($row['updated_at'] ?? ''),
    ];
  }
} catch (Throwable $e) {
  $savedRoutes = [];
}

function haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float {
  $r = 6371.0;
  $dLat = deg2rad($lat2 - $lat1);
  $dLng = deg2rad($lng2 - $lng1);
  $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
  $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
  return $r * $c;
}

// 추천 경로(현재 위치 -> 주변 정류장)
$routeRecommendations = [];
foreach (array_slice($nearbyPlaces, 0, 5) as $p) {
  $toLat = isset($p['lat']) ? (float)$p['lat'] : 0.0;
  $toLng = isset($p['lng']) ? (float)$p['lng'] : 0.0;
  if ($toLat === 0.0 && $toLng === 0.0) continue;
  $km = haversine_km((float)$homeCenter['lat'], (float)$homeCenter['lng'], $toLat, $toLng);
  $eta = max(5, (int)round($km * 7 + 5));
  $routeRecommendations[] = [
    'label' => (string)($p['stop_name'] ?? '추천'),
    'eta_min' => $eta,
    'km' => round($km, 1),
    'lat' => $toLat,
    'lng' => $toLng,
  ];
}

// 주변 인기 장소 (정류장 기반, TOP 10)
$popularPlaces = [];
foreach (array_slice($nearbyPlaces, 0, 10) as $i => $p) {
  $toLat = isset($p['lat']) ? (float)$p['lat'] : 0.0;
  $toLng = isset($p['lng']) ? (float)$p['lng'] : 0.0;
  if ($toLat === 0.0 && $toLng === 0.0) continue;
  $km = haversine_km((float)$homeCenter['lat'], (float)$homeCenter['lng'], $toLat, $toLng);
  $popularPlaces[] = [
    'rank' => $i + 1,
    'label' => (string)($p['stop_name'] ?? '장소'),
    'km' => round($km, 1),
    'lat' => $toLat,
    'lng' => $toLng,
    'hashtag' => '#' . mb_substr((string)($p['stop_name'] ?? ''), 0, 8),
  ];
}

// escape helper
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

?>

<div class="g-home-map-shell">
  <div id="g-home-map-loading" class="g-home-map-loading" aria-live="polite">
    지도를 불러오는 중입니다...
  </div>
  <div id="g-home-map" class="g-home-map"></div>

  <!-- Top overlay (DOM contract: #g-home-top) -->
  <div id="g-home-top" class="g-home-map-top">
    <div class="g-home-searchbar-wrap">
      <button type="button" id="g-home-search-trigger" class="g-home-searchbar" aria-label="길찾기 검색 시작" aria-haspopup="dialog">
        <svg class="g-icon-svg g-home-search-icon" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-place"></use></svg>
        <span id="g-home-search-pill-label"><?= h((string)$homeCenter['label']) ?></span>
      </button>
      <button type="button" class="g-home-cta-icon" aria-label="음성 검색">
        <svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-search"></use></svg>
      </button>
      <button type="button" id="g-btn-locate" class="g-home-track-cta" aria-label="현재 위치">
        <svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-locate"></use></svg>
      </button>
    </div>

    <div id="g-home-chips" class="g-home-filter-chips" role="tablist" aria-label="이슈 필터">
      <button type="button" class="g-chip-btn" data-mode="event">행사</button>
      <button type="button" class="g-chip-btn" data-mode="strike">파업</button>
      <button type="button" class="g-chip-btn g-chip-latest" id="g-home-chip-latest" data-mode="latest">최신이슈 1건</button>
    </div>

    <!-- 이슈 헤드라인 (뉴스 기사 헤드라인 연동, 이슈 로드 후 JS에서 채움) -->
    <div id="g-home-issue-headline" class="g-home-issue-headline" aria-live="polite" role="status"></div>
  </div>

  <!-- Search Overlay (in-page; no navigation) -->
  <div id="g-home-search-overlay" class="g-search-overlay g-overlay" aria-hidden="true" role="dialog" aria-label="검색">
    <div class="g-search-overlay-inner">
      <button type="button" id="g-home-overlay-close" class="g-search-close" aria-label="검색 닫기">닫기</button>
      <div class="g-search-input-wrap">
        <label for="g-search-input" class="g-sr-only">출발·도착 검색</label>
        <input type="text" id="g-search-input" class="g-search-input" placeholder="출발지 검색" autocomplete="off" />
      </div>
      <div id="g-search-recent" class="g-search-recent" aria-live="polite"></div>
      <div id="g-search-route-panel" class="g-search-route-panel">
        <div class="g-autocomplete-wrap">
          <label for="g-route-from" class="g-sr-only">출발</label>
          <input type="text" id="g-route-from" name="from" class="g-route-input" placeholder="출발지" autocomplete="off" />
          <div class="g-autocomplete-dropdown" id="g-route-from-dropdown" aria-hidden="true"></div>
        </div>
        <div class="g-autocomplete-wrap">
          <label for="g-route-to" class="g-sr-only">도착</label>
          <input type="text" id="g-route-to" name="to" class="g-route-input" placeholder="도착지" autocomplete="off" />
          <div class="g-autocomplete-dropdown" id="g-route-to-dropdown" aria-hidden="true"></div>
        </div>
        <button type="button" id="g-route-submit-overlay" class="g-btn-primary g-route-submit">길찾기</button>
      </div>
    </div>
  </div>

  <!-- Weather widget (left) -->
  <div class="g-home-weather-widget">
    <span class="g-weather-temp">13°</span>
    <span class="g-weather-divider">|</span>
    <span class="g-weather-dust">미세</span>
  </div>

  <!-- Right FAB stack (길찾기: in-page route tab, no navigation) -->
  <div class="g-fab-stack" aria-label="지도 컨트롤">
    <button type="button" class="g-fab g-fab-primary g-fab-route" aria-label="길찾기">
      <svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-route"></use></svg>
    </button>
    <button type="button" class="g-fab" aria-label="레이어">
      <svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-list"></use></svg>
    </button>
    <button type="button" class="g-fab" aria-label="즐겨찾기">
      <svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-star"></use></svg>
    </button>
    <button type="button" id="g-home-track-toggle-fab" class="g-fab" aria-label="현재 위치" data-locate-fab>
      <svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-locate"></use></svg>
    </button>
  </div>

  <!-- Bottom Sheet (SoT14: 3-state collapsed|half|full; default half) -->
  <section id="g-home-bottom-sheet" class="g-home-bottom-sheet g-sheet is-half" data-sheet-state="half" aria-label="home bottom sheet">
    <div id="g-home-sheet-handle" class="g-home-sheet-handle g-sheet-handle" aria-label="시트 핸들"></div>

    <div id="g-sheet-tabs" class="g-home-main-tabs" role="tablist" aria-label="메인 탭">
      <button type="button" class="active" data-home-tab="issue" id="g-tab-issue">
        <svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-fire"></use></svg>
        이슈
      </button>
      <button type="button" data-home-tab="route" id="g-tab-route">
        <svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg?v=2#icon-bus"></use></svg>
        경로
      </button>
    </div>

    <!-- 셔틀 CTA: 바텀시트와 별도 레이어(스크롤 영역 밖), 뒤 리스트가 겹쳐 보이도록 -->
    <div class="g-home-shuttle-cta-layer" id="g-home-shuttle-cta-layer" aria-hidden="true">
      <button type="button" class="g-home-shuttle-cta-banner" id="g-home-shuttle-cta" aria-label="운행 중인 셔틀버스 보기">
        <span class="g-home-shuttle-cta-icon" aria-hidden="true"></span>
        지금 운행하는 셔틀버스가 궁금하다면?
      </button>
    </div>

    <div class="g-home-sheet-content">
      <!-- 이슈 panel: 지금 이슈 Top3 (네이버 카드 리듬) + 상세 시트 내 표시 -->
      <section id="g-panel-issue" class="g-home-panel active" data-home-panel="issue">
        <h2 class="g-home-section-title">지금 이슈 Top3</h2>
        <div class="g-home-issue-list" id="g-home-issue-list">
          <div class="g-home-issue-skeleton" aria-live="polite">이슈를 불러오는 중...</div>
        </div>
        <div id="g-issue-detail" class="g-issue-detail-panel" aria-hidden="true" style="display:none;"></div>
        <div class="g-home-actions">
          <a href="<?= $base ?>/home.php?sheet=issue_list" class="btn btn-outline-secondary btn-sm">전체 이슈 보기</a>
          <button type="button" class="btn btn-primary btn-sm g-btn-start-route">길찾기 시작</button>
        </div>
      </section>

      <!-- 경로 panel: 구독 노선 + 최근 경로 (길찾기 폼 없음; 오버레이 검색 결과만 표시) -->
      <section id="g-panel-route" class="g-home-panel" data-home-panel="route">
        <h2 class="g-home-section-title">구독 노선</h2>
        <div id="g-home-subscriptions" class="g-home-subscriptions" aria-live="polite"></div>
        <h2 class="g-home-section-title">최근 경로</h2>
        <div id="g-home-recent" class="g-home-recent" aria-live="polite"></div>
        <div id="g-route-result-list" class="g-route-result-list" aria-live="polite" style="display:none;"></div>
      </section>
    </div>
  </section>
</div>

<script>
  window.GILAIME_HOME_MAP = {
    lat: <?= json_encode((float)$homeCenter['lat']) ?>,
    lng: <?= json_encode((float)$homeCenter['lng']) ?>,
    label: <?= json_encode((string)$homeCenter['label'], JSON_UNESCAPED_UNICODE) ?>
  };
  window.GILAIME_HOME_SUBSCRIPTIONS = <?= json_encode($savedRoutes, JSON_UNESCAPED_UNICODE) ?>;
</script>

<!-- HOME 전용 JS 로드: (드래그/탭/지도 안정성) · 이슈/배너 API base는 home_map.js보다 먼저 설정 -->
<script>
  window.GILAIME_API_BASE = <?= json_encode(APP_BASE ?? '', JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<script src="<?= APP_BASE ?>/public/assets/js/bottom_sheet_detents.js"></script>
<script src="<?= APP_BASE ?>/public/assets/js/home_map.js"></script>

<?php
require_once __DIR__ . '/../../app/inc/user/user_layout_end.php';
?>