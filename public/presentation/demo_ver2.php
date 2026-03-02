<?php
declare(strict_types=1);
/**
 * Gilime_ver2 — 발표용 자료 (모드별 4페이지)
 * 왼쪽: 디바이스 9:16 UI 시뮬레이션 (영등포역 출발 → 문래역 도착 예시)
 * 오른쪽: 해당 모드·페이지의 로직 설명
 * 예시 경로: 영등포역 → 문래역 (임시 셔틀 포함)
 */
require_once __DIR__ . '/../../app/inc/config/config.php';

$pageTitle = 'Gilime_ver2 | 서비스 로직 발표';
$base = defined('APP_BASE') ? APP_BASE : '';
$screenshotsBase = $base . '/public/presentation/screenshots';
$mapBgUrl = $screenshotsBase . '/00_map_background.png';
/* 지도 배경: 페이지와 같은 presentation 폴더 기준 상대 경로로 로드 (경로 오류 방지) */
$mapBgRelative = 'screenshots/00_map_background.png';
$hasMapBg = file_exists(__DIR__ . '/screenshots/00_map_background.png');
$exampleFrom = '영등포역';
$exampleTo = '문래역';

require_once __DIR__ . '/../../app/inc/design_system_css.php';
$extraHeadHtml = design_system_css_links(true) . "\n";
$extraHeadHtml .= '  <link rel="stylesheet" href="' . htmlspecialchars($base . '/public/assets/css/presentation_demo.css', ENT_QUOTES, 'UTF-8') . '" />' . "\n";
$extraHeadHtml .= '  <link rel="stylesheet" href="' . htmlspecialchars($base . '/public/presentation/demo_ver2.css', ENT_QUOTES, 'UTF-8') . '" />' . "\n";

/** 모드별 4페이지 로직 데이터 (발표용) */
$slides = [
  // 모드 1: 홈
  ['mode' => 1, 'page' => 1, 'title' => '1.1 홈 진입 · 지도 + 상단 UI', 'desc' => '지도 중심 UX. 상단 검색창(정류장/지하철역 검색), 칩(행사·파업·이슈), 현재위치 버튼. 바텀 시트 half로 이슈 미리보기.', 'device' => 'home_top'],
  ['mode' => 1, 'page' => 2, 'title' => '1.2 이슈 데이터 로드', 'desc' => 'SSR 또는 클라이언트에서 GET /api/home/issues.php 호출. app_alert_events 기반 발행 이슈(items[], has_shuttle). GILAIME_HOME_ISSUES API.', 'device' => 'home_issues_load'],
  ['mode' => 1, 'page' => 3, 'title' => '1.3 바텀 시트 half — 저장한 이슈·Top3', 'desc' => '시트 탭: 지금 뜨는 이슈 / 셔틀버스 노선구독. 저장한 이슈 요약, CTA "지금 운행하는 셔틀버스가 궁금하다면?", 지금 이슈 Top3 카드 노출.', 'device' => 'home_sheet_half'],
  ['mode' => 1, 'page' => 4, 'title' => '1.4 사용자 행동 — 길찾기 진입', 'desc' => '검색창 탭 또는 칩 선택 시 검색 오버레이 열림. 출발/도착 입력 준비. 최근검색·셔틀버스 탭 제공.', 'device' => 'home_cta'],
  // 모드 2: 이슈 확인
  ['mode' => 2, 'page' => 1, 'title' => '2.1 시트 full — 이슈 상세 확인', 'desc' => '바텀 시트를 full로 확장. 저장한 이슈(예: 서울 버스파업 D-1, 지하철 172회 증회·셔틀버스 670여대 투입) 상세 노출.', 'device' => 'issue_sheet_full'],
  ['mode' => 2, 'page' => 2, 'title' => '2.2 이슈 Top3 카드·태그', 'desc' => '카드별 제목, 썸네일, 태그(#strike 등). event_type·route_label·thumbnail_url(app_alert_events). 사용자 저장/구독 연동.', 'device' => 'issue_cards'],
  ['mode' => 2, 'page' => 3, 'title' => '2.3 CTA — 셔틀버스 궁금하다면?', 'desc' => 'has_shuttle=true 이슈에 대해 "지금 운행하는 셔틀버스가 궁금하다면?" 배너. 클릭 시 길찾기 오버레이로 전환 또는 셔틀 노선 구독.', 'device' => 'issue_cta'],
  ['mode' => 2, 'page' => 4, 'title' => '2.4 길찾기 시작 결정', 'desc' => '사용자가 검색 아이콘/검색창 탭 → 검색 오버레이 열림. 출발지·도착지 입력 플로우로 전환.', 'device' => 'issue_to_search'],
  // 모드 3: 길찾기 (영등포역 → 문래역 예시)
  ['mode' => 3, 'page' => 1, 'title' => '3.1 검색 오버레이 열림', 'desc' => '오버레이 내 탭: 최근검색 / 셔틀버스. 안내: "출발지·도착지를 입력하거나 길찾기 버튼을 누르세요." 검색창 pill 클릭 시 출발/도착 블록으로 전환.', 'device' => 'search_overlay'],
  ['mode' => 3, 'page' => 2, 'title' => '3.2 출발지 입력 — 영등포역', 'desc' => '출발지 필드에 "영등포역" 입력. route_finder_resolve_stop(PDO, "영등포역") → 정류장 ID·좌표 해석. 자동완성: GET /api/route/suggest_stops?q=영등포 등.', 'device' => 'search_from'],
  ['mode' => 3, 'page' => 3, 'title' => '3.3 도착지 입력 — 문래역 + 임시 셔틀', 'desc' => '도착지 필드 "문래역". 옵션 "임시 셔틀 포함" 체크. include_shuttle=1 시 shuttle_temp_route·shuttle_route(승인) 노선 포함 검색.', 'device' => 'search_to'],
  ['mode' => 3, 'page' => 4, 'title' => '3.4 경로 검색 API 호출', 'desc' => 'POST /api/route/search.php { from: "영등포역", to: "문래역", include_shuttle: true }. 이슈 정책(issue_targets): block 제외, penalty 누적 후 정렬. from_coords, to_coords, routes[], shape 반환.', 'device' => 'search_api'],
  // 모드 4: 경로 결과
  ['mode' => 4, 'page' => 1, 'title' => '4.1 결과 수신 — routes·좌표', 'desc' => '응답: ok, routes[], from_label, to_label, from_coords, to_coords. 각 route: route_type(bus/subway/shuttle_temp/shuttle_approved), est_min, stops_summary, shape(폴리라인).', 'device' => 'result_data'],
  ['mode' => 4, 'page' => 2, 'title' => '4.2 지도 폴리라인 + 출발/도착 마커', 'desc' => 'from_coords, to_coords로 지도 중심·줌 조정. routes[].shape로 폴리라인 그리기. 출발(녹색)·도착(빨강) 마커. 영등포역 → 문래역 경로 시각화.', 'device' => 'result_map'],
  ['mode' => 4, 'page' => 3, 'title' => '4.3 시트 내 경로 요약', 'desc' => '바텀 시트: "경로 결과" — 영등포역 → 문래역. 지하철·셔틀 안내 문구. 세그먼트별 도보·지하철·셔틀 요약(est_min, stops_summary).', 'device' => 'result_sheet'],
  ['mode' => 4, 'page' => 4, 'title' => '4.4 이슈 정책 반영 · 셔틀 안내', 'desc' => 'active 이슈의 issue_targets(route) 적용: block된 노선 제외, penalty 반영 후 정렬. 임시 셔틀 포함 시 "영등포 임시1번", "문래1(임시)" 등 안내 문구 노출.', 'device' => 'result_policy'],
];
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <?= $extraHeadHtml ?>
</head>
<body class="gilaime-app g-presentation-demo g-presentation-ver2">
  <header class="g-demo-header">
    <span class="g-ver2-breadcrumb" id="g-ver2-breadcrumb">Gilime_ver2 · 모드 1 — 1/4</span>
    <span class="g-demo-logo" aria-hidden="true">Gilime</span>
  </header>

  <div class="g-demo-stage">
    <aside class="g-demo-left">
      <div class="g-demo-device-frame">
        <div class="g-demo-device-inner">
          <div class="g-demo-app-shell g-ver2-device-shell"<?= $hasMapBg ? ' style="--map-bg-image: url(\'' . htmlspecialchars($mapBgRelative, ENT_QUOTES, 'UTF-8') . '\'); --g-demo-overlay-bg-image: url(\'' . htmlspecialchars($mapBgRelative, ENT_QUOTES, 'UTF-8') . '\');"' : '' ?>>
            <div id="g-home-map" class="g-demo-map<?= $hasMapBg ? ' has-map-bg' : '' ?>" aria-hidden="false"<?= $hasMapBg ? ' style="--map-bg-image: url(\'' . htmlspecialchars($mapBgRelative, ENT_QUOTES, 'UTF-8') . '\');"' : '' ?>></div>
            <div id="g-ver2-step-image" class="g-demo-step-image-overlay" aria-hidden="true" style="display:none;"></div>

            <!-- 상단: 배너 + 검색창 + 칩 -->
            <div class="g-demo-top">
              <div class="g-demo-searchbar-wrap">
                <span class="g-demo-search-pill" id="g-ver2-search-pill">정류장 또는 지하철역을 검색해주세요!</span>
                <button type="button" class="g-demo-cta-icon" aria-label="검색"><svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= htmlspecialchars($base . '/public/assets/icons/gilaime_nav.svg#icon-search', ENT_QUOTES, 'UTF-8') ?>"></use></svg></button>
                <button type="button" class="g-demo-locate" aria-label="현재 위치"><svg class="g-icon-svg" viewBox="0 0 24 24"><use href="<?= htmlspecialchars($base . '/public/assets/icons/gilaime_nav.svg#icon-locate', ENT_QUOTES, 'UTF-8') ?>"></use></svg></button>
              </div>
              <div class="g-demo-chips">
                <span class="g-demo-chip">행사</span>
                <span class="g-demo-chip">파업</span>
                <span class="g-demo-chip g-demo-chip-active">이슈 9 서울 버스파업 D-1...</span>
              </div>
            </div>

            <!-- 바텀 시트 -->
            <section id="g-ver2-bottom-sheet" class="g-demo-sheet g-demo-sheet-half" aria-label="home bottom sheet">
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
                <div id="g-ver2-sheet-route-result" class="g-demo-sheet-route-result" style="display:none;">
                  <h2 class="g-demo-section-title">경로 결과</h2>
                  <p class="g-demo-result-od"><?= htmlspecialchars($exampleFrom, ENT_QUOTES, 'UTF-8') ?> → <?= htmlspecialchars($exampleTo, ENT_QUOTES, 'UTF-8') ?></p>
                  <p class="g-demo-result-meta">지하철 2호선 · 셔틀버스 안내</p>
                </div>
              </div>
            </section>

            <!-- 검색 오버레이 -->
            <div id="g-ver2-search-overlay" class="g-demo-overlay" aria-hidden="true" role="dialog" aria-label="검색">
              <div class="g-demo-overlay-inner">
                <div class="g-demo-overlay-header">
                  <span class="g-demo-overlay-search-pill" id="g-ver2-overlay-pill">정류장 또는 지하철역을 검색해주세요!</span>
                  <button type="button" id="g-ver2-overlay-close" class="g-demo-overlay-close" aria-label="닫기">닫기</button>
                </div>
                <div id="g-ver2-overlay-search-block" class="g-demo-overlay-block">
                  <div class="g-demo-overlay-tabs">
                    <span class="g-demo-overlay-tab active">최근검색</span>
                    <span class="g-demo-overlay-tab">셔틀버스</span>
                  </div>
                  <p class="g-demo-overlay-hint">출발지·도착지를 입력하거나 길찾기 버튼을 누르세요.</p>
                </div>
                <div id="g-ver2-overlay-route-input" class="g-demo-overlay-block" style="display:none;">
                  <div class="g-demo-route-row">
                    <span class="g-demo-route-dot g-demo-route-dot-from"></span>
                    <span class="g-demo-route-label" id="g-ver2-label-from"><?= htmlspecialchars($exampleFrom, ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                  <div class="g-demo-route-row">
                    <span class="g-demo-route-dot g-demo-route-dot-to"></span>
                    <span class="g-demo-route-label" id="g-ver2-label-to"><?= htmlspecialchars($exampleTo, ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                  <label class="g-demo-route-option">
                    <input type="checkbox" id="g-ver2-include-shuttle" checked />
                    <span>임시 셔틀 포함</span>
                  </label>
                  <button type="button" class="g-demo-route-search-btn">경로 검색</button>
                </div>
                <div id="g-ver2-overlay-route-result" class="g-demo-overlay-block" style="display:none;">
                  <h2 class="g-demo-result-title">경로 결과</h2>
                  <p class="g-demo-result-od"><?= htmlspecialchars($exampleFrom, ENT_QUOTES, 'UTF-8') ?> → <?= htmlspecialchars($exampleTo, ENT_QUOTES, 'UTF-8') ?></p>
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
        <div class="g-demo-actions g-ver2-actions">
          <button type="button" id="g-ver2-prev" class="g-ver2-nav-btn" aria-label="이전">이전</button>
          <span class="g-ver2-slide-indicator" id="g-ver2-slide-indicator">1-1</span>
          <button type="button" id="g-ver2-next" class="g-ver2-nav-btn g-ver2-nav-next" aria-label="다음">다음</button>
        </div>
        <div class="g-ver2-overlay-opacity-wrap">
          <label for="g-ver2-overlay-opacity" class="g-ver2-overlay-opacity-label">오버레이 배경 불투명도</label>
          <input type="range" id="g-ver2-overlay-opacity" class="g-ver2-overlay-opacity-range" min="0" max="100" value="92" aria-label="오버레이 배경 불투명도" />
          <span id="g-ver2-overlay-opacity-value" class="g-ver2-overlay-opacity-value">92</span><span class="g-ver2-overlay-opacity-unit">%</span>
        </div>
      </div>
    </aside>

    <main class="g-demo-right">
      <header class="g-demo-right-header">
        <h1 class="g-demo-main-title" id="g-ver2-slide-title">시나리오 로직</h1>
        <p class="g-demo-flow-subtitle">예시: <?= htmlspecialchars($exampleFrom, ENT_QUOTES, 'UTF-8') ?> 출발 → <?= htmlspecialchars($exampleTo, ENT_QUOTES, 'UTF-8') ?> 도착</p>
      </header>
      <div class="g-demo-logic-steps g-ver2-logic">
        <section class="g-demo-step g-ver2-step-content" id="g-ver2-step-content">
          <h2 class="g-demo-step-title" id="g-ver2-content-title">1.1 홈 진입 · 지도 + 상단 UI</h2>
          <p class="g-demo-step-desc" id="g-ver2-content-desc">지도 중심 UX. 상단 검색창(정류장/지하철역 검색), 칩(행사·파업·이슈), 현재위치 버튼. 바텀 시트 half로 이슈 미리보기.</p>
        </section>
      </div>
      <nav class="g-ver2-mode-nav" aria-label="모드 선택">
        <span class="g-ver2-mode-label">모드</span>
        <button type="button" class="g-ver2-mode-btn active" data-mode="1">1. 홈</button>
        <button type="button" class="g-ver2-mode-btn" data-mode="2">2. 이슈</button>
        <button type="button" class="g-ver2-mode-btn" data-mode="3">3. 길찾기</button>
        <button type="button" class="g-ver2-mode-btn" data-mode="4">4. 경로결과</button>
      </nav>
    </main>
  </div>

  <script>
    window.GILAIME_VER2_SLIDES = <?= json_encode($slides, JSON_UNESCAPED_UNICODE) ?>;
    window.GILAIME_VER2_EXAMPLE = { from: <?= json_encode($exampleFrom, JSON_UNESCAPED_UNICODE) ?>, to: <?= json_encode($exampleTo, JSON_UNESCAPED_UNICODE) ?> };
    window.GILAIME_PRESENTATION_BASE = <?= json_encode($base, JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="<?= htmlspecialchars($base . '/public/presentation/demo_ver2.js', ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
