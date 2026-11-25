<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Laravel\Sanctum\Sanctum;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class ReportExcelExportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_export_is_admin_only_and_contains_every_filtered_order(): void
    {
        $this->getJson('/api/reports/sales/export?period=today')->assertUnauthorized();
        $cashier = User::factory()->endUser()->create();
        Sanctum::actingAs($cashier);
        $this->get('/api/reports/sales/export?period=today')->assertForbidden();

        Date::setTestNow('2026-10-22 04:00:00 UTC');
        $station = Station::query()->create(['name' => 'Main Gate', 'location' => 'Main']);
        $other = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $customer = Customer::query()->create(['name' => 'Excel Customer', 'address' => 'Musuan']);
        foreach (range(1, 25) as $number) {
            $this->order($station, $cashier, "ORDER-{$number}", 'cash', '10.00', '1.00', $customer);
        }
        $this->order($station, $cashier, 'CREDIT', 'credit', '50.00', '0.00', $customer);
        $this->order($other, $cashier, 'OTHER', 'cash', '100.00');
        $before = [Order::query()->count(), InventoryMovement::query()->count()];
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->get("/api/reports/sales/export?period=today&station_id={$station->id}&payment_method=cash&search=Excel&page=1&per_page=10")
            ->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        [$sheet, $rows] = $this->workbook($response->baseResponse->getFile()->getPathname());
        $header = collect($rows)->search(fn ($row) => ($row[0] ?? null) === 'Date');

        $this->assertSame('Sales Report', $sheet);
        $this->assertSame(25, count($rows) - $header - 1);
        $this->assertContains(['Total Sales', 250], $rows);
        $this->assertContains(['Transactions', 25], $rows);
        $this->assertSame('Product Sale', $rows[$header + 1][3]);
        $this->assertSame('Excel Customer', $rows[$header + 1][4]);
        $this->assertSame(10, $rows[$header + 1][10]);
        $this->assertSame($before, [Order::query()->count(), InventoryMovement::query()->count()]);
        Date::setTestNow();
    }

    private function order(Station $station, User $cashier, string $number, string $method, string $total, string $discount = '0.00', ?Customer $customer = null): Order
    {
        return Order::query()->create([
            'order_number' => $number, 'ordered_at' => '2026-10-22 01:00:00', 'station_id' => $station->id,
            'cashier_id' => $cashier->id, 'customer_id' => $customer?->id, 'payment_method' => $method,
            'subtotal_amount' => bcadd($total, $discount, 2), 'discount_amount' => $discount, 'total_amount' => $total,
            'cash_received' => $method === 'cash' ? $total : null, 'change_amount' => $method === 'cash' ? '0.00' : null,
        ]);
    }

    private function workbook(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);
        $sheet = $reader->getSheetIterator()->current();
        $rows = [];
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = array_map(fn ($cell) => $cell->getValue(), $row->getCells());
        }
        $name = $sheet->getName();
        $reader->close();

        return [$name, $rows];
    }
}
