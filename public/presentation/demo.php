<?php
declare(strict_types=1);
/**
 * 발표용 데모 — 16:9 고정, Bootstrap 없음
 * 왼쪽: 디바이스 9:16, DOM 시뮬레이션(지도·바텀 시트·검색 오버레이) + 단계별 이미지 보조
 * 오른쪽: 시나리오 로직 5단계
 */
require_once __DIR__ . '/../../app/inc/config/config.php';

$pageTitle = '길라임 시나리오 데모 | 발표';
$base = defined('APP_BASE') ? APP_BASE : '';
$screenshotsBase = $base . '/public/presentation/screenshots';
$mapBgUrl = $screenshotsBase . '/00_map_background.png';
$mapBgRelative = 'screenshots/00_map_background.png';
$hasMapBg = file_exists(__DIR__ . '/screenshots/00_map_background.png');

require_once __DIR__ . '/../../app/inc/design_system_css.php';
$extraHeadHtml = design_system_css_links(true) . "\n";
$extraHeadHtml .= '  <link rel="stylesheet" href="' . htmlspecialchars($base . '/public/assets/css/presentation_demo.css', ENT_QUOTES, 'UTF-8') . '" />' . "\n";
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <?= $extraHeadHtml ?>
</head>
<body class="gilaime-app g-presentation-demo">
  <header class="g-demo-header">
    <span class="g-demo-header-spacer"></span>
    <span class="g-demo-logo" aria-hidden="true">Gilime</span>
  </header>
  <div class="g-demo-stage">
    <aside class="g-demo-left">
      <div class="g-demo-device-frame">
        <div class="g-demo-device-inner">
          <!-- DOM 시뮬레이션: 지도 영역 + 상단바 + 바텀 시트 + 검색 오버레이 -->
          <div class="g-demo-app-shell"<?= $hasMapBg ? ' style="--map-bg-image: url(\'' . htmlspecialchars($mapBgRelative, ENT_QUOTES, 'UTF-8') . '\'); --g-demo-overlay-bg-image: url(\'' . htmlspecialchars($mapBgRelative, ENT_QUOTES, 'UTF-8') . '\');"' : '' ?>>
            <!-- 지도 영역 (00_map_background.png 있으면 배경으로 표시, step 4에서만 05 이미지 보조) -->
            <div id="g-home-map" class="g-demo-map<?= $hasMapBg ? ' has-map-bg' : '' ?>" aria-hidden="false"<?= $hasMapBg ? ' style="--map-bg-image: url(\'' . htmlspecialchars($mapBgRelative, ENT_QUOTES, 'UTF-8') . '\');"' : '' ?>></div>
            <div id="g-demo-step4-image" class="g-demo-step-image-overlay" aria-hidden="true" style="display:none;"></div>

            <!-- 상단: 배너 + 검색창 + 칩 + 현재위치 -->
            <div class="g-demo-top">
              <div class="g-demo-searchbar-wrap">
                <span class="g-demo-search-pill">정류장 또는 지하철역을 검색해주세요!</span>
                <button type="button" class="g-demo-cta-icon" aria-label="검색"><svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= htmlspecialchars($base . '/public/assets/icons/gilaime_nav.svg#icon-search', ENT_QUOTES, 'UTF-8') ?>"></use></svg></button>
                <button type="button" id="g-btn-locate" class="g-demo-locate" aria-label="현재 위치"><svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= htmlspecialchars($base . '/public/assets/icons/gilaime_nav.svg#icon-locate', ENT_QUOTES, 'UTF-8') ?>"></use></svg></button>
              </div>
              <div class="g-demo-chips">
                <span class="g-demo-chip">행사</span>
                <span class="g-demo-chip">파업</span>
                <span class="g-demo-chip g-demo-chip-active">이슈 9 서울 버스파업 D-1...</span>
              </div>
            </div>

            <!-- 바텀 시트 (half / full) -->
            <section id="g-home-bottom-sheet" class="g-demo-sheet g-demo-sheet-half" aria-label="home bottom sheet">
              <div class="g-demo-sheet-handle"></div>
              <div class="g-demo-sheet-tabs">
                <button type="button" class="g-demo-sheet-tab active">지금 뜨는 이슈</button>
                <button type="button" class="g-demo-sheet-tab">셔틀버스 노선구독</button>
              </div>
              <div class="g-demo-sheet-content">
                <h2 class="g-demo-section-title">저장한 이슈</h2>
                <p class="g-demo-issue-line">서울 버스파업 D-1... 지하철 172회 증회·셔틀버스 670여대 투입</p>
                <button type="button" class="g-demo-cta-banner">지금 운행하는 셔틀버스가 궁금하다면?</button>
                <h2 class="g-demo-section-title">지금 이슈 Top3</h2>
                <div class="g-demo-issue-cards">
                  <div class="g-demo-issue-card">서울 버스파업 D-1...</div>
                  <div class="g-demo-issue-card">서울 시내버스 파업 예고...</div>
                </div>
                <!-- step 4 전용: 경로 결과 요약 (JS에서 표시) -->
                <div id="g-demo-sheet-route-result" class="g-demo-sheet-route-result" style="display:none;">
                  <h2 class="g-demo-section-title">경로 결과</h2>
                  <p class="g-demo-result-od">가산디지털단지역 → 신도림역</p>
                  <p class="g-demo-result-meta">지하철 2호선 · 셔틀버스 안내</p>
                </div>
              </div>
            </section>

            <!-- 검색 오버레이 (닫힘/열림, 내부: 검색 | 출발도착 | 경로결과) -->
            <div id="g-home-search-overlay" class="g-demo-overlay" aria-hidden="true" role="dialog" aria-label="검색">
              <div class="g-demo-overlay-inner">
                <div class="g-demo-overlay-header">
                  <span class="g-demo-overlay-search-pill">정류장 또는 지하철역을 검색해주세요!</span>
                  <button type="button" id="g-demo-overlay-close" class="g-demo-overlay-close" aria-label="닫기">닫기</button>
                </div>
                <!-- 검색 첫 화면 (step 2) -->
                <div id="g-demo-overlay-search-block" class="g-demo-overlay-block">
                  <div class="g-demo-overlay-tabs">
                    <span class="g-demo-overlay-tab active">최근검색</span>
                    <span class="g-demo-overlay-tab">셔틀버스</span>
                  </div>
                  <p class="g-demo-overlay-hint">출발지·도착지를 입력하거나 길찾기 버튼을 누르세요.</p>
                </div>
                <!-- 출발/도착 + 임시 셔틀 (step 3) -->
                <div id="g-demo-overlay-route-input" class="g-demo-overlay-block" style="display:none;">
                  <div class="g-demo-route-row">
                    <span class="g-demo-route-dot g-demo-route-dot-from"></span>
                    <span class="g-demo-route-label">가산디지털단지역</span>
                  </div>
                  <div class="g-demo-route-row">
                    <span class="g-demo-route-dot g-demo-route-dot-to"></span>
                    <span class="g-demo-route-label">신도림역</span>
                  </div>
                  <label class="g-demo-route-option">
                    <input type="checkbox" checked />
                    <span>임시 셔틀 포함</span>
                  </label>
                  <button type="button" class="g-demo-route-search-btn">경로 검색</button>
                </div>
                <!-- 경로 결과 (step 4) -->
                <div id="g-demo-overlay-route-result" class="g-demo-overlay-block" style="display:none;">
                  <h2 class="g-demo-result-title">경로 결과</h2>
                  <p class="g-demo-result-od">가산디지털단지역 → 신도림역</p>
                  <p class="g-demo-result-meta">지하철 2호선 · 셔틀버스 안내</p>
                  <ul class="g-demo-result-list">
                    <li>도보 3분</li>
                    <li>지하철 2호선 5정거장</li>
                    <li>도보 2분</li>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="g-demo-actions">
          <button type="button" id="g-demo-play-btn" class="g-demo-play-btn" aria-label="재생">play</button>
          <button type="button" id="g-demo-replay-btn" class="g-demo-replay-btn" aria-label="다시 재생" style="display:none;">
            <svg class="g-demo-replay-icon" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 5V1L7 6l5 5V7c3.31 0 6 2.69 6 6s-2.69 6-6 6-6-2.69-6-6H4c0 4.42 3.58 8 8 8s8-3.58 8-8-3.58-8-8-8z"/></svg>
          </button>
        </div>
        <div class="g-demo-overlay-opacity-wrap">
          <label for="g-demo-overlay-opacity" class="g-demo-overlay-opacity-label">오버레이 배경 불투명도</label>
          <input type="range" id="g-demo-overlay-opacity" class="g-demo-overlay-opacity-range" min="0" max="100" value="92" aria-label="오버레이 배경 불투명도" />
          <span id="g-demo-overlay-opacity-value" class="g-demo-overlay-opacity-value">92</span><span class="g-demo-overlay-opacity-unit">%</span>
        </div>
      </div>
    </aside>

    <main class="g-demo-right">
      <header class="g-demo-right-header">
        <h1 class="g-demo-main-title">시나리오 로직</h1>
        <p class="g-demo-flow-subtitle">홈 → 이슈 확인 → 길찾기 → 출발/도착·임시 셔틀 → 경로 결과</p>
      </header>
      <div id="g-demo-logic-steps" class="g-demo-logic-steps">
        <section class="g-demo-step" data-step="0" id="logic-step-0">
          <h2 class="g-demo-step-title">1. 홈 진입 · 이슈 로드</h2>
          <p class="g-demo-step-desc">GILAIME_HOME_ISSUES(SSR) / GET /api/home/issues.php, app_alert_events 발행 이슈</p>
        </section>
        <section class="g-demo-step" data-step="1" id="logic-step-1">
          <h2 class="g-demo-step-title">2. 사용자 이슈 확인</h2>
          <p class="g-demo-step-desc">sheetView, issue_detail / issue_list</p>
        </section>
        <section class="g-demo-step" data-step="2" id="logic-step-2">
          <h2 class="g-demo-step-title">3. 길찾기 시작</h2>
          <p class="g-demo-step-desc">검색 오버레이, 출발/도착 자동완성</p>
        </section>
        <section class="g-demo-step" data-step="3" id="logic-step-3">
          <h2 class="g-demo-step-title">4. 영향 노선 · 임시 셔틀 포함</h2>
          <p class="g-demo-step-desc">include_shuttle, GET /api/route/search.php</p>
        </section>
        <section class="g-demo-step" data-step="4" id="logic-step-4">
          <h2 class="g-demo-step-title">5. 경로 결과 표시</h2>
          <p class="g-demo-step-desc">오버레이 내 결과, 셔틀 안내 문구</p>
        </section>
      </div>
    </main>
  </div>

  <script>
    window.GILAIME_PRESENTATION_BASE = <?= json_encode($base, JSON_UNESCAPED_SLASHES) ?>;
    window.GILAIME_SCREENSHOTS_BASE = <?= json_encode($screenshotsBase, JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="<?= htmlspecialchars($base . '/public/assets/js/presentation_demo.js', ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
