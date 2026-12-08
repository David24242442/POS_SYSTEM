import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { SyncService } from '../../core/services';
import { SyncBatch, SyncOutboxEvent, SyncStatusResponse } from '../../core/models';

@Component({
  selector: 'zyra-sync-center',
  standalone: true,
  imports: [CommonModule, RouterLink],
  templateUrl: './sync-center.component.html',
  styleUrl: './sync-center.component.scss',
})
export class SyncCenterComponent implements OnInit {
  private readonly sync = inject(SyncService);

  readonly status = signal<SyncStatusResponse | null>(null);
  readonly outbox = signal<SyncOutboxEvent[]>([]);
  readonly batches = signal<SyncBatch[]>([]);
  readonly running = signal(false);
  readonly lastMessage = signal<string>('');

  ngOnInit(): void {
    this.refresh();
  }

  refresh(): void {
    this.sync.getStatus().subscribe((s) => this.status.set(s));
    this.sync.getOutbox().subscribe((r) => this.outbox.set(r.events));
    this.sync.getBatches().subscribe((r) => this.batches.set(r.batches));
  }

  runSync(direction: 'push' | 'pull' | 'run'): void {
    this.running.set(true);
    this.sync.trigger(direction).subscribe((res) => {
      this.running.set(false);
      this.lastMessage.set(`Completed ${direction.toUpperCase()} sync (${JSON.stringify(res.push?.status ?? res.status)}).`);
      this.refresh();
    });
  }
}
