<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Set catalog base_price values to plain (unprinted) garment/fabric base costs.
     * Print cost, handling fee, platform fee, and bulk tier discounts are layered on top for custom orders.
     */
    public function up(): void
    {
        $plainPrices = [
            'apex-pro-cyber-jersey' => 180.00,
            'campus-canvas-minimalist-tote' => 125.00,
            'quantum-boxy-fit-tee' => 300.00,
            'aerodrop-heavyweight-hoodie' => 500.00,
            'heritage-structured-snapback' => 300.00,
        ];

        foreach ($plainPrices as $slug => $price) {
            DB::table('products')->where('slug', $slug)->update([
                'base_price' => $price,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $previousPrices = [
            'apex-pro-cyber-jersey' => 350.00,
            'campus-canvas-minimalist-tote' => 250.00,
            'quantum-boxy-fit-tee' => 450.00,
            'aerodrop-heavyweight-hoodie' => 800.00,
            'heritage-structured-snapback' => 450.00,
        ];

        foreach ($previousPrices as $slug => $price) {
            DB::table('products')->where('slug', $slug)->update([
                'base_price' => $price,
                'updated_at' => now(),
            ]);
        }
    }
};
