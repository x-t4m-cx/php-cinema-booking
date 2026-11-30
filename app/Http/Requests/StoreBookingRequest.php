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
            'service_quantities' => 'количество услуг',
            'service_quantities.*' => 'количество услуги',
        ];
    }

    


    public function messages(): array
    {
        return [
            'seats.required' => 'Выберите хотя бы одно свободное место.',
            'seats.min' => 'Выберите хотя бы одно свободное место.',
            'seats.*.integer' => 'Выбрано некорректное место. Обновите страницу и попробуйте снова.',
            'seats.*.distinct' => 'Нельзя выбрать одно и то же место дважды.',
            'seats.*.exists' => 'Выбранное место не существует. Обновите страницу и попробуйте снова.',
            'services.*.integer' => 'Выбрана некорректная услуга. Обновите страницу и попробуйте снова.',
            'services.*.distinct' => 'Нельзя выбрать одну и ту же услугу дважды.',
            'services.*.exists' => 'Выбранная услуга не найдена. Обновите страницу и попробуйте снова.',
            'service_quantities.*.integer' => 'Количество услуги должно быть целым числом.',
            'service_quantities.*.min' => 'Количество услуги должно быть не меньше одной.',
            'service_quantities.*.max' => 'Слишком много услуг одного вида: не больше 10 штук.',
        ];
    }
}
