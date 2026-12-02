<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Station;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Development-only users. Do not use these credentials in production.
 *
 * Admin:    admin@example.com / password
 * Cashier:    operator@example.com / password
 * Accounting: accounting@example.com / password
 * Manager: manager@example.com / password
 * Production: production@example.com / password
 * Costing: costing@example.com / password
 */
class DevelopmentUserSeeder extends Seeder
{
    public function run(): void
    {
        $station = Station::query()->firstOrCreate(['name' => 'Main Gate'], ['location' => 'Central Mindanao University']);
        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'sex' => 'male',
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'accounting@example.com'],
            [
                'name' => 'Accounting Officer',
                'password' => Hash::make('password'),
                'role' => UserRole::Accounting,
                'sex' => 'female',
                'station_id' => $station->id,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'operator@example.com'],
            [
                'name' => 'POS Operator',
                'password' => Hash::make('password'),
                'role' => UserRole::EndUser,
                'sex' => 'male',
                'station_id' => $station->id,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'manager@example.com'],
            ['name' => 'Station Manager', 'password' => Hash::make('password'), 'role' => UserRole::Manager, 'sex' => 'male', 'station_id' => $station->id]
        );

        User::query()->updateOrCreate(
            ['email' => 'production@example.com'],
            ['name' => 'Production User', 'password' => Hash::make('password'), 'role' => UserRole::Production, 'sex' => 'male', 'station_id' => $station->id]
        );

        User::query()->updateOrCreate(
            ['email' => 'costing@example.com'],
            ['name' => 'Costing User', 'password' => Hash::make('password'), 'role' => UserRole::Costing, 'sex' => 'female', 'station_id' => $station->id]
        );
    }
}
