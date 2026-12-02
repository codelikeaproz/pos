<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Station;
use App\Models\User;
use App\Services\StationAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RoleStationArchitectureApiTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('stationScopedRoles')]
    public function test_non_admin_roles_use_their_authenticated_station(UserRole $role): void
    {
        $station = Station::query()->create(['name' => $role->label(), 'location' => 'Campus']);
        $user = User::factory()->create(['role' => $role, 'station_id' => $station->id]);

        $this->assertSame($station->id, app(StationAccessService::class)->stationId($user, 999999));

        Sanctum::actingAs($user);
        $this->getJson('/api/current-user')->assertOk()
            ->assertJsonPath('user.role', $role->value)
            ->assertJsonPath('user.station.id', $station->id);
    }

    #[DataProvider('stationScopedRoles')]
    public function test_non_admin_roles_without_station_never_fall_back_to_global_scope(UserRole $role): void
    {
        $user = User::factory()->create(['role' => $role, 'station_id' => null]);

        try {
            app(StationAccessService::class)->stationId($user, 999999);
            $this->fail('Missing Station must be rejected.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
    }

    public function test_admin_remains_global_without_station(): void
    {
        $admin = User::factory()->admin()->create(['station_id' => null]);

        $this->assertNull(app(StationAccessService::class)->stationId($admin));
        $this->assertSame(123, app(StationAccessService::class)->stationId($admin, 123));
    }

    /** @return array<string, array{UserRole}> */
    public static function stationScopedRoles(): array
    {
        return [
            'manager' => [UserRole::Manager],
            'cashier' => [UserRole::EndUser],
            'accounting' => [UserRole::Accounting],
            'production' => [UserRole::Production],
            'costing' => [UserRole::Costing],
        ];
    }
}
