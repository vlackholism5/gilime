<?php
declare(strict_types=1);
/**
 * v1.8 U-HOME — 출발/도착 + 이슈 Top3 (길찾기 우선)
 * @see docs/ux/WIREFRAME_ISSUE_FIRST_ROUTE_FINDER_v1_8.md
 */
require_once __DIR__ . '/../../app/inc/config/config.php';
require_once __DIR__ . '/../../app/inc/auth/user_session.php';
require_once __DIR__ . '/../../app/inc/alert/alert_event_type.php';
require_once __DIR__ . '/../../app/inc/route/route_finder.php';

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
    $targetId = (string)($row['target_id'] ?? '');
    $parts = explode('_', $targetId, 2);
    $label = trim((string)($parts[1] ?? $targetId));
    $savedRoutes[] = [
      'target_id' => $targetId,
      'label' => $label !== '' ? $label : '구독 노선',
      'updated_at' => (string)($row['updated_at'] ?? ''),
    ];
  }
} catch (Throwable $e) {
  $savedRoutes = [];
}

// 발행된 이슈 목록 — 바텀시트에 바로 연결 (API 호출 없이 페이지와 함께 전달)
$homeIssues = [];
try {
  $limit = 20;
  $sqlIssues = "SELECT id, event_type, title, body, published_at, created_at FROM app_alert_events WHERE published_at IS NOT NULL ORDER BY created_at DESC LIMIT " . (int)$limit;
  $hasRouteLabel = false;
  $hasThumbnailUrl = false;
  try {
    $pdo->query('SELECT route_label, thumbnail_url FROM app_alert_events LIMIT 0');
    $hasRouteLabel = true;
    $hasThumbnailUrl = true;
  } catch (Throwable $e) { /* 컬럼 없음 */ }
  if ($hasRouteLabel && $hasThumbnailUrl) {
    $sqlIssues = "SELECT id, event_type, title, body, published_at, created_at, route_label, thumbnail_url FROM app_alert_events WHERE published_at IS NOT NULL ORDER BY created_at DESC LIMIT " . (int)$limit;
  } elseif ($hasRouteLabel) {
    $sqlIssues = "SELECT id, event_type, title, body, published_at, created_at, route_label FROM app_alert_events WHERE published_at IS NOT NULL ORDER BY created_at DESC LIMIT " . (int)$limit;
  }
  $stIssues = $pdo->query($sqlIssues);
  $rows = $stIssues ? $stIssues->fetchAll(PDO::FETCH_ASSOC) : [];
  $baseUrl = (string)(defined('APP_BASE') ? APP_BASE : '');
  foreach ($rows as $r) {
    $routeLabel = isset($r['route_label']) ? $r['route_label'] : null;
    $body = $r['body'] ?? '';
    $publishedAt = $r['published_at'] ?? null;
    $createdAt = $r['created_at'] ?? null;
    $thumbUrl = null;
    if (!empty($r['thumbnail_url'])) {
      $u = trim((string)$r['thumbnail_url']);
      $thumbUrl = (strpos($u, 'http://') === 0 || strpos($u, 'https://') === 0) ? $u : (rtrim($baseUrl, '/') . '/public/' . ltrim(str_replace('\\', '/', $u), '/'));
    }
    $homeIssues[] = [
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
} catch (Throwable $e) {
  $homeIssues = [];
}

// 배너 목록 — 바텀시트/오버레이용 (API 호출 없이 페이지와 함께 전달)
$homeBanners = [];
try {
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
        $homeBanners[] = [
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
  $homeBanners = [];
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
      <button type="button" id="g-home-search-trigger" class="g-home-searchbar" aria-label="장소 검색 시작" aria-haspopup="dialog">
        <svg class="g-icon-svg g-home-search-icon" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-place"></use></svg>
        <span id="g-home-search-pill-label">정류장 또는 지하철역을 검색해주세요!</span>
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

  <!-- G-Home-SearchOverlay (UI Naming Lock): overlay open/close, no page nav -->
  <div id="g-home-search-overlay" class="g-search-overlay g-overlay" data-component="G-Home-SearchOverlay" aria-hidden="true" role="dialog" aria-label="검색">
    <div class="g-search-overlay-inner">
      <!-- 한 줄: 메인과 동일한 검색창 + 닫기 -->
      <div class="g-overlay-header-row">
        <div id="g-search-mode-wrap" class="g-search-mode-wrap g-overlay-search-wrap">
          <div class="g-home-searchbar g-overlay-searchbar-inner g-autocomplete-wrap">
            <svg class="g-icon-svg g-home-search-icon" viewBox="0 0 24 24" aria-hidden="true"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-place"></use></svg>
            <label for="g-search-input" class="g-sr-only">정류장 또는 지하철역을 검색해주세요!</label>
            <input type="text" id="g-search-input" class="g-search-input g-search-input-inline" placeholder="정류장 또는 지하철역을 검색해주세요!" autocomplete="off" />
            <div class="g-autocomplete-dropdown" id="g-search-dropdown" aria-hidden="true"></div>
          </div>
        </div>
        <button type="button" id="g-home-overlay-close" class="g-search-close" aria-label="검색 닫기">닫기</button>
      </div>
      <!-- 경로입력 모드: 출발지/도착지 (Place View에서 출발/도착 클릭 시) · 2번 화면에서 상단 고정 + 하단 경로 결과 -->
      <div id="g-route-input-mode-wrap" class="g-route-input-mode-wrap" style="display:none;">
        <!-- 상단 고정: 출발/도착, 셔틀 알림, 임시 셔틀 포함, 경로 검색 -->
        <div class="g-route-overlay-header">
          <div class="g-route-input-row g-route-from-row g-autocomplete-wrap">
            <span class="g-route-dot g-route-dot-from" aria-hidden="true"></span>
            <input type="text" id="g-route-from" name="from" class="g-route-input" placeholder="출발지" autocomplete="off" />
            <div class="g-autocomplete-dropdown" id="g-route-from-dropdown" aria-hidden="true"></div>
          </div>
          <div class="g-route-input-row g-route-to-row g-autocomplete-wrap">
            <span class="g-route-dot g-route-dot-to" aria-hidden="true"></span>
            <input type="text" id="g-route-to" name="to" class="g-route-input" placeholder="도착지 입력" autocomplete="off" />
            <div class="g-autocomplete-dropdown" id="g-route-to-dropdown" aria-hidden="true"></div>
          </div>
          <div id="g-route-shuttle-notice" class="g-route-shuttle-notice" aria-live="polite" style="display:none;"></div>
          <div class="g-route-options">
            <label class="g-route-option-label">
              <input type="checkbox" id="g-route-include-shuttle" name="include_shuttle" value="1" class="g-route-include-shuttle-cb" />
              <span class="g-route-option-text">임시 셔틀 포함</span>
            </label>
          </div>
          <div id="g-route-guide-start-wrap" class="g-route-guide-start-wrap" style="display:none;">
            <button type="button" id="g-route-guide-start-overlay-btn" class="g-route-naver-btn g-route-guide-start-btn g-route-guide-start-overlay" aria-label="경로 검색">
              <span class="g-route-guide-icon" style="color:#66d400;display:inline-flex;align-items:center;">
                <svg class="g-icon-svg g-icon-bus" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" style="flex-shrink:0;stroke:currentColor;fill:none;stroke-width:1.9;">
                  <rect x="4" y="5" width="16" height="14" rx="2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                  <path d="M4 11h16" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                  <path d="M8 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                  <path d="M16 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                  <path d="M6 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                  <path d="M18 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
              </span>
              경로 검색
            </button>
          </div>
        </div>
        <!-- 하단: 경로 결과 (검색 후 같은 오버레이에 표시) -->
        <div id="g-overlay-route-result" class="g-overlay-route-result g-card g-route-result-sheet" aria-live="polite" style="display:none;">
          <div class="card-body">
            <p class="mb-2">
              <button type="button" id="g-overlay-route-result-back-btn" class="g-overlay-route-back-btn" aria-label="다시 검색">← 다시 검색</button>
              <button type="button" id="g-overlay-route-result-only-btn" class="g-overlay-route-only-btn" aria-label="결과만 보기">결과만 보기</button>
            </p>
            <h2 class="h5 mb-2">경로 결과</h2>
            <div id="g-overlay-route-result-summary" class="g-route-od-summary mb-2"></div>
            <p class="g-route-result-meta text-muted-g small mb-2">오늘 출발 · 구독 노선은 마이노선에서 확인할 수 있습니다.</p>
            <div id="g-overlay-route-result-banner" class="g-route-shuttle-available-msg mb-2" aria-live="polite" style="display:none;"></div>
            <div id="g-overlay-route-result-tabs" class="g-search-tab g-search-tab-mobile mb-2"></div>
            <ul id="g-overlay-route-result-list" class="g-route-result-ul"></ul>
          </div>
        </div>
      </div>
      <!-- 네이버 스타일: 출발/도착 아래 · 즐겨찾기 pill → 최근검색|셔틀버스 탭 → 이슈 배너(Top3 슬라이드) -->
      <div id="g-overlay-naver-block" class="g-overlay-naver-block" aria-live="polite">
        <div id="g-overlay-fav-pills" class="g-overlay-fav-pills" role="list"></div>
        <div class="g-overlay-tabs" role="tablist" aria-label="검색 탭">
          <button type="button" class="g-overlay-tab active" data-overlay-tab="recent" role="tab" aria-selected="true">최근검색</button>
          <button type="button" class="g-overlay-tab" data-overlay-tab="shuttle" role="tab" aria-selected="false">셔틀버스</button>
        </div>
        <div id="g-overlay-panel-recent" class="g-overlay-tab-panel" role="tabpanel" data-overlay-panel="recent">
          <ul id="g-recent-searches-list" class="g-recent-list g-overlay-recent-list"></ul>
        </div>
        <div id="g-overlay-panel-shuttle" class="g-overlay-tab-panel" role="tabpanel" data-overlay-panel="shuttle" aria-hidden="true" style="display:none;">
          <p class="g-overlay-shuttle-desc">운행 중인 셔틀버스 노선과 실시간 위치를 확인할 수 있습니다.</p>
          <button type="button" class="g-overlay-shuttle-cta g-btn-primary">셔틀버스 보기</button>
        </div>
        <div id="g-overlay-issue-banner" class="g-overlay-issue-banner" aria-label="이슈 배너"></div>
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

  <!-- G-Home-BottomSheet (UI Naming Lock): states collapsed|half|full. All content switches inside sheet, no page nav. -->
  <section id="g-home-bottom-sheet" class="g-home-bottom-sheet g-sheet is-half" data-component="G-Home-BottomSheet" data-sheet-state="half" aria-label="home bottom sheet">
    <div id="g-home-sheet-handle" class="g-home-sheet-handle g-sheet-handle" aria-label="시트 핸들"></div>

    <div id="g-sheet-view" class="g-sheet-view">
      <!-- view: home_tabs → G-Home-SheetTabs (Issue | Route) -->
      <div id="g-sheet-view-home-tabs" class="g-sheet-view-block" data-sheet-view="home_tabs">
        <div id="g-sheet-tabs" class="g-home-main-tabs" role="tablist" aria-label="메인 탭" data-component="G-Home-SheetTabs">
          <button type="button" class="active" data-home-tab="issue" id="g-tab-issue">
            <svg class="g-icon-svg" viewBox="0 0 24 24" aria-hidden="true"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-issue"></use></svg>
            지금 뜨는 이슈
          </button>
          <button type="button" data-home-tab="route" id="g-tab-route">
            <svg class="g-icon-svg" viewBox="0 0 24 24" aria-hidden="true"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg?v=2#icon-bus"></use></svg>
            셔틀버스 노선구독
          </button>
        </div>
        <!-- G-Home-CTA-TriggerBar (Bottom Sheet Expansion Trigger): onClick → sheet full, ctaTrigger false, no nav -->
        <div class="g-home-shuttle-cta-layer" id="g-home-shuttle-cta-layer" aria-hidden="true" data-component="G-Home-CTA-TriggerBar">
          <button type="button" class="g-home-shuttle-cta-banner" id="g-home-shuttle-cta" aria-label="운행 중인 셔틀버스 보기">
            <span class="g-home-shuttle-cta-icon" aria-hidden="true"></span>
            지금 운행하는 셔틀버스가 궁금하다면?
          </button>
        </div>
        <div class="g-home-sheet-content">
          <section id="g-panel-issue" class="g-home-panel active" data-home-panel="issue">
            <div id="g-home-saved-issues-wrap" class="g-home-saved-issues-wrap" aria-live="polite" style="display:none;">
              <h2 class="g-home-section-title">저장한 이슈</h2>
              <div id="g-home-saved-issues-list" class="g-home-saved-issues-inline"></div>
            </div>
            <h2 class="g-home-section-title">지금 이슈 Top3</h2>
            <div class="g-home-issue-list" id="g-home-issue-list">
              <div class="g-home-issue-skeleton" aria-live="polite">이슈를 불러오는 중...</div>
            </div>
            <div class="g-home-actions">
              <button type="button" class="btn btn-outline-secondary btn-sm g-btn-issue-list-open" data-issue-list-filter="all">전체 이슈 보기</button>
              <button type="button" class="btn btn-primary btn-sm g-btn-start-route">길찾기 시작</button>
            </div>
          </section>
          <section id="g-panel-route" class="g-home-panel" data-home-panel="route">
            <h2 class="g-home-section-title">구독 노선</h2>
            <div class="g-home-route-cards">
              <div class="g-home-route-card g-card">
                <div class="card-body">
                  <h2 class="g-home-route-card-title">노선 구독/해제</h2>
                  <p class="g-home-route-card-desc">알림을 받을 노선을 구독·해제할 수 있습니다. <span id="g-home-subscription-count">현재 구독 0건</span></p>
                  <div id="g-home-subscriptions" class="g-home-subscriptions" aria-live="polite"></div>
                  <a href="<?= $base ?>/home.php?sheet=saved&saved_tab=subscriptions" class="btn btn-outline-secondary btn-sm mt-2">노선 구독 관리</a>
                </div>
              </div>
              <div class="g-home-route-card g-card">
                <div class="card-body">
                  <h2 class="g-home-route-card-title">구독 노선 알림</h2>
                  <p class="g-home-route-card-desc">구독한 노선의 변경·업데이트 알림을 확인합니다.</p>
                  <p id="g-home-recent-alerts-msg" class="text-muted-g small mb-2">최근 알림이 없습니다.</p>
                  <a href="<?= $base ?>/alerts.php" class="btn btn-outline-secondary btn-sm">구독 노선 알림 보기</a>
                </div>
              </div>
            </div>
            <h2 class="g-home-section-title">최근 경로</h2>
            <div id="g-home-recent" class="g-home-recent" aria-live="polite"></div>
            <div id="g-route-result-list" class="g-route-result-list" aria-live="polite" style="display:none;"></div>
          </section>
        </div>
      </div>

      <!-- view: saved (탭 유지: 저장한 장소 | 저장한 경로 | 노선 구독, 탭별 단일 리스트) · 네이버 스타일: 시트 상단 뒤로 버튼 없음 -->
      <div id="g-sheet-view-saved" class="g-sheet-view-block" data-sheet-view="saved" aria-hidden="true" style="display:none;">
        <div id="g-saved-tabs" class="g-home-main-tabs g-saved-tabs" role="tablist" aria-label="저장 탭">
          <button type="button" class="active" data-saved-tab="places" id="g-saved-tab-places">
            <svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-place"></use></svg>
            저장한 장소
          </button>
          <button type="button" data-saved-tab="routes" id="g-saved-tab-routes">
            <svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-route"></use></svg>
            저장한 경로
          </button>
          <button type="button" data-saved-tab="subscriptions" id="g-saved-tab-subscriptions">
            <svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-route"></use></svg>
            노선 구독
          </button>
        </div>
        <div class="g-saved-sheet-content">
          <section id="g-saved-panel-places" class="g-saved-panel active" data-saved-panel="places" aria-label="저장한 장소">
            <h2 class="g-home-section-title">저장한 장소</h2>
            <div id="g-saved-places-list" class="g-saved-list" aria-live="polite"></div>
          </section>
          <section id="g-saved-panel-routes" class="g-saved-panel" data-saved-panel="routes" aria-label="저장한 경로">
            <h2 class="g-home-section-title">저장한 경로</h2>
            <div id="g-saved-routes-list" class="g-saved-list" aria-live="polite"></div>
          </section>
          <section id="g-saved-panel-subscriptions" class="g-saved-panel" data-saved-panel="subscriptions" aria-label="노선 구독">
            <h2 class="g-home-section-title">노선 구독 관리</h2>
            <p class="helper mb-2">알림을 받을 노선을 구독·해제할 수 있습니다.</p>
            <div id="g-saved-subscriptions-list" class="g-saved-list g-saved-subscriptions-table-wrap" aria-live="polite"></div>
          </section>
        </div>
      </div>

      <!-- view: place (place detail card; from search enter/select) · 네이버 스타일: 시트 상단 뒤로 버튼 없음 -->
      <div id="g-sheet-view-place" class="g-sheet-view-block" data-sheet-view="place" aria-hidden="true" style="display:none;">
        <div id="g-sheet-place-card" class="g-sheet-place-card" aria-live="polite"></div>
      </div>

      <!-- view: route (route list / current location -> place) · 네이버 스타일: 시트 상단 뒤로 버튼 없음 -->
      <div id="g-sheet-view-route" class="g-sheet-view-block" data-sheet-view="route" aria-hidden="true" style="display:none;">
        <div id="g-sheet-route-content" class="g-sheet-route-content" aria-live="polite"></div>
      </div>

      <!-- view: route_detail (single route polyline + detail) · 네이버 스타일: 시트 상단 뒤로 버튼 없음 -->
      <div id="g-sheet-view-route-detail" class="g-sheet-view-block" data-sheet-view="route_detail" aria-hidden="true" style="display:none;">
        <div id="g-sheet-route-detail-content" class="g-sheet-route-detail-content" aria-live="polite"></div>
      </div>

      <!-- view: issue_detail (이슈 상세, full 시트 · 뒤로 시 이슈 목록 복귀) -->
      <div id="g-sheet-view-issue-detail" class="g-sheet-view-block" data-sheet-view="issue_detail" aria-hidden="true" style="display:none;">
        <button type="button" class="g-sheet-back" data-sheet-back aria-label="이슈 목록으로">뒤로</button>
        <div id="g-sheet-issue-detail-content" class="g-sheet-issue-detail-content" aria-live="polite"></div>
      </div>

      <!-- view: issue_list (전체 이슈 단일 리스트, full 시트 · 버튼/칩으로 진입) -->
      <div id="g-sheet-view-issue-list" class="g-sheet-view-block g-sheet-view-issue-list" data-sheet-view="issue_list" aria-hidden="true" style="display:none;">
        <button type="button" class="g-sheet-back" data-sheet-back aria-label="이슈 탭으로">뒤로</button>
        <h2 class="g-sheet-issue-list-title">전체 이슈</h2>
        <div id="g-sheet-issue-list-filters" class="g-sheet-issue-list-filters" role="tablist" aria-label="이슈 필터">
          <button type="button" class="g-chip-btn" data-issue-list-filter="all">전체</button>
          <button type="button" class="g-chip-btn" data-issue-list-filter="event">행사</button>
          <button type="button" class="g-chip-btn" data-issue-list-filter="strike">파업</button>
        </div>
        <div id="g-sheet-issue-list-content" class="g-sheet-issue-list-content" aria-live="polite"></div>
      </div>

      <!-- view: journey (구독 노선 여정/정류장 목록, full 시트) -->
      <div id="g-sheet-view-journey" class="g-sheet-view-block" data-sheet-view="journey" aria-hidden="true" style="display:none;">
        <button type="button" class="g-sheet-back" data-sheet-back aria-label="마이노선으로">뒤로</button>
        <h2 class="g-home-section-title">경로 안내</h2>
        <p id="g-journey-meta" class="text-muted-g small mb-2"></p>
        <div id="g-journey-stops" class="g-journey-stops table-responsive" aria-live="polite"></div>
      </div>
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
  /** 발행된 이슈 목록 — 페이지와 함께 전달, API 호출 없이 바텀시트에 바로 표시 */
  window.GILAIME_HOME_ISSUES = <?= json_encode($homeIssues, JSON_UNESCAPED_UNICODE) ?>;
  /** 배너 목록 — 페이지와 함께 전달 */
  window.GILAIME_HOME_BANNERS = <?= json_encode($homeBanners, JSON_UNESCAPED_UNICODE) ?>;
</script>

<!-- HOME 전용 JS 로드: (드래그/탭/지도 안정성) · 이슈/배너 API base는 home_map.js보다 먼저 설정 -->
<script>
  window.GILAIME_API_BASE = <?= json_encode(APP_BASE ?? '', JSON_UNESCAPED_SLASHES) ?>;
  window.GILAIME_USER_BASE = <?= json_encode($base ?? (defined('APP_BASE') ? APP_BASE . '/user' : '/user'), JSON_UNESCAPED_SLASHES) ?>;
  /** 이슈 목록 API (issues.php와 동일 소스) — 경로 오류 방지용 */
  window.GILAIME_HOME_ISSUES_API = <?= json_encode((APP_BASE ?? '') . '/public/api/home/issues.php', JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<script src="<?= APP_BASE ?>/public/assets/js/bottom_sheet_detents.js"></script>
<script src="<?= APP_BASE ?>/public/assets/js/route_autocomplete.js"></script>
<script src="<?= APP_BASE ?>/public/assets/js/home_map.js"></script>

<?php
require_once __DIR__ . '/../../app/inc/user/user_layout_end.php';
?>