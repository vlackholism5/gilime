/**
 * 발표자용 Dev Note 패널: 오른쪽 하단, 토글 가능, dataRef/로직 키워드 표시 (기본 숨김)
 */
import type { ScenarioStep } from './types';

const TOGGLE_LABEL = 'Dev Note';

export interface DevNoteApi {
  mount: (parent: HTMLElement) => void;
  update: (step: ScenarioStep | null) => void;
  toggle: () => void;
  destroy: () => void;
}

export function createDevNote(container: HTMLElement): DevNoteApi {
  let wrap: HTMLElement | null = null;
  let panel: HTMLElement | null = null;
  let toggleBtn: HTMLButtonElement | null = null;
  let isOpen = false;

  function render(): void {
    if (wrap) return;
    wrap = document.createElement('div');
    wrap.className = 'demo-dev-note';
    wrap.setAttribute('aria-label', '발표자용 개발 노트');

    toggleBtn = document.createElement('button');
    toggleBtn.type = 'button';
    toggleBtn.className = 'demo-dev-note__toggle';
    toggleBtn.setAttribute('aria-label', TOGGLE_LABEL);
    toggleBtn.setAttribute('aria-expanded', 'false');
    toggleBtn.textContent = TOGGLE_LABEL;

    panel = document.createElement('div');
    panel.className = 'demo-dev-note__panel';
    panel.hidden = true;
    panel.setAttribute('role', 'region');
    panel.setAttribute('aria-label', '현재 step 데이터·로직');

    wrap.appendChild(toggleBtn);
    wrap.appendChild(panel);

    toggleBtn.addEventListener('click', () => {
      isOpen = !isOpen;
      if (panel) panel.hidden = !isOpen;
      toggleBtn?.setAttribute('aria-expanded', String(isOpen));
    });
  }

  function mount(parent: HTMLElement): void {
    render();
    if (wrap) parent.appendChild(wrap);
  }

  function update(step: ScenarioStep | null): void {
    if (!panel) return;
    if (!step) {
      panel.innerHTML = '';
      return;
    }
    const parts: string[] = [];
    if (step.dataRef) parts.push(`dataRef: ${step.dataRef}`);
    if (step.devNote) parts.push(step.devNote);
    if (step.action) parts.push(`action: ${step.action}`);
    if (step.screen) parts.push(`screen: ${step.screen}`);
    panel.innerHTML = parts.length
      ? `<p class="demo-dev-note__line">${parts.join(' · ')}</p>`
      : '<p class="demo-dev-note__line">—</p>';
  }

  function toggle(): void {
    if (!panel || !toggleBtn) return;
    isOpen = !isOpen;
    panel.hidden = !isOpen;
    toggleBtn.setAttribute('aria-expanded', String(isOpen));
  }

  function destroy(): void {
    wrap?.remove();
    wrap = null;
    panel = null;
    toggleBtn = null;
  }

  return { mount, update, toggle, destroy };
}
