import gsap from 'gsap';

const DURATION = 0.35;
const EASE = 'power2.out';
const STAGGER_DELAY = 0.08;

export function fadeIn(els: HTMLElement | HTMLElement[]): gsap.core.Timeline {
  const tl = gsap.timeline();
  const list = Array.isArray(els) ? els : [els];
  list.forEach((el) => {
    if (el?.nodeType === 1) {
      tl.fromTo(el, { opacity: 0 }, { opacity: 1, duration: DURATION, ease: EASE }, 0);
    }
  });
  return tl;
}

/** 리스트 등장: stagger + 약한 overshoot (back.out) */
export function listStaggerIn(els: HTMLElement | HTMLElement[]): gsap.core.Timeline {
  const tl = gsap.timeline();
  const list = Array.isArray(els) ? els : [els];
  list.forEach((el, i) => {
    if (el?.nodeType === 1) {
      tl.fromTo(
        el,
        { opacity: 0, y: 14 },
        {
          opacity: 1,
          y: 0,
          duration: DURATION,
          ease: 'back.out(1.12)',
          overwrite: true,
        },
        i * STAGGER_DELAY
      );
    }
  });
  return tl;
}

export function overlayOpen(container: HTMLElement): gsap.core.Timeline {
  const tl = gsap.timeline();
  if (container?.nodeType === 1) {
    tl.fromTo(
      container,
      { opacity: 0, scale: 0.98 },
      { opacity: 1, scale: 1, duration: DURATION, ease: EASE }
    );
  }
  return tl;
}

/** 타이핑: 커서 깜빡임 + 글자 단위 입력. targetEl 내부를 text span + caret span으로 교체 */
export function cursorType(targetEl: HTMLElement, value: string): gsap.core.Timeline {
  const tl = gsap.timeline();
  if (!targetEl || targetEl.nodeType !== 1 || !value) return tl;

  targetEl.innerHTML = '';
  targetEl.classList.add('demo-typing-wrap');
  const textSpan = document.createElement('span');
  textSpan.className = 'demo-typing-text';
  const caret = document.createElement('span');
  caret.className = 'demo-cursor-caret';
  caret.setAttribute('aria-hidden', 'true');
  caret.textContent = '|';
  targetEl.appendChild(textSpan);
  targetEl.appendChild(caret);

  const charDuration = 0.04;
  const totalTextDuration = value.length * charDuration;

  const prog = { v: 0 };
  tl.to(prog, {
    v: 1,
    duration: totalTextDuration,
    ease: 'none',
    onUpdate: () => {
      const len = Math.round(value.length * prog.v);
      textSpan.textContent = value.slice(0, len);
    },
  }, 0);
  tl.to(
    caret,
    { opacity: 0, duration: 0.25, ease: 'none', yoyo: true, repeat: Math.max(1, Math.floor(totalTextDuration / 0.5)) },
    0
  );
  return tl;
}

/** 버튼 클릭: 눌림(scale) + ripple + 로딩 스피너. filter 최소화(scale만). */
export function buttonPress(btn: HTMLElement): gsap.core.Timeline {
  const tl = gsap.timeline();
  if (!btn || btn.nodeType !== 1) return tl;

  const rect = btn.getBoundingClientRect();
  const ripple = document.createElement('span');
  ripple.className = 'demo-ripple';
  if (btn.style.position === '' || btn.style.position === 'static') {
    btn.style.position = 'relative';
  }
  btn.style.overflow = 'hidden';
  btn.appendChild(ripple);

  const cx = rect.width / 2;
  const cy = rect.height / 2;
  gsap.set(ripple, { left: cx, top: cy, x: '-50%', y: '-50%', scale: 0, opacity: 0.5 });

  tl.to(btn, { scale: 0.94, duration: 0.06, ease: 'power2.in' })
    .to(btn, { scale: 1, duration: 0.18, ease: 'power2.out' }, 0.06)
    .to(
      ripple,
      { scale: 3, opacity: 0, duration: 0.45, ease: 'power2.out', onComplete: () => ripple.remove() },
      0
    );

  const spinner = document.createElement('span');
  spinner.className = 'demo-spinner';
  spinner.setAttribute('aria-hidden', 'true');
  btn.appendChild(spinner);
  tl.to(
    spinner,
    { rotation: 360, duration: 0.55, ease: 'none', repeat: 1 },
    0.25
  );
  tl.add(
    () => {
      spinner.remove();
    },
    0.8
  );
  return tl;
}

/** 지도/패널: pan·zoom 느낌의 transform transition */
export function panelPanZoom(
  container: HTMLElement,
  from: { x?: number; y?: number; scale?: number } = {},
  to: { x?: number; y?: number; scale?: number } = {}
): gsap.core.Timeline {
  const tl = gsap.timeline();
  if (!container || container.nodeType !== 1) return tl;
  const f = { x: from.x ?? 0, y: from.y ?? 0, scale: from.scale ?? 1 };
  const t = { x: to.x ?? 0, y: to.y ?? 0, scale: to.scale ?? 1 };
  tl.fromTo(
    container,
    { x: f.x, y: f.y, scale: f.scale, transformOrigin: 'center center' },
    { x: t.x, y: t.y, scale: t.scale, duration: DURATION, ease: EASE }
  );
  return tl;
}

const ANIMATION_MAP: Record<
  string,
  (el: HTMLElement | HTMLElement[], ...args: unknown[]) => gsap.core.Timeline
> = {
  fadeIn: (els) => fadeIn(els as HTMLElement | HTMLElement[]),
  listStaggerIn: (els) => listStaggerIn(els as HTMLElement | HTMLElement[]),
  overlayOpen: (el) => overlayOpen(el as HTMLElement),
  cursorType: (_, __, value) => cursorType(_ as HTMLElement, value as string),
  buttonPress: (el) => buttonPress(el as HTMLElement),
  panelPanZoom: (el, __, from?, to?) =>
    panelPanZoom(el as HTMLElement, (from as { x?: number; y?: number; scale?: number }) ?? {}, (to as { x?: number; y?: number; scale?: number }) ?? {}),
};

export function playAnimation(
  name: string,
  target: HTMLElement | HTMLElement[],
  ...args: unknown[]
): gsap.core.Timeline | null {
  const fn = ANIMATION_MAP[name];
  if (!fn) return null;
  const tl = fn(target, ...args);
  tl.play();
  return tl;
}
