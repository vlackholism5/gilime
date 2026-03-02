import type { ScreenComponent } from '../types';
import type { RoutesResponse } from '../types';
import { register } from '../registry';

function escapeHtml(s: string): string {
  const div = document.createElement('div');
  div.textContent = s;
  return div.innerHTML;
}

function routeTypeLabel(type: string): string {
  if (type === 'subway') return '지하철';
  if (type === 'shuttle_temp') return '임시 셔틀';
  return '버스';
}

const ResultScreen: ScreenComponent = {
  render(container: HTMLElement, data: unknown) {
    const res = data as RoutesResponse | null | undefined;
    const fromLabel = res?.from_label ?? '출발';
    const toLabel = res?.to_label ?? '도착';
    const routes = res?.routes ?? [];

    const listHtml = routes
      .map(
        (r, i) => `
        <li class="demo-route-result-item">
          <span class="demo-route-result-rank">${i + 1}</span>
          <span class="demo-route-result-type">${escapeHtml(routeTypeLabel(r.route_type))}</span>
          <span class="demo-route-result-time">약 ${r.est_min ?? 0}분</span>
          <span class="demo-route-result-summary">${escapeHtml(r.stops_summary ?? '')}</span>
        </li>
      `
      )
      .join('');

    container.innerHTML = `
      <div class="demo-device-inner">
        <div class="demo-map-area"></div>
        <section class="demo-sheet demo-sheet-half demo-sheet-result">
          <div class="demo-sheet-handle"></div>
          <h2 class="demo-section-title">경로 결과</h2>
          <p class="demo-result-od">${escapeHtml(fromLabel)} → ${escapeHtml(toLabel)}</p>
          <ul class="demo-route-result-list" id="demo-route-result-list">${listHtml}</ul>
        </section>
      </div>
    `;
  },

  getElementsForStep(stepIndex: number, container: HTMLElement): HTMLElement[] {
    const list = container.querySelectorAll('.demo-route-result-item');
    if (list.length) return Array.from(list) as HTMLElement[];
    const inner = container.querySelector('.demo-device-inner');
    return inner ? [inner as HTMLElement] : [];
  },
};

register('Result', ResultScreen);
register('result', ResultScreen);

export default ResultScreen;
