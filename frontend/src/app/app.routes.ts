import { Routes } from '@angular/router';
import { authGuard, guestGuard } from './core/guards/auth.guard';

export const routes: Routes = [
  { path: '', redirectTo: 'erp', pathMatch: 'full' },

  // Public Authentication Routes
  {
    path: 'login',
    canActivate: [guestGuard],
    loadComponent: () => import('./features/auth/login/login.component').then((m) => m.LoginComponent),
  },
  {
    path: 'register',
    canActivate: [guestGuard],
    loadComponent: () => import('./features/auth/register/register.component').then((m) => m.RegisterComponent),
  },

  // Protected Master ERP Launcher & Governance Modules
  {
    path: 'erp',
    canActivate: [authGuard],
    loadComponent: () => import('./features/erp-hub/erp-hub.component').then((m) => m.ErpHubComponent),
  },
  {
    path: 'approvals',
    canActivate: [authGuard],
    loadComponent: () => import('./features/approvals/approvals.component').then((m) => m.ApprovalsComponent),
  },
  {
    path: 'tills',
    canActivate: [authGuard],
    loadComponent: () => import('./features/tills/tills.component').then((m) => m.TillsComponent),
  },

  // Protected ERP Operational Tabs (including Zyra POS)
  {
    path: 'dashboard',
    canActivate: [authGuard],
    loadComponent: () => import('./features/dashboard/dashboard.component').then((m) => m.DashboardComponent),
  },
  {
    path: 'pos',
    canActivate: [authGuard],
    loadComponent: () => import('./features/pos-terminal/pos-terminal.component').then((m) => m.PosTerminalComponent),
  },
  {
    path: 'invoices',
    canActivate: [authGuard],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'invoices' },
  },
  {
    path: 'floor',
    canActivate: [authGuard],
    loadComponent: () => import('./features/floor-terminal/floor-terminal.component').then((m) => m.FloorTerminalComponent),
  },
  {
    path: 'online-store',
    canActivate: [authGuard],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'online-store' },
  },
  {
    path: 'delivery',
    canActivate: [authGuard],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'delivery' },
  },
  {
    path: 'inventory',
    canActivate: [authGuard],
    loadComponent: () => import('./features/inventory/inventory.component').then((m) => m.InventoryComponent),
  },
  {
    path: 'purchases',
    canActivate: [authGuard],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'purchases' },
  },
  {
    path: 'customers',
    canActivate: [authGuard],
    loadComponent: () => import('./features/customers/customers.component').then((m) => m.CustomersComponent),
  },
  {
    path: 'staff-hr',
    canActivate: [authGuard],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'staff-hr' },
  },
  {
    path: 'accounting',
    canActivate: [authGuard],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'accounting' },
  },
  {
    path: 'reports',
    canActivate: [authGuard],
    loadComponent: () => import('./features/reports/reports.component').then((m) => m.ReportsComponent),
  },
  {
    path: 'sync',
    canActivate: [authGuard],
    loadComponent: () => import('./features/sync-center/sync-center.component').then((m) => m.SyncCenterComponent),
  },
  {
    path: 'settings',
    canActivate: [authGuard],
    loadComponent: () => import('./features/settings/settings.component').then((m) => m.SettingsComponent),
  },
  { path: '**', redirectTo: 'erp' },
];
