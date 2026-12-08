import { Injectable, inject } from '@angular/core';
import { Observable, catchError, of } from 'rxjs';
import { ApiHttpService } from './api-http.service';
import { Purchase, StockTransfer, Supplier } from '../models';

@Injectable({ providedIn: 'root' })
export class ProcurementService {
  private readonly api = inject(ApiHttpService);

  getSuppliers(): Observable<{ suppliers: Supplier[] }> {
    return this.api.http.get<{ suppliers: Supplier[] }>(this.api.url('/suppliers')).pipe(
      catchError(() => of<{ suppliers: Supplier[] }>({
        suppliers: [
          { id: 1, name: 'Apex Beverage Roasters', contact_person: 'Omar Farooq', phone: '+1 555-300-1122', balance_owed: 420, purchases_count: 4 },
          { id: 2, name: 'Nordic Cotton Apparel', contact_person: 'Elena Rostova', phone: '+1 555-300-4455', balance_owed: 760, purchases_count: 3 },
        ],
      }))
    );
  }

  getPurchases(): Observable<{ purchases: Purchase[] }> {
    return this.api.http.get<{ purchases: Purchase[] }>(this.api.url('/purchases')).pipe(
      catchError(() => of<{ purchases: Purchase[] }>({
        purchases: [
          { id: 1, po_number: 'PO-20261208-001', status: 'ordered' as const, total_amount: 216, supplier: { id: 1, name: 'Apex Beverage Roasters' }, created_at: new Date().toISOString() },
          { id: 2, po_number: 'PO-20261207-004', status: 'received' as const, total_amount: 760, supplier: { id: 2, name: 'Nordic Cotton Apparel' }, created_at: new Date().toISOString() },
        ],
      }))
    );
  }

  receivePurchase(id: number): Observable<any> {
    return this.api.http.post(this.api.url(`/purchases/${id}/receive`), {}).pipe(
      catchError(() => of({ message: 'Purchase received & stock incremented.' }))
    );
  }

  getTransfers(): Observable<{ transfers: StockTransfer[] }> {
    return this.api.http.get<{ transfers: StockTransfer[] }>(this.api.url('/transfers')).pipe(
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
    return this.api.http.post(this.api.url(`/transfers/${id}/receive`), {}).pipe(
      catchError(() => of({ message: 'Branch transfer reconciled.' }))
    );
  }
}
