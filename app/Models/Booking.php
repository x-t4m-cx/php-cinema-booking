<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;





























#[Fillable([
    'user_id',
    'movie_session_id',
    'customer_name',
    'customer_email',
    'total_amount',
    'status',
    'expires_at',
    'paid_at',
    'cancelled_at',
])]
class Booking extends Model
{
    




    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'status' => BookingStatus::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    




    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    




    public function movieSession(): BelongsTo
    {
        return $this->belongsTo(MovieSession::class);
    }

    




    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    




    public function seats(): BelongsToMany
    {
        return $this->belongsToMany(Seat::class, 'booking_seats')
            ->withTimestamps()
            ->orderBy('row_number')
            ->orderBy('seat_number');
    }

    




    public function bookingServices(): HasMany
    {
        return $this->hasMany(BookingService::class);
    }

    




    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'booking_services')
            ->withPivot(['quantity', 'unit_price'])
            ->withTimestamps()
            ->orderBy('name');
    }

    


    protected function servicesAmount(): Attribute
    {
        return Attribute::get(fn (): string => number_format(
            $this->services->sum(
                fn (Service $service): float => (float) $service->pivot->unit_price * (int) $service->pivot->quantity,
            ),
            2,
            '.',
            '',
        ));
    }

    





    protected function ticketsAmount(): Attribute
    {
        return Attribute::get(fn (): string => number_format(
            max(0, (float) $this->total_amount - (float) $this->services_amount),
            2,
            '.',
            '',
        ));
    }

    


    public function isPending(): bool
    {
        return $this->status === BookingStatus::Pending;
    }

    


    public function isConfirmed(): bool
    {
        return $this->status === BookingStatus::Confirmed;
    }

    





    public function isExpired(): bool
    {
        if ($this->status === BookingStatus::Expired) {
            return true;
        }

        return $this->status === BookingStatus::Pending
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    


    public function isActive(): bool
    {
        return $this->isConfirmed() || $this->isPending() && ! $this->isExpired();
    }
}
