<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('universities')
            ->whereRaw('UPPER(code) = ?', ['NUB'])
            ->orWhere('slug', 'nub')
            ->exists();

        if (!$exists) {
            DB::table('universities')->insert([
                'name' => 'Northern University Bangladesh',
                'code' => 'NUB',
                'slug' => 'nub',
                'city' => 'Dhaka',
                'address' => '111/2 Kawlar Jame Mosjid Road, Ashkona, Dhaka 1230',
                'website' => 'https://nub.ac.bd',
                'logo' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('universities')->where('slug', 'nub')->delete();
    }
};
