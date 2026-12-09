<?php

// Run explicitly with php tests/Support/production_mysql_probe.php.
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\OperationalNotification;
use App\Models\Price;
use App\Models\Production;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

function selectProbeDatabase(string $schema): void
{
    if (! preg_match('/^pos_production_probe_[a-f0-9]{12}$/D', $schema)) {
        throw new RuntimeException('Expected a dedicated probe schema.');
    }
    config(['database.default' => 'mysql', 'database.connections.mysql.database' => $schema]);
    DB::purge('mysql');
}

if (($argv[1] ?? null) === 'request') {
    selectProbeDatabase($argv[2]);
    $input = json_decode((string) getenv('POS_PROBE_REQUEST'), true, flags: JSON_THROW_ON_ERROR);
    $request = Request::create($input['path'], 'POST', server: [
        'HTTP_AUTHORIZATION' => 'Bearer '.$input['token'],
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
    ], content: json_encode($input['body'], JSON_THROW_ON_ERROR));
    $response = $app->make(Kernel::class)->handle($request);
    echo $response->getStatusCode()."\n";
    exit;
}

function verify(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function race(string $schema, Station $station, array $requests): array
{
    $workers = [];
    DB::beginTransaction();
    try {
        Station::query()->whereKey($station->id)->lockForUpdate()->firstOrFail();
        foreach ($requests as $request) {
            $worker = new Process([PHP_BINARY, __FILE__, 'request', $schema],
                env: ['POS_PROBE_REQUEST' => json_encode($request, JSON_THROW_ON_ERROR)], timeout: 20);
            $worker->start();
            $workers[] = $worker;
        }
        $deadline = microtime(true) + 10;
        do {
            $waiting = DB::selectOne('select count(distinct t.trx_id) as total from information_schema.innodb_lock_waits w join information_schema.innodb_trx t on t.trx_id = w.requesting_trx_id join information_schema.processlist p on p.id = t.trx_mysql_thread_id where p.db = ?', [$schema])->total;
            if ((int) $waiting >= count($workers)) {
                break;
            }
            usleep(100_000);
        } while (microtime(true) < $deadline);
        verify((int) $waiting >= count($workers), 'Both workers must be waiting on the probe Station lock before release.');
    } finally {
        DB::rollBack();
    }
    $statuses = [];
    foreach ($workers as $worker) {
        $worker->wait();
        verify($worker->isSuccessful(), 'Worker failed: '.$worker->getErrorOutput());
        $statuses[] = (int) trim($worker->getOutput());
    }
    sort($statuses);

    return $statuses;
}

$schema = 'pos_production_probe_'.bin2hex(random_bytes(6));
$server = DB::connection('mysql')->getPdo();
$server->exec("CREATE DATABASE `$schema`");
try {
    selectProbeDatabase($schema);
    verify(Artisan::call('migrate', ['--force' => true]) === 0, 'Probe migrations failed.');
    $station = Station::query()->create(['name' => 'Probe', 'location' => 'Probe']);
    $recorder = User::factory()->production()->create(['station_id' => $station->id]);
    $costing = User::factory()->costing()->create(['station_id' => $station->id])->createToken('probe')->plainTextToken;
    $admin = User::factory()->admin()->create()->createToken('probe')->plainTextToken;
    $cashier = User::factory()->endUser()->create(['station_id' => $station->id])->createToken('probe')->plainTextToken;
    $item = Item::query()->create(['item_code' => 'PROBE', 'name' => 'Probe', 'units_backup' => 'pcs', 'unit' => 'pcs']);
    Price::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'amount' => '10.00', 'is_active' => true]);
    $makeConfirmation = function (string $quantity, string $token, ?Item $product = null) use ($station, $recorder, $item): array {
        $product ??= $item;
        $record = Production::query()->create([
            'station_id' => $station->id, 'delivered_by_id' => $recorder->id, 'delivery_number' => uniqid('PRD-'),
            'status' => Production::STATUS_PENDING_CONFIRMATION, 'delivered_at' => now(), 'submitted_at' => now(),
        ]);
        $line = $record->items()->create([
            'item_id' => $product->id, 'item_code' => $product->item_code, 'item_name' => $product->name, 'unit' => 'pcs', 'quantity_sent' => $quantity,
        ]);

        return ['path' => "/api/productions/{$record->id}/confirm", 'token' => $token,
            'body' => ['items' => [['id' => $line->id, 'quantityConfirmed' => $quantity]]]];
    };

    $first = $makeConfirmation('5.00', $costing);
    verify(race($schema, $station, [$first, array_replace($first, ['token' => $admin])]) === [200, 409], 'Duplicate confirmation outcomes differ.');
    verify(StationItem::query()->sole()->quantity === '5.00' && InventoryMovement::query()->count() === 1
        && OperationalNotification::query()->where('type', 'PRODUCTION_CONFIRMED')->count() === 1, 'Duplicate confirmation side effects differ.');
    echo "Same Production: HTTP 200/409, balance 5.00, one movement and one notice\n";

    verify(race($schema, $station, [$makeConfirmation('5.00', $costing), $makeConfirmation('7.00', $admin)]) === [200, 200], 'Separate confirmations failed.');
    verify(StationItem::query()->sole()->quantity === '17.00' && InventoryMovement::query()->count() === 3, 'Existing balance lost an update.');
    echo "Existing balance: HTTP 200/200, balance 17.00, two new movements\n";

    $item = Item::query()->create(['item_code' => 'PROBE-NEW', 'name' => 'New Probe', 'units_backup' => 'pcs', 'unit' => 'pcs']);
    $newRequests = [$makeConfirmation('5.00', $costing, $item), $makeConfirmation('7.00', $admin, $item)];
    verify(race($schema, $station, $newRequests) === [200, 200], 'First-balance confirmations failed.');
    verify(StationItem::query()->where('item_id', $item->id)->sole()->quantity === '12.00', 'First-balance postings differ.');
    echo "First balance: HTTP 200/200, one row with 12.00\n";

    $saleItem = Item::query()->where('item_code', 'PROBE')->sole();
    $sale = ['path' => '/api/pos/checkout', 'token' => $cashier, 'body' => [
        'paymentMethod' => 'cash', 'cashReceived' => '100.00',
        'items' => [['itemId' => $saleItem->id, 'quantity' => '5.00', 'expectedUnitPrice' => '10.00']],
    ]];
    verify(race($schema, $station, [$makeConfirmation('10.00', $costing), $sale]) === [200, 201], 'Production and checkout race failed.');
    verify(StationItem::query()->where('item_id', $saleItem->id)->sole()->quantity === '22.00'
        && InventoryMovement::query()->where('type', 'SALE')->sole()->quantity_change === '-5.00'
        && InventoryMovement::query()->where('type', 'PRODUCTION')->count() === 6, 'Production and checkout balance or movements differ.');
    echo "Production and checkout: HTTP 200/201, balance 22.00, one Production and one sale movement\n";
} catch (Throwable $failure) {
    fwrite(STDERR, $failure->getMessage().PHP_EOL);
    $probeFailed = true;
} finally {
    DB::purge('mysql');
    $server->exec("DROP DATABASE `$schema`");
}

exit(empty($probeFailed) ? 0 : 1);
