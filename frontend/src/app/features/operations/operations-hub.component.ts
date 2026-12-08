import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute } from '@angular/router';
import {
  ExpenseRecord,
  InventoryService,
  ModuleOption,
  OperationsService,
  PosService,
  ProcurementService,
} from '../../core/services';
import { Product, Purchase, Sale, StaffMember, StockTransfer, Supplier } from '../../core/models';
import { AdomSpinnerComponent } from '../../shared/components/adom-spinner/adom-spinner.component';
import { ReceiptModalComponent } from '../../shared/components/receipt-modal/receipt-modal.component';

@Component({
  selector: 'zyra-operations-hub',
  standalone: true,
  imports: [CommonModule, FormsModule, AdomSpinnerComponent, ReceiptModalComponent],
  templateUrl: './operations-hub.component.html',
  styleUrl: './operations-hub.component.scss',
})
export class OperationsHubComponent implements OnInit {
  private readonly route = inject(ActivatedRoute);
  private readonly procurement = inject(ProcurementService);
  private readonly ops = inject(OperationsService);
  private readonly pos = inject(PosService);
  private readonly inventory = inject(InventoryService);

  readonly section = signal<string>('invoices');
  readonly activeTab = signal<string>('all');
  readonly loading = signal<boolean>(false);
  readonly saving = signal<boolean>(false);
  readonly feedback = signal<string>('');

  // Domain Data
  readonly suppliers = signal<Supplier[]>([]);
  readonly purchases = signal<Purchase[]>([]);
  readonly transfers = signal<StockTransfer[]>([]);
  readonly staff = signal<StaffMember[]>([]);
  readonly rolePresets = signal<Record<string, string[]>>({});
  readonly moduleOptions = signal<ModuleOption[]>([]);
  readonly expenses = signal<ExpenseRecord[]>([]);
  readonly sales = signal<Sale[]>([]);
  readonly catalogSample = signal<Product[]>([]);
  readonly currentShift = signal<any>(null);
  readonly selectedReceipt = signal<Sale | null>(null);

  // Modals
  readonly showCreateUserModal = signal(false);
  readonly editingUser = signal<StaffMember | null>(null);
  readonly showSupplierModal = signal(false);
  readonly showPoModal = signal(false);
  readonly showExpenseModal = signal(false);

  // Create User Form
  userForm = {
    name: '',
    username: '',
    email: '',
    password: '',
    role: 'cashier' as StaffMember['role'],
    manager_pin: '',
    commission_rate: 0,
    permissions: ['module.pos', 'module.tills', 'module.customers'] as string[],
  };

  // Edit User Access Form
  editUserForm = {
    role: 'cashier' as StaffMember['role'],
    is_active: true,
    permissions: [] as string[],
  };

  // Supplier / PO / Expense / Shift Forms
  supplierForm = { name: '', contact_person: '', phone: '', email: '' };
  poForm = { supplier_id: 0, product_id: 0, quantity: 20, unit_cost: 5, notes: '' };
  expenseForm = { category: 'Supplies', title: '', amount: 0, payment_method: 'cash' };
  shiftCash = 250;
  shiftNotes = '';

  ngOnInit(): void {
    this.route.data.subscribe((d) => {
      const sec = d['section'] || 'invoices';
      this.section.set(sec);
      this.activeTab.set(this.tabs()[0]?.key || 'all');
      this.feedback.set('');
      this.loadSection(sec);
    });
  }

  loadSection(sec: string): void {
    this.loading.set(true);
    if (sec === 'purchases') {
      this.procurement.getSuppliers().subscribe((r) => {
        this.suppliers.set(r.suppliers);
        if (r.suppliers.length && !this.poForm.supplier_id) this.poForm.supplier_id = r.suppliers[0].id;
      });
      this.procurement.getPurchases().subscribe((r) => {
        this.purchases.set(r.purchases);
        this.loading.set(false);
      });
      this.procurement.getTransfers().subscribe((r) => this.transfers.set(r.transfers));
      this.inventory.getProducts('', false, 1, 30).subscribe((r) => {
        this.catalogSample.set(r.products);
        if (r.products.length && !this.poForm.product_id) this.poForm.product_id = r.products[0].id;
      });
    } else if (sec === 'staff-hr') {
      this.ops.getStaff().subscribe((r) => {
        this.staff.set(r.staff);
        this.rolePresets.set(r.role_presets || {});
        this.moduleOptions.set(r.modules || []);
        this.loading.set(false);
      });
      this.ops.getCurrentShift().subscribe((r) => this.currentShift.set(r.shift));
    } else if (sec === 'accounting') {
      this.ops.getExpenses().subscribe((r) => {
        this.expenses.set(r.expenses);
        this.loading.set(false);
      });
    } else if (sec === 'invoices') {
      this.pos.getSales().subscribe((r) => {
        this.sales.set(r.sales);
        this.loading.set(false);
      });
    } else {
      this.loading.set(false);
    }
  }

  // --- User & Role Management ---
  onUserRoleChange(role: StaffMember['role']): void {
    this.userForm.role = role;
    const preset = this.rolePresets()[role];
    if (preset) {
      this.userForm.permissions = preset.includes('*')
        ? this.moduleOptions().map((m) => m.key)
        : [...preset];
    }
  }

  toggleNewUserModule(key: string): void {
    const idx = this.userForm.permissions.indexOf(key);
    if (idx >= 0) this.userForm.permissions.splice(idx, 1);
    else this.userForm.permissions.push(key);
  }

  hasNewUserModule(key: string): boolean {
    return this.userForm.permissions.includes('*') || this.userForm.permissions.includes(key);
  }

  submitCreateUser(): void {
    if (!this.userForm.name.trim() || !this.userForm.email.trim() || this.userForm.password.length < 6) {
      this.feedback.set('Enter name, email, and a password (min 6 characters).');
      return;
    }
    this.saving.set(true);
    const perms = this.userForm.role === 'owner' ? ['*'] : [...this.userForm.permissions];
    this.ops
      .createStaff({
        name: this.userForm.name.trim(),
        username: this.userForm.username.trim() || undefined,
        email: this.userForm.email.trim(),
        password: this.userForm.password,
        role: this.userForm.role,
        permissions: perms,
        manager_pin: this.userForm.manager_pin.trim() || undefined,
        commission_rate: Number(this.userForm.commission_rate) || 0,
      })
      .subscribe({
        next: (res) => {
          this.saving.set(false);
          this.showCreateUserModal.set(false);
          this.staff.update((list) => [...list, res.staff]);
          this.feedback.set(`User "${res.staff.name}" created with ${res.staff.role} access.`);
          this.userForm = {
            name: '',
            username: '',
            email: '',
            password: '',
            role: 'cashier',
            manager_pin: '',
            commission_rate: 0,
            permissions: ['module.pos', 'module.tills', 'module.customers'],
          };
        },
        error: (err) => {
          this.saving.set(false);
          this.feedback.set(err?.error?.message || 'Unable to create user.');
        },
      });
  }

  openEditAccess(member: StaffMember): void {
    this.editingUser.set(member);
    const allKeys = this.moduleOptions().map((m) => m.key);
    this.editUserForm = {
      role: member.role,
      is_active: member.is_active,
      permissions: member.permissions.includes('*') ? [...allKeys] : [...member.permissions],
    };
  }

  toggleEditUserModule(key: string): void {
    const idx = this.editUserForm.permissions.indexOf(key);
    if (idx >= 0) this.editUserForm.permissions.splice(idx, 1);
    else this.editUserForm.permissions.push(key);
  }

  saveEditAccess(): void {
    const target = this.editingUser();
    if (!target) return;
    this.saving.set(true);
    const perms = this.editUserForm.role === 'owner' ? ['*'] : [...this.editUserForm.permissions];
    this.ops
      .updateStaffPermissions(target.id, {
        role: this.editUserForm.role,
        permissions: perms,
        is_active: this.editUserForm.is_active,
      })
      .subscribe({
        next: (res) => {
          this.saving.set(false);
          this.editingUser.set(null);
          this.staff.update((list) => list.map((s) => (s.id === target.id ? res.staff : s)));
          this.feedback.set(`Updated module access rights for ${res.staff.name}.`);
        },
        error: () => this.saving.set(false),
      });
  }

  // --- Shift Attendance ---
  openNewShift(): void {
    this.saving.set(true);
    this.ops.openShift(Number(this.shiftCash) || 0, this.shiftNotes).subscribe((res) => {
      this.saving.set(false);
      this.currentShift.set(res.shift);
      this.feedback.set('Shift opened successfully.');
    });
  }

  closeActiveShift(): void {
    const sh = this.currentShift();
    if (!sh) return;
    this.saving.set(true);
    this.ops.closeShift(sh.id, Number(this.shiftCash) || 0, this.shiftNotes).subscribe((res) => {
      this.saving.set(false);
      this.currentShift.set(res.shift);
      this.feedback.set('Shift closed and reconciled.');
    });
  }

  // --- Procurement ---
  submitSupplier(): void {
    if (!this.supplierForm.name.trim()) return;
    this.saving.set(true);
    this.procurement.createSupplier(this.supplierForm).subscribe((res) => {
      this.saving.set(false);
      this.showSupplierModal.set(false);
      this.suppliers.update((list) => [res.supplier, ...list]);
      this.supplierForm = { name: '', contact_person: '', phone: '', email: '' };
      this.feedback.set(`Supplier "${res.supplier.name}" added.`);
    });
  }

  submitPurchase(): void {
    if (!this.poForm.supplier_id || !this.poForm.product_id) return;
    this.saving.set(true);
    this.procurement
      .createPurchase({
        supplier_id: Number(this.poForm.supplier_id),
        notes: this.poForm.notes,
        items: [
          {
            product_id: Number(this.poForm.product_id),
            quantity: Number(this.poForm.quantity) || 1,
            unit_cost: Number(this.poForm.unit_cost) || 1,
          },
        ],
      })
      .subscribe((res) => {
        this.saving.set(false);
        this.showPoModal.set(false);
        this.purchases.update((list) => [res.purchase, ...list]);
        this.feedback.set(`Purchase order ${res.purchase.po_number} created.`);
      });
  }

  receivePo(id: number): void {
    this.procurement.receivePurchase(id).subscribe(() => {
      this.purchases.update((list) => list.map((p) => (p.id === id ? { ...p, status: 'received' as const } : p)));
      this.feedback.set('Purchase order received and stock updated.');
    });
  }

  receiveTransfer(id: number): void {
    this.procurement.receiveTransfer(id).subscribe(() => {
      this.transfers.update((list) => list.map((t) => (t.id === id ? { ...t, status: 'received' as const } : t)));
      this.feedback.set('Transfer received and reconciled.');
    });
  }

  // --- Finance Expenses ---
  submitExpense(): void {
    if (!this.expenseForm.title.trim() || Number(this.expenseForm.amount) <= 0) return;
    this.saving.set(true);
    this.ops.createExpense(this.expenseForm).subscribe((res) => {
      this.saving.set(false);
      this.showExpenseModal.set(false);
      this.expenses.update((list) => [res.expense, ...list]);
      this.expenseForm = { category: 'Supplies', title: '', amount: 0, payment_method: 'cash' };
      this.feedback.set('Expense recorded.');
    });
  }

  // --- Invoices ---
  openReceipt(sale: Sale): void {
    this.pos.getSale(sale.id).subscribe((res) => this.selectedReceipt.set(res.sale));
  }

  refundSale(sale: Sale): void {
    this.pos.refundSale(sale.id, 'Customer return').subscribe(() => {
      this.sales.update((list) => list.map((s) => (s.id === sale.id ? { ...s, status: 'refunded' as const } : s)));
      this.feedback.set(`Invoice ${sale.invoice_no} refunded and stock restored.`);
    });
  }

  formatPermLabel(perm: string): string {
    if (perm === '*') return 'All Modules';
    return perm.replace('module.', '').toUpperCase();
  }

  title(): string {
    const map: Record<string, string> = {
      invoices: 'Sales & Invoices',
      'online-store': 'Online Storefront',
      delivery: 'Delivery & Riders',
      purchases: 'Purchases & Suppliers',
      'staff-hr': 'Users, Roles & HR',
      accounting: 'Finance & Expenses',
    };
    return map[this.section()] ?? 'Workspace';
  }

  subtitle(): string {
    const map: Record<string, string> = {
      invoices: 'View receipts, manage returns, and track sales invoices.',
      'online-store': 'Manage your online catalog and storefront orders.',
      delivery: 'Assign riders, delivery zones, and dispatch tracking.',
      purchases: 'Create purchase orders, manage suppliers, and branch transfers.',
      'staff-hr': 'Create users, assign roles, control per-module access rights, and manage shifts.',
      accounting: 'Track operating expenses, cashflow, and ledger balances.',
    };
    return map[this.section()] ?? '';
  }

  tabs(): Array<{ key: string; label: string }> {
    const map: Record<string, Array<{ key: string; label: string }>> = {
      invoices: [{ key: 'all', label: 'All Invoices' }, { key: 'returns', label: 'Refunded' }],
      'online-store': [{ key: 'orders', label: 'Online Orders' }, { key: 'themes', label: 'Storefront Status' }],
      delivery: [{ key: 'dispatch', label: 'Live Dispatch' }, { key: 'riders', label: 'Active Riders' }],
      purchases: [{ key: 'po', label: 'Purchase Orders' }, { key: 'suppliers', label: 'Suppliers' }, { key: 'transfers', label: 'Branch Transfers' }],
      'staff-hr': [{ key: 'team', label: 'Users & Module Rights' }, { key: 'attendance', label: 'Shifts & Attendance' }],
      accounting: [{ key: 'expenses', label: 'Operating Expenses' }, { key: 'ledger', label: 'Summary Ledger' }],
    };
    return map[this.section()] ?? [];
  }
}
