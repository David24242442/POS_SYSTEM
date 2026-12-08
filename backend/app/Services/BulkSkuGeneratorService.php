<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BulkSkuGeneratorService
{
    private const CATALOG_BLUEPRINT = [
        ['name' => 'Beverages & Cafe', 'slug' => 'beverages', 'prefix' => 'BEV', 'color' => '#157A75', 'items' => ['Cold Brew Coffee', 'Matcha Latte', 'Sparkling Water', 'Organic Green Tea', 'Artisan Espresso', 'Mango Smoothie', 'Iced Chai', 'Almond Milk', 'Coconut Water', 'Hibiscus Infusion']],
        ['name' => 'Apparel & Fashion', 'slug' => 'apparel', 'prefix' => 'APP', 'color' => '#0D2137', 'items' => ['Organic Cotton Tee', 'Linen Button Shirt', 'Slim Chino Trouser', 'Merino Knit Sweater', 'Canvas Tote Bag', 'Denim Overshirt', 'Athletic Hoodie', 'Tailored Blazer', 'Silk Scarf', 'Wool Beanie']],
        ['name' => 'Health & Pharmacy', 'slug' => 'pharmacy', 'prefix' => 'PHR', 'color' => '#C94B2A', 'items' => ['Vitamin D3 Complex', 'Electrolyte Pack', 'Omega-3 Fish Oil', 'Zinc Immunity Caps', 'Magnesium Glycinate', 'Probiotic Daily', 'Herbal Throat Drops', 'First Aid Kit', 'Digital Thermometer', 'Collagen Peptides']],
        ['name' => 'Electronics & Tech', 'slug' => 'accessories', 'prefix' => 'TEC', 'color' => '#E9AB2D', 'items' => ['USB-C 100W Cable', 'MagSafe Desk Stand', 'GaN Fast Charger', 'Wireless Mouse', 'Mechanical Keycap Set', 'Bluetooth Earbuds', 'Power Bank 20000mAh', 'HDMI 2.1 Cable', 'Laptop Sleeve', 'Webcam Privacy Cover']],
        ['name' => 'Fresh Groceries', 'slug' => 'groceries', 'prefix' => 'GRC', 'color' => '#157A75', 'items' => ['Extra Virgin Olive Oil', 'Basmati Rice 5kg', 'Artisan Sourdough', 'Raw Blossom Honey', 'Roasted Almonds', 'Rolled Oats', 'Himalayan Pink Salt', 'Dark Chocolate 70%', 'Organic Pasta', 'Espresso Beans 1kg']],
        ['name' => 'Home & Living', 'slug' => 'home-living', 'prefix' => 'HOM', 'color' => '#0D2137', 'items' => ['Ceramic Mug Set', 'Soy Wax Candle', 'Bamboo Cutting Board', 'Stainless Flask', 'Cotton Bath Towel', 'Glass Storage Jar', 'LED Desk Lamp', 'Linen Cushion Cover', 'Essential Oil Diffuser', 'Cast Iron Skillet']],
        ['name' => 'Beauty & Personal Care', 'slug' => 'beauty', 'prefix' => 'BTY', 'color' => '#C94B2A', 'items' => ['Hydrating Cleanser', 'SPF 50 Sunscreen', 'Vitamin C Serum', 'Shea Butter Lotion', 'Argan Hair Oil', 'Botanical Hand Wash', 'Charcoal Face Mask', 'Lip Repair Balm', 'Rosewater Mist', 'Mineral Deodorant']],
        ['name' => 'Office & Stationery', 'slug' => 'stationery', 'prefix' => 'OFF', 'color' => '#E9AB2D', 'items' => ['Hardcover Notebook', 'Gel Ink Pen Pack', 'Desk Organizer Tray', 'Sticky Note Cube', 'Thermal Paper Roll', 'Acrylic Clipboard', 'Highlighters 6-Pack', 'Weekly Desk Planner', 'Label Tape Cartridge', 'Document Folder']],
        ['name' => 'Sports & Fitness', 'slug' => 'sports', 'prefix' => 'SPT', 'color' => '#157A75', 'items' => ['Non-Slip Yoga Mat', 'Resistance Band Set', 'Speed Jump Rope', 'Insulated Gym Bottle', 'Foam Muscle Roller', 'Training Gloves', 'Microfiber Gym Towel', 'Kettlebell 8kg', 'Grip Chalk Block', 'Running Armband']],
        ['name' => 'Hardware & Tools', 'slug' => 'hardware', 'prefix' => 'HDW', 'color' => '#0D2137', 'items' => ['Precision Driver Kit', 'LED Work Flashlight', 'Retractable Tape 5m', 'Heavy Duty Duct Tape', 'Multi-Tool Pliers', 'Hex Key Wrench Set', 'Utility Knife Blades', 'Cable Tie Assortment', 'Silicone Sealant', 'Work Safety Glasses']],
    ];

    private const MODIFIERS = ['Classic', 'Pro', 'Mini', 'Max', 'Lite', 'Reserve', 'Eco', 'Ultra', 'Select', 'Signature'];
    private const PACK_SIZES = ['Single', '2-Pack', '4-Pack', '6-Pack', '12-Pack', '250ml', '500ml', '1L', 'Small', 'Large'];

    /**
     * Ensure at least $targetTotal SKUs exist in mysql_client products table using fast batched inserts.
     */
    public function ensureSkuCount(int $targetTotal = 10000): array
    {
        $startedAt = microtime(true);
        $branch = Branch::firstOrFail();

        $existingCount = Product::where('branch_id', $branch->id)->count();
        $toCreate = max(0, $targetTotal - $existingCount);

        if ($toCreate === 0) {
            return [
                'created' => 0,
                'total' => $existingCount,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ];
        }

        // Ensure all 10 categories exist
        $categoryIds = [];
        foreach (self::CATALOG_BLUEPRINT as $idx => $catDef) {
            $cat = Category::firstOrCreate(
                ['branch_id' => $branch->id, 'slug' => $catDef['slug']],
                ['name' => $catDef['name'], 'color' => $catDef['color'], 'sort_order' => $idx + 1]
            );
            $categoryIds[$idx] = $cat->id;
        }

        // Find highest numeric suffix so we never collide with existing SKUs
        $startSeq = $existingCount + 1;
        $now = now()->format('Y-m-d H:i:s');
        $batch = [];
        $chunkSize = 500;
        $inserted = 0;

        $conn = DB::connection('mysql_client');
        $blueprintCount = count(self::CATALOG_BLUEPRINT);
        $modCount = count(self::MODIFIERS);
        $packCount = count(self::PACK_SIZES);

        for ($i = 0; $i < $toCreate; $i++) {
            $seq = $startSeq + $i;
            $catIdx = $i % $blueprintCount;
            $catDef = self::CATALOG_BLUEPRINT[$catIdx];
            $itemList = $catDef['items'];
            $itemName = $itemList[intdiv($i, $blueprintCount) % count($itemList)];
            $modifier = self::MODIFIERS[intdiv($i, $blueprintCount * 10) % $modCount];
            $pack = self::PACK_SIZES[intdiv($i, $blueprintCount * 100) % $packCount];

            $sku = sprintf('%s-%05d', $catDef['prefix'], $seq);
            $barcode = sprintf('8902%09d', $seq);
            $cost = round(1.5 + (($seq * 37) % 8500) / 100, 2);
            $margin = 1.35 + (($seq % 6) * 0.08);
            $selling = round($cost * $margin, 2);
            $stock = ($seq % 19 === 0) ? ($seq % 6) : (10 + ($seq * 13) % 140);
            $reorder = 8 + ($seq % 10);

            $batch[] = [
                'sync_uuid' => (string) Str::uuid(),
                'branch_id' => $branch->id,
                'category_id' => $categoryIds[$catIdx],
                'sku' => $sku,
                'barcode' => $barcode,
                'name' => "{$modifier} {$itemName} ({$pack}) #{$seq}",
                'description' => "{$catDef['name']} — {$modifier} edition ({$pack})",
                'unit' => ($catIdx === 2) ? 'box' : 'pcs',
                'cost_price' => $cost,
                'selling_price' => $selling,
                'tax_rate' => 8.50,
                'stock_qty' => $stock,
                'reorder_level' => $reorder,
                'batch_number' => sprintf('LOT-%s-%02d', $catDef['prefix'], ($seq % 24) + 1),
                'expiry_date' => ($catIdx === 0 || $catIdx === 2 || $catIdx === 4)
                    ? now()->addDays(20 + ($seq % 300))->format('Y-m-d')
                    : null,
                'has_variants' => false,
                'is_service' => false,
                'is_active' => true,
                'approval_status' => 'approved',
                'approved_at' => $now,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= $chunkSize) {
                $conn->table('products')->insertOrIgnore($batch);
                $inserted += count($batch);
                $batch = [];
            }
        }

        if (! empty($batch)) {
            $conn->table('products')->insertOrIgnore($batch);
            $inserted += count($batch);
        }

        return [
            'created' => $inserted,
            'total' => Product::where('branch_id', $branch->id)->count(),
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ];
    }
}
