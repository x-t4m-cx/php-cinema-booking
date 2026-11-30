<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;















#[Fillable(['hall_id', 'row_number', 'seat_number', 'is_active'])]
class Seat extends Model
{
    


    protected function label(): Attribute
    {
        return Attribute::get(fn (): string => "Ряд {$this->row_number}, место {$this->seat_number}");
    }

    




    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'seat_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    




    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    




    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }
}
