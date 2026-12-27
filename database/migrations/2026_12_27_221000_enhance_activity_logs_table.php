<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('activity_logs', 'category')) {
                $table->string('category', 32)->default('system')->index()->after('user_id');
            }
            if (!Schema::hasColumn('activity_logs', 'level')) {
                $table->string('level', 16)->default('info')->index()->after('action');
            }
            if (!Schema::hasColumn('activity_logs', 'meta')) {
                $table->json('meta')->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            foreach (['category', 'level', 'meta'] as $col) {
                if (Schema::hasColumn('activity_logs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
