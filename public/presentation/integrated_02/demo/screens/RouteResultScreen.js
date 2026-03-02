/**
 * 경로 결과 화면: 출발→도착 요약 + routes 목록
 */
(function (global) {
  var REG = global.GILIME_SCREEN_REGISTRY;

  function render(container, data) {
    if (!container) return;
    var fromLabel = (data && data.from_label) ? data.from_label : '출발';
    var toLabel = (data && data.to_label) ? data.to_label : '도착';
    var routes = (data && data.routes) ? data.routes : [];

    var listHtml = routes.map(function (r, i) {
      var typeLabel = r.route_type === 'subway' ? '지하철' : r.route_type === 'shuttle_temp' ? '임시 셔틀' : '버스';
      return '<li class="demo-route-result-item">' +
        '<span class="demo-route-result-rank">' + (i + 1) + '</span>' +
        '<span class="demo-route-result-type">' + escapeHtml(typeLabel) + '</span>' +
        '<span class="demo-route-result-time">약 ' + (r.est_min || 0) + '분</span>' +
        '<span class="demo-route-result-summary">' + escapeHtml(r.stops_summary || '') + '</span>' +
        '</li>';
    }).join('');

    container.innerHTML =
      '<div class="demo-device-inner">' +
        '<div class="demo-map-area"></div>' +
        '<div class="demo-sheet demo-sheet-half demo-sheet-result">' +
          '<div class="demo-sheet-handle"></div>' +
          '<h2 class="demo-section-title">경로 결과</h2>' +
          '<p class="demo-result-od">' + escapeHtml(fromLabel) + ' → ' + escapeHtml(toLabel) + '</p>' +
          '<ul class="demo-route-result-list" id="demo-route-result-list">' + listHtml + '</ul>' +
        '</div>' +
      '</div>';
  }

  function getElementsForStep(stepIndex, container) {
    var list = container && container.querySelectorAll('.demo-route-result-item');
    if (list && list.length) return Array.prototype.slice.call(list);
    var inner = container && container.querySelector('.demo-device-inner');
    return inner ? [inner] : [];
  }

  function escapeHtml(s) {
    if (typeof s !== 'string') return '';
    var div = document.createElement('div');
    div.textContent = s;
    return div.innerHTML;
  }

  if (REG) REG.register('RouteResult', { render: render, getElementsForStep: getElementsForStep });
  global.GILIME_ROUTE_RESULT_SCREEN = { render: render, getElementsForStep: getElementsForStep };
})(typeof window !== 'undefined' ? window : this);
