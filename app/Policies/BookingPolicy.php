<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;







class BookingPolicy
{
    


    public function view(User $user, Booking $booking): bool
    {
        return (int) $booking->user_id === (int) $user->id;
    }

    





    public function pay(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }

    


    public function cancel(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking);
    }
}
