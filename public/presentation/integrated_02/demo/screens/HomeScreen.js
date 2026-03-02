/**
 * Home 화면: 지도 영역 + 검색창 + 바텀 시트(이슈 Top3)
 * render(container, data) → DOM 채움
 * getElementsForStep(stepIndex, container) → 애니메이션 대상 노드 반환
 */
(function (global) {
  var REG = global.GILIME_SCREEN_REGISTRY;

  function render(container, data) {
    if (!container) return;
    var items = (data && data.items) ? data.items : [];
    container.innerHTML =
      '<div class="demo-device-inner">' +
        '<div class="demo-map-area"></div>' +
        '<div class="demo-top">' +
          '<div class="demo-searchbar-wrap">' +
            '<span class="demo-search-pill">금천구 가산동</span>' +
            '<button type="button" class="demo-cta-icon" aria-label="검색"><span class="demo-icon-search"></span></button>' +
            '<button type="button" class="demo-locate" aria-label="현재 위치"><span class="demo-icon-locate"></span></button>' +
          '</div>' +
          '<div class="demo-chips">' +
            '<span class="demo-chip">행사</span>' +
            '<span class="demo-chip">파업</span>' +
            '<span class="demo-chip demo-chip-active">최신이슈 ' + items.length + '건</span>' +
          '</div>' +
        '</div>' +
        '<section class="demo-sheet demo-sheet-half">' +
          '<div class="demo-sheet-handle"></div>' +
          '<div class="demo-sheet-tabs">' +
            '<button type="button" class="demo-sheet-tab active">지금 뜨는 이슈</button>' +
            '<button type="button" class="demo-sheet-tab">셔틀버스 노선구독</button>' +
          '</div>' +
          '<div class="demo-sheet-content">' +
            '<h2 class="demo-section-title">지금 이슈 Top3</h2>' +
            '<div class="demo-issue-list" id="demo-home-issue-list"></div>' +
            '<button type="button" class="demo-cta-banner">지금 운행하는 셔틀버스가 궁금하다면?</button>' +
          '</div>' +
        '</section>' +
      '</div>';

    var listEl = container.querySelector('#demo-home-issue-list');
    if (listEl && items.length) {
      items.slice(0, 3).forEach(function (item) {
        var card = document.createElement('div');
        card.className = 'demo-issue-card';
        card.innerHTML = '<span class="demo-issue-card-title">' + escapeHtml(item.title) + '</span>' +
          (item.route_label ? '<span class="demo-issue-tag">' + escapeHtml(item.route_label) + '</span>' : '');
        listEl.appendChild(card);
      });
    }
  }

  function getElementsForStep(stepIndex, container) {
    var inner = container && container.querySelector('.demo-device-inner');
    var list = container && container.querySelectorAll('.demo-issue-card');
    if (stepIndex === 0) return inner ? [inner] : [];
    if (stepIndex === 1 && list && list.length) return Array.prototype.slice.call(list);
    return inner ? [inner] : [];
  }

  function escapeHtml(s) {
    if (typeof s !== 'string') return '';
    var div = document.createElement('div');
    div.textContent = s;
    return div.innerHTML;
  }

  if (REG) {
    REG.register('home', { render: render, getElementsForStep: getElementsForStep });
    REG.register('Home', { render: render, getElementsForStep: getElementsForStep });
  }
  global.GILIME_HOME_SCREEN = { render: render, getElementsForStep: getElementsForStep };
})(typeof window !== 'undefined' ? window : this);
