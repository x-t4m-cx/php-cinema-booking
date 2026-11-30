<?php

namespace App\Policies;

use App\Models\Seat;
use App\Models\User;







class SeatPolicy
{
    


    public function viewAny(?User $user): bool
    {
        return true;
    }

    


    public function view(?User $user, Seat $seat): bool
    {
        return true;
    }

    


    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    


    public function update(User $user, Seat $seat): bool
    {
        return $user->isAdmin();
    }

    


    public function delete(User $user, Seat $seat): bool
    {
        return $user->isAdmin();
    }
}
