@extends('blog.layout')
@section('title'){{ $post->meta_title }}@endsection
@section('meta')
    <meta name="description" content="{{ $post->meta_description }}">
    @if($preview)
        <meta name="robots" content="noindex,nofollow">
    @else
        <link rel="canonical" href="{{ $canonical }}">
        <meta property="og:type" content="article">
        <meta property="og:title" content="{{ $post->meta_title }}">
        <meta property="og:description" content="{{ $post->meta_description }}">
        <meta property="og:url" content="{{ $canonical }}">
        <meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">
        <meta property="article:modified_time" content="{{ $post->updated_at->toIso8601String() }}">
        @if($coverUrl)<meta property="og:image" content="{{ $coverUrl }}">@endif
        <meta name="twitter:card" content="{{ $coverUrl ? 'summary_large_image' : 'summary' }}">
        <script type="application/ld+json">@json($schema, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    @endif
@endsection
@section('content')
<div class="rk-blog-article-top">
    <div class="rk-container rk-blog-article-head">
        <nav class="rk-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Beranda</a><span>/</span><a href="{{ route('blog.index') }}">Blog</a></nav>
        @if($preview)<div class="rk-blog-preview">Pratinjau admin — halaman ini tidak ditampilkan pada hasil pencarian. <a href="{{ route('admin.blog.edit',$post) }}">Kembali ke editor</a></div>@endif
        <h1>{{ $post->title }}</h1>
        <p class="rk-blog-lead">{{ $post->excerpt }}</p>
        <p class="rk-blog-meta">Rachaqa Kost @if($post->published_at) · <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d F Y') }}</time>@endif · {{ $post->reading_minutes }} menit baca</p>
    </div>
</div>
<div class="rk-container rk-article-layout">
    <article class="rk-article">
        @if($cover)
            <figure class="rk-article-cover">
                <img src="{{ route('media.public',$cover) }}" alt="Foto Rachaqa Kost" fetchpriority="high">
                <figcaption>Foto properti Rachaqa Kost.</figcaption>
            </figure>
        @endif
        <div class="rk-article-body">{!! $post->rendered_body !!}</div>
    </article>
    <aside class="rk-article-aside" aria-label="Informasi reservasi">
        <div class="rk-article-cta">
            <h2>Butuh tempat menginap di Cilegon?</h2>
            <p>Lihat tarif dan fasilitas terkini, atau tanyakan pilihan kamar untuk tanggal menginap Anda.</p>
            <a class="rk-button rk-button-primary" href="{{ route('home') }}#pilihan-kamar">Lihat pilihan kamar <span aria-hidden="true">→</span></a>
            <a class="rk-button rk-button-outline" href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer">Tanya admin via WhatsApp <span aria-hidden="true">↗</span></a>
        </div>
    </aside>
</div>
@if($related->isNotEmpty())
    <section class="rk-container rk-blog-related" aria-labelledby="more-articles">
        <div class="rk-section-heading"><h2 id="more-articles">Artikel lainnya</h2><a class="rk-button rk-button-outline" href="{{ route('blog.index') }}">Semua artikel →</a></div>
        <div class="rk-home-blog-grid">
            @foreach($related as $item)
                <article class="rk-home-blog-card"><h3><a href="{{ route('blog.show',$item->slug) }}">{{ $item->title }}</a></h3><p>{{ $item->excerpt }}</p><a class="rk-blog-read" href="{{ route('blog.show',$item->slug) }}">Baca artikel →</a></article>
            @endforeach
        </div>
    </section>
@endif
@endsection
