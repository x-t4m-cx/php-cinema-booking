<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    


    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('services', 'name')->ignore($this->route('service')),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
        ];
    }

    


    public function attributes(): array
    {
        return [
            'name' => 'название',
            'description' => 'описание',
            'price' => 'цена',
        ];
    }

    


    public function messages(): array
    {
        return [
            'name.unique' => 'Услуга с таким названием уже есть в каталоге.',
            'price.min' => 'Цена не может быть отрицательной.',
        ];
    }
}
