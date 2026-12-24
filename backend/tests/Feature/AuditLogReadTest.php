<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Station;
use App\Models\User;
use App\Services\ReportExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class AuditLogReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_six_roles_and_unassigned_manager_are_checked_on_every_read_path(): void
    {
        $station = $this->station('Gate');
        $id = $this->event(['station_id' => $station->id, 'station_name' => $station->name]);
        $urls = ['/api/audit-logs', "/api/audit-logs/$id", '/api/audit-logs/export'];
        foreach ($urls as $url) {
            $this->getJson($url)->assertUnauthorized();
        }
        foreach ([UserRole::EndUser, UserRole::Accounting, UserRole::Costing, UserRole::Production] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role, 'station_id' => $station->id]));
            foreach ($urls as $url) {
                $this->getJson($url)->assertForbidden();
            }
        }
        Sanctum::actingAs(User::factory()->manager()->create());
        foreach ($urls as $url) {
            $this->getJson($url)->assertConflict();
        }

        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $station->id]));
        $this->getJson('/api/audit-logs')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/audit-logs/$id")->assertOk();
        $this->workbook('/api/audit-logs/export');
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/audit-logs')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson("/api/audit-logs/$id")->assertOk();
        $this->workbook('/api/audit-logs/export');
    }

    public function test_manager_scope_covers_rows_details_counts_filters_and_workbook(): void
    {
        $main = $this->station('Gate');
        $annex = $this->station('Annex');
        $first = User::factory()->manager()->create(['station_id' => $main->id]);
        $second = User::factory()->manager()->create(['station_id' => $annex->id]);
        $local = ['station_id' => $main->id, 'station_name' => 'Historical Gate', 'user_id' => $first->id,
            'user_name' => '=historical manager', 'actor_station_id' => $main->id, 'reference_number' => 'OR#GATE001'];
        $id = $this->event($local);
        $foreign = $this->event(['station_id' => $annex->id, 'station_name' => 'Private Annex', 'reference_number' => 'OR#ANNEX001', 'user_id' => $second->id]);
        $global = $this->event(['module' => 'CUSTOMER_MANAGEMENT', 'action' => 'CREATED', 'actor_station_id' => $main->id]);
        $failed = $this->event(['module' => 'AUTHENTICATION', 'action' => 'LOGIN_FAILED']);
        $transfer = $this->event(['module' => 'USER_MANAGEMENT', 'action' => 'STATION_CHANGED'] + $local);
        $composite = $this->event(['module' => 'USER_MANAGEMENT', 'action' => 'ROLE_CHANGED', 'old_values' => ['station_id' => $annex->id]] + $local);
        $multi = $this->event(['module' => 'SALE_REMITTANCE', 'action' => 'REMITTED', 'metadata' => ['station_ids' => [$main->id, $annex->id]]] + $local);
        $single = $this->event(['module' => 'SALE_REMITTANCE', 'action' => 'REMITTED', 'metadata' => ['station_ids' => [$main->id]]] + $local);

        Sanctum::actingAs($first);
        $this->getJson('/api/audit-logs')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $single)->assertJsonPath('data.1.id', $id)
            ->assertJsonPath('data.1.employee', '=historical manager')->assertJsonPath('data.1.station', 'Historical Gate')
            ->assertJsonCount(1, 'employees')->assertJsonCount(0, 'stations');
        foreach ([$foreign, $global, $failed, $transfer, $composite, $multi] as $denied) {
            $this->getJson("/api/audit-logs/$denied")->assertNotFound();
        }
        foreach (['/api/audit-logs', '/api/audit-logs/export'] as $url) {
            $this->getJson($url.'?station_id='.$annex->id)->assertNotFound();
        }
        $this->getJson('/api/audit-logs?search=Private%20Annex')->assertOk()->assertJsonPath('meta.total', 0);
        $workbook = $this->workbook('/api/audit-logs/export?search=OR%23GATE001');
        $this->assertStringContainsString('OR#GATE001', $workbook['rows']);
        $this->assertStringContainsString('=historical manager', $workbook['rows']);
        $this->assertStringNotContainsString('<f>', $workbook['rows']);
        $this->assertStringNotContainsString('OR#ANNEX001', $workbook['rows']);
        $this->assertStringContainsString('AUD-'.$id, $workbook['changes']);
        $audit = DB::table('audit_logs')->latest('id')->first();
        $this->assertEquals($main->id, $audit->station_id);
        $metadata = json_decode($audit->metadata, true);
        $this->assertSame(2, $metadata['record_count']);
        $this->assertTrue($metadata['search_applied']);
        $this->assertArrayNotHasKey('search', $metadata);

        Sanctum::actingAs($second);
        $this->getJson('/api/audit-logs')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $foreign);
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/audit-logs')->assertOk()->assertJsonPath('meta.total', 9);
        $this->getJson("/api/audit-logs/$global")->assertOk();
    }

    public function test_manila_window_filters_pagination_and_allowlisted_historical_values(): void
    {
        $first = $this->station('Gate');
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $this->event(['created_at' => '2026-12-23 15:59:59']);
        $inside = $this->event(['created_at' => '2026-12-23 16:00:00', 'station_id' => $first->id, 'user_id' => $admin->id,
            'reference_number' => 'OR#BOUNDARY', 'new_values' => ['payment_method' => 'credit', 'total_amount' => '500.00', 'password' => 'never-disclose'],
            'metadata' => ['original_or' => 'OR#ORIGINAL', 'event_key' => 'never-disclose']]);
        for ($i = 0; $i < 11; $i++) {
            $this->event(['created_at' => '2026-12-24 15:59:59']);
        }
        $this->event(['created_at' => '2026-12-24 16:00:00']);
        $unknown = $this->event(['created_at' => '2026-12-24 16:00:01', 'module' => 'FUTURE_MODULE', 'action' => 'FUTURE_ACTION', 'new_values' => ['name' => 'hidden unknown field']]);
        $date = 'from=2026-12-24&to=2026-12-24';
        $this->getJson("/api/audit-logs?$date")->assertOk()->assertJsonPath('meta.total', 12)->assertJsonCount(10, 'data');
        $this->getJson("/api/audit-logs?$date&page=2")->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.1.id', $inside);
        $this->getJson("/api/audit-logs?$date&category=Transactions&activity=POS:COMPLETED:CREDIT&search=Credit%20Sale&user_id={$admin->id}&station_id={$first->id}")
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.activity', 'Credit Sale')->assertJsonMissingPath('data.0.fields');
        $this->getJson("/api/audit-logs?$date&search=%25")->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/audit-logs?from=2026-12-25&to=2026-12-24')->assertUnprocessable();
        $this->getJson("/api/audit-logs/$inside")->assertOk()
            ->assertJsonFragment(['label' => 'Total Amount', 'before' => null, 'after' => '500.00', 'money' => true])
            ->assertJsonMissingPath('data.new_values')->assertDontSee('never-disclose');
        $this->getJson("/api/audit-logs/$unknown")->assertOk()->assertJsonPath('data.activity', 'Recorded Activity')->assertDontSee('hidden unknown field');
        $workbook = $this->workbook("/api/audit-logs/export?$date&page=2&per_page=10");
        $this->assertStringContainsString('OR#BOUNDARY', $workbook['rows']);
        $this->assertSame(12, substr_count($workbook['rows'], 'AUD-'));
        $this->assertStringContainsString('Total Amount', $workbook['changes']);
        $this->assertStringNotContainsString('never-disclose', $workbook['changes']);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'EXPORT_GENERATED')->count());
    }

    public function test_export_generation_failure_does_not_record_success(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->mock(ReportExportService::class)->shouldReceive('auditLogs')->once()
            ->andThrow(new RuntimeException('Workbook generation unavailable'));

        $this->getJson('/api/audit-logs/export')->assertInternalServerError();
        $this->assertDatabaseMissing('audit_logs', ['action' => 'EXPORT_GENERATED']);
    }

    private function station(string $name): Station
    {
        return Station::create(['name' => $name, 'location' => 'Test']);
    }

    private function event(array $overrides): int
    {
        $values = $overrides + [
            'module' => 'POS', 'action' => 'COMPLETED', 'new_values' => ['payment_method' => 'cash', 'total_amount' => '500.00'],
            'created_at' => now(),
        ];
        foreach (['old_values', 'new_values', 'metadata'] as $key) {
            if (isset($values[$key])) {
                $values[$key] = json_encode($values[$key], JSON_THROW_ON_ERROR);
            }
        }

        return DB::table('audit_logs')->insertGetId($values);
    }

    private function workbook(string $url): array
    {
        $response = $this->getJson($url)->assertOk()->assertDownload();
        $path = $response->baseResponse->getFile()->getPathname();
        $archive = new ZipArchive;
        $this->assertTrue($archive->open($path));
        $this->assertStringContainsString('name="Audit Logs"', $archive->getFromName('xl/workbook.xml'));
        $this->assertStringContainsString('name="Changes"', $archive->getFromName('xl/workbook.xml'));
        $rows = $archive->getFromName('xl/worksheets/sheet1.xml');
        $changes = $archive->getFromName('xl/worksheets/sheet2.xml');
        foreach ([$rows, $changes] as $xml) {
            $this->assertNotFalse(simplexml_load_string($xml));
        }
        $archive->close();
        unlink($path);

        return compact('rows', 'changes');
    }
}
