<?php

namespace App\Services;

use App\Models\Customization;
use App\Models\OrderItem;
use Illuminate\Support\Str;

class AiPrintFileGenerator
{
    public static function specFromCustomization(Customization $cust): array
    {
        $cfg = is_array($cust->config_json) ? $cust->config_json : [];
        $prod = $cust->product;
        $garmentType = $cfg['garment_type']
            ?? match ($prod?->default_model_type ?? '') {
                'tote' => 'bag',
                'jersey', 'tshirt', 'hoodie', 'cap' => $prod->default_model_type,
                default => 'jersey',
            };

        return [
            'title' => $cust->title ?: ($prod?->name ?? 'CampusDrop Custom Merch'),
            'garment_type' => $garmentType,
            'garment_size' => $cfg['garment_size'] ?? 'L',
            'fabric_name' => $cfg['fabric_name'] ?? 'Pro Performance Fabric',
            'color_mode' => $cfg['color_mode'] ?? 'gradient',
            'product_color' => $cfg['product_color'] ?? '#0F172A',
            'product_color_secondary' => $cfg['product_color_secondary'] ?? '#1D4ED8',
            'gradient_angle' => $cfg['gradient_angle'] ?? 'diagonal',
            'jersey_pattern' => $cfg['jersey_pattern'] ?? 'solid',
            'jersey_accent_color' => $cfg['jersey_accent_color'] ?? '#06B6D4',
            'pattern_scale' => max(0.5, min(2.2, (float) ($cfg['pattern_scale'] ?? 1.0))),
            'pattern_opacity' => max(0.1, min(1.0, (float) ($cfg['pattern_opacity'] ?? 0.85))),
            'collar_style' => $cfg['collar_style'] ?? 'vneck',
            'collar_color' => $cfg['collar_color'] ?? '#0B132B',
            'cuff_color' => $cfg['cuff_color'] ?? ($cfg['jersey_accent_color'] ?? '#06B6D4'),
            'sleeve_stripe' => (bool) ($cfg['sleeve_stripe'] ?? true),
            'sleeve_text' => $cfg['sleeve_text'] ?? '',
            'front_canvas' => $cfg['front_canvas'] ?? [],
            'back_canvas' => $cfg['back_canvas'] ?? [],
            'left_sleeve_canvas' => $cfg['left_sleeve_canvas'] ?? [],
            'right_sleeve_canvas' => $cfg['right_sleeve_canvas'] ?? [],
            'preview_front' => $cust->preview_front,
            'preview_back' => $cust->preview_back,
            'preview_left_sleeve' => $cfg['preview_left_sleeve'] ?? null,
            'preview_right_sleeve' => $cfg['preview_right_sleeve'] ?? null,
        ];
    }

    public static function specFromOrderItem(OrderItem $item): array
    {
        $data = is_array($item->customization_data) ? $item->customization_data : [];
        $isBulkRoster = ($data['type'] ?? '') === 'bulk_name_number';
        $cust = null;
        if (!$isBulkRoster && !empty($data['customization_id'])) {
            $cust = Customization::find($data['customization_id']);
        }

        // Fallback: match the buyer's customization created for the same product around/before this order item
        // (NEVER run for bulk_name_number orders, otherwise it leaks an unrelated old Customization!)
        if (!$isBulkRoster && !$cust && !empty($data) && $item->order) {
            $custQuery = Customization::where('user_id', $item->order->user_id)
                ->where('product_id', $item->product_id);
            if ($item->created_at) {
                $custQuery->where('created_at', '<=', $item->created_at->copy()->addMinutes(5));
            }
            $cust = $custQuery->latest()->first();
        }

        if ($isBulkRoster) {
            $prod = $item->product;
            $baseHex = ColorConverter::resolveHex($data['product_color'] ?? $data['color'] ?? $item->color, '#0F172A');
            $garmentType = match ($prod?->default_model_type ?? '') {
                'tote' => 'bag',
                'jersey', 'tshirt', 'hoodie', 'cap' => $prod->default_model_type,
                default => 'tshirt',
            };
            $frontArt = self::isValidImageSource($data['preview_front_transparent'] ?? null)
                ? $data['preview_front_transparent']
                : (self::isValidImageSource($data['preview_front'] ?? null) ? $data['preview_front'] : null);
            $backArt = self::isValidImageSource($data['preview_back_transparent'] ?? null)
                ? $data['preview_back_transparent']
                : (self::isValidImageSource($data['preview_back'] ?? null) ? $data['preview_back'] : null);

            return [
                'title' => $item->display_title,
                'garment_type' => $garmentType,
                'garment_size' => $item->size ?: 'MIXED',
                'fabric_name' => $item->fabric_name ?: 'Standard Campus Grade',
                'color_mode' => 'solid',
                'product_color' => $baseHex,
                'product_color_secondary' => $baseHex,
                'gradient_angle' => 'vertical',
                'jersey_pattern' => 'solid',
                'jersey_accent_color' => $baseHex,
                'pattern_scale' => 1.0,
                'pattern_opacity' => 0.0,
                'collar_style' => $garmentType === 'hoodie' ? 'hood' : 'crew',
                'collar_color' => $baseHex,
                'cuff_color' => $baseHex,
                'sleeve_stripe' => false,
                'sleeve_text' => '',
                'front_canvas' => [],
                'back_canvas' => [],
                'left_sleeve_canvas' => [],
                'right_sleeve_canvas' => [],
                'preview_front' => $frontArt,
                'preview_back' => $backArt,
                'preview_left_sleeve' => null,
                'preview_right_sleeve' => null,
            ];
        }

        $custCfg = ($cust && is_array($cust->config_json)) ? $cust->config_json : [];

        if ($cust && empty($data['front_canvas']) && empty($data['preview_front'])) {
            $spec = self::specFromCustomization($cust);
            $spec['title'] = $item->display_title;
            $spec['garment_size'] = $item->size ?: $spec['garment_size'];
            // Preserve valid product mockup fallback if customization preview is missing/corrupt
            if (!self::isValidImageSource($spec['preview_front'] ?? null)) {
                $spec['preview_front'] = self::pickFallbackPreview($item);
            }
            return $spec;
        }

        $prod = $item->product;
        $garmentType = $data['garment_type']
            ?? $custCfg['garment_type']
            ?? match ($prod?->default_model_type ?? '') {
                'tote' => 'bag',
                'jersey', 'tshirt', 'hoodie', 'cap' => $prod->default_model_type,
                default => 'jersey',
            };

        $frontPreview = $data['preview_front'] ?? $data['preview_front_url'] ?? $cust?->preview_front ?? null;
        if (!self::isValidImageSource($frontPreview)) {
            $frontPreview = self::pickFallbackPreview($item, $cust);
        }

        $backPreview = $data['preview_back'] ?? $data['preview_back_url'] ?? $cust?->preview_back ?? null;
        if (!self::isValidImageSource($backPreview)) {
            $backPreview = null;
        }

        return [
            'title' => $item->display_title,
            'garment_type' => $garmentType,
            'garment_size' => $item->size ?: ($data['garment_size'] ?? $custCfg['garment_size'] ?? 'L'),
            'fabric_name' => $item->fabric_name ?: ($data['fabric_name'] ?? $custCfg['fabric_name'] ?? 'Standard Campus Grade'),
            'color_mode' => $data['color_mode'] ?? $custCfg['color_mode'] ?? 'solid',
            'product_color' => ColorConverter::resolveHex($data['product_color'] ?? $custCfg['product_color'] ?? $item->color, '#0F172A'),
            'product_color_secondary' => ColorConverter::resolveHex($data['product_color_secondary'] ?? $custCfg['product_color_secondary'] ?? $item->color, '#1D4ED8'),
            'gradient_angle' => $data['gradient_angle'] ?? $custCfg['gradient_angle'] ?? 'diagonal',
            'jersey_pattern' => $data['jersey_pattern'] ?? $custCfg['jersey_pattern'] ?? 'solid',
            'jersey_accent_color' => ColorConverter::resolveHex($data['jersey_accent_color'] ?? $custCfg['jersey_accent_color'] ?? '#06B6D4', '#06B6D4'),
            'pattern_scale' => max(0.5, min(2.2, (float) ($data['pattern_scale'] ?? $custCfg['pattern_scale'] ?? 1.0))),
            'pattern_opacity' => max(0.1, min(1.0, (float) ($data['pattern_opacity'] ?? $custCfg['pattern_opacity'] ?? 0.85))),
            'collar_style' => $data['collar_style'] ?? $custCfg['collar_style'] ?? 'vneck',
            'collar_color' => ColorConverter::resolveHex($data['collar_color'] ?? $custCfg['collar_color'] ?? '#0B132B', '#0B132B'),
            'cuff_color' => ColorConverter::resolveHex($data['cuff_color'] ?? $custCfg['cuff_color'] ?? ($data['jersey_accent_color'] ?? '#06B6D4'), '#06B6D4'),
            'sleeve_stripe' => (bool) ($data['sleeve_stripe'] ?? $custCfg['sleeve_stripe'] ?? true),
            'sleeve_text' => $data['sleeve_text'] ?? $custCfg['sleeve_text'] ?? '',
            'front_canvas' => $data['front_canvas'] ?? $custCfg['front_canvas'] ?? [],
            'back_canvas' => $data['back_canvas'] ?? $custCfg['back_canvas'] ?? [],
            'left_sleeve_canvas' => $data['left_sleeve_canvas'] ?? $custCfg['left_sleeve_canvas'] ?? [],
            'right_sleeve_canvas' => $data['right_sleeve_canvas'] ?? $custCfg['right_sleeve_canvas'] ?? [],
            'preview_front' => $frontPreview,
            'preview_back' => $backPreview,
            'preview_left_sleeve' => self::isValidImageSource($data['preview_left_sleeve'] ?? $custCfg['preview_left_sleeve'] ?? null)
                ? ($data['preview_left_sleeve'] ?? $custCfg['preview_left_sleeve'])
                : null,
            'preview_right_sleeve' => self::isValidImageSource($data['preview_right_sleeve'] ?? $custCfg['preview_right_sleeve'] ?? null)
                ? ($data['preview_right_sleeve'] ?? $custCfg['preview_right_sleeve'])
                : null,
        ];
    }

    private static function isCatalogAssetPath(?string $source): bool
    {
        if (empty($source) || str_starts_with($source, 'data:image')) {
            return false;
        }
        $normalized = str_replace('\\', '/', strtolower($source));
        return str_contains($normalized, '/images/products/')
            || str_starts_with($normalized, 'images/products/')
            || str_contains($normalized, '/images/demos/')
            || str_starts_with($normalized, 'images/demos/');
    }

    public static function isImageVisiblyBlank(string $bytes): bool
    {
        if (!function_exists('imagecreatefromstring')) {
            return false;
        }
        $im = @imagecreatefromstring($bytes);
        if ($im === false) {
            return false;
        }
        $w = imagesx($im);
        $h = imagesy($im);
        $stepX = max(1, (int) floor($w / 40));
        $stepY = max(1, (int) floor($h / 40));
        $hasVisible = false;
        for ($y = 0; $y < $h; $y += $stepY) {
            for ($x = 0; $x < $w; $x += $stepX) {
                $alpha = (imagecolorat($im, $x, $y) >> 24) & 0x7F;
                if ($alpha < 120) {
                    $hasVisible = true;
                    break 2;
                }
            }
        }
        imagedestroy($im);
        return !$hasVisible;
    }

    private static function isValidImageSource(?string $source): bool
    {
        if (empty($source) || self::isCatalogAssetPath($source)) {
            return false;
        }
        $bytes = self::resolveImageBytes($source);
        if ($bytes === null || strlen($bytes) < 64) {
            return false;
        }
        // Accept valid SVG or valid raster image headers
        $head = ltrim(substr($bytes, 0, 200));
        if (str_starts_with($head, '<svg') || str_starts_with($head, '<?xml')) {
            return true;
        }
        $isRaster = str_starts_with($bytes, "\x89PNG")
            || str_starts_with($bytes, "\xFF\xD8\xFF")
            || str_starts_with($bytes, 'GIF8')
            || (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP');
        if (!$isRaster) {
            return false;
        }
        return !self::isImageVisiblyBlank($bytes);
    }

    private static function pickFallbackPreview(OrderItem $item, ?Customization $cust = null): ?string
    {
        if ($cust && self::isValidImageSource($cust->preview_front)) {
            return $cust->preview_front;
        }
        if ($item->design && self::isValidImageSource($item->design->preview_image ?? null)) {
            return $item->design->preview_image;
        }
        // Never paste full catalog garment mockups (/images/products/*.svg) inside cut-piece print panels.
        return null;
    }

    private static function isLightHex(string $hex): bool
    {
        $clean = ltrim($hex, '#');
        if (strlen($clean) === 3) {
            $clean = $clean[0] . $clean[0] . $clean[1] . $clean[1] . $clean[2] . $clean[2];
        }
        if (strlen($clean) !== 6 || !ctype_xdigit($clean)) {
            return false;
        }
        $r = hexdec(substr($clean, 0, 2));
        $g = hexdec(substr($clean, 2, 2));
        $b = hexdec(substr($clean, 4, 2));
        return ($r * 0.299 + $g * 0.587 + $b * 0.114) > 155;
    }

    /**
     * Render canvas text objects or a clean subtle empty-artwork label inside a panel when no raster preview exists.
     */
    private static function buildSvgPanelTextFallback(
        array $canvasJson,
        string $title,
        string $size,
        string $sideLabel,
        string $fillHex,
        float $centerX,
        float $centerY,
        float $maxWidth,
        bool $compact = false
    ): string {
        $isLight = self::isLightHex($fillHex);
        $fg = $isLight ? '#0F172A' : '#F8FAFC';
        $muted = $isLight ? '#475569' : '#CBD5E1';
        $pillBg = $isLight ? '#FFFFFF' : '#0F172A';
        $pillBorder = $isLight ? '#CBD5E1' : '#FFFFFF';
        $pillOpacity = $isLight ? '0.78' : '0.32';

        $lines = [];
        foreach (($canvasJson['objects'] ?? []) as $obj) {
            $type = $obj['type'] ?? '';
            if (in_array($type, ['i-text', 'text', 'textbox'], true) && !empty($obj['text'])) {
                $raw = trim(preg_replace('/\s+/', ' ', (string) $obj['text']));
                if ($raw !== '') {
                    $color = ColorConverter::resolveHex($obj['fill'] ?? $fg, $fg);
                    $lines[] = [
                        'text' => htmlspecialchars(Str::limit($raw, $compact ? 14 : 24, ''), ENT_QUOTES, 'UTF-8'),
                        'fill' => htmlspecialchars($color, ENT_QUOTES, 'UTF-8'),
                    ];
                }
            }
            if (count($lines) >= ($compact ? 2 : 4)) {
                break;
            }
        }

        if (!empty($lines)) {
            $out = '';
            $lineH = $compact ? 16 : 28;
            $startY = $centerY - ((count($lines) - 1) * $lineH) / 2;
            foreach ($lines as $i => $ln) {
                $y = round($startY + $i * $lineH, 1);
                $fs = $i === 0 ? ($compact ? 12 : 22) : ($compact ? 10 : 16);
                $out .= "<text x=\"{$centerX}\" y=\"{$y}\" fill=\"{$ln['fill']}\" font-size=\"{$fs}\" font-weight=\"900\" text-anchor=\"middle\" letter-spacing=\"1\">{$ln['text']}</text>";
            }
            return $out;
        }

        if ($compact) {
            $shortSide = htmlspecialchars($sideLabel, ENT_QUOTES, 'UTF-8');
            $sz = htmlspecialchars($size, ENT_QUOTES, 'UTF-8');
            return "<text x=\"{$centerX}\" y=\"" . ($centerY - 3) . "\" fill=\"{$fg}\" font-size=\"8.5\" font-weight=\"800\" text-anchor=\"middle\" opacity=\"0.85\">{$shortSide}</text>"
                . "<text x=\"{$centerX}\" y=\"" . ($centerY + 10) . "\" fill=\"{$muted}\" font-size=\"7.5\" font-weight=\"700\" text-anchor=\"middle\" opacity=\"0.85\">SIZE {$sz}</text>";
        }

        $safeTitle = htmlspecialchars(Str::limit($title, 30, '…'), ENT_QUOTES, 'UTF-8');
        $safeSide = htmlspecialchars($sideLabel, ENT_QUOTES, 'UTF-8');
        $safeSize = htmlspecialchars($size, ENT_QUOTES, 'UTF-8');
        $boxW = min(240, max(160, $maxWidth + 24));
        $boxX = round($centerX - $boxW / 2, 1);
        $boxY = round($centerY - 36, 1);

        return "<rect x=\"{$boxX}\" y=\"{$boxY}\" width=\"{$boxW}\" height=\"72\" rx=\"10\" fill=\"{$pillBg}\" fill-opacity=\"{$pillOpacity}\" stroke=\"{$pillBorder}\" stroke-opacity=\"0.4\" stroke-width=\"1\" />"
            . "<text x=\"{$centerX}\" y=\"" . ($centerY - 12) . "\" fill=\"{$fg}\" font-size=\"10.5\" font-weight=\"900\" text-anchor=\"middle\" letter-spacing=\"0.8\">{$safeSide}</text>"
            . "<text x=\"{$centerX}\" y=\"" . ($centerY + 7) . "\" fill=\"{$fg}\" font-size=\"10\" font-weight=\"700\" text-anchor=\"middle\" opacity=\"0.9\">{$safeTitle}</text>"
            . "<text x=\"{$centerX}\" y=\"" . ($centerY + 24) . "\" fill=\"{$muted}\" font-size=\"8.5\" font-weight=\"700\" text-anchor=\"middle\">SIZE {$safeSize} • NO CUSTOM ARTWORK</text>";
    }

    public static function saveAiFileForSpec(array $spec, string $prefix = 'design'): string
    {
        $dir = public_path('uploads/ai_files');
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }

        $safeSlug = Str::slug($spec['title'] ?? 'campusdrop') ?: 'campusdrop';
        $fileName = $prefix . '_' . $safeSlug . '_' . time() . '_' . Str::random(6) . '.ai';
        $binary = self::generatePdfAiBinary($spec);
        file_put_contents($dir . '/' . $fileName, $binary);

        return '/uploads/ai_files/' . $fileName;
    }

    /**
     * Generate Adobe Illustrator-compatible PDF 1.4 (.ai) CMYK cut-and-sew production pack
     * with ExtGState opacity layers, directional CMYK gradients, tiled vector patterns,
     * sleeve patterns + sponsor artwork XObjects, and garment-matched assembled mockups.
     */
    public static function generatePdfAiBinary(array $spec): string
    {
        $wPt = 1190;
        $hPt = 842;

        $c1 = ColorConverter::hexToCmyk($spec['product_color'] ?? '#0F172A');
        $c2 = ColorConverter::hexToCmyk(
            ($spec['color_mode'] ?? 'gradient') === 'gradient'
                ? ($spec['product_color_secondary'] ?? $c1['hex'])
                : $c1['hex']
        );
        $acc = ColorConverter::hexToCmyk($spec['jersey_accent_color'] ?? '#06B6D4');
        $col = ColorConverter::hexToCmyk($spec['collar_color'] ?? '#0B132B');
        $cuff = ColorConverter::hexToCmyk($spec['cuff_color'] ?? $acc['hex']);

        $title = self::pdfEscape((string) ($spec['title'] ?? 'CampusDrop Custom Merch'));
        $garmentRaw = strtolower((string) ($spec['garment_type'] ?? 'jersey'));
        $garment = self::pdfEscape(strtoupper($garmentRaw));
        $size = self::pdfEscape(strtoupper((string) ($spec['garment_size'] ?? 'L')));
        $fabric = self::pdfEscape((string) ($spec['fabric_name'] ?? 'Pro Performance Fabric'));
        $pattern = (string) ($spec['jersey_pattern'] ?? 'solid');
        $patternLabel = self::pdfEscape(strtoupper(str_replace('_', ' ', $pattern)));
        $gradientAngle = (string) ($spec['gradient_angle'] ?? 'diagonal');
        $collarStyle = (string) ($spec['collar_style'] ?? 'vneck');
        $collarLabel = self::pdfEscape(strtoupper($collarStyle));
        $sleeveText = self::pdfEscape((string) ($spec['sleeve_text'] ?? ''));
        $hasSleeves = in_array($garmentRaw, ['jersey', 'tshirt'], true);

        $fy = fn (float $y) => round($hPt - $y, 2);

        $stream = [];
        // White production artboard
        $stream[] = '/GSfull gs 0 0 0 0 k';
        $stream[] = "0 0 {$wPt} {$hPt} re f";

        // Header Bar (Always Light Studio Theme)
        $stream[] = '0.01 0.01 0.00 0.01 k';
        $stream[] = "0 {$fy(54)} {$wPt} 54 re f";
        $stream[] = '0.12 0.08 0.02 0.12 K 1 w';
        $stream[] = "0 {$fy(54)} m {$wPt} {$fy(54)} l S";

        // Accent Top Strip
        $stream[] = "{$acc['pdf']} k";
        $stream[] = "0 {$fy(5)} {$wPt} 5 re f";

        $stream[] = "BT /F2 15 Tf 0.15 0.10 0.00 0.85 k 28 {$fy(26)} Td (CAMPUSDROP  |  ADOBE ILLUSTRATOR CMYK CUT & SEW PRINT PACK (.AI)) Tj ET";
        $stream[] = "BT /F1 9.5 Tf 0.15 0.08 0.00 0.58 k 28 {$fy(43)} Td (PROJECT: {$title}   |   GARMENT: {$garment}   |   SIZE: {$size}   |   FABRIC: {$fabric}   |   PATTERN: {$patternLabel}) Tj ET";

        // Crop / Registration Marks
        $stream[] = '0 0 0 1 K 0.7 w';
        foreach ([[20, 70], [1170, 70], [20, 822], [1170, 822]] as [$cx, $cy]) {
            $stream[] = ($cx - 10) . " {$fy($cy)} m " . ($cx + 10) . " {$fy($cy)} l S";
            $stream[] = "{$cx} " . $fy($cy - 10) . " m {$cx} " . $fy($cy + 10) . " l S";
        }

        // 1 & 2. FRONT / BACK PANELS (Product-specific geometry & dimensions)
        $frontTitle = match ($garmentRaw) {
            'cap' => '01. FRONT CROWN PANEL  [7.2" x 4.6"  |  BLEED: 0.25"]',
            'bag' => '01. FRONT BAG PANEL  [14" x 16"  |  BLEED: 0.25"]',
            default => '01. FRONT BODICE PANEL  [21" x 29"  |  BLEED: 0.25"]',
        };
        $backTitle = match ($garmentRaw) {
            'cap' => '02. REAR ARCH & SNAPBACK PANEL  [7.2" x 4.2"  |  BLEED: 0.25"]',
            'bag' => '02. BACK BAG PANEL  [14" x 16"  |  BLEED: 0.25"]',
            default => '02. BACK BODICE PANEL  [21" x 29"  |  BLEED: 0.25"]',
        };

        self::appendPdfPanel(
            $stream, $hPt, 40, 95, 320, 435,
            $c1, $c2, $acc, $col,
            $pattern, $collarStyle, 'front', $garmentRaw, $gradientAngle
        );
        $stream[] = "BT /F2 10 Tf /GSfull gs 0 0 0 0.9 k 40 {$fy(86)} Td ({$frontTitle}) Tj ET";

        self::appendPdfPanel(
            $stream, $hPt, 395, 95, 320, 435,
            $c1, $c2, $acc, $col,
            $pattern, $collarStyle, 'back', $garmentRaw, $gradientAngle
        );
        $stream[] = "BT /F2 10 Tf /GSfull gs 0 0 0 0.9 k 395 {$fy(86)} Td ({$backTitle}) Tj ET";

        // 3, 4 & 5. PRODUCT-SPECIFIC SECONDARY PANELS (NO sleeves or collar on Cap / Bag!)
        if ($garmentRaw === 'cap') {
            self::appendPdfCapBrim($stream, $hPt, 40, 575, 320, 190, $c1, $c2, $col, $acc, $pattern, $gradientAngle);
            $stream[] = "BT /F2 10 Tf /GSfull gs 0 0 0 0.9 k 40 {$fy(566)} Td (03. CURVED BRIM / VISOR PANEL  [7.5\" x 2.8\"]) Tj ET";

            self::appendPdfCapSweatband($stream, $hPt, 395, 575, 320, 190, $col, $cuff, $acc);
            $stream[] = "BT /F2 10 Tf /GSfull gs 0 0 0 0.9 k 395 {$fy(566)} Td (04. SWEATBAND, STRAP & TOP BUTTON  [23\" x 1.5\"]) Tj ET";

            $stream[] = "/GSfull gs 0.04 0.02 0.00 0.04 k";
            $stream[] = "40 {$fy(826)} 675 30 re f";
            $stream[] = '0.2 0.2 0.2 0.45 K 0.7 w [5 3] 0 d';
            $stream[] = "40 {$fy(826)} 675 30 re S [] 0 d";
            $stream[] = "BT /F2 8.5 Tf 0 0 0 0.75 k 52 {$fy(816)} Td (NOTE: 6-PANEL SNAPBACK CAP — NO SLEEVE OR COLLAR PANELS REQUIRED) Tj ET";
        } elseif ($garmentRaw === 'bag') {
            self::appendPdfBagHandles($stream, $hPt, 40, 575, 320, 190, $col, $acc);
            $stream[] = "BT /F2 10 Tf /GSfull gs 0 0 0 0.9 k 40 {$fy(566)} Td (03. CARRY STRAP / HANDLE PAIR  [2 x 26\" x 1.25\"]) Tj ET";

            self::appendPdfBagGusset($stream, $hPt, 395, 575, 320, 190, $c1, $c2, $cuff, $acc, $gradientAngle);
            $stream[] = "BT /F2 10 Tf /GSfull gs 0 0 0 0.9 k 395 {$fy(566)} Td (04. BOTTOM GUSSET & BASE PANEL  [14\" x 4\"]) Tj ET";

            $stream[] = "/GSfull gs 0.04 0.02 0.00 0.04 k";
            $stream[] = "40 {$fy(826)} 675 30 re f";
            $stream[] = '0.2 0.2 0.2 0.45 K 0.7 w [5 3] 0 d';
            $stream[] = "40 {$fy(826)} 675 30 re S [] 0 d";
            $stream[] = "BT /F2 8.5 Tf 0 0 0 0.75 k 52 {$fy(816)} Td (NOTE: HEAVYWEIGHT TOTE BAG — NO SLEEVE OR COLLAR PANELS REQUIRED) Tj ET";
        } elseif ($garmentRaw === 'hoodie') {
            self::appendPdfHoodieHood($stream, $hPt, 40, 575, 320, 190, $col, $acc);
            $stream[] = "BT /F2 10 Tf /GSfull gs 0 0 0 0.9 k 40 {$fy(566)} Td (03. DOUBLE-LAYER HOOD PANEL  [11.5\" x 14\"]) Tj ET";

            self::appendPdfHoodiePocket($stream, $hPt, 395, 575, 320, 190, $c1, $c2, $acc, $gradientAngle);
            $stream[] = "BT /F2 10 Tf /GSfull gs 0 0 0 0.9 k 395 {$fy(566)} Td (04. KANGAROO POCKET PANEL  [15\" x 8.5\"]) Tj ET";

            $stream[] = "/GSfull gs {$cuff['pdf']} k";
            $stream[] = "40 {$fy(826)} 675 30 re f";
            $stream[] = "{$acc['pdf']} k";
            $stream[] = "40 {$fy(802)} 675 4 re f";
            $stream[] = '0 0 0 1 K 0.7 w [5 3] 0 d';
            $stream[] = "40 {$fy(826)} 675 30 re S [] 0 d";
            $stream[] = "BT /F2 9 Tf 0 0 0 0 k 52 {$fy(816)} Td (05. RIBBED WAISTBAND & DRAWSTRING SPEC  [20\" x 2.5\"  |  {$cuff['formatted']}]) Tj ET";
        } else {
            self::appendPdfSleeve($stream, $hPt, 40, 575, 320, 190, $c1, $c2, $cuff, $acc, $pattern, $gradientAngle, (bool) ($spec['sleeve_stripe'] ?? true), $sleeveText);
            $stream[] = "BT /F2 10 Tf /GSfull gs 0 0 0 0.9 k 40 {$fy(566)} Td (03. LEFT SLEEVE PANEL  [14.5\" x 9.5\"]) Tj ET";

            // 4. RIGHT SLEEVE BELL PANEL (x=395..715, y=575..765)
            self::appendPdfSleeve($stream, $hPt, 395, 575, 320, 190, $c1, $c2, $cuff, $acc, $pattern, $gradientAngle, (bool) ($spec['sleeve_stripe'] ?? true), $sleeveText);
            $stream[] = "BT /F2 10 Tf /GSfull gs 0 0 0 0.9 k 395 {$fy(566)} Td (04. RIGHT SLEEVE PANEL  [14.5\" x 9.5\"]) Tj ET";

            // 5. COLLAR RIBBING STRIP
            $stream[] = "/GSfull gs {$col['pdf']} k";
            $stream[] = "40 {$fy(826)} 675 30 re f";
            $stream[] = "{$acc['pdf']} k";
            $stream[] = "40 {$fy(802)} 675 4 re f";
            $stream[] = '0 0 0 1 K 0.7 w [5 3] 0 d';
            $stream[] = "40 {$fy(826)} 675 30 re S [] 0 d";
            $stream[] = "BT /F2 9 Tf 0 0 0 0 k 52 {$fy(816)} Td (05. COLLAR NECKBAND STRIP  [STYLE: {$collarLabel}  |  {$col['formatted']}]) Tj ET";
        }

        // 6. RIGHT TOP: LIGHT ASSEMBLED COMPOSITE MOCKUP CARD
        $stream[] = '/GSfull gs 0.02 0.01 0.00 0.02 k';
        $stream[] = "745 {$fy(530)} 405 435 re f";
        $stream[] = '0.15 0.10 0.02 0.18 K 1 w';
        $stream[] = "745 {$fy(530)} 405 435 re S";
        $mockHeading = $hasSleeves ? '06. ASSEMBLED FRONT & BACK MOCKUPS + CMYK ARTWORK' : '05. ASSEMBLED FRONT & BACK MOCKUPS + CMYK ARTWORK';
        $stream[] = "BT /F2 10 Tf 0.15 0.10 0.00 0.85 k 745 {$fy(86)} Td ({$mockHeading}) Tj ET";

        self::appendPdfAssembledMockup($stream, $hPt, 758, 122, 180, 225, $c1, $c2, $acc, $col, $cuff, $pattern, $collarStyle, 'front', $garmentRaw, $gradientAngle);
        self::appendPdfAssembledMockup($stream, $hPt, 958, 122, 180, 225, $c1, $c2, $acc, $col, $cuff, $pattern, $collarStyle, 'back', $garmentRaw, $gradientAngle);
        $stream[] = "BT /F2 8.5 Tf /GSfull gs 0.60 0.80 0.00 0.08 k 815 {$fy(362)} Td (ASSEMBLED FRONT) Tj ET";
        $stream[] = "BT /F2 8.5 Tf /GSfull gs 0.85 0.05 0.55 0.25 k 1018 {$fy(362)} Td (ASSEMBLED BACK) Tj ET";

        // CMYK Swatch Card
        $stream[] = '/GSfull gs 0.02 0.02 0.01 0.04 k';
        $stream[] = "745 {$fy(826)} 405 251 re f";
        $stream[] = '0.1 0.1 0.1 0.2 K 0.8 w';
        $stream[] = "745 {$fy(826)} 405 251 re S";
        $stream[] = "BT /F2 10 Tf 0 0 0 0.9 k 760 {$fy(588)} Td (PRINT SHOP CMYK COLOR SEPARATION SPEC) Tj ET";

        $swatches = match ($garmentRaw) {
            'hoodie' => [
                ['Body Primary', $c1],
                ['Body Gradient End', $c2],
                ['Pattern & Trim Accent', $acc],
                ['Hood / Neck Lining', $col],
                ['Ribbed Hem & Cuffs', $cuff],
            ],
            'cap' => [
                ['Crown Primary', $c1],
                ['Crown Gradient End', $c2],
                ['Pattern & Brim Accent', $acc],
                ['Brim / Visor Trim', $col],
                ['Sweatband / Button', $cuff],
            ],
            'bag' => [
                ['Bag Body Primary', $c1],
                ['Body Gradient End', $c2],
                ['Pattern & Print Accent', $acc],
                ['Handle Strap', $col],
                ['Base Gusset Trim', $cuff],
            ],
            default => [
                ['Body Primary', $c1],
                ['Body Gradient End', $c2],
                ['Pattern & Trim Accent', $acc],
                ['Collar Neckband', $col],
                ['Sleeve Cuff', $cuff],
            ],
        };
        $sy = 612;
        foreach ($swatches as [$label, $cmyk]) {
            $stream[] = "{$cmyk['pdf']} k";
            $stream[] = "760 {$fy($sy + 18)} 24 18 re f";
            $stream[] = '0 0 0 0.6 K 0.5 w';
            $stream[] = "760 {$fy($sy + 18)} 24 18 re S";
            $lbl = self::pdfEscape($label);
            $cmykTxt = self::pdfEscape("{$cmyk['formatted']}  ({$cmyk['hex']})");
            $stream[] = "BT /F2 8.5 Tf 0 0 0 0.9 k 794 {$fy($sy + 8)} Td ({$lbl}) Tj ET";
            $stream[] = "BT /F1 8.5 Tf 0 0 0 0.65 k 794 {$fy($sy + 19)} Td ({$cmykTxt}) Tj ET";
            $sy += 38;
        }

        // Embed Transparent Artwork XObjects onto Panels 01-04 AND Section 06 Assembled Mockups
        $xObjects = [];
        $extraObjs = [];
        $objIdx = 6;

        // Place Front & Back Artwork cleanly inside product geometry (reject catalog stock images)
        $frontImgData = self::isValidImageSource($spec['preview_front'] ?? null)
            ? self::resolveImageBytes($spec['preview_front'] ?? null)
            : null;
        if ($frontImgData) {
            $parsed = self::buildPdfImageObjects($frontImgData, $objIdx);
            if ($parsed) {
                $objIdx = $parsed['nextId'];
                foreach ($parsed['objects'] as $id => $body) {
                    $extraObjs[$id] = $body;
                }
                $xObjects['ImFront'] = $parsed['imageId'];
                if ($garmentRaw === 'cap') {
                    $stream[] = "/GSfull gs q 168 0 0 132 116 {$fy(395)} cm /ImFront Do Q";
                } elseif ($garmentRaw === 'bag') {
                    $stream[] = "/GSfull gs q 220 0 0 265 90 {$fy(445)} cm /ImFront Do Q";
                } else {
                    $stream[] = "/GSfull gs q 220 0 0 290 90 {$fy(482)} cm /ImFront Do Q";
                }
                [$ax, $ay, $aw, $ah] = self::assembledArtworkRect($garmentRaw, 758, 122, 180, 225);
                $stream[] = "/GSfull gs q {$aw} 0 0 {$ah} {$ax} {$fy($ay + $ah)} cm /ImFront Do Q";
            }
        }

        $backImgData = self::isValidImageSource($spec['preview_back'] ?? null)
            ? self::resolveImageBytes($spec['preview_back'] ?? null)
            : null;
        if ($backImgData) {
            $parsed = self::buildPdfImageObjects($backImgData, $objIdx);
            if ($parsed) {
                $objIdx = $parsed['nextId'];
                foreach ($parsed['objects'] as $id => $body) {
                    $extraObjs[$id] = $body;
                }
                $xObjects['ImBack'] = $parsed['imageId'];
                if ($garmentRaw === 'cap') {
                    $stream[] = "/GSfull gs q 154 0 0 105 478 {$fy(350)} cm /ImBack Do Q";
                } elseif ($garmentRaw === 'bag') {
                    $stream[] = "/GSfull gs q 220 0 0 265 445 {$fy(445)} cm /ImBack Do Q";
                } else {
                    $stream[] = "/GSfull gs q 220 0 0 290 445 {$fy(482)} cm /ImBack Do Q";
                }
                [$ax, $ay, $aw, $ah] = self::assembledArtworkRect($garmentRaw, 958, 122, 180, 225);
                $stream[] = "/GSfull gs q {$aw} 0 0 {$ah} {$ax} {$fy($ay + $ah)} cm /ImBack Do Q";
            }
        }

        if ($hasSleeves) {
            $leftSleeveImgData = self::isValidImageSource($spec['preview_left_sleeve'] ?? null)
                ? self::resolveImageBytes($spec['preview_left_sleeve'] ?? null)
                : null;
            if ($leftSleeveImgData) {
                $parsed = self::buildPdfImageObjects($leftSleeveImgData, $objIdx);
                if ($parsed) {
                    $objIdx = $parsed['nextId'];
                    foreach ($parsed['objects'] as $id => $body) {
                        $extraObjs[$id] = $body;
                    }
                    $xObjects['ImLSleeve'] = $parsed['imageId'];
                    $stream[] = "/GSfull gs q 160 0 0 92 120 {$fy(732)} cm /ImLSleeve Do Q";
                    $syOff = $garmentRaw === 'hoodie' ? 84 : 58;
                    self::appendRotatedXObject($stream, 'ImLSleeve', 758 + 26, $fy(122 + $syOff), 26, 15, 22);
                    self::appendRotatedXObject($stream, 'ImLSleeve', 958 + 154, $fy(122 + $syOff), 26, 15, -22);
                }
            }

            $rightSleeveImgData = self::isValidImageSource($spec['preview_right_sleeve'] ?? null)
                ? self::resolveImageBytes($spec['preview_right_sleeve'] ?? null)
                : null;
            if ($rightSleeveImgData) {
                $parsed = self::buildPdfImageObjects($rightSleeveImgData, $objIdx);
                if ($parsed) {
                    $objIdx = $parsed['nextId'];
                    foreach ($parsed['objects'] as $id => $body) {
                        $extraObjs[$id] = $body;
                    }
                    $xObjects['ImRSleeve'] = $parsed['imageId'];
                    $stream[] = "/GSfull gs q 160 0 0 92 475 {$fy(732)} cm /ImRSleeve Do Q";
                    $syOff = $garmentRaw === 'hoodie' ? 84 : 58;
                    self::appendRotatedXObject($stream, 'ImRSleeve', 758 + 154, $fy(122 + $syOff), 26, 15, -22);
                    self::appendRotatedXObject($stream, 'ImRSleeve', 958 + 26, $fy(122 + $syOff), 26, 15, 22);
                }
            }
        }

        self::appendCanvasVectorTexts($stream, $hPt, $spec['front_canvas'] ?? [], 765, 395, 'FRONT VECTOR TEXTS');
        self::appendCanvasVectorTexts($stream, $hPt, $spec['back_canvas'] ?? [], 965, 395, 'BACK VECTOR TEXTS');

        $streamStr = implode("\n", $stream);
        $contentId = $objIdx;

        $xObjDict = '';
        if (!empty($xObjects)) {
            $pairs = [];
            foreach ($xObjects as $name => $id) {
                $pairs[] = "/{$name} {$id} 0 R";
            }
            $xObjDict = '/XObject << ' . implode(' ', $pairs) . ' >>';
        }

        $extGsDict = '/ExtGState << '
            . '/GSfull << /Type /ExtGState /ca 1 /CA 1 >> '
            . '/GSpat << /Type /ExtGState /ca 0.44 /CA 0.44 >> '
            . '/GSsoft << /Type /ExtGState /ca 0.16 /CA 0.16 >> '
            . '/GSdark << /Type /ExtGState /ca 0.22 /CA 0.22 >> '
            . '/GSlight << /Type /ExtGState /ca 0.09 /CA 0.09 >> '
            . '/GSstrong << /Type /ExtGState /ca 0.85 /CA 0.85 >> '
            . '>>';

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$wPt} {$hPt}] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> {$extGsDict} {$xObjDict} >> /Contents {$contentId} 0 R >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>",
        ];
        foreach ($extraObjs as $id => $body) {
            $objects[$id] = $body;
        }
        $objects[$contentId] = "<< /Length " . strlen($streamStr) . " >>\nstream\n{$streamStr}\nendstream";
        ksort($objects);

        $pdf = "%PDF-1.4\n%CampusDrop-AI-CMYK\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R /Info << /Title ({$title} - CampusDrop CMYK) /Creator (CampusDrop 2D Studio Pro) >> >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    /**
     * Build a full-section sublimation cut-and-sew SVG sheet (for Admin Direct View).
     */
    public static function buildAllSectionsSvg(array $spec): string
    {
        $c1 = htmlspecialchars(ColorConverter::resolveHex($spec['product_color'] ?? '#0F172A'), ENT_QUOTES, 'UTF-8');
        $c2 = htmlspecialchars(
            ($spec['color_mode'] ?? 'gradient') === 'gradient'
                ? ColorConverter::resolveHex($spec['product_color_secondary'] ?? $c1)
                : $c1,
            ENT_QUOTES,
            'UTF-8'
        );
        $acc = htmlspecialchars(ColorConverter::resolveHex($spec['jersey_accent_color'] ?? '#06B6D4'), ENT_QUOTES, 'UTF-8');
        $col = htmlspecialchars(ColorConverter::resolveHex($spec['collar_color'] ?? '#0B132B'), ENT_QUOTES, 'UTF-8');
        $cuff = htmlspecialchars(ColorConverter::resolveHex($spec['cuff_color'] ?? $acc), ENT_QUOTES, 'UTF-8');

        $cmyk1 = ColorConverter::hexToCmyk($c1);
        $cmyk2 = ColorConverter::hexToCmyk($c2);
        $cmykAcc = ColorConverter::hexToCmyk($acc);

        $title = htmlspecialchars((string) ($spec['title'] ?? 'Custom Merch'), ENT_QUOTES, 'UTF-8');
        $fabric = htmlspecialchars((string) ($spec['fabric_name'] ?? 'Pro Performance Fabric'), ENT_QUOTES, 'UTF-8');
        $size = htmlspecialchars(strtoupper((string) ($spec['garment_size'] ?? 'L')), ENT_QUOTES, 'UTF-8');
        $garmentRaw = strtolower((string) ($spec['garment_type'] ?? 'jersey'));
        $garmentUpper = htmlspecialchars(strtoupper($garmentRaw), ENT_QUOTES, 'UTF-8');
        $pattern = (string) ($spec['jersey_pattern'] ?? 'solid');
        $patternUpper = htmlspecialchars(strtoupper(str_replace('_', ' ', $pattern)), ENT_QUOTES, 'UTF-8');
        $gradientAngle = (string) ($spec['gradient_angle'] ?? 'diagonal');
        $collarStyle = (string) ($spec['collar_style'] ?? 'vneck');
        $sleeveText = htmlspecialchars((string) ($spec['sleeve_text'] ?? ''), ENT_QUOTES, 'UTF-8');
        $hasSleeves = in_array($garmentRaw, ['jersey', 'tshirt'], true);

        $gradDef = match ($gradientAngle) {
            'horizontal' => ['0%', '50%', '100%', '50%'],
            'vertical' => ['50%', '0%', '50%', '100%'],
            default => ['0%', '0%', '100%', '100%'],
        };
        $gradFillAttr = $gradientAngle === 'radial' ? 'url(#aiSheetRadial)' : 'url(#aiSheetGrad)';

        $frontPreviewValid = self::isValidImageSource($spec['preview_front'] ?? null) ? $spec['preview_front'] : null;
        $backPreviewValid = self::isValidImageSource($spec['preview_back'] ?? null) ? $spec['preview_back'] : null;
        $leftSleeveValid = self::isValidImageSource($spec['preview_left_sleeve'] ?? null) ? $spec['preview_left_sleeve'] : null;
        $rightSleeveValid = self::isValidImageSource($spec['preview_right_sleeve'] ?? null) ? $spec['preview_right_sleeve'] : null;

        $frontHref = self::toDataUri($frontPreviewValid);
        $backHref = self::toDataUri($backPreviewValid);
        $leftSleeveHref = self::toDataUri($leftSleeveValid, 55, 42, 170, 90);
        $rightSleeveHref = self::toDataUri($rightSleeveValid, 55, 42, 170, 90);

        $frontMockArt = self::toDataUri($frontPreviewValid, 58, 72, 104, 140);
        $backMockArt = self::toDataUri($backPreviewValid, 58, 72, 104, 140);
        $lSlMockFront = $hasSleeves ? self::toDataUri($leftSleeveValid, 18, 66, 36, 22, -24, 36, 77) : '';
        $rSlMockFront = $hasSleeves ? self::toDataUri($rightSleeveValid, 166, 66, 36, 22, 24, 184, 77) : '';
        $lSlMockBack = $hasSleeves ? self::toDataUri($rightSleeveValid, 18, 66, 36, 22, -24, 36, 77) : '';
        $rSlMockBack = $hasSleeves ? self::toDataUri($leftSleeveValid, 166, 66, 36, 22, 24, 184, 77) : '';

        $rawTitle = (string) ($spec['title'] ?? 'Custom Merch');
        $rawSize = strtoupper((string) ($spec['garment_size'] ?? 'L'));
        $frontCenterY = $garmentRaw === 'cap' ? 185 : 196;
        $frontFallbackMarkup = $frontHref === ''
            ? self::buildSvgPanelTextFallback($spec['front_canvas'] ?? [], $rawTitle, $rawSize, 'FRONT PANEL', $c1, 150, $frontCenterY, 210, false)
            : '';
        $backFallbackMarkup = $backHref === ''
            ? self::buildSvgPanelTextFallback($spec['back_canvas'] ?? [], $rawTitle, $rawSize, 'BACK PANEL', $c1, 150, $frontCenterY, 210, false)
            : '';
        $frontMockFallback = $frontMockArt === ''
            ? self::buildSvgPanelTextFallback($spec['front_canvas'] ?? [], $rawTitle, $rawSize, 'FRONT', $c1, 110, $garmentRaw === 'cap' ? 132 : 146, 96, true)
            : '';
        $backMockFallback = $backMockArt === ''
            ? self::buildSvgPanelTextFallback($spec['back_canvas'] ?? [], $rawTitle, $rawSize, 'BACK', $c1, 110, $garmentRaw === 'cap' ? 132 : 146, 96, true)
            : '';
        $sleeveTextColor = self::isLightHex($c1) ? '#0F172A' : '#FFFFFF';
        $leftSleeveFallback = ($leftSleeveHref === '' && $sleeveText === '')
            ? self::buildSvgPanelTextFallback($spec['left_sleeve_canvas'] ?? [], $rawTitle, $rawSize, 'L SLEEVE', $c1, 140, 88, 130, true)
            : '';
        $rightSleeveFallback = ($rightSleeveHref === '' && $sleeveText === '')
            ? self::buildSvgPanelTextFallback($spec['right_sleeve_canvas'] ?? [], $rawTitle, $rawSize, 'R SLEEVE', $c1, 140, 88, 130, true)
            : '';

        $patScale = max(0.5, min(2.2, (float) ($spec['pattern_scale'] ?? 1.0)));
        $patOpacity = max(0.1, min(1.0, (float) ($spec['pattern_opacity'] ?? 0.85)));
        $graphicPatDefs = GraphicPatternLibrary::svgDefs($acc, 'aiGp', $patScale);
        $patMarkup = self::buildPatternSvgMarkup($pattern, $acc, $patOpacity);
        $mockupPatMarkup = self::buildMockupPatternSvgMarkup($pattern, $acc, $garmentRaw, $patOpacity);
        $sleevePatMarkup = in_array($pattern, ['geometric_shards', 'polygonal_web', 'camo_splash', 'hex_mesh', 'circuit'], true) || GraphicPatternLibrary::find($pattern)
            ? $patMarkup
            : "<g transform=\"scale(0.93, 0.43)\">{$patMarkup}</g>";
        $frontCollarStroke = $hasSleeves
            ? ($collarStyle === 'crew'
                ? "<path d=\"M95,0 C115,38 185,38 205,0\" fill=\"none\" stroke=\"{$col}\" stroke-width=\"5\" stroke-linecap=\"round\" />"
                : "<path d=\"M95,0 L150,52 L205,0\" fill=\"none\" stroke=\"{$col}\" stroke-width=\"5\" stroke-linecap=\"round\" />")
            : '';
        $backCollarStroke = $hasSleeves
            ? "<path d=\"M95,0 C118,22 182,22 205,0\" fill=\"none\" stroke=\"{$col}\" stroke-width=\"5\" stroke-linecap=\"round\" />"
            : '';
        $mockFrontCollarStroke = $hasSleeves
            ? ($collarStyle === 'crew'
                ? "<path d=\"M76,62 C95,84 125,84 144,62\" fill=\"none\" stroke=\"{$col}\" stroke-width=\"4\" stroke-linecap=\"round\" />"
                : "<path d=\"M76,62 L110,92 L144,62\" fill=\"none\" stroke=\"{$col}\" stroke-width=\"4\" stroke-linecap=\"round\" />")
            : '';
        $mockBackCollarStroke = $hasSleeves
            ? "<path d=\"M76,62 C95,72 125,72 144,62\" fill=\"none\" stroke=\"{$col}\" stroke-width=\"4\" stroke-linecap=\"round\" />"
            : '';

        $frontCut = match ($garmentRaw) {
            'cap' => 'M30,275 C32,120 75,65 150,65 C225,65 268,120 270,275 Z',
            'bag' => 'M35,38 L265,38 L256,338 L44,338 Z',
            'hoodie' => 'M95,0 C115,38 185,38 205,0 L285,22 L285,360 L15,360 L15,22 Z',
            default => ($collarStyle === 'crew'
                ? 'M95,0 C115,38 185,38 205,0 L285,22 L285,360 L15,360 L15,22 Z'
                : 'M95,0 L150,52 L205,0 L285,22 L285,360 L15,360 L15,22 Z'),
        };
        $backCut = match ($garmentRaw) {
            'cap' => 'M30,275 C32,120 75,65 150,65 C225,65 268,120 270,275 L205,275 A55,55 0 0 0 95,275 Z',
            'bag' => 'M35,38 L265,38 L256,338 L44,338 Z',
            default => 'M95,0 C118,22 182,22 205,0 L285,22 L285,360 L15,360 L15,22 Z',
        };
        $collarCut = $frontCut;

        $svgFrontLabel = match ($garmentRaw) {
            'cap' => '01. FRONT CROWN PANEL (7.2&quot; x 4.6&quot;)',
            'bag' => '01. FRONT BAG PANEL (14&quot; x 16&quot;)',
            default => '01. FRONT PANEL (CUT PIECE • 21&quot; x 29&quot;)',
        };
        $svgBackLabel = match ($garmentRaw) {
            'cap' => '02. REAR ARCH &amp; SNAPBACK (7.2&quot; x 4.2&quot;)',
            'bag' => '02. BACK BAG PANEL (14&quot; x 16&quot;)',
            default => '02. BACK PANEL (CUT PIECE • 21&quot; x 29&quot;)',
        };

        $svgLowerPanels = match ($garmentRaw) {
            'cap' => <<<SUB
  <g transform="translate(36, 510)">
    <text x="0" y="-10" fill="#0369A1" font-size="11" font-weight="800">03. CURVED BRIM / VISOR PANEL (7.5" x 2.8")</text>
    <path d="M18,125 C55,22 225,22 262,125 Q140,86 18,125 Z" fill="{$col}" stroke="#475569" stroke-width="2" stroke-dasharray="5 3" />
    <path d="M46,108 C80,44 200,44 234,108" fill="none" stroke="{$acc}" stroke-width="2" opacity="0.75" />
    <path d="M68,100 C95,60 185,60 212,100" fill="none" stroke="#FFFFFF" stroke-width="1" stroke-dasharray="4 3" opacity="0.5" />
  </g>
  <g transform="translate(376, 510)">
    <text x="0" y="-10" fill="#B45309" font-size="11" font-weight="800">04. SWEATBAND &amp; TOP BUTTON (23" x 1.5")</text>
    <rect x="16" y="42" width="248" height="34" rx="4" fill="{$cuff}" stroke="#475569" stroke-width="1.5" stroke-dasharray="5 3" />
    <rect x="16" y="68" width="248" height="4" fill="{$acc}" />
    <circle cx="140" cy="116" r="18" fill="{$cuff}" stroke="#475569" stroke-width="1.5" stroke-dasharray="3 2" />
    <text x="140" y="148" fill="#475569" font-size="10" font-weight="700" text-anchor="middle">TOP CROWN BUTTON SPEC</text>
  </g>
  <g transform="translate(36, 700)">
    <rect x="0" y="0" width="640" height="42" rx="8" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.2" stroke-dasharray="5 3" />
    <text x="320" y="26" fill="#334155" font-size="11" font-weight="700" text-anchor="middle">6-PANEL SNAPBACK CAP — NO SLEEVE OR COLLAR PANELS REQUIRED</text>
  </g>
SUB,
            'bag' => <<<SUB
  <g transform="translate(36, 510)">
    <text x="0" y="-10" fill="#0369A1" font-size="11" font-weight="800">03. CARRY STRAP / HANDLE PAIR (2 x 26" x 1.25")</text>
    <rect x="14" y="34" width="252" height="28" rx="4" fill="{$col}" stroke="#475569" stroke-width="1.5" stroke-dasharray="5 3" />
    <rect x="14" y="88" width="252" height="28" rx="4" fill="{$col}" stroke="#475569" stroke-width="1.5" stroke-dasharray="5 3" />
    <rect x="26" y="34" width="24" height="28" fill="none" stroke="{$acc}" stroke-width="1.5" />
    <rect x="230" y="34" width="24" height="28" fill="none" stroke="{$acc}" stroke-width="1.5" />
    <rect x="26" y="88" width="24" height="28" fill="none" stroke="{$acc}" stroke-width="1.5" />
    <rect x="230" y="88" width="24" height="28" fill="none" stroke="{$acc}" stroke-width="1.5" />
  </g>
  <g transform="translate(376, 510)">
    <text x="0" y="-10" fill="#B45309" font-size="11" font-weight="800">04. BOTTOM GUSSET &amp; BASE PANEL (14" x 4")</text>
    <rect x="16" y="42" width="248" height="72" rx="6" fill="{$cuff}" stroke="#475569" stroke-width="1.5" stroke-dasharray="5 3" />
    <line x1="16" y1="78" x2="264" y2="78" stroke="#FFFFFF" stroke-width="1.2" stroke-dasharray="6 4" opacity="0.65" />
    <text x="140" y="138" fill="#475569" font-size="10" font-weight="700" text-anchor="middle">FOLD &amp; REINFORCED BOX CORNER LINE</text>
  </g>
  <g transform="translate(36, 700)">
    <rect x="0" y="0" width="640" height="42" rx="8" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.2" stroke-dasharray="5 3" />
    <text x="320" y="26" fill="#334155" font-size="11" font-weight="700" text-anchor="middle">HEAVYWEIGHT TOTE BAG — NO SLEEVE OR COLLAR PANELS REQUIRED</text>
  </g>
SUB,
            'hoodie' => <<<SUB
  <g transform="translate(36, 510)">
    <text x="0" y="-10" fill="#0369A1" font-size="11" font-weight="800">03. DOUBLE-LAYER HOOD PANEL (11.5" x 14")</text>
    <path d="M88,128 C74,64 102,16 154,18 C194,20 210,56 196,94 L182,128 Z" fill="{$col}" stroke="#475569" stroke-width="2" stroke-dasharray="5 3" />
    <path d="M168,36 C178,60 174,88 164,116" fill="none" stroke="{$acc}" stroke-width="2" stroke-dasharray="4 3" />
    <circle cx="156" cy="96" r="5" fill="#F8FAFC" stroke="#475569" stroke-width="1.5" />
    <text x="140" y="148" fill="#475569" font-size="10" font-weight="700" text-anchor="middle">CURVED HOOD PROFILE + EYELET</text>
  </g>
  <g transform="translate(376, 510)">
    <text x="0" y="-10" fill="#B45309" font-size="11" font-weight="800">04. KANGAROO POCKET PANEL (15" x 8.5")</text>
    <path d="M62,28 L218,28 L244,74 L224,122 L56,122 L36,74 Z" fill="{$c1}" stroke="#475569" stroke-width="2" stroke-dasharray="5 3" />
    <path d="M62,28 L36,74 M218,28 L244,74" fill="none" stroke="{$acc}" stroke-width="3" stroke-linecap="round" />
    <text x="140" y="148" fill="#475569" font-size="10" font-weight="700" text-anchor="middle">FRONT POUCH + SIDE ENTRY OPENING</text>
  </g>
  <g transform="translate(36, 700)">
    <text x="0" y="-10" fill="#B45309" font-size="11" font-weight="800">05. RIBBED WAISTBAND &amp; DRAWSTRING SPEC (20" x 2.5")</text>
    <rect x="0" y="0" width="640" height="42" rx="4" fill="{$cuff}" stroke="#475569" stroke-width="1.5" stroke-dasharray="5 3" />
    <rect x="0" y="28" width="640" height="6" fill="{$acc}" />
  </g>
SUB,
            default => <<<SUB
  <g transform="translate(36, 510)">
    <text x="0" y="-10" fill="#0369A1" font-size="11" font-weight="800">03. LEFT SLEEVE (14.5" x 9.5")</text>
    <g clip-path="url(#clipSleeve)">
      <rect x="0" y="0" width="280" height="160" fill="{$gradFillAttr}" />
      {$sleevePatMarkup}
      <rect x="0" y="130" width="280" height="24" fill="{$cuff}" />
      {$leftSleeveHref}
      {$leftSleeveFallback}
      <text x="140" y="96" fill="{$sleeveTextColor}" font-size="14" font-weight="900" text-anchor="middle">{$sleeveText}</text>
    </g>
    <path d="M15,120 C50,18 230,18 265,120 L250,152 L30,152 Z" fill="none" stroke="#475569" stroke-width="2" stroke-dasharray="5 3" />
  </g>

  <g transform="translate(376, 510)">
    <text x="0" y="-10" fill="#0369A1" font-size="11" font-weight="800">04. RIGHT SLEEVE (14.5" x 9.5")</text>
    <g clip-path="url(#clipSleeve)">
      <rect x="0" y="0" width="280" height="160" fill="{$gradFillAttr}" />
      {$sleevePatMarkup}
      <rect x="0" y="130" width="280" height="24" fill="{$cuff}" />
      {$rightSleeveHref}
      {$rightSleeveFallback}
      <text x="140" y="96" fill="{$sleeveTextColor}" font-size="14" font-weight="900" text-anchor="middle">{$sleeveText}</text>
    </g>
    <path d="M15,120 C50,18 230,18 265,120 L250,152 L30,152 Z" fill="none" stroke="#475569" stroke-width="2" stroke-dasharray="5 3" />
  </g>

  <g transform="translate(36, 700)">
    <text x="0" y="-10" fill="#B45309" font-size="11" font-weight="800">05. COLLAR / NECKBAND TRIM (20" x 1.5")</text>
    <rect x="0" y="0" width="640" height="42" rx="4" fill="{$col}" stroke="#475569" stroke-width="1.5" stroke-dasharray="5 3" />
    <rect x="0" y="28" width="640" height="6" fill="{$acc}" />
  </g>
SUB,
        };

        $mockupBodyClip = match ($garmentRaw) {
            'hoodie' => 'M55,44 C75,62 145,62 165,44 L206,72 L190,152 L166,144 L166,244 L54,244 L54,144 L30,152 L14,72 Z',
            'bag' => 'M42,72 L178,72 L168,242 C168,248 160,252 152,252 L68,252 C60,252 52,248 52,242 Z',
            'cap' => 'M48,186 C48,96 76,62 110,62 C144,62 172,96 172,186 Z',
            default => 'M55,44 L76,62 C95,68 125,68 144,62 L165,44 L205,72 L185,112 L165,98 L165,244 L55,244 L55,98 L35,112 L15,72 Z',
        };

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 780" width="1280" height="780" style="background:#F8FAFC;font-family:'Plus Jakarta Sans','Space Grotesk',Arial,sans-serif;">
  <defs>
    <linearGradient id="aiSheetGrad" x1="{$gradDef[0]}" y1="{$gradDef[1]}" x2="{$gradDef[2]}" y2="{$gradDef[3]}">
      <stop offset="0%" stop-color="{$c1}" />
      <stop offset="100%" stop-color="{$c2}" />
    </linearGradient>
    <radialGradient id="aiSheetRadial" cx="50%" cy="44%" r="60%">
      <stop offset="0%" stop-color="{$c1}" />
      <stop offset="100%" stop-color="{$c2}" />
    </radialGradient>
    <pattern id="aiPatHex" width="20" height="34" patternUnits="userSpaceOnUse">
      <path d="M10,0 L20,6 L20,18 L10,24 L0,18 L0,6 Z" fill="none" stroke="{$acc}" stroke-width="1.3" opacity="0.45"/>
    </pattern>
    <pattern id="aiPatShards" width="60" height="60" patternUnits="userSpaceOnUse">
      <polygon points="0,0 30,15 15,45" fill="{$acc}" opacity="0.20"/>
      <polygon points="30,15 60,0 60,34" fill="#000000" opacity="0.16"/>
    </pattern>
    <pattern id="aiPatWeb" width="70" height="70" patternUnits="userSpaceOnUse">
      <path d="M0,15 L28,4 L55,22 L70,12 M12,0 L30,36 L8,66" fill="none" stroke="{$acc}" stroke-width="1.4" opacity="0.45"/>
    </pattern>
    <pattern id="aiPatCamo" width="85" height="85" patternUnits="userSpaceOnUse">
      <path d="M8,16 C24,4 40,20 34,38 C24,48 4,40 8,16 Z" fill="{$acc}" opacity="0.30"/>
      <path d="M50,8 C70,12 78,36 62,48 C48,52 44,28 50,8 Z" fill="#000000" opacity="0.28"/>
    </pattern>
    <pattern id="aiPatCircuit" width="75" height="75" patternUnits="userSpaceOnUse">
      <path d="M0,18 H24 L36,30 H62 M15,60 H42 L56,46 H75" fill="none" stroke="{$acc}" stroke-width="1.6" opacity="0.48"/>
    </pattern>
    {$graphicPatDefs}
    <clipPath id="clipFrontPanel"><path d="{$collarCut}" /></clipPath>
    <clipPath id="clipBackPanel"><path d="{$backCut}" /></clipPath>
    <clipPath id="clipSleeve"><path d="M15,120 C50,18 230,18 265,120 L250,152 L30,152 Z" /></clipPath>
    <clipPath id="clipMockupBody"><path d="{$mockupBodyClip}" /></clipPath>
  </defs>

  <rect x="0" y="0" width="1280" height="780" fill="#F8FAFC" />
  <rect x="0" y="0" width="1280" height="62" fill="#FFFFFF" />
  <line x1="0" y1="62" x2="1280" y2="62" stroke="#E2E8F0" stroke-width="1.5" />
  <rect x="0" y="0" width="1280" height="4" fill="{$acc}" />
  <text x="28" y="29" fill="#0F172A" font-size="16" font-weight="900">{$title} — .AI ALL-SECTION PRODUCTION SHEET</text>
  <text x="28" y="49" fill="#475569" font-size="11" font-weight="700">SIZE: {$size}  •  FABRIC: {$fabric}  •  {$cmyk1['formatted']} / {$cmyk2['formatted']}  •  ACCENT: {$cmykAcc['formatted']}</text>

  <g transform="translate(36, 92)">
    <text x="0" y="-10" fill="#6D28D9" font-size="11" font-weight="800">{$svgFrontLabel}</text>
    <g clip-path="url(#clipFrontPanel)">
      <rect x="0" y="0" width="300" height="365" fill="{$gradFillAttr}" />
      {$patMarkup}
      {$frontHref}
      {$frontFallbackMarkup}
    </g>
    <path d="{$collarCut}" fill="none" stroke="#475569" stroke-width="2" stroke-dasharray="5 3" />
    {$frontCollarStroke}
  </g>

  <g transform="translate(376, 92)">
    <text x="0" y="-10" fill="#047857" font-size="11" font-weight="800">{$svgBackLabel}</text>
    <g clip-path="url(#clipBackPanel)">
      <rect x="0" y="0" width="300" height="365" fill="{$gradFillAttr}" />
      {$patMarkup}
      {$backHref}
      {$backFallbackMarkup}
    </g>
    <path d="{$backCut}" fill="none" stroke="#475569" stroke-width="2" stroke-dasharray="5 3" />
    {$backCollarStroke}
  </g>

  {$svgLowerPanels}

  <g transform="translate(740, 82)">
    <rect x="0" y="0" width="504" height="660" rx="18" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.5" />
    <text x="24" y="34" fill="#0F172A" font-size="14" font-weight="900">ASSEMBLED PREVIEW &amp; CMYK SPEC</text>

    <g transform="translate(24, 52)">
      <rect x="0" y="0" width="456" height="58" rx="10" fill="#F8FAFC" stroke="#CBD5E1" />

      <rect x="12" y="15" width="26" height="28" rx="6" fill="{$c1}" stroke="#94A3B8" stroke-width="1" />
      <text x="45" y="25" fill="#475569" font-size="8.5" font-weight="800">PRIMARY CMYK</text>
      <text x="45" y="39" fill="#0369A1" font-size="9.5" font-family="monospace" font-weight="800">{$cmyk1['short']}</text>

      <line x1="152" y1="10" x2="152" y2="48" stroke="#E2E8F0" stroke-width="1" />

      <rect x="164" y="15" width="26" height="28" rx="6" fill="{$c2}" stroke="#94A3B8" stroke-width="1" />
      <text x="197" y="25" fill="#475569" font-size="8.5" font-weight="800">SECONDARY / END</text>
      <text x="197" y="39" fill="#6D28D9" font-size="9.5" font-family="monospace" font-weight="800">{$cmyk2['short']}</text>

      <line x1="304" y1="10" x2="304" y2="48" stroke="#E2E8F0" stroke-width="1" />

      <rect x="316" y="15" width="26" height="28" rx="6" fill="{$acc}" stroke="#94A3B8" stroke-width="1" />
      <text x="349" y="25" fill="#475569" font-size="8.5" font-weight="800">ACCENT / TRIM</text>
      <text x="349" y="39" fill="#047857" font-size="9.5" font-family="monospace" font-weight="800">{$cmykAcc['short']}</text>
    </g>

    <g transform="translate(24, 132)">
      <rect x="0" y="0" width="220" height="270" rx="12" fill="#F8FAFC" stroke="#CBD5E1" />
      <text x="110" y="24" fill="#6D28D9" font-size="10" font-weight="800" text-anchor="middle">ASSEMBLED FRONT</text>
      <g clip-path="url(#clipMockupBody)">
        <rect x="0" y="0" width="220" height="260" fill="{$gradFillAttr}" />
        {$mockupPatMarkup}
        {$frontMockArt}
        {$frontMockFallback}
        {$lSlMockFront}
        {$rSlMockFront}
      </g>
      <path d="{$mockupBodyClip}" fill="none" stroke="#64748B" stroke-width="1.5" />
      {$mockFrontCollarStroke}
    </g>

    <g transform="translate(260, 132)">
      <rect x="0" y="0" width="220" height="270" rx="12" fill="#F8FAFC" stroke="#CBD5E1" />
      <text x="110" y="24" fill="#047857" font-size="10" font-weight="800" text-anchor="middle">ASSEMBLED BACK</text>
      <g clip-path="url(#clipMockupBody)">
        <rect x="0" y="0" width="220" height="260" fill="{$gradFillAttr}" />
        {$mockupPatMarkup}
        {$backMockArt}
        {$backMockFallback}
        {$lSlMockBack}
        {$rSlMockBack}
      </g>
      <path d="{$mockupBodyClip}" fill="none" stroke="#64748B" stroke-width="1.5" />
      {$mockBackCollarStroke}
    </g>

    <g transform="translate(24, 424)">
      <rect x="0" y="0" width="456" height="196" rx="12" fill="#F8FAFC" stroke="#CBD5E1" />
      <text x="18" y="26" fill="#0F172A" font-size="10.5" font-weight="900">PRODUCTION &amp; PRINT SPECIFICATIONS</text>
      <line x1="18" y1="36" x2="438" y2="36" stroke="#E2E8F0" stroke-width="1" />

      <text x="18" y="58" fill="#64748B" font-size="9.5" font-weight="700">GARMENT</text>
      <text x="130" y="58" fill="#0F172A" font-size="10" font-weight="800">{$garmentUpper}</text>

      <text x="18" y="80" fill="#64748B" font-size="9.5" font-weight="700">SIZE</text>
      <text x="130" y="80" fill="#0F172A" font-size="10" font-weight="800">{$size}</text>

      <text x="18" y="102" fill="#64748B" font-size="9.5" font-weight="700">FABRIC</text>
      <text x="130" y="102" fill="#0F172A" font-size="10" font-weight="800">{$fabric}</text>

      <text x="18" y="124" fill="#64748B" font-size="9.5" font-weight="700">PATTERN</text>
      <text x="130" y="124" fill="#0F172A" font-size="10" font-weight="800">{$patternUpper}</text>

      <text x="18" y="146" fill="#64748B" font-size="9.5" font-weight="700">COLOR PROFILE</text>
      <text x="130" y="146" fill="#0369A1" font-size="10" font-family="monospace" font-weight="800">{$cmyk1['formatted']}</text>

      <text x="18" y="172" fill="#475569" font-size="9" font-weight="600">All cut lines are dashed (0.25&quot; bleed recommended). Export .AI for layered CMYK press artwork.</text>
    </g>
  </g>
</svg>
SVG;
    }

    private static function appendRotatedXObject(array &$stream, string $xObjName, float $cx, float $cyPdf, float $sw, float $sh, float $deg): void
    {
        $rad = deg2rad($deg);
        $cos = cos($rad);
        $sin = sin($rad);
        $a = $sw * $cos;
        $b = $sw * $sin;
        $c = -$sh * $sin;
        $d = $sh * $cos;
        $tx = $cx - 0.5 * $a - 0.5 * $c;
        $ty = $cyPdf - 0.5 * $b - 0.5 * $d;
        $stream[] = sprintf('/GSfull gs q %.4f %.4f %.4f %.4f %.2f %.2f cm /%s Do Q', $a, $b, $c, $d, $tx, $ty, $xObjName);
    }

    private static function assembledArtworkRect(string $garmentType, float $x, float $y, float $w, float $h): array
    {
        return match ($garmentType) {
            'hoodie' => [$x + 48, $y + 72, 84, 110],
            'bag' => [$x + 42, $y + 82, 96, 118],
            'cap' => [$x + 56, $y + 84, 68, 56],
            default => [$x + 42, $y + 62, 96, 132],
        };
    }

    private static function appendPdfSmoothGradient(array &$stream, int $pageH, float $x, float $y, float $w, float $h, array $c1, array $c2, string $angle = 'diagonal'): void
    {
        $fy = fn (float $val) => round($pageH - $val, 2);
        [$cA, $mA, $yA, $kA] = array_map('floatval', explode(' ', $c1['pdf']));
        [$cB, $mB, $yB, $kB] = array_map('floatval', explode(' ', $c2['pdf']));
        $mix = fn (float $t): string => sprintf(
            '%.3f %.3f %.3f %.3f',
            $cA + ($cB - $cA) * $t,
            $mA + ($mB - $mA) * $t,
            $yA + ($yB - $yA) * $t,
            $kA + ($kB - $kA) * $t
        );

        $stream[] = '/GSfull gs';

        if ($angle === 'horizontal') {
            $bands = 48;
            $bw = $w / $bands;
            for ($i = 0; $i < $bands; $i++) {
                $stream[] = $mix($i / ($bands - 1)) . ' k';
                $stream[] = sprintf('%.2f %.2f %.2f %.2f re f', $x + ($i * $bw), $fy($y + $h), $bw + 0.8, $h);
            }
            return;
        }

        if ($angle === 'radial') {
            $stream[] = "{$c2['pdf']} k " . sprintf('%.2f %.2f %.2f %.2f re f', $x, $fy($y + $h), $w, $h);
            $cx = $x + $w / 2;
            $cy = $fy($y + $h * 0.44);
            $maxR = max($w, $h) * 0.68;
            $steps = 32;
            $kappa = 0.5522847498;
            for ($i = $steps; $i >= 0; $i--) {
                $t = $i / $steps;
                $r = $maxR * $t;
                $kr = $r * $kappa;
                $stream[] = $mix($t) . ' k';
                $stream[] = sprintf(
                    '%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c h f',
                    $cx + $r, $cy,
                    $cx + $r, $cy + $kr, $cx + $kr, $cy + $r, $cx, $cy + $r,
                    $cx - $kr, $cy + $r, $cx - $r, $cy + $kr, $cx - $r, $cy,
                    $cx - $r, $cy - $kr, $cx - $kr, $cy - $r, $cx, $cy - $r,
                    $cx + $kr, $cy - $r, $cx + $r, $cy - $kr, $cx + $r, $cy
                );
            }
            return;
        }

        if ($angle === 'diagonal') {
            $cx = $x + $w / 2;
            $cy = $fy($y + $h / 2);
            $diag = hypot($w, $h) + 8;
            $bands = 56;
            $bw = $diag / $bands;
            $cos = 0.70710678;
            $sin = -0.70710678;
            $stream[] = sprintf('q %.5f %.5f %.5f %.5f %.2f %.2f cm', $cos, $sin, -$sin, $cos, $cx, $cy);
            for ($i = 0; $i < $bands; $i++) {
                $stream[] = $mix($i / ($bands - 1)) . ' k';
                $lx = (-$diag / 2) + ($i * $bw);
                $stream[] = sprintf('%.2f %.2f %.2f %.2f re f', $lx, -$diag / 2, $bw + 1.0, $diag);
            }
            $stream[] = 'Q';
            return;
        }

        // vertical fallback
        $bands = 48;
        $bh = $h / $bands;
        for ($i = 0; $i < $bands; $i++) {
            $stream[] = $mix($i / ($bands - 1)) . ' k';
            $topY = $y + ($i * $bh);
            $stream[] = sprintf('%.2f %.2f %.2f %.2f re f', $x, $fy($topY + $bh), $w, $bh + 0.8);
        }
    }

    private static function appendPdfPattern(array &$stream, int $pageH, float $x, float $y, float $w, float $h, array $acc, string $pattern, float $scale = 1.0): void
    {
        $fy = fn (float $val) => round($pageH - $val, 2);

        switch ($pattern) {
            case 'diagonal_slash':
                $stream[] = "/GSstrong gs {$acc['pdf']} K " . round(16 * $scale, 2) . ' w 1 J';
                $stream[] = ($x + 15 * $scale) . ' ' . $fy($y + $h - 55 * $scale) . ' m ' . ($x + $w - 15 * $scale) . ' ' . $fy($y + 85 * $scale) . ' l S';
                $stream[] = round(6 * $scale, 2) . ' w';
                $stream[] = ($x + 35 * $scale) . ' ' . $fy($y + $h - 15 * $scale) . ' m ' . ($x + $w - 15 * $scale) . ' ' . $fy($y + 135 * $scale) . ' l S';
                break;

            case 'cyber_stripes':
                $stream[] = "/GSpat gs {$acc['pdf']} K " . round(24 * $scale, 2) . ' w 0 J';
                $stream[] = ($x + 28 * $scale) . ' ' . $fy($y + 45 * $scale) . ' m ' . ($x + $w - 65 * $scale) . ' ' . $fy($y + $h + 15 * $scale) . ' l S';
                $stream[] = "/GSstrong gs " . round(10 * $scale, 2) . ' w';
                $stream[] = ($x + 76 * $scale) . ' ' . $fy($y + 28 * $scale) . ' m ' . ($x + $w - 15 * $scale) . ' ' . $fy($y + $h + 5 * $scale) . ' l S';
                break;

            case 'geometric_shards':
                $tile = 68 * $scale;
                $cols = (int) ceil($w / $tile) + 1;
                $rows = (int) ceil($h / $tile) + 1;
                for ($r = 0; $r < $rows; $r++) {
                    for ($c = 0; $c < $cols; $c++) {
                        $tx = $x + $c * $tile;
                        $ty = $y + $r * $tile;
                        $stream[] = "/GSsoft gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l f', $tx, $fy($ty), $tx + $tile * 0.5, $fy($ty + $tile * 0.25), $tx + $tile * 0.25, $fy($ty + $tile * 0.75));
                        $stream[] = '/GSdark gs 0 0 0 1 k';
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l f', $tx + $tile * 0.5, $fy($ty + $tile * 0.25), $tx + $tile, $fy($ty), $tx + $tile, $fy($ty + $tile * 0.56));
                        $stream[] = '/GSlight gs 0 0 0 0 k';
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l f', $tx + $tile * 0.5, $fy($ty + $tile * 0.25), $tx + $tile * 0.75, $fy($ty + $tile * 0.5), $tx + $tile * 0.25, $fy($ty + $tile * 0.75));
                    }
                }
                break;

            case 'polygonal_web':
                $tile = 74 * $scale;
                $u = $tile / 90.0;
                $cols = (int) ceil($w / $tile) + 1;
                $rows = (int) ceil($h / $tile) + 1;
                $stream[] = sprintf('%.2f w 1 J', max(0.7, 1.5 * $scale));
                for ($r = 0; $r < $rows; $r++) {
                    for ($c = 0; $c < $cols; $c++) {
                        $tx = $x + $c * $tile;
                        $ty = $y + $r * $tile;
                        $stream[] = "/GSlight gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l f', $tx + 35 * $u, $fy($ty + 5 * $u), $tx + 70 * $u, $fy($ty + 30 * $u), $tx + 40 * $u, $fy($ty + 45 * $u));
                        $stream[] = "/GSpat gs {$acc['pdf']} K";
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l S', $tx, $fy($ty + 20 * $u), $tx + 35 * $u, $fy($ty + 5 * $u), $tx + 70 * $u, $fy($ty + 30 * $u), $tx + 90 * $u, $fy($ty + 15 * $u));
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l S', $tx + 15 * $u, $fy($ty), $tx + 40 * $u, $fy($ty + 45 * $u), $tx + 10 * $u, $fy($ty + 85 * $u));
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l S', $tx + 40 * $u, $fy($ty + 45 * $u), $tx + 85 * $u, $fy($ty + 60 * $u), $tx + 60 * $u, $fy($ty + 90 * $u));
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l S', $tx + 35 * $u, $fy($ty + 5 * $u), $tx + 40 * $u, $fy($ty + 45 * $u));
                    }
                }
                break;

            case 'camo_splash':
                $tile = 90 * $scale;
                $u = $tile / 110.0;
                $cols = (int) ceil($w / $tile) + 1;
                $rows = (int) ceil($h / $tile) + 1;
                for ($r = 0; $r < $rows; $r++) {
                    for ($c = 0; $c < $cols; $c++) {
                        $tx = $x + $c * $tile;
                        $ty = $y + $r * $tile;
                        $stream[] = "/GSpat gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c f', $tx + 10 * $u, $fy($ty + 20 * $u), $tx + 30 * $u, $fy($ty + 5 * $u), $tx + 50 * $u, $fy($ty + 25 * $u), $tx + 42 * $u, $fy($ty + 48 * $u), $tx + 30 * $u, $fy($ty + 62 * $u), $tx + 5 * $u, $fy($ty + 50 * $u), $tx + 10 * $u, $fy($ty + 20 * $u));
                        $stream[] = '/GSdark gs 0 0 0 1 k';
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c f', $tx + 65 * $u, $fy($ty + 10 * $u), $tx + 90 * $u, $fy($ty + 15 * $u), $tx + 100 * $u, $fy($ty + 45 * $u), $tx + 80 * $u, $fy($ty + 60 * $u), $tx + 60 * $u, $fy($ty + 65 * $u), $tx + 55 * $u, $fy($ty + 35 * $u), $tx + 65 * $u, $fy($ty + 10 * $u));
                    }
                }
                break;

            case 'halftone_v':
                $mx = $x + $w / 2;
                $stream[] = "/GSsoft gs {$acc['pdf']} k";
                $stream[] = ($x + 35 * $scale) . ' ' . $fy($y + 85 * $scale) . " m {$mx} " . $fy($y + 210 * $scale) . ' l ' . ($x + $w - 35 * $scale) . ' ' . $fy($y + 85 * $scale) . ' l ' . ($x + $w - 35 * $scale) . ' ' . $fy($y + 130 * $scale) . " l {$mx} " . $fy($y + 255 * $scale) . ' l ' . ($x + 35 * $scale) . ' ' . $fy($y + 130 * $scale) . ' l f';
                $stream[] = "/GSstrong gs {$acc['pdf']} K " . round(7 * $scale, 2) . ' w';
                $stream[] = ($x + 42 * $scale) . ' ' . $fy($y + 52 * $scale) . " m {$mx} " . $fy($y + 150 * $scale) . ' l ' . ($x + $w - 42 * $scale) . ' ' . $fy($y + 52 * $scale) . ' l S';
                break;

            case 'hex_mesh':
                $stream[] = "/GSpat gs {$acc['pdf']} K " . max(0.7, round(1.2 * $scale, 2)) . ' w';
                $stepX = 24 * $scale;
                $stepY = 20.8 * $scale;
                $rX = 8.8 * $scale;
                $rY = 5.2 * $scale;
                $rTop = 10.4 * $scale;
                $rows = (int) ceil($h / $stepY) + 1;
                $cols = (int) ceil($w / $stepX) + 1;
                for ($row = 0; $row < $rows; $row++) {
                    for ($colIdx = 0; $colIdx < $cols; $colIdx++) {
                        $hx = $x + $colIdx * $stepX + (($row % 2) * ($stepX / 2));
                        $hy = $y + 8 * $scale + $row * $stepY;
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l %.2f %.2f l %.2f %.2f l h S', $hx, $fy($hy - $rTop), $hx + $rX, $fy($hy - $rY), $hx + $rX, $fy($hy + $rY), $hx, $fy($hy + $rTop), $hx - $rX, $fy($hy + $rY), $hx - $rX, $fy($hy - $rY));
                    }
                }
                break;

            case 'side_panels':
                $stream[] = "/GSstrong gs {$acc['pdf']} k";
                $stream[] = ($x + 14 * $scale) . " {$fy($y + $h)} " . round(24 * $scale, 2) . " {$h} re f";
                $stream[] = ($x + $w - 38 * $scale) . " {$fy($y + $h)} " . round(24 * $scale, 2) . " {$h} re f";
                break;

            case 'varsity_split':
                $stream[] = "/GSpat gs {$acc['pdf']} k";
                $stream[] = ($x + $w / 2) . " {$fy($y + $h)} " . ($w / 2) . " {$h} re f";
                break;

            case 'chevron_rise':
                $mx = $x + $w / 2;
                $stream[] = "/GSstrong gs {$acc['pdf']} K " . round(9 * $scale, 2) . ' w';
                $stream[] = ($x + 48 * $scale) . ' ' . $fy($y + 240 * $scale) . " m {$mx} " . $fy($y + 180 * $scale) . ' l ' . ($x + $w - 48 * $scale) . ' ' . $fy($y + 240 * $scale) . ' l S';
                $stream[] = ($x + 38 * $scale) . ' ' . $fy($y + 315 * $scale) . " m {$mx} " . $fy($y + 255 * $scale) . ' l ' . ($x + $w - 38 * $scale) . ' ' . $fy($y + 315 * $scale) . ' l S';
                break;

            case 'retro_hoops':
                $stream[] = "/GSstrong gs {$acc['pdf']} k";
                $stream[] = "{$x} " . $fy($y + 185 * $scale) . " {$w} " . round(24 * $scale, 2) . ' re f';
                $stream[] = "/GSpat gs {$x} " . $fy($y + 216 * $scale) . " {$w} " . round(8 * $scale, 2) . ' re f';
                break;

            case 'minimal_crest':
                $stream[] = "/GSpat gs {$acc['pdf']} K " . max(0.8, round(1.8 * $scale, 2)) . ' w [6 4] 0 d';
                $stream[] = ($x + 45 * $scale) . " {$fy($y + $h - 55 * $scale)} " . ($w - 90 * $scale) . ' ' . ($h - 140 * $scale) . ' re S [] 0 d';
                break;

            case 'circuit':
                $tile = 76 * $scale;
                $u = $tile / 100.0;
                $cols = (int) ceil($w / $tile) + 1;
                $rows = (int) ceil($h / $tile) + 1;
                $stream[] = sprintf('/GSpat gs %s K %.2f w', $acc['pdf'], max(0.8, 1.6 * $scale));
                for ($r = 0; $r < $rows; $r++) {
                    for ($c = 0; $c < $cols; $c++) {
                        $tx = $x + $c * $tile;
                        $ty = $y + $r * $tile;
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l S', $tx, $fy($ty + 25 * $u), $tx + 32 * $u, $fy($ty + 25 * $u), $tx + 48 * $u, $fy($ty + 42 * $u), $tx + 80 * $u, $fy($ty + 42 * $u));
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l S', $tx + 20 * $u, $fy($ty + 80 * $u), $tx + 55 * $u, $fy($ty + 80 * $u), $tx + 72 * $u, $fy($ty + 62 * $u), $tx + 100 * $u, $fy($ty + 62 * $u));
                    }
                }
                break;

            default:
                if (GraphicPatternLibrary::find($pattern)) {
                    self::appendPdfGraphicPattern($stream, $pageH, $x, $y, $w, $h, $acc, $pattern, $scale);
                }
                break;
        }
        $stream[] = '/GSfull gs';
    }

    /**
     * Render native CMYK PDF vector tiles for the 20 GraphicPatternLibrary seamless patterns.
     */
    private static function appendPdfGraphicPattern(array &$stream, int $pageH, float $x, float $y, float $w, float $h, array $acc, string $pattern, float $scale = 1.0): void
    {
        $fy = fn (float $val) => round($pageH - $val, 2);
        $pat = GraphicPatternLibrary::find($pattern);
        if (!$pat) {
            return;
        }
        $tileW = max(24.0, (float) $pat['width'] * $scale);
        $tileH = max(24.0, (float) $pat['height'] * $scale);
        $cols = (int) ceil($w / $tileW) + 1;
        $rows = (int) ceil($h / $tileH) + 1;
        $ux = $tileW / (float) $pat['width'];
        $uy = $tileH / (float) $pat['height'];

        for ($r = 0; $r < $rows; $r++) {
            for ($c = 0; $c < $cols; $c++) {
                $tx = $x + $c * $tileW;
                $ty = $y + $r * $tileH;

                switch ($pattern) {
                    case 'leaf_drop_jacquard':
                    case 'petal_cascade':
                    case 'tropical_leaves':
                        $stream[] = "/GSpat gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c f',
                            $tx + 12 * $ux, $fy($ty + 18 * $uy),
                            $tx + 12 * $ux, $fy($ty + 9 * $uy), $tx + 24 * $ux, $fy($ty + 8 * $uy), $tx + 27 * $ux, $fy($ty + 18 * $uy),
                            $tx + 30 * $ux, $fy($ty + 29 * $uy), $tx + 22 * $ux, $fy($ty + 36 * $uy), $tx + 12 * $ux, $fy($ty + 18 * $uy));
                        $stream[] = '/GSdark gs 0 0 0 1 k';
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c f',
                            $tx + 46 * $ux, $fy($ty + 12 * $uy),
                            $tx + 56 * $ux, $fy($ty + 14 * $uy), $tx + 60 * $ux, $fy($ty + 28 * $uy), $tx + 53 * $ux, $fy($ty + 37 * $uy),
                            $tx + 46 * $ux, $fy($ty + 44 * $uy), $tx + 37 * $ux, $fy($ty + 37 * $uy), $tx + 46 * $ux, $fy($ty + 12 * $uy));
                        $stream[] = "/GSsoft gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c f',
                            $tx + 22 * $ux, $fy($ty + 52 * $uy),
                            $tx + 34 * $ux, $fy($ty + 50 * $uy), $tx + 40 * $ux, $fy($ty + 60 * $uy), $tx + 32 * $ux, $fy($ty + 69 * $uy),
                            $tx + 23 * $ux, $fy($ty + 76 * $uy), $tx + 13 * $ux, $fy($ty + 68 * $uy), $tx + 22 * $ux, $fy($ty + 52 * $uy));
                        break;

                    case 'honeycomb_dot_matrix':
                    case 'diagonal_halftone':
                        $stream[] = "/GSpat gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f %.2f %.2f re f', $tx + 8 * $ux, $fy($ty + 14 * $uy), 8 * $ux, 8 * $uy);
                        $stream[] = '/GSdark gs 0 0 0 1 k';
                        $stream[] = sprintf('%.2f %.2f %.2f %.2f re f', $tx + 32 * $ux, $fy($ty + 14 * $uy), 8 * $ux, 8 * $uy);
                        $stream[] = "/GSsoft gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f %.2f %.2f re f', $tx + 20 * $ux, $fy($ty + 35 * $uy), 8 * $ux, 8 * $uy);
                        break;

                    case 'diamond_prism':
                        $stream[] = "/GSpat gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l f', $tx + 32 * $ux, $fy($ty + 4 * $uy), $tx + 58 * $ux, $fy($ty + 32 * $uy), $tx + 32 * $ux, $fy($ty + 32 * $uy));
                        $stream[] = '/GSdark gs 0 0 0 1 k';
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l f', $tx + 32 * $ux, $fy($ty + 32 * $uy), $tx + 58 * $ux, $fy($ty + 32 * $uy), $tx + 32 * $ux, $fy($ty + 60 * $uy));
                        break;

                    case 'geometric_mosaic':
                        $stream[] = "/GSsoft gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l f', $tx, $fy($ty + 56 * $uy), $tx + 32 * $ux, $fy($ty), $tx + 64 * $ux, $fy($ty + 56 * $uy));
                        $stream[] = '/GSdark gs 0 0 0 1 k';
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l f', $tx + 16 * $ux, $fy($ty + 28 * $uy), $tx + 48 * $ux, $fy($ty + 28 * $uy), $tx + 32 * $ux, $fy($ty + 56 * $uy));
                        break;

                    case 'chevron_weave':
                    case 'wave_crest':
                        $stream[] = sprintf('/GSpat gs %s K %.2f w 1 J', $acc['pdf'], max(1.2, 4.5 * $scale));
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l %.2f %.2f l S',
                            $tx, $fy($ty + 24 * $uy), $tx + 16 * $ux, $fy($ty + 8 * $uy), $tx + 32 * $ux, $fy($ty + 24 * $uy), $tx + 48 * $ux, $fy($ty + 8 * $uy), $tx + 64 * $ux, $fy($ty + 24 * $uy));
                        break;

                    case 'slash_burst':
                    case 'electric_bolts':
                    case 'tiger_camo_pro':
                        $stream[] = "/GSpat gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l f',
                            $tx + 6 * $ux, $fy($ty + 64 * $uy), $tx + 26 * $ux, $fy($ty + 8 * $uy), $tx + 36 * $ux, $fy($ty + 8 * $uy), $tx + 16 * $ux, $fy($ty + 64 * $uy));
                        $stream[] = '/GSdark gs 0 0 0 1 k';
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l %.2f %.2f l %.2f %.2f l f',
                            $tx + 30 * $ux, $fy($ty + 68 * $uy), $tx + 48 * $ux, $fy($ty + 16 * $uy), $tx + 55 * $ux, $fy($ty + 16 * $uy), $tx + 37 * $ux, $fy($ty + 68 * $uy));
                        break;

                    case 'digital_glitch':
                    case 'soundwave_bars':
                    case 'carbon_crosshatch':
                        $stream[] = "/GSpat gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f %.2f %.2f re f', $tx + 4 * $ux, $fy($ty + 14 * $uy), 26 * $ux, 6 * $uy);
                        $stream[] = '/GSdark gs 0 0 0 1 k';
                        $stream[] = sprintf('%.2f %.2f %.2f %.2f re f', $tx + 18 * $ux, $fy($ty + 34 * $uy), 34 * $ux, 7 * $uy);
                        $stream[] = "/GSsoft gs {$acc['pdf']} k";
                        $stream[] = sprintf('%.2f %.2f %.2f %.2f re f', $tx + 34 * $ux, $fy($ty + 52 * $uy), 32 * $ux, 6 * $uy);
                        break;

                    case 'topographic_waves':
                    case 'liquid_marble':
                    case 'brush_jacquard':
                        $stream[] = sprintf('/GSpat gs %s K %.2f w 1 J', $acc['pdf'], max(1.0, 2.6 * $scale));
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c S',
                            $tx, $fy($ty + 24 * $uy), $tx + 24 * $ux, $fy($ty + 6 * $uy), $tx + 56 * $ux, $fy($ty + 42 * $uy), $tx + $tileW, $fy($ty + 24 * $uy));
                        $stream[] = sprintf('/GSdark gs 0 0 0 1 K %.2f w 1 J', max(0.9, 2.2 * $scale));
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c S',
                            $tx, $fy($ty + 64 * $uy), $tx + 28 * $ux, $fy($ty + 46 * $uy), $tx + 62 * $ux, $fy($ty + 80 * $uy), $tx + $tileW, $fy($ty + 64 * $uy));
                        break;

                    default:
                        $stream[] = sprintf('/GSpat gs %s K %.2f w 1 J', $acc['pdf'], max(1.0, 2.6 * $scale));
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l S', $tx + 14 * $ux, $fy($ty + 6 * $uy), $tx + 14 * $ux, $fy($ty + 22 * $uy));
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l S', $tx + 6 * $ux, $fy($ty + 14 * $uy), $tx + 22 * $ux, $fy($ty + 14 * $uy));
                        $stream[] = sprintf('/GSdark gs 0 0 0 1 K %.2f w 1 J', max(0.9, 2.4 * $scale));
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l S', $tx + 42 * $ux, $fy($ty + 34 * $uy), $tx + 42 * $ux, $fy($ty + 50 * $uy));
                        $stream[] = sprintf('%.2f %.2f m %.2f %.2f l S', $tx + 34 * $ux, $fy($ty + 42 * $uy), $tx + 50 * $ux, $fy($ty + 42 * $uy));
                        break;
                }
            }
        }
    }

    private static function appendPdfPanel(
        array &$stream,
        int $pageH,
        float $x,
        float $y,
        float $w,
        float $h,
        array $c1,
        array $c2,
        array $acc,
        array $col,
        string $pattern,
        string $collarStyle,
        string $side,
        string $garmentType,
        string $gradientAngle = 'diagonal'
    ): void {
        $fy = fn (float $val) => round($pageH - $val, 2);
        $mx = $x + $w / 2;
        $neckDepth = ($side === 'front' && $collarStyle === 'vneck') ? 54 : 24;

        $buildOutline = function () use ($x, $y, $w, $h, $mx, $neckDepth, $fy, $garmentType, $side): string {
            if ($garmentType === 'bag') {
                return implode(' ', [
                    ($x + 18) . " {$fy($y + 18)} m",
                    ($x + $w - 18) . " {$fy($y + 18)} l",
                    ($x + $w - 28) . " {$fy($y + $h - 10)} l",
                    ($x + 28) . " {$fy($y + $h - 10)} l h",
                ]);
            }
            if ($garmentType === 'cap') {
                if ($side === 'back') {
                    // Rear Arch & Snapback Strap Cutout
                    return implode(' ', [
                        ($x + 30) . " {$fy($y + $h - 70)} m",
                        ($x + 42) . " {$fy($y + 62)} " . ($x + $w - 42) . " {$fy($y + 62)} " . ($x + $w - 30) . " {$fy($y + $h - 70)} c",
                        ($x + $w - 95) . " {$fy($y + $h - 70)} l",
                        ($x + $w - 102) . " {$fy($y + $h - 120)} " . ($x + 102) . " {$fy($y + $h - 120)} " . ($x + 95) . " {$fy($y + $h - 70)} c h",
                    ]);
                }
                return implode(' ', [
                    ($x + 30) . " {$fy($y + $h - 70)} m",
                    ($x + 42) . " {$fy($y + 62)} " . ($x + $w - 42) . " {$fy($y + 62)} " . ($x + $w - 30) . " {$fy($y + $h - 70)} c h",
                ]);
            }
            return implode(' ', [
                ($x + 102) . " {$fy($y)} m",
                "{$mx} {$fy($y + $neckDepth)} l",
                ($x + $w - 102) . " {$fy($y)} l",
                ($x + $w - 14) . " {$fy($y + 28)} l",
                ($x + $w - 14) . " {$fy($y + $h - 6)} l",
                ($x + 14) . " {$fy($y + $h - 6)} l",
                ($x + 14) . " {$fy($y + 28)} l h",
            ]);
        };

        $stream[] = 'q';
        $stream[] = $buildOutline() . ' W n';
        self::appendPdfSmoothGradient($stream, $pageH, $x, $y, $w, $h, $c1, $c2, $gradientAngle);
        self::appendPdfPattern($stream, $pageH, $x, $y, $w, $h, $acc, $pattern, 1.0);
        $stream[] = 'Q';

        if ($garmentType !== 'bag' && $garmentType !== 'cap') {
            $stream[] = "/GSfull gs {$col['pdf']} K 4 w";
            $stream[] = ($x + 102) . " {$fy($y)} m {$mx} {$fy($y + $neckDepth)} l " . ($x + $w - 102) . " {$fy($y)} l S";
        }

        $stream[] = '/GSfull gs 0 0 0 0.85 K 1.1 w [5 3] 0 d';
        $stream[] = $buildOutline() . ' S [] 0 d';
    }

    private static function appendPdfSleeve(
        array &$stream,
        int $pageH,
        float $x,
        float $y,
        float $w,
        float $h,
        array $c1,
        array $c2,
        array $cuff,
        array $acc,
        string $pattern,
        string $gradientAngle,
        bool $stripe,
        string $sleeveText
    ): void {
        $fy = fn (float $val) => round($pageH - $val, 2);
        $sleeveClip = implode(' ', [
            ($x + 22) . ' ' . $fy($y + $h - 32) . ' m',
            ($x + 70) . ' ' . $fy($y + 8) . ' ' . ($x + $w - 70) . ' ' . $fy($y + 8) . ' ' . ($x + $w - 22) . ' ' . $fy($y + $h - 32) . ' c',
            ($x + $w - 36) . ' ' . $fy($y + $h - 4) . ' l',
            ($x + 36) . ' ' . $fy($y + $h - 4) . ' l h',
        ]);

        $stream[] = 'q';
        $stream[] = $sleeveClip . ' W n';
        self::appendPdfSmoothGradient($stream, $pageH, $x, $y + 12, $w, $h - 14, $c1, $c2, $gradientAngle);
        self::appendPdfPattern($stream, $pageH, $x, $y + 10, $w, $h - 16, $acc, $pattern, 0.72);
        $stream[] = "/GSfull gs {$cuff['pdf']} k";
        $stream[] = "{$x} {$fy($y + $h)} {$w} 24 re f";
        if ($stripe) {
            $stream[] = "{$acc['pdf']} K 6 w";
            $stream[] = ($x + 115) . ' ' . $fy($y + 24) . ' m ' . ($x + $w - 115) . ' ' . $fy($y + 24) . ' l S';
        }
        $stream[] = 'Q';

        $stream[] = '/GSfull gs 0 0 0 0.85 K 1 w [5 3] 0 d';
        $stream[] = $sleeveClip . ' S [] 0 d';
        if ($sleeveText !== '') {
            $stream[] = 'BT /F2 11 Tf 0 0 0 0 k ' . ($x + 136) . ' ' . $fy($y + 112) . " Td ({$sleeveText}) Tj ET";
        }
    }

    private static function appendPdfCapBrim(
        array &$stream,
        int $pageH,
        float $x,
        float $y,
        float $w,
        float $h,
        array $c1,
        array $c2,
        array $col,
        array $acc,
        string $pattern,
        string $gradientAngle
    ): void {
        $fy = fn (float $val) => round($pageH - $val, 2);
        $brimPath = implode(' ', [
            ($x + 22) . " {$fy($y + 148)} m",
            ($x + 70) . " {$fy($y + 26)} " . ($x + $w - 70) . " {$fy($y + 26)} " . ($x + $w - 22) . " {$fy($y + 148)} c",
            ($x + $w / 2) . " {$fy($y + 106)} " . ($x + 22) . " {$fy($y + 148)} v h",
        ]);
        $stream[] = 'q';
        $stream[] = $brimPath . ' W n';
        self::appendPdfSmoothGradient($stream, $pageH, $x, $y + 20, $w, $h - 32, $col, $c1, $gradientAngle);
        $stream[] = "/GSfull gs {$acc['pdf']} K 1.8 w";
        $stream[] = ($x + 56) . " {$fy($y + 132)} m " . ($x + 92) . " {$fy($y + 52)} " . ($x + $w - 92) . " {$fy($y + 52)} " . ($x + $w - 56) . " {$fy($y + 132)} c S";
        $stream[] = ($x + 84) . " {$fy($y + 124)} m " . ($x + 110) . " {$fy($y + 74)} " . ($x + $w - 110) . " {$fy($y + 74)} " . ($x + $w - 84) . " {$fy($y + 124)} c S";
        $stream[] = 'Q';
        $stream[] = '/GSfull gs 0 0 0 0.85 K 1 w [5 3] 0 d';
        $stream[] = $brimPath . ' S [] 0 d';
        $stream[] = 'BT /F1 8 Tf 0 0 0 0.65 k ' . ($x + 98) . " {$fy($y + 168)} Td (CONCENTRIC BRIM STITCHING LINES) Tj ET";
    }

    private static function appendPdfCapSweatband(
        array &$stream,
        int $pageH,
        float $x,
        float $y,
        float $w,
        float $h,
        array $col,
        array $cuff,
        array $acc
    ): void {
        $fy = fn (float $val) => round($pageH - $val, 2);
        // Sweatband circumference strip
        $stream[] = "/GSfull gs {$cuff['pdf']} k";
        $stream[] = ($x + 16) . " {$fy($y + 76)} " . ($w - 32) . " 38 re f";
        $stream[] = "{$acc['pdf']} k";
        $stream[] = ($x + 16) . " {$fy($y + 76)} " . ($w - 32) . " 6 re f";
        $stream[] = '0 0 0 0.8 K 0.9 w [5 3] 0 d';
        $stream[] = ($x + 16) . " {$fy($y + 76)} " . ($w - 32) . " 38 re S [] 0 d";
        $stream[] = 'BT /F2 8 Tf 0 0 0 0.85 k ' . ($x + 28) . " {$fy($y + 52)} Td (INNER SWEATBAND TAPE  [23\" CIRCUMFERENCE]) Tj ET";

        // Snapback strap & Top crown button swatch
        $stream[] = "/GSfull gs {$col['pdf']} k";
        $stream[] = ($x + 28) . " {$fy($y + 148)} 165 24 re f";
        $stream[] = '0 0 0 0.8 K 0.8 w [4 2] 0 d';
        $stream[] = ($x + 28) . " {$fy($y + 148)} 165 24 re S [] 0 d";
        $stream[] = 'BT /F1 7.5 Tf 0 0 0 0.75 k ' . ($x + 36) . " {$fy($y + 162)} Td (SNAPBACK ADJUSTER STRAP) Tj ET";

        $cx = $x + 250;
        $cy = $fy($y + 136);
        $r = 22;
        $k = 0.5522847 * $r;
        $stream[] = "/GSfull gs {$cuff['pdf']} k";
        $stream[] = sprintf(
            '%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c f',
            $cx + $r, $cy, $cx + $r, $cy + $k, $cx + $k, $cy + $r, $cx, $cy + $r,
            $cx - $k, $cy + $r, $cx - $r, $cy + $k, $cx - $r, $cy,
            $cx - $r, $cy - $k, $cx - $k, $cy - $r, $cx, $cy - $r,
            $cx + $k, $cy - $r, $cx + $r, $cy - $k, $cx + $r, $cy
        );
        $stream[] = 'BT /F1 7.5 Tf 0 0 0 0.75 k ' . ($x + 220) . " {$fy($y + 172)} Td (TOP BUTTON) Tj ET";
    }

    private static function appendPdfBagHandles(
        array &$stream,
        int $pageH,
        float $x,
        float $y,
        float $w,
        float $h,
        array $col,
        array $acc
    ): void {
        $fy = fn (float $val) => round($pageH - $val, 2);
        foreach ([$y + 42, $y + 108] as $sy) {
            $stream[] = "/GSfull gs {$col['pdf']} k";
            $stream[] = ($x + 18) . " {$fy($sy + 32)} " . ($w - 36) . " 32 re f";
            $stream[] = '0 0 0 0.8 K 0.9 w [5 3] 0 d';
            $stream[] = ($x + 18) . " {$fy($sy + 32)} " . ($w - 36) . " 32 re S [] 0 d";
            // X-box reinforcement stitch markers at both strap ends
            $stream[] = "{$acc['pdf']} K 1.2 w";
            foreach ([$x + 28, $x + $w - 52] as $bx) {
                $stream[] = "{$bx} {$fy($sy + 30)} 24 28 re S";
                $stream[] = "{$bx} {$fy($sy + 2)} m " . ($bx + 24) . " {$fy($sy + 30)} l S";
                $stream[] = ($bx + 24) . " {$fy($sy + 2)} m {$bx} {$fy($sy + 30)} l S";
            }
        }
        $stream[] = 'BT /F1 7.5 Tf 0 0 0 0.7 k ' . ($x + 68) . " {$fy($y + 165)} Td (FLAT WEBBING STRAPS + X-BOX STITCHING) Tj ET";
    }

    private static function appendPdfBagGusset(
        array &$stream,
        int $pageH,
        float $x,
        float $y,
        float $w,
        float $h,
        array $c1,
        array $c2,
        array $cuff,
        array $acc,
        string $gradientAngle
    ): void {
        $fy = fn (float $val) => round($pageH - $val, 2);
        $stream[] = 'q';
        $stream[] = ($x + 20) . " {$fy($y + 128)} " . ($w - 40) . " 84 re W n";
        self::appendPdfSmoothGradient($stream, $pageH, $x + 20, $y + 44, $w - 40, 84, $cuff, $c1, $gradientAngle);
        $stream[] = 'Q';
        $stream[] = '0 0 0 0.85 K 1 w [5 3] 0 d';
        $stream[] = ($x + 20) . " {$fy($y + 128)} " . ($w - 40) . " 84 re S [] 0 d";
        $stream[] = "{$acc['pdf']} K 1.2 w [6 4] 0 d";
        $stream[] = ($x + 20) . " {$fy($y + 86)} m " . ($x + $w - 20) . " {$fy($y + 86)} l S [] 0 d";
        $stream[] = 'BT /F1 7.5 Tf 0 0 0 0.7 k ' . ($x + 64) . " {$fy($y + 150)} Td (BOTTOM GUSSET FOLD & BOX-CORNER LINE) Tj ET";
    }

    private static function appendPdfHoodieHood(
        array &$stream,
        int $pageH,
        float $x,
        float $y,
        float $w,
        float $h,
        array $col,
        array $acc
    ): void {
        $fy = fn (float $val) => round($pageH - $val, 2);
        $hoodPath = implode(' ', [
            ($x + 92) . " {$fy($y + 156)} m",
            ($x + 76) . " {$fy($y + 76)} " . ($x + 114) . " {$fy($y + 18)} " . ($x + 182) . " {$fy($y + 22)} c",
            ($x + 226) . " {$fy($y + 26)} " . ($x + 244) . " {$fy($y + 72)} " . ($x + 224) . " {$fy($y + 122)} c",
            ($x + 206) . " {$fy($y + 156)} l h",
        ]);
        $stream[] = "/GSfull gs {$col['pdf']} k";
        $stream[] = $hoodPath . ' f';
        $stream[] = '0 0 0 0.85 K 1 w [5 3] 0 d';
        $stream[] = $hoodPath . ' S [] 0 d';
        $stream[] = "{$acc['pdf']} K 1.8 w [4 3] 0 d";
        $stream[] = ($x + 190) . " {$fy($y + 42)} m " . ($x + 202) . " {$fy($y + 82)} " . ($x + 196) . " {$fy($y + 116)} " . ($x + 184) . " {$fy($y + 148)} c S [] 0 d";
        $stream[] = 'BT /F1 7.5 Tf 0 0 0 0.7 k ' . ($x + 72) . " {$fy($y + 174)} Td (CURVED DOUBLE-LAYER HOOD + DRAWSTRING EYELET) Tj ET";
    }

    private static function appendPdfHoodiePocket(
        array &$stream,
        int $pageH,
        float $x,
        float $y,
        float $w,
        float $h,
        array $c1,
        array $c2,
        array $acc,
        string $gradientAngle
    ): void {
        $fy = fn (float $val) => round($pageH - $val, 2);
        $pocketPath = implode(' ', [
            ($x + 68) . " {$fy($y + 34)} m",
            ($x + $w - 68) . " {$fy($y + 34)} l",
            ($x + $w - 38) . " {$fy($y + 88)} l",
            ($x + $w - 60) . " {$fy($y + 148)} l",
            ($x + 60) . " {$fy($y + 148)} l",
            ($x + 38) . " {$fy($y + 88)} l h",
        ]);
        $stream[] = 'q';
        $stream[] = $pocketPath . ' W n';
        self::appendPdfSmoothGradient($stream, $pageH, $x + 34, $y + 30, $w - 68, 122, $c1, $c2, $gradientAngle);
        $stream[] = 'Q';
        $stream[] = '0 0 0 0.85 K 1 w [5 3] 0 d';
        $stream[] = $pocketPath . ' S [] 0 d';
        $stream[] = "{$acc['pdf']} K 2.5 w";
        $stream[] = ($x + 68) . " {$fy($y + 34)} m " . ($x + 38) . " {$fy($y + 88)} l S";
        $stream[] = ($x + $w - 68) . " {$fy($y + 34)} m " . ($x + $w - 38) . " {$fy($y + 88)} l S";
        $stream[] = 'BT /F1 7.5 Tf 0 0 0 0.7 k ' . ($x + 76) . " {$fy($y + 172)} Td (FRONT KANGAROO POUCH + SIDE ENTRY OPENING) Tj ET";
    }

    private static function appendPdfAssembledMockup(
        array &$stream,
        int $pageH,
        float $x,
        float $y,
        float $w,
        float $h,
        array $c1,
        array $c2,
        array $acc,
        array $col,
        array $cuff,
        string $pattern,
        string $collarStyle,
        string $side,
        string $garmentType,
        string $gradientAngle = 'diagonal'
    ): void {
        $fy = fn (float $val) => round($pageH - $val, 2);
        $mx = $x + $w / 2;

        if ($garmentType === 'bag') {
            $silhouette = implode(' ', [
                ($x + 34) . " {$fy($y + 62)} m",
                ($x + $w - 34) . " {$fy($y + 62)} l",
                ($x + $w - 42) . " {$fy($y + $h - 8)} l",
                ($x + 42) . " {$fy($y + $h - 8)} l h",
            ]);
            // Tote handles
            $stream[] = '/GSfull gs 0.3 0.25 0.2 0.65 K 6 w 1 J';
            $stream[] = ($x + 68) . " {$fy($y + 64)} m " . ($x + 68) . " {$fy($y + 18)} " . ($mx) . " {$fy($y + 10)} " . ($x + $w - 68) . " {$fy($y + 18)} c " . ($x + $w - 68) . " {$fy($y + 64)} l S";
        } elseif ($garmentType === 'cap') {
            $silhouette = implode(' ', [
                ($x + 38) . " {$fy($y + 150)} m",
                ($x + 48) . " {$fy($y + 42)} " . ($x + $w - 48) . " {$fy($y + 42)} " . ($x + $w - 38) . " {$fy($y + 150)} c h",
            ]);
        } elseif ($garmentType === 'hoodie') {
            $silhouette = implode(' ', [
                ($x + 54) . " {$fy($y + 24)} m",
                ($x + 76) . " {$fy($y + 34)} l",
                ($x + 104) . " {$fy($y + 34)} l",
                ($x + 126) . " {$fy($y + 24)} l",
                ($x + 174) . " {$fy($y + 52)} l",
                ($x + 162) . " {$fy($y + 132)} l",
                ($x + 138) . " {$fy($y + 122)} l",
                ($x + 138) . " {$fy($y + $h - 8)} l",
                ($x + 42) . " {$fy($y + $h - 8)} l",
                ($x + 42) . " {$fy($y + 122)} l",
                ($x + 18) . " {$fy($y + 132)} l",
                ($x + 6) . " {$fy($y + 52)} l h",
            ]);
        } else {
            $silhouette = implode(' ', [
                ($x + 54) . " {$fy($y + 12)} m",
                ($x + 76) . " {$fy($y + 26)} l",
                ($x + 104) . " {$fy($y + 26)} l",
                ($x + 126) . " {$fy($y + 12)} l",
                ($x + 172) . " {$fy($y + 42)} l",
                ($x + 154) . " {$fy($y + 84)} l",
                ($x + 136) . " {$fy($y + 72)} l",
                ($x + 136) . " {$fy($y + $h - 8)} l",
                ($x + 44) . " {$fy($y + $h - 8)} l",
                ($x + 44) . " {$fy($y + 72)} l",
                ($x + 26) . " {$fy($y + 84)} l",
                ($x + 8) . " {$fy($y + 42)} l h",
            ]);
        }

        $stream[] = 'q';
        $stream[] = $silhouette . ' W n';
        self::appendPdfSmoothGradient($stream, $pageH, $x, $y + 8, $w, $h - 12, $c1, $c2, $gradientAngle);
        if ($pattern === 'side_panels' && !in_array($garmentType, ['bag', 'cap'], true)) {
            $sideTop = $garmentType === 'hoodie' ? ($y + 122) : ($y + 72);
            $sideBot = $y + $h - 8;
            $lx = $garmentType === 'hoodie' ? ($x + 42) : ($x + 44);
            $rx = $garmentType === 'hoodie' ? ($x + 129) : ($x + 127);
            $stream[] = "/GSstrong gs {$acc['pdf']} k";
            $stream[] = "{$lx} {$fy($sideBot)} 9 " . ($sideBot - $sideTop) . ' re f';
            $stream[] = "{$rx} {$fy($sideBot)} 9 " . ($sideBot - $sideTop) . ' re f';
            $stream[] = '/GSfull gs';
        } elseif (in_array($pattern, ['varsity_split', 'diagonal_slash', 'chevron_rise', 'halftone_v', 'cyber_stripes', 'minimal_crest'], true)) {
            if ($garmentType === 'bag') {
                self::appendPdfPattern($stream, $pageH, $x + 34, $y + 62, $w - 68, $h - 70, $acc, $pattern, 0.52);
            } elseif ($garmentType === 'cap') {
                self::appendPdfPattern($stream, $pageH, $x + 38, $y + 42, $w - 76, 108, $acc, $pattern, 0.50);
            } elseif ($garmentType === 'hoodie') {
                self::appendPdfPattern($stream, $pageH, $x + 36, $y + 24, $w - 72, $h - 32, $acc, $pattern, 0.50);
            } else {
                // Anchor torso-aligned patterns directly to the jersey/tshirt torso (x+44..x+136) so they never spill onto sleeves
                self::appendPdfPattern($stream, $pageH, $x + 38, $y + 12, $w - 76, $h - 20, $acc, $pattern, 0.45);
            }
        } else {
            self::appendPdfPattern($stream, $pageH, $x, $y + 8, $w, $h - 12, $acc, $pattern, 0.52);
        }
        $stream[] = 'Q';

        if ($garmentType === 'cap' && $side === 'front') {
            $stream[] = "/GSfull gs {$c1['pdf']} k";
            $stream[] = ($x + 30) . " {$fy($y + 150)} m " . ($x + 60) . " {$fy($y + 185)} " . ($x + $w - 60) . " {$fy($y + 185)} " . ($x + $w - 30) . " {$fy($y + 150)} c h f";
        } elseif ($garmentType !== 'bag' && $garmentType !== 'cap') {
            $neckD = ($side === 'front' && $collarStyle === 'vneck' && $garmentType === 'jersey') ? 36 : 24;
            $topY = $garmentType === 'hoodie' ? $y + 24 : $y + 20;
            $stream[] = "/GSfull gs {$col['pdf']} k";
            $stream[] = ($x + 72) . " {$fy($topY)} m {$mx} {$fy($topY + $neckD - 14)} l " . ($x + 108) . " {$fy($topY)} l f";
            if ($garmentType === 'jersey') {
                $stream[] = "{$cuff['pdf']} K 3.5 w";
                $stream[] = ($x + 8) . " {$fy($y + 42)} m " . ($x + 26) . " {$fy($y + 84)} l S";
                $stream[] = ($x + 172) . " {$fy($y + 42)} m " . ($x + 154) . " {$fy($y + 84)} l S";
            }
        }

        $stream[] = '/GSfull gs 0.35 0.25 0.15 0.4 K 1 w';
        $stream[] = $silhouette . ' S';
    }

    private static function appendCanvasVectorTexts(array &$stream, int $pageH, array $canvasJson, float $x, float $y, string $heading): void
    {
        $fy = fn (float $val) => round($pageH - $val, 2);
        $objects = $canvasJson['objects'] ?? [];
        $stream[] = "BT /F2 8 Tf /GSfull gs 0.15 0.10 0.00 0.80 k {$x} {$fy($y)} Td ({$heading}:) Tj ET";
        $curY = $y + 13;
        $count = 0;
        foreach ($objects as $obj) {
            $type = $obj['type'] ?? '';
            if (in_array($type, ['i-text', 'text', 'textbox'], true) && !empty($obj['text'])) {
                $txt = self::pdfEscape(str_replace(["\r", "\n"], ' ', (string) $obj['text']));
                $cmyk = ColorConverter::hexToCmyk($obj['fill'] ?? '#FFFFFF');
                $line = self::pdfEscape(substr("{$txt} [{$cmyk['short']}]", 0, 32));
                $stream[] = "BT /F1 7.5 Tf 0.15 0.08 0.00 0.58 k {$x} {$fy($curY)} Td (- {$line}) Tj ET";
                $curY += 11;
                $count++;
                if ($count >= 6) {
                    break;
                }
            }
        }
        if ($count === 0) {
            $stream[] = "BT /F1 7.5 Tf 0.10 0.05 0.00 0.45 k {$x} {$fy($curY)} Td (Vector artwork embedded) Tj ET";
        }
    }

    private static function resolveImageBytes(?string $source): ?string
    {
        if (empty($source)) {
            return null;
        }
        if (preg_match('#^data:image/[^;]+;base64,(.+)$#s', $source, $m)) {
            $decoded = base64_decode($m[1]);
            return $decoded !== false ? $decoded : null;
        }
        $clean = ltrim(preg_replace('#^https?://[^/]+(?:/Software_Engineering/Cammpus_Drop)?/#i', '', $source), '/');
        $path = public_path($clean);
        if (is_file($path) && is_readable($path)) {
            $bytes = file_get_contents($path);
            return $bytes !== false ? $bytes : null;
        }
        return null;
    }

    private static function toDataUri(
        ?string $source,
        int $x = 45,
        int $y = 65,
        int $w = 210,
        int $h = 260,
        float $rotDeg = 0,
        float $rotCx = 0,
        float $rotCy = 0
    ): string {
        if (empty($source) || self::isCatalogAssetPath($source)) {
            return '';
        }

        $dataUri = '';
        if (str_starts_with($source, 'data:image')) {
            $dataUri = $source;
        } else {
            // Embed local file bytes as a real base64 data URI so standalone SVGs render everywhere
            $bytes = self::resolveImageBytes($source);
            if ($bytes !== null && strlen($bytes) >= 64) {
                $head = ltrim(substr($bytes, 0, 200));
                if (str_starts_with($head, '<svg') || str_starts_with($head, '<?xml')) {
                    $mime = 'image/svg+xml';
                } elseif (str_starts_with($bytes, "\x89PNG")) {
                    $mime = 'image/png';
                } elseif (str_starts_with($bytes, "\xFF\xD8\xFF")) {
                    $mime = 'image/jpeg';
                } elseif (str_starts_with($bytes, 'GIF8')) {
                    $mime = 'image/gif';
                } elseif (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
                    $mime = 'image/webp';
                } else {
                    $mime = null;
                }
                if ($mime !== null) {
                    $dataUri = 'data:' . $mime . ';base64,' . base64_encode($bytes);
                }
            }
        }

        if ($dataUri === '') {
            return '';
        }

        $safe = htmlspecialchars($dataUri, ENT_QUOTES, 'UTF-8');
        $transform = $rotDeg != 0.0 ? " transform=\"rotate({$rotDeg} {$rotCx} {$rotCy})\"" : '';
        return "<image href=\"{$safe}\" x=\"{$x}\" y=\"{$y}\" width=\"{$w}\" height=\"{$h}\" preserveAspectRatio=\"xMidYMid meet\"{$transform} />";
    }

    private static function buildPdfImageObjects(string $bytes, int $startId): ?array
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('gzcompress')) {
            return null;
        }
        $im = @imagecreatefromstring($bytes);
        if (!$im) {
            return null;
        }
        $w = imagesx($im);
        $h = imagesy($im);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($im);
            return null;
        }

        if ($w > 700) {
            $nh = (int) round(($h / $w) * 700);
            $scaled = imagescale($im, 700, max(1, $nh));
            if ($scaled) {
                imagedestroy($im);
                $im = $scaled;
                $w = imagesx($im);
                $h = imagesy($im);
            }
        }

        $rgbData = '';
        $alphaData = '';
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgba = imagecolorat($im, $x, $y);
                $a = ($rgba >> 24) & 0x7F;
                $alpha = (int) round((127 - $a) * 255 / 127);
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                $rgbData .= chr($r) . chr($g) . chr($b);
                $alphaData .= chr($alpha);
            }
        }
        imagedestroy($im);

        $rgbZ = gzcompress($rgbData, 6);
        $alphaZ = gzcompress($alphaData, 6);
        if ($rgbZ === false || $alphaZ === false) {
            return null;
        }

        $maskId = $startId;
        $imgId = $startId + 1;

        return [
            'imageId' => $imgId,
            'objects' => [
                $maskId => "<< /Type /XObject /Subtype /Image /Width {$w} /Height {$h} /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length " . strlen($alphaZ) . " >>\nstream\n{$alphaZ}\nendstream",
                $imgId => "<< /Type /XObject /Subtype /Image /Width {$w} /Height {$h} /ColorSpace /DeviceRGB /BitsPerComponent 8 /SMask {$maskId} 0 R /Filter /FlateDecode /Length " . strlen($rgbZ) . " >>\nstream\n{$rgbZ}\nendstream",
            ],
            'nextId' => $startId + 2,
        ];
    }

    private static function buildPatternSvgMarkup(string $pattern, string $acc, float $opacity = 0.85): string
    {
        if (GraphicPatternLibrary::find($pattern)) {
            return GraphicPatternLibrary::svgPatternMarkup($pattern, 'aiGp', $opacity, 300, 365);
        }

        return match ($pattern) {
            'diagonal_slash' => "<line x1='20' y1='310' x2='285' y2='90' stroke='{$acc}' stroke-width='16' opacity='0.85'/><line x1='45' y1='350' x2='285' y2='155' stroke='{$acc}' stroke-width='7' opacity='0.6'/>",
            'chevron_rise' => "<g fill='none' stroke='{$acc}' stroke-width='9' opacity='0.8'><polyline points='55,210 150,155 245,210'/><polyline points='45,270 150,210 255,270'/></g>",
            'retro_hoops' => "<rect x='0' y='130' width='300' height='26' fill='{$acc}' opacity='0.82'/>",
            'side_panels' => "<rect x='15' y='0' width='24' height='365' fill='{$acc}' opacity='0.85'/><rect x='261' y='0' width='24' height='365' fill='{$acc}' opacity='0.85'/>",
            'varsity_split' => "<rect x='150' y='0' width='150' height='365' fill='{$acc}' opacity='0.5'/>",
            'halftone_v' => "<polygon points='35,60 150,180 265,60 265,105 150,225 35,105' fill='{$acc}' opacity='0.28'/>",
            'cyber_stripes' => "<path d='M30,40 L230,360' stroke='{$acc}' stroke-width='26' opacity='0.45'/><path d='M75,30 L265,345' stroke='{$acc}' stroke-width='10' opacity='0.65'/>",
            'geometric_shards' => "<rect x='0' y='0' width='300' height='365' fill='url(#aiPatShards)'/>",
            'polygonal_web' => "<rect x='0' y='0' width='300' height='365' fill='url(#aiPatWeb)'/>",
            'camo_splash' => "<rect x='0' y='0' width='300' height='365' fill='url(#aiPatCamo)'/>",
            'hex_mesh' => "<rect x='0' y='0' width='300' height='365' fill='url(#aiPatHex)'/>",
            'minimal_crest' => "<rect x='40' y='45' width='220' height='275' rx='18' fill='none' stroke='{$acc}' stroke-width='2' stroke-dasharray='8 5' opacity='0.45'/>",
            'circuit' => "<rect x='0' y='0' width='300' height='365' fill='url(#aiPatCircuit)'/>",
            default => '',
        };
    }

    /**
     * Render patterns aligned to the assembled mockup silhouette (torso box for structural patterns,
     * full silhouette for seamless tiled patterns) so patterns match the 2D editor 1:1.
     */
    private static function buildMockupPatternSvgMarkup(string $pattern, string $acc, string $garmentType, float $opacity = 0.85): string
    {
        if (GraphicPatternLibrary::find($pattern)) {
            return GraphicPatternLibrary::svgPatternMarkup($pattern, 'aiGp', $opacity, 220, 260);
        }

        $tiled = match ($pattern) {
            'geometric_shards' => "<rect x='0' y='0' width='220' height='260' fill='url(#aiPatShards)'/>",
            'polygonal_web' => "<rect x='0' y='0' width='220' height='260' fill='url(#aiPatWeb)'/>",
            'camo_splash' => "<rect x='0' y='0' width='220' height='260' fill='url(#aiPatCamo)'/>",
            'hex_mesh' => "<rect x='0' y='0' width='220' height='260' fill='url(#aiPatHex)'/>",
            'circuit' => "<rect x='0' y='0' width='220' height='260' fill='url(#aiPatCircuit)'/>",
            'retro_hoops' => "<rect x='0' y='118' width='220' height='15' fill='{$acc}' opacity='0.82'/>",
            default => null,
        };
        if ($tiled !== null) {
            return $tiled;
        }

        // Exact torso bounding box inside each 220x270 assembled mockup silhouette
        [$tx, $ty, $tw, $th] = match ($garmentType) {
            'hoodie' => [54.0, 44.0, 112.0, 200.0],
            'bag' => [42.0, 72.0, 136.0, 180.0],
            'cap' => [48.0, 62.0, 124.0, 124.0],
            default => [55.0, 44.0, 110.0, 200.0],
        };

        $raw = self::buildPatternSvgMarkup($pattern, $acc, $opacity);
        if ($raw === '') {
            return '';
        }

        if ($pattern === 'side_panels' && in_array($garmentType, ['jersey', 'tshirt', 'hoodie'], true)) {
            $sideY = $garmentType === 'hoodie' ? 144.0 : 98.0;
            $sideH = 244.0 - $sideY;
            $lx = $garmentType === 'hoodie' ? 54.0 : 55.0;
            $rx = $garmentType === 'hoodie' ? 156.0 : 155.0;
            return "<rect x='{$lx}' y='{$sideY}' width='10' height='{$sideH}' fill='{$acc}' opacity='0.85'/><rect x='{$rx}' y='{$sideY}' width='10' height='{$sideH}' fill='{$acc}' opacity='0.85'/>";
        }

        // Map cut-piece torso [x=15..285 (w=270), y=0..360] onto the mockup torso [$tx..$tx+$tw, $ty..$ty+$th]
        $sx = round($tw / 270.0, 4);
        $sy = round($th / 360.0, 4);
        $ox = round($tx - (15.0 * $sx), 2);
        $oy = round($ty, 2);

        return "<g transform=\"translate({$ox} {$oy}) scale({$sx} {$sy})\">{$raw}</g>";
    }

    /**
     * Build a compact, crisp front-side garment mockup SVG (used on Checkout & Order Tracking cards)
     * combining body silhouette, gradient/solid color, pattern, collar, cuffs, and custom front artwork.
     */
    public static function buildFrontMockupSvg(array $spec): string
    {
        $c1 = htmlspecialchars(ColorConverter::resolveHex($spec['product_color'] ?? '#0F172A'), ENT_QUOTES, 'UTF-8');
        $c2 = htmlspecialchars(
            ($spec['color_mode'] ?? 'gradient') === 'gradient'
                ? ColorConverter::resolveHex($spec['product_color_secondary'] ?? $c1)
                : $c1,
            ENT_QUOTES,
            'UTF-8'
        );
        $acc = htmlspecialchars(ColorConverter::resolveHex($spec['jersey_accent_color'] ?? '#06B6D4'), ENT_QUOTES, 'UTF-8');
        $col = htmlspecialchars(ColorConverter::resolveHex($spec['collar_color'] ?? '#0B132B'), ENT_QUOTES, 'UTF-8');
        $cuff = htmlspecialchars(ColorConverter::resolveHex($spec['cuff_color'] ?? $acc), ENT_QUOTES, 'UTF-8');

        $garmentRaw = strtolower((string) ($spec['garment_type'] ?? 'jersey'));
        $pattern = (string) ($spec['jersey_pattern'] ?? 'solid');
        $gradientAngle = (string) ($spec['gradient_angle'] ?? 'diagonal');
        $collarStyle = (string) ($spec['collar_style'] ?? 'vneck');
        $hasSleeves = in_array($garmentRaw, ['jersey', 'tshirt'], true);
        $sleeveStripe = (bool) ($spec['sleeve_stripe'] ?? true);

        $gradDef = match ($gradientAngle) {
            'horizontal' => ['0%', '50%', '100%', '50%'],
            'vertical' => ['50%', '0%', '50%', '100%'],
            default => ['0%', '0%', '100%', '100%'],
        };
        $gradFillAttr = $gradientAngle === 'radial' ? 'url(#fmRadial)' : 'url(#fmGrad)';

        $patScale = max(0.5, min(2.2, (float) ($spec['pattern_scale'] ?? 1.0)));
        $patOpacity = max(0.1, min(1.0, (float) ($spec['pattern_opacity'] ?? 0.85)));
        $graphicPatDefs = GraphicPatternLibrary::svgDefs($acc, 'fmGp', $patScale);
        $patMarkup = str_replace(
            ['url(#aiPat', 'url(#aiGp_'],
            ['url(#fmPat', 'url(#fmGp_'],
            self::buildMockupPatternSvgMarkup($pattern, $acc, $garmentRaw, $patOpacity)
        );
        if (GraphicPatternLibrary::find($pattern)) {
            $patMarkup = GraphicPatternLibrary::svgPatternMarkup($pattern, 'fmGp', $patOpacity, 220, 260);
        }

        $mockupBodyClip = match ($garmentRaw) {
            'hoodie' => 'M55,48 C75,66 145,66 165,48 L206,76 L190,154 L166,146 L166,242 L54,242 L54,146 L30,154 L14,76 Z',
            'bag' => 'M42,74 L178,74 L168,240 C168,246 160,250 152,250 L68,250 C60,250 52,246 52,240 Z',
            'cap' => 'M48,180 C48,92 76,58 110,58 C144,58 172,92 172,180 Z',
            default => 'M55,44 L76,62 C95,68 125,68 144,62 L165,44 L205,72 L185,112 L165,98 L165,242 L55,242 L55,98 L35,112 L15,72 Z',
        };

        $frontPreviewValid = self::isValidImageSource($spec['preview_front'] ?? null) ? $spec['preview_front'] : null;
        $leftSleeveValid = $hasSleeves && self::isValidImageSource($spec['preview_left_sleeve'] ?? null) ? $spec['preview_left_sleeve'] : null;
        $rightSleeveValid = $hasSleeves && self::isValidImageSource($spec['preview_right_sleeve'] ?? null) ? $spec['preview_right_sleeve'] : null;

        [$artX, $artY, $artW, $artH] = match ($garmentRaw) {
            'cap' => [66, 92, 88, 72],
            'bag' => [54, 96, 112, 130],
            'hoodie' => [58, 76, 104, 128],
            default => [56, 70, 108, 146],
        };
        $frontArt = self::toDataUri($frontPreviewValid, $artX, $artY, $artW, $artH);
        $lSlArt = $leftSleeveValid ? self::toDataUri($leftSleeveValid, 18, 66, 36, 22, -24, 36, 77) : '';
        $rSlArt = $rightSleeveValid ? self::toDataUri($rightSleeveValid, 166, 66, 36, 22, 24, 184, 77) : '';

        $fallbackText = '';
        if ($frontArt === '') {
            $rawTitle = (string) ($spec['title'] ?? '');
            $rawSize = strtoupper((string) ($spec['garment_size'] ?? 'L'));
            if (!empty($spec['front_canvas']['objects'])) {
                $fallbackText = self::buildSvgPanelTextFallback($spec['front_canvas'], $rawTitle, $rawSize, '', $c1, 110, $garmentRaw === 'cap' ? 128 : 144, 96, true);
            }
        }

        // Extra garment details (handles, hood, brim, collar, cuffs, subtle shading)
        $extraUnder = '';
        $extraOver = '';
        if ($garmentRaw === 'bag') {
            $extraUnder = "<path d='M82,76 C82,18 90,12 110,12 C130,12 138,18 138,76' fill='none' stroke='{$col}' stroke-width='9' stroke-linecap='round' />";
            $extraOver = "<line x1='42' y1='86' x2='178' y2='86' stroke='#000000' stroke-opacity='0.22' stroke-width='1.5' stroke-dasharray='4 3' />";
        } elseif ($garmentRaw === 'cap') {
            $extraOver = "<line x1='110' y1='58' x2='110' y2='180' stroke='#64748B' stroke-width='1.2' stroke-opacity='0.6' />"
                . "<ellipse cx='110' cy='58' rx='7' ry='4.5' fill='{$acc}' stroke='#64748B' stroke-width='1' />"
                . "<path d='M40,179 C62,218 158,218 180,179 C152,192 68,192 40,179 Z' fill='{$gradFillAttr}' stroke='#475569' stroke-width='1.8' />";
        } elseif ($garmentRaw === 'hoodie') {
            $extraUnder = "<path d='M55,48 C62,10 158,10 165,48 C144,32 76,32 55,48 Z' fill='{$col}' stroke='#475569' stroke-width='1.5' />";
            $extraOver = "<line x1='98' y1='64' x2='96' y2='108' stroke='#CBD5E1' stroke-width='2.2' stroke-linecap='round' />"
                . "<line x1='122' y1='64' x2='124' y2='108' stroke='#CBD5E1' stroke-width='2.2' stroke-linecap='round' />"
                . "<path d='M74,174 L146,174 L158,224 L62,224 Z' fill='#000000' fill-opacity='0.18' stroke='#64748B' stroke-opacity='0.55' stroke-width='1.2' />"
                . "<rect x='54' y='228' width='112' height='14' fill='#000000' fill-opacity='0.22' />";
        } elseif ($garmentRaw === 'jersey') {
            $neckPath = $collarStyle === 'crew'
                ? "<path d='M76,62 C95,88 125,88 144,62' fill='none' stroke='{$col}' stroke-width='5' stroke-linecap='round' />"
                    . "<path d='M78,63 C96,84 124,84 142,63' fill='none' stroke='{$acc}' stroke-width='1.8' stroke-linecap='round' />"
                : ($collarStyle === 'mandarin'
                    ? "<path d='M80,58 L140,58 L134,74 L86,74 Z' fill='{$col}' stroke='#64748B' stroke-width='1.2' />"
                        . "<line x1='84' y1='66' x2='136' y2='66' stroke='{$acc}' stroke-width='1.6' />"
                    : "<path d='M78,62 L110,96 L142,62' fill='{$col}' fill-opacity='0.88' stroke='#64748B' stroke-width='1.2' />"
                        . "<path d='M80,62 L110,92 L140,62' fill='none' stroke='{$acc}' stroke-width='2.2' stroke-linecap='round' />");
            $stripes = $sleeveStripe
                ? "<line x1='55' y1='46' x2='24' y2='68' stroke='{$acc}' stroke-width='2.2' stroke-linecap='round' stroke-opacity='0.8' />"
                    . "<line x1='165' y1='46' x2='196' y2='68' stroke='{$acc}' stroke-width='2.2' stroke-linecap='round' stroke-opacity='0.8' />"
                : '';
            $extraOver = "<path d='M55,98 C62,115 64,140 64,242 L55,242 Z' fill='#000000' fill-opacity='0.22' />"
                . "<path d='M165,98 C158,115 156,140 156,242 L165,242 Z' fill='#000000' fill-opacity='0.22' />"
                . $stripes
                . "<line x1='15' y1='72' x2='35' y2='112' stroke='{$cuff}' stroke-width='4.5' stroke-linecap='round' />"
                . "<line x1='205' y1='72' x2='185' y2='112' stroke='{$cuff}' stroke-width='4.5' stroke-linecap='round' />"
                . $neckPath;
        } else {
            // tshirt
            $neckPath = $collarStyle === 'vneck'
                ? "<path d='M76,62 L110,92 L144,62' fill='none' stroke='{$col}' stroke-width='4.5' stroke-linecap='round' />"
                : "<path d='M76,62 C95,84 125,84 144,62' fill='none' stroke='{$col}' stroke-width='4.5' stroke-linecap='round' />";
            $extraOver = $neckPath . "<line x1='55' y1='234' x2='165' y2='234' stroke='#000000' stroke-opacity='0.2' stroke-width='1.2' />";
        }

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 220 260" width="220" height="260">
  <defs>
    <linearGradient id="fmGrad" x1="{$gradDef[0]}" y1="{$gradDef[1]}" x2="{$gradDef[2]}" y2="{$gradDef[3]}">
      <stop offset="0%" stop-color="{$c1}" />
      <stop offset="100%" stop-color="{$c2}" />
    </linearGradient>
    <radialGradient id="fmRadial" cx="50%" cy="44%" r="60%">
      <stop offset="0%" stop-color="{$c1}" />
      <stop offset="100%" stop-color="{$c2}" />
    </radialGradient>
    <pattern id="fmPatHex" width="20" height="34" patternUnits="userSpaceOnUse">
      <path d="M10,0 L20,6 L20,18 L10,24 L0,18 L0,6 Z" fill="none" stroke="{$acc}" stroke-width="1.3" opacity="0.45"/>
    </pattern>
    <pattern id="fmPatShards" width="60" height="60" patternUnits="userSpaceOnUse">
      <polygon points="0,0 30,15 15,45" fill="{$acc}" opacity="0.20"/>
      <polygon points="30,15 60,0 60,34" fill="#000000" opacity="0.16"/>
    </pattern>
    <pattern id="fmPatWeb" width="70" height="70" patternUnits="userSpaceOnUse">
      <path d="M0,15 L28,4 L55,22 L70,12 M12,0 L30,36 L8,66" fill="none" stroke="{$acc}" stroke-width="1.4" opacity="0.45"/>
    </pattern>
    <pattern id="fmPatCamo" width="85" height="85" patternUnits="userSpaceOnUse">
      <path d="M8,16 C24,4 40,20 34,38 C24,48 4,40 8,16 Z" fill="{$acc}" opacity="0.30"/>
      <path d="M50,8 C70,12 78,36 62,48 C48,52 44,28 50,8 Z" fill="#000000" opacity="0.28"/>
    </pattern>
    <pattern id="fmPatCircuit" width="75" height="75" patternUnits="userSpaceOnUse">
      <path d="M0,18 H24 L36,30 H62 M15,60 H42 L56,46 H75" fill="none" stroke="{$acc}" stroke-width="1.6" opacity="0.48"/>
    </pattern>
    {$graphicPatDefs}
    <clipPath id="fmClip"><path d="{$mockupBodyClip}" /></clipPath>
  </defs>
  {$extraUnder}
  <g clip-path="url(#fmClip)">
    <rect x="0" y="0" width="220" height="260" fill="{$gradFillAttr}" />
    {$patMarkup}
    {$frontArt}
    {$fallbackText}
    {$lSlArt}
    {$rSlArt}
  </g>
  <path d="{$mockupBodyClip}" fill="none" stroke="#64748B" stroke-width="1.6" />
  {$extraOver}
</svg>
SVG;
    }

    /**
     * Render a crisp full-garment composite PNG (white background, real garment silhouette,
     * gradient/solid color, collar/cuffs/accent stripes, overlaid non-blank artwork, and spec footer).
     */
    public static function renderPanelPngBinary(array $spec, string $side = 'front', ?\App\Models\OrderItem $item = null): string
    {
        $w = 1000;
        $h = 1180;
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        $parseRgb = static function (string $hex, array $fallback): array {
            $clean = ltrim(ColorConverter::resolveHex($hex), '#');
            if (strlen($clean) !== 6 || !ctype_xdigit($clean)) {
                return $fallback;
            }
            return [hexdec(substr($clean, 0, 2)), hexdec(substr($clean, 2, 2)), hexdec(substr($clean, 4, 2))];
        };

        $c1 = $parseRgb((string) ($spec['product_color'] ?? '#0F172A'), [15, 23, 42]);
        $isGrad = ($spec['color_mode'] ?? 'gradient') === 'gradient';
        $c2 = $isGrad ? $parseRgb((string) ($spec['product_color_secondary'] ?? ''), $c1) : $c1;
        $acc = $parseRgb((string) ($spec['jersey_accent_color'] ?? '#06B6D4'), [6, 182, 212]);
        $colRgb = $parseRgb((string) ($spec['collar_color'] ?? '#0B132B'), [11, 19, 43]);
        $cuffRgb = $parseRgb((string) ($spec['cuff_color'] ?? '#06B6D4'), $acc);
        $garment = strtolower((string) ($spec['garment_type'] ?? 'jersey'));
        $gradAngle = strtolower((string) ($spec['gradient_angle'] ?? 'diagonal'));

        // Pure crisp white background + subtle studio frame
        $bgWhite = imagecolorallocate($img, 255, 255, 255);
        $panelSoft = imagecolorallocate($img, 248, 250, 252);
        $border = imagecolorallocate($img, 226, 232, 240);
        $navy = imagecolorallocate($img, 15, 23, 42);
        $slate = imagecolorallocate($img, 71, 85, 105);
        $muted = imagecolorallocate($img, 100, 116, 139);
        $accCol = imagecolorallocate($img, $acc[0], $acc[1], $acc[2]);
        $collarCol = imagecolorallocate($img, $colRgb[0], $colRgb[1], $colRgb[2]);
        $cuffCol = imagecolorallocate($img, $cuffRgb[0], $cuffRgb[1], $cuffRgb[2]);

        imagefilledrectangle($img, 0, 0, $w, $h, $bgWhite);
        imagefilledrectangle($img, 36, 98, $w - 36, 940, $panelSoft);
        imagerectangle($img, 36, 98, $w - 36, 940, $border);

        // Build garment silhouette polygon mask in a separate surface
        $mask = imagecreatetruecolor($w, $h);
        $maskBg = imagecolorallocate($mask, 0, 0, 0);
        $maskFg = imagecolorallocate($mask, 255, 255, 255);
        imagefilledrectangle($mask, 0, 0, $w, $h, $maskBg);

        if ($garment === 'bag') {
            // Tote body
            $poly = [245, 290, 755, 290, 718, 865, 282, 865];
            imagefilledpolygon($mask, $poly, $maskFg);
            // Handles (drawn directly on $img behind body)
            imagesetthickness($img, 26);
            imagearc($img, 500, 300, 220, 290, 180, 360, $collarCol);
            imagesetthickness($img, 1);
        } elseif ($garment === 'cap') {
            // Cap dome
            imagefilledellipse($mask, 500, 560, 520, 420, $maskFg);
            imagefilledrectangle($mask, 200, 560, 800, 900, $maskBg);
            // Brim polygon
            $brim = [215, 558, 785, 558, 742, 650, 500, 700, 258, 650];
            imagefilledpolygon($mask, $brim, $maskFg);
        } elseif ($garment === 'hoodie') {
            // Hood behind neckline
            imagefilledellipse($img, 500, 215, 280, 165, $collarCol);
            $poly = [310, 195, 690, 195, 865, 330, 800, 615, 705, 585, 705, 875, 295, 875, 295, 585, 200, 615, 135, 330];
            imagefilledpolygon($mask, $poly, $maskFg);
        } else {
            // Jersey / T-Shirt
            $poly = [
                310, 175,
                385, 215,
                500, $side === 'back' ? 200 : 230,
                615, 215,
                690, 175,
                875, 290,
                795, 465,
                705, 405,
                705, 880,
                295, 880,
                295, 405,
                205, 465,
                125, 290,
            ];
            imagefilledpolygon($mask, $poly, $maskFg);
        }

        // Fill garment mask with smooth gradient matching spec
        $gx1 = 125; $gx2 = 875; $gy1 = 175; $gy2 = 880;
        for ($y = $gy1; $y <= $gy2; $y++) {
            $ty = ($y - $gy1) / max(1, $gy2 - $gy1);
            for ($x = $gx1; $x <= $gx2; $x += 2) {
                if ((imagecolorat($mask, $x, $y) & 0xFF) < 128) {
                    continue;
                }
                $tx = ($x - $gx1) / max(1, $gx2 - $gx1);
                $t = match ($gradAngle) {
                    'horizontal' => $tx,
                    'vertical' => $ty,
                    'radial' => min(1.0, sqrt((($tx - 0.5) * 1.6) ** 2 + (($ty - 0.45) * 1.6) ** 2)),
                    default => ($tx + $ty) * 0.5,
                };
                $r = (int) round($c1[0] + ($c2[0] - $c1[0]) * $t);
                $g = (int) round($c1[1] + ($c2[1] - $c1[1]) * $t);
                $b = (int) round($c1[2] + ($c2[2] - $c1[2]) * $t);
                $pix = imagecolorallocate($img, $r, $g, $b);
                imagesetpixel($img, $x, $y, $pix);
                imagesetpixel($img, $x + 1, $y, $pix);
            }
        }
        imagedestroy($mask);

        // Garment structural trims (collar, cuffs, sleeve stripes, pocket, brim seam)
        if (in_array($garment, ['jersey', 'tshirt'], true)) {
            $shadowCol = imagecolorallocatealpha($img, 0, 0, 0, 95);
            imagefilledpolygon($img, [295, 405, 325, 495, 325, 880, 295, 880], $shadowCol);
            imagefilledpolygon($img, [705, 405, 675, 495, 675, 880, 705, 880], $shadowCol);
            imagesetthickness($img, 14);
            imageline($img, 125, 290, 205, 465, $cuffCol);
            imageline($img, 875, 290, 795, 465, $cuffCol);
            if ($garment === 'jersey') {
                imagesetthickness($img, 7);
                imageline($img, 310, 180, 175, 285, $accCol);
                imageline($img, 690, 180, 825, 285, $accCol);
            }
            // Neckline
            imagesetthickness($img, 10);
            if ($side === 'back') {
                imagearc($img, 500, 214, 224, 34, 0, 180, $collarCol);
            } else {
                imageline($img, 385, 215, 500, 325, $collarCol);
                imageline($img, 615, 215, 500, 325, $collarCol);
                imagesetthickness($img, 5);
                imageline($img, 396, 215, 500, 315, $accCol);
                imageline($img, 604, 215, 500, 315, $accCol);
            }
            imagesetthickness($img, 1);
        } elseif ($garment === 'hoodie') {
            $pocketCol = imagecolorallocatealpha($img, 0, 0, 0, 92);
            imagefilledpolygon($img, [375, 625, 625, 625, 665, 800, 335, 800], $pocketCol);
            imagefilledrectangle($img, 295, 835, 705, 875, $pocketCol);
            if ($side === 'front') {
                $cord = imagecolorallocate($img, 226, 232, 240);
                imagesetthickness($img, 5);
                imageline($img, 458, 230, 450, 390, $cord);
                imageline($img, 542, 230, 550, 390, $cord);
                imagesetthickness($img, 1);
            }
        } elseif ($garment === 'cap') {
            imagesetthickness($img, 4);
            imageline($img, 500, 350, 500, 558, imagecolorallocatealpha($img, 255, 255, 255, 85));
            imagefilledellipse($img, 500, 352, 26, 16, $accCol);
            imagesetthickness($img, 1);
        } elseif ($garment === 'bag') {
            imagesetthickness($img, 3);
            imageline($img, 250, 332, 750, 332, imagecolorallocatealpha($img, 0, 0, 0, 80));
            imagesetthickness($img, 1);
        }

        // Composite actual panel artwork ONLY if visibly non-blank
        $key = match ($side) {
            'back' => 'preview_back',
            'left_sleeve' => 'preview_left_sleeve',
            'right_sleeve' => 'preview_right_sleeve',
            default => 'preview_front',
        };
        $rawSource = $spec[$key] ?? null;
        $artBytes = !empty($rawSource) && !self::isCatalogAssetPath($rawSource)
            ? self::resolveImageBytes($rawSource)
            : null;
        $hasArt = false;
        if ($artBytes !== null && strlen($artBytes) > 64 && !self::isImageVisiblyBlank($artBytes)) {
            $artIm = @imagecreatefromstring($artBytes);
            if ($artIm !== false) {
                $aw = imagesx($artIm);
                $ah = imagesy($artIm);
                [$zx, $zy, $zw, $zh] = match ($garment) {
                    'cap' => [340, 390, 320, 175],
                    'bag' => [320, 375, 360, 420],
                    'hoodie' => [330, 290, 340, 320],
                    default => [328, 295, 344, 495],
                };
                $scale = min($zw / max(1, $aw), $zh / max(1, $ah));
                $dw = (int) round($aw * $scale);
                $dh = (int) round($ah * $scale);
                $dx = (int) round($zx + ($zw - $dw) / 2);
                $dy = (int) round($zy + ($zh - $dh) / 2);
                imagealphablending($img, true);
                imagecopyresampled($img, $artIm, $dx, $dy, 0, 0, $dw, $dh, $aw, $ah);
                imagedestroy($artIm);
                $hasArt = true;
            }
        }

        // Clean note when a side intentionally has no artwork (never blank!)
        $lum = $c1[0] * 0.299 + $c1[1] * 0.587 + $c1[2] * 0.114;
        $fgGarment = $lum > 155 ? $navy : imagecolorallocate($img, 241, 245, 249);
        if (!$hasArt) {
            $msg = strtoupper(str_replace('_', ' ', $side)) . ' PANEL - PLAIN BASE COLOR';
            $mx = (int) max(120, ($w - strlen($msg) * 9) / 2);
            imagestring($img, 5, $mx, $garment === 'cap' ? 470 : 510, $msg, $fgGarment);
            $sub = '(No print artwork placed on this side)';
            $sx = (int) max(120, ($w - strlen($sub) * 8) / 2);
            imagestring($img, 4, $sx, $garment === 'cap' ? 500 : 540, $sub, $fgGarment);
        }

        // Header & Footer metadata (crisp print-ready white sheet)
        $sideHeading = strtoupper(str_replace('_', ' ', $side)) . ' MOCKUP';
        $title = (string) ($spec['title'] ?? ($item?->display_title ?? 'CampusDrop Custom Item'));
        imagestring($img, 5, 42, 34, 'CAMPUSDROP PRODUCTION PNG  |  ' . $sideHeading, $navy);
        imagestring($img, 4, 42, 62, 'Item: ' . substr($title, 0, 62), $slate);

        $cmyk = ColorConverter::hexToCmyk(ColorConverter::resolveHex((string) ($spec['product_color'] ?? '#0F172A')));
        $cmykStr = sprintf('CMYK(%d, %d, %d, %d)', $cmyk['c'], $cmyk['m'], $cmyk['y'], $cmyk['k']);
        $hexStr = strtoupper(ColorConverter::resolveHex((string) ($spec['product_color'] ?? '#0F172A')));
        $sizeStr = strtoupper((string) ($item?->size ?? ($spec['garment_size'] ?? 'L')));
        $qtyStr = (string) ($item?->quantity ?? 1);
        $fabricStr = (string) ($item?->fabric_name ?? ($spec['fabric_name'] ?? 'Standard Grade'));
        $artStatus = $hasArt ? 'Custom Artwork Embedded' : 'Plain / No Artwork on Side';

        imagefilledrectangle($img, 36, 962, $w - 36, 1140, $panelSoft);
        imagerectangle($img, 36, 962, $w - 36, 1140, $border);
        imagestring($img, 5, 62, 985, 'SPECIFICATIONS', $navy);
        imagestring($img, 4, 62, 1020, 'Size: ' . $sizeStr . '   |   Qty: ' . $qtyStr . ' pcs   |   Garment: ' . strtoupper($garment), $slate);
        imagestring($img, 4, 62, 1052, 'Color: ' . $cmykStr . ' (' . $hexStr . ')' . ($isGrad ? ' [GRADIENT]' : ' [SOLID]'), $slate);
        imagestring($img, 4, 62, 1084, 'Fabric: ' . substr($fabricStr, 0, 48) . '   |   Panel: ' . $artStatus, $muted);

        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        imagedestroy($img);

        return $png;
    }

    public static function frontMockupDataUri(array $spec): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode(self::buildFrontMockupSvg($spec));
    }

    private static function pdfEscape(string $str): string
    {
        $ascii = preg_replace('/[^\x20-\x7E]/', ' ', $str) ?? '';
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }
}
