<?php

use App\Http\Controllers\Api\AccountingDashboardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CashierReportController;
use App\Http\Controllers\Api\CreditMonitoringController;
use App\Http\Controllers\Api\CreditPaymentController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\ItemDeliveryController;
use App\Http\Controllers\Api\MonthlyEndReportController;
use App\Http\Controllers\Api\OperationalNotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderVoidController;
use App\Http\Controllers\Api\PosCheckoutController;
use App\Http\Controllers\Api\PosItemController;
use App\Http\Controllers\Api\PriceController;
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
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/current-user', [AuthController::class, 'currentUser']);
    Route::patch('/current-user', [AuthController::class, 'updateProfile']);
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('role:admin,manager');
    Route::get('/accounting-dashboard', [AccountingDashboardController::class, 'index'])->middleware('role:admin,accounting');
    Route::get('/monthly-end-reports', [MonthlyEndReportController::class, 'index'])->middleware('role:admin,manager');
    Route::post('/monthly-end-reports', [MonthlyEndReportController::class, 'store'])->middleware('role:admin,manager');
    Route::get('/monthly-end-reports/{monthlyEndReport}', [MonthlyEndReportController::class, 'show'])->middleware('role:admin,manager');
    Route::put('/monthly-end-reports/{monthlyEndReport}/physical-counts', [MonthlyEndReportController::class, 'updateCounts'])->middleware('role:admin,manager');
    Route::post('/monthly-end-reports/{monthlyEndReport}/finalize', [MonthlyEndReportController::class, 'finalize'])->middleware('role:admin,manager');
    Route::post('/monthly-end-reports/{monthlyEndReport}/reconcile', [MonthlyEndReportController::class, 'reconcile'])->middleware('admin');
    Route::get('/monthly-end-reports/{monthlyEndReport}/export', [MonthlyEndReportController::class, 'export'])->middleware('admin');
    Route::get('/reports/sales', [SalesReportController::class, 'index'])->middleware('role:admin,accounting,manager');
    Route::get('/reports/sales/export', [SalesReportController::class, 'export'])->middleware('role:admin,accounting,manager');
    Route::get('/reports/sales/{order}', [SalesReportController::class, 'show'])->middleware('role:admin,accounting,manager');
    Route::get('/reports/cashiers', [CashierReportController::class, 'index'])->middleware('role:admin,cashier,accounting,manager');
    Route::get('/pos/items', [PosItemController::class, 'index'])->middleware('role:admin,cashier,manager');
    Route::get('/pos/shortcuts', [PosItemController::class, 'shortcuts'])->middleware('role:admin,cashier,manager');
    Route::get('/pos/station-inventory', [PosItemController::class, 'stationInventory'])->middleware('role:admin,cashier,manager');
    Route::post('/pos/checkout', [PosCheckoutController::class, 'store'])->middleware('role:admin,cashier,manager');
    Route::get('/orders', [OrderController::class, 'index'])->middleware('role:admin,cashier,manager');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->middleware('role:admin,cashier,manager');
    Route::post('/orders/{order}/void', [OrderVoidController::class, 'full'])->middleware('role:admin,cashier,manager');
    Route::post('/orders/{order}/items/void', [OrderVoidController::class, 'items'])->middleware('role:admin,cashier,manager');
    Route::post('/orders/{order}/items/{orderItem}/void', [OrderVoidController::class, 'item'])->middleware('role:admin,cashier,manager');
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

    Route::apiResource('items', ItemController::class)
        ->middleware('admin');

    Route::get('/customers', [CustomerController::class, 'index'])->middleware('role:admin,cashier,accounting,manager');
    Route::post('/customers', [CustomerController::class, 'store'])->middleware('role:admin,accounting,manager');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->middleware('role:admin,accounting,manager');
    Route::patch('/customers/{customer}/status', [CustomerController::class, 'updateStatus'])->middleware('role:admin,accounting,manager');
    Route::get('/credit-monitoring', [CreditMonitoringController::class, 'index'])->middleware('role:admin,accounting,manager');
    Route::get('/credit-orders/{order}', [CreditMonitoringController::class, 'show'])->middleware('role:admin,accounting,manager');
    Route::post('/credit-orders/{order}/payments', [CreditPaymentController::class, 'store'])->middleware('role:admin,accounting');

    Route::get('/item-delivery-options', [ItemDeliveryController::class, 'options'])->middleware('role:admin,delivery');
    Route::get('/item-deliveries', [ItemDeliveryController::class, 'index'])->middleware('role:admin,manager,delivery');
    Route::post('/item-deliveries', [ItemDeliveryController::class, 'store'])->middleware('role:admin,delivery');
    Route::put('/item-deliveries/{itemDelivery}', [ItemDeliveryController::class, 'update'])->middleware('role:admin,delivery');
    Route::get('/item-deliveries/{itemDelivery}', [ItemDeliveryController::class, 'show'])->middleware('role:admin,manager,delivery');
    Route::post('/item-deliveries/{itemDelivery}/submit', [ItemDeliveryController::class, 'submit'])->middleware('role:admin,delivery');
    Route::post('/item-deliveries/{itemDelivery}/receive', [ItemDeliveryController::class, 'receive'])->middleware('role:admin,manager');

    Route::get('/spoilage-options', [SpoilageController::class, 'options'])->middleware('role:admin,manager');
    Route::get('/spoilages', [SpoilageController::class, 'index'])->middleware('role:admin,manager');
    Route::post('/spoilages', [SpoilageController::class, 'store'])->middleware('role:admin,manager');
    Route::get('/spoilages/{spoilage}', [SpoilageController::class, 'show'])->middleware('role:admin,manager');

    Route::get('/prices', [PriceController::class, 'index'])->middleware('admin');
    Route::post('/prices', [PriceController::class, 'store'])->middleware('admin');
    Route::post('/prices/{price}/activate', [PriceController::class, 'activate'])->middleware('admin');
    Route::get('/price-item-options', [PriceController::class, 'options'])->middleware('admin');
    Route::get('/sale-remittances', [SaleRemittanceController::class, 'index'])->middleware('role:admin,accounting,manager');
    Route::post('/sale-remittances', [SaleRemittanceController::class, 'store'])->middleware('role:admin,accounting,manager');

    Route::get('/station-items', [StationItemController::class, 'index'])->middleware('role:admin,manager');
    Route::get('/station-item-options', [StationItemController::class, 'options'])->middleware('role:admin,manager');
    Route::apiResource('station-items', StationItemController::class)->except('index')->middleware('admin');
    Route::get('/notifications', [OperationalNotificationController::class, 'index'])->middleware('role:manager,delivery');
    Route::patch('/notifications/{notification}/read', [OperationalNotificationController::class, 'read'])->middleware('role:manager,delivery');
});
