<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('order_id')
                  ->constrained()
                  ->onDelete('cascade');
            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade');
            $table->foreignId('assigned_to')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');
            $table->enum('type', [
                'wrong_item',
                'damaged_item',
                'missing_item',
                'wrong_quantity',
                'quality_issue',
                'delivery_issue',
                'other',
            ]);
            $table->enum('status', [
                'pending',
                'under_review',
                'resolved',
                'rejected',
                'closed',
            ])->default('pending');
            $table->enum('resolution_type', [
                'replacement',
                'refund',
                'credit_note',
                'partial_refund',
                'no_action',
            ])->nullable();
            $table->text('description');
            $table->json('evidence')->nullable();
            $table->text('admin_notes')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->decimal('refund_amount', 15, 2)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disputes');
    }
};