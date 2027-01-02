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
        abort_if($first->lt(today()->startOfMonth()) || $first->gt(today()->addMonths(7)->startOfMonth()), 422);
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
        $booking = DailyBooking::with(['category', 'payment'])->where('access_token', $token)->firstOrFail();
        $number = $this->adminWhatsAppNumber();
        $paymentHelpUrl = 'https://wa.me/' . $number . '?text=' . rawurlencode('Halo Admin Rachaqa Kost, mohon instruksi pembayaran reservasi ' . $booking->reference . '.');
        return view('daily-bookings.status', compact('booking', 'paymentHelpUrl'));
    }

    public function paymentInquiry(string $token)
    {
        $booking = DB::transaction(function () use ($token) {
            $booking = DailyBooking::where('access_token', $token)->lockForUpdate()->firstOrFail();
            if (!in_array($booking->status, ['PENDING', 'REPORTED'], true) || $booking->hold_expires_at->isPast()) {
                throw ValidationException::withMessages(['booking' => 'Waktu reservasi sudah habis. Buat reservasi baru sebelum melakukan pembayaran.']);
            }
            return $booking;
        });
        $number = $this->adminWhatsAppNumber();
        $amount = 'Rp ' . number_format($booking->total_amount, 0, ',', '.');
        $message = "Halo Admin Rachaqa Kost, saya memesan kamar kategori {$booking->category->name} tanggal {$booking->check_in->format('d/m/Y')} - {$booking->check_out->format('d/m/Y')} dengan biaya {$amount}. Kemana saya harus lakukan pembayaran? Kode reservasi {$booking->reference}, atas nama {$booking->guest_name}.";
        return redirect()->away('https://wa.me/' . $number . '?text=' . rawurlencode($message));
    }

    public function adminIndex(Request $request, DailyBookingService $service)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['PENDING', 'REPORTED', 'CONFIRMED', 'EXPIRED', 'CANCELLED'])],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'category' => ['nullable', 'integer', 'exists:room_categories,id'],
            'booking_category' => ['nullable', 'integer', 'exists:room_categories,id'],
            'availability_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . today()->addMonths(6)->toDateString()],
        ]);
        $query = DailyBooking::with(['category.rooms', 'room', 'payment'])->latest();
        if (!empty($filters['date'])) $query->whereDate('check_in', '<=', $filters['date'])->whereDate('check_out', '>', $filters['date']);
        if (!empty($filters['category'])) $query->where('room_category_id', $filters['category']);
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'EXPIRED') $query->whereIn('status', ['PENDING', 'REPORTED'])->where('hold_expires_at', '<=', now());
            elseif (in_array($filters['status'], ['PENDING', 'REPORTED'], true)) $query->where('status', $filters['status'])->where('hold_expires_at', '>', now());
            else $query->where('status', $filters['status']);
        }
        $bookings = $query->paginate(25)->withQueryString();
        foreach ($bookings as $booking) {
            if ($booking->status === 'CONFIRMED' && !$booking->payment) {
                $booking->confirmationRooms = collect([$booking->room]);
                continue;
            }
            if (!in_array($booking->status, ['PENDING', 'REPORTED'], true)) continue;
            $booking->confirmationRooms = $service->availableRooms(
                $booking->category, $booking->check_in->toDateString(), $booking->check_out->toDateString(), $booking->id
            );
        }
        // Booking choices are independent of the history filters: a full category
        // may still contain reservations that need payment, editing or check-out.
        $historyCategories = RoomCategory::orderBy('name')->get();
        $availabilityDate = CarbonImmutable::parse($filters['availability_date'] ?? today()->toDateString());
        $dailyCategories = $historyCategories->filter(fn ($category) => (float) $category->daily_price > 0);
        $availableCounts = $dailyCategories->mapWithKeys(fn ($category) => [
            $category->id => $service->availableRooms(
                $category, $availabilityDate->toDateString(), $availabilityDate->addDay()->toDateString()
            )->count(),
        ]);
        $categories = $dailyCategories->filter(fn ($category) => $availableCounts[$category->id] > 0)->values();
        $selectedCategory = $categories->firstWhere('id', (int) ($filters['booking_category'] ?? $filters['category'] ?? 0)) ?? $categories->first();
        return view('daily-bookings.admin', compact('bookings', 'filters', 'categories', 'selectedCategory', 'historyCategories', 'dailyCategories', 'availableCounts', 'availabilityDate'));
    }

    public function adminAvailability(Request $request, RoomCategory $category, DailyBookingService $service)
    {
        return $this->availability($request, $category, $service);
    }

    public function adminAvailableRooms(Request $request, RoomCategory $category, DailyBookingService $service)
    {
        $data = $request->validate([
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . today()->addMonths(6)->toDateString()],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in', 'before_or_equal:' . today()->addMonths(7)->toDateString()],
        ]);
        abort_if(CarbonImmutable::parse($data['check_in'])->diffInDays(CarbonImmutable::parse($data['check_out'])) > 30, 422);
        return response()->json(['rooms' => $service->availableRooms($category, $data['check_in'], $data['check_out'])->map(
            fn ($room) => ['id' => $room->id, 'number' => $room->number, 'floor' => $room->floor]
        )->values()])->header('Cache-Control', 'no-store');
    }

    public function adminStore(Request $request, DailyBookingService $service)
    {
        $data = $request->validate([
            'room_category_id' => ['required', 'integer', 'exists:room_categories,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_phone' => ['required', 'string', 'regex:/^\+?[0-9 ]{9,20}$/'],
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . today()->addMonths(6)->toDateString()],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in', 'before_or_equal:' . today()->addMonths(7)->toDateString()],
            'nightly_rate' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'payment_status' => ['required', Rule::in(['PAID', 'UNPAID'])],
            'paid_at' => ['required_if:payment_status,PAID', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'method' => ['required_if:payment_status,PAID', 'nullable', Rule::in(['Transfer', 'Cash', 'QRIS'])],
            'check_in_now' => ['nullable', 'boolean'],
        ]);
        if (!empty($data['check_in_now']) && ($data['payment_status'] !== 'PAID' || $data['check_in'] !== today()->toDateString())) {
            throw ValidationException::withMessages(['check_in_now' => 'Check-in langsung hanya boleh untuk tamu yang sudah membayar dan mulai menginap hari ini.']);
        }
        $booking = $service->createByAdmin(RoomCategory::findOrFail($data['room_category_id']), $data, $request->user()->id);
        return redirect()->route('daily-bookings.admin', ['category' => $booking->room_category_id, 'date' => $booking->check_in->toDateString(), 'availability_date' => $booking->check_in->toDateString()])
            ->with('success', $booking->status === 'CONFIRMED' ? 'Walk-in dibuat; pembayaran tercatat sekali di laporan keuangan.' : 'Reservasi dibuat; slot ditahan 20 menit sampai pembayaran diverifikasi.');
    }

    public function adminEdit(Request $request, DailyBooking $booking, DailyBookingService $service)
    {
        $booking->load(['payment', 'room.category', 'category']);
        $this->authorizeAmendment($request, $booking);
        $source = $this->editSource($request->query('source'));
        $rooms = $service->editableRooms($booking, $booking->check_in->toDateString(), $booking->check_out->toDateString());
        $returnUrl = $this->amendmentReturnUrl($source);
        return view('daily-bookings.edit', compact('booking', 'rooms', 'source', 'returnUrl'));
    }

    public function adminEditRooms(Request $request, DailyBooking $booking, DailyBookingService $service)
    {
        $booking->load('payment');
        $this->authorizeAmendment($request, $booking);
        $data = $request->validate([
            'check_in' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . today()->addMonths(6)->toDateString()],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in', 'before_or_equal:' . today()->addMonths(7)->toDateString()],
        ]);
        abort_if(CarbonImmutable::parse($data['check_in'])->diffInDays(CarbonImmutable::parse($data['check_out'])) > 30, 422);
        return response()->json(['rooms' => $service->editableRooms($booking, $data['check_in'], $data['check_out'])->map(
            fn ($room) => ['id' => $room->id, 'number' => $room->number, 'floor' => $room->floor, 'category' => $room->category->name]
        )->values()])->header('Cache-Control', 'no-store');
    }

    public function adminUpdate(Request $request, DailyBooking $booking, DailyBookingService $service)
    {
        $booking->load('payment');
        $this->authorizeAmendment($request, $booking);
        $data = $request->validate([
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_phone' => ['required', 'string', 'regex:/^\+?[0-9 ]{9,20}$/'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'check_in' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . today()->addMonths(6)->toDateString()],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in', 'before_or_equal:' . today()->addMonths(7)->toDateString()],
            'nightly_rate' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'paid_amount' => ['nullable', 'integer', 'min:1', 'max:30000000000'],
            'paid_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'method' => ['nullable', Rule::in(['Transfer', 'Cash', 'QRIS'])],
            'confirm_payment_adjustment' => ['nullable', 'boolean'],
            'source' => ['nullable', Rule::in(['reservations', 'tenants', 'payments'])],
        ]);
        $service->updateBooking($booking, $data, $request->user());
        return redirect()->to($this->amendmentReturnUrl($this->editSource($data['source'] ?? null)))
            ->with('success', 'Reservasi diperbarui. Penghuni, ketersediaan kamar, dan pembukuan ikut tersinkron.');
    }

    public function adminDestroy(Request $request, DailyBooking $booking, DailyBookingService $service)
    {
        abort_unless($request->user()->isOwner(), 403);
        $data = $request->validate([
            'confirm_delete' => ['required', 'accepted'],
            'source' => ['nullable', Rule::in(['reservations', 'tenants', 'payments'])],
        ]);
        $service->deleteBooking($booking, $request->user());
        return redirect()->to($this->amendmentReturnUrl($this->editSource($data['source'] ?? null)))
            ->with('success', 'Reservasi dan pembayaran terkait dihapus dari seluruh menu dan pembukuan. Riwayat koreksi tersimpan.');
    }

    private function authorizeAmendment(Request $request, DailyBooking $booking): void
    {
        abort_if(($booking->status === 'CONFIRMED' || $booking->payment) && !$request->user()->isOwner(), 403);
    }

    private function editSource(mixed $source): string
    {
        return in_array($source, ['tenants', 'payments'], true) ? $source : 'reservations';
    }

    private function amendmentReturnUrl(string $source): string
    {
        return $source === 'reservations' ? route('daily-bookings.admin') : route('dashboard', ['tab' => $source]);
    }

    public function checkIn(DailyBooking $booking)
    {
        DB::transaction(function () use ($booking) {
            $booking = DailyBooking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'CONFIRMED' || !$booking->payment()->exists() || $booking->checked_in_at || $booking->checked_out_at ||
                today()->lt($booking->check_in) || today()->gte($booking->check_out)) {
                throw ValidationException::withMessages(['booking' => 'Check-in hanya untuk reservasi lunas pada tanggal menginap yang belum pernah check-in.']);
            }
            $booking->update(['checked_in_at' => now(), 'checked_in_by' => auth()->id()]);
        });
        return back()->with('success', 'Check-in tamu tercatat.');
    }

    public function checkOut(DailyBooking $booking)
    {
        DB::transaction(function () use ($booking) {
            $booking = DailyBooking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'CONFIRMED' || !$booking->payment()->exists() || today()->lt($booking->check_in) || $booking->checked_out_at) {
                throw ValidationException::withMessages(['booking' => 'Check-out hanya untuk tamu yang sudah check-in dan belum check-out.']);
            }
            $booking->update([
                'checked_in_at' => $booking->checked_in_at ?? $booking->check_in->copy()->startOfDay(),
                'checked_in_by' => $booking->checked_in_by ?? $booking->confirmed_by,
                'checked_out_at' => now(), 'checked_out_by' => auth()->id(),
            ]);
        });
        return back()->with('success', 'Check-out tercatat. Jadwal kamar tetap tertahan hingga tanggal keluar yang dipesan.');
    }

    public function confirm(Request $request, DailyBooking $booking, DailyBookingService $service)
    {
        $data = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'paid_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'method' => ['required', Rule::in(['Transfer', 'Cash', 'QRIS'])],
            'nightly_rate' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
        ]);
        DB::transaction(function () use ($booking, $data, $service) {
            RoomCategory::whereKey($booking->room_category_id)->lockForUpdate()->firstOrFail();
            $booking = DailyBooking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $legacyConfirmed = $booking->status === 'CONFIRMED' && !$booking->payment()->exists();
            if (!$legacyConfirmed && !in_array($booking->status, ['PENDING', 'REPORTED'], true)) {
                throw ValidationException::withMessages(['booking' => 'Reservasi sudah dibatalkan atau telah diproses.']);
            }
            // A legacy confirmed booking already owns its historical slot. Record
            // the missing payment without moving rooms, changing dates, or repricing it.
            if ($legacyConfirmed) {
                if ((int) $data['room_id'] !== (int) $booking->room_id) {
                    throw ValidationException::withMessages(['room_id' => 'Pembayaran reservasi lama harus memakai kamar yang sudah dikonfirmasi.']);
                }
                $service->autoCheckIn($booking, auth()->id());
                $booking->payment()->create(['amount' => $booking->total_amount, 'paid_at' => $data['paid_at'], 'method' => $data['method'], 'recorded_by' => auth()->id()]);
                return;
            }
            // Ignore only this booking's own hold; always revalidate the entire range.
            $targetRoom = $service->availableRooms(
                $booking->category, $booking->check_in->toDateString(), $booking->check_out->toDateString(), $booking->id
            )->firstWhere('id', (int) $data['room_id']);
            if (!$targetRoom) {
                throw ValidationException::withMessages(['room_id' => 'Kamar pilihan sudah tidak tersedia pada tanggal reservasi.']);
            }
            $nightlyRate = (int) ($data['nightly_rate'] ?? $booking->nightly_rate);
            $booking->update(['room_id' => $targetRoom->id, 'nightly_rate' => $nightlyRate, 'total_amount' => $booking->nights * $nightlyRate,
                'status' => 'CONFIRMED', 'confirmed_at' => now(), 'confirmed_by' => auth()->id()]);
            $service->autoCheckIn($booking, auth()->id());
            $booking->payment()->create(['amount' => $booking->total_amount, 'paid_at' => $data['paid_at'], 'method' => $data['method'], 'recorded_by' => auth()->id()]);
        });
        return back()->with('success', 'Reservasi dan pembayaran terkonfirmasi; pendapatan harian langsung masuk laporan keuangan.');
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


