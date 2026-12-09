<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\DailyBooking;
use App\Models\RoomCategory;
use App\Services\DailyBookingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DailyBookingController extends Controller
{
    public function show(RoomCategory $category)
    {
        abort_if((float) $category->daily_price <= 0, 404);
        return view('daily-bookings.create', compact('category'));
    }

    public function availability(Request $request, RoomCategory $category, DailyBookingService $service)
    {
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        $first = CarbonImmutable::createFromFormat('!Y-m', $data['month']);
        abort_if($first->lt(today()->startOfMonth()) || $first->gt(today()->addMonths(6)->startOfMonth()), 422);
        $days = [];
        for ($day = $first; $day->month === $first->month; $day = $day->addDay()) {
            $days[$day->toDateString()] = $day->lt(today()) ? 0 : $service->availableRooms($category, $day->toDateString(), $day->addDay()->toDateString())->count();
        }
        return response()->json(['days' => $days]);
    }

    public function store(Request $request, RoomCategory $category, DailyBookingService $service)
    {
        $data = $request->validate([
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_phone' => ['required', 'string', 'regex:/^\+?[0-9 ]{9,20}$/'],
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . today()->addMonths(6)->toDateString()],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in', 'before_or_equal:' . today()->addMonths(7)->toDateString()],
        ]);
        $booking = $service->hold($category, $data);
        return redirect()->route('daily-bookings.status', $booking->access_token);
    }

    public function status(string $token)
    {
        $booking = DailyBooking::with('category')->where('access_token', $token)->firstOrFail();
        $number = $this->adminWhatsAppNumber();
        $paymentHelpUrl = 'https://wa.me/' . $number . '?text=' . rawurlencode('Halo Admin Rachaqa Kost, mohon instruksi pembayaran reservasi ' . $booking->reference . '.');
        return view('daily-bookings.status', compact('booking', 'paymentHelpUrl'));
    }

    public function reportPayment(string $token)
    {
        $booking = DB::transaction(function () use ($token) {
            $booking = DailyBooking::where('access_token', $token)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'PENDING' || $booking->hold_expires_at->isPast()) {
                throw ValidationException::withMessages(['booking' => 'Waktu pembayaran 20 menit sudah habis. Buat reservasi baru sebelum membayar.']);
            }
            $booking->update(['status' => 'REPORTED', 'hold_expires_at' => now()->addHours(2)]);
            return $booking;
        });
        $number = $this->adminWhatsAppNumber();
        $message = "Halo Admin Rachaqa Kost, saya sudah membayar reservasi {$booking->reference} atas nama {$booking->guest_name}. Kategori {$booking->category->name}, check-in {$booking->check_in->format('d/m/Y')} sampai {$booking->check_out->format('d/m/Y')}. Mohon verifikasi pembayaran saya.";
        return redirect()->away('https://wa.me/' . $number . '?text=' . rawurlencode($message));
    }

    public function adminIndex(Request $request)
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(['PENDING', 'REPORTED', 'CONFIRMED', 'EXPIRED', 'CANCELLED'])], 'date' => ['nullable', 'date_format:Y-m-d']]);
        $query = DailyBooking::with(['category.rooms', 'room'])->latest();
        if (!empty($filters['date'])) $query->whereDate('check_in', '<=', $filters['date'])->whereDate('check_out', '>', $filters['date']);
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'EXPIRED') $query->whereIn('status', ['PENDING', 'REPORTED'])->where('hold_expires_at', '<=', now());
            elseif (in_array($filters['status'], ['PENDING', 'REPORTED'], true)) $query->where('status', $filters['status'])->where('hold_expires_at', '>', now());
            else $query->where('status', $filters['status']);
        }
        $bookings = $query->paginate(25)->withQueryString();
        return view('daily-bookings.admin', compact('bookings', 'filters'));
    }

    public function confirm(Request $request, DailyBooking $booking, DailyBookingService $service)
    {
        $data = $request->validate(['room_id' => ['required', 'integer', 'exists:rooms,id']]);
        DB::transaction(function () use ($booking, $data, $service) {
            RoomCategory::whereKey($booking->room_category_id)->lockForUpdate()->firstOrFail();
            $booking = DailyBooking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (!in_array($booking->status, ['PENDING', 'REPORTED'], true) || $booking->hold_expires_at->isPast()) {
                throw ValidationException::withMessages(['booking' => 'Reservasi sudah kedaluwarsa atau telah diproses.']);
            }
            $targetRoom = $booking->category->rooms()->whereKey($data['room_id'])->first();
            if (!$targetRoom || $targetRoom->status !== 'KOSONG' || $targetRoom->activeTenant()->exists()) throw ValidationException::withMessages(['room_id' => 'Kamar pilihan tidak tersedia.']);
            if ($targetRoom->id !== $booking->room_id && !$service->availableRooms($booking->category, $booking->check_in->toDateString(), $booking->check_out->toDateString())->contains('id', $targetRoom->id)) {
                throw ValidationException::withMessages(['room_id' => 'Kamar pilihan sudah terisi pada tanggal reservasi.']);
            }
            $booking->update(['room_id' => $targetRoom->id, 'status' => 'CONFIRMED', 'confirmed_at' => now(), 'confirmed_by' => auth()->id()]);
        });
        return back()->with('success', 'Pembayaran terverifikasi; reservasi dikonfirmasi. Catat transaksi keuangan sesuai prosedur setelahnya.');
    }

    public function cancel(DailyBooking $booking)
    {
        DB::transaction(function () use ($booking) {
            $booking = DailyBooking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status === 'CANCELLED') return;
            if ($booking->status === 'CONFIRMED') throw ValidationException::withMessages(['booking' => 'Reservasi terkonfirmasi tidak dapat dibatalkan lewat tombol ini. Selesaikan refund atau penyesuaian pembayaran lebih dulu.']);
            $booking->update(['status' => 'CANCELLED', 'cancelled_at' => now()]);
        });
        return back()->with('success', 'Reservasi dibatalkan dan slot kembali tersedia.');
    }

    private function adminWhatsAppNumber(): string
    {
        $number = preg_replace('/\D+/', '', AppSetting::where('key', 'site_admin_whatsapp')->value('value') ?: WebsiteController::defaults()['site_admin_whatsapp']);
        return str_starts_with($number, '0') ? '62' . substr($number, 1) : $number;
    }
}
