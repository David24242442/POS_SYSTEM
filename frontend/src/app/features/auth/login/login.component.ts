import { Component, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService } from '../../../core/services';

@Component({
  selector: 'zyra-login',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  templateUrl: './login.component.html',
  styleUrl: './login.component.scss',
})
export class LoginComponent {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  email = 'manager@zyrapos.local';
  password = 'password123';
  rememberMe = true;

  readonly showPassword = signal(false);
  readonly loading = signal(false);
  readonly errorMessage = signal('');
  readonly activeSlide = signal(0);

  readonly slides = [
    {
      badge: 'Manager-Gated Central ERP',
      title: 'Enhanced Security & Dual-DB Integrity',
      desc: 'Every branch inventory change and EOD/EOW/EOM/EOY sales closing is verified by a Manager before syncing from MySQL Terminal into PostgreSQL Central.',
    },
    {
      badge: 'Modular ERP + Zyra POS',
      title: 'One Unified Command Hub',
      desc: 'Launch Zyra POS, Inventory, Purchasing, HR, Tills, Finance, and Real-Time Sync from a single role-secured ERP workspace.',
    },
    {
      badge: 'Tamper-Evident Audit Chain',
      title: 'SHA-256 Verified Operations',
      desc: 'Role-based permissions, manager PIN approvals, and cryptographic audit trails protect every till and warehouse transaction.',
    },
  ];

  submit(): void {
    if (!this.email.trim() || !this.password) {
      this.errorMessage.set('Please enter both your email address and password.');
      return;
    }

    this.loading.set(true);
    this.errorMessage.set('');

    this.auth.login(this.email.trim(), this.password).subscribe({
      next: () => {
        this.loading.set(false);
        this.router.navigateByUrl('/erp');
      },
      error: (err) => {
        this.loading.set(false);
        this.errorMessage.set(err?.error?.message || 'Invalid credentials. Try owner@, manager@, or cashier@zyrapos.local with password123.');
      },
    });
  }

  quickLogin(role: 'owner' | 'manager' | 'cashier'): void {
    this.email = `${role}@zyrapos.local`;
    this.password = 'password123';
    this.submit();
  }
}
