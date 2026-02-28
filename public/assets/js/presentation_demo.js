/**
 * 발표 데모 — DOM 시뮬레이션: Play 시 단계별 시트/오버레이 전환, 이미지는 step 4 보조
 * step 0: 홈(시트 half)  step 1: 이슈 확인(시트 full)  step 2: 검색 오버레이 열림
 * step 3: 출발/도착·임시 셔틀  step 4: 경로 결과 + (보조) 05_route_result.png
 */
(function () {
  'use strict';

  const DELAY = 1600;
  const screenshotsBase = typeof window.GILAIME_SCREENSHOTS_BASE !== 'undefined' ? window.GILAIME_SCREENSHOTS_BASE : (window.GILAIME_PRESENTATION_BASE || '') + '/public/presentation/screenshots';
  const IMAGE_STEP4 = screenshotsBase + '/05_route_result.png';

  const sheet = document.getElementById('g-home-bottom-sheet');
  const overlay = document.getElementById('g-home-search-overlay');
  const overlaySearchBlock = document.getElementById('g-demo-overlay-search-block');
  const overlayRouteInput = document.getElementById('g-demo-overlay-route-input');
  const overlayRouteResult = document.getElementById('g-demo-overlay-route-result');
  const step4Image = document.getElementById('g-demo-step4-image');
  const playBtn = document.getElementById('g-demo-play-btn');
  const replayBtn = document.getElementById('g-demo-replay-btn');

  function setLogicStep(stepIndex) {
    document.querySelectorAll('.g-demo-step').forEach(function (el) {
      el.classList.toggle('is-active', parseInt(el.getAttribute('data-step'), 10) === stepIndex);
    });
  }

  function setStep(stepIndex) {
    /* 시트: 0 half, 1 full, 2–4 overlay 열려 있으므로 시트 half (step 4에서만 경로 결과 표시) */
    if (sheet) {
      sheet.classList.remove('g-demo-sheet-full', 'is-route-result');
      if (stepIndex === 1) sheet.classList.add('g-demo-sheet-full');
      if (stepIndex === 4) sheet.classList.add('is-route-result');
    }

    /* 오버레이: 0–1 닫힘, 2–3 열림(검색/출발도착), 4에서는 닫아서 지도+05 이미지 노출 */
    if (overlay) {
      overlay.setAttribute('aria-hidden', (stepIndex >= 2 && stepIndex <= 3) ? 'false' : 'true');
    }

    /* 오버레이 내부 블록 */
    if (overlaySearchBlock) overlaySearchBlock.style.display = (stepIndex === 2) ? 'block' : 'none';
    if (overlayRouteInput) overlayRouteInput.style.display = (stepIndex === 3) ? 'block' : 'none';
    if (overlayRouteResult) overlayRouteResult.style.display = 'none'; /* step 4는 오버레이 닫고 지도+시트로 */

    /* step 4 전용 이미지 보조 (경로 결과·폴리라인, 지도 영역 위에 표시) */
    if (step4Image) {
      if (stepIndex === 4) {
        step4Image.style.backgroundImage = 'url(' + IMAGE_STEP4 + ')';
        step4Image.setAttribute('aria-hidden', 'false');
      } else {
        step4Image.style.backgroundImage = '';
        step4Image.setAttribute('aria-hidden', 'true');
      }
    }

    setLogicStep(stepIndex);
  }

  function showReplay() {
    if (playBtn) { playBtn.style.display = 'none'; playBtn.disabled = false; }
    if (replayBtn) replayBtn.style.display = 'inline-flex';
  }

  function hideReplay() {
    if (playBtn) playBtn.style.display = 'inline-flex';
    if (replayBtn) replayBtn.style.display = 'none';
  }

  function runSequence() {
    if (!playBtn) return;
    playBtn.disabled = true;
    hideReplay();

    setStep(0);
    setTimeout(function () { setStep(1); }, DELAY);
    setTimeout(function () { setStep(2); }, DELAY * 2);
    setTimeout(function () { setStep(3); }, DELAY * 3);
    setTimeout(function () {
      setStep(4);
      playBtn.disabled = false;
      showReplay();
    }, DELAY * 4);
  }

  if (playBtn) playBtn.addEventListener('click', runSequence);
  if (replayBtn) replayBtn.addEventListener('click', function () { runSequence(); });

  /* 오버레이 배경 불투명도 조절 (demo.php) */
  var overlayOpacityRange = document.getElementById('g-demo-overlay-opacity');
  var overlayOpacityValue = document.getElementById('g-demo-overlay-opacity-value');
  function applyOverlayOpacity(val) {
    var n = Math.min(100, Math.max(0, typeof val === 'number' ? val : parseInt(val, 10) || 92));
    document.documentElement.style.setProperty('--g-demo-overlay-bg-opacity', String(n / 100));
    if (overlayOpacityValue) overlayOpacityValue.textContent = n;
  }
  if (overlayOpacityRange) {
    overlayOpacityRange.addEventListener('input', function () {
      applyOverlayOpacity(overlayOpacityRange.value);
    });
    applyOverlayOpacity(overlayOpacityRange.value);
  }
})();
