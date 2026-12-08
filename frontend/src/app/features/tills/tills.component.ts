import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ApprovalService } from '../../core/services';
import { ClosingPeriod, ClosingPreview, SalesClosing } from '../../core/models';

@Component({
  selector: 'zyra-tills',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  templateUrl: './tills.component.html',
  styleUrl: './tills.component.scss',
})
export class TillsComponent implements OnInit {
  private readonly approvalService = inject(ApprovalService);

  readonly periods: Array<{ key: ClosingPeriod; title: string; badge: string; desc: string }> = [
    { key: 'eod', title: 'End of Day', badge: 'EOD', desc: 'Daily till reconciliation & cash count' },
    { key: 'eow', title: 'End of Week', badge: 'EOW', desc: 'Weekly consolidated branch sales closing' },
    { key: 'eom', title: 'End of Month', badge: 'EOM', desc: 'Monthly financial close for HQ PostgreSQL' },
    { key: 'eoy', title: 'End of Year', badge: 'EOY', desc: 'Annual fiscal sales closing & audit batch' },
  ];

  readonly selectedPeriod = signal<ClosingPeriod>('eod');
  readonly preview = signal<ClosingPreview | null>(null);
  readonly closings = signal<SalesClosing[]>([]);
  readonly submitting = signal(false);
  readonly feedback = signal('');

  readonly countedCash = signal<number>(0);
  notes = '';

  readonly expectedCash = computed(() => this.preview()?.summary.cash_total ?? 0);
  readonly variance = computed(() => Number((this.countedCash() - this.expectedCash()).toFixed(2)));
  readonly varianceLabel = computed(() => {
    const v = this.variance();
    if (v === 0) return 'Balanced ($0.00)';
    return `${v > 0 ? '+$' : '-$'}${Math.abs(v).toFixed(2)}`;
  });

  ngOnInit(): void {
    this.loadAll();
  }

  selectPeriod(period: ClosingPeriod): void {
    this.selectedPeriod.set(period);
    this.loadPreview();
  }

  loadAll(): void {
    this.loadPreview();
    this.approvalService.getClosings().subscribe((res) => this.closings.set(res.closings));
  }

  loadPreview(): void {
    this.approvalService.previewClosing(this.selectedPeriod()).subscribe((res) => {
      this.preview.set(res);
      this.countedCash.set(res.summary.cash_total);
    });
  }

  submitClosing(): void {
    const p = this.preview();
    if (!p || p.summary.invoice_count === 0) {
      this.feedback.set('No unsubmitted completed sales found for this closing period.');
      return;
    }

    this.submitting.set(true);
    this.feedback.set('');
    this.approvalService.submitClosing(this.selectedPeriod(), this.countedCash(), this.notes.trim() || undefined).subscribe({
      next: (res) => {
        this.submitting.set(false);
        this.notes = '';
        this.feedback.set(res.message);
        this.loadAll();
      },
      error: (err) => {
        this.submitting.set(false);
        this.feedback.set(err?.error?.message || 'Unable to submit sales closing.');
      },
    });
  }
}
