/**
 * 발표 실전용 단축키
 * D: Dev Note 토글, N: 데모 step 다음, R: 데모 flow reset
 */
type RevealApi = import('reveal.js').RevealApi;
type DemoSlideInfo = { slide: HTMLElement; scenarioId: string } | null;

function getCurrentPlayer(slide: HTMLElement): import('@/demo/DemoPlayer').DemoPlayer | null {
  const container = slide.querySelector<HTMLElement>('.demo-player-container');
  const c = container as HTMLElement & { _player?: import('@/demo/DemoPlayer').DemoPlayer };
  return (container && c._player) ? c._player : null;
}

function getCurrentDevNote(slide: HTMLElement): { toggle: () => void } | null {
  const s = slide as HTMLElement & { _devNote?: { toggle: () => void } };
  return s._devNote ?? null;
}

export function registerShortcuts(
  getDemoSlide: () => DemoSlideInfo
): void {
  document.addEventListener('keydown', (e) => {
    const key = e.key?.toLowerCase();
    if (key !== 'd' && key !== 'n' && key !== 'r') return;
    const target = e.target as HTMLElement;
    if (target?.closest('input, textarea, [contenteditable="true"]')) return;

    const info = getDemoSlide();
    if (!info) return;

    if (key === 'd') {
      const devNote = getCurrentDevNote(info.slide);
      devNote?.toggle();
      e.preventDefault();
      return;
    }
    if (key === 'n') {
      const player = getCurrentPlayer(info.slide);
      if (player) {
        player.nextStep();
        e.preventDefault();
      }
      return;
    }
    if (key === 'r') {
      const player = getCurrentPlayer(info.slide);
      if (player) {
        player.reset();
        player.start();
        e.preventDefault();
      }
    }
  });
}
