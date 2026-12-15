import { Routes } from '@angular/router';
import { authGuard, guestGuard, moduleGuard } from './core/guards/auth.guard';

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

  // Master ERP Launcher Home (Default Landing — No Sidebar)
  {
    path: 'erp',
    canActivate: [authGuard],
    loadComponent: () => import('./features/erp-hub/erp-hub.component').then((m) => m.ErpHubComponent),
  },

  // Module-Scoped & Role-Guarded Routes
  {
    path: 'pos',
    canActivate: [moduleGuard('pos')],
    loadComponent: () => import('./features/pos-terminal/pos-terminal.component').then((m) => m.PosTerminalComponent),
  },
  {
    path: 'floor',
    canActivate: [moduleGuard('pos')],
    loadComponent: () => import('./features/floor-terminal/floor-terminal.component').then((m) => m.FloorTerminalComponent),
  },
  {
    path: 'approvals',
    canActivate: [moduleGuard('approvals')],
    loadComponent: () => import('./features/approvals/approvals.component').then((m) => m.ApprovalsComponent),
  },
  {
    path: 'tills',
    canActivate: [moduleGuard('tills')],
    loadComponent: () => import('./features/tills/tills.component').then((m) => m.TillsComponent),
  },
  {
    path: 'dashboard',
    canActivate: [moduleGuard('sales')],
    loadComponent: () => import('./features/dashboard/dashboard.component').then((m) => m.DashboardComponent),
  },
  {
    path: 'invoices',
    canActivate: [moduleGuard('sales')],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'invoices' },
  },
  {
    path: 'online-store',
    canActivate: [moduleGuard('sales')],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'online-store' },
  },
  {
    path: 'delivery',
    canActivate: [moduleGuard('sales')],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'delivery' },
  },
  {
    path: 'inventory',
    canActivate: [moduleGuard('inventory')],
    loadComponent: () => import('./features/inventory/inventory.component').then((m) => m.InventoryComponent),
  },
  {
    path: 'inventory/stocktake',
    canActivate: [moduleGuard('inventory')],
    loadComponent: () => import('./features/stocktake/stocktake.component').then((m) => m.StocktakeComponent),
  },
  {
    path: 'purchases',
    canActivate: [moduleGuard('purchases')],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'purchases' },
  },
  {
    path: 'customers',
    canActivate: [moduleGuard('customers')],
    loadComponent: () => import('./features/customers/customers.component').then((m) => m.CustomersComponent),
  },
  {
    path: 'customers/sms',
    canActivate: [moduleGuard('customers')],
    loadComponent: () => import('./features/sms-broadcast/sms-broadcast.component').then((m) => m.SmsBroadcastComponent),
  },
  {
    path: 'staff-hr',
    canActivate: [moduleGuard('hr')],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'staff-hr' },
  },
  {
    path: 'hr/payroll',
    canActivate: [moduleGuard('hr')],
    loadComponent: () => import('./features/payroll/payroll.component').then((m) => m.PayrollComponent),
  },
  {
    path: 'accounting',
    canActivate: [moduleGuard('finance')],
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'accounting' },
  },
  {
    path: 'accounting/petty-cash',
    canActivate: [moduleGuard('finance')],
    loadComponent: () => import('./features/petty-cash/petty-cash.component').then((m) => m.PettyCashComponent),
  },
  {
    path: 'reports',
    canActivate: [moduleGuard('reports')],
    loadComponent: () => import('./features/reports/reports.component').then((m) => m.ReportsComponent),
  },
  {
    path: 'sync',
    canActivate: [moduleGuard('sync')],
    loadComponent: () => import('./features/sync-center/sync-center.component').then((m) => m.SyncCenterComponent),
  },
  {
    path: 'settings',
    canActivate: [moduleGuard('settings')],
    loadComponent: () => import('./features/settings/settings.component').then((m) => m.SettingsComponent),
  },
  { path: '**', redirectTo: 'erp' },
];
