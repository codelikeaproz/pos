<?php

namespace Tests\Feature;

use App\Models\TaxSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaxSettingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_tax_configuration_endpoints_are_retired_but_legacy_snapshot_data_is_preserved(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/tax-settings')->assertNotFound();
        $this->putJson('/api/tax-settings', ['taxStatus' => 'VAT_REGISTERED', 'vatRate' => '12.00'])->assertNotFound();
        $this->assertSame('NON_VAT', TaxSetting::query()->findOrFail(1)->tax_status->value);
    }
}
