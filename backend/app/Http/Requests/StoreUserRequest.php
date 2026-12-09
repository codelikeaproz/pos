<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Services\StationAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(StationAccessService $stationAccess): bool
    {
        if ($this->user()->role === UserRole::Manager) {
            $stationAccess->stationId($this->user());
        }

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
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
            'role' => ['required', Rule::enum(UserRole::class)->only($manager ? UserRole::managerSubordinateRoles() : UserRole::cases())],
            'sex' => ['required', Rule::in(['male', 'female'])],
            'station_id' => $manager ? ['exclude'] : ['nullable', 'required_unless:role,admin', 'integer', 'exists:stations,id'],
        ];
    }
}
