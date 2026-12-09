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
}
