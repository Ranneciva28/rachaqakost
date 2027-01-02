@extends('blog.layout')
@section('title')Panduan menginap di Cilegon | Blog Rachaqa Kost@if($posts->currentPage()>1) — Halaman {{ $posts->currentPage() }}@endif@endsection
@section('meta')
    <meta name="description" content="Panduan menginap, perjalanan, dan informasi lokasi di Cilegon bersama Rachaqa Kost.">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Blog Rachaqa Kost — Panduan menginap di Cilegon">
    <meta property="og:description" content="Panduan menginap dan informasi lokasi di Cilegon.">
    <meta property="og:url" content="{{ $canonical }}">
@endsection
@section('content')
<section class="rk-blog-intro">
    <div class="rk-container">
        <nav class="rk-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Beranda</a><span>/</span><span>Blog</span></nav>
        <h1>Panduan menginap di Cilegon.</h1>
        <p>Informasi untuk perjalanan, kunjungan, dan kebutuhan tempat tinggal Anda di sekitar Cilegon.</p>
    </div>
</section>
<section class="rk-container rk-blog-list" aria-label="Daftar artikel">
    <div class="rk-blog-grid">
        @forelse($posts as $post)
            @php($image = $post->cover ?? $fallbackCover)
            <article class="rk-blog-card">
                @if($image)
                    <a class="rk-blog-cover" href="{{ route('blog.show',$post->slug) }}" aria-label="Baca {{ $post->title }}"><img src="{{ route('media.public',$image) }}" alt="Foto Rachaqa Kost" loading="lazy" decoding="async"></a>
                @endif
                <div class="rk-blog-card-copy">
                    <p class="rk-blog-meta"><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d F Y') }}</time> · {{ $post->reading_minutes }} menit baca</p>
                    <h2><a href="{{ route('blog.show',$post->slug) }}">{{ $post->title }}</a></h2>
                    <p>{{ $post->excerpt }}</p>
                    <a class="rk-blog-read" href="{{ route('blog.show',$post->slug) }}">Baca artikel <span aria-hidden="true">→</span></a>
                </div>
            </article>
        @empty
            <div class="rk-empty">Belum ada artikel terbit. <a href="{{ route('home') }}">Lihat pilihan kamar Rachaqa Kost.</a></div>
        @endforelse
    </div>
    @if($posts->hasPages())
        <nav class="rk-blog-pagination" aria-label="Halaman artikel">
            @if($posts->previousPageUrl())<a class="rk-button rk-button-outline" href="{{ $posts->previousPageUrl() }}">← Sebelumnya</a>@endif
            <span>Halaman {{ $posts->currentPage() }} dari {{ $posts->lastPage() }}</span>
            @if($posts->nextPageUrl())<a class="rk-button rk-button-outline" href="{{ $posts->nextPageUrl() }}">Berikutnya →</a>@endif
        </nav>
    @endif
</section>
@endsection
