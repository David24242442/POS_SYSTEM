import { Component, EventEmitter, Input, Output, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { OperationsService } from '../../../core/services';

interface ChatMessage {
  role: 'user' | 'assistant';
  text: string;
  meta?: string;
}

@Component({
  selector: 'zyra-command-drawer',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './zyra-command-drawer.component.html',
  styleUrl: './zyra-command-drawer.component.scss',
})
export class ZyraCommandDrawerComponent {
  @Input() open = false;
  @Output() close = new EventEmitter<void>();

  private readonly ops = inject(OperationsService);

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

    this.ops.runCommand(q).subscribe((reply) => {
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
