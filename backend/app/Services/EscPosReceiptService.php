<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Setting;

/**
 * Generates raw ESC/POS thermal receipt payloads (58mm & 80mm) for USB, Bluetooth,
 * WiFi, and Android Thermal Print Bridge apps (inspired by mailmug/laravel-easy-pos).
 */
class EscPosReceiptService
{
    private const ESC = "\x1B";
    private const GS = "\x1D";

    public function build(Sale $sale, ?string $paperWidth = null): array
    {
        $sale->loadMissing(['items', 'payments', 'branch', 'customer']);
        $settings = Setting::getMap($sale->branch_id);
        $width = $paperWidth ?? ($settings['printer_width'] ?? '80mm');
        $cols = $width === '58mm' ? 32 : 48;
        $sym = $settings['currency_symbol'] ?? '$';
        $sep = str_repeat('-', $cols) . "\n";

        $buf = self::ESC . "@"; // Initialize printer
        $buf .= self::ESC . "a\x01"; // Center align
        $buf .= self::ESC . "E\x01"; // Bold ON
        $buf .= strtoupper($settings['store_name'] ?? 'ZYRA POS') . "\n";
        $buf .= self::ESC . "E\x00"; // Bold OFF
        $buf .= ($settings['receipt_header'] ?? 'OFFICIAL RECEIPT') . "\n";
        $buf .= "Branch: " . ($sale->branch?->code ?? 'BR-001') . "\n";
        $buf .= "Invoice: " . $sale->invoice_no . "\n";
        $buf .= ($sale->created_at?->format('Y-m-d H:i') ?? now()->format('Y-m-d H:i')) . "\n";
        $buf .= self::ESC . "a\x00"; // Left align
        $buf .= $sep;

        foreach ($sale->items as $item) {
            $name = mb_substr($item->product_name, 0, $cols - 12);
            $qtyLine = sprintf('%dx %s%.2f', $item->quantity, $sym, (float) $item->unit_price);
            $totStr = sprintf('%s%.2f', $sym, (float) $item->line_total);
            $buf .= $name . "\n";
            $pad = max(1, $cols - strlen($qtyLine) - strlen($totStr));
            $buf .= $qtyLine . str_repeat(' ', $pad) . $totStr . "\n";
            if ((float) $item->discount_amount > 0) {
                $buf .= sprintf("  Item Disc: -%s%.2f\n", $sym, (float) $item->discount_amount);
            }
        }

        $buf .= $sep;
        $buf .= $this->kvLine('Subtotal', $sym . number_format((float) $sale->subtotal, 2), $cols);
        if ((float) $sale->discount_amount > 0) {
            $buf .= $this->kvLine('Discount', '-' . $sym . number_format((float) $sale->discount_amount, 2), $cols);
        }
        $buf .= $this->kvLine('Tax', $sym . number_format((float) $sale->tax_amount, 2), $cols);
        $buf .= self::ESC . "E\x01";
        $buf .= $this->kvLine('TOTAL', $sym . number_format((float) $sale->total_amount, 2), $cols);
        $buf .= self::ESC . "E\x00";
        $buf .= $sep;

        foreach ($sale->payments as $p) {
            $buf .= $this->kvLine('Paid (' . strtoupper($p->method) . ')', $sym . number_format((float) $p->amount, 2), $cols);
        }
        if ((float) $sale->change_amount > 0) {
            $buf .= $this->kvLine('Change', $sym . number_format((float) $sale->change_amount, 2), $cols);
        }

        $buf .= "\n" . self::ESC . "a\x01";
        $buf .= wordwrap($settings['receipt_footer'] ?? 'Thank you!', $cols, "\n") . "\n\n\n";
        $buf .= self::GS . "V\x41\x03"; // Partial cut

        $plainText = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', $buf);

        return [
            'invoice_no' => $sale->invoice_no,
            'paper_width' => $width,
            'columns' => $cols,
            'escpos_base64' => base64_encode($buf),
            'plain_preview' => trim($plainText),
            'bridge_uri' => 'rawbt:base64,' . base64_encode($buf),
        ];
    }

    private function kvLine(string $left, string $right, int $cols): string
    {
        $pad = max(1, $cols - strlen($left) - strlen($right));
        return $left . str_repeat(' ', $pad) . $right . "\n";
    }
}
