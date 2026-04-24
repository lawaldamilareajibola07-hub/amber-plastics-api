<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flash_sales', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('product_id')
                  ->constrained()
                  ->onDelete('cascade');
            $table->decimal('discount_percentage', 5, 2);
            $table->decimal('original_price_bronze', 15, 2);
            $table->decimal('sale_price_bronze', 15, 2);
            $table->decimal('original_price_silver', 15, 2);
            $table->decimal('sale_price_silver', 15, 2);
            $table->decimal('original_price_gold', 15, 2);
            $table->decimal('sale_price_gold', 15, 2);
            $table->decimal('original_price_platinum', 15, 2);
            $table->decimal('sale_price_platinum', 15, 2);
            $table->integer('stock_limit')->nullable();
            $table->integer('sold_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();  // Fixed: nullable() added
            $table->timestamp('ends_at')->nullable();    // Fixed: nullable() added
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flash_sales');
    }
};