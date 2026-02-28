(function () {
  'use strict';

  window.__G1_HOME_MAP_JS_LOADED = true;
  const urlParams = new URLSearchParams(window.location.search);
  const isDebug = urlParams.get('debug') === '1';
  if (window.__G1_HOME_MAP_INIT_DONE) return;
  window.__G1_HOME_MAP_INIT_DONE = true;

  const apiBase = (typeof window.GILAIME_API_BASE !== 'undefined') ? window.GILAIME_API_BASE : '';
  const ROUTE_OVERLAY_DRAFT_KEY = 'gilime_route_overlay_draft';

  /** 길찾기 오버레이 URL 동기화 — 새로고침 시 같은 화면 유지 */
  function syncRouteOverlayUrl(open) {
    try {
      var u = new URL(window.location.href);
      if (open) u.searchParams.set('overlay', 'route');
      else u.searchParams.delete('overlay');
      history.replaceState(null, '', u.toString());
    } catch (e) {}
  }
  function saveRouteOverlayDraft() {
    try {
      var fromEl = document.getElementById('g-route-from');
      var toEl = document.getElementById('g-route-to');
      var shuttleEl = document.getElementById('g-route-include-shuttle');
      var from = (fromEl && fromEl.value) ? fromEl.value.trim() : '';
      var to = (toEl && toEl.value) ? toEl.value.trim() : '';
      var shuttle = shuttleEl ? !!shuttleEl.checked : false;
      sessionStorage.setItem(ROUTE_OVERLAY_DRAFT_KEY, JSON.stringify({ from: from, to: to, shuttle: shuttle }));
    } catch (e) {}
  }
  function restoreRouteOverlayDraft() {
    try {
      var raw = sessionStorage.getItem(ROUTE_OVERLAY_DRAFT_KEY);
      return raw ? JSON.parse(raw) : { from: '', to: '', shuttle: false };
    } catch (e) { return { from: '', to: '', shuttle: false }; }
  }

  /** 바텀시트 상태 URL 동기화 — 새로고침 시 같은 시트/탭 유지 */
  const SHEET_STATE_KEY = 'gilime_sheet_state';
  function syncSheetStateToUrl() {
    try {
      var u = new URL(window.location.href);
      var view = UI.sheetView || 'home_tabs';
      var sheet = UI.sheet || 'half';
      var tab = UI.tab || 'issue';
      if (view !== 'home_tabs' || sheet !== 'half' || tab !== 'issue') {
        u.searchParams.set('view', view);
        u.searchParams.set('sheet', sheet);
        if (view === 'home_tabs') u.searchParams.set('tab', tab);
        if (view === 'issue_detail' && UI.issueSelected) u.searchParams.set('issue', String(UI.issueSelected));
        if (view === 'saved' && (UI.savedTab || 'places') !== 'places') u.searchParams.set('saved_tab', UI.savedTab || 'places');
      } else {
        u.searchParams.delete('view');
        u.searchParams.delete('sheet');
        u.searchParams.delete('tab');
        u.searchParams.delete('issue');
        u.searchParams.delete('saved_tab');
      }
      history.replaceState(null, '', u.toString());
    } catch (e) {}
  }
  function saveSheetStateToStorage() {
    try {
      var payload = {
        sheet: UI.sheet,
        sheetView: UI.sheetView,
        tab: UI.tab,
        savedTab: UI.savedTab,
        issueSelected: UI.issueSelected,
        lastRouteFromTo: UI.lastRouteFromTo,
        routeResults: UI.routeResults,
        selectedPlace: UI.selectedPlace,
        selectedRoute: UI.selectedRoute
      };
      sessionStorage.setItem(SHEET_STATE_KEY, JSON.stringify(payload));
    } catch (e) {}
  }
  function restoreSheetStateFromStorage() {
    try {
      var raw = sessionStorage.getItem(SHEET_STATE_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch (e) { return null; }
  }

  function api(path) {
    var base = (apiBase || '').replace(/\/$/, '');
    if (base && path.indexOf('/api/') === 0 && base.indexOf('/public') === -1) base = base + '/public';
    return (base || '') + path;
  }

  /** fetch 시점의 base 사용 — 서버에서 내려준 URL 우선, 없으면 경로 추론 (user/home.php 등에서도 동작) */
  function apiIssuesUrl() {
    if (typeof window.GILAIME_HOME_ISSUES_API !== 'undefined' && window.GILAIME_HOME_ISSUES_API) {
      return String(window.GILAIME_HOME_ISSUES_API).replace(/\/$/, '');
    }
    var base = (typeof window.GILAIME_API_BASE !== 'undefined' ? window.GILAIME_API_BASE : apiBase || '').toString().replace(/\/$/, '');
    if (!base && typeof window.location !== 'undefined' && window.location.pathname) {
      var path = window.location.pathname;
      var m = path.match(/^(.*?)\/public\//);
      if (m) {
        base = m[1];
      } else {
        var segs = path.split('/').filter(Boolean);
        if (segs.length > 0) base = '/' + segs[0];
      }
    }
    if (base && base.indexOf('/public') === -1) base = base + '/public';
    return (base || '') + '/api/home/issues.php';
  }

  let map = null;
  let detentsApi = null;
  let stateUpdateFromDetents = false; /* true면 setUiState 내부에서 detentsApi.applyState 호출 생략 (드래그→onStateChange 루프 방지) */
  let selectedPlaceMarker = null;
  let lastSelectedPlace = null;

  /** 선택 장소 마커용 커스텀 아이콘 — gilaime_nav.svg 핀 (그림자·그린라이트는 .g-gilime-pin CSS) */
  var gilimePinIcon = L.icon({
    iconUrl: ((typeof window.GILAIME_API_BASE !== 'undefined' ? window.GILAIME_API_BASE : apiBase) || '').toString().replace(/\/$/, '') + '/public/assets/icons/gilaime_nav.svg',
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [0, -41],
    className: 'leaflet-marker-icon leaflet-zoom-animated leaflet-interactive g-gilime-pin'
  });

  // --- Headless UI State Engine (SoT14: setUiState is the ONLY entry for UI state) ---
  // Sheet View Router: home_tabs | place | route | issue_detail | route_detail | saved | journey
  const SHEET_VIEWS = ['home_tabs', 'place', 'route', 'route_detail', 'issue_detail', 'issue_list', 'saved', 'journey'];

  /** UI Naming Lock: sheet states collapsed|half|full, CTA TriggerBar hides when sheet full */
  const UI = {
    overlay: 'closed',
    sheet: 'half',
    sheetState: 'half',
    sheetView: 'home_tabs',
    tab: 'issue',
    ctaTrigger: true,
    route_mode: false,
    issueSelected: null,
    routeDraft: { from: '', to: '', modeFlags: { shuttle: false } },
    routeResults: [],
    issuesCache: [],
    bannersCache: [],
    myRoutesCache: [],
    search: { open: false, query: '' },
    selectedPlace: null,
    selectedRoute: null,
    sheetPayload: null,
    overlayMode: 'search',
    lastRouteFromTo: { from: '', to: '' },
    routeFromCoords: null,
    routeToCoords: null,
    chipMode: 'all'  /* all | event | strike: 이슈 필터 (행사/파업 칩) */,
    savedTab: 'places'  /* places | routes | subscriptions: saved 시트 내 탭 */
  };

  /** enforceInvariants: place/route_detail require selectedPlace/selectedRoute; else fallback to home_tabs. */
  function enforceInvariants() {
    if (UI.sheetView === 'place' && !UI.selectedPlace) {
      UI.sheetView = 'home_tabs';
      UI.sheetPayload = null;
    }
    if (UI.sheetView === 'route_detail' && !UI.selectedRoute) {
      UI.sheetView = 'home_tabs';
      UI.sheetPayload = null;
    }
  }

  /** Full UI: render drives real Place/Route/Saved/Route_detail via renderSheetView. State remains single source (setUiState only). */
  function render() {
    var container = document.getElementById('g-sheet-view');
    if (!container) return;
    var blocks = container.querySelectorAll('.g-sheet-view-block');
    if (blocks.length) {
      renderSheetView(UI.sheetView, UI.sheetPayload);
    } else {
      var json = JSON.stringify(UI, null, 2);
      container.innerHTML =
        '<div class="g-sheet-view-headless">' +
        '<p><strong>sheetView:</strong> ' + escapeHtml(UI.sheetView) + ' &nbsp; <strong>sheetState:</strong> ' + escapeHtml(UI.sheetState || UI.sheet) + '</p>' +
        '<pre class="g-sheet-view-json">' + escapeHtml(json) + '</pre>' +
        '</div>';
    }
    if (isDebug) console.log('[G1-DEBUG] UI', UI);
  }

  /** setSheetView MUST go through setUiState only; no direct mutation. */
  function setSheetView(nextView, payload) {
    var next = {
      sheetView: nextView,
      sheetPayload: payload || null
    };
    if (payload) {
      if (payload.place !== undefined) next.selectedPlace = payload.place;
      if (payload.route !== undefined) next.selectedRoute = payload.route;
      if (payload.routeResults !== undefined) next.routeResults = payload.routeResults || [];
    }
    setUiState(next);
    if (detentsApi && typeof detentsApi.applyState === 'function') {
      if (nextView === 'issue_detail' || nextView === 'issue_list') detentsApi.applyState('full');
      else if (nextView === 'place' || nextView === 'route' || nextView === 'route_detail') detentsApi.applyState('half');
    }
  }

  function renderSheetView(view, payload) {
    var container = document.getElementById('g-sheet-view');
    if (!container) return;
    var blocks = container.querySelectorAll('.g-sheet-view-block');
    blocks.forEach(function (block) {
      var v = block.getAttribute('data-sheet-view');
      var show = v === view;
      block.style.display = show ? 'block' : 'none';
      block.setAttribute('aria-hidden', String(!show));
    });
    if (view === 'place') renderPlaceView(UI.selectedPlace);
    else if (view === 'route') renderRouteView(payload);
    else if (view === 'route_detail') renderRouteDetailView(UI.selectedRoute);
    else if (view === 'issue_detail') renderIssueDetailView();
    else if (view === 'issue_list') renderIssueListView(payload);
    else if (view === 'saved') renderSavedView();
    else if (view === 'journey') renderJourneyView(payload);
  }

  function renderIssueDetailView() {
    var container = document.getElementById('g-sheet-issue-detail-content');
    if (!container) return;
    var id = UI.issueSelected;
    var issues = UI.issuesCache || [];
    var issue = issues.filter(function (it) { return String(it.id) === String(id); })[0];
    var userBase = (typeof window.GILAIME_USER_BASE !== 'undefined' ? window.GILAIME_USER_BASE : '') || '/user';
    if (!issue) {
      var issuePageUrl = userBase + '/home.php?sheet=issue_detail&id=' + encodeURIComponent(String(id || ''));
      container.innerHTML =
        '<div class="g-sheet-issue-detail g-sheet-issue-detail-empty">' +
        '<p class="g-sheet-issue-empty">이슈를 찾을 수 없습니다. 목록에 없거나 아직 불러오지 않았습니다.</p>' +
        '<a href="' + escapeHtml(issuePageUrl) + '" class="g-btn-primary g-sheet-issue-detail-cta">이슈 페이지에서 보기</a>' +
        '</div>';
      return;
    }
    var title = (issue.title || '').trim();
    var body = (issue.body || '').trim();
    var thumb = issue.thumbnail_url || issue.thumb_url || issue.image_url || '';
    var publishedAt = (issue.published_at || '').toString().trim();
    var routeLabel = (issue.route_label || '').toString().trim();
    var eventType = (issue.event_type || issue.scope_label || '').toString();
    if (eventType && eventType.indexOf('#') !== 0) eventType = '#' + eventType;
    if (!eventType) eventType = '#이슈';
    var routeFinderUrl = userBase + '/route_finder.php?issue_id=' + encodeURIComponent(String(issue.id));
    var issuesListUrl = userBase + '/home.php?sheet=issue_list';
    var html =
      '<div class="g-sheet-issue-detail">' +
      '<div class="g-sheet-issue-detail-thumb">' +
      (thumb ? '<img src="' + escapeHtml(thumb) + '" alt="" class="g-sheet-issue-detail-img" />' : '<span class="g-sheet-issue-detail-placeholder">' + escapeHtml(title.substring(0, 20)) + '</span>') +
      '<span class="g-sheet-issue-detail-tag">' + escapeHtml(eventType) + '</span>' +
      '</div>' +
      '<h2 class="g-sheet-issue-detail-title">' + escapeHtml(title) + '</h2>' +
      (publishedAt ? '<p class="g-sheet-issue-detail-meta">' + escapeHtml(publishedAt) + ' 발행</p>' : '') +
      (body ? '<div class="g-sheet-issue-detail-body">' + escapeHtml(body).replace(/\n/g, '<br>') + '</div>' : '') +
      (routeLabel ? '<p class="g-sheet-issue-detail-routes">영향 노선: ' + escapeHtml(routeLabel) + '</p>' : '') +
      // 이슈 기반 임시셔틀 노선 목록(2차 기능). 초기에는 로딩 상태로 두고, 아래에서 API 호출 후 채운다.
      '<div id="g-sheet-issue-detail-shuttles" class="g-sheet-issue-detail-shuttles" aria-live="polite"></div>' +
      '<div class="g-sheet-issue-detail-actions">' +
      '<a href="' + escapeHtml(routeFinderUrl) + '" class="g-btn-primary g-sheet-issue-detail-cta">이슈 기반 길찾기</a>' +
      '<a href="' + escapeHtml(issuesListUrl) + '" class="g-btn-outline g-sheet-issue-detail-link">전체 이슈 보기</a>' +
      '</div>' +
      '</div>';
    container.innerHTML = html;

    // 2차: 이슈에 연결된 임시셔틀 노선 목록 로드
    try {
      var shuttlesEl = document.getElementById('g-sheet-issue-detail-shuttles');
      if (!shuttlesEl) return;
      var apiBase = (typeof window.GILAIME_API_BASE !== 'undefined' ? window.GILAIME_API_BASE : '') || '';
      var url = apiBase + '/public/api/home/issue_shuttle_routes.php?alert_event_id=' + encodeURIComponent(String(issue.id));
      shuttlesEl.innerHTML = '<p class="g-sheet-issue-shuttle-loading">이 이슈로 인한 임시셔틀 노선 정보를 불러오는 중…</p>';
      fetch(url, { credentials: 'same-origin' })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (!json || json.ok !== true || !Array.isArray(json.items) || json.items.length === 0) {
            shuttlesEl.innerHTML = '';
            return;
          }
          var items = json.items;
          var htmlParts = [];
          htmlParts.push('<div class="g-sheet-issue-shuttle-block">');
          htmlParts.push('<h3 class="g-sheet-issue-shuttle-title">이 이슈로 인한 임시셔틀 노선</h3>');
          htmlParts.push('<ul class="g-sheet-issue-shuttle-list">');
          items.forEach(function (it) {
            var label = (it.route_label || '').toString().trim();
            var district = (it.district_name || '').toString().trim();
            var timeStr = '';
            if (it.first_bus_time || it.last_bus_time) {
              timeStr = (it.first_bus_time || '') + (it.first_bus_time && it.last_bus_time ? ' ~ ' : '') + (it.last_bus_time || '');
            }
            var headway = (it.headway_min || '').toString().trim();
            var metaBits = [];
            if (district) metaBits.push(district);
            if (timeStr) metaBits.push(timeStr);
            if (headway) metaBits.push('배차 ' + headway);
            var metaText = metaBits.join(' · ');
            var journeyUrl = (it.journey_url || '').toString();
            htmlParts.push('<li class="g-sheet-issue-shuttle-item">');
            htmlParts.push('<div class="g-sheet-issue-shuttle-main">');
            htmlParts.push('<strong class="g-sheet-issue-shuttle-label">' + escapeHtml(label || '임시 셔틀 노선') + '</strong>');
            if (metaText) {
              htmlParts.push('<p class="g-sheet-issue-shuttle-meta">' + escapeHtml(metaText) + '</p>');
            }
            htmlParts.push('</div>');
            if (journeyUrl) {
              htmlParts.push('<div class="g-sheet-issue-shuttle-actions">');
              htmlParts.push('<a href="' + escapeHtml(journeyUrl) + '" class="g-btn-outline g-sheet-issue-shuttle-link">경로 안내</a>');
              htmlParts.push('</div>');
            }
            htmlParts.push('</li>');
          });
          htmlParts.push('</ul>');
          htmlParts.push('</div>');
          shuttlesEl.innerHTML = htmlParts.join('');
        })
        .catch(function () {
          shuttlesEl.innerHTML = '';
        });
    } catch (err) {
      // fail-closed: 셔틀 블록은 조용히 숨김
    }
  }

  /** 전체 이슈 단일 리스트 (바텀시트 full · 필터 칩 + 리스트) */
  function renderIssueListView(payload) {
    var container = document.getElementById('g-sheet-issue-list-content');
    var filterWrap = document.getElementById('g-sheet-issue-list-filters');
    if (!container) return;
    var filterMode = (payload && payload.filter) ? payload.filter : (UI.issueListFilter || 'all');
    UI.issueListFilter = filterMode;
    var issues = (UI.issuesCache || []).filter(function (it) {
      var et = (it.event_type || it.scope_label || '').toString().toLowerCase();
      if (filterMode === 'event') return et.indexOf('event') !== -1 || et.indexOf('행사') !== -1;
      if (filterMode === 'strike') return et.indexOf('strike') !== -1 || et.indexOf('파업') !== -1;
      return true;
    });
    if (filterWrap) {
      filterWrap.querySelectorAll('.g-chip-btn[data-issue-list-filter]').forEach(function (btn) {
        var m = btn.getAttribute('data-issue-list-filter');
        btn.classList.toggle('active', m === filterMode);
        btn.setAttribute('aria-pressed', m === filterMode ? 'true' : 'false');
      });
    }
    var userBase = (typeof window.GILAIME_USER_BASE !== 'undefined' ? window.GILAIME_USER_BASE : '') || '/user';
    if (issues.length === 0) {
      container.innerHTML = '<p class="g-sheet-issue-list-empty">해당 필터에 이슈가 없습니다.</p>';
      return;
    }
    container.innerHTML = '<ul class="g-sheet-issue-list-ul">' + issues.map(function (it) {
      var title = (it.title || '').trim();
      var ref = (it.published_at || it.created_at || '').toString();
      var tag = (it.event_type || it.scope_label || '').toString().trim();
      if (tag && tag.indexOf('#') !== 0) tag = '#' + tag;
      if (!tag) tag = '#이슈';
      return '<li class="g-sheet-issue-list-item">' +
        '<div class="g-sheet-issue-list-item-head">' +
        '<strong class="g-sheet-issue-list-item-title">' + escapeHtml(title) + '</strong>' +
        '<span class="g-sheet-issue-list-item-tag">' + escapeHtml(tag) + '</span>' +
        '</div>' +
        (ref ? '<p class="g-sheet-issue-list-item-meta">' + escapeHtml(ref) + '</p>' : '') +
        '<div class="g-sheet-issue-list-item-actions">' +
        '<button type="button" class="g-btn-outline g-sheet-issue-list-item-btn" data-issue-id="' + escapeHtml(String(it.id)) + '" data-action="view">이슈 보기</button>' +
        '<a href="' + escapeHtml(userBase + '/route_finder.php?issue_id=' + encodeURIComponent(String(it.id))) + '" class="g-btn-primary g-sheet-issue-list-item-btn">이슈 기반 길찾기</a>' +
        '</div>' +
        '</li>';
    }).join('') + '</ul>';
    container.querySelectorAll('.g-sheet-issue-list-item-btn[data-action="view"]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        var id = btn.getAttribute('data-issue-id');
        if (id) setSheetView('issue_detail', { issueSelected: id });
        setUiState({ sheet: 'full', sheet_state: 'full', issueSelected: id });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('full');
      });
    });
  }

  function renderPlaceView(place) {
    var card = document.getElementById('g-sheet-place-card');
    if (!card) return;
    if (!place) {
      card.innerHTML = '<p class="g-sheet-place-empty">장소 정보가 없습니다.</p>';
      return;
    }
    var name = (place.name || place.displayLabel || '').toString();
    var meta = place.meta || '';
    var isFav = isPlaceFav(place);
    card.innerHTML =
      '<div class="g-sheet-place-header">' +
      '<h2 class="g-sheet-place-title">' + escapeHtml(name) + '</h2>' +
      (meta ? '<p class="g-sheet-place-meta">' + escapeHtml(meta) + '</p>' : '') +
      '<button type="button" class="g-sheet-place-fav" id="g-place-fav-btn" aria-label="즐겨찾기" aria-pressed="' + (isFav ? 'true' : 'false') + '"><svg class="g-icon-svg" viewBox="0 0 24 24"><use href="' + (window.GILAIME_API_BASE || '') + '/public/assets/icons/gilaime_nav.svg#icon-star"></use></svg></button>' +
      '</div>' +
      '<div class="g-sheet-place-actions">' +
      '<button type="button" class="g-sheet-place-depart g-btn-outline" id="g-place-depart-btn">출발</button>' +
      '<button type="button" class="g-sheet-place-arrive g-btn-primary" id="g-place-arrive-btn">도착</button>' +
      '</div>';
    var favBtn = document.getElementById('g-place-fav-btn');
    if (favBtn) favBtn.addEventListener('click', function () {
      togglePlaceFav(place);
      favBtn.setAttribute('aria-pressed', isPlaceFav(place) ? 'true' : 'false');
      favBtn.classList.toggle('is-active', isPlaceFav(place));
    });
    if (document.getElementById('g-place-depart-btn')) {
      document.getElementById('g-place-depart-btn').addEventListener('click', function () { openOverlayForRouteInput(name, '', true); });
    }
    if (document.getElementById('g-place-arrive-btn')) {
      document.getElementById('g-place-arrive-btn').addEventListener('click', function () { openOverlayForRouteInput('', name, false); });
    }
  }

  function renderRouteView(payload) {
    var content = document.getElementById('g-sheet-route-content');
    if (!content) return;
    var skipSearch = payload && payload.skipSearch;
    var fromLabel = (payload && payload.fromLabel) || (window.GILAIME_HOME_MAP && window.GILAIME_HOME_MAP.label) || '금천구 가산동';
    var toPlace = UI.selectedPlace || (payload && payload.toPlace);
    var toLabel = (payload && payload.toLabel) || (toPlace ? (toPlace.name || toPlace.displayLabel || (toPlace.stop_name ? toPlace.stop_name + ' · ' + (toPlace.stop_id || '') : '')) : '');
    var hasShuttleIssue = (UI.issuesCache || []).some(function (it) { return it.has_shuttle; });
    var shuttleBannerHtml = hasShuttleIssue ? '<div id="g-sheet-route-shuttle-banner" class="g-sheet-route-shuttle-banner" aria-live="polite"></div>' : '';
    content.innerHTML =
      '<div class="g-sheet-route-naver-summary">' +
      '<p class="g-sheet-route-summary">' + escapeHtml(fromLabel) + ' → ' + escapeHtml(toLabel) + '</p>' +
      '</div>' +
      shuttleBannerHtml +
      '<div id="g-sheet-route-list" class="g-sheet-route-list g-sheet-route-naver-list" aria-live="polite"><p class="g-sheet-route-loading">경로 검색 중...</p></div>';
    if (!skipSearch && toPlace && toLabel) {
      var fromVal = fromLabel;
      var toVal = toPlace.displayLabel || (toPlace.stop_name ? toPlace.stop_name + ' · ' + (toPlace.stop_id || '') : toLabel);
      submitRouteSearch(fromVal, toVal, false);
    } else if (skipSearch && UI.routeResults && UI.routeResults.length > 0) {
      renderSheetRouteList(UI.routeResults);
    }
  }

  function renderRouteDetailView(route) {
    var content = document.getElementById('g-sheet-route-detail-content');
    if (!content) return;
    if (!route) {
      content.innerHTML = '<p class="g-sheet-route-empty">경로 정보가 없습니다.</p>';
      return;
    }
    if (map && route) {
      try {
        drawRouteOnMap(UI.routeFromCoords, UI.routeToCoords, route);
      } catch (e) {}
    }
    var label = (route.route_name || route.route_label || '경로') + (route.route_type === 'shuttle_temp' ? ' (셔틀 포함)' : '');
    var mins = route.est_min != null ? route.est_min : '—';
    var fromName = route.from_name || (UI.lastRouteFromTo && UI.lastRouteFromTo.from) || '출발';
    var toName = route.to_name || (UI.lastRouteFromTo && UI.lastRouteFromTo.to) || '도착';
    var shuttleSegmentBlock = route.route_type === 'shuttle_temp'
      ? '<div class="g-route-shuttle-segment-notice g-route-shuttle-segment-notice-detail">' +
        '<span class="g-route-shuttle-segment-icon" aria-hidden="true"></span> 이슈로 인해 셔틀버스 사용 구간' +
        '</div>' +
        '<div class="g-route-shuttle-available-msg g-route-shuttle-available-msg-detail">' +
        '<span class="g-route-shuttle-available-icon" aria-hidden="true"></span><span class="g-route-shuttle-available-text">임시셔틀버스 이용가능 노선/경구간입니다.</span>' +
        '</div>'
      : '';
    var arrivalText = mins !== '—' ? escapeHtml(String(mins)) + '분 도착' : '도착';
    content.innerHTML =
      '<div class="g-sheet-route-detail-top">' +
      '<button type="button" class="g-sheet-back g-sheet-back-circle" data-back-to="route" aria-label="경로 목록으로">' +
      '<span class="g-sheet-back-arrow-icon" aria-hidden="true">&lt;</span></button>' +
      '<span class="g-sheet-route-detail-summary">' + arrivalText + '</span>' +
      '</div>' +
      '<div class="g-sheet-route-detail-naver">' +
      shuttleSegmentBlock +
      '<div class="g-route-naver-header">' +
      '<span class="g-route-naver-label">최적</span>' +
      '<span class="g-route-naver-time">' + escapeHtml(String(mins)) + '<span class="g-route-naver-time-unit">분</span></span>' +
      '<span class="g-route-naver-pin" aria-hidden="true"></span>' +
      '</div>' +
      '<div class="g-route-naver-meta">요금 정보</div>' +
      '<div class="g-route-naver-segment-bar">' +
      '<span class="g-route-naver-segment g-route-naver-segment-transit">' + escapeHtml(String(mins)) + '분</span>' +
      '</div>' +
      '<div class="g-route-naver-steps-detail">' +
      '<div class="g-route-step-row g-route-step-depart">' +
      '<span class="g-route-step-icon g-route-step-icon-depart" aria-hidden="true"></span>' +
      '<div class="g-route-step-body"><span class="g-route-step-title">출발</span><p class="g-route-step-address">' + escapeHtml(fromName) + '</p><span class="g-route-step-sub">도보 · ' + escapeHtml(String(mins)) + '분</span></div>' +
      '</div>' +
      '<div class="g-route-step-connector" aria-hidden="true"></div>' +
      '<div class="g-route-step-row g-route-step-arrive">' +
      '<span class="g-route-step-icon g-route-step-icon-arrive" aria-hidden="true"></span>' +
      '<div class="g-route-step-body"><span class="g-route-step-title">도착</span><p class="g-route-step-address">' + escapeHtml(toName) + '</p></div>' +
      '</div>' +
      '</div>' +
      '<div class="g-route-naver-action-bar">' +
      '<div class="g-route-naver-action-summary"><strong>' + escapeHtml(String(mins)) + '분</strong> 도착</div>' +
      '<div class="g-route-naver-action-btns">' +
      '<button type="button" class="g-route-naver-btn g-route-naver-btn-secondary" data-action="route-preview">미리보기</button>' +
      '<button type="button" class="g-route-naver-btn g-route-guide-start-btn" data-action="route-guide">' +
      '<span class="g-route-guide-icon" style="color:#66d400;display:inline-flex;align-items:center;">' +
      '<svg class="g-icon-svg g-icon-bus" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" style="flex-shrink:0;stroke:currentColor;fill:none;stroke-width:1.9;">' +
      '<rect x="4" y="5" width="16" height="14" rx="2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M4 11h16" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M8 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M16 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M6 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M18 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '</svg></span>바로 안내시작</button>' +
      '</div>' +
      '</div>' +
      '</div>';
    var backBtn = content.querySelector('[data-back-to="route"]');
    if (backBtn) {
      backBtn.addEventListener('click', function () {
        setSheetView('route');
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
      });
    }
    var previewBtn = content.querySelector('[data-action="route-preview"]');
    var guideBtn = content.querySelector('[data-action="route-guide"]');
    if (previewBtn) {
      previewBtn.addEventListener('click', function () {
        drawRouteOnMap(UI.routeFromCoords, UI.routeToCoords, route);
        setUiState({ sheet: 'collapsed' });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('collapsed');
      });
    }
    if (guideBtn) {
      guideBtn.addEventListener('click', function () {
        drawRouteOnMap(UI.routeFromCoords, UI.routeToCoords, route);
        setUiState({ overlay_open: false });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
      });
    }
  }

  var RECENT_SEARCHES_KEY = 'gilime_recent_searches';
  var PLACE_FAVS_KEY = 'gilime_place_favs';

  function getRecentSearches() {
    try {
      var raw = localStorage.getItem(RECENT_SEARCHES_KEY);
      return raw ? JSON.parse(raw) : [];
    } catch (e) { return []; }
  }
  function addToRecentSearch(label) {
    if (!label || !label.trim()) return;
    var list = getRecentSearches();
    list = list.filter(function (s) { return s !== label; });
    list.unshift(label);
    if (list.length > 10) list.length = 10;
    try { localStorage.setItem(RECENT_SEARCHES_KEY, JSON.stringify(list)); } catch (e) {}
  }
  function getPlaceFavs() {
    try {
      var raw = localStorage.getItem(PLACE_FAVS_KEY);
      return raw ? JSON.parse(raw) : [];
    } catch (e) { return []; }
  }
  function isPlaceFav(place) {
    var label = (place.displayLabel || place.name || '').toString();
    return getPlaceFavs().some(function (p) { return (p.displayLabel || p.name) === label; });
  }
  function togglePlaceFav(place) {
    var list = getPlaceFavs();
    var label = (place.displayLabel || place.name || '').toString();
    var idx = list.findIndex(function (p) { return (p.displayLabel || p.name) === label; });
    if (idx >= 0) list.splice(idx, 1);
    else list.unshift({ displayLabel: label, name: place.name, lat: place.lat, lng: place.lng, stop_id: place.stop_id });
    if (list.length > 20) list.length = 20;
    try { localStorage.setItem(PLACE_FAVS_KEY, JSON.stringify(list)); } catch (e) {}
  }

  /** 최근검색어 클릭 또는 검색 입력 후 엔터: 검색 실행 후 첫 결과로 Place View 전환 */
  function goToPlaceFromSearchQuery(query) {
    var q = (query || '').toString().trim();
    if (!q) return;
    var searchInput = document.getElementById('g-search-input');
    if (searchInput) searchInput.value = q;
    var apiQ = q.indexOf(' · ') >= 0 ? q.split(' · ')[0].trim() || q : q;
    var url = api('/api/route/suggest_stops.php');
    if (!url) return;
    fetch(url + '?q=' + encodeURIComponent(apiQ))
      .then(function (r) { return r.json(); })
      .then(function (json) {
        var items = json.items || [];
        if (items.length === 0) return;
        var first = items[0];
        var lat = first.lat;
        var lng = first.lng;
        var label = first.display_label || first.stop_name || '';
        if (lat == null || lng == null) return;
        addToRecentSearch(label);
        setUiState({ overlay_open: false, sheet: 'half' });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
        var place = { name: label, displayLabel: label, lat: lat, lng: lng, stop_id: first.stop_id, stop_name: first.stop_name };
        applySelectedPlaceToMap(lat, lng);
        setSheetView('place', { place: place });
      })
      .catch(function () {});
  }

  /** 출발/도착 입력 시 오버레이의 "경로 검색" 버튼 표시 여부 갱신 */
  function updateRouteGuideStartOverlayVisibility() {
    var wrap = document.getElementById('g-route-guide-start-wrap');
    var fromEl = document.getElementById('g-route-from');
    var toEl = document.getElementById('g-route-to');
    if (!wrap || !fromEl || !toEl) return;
    var fromVal = (fromEl.value || '').trim();
    var toVal = (toEl.value || '').trim();
    wrap.style.display = (fromVal && toVal) ? 'block' : 'none';
  }

  /** 오버레이 내 경로 결과 영역에 로딩 표시 (클릭 직후 피드백) */
  function showOverlayRouteResultLoading(fromLabel, toLabel) {
    var card = document.getElementById('g-overlay-route-result');
    var summaryEl = document.getElementById('g-overlay-route-result-summary');
    var tabsEl = document.getElementById('g-overlay-route-result-tabs');
    var listEl = document.getElementById('g-overlay-route-result-list');
    if (!card || !summaryEl || !listEl) return;
    summaryEl.textContent = (fromLabel || '') + ' → ' + (toLabel || '');
    tabsEl.innerHTML = '';
    listEl.innerHTML = '<li class="g-route-empty text-muted-g small">경로 검색 중...</li>';
    card.style.display = 'block';
    setTimeout(function () {
      card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }, 100);
  }

  /** 오버레이 뷰 전환: onlyResult true면 최근검색만 숨기고 상단(입력) 고정·하단(경로 결과) 표시, false면 최근검색 보이기 */
  function setOverlayRouteResultOnlyView(onlyResult) {
    var wrap = document.getElementById('g-route-input-mode-wrap');
    if (!wrap) return;
    var naverBlock = document.getElementById('g-overlay-naver-block');
    if (naverBlock) naverBlock.style.display = onlyResult ? 'none' : '';
    var resultCard = document.getElementById('g-overlay-route-result');
    if (resultCard) resultCard.style.display = onlyResult ? 'block' : 'none';
  }

  /** 기후동행 스타일: 임시셔틀버스 이용가능 안내 메시지 (오버레이/경로 상세 공통) — 아이콘은 SVG 버스(공통 규칙) */
  function renderShuttleAvailableBanner(container, isHint) {
    if (!container) return;
    var msg = isHint
      ? '임시셔틀버스 이용가능 노선/경구간이 있을 수 있습니다. \'임시 셔틀 포함\' 후 다시 검색해 보세요.'
      : '임시셔틀버스 이용가능 노선/경구간입니다.';
    var busIconSvg = '<svg class="g-icon-svg" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect x="4" y="5" width="16" height="14" rx="2" stroke="currentColor" stroke-width="1.9" fill="none"/><path d="M4 11h16" stroke="currentColor" stroke-width="1.9"/><path d="M8 15h.01" stroke="currentColor" stroke-width="1.9"/><path d="M16 15h.01" stroke="currentColor" stroke-width="1.9"/><path d="M6 19v2" stroke="currentColor" stroke-width="1.9"/><path d="M18 19v2" stroke="currentColor" stroke-width="1.9"/></svg>';
    container.innerHTML = '<span class="g-route-shuttle-available-icon" aria-hidden="true">' + busIconSvg + '</span><span class="g-route-shuttle-available-text">' + escapeHtml(msg) + '</span>';
    container.style.display = 'flex';
  }

  /** 오버레이 경로 결과 배너 내 GO 아이콘 클릭: 임시 셔틀 포함 체크 후 재검색 */
  function bindShuttleBannerIconClick(bannerEl) {
    if (!bannerEl || bannerEl.style.display === 'none') return;
    var shuttleIcon = bannerEl.querySelector('.g-route-shuttle-available-icon');
    if (!shuttleIcon) return;
    shuttleIcon.setAttribute('role', 'button');
    shuttleIcon.setAttribute('tabindex', '0');
    shuttleIcon.setAttribute('aria-label', '임시 셔틀 포함 후 다시 검색');
    shuttleIcon.addEventListener('click', function () {
      var cb = document.getElementById('g-route-include-shuttle');
      if (cb) cb.checked = true;
      var from = (UI.lastRouteFromTo && UI.lastRouteFromTo.from) || '';
      var to = (UI.lastRouteFromTo && UI.lastRouteFromTo.to) || '';
      var fromEl = document.getElementById('g-route-from');
      var toEl = document.getElementById('g-route-to');
      if ((!from || !to) && fromEl && toEl) {
        from = fromEl.value.trim();
        to = toEl.value.trim();
      }
      if (from && to) runOverlayRouteSearch(from, to, true, null);
    });
    shuttleIcon.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); shuttleIcon.click(); }
    });
  }

  /** 오버레이 내 경로 결과 렌더 (route_finder 카드 스타일 반영) — 멀티모달 시 segments로 폴리라인. */
  function renderOverlayRouteResult(routes, fromLabel, toLabel, errorMessage, isMultimodal) {
    var card = document.getElementById('g-overlay-route-result');
    var summaryEl = document.getElementById('g-overlay-route-result-summary');
    var bannerEl = document.getElementById('g-overlay-route-result-banner');
    var tabsEl = document.getElementById('g-overlay-route-result-tabs');
    var listEl = document.getElementById('g-overlay-route-result-list');
    if (!card || !summaryEl || !listEl) return;
    if (bannerEl) { bannerEl.innerHTML = ''; bannerEl.style.display = 'none'; }
    if (errorMessage) {
      summaryEl.textContent = (fromLabel || '') + ' → ' + (toLabel || '');
      renderShuttleAvailableBanner(bannerEl, true);
      bindShuttleBannerIconClick(bannerEl);
      listEl.innerHTML = '<li class="g-route-empty text-muted-g small">' + escapeHtml(errorMessage) + '</li>';
      tabsEl.innerHTML = '';
      card.style.display = 'block';
      setTimeout(function () { card.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }, 100);
      return;
    }
    if (!routes || routes.length === 0) {
      summaryEl.textContent = (fromLabel || '') + ' → ' + (toLabel || '');
      renderShuttleAvailableBanner(bannerEl, true);
      bindShuttleBannerIconClick(bannerEl);
      listEl.innerHTML = '<li class="g-route-empty text-muted-g small">검색 결과가 없습니다. 출발지·도착지가 정류장/역명과 일치하는지 확인해 주세요.</li>';
      tabsEl.innerHTML = '';
      card.style.display = 'block';
      setTimeout(function () { card.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }, 100);
      return;
    }
    var busCount = routes.filter(function (r) { return r.route_type === 'bus'; }).length;
    var shuttleCount = routes.filter(function (r) { return r.route_type === 'shuttle_temp' || r.route_type === 'shuttle_approved'; }).length;
    if (isMultimodal) {
      summaryEl.innerHTML = formatLabelWithMutedId(fromLabel) + ' → ' + formatLabelWithMutedId(toLabel);
      tabsEl.innerHTML = '경로 ' + routes.length + '건';
    } else {
      if (shuttleCount > 0 && bannerEl) renderShuttleAvailableBanner(bannerEl, false);
      summaryEl.innerHTML = formatLabelWithMutedId(fromLabel) + ' → ' + formatLabelWithMutedId(toLabel);
      tabsEl.innerHTML = '전체 ' + routes.length + ' &nbsp; 버스 ' + busCount + ' &nbsp; 버스+임시셔틀 ' + shuttleCount;
    }
    var busIconSvg = '<span class="g-route-guide-icon" style="color:#66d400;display:inline-flex;align-items:center;">' +
      '<svg class="g-icon-svg g-icon-bus" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" style="flex-shrink:0;stroke:currentColor;fill:none;stroke-width:1.9;">' +
      '<rect x="4" y="5" width="16" height="14" rx="2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M4 11h16" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M8 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M16 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M6 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M18 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '</svg></span>';
    var busIconSvgPrimary = '<span class="g-route-guide-icon" style="display:inline-flex;align-items:center;">' +
      '<svg class="g-icon-svg g-icon-bus" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" style="flex-shrink:0;stroke:currentColor;fill:none;stroke-width:1.9;">' +
      '<rect x="4" y="5" width="16" height="14" rx="2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M4 11h16" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M8 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M16 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M6 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M18 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '</svg></span>';
    listEl.innerHTML = routes.map(function (r, idx) {
      if (isMultimodal && Array.isArray(r.segments) && r.segments.length > 0) {
        var segLabels = r.segments.map(function (s) {
          if (s.type === 'walk') return '도보';
          if (s.type === 'subway') return '지하철 ' + (s.line_no || '') + '호선';
          if (s.type === 'bus') return '버스' + (s.meta && s.meta.route_name ? ' ' + s.meta.route_name : '');
          if (s.type === 'shuttle') return '셔틀';
          return s.type || '';
        }).join(' · ');
        var totalMin = (r.summary && r.summary.total_est_min != null) ? r.summary.total_est_min : (r.summary && r.summary.total_m) ? Math.round(r.summary.total_m / 80) : null;
        return '<li class="g-route-result-card g-overlay-route-item g-route-multimodal">' +
          '<div class="g-route-result-item-row">' +
          '<span class="g-route-result-time">' + (totalMin != null ? totalMin + '분' : '') + '</span>' +
          '<span class="g-route-result-type">' + escapeHtml(segLabels) + '</span>' +
          '</div>' +
          '<div class="g-route-result-actions">' +
          '<button type="button" class="g-route-naver-btn g-route-guide-start-btn" data-action="overlay-route-guide" data-route-index="' + idx + '" data-multimodal="1">' + busIconSvgPrimary + '바로 안내시작</button>' +
          '</div></li>';
      }
      var label = (r.route_name || r.route_label || '경로') + (r.route_type === 'shuttle_temp' ? ' (임시 셔틀)' : '');
      var timeRange = (r.first_bus_time && r.last_bus_time) ? (r.first_bus_time + '~' + r.last_bus_time) : '';
      var segment = (r.route_type === 'shuttle_temp' || r.route_type === 'shuttle_approved')
        ? '<span class="badge bg-secondary me-1">임시 셔틀 구간</span> ' + formatLabelWithMutedId(fromLabel) + ' - ' + formatLabelWithMutedId(toLabel)
        : (r.stops_summary ? escapeHtml(r.stops_summary) : '');
      return '<li class="g-route-result-card g-overlay-route-item">' +
        '<div class="g-route-result-item-row">' +
        '<span class="g-route-result-time">' + (r.est_min != null ? r.est_min + '분' : '') + '</span>' +
        '<span class="g-route-result-type">' + (r.route_type === 'shuttle_temp' ? '임시 셔틀' : '버스') + '</span>' +
        '</div>' +
        '<div class="g-route-result-label">' + escapeHtml(label) + (timeRange ? ' · ' + escapeHtml(timeRange) : '') + '</div>' +
        (segment ? '<div class="g-route-result-segment small text-muted-g">' + segment + '</div>' : '') +
        '<div class="g-route-result-actions">' +
        '<button type="button" class="g-route-naver-btn g-route-guide-start-btn" data-action="overlay-route-guide" data-route-index="' + idx + '">' + busIconSvgPrimary + '바로 안내시작</button>' +
        '</div></li>';
    }).join('');
    listEl.querySelectorAll('[data-action="overlay-route-guide"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var idx = parseInt(btn.getAttribute('data-route-index'), 10);
        var route = (UI.routeResults || [])[idx];
        if (route && Array.isArray(route.segments) && route.segments.length > 0) {
          drawSegmentsOnMap(route.segments);
        } else {
          drawRouteOnMap(UI.routeFromCoords, UI.routeToCoords, route);
        }
        setUiState({ overlay_open: false });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
        if (route) setSheetView('route_detail', { route: route });
      });
    });
    bindShuttleBannerIconClick(bannerEl);
    card.style.display = 'block';
    setTimeout(function () { card.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }, 100);
  }

  /** 오버레이에서 "바로 안내시작" 클릭 시: 경로 검색 후 결과를 같은 오버레이에 표시 (페이지 이동 없음). 좌표 있으면 v1 멀티모달 먼저 시도. */
  function runOverlayRouteSearch(fromVal, toVal, includeShuttle, btn) {
    var fromCoords = UI.routeFromCoords;
    var toCoords = UI.routeToCoords;
    var hasCoords = fromCoords && toCoords && fromCoords.lat != null && fromCoords.lng != null && toCoords.lat != null && toCoords.lng != null;
    var v1Url = api('/public/api/index.php?path=v1/routes/search');
    var legacyUrl = api('/api/route/search.php');
    var url = hasCoords && v1Url ? v1Url : legacyUrl;
    if (!url) return;
    showOverlayRouteResultLoading(fromVal, toVal);
    if (btn) {
      btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
    }
    var bodyStr;
    if (hasCoords && v1Url) {
      bodyStr = JSON.stringify({
        from: { lat: fromCoords.lat, lng: fromCoords.lng, name: fromVal || '' },
        to: { lat: toCoords.lat, lng: toCoords.lng, name: toVal || '' },
        mode: { bus: true, subway: true, walk: true, shuttle: !!includeShuttle }
      });
    } else {
      bodyStr = JSON.stringify({ from: fromVal, to: toVal, include_shuttle: !!includeShuttle });
    }
    fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: bodyStr })
      .then(function (r) {
        if (!r.ok) throw new Error('network');
        return r.json();
      })
      .then(function (json) {
        if (!json || json.ok === false) {
          var msg = (json && json.error === 'resolve_failed') ? '출발지·도착지를 정류장/역명으로 확인해 주세요.' : ((json && json.error && json.error.message) ? json.error.message : (json && json.error) ? String(json.error) : '경로 검색에 실패했습니다.');
          renderOverlayRouteResult([], json && json.from_label ? json.from_label : fromVal, json && json.to_label ? json.to_label : toVal, msg);
          UI.routeResults = [];
          if (!hasCoords) { UI.routeFromCoords = null; UI.routeToCoords = null; }
          setUiState({ overlayMode: 'route_result' });
          return;
        }
        var routes = json.routes || [];
        var isMultimodal = routes.length > 0 && Array.isArray(routes[0].segments);
        if (!isMultimodal && json.from_coords) {
          UI.routeFromCoords = json.from_coords;
          UI.routeToCoords = json.to_coords;
        }
        UI.routeResults = routes;
        UI.lastRouteFromTo = { from: json.from_label || fromVal, to: json.to_label || toVal };
        if (!isMultimodal) {
          UI.routeFromCoords = UI.routeFromCoords || json.from_coords || null;
          UI.routeToCoords = UI.routeToCoords || json.to_coords || null;
        }
        UI.routeDraft = { from: json.from_label || fromVal, to: json.to_label || toVal, modeFlags: { shuttle: !!includeShuttle } };
        setUiState({ routeResults: UI.routeResults, tab: 'route', sheet: 'half', overlayMode: 'route_result' });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
        renderOverlayRouteResult(UI.routeResults, json.from_label || fromVal, json.to_label || toVal, null, isMultimodal);
        renderRouteResults(UI.routeResults, json.from_label || fromVal, json.to_label || toVal);
        renderSheetRouteList(UI.routeResults);
      })
      .catch(function () {
        UI.routeResults = [];
        UI.routeFromCoords = null;
        UI.routeToCoords = null;
        renderOverlayRouteResult([], fromVal, toVal, '경로 검색에 실패했습니다. 네트워크를 확인한 뒤 다시 시도해 주세요.');
        setUiState({ overlayMode: 'route_result' });
      })
      .finally(function () {
        if (btn) {
          btn.disabled = false;
          btn.removeAttribute('aria-busy');
        }
      });
  }

  function openOverlayForRouteInput(fromVal, toVal, focusTo) {
    var fromEl = document.getElementById('g-route-from');
    var toEl = document.getElementById('g-route-to');
    var searchWrap = document.getElementById('g-search-mode-wrap');
    var routeWrap = document.getElementById('g-route-input-mode-wrap');
    var routeResultCard = document.getElementById('g-overlay-route-result');
    if (routeResultCard) routeResultCard.style.display = 'none';
    if (fromEl) fromEl.value = fromVal || '';
    if (toEl) toEl.value = toVal || '';
    if (searchWrap) searchWrap.style.display = 'none';
    if (routeWrap) routeWrap.style.display = 'block';
    renderRouteShuttleNotice();
    renderRecentAndFavorites();
    saveRouteOverlayDraft();
    syncRouteOverlayUrl(true);
    setUiState({ overlayMode: 'route_input', overlay_open: true });
    updateRouteGuideStartOverlayVisibility();
    setTimeout(function () {
      if (focusTo && toEl) toEl.focus();
      else if (!focusTo && fromEl) fromEl.focus();
    }, 100);
  }

  /** 이슈 기반 셔틀 안내: "{이슈}로 인해 임시 셔틀버스 운행가능한 노선이 있습니다. 알림" (네이버 기후동행/운영종료 안내 스타일) */
  function renderRouteShuttleNotice() {
    var noticeEl = document.getElementById('g-route-shuttle-notice');
    var cb = document.getElementById('g-route-include-shuttle');
    if (!noticeEl) return;
    var withShuttle = (UI.issuesCache || []).filter(function (it) { return it.has_shuttle; });
    if (withShuttle.length === 0) {
      noticeEl.style.display = 'none';
      noticeEl.innerHTML = '';
      if (cb) cb.checked = false;
      return;
    }
    var title = (withShuttle[0].title || '').trim() || '이슈';
    var shortTitle = title.length > 20 ? title.substring(0, 17) + '…' : title;
    noticeEl.innerHTML =
      '<div class="g-route-shuttle-notice-inner">' +
      '<span class="g-route-shuttle-notice-icon" aria-hidden="true"></span>' +
      '<span class="g-route-shuttle-notice-text">' + escapeHtml(shortTitle) + '로 인해 임시 셔틀버스 운행가능한 노선이 있습니다. 알림</span>' +
      '<button type="button" class="g-route-shuttle-notice-close" aria-label="닫기">&times;</button>' +
      '</div>';
    noticeEl.style.display = 'block';
    if (cb) cb.checked = true;
    var closeBtn = noticeEl.querySelector('.g-route-shuttle-notice-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        noticeEl.style.display = 'none';
      });
    }
  }

  function renderRecentAndFavorites() {
    renderOverlayNaverContent();
  }

  /** 네이버 스타일 오버레이: 즐겨찾기 pill, 최근검색 리스트, 이슈 배너(Top3 슬라이드) */
  var overlayIssueBannerTimer = null;
  function renderOverlayNaverContent() {
    var favPills = document.getElementById('g-overlay-fav-pills');
    var recentList = document.getElementById('g-recent-searches-list');
    var recent = getRecentSearches();
    var favs = getPlaceFavs();
    var iconHref = (window.GILAIME_API_BASE || '').replace(/\/$/, '');
    if (iconHref && iconHref.indexOf('/public') === -1) iconHref = iconHref + '/public';
    iconHref = (iconHref || '') + '/assets/icons/gilaime_nav.svg#icon-star';

    if (favPills) {
      var pillsHtml = favs.slice(0, 8).map(function (p, i) {
        var label = (p.displayLabel || p.name || '장소').toString();
        var short = label.length > 8 ? label.substring(0, 6) + '…' : label;
        return '<button type="button" class="g-overlay-pill g-overlay-fav-pill" data-fav-index="' + i + '" role="listitem">' +
          '<svg class="g-overlay-pill-icon" viewBox="0 0 24 24" aria-hidden="true"><use href="' + escapeHtml(iconHref) + '"></use></svg>' +
          '<span class="g-overlay-pill-label">' + escapeHtml(short) + '</span></button>';
      }).join('');
      if (favs.length === 0) pillsHtml = '<button type="button" class="g-overlay-pill g-overlay-fav-pill g-overlay-pill-save" role="listitem">' +
        '<svg class="g-overlay-pill-icon" viewBox="0 0 24 24" aria-hidden="true"><use href="' + escapeHtml(iconHref) + '"></use></svg>' +
        '<span class="g-overlay-pill-label">저장</span></button>';
      favPills.innerHTML = pillsHtml;
      favPills.querySelectorAll('.g-overlay-fav-pill').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var idx = btn.getAttribute('data-fav-index');
          if (idx === null) return;
          var i = parseInt(idx, 10);
          var p = favs[i];
          if (!p) return;
          var label = p.displayLabel || p.name || '';
          var routeWrap = document.getElementById('g-route-input-mode-wrap');
          var fromEl = document.getElementById('g-route-from');
          var toEl = document.getElementById('g-route-to');
          if (routeWrap && routeWrap.style.display !== 'none' && fromEl && toEl) {
            if (!fromEl.value.trim()) { fromEl.value = label; if (toEl) toEl.focus(); }
            else if (!toEl.value.trim()) { toEl.value = label; if (fromEl) fromEl.focus(); }
            updateRouteGuideStartOverlayVisibility();
            return;
          }
          var lat = p.lat; var lng = p.lng;
          if (lat != null && lng != null && map) {
            applySelectedPlaceToMap(lat, lng);
            setUiState({ overlay_open: false });
            setSheetView('place', { place: { name: label, displayLabel: label, lat: lat, lng: lng } });
          }
        });
      });
    }

    if (recentList) {
      if (recent.length === 0) recentList.innerHTML = '<li class="g-recent-empty">최근 검색어가 없습니다.</li>';
      else recentList.innerHTML = recent.slice(0, 8).map(function (s) {
        return '<li><button type="button" class="g-recent-item" data-recent="' + escapeHtml(s) + '">' + escapeHtml(s) + '</button></li>';
      }).join('');
      recentList.querySelectorAll('.g-recent-item').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var q = btn.getAttribute('data-recent');
          var routeWrap = document.getElementById('g-route-input-mode-wrap');
          var fromEl = document.getElementById('g-route-from');
          var toEl = document.getElementById('g-route-to');
          if (routeWrap && routeWrap.style.display !== 'none' && fromEl && toEl) {
            if (!fromEl.value.trim()) { fromEl.value = q; if (toEl) toEl.focus(); }
            else if (!toEl.value.trim()) { toEl.value = q; if (fromEl) fromEl.focus(); }
            updateRouteGuideStartOverlayVisibility();
            return;
          }
          goToPlaceFromSearchQuery(q);
        });
      });
    }

    renderOverlayIssueBanner();
    var routeWrap = document.getElementById('g-route-input-mode-wrap');
    if (routeWrap && routeWrap.style.display !== 'none') renderRouteShuttleNotice();
  }

  function renderOverlayIssueBanner() {
    var container = document.getElementById('g-overlay-issue-banner');
    if (!container) return;
    if (overlayIssueBannerTimer) { clearInterval(overlayIssueBannerTimer); overlayIssueBannerTimer = null; }
    var items = (UI.issuesCache || []).slice(0, 3);
    var userBase = (typeof window.GILAIME_USER_BASE !== 'undefined' ? window.GILAIME_USER_BASE : '') || '/user';
    if (items.length === 0) {
      container.innerHTML = '<div class="g-overlay-issue-banner-empty">이슈를 불러오는 중...</div>';
      return;
    }
    var slides = items.map(function (it, idx) {
      var title = (it.title || '').trim();
      var thumb = it.thumbnail_url || it.thumb_url || it.image_url || '';
      var url = userBase + '/home.php?sheet=issue_detail&id=' + encodeURIComponent(it.id);
      return '<div class="g-overlay-issue-slide' + (idx === 0 ? ' is-active' : '') + '" data-slide-index="' + idx + '">' +
        '<a href="' + escapeHtml(url) + '" class="g-overlay-issue-slide-link">' +
        '<span class="g-overlay-issue-slide-ratio">' +
        (thumb ? '<img src="' + escapeHtml(thumb) + '" alt="" class="g-overlay-issue-slide-img" />' : '<span class="g-overlay-issue-slide-placeholder"></span>') +
        '<span class="g-overlay-issue-slide-title">' + escapeHtml(title.length > 40 ? title.substring(0, 37) + '…' : title) + '</span>' +
        '</span></a></div>';
    }).join('');
    container.innerHTML = '<div class="g-overlay-issue-banner-track">' + slides + '</div>' +
      '<div class="g-overlay-issue-banner-dots" role="tablist"></div>';
    var dotsEl = container.querySelector('.g-overlay-issue-banner-dots');
    if (dotsEl && items.length > 1) {
      items.forEach(function (_, i) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'g-overlay-issue-dot' + (i === 0 ? ' is-active' : '');
        btn.setAttribute('aria-label', '슬라이드 ' + (i + 1));
        btn.setAttribute('data-dot-index', String(i));
        dotsEl.appendChild(btn);
      });
      var track = container.querySelector('.g-overlay-issue-banner-track');
      var slideEls = container.querySelectorAll('.g-overlay-issue-slide');
      var current = 0;
      function goToSlide(idx) {
        current = (idx + items.length) % items.length;
        slideEls.forEach(function (el, i) { el.classList.toggle('is-active', i === current); });
        container.querySelectorAll('.g-overlay-issue-dot').forEach(function (d, i) { d.classList.toggle('is-active', i === current); });
        if (track) track.style.setProperty('--slide-index', current);
      }
      dotsEl.querySelectorAll('.g-overlay-issue-dot').forEach(function (btn, i) {
        btn.addEventListener('click', function () { goToSlide(i); });
      });
      overlayIssueBannerTimer = setInterval(function () {
        goToSlide(current + 1);
      }, 4000);
    }
  }

  /** SoT14: Single entry for UI. Overlay open → body class only; map/sheet pointer-events scoped in CSS (04_shell_overlays). */
  function setUiState(next) {
    if (typeof next.overlay_open !== 'undefined') {
      UI.overlay = next.overlay_open ? 'open' : 'closed';
      if (!next.overlay_open) {
        saveRouteOverlayDraft();
        syncRouteOverlayUrl(false);
      }
    }
    if (typeof next.overlay !== 'undefined') UI.overlay = next.overlay;
    if (typeof next.sheet_state !== 'undefined') { UI.sheet = next.sheet_state; UI.sheetState = next.sheet_state; }
    if (typeof next.sheet !== 'undefined') {
      UI.sheet = next.sheet;
      UI.sheetState = next.sheet;
      if (next.sheet === 'full') UI.ctaTrigger = false;
      if (next.sheet === 'half' || next.sheet === 'collapsed') UI.ctaTrigger = true;
    }
    if (typeof next.ctaTrigger !== 'undefined') UI.ctaTrigger = next.ctaTrigger;
    if (typeof next.sheetView !== 'undefined') { UI.sheetView = next.sheetView; UI.sheetPayload = next.sheetPayload !== undefined ? next.sheetPayload : UI.sheetPayload; }
    if (typeof next.selectedPlace !== 'undefined') UI.selectedPlace = next.selectedPlace;
    if (typeof next.selectedRoute !== 'undefined') UI.selectedRoute = next.selectedRoute;
    if (typeof next.routeResults !== 'undefined') UI.routeResults = next.routeResults || [];
    enforceInvariants();
    if (typeof next.route_mode !== 'undefined') UI.route_mode = next.route_mode;
    if (typeof next.tab !== 'undefined') {
      UI.tab = next.tab;
      if (next.tab === 'route') UI.route_mode = true;
      if (next.tab === 'issue') UI.route_mode = false;
    }
    if (typeof next.issueSelected !== 'undefined') UI.issueSelected = next.issueSelected;
    if (typeof next.issueListFilter !== 'undefined') UI.issueListFilter = next.issueListFilter;
    if (typeof next.routeDraft !== 'undefined') UI.routeDraft = { ...UI.routeDraft, ...next.routeDraft };
    if (typeof next.search !== 'undefined') UI.search = { ...UI.search, ...next.search };
    if (typeof next.overlayMode !== 'undefined') UI.overlayMode = next.overlayMode;
    if (typeof next.sheetPayload !== 'undefined') UI.sheetPayload = next.sheetPayload;
    if (typeof next.chipMode !== 'undefined') {
      UI.chipMode = next.chipMode;
      /* 이슈 연동: 칩 필터 변경 시 홈 이슈 목록 즉시 반영 */
      if (typeof renderIssueList === 'function') renderIssueList();
    }
    if (typeof next.savedTab !== 'undefined') UI.savedTab = next.savedTab;

    if (window.__G1_HOME_SHEET_PERSIST_READY) {
      syncSheetStateToUrl();
      saveSheetStateToStorage();
    }

    const overlayEl = document.getElementById('g-home-search-overlay') || document.getElementById('g-search-overlay');
    const sheetEl = document.getElementById('g-home-bottom-sheet');
    const pill = document.getElementById('g-home-search-trigger') || document.getElementById('g-home-search-pill');
    const searchInput = document.getElementById('g-search-input');
    const tabs = document.querySelectorAll('[data-home-tab]');
    const panels = document.querySelectorAll('[data-home-panel]');
    const routeFromInput = document.getElementById('g-sheet-route-from');

    if (overlayEl) {
      const isOpen = UI.overlay === 'open';
      overlayEl.style.display = isOpen ? 'flex' : 'none';
      overlayEl.setAttribute('aria-hidden', String(!isOpen));
      document.body.classList.toggle('is-overlay-open', isOpen);
      if (isOpen) {
        var searchWrap = document.getElementById('g-search-mode-wrap');
        var routeWrap = document.getElementById('g-route-input-mode-wrap');
        renderOverlayNaverContent();
        if (UI.overlayMode === 'search') {
          if (searchWrap) searchWrap.style.display = 'block';
          if (routeWrap) routeWrap.style.display = 'none';
          if (searchInput) searchInput.focus();
        } else if (UI.overlayMode === 'route_result') {
          if (searchWrap) searchWrap.style.display = 'none';
          if (routeWrap) routeWrap.style.display = 'block';
          if (typeof setOverlayRouteResultOnlyView === 'function') setOverlayRouteResultOnlyView(true);
        } else if (UI.overlayMode === 'route_input') {
          if (searchWrap) searchWrap.style.display = 'none';
          if (routeWrap) routeWrap.style.display = 'block';
          if (typeof setOverlayRouteResultOnlyView === 'function') setOverlayRouteResultOnlyView(false);
          if (typeof updateRouteGuideStartOverlayVisibility === 'function') updateRouteGuideStartOverlayVisibility();
        }
      } else {
        if (overlayIssueBannerTimer) { clearInterval(overlayIssueBannerTimer); overlayIssueBannerTimer = null; }
        if (pill) pill.focus();
      }
    }
    /* SoT14: No global pointer-events on body; 04_shell_overlays.css scopes pointer-events: none to #g-home-map and #g-home-bottom-sheet when body.is-overlay-open */

    if (!stateUpdateFromDetents && (typeof next.sheet !== 'undefined' || typeof next.sheet_state !== 'undefined') && sheetEl && detentsApi && typeof detentsApi.applyState === 'function') {
      detentsApi.applyState(UI.sheet);
    }

    if (sheetEl) {
      sheetEl.classList.toggle('is-issue-tab', UI.tab === 'issue');
    }
    var shuttleLayer = document.getElementById('g-home-shuttle-cta-layer');
    if (shuttleLayer) {
      var hideCta = !UI.ctaTrigger || UI.tab !== 'issue' || UI.sheet === 'full';
      shuttleLayer.setAttribute('aria-hidden', String(hideCta));
      shuttleLayer.style.display = hideCta ? 'none' : 'flex';
    }

    tabs.forEach(function (t) {
      t.classList.toggle('active', t.getAttribute('data-home-tab') === UI.tab);
    });
    panels.forEach(function (p) {
      p.classList.toggle('active', p.getAttribute('data-home-panel') === UI.tab);
    });
    var chipMode = UI.chipMode || 'all';
    document.querySelectorAll('#g-home-chips .g-chip-btn[data-mode]').forEach(function (b) {
      var m = b.getAttribute('data-mode');
      if (m === 'latest') return;
      b.classList.toggle('active', m === chipMode);
    });

    render();
  }

  function escapeHtml(s) {
    const div = document.createElement('div');
    div.textContent = s;
    return div.innerHTML;
  }

  /** 정류장/역 라벨에서 " · ID" 부분을 muted 스타일로 감쌈 */
  function formatLabelWithMutedId(label) {
    if (label == null) return '';
    var s = String(label).trim();
    var i = s.indexOf(' · ');
    if (i === -1) return escapeHtml(s);
    return escapeHtml(s.substring(0, i)) + ' <span class="g-route-id-muted">· ' + escapeHtml(s.substring(i + 3)) + '</span>';
  }

  /** 이슈 탭 상단: 저장한 이슈가 있으면 "지금 이슈 Top3" 위에 표시. fav만 있고 cache에 없어도 링크로 표시(이슈 연동 유지) */
  function renderSavedIssuesInPanel() {
    var wrap = document.getElementById('g-home-saved-issues-wrap');
    var listEl = document.getElementById('g-home-saved-issues-list');
    if (!wrap || !listEl) return;
    var favIds = [];
    try { favIds = JSON.parse(localStorage.getItem('gilime_issue_favs') || '[]'); } catch (e) {}
    favIds = favIds.map(function (x) { return parseInt(x, 10); }).filter(function (x) { return !isNaN(x) && x > 0; });
    var fromCache = (UI.issuesCache || []).filter(function (it) {
      var id = parseInt(it.id, 10);
      return favIds.indexOf(id) !== -1;
    });
    if (favIds.length === 0) {
      wrap.style.display = 'none';
      listEl.innerHTML = '';
      return;
    }
    var userBase = (typeof window.GILAIME_USER_BASE !== 'undefined' ? window.GILAIME_USER_BASE : '') || '/user';
    var html = '';
    if (fromCache.length > 0) {
      html = '<ul class="g-saved-issues-ul">' + fromCache.map(function (it) {
        var title = (it.title || '').trim() || '이슈 #' + it.id;
        return '<li><button type="button" class="g-saved-issue-item g-saved-issue-item-inline" data-issue-id="' + it.id + '">' + escapeHtml(title) + '</button></li>';
      }).join('') + '</ul>';
    }
    var inCacheIds = fromCache.map(function (it) { return parseInt(it.id, 10); });
    var onlyFavIds = favIds.filter(function (id) { return inCacheIds.indexOf(id) === -1; });
    if (onlyFavIds.length > 0) {
      html += '<ul class="g-saved-issues-ul">' + onlyFavIds.map(function (id) {
        return '<li><button type="button" class="g-saved-issue-item g-saved-issue-item-inline" data-issue-id="' + id + '">이슈 #' + id + '</button></li>';
      }).join('') + '</ul>';
    }
    listEl.innerHTML = html || '';
    wrap.style.display = 'block';
    listEl.querySelectorAll('.g-saved-issue-item-inline[data-issue-id]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        var id = btn.getAttribute('data-issue-id');
        if (id) {
          setUiState({ sheetView: 'issue_detail', issueSelected: id, sheet: 'full', sheet_state: 'full' });
          if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('full');
        }
      });
    });
  }

  function getFilteredIssues() {
    var raw = UI.issuesCache || [];
    var mode = UI.chipMode || 'all';
    if (mode === 'all') return raw;
    return raw.filter(function (it) {
      var et = (it.event_type || it.scope_label || '').toString().toLowerCase();
      if (mode === 'event') return et.indexOf('event') !== -1 || et.indexOf('행사') !== -1;
      if (mode === 'strike') return et.indexOf('strike') !== -1 || et.indexOf('파업') !== -1;
      return true;
    });
  }

  function renderIssueList(isFetchError) {
    const list = document.getElementById('g-home-issue-list');
    if (!list) return;
    var issues = getFilteredIssues();
    if (issues.length === 0) {
      var emptyMsg = isFetchError ? '이슈를 불러오지 못했습니다. 새로고침 해 주세요.' : '등록된 이슈가 없습니다';
      var retryHtml = isFetchError ? '<p class="g-home-issue-empty-actions"><button type="button" class="btn btn-sm btn-outline-secondary g-home-issue-retry-btn">다시 불러오기</button></p>' : '';
      list.innerHTML = '<div class="g-home-issue-empty g-home-issue-empty-grid">' +
        '<div class="g-home-issue-placeholder"><div class="g-home-issue-placeholder-thumb"></div><span class="g-home-issue-placeholder-title">' + escapeHtml(emptyMsg) + '</span></div>' +
        '<div class="g-home-issue-placeholder"><div class="g-home-issue-placeholder-thumb"></div><span class="g-home-issue-placeholder-title"></span></div>' +
        '</div>' + retryHtml;
      if (isFetchError && list.querySelector('.g-home-issue-retry-btn')) {
        list.querySelector('.g-home-issue-retry-btn').addEventListener('click', function () {
          fetchHomeIssues();
        });
      }
      renderSavedIssuesInPanel();
      return;
    }
    var userBase = (typeof window.GILAIME_USER_BASE !== 'undefined' ? window.GILAIME_USER_BASE : '') || '/user';
    var iconBase = (typeof window.GILAIME_API_BASE !== 'undefined' ? window.GILAIME_API_BASE : '').toString().replace(/\/$/, '');
    if (iconBase && iconBase.indexOf('/public') === -1) iconBase = iconBase + '/public';
    var starIconHref = (iconBase || '') + '/assets/icons/gilaime_nav.svg#icon-star';
    list.innerHTML = '<div class="g-home-issue-grid">' + issues.map(function (it, i) {
      var title = it.title || '';
      var thumbUrl = it.thumbnail_url || it.thumb_url || it.image_url || '';
      var titleInThumb = title.length > 13 ? title.slice(0, 13) : title;
      var hashtag = (it.event_type || it.scope_label || '').toString().trim();
      if (hashtag && hashtag.indexOf('#') !== 0) hashtag = '#' + hashtag;
      if (!hashtag) hashtag = '#이슈';
      return (
        '<div role="button" tabindex="0" class="g-home-issue-card g-home-issue-card-tile ' + (i === 0 ? 'is-featured' : '') + '" data-issue-id="' + it.id + '" data-issue-url="' + escapeHtml(userBase + '/home.php?sheet=issue_detail&id=' + encodeURIComponent(it.id)) + '">' +
        '<div class="g-home-issue-card-thumb">' +
        (thumbUrl ? '<img class="g-home-issue-card-img" src="' + escapeHtml(thumbUrl) + '" alt="" />' : '<span class="g-home-issue-card-thumb-placeholder">' + escapeHtml(titleInThumb) + '</span>') +
        '<span class="g-home-issue-card-thumb-overlay" aria-hidden="true"></span>' +
        '<span class="g-home-issue-card-rank">' + (i + 1) + '</span>' +
        '<button type="button" class="g-home-issue-card-fav" data-issue-id="' + it.id + '" aria-label="이슈 즐겨찾기" aria-pressed="false"><svg class="g-icon-svg g-icon-star-outline" viewBox="0 0 24 24"><use href="' + escapeHtml(starIconHref) + '"></use></svg></button>' +
        '</div>' +
        '<div class="g-home-issue-card-footer">' +
        '<span class="g-home-issue-card-title">' + escapeHtml(title) + '</span>' +
        '<span class="g-home-issue-card-hashtag">' + escapeHtml(hashtag) + '</span>' +
        '</div>' +
        '</div>'
      );
    }).join('') + '</div>';
    var favs = [];
    try {
      favs = JSON.parse(localStorage.getItem('gilime_issue_favs') || '[]');
    } catch (e) { favs = []; }
    list.querySelectorAll('.g-home-issue-card-fav').forEach(function (btn) {
      var id = parseInt(btn.getAttribute('data-issue-id'), 10);
      if (favs.indexOf(id) !== -1) {
        btn.classList.add('is-active');
        btn.setAttribute('aria-pressed', 'true');
      }
    });
    list.querySelectorAll('.g-home-issue-card').forEach(function (el) {
      function goToIssue() {
        var id = el.getAttribute('data-issue-id');
        if (id) setUiState({ sheetView: 'issue_detail', issueSelected: id, sheet: 'full', sheet_state: 'full' });
      }
      el.addEventListener('click', function (e) {
        if (e.target.closest('.g-home-issue-card-fav')) return;
        e.preventDefault();
        goToIssue();
      });
      el.addEventListener('keydown', function (e) {
        if (e.target.closest('.g-home-issue-card-fav')) return;
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          goToIssue();
        }
      });
    });
    list.querySelectorAll('.g-home-issue-card-fav').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var id = parseInt(btn.getAttribute('data-issue-id'), 10);
        btn.classList.toggle('is-active');
        btn.setAttribute('aria-pressed', btn.classList.contains('is-active') ? 'true' : 'false');
        var favs = [];
        try {
          favs = JSON.parse(localStorage.getItem('gilime_issue_favs') || '[]');
        } catch (err) { favs = []; }
        if (btn.classList.contains('is-active')) {
          if (favs.indexOf(id) === -1) favs.push(id);
        } else {
          favs = favs.filter(function (x) { return x !== id; });
        }
        try {
          localStorage.setItem('gilime_issue_favs', JSON.stringify(favs));
        } catch (err) {}
        if (isDebug) console.log('[G1-DEBUG] favorite toggle issue_id=', id);
        renderSavedIssuesInPanel();
      });
    });
    renderSavedIssuesInPanel();
  }

  function renderRouteResults(routes, fromLabel, toLabel) {
    const container = document.getElementById('g-route-result-list');
    if (!container) return;
    if (!routes || routes.length === 0) {
      container.innerHTML = '<p class="g-route-empty">검색 결과가 없습니다.</p>';
      container.style.display = 'none';
      return;
    }
    var busCount = routes.filter(function (r) { return r.route_type === 'bus'; }).length;
    var shuttleCount = routes.filter(function (r) { return r.route_type === 'shuttle_temp' || r.route_type === 'shuttle_approved'; }).length;
    var busIconSvg = '<span class="g-route-guide-icon" style="color:#66d400;display:inline-flex;align-items:center;">' +
      '<svg class="g-icon-svg g-icon-bus" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" style="flex-shrink:0;stroke:currentColor;fill:none;stroke-width:1.9;">' +
      '<rect x="4" y="5" width="16" height="14" rx="2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M4 11h16" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M8 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M16 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M6 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M18 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '</svg></span>';
    container.style.display = 'block';
    var summary = '<p class="g-route-result-summary">' + escapeHtml(fromLabel || '') + ' → ' + escapeHtml(toLabel || '') + '</p>' +
      '<p class="g-route-result-meta text-muted-g small mb-2">전체 ' + routes.length + ' 버스 ' + busCount + ' 버스+임시셔틀 ' + shuttleCount + '</p>';
    var listHtml = routes.map(function (r, idx) {
      var label = (r.route_name || r.route_label || '경로') + (r.route_type === 'shuttle_temp' ? ' (셔틀)' : '');
      var timeRange = (r.first_bus_time && r.last_bus_time) ? (r.first_bus_time + '~' + r.last_bus_time) : '';
      var headway = r.headway_min ? (' 배차 ' + r.headway_min) : '';
      var shuttleSegment = (r.route_type === 'shuttle_temp' || r.route_type === 'shuttle_approved') ? '<span class="g-route-badge-shuttle">임시 셔틀 구간</span> ' + escapeHtml(fromLabel || '') + ' - ' + escapeHtml(toLabel || '') : '';
      return '<li class="g-route-result-card">' +
        '<div class="g-route-result-item-row">' +
        '<span class="g-route-result-time">' + (r.est_min ? r.est_min + '분' : '') + '</span>' +
        '<span class="g-route-result-type">' + (r.route_type === 'shuttle_temp' ? '임시 셔틀' : '버스') + '</span>' +
        '</div>' +
        '<div class="g-route-result-label">' + escapeHtml(label) + (timeRange ? ' · ' + escapeHtml(timeRange) : '') + (headway ? escapeHtml(headway) : '') + '</div>' +
        (shuttleSegment ? '<div class="g-route-result-segment small text-muted-g">' + shuttleSegment + '</div>' : '') +
        '<div class="g-route-result-actions">' +
        '<button type="button" class="g-route-naver-btn g-route-naver-btn-secondary" data-action="route-preview" data-route-index="' + idx + '">미리보기</button>' +
        '<button type="button" class="g-route-naver-btn g-route-guide-start-btn" data-action="route-guide" data-route-index="' + idx + '">' + busIconSvg + '바로 안내시작</button>' +
        '</div></li>';
    }).join('');
    container.innerHTML = summary + '<ul class="g-route-result-ul">' + listHtml + '</ul>';
    container.querySelectorAll('[data-action="route-preview"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var idx = parseInt(btn.getAttribute('data-route-index'), 10);
        var route = (UI.routeResults || [])[idx];
        drawRouteOnMap(UI.routeFromCoords, UI.routeToCoords, route);
      });
    });
    container.querySelectorAll('[data-action="route-guide"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var idx = parseInt(btn.getAttribute('data-route-index'), 10);
        var route = (UI.routeResults || [])[idx];
        drawRouteOnMap(UI.routeFromCoords, UI.routeToCoords, route);
        setUiState({ overlay_open: false });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
        if (route) setSheetView('route_detail', { route: route });
      });
    });
  }

  /** 지도에 출발·도착 좌표로 노선 폴리라인 표시 (미리보기/안내시작). 노선별 shape가 있으면 정류장 순으로 곡선 표시 */
  function smoothPolyline(points, numPerSegment) {
    if (!points || points.length < 2) return points || [];
    numPerSegment = Math.max(1, Math.min(20, numPerSegment || 8));
    var out = [];
    var n = points.length;
    for (var i = 0; i < n - 1; i++) {
      var p0 = points[i - 1] || points[0];
      var p1 = points[i];
      var p2 = points[i + 1];
      var p3 = points[i + 2] || points[n - 1];
      var lat0 = p0[0], lng0 = p0[1];
      var lat1 = p1[0], lng1 = p1[1];
      var lat2 = p2[0], lng2 = p2[1];
      var lat3 = p3[0], lng3 = p3[1];
      for (var k = 0; k < numPerSegment; k++) {
        var t = k / numPerSegment;
        var t2 = t * t, t3 = t2 * t;
        var lat = 0.5 * (2 * lat1 + (-lat0 + lat2) * t + (2 * lat0 - 5 * lat1 + 4 * lat2 - lat3) * t2 + (-lat0 + 3 * lat1 - 3 * lat2 + lat3) * t3);
        var lng = 0.5 * (2 * lng1 + (-lng0 + lng2) * t + (2 * lng0 - 5 * lng1 + 4 * lng2 - lng3) * t2 + (-lng0 + 3 * lng1 - 3 * lng2 + lng3) * t3);
        out.push([lat, lng]);
      }
    }
    out.push(points[n - 1]);
    return out;
  }

  function drawSegmentsOnMap(segments) {
    if (!map || !window.L || !segments || segments.length === 0) return;
    try {
      if (window.__gHomeRouteLayer) {
        map.removeLayer(window.__gHomeRouteLayer);
        window.__gHomeRouteLayer = null;
      }
      if (window.__gHomeRouteLayerGroup) {
        map.removeLayer(window.__gHomeRouteLayerGroup);
        window.__gHomeRouteLayerGroup = null;
      }
      if (window.__gHomeRouteMarkers) {
        if (window.__gHomeRouteMarkers.forEach) window.__gHomeRouteMarkers.forEach(function (m) { map.removeLayer(m); });
        window.__gHomeRouteMarkers = null;
      }
      var group = L.layerGroup();
      var allPoints = [];
      segments.forEach(function (seg) {
        var pts = seg.points || [];
        if (pts.length < 2) return;
        var norm = pts.map(function (p) {
          if (Array.isArray(p) && p.length >= 2) return [Number(p[0]), Number(p[1])];
          if (p && (typeof p.lat === 'number' || typeof p.lat === 'string') && (typeof p.lng === 'number' || typeof p.lng === 'string')) return [Number(p.lat), Number(p.lng)];
          return null;
        }).filter(Boolean);
        if (norm.length < 2) return;
        var color = '#888';
        var weight = 3;
        if (seg.type === 'bus') { color = '#2563eb'; weight = 5; }
        else if (seg.type === 'subway') { color = '#00A84D'; weight = 5; }
        else if (seg.type === 'shuttle') { color = '#f97316'; weight = 5; }
        var latLngs = norm.map(function (p) { return L.latLng(p[0], p[1]); });
        allPoints = allPoints.concat(norm);
        L.polyline(latLngs, { color: color, weight: weight, opacity: 0.9 }).addTo(group);
      });
      group.addTo(map);
      window.__gHomeRouteLayerGroup = group;
      if (allPoints.length >= 2) {
        var bounds = L.latLngBounds(allPoints.map(function (p) { return [p[0], p[1]]; }));
        map.fitBounds(bounds.pad(0.1), { maxZoom: 15 });
      }
    } catch (e) {
      if (isDebug) console.log('[G1-DEBUG] drawSegmentsOnMap:', e);
    }
  }

  function drawRouteOnMap(fromCoords, toCoords, routeOptional) {
    if (!map || !window.L) return;
    try {
      if (routeOptional && Array.isArray(routeOptional.segments) && routeOptional.segments.length > 0) {
        drawSegmentsOnMap(routeOptional.segments);
        return;
      }
      if (window.__gHomeRouteLayer) {
        map.removeLayer(window.__gHomeRouteLayer);
        window.__gHomeRouteLayer = null;
      }
      if (window.__gHomeRouteLayerGroup) {
        map.removeLayer(window.__gHomeRouteLayerGroup);
        window.__gHomeRouteLayerGroup = null;
      }
      if (window.__gHomeRouteMarkers) {
        window.__gHomeRouteMarkers.forEach(function (m) { map.removeLayer(m); });
        window.__gHomeRouteMarkers = null;
      }
      var from = null;
      var to = null;
      var latLngs = [];
      if (routeOptional && Array.isArray(routeOptional.shape) && routeOptional.shape.length >= 2) {
        var shape = routeOptional.shape;
        var norm = shape.map(function (p) {
          if (Array.isArray(p) && p.length >= 2) return [Number(p[0]), Number(p[1])];
          if (p && typeof p.lat === 'number' && typeof p.lng === 'number') return [p.lat, p.lng];
          return null;
        }).filter(Boolean);
        if (norm.length >= 2) {
          latLngs = smoothPolyline(norm, 8);
          from = L.latLng(latLngs[0][0], latLngs[0][1]);
          to = L.latLng(latLngs[latLngs.length - 1][0], latLngs[latLngs.length - 1][1]);
        }
      }
      if (fromCoords && toCoords && fromCoords.lat != null && fromCoords.lng != null && toCoords.lat != null && toCoords.lng != null) {
        if (!from) from = L.latLng(fromCoords.lat, fromCoords.lng);
        if (!to) to = L.latLng(toCoords.lat, toCoords.lng);
        if (latLngs.length < 2) latLngs = [[from.lat, from.lng], [to.lat, to.lng]];
        var leafletLatLngs = latLngs.map(function (p) { return L.latLng(p[0], p[1]); });
        window.__gHomeRouteLayer = L.polyline(leafletLatLngs, { color: '#2563eb', weight: 5, opacity: 0.9 }).addTo(map);
        var bounds = L.latLngBounds(leafletLatLngs).pad(0.1);
        map.fitBounds(bounds, { maxZoom: 15 });
        var icon = L.divIcon({ className: 'g-route-marker', html: '<span class="g-route-marker-dot"></span>', iconSize: [12, 12] });
        var m1 = L.marker(from, { icon: icon }).addTo(map);
        var m2 = L.marker(to, { icon: icon }).addTo(map);
        window.__gHomeRouteMarkers = [m1, m2];
      }
    } catch (e) {
      if (isDebug) console.log('[G1-DEBUG] drawRouteOnMap:', e);
    }
  }

  function drawRouteStub(route) {
    if (!map) return;
    try {
      if (window.L && route.from_name && route.to_name) {
        var c = map.getCenter();
        var from = L.latLng(c.lat - 0.002, c.lng - 0.001);
        var to = L.latLng(c.lat + 0.002, c.lng + 0.001);
        if (window.__gHomeRouteLayer) map.removeLayer(window.__gHomeRouteLayer);
        window.__gHomeRouteLayer = L.polyline([from, to], { color: 'var(--c-primary)', weight: 4 }).addTo(map);
      }
    } catch (e) {
      if (isDebug) console.log('[G1-DEBUG] polyline stub:', e);
    }
  }

  /** Demo only (debug=1): draw shuttle temp route polyline + stop markers from API response stops[]. */
  function drawShuttleTempRouteOnMap(stops, routeLabel) {
    if (!map || !window.L || !Array.isArray(stops)) return;
    try {
      if (window.__gHomeShuttleTempLayerGroup) {
        map.removeLayer(window.__gHomeShuttleTempLayerGroup);
        window.__gHomeShuttleTempLayerGroup = null;
      }
      var withCoords = stops.filter(function (s) { return s.lat != null && s.lng != null; });
      if (withCoords.length < 2) {
        if (isDebug) console.warn('[G1-DEBUG] shuttle temp route: need at least 2 stops with lat/lng');
        return;
      }
      var latLngs = withCoords.map(function (s) { return L.latLng(s.lat, s.lng); });
      var group = L.layerGroup();
      L.polyline(latLngs, { color: '#f97316', weight: 5, opacity: 0.9 }).addTo(group);
      withCoords.forEach(function (s) {
        var marker = L.marker([s.lat, s.lng], {
          icon: L.divIcon({ className: 'g-shuttle-temp-marker', html: '<span class="g-route-marker-dot"></span>', iconSize: [12, 12] })
        });
        if (s.stop_name) marker.bindTooltip(s.stop_name, { permanent: false, direction: 'top' });
        marker.addTo(group);
      });
      group.addTo(map);
      window.__gHomeShuttleTempLayerGroup = group;
      var bounds = L.latLngBounds(latLngs).pad(0.15);
      map.fitBounds(bounds, { maxZoom: 15 });
    } catch (e) {
      if (isDebug) console.log('[G1-DEBUG] drawShuttleTempRouteOnMap:', e);
    }
  }

  function fetchHomeIssues() {
    var path = apiIssuesUrl();
    var url = (path && path.indexOf('http') === 0) ? path : (path ? (window.location.origin + path) : '');
    url = url ? (url + (url.indexOf('?') !== -1 ? '&' : '?') + 'limit=20') : '';
    if (!url || url === '?limit=20') {
      if (isDebug) console.warn('[G1-HOME] 이슈 API URL을 만들 수 없습니다. GILAIME_HOME_ISSUES_API 또는 경로를 확인하세요.');
      return;
    }
    if (isDebug) console.log('[G1-HOME] 이슈 요청:', url);
    fetch(url)
      .then(function (r) {
        if (!r.ok) throw new Error('issues_fetch');
        return r.json();
      })
      .then(function (json) {
        UI.issuesCache = (json && json.items) ? json.items : [];
        if (isDebug) console.log('[G1-HOME] 이슈 수:', UI.issuesCache.length);
        renderIssueList();
        updateIssueHeadline();
      })
      .catch(function (err) {
        if (isDebug) console.warn('[G1-HOME] 이슈 로드 실패:', url, err);
        UI.issuesCache = [];
        renderIssueList(true);
        updateIssueHeadline();
      });
  }

  /** 이슈 헤드라인: 최신이슈 칩 자리에 "이슈 N 제목" 표시 (뉴스 헤드라인 연동) */
  function updateIssueHeadline() {
    var el = document.getElementById('g-home-issue-headline');
    var chip = document.getElementById('g-home-chip-latest');
    var n = (UI.issuesCache && UI.issuesCache.length) || 0;
    if (n === 0) {
      if (chip) chip.textContent = '최신이슈 1건';
      if (el) { el.textContent = ''; el.classList.remove('is-visible'); }
      return;
    }
    var first = UI.issuesCache[0];
    var title = (first.title || '').trim();
    if (title.length > 50) title = title.substring(0, 47) + '...';
    var headlineText = '이슈 ' + n + ' ' + title;
    if (chip) {
      chip.textContent = headlineText;
      chip.setAttribute('aria-label', '최신 이슈: ' + title);
    }
    if (el) {
      el.textContent = '';
      el.classList.remove('is-visible');
    }
  }

  function fetchHomeBanners() {
    var url = api('/api/home/banners.php');
    if (!url) return;
    fetch(url)
      .then(function (r) { return r.json(); })
      .then(function (json) {
        UI.bannersCache = json.items || [];
      })
      .catch(function () { UI.bannersCache = []; });
  }

  function fetchMyRoutes() {
    var url = api('/api/home/my_routes.php');
    if (!url) return;
    fetch(url)
      .then(function (r) { return r.json(); })
      .then(function (json) {
        UI.myRoutesCache = json.items || [];
        renderRecentRoutes();
      })
      .catch(function () {
        UI.myRoutesCache = [];
        renderRecentRoutes();
      });
  }

  function renderSubscriptions() {
    var container = document.getElementById('g-home-subscriptions');
    var countEl = document.getElementById('g-home-subscription-count');
    var list = (typeof window.GILAIME_HOME_SUBSCRIPTIONS !== 'undefined' && Array.isArray(window.GILAIME_HOME_SUBSCRIPTIONS))
      ? window.GILAIME_HOME_SUBSCRIPTIONS : [];
    if (countEl) countEl.textContent = '현재 구독 ' + list.length + '건';
    if (!container) return;
    if (list.length === 0) {
      container.innerHTML = '<p class="g-home-route-empty">구독 중인 노선이 없습니다.</p>';
      return;
    }
    container.innerHTML = '<ul class="g-home-route-ul">' + list.map(function (r) {
      return '<li><button type="button" class="g-home-route-item">' + escapeHtml(r.label || '구독 노선') + '</button></li>';
    }).join('') + '</ul>';
  }

  function setSavedTab(tab) {
    UI.savedTab = tab;
    var tabs = document.querySelectorAll('[data-saved-tab]');
    var panels = document.querySelectorAll('[data-saved-panel]');
    tabs.forEach(function (t) {
      t.classList.toggle('active', t.getAttribute('data-saved-tab') === tab);
    });
    panels.forEach(function (p) {
      p.classList.toggle('active', p.getAttribute('data-saved-panel') === tab);
    });
    if (tab === 'subscriptions') loadSubscriptionsPanel();
  }

  function loadSubscriptionsPanel() {
    var container = document.getElementById('g-saved-subscriptions-list');
    if (!container) return;
    var url = api('/api/index.php?path=subscription/routes');
    container.innerHTML = '<p class="g-saved-empty">불러오는 중…</p>';
    fetch(url, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data || !data.ok || !Array.isArray(data.routes)) {
          container.innerHTML = '<p class="g-saved-empty">노선 목록을 불러올 수 없습니다.</p>';
          return;
        }
        var routes = data.routes;
        if (routes.length === 0) {
          container.innerHTML = '<p class="g-saved-empty">노선이 없습니다.</p>';
          return;
        }
        var table = '<div class="table-responsive"><table class="table table-hover align-middle g-table g-table-dense mb-0">' +
          '<thead><tr><th class="mono">문서 ID</th><th>노선</th><th>구독</th></tr></thead><tbody>';
        routes.forEach(function (r) {
          var docId = r.doc_id;
          var routeLabel = (r.route_label || '').toString();
          var isSub = !!r.is_subscribed;
          var action = isSub ? 'unsubscribe' : 'subscribe';
          var btnClass = isSub ? 'btn btn-outline-secondary btn-sm sub-toggle' : 'btn btn-sm btn-gilaime-primary sub-toggle';
          var btnText = isSub ? '구독 해제' : '구독';
          var badge = isSub ? ' <span class="badge badge-g-published ms-1">구독중</span>' : '';
          table += '<tr><td>' + docId + '</td><td>' + escapeHtml(routeLabel) + badge + '</td><td>' +
            '<button type="button" class="' + btnClass + '" data-doc-id="' + docId + '" data-route-label="' + escapeHtml(routeLabel) + '" data-action="' + action + '">' + escapeHtml(btnText) + '</button></td></tr>';
        });
        table += '</tbody></table></div>';
        container.innerHTML = table;
        container.querySelectorAll('.sub-toggle').forEach(function (btn) {
          btn.addEventListener('click', function (e) {
            e.preventDefault();
            var docId = parseInt(btn.getAttribute('data-doc-id'), 10);
            var routeLabel = btn.getAttribute('data-route-label') || '';
            var action = btn.getAttribute('data-action') || '';
            if (!docId || !routeLabel || !action) return;
            btn.disabled = true;
            var toggleUrl = api('/api/index.php?path=subscription/toggle');
            fetch(toggleUrl, {
              method: 'POST',
              credentials: 'same-origin',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ doc_id: docId, route_label: routeLabel, action: action })
            })
              .then(function (res) { return res.json(); })
              .then(function (result) {
                if (result && result.ok) {
                  loadSubscriptionsPanel();
                  if (typeof renderSubscriptions === 'function') renderSubscriptions();
                  if (typeof window.GILAIME_HOME_SUBSCRIPTIONS !== 'undefined' && typeof fetchMyRoutes === 'function') fetchMyRoutes();
                } else {
                  alert('오류: ' + (result && result.error ? result.error : '알 수 없음'));
                  btn.disabled = false;
                }
              })
              .catch(function () {
                alert('요청에 실패했습니다');
                btn.disabled = false;
              });
          });
        });
      })
      .catch(function () {
        container.innerHTML = '<p class="g-saved-empty">노선 목록을 불러올 수 없습니다.</p>';
      });
  }

  function renderSavedView() {
    var placesList = document.getElementById('g-saved-places-list');
    var routesList = document.getElementById('g-saved-routes-list');
    var favPlaces = getPlaceFavs();
    var subList = (typeof window.GILAIME_HOME_SUBSCRIPTIONS !== 'undefined' && Array.isArray(window.GILAIME_HOME_SUBSCRIPTIONS))
      ? window.GILAIME_HOME_SUBSCRIPTIONS : [];

    if (placesList) {
      if (favPlaces.length === 0) {
        placesList.innerHTML = '<p class="g-saved-empty">저장한 장소가 없습니다.</p>';
      } else {
        placesList.innerHTML = '<ul class="g-saved-places-ul">' + favPlaces.map(function (p) {
          var label = (p.displayLabel || p.name || '').toString();
          return '<li><button type="button" class="g-saved-place-item" data-label="' + escapeHtml(label) + '" data-lat="' + (p.lat != null ? p.lat : '') + '" data-lng="' + (p.lng != null ? p.lng : '') + '">' + escapeHtml(label) + '</button></li>';
        }).join('') + '</ul>';
        placesList.querySelectorAll('.g-saved-place-item').forEach(function (btn) {
          btn.addEventListener('click', function () {
            var label = btn.getAttribute('data-label');
            var lat = parseFloat(btn.getAttribute('data-lat'));
            var lng = parseFloat(btn.getAttribute('data-lng'));
            if (lat && lng && map) {
              map.setView([lat, lng], 16);
              var place = { name: label, displayLabel: label, lat: lat, lng: lng };
              setSheetView('place', { place: place });
            }
          });
        });
      }
    }
    if (routesList) {
      if (subList.length === 0) {
        routesList.innerHTML = '<p class="g-saved-empty">구독 중인 노선이 없습니다.</p>';
      } else {
        routesList.innerHTML = '<ul class="g-home-route-ul">' + subList.map(function (r) {
          var label = r.label || '구독 노선';
          var targetId = (r.target_id || '').toString();
          var parts = targetId.split('_', 2);
          var docId = parts[0] || '';
          var routeLabel = parts[1] || label;
          var dataAttrs = targetId
            ? ' data-doc-id=\"' + String(docId) + '\" data-route-label=\"' + escapeHtml(routeLabel) + '\"'
            : '';
          return '<li><button type=\"button\" class=\"g-home-route-item g-saved-route-link\"' + dataAttrs + '>' + escapeHtml(label) + '</button></li>';
        }).join('') + '</ul>';
        routesList.querySelectorAll('.g-saved-route-link[data-doc-id][data-route-label]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            var docId = parseInt(btn.getAttribute('data-doc-id') || '0', 10);
            var routeLabel = btn.getAttribute('data-route-label') || '';
            if (!docId || !routeLabel) return;
            setUiState({
              sheetView: 'journey',
              sheetPayload: { docId: docId, routeLabel: routeLabel },
              sheet: 'full',
              sheet_state: 'full'
            });
          });
        });
      }
    }

    setSavedTab(UI.savedTab || 'places');
  }

  /** 구독 노선 여정/정류장 목록 뷰 (journey 시트) */
  function renderJourneyView(payload) {
    var metaEl = document.getElementById('g-journey-meta');
    var stopsEl = document.getElementById('g-journey-stops');
    if (!stopsEl) return;
    var docId = payload && payload.docId ? parseInt(payload.docId, 10) : 0;
    var routeLabel = payload && payload.routeLabel ? String(payload.routeLabel) : '';
    if (!docId || !routeLabel) {
      // URL 쿼리에서 보조 파싱 (직접 진입)
      try {
        var u = new URL(window.location.href);
        var d = parseInt(u.searchParams.get('doc_id') || '0', 10);
        var rl = u.searchParams.get('route_label') || '';
        if (d && rl) {
          docId = d;
          routeLabel = rl;
        }
      } catch (e) {}
    }
    if (!docId || !routeLabel) {
      if (metaEl) metaEl.textContent = '선택한 노선을 확인할 수 없습니다.';
      stopsEl.innerHTML = '<p class="g-saved-empty">노선 정보가 없습니다.</p>';
      return;
    }
    if (metaEl) {
      metaEl.textContent = '문서 ID ' + docId + ' / 노선 ' + routeLabel;
    }
    stopsEl.innerHTML = '<p class="g-saved-empty">정류장 순서를 불러오는 중…</p>';
    var url = api('/api/index.php?path=journey/route_stops&doc_id=' + encodeURIComponent(docId) + '&route_label=' + encodeURIComponent(routeLabel));
    fetch(url, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data || !data.ok) {
          stopsEl.innerHTML = '<p class="g-saved-empty">정류장 정보를 불러올 수 없습니다.</p>';
          return;
        }
        if (!data.is_allowed) {
          if (metaEl) metaEl.textContent = '선택한 노선을 확인할 수 없습니다.';
          stopsEl.innerHTML = '<p class="g-saved-empty">이 노선은 현재 계정에서 확인할 수 없습니다.</p>';
          return;
        }
        var list = Array.isArray(data.route_stops) ? data.route_stops : [];
        if (list.length === 0) {
          stopsEl.innerHTML = '<p class="g-saved-empty">활성 정류장 데이터가 없습니다.</p>';
          return;
        }
        var total = list.length;
        var html = '<table class="table table-hover align-middle g-table g-table-dense mb-0">' +
          '<thead><tr><th class="g-nowrap">순서</th><th class="g-nowrap">정류장 ID</th><th>정류장명</th><th>간단 안내</th></tr></thead><tbody>';
        list.forEach(function (stop, idx) {
          var order = stop.stop_order != null ? parseInt(stop.stop_order, 10) : (idx + 1);
          var hint = '중간 경유 정류장';
          if (idx === 0) hint = '출발 정류장';
          if (idx === total - 1) hint = '도착 정류장';
          html += '<tr>' +
            '<td class="g-nowrap">' + order + '</td>' +
            '<td class="g-nowrap">' + escapeHtml(String(stop.stop_id || '')) + '</td>' +
            '<td>' + escapeHtml(String(stop.stop_name || '')) + '</td>' +
            '<td>' + escapeHtml(hint) + '</td>' +
            '</tr>';
        });
        html += '</tbody></table>';
        stopsEl.innerHTML = html;
      })
      .catch(function () {
        stopsEl.innerHTML = '<p class="g-saved-empty">정류장 정보를 불러올 수 없습니다.</p>';
      });
  }

  function renderRecentRoutes() {
    var container = document.getElementById('g-home-recent');
    if (!container) return;
    var list = UI.myRoutesCache || [];
    if (list.length === 0) {
      container.innerHTML = '<p class="g-home-route-empty">최근 본 경로가 없습니다.</p>';
      return;
    }
    container.innerHTML = '<ul class="g-home-route-ul">' + list.map(function (r, i) {
      var label = (r.route_name || r.route_label || r.label || '경로') + (r.route_type === 'shuttle_temp' ? ' (셔틀)' : '');
      return '<li><button type="button" class="g-home-route-item" data-route-index="' + i + '">' + escapeHtml(String(label)) + '</button></li>';
    }).join('') + '</ul>';
    container.querySelectorAll('.g-home-route-item[data-route-index]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var idx = parseInt(btn.getAttribute('data-route-index'), 10);
        var r = UI.myRoutesCache[idx];
        if (r && map) drawRouteStub(r);
      });
    });
  }

  function submitRouteSearch(fromVal, toVal, includeShuttle) {
    if (!fromVal || !toVal) return;
    var url = api('/api/route/search.php');
    if (!url) return;
    var body = JSON.stringify({ from: fromVal, to: toVal, include_shuttle: !!includeShuttle });
    fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        UI.routeResults = json.routes || [];
        UI.lastRouteFromTo = { from: json.from_label || fromVal, to: json.to_label || toVal };
        UI.routeFromCoords = json.from_coords || null;
        UI.routeToCoords = json.to_coords || null;
        UI.routeDraft = { from: json.from_label || fromVal, to: json.to_label || toVal, modeFlags: { shuttle: !!includeShuttle } };
        setUiState({ routeResults: UI.routeResults });
        renderRouteResults(UI.routeResults, json.from_label, json.to_label);
        if (UI.sheetView === 'route') renderSheetRouteList(UI.routeResults);
      })
      .catch(function () {
        UI.routeResults = [];
        UI.routeFromCoords = null;
        UI.routeToCoords = null;
        renderRouteResults([], '', '');
        if (UI.sheetView === 'route') renderSheetRouteList([]);
      });
  }

  function renderSheetRouteList(routes) {
    var list = document.getElementById('g-sheet-route-list');
    var bannerEl = document.getElementById('g-sheet-route-shuttle-banner');
    if (!list) return;
    if (!routes || routes.length === 0) {
      list.innerHTML = '<p class="g-sheet-route-empty">검색 결과가 없습니다.</p>';
      if (bannerEl) { bannerEl.innerHTML = ''; bannerEl.style.display = 'none'; }
      return;
    }
    var fromLabel = (UI.lastRouteFromTo && UI.lastRouteFromTo.from) || '';
    var toLabel = (UI.lastRouteFromTo && UI.lastRouteFromTo.to) || '';
    var hasShuttleInResults = routes.some(function (r) { return r.route_type === 'shuttle_temp'; });
    var hasShuttleIssue = (UI.issuesCache || []).some(function (it) { return it.has_shuttle; });
    if (bannerEl) {
      if (hasShuttleInResults) {
        var issueTitle = (UI.issuesCache || []).filter(function (it) { return it.has_shuttle; })[0];
        var title = (issueTitle && issueTitle.title) ? (issueTitle.title.length > 18 ? issueTitle.title.substring(0, 15) + '…' : issueTitle.title) : '이슈';
        bannerEl.innerHTML = '<div class="g-sheet-route-shuttle-banner-inner">' +
          '<span class="g-route-shuttle-notice-icon" aria-hidden="true"></span>' +
          '<span>' + escapeHtml(title) + '로 인해 임시 셔틀버스 운행가능한 노선이 있습니다. 알림</span>' +
          '</div>';
        bannerEl.style.display = 'block';
      } else if (hasShuttleIssue) {
        bannerEl.innerHTML = '<div class="g-sheet-route-shuttle-banner-inner g-sheet-route-shuttle-cta">' +
          '<span>임시 셔틀버스 포함해서 길찾기</span>' +
          '<button type="button" class="g-btn-primary g-btn-sm" id="g-sheet-rerun-with-shuttle">임시 셔틀 포함해서 다시 보기</button>' +
          '</div>';
        bannerEl.style.display = 'block';
        var rerunBtn = document.getElementById('g-sheet-rerun-with-shuttle');
        if (rerunBtn) {
          rerunBtn.addEventListener('click', function () {
            var from = (UI.lastRouteFromTo && UI.lastRouteFromTo.from) || '';
            var to = (UI.lastRouteFromTo && UI.lastRouteFromTo.to) || '';
            if (from && to) submitRouteSearch(from, to, true);
          });
        }
      } else {
        bannerEl.innerHTML = '';
        bannerEl.style.display = 'none';
      }
    }
    var busIconSvg = '<span class="g-route-guide-icon" style="color:#66d400;display:inline-flex;align-items:center;">' +
      '<svg class="g-icon-svg g-icon-bus" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" style="flex-shrink:0;stroke:currentColor;fill:none;stroke-width:1.9;">' +
      '<rect x="4" y="5" width="16" height="14" rx="2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M4 11h16" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M8 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M16 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M6 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M18 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '</svg></span>';
    list.innerHTML = '<ul class="g-route-result-ul">' + routes.map(function (r, idx) {
      var mins = r.est_min != null ? r.est_min : '—';
      var label = (r.route_name || r.route_label || '경로') + (r.route_type === 'shuttle_temp' ? ' (셔틀)' : '');
      var headerLabel = idx === 0 ? '최적' : (idx === 1 ? '최소시간' : '경로 ' + (idx + 1));
      var shuttleSegmentNotice = r.route_type === 'shuttle_temp'
        ? '<div class="g-route-shuttle-segment-notice"><span class="g-route-shuttle-segment-icon" aria-hidden="true"></span> 이슈로 인해 셔틀버스 사용 구간</div>'
        : '';
      return '<li class="g-route-naver-card">' +
        '<button type="button" class="g-route-naver-card-inner" data-route-index="' + idx + '">' +
        shuttleSegmentNotice +
        '<div class="g-route-naver-header">' +
        '<span class="g-route-naver-label">' + escapeHtml(headerLabel) + '</span>' +
        '<span class="g-route-naver-time">' + escapeHtml(String(mins)) + '<span class="g-route-naver-time-unit">분</span></span>' +
        '<span class="g-route-naver-pin" aria-hidden="true"></span>' +
        '</div>' +
        '<div class="g-route-naver-meta">요금 정보</div>' +
        '<div class="g-route-naver-segment-bar">' +
        '<span class="g-route-naver-segment g-route-naver-segment-transit">' + escapeHtml(String(mins)) + '분</span>' +
        '</div>' +
        '<div class="g-route-naver-steps">' +
        '<span class="g-route-step-dot g-route-step-dot-start"></span> 출발 ··· <span class="g-route-step-dot g-route-step-dot-end"></span> 도착' +
        '</div>' +
        '<div class="g-route-naver-route-name">' + escapeHtml(label) + '</div>' +
        '</button>' +
        '<div class="g-route-result-actions">' +
        '<button type="button" class="g-route-naver-btn g-route-naver-btn-secondary" data-action="route-preview" data-route-index="' + idx + '">미리보기</button>' +
        '<button type="button" class="g-route-naver-btn g-route-guide-start-btn" data-action="route-guide" data-route-index="' + idx + '">' + busIconSvg + '바로 안내시작</button>' +
        '</div></li>';
    }).join('') + '</ul>';
    list.querySelectorAll('.g-route-naver-card-inner').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var idx = parseInt(btn.getAttribute('data-route-index'), 10);
        var r = UI.routeResults[idx];
        if (r) setSheetView('route_detail', { route: r });
      });
    });
    list.querySelectorAll('[data-action="route-preview"]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var idx = parseInt(btn.getAttribute('data-route-index'), 10);
        var route = (UI.routeResults || [])[idx];
        drawRouteOnMap(UI.routeFromCoords, UI.routeToCoords, route);
      });
    });
    list.querySelectorAll('[data-action="route-guide"]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var idx = parseInt(btn.getAttribute('data-route-index'), 10);
        var route = (UI.routeResults || [])[idx];
        drawRouteOnMap(UI.routeFromCoords, UI.routeToCoords, route);
        setUiState({ overlay_open: false });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
        if (route) setSheetView('route_detail', { route: route });
      });
    });
  }

  function applySelectedPlaceToMap(lat, lng) {
    if (!map || lat == null || lng == null) return;
    map.setView([lat, lng], 16);
    if (selectedPlaceMarker) selectedPlaceMarker.setLatLng([lat, lng]);
    else {
      try {
        selectedPlaceMarker = L.marker([lat, lng], { icon: gilimePinIcon }).addTo(map);
      } catch (e) {
        if (isDebug) console.warn('[G1] marker add failed', e);
      }
    }
  }

  function showSelectedPlacePanel(label) {
    var panel = document.getElementById('g-search-selected-place');
    var labelEl = panel && panel.querySelector('.g-search-selected-label');
    if (panel && labelEl) {
      labelEl.textContent = '선택: ' + (label || '');
      panel.style.display = 'block';
    }
  }

  function hideSelectedPlacePanel() {
    var panel = document.getElementById('g-search-selected-place');
    if (panel) panel.style.display = 'none';
  }

  function initSearchOverlay() {
    var overlay = document.getElementById('g-home-search-overlay') || document.getElementById('g-search-overlay');
    var trigger = document.getElementById('g-home-search-trigger') || document.getElementById('g-home-search-pill');
    var closeBtn = document.getElementById('g-home-overlay-close') || document.getElementById('g-search-close');
    var input = document.getElementById('g-search-input');
    if (!overlay || !trigger || !closeBtn) return;

    trigger.addEventListener('click', function (e) {
      e.preventDefault();
      setUiState({ overlayMode: 'search', overlay_open: true });
    });
    closeBtn.addEventListener('click', function () {
      setUiState({ overlay_open: false });
      setUiState({ overlayMode: 'search' });
    });
    overlay.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') setUiState({ overlay_open: false });
    });
    if (input) {
      input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          goToPlaceFromSearchQuery(input.value.trim());
        }
      });
    }

    var fromInput = document.getElementById('g-route-from');
    var toInput = document.getElementById('g-route-to');

    /* 출발/도착 입력 시 "바로 안내시작" 버튼 표시 */
    function bindRouteGuideStartOverlay() {
      updateRouteGuideStartOverlayVisibility();
      [fromInput, toInput].forEach(function (el) {
        if (!el) return;
        el.addEventListener('input', updateRouteGuideStartOverlayVisibility);
        el.addEventListener('change', updateRouteGuideStartOverlayVisibility);
      });
      var guideStartBtn = document.getElementById('g-route-guide-start-overlay-btn');
      if (guideStartBtn) {
        guideStartBtn.addEventListener('click', function () {
          var fromVal = (fromInput && fromInput.value) ? fromInput.value.trim() : '';
          var toVal = (toInput && toInput.value) ? toInput.value.trim() : '';
          if (!fromVal) { if (fromInput) fromInput.focus(); return; }
          if (!toVal) { if (toInput) toInput.focus(); return; }
          var shuttleEl = document.getElementById('g-route-include-shuttle');
          var includeShuttle = shuttleEl ? !!shuttleEl.checked : false;
          runOverlayRouteSearch(fromVal, toVal, includeShuttle, guideStartBtn);
        });
      }
    }
    bindRouteGuideStartOverlay();

    (function bindOverlayRouteResultBack() {
      var backBtn = document.getElementById('g-overlay-route-result-back-btn');
      if (!backBtn) return;
      backBtn.addEventListener('click', function () {
        if (UI.overlayMode === 'route_result') {
          setUiState({ overlayMode: 'route_input' });
        } else {
          var overlay = document.getElementById('g-home-search-overlay') || document.getElementById('g-search-overlay');
          var inner = overlay ? overlay.querySelector('.g-search-overlay-inner') : null;
          if (inner) inner.scrollTo({ top: 0, behavior: 'smooth' });
        }
      });
    })();

    (function bindOverlayRouteResultOnly() {
      var onlyBtn = document.getElementById('g-overlay-route-result-only-btn');
      if (!onlyBtn) return;
      onlyBtn.addEventListener('click', function () {
        setUiState({ overlayMode: 'route_result' });
      });
    })();

    function submitOverlayRoute() {
      if (!fromInput || !toInput) return;
      var fromVal = fromInput.value.trim();
      var toVal = toInput.value.trim();
      if (!fromVal) {
        fromInput.focus();
        return;
      }
      if (!toVal) {
        toInput.focus();
        return;
      }
      var shuttleEl = document.getElementById('g-route-include-shuttle');
      var includeShuttle = shuttleEl ? shuttleEl.checked : false;
      UI.lastRouteFromTo = { from: fromVal, to: toVal };
      setUiState({ overlay_open: false, overlayMode: 'search', sheet: 'half', tab: 'route' });
      if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
      setSheetView('route', { skipSearch: true, fromLabel: fromVal, toLabel: toVal });
      submitRouteSearch(fromVal, toVal, includeShuttle);
    }

    document.addEventListener('gilaime:route:place-select', function (e) {
      var d = e.detail || {};
      var lat = d.lat;
      var lng = d.lng;
      var label = (d.displayLabel || '').toString().trim();
      var inputId = (d.inputId || '').toString();
      if (inputId === 'g-search-input' && lat != null && lng != null) {
        addToRecentSearch(label);
        setUiState({ overlay_open: false, sheet: 'half' });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
        var place = { id: d.stopId || '', name: label, displayLabel: label, lat: lat, lng: lng, meta: '', stop_id: d.stopId, stop_name: d.stopName || label };
        applySelectedPlaceToMap(lat, lng);
        setSheetView('place', { place: place });
      }
      if ((inputId === 'g-route-from' || inputId === 'g-route-to') && lat != null && lng != null) {
        addToRecentSearch(label);
        if (inputId === 'g-route-from') {
          if (fromInput) fromInput.value = label || fromInput.value;
          UI.routeFromCoords = { lat: lat, lng: lng };
          updateRouteGuideStartOverlayVisibility();
        } else if (inputId === 'g-route-to' && toInput) {
          toInput.value = label || toInput.value;
          UI.routeToCoords = { lat: lat, lng: lng };
          submitOverlayRoute();
        }
      }
    });

    if (fromInput) {
      fromInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          e.stopPropagation();
          submitOverlayRoute();
        }
      });
    }
    if (toInput) {
      toInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          e.stopPropagation();
          submitOverlayRoute();
        }
      });
    }

    document.querySelectorAll('[data-overlay-tab]').forEach(function (tab) {
      tab.addEventListener('click', function () {
        var panelId = tab.getAttribute('data-overlay-tab');
        document.querySelectorAll('.g-overlay-tab').forEach(function (t) {
          var active = t.getAttribute('data-overlay-tab') === panelId;
          t.classList.toggle('active', active);
          t.setAttribute('aria-selected', String(active));
        });
        document.querySelectorAll('.g-overlay-tab-panel').forEach(function (p) {
          var show = p.getAttribute('data-overlay-panel') === panelId;
          p.style.display = show ? 'block' : 'none';
          p.setAttribute('aria-hidden', String(!show));
        });
      });
    });
    var shuttleCtaOverlay = document.querySelector('.g-overlay-shuttle-cta');
    if (shuttleCtaOverlay) {
      shuttleCtaOverlay.addEventListener('click', function (e) {
        e.preventDefault();
        setUiState({ overlay_open: false });
        setUiState({ tab: 'issue', sheet: 'full', sheet_state: 'full' });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('full');
      });
    }
  }

  function initBottomSheet() {
    var sheet = document.getElementById('g-home-bottom-sheet');
    var sheetHandle = document.getElementById('g-home-sheet-handle') || document.getElementById('g-sheet-handle') || document.getElementById('g-home-sheet-toggle');
    var mapCanvas = document.getElementById('g-home-map');
    if (!sheet || !sheetHandle) return;

    if (typeof window.GilaimeBottomSheetDetents === 'function') {
      detentsApi = window.GilaimeBottomSheetDetents(sheet, sheetHandle, {
        dragThresholdPx: 60,
        onStateChange: function (state) {
          stateUpdateFromDetents = true;
          setUiState({ sheet: state, sheet_state: state });
          stateUpdateFromDetents = false;
        }
      });
    }

    sheetHandle.addEventListener('click', function () {
      var s = sheet.dataset.sheetState || 'half';
      if (s === 'collapsed') setUiState({ sheet: 'half' });
      else if (s === 'half') setUiState({ sheet: 'full' });
      else setUiState({ sheet: 'half' });
    });

    if (mapCanvas) {
      mapCanvas.addEventListener('click', function (e) {
        if (e.target.closest('.leaflet-control')) return;
        setUiState({ sheet: 'collapsed' });
      });
    }

    document.querySelectorAll('[data-sheet-back]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (UI.sheetView === 'route_detail') {
          setSheetView('route');
          if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
          return;
        }
        if (UI.sheetView === 'route') {
          setSheetView('home_tabs');
          var last = UI.lastRouteFromTo || {};
          setUiState({ overlay_open: true, overlayMode: 'route_input' });
          openOverlayForRouteInput(last.from || '', last.to || '', false);
          return;
        }
        if (UI.sheetView === 'issue_detail' || UI.sheetView === 'issue_list') {
          setUiState({ sheetView: 'home_tabs', issueSelected: null });
          if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
          return;
        }
        setSheetView('home_tabs');
      });
    });

    document.querySelectorAll('[data-home-tab]').forEach(function (tab) {
      tab.addEventListener('click', function () {
        var t = tab.getAttribute('data-home-tab');
        setUiState({ tab: t, issueSelected: null });
      });
    });

    var savedView = document.getElementById('g-sheet-view-saved');
    if (savedView) {
      savedView.addEventListener('click', function (e) {
        var tabBtn = e.target && e.target.closest && e.target.closest('[data-saved-tab]');
        if (tabBtn) {
          var t = tabBtn.getAttribute('data-saved-tab');
          if (t) setSavedTab(t);
        }
      });
    }

    document.querySelectorAll('.g-btn-start-route').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        setUiState({ tab: 'route', sheet: 'full', sheet_state: 'full', route_mode: true });
      });
    });

    var fabRoute = document.querySelector('.g-fab-route');
    if (fabRoute) {
      fabRoute.addEventListener('click', function (e) {
        e.preventDefault();
        setUiState({ tab: 'route', sheet: 'full', sheet_state: 'full', route_mode: true });
      });
    }

    var sheetSubmit = document.getElementById('g-sheet-route-submit');
    if (sheetSubmit) {
      sheetSubmit.addEventListener('click', function () {
        var fromEl = document.getElementById('g-sheet-route-from');
        var toEl = document.getElementById('g-sheet-route-to');
        var shuttleEl = document.getElementById('g-route-include-shuttle');
        if (fromEl && toEl) {
          submitRouteSearch(fromEl.value.trim(), toEl.value.trim(), shuttleEl ? shuttleEl.checked : false);
        }
      });
    }
  }

  function initHomeMap() {
    var mapEl = document.getElementById('g-home-map');
    if (!mapEl) return;
    try {
      var center = [37.5665, 126.978];
      if (window.GILAIME_HOME_MAP && window.GILAIME_HOME_MAP.lat != null && window.GILAIME_HOME_MAP.lng != null) {
        center = [window.GILAIME_HOME_MAP.lat, window.GILAIME_HOME_MAP.lng];
      }
      map = L.map('g-home-map', { center: center, zoom: 14, zoomControl: false, attributionControl: false });
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
      var loadingEl = document.getElementById('g-home-map-loading');
      if (loadingEl) {
        map.whenReady(function () {
          loadingEl.style.display = 'none';
          loadingEl.setAttribute('aria-hidden', 'true');
        });
      }
    } catch (e) {
      console.error('[G1-ERROR] Map init failed:', e);
      var loadingEl = document.getElementById('g-home-map-loading');
      if (loadingEl) {
        loadingEl.textContent = '지도를 불러올 수 없습니다. 새로고침해 주세요.';
      }
    }
  }

  function initLocate() {
    function doLocate(e) {
      if (e) e.preventDefault();
      if (!map) return;
      if (!navigator.geolocation) {
        if (isDebug) console.warn('[G1] geolocation not supported');
        return;
      }
      navigator.geolocation.getCurrentPosition(
        function (pos) {
          map.setView([pos.coords.latitude, pos.coords.longitude], 16);
        },
        function (err) {
          if (isDebug) console.warn('[G1] locate failed:', err.code, err.message);
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
      );
    }
    var btn = document.getElementById('g-btn-locate');
    if (btn) btn.addEventListener('click', doLocate);
    var fab = document.getElementById('g-home-track-toggle-fab') || document.querySelector('[data-locate-fab]');
    if (fab) fab.addEventListener('click', doLocate);
  }

  function initSideDrawer() {
    var drawer = document.getElementById('g-side-drawer');
    var trigger = document.getElementById('g-nav-drawer-trigger') || document.getElementById('g-drawer-trigger');
    var closeBtn = document.getElementById('g-drawer-close');
    var backdrop = document.getElementById('g-drawer-backdrop');
    if (!drawer) return;
    function openDrawer() {
      drawer.setAttribute('aria-hidden', 'false');
      if (trigger) trigger.setAttribute('aria-expanded', 'true');
      document.body.classList.add('is-drawer-open');
    }
    function closeDrawer() {
      drawer.setAttribute('aria-hidden', 'true');
      if (trigger) trigger.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('is-drawer-open');
    }
    if (trigger) trigger.addEventListener('click', function (e) { e.preventDefault(); openDrawer(); });
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);
  }

  function initBottomNavIntercept() {
    var nav = document.querySelector('.g-bottom-nav');
    if (!nav) return;
    nav.querySelectorAll('a[href*="sheet=issue_list"], a[href*="issues.php"]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (window.location.pathname.indexOf('home') !== -1) {
          e.preventDefault();
          setSheetView('issue_list');
          if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('full');
        }
      });
    });
    nav.querySelectorAll('a[href*="route_finder.php"]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (window.location.pathname.indexOf('home') !== -1) {
          e.preventDefault();
          setUiState({ sheetView: 'home_tabs', tab: 'route' });
          renderSheetView('home_tabs');
        }
      });
    });
    nav.querySelectorAll('a[href*="sheet=saved"], a[href*="my_routes.php"]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (window.location.pathname.indexOf('home') !== -1) {
          e.preventDefault();
          setSheetView('saved');
          if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('half');
        }
      });
    });
  }

  /** Demo only (debug=1): panel to select temp_route_id and draw shuttle temp route on map. */
  function initDebugShuttleTempRoute() {
    var mapEl = document.getElementById('g-home-map');
    if (!mapEl || !mapEl.parentNode) return;
    var baseUrl = (typeof window.GILAIME_API_BASE !== 'undefined' ? window.GILAIME_API_BASE : '').toString().replace(/\/$/, '');
    if (!baseUrl && typeof window.location !== 'undefined') {
      var path = window.location.pathname;
      var match = path.match(/^(.*?)\/public\//);
      baseUrl = match ? (window.location.origin + match[1]) : window.location.origin;
    }
    var panel = document.createElement('div');
    panel.id = 'g-debug-shuttle-temp-panel';
    panel.setAttribute('aria-label', '데모: 임시 셔틀 노선');
    panel.className = 'g-debug-shuttle-temp-panel';
    panel.innerHTML =
      '<label for="g-debug-temp-route-id">임시 셔틀 노선</label>' +
      '<select id="g-debug-temp-route-id">' +
      '<option value="">선택</option><option value="10">10</option><option value="11">11</option><option value="12">12</option>' +
      '</select>' +
      '<button type="button" id="g-debug-shuttle-temp-show">노선 보기</button>';
    mapEl.parentNode.appendChild(panel);
    var showBtn = document.getElementById('g-debug-shuttle-temp-show');
    var selectEl = document.getElementById('g-debug-temp-route-id');
    if (showBtn && selectEl) {
      showBtn.addEventListener('click', function () {
        var id = selectEl.value;
        if (!id || !map) return;
        var url = baseUrl + '/public/api/index.php?path=v1/shuttle/temp_route/' + id + '&debug=1';
        fetch(url)
          .then(function (r) { if (!r.ok) throw new Error('fetch'); return r.json(); })
          .then(function (json) {
            if (json && json.ok && json.data && Array.isArray(json.data.stops)) {
              drawShuttleTempRouteOnMap(json.data.stops, json.data.route_label || '');
            } else {
              if (isDebug) console.warn('[G1-DEBUG] shuttle temp route: no stops in response');
            }
          })
          .catch(function (e) {
            if (isDebug) console.warn('[G1-DEBUG] shuttle temp route fetch failed:', e);
          });
      });
    }
  }

  function init() {
    initHomeMap();
    initBottomSheet();
    initSearchOverlay();
    initLocate();
    initSideDrawer();
    initBottomNavIntercept();
    if (isDebug) initDebugShuttleTempRoute();
    var shuttleCta = document.getElementById('g-home-shuttle-cta');
    if (shuttleCta) shuttleCta.addEventListener('click', function (e) {
      e.preventDefault();
      setUiState({ sheet: 'full', sheet_state: 'full', tab: 'issue', ctaTrigger: false });
    });
    var chipLatest = document.getElementById('g-home-chip-latest');
    if (chipLatest) chipLatest.addEventListener('click', function (e) {
      e.preventDefault();
      setSheetView('issue_list', { filter: 'all' });
      setUiState({ sheet: 'full', sheet_state: 'full', tab: 'issue' });
      if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('full');
    });
    document.querySelectorAll('#g-home-chips .g-chip-btn[data-mode]').forEach(function (btn) {
      var mode = btn.getAttribute('data-mode');
      if (mode === 'latest') return;
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        var filter = (mode === 'event' || mode === 'strike') ? mode : 'all';
        setSheetView('issue_list', { filter: filter });
        setUiState({ sheet: 'full', sheet_state: 'full', tab: 'issue', chipMode: filter === 'all' ? UI.chipMode : filter });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('full');
      });
    });
    document.querySelectorAll('.g-btn-issue-list-open').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        var filter = (btn.getAttribute('data-issue-list-filter') || 'all');
        setSheetView('issue_list', { filter: filter });
        setUiState({ sheet: 'full', sheet_state: 'full', tab: 'issue' });
        if (detentsApi && typeof detentsApi.applyState === 'function') detentsApi.applyState('full');
      });
    });
    var issueListFilters = document.getElementById('g-sheet-issue-list-filters');
    if (issueListFilters) {
      issueListFilters.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest && e.target.closest('.g-chip-btn[data-issue-list-filter]');
        if (!btn) return;
        e.preventDefault();
        var f = btn.getAttribute('data-issue-list-filter');
        if (f) {
          UI.issueListFilter = f;
          renderIssueListView({ filter: f });
        }
      });
    }
    setUiState({ overlay_open: false, sheet_state: 'half', sheetView: 'home_tabs', route_mode: false });
    /* SoT14: default on load sheet_state = half */
    /* 관리자 발행 이슈를 페이지와 함께 받으면 API 호출 없이 바텀시트에 바로 표시 */
    if (typeof window.GILAIME_HOME_ISSUES !== 'undefined' && Array.isArray(window.GILAIME_HOME_ISSUES)) {
      UI.issuesCache = window.GILAIME_HOME_ISSUES;
      renderIssueList();
      updateIssueHeadline();
    } else {
      fetchHomeIssues();
    }
    /* 새로고침 시 길찾기 오버레이 복원 (?overlay=route + sessionStorage draft) */
    if (urlParams.get('overlay') === 'route') {
      var draft = restoreRouteOverlayDraft();
      var fromEl = document.getElementById('g-route-from');
      var toEl = document.getElementById('g-route-to');
      var shuttleEl = document.getElementById('g-route-include-shuttle');
      if (fromEl) fromEl.value = draft.from || '';
      if (toEl) toEl.value = draft.to || '';
      if (shuttleEl) shuttleEl.checked = !!draft.shuttle;
      openOverlayForRouteInput(draft.from || '', draft.to || '', false);
      setTimeout(function () { updateRouteGuideStartOverlayVisibility(); }, 100);
    }
    /* 새로고침 시 바텀시트 상태 복원 (?view=&sheet=&tab= + sessionStorage) */
    /* Deep-link standard: sheet=issue_detail&id=N | sheet=issue_list (takes precedence) */
    (function restoreSheetState() {
      var view = urlParams.get('view');
      var sheet = urlParams.get('sheet');
      var tab = urlParams.get('tab');
      var issueId = urlParams.get('issue');
      var sheetParam = urlParams.get('sheet');
      var idParam = urlParams.get('id');
      if (sheetParam === 'issue_detail' && idParam) {
        view = 'issue_detail';
        issueId = String(idParam).trim();
        sheet = 'full';
      } else if (sheetParam === 'issue_list') {
        view = 'issue_list';
        if (!sheet || sheet === 'half') sheet = 'full';
      } else if (sheetParam === 'saved') {
        view = 'saved';
        if (!sheet || sheet === 'half') sheet = 'full';
      } else if (sheetParam === 'journey') {
        view = 'journey';
        if (!sheet || sheet === 'half') sheet = 'full';
      }
      if (!view && !sheet && !tab && !issueId) {
        window.__G1_HOME_SHEET_PERSIST_READY = true;
        return;
      }
      var stored = restoreSheetStateFromStorage();
      var next = {};
      if (sheet === 'collapsed' || sheet === 'half' || sheet === 'full') {
        next.sheet = sheet;
        next.sheet_state = sheet;
        if (sheet === 'full') next.ctaTrigger = false;
      }
      if (tab === 'issue' || tab === 'route') {
        next.tab = tab;
        next.route_mode = (tab === 'route');
      }
      if (view && SHEET_VIEWS.indexOf(view) !== -1) {
        next.sheetView = view;
        if (view === 'issue_detail' && issueId) {
          next.issueSelected = issueId;
          next.sheet = 'full';
          next.sheet_state = 'full';
        }
        if (view === 'issue_list') {
          var filterParam = urlParams.get('filter');
          if (filterParam !== null && filterParam !== '') next.issueListFilter = filterParam;
        }
        if (view === 'saved') {
          var st = urlParams.get('saved_tab');
          if (st === 'subscriptions' || st === 'routes' || st === 'places') next.savedTab = st;
        }
        if (stored) {
          if (view === 'place' && stored.selectedPlace) {
            next.selectedPlace = stored.selectedPlace;
            next.sheetPayload = { place: stored.selectedPlace };
          }
          if (view === 'route' && stored.lastRouteFromTo) {
            next.lastRouteFromTo = stored.lastRouteFromTo;
            if (stored.routeResults && stored.routeResults.length) next.routeResults = stored.routeResults;
            next.sheetPayload = { skipSearch: true, fromLabel: stored.lastRouteFromTo.from, toLabel: stored.lastRouteFromTo.to };
          }
          if (view === 'route_detail' && stored.selectedRoute) {
            next.selectedRoute = stored.selectedRoute;
            next.sheetPayload = { route: stored.selectedRoute };
          }
        }
      }
      if (Object.keys(next).length) {
        setUiState(next);
        setTimeout(function () {
          if (detentsApi && typeof detentsApi.applyState === 'function' && next.sheet) detentsApi.applyState(next.sheet);
        }, 50);
      }
      window.__G1_HOME_SHEET_PERSIST_READY = true;
    })();
    /* 배너·구독 노선: 페이지에 내려받은 데이터가 있으면 API 호출 생략 (DB 직접 로드) */
    if (typeof window.GILAIME_HOME_BANNERS !== 'undefined' && Array.isArray(window.GILAIME_HOME_BANNERS)) {
      UI.bannersCache = window.GILAIME_HOME_BANNERS;
    } else {
      fetchHomeBanners();
    }
    if (typeof window.GILAIME_HOME_SUBSCRIPTIONS !== 'undefined' && Array.isArray(window.GILAIME_HOME_SUBSCRIPTIONS)) {
      UI.myRoutesCache = window.GILAIME_HOME_SUBSCRIPTIONS;
      renderRecentRoutes();
    } else {
      fetchMyRoutes();
    }
    renderSubscriptions();
    if (typeof window.GilimeAutocomplete !== 'undefined' && window.GilimeAutocomplete.initAll) {
      window.GilimeAutocomplete.initAll(document);
    }
  }

  /** Headless phase: test triggers only. No full Place/Route UI. */
  window.__UI_TEST__ = {
    toPlace: function () {
      setSheetView('place', { place: { name: '테스트 장소', displayLabel: '테스트 장소', lat: 37.5, lng: 127.0 } });
    },
    toRoute: function () {
      setSheetView('route', { fromLabel: '금천구 가산동', toLabel: '테스트 도착지', routeResults: [] });
    },
    toRouteDetail: function () {
      setSheetView('route_detail', { route: { route_name: '테스트 경로', route_label: '테스트 경로', from_name: 'A', to_name: 'B' } });
    },
    reset: function () {
      setUiState({ sheetView: 'home_tabs', sheetState: 'half', sheet: 'half', selectedPlace: null, selectedRoute: null, sheetPayload: null });
    }
  };

  document.addEventListener('DOMContentLoaded', init);
})();
