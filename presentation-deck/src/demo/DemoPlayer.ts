import gsap from 'gsap';
import type { Scenario, ScenarioData, ScenarioStep, StepChangeState, StepEnterHook, StepExitHook } from './types';
import { get } from './registry';
import { playAnimation } from './animations';

const DATA_BASE = `${typeof import.meta !== 'undefined' && import.meta.env?.BASE_URL ? import.meta.env.BASE_URL.replace(/\/$/, '') : ''}/data`;

export type { StepChangeState };

export class DemoPlayer {
  private container: HTMLElement;
  private scenarioId: string;
  private scenario: Scenario | null = null;
  private scenarioData: ScenarioData | null = null;
  private currentStep = 0;
  private dataRefs: Record<string, unknown> = {};
  private locked = false;
  private activeTimeline: gsap.core.Timeline | null = null;

  public onStepChange: ((state: StepChangeState) => void) | null = null;
  public onComplete: (() => void) | null = null;
  /** step 진입 시 (렌더/애니메이션 시작 직전) */
  public onStepEnter: StepEnterHook | null = null;
  /** step 이탈 시 (다음 step으로 넘어가기 직전) */
  public onStepExit: StepExitHook | null = null;

  constructor(container: HTMLElement, scenarioId: string) {
    this.container = container;
    this.scenarioId = scenarioId;
  }

  async load(): Promise<void> {
    const res = await fetch(`${DATA_BASE}/scenario.json`);
    const data: ScenarioData = await res.json();
    this.scenarioData = data;
    const scenario = data.scenarios.find((s) => s.id === this.scenarioId);
    if (!scenario?.steps?.length) {
      throw new Error(`Scenario not found or empty: ${this.scenarioId}`);
    }
    this.scenario = scenario;

    const refs = new Set<string>();
    scenario.steps.forEach((step) => {
      if (step.dataRef) refs.add(step.dataRef);
    });
    await Promise.all(
      Array.from(refs).map(async (ref) => {
        const r = await fetch(`${DATA_BASE}/${ref}`);
        this.dataRefs[ref] = await r.json();
      })
    );
  }

  /** @param initialStepIndex 복원 시 사용. 지정하면 애니 없이 해당 step만 렌더 */
  start(initialStepIndex?: number): void {
    this.currentStep = initialStepIndex ?? 0;
    this.locked = false;
    this.container.innerHTML = '';
    const step = this.currentStep;
    this.runStep(step, { skipAnimation: initialStepIndex != null }).then(() => this.notifyStepChange(false));
  }

  nextStep(): boolean {
    const steps = this.scenario?.steps ?? [];
    if (this.locked) return false;
    if (this.currentStep >= steps.length - 1) {
      this.onComplete?.();
      return false;
    }

    const prevStep = steps[this.currentStep];
    const prevIndex = this.currentStep;
    this.currentStep += 1;
    const nextStep = steps[this.currentStep];
    const nextIndex = this.currentStep;

    this.locked = true;
    this.notifyStepChange(true);

    this.onStepExit?.(prevStep, prevIndex);

    const delayMs = Math.max(0, nextStep.delay ?? 0);
    const run = () => {
      this.onStepEnter?.(nextStep, nextIndex);
      this.runStep(nextIndex).then(() => {
        this.locked = false;
        this.notifyStepChange(false);
      });
    };

    if (delayMs > 0) {
      setTimeout(run, delayMs);
    } else {
      run();
    }
    return true;
  }

  private notifyStepChange(isLocked: boolean): void {
    const steps = this.scenario?.steps ?? [];
    this.onStepChange?.({
      currentStep: this.currentStep,
      totalSteps: steps.length,
      isLast: this.currentStep >= steps.length - 1,
      isLocked,
    });
  }

  /** 현재 step의 애니메이션 타임라인이 끝날 때까지 resolve하는 Promise 반환. skipAnimation이면 렌더만 하고 즉시 resolve */
  private runStep(stepIndex: number, options: { skipAnimation?: boolean } = {}): Promise<void> {
    const steps = this.scenario?.steps ?? [];
    if (stepIndex < 0 || stepIndex >= steps.length) return Promise.resolve();

    const step: ScenarioStep = steps[stepIndex];
    const screenId = step.screen ?? this.scenario!.screenId;
    const Screen = get(screenId);
    if (!Screen) return Promise.resolve();

    const data = step.dataRef ? this.dataRefs[step.dataRef] : undefined;
    const action = step.action ?? 'render';
    const animName = step.animation ?? 'fadeIn';
    const skipAnimation = options.skipAnimation === true;

    if (this.activeTimeline) {
      this.activeTimeline.kill();
      this.activeTimeline = null;
    }

    if (action === 'render') {
      Screen.render(this.container, data);
      if (!skipAnimation) {
        const els = Screen.getElementsForStep?.(stepIndex, this.container) ?? [];
        this.activeTimeline = els.length
          ? playAnimation(animName, els.length === 1 ? els[0] : els)
          : null;
      }
    } else if (action === 'type' && step.target && step.value && !skipAnimation) {
      const targetEl = this.container.querySelector<HTMLElement>(step.target);
      if (targetEl) this.activeTimeline = playAnimation('cursorType', targetEl, step.value);
    } else if (action === 'click' && step.target && !skipAnimation) {
      const btn = this.container.querySelector<HTMLElement>(step.target);
      if (btn) this.activeTimeline = playAnimation('buttonPress', btn);
    }

    if (skipAnimation || !this.activeTimeline) return Promise.resolve();

    return new Promise<void>((resolve) => {
      this.activeTimeline!.eventCallback('onComplete', () => {
        this.activeTimeline = null;
        resolve();
      });
    });
  }

  reset(): void {
    if (this.activeTimeline) {
      this.activeTimeline.kill();
      this.activeTimeline = null;
    }
    this.currentStep = 0;
    this.locked = false;
    this.container.innerHTML = '';
    this.notifyStepChange(false);
  }

  /** Dev Note용: 현재 step 정보 반환 */
  getCurrentStepInfo(): { step: ScenarioStep; stepIndex: number } | null {
    const steps = this.scenario?.steps ?? [];
    if (this.currentStep < 0 || this.currentStep >= steps.length) return null;
    return { step: steps[this.currentStep], stepIndex: this.currentStep };
  }
}
