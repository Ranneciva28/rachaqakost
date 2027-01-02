<?php

namespace Tests\Feature;

use App\Models\DailyBooking;
use App\Models\DailyBookingPayment;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyBookingTest extends TestCase
{
    use RefreshDatabase;

    private function setupInventory(): RoomCategory
    {
        $category = RoomCategory::create(['name' => 'VIP', 'color' => '#174e43', 'daily_price' => 150000, 'weekly_price' => 750000, 'monthly_price' => 1600000]);
        Room::create(['number' => '1.01', 'room_category_id' => $category->id, 'floor' => 1, 'status' => 'KOSONG']);
        return $category;
    }

    private function payload(int $offset = 2): array
    {
        return ['guest_name' => 'Tamu Uji', 'guest_phone' => '081234567890', 'check_in' => today()->addDays($offset)->toDateString(), 'check_out' => today()->addDays($offset + 2)->toDateString()];
    }

    public function test_hold_blocks_overlaps_but_releases_after_twenty_minutes(): void
    {
        $category = $this->setupInventory();
        $this->post(route('daily-bookings.store', $category), $this->payload())->assertRedirect();
        $booking = DailyBooking::firstOrFail();
        $this->assertEquals(300000, (float) $booking->total_amount);
        $this->post(route('daily-bookings.store', $category), $this->payload())->assertSessionHasErrors('check_in');
        $this->travel(21)->minutes();
        $this->post(route('daily-bookings.store', $category), $this->payload())->assertRedirect();
        $this->assertEquals(2, DailyBooking::count());
    }

    public function test_payment_button_opens_whatsapp_with_booking_details_without_marking_paid(): void
    {
        $category = $this->setupInventory();
        $this->post(route('daily-bookings.store', $category), $this->payload());
        $booking = DailyBooking::firstOrFail();
        $response = $this->post(route('daily-bookings.payment-inquiry', $booking->access_token));
        $this->assertStringContainsString('wa.me', $response->headers->get('Location'));
        $this->assertStringContainsString('Kemana%20saya%20harus%20lakukan%20pembayaran', $response->headers->get('Location'));
        $booking->refresh();
        $this->assertSame('PENDING', $booking->status);
        $this->travel(21)->minutes();
        $this->post(route('daily-bookings.store', $category), $this->payload())->assertRedirect();
    }

    public function test_only_admin_verification_confirms_booking_and_blocks_future_date(): void
    {
        $category = $this->setupInventory();
        $this->post(route('daily-bookings.store', $category), $this->payload());
        $booking = DailyBooking::firstOrFail();
        $this->patch(route('daily-bookings.confirm', $booking), ['room_id' => $booking->room_id, 'paid_at' => today()->toDateString(), 'method' => 'Transfer'])->assertRedirect(route('login'));
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $data = ['room_id' => $booking->room_id, 'paid_at' => today()->toDateString(), 'method' => 'Transfer'];
        $this->actingAs($owner)->patch(route('daily-bookings.confirm', $booking), $data)->assertRedirect();
        $this->assertSame('CONFIRMED', $booking->fresh()->status);
        $this->assertDatabaseHas('daily_booking_payments', ['daily_booking_id' => $booking->id, 'amount' => 300000, 'method' => 'Transfer']);
        $this->actingAs($owner)->patch(route('daily-bookings.confirm', $booking), $data)->assertSessionHasErrors('booking');
        $this->assertSame(1, DailyBookingPayment::count());
        $financeResponse = $this->actingAs($owner)->get(route('finance'))->assertOk();
        $this->assertSame(1, $financeResponse->viewData('bookingPaymentDetails')->total(),
            'Payment date: '.DailyBookingPayment::firstOrFail()->paid_at->toDateString()
            .' / report: '.$financeResponse->viewData('from')->toDateString().'–'.$financeResponse->viewData('to')->toDateString());
        $this->assertSame(1, $financeResponse->viewData('paymentRoomSummary')->count());
        $this->assertEquals(300000, $financeResponse->viewData('income'));
        $dashboardResponse = $this->actingAs($owner)->get(route('dashboard'))->assertOk();
        $this->assertEquals(300000, $dashboardResponse->viewData('income'));
        $this->actingAs($owner)->get(route('dashboard', ['tab' => 'payments']))->assertOk()
            ->assertViewHas('bookingPayments', fn ($items) => $items->total() === 1);
        $this->travel(3)->hours();
        $this->post(route('daily-bookings.store', $category), $this->payload())->assertSessionHasErrors('check_in');
    }

    public function test_manual_check_in_cannot_take_a_room_reserved_for_future_night(): void
    {
        $category = $this->setupInventory();
        $this->post(route('daily-bookings.store', $category), $this->payload());
        $owner = User::create(['name' => 'Owner', 'email' => 'owner2@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $this->actingAs($owner)->post(route('tenants.store'), [
            'room_id' => Room::firstOrFail()->id, 'name' => 'Penghuni Baru', 'phone' => '081234567891',
            'move_in' => today()->toDateString(), 'next_due' => today()->addMonth()->toDateString(), 'billing_cycle' => 'MONTHLY',
        ])->assertStatus(422);
    }

    public function test_older_confirmed_booking_can_be_reconciled_once_without_duplicate(): void
    {
        $category = $this->setupInventory();
        $this->post(route('daily-bookings.store', $category), $this->payload());
        $booking = DailyBooking::firstOrFail();
        $booking->update(['status' => 'CONFIRMED', 'confirmed_at' => now()]);
        $owner = User::create(['name' => 'Owner', 'email' => 'owner3@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $data = ['room_id' => $booking->room_id, 'paid_at' => today()->toDateString(), 'method' => 'QRIS'];
        $this->actingAs($owner)->patch(route('daily-bookings.confirm', $booking), $data)->assertRedirect();
        $this->actingAs($owner)->patch(route('daily-bookings.confirm', $booking), $data)->assertSessionHasErrors('booking');
        $this->assertSame(1, DailyBookingPayment::where('daily_booking_id', $booking->id)->count());
    }

    public function test_admin_walk_in_payment_and_stay_are_recorded_without_duplicate_income(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'walkin@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $data = array_merge($this->payload(0), [
            'room_category_id' => $category->id, 'payment_status' => 'PAID',
            'paid_at' => today()->toDateString(), 'method' => 'Cash', 'check_in_now' => 1,
        ]);
        $this->post(route('daily-bookings.admin-store'), $data)->assertRedirect(route('login'));
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), $data)->assertRedirect();
        $booking = DailyBooking::firstOrFail();
        $this->assertSame('CONFIRMED', $booking->status);
        $this->assertNotNull($booking->checked_in_at);
        $this->assertEquals(300000, (float) $booking->payment->amount);
        $this->actingAs($owner)->patch(route('daily-bookings.check-in', $booking))->assertSessionHasErrors('booking');
        $this->actingAs($owner)->patch(route('daily-bookings.check-out', $booking))->assertRedirect();
        $this->assertNotNull($booking->fresh()->checked_out_at);
        $this->actingAs($owner)->patch(route('daily-bookings.check-out', $booking))->assertSessionHasErrors('booking');
        $this->assertSame(1, DailyBookingPayment::count());
        $this->assertEquals(300000, $this->actingAs($owner)->get(route('finance'))->viewData('income'));
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), $data)->assertSessionHasErrors('room_id');
        $this->post(route('daily-bookings.store', $category), $this->payload(1))->assertSessionHasErrors('check_in');
    }

    public function test_unpaid_admin_booking_expires_and_cannot_check_in_until_payment(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'unpaid@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $data = array_merge($this->payload(0), ['room_category_id' => $category->id, 'payment_status' => 'UNPAID']);
        $this->actingAs($owner)->get(route('daily-bookings.admin-availability', ['category' => $category, 'month' => today()->format('Y-m')]))->assertOk()->assertJsonStructure(['days']);
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), $data)->assertRedirect();
        $booking = DailyBooking::firstOrFail();
        $this->assertSame('PENDING', $booking->status);
        $this->assertSame(0, DailyBookingPayment::count());
        $this->actingAs($owner)->patch(route('daily-bookings.check-in', $booking))->assertSessionHasErrors('booking');
        $this->actingAs($owner)->patch(route('daily-bookings.confirm', $booking), [
            'room_id' => $booking->room_id, 'paid_at' => today()->toDateString(), 'method' => 'QRIS',
        ])->assertRedirect();
        $this->assertNotNull($booking->fresh()->checked_in_at);
        $this->actingAs($owner)->patch(route('daily-bookings.check-in', $booking))->assertSessionHasErrors('booking');
    }

    public function test_admin_cannot_mark_unpaid_or_future_guest_as_checked_in(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'future@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $data = array_merge($this->payload(), [
            'room_category_id' => $category->id, 'payment_status' => 'PAID',
            'paid_at' => today()->toDateString(), 'method' => 'Transfer', 'check_in_now' => 1,
        ]);
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), $data)->assertSessionHasErrors('check_in_now');
        $this->assertSame(0, DailyBooking::count());
        unset($data['check_in_now']);
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), $data)->assertRedirect();
        $booking = DailyBooking::firstOrFail();
        $this->actingAs($owner)->patch(route('daily-bookings.check-in', $booking))->assertSessionHasErrors('booking');
        $this->assertSame(1, DailyBookingPayment::count());
    }

    public function test_admin_custom_nightly_rate_is_snapshot_and_unpaid_booking_can_be_paid_at_final_rate(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'price@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $data = array_merge($this->payload(), [
            'room_category_id' => $category->id, 'nightly_rate' => 175000, 'payment_status' => 'UNPAID',
        ]);
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), $data)->assertRedirect();
        $booking = DailyBooking::firstOrFail();
        $this->assertEquals(175000, (float)$booking->nightly_rate);
        $this->assertEquals(350000, (float)$booking->total_amount);
        $this->assertEquals(150000, (float)$category->fresh()->daily_price);
        $this->assertSame(0, DailyBookingPayment::count());
        $this->actingAs($owner)->get(route('daily-bookings.admin'))->assertOk()->assertSee('Catat pembayaran');
        $payment = ['room_id' => $booking->room_id, 'nightly_rate' => 180000,
            'paid_at' => today()->toDateString(), 'method' => 'Cash'];
        $this->actingAs($owner)->patch(route('daily-bookings.confirm', $booking), $payment)->assertRedirect();
        $this->assertEquals(180000, (float)$booking->fresh()->nightly_rate);
        $this->assertEquals(360000, (float)$booking->fresh()->payment->amount);
        $this->actingAs($owner)->patch(route('daily-bookings.confirm', $booking), $payment)->assertSessionHasErrors('booking');
        $this->assertSame(1, DailyBookingPayment::count());
    }

    public function test_expired_unpaid_booking_can_be_paid_only_if_room_is_still_free(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'expired@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $data = array_merge($this->payload(), ['room_category_id' => $category->id,
            'nightly_rate' => 175000, 'payment_status' => 'UNPAID']);
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), $data)->assertRedirect();
        $expired = DailyBooking::firstOrFail();
        $this->travel(21)->minutes();
        $this->actingAs($owner)->get(route('daily-bookings.admin'))->assertOk()->assertSee('Catat pembayaran');
        $payment = ['room_id' => $expired->room_id, 'paid_at' => today()->toDateString(), 'method' => 'QRIS'];
        $this->actingAs($owner)->patch(route('daily-bookings.confirm', $expired), $payment)->assertRedirect();
        $this->assertSame('CONFIRMED', $expired->fresh()->status);
        $this->assertEquals(350000, (float)$expired->fresh()->payment->amount);

        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), $data)->assertSessionHasErrors('room_id');
        $this->assertSame(1, DailyBookingPayment::count());
    }

    public function test_expired_unpaid_payment_is_rejected_after_inventory_is_rebooked(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'rebooked@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $data = array_merge($this->payload(), ['room_category_id' => $category->id,
            'payment_status' => 'UNPAID']);
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), $data)->assertRedirect();
        $expired = DailyBooking::firstOrFail();
        $this->travel(21)->minutes();
        $data['payment_status'] = 'PAID';
        $data['paid_at'] = today()->toDateString();
        $data['method'] = 'Transfer';
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), $data)->assertRedirect();
        $this->actingAs($owner)->patch(route('daily-bookings.confirm', $expired), [
            'room_id' => $expired->room_id, 'paid_at' => today()->toDateString(), 'method' => 'Cash',
        ])->assertSessionHasErrors('room_id');
        $this->assertSame('PENDING', $expired->fresh()->status);
        $this->assertSame(1, DailyBookingPayment::count());
    }

    public function test_monthly_action_routes_to_whatsapp_or_waiting_list_using_live_inventory(): void
    {
        $category = $this->setupInventory();
        $home = $this->get(route('home'))->assertOk()->assertSee('Reservasi Harian')->assertSee('Reservasi Bulanan')
            ->assertSeeInOrder(['Hubungi Admin RachaqaKost', 'Buka Google Maps'])
            ->assertSee('class="map-address"', false)->assertSee('class="location-map"', false);
        $this->assertSame(2, substr_count($home->getContent(), 'https://www.google.com/maps/search/'));
        $this->assertStringContainsString('wa.me', $this->get(route('waiting-list.show', $category))->headers->get('Location'));
        $this->post(route('daily-bookings.store', $category), $this->payload())->assertRedirect();
        $this->get(route('waiting-list.show', $category))->assertOk()->assertSee('Kirim Minat Waiting List');
        $this->travel(21)->minutes();
        $this->assertStringContainsString('wa.me', $this->get(route('waiting-list.show', $category))->headers->get('Location'));
    }

    public function test_admin_room_lookup_excludes_occupied_maintenance_and_overlapping_bookings(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'availability@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $reserved = Room::firstOrFail();
        $this->post(route('daily-bookings.store', $category), $this->payload())->assertRedirect();
        foreach (['TERISI', 'MAINTENANCE', 'KOSONG'] as $index => $status) {
            $room = Room::create(['number' => '2.0'.$index, 'room_category_id' => $category->id, 'floor' => 2, 'status' => $status]);
        }
        $data = $this->payload();
        $url = route('daily-bookings.admin-rooms', ['category' => $category, 'check_in' => $data['check_in'], 'check_out' => $data['check_out']]);
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs($owner)->getJson($url)->assertOk()->assertJsonCount(1, 'rooms')->assertJsonPath('rooms.0.id', $room->id);
        $booking = DailyBooking::firstOrFail();
        $response = $this->actingAs($owner)->get(route('daily-bookings.admin'))->assertOk();
        $this->assertEqualsCanonicalizing([$reserved->id, $room->id], $response->viewData('bookings')->first()->confirmationRooms->pluck('id')->all());
    }

    public function test_admin_booking_category_choices_only_include_available_daily_rooms(): void
    {
        $available = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'category-availability@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        Room::create(['number' => '1.02', 'room_category_id' => $available->id, 'floor' => 1, 'status' => 'MAINTENANCE']);
        $number = 10;
        foreach (['Full' => ['TERISI', 100000], 'Maintenance' => ['MAINTENANCE', 100000], 'MonthlyOnly' => ['KOSONG', 0], 'TenantOccupied' => ['KOSONG', 100000]] as $name => [$status, $price]) {
            $category = RoomCategory::create(['name' => $name, 'color' => '#174e43', 'daily_price' => $price, 'weekly_price' => 750000, 'monthly_price' => 1600000]);
            $room = Room::create(['number' => '2.' . $number++, 'room_category_id' => $category->id, 'floor' => 2, 'status' => $status]);
            if ($name === 'TenantOccupied') {
                \App\Models\Tenant::create(['room_id' => $room->id, 'name' => 'Penghuni Aktif', 'phone' => '081234567890', 'move_in' => today(), 'next_due' => today()->addMonth(), 'billing_cycle' => 'MONTHLY', 'active' => true]);
            }
        }
        RoomCategory::create(['name' => 'EmptyInventory', 'color' => '#174e43', 'daily_price' => 100000, 'weekly_price' => 0, 'monthly_price' => 0]);
        $full = RoomCategory::where('name', 'Full')->firstOrFail();

        $page = $this->actingAs($owner)->get(route('daily-bookings.admin', ['booking_category' => $full->id]))->assertOk()
            ->assertSee('VIP · 1 kamar · Rp 150.000/malam')
            ->assertDontSee('Full ·')->assertDontSee('Maintenance ·')->assertDontSee('TenantOccupied ·')->assertDontSee('MonthlyOnly ·')->assertDontSee('EmptyInventory ·');
        $this->assertSame([$available->id], $page->viewData('categories')->pluck('id')->all());
        $this->assertSame($available->id, $page->viewData('selectedCategory')->id);
        $this->assertSame(today()->toDateString(), $page->viewData('availabilityDate')->toDateString());
        $this->assertTrue($page->viewData('historyCategories')->contains('id', $full->id));
    }

    public function test_full_categories_stay_hidden_until_hold_expires_or_reserved_nights_end(): void
    {
        $this->travelTo(today()->addHours(10));
        $confirmed = $this->setupInventory();
        $held = RoomCategory::create(['name' => 'Comfort', 'color' => '#174e43', 'daily_price' => 125000, 'weekly_price' => 750000, 'monthly_price' => 1600000]);
        Room::create(['number' => '2.01', 'room_category_id' => $held->id, 'floor' => 2, 'status' => 'KOSONG']);
        $owner = User::create(['name' => 'Owner', 'email' => 'category-holds@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), array_merge($this->payload(0), [
            'room_category_id' => $confirmed->id, 'payment_status' => 'PAID', 'paid_at' => today()->toDateString(), 'method' => 'Cash',
        ]))->assertRedirect();
        $this->post(route('daily-bookings.store', $held), $this->payload(0))->assertRedirect();
        $paidBooking = DailyBooking::where('room_category_id', $confirmed->id)->firstOrFail();
        $heldBooking = DailyBooking::where('room_category_id', $held->id)->firstOrFail();

        $allFull = $this->get(route('daily-bookings.admin'))->assertOk()
            ->assertSee('Tidak ada kamar tersedia')->assertDontSee('name="booking_category"', false)
            ->assertDontSee('id="booking-form"', false)
            ->assertSee($paidBooking->reference)->assertSee($heldBooking->reference);
        $this->assertTrue($allFull->viewData('categories')->isEmpty());
        $this->assertNull($allFull->viewData('selectedCategory'));
        $history = $this->get(route('daily-bookings.admin', ['category' => $held->id]))->assertOk()
            ->assertSee($heldBooking->reference)->assertDontSee($paidBooking->reference)->assertSee('Catat pembayaran');
        $this->assertSame(1, $history->viewData('bookings')->total());
        $this->assertSame([$heldBooking->room_id], $history->viewData('bookings')->first()->confirmationRooms->pluck('id')->all());

        $this->patch(route('daily-bookings.check-out', $paidBooking))->assertRedirect();
        $this->get(route('daily-bookings.admin'))->assertViewHas('categories', fn ($categories) => $categories->isEmpty());
        $this->travel(21)->minutes();
        $page = $this->get(route('daily-bookings.admin', ['booking_category' => $confirmed->id]))->assertOk()
            ->assertSee('Comfort · 1 kamar · Rp 125.000/malam')->assertDontSee('VIP · 1 kamar');
        $this->assertSame([$held->id], $page->viewData('categories')->pluck('id')->all());

        // Rebooking the released room hides it again; cancellation releases it immediately.
        $this->post(route('daily-bookings.store', $held), $this->payload(0))->assertRedirect();
        $newHold = DailyBooking::where('room_category_id', $held->id)->latest('id')->firstOrFail();
        $this->get(route('daily-bookings.admin'))->assertViewHas('categories', fn ($categories) => $categories->isEmpty());
        $this->patch(route('daily-bookings.cancel', $newHold))->assertRedirect();
        $this->get(route('daily-bookings.admin'))->assertViewHas('categories', fn ($categories) => $categories->pluck('id')->all() === [$held->id]);

        $futureDate = $paidBooking->check_out->toDateString();
        $future = $this->get(route('daily-bookings.admin', ['availability_date' => $futureDate, 'booking_category' => $confirmed->id]))->assertOk();
        $this->assertEqualsCanonicalizing([$confirmed->id, $held->id], $future->viewData('categories')->pluck('id')->all());
        $this->assertSame($confirmed->id, $future->viewData('selectedCategory')->id);
        $this->assertSame($futureDate, $future->viewData('availabilityDate')->toDateString());
        $future->assertSee('data-initial-month="' . $paidBooking->check_out->format('Y-m') . '"', false);
    }

    public function test_future_booking_only_hides_category_for_overlapping_availability_date(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'category-future@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $this->post(route('daily-bookings.store', $category), $this->payload(2))->assertRedirect();
        $this->actingAs($owner)->get(route('daily-bookings.admin'))->assertOk()
            ->assertViewHas('categories', fn ($categories) => $categories->pluck('id')->all() === [$category->id]);
        $this->get(route('daily-bookings.admin', ['availability_date' => today()->addDays(2)->toDateString()]))->assertOk()
            ->assertViewHas('categories', fn ($categories) => $categories->isEmpty());
        $this->get(route('daily-bookings.admin', ['availability_date' => today()->addDays(4)->toDateString()]))->assertOk()
            ->assertViewHas('categories', fn ($categories) => $categories->pluck('id')->all() === [$category->id]);
        $this->getJson(route('daily-bookings.admin', ['availability_date' => today()->subDay()->toDateString()]))->assertUnprocessable()->assertJsonValidationErrors('availability_date');
    }

    public function test_paid_walkin_automatically_appears_in_rooms_guests_and_consolidated_payments(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'integration@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $data = array_merge($this->payload(0), [
            'room_category_id' => $category->id, 'payment_status' => 'PAID',
            'paid_at' => today()->toDateString(), 'method' => 'Cash',
        ]);
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), $data)->assertRedirect();
        $booking = DailyBooking::firstOrFail();
        $this->assertNotNull($booking->checked_in_at);
        $this->assertSame('Check-in otomatis', $booking->operationalStayState());
        $response = $this->get(route('dashboard', ['tab'=>'tenants']))->assertOk()->assertSee($booking->reference);
        $this->assertSame($booking->id, $response->viewData('dailyGuests')->first()->id);
        $this->assertSame('TERISI', $response->viewData('rooms')->first()->operational_status);
        $this->assertCount(0, $response->viewData('monthlyAvailableIds'));
        $this->get(route('dashboard', ['tab'=>'payments']))->assertOk()
            ->assertSee('Riwayat Pembayaran Bulanan')->assertSee('Riwayat Pembayaran Harian/Mingguan')
            ->assertSee($booking->reference)->assertViewHas('income', 300000.0);
        $this->assertDatabaseCount('daily_booking_payments', 1);
        $this->assertDatabaseCount('payments', 0);
        $this->patch(route('daily-bookings.check-out', $booking))->assertRedirect();
        $this->assertSame('Check-out', $booking->fresh()->operationalStayState());
        $this->post(route('daily-bookings.admin-store'), $data)->assertSessionHasErrors('room_id');
        $this->travel(2)->days();
        $this->assertSame('KOSONG', $this->get(route('dashboard'))->assertOk()->viewData('rooms')->first()->operational_status);
        $this->getJson(route('daily-bookings.admin-rooms', ['category'=>$category,'check_in'=>today()->toDateString(),'check_out'=>today()->addDay()->toDateString()]))->assertOk()->assertJsonCount(1, 'rooms');
    }

    public function test_advance_payment_activates_on_arrival_date_without_second_payment(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'advance@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), array_merge($this->payload(), [
            'room_category_id' => $category->id, 'payment_status' => 'PAID',
            'paid_at' => today()->toDateString(), 'method' => 'Transfer',
        ]))->assertRedirect();
        $booking = DailyBooking::firstOrFail();
        $this->assertNull($booking->checked_in_at);
        $this->assertSame('Lunas · Menunggu tanggal masuk', $booking->operationalStayState());
        $this->travel(2)->days();
        $this->assertSame('Check-in otomatis', $booking->fresh()->operationalStayState());
        $this->assertSame('TERISI', $this->get(route('dashboard'))->assertOk()->viewData('rooms')->first()->operational_status);
        $this->patch(route('daily-bookings.check-out', $booking))->assertRedirect();
        $this->assertDatabaseCount('daily_booking_payments', 1);
    }

    public function test_payment_history_splits_cycles_and_keeps_consolidated_income(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name' => 'Owner', 'email' => 'split@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), array_merge($this->payload(0), [
            'room_category_id' => $category->id, 'payment_status' => 'PAID',
            'paid_at' => today()->toDateString(), 'method' => 'Cash',
        ]))->assertRedirect();
        $room = Room::create(['number'=>'2.01','room_category_id'=>$category->id,'floor'=>2,'status'=>'TERISI']);
        $tenant = \App\Models\Tenant::create(['room_id'=>$room->id,'name'=>'Penghuni Uji','phone'=>'081234567890','move_in'=>today(),'next_due'=>today()->addMonth(),'billing_cycle'=>'MONTHLY','active'=>true]);
        foreach (['MONTHLY'=>1000000,'WEEKLY'=>500000,'DAILY'=>100000] as $cycle=>$amount) {
            \App\Models\Payment::create(['tenant_id'=>$tenant->id,'billing_cycle'=>$cycle,'amount'=>$amount,'paid_at'=>today(),'period'=>'Uji '.$cycle,'period_count'=>1,'method'=>'Cash','recorded_by'=>$owner->id,'is_historical'=>false,'coverage_start'=>today(),'coverage_end'=>today()]);
        }
        $response = $this->get(route('dashboard', ['tab'=>'payments']))->assertOk();
        $this->assertSame(1, $response->viewData('payments')->total());
        $this->assertSame(2, $response->viewData('shortPayments')->total());
        $this->assertSame(1, $response->viewData('bookingPayments')->total());
        $this->assertEquals(1900000, $response->viewData('income'));
        $this->assertEquals(1900000, $this->get(route('finance'))->assertOk()->viewData('income'));
    }

    public function test_calendar_status_and_payment_requests_have_independent_limits(): void
    {
        $category = $this->setupInventory();
        $calendar = route('daily-bookings.availability', ['category' => $category, 'month' => today()->format('Y-m')]);
        for ($i = 0; $i < 8; $i++) {
            $this->getJson($calendar)->assertOk();
        }
        // Previously the first three calendar requests could exhaust the POST quota.
        $response = $this->post(route('daily-bookings.store', $category), $this->payload());
        $booking = DailyBooking::firstOrFail();
        $response->assertRedirect(route('daily-bookings.status', $booking->access_token));
        for ($i = 0; $i < 8; $i++) {
            $this->get(route('daily-bookings.status', $booking->access_token))->assertOk();
        }
        $this->post(route('daily-bookings.payment-inquiry', $booking->access_token))->assertRedirect();
        $this->assertSame('PENDING', $booking->fresh()->status);
        $this->assertDatabaseCount('daily_booking_payments', 0);
    }

    public function test_booking_limit_redirects_browser_back_with_input_and_keeps_calendar_working(): void
    {
        $category = $this->setupInventory();
        $url = route('daily-bookings.create', $category);
        for ($i = 0; $i < 6; $i++) {
            $this->from($url)->post(route('daily-bookings.store', $category), ['guest_name' => 'Tamu Uji'])->assertSessionHasErrors('guest_phone');
        }
        $response = $this->from($url)->post(route('daily-bookings.store', $category), $this->payload());
        $response->assertStatus(303)->assertRedirect($url)->assertSessionHasErrors('booking');
        $this->assertEquals('Tamu Uji', session()->getOldInput('guest_name'));
        $this->assertDatabaseCount('daily_bookings', 0);
        $this->get($url)->assertOk()->assertSee('Terlalu banyak percobaan reservasi');
        $this->getJson(route('daily-bookings.availability', ['category' => $category, 'month' => today()->format('Y-m')]))->assertOk();
        $this->postJson(route('daily-bookings.store', $category), $this->payload())->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_payment_limit_returns_to_status_without_marking_booking_paid(): void
    {
        $category = $this->setupInventory();
        $this->post(route('daily-bookings.store', $category), $this->payload())->assertRedirect();
        $booking = DailyBooking::firstOrFail();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('daily-bookings.payment-inquiry', $booking->access_token))->assertRedirect();
        }
        $status = route('daily-bookings.status', $booking->access_token);
        $this->post(route('daily-bookings.payment-inquiry', $booking->access_token))
            ->assertStatus(303)->assertRedirect($status)->assertSessionHasErrors('booking');
        $this->get($status)->assertOk()->assertSee('Terlalu banyak permintaan pembayaran');
        $this->assertSame('PENDING', $booking->fresh()->status);
        $this->assertDatabaseCount('daily_booking_payments', 0);
    }

    private function paidBookingForAmendment(RoomCategory $category, User $owner): DailyBooking
    {
        $this->actingAs($owner)->post(route('daily-bookings.admin-store'), array_merge($this->payload(0), [
            'room_category_id'=>$category->id, 'payment_status'=>'PAID',
            'paid_at'=>today()->toDateString(), 'method'=>'Cash',
        ]))->assertRedirect();
        return DailyBooking::firstOrFail();
    }

    public function test_paid_booking_edit_from_all_menus_updates_the_same_payment_and_finance(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name'=>'Owner','email'=>'edit@example.test','password'=>'secret123','role'=>'OWNER']);
        $booking = $this->paidBookingForAmendment($category, $owner);
        $paymentId = $booking->payment->id;
        $target = Room::create(['number'=>'2.01','room_category_id'=>$category->id,'floor'=>2,'status'=>'KOSONG']);
        foreach (['reservations','tenants','payments'] as $source) {
            $page = $source === 'reservations' ? route('daily-bookings.admin') : route('dashboard', ['tab'=>$source]);
            $edit = route('daily-bookings.admin-edit', ['booking'=>$booking,'source'=>$source]);
            $this->get($page)->assertOk()->assertSee($edit)->assertSee($edit.'#hapus-reservasi');
            $this->get($edit)->assertOk()->assertSee('Edit reservasi harian')->assertSee('Nominal dana yang diterima');
        }
        $this->getJson(route('daily-bookings.admin-edit-rooms', ['booking'=>$booking,'check_in'=>today()->toDateString(),'check_out'=>today()->addDays(2)->toDateString()]))
            ->assertOk()->assertJsonFragment(['id'=>$booking->room_id])->assertJsonFragment(['id'=>$target->id]);
        $data = array_merge($this->payload(0), [
            'guest_name'=>'Tamu Koreksi','room_id'=>$target->id,'nightly_rate'=>180000,
            'paid_amount'=>360000,'paid_at'=>today()->toDateString(),'method'=>'QRIS','source'=>'payments',
        ]);
        $this->patch(route('daily-bookings.admin-update',$booking), $data)->assertSessionHasErrors('paid_amount');
        $this->assertDatabaseHas('daily_booking_payments',['id'=>$paymentId,'amount'=>300000]);
        $data['confirm_payment_adjustment']=1;
        $this->patch(route('daily-bookings.admin-update',$booking), $data)
            ->assertRedirect(route('dashboard',['tab'=>'payments']));
        $this->assertDatabaseCount('daily_booking_payments',1);
        $this->assertDatabaseHas('daily_booking_payments',['id'=>$paymentId,'amount'=>360000,'method'=>'QRIS','recorded_by'=>$owner->id]);
        $this->assertDatabaseHas('daily_bookings',['id'=>$booking->id,'room_id'=>$target->id,'guest_name'=>'Tamu Koreksi','total_amount'=>360000]);
        $this->assertEquals(150000,(float)$category->fresh()->daily_price);
        $this->assertEquals(360000,$this->get(route('finance'))->assertOk()->viewData('income'));
        $dashboard = $this->get(route('dashboard'))->assertOk();
        $this->assertSame('KOSONG',$dashboard->viewData('rooms')->firstWhere('id',$booking->room_id)->operational_status);
        $this->assertSame('TERISI',$dashboard->viewData('rooms')->firstWhere('id',$target->id)->operational_status);
        $this->get(route('daily-bookings.admin'))->assertSee('Tamu Koreksi');
        $this->get(route('dashboard',['tab'=>'tenants']))->assertSee('Tamu Koreksi');
        $this->get(route('dashboard',['tab'=>'payments']))->assertSee('Tamu Koreksi');
        $audit = \App\Models\DailyBookingAmendment::firstOrFail();
        $this->assertSame('UPDATE',$audit->action);
        $this->assertEquals(300000,$audit->before['payment']['amount']);
        $this->assertEquals(360000,$audit->after['payment']['amount']);
        $this->assertArrayNotHasKey('access_token',$audit->before['booking']);
    }

    public function test_paid_booking_cannot_be_edited_to_an_unavailable_room(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name'=>'Owner','email'=>'overlap@example.test','password'=>'secret123','role'=>'OWNER']);
        $booking = $this->paidBookingForAmendment($category, $owner);
        $occupied = Room::create(['number'=>'2.01','room_category_id'=>$category->id,'floor'=>2,'status'=>'TERISI']);
        $data = array_merge($this->payload(0), [
            'room_id'=>$occupied->id,'nightly_rate'=>150000,'paid_amount'=>300000,
            'paid_at'=>today()->toDateString(),'method'=>'Cash',
        ]);
        $this->getJson(route('daily-bookings.admin-edit-rooms',['booking'=>$booking,'check_in'=>$data['check_in'],'check_out'=>$data['check_out']]))
            ->assertOk()->assertJsonCount(1,'rooms')->assertJsonMissing(['id'=>$occupied->id]);
        $this->patch(route('daily-bookings.admin-update',$booking), $data)->assertSessionHasErrors('room_id');
        $this->assertDatabaseHas('daily_bookings',['id'=>$booking->id,'room_id'=>$booking->room_id]);
        $available = Room::create(['number'=>'2.02','room_category_id'=>$category->id,'floor'=>2,'status'=>'KOSONG']);
        $this->post(route('daily-bookings.admin-store'), array_merge($this->payload(0), [
            'room_category_id'=>$category->id,'room_id'=>$available->id,'payment_status'=>'UNPAID',
        ]))->assertRedirect();
        $data['room_id']=$available->id;
        $this->patch(route('daily-bookings.admin-update',$booking), $data)->assertSessionHasErrors('room_id');
        $this->assertDatabaseCount('daily_booking_amendments',0);
        $this->assertDatabaseCount('daily_booking_payments',1);
    }

    public function test_delete_removes_reservation_payment_and_occupancy_from_all_menus_with_audit(): void
    {
        $category = $this->setupInventory();
        $owner = User::create(['name'=>'Owner','email'=>'delete@example.test','password'=>'secret123','role'=>'OWNER']);
        $booking = $this->paidBookingForAmendment($category,$owner);
        $admin = User::create(['name'=>'Admin','email'=>'nonowner@example.test','password'=>'secret123','role'=>'PENJAGA']);
        $this->actingAs($admin)->get(route('daily-bookings.admin-edit',$booking))->assertForbidden();
        $this->patch(route('daily-bookings.admin-update',$booking),[])->assertForbidden();
        $this->delete(route('daily-bookings.admin-destroy',$booking),['confirm_delete'=>1])->assertForbidden();
        $this->actingAs($owner)->delete(route('daily-bookings.admin-destroy',$booking))->assertSessionHasErrors('confirm_delete');
        $this->assertDatabaseCount('daily_bookings',1);
        $this->delete(route('daily-bookings.admin-destroy',$booking),['confirm_delete'=>1,'source'=>'payments'])
            ->assertRedirect(route('dashboard',['tab'=>'payments']));
        $this->assertDatabaseCount('daily_bookings',0);
        $this->assertDatabaseCount('daily_booking_payments',0);
        $this->assertEquals(0,$this->get(route('finance'))->assertOk()->viewData('income'));
        $this->assertSame('KOSONG',$this->get(route('dashboard'))->assertOk()->viewData('rooms')->first()->operational_status);
        $this->get(route('dashboard',['tab'=>'tenants']))->assertViewHas('dailyGuests',fn ($items)=>$items->total()===0);
        $this->get(route('dashboard',['tab'=>'payments']))->assertViewHas('bookingPayments',fn ($items)=>$items->total()===0);
        $this->get(route('daily-bookings.admin'))->assertDontSee($booking->reference);
        $this->get(route('daily-bookings.status',$booking->access_token))->assertNotFound();
        $audit=\App\Models\DailyBookingAmendment::firstOrFail();
        $this->assertSame('DELETE_BOOKING',$audit->action);
        $this->assertEquals(300000,$audit->before['payment']['amount']);
        $this->assertNull($audit->after);
        $this->assertEquals($owner->id,$audit->performed_by);
        $this->post(route('daily-bookings.store',$category),$this->payload(0))->assertRedirect();
        $this->assertDatabaseCount('daily_bookings',1);
    }

    public function test_editing_expired_unpaid_booking_does_not_renew_its_hold_or_create_payment(): void
    {
        $category=$this->setupInventory();
        $owner=User::create(['name'=>'Owner','email'=>'expirededit@example.test','password'=>'secret123','role'=>'OWNER']);
        $this->post(route('daily-bookings.store',$category),$this->payload())->assertRedirect();
        $booking=DailyBooking::firstOrFail();
        $this->travel(21)->minutes();
        $this->actingAs($owner)->patch(route('daily-bookings.admin-update',$booking),array_merge($this->payload(),[
            'room_id'=>$booking->room_id,'nightly_rate'=>175000,'guest_name'=>'Koreksi belum lunas',
        ]))->assertRedirect(route('daily-bookings.admin'));
        $this->assertEquals($booking->hold_expires_at,$booking->fresh()->hold_expires_at);
        $this->assertTrue($booking->fresh()->hold_expires_at->isPast());
        $this->assertDatabaseCount('daily_booking_payments',0);
        $this->assertEquals(350000,(float)$booking->fresh()->total_amount);
    }
}
