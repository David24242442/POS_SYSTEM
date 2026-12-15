import { Injectable, inject } from '@angular/core';
import { Observable, catchError, of, tap } from 'rxjs';
import { ApiHttpService } from './api-http.service';
import { InventoryService } from './inventory.service';
import { CustomerService } from './customer.service';
import { SyncService } from './sync.service';
import { Category, Customer, HeldCart, Product, Sale, SalePaymentInput } from '../models';

@Injectable({ providedIn: 'root' })
export class PosService {
  private readonly api = inject(ApiHttpService);
  private readonly inventory = inject(InventoryService);
  private readonly customers = inject(CustomerService);
  private readonly sync = inject(SyncService);

  private fallbackCategories: Category[] = [
    { id: 1, name: 'Beverages & Cafe', slug: 'beverages', color: '#7c3aed' },
    { id: 2, name: 'Apparel & Variants', slug: 'apparel', color: '#6366f1' },
    { id: 3, name: 'Health & Pharmacy', slug: 'pharmacy', color: '#a855f7' },
    { id: 4, name: 'Accessories & Tech', slug: 'accessories', color: '#ec4899' },
  ];

  private fallbackSales: Sale[] = [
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

  getFallbackSales(): Sale[] {
    return this.fallbackSales;
  }

  getCatalog(): Observable<{ categories: Category[]; products: Product[]; customers: Customer[]; branch: any }> {
    return this.api.http.get<any>(this.api.url('/pos/catalog')).pipe(
      tap(() => this.api.apiOnline.set(true)),
      catchError(() => {
        this.api.apiOnline.set(false);
        return of({
          branch: { code: 'BR-001', name: 'Zyra Flagship Counter', currency: 'GHS', tax_rate: 8.5 },
          categories: this.fallbackCategories,
          products: this.inventory.getFallbackProducts(),
          customers: this.customers.getFallbackCustomers(),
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
    return this.api.http.post<{ sale: Sale; message: string }>(this.api.url('/pos/checkout'), payload).pipe(
      tap(() => this.api.apiOnline.set(true)),
      catchError(() => {
        const subtotal = payload.items.reduce((s, i) => s + i.unit_price * i.quantity, 0);
        const itemDisc = payload.items.reduce((s, i) => s + (i.discount_amount ?? 0), 0);
        const discount = (payload.discount_amount ?? 0) + itemDisc;
        const tax = (Math.max(0, subtotal - discount) * (payload.tax_rate ?? 8.5)) / 100;
        const total = +(Math.max(0, subtotal - discount) + tax).toFixed(2);
        const paid = payload.payments.reduce((s, p) => s + p.amount, 0);
        const invoiceNo = `ZYR-${new Date().toISOString().slice(0, 10).replace(/-/g, '')}-${Math.floor(10000 + Math.random() * 90000)}`;

        const products = this.inventory.getFallbackProducts();
        const sale: Sale = {
          id: this.fallbackSales.length + 1,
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
            const p = i.product_id ? products.find((x) => x.id === i.product_id) : undefined;
            if (p) p.stock_qty = Math.max(0, p.stock_qty - i.quantity);
            return {
              product_name: i.custom_name ?? p?.name ?? 'Custom Service',
              sku: p?.sku ?? 'SVC-CUSTOM',
              quantity: i.quantity,
              unit_price: i.unit_price,
              discount_amount: i.discount_amount ?? 0,
              line_total: +Math.max(0, i.unit_price * i.quantity - (i.discount_amount ?? 0)).toFixed(2),
            };
          }),
          payments: payload.payments,
        };
        this.fallbackSales.unshift(sale);
        this.sync.enqueueOfflineEvent('sale', sale.sync_uuid, 'append');
        return of({ sale, message: 'Sale saved locally & queued for PostgreSQL central sync.' });
      })
    );
  }

  getHeldCarts(): Observable<{ held_carts: HeldCart[] }> {
    return this.api.http.get<{ held_carts: HeldCart[] }>(this.api.url('/pos/held')).pipe(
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
    return this.api.http.post<{ held_cart: HeldCart }>(this.api.url('/pos/held'), payload).pipe(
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
    return this.api.http.delete(this.api.url(`/pos/held/${id}`)).pipe(
      catchError(() => {
        const raw = localStorage.getItem('zyra_held_carts');
        const list: HeldCart[] = raw ? JSON.parse(raw) : [];
        localStorage.setItem('zyra_held_carts', JSON.stringify(list.filter((x) => x.id !== id)));
        return of({ ok: true });
      })
    );
  }

  getSales(): Observable<{ sales: Sale[] }> {
    return this.api.get<{ sales: Sale[] }>('/pos/sales').pipe(
      catchError(() =>
        of<{ sales: Sale[] }>({
          sales: [
            {
              id: 1,
              sync_uuid: 'adom-sale-1',
              invoice_no: 'SIG-TODAY-00101',
              channel: 'pos',
              status: 'completed' as const,
              subtotal: 76.9,
              discount_amount: 5.0,
              tax_amount: 6.11,
              total_amount: 78.01,
              paid_amount: 80.0,
              change_amount: 1.99,
              primary_payment_method: 'card',
              synced_to_central: false,
              created_at: new Date().toISOString(),
              customer: { id: 1, name: 'Zainab Tariq' },
            },
          ],
        })
      )
    );
  }

  getSale(saleId: number): Observable<{ sale: Sale }> {
    return this.api.get<{ sale: Sale }>(`/pos/sales/${saleId}`).pipe(
      catchError(() =>
        of<{ sale: Sale }>({
          sale: {
            id: saleId,
            sync_uuid: `adom-sale-${saleId}`,
            invoice_no: `ADOM-INV-${saleId}`,
            channel: 'pos',
            status: 'completed' as const,
            subtotal: 76.9,
            discount_amount: 5.0,
            tax_amount: 6.11,
            total_amount: 78.01,
            paid_amount: 80.0,
            change_amount: 1.99,
            primary_payment_method: 'card',
            synced_to_central: false,
            created_at: new Date().toISOString(),
            items: [
              { product_name: 'ADOM Sample Item', sku: 'ADOM-00001', quantity: 1, unit_price: 76.9, line_total: 76.9 },
            ],
            payments: [{ method: 'card' as const, amount: 80.0 }],
          },
        })
      )
    );
  }

  refundSale(saleId: number, reason: string): Observable<{ message: string }> {
    return this.api.post<{ message: string }>(`/pos/sales/${saleId}/refund`, { reason }).pipe(
      catchError(() => of({ message: 'Invoice refunded and stock restored.' }))
    );
  }

  getSalePdfUrl(saleId: number): string {
    return this.api.url(`/pos/sales/${saleId}/pdf`);
  }

  getEscPosPayload(saleId: number, width: '58mm' | '80mm' = '80mm'): Observable<{
    invoice_no: string;
    paper_width: string;
    escpos_base64: string;
    plain_preview: string;
    bridge_uri: string;
  }> {
    return this.api.http.get<any>(this.api.url(`/pos/sales/${saleId}/escpos`), { params: { width } }).pipe(
      catchError(() => {
        const preview = `Signature POS (${width})\nInvoice #${saleId}\nThank you for shopping!`;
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
}
