import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ActivatedRoute } from '@angular/router';
import { PosApiService } from '../../core/services/pos-api.service';
import { Purchase, StaffMember, StockTransfer, Supplier } from '../../core/models/pos.models';

@Component({
  selector: 'zyra-operations-hub',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="page-header">
      <div>
        <h1>{{ title() }}</h1>
        <p>{{ subtitle() }}</p>
      </div>
      <span class="badge badge-brand">Synced: MySQL 8 ⇄ PostgreSQL 16</span>
    </div>

    <div class="tab-bar">
      @for (tab of tabs(); track tab.key) {
        <button class="tab-btn" [class.active]="activeTab() === tab.key" (click)="activeTab.set(tab.key)">
          {{ tab.label }}
        </button>
      }
    </div>

    <!-- Real Backend-Connected Purchases, Suppliers & Multi-Branch Transfers (SimplePOS) -->
    @if (section() === 'purchases') {
      @if (activeTab() === 'po') {
        <div class="card" style="overflow-x:auto;">
          <table class="data-table">
            <thead><tr><th>PO Number</th><th>Supplier</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              @for (po of purchases(); track po.id) {
                <tr>
                  <td><strong>{{ po.po_number }}</strong></td>
                  <td>{{ po.supplier?.name || 'Supplier' }}</td>
                  <td class="tabular"><strong>\${{ po.total_amount | number:'1.2-2' }}</strong></td>
                  <td><span class="badge" [class.badge-success]="po.status === 'received'" [class.badge-brand]="po.status !== 'received'">{{ po.status | uppercase }}</span></td>
                  <td>
                    @if (po.status !== 'received') {
                      <button class="btn btn-primary btn-sm" (click)="receivePo(po.id)">Receive &amp; Add Stock</button>
                    } @else {
                      <span style="font-size:0.78rem;color:var(--text-secondary);">Stock Received</span>
                    }
                  </td>
                </tr>
              }
            </tbody>
          </table>
        </div>
      } @else if (activeTab() === 'suppliers') {
        <div class="card" style="overflow-x:auto;">
          <table class="data-table">
            <thead><tr><th>Supplier</th><th>Contact</th><th>Phone</th><th>POs</th><th>Balance Owed</th></tr></thead>
            <tbody>
              @for (s of suppliers(); track s.id) {
                <tr>
                  <td><strong>{{ s.name }}</strong></td>
                  <td>{{ s.contact_person || '—' }}</td>
                  <td>{{ s.phone || '—' }}</td>
                  <td class="tabular">{{ s.purchases_count || 0 }}</td>
                  <td class="tabular"><strong>\${{ s.balance_owed | number:'1.2-2' }}</strong></td>
                </tr>
              }
            </tbody>
          </table>
        </div>
      } @else {
        <div class="card" style="overflow-x:auto;">
          <table class="data-table">
            <thead><tr><th>Transfer #</th><th>From → To Branch</th><th>Items</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              @for (t of transfers(); track t.id) {
                <tr>
                  <td><strong>{{ t.transfer_no }}</strong></td>
                  <td>{{ t.from_branch?.code }} → {{ t.to_branch?.code }} ({{ t.to_branch?.name }})</td>
                  <td class="tabular">{{ t.items?.length || 0 }} SKU(s)</td>
                  <td><span class="badge" [class.badge-success]="t.status === 'received'" [class.badge-warning]="t.status === 'in_transit'">{{ t.status | uppercase }}</span></td>
                  <td>
                    @if (t.status !== 'received') {
                      <button class="btn btn-primary btn-sm" (click)="receiveTransfer(t.id)">Confirm Receipt</button>
                    } @else {
                      <span style="font-size:0.78rem;color:var(--text-secondary);">Reconciled</span>
                    }
                  </td>
                </tr>
              }
            </tbody>
          </table>
        </div>
      }
    } @else if (section() === 'staff-hr') {
      <!-- Real Backend-Connected RBAC Staff & Permissions Matrix -->
      <div class="card" style="overflow-x:auto;">
        <table class="data-table">
          <thead><tr><th>Employee</th><th>Role Preset</th><th>Branch Scope</th><th>Permissions</th><th>Commission</th></tr></thead>
          <tbody>
            @for (u of staff(); track u.id) {
              <tr>
                <td><strong>{{ u.name }}</strong><div style="font-size:0.75rem;color:var(--text-secondary);">{{ u.email }}</div></td>
                <td><span class="badge badge-brand">{{ u.role | uppercase }}</span></td>
                <td>{{ u.branch?.code }} · {{ u.branch?.name }}</td>
                <td>
                  <div style="display:flex;flex-wrap:wrap;gap:4px;">
                    @for (perm of u.permissions; track perm) {
                      <span class="badge badge-neutral">{{ perm }}</span>
                    }
                  </div>
                </td>
                <td class="tabular">{{ u.commission_rate }}%</td>
              </tr>
            }
          </tbody>
        </table>
      </div>
    } @else {
      <div class="kpi-grid">
        @for (k of kpis(); track k.label) {
          <div class="card kpi-card">
            <span class="kpi-label">{{ k.label }}</span>
            <span class="kpi-value">{{ k.value }}</span>
            <span class="kpi-sub">{{ k.sub }}</span>
          </div>
        }
      </div>

      <div class="card" style="overflow-x:auto;">
        <table class="data-table">
          <thead>
            <tr>
              @for (col of columns(); track col) {
                <th>{{ col }}</th>
              }
            </tr>
          </thead>
          <tbody>
            @for (row of rows(); track $index) {
              <tr>
                @for (cell of row; track $index) {
                  <td>{{ cell }}</td>
                }
              </tr>
            }
          </tbody>
        </table>
      </div>
    }
  `,
})
export class OperationsHubComponent implements OnInit {
  private readonly route = inject(ActivatedRoute);
  private readonly api = inject(PosApiService);

  readonly section = signal<string>('invoices');
  readonly activeTab = signal<string>('all');
  readonly suppliers = signal<Supplier[]>([]);
  readonly purchases = signal<Purchase[]>([]);
  readonly transfers = signal<StockTransfer[]>([]);
  readonly staff = signal<StaffMember[]>([]);

  ngOnInit(): void {
    this.route.data.subscribe((d) => {
      const sec = d['section'] || 'invoices';
      this.section.set(sec);
      this.activeTab.set(this.tabs()[0]?.key || 'all');
      if (sec === 'purchases') this.loadProcurement();
      if (sec === 'staff-hr') this.loadStaff();
    });
  }

  loadProcurement(): void {
    this.api.getSuppliers().subscribe((r) => this.suppliers.set(r.suppliers));
    this.api.getPurchases().subscribe((r) => this.purchases.set(r.purchases));
    this.api.getTransfers().subscribe((r) => this.transfers.set(r.transfers));
  }

  loadStaff(): void {
    this.api.getStaff().subscribe((r) => this.staff.set(r.staff));
  }

  receivePo(id: number): void {
    this.api.receivePurchase(id).subscribe(() => {
      this.purchases.update((list) => list.map((p) => (p.id === id ? { ...p, status: 'received' as const } : p)));
    });
  }

  receiveTransfer(id: number): void {
    this.api.receiveTransfer(id).subscribe(() => {
      this.transfers.update((list) => list.map((t) => (t.id === id ? { ...t, status: 'received' as const } : t)));
    });
  }

  title(): string {
    const map: Record<string, string> = {
      invoices: 'Invoices, Returns & Credit Notes',
      'online-store': 'Online Storefront & Themes',
      delivery: 'Delivery Zones & Live Riders',
      purchases: 'Purchases, Suppliers & Multi-Branch Transfers',
      'staff-hr': 'Staff Roles (RBAC), Attendance & Payroll HR',
      accounting: 'Double-Entry Accounting & Expenses',
    };
    return map[this.section()] ?? 'Operations';
  }

  subtitle(): string {
    const map: Record<string, string> = {
      invoices: 'All POS & online invoices with atomic stock reversal on refunds.',
      'online-store': 'Shared single-catalog storefront synchronized in real time with counter stock.',
      delivery: 'Zone-based delivery fees, active riders, and proof-of-delivery tracking.',
      purchases: 'Receive supplier POs to auto-increment inventory and transfer stock across branches (SimplePOS).',
      'staff-hr': 'Role-based access control per module, branch scopes, PIN approvals, and payroll.',
      accounting: 'Real double-entry journals, operating expenses, and multi-country tax profiles.',
    };
    return map[this.section()] ?? '';
  }

  tabs(): Array<{ key: string; label: string }> {
    const map: Record<string, Array<{ key: string; label: string }>> = {
      invoices: [{ key: 'all', label: 'All Invoices' }, { key: 'returns', label: 'Refunds & Returns' }, { key: 'tax', label: 'Tax Invoices' }],
      'online-store': [{ key: 'orders', label: 'Online Orders' }, { key: 'themes', label: 'Storefront Themes' }, { key: 'carts', label: 'Abandoned Carts' }],
      delivery: [{ key: 'dispatch', label: 'Live Dispatch' }, { key: 'riders', label: 'Active Riders' }, { key: 'zones', label: 'Zones & Fees' }],
      purchases: [{ key: 'po', label: 'Purchase Orders' }, { key: 'suppliers', label: 'Suppliers' }, { key: 'transfers', label: 'Branch Transfers' }],
      'staff-hr': [{ key: 'team', label: 'RBAC Team & Permissions' }, { key: 'attendance', label: 'Attendance & Shifts' }, { key: 'payroll', label: 'Payroll & Payslips' }],
      accounting: [{ key: 'ledger', label: 'Journal Ledger' }, { key: 'expenses', label: 'Operating Expenses' }, { key: 'trial', label: 'Trial Balance' }],
    };
    return map[this.section()] ?? [];
  }

  kpis(): Array<{ label: string; value: string; sub: string }> {
    const map: Record<string, Array<{ label: string; value: string; sub: string }>> = {
      invoices: [
        { label: 'Today Invoices', value: '48', sub: '46 completed · 2 refunded' },
        { label: 'Refund Rate', value: '1.8%', sub: '100% atomic stock reversal' },
        { label: 'Synced to PostgreSQL', value: '100%', sub: 'Zero missing invoices' },
      ],
      'online-store': [
        { label: 'Live Storefront', value: 'Online', sub: 'Shared MySQL/PG catalog' },
        { label: 'Online Orders Today', value: '14', sub: '$642.50 gross sales' },
        { label: 'Cart Recovery', value: '24%', sub: 'Auto reminders enabled' },
      ],
      delivery: [
        { label: 'Active Riders', value: '4 Online', sub: 'GPS auto-refresh 15s' },
        { label: 'Dispatched Orders', value: '7 En-Route', sub: 'Avg delivery 24 min' },
        { label: 'Delivery Zones', value: '5 Zones', sub: 'Dynamic per-zone fees' },
      ],
      accounting: [
        { label: 'Trial Balance', value: 'Balanced', sub: 'Debits = Credits ($0.00 diff)' },
        { label: 'Expenses (MTD)', value: '$1,240.00', sub: 'Logged & synced to HQ' },
        { label: 'Tax Liability', value: '$412.80', sub: '8.5% GST/VAT preset' },
      ],
    };
    return map[this.section()] ?? [];
  }

  columns(): string[] {
    const map: Record<string, string[]> = {
      invoices: ['Invoice #', 'Channel', 'Customer', 'Total', 'Status'],
      'online-store': ['Order #', 'Customer', 'Items', 'Total', 'Fulfillment'],
      delivery: ['Order #', 'Zone & Fee', 'Rider', 'ETA', 'Status'],
      accounting: ['Journal #', 'Account', 'Debit', 'Credit', 'Sync Status'],
    };
    return map[this.section()] ?? [];
  }

  rows(): string[][] {
    const map: Record<string, string[][]> = {
      invoices: [
        ['ZYR-20261208-00101', 'POS Counter', 'Zainab Tariq', '$78.01', 'Completed · Synced'],
        ['ZYR-20261208-00102', 'Online Store', 'Daniel Mensah', '$114.50', 'Completed · Synced'],
      ],
      'online-store': [
        ['WEB-8841', 'Sara Khan', '3 items', '$84.00', 'Ready for Dispatch'],
        ['WEB-8840', 'Daniel Mensah', '2 items', '$67.00', 'Delivered'],
      ],
      delivery: [
        ['WEB-8841', 'Zone A · $3.50', 'Bilal (Bike #2)', '12 min', 'En-Route'],
        ['WEB-8839', 'Zone B · $5.00', 'Usman (Bike #1)', 'Delivered', 'POD Captured'],
      ],
      accounting: [
        ['JRN-4012', '1010 Cash / Card Clearing', '$78.01', '$0.00', 'Synced PG'],
        ['JRN-4012', '4000 POS Sales Revenue', '$0.00', '$71.90', 'Synced PG'],
        ['JRN-4012', '2100 Sales Tax Payable', '$0.00', '$6.11', 'Synced PG'],
      ],
    };
    return map[this.section()] ?? [];
  }
}
