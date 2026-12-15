import { Injectable } from '@angular/core';
import { Observable, Subject } from 'rxjs';

@Injectable({ providedIn: 'root' })
export class BarcodeScannerService {
  private readonly scanned$ = new Subject<string>();
  private buffer = '';
  private lastKeyTime = 0;
  private listening = false;
  private readonly maxGapMs = 65;

  private readonly onKeyDown = (event: KeyboardEvent): void => {
    const now = Date.now();
    const target = event.target as HTMLElement | null;
    const isTypingInInput =
      target &&
      (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.tagName === 'SELECT');

    if (event.key === 'Enter') {
      if (this.buffer.length >= 4 && now - this.lastKeyTime <= this.maxGapMs * 2) {
        const code = this.buffer.trim();
        this.buffer = '';
        if (!isTypingInInput) {
          event.preventDefault();
        }
        this.playBeep();
        this.scanned$.next(code);
      } else {
        this.buffer = '';
      }
      return;
    }

    if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
      if (now - this.lastKeyTime > this.maxGapMs) {
        this.buffer = '';
      }
      this.buffer += event.key;
      this.lastKeyTime = now;
    }
  };

  start(): Observable<string> {
    if (!this.listening && typeof window !== 'undefined') {
      window.addEventListener('keydown', this.onKeyDown, true);
      this.listening = true;
    }
    return this.scanned$.asObservable();
  }

  stop(): void {
    if (this.listening && typeof window !== 'undefined') {
      window.removeEventListener('keydown', this.onKeyDown, true);
      this.listening = false;
      this.buffer = '';
    }
  }

  playBeep(): void {
    try {
      const AudioCtx = window.AudioContext || (window as any).webkitAudioContext;
      if (!AudioCtx) return;
      const ctx = new AudioCtx();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(1046, ctx.currentTime);
      gain.gain.setValueAtTime(0.06, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.09);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.09);
    } catch {
      // AudioContext optional
    }
  }
}
