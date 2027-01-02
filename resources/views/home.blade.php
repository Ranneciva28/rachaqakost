<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="description" content="{{ $settings['site_hero_subtitle'] }}">
    <title>Rachaqa Kost Cilegon — Kost Harian, Mingguan &amp; Bulanan</title>
    <link rel="canonical" href="{{ \App\Services\SiteSeo::canonical('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Rachaqa Kost Cilegon">
    <meta property="og:description" content="{{ $settings['site_hero_subtitle'] }}">
    @include('partials.branding-head')
    <link rel="stylesheet" href="{{ asset('assets/homepage-v2.css') }}?v=20270102-blog">
    @if($showAnnouncement)
        <link rel="stylesheet" href="{{ asset('assets/announcement.css') }}?v=20261230">
    @endif
</head>
<body class="rk-home" id="top">
@php
    $waNumber = preg_replace('/\D+/', '', $settings['site_admin_whatsapp']);
    if (str_starts_with($waNumber, '0')) $waNumber = '62'.substr($waNumber, 1);
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Rachaqa Kost, '.$settings['site_address']);
    $wa = function($category = 'kamar') use ($waNumber, $settings) {
        $message = str_replace('{kategori}', $category, $settings['site_whatsapp_message']);
        return 'https://wa.me/'.$waNumber.'?text='.rawurlencode($message);
    };
    $featuredCategory = $categories->filter(fn($category) => $category->thumbnail !== null)->sortByDesc('monthly_price')->first();
    $featuredPhoto = $featuredCategory?->thumbnail ?? $hero;
    $dailyFrom = $categories->filter(fn($category) => (float)$category->daily_price > 0)->min('daily_price');
    $facilities = collect(preg_split('/\r\n|\r|\n/', $settings['site_facilities']))->map(fn($facility) => trim($facility))->filter(fn($facility) => $facility !== '');
@endphp

<a class="rk-skip-link" href="#pilihan-kamar">Langsung ke pilihan kamar</a>
<header class="rk-header">
    <div class="rk-container rk-header-inner">
        <a class="site-brand rk-brand" href="#top" aria-label="Rachaqa Kost — Beranda">
            <span class="rk-brand-logo">@if($brandLogo)<img src="{{ route('media.public', $brandLogo) }}" alt="">@else R @endif</span>
            <span class="rk-brand-name">Rachaqa<span>Kost</span></span>
        </a>
        <nav class="rk-nav" aria-label="Navigasi utama">
            <a href="#pilihan-kamar">Pilihan kamar</a>
            <a href="#tentang">Tentang</a>
            <a href="#lokasi">Lokasi</a>
            <a href="{{ route('blog.index') }}">Blog</a>
        </nav>
        <a class="rk-button rk-header-contact" href="{{ $wa() }}" target="_blank" rel="noopener noreferrer">WhatsApp <span aria-hidden="true">↗</span></a>
    </div>
</header>

<main>
    <section class="rk-hero-section" aria-labelledby="rk-hero-title">
        <div class="rk-container rk-hero {{ $featuredPhoto ? 'rk-hero-with-photo' : 'rk-hero-no-photo' }}">
            <div class="rk-hero-copy">
                <p class="rk-eyebrow"><span></span>Kost harian, mingguan &amp; bulanan</p>
                <h1 id="rk-hero-title">{{ $settings['site_hero_title'] }}</h1>
                <p class="rk-hero-description">{{ $settings['site_hero_subtitle'] }}</p>
                <div class="rk-hero-actions">
                    <a class="rk-button rk-button-primary" href="#pilihan-kamar">Lihat pilihan kamar <span aria-hidden="true">↓</span></a>
                    <a class="rk-button rk-button-outline" href="{{ $wa() }}" target="_blank" rel="noopener noreferrer">Tanya admin <span aria-hidden="true">↗</span></a>
                </div>
                @if($dailyFrom !== null)
                    <div class="rk-hero-rate">
                        <span>Tarif harian mulai dari</span>
                        <strong>Rp {{ number_format($dailyFrom, 0, ',', '.') }}<small> / malam</small></strong>
                    </div>
                @endif
            </div>
            @if($featuredPhoto)
                <div class="rk-hero-visual {{ $featuredCategory && $hero ? 'rk-hero-composition' : '' }}">
                    <figure class="rk-hero-photo">
                        <img src="{{ route('media.public', $featuredPhoto) }}" alt="{{ $featuredCategory ? 'Foto kamar '.$featuredCategory->name.' Rachaqa Kost' : 'Foto Rachaqa Kost' }}" fetchpriority="high">
                        @if($featuredCategory)
                            <figcaption>Kamar {{ $featuredCategory->name }}</figcaption>
                        @endif
                    </figure>
                    @if($featuredCategory && $hero)
                        <figure class="rk-hero-inset">
                            <img src="{{ route('media.public', $hero) }}" alt="Foto properti Rachaqa Kost">
                        </figure>
                    @endif
                </div>
            @endif
        </div>
    </section>

    @if($promoBanner)
        <section class="rk-container rk-promo" aria-labelledby="rk-promo-title">
            <div class="rk-promo-head">
                <h2 id="rk-promo-title">Promo &amp; informasi</h2>
                @if($settings['site_promo_banner_url'])
                    <a href="{{ $settings['site_promo_banner_url'] }}" target="_blank" rel="noopener noreferrer">Lihat promo <span aria-hidden="true">↗</span></a>
                @endif
            </div>
            <div class="rk-promo-art" style="--rk-promo-width:{{ max(320, min(2560, (int)$settings['site_promo_banner_width'])) }}px;--rk-promo-height:{{ max(100, min(1440, (int)$settings['site_promo_banner_height'])) }}px">
                @if($settings['site_promo_banner_url'])
                    <a class="rk-promo-image" href="{{ $settings['site_promo_banner_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Buka promosi Rachaqa Kost">
                @else
                    <div class="rk-promo-image">
                @endif
                    <img src="{{ route('media.public', $promoBanner) }}" alt="Banner promosi Rachaqa Kost" decoding="async">
                @if($settings['site_promo_banner_url'])</a>@else</div>@endif
            </div>
        </section>
    @endif

    <section class="rk-rooms-section" id="pilihan-kamar" aria-labelledby="rk-rooms-title">
        <div class="rk-container">
            <div class="rk-section-heading">
                <div>
                    <h2 id="rk-rooms-title">Temukan kamar pilihanmu.</h2>
                    <p>Bandingkan tarif dan ketersediaan kamar untuk kebutuhan menginapmu.</p>
                </div>
                <span class="rk-section-meta">{{ $categories->count() }} kategori kamar</span>
            </div>
            @if(session('availability_notice'))
                <div class="rk-availability-notice" role="status">{{ session('availability_notice') }}</div>
            @endif
            <div class="rk-room-grid">
                @forelse($categories as $category)
                    @php
                        $availableRooms = $category->rooms->whereIn('id', $category->availableMonthlyIds);
                        $availableCount = $availableRooms->count();
                        $floors = collect([1,2])->merge($category->rooms->pluck('floor'))->unique()->sort()->values();
                    @endphp
                    <article class="rk-room" aria-labelledby="rk-category-{{ $category->id }}">
                        <a class="rk-room-media" href="{{ route('categories.facilities', $category) }}" aria-label="Lihat fasilitas kamar {{ $category->name }}">
                            @if($category->thumbnail)
                                <img src="{{ route('media.public', $category->thumbnail) }}" alt="Foto kamar {{ $category->name }}" loading="lazy" decoding="async">
                            @else
                                <div class="rk-room-placeholder"><span>{{ $category->name }}</span><small>Foto kamar segera tersedia</small></div>
                            @endif
                        </a>
                        <div class="rk-room-content">
                            <div class="rk-room-heading">
                                <h3 id="rk-category-{{ $category->id }}">{{ $category->name }}</h3>
                                <span>{{ $category->rooms_count }} kamar</span>
                            </div>
                            <div class="rk-availability {{ $availableCount === 0 ? 'is-full' : 'is-open' }}">
                                <div class="rk-availability-heading">
                                    <small>Kuota bulanan</small>
                                    <strong><span class="rk-status-dot" aria-hidden="true"></span>{{ $availableCount === 0 ? 'Penuh' : $availableCount.' Kamar Tersedia' }}</strong>
                                </div>
                                <div class="rk-floor-quota">
                                    @foreach($floors as $floor)
                                        <span>Lantai {{ $floor }}: <b>{{ $availableRooms->where('floor', $floor)->count() }}</b></span>
                                    @endforeach
                                </div>
                            </div>
                            <dl class="rk-rates">
                                @foreach(['Harian'=>$category->daily_price, 'Mingguan'=>$category->weekly_price, 'Bulanan'=>$category->monthly_price] as $period=>$price)
                                    <div>
                                        <dt>{{ $period }}</dt>
                                        <dd>{{ (float)$price > 0 ? 'Rp '.number_format($price, 0, ',', '.') : '—' }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                            <div class="rk-room-actions">
                                @if((float)$category->daily_price > 0)
                                    <a class="rk-button rk-button-primary" href="{{ route('daily-bookings.create', $category) }}">Reservasi Harian <span aria-hidden="true">→</span></a>
                                @endif
                                <a class="rk-button rk-button-outline" href="{{ route('waiting-list.show', $category) }}">
                                    @if($availableCount === 0)
                                        <span>Reservasi Bulanan <small>Waiting List</small></span>
                                    @else
                                        Reservasi Bulanan
                                    @endif
                                    <span aria-hidden="true">→</span>
                                </a>
                                <a class="rk-facilities-link" href="{{ route('categories.facilities', $category) }}{{ $category->main_video_token ? '#video-utama' : '' }}">{{ $category->main_video_token ? 'Lihat Video & Fasilitas' : 'Lihat Fasilitas' }} <span aria-hidden="true">↗</span></a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rk-empty">Pilihan kamar sedang diperbarui. <a href="{{ $wa() }}" target="_blank" rel="noopener noreferrer">Hubungi admin</a> untuk informasi ketersediaan.</div>
                @endforelse
            </div>
        </div>
    </section>

    @if($latestPosts->isNotEmpty())
        <section class="rk-home-blog" aria-labelledby="rk-home-blog-title">
            <div class="rk-container">
                <div class="rk-section-heading">
                    <div><h2 id="rk-home-blog-title">Panduan menginap di Cilegon</h2><p>Informasi perjalanan dan tempat menginap dari Rachaqa Kost.</p></div>
                    <a class="rk-button rk-button-outline" href="{{ route('blog.index') }}">Semua artikel <span aria-hidden="true">→</span></a>
                </div>
                <div class="rk-home-blog-grid">
                    @foreach($latestPosts as $post)
                        <article class="rk-home-blog-card">
                            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d F Y') }}</time>
                            <h3><a href="{{ route('blog.show',$post->slug) }}">{{ $post->title }}</a></h3>
                            <p>{{ $post->excerpt }}</p>
                            <a class="rk-facilities-link rk-blog-read" href="{{ route('blog.show',$post->slug) }}">Baca artikel <span aria-hidden="true">→</span></a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="rk-about-section" id="tentang" aria-labelledby="rk-about-title">
        <div class="rk-container rk-about">
            <div class="rk-about-copy">
                <p class="rk-eyebrow"><span></span>Tentang Rachaqa Kost</p>
                <h2 id="rk-about-title">Tempat tinggal yang terasa seperti rumah.</h2>
                <p>{{ $settings['site_about'] }}</p>
            </div>
            @if($facilities->isNotEmpty())
                <div class="rk-facilities">
                    <h3>Fasilitas &amp; kenyamanan</h3>
                    <ul>
                        @foreach($facilities as $facility)
                            <li><span aria-hidden="true">✓</span>{{ $facility }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>

    <section class="rk-contact-section" id="lokasi" aria-labelledby="rk-contact-title">
        <div class="rk-container rk-contact">
            <div>
                <p class="rk-eyebrow"><span></span>Lokasi &amp; kontak</p>
                <h2 id="rk-contact-title">Mau lihat kamar secara langsung?</h2>
                <p><a class="map-address" href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Buka alamat Rachaqa Kost di Google Maps">{{ $settings['site_address'] }}</a></p>
            </div>
            <div class="rk-contact-actions">
                <a class="location-contact" href="{{ $wa() }}" target="_blank" rel="noopener noreferrer">Hubungi Admin RachaqaKost <span aria-hidden="true">↗</span></a>
                <a class="location-map" href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer">Buka Google Maps <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </section>
</main>
<footer class="rk-footer">
    <div class="rk-container rk-footer-inner">
        <a class="site-brand rk-brand" href="#top">
            <span class="rk-brand-logo">@if($brandLogo)<img src="{{ route('media.public', $brandLogo) }}" alt="">@else R @endif</span>
            <span class="rk-brand-name">Rachaqa<span>Kost</span></span>
        </a>
        <p>Kost harian, mingguan &amp; bulanan.</p>
        <a class="rk-footer-blog" href="{{ route('blog.index') }}">Blog Rachaqa</a>
        <a class="rk-back-top" href="#top">Kembali ke atas ↑</a>
    </div>
</footer>
@if($showAnnouncement)
    @include('partials.announcement-popup')
@endif
</body>
</html>
