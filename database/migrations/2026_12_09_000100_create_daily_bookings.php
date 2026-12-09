<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('daily_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->string('access_token', 80)->unique();
            $table->foreignId('room_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('guest_name', 120);
            $table->string('guest_phone', 30);
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedInteger('nights');
            $table->decimal('nightly_rate', 15, 2);
            $table->decimal('total_amount', 15, 2);
            $table->string('status', 24)->default('PENDING');
            $table->timestamp('hold_expires_at');
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['room_id', 'check_in', 'check_out']);
            $table->index(['status', 'hold_expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_bookings');
    }
};
