<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('split_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                  ->constrained()
                  ->onDelete('cascade');
            $table->string('batch_number');
            $table->integer('batch_sequence');
            $table->enum('status', [
                'pending',
                'packed',
                'dispatched',
                'delivered',
            ])->default('pending');
            $table->string('waybill_number')->nullable();
            $table->string('logistics_partner')->nullable();
            $table->string('qr_code')->nullable();
            $table->string('pod_photo')->nullable();
            $table->timestamp('scheduled_date')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('items')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('split_deliveries');
    }
};