<dialog id="rk-announcement" class="rk-announcement" aria-labelledby="rk-announcement-title" data-announcement-revision="{{ $announcement['revision'] }}">
    <div class="rk-announcement-head">
        <h2 id="rk-announcement-title">{{ $announcement['title'] ?: 'Pengumuman Rachaqa Kost' }}</h2>
        <button type="button" class="rk-announcement-close" data-announcement-close aria-label="Tutup pengumuman" autofocus>×</button>
    </div>
    <div class="rk-announcement-content">
        @if($announcementImage)
            <img class="rk-announcement-image" src="{{ route('media.public', $announcementImage) }}" alt="{{ $announcement['title'] ?: 'Gambar pengumuman Rachaqa Kost' }}">
        @endif
        @if($announcement['message'])
            <p class="rk-announcement-message">{{ $announcement['message'] }}</p>
        @endif
    </div>
    @if($announcement['cta_url'] && $announcement['cta_label'])
        <div class="rk-announcement-foot">
            <a class="rk-announcement-cta" data-announcement-cta href="{{ $announcement['cta_url'] }}">{{ $announcement['cta_label'] }} <span aria-hidden="true">→</span></a>
        </div>
    @endif
</dialog>
<script src="{{ asset('assets/announcement.js') }}?v=20261230" defer></script>
