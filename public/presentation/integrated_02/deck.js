/**
 * Deck — reveal.js 초기화, 슬라이드 전환 시 데모 슬라이드 감지 및 DemoPlayer 마운트
 * 키보드: 화살표/스페이스는 reveal에 위임. 데모 슬라이드 내 "다음"은 step만 진행.
 */
(function (global) {
  var Reveal = global.Reveal;
  var DemoPlayer = global.GILIME_DEMO_PLAYER;

  function getCurrentDemoSlide() {
    var slide = Reveal && Reveal.getCurrentSlide && Reveal.getCurrentSlide();
    if (!slide) return null;
    if (!slide.classList || !slide.classList.contains('demo-slide')) return null;
    var scenarioId = slide.getAttribute('data-scenario-id');
    if (!scenarioId) return null;
    return { slide: slide, scenarioId: scenarioId };
  }

  function mountPlayer(slide, scenarioId) {
    var container = slide.querySelector('.demo-player-container[data-scenario-id="' + scenarioId + '"]');
    if (!container || container._player) return;
    var player = new DemoPlayer(container, scenarioId);
    container._player = player;

    var nextBtn = slide.querySelector('.demo-btn-next');
    var indicator = slide.querySelector('.demo-step-indicator');

    player.onStepChange = function (state) {
      if (indicator) indicator.textContent = (state.currentStep + 1) + ' / ' + state.totalSteps;
      if (nextBtn) nextBtn.disabled = state.isLast;
    };

    player.onComplete = function () {
      if (nextBtn) nextBtn.disabled = true;
    };

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        if (container._player) container._player.nextStep();
      });
    }

    player.load().then(function () {
      player.start();
    }).catch(function (err) {
      container.innerHTML = '<p class="demo-error">시나리오를 불러올 수 없습니다.</p>';
    });
  }

  function unmountPlayer(slide) {
    var container = slide.querySelector('.demo-player-container');
    if (container && container._player) {
      container._player.reset = function () {};
      container._player = null;
    }
  }

  function onSlideChange(event) {
    if (event.previousSlide) {
      if (event.previousSlide.classList && event.previousSlide.classList.contains('demo-slide')) {
        unmountPlayer(event.previousSlide);
      }
    }
    var demo = getCurrentDemoSlide();
    if (demo) {
      mountPlayer(demo.slide, demo.scenarioId);
    }
  }

  function init() {
    if (!Reveal) return;
    Reveal.initialize({
      hash: true,
      keyboard: true,
      overview: true,
      center: true,
      transition: 'slide',
      transitionSpeed: 'default'
    });

    Reveal.on('slidechanged', onSlideChange);

    Reveal.on('ready', function (event) {
      var demo = getCurrentDemoSlide();
      if (demo) mountPlayer(demo.slide, demo.scenarioId);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  global.GILIME_DECK = { getCurrentDemoSlide: getCurrentDemoSlide, init: init };
})(typeof window !== 'undefined' ? window : this);
