<?php

namespace App\Services;

/**
 * Pure-PHP zero-dependency PDF 1.4 report generator (inspired by WorkTeam01/SimplePOS FPDF reports).
 * Produces valid, downloadable PDF files for Sales Date-Range Reports, Inventory Valuation Reports,
 * and POS Invoice Tickets without requiring external C extensions or extra Composer packages.
 */
class SimplePdfGenerator
{
    /**
     * @param array<int, string> $lines Monospace/structured lines to render cleanly across pages
     */
    public function renderReport(string $title, string $subtitle, array $lines): string
    {
        $pages = array_chunk($lines, 46);
        if (empty($pages)) {
            $pages = [['No records found for this filter.']];
        }

        $objects = [];
        $pageObjectIds = [];

        // 1: Catalog, 2: Pages, 3: Helvetica-Bold, 4: Courier
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>';

        $nextId = 5;
        $totalPages = count($pages);

        foreach ($pages as $idx => $pageLines) {
            $pageNum = $idx + 1;
            $stream = "BT\n";
            // Purple Zyra accent header bar (drawn before text)
            $graphics = "0.486 0.227 0.929 rg 36 742 540 52 re f\n";
            $graphics .= "1 1 1 rg\n";
            $stream = $graphics . "BT\n/F1 16 Tf 48 772 Td (" . $this->escape($title) . ") Tj\n";
            $stream .= "/F2 9 Tf 0 -18 Td (" . $this->escape($subtitle . "   |   Page {$pageNum}/{$totalPages}") . ") Tj\nET\n";

            $stream .= "0.09 0.09 0.11 rg\nBT\n/F2 9.5 Tf 40 718 Td 14 TL\n";
            foreach ($pageLines as $line) {
                $stream .= '(' . $this->escape(mb_substr($line, 0, 92)) . ") Tj T*\n";
            }
            $stream .= "ET\n";

            $contentId = $nextId++;
            $pageId = $nextId++;
            $objects[$contentId] = '<< /Length ' . strlen($stream) . " >>\nstream\n{$stream}\nendstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
            $pageObjectIds[] = $pageId;
        }

        $kids = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageObjectIds));
        $objects[2] = "<< /Type /Pages /Kids [{$kids}] /Count " . count($pageObjectIds) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }

    private function escape(string $text): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }
}
