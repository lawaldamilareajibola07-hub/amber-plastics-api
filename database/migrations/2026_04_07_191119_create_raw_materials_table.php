<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->string('unit')->default('kg');
            $table->decimal('quantity_in_stock', 15, 2)->default(0);
            $table->decimal('low_stock_threshold', 15, 2)->default(10);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->enum('status', [
                'available',
                'low_stock',
                'out_of_stock',
            ])->default('available');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_materials');
    }
};