<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\Station;
use App\Models\User;
use App\Services\RefundReportingService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$db = DB::connection();
if (! $app->environment('testing') || $db->getDriverName() !== 'mysql' || ! preg_match('/^pos_refund_e_test_[a-f0-9]{16}$/', $db->getDatabaseName())) {
    throw new RuntimeException('Use only a disposable O.6E MySQL database.');
}

config(['database.connections.refund_report_writer' => $db->getConfig()]);
$writer = DB::connection('refund_report_writer');
$station = Station::query()->create(['name' => 'Snapshot Probe', 'location' => 'CMU']);
$actor = User::factory()->manager()->create(['station_id' => $station->id]);
$customer = Customer::query()->create(['name' => 'Snapshot Customer', 'address' => 'CMU']);
$order = Order::query()->create([
    'order_number' => 'O6E-SNAPSHOT', 'or_number' => 'O6E-SNAPSHOT-OR', 'ordered_at' => now(),
    'station_id' => $station->id, 'cashier_id' => $actor->id, 'customer_id' => $customer->id,
    'payment_method' => 'credit', 'subtotal_amount' => '500.00', 'total_amount' => '500.00',
]);
$expect = static function (mixed $expected, mixed $actual): void {
    if ($actual !== $expected) {
        throw new RuntimeException('Expected '.json_encode($expected).'; got '.json_encode($actual));
    }
};
$read = static function () use ($station, $order): array {
    $refunds = RefundReportingService::summary(RefundReportingService::scope($station->id));
    $paid = (int) bcmul((string) $order->creditPayments()->sum('amount'), '100', 0);

    return [$refunds['economic'], $refunds['pending'], $refunds['confirmed'], $paid];
};
$refundId = RefundReportingService::snapshot(function () use ($writer, $station, $actor, $order, $read, $expect): int {
    $expect([0, 0, 0, 0], $read());
    $id = $writer->transaction(function () use ($writer, $station, $actor, $order): int {
        $id = $writer->table('refunds')->insertGetId([
            'refund_number' => 'REF-O6E-SNAPSHOT', 'order_id' => $order->id, 'station_id' => $station->id,
            'processed_by_id' => $actor->id, 'processor_role' => 'manager', 'scope' => 'PARTIAL',
            'reason' => 'Read isolation fixture', 'refunded_at' => now(), 'refund_amount' => '50.00',
            'cash_refund_amount' => '50.00', 'receivable_adjustment_amount' => '0.00',
            'idempotency_key' => Str::uuid()->toString(), 'request_fingerprint' => hash('sha256', 'snapshot'),
            'created_at' => now(),
        ]);
        $writer->table('refund_payouts')->insert([
            'refund_id' => $id, 'funding_source' => 'ACCOUNTING_REFUND_FUNDS', 'created_at' => now(),
        ]);

        return $id;
    });
    $expect([0, 0, 0, 0], $read());

    return $id;
});
RefundReportingService::snapshot(function () use ($writer, $actor, $refundId, $read, $expect): void {
    $expect([5000, 5000, 0, 0], $read());
    $writer->table('refund_payouts')->where('refund_id', $refundId)->update([
        'paid_at' => now(), 'paid_by_id' => $actor->id, 'handover_reference' => 'SNAPSHOT-HANDOVER',
        'confirmation_key' => Str::uuid()->toString(),
    ]);
    $expect([5000, 5000, 0, 0], $read());
});
RefundReportingService::snapshot(function () use ($writer, $actor, $order, $read, $expect): void {
    $expect([5000, 0, 5000, 0], $read());
    $writer->table('credit_payments')->insert([
        'order_id' => $order->id, 'payment_number' => 'PAY-O6E-SNAPSHOT', 'amount' => '300.00',
        'paid_at' => now(), 'recorded_by_id' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $expect([5000, 0, 5000, 0], $read());
});
$expect([5000, 0, 5000, 30000], $read());
fwrite(STDOUT, "PASS: independent MySQL Refund, payout, and Credit Payment commits stayed outside open report snapshots and appeared in subsequent reads.\n");
