import type { RevealApi } from 'reveal.js';
import { getCurrentDemoSlide } from '@/deck/deck';
import { DemoPlayer } from './DemoPlayer';
import { createDevNote } from './DevNote';
import type { RestoreState } from '@/deck/persist';
import '@/demo/screens/Home';
import '@/demo/screens/Result';

export interface MountOptions {
  getRestoreState?: () => RestoreState | null;
  saveState?: (slideIndex: number, demoStepIndex?: number) => void;
  getSlideIndex?: () => number;
}

function mountPlayer(
  slide: HTMLElement,
  scenarioId: string,
  options: MountOptions
): void {
  const container = slide.querySelector<HTMLElement>(
    `.demo-player-container[data-scenario-id="${scenarioId}"]`
  );
  if (!container || (container as HTMLElement & { _player?: DemoPlayer })._player) return;

  const player = new DemoPlayer(container, scenarioId);
  (container as HTMLElement & { _player?: DemoPlayer })._player = player;

  const nextBtn = slide.querySelector<HTMLButtonElement>('.demo-btn-next');
  const indicator = slide.querySelector<HTMLSpanElement>('.demo-step-indicator');
  const getSlideIndex = options.getSlideIndex;
  const saveState = options.saveState;

  const devNote = createDevNote(container);
  devNote.mount(slide);

  player.onStepChange = (state) => {
    if (indicator) indicator.textContent = `${state.currentStep + 1} / ${state.totalSteps}`;
    if (nextBtn) {
      nextBtn.disabled = state.isLast || state.isLocked;
    }
    const info = player.getCurrentStepInfo();
    devNote.update(info?.step ?? null);
    if (saveState && getSlideIndex) saveState(getSlideIndex(), state.currentStep);
  };
  player.onComplete = () => {
    if (nextBtn) nextBtn.disabled = true;
  };
  player.onStepEnter = (step) => {
    devNote.update(step);
  };

  nextBtn?.addEventListener('click', () => player.nextStep());

  const restore = options.getRestoreState?.();
  const currentIndex = getSlideIndex?.();
  const initialStep =
    restore != null &&
    currentIndex != null &&
    restore.slideIndex === currentIndex &&
    typeof restore.demoStepIndex === 'number'
      ? restore.demoStepIndex
      : undefined;

  player.load().then(() => {
    player.start(initialStep);
  }).catch(() => {
    container.innerHTML = '<p class="demo-error">시나리오를 불러올 수 없습니다.</p>';
  });

  (slide as HTMLElement & { _devNote?: ReturnType<typeof createDevNote> })._devNote = devNote;
}

function unmountPlayer(slide: HTMLElement): void {
  const container = slide.querySelector<HTMLElement>('.demo-player-container');
  const c = container as HTMLElement & { _player?: DemoPlayer };
  if (container && c._player) {
    c._player.reset();
    c._player = null;
  }
  const d = (slide as HTMLElement & { _devNote?: ReturnType<typeof createDevNote> })._devNote;
  if (d) {
    d.destroy();
    (slide as HTMLElement & { _devNote?: ReturnType<typeof createDevNote> })._devNote = undefined;
  }
}

export function mountDemoOnReveal(deck: RevealApi, options: MountOptions = {}): void {
  deck.on('slidechanged', (event) => {
    const prev = event.previousSlide as HTMLElement | undefined;
    if (prev?.classList?.contains('demo-slide')) unmountPlayer(prev);
    if (options.saveState) {
      const idx = typeof deck.getIndices === 'function' ? deck.getIndices().h : 0;
      options.saveState(idx);
    }
    const info = getCurrentDemoSlide();
    if (info) mountPlayer(info.slide, info.scenarioId, options);
  });

  const info = getCurrentDemoSlide();
  if (info) mountPlayer(info.slide, info.scenarioId, options);
}
