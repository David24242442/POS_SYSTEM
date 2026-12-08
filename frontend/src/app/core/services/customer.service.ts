import { Injectable, inject } from '@angular/core';
import { Observable, catchError, of } from 'rxjs';
import { ApiHttpService } from './api-http.service';
import { Customer } from '../models';

@Injectable({ providedIn: 'root' })
export class CustomerService {
  private readonly api = inject(ApiHttpService);

  private fallbackCustomers: Customer[] = [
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

  getFallbackCustomers(): Customer[] {
    return this.fallbackCustomers;
  }

  getCustomers(search = ''): Observable<{ customers: Customer[] }> {
    return this.api.http.get<{ customers: Customer[] }>(this.api.url('/customers'), { params: { search } }).pipe(
      catchError(() => {
        const q = search.toLowerCase();
        return of({
          customers: this.fallbackCustomers.filter((c) => !q || c.name.toLowerCase().includes(q) || (c.phone ?? '').includes(q)),
        });
      })
    );
  }

  createCustomer(data: Partial<Customer>): Observable<{ customer: Customer }> {
    return this.api.http.post<{ customer: Customer }>(this.api.url('/customers'), data).pipe(
      catchError(() => {
        const c: Customer = {
          id: this.fallbackCustomers.length + 1,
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
        this.fallbackCustomers.unshift(c);
        return of({ customer: c });
      })
    );
  }

  recordKhataPayment(id: number, amount: number, payment_method: string): Observable<any> {
    return this.api.http.post(this.api.url(`/customers/${id}/ledger/payment`), { amount, payment_method }).pipe(
      catchError(() => {
        const c = this.fallbackCustomers.find((x) => x.id === id);
        if (c) c.credit_balance = Math.max(0, +(c.credit_balance - amount).toFixed(2));
        return of({ customer: c });
      })
    );
  }

  topUpWallet(id: number, amount: number, payment_method: string): Observable<any> {
    return this.api.http.post(this.api.url(`/customers/${id}/wallet/topup`), { amount, payment_method }).pipe(
      catchError(() => {
        const c = this.fallbackCustomers.find((x) => x.id === id);
        if (c) c.wallet_balance = +(c.wallet_balance + amount).toFixed(2);
        return of({ customer: c });
      })
    );
  }
}
