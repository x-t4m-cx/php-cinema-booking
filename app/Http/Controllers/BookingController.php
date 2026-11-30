<?php

namespace App\Http\Controllers;

use App\Enums\MovieSessionStatus;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\MovieSession;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function create(Request $request, MovieSession $session): View
    {
        $this->bookings->releaseExpired();

        abort_if(
            $session->status === MovieSessionStatus::Cancelled || ! $session->starts_at->isFuture(),
            404,
        );

        $session->loadMissing(['movie', 'hall']);

        return view('bookings.create', [
            'session' => $session,
            'grid' => $this->bookings->seatGrid($session, $request->user()),
            'activeHold' => $this->bookings->activeHoldFor($request->user(), $session),
            'services' => $this->bookings->availableServices(),
            'holdMinutes' => BookingService::HOLD_MINUTES,
        ]);
    }

    public function store(StoreBookingRequest $request, MovieSession $session): RedirectResponse
    {
        $booking = $this->bookings->create(
            $request->user(),
            $session,
            $request->validated('seats'),
            $request->validated('services') ?? [],
            $request->validated('service_quantities') ?? [],
        );

        return redirect()
            ->route('bookings.payment', $booking)
            ->with('status', sprintf(
                'Места забронированы на %d минут. Оплатите бронь, чтобы сохранить их.',
                BookingService::HOLD_MINUTES,
            ));
    }

    public function payment(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $this->bookings->releaseExpired();
        $booking->refresh()->loadMissing(['movieSession.movie', 'movieSession.hall', 'seats', 'services']);

        return view('bookings.payment', [
            'booking' => $booking,
            'secondsLeft' => $this->bookings->secondsLeft($booking),
            'sessionCancelled' => $booking->movieSession->status === MovieSessionStatus::Cancelled,
        ]);
    }

    public function pay(Booking $booking): RedirectResponse
    {
        $this->authorize('pay', $booking);

        $this->bookings->pay($booking);

        return redirect()
            ->route('profile.index')
            ->with('status', 'Оплата прошла: билеты сохранены в профиле.');
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        $this->bookings->cancel($booking);

        return redirect()
            ->route('profile.index')
            ->with('status', 'Бронь отменена: места снова свободны и доступны для покупки.');
    }
}
