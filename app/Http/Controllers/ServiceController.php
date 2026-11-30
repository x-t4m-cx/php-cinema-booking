<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServiceRequest;
use App\Http\Requests\UpdateServiceRequest;
use App\Models\Service;
use App\Services\ServiceCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;




class ServiceController extends Controller
{
    public function __construct(private readonly ServiceCatalog $catalog) {}

    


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

        $service = $this->catalog->create($request->validated());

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

        $this->catalog->update($service, $request->validated());

        return redirect()
            ->route('services.index')
            ->with('status', 'Изменения сохранены.');
    }

    


    public function destroy(Service $service): RedirectResponse
    {
        $this->authorize('delete', $service);

        $this->catalog->delete($service);

        return redirect()
            ->route('services.index')
            ->with('status', "Услуга «{$service->name}» удалена.");
    }
}
