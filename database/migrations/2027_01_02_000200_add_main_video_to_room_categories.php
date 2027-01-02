<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('room_categories', function (Blueprint $table) {
            $table->uuid('main_video_token')->nullable()->unique();
            $table->string('main_video_name', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('room_categories', function (Blueprint $table) {
            $table->dropUnique(['main_video_token']);
            $table->dropColumn(['main_video_token', 'main_video_name']);
        });
    }
};
