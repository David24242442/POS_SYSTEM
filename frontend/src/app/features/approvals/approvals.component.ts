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
  readonly expandedInvoiceIds = signal<number[]>([]);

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
    this.expandedInvoiceIds.set([]);
    this.detailLoading.set(true);
    this.approvalService.getApprovalDetails(item.id, item).subscribe({
      next: (raw: any) => {
        const nested = raw?.details || {};
        const approval: ApprovalRequest = raw?.approval || item;
        const rawSub = raw?.submitter || nested?.submitter || {};
        const normalized: ApprovalDetailResponse = {
          approval,
          central_connected: raw?.central_connected ?? true,
          submitter: {
            id: rawSub.id ?? approval.submitted_by ?? null,
            name: rawSub.name || approval.submitted_by_name || 'Branch Staff',
            username: rawSub.username ?? null,
            email: rawSub.email ?? null,
            role: rawSub.role ?? null,
            designation: rawSub.designation || approval.submitted_by_designation || 'Staff Member',
            assigned_shift: rawSub.assigned_shift || rawSub.shift || approval.submitted_by_shift || 'morning',
            branch: rawSub.branch || approval.branch?.name || 'Main Branch',
          },
          product: raw?.product ?? nested?.product ?? null,
          central_product: raw?.central_product ?? null,
          stock_movements: raw?.stock_movements ?? nested?.stock_movements ?? [],
          closing: raw?.closing ?? nested?.closing ?? null,
          expected_closing: raw?.expected_closing ?? null,
          invoices: raw?.invoices ?? nested?.invoices ?? [],
        };

        this.detailData.set(normalized);
        if (normalized.invoices && normalized.invoices.length > 0) {
          this.expandedInvoiceIds.set([normalized.invoices[0].id]);
        }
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
    this.expandedInvoiceIds.set([]);
  }

  toggleInvoice(id: number): void {
    this.expandedInvoiceIds.update((list) =>
      list.includes(id) ? list.filter((x) => x !== id) : [...list, id]
    );
  }

  isInvoiceExpanded(id: number): boolean {
    return this.expandedInvoiceIds().includes(id);
  }

  toggleAllInvoices(): void {
    const allIds = (this.detailData()?.invoices || []).map((i) => i.id);
    if (this.expandedInvoiceIds().length === allIds.length) {
      this.expandedInvoiceIds.set([]);
    } else {
      this.expandedInvoiceIds.set(allIds);
    }
  }

  approve(item: ApprovalRequest, event?: Event): void {
    event?.stopPropagation();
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

  openReject(item: ApprovalRequest, event?: Event): void {
    event?.stopPropagation();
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

  absNum(val?: number | null): number {
    return Math.abs(Number(val || 0));
  }

  getRowAmount(item: ApprovalRequest): string {
    const s = (item.summary_json || {}) as Record<string, any>;
    if (item.entity_type === 'sales_closing') {
      const gross = Number(s['gross_sales'] ?? 0);
      return `GH₵ ${gross.toFixed(2)}`;
    }
    const selling = Number(s['selling_price'] ?? 0);
    const qty = Number(s['stock_qty'] ?? 0);
    if (selling > 0) {
      return `GH₵ ${selling.toFixed(2)}`;
    }
    return qty > 0 ? `${qty} units` : '—';
  }

  getRowMeta(item: ApprovalRequest): string {
    const s = (item.summary_json || {}) as Record<string, any>;
    if (item.entity_type === 'sales_closing') {
      const count = Number(s['invoice_count'] ?? 0);
      const variance = Number(s['cash_variance'] ?? 0);
      const varTxt = Math.abs(variance) < 0.01 ? 'Balanced' : `Var GH₵ ${variance.toFixed(2)}`;
      return `${count} invoice${count === 1 ? '' : 's'} · ${varTxt}`;
    }
    const qty = s['stock_qty'] !== undefined ? `Qty: ${s['stock_qty']}` : '';
    const cost = s['cost_price'] !== undefined ? `Cost GH₵ ${Number(s['cost_price']).toFixed(2)}` : '';
    return [qty, cost].filter(Boolean).join(' · ') || 'Inventory item';
  }
}
