import Reveal, { type RevealApi } from 'reveal.js';
import 'reveal.js/dist/reveal.css';
import 'reveal.js/dist/theme/white.css';
import './theme.css';
import './deck.css';
import { mountDemoOnReveal } from '@/demo/mount';
import { getRestoreState, isPersistEnabled, saveState, setPersistEnabled } from './persist';
import { registerShortcuts } from './shortcuts';

let deck: RevealApi | null = null;

export function getReveal(): RevealApi | null {
  return deck;
}

export function getCurrentDemoSlide(): { slide: HTMLElement; scenarioId: string } | null {
  if (!deck) return null;
  const slide = deck.getCurrentSlide() as HTMLElement | undefined;
  if (!slide?.classList?.contains('demo-slide')) return null;
  const scenarioId = slide.getAttribute('data-scenario-id');
  if (!scenarioId) return null;
  return { slide, scenarioId };
}

export function initDeck(): void {
  const root = document.querySelector<HTMLElement>('.reveal');
  if (!root) return;

  deck = new Reveal(root, {
    hash: true,
    keyboard: true,
    overview: true,
    center: true,
    transition: 'slide',
    transitionSpeed: 'default',
  });

  deck.initialize().then(() => {
    const persistCb = document.getElementById('deck-persist') as HTMLInputElement | null;
    if (persistCb) {
      persistCb.checked = isPersistEnabled();
      persistCb.addEventListener('change', () => setPersistEnabled(persistCb.checked));
    }

    const restore = isPersistEnabled() ? getRestoreState() : null;
    if (restore != null) {
      deck!.slide(restore.slideIndex);
    }

    const getSlideIndex = () => (deck?.getIndices?.()?.h ?? 0);
    mountDemoOnReveal(deck!, {
      getRestoreState: isPersistEnabled() ? getRestoreState : undefined,
      saveState: isPersistEnabled() ? saveState : undefined,
      getSlideIndex,
    });

    registerShortcuts(getCurrentDemoSlide);
  });
}
