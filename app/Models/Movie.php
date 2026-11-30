<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;














#[Fillable(['title', 'description', 'duration_minutes', 'is_active'])]
class Movie extends Model
{
    


    protected function durationLabel(): Attribute
    {
        return Attribute::get(fn (): string => sprintf(
            '%d ч %02d мин',
            intdiv((int) $this->duration_minutes, 60),
            (int) $this->duration_minutes % 60,
        ));
    }

    




    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    




    public function sessions(): HasMany
    {
        return $this->hasMany(MovieSession::class);
    }
}
