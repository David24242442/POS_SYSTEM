import { Component, EventEmitter, Input, Output, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Sale } from '../../../core/models';
import { PosService } from '../../../core/services';

@Component({
  selector: 'zyra-receipt-modal',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './receipt-modal.component.html',
  styleUrl: './receipt-modal.component.scss',
})
export class ReceiptModalComponent {
  @Input() sale: Sale | null = null;
  @Output() close = new EventEmitter<void>();

  private readonly pos = inject(PosService);

  readonly format = signal<'80mm' | '58mm' | 'a4'>('80mm');
  readonly escposInfo = signal<{ paper_width: string; plain_preview: string; bridge_uri: string } | null>(null);

  pdfUrl(id: number): string {
    return this.pos.getSalePdfUrl(id);
  }

  loadEscPos(): void {
    if (!this.sale) return;
    const width = this.format() === '58mm' ? '58mm' : '80mm';
    this.pos.getEscPosPayload(this.sale.id, width).subscribe((res) => this.escposInfo.set(res));
  }

  print(): void {
    window.print();
  }
}
