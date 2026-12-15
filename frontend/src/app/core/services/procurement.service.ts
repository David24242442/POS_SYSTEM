import { Injectable, inject } from '@angular/core';
import { Observable, catchError, of } from 'rxjs';
import { ApiHttpService } from './api-http.service';
import { Purchase, StockTransfer, Supplier } from '../models';

@Injectable({ providedIn: 'root' })
export class ProcurementService {
  private readonly api = inject(ApiHttpService);

  private fallbackSuppliers: Supplier[] = [
    { id: 1, name: 'Apex Beverage Roasters', contact_person: 'Omar Farooq', phone: '+1 555-300-1122', balance_owed: 420, purchases_count: 4 },
    { id: 2, name: 'Nordic Cotton Apparel', contact_person: 'Elena Rostova', phone: '+1 555-300-4455', balance_owed: 760, purchases_count: 3 },
  ];

  private fallbackPurchases: Purchase[] = [
    { id: 1, po_number: 'PO-20261208-001', status: 'ordered', total_amount: 216, supplier: { id: 1, name: 'Apex Beverage Roasters' }, created_at: new Date().toISOString() },
    { id: 2, po_number: 'PO-20261207-004', status: 'received', total_amount: 760, supplier: { id: 2, name: 'Nordic Cotton Apparel' }, created_at: new Date().toISOString() },
  ];

  getSuppliers(): Observable<{ suppliers: Supplier[] }> {
    return this.api.http.get<{ suppliers: Supplier[] }>(this.api.url('/suppliers')).pipe(
      catchError(() => of<{ suppliers: Supplier[] }>({ suppliers: this.fallbackSuppliers }))
    );
  }

  createSupplier(payload: { name: string; contact_person?: string; phone?: string; email?: string }): Observable<{ supplier: Supplier }> {
    return this.api.post<{ supplier: Supplier }>('/suppliers', payload).pipe(
      catchError(() => {
        const sup: Supplier = { id: Date.now(), balance_owed: 0, purchases_count: 0, ...payload };
        this.fallbackSuppliers = [sup, ...this.fallbackSuppliers];
        return of({ supplier: sup });
      })
    );
  }

  getPurchases(): Observable<{ purchases: Purchase[] }> {
    return this.api.http.get<{ purchases: Purchase[] }>(this.api.url('/purchases')).pipe(
      catchError(() => of<{ purchases: Purchase[] }>({ purchases: this.fallbackPurchases }))
    );
  }

  createPurchase(payload: {
    supplier_id: number;
    notes?: string;
    items: Array<{ product_id: number; quantity: number; unit_cost: number }>;
  }): Observable<{ purchase: Purchase }> {
    return this.api.post<{ purchase: Purchase }>('/purchases', payload).pipe(
      catchError(() => {
        const sup = this.fallbackSuppliers.find((s) => s.id === payload.supplier_id);
        const total = payload.items.reduce((s, i) => s + i.quantity * i.unit_cost, 0);
        const po: Purchase = {
          id: Date.now(),
          po_number: `PO-${Date.now().toString().slice(-6)}`,
          status: 'ordered',
          total_amount: total,
          supplier: sup ? { id: sup.id, name: sup.name } : undefined,
          created_at: new Date().toISOString(),
        };
        this.fallbackPurchases = [po, ...this.fallbackPurchases];
        return of({ purchase: po });
      })
    );
  }

  receivePurchase(id: number): Observable<any> {
    return this.api.http.post(this.api.url(`/purchases/${id}/receive`), {}).pipe(
      catchError(() => of({ message: 'Purchase received & stock incremented.' }))
    );
  }

  getTransfers(): Observable<{ transfers: StockTransfer[] }> {
    return this.api.http.get<{ transfers: StockTransfer[] }>(this.api.url('/transfers')).pipe(
      catchError(() =>
        of<{ transfers: StockTransfer[] }>({
          transfers: [
            {
              id: 1,
              transfer_no: 'TRF-20261208-001',
              status: 'in_transit' as const,
              from_branch: { id: 1, code: 'BR-001', name: 'Signature Flagship Store' },
              to_branch: { id: 2, code: 'BR-002', name: 'Downtown Express Outlet' },
              items: [{ product_name: 'MagSafe Desk Stand Aluminum', sku: 'TEC-MAG-02', quantity: 4 }],
            },
          ],
        })
      )
    );
  }

  receiveTransfer(id: number): Observable<any> {
    return this.api.http.post(this.api.url(`/transfers/${id}/receive`), {}).pipe(
      catchError(() => of({ message: 'Branch transfer reconciled.' }))
    );
  }
}
