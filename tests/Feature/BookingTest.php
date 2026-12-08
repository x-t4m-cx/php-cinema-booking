<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\MovieSessionStatus;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\Movie;
use App\Models\MovieSession;
use App\Models\Service;
use App\Models\User;
use App\Services\HallService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-06 12:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function movie(string $title = 'Дюна', bool $active = true): Movie
    {
        return Movie::create([
            'title' => $title,
            'duration_minutes' => 120,
            'is_active' => $active,
        ]);
    }

    private function hall(string $name = 'Красный зал', int $rows = 2, int $seats = 2): Hall
    {
        $hall = Hall::create([
            'name' => $name,
            'rows_count' => $rows,
            'seats_per_rows' => $seats,
        ]);

        app(HallService::class)->createMissingSeats($hall);

        return $hall;
    }

    private function makeSession(
        Movie $movie,
        Hall $hall,
        string $startsAt = '2026-12-10 18:00',
        MovieSessionStatus $status = MovieSessionStatus::Scheduled,
    ): MovieSession {
        return MovieSession::create([
            'movie_id' => $movie->id,
            'hall_id' => $hall->id,
            'starts_at' => Carbon::parse($startsAt),
            'price' => '350.00',
            'status' => $status,
        ]);
    }

    private function makeBooking(
        User $user,
        MovieSession $session,
        array $seatIds,
        BookingStatus $status = BookingStatus::Confirmed,
        ?Carbon $expiresAt = null,
    ): Booking {
        $booking = Booking::create([
            'user_id' => $user->id,
            'movie_session_id' => $session->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'total_amount' => (float) $session->price * count($seatIds),
            'status' => $status,
            'expires_at' => $expiresAt,
            'paid_at' => $status === BookingStatus::Confirmed ? now() : null,
        ]);

        $booking->seats()->attach($seatIds);

        return $booking;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $session = $this->makeSession($this->movie(), $this->hall());

        $this->get(route('bookings.create', $session))->assertRedirect(route('login'));
    }

    public function test_buyer_can_book_several_seats_at_once(): void
    {
        $user = User::factory()->buyer()->create();
        $movie = $this->movie();
        $hall = $this->hall();
        $session = $this->makeSession($movie, $hall);
        $seats = $hall->seats()->orderBy('id')->take(2)->pluck('id')->all();

        $this->actingAs($user)
            ->post(route('bookings.store', $session), ['seats' => $seats])
            ->assertRedirect();

        $booking = Booking::firstOrFail();

        $this->assertSame($user->id, $booking->user_id);
        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame(2, $booking->seats()->count());
        $this->assertSame('700.00', $booking->total_amount);
        $this->assertNotNull($booking->expires_at);
    }

    public function test_second_buyer_cannot_take_the_same_seat(): void
    {
        $first = User::factory()->buyer()->create();
        $second = User::factory()->buyer()->create();
        $session = $this->makeSession($this->movie(), $this->hall());
        $seat = $session->hall->seats()->firstOrFail();

        $this->actingAs($first)
            ->post(route('bookings.store', $session), ['seats' => [$seat->id]])
            ->assertRedirect();

        $this->actingAs($second)
            ->post(route('bookings.store', $session), ['seats' => [$seat->id]])
            ->assertSessionHasErrors('seats');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_services_are_added_to_the_booking_total(): void
    {
        $user = User::factory()->buyer()->create();
        $session = $this->makeSession($this->movie(), $this->hall());
        $seat = $session->hall->seats()->firstOrFail();
        $service = Service::create(['name' => 'Попкорн', 'price' => '100.00']);

        $this->actingAs($user)
            ->post(route('bookings.store', $session), [
                'seats' => [$seat->id],
                'services' => [$service->id],
                'service_quantities' => [$service->id => 2],
            ])
            ->assertRedirect();

        $booking = Booking::firstOrFail();

        $this->assertSame('550.00', $booking->total_amount);
        $this->assertDatabaseHas('booking_services', [
            'booking_id' => $booking->id,
            'service_id' => $service->id,
            'quantity' => 2,
        ]);
    }

    public function test_payment_stub_marks_the_booking_as_paid(): void
    {
        $user = User::factory()->buyer()->create();
        $session = $this->makeSession($this->movie(), $this->hall());
        $seat = $session->hall->seats()->firstOrFail();
        $booking = $this->makeBooking($user, $session, [$seat->id], BookingStatus::Pending, now()->addMinutes(15));

        $this->actingAs($user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Оплатить')
            ->assertDontSee('заглушка');

        $this->post(route('bookings.pay', $booking))
            ->assertRedirect(route('profile.index'));

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->paid_at);
    }

    public function test_profile_shows_upcoming_bookings_and_history(): void
    {
        $user = User::factory()->buyer()->create();
        $hall = $this->hall();
        $future = $this->makeSession($this->movie('Дюна'), $hall);
        $old = $this->makeSession($this->movie('Интерстеллар'), $hall, '2026-12-01 18:00');

        $this->makeBooking($user, $future, [$hall->seats()->firstOrFail()->id]);
        $this->makeBooking($user, $old, [$hall->seats()->skip(1)->firstOrFail()->id], BookingStatus::Cancelled);

        $this->actingAs($user)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee('Предстоящие')
            ->assertSee('Прошедшие и отменённые')
            ->assertSee('Дюна')
            ->assertSee('Интерстеллар');
    }

    public function test_return_before_the_session_frees_the_seats(): void
    {
        $owner = User::factory()->buyer()->create();
        $other = User::factory()->buyer()->create();
        $session = $this->makeSession($this->movie(), $this->hall());
        $seat = $session->hall->seats()->firstOrFail();
        $booking = $this->makeBooking($owner, $session, [$seat->id]);

        $this->actingAs($owner)
            ->post(route('bookings.cancel', $booking))
            ->assertRedirect(route('profile.index'));

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);

        $this->actingAs($other)
            ->post(route('bookings.store', $session), ['seats' => [$seat->id]])
            ->assertRedirect();

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_return_after_the_session_start_is_forbidden(): void
    {
        $user = User::factory()->buyer()->create();
        $session = $this->makeSession($this->movie(), $this->hall(), '2026-12-06 10:00');
        $seat = $session->hall->seats()->firstOrFail();
        $booking = $this->makeBooking($user, $session, [$seat->id]);

        $this->actingAs($user)
            ->post(route('bookings.cancel', $booking))
            ->assertSessionHasErrors('booking');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_cancelled_session_cannot_be_booked(): void
    {
        $user = User::factory()->buyer()->create();
        $hall = $this->hall();
        $session = $this->makeSession($this->movie(), $hall, status: MovieSessionStatus::Cancelled);
        $seat = $hall->seats()->firstOrFail();

        $this->actingAs($user)
            ->get(route('bookings.create', $session))
            ->assertNotFound();

        $this->post(route('bookings.store', $session), ['seats' => [$seat->id]])
            ->assertSessionHasErrors('seats');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_withdrawn_movie_cannot_be_booked(): void
    {
        $user = User::factory()->buyer()->create();
        $hall = $this->hall();
        $session = $this->makeSession($this->movie(active: false), $hall);
        $seat = $hall->seats()->firstOrFail();

        $this->actingAs($user)
            ->get(route('bookings.create', $session))
            ->assertNotFound();

        $this->post(route('bookings.store', $session), ['seats' => [$seat->id]])
            ->assertSessionHasErrors('seats');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_expired_hold_frees_the_seat(): void
    {
        $first = User::factory()->buyer()->create();
        $second = User::factory()->buyer()->create();
        $session = $this->makeSession($this->movie(), $this->hall());
        $seat = $session->hall->seats()->firstOrFail();

        $expired = $this->makeBooking($first, $session, [$seat->id], BookingStatus::Pending, now()->subMinute());

        $this->actingAs($second)
            ->post(route('bookings.store', $session), ['seats' => [$seat->id]])
            ->assertRedirect();

        $this->assertSame(BookingStatus::Expired, $expired->fresh()->status);
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_booking_page_shows_booked_seats_without_paid_status(): void
    {
        $owner = User::factory()->buyer()->create();
        $viewer = User::factory()->buyer()->create();
        $session = $this->makeSession($this->movie(), $this->hall());
        $seat = $session->hall->seats()->firstOrFail();

        $this->makeBooking($owner, $session, [$seat->id]);

        $this->actingAs($viewer)
            ->get(route('bookings.create', $session))
            ->assertOk()
            ->assertSee('выбрано')
            ->assertSee('забронировано')
            ->assertDontSee('оплачено');
    }

    public function test_page_says_when_there_are_no_free_seats(): void
    {
        $owner = User::factory()->buyer()->create();
        $other = User::factory()->buyer()->create();
        $hall = $this->hall('Маленький зал', 1, 1);
        $session = $this->makeSession($this->movie(), $hall);
        $seat = $hall->seats()->firstOrFail();

        $this->makeBooking($owner, $session, [$seat->id]);

        $this->actingAs($other)
            ->get(route('bookings.create', $session))
            ->assertOk()
            ->assertSee('Свободных мест на этот сеанс больше нет.');
    }

    public function test_cancelling_the_session_cancels_its_bookings(): void
    {
        $admin = User::factory()->admin()->create();
        $buyer = User::factory()->buyer()->create();
        $session = $this->makeSession($this->movie(), $this->hall());
        $booking = $this->makeBooking($buyer, $session, [$session->hall->seats()->firstOrFail()->id]);

        $this->actingAs($admin)
            ->patch(route('sessions.cancel', $session))
            ->assertRedirect(route('sessions.index'));

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function test_another_user_cannot_open_or_cancel_someone_elses_booking(): void
    {
        $owner = User::factory()->buyer()->create();
        $other = User::factory()->buyer()->create();
        $session = $this->makeSession($this->movie(), $this->hall());
        $booking = $this->makeBooking($owner, $session, [$session->hall->seats()->firstOrFail()->id]);

        $this->actingAs($other)
            ->get(route('bookings.show', $booking))
            ->assertForbidden();

        $this->post(route('bookings.cancel', $booking))->assertForbidden();
    }
}
