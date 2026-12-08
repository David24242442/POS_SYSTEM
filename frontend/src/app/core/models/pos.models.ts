export type VerticalKey = 'retail' | 'restaurant' | 'pharmacy' | 'salon';
export type BrandPreset = 'zyra-purple' | 'indigo-soft' | 'orchid-rose' | 'emerald-market';

export interface Branch {
  id: number;
  sync_uuid: string;
  code: string;
  name: string;
  vertical: VerticalKey;
  currency: string;
  tax_rate: number;
  phone?: string;
  address?: string;
  theme_preset: BrandPreset;
}

export interface Category {
  id: number;
  name: string;
  slug: string;
  color: string;
}

export interface ProductVariant {
  id: number;
  product_id: number;
  sku: string;
  barcode?: string;
  label: string;
  attributes: Record<string, string>;
  cost_price: number;
  selling_price: number;
  stock_qty: number;
  reorder_level: number;
}

export interface Product {
  id: number;
  sync_uuid: string;
  category_id: number | null;
  category?: Category;
  sku: string;
  barcode?: string;
  name: string;
  unit: string;
  cost_price: number;
  selling_price: number;
  stock_qty: number;
  reorder_level: number;
  batch_number?: string;
  expiry_date?: string;
  has_variants: boolean;
  is_service: boolean;
  variants?: ProductVariant[];
}

export interface Customer {
  id: number;
  sync_uuid: string;
  name: string;
  phone?: string;
  email?: string;
  membership_tier: 'standard' | 'silver' | 'gold' | 'vip';
  wallet_balance: number;
  credit_balance: number;
  credit_limit: number;
  loyalty_points: number;
  total_spent: number;
  visits_count: number;
}

export interface CartItem {
  product: Product | null;
  variant?: ProductVariant | null;
  custom_name?: string;
  quantity: number;
  unit_price: number;
  discount_amount?: number;
}

export interface SalePaymentInput {
  method: 'cash' | 'card' | 'mobile' | 'wallet' | 'khata';
  amount: number;
  reference?: string;
}

export interface Sale {
  id: number;
  sync_uuid: string;
  invoice_no: string;
  channel: string;
  status: 'completed' | 'refunded' | 'voided';
  subtotal: number;
  discount_amount: number;
  tax_amount: number;
  total_amount: number;
  paid_amount: number;
  change_amount: number;
  primary_payment_method: string;
  synced_to_central: boolean;
  synced_at?: string;
  created_at: string;
  customer?: { id: number; name: string; phone?: string };
  items?: Array<{
    product_name: string;
    sku: string;
    quantity: number;
    unit_price: number;
    discount_amount?: number;
    line_total: number;
  }>;
  payments?: SalePaymentInput[];
}

export interface HeldCart {
  id: number;
  reference_label: string;
  customer_id?: number | null;
  customer?: { id: number; name: string } | null;
  items_json: Array<{
    product_id?: number | null;
    variant_id?: number | null;
    custom_name?: string;
    name: string;
    sku: string;
    quantity: number;
    unit_price: number;
    discount_amount?: number;
  }>;
  discount_amount: number;
  estimated_total: number;
  notes?: string;
  created_at: string;
}

export interface Supplier {
  id: number;
  name: string;
  contact_person?: string;
  phone?: string;
  email?: string;
  balance_owed: number;
  purchases_count?: number;
}

export interface Purchase {
  id: number;
  po_number: string;
  status: 'draft' | 'ordered' | 'received' | 'cancelled';
  total_amount: number;
  supplier?: { id: number; name: string };
  items?: Array<{ product_name: string; sku: string; quantity: number; unit_cost: number; line_total: number }>;
  received_at?: string | null;
  created_at: string;
}

export interface StockTransfer {
  id: number;
  transfer_no: string;
  status: 'pending' | 'in_transit' | 'received' | 'cancelled';
  from_branch?: { id: number; code: string; name: string };
  to_branch?: { id: number; code: string; name: string };
  items?: Array<{ product_name: string; sku: string; quantity: number }>;
  shipped_at?: string | null;
  received_at?: string | null;
}

export interface StaffMember {
  id: number;
  name: string;
  email: string;
  role: 'owner' | 'manager' | 'cashier' | 'pharmacist' | 'accountant';
  permissions: string[];
  commission_rate: number;
  is_active: boolean;
  branch?: { id: number; code: string; name: string };
}

export interface FloorUnit {
  id: number;
  code: string;
  name: string;
  zone: string;
  capacity: number;
  status: 'available' | 'occupied' | 'reserved' | 'billing' | 'cleaning';
  assigned_staff?: string | null;
  current_bill: number;
  occupied_since?: string | null;
}

export interface SyncStatusResponse {
  branch_code: string;
  sync_enabled: boolean;
  databases: {
    client_mysql: { connection: string; driver: string; connected: boolean; error?: string | null };
    central_postgresql: { connection: string; driver: string; connected: boolean; error?: string | null };
  };
  outbox: {
    pending: number;
    failed: number;
    synced: number;
    last_synced_at?: string | null;
  };
  central_totals?: {
    branches: number;
    products: number;
    sales: number;
    customers: number;
    audit_logs: number;
  } | null;
}

export interface SyncOutboxEvent {
  id: number;
  event_uuid: string;
  branch_code: string;
  entity_type: string;
  entity_uuid: string;
  operation: string;
  payload_hash: string;
  status: 'pending' | 'synced' | 'failed' | 'conflict';
  attempts: number;
  synced_at?: string | null;
  last_error?: string | null;
  created_at: string;
}

export interface SyncBatch {
  batch_uuid: string;
  branch_code: string;
  direction: 'push' | 'pull';
  events_received: number;
  events_applied: number;
  conflicts_detected: number;
  checksum: string;
  status: string;
  duration_ms: number;
  notes?: string;
  created_at: string;
}

export interface AuditLogEntry {
  id: number;
  actor_name: string;
  action: string;
  entity_type: string;
  entity_id?: string;
  payload?: Record<string, unknown>;
  prev_hash: string;
  entry_hash: string;
  created_at: string;
}

export interface CommandReply {
  intent: string;
  message: string;
  data: Record<string, unknown>;
  mutated: boolean;
  engine: string;
  latency_ms: number;
}
