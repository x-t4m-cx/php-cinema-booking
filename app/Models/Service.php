<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
















#[Fillable(['name', 'description', 'price'])]
class Service extends Model
{
    




    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    




    public function bookingServices(): HasMany
    {
        return $this->hasMany(BookingService::class);
    }
}
