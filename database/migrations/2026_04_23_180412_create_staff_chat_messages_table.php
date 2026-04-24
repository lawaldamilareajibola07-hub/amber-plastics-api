<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')
                  ->constrained('staff_chat_rooms')
                  ->onDelete('cascade');
            $table->foreignId('sender_id')
                  ->constrained('users')
                  ->onDelete('cascade');
            $table->foreignId('reply_to_id')
                  ->nullable()
                  ->constrained('staff_chat_messages')
                  ->onDelete('set null');
            $table->text('message')->nullable();
            $table->enum('type', [
                'text',
                'image',
                'file',
                'voice_note',
                'sticker',
                'system',
            ])->default('text');
            $table->string('attachment')->nullable();
            $table->string('attachment_name')->nullable();
            $table->integer('attachment_size')->nullable();
            $table->integer('duration')->nullable();
            $table->boolean('is_deleted')->default(false);
            $table->boolean('deleted_for_everyone')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_chat_messages');
    }
};