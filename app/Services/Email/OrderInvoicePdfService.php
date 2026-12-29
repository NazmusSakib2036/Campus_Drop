<?php

namespace App\Services\Email;

use App\Models\Order;

/**
 * Pure-PHP zero-dependency executive PDF invoice generator with embedded CampusDrop logo.
 * Customer PDF invoices strictly exclude all supplier information.
 */
class OrderInvoicePdfService
{
    private const PAGE_W = 595.0;
    private const PAGE_H = 842.0;

    public function generate(Order $order): string
    {
        $order->loadMissing(['items.product', 'user']);

        $addr = is_array($order->shipping_address) ? $order->shipping_address : [];
        $logoJpeg = $this->prepareLogoJpeg(public_path('images/logo-icon.jpg'));

        $stream = '';

        // 1. Top Branded Header Band (100% crisp WHITE theme with subtle amber + slate accent rules)
        $stream .= $this->rect(0, 738, self::PAGE_W, 104, [1, 1, 1], true);
        $stream .= $this->rect(40, 734, 515, 2.5, [0.96, 0.62, 0.04], true);
        $stream .= $this->line(40, 732, 555, 732, [0.89, 0.91, 0.94], 0.7);

        if ($logoJpeg !== null) {
            // Embed circular CampusDrop logo seamlessly on white header at x=40, y=756, 62x62 pt
            $stream .= "q\n62 0 0 62 40 756 cm\n/ImLogo Do\nQ\n";
            $brandX = 114;
        } else {
            $brandX = 40;
        }

        // Left Brand Wordmark (dark slate + amber on pure white)
        $campusW = 82.0;
        $stream .= $this->text($brandX, 793, 'Campus', 21, true, [0.06, 0.09, 0.16]);
        $stream .= $this->text($brandX + $campusW, 793, 'Drop', 21, true, [0.85, 0.47, 0.02]);
        $stream .= $this->text($brandX, 775, 'CUSTOMIZE CLOTH STORE', 8.2, true, [0.39, 0.45, 0.55]);
        $stream .= $this->text($brandX, 761, 'campusdrop.fabcodelabs.com', 7.8, false, [0.58, 0.64, 0.72]);

        // Right Invoice Title & Meta (dark slate on pure white)
        $stream .= $this->textRight(555, 798, 'ORDER INVOICE', 17, true, [0.06, 0.09, 0.16]);
        $stream .= $this->textRight(555, 778, '#' . (string) $order->order_number, 10.5, true, [0.85, 0.47, 0.02]);
        $issued = $order->created_at ? $order->created_at->format('M d, Y  h:i A') : now()->format('M d, Y  h:i A');
        $stream .= $this->textRight(555, 762, 'Issued: ' . $issued, 8, false, [0.47, 0.53, 0.62]);

        // 2. Two-Column Info Cards (BILL/SHIP TO + ORDER SUMMARY)
        $cardY = 610;
        $cardH = 104;

        // Left Card (white surface with subtle border)
        $stream .= $this->rect(40, $cardY, 248, $cardH, [1, 1, 1], true, [0.89, 0.91, 0.94], 0.8);
        $stream .= $this->rect(40, $cardY + $cardH - 3, 248, 3, [0.96, 0.62, 0.04], true);
        $stream .= $this->text(54, $cardY + 84, 'BILL / SHIP TO', 7.5, true, [0.47, 0.25, 0.92]);

        $customerName = $this->cleanText((string) ($addr['full_name'] ?? $order->user?->name ?? 'Customer'), 34);
        $phone = $this->cleanText((string) ($addr['phone'] ?? $order->user?->phone ?? 'N/A'), 30);
        $uni = $this->cleanText((string) ($addr['university'] ?? ''), 38);
        $street = $this->cleanText(trim(((string) ($addr['hall_or_hostel'] ?? '')) . ', ' . ((string) ($addr['city'] ?? '')), ', '), 40);
        $zone = $this->cleanText((string) ($addr['delivery_zone'] ?? ''), 40);

        $stream .= $this->text(54, $cardY + 67, $customerName, 10.5, true, [0.06, 0.09, 0.16]);
        $stream .= $this->text(54, $cardY + 51, 'Phone: ' . $phone, 8.5, false, [0.27, 0.33, 0.41]);
        if ($uni !== '' && strtoupper($uni) !== 'N/A') {
            $stream .= $this->text(54, $cardY + 37, $uni, 8, false, [0.39, 0.45, 0.55]);
            $stream .= $this->text(54, $cardY + 23, $street, 8, false, [0.39, 0.45, 0.55]);
            if ($zone !== '') {
                $stream .= $this->text(54, $cardY + 10, $zone, 7.5, false, [0.47, 0.53, 0.62]);
            }
        } else {
            $stream .= $this->text(54, $cardY + 36, $street, 8.5, false, [0.39, 0.45, 0.55]);
            if ($zone !== '') {
                $stream .= $this->text(54, $cardY + 21, $zone, 8, false, [0.47, 0.53, 0.62]);
            }
        }

        // Right Card (light violet accent bar, white card surface)
        $stream .= $this->rect(304, $cardY, 251, $cardH, [1, 1, 1], true, [0.89, 0.91, 0.94], 0.8);
        $stream .= $this->rect(304, $cardY + $cardH - 3, 251, 3, [0.49, 0.23, 0.93], true);
        $stream .= $this->text(318, $cardY + 84, 'ORDER & PAYMENT DETAILS', 7.5, true, [0.47, 0.25, 0.92]);

        // Customer-safe status label (never expose internal "Supplier Assigned" wording)
        $statusLabel = match ((string) $order->status) {
            'supplier_assigned' => 'Production Assigned',
            default => ucwords(str_replace('_', ' ', (string) $order->status)),
        };
        $payMethod = strtoupper((string) $order->payment_method);
        $payStatus = strtoupper((string) $order->payment_status);
        $totalQty = (int) $order->items->sum('quantity');

        $metaRows = [
            ['Order Number:', '#' . (string) $order->order_number],
            ['Order Status:', $statusLabel],
            ['Payment Method:', $payMethod],
            ['Payment Status:', $payStatus],
            ['Total Quantity:', $totalQty . ' pcs'],
        ];
        $my = $cardY + 66;
        foreach ($metaRows as [$k, $v]) {
            $stream .= $this->text(318, $my, $k, 8.3, false, [0.39, 0.45, 0.55]);
            $vColor = ($k === 'Payment Status:' && $payStatus === 'PAID') ? [0.02, 0.58, 0.41] : [0.06, 0.09, 0.16];
            $stream .= $this->textRight(541, $my, $this->cleanText($v, 28), 8.5, true, $vColor);
            $my -= 14;
        }

        // 3. Items Table Header (100% light theme — soft slate header bar with dark text)
        $tableTop = 582;
        $stream .= $this->rect(40, $tableTop - 25, 515, 25, [0.945, 0.96, 0.976], true, [0.85, 0.88, 0.92], 0.7);
        $stream .= $this->text(52, $tableTop - 16, 'ITEM DESCRIPTION', 7.8, true, [0.20, 0.25, 0.33]);
        $stream .= $this->textCenter(305, $tableTop - 16, 'SIZE', 7.8, true, [0.20, 0.25, 0.33]);
        $stream .= $this->textRight(378, $tableTop - 16, 'QTY', 7.8, true, [0.20, 0.25, 0.33]);
        $stream .= $this->textRight(462, $tableTop - 16, 'UNIT PRICE', 7.8, true, [0.20, 0.25, 0.33]);
        $stream .= $this->textRight(543, $tableTop - 16, 'TOTAL', 7.8, true, [0.20, 0.25, 0.33]);

        // 4. Items Table Rows
        $curY = $tableTop - 25;
        $rowIdx = 0;
        foreach ($order->items as $item) {
            if ($curY < 230) {
                break;
            }
            $rowH = 40;
            $curY -= $rowH;
            if ($rowIdx % 2 === 1) {
                $stream .= $this->rect(40, $curY, 515, $rowH, [0.975, 0.98, 0.99], true);
            } else {
                $stream .= $this->rect(40, $curY, 515, $rowH, [1, 1, 1], true);
            }
            $stream .= $this->line(40, $curY, 555, $curY, [0.89, 0.91, 0.94], 0.6);

            $rawTitle = (string) ($item->display_title ?? $item->product?->name ?? 'Custom Merchandise');
            $productName = (string) ($item->product?->name ?? '');
            if ($productName !== '' && $rawTitle !== $productName && str_contains(strtolower($rawTitle), 'my custom campus merch')) {
                $rawTitle = $productName;
            }
            $title = $this->cleanText($rawTitle, 46);
            $specParts = [];
            if (!empty($item->fabric_name)) {
                $specParts[] = 'Fabric: ' . $this->cleanText((string) $item->fabric_name, 42);
            }
            if (!empty($item->color_hex)) {
                $specParts[] = 'Color: ' . strtoupper((string) $item->color_hex);
            }
            $specLine = implode('  |  ', $specParts) ?: 'Standard CampusDrop Specification';

            $sizeStr = $this->cleanText((string) ($item->size ?: 'L'), 8);
            $qtyStr = (string) ((int) $item->quantity);
            $unitStr = 'BDT ' . number_format((float) $item->unit_price, 2);
            $totalStr = 'BDT ' . number_format((float) $item->total_price, 2);

            $stream .= $this->text(52, $curY + 23, $title, 9.2, true, [0.06, 0.09, 0.16]);
            $stream .= $this->text(52, $curY + 10, $specLine, 7.2, false, [0.47, 0.53, 0.62]);
            $stream .= $this->textCenter(305, $curY + 16, $sizeStr, 8.8, true, [0.27, 0.33, 0.41]);
            $stream .= $this->textRight(378, $curY + 16, $qtyStr, 9, false, [0.12, 0.16, 0.23]);
            $stream .= $this->textRight(462, $curY + 16, $unitStr, 8.5, false, [0.27, 0.33, 0.41]);
            $stream .= $this->textRight(543, $curY + 16, $totalStr, 9, true, [0.06, 0.09, 0.16]);
            $rowIdx++;
        }

        // Outer subtle table border
        $stream .= $this->rect(40, $curY, 515, $tableTop - $curY, null, false, [0.85, 0.88, 0.92], 0.7);

        // 5. Totals Section (Right) + Thank-You Note Box (Left)
        $totalsTop = $curY - 22;

        // Left Note Card
        $noteH = 92;
        $stream .= $this->rect(40, $totalsTop - $noteH, 250, $noteH, [0.98, 0.97, 1.0], true, [0.88, 0.85, 0.98], 0.8);
        $stream .= $this->text(54, $totalsTop - 19, 'NOTES & SUPPORT', 7.5, true, [0.47, 0.25, 0.92]);
        $stream .= $this->text(54, $totalsTop - 35, 'Thank you for ordering with CampusDrop!', 8.5, true, [0.06, 0.09, 0.16]);
        $stream .= $this->text(54, $totalsTop - 50, 'All custom apparel is quality-checked before', 7.6, false, [0.39, 0.45, 0.55]);
        $stream .= $this->text(54, $totalsTop - 62, 'dispatch. Inspect your items on delivery.', 7.6, false, [0.39, 0.45, 0.55]);
        $stream .= $this->text(54, $totalsTop - 78, 'Need help? Reply to your order email.', 7.6, true, [0.47, 0.25, 0.92]);

        // Right Totals Summary
        $tx = 318;
        $tw = 237;
        $sy = $totalsTop - 14;

        $stream .= $this->text($tx + 8, $sy, 'Subtotal', 9, false, [0.39, 0.45, 0.55]);
        $stream .= $this->textRight($tx + $tw - 8, $sy, 'BDT ' . number_format((float) $order->subtotal, 2), 9, true, [0.06, 0.09, 0.16]);
        $sy -= 18;

        if ((float) $order->discount > 0) {
            $stream .= $this->text($tx + 8, $sy, 'Discount', 9, false, [0.02, 0.58, 0.41]);
            $stream .= $this->textRight($tx + $tw - 8, $sy, '-BDT ' . number_format((float) $order->discount, 2), 9, true, [0.02, 0.58, 0.41]);
            $sy -= 18;
        }

        $shippingFee = (float) $order->shipping_fee;
        $stream .= $this->text($tx + 8, $sy, 'Delivery Charge', 9, false, [0.39, 0.45, 0.55]);
        if ($shippingFee > 0) {
            $stream .= $this->textRight($tx + $tw - 8, $sy, 'BDT ' . number_format($shippingFee, 2), 9, true, [0.06, 0.09, 0.16]);
        } else {
            $stream .= $this->textRight($tx + $tw - 8, $sy, 'FREE', 9, true, [0.02, 0.58, 0.41]);
        }
        $sy -= 20;

        // Highlighted Grand Total Banner (crisp light/white theme with soft amber tint & border)
        $bannerH = 34;
        $bannerY = $sy - $bannerH + 10;
        $stream .= $this->rect($tx, $bannerY, $tw, $bannerH, [1.0, 0.984, 0.922], true, [0.99, 0.85, 0.45], 0.9);
        $stream .= $this->rect($tx, $bannerY, 4, $bannerH, [0.96, 0.62, 0.04], true);
        $stream .= $this->text($tx + 14, $bannerY + 13, 'GRAND TOTAL', 9, true, [0.20, 0.25, 0.33]);
        $stream .= $this->textRight($tx + $tw - 10, $bannerY + 12, 'BDT ' . number_format((float) $order->total, 2), 12.5, true, [0.71, 0.33, 0.04]);

        // 6. Footer Bar (white surface with subtle top divider)
        $stream .= $this->rect(0, 0, self::PAGE_W, 52, [1, 1, 1], true);
        $stream .= $this->line(40, 52, 555, 52, [0.89, 0.91, 0.94], 0.8);
        $stream .= $this->textCenter(self::PAGE_W / 2, 30, 'Thank you for choosing CampusDrop!  |  campusdrop.fabcodelabs.com', 8.5, true, [0.27, 0.33, 0.41]);
        $stream .= $this->textCenter(self::PAGE_W / 2, 16, 'This is a computer-generated invoice and requires no signature.', 7.2, false, [0.58, 0.64, 0.72]);

        return $this->assemblePdf($stream, $logoJpeg);
    }

    private function prepareLogoJpeg(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }
        if (function_exists('imagecreatefromjpeg') && function_exists('imagecreatetruecolor')) {
            $src = @imagecreatefromjpeg($path);
            if ($src) {
                $target = 256;
                $dst = imagecreatetruecolor($target, $target);
                $white = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $white);

                $sw = imagesx($src);
                $sh = imagesy($src);
                $tmp = imagecreatetruecolor($target, $target);
                imagecopyresampled($tmp, $src, 0, 0, 0, 0, $target, $target, $sw, $sh);

                // Mask square logo corners into a crisp circle on pure white background
                $cx = $target / 2.0;
                $cy = $target / 2.0;
                $r = ($target / 2.0) - 2.0;
                for ($py = 0; $py < $target; $py++) {
                    for ($px = 0; $px < $target; $px++) {
                        $dx = $px - $cx + 0.5;
                        $dy = $py - $cy + 0.5;
                        if (($dx * $dx + $dy * $dy) <= ($r * $r)) {
                            $rgb = imagecolorat($tmp, $px, $py);
                            imagesetpixel($dst, $px, $py, $rgb);
                        }
                    }
                }
                imagedestroy($tmp);

                ob_start();
                imagejpeg($dst, null, 92);
                $data = (string) ob_get_clean();
                imagedestroy($src);
                imagedestroy($dst);
                if ($data !== '') {
                    return ['data' => $data, 'w' => $target, 'h' => $target];
                }
            }
        }
        $info = @getimagesize($path);
        $raw = @file_get_contents($path);
        if ($info && $raw && ($info[2] ?? null) === IMAGETYPE_JPEG) {
            return ['data' => $raw, 'w' => (int) $info[0], 'h' => (int) $info[1]];
        }
        return null;
    }

    private function assemblePdf(string $content, ?array $logo): string
    {
        $objects = [];
        $xObjectRef = '';
        $nextId = 7;

        $objects[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[2] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[4] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objects[5] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";

        if ($logo !== null) {
            $logoId = $nextId++;
            $xObjectRef = " /XObject << /ImLogo {$logoId} 0 R >>";
            $len = strlen($logo['data']);
            $objects[$logoId] = "{$logoId} 0 obj\n<< /Type /XObject /Subtype /Image /Width {$logo['w']} /Height {$logo['h']} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length {$len} >>\nstream\n{$logo['data']}\nendstream\nendobj\n";
        }

        $objects[3] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >>{$xObjectRef} >> /Contents 6 0 R >>\nendobj\n";
        $objects[6] = "6 0 obj\n<< /Length " . strlen($content) . " >>\nstream\n{$content}endstream\nendobj\n";

        ksort($objects);
        $maxId = max(array_keys($objects));
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        for ($i = 1; $i <= $maxId; $i++) {
            $offsets[$i] = strlen($pdf);
            $pdf .= $objects[$i];
        }
        $xrefPos = strlen($pdf);
        $count = $maxId + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }

    private function rect(float $x, float $y, float $w, float $h, ?array $fillRgb = null, bool $fill = false, ?array $strokeRgb = null, float $lw = 1.0): string
    {
        $out = "q\n";
        if ($fillRgb !== null) {
            $out .= sprintf("%.3f %.3f %.3f rg\n", $fillRgb[0], $fillRgb[1], $fillRgb[2]);
        }
        if ($strokeRgb !== null) {
            $out .= sprintf("%.3f %.3f %.3f RG %.2f w\n", $strokeRgb[0], $strokeRgb[1], $strokeRgb[2], $lw);
        }
        $op = ($fill && $strokeRgb !== null) ? 'B' : ($fill ? 'f' : 'S');
        $out .= sprintf("%.2f %.2f %.2f %.2f re %s\nQ\n", $x, $y, $w, $h, $op);
        return $out;
    }

    private function line(float $x1, float $y1, float $x2, float $y2, array $rgb, float $lw = 1.0): string
    {
        return sprintf("q\n%.3f %.3f %.3f RG %.2f w\n%.2f %.2f m %.2f %.2f l S\nQ\n", $rgb[0], $rgb[1], $rgb[2], $lw, $x1, $y1, $x2, $y2);
    }

    private function text(float $x, float $y, string $str, float $size, bool $bold, array $rgb): string
    {
        $font = $bold ? '/F2' : '/F1';
        $safe = $this->pdfEscape($this->cleanText($str));
        return sprintf("BT\n%s %.2f Tf\n%.3f %.3f %.3f rg\n1 0 0 1 %.2f %.2f Tm\n(%s) Tj\nET\n", $font, $size, $rgb[0], $rgb[1], $rgb[2], $x, $y, $safe);
    }

    private function textRight(float $rightX, float $y, string $str, float $size, bool $bold, array $rgb): string
    {
        $w = $this->estimateTextWidth($str, $size, $bold);
        return $this->text($rightX - $w, $y, $str, $size, $bold, $rgb);
    }

    private function textCenter(float $centerX, float $y, string $str, float $size, bool $bold, array $rgb): string
    {
        $w = $this->estimateTextWidth($str, $size, $bold);
        return $this->text($centerX - ($w / 2), $y, $str, $size, $bold, $rgb);
    }

    /**
     * Approximate Helvetica glyph width table (in em units) for crisp right/center alignment.
     */
    private function estimateTextWidth(string $str, float $size, bool $bold): float
    {
        $total = 0.0;
        $clean = $this->cleanText($str);
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $ch = $clean[$i];
            if ($ch === ' ') $w = 0.28;
            elseif (str_contains('iljI.,:;|!\'', $ch)) $w = 0.25;
            elseif (str_contains('ftJr()-[]', $ch)) $w = 0.34;
            elseif (str_contains('MWm', $ch)) $w = 0.85;
            elseif ($ch === '#') $w = 0.56;
            elseif (ctype_upper($ch)) $w = 0.70;
            elseif (ctype_digit($ch)) $w = 0.56;
            else $w = 0.51;
            $total += $w;
        }
        return $total * $size * ($bold ? 1.03 : 1.0);
    }

    private function cleanText(string $str, int $maxLen = 0): string
    {
        $s = preg_replace('/[^\x20-\x7E]/', ' ', $str);
        $s = trim((string) preg_replace('/\s+/', ' ', (string) $s));
        if ($maxLen > 0 && strlen($s) > $maxLen) {
            return substr($s, 0, $maxLen - 3) . '...';
        }
        return $s;
    }

    private function pdfEscape(string $str): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $str);
    }
}
