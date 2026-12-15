export type ErpModuleKey =
  | 'pos'
  | 'approvals'
  | 'tills'
  | 'inventory'
  | 'sales'
  | 'purchases'
  | 'finance'
  | 'hr'
  | 'customers'
  | 'reports'
  | 'sync'
  | 'settings';

export interface ModuleTabLink {
  label: string;
  shortLabel: string;
  icon: string;
  route: string;
  badgeType?: 'approvals' | 'sync';
}

export interface ErpModuleDefinition {
  key: ErpModuleKey;
  permission: string;
  title: string;
  subtitle: string;
  icon: string;
  entryRoute: string;
  accent: string;
  featured?: boolean;
  badgeType?: 'approvals' | 'sync';
  routes: string[];
  tabs: ModuleTabLink[];
}

export const ERP_MODULES: ErpModuleDefinition[] = [
  {
    key: 'pos',
    permission: 'module.pos',
    title: 'Signature POS',
    subtitle: 'Counter checkout, scanner & floor',
    icon: '▣',
    entryRoute: '/pos',
    accent: '',
    featured: true,
    routes: ['/pos', '/floor'],
    tabs: [
      { label: 'Counter POS', shortLabel: 'POS', icon: '▣', route: '/pos' },
      { label: 'Floor & Tables', shortLabel: 'Floor', icon: '⊞', route: '/floor' },
    ],
  },
  {
    key: 'sales',
    permission: 'module.sales',
    title: 'SALES',
    subtitle: 'Invoices, storefront & delivery',
    icon: '▤',
    entryRoute: '/invoices',
    accent: 'bg-brand-100 text-brand-700',
    routes: ['/invoices', '/online-store', '/delivery', '/dashboard'],
    tabs: [
      { label: 'Invoices & Returns', shortLabel: 'Invoices', icon: '▤', route: '/invoices' },
      { label: 'Online Store', shortLabel: 'Store', icon: '◈', route: '/online-store' },
      { label: 'Delivery & Riders', shortLabel: 'Delivery', icon: '➤', route: '/delivery' },
      { label: 'Sales Overview', shortLabel: 'Overview', icon: '◫', route: '/dashboard' },
    ],
  },
  {
    key: 'tills',
    permission: 'module.tills',
    title: 'TILLS & CLOSING',
    subtitle: 'EOD · EOW · EOM · EOY',
    icon: '◷',
    entryRoute: '/tills',
    accent: 'bg-[#E9AB2D]/20 text-[#9a6b0d]',
    routes: ['/tills'],
    tabs: [
      { label: 'Tills & Closings', shortLabel: 'Closings', icon: '◷', route: '/tills' },
    ],
  },
  {
    key: 'inventory',
    permission: 'module.inventory',
    title: 'INVENTORY',
    subtitle: 'Catalog, stocktake & bulk import',
    icon: '◧',
    entryRoute: '/inventory',
    accent: 'bg-[#C94B2A]/15 text-[#C94B2A]',
    routes: ['/inventory', '/inventory/stocktake'],
    tabs: [
      { label: 'Catalog & Stock', shortLabel: 'Catalog', icon: '◧', route: '/inventory' },
      { label: 'Stocktake & Bulk Import', shortLabel: 'Stocktake', icon: '↑', route: '/inventory/stocktake' },
    ],
  },
  {
    key: 'approvals',
    permission: 'module.approvals',
    title: 'APPROVALS',
    subtitle: 'Manager verification queue',
    icon: '✔',
    entryRoute: '/approvals',
    accent: 'bg-[#157A75]/15 text-[#157A75]',
    badgeType: 'approvals',
    routes: ['/approvals'],
    tabs: [
      { label: 'Approval Queue', shortLabel: 'Queue', icon: '✔', route: '/approvals', badgeType: 'approvals' },
    ],
  },
  {
    key: 'purchases',
    permission: 'module.purchases',
    title: 'PURCHASES',
    subtitle: 'Suppliers, POs & transfers',
    icon: '⬒',
    entryRoute: '/purchases',
    accent: 'bg-[#E9AB2D]/15 text-[#9a6b0d]',
    routes: ['/purchases'],
    tabs: [
      { label: 'Procurement & Transfers', shortLabel: 'Purchases', icon: '⬒', route: '/purchases' },
    ],
  },
  {
    key: 'customers',
    permission: 'module.customers',
    title: 'CUSTOMERS',
    subtitle: 'CRM, credit & SMS campaigns',
    icon: '◎',
    entryRoute: '/customers',
    accent: 'bg-[#157A75]/15 text-[#157A75]',
    routes: ['/customers', '/customers/sms'],
    tabs: [
      { label: 'Customer Directory', shortLabel: 'Customers', icon: '◎', route: '/customers' },
      { label: 'SMS Broadcasts', shortLabel: 'SMS', icon: '✉', route: '/customers/sms' },
    ],
  },
  {
    key: 'hr',
    permission: 'module.hr',
    title: 'USERS, ROLES & HR',
    subtitle: 'Staff, shifts & payroll slips',
    icon: '◉',
    entryRoute: '/staff-hr',
    accent: 'bg-[#C94B2A]/15 text-[#C94B2A]',
    routes: ['/staff-hr', '/hr/payroll'],
    tabs: [
      { label: 'Users, Roles & Shifts', shortLabel: 'Users', icon: '◉', route: '/staff-hr' },
      { label: 'Payroll & Payslips', shortLabel: 'Payroll', icon: '₵', route: '/hr/payroll' },
    ],
  },
  {
    key: 'finance',
    permission: 'module.finance',
    title: 'FINANCE',
    subtitle: 'Expenses, petty cash & ledger',
    icon: '◩',
    entryRoute: '/accounting',
    accent: 'bg-[#157A75]/15 text-[#157A75]',
    routes: ['/accounting', '/accounting/petty-cash'],
    tabs: [
      { label: 'Expenses & Ledger', shortLabel: 'Expenses', icon: '◩', route: '/accounting' },
      { label: 'Petty Cash Float', shortLabel: 'Petty Cash', icon: '₵', route: '/accounting/petty-cash' },
    ],
  },
  {
    key: 'reports',
    permission: 'module.reports',
    title: 'REPORTS',
    subtitle: 'Analytics, PDFs & audit',
    icon: '▥',
    entryRoute: '/reports',
    accent: 'bg-brand-100 text-brand-700',
    routes: ['/reports'],
    tabs: [
      { label: 'Reports & Activity', shortLabel: 'Reports', icon: '▥', route: '/reports' },
    ],
  },
  {
    key: 'sync',
    permission: 'module.sync',
    title: 'HEAD OFFICE SYNC',
    subtitle: 'Pull & push branch updates',
    icon: '⇄',
    entryRoute: '/sync',
    accent: 'bg-[#157A75]/15 text-[#157A75]',
    badgeType: 'sync',
    routes: ['/sync'],
    tabs: [
      { label: 'Branch Sync Center', shortLabel: 'Sync', icon: '⇄', route: '/sync', badgeType: 'sync' },
    ],
  },
  {
    key: 'settings',
    permission: 'module.settings',
    title: 'SETTINGS',
    subtitle: 'Theme, store & printers',
    icon: '⚙',
    entryRoute: '/settings',
    accent: 'bg-slate-100 text-slate-700',
    routes: ['/settings'],
    tabs: [
      { label: 'Store & Theme', shortLabel: 'Settings', icon: '⚙', route: '/settings' },
    ],
  },
];

export function resolveModuleByUrl(url: string): ErpModuleDefinition | null {
  const clean = url.split('?')[0].split('#')[0];
  for (const mod of ERP_MODULES) {
    if (mod.routes.some((r) => clean === r || clean.startsWith(r + '/'))) {
      return mod;
    }
  }
  return null;
}
