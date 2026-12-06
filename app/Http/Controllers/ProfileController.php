<?php

namespace App\Http\Controllers;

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

        $active = $bookings
            ->filter(fn (Booking $booking): bool => $booking->isActive()
                && $booking->movieSession->starts_at->isFuture())
            ->values();

        $history = $bookings
            ->reject(fn (Booking $booking): bool => $booking->isActive()
                && $booking->movieSession->starts_at->isFuture())
            ->values();

        return view('profile.bookings', [
            'active' => $active,
            'history' => $history,
            'paidCount' => $active->filter(fn (Booking $booking): bool => $booking->isConfirmed())->count(),
            'pendingCount' => $active->filter(fn (Booking $booking): bool => $booking->isPending())->count(),
        ]);
    }
}
