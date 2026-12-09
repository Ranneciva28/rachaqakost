<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reservasi Harian — Rachaqa Kost</title>@include('partials.branding-head')<link rel="stylesheet" href="{{ asset('assets/daily-booking.css') }}?v=2"></head>
<body><main class="booking-shell admin">
<a class="back" href="{{ route('dashboard') }}">← Panel admin</a>
<header><span class="eyebrow">ADMIN PANEL</span><h1>Reservasi harian</h1><p>Konfirmasi hanya setelah mutasi rekening/bukti pembayaran diperiksa. Satu klik mencatat pendapatan harian ke laporan keuangan; jangan input ulang pada menu Pembayaran Penghuni.</p></header>
@if(session('success'))<div class="notice">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
<form class="filters card" method="get">
    <label>Tanggal menginap<input type="date" name="date" value="{{ $filters['date']??'' }}"></label>
    <label>Status<select name="status"><option value="">Semua</option>@foreach(['PENDING'=>'Menunggu bayar','REPORTED'=>'Proses pembayaran','CONFIRMED'=>'Terkonfirmasi','EXPIRED'=>'Kedaluwarsa','CANCELLED'=>'Dibatalkan'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['status']??'')===$key)>{{ $label }}</option>@endforeach</select></label>
    <button class="primary">Filter</button><a href="{{ route('daily-bookings.admin') }}">Reset</a>
</form>
<div class="bookings">@forelse($bookings as $booking)
    <article class="card">
        <div class="booking-row"><h2>{{ $booking->reference }}</h2><strong>{{ $booking->status==='CONFIRMED'?'Terkonfirmasi':($booking->status==='CANCELLED'?'Dibatalkan':($booking->hold_expires_at->isPast()?'Kedaluwarsa':($booking->status==='REPORTED'?'Proses pembayaran':'Menunggu bayar'))) }}</strong></div>
        <p>{{ $booking->guest_name }} · {{ $booking->guest_phone }}</p>
        <p>{{ $booking->category->name }} · kamar internal #{{ $booking->room->number }} · {{ $booking->check_in->format('d/m/Y') }}–{{ $booking->check_out->format('d/m/Y') }} ({{ $booking->nights }} malam)</p>
        <div class="total">Rp {{ number_format($booking->total_amount,0,',','.') }}</div>
        @if($booking->payment)<small>Sudah tercatat di keuangan · {{ $booking->payment->paid_at->format('d/m/Y') }} · {{ $booking->payment->method }}</small>
        @else<small>Batas pemesanan: {{ $booking->hold_expires_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</small>@endif
        <div class="admin-actions">
            @if((in_array($booking->status,['PENDING','REPORTED'],true)&&$booking->hold_expires_at->isFuture())||($booking->status==='CONFIRMED'&&!$booking->payment))
                <form method="post" action="{{ route('daily-bookings.confirm',$booking) }}" onsubmit="return confirm('Sudah verifikasi dana masuk? Konfirmasi akan langsung mencatat pendapatan ke laporan keuangan.')">
                    @csrf @method('PATCH')
                    <label>Kamar final<select name="room_id" required>@foreach($booking->category->rooms as $room)<option value="{{ $room->id }}" @selected($room->id===$booking->room_id)>#{{ $room->number }} · lantai {{ $room->floor }}</option>@endforeach</select></label>
                    <label>Tanggal dana diterima<input type="date" name="paid_at" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required></label>
                    <label>Metode pembayaran<select name="method" required><option value="Transfer">Transfer</option><option value="Cash">Cash</option><option value="QRIS">QRIS</option></select></label>
                    <button class="primary">{{ $booking->status==='CONFIRMED'?'Rekonsiliasi pembayaran lama':'Verifikasi bayar & catat pendapatan' }}</button>
                </form>
            @endif
            @if(!in_array($booking->status,['CANCELLED','CONFIRMED'],true))
                <form method="post" action="{{ route('daily-bookings.cancel',$booking) }}" onsubmit="return confirm('Batalkan reservasi dan lepaskan slot?')">@csrf @method('PATCH')<button class="secondary">Batalkan</button></form>
            @endif
        </div>
    </article>
@empty<div class="card">Belum ada reservasi untuk filter ini.</div>@endforelse</div>
{{ $bookings->links() }}
</main></body></html>
