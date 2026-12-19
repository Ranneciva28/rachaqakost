<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('daily_booking_amendments', function (Blueprint $table) {
            $table->id();
            // No booking FK: retain the audit record after a deliberate deletion.
            $table->unsignedBigInteger('daily_booking_id')->index();
            $table->string('reference', 32)->index();
            $table->string('action', 32);
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('before');
            $table->json('after')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_booking_amendments');
    }
};
