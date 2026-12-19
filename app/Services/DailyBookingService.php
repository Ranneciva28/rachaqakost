<?php

namespace App\Services;

use App\Models\DailyBooking;
use App\Models\DailyBookingAmendment;
use App\Models\User;
use App\Models\Room;
use App\Models\RoomCategory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DailyBookingService
{
    public function availableRooms(RoomCategory $category, string $from, string $until, ?int $exceptBookingId = null)
    {
        // Check-out is exclusive. Occupied monthly rooms and maintenance are excluded.
        $blocked = DailyBooking::query()->select('room_id')
            ->whereDate('check_in', '<', $until)->whereDate('check_out', '>', $from)
            ->when($exceptBookingId !== null, fn ($q) => $q->where('id', '!=', $exceptBookingId))
            ->where(fn ($q) => $q->where('status', 'CONFIRMED')
                ->orWhere(fn ($q) => $q->whereIn('status', ['PENDING', 'REPORTED'])->where('hold_expires_at', '>', now())));

        return Room::query()->where('room_category_id', $category->id)->where('status', 'KOSONG')
            ->whereDoesntHave('activeTenant')->whereNotIn('id', $blocked)
            ->orderBy('floor')->orderBy('number')->get();
    }


    // A monthly tenancy has no guaranteed end date: never offer a room with
    // an unexpired hold or a confirmed stay today OR in the future.
    public function monthlyAvailableRooms(RoomCategory $category)
    {
        $blocked = DailyBooking::query()->select('room_id')
            ->whereDate('check_out', '>', today()->toDateString())
            ->where(fn ($q) => $q->where('status', 'CONFIRMED')
                ->orWhere(fn ($q) => $q->whereIn('status', ['PENDING', 'REPORTED'])->where('hold_expires_at', '>', now())));

        return $category->rooms()->where('status', 'KOSONG')
            ->whereDoesntHave('activeTenant')->whereNotIn('id', $blocked)
            ->orderBy('floor')->orderBy('number')->get();
    }

    public function autoCheckIn(DailyBooking $booking, int $userId): void
    {
        if (!$booking->checked_in_at && !$booking->checked_out_at &&
            today()->gte($booking->check_in) && today()->lt($booking->check_out)) {
            $booking->update(['checked_in_at' => now(), 'checked_in_by' => $userId]);
        }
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
            ]);
            if ($paid) {
                $this->autoCheckIn($booking, $userId);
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

    public function editableRooms(DailyBooking $booking, string $from, string $until)
    {
        $datesUnchanged = $booking->check_in->toDateString() === $from && $booking->check_out->toDateString() === $until;
        $rooms = RoomCategory::where(fn ($q) => $q->where('daily_price', '>', 0)->orWhere('id', $booking->room_category_id))->orderBy('id')->get()->flatMap(
            fn ($category) => $this->availableRooms($category, $from, $until, $booking->id)
        );
        // Corrections to contact/payment history must remain possible even if
        // the original room is now occupied by a different monthly tenant.
        if ($datesUnchanged && !$rooms->contains('id', $booking->room_id)) {
            $rooms->push($booking->room);
        }
        return Room::with('category')->whereIn('id', $rooms->pluck('id'))->orderBy('number')->get();
    }

    public function updateBooking(DailyBooking $original, array $data, User $actor): DailyBooking
    {
        // Resolve the candidate category before opening the transaction so a
        // MariaDB repeatable-read snapshot cannot predate the category locks.
        $targetCategoryId = Room::findOrFail($data['room_id'])->room_category_id;
        return DB::transaction(function () use ($original, $data, $actor, $targetCategoryId) {
            // Same lock order as create/confirm; order both categories for a move.
            RoomCategory::whereIn('id', [$original->room_category_id, $targetCategoryId])
                ->orderBy('id')->lockForUpdate()->get();
            $booking = DailyBooking::with('payment')->whereKey($original->id)->lockForUpdate()->firstOrFail();
            if ((int)$booking->room_category_id !== (int)$original->room_category_id) {
                throw ValidationException::withMessages(['booking' => 'Reservasi baru saja dipindahkan. Muat ulang halaman.']);
            }
            abort_if(($booking->status === 'CONFIRMED' || $booking->payment) && !$actor->isOwner(), 403);
            $room = Room::with('category')->findOrFail($data['room_id']);
            if ((int)$room->room_category_id !== (int)$targetCategoryId) {
                throw ValidationException::withMessages(['room_id' => 'Kategori kamar baru saja berubah. Muat ulang halaman.']);
            }
            $from = CarbonImmutable::parse($data['check_in']);
            $until = CarbonImmutable::parse($data['check_out']);
            $nights = (int)$from->diffInDays($until);
            if ($nights < 1 || $nights > 30) {
                throw ValidationException::withMessages(['check_out' => 'Pilih 1–30 malam.']);
            }
            $scheduleChanged = (int)$booking->room_id !== (int)$room->id
                || $booking->check_in->toDateString() !== $data['check_in']
                || $booking->check_out->toDateString() !== $data['check_out'];

            if ($scheduleChanged) {
                // Don't rewrite physical stay history or resurrect a checked-out reservation.
                if ($booking->checked_in_at && ($from->gt($booking->checked_in_at->copy()->startOfDay()) ||
                    $until->lte($booking->checked_in_at->copy()->startOfDay()))) {
                    throw ValidationException::withMessages(['check_in' => 'Rentang tanggal harus mencakup tanggal check-in yang sudah tercatat.']);
                }
                if ($booking->checked_out_at && $until->gt(today()) && $until->gt($booking->check_out)) {
                    throw ValidationException::withMessages(['check_out' => 'Reservasi yang sudah check-out tidak dapat diperpanjang ke masa depan.']);
                }
                if ((int)$room->room_category_id !== (int)$booking->room_category_id && (float)$room->category->daily_price <= 0) {
                    throw ValidationException::withMessages(['room_id' => 'Kategori tujuan tidak menerima reservasi harian.']);
                }
                if (!$this->availableRooms($room->category, $data['check_in'], $data['check_out'], $booking->id)->contains('id', $room->id)) {
                    throw ValidationException::withMessages(['room_id' => 'Kamar tidak tersedia untuk seluruh rentang tanggal yang dipilih.']);
                }
            }
            $total = $nights * (int)$data['nightly_rate'];
            if ($booking->payment) {
                // A price/date correction is not permission to invent a cash receipt.
                if (!isset($data['paid_amount'], $data['paid_at'], $data['method']) || (int)$data['paid_amount'] !== $total) {
                    throw ValidationException::withMessages(['paid_amount' => 'Nominal dana yang benar-benar diterima harus sama dengan total reservasi. Sistem belum mendukung pembayaran sebagian.']);
                }
                if ((float)$booking->payment->amount !== (float)$total && empty($data['confirm_payment_adjustment'])) {
                    throw ValidationException::withMessages(['paid_amount' => 'Konfirmasi bahwa perubahan nominal dana sudah diverifikasi.']);
                }
            }
            $before = $this->snapshot($booking);
            $booking->update([
                'room_id' => $room->id, 'room_category_id' => $room->room_category_id,
                'guest_name' => $data['guest_name'], 'guest_phone' => $data['guest_phone'],
                'check_in' => $data['check_in'], 'check_out' => $data['check_out'],
                'nights' => $nights, 'nightly_rate' => $data['nightly_rate'], 'total_amount' => $total,
            ]);
            if ($booking->payment) {
                $booking->payment->update(['amount' => $total, 'paid_at' => $data['paid_at'], 'method' => $data['method']]);
                $this->autoCheckIn($booking, $actor->id);
            }
            $this->audit($booking, $actor, 'UPDATE', $before, $this->snapshot($booking->fresh('payment')));
            return $booking;
        }, 3);
    }

    public function deleteBooking(DailyBooking $original, User $actor): void
    {
        abort_unless($actor->isOwner(), 403);
        DB::transaction(function () use ($original, $actor) {
            RoomCategory::whereKey($original->room_category_id)->lockForUpdate()->firstOrFail();
            $booking = DailyBooking::with('payment')->whereKey($original->id)->lockForUpdate()->firstOrFail();
            if ((int)$booking->room_category_id !== (int)$original->room_category_id) {
                throw ValidationException::withMessages(['booking' => 'Reservasi baru saja dipindahkan. Muat ulang halaman.']);
            }
            $this->audit($booking, $actor, 'DELETE_BOOKING', $this->snapshot($booking), null);
            // The payment FK restricts deletion; remove both in one transaction.
            $booking->payment()->delete();
            $booking->delete();
        }, 3);
    }

    private function snapshot(DailyBooking $booking): array
    {
        // Access tokens are credentials; do not copy them to the audit trail.
        $data = $booking->attributesToArray();
        unset($data['access_token']);
        return ['booking' => $data, 'payment' => $booking->payment?->attributesToArray()];
    }

    private function audit(DailyBooking $booking, User $actor, string $action, array $before, ?array $after): void
    {
        DailyBookingAmendment::create([
            'daily_booking_id' => $booking->id, 'reference' => $booking->reference,
            'action' => $action, 'performed_by' => $actor->id, 'before' => $before, 'after' => $after,
        ]);
    }
}


