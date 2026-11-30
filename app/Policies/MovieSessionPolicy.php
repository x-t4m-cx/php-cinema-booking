<?php

namespace App\Policies;

use App\Enums\MovieSessionStatus;
use App\Models\MovieSession;
use App\Models\User;







class MovieSessionPolicy
{
    


    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    


    public function view(User $user, MovieSession $session): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    


    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    


    public function update(User $user, MovieSession $session): bool
    {
        return ($user->isAdmin() || $user->isManager())
            && $session->status !== MovieSessionStatus::Cancelled
            && ! $session->isFinished();
    }

    


    public function cancel(User $user, MovieSession $session): bool
    {
        return ($user->isAdmin() || $user->isManager())
            && ! $session->isFinished();
    }
}
