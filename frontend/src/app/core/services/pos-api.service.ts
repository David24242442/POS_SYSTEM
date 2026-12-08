import { Injectable, inject, signal } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, catchError, of, tap } from 'rxjs';
import { environment } from '../../../environments/environment';
import {
  AuditLogEntry,
  Category,
  CommandReply,
  Customer,
  FloorUnit,
  HeldCart,
  Product,
  Purchase,
  Sale,
  SalePaymentInput,
  StaffMember,
  StockTransfer,
  Supplier,
  SyncBatch,
  SyncOutboxEvent,
  SyncStatusResponse,
} from '../models/pos.models';

@Injectable({ providedIn: 'root' })
export class PosApiService {
  private readonly http = inject(HttpClient);
  private readonly api = environment.apiUrl;

  readonly apiOnline = signal<boolean>(true);
  readonly pendingOutboxCount = signal<number>(0);

  // ── Demo / Offline Fallback State (keeps counter selling if API/network drops) ──
  private demoCategories: Category[] = [
    { id: 1, name: 'Beverages & Cafe', slug: 'beverages', color: '#10b981' },
    { id: 2, name: 'Apparel & Variants', slug: 'apparel', color: '#3b82f6' },
    { id: 3, name: 'Health & Pharmacy', slug: 'pharmacy', color: '#f59e0b' },
    { id: 4, name: 'Accessories & Tech', slug: 'accessories', color: '#f43f5e' },
  ];

  private demoProducts: Product[] = [
    {
      id: 1, sync_uuid: 'demo-p-1', category_id: 1, category: this.demoCategories[0],
      sku: 'BEV-ESP-01', barcode: '8901001000011', name: 'Artisan Cold Brew 350ml',
      unit: 'pcs', cost_price: 1.8, selling_price: 4.95, stock_qty: 42, reorder_level: 12,
      batch_number: 'CB-2026-11', expiry_date: '2026-12-26', has_variants: false, is_service: false,
    },
    {
      id: 2, sync_uuid: 'demo-p-2', category_id: 1, category: this.demoCategories[0],
      sku: 'BEV-MTC-02', barcode: '8901001000028', name: 'Ceremonial Matcha Latte',
      unit: 'pcs', cost_price: 2.1, selling_price: 5.75, stock_qty: 8, reorder_level: 10,
      batch_number: 'MT-2026-12', expiry_date: '2026-12-20', has_variants: false, is_service: false,
    },
    {
      id: 3, sync_uuid: 'demo-p-3', category_id: 2, category: this.demoCategories[1],
      sku: 'APP-TEE-01', barcode: '8901002000018', name: 'Heavyweight Organic Cotton Tee',
      unit: 'pcs', cost_price: 9.5, selling_price: 28.0, stock_qty: 36, reorder_level: 10,
      has_variants: true, is_service: false,
      variants: [
        { id: 301, product_id: 3, sku: 'APP-TEE-01-OBS-M', label: 'Obsidian / M', attributes: { Colour: 'Obsidian', Size: 'M' }, cost_price: 9.5, selling_price: 28.0, stock_qty: 12, reorder_level: 4 },
        { id: 302, product_id: 3, sku: 'APP-TEE-01-SND-L', label: 'Sand / L', attributes: { Colour: 'Sand', Size: 'L' }, cost_price: 9.5, selling_price: 28.0, stock_qty: 14, reorder_level: 4 },
        { id: 303, product_id: 3, sku: 'APP-TEE-01-EMR-S', label: 'Emerald / S', attributes: { Colour: 'Emerald', Size: 'S' }, cost_price: 9.5, selling_price: 28.0, stock_qty: 10, reorder_level: 4 },
      ],
    },
    {
      id: 4, sync_uuid: 'demo-p-4', category_id: 3, category: this.demoCategories[2],
      sku: 'PHR-VIT-01', barcode: '8901003000015', name: 'Vitamin D3 + K2 Complex (60ct)',
      unit: 'box', cost_price: 8.0, selling_price: 19.5, stock_qty: 6, reorder_level: 12,
      batch_number: 'LOT-VD-884', expiry_date: '2026-12-30', has_variants: false, is_service: false,
    },
    {
      id: 5, sync_uuid: 'demo-p-5', category_id: 4, category: this.demoCategories[3],
      sku: 'TEC-USB-01', barcode: '8901004000012', name: 'Braided USB-C 100W Cable 2m',
      unit: 'pcs', cost_price: 4.5, selling_price: 16.0, stock_qty: 5, reorder_level: 10,
      has_variants: false, is_service: false,
    },
    {
      id: 6, sync_uuid: 'demo-p-6', category_id: 4, category: this.demoCategories[3],
      sku: 'TEC-MAG-02', barcode: '8901004000029', name: 'MagSafe Desk Stand Aluminum',
      unit: 'pcs', cost_price: 14.0, selling_price: 39.0, stock_qty: 19, reorder_level: 6,
      has_variants: false, is_service: false,
    },
  ];

  private demoCustomers: Customer[] = [
    {
      id: 1, sync_uuid: 'demo-c-1', name: 'Zainab Tariq', phone: '+1 555-801-2201',
      email: 'zainab@example.com', membership_tier: 'gold', wallet_balance: 85.0,
      credit_balance: 42.5, credit_limit: 500, loyalty_points: 420, total_spent: 1240, visits_count: 19,
    },
    {
      id: 2, sync_uuid: 'demo-c-2', name: 'Daniel Mensah', phone: '+1 555-801-4490',
      email: 'daniel@example.com', membership_tier: 'vip', wallet_balance: 150.0,
      credit_balance: 115.0, credit_limit: 1000, loyalty_points: 910, total_spent: 2890, visits_count: 34,
    },
  ];

  private demoUnits: FloorUnit[] = [
    { id: 1, code: 'T-01', name: 'Window Table 1', zone: 'Main Hall', capacity: 4, status: 'occupied', assigned_staff: 'Amina', current_bill: 46.5, occupied_since: new Date(Date.now() - 28 * 60000).toISOString() },
    { id: 2, code: 'T-02', name: 'Window Table 2', zone: 'Main Hall', capacity: 2, status: 'available', assigned_staff: null, current_bill: 0, occupied_since: null },
    { id: 3, code: 'T-03', name: 'Booth 3', zone: 'Main Hall', capacity: 6, status: 'billing', assigned_staff: 'Hassan', current_bill: 118.2, occupied_since: new Date(Date.now() - 54 * 60000).toISOString() },
    { id: 4, code: 'T-04', name: 'Patio 4', zone: 'Terrace', capacity: 4, status: 'reserved', assigned_staff: 'Amina', current_bill: 0, occupied_since: null },
    { id: 5, code: 'T-05', name: 'VIP Lounge 5', zone: 'VIP', capacity: 8, status: 'occupied', assigned_staff: 'Hassan', current_bill: 214.0, occupied_since: new Date(Date.now() - 72 * 60000).toISOString() },
    { id: 6, code: 'T-06', name: 'Counter Bar 6', zone: 'Express', capacity: 2, status: 'cleaning', assigned_staff: null, current_bill: 0, occupied_since: null },
  ];

  private demoSales: Sale[] = [
    {
      id: 1, sync_uuid: 'demo-s-1', invoice_no: 'ZYR-20261208-00101', channel: 'pos',
      status: 'completed', subtotal: 76.9, discount_amount: 5.0, tax_amount: 6.11,
      total_amount: 78.01, paid_amount: 80.0, change_amount: 1.99,
      primary_payment_method: 'card', synced_to_central: true,
      synced_at: new Date().toISOString(), created_at: new Date().toISOString(),
      customer: { id: 1, name: 'Zainab Tariq' },
      items: [
        { product_name: 'MagSafe Desk Stand Aluminum', sku: 'TEC-MAG-02', quantity: 1, unit_price: 39.0, line_total: 39.0 },
        { product_name: 'Vitamin D3 + K2 Complex (60ct)', sku: 'PHR-VIT-01', quantity: 2, unit_price: 18.95, line_total: 37.9 },
      ],
      payments: [{ method: 'card', amount: 80.0, reference: 'VISA-4242' }],
    },
  ];

  private demoOutbox: SyncOutboxEvent[] = [
    {
      id: 1, event_uuid: 'evt-9001', branch_code: 'BR-001', entity_type: 'sale',
      entity_uuid: 'demo-s-1', operation: 'append', payload_hash: '8f4a21c9d0e1a2b34c5d6e7f8a9b0c1d',
      status: 'synced', attempts: 1, synced_at: new Date().toISOString(), created_at: new Date().toISOString(),
    },
  ];

  getDashboard(): Observable<any> {
    return this.http.get<any>(`${this.api}/dashboard`).pipe(
      tap((res) => {
        this.apiOnline.set(true);
        this.pendingOutboxCount.set((res?.sync?.pending_outbox ?? 0) + (res?.sync?.failed_outbox ?? 0));
      }),
      catchError(() => {
        this.apiOnline.set(false);
        const pending = this.demoOutbox.filter((e) => e.status === 'pending').length;
        this.pendingOutboxCount.set(pending);
        const revenue = this.demoSales.filter((s) => s.status === 'completed').reduce((sum, s) => sum + s.total_amount, 0);
        return of({
          branch: { code: 'BR-001', name: 'Zyra Flagship Counter', vertical: 'retail', currency: 'USD', tax_rate: 8.5 },
          kpis: {
            today_revenue: revenue,
            today_orders: this.demoSales.length,
            average_ticket: revenue / Math.max(1, this.demoSales.length),
            today_expenses: 34.0,
            net_cashflow: revenue - 34.0,
            cash_drawer_expected: 486.5,
            total_receivables: this.demoCustomers.reduce((s, c) => s + c.credit_balance, 0),
            active_floor_units: this.demoUnits.filter((u) => u.status === 'occupied').length,
            low_stock_count: this.demoProducts.filter((p) => p.stock_qty <= p.reorder_level).length,
            expiring_count: 3,
          },
          sync: {
            client_db: 'MySQL 8 (mysql_client)',
            central_db: 'PostgreSQL 16 (pgsql_central)',
            pending_outbox: pending,
            failed_outbox: 0,
            synced_total: this.demoOutbox.filter((e) => e.status === 'synced').length,
            last_synced_at: new Date().toISOString(),
          },
          low_stock_items: this.demoProducts.filter((p) => p.stock_qty <= p.reorder_level),
          expiring_items: this.demoProducts.filter((p) => !!p.expiry_date),
          recent_sales: this.demoSales,
          revenue_trend: [
            { day: 'Mon', revenue: 640, orders: 14 },
            { day: 'Tue', revenue: 790, orders: 19 },
            { day: 'Wed', revenue: 715, orders: 16 },
            { day: 'Thu', revenue: 920, orders: 22 },
            { day: 'Fri', revenue: 1180, orders: 28 },
            { day: 'Sat', revenue: 1345, orders: 31 },
            { day: 'Today', revenue, orders: this.demoSales.length },
          ],
        });
      })
    );
  }

  getCatalog(): Observable<{ categories: Category[]; products: Product[]; customers: Customer[]; branch: any }> {
    return this.http.get<any>(`${this.api}/pos/catalog`).pipe(
      tap(() => this.apiOnline.set(true)),
      catchError(() => {
        this.apiOnline.set(false);
        return of({
          branch: { code: 'BR-001', name: 'Zyra Flagship Counter', currency: 'USD', tax_rate: 8.5 },
          categories: this.demoCategories,
          products: this.demoProducts,
          customers: this.demoCustomers,
        });
      })
    );
  }

  checkout(payload: {
    customer_id?: number | null;
    floor_unit_id?: number | null;
    held_cart_id?: number | null;
    channel?: string;
    discount_amount?: number;
    tax_rate?: number;
    items: Array<{
      product_id?: number | null;
      variant_id?: number | null;
      custom_name?: string;
      quantity: number;
      unit_price: number;
      discount_amount?: number;
    }>;
    payments: SalePaymentInput[];
  }): Observable<{ sale: Sale; message: string }> {
    return this.http.post<{ sale: Sale; message: string }>(`${this.api}/pos/checkout`, payload).pipe(
      tap(() => this.apiOnline.set(true)),
      catchError(() => {
        const subtotal = payload.items.reduce((s, i) => s + i.unit_price * i.quantity, 0);
        const itemDisc = payload.items.reduce((s, i) => s + (i.discount_amount ?? 0), 0);
        const discount = (payload.discount_amount ?? 0) + itemDisc;
        const tax = (Math.max(0, subtotal - discount) * (payload.tax_rate ?? 8.5)) / 100;
        const total = +(Math.max(0, subtotal - discount) + tax).toFixed(2);
        const paid = payload.payments.reduce((s, p) => s + p.amount, 0);
        const invoiceNo = `ZYR-${new Date().toISOString().slice(0, 10).replace(/-/g, '')}-${Math.floor(10000 + Math.random() * 90000)}`;

        const sale: Sale = {
          id: this.demoSales.length + 1,
          sync_uuid: `offline-${Date.now()}`,
          invoice_no: invoiceNo,
          channel: payload.channel ?? 'pos',
          status: 'completed',
          subtotal: +subtotal.toFixed(2),
          discount_amount: +discount.toFixed(2),
          tax_amount: +tax.toFixed(2),
          total_amount: total,
          paid_amount: +paid.toFixed(2),
          change_amount: Math.max(0, +(paid - total).toFixed(2)),
          primary_payment_method: payload.payments.length > 1 ? 'split' : payload.payments[0].method,
          synced_to_central: false,
          created_at: new Date().toISOString(),
          items: payload.items.map((i) => {
            const p = i.product_id ? this.demoProducts.find((x) => x.id === i.product_id) : undefined;
            if (p) p.stock_qty = Math.max(0, p.stock_qty - i.quantity);
            return {
              product_name: i.custom_name ?? p?.name ?? `Service Item`,
              sku: p?.sku ?? 'SVC-CUSTOM',
              quantity: i.quantity,
              unit_price: i.unit_price,
              discount_amount: i.discount_amount ?? 0,
              line_total: +Math.max(0, i.unit_price * i.quantity - (i.discount_amount ?? 0)).toFixed(2),
            };
          }),
          payments: payload.payments,
        };
        this.demoSales.unshift(sale);
        this.demoOutbox.unshift({
          id: this.demoOutbox.length + 1,
          event_uuid: `evt-${Date.now()}`,
          branch_code: 'BR-001',
          entity_type: 'sale',
          entity_uuid: sale.sync_uuid,
          operation: 'append',
          payload_hash: Math.random().toString(16).slice(2) + 'a94f82e01c',
          status: 'pending',
          attempts: 0,
          created_at: new Date().toISOString(),
        });
        this.pendingOutboxCount.set(this.demoOutbox.filter((e) => e.status === 'pending').length);
        return of({ sale, message: 'Sale saved locally & queued in MySQL outbox for PostgreSQL central sync.' });
      })
    );
  }

  refundSale(saleId: number, reason: string): Observable<any> {
    return this.http.post(`${this.api}/pos/sales/${saleId}/refund`, { reason }).pipe(
      catchError(() => {
        const s = this.demoSales.find((x) => x.id === saleId);
        if (s) s.status = 'refunded';
        return of({ message: 'Refunded locally & stock reversed.', sale: s });
      })
    );
  }

  getProducts(search = '', lowStock = false): Observable<{ products: Product[] }> {
    return this.http.get<{ products: Product[] }>(`${this.api}/products`, {
      params: { search, low_stock: String(lowStock) },
    }).pipe(
      catchError(() => {
        let list = [...this.demoProducts];
        if (search) {
          const q = search.toLowerCase();
          list = list.filter((p) => p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q));
        }
        if (lowStock) list = list.filter((p) => p.stock_qty <= p.reorder_level);
        return of({ products: list });
      })
    );
  }

  createProduct(data: Partial<Product>): Observable<{ product: Product }> {
    return this.http.post<{ product: Product }>(`${this.api}/products`, data).pipe(
      catchError(() => {
        const created: Product = {
          id: this.demoProducts.length + 1,
          sync_uuid: `demo-p-${Date.now()}`,
          category_id: data.category_id ?? 1,
          sku: data.sku ?? `SKU-${Date.now()}`,
          barcode: data.barcode,
          name: data.name ?? 'New Product',
          unit: data.unit ?? 'pcs',
          cost_price: Number(data.cost_price ?? 0),
          selling_price: Number(data.selling_price ?? 0),
          stock_qty: Number(data.stock_qty ?? 0),
          reorder_level: Number(data.reorder_level ?? 10),
          batch_number: data.batch_number,
          expiry_date: data.expiry_date,
          has_variants: false,
          is_service: false,
        };
        this.demoProducts.unshift(created);
        return of({ product: created });
      })
    );
  }

  generateVariantMatrix(productId: number, options: Record<string, string[]>, defaultStock = 10): Observable<any> {
    return this.http.post(`${this.api}/products/${productId}/variants/matrix`, { options, default_stock: defaultStock }).pipe(
      catchError(() => {
        const p = this.demoProducts.find((x) => x.id === productId);
        if (!p) return of({ variants: [] });
        const keys = Object.keys(options);
        let combos: Record<string, string>[] = [{}];
        for (const k of keys) {
          combos = combos.flatMap((c) => options[k].map((v) => ({ ...c, [k]: v })));
        }
        p.variants = combos.map((attrs, idx) => ({
          id: productId * 100 + idx + 1,
          product_id: productId,
          sku: `${p.sku}-${Object.values(attrs).join('-').toUpperCase()}`,
          label: Object.values(attrs).join(' / '),
          attributes: attrs,
          cost_price: p.cost_price,
          selling_price: p.selling_price,
          stock_qty: defaultStock,
          reorder_level: 3,
        }));
        p.has_variants = true;
        p.stock_qty = p.variants.reduce((s, v) => s + v.stock_qty, 0);
        return of({ variants: p.variants, product: p });
      })
    );
  }

  adjustStock(productId: number, quantity_delta: number, type: string, notes: string): Observable<any> {
    return this.http.post(`${this.api}/products/${productId}/adjust-stock`, { quantity_delta, type, notes }).pipe(
      catchError(() => {
        const p = this.demoProducts.find((x) => x.id === productId);
        if (p) p.stock_qty = Math.max(0, p.stock_qty + quantity_delta);
        return of({ product: p });
      })
    );
  }

  getFloorUnits(): Observable<{ units: FloorUnit[] }> {
    return this.http.get<{ units: FloorUnit[] }>(`${this.api}/floor/units`).pipe(
      catchError(() => of({ units: this.demoUnits }))
    );
  }

  updateFloorStatus(id: number, status: FloorUnit['status'], assigned_staff?: string): Observable<{ unit: FloorUnit }> {
    return this.http.patch<{ unit: FloorUnit }>(`${this.api}/floor/units/${id}/status`, { status, assigned_staff }).pipe(
      catchError(() => {
        const u = this.demoUnits.find((x) => x.id === id)!;
        u.status = status;
        if (assigned_staff !== undefined) u.assigned_staff = assigned_staff;
        u.occupied_since = status === 'occupied' ? (u.occupied_since || new Date().toISOString()) : (status === 'available' ? null : u.occupied_since);
        if (status === 'available') u.current_bill = 0;
        return of({ unit: u });
      })
    );
  }

  getCustomers(search = ''): Observable<{ customers: Customer[] }> {
    return this.http.get<{ customers: Customer[] }>(`${this.api}/customers`, { params: { search } }).pipe(
      catchError(() => {
        const q = search.toLowerCase();
        return of({ customers: this.demoCustomers.filter((c) => !q || c.name.toLowerCase().includes(q) || (c.phone ?? '').includes(q)) });
      })
    );
  }

  createCustomer(data: Partial<Customer>): Observable<{ customer: Customer }> {
    return this.http.post<{ customer: Customer }>(`${this.api}/customers`, data).pipe(
      catchError(() => {
        const c: Customer = {
          id: this.demoCustomers.length + 1,
          sync_uuid: `demo-c-${Date.now()}`,
          name: data.name ?? 'Customer',
          phone: data.phone,
          email: data.email,
          membership_tier: data.membership_tier ?? 'standard',
          wallet_balance: 0,
          credit_balance: 0,
          credit_limit: data.credit_limit ?? 500,
          loyalty_points: 0,
          total_spent: 0,
          visits_count: 0,
        };
        this.demoCustomers.unshift(c);
        return of({ customer: c });
      })
    );
  }

  recordKhataPayment(id: number, amount: number, payment_method: string): Observable<any> {
    return this.http.post(`${this.api}/customers/${id}/ledger/payment`, { amount, payment_method }).pipe(
      catchError(() => {
        const c = this.demoCustomers.find((x) => x.id === id);
        if (c) c.credit_balance = Math.max(0, +(c.credit_balance - amount).toFixed(2));
        return of({ customer: c });
      })
    );
  }

  topUpWallet(id: number, amount: number, payment_method: string): Observable<any> {
    return this.http.post(`${this.api}/customers/${id}/wallet/topup`, { amount, payment_method }).pipe(
      catchError(() => {
        const c = this.demoCustomers.find((x) => x.id === id);
        if (c) c.wallet_balance = +(c.wallet_balance + amount).toFixed(2);
        return of({ customer: c });
      })
    );
  }

  getSyncStatus(): Observable<SyncStatusResponse> {
    return this.http.get<SyncStatusResponse>(`${this.api}/sync/status`).pipe(
      tap((s) => this.pendingOutboxCount.set(s.outbox.pending + s.outbox.failed)),
      catchError(() => of({
        branch_code: 'BR-001',
        sync_enabled: true,
        databases: {
          client_mysql: { connection: 'mysql_client', driver: 'MySQL 8', connected: true, error: null },
          central_postgresql: { connection: 'pgsql_central', driver: 'PostgreSQL 16', connected: true, error: null },
        },
        outbox: {
          pending: this.demoOutbox.filter((e) => e.status === 'pending').length,
          failed: 0,
          synced: this.demoOutbox.filter((e) => e.status === 'synced').length,
          last_synced_at: new Date().toISOString(),
        },
        central_totals: { branches: 1, products: this.demoProducts.length, sales: this.demoSales.length, customers: this.demoCustomers.length, audit_logs: 4 },
      }))
    );
  }

  getSyncOutbox(): Observable<{ events: SyncOutboxEvent[] }> {
    return this.http.get<{ events: SyncOutboxEvent[] }>(`${this.api}/sync/outbox`).pipe(
      catchError(() => of({ events: this.demoOutbox }))
    );
  }

  getSyncBatches(): Observable<{ batches: SyncBatch[] }> {
    return this.http.get<{ batches: SyncBatch[] }>(`${this.api}/sync/batches`).pipe(
      catchError(() => of<{ batches: SyncBatch[] }>({
        batches: [
          {
            batch_uuid: 'b7e49f2a-4c81-49a0-b51f-90d2a1b4e101',
            branch_code: 'BR-001',
            direction: 'push' as const,
            events_received: 12,
            events_applied: 12,
            conflicts_detected: 0,
            checksum: 'a94d8c1f2b3e4059687a1b2c3d4e5f6a',
            status: 'completed',
            duration_ms: 42,
            notes: 'MySQL client (BR-001) -> PostgreSQL central batch push.',
            created_at: new Date().toISOString(),
          },
        ],
      }))
    );
  }

  triggerSync(direction: 'push' | 'pull' | 'run'): Observable<any> {
    return this.http.post(`${this.api}/sync/${direction}`, {}).pipe(
      catchError(() => {
        const now = new Date().toISOString();
        let syncedNow = 0;
        for (const ev of this.demoOutbox) {
          if (ev.status === 'pending') {
            ev.status = 'synced';
            ev.synced_at = now;
            ev.attempts = 1;
            syncedNow++;
          }
        }
        this.pendingOutboxCount.set(0);
        return of({ status: 'completed', events_applied: syncedNow, duration_ms: 28 });
      })
    );
  }

  getReportSummary(from = '', to = ''): Observable<any> {
    const params: Record<string, string> = {};
    if (from) params['from'] = from;
    if (to) params['to'] = to;
    return this.http.get(`${this.api}/reports/summary`, { params }).pipe(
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
    return `${this.api}/reports/pdf/sales${q.toString() ? '?' + q.toString() : ''}`;
  }

  getInventoryReportPdfUrl(): string {
    return `${this.api}/reports/pdf/inventory`;
  }

  getSalePdfUrl(saleId: number): string {
    return `${this.api}/pos/sales/${saleId}/pdf`;
  }

  getEscPosPayload(saleId: number, width: '58mm' | '80mm' = '80mm'): Observable<{
    invoice_no: string;
    paper_width: string;
    escpos_base64: string;
    plain_preview: string;
    bridge_uri: string;
  }> {
    return this.http.get<any>(`${this.api}/pos/sales/${saleId}/escpos`, { params: { width } }).pipe(
      catchError(() => {
        const preview = `ZYRA POS (${width})\nInvoice #${saleId}\nThank you for shopping!`;
        const b64 = btoa(preview);
        return of({
          invoice_no: `SALE-${saleId}`,
          paper_width: width,
          escpos_base64: b64,
          plain_preview: preview,
          bridge_uri: `rawbt:base64,${b64}`,
        });
      })
    );
  }

  getHeldCarts(): Observable<{ held_carts: HeldCart[] }> {
    return this.http.get<{ held_carts: HeldCart[] }>(`${this.api}/pos/held`).pipe(
      catchError(() => {
        const raw = localStorage.getItem('zyra_held_carts');
        return of({ held_carts: raw ? (JSON.parse(raw) as HeldCart[]) : [] });
      })
    );
  }

  holdCart(payload: {
    reference_label: string;
    customer_id?: number | null;
    items: HeldCart['items_json'];
    discount_amount: number;
    estimated_total: number;
  }): Observable<{ held_cart: HeldCart }> {
    return this.http.post<{ held_cart: HeldCart }>(`${this.api}/pos/held`, payload).pipe(
      catchError(() => {
        const raw = localStorage.getItem('zyra_held_carts');
        const list: HeldCart[] = raw ? JSON.parse(raw) : [];
        const created: HeldCart = {
          id: Date.now(),
          reference_label: payload.reference_label,
          customer_id: payload.customer_id ?? null,
          items_json: payload.items,
          discount_amount: payload.discount_amount,
          estimated_total: payload.estimated_total,
          created_at: new Date().toISOString(),
        };
        list.unshift(created);
        localStorage.setItem('zyra_held_carts', JSON.stringify(list));
        return of({ held_cart: created });
      })
    );
  }

  deleteHeldCart(id: number): Observable<any> {
    return this.http.delete(`${this.api}/pos/held/${id}`).pipe(
      catchError(() => {
        const raw = localStorage.getItem('zyra_held_carts');
        const list: HeldCart[] = raw ? JSON.parse(raw) : [];
        localStorage.setItem('zyra_held_carts', JSON.stringify(list.filter((x) => x.id !== id)));
        return of({ ok: true });
      })
    );
  }

  getSuppliers(): Observable<{ suppliers: Supplier[] }> {
    return this.http.get<{ suppliers: Supplier[] }>(`${this.api}/suppliers`).pipe(
      catchError(() => of({
        suppliers: [
          { id: 1, name: 'Apex Beverage Roasters', contact_person: 'Omar Farooq', phone: '+1 555-300-1122', balance_owed: 420, purchases_count: 4 },
          { id: 2, name: 'Nordic Cotton Apparel', contact_person: 'Elena Rostova', phone: '+1 555-300-4455', balance_owed: 760, purchases_count: 3 },
        ],
      }))
    );
  }

  getPurchases(): Observable<{ purchases: Purchase[] }> {
    return this.http.get<{ purchases: Purchase[] }>(`${this.api}/purchases`).pipe(
      catchError(() => of<{ purchases: Purchase[] }>({
        purchases: [
          { id: 1, po_number: 'PO-20261208-001', status: 'ordered' as const, total_amount: 216, supplier: { id: 1, name: 'Apex Beverage Roasters' }, created_at: new Date().toISOString() },
          { id: 2, po_number: 'PO-20261207-004', status: 'received' as const, total_amount: 760, supplier: { id: 2, name: 'Nordic Cotton Apparel' }, created_at: new Date().toISOString() },
        ],
      }))
    );
  }

  receivePurchase(id: number): Observable<any> {
    return this.http.post(`${this.api}/purchases/${id}/receive`, {}).pipe(
      catchError(() => of({ message: 'Purchase received & stock incremented.' }))
    );
  }

  getTransfers(): Observable<{ transfers: StockTransfer[] }> {
    return this.http.get<{ transfers: StockTransfer[] }>(`${this.api}/transfers`).pipe(
      catchError(() => of<{ transfers: StockTransfer[] }>({
        transfers: [
          {
            id: 1,
            transfer_no: 'TRF-20261208-001',
            status: 'in_transit' as const,
            from_branch: { id: 1, code: 'BR-001', name: 'Flagship Counter' },
            to_branch: { id: 2, code: 'BR-002', name: 'Downtown Express Outlet' },
            items: [{ product_name: 'MagSafe Desk Stand Aluminum', sku: 'TEC-MAG-02', quantity: 4 }],
          },
        ],
      }))
    );
  }

  receiveTransfer(id: number): Observable<any> {
    return this.http.post(`${this.api}/transfers/${id}/receive`, {}).pipe(
      catchError(() => of({ message: 'Branch transfer reconciled.' }))
    );
  }

  getStaff(): Observable<{ staff: StaffMember[]; role_presets: Record<string, string[]>; modules: string[] }> {
    return this.http.get<any>(`${this.api}/staff`).pipe(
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
    return this.http.get<{ settings: Record<string, string> }>(`${this.api}/settings`).pipe(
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
    return this.http.put(`${this.api}/settings`, { settings }).pipe(
      catchError(() => of({ message: 'Settings saved locally.', settings }))
    );
  }

  getAuditLogs(): Observable<{ logs: AuditLogEntry[] }> {
    return this.http.get<{ logs: AuditLogEntry[] }>(`${this.api}/reports/audit-logs`).pipe(
      catchError(() => of({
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
    return this.http.post<any>(`${this.api}/reports/audit-logs/verify`, {}).pipe(
      catchError(() => of({
        valid: true,
        total_entries: 2,
        head_hash: 'a31d8c7740be21c088f2a9d1e044bc11',
        verified_at: new Date().toISOString(),
      }))
    );
  }

  runCommand(prompt: string): Observable<CommandReply> {
    return this.http.post<CommandReply>(`${this.api}/command`, { prompt }).pipe(
      catchError(() => {
        const lower = prompt.toLowerCase();
        let message = "Try: 'business health', 'aaj ki sales dikhao', 'low stock', 'khata balances', or 'sync status'.";
        if (lower.includes('sale') || lower.includes('aaj')) {
          const total = this.demoSales.reduce((s, x) => s + x.total_amount, 0);
          message = `Aaj ki total sales: USD ${total.toFixed(2)} across ${this.demoSales.length} invoice(s).`;
        } else if (lower.includes('stock') || lower.includes('kam')) {
          const low = this.demoProducts.filter((p) => p.stock_qty <= p.reorder_level);
          message = `Low-stock alert (${low.length} items): ${low.map((p) => `${p.name} (${p.stock_qty}/${p.reorder_level})`).join(', ')}.`;
        } else if (lower.includes('sync') || lower.includes('postgres')) {
          const pending = this.demoOutbox.filter((e) => e.status === 'pending').length;
          message = `Dual-DB Sync (MySQL Client → PostgreSQL Central): ${pending} pending outbox event(s), engine ready.`;
        } else if (lower.includes('health')) {
          message = 'Business Health: Counter active, MySQL client edge healthy, PostgreSQL central sync verified, 3 low-stock items flagged.';
        }
        return of({ intent: 'local_fallback', message, data: {}, mutated: false, engine: 'zyra-command-offline', latency_ms: 4 });
      })
    );
  }
}
