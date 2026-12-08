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
    { key: 'pos', title: 'ADOM POS', subtitle: 'Checkout & receipts', icon: '▣', route: '/pos', accent: '', featured: true },
    { key: 'approvals', title: 'APPROVALS', subtitle: 'Manager review queue', icon: '✔', route: '/approvals', accent: 'bg-[#157A75]/15 text-[#157A75]', badgeType: 'approvals' },
    { key: 'tills', title: 'TILLS & CLOSING', subtitle: 'Daily, weekly & monthly', icon: '◷', route: '/tills', accent: 'bg-[#E9AB2D]/20 text-[#9a6b0d]' },
    { key: 'inventory', title: 'INVENTORY', subtitle: 'Products & stock', icon: '◧', route: '/inventory', accent: 'bg-[#C94B2A]/15 text-[#C94B2A]' },

    { key: 'sales', title: 'SALES', subtitle: 'Invoices & returns', icon: '▤', route: '/invoices', accent: 'bg-[#0D2137]/10 text-[#0D2137]' },
    { key: 'purchase', title: 'PURCHASES', subtitle: 'Suppliers & orders', icon: '⬒', route: '/purchases', accent: 'bg-[#E9AB2D]/15 text-[#9a6b0d]' },
    { key: 'finance', title: 'FINANCE', subtitle: 'Expenses & accounts', icon: '◩', route: '/accounting', accent: 'bg-[#157A75]/15 text-[#157A75]' },
    { key: 'hr', title: 'HR & PAYROLL', subtitle: 'Staff & shifts', icon: '◉', route: '/staff-hr', accent: 'bg-[#C94B2A]/15 text-[#C94B2A]' },

    { key: 'users', title: 'USERS & ROLES', subtitle: 'Access & permissions', icon: '🛡', route: '/staff-hr', accent: 'bg-[#0D2137]/10 text-[#0D2137]' },
    { key: 'customers', title: 'CUSTOMERS', subtitle: 'Wallets & credit', icon: '◎', route: '/customers', accent: 'bg-[#157A75]/15 text-[#157A75]' },
    { key: 'online', title: 'ONLINE STORE', subtitle: 'Web catalog', icon: '◈', route: '/online-store', accent: 'bg-[#E9AB2D]/15 text-[#9a6b0d]' },
    { key: 'delivery', title: 'DELIVERY', subtitle: 'Dispatch & riders', icon: '➤', route: '/delivery', accent: 'bg-[#C94B2A]/15 text-[#C94B2A]' },

    { key: 'reports', title: 'REPORTS', subtitle: 'Analytics & audit', icon: '▥', route: '/reports', accent: 'bg-[#0D2137]/10 text-[#0D2137]' },
    { key: 'sync', title: 'HEAD OFFICE SYNC', subtitle: 'Branch updates', icon: '⇄', route: '/sync', accent: 'bg-[#157A75]/15 text-[#157A75]', badgeType: 'sync' },
    { key: 'floor', title: 'FLOOR & TABLES', subtitle: 'Service layout', icon: '⊞', route: '/floor', accent: 'bg-[#E9AB2D]/15 text-[#9a6b0d]' },
    { key: 'settings', title: 'SETTINGS', subtitle: 'Store & printers', icon: '⚙', route: '/settings', accent: 'bg-slate-100 text-slate-700' },
  ];

  ngOnInit(): void {
    this.approvals.getApprovals('pending').subscribe();
    this.sync.getStatus().subscribe();
  }

  switchRole(role: 'owner' | 'manager' | 'cashier'): void {
    this.auth.switchRole(role);
  }

  submitChangePassword(): void {
    if (!this.currentPassword || this.newPassword.length < 6 || this.newPassword !== this.confirmPassword) {
      this.passwordFeedback.set('Please verify your current and new passwords.');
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
