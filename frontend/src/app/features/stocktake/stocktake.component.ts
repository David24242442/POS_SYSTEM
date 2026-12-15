import { Component, OnDestroy, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Subscription } from 'rxjs';
import {
  BarcodeScannerService,
  BulkImportRow,
  BusinessModulesService,
  StocktakeRound,
} from '../../core/services';
import { AdomSpinnerComponent } from '../../shared/components/adom-spinner/adom-spinner.component';

@Component({
  selector: 'zyra-stocktake',
  standalone: true,
  imports: [CommonModule, FormsModule, AdomSpinnerComponent],
  templateUrl: './stocktake.component.html',
  styleUrl: './stocktake.component.scss',
})
export class StocktakeComponent implements OnInit, OnDestroy {
  private readonly biz = inject(BusinessModulesService);
  private readonly scanner = inject(BarcodeScannerService);
  private scanSub?: Subscription;

  readonly activeTab = signal<'stocktake' | 'bulk'>('stocktake');
  readonly loading = signal(false);
  readonly saving = signal(false);
  readonly feedback = signal('');
  readonly errorMsg = signal('');

  // Stocktake state
  readonly rounds = signal<StocktakeRound[]>([]);
  readonly selectedRound = signal<StocktakeRound | null>(null);
  newZone = 'Main Floor';
  newRoundNotes = '';
  scanCode = '';
  countedQty = 1;
  entryNotes = '';

  // Bulk CSV/Excel Import state
  importMode: 'create_or_update' | 'stock_load' = 'create_or_update';
  submitForApproval = true;
  readonly parsedRows = signal<BulkImportRow[]>([]);
  readonly fileName = signal('');

  ngOnInit(): void {
    this.loadRounds();
    this.scanSub = this.scanner.start().subscribe((barcode) => {
      if (this.activeTab() === 'stocktake' && this.selectedRound()?.status === 'open') {
        this.scanCode = barcode;
        this.recordScanEntry();
      }
    });
  }

  ngOnDestroy(): void {
    this.scanSub?.unsubscribe();
  }

  loadRounds(): void {
    this.loading.set(true);
    this.biz.getStocktakeRounds().subscribe({
      next: (res) => {
        this.rounds.set(res.rounds);
        if (res.rounds.length && !this.selectedRound()) {
          this.selectedRound.set(res.rounds[0]);
        }
        this.loading.set(false);
      },
      error: () => this.loading.set(false),
    });
  }

  startRound(): void {
    if (!this.newZone.trim()) return;
    this.saving.set(true);
    this.errorMsg.set('');
    this.biz.createStocktakeRound(this.newZone.trim(), this.newRoundNotes.trim() || undefined).subscribe({
      next: (res) => {
        this.saving.set(false);
        this.rounds.update((list) => [res.round, ...list]);
        this.selectedRound.set(res.round);
        this.newRoundNotes = '';
        this.feedback.set(res.message);
      },
      error: (err) => {
        this.saving.set(false);
        this.errorMsg.set(err?.error?.message || 'Unable to start stocktake round.');
      },
    });
  }

  recordScanEntry(): void {
    const round = this.selectedRound();
    if (!round || !this.scanCode.trim()) return;
    this.saving.set(true);
    this.errorMsg.set('');
    this.biz
      .addStocktakeEntry(round.id, {
        code: this.scanCode.trim(),
        counted_qty: Number(this.countedQty) || 0,
        zone: round.zone,
        notes: this.entryNotes.trim() || undefined,
      })
      .subscribe({
        next: (res) => {
          this.saving.set(false);
          this.selectedRound.set(res.round);
          this.rounds.update((list) => list.map((r) => (r.id === res.round.id ? res.round : r)));
          this.scanCode = '';
          this.entryNotes = '';
          this.feedback.set(res.message);
        },
        error: (err) => {
          this.saving.set(false);
          this.errorMsg.set(err?.error?.message || 'Product SKU/Barcode not found.');
        },
      });
  }

  submitRoundForApproval(): void {
    const round = this.selectedRound();
    if (!round) return;
    this.saving.set(true);
    this.errorMsg.set('');
    this.biz.submitStocktakeRound(round.id).subscribe({
      next: (res) => {
        this.saving.set(false);
        this.selectedRound.set(res.round);
        this.rounds.update((list) => list.map((r) => (r.id === res.round.id ? res.round : r)));
        this.feedback.set(res.message);
      },
      error: (err) => {
        this.saving.set(false);
        this.errorMsg.set(err?.error?.message || 'Unable to submit stocktake round.');
      },
    });
  }

  // --- Bulk CSV/Excel Import ---
  downloadTemplate(): void {
    const csv = [
      'sku,barcode,name,category,cost_price,selling_price,stock_qty,reorder_level,batch_number,expiry_date',
      'SIG-BEA-101,8909001001011,Signature Shea Butter Cream 250ml,Beauty & Care,18.00,35.00,40,10,BT-2026-01,2027-06-30',
      'SIG-BEA-102,8909001001028,Signature Argan Hair Serum 100ml,Beauty & Care,24.50,49.00,25,8,BT-2026-02,2027-09-15',
    ].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'signature_bulk_import_template.csv';
    a.click();
    URL.revokeObjectURL(url);
  }

  onFileSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    this.fileName.set(file.name);
    this.errorMsg.set('');

    const reader = new FileReader();
    reader.onload = () => {
      const text = String(reader.result || '');
      const lines = text.split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
      if (lines.length < 2) {
        this.errorMsg.set('CSV file must have a header row and at least one product row.');
        return;
      }
      const sep = lines[0].includes('\t') ? '\t' : ',';
      const headers = lines[0].split(sep).map((h) => h.trim().toLowerCase().replace(/[^a-z0-9_]/g, ''));
      const rows: BulkImportRow[] = [];

      for (let i = 1; i < lines.length && rows.length < 500; i++) {
        const cols = lines[i].split(sep).map((c) => c.trim().replace(/^"|"$/g, ''));
        const rec: Record<string, string> = {};
        headers.forEach((h, idx) => (rec[h] = cols[idx] ?? ''));
        if (!rec['sku']) continue;
        rows.push({
          sku: rec['sku'],
          barcode: rec['barcode'] || rec['sku'],
          name: rec['name'] || rec['product_name'] || rec['sku'],
          category: rec['category'] || 'General',
          cost_price: Number(rec['cost_price'] || rec['cost'] || 0),
          selling_price: Number(rec['selling_price'] || rec['price'] || 0),
          stock_qty: Number(rec['stock_qty'] || rec['qty'] || 0),
          reorder_level: Number(rec['reorder_level'] || 10),
          batch_number: rec['batch_number'] || undefined,
          expiry_date: rec['expiry_date'] || undefined,
        });
      }
      this.parsedRows.set(rows);
    };
    reader.readAsText(file);
  }

  runBulkImport(): void {
    const rows = this.parsedRows();
    if (!rows.length) return;
    this.saving.set(true);
    this.errorMsg.set('');
    this.biz.bulkImportProducts(this.importMode, this.submitForApproval, rows).subscribe({
      next: (res) => {
        this.saving.set(false);
        this.feedback.set(res.message);
        this.parsedRows.set([]);
        this.fileName.set('');
      },
      error: (err) => {
        this.saving.set(false);
        this.errorMsg.set(err?.error?.message || 'Bulk import failed.');
      },
    });
  }
}
