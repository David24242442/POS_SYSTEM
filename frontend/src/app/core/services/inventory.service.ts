import { Injectable, inject } from '@angular/core';
import { Observable, catchError, of } from 'rxjs';
import { ApiHttpService } from './api-http.service';
import { Product } from '../models';

export interface ProductPageResponse {
  products: Product[];
  meta?: {
    total: number;
    page: number;
    per_page: number;
    last_page: number;
  };
}

@Injectable({ providedIn: 'root' })
export class InventoryService {
  private readonly api = inject(ApiHttpService);

  private fallbackProducts: Product[] = [
    {
      id: 1, sync_uuid: 'demo-p-1', category_id: 1,
      sku: 'BEV-ESP-01', barcode: '8901001000011', name: 'Artisan Cold Brew 350ml',
      unit: 'pcs', cost_price: 1.8, selling_price: 4.95, stock_qty: 42, reorder_level: 12,
      batch_number: 'CB-2026-11', expiry_date: '2026-12-26', has_variants: false, is_service: false,
      approval_status: 'approved',
    },
    {
      id: 2, sync_uuid: 'demo-p-2', category_id: 1,
      sku: 'BEV-MTC-02', barcode: '8901001000028', name: 'Ceremonial Matcha Latte',
      unit: 'pcs', cost_price: 2.1, selling_price: 5.75, stock_qty: 8, reorder_level: 10,
      batch_number: 'MT-2026-12', expiry_date: '2026-12-20', has_variants: false, is_service: false,
      approval_status: 'approved',
    },
    {
      id: 3, sync_uuid: 'demo-p-3', category_id: 2,
      sku: 'APP-TEE-01', barcode: '8901002000018', name: 'Heavyweight Organic Cotton Tee',
      unit: 'pcs', cost_price: 9.5, selling_price: 28.0, stock_qty: 36, reorder_level: 10,
      has_variants: true, is_service: false, approval_status: 'approved',
      variants: [
        { id: 301, product_id: 3, sku: 'APP-TEE-01-OBS-M', label: 'Obsidian / M', attributes: { Colour: 'Obsidian', Size: 'M' }, cost_price: 9.5, selling_price: 28.0, stock_qty: 12, reorder_level: 4 },
        { id: 302, product_id: 3, sku: 'APP-TEE-01-LAV-L', label: 'Lavender / L', attributes: { Colour: 'Lavender', Size: 'L' }, cost_price: 9.5, selling_price: 28.0, stock_qty: 14, reorder_level: 4 },
        { id: 303, product_id: 3, sku: 'APP-TEE-01-WHT-S', label: 'White / S', attributes: { Colour: 'White', Size: 'S' }, cost_price: 9.5, selling_price: 28.0, stock_qty: 10, reorder_level: 4 },
      ],
    },
    {
      id: 4, sync_uuid: 'demo-p-4', category_id: 3,
      sku: 'PHR-VIT-01', barcode: '8901003000015', name: 'Vitamin D3 + K2 Complex (60ct)',
      unit: 'box', cost_price: 8.0, selling_price: 19.5, stock_qty: 6, reorder_level: 12,
      batch_number: 'LOT-VD-884', expiry_date: '2026-12-30', has_variants: false, is_service: false,
      approval_status: 'approved',
    },
    {
      id: 5, sync_uuid: 'demo-p-5', category_id: 4,
      sku: 'TEC-USB-01', barcode: '8901004000012', name: 'Braided USB-C 100W Cable 2m',
      unit: 'pcs', cost_price: 4.5, selling_price: 16.0, stock_qty: 5, reorder_level: 10,
      has_variants: false, is_service: false, approval_status: 'approved',
    },
    {
      id: 6, sync_uuid: 'demo-p-6', category_id: 4,
      sku: 'TEC-MAG-02', barcode: '8901004000029', name: 'MagSafe Desk Stand Aluminum',
      unit: 'pcs', cost_price: 14.0, selling_price: 39.0, stock_qty: 19, reorder_level: 6,
      has_variants: false, is_service: false, approval_status: 'pending_approval',
    },
  ];

  getFallbackProducts(): Product[] {
    return this.fallbackProducts;
  }

  getProducts(search = '', lowStock = false, page = 1, perPage = 50): Observable<ProductPageResponse> {
    return this.api.http
      .get<ProductPageResponse>(this.api.url('/products'), {
        params: {
          search,
          low_stock: String(lowStock),
          page: String(page),
          per_page: String(perPage),
        },
      })
      .pipe(
        catchError(() => {
          let list = [...this.fallbackProducts];
          if (search) {
            const q = search.toLowerCase();
            list = list.filter(
              (p) =>
                p.name.toLowerCase().includes(q) ||
                p.sku.toLowerCase().includes(q) ||
                (p.barcode ?? '').includes(q)
            );
          }
          if (lowStock) list = list.filter((p) => p.stock_qty <= p.reorder_level);
          const total = list.length;
          const start = (page - 1) * perPage;
          return of({
            products: list.slice(start, start + perPage),
            meta: { total, page, per_page: perPage, last_page: Math.max(1, Math.ceil(total / perPage)) },
          });
        })
      );
  }

  seedTenThousand(count = 10000): Observable<{ message: string; created: number; total: number; duration_ms: number }> {
    return this.api
      .post<{ message: string; created: number; total: number; duration_ms: number }>('/products/seed-10k', { count })
      .pipe(
        catchError(() => {
          const existing = this.fallbackProducts.length;
          const toAdd = Math.max(0, Math.min(count, 10000) - existing);
          for (let i = 1; i <= toAdd; i++) {
            const seq = existing + i;
            this.fallbackProducts.push({
              id: seq,
              sync_uuid: `adom-sku-${seq}`,
              category_id: (seq % 4) + 1,
              sku: `ADOM-${String(seq).padStart(5, '0')}`,
              barcode: `8902${String(seq).padStart(9, '0')}`,
              name: `ADOM Catalog Item #${seq}`,
              unit: 'pcs',
              cost_price: Number((2 + (seq % 40)).toFixed(2)),
              selling_price: Number((4 + (seq % 60)).toFixed(2)),
              stock_qty: 12 + (seq % 90),
              reorder_level: 10,
              has_variants: false,
              is_service: false,
              approval_status: 'approved',
            });
          }
          return of({
            message: `Inventory ready with ${this.fallbackProducts.length} SKUs.`,
            created: toAdd,
            total: this.fallbackProducts.length,
            duration_ms: 45,
          });
        })
      );
  }

  createProduct(data: Partial<Product>): Observable<{ product: Product }> {
    return this.api.http.post<{ product: Product }>(this.api.url('/products'), data).pipe(
      catchError(() => {
        const created: Product = {
          id: this.fallbackProducts.length + 1,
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
          approval_status: 'draft',
        };
        this.fallbackProducts.unshift(created);
        return of({ product: created });
      })
    );
  }

  generateVariantMatrix(productId: number, options: Record<string, string[]>, defaultStock = 10): Observable<any> {
    return this.api.http
      .post(this.api.url(`/products/${productId}/variants/matrix`), { options, default_stock: defaultStock })
      .pipe(
        catchError(() => {
          const p = this.fallbackProducts.find((x) => x.id === productId);
          if (!p) return of({ variants: [] });
          let combos: Record<string, string>[] = [{}];
          for (const k of Object.keys(options)) {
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
    return this.api.http
      .post(this.api.url(`/products/${productId}/adjust-stock`), { quantity_delta, type, notes })
      .pipe(
        catchError(() => {
          const p = this.fallbackProducts.find((x) => x.id === productId);
          if (p) p.stock_qty = Math.max(0, p.stock_qty + quantity_delta);
          return of({ product: p });
        })
      );
  }
}
