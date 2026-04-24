<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distributors', function (Blueprint $table) {
            $table->id();

            // Link to users table
            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade');

            // Business Info
            $table->string('distributor_id')->unique();
            $table->string('business_name');
            $table->string('cac_number')->unique();
            $table->string('business_address');
            $table->string('city');
            $table->string('state');
            $table->string('country')->default('Nigeria');

            // Contact
            $table->string('contact_person');
            $table->string('contact_phone');
            $table->string('contact_email');

            // Documents
            $table->string('cac_document')->nullable();
            $table->string('id_document')->nullable();

            // Tier System
            $table->enum('tier', [
                'bronze',
                'silver',
                'gold',
                'platinum'
            ])->default('bronze');

            // Credit System
            $table->decimal('credit_limit', 15, 2)->default(0);
            $table->decimal('credit_used', 15, 2)->default(0);
            $table->decimal('credit_score', 5, 2)->default(0);
            $table->enum('credit_status', [
                'none',
                'active',
                'suspended'
            ])->default('none');

            // Financial
            $table->decimal('wallet_balance', 15, 2)->default(0);
            $table->decimal('total_spent', 15, 2)->default(0);
            $table->integer('total_orders')->default(0);

            // Referral
            $table->string('referral_code')->unique();
            $table->foreignId('referred_by')
                  ->nullable()
                  ->constrained('distributors')
                  ->onDelete('set null');

            // Account Manager
            $table->foreignId('account_manager_id')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');

            // Approval
            $table->foreignId('approved_by')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();

            // Notes
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distributors');
    }
};