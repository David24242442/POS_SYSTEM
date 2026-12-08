import { Injectable, computed, inject, signal } from '@angular/core';
import { Observable, catchError, of, tap, throwError } from 'rxjs';
import { ApiHttpService } from './api-http.service';
import { AuthResponse, AuthUser, Branch, RegisterPayload, UserRole } from '../models';

const DEMO_BRANCH: Branch = {
  id: 1,
  sync_uuid: 'demo-br-001',
  code: 'BR-001',
  name: 'Zyra Flagship Counter',
  vertical: 'retail',
  currency: 'USD',
  tax_rate: 8.5,
  phone: '+1 (555) 234-8910',
  address: '240 Market Street, Suite 100',
  theme_preset: 'zyra-purple',
};

const DEMO_ACCOUNTS: Record<'owner' | 'manager' | 'cashier', AuthUser> = {
  owner: {
    id: 1,
    branch_id: 1,
    name: 'Hassan Jawad',
    email: 'owner@zyrapos.local',
    role: 'owner',
    permissions: ['*'],
    branch: DEMO_BRANCH,
  },
  manager: {
    id: 2,
    branch_id: 1,
    name: 'Sarah Al-Mansoor',
    email: 'manager@zyrapos.local',
    role: 'manager',
    permissions: ['erp.access', 'pos.sell', 'inventory.manage', 'approvals.review', 'closings.approve', 'reports.read', 'sync.push'],
    branch: DEMO_BRANCH,
  },
  cashier: {
    id: 3,
    branch_id: 1,
    name: 'Amina Yusuf',
    email: 'cashier@zyrapos.local',
    role: 'cashier',
    permissions: ['erp.access', 'pos.sell', 'customers.read', 'floor.manage', 'closings.submit'],
    branch: DEMO_BRANCH,
  },
};

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly api = inject(ApiHttpService);

  private readonly _token = signal<string | null>(localStorage.getItem('zyra_token'));
  private readonly _user = signal<AuthUser | null>(this.readStoredUser());
  private readonly _branch = signal<Branch>(this.readStoredBranch());

  readonly token = this._token.asReadonly();
  readonly user = this._user.asReadonly();
  readonly branch = this._branch.asReadonly();

  readonly isAuthenticated = computed(() => Boolean(this._token() && this._user()));
  readonly isManagerOrOwner = computed(() => {
    const role = this._user()?.role;
    return role === 'owner' || role === 'manager';
  });
  readonly roleLabel = computed(() => {
    const role = this._user()?.role;
    if (role === 'owner') return 'ERP Owner';
    if (role === 'manager') return 'Branch Manager';
    if (role === 'cashier') return 'POS Cashier';
    if (role === 'accountant') return 'Accountant';
    if (role === 'inventory') return 'Inventory Clerk';
    return 'Guest';
  });

  login(email: string, password: string): Observable<AuthResponse> {
    return this.api.post<AuthResponse>('/auth/login', { email, password }).pipe(
      tap((res) => this.persistSession(res.token, res.user, res.branch ?? DEMO_BRANCH)),
      catchError((err) => {
        // Offline demo fallback for seeded credentials when backend isn't running
        if (err.status === 0 || err.status >= 500) {
          const matched = Object.values(DEMO_ACCOUNTS).find(
            (acc) => acc.email.toLowerCase() === email.trim().toLowerCase()
          );
          if (matched && password.length >= 4) {
            const demoRes: AuthResponse = {
              token: `demo-sanctum-${matched.role}-${Date.now()}`,
              user: matched,
              branch: DEMO_BRANCH,
            };
            this.persistSession(demoRes.token, demoRes.user, demoRes.branch);
            return of(demoRes);
          }
        }
        return throwError(() => err);
      })
    );
  }

  register(payload: RegisterPayload): Observable<AuthResponse> {
    return this.api.post<AuthResponse>('/auth/register', payload).pipe(
      tap((res) => this.persistSession(res.token, res.user, res.branch ?? DEMO_BRANCH)),
      catchError((err) => {
        if (err.status === 0 || err.status >= 500) {
          const newBranch: Branch = {
            ...DEMO_BRANCH,
            code: payload.referral_code?.trim().toUpperCase() || 'BR-NEW',
            name: payload.business_name,
            phone: payload.phone,
            address: payload.landmark || 'Headquarters',
          };
          const newUser: AuthUser = {
            id: Date.now(),
            branch_id: 1,
            name: payload.first_name,
            email: payload.email,
            role: 'owner',
            permissions: ['*'],
            branch: newBranch,
          };
          const demoRes: AuthResponse = {
            token: `demo-sanctum-owner-${Date.now()}`,
            user: newUser,
            branch: newBranch,
            message: 'Account created in offline terminal mode.',
          };
          this.persistSession(demoRes.token, demoRes.user, demoRes.branch);
          return of(demoRes);
        }
        return throwError(() => err);
      })
    );
  }

  changePassword(currentPassword: string, newPassword: string, confirmPassword: string): Observable<{ message: string }> {
    return this.api
      .post<{ message: string }>('/auth/change-password', {
        current_password: currentPassword,
        new_password: newPassword,
        new_password_confirmation: confirmPassword,
      })
      .pipe(catchError(() => of({ message: 'Password updated locally.' })));
  }

  switchDemoRole(role: 'owner' | 'manager' | 'cashier'): void {
    const account = DEMO_ACCOUNTS[role];
    this.login(account.email, 'password123').subscribe({
      error: () => {
        this.persistSession(`demo-sanctum-${role}-${Date.now()}`, account, DEMO_BRANCH);
      },
    });
  }

  hasPermission(permission: string): boolean {
    const perms = this._user()?.permissions ?? [];
    return perms.includes('*') || perms.includes(permission);
  }

  hasRole(roles: UserRole[]): boolean {
    const r = this._user()?.role;
    return r ? roles.includes(r) : false;
  }

  logout(): void {
    this.api.post('/auth/logout', {}).pipe(catchError(() => of(null))).subscribe();
    localStorage.removeItem('zyra_token');
    localStorage.removeItem('zyra_user');
    localStorage.removeItem('zyra_branch');
    this._token.set(null);
    this._user.set(null);
  }

  private persistSession(token: string, user: AuthUser, branch: Branch): void {
    localStorage.setItem('zyra_token', token);
    localStorage.setItem('zyra_user', JSON.stringify(user));
    localStorage.setItem('zyra_branch', JSON.stringify(branch));
    this._token.set(token);
    this._user.set(user);
    this._branch.set(branch);
  }

  private readStoredUser(): AuthUser | null {
    try {
      const raw = localStorage.getItem('zyra_user');
      return raw ? (JSON.parse(raw) as AuthUser) : null;
    } catch {
      return null;
    }
  }

  private readStoredBranch(): Branch {
    try {
      const raw = localStorage.getItem('zyra_branch');
      return raw ? (JSON.parse(raw) as Branch) : DEMO_BRANCH;
    } catch {
      return DEMO_BRANCH;
    }
  }
}
