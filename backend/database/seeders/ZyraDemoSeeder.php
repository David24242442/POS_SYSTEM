<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\FloorUnit;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Shift;
use App\Models\User;
use App\Services\AuditChainService;
use App\Services\InventoryService;
use App\Services\Sync\SyncOutboxRecorder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ZyraDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Branch::count() > 0) {
            return;
        }

        $outbox = app(SyncOutboxRecorder::class);
        $inventory = app(InventoryService::class);
        $audit = app(AuditChainService::class);

        $branch = Branch::create([
            'code' => config('pos.branch_code', 'BR-001'),
            'name' => config('pos.branch_name', 'Signature Flagship Store'),
            'vertical' => config('pos.default_vertical', 'retail'),
            'currency' => config('pos.currency', 'GHS'),
            'tax_rate' => config('pos.tax_rate', 8.5),
            'phone' => '+1 (555) 234-8910',
            'address' => '240 Market Street, Suite 100',
            'theme_preset' => 'zyra-purple',
        ]);

        $outbox->record('branch', $branch->sync_uuid, 'upsert', $branch->toArray(), $branch->code, 'approved');

        $owner = User::create([
            'branch_id' => $branch->id,
            'name' => 'David Adom',
            'username' => 'Davidadom',
            'email' => 'davidadom@adomerp.local',
            'password' => Hash::make('Davidadom@2424'),
            'role' => 'owner',
            'designation' => 'Managing Director',
            'assigned_shift' => 'full_day',
            'permissions' => ['*'],
            'manager_pin' => Hash::make('1234'),
        ]);

        $manager = User::create([
            'branch_id' => $branch->id,
            'name' => 'Sarah Al-Mansoor',
            'username' => 'manager',
            'email' => 'manager@adomerp.local',
            'password' => Hash::make('Davidadom@2424'),
            'role' => 'manager',
            'designation' => 'Branch Manager',
            'assigned_shift' => 'morning',
            'permissions' => ['module.pos', 'module.tills', 'module.inventory', 'module.sales', 'module.approvals', 'module.purchases', 'module.customers', 'module.reports', 'module.sync', 'module.settings'],
            'manager_pin' => Hash::make('1234'),
        ]);

        $cashier = User::create([
            'branch_id' => $branch->id,
            'name' => 'Amina Yusuf',
            'username' => 'cashier',
            'email' => 'cashier@adomerp.local',
            'password' => Hash::make('Davidadom@2424'),
            'role' => 'cashier',
            'designation' => 'Senior Cashier',
            'assigned_shift' => 'morning',
            'permissions' => ['module.pos', 'module.tills', 'module.customers', 'module.settings'],
            'commission_rate' => 2.5,
        ]);

        Shift::create([
            'branch_id' => $branch->id,
            'user_id' => $owner->id,
            'opening_cash' => 250.00,
            'expected_cash' => 486.50,
            'status' => 'open',
            'opened_at' => now()->subHours(4),
            'notes' => 'Morning shift drawer verified',
        ]);

        $catBeverages = Category::create(['branch_id' => $branch->id, 'name' => 'Beverages & Cafe', 'slug' => 'beverages', 'color' => '#7c3aed', 'sort_order' => 1]);
        $catApparel = Category::create(['branch_id' => $branch->id, 'name' => 'Apparel & Variants', 'slug' => 'apparel', 'color' => '#6366f1', 'sort_order' => 2]);
        $catPharmacy = Category::create(['branch_id' => $branch->id, 'name' => 'Health & Pharmacy', 'slug' => 'pharmacy', 'color' => '#d97706', 'sort_order' => 3]);
        $catElectronics = Category::create(['branch_id' => $branch->id, 'name' => 'Accessories & Tech', 'slug' => 'accessories', 'color' => '#ec4899', 'sort_order' => 4]);

        $catalog = [
            ['category_id' => $catBeverages->id, 'sku' => 'BEV-ESP-01', 'barcode' => '8901001000011', 'name' => 'Artisan Cold Brew 350ml', 'cost_price' => 1.80, 'selling_price' => 4.95, 'stock_qty' => 42, 'reorder_level' => 12, 'batch_number' => 'CB-2026-11', 'expiry_date' => now()->addDays(18)->format('Y-m-d'), 'approval_status' => 'approved'],
            ['category_id' => $catBeverages->id, 'sku' => 'BEV-MTC-02', 'barcode' => '8901001000028', 'name' => 'Ceremonial Matcha Latte', 'cost_price' => 2.10, 'selling_price' => 5.75, 'stock_qty' => 8, 'reorder_level' => 10, 'batch_number' => 'MT-2026-12', 'expiry_date' => now()->addDays(12)->format('Y-m-d'), 'approval_status' => 'approved'],
            ['category_id' => $catApparel->id, 'sku' => 'APP-TEE-01', 'barcode' => '8901002000018', 'name' => 'Heavyweight Organic Cotton Tee', 'cost_price' => 9.50, 'selling_price' => 28.00, 'stock_qty' => 36, 'reorder_level' => 10, 'approval_status' => 'approved'],
            ['category_id' => $catPharmacy->id, 'sku' => 'PHR-VIT-01', 'barcode' => '8901003000015', 'name' => 'Vitamin D3 + K2 Complex (60ct)', 'cost_price' => 8.00, 'selling_price' => 19.50, 'stock_qty' => 6, 'reorder_level' => 12, 'batch_number' => 'LOT-VD-884', 'expiry_date' => now()->addDays(24)->format('Y-m-d'), 'approval_status' => 'approved'],
            ['category_id' => $catPharmacy->id, 'sku' => 'PHR-ELC-02', 'barcode' => '8901003000022', 'name' => 'Electrolyte Hydration Pack', 'cost_price' => 4.20, 'selling_price' => 11.90, 'stock_qty' => 29, 'reorder_level' => 8, 'batch_number' => 'LOT-EL-302', 'expiry_date' => now()->addDays(120)->format('Y-m-d'), 'approval_status' => 'approved'],
            ['category_id' => $catElectronics->id, 'sku' => 'TEC-USB-01', 'barcode' => '8901004000012', 'name' => 'Braided USB-C 100W Cable 2m', 'cost_price' => 4.50, 'selling_price' => 16.00, 'stock_qty' => 5, 'reorder_level' => 10, 'approval_status' => 'approved'],
            ['category_id' => $catElectronics->id, 'sku' => 'TEC-MAG-02', 'barcode' => '8901004000029', 'name' => 'MagSafe Desk Stand Aluminum', 'cost_price' => 14.00, 'selling_price' => 39.00, 'stock_qty' => 19, 'reorder_level' => 6, 'approval_status' => 'pending_approval'],
            ['category_id' => $catBeverages->id, 'sku' => 'BEV-CRS-03', 'barcode' => '8901001000035', 'name' => 'Butter Almond Croissant', 'cost_price' => 1.50, 'selling_price' => 4.50, 'stock_qty' => 14, 'reorder_level' => 8, 'batch_number' => 'BK-TODAY', 'expiry_date' => now()->addDays(2)->format('Y-m-d'), 'approval_status' => 'draft'],
        ];

        $products = [];
        foreach ($catalog as $row) {
            $isApproved = ($row['approval_status'] ?? 'approved') === 'approved';
            $p = Product::create([
                ...$row,
                'branch_id' => $branch->id,
                'submitted_by' => $cashier->id,
                'approved_by' => $isApproved ? $manager->id : null,
                'approved_at' => $isApproved ? now()->subHours(2) : null,
            ]);
            $products[] = $p;
            $outbox->record('product', $p->sync_uuid, 'upsert', [
                ...$p->toArray(),
                'category_name' => $p->category?->name,
                'variants' => [],
            ], $branch->code, $isApproved ? 'approved' : 'pending_approval');
        }

        // Generate Colour x Size variant matrix for the Cotton Tee
        $inventory->generateVariantMatrix($products[2], [
            'Colour' => ['Obsidian', 'Sand', 'Emerald'],
            'Size' => ['S', 'M', 'L'],
        ], 6);

        $cust1 = Customer::create([
            'branch_id' => $branch->id,
            'name' => 'Zainab Tariq',
            'phone' => '+1 555-801-2201',
            'email' => 'zainab@example.com',
            'membership_tier' => 'gold',
            'wallet_balance' => 85.00,
            'credit_balance' => 42.50,
            'credit_limit' => 500.00,
            'loyalty_points' => 420,
            'total_spent' => 1240.00,
            'visits_count' => 19,
        ]);

        $cust2 = Customer::create([
            'branch_id' => $branch->id,
            'name' => 'Daniel Mensah',
            'phone' => '+1 555-801-4490',
            'email' => 'daniel@example.com',
            'membership_tier' => 'vip',
            'wallet_balance' => 150.00,
            'credit_balance' => 115.00,
            'credit_limit' => 1000.00,
            'loyalty_points' => 910,
            'total_spent' => 2890.00,
            'visits_count' => 34,
        ]);

        $outbox->record('customer', $cust1->sync_uuid, 'upsert', $cust1->toArray(), $branch->code);
        $outbox->record('customer', $cust2->sync_uuid, 'upsert', $cust2->toArray(), $branch->code);

        // Floor Units (adaptive across Restaurant / Salon / Retail)
        $units = [
            ['code' => 'T-01', 'name' => 'Window Table 1', 'zone' => 'Main Hall', 'capacity' => 4, 'status' => 'occupied', 'assigned_staff' => 'Amina', 'current_bill' => 46.50, 'occupied_since' => now()->subMinutes(28)],
            ['code' => 'T-02', 'name' => 'Window Table 2', 'zone' => 'Main Hall', 'capacity' => 2, 'status' => 'available', 'assigned_staff' => null, 'current_bill' => 0, 'occupied_since' => null],
            ['code' => 'T-03', 'name' => 'Booth 3', 'zone' => 'Main Hall', 'capacity' => 6, 'status' => 'billing', 'assigned_staff' => 'Hassan', 'current_bill' => 118.20, 'occupied_since' => now()->subMinutes(54)],
            ['code' => 'T-04', 'name' => 'Patio 4', 'zone' => 'Terrace', 'capacity' => 4, 'status' => 'reserved', 'assigned_staff' => 'Amina', 'current_bill' => 0, 'occupied_since' => null],
            ['code' => 'T-05', 'name' => 'VIP Lounge 5', 'zone' => 'VIP', 'capacity' => 8, 'status' => 'occupied', 'assigned_staff' => 'Hassan', 'current_bill' => 214.00, 'occupied_since' => now()->subMinutes(72)],
            ['code' => 'T-06', 'name' => 'Counter Bar 6', 'zone' => 'Express', 'capacity' => 2, 'status' => 'cleaning', 'assigned_staff' => null, 'current_bill' => 0, 'occupied_since' => null],
        ];
        foreach ($units as $u) {
            FloorUnit::create([...$u, 'branch_id' => $branch->id]);
        }

        // Seed sample completed sale
        $sale = Sale::create([
            'invoice_no' => 'ZYR-'.now()->format('Ymd').'-00101',
            'branch_id' => $branch->id,
            'user_id' => $owner->id,
            'customer_id' => $cust1->id,
            'channel' => 'pos',
            'status' => 'completed',
            'subtotal' => 76.90,
            'discount_amount' => 5.00,
            'tax_amount' => 6.11,
            'total_amount' => 78.01,
            'paid_amount' => 80.00,
            'change_amount' => 1.99,
            'primary_payment_method' => 'card',
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $products[6]->id,
            'product_name' => $products[6]->name,
            'sku' => $products[6]->sku,
            'quantity' => 1,
            'unit_price' => 39.00,
            'cost_price' => 14.00,
            'line_total' => 39.00,
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $products[3]->id,
            'product_name' => $products[3]->name,
            'sku' => $products[3]->sku,
            'quantity' => 2,
            'unit_price' => 18.95,
            'cost_price' => 8.00,
            'line_total' => 37.90,
        ]);

        SalePayment::create([
            'sale_id' => $sale->id,
            'method' => 'card',
            'amount' => 80.00,
            'reference' => 'VISA-4242',
        ]);

        $sale->load(['items', 'payments', 'customer']);
        $outbox->record('sale', $sale->sync_uuid, 'append', [
            'invoice_no' => $sale->invoice_no,
            'customer_uuid' => $sale->customer?->sync_uuid,
            'channel' => $sale->channel,
            'status' => $sale->status,
            'subtotal' => (float) $sale->subtotal,
            'discount_amount' => (float) $sale->discount_amount,
            'tax_amount' => (float) $sale->tax_amount,
            'total_amount' => (float) $sale->total_amount,
            'paid_amount' => (float) $sale->paid_amount,
            'primary_payment_method' => $sale->primary_payment_method,
            'items' => $sale->items->toArray(),
            'payments' => $sale->payments->toArray(),
            'sold_at' => $sale->created_at?->toIso8601String() ?? now()->toIso8601String(),
        ], $branch->code);

        $expense = Expense::create([
            'branch_id' => $branch->id,
            'user_id' => $owner->id,
            'category' => 'Supplies',
            'title' => '80mm Thermal Receipt Paper Rolls (Box of 50)',
            'amount' => 34.00,
            'payment_method' => 'cash',
            'incurred_on' => now()->toDateString(),
        ]);

        $outbox->record('expense', $expense->sync_uuid, 'append', [
            'category' => $expense->category,
            'title' => $expense->title,
            'amount' => (float) $expense->amount,
            'payment_method' => $expense->payment_method,
            'incurred_on' => $expense->incurred_on->format('Y-m-d'),
        ], $branch->code, 'approved');

        $audit->log($branch->id, 'system.seed', 'branch', $branch->code, [
            'message' => 'Initial Zyra ERP & POS workspace seeded on MySQL client',
        ], $owner->id, $owner->name);

        // Seed second branch for Multi-Branch Transfers (SimplePOS pattern)
        $branch2 = Branch::create([
            'code' => 'BR-002',
            'name' => 'Downtown Express Outlet',
            'vertical' => 'retail',
            'currency' => config('pos.currency', 'GHS'),
            'tax_rate' => config('pos.tax_rate', 8.5),
            'phone' => '+1 (555) 234-8922',
            'address' => '88 Commerce Ave, Downtown',
            'theme_preset' => 'zyra-purple',
        ]);
        $outbox->record('branch', $branch2->sync_uuid, 'upsert', $branch2->toArray(), $branch2->code, 'approved');

        // Seed Suppliers & Purchase Orders
        $sup1 = \App\Models\Supplier::create([
            'branch_id' => $branch->id,
            'name' => 'Apex Beverage Roasters',
            'contact_person' => 'Omar Farooq',
            'phone' => '+1 555-300-1122',
            'email' => 'orders@apexroasters.example',
            'balance_owed' => 420.00,
        ]);
        $sup2 = \App\Models\Supplier::create([
            'branch_id' => $branch->id,
            'name' => 'Nordic Cotton Apparel',
            'contact_person' => 'Elena Rostova',
            'phone' => '+1 555-300-4455',
            'email' => 'wholesale@nordiccotton.example',
            'balance_owed' => 760.00,
        ]);
        $outbox->record('supplier', $sup1->sync_uuid, 'upsert', $sup1->toArray(), $branch->code, 'approved');
        $outbox->record('supplier', $sup2->sync_uuid, 'upsert', $sup2->toArray(), $branch->code, 'approved');

        $po = \App\Models\Purchase::create([
            'po_number' => 'PO-' . now()->format('Ymd') . '-001',
            'branch_id' => $branch->id,
            'supplier_id' => $sup1->id,
            'user_id' => $owner->id,
            'status' => 'ordered',
            'subtotal' => 216.00,
            'tax_amount' => 0,
            'total_amount' => 216.00,
            'notes' => 'Weekly cold brew replenishment',
        ]);
        \App\Models\PurchaseItem::create([
            'purchase_id' => $po->id,
            'product_id' => $products[0]->id,
            'product_name' => $products[0]->name,
            'sku' => $products[0]->sku,
            'quantity' => 120,
            'unit_cost' => 1.80,
            'line_total' => 216.00,
        ]);

        // Seed Inter-Branch Stock Transfer
        $transfer = \App\Models\StockTransfer::create([
            'transfer_no' => 'TRF-' . now()->format('Ymd') . '-001',
            'from_branch_id' => $branch->id,
            'to_branch_id' => $branch2->id,
            'user_id' => $owner->id,
            'status' => 'in_transit',
            'notes' => 'Downtown Express weekend restock',
            'shipped_at' => now()->subHours(2),
        ]);
        \App\Models\StockTransferItem::create([
            'stock_transfer_id' => $transfer->id,
            'product_id' => $products[6]->id,
            'product_name' => $products[6]->name,
            'sku' => $products[6]->sku,
            'quantity' => 4,
        ]);

        // Seed Pending Manager Approval Queue items
        $invApproval = \App\Models\ApprovalRequest::create([
            'branch_id' => $branch->id,
            'entity_type' => 'inventory',
            'entity_id' => $products[6]->id,
            'reference_no' => $products[6]->sku,
            'title' => "Inventory Approval: {$products[6]->name} ({$products[6]->sku})",
            'summary_json' => [
                'sku' => $products[6]->sku,
                'name' => $products[6]->name,
                'category' => 'Accessories & Tech',
                'stock_qty' => (int) $products[6]->stock_qty,
                'cost_price' => (float) $products[6]->cost_price,
                'selling_price' => (float) $products[6]->selling_price,
                'notes' => 'New stock count entered at counter — awaiting Manager verification before Head Office sync.',
            ],
            'status' => 'pending',
            'submitted_by' => $cashier->id,
            'submitted_by_name' => $cashier->name,
            'submitted_by_designation' => $cashier->designation ?? 'Senior Cashier',
            'submitted_by_shift' => $cashier->assigned_shift ?? 'morning',
        ]);

        \App\Models\SyncOutbox::where('entity_type', 'product')
            ->where('entity_uuid', $products[6]->sync_uuid)
            ->update(['approval_request_id' => $invApproval->id]);

        // Seed yesterday's EOD Sales Closing waiting for Manager verification
        $eodClosing = \App\Models\SalesClosing::create([
            'closing_no' => 'CLS-EOD-'.now()->subDay()->format('Ymd').'-001',
            'branch_id' => $branch->id,
            'period_type' => 'eod',
            'period_start' => now()->subDay()->toDateString(),
            'period_end' => now()->subDay()->toDateString(),
            'invoice_count' => 14,
            'gross_sales' => 642.80,
            'cash_total' => 285.00,
            'card_total' => 267.80,
            'mobile_total' => 55.00,
            'khata_total' => 35.00,
            'counted_cash' => 285.00,
            'cash_variance' => 0.00,
            'status' => 'pending_approval',
            'submitted_by' => $cashier->id,
            'notes' => 'End-of-Day till balanced with GH₵ 0.00 variance — ready for Manager verification.',
            'synced_to_central' => false,
        ]);

        \App\Models\ApprovalRequest::create([
            'branch_id' => $branch->id,
            'entity_type' => 'sales_closing',
            'entity_id' => $eodClosing->id,
            'reference_no' => $eodClosing->closing_no,
            'title' => 'End of Day (EOD) Sales Closing (14 invoices · GH₵ 642.80)',
            'period_type' => 'eod',
            'summary_json' => [
                'closing_no' => $eodClosing->closing_no,
                'period_label' => 'End of Day (EOD)',
                'period_start' => $eodClosing->period_start->format('Y-m-d'),
                'period_end' => $eodClosing->period_end->format('Y-m-d'),
                'invoice_count' => 14,
                'gross_sales' => 642.80,
                'cash_total' => 285.00,
                'card_total' => 267.80,
                'mobile_total' => 55.00,
                'khata_total' => 35.00,
                'counted_cash' => 285.00,
                'cash_variance' => 0.00,
            ],
            'status' => 'pending',
            'submitted_by' => $cashier->id,
            'submitted_by_name' => $cashier->name,
            'submitted_by_designation' => $cashier->designation ?? 'Senior Cashier',
            'submitted_by_shift' => $cashier->assigned_shift ?? 'morning',
        ]);

        // Seed Default Store & Thermal Printer Settings
        foreach (\App\Models\Setting::getMap($branch->id) as $k => $v) {
            \App\Models\Setting::updateOrCreate(['branch_id' => $branch->id, 'key' => $k], ['value' => $v]);
        }
    }
}
