/**
 * 발표 상태 저장/복원 (옵션). ?persist=1 또는 localStorage로 활성화.
 */
const KEY = 'gilime-deck-state';
const KEY_ENABLED = 'gilime-deck-persist';

export interface RestoreState {
  slideIndex: number;
  demoStepIndex?: number;
}

export function isPersistEnabled(): boolean {
  const params = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : null;
  if (params?.get('persist') === '1') return true;
  try {
    return localStorage?.getItem(KEY_ENABLED) === '1';
  } catch {
    return false;
  }
}

export function setPersistEnabled(enabled: boolean): void {
  try {
    if (enabled) localStorage.setItem(KEY_ENABLED, '1');
    else localStorage.removeItem(KEY_ENABLED);
  } catch {
    // ignore
  }
}

export function getRestoreState(): RestoreState | null {
  try {
    const raw = localStorage?.getItem(KEY);
    if (!raw) return null;
    const data = JSON.parse(raw) as { slideIndex?: number; demoStepIndex?: number };
    if (typeof data.slideIndex !== 'number') return null;
    return {
      slideIndex: data.slideIndex,
      demoStepIndex: typeof data.demoStepIndex === 'number' ? data.demoStepIndex : undefined,
    };
  } catch {
    return null;
  }
}

export function saveState(slideIndex: number, demoStepIndex?: number): void {
  if (!isPersistEnabled()) return;
  try {
    localStorage?.setItem(
      KEY,
      JSON.stringify({ slideIndex, demoStepIndex })
    );
  } catch {
    // ignore
  }
}
