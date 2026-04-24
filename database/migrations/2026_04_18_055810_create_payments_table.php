<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Links
            $table->foreignId('order_id')
                  ->constrained()
                  ->onDelete('cascade');
            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade');

            // Payment details
            $table->string('reference')->unique();
            $table->string('gateway');
            $table->decimal('amount', 15, 2);
            $table->string('currency')->default('NGN');

            // Status
            $table->enum('status', [
                'pending',
                'success',
                'failed',
                'refunded',
            ])->default('pending');

            // Gateway response
            $table->string('gateway_reference')->nullable();
            $table->json('gateway_response')->nullable();

            // Bank transfer details
            $table->string('bank_name')->nullable();
            $table->string('account_name')->nullable();
            $table->string('transfer_reference')->nullable();
            $table->string('transfer_receipt')->nullable();

            // Verified by (for bank transfer)
            $table->foreignId('verified_by')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');
            $table->timestamp('verified_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};