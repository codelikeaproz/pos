<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Price;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\RefundPayout;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use App\Services\RefundDraftCalculator;
use App\Services\RefundEligibilityService;
use App\Services\RefundNumberService;
use App\Services\RefundRequestFingerprint;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use InvalidArgumentException;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RefundFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_refund_records_have_restrictive_relationships_and_enforce_amounts_and_identity(): void
    {
        [$order, $line, $actor] = $this->sale();
        $refund = $this->recordRefund($order, $line, $actor, '1.00', '50.00');
        $detail = $refund->refundItems()->sole();

        $this->assertTrue($refund->order->is($order));
        $this->assertTrue($refund->station->is($order->station));
        $this->assertTrue($refund->processor->is($actor));
        $this->assertTrue($order->refunds()->sole()->is($refund));
        $this->assertTrue($actor->processedRefunds()->sole()->is($refund));
        $this->assertTrue($order->station->refunds()->sole()->is($refund));
        $this->assertTrue($line->refundItems()->sole()->is($detail));
        $this->assertTrue($detail->refund->is($refund));
        $this->assertTrue($detail->orderItem->is($line));
        $this->assertSame('0.00', $detail->restock_quantity);
        $this->assertSame('50.00', $refund->refund_amount);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $refund->request_fingerprint);
        $this->assertSame([], $refund->getFillable());
        $this->assertSame([], $detail->getFillable());

        $header = collect($refund->getAttributes())->except('id')->all();
        $row = collect($detail->getAttributes())->except('id')->all();
        $this->assertRejected(fn () => DB::table('refunds')->insert(array_replace($header, ['refund_number' => 'REF20261212999991'])));
        $this->assertRejected(fn () => DB::table('refunds')->insert(array_replace($header, ['idempotency_key' => Str::uuid()->toString()])));
        $this->assertRejected(fn () => DB::table('refunds')->where('id', $refund->id)->update(['cash_refund_amount' => '49.99']));
        $this->assertRejected(fn () => DB::table('refunds')->where('id', $refund->id)->update(['processed_by_id' => 999999]));
        $this->assertRejected(fn () => DB::table('refund_items')->insert($row));
        foreach ([['refunded_quantity' => 0], ['restock_quantity' => -1], ['restock_quantity' => '1.01'], ['allocated_discount_amount' => -1], ['refund_amount' => '49.99']] as $change) {
            $this->assertRejected(fn () => DB::table('refund_items')->where('id', $detail->id)->update($change));
        }
        if (DB::getDriverName() === 'sqlite') {
            $this->assertRejected(fn () => DB::table('refund_items')->where('id', $detail->id)->update(['refunded_quantity' => '1.001']));
        }
        $this->assertRejected(fn () => $line->delete());
        $this->assertRejected(fn () => $order->delete());
        $this->assertRejected(fn () => $actor->delete());
        $this->assertRejected(fn () => $refund->delete());
    }

    public function test_voids_multiple_refunds_and_original_price_determine_remaining_eligibility(): void
    {
        [$order, $line, $actor] = $this->sale();
        $service = app(RefundEligibilityService::class);
        $initial = $service->evaluate($actor, $order->id);
        $this->assertSame(1000, $initial['lines'][$line->id]['remaining_quantity']);
        $this->assertSame('NOT_REFUNDED', $initial['refund_status']);

        $line->item->update(['price' => '65.00', 'name' => 'NEW NAME']);
        $order->update(['status' => 'PARTIALLY_VOIDED']);
        $line->voids()->create(['order_id' => $order->id, 'quantity' => '2.00', 'amount' => '100.00', 'reason' => 'Correct sale', 'voided_by_id' => $actor->id, 'voided_at' => now()]);
        $this->recordRefund($order, $line, $actor, '1.50', '75.00');
        $this->recordRefund($order, $line, $actor, '1.50', '75.00');

        $eligibility = $service->evaluate($actor, $order->id);
        $result = $eligibility['lines'][$line->id];
        $this->assertSame(500, $result['remaining_quantity']);
        $this->assertSame(25000, $eligibility['remaining_cents']);
        $this->assertSame(10000, $eligibility['voided_cents']);
        $this->assertSame(15000, $eligibility['previous_refunds_cents']);
        $this->assertSame(5000, $result['historical_unit_price_cents']);
        $this->assertSame('HISTORICAL PRODUCT', $result['item_name']);
        $this->assertContains('partial_void_policy', $eligibility['policy_blocks']);
        $this->assertSame('PARTIALLY_REFUNDED', $eligibility['refund_status']);
        $this->assertSame(6250, $service->previewLine($result, '1.25')['net_cents']);

        $this->recordRefund($order, $line, $actor, '5.00', '250.00');
        $exhausted = $service->evaluate($actor, $order->id);
        $this->assertSame('FULLY_REFUNDED', $exhausted['refund_status']);
        $this->assertFalse($exhausted['technical_eligible']);
        $this->assertSame(0, $exhausted['remaining_cents']);
    }

    public function test_proposed_discount_allocation_uses_stored_subtotals_and_preserves_residual_cents(): void
    {
        [$order, $line, $actor] = $this->sale('3.00', '100.00', '33.33');
        $service = app(RefundEligibilityService::class);
        foreach ([3333, 3333, 3334] as $cents) {
            $this->assertSame($cents, $service->previewLine($service->evaluate($actor, $order->id)['lines'][$line->id], '1')['net_cents']);
            $this->recordRefund($order, $line, $actor, '1', bcdiv((string) $cents, '100', 2));
        }
        $this->assertSame(0, $service->evaluate($actor, $order->id)['remaining_cents']);

        [$order, $first, $actor] = $this->sale('1.25', '100.00', '80.00');
        $order->update(['subtotal_amount' => '200.00', 'discount_amount' => '20.01', 'total_amount' => '179.99', 'senior_count' => 1, 'customer_count' => 2]);
        $second = $first->replicate();
        $second->save();
        $calculated = $service->evaluate($actor, $order->id);
        $this->assertContains('senior_discount_allocation_policy', $calculated['policy_blocks']);
        $this->assertSame(1001, $calculated['lines'][$first->id]['discount_cents']);
        $this->assertSame(1000, $calculated['lines'][$second->id]['discount_cents']);
        $firstSlice = $service->previewLine($calculated['lines'][$first->id], '0.50');
        $this->assertSame(['gross_cents' => 3999, 'discount_cents' => 400, 'net_cents' => 3599], $firstSlice);
        $this->recordRefund($order, $first, $actor, '0.50', '35.99', '4.00');
        $lastSlice = $service->previewLine($service->evaluate($actor, $order->id)['lines'][$first->id], '0.75');
        $this->assertSame(['gross_cents' => 6001, 'discount_cents' => 601, 'net_cents' => 5400], $lastSlice);

        foreach (['0', '-1', '0.001', '1.26'] as $invalidQuantity) {
            try {
                $service->previewLine($calculated['lines'][$first->id], $invalidQuantity);
                $this->fail("Accepted invalid quantity {$invalidQuantity}.");
            } catch (InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

    public function test_historical_credit_review_preserves_recorded_debt_split(): void
    {
        [$order, $line, $actor] = $this->sale(payment: 'credit');
        $eligibility = app(RefundEligibilityService::class);
        $this->assertSame(50000, $eligibility->evaluate($actor, $order->id)['outstanding_cents']);
        $order->creditPayments()->create(['payment_number' => 'PAY-1', 'amount' => '300.00', 'paid_at' => now(), 'recorded_by_id' => $actor->id]);
        $this->assertSame(20000, $eligibility->evaluate($actor, $order->id)['outstanding_cents']);
        $this->historicalRefund($order, $line, $actor, '5.00', '250.00', '200.00');
        $review = $eligibility->evaluate($actor, $order->id);
        $this->assertSame(0, $review['outstanding_cents']);
        $this->assertSame(20000, $review['receivable_reductions_cents']);
        $this->assertSame(5000, $review['pending_payout_cents']);
        $this->assertSame(30000, $review['retained_payments_cents']);
        $this->assertSame('300.00', $order->creditPayments()->sole()->amount);
    }

    public function test_review_is_station_scoped_and_does_not_write_financial_data(): void
    {
        [$order, , $manager] = $this->sale();
        $other = Station::query()->create(['name' => 'Foreign Station', 'location' => 'CMU']);
        $order->cashier->update(['station_id' => $other->id]);
        $service = app(RefundEligibilityService::class);
        $tables = ['orders', 'order_items', 'credit_payments', 'customers', 'prices', 'station_items', 'inventory_movements', 'item_deliveries', 'refunds', 'refund_items', 'refund_sequences', 'official_receipt_sequences'];
        $snapshot = fn () => array_map(fn ($table) => DB::table($table)->get()->toJson(), $tables);
        $before = $snapshot();
        $accounting = User::factory()->accounting()->create(['station_id' => $order->station_id]);
        foreach ([$manager, $accounting, User::factory()->admin()->create()] as $actor) {
            $eligible = $service->evaluate($actor, $order->id);
            $this->assertSame($order->station_id, $eligible['station_id']);
            $this->assertTrue($eligible['technical_eligible']);
            $this->assertContains('processing_disabled', $eligible['policy_blocks']);
            $this->assertSame(0, $eligible['outstanding_cents']);
        }
        $this->assertHttpStatus(404, fn () => $service->evaluate(User::factory()->manager()->create(['station_id' => $other->id]), $order->id));
        $this->assertHttpStatus(404, fn () => $service->evaluate(User::factory()->accounting()->create(['station_id' => $other->id]), $order->id));
        $this->assertHttpStatus(409, fn () => $service->evaluate(User::factory()->accounting()->create(['station_id' => null]), $order->id));
        $this->assertHttpStatus(403, fn () => $service->evaluate($order->cashier, $order->id));
        $this->assertHttpStatus(403, fn () => $service->evaluate(User::factory()->admin()->create(['is_active' => false]), $order->id));
        $this->assertSame($before, $snapshot());
    }

    public function test_refund_review_api_reads_history_without_exposing_request_identity_or_foreign_orders(): void
    {
        [$order, $line, $manager] = $this->sale();
        $refund = $this->recordRefund($order, $line, $manager, '1.00', '50.00');
        $eligibility = "/api/orders/{$order->id}/refund-eligibility";
        $history = "/api/orders/{$order->id}/refunds";
        $detail = "/api/refunds/{$refund->id}";
        $this->getJson($eligibility)->assertUnauthorized();

        Sanctum::actingAs($manager);
        $this->getJson($eligibility)->assertOk()
            ->assertJsonPath('data.refund_status', 'PARTIALLY_REFUNDED')
            ->assertJsonPath('data.remaining_cents', 45000)
            ->assertJsonPath('data.lines.0.order_item_id', $line->id)
            ->assertJsonPath('data.lines.0.remaining_quantity', 900);
        $this->getJson($history)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.refund_number', $refund->refund_number)
            ->assertJsonMissingPath('data.0.request_fingerprint');
        $this->getJson($detail)->assertOk()->assertJsonPath('data.items.0.refunded_quantity', '1.00')
            ->assertJsonMissingPath('data.idempotency_key');
        $this->postJson($history, $this->refundRequest())->assertNotFound();

        $station = Station::query()->create(['name' => 'Other', 'location' => 'CMU']);
        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $station->id]));
        foreach ([$eligibility, $history, $detail] as $route) {
            $this->getJson($route)->assertNotFound();
        }
        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => null]));
        $this->getJson($detail)->assertConflict();
        Sanctum::actingAs($order->cashier);
        $this->getJson($detail)->assertOk();
        $this->postJson($history)->assertForbidden();
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson($detail)->assertOk();

        $this->assertDatabaseCount('refunds', 1);
        $this->assertDatabaseCount('refund_items', 1);
        $this->assertDatabaseCount('refund_sequences', 1);
    }

    public function test_drafts_calculate_full_and_partial_refunds_without_writing(): void
    {
        [$order, $line, $actor] = $this->sale();
        $review = app(RefundEligibilityService::class)->evaluate($actor, $order->id);
        $calculator = app(RefundDraftCalculator::class);
        $full = $calculator->calculate($review, 'FULL', []);
        $this->assertSame(0, $full['receivable_cents']);
        $this->assertSame(50000, $full['cash_component_cents']);
        $this->assertSame('10.00', $full['lines'][0]['refunded_quantity']);
        $this->assertSame('0.00', $full['lines'][0]['restock_quantity']);
        $this->assertContains('processing_disabled', $full['policy_blocks']);

        $selection = ['order_item_id' => $line->id, 'quantity' => '1.25', 'restock_quantity' => '0.50'];
        $partial = $calculator->calculate($review, 'PARTIAL', [$selection]);
        $this->assertSame(6250, $partial['refund_cents']);
        $this->assertSame('0.50', $partial['lines'][0]['restock_quantity']);
        $this->assertSame('HISTORICAL PRODUCT', $partial['lines'][0]['item_name_snapshot']);
        foreach ([
            [],
            [$selection, $selection],
            [array_replace($selection, ['order_item_id' => 99999])],
            [array_replace($selection, ['restock_quantity' => '1.26'])],
            [array_replace($selection, ['restock_quantity' => '-1'])],
            [array_replace($selection, ['restock_quantity' => '0.001'])],
        ] as $invalidSelection) {
            try {
                $calculator->calculate($review, 'PARTIAL', $invalidSelection);
                $this->fail('Invalid item selection was accepted.');
            } catch (InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }

        $this->assertDatabaseEmpty('refunds');
        $this->assertDatabaseEmpty('refund_items');
        $this->assertDatabaseEmpty('refund_sequences');
        $this->assertDatabaseEmpty('inventory_movements');
        $this->assertDatabaseEmpty('credit_payments');
    }

    public function test_policy_boundaries_and_inconsistent_original_amounts_are_explicit(): void
    {
        [$order, , $actor] = $this->sale();
        $service = app(RefundEligibilityService::class);
        $order->update(['remitted_at' => now()]);
        $this->assertContains('remitted_cash_policy', $service->evaluate($actor, $order->id)['policy_blocks']);
        $order->update(['status' => 'VOIDED']);
        $this->assertFalse($service->evaluate($actor, $order->id)['technical_eligible']);
        $order->update(['status' => 'COMPLETED', 'transaction_type' => 'MISC']);
        $this->assertContains('misc_policy', $service->evaluate($actor, $order->id)['policy_blocks']);
        $order->update(['transaction_type' => 'SALE', 'total_amount' => '499.99']);

        $this->expectException(DomainException::class);
        $service->evaluate($actor, $order->id);
    }

    public function test_manila_daily_numbering_is_transactional_and_independent_of_receipts(): void
    {
        $service = app(RefundNumberService::class);
        $time = CarbonImmutable::parse('2026-12-11T16:00:00Z');
        $this->assertSame('REF20261211000001', DB::transaction(fn () => $service->next($time->subSecond())));
        $this->assertSame('REF20261212000001', DB::transaction(fn () => $service->next($time)));
        DB::beginTransaction();
        $this->assertSame('REF20261212000002', $service->next($time));
        DB::rollBack();
        $this->assertSame('REF20261212000002', DB::transaction(fn () => $service->next($time)));
        $this->assertDatabaseEmpty('official_receipt_sequences');
    }

    public function test_fingerprint_binds_the_operation_and_is_independent_of_line_order(): void
    {
        $first = ['quantity' => 500, 'restock_quantity' => 300];
        $second = ['quantity' => 125, 'restock_quantity' => 0];
        $fingerprint = RefundRequestFingerprint::forOperation(10, 20, 'PARTIAL', 'Returned', [1 => $first, 2 => $second]);

        $this->assertSame($fingerprint, RefundRequestFingerprint::forOperation(10, 20, 'PARTIAL', ' Returned ', [2 => $second, 1 => array_reverse($first)]));
        $this->assertNotSame($fingerprint, RefundRequestFingerprint::forOperation(10, 21, 'PARTIAL', 'Returned', [1 => $first, 2 => $second]));
        $this->assertNotSame($fingerprint, RefundRequestFingerprint::forOperation(10, 20, 'PARTIAL', 'Returned', [1 => $first, 2 => ['quantity' => 125, 'restock_quantity' => 25]]));
    }

    public function test_historical_debt_only_refunds_replay_and_limit_collection_without_rewriting_the_sale(): void
    {
        [$order, $line, $manager] = $this->sale(payment: 'credit');
        Sanctum::actingAs($manager);
        $path = "/api/orders/{$order->id}/refunds";
        $original = $order->fresh()->getAttributes();
        $order->creditPayments()->create(['payment_number' => 'PAY-FIRST', 'amount' => '300.00', 'paid_at' => now(), 'recorded_by_id' => $manager->id]);
        $line->item->update(['price' => '65.00']);
        $this->getJson("/api/orders/{$order->id}/refund-eligibility")->assertJsonPath('data.debt_only_available_cents', 0)->assertJsonPath('data.posting_block', 'cash_only');
        $this->submitRefund($path, $this->refundRequest())->assertConflict();
        $first = $this->refundRequest($line, '1.25');
        $created = $this->historicalRefund($order, $line, $manager, '1.25', '62.50', '62.50', $first);
        $this->postJson($path, $first)->assertOk()
            ->assertJsonPath('data.refund_number', $created->refund_number)
            ->assertJsonPath('data.refund_amount', '62.50')
            ->assertJsonPath('data.cash_refund_amount', '0.00')
            ->assertJsonPath('data.items.0.historical_unit_price', '50.00')
            ->assertJsonPath('data.processed_by_id', $manager->id);
        $this->postJson($path, array_replace($first, ['reason' => 'Different return']))->assertConflict();
        $this->historicalRefund($order, $line, $manager, '1.75', '87.50', '87.50');
        $this->postJson("/api/orders/{$order->id}/void", ['reason' => 'Overlapping reversal'])->assertConflict()
            ->assertJsonPath('message', 'An Order with a posted Refund cannot be voided.');
        $this->getJson("/api/credit-orders/{$order->id}")->assertOk()->assertJsonPath('order.outstandingBalance', '50.00')
            ->assertJsonPath('order.totalPaid', '300.00')->assertJsonPath('order.receivableAdjustmentAmount', '150.00');
        $pay = "/api/credit-orders/{$order->id}/payments";
        $this->postJson($pay, ['amount' => '50.01', 'paid_at' => now()->toIso8601String()])->assertConflict();
        $this->postJson($pay, ['amount' => '50.00', 'paid_at' => now()->toIso8601String()])->assertCreated();
        $this->submitRefund($path, $this->refundRequest($line, '1.00'))->assertConflict();
        $this->assertSame($original, $order->fresh()->getAttributes());
        $this->assertSame('300.00', $order->creditPayments()->oldest('id')->first()->amount);
        $this->assertDatabaseCount('refunds', 2);
        $this->assertDatabaseEmpty('inventory_movements');
        $this->assertDatabaseEmpty('official_receipt_sequences');
    }

    public function test_historical_full_refund_closes_unpaid_credit_and_restores_global_checkout_capacity(): void
    {
        [$order, $line, $manager] = $this->sale(payment: 'credit');
        $order->customer->update(['credit_limit' => '500.00']);
        $newStation = Station::query()->create(['name' => 'Receiving Station', 'location' => 'CMU']);
        $cashier = User::factory()->endUser()->create(['station_id' => $newStation->id]);
        $line->item->update(['approval_status' => Item::APPROVAL_APPROVED]);
        StationItem::query()->create(['station_id' => $newStation->id, 'item_id' => $line->item_id, 'quantity' => '10.00']);
        Price::query()->create(['station_id' => $newStation->id, 'item_id' => $line->item_id, 'amount' => '50.00', 'is_active' => true]);
        $checkout = ['items' => [['itemId' => $line->item_id, 'quantity' => '1', 'expectedUnitPrice' => '50.00']],
            'paymentMethod' => 'credit', 'customerId' => $order->customer_id];
        Sanctum::actingAs($cashier);
        $this->postJson('/api/pos/checkout', $checkout)->assertUnprocessable()->assertJsonValidationErrors('customerId');

        Sanctum::actingAs(User::factory()->admin()->create());
        $path = "/api/orders/{$order->id}/refunds";
        $payload = $this->refundRequest();
        $this->historicalRefund($order, $line, $manager, '10.00', '500.00', '500.00', $payload);
        Sanctum::actingAs($manager);
        $this->postJson($path, $payload)->assertOk()->assertJsonPath('data.receivable_adjustment_amount', '500.00');
        $this->submitRefund($path, $this->refundRequest())->assertConflict();
        $this->getJson('/api/credit-monitoring?status=refunded')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'REFUNDED')->assertJsonPath('data.0.outstandingBalance', '0.00');
        $this->getJson('/api/credit-monitoring?status=paid')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseEmpty('credit_payments');

        Sanctum::actingAs($cashier);
        $this->postJson('/api/pos/checkout', $checkout)->assertCreated();
    }

    public function test_foreign_orders_unsupported_scenarios_and_failed_line_insert_leave_no_refund(): void
    {
        config(['refunds.cash_before_remittance_testing' => true]);
        [$order, $line, $manager] = $this->sale();
        [$cash, , $foreignManager] = $this->sale();
        $path = "/api/orders/{$order->id}/refunds";
        Sanctum::actingAs($foreignManager);
        $this->submitRefund($path, $this->refundRequest())->assertNotFound();
        Sanctum::actingAs($manager);
        $this->submitRefund("/api/orders/{$cash->id}/refunds", $this->refundRequest())->assertNotFound();
        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $order->station_id]));
        $this->submitRefund($path, $this->refundRequest())->assertForbidden();
        Sanctum::actingAs($manager);
        $positiveRestock = $this->refundRequest($line);
        $positiveRestock['items'][0]['restock_quantity'] = '1.00';
        $this->submitRefund($path, $positiveRestock)->assertUnprocessable();
        foreach ([
            ['transaction_type' => 'MISC', 'status' => 'COMPLETED', 'discount_amount' => '0.00'],
            ['transaction_type' => 'SALE', 'status' => 'PARTIALLY_VOIDED', 'discount_amount' => '0.00'],
            ['transaction_type' => 'SALE', 'status' => 'COMPLETED', 'discount_amount' => '10.00'],
        ] as $attributes) {
            $order->update($attributes);
            $this->submitRefund($path, $this->refundRequest())->assertConflict();
        }
        $order->update(['discount_amount' => '0.00']);
        $event = 'eloquent.creating: '.RefundItem::class;
        $events = RefundItem::getEventDispatcher();
        $events->listen($event, fn () => throw new \RuntimeException('Fixture line insert failure'));
        try {
            $this->submitRefund($path, $this->refundRequest())->assertInternalServerError();
        } finally {
            $events->forget($event);
        }
        $this->assertDatabaseEmpty('refunds');
        $this->assertDatabaseEmpty('refund_items');
        $this->assertDatabaseEmpty('refund_sequences');
        $this->assertDatabaseEmpty('inventory_movements');
    }

    private function refundRequest(?OrderItem $item = null, string $quantity = '1.00'): array
    {
        $request = ['idempotency_key' => Str::uuid()->toString(), 'reason' => 'Customer return', 'scope' => $item ? 'PARTIAL' : 'FULL'];
        if ($item) {
            $request['items'] = [['order_item_id' => $item->id, 'quantity' => $quantity]];
        }

        return $request;
    }

    public function test_authorized_refund_preview_does_not_write_and_stale_settlement_requires_review(): void
    {
        config(['refunds.cash_before_remittance_testing' => true, 'refunds.accounting_funded_testing' => true, 'refunds.complete_eligibility_testing' => true]);
        [$order, $line, $manager] = $this->sale();
        $order->update(['discount_amount' => '20.00', 'total_amount' => '480.00']);
        $previewPath = "/api/orders/{$order->id}/refund-preview";
        $request = $this->refundRequest($line, '2.00');
        $selection = collect($request)->only(['scope', 'items'])->all();
        $this->postJson($previewPath, $selection)->assertUnauthorized();
        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $order->station_id]));
        $this->postJson($previewPath, $selection)->assertForbidden();
        [, , $foreign] = $this->sale();
        Sanctum::actingAs($foreign);
        $this->postJson($previewPath, $selection)->assertNotFound();
        Sanctum::actingAs($manager);
        $preview = $this->postJson($previewPath, $selection)->assertOk()
            ->assertJsonPath('data.gross_cents', 10000)
            ->assertJsonPath('data.discount_cents', 400)
            ->assertJsonPath('data.refund_cents', 9600)
            ->assertJsonPath('data.receivable_cents', 0)
            ->assertJsonPath('data.remaining_outstanding_cents', 0)
            ->json('data.preview_token');
        foreach (['refunds', 'refund_items', 'refund_payouts', 'refund_sequences', 'inventory_movements'] as $table) {
            $this->assertDatabaseEmpty($table);
        }

        $this->postJson($previewPath, $selection + ['funding_source' => 'ACCOUNTING_REFUND_FUNDS'])->assertUnprocessable();
        $submitPath = "/api/orders/{$order->id}/refunds";
        $this->postJson($submitPath, $request + ['preview_token' => $preview, 'funding_source' => 'ACCOUNTING_REFUND_FUNDS'])
            ->assertUnprocessable();

        $this->postJson('/api/sale-remittances', ['order_ids' => [$order->id]])->assertOk();
        $remittance = $order->fresh()->getAttributes();
        $this->getJson("/api/orders/{$order->id}/refund-eligibility")->assertOk()
            ->assertJsonPath('data.can_post', false)->assertJsonPath('data.posting_block', 'remitted')
            ->assertJsonPath('data.accounting_funded_testing_available_cents', 0);
        $this->postJson($previewPath, $selection)->assertConflict()
            ->assertJsonPath('message', 'This transaction has already been remitted. Refunds are only allowed before remittance.');
        $this->postJson($submitPath, $request + ['preview_token' => $preview])->assertConflict();
        $this->postJson($submitPath, $request)->assertConflict();
        foreach (['refunds', 'refund_items', 'refund_payouts', 'refund_sequences', 'inventory_movements'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
        $this->assertSame($remittance, $order->fresh()->getAttributes());

        $order->update(['transaction_type' => 'MISC']);
        $this->getJson("/api/orders/{$order->id}/refund-eligibility")->assertOk()->assertJsonPath('data.posting_block', 'remitted');
        $this->postJson($previewPath, $selection)->assertConflict();
        $this->postJson($submitPath, $request)->assertConflict();
    }

    public function test_unremitted_cash_refund_holds_a_batch_until_the_confirmed_payout_is_deducted(): void
    {
        config(['refunds.cash_before_remittance_testing' => true]);
        [$order, $line, $manager] = $this->sale();
        [$other] = $this->sale(total: '200.00');
        $other->update(['station_id' => $order->station_id]);
        Sanctum::actingAs($manager);
        $path = "/api/orders/{$order->id}/refunds";
        $this->getJson("/api/orders/{$order->id}/refund-eligibility")->assertOk()->assertJsonPath('data.cash_testing_available_cents', 50000);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.unremittedCash', '700.00')
            ->assertJsonPath('summary.heldCashOrderCount', 0)->assertJsonPath('summary.pendingHeldCashPayout', '0.00');
        $payload = $this->refundRequest($line, '3.00');
        $id = $this->submitRefund($path, $payload)->assertCreated()
            ->assertJsonPath('data.receivable_adjustment_amount', '0.00')
            ->assertJsonPath('data.payout.status', 'PENDING_PAYOUT')
            ->assertJsonPath('data.payout.pending_amount', '150.00')->json('data.id');
        $this->submitRefund($path, $payload)->assertOk()->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('refund_payouts', 1);
        $this->postJson("/api/orders/{$order->id}/void", ['reason' => 'Probe'])->assertConflict();
        $batch = ['order_ids' => [$order->id, $other->id]];
        $this->postJson('/api/sale-remittances', $batch)->assertConflict();
        $this->assertNull($other->fresh()->remitted_at);
        $this->getJson('/api/sale-remittances')->assertJsonFragment(['status' => 'payout_pending']);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.unremittedCash', '200.00')
            ->assertJsonPath('summary.heldCashOrderCount', 1)->assertJsonPath('summary.pendingHeldCashPayout', '150.00')
            ->assertJsonPath('summary.cashHeldForPayout', '500.00')->assertJsonPath('summary.refundCount', 1);

        $confirmation = ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'HANDOVER-1', 'amount' => '999.99'];
        $confirm = "/api/refunds/{$id}/confirm-payout";
        $this->postJson($confirm, $confirmation)->assertOk()
            ->assertJsonPath('data.payout.confirmed_amount', '150.00')
            ->assertJsonPath('data.payout.paid_by_id', $manager->id);
        $this->postJson($confirm, $confirmation)->assertOk()->assertJsonPath('data.payout.status', 'PAID_OUT');
        $this->postJson($confirm, array_replace($confirmation, ['handover_reference' => 'CHANGED']))->assertConflict();
        $this->getJson('/api/sale-remittances')->assertJsonFragment(['totalAmount' => '350.00']);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.unremittedCash', '550.00')
            ->assertJsonPath('summary.heldCashOrderCount', 0)->assertJsonPath('summary.pendingHeldCashPayout', '0.00')
            ->assertJsonPath('summary.cashHeldForPayout', '0.00')->assertJsonPath('summary.refundCount', 1)
            ->assertJsonPath('summary.sales', '550.00');
        $this->postJson('/api/sale-remittances', $batch + ['expected_total' => '700.00'])->assertConflict();
        $this->assertNull($other->fresh()->remitted_at);
        $this->postJson('/api/sale-remittances', $batch + ['expected_total' => '550.00'])->assertOk()->assertJsonPath('remitTotal', '550.00');
        $this->submitRefund($path, $this->refundRequest($line))->assertConflict();
        $this->postJson($confirm, $confirmation)->assertOk();
        $this->assertSame('500.00', $order->fresh()->total_amount);
        $this->assertDatabaseEmpty('inventory_movements');
        $this->assertDatabaseEmpty('credit_payments');
    }

    public function test_refund_and_handover_audit_failures_roll_back_and_replays_preserve_one_event_each(): void
    {
        config(['refunds.cash_before_remittance_testing' => true, 'refunds.complete_eligibility_testing' => true]);
        [$order, $line, $manager] = $this->sale();
        Sanctum::actingAs($manager);
        $path = "/api/orders/{$order->id}/refunds";
        $payload = $this->refundRequest($line, '2.00');
        $payload['items'][0]['restock_quantity'] = '1.00';
        $failedAction = AuditAction::RefundRecorded;
        Event::listen('eloquent.creating: '.AuditLog::class, function (AuditLog $event) use (&$failedAction): void {
            if ($event->action === $failedAction) {
                throw new \RuntimeException('Forced audit failure');
            }
        });

        $this->submitRefund($path, $payload)->assertServerError();
        foreach (['refunds', 'refund_items', 'refund_payouts', 'refund_sequences', 'inventory_movements', 'station_items', 'audit_logs'] as $table) {
            $this->assertDatabaseEmpty($table);
        }

        $failedAction = null;
        $id = $this->submitRefund($path, $payload)->assertCreated()->json('data.id');
        $this->submitRefund($path, $payload)->assertOk()->assertJsonPath('data.id', $id);
        $recorded = AuditLog::query()->where('event_key', "refund:$id:recorded")->sole();
        $this->assertSame('500.00', $recorded->old_values['remaining_amount']);
        $this->assertSame('400.00', $recorded->new_values['remaining_amount']);
        $this->assertSame('100.00', $recorded->new_values['cash_amount']);
        $this->assertSame('1.00', $recorded->new_values['restored_quantity']);
        $this->assertSame($order->or_number, $recorded->metadata['original_or']);

        $confirmer = User::factory()->manager()->create(['station_id' => $order->station_id]);
        Sanctum::actingAs($confirmer);
        $confirmation = ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'Private Handover'];
        $confirm = "/api/refunds/{$id}/confirm-payout";
        $failedAction = AuditAction::RefundHandoverConfirmed;
        $this->postJson($confirm, $confirmation)->assertServerError();
        $payout = Refund::findOrFail($id)->payout()->sole();
        $this->assertNull($payout->paid_at);
        $this->assertDatabaseCount('audit_logs', 1);
        $failedAction = null;
        $this->postJson($confirm, $confirmation)->assertOk();
        $this->postJson($confirm, $confirmation)->assertOk();
        $confirmed = AuditLog::query()->where('event_key', "refund:$id:handover")->sole();
        $this->assertSame($confirmer->id, $confirmed->user_id);
        $this->assertSame($manager->id, $confirmed->metadata['processor_id']);
        $this->assertSame($payout->id, $confirmed->metadata['payout_id']);
        $this->assertSame($payout->fresh()->paid_at->utc()->format('Y-m-d\TH:i:s\Z'), $confirmed->metadata['confirmed_at']);
        $this->assertSame($order->station_id, $confirmed->station_id);
        $this->assertSame('100.00', $confirmed->new_values['cash_amount']);
        $this->assertStringNotContainsString($confirmation['handover_reference'], $confirmed->toJson());
        $this->assertDatabaseCount('audit_logs', 2);

        $this->postJson('/api/sale-remittances', ['order_ids' => [$order->id], 'expected_total' => '400.00'])->assertOk();
        $remitted = AuditLog::query()->where('event_key', 'remittance:first-order:'.$order->id)->sole();
        $this->assertSame('400.00', $remitted->new_values['cash_amount']);
        $this->assertSame('100.00', $remitted->new_values['confirmed_refund_amount']);
        $this->assertSame('500.00', $order->fresh()->total_amount);
        $this->assertDatabaseCount('inventory_movements', 1);
    }

    public function test_repeated_cash_refunds_and_full_payout_leave_no_cash_to_remit(): void
    {
        config(['refunds.cash_before_remittance_testing' => true]);
        [$order, $line, $actor] = $this->sale();
        Sanctum::actingAs($actor);
        $path = "/api/orders/{$order->id}/refunds";
        foreach ([$this->refundRequest($line, '0.50'), $this->refundRequest($line, '2.50'), $this->refundRequest()] as $request) {
            $refund = $this->submitRefund($path, $request)->assertCreated()->json('data');
            $this->postJson("/api/refunds/{$refund['id']}/confirm-payout", [
                'idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'HANDOVER-'.$refund['id'],
            ])->assertOk();
        }
        $this->getJson('/api/sale-remittances')->assertJsonPath('data.0.status', 'nothing_to_remit')
            ->assertJsonPath('data.0.totalAmount', '0.00');
        $this->postJson('/api/sale-remittances', ['order_ids' => [$order->id]])->assertConflict();
        $this->submitRefund($path, $this->refundRequest())->assertConflict();
        $this->assertSame('500.00', bcadd((string) $order->refunds()->sum('cash_refund_amount'), '0', 2));
    }

    public function test_dashboard_counts_held_orders_once_and_scopes_the_pending_obligation(): void
    {
        config(['refunds.cash_before_remittance_testing' => true]);
        [$order, $line, $manager] = $this->sale();
        [$other, $otherLine] = $this->sale();
        $other->update(['station_id' => $order->station_id]);
        [$foreign, $foreignLine, $foreignManager] = $this->sale();

        Sanctum::actingAs($manager);
        $paid = $this->submitRefund("/api/orders/{$order->id}/refunds", $this->refundRequest($line))
            ->assertCreated()->json('data.id');
        $this->postJson("/api/refunds/{$paid}/confirm-payout", [
            'idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'EARLIER-HANDOVER',
        ])->assertOk();
        // Historical records may contain more than one outstanding payout on a single Order.
        $this->recordRefund($order, $line, $manager, '1.00', '50.00');
        $this->recordRefund($order, $line, $manager, '2.00', '100.00');
        $this->recordRefund($other, $otherLine, $manager, '1.00', '50.00');
        $this->recordRefund($foreign, $foreignLine, $foreignManager, '1.00', '50.00');

        $url = "/api/dashboard?station_id={$foreign->station_id}";
        $this->getJson($url)->assertOk()->assertJsonPath('summary.heldCashOrderCount', 2)
            ->assertJsonPath('summary.cashHeldForPayout', '950.00')->assertJsonPath('summary.pendingHeldCashPayout', '200.00');
        $this->actingAsRefundAccounting($manager)->getJson("/api/accounting-dashboard?station_id={$foreign->station_id}")->assertOk()
            ->assertJsonPath('summary.heldCashOrderCount', 2)->assertJsonPath('summary.pendingCashRefundCount', 3)
            ->assertJsonPath('summary.pendingHeldCashPayout', '200.00');
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson($url)->assertOk()->assertJsonPath('summary.heldCashOrderCount', 1)
            ->assertJsonPath('summary.cashHeldForPayout', '500.00')->assertJsonPath('summary.pendingHeldCashPayout', '50.00');
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.heldCashOrderCount', 3)
            ->assertJsonPath('summary.cashHeldForPayout', '1450.00')->assertJsonPath('summary.pendingHeldCashPayout', '250.00');
    }

    public function test_cash_capability_isolated_authorization_and_payout_failure_roll_back(): void
    {
        [$order, , $manager] = $this->sale();
        $path = "/api/orders/{$order->id}/refunds";
        Sanctum::actingAs($manager);
        $this->submitRefund($path, $this->refundRequest())->assertNotFound();
        config(['refunds.cash_before_remittance_testing' => true]);
        app()->instance('env', 'production');
        try {
            $this->submitRefund($path, $this->refundRequest())->assertNotFound();
        } finally {
            app()->instance('env', 'testing');
        }

        $event = 'eloquent.creating: '.RefundPayout::class;
        $events = RefundPayout::getEventDispatcher();
        $events->listen($event, fn () => throw new \RuntimeException('Fixture payout insert failure'));
        try {
            $this->submitRefund($path, $this->refundRequest())->assertInternalServerError();
        } finally {
            $events->forget($event);
        }
        $this->assertDatabaseEmpty('refunds');
        $this->assertDatabaseEmpty('refund_items');
        $this->assertDatabaseEmpty('refund_sequences');
        $this->assertDatabaseEmpty('refund_payouts');

        $id = $this->submitRefund($path, $this->refundRequest())->assertCreated()->json('data.id');
        $confirm = "/api/refunds/{$id}/confirm-payout";
        $payload = ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'PROBE'];
        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $order->station_id]));
        $this->postJson($confirm, $payload)->assertForbidden();
        [, , $foreignManager] = $this->sale();
        Sanctum::actingAs($foreignManager);
        $this->postJson($confirm, $payload)->assertNotFound();
        Sanctum::actingAs($manager);
        $this->getJson("/api/refunds/{$id}")->assertJsonPath('data.payout.status', 'PENDING_PAYOUT')
            ->assertJsonMissingPath('data.payout.confirmation_key');
    }

    public function test_historical_collected_credit_refunds_preserve_debt_reduction_and_distinguish_pending_from_paid(): void
    {
        config(['refunds.accounting_funded_testing' => true]);
        [$order, $line, $actor] = $this->sale(payment: 'credit');
        $payment = $order->creditPayments()->create([
            'payment_number' => 'PAY-COLLECTED', 'amount' => '300.00', 'paid_at' => now(), 'recorded_by_id' => $actor->id,
        ]);
        $before = $payment->fresh()->getAttributes();
        Sanctum::actingAs($actor);
        $path = "/api/orders/{$order->id}/refunds";
        $intent = $this->refundRequest($line, '5.00');
        $first = $this->historicalRefund($order, $line, $actor, '5.00', '250.00', '200.00', $intent)->id;
        $this->postJson($path, $intent)->assertOk()
            ->assertJsonPath('data.id', $first)
            ->assertJsonPath('data.receivable_adjustment_amount', '200.00')
            ->assertJsonPath('data.cash_refund_amount', '50.00')
            ->assertJsonPath('data.payout.funding_source', 'ACCOUNTING_REFUND_FUNDS')
            ->assertJsonPath('data.payout.status', 'PENDING_PAYOUT');
        $second = $this->historicalRefund($order, $line, $actor, '2.00', '100.00', '0.00')->id;

        $this->getJson("/api/credit-orders/{$order->id}")->assertOk()
            ->assertJsonPath('order.outstandingBalance', '0.00')
            ->assertJsonPath('order.historicalCollections', '300.00')
            ->assertJsonPath('order.netRetainedCollections', '300.00')
            ->assertJsonPath('order.pendingCashPayout', '150.00')
            ->assertJsonPath('order.remainingEconomicAmount', '150.00');
        $this->postJson("/api/credit-orders/{$order->id}/payments", ['amount' => '0.01', 'paid_at' => now()->toIso8601String()])->assertConflict();
        $this->assertSame('300.00', $order->fresh()->creditCharge());

        $key = Str::uuid()->toString();
        $confirmation = ['idempotency_key' => $key, 'handover_reference' => 'CREDIT-HANDOVER'];
        $this->postJson("/api/refunds/{$first}/confirm-payout", $confirmation)->assertOk()->assertJsonPath('data.payout.confirmed_amount', '50.00');
        $this->postJson("/api/refunds/{$first}/confirm-payout", $confirmation)->assertOk()->assertJsonPath('data.payout.status', 'PAID_OUT');
        $this->postJson("/api/refunds/{$second}/confirm-payout", $confirmation)->assertConflict();
        $this->getJson("/api/credit-orders/{$order->id}")->assertOk()
            ->assertJsonPath('order.netRetainedCollections', '250.00')
            ->assertJsonPath('order.pendingCashPayout', '100.00')
            ->assertJsonPath('order.outstandingBalance', '0.00');
        $this->postJson("/api/refunds/{$second}/confirm-payout", array_replace($confirmation, ['idempotency_key' => Str::uuid()->toString()]))->assertOk();
        $this->getJson("/api/orders/{$order->id}/refund-eligibility")->assertOk()
            ->assertJsonPath('data.retained_payments_cents', 15000)
            ->assertJsonPath('data.pending_payout_cents', 0)
            ->assertJsonPath('data.outstanding_cents', 0);
        $this->assertSame($before, $payment->fresh()->getAttributes());
        $this->assertDatabaseCount('credit_payments', 1);
        $this->assertDatabaseEmpty('inventory_movements');
    }

    public function test_historical_full_refunds_of_paid_and_partially_paid_credit_split_against_historical_payments(): void
    {
        config(['refunds.accounting_funded_testing' => true]);
        foreach (['300.00' => '200.00', '500.00' => '0.00'] as $paid => $debt) {
            [$order, $line, $manager] = $this->sale(payment: 'credit');
            $order->creditPayments()->create(['payment_number' => "PAY-{$paid}", 'amount' => $paid, 'paid_at' => now(), 'recorded_by_id' => $manager->id]);
            Sanctum::actingAs($manager);
            $refund = $this->historicalRefund($order, $line, $manager, '10.00', '500.00', $debt, $this->refundRequest());
            $this->getJson("/api/refunds/{$refund->id}")->assertOk()
                ->assertJsonPath('data.refund_amount', '500.00')
                ->assertJsonPath('data.receivable_adjustment_amount', $debt)
                ->assertJsonPath('data.payout.pending_amount', $paid);
            $this->getJson("/api/credit-orders/{$order->id}")->assertOk()
                ->assertJsonPath('order.historicalCollections', $paid)
                ->assertJsonPath('order.outstandingBalance', '0.00')
                ->assertJsonPath('order.remainingEconomicAmount', '0.00');
        }
    }

    public function test_remitted_cash_refund_does_not_change_original_or_unrelated_remittances(): void
    {
        config(['refunds.cash_before_remittance_testing' => true, 'refunds.accounting_funded_testing' => true]);
        [$order, $line, $manager] = $this->sale();
        [$other] = $this->sale(total: '300.00');
        $other->update(['station_id' => $order->station_id]);
        Sanctum::actingAs($manager);
        $path = "/api/orders/{$order->id}/refunds";
        $first = $this->submitRefund($path, $this->refundRequest($line))->assertCreated()->json('data.id');
        $this->postJson("/api/refunds/{$first}/confirm-payout", [
            'idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'ORIGINAL-DRAWER',
        ])->assertOk();
        $this->postJson('/api/sale-remittances', ['order_ids' => [$order->id]])->assertOk()->assertJsonPath('remitTotal', '450.00');
        $history = $order->fresh()->getAttributes();

        $intent = $this->refundRequest($line, '3.00');
        $id = $this->historicalRefund($order->fresh(), $line, $manager, '3.00', '150.00', '0.00', $intent)->id;
        config(['refunds.cash_before_remittance_testing' => false, 'refunds.accounting_funded_testing' => false]);
        $this->postJson($path, $intent)->assertOk()->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.payout.funding_source', 'ACCOUNTING_REFUND_FUNDS')
            ->assertJsonPath('data.payout.pending_amount', '150.00');
        $this->assertDatabaseCount('refunds', 2);
        $this->postJson($path, array_replace($intent, ['reason' => 'Changed reason']))->assertConflict();
        config(['refunds.cash_before_remittance_testing' => true, 'refunds.accounting_funded_testing' => true]);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.unremittedCash', '300.00')
            ->assertJsonPath('summary.heldCashOrderCount', 0)->assertJsonPath('summary.cashHeldForPayout', '0.00');
        $this->actingAsRefundAccounting($manager)->getJson('/api/accounting-dashboard')->assertOk()
            ->assertJsonPath('summary.pendingCashRefundAmount', '150.00')->assertJsonPath('summary.pendingHeldCashPayout', '0.00');
        Sanctum::actingAs($manager);
        $this->postJson('/api/sale-remittances', ['order_ids' => [$other->id]])->assertOk()->assertJsonPath('remitTotal', '300.00');
        $confirm = ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'SEPARATE-FUND'];
        config(['refunds.accounting_funded_testing' => false]);
        $this->postJson("/api/refunds/{$id}/confirm-payout", $confirm)->assertConflict();
        $this->getJson("/api/refunds/{$id}")->assertJsonPath('data.payout.status', 'PENDING_PAYOUT');
        config(['refunds.accounting_funded_testing' => true]);
        $this->postJson("/api/refunds/{$id}/confirm-payout", $confirm)->assertOk()->assertJsonPath('data.payout.confirmed_amount', '150.00');
        $this->getJson('/api/sale-remittances')->assertJsonFragment(['id' => $order->id, 'totalAmount' => '450.00']);
        $this->assertSame($history, $order->fresh()->getAttributes());
    }

    public function test_accounting_funded_payout_revalidates_scope_funding_and_rolls_back_failed_confirmation(): void
    {
        [$order, $line, $manager] = $this->sale(payment: 'credit');
        $order->creditPayments()->create(['payment_number' => 'PAY-POLICY', 'amount' => '500.00', 'paid_at' => now(), 'recorded_by_id' => $manager->id]);
        Sanctum::actingAs($manager);
        $refund = $this->historicalRefund($order, $line, $manager, '10.00', '500.00', '0.00', $this->refundRequest());
        $id = $refund->id;
        $confirm = "/api/refunds/{$id}/confirm-payout";
        $attempt = ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'POLICY-GATE'];
        $this->postJson($confirm, $attempt)->assertNotFound();
        config(['refunds.accounting_funded_testing' => true]);
        app()->instance('env', 'production');
        try {
            $this->postJson($confirm, $attempt)->assertNotFound();
        } finally {
            app()->instance('env', 'testing');
        }
        $intent = ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'POLICY-TEST'];
        [, , $foreign] = $this->sale();
        Sanctum::actingAs($foreign);
        $this->postJson($confirm, $intent)->assertNotFound();
        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $order->station_id]));
        $this->postJson($confirm, $intent)->assertForbidden();
        Sanctum::actingAs($manager);
        $payout = Refund::query()->findOrFail($id)->payout()->sole();
        config(['refunds.cash_before_remittance_testing' => true]);
        $payout->forceFill(['funding_source' => RefundPayout::UNREMITTED_CASH])->save();
        $this->postJson($confirm, $intent)->assertConflict();
        $payout->forceFill(['funding_source' => RefundPayout::ACCOUNTING_REFUND_FUNDS])->save();

        $event = 'eloquent.updating: '.RefundPayout::class;
        $events = RefundPayout::getEventDispatcher();
        $events->listen($event, fn () => throw new \RuntimeException('Fixture confirmation failure'));
        try {
            $this->postJson($confirm, $intent)->assertInternalServerError();
        } finally {
            $events->forget($event);
        }
        $this->assertNull($payout->fresh()->paid_at);
        $this->assertNull($payout->fresh()->confirmation_key);
        $this->postJson($confirm, $intent)->assertOk()->assertJsonPath('data.payout.status', 'PAID_OUT');
    }

    public function test_discounted_group_cash_refunds_use_historical_cost_and_cumulative_discount(): void
    {
        config(['refunds.cash_before_remittance_testing' => true, 'refunds.complete_eligibility_testing' => true]);
        [$order, $first, $manager] = $this->sale('4.00', '200.00', '50.00', 'cash');
        $order->update(['subtotal_amount' => '400.00', 'discount_amount' => '40.01', 'total_amount' => '359.99', 'senior_count' => 1, 'customer_count' => 2]);
        $first->replicate()->save();
        $first->item->update(['price' => '95.00', 'is_active' => false]);
        Sanctum::actingAs($manager);
        $path = "/api/orders/{$order->id}/refunds";
        $this->submitRefund($path, $this->refundRequest($first, '2'))->assertCreated()
            ->assertJsonPath('data.items.0.historical_unit_price', '50.00')
            ->assertJsonPath('data.items.0.allocated_discount_amount', '10.00')
            ->assertJsonPath('data.refund_amount', '89.99');
        $this->submitRefund($path, $this->refundRequest())->assertCreated()
            ->assertJsonPath('data.refund_amount', '270.00');
        $this->getJson("/api/orders/{$order->id}/refund-eligibility")->assertOk()
            ->assertJsonPath('data.refund_status', 'FULLY_REFUNDED')
            ->assertJsonPath('data.remaining_cents', 0);
        $this->assertSame('40.01', $order->fresh()->discount_amount);
        $this->assertDatabaseEmpty('inventory_movements');
    }

    public function test_discounted_cash_misc_refunds_keep_history_and_follow_cash_funding_rules(): void
    {
        config([
            'refunds.complete_eligibility_testing' => true, 'refunds.accounting_funded_testing' => true,
            'refunds.cash_before_remittance_testing' => true,
        ]);
        [$order, $line, $manager] = $this->sale();
        $order->update([
            'transaction_type' => 'MISC', 'misc_reference_number' => 'MISC-HISTORICAL',
            'misc_payer_name' => 'Historical Payer', 'misc_description' => 'Original purpose',
            'discount_amount' => '20.00', 'total_amount' => '480.00',
        ]);
        $before = $order->fresh()->getAttributes();
        Sanctum::actingAs($manager);
        $path = "/api/orders/{$order->id}/refunds";
        $this->submitRefund($path, $this->refundRequest($line, '2.00'))->assertCreated()
            ->assertJsonPath('data.refund_amount', '96.00')
            ->assertJsonPath('data.payout.pending_amount', '96.00');
        $this->submitRefund($path, $this->refundRequest())->assertCreated()
            ->assertJsonPath('data.transaction_type', 'MISC')
            ->assertJsonPath('data.misc_reference_number', 'MISC-HISTORICAL')
            ->assertJsonPath('data.items.0.allocated_discount_amount', '16.00')
            ->assertJsonPath('data.receivable_adjustment_amount', '0.00')
            ->assertJsonPath('data.cash_refund_amount', '384.00')
            ->assertJsonPath('data.payout.funding_source', 'UNREMITTED_CASH');
        $this->postJson("/api/orders/{$order->id}/void", ['reason' => 'Still unsupported'])->assertConflict();
        $this->assertSame($before, $order->fresh()->getAttributes());
    }

    public function test_refund_after_partial_void_restores_only_requested_quantity_and_blocks_overlap(): void
    {
        config(['refunds.complete_eligibility_testing' => true, 'refunds.cash_before_remittance_testing' => true]);
        [$order, $line, $manager] = $this->sale();
        $stock = StationItem::query()->create(['station_id' => $order->station_id, 'item_id' => $line->item_id, 'quantity' => '40.00']);
        $line->item->update(['approval_status' => Item::APPROVAL_APPROVED]);
        Sanctum::actingAs($manager);
        $void = "/api/orders/{$order->id}/items/{$line->id}/void";
        $this->postJson($void, ['quantity' => '2.00', 'reason' => 'Correct sale'])->assertOk();
        $path = "/api/orders/{$order->id}/refunds";
        $request = $this->refundRequest($line, '3.00');
        $request['items'][0]['restock_quantity'] = '1.25';
        $response = $this->submitRefund($path, $request)->assertCreated()
            ->assertJsonPath('data.refund_amount', '150.00')
            ->assertJsonPath('data.items.0.restock_quantity', '1.25')
            ->assertJsonPath('data.items.0.non_restocked_quantity', '1.75');
        $movement = InventoryMovement::query()->findOrFail($response->json('data.items.0.inventory_movement_id'));
        $this->assertSame('REFUND_RESTOCK', $movement->type);
        $this->assertSame('1.25', $movement->quantity_change);
        $this->assertSame($manager->id, $movement->actor_id);
        $this->assertSame($stock->id, $movement->station_item_id);
        $this->assertSame('43.25', $stock->fresh()->quantity);
        $this->submitRefund($path, $request)->assertOk();
        $request['items'][0]['restock_quantity'] = '1.50';
        $this->submitRefund($path, $request)->assertConflict();
        $this->postJson($void, ['quantity' => '1.00', 'reason' => 'Cannot overlap'])->assertConflict();
        $this->submitRefund($path, $this->refundRequest($line, '5.01'))->assertUnprocessable();
        $this->submitRefund($path, $this->refundRequest())->assertCreated()->assertJsonPath('data.refund_amount', '250.00');
        $this->assertSame('43.25', $stock->fresh()->quantity);
        $this->assertDatabaseCount('inventory_movements', 2);
        $this->assertDatabaseCount('order_item_voids', 1);
        $this->assertSame('PARTIALLY_VOIDED', $order->fresh()->status);
    }

    public function test_full_restock_creates_one_balance_and_a_failed_movement_rolls_back_everything(): void
    {
        config(['refunds.complete_eligibility_testing' => true, 'refunds.cash_before_remittance_testing' => true]);
        [$order, $line, $manager] = $this->sale();
        $line->item->update(['approval_status' => Item::APPROVAL_APPROVED]);
        Sanctum::actingAs($manager);
        $path = "/api/orders/{$order->id}/refunds";
        $request = $this->refundRequest();
        $request['items'] = [['order_item_id' => $line->id, 'restock_quantity' => '10.00']];
        $preview = $this->postJson("/api/orders/{$order->id}/refund-preview", ['scope' => 'FULL', 'items' => $request['items']])
            ->assertOk()->json('data.preview_token');
        $line->item->update(['units_backup' => 'KG']);
        $this->postJson($path, $request + ['preview_token' => $preview])->assertConflict()
            ->assertJsonPath('message', 'The historical Unit does not match the current Product Unit.');
        $line->item->update(['units_backup' => 'PCS', 'is_active' => false]);
        $this->submitRefund($path, $request)->assertConflict();
        $line->item->update(['is_active' => true]);
        $invalid = $request;
        $invalid['items'][0]['restock_quantity'] = '10.01';
        $this->submitRefund($path, $invalid)->assertUnprocessable();
        $invalid['items'][0]['restock_quantity'] = '1.001';
        $this->submitRefund($path, $invalid)->assertUnprocessable();
        $invalid['items'][0]['restock_quantity'] = '-1';
        $this->submitRefund($path, $invalid)->assertUnprocessable();
        $invalid['items'][0] = ['order_item_id' => 99999, 'restock_quantity' => '1.00'];
        $this->submitRefund($path, $invalid)->assertUnprocessable();

        $event = 'eloquent.creating: '.InventoryMovement::class;
        $events = InventoryMovement::getEventDispatcher();
        $events->listen($event, fn () => throw new \RuntimeException('Fixture Refund movement failure'));
        try {
            $this->submitRefund($path, $request)->assertInternalServerError();
        } finally {
            $events->forget($event);
        }
        foreach (['refunds', 'refund_items', 'refund_sequences', 'station_items', 'inventory_movements'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
        $this->submitRefund($path, $request)->assertCreated()->assertJsonPath('data.items.0.restock_quantity', '10.00');
        $this->submitRefund($path, $request)->assertOk();
        $this->assertSame('10.00', StationItem::query()->sole()->quantity);
        $this->assertDatabaseCount('inventory_movements', 1);
    }

    public function test_dashboard_paginates_refunds_by_manila_posting_date_and_authorized_station(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-11 23:59:59', 'Asia/Manila')->utc());
        [$order, $line, $manager] = $this->sale('20.00', '100.00', '5.00');
        $previousDay = $this->recordRefund($order, $line, $manager, '1.00', '5.00');

        $this->travelTo(CarbonImmutable::parse('2026-12-12 00:00:00', 'Asia/Manila')->utc());
        $first = $this->recordRefund($order, $line, $manager, '1.00', '5.00');
        for ($count = 0; $count < 10; $count++) {
            $latest = $this->recordRefund($order, $line, $manager, '1.00', '5.00');
        }
        [$foreignOrder, $foreignLine, $foreignManager] = $this->sale();
        $foreign = $this->recordRefund($foreignOrder, $foreignLine, $foreignManager, '1.00', '50.00');

        Sanctum::actingAs($manager);
        $this->getJson('/api/dashboard?station_id='.$foreignOrder->station_id)->assertOk()
            ->assertJsonPath('refunds.meta.total', 11)->assertJsonCount(10, 'refunds.data')
            ->assertJsonPath('refunds.data.0.id', $latest->id)
            ->assertJsonMissing(['refund_number' => $foreign->refund_number])
            ->assertJsonMissing(['refund_number' => $previousDay->refund_number]);
        $this->getJson('/api/dashboard?refund_page=2&payment_method=credit')->assertOk()
            ->assertJsonPath('orders.meta.current_page', 1)->assertJsonPath('orders.meta.total', 0)
            ->assertJsonPath('summary.economicRefunds', '55.00')
            ->assertJsonPath('refunds.meta.current_page', 2)->assertJsonCount(1, 'refunds.data')
            ->assertJsonPath('refunds.data.0.id', $first->id);
        $this->getJson('/api/dashboard?refund_page=0')->assertUnprocessable();
        $this->getJson('/api/dashboard?per_page=10&refund_per_page=20')->assertOk()
            ->assertJsonPath('orders.meta.per_page', 10)->assertJsonPath('refunds.meta.per_page', 20)
            ->assertJsonCount(11, 'refunds.data')->assertJsonPath('summary.economicRefunds', '55.00');
        $this->getJson('/api/dashboard?refund_per_page=7')->assertUnprocessable()->assertJsonValidationErrors('refund_per_page');

        $report = '/api/reports/sales?period=today&per_page=20&refund_per_page=10';
        $this->getJson($report.'&refund_page=2')->assertOk()
            ->assertJsonPath('orders.meta.current_page', 1)->assertJsonPath('orders.meta.per_page', 20)
            ->assertJsonPath('refunds.meta.current_page', 2)->assertJsonPath('refunds.meta.per_page', 10)
            ->assertJsonPath('refunds.meta.total', 11)->assertJsonCount(1, 'refunds.data')
            ->assertJsonPath('refunds.data.0.id', $first->id)->assertJsonPath('summary.economicRefunds', '55.00');
        $this->getJson('/api/reports/sales?refund_per_page=7')->assertUnprocessable()->assertJsonValidationErrors('refund_per_page');

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('refunds.meta.total', 12);
        $this->getJson('/api/dashboard?station_id='.$foreignOrder->station_id)->assertOk()
            ->assertJsonPath('refunds.meta.total', 1)->assertJsonPath('refunds.data.0.id', $foreign->id);
    }

    public function test_refund_reporting_reconciles_sales_receivables_payouts_history_and_excel(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-12 10:00:00', 'Asia/Manila')->utc());
        config(['refunds.accounting_funded_testing' => true, 'refunds.cash_before_remittance_testing' => true, 'refunds.complete_eligibility_testing' => true]);
        [$cash, , $manager] = $this->sale('10.00', '1000.00', '100.00');
        $cash->update(['total_amount' => '900.00', 'discount_amount' => '100.00', 'customer_count' => 2, 'senior_count' => 1]);
        [$credit, $creditLine] = $this->sale(payment: 'credit');
        [$cashMisc, $cashMiscLine] = $this->sale('3.00', '300.00', '100.00');
        [$creditMisc] = $this->sale('4.00', '200.00', '50.00', 'credit');
        [$foreign, $foreignLine, $foreignManager] = $this->sale();
        foreach ([$credit, $cashMisc, $creditMisc] as $order) {
            $order->update(['station_id' => $cash->station_id, 'cashier_id' => $cash->cashier_id]);
        }
        foreach ([$cashMisc, $creditMisc] as $order) {
            $order->update(['transaction_type' => 'MISC', 'misc_reference_number' => 'MISC-'.$order->id, 'misc_payer_name' => 'Fixture Payer', 'misc_description' => 'Other sale']);
        }
        $cashMisc->update(['or_number' => '00001234']);
        $credit->creditPayments()->create(['payment_number' => 'PAY-SNAPSHOT', 'amount' => '300.00', 'paid_at' => now(), 'recorded_by_id' => $manager->id]);
        $cashMiscLine->item->update(['approval_status' => Item::APPROVAL_APPROVED]);
        StationItem::query()->create(['station_id' => $cash->station_id, 'item_id' => $cashMiscLine->item_id, 'quantity' => '10.00']);
        Sanctum::actingAs($manager);
        $pendingRefund = $this->historicalRefund($credit, $creditLine, $manager, '5.00', '250.00', '200.00');
        $pending = $this->getJson("/api/refunds/{$pendingRefund->id}")->assertOk()
            ->assertJsonPath('data.receivable_adjustment_amount', '200.00')
            ->assertJsonPath('data.payout.pending_amount', '50.00')->json('data');
        $request = $this->refundRequest($cashMiscLine);
        $request['items'][0]['restock_quantity'] = '1.00';
        $request['reason'] = '=1+1';
        $cashRefund = $this->submitRefund("/api/orders/{$cashMisc->id}/refunds", $request)->assertCreated()->json('data');
        $payoutActor = User::factory()->manager()->create(['station_id' => $cash->station_id]);
        Sanctum::actingAs($payoutActor);
        $this->postJson("/api/refunds/{$cashRefund['id']}/confirm-payout", [
            'idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'HANDOVER-CASH',
        ])->assertOk();
        Sanctum::actingAs($foreignManager);
        $foreignRefund = $this->submitRefund("/api/orders/{$foreign->id}/refunds", $this->refundRequest($foreignLine))
            ->assertCreated()->json('data');
        $stockId = StationItem::where('item_id', $cashMiscLine->item_id)->value('id');
        $this->getJson("/api/station-items/{$stockId}/refund-restocks")->assertNotFound();
        $this->getJson("/api/refunds/{$pending['id']}")->assertNotFound();

        config(['refunds.accounting_funded_testing' => false, 'refunds.cash_before_remittance_testing' => false, 'refunds.complete_eligibility_testing' => false]);
        Sanctum::actingAs($manager);
        $this->getJson('/api/daily-reading?date=2026-12-12')->assertOk()
            ->assertJsonPath('subtotal.amount', '2000.00')->assertJsonPath('senior_discounts.amount', '100.00')
            ->assertJsonPath('refunds.transaction_count', 2)->assertJsonPath('refunds.amount', '350.00')
            ->assertJsonPath('total.transaction_count', 4)->assertJsonPath('total.amount', '1550.00');
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.sales', '1550.00')
            ->assertJsonPath('summary.salesBeforeRefunds', '1900.00')->assertJsonPath('summary.economicRefunds', '350.00');
        $this->getJson('/api/reports/sales?period=today&station_id='.$foreign->station_id)->assertOk()
            ->assertJsonPath('summary.netEconomicSales', '1550.00')->assertJsonPath('summary.refundReceivableReductions', '200.00')
            ->assertJsonPath('summary.refundCashObligations', '150.00')->assertJsonPath('summary.refundCashConfirmed', '100.00')
            ->assertJsonPath('summary.refundCashPending', '50.00')->assertJsonCount(2, 'refunds.data')
            ->assertJsonMissing(['refund_number' => $foreignRefund['refund_number']]);
        $this->getJson('/api/reports/sales?period=today&payment_method=credit&search='.urlencode($credit->or_number))
            ->assertOk()->assertJsonPath('summary.netEconomicSales', '250.00')->assertJsonPath('summary.refundCount', 1);
        $this->getJson('/api/reports/cashiers')->assertOk()->assertJsonPath('cashiers.0.cashier.id', $cash->cashier_id)
            ->assertJsonPath('cashiers.0.salesBeforeRefunds', '1900.00')->assertJsonPath('cashiers.0.total', '1550.00')
            ->assertJsonFragment(['processorName' => $manager->name])
            ->assertJsonFragment(['refundNumber' => $cashRefund['refund_number'], 'confirmerName' => $payoutActor->name]);
        $creditPrint = $this->getJson('/api/credit-monitoring/print')->assertOk()
            ->assertJsonPath('reconciliation.totalPaid', '300.00')->assertJsonPath('reconciliation.outstanding', '200.00')
            ->assertJsonPath('reconciliation.pendingCashPayout', '50.00')->json('reconciliation');
        $this->getJson('/api/credit-monitoring')->assertOk()->assertJsonPath('reconciliation', $creditPrint);
        $this->actingAsRefundAccounting($manager)->getJson('/api/accounting-dashboard')->assertOk()->assertJsonPath('summary.outstandingReceivables', '200.00')
            ->assertJsonPath('summary.netCollectionsToday', '300.00')->assertJsonPath('summary.unremittedCashPayoutsThisMonth', '100.00')
            ->assertJsonPath('summary.cashRefundsThisMonth', '100.00')->assertJsonPath('summary.pendingCashRefundCount', 0)
            ->assertJsonPath('summary.pendingPayoutAmount', '50.00');
        Sanctum::actingAs($manager);
        $this->getJson('/api/refunds/pending-payouts')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $pending['id'])->assertJsonPath('data.0.payout.can_confirm', false);
        $this->getJson('/api/sale-remittances?search='.urlencode($cashMisc->order_number))->assertOk()
            ->assertJsonPath('data.0.originalEligibleCash', '300.00')->assertJsonPath('data.0.confirmedCashPayout', '100.00')
            ->assertJsonPath('data.0.eligibleToRemit', '200.00');
        $this->getJson("/api/misc-orders/{$cashMisc->id}")->assertOk()->assertJsonPath('order.totalAmount', '300.00')
            ->assertJsonPath('order.refundAmount', '100.00')->assertJsonPath('order.remainingEconomicAmount', '200.00');
        $this->getJson("/api/or-transactions/{$credit->id}")->assertOk()->assertJsonPath('order.refundAmount', '250.00');
        $this->getJson("/api/station-items/{$stockId}/refund-restocks")->assertOk()
            ->assertJsonPath('data.0.quantity', '1.00')->assertJsonPath('data.0.actor', $manager->name)
            ->assertJsonPath('data.0.refundNumber', $cashRefund['refund_number']);
        $this->getJson('/api/station-items')->assertOk()->assertJsonFragment(['current_quantity' => '11.00', 'recorded_refund_restock_quantity' => '1.00', 'reconciled_quantity' => '10.00']);

        $file = $this->get('/api/reports/sales/export?period=today')->assertOk()->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file));
        try {
            $salesSheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $refundSheet = $zip->getFromName('xl/worksheets/sheet2.xml');
            $this->assertStringContainsString('<v>1550</v>', $salesSheet);
            $this->assertStringContainsString('Total Net Sales', $salesSheet);
            $this->assertStringNotContainsString('Historical Credit Debt Reduction', $salesSheet);
            $this->assertFalse($zip->getFromName('xl/worksheets/sheet3.xml'));
            $this->assertStringContainsString('Refund Transactions', $zip->getFromName('xl/workbook.xml'));
            $this->assertStringContainsString('<v>250</v>', $refundSheet);
            $this->assertStringContainsString('Credit reduction', $refundSheet);
            $this->assertStringContainsString('Processed By', $refundSheet);
            $this->assertStringContainsString('Completed', $refundSheet);
            $this->assertStringNotContainsString('Funding', $refundSheet);
            $this->assertStringNotContainsString('Cash Obligation', $refundSheet);
            $this->assertStringContainsString('=1+1', $refundSheet);
            $this->assertMatchesRegularExpression('/<t[^>]*>00001234<\/t>/', $refundSheet);
            $this->assertStringNotContainsString('<f>', $refundSheet);
            $this->assertStringNotContainsString($foreignRefund['refund_number'], $refundSheet);
        } finally {
            $zip->close();
            unlink($file);
        }
        $cashExport = $this->get('/api/reports/sales/export?period=today&payment_method=cash')->assertOk()->baseResponse->getFile()->getPathname();
        $this->assertTrue($zip->open($cashExport));
        try {
            $this->assertStringNotContainsString('Historical Credit Debt Reduction', $zip->getFromName('xl/worksheets/sheet2.xml'));
            $this->assertStringContainsString('Date Confirmed', $zip->getFromName('xl/worksheets/sheet2.xml'));
        } finally {
            $zip->close();
            unlink($cashExport);
        }
        $cash->cashier->update(['station_id' => $foreign->station_id]);
        $this->getJson('/api/reports/cashiers')->assertOk()
            ->assertJsonPath('cashiers.0.cashier.id', $cash->cashier_id)->assertJsonPath('cashiers.0.total', '1550.00');
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/reports/sales?period=today')->assertOk()
            ->assertJsonPath('summary.economicRefunds', '400.00')->assertJsonPath('summary.netEconomicSales', '2000.00');
        $this->getJson('/api/reports/sales?period=today&station_id='.$foreign->station_id)->assertOk()
            ->assertJsonPath('summary.economicRefunds', '50.00')->assertJsonPath('refunds.data.0.refund_number', $foreignRefund['refund_number']);
        $this->getJson('/api/refunds/pending-payouts')->assertOk()->assertJsonPath('meta.total', 2);
        $this->actingAsRefundAccounting($manager)->getJson('/api/refunds/pending-payouts?station_id='.$foreign->station_id)
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $pending['id']);
        Sanctum::actingAs($cash->cashier->fresh());
        $this->getJson('/api/refunds/pending-payouts')->assertForbidden();
        $this->getJson("/api/refunds/{$pending['id']}")->assertNotFound();
        foreach (['production', 'costing'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role, 'station_id' => $cash->station_id]));
            $this->getJson('/api/refunds/pending-payouts')->assertForbidden();
            $this->getJson('/api/reports/sales')->assertForbidden();
        }
        $this->assertDatabaseCount('refunds', 3);
        $this->assertDatabaseCount('inventory_movements', 1);
        $this->assertDatabaseCount('credit_payments', 1);
    }

    public function test_accounting_combines_confirmed_cash_funding_sources_in_the_manila_confirmation_month(): void
    {
        config(['refunds.accounting_funded_testing' => true, 'refunds.cash_before_remittance_testing' => true]);
        $this->travelTo(CarbonImmutable::parse('2026-11-30 23:55:00', 'Asia/Manila')->utc());
        [$cash, $cashLine, $manager] = $this->sale();
        [$remitted, $remittedLine] = $this->sale();
        $remitted->update(['station_id' => $cash->station_id, 'remitted_at' => now()]);
        Sanctum::actingAs($manager);
        $id = $this->submitRefund("/api/orders/{$cash->id}/refunds", $this->refundRequest($cashLine, '2.00'))->assertCreated()->json('data.id');
        $toConfirm = $this->historicalRefund($remitted, $remittedLine, $manager, '1.00', '50.00', '0.00')->id;
        $this->postJson("/api/refunds/{$id}/confirm-payout", [
            'idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'NOV-CASH',
        ])->assertOk();
        $this->travelTo(CarbonImmutable::parse('2026-12-01 00:05:00', 'Asia/Manila')->utc());
        $this->actingAsRefundAccounting($manager)->getJson('/api/accounting-dashboard')->assertOk()
            ->assertJsonPath('summary.cashRefundsThisMonth', '0.00')
            ->assertJsonPath('summary.pendingCashRefundCount', 1)->assertJsonPath('summary.pendingCashRefundAmount', '50.00');
        Sanctum::actingAs($manager);
        $this->postJson("/api/refunds/{$toConfirm}/confirm-payout", [
            'idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'DEC-ACCOUNTING',
        ])->assertOk();
        $current = $this->submitRefund("/api/orders/{$cash->id}/refunds", $this->refundRequest($cashLine, '1.00'))->assertCreated()->json('data.id');
        $this->postJson("/api/refunds/{$current}/confirm-payout", [
            'idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'DEC-CASH',
        ])->assertOk();
        $this->actingAsRefundAccounting($manager)->getJson('/api/accounting-dashboard')->assertOk()
            ->assertJsonPath('summary.cashRefundsThisMonth', '100.00')->assertJsonPath('summary.pendingCashRefundCount', 0);
    }

    public function test_reporting_recognizes_manila_sale_refund_and_payout_on_independent_days(): void
    {
        config(['refunds.accounting_funded_testing' => true]);
        $this->travelTo(CarbonImmutable::parse('2026-12-10 15:59:59', 'UTC'));
        [$order, $line, $manager] = $this->sale(payment: 'credit');
        $order->creditPayments()->create(['payment_number' => 'PAY-DATE', 'amount' => '300.00', 'paid_at' => now(), 'recorded_by_id' => $manager->id]);
        Sanctum::actingAs($manager);
        $this->actingAsRefundAccounting($manager)->getJson('/api/accounting-dashboard')->assertOk()->assertJsonPath('summary.collectionsToday', '300.00');
        Sanctum::actingAs($manager);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 16:00:00', 'UTC'));
        $id = $this->historicalRefund($order, $line, $manager, '5.00', '250.00', '200.00')->id;
        $this->actingAsRefundAccounting($manager)->getJson('/api/accounting-dashboard')->assertOk()->assertJsonPath('summary.netCollectionsToday', '0.00');
        Sanctum::actingAs($manager);
        $this->travelTo(CarbonImmutable::parse('2026-12-12 16:00:00', 'UTC'));
        $this->postJson("/api/refunds/{$id}/confirm-payout", ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'HANDOVER-DATE'])->assertOk();
        $this->actingAsRefundAccounting($manager)->getJson('/api/accounting-dashboard')->assertOk()
            ->assertJsonPath('summary.creditPayoutsToday', '50.00')->assertJsonPath('summary.netCollectionsToday', '-50.00')
            ->assertJsonPath('summary.cashRefundsThisMonth', '0.00')
            ->assertJsonPath('summary.collectionsThisMonth', '300.00')->assertJsonPath('summary.netCollectionsThisMonth', '250.00');
        Sanctum::actingAs($manager);
        $this->getJson('/api/daily-reading?date=2026-12-10')->assertOk()->assertJsonPath('total.amount', '500.00');
        $this->getJson('/api/daily-reading?date=2026-12-12')->assertOk()->assertJsonPath('total.amount', '-250.00')->assertJsonPath('total.transaction_count', 0);
        $this->getJson('/api/daily-reading?date=2026-12-13')->assertOk()->assertJsonPath('total.amount', '0.00');
        $this->getJson('/api/reports/sales?period=custom&from=2026-12-12&to=2026-12-12')->assertOk()
            ->assertJsonPath('summary.netEconomicSales', '-250.00')->assertJsonPath('summary.refundCashPending', '50.00')
            ->assertJsonPath('refunds.data.0.payout.status', 'PENDING_PAYOUT')->assertJsonPath('refunds.data.0.payout.paid_at', null);
        $this->getJson('/api/reports/sales?period=custom&from=2026-12-13&to=2026-12-13')->assertOk()
            ->assertJsonPath('summary.payoutsConfirmedInPeriod', '50.00')->assertJsonPath('summary.economicRefunds', '0.00');
        $this->getJson('/api/reports/cashiers?period=custom&from=2026-12-12&to=2026-12-12')->assertOk()
            ->assertJsonPath('cashiers.0.cashier.id', $order->cashier_id)->assertJsonPath('cashiers.0.total', '-250.00')->assertJsonCount(0, 'cashiers.0.items');
        $file = $this->get('/api/reports/sales/export?period=custom&from=2026-12-12&to=2026-12-12')->assertOk()
            ->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file));
        try {
            $this->assertStringContainsString('<v>-250</v>', $zip->getFromName('xl/worksheets/sheet1.xml'));
            $refundSheet = $zip->getFromName('xl/worksheets/sheet2.xml');
            $this->assertStringContainsString('Pending (Credit reduction)', $refundSheet);
            $this->assertStringContainsString('Total Refunds (1)', $refundSheet);
            $this->assertStringNotContainsString('Completed', $refundSheet);
        } finally {
            $zip->close();
            unlink($file);
        }
        $this->getJson('/api/credit-monitoring?from_date=2026-12-10&to_date=2026-12-10')->assertOk()
            ->assertJsonPath('reconciliation.totalPaid', '300.00')->assertJsonPath('reconciliation.receivableReductions', '200.00')
            ->assertJsonPath('reconciliation.confirmedCashReturned', '50.00')->assertJsonPath('totalOutstanding', '0.00');
    }

    private function actingAsRefundAccounting(User $manager): static
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'accounting', 'station_id' => $manager->station_id]));

        return $this;
    }

    public function test_refund_route_authorization_and_disabled_gates_preserve_historical_access(): void
    {
        config(['refunds.cash_before_remittance_testing' => true]);
        [$order, $line, $manager] = $this->sale();
        [$foreign] = $this->sale();
        $intent = $this->refundRequest($line);
        $path = "/api/orders/{$order->id}/refunds";
        $preview = "/api/orders/{$order->id}/refund-preview";
        $eligibility = "/api/orders/{$order->id}/refund-eligibility";
        $this->getJson($eligibility)->assertUnauthorized();
        Sanctum::actingAs($manager);
        $record = $this->submitRefund($path, $intent)->assertCreated()->json('data');
        $detail = "/api/refunds/{$record['id']}";
        $confirm = $detail.'/confirm-payout';
        $cashier = $order->cashier;
        foreach (['admin', 'manager', 'accounting', 'cashier', 'production', 'costing'] as $role) {
            $actor = match ($role) {
                'manager' => $manager,
                'cashier' => $cashier,
                default => User::factory()->create(['role' => $role, 'station_id' => $order->station_id]),
            };
            Sanctum::actingAs($actor);
            $reports = in_array($role, ['admin', 'manager', 'accounting'], true);
            $history = $reports || $role === 'cashier';
            $writes = $role === 'admin' || $role === 'manager';
            $this->getJson($eligibility)->assertStatus($reports ? 200 : 403);
            $this->getJson($path)->assertStatus($history ? 200 : 403);
            $this->getJson($detail)->assertStatus($history ? 200 : 403);
            $this->getJson('/api/refunds/pending-payouts')->assertStatus($reports ? 200 : 403);
            $this->postJson($preview, ['scope' => 'FULL'])->assertStatus($writes ? 200 : 403);
            $this->postJson($path, [])->assertStatus($writes ? 422 : 403);
            $this->postJson($confirm, [])->assertStatus($writes ? 422 : 403);
            $this->getJson('/api/reports/sales')->assertStatus($reports ? 200 : 403);
        }
        Sanctum::actingAs($manager);
        $this->postJson("/api/orders/{$foreign->id}/refunds", [])->assertNotFound();
        $this->postJson("/api/orders/{$foreign->id}/refund-preview", [])->assertNotFound();
        config(['refunds.cash_before_remittance_testing' => false]);
        $this->postJson($path, $intent)->assertOk()->assertJsonPath('data.id', $record['id']);
        $this->postJson($path, array_replace($intent, ['idempotency_key' => Str::uuid()->toString()]))->assertNotFound();
        $this->postJson($confirm, ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'HISTORY'])->assertNotFound();
        $this->getJson($detail)->assertOk()->assertJsonPath('data.payout.status', 'PENDING_PAYOUT');
        $this->getJson('/api/refunds/pending-payouts')->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertDatabaseCount('refunds', 1);
        $this->assertDatabaseCount('refund_payouts', 1);
        $this->assertDatabaseEmpty('inventory_movements');
    }

    public function test_all_credit_and_credit_misc_states_reject_new_refunds_without_writing(): void
    {
        config([
            'refunds.debt_only_enabled' => true, // Simulate a stale legacy configuration.
            'refunds.cash_before_remittance_testing' => true,
            'refunds.accounting_funded_testing' => true,
            'refunds.complete_eligibility_testing' => true,
        ]);
        foreach (['SALE', 'MISC'] as $type) {
            foreach (['0.00', '300.00', '500.00'] as $paid) {
                [$order, $line, $manager] = $this->sale(payment: 'credit');
                $order->update(['transaction_type' => $type]);
                if ($paid !== '0.00') {
                    $order->creditPayments()->create([
                        'payment_number' => "DENY-{$type}-{$paid}", 'amount' => $paid,
                        'paid_at' => now(), 'recorded_by_id' => $manager->id,
                    ]);
                }
                Sanctum::actingAs($manager);
                $tables = ['orders', 'customers', 'credit_payments', 'refunds', 'refund_items', 'refund_sequences',
                    'refund_payouts', 'official_receipt_sequences', 'station_items', 'inventory_movements'];
                $snapshot = fn () => array_map(fn (string $table) => DB::table($table)->get()->toJson(), $tables);
                $before = $snapshot();
                $path = "/api/orders/{$order->id}";
                $intent = $this->refundRequest($line);
                // Recreate the retired quote format for this test without reopening Credit posting.
                $review = app(RefundEligibilityService::class)->evaluate($manager, $order->id);
                $draft = app(RefundDraftCalculator::class)->calculate(array_replace($review, ['payment_method' => 'cash']), 'PARTIAL', $intent['items']);
                unset($draft['policy_blocks']);
                $draft['receivable_cents'] = min($review['outstanding_cents'], $draft['refund_cents']);
                $draft['cash_component_cents'] = $draft['refund_cents'] - $draft['receivable_cents'];
                $draft['remaining_outstanding_cents'] = $review['outstanding_cents'] - $draft['receivable_cents'];
                $draft['gross_cents'] = 5000;
                $draft['discount_cents'] = 0;
                $funding = $draft['cash_component_cents'] > 0 ? RefundPayout::ACCOUNTING_REFUND_FUNDS : null;
                $intent['preview_token'] = hash_hmac('sha256', json_encode([$manager->id, $order->id, $draft, $funding], JSON_THROW_ON_ERROR), config('app.key'));
                $intent['payment_method'] = 'cash';
                $this->getJson("$path/refund-eligibility")->assertOk()
                    ->assertJsonPath('data.can_post', false)->assertJsonPath('data.posting_block', 'cash_only')
                    ->assertJsonPath('data.debt_only_available_cents', 0)
                    ->assertJsonPath('data.accounting_funded_testing_available_cents', 0)
                    ->assertJsonPath('data.restock_testing_enabled', false);
                $this->postJson("$path/refund-preview", ['scope' => 'FULL', 'payment_method' => 'cash'])
                    ->assertConflict()->assertJsonPath('message', 'Refunds are available for Cash transactions only.');
                $this->postJson("$path/refunds", $intent)->assertConflict()
                    ->assertJsonPath('message', 'Refunds are available for Cash transactions only.');
                $this->assertEquals($before, $snapshot());
            }
        }
    }

    private function submitRefund(string $url, array $intent): TestResponse
    {
        if (! isset($intent['preview_token']) && ! Refund::query()->where('idempotency_key', $intent['idempotency_key'] ?? '')->exists()) {
            $selection = array_intersect_key($intent, array_flip(['scope', 'items']));
            $preview = $this->postJson(substr($url, 0, -strlen('refunds')).'refund-preview', $selection);
            if ($preview->isSuccessful()) {
                $intent['preview_token'] = $preview->json('data.preview_token');
            }
        }

        return $this->postJson($url, $intent);
    }

    public function test_new_refunds_require_a_current_preview_and_recovery_does_not_require_a_new_quote(): void
    {
        config(['refunds.cash_before_remittance_testing' => true]);
        [$order, $line, $manager] = $this->sale();
        Sanctum::actingAs($manager);
        $url = "/api/orders/{$order->id}/refunds";
        $intent = $this->refundRequest($line);
        $this->postJson($url, $intent)->assertConflict();
        $this->assertDatabaseEmpty('refunds');

        $selection = array_intersect_key($intent, array_flip(['scope', 'items']));
        $key = config('app.key');
        config(['app.key' => '']);
        $this->postJson("/api/orders/{$order->id}/refund-preview", $selection)->assertServiceUnavailable();
        config(['app.key' => $key]);
        $preview = $this->postJson("/api/orders/{$order->id}/refund-preview", $selection)->assertOk()->json('data.preview_token');
        $otherManager = User::factory()->manager()->create(['station_id' => $order->station_id]);
        Sanctum::actingAs($otherManager);
        $this->postJson($url, $intent + ['preview_token' => $preview])->assertConflict();
        $this->assertDatabaseEmpty('refunds');

        Sanctum::actingAs($manager);
        $id = $this->postJson($url, $intent + ['preview_token' => $preview])->assertCreated()->json('data.id');
        $this->postJson($url, $intent)->assertOk()->assertJsonPath('data.id', $id);
        $manager->update(['is_active' => false]);
        $this->postJson($url, $intent)->assertForbidden();
        $this->assertDatabaseCount('refunds', 1);
    }

    public function test_cash_sale_refund_handover_and_remittance_reconcile_across_four_manila_days(): void
    {
        config(['refunds.cash_before_remittance_testing' => true]);
        $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00:00', 'Asia/Manila'));
        [$order, $line, $manager] = $this->sale();
        Sanctum::actingAs($manager);

        $this->travel(1)->day();
        $id = $this->submitRefund("/api/orders/{$order->id}/refunds", $this->refundRequest($line, '2.00'))
            ->assertCreated()->assertJsonPath('data.refund_amount', '100.00')->json('data.id');
        $this->postJson('/api/sale-remittances', ['order_ids' => [$order->id]])->assertConflict();

        $this->travel(1)->day();
        $this->postJson("/api/refunds/{$id}/confirm-payout", ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'FOUR-DAY'])
            ->assertOk()->assertJsonPath('data.payout.confirmed_amount', '100.00');
        $this->getJson('/api/reports/sales?period=today')->assertOk()->assertJsonPath('summary.economicRefunds', '0.00')
            ->assertJsonPath('summary.payoutsConfirmedInPeriod', '100.00');

        $this->travel(1)->day();
        $this->postJson('/api/sale-remittances', ['order_ids' => [$order->id], 'expected_total' => '400.00'])
            ->assertOk()->assertJsonPath('remitTotal', '400.00');
        $this->getJson('/api/daily-reading?date=2026-12-01')->assertOk()->assertJsonPath('total.amount', '500.00');
        $this->getJson('/api/daily-reading?date=2026-12-02')->assertOk()->assertJsonPath('total.amount', '-100.00');
        $this->getJson('/api/daily-reading?date=2026-12-03')->assertOk()->assertJsonPath('total.amount', '0.00');
        $this->getJson('/api/reports/sales?period=custom&from=2026-12-02&to=2026-12-02')->assertOk()
            ->assertJsonPath('refunds.data.0.payout.status', 'PENDING_PAYOUT');
        $this->assertSame('500.00', $order->fresh()->total_amount);
        $this->assertSame('2026-12-04', $order->fresh()->remitted_at->setTimezone('Asia/Manila')->toDateString());
        $this->assertDatabaseEmpty('inventory_movements');
    }

    public function test_refund_preview_expires_and_role_changes_require_a_fresh_preview(): void
    {
        config(['refunds.cash_before_remittance_testing' => true]);
        $this->freezeTime();
        [$order, $line, $manager] = $this->sale();
        Sanctum::actingAs($manager);
        $url = "/api/orders/{$order->id}";
        $intent = $this->refundRequest($line);
        $selection = array_intersect_key($intent, array_flip(['scope', 'items']));
        $token = $this->postJson($url.'/refund-preview', $selection)->assertOk()->json('data.preview_token');
        [$expiry, $signature] = explode('.', $token, 2);
        $this->travel(10)->minutes();
        $this->postJson($url.'/refunds', $intent + ['preview_token' => $token])->assertConflict();
        $this->postJson($url.'/refunds', $intent + ['preview_token' => ((int) $expiry + 600).'.'.$signature])->assertConflict();

        $token = $this->postJson($url.'/refund-preview', $selection)->assertOk()->json('data.preview_token');
        $manager->update(['role' => 'admin']);
        Sanctum::actingAs($manager->fresh());
        $this->postJson($url.'/refunds', $intent + ['preview_token' => $token])->assertConflict();
        $this->assertDatabaseEmpty('refunds');
        $this->assertDatabaseEmpty('refund_payouts');

        $token = $this->postJson($url.'/refund-preview', $selection)->assertOk()->json('data.preview_token');
        $id = $this->postJson($url.'/refunds', $intent + ['preview_token' => $token])->assertCreated()->json('data.id');
        $this->travel(10)->minutes();
        $this->postJson($url.'/refunds', $intent + ['preview_token' => $token])->assertOk()->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('refunds', 1);
    }

    private function sale(string $quantity = '10.00', string $total = '500.00', string $price = '50.00', string $payment = 'cash'): array
    {
        $station = Station::query()->create(['name' => uniqid('Station '), 'location' => 'CMU']);
        $cashier = User::factory()->endUser()->create(['station_id' => $station->id]);
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        $item = Item::query()->create(['item_code' => uniqid('ITM'), 'name' => 'HISTORICAL PRODUCT', 'units_backup' => 'PCS', 'unit' => 'PCS', 'price' => $price]);
        $customerId = $payment === 'credit' ? Customer::query()->create(['name' => 'Customer', 'address' => 'CMU'])->id : null;
        $order = Order::query()->create(['order_number' => uniqid('ORD'), 'or_number' => uniqid('OR#'), 'ordered_at' => now(), 'station_id' => $station->id, 'cashier_id' => $cashier->id, 'customer_id' => $customerId, 'payment_method' => $payment, 'subtotal_amount' => $total, 'total_amount' => $total]);
        $line = $order->orderItems()->create(['item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name, 'unit' => 'PCS', 'quantity' => $quantity, 'unit_price' => $price, 'subtotal' => $total]);

        return [$order, $line, $manager];
    }

    private function historicalRefund(Order $order, OrderItem $line, User $actor, string $quantity, string $net, string $debt, ?array $intent = null): Refund
    {
        $intent ??= $this->refundRequest($line, $quantity);
        $refund = $this->recordRefund($order, $line, $actor, $quantity, $net, receivable: $debt);
        $selection = $intent['scope'] === 'FULL' ? [] : [$line->id => ['quantity' => (int) bcmul($quantity, '100', 0), 'restock_quantity' => 0]];
        $refund->forceFill([
            'scope' => $intent['scope'], 'reason' => $intent['reason'], 'idempotency_key' => $intent['idempotency_key'],
            'request_fingerprint' => RefundRequestFingerprint::forOperation($order->id, $actor->id, $intent['scope'], $intent['reason'], $selection),
        ])->save();
        if (bccomp($net, $debt, 2) > 0) {
            $refund->payout()->save((new RefundPayout)->forceFill(['funding_source' => RefundPayout::ACCOUNTING_REFUND_FUNDS]));
        }

        return $refund;
    }

    private function recordRefund(Order $order, OrderItem $line, User $actor, string $quantity, string $net, string $discount = '0.00', string $receivable = '0.00'): Refund
    {
        return DB::transaction(function () use ($order, $line, $actor, $quantity, $net, $discount, $receivable) {
            $number = app(RefundNumberService::class)->next(now());
            $refund = (new Refund)->forceFill(['refund_number' => $number, 'order_id' => $order->id, 'station_id' => $order->station_id, 'processed_by_id' => $actor->id, 'processor_role' => $actor->role->value, 'scope' => 'PARTIAL', 'reason' => 'Fixture', 'refunded_at' => now(), 'refund_amount' => $net, 'receivable_adjustment_amount' => $receivable, 'cash_refund_amount' => bcsub($net, $receivable, 2), 'idempotency_key' => Str::uuid()->toString(), 'request_fingerprint' => hash('sha256', $number)]);
            $refund->save();
            (new RefundItem)->forceFill(['refund_id' => $refund->id, 'order_item_id' => $line->id, 'item_code_snapshot' => $line->item_code, 'item_name_snapshot' => $line->item_name, 'unit_snapshot' => $line->unit, 'refunded_quantity' => $quantity, 'historical_unit_price' => $line->unit_price, 'gross_refund_amount' => bcadd($net, $discount, 2), 'allocated_discount_amount' => $discount, 'refund_amount' => $net])->save();

            return $refund;
        });
    }

    private function assertRejected(callable $operation): void
    {
        try {
            DB::transaction($operation);
            $this->fail('Expected a database constraint to reject the write.');
        } catch (QueryException $error) {
            $this->assertContains((string) $error->getCode(), ['23000', 'HY000']);
        }
    }

    private function assertHttpStatus(int $status, callable $operation): void
    {
        try {
            $operation();
            $this->fail("Expected HTTP {$status}.");
        } catch (HttpException $error) {
            $this->assertSame($status, $error->getStatusCode());
        }
    }
}
