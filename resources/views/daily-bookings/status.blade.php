<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Status reservasi {{ $booking->reference }}</title>@include('partials.branding-head')<link rel="stylesheet" href="{{ asset('assets/daily-booking.css') }}?v=2"></head>
<body><main class="booking-shell narrow"><a class="back" href="{{ route('home') }}">← Homepage</a><section class="card">
    @if($errors->any())<div class="alert" role="alert">{{ $errors->first() }}</div>@endif
    <span class="eyebrow">{{ $booking->reference }}</span><h1>Reservasi {{ $booking->category->name }}</h1>
    <p>{{ $booking->check_in->format('d/m/Y') }} – {{ $booking->check_out->format('d/m/Y') }} · {{ $booking->nights }} malam</p>
    <div class="total">Total: Rp {{ number_format($booking->total_amount,0,',','.') }}</div>
    @if($booking->status==='CONFIRMED')
        <div class="notice">Pembayaran sudah diverifikasi admin. Reservasi terkonfirmasi.@if($booking->payment) Transaksi sudah tercatat di laporan keuangan.@endif</div>
    @elseif($booking->status==='CANCELLED')
        <div class="alert">Reservasi dibatalkan. Hubungi admin jika Anda sudah membayar.</div>
    @elseif($booking->hold_expires_at->isPast())
        <div class="alert">Waktu reservasi telah habis dan kamar kembali tersedia. Jangan membayar untuk kode ini; jika sudah membayar, <a href="{{ $paymentHelpUrl }}" target="_blank" rel="noopener noreferrer">hubungi admin</a>.</div>
    @else
        <div class="notice">Kamar ditahan sampai {{ $booking->hold_expires_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB. Tekan tombol untuk meminta instruksi pembayaran via WhatsApp. Pembayaran baru dianggap lunas setelah diverifikasi admin.</div>
        <form method="post" action="{{ route('daily-bookings.payment-inquiry',$booking->access_token) }}">@csrf<button class="primary">Lakukan Pembayaran →</button></form>
        <p class="fineprint">WhatsApp akan terbuka dengan pesan berisi kategori, tanggal menginap, total biaya, dan kode reservasi. Tekan kirim di WhatsApp.</p>
    @endif
    <p class="fineprint">Simpan tautan halaman ini untuk memantau status. Jangan membagikannya kepada orang lain.</p>
</section></main></body></html>

