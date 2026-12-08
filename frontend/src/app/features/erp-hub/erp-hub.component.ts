import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { ApprovalService, AuthService, SyncService } from '../../core/services';
import { ERP_MODULES, ErpModuleDefinition } from '../../core/models';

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

  // Strictly show ONLY modules this user has accessibility rights for
  readonly allowedModules = computed<ErpModuleDefinition[]>(() =>
    ERP_MODULES.filter((mod) => this.auth.canAccessModule(mod.key))
  );

  ngOnInit(): void {
    if (this.auth.canAccessModule('approvals')) {
      this.approvals.getApprovals('pending').subscribe();
    }
    if (this.auth.canAccessModule('sync')) {
      this.sync.getStatus().subscribe();
    }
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
