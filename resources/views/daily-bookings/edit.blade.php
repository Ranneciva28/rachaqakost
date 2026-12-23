<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title>Edit Reservasi Harian — Rachaqa Kost</title>@include('partials.branding-head')<link rel="stylesheet" href="{{ asset('assets/daily-booking.css') }}?v=2">
<style>
.amend-shell{max-width:740px}.amend-shell .card{margin-bottom:20px}.amend-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}.amend-shell label{display:block}.amend-shell input:not([type=checkbox]),.amend-shell select{width:100%;box-sizing:border-box}.amend-shell .confirm-line{display:flex;gap:10px;align-items:flex-start;margin:14px 0}.confirm-line input{width:auto;flex:none;margin-top:4px}.amend-shell .danger-card{border:1px solid #d9a4a4;scroll-margin-top:20px}.amend-shell .delete-button{background:#a62626;color:#fff;border:0;padding:12px 16px;border-radius:8px;font:inherit;font-weight:600;cursor:pointer}.amend-shell .fineprint{margin:8px 0}.amend-shell .primary{margin-top:10px}
</style><link rel="stylesheet" href="{{ asset('assets/mobile-admin-navigation.css') }}?v=20261223-menu"></head><body class="mobile-booking-admin">@include('partials.mobile-admin-navigation', ['activeTab'=>'daily-bookings', 'mobileTitle'=>'Edit reservasi'])
<main class="booking-shell amend-shell">
<a class="back" href="{{ $returnUrl }}">← Kembali</a>
<header><h1>Edit reservasi harian</h1><p>{{ $booking->reference }} · {{ $booking->operationalStayState() }}</p></header>
@if($errors->any())<div class="alert" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="card">
<form method="post" action="{{ route('daily-bookings.admin-update',$booking) }}" id="edit-booking">
@csrf @method('PATCH')
<input type="hidden" name="source" value="{{ $source }}">
<label>Nama tamu<input name="guest_name" required maxlength="120" value="{{ old('guest_name',$booking->guest_name) }}"></label>
<label>WhatsApp tamu<input name="guest_phone" required maxlength="20" inputmode="tel" value="{{ old('guest_phone',$booking->guest_phone) }}"></label>
<div class="amend-grid">
<label>Check-in<input id="edit-in" type="date" name="check_in" required value="{{ old('check_in',$booking->check_in->toDateString()) }}"></label>
<label>Check-out<input id="edit-out" type="date" name="check_out" required value="{{ old('check_out',$booking->check_out->toDateString()) }}"></label>
</div>
<label>Kamar internal<select name="room_id" id="edit-room" required data-url="{{ route('daily-bookings.admin-edit-rooms',$booking) }}" data-old="{{ old('room_id',$booking->room_id) }}">@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((int)old('room_id',$booking->room_id)===$room->id)>#{{ $room->number }} · {{ $room->category->name }} · Lantai {{ $room->floor }}</option>@endforeach</select></label>
<p class="fineprint" id="edit-room-note" role="status">Ketersediaan dicek kembali saat menyimpan.</p>
<label>Tarif per malam (Rp)<input id="edit-rate" name="nightly_rate" type="number" min="1" max="1000000000" step="1" required value="{{ old('nightly_rate',(int)$booking->nightly_rate) }}"></label>
<p class="fineprint">Tarif hanya berlaku untuk reservasi ini.</p>
<div class="total" id="edit-total" aria-live="polite">Rp {{ number_format($booking->total_amount,0,',','.') }}</div>
@if($booking->payment)
<h2>Pembayaran tercatat</h2>
<p class="fineprint">Perubahan memperbarui transaksi yang sama, bukan membuat transaksi baru. Nominal dana yang diterima harus sesuai total reservasi.</p>
<label>Nominal dana yang diterima (Rp)<input name="paid_amount" type="number" min="1" max="30000000000" step="1" required value="{{ old('paid_amount',(int)$booking->payment->amount) }}"></label>
<div class="amend-grid">
<label>Tanggal pembayaran<input type="date" name="paid_at" max="{{ today()->toDateString() }}" required value="{{ old('paid_at',$booking->payment->paid_at->toDateString()) }}"></label>
<label>Metode pembayaran<select name="method" required>@foreach(['Transfer','Cash','QRIS'] as $method)<option @selected(old('method',$booking->payment->method)===$method)>{{ $method }}</option>@endforeach</select></label>
</div>
<label class="confirm-line"><input type="checkbox" name="confirm_payment_adjustment" value="1" @checked(old('confirm_payment_adjustment'))><span>Saya sudah memverifikasi dana yang benar-benar diterima jika nominal berubah. Sistem tidak melakukan penagihan atau refund otomatis.</span></label>
@else
<p class="fineprint">Reservasi tetap belum lunas. Edit tidak memperpanjang batas penahanan slot; catat pembayaran melalui daftar reservasi setelah verifikasi.</p>
@endif
<button class="primary" id="edit-submit">Simpan perubahan</button>
</form></section>
@if(auth()->user()->isOwner())
<section class="card danger-card" id="hapus-reservasi">
<h2>Hapus reservasi</h2>
<p>Reservasi {{ $booking->reference }} dan pembayaran terkait akan dihapus dari daftar reservasi, penghuni, transaksi, dan laporan keuangan. Slot tanggal akan tersedia kembali jika tidak diblokir reservasi atau penghuni lain.</p>
<p class="fineprint">Pastikan tamu sudah tidak menempati kamar. Tindakan ini tidak mengirim refund, dan bukan check-out biasa. Riwayat koreksi tetap disimpan.</p>
<form method="post" action="{{ route('daily-bookings.admin-destroy',$booking) }}">@csrf @method('DELETE')
<input type="hidden" name="source" value="{{ $source }}">
<label class="confirm-line"><input type="checkbox" name="confirm_delete" value="1" required><span>Saya memahami reservasi dan pembayaran dihapus dari semua menu.</span></label>
<button class="delete-button">Hapus reservasi &amp; pembayaran</button>
</form></section>
@endif
</main>
<script>
(() => {
    const from=document.getElementById('edit-in'), until=document.getElementById('edit-out'), room=document.getElementById('edit-room'), rate=document.getElementById('edit-rate'), total=document.getElementById('edit-total'), note=document.getElementById('edit-room-note'), submit=document.getElementById('edit-submit');
    let sequence=0;
    const nights=()=>Math.round((Date.parse(until.value)-Date.parse(from.value))/86400000);
    const calculate=()=>{const count=nights();total.textContent=count>0&&count<=30&&Number(rate.value)>0?count+' malam · '+new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(count*Number(rate.value)):'Pilih 1–30 malam dan tarif yang valid.';};
    async function refresh(preferred=room.value) {
        const request=++sequence;calculate();
        room.disabled=true;submit.disabled=true;
        if (!(nights()>0&&nights()<=30)){note.textContent='Pilih tanggal 1–30 malam.';return;}
        note.textContent='Mengecek ketersediaan kamar…';
        try {
            const result=await fetch(room.dataset.url+'?'+new URLSearchParams({check_in:from.value,check_out:until.value}),{headers:{Accept:'application/json'},cache:'no-store'});
            if(!result.ok)throw new Error();
            const data=await result.json();if(request!==sequence)return;
            room.replaceChildren(new Option('Pilih kamar internal',''));
            for(const item of data.rooms)room.add(new Option('#'+item.number+' · '+item.category+' · Lantai '+item.floor,item.id));
            room.value=preferred;
            if(!room.value)room.value='';
            room.disabled=!data.rooms.length;submit.disabled=!data.rooms.length;
            note.textContent=data.rooms.length?'Pilih kamar yang tersedia untuk seluruh tanggal.':'Tidak ada kamar yang tersedia untuk tanggal ini.';
        } catch (_) {if(request===sequence)note.textContent='Gagal memuat kamar. Ubah tanggal atau muat ulang halaman untuk mencoba lagi.';}
    }
    from.addEventListener('change',()=>refresh());until.addEventListener('change',()=>refresh());rate.addEventListener('input',calculate);
    refresh(room.dataset.old);
})();
</script>
</body></html>
