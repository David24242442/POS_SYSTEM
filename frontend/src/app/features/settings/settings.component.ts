import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService, OperationsService, ThemeService, VERTICAL_CATALOG } from '../../core/services';
import { BrandPreset } from '../../core/models';
import { AdomSpinnerComponent } from '../../shared/components/adom-spinner/adom-spinner.component';

@Component({
  selector: 'zyra-settings',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink, AdomSpinnerComponent],
  templateUrl: './settings.component.html',
  styleUrl: './settings.component.scss',
})
export class SettingsComponent implements OnInit {
  readonly theme = inject(ThemeService);
  readonly auth = inject(AuthService);
  private readonly ops = inject(OperationsService);
  private readonly router = inject(Router);

  readonly savedMsg = signal<string>('');
  readonly showPasswordModal = signal<boolean>(false);
  readonly savingPassword = signal<boolean>(false);
  readonly passwordFeedback = signal<string>('');
  readonly passwordError = signal<string>('');

  currentPassword = '';
  newPassword = '';
  confirmPassword = '';

  storeSettings: Record<string, string> = {
    store_name: 'Signature Flagship Store',
    currency_symbol: 'GH₵',
    printer_width: '80mm',
    language: 'en',
    receipt_header: 'Signature POS · OFFICIAL RECEIPT',
    receipt_footer: 'Thank you for shopping with Signature!',
  };

  readonly presets: Array<{ key: BrandPreset; label: string; hex: string }> = [
    { key: 'adom-brand', label: 'Signature Deep Navy', hex: '#0D2137' },
    { key: 'emerald-market', label: 'Signature Teal', hex: '#157A75' },
    { key: 'orchid-rose', label: 'Signature Terracotta', hex: '#C94B2A' },
    { key: 'adom-gold', label: 'Signature Amber Gold', hex: '#E9AB2D' },
    { key: 'indigo-soft', label: 'Royal Indigo', hex: '#4F46E5' },
  ];

  readonly verticalList = Object.values(VERTICAL_CATALOG);

  ngOnInit(): void {
    this.ops.getSettings().subscribe((r) => {
      this.storeSettings = { ...this.storeSettings, ...r.settings };
    });
  }

  openPasswordModal(): void {
    this.passwordError.set('');
    this.passwordFeedback.set('');
    this.currentPassword = '';
    this.newPassword = '';
    this.confirmPassword = '';
    this.showPasswordModal.set(true);
  }

  submitChangePassword(): void {
    this.passwordError.set('');
    this.passwordFeedback.set('');
    if (!this.currentPassword) {
      this.passwordError.set('Please enter your current password.');
      return;
    }
    if (!this.newPassword || this.newPassword.length < 6) {
      this.passwordError.set('New password must be at least 6 characters.');
      return;
    }
    if (this.newPassword !== this.confirmPassword) {
      this.passwordError.set('New password and confirmation do not match.');
      return;
    }

    this.savingPassword.set(true);
    this.auth.changePassword(this.currentPassword, this.newPassword, this.confirmPassword).subscribe({
      next: (res) => {
        this.savingPassword.set(false);
        this.passwordFeedback.set(res.message || 'Password updated successfully.');
        this.currentPassword = '';
        this.newPassword = '';
        this.confirmPassword = '';
        setTimeout(() => {
          this.showPasswordModal.set(false);
          this.passwordFeedback.set('');
        }, 1200);
      },
      error: (err) => {
        this.savingPassword.set(false);
        this.passwordError.set(err?.error?.message || 'Unable to update password. Verify your current password.');
      },
    });
  }

  signOut(): void {
    this.auth.logout();
    this.router.navigateByUrl('/login');
  }

  saveStoreSettings(): void {
    this.ops.saveSettings(this.storeSettings).subscribe(() => {
      this.savedMsg.set('Saved ✓');
      setTimeout(() => this.savedMsg.set(''), 2000);
    });
  }
}
