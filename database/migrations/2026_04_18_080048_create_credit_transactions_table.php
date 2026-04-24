<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distributor_id')
                  ->constrained()
                  ->onDelete('cascade');
            $table->foreignId('order_id')
                  ->nullable()
                  ->constrained()
                  ->onDelete('set null');
            $table->string('reference')->unique();
            $table->enum('type', [
                'credit_used',
                'credit_repaid',
                'credit_limit_increased',
                'credit_limit_decreased',
            ]);
            $table->decimal('amount', 15, 2);
            $table->decimal('credit_used_before', 15, 2);
            $table->decimal('credit_used_after', 15, 2);
            $table->decimal('credit_limit', 15, 2);
            $table->timestamp('due_date')->nullable();
            $table->enum('status', [
                'active',
                'repaid',
                'overdue',
            ])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_transactions');
    }
};