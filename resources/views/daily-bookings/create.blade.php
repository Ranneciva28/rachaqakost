<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reservasi harian {{ $category->name }} — Rachaqa Kost</title>@include('partials.branding-head')<link rel="stylesheet" href="{{ asset('assets/daily-booking.css') }}?v=2"><link rel="stylesheet" href="{{ asset('assets/daily-booking-calendar.css') }}?v=2"></head>
<body><main class="booking-shell">
<a class="back" href="{{ route('home') }}#pilihan-kamar">← Kembali ke homepage</a>
<header><span class="eyebrow">RESERVASI HARIAN</span><h1>{{ $category->name }}</h1><p>Rp {{ number_format($category->daily_price,0,',','.') }} / malam · Pilih tanggal masuk lalu tanggal keluar pada kalender.</p></header>
@if($errors->any())<div class="alert" role="alert">{{ $errors->first() }}</div>@endif
<div class="booking-grid">
    <section class="card calendar-card">
        <div class="calendar-heading"><div><h2>Kalender ketersediaan</h2><p>Klik tanggal masuk, lalu tanggal keluar. Di HP, cukup ketuk dua tanggal; di desktop bisa juga tarik rentangnya.</p></div></div>
        <div class="calendar-toolbar"><button type="button" id="calendar-prev" aria-label="Bulan sebelumnya">‹</button><strong id="calendar-title" aria-live="polite"></strong><button type="button" id="calendar-next" aria-label="Bulan berikutnya">›</button></div>
        <div id="booking-calendar" class="calendar" role="group" aria-label="Pilih tanggal menginap" data-url="{{ route('daily-bookings.availability',$category) }}" data-first-month="{{ today()->format('Y-m') }}" data-last-month="{{ today()->addMonths(7)->format('Y-m') }}" data-today="{{ today()->toDateString() }}" data-max-check-in="{{ today()->addMonths(6)->toDateString() }}">Memuat kalender…</div>
        <div id="calendar-error" class="calendar-error" role="alert" hidden></div>
        <p class="fineprint">Tanggal keluar tidak dikenai biaya malam tambahan. Ketersediaan final dicek ulang saat reservasi dikirim.</p>
    </section>
    <section class="card stay-card"><h2>Detail menginap</h2>
        <div class="stay-dates"><div><small>CHECK-IN</small><strong id="stay-check-in">Pilih tanggal</strong></div><div><small>CHECK-OUT</small><strong id="stay-check-out">Pilih tanggal</strong></div></div>
        <div id="booking-total" class="total" aria-live="polite">Pilih tanggal di kalender untuk menghitung total.</div>
        <form method="post" action="{{ route('daily-bookings.store',$category) }}" id="booking-form">
            @csrf
            <input id="check-in" name="check_in" type="hidden" value="{{ old('check_in') }}">
            <input id="check-out" name="check_out" type="hidden" value="{{ old('check_out') }}">
            <label>Nama lengkap<input name="guest_name" value="{{ old('guest_name') }}" maxlength="120" autocomplete="name" required></label>
            <label>Nomor WhatsApp<input name="guest_phone" value="{{ old('guest_phone') }}" maxlength="20" inputmode="tel" autocomplete="tel" required></label>
            <p class="fineprint">Nomor kamar dipilih sistem dan ditetapkan admin. Kamar ditahan sementara untuk proses pembayaran manual.</p>
            <button class="primary" id="booking-submit" disabled>Lanjutkan reservasi →</button>
        </form>
    </section>
</div></main>
<script>window.dailyRate = {{ (float)$category->daily_price }};</script><script src="{{ asset('assets/daily-booking.js') }}?v=5" defer></script>
</body></html>

