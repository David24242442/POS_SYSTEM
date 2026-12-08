import { Routes } from '@angular/router';

export const routes: Routes = [
  { path: '', redirectTo: 'dashboard', pathMatch: 'full' },
  {
    path: 'dashboard',
    loadComponent: () => import('./features/dashboard/dashboard.component').then((m) => m.DashboardComponent),
  },
  {
    path: 'pos',
    loadComponent: () => import('./features/pos-terminal/pos-terminal.component').then((m) => m.PosTerminalComponent),
  },
  {
    path: 'invoices',
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'invoices' },
  },
  {
    path: 'floor',
    loadComponent: () => import('./features/floor-terminal/floor-terminal.component').then((m) => m.FloorTerminalComponent),
  },
  {
    path: 'online-store',
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'online-store' },
  },
  {
    path: 'delivery',
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'delivery' },
  },
  {
    path: 'inventory',
    loadComponent: () => import('./features/inventory/inventory.component').then((m) => m.InventoryComponent),
  },
  {
    path: 'purchases',
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'purchases' },
  },
  {
    path: 'customers',
    loadComponent: () => import('./features/customers/customers.component').then((m) => m.CustomersComponent),
  },
  {
    path: 'staff-hr',
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'staff-hr' },
  },
  {
    path: 'accounting',
    loadComponent: () => import('./features/operations/operations-hub.component').then((m) => m.OperationsHubComponent),
    data: { section: 'accounting' },
  },
  {
    path: 'reports',
    loadComponent: () => import('./features/reports/reports.component').then((m) => m.ReportsComponent),
  },
  {
    path: 'sync',
    loadComponent: () => import('./features/sync-center/sync-center.component').then((m) => m.SyncCenterComponent),
  },
  {
    path: 'settings',
    loadComponent: () => import('./features/settings/settings.component').then((m) => m.SettingsComponent),
  },
  { path: '**', redirectTo: 'dashboard' },
];
