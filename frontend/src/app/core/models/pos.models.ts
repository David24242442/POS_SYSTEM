export type VerticalKey = 'retail' | 'restaurant' | 'pharmacy' | 'salon';
export type BrandPreset = 'adom-brand' | 'zyra-purple' | 'indigo-soft' | 'orchid-rose' | 'emerald-market' | 'adom-gold';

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
  approval_status?: 'draft' | 'pending_approval' | 'approved' | 'rejected';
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
  approval_status?: 'unsubmitted' | 'pending_approval' | 'approved' | 'rejected';
  sales_closing_id?: number | null;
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

export type ShiftType = 'morning' | 'afternoon' | 'full_day';

export interface StaffMember {
  id: number;
  name: string;
  username?: string;
  email: string;
  role: 'owner' | 'manager' | 'cashier' | 'inventory' | 'pharmacist' | 'accountant';
  designation?: string;
  assigned_shift?: ShiftType;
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
    awaiting_manager_approval?: number;
    approved_ready?: number;
    rejected?: number;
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
  approval_status?: 'draft' | 'pending_approval' | 'approved' | 'rejected';
  approval_request_id?: number | null;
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

export type UserRole = 'owner' | 'manager' | 'cashier' | 'inventory' | 'accountant';
export type ClosingPeriod = 'eod' | 'eow' | 'eom' | 'eoy';

export interface AuthUser {
  id: number;
  branch_id: number;
  name: string;
  username?: string;
  email: string;
  role: UserRole;
  designation?: string;
  assigned_shift?: ShiftType;
  permissions: string[];
  is_active?: boolean;
  branch?: Branch;
}

export interface AuthResponse {
  token: string;
  user: AuthUser;
  branch: Branch;
  message?: string;
}

export interface RegisterPayload {
  business_name: string;
  first_name: string;
  username?: string;
  phone: string;
  email: string;
  landmark?: string;
  password: string;
  password_confirmation: string;
  referral_code?: string;
}

export interface ApprovalRequest {
  id: number;
  sync_uuid: string;
  branch_id: number;
  entity_type: 'inventory' | 'sales_closing' | 'purchase' | 'stock_transfer' | 'expense';
  entity_id: number;
  reference_no: string;
  title: string;
  period_type?: ClosingPeriod | null;
  summary_json?: Record<string, unknown> | null;
  status: 'pending' | 'approved' | 'rejected';
  submitted_by?: number | null;
  submitted_by_name: string;
  submitted_by_designation?: string | null;
  submitted_by_shift?: string | null;
  reviewed_by?: number | null;
  reviewed_by_name?: string | null;
  review_notes?: string | null;
  reviewed_at?: string | null;
  synced_to_central: boolean;
  created_at: string;
  branch?: { id: number; code: string; name: string };
}

export interface ApprovalDetailResponse {
  approval: ApprovalRequest;
  central_connected?: boolean;
  submitter: {
    id?: number | null;
    name: string;
    username?: string | null;
    email?: string | null;
    role?: string | null;
    designation: string;
    assigned_shift: string;
    branch?: string | null;
  };
  product?: {
    id: number;
    sku: string;
    barcode?: string | null;
    name: string;
    category?: string | null;
    unit?: string | null;
    cost_price: number;
    selling_price: number;
    stock_qty: number;
    reorder_level: number;
    batch_number?: string | null;
    expiry_date?: string | null;
    approval_status?: string;
    variants: Array<{
      id: number;
      sku: string;
      label: string;
      cost_price: number;
      selling_price: number;
      stock_qty: number;
    }>;
  } | null;
  central_product?: {
    exists_in_central: boolean;
    central_connected?: boolean;
    sku: string;
    name: string;
    category_name?: string | null;
    cost_price: number;
    selling_price: number;
    stock_qty: number;
    reorder_level: number;
    stock_delta: number;
    cost_delta: number;
    price_delta: number;
    last_synced_at?: string | null;
  } | null;
  stock_movements?: Array<{
    id: number;
    type: string;
    quantity_delta: number;
    stock_before: number;
    stock_after: number;
    notes?: string | null;
    created_at: string;
  }>;
  closing?: {
    id: number;
    closing_no: string;
    period_type: ClosingPeriod;
    period_start: string;
    period_end: string;
    invoice_count: number;
    gross_sales: number;
    cash_total: number;
    card_total: number;
    mobile_total: number;
    khata_total: number;
    counted_cash: number;
    cash_variance: number;
    status: string;
    notes?: string | null;
    created_at: string;
  } | null;
  expected_closing?: {
    source: string;
    central_connected: boolean;
    central_synced_invoices_in_period: number;
    central_synced_total_in_period: number;
    expected_invoice_count: number;
    expected_subtotal: number;
    expected_tax: number;
    expected_gross_sales: number;
    expected_cash: number;
    expected_card: number;
    expected_mobile: number;
    expected_khata: number;
    cash_variance: number;
    gross_variance: number;
    price_variance_items: number;
    match_status: 'matched' | 'variance';
  } | null;
  invoices?: Array<{
    id: number;
    invoice_no: string;
    customer_name: string;
    cashier_name?: string;
    subtotal: number;
    discount_amount: number;
    tax_amount: number;
    total_amount: number;
    expected_subtotal?: number;
    expected_total?: number;
    variance_amount?: number;
    already_in_central?: boolean;
    paid_amount: number;
    primary_payment_method: string;
    status: string;
    created_at: string;
    items: Array<{
      product_name: string;
      sku: string;
      quantity: number;
      expected_unit_price?: number;
      unit_price: number;
      price_diff?: number;
      discount_amount: number;
      expected_line_total?: number;
      line_total: number;
      price_source?: string;
    }>;
    payments: Array<{
      method: string;
      amount: number;
      reference?: string | null;
    }>;
  }>;
}

export interface ApprovalSummary {
  pending: number;
  approved: number;
  rejected: number;
  outbox_awaiting_approval: number;
  outbox_approved_ready: number;
}

export interface SalesClosing {
  id: number;
  sync_uuid: string;
  closing_no: string;
  branch_id: number;
  period_type: ClosingPeriod;
  period_start: string;
  period_end: string;
  invoice_count: number;
  gross_sales: number;
  cash_total: number;
  card_total: number;
  mobile_total: number;
  khata_total: number;
  counted_cash: number;
  cash_variance: number;
  status: 'pending_approval' | 'approved' | 'rejected';
  notes?: string | null;
  synced_to_central: boolean;
  approved_at?: string | null;
  created_at: string;
}

export interface ClosingPreview {
  period_type: ClosingPeriod;
  period_label: string;
  period_start: string;
  period_end: string;
  summary: {
    invoice_count: number;
    gross_sales: number;
    cash_total: number;
    card_total: number;
    mobile_total: number;
    khata_total: number;
  };
  invoices: Array<{
    id: number;
    invoice_no: string;
    total_amount: number;
    payment_method: string;
    created_at: string;
  }>;
}
