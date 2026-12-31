<?php

namespace Tests\Feature;

use App\Jobs\SendBookingEmail;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketCheckin;
use App\Services\DashboardService;
use App\Support\ServiceException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake([SendBookingEmail::class]);

        $this->event = Event::create([
            'platform_name' => 'Test Club',
            'title' => 'Test Gala',
            'event_date' => now()->addMonth()->toDateString(),
            'currency' => 'LKR',
            'max_tickets_per_customer' => 5,
            'bookings_enabled' => true,
        ]);
        $this->event->ticketCategories()->create(['name' => 'Regular', 'price' => 1000, 'quantity' => 3]);
        $plan = $this->event->seatingPlans()->create(['name' => 'Hall', 'image_path' => 'x.png', 'image_width' => 100, 'image_height' => 100]);
        $this->event->tables()->create([
            'seating_plan_id' => $plan->id,
            'name' => 'T1',
            'capacity' => 12,
            'price' => 4000,
            'shape' => 'circle',
            'x_percent' => 10,
            'y_percent' => 10,
            'width_percent' => 6,
            'height_percent' => 6,
            'is_enabled' => true,
        ]);
    }

    private function verified(string $email = 'a@example.com'): static
    {
        return $this->withSession(['verified_email' => $email, 'verified_at' => now()->timestamp]);
    }

    private function payload(array $over = []): array
    {
        return $over + [
            'type' => 'individual',
            'ticket_category_id' => $this->event->ticketCategories()->first()->id,
            'quantity' => 2,
            'name' => 'Jane Doe',
            'mobile' => '0771234567',
        ];
    }

    public function test_booking_requires_verified_email(): void
    {
        $this->postJson('/api/bookings', $this->payload())->assertStatus(403);
    }

    public function test_price_is_calculated_on_the_server_and_booking_is_pending(): void
    {
        $this->verified()->postJson('/api/bookings', $this->payload(['total' => 1, 'price' => 1]))->assertCreated();

        $b = Booking::first();
        $this->assertSame('pending', $b->status);
        $this->assertEquals(2000, $b->total_amount);
    }

    public function test_ticket_inventory_cannot_go_negative(): void
    {
        $this->verified()->postJson('/api/bookings', $this->payload(['quantity' => 2]))->assertCreated();
        $this->verified('b@example.com')->postJson('/api/bookings', $this->payload(['quantity' => 2]))->assertStatus(409);

        $this->assertSame(1, Booking::count());
    }

    public function test_a_table_cannot_be_reserved_twice_and_is_released_on_rejection(): void
    {
        $table = $this->event->tables()->first();
        $data = ['type' => 'table', 'table_id' => $table->id, 'name' => 'Jane', 'mobile' => '0771234567'];

        $this->verified()->postJson('/api/bookings', $data)->assertCreated();
        $this->verified('b@example.com')->postJson('/api/bookings', $data)->assertStatus(409);

        $booking = Booking::first();
        $this->actingAs(Admin::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'secret-pass-1', 'is_active' => true]), 'admin')
            ->post(route('admin.bookings.reject', $booking), ['reason' => 'No'])->assertRedirect();

        $this->assertNull($booking->fresh()->active_table_id);
        $this->verified('b@example.com')->postJson('/api/bookings', $data)->assertCreated();
    }

    public function test_approval_generates_one_ticket_per_seat_and_cannot_repeat(): void
    {
        $table = $this->event->tables()->first();
        $this->verified()->postJson('/api/bookings', ['type' => 'table', 'table_id' => $table->id, 'name' => 'Jane', 'mobile' => '0771234567'])->assertCreated();
        $booking = Booking::first();

        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'secret-pass-1', 'is_active' => true]);
        $this->actingAs($admin, 'admin')->post(route('admin.bookings.approve', $booking))->assertRedirect();
        $this->actingAs($admin, 'admin')->post(route('admin.bookings.approve', $booking))->assertRedirect();

        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertSame(12, $booking->tickets()->count());
        $this->assertSame(12, $booking->fresh()->quantity);
        $this->assertSame($this->event->ticketCategories()->first()->id, $booking->items()->first()->ticket_category_id);
        $this->assertSame(
            [$this->event->ticketCategories()->first()->id],
            $booking->tickets()->distinct()->pluck('ticket_category_id')->all()
        );
        $category = $this->event->ticketCategories()->first();
        $this->assertSame(12, $category->soldCount());
        $this->assertSame(0, $category->availableCount());
    }

    public function test_table_ticket_count_matches_10_seat_capacity(): void
    {
        $table = $this->event->tables()->first();
        $table->update(['capacity' => 10]);

        $this->verified()->postJson('/api/bookings', [
            'type' => 'table',
            'table_id' => $table->id,
            'name' => 'Jane',
            'mobile' => '0771234567',
        ])->assertCreated();

        $booking = Booking::first();
        $this->assertSame(10, $booking->quantity);

        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'secret-pass-1', 'is_active' => true]);
        $this->actingAs($admin, 'admin')->post(route('admin.bookings.approve', $booking))->assertRedirect();
        $this->assertSame(10, $booking->tickets()->count());
    }

    public function test_individual_tickets_can_be_seated_making_a_table_partial(): void
    {
        $table = $this->event->tables()->first();
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'secret-pass-1', 'is_active' => true]);
        $this->verified()->postJson('/api/bookings', $this->payload(['quantity' => 2]))->assertCreated();
        $booking = Booking::first();

        $this->withoutExceptionHandling()->actingAs($admin, 'admin');
        try {
            $this->post(route('admin.bookings.approve', $booking), ['seats' => [$table->id => 3]]);
            $this->fail('Over-allocation should be rejected.');
        } catch (ServiceException) {
        }
        $this->withExceptionHandling();
        $this->assertSame('pending', $booking->fresh()->status);

        $this->actingAs($admin, 'admin')->post(route('admin.bookings.approve', $booking), ['seats' => [$table->id => 2]])->assertRedirect();
        $this->assertSame(2, $booking->tickets()->where('table_id', $table->id)->count());

        $state = collect($this->getJson('/api/state')->json('tables'))->firstWhere('id', $table->id);
        $this->assertSame('partial', $state['status']);
        $this->assertSame(2, $state['seats_taken']);

        $this->verified('b@example.com')->postJson('/api/bookings', ['type' => 'table', 'table_id' => $table->id, 'name' => 'Bob', 'mobile' => '0771234567'])->assertStatus(409);
    }

    public function test_table_booking_reduces_individual_tickets_available(): void
    {
        $table = $this->event->tables()->first();
        $this->verified()->postJson('/api/bookings', [
            'type' => 'table',
            'table_id' => $table->id,
            'name' => 'Jane',
            'mobile' => '0771234567',
        ])->assertCreated();

        $stats = app(DashboardService::class)->stats($this->event);
        $this->assertSame(12, $stats['table_tickets']);
        $this->assertSame(0, $stats['tickets_available']);
    }

    public function test_main_page_shows_live_ticket_and_table_counts(): void
    {
        $table = $this->event->tables()->first();
        $this->verified()->postJson('/api/bookings', [
            'type' => 'table',
            'table_id' => $table->id,
            'name' => 'Jane',
            'mobile' => '0771234567',
        ])->assertCreated();

        $this->get('/')->assertOk()
            ->assertSee('0 tickets available')
            ->assertSee('0 tables available');
    }

    public function test_main_page_shows_category_ticket_counts(): void
    {
        $this->verified()->postJson('/api/bookings', $this->payload(['quantity' => 2]))->assertCreated();

        $this->get('/')->assertOk()
            ->assertSee('3 total')
            ->assertSee('2 held / sold')
            ->assertSee('1 available');
    }

    public function test_raffle_draw_never_repeats_a_ticket(): void
    {
        $booking = Booking::create([
            'reference' => 'LCG-RAFFLE01',
            'event_id' => $this->event->id,
            'customer_name' => 'Raffle Guest',
            'customer_email' => 'raffle@example.com',
            'customer_mobile' => '0771234567',
            'booking_type' => 'individual',
            'quantity' => 2,
            'total_amount' => 2000,
            'status' => 'approved',
        ]);
        $ticketOne = Ticket::create([
            'booking_id' => $booking->id,
            'ticket_number' => 'LCG-RAFFLE-A',
            'holder_name' => 'One',
            'status' => 'valid',
        ]);
        $ticketTwo = Ticket::create([
            'booking_id' => $booking->id,
            'ticket_number' => 'LCG-RAFFLE-B',
            'holder_name' => 'Two',
            'status' => 'valid',
        ]);

        $admin = Admin::create(['name' => 'Admin', 'email' => 'raffle-admin@test.com', 'password' => 'secret-pass-1', 'is_active' => true]);
        $this->actingAs($admin, 'admin')->postJson(route('admin.raffle.start'), ['scope' => 'all'])->assertOk();

        $first = $this->postJson(route('admin.raffle.draw'))->assertOk()->json('ticket_number');
        $second = $this->postJson(route('admin.raffle.draw'))->assertOk()->json('ticket_number');

        $this->assertContains($first, [$ticketOne->ticket_number, $ticketTwo->ticket_number]);
        $this->assertContains($second, [$ticketOne->ticket_number, $ticketTwo->ticket_number]);
        $this->assertNotSame($first, $second);
        $this->postJson(route('admin.raffle.draw'))->assertStatus(409);
    }

    public function test_checked_in_raffle_only_uses_checked_in_tickets(): void
    {
        $booking = Booking::create([
            'reference' => 'LCG-RAFFLE02',
            'event_id' => $this->event->id,
            'customer_name' => 'Check-in Guest',
            'customer_email' => 'checkin@example.com',
            'customer_mobile' => '0771234567',
            'booking_type' => 'individual',
            'quantity' => 2,
            'total_amount' => 2000,
            'status' => 'approved',
        ]);
        $checkedTicket = Ticket::create([
            'booking_id' => $booking->id,
            'ticket_number' => 'LCG-CHECKED-A',
            'holder_name' => 'Checked',
            'status' => 'valid',
        ]);
        Ticket::create([
            'booking_id' => $booking->id,
            'ticket_number' => 'LCG-CHECKED-B',
            'holder_name' => 'Waiting',
            'status' => 'valid',
        ]);

        $admin = Admin::create(['name' => 'Admin', 'email' => 'checked-raffle@test.com', 'password' => 'secret-pass-1', 'is_active' => true]);
        TicketCheckin::create(['ticket_id' => $checkedTicket->id, 'admin_id' => $admin->id, 'checked_in_at' => now()]);

        $this->actingAs($admin, 'admin')->postJson(route('admin.raffle.start'), ['scope' => 'checked_in'])->assertOk();
        $winner = $this->postJson(route('admin.raffle.draw'))->assertOk()->json('ticket_number');

        $this->assertSame($checkedTicket->ticket_number, $winner);
    }

    public function test_public_raffle_display_tracks_admin_state(): void
    {
        $this->get('/raffle/display')->assertOk()->assertSee('Raffle draw');

        $admin = Admin::create([
            'name' => 'Admin',
            'email' => 'display-raffle@test.com',
            'password' => 'secret-pass-1',
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin')->postJson(route('admin.raffle.start'), ['scope' => 'all'])->assertOk();
        $this->getJson(route('raffle.display.state'))
            ->assertOk()
            ->assertJson(['started' => true, 'scope' => 'all']);

        $this->actingAs($admin, 'admin')->postJson(route('admin.raffle.reset'))->assertOk();
        $this->getJson(route('raffle.display.state'))
            ->assertOk()
            ->assertJson(['started' => true, 'drawn' => 0, 'latest' => null]);

        Cache::forget('raffle.event_'.$this->event->id);
    }

    public function test_admin_area_requires_authentication(): void
    {
        $this->get('/admin/bookings')->assertRedirect(route('admin.login'));
    }
}
