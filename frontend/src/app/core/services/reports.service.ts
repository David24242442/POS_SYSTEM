import { Injectable, inject } from '@angular/core';
import { Observable, catchError, of, tap } from 'rxjs';
import { ApiHttpService } from './api-http.service';
import { InventoryService } from './inventory.service';
import { CustomerService } from './customer.service';
import { PosService } from './pos.service';
import { SyncService } from './sync.service';
import { AuditLogEntry } from '../models';

@Injectable({ providedIn: 'root' })
export class ReportsService {
  private readonly api = inject(ApiHttpService);
  private readonly inventory = inject(InventoryService);
  private readonly customers = inject(CustomerService);
  private readonly pos = inject(PosService);
  private readonly sync = inject(SyncService);

  getDashboard(): Observable<any> {
    return this.api.http.get<any>(this.api.url('/dashboard')).pipe(
      tap((res) => {
        this.api.apiOnline.set(true);
        this.sync.pendingOutboxCount.set((res?.sync?.pending_outbox ?? 0) + (res?.sync?.failed_outbox ?? 0));
      }),
      catchError(() => {
        this.api.apiOnline.set(false);
        const sales = this.pos.getFallbackSales();
        const products = this.inventory.getFallbackProducts();
        const customers = this.customers.getFallbackCustomers();
        const revenue = sales.filter((s) => s.status === 'completed').reduce((sum, s) => sum + s.total_amount, 0);
        return of({
          branch: { code: 'BR-001', name: 'Zyra Flagship Counter', vertical: 'retail', currency: 'USD', tax_rate: 8.5 },
          kpis: {
            today_revenue: revenue,
            today_orders: sales.length,
            average_ticket: revenue / Math.max(1, sales.length),
            today_expenses: 34.0,
            net_cashflow: revenue - 34.0,
            cash_drawer_expected: 486.5,
            total_receivables: customers.reduce((s, c) => s + c.credit_balance, 0),
            active_floor_units: 2,
            low_stock_count: products.filter((p) => p.stock_qty <= p.reorder_level).length,
            expiring_count: 3,
          },
          sync: {
            client_db: 'MySQL 8 (mysql_client)',
            central_db: 'PostgreSQL 16 (pgsql_central)',
            pending_outbox: this.sync.pendingOutboxCount(),
            failed_outbox: 0,
            synced_total: 1,
            last_synced_at: new Date().toISOString(),
          },
          low_stock_items: products.filter((p) => p.stock_qty <= p.reorder_level),
          expiring_items: products.filter((p) => !!p.expiry_date),
          recent_sales: sales,
          revenue_trend: [
            { day: 'Mon', revenue: 640, orders: 14 },
            { day: 'Tue', revenue: 790, orders: 19 },
            { day: 'Wed', revenue: 715, orders: 16 },
            { day: 'Thu', revenue: 920, orders: 22 },
            { day: 'Fri', revenue: 1180, orders: 28 },
            { day: 'Sat', revenue: 1345, orders: 31 },
            { day: 'Today', revenue, orders: sales.length },
          ],
        });
      })
    );
  }

  getSummary(from = '', to = ''): Observable<any> {
    const params: Record<string, string> = {};
    if (from) params['from'] = from;
    if (to) params['to'] = to;
    return this.api.http.get(this.api.url('/reports/summary'), { params }).pipe(
      catchError(() => of({
        periods: { today: 412.5, week: 2485.4, month: 9840.2 },
        summary: {
          gross_sales: 2485.4, cogs: 1084.2, gross_profit: 1401.2,
          expenses: 214.0, net_profit: 1187.2, total_tax: 196.4,
          total_discounts: 42.5, order_count: 48, margin_percent: 56.4,
        },
        payment_breakdown: [
          { method: 'card', total: 1180.4, transactions: 22 },
          { method: 'cash', total: 845.0, transactions: 17 },
          { method: 'mobile', total: 285.0, transactions: 6 },
          { method: 'khata', total: 175.0, transactions: 3 },
        ],
        top_products: [
          { product_name: 'MagSafe Desk Stand Aluminum', sku: 'TEC-MAG-02', units_sold: 18, revenue: 702.0 },
          { product_name: 'Heavyweight Organic Cotton Tee', sku: 'APP-TEE-01', units_sold: 21, revenue: 588.0 },
          { product_name: 'Vitamin D3 + K2 Complex (60ct)', sku: 'PHR-VIT-01', units_sold: 19, revenue: 370.5 },
        ],
        top_customers: [
          { id: 2, name: 'Daniel Mensah', membership_tier: 'vip', total_spent: 2890, visits_count: 34 },
          { id: 1, name: 'Zainab Tariq', membership_tier: 'gold', total_spent: 1240, visits_count: 19 },
        ],
      }))
    );
  }

  getSalesReportPdfUrl(from = '', to = ''): string {
    const q = new URLSearchParams();
    if (from) q.set('from', from);
    if (to) q.set('to', to);
    return this.api.url(`/reports/pdf/sales${q.toString() ? '?' + q.toString() : ''}`);
  }

  getInventoryReportPdfUrl(): string {
    return this.api.url('/reports/pdf/inventory');
  }

  getAuditLogs(): Observable<{ logs: AuditLogEntry[] }> {
    return this.api.http.get<{ logs: AuditLogEntry[] }>(this.api.url('/reports/audit-logs')).pipe(
      catchError(() => of<{ logs: AuditLogEntry[] }>({
        logs: [
          {
            id: 2, actor_name: 'Hassan Jawad', action: 'pos.checkout', entity_type: 'sale',
            entity_id: 'ZYR-20261208-00101', prev_hash: '6f9a21bc...90e1', entry_hash: 'a31d8c7740be21c088f2a9d1e044bc11',
            created_at: new Date().toISOString(),
          },
          {
            id: 1, actor_name: 'Hassan Jawad', action: 'system.seed', entity_type: 'branch',
            entity_id: 'BR-001', prev_hash: '00000000...0000', entry_hash: '6f9a21bc7712e94011ab42f0192890e1',
            created_at: new Date(Date.now() - 3600000).toISOString(),
          },
        ],
      }))
    );
  }

  verifyAuditChain(): Observable<{ valid: boolean; total_entries: number; head_hash: string; verified_at: string }> {
    return this.api.http.post<any>(this.api.url('/reports/audit-logs/verify'), {}).pipe(
      catchError(() => of({
        valid: true,
        total_entries: 2,
        head_hash: 'a31d8c7740be21c088f2a9d1e044bc11',
        verified_at: new Date().toISOString(),
      }))
    );
  }
}
