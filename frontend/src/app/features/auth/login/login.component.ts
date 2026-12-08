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

  username = '';
  password = '';
  rememberMe = true;

  readonly showPassword = signal(false);
  readonly loading = signal(false);
  readonly errorMessage = signal('');
  readonly activeSlide = signal(0);

  readonly slides = [
    {
      title: 'Unified ERP & POS',
      desc: 'Sales, inventory, tills, and branch operations in one clean workspace.',
    },
    {
      title: 'Manager Approvals',
      desc: 'Review stock updates and shift closings before publishing to Head Office.',
    },
    {
      title: 'Built for Growth',
      desc: 'Fast checkout, real-time insights, and effortless multi-branch control.',
    },
  ];

  submit(): void {
    if (!this.username.trim() || !this.password) {
      this.errorMessage.set('Please enter your username and password.');
      return;
    }

    this.loading.set(true);
    this.errorMessage.set('');

    this.auth.login(this.username.trim(), this.password).subscribe({
      next: () => {
        this.loading.set(false);
        this.auth.triggerSplash('Welcome to ADOM…', 900);
        this.router.navigateByUrl('/erp');
      },
      error: (err) => {
        this.loading.set(false);
        this.errorMessage.set(err?.error?.message || 'Invalid username or password.');
      },
    });
  }
}
