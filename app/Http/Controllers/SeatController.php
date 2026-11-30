<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSeatRequest;
use App\Http\Requests\UpdateSeatRequest;
use App\Models\Hall;
use App\Models\Seat;
use App\Services\SeatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SeatController extends Controller
{
    public function __construct(private readonly SeatService $seats) {}

    


    public function create(Hall $hall): View
    {
        $this->authorize('create', Seat::class);

        return view('seats.create', [
            'hall' => $hall,
            'seat' => new Seat(['hall_id' => $hall->id, 'is_active' => true]),
        ]);
    }

    


    public function store(StoreSeatRequest $request, Hall $hall): RedirectResponse
    {
        $this->authorize('create', Seat::class);

        $seat = $this->seats->create($hall, $request->validated());

        return redirect()
            ->route('seats.show', $seat)
            ->with('status', "Место добавлено: {$seat->label}.");
    }

    


    public function show(Seat $seat): View
    {
        return view('seats.show', [
            'seat' => $seat->load(['hall', 'bookingSeats.booking.movieSession.movie']),
        ]);
    }

    


    public function edit(Seat $seat): View
    {
        $this->authorize('update', $seat);

        return view('seats.edit', [
            'hall' => $seat->hall,
            'seat' => $seat,
        ]);
    }

    


    public function update(UpdateSeatRequest $request, Seat $seat): RedirectResponse
    {
        $this->authorize('update', $seat);

        $this->seats->update($seat, $request->validated());

        return redirect()
            ->route('seats.show', $seat)
            ->with('status', 'Место обновлено.');
    }

    


    public function destroy(Seat $seat): RedirectResponse
    {
        $this->authorize('delete', $seat);

        $hall = $seat->hall;

        $this->seats->delete($seat);

        return redirect()
            ->route('halls.show', $hall)
            ->with('status', 'Место удалено из зала.');
    }
}
