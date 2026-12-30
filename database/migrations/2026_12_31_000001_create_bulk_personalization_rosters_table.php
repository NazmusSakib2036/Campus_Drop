<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bulk_personalization_rosters')) {
            return;
        }

        Schema::create('bulk_personalization_rosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('title')->default('Bulk Name & Number Drop');
            $table->string('color', 32)->default('#0F172A');
            $table->decimal('print_width_in', 5, 2)->default(12.00);
            $table->decimal('print_height_in', 5, 2)->default(16.00);
            $table->longText('design_json');
            $table->longText('artwork_preview')->nullable();
            $table->json('rows_json');
            $table->json('size_breakdown_json');
            $table->unsignedInteger('total_quantity')->default(0);
            $table->unsignedInteger('warning_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_personalization_rosters');
    }
};
