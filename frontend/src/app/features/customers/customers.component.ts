import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { PosApiService } from '../../core/services/pos-api.service';
import { Customer } from '../../core/models/pos.models';

@Component({
  selector: 'zyra-customers',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="page-header">
      <div>
        <h1>Customers, Wallets &amp; Khata Ledger</h1>
        <p>Track store wallets, loyalty points, and customer credit accounts across counter and central sync.</p>
      </div>
      <button class="btn btn-primary" (click)="showAdd.set(true)">+ Add Customer</button>
    </div>

    <div class="card" style="margin-bottom:16px;">
      <input class="input" [(ngModel)]="search" (ngModelChange)="load()" placeholder="Search customers by name or phone..." />
    </div>

    <div class="card" style="overflow-x:auto;">
      <table class="data-table">
        <thead>
          <tr>
            <th>Customer</th>
            <th>Tier</th>
            <th>Store Wallet</th>
            <th>Khata (Credit Owed)</th>
            <th>Loyalty</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @for (c of customers(); track c.id) {
            <tr>
              <td>
                <strong>{{ c.name }}</strong>
                <div class="sub">{{ c.phone || 'No phone' }} @if (c.email) { · {{ c.email }} }</div>
              </td>
              <td><span class="badge badge-brand">{{ c.membership_tier | uppercase }}</span></td>
              <td class="tabular"><strong>\${{ c.wallet_balance | number:'1.2-2' }}</strong></td>
              <td>
                <span class="badge tabular" [class.badge-warning]="c.credit_balance > 0" [class.badge-success]="c.credit_balance === 0">
                  \${{ c.credit_balance | number:'1.2-2' }} / \${{ c.credit_limit | number:'1.0-0' }}
                </span>
              </td>
              <td class="tabular">{{ c.loyalty_points }} pts · {{ c.visits_count }} visits</td>
              <td>
                <div style="display:flex;gap:6px;">
                  <button class="btn btn-secondary btn-sm" (click)="payKhata(c)" [disabled]="c.credit_balance <= 0">Record Payment</button>
                  <button class="btn btn-secondary btn-sm" (click)="topUp(c)">+$25 Wallet</button>
                </div>
              </td>
            </tr>
          }
        </tbody>
      </table>
    </div>

    @if (showAdd()) {
      <div class="modal-backdrop" (click)="showAdd.set(false)">
        <div class="modal-panel" (click)="$event.stopPropagation()">
          <h3>New Customer Profile</h3>
          <form class="form-stack" (ngSubmit)="saveCustomer()">
            <label>Full Name <input class="input" [(ngModel)]="draft.name" name="name" required /></label>
            <label>Phone <input class="input" [(ngModel)]="draft.phone" name="phone" /></label>
            <label>Email <input class="input" type="email" [(ngModel)]="draft.email" name="email" /></label>
            <label>Khata Credit Limit (\$) <input class="input" type="number" [(ngModel)]="draft.credit_limit" name="limit" /></label>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px;">
              <button type="button" class="btn btn-secondary" (click)="showAdd.set(false)">Cancel</button>
              <button type="submit" class="btn btn-primary">Create Customer</button>
            </div>
          </form>
        </div>
      </div>
    }
  `,
  styles: [`
    .sub { font-size: 0.76rem; color: var(--text-secondary); }
    .form-stack {
      display: flex;
      flex-direction: column;
      gap: 12px;
      margin-top: 14px;
      label { display: flex; flex-direction: column; gap: 5px; font-size: 0.8rem; font-weight: 600; color: var(--text-secondary); }
    }
  `],
})
export class CustomersComponent implements OnInit {
  private readonly api = inject(PosApiService);

  readonly customers = signal<Customer[]>([]);
  readonly showAdd = signal(false);
  search = '';
  draft: Partial<Customer> = { name: '', phone: '', email: '', credit_limit: 500 };

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.api.getCustomers(this.search).subscribe((res) => this.customers.set(res.customers));
  }

  saveCustomer(): void {
    this.api.createCustomer(this.draft).subscribe(() => {
      this.showAdd.set(false);
      this.draft = { name: '', phone: '', email: '', credit_limit: 500 };
      this.load();
    });
  }

  payKhata(c: Customer): void {
    const pay = Math.min(c.credit_balance, 25);
    this.api.recordKhataPayment(c.id, pay, 'cash').subscribe(() => this.load());
  }

  topUp(c: Customer): void {
    this.api.topUpWallet(c.id, 25, 'cash').subscribe(() => this.load());
  }
}
