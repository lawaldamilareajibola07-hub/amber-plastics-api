<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_negotiations', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade');
            $table->foreignId('product_id')
                  ->constrained()
                  ->onDelete('cascade');
            $table->foreignId('handled_by')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');
            $table->integer('quantity');
            $table->decimal('standard_price', 15, 2);
            $table->decimal('requested_price', 15, 2);
            $table->decimal('offered_price', 15, 2)->nullable();
            $table->decimal('final_price', 15, 2)->nullable();
            $table->enum('status', [
                'pending',
                'under_review',
                'counter_offered',
                'approved',
                'rejected',
                'expired',
            ])->default('pending');
            $table->text('distributor_notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_negotiations');
    }
};