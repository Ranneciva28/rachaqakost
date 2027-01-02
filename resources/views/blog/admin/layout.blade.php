<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}"><meta name="robots" content="noindex,nofollow">
    <title>@yield('title') — RachaqaKost</title>
    @include('partials.branding-head')
    <link rel="stylesheet" href="{{ asset('assets/rachaqakost.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/rachaqakost-fixes.css') }}?v=20260930-payment-actions">
    <link rel="stylesheet" href="{{ asset('assets/dashboard-extras.css') }}?v=20260907-logo">
    <link rel="stylesheet" href="{{ asset('assets/mobile-admin-navigation.css') }}?v=20261223-menu">
    <link rel="stylesheet" href="{{ asset('assets/blog-admin.css') }}?v=20270102">
</head>
<body>
@php($activeTab='blog')
<div class="shell">
    @include('partials.admin-navigation')
    <main class="main rk-blog-admin">
        <header class="top"><div><h1>Blog &amp; SEO</h1><p>Kelola artikel dan konten pencarian Google.</p></div></header>
        @if(session('success'))<div class="toast">✓ {{ session('success') }}</div>@endif
        @if($errors->any())<div class="toast error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
</div>
</body>
</html>
