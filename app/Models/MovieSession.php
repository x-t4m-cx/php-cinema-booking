<?php

namespace App\Models;

use App\Enums\MovieSessionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;


















#[Fillable(['movie_id', 'hall_id', 'starts_at', 'price', 'status'])]
class MovieSession extends Model
{
    



    public const BUFFER_MINUTES = 20;

    


    public const MIN_LEAD_MINUTES = 15;

    





    public function isFinished(): bool
    {
        return $this->ends_at->isPast();
    }

    


    protected function endsAt(): Attribute
    {
        return Attribute::get(fn (): Carbon => $this->starts_at->copy()
            ->addMinutes((int) $this->movie->duration_minutes));
    }

    


    protected function busyUntil(): Attribute
    {
        return Attribute::get(fn (): Carbon => $this->ends_at->copy()
            ->addMinutes(self::BUFFER_MINUTES));
    }

    




    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'price' => 'decimal:2',
            'status' => MovieSessionStatus::class,
        ];
    }

    




    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    




    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    




    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
