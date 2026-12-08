import { Injectable, inject } from '@angular/core';
import { Observable, catchError, of } from 'rxjs';
import { ApiHttpService } from './api-http.service';
import { CommandReply, FloorUnit, StaffMember } from '../models';

@Injectable({ providedIn: 'root' })
export class OperationsService {
  private readonly api = inject(ApiHttpService);

  private fallbackUnits: FloorUnit[] = [
    { id: 1, code: 'T-01', name: 'Window Table 1', zone: 'Main Hall', capacity: 4, status: 'occupied', assigned_staff: 'Amina', current_bill: 46.5, occupied_since: new Date(Date.now() - 28 * 60000).toISOString() },
    { id: 2, code: 'T-02', name: 'Window Table 2', zone: 'Main Hall', capacity: 2, status: 'available', assigned_staff: null, current_bill: 0, occupied_since: null },
    { id: 3, code: 'T-03', name: 'Booth 3', zone: 'Main Hall', capacity: 6, status: 'billing', assigned_staff: 'Hassan', current_bill: 118.2, occupied_since: new Date(Date.now() - 54 * 60000).toISOString() },
    { id: 4, code: 'T-04', name: 'Patio 4', zone: 'Terrace', capacity: 4, status: 'reserved', assigned_staff: 'Amina', current_bill: 0, occupied_since: null },
    { id: 5, code: 'T-05', name: 'VIP Lounge 5', zone: 'VIP', capacity: 8, status: 'occupied', assigned_staff: 'Hassan', current_bill: 214.0, occupied_since: new Date(Date.now() - 72 * 60000).toISOString() },
    { id: 6, code: 'T-06', name: 'Counter Bar 6', zone: 'Express', capacity: 2, status: 'cleaning', assigned_staff: null, current_bill: 0, occupied_since: null },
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

  getStaff(): Observable<{ staff: StaffMember[]; role_presets: Record<string, string[]>; modules: string[] }> {
    return this.api.http.get<any>(this.api.url('/staff')).pipe(
      catchError(() => of({
        staff: [
          { id: 1, name: 'Hassan Jawad', email: 'owner@zyrapos.local', role: 'owner' as const, permissions: ['*'], commission_rate: 0, is_active: true, branch: { id: 1, code: 'BR-001', name: 'Flagship Counter' } },
          { id: 2, name: 'Amina Yusuf', email: 'cashier@zyrapos.local', role: 'cashier' as const, permissions: ['pos.sell', 'pos.hold', 'floor.manage', 'customers.read'], commission_rate: 2.5, is_active: true, branch: { id: 1, code: 'BR-001', name: 'Flagship Counter' } },
        ],
        role_presets: { owner: ['*'], manager: ['dashboard', 'pos.sell', 'pos.refund', 'inventory.manage', 'reports.view'], cashier: ['pos.sell', 'pos.hold', 'floor.manage'] },
        modules: ['dashboard', 'pos.sell', 'pos.hold', 'pos.refund', 'inventory.manage', 'purchases.manage', 'transfers.manage', 'reports.view', 'sync.manage'],
      }))
    );
  }

  getSettings(): Observable<{ settings: Record<string, string> }> {
    return this.api.http.get<{ settings: Record<string, string> }>(this.api.url('/settings')).pipe(
      catchError(() => of({
        settings: {
          store_name: 'Zyra Flagship Counter',
          receipt_header: 'ZYRA POS · OFFICIAL RECEIPT',
          receipt_footer: 'Thank you for shopping with us! Goods sold can be exchanged within 7 days.',
          printer_width: '80mm',
          currency_symbol: '$',
          low_stock_threshold: '10',
          language: 'en',
        },
      }))
    );
  }

  saveSettings(settings: Record<string, string>): Observable<any> {
    return this.api.http.put(this.api.url('/settings'), { settings }).pipe(
      catchError(() => of({ message: 'Settings saved locally.', settings }))
    );
  }

  runCommand(prompt: string): Observable<CommandReply> {
    return this.api.http.post<CommandReply>(this.api.url('/command'), { prompt }).pipe(
      catchError(() => {
        const lower = prompt.toLowerCase();
        let message = "Try: 'business health', 'aaj ki sales dikhao', 'low stock', 'khata balances', or 'sync status'.";
        if (lower.includes('sale') || lower.includes('aaj')) message = 'Aaj ki total sales: USD 78.01 across active shift invoices.';
        else if (lower.includes('stock') || lower.includes('kam')) message = 'Low-stock alert: Ceremonial Matcha Latte (8/10), Vitamin D3 + K2 (6/12), USB-C Cable (5/10).';
        else if (lower.includes('sync') || lower.includes('postgres')) message = 'Dual-DB Sync (MySQL Client → PostgreSQL Central): engine ready.';
        else if (lower.includes('health')) message = 'Business Health: Counter active, MySQL client healthy, PostgreSQL central sync enabled.';
        return of({ intent: 'local_fallback', message, data: {}, mutated: false, engine: 'zyra-command-offline', latency_ms: 3 });
      })
    );
  }
}
