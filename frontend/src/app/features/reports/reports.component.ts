import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { PosApiService } from '../../core/services/pos-api.service';
import { AuditLogEntry } from '../../core/models/pos.models';

@Component({
  selector: 'zyra-reports',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="page-header">
      <div>
        <h1>Reports, PDF Exports &amp; Hash-Chained Audit Trail</h1>
        <p>Date-range sales analytics, downloadable PDF reports (SimplePOS), and SHA-256 tamper-evident logs.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-secondary" [href]="salesPdfUrl()" target="_blank" style="text-decoration:none;">⬇ Sales Report PDF</a>
        <a class="btn btn-secondary" [href]="inventoryPdfUrl()" target="_blank" style="text-decoration:none;">⬇ Inventory Valuation PDF</a>
        <button class="btn btn-primary" (click)="verifyChain()">Verify Audit Chain</button>
      </div>
    </div>

    <!-- Date Range Filter Bar -->
    <div class="card filter-bar">
      <label>From <input class="input" type="date" [(ngModel)]="fromDate" /></label>
      <label>To <input class="input" type="date" [(ngModel)]="toDate" /></label>
      <button class="btn btn-primary" (click)="loadReport()">Apply Filter</button>
      <button class="btn btn-secondary" (click)="fromDate='';toDate='';loadReport()">Reset</button>
    </div>

    @if (report(); as r) {
      @if (r.periods) {
        <div class="kpi-grid">
          <div class="card kpi-card">
            <span class="kpi-label">Today's Sales</span>
            <span class="kpi-value">\${{ r.periods.today | number:'1.2-2' }}</span>
            <span class="kpi-sub">Live counter total</span>
          </div>
          <div class="card kpi-card">
            <span class="kpi-label">This Week</span>
            <span class="kpi-value">\${{ r.periods.week | number:'1.2-2' }}</span>
            <span class="kpi-sub">Rolling weekly sales</span>
          </div>
          <div class="card kpi-card">
            <span class="kpi-label">This Month</span>
            <span class="kpi-value">\${{ r.periods.month | number:'1.2-2' }}</span>
            <span class="kpi-sub">{{ r.summary.margin_percent }}% gross margin</span>
          </div>
          <div class="card kpi-card">
            <span class="kpi-label">Net Profit (Filtered)</span>
            <span class="kpi-value" style="color:rgb(var(--brand-700));">\${{ r.summary.net_profit | number:'1.2-2' }}</span>
            <span class="kpi-sub">{{ r.summary.order_count }} orders · Expenses \${{ r.summary.expenses | number:'1.2-2' }}</span>
          </div>
        </div>
      }

      <div class="grid-3" style="margin-bottom:20px;">
        <div class="card">
          <h3 style="margin-bottom:12px;">Payment Breakdown</h3>
          <table class="data-table">
            <thead><tr><th>Method</th><th>Txns</th><th>Total</th></tr></thead>
            <tbody>
              @for (p of r.payment_breakdown; track p.method) {
                <tr>
                  <td><span class="badge badge-brand">{{ p.method | uppercase }}</span></td>
                  <td class="tabular">{{ p.transactions }}</td>
                  <td class="tabular"><strong>\${{ p.total | number:'1.2-2' }}</strong></td>
                </tr>
              }
            </tbody>
          </table>
        </div>

        <div class="card">
          <h3 style="margin-bottom:12px;">Top Products</h3>
          <table class="data-table">
            <thead><tr><th>Product</th><th>Units</th><th>Revenue</th></tr></thead>
            <tbody>
              @for (tp of r.top_products; track tp.sku) {
                <tr>
                  <td><strong>{{ tp.product_name }}</strong><div class="sub">{{ tp.sku }}</div></td>
                  <td class="tabular">{{ tp.units_sold }}</td>
                  <td class="tabular"><strong>\${{ tp.revenue | number:'1.2-2' }}</strong></td>
                </tr>
              }
            </tbody>
          </table>
        </div>

        <div class="card">
          <h3 style="margin-bottom:12px;">Top Customers</h3>
          <table class="data-table">
            <thead><tr><th>Customer</th><th>Visits</th><th>Spent</th></tr></thead>
            <tbody>
              @for (tc of r.top_customers ?? []; track tc.id) {
                <tr>
                  <td><strong>{{ tc.name }}</strong><div class="sub">{{ tc.membership_tier | uppercase }}</div></td>
                  <td class="tabular">{{ tc.visits_count }}</td>
                  <td class="tabular"><strong>\${{ tc.total_spent | number:'1.2-2' }}</strong></td>
                </tr>
              }
            </tbody>
          </table>
        </div>
      </div>
    }

    @if (verification(); as v) {
      <div class="card" style="margin-bottom:18px;border-left:4px solid rgb(var(--brand-600));">
        <strong>Chain Integrity: {{ v.valid ? 'VALID — No Tampering Detected' : 'CHAIN BROKEN' }}</strong>
        <div class="sub" style="margin-top:4px;font-family:monospace;">
          Verified {{ v.total_entries }} entries · Head SHA-256: {{ v.head_hash }}
        </div>
      </div>
    }

    <div class="card" style="overflow-x:auto;">
      <h3 style="margin-bottom:12px;">Tamper-Evident Audit Log (SHA-256 Chain)</h3>
      <table class="data-table">
        <thead><tr><th>Action</th><th>Actor</th><th>Entity</th><th>Entry Hash</th><th>Time</th></tr></thead>
        <tbody>
          @for (log of logs(); track log.id) {
            <tr>
              <td><span class="badge badge-neutral">{{ log.action }}</span></td>
              <td>{{ log.actor_name }}</td>
              <td>{{ log.entity_type }} #{{ log.entity_id }}</td>
              <td class="mono">{{ log.entry_hash | slice:0:18 }}…</td>
              <td class="sub">{{ log.created_at | date:'short' }}</td>
            </tr>
          }
        </tbody>
      </table>
    </div>
  `,
  styles: [`
    .filter-bar { display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px; margin-bottom:18px; label { display:flex; flex-direction:column; gap:4px; font-size:0.78rem; font-weight:600; color:var(--text-secondary); } }
    .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap: 16px; }
    .sub { font-size: 0.76rem; color: var(--text-secondary); }
    .mono { font-family: monospace; font-size: 0.75rem; color: var(--text-muted); }
  `],
})
export class ReportsComponent implements OnInit {
  private readonly api = inject(PosApiService);

  readonly report = signal<any>(null);
  readonly logs = signal<AuditLogEntry[]>([]);
  readonly verification = signal<any>(null);

  fromDate = '';
  toDate = '';

  ngOnInit(): void {
    this.loadReport();
    this.api.getAuditLogs().subscribe((r) => this.logs.set(r.logs));
  }

  loadReport(): void {
    this.api.getReportSummary(this.fromDate, this.toDate).subscribe((r) => this.report.set(r));
  }

  salesPdfUrl(): string {
    return this.api.getSalesReportPdfUrl(this.fromDate, this.toDate);
  }

  inventoryPdfUrl(): string {
    return this.api.getInventoryReportPdfUrl();
  }

  verifyChain(): void {
    this.api.verifyAuditChain().subscribe((res) => this.verification.set(res));
  }
}
