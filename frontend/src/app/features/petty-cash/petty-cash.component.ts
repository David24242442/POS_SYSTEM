import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { AuthService, BusinessModulesService, PettyCashEntry } from '../../core/services';
import { AdomSpinnerComponent } from '../../shared/components/adom-spinner/adom-spinner.component';

@Component({
  selector: 'zyra-petty-cash',
  standalone: true,
  imports: [CommonModule, FormsModule, AdomSpinnerComponent],
  templateUrl: './petty-cash.component.html',
  styleUrl: './petty-cash.component.scss',
})
export class PettyCashComponent implements OnInit {
  private readonly biz = inject(BusinessModulesService);
  readonly auth = inject(AuthService);

  readonly loading = signal(false);
  readonly saving = signal(false);
  readonly feedback = signal('');
  readonly entries = signal<PettyCashEntry[]>([]);
  readonly categories = signal<string[]>([
    'Supplies',
    'Transport & Delivery',
    'Utilities',
    'Packaging',
    'Staff Refreshment',
    'Maintenance',
    'Float Top-Up',
    'Miscellaneous',
  ]);
  readonly summary = signal({ float_balance: 0, total_disbursed: 0, pending_amount: 0 });
  readonly showModal = signal(false);

  form = {
    entry_type: 'disbursement' as 'disbursement' | 'float_topup',
    category: 'Supplies',
    description: '',
    amount: 0,
    incurred_on: new Date().toISOString().slice(0, 10),
  };

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.loading.set(true);
    this.biz.getPettyCash().subscribe({
      next: (r) => {
        this.entries.set(r.entries);
        if (r.categories?.length) this.categories.set(r.categories);
        this.summary.set(r.summary);
        this.loading.set(false);
      },
      error: () => this.loading.set(false),
    });
  }

  openModal(type: 'disbursement' | 'float_topup'): void {
    this.form = {
      entry_type: type,
      category: type === 'float_topup' ? 'Float Top-Up' : 'Supplies',
      description: '',
      amount: 0,
      incurred_on: new Date().toISOString().slice(0, 10),
    };
    this.showModal.set(true);
  }

  submit(): void {
    if (!this.form.description.trim() || Number(this.form.amount) <= 0) return;
    this.saving.set(true);
    this.biz
      .createPettyCash({
        entry_type: this.form.entry_type,
        category: this.form.category,
        description: this.form.description.trim(),
        amount: Number(this.form.amount),
        incurred_on: this.form.incurred_on,
      })
      .subscribe({
        next: (res) => {
          this.saving.set(false);
          this.showModal.set(false);
          this.feedback.set(res.message);
          this.load();
        },
        error: () => this.saving.set(false),
      });
  }

  setStatus(entry: PettyCashEntry, status: 'approved' | 'rejected'): void {
    this.biz.updatePettyCashStatus(entry.id, status).subscribe((res) => {
      this.feedback.set(res.message);
      this.load();
    });
  }
}
