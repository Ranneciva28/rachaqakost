<section class="category-video-editor" aria-labelledby="video-label-{{ $category->id }}">
    <header class="category-video-heading">
        <h3 id="video-label-{{ $category->id }}">Video utama</h3>
        <span class="badge {{ $category->main_video_token ? '' : 'orange' }}">{{ $category->main_video_token ? '1/1 video' : '0/1 video' }}</span>
    </header>
    @if($category->mainVideoUrl())
        <video controls playsinline preload="none" aria-label="Pratinjau video {{ $category->name }}">
            <source src="{{ $category->mainVideoUrl() }}" type="video/mp4">
        </video>
        <small class="category-video-filename">{{ $category->main_video_name }}</small>
    @endif
    <form class="category-video-upload" method="post" action="{{ route('website.category-video.store',$category) }}" enctype="multipart/form-data">
        @csrf
        <div class="field">
            <label for="video-{{ $category->id }}">{{ $category->main_video_token ? 'Ganti video utama' : 'Upload video utama' }}</label>
            <input id="video-{{ $category->id }}" type="file" name="video" accept="video/mp4,.mp4" required>
            <small class="field-help">MP4 (disarankan H.264 + AAC), maksimal {{ \App\Services\CategoryVideoService::MAX_MB }} MB sesuai batas aplikasi. Batas server bisa lebih kecil. Video vertikal atau horizontal, tanpa autoplay.</small>
        </div>
        <button type="submit" class="btn small">{{ $category->main_video_token ? 'Ganti video' : 'Upload video' }}</button>
    </form>
    @if($category->main_video_token)
        <form method="post" class="category-video-delete" action="{{ route('website.category-video.destroy',$category) }}" onsubmit="return confirm('Hapus video utama kategori ini? Foto dan fasilitas tidak ikut terhapus.')">
            @csrf @method('DELETE')
            <button type="submit" class="btn secondary small">Hapus video</button>
        </form>
    @endif
</section>
