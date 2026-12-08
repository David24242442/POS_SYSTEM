import { Component, EventEmitter, Input, Output, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { PosApiService } from '../../../core/services/pos-api.service';

interface ChatMessage {
  role: 'user' | 'assistant';
  text: string;
  meta?: string;
}

@Component({
  selector: 'zyra-command-drawer',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    @if (open) {
      <div class="drawer-backdrop" (click)="close.emit()"></div>
      <aside class="drawer" role="dialog" aria-label="Zyra Command Assistant">
        <header class="drawer-header">
          <div>
            <span class="badge badge-brand">Built-in · $0 API Cost</span>
            <h3>Zyra Command</h3>
            <p>Ask &amp; act on your MySQL data in English or Roman Urdu</p>
          </div>
          <button class="btn btn-secondary btn-sm" (click)="close.emit()">✕</button>
        </header>

        <div class="quick-chips">
          @for (chip of suggestions; track chip) {
            <button class="chip" (click)="send(chip)">{{ chip }}</button>
          }
        </div>

        <div class="messages">
          @for (msg of messages(); track $index) {
            <div class="msg" [class.user]="msg.role === 'user'">
              <div class="bubble">{{ msg.text }}</div>
              @if (msg.meta) {
                <span class="meta">{{ msg.meta }}</span>
              }
            </div>
          }
          @if (loading()) {
            <div class="msg"><div class="bubble muted">Querying local MySQL engine…</div></div>
          }
        </div>

        <form class="composer" (ngSubmit)="submit()">
          <input
            class="input"
            [(ngModel)]="prompt"
            name="prompt"
            placeholder="e.g. aaj ki sales dikhao · add expense 25 Ice"
            autocomplete="off"
          />
          <button class="btn btn-primary" type="submit" [disabled]="loading() || !prompt.trim()">Run</button>
        </form>
      </aside>
    }
  `,
  styles: [`
    .drawer-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(15, 15, 13, 0.45);
      backdrop-filter: blur(4px);
      z-index: 95;
    }
    .drawer {
      position: fixed;
      top: 0;
      right: 0;
      width: min(440px, 100vw);
      height: 100vh;
      background: var(--bg-surface);
      border-left: 1px solid var(--bg-border);
      box-shadow: var(--shadow-lg);
      z-index: 100;
      display: flex;
      flex-direction: column;
    }
    .drawer-header {
      padding: 20px;
      border-bottom: 1px solid var(--bg-border);
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 12px;
      h3 { margin-top: 8px; font-size: 1.15rem; }
      p { margin: 4px 0 0; font-size: 0.8rem; color: var(--text-secondary); }
    }
    .quick-chips {
      padding: 12px 20px;
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      border-bottom: 1px solid var(--bg-border);
    }
    .chip {
      border: 1px solid var(--bg-border);
      background: var(--bg-elevated);
      color: var(--text-secondary);
      border-radius: 999px;
      padding: 5px 11px;
      font-size: 0.75rem;
      cursor: pointer;
      &:hover {
        border-color: rgb(var(--brand-500));
        color: var(--text-primary);
      }
    }
    .messages {
      flex: 1;
      overflow-y: auto;
      padding: 18px 20px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    .msg {
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      &.user { align-items: flex-end; }
    }
    .bubble {
      max-width: 88%;
      padding: 11px 14px;
      border-radius: 14px;
      font-size: 0.86rem;
      line-height: 1.48;
      background: var(--bg-subtle);
      color: var(--text-primary);
    }
    .msg.user .bubble {
      background: rgb(var(--brand-600));
      color: #ffffff;
    }
    .meta {
      margin-top: 4px;
      font-size: 0.7rem;
      color: var(--text-muted);
    }
    .composer {
      padding: 16px 20px;
      border-top: 1px solid var(--bg-border);
      display: flex;
      gap: 8px;
    }
  `],
})
export class ZyraCommandDrawerComponent {
  @Input() open = false;
  @Output() close = new EventEmitter<void>();

  private readonly api = inject(PosApiService);

  prompt = '';
  readonly loading = signal(false);
  readonly suggestions = [
    'business health',
    'aaj ki sales dikhao',
    'low stock',
    'khata balances',
    'sync status',
    'add expense 20 Ice & Cups',
  ];

  readonly messages = signal<ChatMessage[]>([
    {
      role: 'assistant',
      text: 'Assalam-o-Alaikum! I am Zyra Command — deterministic local AI running directly on your MySQL branch data. Ask in English or Roman Urdu.',
      meta: 'zyra-command-local-v1 · 0ms',
    },
  ]);

  submit(): void {
    const q = this.prompt.trim();
    if (!q) return;
    this.prompt = '';
    this.send(q);
  }

  send(q: string): void {
    this.messages.update((list) => [...list, { role: 'user', text: q }]);
    this.loading.set(true);

    this.api.runCommand(q).subscribe((reply) => {
      this.loading.set(false);
      this.messages.update((list) => [
        ...list,
        {
          role: 'assistant',
          text: reply.message,
          meta: `${reply.engine} · ${reply.latency_ms}ms${reply.mutated ? ' · audit-logged' : ''}`,
        },
      ]);
    });
  }
}
