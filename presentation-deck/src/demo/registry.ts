import type { ScreenComponent } from './types';

const registry = new Map<string, ScreenComponent>();

export function register(screenId: string, component: ScreenComponent): void {
  registry.set(screenId, component);
}

export function get(screenId: string): ScreenComponent | undefined {
  return registry.get(screenId);
}
