<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'seats' => ['required', 'array', 'min:1'],
            'seats.*' => ['integer', 'distinct', Rule::exists('seats', 'id')],

            'services' => ['nullable', 'array'],
            'services.*' => ['integer', 'distinct', Rule::exists('services', 'id')],
            'service_quantities' => ['nullable', 'array'],
            'service_quantities.*' => ['integer', 'min:1', 'max:10'],
        ];
    }

    public function attributes(): array
    {
        return [
            'seats' => 'места',
            'seats.*' => 'место',
            'services' => 'дополнительные услуги',
            'services.*' => 'дополнительная услуга',
            'service_quantities.*' => 'количество услуги',
        ];
    }

    public function messages(): array
    {
        return [
            'seats.required' => 'Выберите хотя бы одно свободное место.',
            'seats.min' => 'Выберите хотя бы одно свободное место.',
            'seats.*.distinct' => 'Нельзя выбрать одно и то же место дважды.',
            'seats.*.exists' => 'Выбранное место не существует. Обновите страницу.',
            'services.*.exists' => 'Выбранная услуга не найдена. Обновите страницу.',
            'service_quantities.*.max' => 'Не больше 10 штук одной услуги.',
        ];
    }
}
