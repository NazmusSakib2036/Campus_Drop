<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductMaterial;
use App\Models\Setting;

class CustomOrderPricing
{
    public const HANDLING_FEE_PER_UNIT = 25.00;
    public const PLATFORM_FEE_PERCENT = 5.0;

    /**
     * Load live pricing and shipping rules configured on /admin-panel/settings.
     */
    public static function liveRules(): array
    {
        $bulkTiers = [
            ['min' => (int) Setting::get('bulk_tier_1_min', 10), 'discount' => (float) Setting::get('bulk_tier_1_discount', 5)],
            ['min' => (int) Setting::get('bulk_tier_2_min', 25), 'discount' => (float) Setting::get('bulk_tier_2_discount', 10)],
            ['min' => (int) Setting::get('bulk_tier_3_min', 50), 'discount' => (float) Setting::get('bulk_tier_3_discount', 15)],
            ['min' => (int) Setting::get('bulk_tier_4_min', 100), 'discount' => (float) Setting::get('bulk_tier_4_discount', 20)],
        ];
        usort($bulkTiers, fn ($a, $b) => $b['min'] <=> $a['min']);

        return [
            'front_print_fee' => (float) Setting::get('base_print_fee_front', 80.00),
            'back_print_fee' => (float) Setting::get('base_print_fee_back', 60.00),
            'handling_fee' => self::HANDLING_FEE_PER_UNIT,
            'platform_fee_percent' => self::PLATFORM_FEE_PERCENT,
            'bulk_tiers' => $bulkTiers,
            'free_shipping_enabled' => (bool) Setting::get('free_shipping_enabled', false),
            'free_shipping_threshold' => (float) Setting::get('free_shipping_threshold', 3000.00),
            'shipping_campus_dhaka' => (float) Setting::get('shipping_campus_dhaka', Setting::get('shipping_campus_pickup', 50.00)),
            'shipping_inside_dhaka' => (float) Setting::get('shipping_inside_dhaka', 75.00),
            'shipping_outside_dhaka' => (float) Setting::get('shipping_outside_dhaka', 150.00),
            'min_order_quantity' => max(1, (int) Setting::get('min_order_quantity', 20)),
        ];
    }

    /**
     * Calculate exact pricing breakdown for either:
     *  - Plain direct catalog order ($isCustom = false): base_price (+ optional fabric)
     *  - Edited 2D/3D custom order ($isCustom = true): plain base + fabric + bulk discount + print fee + handling + 5% platform fee
     */
    public static function calculate(
        Product $product,
        int $quantity,
        string $printMethod = 'dtf',
        int $printLocations = 1,
        ?ProductMaterial $material = null,
        bool $isCustom = true
    ): array {
        $qty = max(1, $quantity);
        $method = in_array($printMethod, ['screen', 'dtg', 'dtf', 'sublimation', 'embroidery'], true)
            ? $printMethod
            : 'dtf';
        $locations = $printLocations === 2 ? 2 : 1;
        $rules = self::liveRules();

        $basePlainUnit = (float) $product->base_price;
        $fabricSurcharge = $material ? max(0.0, (float) $material->additional_cost) : 0.0;
        $baseUnitGarment = $basePlainUnit + $fabricSurcharge;

        if (!$isCustom) {
            $subtotal = $baseUnitGarment * $qty;
            $deliveryCost = ($rules['free_shipping_enabled'] || $subtotal >= $rules['free_shipping_threshold'])
                ? 0.00
                : $rules['shipping_inside_dhaka'];

            return [
                'is_custom' => false,
                'product_name' => $product->name,
                'quantity' => $qty,
                'print_method' => 'PLAIN',
                'print_locations' => 0,
                'garment_base_raw' => round($basePlainUnit, 2),
                'fabric_surcharge' => round($fabricSurcharge, 2),
                'garment_base_unit' => round($baseUnitGarment, 2),
                'volume_discount_percent' => 0,
                'garment_unit_discounted' => round($baseUnitGarment, 2),
                'printing_unit_cost' => 0.00,
                'customization_unit_cost' => 0.00,
                'platform_fee_percent' => 0,
                'platform_margin' => 0.00,
                'subtotal_before_platform' => round($subtotal, 2),
                'subtotal_before_delivery' => round($subtotal, 2),
                'delivery_cost' => round($deliveryCost, 2),
                'free_shipping_threshold' => round($rules['free_shipping_threshold'], 2),
                'unit_price' => round($baseUnitGarment, 2),
                'total_estimated' => round($subtotal + $deliveryCost, 2),
            ];
        }

        // Bulk tier discount from /admin-panel/settings
        $volumeDiscountRate = 0.0;
        foreach ($rules['bulk_tiers'] as $tier) {
            if ($tier['min'] > 0 && $qty >= $tier['min']) {
                $volumeDiscountRate = max(0.0, min(0.80, $tier['discount'] / 100));
                break;
            }
        }
        $discountedGarmentUnit = $baseUnitGarment * (1 - $volumeDiscountRate);

        // Print fee anchored to /admin-panel/settings base_print_fee_front / base_print_fee_back
        $baseLocationFee = $locations === 2
            ? ($rules['front_print_fee'] + $rules['back_print_fee'])
            : $rules['front_print_fee'];

        $setupFee = 0.0;
        switch ($method) {
            case 'screen':
                $setupFee = $qty >= 50 ? 300.0 : 600.0;
                $printCostPerUnit = round($baseLocationFee * 0.65, 2) + ($setupFee / $qty);
                break;
            case 'dtg':
                $printCostPerUnit = round($baseLocationFee * 1.25, 2);
                break;
            case 'sublimation':
                $printCostPerUnit = round($baseLocationFee * 0.90, 2);
                break;
            case 'embroidery':
                $setupFee = 800.0;
                $printCostPerUnit = round($baseLocationFee * 1.50, 2) + ($setupFee / $qty);
                break;
            case 'dtf':
            default:
                $printCostPerUnit = $baseLocationFee;
                break;
        }

        $handlingUnit = $rules['handling_fee'];
        $subtotalBeforePlatform = ($discountedGarmentUnit + $printCostPerUnit + $handlingUnit) * $qty;
        $platformMargin = $subtotalBeforePlatform * ($rules['platform_fee_percent'] / 100);
        $subtotalWithPlatform = $subtotalBeforePlatform + $platformMargin;

        $deliveryCost = ($rules['free_shipping_enabled'] || $subtotalBeforePlatform >= $rules['free_shipping_threshold'])
            ? 0.00
            : $rules['shipping_inside_dhaka'];

        $totalEstimated = $subtotalWithPlatform + $deliveryCost;
        $unitPriceExclDelivery = $subtotalWithPlatform / $qty;

        return [
            'is_custom' => true,
            'product_name' => $product->name,
            'quantity' => $qty,
            'print_method' => strtoupper($method),
            'print_locations' => $locations,
            'setup_fee' => round($setupFee, 2),
            'garment_base_raw' => round($basePlainUnit, 2),
            'fabric_surcharge' => round($fabricSurcharge, 2),
            'garment_base_unit' => round($baseUnitGarment, 2),
            'volume_discount_percent' => round($volumeDiscountRate * 100),
            'garment_unit_discounted' => round($discountedGarmentUnit, 2),
            'printing_unit_cost' => round($printCostPerUnit, 2),
            'customization_unit_cost' => round($handlingUnit, 2),
            'platform_fee_percent' => $rules['platform_fee_percent'],
            'platform_margin' => round($platformMargin, 2),
            'subtotal_before_platform' => round($subtotalBeforePlatform, 2),
            'subtotal_before_delivery' => round($subtotalWithPlatform, 2),
            'delivery_cost' => round($deliveryCost, 2),
            'free_shipping_threshold' => round($rules['free_shipping_threshold'], 2),
            'unit_price' => round($unitPriceExclDelivery, 2),
            'total_estimated' => round($totalEstimated, 2),
        ];
    }
}
