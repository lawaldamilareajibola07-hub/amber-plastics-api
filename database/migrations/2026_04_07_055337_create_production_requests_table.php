<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_requests', function (Blueprint $table) {
            $table->id();

            // Request Identity
            $table->string('request_number')->unique();

            // Linked order (optional — null if manual)
            $table->foreignId('order_id')
                  ->nullable()
                  ->constrained()
                  ->onDelete('set null');

            // Who created it
            $table->foreignId('created_by')
                  ->constrained('users')
                  ->onDelete('cascade');

            // Assigned to
            $table->foreignId('assigned_to')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');

            // Product details
            $table->foreignId('product_id')
                  ->constrained()
                  ->onDelete('cascade');
            $table->string('product_name');
            $table->integer('quantity');
            $table->string('color')->nullable();
            $table->string('size')->nullable();

            // Status
            $table->enum('status', [
                'pending',
                'in_production',
                'completed',
                'ready_for_dispatch',
            ])->default('pending');

            // Priority
            $table->enum('priority', [
                'normal',
                'urgent',
                'critical',
            ])->default('normal');

            // Dates
            $table->timestamp('expected_completion_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('ready_at')->nullable();

            // Batch & Quality
            $table->string('batch_number')->nullable();
            $table->enum('quality_check', [
                'pending',
                'passed',
                'failed',
            ])->nullable();
            $table->text('quality_notes')->nullable();

            // Material status
            $table->enum('material_status', [
                'not_requested',
                'requested',
                'ready',
            ])->default('not_requested');

            // Notes
            $table->text('sales_notes')->nullable();
            $table->text('production_notes')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_requests');
    }
};