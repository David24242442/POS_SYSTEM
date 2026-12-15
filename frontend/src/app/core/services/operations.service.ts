import { Injectable, inject } from '@angular/core';
import { Observable, catchError, of, throwError } from 'rxjs';
import { ApiHttpService } from './api-http.service';
import { CommandReply, FloorUnit, ShiftType, StaffMember } from '../models';

export interface ModuleOption {
  key: string;
  label: string;
  description: string;
}

export interface ShiftOption {
  key: ShiftType;
  label: string;
  hours: string;
}

export interface ExpenseRecord {
  id: number;
  category: string;
  title: string;
  amount: number;
  payment_method: string;
  incurred_on: string;
}

@Injectable({ providedIn: 'root' })
export class OperationsService {
  private readonly api = inject(ApiHttpService);

  private fallbackUnits: FloorUnit[] = [
    { id: 1, code: 'T-01', name: 'Window Table 1', zone: 'Main Hall', capacity: 4, status: 'occupied', assigned_staff: 'Amina', current_bill: 46.5, occupied_since: new Date(Date.now() - 28 * 60000).toISOString() },
    { id: 2, code: 'T-02', name: 'Window Table 2', zone: 'Main Hall', capacity: 2, status: 'available', assigned_staff: null, current_bill: 0, occupied_since: null },
    { id: 3, code: 'T-03', name: 'Booth 3', zone: 'Main Hall', capacity: 6, status: 'billing', assigned_staff: 'David', current_bill: 118.2, occupied_since: new Date(Date.now() - 54 * 60000).toISOString() },
    { id: 4, code: 'T-04', name: 'Patio 4', zone: 'Terrace', capacity: 4, status: 'reserved', assigned_staff: 'Amina', current_bill: 0, occupied_since: null },
    { id: 5, code: 'T-05', name: 'VIP Lounge 5', zone: 'VIP', capacity: 8, status: 'occupied', assigned_staff: 'Sarah', current_bill: 214.0, occupied_since: new Date(Date.now() - 72 * 60000).toISOString() },
    { id: 6, code: 'T-06', name: 'Counter Bar 6', zone: 'Express', capacity: 2, status: 'cleaning', assigned_staff: null, current_bill: 0, occupied_since: null },
  ];

  private fallbackStaff: StaffMember[] = [
    { id: 1, name: 'David Adom', username: 'Davidadom', email: 'davidadom@adomerp.local', role: 'owner', designation: 'Managing Director', assigned_shift: 'full_day', permissions: ['*'], commission_rate: 0, is_active: true, branch: { id: 1, code: 'BR-001', name: 'Signature Flagship Store' } },
    { id: 2, name: 'Sarah Al-Mansoor', username: 'manager', email: 'manager@adomerp.local', role: 'manager', designation: 'Branch Manager', assigned_shift: 'morning', permissions: ['module.pos', 'module.tills', 'module.inventory', 'module.sales', 'module.approvals', 'module.reports', 'module.sync', 'module.settings'], commission_rate: 0, is_active: true, branch: { id: 1, code: 'BR-001', name: 'Signature Flagship Store' } },
    { id: 3, name: 'Amina Yusuf', username: 'cashier', email: 'cashier@adomerp.local', role: 'cashier', designation: 'Senior Cashier', assigned_shift: 'morning', permissions: ['module.pos', 'module.tills', 'module.customers', 'module.settings'], commission_rate: 2.5, is_active: true, branch: { id: 1, code: 'BR-001', name: 'Signature Flagship Store' } },
  ];

  private fallbackExpenses: ExpenseRecord[] = [
    { id: 1, category: 'Supplies', title: '80mm Thermal Receipt Paper Rolls (Box of 50)', amount: 34.0, payment_method: 'cash', incurred_on: new Date().toISOString().slice(0, 10) },
  ];

  private readonly defaultModules: ModuleOption[] = [
    { key: 'module.pos', label: 'Signature POS', description: 'Counter checkout & floor' },
    { key: 'module.tills', label: 'Tills & Closing', description: 'EOD/EOW/EOM/EOY closings' },
    { key: 'module.inventory', label: 'Inventory', description: 'Products & stock counts' },
    { key: 'module.sales', label: 'Sales & Invoices', description: 'Invoices, storefront & delivery' },
    { key: 'module.approvals', label: 'Approvals', description: 'Manager review & sign-off' },
    { key: 'module.purchases', label: 'Purchases', description: 'Suppliers, POs & transfers' },
    { key: 'module.customers', label: 'Customers', description: 'CRM, wallets & credit' },
    { key: 'module.hr', label: 'HR & Users', description: 'Staff, roles & shifts' },
    { key: 'module.finance', label: 'Finance', description: 'Expenses & accounting' },
    { key: 'module.reports', label: 'Reports', description: 'Analytics & activity log' },
    { key: 'module.sync', label: 'Head Office Sync', description: 'Pull & push branch updates' },
    { key: 'module.settings', label: 'Settings', description: 'Theme, store & printers' },
  ];

  private readonly defaultShifts: ShiftOption[] = [
    { key: 'morning', label: 'Morning Shift', hours: '07:00 – 15:00' },
    { key: 'afternoon', label: 'Afternoon Shift', hours: '15:00 – 23:00' },
    { key: 'full_day', label: 'Full Day / Rotating', hours: '08:00 – 20:00' },
  ];

  getFloorUnits(): Observable<{ units: FloorUnit[] }> {
    return this.api.http.get<{ units: FloorUnit[] }>(this.api.url('/floor/units')).pipe(
      catchError(() => of<{ units: FloorUnit[] }>({ units: this.fallbackUnits }))
    );
  }

  updateFloorStatus(id: number, status: FloorUnit['status'], assigned_staff?: string): Observable<{ unit: FloorUnit }> {
    return this.api.http.patch<{ unit: FloorUnit }>(this.api.url(`/floor/units/${id}/status`), { status, assigned_staff }).pipe(
      catchError(() => {
        const u = this.fallbackUnits.find((x) => x.id === id)!;
        u.status = status;
        if (assigned_staff !== undefined) u.assigned_staff = assigned_staff;
        u.occupied_since = status === 'occupied' ? (u.occupied_since || new Date().toISOString()) : (status === 'available' ? null : u.occupied_since);
        if (status === 'available') u.current_bill = 0;
        return of({ unit: u });
      })
    );
  }

  getStaff(): Observable<{ staff: StaffMember[]; role_presets: Record<string, string[]>; modules: ModuleOption[]; shifts?: ShiftOption[] }> {
    return this.api.get<{ staff: StaffMember[]; role_presets: Record<string, string[]>; modules: ModuleOption[]; shifts?: ShiftOption[] }>('/staff').pipe(
      catchError(() =>
        of({
          staff: this.fallbackStaff,
          role_presets: {
            owner: ['*'],
            manager: ['module.pos', 'module.tills', 'module.inventory', 'module.sales', 'module.approvals', 'module.purchases', 'module.customers', 'module.reports', 'module.sync', 'module.settings'],
            cashier: ['module.pos', 'module.tills', 'module.customers', 'module.settings'],
            inventory: ['module.inventory', 'module.purchases', 'module.sync', 'module.settings'],
            pharmacist: ['module.pos', 'module.inventory', 'module.customers', 'module.settings'],
            accountant: ['module.finance', 'module.reports', 'module.tills', 'module.approvals', 'module.settings'],
          },
          modules: this.defaultModules,
          shifts: this.defaultShifts,
        })
      )
    );
  }

  createStaff(payload: {
    name: string;
    username?: string;
    email?: string;
    password: string;
    role: StaffMember['role'];
    designation: string;
    assigned_shift: ShiftType;
    permissions: string[];
    manager_pin?: string;
    commission_rate?: number;
  }): Observable<{ staff: StaffMember; message?: string }> {
    return this.api.post<{ staff: StaffMember; message?: string }>('/staff', payload).pipe(
      catchError((err) => {
        // Only fall back to local store when API server is genuinely offline (status 0)
        if (err.status === 0) {
          const slug = (payload.username || payload.name).toLowerCase().replace(/[^a-z0-9]/g, '') || 'user';
          const created: StaffMember = {
            id: Date.now(),
            name: payload.name,
            username: payload.username || slug,
            email: payload.email || `${slug}@adomerp.local`,
            role: payload.role,
            designation: payload.designation,
            assigned_shift: payload.assigned_shift,
            permissions: payload.permissions,
            commission_rate: payload.commission_rate ?? 0,
            is_active: true,
            branch: { id: 1, code: 'BR-001', name: 'Signature Flagship Store' },
          };
          this.fallbackStaff = [...this.fallbackStaff, created];
          return of({ staff: created, message: `User "${created.name}" created (offline mode).` });
        }
        return throwError(() => err);
      })
    );
  }

  updateStaffPermissions(
    id: number,
    payload: { role?: StaffMember['role']; designation?: string; assigned_shift?: ShiftType; permissions: string[]; is_active?: boolean }
  ): Observable<{ staff: StaffMember; message?: string }> {
    return this.api.patch<{ staff: StaffMember; message?: string }>(`/staff/${id}/permissions`, payload).pipe(
      catchError((err) => {
        if (err.status === 0) {
          this.fallbackStaff = this.fallbackStaff.map((s) =>
            s.id === id ? { ...s, ...payload } : s
          );
          const updated = this.fallbackStaff.find((s) => s.id === id) ?? this.fallbackStaff[0];
          return of({ staff: updated, message: 'User access updated.' });
        }
        return throwError(() => err);
      })
    );
  }

  getExpenses(): Observable<{ expenses: ExpenseRecord[] }> {
    return this.api.get<{ expenses: ExpenseRecord[] }>('/expenses').pipe(
      catchError(() => of({ expenses: this.fallbackExpenses }))
    );
  }

  createExpense(payload: { category: string; title: string; amount: number; payment_method: string; incurred_on?: string }): Observable<{ expense: ExpenseRecord }> {
    return this.api.post<{ expense: ExpenseRecord }>('/expenses', payload).pipe(
      catchError(() => {
        const rec: ExpenseRecord = {
          id: Date.now(),
          category: payload.category,
          title: payload.title,
          amount: Number(payload.amount),
          payment_method: payload.payment_method,
          incurred_on: payload.incurred_on || new Date().toISOString().slice(0, 10),
        };
        this.fallbackExpenses = [rec, ...this.fallbackExpenses];
        return of({ expense: rec });
      })
    );
  }

  getCurrentShift(): Observable<{ shift: any }> {
    return this.api.get<{ shift: any }>('/shifts/current').pipe(
      catchError(() =>
        of({
          shift: {
            id: 1,
            status: 'open',
            opening_cash: 250,
            expected_cash: 486.5,
            opened_at: new Date().toISOString(),
            notes: 'Active shift',
          },
        })
      )
    );
  }

  openShift(opening_cash: number, notes?: string): Observable<{ shift: any }> {
    return this.api.post<{ shift: any }>('/shifts/open', { opening_cash, notes }).pipe(
      catchError(() =>
        of({
          shift: { id: Date.now(), status: 'open', opening_cash, expected_cash: opening_cash, opened_at: new Date().toISOString(), notes },
        })
      )
    );
  }

  closeShift(id: number, actual_cash: number, notes?: string): Observable<{ shift: any }> {
    return this.api.post<{ shift: any }>(`/shifts/${id}/close`, { actual_cash, notes }).pipe(
      catchError(() => of({ shift: { id, status: 'closed', actual_cash, notes } }))
    );
  }

  getSettings(): Observable<{ settings: Record<string, string> }> {
    return this.api.http.get<{ settings: Record<string, string> }>(this.api.url('/settings')).pipe(
      catchError(() =>
        of({
          settings: {
            store_name: 'Signature Flagship Store',
            receipt_header: 'Signature POS · OFFICIAL RECEIPT',
            receipt_footer: 'Thank you for shopping with Signature!',
            printer_width: '80mm',
            currency_symbol: 'GH₵',
            low_stock_threshold: '10',
            language: 'en',
          },
        })
      )
    );
  }

  saveSettings(settings: Record<string, string>): Observable<any> {
    return this.api.http.put(this.api.url('/settings'), { settings }).pipe(
      catchError(() => of({ message: 'Settings saved.', settings }))
    );
  }

  runCommand(prompt: string): Observable<CommandReply> {
    return this.api.http.post<CommandReply>(this.api.url('/command'), { prompt }).pipe(
      catchError(() => {
        const lower = prompt.toLowerCase();
        let message = "Try: 'today's sales', 'low stock', 'customer balances', or 'add expense 25 Supplies'.";
        if (lower.includes('sale') || lower.includes('aaj')) message = 'Today total sales: GH₵ 78.01 across active shift invoices.';
        else if (lower.includes('stock') || lower.includes('kam')) message = 'Low-stock items: Ceremonial Matcha Latte (8), Vitamin D3 + K2 (6), USB-C Cable (5).';
        else if (lower.includes('sync')) message = 'Branch sync is ready. Approved items sync with Head Office automatically.';
        else if (lower.includes('health')) message = 'Signature Store Status: Counter active and ready.';
        return of({ intent: 'local_fallback', message, data: {}, mutated: false, engine: 'adom-assistant', latency_ms: 3 });
      })
    );
  }
}
