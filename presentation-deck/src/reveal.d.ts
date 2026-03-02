declare module 'reveal.js' {
  interface RevealOptions {
    hash?: boolean;
    keyboard?: boolean;
    overview?: boolean;
    center?: boolean;
    transition?: string;
    transitionSpeed?: string;
  }

  export interface RevealApi {
    getCurrentSlide(): HTMLElement | undefined;
    getIndices(): { h: number; v: number };
    slide(index: number, options?: unknown): void;
    initialize(): Promise<void>;
    on(event: string, callback: (event: { previousSlide?: HTMLElement }) => void): void;
  }

  export default class Reveal {
    constructor(element: HTMLElement | null, options?: RevealOptions);
    initialize(): Promise<void>;
    getCurrentSlide(): HTMLElement | undefined;
    getIndices(): { h: number; v: number };
    slide(index: number, options?: unknown): void;
    on(event: string, callback: (event: { previousSlide?: HTMLElement }) => void): void;
  }
}
