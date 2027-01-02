<?php

namespace Tests\Feature;

use App\Models\{AppSetting, MediaFile, Room, RoomCategory};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageDesignTest extends TestCase
{
    use RefreshDatabase;

    private function media(string $kind, array $attributes = []): MediaFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aP1sAAAAASUVORK5CYII=');
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $png);
        rewind($stream);
        try {
            return MediaFile::create(array_replace([
                'kind'=>$kind, 'original_name'=>strtolower($kind).'.png', 'mime_type'=>'image/png',
                'size'=>strlen($png), 'contents'=>$stream, 'position'=>0,
            ], $attributes));
        } finally {
            fclose($stream);
        }
    }

    public function test_homepage_preserves_dynamic_banner_photos_prices_availability_and_links(): void
    {
        foreach ([
            'site_hero_title'=>'Hunian pilihan untuk perjalanan Anda.',
            'site_hero_subtitle'=>'Kamar terawat untuk menginap singkat maupun lama.',
            'site_about'=>'Deskripsi properti dari admin.',
            'site_facilities'=>"Dapur bersama\nWi-Fi",
            'site_address'=>'Alamat Rachaqa Uji',
            'site_admin_whatsapp'=>'08123456789',
            'site_promo_banner_url'=>'https://example.test/promo',
            'site_promo_banner_width'=>'1280',
            'site_promo_banner_height'=>'360',
        ] as $key=>$value) {
            AppSetting::create(['key'=>$key,'value'=>$value]);
        }

        $vip = RoomCategory::create(['name'=>'VIP','color'=>'#174d43','daily_price'=>150000,'weekly_price'=>750000,'monthly_price'=>1600000]);
        $economy = RoomCategory::create(['name'=>'Ekonomi','color'=>'#174d43','daily_price'=>0,'weekly_price'=>0,'monthly_price'=>850000]);
        $premium = RoomCategory::create(['name'=>'Premium','color'=>'#174d43','daily_price'=>125000,'weekly_price'=>550000,'monthly_price'=>1250000]);
        Room::create(['number'=>'1.01','room_category_id'=>$vip->id,'floor'=>1,'status'=>'KOSONG']);
        Room::create(['number'=>'1.02','room_category_id'=>$vip->id,'floor'=>1,'status'=>'KOSONG']);
        Room::create(['number'=>'2.01','room_category_id'=>$economy->id,'floor'=>2,'status'=>'TERISI']);
        Room::create(['number'=>'2.02','room_category_id'=>$premium->id,'floor'=>2,'status'=>'KOSONG']);

        $logo = $this->media('LOGO');
        $hero = $this->media('HERO');
        $cover = $this->media('CATEGORY', ['room_category_id'=>$vip->id,'is_thumbnail'=>true]);
        $this->media('CATEGORY', ['room_category_id'=>$premium->id,'is_thumbnail'=>true]);
        $promo = $this->media('PROMO_BANNER');

        $response = $this->get(route('home'))->assertOk()
            ->assertSee('homepage-v2.css')
            ->assertSee('id="rk-mobile-menu"',false)
            ->assertSeeInOrder(['class="rk-mobile-menu"','class="rk-mobile-links"','class="rk-button rk-header-contact"'],false)
            ->assertDontSee('Tarif harian mulai dari')
            ->assertDontSee('id="rk-room-video-dialog"',false)
            ->assertSee('Hunian pilihan untuk perjalanan Anda.')
            ->assertSee('Kamar terawat untuk menginap singkat maupun lama.')
            ->assertSee('Deskripsi properti dari admin.')
            ->assertSee('Dapur bersama')->assertSee('Wi-Fi')->assertSee('Alamat Rachaqa Uji')
            ->assertSeeInOrder(['id="rk-hero-title"','id="rk-promo-title"','id="rk-rooms-title"','id="rk-about-title"','id="rk-contact-title"'], false)
            ->assertSee('https://example.test/promo', false)
            ->assertSee('--rk-promo-width:1280px;--rk-promo-height:360px', false)
            ->assertSee(route('media.public',$logo),false)
            ->assertSee(route('media.public',$hero),false)
            ->assertSee(route('media.public',$cover),false)
            ->assertSee(route('media.public',$promo),false)
            ->assertSee('Rp 125.000')->assertSee('Rp 1.600.000')->assertSee('Rp 850.000')
            ->assertSee('2 Kamar Tersedia')->assertSee('Penuh')->assertSee('Waiting List')
            ->assertSee(route('daily-bookings.create',$vip),false)
            ->assertSee(route('daily-bookings.create',$premium),false)
            ->assertDontSee(route('daily-bookings.create',$economy).'"',false)
            ->assertSee(route('waiting-list.show',$economy),false)
            ->assertSee(route('waiting-list.show',$vip),false)
            ->assertSee(route('categories.facilities',$vip),false)
            ->assertSee('https://wa.me/628123456789',false)
            ->assertSeeInOrder(['Hubungi Admin RachaqaKost','Buka Google Maps'])
            ->assertSee('class="map-address"',false)->assertSee('class="location-map"',false);
        $this->assertSame(2,substr_count($response->getContent(),'https://www.google.com/maps/search/'));
        $this->fixture('home-redesign', $response->getContent());

        AppSetting::where('key','site_promo_banner_url')->update(['value'=>'']);
        $unlinked = $this->get(route('home'))->assertOk()->assertSee('<div class="rk-promo-image">',false)->assertDontSee('https://example.test/promo');
        $this->fixture('home-redesign-unlinked', $unlinked->getContent());
    }

    public function test_homepage_without_uploads_or_categories_has_no_fake_promo_or_price(): void
    {
        $response = $this->get(route('home'))->assertOk()
            ->assertSee('rk-hero-no-photo',false)
            ->assertDontSee('class="rk-hero-photo"',false)
            ->assertDontSee('id="rk-promo-title"',false)
            ->assertDontSee('Tarif harian mulai dari')
            ->assertSee('Pilihan kamar sedang diperbarui.');
        $this->fixture('home-redesign-empty', $response->getContent());
    }

    public function test_uploaded_property_photo_is_used_when_no_category_thumbnail_exists(): void
    {
        $hero = $this->media('HERO');
        $this->get(route('home'))->assertOk()
            ->assertSee('rk-hero-with-photo',false)
            ->assertSee(route('media.public',$hero),false)
            ->assertDontSee('class="rk-hero-inset"',false);
    }

    private function fixture(string $name, string $html): void
    {
        if (getenv('RK_MOBILE_BROWSER_FIXTURES') !== '1') return;
        $dir = storage_path('framework/testing/mobile-fixtures');
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        file_put_contents($dir.'/'.$name.'.html', $html);
    }
}
