<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    


    public function rules(): array
    {
        return [
            'role' => [
                'required',
                Rule::in(array_map(fn (UserRole $role): string => $role->value, UserRole::assignable())),
            ],
        ];
    }

    


    public function attributes(): array
    {
        return [
            'role' => 'роль',
        ];
    }

    


    public function messages(): array
    {
        return [
            'role.in' => 'Можно назначить только роль менеджера или покупателя.',
        ];
    }
}
