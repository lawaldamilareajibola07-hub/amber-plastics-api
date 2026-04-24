<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            // Category
            $table->foreignId('category_id')
                  ->constrained()
                  ->onDelete('cascade');

            // Basic Info
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku')->unique();
            $table->text('description')->nullable();

            // Pricing per tier
            $table->decimal('price_bronze', 15, 2)->default(0);
            $table->decimal('price_silver', 15, 2)->default(0);
            $table->decimal('price_gold', 15, 2)->default(0);
            $table->decimal('price_platinum', 15, 2)->default(0);

            // Stock
            $table->integer('stock_quantity')->default(0);
            $table->integer('low_stock_threshold')->default(10);
            $table->integer('moq')->default(1);

            // Product details
            $table->json('colors')->nullable();
            $table->json('sizes')->nullable();
            $table->string('weight')->nullable();
            $table->string('dimensions')->nullable();
            $table->string('material')->nullable();

            // Images
            $table->string('main_image')->nullable();
            $table->json('gallery_images')->nullable();

            // Flags
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_new')->default(false);

            // Stats
            $table->integer('total_orders')->default(0);
            $table->decimal('total_revenue', 15, 2)->default(0);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};