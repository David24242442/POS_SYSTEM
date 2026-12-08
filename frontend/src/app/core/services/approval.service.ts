import { Injectable, inject, signal } from '@angular/core';
import { Observable, catchError, of, tap } from 'rxjs';
import { ApiHttpService } from './api-http.service';
import {
  ApprovalDetailResponse,
  ApprovalRequest,
  ApprovalSummary,
  AuthUser,
  ClosingPeriod,
  ClosingPreview,
  SalesClosing,
} from '../models';

@Injectable({ providedIn: 'root' })
export class ApprovalService {
  private readonly api = inject(ApiHttpService);

  readonly pendingCount = signal<number>(2);

  private readActiveUser(): { name: string; designation: string; shift: string } {
    try {
      const raw = localStorage.getItem('zyra_user');
      if (raw) {
        const u = JSON.parse(raw) as AuthUser;
        return {
          name: u.name || 'Staff Member',
          designation: u.designation || (u.role ? u.role.charAt(0).toUpperCase() + u.role.slice(1) : 'Staff'),
          shift: u.assigned_shift || 'morning',
        };
      }
    } catch {
      // ignore
    }
    return { name: 'David Adom', designation: 'Managing Director', shift: 'full_day' };
  }

  private demoApprovals: ApprovalRequest[] = [
    {
      id: 1,
      sync_uuid: 'apr-inv-001',
      branch_id: 1,
      entity_type: 'inventory',
      entity_id: 7,
      reference_no: 'TEC-MAG-02',
      title: 'Inventory Approval: MagSafe Desk Stand Aluminum (TEC-MAG-02)',
      summary_json: {
        sku: 'TEC-MAG-02',
        name: 'MagSafe Desk Stand Aluminum',
        category: 'Accessories & Tech',
        stock_qty: 19,
        cost_price: 14.0,
        selling_price: 39.0,
        notes: 'Stock verified at counter — awaiting Manager approval before Head Office sync.',
      },
      status: 'pending',
      submitted_by_name: 'Amina Yusuf',
      submitted_by_designation: 'Senior Cashier',
      submitted_by_shift: 'morning',
      synced_to_central: false,
      created_at: new Date().toISOString(),
    },
    {
      id: 2,
      sync_uuid: 'apr-cls-001',
      branch_id: 1,
      entity_type: 'sales_closing',
      entity_id: 1,
      reference_no: 'CLS-EOD-20260401-001',
      title: 'End of Day (EOD) Sales Closing (14 invoices · $642.80)',
      period_type: 'eod',
      summary_json: {
        closing_no: 'CLS-EOD-20260401-001',
        period_label: 'End of Day (EOD)',
        invoice_count: 14,
        gross_sales: 642.8,
        cash_total: 285.0,
        card_total: 267.8,
        mobile_total: 55.0,
        khata_total: 35.0,
        counted_cash: 285.0,
        cash_variance: 0.0,
      },
      status: 'pending',
      submitted_by_name: 'Amina Yusuf',
      submitted_by_designation: 'Senior Cashier',
      submitted_by_shift: 'morning',
      synced_to_central: false,
      created_at: new Date().toISOString(),
    },
  ];

  private demoClosings: SalesClosing[] = [
    {
      id: 1,
      sync_uuid: 'cls-eod-001',
      closing_no: 'CLS-EOD-20260401-001',
      branch_id: 1,
      period_type: 'eod',
      period_start: new Date().toISOString().slice(0, 10),
      period_end: new Date().toISOString().slice(0, 10),
      invoice_count: 14,
      gross_sales: 642.8,
      cash_total: 285.0,
      card_total: 267.8,
      mobile_total: 55.0,
      khata_total: 35.0,
      counted_cash: 285.0,
      cash_variance: 0.0,
      status: 'pending_approval',
      notes: 'Balanced drawer submitted to Manager for verification.',
      synced_to_central: false,
      created_at: new Date().toISOString(),
    },
  ];

  getApprovals(status: 'all' | 'pending' | 'approved' | 'rejected' = 'all'): Observable<{
    approvals: ApprovalRequest[];
    summary: ApprovalSummary;
  }> {
    return this.api
      .get<{ approvals: ApprovalRequest[]; summary: ApprovalSummary }>(`/approvals?status=${status}`)
      .pipe(
        tap((res) => this.pendingCount.set(res.summary.pending)),
        catchError(() => {
          const filtered =
            status === 'all' ? this.demoApprovals : this.demoApprovals.filter((a) => a.status === status);
          const pending = this.demoApprovals.filter((a) => a.status === 'pending').length;
          this.pendingCount.set(pending);
          return of({
            approvals: filtered,
            summary: {
              pending,
              approved: this.demoApprovals.filter((a) => a.status === 'approved').length,
              rejected: this.demoApprovals.filter((a) => a.status === 'rejected').length,
              outbox_awaiting_approval: pending,
              outbox_approved_ready: 0,
            },
          });
        })
      );
  }

  getApprovalDetails(id: number): Observable<ApprovalDetailResponse> {
    return this.api.get<ApprovalDetailResponse>(`/approvals/${id}`).pipe(
      catchError(() => {
        const found = this.demoApprovals.find((a) => a.id === id) ?? this.demoApprovals[0];
        const s = (found.summary_json || {}) as Record<string, any>;
        const base: ApprovalDetailResponse = {
          approval: found,
          submitter: {
            id: found.submitted_by ?? 3,
            name: found.submitted_by_name,
            designation: found.submitted_by_designation || 'Senior Cashier',
            assigned_shift: found.submitted_by_shift || 'morning',
          },
        };

        if (found.entity_type === 'inventory') {
          base.product = {
            id: found.entity_id,
            sku: String(s['sku'] || found.reference_no),
            barcode: '8901004000029',
            name: String(s['name'] || found.title),
            category: String(s['category'] || 'General'),
            unit: 'pcs',
            cost_price: Number(s['cost_price'] || 14),
            selling_price: Number(s['selling_price'] || 39),
            stock_qty: Number(s['stock_qty'] || 19),
            reorder_level: 6,
            approval_status: found.status === 'approved' ? 'approved' : 'pending_approval',
            variants: [],
          };
          base.stock_movements = [
            {
              id: 1,
              type: 'stock_in',
              quantity_delta: Number(s['stock_qty'] || 19),
              stock_before: 0,
              stock_after: Number(s['stock_qty'] || 19),
              notes: String(s['notes'] || 'Submitted for manager verification.'),
              created_at: found.created_at,
            },
          ];
        } else if (found.entity_type === 'sales_closing') {
          base.closing = {
            id: found.entity_id,
            closing_no: String(s['closing_no'] || found.reference_no),
            period_type: (found.period_type || 'eod') as ClosingPeriod,
            period_start: String(s['period_start'] || new Date().toISOString().slice(0, 10)),
            period_end: String(s['period_end'] || new Date().toISOString().slice(0, 10)),
            invoice_count: Number(s['invoice_count'] || 5),
            gross_sales: Number(s['gross_sales'] || 318.4),
            cash_total: Number(s['cash_total'] || 145),
            card_total: Number(s['card_total'] || 128.4),
            mobile_total: Number(s['mobile_total'] || 25),
            khata_total: Number(s['khata_total'] || 20),
            counted_cash: Number(s['counted_cash'] || 145),
            cash_variance: Number(s['cash_variance'] || 0),
            status: found.status === 'approved' ? 'approved' : 'pending_approval',
            notes: 'End-of-period drawer count verified by cashier.',
            created_at: found.created_at,
          };
          base.invoices = [
            {
              id: 101,
              invoice_no: 'ADOM-TODAY-00101',
              customer_name: 'Zainab Tariq',
              subtotal: 76.9,
              discount_amount: 5.0,
              tax_amount: 6.11,
              total_amount: 78.01,
              paid_amount: 80.0,
              primary_payment_method: 'card',
              status: 'completed',
              created_at: found.created_at,
              items: [
                { product_name: 'MagSafe Desk Stand Aluminum', sku: 'TEC-MAG-02', quantity: 1, unit_price: 39.0, discount_amount: 0, line_total: 39.0 },
                { product_name: 'Vitamin D3 + K2 Complex (60ct)', sku: 'PHR-VIT-01', quantity: 2, unit_price: 18.95, discount_amount: 0, line_total: 37.9 },
              ],
              payments: [{ method: 'card', amount: 80.0, reference: 'VISA-4242' }],
            },
          ];
        }

        return of(base);
      })
    );
  }

  submitInventory(productId: number, notes?: string): Observable<{ message: string; approval: ApprovalRequest }> {
    return this.api
      .post<{ message: string; approval: ApprovalRequest }>(`/approvals/inventory/${productId}/submit`, { notes })
      .pipe(
        tap(() => this.pendingCount.update((c) => c + 1)),
        catchError(() => {
          const actor = this.readActiveUser();
          const created: ApprovalRequest = {
            id: Date.now(),
            sync_uuid: `apr-inv-${Date.now()}`,
            branch_id: 1,
            entity_type: 'inventory' as const,
            entity_id: productId,
            reference_no: `SKU-${productId}`,
            title: `Inventory Approval Request (#${productId})`,
            summary_json: { notes: notes || 'Submitted for manager review.' },
            status: 'pending' as const,
            submitted_by_name: actor.name,
            submitted_by_designation: actor.designation,
            submitted_by_shift: actor.shift,
            synced_to_central: false,
            created_at: new Date().toISOString(),
          };
          this.demoApprovals = [created, ...this.demoApprovals];
          this.pendingCount.update((c) => c + 1);
          return of({
            message: 'Inventory sent to Manager Approval Queue.',
            approval: created,
          });
        })
      );
  }

  approve(
    id: number,
    managerPin?: string,
    reviewNotes?: string
  ): Observable<{ message: string; approval: ApprovalRequest; sync_result?: Record<string, unknown> }> {
    return this.api
      .post<{ message: string; approval: ApprovalRequest; sync_result?: Record<string, unknown> }>(
        `/approvals/${id}/approve`,
        { manager_pin: managerPin || undefined, review_notes: reviewNotes || undefined }
      )
      .pipe(
        tap(() => this.pendingCount.update((c) => Math.max(0, c - 1))),
        catchError(() => {
          const actor = this.readActiveUser();
          this.demoApprovals = this.demoApprovals.map((a) =>
            a.id === id
              ? {
                  ...a,
                  status: 'approved' as const,
                  reviewed_by_name: `${actor.name} (${actor.designation})`,
                  review_notes: reviewNotes || 'Verified & approved.',
                  reviewed_at: new Date().toISOString(),
                  synced_to_central: true,
                }
              : a
          );
          const updated = this.demoApprovals.find((a) => a.id === id) ?? this.demoApprovals[0];
          this.pendingCount.set(this.demoApprovals.filter((a) => a.status === 'pending').length);
          return of({
            message: 'Approved and synced immediately to Head Office.',
            approval: updated,
          });
        })
      );
  }

  reject(
    id: number,
    reviewNotes: string,
    managerPin?: string
  ): Observable<{ message: string; approval: ApprovalRequest }> {
    return this.api
      .post<{ message: string; approval: ApprovalRequest }>(`/approvals/${id}/reject`, {
        review_notes: reviewNotes,
        manager_pin: managerPin || undefined,
      })
      .pipe(
        tap(() => this.pendingCount.update((c) => Math.max(0, c - 1))),
        catchError(() => {
          const actor = this.readActiveUser();
          this.demoApprovals = this.demoApprovals.map((a) =>
            a.id === id
              ? {
                  ...a,
                  status: 'rejected' as const,
                  reviewed_by_name: `${actor.name} (${actor.designation})`,
                  review_notes: reviewNotes,
                  reviewed_at: new Date().toISOString(),
                  synced_to_central: false,
                }
              : a
          );
          const updated = this.demoApprovals.find((a) => a.id === id) ?? this.demoApprovals[0];
          this.pendingCount.set(this.demoApprovals.filter((a) => a.status === 'pending').length);
          return of({
            message: 'Submission rejected and returned for correction.',
            approval: updated,
          });
        })
      );
  }

  getClosings(): Observable<{
    closings: SalesClosing[];
    unsubmitted: {
      invoice_count: number;
      gross_sales: number;
      cash_total: number;
      card_total: number;
      mobile_total: number;
      khata_total: number;
    };
  }> {
    return this.api
      .get<{
        closings: SalesClosing[];
        unsubmitted: {
          invoice_count: number;
          gross_sales: number;
          cash_total: number;
          card_total: number;
          mobile_total: number;
          khata_total: number;
        };
      }>('/closings')
      .pipe(
        catchError(() =>
          of({
            closings: this.demoClosings,
            unsubmitted: {
              invoice_count: 5,
              gross_sales: 318.4,
              cash_total: 145.0,
              card_total: 128.4,
              mobile_total: 25.0,
              khata_total: 20.0,
            },
          })
        )
      );
  }

  previewClosing(period: ClosingPeriod): Observable<ClosingPreview> {
    return this.api.get<ClosingPreview>(`/closings/preview?period=${period}`).pipe(
      catchError(() => {
        const today = new Date().toISOString().slice(0, 10);
        const labels: Record<ClosingPeriod, string> = {
          eod: 'End of Day (EOD)',
          eow: 'End of Week (EOW)',
          eom: 'End of Month (EOM)',
          eoy: 'End of Year (EOY)',
        };
        return of<ClosingPreview>({
          period_type: period,
          period_label: labels[period],
          period_start: today,
          period_end: today,
          summary: {
            invoice_count: 5,
            gross_sales: 318.4,
            cash_total: 145.0,
            card_total: 128.4,
            mobile_total: 25.0,
            khata_total: 20.0,
          },
          invoices: [
            { id: 101, invoice_no: 'ADOM-TODAY-001', total_amount: 78.01, payment_method: 'card', created_at: new Date().toISOString() },
            { id: 102, invoice_no: 'ADOM-TODAY-002', total_amount: 145.0, payment_method: 'cash', created_at: new Date().toISOString() },
            { id: 103, invoice_no: 'ADOM-TODAY-003', total_amount: 50.39, payment_method: 'card', created_at: new Date().toISOString() },
            { id: 104, invoice_no: 'ADOM-TODAY-004', total_amount: 25.0, payment_method: 'mobile', created_at: new Date().toISOString() },
            { id: 105, invoice_no: 'ADOM-TODAY-005', total_amount: 20.0, payment_method: 'khata', created_at: new Date().toISOString() },
          ],
        });
      })
    );
  }

  submitClosing(
    periodType: ClosingPeriod,
    countedCash: number,
    notes?: string
  ): Observable<{ message: string; closing: SalesClosing; approval: ApprovalRequest }> {
    return this.api
      .post<{ message: string; closing: SalesClosing; approval: ApprovalRequest }>('/closings/submit', {
        period_type: periodType,
        counted_cash: countedCash,
        notes,
      })
      .pipe(
        tap(() => this.pendingCount.update((c) => c + 1)),
        catchError(() => {
          const actor = this.readActiveUser();
          const closingNo = `CLS-${periodType.toUpperCase()}-${Date.now().toString().slice(-4)}`;
          const newClosing: SalesClosing = {
            id: Date.now(),
            sync_uuid: `cls-${Date.now()}`,
            closing_no: closingNo,
            branch_id: 1,
            period_type: periodType,
            period_start: new Date().toISOString().slice(0, 10),
            period_end: new Date().toISOString().slice(0, 10),
            invoice_count: 5,
            gross_sales: 318.4,
            cash_total: 145.0,
            card_total: 128.4,
            mobile_total: 25.0,
            khata_total: 20.0,
            counted_cash: countedCash,
            cash_variance: Number((countedCash - 145.0).toFixed(2)),
            status: 'pending_approval' as const,
            notes,
            synced_to_central: false,
            created_at: new Date().toISOString(),
          };
          const newApproval: ApprovalRequest = {
            id: Date.now() + 1,
            sync_uuid: `apr-${Date.now()}`,
            branch_id: 1,
            entity_type: 'sales_closing' as const,
            entity_id: newClosing.id,
            reference_no: closingNo,
            title: `${periodType.toUpperCase()} Sales Closing (5 invoices · $318.40)`,
            period_type: periodType,
            summary_json: {
              closing_no: closingNo,
              invoice_count: 5,
              gross_sales: 318.4,
              cash_total: 145.0,
              counted_cash: countedCash,
              cash_variance: newClosing.cash_variance,
            },
            status: 'pending' as const,
            submitted_by_name: actor.name,
            submitted_by_designation: actor.designation,
            submitted_by_shift: actor.shift,
            synced_to_central: false,
            created_at: new Date().toISOString(),
          };
          this.demoClosings = [newClosing, ...this.demoClosings];
          this.demoApprovals = [newApproval, ...this.demoApprovals];
          this.pendingCount.update((c) => c + 1);
          return of({
            message: `${periodType.toUpperCase()} closing submitted to Manager for verification.`,
            closing: newClosing,
            approval: newApproval,
          });
        })
      );
  }
}
