import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { CustomerService } from '../../core/services';
import { Customer } from '../../core/models';

@Component({
  selector: 'zyra-customers',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './customers.component.html',
  styleUrl: './customers.component.scss',
})
export class CustomersComponent implements OnInit {
  private readonly customerService = inject(CustomerService);

  readonly customers = signal<Customer[]>([]);
  readonly showAdd = signal(false);
  search = '';
  draft: Partial<Customer> = { name: '', phone: '', email: '', credit_limit: 500 };

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.customerService.getCustomers(this.search).subscribe((res) => this.customers.set(res.customers));
  }

  saveCustomer(): void {
    this.customerService.createCustomer(this.draft).subscribe(() => {
      this.showAdd.set(false);
      this.draft = { name: '', phone: '', email: '', credit_limit: 500 };
      this.load();
    });
  }

  payKhata(c: Customer): void {
    const pay = Math.min(c.credit_balance, 25);
    this.customerService.recordKhataPayment(c.id, pay, 'cash').subscribe(() => this.load());
  }

  topUp(c: Customer): void {
    this.customerService.topUpWallet(c.id, 25, 'cash').subscribe(() => this.load());
  }
}
