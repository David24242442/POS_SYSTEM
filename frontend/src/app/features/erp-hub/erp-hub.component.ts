import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { ApprovalService, AuthService, SyncService } from '../../core/services';

interface ErpTile {
  key: string;
  title: string;
  subtitle: string;
  icon: string;
  route: string;
  accent: string;
  featured?: boolean;
  badgeType?: 'approvals' | 'sync';
}

@Component({
  selector: 'zyra-erp-hub',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  templateUrl: './erp-hub.component.html',
  styleUrl: './erp-hub.component.scss',
})
export class ErpHubComponent implements OnInit {
  readonly auth = inject(AuthService);
  readonly approvals = inject(ApprovalService);
  readonly sync = inject(SyncService);
  private readonly router = inject(Router);

  readonly showPasswordModal = signal(false);
  readonly passwordFeedback = signal('');

  currentPassword = '';
  newPassword = '';
  confirmPassword = '';

  readonly tiles: ErpTile[] = [
    { key: 'pos', title: 'ZYRA POS', subtitle: 'Checkout, Held Carts & Thermal', icon: '▣', route: '/pos', accent: 'from-purple-600 to-violet-600 text-white', featured: true },
    { key: 'approvals', title: 'MANAGER APPROVALS', subtitle: 'Verify Before PostgreSQL Sync', icon: '✔', route: '/approvals', accent: 'bg-purple-100 text-purple-700', badgeType: 'approvals' },
    { key: 'tills', title: 'TILLS & CLOSINGS', subtitle: 'EOD · EOW · EOM · EOY', icon: '◷', route: '/tills', accent: 'bg-violet-100 text-violet-700' },
    { key: 'inventory', title: 'INVENTORY', subtitle: 'Catalog, Variants & Approval Send', icon: '◧', route: '/inventory', accent: 'bg-indigo-100 text-indigo-700' },

    { key: 'sales', title: 'SALES & INVOICES', subtitle: 'Invoices, Refunds & PDFs', icon: '▤', route: '/invoices', accent: 'bg-purple-50 text-purple-700' },
    { key: 'purchase', title: 'PURCHASE', subtitle: 'Suppliers & Purchase Orders', icon: '⬒', route: '/purchases', accent: 'bg-fuchsia-50 text-fuchsia-700' },
    { key: 'finance', title: 'FINANCE', subtitle: 'Accounting, Ledger & Expenses', icon: '◩', route: '/accounting', accent: 'bg-violet-50 text-violet-700' },
    { key: 'hr', title: 'HR & PAYROLL', subtitle: 'Staff Directory & Shifts', icon: '◉', route: '/staff-hr', accent: 'bg-indigo-50 text-indigo-700' },

    { key: 'users', title: 'USERS & RBAC', subtitle: 'Roles, PINs & Permissions', icon: '🛡', route: '/staff-hr', accent: 'bg-purple-50 text-purple-700' },
    { key: 'customers', title: 'CUSTOMERS', subtitle: 'CRM, Wallets & Khata Credit', icon: '◎', route: '/customers', accent: 'bg-violet-50 text-violet-700' },
    { key: 'online', title: 'ONLINE STORE', subtitle: 'Web Catalog & Storefront', icon: '◈', route: '/online-store', accent: 'bg-fuchsia-50 text-fuchsia-700' },
    { key: 'delivery', title: 'DELIVERY', subtitle: 'Riders & Dispatch Tracking', icon: '➤', route: '/delivery', accent: 'bg-indigo-50 text-indigo-700' },

    { key: 'reports', title: 'REPORTS & EIS', subtitle: 'Executive Analytics & Audit', icon: '▥', route: '/reports', accent: 'bg-purple-50 text-purple-700' },
    { key: 'sync', title: 'DB SYNC HUB', subtitle: 'MySQL Terminal ⇄ Central PG', icon: '⇄', route: '/sync', accent: 'bg-violet-100 text-violet-700', badgeType: 'sync' },
    { key: 'floor', title: 'FLOOR & TABLES', subtitle: 'Tables, Chairs & Terminals', icon: '⊞', route: '/floor', accent: 'bg-purple-50 text-purple-700' },
    { key: 'settings', title: 'SETTINGS', subtitle: 'Branches, Tax & Printers', icon: '⚙', route: '/settings', accent: 'bg-slate-100 text-slate-700' },
  ];

  ngOnInit(): void {
    this.approvals.getApprovals('pending').subscribe();
    this.sync.getStatus().subscribe();
  }

  switchRole(role: 'owner' | 'manager' | 'cashier'): void {
    this.auth.switchDemoRole(role);
  }

  submitChangePassword(): void {
    if (!this.currentPassword || this.newPassword.length < 6 || this.newPassword !== this.confirmPassword) {
      this.passwordFeedback.set('Check your current password and ensure the new password matches (min 6 chars).');
      return;
    }
    this.auth.changePassword(this.currentPassword, this.newPassword, this.confirmPassword).subscribe((res) => {
      this.passwordFeedback.set(res.message);
      this.currentPassword = '';
      this.newPassword = '';
      this.confirmPassword = '';
      setTimeout(() => {
        this.showPasswordModal.set(false);
        this.passwordFeedback.set('');
      }, 1200);
    });
  }

  signOut(): void {
    this.auth.logout();
    this.router.navigateByUrl('/login');
  }
}
