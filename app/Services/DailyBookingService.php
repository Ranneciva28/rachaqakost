<?php

namespace App\Services;

use App\Models\DailyBooking;
use App\Models\Room;
use App\Models\RoomCategory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DailyBookingService
{
    public function availableRooms(RoomCategory $category, string $from, string $until)
    {
        // Check-out is exclusive. Occupied monthly rooms and maintenance are excluded.
        $blocked = DailyBooking::query()->select('room_id')
            ->where('check_in', '<', $until)->where('check_out', '>', $from)
            ->where(fn ($q) => $q->where('status', 'CONFIRMED')
                ->orWhere(fn ($q) => $q->whereIn('status', ['PENDING', 'REPORTED'])->where('hold_expires_at', '>', now())));

        return Room::query()->where('room_category_id', $category->id)->where('status', 'KOSONG')
            ->whereDoesntHave('activeTenant')->whereNotIn('id', $blocked)
            ->orderBy('floor')->orderBy('number')->get();
    }

    public function hold(RoomCategory $category, array $data): DailyBooking
    {
        return DB::transaction(function () use ($category, $data) {
            // Serialize every reservation for this category, including on MariaDB.
            $category = RoomCategory::whereKey($category->id)->lockForUpdate()->firstOrFail();
            $from = CarbonImmutable::parse($data['check_in']);
            $until = CarbonImmutable::parse($data['check_out']);
            $nights = (int) $from->diffInDays($until);
            if ($nights < 1 || $nights > 30 || (float) $category->daily_price <= 0) {
                throw ValidationException::withMessages(['check_out' => 'Tanggal atau tarif harian tidak valid.']);
            }
            $room = $this->availableRooms($category, $data['check_in'], $data['check_out'])->first();
            if (!$room) throw ValidationException::withMessages(['check_in' => 'Kamar kategori ini sudah penuh pada tanggal tersebut. Silakan pilih tanggal lain.']);

            return DailyBooking::create([
                'reference' => 'RK-' . strtoupper(Str::random(10)),
                'access_token' => Str::random(64),
                'room_category_id' => $category->id,
                'room_id' => $room->id,
                'guest_name' => $data['guest_name'],
                'guest_phone' => $data['guest_phone'],
                'check_in' => $from->toDateString(),
                'check_out' => $until->toDateString(),
                'nights' => $nights,
                'nightly_rate' => $category->daily_price,
                'total_amount' => round($nights * (float) $category->daily_price, 2),
                'status' => 'PENDING',
                'hold_expires_at' => now()->addMinutes(20),
            ]);
        }, 3);
    }

    public function createByAdmin(RoomCategory $category, array $data, int $userId): DailyBooking
    {
        return DB::transaction(function () use ($category, $data, $userId) {
            $category = RoomCategory::whereKey($category->id)->lockForUpdate()->firstOrFail();
            $from = CarbonImmutable::parse($data['check_in']);
            $until = CarbonImmutable::parse($data['check_out']);
            $nights = (int) $from->diffInDays($until);
            if ($nights < 1 || $nights > 30 || (float) $category->daily_price <= 0) {
                throw ValidationException::withMessages(['check_out' => 'Pilih 1–30 malam dengan tarif harian yang tersedia.']);
            }
            $rooms = $this->availableRooms($category, $data['check_in'], $data['check_out']);
            $room = isset($data['room_id']) ? $rooms->firstWhere('id', (int) $data['room_id']) : $rooms->first();
            if (!$room) throw ValidationException::withMessages(['room_id' => 'Kamar sudah tidak tersedia untuk seluruh rentang tanggal. Muat ulang kalender.']);

            $paid = ($data['payment_status'] === 'PAID');
            $booking = DailyBooking::create([
                'reference' => 'RK-' . strtoupper(Str::random(10)),
                'access_token' => Str::random(64),
                'room_category_id' => $category->id,
                'room_id' => $room->id,
                'guest_name' => $data['guest_name'],
                'guest_phone' => $data['guest_phone'],
                'check_in' => $from->toDateString(),
                'check_out' => $until->toDateString(),
                'nights' => $nights,
                'nightly_rate' => $data['nightly_rate'] ?? $category->daily_price,
                'total_amount' => $nights * (int) ($data['nightly_rate'] ?? $category->daily_price),
                'status' => $paid ? 'CONFIRMED' : 'PENDING',
                'hold_expires_at' => now()->addMinutes(20),
                'confirmed_at' => $paid ? now() : null,
                'confirmed_by' => $paid ? $userId : null,
                'checked_in_at' => !empty($data['check_in_now']) ? now() : null,
                'checked_in_by' => !empty($data['check_in_now']) ? $userId : null,
            ]);
            if ($paid) {
                $booking->payment()->create([
                    'amount' => $booking->total_amount,
                    'paid_at' => $data['paid_at'],
                    'method' => $data['method'],
                    'recorded_by' => $userId,
                ]);
            }
            return $booking;
        }, 3);
    }
}
