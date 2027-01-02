<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title>Reservasi Harian — Rachaqa Kost</title>@include('partials.branding-head')<link rel="stylesheet" href="{{ asset('assets/daily-booking.css') }}?v=2"><link rel="stylesheet" href="{{ asset('assets/daily-booking-calendar.css') }}?v=2"><link rel="stylesheet" href="{{ asset('assets/admin-daily-booking.css') }}?v=2"><link rel="stylesheet" href="{{ asset('assets/mobile-admin-navigation.css') }}?v=20261223-menu"></head>
<body class="mobile-booking-admin">@include('partials.mobile-admin-navigation', ['activeTab'=>'daily-bookings', 'mobileTitle'=>'Reservasi harian'])<main class="booking-shell admin">
<a class="back" href="{{ route('dashboard') }}">← Panel admin</a>
<header><span class="eyebrow">ADMIN PANEL</span><h1>Reservasi harian</h1><p>Kelola kalender, walk-in, check-in/out dan pembayaran dari satu halaman. Pendapatan dicatat hanya ketika dana benar-benar diterima; jangan input ulang pada Pembayaran Penghuni.</p></header>
@if(session('success'))<div class="notice">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
<form class="filters card" method="get" action="{{ route('daily-bookings.admin') }}" aria-label="Kategori kalender">
    @foreach(['category','date','status'] as $key)
        @if(!empty($filters[$key]))<input type="hidden" name="{{ $key }}" value="{{ $filters[$key] }}">@endif
    @endforeach
    <label>Cek kamar kosong untuk malam tanggal<input type="date" name="availability_date" value="{{ $availabilityDate->toDateString() }}" min="{{ today()->toDateString() }}" max="{{ today()->addMonths(6)->toDateString() }}" required></label>
    @if($selectedCategory)
        <label>Kategori kamar tersedia<select name="booking_category" onchange="this.form.requestSubmit()">@foreach($categories as $category)<option value="{{ $category->id }}" @selected($selectedCategory->id===$category->id)>{{ $category->name }} · {{ $availableCounts[$category->id] }} kamar · Rp {{ number_format($category->daily_price,0,',','.') }}/malam</option>@endforeach</select></label>
    @endif
    <button class="secondary">Cek ketersediaan</button>
</form>
@if($selectedCategory)
@php($restoreBooking = !old('room_category_id') || (int) old('room_category_id') === $selectedCategory->id)
<div class="booking-grid admin-booking-grid">
    <section class="card calendar-card">
        <h2>Kalender {{ $selectedCategory->name }}</h2><p>Ketuk tanggal masuk dan tanggal keluar; hari yang penuh tidak dapat dipesan. Kamar ditetapkan di formulir sebelahnya.</p>
        <div class="calendar-toolbar"><button type="button" id="calendar-prev" aria-label="Bulan sebelumnya">‹</button><strong id="calendar-title" aria-live="polite"></strong><button type="button" id="calendar-next" aria-label="Bulan berikutnya">›</button></div>
        <div id="booking-calendar" class="calendar" role="group" aria-label="Kalender kamar {{ $selectedCategory->name }}" data-url="{{ route('daily-bookings.admin-availability',$selectedCategory) }}" data-first-month="{{ today()->format('Y-m') }}" data-initial-month="{{ $availabilityDate->format('Y-m') }}" data-last-month="{{ today()->addMonths(7)->format('Y-m') }}" data-today="{{ today()->toDateString() }}" data-max-check-in="{{ today()->addMonths(6)->toDateString() }}">Memuat kalender…</div>
        <div id="calendar-error" class="calendar-error" role="alert" hidden></div>
        <p class="fineprint">Tanggal keluar tidak dihitung sebagai malam menginap. Ketersediaan final dicek lagi saat disimpan.</p>
    </section>
    <section class="card stay-card"><h2>Booking tamu / walk-in</h2>
        <div class="stay-dates"><div><small>MASUK</small><strong id="stay-check-in">Pilih tanggal</strong></div><div><small>KELUAR</small><strong id="stay-check-out">Pilih tanggal</strong></div></div>
        <div id="booking-total" class="total" aria-live="polite">Pilih tanggal di kalender untuk menghitung total.</div>
        <form method="post" action="{{ route('daily-bookings.admin-store') }}" id="booking-form">@csrf
            <input type="hidden" name="room_category_id" value="{{ $selectedCategory->id }}">
            <input id="check-in" name="check_in" type="hidden" value="{{ $restoreBooking ? old('check_in') : '' }}">
            <input id="check-out" name="check_out" type="hidden" value="{{ $restoreBooking ? old('check_out') : '' }}">
            <label>Nama tamu<input name="guest_name" value="{{ old('guest_name') }}" maxlength="120" required></label>
            <label>WhatsApp tamu<input name="guest_phone" value="{{ old('guest_phone') }}" maxlength="20" inputmode="tel" required></label>
            <label>Kamar internal<select id="admin-room" name="room_id" data-url="{{ route('daily-bookings.admin-rooms',$selectedCategory) }}" data-old="{{ $restoreBooking ? old('room_id') : '' }}" disabled><option value="">Pilih tanggal menginap terlebih dahulu</option></select></label>
            <p class="fineprint" id="admin-room-note" aria-live="polite">Hanya kamar yang tersedia untuk seluruh rentang tanggal akan ditampilkan.</p>
            <label>Tarif per malam (Rp)<input id="admin-nightly-rate" name="nightly_rate" type="number" min="1" max="1000000000" step="1" value="{{ $restoreBooking ? old('nightly_rate', (int)$selectedCategory->daily_price) : (int)$selectedCategory->daily_price }}" required></label>
            <p class="fineprint">Boleh diubah untuk tamu ini saja. Tarif kategori di website tidak berubah; total dihitung otomatis dari jumlah malam.</p>
            <label>Status pembayaran<select id="admin-payment-status" name="payment_status"><option value="UNPAID" @selected(old('payment_status')==='UNPAID')>Belum dibayar · tahan 20 menit</option><option value="PAID" @selected(old('payment_status','PAID')==='PAID')>Sudah diterima · catat keuangan</option></select></label>
            <div id="admin-payment-fields"><label>Tanggal dana diterima<input name="paid_at" type="date" value="{{ old('paid_at',today()->toDateString()) }}" max="{{ today()->toDateString() }}"></label><label>Metode pembayaran<select name="method"><option value="Transfer" @selected(old('method')==='Transfer')>Transfer</option><option value="Cash" @selected(old('method')==='Cash')>Cash</option><option value="QRIS" @selected(old('method')==='QRIS')>QRIS</option></select></label></div>
            <p class="fineprint">Reservasi lunas otomatis aktif saat tanggal menginap dimulai.</p>
            <button class="primary" id="booking-submit" disabled>Simpan reservasi harian</button>
        </form>
    </section>
</div>
@elseif($dailyCategories->isEmpty())
<div class="card">Belum ada kategori kamar dengan tarif harian. Atur kategori dan tarif harian terlebih dahulu.</div>
@else
<div class="card" role="status"><h2>Tidak ada kamar tersedia</h2><p>Semua kategori harian penuh atau tidak memiliki kamar siap dipesan untuk malam {{ $availabilityDate->format('d/m/Y') }}. Cek tanggal lain untuk membuat reservasi baru.</p></div>
@endif
<h2 class="list-heading">Daftar reservasi &amp; check-in/out</h2>
<form class="filters card" method="get" aria-label="Filter daftar reservasi">
    <input type="hidden" name="availability_date" value="{{ $availabilityDate->toDateString() }}">
    @if($selectedCategory)<input type="hidden" name="booking_category" value="{{ $selectedCategory->id }}">@endif
    <label>Kategori riwayat<select name="category"><option value="">Semua kategori</option>@foreach($historyCategories as $category)<option value="{{ $category->id }}" @selected((int)($filters['category']??0)===$category->id)>{{ $category->name }}</option>@endforeach</select></label>
    <label>Tanggal menginap<input type="date" name="date" value="{{ $filters['date']??'' }}"></label>
    <label>Status<select name="status"><option value="">Semua</option>@foreach(['PENDING'=>'Menunggu bayar','REPORTED'=>'Proses pembayaran','CONFIRMED'=>'Terkonfirmasi','EXPIRED'=>'Kedaluwarsa','CANCELLED'=>'Dibatalkan'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['status']??'')===$key)>{{ $label }}</option>@endforeach</select></label>
    <button class="primary">Filter</button><a href="{{ route('daily-bookings.admin', array_filter(['booking_category'=>$selectedCategory?->id, 'availability_date'=>$availabilityDate->toDateString()])) }}">Reset</a>
</form>
<div class="bookings">@forelse($bookings as $booking)
    <article class="card">
        <div class="booking-row"><h2>{{ $booking->reference }}</h2><strong>{{ $booking->status==='CONFIRMED'?'Terkonfirmasi':($booking->status==='CANCELLED'?'Dibatalkan':($booking->hold_expires_at->isPast()?'Kedaluwarsa':($booking->status==='REPORTED'?'Proses pembayaran':'Menunggu bayar'))) }}</strong></div>
        <p>{{ $booking->guest_name }} · {{ $booking->guest_phone }}</p>
        <p>{{ $booking->category->name }} · kamar internal #{{ $booking->room->number }} · {{ $booking->check_in->format('d/m/Y') }}–{{ $booking->check_out->format('d/m/Y') }} ({{ $booking->nights }} malam)</p>
        <div class="total">Rp {{ number_format($booking->total_amount,0,',','.') }} <small>({{ $booking->nights }} malam × Rp {{ number_format($booking->nightly_rate,0,',','.') }})</small></div>
        @if($booking->payment)<small>Sudah tercatat di keuangan · {{ $booking->payment->paid_at->format('d/m/Y') }} · {{ $booking->payment->method }}</small>
        @else<small>Batas pemesanan: {{ $booking->hold_expires_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</small>@endif
        <p class="stay-state">{{ $booking->operationalStayState() }} @if($booking->checked_out_at) · {{ $booking->checked_out_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB @endif</p>
        <div class="admin-actions">
            @include('daily-bookings.actions', ['booking'=>$booking, 'source'=>'reservations', 'inDashboard'=>false])
            @if($booking->status==='CONFIRMED' && $booking->payment && today()->gte($booking->check_in) && !$booking->checked_out_at)
                <form method="post" action="{{ route('daily-bookings.check-out',$booking) }}" onsubmit="return confirm('Catat check-out? Jadwal kamar tetap tertahan sampai tanggal keluar yang dipesan.')">@csrf @method('PATCH')<button class="secondary">Check-out tamu</button></form>
            @endif
            @if(in_array($booking->status,['PENDING','REPORTED'],true)||($booking->status==='CONFIRMED'&&!$booking->payment))
                <details class="payment-update"><summary>{{ $booking->status==='CONFIRMED'?'Catat pembayaran lama':'Catat pembayaran' }}</summary>
                <form method="post" action="{{ route('daily-bookings.confirm',$booking) }}" onsubmit="return confirm('Sudah verifikasi dana masuk? Konfirmasi akan langsung mencatat pendapatan ke laporan keuangan.')">
                    @csrf @method('PATCH')
                    @if($booking->hold_expires_at->isPast() && $booking->status!=='CONFIRMED')<p class="fineprint payment-warning">Batas tahan sudah lewat. Sebelum mencatat pembayaran, sistem akan mengecek ulang apakah kamar masih tersedia. Jika sudah terisi, jangan terima pembayaran untuk kamar ini.</p>@endif
                    <label>Kamar final<select name="room_id" required>@foreach($booking->confirmationRooms as $room)<option value="{{ $room->id }}" @selected($room->id===$booking->room_id)>#{{ $room->number }} · lantai {{ $room->floor }}</option>@endforeach</select></label>
                    @if($booking->status!=='CONFIRMED')<label>Tarif final per malam (Rp)<input name="nightly_rate" type="number" min="1" max="1000000000" step="1" value="{{ (int)$booking->nightly_rate }}" required></label>@endif
                    <label>Tanggal dana diterima<input type="date" name="paid_at" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required></label>
                    <label>Metode pembayaran<select name="method" required><option value="Transfer">Transfer</option><option value="Cash">Cash</option><option value="QRIS">QRIS</option></select></label>
                    @if($booking->confirmationRooms->isEmpty())<p class="fineprint payment-warning">Tidak ada kamar tersedia untuk tanggal ini. Jangan konfirmasi pembayaran.</p>@endif
                    <button class="primary" @disabled($booking->confirmationRooms->isEmpty())>Verifikasi bayar &amp; catat pendapatan</button>
                </form></details>
            @endif
            @if(!in_array($booking->status,['CANCELLED','CONFIRMED'],true))
                <form method="post" action="{{ route('daily-bookings.cancel',$booking) }}" onsubmit="return confirm('Batalkan reservasi dan lepaskan slot?')">@csrf @method('PATCH')<button class="secondary">Batalkan</button></form>
            @endif
        </div>
    </article>
@empty<div class="card">Belum ada reservasi untuk filter ini.</div>@endforelse</div>
{{ $bookings->links() }}
</main>
@if($selectedCategory)<script>window.dailyRate = {{ (float)$selectedCategory->daily_price }};</script><script src="{{ asset('assets/daily-booking.js') }}?v=6" defer></script><script src="{{ asset('assets/admin-daily-booking.js') }}?v=1" defer></script>@endif
</body></html>


