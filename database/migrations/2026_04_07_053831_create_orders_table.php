<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Order Identity
            $table->string('order_number')->unique();
            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade');
            $table->foreignId('distributor_id')
                  ->constrained()
                  ->onDelete('cascade');

            // Order Status
            $table->enum('status', [
                'pending',
                'confirmed',
                'packed',
                'dispatched',
                'delivered',
                'cancelled',
            ])->default('pending');

            // Payment
            $table->enum('payment_method', [
                'paystack',
                'flutterwave',
                'bank_transfer',
                'wallet',
                'credit',
            ])->default('bank_transfer');

            $table->enum('payment_status', [
                'unpaid',
                'partial',
                'paid',
            ])->default('unpaid');

            $table->decimal('amount_paid', 15, 2)->default(0);

            // Financials
            $table->decimal('subtotal', 15, 2);
            $table->decimal('vat_amount', 15, 2);
            $table->decimal('delivery_fee', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2);

            // Delivery
            $table->enum('delivery_type', [
                'delivery',
                'pickup',
            ])->default('delivery');

            $table->string('delivery_address')->nullable();
            $table->string('delivery_city')->nullable();
            $table->string('delivery_state')->nullable();
            $table->timestamp('scheduled_delivery_date')->nullable();
            $table->string('delivery_notes')->nullable();

            // Tracking
            $table->string('waybill_number')->nullable();
            $table->string('logistics_partner')->nullable();
            $table->string('qr_code')->nullable();

            // Proof of delivery
            $table->string('pod_photo')->nullable();
            $table->string('pod_signature')->nullable();
            $table->timestamp('delivered_at')->nullable();

            // Split delivery
            $table->boolean('is_split_delivery')->default(false);
            $table->integer('split_delivery_count')->default(1);

            // Notes
            $table->text('order_notes')->nullable();
            $table->text('admin_notes')->nullable();

            // Cancellation
            $table->string('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};