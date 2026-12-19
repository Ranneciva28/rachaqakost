<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyBooking extends Model
{
    protected $fillable = ['reference', 'access_token', 'room_category_id', 'room_id', 'guest_name', 'guest_phone', 'check_in', 'check_out', 'nights', 'nightly_rate', 'total_amount', 'status', 'hold_expires_at', 'confirmed_at', 'confirmed_by', 'cancelled_at', 'checked_in_at', 'checked_in_by', 'checked_out_at', 'checked_out_by'];

    protected $casts = ['check_in' => 'date', 'check_out' => 'date', 'hold_expires_at' => 'datetime', 'confirmed_at' => 'datetime', 'cancelled_at' => 'datetime', 'checked_in_at' => 'datetime', 'checked_out_at' => 'datetime', 'nightly_rate' => 'decimal:2', 'total_amount' => 'decimal:2'];

    public function category() { return $this->belongsTo(RoomCategory::class, 'room_category_id'); }
    public function room() { return $this->belongsTo(Room::class); }
    public function payment() { return $this->hasOne(DailyBookingPayment::class); }

    // Paid advance bookings become active on their booked arrival date, without
    // a second payment or a scheduler. Early physical checkout does not release booked nights.
    public function operationalStayState(): string
    {
        if ($this->status === 'CANCELLED') return 'Dibatalkan';
        if ($this->status !== 'CONFIRMED' || !$this->payment) return 'Belum lunas';
        if ($this->checked_out_at) return 'Check-out';
        if (today()->lt($this->check_in)) return 'Lunas · Menunggu tanggal masuk';
        if (today()->gte($this->check_out)) return 'Masa menginap selesai';
        return 'Check-in otomatis';
    }

    public function isBlocking(): bool
    {
        return $this->status === 'CONFIRMED' || (in_array($this->status, ['PENDING', 'REPORTED'], true) && $this->hold_expires_at->isFuture());
    }
}

