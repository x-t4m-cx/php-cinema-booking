<?php

namespace App\Policies;

use App\Models\Hall;
use App\Models\User;






class HallPolicy
{
    


    public function viewAny(?User $user): bool
    {
        return true;
    }

    


    public function view(?User $user, Hall $hall): bool
    {
        return true;
    }

    


    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    


    public function update(User $user, Hall $hall): bool
    {
        return $user->isAdmin();
    }

    


    public function delete(User $user, Hall $hall): bool
    {
        return $user->isAdmin();
    }
}
