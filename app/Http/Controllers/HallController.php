<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHallRequest;
use App\Http\Requests\UpdateHallRequest;
use App\Models\Hall;
use App\Services\HallService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HallController extends Controller
{
    public function __construct(private readonly HallService $halls) {}

    public function index(): View
    {
        return view('halls.index', [
            'halls' => Hall::query()
                ->withCount(['seats', 'sessions'])
                ->orderBy('name')
                ->paginate(10),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Hall::class);

        return view('halls.create', [
            'hall' => new Hall,
        ]);
    }

    public function store(StoreHallRequest $request): RedirectResponse
    {
        $this->authorize('create', Hall::class);

        $hall = $this->halls->create($request->validated());

        return redirect()
            ->route('halls.show', $hall)
            ->with('status', "Зал «{$hall->name}» создан, места сгенерированы.");
    }

    public function show(Hall $hall): View
    {
        return view('halls.show', [
            'hall' => $hall->loadCount('sessions'),
            'grid' => $this->halls->seatGrid($hall),
            'stats' => $this->halls->seatStats($hall),
        ]);
    }


    public function edit(Hall $hall): View
    {
        $this->authorize('update', $hall);

        return view('halls.edit', [
            'hall' => $hall,
        ]);
    }

    public function update(UpdateHallRequest $request, Hall $hall): RedirectResponse
    {
        $this->authorize('update', $hall);

        $this->halls->update($hall, $request->validated());

        return redirect()
            ->route('halls.show', $hall)
            ->with('status', 'Зал обновлён, сетка мест синхронизирована.');
    }

    public function destroy(Hall $hall): RedirectResponse
    {
        $this->authorize('delete', $hall);

        $this->halls->delete($hall);

        return redirect()
            ->route('halls.index')
            ->with('status', "Зал «{$hall->name}» удалён.");
    }
}
