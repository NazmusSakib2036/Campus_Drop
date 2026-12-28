<?php

namespace App\Services\Email;

use App\Models\Order;

/**
 * Pure-PHP zero-dependency PDF invoice generator for optional email attachments.
 * Customer PDF invoices strictly exclude all supplier information.
 */
class OrderInvoicePdfService
{
    public function generate(Order $order): string
    {
        $order->loadMissing(['items.product', 'user']);

        $lines = [];
        $lines[] = ['text' => 'CAMPUSDROP — ORDER INVOICE', 'size' => 16, 'bold' => true, 'y' => 790];
        $lines[] = ['text' => 'Invoice / Order #: ' . $order->order_number, 'size' => 11, 'bold' => true, 'y' => 764];
        $lines[] = ['text' => 'Date: ' . $order->created_at?->format('Y-m-d H:i'), 'size' => 9, 'bold' => false, 'y' => 748];
        $lines[] = ['text' => 'Status: ' . ucwords(str_replace('_', ' ', $order->status)), 'size' => 9, 'bold' => false, 'y' => 734];
        $lines[] = ['text' => 'Payment: ' . strtoupper((string) $order->payment_method) . ' (' . strtoupper((string) $order->payment_status) . ')', 'size' => 9, 'bold' => false, 'y' => 720];

        $addr = is_array($order->shipping_address) ? $order->shipping_address : [];
        $lines[] = ['text' => 'BILL / SHIP TO:', 'size' => 10, 'bold' => true, 'y' => 694];
        $lines[] = ['text' => (string) ($addr['full_name'] ?? $order->user?->name ?? 'Customer'), 'size' => 9, 'bold' => false, 'y' => 680];
        $lines[] = ['text' => 'Phone: ' . (string) ($addr['phone'] ?? 'N/A'), 'size' => 9, 'bold' => false, 'y' => 666];
        $lines[] = ['text' => trim(((string) ($addr['hall_or_hostel'] ?? '')) . ', ' . ((string) ($addr['city'] ?? '')), ', '), 'size' => 9, 'bold' => false, 'y' => 652];

        $lines[] = ['text' => '------------------------------------------------------------------------', 'size' => 9, 'bold' => false, 'y' => 632];
        $lines[] = ['text' => 'ITEM                                       QTY     UNIT        TOTAL', 'size' => 9, 'bold' => true, 'y' => 616];
        $lines[] = ['text' => '------------------------------------------------------------------------', 'size' => 9, 'bold' => false, 'y' => 604];

        $y = 588;
        foreach ($order->items as $item) {
            if ($y < 140) break;
            $name = substr(preg_replace('/[^\x20-\x7E]/', ' ', (string) ($item->product?->name ?? 'Custom Item')), 0, 38);
            $qty = (int) $item->quantity;
            $unit = number_format((float) $item->unit_price, 2);
            $lineTotal = number_format((float) $item->total_price, 2);
            $row = sprintf('%-40s %5d %10s %12s', $name, $qty, $unit, $lineTotal);
            $lines[] = ['text' => $row, 'size' => 8, 'bold' => false, 'y' => $y];
            $y -= 16;
        }

        $y -= 8;
        $lines[] = ['text' => '------------------------------------------------------------------------', 'size' => 9, 'bold' => false, 'y' => $y];
        $y -= 18;
        $lines[] = ['text' => 'Subtotal: BDT ' . number_format((float) $order->subtotal, 2), 'size' => 9, 'bold' => false, 'y' => $y];
        $y -= 14;
        if ((float) $order->discount > 0) {
            $lines[] = ['text' => 'Discount: -BDT ' . number_format((float) $order->discount, 2), 'size' => 9, 'bold' => false, 'y' => $y];
            $y -= 14;
        }
        $lines[] = ['text' => 'Delivery Charge: BDT ' . number_format((float) $order->shipping_fee, 2), 'size' => 9, 'bold' => false, 'y' => $y];
        $y -= 18;
        $lines[] = ['text' => 'GRAND TOTAL: BDT ' . number_format((float) $order->total, 2), 'size' => 11, 'bold' => true, 'y' => $y];
        $y -= 32;
        $lines[] = ['text' => 'Thank you for choosing CampusDrop!', 'size' => 9, 'bold' => false, 'y' => $y];

        return $this->buildPdfDocument($lines);
    }

    private function buildPdfDocument(array $lines): string
    {
        $content = "BT\n";
        foreach ($lines as $line) {
            $font = $line['bold'] ? '/F2' : '/F1';
            $safe = $this->pdfEscape(preg_replace('/[^\x20-\x7E]/', ' ', (string) $line['text']));
            $content .= sprintf("%s %d Tf\n1 0 0 1 48 %d Tm\n(%s) Tj\n", $font, $line['size'], $line['y'], $safe);
        }
        $content .= "ET\n";

        $objects = [];
        $objects[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[2] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[3] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>\nendobj\n";
        $objects[4] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>\nendobj\n";
        $objects[5] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold >>\nendobj\n";
        $objects[6] = "6 0 obj\n<< /Length " . strlen($content) . " >>\nstream\n{$content}endstream\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }

    private function pdfEscape(string $str): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $str);
    }
}
