@php
    $publicHomeUrl = $publicHome ? '' : route('home');
    $publicLinks = [
        ['url'=>$publicHomeUrl.'#pilihan-kamar','label'=>'Pilihan kamar'],
        ['url'=>$publicHomeUrl.'#tentang','label'=>'Tentang'],
        ['url'=>$publicHomeUrl.'#lokasi','label'=>'Lokasi'],
        ['url'=>route('blog.index'),'label'=>'Blog','current'=>!$publicHome],
    ];
@endphp
<header class="rk-header">
    <div class="rk-container rk-header-inner">
        <a class="site-brand rk-brand" href="{{ $publicHome ? '#top' : route('home') }}" aria-label="Rachaqa Kost — Beranda">
            <span class="rk-brand-logo">@if($brandLogo)<img src="{{ route('media.public',$brandLogo) }}" alt="">@else R @endif</span>
            <span class="rk-brand-name">Rachaqa<span>Kost</span></span>
        </a>
        <nav class="rk-nav rk-desktop-nav" aria-label="Navigasi utama">
            @foreach($publicLinks as $link)
                <a href="{{ $link['url'] }}" @if($link['current']??false)aria-current="page"@endif>{{ $link['label'] }}</a>
            @endforeach
        </nav>
        <details class="rk-mobile-menu" id="rk-mobile-menu">
            <summary class="rk-menu-trigger" aria-label="Menu navigasi" aria-controls="rk-mobile-links">
                <span class="rk-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span><span class="rk-menu-label">Menu</span><span class="rk-menu-caret" aria-hidden="true"></span>
            </summary>
            <nav class="rk-mobile-links" id="rk-mobile-links" aria-label="Navigasi utama seluler">
                @foreach($publicLinks as $link)
                    <a href="{{ $link['url'] }}" @if($link['current']??false)aria-current="page"@endif>{{ $link['label'] }}</a>
                @endforeach
            </nav>
        </details>
        <a class="rk-button rk-header-contact" href="{{ $publicWhatsapp }}" target="_blank" rel="noopener noreferrer">WhatsApp <span aria-hidden="true">↗</span></a>
    </div>
</header>
