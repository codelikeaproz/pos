<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Services\StationAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(StationAccessService $stationAccess): bool
    {
        $stationAccess->authorizeManagedUser($this->user(), $this->route('user'));

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $manager = $this->user()->role === UserRole::Manager;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->route('user')),
            ],
            'password' => ['required_with:password_confirmation', 'nullable', 'string', Password::min(8), 'confirmed'],
            'role' => ['required', Rule::enum(UserRole::class)->only($manager ? UserRole::managerSubordinateRoles() : UserRole::cases())],
            'sex' => ['required', Rule::in(['male', 'female'])],
            'station_id' => $manager ? ['exclude'] : ['nullable', 'required_unless:role,admin', 'integer', 'exists:stations,id'],
        ];
    }
}
