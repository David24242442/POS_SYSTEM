import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { PosApiService } from '../../core/services/pos-api.service';
import { ThemeService } from '../../core/services/theme.service';
import { Sale } from '../../core/models/pos.models';
import { ReceiptModalComponent } from '../../shared/components/receipt-modal/receipt-modal.component';

@Component({
  selector: 'zyra-dashboard',
  standalone: true,
  imports: [CommonModule, RouterLink, ReceiptModalComponent],
  template: `
    <div class="page-header">
      <div>
        <h1>Owner's Control Room</h1>
        <p>{{ theme.verticalMeta().label }} · {{ theme.verticalMeta().tagline }}</p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a routerLink="/pos" class="btn btn-primary">+ Open POS Counter</a>
        <button class="btn btn-secondary" (click)="syncNow()" [disabled]="syncing()">
          {{ syncing() ? 'Syncing…' : '⇄ Sync MySQL → PostgreSQL' }}
        </button>
      </div>
    </div>

    @if (data(); as d) {
      <div class="kpi-grid">
        <div class="card kpi-card">
          <span class="kpi-label">Today's Sales</span>
          <span class="kpi-value">\${{ d.kpis.today_revenue | number:'1.2-2' }}</span>
          <span class="kpi-sub">{{ d.kpis.today_orders }} invoices · Avg \${{ d.kpis.average_ticket | number:'1.2-2' }}</span>
        </div>
        <div class="card kpi-card">
          <span class="kpi-label">Expected Cash Drawer</span>
          <span class="kpi-value">\${{ d.kpis.cash_drawer_expected | number:'1.2-2' }}</span>
          <span class="kpi-sub">Net cashflow: \${{ d.kpis.net_cashflow | number:'1.2-2' }}</span>
        </div>
        <div class="card kpi-card">
          <span class="kpi-label">Khata Receivables</span>
          <span class="kpi-value">\${{ d.kpis.total_receivables | number:'1.2-2' }}</span>
          <span class="kpi-sub">Customer credit ledger</span>
        </div>
        <div class="card kpi-card">
          <span class="kpi-label">Inventory Alerts</span>
          <span class="kpi-value">{{ d.kpis.low_stock_count }} Low · {{ d.kpis.expiring_count }} Exp</span>
          <span class="kpi-sub">Zero count drift ledger</span>
        </div>
      </div>

      <div class="grid-2">
        <!-- 7-Day Revenue Chart -->
        <div class="card">
          <div class="card-head">
            <h3>7-Day Revenue Pulse</h3>
            <span class="badge badge-brand">Live MySQL Client</span>
          </div>
          <div class="bar-chart">
            @for (pt of d.revenue_trend; track pt.day) {
              <div class="bar-col">
                <div class="bar-track">
                  <div class="bar-fill" [style.height.%]="barHeight(pt.revenue, d.revenue_trend)"></div>
                </div>
                <span class="bar-val tabular">\${{ pt.revenue | number:'1.0-0' }}</span>
                <span class="bar-day">{{ pt.day }}</span>
              </div>
            }
          </div>
        </div>

        <!-- Dual-DB Sync Status Card -->
        <div class="card">
          <div class="card-head">
            <h3>Dual-Database Sync Engine</h3>
            <a routerLink="/sync" class="btn btn-secondary btn-sm">Open Sync Hub</a>
          </div>
          <div class="sync-flow">
            <div class="node">
              <span class="badge badge-success">Client Edge</span>
              <strong>MySQL 8</strong>
              <small>Offline-first POS &amp; Outbox</small>
            </div>
            <div class="arrow">⇄</div>
            <div class="node">
              <span class="badge badge-brand">Central HQ</span>
              <strong>PostgreSQL 16</strong>
              <small>Multi-branch consolidated</small>
            </div>
          </div>
          <div class="sync-stats">
            <div><span>Pending Outbox</span><strong class="tabular">{{ d.sync.pending_outbox }}</strong></div>
            <div><span>Synced Events</span><strong class="tabular">{{ d.sync.synced_total }}</strong></div>
            <div><span>Failed Retries</span><strong class="tabular">{{ d.sync.failed_outbox }}</strong></div>
          </div>
        </div>
      </div>

      <div class="grid-2" style="margin-top:20px;">
        <!-- Recent Sales -->
        <div class="card">
          <div class="card-head">
            <h3>Recent Invoices</h3>
            <a routerLink="/pos" class="btn btn-secondary btn-sm">New Sale</a>
          </div>
          <table class="data-table">
            <thead>
              <tr><th>Invoice</th><th>Customer</th><th>Total</th><th>Sync</th><th></th></tr>
            </thead>
            <tbody>
              @for (s of d.recent_sales; track s.id) {
                <tr>
                  <td>
                    <strong class="tabular">{{ s.invoice_no }}</strong>
                    <div class="sub">{{ s.primary_payment_method | uppercase }} · {{ s.status }}</div>
                  </td>
                  <td>{{ s.customer?.name || 'Walk-in' }}</td>
                  <td class="tabular"><strong>\${{ s.total_amount | number:'1.2-2' }}</strong></td>
                  <td>
                    <span class="badge" [class.badge-success]="s.synced_to_central" [class.badge-warning]="!s.synced_to_central">
                      {{ s.synced_to_central ? 'Synced PG' : 'Queued' }}
                    </span>
                  </td>
                  <td>
                    <button class="btn btn-secondary btn-sm" (click)="selectedReceipt.set(s)">Receipt</button>
                  </td>
                </tr>
              }
            </tbody>
          </table>
        </div>

        <!-- Low Stock & Expiring Alerts -->
        <div class="card">
          <div class="card-head">
            <h3>Stock &amp; Batch Expiry Watch</h3>
            <a routerLink="/inventory" class="btn btn-secondary btn-sm">Manage Stock</a>
          </div>
          <table class="data-table">
            <thead>
              <tr><th>Product</th><th>Stock / Min</th><th>Batch / Expiry</th></tr>
            </thead>
            <tbody>
              @for (item of d.low_stock_items; track item.id) {
                <tr>
                  <td>
                    <strong>{{ item.name }}</strong>
                    <div class="sub">{{ item.sku }}</div>
                  </td>
                  <td>
                    <span class="badge badge-danger tabular">{{ item.stock_qty }} / {{ item.reorder_level }}</span>
                  </td>
                  <td class="sub">{{ item.expiry_date || 'No expiry' }}</td>
                </tr>
              }
            </tbody>
          </table>
        </div>
      </div>
    }

    <zyra-receipt-modal [sale]="selectedReceipt()" (close)="selectedReceipt.set(null)"></zyra-receipt-modal>
  `,
  styles: [`
    .grid-2 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
      gap: 18px;
    }
    .card-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 16px;
      h3 { font-size: 1rem; }
    }
    .sub { font-size: 0.75rem; color: var(--text-secondary); }
    .bar-chart {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 10px;
      height: 190px;
      align-items: end;
      padding-top: 10px;
    }
    .bar-col {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 6px;
      height: 100%;
    }
    .bar-track {
      flex: 1;
      width: 100%;
      max-width: 34px;
      background: var(--bg-subtle);
      border-radius: 10px;
      display: flex;
      align-items: flex-end;
      overflow: hidden;
    }
    .bar-fill {
      width: 100%;
      background: rgb(var(--brand-500));
      border-radius: 10px 10px 4px 4px;
      transition: height 0.35s var(--ease-ios);
    }
    .bar-val { font-size: 0.7rem; color: var(--text-secondary); }
    .bar-day { font-size: 0.72rem; font-weight: 600; color: var(--text-muted); }
    .sync-flow {
      display: grid;
      grid-template-columns: 1fr auto 1fr;
      align-items: center;
      gap: 12px;
      margin-bottom: 16px;
    }
    .node {
      padding: 14px;
      border-radius: 12px;
      background: var(--bg-base);
      border: 1px solid var(--bg-border);
      display: flex;
      flex-direction: column;
      gap: 4px;
      strong { font-size: 0.95rem; }
      small { font-size: 0.74rem; color: var(--text-secondary); }
    }
    .arrow { font-size: 1.4rem; color: rgb(var(--brand-600)); font-weight: 700; }
    .sync-stats {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 10px;
      > div {
        background: var(--bg-base);
        padding: 10px 12px;
        border-radius: 10px;
        display: flex;
        flex-direction: column;
        gap: 2px;
        span { font-size: 0.72rem; color: var(--text-secondary); }
        strong { font-size: 1.1rem; }
      }
    }
  `],
})
export class DashboardComponent implements OnInit {
  private readonly api = inject(PosApiService);
  readonly theme = inject(ThemeService);

  readonly data = signal<any>(null);
  readonly syncing = signal(false);
  readonly selectedReceipt = signal<Sale | null>(null);

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.api.getDashboard().subscribe((d) => this.data.set(d));
  }

  syncNow(): void {
    this.syncing.set(true);
    this.api.triggerSync('run').subscribe(() => {
      this.syncing.set(false);
      this.load();
    });
  }

  barHeight(value: number, list: Array<{ revenue: number }>): number {
    const max = Math.max(...list.map((i) => Number(i.revenue) || 0), 1);
    return Math.max(10, Math.round((Number(value) / max) * 100));
  }
}
