<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\MovieSessionStatus;
use App\Models\Booking;
use App\Models\MovieSession;
use App\Models\Seat;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;








class BookingService
{
    


    public const HOLD_MINUTES = 15;

    








    public function releaseExpired(): int
    {
        $now = now();

        return Booking::query()
            ->where('status', BookingStatus::Pending->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->update([
                'status' => BookingStatus::Expired->value,
                'updated_at' => $now,
            ]);
    }

    








    public function create(
        User $user,
        MovieSession $session,
        array $seatIds,
        array $serviceIds = [],
        array $serviceQuantities = [],
    ): Booking {
        $this->releaseExpired();

        $seatIds = array_values(array_unique(array_map('intval', $seatIds)));
        $quantities = $this->normalizeServiceQuantities($serviceIds, $serviceQuantities);

        return DB::transaction(function () use ($user, $session, $seatIds, $quantities): Booking {
            



            $session = MovieSession::query()->lockForUpdate()->findOrFail($session->id);

            $this->ensureSessionIsBookable($session);

            $seats = $this->loadSeats($session, $seatIds);
            $this->ensureSeatsAreFree($session, $seats);
            $services = $this->loadServices($quantities);

            $booking = Booking::create([
                'user_id' => $user->id,
                'movie_session_id' => $session->id,
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'total_amount' => $this->totalAmount($session, $seats->count(), $services, $quantities),
                'status' => BookingStatus::Pending,
                'expires_at' => now()->addMinutes(self::HOLD_MINUTES),
            ]);

            $booking->seats()->attach($seats->modelKeys());
            $booking->bookingServices()->createMany($this->serviceRows($services, $quantities));

            return $booking->load(['movieSession.movie', 'movieSession.hall', 'seats', 'services']);
        });
    }

    




    public function pay(Booking $booking): Booking
    {
        $this->releaseExpired();
        $booking->refresh();

        if (! $booking->isPending() || $booking->isExpired()) {
            throw ValidationException::withMessages([
                'booking' => 'Оплатить можно только бронь, ожидающую оплаты. '
                    .'Если время удержания истекло, выберите места заново.',
            ]);
        }

        if ($booking->movieSession->status === MovieSessionStatus::Cancelled) {
            throw ValidationException::withMessages([
                'booking' => 'Сеанс отменён кинотеатром: оплата недоступна, бронь снята.',
            ]);
        }

        if (! $booking->movieSession->starts_at->isFuture()) {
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

        if (! $booking->status->isActive() || $booking->isExpired()) {
            throw ValidationException::withMessages([
                'booking' => 'Отменить можно только активную бронь.',
            ]);
        }

        $booking->update([
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        return $booking;
    }

    






    public function seatGrid(MovieSession $session, ?User $viewer = null): array
    {
        $occupied = $this->occupiedSeats($session, $viewer);

        return Seat::query()
            ->where('hall_id', $session->hall_id)
            ->orderBy('row_number')
            ->orderBy('seat_number')
            ->get()
            ->groupBy('row_number')
            ->map(fn (Collection $seats): array => $seats
                ->map(fn (Seat $seat): array => [
                    'seat' => $seat,
                    'state' => $seat->is_active ? ($occupied[$seat->id]['state'] ?? 'free') : 'inactive',
                ])
                ->values()
                ->all())
            ->all();
    }

    




    public function occupiedSeats(MovieSession $session, ?User $viewer = null): array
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
            ->with(['bookingSeats' => fn ($query) => $query->select(['id', 'booking_id', 'seat_id'])])
            ->get(['id', 'user_id', 'status']);

        $occupied = [];

        foreach ($bookings as $booking) {
            $state = $booking->status === BookingStatus::Confirmed ? 'paid' : 'reserved';

            if ($viewer !== null && (int) $booking->user_id === (int) $viewer->id) {
                $state = 'mine';
            }

            foreach ($booking->bookingSeats as $bookingSeat) {
                $occupied[$bookingSeat->seat_id] = [
                    'state' => $state,
                    'user_id' => $booking->user_id,
                ];
            }
        }

        return $occupied;
    }

    


    public function activeHoldFor(?User $user, MovieSession $session): ?Booking
    {
        if ($user === null) {
            return null;
        }

        return Booking::query()
            ->whereBelongsTo($user)
            ->where('movie_session_id', $session->id)
            ->where('status', BookingStatus::Pending->value)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
    }

    




    public function availableServices(): Collection
    {
        return Service::query()
            ->orderBy('name')
            ->get();
    }

    




    public function bookingsFor(User $user): Collection
    {
        return Booking::query()
            ->whereBelongsTo($user)
            ->with(['movieSession.movie', 'movieSession.hall', 'seats', 'services'])
            ->orderByDesc('id')
            ->get();
    }

    


    public function secondsLeft(Booking $booking): int
    {
        if (! $booking->isPending() || $booking->expires_at === null) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($booking->expires_at, false));
    }

    







    private function loadSeats(MovieSession $session, array $seatIds): Collection
    {
        $seats = Seat::query()->whereKey($seatIds)->get()->keyBy('id');

        foreach ($seatIds as $seatId) {
            $seat = $seats->get($seatId);

            if ($seat === null || (int) $seat->hall_id !== (int) $session->hall_id) {
                throw ValidationException::withMessages([
                    'seats' => 'Выбраны места из другого зала. Обновите страницу и попробуйте снова.',
                ]);
            }

            if (! $seat->is_active) {
                throw ValidationException::withMessages([
                    'seats' => "{$seat->label} недоступно: место отключено в зале.",
                ]);
            }
        }

        return $seats;
    }

    




    private function ensureSeatsAreFree(MovieSession $session, Collection $seats): void
    {
        $occupied = $this->occupiedSeats($session);
        $taken = array_values(array_intersect($seats->modelKeys(), array_keys($occupied)));

        if ($taken === []) {
            return;
        }

        $labels = Seat::query()
            ->whereKey($taken)
            ->orderBy('row_number')
            ->orderBy('seat_number')
            ->get()
            ->map(fn (Seat $seat): string => $seat->label)
            ->implode(', ');

        throw ValidationException::withMessages([
            'seats' => "Места уже заняты: {$labels}. Выберите другие.",
        ]);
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
    }

    







    private function loadServices(array $quantities): Collection
    {
        if ($quantities === []) {
            return new Collection;
        }

        $services = Service::query()
            ->whereKey(array_keys($quantities))
            ->get()
            ->keyBy('id');

        foreach (array_keys($quantities) as $serviceId) {
            if (! $services->has($serviceId)) {
                throw ValidationException::withMessages([
                    'services' => 'Выбранная дополнительная услуга не найдена. '
                        .'Обновите страницу и попробуйте снова.',
                ]);
            }
        }

        return $services;
    }

    






    private function normalizeServiceQuantities(array $serviceIds, array $serviceQuantities): array
    {
        $quantities = [];

        foreach ($serviceIds as $serviceId) {
            $serviceId = (int) $serviceId;

            if ($serviceId < 1) {
                continue;
            }

            $quantity = (int) ($serviceQuantities[$serviceId] ?? 1);

            $quantities[$serviceId] = max(1, min(10, $quantity));
        }

        return $quantities;
    }

    






    private function serviceRows(Collection $services, array $quantities): array
    {
        return $services
            ->map(fn (Service $service): array => [
                'service_id' => $service->id,
                'quantity' => $quantities[$service->id],
                'unit_price' => $service->price,
            ])
            ->values()
            ->all();
    }

    





    private function totalAmount(
        MovieSession $session,
        int $seatsCount,
        Collection $services,
        array $quantities,
    ): string {
        $tickets = (float) $session->price * $seatsCount;

        $extras = $services->sum(
            fn (Service $service): float => (float) $service->price * (int) $quantities[$service->id],
        );

        return number_format($tickets + $extras, 2, '.', '');
    }
}
