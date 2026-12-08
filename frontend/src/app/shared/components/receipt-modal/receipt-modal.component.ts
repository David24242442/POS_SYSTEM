import { Component, EventEmitter, Input, Output, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Sale } from '../../../core/models/pos.models';
import { PosApiService } from '../../../core/services/pos-api.service';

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
              <button class="btn btn-sm" [class.btn-primary]="format() === '80mm'" [class.btn-secondary]="format() !== '80mm'" (click)="format.set('80mm')">80mm Thermal</button>
              <button class="btn btn-sm" [class.btn-primary]="format() === '58mm'" [class.btn-secondary]="format() !== '58mm'" (click)="format.set('58mm')">58mm Mini</button>
              <button class="btn btn-sm" [class.btn-primary]="format() === 'a4'" [class.btn-secondary]="format() !== 'a4'" (click)="format.set('a4')">A4 Invoice</button>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <button class="btn btn-soft btn-sm" (click)="loadEscPos()">ESC/POS Bridge</button>
              <a class="btn btn-secondary btn-sm" [href]="pdfUrl(sale.id)" target="_blank" style="text-decoration:none;">PDF</a>
              <button class="btn btn-primary btn-sm" (click)="print()">Print</button>
              <button class="btn btn-secondary btn-sm" (click)="close.emit()">✕</button>
            </div>
          </div>

          <div class="receipt-sheet" [class.thermal80]="format() === '80mm'" [class.thermal58]="format() === '58mm'">
            <div class="sheet-head">
              <h2>ZYRA POS</h2>
              <p>Flagship Counter · Branch BR-001</p>
              <p class="mono">Invoice: {{ sale.invoice_no }}</p>
              <p class="mono">{{ sale.created_at | date:'medium' }}</p>
            </div>

            <div class="divider"></div>

            <table class="line-table">
              <thead><tr><th>Item</th><th class="right">Qty</th><th class="right">Total</th></tr></thead>
              <tbody>
                @for (item of sale.items ?? []; track $index) {
                  <tr>
                    <td>
                      <div>{{ item.product_name }}</div>
                      <small>{{ item.sku }} · \${{ item.unit_price | number:'1.2-2' }}@if ((item.discount_amount || 0) > 0) { · Disc -\${{ item.discount_amount | number:'1.2-2' }} }</small>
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
                <div><span>Total Discount</span><span class="tabular">-\${{ sale.discount_amount | number:'1.2-2' }}</span></div>
              }
              <div><span>Tax</span><span class="tabular">\${{ sale.tax_amount | number:'1.2-2' }}</span></div>
              <div class="grand"><span>Total</span><span class="tabular">\${{ sale.total_amount | number:'1.2-2' }}</span></div>
              @for (p of sale.payments ?? []; track $index) {
                <div><span>Paid ({{ p.method | uppercase }})</span><span class="tabular">\${{ p.amount | number:'1.2-2' }}</span></div>
              }
              @if (sale.change_amount > 0) {
                <div><span>Change</span><span class="tabular">\${{ sale.change_amount | number:'1.2-2' }}</span></div>
              }
            </div>

            <div class="divider"></div>
            <p class="footer-note">
              MySQL Client · Sync: <strong>{{ sale.synced_to_central ? 'Synced to PostgreSQL Central' : 'Queued in Sync Outbox' }}</strong>
            </p>
          </div>

          @if (escposInfo(); as ep) {
            <div class="escpos-box">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                <strong>ESC/POS Thermal Payload ({{ ep.paper_width }})</strong>
                <a class="btn btn-primary btn-sm" [href]="ep.bridge_uri" style="text-decoration:none;">Send to Print Bridge</a>
              </div>
              <pre>{{ ep.plain_preview }}</pre>
            </div>
          }
        </div>
      </div>
    }
  `,
  styles: [`
    .receipt-toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap: 8px; flex-wrap: wrap; }
    .format-tabs { display: flex; gap: 5px; }
    .receipt-sheet {
      background: #ffffff; color: #18181b; border-radius: 12px; padding: 24px;
      border: 1px dashed #ddd6fe; margin: 0 auto;
      &.thermal80 { max-width: 330px; padding: 18px; font-size: 0.82rem; }
      &.thermal58 { max-width: 250px; padding: 14px; font-size: 0.76rem; }
    }
    .sheet-head { text-align: center; h2 { color: rgb(var(--brand-700)); font-size: 1.2rem; } p { margin: 2px 0; color: #64748b; font-size: 0.76rem; } .mono { font-family: monospace; } }
    .divider { border-top: 1px dashed #ddd6fe; margin: 12px 0; }
    .line-table { width: 100%; border-collapse: collapse; th, td { padding: 5px 0; font-size: 0.8rem; } th { color: #64748b; text-align: left; } .right { text-align: right; } small { color: #64748b; font-size: 0.7rem; } }
    .totals { display: flex; flex-direction: column; gap: 5px; font-size: 0.84rem; > div { display: flex; justify-content: space-between; } .grand { font-weight: 700; font-size: 1.05rem; margin-top: 4px; color: rgb(var(--brand-700)); } }
    .footer-note { text-align: center; font-size: 0.73rem; color: #64748b; margin: 0; }
    .escpos-box { margin-top:14px; padding:12px; border-radius:10px; background:rgb(var(--brand-50)); border:1px solid var(--bg-border); pre { margin:0; font-size:0.72rem; overflow-x:auto; white-space:pre-wrap; } }
  `],
})
export class ReceiptModalComponent {
  @Input() sale: Sale | null = null;
  @Output() close = new EventEmitter<void>();

  private readonly api = inject(PosApiService);

  readonly format = signal<'80mm' | '58mm' | 'a4'>('80mm');
  readonly escposInfo = signal<{ paper_width: string; plain_preview: string; bridge_uri: string } | null>(null);

  pdfUrl(id: number): string {
    return this.api.getSalePdfUrl(id);
  }

  loadEscPos(): void {
    if (!this.sale) return;
    const width = this.format() === '58mm' ? '58mm' : '80mm';
    this.api.getEscPosPayload(this.sale.id, width).subscribe((res) => this.escposInfo.set(res));
  }

  print(): void {
    window.print();
  }
}
