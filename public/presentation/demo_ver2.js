/**
 * Gilime_ver2 — 슬라이드 네비게이션 및 디바이스 상태 연동
 * 4모드 × 4페이지 = 16 슬라이드, 예시: 영등포역 → 문래역
 */
(function () {
  'use strict';

  const slides = typeof window.GILAIME_VER2_SLIDES !== 'undefined' ? window.GILAIME_VER2_SLIDES : [];
  const example = typeof window.GILAIME_VER2_EXAMPLE !== 'undefined' ? window.GILAIME_VER2_EXAMPLE : { from: '영등포역', to: '문래역' };
  let currentIndex = 0;

  const shell = document.querySelector('.g-ver2-device-shell');
  const sheet = document.getElementById('g-ver2-bottom-sheet');
  const overlay = document.getElementById('g-ver2-search-overlay');
  const overlaySearchBlock = document.getElementById('g-ver2-overlay-search-block');
  const overlayRouteInput = document.getElementById('g-ver2-overlay-route-input');
  const overlayRouteResult = document.getElementById('g-ver2-overlay-route-result');
  const sheetRouteResult = document.getElementById('g-ver2-sheet-route-result');
  const breadcrumb = document.getElementById('g-ver2-breadcrumb');
  const slideIndicator = document.getElementById('g-ver2-slide-indicator');
  const contentTitle = document.getElementById('g-ver2-content-title');
  const contentDesc = document.getElementById('g-ver2-content-desc');
  const prevBtn = document.getElementById('g-ver2-prev');
  const nextBtn = document.getElementById('g-ver2-next');
  const modeBtns = document.querySelectorAll('.g-ver2-mode-btn');

  function getSlide() {
    return slides[currentIndex] || slides[0];
  }

  function updateBreadcrumb() {
    const s = getSlide();
    if (breadcrumb) {
      breadcrumb.textContent = 'Gilime_ver2 · 모드 ' + s.mode + ' — ' + s.page + '/4';
    }
    if (slideIndicator) {
      slideIndicator.textContent = s.mode + '-' + s.page;
    }
  }

  function updateContent() {
    const s = getSlide();
    if (contentTitle) contentTitle.textContent = s.title;
    if (contentDesc) contentDesc.textContent = s.desc;
  }

  function updateModeButtons() {
    const mode = getSlide().mode;
    modeBtns.forEach(function (btn) {
      btn.classList.toggle('active', parseInt(btn.getAttribute('data-mode'), 10) === mode);
    });
  }

  /**
   * 디바이스 UI 상태를 슬라이드 인덱스에 맞춤
   * 0-3: 홈 (시트 half, 오버레이 닫힘)
   * 4-7: 이슈 (시트 full, 오버레이 닫힘)
   * 8-11: 길찾기 (오버레이 열림, 8-9 검색블록 10-11 출발도착)
   * 12-15: 경로결과 (오버레이 닫힘, 시트에 경로 결과 표시)
   */
  function applyDeviceState() {
    if (!shell) return;

    shell.classList.remove('g-ver2-sheet-full', 'g-ver2-sheet-route', 'g-ver2-overlay-open');
    if (sheet) sheet.classList.remove('g-demo-sheet-full');
    if (overlay) overlay.setAttribute('aria-hidden', 'true');
    if (sheetRouteResult) sheetRouteResult.style.display = 'none';
    if (overlaySearchBlock) overlaySearchBlock.style.display = 'none';
    if (overlayRouteInput) overlayRouteInput.style.display = 'none';
    if (overlayRouteResult) overlayRouteResult.style.display = 'none';

    if (currentIndex >= 4 && currentIndex <= 7) {
      shell.classList.add('g-ver2-sheet-full');
      if (sheet) sheet.classList.add('g-demo-sheet-full');
    }

    if (currentIndex >= 8 && currentIndex <= 11) {
      shell.classList.add('g-ver2-overlay-open');
      if (overlay) overlay.setAttribute('aria-hidden', 'false');
      if (currentIndex === 8 || currentIndex === 9) {
        if (overlaySearchBlock) overlaySearchBlock.style.display = 'block';
      } else {
        if (overlayRouteInput) overlayRouteInput.style.display = 'block';
      }
    }

    if (currentIndex >= 12 && currentIndex <= 15) {
      shell.classList.add('g-ver2-sheet-route');
      if (sheetRouteResult) sheetRouteResult.style.display = 'block';
    }
  }

  function goTo(index) {
    if (index < 0 || index >= slides.length) return;
    currentIndex = index;
    updateBreadcrumb();
    updateContent();
    updateModeButtons();
    applyDeviceState();
    if (prevBtn) prevBtn.disabled = currentIndex === 0;
    if (nextBtn) nextBtn.disabled = currentIndex === slides.length - 1;
  }

  function prev() {
    goTo(currentIndex - 1);
  }

  function next() {
    goTo(currentIndex + 1);
  }

  function goToMode(mode) {
    const m = parseInt(mode, 10);
    const idx = slides.findIndex(function (s) { return s.mode === m; });
    if (idx !== -1) goTo(idx);
  }

  if (prevBtn) prevBtn.addEventListener('click', prev);
  if (nextBtn) nextBtn.addEventListener('click', next);
  modeBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      goToMode(btn.getAttribute('data-mode'));
    });
  });

  /* 오버레이 배경 불투명도 조절 */
  const overlayOpacityRange = document.getElementById('g-ver2-overlay-opacity');
  const overlayOpacityValue = document.getElementById('g-ver2-overlay-opacity-value');
  function applyOverlayOpacity(val) {
    const n = Math.min(100, Math.max(0, typeof val === 'number' ? val : parseInt(val, 10) || 92));
    document.documentElement.style.setProperty('--g-demo-overlay-bg-opacity', String(n / 100));
    if (overlayOpacityValue) overlayOpacityValue.textContent = n;
  }
  if (overlayOpacityRange) {
    overlayOpacityRange.addEventListener('input', function () {
      applyOverlayOpacity(overlayOpacityRange.value);
    });
    applyOverlayOpacity(overlayOpacityRange.value);
  }

  goTo(0);
})();
