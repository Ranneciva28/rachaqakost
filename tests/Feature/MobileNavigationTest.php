<?php

namespace Tests\Feature;

use App\Models\DailyBooking;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_mobile_navigation_and_public_pages(): void
    {
        $owner = User::create(['name'=>'Owner Uji','email'=>'mobile-owner@example.test','password'=>'secret123','role'=>'OWNER']);
        $category = RoomCategory::create(['name'=>'VIP','color'=>'#174e43','daily_price'=>150000,'weekly_price'=>750000,'monthly_price'=>1600000]);
        $room = Room::create(['number'=>'1.01','room_category_id'=>$category->id,'floor'=>1,'status'=>'KOSONG']);
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), [
            'room_category_id'=>$category->id,'room_id'=>$room->id,'guest_name'=>'Tamu Mobile',
            'guest_phone'=>'081234567890','check_in'=>today()->toDateString(),
            'check_out'=>today()->addDays(2)->toDateString(),'payment_status'=>'PAID',
            'paid_at'=>today()->toDateString(),'method'=>'Cash',
        ])->assertRedirect();
        $booking = DailyBooking::firstOrFail();
        foreach ([
            'dashboard'=>route('dashboard'),
            'tenants'=>route('dashboard',['tab'=>'tenants']),
            'payments'=>route('dashboard',['tab'=>'payments']),
            'reservations'=>route('daily-bookings.admin'),
            'edit'=>route('daily-bookings.admin-edit',$booking),
            'finance'=>route('finance'),
        ] as $name=>$url) {
            $response = $this->get($url)->assertOk()->assertSee('aria-label="Navigasi cepat"',false)
                ->assertSee('id="mobileAdminNavigation"',false)
                ->assertSee('Menu RachaqaKost')->assertSee('Simulasi Bisnis')
                ->assertSee('mobile-panel.js')->assertSee('aria-current="page"',false);
            $this->fixture($name, $response->getContent());
        }
        $availableCategory = RoomCategory::create(['name'=>'Premium','color'=>'#174e43','daily_price'=>175000,'weekly_price'=>750000,'monthly_price'=>1600000]);
        Room::create(['number'=>'2.01','room_category_id'=>$availableCategory->id,'floor'=>2,'status'=>'KOSONG']);
        $response = $this->get(route('daily-bookings.admin'))->assertOk()->assertSee('Premium · 1 kamar · Rp 175.000/malam')
            ->assertDontSee('VIP · 1 kamar')->assertSee($booking->reference);
        $this->fixture('reservations-available', $response->getContent());

        foreach (['home'=>route('home'),'public-booking'=>route('daily-bookings.create',$category)] as $name=>$url) {
            $response = $this->get($url)->assertOk()->assertSee($name==='home'?'homepage-v2.css':'mobile-public.css')
                ->assertDontSee('id="mobileAdminNavigation"',false);
            $this->fixture($name, $response->getContent());
        }
    }

    public function test_penjaga_mobile_menu_preserves_role_restrictions(): void
    {
        $staff = User::create(['name'=>'Penjaga Uji','email'=>'mobile-staff@example.test','password'=>'secret123','role'=>'PENJAGA']);
        $response = $this->actingAs($staff)->get(route('dashboard',['tab'=>'tenants']))->assertOk();
        $response->assertSee('Penjaga Kos')->assertSee('Navigasi cepat');
        preg_match('/<dialog class="mobile-nav-drawer".*?<\/dialog>/s', $response->getContent(), $match);
        $this->assertNotEmpty($match);
        foreach (['Atur Formulir','Simulasi Bisnis','Import Data','Data &amp; Laporan','Website &amp; Sistem'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $match[0]);
        }
        $this->assertStringContainsString('Reservasi Harian',$match[0]);
        $this->assertStringContainsString('Pembayaran',$match[0]);
    }

    private function fixture(string $name,string $html): void
    {
        if (getenv('RK_MOBILE_BROWSER_FIXTURES') !== '1') return;
        $dir = storage_path('framework/testing/mobile-fixtures');
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        file_put_contents($dir.'/'.$name.'.html',$html);
    }
}

