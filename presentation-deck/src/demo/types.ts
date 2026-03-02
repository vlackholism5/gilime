export interface ScenarioStep {
  id: string;
  label?: string;
  action?: 'render' | 'transition' | 'type' | 'click';
  screen?: string;
  dataRef?: string;
  target?: string;
  value?: string;
  animation?: string;
  /** Step 진입 전 대기(ms). 애니메이션 전 적용. */
  delay?: number;
  /** 발표자용: 이 step의 데이터/로직 설명 (Dev Note 패널에 표시). */
  devNote?: string;
  duration?: number;
}

/** step 진입/이탈 시 콜백 (DemoPlayer에서 호출). */
export type StepEnterHook = (step: ScenarioStep, stepIndex: number) => void;
export type StepExitHook = (step: ScenarioStep, stepIndex: number) => void;

export interface Scenario {
  id: string;
  screenId: string;
  title: string;
  steps: ScenarioStep[];
  defaultDataRef?: string;
}

export interface ScenarioData {
  version: string;
  scenarios: Scenario[];
}

export interface RouteItem {
  route_type: string;
  est_min: number;
  stops_summary: string;
  route_id?: string;
  temp_route_id?: string;
  route_label?: string;
  from_seq?: number;
  to_seq?: number;
}

export interface RoutesResponse {
  ok: boolean;
  from_label: string;
  to_label: string;
  from_coords?: { lat: number; lng: number };
  to_coords?: { lat: number; lng: number };
  routes: RouteItem[];
}

export interface ScreenComponent {
  render(container: HTMLElement, data: unknown): void;
  getElementsForStep?(stepIndex: number, container: HTMLElement): HTMLElement[];
}

export interface StepChangeState {
  currentStep: number;
  totalSteps: number;
  isLast: boolean;
  isLocked: boolean;
}
