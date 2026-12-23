<?php

use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use App\Services\RefundPostingService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$db = DB::connection()->getDatabaseName();
if (! $app->environment('testing') || DB::getDriverName() !== 'sqlite'
    || ! is_file($db) || ! preg_match('/^pos-refund-ui-[a-f0-9]{32}\.sqlite$/D', basename($db))
    || User::query()->exists() || Order::query()->exists()) {
    throw new RuntimeException('Use a fresh, migrated pos-refund-ui-<32 hex characters>.sqlite testing database.');
}
if (! RefundPostingService::cashTestingEnabled() || ! RefundPostingService::accountingFundedTestingEnabled()
    || ! RefundPostingService::completeEligibilityTestingEnabled()) {
    throw new RuntimeException('The isolated Refund capabilities must be enabled before preparing fixtures.');
}

$fixtures = DB::transaction(function () {
    $main = Station::query()->create(['name' => 'Main Gate Lab', 'location' => 'CMU']);
    $other = Station::query()->create(['name' => 'Annex Lab', 'location' => 'CMU']);
    $accounts = [];
    foreach (['admin', 'manager', 'cashier', 'accounting', 'production', 'costing', 'annex'] as $role) {
        $accounts[$role] = User::factory()->create([
            'name' => ucfirst($role).' Refund Lab',
            'role' => $role === 'annex' ? 'manager' : $role,
            'email' => $role.'@refund.test',
            'station_id' => $role === 'admin' ? null : ($role === 'annex' ? $other->id : $main->id),
        ]);
    }

    $item = Item::query()->create([
        'item_code' => 'LAB-50', 'name' => 'LAB HISTORICAL PRODUCT',
        'units_backup' => 'PCS', 'unit' => 'PCS', 'price' => '85.00',
        'approval_status' => Item::APPROVAL_APPROVED, 'is_active' => true,
    ]);
    foreach ([$main, $other] as $station) {
        StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '100.00']);
    }

    $customer = Customer::query()->create(['name' => 'Credit Refund Lab', 'address' => 'CMU']);
    $fixtures = [];
    foreach (['PARTIAL', 'FULL', 'SENIOR', 'MISC', 'VOID', 'PENDING', 'REMITTED', 'CREDIT', 'CREDIT-MISC', 'ANNEX', 'LONG'] as $scenario) {
        $credit = str_starts_with($scenario, 'CREDIT');
        $misc = str_ends_with($scenario, 'MISC');
        $senior = $scenario === 'SENIOR';
        $total = $scenario === 'LONG' ? '2000.00' : '500.00';
        $order = Order::query()->create([
            'order_number' => 'LAB-'.$scenario, 'or_number' => 'OR-LAB-'.$scenario,
            'ordered_at' => now(), 'station_id' => $scenario === 'ANNEX' ? $other->id : $main->id,
            'cashier_id' => $accounts['cashier']->id, 'customer_id' => $credit ? $customer->id : null,
            'payment_method' => $credit ? 'credit' : 'cash', 'transaction_type' => $misc ? 'MISC' : 'SALE',
            'misc_reference_number' => $misc ? 'MISC-LAB-'.$scenario : null,
            'misc_payer_name' => $misc ? 'Lab organization' : null,
            'misc_description' => $misc ? 'Refund lab fixture' : null,
            'subtotal_amount' => $total, 'total_amount' => $senior ? '450.00' : $total,
            'discount_amount' => $senior ? '50.00' : '0.00',
            'senior_count' => $senior ? 1 : 0, 'customer_count' => $senior ? 2 : 1,
            'senior_name' => $senior ? 'Senior Lab' : null, 'senior_id_number' => $senior ? 'LAB-SENIOR' : null,
            'remitted_at' => $scenario === 'REMITTED' ? now() : null,
            'remitted_by_id' => $scenario === 'REMITTED' ? $accounts['manager']->id : null,
        ]);
        $count = $scenario === 'LONG' ? 40 : 1;
        for ($number = 1; $number <= $count; $number++) {
            $line = $order->orderItems()->create([
                'item_id' => $item->id, 'item_code' => $item->item_code,
                'item_name' => $count === 1 ? $item->name : sprintf('Historical Product %02d — Long label for print', $number),
                'unit' => 'PCS', 'quantity' => $count === 1 ? '10.00' : '1.00',
                'unit_price' => '50.00', 'subtotal' => $count === 1 ? $total : '50.00',
            ]);
        }

        if ($scenario === 'VOID') {
            $order->update(['status' => 'PARTIALLY_VOIDED']);
            $line->voids()->create([
                'order_id' => $order->id, 'quantity' => '2.00', 'amount' => '100.00',
                'reason' => 'Lab fixture Partial Void', 'voided_by_id' => $accounts['manager']->id, 'voided_at' => now(),
            ]);
        }
        if ($scenario === 'CREDIT') {
            $order->creditPayments()->create([
                'payment_number' => 'PAY-LAB-FULL', 'amount' => $total,
                'recorded_by_id' => $accounts['accounting']->id, 'paid_at' => now(),
            ]);
        }
        $fixtures[$scenario] = ['order' => $order->id, 'line' => $line->id];
    }

    return ['orders' => $fixtures, 'manager' => $accounts['manager']];
});

$pending = $fixtures['orders']['PENDING'];
$selection = ['scope' => 'PARTIAL', 'items' => [['order_item_id' => $pending['line'], 'quantity' => '1.00']]];
$manager = $fixtures['manager'];
$order = Order::query()->findOrFail($pending['order']);
$service = app(RefundPostingService::class);
$preview = $service->preview($manager, $order, $selection);
Auth::setUser($manager);
$service->post($manager, $order, $selection + [
    'reason' => 'Pending handover fixture',
    'idempotency_key' => (string) Str::uuid(),
    'preview_token' => $preview['preview_token'],
]);

echo json_encode($fixtures['orders'], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
