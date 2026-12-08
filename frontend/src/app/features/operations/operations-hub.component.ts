import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ActivatedRoute } from '@angular/router';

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
  `,
})
export class OperationsHubComponent implements OnInit {
  private readonly route = inject(ActivatedRoute);

  readonly section = signal<string>('invoices');
  readonly activeTab = signal<string>('all');

  ngOnInit(): void {
    this.route.data.subscribe((d) => {
      this.section.set(d['section'] || 'invoices');
      this.activeTab.set(this.tabs()[0]?.key || 'all');
    });
  }

  title(): string {
    const map: Record<string, string> = {
      invoices: 'Invoices, Returns & Credit Notes',
      'online-store': 'Online Storefront & Themes',
      delivery: 'Delivery Zones & Live Riders',
      purchases: 'Purchases, Suppliers & Transfers',
      'staff-hr': 'Staff Roles, Attendance & Payroll HR',
      accounting: 'Double-Entry Accounting & Expenses',
    };
    return map[this.section()] ?? 'Operations';
  }

  subtitle(): string {
    const map: Record<string, string> = {
      invoices: 'All POS & online invoices with atomic stock reversal on refunds.',
      'online-store': 'Shared single-catalog storefront synchronized in real time with counter stock.',
      delivery: 'Zone-based delivery fees, active riders, and proof-of-delivery tracking.',
      purchases: 'Supplier purchase orders, goods receipt, and branch-to-branch stock transfers.',
      'staff-hr': '25+ branch-scoped role presets, clock-in/out attendance, and automated payslips.',
      accounting: 'Real double-entry journals, operating expenses, and multi-country tax profiles.',
    };
    return map[this.section()] ?? '';
  }

  tabs(): Array<{ key: string; label: string }> {
    const map: Record<string, Array<{ key: string; label: string }>> = {
      invoices: [{ key: 'all', label: 'All Invoices' }, { key: 'returns', label: 'Refunds & Returns' }, { key: 'held', label: 'Held Bills' }, { key: 'tax', label: 'Tax Invoices' }],
      'online-store': [{ key: 'orders', label: 'Online Orders' }, { key: 'themes', label: 'Storefront Themes' }, { key: 'carts', label: 'Abandoned Carts' }, { key: 'domain', label: 'Custom Domain' }],
      delivery: [{ key: 'dispatch', label: 'Live Dispatch' }, { key: 'riders', label: 'Active Riders' }, { key: 'zones', label: 'Zones & Fees' }, { key: 'pod', label: 'Proof of Delivery' }],
      purchases: [{ key: 'po', label: 'Purchase Orders' }, { key: 'suppliers', label: 'Suppliers' }, { key: 'transfers', label: 'Branch Transfers' }, { key: 'grn', label: 'Goods Receipt' }],
      'staff-hr': [{ key: 'team', label: 'Team & Roles' }, { key: 'attendance', label: 'Attendance & Shifts' }, { key: 'payroll', label: 'Payroll & Payslips' }, { key: 'leave', label: 'Leave Requests' }],
      accounting: [{ key: 'ledger', label: 'Journal Ledger' }, { key: 'expenses', label: 'Operating Expenses' }, { key: 'trial', label: 'Trial Balance' }, { key: 'tax', label: 'Tax Presets' }],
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
        { label: 'Cart Recovery', value: '24%', sub: 'Auto WhatsApp & email reminders' },
      ],
      delivery: [
        { label: 'Active Riders', value: '4 Online', sub: 'GPS auto-refresh 15s' },
        { label: 'Dispatched Orders', value: '7 En-Route', sub: 'Avg delivery 24 min' },
        { label: 'Delivery Zones', value: '5 Zones', sub: 'Dynamic per-zone checkout fees' },
      ],
      purchases: [
        { label: 'Open POs', value: '3 Orders', sub: '$1,840.00 inbound stock' },
        { label: 'Active Suppliers', value: '12 Vendors', sub: 'Auto reorder triggers enabled' },
        { label: 'Branch Transfers', value: '2 In Transit', sub: 'Reconciled via PostgreSQL HQ' },
      ],
      'staff-hr': [
        { label: 'Staff On Shift', value: '6 / 8', sub: 'Clocked in via PIN' },
        { label: 'Role Presets', value: '25+ Roles', sub: 'Owner, Manager, Cashier, Pharmacist' },
        { label: 'Monthly Payroll', value: '$8,450', sub: 'Includes 2.5% sales commission' },
      ],
      accounting: [
        { label: 'Trial Balance', value: 'Balanced', sub: 'Debits = Credits ($0.00 diff)' },
        { label: 'Expenses (MTD)', value: '$1,240.00', sub: 'Logged & synced to HQ' },
        { label: 'Tax Liability', value: '$412.80', sub: '8.5% GST/VAT preset active' },
      ],
    };
    return map[this.section()] ?? [];
  }

  columns(): string[] {
    const map: Record<string, string[]> = {
      invoices: ['Invoice #', 'Channel', 'Customer', 'Total', 'Status'],
      'online-store': ['Order #', 'Customer', 'Items', 'Total', 'Fulfillment'],
      delivery: ['Order #', 'Zone & Fee', 'Rider', 'ETA', 'Status'],
      purchases: ['PO Number', 'Supplier', 'Items', 'Amount', 'Status'],
      'staff-hr': ['Employee', 'Role Preset', 'Branch Scope', 'Shift Status', 'Commission'],
      accounting: ['Journal #', 'Account', 'Debit', 'Credit', 'Sync Status'],
    };
    return map[this.section()] ?? [];
  }

  rows(): string[][] {
    const map: Record<string, string[][]> = {
      invoices: [
        ['ZYR-20261208-00101', 'POS Counter', 'Zainab Tariq', '$78.01', 'Completed · Synced'],
        ['ZYR-20261208-00102', 'Online Store', 'Daniel Mensah', '$114.50', 'Completed · Synced'],
        ['ZYR-20261208-00099', 'POS Counter', 'Walk-in', '$19.50', 'Refunded · Stock Reversed'],
      ],
      'online-store': [
        ['WEB-8841', 'Sara Khan', '3 items', '$84.00', 'Ready for Dispatch'],
        ['WEB-8840', 'Daniel Mensah', '2 items', '$67.00', 'Delivered'],
      ],
      delivery: [
        ['WEB-8841', 'Zone A · $3.50', 'Bilal (Bike #2)', '12 min', 'En-Route'],
        ['WEB-8839', 'Zone B · $5.00', 'Usman (Bike #1)', 'Delivered', 'POD Captured'],
      ],
      purchases: [
        ['PO-2026-041', 'Apex Beverage Roasters', '120 units', '$420.00', 'Received'],
        ['PO-2026-042', 'Nordic Cotton Apparel', '80 units', '$760.00', 'In Transit'],
      ],
      'staff-hr': [
        ['Hassan Jawad', 'Owner (Full Scope)', 'All Branches', 'Clocked In', '—'],
        ['Amina Yusuf', 'Cashier + Floor', 'BR-001 Flagship', 'Clocked In', '2.5%'],
        ['Tariq Mehmood', 'Branch Manager', 'BR-001 Flagship', 'Off Shift', '1.5%'],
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
