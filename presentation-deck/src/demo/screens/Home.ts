import type { ScreenComponent } from '../types';
import { register } from '../registry';

const HomeScreen: ScreenComponent = {
  render(container: HTMLElement) {
    container.innerHTML = `
      <div class="demo-device-inner">
        <div class="demo-map-area"></div>
        <div class="demo-top">
          <div class="demo-searchbar-wrap">
            <span class="demo-search-pill">금천구 가산동</span>
            <button type="button" class="demo-cta-icon" aria-label="검색"><span class="demo-icon-search"></span></button>
            <button type="button" class="demo-locate" aria-label="현재 위치"><span class="demo-icon-locate"></span></button>
          </div>
          <div class="demo-chips">
            <span class="demo-chip">행사</span>
            <span class="demo-chip">파업</span>
            <span class="demo-chip demo-chip-active">최신이슈 2건</span>
          </div>
        </div>
        <section class="demo-sheet demo-sheet-half">
          <div class="demo-sheet-handle"></div>
          <div class="demo-sheet-tabs">
            <button type="button" class="demo-sheet-tab active">지금 뜨는 이슈</button>
            <button type="button" class="demo-sheet-tab">셔틀버스 노선구독</button>
          </div>
          <div class="demo-sheet-content">
            <h2 class="demo-section-title">지금 이슈 Top3</h2>
            <div class="demo-issue-list">
              <div class="demo-issue-card"><span class="demo-issue-card-title">서울 버스파업 D-1</span><span class="demo-issue-tag">영등포 임시1번</span></div>
              <div class="demo-issue-card"><span class="demo-issue-card-title">서울 시내버스 파업 예고</span></div>
            </div>
            <button type="button" class="demo-cta-banner">지금 운행하는 셔틀버스가 궁금하다면?</button>
          </div>
        </section>
      </div>
    `;
  },

  getElementsForStep(stepIndex: number, container: HTMLElement): HTMLElement[] {
    const inner = container.querySelector('.demo-device-inner');
    if (stepIndex === 0 && inner) return [inner as HTMLElement];
    const cards = container.querySelectorAll('.demo-issue-card');
    if (stepIndex === 1 && cards.length) return Array.from(cards) as HTMLElement[];
    return inner ? [inner as HTMLElement] : [];
  },
};

register('Home', HomeScreen);
register('home', HomeScreen);

export default HomeScreen;
