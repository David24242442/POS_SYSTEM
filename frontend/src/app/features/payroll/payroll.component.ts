import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { BusinessModulesService, OperationsService, PayrollRecord } from '../../core/services';
import { StaffMember } from '../../core/models';
import { AdomSpinnerComponent } from '../../shared/components/adom-spinner/adom-spinner.component';

@Component({
  selector: 'zyra-payroll',
  standalone: true,
  imports: [CommonModule, FormsModule, AdomSpinnerComponent],
  templateUrl: './payroll.component.html',
  styleUrl: './payroll.component.scss',
})
export class PayrollComponent implements OnInit {
  private readonly biz = inject(BusinessModulesService);
  private readonly ops = inject(OperationsService);

  readonly loading = signal(false);
  readonly saving = signal(false);
  readonly feedback = signal('');
  readonly records = signal<PayrollRecord[]>([]);
  readonly staff = signal<StaffMember[]>([]);
  readonly summary = signal({ total_payroll: 0, paid_count: 0, draft_count: 0 });
  readonly showModal = signal(false);
  readonly viewingSlip = signal<PayrollRecord | null>(null);

  form = {
    user_id: 0,
    employee_name: '',
    designation: '',
    pay_period: new Date().toISOString().slice(0, 7),
    base_salary: 2500,
    bonus: 0,
    overtime_hours: 0,
    overtime_rate: 25,
    deductions: 0,
    notes: '',
  };

  ngOnInit(): void {
    this.load();
    this.ops.getStaff().subscribe((r) => this.staff.set(r.staff));
  }

  load(): void {
    this.loading.set(true);
    this.biz.getPayroll().subscribe({
      next: (r) => {
        this.records.set(r.records);
        this.summary.set(r.summary);
        this.loading.set(false);
      },
      error: () => this.loading.set(false),
    });
  }

  onStaffSelect(userId: number): void {
    const member = this.staff().find((s) => s.id === Number(userId));
    if (member) {
      this.form.employee_name = member.name;
      this.form.designation = member.designation || member.role;
    }
  }

  computedNetPay(): number {
    const ot = (Number(this.form.overtime_hours) || 0) * (Number(this.form.overtime_rate) || 0);
    return Math.max(0, Number(this.form.base_salary || 0) + Number(this.form.bonus || 0) + ot - Number(this.form.deductions || 0));
  }

  createPayslip(): void {
    if (!this.form.employee_name.trim()) return;
    this.saving.set(true);
    this.biz
      .createPayroll({
        user_id: this.form.user_id || undefined,
        employee_name: this.form.employee_name.trim(),
        designation: this.form.designation.trim() || 'Staff',
        pay_period: this.form.pay_period,
        base_salary: Number(this.form.base_salary) || 0,
        bonus: Number(this.form.bonus) || 0,
        overtime_hours: Number(this.form.overtime_hours) || 0,
        overtime_rate: Number(this.form.overtime_rate) || 0,
        deductions: Number(this.form.deductions) || 0,
        notes: this.form.notes.trim() || undefined,
      })
      .subscribe({
        next: (res) => {
          this.saving.set(false);
          this.showModal.set(false);
          this.feedback.set(res.message);
          this.load();
        },
        error: () => this.saving.set(false),
      });
  }

  markPaid(rec: PayrollRecord): void {
    this.biz.markPayrollPaid(rec.id).subscribe((res) => {
      this.feedback.set(res.message);
      this.load();
    });
  }

  printSlip(): void {
    window.print();
  }
}
