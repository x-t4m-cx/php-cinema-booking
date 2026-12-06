<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServiceRequest;
use App\Http\Requests\UpdateServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Service::class);

        return view('services.index', [
            'services' => Service::query()
                ->withCount('bookingServices')
                ->orderBy('name')
                ->paginate(10),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Service::class);

        return view('services.create', [
            'service' => new Service,
        ]);
    }

    public function store(StoreServiceRequest $request): RedirectResponse
    {
        $this->authorize('create', Service::class);

        $service = Service::create($request->validated());

        return redirect()
            ->route('services.index')
            ->with('status', "Услуга «{$service->name}» добавлена.");
    }

    public function edit(Service $service): View
    {
        $this->authorize('update', $service);

        return view('services.edit', [
            'service' => $service,
        ]);
    }

    public function update(UpdateServiceRequest $request, Service $service): RedirectResponse
    {
        $this->authorize('update', $service);

        $service->update($request->validated());

        return redirect()
            ->route('services.index')
            ->with('status', 'Изменения сохранены.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $this->authorize('delete', $service);

        if ($service->bookingServices()->exists()) {
            throw ValidationException::withMessages([
                'service' => 'Услугу нельзя удалить: она уже входит в бронирования.',
            ]);
        }

        $service->delete();

        return redirect()
            ->route('services.index')
            ->with('status', "Услуга «{$service->name}» удалена.");
    }
}
