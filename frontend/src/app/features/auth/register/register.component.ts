import { Component, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { AuthService } from '../../../core/services';

@Component({
  selector: 'zyra-register',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  templateUrl: './register.component.html',
  styleUrl: './register.component.scss',
})
export class RegisterComponent {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  businessName = '';
  firstName = '';
  username = '';
  phone = '';
  email = '';
  landmark = '';
  password = '';
  confirmPassword = '';
  referralCode = '';
  acceptTerms = true;

  readonly showPassword = signal(false);
  readonly loading = signal(false);
  readonly errorMessage = signal('');

  submit(): void {
    if (!this.businessName.trim() || !this.firstName.trim() || !this.phone.trim() || !this.email.trim()) {
      this.errorMessage.set('Please complete all required fields.');
      return;
    }
    if (this.password.length < 6) {
      this.errorMessage.set('Password must be at least 6 characters.');
      return;
    }
    if (this.password !== this.confirmPassword) {
      this.errorMessage.set('Passwords do not match.');
      return;
    }
    if (!this.acceptTerms) {
      this.errorMessage.set('Please accept the Terms & Conditions.');
      return;
    }

    this.loading.set(true);
    this.errorMessage.set('');

    this.auth
      .register({
        business_name: this.businessName.trim(),
        first_name: this.firstName.trim(),
        username: this.username.trim() || undefined,
        phone: this.phone.trim(),
        email: this.email.trim(),
        landmark: this.landmark.trim() || undefined,
        password: this.password,
        password_confirmation: this.confirmPassword,
        referral_code: this.referralCode.trim() || undefined,
      })
      .subscribe({
        next: () => {
          this.loading.set(false);
          this.auth.triggerSplash('Setting up your workspace…', 950);
          this.router.navigateByUrl('/erp');
        },
        error: (err) => {
          this.loading.set(false);
          this.errorMessage.set(err?.error?.message || 'Unable to create account. Please check your details.');
        },
      });
  }
}
