<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_chat_stickers', function (Blueprint $table) {
            $table->id();
            $table->string('pack_name');
            $table->string('name');
            $table->string('url');
            $table->string('emoji')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_chat_stickers');
    }
};