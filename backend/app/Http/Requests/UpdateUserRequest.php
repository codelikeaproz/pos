<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->route('user')),
            ],
            'password' => ['nullable', 'string', Password::min(8)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'sex' => ['required', Rule::in(['male', 'female'])],
            'station_id' => ['nullable', 'required_if:role,manager,cashier', 'integer', 'exists:stations,id'],
        ];
    }
}
