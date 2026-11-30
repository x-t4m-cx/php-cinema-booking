<?php

namespace App\Services;

use App\Models\Service;
use Illuminate\Validation\ValidationException;




class ServiceCatalog
{
    


    public function create(array $data): Service
    {
        return Service::create($data);
    }

    


    public function update(Service $service, array $data): Service
    {
        $service->update($data);

        return $service;
    }

    







    public function delete(Service $service): void
    {
        if ($service->bookingServices()->exists()) {
            throw ValidationException::withMessages([
                'service' => 'Услугу нельзя удалить: она уже входит в бронирования. Измените её название или цену.',
            ]);
        }

        $service->delete();
    }
}
