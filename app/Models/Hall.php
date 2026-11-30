<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;















#[Fillable(['name', 'rows_count', 'seats_per_rows', 'is_active'])]
class Hall extends Model
{
    




    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    




    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }

    




    public function sessions(): HasMany
    {
        return $this->hasMany(MovieSession::class);
    }

    




    public function bookings(): HasManyThrough
    {
        return $this->hasManyThrough(Booking::class, MovieSession::class);
    }
}
