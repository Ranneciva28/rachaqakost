<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyBookingAmendment extends Model
{
    protected $fillable = ['daily_booking_id', 'reference', 'action', 'performed_by', 'before', 'after'];

    protected $casts = ['before' => 'array', 'after' => 'array'];
}
