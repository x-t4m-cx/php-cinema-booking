<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\MovieSessionStatus;
use App\Models\Booking;
use App\Models\MovieSession;
use App\Models\Seat;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const HOLD_MINUTES = 15;

    public function releaseExpired(): void
    {
        Booking::query()
            ->where('status', BookingStatus::Pending->value)
            ->where('expires_at', '<=', now())
            ->update([
                'status' => BookingStatus::Expired->value,
                'updated_at' => now(),
            ]);
    }

    public function create(User $user, MovieSession $session, array $seatIds, array $services = []): Booking
    {
        $this->releaseExpired();

        return DB::transaction(function () use ($user, $session, $seatIds, $services): Booking {
            $session = MovieSession::query()->lockForUpdate()->findOrFail($session->id);

            $this->ensureSessionIsBookable($session);

            $seats = $this->findSeats($session, $seatIds);
            $this->ensureSeatsAreFree($session, $seats);

            $serviceRows = $this->prepareServices($services);

            $seatsTotal = (float) $session->price * $seats->count();
            $servicesTotal = array_sum(array_map(
                fn (array $row): float => (float) $row['unit_price'] * $row['quantity'],
                $serviceRows,
            ));

            $booking = Booking::create([
                'user_id' => $user->id,
                'movie_session_id' => $session->id,
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'total_amount' => $seatsTotal + $servicesTotal,
                'status' => BookingStatus::Pending,
                'expires_at' => now()->addMinutes(self::HOLD_MINUTES),
            ]);

            $booking->seats()->attach($seats->modelKeys());
            $booking->bookingServices()->createMany($serviceRows);

            return $booking->load(['movieSession.movie', 'movieSession.hall', 'seats', 'services']);
        });
    }

    public function pay(Booking $booking): Booking
    {
        $this->releaseExpired();
        $booking->refresh();

        if (! $booking->isPending() || $booking->isExpired()) {
            throw ValidationException::withMessages([
                'booking' => 'Оплатить можно только действующую бронь. Если время вышло, выберите места заново.',
            ]);
        }

        $session = $booking->movieSession;

        if ($session->status === MovieSessionStatus::Cancelled) {
            throw ValidationException::withMessages([
                'booking' => 'Сеанс отменён кинотеатром: оплата недоступна.',
            ]);
        }

        if (! $session->starts_at->isFuture()) {
            throw ValidationException::withMessages([
                'booking' => 'Сеанс уже начался: оплата недоступна.',
            ]);
        }

        $booking->update([
            'status' => BookingStatus::Confirmed,
            'paid_at' => now(),
        ]);

        return $booking;
    }

    public function cancel(Booking $booking): Booking
    {
        $this->releaseExpired();
        $booking->refresh();

        if (! $booking->isActive() || $booking->isExpired()) {
            throw ValidationException::withMessages([
                'booking' => 'Отменить можно только активную бронь.',
            ]);
        }

        if (! $booking->movieSession->starts_at->isFuture()) {
            throw ValidationException::withMessages([
                'booking' => 'Вернуть билет можно только до начала сеанса.',
            ]);
        }

        $booking->update([
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        return $booking;
    }

    public function seatGrid(MovieSession $session, User $user): array
    {
        $states = $this->occupiedSeatStates($session, $user);

        return Seat::query()
            ->where('hall_id', $session->hall_id)
            ->orderBy('row_number')
            ->orderBy('seat_number')
            ->get()
            ->groupBy('row_number')
            ->map(fn (Collection $seats): array => $seats
                ->map(fn (Seat $seat): array => [
                    'seat' => $seat,
                    'state' => $seat->is_active ? ($states[$seat->id] ?? 'free') : 'inactive',
                ])
                ->values()
                ->all())
            ->all();
    }

    public function activeHoldFor(User $user, MovieSession $session): ?Booking
    {
        return Booking::query()
            ->where('user_id', $user->id)
            ->where('movie_session_id', $session->id)
            ->where('status', BookingStatus::Pending->value)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
    }

    public function availableServices(): Collection
    {
        return Service::query()->orderBy('name')->get();
    }

    public function bookingsFor(User $user): Collection
    {
        return Booking::query()
            ->where('user_id', $user->id)
            ->with(['movieSession.movie', 'movieSession.hall', 'seats', 'services'])
            ->latest('id')
            ->get();
    }

    public function secondsLeft(Booking $booking): int
    {
        if (! $booking->isPending() || $booking->expires_at === null) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($booking->expires_at, false));
    }

    private function findSeats(MovieSession $session, array $seatIds): Collection
    {
        $seatIds = array_values(array_unique(array_map('intval', $seatIds)));

        $seats = Seat::query()
            ->whereIn('id', $seatIds)
            ->where('hall_id', $session->hall_id)
            ->where('is_active', true)
            ->get();

        if ($seats->count() !== count($seatIds)) {
            throw ValidationException::withMessages([
                'seats' => 'Выбраны недоступные места. Обновите страницу и попробуйте снова.',
            ]);
        }

        return $seats;
    }

    private function ensureSeatsAreFree(MovieSession $session, Collection $seats): void
    {
        $taken = DB::table('booking_seats')
            ->join('bookings', 'bookings.id', '=', 'booking_seats.booking_id')
            ->where('bookings.movie_session_id', $session->id)
            ->whereIn('booking_seats.seat_id', $seats->modelKeys())
            ->where(function ($query): void {
                $query->where('bookings.status', BookingStatus::Confirmed->value)
                    ->orWhere(function ($query): void {
                        $query->where('bookings.status', BookingStatus::Pending->value)
                            ->where('bookings.expires_at', '>', now());
                    });
            })
            ->pluck('booking_seats.seat_id');

        if ($taken->isEmpty()) {
            return;
        }

        $labels = Seat::query()
            ->whereIn('id', $taken)
            ->orderBy('row_number')
            ->orderBy('seat_number')
            ->get()
            ->map(fn (Seat $seat): string => $seat->label)
            ->implode(', ');

        throw ValidationException::withMessages([
            'seats' => "Места уже заняты: {$labels}. Выберите другие.",
        ]);
    }

    private function occupiedSeatStates(MovieSession $session, User $user): array
    {
        $bookings = Booking::query()
            ->where('movie_session_id', $session->id)
            ->where(function ($query): void {
                $query->where('status', BookingStatus::Confirmed->value)
                    ->orWhere(function ($query): void {
                        $query->where('status', BookingStatus::Pending->value)
                            ->where('expires_at', '>', now());
                    });
            })
            ->with('bookingSeats')
            ->get();

        $states = [];

        foreach ($bookings as $booking) {
            $state = $booking->status === BookingStatus::Confirmed ? 'paid' : 'reserved';

            if ((int) $booking->user_id === (int) $user->id) {
                $state = 'mine';
            }

            foreach ($booking->bookingSeats as $bookingSeat) {
                $states[$bookingSeat->seat_id] = $state;
            }
        }

        return $states;
    }

    private function prepareServices(array $services): array
    {
        if ($services === []) {
            return [];
        }

        $models = Service::query()->whereIn('id', array_keys($services))->get()->keyBy('id');
        $rows = [];

        foreach ($services as $serviceId => $quantity) {
            $service = $models->get($serviceId);

            if ($service === null) {
                throw ValidationException::withMessages([
                    'services' => 'Выбранная услуга не найдена. Обновите страницу.',
                ]);
            }

            $rows[] = [
                'service_id' => $service->id,
                'quantity' => max(1, min(10, (int) $quantity)),
                'unit_price' => $service->price,
            ];
        }

        return $rows;
    }

    private function ensureSessionIsBookable(MovieSession $session): void
    {
        if ($session->status === MovieSessionStatus::Cancelled) {
            throw ValidationException::withMessages([
                'seats' => 'Сеанс отменён: бронирование недоступно.',
            ]);
        }

        if (! $session->starts_at->isFuture() || $session->isFinished()) {
            throw ValidationException::withMessages([
                'seats' => 'Сеанс уже начался: бронирование закрыто.',
            ]);
        }

        if (! $session->movie->is_active) {
            throw ValidationException::withMessages([
                'seats' => 'Фильм снят с показа: бронирование недоступно.',
            ]);
        }
    }
}
