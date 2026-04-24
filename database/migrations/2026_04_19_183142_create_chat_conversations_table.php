<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distributor_id')
                  ->constrained()
                  ->onDelete('cascade');
            $table->foreignId('assigned_to')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');
            $table->string('subject')->nullable();
            $table->enum('status', [
                'open',
                'pending',
                'resolved',
                'closed',
            ])->default('open');
            $table->enum('priority', [
                'low',
                'normal',
                'high',
                'urgent',
            ])->default('normal');
            $table->string('reference_type')->nullable();
            $table->string('reference_id')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->integer('unread_count_distributor')->default(0);
            $table->integer('unread_count_support')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_conversations');
    }
};