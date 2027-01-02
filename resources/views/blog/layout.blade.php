<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <title>@yield('title')</title>
    @yield('meta')
    @include('partials.branding-head')
    <link rel="stylesheet" href="{{ asset('assets/homepage-v2.css') }}?v=20270102-blog">
    <link rel="stylesheet" href="{{ asset('assets/blog.css') }}?v=20270102">
</head>
<body class="rk-home rk-blog" id="top">
<a class="rk-skip-link" href="#main-content">Langsung ke konten</a>
<header class="rk-header">
    <div class="rk-container rk-header-inner">
        <a class="site-brand rk-brand" href="{{ route('home') }}" aria-label="Rachaqa Kost — Beranda">
            <span class="rk-brand-logo">@if($brandLogo)<img src="{{ route('media.public',$brandLogo) }}" alt="">@else R @endif</span>
            <span class="rk-brand-name">Rachaqa<span>Kost</span></span>
        </a>
        <nav class="rk-nav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}#pilihan-kamar">Pilihan kamar</a>
            <a href="{{ route('home') }}#tentang">Tentang</a>
            <a href="{{ route('home') }}#lokasi">Lokasi</a>
            <a href="{{ route('blog.index') }}" aria-current="page">Blog</a>
        </nav>
        <a class="rk-button rk-header-contact" href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp <span aria-hidden="true">↗</span></a>
    </div>
</header>
<main id="main-content">@yield('content')</main>
<footer class="rk-footer">
    <div class="rk-container rk-footer-inner">
        <a class="site-brand rk-brand" href="{{ route('home') }}">
            <span class="rk-brand-logo">@if($brandLogo)<img src="{{ route('media.public',$brandLogo) }}" alt="">@else R @endif</span>
            <span class="rk-brand-name">Rachaqa<span>Kost</span></span>
        </a>
        <p>Kost harian, mingguan &amp; bulanan di Cilegon.</p>
        <a class="rk-footer-blog" href="{{ route('blog.index') }}">Blog Rachaqa</a>
        <a class="rk-back-top" href="#top">Kembali ke atas ↑</a>
    </div>
</footer>
</body>
</html>
