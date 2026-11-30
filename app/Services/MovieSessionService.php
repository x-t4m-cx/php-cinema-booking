<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\MovieSessionStatus;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\Movie;
use App\Models\MovieSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;








class MovieSessionService
{
    






    public function create(array $data): MovieSession
    {
        $movie = Movie::findOrFail($data['movie_id']);
        $hall = Hall::findOrFail($data['hall_id']);
        $startsAt = $this->startsAt($data['date'], $data['time']);

        $this->ensureStartsInFuture($startsAt);
        $this->ensureMovieCanBeScheduled($movie);
        $this->ensureHallIsOpen($hall);
        $this->ensureSlotIsFree($hall, $movie, $startsAt);

        return MovieSession::create([
            'movie_id' => $movie->id,
            'hall_id' => $hall->id,
            'starts_at' => $startsAt,
            'price' => $data['price'],
            'status' => MovieSessionStatus::Scheduled,
        ]);
    }

    








    public function update(MovieSession $session, array $data): MovieSession
    {
        $movie = Movie::findOrFail($data['movie_id']);
        $hall = Hall::findOrFail($data['hall_id']);
        $startsAt = $this->startsAt($data['date'], $data['time']);

        $this->ensureStartsInFuture($startsAt);
        $this->ensureMovieCanBeScheduled($movie, $session);
        $this->ensureHallIsOpen($hall, $session);
        $this->ensureSlotIsFree($hall, $movie, $startsAt, $session);

        $session->update([
            'movie_id' => $movie->id,
            'hall_id' => $hall->id,
            'starts_at' => $startsAt,
            'price' => $data['price'],
        ]);

        return $session;
    }

    





    public function cancel(MovieSession $session): MovieSession
    {
        if ($session->status === MovieSessionStatus::Cancelled) {
            return $session;
        }

        DB::transaction(function () use ($session): void {
            $session->update(['status' => MovieSessionStatus::Cancelled]);

            $now = now();

            Booking::query()
                ->where('movie_session_id', $session->id)
                ->whereIn('status', [
                    BookingStatus::Pending->value,
                    BookingStatus::Confirmed->value,
                ])
                ->update([
                    'status' => BookingStatus::Cancelled->value,
                    'cancelled_at' => $now,
                    'updated_at' => $now,
                ]);
        });

        return $session;
    }

    







    public function occupiedOn(Hall $hall, Carbon $day, ?MovieSession $ignore = null): Collection
    {
        $from = $day->copy()->startOfDay();
        $to = $from->copy()->addDay();

        return MovieSession::query()
            ->with('movie')
            ->where('hall_id', $hall->id)
            ->where('status', '!=', MovieSessionStatus::Cancelled->value)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
            ->where('starts_at', '>=', $from->copy()->subDay())
            ->where('starts_at', '<', $to)
            ->get()
            ->filter(fn (MovieSession $session): bool => $session->busy_until->greaterThan($from))
            ->sortBy('starts_at')
            ->values();
    }

    




    public function scheduleOn(Carbon $date): Collection
    {
        return $this->publicSchedule()
            ->with(['movie', 'hall'])
            ->whereBetween('starts_at', [
                $date->copy()->startOfDay(),
                $date->copy()->endOfDay(),
            ])
            ->orderBy('starts_at')
            ->get();
    }

    




    public function upcomingSchedule(): Collection
    {
        return $this->publicSchedule()
            ->with(['movie', 'hall'])
            ->orderBy('starts_at')
            ->get();
    }

    


    public function hasUpcoming(): bool
    {
        return $this->publicSchedule()->exists();
    }

    





    public function selectableMovies(?int $keepId = null): Collection
    {
        return Movie::query()
            ->where(function ($query) use ($keepId): void {
                $query->where('is_active', true);

                if ($keepId !== null) {
                    $query->orWhereKey($keepId);
                }
            })
            ->orderBy('title')
            ->get();
    }

    





    public function selectableHalls(?int $keepId = null): Collection
    {
        return Hall::query()
            ->where(function ($query) use ($keepId): void {
                $query->where('is_active', true);

                if ($keepId !== null) {
                    $query->orWhereKey($keepId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    


    private function findConflict(Hall $hall, Movie $movie, Carbon $startsAt, ?MovieSession $ignore = null): ?MovieSession
    {
        $busyUntil = $this->busyUntil($movie, $startsAt);

        



        return MovieSession::query()
            ->with('movie')
            ->where('hall_id', $hall->id)
            ->where('status', '!=', MovieSessionStatus::Cancelled->value)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
            ->where('starts_at', '<', $busyUntil)
            ->where('starts_at', '>=', $busyUntil->copy()->subDay())
            ->get()
            ->first(fn (MovieSession $session): bool => $session->busy_until->greaterThan($startsAt));
    }

    




    private function ensureStartsInFuture(Carbon $startsAt): void
    {
        if ($startsAt->greaterThanOrEqualTo(now()->addMinutes(MovieSession::MIN_LEAD_MINUTES))) {
            return;
        }

        throw ValidationException::withMessages([
            'time' => 'Начало сеанса должно быть не раньше, чем через '
                .MovieSession::MIN_LEAD_MINUTES.' минут.',
        ]);
    }

    


    private function ensureMovieCanBeScheduled(Movie $movie, ?MovieSession $session = null): void
    {
        if ($movie->is_active || ($session !== null && $session->movie_id === $movie->id)) {
            return;
        }

        throw ValidationException::withMessages([
            'movie_id' => "Фильм «{$movie->title}» снят с показа: новые сеансы на него создать нельзя.",
        ]);
    }

    


    private function ensureHallIsOpen(Hall $hall, ?MovieSession $session = null): void
    {
        if ($hall->is_active || ($session !== null && $session->hall_id === $hall->id)) {
            return;
        }

        throw ValidationException::withMessages([
            'hall_id' => "Зал «{$hall->name}» закрыт: новые сеансы в нём создать нельзя.",
        ]);
    }

    


    private function ensureSlotIsFree(Hall $hall, Movie $movie, Carbon $startsAt, ?MovieSession $ignore = null): void
    {
        $conflict = $this->findConflict($hall, $movie, $startsAt, $ignore);

        if ($conflict === null) {
            return;
        }

        throw ValidationException::withMessages([
            'time' => sprintf(
                'Зал занят: «%s» идёт %s — %s, с учётом буфера %d минут зал освободится %s.',
                $conflict->movie->title,
                $conflict->starts_at->format('d.m H:i'),
                $conflict->ends_at->format('d.m H:i'),
                MovieSession::BUFFER_MINUTES,
                $conflict->busy_until->format('d.m H:i'),
            ),
        ]);
    }

    


    private function publicSchedule(): Builder
    {
        return MovieSession::query()
            ->where('status', MovieSessionStatus::Scheduled->value)
            ->where('starts_at', '>=', now());
    }

    


    private function startsAt(string $date, string $time): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i', "{$date} {$time}", config('app.timezone'));
    }

    


    private function busyUntil(Movie $movie, Carbon $startsAt): Carbon
    {
        return $startsAt->copy()->addMinutes((int) $movie->duration_minutes + MovieSession::BUFFER_MINUTES);
    }
}
