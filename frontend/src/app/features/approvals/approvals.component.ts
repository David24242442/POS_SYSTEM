import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ApprovalService, AuthService } from '../../core/services';
import { ApprovalDetailResponse, ApprovalRequest, ApprovalSummary } from '../../core/models';
import { AdomSpinnerComponent } from '../../shared/components/adom-spinner/adom-spinner.component';

@Component({
  selector: 'zyra-approvals',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink, AdomSpinnerComponent],
  templateUrl: './approvals.component.html',
  styleUrl: './approvals.component.scss',
})
export class ApprovalsComponent implements OnInit {
  private readonly approvalService = inject(ApprovalService);
  readonly auth = inject(AuthService);

  readonly filterTabs: ReadonlyArray<'pending' | 'approved' | 'rejected' | 'all'> = ['pending', 'approved', 'rejected', 'all'];
  readonly filter = signal<'pending' | 'approved' | 'rejected' | 'all'>('pending');
  readonly items = signal<ApprovalRequest[]>([]);
  readonly loading = signal<boolean>(false);
  readonly summary = signal<ApprovalSummary>({
    pending: 0,
    approved: 0,
    rejected: 0,
    outbox_awaiting_approval: 0,
    outbox_approved_ready: 0,
  });
  readonly feedback = signal('');
  readonly busyId = signal<number | null>(null);
  readonly rejectingItem = signal<ApprovalRequest | null>(null);

  // Full Detail Inspection Modal State
  readonly inspectingItem = signal<ApprovalRequest | null>(null);
  readonly detailLoading = signal<boolean>(false);
  readonly detailData = signal<ApprovalDetailResponse | null>(null);

  managerPin = '1234';
  reviewNotes = '';
  rejectReason = '';

  ngOnInit(): void {
    this.load();
  }

  setFilter(next: 'pending' | 'approved' | 'rejected' | 'all'): void {
    this.filter.set(next);
    this.load();
  }

  load(): void {
    this.loading.set(true);
    this.approvalService.getApprovals(this.filter()).subscribe({
      next: (res) => {
        this.items.set(res.approvals);
        this.summary.set(res.summary);
        this.loading.set(false);
      },
      error: () => this.loading.set(false),
    });
  }

  openDetails(item: ApprovalRequest): void {
    this.inspectingItem.set(item);
    this.detailData.set(null);
    this.detailLoading.set(true);
    this.approvalService.getApprovalDetails(item.id).subscribe({
      next: (res) => {
        this.detailData.set(res);
        this.detailLoading.set(false);
      },
      error: () => {
        this.detailLoading.set(false);
      },
    });
  }

  closeDetails(): void {
    this.inspectingItem.set(null);
    this.detailData.set(null);
  }

  approve(item: ApprovalRequest): void {
    this.busyId.set(item.id);
    this.feedback.set('');
    this.approvalService.approve(item.id, this.managerPin.trim() || undefined, this.reviewNotes.trim() || undefined).subscribe({
      next: (res) => {
        this.busyId.set(null);
        this.reviewNotes = '';
        this.closeDetails();
        this.feedback.set(res.message);
        this.load();
      },
      error: (err) => {
        this.busyId.set(null);
        this.feedback.set(err?.error?.message || 'Approval failed. Enter a valid Manager PIN (default 1234) or sign in as Manager/Owner.');
      },
    });
  }

  openReject(item: ApprovalRequest): void {
    this.closeDetails();
    this.rejectingItem.set(item);
    this.rejectReason = '';
  }

  confirmReject(): void {
    const target = this.rejectingItem();
    if (!target || !this.rejectReason.trim()) return;

    this.busyId.set(target.id);
    this.approvalService.reject(target.id, this.rejectReason.trim(), this.managerPin.trim() || undefined).subscribe({
      next: (res) => {
        this.busyId.set(null);
        this.rejectingItem.set(null);
        this.rejectReason = '';
        this.feedback.set(res.message);
        this.load();
      },
      error: (err) => {
        this.busyId.set(null);
        this.feedback.set(err?.error?.message || 'Rejection failed. Manager authorization required.');
      },
    });
  }

  formatShift(shift?: string | null): string {
    if (shift === 'morning') return 'Morning Shift';
    if (shift === 'afternoon') return 'Afternoon Shift';
    if (shift === 'full_day') return 'Full Day';
    return 'Scheduled Shift';
  }

  profitMargin(cost: number, selling: number): number {
    if (!selling || selling <= 0) return 0;
    return Number((((selling - cost) / selling) * 100).toFixed(1));
  }

  getSummaryEntries(item: ApprovalRequest): Array<{ label: string; value: string }> {
    const s = item.summary_json || {};
    const out: Array<{ label: string; value: string }> = [];
    for (const [key, val] of Object.entries(s)) {
      if (val === null || val === undefined || key === 'notes') continue;
      const label = key.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
      const value = typeof val === 'number' && /(price|sales|total|cash|variance|amount)/i.test(key)
        ? `$${val.toFixed(2)}`
        : String(val);
      out.push({ label, value });
    }
    return out;
  }
}
