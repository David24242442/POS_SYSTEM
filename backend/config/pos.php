<?php

return [
    'branch_code' => env('POS_BRANCH_CODE', 'BR-001'),
    'branch_name' => env('POS_BRANCH_NAME', 'Flagship Counter'),
    'default_vertical' => env('POS_VERTICAL', 'retail'),
    'currency' => env('POS_CURRENCY', 'GHS'),
    'tax_rate' => (float) env('POS_TAX_RATE', 8.5),

    'sync' => [
        'enabled' => (bool) env('POS_SYNC_ENABLED', true),
        'client_connection' => 'mysql_client',
        'central_connection' => 'pgsql_central',
        'batch_size' => (int) env('POS_SYNC_BATCH_SIZE', 100),
        'max_retries' => (int) env('POS_SYNC_MAX_RETRIES', 5),
        'retry_backoff_seconds' => [30, 120, 300, 900, 3600],
    ],

    'verticals' => [
        'retail' => [
            'label' => 'Retail Store',
            'floor_label' => 'Checkout Lanes',
            'unit_singular' => 'Lane',
            'primary_kpis' => ['daily_sales', 'gross_margin', 'low_stock', 'wallet_credits'],
            'features' => ['barcode', 'variants', 'loyalty', 'khata', 'receipts'],
        ],
        'restaurant' => [
            'label' => 'Restaurant & Cafe',
            'floor_label' => 'Dining Floor',
            'unit_singular' => 'Table',
            'primary_kpis' => ['daily_sales', 'active_tables', 'avg_ticket', 'kitchen_prep'],
            'features' => ['floor_plan', 'split_bill', 'kitchen_tickets', 'tips', 'receipts'],
        ],
        'pharmacy' => [
            'label' => 'Pharmacy & Clinic',
            'floor_label' => 'Dispensing Counters',
            'unit_singular' => 'Counter',
            'primary_kpis' => ['daily_sales', 'expiring_batches', 'low_stock', 'prescriptions'],
            'features' => ['barcode', 'batch_expiry', 'audit_chain', 'khata', 'receipts'],
        ],
        'salon' => [
            'label' => 'Salon & Wellness',
            'floor_label' => 'Styling Chairs',
            'unit_singular' => 'Chair',
            'primary_kpis' => ['daily_sales', 'active_chairs', 'staff_commissions', 'repeat_clients'],
            'features' => ['floor_plan', 'appointments', 'commissions', 'loyalty', 'receipts'],
        ],
    ],
];
