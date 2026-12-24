<?php

use App\Http\Controllers\Api\AccountingDashboardController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CashierReportController;
use App\Http\Controllers\Api\CreditMonitoringController;
use App\Http\Controllers\Api\CreditPaymentController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DailyReadingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\OperationalNotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderVoidController;
use App\Http\Controllers\Api\PosCheckoutController;
use App\Http\Controllers\Api\PosItemController;
use App\Http\Controllers\Api\PriceController;
use App\Http\Controllers\Api\ProductionController;
use App\Http\Controllers\Api\RefundController;
use App\Http\Controllers\Api\SaleRemittanceController;
use App\Http\Controllers\Api\SalesReportController;
use App\Http\Controllers\Api\SpoilageController;
use App\Http\Controllers\Api\StationController;
use App\Http\Controllers\Api\StationItemController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Prefix: /api (Laravel default)
| Versioning: unversioned for now — do not introduce /api/v1 until required.
|
| Public: /api/health, /api/login
| Protected (Sanctum): /api/logout, /api/current-user
|
*/

Route::get('/health', [HealthController::class, 'show']);

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index']);
        Route::get('/audit-logs/export', [AuditLogController::class, 'export']);
        Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->whereNumber('auditLog');
    });
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/current-user', [AuthController::class, 'currentUser']);
    Route::patch('/current-user', [AuthController::class, 'updateProfile']);
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('role:admin,manager');
    Route::get('/accounting-dashboard', [AccountingDashboardController::class, 'index'])->middleware('role:admin,accounting');
    Route::get('/reports/sales', [SalesReportController::class, 'index'])->middleware('role:admin,accounting,manager');
    Route::get('/reports/sales/export', [SalesReportController::class, 'export'])->middleware('role:admin,accounting,manager');
    Route::get('/reports/sales/{order}', [SalesReportController::class, 'show'])->middleware('role:admin,accounting,manager');
    Route::get('/reports/cashiers', [CashierReportController::class, 'index'])->middleware('role:admin,cashier,accounting,manager,costing');
    Route::get('/pos/items', [PosItemController::class, 'index'])->middleware('role:admin,cashier,manager');
    Route::get('/pos/shortcuts', [PosItemController::class, 'shortcuts'])->middleware('role:admin,cashier,manager');
    Route::get('/pos/station-inventory', [PosItemController::class, 'stationInventory'])->middleware('role:admin,cashier,manager');
    Route::post('/pos/checkout', [PosCheckoutController::class, 'store'])->middleware('role:admin,cashier,manager');
    Route::get('/orders', [OrderController::class, 'index'])->middleware('role:admin,cashier,manager');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->middleware('role:admin,cashier,manager');
    Route::post('/orders/{order}/void', [OrderVoidController::class, 'full'])->middleware('role:admin,cashier,manager');
    Route::post('/orders/{order}/items/void', [OrderVoidController::class, 'items'])->middleware('role:admin,cashier,manager');
    Route::post('/orders/{order}/items/{orderItem}/void', [OrderVoidController::class, 'item'])->middleware('role:admin,cashier,manager');
    Route::get('/orders/{order}/refund-eligibility', [RefundController::class, 'eligibility'])->middleware('role:admin,accounting,manager');
    Route::get('/refunds/pending-payouts', [RefundController::class, 'pendingPayouts'])->middleware('role:admin,accounting,manager');
    Route::middleware('role:admin,accounting,manager,cashier')->group(function () {
        Route::get('/orders/{order}/refunds', [RefundController::class, 'index']);
        Route::get('/refunds/{refund}', [RefundController::class, 'show']);
    });
    Route::post('/orders/{order}/refunds', [RefundController::class, 'store'])->middleware('role:admin,manager');
    Route::post('/orders/{order}/refund-preview', [RefundController::class, 'preview'])->middleware('role:admin,manager')->name('refunds.preview');
    Route::post('/refunds/{refund}/confirm-payout', [RefundController::class, 'confirmPayout'])->middleware('role:admin,manager');
    Route::get('/pos/or-transactions', [OrderController::class, 'posOrTransactions'])->middleware('role:admin,cashier,manager');
    Route::get('/pos/or-transactions/{order}', [OrderController::class, 'posOrTransaction'])->middleware('role:admin,cashier,manager');
    Route::get('/or-transactions', [OrderController::class, 'orTransactions'])->middleware('role:admin,accounting,manager');
    Route::get('/or-transactions/{order}', [OrderController::class, 'orTransaction'])->middleware('role:admin,accounting,manager');
    Route::get('/misc-orders', [OrderController::class, 'miscOrders'])->middleware('role:admin,accounting,manager');
    Route::get('/misc-orders/{order}', [OrderController::class, 'miscOrder'])->middleware('role:admin,accounting,manager');

    Route::get('/employee-options', [UserController::class, 'options'])->middleware('role:admin,manager');
    Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])->middleware('role:admin,manager');

    Route::apiResource('users', UserController::class)
        ->except('destroy')
        ->middleware('role:admin,manager');

    Route::apiResource('stations', StationController::class)
        ->middleware('admin');

    Route::post('/production-product-requests', [ItemController::class, 'store'])->name('production-product-requests.store')->middleware('role:production,manager');
    Route::post('/items/{item}/approve', [ItemController::class, 'approve'])->middleware('role:admin,costing,manager');
    Route::apiResource('items', ItemController::class)->except(['update', 'destroy'])->middleware('role:admin,costing,production,manager');
    Route::apiResource('items', ItemController::class)->only('update')->middleware('role:admin,costing,production,manager');

    Route::get('/pos/customers', [CustomerController::class, 'index'])->name('pos.customers')->middleware('role:admin,cashier,manager');
    Route::get('/customers', [CustomerController::class, 'index'])->middleware('role:admin,cashier,accounting,manager');
    Route::post('/customers', [CustomerController::class, 'store'])->middleware('role:admin,accounting,manager');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->middleware('role:admin,accounting,manager');
    Route::patch('/customers/{customer}/status', [CustomerController::class, 'updateStatus'])->middleware('role:admin,accounting,manager');
    Route::get('/credit-monitoring/print', [CreditMonitoringController::class, 'index'])->name('credit-monitoring.print')->middleware('role:admin,accounting,manager');
    Route::get('/credit-monitoring', [CreditMonitoringController::class, 'index'])->middleware('role:admin,accounting,manager');
    Route::get('/credit-orders/{order}', [CreditMonitoringController::class, 'show'])->middleware('role:admin,accounting,manager');
    Route::post('/credit-orders/{order}/payments', [CreditPaymentController::class, 'store'])->middleware('role:admin,accounting,manager');

    Route::get('/production-options', [ProductionController::class, 'options'])->middleware('role:admin,production,manager');
    Route::get('/productions', [ProductionController::class, 'index'])->middleware('role:admin,costing,production,manager');
    Route::post('/productions', [ProductionController::class, 'store'])->middleware('role:admin,production,manager');
    Route::delete('/productions/{production}', [ProductionController::class, 'destroy'])->middleware('role:admin,production,manager');
    Route::put('/productions/{production}', [ProductionController::class, 'update'])->middleware('role:admin,production,manager');
    Route::get('/productions/{production}', [ProductionController::class, 'show'])->middleware('role:admin,costing,production,manager');
    Route::post('/productions/{production}/submit', [ProductionController::class, 'submit'])->middleware('role:admin,production,manager');
    Route::post('/productions/{production}/confirm', [ProductionController::class, 'confirm'])->middleware('role:admin,costing,manager');

    Route::get('/spoilage-options', [SpoilageController::class, 'options'])->middleware('role:admin,manager');
    Route::get('/spoilages', [SpoilageController::class, 'index'])->middleware('role:admin,manager');
    Route::post('/spoilages', [SpoilageController::class, 'store'])->middleware('role:admin,manager');
    Route::get('/spoilages/{spoilage}', [SpoilageController::class, 'show'])->middleware('role:admin,manager');

    Route::get('/prices', [PriceController::class, 'index'])->middleware('role:admin,costing,manager');
    Route::post('/prices', [PriceController::class, 'store'])->middleware('role:admin,costing,manager');
    Route::post('/prices/{price}/activate', [PriceController::class, 'activate'])->middleware('role:admin,costing,manager');
    Route::get('/price-item-options', [PriceController::class, 'options'])->middleware('role:admin,costing,manager');
    Route::get('/sale-remittances', [SaleRemittanceController::class, 'index'])->middleware('role:admin,accounting,manager');
    Route::post('/sale-remittances', [SaleRemittanceController::class, 'store'])->middleware('role:admin,accounting,manager');

    Route::get('/station-items', [StationItemController::class, 'index'])->middleware('role:admin,manager');
    Route::get('/station-items/{stationItem}/refund-restocks', [StationItemController::class, 'refundRestocks'])->middleware('role:admin,manager');
    Route::get('/station-item-options', [StationItemController::class, 'options'])->middleware('role:admin,manager');
    Route::apiResource('station-items', StationItemController::class)->except('index')->middleware('admin');
    Route::get('/notifications', [OperationalNotificationController::class, 'index'])->middleware('role:costing,production,manager');
    Route::get('/daily-reading', [DailyReadingController::class, 'index'])->middleware('role:admin,accounting,costing,manager');
    Route::get('/daily-reading/stations', [DailyReadingController::class, 'stations'])->middleware('admin');
    Route::patch('/notifications/read-all', [OperationalNotificationController::class, 'readAll'])->middleware('role:costing,production,manager');
    Route::patch('/notifications/{notification}/read', [OperationalNotificationController::class, 'read'])->middleware('role:costing,production,manager');
});
