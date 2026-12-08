import { Component, EventEmitter, Input, Output, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Sale } from '../../../core/models/pos.models';

@Component({
  selector: 'zyra-receipt-modal',
  standalone: true,
  imports: [CommonModule],
  template: `
    @if (sale) {
      <div class="modal-backdrop" (click)="close.emit()">
        <div class="modal-panel" (click)="$event.stopPropagation()">
          <div class="receipt-toolbar">
            <div class="format-tabs">
              <button class="btn btn-sm" [class.btn-primary]="format() === 'thermal'" [class.btn-secondary]="format() !== 'thermal'" (click)="format.set('thermal')">80mm Thermal</button>
              <button class="btn btn-sm" [class.btn-primary]="format() === 'a4'" [class.btn-secondary]="format() !== 'a4'" (click)="format.set('a4')">A4 Invoice</button>
            </div>
            <div style="display:flex;gap:8px;">
              <button class="btn btn-primary btn-sm" (click)="print()">Print Receipt</button>
              <button class="btn btn-secondary btn-sm" (click)="close.emit()">Close</button>
            </div>
          </div>

          <div class="receipt-sheet" [class.thermal]="format() === 'thermal'">
            <div class="sheet-head">
              <h2>ZYRA POS</h2>
              <p>Flagship Counter · Branch BR-001</p>
              <p class="mono">Invoice: {{ sale.invoice_no }}</p>
              <p class="mono">{{ sale.created_at | date:'medium' }}</p>
            </div>

            <div class="divider"></div>

            <table class="line-table">
              <thead>
                <tr><th>Item</th><th class="right">Qty</th><th class="right">Total</th></tr>
              </thead>
              <tbody>
                @for (item of sale.items ?? []; track $index) {
                  <tr>
                    <td>
                      <div>{{ item.product_name }}</div>
                      <small>{{ item.sku }} · \${{ item.unit_price | number:'1.2-2' }}</small>
                    </td>
                    <td class="right tabular">{{ item.quantity }}</td>
                    <td class="right tabular">\${{ item.line_total | number:'1.2-2' }}</td>
                  </tr>
                }
              </tbody>
            </table>

            <div class="divider"></div>

            <div class="totals">
              <div><span>Subtotal</span><span class="tabular">\${{ sale.subtotal | number:'1.2-2' }}</span></div>
              @if (sale.discount_amount > 0) {
                <div><span>Discount</span><span class="tabular">-\${{ sale.discount_amount | number:'1.2-2' }}</span></div>
              }
              <div><span>Tax</span><span class="tabular">\${{ sale.tax_amount | number:'1.2-2' }}</span></div>
              <div class="grand"><span>Total</span><span class="tabular">\${{ sale.total_amount | number:'1.2-2' }}</span></div>
              <div><span>Paid ({{ sale.primary_payment_method | uppercase }})</span><span class="tabular">\${{ sale.paid_amount | number:'1.2-2' }}</span></div>
              @if (sale.change_amount > 0) {
                <div><span>Change</span><span class="tabular">\${{ sale.change_amount | number:'1.2-2' }}</span></div>
              }
            </div>

            <div class="divider"></div>
            <p class="footer-note">
              Saved to MySQL Client · Sync Status:
              <strong>{{ sale.synced_to_central ? 'Synced to PostgreSQL Central' : 'Queued in Sync Outbox' }}</strong>
            </p>
          </div>
        </div>
      </div>
    }
  `,
  styles: [`
    .receipt-toolbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 16px;
      gap: 10px;
      flex-wrap: wrap;
    }
    .format-tabs { display: flex; gap: 6px; }
    .receipt-sheet {
      background: #ffffff;
      color: #111110;
      border-radius: 12px;
      padding: 24px;
      border: 1px dashed #d4d4d8;
      margin: 0 auto;
      &.thermal { max-width: 320px; padding: 18px; font-size: 0.82rem; }
    }
    .sheet-head {
      text-align: center;
      h2 { color: #111110; font-size: 1.2rem; }
      p { margin: 2px 0; color: #52525b; font-size: 0.78rem; }
      .mono { font-family: monospace; }
    }
    .divider { border-top: 1px dashed #d4d4d8; margin: 12px 0; }
    .line-table {
      width: 100%;
      border-collapse: collapse;
      th, td { padding: 6px 0; font-size: 0.82rem; }
      th { color: #71717a; text-align: left; }
      .right { text-align: right; }
      small { color: #71717a; font-size: 0.72rem; }
    }
    .totals {
      display: flex;
      flex-direction: column;
      gap: 6px;
      font-size: 0.85rem;
      > div { display: flex; justify-content: space-between; }
      .grand { font-weight: 700; font-size: 1.05rem; margin-top: 4px; }
    }
    .footer-note {
      text-align: center;
      font-size: 0.75rem;
      color: #52525b;
      margin: 0;
    }
  `],
})
export class ReceiptModalComponent {
  @Input() sale: Sale | null = null;
  @Output() close = new EventEmitter<void>();
  readonly format = signal<'thermal' | 'a4'>('thermal');

  print(): void {
    window.print();
  }
}
