<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $connection = 'mysql_client';

    protected $fillable = ['branch_id', 'key', 'value'];

    public static function getMap(int $branchId): array
    {
        $defaults = [
            'store_name' => config('pos.branch_name', 'Zyra Flagship Counter'),
            'receipt_header' => 'ZYRA POS · OFFICIAL RECEIPT',
            'receipt_footer' => 'Thank you for shopping with us! Goods sold can be exchanged within 7 days.',
            'printer_width' => '80mm',
            'currency_symbol' => 'GH₵',
            'low_stock_threshold' => '10',
            'language' => 'en',
            'tax_enabled' => 'true',
        ];

        $stored = static::where('branch_id', $branchId)->pluck('value', 'key')->toArray();

        return array_merge($defaults, $stored);
    }
}
