<?php

use App\Enums\AuditAction;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Order;
use App\Models\Price;
use App\Models\Production;
use App\Models\Refund;
use App\Models\RefundPayout;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use App\Services\RefundNumberService;
use App\Services\RefundPostingService;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $exception): void {
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(1);
});
if (DB::connection()->getDriverName() !== 'mysql'
    || ! preg_match('/^pos_finance_probe_[a-f0-9]{32}$/D', DB::connection()->getDatabaseName())) {
    throw new RuntimeException('A disposable pos_finance_probe_ MySQL database is required.');
}

if (($argv[1] ?? null) === 'worker') {
    [$url, $token, $body, $method] = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
    $request = Request::create($url, $method, server: [
        'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token,
    ], content: json_encode($body, JSON_THROW_ON_ERROR));
    $kernel = $app->make(Kernel::class);
    $response = $kernel->handle($request);
    $remittanceIds = $url === '/api/sale-remittances' ? ($body['order_ids'] ?? []) : [];
    echo json_encode([$response->getStatusCode(), json_decode($response->getContent(), true), $url, $remittanceIds], JSON_THROW_ON_ERROR);
    $kernel->terminate($request, $response);
    exit;
}

function verify(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function fixture(string $name, Item $item, string $quantity): array
{
    $station = Station::query()->create(['name' => $name, 'location' => 'Probe']);
    $stock = StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => $quantity]);
    Price::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'amount' => '20.00', 'is_active' => true]);

    return [$station, $stock, User::factory()->endUser()->create(['station_id' => $station->id])];
}

function job(?User $user, string $url, array $body, string $method = 'POST'): Process
{
    if (preg_match('~^/api/orders/(\d+)/refunds$~D', $url, $matches) && ! isset($body['preview_token'])) {
        try {
            $preview = app(RefundPostingService::class)->preview($user, Order::findOrFail($matches[1]), $body);
            $body['preview_token'] = $preview['preview_token'];
        } catch (HttpExceptionInterface $error) {
            if ($error->getStatusCode() === 503) {
                throw $error;
            }
            // The request itself still exercises write-boundary authorization and validation.
        }
    }
    $process = new Process([PHP_BINARY, __FILE__, 'worker']);
    $process->setInput(json_encode([$url, $user?->createToken('finance-probe')->plainTextToken, $body, $method], JSON_THROW_ON_ERROR));
    $process->setTimeout(20);

    return $process;
}

function waitForWorkers(int $expected): int
{
    $deadline = microtime(true) + 10;
    do {
        $waiting = (int) DB::selectOne('SELECT COUNT(DISTINCT w.REQUESTING_THREAD_ID) AS count
            FROM performance_schema.data_lock_waits w
            JOIN performance_schema.data_locks l ON l.ENGINE_LOCK_ID = w.REQUESTING_ENGINE_LOCK_ID
            WHERE l.OBJECT_SCHEMA = DATABASE()')->count;
        if ($waiting === $expected) {
            return $waiting;
        }
        usleep(25000);
    } while (microtime(true) < $deadline);

    return $waiting;
}

function race(string $label, string $table, int|string|array $key, array $workers, array $expected, string $column = 'id', ?Closure $beforeRelease = null, ?Closure $additionalLock = null, bool $queueInOrder = false): array
{
    $lastAuditId = AuditLog::query()->max('id') ?? 0;
    $lastPaymentId = DB::table('credit_payments')->max('id') ?? 0;
    $confirmedBefore = DB::table('refund_payouts')->whereNotNull('paid_at')->pluck('refund_id')->all();
    DB::beginTransaction();
    try {
        DB::table($table)->whereIn($column, (array) $key)->orderBy($column)->lockForUpdate()->get();
        $additionalLock?->__invoke();
        foreach ($workers as $index => $worker) {
            $worker->start();
            if ($queueInOrder) {
                verify(waitForWorkers($index + 1) === $index + 1, "$label: worker did not queue.");
            }
        }
        $waiting = waitForWorkers(count($workers));
        if ($beforeRelease) {
            $beforeRelease();
            DB::commit();
        }
    } finally {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
    }
    $results = [];
    foreach ($workers as $worker) {
        $worker->wait();
        verify($worker->isSuccessful(), "$label: worker failed.");
        $results[] = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }
    $statuses = array_column($results, 0);
    sort($statuses);
    $errors = array_filter(array_map(fn ($result) => $result[1]['message'] ?? null, $results));
    verify($waiting === count($workers) && in_array($statuses, $expected, true),
        "$label: waiters=$waiting, HTTP ".implode('/', $statuses).' '.implode(' | ', $errors));
    $events = AuditLog::query()->where('id', '>', $lastAuditId)->get();
    $expectedKeys = DB::table('credit_payments')->where('id', '>', $lastPaymentId)->pluck('id')
        ->map(fn ($id) => 'payment:'.$id)->all();
    $voidOrders = [];
    $expectedAccountEvents = 0;
    foreach ($results as [$status, $payload, $url, $remittanceIds]) {
        if ($status === 200 && ($url === '/api/login' || preg_match('~^/api/users/\d+(?:/status)?$~D', $url))) {
            $expectedAccountEvents++;
        }
        if ($status === 201 && $url === '/api/items') {
            $expectedKeys[] = 'product:'.$payload['item']['id'].':created';
        }
        if ($status === 200 && preg_match('~^/api/items/(\d+)/approve$~D', $url, $matches)) {
            $expectedKeys[] = 'product:'.$matches[1].':approved';
        }
        if ($status === 200 && preg_match('~^/api/productions/(\d+)/submit$~D', $url, $matches)) {
            $expectedKeys[] = 'production:'.$matches[1].':submitted';
        }
        if ($status === 200 && preg_match('~^/api/prices/\d+/activate$~D', $url)) {
            $expectedKeys[] = null;
        }
        if ($status === 200 && preg_match('~^/api/productions/(\d+)$~D', $url, $matches)) {
            $expectedKeys[] = 'production:'.$matches[1].':revision:'.$payload['production']['draftRevision'];
        }
        if ($status === 201 && $url === '/api/prices') {
            $expectedKeys[] = 'price:'.$payload['price']['id'].':created';
        }
        if ($status === 200 && preg_match('~^/api/productions/\d+/confirm$~D', $url)) {
            $expectedKeys[] = 'production:'.$payload['production']['id'].':confirmed';
        }
        if ($status === 201 && $url === '/api/spoilages') {
            $expectedKeys[] = 'spoilage:'.$payload['spoilage']['id'];
        }
        if ($status === 201 && $url === '/api/pos/checkout') {
            $expectedKeys[] = 'sale:'.$payload['order']['id'];
        }
        if ($status === 201 && str_ends_with($url, '/refunds')) {
            $expectedKeys[] = 'refund:'.$payload['data']['id'].':recorded';
        }
        if ($status === 200 && str_ends_with($url, '/confirm-payout') && ! in_array($payload['data']['id'], $confirmedBefore)) {
            $expectedKeys[] = 'refund:'.$payload['data']['id'].':handover';
        }
        if ($status === 200 && $url === '/api/sale-remittances') {
            $expectedKeys[] = 'remittance:first-order:'.min($remittanceIds);
        }
        if ($status === 200 && str_ends_with($url, '/void')) {
            $voidOrders[] = $payload['order']['id'];
        }
    }
    $expectedKeys = array_values(array_unique($expectedKeys));
    $accountEvents = $events->filter(fn (AuditLog $event) => in_array($event->module, [AuditModule::UserManagement, AuditModule::Authentication], true));
    verify($accountEvents->count() === $expectedAccountEvents, "$label: account audit count differed from committed outcomes.");
    $recordedKeys = $events->diff($accountEvents)->where('module', '!==', AuditModule::OrTransactions)->where('action', '!==', AuditAction::TakenOver)->pluck('event_key')->all();
    $recordedVoids = $events->where('module', AuditModule::OrTransactions)->pluck('entity_id')->all();
    sort($expectedKeys);
    sort($recordedKeys);
    sort($voidOrders);
    sort($recordedVoids);
    verify($expectedKeys === $recordedKeys && $voidOrders === $recordedVoids,
        "$label: audit events did not match the committed operations.");
    echo "$label: $waiting InnoDB waiters, HTTP ".implode('/', $statuses).', audit events '.$events->count().PHP_EOL;

    return $results;
}

$item = Item::query()->create(['item_code' => 'PROBE', 'name' => 'Probe item', 'units_backup' => 'pc', 'unit' => 'pc']);
$admin = User::factory()->admin()->create();
$cash = fn (string $quantity) => ['items' => [['itemId' => $item->id, 'quantity' => $quantity, 'expectedUnitPrice' => '20.00']], 'paymentMethod' => 'cash', 'cashReceived' => '200.00'];
$checkout = '/api/pos/checkout';

foreach ([['5.00', '4.00', '4.00', '1.00', [201, 422]], ['10.00', '3.00', '4.00', '3.00', [201, 201]]] as [$stock, $qtyA, $qtyB, $remaining, $statuses]) {
    [$station, $balance, $a] = fixture('Stock '.$stock, $item, $stock);
    $b = User::factory()->endUser()->create(['station_id' => $station->id]);
    race('Checkout with '.$stock.' stock', 'station_items', $balance->id, [job($a, $checkout, $cash($qtyA)), job($b, $checkout, $cash($qtyB))], [$statuses]);
    $count = count(array_filter($statuses, fn ($status) => $status === 201));
    verify($balance->fresh()->quantity === $remaining && Order::query()->where('station_id', $station->id)->count() === $count
        && InventoryMovement::query()->where('station_item_id', $balance->id)->where('type', 'SALE')->count() === $count, 'Checkout balances or movement count failed.');
}

[$stationA, $balanceA, $a] = fixture('Credit A', $item, '10.00');
[$stationB, $balanceB, $b] = fixture('Credit B', $item, '10.00');
$customer = Customer::query()->create(['name' => 'Shared Customer', 'address' => 'Probe', 'credit_limit' => '500.00']);
$order = fn (string $number, string $total) => Order::query()->create([
    'order_number' => $number, 'ordered_at' => now(), 'station_id' => $stationA->id, 'cashier_id' => $a->id,
    'customer_id' => $customer->id, 'payment_method' => 'credit', 'total_amount' => $total,
]);
$order('PROBE-CREDIT', '400.00');
$credit = array_replace($cash('4.00'), ['paymentMethod' => 'credit', 'cashReceived' => null, 'customerId' => $customer->id]);
race('Cross-Station credit ceiling', 'customers', $customer->id, [job($a, $checkout, $credit), job($b, $checkout, $credit)], [[201, 422]]);
verify((float) $customer->orders()->sum('total_amount') === 480.0
    && (float) $balanceA->fresh()->quantity + (float) $balanceB->fresh()->quantity === 16.0, 'Global credit or stock invariant failed.');

$receivable = $order('PROBE-PAYMENT', '100.00');
$payment = ['amount' => '80.00', 'paid_at' => now('Asia/Manila')->format('Y-m-d\TH:i')];
$pay = fn (Order $order, array $body) => job($admin, "/api/credit-orders/{$order->id}/payments", $body);
$void = fn (Order $order) => job($admin, "/api/orders/{$order->id}/void", ['reason' => 'Probe']);
race('Concurrent credit payments', 'orders', $receivable->id, [$pay($receivable, $payment), $pay($receivable, $payment)], [[201, 409]]);
verify($receivable->creditPayments()->count() === 1 && (float) $receivable->creditPayments()->sum('amount') === 80.0, 'Overpayment invariant failed.');

$receiptItem = Item::query()->create(['item_code' => 'PROBE-OR', 'name' => 'Receipt item', 'units_backup' => 'pc', 'unit' => 'pc']);
[, $receiptBalance, $receiptCashier] = fixture('Receipt Station', $receiptItem, '10.00');
$receiptCart = $cash('1.00');
$receiptCart['items'][0]['itemId'] = $receiptItem->id;
$receipts = race('Cross-Station O.R allocation', 'official_receipt_sequences', now('Asia/Manila')->toDateString(), [
    job($a, $checkout, $cash('1.00')), job($receiptCashier, $checkout, $receiptCart),
], [[201, 201]], 'sequence_date');
$numbers = array_map(fn ($result) => $result[1]['order']['orNumber'], $receipts);
verify(count(array_unique($numbers)) === 2 && abs((int) substr($numbers[0], -6) - (int) substr($numbers[1], -6)) === 1, 'Shared O.R sequence failed.');

$prices = race('Price change versus checkout', 'stations', $stationA->id, [
    job($admin, '/api/prices', ['station_id' => $stationA->id, 'item_id' => $item->id, 'amount' => '25.00']),
    job($a, $checkout, $cash('1.00')),
], [[201, 201], [201, 409]]);
verify($item->fresh()->activePriceAmountForStation($stationA->id) === '25.00'
    && $item->fresh()->activePriceAmountForStation($stationB->id) === '20.00', 'Price scope failed.');
if ($prices[1][0] === 201) {
    verify($prices[1][1]['order']['items'][0]['unitPrice'] === '20.00', 'Wrong historical sale price.');
}

$creditVoid = $customer->orders()->whereNotNull('or_number')->firstOrFail();
race('Credit payment versus full void', 'orders', $creditVoid->id, [
    $void($creditVoid), $pay($creditVoid, array_replace($payment, ['amount' => '20.00'])),
], [[200, 409], [201, 409]]);
verify($creditVoid->creditPayments()->count() === ($creditVoid->fresh()->status === 'VOIDED' ? 0 : 1), 'Void and payment both took effect.');

$cashVoid = Order::query()->findOrFail($receipts[0][1]['order']['id']);
$before = (float) $balanceA->fresh()->quantity;
race('Repeated full void', 'orders', $cashVoid->id, [$void($cashVoid), $void($cashVoid)], [[200, 409]]);
verify((float) $balanceA->fresh()->quantity === $before + 1.0, 'Repeated void restored stock twice.');

$remittance = Order::query()->findOrFail($receipts[1][1]['order']['id']);
$before = (float) $receiptBalance->fresh()->quantity;
race('Full void versus remittance', 'orders', $remittance->id, [
    $void($remittance), job($admin, '/api/sale-remittances', ['order_ids' => [$remittance->id]]),
], [[200, 409]]);
$remittance->refresh();
$wasVoided = $remittance->status === 'VOIDED';
verify($wasVoided === ($remittance->remitted_at === null)
    && (float) $receiptBalance->fresh()->quantity === $before + ($wasVoided ? 1.0 : 0.0), 'Void and remittance both took effect.');

$competing = Order::query()->create([
    'order_number' => 'PROBE-REMIT-COMPETING', 'ordered_at' => now(), 'station_id' => $stationA->id,
    'cashier_id' => $a->id, 'payment_method' => 'cash', 'total_amount' => '20.00',
]);
$batch = ['order_ids' => [$competing->id]];
race('Duplicate Sale Remittance', 'orders', $competing->id, [
    job($admin, '/api/sale-remittances', $batch), job($admin, '/api/sale-remittances', $batch),
], [[200, 409]]);
verify($competing->fresh()->remitted_by_id === $admin->id, 'The winning remittance was not recorded.');

$productionStation = Station::query()->create(['name' => 'Production Probe', 'location' => 'Probe']);
$recorder = User::factory()->production()->create(['station_id' => $productionStation->id]);
$costing = User::factory()->costing()->create(['station_id' => $productionStation->id]);
$producedItem = Item::query()->create(['item_code' => 'PROBE-PRODUCTION', 'name' => 'Produced item', 'units_backup' => 'pc', 'unit' => 'pc']);
Price::query()->create(['station_id' => $productionStation->id, 'item_id' => $producedItem->id, 'amount' => '20.00', 'is_active' => true]);

function pendingProduction(Station $station, User $recorder, Item $item, string $number, string $quantity): Production
{
    $production = Production::query()->create([
        'station_id' => $station->id, 'delivery_number' => $number, 'status' => Production::STATUS_PENDING_CONFIRMATION,
        'delivered_by_id' => $recorder->id, 'delivered_at' => now(), 'submitted_at' => now(),
        'production_date' => now('Asia/Manila')->toDateString(),
    ]);
    $production->items()->create([
        'item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name, 'unit' => $item->units_backup,
        'quantity_sent' => $quantity,
    ]);

    return $production;
}

$confirm = fn (Production $production, string $quantity) => job($costing, "/api/productions/{$production->id}/confirm", [
    'items' => [['id' => $production->items()->sole()->id, 'quantityConfirmed' => $quantity]],
]);
$firstProduction = pendingProduction($productionStation, $recorder, $producedItem, 'PRD-PROBE-1', '5.00');
race('Duplicate Production confirmation', 'item_deliveries', $firstProduction->id, [
    $confirm($firstProduction, '5.00'), $confirm($firstProduction, '5.00'),
], [[200, 409]]);
$producedBalance = StationItem::query()->where('station_id', $productionStation->id)->where('item_id', $producedItem->id)->sole();
verify($producedBalance->quantity === '5.00' && InventoryMovement::query()->where('station_item_id', $producedBalance->id)->where('type', 'PRODUCTION')->count() === 1,
    'Duplicate Production confirmation changed stock twice.');

$newItem = Item::query()->create(['item_code' => 'PROBE-FIRST-STOCK', 'name' => 'New stock item', 'units_backup' => 'pc', 'unit' => 'pc']);
Price::query()->create(['station_id' => $productionStation->id, 'item_id' => $newItem->id, 'amount' => '20.00', 'is_active' => true]);
$secondProduction = pendingProduction($productionStation, $recorder, $newItem, 'PRD-PROBE-2', '3.00');
$thirdProduction = pendingProduction($productionStation, $recorder, $newItem, 'PRD-PROBE-3', '4.00');
race('Concurrent Production first stock posting', 'stations', $productionStation->id, [
    $confirm($secondProduction, '3.00'), $confirm($thirdProduction, '4.00'),
], [[200, 200]]);
$newBalance = StationItem::query()->where('station_id', $productionStation->id)->where('item_id', $newItem->id)->sole();
verify($newBalance->quantity === '7.00' && InventoryMovement::query()->where('station_item_id', $newBalance->id)->where('type', 'PRODUCTION')->count() === 2,
    'Concurrent Production posting did not create one correct balance.');

// The removed Credit posting capability is now a denial invariant, including under actual contention.

$refundOrder = function (string $number, ?Customer $buyer = null) use ($stationB, $b, $item): Order {
    $buyer ??= Customer::query()->create(['name' => $number, 'address' => 'Probe', 'credit_limit' => '100.00']);
    $sale = Order::query()->create([
        'order_number' => $number, 'ordered_at' => now(), 'station_id' => $stationB->id, 'cashier_id' => $b->id,
        'customer_id' => $buyer->id, 'payment_method' => 'credit', 'total_amount' => '100.00',
    ]);
    $sale->orderItems()->create([
        'item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name,
        'unit' => 'PC', 'quantity' => '5.00', 'unit_price' => '20.00', 'subtotal' => '100.00',
    ]);

    return $sale;
};
$refundBody = fn () => ['idempotency_key' => Str::uuid()->toString(), 'scope' => 'FULL', 'reason' => 'Probe'];
$refund = fn (Order $order, array $body) => job($admin, "/api/orders/{$order->id}/refunds", $body);
$sale = $refundOrder('CREDIT-DENIED');
$intent = $refundBody();
$responses = race('Concurrent identical Credit Refunds are denied', 'orders', $sale->id, [
    $refund($sale, $intent), $refund($sale, $intent),
], [[409, 409]]);
verify(! $sale->refunds()->exists() && $responses[0][1]['message'] === RefundPostingService::CASH_ONLY_MESSAGE
    && $responses[1][1]['message'] === RefundPostingService::CASH_ONLY_MESSAGE, 'Credit denial changed under contention.');

$sale = $refundOrder('CREDIT-DENIED-PAYMENT');
$results = race('Credit Refund denial versus payment', 'orders', $sale->id, [
    $refund($sale, $refundBody()), $pay($sale, $payment),
], [[201, 409]]);
verify($results[0][0] === 409 && ! $sale->refunds()->exists() && $sale->creditPayments()->sole()->amount === '80.00',
    'A denied Refund changed the collected amount.');

$sale = $refundOrder('CREDIT-DENIED-VOID');
$results = race('Credit Refund denial versus ordinary Void', 'orders', $sale->id, [
    $refund($sale, $refundBody()), $void($sale),
], [[200, 409]]);
verify($results[0][0] === 409 && ! $sale->refunds()->exists() && $sale->fresh()->status === 'VOIDED',
    'Cash-only posting changed ordinary Credit Void behavior.');

$sale = $refundOrder('CREDIT-DENIED-CHECKOUT');
$cart = array_replace($credit, ['customerId' => $sale->customer_id]);
$cart['items'][0]['expectedUnitPrice'] = '25.00';
race('Denied Credit Refund cannot free cross-Station checkout capacity', 'orders', $sale->id, [
    $refund($sale, $refundBody()), job($a, $checkout, $cart),
], [[409, 422]], additionalLock: fn () => Customer::query()->lockForUpdate()->findOrFail($sale->customer_id));
verify(! $sale->refunds()->exists() && $sale->customer->orders()->count() === 1,
    'A denied Refund created Credit capacity for another Station.');

if (RefundPostingService::cashTestingEnabled()) {
    $cashOrder = function (string $number) use ($stationB, $b, $item): Order {
        $sale = Order::query()->create([
            'order_number' => $number, 'ordered_at' => now(), 'station_id' => $stationB->id, 'cashier_id' => $b->id,
            'payment_method' => 'cash', 'subtotal_amount' => '100.00', 'total_amount' => '100.00', 'cash_received' => '100.00',
        ]);
        $sale->orderItems()->create([
            'item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name,
            'unit' => 'PC', 'quantity' => '5.00', 'unit_price' => '20.00', 'subtotal' => '100.00',
        ]);

        return $sale;
    };
    $cashRefundBody = fn () => ['idempotency_key' => Str::uuid()->toString(), 'scope' => 'FULL', 'reason' => 'Cash probe'];
    $cashRefund = fn (Order $order, array $body, ?User $actor = null) => job($actor ?? $admin, "/api/orders/{$order->id}/refunds", $body);
    $remit = fn (Order $sale) => job($admin, '/api/sale-remittances', ['order_ids' => [$sale->id]]);
    $cashConfirmation = fn () => ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'PROBE-HANDOVER'];
    $confirmCash = fn (Order $sale, array $body, ?User $actor = null) => job($actor ?? $admin, '/api/refunds/'.$sale->refunds()->sole()->id.'/confirm-payout', $body);
    $postPartial = function (Order $sale) use ($cashRefund, $cashRefundBody): void {
        $worker = $cashRefund($sale, array_replace($cashRefundBody(), [
            'scope' => 'PARTIAL', 'items' => [['order_item_id' => $sale->orderItems()->sole()->id, 'quantity' => '1.00']],
        ]));
        $worker->mustRun();
        verify(json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR)[0] === 201, 'Partial Cash Refund setup failed.');
    };

    foreach ([true, false] as $sameKey) {
        $sale = $cashOrder($sameKey ? 'CASH-SAME' : 'CASH-COMPETING');
        $payload = $cashRefundBody();
        race($sameKey ? 'Same Cash Refund key' : 'Competing Cash Refunds', 'orders', $sale->id, [
            $cashRefund($sale, $payload), $cashRefund($sale, $sameKey ? $payload : $cashRefundBody()),
        ], $sameKey ? [[200, 201]] : [[201, 409]]);
        verify($sale->refunds()->count() === 1 && $sale->refunds()->sole()->payout()->count() === 1, 'More than one Cash Refund or payout obligation posted.');
    }

    foreach ([true, false] as $full) {
        $sale = $cashOrder($full ? 'CASH-FULL-VOID' : 'CASH-PARTIAL-VOID');
        $line = $sale->orderItems()->sole();
        race($full ? 'Cash Refund versus Full Void' : 'Cash Refund versus Partial Void', 'orders', $sale->id, [
            $cashRefund($sale, $cashRefundBody()),
            $full ? $void($sale) : job($admin, "/api/orders/{$sale->id}/items/{$line->id}/void", ['quantity' => '1.00', 'reason' => 'Probe']),
        ], [[200, 409], [201, 409]]);
        verify($sale->refunds()->exists() !== ($sale->itemVoids()->exists() || $sale->fresh()->status === 'VOIDED'),
            'Refund and Void both modified a sale after its preview.');
    }

    $otherA = $cashOrder('CASH-CROSS-KEY-A');
    $otherB = $cashOrder('CASH-CROSS-KEY-B');
    $body = $cashRefundBody();
    race('Same Cash Refund key across Orders', 'orders', [$otherA->id, $otherB->id], [
        $cashRefund($otherA, $body), $cashRefund($otherB, $body),
    ], [[201, 409]]);
    verify($otherA->refunds()->count() + $otherB->refunds()->count() === 1, 'Global Cash Refund key recorded twice.');

    foreach ([true, false] as $refundFirst) {
        $sale = $cashOrder($refundFirst ? 'CASH-REFUND-FIRST' : 'CASH-REMIT-FIRST');
        $workers = [$cashRefund($sale, $cashRefundBody()), $remit($sale)];
        $results = race($refundFirst ? 'Refund wins before remittance' : 'Remittance wins before Refund', 'orders', $sale->id,
            $refundFirst ? $workers : array_reverse($workers), $refundFirst ? [[201, 409]] : [[200, 409]], queueInOrder: true);
        verify($results[1][0] === 409 && $sale->refunds()->exists() === $refundFirst
            && ($sale->fresh()->remitted_at === null) === $refundFirst, 'Both operations modified the same Cash sale.');
        if ($refundFirst) {
            verify($sale->refunds()->sole()->payout()->sole()->funding_source === RefundPayout::UNREMITTED_CASH, 'Wrong retained cash funding.');
        }
    }

    $sale = $cashOrder('CASH-CONFIRM-REMIT');
    $postPartial($sale);
    $outcomes = race('Cash payout confirmation versus remittance', 'orders', $sale->id, [
        $confirmCash($sale, $cashConfirmation()), $remit($sale),
    ], [[200, 200], [200, 409]]);
    verify($outcomes[1][0] !== 200 || $outcomes[1][1]['remitTotal'] === '80.00', 'Remittance missed the confirmed cash payout.');

    $sale = $cashOrder('CASH-CONFIRM-SAME');
    $postPartial($sale);
    $confirmation = $cashConfirmation();
    $outcomes = race('Duplicate Cash payout confirmation', 'orders', $sale->id, [
        $confirmCash($sale, $confirmation), $confirmCash($sale, $confirmation),
    ], [[200, 200]]);
    verify($outcomes[0][1]['data']['payout'] === $outcomes[1][1]['data']['payout'], 'Duplicate payout replaced confirmation.');

    $sale = $cashOrder('CASH-MANAGER-TRANSFER');
    $manager = User::factory()->manager()->create(['station_id' => $stationB->id]);
    $transfer = fn () => DB::table('users')->where('id', $manager->id)->update(['station_id' => $stationA->id]);
    race('Manager transfer during Cash Refund', 'users', $manager->id, [
        $cashRefund($sale, $cashRefundBody(), $manager),
    ], [[409]], beforeRelease: $transfer);
    verify(! $sale->refunds()->exists(), 'Transferred Manager posted a Cash Refund.');
    $postPartial($sale);
    $manager->refresh()->update(['station_id' => $stationB->id]);
    race('Manager transfer during payout confirmation', 'users', $manager->id, [
        $confirmCash($sale, $cashConfirmation(), $manager),
    ], [[409]], beforeRelease: $transfer);
    verify($sale->refunds()->sole()->payout()->sole()->paid_at === null, 'Transferred Manager confirmed a payout.');

    $saleA = $cashOrder('CASH-NUMBER-A');
    $saleB = $cashOrder('CASH-NUMBER-B');
    $numbers = race('Cross-Order Cash Refund numbering', 'refund_sequences', now('Asia/Manila')->toDateString(), [
        $cashRefund($saleA, $cashRefundBody()), $cashRefund($saleB, $cashRefundBody()),
    ], [[201, 201]], 'sequence_date');
    verify($numbers[0][1]['data']['refund_number'] !== $numbers[1][1]['data']['refund_number'], 'Cash Refund numbers collided.');
}

if (RefundPostingService::accountingFundedTestingEnabled()) {
    $settledOrder = function (string $number, string $method = 'credit', bool $remitted = false) use ($stationB, $b, $item, $admin): Order {
        $buyer = $method === 'credit'
            ? Customer::query()->create(['name' => $number, 'address' => 'Probe', 'credit_limit' => '200.00'])
            : null;
        $sale = Order::query()->create([
            'order_number' => $number, 'ordered_at' => now(), 'station_id' => $stationB->id, 'cashier_id' => $b->id,
            'customer_id' => $buyer?->id, 'payment_method' => $method, 'total_amount' => '500.00',
            'remitted_at' => $remitted ? now() : null, 'remitted_by_id' => $remitted ? $admin->id : null,
        ]);
        $sale->orderItems()->create([
            'item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name,
            'unit' => 'PC', 'quantity' => '5.00', 'unit_price' => '100.00', 'subtotal' => '500.00',
        ]);
        if ($buyer) {
            $sale->creditPayments()->create([
                'payment_number' => 'PAY-'.$number, 'amount' => '300.00', 'paid_at' => now(), 'recorded_by_id' => $admin->id,
            ]);
        }

        return $sale;
    };
    $refundIntent = fn () => ['idempotency_key' => Str::uuid()->toString(), 'scope' => 'FULL', 'reason' => 'Institutional probe'];
    $postRefund = fn (Order $sale, array $body, ?User $actor = null) => job($actor ?? $admin, "/api/orders/{$sale->id}/refunds", $body);
    $confirmIntent = fn () => ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'INSTITUTIONAL-PROBE'];
    $confirmRefund = fn (Order $sale, array $body, ?User $actor = null) => job($actor ?? $admin, '/api/refunds/'.$sale->refunds()->sole()->id.'/confirm-payout', $body);
    $historicalPayout = function (Order $sale) use ($admin): void {
        DB::transaction(function () use ($sale, $admin) {
            $line = $sale->orderItems()->sole();
            $number = app(RefundNumberService::class)->next(now());
            $refund = new Refund;
            $refund->forceFill([
                'refund_number' => $number, 'order_id' => $sale->id, 'station_id' => $sale->station_id,
                'processed_by_id' => $admin->id, 'processor_role' => $admin->role->value, 'scope' => 'FULL',
                'reason' => 'Historical Cash payout fixture', 'refunded_at' => now(), 'refund_amount' => '500.00',
                'receivable_adjustment_amount' => '0.00', 'cash_refund_amount' => '500.00',
                'idempotency_key' => Str::uuid()->toString(), 'request_fingerprint' => hash('sha256', $number),
            ])->save();
            $refund->refundItems()->getRelated()->forceFill([
                'refund_id' => $refund->id, 'order_item_id' => $line->id, 'item_code_snapshot' => $line->item_code,
                'item_name_snapshot' => $line->item_name, 'unit_snapshot' => $line->unit, 'refunded_quantity' => '5.00',
                'restock_quantity' => '0.00', 'historical_unit_price' => $line->unit_price, 'gross_refund_amount' => '500.00',
                'allocated_discount_amount' => '0.00', 'refund_amount' => '500.00',
            ])->save();
            $refund->payout()->save((new RefundPayout)->forceFill(['funding_source' => RefundPayout::ACCOUNTING_REFUND_FUNDS]));
        });
    };

    $sale = $settledOrder('INST-REMITTED-COMPETING', 'cash', true);
    race('Competing remitted Cash Refunds', 'orders', $sale->id, [
        $postRefund($sale, $refundIntent()), $postRefund($sale, $refundIntent()),
    ], [[409, 409]]);
    verify(! $sale->refunds()->exists(), 'A new remitted Cash Refund posted.');

    $sale = $settledOrder('INST-REMITTED-VOID', 'cash', true);
    race('Remitted Cash Refund versus Void', 'orders', $sale->id, [
        $postRefund($sale, $refundIntent()), $void($sale),
    ], [[409, 409]]);
    verify(! $sale->refunds()->exists() && ! $sale->itemVoids()->exists(), 'A remitted sale was adjusted.');
    $historicalPayout($sale);
    $handover = $confirmIntent();
    $outcomes = race('Duplicate accounting-funded confirmation', 'orders', $sale->id, [
        $confirmRefund($sale, $handover), $confirmRefund($sale, $handover),
    ], [[200, 200]]);
    verify($outcomes[0][1]['data']['payout'] === $outcomes[1][1]['data']['payout'], 'Accounting-funded confirmation was overwritten.');

    $sale = $settledOrder('INST-REMITTED-PAYOUT', 'cash', true);
    $historicalPayout($sale);
    $other = $settledOrder('INST-UNRELATED-REMITTANCE', 'cash');
    $outcomes = race('Accounting-funded payout versus unrelated remittance', 'orders', [$sale->id, $other->id], [
        $confirmRefund($sale, $confirmIntent()), job($admin, '/api/sale-remittances', ['order_ids' => [$other->id]]),
    ], [[200, 200]]);
    verify($outcomes[1][1]['remitTotal'] === '500.00', 'Accounting-funded payout affected unrelated Cash.');

    $sale = $settledOrder('INST-MANAGER-TRANSFER', 'cash', true);
    $manager = User::factory()->manager()->create(['station_id' => $stationB->id]);
    $transfer = fn () => DB::table('users')->where('id', $manager->id)->update(['station_id' => $stationA->id]);
    race('Manager transfer during remitted Cash Refund', 'users', $manager->id, [
        $postRefund($sale, $refundIntent(), $manager),
    ], [[409]], beforeRelease: $transfer);
    verify(! $sale->refunds()->exists(), 'Transferred Manager posted a remitted Cash Refund.');
    $historicalPayout($sale);
    $manager->refresh()->update(['station_id' => $stationB->id]);
    race('Manager transfer during accounting-funded payout', 'users', $manager->id, [
        $confirmRefund($sale, $confirmIntent(), $manager),
    ], [[409]], beforeRelease: $transfer);
    verify($sale->refunds()->sole()->payout()->sole()->paid_at === null, 'Transferred Manager confirmed an accounting-funded payout.');
}

if (RefundPostingService::completeEligibilityTestingEnabled()) {
    $product = Item::query()->create(['item_code' => 'REFUND-C4', 'name' => 'Refund C4', 'units_backup' => 'PC', 'unit' => 'PC', 'approval_status' => Item::APPROVAL_APPROVED]);
    [$station, $inventory, $cashier] = fixture('Refund C4 Station', $product, '10.00');
    $createSale = function (string $number, string $method = 'cash', string $type = 'SALE', string $discount = '0.00', ?Item $item = null) use ($station, $product, $cashier): Order {
        $item ??= $product;
        $buyer = $method === 'credit'
            ? Customer::query()->create(['name' => $number, 'address' => 'Probe', 'credit_limit' => '100.00'])
            : null;
        $sale = Order::query()->create([
            'order_number' => $number, 'ordered_at' => now(), 'station_id' => $station->id, 'cashier_id' => $cashier->id,
            'customer_id' => $buyer?->id, 'payment_method' => $method, 'transaction_type' => $type,
            'subtotal_amount' => '100.00', 'discount_amount' => $discount, 'total_amount' => bcsub('100.00', $discount, 2),
            'misc_reference_number' => $type === 'MISC' ? $number : null,
        ]);
        $sale->orderItems()->create([
            'item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name,
            'unit' => 'PC', 'quantity' => '3.00', 'unit_price' => '33.33', 'subtotal' => '100.00',
        ]);

        return $sale;
    };
    $full = fn () => ['idempotency_key' => Str::uuid()->toString(), 'scope' => 'FULL', 'reason' => 'C4 probe'];
    $post = fn (Order $sale, array $payload, ?User $actor = null) => job($actor ?? $admin, "/api/orders/{$sale->id}/refunds", $payload);
    $partial = fn (Order $sale, string $quantity = '1.00', string $restock = '0.00') => array_replace($full(), [
        'scope' => 'PARTIAL', 'items' => [['order_item_id' => $sale->orderItems()->sole()->id, 'quantity' => $quantity, 'restock_quantity' => $restock]],
    ]);
    $finish = function (Process $worker, int $status): array {
        $worker->mustRun();
        [$actual, $payload] = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        verify($actual === $status, "C4 probe setup expected HTTP $status, received $actual.");

        return $payload;
    };
    $sale = $createSale('C4-DISCOUNT', discount: '9.99');
    $already = $finish($post($sale, $partial($sale, '2.00')), 201)['data']['refund_amount'];
    race('Competing discounted residual Cash Refunds', 'orders', $sale->id, [
        $post($sale, $full()), $post($sale, $full()),
    ], [[201, 409]]);
    verify($already === '60.00' && bcadd((string) $sale->refunds()->sum('refund_amount'), '0', 2) === '90.01',
        'Discounted concurrent Refunds did not preserve the final cent.');

    $sale = $createSale('C4-PARTIAL-OVERLAP');
    race('Competing partial Refunds exceed the remaining quantity', 'orders', $sale->id, [
        $post($sale, $partial($sale, '2.00')), $post($sale, $partial($sale, '2.00')),
    ], [[201, 422]]);
    verify($sale->refunds()->sole()->refundItems()->sole()->refunded_quantity === '2.00', 'Competing partial Refunds exceeded sold quantity.');

    $sale = $createSale('C4-CLIENT-FUNDING');
    race('Concurrent Accounting-funded Refund requests are denied', 'orders', $sale->id, [
        $post($sale, $full() + ['funding_source' => RefundPayout::ACCOUNTING_REFUND_FUNDS]),
        $post($sale, $full() + ['funding_source' => RefundPayout::ACCOUNTING_REFUND_FUNDS]),
    ], [[422, 422]]);
    verify(! $sale->refunds()->exists(), 'Client funding choice posted a Refund.');

    $sale = $createSale('C4-MISC-COMPETING', type: 'MISC');
    race('Competing Cash MISC Refunds', 'orders', $sale->id, [
        $post($sale, $full()), $post($sale, $full()),
    ], [[201, 409]]);
    verify($sale->refunds()->count() === 1, 'MISC Refund was duplicated.');

    $sale = $createSale('C4-MISC-PAYMENT', 'credit', 'MISC');
    $outcomes = race('Credit MISC Refund denial versus payment', 'orders', $sale->id, [
        $post($sale, $full()), $pay($sale, $payment),
    ], [[201, 409]]);
    verify($outcomes[0][0] === 409 && ! $sale->refunds()->exists() && $sale->creditPayments()->sole()->amount === '80.00',
        'A denied Credit MISC Refund changed collection.');

    $cart = ['items' => [['itemId' => $product->id, 'quantity' => '1.00', 'expectedUnitPrice' => '20.00']],
        'paymentMethod' => 'cash', 'cashReceived' => '20.00'];

    $sale = $createSale('C4-MISC-REMIT', 'cash', 'MISC');
    $remit = fn (Order $order) => job($admin, '/api/sale-remittances', ['order_ids' => [$order->id]]);
    $outcomes = race('Cash MISC Refund versus remittance', 'orders', $sale->id, [
        $post($sale, $full()), $remit($sale),
    ], [[201, 409], [200, 409]]);
    verify($sale->refunds()->exists() !== ($sale->fresh()->remitted_at !== null), 'Cash MISC posted after its funding changed.');
    if ($outcomes[0][0] === 201) {
        verify($sale->refunds()->sole()->payout()->sole()->funding_source === 'UNREMITTED_CASH', 'Wrong Cash MISC payout funding.');
    }

    $sale = $createSale('C4-RESTOCK-REPLAY');
    $intent = $partial($sale, '2.00', '1.00');
    race('Identical Refund restock requests', 'orders', $sale->id, [
        $post($sale, $intent), $post($sale, $intent),
    ], [[200, 201]]);
    verify($sale->refunds()->sole()->refundItems()->sole()->restockMovement()->count() === 1, 'Refund replay created more than one movement.');

    $sale = $createSale('C4-RESTOCK-CHECKOUT');
    $before = $inventory->fresh()->quantity;
    $cashCart = array_replace($cart, ['paymentMethod' => 'cash', 'customerId' => null, 'cashReceived' => '20.00']);
    race('Refund restock versus checkout stock', 'stations', $station->id, [
        $post($sale, $partial($sale, '2.00', '2.00')), job($cashier, $checkout, $cashCart),
    ], [[201, 201]]);
    verify($inventory->fresh()->quantity === bcadd($before, '1.00', 2), 'Restock and checkout did not reconcile stock.');

    $sale = $createSale('C4-RESTOCK-SPOILAGE');
    $before = $inventory->fresh()->quantity;
    race('Refund restock versus Spoilage', 'stations', $station->id, [
        $post($sale, $partial($sale, '2.00', '2.00')), job($admin, '/api/spoilages', [
            'stationId' => $station->id, 'items' => [['itemId' => $product->id, 'quantity' => '1.00']],
        ]),
    ], [[201, 201]]);
    verify($inventory->fresh()->quantity === bcadd($before, '1.00', 2), 'Restock and Spoilage did not reconcile stock.');

    $sale = $createSale('C4-RESTOCK-PRODUCTION');
    $recorder = User::factory()->production()->create(['station_id' => $station->id]);
    $costing = User::factory()->costing()->create(['station_id' => $station->id]);
    $batch = pendingProduction($station, $recorder, $product, 'C4-PRODUCTION', '3.00');
    $before = $inventory->fresh()->quantity;
    race('Refund restock versus Production', 'stations', $station->id, [
        $post($sale, $partial($sale, '2.00', '2.00')),
        job($costing, "/api/productions/{$batch->id}/confirm", ['items' => [['id' => $batch->items()->sole()->id, 'quantityConfirmed' => '3.00']]]),
    ], [[200, 201]]);
    verify($inventory->fresh()->quantity === bcadd($before, '5.00', 2), 'Restock and Production did not reconcile stock.');

    $new = Item::query()->create(['item_code' => 'C4-FIRST-BALANCE', 'name' => 'First balance', 'units_backup' => 'PC', 'unit' => 'PC', 'approval_status' => Item::APPROVAL_APPROVED]);
    $first = $createSale('C4-FIRST-ROW-A', item: $new);
    $second = $createSale('C4-FIRST-ROW-B', item: $new);
    race('Concurrent first Refund inventory row', 'stations', $station->id, [
        $post($first, $partial($first, '2.00', '2.00')), $post($second, $partial($second, '2.00', '2.00')),
    ], [[201, 201]]);
    $created = StationItem::query()->where('station_id', $station->id)->where('item_id', $new->id)->sole();
    verify($created->quantity === '4.00' && $created->movements()->where('type', 'REFUND_RESTOCK')->count() === 2,
        'First stock row was duplicated or lost a restoration.');

    $sale = $createSale('C4-TRANSFER-RESTOCK');
    $manager = User::factory()->manager()->create(['station_id' => $station->id]);
    race('Manager transfer during Refund restock', 'users', $manager->id, [
        $post($sale, $partial($sale, '1.00', '1.00'), $manager),
    ], [[409]], beforeRelease: fn () => DB::table('users')->where('id', $manager->id)->update(['station_id' => $stationB->id]));
    verify(! $sale->refunds()->exists(), 'Transferred Manager restored stock.');

    $sale = $createSale('C4-SESSION-REVOKED');
    $manager = User::factory()->manager()->create(['station_id' => $station->id]);
    race('Session revocation during authorized Refund', 'users', $manager->id, [
        $post($sale, $partial($sale), $manager),
    ], [[401]], beforeRelease: fn () => $manager->tokens()->delete());
    verify(! $sale->refunds()->exists(), 'A revoked bearer session posted a Refund.');

    foreach ([['role' => 'accounting'], ['is_active' => false]] as $change) {
        $sale = $createSale('C4-OPERATOR-'.array_key_first($change));
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        race('Operator '.array_key_first($change).' changes during Refund', 'users', $manager->id, [
            $post($sale, $partial($sale), $manager),
        ], [[403]], beforeRelease: fn () => DB::table('users')->where('id', $manager->id)->update($change));
        verify(! $sale->refunds()->exists(), 'An operator whose access changed posted a Refund.');
    }

    $sale = $createSale('C4-PAYOUT-DUPLICATE', 'cash', discount: '5.00');
    $id = $finish($post($sale, $full()), 201)['data']['id'];
    $confirmBody = ['idempotency_key' => Str::uuid()->toString(), 'handover_reference' => 'C4-REPLAY'];
    $outcomes = race('Concurrent discounted payout confirmation', 'orders', $sale->id, [
        job($admin, "/api/refunds/{$id}/confirm-payout", $confirmBody), job($admin, "/api/refunds/{$id}/confirm-payout", $confirmBody),
    ], [[200, 200]]);
    verify($outcomes[0][1]['data']['payout'] === $outcomes[1][1]['data']['payout'], 'Discounted payout was confirmed twice.');
}

$recorder = User::factory()->production()->create(['station_id' => $productionStation->id]);
$costing = User::factory()->costing()->create(['station_id' => $productionStation->id]);
$product = Item::query()->create([
    'item_code' => 'PROBE-PENDING-OPS', 'name' => 'Pending operations', 'units_backup' => 'pc', 'unit' => 'pc',
    'approval_status' => Item::APPROVAL_PENDING, 'requested_by_station_id' => $stationA->id,
]);
$approve = "/api/items/{$product->id}/approve";
race('Duplicate product approval', 'items', $product->id, [job($admin, $approve, []), job($admin, $approve, [])], [[200, 409]]);
verify($product->fresh()->approval_status === Item::APPROVAL_APPROVED, 'Product approval did not persist.');
$duplicateProduct = ['item_code' => 'PROBE-RACE-PRODUCT', 'name' => 'Competing Product', 'units_backup' => 'pc',
    'unit' => 'pc', 'shortcut_station_id' => $stationA->id];
$productResults = race('Competing Product with the same Item Code', 'stations', $stationA->id, [
    job($admin, '/api/items', $duplicateProduct),
    job($admin, '/api/items', array_replace($duplicateProduct, ['item_code' => 'probe-race-product'])),
], [[201, 422]]);
$loser = collect($productResults)->first(fn ($result) => $result[0] === 422);
verify($loser[1] === [
    'message' => 'The item code has already been taken.',
    'errors' => ['item_code' => ['The item code has already been taken.']],
], 'Concurrent duplicate did not return the field validation response.');
verify(Item::query()->where('item_code', 'PROBE-RACE-PRODUCT')->count() === 1, 'Duplicate Product committed.');

$newPrice = ['station_id' => $stationA->id, 'item_id' => $item->id, 'amount' => '28.00'];
race('Duplicate price creation', 'stations', $stationA->id, [job($admin, '/api/prices', $newPrice), job($admin, '/api/prices', $newPrice)], [[201, 422]]);
$historical = $item->prices()->where('station_id', $stationA->id)->where('is_active', false)->firstOrFail();
$activation = "/api/prices/{$historical->id}/activate";
race('Duplicate historical price activation', 'stations', $stationA->id, [job($admin, $activation, []), job($admin, $activation, [])], [[200, 409]]);
verify($item->prices()->where('station_id', $stationA->id)->where('is_active', true)->sole()->id === $historical->id, 'Station Price activation was not exclusive.');

$draft = Production::query()->create([
    'delivery_number' => 'PROBE-OPS-SUBMIT', 'status' => Production::STATUS_DRAFT, 'station_id' => $productionStation->id,
    'delivered_by_id' => $recorder->id, 'delivered_at' => now(),
]);
$draft->items()->create(['item_id' => $producedItem->id, 'item_code' => $producedItem->item_code, 'item_name' => $producedItem->name,
    'unit' => $producedItem->units_backup, 'quantity_sent' => '2.00']);
$submit = "/api/productions/{$draft->id}/submit";
race('Duplicate Production submission', 'item_deliveries', $draft->id, [job($recorder, $submit, []), job($recorder, $submit, [])], [[200, 409]]);

[$spoilStation, $spoilStock, $spoilCashier] = fixture('Operations Spoilage race', $item, '5.00');
$spoil = ['stationId' => $spoilStation->id, 'items' => [['itemId' => $item->id, 'quantity' => '4.00']]];
race('Competing Spoilage deductions', 'station_items', $spoilStock->id, [job($admin, '/api/spoilages', $spoil), job($admin, '/api/spoilages', $spoil)], [[201, 409]]);
verify($spoilStock->fresh()->quantity === '1.00', 'Competing Spoilage deducted stock twice.');
[$spoilStation, $spoilStock, $spoilCashier] = fixture('Operations Spoilage checkout race', $item, '5.00');
$spoil['stationId'] = $spoilStation->id;
race('Spoilage versus checkout', 'station_items', $spoilStock->id, [job($admin, '/api/spoilages', $spoil), job($spoilCashier, $checkout, $cash('4.00'))], [[201, 409], [201, 422]]);
verify($spoilStock->fresh()->quantity === '1.00', 'Checkout and Spoilage overspent stock.');

$managerForDraft = User::factory()->manager()->create(['station_id' => $productionStation->id]);
$draft = pendingProduction($productionStation, $recorder, $producedItem, 'PRD-PROBE-DRAFT-EDIT', '2.00');
$draft->update(['status' => Production::STATUS_DRAFT]);
$draftPath = "/api/productions/{$draft->id}";
$edit = ['draftRevision' => $draft->fresh()->draft_revision, 'items' => [['itemId' => $producedItem->id, 'quantity' => '3.00']]];
$beforeTakeovers = AuditLog::query()->where('action', 'TAKEN_OVER')->count();
race('Manager takeover versus Production recorder edit', 'item_deliveries', $draft->id, [
    job($managerForDraft, $draftPath, $edit, 'PUT'), job($recorder, $draftPath, $edit, 'PUT'),
], [[200, 409]]);
$managerOwns = $draft->fresh()->taken_over_by_id === $managerForDraft->id;
verify(AuditLog::query()->where('action', 'TAKEN_OVER')->count() === $beforeTakeovers + (int) $managerOwns
    && $draft->items()->sole()->quantity_sent === '3.00', 'Concurrent edit or takeover was recorded incorrectly.');

$draft = pendingProduction($productionStation, $recorder, $producedItem, 'PRD-PROBE-DRAFT-SUBMIT', '2.00');
$draft->update(['status' => Production::STATUS_DRAFT]);
$draftPath = "/api/productions/{$draft->id}";
$edit['draftRevision'] = $draft->fresh()->draft_revision;
$beforeTakeovers = AuditLog::query()->where('action', 'TAKEN_OVER')->count();
race('Manager takeover edit versus Production submission', 'item_deliveries', $draft->id, [
    job($managerForDraft, $draftPath, $edit, 'PUT'), job($recorder, "$draftPath/submit", ['draftRevision' => $draft->fresh()->draft_revision]),
], [[200, 409]]);
$managerOwns = $draft->fresh()->taken_over_by_id === $managerForDraft->id;
verify(AuditLog::query()->where('action', 'TAKEN_OVER')->count() === $beforeTakeovers + (int) $managerOwns
    && ($draft->fresh()->status === Production::STATUS_DRAFT) === $managerOwns, 'Submission did not respect the winning draft revision.');

$procashier = User::factory()->endUser()->create(['station_id' => $productionStation->id]);
$batch = pendingProduction($productionStation, $recorder, $producedItem, 'PRD-PROBE-SALE-CONTENTION', '3.00');
$cart = $cash('4.00');
$cart['items'][0]['itemId'] = $producedItem->id;
race('Production confirmation versus checkout', 'stations', $productionStation->id, [
    $confirm($batch, '3.00'), job($procashier, $checkout, $cart),
], [[200, 201]]);
verify($producedBalance->fresh()->quantity === '4.00', 'Production and checkout did not reconcile to 4.00.');

[$priceRaceStation, $priceRaceStock, $priceRaceCashier] = fixture('Historical Price checkout race', $item, '5.00');
$activationPrice = Price::query()->create(['station_id' => $priceRaceStation->id, 'item_id' => $item->id, 'amount' => '21.00', 'is_active' => false]);
race('Historical Price activation versus checkout', 'stations', $priceRaceStation->id, [
    job($admin, "/api/prices/{$activationPrice->id}/activate", []), job($priceRaceCashier, $checkout, $cash('1.00')),
], [[200, 201], [200, 409]]);
verify($activationPrice->fresh()->is_active && $item->prices()->where('station_id', $priceRaceStation->id)->where('is_active', true)->count() === 1,
    'Checkout contention caused conflicting active Prices.');

$adminStation = Station::create(['name' => 'Admin audit probe home', 'location' => 'Probe']);
$otherStation = Station::create(['name' => 'Admin audit probe away', 'location' => 'Probe']);
$managementActor = User::factory()->manager()->create(['station_id' => $adminStation->id]);
$employeeData = fn (User $employee, string $name) => [
    'name' => $name, 'role' => $employee->role->value, 'email' => $employee->email,
    'sex' => $employee->sex, 'station_id' => $employee->station_id,
];

foreach ([
    ['Admin promotion versus Manager edit', ['role' => 'manager'], AuditAction::RoleChanged],
    ['Admin transfer versus Manager edit', ['station_id' => $otherStation->id], AuditAction::StationChanged],
] as [$label, $changes, $action]) {
    $target = User::factory()->endUser()->create(['station_id' => $adminStation->id]);
    $url = '/api/users/'.$target->id;
    race($label, 'users', $target->id, [
        job($admin, $url, array_replace($employeeData($target, 'Admin edit'), $changes), 'PUT'),
        job($managementActor, $url, $employeeData($target, 'Manager edit'), 'PUT'),
    ], [[200, 404]], queueInOrder: true);
    $event = AuditLog::where('entity_type', 'USER')->where('entity_id', $target->id)->sole();
    verify($event->action === $action && $event->user_id === $admin->id
        && $event->new_values['role'] === $target->fresh()->role->value
        && $event->new_values['station_id'] === $target->fresh()->station_id
        && $target->fresh()->name === 'Admin edit', "$label: final account and audit did not agree.");
}

$target = User::factory()->endUser()->create(['station_id' => $adminStation->id]);
$url = '/api/users/'.$target->id;
race('Competing authorized account updates', 'users', $target->id, [
    job($admin, $url, $employeeData($target, 'First committed edit'), 'PUT'),
    job($managementActor, $url, $employeeData($target, 'Second committed edit'), 'PUT'),
], [[200, 200]], queueInOrder: true);
$events = AuditLog::where('entity_type', 'USER')->where('entity_id', $target->id)->orderBy('id')->get();
verify($events[0]->new_values['name'] === 'First committed edit'
    && $events[1]->old_values['name'] === 'First committed edit'
    && $events[1]->new_values['name'] === $target->fresh()->name, 'Authorized account updates did not preserve the committed before/after chain.');

foreach ([
    ['Role changes during Manager request', ['role' => UserRole::EndUser->value]],
    ['Account deactivation during Manager request', ['is_active' => false]],
] as [$label, $change]) {
    $actor = User::factory()->manager()->create(['station_id' => $adminStation->id]);
    $target = User::factory()->endUser()->create(['station_id' => $adminStation->id]);
    race($label, 'users', $actor->id, [
        job($actor, '/api/users/'.$target->id, $employeeData($target, 'Stale actor edit'), 'PUT'),
    ], [[403]], beforeRelease: function () use ($actor, $change) {
        $actor->update($change);
        $actor->tokens()->delete();
    });
    verify($target->fresh()->name === $target->name, "$label: stale authority changed the employee.");
}

$target = User::factory()->endUser()->create(['station_id' => $adminStation->id]);
race('Sign-in queued before account deactivation', 'users', $target->id, [
    job(null, '/api/login', ['email' => $target->email, 'password' => 'password']),
    job($admin, '/api/users/'.$target->id.'/status', ['is_active' => false], 'PATCH'),
], [[200, 200]], queueInOrder: true);
$event = AuditLog::where('entity_id', $target->id)->where('module', AuditModule::UserManagement)->sole();
verify(! $target->fresh()->is_active && $target->tokens()->count() === 0
    && $event->metadata['sessions_revoked'] === 1, 'Deactivation left a concurrently issued token active.');

$target = User::factory()->endUser()->create(['station_id' => $adminStation->id]);
$target->createToken('existing-session');
$url = '/api/users/'.$target->id;
race('Password reset versus authorized Station transfer', 'users', $target->id, [
    job($admin, $url, $employeeData($target, 'Password reset') + ['password' => 'probe-new-password', 'password_confirmation' => 'probe-new-password'], 'PUT'),
    job($admin, $url, array_replace($employeeData($target, 'Station transfer'), ['station_id' => $otherStation->id]), 'PUT'),
], [[200, 200]], queueInOrder: true);
$events = AuditLog::where('entity_id', $target->id)->where('module', AuditModule::UserManagement)->orderBy('id')->get();
verify($events[0]->action === AuditAction::PasswordReset && $events[0]->metadata['sessions_revoked'] === 1
    && $events[1]->action === AuditAction::StationChanged && Hash::check('probe-new-password', $target->fresh()->password)
    && $target->fresh()->station_id === $otherStation->id && $target->tokens()->count() === 0,
    'The competing Station transfer lost a password reset or left a session active.');

echo 'Financial, Production and administrative concurrency checks passed.'.PHP_EOL;
