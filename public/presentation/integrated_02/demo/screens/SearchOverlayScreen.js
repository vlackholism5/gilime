/**
 * 검색 오버레이: 출발/도착 입력 + 경로 검색 버튼
 */
(function (global) {
  var REG = global.GILIME_SCREEN_REGISTRY;

  function render(container, data) {
    if (!container) return;
    container.innerHTML =
      '<div class="demo-device-inner">' +
        '<div class="demo-map-area"></div>' +
        '<div id="demo-search-overlay" class="demo-overlay demo-overlay-visible" role="dialog" aria-label="검색">' +
          '<div class="demo-overlay-inner">' +
            '<div class="demo-overlay-header">' +
              '<span class="demo-overlay-pill">정류장 또는 지하철역 검색</span>' +
              '<button type="button" class="demo-overlay-close" aria-label="닫기">닫기</button>' +
            '</div>' +
            '<div class="demo-overlay-tabs">' +
              '<span class="demo-overlay-tab active">최근검색</span>' +
              '<span class="demo-overlay-tab">셔틀버스</span>' +
            '</div>' +
            '<p class="demo-overlay-hint">출발지·도착지를 입력하거나 길찾기 버튼을 누르세요.</p>' +
            '<div class="demo-route-block">' +
              '<div class="demo-route-row">' +
                '<span class="demo-route-dot demo-route-dot-from"></span>' +
                '<span class="demo-route-from demo-route-label">출발지</span>' +
              '</div>' +
              '<div class="demo-route-row">' +
                '<span class="demo-route-dot demo-route-dot-to"></span>' +
                '<span class="demo-route-to demo-route-label">도착지</span>' +
              '</div>' +
              '<label class="demo-route-option">' +
                '<input type="checkbox" class="demo-route-include-shuttle" checked /> 임시 셔틀 포함' +
              '</label>' +
              '<button type="button" class="demo-route-search-btn">경로 검색</button>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</div>';
  }

  function getElementsForStep(stepIndex, container) {
    var overlay = container && container.querySelector('#demo-search-overlay');
    if (stepIndex === 0 || stepIndex === 1) return overlay ? [overlay] : [];
    return overlay ? [overlay] : [];
  }

  if (REG) REG.register('SearchOverlay', { render: render, getElementsForStep: getElementsForStep });
  global.GILIME_SEARCH_OVERLAY_SCREEN = { render: render, getElementsForStep: getElementsForStep };
})(typeof window !== 'undefined' ? window : this);
