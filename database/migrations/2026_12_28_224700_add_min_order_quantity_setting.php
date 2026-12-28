<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('settings')->where('key', 'min_order_quantity')->exists();

        if (!$exists) {
            DB::table('settings')->insert([
                'key' => 'min_order_quantity',
                'value' => '20',
                'type' => 'integer',
                'group' => 'pricing',
                'label' => 'Minimum Order Quantity (MOQ)',
                'description' => 'Minimum pieces required to place any order. Also sets the initial default quantity across products, studios, and checkout.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'min_order_quantity')->delete();
    }
};
