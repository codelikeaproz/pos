<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\AuditModule;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\Price;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class FinancialAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_and_credit_payment_record_authoritative_amounts_and_station(): void
    {
        [$station, $cashier, $item] = $this->setupStation();
        $customer = Customer::query()->create(['name' => 'Private Customer', 'address' => 'Private Address', 'credit_limit' => '1000.00']);
        foreach (['SALE', 'MISC'] as $type) {
            foreach (['cash', 'credit'] as $method) {
                Sanctum::actingAs($cashier);
                $payload = array_replace($this->checkout($item), ['transactionType' => $type, 'paymentMethod' => $method]);
                if ($type === 'MISC') {
                    $payload += ['miscReferenceNumber' => 'LIQ-123', 'miscPayerName' => 'Private Organization', 'miscDescription' => 'Private Description'];
                }
                if ($method === 'credit') {
                    unset($payload['cashReceived']);
                    $payload['customerId'] = $customer->id;
                }
                if ($type === 'SALE' && $method === 'cash') {
                    $payload += ['customerCount' => 1, 'seniorCount' => 1, 'seniorName' => 'Private Senior', 'seniorIdNumber' => 'SECRET-SENIOR-ID'];
                }
                $sale = $this->postJson('/api/pos/checkout', $payload)->assertCreated()->json('order');
                $audit = AuditLog::query()->where('event_key', 'sale:'.$sale['id'])->sole();
                $this->assertSame($type === 'MISC' ? AuditModule::MiscOrders : AuditModule::Pos, $audit->module);
                $this->assertSame(AuditAction::Completed, $audit->action);
                $this->assertSame($station->id, $audit->station_id);
                $this->assertSame($cashier->id, $audit->user_id);
                $this->assertSame($sale['orNumber'], $audit->reference_number);
                $this->assertNull($audit->old_values);
                $this->assertSame($method, $audit->new_values['payment_method']);
                $this->assertSame($sale['totalAmount'], $audit->new_values['total_amount']);
                $this->assertSame($sale['discountAmount'], $audit->new_values['discount_amount']);
                foreach (['Private', 'SECRET-SENIOR-ID'] as $sensitive) {
                    $this->assertStringNotContainsString($sensitive, $audit->toJson());
                }
                if ($method === 'cash') {
                    $this->assertSame($sale['changeAmount'], $audit->new_values['change_amount']);

                    continue;
                }
                $this->assertSame('75.00', $audit->new_values['outstanding_amount']);
                $this->assertSame($customer->id, $audit->metadata['customer_id']);
                $accounting = User::factory()->accounting()->create(['station_id' => $station->id]);
                Sanctum::actingAs($accounting);
                $url = '/api/credit-orders/'.$sale['id'].'/payments';
                $paidAt = now('Asia/Manila')->format('Y-m-d\TH:i');
                foreach ([['25.00', '75.00', '50.00', 'PARTIALLY_PAID'], ['50.00', '50.00', '0.00', 'PAID']] as [$amount, $before, $after, $status]) {
                    $this->postJson($url, ['amount' => $amount, 'paid_at' => $paidAt, 'description' => 'Private Memo'])->assertCreated();
                    $payment = Order::findOrFail($sale['id'])->creditPayments()->latest('id')->firstOrFail();
                    $event = AuditLog::query()->where('event_key', 'payment:'.$payment->id)->sole();
                    $this->assertSame($accounting->id, $event->user_id);
                    $this->assertSame($cashier->id, $event->metadata['cashier_id']);
                    $this->assertSame($station->id, $event->station_id);
                    $this->assertSame($before, $event->old_values['outstanding_amount']);
                    $this->assertSame($after, $event->new_values['outstanding_amount']);
                    $this->assertSame($status, $event->new_values['status']);
                    $this->assertStringNotContainsString('Private Memo', $event->toJson());
                }
                $this->postJson($url, ['amount' => '1.00', 'paid_at' => $paidAt])->assertConflict();
            }
        }
        $this->assertDatabaseCount('audit_logs', 8);
    }

    public function test_each_void_has_its_own_delta_and_preserves_checkout_actor_and_station(): void
    {
        [$station, $cashier, $item, $stock] = $this->setupStation();
        Sanctum::actingAs($cashier);
        $id = $this->postJson('/api/pos/checkout', $this->checkout($item))->assertCreated()->json('order.id');
        $order = Order::findOrFail($id);
        $line = $order->orderItems()->sole();
        $operator = User::factory()->admin()->create();
        Sanctum::actingAs($operator);
        $cashier->update(['name' => 'Transferred Cashier', 'station_id' => null]);
        $reason = 'Private Void Reason';
        $this->postJson("/api/orders/$id/items/{$line->id}/void", ['quantity' => '1.00', 'reason' => $reason])->assertOk();
        $this->postJson("/api/orders/$id/items/void", ['items' => [['orderItemId' => $line->id, 'quantity' => '1.00']], 'reason' => $reason])->assertOk();
        $this->postJson("/api/orders/$id/void", ['reason' => $reason])->assertOk();
        $this->postJson("/api/orders/$id/void", ['reason' => $reason])->assertConflict();
        $events = AuditLog::query()->where('module', AuditModule::OrTransactions)->orderBy('id')->get();
        $this->assertCount(3, $events);
        $this->assertSame([AuditAction::PartiallyVoided, AuditAction::PartiallyVoided, AuditAction::Voided], $events->pluck('action')->all());
        $this->assertSame(['75.00', '50.00', '25.00'], $events->pluck('old_values.total_amount')->all());
        $this->assertSame(['50.00', '25.00', '0.00'], $events->pluck('new_values.total_amount')->all());
        foreach ($events as $event) {
            $this->assertSame($operator->id, $event->user_id);
            $this->assertSame($cashier->id, $event->metadata['cashier_id']);
            $this->assertSame($station->id, $event->station_id);
            $this->assertSame('25.00', $event->new_values['amount']);
            $this->assertStringNotContainsString($reason, $event->toJson());
        }
        $checkout = AuditLog::query()->where('event_key', 'sale:'.$id)->sole();
        $this->assertNotSame($cashier->name, $checkout->user_name);
        $this->assertSame($station->id, $checkout->actor_station_id);
        $this->assertSame('20.00', $stock->fresh()->quantity);
    }

    public function test_required_audit_failure_rolls_back_sales_payments_voids_and_remittance(): void
    {
        [$station, $cashier, $item, $stock] = $this->setupStation();
        $customer = Customer::query()->create(['name' => 'Customer', 'address' => 'CMU', 'credit_limit' => '1000.00']);
        $admin = User::factory()->admin()->create();
        $failedAction = AuditAction::Completed;
        Event::listen('eloquent.creating: '.AuditLog::class, function (AuditLog $log) use (&$failedAction): void {
            if ($log->action === $failedAction) {
                throw new RuntimeException('Forced audit failure');
            }
        });
        Sanctum::actingAs($cashier);
        $cash = $this->checkout($item);
        $credit = array_replace($cash, ['paymentMethod' => 'credit', 'cashReceived' => null, 'customerId' => $customer->id]);
        $misc = ['transactionType' => 'MISC', 'miscReferenceNumber' => 'LIQ-123', 'miscPayerName' => 'CMU'];
        foreach ([$cash, $credit, $cash + $misc, $credit + $misc] as $sale) {
            $this->postJson('/api/pos/checkout', $sale)->assertServerError();
        }
        foreach (['orders', 'order_items', 'inventory_movements', 'audit_logs'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
        $this->assertSame('20.00', $stock->fresh()->quantity);

        $failedAction = null;
        $cashId = $this->postJson('/api/pos/checkout', $cash)->assertCreated()->json('order.id');
        $creditId = $this->postJson('/api/pos/checkout', $credit)->assertCreated()->json('order.id');
        $cashOrder = Order::findOrFail($cashId);
        $line = $cashOrder->orderItems()->sole();
        Sanctum::actingAs($admin);
        $failedAction = AuditAction::PaymentRecorded;
        $this->postJson("/api/credit-orders/$creditId/payments", ['amount' => '10.00', 'paid_at' => '2026-12-01'])->assertServerError();
        $this->assertDatabaseEmpty('credit_payments');
        $failedAction = AuditAction::PartiallyVoided;
        $this->postJson("/api/orders/$cashId/items/{$line->id}/void", ['quantity' => '1.00', 'reason' => 'Correction'])->assertServerError();
        $this->postJson("/api/orders/$cashId/items/void", ['items' => [['orderItemId' => $line->id, 'quantity' => '1.00']], 'reason' => 'Correction'])->assertServerError();
        $failedAction = AuditAction::Voided;
        $this->postJson("/api/orders/$cashId/void", ['reason' => 'Correction'])->assertServerError();
        $this->assertDatabaseEmpty('order_item_voids');
        $this->assertSame('COMPLETED', $cashOrder->fresh()->status);
        $this->assertSame('14.00', $stock->fresh()->quantity);
        $this->assertDatabaseCount('inventory_movements', 2);
        $failedAction = AuditAction::Remitted;
        $this->postJson('/api/sale-remittances', ['order_ids' => [$cashId]])->assertServerError();
        $this->assertNull($cashOrder->fresh()->remitted_at);
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_admin_mixed_station_remittance_preserves_the_batch_scope(): void
    {
        [$first, $cashier, $item] = $this->setupStation();
        $second = Station::query()->create(['name' => 'Second', 'location' => 'CMU']);
        $cashier2 = User::factory()->endUser()->create(['station_id' => $second->id]);
        Price::query()->create(['station_id' => $second->id, 'item_id' => $item->id, 'amount' => '25.00', 'is_active' => true]);
        StationItem::query()->create(['station_id' => $second->id, 'item_id' => $item->id, 'quantity' => '20.00']);
        Sanctum::actingAs($cashier);
        $firstId = $this->postJson('/api/pos/checkout', $this->checkout($item))->assertCreated()->json('order.id');
        Sanctum::actingAs($cashier2);
        $secondId = $this->postJson('/api/pos/checkout', $this->checkout($item))->assertCreated()->json('order.id');
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $first->id]));
        $payload = ['order_ids' => [$secondId, $firstId]];
        $this->postJson('/api/sale-remittances', $payload)->assertNotFound();
        $this->assertDatabaseCount('audit_logs', 2);
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson('/api/sale-remittances', $payload)->assertOk()->assertJsonPath('remitTotal', '150.00');
        $this->postJson('/api/sale-remittances', $payload)->assertConflict();
        $audit = AuditLog::query()->where('event_key', 'remittance:first-order:'.$firstId)->sole();
        $this->assertNull($audit->station_id);
        $this->assertSame([$first->id, $second->id], $audit->metadata['station_ids']);
        $this->assertSame([$firstId, $secondId], $audit->metadata['order_ids']);
        $this->assertSame('150.00', $audit->new_values['cash_amount']);
        $this->assertDatabaseCount('audit_logs', 3);
    }

    private function setupStation(): array
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        $cashier = User::factory()->endUser()->create(['station_id' => $station->id]);
        $item = Item::query()->create(['item_code' => 'ITM-001', 'name' => 'Item', 'units_backup' => 'PACK', 'unit' => '1']);
        Price::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'amount' => '25.00', 'is_active' => true]);
        $stock = StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '20.00']);

        return [$station, $cashier, $item, $stock];
    }

    private function checkout(Item $item): array
    {
        return ['items' => [['itemId' => $item->id, 'quantity' => '3.00', 'expectedUnitPrice' => '25.00']], 'paymentMethod' => 'cash', 'cashReceived' => '100.00'];
    }
}
