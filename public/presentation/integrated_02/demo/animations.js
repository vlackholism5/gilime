/**
 * GSAP 기반 step별 애니메이션 매핑
 * 키워드: fadeIn, listStaggerIn, overlayOpen, cursorType, buttonPress
 */
(function (global) {
  var DURATION = 0.35;
  var EASE = 'power2.out';

  function fadeIn(els, opts) {
    if (!global.gsap) return Promise.resolve();
    var tl = global.gsap.timeline();
    els = Array.isArray(els) ? els : [els];
    els.forEach(function (el) {
      if (el && el.nodeType === 1) {
        tl.fromTo(el, { opacity: 0 }, { opacity: 1, duration: DURATION, ease: EASE }, 0);
      }
    });
    return tl;
  }

  function listStaggerIn(els, opts) {
    if (!global.gsap) return Promise.resolve();
    var tl = global.gsap.timeline();
    els = Array.isArray(els) ? els : [els];
    els.forEach(function (el, i) {
      if (el && el.nodeType === 1) {
        tl.fromTo(el, { opacity: 0, y: 12 }, { opacity: 1, y: 0, duration: DURATION, ease: EASE }, i * 0.08);
      }
    });
    return tl;
  }

  function overlayOpen(container, opts) {
    if (!global.gsap) return Promise.resolve();
    var tl = global.gsap.timeline();
    if (container && container.nodeType === 1) {
      tl.fromTo(container, { opacity: 0, scale: 0.98 }, { opacity: 1, scale: 1, duration: DURATION, ease: EASE });
    }
    return tl;
  }

  function cursorType(targetEl, value, opts) {
    if (!global.gsap) return Promise.resolve();
    var tl = global.gsap.timeline();
    if (targetEl && targetEl.nodeType === 1 && value) {
      targetEl.textContent = '';
      tl.to({ v: 0 }, { v: 1, duration: 0.4, ease: 'none', onUpdate: function () {
        var len = Math.round(value.length * this.targets()[0].v);
        targetEl.textContent = value.slice(0, len);
      } });
    }
    return tl;
  }

  function buttonPress(btn, opts) {
    if (!global.gsap) return Promise.resolve();
    var tl = global.gsap.timeline();
    if (btn && btn.nodeType === 1) {
      tl.to(btn, { scale: 0.96, duration: 0.08, ease: 'power2.in' })
        .to(btn, { scale: 1, duration: 0.15, ease: 'power2.out' });
    }
    return tl;
  }

  global.GILIME_DEMO_ANIMATIONS = {
    fadeIn: fadeIn,
    listStaggerIn: listStaggerIn,
    overlayOpen: overlayOpen,
    cursorType: cursorType,
    buttonPress: buttonPress
  };
})(typeof window !== 'undefined' ? window : this);
