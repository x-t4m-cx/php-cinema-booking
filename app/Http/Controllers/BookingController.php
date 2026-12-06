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
            $session->status === MovieSessionStatus::Cancelled
                || ! $session->starts_at->isFuture()
                || ! $session->movie->is_active,
            404,
        );

        $session->loadMissing(['movie', 'hall']);

        $grid = $this->bookings->seatGrid($session);
        $freeCount = 0;
        $hasInactive = false;

        foreach ($grid as $cells) {
            foreach ($cells as $cell) {
                if ($cell['state'] === 'free') {
                    $freeCount++;
                }

                if ($cell['state'] === 'inactive') {
                    $hasInactive = true;
                }
            }
        }

        return view('bookings.create', [
            'session' => $session,
            'grid' => $grid,
            'freeCount' => $freeCount,
            'hasInactive' => $hasInactive,
            'activeHold' => $this->bookings->activeHoldFor($request->user(), $session),
            'services' => $this->bookings->availableServices(),
            'holdMinutes' => BookingService::HOLD_MINUTES,
        ]);
    }

    public function store(StoreBookingRequest $request, MovieSession $session): RedirectResponse
    {
        $validated = $request->validated();
        $quantities = $validated['service_quantities'] ?? [];
        $services = [];

        foreach ($validated['services'] ?? [] as $serviceId) {
            $services[(int) $serviceId] = (int) ($quantities[$serviceId] ?? 1);
        }

        $booking = $this->bookings->create($request->user(), $session, $validated['seats'], $services);

        return redirect()
            ->route('bookings.show', $booking)
            ->with('status', 'Места удерживаются за вами '.BookingService::HOLD_MINUTES.' минут. Оплатите бронь, чтобы сохранить их.');
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $this->bookings->releaseExpired();

        $booking->refresh()->loadMissing(['movieSession.movie', 'movieSession.hall', 'seats', 'services']);

        return view('bookings.show', [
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
            ->with('status', 'Оплата прошла: билеты сохранены в личном кабинете.');
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        $this->bookings->cancel($booking);

        return redirect()
            ->route('profile.index')
            ->with('status', 'Бронь отменена: места снова свободны.');
    }
}
