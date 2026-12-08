import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { PosApiService } from '../../core/services/pos-api.service';
import { AuditLogEntry } from '../../core/models/pos.models';

@Component({
  selector: 'zyra-reports',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="page-header">
      <div>
        <h1>Reports &amp; Hash-Chained Audit Trail</h1>
        <p>Profit &amp; margin analytics alongside a SHA-256 tamper-evident ledger synced to PostgreSQL central.</p>
      </div>
      <button class="btn btn-primary" (click)="verifyChain()">Verify Audit Chain Integrity</button>
    </div>

    @if (report(); as r) {
      <div class="kpi-grid">
        <div class="card kpi-card">
          <span class="kpi-label">Gross Sales</span>
          <span class="kpi-value">\${{ r.summary.gross_sales | number:'1.2-2' }}</span>
          <span class="kpi-sub">{{ r.summary.order_count }} completed orders</span>
        </div>
        <div class="card kpi-card">
          <span class="kpi-label">Gross Profit</span>
          <span class="kpi-value">\${{ r.summary.gross_profit | number:'1.2-2' }}</span>
          <span class="kpi-sub">{{ r.summary.margin_percent }}% margin</span>
        </div>
        <div class="card kpi-card">
          <span class="kpi-label">Operating Expenses</span>
          <span class="kpi-value">\${{ r.summary.expenses | number:'1.2-2' }}</span>
          <span class="kpi-sub">Tax collected: \${{ r.summary.total_tax | number:'1.2-2' }}</span>
        </div>
        <div class="card kpi-card">
          <span class="kpi-label">Net Profit</span>
          <span class="kpi-value" style="color:rgb(var(--brand-600));">\${{ r.summary.net_profit | number:'1.2-2' }}</span>
          <span class="kpi-sub">After COGS &amp; expenses</span>
        </div>
      </div>

      <div class="grid-2" style="margin-bottom:20px;">
        <div class="card">
          <h3 style="margin-bottom:12px;">Payment Method Breakdown</h3>
          <table class="data-table">
            <thead><tr><th>Method</th><th>Transactions</th><th>Total</th></tr></thead>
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
          <h3 style="margin-bottom:12px;">Top Performing Products</h3>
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
      </div>
    }

    @if (verification(); as v) {
      <div class="card" style="margin-bottom:18px;border-left:4px solid #10b981;">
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
    .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 18px; }
    .sub { font-size: 0.76rem; color: var(--text-secondary); }
    .mono { font-family: monospace; font-size: 0.75rem; color: var(--text-muted); }
  `],
})
export class ReportsComponent implements OnInit {
  private readonly api = inject(PosApiService);

  readonly report = signal<any>(null);
  readonly logs = signal<AuditLogEntry[]>([]);
  readonly verification = signal<any>(null);

  ngOnInit(): void {
    this.api.getReportSummary().subscribe((r) => this.report.set(r));
    this.api.getAuditLogs().subscribe((r) => this.logs.set(r.logs));
  }

  verifyChain(): void {
    this.api.verifyAuditChain().subscribe((res) => this.verification.set(res));
  }
}
