@php
    $mobileActive = $activeTab ?? 'dashboard';
    $mobileOwner = auth()->user()->isOwner();
    $mobileTitles = array_replace([
        'dashboard'=>'Ringkasan', 'rooms'=>'Kamar & kategori', 'tenants'=>'Penghuni',
        'daily-bookings'=>'Reservasi harian', 'payments'=>'Pembayaran', 'expenses'=>'Pengeluaran',
        'maintenance'=>'Maintenance', 'form-drafts'=>'Draft Formulir', 'form-builder'=>'Atur Formulir',
        'waiting-list'=>'Waiting List', 'website'=>'Homepage', 'blog'=>'Blog & SEO', 'users'=>'Tim',
        'finance'=>'Keuangan', 'business-simulation'=>'Simulasi Bisnis', 'imports'=>'Import Data',
    ], $titles ?? []);
    $mobileGroups = [
        'Operasional'=>[
            ['dashboard','home','Ringkasan',route('dashboard')],
            ['daily-bookings','calendar','Reservasi Harian',route('daily-bookings.admin')],
            ['rooms','rooms','Kamar',route('dashboard',['tab'=>'rooms'])],
            ['tenants','users','Penghuni',route('dashboard',['tab'=>'tenants'])],
            ['maintenance','tool','Maintenance',route('dashboard',['tab'=>'maintenance'])],
        ],
        'Transaksi'=>[
            ['payments','wallet','Pembayaran',route('dashboard',['tab'=>'payments'])],
            ['expenses','expense','Pengeluaran',route('dashboard',['tab'=>'expenses'])],
        ],
        'Formulir & Prospek'=>[
            ['form-drafts','file','Draft Formulir',route('dashboard',['tab'=>'form-drafts'])],
            ['waiting-list','list','Waiting List',route('dashboard',['tab'=>'waiting-list'])],
        ],
    ];
    if ($mobileOwner) {
        $mobileGroups['Formulir & Prospek'][] = ['form-builder','settings','Atur Formulir',route('dashboard',['tab'=>'form-builder'])];
        $mobileGroups['Data & Laporan'] = [
            ['finance','chart','Keuangan',route('finance')],
            ['business-simulation','chart','Simulasi Bisnis',route('business-simulation.index')],
            ['imports','upload','Import Data',route('imports.index')],
        ];
        $mobileGroups['Website & Sistem'] = [
            ['website','globe','Homepage',route('dashboard',['tab'=>'website'])],
            ['blog','file','Blog & SEO',route('admin.blog.index')],
            ['users','users','Tim',route('dashboard',['tab'=>'users'])],
        ];
    }
    $mobileQuick = [
        ['dashboard','home','Ringkasan',route('dashboard')],
        ['daily-bookings','calendar','Reservasi',route('daily-bookings.admin')],
        ['tenants','users','Penghuni',route('dashboard',['tab'=>'tenants'])],
        ['payments','wallet','Pembayaran',route('dashboard',['tab'=>'payments'])],
    ];
@endphp
<header class="mobile-nav-bar">
    <a class="mobile-nav-brandmark" href="{{ route('dashboard') }}" aria-label="RachaqaKost — Ringkasan">
        @if($brandLogo ?? null)<img src="{{ route('media.public',$brandLogo) }}" alt="">@else R @endif
    </a>
    <div class="mobile-nav-title"><small>RachaqaKost</small><strong>{{ $mobileTitle ?? ($mobileTitles[$mobileActive] ?? 'Panel admin') }}</strong></div>
    <button type="button" class="mobile-nav-trigger" data-mobile-nav-open aria-controls="mobileAdminNavigation" aria-expanded="false" aria-label="Buka semua menu">@include('partials.mobile-nav-icon',['icon'=>'menu'])</button>
</header>
<nav class="mobile-bottom-nav" aria-label="Navigasi cepat">
    @foreach($mobileQuick as [$key,$icon,$label,$url])
        <a href="{{ $url }}" aria-label="{{ $label }}" @class(['mobile-quick-link','active'=>$mobileActive===$key]) @if($mobileActive===$key) aria-current="page" @endif>@include('partials.mobile-nav-icon',['icon'=>$icon])<span>{{ $key==='payments'?'Bayar':$label }}</span></a>
    @endforeach
    <button type="button" @class(['mobile-quick-link','active'=>!in_array($mobileActive,array_column($mobileQuick,0),true)]) data-mobile-nav-open aria-controls="mobileAdminNavigation" aria-expanded="false">@include('partials.mobile-nav-icon',['icon'=>'menu'])<span>Menu</span></button>
</nav>
<dialog class="mobile-nav-drawer" id="mobileAdminNavigation" aria-labelledby="mobileMenuTitle">
    <div class="mobile-nav-head">
        <div><h2 id="mobileMenuTitle">Menu RachaqaKost</h2><p>{{ auth()->user()->name }} · {{ $mobileOwner?'Owner / Admin':'Penjaga Kos' }}</p></div>
        <button type="button" class="mobile-nav-close" data-mobile-nav-close aria-label="Tutup menu" autofocus>@include('partials.mobile-nav-icon',['icon'=>'close'])</button>
    </div>
    <nav class="mobile-nav-content" aria-label="Semua menu">
        @foreach($mobileGroups as $groupLabel=>$items)
            <section class="mobile-nav-section">
                <h3>{{ $groupLabel }}</h3>
                <div class="mobile-nav-grid">
                    @foreach($items as [$key,$icon,$label,$url])
                        <a href="{{ $url }}" @class(['mobile-menu-tile','active'=>$mobileActive===$key]) @if($mobileActive===$key) aria-current="page" @endif>@include('partials.mobile-nav-icon',['icon'=>$icon])<span>{{ $label }}</span></a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </nav>
    <div class="mobile-nav-foot">
        <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">@include('partials.mobile-nav-icon',['icon'=>'globe']) Lihat Website</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">@include('partials.mobile-nav-icon',['icon'=>'logout']) Keluar</button></form>
    </div>
</dialog>
<script defer src="{{ asset('assets/mobile-panel.js') }}?v=20261222"></script>
