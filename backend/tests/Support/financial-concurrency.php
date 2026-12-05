<?php

use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Order;
use App\Models\Price;
use App\Models\Production;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
    [$url, $token, $body] = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
    $request = Request::create($url, 'POST', server: [
        'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token,
    ], content: json_encode($body, JSON_THROW_ON_ERROR));
    $kernel = $app->make(Kernel::class);
    $response = $kernel->handle($request);
    echo json_encode([$response->getStatusCode(), json_decode($response->getContent(), true)], JSON_THROW_ON_ERROR);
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

function job(User $user, string $url, array $body): Process
{
    $process = new Process([PHP_BINARY, __FILE__, 'worker']);
    $process->setInput(json_encode([$url, $user->createToken('finance-probe')->plainTextToken, $body], JSON_THROW_ON_ERROR));
    $process->setTimeout(20);

    return $process;
}

function race(string $label, string $table, int|string $key, array $workers, array $expected, string $column = 'id'): array
{
    DB::beginTransaction();
    try {
        DB::table($table)->where($column, $key)->lockForUpdate()->first();
        foreach ($workers as $worker) {
            $worker->start();
        }
        $deadline = microtime(true) + 10;
        do {
            $waiting = (int) DB::selectOne('SELECT COUNT(DISTINCT w.REQUESTING_THREAD_ID) AS count
                FROM performance_schema.data_lock_waits w
                JOIN performance_schema.data_locks l ON l.ENGINE_LOCK_ID = w.REQUESTING_ENGINE_LOCK_ID
                WHERE l.OBJECT_SCHEMA = DATABASE()')->count;
            if ($waiting === count($workers)) {
                break;
            }
            usleep(25000);
        } while (microtime(true) < $deadline);
    } finally {
        DB::rollBack();
    }
    $results = [];
    foreach ($workers as $worker) {
        $worker->wait();
        verify($worker->isSuccessful(), "$label: worker failed.");
        $results[] = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }
    $statuses = array_column($results, 0);
    sort($statuses);
    verify($waiting === count($workers) && in_array($statuses, $expected, true), "$label: waiters=$waiting, HTTP ".implode('/', $statuses));
    echo "$label: $waiting InnoDB waiters, HTTP ".implode('/', $statuses).PHP_EOL;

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
echo 'Financial and Production concurrency checks passed.'.PHP_EOL;
