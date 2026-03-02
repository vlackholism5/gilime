(function () {
  'use strict';

  window.__G1_HOME_MAP_JS_LOADED = true;
  const urlParams = new URLSearchParams(window.location.search);
  const isDebug = urlParams.get('debug') === '1';
  if (window.__G1_HOME_MAP_INIT_DONE) return;
  window.__G1_HOME_MAP_INIT_DONE = true;

  const apiBase = (typeof window.GILAIME_API_BASE !== 'undefined') ? window.GILAIME_API_BASE : '';
  function api(path) {
    var base = (apiBase || '').replace(/\/$/, '');
    if (base && path.indexOf('/api/') === 0 && base.indexOf('/public') === -1) base = base + '/public';
    return (base || '') + path;
  }

  let map = null;
  let detentsApi = null;

  // --- Single UI state (single source of truth) ---
  // G1-HOME contract: overlay_open, sheet_state, route_mode
  const UI = {
    overlay: 'closed',
    sheet: 'half',
    tab: 'issue',
    route_mode: false,
    issueSelected: null,
    routeDraft: { from: '', to: '', modeFlags: { shuttle: false } },
    routeResults: [],
    routeFromLabel: '',
    routeToLabel: '',
    routeFromCoords: null,
    routeToCoords: null,
    issuesCache: [],
    bannersCache: [],
    myRoutesCache: []
  };

  /** SoT14: Single entry for UI. Overlay open → body class only; map/sheet pointer-events scoped in CSS (04_shell_overlays). */
  function setUiState(next) {
    const prev = { ...UI };
    if (typeof next.overlay_open !== 'undefined') UI.overlay = next.overlay_open ? 'open' : 'closed';
    if (typeof next.overlay !== 'undefined') UI.overlay = next.overlay;
    if (typeof next.sheet_state !== 'undefined') UI.sheet = next.sheet_state;
    if (typeof next.sheet !== 'undefined') UI.sheet = next.sheet;
    if (typeof next.route_mode !== 'undefined') UI.route_mode = next.route_mode;
    if (typeof next.tab !== 'undefined') {
      UI.tab = next.tab;
      if (next.tab === 'route') UI.route_mode = true;
      if (next.tab === 'issue') UI.route_mode = false;
    }
    if (typeof next.issueSelected !== 'undefined') UI.issueSelected = next.issueSelected;
    if (typeof next.routeDraft !== 'undefined') UI.routeDraft = { ...UI.routeDraft, ...next.routeDraft };
    if (typeof next.routeResults !== 'undefined') UI.routeResults = next.routeResults || [];
    if (typeof next.routeFromLabel !== 'undefined') UI.routeFromLabel = next.routeFromLabel || '';
    if (typeof next.routeToLabel !== 'undefined') UI.routeToLabel = next.routeToLabel || '';
    if (typeof next.routeFromCoords !== 'undefined') UI.routeFromCoords = next.routeFromCoords || null;
    if (typeof next.routeToCoords !== 'undefined') UI.routeToCoords = next.routeToCoords || null;

    const overlayEl = document.getElementById('g-home-search-overlay') || document.getElementById('g-search-overlay');
    const sheetEl = document.getElementById('g-home-bottom-sheet');
    const pill = document.getElementById('g-home-search-trigger') || document.getElementById('g-home-search-pill');
    const searchInput = document.getElementById('g-search-input');
    const tabs = document.querySelectorAll('[data-home-tab]');
    const panels = document.querySelectorAll('[data-home-panel]');
    const detailPanel = document.getElementById('g-issue-detail');
    const routeFromInput = document.getElementById('g-sheet-route-from');

    if (overlayEl) {
      const isOpen = UI.overlay === 'open';
      overlayEl.style.display = isOpen ? 'flex' : 'none';
      overlayEl.setAttribute('aria-hidden', String(!isOpen));
      document.body.classList.toggle('is-overlay-open', isOpen);
      if (isOpen && searchInput) searchInput.focus();
      else if (!isOpen && pill) pill.focus();
    }
    /* SoT14: No global pointer-events on body; 04_shell_overlays.css scopes pointer-events: none to #g-home-map and #g-home-bottom-sheet when body.is-overlay-open */

    if ((typeof next.sheet !== 'undefined' || typeof next.sheet_state !== 'undefined') && sheetEl && detentsApi && typeof detentsApi.applyState === 'function') {
      detentsApi.applyState(UI.sheet);
    }

    if (sheetEl) {
      sheetEl.classList.toggle('is-issue-tab', UI.tab === 'issue');
    }
    var shuttleLayer = document.getElementById('g-home-shuttle-cta-layer');
    if (shuttleLayer) {
      shuttleLayer.setAttribute('aria-hidden', String(UI.tab !== 'issue'));
    }

    tabs.forEach(function (t) {
      t.classList.toggle('active', t.getAttribute('data-home-tab') === UI.tab);
    });
    panels.forEach(function (p) {
      p.classList.toggle('active', p.getAttribute('data-home-panel') === UI.tab);
    });

    if (detailPanel) {
      const showDetail = UI.tab === 'issue' && UI.issueSelected != null;
      detailPanel.style.display = showDetail ? 'block' : 'none';
      detailPanel.setAttribute('aria-hidden', String(!showDetail));
      if (showDetail) renderIssueDetail(UI.issueSelected);
    }

  }

  function renderIssueDetail(issueId) {
    const panel = document.getElementById('g-issue-detail');
    if (!panel) return;
    const issue = UI.issuesCache.find(function (i) { return i.id === issueId; });
    if (!issue) {
      panel.innerHTML = '<p>이슈 정보를 불러올 수 없습니다.</p>';
      return;
    }
    const hasShuttle = !!issue.has_shuttle;
    var scopeLabel = issue.scope_label || issue.route_label || issue.event_type || '';
    var updatedAt = issue.updated_at || issue.published_at || issue.created_at || '';
    var severity = issue.severity || 'info';
    var badges = [];
    if (severity && severity !== 'info') badges.push('<span class="g-issue-badge g-issue-badge-' + severity + '">' + escapeHtml(severity) + '</span>');
    if (hasShuttle) badges.push('<span class="g-issue-badge g-issue-badge-shuttle">임시셔틀</span>');
    panel.innerHTML =
      '<div class="g-issue-detail-header">' +
      '<strong class="g-issue-detail-title">' + escapeHtml(issue.title || '') + '</strong>' +
      '<span class="g-issue-detail-meta">' + escapeHtml(scopeLabel) + ' · ' + escapeHtml(String(updatedAt)) + '</span>' +
      (badges.length ? '<div class="g-issue-detail-badges">' + badges.join('') + '</div>' : '') +
      '</div>' +
      '<div class="g-issue-detail-body">' + escapeHtml(issue.body || '') + '</div>' +
      (hasShuttle ? '<p class="g-issue-shuttle-cta"><button type="button" class="g-chip-btn g-shuttle-toggle">임시셔틀 적용</button></p>' : '') +
      '<div class="g-issue-detail-actions">' +
      '<button type="button" class="btn btn-primary btn-sm g-btn-start-route-detail">경로 보기</button>' +
      '</div>';
    panel.querySelectorAll('.g-btn-start-route-detail').forEach(function (btn) {
      btn.addEventListener('click', function () {
        setUiState({ tab: 'route', sheet: 'full', issueSelected: null });
        var fromEl = document.getElementById('g-sheet-route-from');
        if (fromEl) setTimeout(function () { fromEl.focus(); }, 150);
      });
    });
    panel.querySelectorAll('.g-shuttle-toggle').forEach(function (btn) {
      btn.addEventListener('click', function () {
        UI.routeDraft.modeFlags = UI.routeDraft.modeFlags || {};
        UI.routeDraft.modeFlags.shuttle = !UI.routeDraft.modeFlags.shuttle;
        btn.textContent = UI.routeDraft.modeFlags.shuttle ? '임시셔틀 적용됨' : '임시셔틀 적용';
        var shuttleCheck = document.getElementById('g-route-include-shuttle');
        if (shuttleCheck) shuttleCheck.checked = UI.routeDraft.modeFlags.shuttle;
        var fromEl = document.getElementById('g-sheet-route-from');
        var toEl = document.getElementById('g-sheet-route-to');
        if (fromEl && toEl && fromEl.value.trim() && toEl.value.trim()) {
          submitRouteSearch(fromEl.value.trim(), toEl.value.trim(), UI.routeDraft.modeFlags.shuttle);
        }
      });
    });
  }

  function escapeHtml(s) {
    const div = document.createElement('div');
    div.textContent = s;
    return div.innerHTML;
  }

  function renderIssueList() {
    const list = document.getElementById('g-home-issue-list');
    if (!list) return;
    if (UI.issuesCache.length === 0) {
      list.innerHTML = '<div class="g-home-issue-empty g-home-issue-empty-grid">' +
        '<div class="g-home-issue-placeholder"><div class="g-home-issue-placeholder-thumb"></div><span class="g-home-issue-placeholder-title">등록된 이슈가 없습니다</span></div>' +
        '<div class="g-home-issue-placeholder"><div class="g-home-issue-placeholder-thumb"></div><span class="g-home-issue-placeholder-title"></span></div>' +
        '</div>';
      return;
    }
    list.innerHTML = '<div class="g-home-issue-grid">' + UI.issuesCache.map(function (it, i) {
      var title = it.title || '';
      var thumbUrl = it.thumb_url || it.image_url || '';
      var hashtag = (it.event_type || it.scope_label || '').toString().trim();
      if (hashtag && hashtag.indexOf('#') !== 0) hashtag = '#' + hashtag;
      if (!hashtag) hashtag = '#이슈';
      return (
        '<button type="button" class="g-home-issue-card g-home-issue-card-tile ' + (i === 0 ? 'is-featured' : '') + '" data-issue-id="' + it.id + '">' +
        '<div class="g-home-issue-card-thumb">' +
        (thumbUrl ? '<img class="g-home-issue-card-img" src="' + escapeHtml(thumbUrl) + '" alt="" />' : '<span class="g-home-issue-card-thumb-placeholder"></span>') +
        '<span class="g-home-issue-card-thumb-overlay" aria-hidden="true"></span>' +
        '<span class="g-home-issue-card-rank">' + (i + 1) + '</span>' +
        '<button type="button" class="g-home-issue-card-fav" data-issue-id="' + it.id + '" aria-label="즐겨찾기"><svg class="g-icon-svg" viewBox="0 0 24 24"><use href="' + (window.GILAIME_API_BASE || '') + '/public/assets/icons/gilaime_nav.svg#icon-star"></use></svg></button>' +
        '<span class="g-home-issue-card-hashtag">' + escapeHtml(hashtag) + '</span>' +
        '</div>' +
        '<div class="g-home-issue-card-footer">' +
        '<span class="g-home-issue-card-title">' + escapeHtml(title) + '</span>' +
        '</div>' +
        '</button>'
      );
    }).join('') + '</div>';
    list.querySelectorAll('.g-home-issue-card').forEach(function (el) {
      el.addEventListener('click', function (e) {
        if (e.target.closest('.g-home-issue-card-fav')) return;
        e.preventDefault();
        var id = parseInt(el.getAttribute('data-issue-id'), 10);
        setUiState({ tab: 'issue', sheet: 'full', issueSelected: id });
      });
    });
    list.querySelectorAll('.g-home-issue-card-fav').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var id = parseInt(btn.getAttribute('data-issue-id'), 10);
        btn.classList.toggle('is-active');
        if (isDebug) console.log('[G1-DEBUG] favorite toggle issue_id=', id);
      });
    });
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
    container.style.display = 'block';
    var busIconSvg = '<span class="g-route-guide-icon" style="color:#66d400;display:inline-flex;align-items:center;">' +
      '<svg class="g-icon-svg g-icon-bus" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" style="flex-shrink:0;stroke:currentColor;fill:none;stroke-width:1.9;">' +
      '<rect x="4" y="5" width="16" height="14" rx="2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M4 11h16" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M8 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M16 15h.01" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M6 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '<path d="M18 19v2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>' +
      '</svg></span>';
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
        drawRouteOnMap(UI.routeFromCoords, UI.routeToCoords);
      });
    });
    container.querySelectorAll('[data-action="route-guide"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var idx = parseInt(btn.getAttribute('data-route-index'), 10);
        drawRouteOnMap(UI.routeFromCoords, UI.routeToCoords);
        var from = (UI.routeDraft && UI.routeDraft.from) ? encodeURIComponent(UI.routeDraft.from) : encodeURIComponent(UI.routeFromLabel || '');
        var to = (UI.routeDraft && UI.routeDraft.to) ? encodeURIComponent(UI.routeDraft.to) : encodeURIComponent(UI.routeToLabel || '');
        var shuttle = (UI.routeDraft && UI.routeDraft.modeFlags && UI.routeDraft.modeFlags.shuttle) ? '1' : '0';
        var url = (typeof window.GILAIME_USER_BASE !== 'undefined' ? window.GILAIME_USER_BASE : '') + '/route_finder.php?step=result&from=' + from + '&to=' + to + '&include_shuttle=' + shuttle;
        window.location.href = url;
      });
    });
  }

  /** 지도에 출발·도착 좌표로 노선 폴리라인 표시 (미리보기/안내시작) */
  function drawRouteOnMap(fromCoords, toCoords) {
    if (!map || !window.L) return;
    try {
      if (window.__gHomeRouteLayer) {
        map.removeLayer(window.__gHomeRouteLayer);
        window.__gHomeRouteLayer = null;
      }
      if (window.__gHomeRouteMarkers) {
        window.__gHomeRouteMarkers.forEach(function (m) { map.removeLayer(m); });
        window.__gHomeRouteMarkers = null;
      }
      if (fromCoords && toCoords && fromCoords.lat != null && fromCoords.lng != null && toCoords.lat != null && toCoords.lng != null) {
        var from = L.latLng(fromCoords.lat, fromCoords.lng);
        var to = L.latLng(toCoords.lat, toCoords.lng);
        window.__gHomeRouteLayer = L.polyline([from, to], { color: '#2563eb', weight: 5, opacity: 0.9 }).addTo(map);
        var bounds = L.latLngBounds([from, to]).pad(0.1);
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

  function fetchHomeIssues() {
    var url = api('/api/home/issues.php') + '?limit=20';
    if (!url) return;
    fetch(url)
      .then(function (r) { return r.json(); })
      .then(function (json) {
        UI.issuesCache = json.items || [];
        renderIssueList();
        updateIssueHeadline();
      })
      .catch(function () {
        UI.issuesCache = [];
        renderIssueList();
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
    if (!container) return;
    var list = (typeof window.GILAIME_HOME_SUBSCRIPTIONS !== 'undefined' && Array.isArray(window.GILAIME_HOME_SUBSCRIPTIONS))
      ? window.GILAIME_HOME_SUBSCRIPTIONS : [];
    if (list.length === 0) {
      container.innerHTML = '<p class="g-home-route-empty">저장한 경로가 없습니다. 자주가는 경로를 저장해보세요!</p>';
      return;
    }
    container.innerHTML = '<ul class="g-home-route-ul">' + list.map(function (r) {
      return '<li><button type="button" class="g-home-route-item">' + escapeHtml(r.label || '구독 노선') + '</button></li>';
    }).join('') + '</ul>';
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
        setUiState({
          routeResults: UI.routeResults,
          routeFromLabel: json.from_label || '',
          routeToLabel: json.to_label || '',
          routeFromCoords: json.from_coords || null,
          routeToCoords: json.to_coords || null,
          routeDraft: { from: fromVal, to: toVal, modeFlags: { shuttle: !!includeShuttle } }
        });
        renderRouteResults(UI.routeResults, json.from_label, json.to_label);
      })
      .catch(function () {
        UI.routeResults = [];
        renderRouteResults([], '', '');
      });
  }

  function initSearchOverlay() {
    var overlay = document.getElementById('g-home-search-overlay') || document.getElementById('g-search-overlay');
    var trigger = document.getElementById('g-home-search-trigger') || document.getElementById('g-home-search-pill');
    var closeBtn = document.getElementById('g-home-overlay-close') || document.getElementById('g-search-close');
    var input = document.getElementById('g-search-input');
    if (!overlay || !trigger || !closeBtn) return;

    trigger.addEventListener('click', function (e) {
      e.preventDefault();
      setUiState({ overlay_open: true });
    });
    closeBtn.addEventListener('click', function () {
      setUiState({ overlay_open: false });
    });
    overlay.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') setUiState({ overlay_open: false });
    });

    var submitOverlay = document.getElementById('g-route-submit-overlay');
    if (submitOverlay) {
      submitOverlay.addEventListener('click', function () {
        var fromEl = document.getElementById('g-route-from');
        var toEl = document.getElementById('g-route-to');
        if (fromEl && toEl) {
          setUiState({ overlay_open: false, sheet_state: 'full', route_mode: true, tab: 'route', routeDraft: { from: fromEl.value.trim(), to: toEl.value.trim() } });
          submitRouteSearch(fromEl.value.trim(), toEl.value.trim(), false);
        }
      });
    }
  }

  function initBottomSheet() {
    var sheet = document.getElementById('g-home-bottom-sheet');
    var sheetHandle = document.getElementById('g-home-sheet-handle') || document.getElementById('g-sheet-handle') || document.getElementById('g-home-sheet-toggle');
    var mapCanvas = document.getElementById('g-home-map');
    if (!sheet || !sheetHandle) return;

    if (typeof window.GilaimeBottomSheetDetents === 'function') {
      detentsApi = window.GilaimeBottomSheetDetents(sheet, sheetHandle, { dragThresholdPx: 60 });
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

    document.querySelectorAll('[data-home-tab]').forEach(function (tab) {
      tab.addEventListener('click', function () {
        var t = tab.getAttribute('data-home-tab');
        setUiState({ tab: t, issueSelected: null });
      });
    });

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
    } catch (e) {
      console.error('[G1-ERROR] Map init failed:', e);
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

  function init() {
    initHomeMap();
    initBottomSheet();
    initSearchOverlay();
    initLocate();
    var shuttleCta = document.getElementById('g-home-shuttle-cta');
    if (shuttleCta) shuttleCta.addEventListener('click', function (e) { e.preventDefault(); setUiState({ tab: 'issue', sheet: 'full', sheet_state: 'full' }); });
    var chipLatest = document.getElementById('g-home-chip-latest');
    if (chipLatest) chipLatest.addEventListener('click', function (e) { e.preventDefault(); setUiState({ tab: 'issue', sheet: 'full' }); });
    setUiState({ overlay_open: false, sheet_state: 'half', route_mode: false });
    /* SoT14: default on load sheet_state = half */
    fetchHomeIssues();
    fetchHomeBanners();
    fetchMyRoutes();
    renderSubscriptions();
    if (typeof window.GilimeAutocomplete !== 'undefined' && window.GilimeAutocomplete.initAll) {
      window.GilimeAutocomplete.initAll(document);
    }
  }

  document.addEventListener('DOMContentLoaded', init);
})();
