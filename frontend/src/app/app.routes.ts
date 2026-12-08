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
    path: 'floor',
    loadComponent: () => import('./features/floor-terminal/floor-terminal.component').then((m) => m.FloorTerminalComponent),
  },
  {
    path: 'inventory',
    loadComponent: () => import('./features/inventory/inventory.component').then((m) => m.InventoryComponent),
  },
  {
    path: 'customers',
    loadComponent: () => import('./features/customers/customers.component').then((m) => m.CustomersComponent),
  },
  {
    path: 'sync',
    loadComponent: () => import('./features/sync-center/sync-center.component').then((m) => m.SyncCenterComponent),
  },
  {
    path: 'reports',
    loadComponent: () => import('./features/reports/reports.component').then((m) => m.ReportsComponent),
  },
  {
    path: 'settings',
    loadComponent: () => import('./features/settings/settings.component').then((m) => m.SettingsComponent),
  },
  { path: '**', redirectTo: 'dashboard' },
];
