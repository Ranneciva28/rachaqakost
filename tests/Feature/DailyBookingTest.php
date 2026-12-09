<?php

namespace Tests\Feature;

use App\Models\DailyBooking;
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

    public function test_reported_payment_keeps_hold_two_hours_without_marking_paid(): void
    {
        $category = $this->setupInventory();
        $this->post(route('daily-bookings.store', $category), $this->payload());
        $booking = DailyBooking::firstOrFail();
        $response = $this->post(route('daily-bookings.report-payment', $booking->access_token));
        $this->assertStringContainsString('wa.me', $response->headers->get('Location'));
        $booking->refresh();
        $this->assertSame('REPORTED', $booking->status);
        $this->travel(21)->minutes();
        $this->post(route('daily-bookings.store', $category), $this->payload())->assertSessionHasErrors('check_in');
        $this->travel(100)->minutes();
        $this->post(route('daily-bookings.store', $category), $this->payload())->assertRedirect();
    }

    public function test_only_admin_verification_confirms_booking_and_blocks_future_date(): void
    {
        $category = $this->setupInventory();
        $this->post(route('daily-bookings.store', $category), $this->payload());
        $booking = DailyBooking::firstOrFail();
        $this->patch(route('daily-bookings.confirm', $booking), ['room_id' => $booking->room_id])->assertRedirect(route('login'));
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'secret123', 'role' => 'OWNER']);
        $this->actingAs($owner)->patch(route('daily-bookings.confirm', $booking), ['room_id' => $booking->room_id])->assertRedirect();
        $this->assertSame('CONFIRMED', $booking->fresh()->status);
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
}
