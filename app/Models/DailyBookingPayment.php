<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyBookingPayment extends Model
{
    protected $fillable = ['daily_booking_id', 'amount', 'paid_at', 'method', 'recorded_by'];

    protected $casts = ['amount' => 'decimal:2', 'paid_at' => 'date'];

    public function booking() { return $this->belongsTo(DailyBooking::class, 'daily_booking_id'); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
}
