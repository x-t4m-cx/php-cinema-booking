<?php

namespace App\Models;

 
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;







#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
     
    use HasFactory, Notifiable;

    




    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    


    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    


    public function isManager(): bool
    {
        return $this->role === UserRole::Manager;
    }

    


    public function isBuyer(): bool
    {
        return $this->role === UserRole::Buyer;
    }

    




    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
