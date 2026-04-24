<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->boolean('is_popup')->default(false)->after('is_read');
            $table->boolean('popup_shown')->default(false)->after('is_popup');
            $table->string('popup_type')->nullable()->after('popup_shown');
            $table->json('popup_data')->nullable()->after('popup_type');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn([
                'is_popup',
                'popup_shown',
                'popup_type',
                'popup_data',
            ]);
        });
    }
};