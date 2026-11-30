<?php

namespace App\Http\Controllers;

use App\Enums\MovieSessionStatus;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\View\View;




class ProfileController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    


    public function index(Request $request): View
    {
        $this->bookings->releaseExpired();

        $bookings = $this->bookings->bookingsFor($request->user());
        $isCurrent = fn (Booking $booking): bool => $booking->isActive()
            && ! $booking->movieSession->isFinished()
            && $booking->movieSession->status !== MovieSessionStatus::Cancelled;

        $active = $bookings->filter($isCurrent)->values();
        $history = $bookings->reject($isCurrent)->values();

        return view('profile.bookings', [
            'active' => $active,
            'history' => $history,
            'paidCount' => $active->filter(fn (Booking $booking): bool => $booking->isConfirmed())->count(),
            'reservedCount' => $active->filter(fn (Booking $booking): bool => $booking->isPending())->count(),
            'secondsLeft' => $active->mapWithKeys(
                fn (Booking $booking): array => [$booking->id => $this->bookings->secondsLeft($booking)],
            ),
        ]);
    }
}
