<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="RachaqaKost — pilihan kamar kost harian, mingguan, dan bulanan."><title>RachaqaKost — Hunian Nyaman</title>@include('partials.branding-head')<link rel="stylesheet" href="{{ asset('assets/home.css') }}?v=20261219-location-actions"><link rel="stylesheet" href="{{ asset('assets/home-waiting-list.css') }}?v=20261219-facility-button"><link rel="stylesheet" href="{{ asset('assets/promo-banner.css') }}?v=20261128"><link rel="stylesheet" href="{{ asset('assets/homepage-layout.css') }}?v=20261128-solid-sticky-v2"><style>.daily-booking-entry{display:block;margin:18px 0;padding:14px 18px;border-radius:14px;text-align:center;background:#e2f1eb;border:1px solid #afd5c7;color:#164f42;font-weight:800;text-decoration:none}.daily-booking-entry:hover{background:#cce8dc}.location .map-address{color:inherit;text-decoration:underline;text-underline-offset:3px}</style>@if($showAnnouncement)<link rel="stylesheet" href="{{ asset('assets/announcement.css') }}?v=20261230">@endif</head>
<body>
@php
    $waNumber=preg_replace('/\D+/','',$settings['site_admin_whatsapp']);if(str_starts_with($waNumber,'0'))$waNumber='62'.substr($waNumber,1);
    $mapsUrl='https://www.google.com/maps/search/?api=1&query='.rawurlencode('Rachaqa Kost, '.$settings['site_address']);
    $wa=function($category='kamar')use($waNumber,$settings){$message=str_replace('{kategori}',$category,$settings['site_whatsapp_message']);return 'https://wa.me/'.$waNumber.'?text='.rawurlencode($message);};
@endphp
<header class="site-nav"><a class="site-brand" href="#top"><span>@if($brandLogo)<img src="{{ route('media.public',$brandLogo) }}" alt="Logo RachaqaKost">@else K @endif</span><b>RachaqaKost</b></a><nav><a href="#pilihan-kamar">Pilihan kamar</a><a href="#tentang">Tentang</a><a href="#lokasi">Lokasi</a><a class="nav-wa" href="{{ $wa() }}" target="_blank" rel="noopener">Chat WhatsApp</a></nav></header>
<main id="top">
@if($promoBanner)
<section class="promo-banner-stage" aria-label="Promosi RachaqaKost">
    <div class="promo-banner" style="--promo-width:{{ (int)$settings['site_promo_banner_width'] }}px;--promo-ratio:{{ (int)$settings['site_promo_banner_width'] }} / {{ (int)$settings['site_promo_banner_height'] }}">
        @if($settings['site_promo_banner_url'])<a href="{{ $settings['site_promo_banner_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Buka promosi RachaqaKost">@else<div class="promo-banner-frame">@endif
            <img src="{{ route('media.public',$promoBanner) }}" alt="Banner promosi RachaqaKost">
        @if($settings['site_promo_banner_url'])</a>@else</div>@endif
    </div>
</section>
@endif
<section class="hero {{ $hero?'has-photo':'' }}" @if($hero) style="--hero:url('{{ route('media.public',$hero) }}')" @endif><div class="hero-overlay"></div><div class="hero-copy"><span class="eyebrow">RACHAQAKOST</span><h1>{{ $settings['site_hero_title'] }}</h1><p>{{ $settings['site_hero_subtitle'] }}</p><div class="hero-actions"><a class="primary" href="#pilihan-kamar">Lihat pilihan kamar</a><a class="secondary" href="{{ $wa() }}" target="_blank" rel="noopener">Tanya Admin via WA</a></div></div><div class="hero-note"><span>Fleksibel</span><b>Harian · Mingguan · Bulanan</b></div></section>
<section class="intro" id="tentang"><span class="eyebrow">TENTANG KAMI</span><h2>Tempat pulang yang dikelola dengan perhatian.</h2><p>{{ $settings['site_about'] }}</p><div class="facility-list">@foreach(preg_split('/\r\n|\r|\n/',$settings['site_facilities']) as $facility)@if(trim($facility)!=='')<span>✓ {{ trim($facility) }}</span>@endif @endforeach</div></section>
<section class="rooms" id="pilihan-kamar">
    <div class="section-title"><div><span class="eyebrow">PILIHAN KAMAR</span><h2>Pilih kategori sesuai kebutuhan.</h2></div><p>Harga dan kuota kamar tersinkron langsung dengan panel pengelola.</p></div>
    @if(session('availability_notice'))<div class="availability-notice">{{ session('availability_notice') }}</div>@endif
    <div class="room-cards">
    @forelse($categories as $category)
        @php
            $availableRooms=$category->rooms->whereIn('id',$category->availableMonthlyIds);
            $availableCount=$availableRooms->count();
            $floors=collect([1,2])->merge($category->rooms->pluck('floor'))->unique()->sort()->values();
        @endphp
        <article class="room-card">
            <div class="room-gallery">@if($category->thumbnail)<img class="room-cover" src="{{ route('media.public',$category->thumbnail) }}" alt="Thumbnail kamar {{ $category->name }}" loading="lazy">@else<div class="room-empty"><span>K</span><small>Foto {{ $category->name }} segera hadir</small></div>@endif</div>
            <div class="room-copy">
                <div class="room-head"><div><small>KATEGORI</small><h3>{{ $category->name }}</h3></div><span>{{ $category->rooms_count }} kamar</span></div>
                <div class="availability {{ $availableCount===0?'is-full':'' }}">
                    <div><small>KUOTA BULANAN</small><strong>{{ $availableCount===0?'Penuh':$availableCount.' Kamar Tersedia' }}</strong></div>
                    <div class="floor-quota">@foreach($floors as $floor)<span>Lantai {{ $floor }} <b>{{ $availableRooms->where('floor',$floor)->count() }}</b></span>@endforeach</div>
                </div>
                <div class="prices"><div><small>Harian</small><b>Rp {{ number_format($category->daily_price,0,',','.') }}</b></div><div><small>Mingguan</small><b>Rp {{ number_format($category->weekly_price,0,',','.') }}</b></div><div class="featured"><small>Bulanan</small><b>Rp {{ number_format($category->monthly_price,0,',','.') }}</b></div></div>
                @if((float)$category->daily_price>0)<a class="daily-booking-entry" href="{{ route('daily-bookings.create',$category) }}">Reservasi Harian →</a>@endif
                <div class="room-actions {{ $availableCount===0?'is-full':'' }}">
                    <a class="facility-button" href="{{ route('categories.facilities',$category) }}">Lihat Fasilitas</a>
                    @if($availableCount===0)
                        <a class="waiting-button" href="{{ route('waiting-list.show',$category) }}">Reservasi Bulanan · Waiting List →</a>
                    @else
                        <a class="interest" href="{{ route('waiting-list.show',$category) }}">Reservasi Bulanan →</a>
                    @endif
                </div>
            </div>
        </article>
    @empty<div class="empty-categories">Pilihan kamar sedang diperbarui. Hubungi Admin untuk informasi ketersediaan.</div>@endforelse
    </div>
</section>
<section class="location" id="lokasi"><div><span class="eyebrow">LOKASI</span><h2>Mudah ditanyakan, mudah ditemukan.</h2><p><a class="map-address" href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Buka alamat Rachaqa Kost di Google Maps">{{ $settings['site_address'] }}</a></p></div><div class="location-actions"><a class="location-contact" href="{{ $wa() }}" target="_blank" rel="noopener noreferrer">Hubungi Admin RachaqaKost</a><a class="location-map" href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer">Buka Google Maps ↗</a></div></section>
</main><footer><a class="site-brand" href="#top"><span>@if($brandLogo)<img src="{{ route('media.public',$brandLogo) }}" alt="Logo RachaqaKost">@else K @endif</span><b>RachaqaKost</b></a><p>Hunian nyaman, pengelolaan terpercaya.</p></footer>
@if($showAnnouncement)
    @include('partials.announcement-popup')
@endif
</body></html>
