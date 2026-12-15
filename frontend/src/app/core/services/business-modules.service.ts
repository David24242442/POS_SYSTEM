import { Injectable, inject } from '@angular/core';
import { Observable, catchError, of, throwError } from 'rxjs';
import { ApiHttpService } from './api-http.service';

export interface StocktakeEntry {
  id: number;
  stocktake_round_id: number;
  product_id?: number | null;
  sku: string;
  product_name: string;
  system_qty: number;
  counted_qty: number;
  variance_qty: number;
  zone: string;
  counted_by_name: string;
  notes?: string | null;
}

export interface StocktakeRound {
  id: number;
  round_code: string;
  zone: string;
  status: 'open' | 'pending_approval' | 'approved' | 'rejected';
  started_by_name: string;
  notes?: string | null;
  submitted_at?: string | null;
  created_at: string;
  entries: StocktakeEntry[];
}

export interface BulkImportRow {
  sku: string;
  name?: string;
  barcode?: string;
  category?: string;
  cost_price?: number;
  selling_price?: number;
  stock_qty?: number;
  reorder_level?: number;
  batch_number?: string;
  expiry_date?: string;
}

export interface PayrollRecord {
  id: number;
  user_id?: number | null;
  employee_name: string;
  designation?: string | null;
  pay_period: string;
  base_salary: number;
  bonus: number;
  overtime_hours: number;
  overtime_rate: number;
  overtime_pay: number;
  deductions: number;
  net_pay: number;
  status: 'draft' | 'paid';
  paid_at?: string | null;
  notes?: string | null;
}

export interface PettyCashEntry {
  id: number;
  requested_by_name: string;
  category: string;
  description: string;
  amount: number;
  entry_type: 'disbursement' | 'float_topup';
  status: 'pending' | 'approved' | 'rejected';
  approved_by_name?: string | null;
  incurred_on: string;
}

export interface SmsBroadcastCampaign {
  id: number;
  sent_by_name: string;
  audience: 'all' | 'vip' | 'gold' | 'credit_due';
  message: string;
  recipient_count: number;
  status: string;
  provider: string;
  created_at: string;
}

@Injectable({ providedIn: 'root' })
export class BusinessModulesService {
  private readonly api = inject(ApiHttpService);

  private fallbackRounds: StocktakeRound[] = [];
  private fallbackPayroll: PayrollRecord[] = [
    {
      id: 1,
      employee_name: 'Sarah Al-Mansoor',
      designation: 'Branch Manager',
      pay_period: new Date().toISOString().slice(0, 7),
      base_salary: 4500,
      bonus: 350,
      overtime_hours: 4,
      overtime_rate: 45,
      overtime_pay: 180,
      deductions: 120,
      net_pay: 4910,
      status: 'paid',
      paid_at: new Date().toISOString(),
    },
    {
      id: 2,
      employee_name: 'Amina Yusuf',
      designation: 'Senior Cashier',
      pay_period: new Date().toISOString().slice(0, 7),
      base_salary: 2600,
      bonus: 150,
      overtime_hours: 6,
      overtime_rate: 25,
      overtime_pay: 150,
      deductions: 50,
      net_pay: 2850,
      status: 'draft',
    },
  ];
  private fallbackPettyCash: PettyCashEntry[] = [
    {
      id: 1,
      requested_by_name: 'David Adom',
      category: 'Float Top-Up',
      description: 'Weekly branch petty cash float',
      amount: 1500,
      entry_type: 'float_topup',
      status: 'approved',
      approved_by_name: 'David Adom',
      incurred_on: new Date().toISOString().slice(0, 10),
    },
    {
      id: 2,
      requested_by_name: 'Amina Yusuf',
      category: 'Supplies',
      description: 'Thermal receipt paper & counter bags',
      amount: 145,
      entry_type: 'disbursement',
      status: 'approved',
      approved_by_name: 'Sarah Al-Mansoor',
      incurred_on: new Date().toISOString().slice(0, 10),
    },
  ];
  private fallbackSms: SmsBroadcastCampaign[] = [
    {
      id: 1,
      sent_by_name: 'David Adom',
      audience: 'vip',
      message: 'Hello {name}, enjoy 10% VIP weekend savings at Signature Flagship Store!',
      recipient_count: 18,
      status: 'sent',
      provider: 'Signature SMS Gateway',
      created_at: new Date().toISOString(),
    },
  ];

  // --- Stocktake & Bulk Import ---
  getStocktakeRounds(): Observable<{ rounds: StocktakeRound[] }> {
    return this.api.get<{ rounds: StocktakeRound[] }>('/stocktake/rounds').pipe(
      catchError(() => of({ rounds: this.fallbackRounds }))
    );
  }

  createStocktakeRound(zone: string, notes?: string): Observable<{ message: string; round: StocktakeRound }> {
    return this.api.post<{ message: string; round: StocktakeRound }>('/stocktake/rounds', { zone, notes }).pipe(
      catchError((err) => {
        if (err.status === 0) {
          const r: StocktakeRound = {
            id: Date.now(),
            round_code: `STK-${new Date().toISOString().slice(0, 10).replace(/-/g, '')}-01`,
            zone,
            status: 'open',
            started_by_name: 'Branch Staff',
            notes,
            created_at: new Date().toISOString(),
            entries: [],
          };
          this.fallbackRounds = [r, ...this.fallbackRounds];
          return of({ message: `Stocktake round ${r.round_code} opened.`, round: r });
        }
        return throwError(() => err);
      })
    );
  }

  addStocktakeEntry(
    roundId: number,
    payload: { code: string; counted_qty: number; zone?: string; notes?: string }
  ): Observable<{ message: string; entry: StocktakeEntry; round: StocktakeRound }> {
    return this.api.post<{ message: string; entry: StocktakeEntry; round: StocktakeRound }>(
      `/stocktake/rounds/${roundId}/entries`,
      payload
    );
  }

  submitStocktakeRound(roundId: number): Observable<{ message: string; round: StocktakeRound }> {
    return this.api.post<{ message: string; round: StocktakeRound }>(`/stocktake/rounds/${roundId}/submit`, {});
  }

  bulkImportProducts(
    mode: 'create_or_update' | 'stock_load',
    submit_for_approval: boolean,
    rows: BulkImportRow[]
  ): Observable<{ message: string; created: number; updated: number }> {
    return this.api.post<{ message: string; created: number; updated: number }>('/inventory/bulk-import', {
      mode,
      submit_for_approval,
      rows,
    });
  }

  // --- HR Payroll ---
  getPayroll(period?: string): Observable<{
    records: PayrollRecord[];
    summary: { total_payroll: number; paid_count: number; draft_count: number };
  }> {
    const q = period ? `?period=${encodeURIComponent(period)}` : '';
    return this.api
      .get<{ records: PayrollRecord[]; summary: { total_payroll: number; paid_count: number; draft_count: number } }>(
        `/payroll${q}`
      )
      .pipe(
        catchError(() =>
          of({
            records: this.fallbackPayroll,
            summary: {
              total_payroll: this.fallbackPayroll.reduce((s, r) => s + r.net_pay, 0),
              paid_count: this.fallbackPayroll.filter((r) => r.status === 'paid').length,
              draft_count: this.fallbackPayroll.filter((r) => r.status === 'draft').length,
            },
          })
        )
      );
  }

  createPayroll(payload: {
    user_id?: number;
    employee_name: string;
    designation?: string;
    pay_period: string;
    base_salary: number;
    bonus?: number;
    overtime_hours?: number;
    overtime_rate?: number;
    deductions?: number;
    notes?: string;
  }): Observable<{ message: string; record: PayrollRecord }> {
    return this.api.post<{ message: string; record: PayrollRecord }>('/payroll', payload).pipe(
      catchError((err) => {
        if (err.status === 0) {
          const otPay = Number(((payload.overtime_hours || 0) * (payload.overtime_rate || 0)).toFixed(2));
          const net = Math.max(0, Number((payload.base_salary + (payload.bonus || 0) + otPay - (payload.deductions || 0)).toFixed(2)));
          const rec: PayrollRecord = {
            id: Date.now(),
            employee_name: payload.employee_name,
            designation: payload.designation || 'Staff',
            pay_period: payload.pay_period,
            base_salary: payload.base_salary,
            bonus: payload.bonus || 0,
            overtime_hours: payload.overtime_hours || 0,
            overtime_rate: payload.overtime_rate || 0,
            overtime_pay: otPay,
            deductions: payload.deductions || 0,
            net_pay: net,
            status: 'draft',
            notes: payload.notes,
          };
          this.fallbackPayroll = [rec, ...this.fallbackPayroll];
          return of({ message: `Payslip created for ${rec.employee_name}.`, record: rec });
        }
        return throwError(() => err);
      })
    );
  }

  markPayrollPaid(id: number): Observable<{ message: string; record: PayrollRecord }> {
    return this.api.patch<{ message: string; record: PayrollRecord }>(`/payroll/${id}/pay`, {}).pipe(
      catchError((err) => {
        if (err.status === 0) {
          this.fallbackPayroll = this.fallbackPayroll.map((r) =>
            r.id === id ? { ...r, status: 'paid' as const, paid_at: new Date().toISOString() } : r
          );
          const found = this.fallbackPayroll.find((r) => r.id === id)!;
          return of({ message: 'Marked as paid.', record: found });
        }
        return throwError(() => err);
      })
    );
  }

  // --- Petty Cash ---
  getPettyCash(): Observable<{
    entries: PettyCashEntry[];
    categories: string[];
    summary: { float_balance: number; total_disbursed: number; pending_amount: number };
  }> {
    return this.api
      .get<{
        entries: PettyCashEntry[];
        categories: string[];
        summary: { float_balance: number; total_disbursed: number; pending_amount: number };
      }>('/petty-cash')
      .pipe(
        catchError(() =>
          of({
            entries: this.fallbackPettyCash,
            categories: ['Supplies', 'Transport & Delivery', 'Utilities', 'Packaging', 'Staff Refreshment', 'Maintenance', 'Float Top-Up', 'Miscellaneous'],
            summary: { float_balance: 1355, total_disbursed: 145, pending_amount: 0 },
          })
        )
      );
  }

  createPettyCash(payload: {
    category: string;
    description: string;
    amount: number;
    entry_type: 'disbursement' | 'float_topup';
    incurred_on?: string;
  }): Observable<{ message: string; entry: PettyCashEntry }> {
    return this.api.post<{ message: string; entry: PettyCashEntry }>('/petty-cash', payload);
  }

  updatePettyCashStatus(id: number, status: 'approved' | 'rejected'): Observable<{ message: string; entry: PettyCashEntry }> {
    return this.api.patch<{ message: string; entry: PettyCashEntry }>(`/petty-cash/${id}/status`, { status });
  }

  // --- SMS Broadcasts ---
  getSmsBroadcasts(): Observable<{
    campaigns: SmsBroadcastCampaign[];
    audience_counts: { all: number; vip: number; gold: number; credit_due: number };
  }> {
    return this.api
      .get<{
        campaigns: SmsBroadcastCampaign[];
        audience_counts: { all: number; vip: number; gold: number; credit_due: number };
      }>('/sms-broadcasts')
      .pipe(
        catchError(() =>
          of({
            campaigns: this.fallbackSms,
            audience_counts: { all: 42, vip: 12, gold: 18, credit_due: 6 },
          })
        )
      );
  }

  sendSmsBroadcast(audience: 'all' | 'vip' | 'gold' | 'credit_due', message: string): Observable<{ message: string; campaign: SmsBroadcastCampaign }> {
    return this.api.post<{ message: string; campaign: SmsBroadcastCampaign }>('/sms-broadcasts', { audience, message });
  }
}
