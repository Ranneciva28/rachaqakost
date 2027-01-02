<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <title>@yield('title')</title>
    @yield('meta')
    @include('partials.branding-head')
    <link rel="stylesheet" href="{{ asset('assets/homepage-v2.css') }}?v=20270102-mobile-video">
    <link rel="stylesheet" href="{{ asset('assets/blog.css') }}?v=20270102">
</head>
<body class="rk-home rk-blog" id="top">
<a class="rk-skip-link" href="#main-content">Langsung ke konten</a>
@include('partials.public-header', ['publicHome'=>false, 'publicWhatsapp'=>$waUrl])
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
<script src="{{ asset('assets/public-home-ui.js') }}?v=20270102" defer></script>
</body>
</html>
