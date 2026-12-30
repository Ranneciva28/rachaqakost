@php
    $announcementExists = (bool) $announcement['revision'];
    $announcementActive = \App\Services\HomepageAnnouncement::isActive($announcement)
        && ($announcement['type'] === 'text' || $announcementImage);
    $announcementEnd = $announcement['expires_at']
        ? \Illuminate\Support\Carbon::createFromTimestamp($announcement['expires_at'], 'Asia/Jakarta')
        : null;
@endphp
<section class="sectionhead"><div><h2>Pop Up Announcement</h2><p>Pengumuman yang otomatis tampil saat pengunjung membuka homepage.</p></div></section>
<article class="panel rk-announcement-admin" id="announcement-editor">
    <div class="rk-announcement-preview">
        <div class="rk-announcement-preview-head">
            <h3>Pengumuman tersimpan</h3>
            <span class="badge {{ $announcementActive ? 'green' : 'orange' }}">{{ $announcementActive ? 'Aktif' : ($announcementExists ? 'Tidak aktif' : 'Belum ada') }}</span>
        </div>
        @if($announcementExists)
            <div class="rk-announcement-preview-card">
                @if($announcementImage)
                    <img src="{{ route('media.public', $announcementImage) }}" alt="{{ $announcement['title'] ?: 'Preview gambar pengumuman' }}">
                @endif
                @if($announcement['title'])<strong>{{ $announcement['title'] }}</strong>@endif
                @if($announcement['message'])<p>{{ $announcement['message'] }}</p>@endif
                @if($announcement['cta_url'] && $announcement['cta_label'])
                    <a href="{{ $announcement['cta_url'] }}" target="_blank" rel="noopener noreferrer" class="btn">{{ $announcement['cta_label'] }} ↗</a>
                @endif
            </div>
            <p class="field-help">Masa tayang: {{ $announcementEnd ? 'Sampai '.$announcementEnd->format('d/m/Y H:i').' WIB' : 'Tanpa batas' }}.</p>
            <form method="post" action="{{ route('website.announcement.destroy') }}" data-confirm="Hapus pengumuman beserta gambarnya dari homepage?">
                @csrf @method('DELETE')
                <button class="btn danger" type="submit">Hapus announcement</button>
            </form>
        @else
            <div class="website-placeholder">Belum ada popup yang diterbitkan.</div>
        @endif
        <p class="field-help">Pengunjung dapat menutup popup. Setelah ditutup, popup yang sama tidak muncul lagi di sesi tab tersebut.</p>
    </div>
    <form class="form rk-announcement-form" method="post" action="{{ route('website.announcement.update') }}" enctype="multipart/form-data" data-announcement-form data-has-image="{{ $announcementImage ? '1' : '0' }}">
        @csrf @method('PATCH')
        <div class="field">
            <label for="announcement-type">Format pengumuman</label>
            <select id="announcement-type" name="announcement_type">
                <option value="text" @selected(old('announcement_type', $announcement['type']) === 'text')>Teks biasa</option>
                <option value="image" @selected(old('announcement_type', $announcement['type']) === 'image')>Gambar (PNG/JPG/JPEG)</option>
            </select>
        </div>
        <div class="field">
            <label for="announcement-title">Judul (opsional)</label>
            <input id="announcement-title" name="announcement_title" maxlength="120" value="{{ old('announcement_title', $announcement['title']) }}" placeholder="Contoh: Promo akhir tahun">
        </div>
        <div class="field" data-announcement-image>
            <label for="announcement-image">{{ $announcementImage ? 'Ganti gambar (opsional)' : 'Unggah gambar' }}</label>
            <input id="announcement-image" type="file" name="announcement_image" accept="image/png,image/jpeg,.png,.jpg,.jpeg">
            <small class="field-help">Rekomendasi 800 × 1000 px (4:5) atau 1000 × 1000 px (1:1), maksimal 5 MB dan 4096 × 4096 px. Gambar tidak dipotong; gunakan file di bawah 1 MB agar cepat di HP.</small>
        </div>
        <div class="field">
            <label for="announcement-message">Isi pengumuman <span data-announcement-message-hint></span></label>
            <textarea id="announcement-message" name="announcement_message" maxlength="2000" rows="4" placeholder="Tulis informasi yang ingin disampaikan.">{{ old('announcement_message', $announcement['message']) }}</textarea>
        </div>
        <div class="field">
            <label for="announcement-duration">Masa tayang</label>
            <select id="announcement-duration" name="announcement_duration">
                <option value="unlimited" @selected(old('announcement_duration', $announcementEnd ? 'until' : 'unlimited') === 'unlimited')>Tanpa batas (hapus manual)</option>
                <option value="until" @selected(old('announcement_duration', $announcementEnd ? 'until' : 'unlimited') === 'until')>Sampai tanggal dan jam tertentu</option>
            </select>
        </div>
        <div class="field" data-announcement-end>
            <label for="announcement-end">Berakhir (WIB)</label>
            <input id="announcement-end" type="datetime-local" name="announcement_end" value="{{ old('announcement_end', $announcementEnd?->format('Y-m-d\TH:i')) }}">
            <small class="field-help">Popup berhenti tampil otomatis setelah waktu ini.</small>
        </div>
        <div class="field">
            <label for="announcement-cta-label">Tulisan tombol CTA (opsional)</label>
            <input id="announcement-cta-label" name="announcement_cta_label" maxlength="60" value="{{ old('announcement_cta_label', $announcement['cta_label']) }}" placeholder="Contoh: Reservasi sekarang">
        </div>
        <div class="field">
            <label for="announcement-cta-url">Tautan tujuan CTA</label>
            <input id="announcement-cta-url" type="url" name="announcement_cta_url" maxlength="2000" value="{{ old('announcement_cta_url', $announcement['cta_url']) }}" placeholder="https://...">
            <small class="field-help">Isi keduanya untuk menampilkan tombol. Dapat diarahkan ke WhatsApp, halaman reservasi, atau website lain.</small>
        </div>
        <button class="btn" type="submit">{{ $announcementExists ? 'Simpan & terbitkan ulang' : 'Terbitkan announcement' }}</button>
    </form>
</article>
<script src="{{ asset('assets/announcement.js') }}?v=20261230" defer></script>
