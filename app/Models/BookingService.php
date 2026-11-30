<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;


















#[Fillable(['booking_id', 'service_id', 'quantity', 'unit_price'])]
class BookingService extends Model
{
    




    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
        ];
    }

    




    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    




    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    


    protected function lineTotal(): Attribute
    {
        return Attribute::get(fn (): float => (float) $this->unit_price * (int) $this->quantity);
    }
}
