<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;












#[Fillable(['booking_id', 'seat_id'])]
class BookingSeat extends Model
{
    




    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    




    public function seat(): BelongsTo
    {
        return $this->belongsTo(Seat::class);
    }
}
