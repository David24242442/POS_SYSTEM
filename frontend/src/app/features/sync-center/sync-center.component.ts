import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { PosApiService } from '../../core/services/pos-api.service';
import { SyncBatch, SyncOutboxEvent, SyncStatusResponse } from '../../core/models/pos.models';

@Component({
  selector: 'zyra-sync-center',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="page-header">
      <div>
        <h1>MySQL Client ⇄ PostgreSQL Central Sync Hub</h1>
        <p>Transactional outbox push from branch MySQL 8 to consolidated HQ PostgreSQL 16 with SHA-256 batch checksums.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button class="btn btn-secondary" [disabled]="running()" (click)="runSync('push')">↑ Push MySQL → PG</button>
        <button class="btn btn-secondary" [disabled]="running()" (click)="runSync('pull')">↓ Pull PG → MySQL</button>
        <button class="btn btn-primary" [disabled]="running()" (click)="runSync('run')">
          {{ running() ? 'Synchronizing…' : '⇄ Full Bidirectional Sync' }}
        </button>
      </div>
    </div>

    @if (status(); as s) {
      <div class="db-grid">
        <div class="card db-card">
          <div class="db-head">
            <span class="badge" [class.badge-success]="s.databases.client_mysql.connected" [class.badge-danger]="!s.databases.client_mysql.connected">
              {{ s.databases.client_mysql.connected ? 'CONNECTED' : 'OFFLINE' }}
            </span>
            <span class="mono">connection: mysql_client</span>
          </div>
          <h3>Client Edge Database — MySQL 8</h3>
          <p class="sub">Handles all live counter checkouts, inventory deductions, shifts, and the transactional sync_outbox.</p>
          <div class="mini-kpis">
            <div><span>Pending</span><strong class="tabular">{{ s.outbox.pending }}</strong></div>
            <div><span>Synced</span><strong class="tabular">{{ s.outbox.synced }}</strong></div>
            <div><span>Failed</span><strong class="tabular">{{ s.outbox.failed }}</strong></div>
          </div>
        </div>

        <div class="card db-card">
          <div class="db-head">
            <span class="badge" [class.badge-success]="s.databases.central_postgresql.connected" [class.badge-warning]="!s.databases.central_postgresql.connected">
              {{ s.databases.central_postgresql.connected ? 'CONNECTED' : 'UNREACHABLE (QUEUING)' }}
            </span>
            <span class="mono">connection: pgsql_central</span>
          </div>
          <h3>Central HQ Database — PostgreSQL 16</h3>
          <p class="sub">Stores multi-branch UUID-keyed sales, JSONB line snapshots, conflict logs, and consolidated audit trails.</p>
          @if (s.central_totals; as ct) {
            <div class="mini-kpis">
              <div><span>Sales</span><strong class="tabular">{{ ct.sales }}</strong></div>
              <div><span>Products</span><strong class="tabular">{{ ct.products }}</strong></div>
              <div><span>Audit Logs</span><strong class="tabular">{{ ct.audit_logs }}</strong></div>
            </div>
          }
        </div>
      </div>
    }

    @if (lastMessage()) {
      <div class="card" style="margin-bottom:18px;border-left:4px solid rgb(var(--brand-600));">
        <strong>Sync Result:</strong> {{ lastMessage() }}
      </div>
    }

    <div class="grid-2">
      <!-- MySQL Client Outbox Queue -->
      <div class="card" style="overflow-x:auto;">
        <div class="card-head">
          <h3>MySQL Client Outbox Queue</h3>
          <span class="badge badge-neutral">Transactional Outbox</span>
        </div>
        <table class="data-table">
          <thead>
            <tr><th>Entity</th><th>Op</th><th>Status</th><th>Hash</th></tr>
          </thead>
          <tbody>
            @for (ev of outbox(); track ev.id) {
              <tr>
                <td>
                  <strong>{{ ev.entity_type }}</strong>
                  <div class="mono sub">{{ ev.entity_uuid | slice:0:12 }}…</div>
                </td>
                <td><span class="badge badge-neutral">{{ ev.operation }}</span></td>
                <td>
                  <span class="badge"
                    [class.badge-success]="ev.status === 'synced'"
                    [class.badge-warning]="ev.status === 'pending'"
                    [class.badge-danger]="ev.status === 'failed'">
                    {{ ev.status | uppercase }}
                  </span>
                </td>
                <td class="mono sub">{{ ev.payload_hash | slice:0:10 }}…</td>
              </tr>
            }
          </tbody>
        </table>
      </div>

      <!-- PostgreSQL Central Sync Batches -->
      <div class="card" style="overflow-x:auto;">
        <div class="card-head">
          <h3>PostgreSQL Central Sync Batches</h3>
          <span class="badge badge-brand">Idempotent Verified</span>
        </div>
        <table class="data-table">
          <thead>
            <tr><th>Direction</th><th>Applied</th><th>Duration</th><th>Checksum</th></tr>
          </thead>
          <tbody>
            @for (b of batches(); track b.batch_uuid) {
              <tr>
                <td>
                  <span class="badge badge-brand">{{ b.direction | uppercase }}</span>
                  <div class="sub">{{ b.branch_code }}</div>
                </td>
                <td class="tabular">{{ b.events_applied }} / {{ b.events_received }}</td>
                <td class="tabular">{{ b.duration_ms }}ms</td>
                <td class="mono sub">{{ b.checksum | slice:0:12 }}…</td>
              </tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
  styles: [`
    .db-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
      gap: 18px;
      margin-bottom: 18px;
    }
    .db-card {
      display: flex;
      flex-direction: column;
      gap: 10px;
      h3 { font-size: 1.05rem; }
    }
    .db-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .mono { font-family: monospace; font-size: 0.74rem; color: var(--text-muted); }
    .sub { font-size: 0.8rem; color: var(--text-secondary); margin: 0; }
    .mini-kpis {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 10px;
      margin-top: 6px;
      > div {
        background: var(--bg-base);
        padding: 10px;
        border-radius: 10px;
        span { display: block; font-size: 0.7rem; color: var(--text-secondary); }
        strong { font-size: 1.15rem; }
      }
    }
    .grid-2 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
      gap: 18px;
    }
    .card-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
      h3 { font-size: 1rem; }
    }
  `],
})
export class SyncCenterComponent implements OnInit {
  private readonly api = inject(PosApiService);

  readonly status = signal<SyncStatusResponse | null>(null);
  readonly outbox = signal<SyncOutboxEvent[]>([]);
  readonly batches = signal<SyncBatch[]>([]);
  readonly running = signal(false);
  readonly lastMessage = signal<string>('');

  ngOnInit(): void {
    this.refresh();
  }

  refresh(): void {
    this.api.getSyncStatus().subscribe((s) => this.status.set(s));
    this.api.getSyncOutbox().subscribe((r) => this.outbox.set(r.events));
    this.api.getSyncBatches().subscribe((r) => this.batches.set(r.batches));
  }

  runSync(direction: 'push' | 'pull' | 'run'): void {
    this.running.set(true);
    this.api.triggerSync(direction).subscribe((res) => {
      this.running.set(false);
      this.lastMessage.set(`Completed ${direction.toUpperCase()} sync (${JSON.stringify(res.push?.status ?? res.status)}).`);
      this.refresh();
    });
  }
}
