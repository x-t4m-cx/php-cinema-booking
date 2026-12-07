<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\Movie;
use App\Models\MovieSession;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_a_service(): void
    {
        $this->actingAs(User::factory()->manager()->create());

        $this->get(route('services.index'))->assertOk();
        $this->get(route('services.create'))->assertOk()->assertSee('Новая услуга');

        $this->post(route('services.store'), [
            'name' => 'Попкорн',
            'description' => 'Большое ведро',
            'price' => '350.00',
        ])->assertRedirect(route('services.index'));

        $this->assertDatabaseHas('services', ['name' => 'Попкорн', 'price' => '350.00']);
    }

    public function test_buyer_cannot_manage_services(): void
    {
        $this->actingAs(User::factory()->buyer()->create());

        $this->get(route('services.index'))->assertForbidden();
        $this->get(route('services.create'))->assertForbidden();

        $this->post(route('services.store'), [
            'name' => 'Попкорн',
            'price' => '350.00',
        ])->assertForbidden();
    }

    public function test_manager_can_update_but_cannot_delete_a_service(): void
    {
        $service = Service::create(['name' => 'Попкорн', 'price' => '350.00']);

        $this->actingAs(User::factory()->manager()->create());

        $this->get(route('services.edit', $service))->assertOk()->assertSee('Редактирование услуги');

        $this->put(route('services.update', $service), [
            'name' => 'Попкорн большой',
            'description' => 'Новое описание',
            'price' => '400.00',
        ])->assertRedirect(route('services.index'));

        $this->assertSame('Попкорн большой', $service->fresh()->name);

        $this->delete(route('services.destroy', $service))->assertForbidden();
        $this->assertDatabaseHas('services', ['id' => $service->id]);
    }

    public function test_admin_can_update_and_delete_a_service(): void
    {
        $service = Service::create(['name' => 'Попкорн', 'price' => '350.00']);

        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('services.edit', $service))->assertOk()->assertSee('Редактирование услуги');

        $this->put(route('services.update', $service), [
            'name' => 'Попкорн большой',
            'description' => 'Новое описание',
            'price' => '400.00',
        ])->assertRedirect(route('services.index'));

        $this->assertSame('Попкорн большой', $service->fresh()->name);

        $this->delete(route('services.destroy', $service))->assertRedirect(route('services.index'));
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    public function test_service_used_in_a_booking_cannot_be_deleted(): void
    {
        $service = Service::create(['name' => 'Попкорн', 'price' => '350.00']);

        $movie = Movie::create(['title' => 'Дюна', 'duration_minutes' => 120]);
        $hall = Hall::create(['name' => 'Зал', 'rows_count' => 1, 'seats_per_rows' => 1]);
        $session = MovieSession::create([
            'movie_id' => $movie->id,
            'hall_id' => $hall->id,
            'starts_at' => now()->addDay(),
            'price' => '350.00',
        ]);
        $booking = Booking::create([
            'movie_session_id' => $session->id,
            'customer_name' => 'Гость',
            'customer_email' => 'guest@example.com',
            'total_amount' => '350.00',
            'status' => BookingStatus::Confirmed,
        ]);

        $service->bookingServices()->create([
            'booking_id' => $booking->id,
            'quantity' => 1,
            'unit_price' => $service->price,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('services.destroy', $service))
            ->assertSessionHasErrors('service');

        $this->assertDatabaseHas('services', ['id' => $service->id]);
    }
}
