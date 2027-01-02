<dialog class="rk-room-video-dialog" id="rk-room-video-dialog" aria-labelledby="rk-room-video-title">
    <div class="rk-room-video-head">
        <h2 id="rk-room-video-title">Video kamar</h2>
        <button type="button" class="rk-room-video-close" data-room-video-close aria-label="Tutup video" autofocus>×</button>
    </div>
    <video id="rk-room-video-player" controls playsinline preload="none" aria-label="Video kamar"></video>
    <p class="rk-room-video-error" role="status" hidden>Video belum dapat diputar. Coba buka halaman detail kamar.</p>
    <div class="rk-room-video-foot">
        <a class="rk-button rk-button-outline" data-room-video-detail href="#pilihan-kamar">Lihat fasilitas kamar <span aria-hidden="true">↗</span></a>
    </div>
</dialog>
